<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'eyebrow',
    'title',
    'description',
    'cta_text',
    'cta_url',
    'image_path',
    'image_alt',
    'width',
    'height',
    'variants',
    'shade',
    'position',
    'is_visible',
])]
class HeroSlide extends Model
{
    use Concerns\LogsActivity, HasFactory, SoftDeletes;

    /**
     * @param  Builder<HeroSlide>  $query
     * @return Builder<HeroSlide>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    /**
     * @param  Builder<HeroSlide>  $query
     * @return Builder<HeroSlide>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    protected static function booted(): void
    {
        static::creating(function (HeroSlide $slide): void {
            if (! isset($slide->position) || $slide->position === 0) {
                $slide->position = ((int) static::withTrashed()->max('position')) + 1;
            }
        });

        static::saving(function (HeroSlide $slide): void {
            if ($slide->isDirty('variants')) {
                return;
            }

            if ($slide->isDirty('image_path')) {
                $slide->variants = null;
                $slide->width = null;
                $slide->height = null;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'variants' => 'array',
            'width' => 'integer',
            'height' => 'integer',
            'shade' => 'float',
            'position' => 'integer',
        ];
    }

    public function imageUrl(): ?string
    {
        return media($this->image_path);
    }

    public function variantSrcset(): ?string
    {
        return Media::srcset($this->variants['fallback'] ?? null);
    }

    /**
     * @return array<string, string>
     */
    public function sourceSrcsets(): array
    {
        $srcsets = [];

        foreach ($this->variants['sources'] ?? [] as $type => $candidates) {
            $srcset = Media::srcset($candidates);

            if ($srcset !== null) {
                $srcsets[$type] = $srcset;
            }
        }

        return $srcsets;
    }

    public function safeCtaUrl(): string
    {
        $url = trim((string) ($this->cta_url ?? ''));

        if ($url === '') {
            return '#about';
        }

        $isInternalPath = str_starts_with($url, '/') && ! str_starts_with($url, '//');

        if ($isInternalPath) {
            return url($url);
        }

        if (str_starts_with($url, '#') || str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return '#about';
    }
}
