<?php

namespace App\Imports;

use App\Models\SellType;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SellTypeImport implements ToModel, WithHeadingRow
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        return new SellType([
            // Matches the Excel column 'name' to the database column 'name'
            'name'     => $row['name'], 
            'status'   => 1, // Default status to Active (1)
        ]);
    }
}