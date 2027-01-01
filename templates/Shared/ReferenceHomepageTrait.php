<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

use SyntaxDevTeam\Cms\Core\ContentRenderer;
use SyntaxTheme\RenderedFragment;

/** Typed homepage components, with theme-specific shell overrides and a legacy emergency renderer. */
trait ReferenceHomepageTrait
{
    private function homeFragment(string $html):RenderedFragment
    {
        return RenderedFragment::capture(static fn()=>print $html);
    }

    private function homeButtonModel(array $buttons):array
    {
        $records=[];foreach($buttons as $button){$href=$this->safeHref($button['url']);if($href!=='')$records[]=['href'=>$href,'label'=>$button['label'],'no_boost'=>str_contains($href,'#')];}return $records;
    }

    private function renderHomepageHero(array $section,bool $authenticated):void
    {
        $layout=$this->layout(false);if($layout===null){$this->legacyRenderHomepageHero($section,$authenticated);return;}
        $widgets=[];foreach(is_array($section['widgets_aside']??null)?$section['widgets_aside']:[] as $widget)$widgets[]=['body'=>RenderedFragment::capture(fn()=>$this->renderHomepageWidget($widget,$authenticated))];
        $words=[];$wordList=[];
        if($section['layout']==='split'&&trim((string)($section['acrostic_words']??''))!==''){
            $wordList=array_slice(preg_split('/\s+/u',trim((string)$section['acrostic_words']),-1,PREG_SPLIT_NO_EMPTY)?:[],0,12);
            foreach($wordList as $word){if(preg_match('/^./us',$word,$match)===1)$words[]=['initial'=>$match[0],'rest'=>substr($word,strlen($match[0]))];}
        }
        $body=$layout->fragment('home-hero-body',['eyebrow'=>$section['eyebrow'],'heading'=>$this->homeFragment($this->homepageHeading($section['title'])),
            'acrostic'=>$wordList!==[],'acrostic_label'=>implode(' ',$wordList),'words'=>$words,'body'=>$this->homeFragment((new ContentRenderer())->render($section['content_html'],$section['content_format'])),
            'buttons'=>$this->homeButtonModel($this->homepageButtons($section)),'widgets'=>$widgets]);
        // Static decorative source snippets, never runtime data. A dedicated skin may use them.
        $signalCode=['namespace SyntaxDevTeam; // build something that matters','$portal->boot(); $router->dispatch($request); // SYSTEM ONLINE',
            'public function render(ThemeInterface $theme): void {','  $modules->register($registry); $events->dispatch("ready");',
            '  return $cache->remember("public.home", $renderer);','} // Core -> Modules -> Templates // 01010011 01000100 01010100'];
        echo $layout->render('home-hero',['id'=>$section['key'],'body'=>$body,'logo'=>$this->referenceHeroLogo(),'signals'=>array_merge(...array_fill(0,4,$signalCode))]);
    }

    private function renderHomepageWidget(array $widget,bool $authenticated):void
    {
        $layout=$this->layout(false);if($layout===null){$this->legacyRenderHomepageWidget($widget,$authenticated);return;}
        if(($widget['type']??'')==='terminal'){$this->renderHomepageTerminalWidget($widget,$authenticated);return;}
        if(($widget['type']??'')==='uptime'){$this->renderHomepageUptimeWidget($widget);return;}
        $title=trim((string)($widget['title']??''))?:(string)($widget['name']??'Widget');
        $content=(new ContentRenderer())->render((string)($widget['content']??''),(string)($widget['content_format']??'html'));
        $href=$this->safeHref((string)($widget['button_url']??''));$label=(string)($widget['button_label']??'');
        echo $layout->render('home-widget-card',['key'=>(string)($widget['key']??'card'),'title'=>$title,'has_content'=>$content!=='','body'=>$this->homeFragment($content),
            'href'=>$href,'button'=>$label,'show_button'=>$href!==''&&trim($label)!=='']);
    }

