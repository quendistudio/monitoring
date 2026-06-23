<?php

namespace Quendistudio\Monitoring\Classes;

use File;
use Quendistudio\Monitoring\Models\Settings;

class LogTailReader
{
    public function read(): string
    {
        $lineCount = max(10, (int) Settings::get('logs_tail_lines', 80));
        $maxChars = max(2000, (int) Settings::get('max_logs_tail_chars', 16000));
        $path = $this->resolveLogPath();

        if ($path === null || !File::exists($path)) {
            return '';
        }

        $lines = $this->tailLines($path, $lineCount);
        $text = implode("\n", $lines);

        if (mb_strlen($text) > $maxChars) {
            $text = '...[logs tronques]' . "\n" . mb_substr($text, -$maxChars);
        }

        return $text;
    }

    public static function isAllowedLogPath(string $path): bool
    {
        $path = trim($path);

        if ($path === '') {
            return true;
        }

        $logsDir = realpath(storage_path('logs'));

        if ($logsDir === false) {
            return false;
        }

        $resolved = realpath($path);

        if ($resolved !== false) {
            return self::pathIsInsideLogsDir($resolved, $logsDir);
        }

        return self::pathIsInsideLogsDir($path, storage_path('logs'));
    }

    protected static function pathIsInsideLogsDir(string $path, string $logsDir): bool
    {
        $path = str_replace('\\', '/', $path);
        $logsDir = rtrim(str_replace('\\', '/', $logsDir), '/');

        return $path === $logsDir || str_starts_with($path, $logsDir . '/');
    }

    protected function resolveLogPath(): ?string
    {
        $configured = trim((string) Settings::get('log_file', ''));

        if ($configured !== '' && self::isAllowedLogPath($configured) && File::exists($configured)) {
            return $configured;
        }

        $storageLogs = storage_path('logs');

        $candidates = [
            $storageLogs . '/system.log',
            $storageLogs . '/system-' . date('Y-m-d') . '.log',
        ];

        foreach ($candidates as $candidate) {
            if (File::exists($candidate)) {
                return $candidate;
            }
        }

        $dailyLogs = glob($storageLogs . '/system-*.log');

        if (is_array($dailyLogs) && count($dailyLogs) > 0) {
            usort($dailyLogs, function ($a, $b) {
                return filemtime($b) <=> filemtime($a);
            });

            return $dailyLogs[0];
        }

        return null;
    }

    /**
     * @return string[]
     */
    protected function tailLines(string $path, int $lineCount): array
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return [];
        }

        $buffer = '';
        $chunkSize = 4096;
        $lines = [];

        fseek($handle, 0, SEEK_END);
        $position = ftell($handle);

        while ($position > 0 && count($lines) <= $lineCount) {
            $readSize = min($chunkSize, $position);
            $position -= $readSize;
            fseek($handle, $position);

            $chunk = fread($handle, $readSize);
            $buffer = $chunk . $buffer;

            $parts = explode("\n", $buffer);
            $buffer = array_shift($parts) ?? '';
            $lines = array_merge($parts, $lines);
        }

        if ($buffer !== '') {
            array_unshift($lines, $buffer);
        }

        fclose($handle);

        $lines = array_values(array_filter($lines, fn ($line) => $line !== ''));

        if (count($lines) > $lineCount) {
            $lines = array_slice($lines, -$lineCount);
        }

        return $lines;
    }
}
