@extends('layout.main')

@section('content')
<div class="container">
    <h2>Edit Penalty Rule</h2>
    <form action="{{ route('attendance_penalty_rules.update', $rule) }}" method="POST">
        @csrf
        @method('PUT')
        @include('settings.attendance_penalty_rules._form')
        <button class="btn btn-primary">Update</button>
    </form>
</div>
@endsection
