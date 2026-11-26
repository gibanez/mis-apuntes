<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Domain;

interface AiResponderInterface
{
    public function respond(string $systemPrompt, string $userPrompt): string;
}
