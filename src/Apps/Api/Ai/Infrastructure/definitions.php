<?php

declare(strict_types=1);

use Gaby\Apps\Api\Ai\Domain\AiResponderInterface;
use Gaby\Apps\Api\Ai\Domain\AiTaskRepositoryInterface;
use Gaby\Apps\Api\Ai\Domain\AudioTranscriberInterface;
use Gaby\Apps\Api\Ai\Domain\FileTextExtractorInterface;
use Gaby\Apps\Api\Ai\Domain\MarkdownConverterInterface;
use Gaby\Apps\Api\Ai\Infrastructure\AiMarkdownEnqueuer;
use Gaby\Apps\Api\Ai\Infrastructure\Conversion\PlainTextMarkdownConverter;
use Gaby\Apps\Api\Ai\Infrastructure\Extraction\BestEffortFileTextExtractor;
use Gaby\Apps\Api\Ai\Infrastructure\HttpAiResponder;
use Gaby\Apps\Api\Ai\Infrastructure\Persistence\MysqlAiTaskRepository;
use Gaby\Apps\Api\Ai\Infrastructure\Transcription\FfmpegWhisperAudioTranscriber;
use Gaby\Apps\Api\Career\Domain\SubjectFileMarkdownEnqueuerInterface;
use function DI\autowire;

return [
    AiResponderInterface::class => autowire(HttpAiResponder::class),
    AiTaskRepositoryInterface::class => autowire(MysqlAiTaskRepository::class),
    AudioTranscriberInterface::class => autowire(FfmpegWhisperAudioTranscriber::class),
    FileTextExtractorInterface::class => autowire(BestEffortFileTextExtractor::class),
    MarkdownConverterInterface::class => autowire(PlainTextMarkdownConverter::class),
    SubjectFileMarkdownEnqueuerInterface::class => autowire(AiMarkdownEnqueuer::class),
];
