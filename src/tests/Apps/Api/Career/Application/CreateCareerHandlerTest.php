<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\CreateCareer\CreateCareerCommand;
use Gaby\Apps\Api\Career\Application\CreateCareer\CreateCareerHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;

test('crea una carrera con detalle academico', function (): void {
    $careers = new InMemoryCareerRepository();
    $handler = new CreateCareerHandler($careers);

    $career = $handler->handle(new CreateCareerCommand(
        'Ingenieria',
        'Carrera de ejemplo',
        8,
        Career::STATUS_ACTIVE
    ));

    expect($career->name())->toBe('Ingenieria');
    expect($career->description())->toBe('Carrera de ejemplo');
    expect($career->durationSemesters())->toBe(8);
    expect($career->isActive())->toBeTrue();
    expect($careers->findById($career->id()))->not->toBeNull();
});
