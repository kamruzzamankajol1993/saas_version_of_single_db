<script>
    var editModal = new bootstrap.Modal(document.getElementById('editModal'));
    var currentPage = 1, searchTerm = '', sortColumn = 'id', sortDirection = 'desc';

    // Routes with Tenant Condition
    var routes = {
        fetch: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.brand.data', tenant('id')) }}@else{{ route('ajax.brand.data') }}@endif",
        
        show: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.brand.show', [tenant('id'), ':id']) }}@else{{ route('brand.show', ':id') }}@endif`.replace(':id', id),
        
        update: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.brand.update', [tenant('id'), ':id']) }}@else{{ route('brand.update', ':id') }}@endif`.replace(':id', id),
        
        delete: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.brand.destroy', [tenant('id'), ':id']) }}@else{{ route('brand.destroy', ':id') }}@endif`.replace(':id', id),
        
        csrf: "{{ csrf_token() }}"
    };

    function fetchData() {
        $.get(routes.fetch, {
            page: currentPage,
            search: searchTerm,
            sort: sortColumn,
            direction: sortDirection
        }, function (res) {
            let rows = '';
            res.data.forEach((brand, i) => {
                // Adjust path for public/uploads vs just uploads depending on your server setup
                const logoUrl = brand.logo ? `{{ asset('/') }}public/${brand.logo}` : 'https://placehold.co/50x50/EFEFEF/AAAAAA&text=No+Image';
                const statusBadge = brand.status == 1 ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>';

                rows += `<tr>
                    <td>${(res.current_page - 1) * 10 + i + 1}</td>
                    <td><img src="${logoUrl}" alt="${brand.name}" width="50" class="img-thumbnail"></td>
                    <td>${brand.name}</td>
                    <td>${statusBadge}</td>
                    <td class="d-flex gap-2">
                        <button class="btn btn-sm btn-info btn-edit btn-custom-sm" data-id="${brand.id}"><i class="fa fa-edit"></i></button>
                         <form action="${routes.delete(brand.id)}" method="POST" class="d-inline">
                            <input type="hidden" name="_token" value="${routes.csrf}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="button" class="btn btn-sm btn-danger btn-delete"><i class="fa fa-trash"></i></button>
                        </form>
                    </td>
                </tr>`;
            });
            $('#tableBody').html(rows);

            let paginationHtml = '';
            if (res.last_page > 1) {
                // ... pagination logic (same as before) ...
                 paginationHtml += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="1">First</a></li>`;
                paginationHtml += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.current_page - 1}">Prev</a></li>`;
                const startPage = Math.max(1, res.current_page - 2);
                const endPage = Math.min(res.last_page, res.current_page + 2);
                for (let i = startPage; i <= endPage; i++) {
                    paginationHtml += `<li class="page-item ${i === res.current_page ? 'active' : ''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
                }
                paginationHtml += `<li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.current_page + 1}">Next</a></li>`;
                paginationHtml += `<li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.last_page}">Last</a></li>`;
            }
            $('#pagination').html(paginationHtml);
        });
    }

    $('#searchInput').on('keyup', function () { searchTerm = $(this).val(); currentPage = 1; fetchData(); });

    $(document).on('click', '.sortable', function () {
        let col = $(this).data('column');
        sortDirection = sortColumn === col ? (sortDirection === 'asc' ? 'desc' : 'asc') : 'asc';
        sortColumn = col; fetchData();
    });

    $(document).on('click', '.page-link', function (e) { e.preventDefault(); currentPage = parseInt($(this).data('page')); fetchData(); });

    // Show Edit Modal & Set Form Action for Normal Submit
    $(document).on('click', '.btn-edit', function () {
        const id = $(this).data('id');
        $.get(routes.show(id), function (brand) {
            
            // Set the form action dynamically
            $('#editBrandForm').attr('action', routes.update(brand.id));
            
            $('#editBrandId').val(brand.id);
            $('#editName').val(brand.name);
            $('#editStatus').val(brand.status);
            
            if (brand.logo) {
                $('#logoPreview').attr('src', `{{ asset('/') }}public/${brand.logo}`).show();
            } else {
                $('#logoPreview').hide();
            }
            editModal.show();
        });
    });

    // Delete Logic
    $(document).on('click', '.btn-delete', function () {
        const deleteButton = $(this);
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                deleteButton.closest('form').submit();
            }
        });
    });

    // Reset Modal
    $('#editModal').on('hidden.bs.modal', function () {
        $('#editBrandForm')[0].reset();
        $('#logoPreview').hide();
        $('#editBrandForm').attr('action', ''); // Clear action
    });

    fetchData();
</script>