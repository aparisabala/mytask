<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * Time spent on one learning item on a date, with how many units (words, lessons, ...) were learnt.
 * Site app: rows belong to one user; query them with owned().
 */
class StudyLog extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'study_log';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'lang_id',
        'd',
        'minutes',
        'words',
        'skill',
        'note',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'lang_id' => 'integer',
        'd' => 'string',
        'minutes' => 'integer',
        'words' => 'integer',
        'skill' => 'string',
        'note' => 'string',
    ];
    //vpx_attach
}
