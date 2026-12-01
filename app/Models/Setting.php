<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    /** 설정값 읽기. 요청 안에서 한 번만 조회함 */
    public static function get(string $key, mixed $default = null): mixed
    {
        return once(fn () => static::query()->pluck('value', 'key')->all())[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
