<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

use SyntaxTheme\RenderedFragment;

/** Prepare data for the Twig layout regions; no request-driven template paths. */
trait ReferenceLayoutDataTrait
{
    private function referenceNavbar(ReferenceLayoutRenderer $layout,array $pages,bool $authenticated,array $sections,bool $fixed):RenderedFragment
    {
        if($this->publicStandalone)$pages=$this->publicStandaloneNavigation;
        $brandHref=$this->publicStandalone&&isset($pages[0])?$this->navigationHref($pages[0]):'/';
        $items=[];$contact=null;
        $add=static function(string $href,string $label,bool $active=false,bool $noBoost=false,bool $boostFirst=false)use(&$items):void{$items[]=['href'=>$href,'label'=>$label,'active'=>$active,'no_boost'=>$noBoost,'boost_first'=>$boostFirst];};
        if(!$fixed&&!$this->publicStandalone)$add('/','Home',$this->publicPath==='/');
        foreach($sections as $section){
            if($section['type']==='hero'||($section['navigation_visible']??true)===false)continue;
            if((string)($section['key']??'')==='contact'||(string)($section['layout']??'')==='contact'){$contact=$section;continue;}
            $add('#'.$section['key'],$this->navigationLabel($section),false,true,true);
        }
        foreach($pages as $page){
            if($page['navigation_area']!=='main')continue;
            $href=$this->navigationHref($page);$add($href,$page['navigation_label']!==''?$page['navigation_label']:$page['title'],($page['active']??false)===true||$this->isCurrentPublicHref($href),$this->publicStandalone||str_contains($href,'#'));
        }
        if($pages!==[]&&array_filter($pages,static fn(array $p):bool=>$p['navigation_area']==='main')===[]&&$authenticated)$add('index.php?route=/pages','Pages');
        if($contact!==null)$add('#'.$contact['key'],$this->navigationLabel($contact),false,true,true);
        elseif(!$this->publicStandalone)$add('/#contact','Contact',false,true,true);
        $auth=!$this->publicStandalone&&in_array('header',$this->authEntryLocations,true);
        return $layout->fragment('public-navbar',['fixed'=>$fixed,'standalone'=>$this->publicStandalone,'brand_href'=>$brandHref,'brand_name'=>$this->publicName,'logo'=>RenderedFragment::capture(fn()=>print $this->brandLogo('site-brand-logo')),'items'=>$items,'auth_href'=>$auth?($authenticated?'/admin':'/admin/login'):'','auth_label'=>$authenticated?'Open panel':'Sign in']);
    }

    private function referenceFooter(ReferenceLayoutRenderer $layout,array $pages):RenderedFragment
    {
        $pages=$this->publicStandalone?[]:$this->footerSettings->navigationPages($pages);$links=[];
        foreach($pages as $page)if($page['navigation_area']==='footer')$links[]=['href'=>$this->navigationHref($page),'label'=>$page['navigation_label']!==''?$page['navigation_label']:$page['title']];
        $credit=$this->footerSettings->credit($this->appVersion);$auth=!$this->publicStandalone&&in_array('footer',$this->authEntryLocations,true);
        return $layout->fragment('public-footer',['default_credit'=>$credit===null,'custom_credit'=>$credit??'','year'=>date('Y'),'home'=>$this->publicUrl!==''?$this->publicUrl:'/','name'=>$this->publicName,'version'=>$this->appVersion,'links'=>$links,'auth_href'=>$auth?($this->publicAuthenticated?'/admin':'/admin/login'):'','auth_label'=>$this->publicAuthenticated?'Open panel':'Sign in','footer_text'=>strcasecmp(trim($this->publicFooterText),'Powered by miniPORTAL by SyntaxDevTeam')===0?'':$this->publicFooterText]);
    }

    private function referencePrivacy(ReferenceLayoutRenderer $layout,array $pages):RenderedFragment
    {
        $href='';foreach($pages as $page)if(($page['slug']??'')==='miniportal-prywatnosc'){$href=$this->navigationHref($page);break;}
        return $layout->fragment('public-consent',['analytics'=>$this->publicFastStatsEnabled,'privacy_href'=>$href]);
    }

