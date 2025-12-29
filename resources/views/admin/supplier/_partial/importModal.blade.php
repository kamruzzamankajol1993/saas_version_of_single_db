@php
    $importRoute = (function_exists('tenant') && tenant('id')) 
        ? route('tenant.supplier.import', tenant('id')) 
        : route('supplier.import');
@endphp

<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importModalLabel">Import Suppliers</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="{{ $importRoute }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="file" class="form-label">Upload Excel File (xlsx, xls, csv)</label>
                        <input type="file" name="file" class="form-control" required>
                        <div class="form-text text-muted mt-2">
                            <strong>Required Columns:</strong> company_name, contact_person, phone <br>
                            <strong>Optional Columns:</strong> email, address, vat_number
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-success">Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>