    private function renderHomepageWidgetArea(array $widgets,bool $authenticated):void
    {
        if($widgets===[])return;
        $layout=$this->layout(false);if($layout===null){$this->legacyRenderHomepageWidgetArea($widgets,$authenticated);return;}
        $records=[];foreach($widgets as $widget)$records[]=['body'=>RenderedFragment::capture(fn()=>$this->renderHomepageWidget($widget,$authenticated))];
        echo $layout->render('home-widget-area',['widgets'=>$records]);
    }

    private function renderHomepageUptimeWidget(array $widget):void
    {
        $layout=$this->layout(false);if($layout===null){$this->legacyRenderHomepageUptimeWidget($widget);return;}
        echo $layout->render('home-widget-uptime',['key'=>(string)($widget['key']??'uptime'),'title'=>trim((string)($widget['title']??''))?:(string)($widget['name']??'Lifecycle'),
            'items'=>$this->parseUptimeItems((string)($widget['content']??''))]);
    }

    private function renderHomepageTerminalWidget(array $widget,bool $authenticated):void
    {
        $layout=$this->layout(false);if($layout===null){$this->legacyRenderHomepageTerminalWidget($widget,$authenticated);return;}
        $key=(preg_replace('/[^a-z0-9_-]/','-',strtolower((string)($widget['key']??'terminal')))?:'terminal').'-'.max(0,(int)($widget['id']??0));
        echo $layout->render('home-widget-terminal',['authenticated'=>$authenticated,'title'=>trim((string)($widget['title']??''))?:'syntaxdevteam.pl/build',
            'input_id'=>'widget-terminal-'.$key.'-command','hint_id'=>'widget-terminal-'.$key.'-hint','content'=>(string)($widget['content']??'')]);
    }

    private function renderHomepageSection(array $section):void
    {
        $renderer=$this->layout(false);if($renderer===null){$this->legacyRenderHomepageSection($section);return;}
        if(($section['layout']??'')==='technologies'){$this->renderTechnologyStrip($section);return;}
        if(($section['layout']??'')==='link_strip'){$this->renderLinkStrip($section);return;}
        $layout=in_array($section['layout'],['full','split','columns','accent','contact'],true)?$section['layout']:'full';
        $content=(new ContentRenderer())->render($section['content_html'],$section['content_format']);
        $items=[];
        if($layout==='columns'&&$section['type']!=='cta')foreach($section['items'] as $index=>$item){
            $variant=in_array($item['variant'],['primary','violet','neutral'],true)?$item['variant']:'neutral';$buttons=$this->homepageButtons($item);
            if($item['page_slug']!==''){$first=$buttons[0]['label']??($item['button_label']!==''?strtok($item['button_label'],"\n"):'Read more');$buttons=[['label'=>$first,'url'=>'/p/'.rawurlencode($item['page_slug'])],...array_slice($buttons,1)];}
            $itemContent=(new ContentRenderer())->render($item['content'],$item['content_format']);if($itemContent!==''&&!str_contains($itemContent,'<'))$itemContent='<p>'.nl2br($this->escape($itemContent)).'</p>';
            $items[]=['label'=>$item['label'],'title'=>$item['title'],'variant'=>$variant,'width'=>$item['width']==='wide'?'wide':'standard','number'=>str_pad((string)($index+1),2,'0',STR_PAD_LEFT),
                'body'=>$this->homeFragment($itemContent),'buttons'=>$this->homeButtonModel($buttons)];
        }
        $buttons=$this->homepageButtons($section);
        $contact=$layout==='contact'?RenderedFragment::capture(fn()=>$this->renderContactLayout($section,$content)):$this->homeFragment('');
        echo $renderer->render('home-section',['id'=>$section['key'],'layout'=>$layout,'cta'=>$section['type']==='cta','eyebrow'=>$section['eyebrow'],
            'heading'=>$this->homeFragment($this->homepageHeading($section['title'])),'body'=>$this->homeFragment($content),'has_content'=>$content!=='','has_buttons'=>$buttons!==[],
            'buttons'=>$this->homeButtonModel($buttons),'items'=>$items,'contact'=>$contact,'show_column_buttons'=>self::COMPONENT_THEME==='glassnight']);
    }
}
