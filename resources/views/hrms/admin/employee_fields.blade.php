@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4>{{ __('Employee Custom Fields') }}</h4>
            <form method="GET" class="form-inline mb-3">
                <select name="employee_id" class="form-control selectpicker mr-2" data-live-search="true" onchange="this.form.submit()">
                    <option value="">-- {{ __('Select employee') }} --</option>
                    @foreach($employees as $e)<option value="{{ $e->id }}" @selected(optional($employee)->id == $e->id)>{{ $e->first_name }} {{ $e->last_name }} ({{ $e->staff_id }})</option>@endforeach
                </select>
            </form>
            @if($employee)
                @if($fields->isEmpty())
                    <p class="text-muted">{{ __('No custom fields defined.') }} @can('manage-custom-fields')<a href="{{ route('hrms.custom_fields.index') }}">{{ __('Create fields') }}</a>@endcan</p>
                @else
                <form method="POST" action="{{ route('hrms.custom_fields.employee.save', $employee->id) }}">@csrf
                    <div class="row">
                        @foreach($fields as $f)
                            @php $v = old('f.'.$f->id, $values[$f->id] ?? ''); @endphp
                            <div class="col-md-4 form-group"><label>{{ $f->label }} @if($f->is_required)<span class="text-danger">*</span>@endif</label>
                                @switch($f->field_type)
                                    @case('textarea')<textarea name="f[{{ $f->id }}]" class="form-control" rows="2">{{ $v }}</textarea>@break
                                    @case('select')<select name="f[{{ $f->id }}]" class="form-control"><option value="">--</option>@foreach($f->optionList() as $o)<option @selected($v === $o)>{{ $o }}</option>@endforeach</select>@break
                                    @case('checkbox')<div><label><input type="checkbox" name="f[{{ $f->id }}]" value="1" @checked($v === '1')> {{ __('Yes') }}</label></div>@break
                                    @case('date')<input type="date" name="f[{{ $f->id }}]" class="form-control" value="{{ $v }}">@break
                                    @case('number')<input type="number" step="any" name="f[{{ $f->id }}]" class="form-control" value="{{ $v }}">@break
                                    @default<input name="f[{{ $f->id }}]" class="form-control" value="{{ $v }}">
                                @endswitch
                            </div>
                        @endforeach
                    </div>
                    <button class="btn btn-primary">{{ __('Save') }}</button>
                </form>
                @endif
            @endif
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>$(function(){ if ($.fn.selectpicker) { $('.selectpicker').selectpicker('refresh'); } });</script>
@endpush
