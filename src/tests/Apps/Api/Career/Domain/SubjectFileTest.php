<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\SubjectFile;

test('genera un id y expone una url publica', function (): void {
    $file = SubjectFile::create('subject-1', 'apunte.pdf', 'media/subjects/subject-1/abc.pdf', 'application/pdf', 2048);

    expect($file->id())->toMatch('/^[0-9a-f-]{36}$/');
    expect($file->originalName())->toBe('apunte.pdf');
    expect($file->toArray()['url'])->toBe(
        '/api/subjects/subject-1/files/' . $file->id() . '/download'
    );
});

test('mapea los mime types permitidos a extensiones', function (): void {
    expect(SubjectFile::extensionForMime('application/pdf'))->toBe('pdf');
    expect(SubjectFile::extensionForMime('IMAGE/PNG'))->toBe('png');
    expect(SubjectFile::extensionForMime('application/x-msdownload'))->toBe('');
});

test('acepta audios mp3 y m4a y los marca como audio', function (string $mime, string $extension): void {
    expect(SubjectFile::extensionForMime($mime))->toBe($extension);
    expect(SubjectFile::isAudioMime($mime))->toBeTrue();

    $file = SubjectFile::create('subject-1', "clase.$extension", "media/subjects/subject-1/abc.$extension", $mime, 1024);

    expect($file->isAudio())->toBeTrue();
    expect($file->toArray()['isAudio'])->toBeTrue();
})->with([
    'mp3' => ['audio/mpeg', 'mp3'],
    'm4a' => ['audio/mp4', 'm4a'],
    'm4a variante' => ['audio/x-m4a', 'm4a'],
]);

test('una imagen no se considera audio', function (): void {
    $file = SubjectFile::create('subject-1', 'foto.png', 'media/subjects/subject-1/abc.png', 'image/png', 1024);

    expect($file->isAudio())->toBeFalse();
    expect($file->toArray()['isAudio'])->toBeFalse();
});

test('rechaza archivos demasiado grandes', function (): void {
    expect(function (): void {
        SubjectFile::create('subject-1', 'grande.pdf', 'media/x.pdf', 'application/pdf', SubjectFile::MAX_SIZE_BYTES + 1);
    })->toThrow(InvalidArgumentException::class);
});
