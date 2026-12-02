<?php

namespace App\Models\Auth\User;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\Traits\Ables\Protectable;
use App\Models\Auth\User\Traits\Ables\Rolable;
use App\Models\Auth\User\Traits\Attributes\UserAttributes;
use App\Models\Auth\User\Traits\Relations\UserRelations;
use App\Models\Auth\User\Traits\Scopes\UserScopes;
use App\Models\Protection\ProtectionShopToken;
use App\Models\Protection\ProtectionValidation;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Kyslik\ColumnSortable\Sortable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * App\Models\Auth\User\User
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property bool $active
 * @property string $confirmation_code
 * @property bool $confirmed
 * @property bool $email_is_placeholder
 * @property list<string>|null $completed_tours
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property Carbon|null $terms_accepted_at
 * @property string $remember_token
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon $deleted_at
 * @property Carbon $last_login
 * @property-read mixed $avatar
 * @property-read mixed $licensee_name
 * @property-read mixed $licensee_number
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read Collection|ProtectionShopToken[] $protectionShopTokens
 * @property-read ProtectionValidation|null $protectionValidation
 * @property-read Collection|SocialAccount[] $providers
 * @property-read Collection|Role[] $roles
 *
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User sortable($defaultSortParameters = null)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User whereActive($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User whereConfirmationCode($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User whereConfirmed($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User whereCreatedAt($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User whereDeletedAt($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static> whereEmailIs(string $email)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User whereId($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User whereName($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User wherePassword($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User whereRememberToken($value)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User whereRole($role)
 * @method static \Illuminate\Database\Query\Builder|\App\Models\Auth\User\User whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens,
        HasFactory,
        Notifiable,
        PasskeyAuthenticatable,
        Protectable,
        Rolable,
        SoftDeletes,
        Sortable,
        TwoFactorAuthenticatable,
        UserAttributes,
        UserRelations,
        UserScopes;

    /** @var list<string> */
    public $sortable = ['name', 'email', 'active', 'confirmed', 'created_at', 'updated_at', 'last_login'];

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'users';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = ['name', 'email', 'password', 'active', 'confirmation_code', 'confirmed'];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var list<string>
     */
    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'last_login' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'email_is_placeholder' => 'boolean',
            'completed_tours' => 'array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // A new password ends "remember me" cookies that were handed out before.
        static::saving(function (User $user) {
            if ($user->isDirty('password')) {
                $user->remember_token = Str::random(60);
            }
        });

        static::updating(function (User $user) {
            if ($user->isDirty('email')) {
                $user->email_is_placeholder = false;
            }
        });
    }

    /** An address as it is stored and compared: trimmed and in lower case. */
    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * New addresses are stored in lower case (see scopeWhereEmailIs()).
     *
     * @return Attribute<string|null, string|null>
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null ? null : static::normalizeEmail($value));
    }

    /**
     * Whether this is the user's address, whatever its case. Forms compare with
     * it, so that an address stored in mixed case is not rewritten when only
     * its case was typed differently.
     */
    public function hasEmail(?string $email): bool
    {
        return $email !== null && static::normalizeEmail($email) === static::normalizeEmail((string) $this->email);
    }

    /**
     * Whether a role of the user grants the permission (config/permissions.php).
     * Administrators have all of them.
     */
    public function hasPermission(string $permission): bool
    {
        return $this->hasRole('administrator')
            || $this->roles->contains(fn (Role $role) => in_array($permission, $role->permissions ?? [], true));
    }

    /**
     * Whether the user may enter the admin area: with any permission of it, which
     * is every permission except those that open an area of the application
     * (config/permissions.php). Each screen still asks for its own permission;
     * "admin.access" opens the dashboard.
     */
    public function mayEnterAdminArea(): bool
    {
        $administration = array_diff(array_keys((array) config('permissions.list')), (array) config('permissions.areas', []));

        return $this->hasRole('administrator')
            || $this->roles->contains(fn (Role $role) => array_intersect($administration, $role->permissions ?? []) !== []);
    }

    /**
     * Where mail goes: nowhere for a made-up address. A provider that sends no
     * address gets one at its own domain, whose mailbox belongs to somebody else,
     * who could otherwise reset the password.
     */
    public function routeNotificationForMail(): ?string
    {
        return $this->email_is_placeholder ? null : $this->email;
    }

    /** The most guided tours remembered for one user. */
    public const MAX_TOURS = 50;

    public function hasCompletedTour(string $tour): bool
    {
        return in_array($tour, $this->completed_tours ?? [], true);
    }

    /**
     * Remembers a finished tour without touching "updated_at", which
     * administrators read as the time the account was last changed.
     */
    public function completeTour(string $tour): void
    {
        $tours = $this->completed_tours ?? [];

        if (in_array($tour, $tours, true) || count($tours) >= self::MAX_TOURS) {
            return;
        }

        $tours[] = $tour;

        $this->newQuery()->whereKey($this->getKey())->toBase()->update(['completed_tours' => json_encode($tours)]);
        $this->setAttribute('completed_tours', $tours)->syncOriginalAttribute('completed_tours');
    }

    /**
     * Why this user may not sign in, or null when they may. Every way of
     * signing in has to ask. The message may contain a link, for the sign-in pages.
     */
    public function signInRefusal(): ?string
    {
        if (! $this->active) {
            return __('auth.active');
        }

        if (config('auth.users.confirm_email') && ! $this->confirmed) {
            return __('auth.notconfirmed', ['url' => route('confirm.send', [$this->email])]);
        }

        return null;
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}
