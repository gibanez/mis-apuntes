<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Domain;

/**
 * Turns an audio recording into plain text. Implementations wrap an external
 * engine (ffmpeg + whisper.cpp); Application only knows the capability, so the
 * binaries and the model can change without touching the use cases.
 */
interface AudioTranscriberInterface
{
    public function supports(string $mimeType): bool;

    /**
     * @param string $absolutePath Absolute path of the audio file on disk.
     */
    public function transcribe(string $absolutePath): string;
}
