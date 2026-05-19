<section>
    <div class="row">
        <div class="col-md-12">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{__('Payslip Type')}}</th>
                        <th>{{__('CTC')}}</th>
                        <th>{{__('Basic Salary')}}</th>
                        <th>{{__('HRA')}}</th>
                        <th>{{__('City (HRA)')}}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($salary_basics as $item)
                        <tr>
                            <td>{{ $item->payslip_type }}</td>
                            <td>{{ $item->ctc !== null ? number_format((float) $item->ctc, 2) : '—' }}</td>
                            <td>{{ number_format((float) $item->basic_salary, 2) }}</td>
                            <td>{{ number_format($item->resolvedHraAmount(), 2) }}</td>
                            <td>{{ ($item->hra_city_type ?? 'non_metro') === 'metro' ? __('Metro') : __('Non-metro') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">{{ __('No Data Found') }}</td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>
    </div>
</section>
