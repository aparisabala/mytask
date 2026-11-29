<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * Money the user lent to someone, expected back on `due`. returned_on / returned_amount are set when it comes
 * back.
 * Site app: rows belong to one user; query them with owned().
 */
class Lending extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'lendings';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'borrower',
        'amount',
        'rate',
        'lent_on',
        'due',
        'account_id',
        'note',
        'returned_on',
        'returned_amount',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'borrower' => 'string',
        'amount' => 'float',
        'rate' => 'float',
        'lent_on' => 'string',
        'due' => 'string',
        'account_id' => 'integer',
        'note' => 'string',
        'returned_on' => 'string',
        'returned_amount' => 'float',
    ];
    //vpx_attach
}
