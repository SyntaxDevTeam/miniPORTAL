<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/**
 * One query to the public search. Modules answer through the "public.search" filter with groups of results
 * and pass only what the visitor may open.
 */
final readonly class PublicSearch
{
    public const string HOOK = 'public.search';
    public const int GROUP_LIMIT = 8;
    private const int MAX_TERMS = 6;

    public string $query;

    /** @var list<string> */
    public array $terms;

    public function __construct(string $query, public bool $authenticated = false, public bool $polish = false)
    {
        $query = trim((string) preg_replace('/\s+/u', ' ', $query));
        $this->query = self::cut($query, 100);
        $terms = preg_split('/[^\p{L}\p{N}_.+#-]+/u', self::fold($this->query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $terms = array_filter($terms, static fn (string $term): bool => preg_match('/\A.{2,}\z/us', $term) === 1);
        $this->terms = array_slice(array_values(array_unique($terms)), 0, self::MAX_TERMS);
    }

    /** The portal has one language, chosen in its settings. */
    public function label(string $polish, string $english): string
    {
        return $this->polish ? $polish : $english;
    }

    public function isEmpty(): bool
    {
        return $this->terms === [];
    }

    /**
     * Keeps candidates that contain every term; a term in the title counts more than one in the text.
     *
     * @param iterable<array{title:string,summary:string,href:string,content?:string,keywords?:string,language?:string}> $candidates
     * @return array{label:string,total:int,score:int,items:list<array{title:string,summary:string,href:string,language:string}>}|null
     */
    public function group(string $label, iterable $candidates): ?array
    {
        $found = [];
        foreach ($candidates as $candidate) {
            $title = self::fold($candidate['title']);
            $keywords = self::fold($candidate['keywords'] ?? '');
            $summary = self::fold($candidate['summary']);
            $content = self::fold($candidate['content'] ?? '');
            $score = 0;
            foreach ($this->terms as $term) {
                // The shorter the title around the term, the closer the match: "PunisherX" before its manual pages.
                $points = (str_contains($title, $term) ? 6 + max(0, 5 - intdiv(strlen($title) - strlen($term), 3)) : 0)
                    + (str_contains($keywords, $term) ? 3 : 0) + (str_contains($summary, $term) ? 2 : 0)
                    + (str_contains($content, $term) ? 1 : 0);
                if ($points === 0) {
                    continue 2;
                }
                $score += $points;
            }
            $found[] = ['score' => $score, 'item' => [
                'title' => $candidate['title'],
                'summary' => $this->excerpt($candidate['summary'] !== '' ? $candidate['summary'] : ($candidate['content'] ?? '')),
                'href' => $candidate['href'],
                'language' => $candidate['language'] ?? 'und',
            ]];
        }
        if ($found === []) {
            return null;
        }
        usort($found, static fn (array $left, array $right): int => $right['score'] <=> $left['score']);

        return [
            'label' => $label,
            'total' => count($found),
            'score' => $found[0]['score'],
            'items' => array_column(array_slice($found, 0, self::GROUP_LIMIT), 'item'),
        ];
    }

    /**
     * SQL condition that narrows the rows before they are read. Column names come from the module, never from a visitor.
     *
     * @param list<string> $columns
     * @return array{0:string,1:array<string,string>}
     */
    public function where(array $columns): array
    {
        $conditions = [];
        $parameters = [];
        foreach ($this->terms as $index => $term) {
            $any = [];
            foreach ($columns as $column => $name) {
                $key = ":search_{$index}_{$column}";
                $any[] = "{$name} LIKE {$key} ESCAPE '!'";
                $parameters[$key] = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            }
            $conditions[] = '(' . implode(' OR ', $any) . ')';
        }

        return [$conditions === [] ? '1 = 0' : implode(' AND ', $conditions), $parameters];
    }

    private function excerpt(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace(['/!?\[([^\]]*)\]\([^)]*\)/u', '/[#*`>|~]+/u', '/\s+/u'], ['$1', ' ', ' '], $text));
        $short = self::cut($text, 180);

        return $short === $text ? $text : rtrim((string) preg_replace('/\s+\S*\z/u', '', $short)) . '…';
    }

    private static function cut(string $text, int $characters): string
    {
        return preg_match('/\A.{0,' . $characters . '}/us', $text, $match) === 1 ? $match[0] : '';
    }

    /** Case and Polish letters do not matter: "zolw" finds "Żółw". */
    private static function fold(string $text): string
    {
        return strtr(strtolower(strtr($text, [
            'Ą' => 'ą', 'Ć' => 'ć', 'Ę' => 'ę', 'Ł' => 'ł', 'Ń' => 'ń', 'Ó' => 'ó', 'Ś' => 'ś', 'Ź' => 'ź', 'Ż' => 'ż',
        ])), ['ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z']);
    }
}
