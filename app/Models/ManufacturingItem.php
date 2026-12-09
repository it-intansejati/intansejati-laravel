<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use Database\Factories\ManufacturingItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['section_id', 'title', 'slug', 'description', 'status', 'sort_order'])]
class ManufacturingItem extends Model
{
    /** @use HasFactory<ManufacturingItemFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PublicationStatus::class,
            'sort_order' => 'integer',
        ];
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', PublicationStatus::Published);
    }

    /**
     * @return BelongsTo<ManufacturingSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(ManufacturingSection::class, 'section_id');
    }

    /**
     * @return BelongsToMany<Media, $this>
     */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'manufacturing_item_media')
            ->withPivot(['caption', 'sort_order'])
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }
}
