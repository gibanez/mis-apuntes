<?php

declare(strict_types=1);

use Gaby\Apps\Api\Ai\Domain\Exception\FileTextExtractionException;
use Gaby\Apps\Api\Ai\Infrastructure\Extraction\BestEffortFileTextExtractor;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeOcrTextExtractor;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeSubjectFileStorage;

function textExtractorFixture(): BestEffortFileTextExtractor
{
    return new BestEffortFileTextExtractor(
        new FakeOcrTextExtractor(),
        new FakeSubjectFileStorage()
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
