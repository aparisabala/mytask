<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * A site user's review of one plan month: a note and a mood from 1 to 5. One row per user and month (the
 * table's key is user_id + m), so it is saved with upsert.
 * Site app: rows belong to one user; query them with owned().
 */
class Review extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'reviews';

    protected $primaryKey = 'm';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'm',
        'note',
        'mood',
        'updated_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'm' => 'integer',
        'note' => 'string',
        'mood' => 'integer',
        'updated_at' => 'string',
    ];
    //vpx_attach
}
