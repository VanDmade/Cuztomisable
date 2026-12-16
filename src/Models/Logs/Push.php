<?php

namespace VanDmade\Cuztomisable\Models\Logs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use VanDmade\Cuztomisable\Concerns\StoresDatesInUtc;

/**
 * A logged push notification - one for each phone it went to.
 */
class Push extends Model
{

    use StoresDatesInUtc;

    public const SENT = 'sent';

    public const DELIVERED = 'delivered';

    public const FAILED = 'failed';

    protected $table = 'push_logs';

    protected $fillable = [
        'user_id',
        'push_device_id',
        'type',
        'title',
        'body',
        'data',
        'status',
        'error',
        'ticket',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

}
