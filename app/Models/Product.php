<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};
class Product extends Model
{
    use HasFactory;
    protected $fillable = ['category_id','supplier_id','name','sku','description','price','sale_price','image','stock','minimum_stock','is_active'];
    protected function casts(): array { return ['price'=>'decimal:2','sale_price'=>'decimal:2','stock'=>'integer','minimum_stock'=>'integer','is_active'=>'boolean']; }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function movements(): HasMany { return $this->hasMany(InventoryMovement::class); }
}
