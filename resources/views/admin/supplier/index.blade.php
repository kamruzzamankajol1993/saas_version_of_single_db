@extends('admin.master.master')

@section('title', 'Supplier List')

@section('css')
<style>
    .loader-row { text-align: center; }
    .spinner-border-sm { width: 1.5rem; height: 1.5rem; border-width: .2em; }
</style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h2 class="mb-0">Supplier List</h2>
            <div class="d-flex align-items-center">
                <form class="d-flex me-2" role="search">
                    <input class="form-control" id="searchInput" type="search" placeholder="Search suppliers..." aria-label="Search">
                </form>
                <div class="dropdown me-2">
                    <button class="btn btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Export
                    </button>
                    <ul class="dropdown-menu">
                        {{-- TENANT CONDITIONS FOR EXPORT LINKS --}}
                        <li>
                            <a class="dropdown-item" href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.supplier.export.excel', tenant('id')) }}@else{{ route('supplier.export.excel') }}@endif">Export Excel</a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.supplier.export.pdf', tenant('id')) }}@else{{ route('supplier.export.pdf') }}@endif">Export PDF</a>
                        </li>
                    </ul>
                </div>
                
                {{-- TENANT CONDITION FOR IMPORT BUTTON (Routes handled in Modal) --}}
                <button type="button" class="btn btn-success text-white me-2" data-bs-toggle="modal" data-bs-target="#importModal" style="white-space: nowrap;">
                    <i data-feather="upload" class="me-1" style="width:18px; height:18px;"></i> Import Excel
                </button>

                {{-- TENANT CONDITION FOR ADD BUTTON --}}
                @php
                    $createRoute = (function_exists('tenant') && tenant('id')) 
                        ? route('tenant.supplier.create', tenant('id')) 
                        : route('supplier.create');
                @endphp
                <a href="{{ $createRoute }}" class="btn text-white" style="background-color: var(--primary-color); white-space: nowrap;">
                    <i data-feather="plus" class="me-1" style="width:18px; height:18px;"></i> Add New Supplier
                </a>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                @include('flash_message')
                <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>Sl</th>
                                <th>Image</th>
                                <th class="sortable" data-column="company_name">Company Name</th>
                                <th>Contact Person</th>
                                <th>Contact Info</th>
                                <th class="sortable" data-column="status">Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <div class="text-muted"></div>
                <nav>
                    <ul class="pagination justify-content-center" id="pagination"></ul>
                </nav>
            </div>
        </div>
    </div>
</main>

@include('admin.supplier._partial.importModal')

@endsection

@section('script')
<script>
$(document).ready(function() {
    var currentPage = 1, searchTerm = '', sortColumn = 'id', sortDirection = 'desc';

    // --- TENANT AWARE ROUTES OBJECT ---
    var routes = {
        fetch: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.supplier.data', tenant('id')) }}@else{{ route('ajax.supplier.data') }}@endif",
        
        // JS Functions to generate Show/Edit/Destroy URLs dynamically
        show: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.supplier.show', [tenant('id'), ':id']) }}@else{{ route('supplier.show', ':id') }}@endif`.replace(':id', id),
        
        edit: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.supplier.edit', [tenant('id'), ':id']) }}@else{{ route('supplier.edit', ':id') }}@endif`.replace(':id', id),
        
        delete: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.supplier.destroy', [tenant('id'), ':id']) }}@else{{ route('supplier.destroy', ':id') }}@endif`.replace(':id', id),
        
        csrf: "{{ csrf_token() }}"
    };

    const loaderRow = `<tr class="loader-row"><td colspan="7"><div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div></td></tr>`;

    function fetchData() {
        $('#tableBody').html(loaderRow);
        $.get(routes.fetch, { page: currentPage, search: searchTerm, sort: sortColumn, direction: sortDirection }, function (res) {
            let rows = '';
            if (res.data.length === 0) {
                rows = '<tr><td colspan="7" class="text-center">No suppliers found.</td></tr>';
            } else {
                res.data.forEach((supplier, i) => {
                    const statusBadge = supplier.status == 1 ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>';
                    
                    // Use the JS route generators
                    const showUrl = routes.show(supplier.id);
                    const editUrl = routes.edit(supplier.id);
                    
                    const imageUrl = supplier.visiting_card_image 
                        ? `{{ asset('/') }}${supplier.visiting_card_image}` 
                        : 'https://placehold.co/50x50/EFEFEF/AAAAAA&text=No+Img';
                    const imageHtml = `<img src="${imageUrl}" alt="Img" width="50" height="35" class="img-thumbnail" style="object-fit:cover;">`;

                    let contactHtml = `<div>${supplier.phone}</div>`;
                    if (supplier.email) {
                        contactHtml += `<small class="text-muted">${supplier.email}</small>`;
                    }

                    rows += `<tr>
                        <td>${(res.current_page - 1) * 10 + i + 1}</td>
                        <td>${imageHtml}</td>
                        <td>${supplier.company_name}</td>
                        <td>${supplier.contact_person}</td>
                        <td>${contactHtml}</td>
                        <td>${statusBadge}</td>
                        <td>
                            <a href="${showUrl}" class="btn btn-sm btn-primary"><i class="fa fa-eye"></i></a>
                            <a href="${editUrl}" class="btn btn-sm btn-info"><i class="fa fa-edit"></i></a>
                            <button class="btn btn-sm btn-danger btn-delete" data-id="${supplier.id}"><i class="fa fa-trash"></i></button>
                        </td>
                    </tr>`;
                });
            }
            $('#tableBody').html(rows);

             // Pagination Logic
            var paginationHtml = '';
            if (res.last_page > 1) {
                paginationHtml += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="1">First</a></li>`;
                paginationHtml += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.current_page - 1}">Prev</a></li>`;
                
                const start = Math.max(1, res.current_page - 2);
                const end = Math.min(res.last_page, res.current_page + 2);

                for (var i = start; i <= end; i++) {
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

    $(document).on('click', '.btn-delete', function () {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Are you sure?', text: "You won't be able to revert this!", icon: 'warning',
            showCancelButton: true, confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: routes.delete(id), method: 'DELETE', data: { _token: routes.csrf },
                    success: function() {
                        Swal.fire('Deleted!', 'The supplier has been deleted.', 'success');
                        fetchData();
                    }
                });
            }
        });
    });

    fetchData();
});
</script>
@endsection