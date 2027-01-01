<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'slug', 'description', 'image', 'color'];

    /** Couleur choisie par l'admin, sinon une teinte différente par catégorie. */
    public function getThemeColorAttribute(): string
    {
        $palette = ['#7c3aed', '#db2777', '#0369a1', '#0f766e', '#b45309', '#4d7c0f', '#be123c', '#4338ca'];

        return preg_match('/^#[0-9a-fA-F]{6}$/', (string) $this->color) ? $this->color : $palette[(int) $this->id % count($palette)];
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}