<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\OcrTextExtractorInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;
use Gaby\Apps\Api\Career\Infrastructure\Persistence\MysqlCareerRepository;
use Gaby\Apps\Api\Career\Infrastructure\Persistence\MysqlSubjectFileRepository;
use Gaby\Apps\Api\Career\Infrastructure\Persistence\MysqlSubjectRepository;
use Gaby\Apps\Api\Career\Infrastructure\Persistence\MysqlSubjectSectionRepository;
use Gaby\Apps\Api\Career\Infrastructure\Ocr\TesseractOcrTextExtractor;
use Gaby\Apps\Api\Career\Infrastructure\Storage\LocalSubjectFileStorage;
use function DI\autowire;

return [
    CareerRepositoryInterface::class => autowire(MysqlCareerRepository::class),
    SubjectRepositoryInterface::class => autowire(MysqlSubjectRepository::class),
    SubjectFileRepositoryInterface::class => autowire(MysqlSubjectFileRepository::class),
    SubjectFileStorageInterface::class => autowire(LocalSubjectFileStorage::class),
    SubjectSectionRepositoryInterface::class => autowire(MysqlSubjectSectionRepository::class),
    OcrTextExtractorInterface::class => autowire(TesseractOcrTextExtractor::class),
];
