@props([
    'selected' => null,
    'name'     => 'company_id',
    'id'       => 'company_id',
])

@php

if(auth()->user()->role_users_id == 11){
    $companies = App\Models\Company::where('id', auth()->user()->company_id)
                    ->select('id', 'company_name')
                    ->orderBy('company_name')
                    ->get();
}else{
    $companies = App\Models\Company::where('user_id', auth()->id())
                    ->select('id', 'company_name')
                    ->orderBy('company_name')
                    ->get();
}
@endphp

<select
    name="{{ $name }}"
    id="{{ $id }}"
    {{ $attributes->except(['name','id','selected'])->merge(['class' => 'form-control selectpicker']) }}
    data-live-search="true"
    data-live-search-style="contains"
    title="{{ __('Selecting', ['key' => trans('file.Branch')]) }}..."
>
    @foreach($companies as $company)
        <option value="{{ $company->id }}" {{ $selected == $company->id ? 'selected' : '' }}>
            {{ $company->company_name }}
        </option>
    @endforeach
</select>
