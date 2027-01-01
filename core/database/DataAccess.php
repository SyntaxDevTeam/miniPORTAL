<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Database;

use PDO;
use PDOStatement;

/** Stable DAL for repositories. The PDO escape hatch is for existing complex SQL/locks only. */
interface DataAccess
{
    public function create(string $table, array $data): ?string;
    public function read(string $table, array|string $columns = '*', mixed $where = null): ?array;
    public function update(string $table, array $data, mixed $where = null): ?PDOStatement;
    public function delete(string $table, mixed $where): ?PDOStatement;
    public function count(string $table, mixed $where = null): ?int;
    public function query(string $statement, array $map = []): ?PDOStatement;
    public function insert(string $table, array $values, ?string $primaryKey = null): ?PDOStatement;
    public function id(): ?string;
    public function pdo(): PDO;

    /** Strict false rolls back; thrown errors roll back and propagate. No implicit nested transactions. */
    public function transaction(callable $work): mixed;
}
