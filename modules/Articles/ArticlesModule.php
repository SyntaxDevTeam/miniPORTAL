<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Modules\Articles;

use DateTimeImmutable;
use DomainException;
use PDOException;
use SyntaxDevTeam\Cms\Core\AdminMenuRegistry;
use SyntaxDevTeam\Cms\Core\ArticleThemeInterface;
use SyntaxDevTeam\Cms\Core\ContentRenderer;
use SyntaxDevTeam\Cms\Core\HookProviderInterface;
use SyntaxDevTeam\Cms\Core\HookRegistry;
use SyntaxDevTeam\Cms\Core\ModuleInterface;
use SyntaxDevTeam\Cms\Core\PublicNavigationProviderInterface;
use SyntaxDevTeam\Cms\Core\PublicNavigationRegistry;
use SyntaxDevTeam\Cms\Core\Request;
use SyntaxDevTeam\Cms\Core\Router;
use SyntaxDevTeam\Cms\Core\Security;
use SyntaxDevTeam\Cms\Core\SeoIndex;
use SyntaxDevTeam\Cms\Core\SeoProviderInterface;
use SyntaxDevTeam\Cms\Core\PublicAnalyticsThemeInterface;
use SyntaxDevTeam\Cms\Core\ThemeInterface;
use SyntaxDevTeam\Cms\Core\TemplateCacheInterface;
use SyntaxDevTeam\Cms\Modules\CoreAuth\AdminAccessGate;
use SyntaxDevTeam\Cms\Modules\CoreAuth\AuditLogService;
use SyntaxDevTeam\Cms\Modules\CoreAuth\AuthService;
use SyntaxDevTeam\Cms\Modules\CoreAuth\User;
use SyntaxDevTeam\Cms\Core\MediaReference;
use SyntaxDevTeam\Cms\Core\MediaCatalogInterface;

final class ArticlesModule implements ModuleInterface, PublicNavigationProviderInterface, SeoProviderInterface, HookProviderInterface
{
    private const SUMMARY_LIMIT = 1000;
    private const SERIES_DESCRIPTION_LIMIT = 1000;
    private const SERIES_POSITION_LIMIT = 65535;
    private const SCHEMA_UPDATE_MESSAGE = 'Serie, kolory i ikony kategorii wymagają aktualizacji modułu Artykuły do wersji 1.10.0 w menedżerze modułów.';
    private const LANGUAGES = ['pl' => 'Polski', 'en' => 'English', 'und' => 'Unspecified'];
    /** Path segments of /articles that a category slug may not take: routes and language codes. */
    private const RESERVED_CATEGORY_SLUGS = ['series', 'code-runner', 'page', 'pl', 'en', 'und'];
    private const RESERVED_SLUG_MESSAGE = 'Ten slug jest zarezerwowany w adresach katalogu artykułów (series, code-runner, page, pl, en, und). Wybierz inny.';
    /** Closed palette: the module stores a token and every theme maps it to colors. */
    public const ACCENTS = [
        'blue' => 'Niebieski',
        'violet' => 'Fioletowy',
        'teal' => 'Turkusowy',
        'green' => 'Zielony',
        'amber' => 'Bursztynowy',
        'orange' => 'Pomarańczowy',
        'rose' => 'Różowy',
        'slate' => 'Grafitowy',
    ];
    private const STATUSES = [
        'draft' => 'Szkic',
        'published' => 'Opublikowany',
        'hidden' => 'Ukryty',
        'archived' => 'Zarchiwizowany',
    ];
    private const BULK_ACTIONS = [
        'category' => ['Zmień kategorię', 'articles.edit'],
        'language' => ['Zmień język', 'articles.edit'],
        'series' => ['Dodaj do serii', 'articles.edit'],
        'series_remove' => ['Usuń z serii', 'articles.edit'],
        'publish' => ['Opublikuj', 'articles.publish'],
        'hide' => ['Ukryj', 'articles.publish'],
        'archive' => ['Archiwizuj', 'articles.publish'],
        'restore' => ['Przywróć do szkiców', 'articles.publish'],
        'delete' => ['Usuń trwale', 'articles.delete'],
    ];

    private readonly \SyntaxDevTeam\Cms\Core\ComponentRenderer $components;

    public function __construct(
        private readonly ThemeInterface $theme,
        private readonly AdminMenuRegistry $menu,
        private readonly ArticleRepository $articles,
        private readonly AuthService $auth,
        private readonly AdminAccessGate $access,
        private readonly Security $security,
        private readonly AuditLogService $audit,
        private readonly TemplateCacheInterface $templateCache,
        private readonly ?MediaCatalogInterface $mediaAssets = null,
        private readonly ?HookRegistry $hooks = null,
        private readonly string $publicUrl = '',
        ?\SyntaxDevTeam\Cms\Core\ComponentRenderer $components = null,
    ) {
        $this->components = $components ?? new \SyntaxDevTeam\Cms\Core\TrustedTemplateComponentRenderer();
    }

    public function id(): string
    {
        return 'articles';
    }

    public function version(): string
    {
        return '1.11.0';
    }

    public function dependencies(): array
    {
        return ['core_auth'];
    }

    public function isProtected(): bool
    {
        return false;
    }

    public function requiredPermissions(): array
    {
        return ['articles.view'];
    }

    public function registerAdminMenu(AdminMenuRegistry $menu): void
    {
        $menu->add('Treść', 'Artykuły', '/admin/articles', 'AR', 'articles.view', 30);
    }

    public function registerPublicNavigation(PublicNavigationRegistry $navigation): void
    {
        $navigation->add('articles.index', 'Articles', '/articles', 'none', 50);
    }

    public function registerRoutes(Router $router): void
    {
        $router->get('/articles/code-runner', fn (Request $request) => $this->renderCodeRunner($request));
        $router->get('/articles', fn (Request $request) => $this->renderPublicList($request));
        $router->get('/articles/series/{slug}', fn (Request $request) => $this->renderPublicSeries($request->routeString('slug')));
        // Friendly catalogue filters: /articles/{category}/{lang}/page/{n}, every part optional.
        foreach (['/{first}', '/{first}/{second}', '/{first}/{second}/{third}', '/{first}/{second}/{third}/{fourth}'] as $pattern) {
            $router->get('/articles' . $pattern, fn (Request $request) => $this->renderPublicFilterPath($request));
        }
        $router->get('/article', fn (Request $request) => $this->renderPublicArticle($request));
        $router->post('/article/{slug}/statistics', fn (Request $request) => $this->trackBrowserEvent($request));
        $router->get('/article/{slug}/pdf', fn (Request $request) => $this->downloadPdf($request));
        $router->get('/article/{slug}', fn (Request $request) => $this->renderPublicArticleSlug($request->routeString('slug')));
        $router->get('/admin/articles', fn (Request $request) => $this->guard(
            $request,
            'articles.view',
            fn () => $this->renderList(request: $request)
        ));
        $router->post('/admin/articles/bulk', fn (Request $request) => $this->guard(
            $request,
            'articles.view',
            fn () => $this->bulk($request)
        ));
        $router->get('/admin/articles/create', fn (Request $request) => $this->guard(
            $request,
            'articles.create',
            fn () => $this->renderForm()
        ));
        $router->post('/admin/articles/create', fn (Request $request) => $this->guard(
            $request,
            'articles.create',
            fn () => $this->create($request)
        ));
        $router->get('/admin/articles/edit', fn (Request $request) => $this->guard(
            $request,
            'articles.edit',
            fn () => $this->renderEdit($request)
        ));
        $router->post('/admin/articles/edit', fn (Request $request) => $this->guard(
            $request,
            'articles.edit',
            fn () => $this->update($request)
        ));
        $router->post('/admin/articles/publish', fn (Request $request) => $this->guard(
            $request,
            'articles.publish',
            fn () => $this->changePublication($request)
        ));
        $router->post('/admin/articles/delete', fn (Request $request) => $this->guard(
            $request,
            'articles.delete',
            fn () => $this->delete($request)
        ));
        $router->get('/admin/articles/categories', fn (Request $request) => $this->guard(
            $request,
            'articles.edit',
            fn () => $this->renderCategories()
        ));
        $router->post('/admin/articles/categories/create', fn (Request $request) => $this->guard(
            $request,
            'articles.edit',
            fn () => $this->createCategory($request)
        ));
        $router->get('/admin/articles/series', fn (Request $request) => $this->guard(
            $request,
            'articles.edit',
            fn () => $this->renderSeriesList()
        ));
        $router->post('/admin/articles/series/create', fn (Request $request) => $this->guard(
            $request,
            'articles.edit',
            fn () => $this->saveSeries($request, null)
        ));
        $router->get('/admin/articles/series/edit', fn (Request $request) => $this->guard(
            $request,
            'articles.edit',
            fn () => $this->renderSeriesEdit($request->queryInt('id') ?? 0)
        ));
        $router->post('/admin/articles/series/edit', fn (Request $request) => $this->guard(
            $request,
            'articles.edit',
            fn () => $this->saveSeries($request, $request->postInt('id') ?? 0)
        ));
        $router->post('/admin/articles/series/delete', fn (Request $request) => $this->guard(
            $request,
            'articles.delete',
            fn () => $this->deleteSeries($request)
        ));
        $router->get('/admin/articles/categories/edit', fn (Request $request) => $this->guard(
            $request,
            'articles.edit',
            fn () => $this->renderCategoryEdit($request->queryInt('id') ?? 0)
        ));
        $router->post('/admin/articles/categories/edit', fn (Request $request) => $this->guard(
            $request,
            'articles.edit',
            fn () => $this->updateCategory($request)
        ));
        $router->post('/admin/articles/categories/delete', fn (Request $request) => $this->guard(
            $request,
            'articles.delete',
            fn () => $this->deleteCategory($request)
        ));
    }

    public function registerHooks(HookRegistry $hooks): void
    {
        $hooks->addFilter(\SyntaxDevTeam\Cms\Core\PublicSearch::HOOK, function (array $groups, \SyntaxDevTeam\Cms\Core\PublicSearch $search): array {
            $groups[] = $search->group($search->label('Artykuły', 'Articles'), array_map(static fn (array $article): array => [
                'href' => '/article/' . rawurlencode((string) $article['slug']),
            ] + $article, $this->articles->searchCandidates($search)));

            return $groups;
        });
        $hooks->addAction('articles.public.attachment_downloaded', fn (int $article) => $this->track('downloads', $article, $this->auth->actualUser()));
    }

    private function trackBrowserEvent(Request $request): void
    {
        header('Cache-Control: private, no-store');
        $event = $request->header('X-Article-Event');
        $column = match ($event) {
            'view' => 'views',
            'share' => 'shares',
            default => null,
        };
        $slug = $request->routeString('slug');
        if ($column === null || !preg_match('/\A[a-z0-9-]{1,191}\z/', $slug)) {
            http_response_code(400);
            return;
        }

        // The custom header keeps cross-origin forms from submitting events.
        $this->track($column, $slug, $this->auth->actualUser());
        http_response_code(204);
    }

