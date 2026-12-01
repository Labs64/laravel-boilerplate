<?php

namespace App\Helpers\Protection;

use NetLicensing\Context;
use NetLicensing\NetLicensingService;
use NetLicensing\ProductModuleService;
use NetLicensing\ProductService;
use NetLicensing\RestException;
use Throwable;

/**
 * What is wrong with the NetLicensing settings, in plain words, for
 * "php artisan app:doctor". Nothing here prints a secret.
 *
 * @phpstan-type Row array{label: string, ok: bool, hint: string}
 */
class Diagnostics
{
    /**
     * The settings alone, without asking the service.
     *
     * @return list<Row>
     */
    public function settings(): array
    {
        $mode = strtoupper((string) config('protection.connection.security_mode'));

        $rows = [[
            'label' => 'Licensing: security mode',
            'ok' => in_array($mode, [Context::APIKEY_IDENTIFICATION, Context::BASIC_AUTHENTICATION], true),
            'hint' => sprintf('Security mode "%s" is unknown: set NETLICENSING_SECURITY_MODE to APIKEY or BASIC_AUTH.', config('protection.connection.security_mode')),
        ]];

        $rows[] = match ($mode) {
            Context::BASIC_AUTHENTICATION => [
                'label' => 'Licensing: user name and password',
                'ok' => filled(config('protection.connection.username')) && filled(config('protection.connection.password')),
                'hint' => 'Set NETLICENSING_USERNAME and NETLICENSING_PASSWORD (security mode BASIC_AUTH).',
            ],
            default => [
                'label' => 'Licensing: API key',
                'ok' => filled(config('protection.connection.api_key')),
                'hint' => 'Set NETLICENSING_APIKEY (security mode APIKEY).',
            ],
        };

        $rows[] = [
            'label' => 'Licensing: product',
            'ok' => filled(config('protection.product_number')),
            'hint' => 'Set NETLICENSING_PRODUCT_NUMBER to the number of your product.',
        ];

        $rows[] = [
            'label' => 'Licensing: membership module',
            'ok' => filled(config('protection.membership.product_module_number')),
            'hint' => 'Set NETLICENSING_PRODUCT_MODULE_NUMBER to the module the membership page checks.',
        ];

        return $rows;
    }

    /**
     * The same with the service: it accepts the credentials, and knows the
     * product and the module. A key that may validate may still not read them.
     *
     * @return list<Row>
     */
    public function service(): array
    {
        $context = app('netlicensing')->context();
        $product = (string) config('protection.product_number');
        $module = (string) config('protection.membership.product_module_number');

        return [
            $this->ask('Licensing: product at NetLicensing', fn () => ProductService::get($context, $product), "product \"{$product}\"", 'NETLICENSING_PRODUCT_NUMBER'),
            $this->ask('Licensing: module at NetLicensing', fn () => ProductModuleService::get($context, $module), "module \"{$module}\"", 'NETLICENSING_PRODUCT_MODULE_NUMBER'),
        ];
    }

    /**
     * @return Row
     */
    private function ask(string $label, callable $call, string $what, string $setting): array
    {
        $row = fn (bool $ok, string $hint = '') => ['label' => $label, 'ok' => $ok, 'hint' => $hint];

        try {
            $call();

            return $row(true);
        } catch (RestException) {
            return match (NetLicensingService::getInstance()->lastCurlInfo()->httpStatusCode ?? null) {
                401 => $row(false, 'NetLicensing rejected the credentials: check NETLICENSING_APIKEY (or the user name and password) and NETLICENSING_SECURITY_MODE.'),
                403 => $row(false, "NetLicensing accepted the credentials, but the role of the key may not read the {$what}. Checking a licence can still work; use a key with the Admin role to check this here."),
                400, 404 => $row(false, "NetLicensing does not know the {$what} for this key: check {$setting}."),
                default => $row(false, 'NetLicensing answered with an error: see the log, or the troubleshooting page named in the wiki.'),
            };
        } catch (Throwable) {
            return $row(false, 'NetLicensing could not be reached: check the network and the address of the service.');
        }
    }
}
