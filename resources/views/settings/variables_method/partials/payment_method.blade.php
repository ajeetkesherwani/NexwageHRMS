<div class="container-fluid">
    <div class="card mb-0">
        <div class="card-body">           
            <h3 class="card-title">{{__('Add Payment Method')}}</h3>
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form method="post" id="payment_method_form" class="form-horizontal" >
                @csrf
                <div class="row px-3">
                    <div class="col-md-3">
                        <x-company-dropdown name="company_id" id="payment_company_id" />
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="method_name" id="method_name"  class="form-control"
                               placeholder="{{__('Payment Method')}}">
                    </div>
                    <div class="col-md-2">
                        <input type="text" name="payment_percentage" id="payment_percentage"  class="form-control"
                               placeholder="{{__('Payment Percentage')}}">
                    </div>
                    <div class="col-md-2">
                        <input type="text" name="account_number" id="account_number"  class="form-control"
                               placeholder="{{__('Account Number')}}">
                    </div>
                    <div class="col-md-2">
                        <input type="submit" name="payment_method_submit" id="payment_method_submit" class="btn btn-success" value={{trans("file.Save")}}>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<span class="payment_result"></span>
<div class="table-responsive">
    <table id="payment_method-table" class="table ">
        <thead>
        <tr>
            <th>{{__('Payment Method')}}</th>
            <th>{{__('Payment Percentage')}}</th>
            <th>{{__('Account Number')}}</th>
            <th>{{__('Company')}}</th>
            <th class="not-exported">{{trans('file.action')}}</th>
        </tr>
        </thead>

    </table>
</div>


<div id="PaymentEditModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 id="PaymentModalLabel" class="modal-title">{{trans('file.Edit')}}</h5>

                <button type="button" data-dismiss="modal" id="payment_close" aria-label="Close" class="close"><span
                            aria-hidden="true">×</span></button>
            </div>
            <span class="payment_result_edit"></span>

            <div class="modal-body">
                <form method="post" id="payment_method_form_edit" class="form-horizontal"  >

                    @csrf
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{trans('file.Company')}}</label>
                            <x-company-dropdown name="company_id_edit" id="payment_company_id_edit" />
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Payment Method')}} *</label>
                            <input type="text" name="method_name_edit" id="method_name_edit"  class="form-control"
                                   placeholder="{{__('Payment Method')}}">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{__('Payment Percentage')}} </label>
                            <input type="text" name="payment_percentage_edit" id="payment_percentage_edit"  class="form-control"
                                   placeholder="{{__('Payment Percentage')}}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Account Number')}} </label>
                            <input type="text" name="account_number_edit" id="account_number_edit"  class="form-control"
                                   placeholder="{{__('Account Number')}}">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <input type="hidden" name="hidden_payment_id" id="hidden_payment_id" />
                            <input type="submit" name="payment_method_edit_submit" id="payment_method_edit_submit" class="btn btn-success" value={{trans("file.Edit")}} />
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>