@extends('admin.master.master')
@section('title', 'Pharmacy Owners')
@section('css')
<style>
    .main-content { font-size: 0.9rem; }
    .main-content h2 { font-size: 1.6rem; }
    .table th, .table td { padding: 0.6rem 0.5rem; vertical-align: middle; }
    .pagination { font-size: 0.875rem; }
    .form-control, .form-select, .btn { font-size: 0.875rem; }
    .form-label { font-weight: 500; font-size: 0.85rem; }
</style>
@endsection
@section('body')
<main class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Pharmacy Owners List</h2>
            <a href="{{ route('pharmacy-owner.create') }}" class="btn text-white" style="background-color: var(--primary-color);">
                <i data-feather="plus" class="me-1"></i> Add New Pharmacy
            </a>
        </div>
     
        {{-- Filters Section --}}
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Filter Data</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    {{-- 1. Pharmacy Name Filter --}}
                    <div class="col-md-3">
                        <label class="form-label">Pharmacy Name</label>
                        <input type="text" id="filterPharmacyName" class="form-control" placeholder="Enter name...">
                    </div>

                    {{-- 2. Plan Filter --}}
                    <div class="col-md-3">
                        <label class="form-label">Subscription Plan</label>
                        <select id="filterPlan" class="form-select">
                            <option value="">All Plans</option>
                            @foreach($plans as $plan)
                                <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 3. Date Filter Type --}}
                    <div class="col-md-3">
                        <label class="form-label">Date Filter</label>
                        <select id="dateFilterType" class="form-select">
                            <option value="all">All Time</option>
                            <option value="today">Today</option>
                            <option value="single_date">Single Date</option>
                            <option value="date_range">Date Range</option>
                        </select>
                    </div>

                    {{-- Dynamic Date Inputs --}}
                    <div class="col-md-3 date-input-group" id="singleDateGroup" style="display: none;">
                        <label class="form-label">Select Date</label>
                        <input type="date" id="singleDate" class="form-control">
                    </div>
                    
                    <div class="col-md-3 date-input-group" id="rangeDateGroup" style="display: none;">
                        <div class="d-flex gap-2">
                            <div>
                                <label class="form-label">From</label>
                                <input type="date" id="startDate" class="form-control">
                            </div>
                            <div>
                                <label class="form-label">To</label>
                                <input type="date" id="endDate" class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 d-flex align-items-end">
                        <button class="btn btn-primary me-2" id="filterBtn"><i class="fa fa-filter"></i> Filter</button>
                        <button class="btn btn-secondary" id="resetBtn"><i class="fa fa-refresh"></i> Reset</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Table Section --}}
        <div class="card">
            <div class="card-body">
                @include('flash_message')
                
                {{-- Header with Search Bar --}}
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div></div>
                    <div class="input-group" style="width: 250px;">
                        <span class="input-group-text bg-white border-end-0"><i class="fa fa-search text-muted"></i></span>
                        <input type="text" id="headerSearch" class="form-control border-start-0" placeholder="Search (ID, Name, Email)...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>SL</th>
                                <th class="sortable" data-column="id" style="cursor: pointer;">ID/Path <i class="fa fa-sort float-end"></i></th>
                                <th class="sortable" data-column="pharmacy_name" style="cursor: pointer;">Pharmacy Name <i class="fa fa-sort float-end"></i></th>
                                <th>Owner Email</th>
                                <th>Owner Phone</th>
                                <th class="sortable" data-column="plan" style="cursor: pointer;">Plan <i class="fa fa-sort float-end"></i></th>
                                <th class="sortable" data-column="created_at" style="cursor: pointer;">Joined Date <i class="fa fa-sort float-end"></i></th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            {{-- Data loaded via AJAX --}}
                        </tbody>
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
@endsection

