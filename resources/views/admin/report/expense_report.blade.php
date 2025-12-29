@extends('admin.master.master')

@section('title', 'Expense Report')

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        <h4>Expense Summary Report</h4>

        {{-- Filter Form --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label>Start Date</label>
                            <input type="text" name="start_date" class="form-control datepicker" value="{{ request('start_date', date('Y-m-01')) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label>End Date</label>
                            <input type="text" name="end_date" class="form-control datepicker" value="{{ request('end_date', date('Y-m-d')) }}" required>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter"></i> Generate Report</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if(count($expenses) > 0)
        <div class="row">
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Category Wise Breakdown</h5>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Category Name</th>
                                    <th class="text-center">Total Entries</th>
                                    <th class="text-end">Total Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($expenses as $exp)
                                <tr>
                                    <td>{{ $exp->category->name }}</td>
                                    <td class="text-center">{{ $exp->count }}</td>
                                    <td class="text-end fw-bold">{{ number_format($exp->total_amount, 2) }}</td>
                                </tr>
                                @endforeach
                                <tr class="bg-light fw-bold">
                                    <td colspan="2" class="text-end">Total Expense</td>
                                    <td class="text-end text-danger">{{ number_format($total_expense, 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            {{-- Optional: Simple Chart Area or Summary --}}
            <div class="col-md-4">
                <div class="card shadow-sm bg-danger text-white">
                    <div class="card-body text-center p-5">
                        <h6>Total Expense for Period</h6>
                        <h2 class="display-6 fw-bold">{{ number_format($total_expense, 2) }}</h2>
                        <p>{{ request('start_date') }} to {{ request('end_date') }}</p>
                    </div>
                </div>
            </div>
        </div>
        @elseif(request('start_date'))
            <div class="alert alert-info text-center">No expense records found for this period.</div>
        @endif

    </div>
</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    $(".datepicker").flatpickr({ dateFormat: "Y-m-d" });
</script>
@endsection