@if (!auth()->user()->company_id && isset($companies) && $companies->count() > 0)
    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="get" action="{{ $selectorAction ?? url()->current() }}" class="form-inline flex-wrap">
                <label class="mr-2 mb-2 text-bold">{{ __('Branch company') }}:</label>
                <select name="company_id" class="form-control selectpicker mb-2 mr-2" data-live-search="true" onchange="this.form.submit()">
                    <option value="">{{ __('Select branch...') }}</option>
                    @foreach ($companies as $co)
                        <option value="{{ $co->id }}" {{ (int) ($companyId ?? 0) === (int) $co->id ? 'selected' : '' }}>
                            {{ $co->company_name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>
@endif
