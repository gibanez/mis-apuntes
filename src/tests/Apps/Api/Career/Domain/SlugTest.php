<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Slug;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectSection;

it('normalizes names into lowercase url safe slugs', function () {
    expect(Slug::fromName('  Psicología  Educacional! '))->toBe('psicologia-educacional')
        ->and(Slug::fromName('Ñandú / Matemática II'))->toBe('nandu-matematica-ii')
        ->and(Slug::fromName('---'))->toBe('item')
        ->and(strlen(Slug::fromName(str_repeat('a', 300))))->toBe(Slug::MAX_LENGTH);
});

it('adds a numeric suffix when a slug is already taken', function () {
    $used = ['psicologia', 'psicologia-2'];

    $slug = Slug::unique('Psicología', function (string $candidate) use ($used): bool {
        return in_array($candidate, $used, true);
    });

    expect($slug)->toBe('psicologia-3');
});

it('keeps the slug stable when an entity is renamed', function () {
    $career = Career::create('Ingeniería', null, null, Career::STATUS_ACTIVE, 'ingenieria');
    $subject = Subject::create(
        $career->id(),
        'Psicología',
        null,
        null,
        null,
        null,
        Subject::STATUS_ACTIVE,
        null,
        null,
        [],
        Subject::KIND_REGULAR,
        null,
        'psicologia'
    );
    $section = SubjectSection::create($subject->id(), 'Parcial 1', [], [], 'parcial-1');

    $career->updateDetails('Otro nombre', null, null, Career::STATUS_ACTIVE);
    $subject->updateDetails(
        'Otro nombre',
        null,
        null,
        null,
        null,
        Subject::STATUS_ACTIVE,
        null,
        null,
        [],
        Subject::KIND_REGULAR,
        Subject::DEFAULT_COLOR
    );
    $section->updateDetails('Otro título', [], []);

    expect($career->slug())->toBe('ingenieria')
        ->and($subject->slug())->toBe('psicologia')
        ->and($section->slug())->toBe('parcial-1')
        ->and($career->toArray()['slug'])->toBe('ingenieria')
        ->and($subject->toArray()['slug'])->toBe('psicologia')
        ->and($section->toArray()['slug'])->toBe('parcial-1');
});

it('derives a slug automatically when none is supplied', function () {
    expect(Career::create('Diseño Gráfico')->slug())->toBe('diseno-grafico')
        ->and(SubjectSection::create('subject-1', 'Clase 1')->slug())->toBe('clase-1');
});