    private function track(string $column, string|int $article, ?User $user): void
    {
        if ($user !== null && in_array('owner', $user->roles, true)) {
            return;
        }

        try {
            $this->articles->incrementStatistic($column, $article);
        } catch (\PDOException $exception) {
            error_log('miniPORTAL article statistics unavailable: ' . $exception->getCode());
        }
    }

    public function registerSeo(SeoIndex $seo): void
    {
        $articles = $this->articles->seoEntries();
        $seo->add(
            '/articles',
            'Articles',
            'Browse published articles, tutorials and project updates.',
            $articles[0]['updated_at'] ?? null,
            0.7,
            'weekly',
            'CollectionPage'
        );
        foreach ($this->articles->categories(public: true) as $category) {
            $seo->add(
                $this->catalogHref(['category' => $category->slug]),
                $category->name . ' - Articles',
                'Browse published ' . $category->name . ' articles, tutorials and courses.',
                $articles[0]['updated_at'] ?? null,
                0.6,
                'weekly',
                'CollectionPage'
            );
        }
        foreach ($this->articles->seriesSeoEntries() as $series) {
            $seo->add(
                $this->seriesHref($series['slug']),
                $series['title'],
                $series['description'] !== '' ? $series['description'] : 'Lessons of the ' . $series['title'] . ' course.',
                $articles[0]['updated_at'] ?? null,
                0.7,
                'weekly',
                'CollectionPage'
            );
        }
        foreach ($articles as $article) {
            $seo->add(
                $this->articleHref($article['slug']),
                $article['seo_title'] !== '' ? $article['seo_title'] : $article['title'],
                $article['seo_description'] !== '' ? $article['seo_description'] : $article['summary'],
                $article['updated_at'],
                0.7,
                'monthly',
                'Article'
            );
        }
    }

    private function renderPublicFilterPath(Request $request): void
    {
        $filters = $this->catalogPathFilters($request->path());
        if ($filters === null) {
            http_response_code(404);
            $this->theme->render_page_not_found('Articles not found', 'This topic does not exist or has no published articles yet.');
            return;
        }

        $this->renderPublicList($request, $filters);
    }

    /**
     * Reads /articles/{category}/{lang}/page/{n}; every part is optional, but the order is fixed.
     *
     * @return array{category: string, lang: string, page: int}|null
     */
    private function catalogPathFilters(string $path): ?array
    {
        $segments = array_values(array_filter(explode('/', strtolower($path)), static fn (string $part): bool => $part !== ''));
        if (array_shift($segments) !== 'articles') {
            return null;
        }
        $page = 1;
        $count = count($segments);
        if ($count >= 2 && $segments[$count - 2] === 'page') {
            if (preg_match('/^[1-9][0-9]{0,5}$/D', $segments[$count - 1]) !== 1) {
                return null;
            }
            $page = (int) $segments[$count - 1];
            $segments = array_slice($segments, 0, -2);
        }
        $language = '';
        if ($segments !== [] && isset(self::LANGUAGES[$segments[count($segments) - 1]])) {
            $language = (string) array_pop($segments);
        }
        if (count($segments) > 1) {
            return null;
        }
        $category = (string) ($segments[0] ?? '');
        if ($category !== '' && (
            $category !== $this->normalizeSlug(rawurldecode($category))
            || in_array($category, self::RESERVED_CATEGORY_SLUGS, true)
            || !in_array($category, array_map(static fn (Category $entry): string => $entry->slug, $this->articles->categories(public: true)), true)
        )) {
            return null;
        }

        return ['category' => $category, 'lang' => $language, 'page' => $page];
    }

    /**
     * @param array{category: string, lang: string, page: int} $pathFilters
     */
    private function renderPublicList(Request $request, array $pathFilters = ['category' => '', 'lang' => '', 'page' => 1]): void
    {
        $query = mb_substr(mb_scrub($request->queryString('q'), 'UTF-8'), 0, 120, 'UTF-8');
        // Old links and the filter forms send ?category=&lang=&page=; they are redirected to the path form.
        $legacy = false;
        foreach (['category', 'lang', 'page'] as $key) {
            if ($request->queryString($key, "\0") !== "\0") {
                $legacy = true;
            }
        }
        $category = $request->queryString('category', "\0");
        $category = $category === "\0" ? $pathFilters['category'] : substr($this->normalizeSlug($category), 0, 191);
        $language = strtolower($request->queryString('lang', $pathFilters['lang']));
        $language = isset(self::LANGUAGES[$language]) ? $language : '';
        $page = max(1, $request->queryInt('page', $pathFilters['page']) ?? 1);
        $filters = array_filter(['q' => $query, 'category' => $category, 'lang' => $language], static fn (string $value): bool => $value !== '');
        $target = $this->catalogHref($filters, $page);
        if ($legacy || $request->path() !== (string) parse_url($target, PHP_URL_PATH)) {
            http_response_code(301);
            header('Location: ' . $target, true, 301);
            echo $this->components->render(
                \SyntaxDevTeam\Cms\Core\ThemeComponent::Redirect, ['target' => $target]
            );
            return;
        }
        $filtered = $query !== '' || $category !== '' || $language !== '';

        $render = fn (): string => $this->capture(
            fn () => $this->renderCatalog($query, $category, $language, $page, $filtered)
        );
        echo !$filtered && $page === 1
            ? $this->cachedPublic('articles:catalog:v4', $render, ['articles', 'articles:index', 'theme'])
            : $render();
    }

    private function renderCatalog(string $query, string $category, string $language, int $page, bool $filtered): void
    {
        $grouped = $query === '';
        $result = $this->articles->searchPublished($query, $category, $language, $page, $grouped);
        $page = $result['page'];
        $seriesIds = array_values(array_filter(array_map(
            static fn (array $row): int => (int) ($row['series_id'] ?? 0),
            $result['items']
        )));
        $seriesById = [];
        if ($seriesIds !== []) {
            foreach ($this->articles->seriesList() as $entry) {
                $seriesById[$entry->id] = $entry;
            }
        }
        $lessons = $this->articles->publishedLessons($seriesIds);
        $filters = array_filter(['q' => $query, 'category' => $category, 'lang' => $language], static fn (string $value): bool => $value !== '');
        $categories = [];
        foreach ($this->articles->categories(public: true) as $entry) {
            $categories[$entry->id] = $entry;
        }
        $categoryHref = fn (string $slug): string => $this->catalogHref(array_replace($filters, ['category' => $slug]));
        $tree = [];
        $categoryLabel = '';
        $categoryName = '';
        foreach ($categories as $entry) {
            if ($entry->parentId === null) {
                $tree[$entry->id] = [
                    'slug' => $entry->slug,
                    'name' => $entry->name,
                    'href' => $categoryHref($entry->slug),
                    'children' => [],
                ];
            }
        }
        foreach ($categories as $entry) {
            $parent = $categories[$entry->parentId] ?? null;
            if ($parent !== null) {
                $tree[$parent->id]['children'][] = [
                    'slug' => $entry->slug,
                    'name' => $entry->name,
                    'href' => $categoryHref($entry->slug),
                ];
            }
            if ($entry->slug === $category) {
                $categoryName = $entry->name;
                $categoryLabel = $parent === null ? $entry->name : $parent->name . ' / ' . $entry->name;
            }
        }

        $without = fn (string $key): string => $this->catalogHref(array_diff_key($filters, [$key => true]));
        $activeFilters = [];
        $filterLabels = [
            'q' => $query,
            'category' => $categoryLabel !== '' ? $categoryLabel : $category,
            'lang' => self::LANGUAGES[$language] ?? '',
        ];
        foreach (array_keys($filters) as $key) {
            $activeFilters[] = ['label' => $filterLabels[$key], 'href' => $without($key)];
        }

        $languageLinks = ['' => $without('lang')];
        foreach (array_keys(self::LANGUAGES) as $code) {
            $languageLinks[$code] = $this->catalogHref(array_replace($filters, ['lang' => $code]));
        }

        $items = [];
        foreach ($result['items'] as $row) {
            $entry = $categories[(int) $row['category_id']] ?? null;
            $parent = $categories[$entry?->parentId] ?? null;
            $links = [];
            foreach (array_filter([$parent, $entry]) as $itemCategory) {
                $links[] = [
                    'name' => $itemCategory->name,
                    'href' => $categoryHref($itemCategory->slug),
                ];
            }
            $item = [
                'kind' => 'article',
                'title' => $row['title'],
                'href' => $this->articleHref($row['slug']),
                'categories' => $links,
                ...$this->categoryStyle($entry, $parent),
                'language' => $row['language'],
                'date' => substr($row['published_at'] ?? '', 0, 10),
                'summary' => $row['summary'],
            ];
            $series = $seriesById[(int) ($row['series_id'] ?? 0)] ?? null;
            $courseLessons = $series !== null ? ($lessons[$series->id] ?? []) : [];
            if ($series !== null && $courseLessons !== []) {
                $lesson = [
                    'title' => $row['title'],
                    'href' => $item['href'],
                    'position' => (int) $row['series_position'],
                ];
                $item['series'] = [
                    'title' => $series->title,
                    'href' => $this->seriesHref($series->slug),
                    'count' => count($courseLessons),
                    'lesson' => $lesson,
                ];
                if ($grouped) {
                    $item = array_replace($item, [
                        'kind' => 'series',
                        'title' => $series->title,
                        'href' => $this->seriesHref($series->slug),
                        'summary' => $series->description !== '' ? $series->description : $row['summary'],
                        'start' => $this->articleHref($courseLessons[0]['slug']),
                    ]);
                }
            }
            $items[] = $item;
        }

        $canonical = $this->catalogHref(array_diff_key($filters, ['q' => true]), $page);
        $heading = implode(' · ', array_filter([
            $categoryLabel !== '' ? str_replace(' / ', ' · ', $categoryLabel) : '',
            self::LANGUAGES[$language] ?? '',
        ]));
        $title = ($heading !== '' ? $heading . ' - ' : '') . 'Articles' . ($page > 1 ? ' - Page ' . $page : '');
        $description = $categoryLabel !== ''
            ? 'Browse published ' . $categoryName . ' articles, tutorials and courses.'
            : 'Browse published articles, tutorials and project updates.';
        // Topic and language pages are real landing pages; only search results stay out of the index.
        $indexable = $query === '' && $result['total'] > 0;
        $catalogTheme = $this->theme instanceof ArticleThemeInterface ? $this->theme : null;
        $previous = $page > 1 ? $this->catalogHref($filters, $page - 1) : null;
        $next = $page < $result['pages'] ? $this->catalogHref($filters, $page + 1) : null;
        if ($this->theme instanceof PublicAnalyticsThemeInterface) {
            $this->theme->set_public_analytics(true);
        }
        if ($catalogTheme !== null) {
            $catalogTheme->start_article_page($title, $description, ['path' => $canonical, 'language' => 'en'], $indexable);
            $first = ($page - 1) * ArticleRepository::PAGE_SIZE + 1;
            $catalogTheme->render_article_catalog([
                'grouped' => $grouped,
                'query' => $query,
                'category' => $category,
                'language' => $language,
                'categories' => $tree,
                'all_categories' => $without('category'),
                'languages' => self::LANGUAGES,
                'language_links' => $languageLinks,
                'filtered' => $filtered,
                'active_filters' => $activeFilters,
                'results_title' => match (true) {
                    $query !== '' => 'Search results',
                    $categoryLabel !== '' => $categoryLabel,
                    default => 'All articles',
                },
                'items' => $items,
                'page' => $page,
                'pages' => $result['pages'],
                'total' => $result['total'],
                'first' => $first,
                'last' => $first + count($items) - 1,
                'previous' => $previous,
                'next' => $next,
            ]);
        } else {
            $this->theme->start_page($title, $description, $indexable);
            $this->theme->start_header('Articles', $description);
            $this->theme->end_header();
            $this->theme->start_section();
            foreach ($items as $item) {
                $this->theme->render_button($item['title'], $item['href'], 'outline-light');
            }
            if ($previous !== null) {
                $this->theme->render_button('Previous', $previous, 'outline-light');
            }
            if ($next !== null) {
                $this->theme->render_button('Next', $next, 'outline-light');
            }
            $this->theme->end_section();
        }
        $this->theme->end_page();
    }

