<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\SubjectGrade;

test('una calificación guarda nota texto, fecha, descripción e imágenes', function (): void {
    $grade = SubjectGrade::create(
        'subject-1',
        ' 8,5 ',
        '2026-12-18',
        '  Foto del examen  ',
        ['file-1', 'file-2', 'file-1']
    );

    expect($grade->grade())->toBe('8,5')
        ->and($grade->gradedAt())->toBe('2026-12-18')
        ->and($grade->description())->toBe('Foto del examen')
        ->and($grade->fileIds())->toBe(['file-1', 'file-2'])
        ->and($grade->toArray()['fileIds'])->toBe(['file-1', 'file-2']);
});

test('una calificación requiere nota y fecha válida', function (): void {
    SubjectGrade::create('subject-1', '   ', '2026-12-18', null);
})->throws(InvalidArgumentException::class, 'Grade is required.');

test('una calificación rechaza una fecha inválida', function (): void {
    SubjectGrade::create('subject-1', '8', '2026-13-01', null);
})->throws(InvalidArgumentException::class, 'Grade date must be a valid date in YYYY-MM-DD format.');

test('una calificación rechaza una nota demasiado larga', function (): void {
    SubjectGrade::create('subject-1', str_repeat('a', 33), '2026-12-18', null);
})->throws(InvalidArgumentException::class, 'Grade must be 32 characters or fewer.');

test('una calificación se actualiza conservando su id', function (): void {
    $grade = SubjectGrade::create('subject-1', '8', '2026-12-18', null, ['file-1']);
    $id = $grade->id();

    $grade->updateDetails('Aprobado', '2026-12-20', 'Segundo intento', ['file-2']);

    expect($grade->id())->toBe($id)
        ->and($grade->grade())->toBe('Aprobado')
        ->and($grade->gradedAt())->toBe('2026-12-20')
        ->and($grade->fileIds())->toBe(['file-2']);
});

test('una calificación distingue la materia a la que pertenece', function (): void {
    $grade = SubjectGrade::create('subject-1', '8', '2026-12-18', null);

    expect($grade->belongsToSubject('subject-1'))->toBeTrue()
        ->and($grade->belongsToSubject('subject-2'))->toBeFalse();
});
