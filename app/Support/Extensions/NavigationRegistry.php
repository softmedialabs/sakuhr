<?php

namespace App\Support\Extensions;

use InvalidArgumentException;

class NavigationRegistry
{
    /** @var array<string, array<string, array<string, mixed>>> */
    protected array $groups = [];

    /**
     * Register or replace a navigation item within a group by its key.
     *
     * @param  array<string, mixed>  $item
     */
    public function register(string $group, array $item): void
    {
        $key = $item['key'] ?? null;

        if (! is_string($key) || $key === '') {
            throw new InvalidArgumentException('Navigation item must include a non-empty string key.');
        }

        $item['order'] ??= 100;

        $this->groups[$group][$key] = $item;
    }

    /**
     * Return all registered navigation groups with items (and nested children) sorted ascending by order.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function all(): array
    {
        $sorted = [];

        foreach ($this->groups as $group => $items) {
            $sorted[$group] = $this->sortItems(array_values($items));
        }

        return $sorted;
    }

    /**
     * Recursively sort navigation items and any nested children by ascending order.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    protected function sortItems(array $items): array
    {
        foreach ($items as &$item) {
            $children = $item['children'] ?? null;

            if (is_array($children) && $children !== []) {
                /** @var list<array<string, mixed>> $childList */
                $childList = array_values(array_filter($children, 'is_array'));
                $item['children'] = $this->sortItems($childList);
            }
        }

        unset($item);

        usort($items, fn (array $a, array $b): int => ($a['order'] ?? 100) <=> ($b['order'] ?? 100));

        return $items;
    }
}
