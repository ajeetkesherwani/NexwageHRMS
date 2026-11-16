@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="mb-3">
            <a href="{{ route('hrms.offers.index') }}" class="btn btn-outline-primary">{{ __('Offer Letters') }}</a>
            <a href="{{ route('hrms.checklist.index') }}" class="btn btn-outline-primary">{{ __('Pre-boarding Checklist Setup') }}</a>
            <a href="{{ route('hrms.probation.index') }}" class="btn btn-outline-primary">{{ __('Probation & Confirmation') }}</a>
            <a href="{{ route('hrms.idcards.index') }}" class="btn btn-outline-primary">{{ __('Digital ID Cards') }}</a>
        </div>

        <div class="hrms-card">
            <h4>{{ __('Start Onboarding') }}</h4>
            <form method="POST" action="{{ route('hrms.onboarding.store') }}">@csrf
                <div class="row">
                    <div class="col-md-3 form-group"><label>{{ __('Branch') }} *</label>
                        <select name="company_id" class="form-control" required>@foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->company_name }}</option>@endforeach</select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Existing employee (optional)') }}</label>
                        <select name="employee_id" class="form-control"><option value="">-- {{ __('New candidate') }} --</option>
                            @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->first_name }} {{ $e->last_name }} ({{ $e->staff_id }})</option>@endforeach</select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Candidate Name') }}</label><input name="candidate_name" class="form-control" value="{{ old('candidate_name') }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Email') }}</label><input type="email" name="email" class="form-control" value="{{ old('email') }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Phone') }}</label><input name="phone" class="form-control" value="{{ old('phone') }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Joining Date') }}</label><input type="date" name="joining_date" class="form-control" value="{{ old('joining_date') }}"></div>
                    <div class="col-md-6 form-group"><label>{{ __('Notes') }}</label><input name="notes" class="form-control" value="{{ old('notes') }}"></div>
                </div>
                <button class="btn btn-primary">{{ __('Create') }}</button>
            </form>
        </div>

        <div class="hrms-card">
            <h4>{{ __('Onboarding Pipeline') }}</h4>
            <div class="table-responsive"><table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Candidate') }}</th><th>{{ __('Branch') }}</th><th>{{ __('Joining') }}</th><th>{{ __('Progress') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($onboardings as $o)
                    @php $pct = $o->progress(); @endphp
                    <tr>
                        <td>{{ $o->candidate_name }}<br><small class="text-muted">{{ $o->email }}</small></td>
                        <td>{{ $o->company->company_name ?? '' }}</td>
                        <td>{{ $o->joining_date }}</td>
                        <td style="min-width:160px"><div class="progress"><div class="progress-bar bg-success" style="width: {{ $pct }}%">{{ $pct }}%</div></div></td>
                        <td>@include('hrms._status', ['s' => $o->status])</td>
                        <td><a class="btn btn-sm btn-info" href="{{ route('hrms.onboarding.show', $o->id) }}">{{ __('Open') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">{{ __('No onboarding in progress') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</section>
@endsection
