<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Modules\Articles;

use DomainException;
use PDO;
use RuntimeException;
use SyntaxDevTeam\Cms\Database\CrudApp;

final class ArticleRepository
{
    public const PAGE_SIZE = 10;
    public const ADMIN_PAGE_SIZE = 50;

    private const BASE_METADATA_COLUMNS = 'articles.id, articles.category_id, article_categories.name AS category_name, '
        . 'articles.title, articles.slug, articles.summary, articles.content_format, articles.status, '
        . 'articles.author_id, articles.published_at, articles.created_at, articles.updated_at, '
        . 'articles.language, articles.seo_title, articles.seo_description';

    /** @var array<string, bool> */
    private array $schema = [];

    public function __construct(
        private readonly CrudApp $database,
    ) {
    }

    /**
     * Code is deployed before the module manager runs migrations; until then the
     * 1.10.0 columns are absent and the module keeps the previous behaviour.
     */
    public function seriesAvailable(): bool
    {
        return $this->schema['series'] ??= $this->probe('SELECT series_id, series_position FROM articles WHERE 1 = 0')
            && $this->probe('SELECT id FROM article_series WHERE 1 = 0');
    }

    public function categoryStylesAvailable(): bool
    {
        return $this->schema['styles'] ??= $this->probe('SELECT accent, icon_url FROM article_categories WHERE 1 = 0');
    }

    private function probe(string $sql): bool
    {
        try {
            $this->database->query($sql);
            return true;
        } catch (\PDOException) {
            return false;
        }
    }

    private function metadataColumns(): string
    {
        return self::BASE_METADATA_COLUMNS . ($this->seriesAvailable()
            ? ', articles.series_id, articles.series_position'
            : ', NULL AS series_id, NULL AS series_position');
    }

    private function selectColumns(): string
    {
        return $this->metadataColumns() . ', articles.content';
    }

    private function categoryColumns(string $prefix = ''): string
    {
        return $prefix . 'id, ' . $prefix . 'name, ' . $prefix . 'slug, ' . $prefix . 'parent_id, '
            . ($this->categoryStylesAvailable() ? $prefix . 'accent, ' . $prefix . 'icon_url' : "'' AS accent, '' AS icon_url");
    }

    /** @param array<string, mixed> $values @return array<string, mixed> */
    private function withoutMissingSeries(array $values): array
    {
        return $this->seriesAvailable() ? $values : array_diff_key($values, ['series_id' => true, 'series_position' => true]);
    }

    /** @return array{articles: list<Article>, page: int, pages: int, total: int} */
    public function adminPage(string $status, int $category, int $page): array
    {
        $where = [];
        $parameters = [];
        if ($status !== '') {
            $where[] = 'articles.status = :status';
            $parameters[':status'] = $status;
        }
        if ($category > 0) {
            $where[] = '(articles.category_id = :category OR article_categories.parent_id = :parent)';
            $parameters[':category'] = $parameters[':parent'] = $category;
        }
        $from = ' FROM articles JOIN article_categories ON article_categories.id = articles.category_id';
        $from .= $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $total = (int) $this->database->query('SELECT COUNT(*)' . $from, $parameters)->fetchColumn();
        $pages = max(1, (int) ceil($total / self::ADMIN_PAGE_SIZE));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * self::ADMIN_PAGE_SIZE;
        $rows = $this->database->query(
            'SELECT ' . $this->metadataColumns() . $from
            . ' ORDER BY articles.updated_at DESC, articles.id DESC LIMIT ' . self::ADMIN_PAGE_SIZE . ' OFFSET ' . $offset,
            $parameters
        )->fetchAll(PDO::FETCH_ASSOC);

        return ['articles' => array_map($this->hydrate(...), $rows), 'page' => $page, 'pages' => $pages, 'total' => $total];
    }

    /** @param non-empty-list<int> $ids */
    public function bulkSelection(array $ids): array
    {
        return $this->database->read('articles', ['id', 'title', 'status'], ['id' => $ids, 'ORDER' => ['id' => 'ASC']]) ?? [];
    }

