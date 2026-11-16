@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="card mb-0">
            <div class="card-body">
                <h3 class="card-title">{{ __('Payroll Components') }}</h3>
                <p class="text-muted">{{ __('Master list of salary earning and deduction components for payroll.') }}</p>
                <form method="post" id="component_form" class="form-horizontal">
                    @csrf
                    <div class="row px-3 mb-2">
                        <div class="col-md-3">
                            <x-company-dropdown name="company_id" id="component_company_id" />
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="name" class="form-control" placeholder="{{ __('Name') }}">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="code" class="form-control text-uppercase" placeholder="{{ __('Code e.g. BASIC') }}">
                        </div>
                        <div class="col-md-2">
                            <select name="type" class="form-control selectpicker">
                                <option value="earning">{{ __('Earning') }}</option>
                                <option value="deduction">{{ __('Deduction') }}</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="category" class="form-control selectpicker">
                                <option value="basic">{{ __('Basic') }}</option>
                                <option value="allowance">{{ __('Allowance') }}</option>
                                <option value="bonus">{{ __('Bonus') }}</option>
                                <option value="incentive">{{ __('Incentive') }}</option>
                                <option value="statutory_deduction">{{ __('Statutory') }}</option>
                                <option value="other">{{ __('Other') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="row px-3 mb-2">
                        <div class="col-md-2">
                            <select name="calculation_type" class="form-control selectpicker js-calc-type">
                                <option value="fixed">{{ __('Fixed') }}</option>
                                <option value="percentage">{{ __('Percentage') }}</option>
                            </select>
                        </div>
                        <div class="col-md-2 calc-base-field" style="display:none;">
                            <input type="text" name="calculation_base" class="form-control" placeholder="{{ __('Base code e.g. BASIC') }}">
                            <small class="text-muted d-block">{{ __('% of this component') }}</small>
                        </div>
                        <div class="col-md-2">
                            <input type="number" step="0.01" min="0" name="default_value" class="form-control" placeholder="{{ __('Default value') }}">
                        </div>
                        <div class="col-md-2">
                            <select name="payment_frequency" class="form-control selectpicker" title="{{ __('Payment frequency') }}">
                                <option value="monthly" selected>{{ __('Monthly') }}</option>
                                <option value="quarterly">{{ __('Quarterly') }}</option>
                                <option value="half_yearly">{{ __('Half yearly') }}</option>
                                <option value="annual">{{ __('Annual') }}</option>
                                <option value="one_time">{{ __('One time') }}</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="number" min="0" name="payslip_order" class="form-control" placeholder="{{ __('Payslip order') }}" value="0">
                        </div>
                        <div class="col-md-2">
                            <label class="d-block"><input type="checkbox" name="is_taxable" value="1" checked> {{ __('Taxable') }}</label>
                            <label class="d-block"><input type="checkbox" name="is_active" value="1" checked> {{ __('Active') }}</label>
                        </div>
                        <div class="col-md-2">
                            <input type="submit" id="component_submit" class="btn btn-success" value="{{ trans('file.Save') }}">
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <span class="component_result"></span>
    <div class="table-responsive">
        <table id="component-table" class="table">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Code') }}</th>
                    <th>{{ __('Type') }}</th>
                    <th>{{ __('Category') }}</th>
                    <th>{{ __('Calc') }}</th>
                    <th>{{ __('Default') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ trans('file.Branch') }}</th>
                    <th class="not-exported">{{ trans('file.action') }}</th>
                </tr>
            </thead>
        </table>
    </div>

    @include('settings.payroll.partials.component_modal', ['prefix' => 'component'])
</section>
@endsection

@push('scripts')
@include('settings.payroll.partials.component_js', [
    'tableId' => 'component-table',
    'formId' => 'component_form',
    'resultClass' => 'component_result',
    'editClass' => 'component_edit',
    'deleteClass' => 'component_delete',
    'modalId' => 'ComponentEditModal',
    'indexRoute' => route('salary_components.index'),
    'storeRoute' => route('salary_components.store'),
    'updateRoute' => route('salary_components.update'),
    'destroyRoute' => route('salary_components.index'),
    'restoreRoute' => route('salary_components.index'),
    'isAllowance' => false,
])
@endpush
