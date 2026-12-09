<?php

namespace App\Models;

use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A menu entry pointing to exactly one target: a page, a whitelisted public route, or a safe URL.
 */
#[Fillable(['menu_id', 'parent_id', 'label', 'url', 'route_name', 'page_id', 'target', 'sort_order', 'is_active'])]
class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory;

    public const TYPE_PAGE = 'page';

    public const TYPE_ROUTE = 'route';

    public const TYPE_URL = 'url';

    /**
     * @var array<string, string>
     */
    public const TARGETS = ['_self' => 'Tab yang sama', '_blank' => 'Tab baru'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function linkType(): string
    {
        return match (true) {
            $this->page_id !== null => self::TYPE_PAGE,
            $this->route_name !== null => self::TYPE_ROUTE,
            default => self::TYPE_URL,
        };
    }

    /**
     * @return BelongsTo<Menu, $this>
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /**
     * @return BelongsTo<MenuItem, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
