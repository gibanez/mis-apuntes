<?php

declare(strict_types=1);

use Gaby\Apps\Site\Infrastructure\Http\SiteController;
use Slim\App;

// The SPA owns `/`; the public site lives under `/site`.
$app->get('/site', [SiteController::class, 'home']);
$app->get('/site/about', [SiteController::class, 'about']);
$app->get('/site/contact', [SiteController::class, 'contact']);
