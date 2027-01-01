<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/**
 * Optional presentation capability: a project generator form with a live preview and
 * the staged progress of a background job. Modules pass data only; HTML, CSS and
 * JavaScript stay in templates/. Model contract: docs/PLUGIN_GENERATOR.md, section 7.5.
 */
interface GeneratorThemeInterface
{
    /** @param array<string, mixed> $model */
    public function render_generator_form(array $model): void;

    /**
     * Renders the job view. With $fragment the theme prints only the replaceable job
     * element, which the polling script requests again until the job is final.
     *
     * @param array<string, mixed> $model
     */
    public function render_job_progress(array $model, bool $fragment = false): void;
}
