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

test('normaliza un m4a aunque el servidor lo detecte como video mp4', function (): void {
    expect(SubjectFile::normalizeMime('video/mp4', 'clase.m4a'))->toBe('audio/mp4');
    expect(SubjectFile::normalizeMime('application/octet-stream', 'clase.m4a'))->toBe('audio/mp4');
    expect(SubjectFile::normalizeMime('AUDIO/MP3', 'clase.mp3'))->toBe('audio/mpeg');
    // Un mp4 de video real no se convierte en audio.
    expect(SubjectFile::normalizeMime('video/mp4', 'video.mp4'))->toBe('video/mp4');

    $file = SubjectFile::create('subject-1', 'clase.m4a', 'media/clase.m4a', 'video/mp4', 2048);

    expect($file->mimeType())->toBe('audio/mp4');
    expect($file->isAudio())->toBeTrue();
});

test('los audios aceptan hasta 100 MB y el resto sigue en 10 MB', function (): void {
    $audio = SubjectFile::create(
        'subject-1',
        'clase.m4a',
        'media/clase.m4a',
        'audio/mp4',
        SubjectFile::MAX_AUDIO_SIZE_BYTES
    );

    expect($audio->sizeBytes())->toBe(SubjectFile::MAX_AUDIO_SIZE_BYTES);
    expect(SubjectFile::maxSizeForMime('audio/mpeg'))->toBe(SubjectFile::MAX_AUDIO_SIZE_BYTES);
    expect(SubjectFile::maxSizeForMime('application/pdf'))->toBe(SubjectFile::MAX_SIZE_BYTES);
    expect(SubjectFile::sizeErrorMessage('audio/mpeg'))->toBe('File size must be between 1 byte and 100 MB.');
    expect(SubjectFile::sizeErrorMessage('application/pdf'))->toBe('File size must be between 1 byte and 10 MB.');

    expect(function (): void {
        SubjectFile::create(
            'subject-1',
            'clase.mp3',
            'media/clase.mp3',
            'audio/mpeg',
            SubjectFile::MAX_AUDIO_SIZE_BYTES + 1
        );
    })->toThrow(InvalidArgumentException::class);
});
