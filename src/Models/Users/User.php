<?php

namespace VanDmade\Cuztomisable\Models\Users;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
use VanDmade\Cuztomisable\Concerns\Auditable;
use VanDmade\Cuztomisable\Concerns\BelongsToOrganizations;
use VanDmade\Cuztomisable\Concerns\CuztomisableUser;
use VanDmade\Cuztomisable\Concerns\SoftDeletes;
use VanDmade\Cuztomisable\Database\Factories\UserFactory;
use VanDmade\Cuztomisable\Concerns\StoresDatesInUtc;

/**
 * The default concrete User model Cuztomisable ships.
 */
class User extends Authenticatable
{

    use HasFactory, HasApiTokens, SoftDeletes, Auditable, CuztomisableUser, BelongsToOrganizations, StoresDatesInUtc;

    protected $table = 'users';

    // "1-Mv91-1" - a username stored with its owner's id either side
    protected const WRAPPED_USERNAME = '/^(\d+)-(.*)-\1$/s';

    public static function usernamesAreUnique(): bool
    {
        return (bool) config('cuztomisable.login.unique_usernames', true);
    }

    /**
     * With cuztomisable.login.unique_usernames off, a username is stored as "{id}-{username}-{id}" and read and written
     * as just the username - so anyone can share one, and it can't be logged in with. With it on, as it is.
     */
    protected function username(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => static::plainUsername($value),
            set: function (?string $value) {
                $plain = trim((string) static::plainUsername($value));
                if ($plain === '') {
                    return null;
                }
                if (static::usernamesAreUnique()) {
                    return $plain;
                }
                // A new user has no id yet - it's wrapped once they're saved (booted())
                return $this->id ? "{$this->id}-{$plain}-{$this->id}" : $plain;
            },
        );
    }

    // "1-Mv91-1" -> "Mv91" when usernames aren't unique - for rows read without the model too; else as it is
    public static function plainUsername(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return null;
        }
        if (static::usernamesAreUnique()) {
            return $stored;
        }
        return preg_match(self::WRAPPED_USERNAME, $stored, $parts) ? $parts[2] : $stored;
    }

    protected static function booted(): void
    {
        // Their username wrapped in their id, now they have one
        static::created(function (self $user) {
            $stored = $user->getAttributes()['username'] ?? null;
            if (!static::usernamesAreUnique() && $stored !== null && $stored !== '' && !preg_match(self::WRAPPED_USERNAME, $stored)) {
                $user->username = $stored;
                $user->saveQuietly();
            }
        });
    }

    protected $fillable = [
        'name',
        'username',
        'email',
        'organization_id',
        'email_verified_at',
        'disable_emails',
        'password',
        'timezone',
        'timezone_auto',
        'token',
        'locked',
        'change_password',
        'change_password_sent_at',
        'multi_factor_authentication',
        'admin',
        'attempts',
        'attempt_timer',
        'created_by',
        'deleted_at',
        'deleted_by',
    ];

    protected $casts = [
        'disable_emails' => 'boolean',
        'locked' => 'boolean',
        'timezone_auto' => 'boolean',
        'change_password' => 'boolean',
        'change_password_sent_at' => 'datetime',
        'multi_factor_authentication' => 'boolean',
        'admin' => 'boolean',
        'attempt_timer' => 'datetime',
    ];

    protected $hidden = [
        'attempts',
        'attempt_timer',
        'created_by',
        'deleted_by',
    ];

    public static function boot(): void
    {
        parent::boot();
        self::creating(function($model) {
            $model->token = generateCode(8);
        });
    }

    protected static function newFactory(): Factory
    {
        return UserFactory::new();
    }

}
