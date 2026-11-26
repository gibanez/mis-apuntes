<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Ai\Doubles;

use Gaby\Apps\Api\Ai\Domain\AiResponderInterface;

final class FakeAiResponder implements AiResponderInterface
{
    /** @var string */
    public $systemPrompt = '';

    /** @var string */
    public $userPrompt = '';

    /** @var string */
    private $reply;

    public function __construct(string $reply = 'Respuesta de prueba')
    {
        $this->reply = $reply;
    }

    public function respond(string $systemPrompt, string $userPrompt): string
    {
        $this->systemPrompt = $systemPrompt;
        $this->userPrompt = $userPrompt;

        return $this->reply;
    }
}
