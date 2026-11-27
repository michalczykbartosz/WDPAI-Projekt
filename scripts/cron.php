<?php

declare(strict_types=1);

/*
 * Zadanie cykliczne: zamyka zapisy turniejów po terminie zgłoszeń.
 * Uruchamiane co kilka minut z kontenera cron: php /app/scripts/cron.php
 * Można je bezpiecznie uruchamiać wielokrotnie – zmienia tylko turnieje, które są
 * jeszcze otwarte, a blokada pliku nie pozwala na dwa przebiegi jednocześnie.
 */

use App\Container;
use App\Service\TaskLogger;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$storage = dirname(__DIR__) . '/storage';
$logger = new TaskLogger($storage . '/logs/cron.log');

if (!is_dir($storage) && !mkdir($storage, 0755, true) && !is_dir($storage)) {
    fwrite(STDERR, "Cannot create storage directory\n");
    exit(1);
}

$lock = fopen($storage . '/cron.lock', 'c');

if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    $logger->info('Skipped: previous run is still in progress.');
    exit(0);
}

try {
    $closed = (new Container())->registrationCloser()->closeExpired();

    $names = array_map(static fn (array $tournament): string => "#{$tournament['id']} {$tournament['name']}", $closed);
    $logger->info(sprintf('Closed registration for %d tournament(s)%s', count($closed), $names === [] ? '.' : ': ' . implode(', ', $names)));
    $exitCode = 0;
} catch (Throwable $exception) {
    $logger->error('Run failed: ' . $exception->getMessage());
    $exitCode = 1;
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}

exit($exitCode);
