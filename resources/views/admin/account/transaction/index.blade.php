@extends('admin.master.master')

@section('title', 'Transaction History')

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .amount-credit { color: #198754; font-weight: bold; } /* Green */
        .amount-debit { color: #dc3545; font-weight: bold; }  /* Red */
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- Header --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Transaction History</h4>
            
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.transaction.create', tenant('id')) }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> New Transaction
                </a>
            @else
                <a href="{{ route('transaction.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> New Transaction
                </a>
            @endif
        </div>

        {{-- Filters --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Date Range</label>
                        <input type="text" id="dateFilter" class="form-control" placeholder="Select Date Range">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Account</label>
                        <select id="accountFilter" class="form-select">
                            <option value="">All Accounts</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->type }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted">Reason</label>
                        <select id="reasonFilter" class="form-select">
                            <option value="">All</option>
                            <option value="Deposit">Deposit</option>
                            <option value="Withdraw">Withdraw</option>
                            <option value="Transfer">Transfer</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small text-muted">Search</label>
                        <input type="text" id="searchInput" class="form-control" placeholder="Search note or amount...">
                    </div>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive position-relative">
                    {{-- Loader --}}
                    <div id="loader" class="text-center position-absolute w-100 h-100 bg-white" style="display: none; z-index: 10; opacity: 0.8; top:0;">
                        <div class="spinner-border text-primary mt-5" role="status"></div>
                    </div>

                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>SL</th>
                                <th>Date</th>
                                <th>Account</th>
                                <th>Reason</th>
                                <th>Amount</th>
                                <th>Note / Ref</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            {{-- Data via AJAX --}}
                        </tbody>
                    </table>
                </div>
                
                {{-- Pagination --}}
                <div class="d-flex justify-content-between align-items-center p-3">
                    <div class="text-muted small" id="paginationInfo"></div>
                    <ul class="pagination mb-0" id="paginationLinks"></ul>
                </div>
            </div>
        </div>

    </div>
</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {

    let currentPage = 1;
    let debounceTimer;

    // Date Picker Init
    $("#dateFilter").flatpickr({
        mode: "range",
        dateFormat: "Y-m-d",
        onClose: function() { currentPage = 1; fetchData(); }
    });

    const routes = {
        data: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.transaction.data', tenant('id')) }}@else{{ route('ajax.transaction.data') }}@endif",
        delete: (id) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.transaction.destroy', [tenant('id'), ':id']) }}@else{{ route('transaction.destroy', ':id') }}@endif".replace(':id', id),
    };

    function fetchData() {
        $('#loader').show();
        
        let dates = $('#dateFilter').val().split(' to ');
        let start_date = dates[0] || '';
        let end_date = dates[1] || dates[0] || '';

        $.ajax({
            url: routes.data,
            type: "GET",
            data: {
                page: currentPage,
                start_date: start_date,
                end_date: end_date,
                account_id: $('#accountFilter').val(),
                reason: $('#reasonFilter').val(),
                search: $('#searchInput').val()
            },
            success: function(response) {
                renderTable(response.data, response.current_page, response.per_page || 10);
                renderPagination(response);
                $('#loader').hide();
            },
            error: function() {
                $('#tableBody').html('<tr><td colspan="7" class="text-center text-danger py-4">Failed to load data.</td></tr>');
                $('#loader').hide();
            }
        });
    }

    function renderTable(data, page, perPage) {
        let html = '';
        if (data.length === 0) {
            html = '<tr><td colspan="7" class="text-center text-muted py-4">No transactions found.</td></tr>';
        } else {
            let startSl = (page - 1) * perPage; 
            
            $.each(data, function(index, item) {
                let sl = startSl + index + 1;
                
                // Color Coding
                let amountClass = item.type === 'Credit' ? 'amount-credit' : 'amount-debit';
                let sign = item.type === 'Credit' ? '+' : '-';

                // Reason Badge
                let reasonBadge = 'bg-secondary';
                if(item.reason === 'Deposit') reasonBadge = 'bg-success';
                else if(item.reason === 'Withdraw') reasonBadge = 'bg-danger';
                else if(item.reason === 'Transfer') reasonBadge = 'bg-info text-dark';

                // Delete Button Visibility (Transfer cannot be deleted in this basic version)
                let deleteBtn = '';
                if(item.reason !== 'Transfer') {
                    deleteBtn = `
                        <button class="btn btn-sm btn-outline-danger btn-delete" data-id="${item.id}" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>`;
                } else {
                    deleteBtn = `<span class="text-muted small" title="Transfers cannot be deleted"><i class="fas fa-lock"></i></span>`;
                }

                html += `
                    <tr>
                        <td>${sl}</td>
                        <td>${new Date(item.date).toLocaleDateString('en-GB')}</td>
                        <td>
                            <span class="d-block fw-bold text-dark">${item.account.name}</span>
                            <small class="text-muted">${item.account.type}</small>
                        </td>
                        <td><span class="badge ${reasonBadge}">${item.reason}</span></td>
                        <td class="${amountClass}">${sign} ${parseFloat(item.amount).toLocaleString()}</td>
                        <td>
                            <small class="d-block text-dark">${item.note ? item.note : '-'}</small>
                            ${item.related_account ? '<small class="text-primary"><i class="fas fa-exchange-alt"></i> ' + item.related_account.name + '</small>' : ''}
                        </td>
                        <td class="text-center">${deleteBtn}</td>
                    </tr>
                `;
            });
        }
        $('#tableBody').html(html);
    }

    function renderPagination(response) {
        let html = '';
        if(response.total > 0) {
            let from = (response.current_page - 1) * response.per_page + 1;
            let to = Math.min(response.current_page * response.per_page, response.total);
            $('#paginationInfo').text(`Showing ${from} to ${to} of ${response.total} entries`);
        } else { $('#paginationInfo').text(''); }

        if (response.last_page > 1) {
            html += `<li class="page-item ${response.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="1">&laquo;</a></li>`;
            let start = Math.max(1, response.current_page - 2);
            let end = Math.min(response.last_page, response.current_page + 2);
            for (let i = start; i <= end; i++) {
                let active = (i === response.current_page) ? 'active' : '';
                html += `<li class="page-item ${active}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
            }
            html += `<li class="page-item ${response.current_page === response.last_page ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${response.last_page}">&raquo;</a></li>`;
        }
        $('#paginationLinks').html(html);
    }

    // Events
    $('#accountFilter, #reasonFilter').on('change', function() { currentPage = 1; fetchData(); });
    $('#searchInput').on('keyup', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => { currentPage = 1; fetchData(); }, 500);
    });
    $(document).on('click', '.page-link', function(e) { e.preventDefault(); currentPage = $(this).data('page'); fetchData(); });

    $(document).on('click', '.btn-delete', function() {
        let id = $(this).data('id');
        Swal.fire({
            title: 'Delete Transaction?', 
            text: "This will reverse the balance adjustment!", 
            icon: 'warning', 
            showCancelButton: true, 
            confirmButtonColor: '#d33', 
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: routes.delete(id), type: 'DELETE', data: { _token: "{{ csrf_token() }}" },
                    success: function() { Swal.fire('Deleted!', 'Transaction reverted.', 'success'); fetchData(); },
                    error: function(xhr) { Swal.fire('Error', xhr.responseJSON.error || 'Failed.', 'error'); }
                });
            }
        });
    });

    fetchData();
});
</script>
@endsection