    private function renderPublicSeries(string $slug): void
    {
        $series = preg_match('/\A[a-z0-9-]{1,191}\z/', $slug) ? $this->articles->findSeriesBySlug($slug) : null;
        $lessons = $series !== null ? ($this->articles->publishedLessons([$series->id])[$series->id] ?? []) : [];
        if ($series === null || $lessons === []) {
            http_response_code(404);
            $this->theme->render_page_not_found('Course not found', 'This course does not exist or has no published lessons yet.');
            return;
        }

        echo $this->cachedPublic(
            'article-series:v1:' . $series->slug,
            fn (): string => $this->capture(fn () => $this->renderSeries($series, $lessons)),
            ['articles', 'articles:index', 'theme']
        );
    }

    /** @param non-empty-list<array<string, mixed>> $lessons */
    private function renderSeries(ArticleSeries $series, array $lessons): void
    {
        $categories = [];
        foreach ($this->articles->categories(public: true) as $entry) {
            $categories[$entry->id] = $entry;
        }
        $entry = $categories[$lessons[0]['category_id']] ?? null;
        $parent = $categories[$entry?->parentId] ?? null;
        $links = [];
        foreach (array_filter([$parent, $entry]) as $itemCategory) {
            $links[] = ['name' => $itemCategory->name, 'href' => $this->catalogHref(['category' => $itemCategory->slug])];
        }
        $languages = array_unique(array_column($lessons, 'language'));
        $language = count($languages) === 1 ? (string) $languages[0] : 'und';
        $path = $this->seriesHref($series->slug);
        $description = $series->description !== '' ? $series->description : 'Lessons of the ' . $series->title . ' course.';
        $items = array_map(fn (array $lesson): array => [
            'position' => $lesson['series_position'],
            'title' => $lesson['title'],
            'href' => $this->articleHref($lesson['slug']),
            'summary' => $lesson['summary'],
            'language' => $lesson['language'],
            'date' => substr((string) ($lesson['published_at'] ?? ''), 0, 10),
        ], $lessons);
        if ($this->theme instanceof PublicAnalyticsThemeInterface) {
            $this->theme->set_public_analytics(true);
        }

        if ($this->theme instanceof ArticleThemeInterface) {
            $this->theme->start_article_page($series->title, $description, ['path' => $path, 'language' => $language]);
            $this->theme->render_article_series([
                'title' => $series->title,
                'description' => $series->description,
                'language' => $language,
                'categories' => $links,
                ...$this->categoryStyle($entry, $parent),
                'lessons' => $items,
                'count' => count($items),
                'start' => $items[0]['href'],
                'back' => '/articles',
            ]);
        } else {
            $this->theme->start_page($series->title, $description);
            $this->theme->start_header($series->title, $description, 'Course');
            $this->theme->end_header();
            $this->theme->start_section();
            foreach ($items as $item) {
                $this->theme->render_button($item['position'] . '. ' . $item['title'], $item['href'], 'outline-light');
            }
            $this->theme->render_button('Back to articles', '/articles', 'outline-light');
            $this->theme->end_section();
        }
        $canonical = rtrim($this->publicUrl, '/') . $path;
        $this->theme->render_structured_data([
            '@type' => 'CreativeWorkSeries',
            'name' => $series->title,
            'description' => $description,
            'url' => $canonical,
            'hasPart' => array_map(fn (array $item): array => [
                '@type' => 'Article',
                'headline' => $item['title'],
                'position' => $item['position'],
                'url' => rtrim($this->publicUrl, '/') . $item['href'],
            ], $items),
            ...($language !== 'und' ? ['inLanguage' => $language] : []),
        ]);
        $this->theme->end_page();
    }

    private function seriesHref(string $slug): string
    {
        return '/articles/series/' . rawurlencode($slug);
    }

    /**
     * @return array{series: ArticleSeries, lessons: non-empty-list<array<string, mixed>>, index: int}|null
     */
    private function seriesContext(Article $article): ?array
    {
        if ($article->seriesId === null) {
            return null;
        }
        $series = $this->articles->findSeries($article->seriesId);
        $lessons = $series !== null ? ($this->articles->publishedLessons([$series->id])[$series->id] ?? []) : [];
        $index = array_search($article->id, array_column($lessons, 'id'), true);

        return $series !== null && $index !== false ? compact('series', 'lessons', 'index') : null;
    }

    /** @return array{accent: string, icon: string} Subcategories inherit what they leave empty. */
    private function categoryStyle(?Category $category, ?Category $parent): array
    {
        $accent = $category?->accent ?: ($parent?->accent ?? '');

        return [
            'accent' => isset(self::ACCENTS[$accent]) ? $accent : '',
            'icon' => $category?->iconUrl ?: ($parent?->iconUrl ?? ''),
        ];
    }

    /**
     * @param array{q?: string, category?: string, lang?: string} $filters
     */
    private function catalogHref(array $filters, int $page = 1): string
    {
        $path = '/articles';
        foreach (['category', 'lang'] as $key) {
            if (($filters[$key] ?? '') !== '') {
                $path .= '/' . rawurlencode($filters[$key]);
            }
        }
        if ($page > 1) {
            $path .= '/page/' . $page;
        }

        return $path . (($filters['q'] ?? '') !== '' ? '?' . http_build_query(['q' => $filters['q']], '', '&', PHP_QUERY_RFC3986) : '');
    }

    private function renderPublicArticle(Request $request): void
    {
        $this->renderPublicArticleSlug($this->normalizeSlug($request->queryString('slug')));
    }

    private function renderPublicArticleSlug(string $slug): void
    {
        $article = $slug !== '' ? $this->articles->findPublishedBySlug($slug) : null;

        if ($article === null) {
            http_response_code(404);
            $this->theme->render_page_not_found(
                'Article not found',
                'This article does not exist or has not been published yet.'
            );
            return;
        }

        echo $this->cachedPublic(
            'article:seo-v4:' . $article->slug,
            fn (): string => $this->capture(fn () => $this->renderArticle($article)),
            ['articles', 'article:' . $article->slug, 'article-category:' . $article->categoryName, 'theme']
        );
    }

    private function renderArticle(Article $article): void
    {
        $path = $this->articleHref($article->slug);
        $published = (new DateTimeImmutable($article->publishedAt ?? $article->createdAt))->format(DATE_ATOM);
        $modified = (new DateTimeImmutable($article->updatedAt))->format(DATE_ATOM);
        $seoTitle = $article->seoTitle !== '' ? $article->seoTitle : $article->title;
        $description = $article->seoDescription !== '' ? $article->seoDescription : $article->summary;
        if ($this->theme instanceof ArticleThemeInterface) {
            $this->theme->start_article_page($seoTitle, $description, [
                'path' => $path,
                'language' => $article->language,
                'published' => $published,
                'modified' => $modified,
            ]);
        } else {
            $this->theme->start_page($seoTitle, $description);
        }

        $course = $this->seriesContext($article);
        $lead = $article->categoryName . ' | Published: ' . substr($published, 0, 10);
        $eyebrow = 'Article / ' . $article->categoryName;
        if ($course !== null) {
            $lead = $course['series']->title . ' | Lesson ' . ($course['index'] + 1) . ' of ' . count($course['lessons'])
                . ' | Published: ' . substr($published, 0, 10);
            $eyebrow = 'Course / ' . $course['series']->title;
        }
        if ($this->theme instanceof \SyntaxDevTeam\Cms\Core\DocumentHeaderThemeInterface) {
            $this->theme->render_document_header([
                'title' => $article->title,
                'lead' => $lead,
                'eyebrow' => $eyebrow,
                'path' => $path,
                'download_url' => $path . '/pdf',
                'track_statistics' => true,
                'speech_language' => $article->language,
                'narration_url' => $this->hooks?->applyFilters('articles.public.narration_url', null, $article->id),
            ]);
        } else {
            $this->theme->start_header($article->title, $lead, $eyebrow);
            $this->theme->render_button('Pobierz jako PDF', $path . '/pdf');
            $this->theme->end_header();
        }
        $this->theme->start_section();
        $this->theme->start_card('', 'Article');
        if ($this->theme instanceof \SyntaxDevTeam\Cms\Core\CodeExamplesThemeInterface) {
            $this->theme->render_code_examples($article->content, $article->contentFormat);
        } else {
            $this->theme->render_rich_content($article->content, $article->contentFormat);
        }
        $this->hooks?->doAction('articles.public.attachments', $article->id);
        $this->theme->render_button('Back to articles', '/articles', 'outline-light');
        $this->theme->end_card();
        if ($course !== null) {
            $this->theme->render_content_navigation($this->lessonNavigation($course));
        }

        $canonical = rtrim($this->publicUrl, '/') . $path;
        $this->theme->render_structured_data([
            '@type' => 'Article',
            'headline' => $article->title,
            'description' => $description,
            'articleSection' => $article->categoryName,
            'datePublished' => $published,
            'dateModified' => $modified,
            'url' => $canonical,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
            ...($article->language !== 'und' ? ['inLanguage' => $article->language] : []),
            ...($course !== null ? [
                'position' => $course['index'] + 1,
                'isPartOf' => [
                    '@type' => 'CreativeWorkSeries',
                    'name' => $course['series']->title,
                    'url' => rtrim($this->publicUrl, '/') . $this->seriesHref($course['series']->slug),
                ],
            ] : []),
        ]);
        $this->theme->end_section();
        $this->theme->end_page();
    }

