<?php

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id', 'sku', 'color', 'size', 'price', 'is_active',
    ];

    protected static function booted()
    {
        static::creating(function (ProductVariant $variant) {
            if (empty($variant->sku)) {
                $variant->sku = static::generateUniqueSku($variant);
            }
        });
    }

    public static function generateUniqueSku(self $variant): string
    {
        $base = Str::upper(Str::substr($variant->product->slug, 0, 6));

        $color = $variant->color ? Str::upper(Str::substr($variant->color, 0, 3)) : 'NA';
        $size  = $variant->size ? Str::upper(Str::substr($variant->size, 0, 3)) : 'NA';

        $sku = "{$base}-{$color}-{$size}";
        $original = $sku;
        $i = 1;

        while (static::where('sku', $sku)->exists()) {
            $sku = $original . '-' . $i++;
        }

        return $sku;
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function inventory()
    {
        return $this->hasOne(Inventory::class, 'product_variant_id');
    }
}
