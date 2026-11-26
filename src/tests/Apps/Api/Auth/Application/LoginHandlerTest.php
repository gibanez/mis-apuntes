<?php

declare(strict_types=1);

use Gaby\Apps\Api\Auth\Application\Login\LoginCommand;
use Gaby\Apps\Api\Auth\Application\Login\LoginHandler;
use Gaby\Apps\Api\Auth\Domain\Exception\InvalidCredentialsException;
use Gaby\Apps\Api\User\Domain\User;
use Gaby\Tests\Apps\Api\Auth\Doubles\FakeTokenGenerator;
use Gaby\Tests\Apps\Api\Auth\Doubles\InMemoryUserRepository;

test('devuelve un token con credenciales validas', function (): void {
    $users = new InMemoryUserRepository();
    $user = User::create('Admin', 'admin@example.com', 'secret');
    $users->save($user);

    $handler = new LoginHandler($users, new FakeTokenGenerator());
    $result = $handler->handle(new LoginCommand('admin@example.com', 'secret'));

    expect($result->token)->toBe('token-' . $user->id());
    expect($result->user['email'])->toBe('admin@example.com');
    expect($result->user['provider'])->toBe(User::PROVIDER_LOCAL);
});

test('rechaza credenciales invalidas', function (): void {
    $users = new InMemoryUserRepository();
    $users->save(User::create('Admin', 'admin@example.com', 'secret'));

    $handler = new LoginHandler($users, new FakeTokenGenerator());

    expect(function () use ($handler): void {
        $handler->handle(new LoginCommand('admin@example.com', 'wrong'));
    })->toThrow(InvalidCredentialsException::class);
});

test('rechaza un usuario inactivo', function (): void {
    $users = new InMemoryUserRepository();
    $user = User::create('Admin', 'admin@example.com', 'secret');
    $user->deactivate();
    $users->save($user);

    $handler = new LoginHandler($users, new FakeTokenGenerator());

    expect(function () use ($handler): void {
        $handler->handle(new LoginCommand('admin@example.com', 'secret'));
    })->toThrow(InvalidCredentialsException::class);
});

test('rechaza un usuario sin password local (preparado para Google)', function (): void {
    $users = new InMemoryUserRepository();
    $users->save(User::fromPersistence(
        'google-user-id',
        'Google User',
        'google@example.com',
        null,
        User::STATUS_ACTIVE,
        User::PROVIDER_GOOGLE,
        'google-123'
    ));

    $handler = new LoginHandler($users, new FakeTokenGenerator());

    expect(function () use ($handler): void {
        $handler->handle(new LoginCommand('google@example.com', 'secret'));
    })->toThrow(InvalidCredentialsException::class);
});
