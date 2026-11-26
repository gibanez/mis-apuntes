<?php

declare(strict_types=1);

use Gaby\Apps\Api\Auth\Infrastructure\Http\Middleware\JwtAuthMiddleware;
use Gaby\Apps\Api\Career\Infrastructure\Http\CareerController;
use Gaby\Apps\Api\Career\Infrastructure\Http\SubjectController;
use Gaby\Apps\Api\Career\Infrastructure\Http\SubjectFileController;
use Gaby\Apps\Api\Career\Infrastructure\Http\SubjectSectionController;
use Slim\Routing\RouteCollectorProxy;

$group->group('', function (RouteCollectorProxy $protected): void {
    $protected->get('/careers', [CareerController::class, 'list']);
    $protected->get('/careers/{id}', [CareerController::class, 'show']);
    $protected->post('/careers', [CareerController::class, 'create']);
    $protected->put('/careers/{id}', [CareerController::class, 'update']);
    $protected->delete('/careers/{id}', [CareerController::class, 'delete']);

    $protected->get('/careers/{careerId}/subjects', [SubjectController::class, 'list']);
    $protected->get('/careers/{careerId}/subjects/{subjectId}', [SubjectController::class, 'show']);
    $protected->post('/careers/{careerId}/subjects', [SubjectController::class, 'create']);
    $protected->put('/careers/{careerId}/subjects/{subjectId}', [SubjectController::class, 'update']);
    $protected->delete('/careers/{careerId}/subjects/{subjectId}', [SubjectController::class, 'delete']);

    $protected->get('/subjects/files', [SubjectFileController::class, 'listAll']);
    $protected->get('/subjects/{subjectId}/files', [SubjectFileController::class, 'list']);
    $protected->post('/subjects/{subjectId}/files', [SubjectFileController::class, 'upload']);
    $protected->delete('/subjects/{subjectId}/files/{fileId}', [SubjectFileController::class, 'delete']);
    $protected->post('/subjects/{subjectId}/files/{fileId}/ocr', [SubjectFileController::class, 'extractOcr']);
    $protected->post('/subjects/{subjectId}/files/{fileId}/markdown', [SubjectFileController::class, 'generateMarkdown']);

    $protected->get('/subjects/{subjectId}/sections', [SubjectSectionController::class, 'list']);
    $protected->post('/subjects/{subjectId}/sections', [SubjectSectionController::class, 'create']);
    $protected->put('/subjects/{subjectId}/sections/{sectionId}', [SubjectSectionController::class, 'update']);
    $protected->delete('/subjects/{subjectId}/sections/{sectionId}', [SubjectSectionController::class, 'delete']);
})->add(JwtAuthMiddleware::class);
