<?php

declare(strict_types=1);

use Gaby\Apps\Api\Auth\Application\GetMe\GetMeHandler;
use Gaby\Apps\Api\Auth\Application\GetMe\GetMeQuery;
use Gaby\Apps\Api\Auth\Application\UpdateMe\UpdateMeCommand;
use Gaby\Apps\Api\Auth\Application\UpdateMe\UpdateMeHandler;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectYearGroupNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroup;
use Gaby\Apps\Api\User\Domain\Exception\UserNotFoundException;
use Gaby\Apps\Api\User\Domain\User;
use Gaby\Tests\Apps\Api\Auth\Doubles\InMemoryUserRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectYearGroupRepository;

/**
 * @return array{0: InMemoryUserRepository, 1: InMemorySubjectYearGroupRepository, 2: User, 3: SubjectYearGroup}
 */
function profileFixture(): array
{
    $users = new InMemoryUserRepository();
    $groups = new InMemorySubjectYearGroupRepository();
    $user = User::create('Admin', 'admin@example.com', 'admin1234');
    $users->save($user);
    $group = SubjectYearGroup::create('career-1', 'Anio 1', 'anio-1');
    $groups->save($group);

    return [$users, $groups, $user, $group];
}

test('perfil devuelve el usuario sin preferencia por defecto', function (): void {
    [$users, , $user] = profileFixture();

    $profile = (new GetMeHandler($users))->handle(new GetMeQuery($user->id()));

    expect($profile->id())->toBe($user->id())
        ->and($profile->defaultYearGroupId())->toBeNull()
        ->and($profile->toArray())->toHaveKey('defaultYearGroupId');
});

test('perfil guarda y limpia el grupo por defecto del usuario', function (): void {
    [$users, $groups, $user, $group] = profileFixture();
    $handler = new UpdateMeHandler($users, $groups);

    $updated = $handler->handle(new UpdateMeCommand($user->id(), $group->id()));
    expect($updated->defaultYearGroupId())->toBe($group->id())
        ->and($users->findById($user->id())->defaultYearGroupId())->toBe($group->id());

    $cleared = $handler->handle(new UpdateMeCommand($user->id(), null));
    expect($cleared->defaultYearGroupId())->toBeNull()
        ->and($users->findById($user->id())->defaultYearGroupId())->toBeNull();
});

test('perfil rechaza un grupo inexistente', function (): void {
    [$users, $groups, $user] = profileFixture();
    $handler = new UpdateMeHandler($users, $groups);

    expect(function () use ($handler, $user): void {
        $handler->handle(new UpdateMeCommand($user->id(), 'missing-group'));
    })->toThrow(SubjectYearGroupNotFoundException::class);
});

test('perfil falla si el usuario no existe', function (): void {
    [, $groups] = profileFixture();

    expect(function () use ($groups): void {
        (new UpdateMeHandler(new InMemoryUserRepository(), $groups))
            ->handle(new UpdateMeCommand('missing-user', null));
    })->toThrow(UserNotFoundException::class);

    expect(function (): void {
        (new GetMeHandler(new InMemoryUserRepository()))->handle(new GetMeQuery('missing-user'));
    })->toThrow(UserNotFoundException::class);
});
