<div class="container-fluid">
    <div class="card mb-0">
        <div class="card-body">           
            <h3 class="card-title">{{__('Add Salary Variable')}}</h3>
            <form method="post" id="salary_variable_form" class="form-horizontal" >
                @csrf
                <div class="row px-3 mb-2">
                    <div class="col-md-3">
                        <x-company-dropdown name="company_id" id="salary_variable_company_id" />
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="variable_name" id="variable_name" class="form-control"
                               placeholder="{{__('Variable Name (e.g. Deduction Basis)')}}">
                    </div>
                    <div class="col-md-3">
                        <select name="variable_type" id="variable_type" class="form-control selectpicker">
                            <option value="earning">{{__('Earning')}}</option>
                            <option value="deduction">{{__('Deduction')}}</option>
                            <option value="general">{{__('General')}}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="text" name="variable_value" id="variable_value" class="form-control"
                               placeholder="{{__('Value (e.g. 26)')}}">
                    </div>
                    <div class="col-md-1">
                        <input type="submit" name="salary_variable_submit" id="salary_variable_submit" class="btn btn-success" value={{trans("file.Save")}}>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<span class="salary_variable_result"></span>
<div class="table-responsive">
    <table id="salary_variable-table" class="table ">
        <thead>
        <tr>
            <th>{{__('Variable Name')}}</th>
            <th>{{__('Type')}}</th>
            <th>{{__('Value')}}</th>
            <th>{{__('Branch')}}</th>
            <th class="not-exported">{{trans('file.action')}}</th>
        </tr>
        </thead>

    </table>
</div>

<div id="SalaryVariableEditModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 id="SalaryVariableModalLabel" class="modal-title">{{trans('file.Edit')}}</h5>

                <button type="button" data-dismiss="modal" id="salary_variable_close" aria-label="Close" class="close"><span
                            aria-hidden="true">×</span></button>
            </div>
            <span class="salary_variable_result_edit"></span>

            <div class="modal-body">
                <form method="post" id="salary_variable_form_edit" class="form-horizontal" enctype="multipart/form-data" >

                    @csrf
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{trans('file.Branch')}}</label>
                            <x-company-dropdown name="company_id_edit" id="salary_variable_company_id_edit" />
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Variable Name')}} *</label>
                            <input type="text" name="variable_name_edit" id="variable_name_edit"  class="form-control"
                                   placeholder="{{__('Variable Name')}}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Variable Type')}} *</label>
                            <select name="variable_type_edit" id="variable_type_edit" class="form-control selectpicker">
                                <option value="earning">{{__('Earning')}}</option>
                                <option value="deduction">{{__('Deduction')}}</option>
                                <option value="general">{{__('General')}}</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Value')}} *</label>
                            <input type="text" name="variable_value_edit" id="variable_value_edit"  class="form-control"
                                   placeholder="{{__('Value')}}">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <input type="hidden" name="hidden_salary_variable_id" id="hidden_salary_variable_id" />
                            <input type="submit" name="salary_variable_edit_submit" id="salary_variable_edit_submit" class="btn btn-success" value={{trans("file.Edit")}} />
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
