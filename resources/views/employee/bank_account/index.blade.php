<section>

    <span id="bank_account_general_result"></span>


    <div class="container-fluid">
        @if(auth()->user()->can('store-details-employee') || auth()->user()->id == $employee->id)
            <button type="button" class="btn btn-info" name="create_record" id="create_bank_account_record"><i
                        class="fa fa-plus"></i>{{__('Add Bank Account')}}</button>
        @endif
    </div>


    <div class="table-responsive">
        <table id="bank_account-table" class="table ">
            <thead>
            <tr>
                <th>{{__('Account Holder Name')}}</th>
                <th>{{__('Account Number')}}</th>
                <th>{{__('Bank Name')}}</th>
                <th>{{__('Branch Name')}}</th>
                <th>{{__('IFSC Code')}}</th>
                <th>{{__('Account Type')}}</th>
                <th class="not-exported">{{trans('file.action')}}</th>
            </tr>
            </thead>

        </table>
    </div>


    <div id="BankAccountformModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 id="exampleModalLabel" class="modal-title">{{__('Add Bank Account')}}</h5>
                    <button type="button" data-dismiss="modal" id="close" aria-label="Close" class="bank-close"><i class="dripicons-cross"></i></button>
                </div>

                <div class="modal-body">
                    <span id="bank_account_form_result"></span>
                    <form method="bank_code" id="bank_account_sample_form" class="form-horizontal" autocomplete="off">

                        @csrf
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('Account Holder Name')}} *</label>
                                <input type="text" name="account_title" id="bank_account_title"
                                       placeholder="{{__('Account Holder Name')}}"
                                       pattern="[A-Za-z\s]+"
                                       title="{{__('Account Holder Name must contain only letters and spaces.')}}"
                                       oninput="this.value=this.value.replace(/[^A-Za-z\s]/g,'')"
                                       required class="form-control">
                            </div>


                            <div class="col-md-6 form-group">
                                <label>{{__('Account Number')}} *</label>
                                <input type="text" name="account_number" id="bank_account_number" required
                                       pattern="[0-9]{9,18}" maxlength="18"
                                       title="{{__('Account Number must be 9 to 18 digits.')}}"
                                       oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                                       autocomplete="off" class="form-control" placeholder="{{__('Account Number')}}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('Bank Name')}} *</label>
                                <input type="text" name="bank_name" id="bank_bank_name" required autocomplete="off"
                                       pattern="[A-Za-z\s.&-]+"
                                       title="{{__('Bank Name must contain only letters, spaces, dots, &, or hyphens.')}}"
                                       class="form-control" placeholder="{{__('Bank Name')}}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('Branch Name')}} *</label>
                                <input type="text" name="bank_branch" id="bank_bank_branch"
                                       placeholder="{{__('Branch Name')}}"
                                       pattern="[A-Za-z0-9\s.,-]{2,}"
                                       title="{{__('Branch Name must be at least 2 characters (letters, numbers, spaces, dots, commas, hyphens).')}}"
                                       required class="form-control">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('IFSC Code')}} *</label>
                                <input type="text" name="bank_code" id="bank_bank_code" placeholder="{{__('e.g. SBIN0000456')}}"
                                       pattern="[A-Za-z]{4}0[A-Za-z0-9]{6}" maxlength="11"
                                       title="{{__('11-character IFSC Code: 4 letters + 0 + 6 alphanumeric characters (e.g., SBIN0000456).')}}"
                                       oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')"
                                       required class="form-control">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('Account Type')}} *</label>
                                <select name="account_type" id="bank_account_type" required class="form-control selectpicker">
                                    <option value="">{{__('Select Account Type')}}</option>
                                    <option value="Savings">{{__('Savings')}}</option>
                                    <option value="Current">{{__('Current')}}</option>
                                    <option value="Salary">{{__('Salary')}}</option>
                                </select>
                            </div>


                            <div class="container">
                                <div class="form-group" align="center">
                                    <input type="hidden" name="action" id="bank_account_action"/>
                                    <input type="hidden" name="hidden_id" id="bank_account_hidden_id"/>
                                    <input type="submit" name="action_button" id="bank_account_action_button"
                                           class="btn btn-warning" value={{trans('file.Add')}} />
                                </div>
                            </div>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>

    <div class="modal fade confirmModal" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">{{trans('file.Confirmation')}}</h2>
                    <button type="button" class="bank-close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <h4 align="center" style="margin:0;">{{__('Are you sure you want to remove this data?')}}</h4>
                </div>
                <div class="modal-footer">
                    <button type="button" name="ok_button"  class="btn btn-danger bank-ok">{{trans('file.OK')}}</button>
                    <button type="button" class="bank-close btn-default" data-dismiss="modal">{{trans('file.Cancel')}}</button>
                </div>
            </div>
        </div>
    </div>

</section>

