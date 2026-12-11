<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ConvertSubjectFileToPdf;

final class ConvertSubjectFileToPdfCommand
{
    /** @var string */
    public $fileId;

    public function __construct(string $fileId)
    {
        $this->fileId = $fileId;
    }
}
