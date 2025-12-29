<script>
    $(document).ready(function() {
        var editModal = new bootstrap.Modal(document.getElementById('editModal'));
        var currentPage = 1, searchTerm = '', sortColumn = 'id', sortDirection = 'desc';

        // Initialize Select2
        $('#addModal .select2-modal').select2({ dropdownParent: $('#addModal') });
        $('#editModal .select2-modal').select2({ dropdownParent: $('#editModal') });

        // Routes with Tenant Logic
        var routes = {
            fetch: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.category.data', tenant('id')) }}@else{{ route('ajax.category.data') }}@endif",
            
            show: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.category.show', [tenant('id'), ':id']) }}@else{{ route('category.show', ':id') }}@endif`.replace(':id', id),
            
            update: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.category.update', [tenant('id'), ':id']) }}@else{{ route('category.update', ':id') }}@endif`.replace(':id', id),
            
            delete: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.category.destroy', [tenant('id'), ':id']) }}@else{{ route('category.destroy', ':id') }}@endif`.replace(':id', id),
            
            csrf: "{{ csrf_token() }}"
        };

        function fetchData() {
            $.get(routes.fetch, {
                page: currentPage, search: searchTerm, sort: sortColumn, direction: sortDirection
            }, function (res) {
                let rows = '';
                res.data.forEach((item, i) => {
                    // Fix image path logic
                    const imageUrl = item.image ? `{{ asset('/') }}public/${item.image}` : 'https://placehold.co/50x50/EFEFEF/AAAAAA&text=No+Image';
                    const statusBadge = item.status == 1 ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>';
                    const parentName = item.parent ? item.parent.name : '<span class="text-muted">--</span>';

                    rows += `<tr>
                        <td>${(res.current_page - 1) * res.per_page + i + 1}</td>
                        <td><img src="${imageUrl}" alt="${item.name}" width="50" class="img-thumbnail"></td>
                        <td>${item.name}</td>
                        <td>${parentName}</td>
                        <td>${statusBadge}</td>
                        <td class="d-flex gap-2">
                            <button class="btn btn-sm btn-info btn-edit" data-id="${item.id}"><i class="fa fa-edit"></i></button>
                            <form action="${routes.delete(item.id)}" method="POST" class="d-inline">
                                <input type="hidden" name="_token" value="${routes.csrf}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="button" class="btn btn-sm btn-danger btn-delete"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>`;
                });
                $('#tableBody').html(rows);

                // Pagination logic...
                let paginationHtml = '';
                if (res.last_page > 1) {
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
            sortColumn = col;
            fetchData();
        });
        $(document).on('click', '.page-link', function (e) { e.preventDefault(); currentPage = $(this).data('page'); fetchData(); });

        // --- UPDATED EDIT BUTTON HANDLER ---
        $(document).on('click', '.btn-edit', function () {
            const id = $(this).data('id');
            $.get(routes.show(id), function (item) {
                
                // 1. Dynamically set the form action for Normal Submit
                $('#editForm').attr('action', routes.update(item.id));
                
                // 2. Populate fields
                $('#editId').val(item.id);
                $('#editName').val(item.name);
                $('#editStatus').val(item.status);
                
                // 3. Handle Select2 and disable self-parenting
                $('#editParentId').val(item.parent_id || '').trigger('change'); 
                $('#editParentId option').prop('disabled', false);
                $(`#editParentId option[value='${item.id}']`).prop('disabled', true); // Prevent selecting self as parent

                // 4. Handle Image Preview
                if (item.image) {
                    $('#imagePreview').attr('src', `{{ asset('/') }}public/${item.image}`).show();
                } else {
                    $('#imagePreview').hide();
                }
                
                editModal.show();
            });
        });

        // --- REMOVED AJAX SUBMIT HANDLER ---
        // The form will now submit normally via browser because we set the 'action' attribute above.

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

        $('#addModal, #editModal').on('hidden.bs.modal', function() {
            $(this).find('form')[0].reset();
            $(this).find('.select2-modal').val('').trigger('change');
            $('#imagePreview').hide();
            $('#editParentId option').prop('disabled', false);
            $('#editForm').attr('action', ''); // Reset action
        });

        fetchData();
    });
</script>