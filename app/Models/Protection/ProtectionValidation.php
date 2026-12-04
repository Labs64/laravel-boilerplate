<?php

namespace App\Models\Protection;

use App\Models\Auth\User\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * App\Models\Protection\ProtectionValidation
 *
 * @property int $id
 * @property int $user_id
 * @property Carbon $ttl
 * @property list<array<string, mixed>> $validation_result
 * @property-read User $user
 *
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionValidation whereId($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionValidation whereTtl($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionValidation whereUserId($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionValidation whereValidationResult($value)
 *
 * @mixin \Eloquent
 */
class ProtectionValidation extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'protection_validations';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = ['user_id', 'ttl', 'validation_result'];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = ['validation_result' => 'array', 'ttl' => 'datetime'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The users whose stored, unexpired answer says that the module is valid.
     * The rows are read in chunks, so that a large table is never in memory at once.
     *
     * @return Collection<int, int>
     */
    public static function validUserIds(string $productModuleNumber): Collection
    {
        return static::query()
            ->where('ttl', '>', Carbon::now())
            ->lazyById(500)
            ->filter(fn (self $validation) => $validation->isValid($productModuleNumber))
            ->pluck('user_id')
            ->unique()
            ->values()
            ->collect();
    }

    public function isValid(?string $productModuleNumber): bool
    {
        return collect($this->validation_result)
            ->where('productModuleNumber', $productModuleNumber)
            ->where('valid', true)
            ->isNotEmpty();
    }

    public function isExpired(): bool
    {
        return $this->ttl <= Carbon::now();
    }

    /** @return array<string, mixed>|null */
    public function getValidationResult(?string $productModuleNumber): ?array
    {
        return collect($this->validation_result)
            ->where('productModuleNumber', $productModuleNumber)
            ->first();
    }

    /**
     * Whether the plan of a Pricing Table module includes a feature: the module is
     * valid and NetLicensing answers the feature (an SKU of the plan) as valid.
     */
    public function hasFeature(?string $productModuleNumber, string $feature): bool
    {
        $item = $this->featureAnswer($productModuleNumber, $feature);

        return $item !== null && ($item['valid'] ?? false) === true;
    }

    /** The quota of a feature: a number, -1 for unlimited, null when the plan has none or it is not valid. */
    public function quota(?string $productModuleNumber, string $feature): ?int
    {
        $item = $this->featureAnswer($productModuleNumber, $feature);

        if ($item === null || ($item['valid'] ?? false) !== true || ! is_numeric($item['quota'] ?? null)) {
            return null;
        }

        return (int) $item['quota'];
    }

    /** The name of the user's plan in a Pricing Table module. */
    public function planName(?string $productModuleNumber): ?string
    {
        $name = $this->getValidationResult($productModuleNumber)['pricingPlanName'] ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }

    /**
     * Every feature of the user's plan: on or off, or the quota for a quantity.
     * Empty when the module is not valid.
     *
     * @return array<string, bool|int>
     */
    public function features(?string $productModuleNumber): array
    {
        if (! $this->isValid($productModuleNumber)) {
            return [];
        }

        $features = [];
        foreach ($this->getValidationResult($productModuleNumber) ?? [] as $name => $value) {
            if (self::isFeatureList($value)) {
                $features[$name] = $value[0]['type'] === 'QUOTA'
                    ? ($this->quota($productModuleNumber, $name) ?? 0)
                    : ($value[0]['valid'] ?? false) === true;
            }
        }

        return $features;
    }

    /**
     * A feature of a Pricing Table answer: NetLicensing sends each as a list
     * named after it, whose item has a type (FEATURE or QUOTA).
     */
    public static function isFeatureList(mixed $value): bool
    {
        return is_array($value) && isset($value[0]) && is_array($value[0]) && isset($value[0]['type']);
    }

    /** @return array<string, mixed>|null the answer for a feature, only while the module is valid */
    private function featureAnswer(?string $productModuleNumber, string $feature): ?array
    {
        if (! $this->isValid($productModuleNumber)) {
            return null;
        }

        $value = $this->getValidationResult($productModuleNumber)[$feature] ?? null;

        return self::isFeatureList($value) ? $value[0] : null;
    }
}
