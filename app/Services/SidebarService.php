<?php

namespace App\Services;

use App\Models\Module;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class SidebarService
{
    public static function getMenuTree(): array
    {
        $user = Auth::user();
        if (!$user) {
            return [];
        }

        $modules = Module::with(['menuItems' => function($query) {
            $query->whereNull('parent_id')->orderBy('sort_order');
        }, 'menuItems.children' => function($query) {
            $query->orderBy('sort_order');
        }])
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->get();

        $tree = [];

        foreach ($modules as $module) {
            $allowedMenuItems = [];
            
            foreach ($module->menuItems as $item) {
                // Check parent permission
                if ($item->permission_slug && !$user->hasPermission($item->permission_slug)) {
                    continue;
                }

                // Check children permissions
                $allowedChildren = [];
                if ($item->children && $item->children->isNotEmpty()) {
                    foreach ($item->children as $child) {
                        if ($child->permission_slug && !$user->hasPermission($child->permission_slug)) {
                            continue;
                        }
                        
                        $childRoute = '#';
                        if ($child->route_name) {
                            try {
                                $childRoute = route($child->route_name);
                            } catch (\Exception $e) {
                                $childRoute = '#';
                            }
                        }

                        $allowedChildren[] = [
                            'label' => $child->label,
                            'route' => $childRoute,
                            'route_name' => $child->route_name,
                            'icon' => $child->icon ?? 'far fa-circle',
                        ];
                    }
                }

                // If parent has submenus but all were filtered out, and it has no route itself, skip
                if (empty($allowedChildren) && $item->children && $item->children->isNotEmpty() && !$item->route_name) {
                    continue;
                }

                $parentRoute = '#';
                if ($item->route_name) {
                    try {
                        $parentRoute = route($item->route_name);
                    } catch (\Exception $e) {
                        $parentRoute = '#';
                    }
                }

                $allowedMenuItems[] = [
                    'label' => $item->label,
                    'route' => $parentRoute,
                    'route_name' => $item->route_name,
                    'icon' => $item->icon ?? 'far fa-circle',
                    'children' => $allowedChildren
                ];
            }

            // Only add module section if it contains at least one allowed item
            if (!empty($allowedMenuItems)) {
                $tree[] = [
                    'name' => $module->name,
                    'icon' => $module->icon,
                    'items' => $allowedMenuItems
                ];
            }
        }

        return $tree;
    }
}
