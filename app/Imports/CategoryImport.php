<?php

namespace App\Imports;

use App\Models\Category;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Str;

class CategoryImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        // 1. Find the parent ID if a parent_name is provided
        $parentId = null;
        if (!empty($row['parent_name'])) {
            $parent = Category::where('name', $row['parent_name'])->first();
            if ($parent) {
                $parentId = $parent->id;
            }
        }

        // 2. Create the category
        return new Category([
            'name'      => $row['name'],
            'slug'      => Str::slug($row['name']),
            'parent_id' => $parentId,
            'status'    => 1, // Default Active
        ]);
    }
}