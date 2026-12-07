<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    protected $fillable = ['name', 'fee', 'eta', 'is_active', 'position'];
    protected $casts = ['is_active' => 'boolean', 'fee' => 'integer', 'position' => 'integer'];

    public function scopeActive($q)  { return $q->where('is_active', true); }
    public function scopeOrdered($q) { return $q->orderBy('position')->orderBy('name'); }

    public function getFormattedFeeAttribute(): string
    {
        return $this->fee > 0 ? number_format($this->fee, 0, ',', ' ') . ' FCFA' : 'Gratuite';
    }
}