@section('script')
<script>
$(document).ready(function() {
    var currentPage = 1,
        sortColumn = 'created_at',
        sortDirection = 'desc';

    var routes = {
        fetch: "{{ route('ajax.pharmacy-owner.data') }}",
        destroy: "{{ url('pharmacy-owner') }}", // Resource route base URL
        csrf: "{{ csrf_token() }}"
    };

    // --- Debounce Function ---
    function debounce(func, delay) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), delay);
        };
    }

    // --- Date Input Logic ---
    $('#dateFilterType').on('change', function() {
        const val = $(this).val();
        $('.date-input-group').hide();
        if (val === 'single_date') $('#singleDateGroup').show();
        if (val === 'date_range') $('#rangeDateGroup').show();
    });

    function fetchData() {
        const loaderHtml = `
            <tr>
                <td colspan="8" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 mb-0">Fetching data...</p>
                </td>
            </tr>`;
        $('#tableBody').html(loaderHtml);

        // Collect Filter Data
        let data = {
            page: currentPage,
            sort: sortColumn,
            direction: sortDirection,
            search: $('#headerSearch').val(),
            pharmacy_name: $('#filterPharmacyName').val(),
            plan_id: $('#filterPlan').val(),
            date_type: $('#dateFilterType').val(),
            single_date: $('#singleDate').val(),
            start_date: $('#startDate').val(),
            end_date: $('#endDate').val(),
        };

        $.get(routes.fetch, data, function (res) {
            let rows = '';
            if (res.data.length === 0) {
                rows = '<tr><td colspan="8" class="text-center text-muted">No pharmacy owners found.</td></tr>';
            } else {
                res.data.forEach((tenant, i) => {
                    const loginUrl = `{{ url('/') }}/${tenant.id}`;
                    const editUrl = `{{ url('pharmacy-owner') }}/${tenant.id}/edit`;
                    const showUrl = `{{ url('pharmacy-owner') }}/${tenant.id}`;
                    
                  const pharmacyName = tenant.pharmacy_name;
const ownerEmail = tenant.owner_email;
const ownerPhone = tenant.owner_phone;
                    
                    let planName = '<span class="badge bg-secondary">None</span>';
                    let statusBadge = '<span class="badge bg-secondary">Inactive</span>';

                    if (tenant.subscription) {
                        planName = `<span class="badge bg-info text-dark">${tenant.subscription.plan.name}</span>`;
                        
                        if(tenant.subscription.status === 'active') {
                            statusBadge = '<span class="badge bg-success">Active</span>';
                        } else if(tenant.subscription.status === 'on_trial') {
                            statusBadge = '<span class="badge bg-warning text-dark">Trial</span>';
                        } else {
                            statusBadge = '<span class="badge bg-danger">Expired</span>';
                        }
                    }

                    const joinedDate = new Date(tenant.created_at).toLocaleDateString('en-US', {
                        day: '2-digit', month: 'short', year: 'numeric'
                    });

                    rows += `<tr>
                        <td>${(res.current_page - 1) * 10 + i + 1}</td>
                        <td>
                            <a href="${loginUrl}" target="_blank" class="fw-bold text-decoration-none">
                                ${tenant.id} <i class="fa fa-external-link" style="font-size:10px;"></i>
                            </a>
                        </td>
                        <td>${pharmacyName}</td>
                        <td>${ownerEmail}</td>
                        <td>${ownerPhone}</td>
                        <td>${planName}</td>
                        <td>${joinedDate}</td>
                        <td>${statusBadge}</td>
                        <td>
                            <a href="${showUrl}" class="btn btn-sm btn-primary"><i class="fa fa-eye"></i></a>
                            <a href="${editUrl}" class="btn btn-sm btn-info"><i class="fa fa-edit"></i></a>
                            <button class="btn btn-sm btn-danger btn-delete" data-id="${tenant.id}"><i class="fa fa-trash"></i></button>
                        </td>
                    </tr>`;
                });
            }
            $('#tableBody').html(rows);

            // Pagination Logic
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

    // --- Event Listeners ---
    $('#filterBtn').on('click', function() {
        currentPage = 1;
        fetchData();
    });

    $('#headerSearch').on('keyup', debounce(function() {
        currentPage = 1;
        fetchData();
    }, 500));

    $('#resetBtn').on('click', function() {
        $('#filterPharmacyName').val('');
        $('#filterPlan').val('');
        $('#dateFilterType').val('all').trigger('change');
        $('#singleDate').val('');
        $('#startDate').val('');
        $('#endDate').val('');
        $('#headerSearch').val('');
        currentPage = 1;
        fetchData();
    });

    $(document).on('click', '.sortable', function () {
        let col = $(this).data('column');
        sortDirection = sortColumn === col ? (sortDirection === 'asc' ? 'desc' : 'asc') : 'asc';
        sortColumn = col;
        fetchData();
    });

    $(document).on('click', '.page-link', function (e) {
        e.preventDefault();
        currentPage = $(this).data('page');
        fetchData();
    });

    // --- DELETE LOGIC ---
    // --- DELETE LOGIC (Normal Form Submit) ---
    $(document).on('click', '.btn-delete', function () {
        const id = $(this).data('id');
        const deleteUrl = `${routes.destroy}/${id}`;

        Swal.fire({
            title: 'Are you sure?',
            text: "This will delete the pharmacy and its DATABASE. Irreversible!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                // Create a form dynamically
                let form = document.createElement('form');
                form.action = deleteUrl;
                form.method = 'POST';
                form.style.display = 'none';

                // Add CSRF Token
                let csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = routes.csrf;
                form.appendChild(csrfInput);

                // Add Method Spoofing for DELETE
                let methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = '_method';
                methodInput.value = 'DELETE';
                form.appendChild(methodInput);

                // Append to body and submit
                document.body.appendChild(form);
                form.submit();
            }
        });
    });

    // Initial Load
    fetchData();
});
</script>
@endsection