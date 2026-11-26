<?php

declare(strict_types=1);

use Gaby\Apps\Api\Auth\Application\Register\RegisterCommand;
use Gaby\Apps\Api\Auth\Application\Register\RegisterHandler;
use Gaby\Apps\Api\User\Domain\Exception\EmailAlreadyInUseException;
use Gaby\Apps\Api\User\Domain\User;
use Gaby\Tests\Apps\Api\Auth\Doubles\FakeTokenGenerator;
use Gaby\Tests\Apps\Api\Auth\Doubles\InMemoryUserRepository;

test('registra un usuario local y devuelve un token', function (): void {
    $users = new InMemoryUserRepository();
    $handler = new RegisterHandler($users, new FakeTokenGenerator());

    $result = $handler->handle(new RegisterCommand(
        'Nuevo Usuario',
        'nuevo@example.com',
        'secret123'
    ));

    $saved = $users->findByEmail('nuevo@example.com');

    expect($saved)->not->toBeNull();
    expect($saved->provider())->toBe(User::PROVIDER_LOCAL);
    expect($saved->passwordHash())->not->toBe('secret123');
    expect(password_verify('secret123', (string) $saved->passwordHash()))->toBeTrue();
    expect($result->token)->toBe('token-' . $saved->id());
    expect($result->user['email'])->toBe('nuevo@example.com');
});

test('rechaza un email ya registrado', function (): void {
    $users = new InMemoryUserRepository();
    $users->save(User::create('Admin', 'admin@example.com', 'secret123'));

    $handler = new RegisterHandler($users, new FakeTokenGenerator());

    expect(function () use ($handler): void {
        $handler->handle(new RegisterCommand('Otro', 'admin@example.com', 'secret123'));
    })->toThrow(EmailAlreadyInUseException::class);
});
