<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * Money the user owes. Its balance is the principal plus additions and unpaid interest, less payments (rows in
 * loan_moves).
 * Site app: rows belong to one user; query them with owned().
 */
class Loan extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'loans';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'lender',
        'principal',
        'rate',
        'opened',
        'account_id',
        'relationship',
        'notes',
        'compounds',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'lender' => 'string',
        'principal' => 'float',
        'rate' => 'float',
        'opened' => 'string',
        'account_id' => 'integer',
        'relationship' => 'string',
        'notes' => 'string',
        'compounds' => 'boolean',
    ];
    //vpx_attach
}
