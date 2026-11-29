<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * A payment date to remember (once, monthly or yearly), optionally for one of the user's debts. Paid dates are
 * in payment_done.
 * Site app: rows belong to one user; query them with owned().
 */
class Payment extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'payments';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'title',
        'amount',
        'due',
        'repeat_kind',
        'remind_days',
        'loan_id',
        'note',
        'active',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'title' => 'string',
        'amount' => 'float',
        'due' => 'string',
        'repeat_kind' => 'string',
        'remind_days' => 'integer',
        'loan_id' => 'integer',
        'note' => 'string',
        'active' => 'boolean',
    ];
    //vpx_attach
}
