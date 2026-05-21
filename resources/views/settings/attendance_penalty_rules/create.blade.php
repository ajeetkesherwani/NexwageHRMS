@extends('layout.main')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Create Penalty Rule</h2>
        <a href="{{ route('attendance_penalty_rules.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>
    <form action="{{ route('attendance_penalty_rules.store') }}" method="POST">
        @csrf
        @include('settings.attendance_penalty_rules._form')
        <button class="btn btn-primary" {{ $policies->isEmpty() ? 'disabled' : '' }}>Save</button>
    </form>
</div>
@endsection
