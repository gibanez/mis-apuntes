<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\DocumentToPdfConverterInterface;
use Gaby\Apps\Api\Career\Domain\OcrTextExtractorInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
use Gaby\Apps\Api\Career\Domain\SubjectGradeRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectReminderRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\StudyCardRepositoryInterface;
use Gaby\Apps\Api\Career\Infrastructure\Persistence\MysqlCareerRepository;
use Gaby\Apps\Api\Career\Infrastructure\Persistence\MysqlSubjectFileRepository;
use Gaby\Apps\Api\Career\Infrastructure\Persistence\MysqlSubjectGradeRepository;
use Gaby\Apps\Api\Career\Infrastructure\Persistence\MysqlSubjectReminderRepository;
use Gaby\Apps\Api\Career\Infrastructure\Persistence\MysqlSubjectRepository;
use Gaby\Apps\Api\Career\Infrastructure\Persistence\MysqlSubjectSectionRepository;
use Gaby\Apps\Api\Career\Infrastructure\Persistence\MysqlSubjectYearGroupRepository;
use Gaby\Apps\Api\Career\Infrastructure\Persistence\MysqlStudyCardRepository;
use Gaby\Apps\Api\Career\Infrastructure\Conversion\GotenbergDocumentToPdfConverter;
use Gaby\Apps\Api\Career\Infrastructure\Ocr\TesseractOcrTextExtractor;
use Gaby\Apps\Api\Career\Infrastructure\Storage\LocalSubjectFileStorage;
use function DI\autowire;

return [
    CareerRepositoryInterface::class => autowire(MysqlCareerRepository::class),
    SubjectRepositoryInterface::class => autowire(MysqlSubjectRepository::class),
    SubjectFileRepositoryInterface::class => autowire(MysqlSubjectFileRepository::class),
    SubjectFileStorageInterface::class => autowire(LocalSubjectFileStorage::class),
    SubjectGradeRepositoryInterface::class => autowire(MysqlSubjectGradeRepository::class),
    SubjectSectionRepositoryInterface::class => autowire(MysqlSubjectSectionRepository::class),
    SubjectReminderRepositoryInterface::class => autowire(MysqlSubjectReminderRepository::class),
    SubjectYearGroupRepositoryInterface::class => autowire(MysqlSubjectYearGroupRepository::class),
    StudyCardRepositoryInterface::class => autowire(MysqlStudyCardRepository::class),
    OcrTextExtractorInterface::class => autowire(TesseractOcrTextExtractor::class),
    DocumentToPdfConverterInterface::class => autowire(GotenbergDocumentToPdfConverter::class),
];
