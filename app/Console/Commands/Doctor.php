<?php

namespace App\Console\Commands;

use App\Helpers\Protection\Diagnostics;
use App\Support\LoopbackHost;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Doctor extends Command
{
    protected $signature = 'app:doctor {--licensing : Also ask NetLicensing whether it knows the credentials, the product and the module}';

    protected $description = 'Check that this installation can run, and say how to fix what cannot';

    /** @var list<array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    private bool $failed = false;

    public function handle(): int
    {
        $this->check(
            "Environment ({$this->laravel->environment()})",
            ! $this->inProduction() || ! config('app.debug'),
            'Set APP_DEBUG=false in .env; debug pages show configuration and code.',
        );

        $this->check('Application key', (bool) config('app.key'), 'Run: php artisan key:generate');

        try {
            DB::connection()->getPdo();
            $this->check('Database', true, '');
            $this->check('Database migrations', ! $this->hasPendingMigrations(), 'Run: php artisan migrate');
            $this->checkEmailAddresses();
        } catch (Throwable) {
            // The driver's message can contain the connection details.
            $this->check('Database', false, 'Check the DB_* settings in .env, then run: php artisan migrate');
        }

        $this->check('Storage writable', is_writable(storage_path('framework')), 'Make storage/framework writable by the web server.');
        // The Vite dev server ("hot") stands in for a build during development.
        $this->check(
            'Front end built',
            file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')),
            'Run: npm run build',
            $this->inProduction(),
        );

        $this->check(
            'Mail',
            ! $this->inProduction() || config('mail.default') !== 'log',
            'Set MAIL_MAILER in .env; "log" writes mails to a file instead of sending them.',
            false,
        );

        $this->check(
            'Queue',
            ! $this->inProduction() || config('queue.default') !== 'sync',
            'Set QUEUE_CONNECTION and run a worker: php artisan queue:work',
            false,
        );

        if (config('protection.driver') === 'fake') {
            $this->check(
                'Licensing: offline driver',
                ! $this->inProduction(),
                'Set NETLICENSING_DRIVER=netlicensing: the offline driver lets everybody in and refuses to run in production.',
            );
        }

        $this->checkLicensing();

        $this->table(['Check', 'Result', 'What to do'], $this->rows);

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Addresses are found whatever their case. Two accounts whose addresses
     * differ only in case (possible before, on SQLite and PostgreSQL) are found
     * by the same address, so one of them cannot sign in.
     */
    private function checkEmailAddresses(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $duplicates = DB::table('users')
            ->selectRaw('lower(email) as address')
            ->groupByRaw('lower(email)')
            ->havingRaw('count(*) > 1')
            ->pluck('address');

        $this->check(
            'Email addresses',
            $duplicates->isEmpty(),
            'These addresses belong to more than one account, differing only in case; change or delete all but one: '.$duplicates->implode(', '),
            false,
        );
    }

    /** Licensing is optional, so what is wrong with it is a warning, never a failure. */
    private function checkLicensing(): void
    {
        if (config('protection.driver') === 'fake') {
            return;
        }

        $hasSettings = config('protection.product_number') || config('protection.connection.api_key');

        if (! $hasSettings) {
            $this->check('NetLicensing (optional)', false, 'Only needed for the member area: set NETLICENSING_* in .env. The rest of the app runs without it.', false);

            return;
        }

        $diagnostics = new Diagnostics;
        $rows = $diagnostics->settings();

        if ($this->option('licensing') && collect($rows)->every(fn (array $row) => $row['ok'])) {
            $rows = [...$rows, ...$diagnostics->service()];
        }

        foreach ($rows as $row) {
            $this->check($row['label'], $row['ok'], $row['hint'], false);
        }

        $this->checkShopReturn();
    }

    /**
     * The shop links a local installation back through a name that must point to this
     * machine. Routers with DNS rebinding protection block such names.
     */
    private function checkShopReturn(): void
    {
        if (! LoopbackHost::is(parse_url((string) config('app.url'), PHP_URL_HOST))) {
            return;
        }

        $name = (string) config('protection.defaults.shop.local_return_host');

        $this->check(
            'Return from the shop',
            LoopbackHost::is(gethostbyname($name)),
            "{$name} does not lead to this machine here, so the shop may not link back. If your browser cannot open http://{$name}, add this line to /etc/hosts on its computer: 127.0.0.1 {$name}",
            false,
        );
    }

    private function check(string $label, bool $ok, string $hint, bool $fatal = true): void
    {
        $this->rows[] = [$label, $ok ? 'OK' : ($fatal ? 'FAILED' : 'WARNING'), $ok ? '' : $hint];

        $this->failed = $this->failed || (! $ok && $fatal);
    }

    private function hasPendingMigrations(): bool
    {
        /** @var Migrator $migrator */
        $migrator = $this->laravel->make('migrator');

        if (! $migrator->repositoryExists()) {
            return true;
        }

        $files = $migrator->getMigrationFiles([database_path('migrations'), ...$migrator->paths()]);

        return array_diff(array_keys($files), $migrator->getRepository()->getRan()) !== [];
    }

    private function inProduction(): bool
    {
        return $this->laravel->environment('production');
    }
}
