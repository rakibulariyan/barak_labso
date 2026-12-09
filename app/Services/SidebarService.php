<?php

namespace App\Services;

use App\Models\Module;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class SidebarService
{
    /**
     * Build the permission-filtered, content-aware sidebar navigation tree.
     *
     * @return array
     */
    public static function getMenuTree(): array
    {
        $user = Auth::user();
        if (!$user) {
            return [];
        }

        $isCcUser = $user->isCollectionCentreUser();
        $ccModules = ['dashboard', 'front_desk', 'lab_operations', 'billing', 'reports_analytics', 'my_portal'];
        $ccHiddenRoutes = ['results.entry', 'reports.verification', 'results.edit', 'reports.review', 'reports.approve', 'reports.reject'];

        $modules = Module::with(['menuItems' => function ($query) {
            $query->where('is_active', true)->whereNull('parent_id')->orderBy('sort_order');
        }, 'menuItems.children' => function ($query) {
            $query->where('is_active', true)->orderBy('sort_order');
        }])
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->get();

        $tree = [];

        foreach ($modules as $module) {
            if ($isCcUser && !in_array($module->slug, $ccModules, true)) continue;
            $allowedItems = [];
            $hasActiveDescendant = false;

            // Standalone modules that should render as a direct single link without collapse chevron
            $isStandaloneModule = in_array($module->slug, ['dashboard', 'audit_logs'], true);

            foreach ($module->menuItems as $item) {
                // Check direct item permission
                if (!$isCcUser && $item->permission_slug && !$user->hasPermission($item->permission_slug)) {
                    continue;
                }

                // Check sub-children permissions if any exist
                $allowedChildren = [];
                $childIsActive = false;

                if ($item->children && $item->children->isNotEmpty()) {
                    foreach ($item->children as $child) {
                        if ($isCcUser && in_array($child->route_name, $ccHiddenRoutes, true)) continue;
                        if (!$isCcUser && $child->permission_slug && !$user->hasPermission($child->permission_slug)) {
                            continue;
                        }

                        if (!$child->route_name || !Route::has($child->route_name)) {
                            continue;
                        }
                        try {
                            $childRoute = route($child->route_name);
                        } catch (\Throwable $e) {
                            continue;
                        }

                        $isCurrentChildActive = $child->route_name && (
                            request()->routeIs($child->route_name . '*')
                            || ($child->route_name === 'inventory.suppliers.index' && request()->routeIs('inventory.suppliers.*'))
                        );
                        if ($isCurrentChildActive) {
                            $childIsActive = true;
                            $hasActiveDescendant = true;
                        }

                        $allowedChildren[] = [
                            'id' => $child->id,
                            'label' => $child->label,
                            'route' => $childRoute,
                            'route_name' => $child->route_name,
                            'icon' => $child->icon ?: 'far fa-circle',
                            'is_active' => $isCurrentChildActive,
                        ];
                    }
                }

                // If parent has children defined in DB but none are authorized, skip this parent
                if (empty($allowedChildren) && $item->children && $item->children->isNotEmpty() && !$item->route_name) {
                    continue;
                }

                $itemRoute = '#';
                if ($item->route_name) {
                    if (!Route::has($item->route_name)) {
                        if (empty($allowedChildren)) {
                            continue;
                        }
                    } else {
                        try {
                            $itemRoute = route($item->route_name);
                        } catch (\Throwable $e) {
                            if (empty($allowedChildren)) {
                                continue;
                            }
                            $itemRoute = '#';
                        }
                    }
                } elseif (empty($allowedChildren)) {
                    continue;
                }

                $isCurrentItemActive = $childIsActive || ($item->route_name && request()->routeIs($item->route_name . '*'));
                if ($isCurrentItemActive) {
                    $hasActiveDescendant = true;
                }

                $allowedItems[] = [
                    'id' => $item->id,
                    'label' => $item->label,
                    'route' => $itemRoute,
                    'route_name' => $item->route_name,
                    'icon' => $item->icon ?: 'far fa-circle',
                    'is_active' => $isCurrentItemActive,
                    'children' => $allowedChildren,
                ];
            }

            // If no items authorized for this module, hide the entire parent module
            if (empty($allowedItems)) {
                continue;
            }

            if ($isStandaloneModule && count($allowedItems) === 1) {
                // Standalone single link
                $singleItem = $allowedItems[0];
                $tree[] = [
                    'is_standalone' => true,
                    'label' => $singleItem['label'],
                    'route' => $singleItem['route'],
                    'route_name' => $singleItem['route_name'],
                    'icon' => $singleItem['icon'] ?: $module->icon,
                    'is_active' => $singleItem['is_active'],
                ];
            } else {
                // Collapsible parent navigation section
                $tree[] = [
                    'is_standalone' => false,
                    'name' => $module->name,
                    'slug' => $module->slug,
                    'icon' => $module->icon ?: 'fas fa-folder',
                    'is_active' => $hasActiveDescendant,
                    'items' => $allowedItems,
                ];
            }
        }

        return $tree;
    }
}
