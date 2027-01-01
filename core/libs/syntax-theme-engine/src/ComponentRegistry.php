<?php

declare(strict_types=1);

namespace SyntaxTheme;

use InvalidArgumentException;

final class ComponentRegistry
{
    /** @var array<string, ComponentDefinition> */
    private array $definitions=[];

    public function register(ComponentDefinition $definition): void
    {
        if (isset($this->definitions[$definition->id])) throw new InvalidArgumentException('Duplicate component: '.$definition->id);
        $this->definitions[$definition->id]=$definition;
    }

    public function get(string $id): ComponentDefinition
    {
        return $this->definitions[$id]??throw new InvalidArgumentException('Unknown component: '.$id);
    }
}
