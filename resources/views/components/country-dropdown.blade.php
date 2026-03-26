@props([
    'selected' => null,
])

@php
    use App\Models\Country;
    $countries = Country::query()->orderBy('name')->get();
@endphp

<select
    name="{{ $attributes->get('name', 'country') }}"
    id="{{ $attributes->get('id', 'country') }}"
    {{ $attributes->except(['name','id','selected'])->merge(['class' => 'form-control selectpicker']) }}
    data-live-search="true"
    title="Select Country..."
>
    @foreach($countries as $country)
        <option value="{{ $country->id }}" {{ $selected == $country->id ? 'selected' : '' }}>
            {{ $country->name }}
        </option>
    @endforeach
</select>