<?php

declare(strict_types=1);

namespace SyntaxTheme;

use InvalidArgumentException;

/** A code-registered local stylesheet or script, never an arbitrary user URL. */
final readonly class AssetDefinition
{
    public function __construct(
        public string $id,
        public string $url,
        public string $kind,
        public array $contexts = [PresentationContext::Public, PresentationContext::Admin],
        public string $phase='head',
        public string $version='',
        public string $integrity='',
        public bool $defer=false,
    ) {
        if (!preg_match('/^[a-z][a-z0-9-]{0,80}$/D',$id)
            || !in_array($kind,['css','js'],true)
            || !preg_match('~^/[a-zA-Z0-9_./-]+\\.'.($kind==='css'?'css':'js').'$~D',$url)
            || str_contains($url,'//') || in_array('..',explode('/',$url),true)
            || in_array('.',explode('/',$url),true) || $contexts===[]
            || !in_array($phase,['head','body'],true) || ($kind==='css'&&($phase!=='head'||$defer))
            || ($version!==''&&!preg_match('/^[a-zA-Z0-9._-]{1,80}$/D',$version))
            || ($integrity!==''&&!preg_match('/^sha(?:256|384|512)-[a-zA-Z0-9+\\/=]+$/D',$integrity))) {
            throw new InvalidArgumentException('Invalid local asset declaration');
        }
        foreach ($contexts as $context) if (!$context instanceof PresentationContext) throw new InvalidArgumentException('Invalid asset context');
    }

    /** Explicit stable view data: no arbitrary HTML attributes or external URLs. */
    public function viewData(): array
    {
        return ['url'=>$this->url.($this->version!==''?'?v='.rawurlencode($this->version):''),'kind'=>$this->kind,'integrity'=>$this->integrity,'defer'=>$this->defer];
    }
}
