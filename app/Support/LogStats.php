<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\File;

/**
 * Counts log entries per level and day from the files written by the "daily" log channel.
 */
class LogStats
{
    public const LEVELS = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

    public function __construct(private ?string $directory = null)
    {
        $this->directory ??= storage_path('logs');
    }

    /**
     * @return array<string, array<string, int>> level => [Y-m-d => count]
     */
    public function between(CarbonInterface $start, CarbonInterface $end): array
    {
        $data = array_fill_keys(self::LEVELS, []);
        $pattern = '/^\[(?:\d{4}-\d{2}-\d{2})[ T][^\]]*\] [\w-]+\.('.implode('|', self::LEVELS).'):/i';

        for ($day = $start->toImmutable()->startOfDay(); $day->lte($end); $day = $day->addDay()) {
            $date = $day->format('Y-m-d');

            foreach (self::LEVELS as $level) {
                $data[$level][$date] = 0;
            }

            $file = "{$this->directory}/laravel-{$date}.log";

            if (! File::isFile($file)) {
                continue;
            }

            foreach (File::lines($file) as $line) {
                if (preg_match($pattern, $line, $match)) {
                    $data[strtolower($match[1])][$date]++;
                }
            }
        }

        return $data;
    }
}
