<?php

namespace App\Models;

use Database\Factories\MenuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Navigation menu. One menu per location (D49). No soft delete (P2); deleting a menu cascades its items.
 */
#[Fillable(['name', 'slug', 'location', 'status'])]
class Menu extends Model
{
    /** @use HasFactory<MenuFactory> */
    use HasFactory;

    /**
     * Default locations (O13 default: header, footer).
     *
     * @var array<string, string>
     */
    public const LOCATIONS = [
        'header' => 'Header (navigasi utama)',
        'footer' => 'Footer',
    ];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [self::STATUS_ACTIVE => 'Aktif', self::STATUS_INACTIVE => 'Nonaktif'];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function rootItems(): HasMany
    {
        return $this->items()->whereNull('parent_id');
    }
}
