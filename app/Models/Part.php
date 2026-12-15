<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Part extends Model
{
    protected $fillable = ['part_number', 'description', 'bin', 'qty', 'unit', 'category'];

    protected static function booted(): void
    {
        // Kategori selalu dihitung otomatis dari nama part (deskripsi).
        static::saving(function (Part $part) {
            $part->description = strtoupper(trim((string) $part->description));
            $part->category = static::categorize($part->description);
        });
    }

    public static function categorize(?string $description): string
    {
        $description = strtoupper((string) $description);
        foreach (config('catalog.categories') as $slug => $cat) {
            foreach ($cat['keywords'] as $keyword) {
                if (str_contains($description, $keyword)) {
                    return $slug;
                }
            }
        }
        return 'other';
    }

    public function scopeSearch($query, ?string $term)
    {
        return $query->when($term, fn ($q) => $q->where(
            fn ($w) => $w->where('part_number', 'like', "%{$term}%")
                         ->orWhere('description', 'like', "%{$term}%")
        ));
    }
}
