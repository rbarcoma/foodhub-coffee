<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductHistoryLog extends Model
{
    protected $fillable = [
        'product_id',
        'product_name',
        'action_type',
        'reason',
        'user_id',
        'requirements',
    ];

    protected $casts = [
        'requirements' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

}