    /** @param non-empty-list<int> $ids */
    public function applyBulk(string $operation, array $ids, int|string|null $target = null): int
    {
        if ($ids === []) {
            return 0;
        }
        if ($operation === 'delete') {
            return $this->database->delete('articles', ['id' => $ids])->rowCount();
        }
        if ($operation === 'series') {
            return $this->appendToSeries((int) $target, $ids);
        }
        if ($operation === 'series_remove') {
            return $this->database->update(
                'articles',
                ['series_id' => null, 'series_position' => null],
                ['id' => $ids, 'series_id[!]' => null]
            )->rowCount();
        }

        if (in_array($operation, ['hide', 'archive'], true)) {
            $this->requireVisibilityStatuses();
        }

        [$values, $condition] = match ($operation) {
            'category' => [['category_id' => (int) $target], ['category_id[!]' => (int) $target]],
            'language' => [['language' => (string) $target], ['language[!]' => (string) $target]],
            'publish' => [['status' => 'published', 'published_at' => date('Y-m-d H:i:s')], ['status' => ['draft', 'hidden', '']]],
            'hide' => [['status' => 'hidden'], ['status' => 'published']],
            'archive' => [['status' => 'archived'], ['status[!]' => 'archived']],
            'restore' => [['status' => 'draft', 'published_at' => null], ['status' => ['archived', 'hidden']]],
            default => throw new RuntimeException('Nieznana operacja zbiorcza artykułów.'),
        };

        return $this->database->update('articles', $values, ['id' => $ids] + $condition)->rowCount();
    }

    private function requireVisibilityStatuses(): void
    {
        if ($this->database->connection()->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            return;
        }

        $type = $this->database->query("SHOW COLUMNS FROM articles LIKE 'status'")->fetchColumn(1);
        if (!is_string($type) || !str_contains($type, "'hidden'") || !str_contains($type, "'archived'")) {
            throw new DomainException('Ukrycie i archiwizacja wymagają aktualizacji schematu modułu Artykuły.');
        }
    }

    /** @return list<array{slug: string, title: string, summary: string, seo_title: string, seo_description: string, updated_at: string}> */
    public function seoEntries(): array
    {
        return $this->database->read(
            'articles',
            ['slug', 'title', 'summary', 'seo_title', 'seo_description', 'updated_at'],
            ['status' => 'published', 'ORDER' => ['updated_at' => 'DESC', 'id' => 'DESC']]
        ) ?? [];
    }

