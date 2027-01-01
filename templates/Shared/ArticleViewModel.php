<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

/** Presentation normalization only: querying, visibility and ordering remain in Articles. */
final class ArticleViewModel
{
    private static function fields(array $source,array $keys):array
    {
        $result=[];foreach($keys as $key)$result[$key]=(string)($source[$key]??'');return $result;
    }

    private static function links(array $items,string $label='name'):array
    {
        return array_values(array_map(static fn(array $item):array=>self::fields($item,['href',$label]),$items));
    }

    private static function styles():array
    {
        return array_map(static function(string $name):string{$path='/templates/shared/assets/css/'.$name;return $path.'?v='.filemtime(dirname(__DIR__,2).$path);},['documentation.css','article-catalog.css']);
    }

    public static function catalog(array $model):array
    {
        $topics=[];foreach($model['categories'] as $root){
            $topics[]=['value'=>(string)$root['slug'],'label'=>(string)$root['name'],'selected'=>$root['slug']===$model['category']];
            foreach($root['children'] as $child)$topics[]=['value'=>(string)$child['slug'],'label'=>$root['name'].' / '.$child['name'],'selected'=>$child['slug']===$model['category']];
        }
        $languages=[];foreach($model['languages'] as $code=>$label)$languages[]=['value'=>(string)$code,'label'=>(string)$label,'selected'=>$code===$model['language']];
        $items=[];foreach($model['items'] as $item){$series=$item['series']??null;$course=($item['kind']??'article')==='series';
            $items[]=self::fields($item,['href','title','summary','language','date','icon','accent'])+['language_label'=>strtoupper((string)$item['language']),
                'categories'=>self::links($item['categories']),'course'=>$course,'has_series'=>$series!==null,
                'series_count'=>(string)($series['count']??''),'series_single'=>($series['count']??0)===1,'series_href'=>(string)($series['href']??''),'series_title'=>(string)($series['title']??''),
                'lesson_position'=>(string)($series['lesson']['position']??''),'lesson_href'=>(string)($series['lesson']['href']??''),'lesson_title'=>(string)($series['lesson']['title']??'')];}
        return self::fields($model,['query','category','language','results_title','first','last','total','previous','next','page','pages'])+[
            'styles'=>self::styles(),'grouped'=>!empty($model['grouped']),'has_results'=>$model['total']>0,
            'topics'=>$topics,'languages'=>$languages,'filters'=>self::links($model['active_filters'],'label'),'items'=>$items];
    }

    public static function series(array $model):array
    {
        $lessons=[];foreach(array_values($model['lessons']) as $index=>$lesson)$lessons[]=self::fields($lesson,['href','title','language','summary','date'])+['number'=>str_pad((string)($index+1),2,'0',STR_PAD_LEFT)];
        return self::fields($model,['back','title','description','language','accent','icon','start','count'])+['styles'=>self::styles(),'single'=>(int)$model['count']===1,
            'categories'=>self::links($model['categories']),'lessons'=>$lessons];
    }
}
