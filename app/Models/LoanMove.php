<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * A record on a debt: a payment (with its interest part) or an addition to the balance. auto = 1 marks unpaid
 * interest added at month end.
 * Site app: rows belong to one user; query them with owned().
 */
class LoanMove extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'loan_moves';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'loan_id',
        'd',
        'kind',
        'amount',
        'interest',
        'note',
        'auto',
        'account_id',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'loan_id' => 'integer',
        'd' => 'string',
        'kind' => 'string',
        'amount' => 'float',
        'interest' => 'float',
        'note' => 'string',
        'auto' => 'boolean',
        'account_id' => 'integer',
    ];
    //vpx_attach
}
