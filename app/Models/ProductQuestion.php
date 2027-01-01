<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Question d'un client sur un produit, avec la réponse du vendeur. */
class ProductQuestion extends Model
{
    protected $fillable = ['product_id', 'user_id', 'question', 'answer', 'answered_by', 'answered_at', 'is_hidden'];
    protected $casts = ['answered_at' => 'datetime', 'is_hidden' => 'boolean'];

    public function product()  { return $this->belongsTo(Product::class)->withTrashed(); }
    public function user()     { return $this->belongsTo(User::class); }
    public function answerer() { return $this->belongsTo(User::class, 'answered_by'); }

    public function scopeVisible($q) { return $q->where('is_hidden', false); }
}
