<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

use SyntaxTheme\{PresentationContext,RenderedFragment};

/** Legacy ThemeInterface adapter; documents are streamed from shared Twig layout boundaries. */
trait ReferenceLayoutTrait
{
    use LegacyReferenceLayoutTrait;
    use ReferenceLayoutDataTrait;
    /** @var array<string,ReferenceLayoutRenderer|null> */
    private array $referenceLayouts=[];

    private function layout(bool $admin):?ReferenceLayoutRenderer
    {
        $key=$admin?'admin':'public';
        if(!array_key_exists($key,$this->referenceLayouts)){
            try{
                $bootstrap=dirname(__DIR__,2).'/core/libs/syntax-theme-engine/bootstrap.php';
                if(!is_file($bootstrap))throw new \RuntimeException('Portable layout runtime missing');
                require_once $bootstrap;
                $this->referenceLayouts[$key]=new ReferenceLayoutRenderer(self::COMPONENT_THEME,$admin?PresentationContext::Admin:PresentationContext::Public);
            }catch(\Throwable $exception){
                error_log('[miniPORTAL] reference_layout_legacy context='.$key.' exception='.$exception::class);
                $this->referenceLayouts[$key]=null;
            }
        }
        return $this->referenceLayouts[$key];
    }

    private function publicOpen(ReferenceLayoutRenderer $layout,string $language,string $title,string $description,bool $indexable,array $pages,bool $authenticated,array $sections=[],bool $homepage=false):void
    {
        echo $layout->render('public-open',[
            'language'=>$language,'title'=>$title,'description'=>$description,'keywords'=>$this->publicMetaKeywords,
            'early_assets'=>$layout->assetTags($layout->assets->early(PresentationContext::Public)),
            'brand_head'=>$this->referenceBrandHead($layout,$title,$description,$indexable),
            'head_assets'=>$layout->assetTags($layout->assets->publicHead(!$homepage&&$this->publicStandalone)),
            'standalone'=>!$homepage&&$this->publicStandalone,'scheme'=>$this->storefrontColorScheme,'home_grid'=>$homepage,
            'navbar'=>$this->referenceNavbar($layout,$pages,$authenticated,$sections,$homepage),
        ]);
    }

    private function publicClose(ReferenceLayoutRenderer $layout,array $pages,bool $indexable,bool $charts):void
    {
        echo $layout->render('public-close',[
            'footer'=>$this->referenceFooter($layout,$pages),
            'privacy'=>$this->referencePrivacy($layout,$pages),
            'body_assets'=>$layout->assetTags($layout->assets->publicBody($charts)),
            'analytics'=>RenderedFragment::capture(fn()=>$this->renderFastStatsScript($indexable)),
            'schedule'=>RenderedFragment::capture(fn()=>$this->render_schedule_notice()),
        ]);
    }

    public function render_homepage(array $sections,array $pages,bool $authenticated):void
    {
        $layout=$this->layout(false);
        if($layout===null){$this->legacyRenderHomepage($sections,$pages,$authenticated);return;}
        $this->publicAuthenticated=$authenticated;
        $this->publicOpen($layout,$this->publicLanguage,$this->publicDefaultTitle,$this->publicMetaDescription,true,$pages,$authenticated,$sections,true);
        $heroRendered=false;
        foreach($sections as $section){
            $this->renderHomepageWidgetArea($section['widgets_before']??[],$authenticated);
            if($section['type']==='hero'&&!$heroRendered){$this->renderHomepageHero($section,$authenticated);$heroRendered=true;}
            else{$this->renderHomepageSection($section);}
            $this->renderHomepageWidgetArea($section['widgets_after']??[],$authenticated);
        }
        $this->publicClose($layout,$pages,true,false);
    }

    public function start_page(string $title,string $description='',bool $indexable=true):void
    {
        $layout=$this->layout(false);
        if($layout===null){$this->legacyStartPage($title,$description,$indexable);return;}
        $this->currentPageIndexable=$indexable;
        $this->publicOpen($layout,$this->publicPageLanguage(),$title,$description!==''?$description:$this->publicMetaDescription,$indexable,$this->publicNavigation,$this->publicAuthenticated);
    }

    public function end_page():void
    {
        $layout=$this->layout(false);
        if($layout===null){$this->legacyEndPage();return;}
        $this->publicClose($layout,$this->publicNavigation,$this->currentPageIndexable,isset($this->requiredAssets['charts']));
    }

    private function adminHead(ReferenceLayoutRenderer $layout,bool $workspace=false):array
    {
        return ['early_assets'=>$layout->assetTags($layout->assets->early(PresentationContext::Admin)),
            'brand_head'=>$this->referenceBrandHead($layout,'','',false),
            'head_assets'=>$layout->assetTags($layout->assets->adminHead($workspace,$workspace&&isset($this->requiredAssets['admin_catalog']),$workspace&&isset($this->requiredAssets['minecraft_console'])))];
    }

    private function adminLogo():RenderedFragment
    {
        return RenderedFragment::capture(fn()=>print $this->brandLogo('admin-brand-logo','admin-logo.png'));
    }

