<?php

declare(strict_types=1);
namespace SyntaxDevTeam\Cms\Templates\Shared;

trait DocumentHeaderTrait
{
    public function render_document_header(array $model): void
    {
        $escape=static fn(mixed $value): string=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
        $path=(string)($model['path']??'');
        if(!preg_match('~\A/article/[a-z0-9-]+\z~D',$path))$path='/articles';
        $url=$this->publicUrl.$path;
        $download=(string)($model['download_url']??'');
        if($download!==$path.'/pdf')$download='';
        $speechLanguage = $model['speech_language'] ?? null;
        if ($speechLanguage === 'und') {
            $speechLanguage = $this->publicLanguage;
        }
        $narrationUrl = $model['narration_url'] ?? '';
        if (!is_string($narrationUrl) || !preg_match('~\A/files/narration\?article=[1-9][0-9]*&id=[1-9][0-9]*\z~', $narrationUrl)) {
            $narrationUrl = '';
        }
        $layout=method_exists($this,'layout')?$this->layout(false):null;
        if($layout!==null){
            $assets='/templates/shared/assets/';$asset=static fn(string $name):string=>$assets.$name.'?v='.filemtime(__DIR__.'/../shared/assets/'.$name);
            echo $layout->render('document-header',['title'=>(string)$model['title'],'lead'=>(string)$model['lead'],'eyebrow'=>(string)$model['eyebrow'],
                'path'=>$path,'url'=>$url,'download'=>$download,'tracking'=>!empty($model['track_statistics']), 'speech'=>$speechLanguage!==null,
                'speech_language'=>(string)$speechLanguage,'narration'=>$narrationUrl,'facebook'=>'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url),
                'email'=>'mailto:?subject='.rawurlencode((string)$model['title']).'&body='.rawurlencode($url),'style'=>$asset('css/document-header.css'),
                'script'=>$asset('js/document-header.js'),'speech_script'=>$asset('js/article-speech.js')]);
            return;
        }
        echo '<link rel="stylesheet" href="/templates/shared/assets/css/document-header.css?v='.filemtime(__DIR__.'/../shared/assets/css/document-header.css').'">';
        require __DIR__.'/views/document-header.php';
        echo '<script defer src="/templates/shared/assets/js/document-header.js?v='.filemtime(__DIR__.'/../shared/assets/js/document-header.js').'"></script>';
        if ($speechLanguage !== null) {
            echo '<script defer src="/templates/shared/assets/js/article-speech.js?v='
                . filemtime(__DIR__ . '/../shared/assets/js/article-speech.js') . '"></script>';
        }
    }
}