    /** @return list<array{title: string, slug: string, summary: string, content: string, language: string}> */
    public function searchCandidates(\SyntaxDevTeam\Cms\Core\PublicSearch $search): array
    {
        [$where, $parameters] = $search->where(['title', 'summary', 'content']);

        return $this->database->query(
            "SELECT title, slug, summary, content, language FROM articles WHERE status = 'published' AND {$where}"
            . ' ORDER BY published_at DESC, id DESC LIMIT 100',
            $parameters
        )?->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** @return array{items: list<array>, page: int, pages: int, total: int} */
    public function searchPublished(string $query, string $category, string $language, int $page, bool $grouped = false): array
    {
        $sql = ' FROM articles JOIN article_categories ON article_categories.id = articles.category_id '
            . "WHERE articles.status = 'published'";
        $parameters = [];

        if ($category !== '') {
            $sql .= ' AND (article_categories.slug = :category OR article_categories.parent_id = '
                . '(SELECT id FROM article_categories WHERE slug = :parent))';
            $parameters[':category'] = $parameters[':parent'] = $category;
        }
        if ($language !== '') {
            $sql .= ' AND articles.language = :language';
            $parameters[':language'] = $language;
        }
        if ($query !== '') {
            $pattern = '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $sql .= " AND (articles.title LIKE :title ESCAPE '!' OR articles.summary LIKE :summary ESCAPE '!'"
                . " OR articles.content LIKE :content ESCAPE '!')";
            $parameters[':title'] = $parameters[':summary'] = $parameters[':content'] = $pattern;
        }

        $columns = 'articles.id, articles.category_id, articles.title, articles.slug, articles.summary, '
            . 'articles.language, articles.published_at, '
            . ($this->seriesAvailable() ? 'articles.series_id, articles.series_position' : 'NULL AS series_id, NULL AS series_position');
        if ($grouped && $this->seriesAvailable()) {
            // One row per series: the newest matching lesson stands for the whole course.
            $sql = ' FROM (SELECT ' . $columns . ', ROW_NUMBER() OVER (PARTITION BY articles.series_id, '
                . 'CASE WHEN articles.series_id IS NULL THEN articles.id ELSE 0 END '
                . 'ORDER BY articles.published_at DESC, articles.id DESC) AS series_rank' . $sql
                . ') articles WHERE articles.series_rank = 1';
        }

        $total = (int) $this->database->query('SELECT COUNT(*)' . $sql, $parameters)->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * self::PAGE_SIZE;
        $items = $total === 0 ? [] : $this->database->query(
            'SELECT ' . $columns . $sql
            . ' ORDER BY articles.published_at DESC, articles.id DESC LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . $offset,
            $parameters
        )->fetchAll(PDO::FETCH_ASSOC);

        return compact('items', 'page', 'pages', 'total');
    }

    /** @return array<int, array{views: string, shares: string, downloads: string}> */
    public function statistics(array $ids = []): array
    {
        $rows = $this->database->read(
            'article_statistics',
            ['article_id', 'views', 'shares', 'downloads'],
            $ids === [] ? null : ['article_id' => $ids]
        ) ?? [];
        $statistics = [];
        foreach ($rows as $row) {
            $statistics[(int) $row['article_id']] = [
                'views' => (string) $row['views'],
                'shares' => (string) $row['shares'],
                'downloads' => (string) $row['downloads'],
            ];
        }

        return $statistics;
    }

    public function incrementStatistic(string $column, string|int $article): void
    {
        if (!in_array($column, ['views', 'shares', 'downloads'], true)) {
            return;
        }

        $key = is_int($article) ? 'id' : 'slug';
        $this->database->query(
            "INSERT INTO article_statistics (article_id, `$column`)
             SELECT id, 1 FROM articles WHERE `$key` = :article AND status = 'published'
             ON DUPLICATE KEY UPDATE `$column` = article_statistics.`$column` + 1",
            [':article' => $article]
        );
    }

    public function find(int $id): ?Article
    {
        $statement = $this->database->query(
            'SELECT ' . $this->selectColumns() . ' FROM articles '
            . 'JOIN article_categories ON article_categories.id = articles.category_id '
            . 'WHERE articles.id = :id LIMIT 1',
            [':id' => $id]
        );
        $row = $statement?->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findPublishedBySlug(string $slug): ?Article
    {
        $statement = $this->database->query(
            'SELECT ' . $this->selectColumns() . ' FROM articles '
            . 'JOIN article_categories ON article_categories.id = articles.category_id '
            . 'WHERE articles.slug = :slug AND articles.status = :status LIMIT 1',
            [':slug' => $slug, ':status' => 'published']
        );
        $row = $statement?->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * @return list<Category>
     */
    public function categories(bool $public = false): array
    {
        $columns = $this->categoryColumns();
        $rows = $public ? $this->database->query(
            'SELECT ' . $columns . ' FROM article_categories WHERE id IN ('
            . 'SELECT category.id FROM articles JOIN article_categories category ON category.id = articles.category_id '
            . "WHERE articles.status = 'published' UNION "
            . 'SELECT category.parent_id FROM articles JOIN article_categories category ON category.id = articles.category_id '
            . "WHERE articles.status = 'published' AND category.parent_id IS NOT NULL) ORDER BY name"
        )->fetchAll(PDO::FETCH_ASSOC) : $this->database->query(
            'SELECT ' . $columns . ' FROM article_categories ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);

        return array_map($this->hydrateCategory(...), $rows);
    }

    public function findCategory(int $id): ?Category
    {
        $row = $this->database->query(
            'SELECT ' . $this->categoryColumns() . ' FROM article_categories WHERE id = :id LIMIT 1',
            [':id' => $id]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->hydrateCategory($row) : null;
    }

    private function hydrateCategory(array $row): Category
    {
        return new Category(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['slug'],
            $row['parent_id'] !== null ? (int) $row['parent_id'] : null,
            (string) ($row['accent'] ?? ''),
            (string) ($row['icon_url'] ?? ''),
        );
    }

    public function categoryExists(int $id): bool
    {
        return $id > 0 && $this->database->count('article_categories', ['id' => $id]) === 1;
    }

    public function rootCategoryExists(int $id): bool
    {
        return $id > 0 && $this->database->count('article_categories', ['id' => $id, 'parent_id' => null]) === 1;
    }

    public function categorySlugExists(string $slug, ?int $exceptId = null): bool
    {
        return $this->database->count('article_categories', ['slug' => $slug] + ($exceptId !== null ? ['id[!]' => $exceptId] : [])) > 0;
    }

    public function categoryNameExists(string $name, ?int $exceptId = null): bool
    {
        return $this->database->count('article_categories', ['name' => $name] + ($exceptId !== null ? ['id[!]' => $exceptId] : [])) > 0;
    }

    public function createCategory(string $name, string $slug, ?int $parentId = null, string $accent = '', string $iconUrl = ''): int
    {
        return (int) $this->database->create('article_categories', [
            'name' => $name,
            'slug' => $slug,
            'parent_id' => $parentId,
        ] + ($this->categoryStylesAvailable() ? ['accent' => $accent, 'icon_url' => $iconUrl] : []));
    }

    public function updateCategory(int $id, string $name, string $slug, string $accent, string $iconUrl): bool
    {
        $statement = $this->database->update('article_categories', [
            'name' => $name,
            'slug' => $slug,
        ] + ($this->categoryStylesAvailable() ? ['accent' => $accent, 'icon_url' => $iconUrl] : []), ['id' => $id]);

        return $statement !== null;
    }

    public function deleteCategory(int $id): bool
    {
        if ($id <= 0 || $this->database->count('articles', ['category_id' => $id]) > 0
            || $this->database->count('article_categories', ['parent_id' => $id]) > 0
        ) {
            return false;
        }

        $statement = $this->database->delete('article_categories', ['id' => $id]);

        return $statement !== null && $statement->rowCount() === 1;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM articles WHERE slug = :slug';
        $parameters = [':slug' => $slug];

        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $parameters[':id'] = $exceptId;
        }

        return (int) $this->database->query($sql, $parameters)?->fetchColumn() > 0;
    }

    public function create(
        int $categoryId,
        string $title,
        string $slug,
        string $summary,
        string $content,
        string $contentFormat,
        int $authorId,
        string $language = 'und',
        string $seoTitle = '',
        string $seoDescription = '',
        ?int $seriesId = null,
        ?int $seriesPosition = null,
    ): int {
        return (int) $this->database->create('articles', $this->withoutMissingSeries([
            'series_id' => $seriesId,
            'series_position' => $seriesId !== null ? $seriesPosition : null,
            'category_id' => $categoryId,
            'title' => $title,
            'slug' => $slug,
            'summary' => $summary,
            'content' => $content,
            'content_format' => $contentFormat,
            'language' => $language,
            'seo_title' => $seoTitle,
            'seo_description' => $seoDescription,
            'status' => 'draft',
            'author_id' => $authorId,
        ]));
    }

    public function update(
        int $id,
        int $categoryId,
        string $title,
        string $slug,
        string $summary,
        string $content,
        string $contentFormat,
        string $language = 'und',
        string $seoTitle = '',
        string $seoDescription = '',
        ?int $seriesId = null,
        ?int $seriesPosition = null,
    ): bool {
        $statement = $this->database->update('articles', $this->withoutMissingSeries([
            'series_id' => $seriesId,
            'series_position' => $seriesId !== null ? $seriesPosition : null,
            'category_id' => $categoryId,
            'title' => $title,
            'slug' => $slug,
            'summary' => $summary,
            'content' => $content,
            'content_format' => $contentFormat,
            'language' => $language,
            'seo_title' => $seoTitle,
            'seo_description' => $seoDescription,
        ]), ['id' => $id]);

        return $statement !== null;
    }

    public function publish(int $id): bool
    {
        $statement = $this->database->update('articles', [
            'status' => 'published',
            'published_at' => date('Y-m-d H:i:s'),
        ], ['id' => $id]);

        return $statement !== null && $statement->rowCount() === 1;
    }

    public function unpublish(int $id): bool
    {
        $statement = $this->database->update('articles', [
            'status' => 'draft',
            'published_at' => null,
        ], ['id' => $id]);

        return $statement !== null && $statement->rowCount() === 1;
    }

    public function delete(int $id): bool
    {
        $statement = $this->database->delete('articles', ['id' => $id]);

        return $statement !== null && $statement->rowCount() === 1;
    }

    /** @return list<ArticleSeries> */
    public function seriesList(): array
    {
        if (!$this->seriesAvailable()) {
            return [];
        }
        $rows = $this->database->query(
            'SELECT article_series.id, article_series.title, article_series.slug, article_series.description, '
            . 'COUNT(articles.id) AS lessons, '
            . "SUM(CASE WHEN articles.status = 'published' THEN 1 ELSE 0 END) AS published_lessons "
            . 'FROM article_series LEFT JOIN articles ON articles.series_id = article_series.id '
            . 'GROUP BY article_series.id, article_series.title, article_series.slug, article_series.description '
            . 'ORDER BY article_series.title'
        )->fetchAll(PDO::FETCH_ASSOC);

        return array_map($this->hydrateSeries(...), $rows);
    }

    public function findSeries(int $id): ?ArticleSeries
    {
        foreach ($this->seriesList() as $series) {
            if ($series->id === $id) {
                return $series;
            }
        }

        return null;
    }

    public function findSeriesBySlug(string $slug): ?ArticleSeries
    {
        foreach ($this->seriesList() as $series) {
            if ($series->slug === $slug) {
                return $series;
            }
        }

        return null;
    }

    /**
     * Published lessons of the given series, keyed by series id, in course order.
     *
     * @param list<int> $seriesIds
     * @return array<int, list<array{id: int, category_id: int, title: string, slug: string, summary: string, language: string, published_at: ?string, series_position: int}>>
     */
    public function publishedLessons(array $seriesIds): array
    {
        $seriesIds = array_values(array_unique(array_filter($seriesIds, static fn (int $id): bool => $id > 0)));
        if ($seriesIds === [] || !$this->seriesAvailable()) {
            return [];
        }
        $placeholders = [];
        $parameters = [];
        foreach ($seriesIds as $index => $id) {
            $placeholders[] = ':series' . $index;
            $parameters[':series' . $index] = $id;
        }
        $rows = $this->database->query(
            'SELECT id, category_id, series_id, title, slug, summary, language, published_at, series_position FROM articles '
            . "WHERE status = 'published' AND series_id IN (" . implode(', ', $placeholders) . ') '
            . 'ORDER BY series_id, series_position, published_at, id',
            $parameters
        )->fetchAll(PDO::FETCH_ASSOC);
        $lessons = [];
        foreach ($rows as $row) {
            $lessons[(int) $row['series_id']][] = [
                'id' => (int) $row['id'],
                'category_id' => (int) $row['category_id'],
                'title' => (string) $row['title'],
                'slug' => (string) $row['slug'],
                'summary' => (string) $row['summary'],
                'language' => (string) $row['language'],
                'published_at' => $row['published_at'] !== null ? (string) $row['published_at'] : null,
                'series_position' => (int) $row['series_position'],
            ];
        }

        return $lessons;
    }

    /** @return list<array{id: int, title: string, status: string, series_position: int}> */
    public function seriesLessons(int $seriesId): array
    {
        $rows = $this->database->query(
            'SELECT id, title, status, series_position FROM articles WHERE series_id = :series ORDER BY series_position, id',
            [':series' => $seriesId]
        )->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'title' => (string) $row['title'],
            'status' => (string) $row['status'],
            'series_position' => (int) $row['series_position'],
        ], $rows);
    }

    public function seriesExists(int $id): bool
    {
        return $id > 0 && $this->seriesAvailable() && $this->database->count('article_series', ['id' => $id]) === 1;
    }

    public function seriesSlugExists(string $slug, ?int $exceptId = null): bool
    {
        return $this->database->count('article_series', ['slug' => $slug] + ($exceptId !== null ? ['id[!]' => $exceptId] : [])) > 0;
    }

    public function seriesPositionTaken(int $seriesId, int $position, ?int $exceptArticleId = null): bool
    {
        return $this->database->count(
            'articles',
            ['series_id' => $seriesId, 'series_position' => $position] + ($exceptArticleId !== null ? ['id[!]' => $exceptArticleId] : [])
        ) > 0;
    }

    public function nextSeriesPosition(int $seriesId): int
    {
        return (int) $this->database->query(
            'SELECT COALESCE(MAX(series_position), 0) + 1 FROM articles WHERE series_id = :series',
            [':series' => $seriesId]
        )->fetchColumn();
    }

    public function createSeries(string $title, string $slug, string $description): int
    {
        return (int) $this->database->create('article_series', [
            'title' => $title,
            'slug' => $slug,
            'description' => $description,
        ]);
    }

    public function updateSeries(int $id, string $title, string $slug, string $description): bool
    {
        return $this->database->update('article_series', [
            'title' => $title,
            'slug' => $slug,
            'description' => $description,
        ], ['id' => $id]) !== null;
    }

    public function deleteSeries(int $id): bool
    {
        if ($id <= 0 || $this->database->count('articles', ['series_id' => $id]) > 0) {
            return false;
        }

        $statement = $this->database->delete('article_series', ['id' => $id]);

        return $statement !== null && $statement->rowCount() === 1;
    }

    /** @return list<array{slug: string, title: string, description: string}> */
    public function seriesSeoEntries(): array
    {
        if (!$this->seriesAvailable()) {
            return [];
        }

        return $this->database->query(
            'SELECT article_series.slug, article_series.title, article_series.description FROM article_series '
            . "WHERE EXISTS (SELECT 1 FROM articles WHERE articles.series_id = article_series.id AND articles.status = 'published') "
            . 'ORDER BY article_series.title'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Appends articles in publication order after the last lesson. Articles already
     * in the target series keep their position.
     *
     * @param non-empty-list<int> $ids
     */
    private function appendToSeries(int $seriesId, array $ids): int
    {
        $pdo = $this->database->connection()->pdo;
        $pdo->beginTransaction();
        try {
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
                // Serializes concurrent appends so positions stay unique.
                $this->database->query('SELECT id FROM article_series WHERE id = :id FOR UPDATE', [':id' => $seriesId]);
            }
            $rows = $this->database->read(
                'articles',
                ['id', 'series_id'],
                ['id' => $ids, 'ORDER' => ['published_at' => 'ASC', 'id' => 'ASC']]
            ) ?? [];
            $position = $this->nextSeriesPosition($seriesId);
            $changed = 0;
            foreach ($rows as $row) {
                if ((int) ($row['series_id'] ?? 0) === $seriesId) {
                    continue;
                }
                $this->database->update(
                    'articles',
                    ['series_id' => $seriesId, 'series_position' => $position++],
                    ['id' => (int) $row['id']]
                );
                $changed++;
            }
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        return $changed;
    }

    private function hydrateSeries(array $row): ArticleSeries
    {
        return new ArticleSeries(
            (int) $row['id'],
            (string) $row['title'],
            (string) $row['slug'],
            (string) $row['description'],
            (int) ($row['lessons'] ?? 0),
            (int) ($row['published_lessons'] ?? 0),
        );
    }

    private function hydrate(array $row): Article
    {
        return new Article(
            (int) $row['id'],
            (int) $row['category_id'],
            (string) $row['category_name'],
            (string) $row['title'],
            (string) $row['slug'],
            (string) $row['summary'],
            (string) ($row['content'] ?? ''),
            (string) ($row['content_format'] ?? 'html'),
            (string) $row['status'],
            (int) $row['author_id'],
            $row['published_at'] !== null ? (string) $row['published_at'] : null,
            (string) $row['created_at'],
            (string) $row['updated_at'],
            (string) $row['language'],
            (string) $row['seo_title'],
            (string) $row['seo_description'],
            isset($row['series_id']) ? (int) $row['series_id'] : null,
            isset($row['series_position']) ? (int) $row['series_position'] : null,
        );
    }
}
