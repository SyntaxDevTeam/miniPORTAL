<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

use SyntaxTheme\{ComponentDefinition,ComponentEngine,ComponentRegistry,PresentationContext,RenderedFragment};

/** Formats layout ViewModels with the same portable SyntaxTheme component engine. */
final class ReferenceLayoutRenderer
{
    public readonly ReferenceAssetManifest $assets;
    private readonly ComponentEngine $engine;
    private ?ComponentEngine $sharedFallback=null;

    public function __construct(private readonly string $theme,private readonly PresentationContext $context,private readonly string $templatesPath=__DIR__.'/..')
    {
        $this->assets=new ReferenceAssetManifest($theme);
        $this->engine=$this->makeEngine(true);
    }

    public function render(string $id,array $data):string
    {
        try{return $this->engine->render($id,$data);}catch(\Twig\Error\Error|\RuntimeException $exception){
            // An optional skin override must not break the stable shared layout. The
            // already captured presentation fragments are reused; callbacks are not repeated.
            error_log('[miniPORTAL] reference_layout_shared_fallback view='.$id.' context='.$this->context->value.' exception='.$exception::class);
            return ($this->sharedFallback??=$this->makeEngine(false))->render($id,$data);
        }
    }

    public function fragment(string $id,array $data):RenderedFragment
    {
        return RenderedFragment::capture(function()use($id,$data):void{echo $this->render($id,$data);});
    }

    public function assetTags(array $assets):RenderedFragment
    {
        return RenderedFragment::capture(function()use($assets):void{echo $this->render('layout-assets',['assets'=>$assets]);});
    }

