<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * One income or cost (kind "income" / "expense") on a date, of a type (category), optionally into or out of
 * one of the user's accounts.
 * Site app: rows belong to one user; query them with owned().
 */
class Entry extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'entries';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'd',
        'kind',
        'category',
        'amount',
        'note',
        'account_id',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'd' => 'string',
        'kind' => 'string',
        'category' => 'string',
        'amount' => 'float',
        'note' => 'string',
        'account_id' => 'integer',
    ];
    //vpx_attach
}
