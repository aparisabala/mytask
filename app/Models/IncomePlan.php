<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * A line of the income plan: fixed (every month from_month to to_month), extra (one month) or future income.
 * Site app: rows belong to one user; query them with owned().
 */
class IncomePlan extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'income_plan';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'kind',
        'source',
        'category',
        'amount',
        'from_month',
        'to_month',
        'note',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'kind' => 'string',
        'source' => 'string',
        'category' => 'string',
        'amount' => 'float',
        'from_month' => 'string',
        'to_month' => 'string',
        'note' => 'string',
    ];
    //vpx_attach
}
