<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;

return static function (App $app): void {
    require __DIR__ . '/Site/Infrastructure/routes.php';
    require __DIR__ . '/Api/routes.php';

    // SPA fallback for Vue Router history mode. The SPA owns `/`, but unknown
    // /api/* requests must keep returning JSON 404 instead of HTML.
    // Must not be `static`: Slim 4.15 rebinds route closures to the container.
    $serveSpa = function (Request $request, Response $response): Response {
        if (strpos($request->getUri()->getPath(), '/api') === 0) {
            $response->getBody()->write((string) json_encode([
                'error' => 'Not found.',
                'detail' => 'Not found.',
            ]));

            return $response
                ->withHeader('Content-Type', 'application/json; charset=utf-8')
                ->withStatus(404);
        }

        $file = dirname(__DIR__, 2) . '/public/index.html';

        if (!is_file($file)) {
            return $response->withStatus(404);
        }

        $response->getBody()->write((string) file_get_contents($file));

        // Same as nginx: never cache the SPA shell, it points to hashed chunks.
        return $response
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    };

    $app->get('/', $serveSpa);
    $app->get('/{path:.*}', $serveSpa);
};
