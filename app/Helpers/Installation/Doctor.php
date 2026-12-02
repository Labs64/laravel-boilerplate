<?php

namespace App\Helpers\Installation;

use App\Helpers\Protection\Diagnostics;
use App\Models\Auth\Role\Role;
use App\Support\LoopbackHost;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * What a fresh installation can get wrong, in plain words: for "php artisan
 * app:doctor" and for the card on the dashboard. Licensing is optional, so its
 * problems are warnings.
 *
 * @phpstan-type Row array{label: string, ok: bool, fatal: bool, hint: string}
 */
class Doctor
{
    /**
     * @return list<Row>
     */
    public function checks(bool $askLicensing = false): array
    {
        $rows = [];

        $rows[] = $this->row(
            'Environment ('.app()->environment().')',
            ! app()->environment('production') || ! config('app.debug'),
            'Set APP_DEBUG=false in .env; debug pages show configuration and code.',
        );

        $rows[] = $this->row('Application key', (bool) config('app.key'), 'Run: php artisan key:generate');

        try {
            DB::connection()->getPdo();
            $rows[] = $this->row('Database', true, '');
            $rows[] = $this->row('Database migrations', ! $this->hasPendingMigrations(), 'Run: php artisan migrate');
            $rows[] = $this->checkEmailAddresses();
            $rows[] = $this->checkDefaultRole();
        } catch (Throwable) {
            // The driver's message can contain the connection details.
            $rows[] = $this->row('Database', false, 'Check the DB_* settings in .env, then run: php artisan migrate');
        }

        $rows[] = $this->row('Storage writable', is_writable(storage_path('framework')), 'Make storage/framework writable by the web server.');
        // The Vite dev server ("hot") stands in for a build during development.
        $rows[] = $this->row(
            'Front end built',
            file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')),
            'Run: npm run build',
            app()->environment('production'),
        );

        $rows[] = $this->row(
            'Mail',
            ! app()->environment('production') || config('mail.default') !== 'log',
            'Set MAIL_MAILER in .env; "log" writes mails to a file instead of sending them.',
            false,
        );

        $rows[] = $this->row(
            'Queue',
            ! app()->environment('production') || config('queue.default') !== 'sync',
            'Set QUEUE_CONNECTION and run a worker: php artisan queue:work',
            false,
        );

        $url = (string) config('app.url');
        $host = (string) parse_url($url, PHP_URL_HOST);
        // Browsers offer passkeys only on a secure page; "localhost" counts as one.
        $rows[] = $this->row(
            'Passkeys',
            str_starts_with($url, 'https://') || $host === 'localhost' || str_ends_with($host, '.localhost'),
            'Passkeys work only on HTTPS (or localhost): serve the application over HTTPS and set APP_URL to that address.',
            false,
        );

        $rows[] = $this->row(
            'Registration',
            ! app()->environment('production') || ! config('auth.users.registration'),
            'Anybody can sign up. If that is not intended, set ENABLE_REGISTRATION=false in .env.',
            false,
        );

        if (! config('protection.enabled')) {
            // Nothing to connect: the application runs as a plain portal.
            return [...$rows, $this->row('Licensing: off', true, '')];
        }

        if (config('protection.driver') === 'fake') {
            $rows[] = $this->row(
                'Licensing: offline driver',
                ! app()->environment('production'),
                'Set NETLICENSING_DRIVER=netlicensing: the offline driver lets everybody in and refuses to run in production.',
            );
        }

        return [...$rows, ...$this->checkLicensing($askLicensing)];
    }

    /**
     * The areas every user should have. They are written into the default role
     * when the database is seeded, so an area added by a later release does not
     * reach an existing installation. Reported only: an operator may have
     * removed one on purpose.
     *
     * @return Row
     */
    private function checkDefaultRole(): array
    {
        $role = Schema::hasTable('roles') ? Role::where('name', 'authenticated')->first() : null;
        $missing = $role ? array_values(array_diff((array) config('permissions.areas'), $role->permissions ?? [])) : [];

        return $this->row(
            'Areas of the default role',
            $missing === [],
            'The "authenticated" role lacks these areas: '.implode(', ', $missing).'. Tick them on its role page if every user should have them.',
            false,
        );
    }

    /**
     * Addresses are found whatever their case. Two accounts whose addresses
     * differ only in case (possible before, on SQLite and PostgreSQL) are found
     * by the same address, so one of them cannot sign in.
     *
     * @return Row
     */
    private function checkEmailAddresses(): array
    {
        if (! Schema::hasTable('users')) {
            return $this->row('Email addresses', true, '');
        }

        $duplicates = DB::table('users')
            ->selectRaw('lower(email) as address')
            ->groupByRaw('lower(email)')
            ->havingRaw('count(*) > 1')
            ->pluck('address');

        return $this->row(
            'Email addresses',
            $duplicates->isEmpty(),
            'These addresses belong to more than one account, differing only in case; change or delete all but one: '.$duplicates->implode(', '),
            false,
        );
    }

    /**
     * @return list<Row>
     */
    private function checkLicensing(bool $askService): array
    {
        if (config('protection.driver') === 'fake') {
            return [];
        }

        $hasSettings = config('protection.product_number') || config('protection.connection.api_key');

        if (! $hasSettings) {
            return [$this->row('NetLicensing (optional)', false, 'Only needed for the member area: set NETLICENSING_* in .env. The rest of the app runs without it.', false)];
        }

        $diagnostics = new Diagnostics;
        $rows = $diagnostics->settings();

        if ($askService && collect($rows)->every(fn (array $row) => $row['ok'])) {
            $rows = [...$rows, ...$diagnostics->service()];
        }

        $result = array_map(
            fn (array $row) => $this->row($row['label'], $row['ok'], $row['hint'], false),
            $rows,
        );

        $shop = $this->checkShopReturn();

        return $shop ? [...$result, $shop] : $result;
    }

    /**
     * The shop links a local installation back through a name that must point to this
     * machine. Routers with DNS rebinding protection block such names.
     *
     * @return Row|null
     */
    private function checkShopReturn(): ?array
    {
        if (! LoopbackHost::is(parse_url((string) config('app.url'), PHP_URL_HOST))) {
            return null;
        }

        $name = (string) config('protection.defaults.shop.local_return_host');

        return $this->row(
            'Return from the shop',
            LoopbackHost::is(gethostbyname($name)),
            "{$name} does not lead to this machine here, so the shop may not link back. If your browser cannot open http://{$name}, add this line to /etc/hosts on its computer: 127.0.0.1 {$name}",
            false,
        );
    }

    private function hasPendingMigrations(): bool
    {
        /** @var Migrator $migrator */
        $migrator = app('migrator');

        if (! $migrator->repositoryExists()) {
            return true;
        }

        $files = $migrator->getMigrationFiles([database_path('migrations'), ...$migrator->paths()]);

        return array_diff(array_keys($files), $migrator->getRepository()->getRan()) !== [];
    }

    /**
     * @return Row
     */
    private function row(string $label, bool $ok, string $hint, bool $fatal = true): array
    {
        return ['label' => $label, 'ok' => $ok, 'fatal' => $fatal, 'hint' => $ok ? '' : $hint];
    }
}
