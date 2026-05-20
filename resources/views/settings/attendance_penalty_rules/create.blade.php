@extends('layout.main')

@section('content')
<div class="container">
    <h2>Create Penalty Rule</h2>
    <form action="{{ route('attendance_penalty_rules.store') }}" method="POST">
        @csrf
        @include('settings.attendance_penalty_rules._form')
        <button class="btn btn-primary">Save</button>
    </form>
</div>
@endsection
