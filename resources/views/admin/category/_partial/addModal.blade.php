@php
    $storeRoute = (function_exists('tenant') && tenant('id')) 
        ? route('tenant.category.store', tenant('id')) 
        : route('category.store');
@endphp
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="addModalLabel">Add New Category</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <span class="text-danger" style="font-size: 12px;">image width: 50px and height: 50px , image type webp</span>
                <form id="addCategoryForm" method="post" action="{{ $storeRoute }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label text-dark">Category Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter Category Name" required>
                    </div>

                    <div class="mb-3">
                        <label for="parentId" class="form-label">Parent Category</label>
                        {{-- Add the 'select2-modal' class --}}
                        <select name="parent_id" class="form-control select2-modal" style="width: 100%;">
                            <option value="">None</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-dark">Image</label>
                        <input type="file" accept="image/webp" name="image" class="form-control">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary btn-sm w-md mt-4">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>