<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'stock',
        'image',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'status' => 'boolean',
        ];
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->image
                ? asset('storage/' . $this->image)
                : asset('images/default-product.png')
        );
    }
    public function getImageUrlAttribute(): string
{
    if (! $this->image) {
        return asset('images/default-product.png');
    }

    if (
        str_starts_with($this->image, 'http://')
        || str_starts_with($this->image, 'https://')
    ) {
        return $this->image;
    }

    return asset('storage/' . $this->image);
}
}