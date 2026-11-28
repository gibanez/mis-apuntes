<?php

declare(strict_types=1);

use Gaby\Apps\Api\Auth\Infrastructure\Http\AuthController;
use Gaby\Apps\Api\Auth\Infrastructure\Http\Middleware\JwtAuthMiddleware;
use Gaby\Apps\Api\Auth\Infrastructure\Http\ProfileController;
use Slim\Routing\RouteCollectorProxy;

$group->post('/auth/login', [AuthController::class, 'login']);
$group->post('/auth/register', [AuthController::class, 'register']);

$group->group('', function (RouteCollectorProxy $protected): void {
    $protected->get('/me', [ProfileController::class, 'show']);
    $protected->put('/me', [ProfileController::class, 'update']);
})->add(JwtAuthMiddleware::class);
