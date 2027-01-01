<?php

declare(strict_types=1);

namespace SyntaxTheme;

use InvalidArgumentException;
use RuntimeException;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * Renders only registered components from trusted, installation-owned theme files.
 * Does not load PHP views, accept template code from administrators, or access CMS data/services.
 * Per-context/skin resolver with private data provided only as validated primitive ViewModels.
 */
final class ComponentEngine
{
    private readonly string $root;
    private readonly ArrayLoader $loader;
    private readonly Environment $twig;
    /** @var array<string, AssetDefinition> */
    private array $requiredAssets=[];

    public function __construct(
        string $templateRoot,
        private readonly string $theme,
        private readonly PresentationContext $context,
        private readonly ComponentRegistry $registry,
        private readonly ?AssetRegistry $assetRegistry=null,
    ) {
        if (!preg_match('/^[a-z][a-z0-9_-]*$/D',$theme)) throw new InvalidArgumentException('Invalid theme identifier');
        $this->root=realpath($templateRoot)?:throw new InvalidArgumentException('Unknown template root');
        $this->loader=new ArrayLoader();
        // No shared HTML cache. Twig's in-process compiled templates carry no user data.
        $this->twig=new Environment($this->loader,['autoescape'=>'html','strict_variables'=>true,'cache'=>false]);
    }

    public function render(string $id,array $data): string
    {
        $definition=$this->registry->get($id);
        $definition->validate($this->context,$data);
        $required=[];
        foreach($definition->assets as $assetId){
            if ($this->assetRegistry===null) throw new InvalidArgumentException('No asset registry for component asset');
            $required[$assetId]=$this->assetRegistry->require($assetId,$this->context);
        }
        $name=$this->resolve($definition);
        $source=file_get_contents($name);
        if (!is_string($source) || strlen($source)>262144) throw new RuntimeException('Invalid template source');
        // Name includes content fingerprint and context. Only one registered trusted file is exposed.
        $key=$this->context->value.'/'.$this->theme.'/'.$id.'-'.hash('sha256',$source).'.twig';
        $this->loader->setTemplate($key,$source);
        $html=$this->twig->render($key,self::twigData($data));
        foreach($required as $id=>$asset)$this->requiredAssets[$id]=$asset;
        return $html;
    }

    /** Only a validated explicit presentation fragment can bypass autoescaping. */
    private static function twigData(array $data): array
    {
        foreach($data as $key=>$value){
            if($value instanceof RenderedFragment)$data[$key]=new \Twig\Markup($value->html(),'UTF-8');
            elseif(is_array($value))$data[$key]=self::twigData($value);
        }
        return $data;
    }

    /** @return list<AssetDefinition> */
    public function requiredAssets(): array { return array_values($this->requiredAssets); }

    private function resolve(ComponentDefinition $definition): string
    {
        $name=$definition->id.'.twig';
        $paths=$definition->allowOverrides?[
            $this->theme.'/views/'.$this->context->value.'/'.$name,
            $this->theme.'/views/components/'.$name,
        ]:[];
        $paths[]='Shared/views/components/'.$name;
        foreach($paths as $relative){
            $path=realpath($this->root.'/'.$relative);
            if($path!==false && str_starts_with($path,$this->root.DIRECTORY_SEPARATOR) && is_file($path)) return $path;
        }
        throw new RuntimeException('Missing registered component: '.$definition->id);
    }
}
