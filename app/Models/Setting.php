<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan key-value (nilai disimpan sebagai JSON). Default dari config('kopdes.defaults').
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    /** @var array<string,mixed>|null */
    protected static ?array $loaded = null;

    public static function flush(): void
    {
        self::$loaded = null;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$loaded === null) {
            self::$loaded = [];
            foreach (static::query()->get() as $row) {
                self::$loaded[$row->key] = json_decode((string) $row->value, true);
            }
        }
        if (array_key_exists($key, self::$loaded)) {
            return self::$loaded[$key];
        }

        return config("kopdes.defaults.$key", $default);
    }

    public static function put(string $key, mixed $value, ?int $userId = null): void
    {
        static::query()->updateOrInsert(
            ['key' => $key],
            ['value' => json_encode($value), 'updated_by' => $userId, 'updated_at' => now(), 'created_at' => now()]
        );
        self::flush();
    }
}
