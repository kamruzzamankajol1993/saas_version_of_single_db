<?php

namespace App\Imports;

use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SupplierImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        

        // 3. Create Supplier
        return new Supplier([
            'company_name'   => $row['company_name'],
            'contact_person' => $row['contact_person']?? null,
            'phone'          => $row['phone']?? null,
            'email'          => $row['email'] ?? null,
            'address'        => $row['address'] ?? null,
            'vat_number'     => $row['vat_number'] ?? null,
            'status'         => 1, // Default Active
        ]);
    }
}