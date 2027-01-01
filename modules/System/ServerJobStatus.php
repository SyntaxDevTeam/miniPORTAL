<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Modules\System;

/**
 * Last successful runs of server jobs (systemd timers). Every job leaves one JSON file after success;
 * the file time is the time of the run. A job that fails or stops running becomes overdue.
 */
final class ServerJobStatus
{
    public const string ROUTE = 'system_admin.server_job_overdue';

    public function __construct(private readonly string $directory)
    {
    }

    public function available(): bool
    {
        return is_dir($this->directory);
    }

    public function hasBackups(): bool
    {
        return is_file($this->backupFile());
    }

    /** @return list<array{id:string,label:string,finished:?int,limit_hours:int,late:bool}> */
    public function jobs(int $now): array
    {
        $jobs = [];
        foreach (glob($this->directory . '/*.json') ?: [] as $file) {
            $job = json_decode((string) @file_get_contents($file), true);
            $finished = @filemtime($file);
            $limit = is_array($job) ? max(1, (int) ($job['max_age_hours'] ?? 24)) : 24;
            $jobs[] = [
                'id' => basename($file, '.json'),
                'label' => is_array($job) && is_string($job['label'] ?? null) ? $job['label'] : basename($file, '.json'),
                'finished' => $finished === false ? null : $finished,
                'limit_hours' => $limit,
                'late' => $finished === false || $now - $finished > $limit * 3600,
            ];
        }

        return $jobs;
    }

    /** @return array{meta:string,headers:list<string>,rows:list<list<string>>,empty:string} */
    public function panel(int $now): array
    {
        $jobs = $this->jobs($now);
        $overdue = count(array_filter($jobs, static fn (array $job): bool => $job['late']));

        return [
            'meta' => $overdue === 0 ? 'Wszystkie działają' : 'Do sprawdzenia: ' . $overdue,
            'headers' => ['Zadanie', 'Ostatnie udane uruchomienie', 'Stan'],
            'rows' => array_map(static fn (array $job): array => [
                $job['label'],
                $job['finished'] === null ? 'Brak danych' : date('Y-m-d H:i', $job['finished']),
                $job['late'] ? 'Wymaga sprawdzenia' : 'Działa',
            ], $jobs),
            'empty' => 'Żadne zadanie nie zapisało jeszcze wyniku.',
        ];
    }

    /**
     * One message per outage: the event contains the last successful run, so it changes only after a recovery.
     *
     * @return list<array{event:string,payload:array{content:string,allowed_mentions:array{parse:list<string>}}}>
     */
    public function alerts(int $now, \DateTimeZone $zone): array
    {
        $alerts = [];
        foreach ($this->jobs($now) as $job) {
            if (!$job['late']) {
                continue;
            }
            $last = $job['finished'] === null
                ? 'brak danych'
                : (new \DateTimeImmutable('@' . $job['finished']))->setTimezone($zone)->format('Y-m-d H:i');
            $label = str_replace(['`', '*', '@'], '', $job['label']);
            $alerts[] = [
                'event' => 'server-job-overdue:' . hash('sha256', $job['id'] . '|' . ($job['finished'] ?? 0)),
                'payload' => [
                    'content' => "**Zadanie serwera nie działa**\n{$label}\nOstatnie udane uruchomienie: {$last}"
                        . " · Dozwolona przerwa: {$job['limit_hours']} godz.\nSprawdź na serwerze: `systemctl list-timers 'miniportal-*'`",
                    'allowed_mentions' => ['parse' => []],
                ],
            ];
        }

        return $alerts;
    }

    /**
     * Copies stay readable only for root; the backup job publishes just their names, sizes and test results.
     *
     * @return array{meta:string,headers:list<string>,rows:list<list<string>>,empty:string}
     */
    public function backupPanel(int $now): array
    {
        $summary = json_decode((string) @file_get_contents($this->backupFile()), true);
        $summary = is_array($summary) ? $summary : [];
        $rows = [];
        $newest = null;
        foreach (array_slice(is_array($summary['copies'] ?? null) ? $summary['copies'] : [], 0, 14) as $copy) {
            $created = is_array($copy) ? strtotime((string) ($copy['created'] ?? '')) : false;
            if ($created === false) {
                continue;
            }
            $newest = max($newest ?? 0, $created);
            $rows[] = [
                date('Y-m-d H:i', $created),
                (int) ($copy['databases'] ?? 0) . ' baz, ' . number_format((int) ($copy['bytes'] ?? 0) / 1048576, 0, ',', ' ') . ' MB',
                ($copy['remote'] ?? false) === true ? 'Serwer i Google Drive' : 'Tylko serwer',
            ];
        }
        $test = is_array($summary['restore_test'] ?? null) ? $summary['restore_test'] : [];
        $tested = strtotime((string) ($test['tested'] ?? ''));
        if ($tested !== false) {
            $rows[] = [
                date('Y-m-d H:i', $tested),
                'Próba odtworzenia bazy portalu: ' . (int) ($test['tables'] ?? 0) . ' tabel w ' . (int) ($test['seconds'] ?? 0) . ' s',
                ($test['ok'] ?? false) === true ? 'Udana' : 'Nieudana, wymaga sprawdzenia',
            ];
        }
        $fresh = $newest !== null && $now - $newest <= 26 * 3600;

        return [
            'meta' => ($fresh ? 'Aktualna kopia' : 'Brak aktualnej kopii')
                . ($tested === false ? ' · bez próby odtworzenia' : ''),
            'headers' => ['Data', 'Zawartość', 'Stan'],
            'rows' => $rows,
            'empty' => 'Nie ma jeszcze żadnej kopii.',
        ];
    }

    private function backupFile(): string
    {
        return $this->directory . '/backups/summary.json';
    }
}
