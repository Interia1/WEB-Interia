<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;

class Product extends Model
{
    public const SALES_UNITS = ['ks', 'm', 'm²', 'kg', 'l', 'bal.'];

    public const VAT_RATE_PERCENT = 23;

    public const FILE_GROUPS = [
        'gallery' => 'Fotogaléria produktu',
        'docs' => 'Dokumentácia',
        'assembly' => 'Montážny návod',
        'safety' => 'Bezpečnostný list',
        'model' => 'Model',
    ];

    protected $hidden = ['file_groups'];

    /** @use HasFactory<ProductFactory> */
    use HasFactory, Searchable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'sku',
        'minimum_order_quantity',
        'sales_unit',
        'order_increment',
        'category',
        'category_label',
        'price',
        'surcharge_name',
        'surcharge_net',
        'currency',
        'availability',
        'short_description',
        'description',
        'image_path',
        'is_featured',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'file_groups' => 'array',
            'surcharge_net' => 'decimal:2',
            'minimum_order_quantity' => 'integer',
            'order_increment' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function priceWithVat(): float
    {
        return self::withVat((float) $this->price);
    }

    public function visibleFileGroups(): array
    {
        return array_filter($this->file_groups ?? [], fn ($group) => $group['visible'] && $group['files']);
    }

    public function previewPartnerPrice(): float
    {
        return round((float) $this->price * 0.9, 2);
    }

    public function previewPartnerPriceWithVat(): float
    {
        return self::withVat($this->previewPartnerPrice());
    }

    public function previewPartnerDiscountPercent(): ?float
    {
        $regular = $this->priceWithVat();

        return $regular > 0 ? round(100 * ($regular - $this->previewPartnerPriceWithVat()) / $regular, 2) : null;
    }

    public function surchargeWithVat(): ?float
    {
        return $this->surcharge_net === null ? null : self::withVat((float) $this->surcharge_net);
    }

    private static function withVat(float $amount): float
    {
        return round($amount * (1 + self::VAT_RATE_PERCENT / 100), 2);
    }

    /**
     * Get the data that should be indexed for catalog search.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return $this->only([
            'name',
            'slug',
            'category',
            'category_label',
            'short_description',
            'description',
            'availability',
            'price',
            'is_featured',
        ]);
    }

    /**
     * Use slug route binding for product detail URLs.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function parameterValues(): HasMany
    {
        return $this->hasMany(ProductParameterValue::class);
    }
}
