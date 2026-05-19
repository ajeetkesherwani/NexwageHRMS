@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="card mb-0">
            <div class="card-body">
                <h3 class="card-title">{{ __('Allowance Master') }}</h3>
                <p class="text-muted">{{ __('Define earning allowances (HRA, special allowance, etc.) used in salary structures.') }}</p>
                <form method="post" id="allowance_form" class="form-horizontal">
                    @csrf
                    <div class="row px-3 mb-2">
                        <div class="col-md-3">
                            <x-company-dropdown name="company_id" id="allowance_company_id" />
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="name" class="form-control" placeholder="{{ __('Allowance name') }}">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="code" class="form-control text-uppercase" placeholder="{{ __('Code e.g. HRA') }}">
                        </div>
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
                    </div>
                    <div class="row px-3 mb-2">
                        <div class="col-md-2">
                            <label class="d-block"><input type="checkbox" name="is_taxable" value="1" checked> {{ __('Taxable') }}</label>
                            <label class="d-block"><input type="checkbox" name="is_active" value="1" checked> {{ __('Active') }}</label>
                        </div>
                        <div class="col-md-2">
                            <input type="submit" id="allowance_submit" class="btn btn-success" value="{{ trans('file.Save') }}">
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <span class="allowance_result"></span>
    <div class="table-responsive">
        <table id="allowance-table" class="table">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Code') }}</th>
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
    'tableId' => 'allowance-table',
    'formId' => 'allowance_form',
    'resultClass' => 'allowance_result',
    'editClass' => 'allowance_edit',
    'deleteClass' => 'allowance_delete',
    'modalId' => 'ComponentEditModal',
    'indexRoute' => route('allowance_master.index'),
    'storeRoute' => route('allowance_master.store'),
    'updateRoute' => route('allowance_master.update'),
    'destroyRoute' => route('allowance_master.index'),
    'restoreRoute' => route('allowance_master.index'),
    'isAllowance' => true,
])
@endpush