    /** @param array{series: ArticleSeries, lessons: non-empty-list<array<string, mixed>>, index: int} $course */
    private function lessonNavigation(array $course): array
    {
        ['series' => $series, 'lessons' => $lessons, 'index' => $index] = $course;
        $previous = $lessons[$index - 1] ?? null;
        $next = $lessons[$index + 1] ?? null;

        return [
            [
                'label' => 'Previous lesson',
                'title' => $previous['title'] ?? 'This is the first lesson',
                'href' => $previous !== null ? $this->articleHref($previous['slug']) : '',
                'direction' => 'previous',
                'disabled' => $previous === null,
            ],
            [
                'label' => 'Course contents',
                'title' => $series->title,
                'description' => 'Lesson ' . ($index + 1) . ' of ' . count($lessons),
                'href' => $this->seriesHref($series->slug),
            ],
            [
                'label' => 'Next lesson',
                'title' => $next['title'] ?? 'This is the last lesson',
                'href' => $next !== null ? $this->articleHref($next['slug']) : '',
                'direction' => 'next',
                'disabled' => $next === null,
            ],
        ];
    }

    private function renderCodeRunner(Request $request): void
    {
        if (!$this->theme instanceof \SyntaxDevTeam\Cms\Core\CodeExamplesThemeInterface) {
            http_response_code(404);
            return;
        }
        $this->security->closeSession();
        $origin = $this->publicUrl !== '' ? rtrim($this->publicUrl, '/')
            : ($request->isSecure() ? 'https://' : 'http://') . $request->host();
        $runtimeBase = $origin . '/templates/shared/assets/vendor/pyodide/0.27.7/';
        $nonce = bin2hex(random_bytes(16));
        $this->security->sendCodeRunnerHeaders($runtimeBase, $nonce);
        $this->theme->render_code_runner($runtimeBase, $nonce);
    }

    private function downloadPdf(Request $request): void
    {
        header('Cache-Control: private, no-store');
        $article=$this->articles->findPublishedBySlug($request->routeString('slug'));
        if(!$article){http_response_code(404);return;}
        $limit=(new \SyntaxDevTeam\Cms\Core\RateLimiter(dirname(__DIR__,2).'/cache/rate-limits'))->hit('article-pdf',$request->clientIp(),30,60);
        if($limit['limited']){http_response_code(429);header('Retry-After: '.$limit['retry_after']);return;}
        $user = $this->auth->actualUser();
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        try{$bytes=(new ArticlePdf(dirname(__DIR__,2).'/cache/article-pdf',$this->publicUrl,$this->components))->render($article);}
        catch(\RuntimeException){http_response_code(503);header('Retry-After: 5');header('Content-Type: text/plain; charset=utf-8');echo 'Nie udało się przygotować PDF. Spróbuj ponownie za chwilę.';return;}
        if ($request->method() === 'GET') {
            $this->track('downloads', $article->id, $user);
        }
        header('Content-Type: application/pdf');header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="'.$article->slug.'.pdf"');
        header('Content-Length: '.strlen($bytes));echo $bytes;
    }

    private function articleHref(string $slug): string
    {
        return '/article/' . rawurlencode($slug);
    }

