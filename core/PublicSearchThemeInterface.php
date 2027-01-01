<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/** Optional results page of the shared public search. Input is plain text without HTML. */
interface PublicSearchThemeInterface
{
    /**
     * @param array{query:string,searched:bool,language:string,labels:array{title:string,lead:string,field:string,submit:string,
     * empty:string,hint:string,more:string},groups:list<array{label:string,total:int,
     * items:list<array{title:string,summary:string,href:string,language:string}>}>} $model
     */
    public function render_public_search(array $model): void;
}
