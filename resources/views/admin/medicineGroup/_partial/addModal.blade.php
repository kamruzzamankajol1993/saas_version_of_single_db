@php
    if(function_exists('tenant') && tenant('id')){

        $storeRoute = route('tenant.medicineGroup.store', tenant('id'));

    }else{

        $storeRoute = route('medicineGroup.store');


    }
@endphp

<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="addModalLabel">Add New Medicine Group</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addForm" method="post" action="{{ $storeRoute }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label text-dark">Medicine Group Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    
                    <div>
                        <button type="submit" class="btn btn-primary btn-sm w-md mt-4">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
