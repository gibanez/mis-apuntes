<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\DeleteSubjectImage\DeleteSubjectImageCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubjectImage\DeleteSubjectImageHandler;
use Gaby\Apps\Api\Career\Application\UploadSubjectImage\UploadSubjectImageCommand;
use Gaby\Apps\Api\Career\Application\UploadSubjectImage\UploadSubjectImageHandler;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeSubjectFileStorage;
use Gaby\Tests\Apps\Api\Career\Doubles\ImmediateTransactionManager;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;

beforeEach(function (): void {
    $this->subjects = new InMemorySubjectRepository();
    $this->storage = new FakeSubjectFileStorage();
    $this->transactions = new ImmediateTransactionManager();

    $this->subject = Subject::create('career-1', 'Matematica I');
    $this->subjects->save($this->subject);

    $this->temporaryPath = tempnam(sys_get_temp_dir(), 'subject-image');
    file_put_contents($this->temporaryPath, 'image');
});

afterEach(function (): void {
    if (is_file($this->temporaryPath)) {
        unlink($this->temporaryPath);
    }
});

test('sube la imagen y la expone como url publica', function (): void {
    $handler = new UploadSubjectImageHandler($this->subjects, $this->storage, $this->transactions);

    $subject = $handler->handle(new UploadSubjectImageCommand(
        $this->subject->id(),
        $this->temporaryPath,
        'portada.png',
        'image/png',
        4
    ));

    $expectedPath = 'media/subjects/' . $this->subject->id() . '/fake.png';

    expect($subject->imagePath())->toBe($expectedPath);
    expect($subject->imageUrl())->toBe('/api/subjects/' . $subject->slug() . '/image');
    expect($this->subjects->findById($this->subject->id())->imagePath())->toBe($expectedPath);
    expect($this->subject->imagePath())->toBeNull();
    expect($this->storage->storedPaths())->toContain($expectedPath);
});

test('rechaza archivos que no son imagenes y borra el archivo guardado', function (): void {
    $handler = new UploadSubjectImageHandler($this->subjects, $this->storage, $this->transactions);

    expect(function () use ($handler): void {
        $handler->handle(new UploadSubjectImageCommand(
            $this->subject->id(),
            $this->temporaryPath,
            'apunte.pdf',
            'application/pdf',
            4
        ));
    })->toThrow(InvalidArgumentException::class);

    expect($this->subjects->findById($this->subject->id())->imagePath())->toBeNull();
    expect($this->storage->deletedPaths())->toContain('media/subjects/' . $this->subject->id() . '/fake.pdf');
});

test('borrar la imagen limpia la materia y el archivo', function (): void {
    $upload = new UploadSubjectImageHandler($this->subjects, $this->storage, $this->transactions);
    $upload->handle(new UploadSubjectImageCommand(
        $this->subject->id(),
        $this->temporaryPath,
        'portada.png',
        'image/png',
        4
    ));

    $handler = new DeleteSubjectImageHandler($this->subjects, $this->storage, $this->transactions);
    $subject = $handler->handle(new DeleteSubjectImageCommand($this->subject->id()));

    expect($subject->imagePath())->toBeNull();
    expect($this->subjects->findById($this->subject->id())->imagePath())->toBeNull();
    expect($this->storage->deletedPaths())->toContain('media/subjects/' . $this->subject->id() . '/fake.png');
});

test('rechaza imagenes de materias inexistentes', function (): void {
    $handler = new UploadSubjectImageHandler($this->subjects, $this->storage, $this->transactions);

    expect(function () use ($handler): void {
        $handler->handle(new UploadSubjectImageCommand(
            'missing-subject',
            $this->temporaryPath,
            'portada.png',
            'image/png',
            4
        ));
    })->toThrow(SubjectNotFoundException::class);
});
