<?php

namespace VanDmade\Cuztomisable\Concerns;

use DateTimeInterface;

/**
 * Everything in the database is UTC. A datetime set on the model - "2026-12-03T10:00:00-05:00", or a Carbon in someone's
 * timezone - is turned into UTC before it's stored. Laravel on its own drops the offset (10:00-05:00 is stored as 10:00,
 * five hours out). Only people see local times, when they're shown something.
 *
 * Calendar dates (a 'date' cast - an activity entered for a day, a goal's day) aren't moments and stay as given: a
 * Monday is a Monday wherever you are.
 */
trait StoresDatesInUtc
{

    public function setAttribute($key, $value)
    {
        if ($value !== null && $value !== '' && $this->isDateAttribute($key) && !$this->isCalendarDate($key)
            && ($value instanceof DateTimeInterface || is_string($value))) {
            $value = $this->asDateTime($value)->utc();
        }
        return parent::setAttribute($key, $value);
    }

    protected function isCalendarDate(string $key): bool
    {
        $cast = $this->getCasts()[$key] ?? null;
        return is_string($cast) && preg_match('/^(immutable_)?date(:|$)/', $cast) === 1;
    }

}
