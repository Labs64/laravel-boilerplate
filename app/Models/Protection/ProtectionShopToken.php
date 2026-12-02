<?php

namespace App\Models\Protection;

use App\Models\Auth\User\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * App\Models\Protection\ProtectionShopToken
 *
 * @property int $id
 * @property int $user_id
 * @property string $number
 * @property Carbon $expires
 * @property string $success_url
 * @property string $cancel_url
 * @property string $success_url_title
 * @property string $cancel_url_title
 * @property string $shop_url
 * @property-read User $user
 *
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionShopToken whereCancelUrl($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionShopToken whereCancelUrlTitle($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionShopToken whereExpires($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionShopToken whereId($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionShopToken whereNumber($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionShopToken whereShopUrl($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionShopToken whereSuccessUrl($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionShopToken whereSuccessUrlTitle($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Protection\ProtectionShopToken whereUserId($value)
 *
 * @mixin \Eloquent
 */
class ProtectionShopToken extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'protection_shop_tokens';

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
    protected $fillable = ['user_id', 'number', 'expires', 'shop_url'];

    protected $casts = ['expires' => 'datetime'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires <= Carbon::now();
    }
}
