<?php

declare(strict_types=1);

namespace SyntaxTheme;

use InvalidArgumentException;

final class AssetRegistry
{
    /** @var array<string, AssetDefinition> */
    private array $assets=[];

    public function register(AssetDefinition $asset): void
    {
        if (isset($this->assets[$asset->id])) throw new InvalidArgumentException('Duplicate asset ID');
        $this->assets[$asset->id]=$asset;
    }

    /** Select assets in declaration order, de-duplicating identical requests and URLs. */
    public function select(array $ids,PresentationContext $context,string $phase): array
    {
        if (!in_array($phase,['head','body'],true)) throw new InvalidArgumentException('Invalid asset phase');
        $seen=[];
        foreach($ids as $id){
            $asset=$this->require($id,$context);
            if($asset->phase!==$phase)continue;
            $data=$asset->viewData();
            if(isset($seen[$data['url']])&&$seen[$data['url']]!==$data)throw new InvalidArgumentException('Conflicting asset declarations');
            $seen[$data['url']]=$data;
        }
        return array_values($seen);
    }

    public function require(string $id, PresentationContext $context): AssetDefinition
    {
        $asset=$this->assets[$id]??throw new InvalidArgumentException('Unknown asset ID');
        if (!in_array($context,$asset->contexts,true)) throw new InvalidArgumentException('Asset forbidden in presentation context');
        return $asset;
    }
}
