<?php

namespace App\Imports;

use App\Models\Brand;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Str;

class BrandImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        // 1. Validation: Skip if the exact Name already exists
        if (Brand::where('name', $row['name'])->exists()) {
            return null; 
        }

        // 2. Generate initial slug
        $originalSlug = Str::slug($row['name']);
        $slug = $originalSlug;
        $count = 1;

        // 3. Unique Slug Check: Loop until a unique slug is found
        while (Brand::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        // 4. Create the Brand
        return new Brand([
            'name'   => $row['name'],
            'slug'   => $slug,
            'status' => 1, // Default active
        ]);
    }
}