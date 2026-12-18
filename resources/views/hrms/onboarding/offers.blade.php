@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4>{{ $edit ? __('Edit Offer Letter') : __('Generate Offer Letter') }}</h4>
            <form method="POST" action="{{ route('hrms.offers.save') }}">
                @csrf
                @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
                <div class="row">
                    <div class="col-md-3 form-group"><label>{{ __('Branch') }} *</label>
                        <select name="company_id" id="offer_company_id" class="form-control" required>
                            @foreach($companies as $c)<option value="{{ $c->id }}" @selected(old('company_id', $edit->company_id ?? null) == $c->id)>{{ $c->company_name }}</option>@endforeach
                        </select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Candidate Name') }} *</label>
                        <input name="candidate_name" class="form-control" required value="{{ old('candidate_name', $edit->candidate_name ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Email') }}</label>
                        <input type="email" name="candidate_email" class="form-control" value="{{ old('candidate_email', $edit->candidate_email ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Phone') }}</label>
                        <input name="candidate_phone" class="form-control" value="{{ old('candidate_phone', $edit->candidate_phone ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Designation') }}</label>
                        <select name="designation_id" id="offer_designation_id" class="form-control"><option value="">--</option>
                            @foreach($designations as $d)<option value="{{ $d->id }}" data-company="{{ $d->company_id }}" @selected(old('designation_id', $edit->designation_id ?? null) == $d->id)>{{ $d->designation_name }}</option>@endforeach
                        </select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Designation title (override)') }}</label>
                        <input name="designation_title" class="form-control" value="{{ old('designation_title', $edit->designation_title ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Department') }}</label>
                        <select name="department_id" id="offer_department_id" class="form-control"><option value="">--</option>
                            @foreach($departments as $d)<option value="{{ $d->id }}" data-company="{{ $d->company_id }}" @selected(old('department_id', $edit->department_id ?? null) == $d->id)>{{ $d->department_name }}</option>@endforeach
                        </select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Annual CTC (INR)') }} *</label>
                        <input type="number" step="0.01" min="0" name="annual_ctc" class="form-control" required value="{{ old('annual_ctc', $edit->annual_ctc ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Joining Date') }}</label>
                        <input type="date" name="joining_date" class="form-control" value="{{ old('joining_date', $edit->joining_date ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Offer valid until') }}</label>
                        <input type="date" name="valid_until" class="form-control" value="{{ old('valid_until', $edit->valid_until ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Probation (months)') }}</label>
                        <input type="number" min="0" max="36" name="probation_months" class="form-control" value="{{ old('probation_months', $edit->probation_months ?? 6) }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Template') }}</label>
                        <select name="template_id" class="form-control">
                            @if($edit)<option value="">{{ __('Keep current letter text') }}</option>@endif
                            @foreach($templates as $t)<option value="{{ $t->id }}" @selected(old('template_id', $edit->template_id ?? null) == $t->id)>{{ $t->name }}</option>@endforeach
                        </select>
                        <small class="text-muted"><a href="{{ route('hrms.templates.index') }}">{{ __('Manage templates') }}</a></small></div>
                    <div class="col-md-12 form-group"><label>{{ __('Candidate Address') }}</label>
                        <textarea name="candidate_address" class="form-control" rows="2">{{ old('candidate_address', $edit->candidate_address ?? '') }}</textarea></div>
                </div>
                <button class="btn btn-primary">{{ __('Save & Generate') }}</button>
                @if($edit)<a href="{{ route('hrms.offers.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>@endif
            </form>
        </div>

        <div class="hrms-card">
            <h4>{{ __('Offer Letters') }}</h4>
            <div class="table-responsive">
                <table class="table table-sm hrms-table">
                    <thead><tr><th>{{ __('Ref') }}</th><th>{{ __('Candidate') }}</th><th>{{ __('Designation') }}</th><th>{{ __('CTC') }}</th><th>{{ __('Joining') }}</th><th>{{ __('Status') }}</th><th>{{ __('Action') }}</th></tr></thead>
                    <tbody>
                    @forelse($offers as $o)
                        <tr>
                            <td>{{ $o->reference_no }}</td>
                            <td>{{ $o->candidate_name }}<br><small class="text-muted">{{ $o->candidate_email }}</small></td>
                            <td>{{ $o->designation_title ?: ($o->designation->designation_name ?? '-') }}</td>
                            <td>{{ number_format($o->annual_ctc, 2) }}</td>
                            <td>{{ $o->joining_date }}</td>
                            <td>@include('hrms._status', ['s' => $o->status])</td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-info" href="{{ route('hrms.offers.show', $o->id) }}" title="{{ __('View') }}"><i class="fa fa-eye"></i></a>
                                <a class="btn btn-sm btn-success" href="{{ route('hrms.offers.pdf', $o->id) }}" title="PDF"><i class="fa fa-download"></i></a>
                                <a class="btn btn-sm btn-primary" href="{{ route('hrms.offers.index', ['edit' => $o->id]) }}"><i class="fa fa-pencil"></i></a>
                                <form method="POST" action="{{ route('hrms.offers.status', $o->id) }}" class="hrms-inline">@csrf
                                    <select name="status" class="form-control form-control-sm d-inline-block" style="width:auto" onchange="this.form.submit()">
                                        @foreach(['draft','sent','accepted','rejected','withdrawn'] as $s)<option value="{{ $s }}" @selected($o->status === $s)>{{ ucfirst($s) }}</option>@endforeach
                                    </select></form>
                                <form method="POST" action="{{ route('hrms.offers.delete', $o->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf
                                    <button class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">{{ __('No offer letters yet') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <small class="text-muted">{{ __('Marking an offer as "Accepted" automatically starts the pre-boarding checklist for the candidate.') }}</small>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    function filterOfferDropdowns() {
        var companyId = $('#offer_company_id').val();
        ['#offer_designation_id', '#offer_department_id'].forEach(function (sel) {
            var $el = $(sel);
            var currentVal = $el.val();
            var keepCurrent = false;
            $el.find('option').each(function () {
                var $opt = $(this);
                var optCompany = $opt.attr('data-company');
                if (!optCompany || String(optCompany) === String(companyId)) {
                    $opt.show().prop('disabled', false);
                    if (String($opt.val()) === String(currentVal)) keepCurrent = true;
                } else {
                    $opt.hide().prop('disabled', true);
                }
            });
            if (!keepCurrent) {
                $el.val('');
            }
        });
    }

    $('#offer_company_id').on('change', filterOfferDropdowns);
    filterOfferDropdowns();
})();
</script>
@endpush
