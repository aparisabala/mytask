<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * Something the user is learning, on a curve of `months` months from `start` (YYYY-MM), measured in `unit`.
 * Site app: rows belong to one user; query them with owned().
 */
class Language extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'languages';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'name',
        'native',
        'level_system',
        'start',
        'months',
        'unit',
        'daily_min',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'name' => 'string',
        'native' => 'string',
        'level_system' => 'string',
        'start' => 'string',
        'months' => 'integer',
        'unit' => 'string',
        'daily_min' => 'integer',
    ];
    //vpx_attach
}
