@extends('layout.main')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Edit Penalty Rule</h2>
        <a href="{{ route('attendance_penalty_rules.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>
    <form action="{{ route('attendance_penalty_rules.update', $rule) }}" method="POST">
        @csrf
        @method('PUT')
        @include('settings.attendance_penalty_rules._form')
        <button class="btn btn-primary">Update</button>
    </form>
</div>
@endsection
