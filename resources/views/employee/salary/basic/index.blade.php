@php
    $defaultHraCity = ($employee->hra_residence_city_type ?? 'non_metro');
@endphp

<section>

    <span id="allowance_general_result"></span>

    <div class="mb-3">
        @can('set-salary')
            <button type="button" class="btn btn-info" name="create_record" id="create_basic_salary_record"><i
                    class="fa fa-plus"></i>{{__('Add Basic Salary')}}</button>
        @endcan
    </div>

    <div class="row">
        <div class="table-responsive">
            <table id="basic_table" class="table ">
                <thead>
                    <tr>
                        <th>{{__('Month-Year')}}</th>
                        <th>{{__('Payslip Type')}}</th>
                        @if(config('variable.currency_format') == 'suffix')
                            <th>{{__('CTC')}} ({{config('variable.currency')}})</th>
                            <th>{{__('Basic Salary')}} ({{config('variable.currency')}})</th>
                            <th>{{__('LOP Basic')}} ({{config('variable.currency')}})</th>
                            <th>{{__('HRA')}} ({{config('variable.currency')}})</th>
                            <th>{{__('Total Primary Allowances')}} ({{config('variable.currency')}})</th>
                        @else
                            <th>({{config('variable.currency')}}) {{__('CTC')}}</th>
                            <th>({{config('variable.currency')}}) {{__('Basic Salary')}}</th>
                            <th>({{config('variable.currency')}}) {{__('LOP Basic')}}</th>
                            <th>({{config('variable.currency')}}) {{__('HRA')}}</th>
                            <th>({{config('variable.currency')}}) {{__('Total Primary Allowances')}}</th>
                        @endif
                        <th>{{__('City (HRA)')}}</th>
                        <th class="not-exported">{{trans('file.action')}}</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <div id="basicSalaryformModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 id="exampleModalLabel" class="modal-title">{{__('Add Salary')}}</h5>
                    <button type="button" data-dismiss="modal" id="close" aria-label="Close" class="allowance-close"><i
                            class="dripicons-cross"></i></button>
                </div>

                <div class="modal-body">
                    <span id="basic_salary_form_result"></span>
                    <form method="post" id="basic_salary_sample_form" class="form-horizontal" autocomplete="off">

                        @csrf

                        <input type="hidden" name="employee_id" id="employee_id">

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('Month-Year')}} *</label>
                                <input type="month" name="month_year" id="month_year_edit" class="form-control"
                                    required>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('Payslip Type')}} *</label>
                                <select name="payslip_type" id="payslip_type_edit" required
                                    class="selectpicker form-control"
                                    title="{{__('Selecting', ['key' => __('Payslip Type')])}}...">
                                    <option value="Monthly">{{__('Monthly Payslip')}}</option>
                                    <option value="Hourly">{{__('Hourly Payslip')}}</option>
                                </select>
                            </div>

                            <div class="col-md-6 form-group">
                                @if(config('variable.currency_format') == 'suffix')
                                    <label>{{__('CTC (Cost to Company)')}} ({{config('variable.currency')}})</label>
                                @else
                                    <label>({{config('variable.currency')}}) {{__('CTC (Cost to Company)')}}</label>
                                @endif
                                <input type="number" step="0.01" min="0" name="ctc" id="ctc_edit"
                                    placeholder="{{__('Annual or monthly CTC as per your policy')}}"
                                    class="form-control">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('HRA city type')}} *</label>
                                <select name="hra_city_type" id="basic_salary_hra_city_type" required
                                    class="selectpicker form-control" title="{{__('Select...')}}">
                                    <option value="non_metro" @selected($defaultHraCity === 'non_metro')>
                                        {{__('Non-metro (40% of basic)')}}</option>
                                    <option value="metro" @selected($defaultHraCity === 'metro')>
                                        {{__('Metro (50% of basic)')}}</option>
                                </select>
                            </div>

                            <div class="col-md-6 form-group">
                                @if(config('variable.currency_format') == 'suffix')
                                    <label>{{__('Basic Salary')}} ({{config('variable.currency')}})</label>
                                @else
                                    <label>({{config('variable.currency')}}) {{__('Basic Salary')}}</label>
                                @endif
                                <input type="number" step="0.01" min="0" name="basic_salary" id="basic_salary_edit"
                                    placeholder="{{__('Fixed basic salary')}}" class="form-control">
                            </div>

                            <div class="col-md-6 form-group">
                                @if(config('variable.currency_format') == 'suffix')
                                    <label>{{__('LOP Basic')}} ({{config('variable.currency')}})</label>
                                @else
                                    <label>({{config('variable.currency')}}) {{__('LOP Basic')}}</label>
                                @endif
                                <input type="number" step="0.01" min="0" name="lop_basic" id="lop_basic_edit"
                                    placeholder="{{__('Basic salary for LOP calculation')}}" class="form-control">
                            </div>

                            <div class="col-md-6 form-group">
                                @if(config('variable.currency_format') == 'suffix')
                                    <label>{{__('HRA')}} ({{config('variable.currency')}})</label>
                                @else
                                    <label>({{config('variable.currency')}}) {{__('HRA')}}</label>
                                @endif
                                <input type="number" step="0.01" min="0" name="hra_amount" id="hra_amount_edit"
                                    placeholder="{{__('0.00')}}" class="form-control">
                                <small
                                    class="text-muted">{{ __('Auto-filled from basic and city; you can increase or decrease before save.') }}</small>
                            </div>

                            <div class="col-md-6 form-group">
                                @if(config('variable.currency_format') == 'suffix')
                                    <label>{{__('Total Primary Allowances')}} ({{config('variable.currency')}})</label>
                                @else
                                    <label>({{config('variable.currency')}}) {{__('Total Primary Allowances')}}</label>
                                @endif
                                <input type="number" step="0.01" min="0" name="total_primary_allowances" id="total_primary_allowances_edit"
                                    placeholder="{{__('Total of primary allowances')}}" class="form-control">
                            </div>

                            <div class="container">
                                <br><br>
                                <div class="form-group" align="center">
                                    <input type="hidden" name="action" id="basic_salary_action" />
                                    <input type="hidden" name="hidden_id" id="basic_salary_hidden_id" />
                                    <input type="submit" name="action_button" id="basic_salary_action_button"
                                        class="btn btn-warning" value={{trans('file.Add')}} />
                                </div>
                            </div>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>


    <div id="confirmModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">{{trans('file.Confirmation')}}</h2>
                    <button type="button" class="basic_salary-close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <h4 align="center" id="confirmMessage">{{__('Are you sure to delete this data?')}}</h4>
                </div>
                <div class="modal-footer">
                    <button type="button" id="ok_button" class="btn btn-danger basic-ok">{{trans('file.Yes')}}</button>
                    <button type="button" class="basic_salary-close btn btn-secondary"
                        data-dismiss="modal">{{trans('file.Cancel')}}</button>
                </div>
            </div>
        </div>
    </div>


</section>