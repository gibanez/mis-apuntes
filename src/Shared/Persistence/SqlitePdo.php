<?php

declare(strict_types=1);

namespace Gaby\Shared\Persistence;

use PDO;
use PDOStatement;

/**
 * PDO connection for SQLite that understands the small MySQL dialect the
 * repositories are written in. The translation lives in
 * {@see SqliteQueryTranslator}; this class only hooks the statements.
 */
final class SqlitePdo extends PDO
{
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare(SqliteQueryTranslator::translate($query), $options);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $translated = SqliteQueryTranslator::translate($query);

        if ($fetchMode === null) {
            return parent::query($translated);
        }

        return parent::query($translated, $fetchMode, ...$fetchModeArgs);
    }

    public function exec(string $statement): int|false
    {
        return parent::exec(SqliteQueryTranslator::translate($statement));
    }
}
