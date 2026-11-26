<?php

declare(strict_types=1);

use DI\ContainerBuilder;
use Gaby\Apps\Api\Ai\Application\ProcessAiTasks\ProcessAiTasksCommand;
use Gaby\Apps\Api\Ai\Application\ProcessAiTasks\ProcessAiTasksHandler;
use Gaby\Shared\Config\Env;

require __DIR__ . '/../vendor/autoload.php';

// A batch can generate several Markdown documents with slow AI calls.
set_time_limit(0);

$timezone = Env::get('APP_TIMEZONE', 'America/Argentina/Buenos_Aires');
date_default_timezone_set($timezone === null || $timezone === '' ? 'UTC' : $timezone);

$builder = new ContainerBuilder();
$builder->addDefinitions(require __DIR__ . '/../src/Apps/definitions.php');
$container = $builder->build();

// A lock avoids two cron executions competing for the same pending tasks.
$lockPath = Env::rootPath() . '/storage/ai_markdown_worker.lock';
$lock = fopen($lockPath, 'c');

if ($lock === false) {
    fwrite(STDERR, 'Could not open the worker lock file.' . PHP_EOL);
    exit(1);
}

if (!flock($lock, LOCK_EX | LOCK_NB)) {
    echo 'Another AI Markdown worker is already running.' . PHP_EOL;
    fclose($lock);
    exit(0);
}

try {
    $limit = isset($argv[1]) ? (int) $argv[1] : 10;
    $limit = max(1, min(50, $limit));

    $result = $container->get(ProcessAiTasksHandler::class)->handle(new ProcessAiTasksCommand($limit));
    echo json_encode($result, JSON_UNESCAPED_UNICODE) . PHP_EOL;
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
