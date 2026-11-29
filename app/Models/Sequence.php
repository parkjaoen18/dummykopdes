<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Penomoran berurutan aman-konkurensi (nomor nota). Panggil di dalam DB::transaction. */
class Sequence extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    public static function next(string $key): int
    {
        DB::table('sequences')->insertOrIgnore(['key' => $key, 'value' => 0]);
        $row = DB::table('sequences')->where('key', $key)->lockForUpdate()->first();
        $next = ((int) $row->value) + 1;
        DB::table('sequences')->where('key', $key)->update(['value' => $next]);

        return $next;
    }
}
