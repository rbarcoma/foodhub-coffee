<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['name','price','cost','status'];

    public function requirements()
    {
        return $this->hasMany(ProductRequirement::class);
    }

    // computed attributes
    public function getProfitAttribute()
    {
        return round($this->price - $this->cost, 2);
    }

    public function getProfitMarginAttribute()
    {
        if ($this->price == 0) return 0;
        return round((($this->price - $this->cost) / $this->price) * 100, 2);
    }

    // Determine availability based on requirements and inventory_item stock
    public function refreshAvailability()
    {
        // If discontinued, keep discontinued
        if ($this->status === 'Discontinued') {
            return $this->save();
        }

        foreach ($this->requirements as $req) {
            $item = $req->inventoryItem;
            if (!$item || ($item->total_stock < $req->quantity_used)) {
                $this->status = 'Unavailable';
                return $this->save();
            }
        }

        // if all requirements have enough stock => Available
        $this->status = 'Available';
        return $this->save();
    }
}
