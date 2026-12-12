<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Ai\Doubles;

use Gaby\Apps\Api\Ai\Domain\AudioTranscriberInterface;
use RuntimeException;

final class FakeAudioTranscriber implements AudioTranscriberInterface
{
    /** @var string */
    private $text;

    /** @var bool */
    private $fail;

    /** @var string[] */
    private $paths = [];

    public function __construct(string $text = 'Transcripción de prueba', bool $fail = false)
    {
        $this->text = $text;
        $this->fail = $fail;
    }

    public function supports(string $mimeType): bool
    {
        return strpos(strtolower(trim($mimeType)), 'audio/') === 0;
    }

    public function transcribe(string $absolutePath): string
    {
        $this->paths[] = $absolutePath;

        if ($this->fail) {
            throw new RuntimeException('Whisper failed.');
        }

        return $this->text;
    }

    /**
     * @return string[]
     */
    public function transcribedPaths(): array
    {
        return $this->paths;
    }
}
