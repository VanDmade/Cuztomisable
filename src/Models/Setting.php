<?php

namespace VanDmade\Cuztomisable\Models;

use Illuminate\Database\Eloquent\Model;
use VanDmade\Cuztomisable\Concerns\StoresDatesInUtc;

/**
 * An admin-editable key/value setting.
 */
class Setting extends Model
{

    use StoresDatesInUtc;

    protected $table = 'settings';

    protected $fillable = [
        'key',
        'value',
    ];

}
