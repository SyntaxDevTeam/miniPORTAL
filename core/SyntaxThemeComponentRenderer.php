<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

use SyntaxTheme\{ComponentDefinition,ComponentEngine,ComponentRegistry,PresentationContext,RenderedFragment};

/** Adapter of the portable SyntaxTheme Engine library to the CMS component contracts. */
final class SyntaxThemeComponentRenderer implements ComponentRenderer
{
    private readonly TrustedTemplateComponentRenderer $legacy;
    private ?ComponentEngine $engine = null;
    private bool $failed = false;

    public function __construct(
        private readonly string $themeName = 'default',
        private readonly ThemeContext $context = ThemeContext::Public,
    ) {
        $this->legacy = new TrustedTemplateComponentRenderer($themeName, $context);
    }

    public function render(ThemeComponent $component, array $data): string
    {
        $component->assertData($this->context, $data);
        try { $engine=$this->engine(); }
        catch (\Throwable $exception) {
            error_log('[miniPORTAL] syntax_theme_component_fallback component='.$component->value.' context='.$this->context->value.' exception='.$exception::class);
            return $this->legacy->render($component,$data);
        }
        $fallbackData=$data;
        if($component===ThemeComponent::DashboardShell){
            // Capture outside render-fallback handling: callback errors propagate, never replay.
            $loading=RenderedFragment::capture($data['loading']);
            $fallbackData['loading']=static fn()=>print $loading->html();
            $view=['loading'=>$loading];
        }else{$view=$this->normalize($component,$data);}
        try { return $engine->render($component->value,$view); }
        catch (\Throwable $exception) {
            error_log('[miniPORTAL] syntax_theme_component_fallback component='.$component->value.' context='.$this->context->value.' exception='.$exception::class);
            return $this->legacy->render($component,$fallbackData);
        }
    }

    /** Verified by the package smoke; no vendor/Composer autoloader needed at runtime. */
    public function engineVersion(): string
    {
        $this->engine();
        return \Twig\Environment::VERSION;
    }

    private function engine(): ComponentEngine
    {
        if ($this->engine !== null) return $this->engine;
        if ($this->failed) throw new \RuntimeException('SyntaxTheme Engine bootstrap unavailable');
        try {
            require_once __DIR__.'/libs/syntax-theme-engine/bootstrap.php';
            $registry=new ComponentRegistry();
            $registry->register(new ComponentDefinition('alert',['message'=>'string','parts'=>'string-list','variant'=>'string']));
            $registry->register(new ComponentDefinition('table',['headers'=>'scalar-list','rows'=>'scalar-rows']));
            $registry->register(new ComponentDefinition('loading',['id'=>'string','label'=>'string','variant'=>'string']));
            $registry->register(new ComponentDefinition('release-changelog',['items'=>'string-list'],[PresentationContext::Admin]));
            $registry->register(new ComponentDefinition('redirect',['target'=>'string'],allowOverrides:false));
            $registry->register(new ComponentDefinition('dashboard-shell',['loading'=>'fragment'],[PresentationContext::Admin]));
            $registry->register(new ComponentDefinition('article-document',['title'=>'string','category'=>'string','date'=>'string','summary'=>'string','url'=>'string','css'=>'fragment','body'=>'fragment'],allowOverrides:false));
            return $this->engine=new ComponentEngine(dirname(__DIR__).'/templates',$this->themeName,PresentationContext::from($this->context->value),$registry);
        } catch (\Throwable $exception) {
            $this->failed=true;
            throw $exception;
        }
    }

    private function normalize(ThemeComponent $component,array $data): array
    {
        switch ($component) {
            case ThemeComponent::Alert:
                $parts=preg_split('/\R{2,}/',$data['message'])?:[$data['message']];
                return ['message'=>array_shift($parts)??'','parts'=>array_values(array_map('trim',$parts)),'variant'=>in_array($data['variant'],['success','danger','warning','info'],true)?$data['variant']:'info'];
            case ThemeComponent::Table:
                return ['headers'=>array_values($data['headers']),'rows'=>array_values(array_map('array_values',$data['rows']))];
            case ThemeComponent::Loading:
                return ['id'=>trim(preg_replace('/[^a-zA-Z0-9_-]+/','-',$data['id'])??'loading-state','-'),'label'=>$data['label'],'variant'=>in_array($data['variant'],['panel','inline'],true)?$data['variant']:'panel'];
            case ThemeComponent::ReleaseChangelog:
                return ['items'=>array_values(array_filter(array_map('trim',$data['items']),static fn(string $item):bool=>$item!==''))];
            case ThemeComponent::Redirect:
                return $data;
            case ThemeComponent::ArticleDocument:
                $css=file_get_contents(dirname(__DIR__).'/templates/shared/assets/css/document-pdf.css');
                if(!is_string($css))throw new \RuntimeException('Missing document stylesheet');
                return ['title'=>$data['title'],'category'=>$data['category'],'date'=>$data['date']??'','summary'=>$data['summary'],'url'=>$data['url'],
                    'css'=>RenderedFragment::capture(static fn()=>print $css),'body'=>RenderedFragment::capture(static fn()=>print $data['sanitizedContent']->html())];
            default:
                throw new \RuntimeException('Legacy-only component');
        }
    }
}
