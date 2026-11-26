<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Auth\Infrastructure\Http;

use Gaby\Apps\Api\Auth\Application\Login\LoginCommand;
use Gaby\Apps\Api\Auth\Application\Login\LoginHandler;
use Gaby\Apps\Api\Auth\Application\Register\RegisterCommand;
use Gaby\Apps\Api\Auth\Application\Register\RegisterHandler;
use Gaby\Apps\Api\Auth\Domain\Exception\InvalidCredentialsException;
use Gaby\Apps\Api\User\Domain\Exception\EmailAlreadyInUseException;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AuthController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var LoginHandler */
    private $login;

    /** @var RegisterHandler */
    private $register;

    public function __construct(LoginHandler $login, RegisterHandler $register)
    {
        $this->login = $login;
        $this->register = $register;
    }

    public function login(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        try {
            $email = $this->requireEmail($data);
            $password = $this->requireString($data, 'password');
            $result = $this->login->handle(new LoginCommand($email, $password));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (InvalidCredentialsException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 401);
        }

        return $this->json($response, [
            'token' => $result->token,
            'user' => $result->user,
        ]);
    }

    public function register(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        try {
            $command = new RegisterCommand(
                $this->requireString($data, 'name'),
                $this->requireEmail($data),
                $this->requirePassword($data)
            );
            $result = $this->register->handle($command);
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (EmailAlreadyInUseException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 409);
        }

        return $this->json($response, [
            'token' => $result->token,
            'user' => $result->user,
        ], 201);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function requireEmail(array $data): string
    {
        $email = strtolower($this->requireString($data, 'email'));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Email is invalid.');
        }

        return $email;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function requirePassword(array $data): string
    {
        if (!array_key_exists('password', $data) || !is_string($data['password'])) {
            throw new InvalidArgumentException('Password is required.');
        }

        if (strlen($data['password']) < 8) {
            throw new InvalidArgumentException('Password must be at least 8 characters.');
        }

        return $data['password'];
    }
}
