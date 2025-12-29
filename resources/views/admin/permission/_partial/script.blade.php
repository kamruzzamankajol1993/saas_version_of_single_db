<script>
  
  
    var routes = {
        fetch: "{{ route('ajax.permissiontable.data') }}",
        edit: id => `{{ route('permissions.edit', ':id') }}`.replace(':id', id),
        update: id => `{{ route('permissions.update', ':id') }}`.replace(':id', id),
        delete: id => `{{ route('permissions.destroy', ':id') }}`.replace(':id', id),
        bulkDelete: "{{ route('permissions.bulk_delete') }}",
        csrf: "{{ csrf_token() }}"
    };

    var currentPage = 1;
    var searchTerm = '';
    var sortColumn = 'id';
    var sortDirection = 'desc';

    function fetchData() {
        $.get(routes.fetch, {
            page: currentPage,
            search: searchTerm,
            sort: sortColumn,
            direction: sortDirection,
            perPage: 10
        }, function (res) {

            console.log("Fetched response:", res);
            var rows = '';
           res.data.forEach((group, index) => {
    var permissions = group.permissions.map(p => `<span class="badge bg-success">${p.name}</span>`).join(' ');
    // NEW: Render Checkbox (Only if user has delete permission)
                var checkboxHtml = res.can_delete 
                    ? `<input type="checkbox" class="form-check-input check-item" value="${group.first_permission_id}">` 
                    : '';
    rows += `
        <tr>
            <td>${checkboxHtml}</td>
            <td>${(res.current_page - 1) * 10 + index + 1}</td>
            <td>${group.group_name}</td>
            <td>${permissions}</td>
            <td>


                

            ${res.can_edit ? `<a href="${routes.edit(group.first_permission_id)}" class="btn btn-sm btn-light"><i class="fa fa-edit"></i></a>` : ''}


                ${res.can_delete ? `<a class="btn-delete btn btn-sm btn-light text-danger" data-id="${group.first_permission_id}"><i class="fa fa-trash"></i></a>` : ''}
            </td>
        </tr>`;
});
            $('#tableBody').html(rows);

            // Pagination
            var paginationHtml = '';
            if (res.last_page > 1) {
                paginationHtml += `
                    <li class="page-item ${res.current_page === 1 ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="1">First</a>
                    </li>
                    <li class="page-item ${res.current_page === 1 ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${res.current_page - 1}">Prev</a>
                    </li>`;

                const start = Math.max(1, res.current_page - 2);
                const end = Math.min(res.last_page, res.current_page + 2);

                for (var i = start; i <= end; i++) {
                    paginationHtml += `
                        <li class="page-item ${i === res.current_page ? 'active' : ''}">
                            <a class="page-link" href="#" data-page="${i}">${i}</a>
                        </li>`;
                }

                paginationHtml += `
                    <li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${res.current_page + 1}">Next</a>
                    </li>
                    <li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${res.last_page}">Last</a>
                    </li>`;
            }
            $('#pagination').html(paginationHtml);
        });
    }

    // --- NEW: Helper to toggle Bulk Delete Button Visibility ---
    function toggleBulkDeleteButton() {
        var selectedCount = $('.check-item:checked').length;
        if (selectedCount > 0) {
            $('#bulkDeleteContainer').fadeIn();
        } else {
            $('#bulkDeleteContainer').fadeOut();
        }
    }

    // --- NEW: "Select All" Checkbox Logic ---
    $(document).on('change', '#checkAll', function() {
        var isChecked = $(this).is(':checked');
        $('.check-item').prop('checked', isChecked);
        toggleBulkDeleteButton();
    });

    // --- NEW: Individual Checkbox Logic ---
    $(document).on('change', '.check-item', function() {
        var allChecked = $('.check-item').length === $('.check-item:checked').length;
        $('#checkAll').prop('checked', allChecked);
        toggleBulkDeleteButton();
    });

    // --- NEW: Bulk Delete AJAX Request ---
    $(document).on('click', '#bulkDeleteBtn', function() {
        var selectedIds = [];
        $('.check-item:checked').each(function() {
            selectedIds.push($(this).val());
        });

        if (selectedIds.length === 0) return;

        Swal.fire({
            title: 'Delete selected items?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete them!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: routes.bulkDelete,
                    method: 'POST',
                    data: {
                        ids: selectedIds,
                        _token: routes.csrf
                    },
                    success: function(response) {
                        Swal.fire({
                            toast: true,
                            icon: 'success',
                            title: response.message,
                            showConfirmButton: false,
                            timer: 3000
                        });
                        // Reset selection
                        $('#checkAll').prop('checked', false);
                        fetchData();
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Something went wrong while deleting.'
                        });
                    }
                });
            }
        });
    });

    $(document).on('keyup', '#searchInput', function () {
        searchTerm = $(this).val();
        currentPage = 1;
        fetchData();
    });

    $(document).on('click', '.sortable', function () {
        const col = $(this).data('column');
        sortDirection = (sortColumn === col && sortDirection === 'asc') ? 'desc' : 'asc';
        sortColumn = col;
        fetchData();
    });

    $(document).on('click', '.page-link', function (e) {
        e.preventDefault();
        const page = $(this).data('page');
        if (page && !$(this).parent().hasClass('disabled') && !$(this).parent().hasClass('active')) {
            currentPage = page;
            fetchData();
        }
    });
   

    $(document).on('click', '.btn-delete', function () {
    const id = $(this).data('id');
    Swal.fire({
        title: 'Delete this user?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete it!',
        preConfirm: () => {
            return $.ajax({
                url: routes.delete(id),
                method: 'DELETE',
                data: { _token: '{{ csrf_token() }}' }
            });
        }
    }).then(result => {
        if (result.isConfirmed) {
            Swal.fire({ toast: true, icon: 'success', title: 'User deleted', showConfirmButton: false, timer: 3000 });

            // Re-fetch and adjust page if needed
            $.get(routes.fetch, {
                page: currentPage,
                search: searchTerm,
                sort: sortColumn,
                direction: sortDirection
            }, function (res) {
                if (res.data.length === 0 && currentPage > 1) {
                    currentPage--;
                }
                fetchData();
            });
        }
    });
});

 
    fetchData();
</script>

<script>
    var exportInvoicesUrl = "{{ route('downloadPermissionExcel') }}";
    var exportInvoicesUrlPdf = "{{ route('downloadPermissionPdf') }}";

    // Select all items with class invoiceFilter
    document.querySelectorAll('.invoiceFilter').forEach(function(item) {
        item.addEventListener('click', function(e) {
            e.preventDefault(); // Prevent <a href="#"> from triggering scroll
            var selected = this.getAttribute('data-value');

            if (!selected) return;

            var url = selected === 'excel' ? exportInvoicesUrl : exportInvoicesUrlPdf;

            // Redirect to download route
            window.location.href = url;
        });
    });
</script>
