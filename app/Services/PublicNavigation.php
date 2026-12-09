<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Support\PublicRoutes;
use Illuminate\Support\Collection;

/**
 * Resolves the active menu of a location into renderable links (D50-D53).
 * Hidden items, unpublished pages and public routes that do not exist are skipped.
 */
class PublicNavigation
{
    /**
     * @return list<array{label: string, url: string, target: string, active: bool, children: list<array{label: string, url: string, target: string, active: bool}>}>
     */
    public function menu(string $location): array
    {
        $menu = Menu::query()->where('location', $location)->where('status', Menu::STATUS_ACTIVE)->first();
        if ($menu === null) {
            return [];
        }

        $items = $menu->items()->where('is_active', true)->get();
        $publishedPages = Page::query()->published()->whereIn('id', $items->pluck('page_id')->filter())->pluck('slug', 'id');
        $current = rtrim(url()->current(), '/');

        $links = [];
        foreach ($items->whereNull('parent_id') as $item) {
            $link = $this->resolve($item, $publishedPages, $current);
            if ($link === null) {
                continue;
            }

            $children = [];
            foreach ($items->where('parent_id', $item->id) as $child) {
                $childLink = $this->resolve($child, $publishedPages, $current);
                if ($childLink !== null) {
                    $children[] = $childLink;
                }
            }

            $links[] = [...$link, 'children' => $children];
        }

        return $links;
    }

    /**
     * @param  Collection<int, string>  $publishedPages
     * @return array{label: string, url: string, target: string, active: bool}|null
     */
    private function resolve(MenuItem $item, Collection $publishedPages, string $current): ?array
    {
        $url = match ($item->linkType()) {
            MenuItem::TYPE_PAGE => $publishedPages->has($item->page_id) ? route('page.show', $publishedPages[$item->page_id]) : null,
            MenuItem::TYPE_ROUTE => PublicRoutes::urlFor((string) $item->route_name),
            default => $item->url,
        };

        if ($url === null || $url === '') {
            return null;
        }

        return [
            'label' => $item->label,
            'url' => $url,
            'target' => $item->target === '_blank' ? '_blank' : '_self',
            'active' => rtrim($url, '/') === $current,
        ];
    }
}
