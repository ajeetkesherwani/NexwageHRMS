@props([
    'status' => [
        '1' => 'Active',
        '0' => 'Inactive',
    ],
    'selected' => null
])

<select {{ $attributes->merge(['class' => 'form-control selectpicker']) }} data-live-search="true" title="Select Status...">
    @foreach($status as $key => $state)
        <option value="{{ $key }}" {{ $selected == $key ? 'selected' : '' }}>
            {{ $state }}
        </option>
    @endforeach
</select>