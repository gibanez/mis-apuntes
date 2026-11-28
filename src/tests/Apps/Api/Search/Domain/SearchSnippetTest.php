<?php

declare(strict_types=1);

use Gaby\Apps\Api\Search\Domain\SearchSnippet;

test('un texto corto se devuelve completo y sin etiquetas', function (): void {
    expect(SearchSnippet::make('<p>Una nota de práctica</p>', 'práctica'))->toBe('Una nota de práctica');
});

test('un texto largo se acorta alrededor del término buscado', function (): void {
    $text = str_repeat('apunte ', 20) . ' práctica buscada ' . str_repeat('final ', 20);

    $snippet = SearchSnippet::make($text, 'práctica', 60);

    expect($snippet)->toContain('práctica buscada');
    expect($snippet)->toStartWith('…');
    expect(mb_strlen($snippet, 'UTF-8'))->toBeLessThanOrEqual(62);
});
