@props([
    'selected' => null,
    'name' => 'company_id',
    'id' => 'company_id',
])

@php
    // $logged_user = auth()->user();

    // if ($logged_user->role_users_id == 11) {
    //     $companies = App\Models\Company::accessibleFor($logged_user)->select('id', 'company_name')->get();
    // } else {
    //     $companies = App\Models\Company::where('user_id', $logged_user->id)->select('id', 'company_name')->get();
    // }
    $logged_user = auth()->user();
    $companies = App\Models\Company::accessibleFor($logged_user)
        ->where('is_active', 1)
        ->get(['id', 'company_name']);
@endphp

<select name="{{ $name }}" id="{{ $id }}"
    {{ $attributes->except(['name', 'id', 'selected'])->merge(['class' => 'form-control selectpicker']) }}
    data-live-search="true" data-live-search-style="contains"
    title="{{ __('Selecting', ['key' => trans('file.Branch')]) }}...">
    @foreach ($companies as $company)
        <option value="{{ $company->id }}" {{ $selected == $company->id ? 'selected' : '' }}>
            {{ $company->company_name }}
        </option>
    @endforeach
</select>
