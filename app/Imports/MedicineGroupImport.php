<?php

namespace App\Imports;

use App\Models\MedicineGroup;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class MedicineGroupImport implements ToModel, WithHeadingRow
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {

          if (MedicineGroup::where('name', $row['name'])->exists()) {
            return null; 
        }

        return new MedicineGroup([
            // Matches the Excel column 'name' to the database column 'name'
            'name'     => $row['name'], 
            'status'   => 1, // Default status to Active (1)
        ]);
    }
}