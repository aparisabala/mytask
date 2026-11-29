<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * A stage of a learning curve: months from_m to to_m, with a goal, a target count (words) and an exam.
 * Site app: rows belong to one user; query them with owned().
 */
class LangStage extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'lang_stages';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'lang_id',
        'from_m',
        'to_m',
        'name',
        'goal',
        'words',
        'exam',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'lang_id' => 'integer',
        'from_m' => 'integer',
        'to_m' => 'integer',
        'name' => 'string',
        'goal' => 'string',
        'words' => 'integer',
        'exam' => 'string',
    ];
    //vpx_attach
}
