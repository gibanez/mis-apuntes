<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Ai\Doubles;

use Gaby\Apps\Api\Ai\Domain\MarkdownConverterInterface;

final class FakeMarkdownConverter implements MarkdownConverterInterface
{
    /** @var string */
    public $text = '';

    /** @var string */
    public $filename = '';

    /** @var string */
    private $output;

    public function __construct(string $output = '# Apunte')
    {
        $this->output = $output;
    }

    public function convert(string $text, string $filename): string
    {
        $this->text = $text;
        $this->filename = $filename;

        return $this->output;
    }
}
