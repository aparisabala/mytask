<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\OwnedBySiteUser;
use App\Support\Site\Owner;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
//vpx_imports
//crudDone

/**
 * One of a site user's key/value settings: plan start, money rules, reminder address, their own income and
 * cost types, and so on. The table's key is (user_id, k), so rows are written with put() and read through
 * App\Services\Site\Settings, which caches them for the request (and backs the setting() helper).
 */
class Setting extends Model
{
    use BaseTrait;
    use OwnedBySiteUser;

    protected $table = 'settings';

    protected $primaryKey = 'k';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'k',
        'v',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'k' => 'string',
        'v' => 'string',
    ];
    //vpx_attach


    /** Saves one setting of the current owner, adding it or replacing its value. */
    public static function put(string $key, string $value): void
    {
        static::query()->upsert([['user_id' => Owner::id(), 'k' => $key, 'v' => $value]], ['user_id', 'k'], ['v']);
    }
}
