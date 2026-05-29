@extends('layout.main')
@section('page-title')
    {{ __('Tax Configurations') }}
@endsection
@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Tax Configuration Rules') }}</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('payroll.admin.tax-configurations.index') }}" method="GET" class="mb-4">
                        <div class="row">
                            <div class="col-md-4">
                                <select name="company_id" class="form-control" required>
                                    <option value="">{{ __('Select Branch / Company') }}</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}" {{ $companyId == $company->id ? 'selected' : '' }}>
                                            {{ $company->company_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select name="financial_year" class="form-control" required>
                                    <option value="2024-25" {{ $financialYear == '2024-25' ? 'selected' : '' }}>2024-25
                                    </option>
                                    <option value="2025-26" {{ $financialYear == '2025-26' ? 'selected' : '' }}>2025-26
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary">{{ __('Load Configuration') }}</button>
                            </div>
                        </div>
                    </form>

                    @if($companyId)
                        <ul class="nav nav-tabs" id="taxTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="slabs-tab" data-bs-toggle="tab" href="#slabs"
                                    role="tab">{{ __('Tax Slabs') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="special-tab" data-bs-toggle="tab" href="#special"
                                    role="tab">{{ __('Special Rates') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="surcharge-tab" data-bs-toggle="tab" href="#surcharge"
                                    role="tab">{{ __('Surcharges') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="cess-tab" data-bs-toggle="tab" href="#cess"
                                    role="tab">{{ __('Cess') }}</a>
                            </li>
                        </ul>
                        <div class="tab-content" id="taxTabsContent">
                            <!-- Slabs Tab -->
                            <div class="tab-pane fade show active p-3" id="slabs" role="tabpanel">
                                <form action="{{ route('payroll.admin.tax-configurations.slabs.store') }}" method="POST"
                                    class="mb-3">
                                    @csrf
                                    <input type="hidden" name="company_id" value="{{ $companyId }}">
                                    <input type="hidden" name="financial_year" value="{{ $financialYear }}">
                                    <div class="row">
                                        <div class="col-md-2">
                                            <select name="regime" class="form-control" required>
                                                <option value="old">Old Regime</option>
                                                <option value="new">New Regime</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="number" name="min_amount" class="form-control" placeholder="Min Amount"
                                                required>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="number" name="max_amount" class="form-control"
                                                placeholder="Max Amount (Leave blank for >)">
                                        </div>
                                        <div class="col-md-2">
                                            <input type="number" step="0.01" name="tax_rate" class="form-control"
                                                placeholder="Rate %" required>
                                        </div>
                                        <div class="col-md-2">
                                            <button class="btn btn-success">{{ __('Add Slab') }}</button>
                                        </div>
                                    </div>
                                </form>
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Regime</th>
                                            <th>Min Amount</th>
                                            <th>Max Amount</th>
                                            <th>Tax Rate (%)</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($slabs as $slab)
                                            <tr>
                                                <td>{{ ucfirst($slab->regime) }}</td>
                                                <td>{{ number_format($slab->min_amount) }}</td>
                                                <td>{{ $slab->max_amount ? number_format($slab->max_amount) : 'Above' }}</td>
                                                <td>{{ $slab->tax_rate }}%</td>
                                                <td>
                                                    <form
                                                        action="{{ route('payroll.admin.tax-configurations.slabs.destroy', $slab->id) }}"
                                                        method="POST">
                                                        @csrf @method('DELETE')
                                                        <button class="btn btn-danger btn-sm">Delete</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Special Rates Tab -->
                            <div class="tab-pane fade p-3" id="special" role="tabpanel">
                                <form action="{{ route('payroll.admin.tax-configurations.special.store') }}" method="POST"
                                    class="mb-3">
                                    @csrf
                                    <input type="hidden" name="company_id" value="{{ $companyId }}">
                                    <input type="hidden" name="financial_year" value="{{ $financialYear }}">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <input type="text" name="income_type" class="form-control"
                                                placeholder="Income Type (e.g. stcg_111a, crypto)" required>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="number" step="0.01" name="tax_rate" class="form-control"
                                                placeholder="Tax Rate (%)" required>
                                        </div>
                                        <div class="col-md-4">
                                            <button class="btn btn-success">{{ __('Add Special Rate') }}</button>
                                        </div>
                                    </div>
                                </form>
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Income Type</th>
                                            <th>Tax Rate (%)</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($specialRates as $rate)
                                            <tr>
                                                <td>{{ $rate->income_type }}</td>
                                                <td>{{ $rate->tax_rate }}%</td>
                                                <td>
                                                    <form
                                                        action="{{ route('payroll.admin.tax-configurations.special.destroy', $rate->id) }}"
                                                        method="POST">
                                                        @csrf @method('DELETE')
                                                        <button class="btn btn-danger btn-sm">Delete</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Surcharges Tab -->
                            <div class="tab-pane fade p-3" id="surcharge" role="tabpanel">
                                <form action="{{ route('payroll.admin.tax-configurations.surcharges.store') }}" method="POST"
                                    class="mb-3">
                                    @csrf
                                    <input type="hidden" name="company_id" value="{{ $companyId }}">
                                    <input type="hidden" name="financial_year" value="{{ $financialYear }}">
                                    <div class="row">
                                        <div class="col-md-2">
                                            <select name="regime" class="form-control" required>
                                                <option value="old">Old Regime</option>
                                                <option value="new">New Regime</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="number" name="min_amount" class="form-control" placeholder="Min Amount"
                                                required>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="number" name="max_amount" class="form-control"
                                                placeholder="Max Amount">
                                        </div>
                                        <div class="col-md-2">
                                            <input type="number" step="0.01" name="surcharge_rate" class="form-control"
                                                placeholder="Rate %" required>
                                        </div>
                                        <div class="col-md-2">
                                            <button class="btn btn-success">{{ __('Add Surcharge') }}</button>
                                        </div>
                                    </div>
                                </form>
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Regime</th>
                                            <th>Min Amount</th>
                                            <th>Max Amount</th>
                                            <th>Surcharge Rate (%)</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($surcharges as $surcharge)
                                            <tr>
                                                <td>{{ ucfirst($surcharge->regime) }}</td>
                                                <td>{{ number_format($surcharge->min_amount) }}</td>
                                                <td>{{ $surcharge->max_amount ? number_format($surcharge->max_amount) : 'Above' }}
                                                </td>
                                                <td>{{ $surcharge->surcharge_rate }}%</td>
                                                <td>
                                                    <form
                                                        action="{{ route('payroll.admin.tax-configurations.surcharges.destroy', $surcharge->id) }}"
                                                        method="POST">
                                                        @csrf @method('DELETE')
                                                        <button class="btn btn-danger btn-sm">Delete</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Cess Tab -->
                            <div class="tab-pane fade p-3" id="cess" role="tabpanel">
                                <form action="{{ route('payroll.admin.tax-configurations.cess.store') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="company_id" value="{{ $companyId }}">
                                    <input type="hidden" name="financial_year" value="{{ $financialYear }}">
                                    <div class="form-group">
                                        <label>Cess Rate (%)</label>
                                        <input type="number" step="0.01" name="cess_rate" class="form-control"
                                            value="{{ $cess ? $cess->cess_rate : 4.0 }}" required>
                                    </div>
                                    <button class="btn btn-success">{{ __('Save Cess') }}</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <p class="text-muted">{{ __('Please select a company and financial year to configure tax settings.') }}
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection