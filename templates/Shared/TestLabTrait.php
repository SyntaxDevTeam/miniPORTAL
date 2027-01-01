<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

/** Widoki TestLabThemeInterface. Korzysta z zasobów GeneratorTrait. */
trait TestLabTrait
{
    public function render_test_overview(array $model, bool $fragment = false): void
    {
        if ($fragment) {
            $this->testLabView('test-overview', $model);
            return;
        }
        $this->testLabPage('test-overview', $model);
    }

    public function render_test_wizard(array $model): void
    {
        $this->testLabPage('test-wizard', $model);
    }

    public function render_test_report(array $model): void
    {
        $this->testLabPage('test-report', $model);
    }

    public function render_test_environment(array $model): void
    {
        $this->testLabPage('test-environment', $model);
    }

    /** @param array<string, mixed> $model */
    private function testLabPage(string $view, array $model): void
    {
        $this->generatorAsset('css', 'generator.css');
        $this->generatorAsset('css', 'test-lab.css');
        $this->testLabView($view, $model);
        $this->generatorAsset('js', 'test-lab.js');
    }

    /** @param array<string, mixed> $model */
    private function testLabView(string $view, array $model): void
    {
        $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        $console = static function (array $lines, string $empty, bool $follow = false) use ($escape): void {
            echo '<div class="lab-console" tabindex="0" role="log" aria-live="off" aria-label="Konsola serwera testowego"' . ($follow ? ' data-lab-console' : '') . '>';
            $show = static fn (array $line, string $tag = 'div'): string => '<' . $tag . ' class="lab-line' . ($line['tone'] === '' ? '' : ' is-' . $escape($line['tone'])) . '">'
                . ($line['time'] === '' ? '' : '<time>' . $escape($line['time']) . '</time> ') . $escape($line['text']) . '</' . $tag . '>';
            foreach ($lines as $line) {
                echo !isset($line['lines']) ? $show($line) : '<details class="lab-known">'
                    . $show(['text' => $line['text'] . ' (linie: ' . count($line['lines']) . ')'] + $line, 'summary') . implode('', array_map($show, $line['lines'])) . '</details>';
            }
            echo ($lines === [] ? '<p>' . $escape($empty) . '</p>' : '') . '</div>';
        };
        require __DIR__ . '/views/' . $view . '.php';
    }
}
