<?php

declare(strict_types=1);

use DI\ContainerBuilder;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
use Gaby\Shared\Config\Env;

require __DIR__ . '/../vendor/autoload.php';

// Reconciliation can walk a large media folder.
set_time_limit(0);

$timezone = Env::get('APP_TIMEZONE', 'America/Argentina/Buenos_Aires');
date_default_timezone_set($timezone === null || $timezone === '' ? 'UTC' : $timezone);

$builder = new ContainerBuilder();
$builder->addDefinitions(require __DIR__ . '/../src/Apps/definitions.php');
$container = $builder->build();

$lockPath = Env::rootPath() . '/storage/file_cleanup.lock';
$lock = fopen($lockPath, 'c');

if ($lock === false) {
    fwrite(STDERR, 'Could not open the cleanup lock file.' . PHP_EOL);
    exit(1);
}

if (!flock($lock, LOCK_EX | LOCK_NB)) {
    echo 'Another file cleanup is already running.' . PHP_EOL;
    fclose($lock);
    exit(0);
}

try {
    /** @var PDO $pdo */
    $pdo = $container->get(PDO::class);
    /** @var SubjectFileStorageInterface $storage */
    $storage = $container->get(SubjectFileStorageInterface::class);

    $known = [];

    foreach ($pdo->query('SELECT stored_path FROM subject_files', PDO::FETCH_ASSOC) as $row) {
        $known[(string) $row['stored_path']] = true;
    }

    foreach ($pdo->query("SELECT image_path FROM subjects WHERE image_path IS NOT NULL AND image_path <> ''", PDO::FETCH_ASSOC) as $row) {
        $known[(string) $row['image_path']] = true;
    }

    $storageRoot = str_replace('\\', '/', Env::rootPath() . '/storage/');
    $directory = $storageRoot . 'media/subjects';
    $scanned = 0;
    $deleted = 0;

    if (is_dir($directory)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $item) {
            if (!$item->isFile() || $item->getFilename() === '.gitkeep') {
                continue;
            }

            $absolute = str_replace('\\', '/', $item->getPathname());

            if (strpos($absolute, $storageRoot) !== 0) {
                continue;
            }

            $relative = substr($absolute, strlen($storageRoot));

            if (strpos($relative, 'media/subjects/') !== 0) {
                continue;
            }

            $scanned++;

            if (!isset($known[$relative])) {
                $storage->delete($relative);
                $deleted++;
            }
        }
    }

    echo json_encode(['scanned' => $scanned, 'deleted' => $deleted], JSON_UNESCAPED_UNICODE) . PHP_EOL;
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
