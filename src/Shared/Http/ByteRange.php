<?php

declare(strict_types=1);

namespace Gaby\Shared\Http;

use InvalidArgumentException;

/**
 * A single byte range taken from an HTTP `Range` header.
 *
 * Audio and video tags send ranges to seek (and iOS Safari refuses to play
 * media served without range support), so the download endpoint uses this
 * value object to answer `206 Partial Content`.
 */
final class ByteRange
{
    /** @var int */
    private $start;

    /** @var int */
    private $end;

    private function __construct(int $start, int $end)
    {
        if ($start < 0 || $end < $start) {
            throw new InvalidArgumentException('Invalid byte range.');
        }

        $this->start = $start;
        $this->end = $end;
    }

    /**
     * Parses the header for a file of `$size` bytes.
     *
     * Returns `null` when the header is absent or does not ask for a range
     * (the caller sends the whole file) and `false` when the range cannot be
     * satisfied (the caller answers `416 Range Not Satisfiable`).
     *
     * @return self|false|null
     */
    public static function parse(string $header, int $size)
    {
        $header = trim($header);

        if ($header === '' || stripos($header, 'bytes=') !== 0) {
            return null;
        }

        if ($size <= 0) {
            return false;
        }

        // Multi-range requests are rare; only the first range is honoured.
        $spec = trim(explode(',', substr($header, 6))[0]);

        if (preg_match('/^(\d*)-(\d*)$/', $spec, $parts) !== 1) {
            return false;
        }

        $startRaw = $parts[1];
        $endRaw = $parts[2];

        if ($startRaw === '' && $endRaw === '') {
            return false;
        }

        // `bytes=-500` asks for the last 500 bytes.
        if ($startRaw === '') {
            $suffix = (int) $endRaw;

            if ($suffix <= 0) {
                return false;
            }

            return new self(max($size - $suffix, 0), $size - 1);
        }

        $start = (int) $startRaw;

        if ($start >= $size) {
            return false;
        }

        $end = $endRaw === '' ? $size - 1 : min((int) $endRaw, $size - 1);

        if ($end < $start) {
            return false;
        }

        return new self($start, $end);
    }

    public function start(): int
    {
        return $this->start;
    }

    public function end(): int
    {
        return $this->end;
    }

    public function length(): int
    {
        return $this->end - $this->start + 1;
    }

    public function contentRange(int $size): string
    {
        return sprintf('bytes %d-%d/%d', $this->start, $this->end, $size);
    }
}
