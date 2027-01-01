<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

use SyntaxDevTeam\Cms\Core\{ComponentRenderer, SyntaxThemeComponentRenderer, ThemeComponent, ThemeContext};

trait ComponentViewsTrait
{
    private ThemeContext $componentContext = ThemeContext::Public;
    private ?ComponentRenderer $componentRenderer = null;

    private function renderComponent(ThemeComponent $component, array $data): void
    {
        echo ($this->componentRenderer ??= new SyntaxThemeComponentRenderer(self::COMPONENT_THEME, $this->componentContext))->render($component, $data);
    }

    public function render_alert(string $message, string $variant = 'info'): void
    {
        $this->renderComponent(ThemeComponent::Alert, compact('message', 'variant'));
    }

    public function render_table(array $headers, array $rows): void
    {
        $this->renderComponent(ThemeComponent::Table, compact('headers', 'rows'));
    }

    public function render_loading_state(string $id, string $label, string $variant = 'panel'): void
    {
        $this->renderComponent(ThemeComponent::Loading, compact('id', 'label', 'variant'));
    }
}
