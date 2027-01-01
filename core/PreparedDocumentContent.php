<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

use DOMDocument;
use DOMElement;
use RuntimeException;

/** An explicit PDF body value. Its HTML is produced from validated, pre-cleaned DOM or escaped plain text. */
final readonly class PreparedDocumentContent
{
    private const ELEMENTS=['p','br','strong','b','em','i','u','s','del','ul','ol','li','blockquote','h1','h2','h3','h4','h5','h6','table','thead','tbody','tfoot','tr','th','td','div','span','hr','pre','code','a','img','details','summary','sub','sup','kbd','mark','input'];
    private function __construct(private string $html){}

    public static function fromText(string $text):self
    {
        return new self(htmlspecialchars($text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'));
    }

    public static function fromPreparedDom(DOMDocument $document):self
    {
        $body=$document->getElementsByTagName('body')->item(0);
        if(!$body instanceof DOMElement)return new self('');
        foreach($body->getElementsByTagName('*') as $element){
            $tag=strtolower($element->tagName);
            if(!in_array($tag,self::ELEMENTS,true))throw new RuntimeException('Unexpected element in prepared PDF body');
            foreach($element->attributes as $attribute){
                $name=strtolower($attribute->name);$value=$attribute->value;
                $allowed=($tag==='a'&&$name==='href'&&preg_match('~\\A(?:https?://|mailto:)~i',$value)===1)
                    ||($tag==='img'&&$name==='alt')
                    ||($tag==='img'&&$name==='src'&&preg_match('~\\Adata:image/(?:png|jpeg|gif|webp);base64,~D',$value)===1);
                if(!$allowed)throw new RuntimeException('Unexpected attribute in prepared PDF body');
            }
        }
        $html='';foreach($body->childNodes as $node)$html.=$document->saveHTML($node);
        return new self($html);
    }

    public function html():string{return $this->html;}
}
