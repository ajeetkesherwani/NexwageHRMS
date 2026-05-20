<section>
    <span id="arrear_general_result"></span>

    <div class="mb-3">
        @can('set-salary')
            <button type="button" class="btn btn-info" id="create_arrear_record">
                <i class="fa fa-plus"></i>{{ __('Add Arrear') }}
            </button>
        @endcan
    </div>

    <div class="row">
        <div class="table-responsive">
            <table id="arrear-table" class="table">
                <thead>
                <tr>
                    <th>{{ __('Month-Year') }}</th>
                    <th>{{ __('Reason / Description') }}</th>
                    @if(config('variable.currency_format')=='suffix')
                        <th>{{ __('Amount') }} ({{ config('variable.currency') }})</th>
                    @else
                        <th>({{ config('variable.currency') }}) {{ __('Amount') }}</th>
                    @endif
                    <th>{{ __('Status') }}</th>
                    <th class="not-exported">{{ trans('file.action') }}</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>

    <div id="ArrearformModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Add Arrear') }}</h5>
                    <button type="button" data-dismiss="modal" class="arrear-close"><i class="dripicons-cross"></i></button>
                </div>
                <div class="modal-body">
                    <span id="arrear_form_result"></span>
                    <form method="post" id="arrear_sample_form" class="form-horizontal" autocomplete="off">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{ __('Month Year') }} *</label>
                                <input class="form-control month_year" name="month_year" type="text">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ __('Arrear Amount') }} *</label>
                                <input type="text" name="amount" id="arrear_amount" required class="form-control">
                            </div>
                            <div class="col-md-12 form-group">
                                <label>{{ __('Reason / Description') }} *</label>
                                <input type="text" name="reason" id="arrear_reason" required class="form-control">
                            </div>
                            <div class="container">
                                <div class="form-group text-center">
                                    <input type="hidden" name="action" id="arrear_action"/>
                                    <input type="hidden" name="hidden_id" id="arrear_hidden_id"/>
                                    <input type="submit" id="arrear_action_button" class="btn btn-warning" value="{{ trans('file.Add') }}"/>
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
                    <h2 class="modal-title">{{ trans('file.Confirmation') }}</h2>
                    <button type="button" class="arrear-close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <h4 align="center" style="margin:0;">{{ __('Are you sure you want to remove this data?') }}</h4>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger arrear-ok">{{ trans('file.OK') }}</button>
                    <button type="button" class="arrear-close btn-default" data-dismiss="modal">{{ trans('file.Cancel') }}</button>
                </div>
            </div>
        </div>
    </div>
</section>
