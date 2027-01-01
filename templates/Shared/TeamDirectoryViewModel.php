<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

/** Presentation-only normalization; TeamModule decides which member data is public. */
final class TeamDirectoryViewModel
{
    public static function from(array $model):array
    {
        $styles=[];
        foreach(['documentation.css','project-catalog.css','team-directory.css'] as $name){
            $path='/templates/shared/assets/css/'.$name;$styles[]=$path.'?v='.filemtime(dirname(__DIR__,2).$path);
        }
        $members=[];
        foreach($model['members']??[] as $entry){$identity=self::identity($entry,'avatar');$count=count($identity['tags']);
            $identity['tags']=array_slice($identity['tags'],0,4);
            $members[]=$identity+['href'=>'/team/member/'.rawurlencode((string)$entry['slug']),'summary'=>(string)($entry['summary']??''),'more'=>$count>4?(string)($count-4):''];}
        $person=$model['member']??[];$profile=$person!==[];$details=[];
        if($profile){
            $actions=[];foreach($person['actions']??[] as $action){$href=self::safeHref((string)($action['href']??''));$label=trim((string)($action['label']??''));
                if($href!==''&&$label!=='')$actions[]=['href'=>$href,'label'=>$label,'secondary'=>($action['variant']??'')==='secondary'];}
            $skills=[];foreach($person['skills']??[] as $skill){$level=trim((string)($skill['level']??''));$percent=max(0,min(100,(int)($skill['percent']??0)));
                if(preg_match('/^(\\d{1,3})\\s*%?$/u',$level,$match)===1){$percent=max(0,min(100,(int)$match[1]));$level=$percent.'%';}
                $skills[]=['name'=>(string)$skill['name'],'level'=>$level!==''?$level:$percent.'%','percent'=>(string)$percent];}
            $projects=[];foreach($person['projects']??[] as $project)$projects[]=['title'=>(string)$project['title'],'description'=>(string)($project['description']??'')];
            $bio=trim((string)($person['bio']??''));$email=trim((string)($person['contact_email']??''));$discord=trim((string)($person['contact_discord']??''));
            $discordUrl=preg_match('~^https://(?:www\\.)?discord(?:app)?\\.(?:com|gg)/~i',$discord)===1?$discord:'';
            $details[]=self::identity($person,'avatar_url')+['bio'=>$bio===''?[]:(preg_split('/\\r\\n|\\n\\r|\\r|\\n/',$bio)?:[]),'work'=>array_values(array_map('strval',$person['work']??[])),
                'skills'=>$skills,'projects'=>$projects,'actions'=>$actions,'contact'=>$email!==''||$discord!=='',
                'email'=>filter_var($email,FILTER_VALIDATE_EMAIL)!==false?'mailto:'.$email:'','discord_url'=>$discordUrl,'discord_label'=>$discordUrl===''?$discord:''];
        }
        return ['styles'=>$styles,'profile'=>$profile,'members'=>$members,'identity'=>$details];
    }

    private static function identity(array $entry,string $avatarKey):array
    {
        $name=(string)$entry['name'];$avatar=(string)($entry[$avatarKey]??'');$parts=preg_split('/\\s+/u',trim($name),-1,PREG_SPLIT_NO_EMPTY)?:['?'];
        $initials=mb_strtoupper(mb_substr($parts[0],0,1).(count($parts)>1?mb_substr($parts[count($parts)-1],0,1):''));
        return ['name'=>$name,'role'=>(string)($entry['role']??''),'avatar'=>preg_match('~^(?:https?://|/(?!/))~i',$avatar)===1?self::safeHref($avatar):'',
            'initials'=>$initials,'tags'=>array_values(array_map('strval',$entry['tags']??[]))];
    }

    private static function safeHref(string $href):string
    {
        return preg_match('~^(?:https?://|mailto:|/(?!/))~i',trim($href))===1?trim($href):'';
    }
}
