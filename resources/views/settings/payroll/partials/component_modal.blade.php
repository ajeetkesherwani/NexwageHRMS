<div id="ComponentEditModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ trans('file.Edit') }}</h5>
                <button type="button" class="close component-modal-close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <span class="component_result_edit"></span>
            <div class="modal-body">
                <form id="component_form_edit" class="form-horizontal">
                    @csrf
                    <input type="hidden" name="hidden_id" id="component_hidden_id">
                    <input type="hidden" name="is_allowance_form" id="component_is_allowance_form" value="0">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{ trans('file.Company') }}</label>
                            <x-company-dropdown name="company_id_edit" id="component_company_id_edit" />
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{ __('Name') }} *</label>
                            <input type="text" name="name_edit" id="component_name_edit" class="form-control">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{ __('Code') }} *</label>
                            <input type="text" name="code_edit" id="component_code_edit" class="form-control text-uppercase">
                        </div>
                        <div class="col-md-4 form-group component-type-field">
                            <label>{{ __('Type') }}</label>
                            <select name="type_edit" id="component_type_edit" class="form-control selectpicker">
                                <option value="earning">{{ __('Earning') }}</option>
                                <option value="deduction">{{ __('Deduction') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group component-category-field">
                            <label>{{ __('Category') }}</label>
                            <select name="category_edit" id="component_category_edit" class="form-control selectpicker">
                                <option value="basic">{{ __('Basic') }}</option>
                                <option value="allowance">{{ __('Allowance') }}</option>
                                <option value="bonus">{{ __('Bonus') }}</option>
                                <option value="incentive">{{ __('Incentive') }}</option>
                                <option value="statutory_deduction">{{ __('Statutory') }}</option>
                                <option value="other">{{ __('Other') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{ __('Calculation') }}</label>
                            <select name="calculation_type_edit" id="component_calculation_type_edit" class="form-control selectpicker js-calc-type">
                                <option value="fixed">{{ __('Fixed') }}</option>
                                <option value="percentage">{{ __('Percentage') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group calc-base-field" style="display:none;">
                            <label>{{ __('Base code') }}</label>
                            <input type="text" name="calculation_base_edit" id="component_calculation_base_edit" class="form-control" placeholder="{{ __('e.g. BASIC') }}">
                            <small class="text-muted">{{ __('% of this component code') }}</small>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{ __('Default value') }}</label>
                            <input type="number" step="0.01" min="0" name="default_value_edit" id="component_default_value_edit" class="form-control">
                        </div>
                        <div class="col-md-12 form-group">
                            <label><input type="checkbox" name="is_taxable_edit" id="component_is_taxable_edit" value="1"> {{ __('Taxable') }}</label>
                            <label class="ml-3"><input type="checkbox" name="is_active_edit" id="component_is_active_edit" value="1"> {{ __('Active') }}</label>
                        </div>
                    </div>
                    <input type="submit" id="component_edit_submit" class="btn btn-success" value="{{ trans('file.Edit') }}">
                </form>
            </div>
        </div>
    </div>
</div>
