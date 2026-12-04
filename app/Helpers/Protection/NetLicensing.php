<?php

namespace App\Helpers\Protection;

use App\Models\Auth\User\User;
use App\Models\Protection\ProtectionShopToken;
use App\Models\Protection\ProtectionValidation;
use App\Support\LoopbackHost;
use Carbon\Carbon;
use NetLicensing\Context;
use NetLicensing\LicenseeService;
use NetLicensing\LicenseTemplateService;
use NetLicensing\Token;
use NetLicensing\TokenService;
use NetLicensing\ValidationParameters;

class NetLicensing implements Licensing
{
    public function context(?string $securityMode = null): Context
    {
        $context = new Context;

        $securityMode = is_null($securityMode) ? config('protection.connection.security_mode') : $securityMode;

        switch (strtoupper((string) $securityMode)) {
            case Context::APIKEY_IDENTIFICATION:
                $context->setApiKey(config('protection.connection.api_key'));
                $context->setSecurityMode(Context::APIKEY_IDENTIFICATION);
                break;
            case Context::BASIC_AUTHENTICATION:
                $context->setUsername(config('protection.connection.username'));
                $context->setPassword(config('protection.connection.password'));
                $context->setSecurityMode(Context::BASIC_AUTHENTICATION);
                break;
        }

        return $context;
    }

    /**
     * Whether the user is licensed. A stored answer is used until it expires,
     * unless a fresh one is asked for. It is replaced only when the check succeeds.
     */
    public function validate(User $user, bool $fresh = false): ProtectionValidation
    {
        $protectionValidation = $user->protectionValidation ?? new ProtectionValidation(['ttl' => Carbon::now()]);

        if ($fresh || $protectionValidation->isExpired()) {
            [$validations, $ttl] = $this->requestValidations($user);

            $protectionValidation->validation_result = $validations;
            $protectionValidation->ttl = $ttl;

            $protectionValidation->user()->associate($user);
            $protectionValidation->save();

            $user->load('protectionValidation');
        }

        return $protectionValidation;
    }

    /**
     * Asks NetLicensing, and fails with its error. The offline driver answers
     * from the configuration instead.
     *
     * @return array{0: list<array<string, mixed>>, 1: Carbon} the validations of each module, and until when they hold
     */
    protected function requestValidations(User $user): array
    {
        $validationParameters = new ValidationParameters;
        $validationParameters->setLicenseeName($user->licensee_name);
        $validationParameters->setProductNumber(config('protection.product_number'));

        $validationResult = LicenseeService::validate($this->context(), $user->licensee_number, $validationParameters);
        $validations = $validationResult->getValidations();

        foreach ($validations as &$validation) {
            $validation['valid'] = ($validation['valid'] == 'true') ? true : false;

            // The features of a Pricing Table plan answer the same way, as strings.
            foreach ($validation as $name => $value) {
                if (ProtectionValidation::isFeatureList($value)) {
                    foreach ($value as $index => $item) {
                        $validation[$name][$index]['valid'] = ($item['valid'] ?? null) == 'true';
                    }
                }
            }
        }

        return [$validations, new Carbon($validationResult->getTtl()->format(DATE_ISO8601))];
    }

    public function plans(): array
    {
        $templates = LicenseTemplateService::getList($this->context(), 'productModuleNumber='.config('protection.membership.product_module_number'));

        return collect($templates->getContent())
            ->filter(fn ($template) => $template->active !== false)
            ->map(fn ($template) => [
                'name' => (string) $template->name,
                'price' => $template->price,
                'currency' => $template->currency,
            ])
            ->values()
            ->all();
    }

    public function createShopToken(User $user, ?string $successUrl = null, ?string $cancelUrl = null, ?string $successUrlTitle = null, ?string $cancelUrlTitle = null): ProtectionShopToken
    {
        $successUrl = ($successUrl) ? $successUrl : config('protection.defaults.shop.success_url');
        $cancelUrl = ($cancelUrl) ? $cancelUrl : config('protection.defaults.shop.cancel_url');
        $successUrlTitle = ($successUrlTitle) ? $successUrlTitle : config('protection.defaults.shop.success_url_title');
        $cancelUrlTitle = ($cancelUrlTitle) ? $cancelUrlTitle : config('protection.defaults.shop.cancel_url_title');

        $successUrl = $this->returnUrl($successUrl);
        $cancelUrl = $this->returnUrl($cancelUrl);

        // find existing token
        $query = $user->protectionShopTokens();

        if ($successUrl) {
            $query->where('success_url', $successUrl);
        }
        if ($cancelUrl) {
            $query->where('cancel_url', $cancelUrl);
        }
        if ($successUrlTitle) {
            $query->where('success_url_title', $successUrlTitle);
        }
        if ($cancelUrlTitle) {
            $query->where('cancel_url_title', $cancelUrlTitle);
        }

        $protectionShopToken = $query->first();

        if ($protectionShopToken && $protectionShopToken->isExpired()) {
            $protectionShopToken->delete();
            $protectionShopToken = null;
        }

        if (! $protectionShopToken) {
            // A user can hold only one token (unique index), so replace any other.
            $user->protectionShopTokens()->delete();

            $protectionShopToken = new ProtectionShopToken(['user_id' => $user->id]);

            $token = new Token;
            $token->setTokenType('SHOP');
            $token->setLicenseeNumber($user->licensee_number);

            if ($successUrl) {
                $token->setSuccessURL($successUrl);
            }
            if ($cancelUrl) {
                $token->setCancelURL($cancelUrl);
            }
            if ($successUrlTitle) {
                $token->setSuccessURLTitle($successUrlTitle);
            }
            if ($cancelUrlTitle) {
                $token->setCancelURLTitle($cancelUrlTitle);
            }

            $token = TokenService::create($this->context(), $token);

            $protectionShopToken->number = $token->getNumber();
            $protectionShopToken->expires = new Carbon($token->getExpirationTime());
            $protectionShopToken->success_url = (string) $token->getSuccessURL();
            $protectionShopToken->cancel_url = (string) $token->getCancelURL();
            $protectionShopToken->success_url_title = (string) $token->getSuccessURLTitle();
            $protectionShopToken->cancel_url_title = (string) $token->getCancelURLTitle();
            $protectionShopToken->shop_url = $token->getShopURL();

            $protectionShopToken->user()->associate($user);
            $protectionShopToken->save();

            $user->load('protectionShopTokens');
        }

        return $protectionShopToken;
    }

    /**
     * The address the shop links back to. NetLicensing refuses the whole request
     * ("403") for localhost and IP addresses, so a local address goes through
     * protection.defaults.shop.local_return_host, which points to this machine.
     */
    private function returnUrl(?string $url): ?string
    {
        $host = (string) parse_url((string) $url, PHP_URL_HOST);

        if (! $url || ! LoopbackHost::is($host)) {
            // Another IP address would be refused, and the shop's own return page is better than none.
            return filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false ? null : $url;
        }

        $position = (int) strpos($url, $host);

        return substr_replace($url, (string) config('protection.defaults.shop.local_return_host'), $position, strlen($host));
    }
}
