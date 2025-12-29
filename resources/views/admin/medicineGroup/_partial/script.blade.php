<script>
$(document).ready(function() {
    var editModal = new bootstrap.Modal(document.getElementById('editModal'));
    var currentPage = 1, searchTerm = '', sortColumn = 'id', sortDirection = 'desc';

    var routes = {
        fetch: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.medicineGroup.data', tenant('id')) }}@else{{ route('ajax.medicineGroup.data') }}@endif",

        show: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.medicineGroup.show', [tenant('id'), ':id']) }}@else{{ route('medicineGroup.show', ':id') }}@endif`.replace(':id', id),

        update: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.medicineGroup.update', [tenant('id'), ':id']) }}@else{{ route('medicineGroup.update', ':id') }}@endif`.replace(':id', id),

        delete: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.medicineGroup.destroy', [tenant('id'), ':id']) }}@else{{ route('medicineGroup.destroy', ':id') }}@endif`.replace(':id', id),
        
        csrf: "{{ csrf_token() }}"
    };

    function fetchData() {
        $.get(routes.fetch, {
            page: currentPage, search: searchTerm, sort: sortColumn, direction: sortDirection
        }, function (res) {
            let rows = '';
            res.data.forEach((item, i) => {
                const statusBadge = item.status == 1 ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>';
                rows += `<tr>
                    <td>${(res.current_page - 1) * 10 + i + 1}</td>
                    <td>${item.name}</td>
                  
                    <td>${statusBadge}</td>
                    <td class="d-flex gap-2">
                       <button class="btn btn-sm btn-info btn-edit" 
                            data-id="${item.id}" 
                            data-name="${item.name}" 
                            data-status="${item.status}">
                            <i class="fa fa-edit"></i>
                        </button>
                       <form action="${routes.delete(item.id)}" method="POST" class="d-inline">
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
    $(document).on('click', '.page-link', function (e) { e.preventDefault(); currentPage = $(this).data('page'); fetchData(); });

    $(document).on('click', '.btn-edit', function () {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const status = $(this).data('status');

        // Set the form action dynamically to the update route
        $('#editForm').attr('action', routes.update(id));
        
        // Populate inputs
        $('#editName').val(name);
        $('#editStatus').val(status);
        
        editModal.show();
    });

    // UPDATED DELETE BUTTON CLICK HANDLER
    $(document).on('click', '.btn-delete', function () {
        const deleteButton = $(this); // Reference to the button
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
                // Find the closest form and submit it
                deleteButton.closest('form').submit();
            }
        });
    });

    fetchData();
});
</script>
