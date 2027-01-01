<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

use SyntaxTheme\{AssetDefinition,AssetRegistry,PresentationContext};

/** The two reference skins declare local assets once; selection and order are contextual. */
final class ReferenceAssetManifest
{
    private readonly AssetRegistry $registry;
    private const BOOTSTRAP_CSS_SRI='sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB';
    private const BOOTSTRAP_JS_SRI='sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI';

    public function __construct(string $theme)
    {
        if(!in_array($theme,['default','glassnight'],true)) throw new \InvalidArgumentException('Unknown reference theme');
        $this->registry=new AssetRegistry();
        $both=[PresentationContext::Public,PresentationContext::Admin];
        $public=[PresentationContext::Public];$admin=[PresentationContext::Admin];
        $shared='/templates/shared/assets/';$skin='/templates/'.$theme.'/assets/';
        $this->add('loading-css',$shared.'css/page-loading.css','css',$both,versioned:true);
        $this->add('loading-js',$shared.'js/page-loading.js','js',$both,'head',true,defer:true);
        $this->add('bootstrap-css',$shared.'vendor/bootstrap/5.3.8/bootstrap.min.css','css',$both,integrity:self::BOOTSTRAP_CSS_SRI);
        $this->add('bootstrap-js',$shared.'vendor/bootstrap/5.3.8/bootstrap.bundle.min.js','js',$both,'body',integrity:self::BOOTSTRAP_JS_SRI);
        $this->add('stylebook',$skin.'css/stylebook.css','css',$both,versioned:true);
        $this->add('homepage',$skin.'css/homepage.css','css',$public,versioned:true);
        $this->add('privacy-css',$shared.'css/privacy-consent.css','css',$public,versioned:true);
        $this->add('privacy-js',$shared.'js/privacy-consent.js','js',$public,'body',true);
        $this->add('storefront',$shared.'css/storefront.css','css',$public,versioned:true);
        $this->add('site-js',$skin.'js/site.js','js',$public,'body',true);
        $this->add('admin-css',$skin.'css/admin.css','css',$admin,versioned:true);
        $this->add('workspace-css',$shared.'css/admin-workspace.css','css',$admin,versioned:true);
        $this->add('catalog-css',$shared.'css/admin-catalog.css','css',$admin,versioned:true);
        $this->add('codemirror-css',$shared.'vendor/codemirror/5.65.20/codemirror.min.css','css',$admin);
        $this->add('console-css',$shared.'css/minecraft-console.css','css',$admin,versioned:true);
        $this->add('admin-js',$skin.'js/admin.js','js',$admin,'body',true);
        $this->add('workspace-js',$shared.'js/admin-workspace.js','js',$admin,'body',true);
        $this->add('catalog-js',$shared.'js/admin-catalog.js','js',$admin,'body',true);
        $this->add('js-yaml',$shared.'vendor/js-yaml/4.1.0/js-yaml.min.js','js',$admin,'body');
        $this->add('codemirror-js',$shared.'vendor/codemirror/5.65.20/codemirror.min.js','js',$admin,'body');
        $this->add('codemirror-yaml',$shared.'vendor/codemirror/5.65.20/yaml.min.js','js',$admin,'body');
        $this->add('codemirror-toml',$shared.'vendor/codemirror/5.65.20/toml.js','js',$admin,'body');
        $this->add('console-js',$shared.'js/minecraft-console.js','js',$admin,'body',true);
        $this->add('tables-js',$shared.'js/admin-tables.js','js',$admin,'body',true);
        $this->add('async-js',$shared.'js/admin-async-content.js','js',$admin,'body',true);
        $this->add('charts-js',$shared.'js/admin-charts.js','js',$both,'body',true);
    }

    private function add(string $id,string $url,string $kind,array $contexts,string $phase='head',bool $versioned=false,string $integrity='',bool $defer=false):void
    {
        $file=dirname(__DIR__,2).$url;
        $version=$versioned?(is_file($file)?(string)filemtime($file):'1'):'';
        $this->registry->register(new AssetDefinition($id,$url,$kind,$contexts,$phase,$version,$integrity,$defer));
    }

    public function early(PresentationContext $context):array {return $this->registry->select(['loading-css','loading-js'],$context,'head');}
    public function publicHead(bool $standalone):array
    {
        return $this->registry->select(['bootstrap-css','stylebook','homepage','privacy-css',...($standalone?['storefront']:[])],PresentationContext::Public,'head');
    }
    public function publicBody(bool $charts):array
    {
        return $this->registry->select(['privacy-js','bootstrap-js','site-js',...($charts?['charts-js']:[])],PresentationContext::Public,'body');
    }
    public function adminHead(bool $workspace,bool $catalog=false,bool $console=false):array
    {
        return $this->registry->select(['bootstrap-css','stylebook','admin-css',...($workspace?['workspace-css']:[]),...($catalog?['catalog-css']:[]),...($console?['codemirror-css','console-css']:[])],PresentationContext::Admin,'head');
    }
    public function adminBody(bool $catalog,bool $console,bool $charts):array
    {
        return $this->registry->select(['bootstrap-js','admin-js','workspace-js',...($catalog?['catalog-js']:[]),...($console?['js-yaml','codemirror-js','codemirror-yaml','codemirror-toml','console-js']:[]),'tables-js','async-js',...($charts?['charts-js']:[])],PresentationContext::Admin,'body');
    }
    public function identitiesBody():array {return $this->registry->select(['tables-js'],PresentationContext::Admin,'body');}
}
