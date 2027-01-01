<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

use RuntimeException;

/** Closed set of first migrated component contracts. Extend with validated ViewModels, not raw paths. */
enum ThemeComponent: string
{
    case Alert = 'alert';
    case Table = 'table';
    case Loading = 'loading';
    case DashboardShell = 'dashboard-shell';
    case ReleaseChangelog = 'release-changelog';
    case Redirect = 'redirect';
    case ArticleDocument = 'article-document';

    public function requiredFields(): array
    {
        return match ($this) {
            self::Alert => ['message','variant'],
            self::Table => ['headers','rows'],
            self::Loading => ['id','label','variant'],
            self::DashboardShell => ['loading'],
            self::ReleaseChangelog => ['items'],
            self::Redirect => ['target'],
            self::ArticleDocument => ['title','category','date','summary','url','sanitizedContent'],
        };
    }

    public function adminOnly(): bool
    {
        return in_array($this, [self::DashboardShell, self::ReleaseChangelog], true);
    }

    public function allowsThemeOverride(): bool
    {
        // HTTP/documents use fixed presentation formats, separate from website skins.
        return !in_array($this, [self::Redirect, self::ArticleDocument], true);
    }
    public function assertData(ThemeContext $context, array $data): void
    {
        if ($this->adminOnly() && $context !== ThemeContext::Admin) {
            throw new RuntimeException('Component requires admin presentation context');
        }
        if (array_diff($this->requiredFields(), array_keys($data)) || array_diff(array_keys($data), $this->requiredFields())) {
            throw new RuntimeException('Invalid component fields: ' . $this->value);
        }
        $string = static fn (mixed $value): bool => is_string($value);
        $strings = static fn (array $keys): bool => count(array_filter($keys, static fn (string $key): bool => is_string($data[$key]))) === count($keys);
        $valid = match ($this) {
            ThemeComponent::Alert => $strings(['message', 'variant']),
            ThemeComponent::Loading => $strings(['id', 'label', 'variant']),
            ThemeComponent::Table => is_array($data['headers']) && is_array($data['rows'])
                && count(array_filter($data['headers'], 'is_scalar')) === count($data['headers'])
                && count(array_filter($data['rows'], static fn ($row): bool => is_array($row) && count(array_filter($row, static fn ($cell): bool => is_scalar($cell) || $cell === null)) === count($row))) === count($data['rows']),
            ThemeComponent::DashboardShell => $data['loading'] instanceof \Closure,
            ThemeComponent::ReleaseChangelog => is_array($data['items']) && count(array_filter($data['items'], $string)) === count($data['items']),
            ThemeComponent::Redirect => $string($data['target']) && str_starts_with($data['target'], '/') && !str_starts_with($data['target'], '//') && !str_contains($data['target'], chr(92)) && !preg_match('/[[:cntrl:] ]/', $data['target']),
            ThemeComponent::ArticleDocument => $strings(['title', 'category', 'summary', 'url']) && $data['sanitizedContent'] instanceof PreparedDocumentContent
                && ($data['date'] === null || is_string($data['date'])),
        };
        if (!$valid) {
            throw new RuntimeException('Invalid view data: ' . $this->value);
        }
    }

}
