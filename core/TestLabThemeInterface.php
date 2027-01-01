<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/**
 * Optional presentation capability: a test lab with a live view of the running test, a step
 * by step test form and a readable report. Modules pass data only; HTML, CSS and JavaScript
 * stay in templates/. Model contract: docs/SYNTAXLAB.md, section „Widoki panelu”.
 */
interface TestLabThemeInterface
{
    /**
     * The running test, the queue and the latest results. With $fragment the theme prints
     * only the replaceable element, which the polling script requests again.
     *
     * @param array<string, mixed> $model
     */
    public function render_test_overview(array $model, bool $fragment = false): void;

    /** @param array<string, mixed> $model */
    public function render_test_wizard(array $model): void;

    /** @param array<string, mixed> $model */
    public function render_test_report(array $model): void;

    /**
     * State of the server that runs plugin tests.
     *
     * @param array{tone: string, label: string, text: string, facts: array<string, string>, action: ?array{label: string, href: string}, trial: ?array{action: string, fields: array<string, string>}} $model
     */
    public function render_test_environment(array $model): void;
}