    private function referenceBrandHead(ReferenceLayoutRenderer $layout,string $title,string $description,bool $indexable):RenderedFragment
    {
        $icons=[];
        foreach([['favicon.ico','icon','16x16 32x32 48x48 64x64 128x128 256x256',''],['favicon-256x256.png','icon','256x256','image/png'],['favicon-96x96.png','icon','96x96','image/png'],['favicon-48x48.png','icon','48x48','image/png'],['favicon-32x32.png','icon','32x32','image/png'],['favicon-16x16.png','icon','16x16','image/png'],['apple-touch-icon.png','apple-touch-icon','180x180',''],['site.webmanifest','manifest','','']] as [$file,$rel,$sizes,$type]){
            // Legacy favicon helper already escapes the query delimiter; normalize once for Twig.
            $icons[]=['rel'=>$rel,'href'=>str_replace('&amp;','&',$this->faviconAsset($file)),'sizes'=>$sizes,'type'=>$type];
        }
        $meta=[];$social=[];$canonical='';$structuredData='';
        if($indexable){
            foreach(['author'=>$this->publicMetaAuthor,'google-site-verification'=>$this->publicGoogleSiteVerification,'msvalidate.01'=>$this->publicBingSiteVerification] as $key=>$value)if($value!=='')$meta[]=['key'=>$key,'value'=>$value];
            $canonical=$this->publicCanonicalUrl();$logoPath=(string)parse_url($this->asset('img/brand/syntaxdevteam-logo.png'),PHP_URL_PATH);$logoUrl=$this->absolutePublicUrl($logoPath);
            $image=$this->publicSocialImageUrl!==''?$this->absolutePublicUrl($this->publicSocialImageUrl):$logoUrl;
            $article=isset($this->articlePageMetadata['published']);
            $locale=match($this->articlePageMetadata['language']??$this->pageLanguage){'en'=>str_starts_with($this->publicLocale,'en_')?$this->publicLocale:'en_US','pl'=>'pl_PL',default=>$this->publicLocale};
            $add=static function(string $key,string $value,bool $property=true)use(&$social):void{$social[]=['key'=>$key,'value'=>$value,'property'=>$property];};
            $add('og:type',$article?'article':'website');$add('og:locale',$locale);
            if($article){$add('article:published_time',$this->articlePageMetadata['published']);$add('article:modified_time',$this->articlePageMetadata['modified']);}
            $add('og:site_name',$this->publicName);$add('og:title',$title);$add('og:description',$description);if($canonical!=='')$add('og:url',$canonical);$add('og:image',$image);if($this->publicSocialImageAlt!=='')$add('og:image:alt',$this->publicSocialImageAlt);
            if($this->publicSocialImageUrl===''){$add('og:image:type','image/png');$add('og:image:width','512');$add('og:image:height','512');}
            $add('twitter:card',$this->publicSocialImageUrl!==''?'summary_large_image':'summary',false);$add('twitter:title',$title,false);$add('twitter:description',$description,false);$add('twitter:image',$image,false);if($this->publicSocialImageAlt!=='')$add('twitter:image:alt',$this->publicSocialImageAlt,false);if($this->publicTwitterSite!=='')$add('twitter:site','@'.$this->publicTwitterSite,false);
            if($this->publicUrl!=='') $structuredData=json_encode(['@context'=>'https://schema.org','@graph'=>[
                ['@type'=>'Organization','@id'=>$this->publicUrl.'/#organization','name'=>$this->publicName,'url'=>$this->publicUrl.'/','logo'=>['@type'=>'ImageObject','url'=>$logoUrl,'width'=>512,'height'=>512]],
                ['@type'=>'WebSite','@id'=>$this->publicUrl.'/#website','url'=>$this->publicUrl.'/','name'=>$this->publicName,'inLanguage'=>$this->publicLanguage,'publisher'=>['@id'=>$this->publicUrl.'/#organization']],
            ]],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG)?:'';
        }
        return $layout->fragment('brand-head',['name'=>$this->publicName,'color'=>$this->publicThemeColor,'icons'=>$icons,'robots'=>$indexable?$this->publicMetaRobots:($this->articlePageMetadata===[]?'noindex, nofollow':'noindex, follow'),'indexable'=>$indexable,'meta'=>$meta,'canonical'=>$canonical,'social'=>$social,'has_json_ld'=>$structuredData!=='','json_ld'=>RenderedFragment::capture(static fn()=>print $structuredData),'ads'=>RenderedFragment::capture(fn()=>$this->renderAdSenseScript($indexable))]);
    }

    private function referenceAdminMenu(ReferenceLayoutRenderer $layout,array $menuItems,string $activePath,bool $mobile):RenderedFragment
    {
        $groups=[];$current='';
        foreach($menuItems as $item){$groups[$item['section']][]=$item;$path=$item['path'];if(($path==='/admin'&&str_starts_with($activePath,'/admin/dashboard/'))||$path===$activePath||($path!=='/admin'&&strlen($path)>strlen($current)&&str_starts_with($activePath,$path.'/')))$current=$path;}
        $model=[];
        foreach($groups as $section=>$items){
            $activeGroup=in_array($current,array_column($items,'path'),true);$links=[];
            foreach($items as $item){$active=$item['path']===$current;$svg=AdminNavIcons::forRoute((string)$item['path']);$links[]=['href'=>'index.php?route='.rawurlencode($item['path']),'label'=>(string)$item['label'],'active'=>$active,'current'=>$current===$activePath?'page':'location','svg'=>$svg!==null,'icon'=>RenderedFragment::capture(fn()=>print($svg??$this->escape($item['icon'])))];}
            $model[]=['section'=>(string)$section,'active'=>$activeGroup,'open'=>$activeGroup||$section==='Przestrzeń robocza','items'=>$links];
        }
        return $layout->fragment('admin-menu',['mobile'=>$mobile,'filter_id'=>$mobile?'admin-nav-mobile-filter':'admin-nav-desktop-filter','groups'=>$model]);
    }
}
