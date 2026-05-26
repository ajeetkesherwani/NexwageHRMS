<section>
    <div class="alert alert-info py-2">
        <strong>{{ __('Auto LOP Deduction') }}:</strong> {{ __('This is calculated from approved unpaid leaves for selected month.') }}
    </div>

    <div class="row mb-3">
        <div class="col-md-3">
            <label>{{__('Filter by Month-Year')}}</label>
            <input type="month" id="month_year" name="month_year" class="form-control" value="{{ date('Y-m') }}">
        </div>
    </div>

    <div class="row">
        <div class="table-responsive">
            <table id="deduction-table" class="table ">
                <thead>
                <tr>
                    <th>{{__('Month-Year')}}</th>
                    <th>{{__('Deduction Type')}}</th>
                    <th>{{trans('file.Title')}}</th>
                    <th>{{ __('Basis') }}</th>
                    @if(config('variable.currency_format')=='suffix')
                        <th>{{__('Amount')}} ({{config('variable.currency')}})</th>
                    @else
                        <th>({{config('variable.currency')}}) {{__('Amount')}}</th>
                    @endif
                </tr>
                </thead>

            </table>
        </div>
    </div>
</section>

