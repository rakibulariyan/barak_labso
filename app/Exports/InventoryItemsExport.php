<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class InventoryItemsExport implements FromArray, ShouldAutoSize, WithTitle
{
    public function __construct(private readonly Collection $items) {}

    public function array(): array
    {
        $rows = [[
            'Item Code', 'Item Name', 'Category', 'Packaging Unit', 'Available Stock',
            'Minimum Stock', 'Maximum Stock', 'Stock Health', 'Item Status',
        ]];

        foreach ($this->items as $item) {
            $stock = (int) $item->stock;
            $health = $stock === 0 ? 'Out of Stock'
                : ((int) $item->minimum_stock > 0 && $stock <= (int) $item->minimum_stock ? 'Low Stock'
                : ((int) $item->maximum_stock > 0 && $stock > (int) $item->maximum_stock ? 'Overstock' : 'In Stock'));
            $rows[] = [$item->item_code, $item->name, $item->category?->name, $item->unit, $stock,
                $item->minimum_stock, (int) $item->maximum_stock === 0 ? 'Unlimited' : $item->maximum_stock,
                $health, $item->is_active ? 'Active' : 'Inactive'];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Inventory Items';
    }
}
