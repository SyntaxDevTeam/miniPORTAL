<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

trait ArticleThemeTrait
{
    private array $articlePageMetadata = [];
    private string $pageLanguage = 'und';

    public function start_article_page(string $title, string $description, array $metadata, bool $indexable = true): void
    {
        $this->articlePageMetadata = $metadata;
        try {
            $this->start_page($title, $description, $indexable);
        } finally {
            $this->articlePageMetadata = [];
        }
    }

    public function set_page_language(string $language): void
    {
        $this->pageLanguage = in_array($language, ['pl', 'en'], true) ? $language : 'und';
    }

    private function publicPageLanguage(): string
    {
        $language = $this->articlePageMetadata['language'] ?? $this->pageLanguage;

        return $language === 'und' ? $this->publicLanguage : $language;
    }

    private function publicCanonicalUrl(): string
    {
        return $this->publicUrl === '' ? '' : $this->publicUrl . ($this->articlePageMetadata['path'] ?? $this->publicPath);
    }

    private function renderPublicSocialType(): void
    {
        $article = isset($this->articlePageMetadata['published']);
        $locale = match ($this->articlePageMetadata['language'] ?? $this->pageLanguage) {
            'en' => str_starts_with($this->publicLocale, 'en_') ? $this->publicLocale : 'en_US',
            'pl' => 'pl_PL',
            default => $this->publicLocale,
        };
        echo '<meta property="og:type" content="' . ($article ? 'article' : 'website') . '">';
        echo '<meta property="og:locale" content="' . $this->escape($locale) . '">';
        if ($article) {
            echo '<meta property="article:published_time" content="' . $this->escape($this->articlePageMetadata['published']) . '">';
            echo '<meta property="article:modified_time" content="' . $this->escape($this->articlePageMetadata['modified']) . '">';
        }
    }

    public function render_article_catalog(array $model): void
    {
        $layout=method_exists($this,'layout')?$this->layout(false):null;
        if($layout!==null){echo $layout->render('article-catalog',ArticleViewModel::catalog($model));return;}
        $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        foreach (['documentation.css', 'article-catalog.css'] as $stylesheet) {
            $path = '/templates/shared/assets/css/' . $stylesheet;
            echo '<link rel="stylesheet" href="' . $path . '?v=' . filemtime(dirname(__DIR__, 2) . $path) . '">';
        }
        require __DIR__ . '/views/article-catalog.php';
    }

    public function render_article_series(array $model): void
    {
        $layout=method_exists($this,'layout')?$this->layout(false):null;
        if($layout!==null){echo $layout->render('article-series',ArticleViewModel::series($model));return;}
        $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        foreach (['documentation.css', 'article-catalog.css'] as $stylesheet) {
            $path = '/templates/shared/assets/css/' . $stylesheet;
            echo '<link rel="stylesheet" href="' . $path . '?v=' . filemtime(dirname(__DIR__, 2) . $path) . '">';
        }
        require __DIR__ . '/views/article-series.php';
    }
}
