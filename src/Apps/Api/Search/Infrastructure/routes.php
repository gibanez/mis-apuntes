<?php

declare(strict_types=1);

use Gaby\Apps\Api\Auth\Infrastructure\Http\Middleware\JwtAuthMiddleware;
use Gaby\Apps\Api\Search\Infrastructure\Http\SearchController;
use Slim\Routing\RouteCollectorProxy;

$group->group('', function (RouteCollectorProxy $readGroup): void {
    $readGroup->get('/search', [SearchController::class, 'search']);
})->add(JwtAuthMiddleware::class);
