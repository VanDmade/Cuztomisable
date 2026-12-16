<?php

namespace VanDmade\Cuztomisable\Models\Push;

use Illuminate\Database\Eloquent\Model;
use VanDmade\Cuztomisable\Concerns\StoresDatesInUtc;

/**
 * A kind of push notification a user's turned on or off. No row means they've left it at the type's default.
 */
class Preference extends Model
{

    use StoresDatesInUtc;

    protected $table = 'push_preferences';

    protected $fillable = [
        'user_id',
        'type',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];

}
