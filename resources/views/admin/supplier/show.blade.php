@extends('admin.master.master')

@section('title', 'Supplier Details')

@section('body')
<main class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Supplier Details</h2>
            <div>
                {{-- TENANT AWARE LINKS --}}
                @php
                    $editRoute = (function_exists('tenant') && tenant('id')) 
                        ? route('tenant.supplier.edit', [tenant('id'), $supplier->id]) 
                        : route('supplier.edit', $supplier->id);

                    $indexRoute = (function_exists('tenant') && tenant('id')) 
                        ? route('tenant.supplier.index', tenant('id')) 
                        : route('supplier.index');
                @endphp

                <a href="{{ $editRoute }}" class="btn btn-info text-white me-2">
                    <i class="fa fa-edit me-1"></i> Edit
                </a>
                <a href="{{ $indexRoute }}" class="btn btn-secondary">
                    <i class="fa fa-arrow-left me-1"></i> Back to List
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="row">
                    {{-- Supplier Information Column --}}
                    <div class="col-md-8">
                        <table class="table table-bordered table-striped">
                            <tbody>
                                <tr>
                                    <th style="width: 30%;">Company Name</th>
                                    <td>{{ $supplier->company_name }}</td>
                                </tr>
                                <tr>
                                    <th>Contact Person</th>
                                    <td>{{ $supplier->contact_person }}</td>
                                </tr>
                                <tr>
                                    <th>Phone</th>
                                    <td>{{ $supplier->phone }}</td>
                                </tr>
                                <tr>
                                    <th>Email</th>
                                    <td>{{ $supplier->email ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>VAT/Tax Number</th>
                                    <td>{{ $supplier->vat_number ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Address</th>
                                    <td>{{ $supplier->address ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Status</th>
                                    <td>
                                        @if($supplier->status == 1)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-danger">Inactive</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Created At</th>
                                    <td>{{ $supplier->created_at->format('d M, Y h:i A') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- Visiting Card Image Column --}}
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Visiting Card</h6>
                            </div>
                            <div class="card-body text-center">
                                @if($supplier->visiting_card_image)
                                    <img src="{{ asset($supplier->visiting_card_image) }}" 
                                         alt="Visiting Card" 
                                         class="img-fluid img-thumbnail rounded">
                                @else
                                    <div class="text-muted py-4">
                                        <i data-feather="image" style="width: 48px; height: 48px; opacity: 0.5;"></i>
                                        <p class="mt-2 mb-0">No image uploaded</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection