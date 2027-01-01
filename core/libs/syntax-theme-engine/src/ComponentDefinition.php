<?php

declare(strict_types=1);

namespace SyntaxTheme;

use InvalidArgumentException;

/** A code-defined component schema. Theme settings and request data cannot register templates. */
final readonly class ComponentDefinition
{
    public function __construct(
        public string $id,
        public array $fields,
        public array $contexts = [PresentationContext::Public, PresentationContext::Admin],
        public bool $allowOverrides = true,
        public array $assets = [],
    ) {
        if (!preg_match('/^[a-z][a-z0-9-]{0,80}$/D', $id) || $contexts === []) throw new InvalidArgumentException('Invalid component definition');
        foreach ($contexts as $context) if (!$context instanceof PresentationContext) throw new InvalidArgumentException('Invalid context');
        foreach ($assets as $asset) if (!is_string($asset)||!preg_match('/^[a-z][a-z0-9-]{0,80}$/D',$asset)) throw new InvalidArgumentException('Invalid asset ID');
        self::validateSchema($fields,0);
    }

    public function validate(PresentationContext $context, array $data): void
    {
        if (!in_array($context,$this->contexts,true)) throw new InvalidArgumentException('Component not permitted in this presentation context');
        self::validateRecord($this->fields,$data);
    }

    private static function validateSchema(array $fields,int $depth): void
    {
        if($depth>4) throw new InvalidArgumentException('Component schema too deep');
        foreach($fields as $name=>$type) {
            if(!is_string($name)||!preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/D',$name)) throw new InvalidArgumentException('Invalid field name');
            if(is_array($type)&&array_keys($type)===['records']&&is_array($type['records'])) {self::validateSchema($type['records'],$depth+1);continue;}
            if(!in_array($type,['string','bool','scalar-list','string-list','scalar-rows','fragment'],true)) throw new InvalidArgumentException('Invalid field schema');
        }
    }

    private static function validateRecord(array $fields,array $data): void
    {
        if(array_diff_key($fields,$data)||array_diff_key($data,$fields)) throw new InvalidArgumentException('Unexpected or missing component data');
        $scalar=static fn(mixed $v):bool=>is_scalar($v)||$v===null;
        $list=static fn(mixed $v,callable $predicate):bool=>is_array($v)&&array_is_list($v)&&count(array_filter($v,$predicate))===count($v);
        foreach($fields as $name=>$type){
            $value=$data[$name];
            if(is_array($type)){
                if(!is_array($value)||!array_is_list($value))throw new InvalidArgumentException('Invalid record list: '.$name);
                foreach($value as $record){if(!is_array($record))throw new InvalidArgumentException('Invalid record');self::validateRecord($type['records'],$record);}
                continue;
            }
            $valid=match($type){
                'string'=>is_string($value),'bool'=>is_bool($value),'fragment'=>$value instanceof RenderedFragment,
                'scalar-list'=>$list($value,$scalar),'string-list'=>$list($value,'is_string'),
                'scalar-rows'=>$list($value,static fn($row):bool=>$list($row,$scalar)),
            };
            if(!$valid)throw new InvalidArgumentException('Invalid component field: '.$name);
        }
    }
}
