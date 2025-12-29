<?php

namespace App\Imports;

use App\Models\Unit;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UnitImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        // 1. Validation: Skip if the Name already exists
        if (Unit::where('name', $row['name'])->exists()) {
            return null; 
        }

        // 2. Create the Unit
        // Expects columns 'id' (ignored) and 'name'
        return new Unit([
            'id'   => $row['id'],
            'name'   => $row['name'], // Defaulting code to name if not provided separately
            'status' => 1, // Default active
        ]);
    }
}