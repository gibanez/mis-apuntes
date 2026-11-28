<?php

declare(strict_types=1);

use Gaby\Apps\Api\Search\Application\GlobalSearch\GlobalSearchHandler;
use Gaby\Apps\Api\Search\Application\GlobalSearch\GlobalSearchQuery;
use Gaby\Apps\Api\Search\Domain\SearchResult;
use Gaby\Tests\Apps\Api\Search\Doubles\InMemorySearchRepository;

test('ignora búsquedas de una sola letra', function (): void {
    $repository = new InMemorySearchRepository([
        new SearchResult('subject', 'id', 'Practica', '', 0),
    ]);
    $handler = new GlobalSearchHandler($repository);

    expect($handler->handle(new GlobalSearchQuery('a')))->toBe([]);
    expect($repository->lastTerm)->toBe('');
});

test('delega la búsqueda con el término y el límite recibidos', function (): void {
    $result = new SearchResult('subject', 'id', 'Practica Profesional', 'Resumen', 0);
    $repository = new InMemorySearchRepository([$result]);
    $handler = new GlobalSearchHandler($repository);

    $results = $handler->handle(new GlobalSearchQuery('practica', 5, null, 'user-1'));

    expect($results)->toBe([$result]);
    expect($repository->lastTerm)->toBe('practica');
    expect($repository->lastLimit)->toBe(5);
    expect($repository->lastSectionId)->toBe(null);
    expect($repository->lastUserId)->toBe('user-1');
});

test('pasa el id de sección al repositorio cuando la búsqueda está acotada', function (): void {
    $result = new SearchResult('note', 'note-id', 'Titulo', 'Contenido', 0, '', 'materia', 'seccion');
    $repository = new InMemorySearchRepository([$result]);
    $handler = new GlobalSearchHandler($repository);

    $results = $handler->handle(new GlobalSearchQuery('practica', 30, 'section-id'));

    expect($results)->toBe([$result]);
    expect($repository->lastSectionId)->toBe('section-id');
});
