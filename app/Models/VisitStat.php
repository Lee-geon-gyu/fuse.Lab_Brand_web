<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['date', 'visitors', 'page_views'])]
class VisitStat extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    protected $primaryKey = 'date';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;
}
