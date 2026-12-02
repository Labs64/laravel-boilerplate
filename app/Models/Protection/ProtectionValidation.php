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
}
