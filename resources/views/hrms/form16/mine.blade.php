@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4>{{ __('My Form 16 / Form 12BA') }}</h4>
            <table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Financial Year') }}</th><th>{{ __('Download') }}</th></tr></thead>
                <tbody>
                @forelse($years as $y)
                    <tr><td>{{ $y->name }}</td>
                        <td><a class="btn btn-sm btn-primary" href="{{ route('hrms.form16.download', ['part-b', $employee->id, 'financial_year_id' => $y->id]) }}"><i class="fa fa-download"></i> Form 16 Part B</a>
                            <a class="btn btn-sm btn-info" href="{{ route('hrms.form16.download', ['12ba', $employee->id, 'financial_year_id' => $y->id]) }}"><i class="fa fa-download"></i> Form 12BA</a></td></tr>
                @empty
                    <tr><td colspan="2" class="text-muted text-center">{{ __('No financial year configured') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
