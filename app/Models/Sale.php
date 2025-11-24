<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_code',
        'user_id',
        'total_products',
        'total_amount',
        'total_cost',
        'profit',
        'sale_date',
        'sale_time',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }
}
