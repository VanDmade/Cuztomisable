<?php

namespace VanDmade\Cuztomisable\Models\Push;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use VanDmade\Cuztomisable\Concerns\StoresDatesInUtc;

/**
 * A phone a user gets push notifications on.
 */
class Device extends Model
{

    use StoresDatesInUtc;

    protected $table = 'push_devices';

    protected $fillable = [
        'user_id',
        'token',
        'platform',
        'last_seen_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];

    // Anyone with the token can send to the phone
    protected $hidden = [
        'token',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

}
