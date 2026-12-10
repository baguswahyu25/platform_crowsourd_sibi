<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InitialValidationAttempt extends Model
{
    protected $fillable = ['user_id', 'dataset_id', 'category_id', 'sign_label', 'status', 'indicators', 'failure_reasons'];

    protected function casts(): array
    {
        return ['indicators' => 'array', 'failure_reasons' => 'array'];
    }
}
