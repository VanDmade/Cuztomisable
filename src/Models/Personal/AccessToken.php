<?php

namespace VanDmade\Cuztomisable\Models\Personal;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use VanDmade\Cuztomisable\Concerns\StoresDatesInUtc;

/**
 * A Sanctum personal access token.
 */
class AccessToken extends Model
{

    use HasFactory, StoresDatesInUtc;

    protected $table = 'personal_access_tokens';

    protected $fillable = [
        'tokenable_type',
        'tokenable_id',
        'name',
        'token',
        'abilities',
        'last_used_at',
        'expires_at',
    ];

    protected $casts = [
        'abilities' => 'array',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected $hidden = [];

    public function tokenable(): BelongsTo
    {
        return $this->morphTo();
    }
}