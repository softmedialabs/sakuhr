<?php

namespace App\Support\Extensions;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class NavigationTree
{
    /**
     * Resolve visible navigation groups (up to 3 levels), active states, and searchable leaves.
     *
     * @param  array<string, list<array<string, mixed>>>  $groups
     * @return array{
     *     groups: array<string, list<array<string, mixed>>>,
     *     activeRailKey: ?string,
     *     activeRailItem: ?array<string, mixed>,
     *     searchable: list<array{label: string, path: string, href: string}>
     * }
     */
    public static function resolve(array $groups): array
    {
        $resolvedGroups = [];
        $activeRailKey = null;
        $activeRailItem = null;
        $searchable = [];

        foreach ($groups as $groupName => $items) {
            $visibleItems = [];

            foreach ($items as $item) {
                $resolved = self::resolveItem($item, [], $searchable);

                if ($resolved === null) {
                    continue;
                }

                if ($resolved['is_active'] && $activeRailKey === null) {
                    $activeRailKey = (string) $resolved['key'];
                    $activeRailItem = $resolved;
                }

                $visibleItems[] = $resolved;
            }

            if ($visibleItems !== []) {
                $resolvedGroups[$groupName] = $visibleItems;
            }
        }

        return [
            'groups' => $resolvedGroups,
            'activeRailKey' => $activeRailKey,
            'activeRailItem' => $activeRailItem,
            'searchable' => $searchable,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<string>  $trail
     * @param  list<array{label: string, path: string, href: string}>  $searchable
     * @return ?array<string, mixed>
     */
    protected static function resolveItem(array $item, array $trail, array &$searchable): ?array
    {
        $ability = is_string($item['ability'] ?? null) ? $item['ability'] : null;
        $abilityTarget = $item['ability_target'] ?? null;

        if ($ability !== null) {
            $allowed = $abilityTarget !== null
                ? Gate::allows($ability, $abilityTarget)
                : Gate::allows($ability);

            if (! $allowed) {
                return null;
            }
        }

        $label = (string) ($item['label'] ?? $item['key'] ?? '');
        $currentTrail = [...$trail, $label];
        $children = is_array($item['children'] ?? null) ? $item['children'] : [];

        if ($children !== []) {
            $visibleChildren = [];
            $hasActiveChild = false;

            foreach ($children as $child) {
                if (! is_array($child)) {
                    continue;
                }

                $resolvedChild = self::resolveItem($child, $currentTrail, $searchable);

                if ($resolvedChild === null) {
                    continue;
                }

                if ($resolvedChild['is_active']) {
                    $hasActiveChild = true;
                }

                $visibleChildren[] = $resolvedChild;
            }

            if ($visibleChildren === []) {
                return null;
            }

            $item['children'] = $visibleChildren;
            $item['is_active'] = $hasActiveChild;
            $item['href'] = null;

            return $item;
        }

        $routeName = is_string($item['route'] ?? null) ? $item['route'] : null;

        if (! $routeName || ! Route::has($routeName)) {
            return null;
        }

        $activePattern = is_string($item['active'] ?? null) ? $item['active'] : $routeName;
        $href = route($routeName);

        $item['children'] = [];
        $item['href'] = $href;
        $item['is_active'] = request()->routeIs($activePattern);

        $searchable[] = [
            'label' => $label,
            'path' => implode(' / ', $currentTrail),
            'href' => $href,
        ];

        return $item;
    }
}
