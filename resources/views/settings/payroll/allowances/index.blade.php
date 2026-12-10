@extends('layout.main')
@section('content')
    <section>
        <div class="container-fluid">
            <div class="card mb-0">
                <div class="card-body">
                    <h3 class="card-title">{{ __('Allowance Master') }}</h3>
                    <p class="text-muted">
                        {{ __('Branch-wise earning allowances (HRA, food/meal, conveyance, etc.) with frequency and per-unit rules.') }}
                    </p>
                    <form method="post" id="allowance_form" class="form-horizontal">
                        @csrf
                        <div class="row px-3 mb-2">
                            <div class="col-md-2">
                                <x-company-dropdown />
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="name" class="form-control"
                                    placeholder="{{ __('Allowance name') }}">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="code" class="form-control text-uppercase"
                                    placeholder="{{ __('Code e.g. MEAL') }}">
                            </div>
                            @include('settings.payroll.partials.payroll_master_fields', [
                                'suffix' => '',
                                'idPrefix' => 'allowance_',
                            ])
                        </div>
                        <div class="row px-3 mb-2">
                            <div class="col-md-3">
                                <label class="d-block"><input type="checkbox" name="is_taxable" value="1" checked>
                                    {{ __('Taxable') }}</label>
                                <label class="d-block"><input type="checkbox" name="is_active" value="1" checked>
                                    {{ __('Active') }}</label>
                            </div>
                            <div class="col-md-2">
                                <input type="submit" id="allowance_submit" class="btn btn-success"
                                    value="{{ trans('file.Save') }}">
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
                        <th>{{ __('Frequency') }}</th>
                        <th>{{ __('Basis') }}</th>
                        <th>{{ __('Default (mo.)') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Company') }}</th>
                        <th class="not-exported">{{ trans('file.action') }}</th>
                    </tr>
                </thead>
            </table>
        </div>

        @include('settings.payroll.partials.component_modal', [
            'prefix' => 'component',
            'isAllowanceModal' => true,
        ])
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
