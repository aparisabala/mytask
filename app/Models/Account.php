<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * A bank, mobile money or cash account. Its balance is the latest row in account_balances plus what moved
 * since (see App\Services\Site\Accounts).
 * Site app: rows belong to one user; query them with owned().
 */
class Account extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'accounts';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'name',
        'kind',
        'sort',
        'active',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'name' => 'string',
        'kind' => 'string',
        'sort' => 'integer',
        'active' => 'boolean',
    ];
    //vpx_attach
}
