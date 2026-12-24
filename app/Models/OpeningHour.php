<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['day_of_week', 'is_open', 'opens_at', 'closes_at'])]
class OpeningHour extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
        ];
    }
}
