<?php

namespace App\Models;

use App\Enums\BoardType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['key', 'name', 'type', 'columns', 'is_system', 'sort_order'])]
class Board extends Model
{
    protected function casts(): array
    {
        return [
            'type' => BoardType::class,
            'columns' => 'array',
            'is_system' => 'boolean',
        ];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function portfolios(): HasMany
    {
        return $this->hasMany(Portfolio::class);
    }

    public function getRouteKeyName(): string
    {
        return 'key';
    }
}
