<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\Site\Owner;
use Illuminate\Database\Eloquent\Builder;

/**
 * For the site app's models: every row belongs to one user (its user_id). New rows get the current owner
 * (App\Support\Site\Owner) and owned() limits a query to that owner's rows, so one user can never read or
 * change another user's records.
 */
trait OwnedBySiteUser
{
    /** Fill in user_id on new rows. */
    public static function bootOwnedBySiteUser(): void
    {
        static::creating(function (self $row): void {
            $row->user_id ??= Owner::id();
        });
    }

    /** Only the current owner's rows. */
    public function scopeOwned(Builder $query): Builder
    {
        return $query->where($this->getTable().'.user_id', Owner::id());
    }
}
