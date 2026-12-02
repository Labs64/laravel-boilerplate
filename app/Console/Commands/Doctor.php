<?php

namespace App\Console\Commands;

use App\Helpers\Installation\Doctor as InstallationDoctor;
use Illuminate\Console\Command;

class Doctor extends Command
{
    protected $signature = 'app:doctor {--licensing : Also ask NetLicensing whether it knows the credentials, the product and the module}';

    protected $description = 'Check that this installation can run, and say how to fix what cannot';

    /** @var list<array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    private bool $failed = false;

    public function handle(): int
    {
        foreach ((new InstallationDoctor)->checks((bool) $this->option('licensing')) as $row) {
            $this->rows[] = [
                $row['label'],
                $row['ok'] ? 'OK' : ($row['fatal'] ? 'FAILED' : 'WARNING'),
                $row['ok'] ? '' : $row['hint'],
            ];

            $this->failed = $this->failed || (! $row['ok'] && $row['fatal']);
        }

        $this->table(['Check', 'Result', 'What to do'], $this->rows);

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }
}
