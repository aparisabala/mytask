<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * Money moved from one of the user's accounts to another.
 * Site app: rows belong to one user; query them with owned().
 */
class Transfer extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'transfers';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'd',
        'from_id',
        'to_id',
        'amount',
        'note',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'd' => 'string',
        'from_id' => 'integer',
        'to_id' => 'integer',
        'amount' => 'float',
        'note' => 'string',
    ];
    //vpx_attach
}
