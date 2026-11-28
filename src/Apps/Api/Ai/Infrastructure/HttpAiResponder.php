<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Infrastructure;

use Gaby\Apps\Api\Ai\Domain\AiResponderInterface;
use Gaby\Apps\Api\Ai\Domain\Exception\AiServiceException;
use Gaby\Shared\Config\Env;

/**
 * HTTP client for a local Ollama server or an OpenAI-compatible Open WebUI
 * endpoint. Both return the complete answer (no streaming).
 */
final class HttpAiResponder implements AiResponderInterface
{
    /** @var string */
    private $provider;

    /** @var string */
    private $baseUrl;

    /** @var string */
    private $model;

    /** @var string|null */
    private $apiKey;

    /** @var int */
    private $timeout;

    /** @var int */
    private $numCtx;

    public function __construct()
    {
        $this->provider = strtolower(trim((string) Env::get('AI_PROVIDER', 'ollama')));
        $this->baseUrl = rtrim(trim((string) Env::get(
            $this->provider === 'openwebui' ? 'OPENWEBUI_BASE_URL' : 'OLLAMA_BASE_URL',
            ''
        )), '/');
        $this->model = trim((string) Env::get('AI_MODEL', 'lfm2.5:8b-a1b-q8_0'));
        $apiKey = trim((string) Env::get('AI_API_KEY', ''));
        $this->apiKey = $apiKey === '' ? null : $apiKey;
        $this->timeout = max(1, (int) Env::get('AI_TIMEOUT', '120'));
        $this->numCtx = max(2048, (int) Env::get('AI_NUM_CTX', '32768'));
    }

    public function respond(string $systemPrompt, string $userPrompt): string
    {
        if ($this->baseUrl === '' || $this->model === '') {
            throw AiServiceException::withMessage('AI service is not configured. Check the AI base URL and AI_MODEL.');
        }

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ];

        return $this->provider === 'openwebui'
            ? $this->chatCompletions($messages)
            : $this->ollamaChat($messages);
    }

    /**
     * @param array<int, array<string, string>> $messages
     */
    private function ollamaChat(array $messages): string
    {
        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'stream' => false,
            // Ollama defaults to ~2048 tokens and drops the beginning of the
            // prompt, which is where the notes index lives.
            'options' => ['temperature' => 0.4, 'num_ctx' => $this->numCtx],
        ];

        $data = json_decode($this->postJson($this->baseUrl . '/api/chat', $payload), true);

        if (!is_array($data) || !isset($data['message']) || !is_array($data['message'])) {
            throw AiServiceException::invalidResponse();
        }

        $content = $data['message']['content'] ?? null;

        return $this->content($content);
    }

    /**
     * @param array<int, array<string, string>> $messages
     */
    private function chatCompletions(array $messages): string
    {
        if ($this->apiKey === null) {
            throw AiServiceException::withMessage('Open WebUI needs an API key. Set AI_API_KEY.');
        }

        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'stream' => false,
        ];

        $data = json_decode($this->postJson($this->baseUrl . '/api/v1/chat/completions', $payload), true);

        if (!is_array($data) || !isset($data['choices'][0]) || !is_array($data['choices'][0])) {
            throw AiServiceException::invalidResponse();
        }

        $content = $data['choices'][0]['message']['content'] ?? null;

        return $this->content($content);
    }

    /**
     * @param mixed $content
     */
    private function content($content): string
    {
        if (!is_string($content)) {
            throw AiServiceException::invalidResponse();
        }

        // Modelos con capacidad "thinking" devuelven el razonamiento dentro de
        // <think>...</think> antes de la respuesta visible.
        $withoutThinking = preg_replace('/<think>.*?<\/think>/s', '', $content);
        $text = trim($withoutThinking === null ? $content : $withoutThinking);

        if ($text === '') {
            throw AiServiceException::invalidResponse();
        }

        return $text;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function postJson(string $url, array $payload): string
    {
        $headers = ['Content-Type: application/json', 'Accept: application/json'];

        if ($this->apiKey !== null && $this->provider === 'openwebui') {
            $headers[] = 'Authorization: Bearer ' . $this->apiKey;
        }

        // PHP's default max_execution_time (30s) also counts cURL waits and can
        // be shorter than AI_TIMEOUT. Raise it only when it would cut the call.
        $currentLimit = (int) ini_get('max_execution_time');
        $neededLimit = $this->timeout + 30;

        if ($currentLimit > 0 && $currentLimit < $neededLimit && function_exists('set_time_limit')) {
            set_time_limit($neededLimit);
        }

        $handle = curl_init($url);

        if ($handle === false) {
            throw AiServiceException::withMessage('AI request could not be initialized.');
        }

        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => min(10, $this->timeout),
        ]);

        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        if ($body === false) {
            throw AiServiceException::withMessage('AI service could not be reached.');
        }

        if ($status < 200 || $status >= 300) {
            throw AiServiceException::withMessage('AI service returned HTTP ' . $status . '.');
        }

        return (string) $body;
    }
}