    private function makeEngine(bool $allowOverrides):ComponentEngine
    {
        $registry=new ComponentRegistry();$p=[PresentationContext::Public];$a=[PresentationContext::Admin];$both=[...$p,...$a];
        $fragment='fragment';$string='string';$bool='bool';
        $registry->register(new ComponentDefinition('layout-assets',['assets'=>['records'=>['url'=>$string,'kind'=>$string,'integrity'=>$string,'defer'=>$bool]]],$both,false));
        $registry->register(new ComponentDefinition('public-open',['language'=>$string,'title'=>$string,'description'=>$string,'keywords'=>$string,'brand_head'=>$fragment,'early_assets'=>$fragment,'head_assets'=>$fragment,'standalone'=>$bool,'scheme'=>$string,'home_grid'=>$bool,'navbar'=>$fragment],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('public-close',['footer'=>$fragment,'privacy'=>$fragment,'body_assets'=>$fragment,'analytics'=>$fragment,'schedule'=>$fragment],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-open',['title'=>$string,'brand_head'=>$fragment,'early_assets'=>$fragment,'head_assets'=>$fragment,'mobile_menu'=>$fragment,'desktop_menu'=>$fragment,'panel_home'=>$string,'logo'=>$fragment,'avatar'=>$fragment,'user_name'=>$string,'user_role'=>$string,'search_items'=>['records'=>['href'=>$string,'terms'=>$string,'label'=>$string,'section'=>$string,'description'=>$string]],'profile_links'=>['records'=>['href'=>$string,'label'=>$string]],'logout_action'=>$string,'logout_token'=>$string,'role_preview'=>$fragment],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-close',['body_assets'=>$fragment,'schedule'=>$fragment],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-login',['action'=>$string,'token'=>$string,'message'=>$string,'variant'=>$string,'logo'=>$fragment,'early_assets'=>$fragment,'brand_head'=>$fragment,'head_assets'=>$fragment,'providers'=>['records'=>['provider'=>$string,'icon_class'=>$string,'icon'=>$fragment,'label'=>$string,'description'=>$string,'href'=>$string,'subject'=>$string]],'schedule'=>$fragment],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-access-state',['status'=>$string,'title'=>$string,'message'=>$string,'action_href'=>$string,'action_label'=>$string,'early_assets'=>$fragment,'brand_head'=>$fragment,'head_assets'=>$fragment,'role_preview'=>$fragment,'schedule'=>$fragment],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-identities',['early_assets'=>$fragment,'brand_head'=>$fragment,'head_assets'=>$fragment,'body_assets'=>$fragment,'role_preview'=>$fragment,'logo'=>$fragment,'user_name'=>$string,'user_role'=>$string,'message'=>$string,'variant'=>$string,'unlink_action'=>$string,'token'=>$string,'providers'=>['records'=>['label'=>$string,'name'=>$string,'linked'=>$bool,'configured'=>$bool,'link_href'=>$string]],'schedule'=>$fragment],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('public-navbar',['fixed'=>$bool,'standalone'=>$bool,'brand_href'=>$string,'brand_name'=>$string,'logo'=>$fragment,'items'=>['records'=>['href'=>$string,'label'=>$string,'active'=>$bool,'no_boost'=>$bool,'boost_first'=>$bool]],'auth_href'=>$string,'auth_label'=>$string],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('public-footer',['default_credit'=>$bool,'custom_credit'=>$string,'year'=>$string,'home'=>$string,'name'=>$string,'version'=>$string,'links'=>['records'=>['href'=>$string,'label'=>$string]],'auth_href'=>$string,'auth_label'=>$string,'footer_text'=>$string],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('public-consent',['analytics'=>$bool,'privacy_href'=>$string],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('brand-head',['name'=>$string,'color'=>$string,'icons'=>['records'=>['rel'=>$string,'href'=>$string,'sizes'=>$string,'type'=>$string]],'robots'=>$string,'indexable'=>$bool,'meta'=>['records'=>['key'=>$string,'value'=>$string]],'canonical'=>$string,'social'=>['records'=>['property'=>$bool,'key'=>$string,'value'=>$string]],'has_json_ld'=>$bool,'json_ld'=>$fragment,'ads'=>$fragment],$both,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-menu',['mobile'=>$bool,'filter_id'=>$string,'groups'=>['records'=>['section'=>$string,'active'=>$bool,'open'=>$bool,'items'=>['records'=>['href'=>$string,'label'=>$string,'active'=>$bool,'current'=>$string,'svg'=>$bool,'icon'=>$fragment]]]]],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-table',['headers'=>'string-list','rows'=>'scalar-rows'],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-metric',['label'=>$string,'value'=>$string,'symbol'=>$string,'detail'=>$string,'tone'=>$string],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-fact-grid',['facts'=>['records'=>['label'=>$string,'value'=>$string,'detail'=>$string,'variant'=>$string]]],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-panel-actions',['actions'=>['records'=>['label'=>$string,'href'=>$string,'variant'=>$string]]],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-panel-open',['title'=>$string,'meta'=>$string],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-action-table',[
            'token'=>$string,'bulk_id'=>$string,'bulk_field'=>$string,'bulk_action'=>$string,'bulk_confirm'=>$string,'bulk_label'=>$string,
            'choice_name'=>$string,'choice_label'=>$string,'choice_options'=>['records'=>['value'=>$string,'label'=>$string]],
            'columns'=>['records'=>['label'=>$string,'sortable'=>$bool,'href'=>$string,'active'=>$bool,'symbol'=>$string]],
            'rows'=>['records'=>['selection'=>$string,'cells'=>['records'=>['value'=>$string,'tone'=>$string]],
                'actions'=>['records'=>['type'=>$string,'target'=>$string,'variant'=>$string,'label'=>$string,'confirm'=>$string,
                    'fields'=>['records'=>['name'=>$string,'value'=>$string]]]]]]],$a,$allowOverrides));
        $option=['value'=>$string,'label'=>$string,'selected'=>$bool];
        $registry->register(new ComponentDefinition('standard-form',['action'=>$string,'token'=>$string,'method'=>$string,'submit'=>$string,'file'=>$bool,'standalone'=>$bool,
            'fields'=>['records'=>['name'=>$string,'id'=>$string,'label'=>$string,'type'=>$string,'value'=>$string,'help'=>$string,'required'=>$bool,'checked'=>$bool,'half'=>$bool,
                'rows'=>$string,'size'=>$string,'has_accept'=>$bool,'accept'=>$string,'attributes'=>['records'=>['name'=>$string,'value'=>$string]],
                'options'=>['records'=>$option],'groups'=>['records'=>['label'=>$string,'options'=>['records'=>$option+['id'=>$string]]]],
                'cards'=>['records'=>['key'=>$string,'id'=>$string,'label'=>$string,'preview'=>$string,'description'=>$string,'selected'=>$bool]],'editor'=>$fragment]]],$both,$allowOverrides));
        $registry->register(new ComponentDefinition('richtext-field',['name'=>$string,'id'=>$string,'value'=>$string,'format'=>$string,'format_name'=>$string,'token'=>$string,'file_import'=>$bool,'code_examples'=>$bool,'import_asset'=>$string,'safe_value'=>$fragment],$both,$allowOverrides));
        $teamIdentity=['name'=>$string,'role'=>$string,'avatar'=>$string,'initials'=>$string,'tags'=>'string-list'];
        $registry->register(new ComponentDefinition('team-directory',['styles'=>'string-list','profile'=>$bool,
            'members'=>['records'=>$teamIdentity+['href'=>$string,'summary'=>$string,'more'=>$string]],
            'identity'=>['records'=>$teamIdentity+['bio'=>'string-list','work'=>'string-list','skills'=>['records'=>['name'=>$string,'level'=>$string,'percent'=>$string]],
                'projects'=>['records'=>['title'=>$string,'description'=>$string]],'actions'=>['records'=>['href'=>$string,'label'=>$string,'secondary'=>$bool]],
                'contact'=>$bool,'email'=>$string,'discord_url'=>$string,'discord_label'=>$string]]],$p,$allowOverrides));
        $articleLink=['href'=>$string,'name'=>$string];$choice=['value'=>$string,'label'=>$string,'selected'=>$bool];
        $registry->register(new ComponentDefinition('article-catalog',['styles'=>'string-list','query'=>$string,'category'=>$string,'language'=>$string,'results_title'=>$string,
            'first'=>$string,'last'=>$string,'total'=>$string,'grouped'=>$bool,'has_results'=>$bool,'topics'=>['records'=>$choice],'languages'=>['records'=>$choice],
            'filters'=>['records'=>['href'=>$string,'label'=>$string]],'items'=>['records'=>['href'=>$string,'title'=>$string,'summary'=>$string,'language'=>$string,'date'=>$string,'icon'=>$string,'accent'=>$string,'language_label'=>$string,
                'categories'=>['records'=>$articleLink],'course'=>$bool,'has_series'=>$bool,'series_count'=>$string,'series_single'=>$bool,'series_href'=>$string,'series_title'=>$string,'lesson_position'=>$string,'lesson_href'=>$string,'lesson_title'=>$string]],
            'page'=>$string,'pages'=>$string,'previous'=>$string,'next'=>$string],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('article-series',['styles'=>'string-list','back'=>$string,'title'=>$string,'description'=>$string,'language'=>$string,'accent'=>$string,'icon'=>$string,'start'=>$string,'count'=>$string,
            'single'=>$bool,'categories'=>['records'=>$articleLink],'lessons'=>['records'=>['href'=>$string,'title'=>$string,'language'=>$string,'summary'=>$string,'date'=>$string,'number'=>$string]]],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('document-header',['title'=>$string,'lead'=>$string,'eyebrow'=>$string,'path'=>$string,'url'=>$string,'download'=>$string,'tracking'=>$bool,'speech'=>$bool,
            'speech_language'=>$string,'narration'=>$string,'facebook'=>$string,'email'=>$string,'style'=>$string,'script'=>$string,'speech_script'=>$string],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('dashboard-widget-settings',['widgets'=>['records'=>['id'=>$string,'type'=>$string,'label'=>$string,'description'=>$string,'enabled'=>$bool]],'community'=>$bool,'token'=>$string,'visible'=>$string,'style'=>$string,'script'=>$string],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('public-navigation-editor',['items'=>['records'=>['id'=>$string,'prefix'=>$string,'field'=>$string,'default'=>$string,'label'=>$string,'href'=>$string,'order'=>$string,'main'=>$bool,'footer'=>$bool]],'token'=>$string,'main_count'=>$string,'footer_count'=>$string,'style'=>$string,'script'=>$string],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('public-page-content',['empty'=>$bool,'body'=>$fragment],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('rich-content',['body'=>$fragment],$both,$allowOverrides));
        $registry->register(new ComponentDefinition('content-navigation',['items'=>['records'=>['label'=>$string,'title'=>$string,'description'=>$string,'href'=>$string,'direction'=>$string,'disabled'=>$bool]]],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('code-examples',['python'=>$bool,'kotlin'=>$bool,'body'=>$fragment,'style'=>$string,'python_script'=>$string,'minimessage_script'=>$string,'kotlin_script'=>$string],$p,$allowOverrides));
        $workspaceRow=['key'=>$string,'label'=>$string,'path'=>$string,'section'=>$string,'custom_section'=>$string,'order'=>$string,'custom_order'=>$string,'type'=>$string,'description'=>$string,'visibility'=>$string,'default_visible'=>$bool];
        $registry->register(new ComponentDefinition('admin-workspace-editor',['menu'=>$bool,'token'=>$string,'categories'=>'string-list',
            'rows'=>['records'=>$workspaceRow],'menu_groups'=>['records'=>['category'=>$string,'items'=>['records'=>$workspaceRow]]],
            'shortcuts'=>['records'=>['path'=>$string,'label'=>$string,'section'=>$string,'selected'=>$bool]]],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-content-heading',['title'=>$string,'lead'=>$string,'breadcrumbs'=>['records'=>['label'=>$string,'href'=>$string,'current'=>$bool]],'has_actions'=>$bool,
            'actions'=>['records'=>['label'=>$string,'href'=>$string,'variant'=>$string]]],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-form-modal',['id'=>$string,'title'=>$string,'trigger'=>$string,'variant'=>$string,'form'=>$fragment],$a,$allowOverrides));
        $registry->register(new ComponentDefinition('admin-filter-modal',['id'=>$string,'title'=>$string,'form'=>$fragment,'clear'=>$fragment],$a,$allowOverrides));
        $homeButton=['href'=>$string,'label'=>$string,'no_boost'=>$bool];
        $registry->register(new ComponentDefinition('home-hero',['id'=>$string,'body'=>$fragment,'logo'=>$string,'signals'=>'string-list'],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('home-hero-body',['eyebrow'=>$string,'heading'=>$fragment,'acrostic'=>$bool,'acrostic_label'=>$string,'words'=>['records'=>['initial'=>$string,'rest'=>$string]],
            'body'=>$fragment,'buttons'=>['records'=>$homeButton],'widgets'=>['records'=>['body'=>$fragment]]],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('home-widget-card',['key'=>$string,'title'=>$string,'has_content'=>$bool,'body'=>$fragment,'href'=>$string,'button'=>$string,'show_button'=>$bool],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('home-widget-area',['widgets'=>['records'=>['body'=>$fragment]]],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('home-widget-uptime',['key'=>$string,'title'=>$string,'items'=>['records'=>['label'=>$string,'value'=>$string,'status'=>$string]]],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('home-widget-terminal',['authenticated'=>$bool,'title'=>$string,'input_id'=>$string,'hint_id'=>$string,'content'=>$string],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('home-section',['id'=>$string,'layout'=>$string,'cta'=>$bool,'eyebrow'=>$string,'heading'=>$fragment,'body'=>$fragment,'has_content'=>$bool,'has_buttons'=>$bool,'buttons'=>['records'=>$homeButton],
            'items'=>['records'=>['label'=>$string,'title'=>$string,'variant'=>$string,'width'=>$string,'number'=>$string,'body'=>$fragment,'buttons'=>['records'=>$homeButton]]],'contact'=>$fragment,'show_column_buttons'=>$bool],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('home-contact',['eyebrow'=>$string,'heading'=>$fragment,'has_content'=>$bool,'body'=>$fragment,'channels'=>['records'=>['body'=>$fragment]],'people'=>['records'=>['body'=>$fragment]]],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('home-contact-item',['person'=>$bool,'icon'=>$string,'icon_body'=>$fragment,'label'=>$string,'title'=>$string,'has_description'=>$bool,'description'=>$fragment,'has_buttons'=>$bool,'buttons'=>['records'=>$homeButton]],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('technology-strip',['id'=>$string,'title'=>$string,'eyebrow'=>$string,'has_content'=>$bool,'body'=>$fragment,'items'=>['records'=>['href'=>$string,'logo'=>$string,'title'=>$string,'initials'=>$string]],'style'=>$string,'script'=>$string],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('link-strip',['id'=>$string,'title'=>$string,'items'=>['records'=>['href'=>$string,'title'=>$string,'description'=>$string]],'style'=>$string,'script'=>$string],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('ui-header-open',['title'=>$string,'lead'=>$string,'eyebrow'=>$string],$p,$allowOverrides));
        $registry->register(new ComponentDefinition('ui-section-heading',['title'=>$string,'lead'=>$string],$both,$allowOverrides));
        $registry->register(new ComponentDefinition('ui-card-open',['title'=>$string,'label'=>$string,'disabled'=>$bool,'premium'=>$bool],$both,$allowOverrides));
        $registry->register(new ComponentDefinition('ui-text',['body'=>$fragment],$both,$allowOverrides));
        $registry->register(new ComponentDefinition('ui-button',['href'=>$string,'label'=>$string,'variant'=>$string,'no_boost'=>$bool],$both,$allowOverrides));
        $registry->register(new ComponentDefinition('ui-link-list',['two_column'=>$bool,'items'=>['records'=>['href'=>$string,'label'=>$string,'meta'=>$string]]],$both,$allowOverrides));
        $registry->register(new ComponentDefinition('ui-avatar',['size'=>$string,'url'=>$string,'initials'=>$string],$both,$allowOverrides));
        $registry->register(new ComponentDefinition('public-error-content',['status'=>$string,'summary'=>$string,'message'=>$string,'action'=>$fragment],$p,$allowOverrides));
        return new ComponentEngine($this->templatesPath,$this->theme,$this->context,$registry);
    }
}
