<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * A job or client application and where it stands (status, see config/site.php job_statuses).
 * Site app: rows belong to one user; query them with owned().
 */
class JobApplication extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'job_applications';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'd',
        'company',
        'role',
        'channel',
        'status',
        'rate',
        'next_step',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'd' => 'string',
        'company' => 'string',
        'role' => 'string',
        'channel' => 'string',
        'status' => 'string',
        'rate' => 'float',
        'next_step' => 'string',
    ];
    //vpx_attach
}
