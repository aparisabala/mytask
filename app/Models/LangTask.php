<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * A task for one month of a learning item. Ticked tasks have done = 1 and the time they were ticked in
 * done_at.
 * Site app: rows belong to one user; query them with owned().
 */
class LangTask extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'lang_tasks';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'lang_id',
        'm',
        'sort',
        'text',
        'done',
        'done_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'lang_id' => 'integer',
        'm' => 'integer',
        'sort' => 'integer',
        'text' => 'string',
        'done' => 'boolean',
        'done_at' => 'string',
    ];
    //vpx_attach
}
