<?php

declare(strict_types=1);

use Gaby\Shared\Persistence\SqliteQueryTranslator;

test('convierte el upsert de MySQL en ON CONFLICT', function (): void {
    $sql = "INSERT INTO users (id, name, email)
            VALUES (:id, :name, :email)
            ON DUPLICATE KEY UPDATE
               name = VALUES(name),
               email = VALUES(email)";

    $translated = SqliteQueryTranslator::translate($sql);

    expect($translated)->toContain('ON CONFLICT DO UPDATE SET');
    expect($translated)->toContain('name = excluded.name');
    expect($translated)->toContain('email = excluded.email');
    expect($translated)->not->toContain('ON DUPLICATE KEY UPDATE');
    expect($translated)->not->toContain('VALUES(');
});

test('convierte INSERT IGNORE en INSERT OR IGNORE', function (): void {
    $sql = "INSERT IGNORE INTO subject_section_files (section_id, file_id)
            VALUES (:section_id, :file_id)";

    expect(SqliteQueryTranslator::translate($sql))
        ->toBe("INSERT OR IGNORE INTO subject_section_files (section_id, file_id)
            VALUES (:section_id, :file_id)");
});

test('convierte CONCAT_WS en concatenacion con el separador', function (): void {
    $sql = "SELECT CONCAT_WS(' ', COALESCE(s.name, ''), COALESCE(s.description, '')) AS body
            FROM subjects s";

    expect(SqliteQueryTranslator::translate($sql))
        ->toBe("SELECT (COALESCE(s.name, '') || ' ' || COALESCE(s.description, '')) AS body
            FROM subjects s");
});

test('traduce varios CONCAT_WS en la misma consulta', function (): void {
    $sql = 'SELECT CONCAT_WS(\' \', a, b), CONCAT_WS(\'-\', c, d) FROM t';

    expect(SqliteQueryTranslator::translate($sql))
        ->toBe("SELECT (a || ' ' || b), (c || '-' || d) FROM t");
});

test('no toca una consulta que ya es compatible', function (): void {
    $sql = 'SELECT * FROM subjects WHERE career_id = :career_id ORDER BY seq ASC';

    expect(SqliteQueryTranslator::translate($sql))->toBe($sql);
});

test('respeta las comas y parentesis dentro de los argumentos', function (): void {
    $sql = "SELECT CONCAT_WS(' ', COALESCE(a, 'x,y'), TRIM(b)) FROM t";

    expect(SqliteQueryTranslator::translate($sql))
        ->toBe("SELECT (COALESCE(a, 'x,y') || ' ' || TRIM(b)) FROM t");
});
