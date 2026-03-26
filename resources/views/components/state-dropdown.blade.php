@props([
    'selected' => null,
])

@php
    use App\Models\State;
    $states = State::query()->orderBy('name')->get();
@endphp

<select
    name="{{ $attributes->get('name', 'state') }}"
    id="{{ $attributes->get('id', 'state') }}"
    {{ $attributes->except(['name','id','selected'])->merge(['class' => 'form-control selectpicker']) }}
    data-live-search="true"
    title="Select State..."
>
    @foreach($states as $state)
        <option value="{{ $state->name }}" {{ $selected == $state->name ? 'selected' : '' }}>
            {{ $state->name }}
        </option>
    @endforeach
</select>