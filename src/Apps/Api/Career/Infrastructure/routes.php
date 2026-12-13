<?php

declare(strict_types=1);

use Gaby\Apps\Api\Auth\Infrastructure\Http\Middleware\JwtAuthMiddleware;
use Gaby\Apps\Api\Career\Infrastructure\Http\CareerController;
use Gaby\Apps\Api\Career\Infrastructure\Http\SubjectController;
use Gaby\Apps\Api\Career\Infrastructure\Http\SubjectFileController;
use Gaby\Apps\Api\Career\Infrastructure\Http\SubjectGradeController;
use Gaby\Apps\Api\Career\Infrastructure\Http\SubjectImageController;
use Gaby\Apps\Api\Career\Infrastructure\Http\SubjectReminderController;
use Gaby\Apps\Api\Career\Infrastructure\Http\SubjectSectionController;
use Gaby\Apps\Api\Career\Infrastructure\Http\SubjectYearGroupController;
use Gaby\Apps\Api\Career\Infrastructure\Http\StudyCardController;
use Slim\Routing\RouteCollectorProxy;

$group->group('', function (RouteCollectorProxy $protected): void {
    $protected->get('/careers', [CareerController::class, 'list']);
    $protected->get('/careers/{id}', [CareerController::class, 'show']);
    $protected->post('/careers', [CareerController::class, 'create']);
    $protected->put('/careers/{id}', [CareerController::class, 'update']);
    $protected->delete('/careers/{id}', [CareerController::class, 'delete']);

    $protected->get('/careers/{careerId}/year-groups', [SubjectYearGroupController::class, 'list']);
    $protected->post('/careers/{careerId}/year-groups', [SubjectYearGroupController::class, 'create']);
    $protected->put('/careers/{careerId}/year-groups/{groupId}', [SubjectYearGroupController::class, 'update']);
    $protected->delete('/careers/{careerId}/year-groups/{groupId}', [SubjectYearGroupController::class, 'delete']);

    $protected->get('/careers/{careerId}/subjects', [SubjectController::class, 'list']);
    $protected->get('/careers/{careerId}/subjects/{subjectId}', [SubjectController::class, 'show']);
    $protected->post('/careers/{careerId}/subjects', [SubjectController::class, 'create']);
    $protected->put('/careers/{careerId}/subjects/{subjectId}', [SubjectController::class, 'update']);
    $protected->delete('/careers/{careerId}/subjects/{subjectId}', [SubjectController::class, 'delete']);

    $protected->get('/subjects/files', [SubjectFileController::class, 'listAll']);
    $protected->get('/subjects/{subjectId}/files/{fileId}/download', [SubjectFileController::class, 'download'])
        ->setArgument('allowQueryToken', '1');
    $protected->get('/subjects/{subjectId}/files/{fileId}/pdf', [SubjectFileController::class, 'downloadPdf'])
        ->setArgument('allowQueryToken', '1');
    $protected->get('/subjects/{subjectId}/files', [SubjectFileController::class, 'list']);
    $protected->post('/subjects/{subjectId}/files', [SubjectFileController::class, 'upload']);
    $protected->delete('/subjects/{subjectId}/files/{fileId}', [SubjectFileController::class, 'delete']);
    $protected->post('/subjects/{subjectId}/files/{fileId}/ocr', [SubjectFileController::class, 'extractOcr']);
    $protected->post('/subjects/{subjectId}/files/{fileId}/markdown', [SubjectFileController::class, 'generateMarkdown']);
    $protected->put('/subjects/{subjectId}/files/{fileId}/markdown', [SubjectFileController::class, 'updateMarkdown']);

    $protected->get('/subjects/{subjectId}/image', [SubjectImageController::class, 'show'])
        ->setArgument('allowQueryToken', '1');
    $protected->post('/subjects/{subjectId}/image', [SubjectImageController::class, 'upload']);
    $protected->delete('/subjects/{subjectId}/image', [SubjectImageController::class, 'delete']);

    $protected->get('/subjects/{subjectId}/sections', [SubjectSectionController::class, 'list']);
    $protected->post('/subjects/{subjectId}/sections', [SubjectSectionController::class, 'create']);
    $protected->put('/subjects/{subjectId}/sections/{sectionId}', [SubjectSectionController::class, 'update']);
    $protected->delete('/subjects/{subjectId}/sections/{sectionId}', [SubjectSectionController::class, 'delete']);

    $protected->get('/subjects/{subjectId}/reminders', [SubjectReminderController::class, 'list']);
    $protected->post('/subjects/{subjectId}/reminders', [SubjectReminderController::class, 'create']);
    $protected->put('/subjects/{subjectId}/reminders/{reminderId}', [SubjectReminderController::class, 'update']);
    $protected->delete('/subjects/{subjectId}/reminders/{reminderId}', [SubjectReminderController::class, 'delete']);

    $protected->get('/subjects/{subjectId}/grades', [SubjectGradeController::class, 'list']);
    $protected->post('/subjects/{subjectId}/grades', [SubjectGradeController::class, 'create']);
    $protected->put('/subjects/{subjectId}/grades/{gradeId}', [SubjectGradeController::class, 'update']);
    $protected->delete('/subjects/{subjectId}/grades/{gradeId}', [SubjectGradeController::class, 'delete']);

    $protected->get('/subjects/{subjectId}/study-cards', [StudyCardController::class, 'list']);
    $protected->post('/subjects/{subjectId}/study-cards/generate', [StudyCardController::class, 'generate']);
    $protected->post('/subjects/{subjectId}/study-cards/{cardId}/review', [StudyCardController::class, 'review']);
})->add(JwtAuthMiddleware::class);
