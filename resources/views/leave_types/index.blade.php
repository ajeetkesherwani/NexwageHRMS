@extends('layout.main')

@section('content')
<section>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header border-bottom">
                    <h5 class="card-title">{{ __('Leave Types Management') }}</h5>
                    <div class="d-flex justify-content-between align-items-center">
                        <form method="GET" action="{{ route('leave_type.index') }}" class="form-inline">
                            <label class="mr-2">{{ __('Filter by Branch/Company') }}:</label>
                            <select name="company_id" class="form-control mr-2" onchange="this.form.submit()">
                                <option value="">{{ __('All') }}</option>
                                @foreach($companies as $company)
                                    <option value="{{ $company->id }}" {{ request('company_id') == $company->id ? 'selected' : '' }}>
                                        {{ $company->company_name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                        <a href="{{ route('leave_type.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> {{ __('Add Leave Type') }}</a>
                    </div>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>{{ __('Branch/Company') }}</th>
                                    <th>{{ __('Leave Code') }}</th>
                                    <th>{{ __('Name') }}</th>
                                    <th>{{ __('Frequency') }}</th>
                                    <th>{{ __('Allocation') }}</th>
                                    <th>{{ __('Accrual') }}</th> 
                                    <th>{{ __('Carry Forward') }}</th>
                                    <th>{{ __('Pro Rata') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($leaveTypes as $leaveType)
                                    <tr>
                                        <td>{{ $leaveType->company->company_name ?? __('Global') }}</td>
                                        <td>{{ $leaveType->leave_code ?? 'N/A' }}</td>
                                        <td>{{ $leaveType->leave_type }}</td>
                                        <td>{{ ucfirst($leaveType->allocation_frequency) }}</td>
                                        <td>{{ $leaveType->allocation_value }}</td>
                                        <td>{!! $leaveType->is_accrual_based ? '<span class="badge badge-success">Yes (' . $leaveType->accrual_per_month . ')</span>' : '<span class="badge badge-danger">No</span>' !!}</td>
                                        <td>{!! $leaveType->carry_forward_allowed ? '<span class="badge badge-success">Yes (' . $leaveType->max_carry_forward . ')</span>' : '<span class="badge badge-danger">No</span>' !!}</td>
                                        <td>{!! $leaveType->pro_rata_applicable ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-danger">No</span>' !!}</td>
                                        <td>
                                            <a href="{{ route('leave_type.edit', $leaveType->id) }}" class="btn btn-sm btn-info text-white"><i class="fa fa-edit"></i></a>
                                            <form action="{{ route('leave_type.destroy', $leaveType->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('{{ __('Are you sure? This delete is permanent.') }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center">{{ __('No leave types found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $leaveTypes->links() }}
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
