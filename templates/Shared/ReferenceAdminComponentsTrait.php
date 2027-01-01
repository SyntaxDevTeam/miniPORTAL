<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

/** Adapts the stable ThemeInterface to typed admin components, not module-specific markup. */
trait ReferenceAdminComponentsTrait
{
    public function render_admin_table(array $headers, array $rows): void
    {
        $layout=$this->layout(true);
        if($layout===null){$this->legacyRenderAdminTable($headers,$rows);return;}
        echo $layout->render('admin-table',['headers'=>array_values(array_map('strval',$headers)),
            'rows'=>array_values(array_map(static fn(array $row):array=>array_values(array_map('strval',$row)),$rows))]);
    }

    public function render_admin_metric(string $label,string $value,string $symbol,string $detail='',string $tone=''):void
    {
        $layout=$this->layout(true);
        if($layout===null){$this->legacyRenderAdminMetric($label,$value,$symbol,$detail,$tone);return;}
        echo $layout->render('admin-metric',['label'=>$label,'value'=>$value,'symbol'=>substr($symbol,0,3),'detail'=>$detail,'tone'=>$this->adminStatusTone($tone)]);
    }

    public function render_admin_fact_grid(array $facts):void
    {
        $layout=$this->layout(true);
        if($layout===null){$this->legacyRenderAdminFactGrid($facts);return;}
        $model=[];
        foreach($facts as $fact){$variant=$fact['variant']??'';$model[]=['label'=>(string)$fact['label'],'value'=>(string)$fact['value'],
            'detail'=>(string)($fact['detail']??''),'variant'=>in_array($variant,['success','warning'],true)?$variant:''];}
        echo $layout->render('admin-fact-grid',['facts'=>$model]);
    }

    public function render_admin_panel_actions(array $actions):void
    {
        $layout=$this->layout(true);
        if($layout===null){$this->legacyRenderAdminPanelActions($actions);return;}
        $model=[];
        foreach($actions as $action){$model[]=['label'=>(string)$action['label'],'href'=>$this->safeHref((string)$action['href']),
            'variant'=>$this->buttonVariant((string)($action['variant']??'outline-light'))];}
        echo $layout->render('admin-panel-actions',['actions'=>$model]);
    }

    public function start_admin_panel(string $title,string $meta=''):void
    {
        $layout=$this->layout(true);
        if($layout===null){$this->legacyStartAdminPanel($title,$meta);return;}
        echo $layout->render('admin-panel-open',compact('title','meta'));
    }

    public function render_admin_action_table(array $headers,array $rows,string $csrfToken,?array $bulkAction=null):void
    {
        $layout=$this->layout(true);
        if($layout===null){$this->legacyRenderAdminActionTable($headers,$rows,$csrfToken,$bulkAction);return;}
        static $bulkSequence=0;
        $bulkId='';$bulkField='ids[]';$bulkActionUrl='';$bulkConfirm='';$bulkLabel='';$choiceName='';$choiceLabel='';$options=[];
        if($bulkAction!==null&&($bulkAction['action']??'')!==''){
            $bulkActionUrl=(string)$bulkAction['action'];
            $bulkId='admin-bulk-'.substr(hash('sha256',$bulkActionUrl.(string)($bulkAction['label']??'')),0,12).'-'.(++$bulkSequence);
            $candidate=(string)($bulkAction['field']??'ids[]');
            $bulkField=preg_match('/^[A-Za-z0-9_-]+\[\]$/',$candidate)===1?$candidate:'ids[]';
            $bulkConfirm=(string)($bulkAction['confirm']??'');$bulkLabel=(string)($bulkAction['label']??'Wykonaj dla zaznaczonych');
            if(isset($bulkAction['choice'])){$choice=$bulkAction['choice'];$choiceName=(string)$choice['name'];$choiceLabel=(string)$choice['label'];
                foreach($choice['options'] as $value=>$label){$options[]=['value'=>(string)$value,'label'=>(string)$label];}}
        }
        $columns=[];
        foreach($headers as $header){
            if(is_array($header)){$direction=in_array(($header['direction']??''),['asc','desc'],true)?$header['direction']:'';
                $columns[]=['label'=>(string)$header['label'],'sortable'=>true,'href'=>(string)$header['href'],'active'=>$direction!=='',
                    'symbol'=>($header['reset']??false)?'↺':($direction==='asc'?'↑':($direction==='desc'?'↓':'↕'))];}
            else{$columns[]=['label'=>(string)$header,'sortable'=>false,'href'=>'','active'=>false,'symbol'=>''];}
        }
        $records=[];
        foreach($rows as $row){$cells=[];$actions=[];
            foreach($row['cells'] as $index=>$cell){$cells[]=['value'=>(string)$cell,'tone'=>$this->adminStatusTone((string)($row['cell_tones'][$index]??''))];}
            foreach($row['actions'] as $action){
                $type=($action['modal']??'')!==''?'modal':(isset($action['href'])?'link':(isset($action['action'])?'post':''));
                if($type==='')continue;
                $target=match($type){'modal'=>preg_replace('/[^A-Za-z0-9_-]/','',(string)$action['modal'])??'','link'=>(string)$action['href'],'post'=>(string)$action['action']};
                $fields=[];
                if($type==='post'){foreach($action['fields']??[] as $name=>$value){$fields[]=['name'=>(string)$name,'value'=>(string)$value];}}
                $actions[]=['type'=>$type,'target'=>$target,'variant'=>$this->buttonVariant((string)($action['variant']??'outline-light')),
                    'label'=>(string)$action['label'],'confirm'=>(string)($action['confirm']??''),'fields'=>$fields];
            }
            $records[]=['selection'=>(string)($row['selection_value']??''),'cells'=>$cells,'actions'=>$actions];
        }
        echo $layout->render('admin-action-table',['token'=>$csrfToken,'bulk_id'=>$bulkId,'bulk_field'=>$bulkField,'bulk_action'=>$bulkActionUrl,
            'bulk_confirm'=>$bulkConfirm,'bulk_label'=>$bulkLabel,'choice_name'=>$choiceName,'choice_label'=>$choiceLabel,
            'choice_options'=>$options,'columns'=>$columns,'rows'=>$records]);
    }

    /** Standard form ViewModel; older specialized editors remain compatibility views until migrated. */
    public function render_form(string $action,array $fields,string $submitLabel,string $csrfToken='',string $method='post'):void
    {
        $layout=$this->layout($this->componentContext===\SyntaxDevTeam\Cms\Core\ThemeContext::Admin);
        if($layout===null||array_any($fields,static fn(array $field):bool=>in_array($field['type']??'text',['plugin_build_picker'],true))){
            $this->legacyRenderForm($action,$fields,$submitLabel,$csrfToken,$method);return;
        }
        $records=[];$hasFile=false;
        foreach($fields as $field){
            $name=(string)$field['name'];$id=(string)($field['id']??$name);$label=(string)($field['label']??'');$type=(string)($field['type']??'text');
            if(!in_array($type,['hidden','heading','checkbox','switch','textarea','select','option_cards','multiselect','checkbox_groups','richtext','file','text','email','password','number','url','date','datetime-local','color'],true))$type='text';
            $value=(string)($field['value']??'');$help=(string)($field['help']??'');$attributes=[];
            if(isset($field['maxlength']))$attributes[]=['name'=>'maxlength','value'=>(string)max(1,min(10000,(int)$field['maxlength']))];
            foreach(['autocomplete','inputmode','placeholder','min','max','step','pattern'] as $attr){if(isset($field[$attr])&&trim((string)$field[$attr])!=='')$attributes[]=['name'=>$attr,'value'=>(string)$field[$attr]];}
            if($help!=='')$attributes[]=['name'=>'aria-describedby','value'=>$id.'-help'];
            $selectedValues=array_map('strval',$field['values']??[]);
            $optionModel=static function(array $choices)use($type,$field,$selectedValues):array{
                $out=[];foreach($choices as $key=>$caption){$out[]=['value'=>(string)$key,'label'=>(string)$caption,'selected'=>$type==='select'?(string)$key===($field['value']??''):in_array((string)$key,$selectedValues,true)];}return $out;};
            $options=$optionModel($field['options']??[]);$groups=[];
            foreach($field['groups']??[] as $groupLabel=>$choices){
                $groupId=$name.'-'.substr(hash('sha256',(string)$groupLabel),0,10);$groupOptions=[];
                foreach($optionModel($choices) as $option){$groupOptions[]=$option+['id'=>$groupId.'-'.substr(hash('sha256',$option['value']),0,10)];}
                $groups[]=['label'=>(string)$groupLabel,'options'=>$groupOptions];
            }
            $cards=[];
            foreach($field['cards']??[] as $card){$key=(string)($card['key']??'');if($key==='')continue;
                $cards[]=['key'=>$key,'id'=>$id.'-'.substr(hash('sha256',$key),0,10),'label'=>(string)($card['label']??$key),
                    'preview'=>preg_replace('/[^a-z0-9_-]/i','',(string)($card['preview']??'default'))?:'default',
                    'description'=>(string)($card['description']??''),'selected'=>$key===$value];}
            $editor=\SyntaxTheme\RenderedFragment::capture(static fn()=>null);
            if($type==='richtext'){
                $format=(new \SyntaxDevTeam\Cms\Core\ContentRenderer())->normalizeFormat((string)($field['format_value']??'html'));
                $safe=(new \SyntaxDevTeam\Cms\Core\RichTextSanitizer())->sanitize($format==='html'?$value:'');
                $editor=$layout->fragment('richtext-field',['name'=>$name,'id'=>$id,'value'=>$value,'format'=>$format,
                    'format_name'=>(string)($field['format_name']??$name.'_format'),'token'=>$csrfToken,
                    'file_import'=>($field['file_import']??false)===true,'code_examples'=>($field['code_examples']??false)===true,
                    'import_asset'=>$this->adminWorkspaceAsset('js/richtext-file-import.js'),
                    'safe_value'=>\SyntaxTheme\RenderedFragment::capture(static fn()=>print $safe)]);
            }
            $hasFile=$hasFile||$type==='file';
            $records[]=['name'=>$name,'id'=>$id,'label'=>$label,'type'=>$type,'value'=>$value,'help'=>$help,
                'required'=>(bool)($field['required']??false),'checked'=>(bool)($field['checked']??false),'half'=>($field['width']??'')==='half',
                'attributes'=>$attributes,'rows'=>(string)max(2,min(20,(int)($field['rows']??5))),
                'size'=>(string)max(3,min(12,count($options))),'has_accept'=>isset($field['accept']),'accept'=>(string)($field['accept']??''),
                'options'=>$options,'groups'=>$groups,'cards'=>$cards,'editor'=>$editor];
        }
        echo $layout->render('standard-form',['action'=>$action,'token'=>$csrfToken,'method'=>strtolower($method)==='get'?'get':'post',
            'submit'=>$submitLabel,'file'=>$hasFile,'standalone'=>$this->publicStandalone,'fields'=>$records]);
    }

}
