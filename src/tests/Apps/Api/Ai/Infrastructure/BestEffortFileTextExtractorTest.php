<?php

declare(strict_types=1);

use Gaby\Apps\Api\Ai\Domain\AudioTranscriberInterface;
use Gaby\Apps\Api\Ai\Domain\Exception\FileTextExtractionException;
use Gaby\Apps\Api\Ai\Infrastructure\Extraction\BestEffortFileTextExtractor;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Tests\Apps\Api\Ai\Doubles\FakeAudioTranscriber;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeOcrTextExtractor;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeSubjectFileStorage;

function textExtractorFixture(?AudioTranscriberInterface $audio = null): BestEffortFileTextExtractor
{
    return new BestEffortFileTextExtractor(
        new FakeOcrTextExtractor(),
        new FakeSubjectFileStorage(),
        $audio ?? new FakeAudioTranscriber()
    );
}

it('explains that a legacy .doc needs the PDF conversion', function (): void {
    $extractor = textExtractorFixture();
    $file = SubjectFile::create(
        '11111111-1111-1111-1111-111111111111',
        'apunte.doc',
        'media/subjects/11111111-1111-1111-1111-111111111111/apunte.doc',
        SubjectFile::MIME_DOC,
        2048
    );

    expect(function () use ($extractor, $file): void {
        $extractor->extract($file, '/fake/public/media/subjects/apunte.doc');
    })->toThrow(
        FileTextExtractionException::class,
        'The .doc file needs PDF conversion'
    );
});

it('reads the stored PDF of a Word file instead of the original', function (): void {
    $extractor = textExtractorFixture();
    $file = SubjectFile::fromPersistence(
        '22222222-2222-2222-2222-222222222222',
        'subject-1',
        'apunte.docx',
        'media/subjects/subject-1/apunte.docx',
        SubjectFile::MIME_DOCX,
        2048,
        null,
        null,
        null,
        null,
        'media/subjects/subject-1/apunte.pdf'
    );

    // The PDF path does not exist in the fake root, so the extractor must
    // report a PDF problem (not fall through to the .docx ZIP reader).
    expect(function () use ($extractor, $file): void {
        $extractor->extract($file, '/fake/public/media/subjects/subject-1/apunte.docx');
    })->toThrow(
        FileTextExtractionException::class,
        'The file was not found on disk.'
    );
});

it('transcribes an audio file with the audio transcriber', function (): void {
    $transcriber = new FakeAudioTranscriber('Hola, esta es la clase de repaso.');
    $extractor = textExtractorFixture($transcriber);
    $file = SubjectFile::create(
        '33333333-3333-3333-3333-333333333333',
        'clase.m4a',
        'media/subjects/33333333-3333-3333-3333-333333333333/clase.m4a',
        'audio/mp4',
        2048
    );

    $text = $extractor->extract(
        $file,
        '/fake/public/media/subjects/33333333-3333-3333-3333-333333333333/clase.m4a'
    );

    expect($text)->toBe('Hola, esta es la clase de repaso.');
    expect($transcriber->transcribedPaths())->toHaveCount(1);
});

it('reports an audio transcription failure with its reason', function (): void {
    $extractor = textExtractorFixture(new FakeAudioTranscriber('', true));
    $file = SubjectFile::create(
        '44444444-4444-4444-4444-444444444444',
        'clase.mp3',
        'media/subjects/44444444-4444-4444-4444-444444444444/clase.mp3',
        'audio/mpeg',
        2048
    );

    expect(function () use ($extractor, $file): void {
        $extractor->extract($file, '/fake/public/media/subjects/clase.mp3');
    })->toThrow(
        FileTextExtractionException::class,
        'Whisper failed.'
    );
});
