<?php

declare(strict_types=1);

use Gaby\Apps\Api\Ai\Application\Ask\AskCommand;
use Gaby\Apps\Api\Ai\Application\Ask\AskHandler;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Tests\Apps\Api\Ai\Doubles\FakeAiResponder;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectFileRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectSectionRepository;

function makeAskHandler(FakeAiResponder $responder): array
{
    $subjects = new InMemorySubjectRepository();
    $sections = new InMemorySubjectSectionRepository();
    $files = new InMemorySubjectFileRepository();

    return [
        new AskHandler($subjects, $sections, $files, $responder),
        $subjects,
        $sections,
        $files,
    ];
}

it('answers a general question without subject context', function (): void {
    $responder = new FakeAiResponder('Hola');
    [$handler] = makeAskHandler($responder);

    $reply = $handler->handle(new AskCommand(null, '¿Cómo estás?'));

    expect($reply)->toBe('Hola');
    expect($responder->userPrompt)->toContain('¿Cómo estás?');
    expect($responder->userPrompt)->not->toContain('Contexto de la materia');
    expect($responder->systemPrompt)->toContain('español');
});

it('adds notes and OCR text from the subject as context', function (): void {
    $responder = new FakeAiResponder('Resumen');
    [$handler, $subjects, $sections, $files] = makeAskHandler($responder);

    $subject = Subject::create('career-1', 'Psicologia Educacional', 'Apuntes de la materia');
    $subjects->save($subject);

    $sections->save(SubjectSection::create(
        $subject->id(),
        'Parcial 1',
        [],
        [['title' => 'Resumen', 'content' => 'Contenido de la nota']]
    ));

    $files->save(SubjectFile::create(
        $subject->id(),
        'foto.png',
        'media/subjects/foto.png',
        'image/png',
        1024,
        'Texto extraido por OCR'
    ));

    $reply = $handler->handle(new AskCommand($subject->id(), '¿Qué dice el parcial?'));

    expect($reply)->toBe('Resumen');
    expect($responder->userPrompt)->toContain('Psicologia Educacional');
    expect($responder->userPrompt)->toContain('Contenido de la nota');
    expect($responder->userPrompt)->toContain('Texto extraido por OCR');
    expect($responder->userPrompt)->toContain('¿Qué dice el parcial?');
});

it('uses generated Markdown instead of OCR text when the file has both', function (): void {
    $responder = new FakeAiResponder('Resumen');
    [$handler, $subjects, , $files] = makeAskHandler($responder);

    $subject = Subject::create('career-1', 'Psicologia Educacional');
    $subjects->save($subject);

    $file = SubjectFile::create(
        $subject->id(),
        'apunte.png',
        'media/subjects/apunte.png',
        'image/png',
        1024,
        'Texto del OCR que no debe duplicarse'
    );
    $files->save($file->withAiMarkdownState('# Resumen generado por IA', 'done'));

    $handler->handle(new AskCommand($subject->id(), '¿Qué dice el apunte?'));

    expect($responder->userPrompt)->toContain('Contenido Markdown generado de archivos (todos los archivos con Markdown):');
    expect($responder->userPrompt)->toContain('# Resumen generado por IA');
    expect($responder->userPrompt)->not->toContain('Texto del OCR que no debe duplicarse');
});

it('names the selected section and sends all notes and all file Markdown', function (): void {
    $responder = new FakeAiResponder('Resumen');
    [$handler, $subjects, $sections, $files] = makeAskHandler($responder);

    $subject = Subject::create('career-1', 'Psicologia Educacional');
    $subjects->save($subject);

    $sections->save(SubjectSection::create(
        $subject->id(),
        'Parcial 1',
        [],
        [['title' => 'Primer tema', 'content' => 'Nota del parcial 1']]
    ));
    $selected = SubjectSection::create(
        $subject->id(),
        'Parcial 2',
        [],
        [['title' => 'Segundo tema', 'content' => 'Nota del parcial 2']]
    );
    $sections->save($selected);

    foreach (range(1, 13) as $index) {
        $file = SubjectFile::create(
            $subject->id(),
            'apunte-' . $index . '.txt',
            'media/subjects/apunte-' . $index . '.txt',
            'text/plain',
            1024
        );
        $files->save($file->withAiMarkdownState('# Markdown ' . $index, 'done'));
    }

    $handler->handle(new AskCommand($subject->id(), '¿Qué dice el apunte?', $selected->id()));

    expect($responder->userPrompt)->toContain('Materia: Psicologia Educacional');
    expect($responder->userPrompt)->toContain('Sección seleccionada: Parcial 2');
    expect($responder->userPrompt)->toContain('- Sección: Parcial 2 (seleccionada)');
    expect($responder->userPrompt)->toContain('Índice de notas por título:');
    expect($responder->userPrompt)->toContain('- "Primer tema" (sección: Parcial 1)');
    expect($responder->userPrompt)->toContain('  * Nota "Segundo tema":');
    expect($responder->userPrompt)->toContain('Nota del parcial 1');
    expect($responder->userPrompt)->toContain('Nota del parcial 2');
    expect($responder->userPrompt)->toContain('# Markdown 1');
    expect($responder->userPrompt)->toContain('# Markdown 13');
});

it('fails when the requested subject does not exist', function (): void {
    $responder = new FakeAiResponder();
    [$handler] = makeAskHandler($responder);

    expect(fn () => $handler->handle(new AskCommand('missing-id', 'Pregunta')))
        ->toThrow(SubjectNotFoundException::class);
});

it('fails when the requested section does not belong to the subject', function (): void {
    $responder = new FakeAiResponder();
    [$handler, $subjects, $sections] = makeAskHandler($responder);

    $subject = Subject::create('career-1', 'Psicologia Educacional');
    $subjects->save($subject);

    $otherSection = SubjectSection::create('other-subject', 'Otra materia');
    $sections->save($otherSection);

    expect(fn () => $handler->handle(new AskCommand($subject->id(), 'Pregunta', $otherSection->id())))
        ->toThrow(SubjectSectionNotFoundException::class);

    expect(fn () => $handler->handle(new AskCommand($subject->id(), 'Pregunta', 'missing-section')))
        ->toThrow(SubjectSectionNotFoundException::class);
});
