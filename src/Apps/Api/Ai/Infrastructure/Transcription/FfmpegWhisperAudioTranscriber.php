<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Infrastructure\Transcription;

use Gaby\Apps\Api\Ai\Domain\AudioTranscriberInterface;
use Gaby\Shared\Config\Env;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Local audio transcription: ffmpeg cleans the recording and converts it to
 * 16 kHz mono WAV, then whisper.cpp writes the text. Everything runs on the
 * server, so class recordings never leave the machine and there is no cost per
 * minute. Arguments are passed as arrays (no shell) so paths with spaces or
 * non-ASCII names are safe.
 */
final class FfmpegWhisperAudioTranscriber implements AudioTranscriberInterface
{
    /** @var array<int, string> */
    private const SUPPORTED_MIMES = [
        'audio/mpeg',
        'audio/mp3',
        'audio/mp4',
        'audio/m4a',
        'audio/x-m4a',
        'audio/wav',
        'audio/x-wav',
        'audio/ogg',
        'audio/webm',
    ];

    /** @var string */
    private $ffmpegPath;

    /** @var string */
    private $filters;

    /** @var string */
    private $whisperPath;

    /** @var string */
    private $modelPath;

    /** @var string */
    private $language;

    /** @var int */
    private $threads;

    /** @var float */
    private $timeout;

    /** @var string */
    private $rootPath;

    /** @var string */
    private $tmpDir;

    public function __construct()
    {
        $this->ffmpegPath = (string) Env::get('FFMPEG_PATH', 'ffmpeg');
        $this->filters = trim((string) Env::get(
            'FFMPEG_FILTERS',
            'highpass=f=100,afftdn=nf=-25,loudnorm'
        ));
        $this->whisperPath = (string) Env::get('WHISPER_CLI_PATH', 'whisper-cli');
        $this->modelPath = (string) Env::get('WHISPER_MODEL_PATH', 'storage/models/ggml-base.bin');
        $this->language = (string) Env::get('WHISPER_LANG', 'es');
        $this->threads = max(1, (int) Env::get('WHISPER_THREADS', '2'));
        $this->timeout = (float) Env::get('WHISPER_TIMEOUT', '1800');
        $this->rootPath = Env::rootPath();
        $this->tmpDir = $this->rootPath . '/storage/tmp';
    }

    public function supports(string $mimeType): bool
    {
        return in_array(strtolower(trim($mimeType)), self::SUPPORTED_MIMES, true);
    }

    public function transcribe(string $absolutePath): string
    {
        if (!is_file($absolutePath)) {
            throw new RuntimeException('The audio file was not found.');
        }

        $model = $this->resolvePath($this->modelPath);

        if (!is_file($model)) {
            throw new RuntimeException(
                'The Whisper model was not found at ' . $model
                . '. Set WHISPER_MODEL_PATH or download a ggml model.'
            );
        }

        if (!is_dir($this->tmpDir) && !mkdir($this->tmpDir, 0775, true) && !is_dir($this->tmpDir)) {
            throw new RuntimeException('Could not create the transcription temporary directory.');
        }

        $base = $this->tmpDir . '/audio_' . bin2hex(random_bytes(8));
        $wav = $base . '.wav';
        $transcript = $base . '.txt';

        try {
            $this->cleanAudio($absolutePath, $wav);

            return $this->runWhisper($wav, $base, $model, $transcript);
        } finally {
            // Whisper always writes `<prefix>.txt`; clean both temporaries even
            // when a step failed halfway.
            foreach ([$wav, $transcript] as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }
    }

    /**
     * ffmpeg removes silence/noise and normalizes the volume so the model has
     * a consistent input: 16 kHz mono PCM, the format whisper.cpp expects.
     */
    private function cleanAudio(string $input, string $output): void
    {
        $arguments = [
            $this->ffmpegPath,
            '-y',
            '-hide_banner',
            '-loglevel',
            'error',
            '-i',
            $input,
        ];

        if ($this->filters !== '') {
            $arguments[] = '-af';
            $arguments[] = $this->filters;
        }

        array_push(
            $arguments,
            '-ac',
            '1',
            '-ar',
            '16000',
            '-c:a',
            'pcm_s16le',
            $output
        );

        $process = new Process($arguments, null, null, null, $this->timeout);
        $process->run();

        if (!$process->isSuccessful() || !is_file($output)) {
            throw new RuntimeException(
                'ffmpeg could not prepare the audio' . $this->processDetail($process, $output)
            );
        }
    }

    private function runWhisper(string $wav, string $prefix, string $model, string $transcript): string
    {
        $arguments = [
            $this->whisperPath,
            '-m',
            $model,
            '-f',
            $wav,
            '-l',
            $this->language,
            '-otxt',
            '-of',
            $prefix,
            // No progress logs: the task stores only the resulting text.
            '-np',
            '-t',
            (string) $this->threads,
        ];

        $process = new Process($arguments, null, null, null, $this->timeout);
        $process->run();

        if (!is_file($transcript)) {
            throw new RuntimeException(
                'whisper could not transcribe the audio' . $this->processDetail($process, $transcript)
            );
        }

        $text = trim((string) file_get_contents($transcript));

        if ($text === '') {
            throw new RuntimeException('The transcription is empty (the audio may have no speech).');
        }

        return $text;
    }

    private function processDetail(Process $process, string $missingPath): string
    {
        $error = trim($process->getErrorOutput());

        if ($error !== '') {
            return ': ' . $this->short($error);
        }

        if (!$process->isSuccessful()) {
            return ' (exit code ' . (int) $process->getExitCode() . ').';
        }

        return ': output file ' . $missingPath . ' was not created.';
    }

    private function resolvePath(string $path): string
    {
        if ($path === '') {
            return $path;
        }

        if ($path[0] === '/' || preg_match('#^[A-Za-z]:[\\\\/]#', $path) === 1) {
            return $path;
        }

        return $this->rootPath . '/' . ltrim($path, '/');
    }

    private function short(string $message): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($message, 0, 400);
        }

        return substr($message, 0, 400);
    }
}
