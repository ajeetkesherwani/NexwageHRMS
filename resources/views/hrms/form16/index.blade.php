@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4>{{ __('Form 16 (Part B) & Form 12BA') }}</h4>
            <p class="small text-muted">{{ __('Generated from processed payroll of the selected financial year. Part A (TDS certificate) is downloaded from the TRACES portal; attach it with Part B generated here.') }}</p>
            <form method="GET" class="form-inline mb-3">
                <select name="company_id" class="form-control mr-2" onchange="this.form.submit()"><option value="">{{ __('All branches') }}</option>
                    @foreach($companies as $c)<option value="{{ $c->id }}" @selected($companyId == $c->id)>{{ $c->company_name }}</option>@endforeach</select>
                <label class="mr-2">{{ __('Financial Year') }}</label>
                <select id="fy" class="form-control">@foreach($years as $y)<option value="{{ $y->id }}" @selected($y->is_current)>{{ $y->name }}</option>@endforeach</select>
            </form>
            <div class="table-responsive"><table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Employee') }}</th><th>{{ __('Emp ID') }}</th><th>{{ __('Download') }}</th></tr></thead>
                <tbody>
                @forelse($employees as $e)
                    <tr>
                        <td>{{ $e->first_name }} {{ $e->last_name }}</td><td>{{ $e->staff_id }}</td>
                        <td>
                            <a class="btn btn-sm btn-primary f16" data-href="{{ route('hrms.form16.download', ['part-b', $e->id]) }}" href="#"><i class="fa fa-download"></i> Form 16 Part B</a>
                            <a class="btn btn-sm btn-info f16" data-href="{{ route('hrms.form16.download', ['12ba', $e->id]) }}" href="#"><i class="fa fa-download"></i> Form 12BA</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted">{{ __('No employees') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>
    document.querySelectorAll('.f16').forEach(function (a) {
        a.addEventListener('click', function (ev) {
            ev.preventDefault();
            var fy = document.getElementById('fy');
            window.location = a.dataset.href + (fy && fy.value ? '?financial_year_id=' + fy.value : '');
        });
    });
</script>
@endpush
