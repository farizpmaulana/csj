<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable([
    'brand_id',
    'slug',
    'name',
    'subtitle',
    'seo_title',
    'excerpt',
    'description',
    'card_image',
    'card_alt',
    'card_label',
    'whatsapp_message',
    'position',
    'is_visible',
    'is_showcase',
    'showcase_position',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use Concerns\LogsActivity, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'is_showcase' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<ProductSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(ProductSection::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('name');
    }

    /**
     * A ready to use wa.me link for this product's enquiry.
     */
    protected function whatsappLink(): Attribute
    {
        return Attribute::get(fn (): ?string => wa_link($this->whatsapp_message));
    }

    /**
     * The public address of this product, which is scoped by its brand.
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => route('products.show', [
            'brand' => $this->brand->slug,
            'product' => $this->slug,
        ]));
    }

    /**
     * @return HasOne<ShowcaseProduct, $this>
     */
    public function showcaseItem(): HasOne
    {
        return $this->hasOne(ShowcaseProduct::class);
    }

    /**
     * Create a hidden copy of this product along with its gallery images and specification sections.
     */
    public function duplicateWithRelations(): self
    {
        return DB::transaction(function (): self {
            $this->loadMissing(['images', 'sections.rows']);

            $copy = $this->replicate(['is_showcase', 'showcase_position']);
            $copy->name = Str::limit($this->name, 240, '').' (Copy)';
            $copy->slug = static::generateUniqueCopySlug($this->slug);
            $copy->is_visible = false;
            $copy->is_showcase = false;
            $copy->showcase_position = 0;
            $copy->position = ((int) static::withTrashed()->max('position')) + 1;
            $copy->save();

            foreach ($this->images as $image) {
                $copy->images()->create([
                    'path' => $image->path,
                    'alt' => $image->alt,
                    'position' => $image->position,
                ]);
            }

            foreach ($this->sections as $section) {
                $clonedSection = $copy->sections()->create([
                    'title' => $section->title,
                    'type' => $section->type,
                    'position' => $section->position,
                ]);

                foreach ($section->rows as $row) {
                    $clonedSection->rows()->create([
                        'label' => $row->label,
                        'value' => $row->value,
                        'position' => $row->position,
                    ]);
                }
            }

            return $copy;
        });
    }

    protected static function generateUniqueCopySlug(string $sourceSlug): string
    {
        $base = Str::limit($sourceSlug, 235, '').'-copy';
        $candidate = $base;
        $counter = 2;

        while (static::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = "{$base}-{$counter}";
            $counter++;
        }

        return $candidate;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
