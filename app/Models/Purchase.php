<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};
class Purchase extends Model
{
    protected $fillable = ['supplier_id','user_id','number','status','total','purchase_date','received_at'];
    protected function casts(): array { return ['total'=>'decimal:2','purchase_date'=>'datetime','received_at'=>'datetime']; }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(PurchaseItem::class); }
}
