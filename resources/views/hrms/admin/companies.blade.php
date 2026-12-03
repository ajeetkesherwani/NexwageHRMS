@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-5">
                <div class="hrms-card">
                    <h4>{{ __('Create Company') }}</h4>
                    <p class="small text-muted">{{ __('Create a company account with login credentials and optional subscription plan.') }}</p>
                    <form method="POST" action="{{ route('hrms.companies.store') }}">
                        @csrf
                        <div class="form-group">
                            <label>{{ __('Company Name') }} *</label>
                            <input type="text" name="company_name" class="form-control" required value="{{ old('company_name') }}">
                        </div>
                        <div class="form-row">
                            <div class="col-md-6 form-group">
                                <label>{{ __('Company Type') }} *</label>
                                <select name="company_type" class="form-control" required>
                                    <option value="private_limited_company">{{ __('Private Limited Company') }}</option>
                                    <option value="sole_proprietorship">{{ __('Sole Proprietorship') }}</option>
                                    <option value="partnership">{{ __('Partnership') }}</option>
                                    <option value="limited_liability_partnership">{{ __('LLP') }}</option>
                                    <option value="public_limited_company">{{ __('Public Limited Company') }}</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ __('Location') }}</label>
                                <select name="location_id" class="form-control">
                                    <option value="">{{ __('Select Location') }}</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->location_name }} ({{ $loc->city }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="col-md-6 form-group">
                                <label>{{ __('Email') }} *</label>
                                <input type="email" name="email" class="form-control" required value="{{ old('email') }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ __('Phone') }} *</label>
                                <input type="text" name="contact_no" class="form-control" required value="{{ old('contact_no') }}">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="col-md-6 form-group">
                                <label>{{ __('Login Username') }} *</label>
                                <input type="text" name="username" class="form-control" required value="{{ old('username') }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ __('Login Password') }} *</label>
                                <input type="password" name="password" class="form-control" required minlength="4">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="col-md-6 form-group">
                                <label>{{ __('GSTIN') }}</label>
                                <input type="text" name="gstin" class="form-control" maxlength="15" value="{{ old('gstin') }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{ __('Subscription Plan') }}</label>
                                <select name="plan_id" class="form-control">
                                    <option value="">{{ __('None') }}</option>
                                    @foreach($plans as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }} ({{ number_format($p->price, 2) }}/{{ $p->interval }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <label>{{ __('Periods') }}</label>
                                <input type="number" name="periods" class="form-control" value="1" min="1" max="36">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('Create Company') }}</button>
                    </form>
                </div>
            </div>
            <div class="col-md-7">
                <div class="hrms-card">
                    <h4>{{ __('Registered Companies') }}</h4>
                    <table class="table table-sm hrms-table">
                        <thead>
                            <tr>
                                <th>{{ __('Company') }}</th>
                                <th>{{ __('Username') }}</th>
                                <th>{{ __('Plan') }}</th>
                                <th>{{ __('Expiry') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($companies as $c)
                                @php $exp = $c->subscription_expiry ? \Carbon\Carbon::parse($c->subscription_expiry) : null; @endphp
                                <tr>
                                    <td>
                                        <a href="javascript:void(0)" class="view-company-stats font-weight-bold text-primary"
                                           data-url="{{ route('hrms.companies.stats', $c->id) }}">
                                            {{ $c->company_name }}
                                        </a>
                                    </td>
                                    <td>{{ $c->username }}</td>
                                    <td>{{ optional($plans->firstWhere('id', $c->plan_id))->name ?? '-' }}</td>
                                    <td>
                                        @if($exp)
                                            <span class="{{ $exp->isPast() ? 'text-danger font-weight-bold' : '' }}">{{ $exp->format('d M Y') }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $c->is_active ? 'badge-success' : 'badge-danger' }}">
                                            {{ $c->is_active ? __('Active') : __('Inactive') }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="companyStatsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="statsCompanyTitle">{{ __('Company Usage & Activity') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <table class="table table-sm table-bordered mb-0" id="companyStatsTable">
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).on('click', '.view-company-stats', function () {
    var url = $(this).data('url');
    $('#statsCompanyTitle').text('{{ __("Loading...") }}');
    $('#companyStatsTable tbody').html('');
    $('#companyStatsModal').modal('show');
    $.getJSON(url, function (d) {
        $('#statsCompanyTitle').text(d.company_name + ' (' + d.username + ')');
        var rows = [
            ['{{ __("Status") }}', d.is_active ? '<span class="badge badge-success">{{ __("Active") }}</span>' : '<span class="badge badge-danger">{{ __("Inactive") }}</span>'],
            ['{{ __("Subscription Expiry") }}', d.subscription_expiry],
            ['{{ __("Total Employees") }}', d.total_employees + ' ({{ __("Active") }}: ' + d.active_employees + ')'],
            ['{{ __("Departments / Designations") }}', d.departments + ' / ' + d.designations],
            ['{{ __("Attendance Today") }}', d.attendance_today],
            ['{{ __("Total Leave Requests") }}', d.total_leaves],
            ['{{ __("Total Payslips Generated") }}', d.total_payslips],
            ['{{ __("Last Login") }}', d.last_login + ' (IP: ' + d.last_login_ip + ')']
        ];
        var html = rows.map(function (r) {
            return '<tr><th>' + r[0] + '</th><td>' + r[1] + '</td></tr>';
        }).join('');
        $('#companyStatsTable tbody').html(html);
    });
});
</script>
@endpush