    public function start_admin_page(string $title,array $menuItems,string $activePath,array $user):void
    {
        $layout=$this->layout(true);
        if($layout===null){$this->legacyStartAdminPage($title,$menuItems,$activePath,$user);return;}
        $panelHome=in_array('/admin',array_column($menuItems,'path'),true)?'/admin':(string)($menuItems[0]['path']??'/');
        $search=[];
        foreach($this->adminSearchItems as $item){
            $search[]=['href'=>$this->safeHref((string)$item['href']),'terms'=>strtolower($item['label'].' '.$item['description'].' '.$item['section'].' '.$item['keywords']),'label'=>(string)$item['label'],'section'=>(string)$item['section'],'description'=>(string)$item['description']];
        }
        $links=[];foreach($this->adminProfileLinks($user) as $link){$links[]=['href'=>$this->safeHref((string)$link['href']),'label'=>(string)$link['label']];}
        echo $layout->render('admin-open',$this->adminHead($layout,true)+[
            'title'=>$title,'mobile_menu'=>$this->referenceAdminMenu($layout,$menuItems,$activePath,true),
            'desktop_menu'=>$this->referenceAdminMenu($layout,$menuItems,$activePath,false),
            'panel_home'=>$this->safeHref($panelHome),'logo'=>$this->adminLogo(),
            'avatar'=>RenderedFragment::capture(fn()=>$this->renderAdminAvatar($user)),
            'user_name'=>(string)($user['name']??''),'user_role'=>(string)($this->adminRolePreview['label']??$user['role']??''),
            'search_items'=>$search,'profile_links'=>$links,'logout_action'=>$this->safeHref((string)($user['logout_action']??'')),
            'logout_token'=>(string)($user['logout_token']??''),'role_preview'=>RenderedFragment::capture(fn()=>$this->renderAdminRolePreview()),
        ]);
    }

    public function end_admin_page():void
    {
        $layout=$this->layout(true);
        if($layout===null){$this->legacyEndAdminPage();return;}
        echo $layout->render('admin-close',[
            'body_assets'=>$layout->assetTags($layout->assets->adminBody(isset($this->requiredAssets['admin_catalog']),isset($this->requiredAssets['minecraft_console']),isset($this->requiredAssets['charts']))),
            'schedule'=>RenderedFragment::capture(fn()=>$this->render_schedule_notice()),
        ]);
    }

    public function render_admin_login(string $action,array $identities,string $csrfToken,string $message='',string $variant='info'):void
    {
        $layout=$this->layout(true);
        if($layout===null){$this->legacyAdminLogin($action,$identities,$csrfToken,$message,$variant);return;}
        $providers=[];
        foreach($identities as $identity){
            $provider=strtolower((string)$identity['provider']);
            $href=$this->safeHref((string)($identity['href']??''));
            if(($identity['href']??'')!==''&&$href==='')continue;
            $providers[]=['provider'=>(string)$identity['provider'],'icon_class'=>'provider-icon provider-icon-'.$this->providerIconClass($provider),
                'icon'=>RenderedFragment::capture(fn()=>print $this->providerIcon($provider)),
                'label'=>(string)$identity['label'],'description'=>(string)$identity['description'],
                'href'=>$href,'subject'=>(string)($identity['subject']??'')];
        }
        echo $layout->render('admin-login',$this->adminHead($layout)+[
            'action'=>$this->safeHref($action),'token'=>$csrfToken,'message'=>$message,'variant'=>in_array($variant,['success','danger','warning','info'],true)?$variant:'info',
            'logo'=>$this->adminLogo(),'providers'=>$providers,'schedule'=>RenderedFragment::capture(fn()=>$this->render_schedule_notice()),
        ]);
    }

    public function render_admin_access_state(int $status,string $title,string $message,string $actionHref,string $actionLabel):void
    {
        $layout=$this->layout(true);
        if($layout===null){$this->legacyAdminAccessState($status,$title,$message,$actionHref,$actionLabel);return;}
        echo $layout->render('admin-access-state',$this->adminHead($layout)+[
            'status'=>(string)$status,'title'=>$title,'message'=>$message,'action_href'=>$this->safeHref($actionHref),'action_label'=>$actionLabel,
            'role_preview'=>RenderedFragment::capture(fn()=>$this->renderAdminRolePreview()),'schedule'=>RenderedFragment::capture(fn()=>$this->render_schedule_notice()),
        ]);
    }

    public function render_admin_identities(array $user,array $providers,string $unlinkAction,string $csrfToken,string $message='',string $variant='info'):void
    {
        $layout=$this->layout(true);
        if($layout===null){$this->legacyAdminIdentities($user,$providers,$unlinkAction,$csrfToken,$message,$variant);return;}
        $model=[];foreach($providers as $provider){$model[]=['label'=>(string)$provider['label'],'name'=>(string)$provider['name'],'linked'=>(bool)$provider['linked'],'configured'=>(bool)$provider['configured'],'link_href'=>'index.php?route=/admin/identity/'.rawurlencode((string)$provider['name']).'/link'];}
        echo $layout->render('admin-identities',$this->adminHead($layout)+[
            'body_assets'=>$layout->assetTags($layout->assets->identitiesBody()),'role_preview'=>RenderedFragment::capture(fn()=>$this->renderAdminRolePreview()),
            'logo'=>$this->adminLogo(),'user_name'=>(string)($user['name']??''),'user_role'=>(string)($user['role']??''),'message'=>$message,
            'variant'=>in_array($variant,['success','danger','warning','info'],true)?$variant:'info','unlink_action'=>$this->safeHref($unlinkAction),'token'=>$csrfToken,
            'providers'=>$model,'schedule'=>RenderedFragment::capture(fn()=>$this->render_schedule_notice()),
        ]);
    }
}
