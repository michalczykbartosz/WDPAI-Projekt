<?php

declare(strict_types=1);

namespace App\Service;

/** Dopisuje wpisy z datą do pliku logu zadań cyklicznych (np. storage/logs/cron.log). */
final class TaskLogger
{
    public function __construct(private readonly string $file)
    {
    }

    public function info(string $message): void
    {
        $this->write('INFO', $message);
    }

    public function error(string $message): void
    {
        $this->write('ERROR', $message);
    }

    private function write(string $level, string $message): void
    {
        $directory = dirname($this->file);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $line = sprintf("[%s] %s %s\n", date('Y-m-d H:i:s P'), $level, $message);
        file_put_contents($this->file, $line, FILE_APPEND | LOCK_EX);
    }
}