    private function renderList(string $message = '', string $variant = 'info', ?Request $request = null): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            return;
        }

        $filters = $this->adminListFilters($request);
        ['articles' => $articles, 'page' => $page, 'pages' => $pages, 'total' => $total] = $this->articles->adminPage(
            $filters['status'] ?? '',
            $filters['category'] ?? 0,
            $filters['page'] ?? 1,
        );
        $categories = $this->categoryLabels($this->articles->categories());
        $seriesTitles = [];
        foreach ($this->articles->seriesList() as $series) {
            $seriesTitles[$series->id] = $series->title;
        }
        $seriesCell = static fn (Article $article): string => $article->seriesId !== null
            ? ($seriesTitles[$article->seriesId] ?? '?') . ' #' . $article->seriesPosition
            : '—';
        $ids = array_map(static fn (Article $article): int => $article->id, $articles);
        try {
            $statistics = $ids === [] ? [] : $this->articles->statistics($ids);
        } catch (\PDOException $exception) {
            error_log('miniPORTAL article statistics unavailable: ' . $exception->getCode());
            $statistics = null;
        }
        $count = static fn (Article $article, string $column): string => $statistics !== null && ($article->status === 'published' || isset($statistics[$article->id]))
            ? ($statistics[$article->id][$column] ?? '0')
            : '—';
        $allows = static fn (string $permission): bool => in_array('*', $user->permissions, true)
            || in_array($permission, $user->permissions, true);

        $actions = ['' => 'Wybierz operację'];
        foreach (self::BULK_ACTIONS as $operation => [$label, $permission]) {
            if ($allows($permission)) {
                $actions[$operation] = $label;
            }
        }

        $this->startAdminPage(
            $user,
            'Artykuły',
            'Zarządzaj publikacjami, szkicami i archiwum.',
            $allows('articles.create')
                ? ['label' => 'Dodaj artykuł', 'href' => 'index.php?route=/admin/articles/create']
                : null
        );

        if ($message !== '') {
            $this->theme->render_alert($message, $variant);
        }

        if ($allows('articles.edit')) {
            $this->theme->render_button(
                'Zarządzaj kategoriami',
                'index.php?route=/admin/articles/categories',
                'outline-light'
            );
            $this->theme->render_button(
                'Serie i kursy',
                'index.php?route=/admin/articles/series',
                'outline-light'
            );
        }
        $this->theme->render_button(
            'Zobacz publiczne artykuły',
            'index.php?route=/articles',
            'outline-light'
        );

        $this->theme->start_admin_panel('Lista artykułów', "{$total} wyników · strona {$page}/{$pages}");
        $this->theme->render_admin_filter_modal('articles', 'Filtruj artykuły', 'index.php', [
            ['type' => 'hidden', 'name' => 'route', 'value' => '/admin/articles'],
            [
                'name' => 'status', 'label' => 'Status', 'type' => 'select',
                'value' => $filters['status'] ?? '', 'options' => ['' => 'Wszystkie statusy'] + self::STATUSES,
            ],
            [
                'name' => 'category', 'label' => 'Kategoria', 'type' => 'select',
                'value' => (string) ($filters['category'] ?? ''), 'options' => ['' => 'Wszystkie kategorie'] + $categories,
            ],
        ], $this->adminListHref());
        if ($articles === []) {
            $this->theme->render_alert('Brak artykułów spełniających wybrane kryteria.', 'info');
        } else {
            $this->theme->render_text('Tabela pokazuje lokalne liczniki. Żądania pobrania obejmują PDF i załączniki, także z bezpośredniego linku. Raport odsłon i zachowań odwiedzających jest dostępny w FastStats po włączeniu integracji.');
            $this->theme->render_admin_action_table(
                ['Tytuł', 'Kategoria', 'Seria', 'Slug', 'Status', 'Aktualizacja', 'Odsłony', 'Udostępnienia', 'Żądania pobrania'],
                array_map(
                    static fn (Article $article): array => [
                        'selection_value' => $article->id,
                        'cells' => [
                            $article->title,
                            $categories[$article->categoryId] ?? $article->categoryName,
                            $seriesCell($article),
                            $article->slug,
                            self::STATUSES[$article->status] ?? 'Nieustawiony',
                            $article->updatedAt,
                            $count($article, 'views'),
                            $count($article, 'shares'),
                            $count($article, 'downloads'),
                        ],
                        'actions' => array_values(array_filter([
                            $allows('articles.edit') ? [
                                'label' => 'Edytuj',
                                'href' => 'index.php?route=/admin/articles/edit&id=' . $article->id,
                                'variant' => 'outline-light',
                            ] : null,
                            $allows('articles.publish') ? [
                                'label' => match ($article->status) {
                                    'published' => 'Ukryj',
                                    'archived' => 'Przywróć szkic',
                                    default => 'Publikuj',
                                },
                                'action' => 'index.php?route=/admin/articles/publish',
                                'fields' => [
                                    'id' => $article->id,
                                    'action' => match ($article->status) {
                                        'published' => 'hide',
                                        'archived' => 'restore',
                                        default => 'publish',
                                    },
                                ],
                                'variant' => 'outline-primary',
                            ] : null,
                            $allows('articles.delete') ? [
                                'label' => 'Usuń',
                                'action' => 'index.php?route=/admin/articles/delete',
                                'fields' => ['id' => $article->id],
                                'variant' => 'outline-danger',
                                'confirm' => 'Czy trwale usunąć ten artykuł?',
                            ] : null,
                        ])),
                    ],
                    $articles
                ),
                $this->security->csrfToken(),
                count($actions) > 1 ? [
                    'action' => $this->adminListHref($filters, '/admin/articles/bulk'),
                    'label' => 'Sprawdź wybór',
                    'choice' => ['name' => 'operation', 'label' => 'Operacja zbiorcza', 'options' => $actions],
                ] : null
            );
            if ($page > 1) {
                $this->theme->render_button('Poprzednia strona', $this->adminListHref(array_replace($filters, ['page' => $page - 1])), 'outline-light');
            }
            if ($page < $pages) {
                $this->theme->render_button('Następna strona', $this->adminListHref(array_replace($filters, ['page' => $page + 1])), 'outline-light');
            }
        }
        $this->theme->end_admin_panel();
        $this->endAdminPage();
    }

    private function adminListFilters(?Request $request): array
    {
        $status = $request?->queryString('status') ?? '';
        return array_filter([
            'status' => isset(self::STATUSES[$status]) ? $status : '',
            'category' => max(0, $request?->queryInt('category') ?? 0),
            'page' => max(0, $request?->queryInt('page') ?? 0),
        ], static fn (int|string $value): bool => $value !== '' && $value !== 0);
    }

    private function adminListHref(array $filters = [], string $path = '/admin/articles'): string
    {
        return 'index.php?route=' . $path . ($filters === [] ? '' : '&' . http_build_query($filters));
    }

    private function bulk(Request $request): void
    {
        $operation = $request->postString('operation');
        $action = self::BULK_ACTIONS[$operation] ?? null;
        if ($action === null) {
            http_response_code(422);
            $this->renderList('Wybierz operację zbiorczą.', 'warning', $request);
            return;
        }

        $this->guard($request, $action[1], fn () => $this->handleBulk($request, $operation, $action[0]));
    }

    private function handleBulk(Request $request, string $operation, string $label): void
    {
        $event = 'article_bulk_' . $operation;
        if (!$this->validCsrf($request, $event)) {
            return;
        }

        $ids = $this->bulkIds($request);
        if ($ids === []) {
            http_response_code(422);
            $this->renderList('Zaznacz poprawne artykuły z jednej strony listy.', 'warning', $request);
            return;
        }
        $selection = $this->articles->bulkSelection($ids);
        if (count($selection) !== count($ids)) {
            http_response_code(409);
            $this->renderList('Część zaznaczonych artykułów została usunięta. Zaznacz artykuły ponownie.', 'warning', $request);
            return;
        }
        if (!$request->postBool('confirmed')) {
            $this->renderBulkConfirmation($request, $operation, $label, $selection);
            return;
        }

        $target = match ($operation) {
            'category', 'series' => $request->postInt('target'),
            'language' => $request->postString('target'),
            default => null,
        };
        $error = match ($operation) {
            'category' => $this->articles->categoryExists($target ?? 0) ? '' : 'Wybierz istniejącą kategorię.',
            'series' => $this->articles->seriesExists($target ?? 0) ? '' : 'Wybierz istniejącą serię.',
            'language' => isset(self::LANGUAGES[$target]) ? '' : 'Wybierz dostępny język.',
            default => '',
        };
        if ($error !== '') {
            http_response_code(422);
            $this->renderBulkConfirmation($request, $operation, $label, $selection, $error);
            return;
        }

        try {
            $changed = $this->articles->applyBulk($operation, $ids, $target);
        } catch (DomainException $exception) {
            $this->renderPublicationSchemaError($request, $event, $exception);
            return;
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            $this->audit->record($request, $event, 'conflict', null, $this->auth->user()?->id);
            http_response_code(409);
            $this->renderList('Dane powiązane z artykułami uległy zmianie. Sprawdź zaznaczenie i spróbuj ponownie.', 'warning', $request);
            return;
        }

        if ($changed > 0) {
            $this->invalidateArticleCache();
        }
        $skipped = count($ids) - $changed;
        $this->audit->record(
            $request,
            $event,
            $changed === 0 ? 'no_changes' : ($skipped === 0 ? 'success' : 'partial'),
            'selected=' . count($ids) . ';changed=' . $changed,
            $this->auth->user()?->id
        );
        $message = ($operation === 'delete' ? 'Liczba usuniętych artykułów' : 'Liczba zmienionych artykułów') . ': ' . $changed . '.';
        if ($skipped > 0) {
            $message .= ' Bez zmian: ' . $skipped . '.';
        }
        $this->renderList($message, $changed > 0 ? 'success' : 'info', $request);
    }

    /** @return list<int> */
    private function bulkIds(Request $request): array
    {
        $selection = $request->postArray('ids');
        if (count($selection) > ArticleRepository::ADMIN_PAGE_SIZE) {
            return [];
        }
        $ids = [];
        foreach ($selection as $value) {
            $id = is_string($value) || is_int($value)
                ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                : false;
            if ($id === false) {
                return [];
            }
            $ids[$id] = $id;
        }

        return array_values($ids);
    }

    private function renderBulkConfirmation(Request $request, string $operation, string $label, array $selection, string $error = ''): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            return;
        }

        $filters = $this->adminListFilters($request);
        $this->startAdminPage($user, $label, 'Sprawdź artykuły wybrane do operacji zbiorczej.');
        $this->theme->start_admin_panel('Potwierdzenie operacji', 'Wybrane artykuły: ' . count($selection));
        if ($error !== '') {
            $this->theme->render_alert($error, 'danger');
        }
        if ($operation === 'delete') {
            $this->theme->render_alert('Artykuły zostaną trwale usunięte wraz z ich statystykami.', 'danger');
        }
        $this->theme->render_admin_table(
            ['Tytuł', 'Status'],
            array_map(static fn (array $row): array => [$row['title'], self::STATUSES[$row['status']] ?? 'Nieustawiony'], $selection)
        );
        $fields = [
            ['type' => 'hidden', 'name' => 'operation', 'value' => $operation],
            ['type' => 'hidden', 'name' => 'confirmed', 'value' => '1'],
            ...array_map(static fn (array $row): array => ['type' => 'hidden', 'name' => 'ids[]', 'value' => (string) $row['id']], $selection),
        ];
        if (in_array($operation, ['category', 'language', 'series'], true)) {
            $options = match ($operation) {
                'category' => $this->categoryLabels($this->articles->categories()),
                'series' => $this->seriesOptions(),
                default => array_replace(self::LANGUAGES, ['und' => 'Nieustawiony']),
            };
            $fields[] = [
                'name' => 'target',
                'label' => match ($operation) {
                    'category' => 'Kategoria docelowa',
                    'series' => 'Seria docelowa',
                    default => 'Język',
                },
                'type' => 'select', 'value' => '', 'required' => true, 'options' => ['' => 'Wybierz'] + $options,
            ];
        }
        if ($operation === 'series') {
            $this->theme->render_alert('Artykuły zostaną dopisane na końcu serii w kolejności daty publikacji. Kolejność zmienisz w edycji artykułu.', 'info');
        }
        $this->theme->render_form(
            $this->adminListHref($filters, '/admin/articles/bulk'),
            $fields,
            $operation === 'delete' ? 'Usuń trwale zaznaczone artykuły' : 'Zatwierdź operację',
            $this->security->csrfToken()
        );
        $this->theme->render_button('Anuluj', $this->adminListHref($filters), 'outline-light');
        $this->theme->end_admin_panel();
        $this->endAdminPage();
    }

    private function renderCategories(string $message = '', string $variant = 'info', ?Request $submitted = null): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            return;
        }

        $categories = $this->articles->categories();
        $labels = $this->categoryLabels($categories);
        $parents = ['' => 'Brak (kategoria główna)'];
        foreach ($categories as $category) {
            if ($category->parentId === null) {
                $parents[$category->id] = $category->name;
            }
        }
        $this->startAdminPage(
            $user,
            'Kategorie artykułów',
            'Wybierz kategorię nadrzędną, aby dodać podkategorię. Kolor i ikona wyróżniają artykuły w publicznym katalogu.'
        );

        if ($message !== '') {
            $this->theme->render_alert($message, $variant);
        }

        if (!$this->articles->categoryStylesAvailable()) {
            $this->theme->render_alert(self::SCHEMA_UPDATE_MESSAGE, 'warning');
        }
        $value = static fn (string $name): string => $submitted?->postString($name) ?? '';
        $this->theme->start_admin_panel('Nowa kategoria');
        $this->theme->render_form(
            'index.php?route=/admin/articles/categories/create',
            [
                ['name' => 'name', 'label' => 'Nazwa kategorii', 'value' => $value('name')],
                ['name' => 'slug', 'label' => 'Slug (opcjonalnie)', 'value' => $value('slug')],
                ['name' => 'parent_id', 'label' => 'Kategoria nadrzędna', 'type' => 'select', 'value' => $value('parent_id'), 'options' => $parents],
                ...$this->categoryStyleFields($value('accent'), $value('icon_url'), null),
            ],
            'Dodaj kategorię',
            $this->security->csrfToken()
        );
        $this->theme->end_admin_panel();

        $byId = [];
        foreach ($categories as $category) {
            $byId[$category->id] = $category;
        }
        $this->theme->start_admin_panel('Kategorie', count($categories) . ' rekordów');
        $this->theme->render_admin_action_table(
            ['Nazwa', 'Slug', 'Kolor', 'Ikona'],
            array_map(
                fn (Category $category): array => [
                    'cells' => [
                        $labels[$category->id],
                        $category->slug,
                        $this->accentLabel($category, $byId),
                        $this->iconLabel($category, $byId),
                    ],
                    'actions' => [
                        [
                            'label' => 'Edytuj',
                            'href' => 'index.php?route=/admin/articles/categories/edit&id=' . $category->id,
                            'variant' => 'outline-light',
                        ],
                        [
                            'label' => 'Usuń',
                            'action' => 'index.php?route=/admin/articles/categories/delete',
                            'fields' => ['id' => $category->id],
                            'variant' => 'outline-danger',
                        ],
                    ],
                ],
                $categories
            ),
            $this->security->csrfToken()
        );
        $this->theme->end_admin_panel();
        $this->endAdminPage();
    }

    private function renderCategoryEdit(int $id, string $message = '', ?Request $submitted = null): void
    {
        $user = $this->auth->user();
        $category = $this->articles->findCategory($id);
        if ($user === null) {
            return;
        }
        if ($category === null) {
            http_response_code(404);
            $this->renderCategories('Nie znaleziono kategorii.', 'warning');
            return;
        }

        $value = static fn (string $name, string $default): string => $submitted?->postString($name, $default) ?? $default;
        $parent = $category->parentId !== null ? $this->articles->findCategory($category->parentId) : null;
        $this->startAdminPage($user, 'Edytuj kategorię', 'Nazwa, adres oraz kolor i ikona widoczne w publicznym katalogu.');
        if ($message !== '') {
            $this->theme->render_alert($message, 'danger');
        }
        $this->theme->start_admin_panel($category->name, $parent !== null ? 'Podkategoria: ' . $parent->name : 'Kategoria główna');
        $this->theme->render_form(
            'index.php?route=/admin/articles/categories/edit',
            [
                ['name' => 'id', 'label' => 'ID', 'type' => 'hidden', 'value' => (string) $category->id],
                ['name' => 'name', 'label' => 'Nazwa kategorii', 'value' => $value('name', $category->name)],
                ['name' => 'slug', 'label' => 'Slug', 'value' => $value('slug', $category->slug), 'help' => 'Slug tworzy adres tematu w katalogu, np. /articles/kotlin. Jego zmiana zmienia ten adres.'],
                ...$this->categoryStyleFields($value('accent', $category->accent), $value('icon_url', $category->iconUrl), $parent, $category->iconUrl),
            ],
            'Zapisz kategorię',
            $this->security->csrfToken()
        );
        $this->theme->render_button('Wróć do kategorii', 'index.php?route=/admin/articles/categories', 'outline-light');
        $this->theme->end_admin_panel();
        $this->endAdminPage();
    }

    /** @return list<array<string, mixed>> */
    private function categoryStyleFields(string $accent, string $iconUrl, ?Category $parent, string $storedIcon = ''): array
    {
        $inherit = $parent !== null
            ? 'Dziedzicz z „' . $parent->name . '”'
            : 'Domyślny kolor motywu';
        $icons = ($this->mediaAssets !== null && $this->mediaAssets->available())
            ? ['' => $parent !== null ? 'Dziedzicz ikonę kategorii nadrzędnej' : 'Bez ikony'] + $this->mediaAssets->options()
            : ['' => 'Bez ikony (Biblioteka grafik niedostępna)'];
        if ($storedIcon !== '' && !isset($icons[$storedIcon])) {
            $icons[$storedIcon] = 'Obecna ikona: ' . basename($storedIcon);
        }

        return [
            [
                'name' => 'accent',
                'label' => 'Kolor kategorii',
                'type' => 'select',
                'value' => $accent,
                'options' => ['' => $inherit] + self::ACCENTS,
                'help' => 'Kolor pochodzi z palety motywu, dzięki czemu zachowuje czytelność w jasnych i ciemnych szablonach.',
            ],
            [
                'name' => 'icon_url',
                'label' => 'Ikona z Biblioteki grafik',
                'type' => 'select',
                'value' => $iconUrl,
                'options' => $icons,
                'help' => 'Najlepiej kwadratowe logo technologii (SVG lub PNG). Wyświetlamy ją obok nazwy kategorii.',
            ],
        ];
    }

    /** @param array<int, Category> $byId */
    private function accentLabel(Category $category, array $byId): string
    {
        if ($category->accent !== '') {
            return self::ACCENTS[$category->accent] ?? 'Nieznany';
        }
        $parent = $byId[$category->parentId] ?? null;

        return $parent !== null && $parent->accent !== ''
            ? (self::ACCENTS[$parent->accent] ?? 'Nieznany') . ' (dziedziczony)'
            : 'Domyślny';
    }

    /** @param array<int, Category> $byId */
    private function iconLabel(Category $category, array $byId): string
    {
        if ($category->iconUrl !== '') {
            return basename($category->iconUrl);
        }
        $parent = $byId[$category->parentId] ?? null;

        return $parent !== null && $parent->iconUrl !== '' ? basename($parent->iconUrl) . ' (dziedziczona)' : '—';
    }

    /** @return array{string, string, string} accent, icon and error */
    private function validatedCategoryStyle(Request $request, string $storedIcon = ''): array
    {
        $accent = $request->postString('accent');
        $icon = trim($request->postString('icon_url'));
        $error = match (true) {
            $accent !== '' && !isset(self::ACCENTS[$accent]) => 'Wybierz kolor z dostępnej palety.',
            $icon !== '' && $icon !== $storedIcon && !$this->mediaAssets?->findReferenceByPublicPath($icon) instanceof MediaReference
                => 'Wybierz ikonę z Biblioteki grafik.',
            $icon !== '' && !\SyntaxDevTeam\Cms\Core\PublicImageUrl::valid($icon) => 'Adres ikony jest nieprawidłowy.',
            default => '',
        };

        return [$accent, $icon, $error];
    }

    /** @param list<Category> $categories */
    private function categoryLabels(array $categories): array
    {
        $names = [];
        foreach ($categories as $category) {
            $names[$category->id] = $category->name;
        }

        $labels = [];
        foreach ($categories as $category) {
            $parent = $names[$category->parentId] ?? null;
            $labels[$category->id] = $parent === null ? $category->name : $parent . ' / ' . $category->name;
        }
        asort($labels, SORT_NATURAL | SORT_FLAG_CASE);

        return $labels;
    }

    /** @return array<int, string> */
    private function seriesOptions(): array
    {
        $options = [];
        foreach ($this->articles->seriesList() as $series) {
            $options[$series->id] = $series->title;
        }

        return $options;
    }

    private function renderSeriesList(string $message = '', string $variant = 'info', ?Request $submitted = null): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            return;
        }

        $series = $this->articles->seriesList();
        $this->startAdminPage($user, 'Serie i kursy', 'Łącz lekcje w kursy: katalog pokaże jedną kartę kursu, a lekcje otrzymają nawigację.');
        if ($message !== '') {
            $this->theme->render_alert($message, $variant);
        }
        if (!$this->articles->seriesAvailable()) {
            $this->theme->render_alert(self::SCHEMA_UPDATE_MESSAGE, 'warning');
            $this->endAdminPage();
            return;
        }
        $this->theme->start_admin_panel('Nowa seria');
        $this->theme->render_form(
            'index.php?route=/admin/articles/series/create',
            $this->seriesFields($submitted, null),
            'Dodaj serię',
            $this->security->csrfToken()
        );
        $this->theme->end_admin_panel();

        $this->theme->start_admin_panel('Serie', count($series) . ' rekordów');
        if ($series === []) {
            $this->theme->render_alert('Nie ma jeszcze serii. Po utworzeniu przypisz do niej artykuły w edycji albo operacją zbiorczą „Dodaj do serii”.', 'info');
        } else {
            $this->theme->render_admin_action_table(
                ['Tytuł', 'Slug', 'Lekcje', 'Opublikowane'],
                array_map(fn (ArticleSeries $entry): array => [
                    'cells' => [$entry->title, $entry->slug, (string) $entry->lessons, (string) $entry->publishedLessons],
                    'actions' => array_values(array_filter([
                        ['label' => 'Edytuj', 'href' => 'index.php?route=/admin/articles/series/edit&id=' . $entry->id, 'variant' => 'outline-light'],
                        $entry->publishedLessons > 0
                            ? ['label' => 'Podgląd', 'href' => $this->seriesHref($entry->slug), 'variant' => 'outline-light']
                            : null,
                        [
                            'label' => 'Usuń',
                            'action' => 'index.php?route=/admin/articles/series/delete',
                            'fields' => ['id' => $entry->id],
                            'variant' => 'outline-danger',
                            'confirm' => 'Usunąć serię? Możliwe tylko, gdy nie zawiera artykułów.',
                        ],
                    ])),
                ], $series),
                $this->security->csrfToken()
            );
        }
        $this->theme->end_admin_panel();
        $this->endAdminPage();
    }

    private function renderSeriesEdit(int $id, string $message = '', ?Request $submitted = null): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            return;
        }
        $series = $this->articles->findSeries($id);
        if ($series === null) {
            http_response_code(404);
            $this->renderSeriesList('Nie znaleziono serii.', 'warning');
            return;
        }

        $this->startAdminPage($user, 'Edytuj serię', 'Tytuł, adres i opis kursu oraz kolejność jego lekcji.');
        if ($message !== '') {
            $this->theme->render_alert($message, 'danger');
        }
        $this->theme->start_admin_panel($series->title, 'ID ' . $series->id);
        $this->theme->render_form(
            'index.php?route=/admin/articles/series/edit',
            $this->seriesFields($submitted, $series),
            'Zapisz serię',
            $this->security->csrfToken()
        );
        $this->theme->end_admin_panel();

        $lessons = $this->articles->seriesLessons($series->id);
        $this->theme->start_admin_panel('Lekcje', count($lessons) . ' artykułów');
        if ($lessons === []) {
            $this->theme->render_alert('Seria nie ma lekcji. Wybierz ją w edycji artykułu albo użyj operacji zbiorczej „Dodaj do serii”.', 'info');
        } else {
            $this->theme->render_text('Kolejność ustalasz polem „Numer lekcji w serii” w edycji artykułu. Publicznie widoczne są tylko opublikowane lekcje.');
            $this->theme->render_admin_action_table(
                ['Nr', 'Tytuł', 'Status'],
                array_map(static fn (array $lesson): array => [
                    'cells' => [(string) $lesson['series_position'], $lesson['title'], self::STATUSES[$lesson['status']] ?? 'Nieustawiony'],
                    'actions' => [[
                        'label' => 'Edytuj artykuł',
                        'href' => 'index.php?route=/admin/articles/edit&id=' . $lesson['id'],
                        'variant' => 'outline-light',
                    ]],
                ], $lessons),
                $this->security->csrfToken()
            );
        }
        $this->theme->render_button('Wróć do serii', 'index.php?route=/admin/articles/series', 'outline-light');
        $this->theme->end_admin_panel();
        $this->endAdminPage();
    }

    /** @return list<array<string, mixed>> */
    private function seriesFields(?Request $submitted, ?ArticleSeries $series): array
    {
        $value = static fn (string $name, string $default): string => $submitted?->postString($name, $default) ?? $default;

        return [
            ...($series !== null ? [['name' => 'id', 'label' => 'ID', 'type' => 'hidden', 'value' => (string) $series->id]] : []),
            ['name' => 'title', 'label' => 'Tytuł kursu', 'value' => $value('title', $series?->title ?? ''), 'maxlength' => 180, 'help' => 'Np. „Kotlin – Praktyczne pluginy Spigot (Poziom IV)”.'],
            ['name' => 'slug', 'label' => 'Slug (opcjonalnie)', 'value' => $value('slug', $series?->slug ?? ''), 'help' => 'Adres publiczny: /articles/series/slug.'],
            [
                'name' => 'description',
                'label' => 'Opis kursu (maks. ' . self::SERIES_DESCRIPTION_LIMIT . ' znaków)',
                'type' => 'textarea',
                'rows' => 3,
                'value' => $value('description', $series?->description ?? ''),
                'help' => 'Pokazywany na karcie kursu w katalogu i na stronie kursu.',
            ],
        ];
    }

    private function saveSeries(Request $request, ?int $id): void
    {
        $event = $id === null ? 'article_series_create' : 'article_series_update';
        if (!$this->validCsrf($request, $event)) {
            return;
        }
        if (!$this->articles->seriesAvailable()) {
            http_response_code(409);
            $this->renderSeriesList();
            return;
        }
        if ($id !== null && $this->articles->findSeries($id) === null) {
            http_response_code(404);
            $this->renderSeriesList('Nie znaleziono serii do edycji.', 'warning');
            return;
        }

        $title = $this->metadataText($request->postString('title'));
        $slug = $this->normalizeSlug($request->postString('slug') ?: $title);
        $description = trim(str_replace(["\r\n", "\r"], "\n", mb_scrub($request->postString('description'), 'UTF-8')));
        $error = match (true) {
            $title === '' || mb_strlen($title, 'UTF-8') > 180 => 'Tytuł serii jest wymagany i może mieć maksymalnie 180 znaków.',
            $slug === '' || strlen($slug) > 191 => 'Slug serii jest nieprawidłowy.',
            $this->articles->seriesSlugExists($slug, $id) => 'Seria z takim slugiem już istnieje.',
            mb_strlen($description, 'UTF-8') > self::SERIES_DESCRIPTION_LIMIT => 'Opis serii może mieć maksymalnie ' . self::SERIES_DESCRIPTION_LIMIT . ' znaków.',
            default => '',
        };
        if ($error === '') {
            try {
                $id === null
                    ? $this->articles->createSeries($title, $slug, $description)
                    : $this->articles->updateSeries($id, $title, $slug, $description);
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() !== '23000') {
                    throw $exception;
                }
                $error = 'Seria z takim slugiem już istnieje.';
            }
        }
        if ($error !== '') {
            http_response_code(422);
            $id === null
                ? $this->renderSeriesList($error, 'danger', $request)
                : $this->renderSeriesEdit($id, $error, $request);
            return;
        }

        $this->invalidateArticleCache();
        $this->audit->record($request, $event, 'success', $id !== null ? 'series=' . $id : null, $this->auth->user()?->id);
        header('Location: index.php?route=/admin/articles/series', true, 303);
    }

    private function deleteSeries(Request $request): void
    {
        if (!$this->validCsrf($request, 'article_series_delete')) {
            return;
        }

        try {
            $deleted = $this->articles->deleteSeries($request->postInt('id') ?? 0);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            $deleted = false;
        }
        if ($deleted) {
            $this->invalidateArticleCache();
        }
        $this->audit->record($request, 'article_series_delete', $deleted ? 'success' : 'in_use_or_missing', null, $this->auth->user()?->id);
        $this->renderSeriesList(
            $deleted ? 'Seria została usunięta.' : 'Nie można usunąć serii, która nie istnieje albo zawiera artykuły.',
            $deleted ? 'success' : 'warning'
        );
    }

    private function renderEdit(Request $request): void
    {
        $article = $this->articles->find($request->queryInt('id') ?? 0);

        if ($article === null) {
            http_response_code(404);
            $this->theme->render_admin_access_state(
                404,
                'Nie znaleziono artykułu',
                'Wybrany artykuł nie istnieje.',
                'index.php?route=/admin/articles',
                'Wróć do listy'
            );
            return;
        }

        $this->renderForm($article);
    }

    private function renderForm(
        ?Article $article = null,
        string $message = '',
        string $variant = 'info',
        ?Request $submitted = null,
    ): void
    {
        $user = $this->auth->user();

        if ($user === null) {
            return;
        }

        $editing = $article !== null;
        $title = $editing ? 'Edytuj artykuł' : 'Dodaj artykuł';
        $this->startAdminPage($user, $title, 'Treść, kategoria, język i metadane publikacji.');

        if ($message !== '') {
            $this->theme->render_alert($message, $variant);
        }

        $categories = $this->categoryLabels($this->articles->categories());
        $value = static fn (string $name, string $default): string => $submitted?->postString($name, $default) ?? $default;

        $this->theme->start_admin_panel('Dane artykułu', $editing ? 'ID ' . $article->id : 'Nowy szkic');
        $this->theme->render_form(
            $editing
                ? 'index.php?route=/admin/articles/edit'
                : 'index.php?route=/admin/articles/create',
            [
                ...($editing ? [[
                    'name' => 'id',
                    'label' => 'ID',
                    'type' => 'hidden',
                    'value' => (string) $article->id,
                ]] : []),
                [
                    'name' => '_autosave_key',
                    'label' => 'Autozapis',
                    'type' => 'hidden',
                    'value' => 'article-' . ($article?->id ?? 'new'),
                ],
                [
                    'name' => 'category_id',
                    'label' => 'Kategoria',
                    'type' => 'select',
                    'value' => $value('category_id', (string) ($article?->categoryId ?? array_key_first($categories) ?? '')),
                    'options' => $categories,
                ],
                [
                    'name' => 'language',
                    'label' => 'Język artykułu',
                    'type' => 'select',
                    'value' => $value('language', $article?->language ?? 'und'),
                    'options' => array_replace(self::LANGUAGES, ['und' => 'Nieustawiony']),
                ],
                [
                    'name' => 'series_id',
                    'label' => 'Seria / kurs',
                    'type' => 'select',
                    'value' => $value('series_id', (string) ($article?->seriesId ?? '')),
                    'options' => ['' => 'Brak (samodzielny artykuł)'] + $this->seriesOptions(),
                    'help' => 'Lekcje serii są w katalogu prezentowane jako jeden kurs z nawigacją między lekcjami.',
                ],
                [
                    'name' => 'series_position',
                    'label' => 'Numer lekcji w serii',
                    'type' => 'number',
                    'min' => 1,
                    'max' => self::SERIES_POSITION_LIMIT,
                    'value' => $value('series_position', (string) ($article?->seriesPosition ?? '')),
                    'help' => 'Pozostaw puste, aby dopisać lekcję na końcu serii.',
                ],
                ['name' => 'title', 'label' => 'Tytuł', 'value' => $value('title', $article?->title ?? '')],
                ['name' => 'slug', 'label' => 'Slug (opcjonalnie)', 'value' => $value('slug', $article?->slug ?? '')],
                [
                    'name' => 'summary',
                    'label' => 'Zajawka (maks. ' . self::SUMMARY_LIMIT . ' znaków)',
                    'type' => 'textarea',
                    'rows' => 3,
                    'value' => $value('summary', $article?->summary ?? ''),
                ],
                [
                    'name' => 'seo_title',
                    'label' => 'Tytuł SEO',
                    'value' => $value('seo_title', $article?->seoTitle ?? ''),
                    'maxlength' => 180,
                    'help' => 'Jeżeli pole jest puste, użyjemy tytułu artykułu.',
                ],
                [
                    'name' => 'seo_description',
                    'label' => 'Opis SEO',
                    'type' => 'textarea',
                    'rows' => 2,
                    'value' => $value('seo_description', $article?->seoDescription ?? ''),
                    'maxlength' => 320,
                    'help' => 'Jeżeli pole jest puste, użyjemy zajawki.',
                ],
                [
                    'name' => 'content_media_path',
                    'label' => 'Grafika z biblioteki',
                    'type' => 'select',
                    'value' => '',
                    'options' => $this->mediaOptions(),
                    'help' => 'Opcjonalnie dopisze wybraną grafikę do treści przy zapisie.',
                ],
                [
                    'name' => 'content',
                    'label' => 'Treść',
                    'type' => 'richtext',
                    'value' => $value('content', $article?->content ?? ''),
                    'format_name' => 'content_format',
                    'format_value' => $value('content_format', $article?->contentFormat ?? 'html'),
                    'file_import' => true,
                    'code_examples' => true,
                    'help' => 'Przykład Python dodaje edytowalny blok z przyciskiem Uruchom. W Markdown użyj bloku python-run. Kod działa lokalnie w przeglądarce; zmiany czytelnika nie zmieniają artykułu.',
                ],
            ],
            $editing ? 'Zapisz zmiany' : 'Utwórz szkic',
            $this->security->csrfToken()
        );
        $this->theme->end_admin_panel();
        if($editing)$this->hooks?->doAction('articles.admin.attachments',$article->id);
        $this->endAdminPage();
    }

    private function create(Request $request): void
    {
        if (!$this->validCsrf($request, 'article_create')) {
            return;
        }

        [$categoryId, $title, $slug, $summary, $content, $contentFormat, $metadata, $error] = $this->validatedInput($request);
        if ($error !== '') {
            $this->renderForm(null, $error, 'danger', $request);
            return;
        }

        $user = $this->auth->user();
        try {
            $id = $this->articles->create(
                $categoryId,
                $title,
                $slug,
                $summary,
                $content,
                $contentFormat,
                $user?->id ?? 0,
                ...$metadata
            );
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            http_response_code(409);
            $this->renderForm(null, 'Slug albo numer lekcji w serii został właśnie zajęty. Sprawdź dane i zapisz ponownie.', 'warning', $request);
            return;
        }
        $this->invalidateArticleCache($slug);
        $this->audit->record($request, 'article_create', 'success', null, $user?->id);
        header(
            'Location: index.php?route=/admin/articles/edit&id=' . $id
            . '&autosave_clear=article-new',
            true,
            303
        );
    }

    private function update(Request $request): void
    {
        if (!$this->validCsrf($request, 'article_update')) {
            return;
        }

        $id = $request->postInt('id') ?? 0;
        $article = $this->articles->find($id);
        if ($article === null) {
            http_response_code(404);
            $this->renderList('Nie znaleziono artykułu do edycji.', 'danger');
            return;
        }

        [$categoryId, $title, $slug, $summary, $content, $contentFormat, $metadata, $error] = $this->validatedInput($request, $article);
        if ($error !== '') {
            $this->renderForm($article, $error, 'danger', $request);
            return;
        }

        try {
            $this->articles->update($id, $categoryId, $title, $slug, $summary, $content, $contentFormat, ...$metadata);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            http_response_code(409);
            $this->renderForm($article, 'Slug albo numer lekcji w serii został właśnie zajęty. Sprawdź dane i zapisz ponownie.', 'warning', $request);
            return;
        }
        $this->invalidateArticleCache($article->slug, $slug);
        $userId = $this->auth->user()?->id;
        $this->audit->record($request, 'article_update', 'success', null, $userId);
        header(
            'Location: index.php?route=/admin/articles/edit&id=' . $id
            . '&autosave_clear=article-' . $id,
            true,
            303
        );
    }

    private function changePublication(Request $request): void
    {
        if (!$this->validCsrf($request, 'article_publish')) {
            return;
        }

        $id = $request->postInt('id') ?? 0;
        $operation = $request->postString('action');
        try {
            $changed = match ($operation) {
                'publish', 'hide', 'restore' => $id > 0 && $this->articles->applyBulk($operation, [$id]) === 1,
                'draft' => $this->articles->unpublish($id),
                default => false,
            };
        } catch (DomainException $exception) {
            $this->renderPublicationSchemaError($request, 'article_publish', $exception);
            return;
        }
        $article = $this->articles->find($id);
        $this->invalidateArticleCache($article?->slug);
        $this->audit->record(
            $request,
            'article_publish',
            $changed ? $operation : 'not_changed',
            null,
            $this->auth->user()?->id
        );
        $this->renderList(
            $changed ? 'Status publikacji został zaktualizowany.' : 'Status artykułu pozostaje bez zmian.',
            $changed ? 'success' : 'warning'
        );
    }

    private function renderPublicationSchemaError(Request $request, string $event, DomainException $exception): void
    {
        $this->audit->record($request, $event, 'schema_update_required', null, $this->auth->user()?->id);
        http_response_code(409);
        $this->renderList($exception->getMessage(), 'warning', $request);
    }

    private function delete(Request $request): void
    {
        if (!$this->validCsrf($request, 'article_delete')) {
            return;
        }

        $id = $request->postInt('id') ?? 0;
        $article = $this->articles->find($id);
        $deleted = $this->articles->delete($id);
        $this->invalidateArticleCache($article?->slug);
        $this->audit->record(
            $request,
            'article_delete',
            $deleted ? 'success' : 'not_found',
            null,
            $this->auth->user()?->id
        );
        $this->renderList(
            $deleted ? 'Artykuł został usunięty.' : 'Nie znaleziono artykułu.',
            $deleted ? 'success' : 'warning'
        );
    }

    private function createCategory(Request $request): void
    {
        if (!$this->validCsrf($request, 'article_category_create')) {
            return;
        }

        $name = $request->postString('name');
        $slug = $this->normalizeSlug($request->postString('slug') ?: $name);
        $parentId = $request->postInt('parent_id');
        if ($request->postString('parent_id') !== '' && !$this->articles->rootCategoryExists($parentId ?? 0)) {
            $this->renderCategories('Wybierz istniejącą kategorię główną.', 'danger');
            return;
        }

        if ($name === '' || mb_strlen($name, 'UTF-8') > 120 || $slug === '' || strlen($slug) > 191) {
            $this->renderCategories('Nazwa lub slug kategorii są nieprawidłowe.', 'danger', $request);
            return;
        }
        if (in_array($slug, self::RESERVED_CATEGORY_SLUGS, true)) {
            $this->renderCategories(self::RESERVED_SLUG_MESSAGE, 'danger', $request);
            return;
        }
        if ($this->articles->categorySlugExists($slug) || $this->articles->categoryNameExists($name)) {
            $this->renderCategories('Kategoria z taką nazwą albo slugiem już istnieje.', 'warning', $request);
            return;
        }
        [$accent, $icon, $error] = $this->validatedCategoryStyle($request);
        if ($error !== '') {
            $this->renderCategories($error, 'danger', $request);
            return;
        }

        try {
            $this->articles->createCategory($name, $slug, $parentId, $accent, $icon);
        } catch (PDOException $error) {
            if ((string) $error->getCode() !== '23000') {
                throw $error;
            }
            $this->renderCategories('Nazwa lub slug są już używane albo kategoria nadrzędna została usunięta.', 'warning');
            return;
        }
        $this->invalidateArticleCache();
        $this->audit->record(
            $request,
            'article_category_create',
            'success',
            null,
            $this->auth->user()?->id
        );
        header('Location: index.php?route=/admin/articles/categories', true, 303);
    }

    private function updateCategory(Request $request): void
    {
        if (!$this->validCsrf($request, 'article_category_update')) {
            return;
        }

        $id = $request->postInt('id') ?? 0;
        $category = $this->articles->findCategory($id);
        if ($category === null) {
            http_response_code(404);
            $this->renderCategories('Nie znaleziono kategorii do edycji.', 'warning');
            return;
        }
        $name = trim($request->postString('name'));
        $slug = $this->normalizeSlug($request->postString('slug') ?: $name);
        [$accent, $icon, $error] = $this->validatedCategoryStyle($request, $category->iconUrl);
        $error = match (true) {
            $name === '' || mb_strlen($name, 'UTF-8') > 120 || $slug === '' || strlen($slug) > 191 => 'Nazwa lub slug kategorii są nieprawidłowe.',
            in_array($slug, self::RESERVED_CATEGORY_SLUGS, true) && $slug !== $category->slug => self::RESERVED_SLUG_MESSAGE,
            $this->articles->categorySlugExists($slug, $id) || $this->articles->categoryNameExists($name, $id) => 'Kategoria z taką nazwą albo slugiem już istnieje.',
            default => $error,
        };
        if ($error !== '') {
            http_response_code(422);
            $this->renderCategoryEdit($id, $error, $request);
            return;
        }

        try {
            $this->articles->updateCategory($id, $name, $slug, $accent, $icon);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            http_response_code(409);
            $this->renderCategoryEdit($id, 'Nazwa lub slug są już używane.', $request);
            return;
        }
        $this->invalidateArticleCache();
        $this->audit->record($request, 'article_category_update', 'success', 'category=' . $id, $this->auth->user()?->id);
        header('Location: index.php?route=/admin/articles/categories', true, 303);
    }

    private function deleteCategory(Request $request): void
    {
        if (!$this->validCsrf($request, 'article_category_delete')) {
            return;
        }

        try {
            $deleted = $this->articles->deleteCategory($request->postInt('id') ?? 0);
        } catch (PDOException $error) {
            if ((string) $error->getCode() !== '23000') {
                throw $error;
            }
            $deleted = false;
        }
        $this->invalidateArticleCache();
        $this->audit->record(
            $request,
            'article_category_delete',
            $deleted ? 'success' : 'in_use_or_missing',
            null,
            $this->auth->user()?->id
        );
        $this->renderCategories(
            $deleted
                ? 'Kategoria została usunięta.'
                : 'Nie można usunąć kategorii, która nie istnieje, zawiera artykuły albo ma podkategorie.',
            $deleted ? 'success' : 'warning'
        );
    }

    /**
     * @return array{int, string, string, string, string, string, array{language: string, seoTitle: string, seoDescription: string, seriesId: ?int, seriesPosition: ?int}, string}
     */
    private function validatedInput(Request $request, ?Article $article = null): array
    {
        $categoryId = $request->postInt('category_id') ?? 0;
        $title = $request->postString('title');
        $slug = $this->normalizeSlug($request->postString('slug') ?: $title);
        $summary = str_replace(["\r\n", "\r"], "\n", $request->postString('summary'));
        $contentFormat = (new ContentRenderer())->normalizeFormat($request->postString('content_format'));
        $content = (new ContentRenderer())->prepareForStorage(
            $request->postString('content'),
            $contentFormat
        );
        $media = $this->selectedMediaAsset($request);
        if ($media instanceof MediaReference) {
            $content = $this->appendMediaToContent($content, $contentFormat, $media);
        }

        $language = strtolower($request->postString('language', $article?->language ?? 'und'));
        $seoTitle = $this->metadataText($request->postString('seo_title', $article?->seoTitle ?? ''));
        $seoDescription = $this->metadataText($request->postString('seo_description', $article?->seoDescription ?? ''));
        $seriesId = $request->postInt('series_id');
        $seriesId = $seriesId !== null && $seriesId > 0 ? $seriesId : null;
        $positionInput = trim($request->postString('series_position'));
        $seriesPosition = null;
        $seriesError = '';
        if ($seriesId !== null) {
            if (!$this->articles->seriesExists($seriesId)) {
                $seriesError = 'Wybierz istniejącą serię.';
            } elseif ($positionInput === '') {
                $seriesPosition = $article?->seriesId === $seriesId && $article->seriesPosition !== null
                    ? $article->seriesPosition
                    : $this->articles->nextSeriesPosition($seriesId);
            } elseif (!preg_match('/\A[1-9][0-9]{0,4}\z/', $positionInput) || (int) $positionInput > self::SERIES_POSITION_LIMIT) {
                $seriesError = 'Numer lekcji musi być liczbą od 1 do ' . self::SERIES_POSITION_LIMIT . '.';
            } else {
                $seriesPosition = (int) $positionInput;
            }
            if ($seriesError === '' && $this->articles->seriesPositionTaken($seriesId, (int) $seriesPosition, $article?->id)) {
                $seriesError = 'Lekcja numer ' . $seriesPosition . ' w tej serii już istnieje. Wybierz inny numer.';
            }
        }
        $metadata = compact('language', 'seoTitle', 'seoDescription', 'seriesId', 'seriesPosition');
        $error = match (true) {
            !$this->articles->categoryExists($categoryId) => 'Wybierz istniejącą kategorię.',
            $title === '' || mb_strlen($title, 'UTF-8') > 180 => 'Tytuł jest wymagany i może mieć maksymalnie 180 znaków.',
            $slug === '' || strlen($slug) > 191 || $this->articles->slugExists($slug, $article?->id) => 'Slug jest nieprawidłowy albo już używany.',
            $summary === '' => 'Zajawka jest wymagana.',
            mb_strlen($summary, 'UTF-8') > self::SUMMARY_LIMIT => sprintf(
                'Zajawka ma %d znaków. Maksymalna długość to %d znaków.',
                mb_strlen($summary, 'UTF-8'),
                self::SUMMARY_LIMIT
            ),
            $content === '' => 'Treść artykułu jest wymagana.',
            !isset(self::LANGUAGES[$language]) => 'Wybierz dostępny język artykułu.',
            mb_strlen($seoTitle, 'UTF-8') > 180 => 'Tytuł SEO może mieć maksymalnie 180 znaków.',
            mb_strlen($seoDescription, 'UTF-8') > 320 => 'Opis SEO może mieć maksymalnie 320 znaków.',
            $seriesError !== '' => $seriesError,
            default => '',
        };

        return [$categoryId, $title, $slug, $summary, $content, $contentFormat, $metadata, $error];
    }

    private function metadataText(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_scrub($value, 'UTF-8')) ?? '');
    }

    /** @return array<string, string> */
    private function mediaOptions(): array
    {
        if (!($this->mediaAssets !== null && $this->mediaAssets->available())) {
            return ['' => 'Biblioteka grafik niedostępna'];
        }

        return ['' => 'Nie dodawaj grafiki'] + $this->mediaAssets->options();
    }

    private function selectedMediaAsset(Request $request): ?MediaReference
    {
        if (!($this->mediaAssets !== null && $this->mediaAssets->available())) {
            return null;
        }

        return $this->mediaAssets->findReferenceByPublicPath($request->postString('content_media_path'));
    }

    private function appendMediaToContent(string $content, string $contentFormat, MediaReference $asset): string
    {
        if (str_contains($content, $asset->publicPath)) {
            return $content;
        }
        $alt = $asset->altText !== '' ? $asset->altText : $asset->title;
        if ($contentFormat === ContentRenderer::MARKDOWN) {
            return rtrim($content) . "\n\n![" . str_replace([']', "\n", "\r"], ['', ' ', ' '], $alt) . '](' . $asset->publicPath . ")\n";
        }

        return rtrim($content) . "\n\n<p><img src=\"" . htmlspecialchars($asset->publicPath, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . "\"></p>\n";
    }

    private function normalizeSlug(string $value): string
    {
        $value = strtolower(trim($value));
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';

        return trim($value, '-');
    }

    private function validCsrf(Request $request, string $event): bool
    {
        if ($this->security->validateCsrfToken($request->postString('_token'))) {
            return true;
        }

        $this->audit->record($request, $event, 'invalid_csrf', null, $this->auth->user()?->id);
        http_response_code(403);
        $this->theme->render_admin_access_state(
            403,
            'Nieprawidłowy token CSRF',
            'Operacja na artykule została odrzucona.',
            'index.php?route=/admin/articles',
            'Wróć do listy'
        );
        return false;
    }

    /**
     * @param callable(): string $renderer
     * @param list<string> $tags
     */
    private function cachedPublic(string $key, callable $renderer, array $tags): string
    {
        return $this->auth->user() === null
            ? $this->templateCache->remember('public', $key, $renderer, $tags)
            : $renderer();
    }

    private function capture(callable $renderer): string
    {
        ob_start();
        try {
            $renderer();
            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function invalidateArticleCache(?string ...$slugs): void
    {
        $tags = ['articles', 'articles:index'];
        foreach ($slugs as $slug) {
            if ($slug !== null && $slug !== '') {
                $tags[] = 'article:' . $slug;
            }
        }
        $this->templateCache->invalidateTags($tags);
    }

    private function guard(Request $request, string $permission, callable $handler): void
    {
        $decision = $this->access->check($permission);

        if ($decision !== AdminAccessGate::ALLOWED) {
            $status = $decision === AdminAccessGate::UNAUTHENTICATED ? 401 : 403;
            $this->audit->record(
                $request,
                'articles_access',
                $status === 401 ? 'unauthenticated' : 'forbidden',
                null,
                $this->auth->user()?->id
            );
            http_response_code($status);
            $this->theme->render_admin_access_state(
                $status,
                $status === 401 ? 'Wymagane logowanie' : 'Brak uprawnienia',
                $status === 401
                    ? 'Ta trasa wymaga aktywnej sesji.'
                    : "Twoje konto nie posiada uprawnienia {$permission}.",
                $status === 401 ? 'index.php?route=/admin/login' : 'index.php?route=/admin',
                $status === 401 ? 'Przejdź do logowania' : 'Wróć do dashboardu'
            );
            return;
        }

        $handler();
    }

    private function startAdminPage(User $user, string $title, string $lead, ?array $action = null): void
    {
        $this->theme->start_admin_page(
            $title,
            $this->menu->visibleFor($user->permissions),
            '/admin/articles',
            $this->adminUser($user)
        );
        $this->theme->start_admin_content(
            $title,
            $lead,
            [
                ['label' => 'Panel', 'href' => 'index.php?route=/admin'],
                ['label' => 'Artykuły', 'href' => $title === 'Artykuły' ? '' : 'index.php?route=/admin/articles'],
                ...($title !== 'Artykuły' ? [['label' => $title, 'href' => '']] : []),
            ],
            $action
        );
    }

    private function endAdminPage(): void
    {
        $this->theme->end_admin_content();
        $this->theme->end_admin_page();
    }

    private function adminUser(User $user): array
    {
        return [
            'name' => $user->displayName,
            'role' => ucfirst($user->primaryRole()),
            'initials' => $user->initials(),
            'avatar_url' => $user->avatarUrl ?? '',
            'logout_action' => 'index.php?route=/admin/logout',
            'logout_token' => $this->security->csrfToken(),
        ];
    }
}
