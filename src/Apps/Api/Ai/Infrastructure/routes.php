<?php

declare(strict_types=1);

use Gaby\Apps\Api\Ai\Infrastructure\Http\AiController;
use Gaby\Apps\Api\Ai\Infrastructure\Http\AiTaskController;
use Gaby\Apps\Api\Auth\Infrastructure\Http\Middleware\JwtAuthMiddleware;
use Slim\Routing\RouteCollectorProxy;

$group->group('', function (RouteCollectorProxy $protected): void {
    $protected->post('/ai/chat', [AiController::class, 'chat']);

    $protected->get('/ai/tasks', [AiTaskController::class, 'list']);
    $protected->post('/ai/tasks/process', [AiTaskController::class, 'process']);
    $protected->post('/ai/tasks/retry', [AiTaskController::class, 'retry']);
})->add(JwtAuthMiddleware::class);
