@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4>{{ __('Digital ID Cards') }}</h4>
            <form method="GET" class="form-inline mb-3">
                <select name="company_id" class="form-control mr-2" onchange="this.form.submit()"><option value="">{{ __('All branches') }}</option>
                    @foreach($companies as $c)<option value="{{ $c->id }}" @selected($companyId == $c->id)>{{ $c->company_name }}</option>@endforeach</select>
            </form>
            <form method="POST" action="{{ route('hrms.idcards.print') }}" target="_blank">@csrf
                <div class="mb-2">
                    <label class="mr-3"><input type="checkbox" onclick="document.querySelectorAll('.idc').forEach(c=>c.checked=this.checked)"> {{ __('Select all') }}</label>
                    <button class="btn btn-primary btn-sm"><i class="fa fa-print"></i> {{ __('Print selected ID cards') }}</button>
                </div>
                <div class="table-responsive"><table class="table table-sm hrms-table">
                    <thead><tr><th></th><th>{{ __('Employee') }}</th><th>{{ __('ID') }}</th><th>{{ __('Designation') }}</th><th>{{ __('Department') }}</th><th>{{ __('Blood Group') }}</th><th></th></tr></thead>
                    <tbody>
                    @foreach($employees as $e)
                        <tr>
                            <td><input type="checkbox" class="idc" name="employee_ids[]" value="{{ $e->id }}"></td>
                            <td>{{ $e->first_name }} {{ $e->last_name }}</td><td>{{ $e->staff_id }}</td>
                            <td>{{ $e->designation->designation_name ?? '' }}</td><td>{{ $e->department->department_name ?? '' }}</td>
                            <td>{{ $e->blood_grp }}</td>
                            <td><a class="btn btn-sm btn-info" target="_blank" href="{{ route('hrms.idcards.show', $e->id) }}"><i class="fa fa-id-card"></i> {{ __('View') }}</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            </form>
        </div>
    </div>
</section>
@endsection
