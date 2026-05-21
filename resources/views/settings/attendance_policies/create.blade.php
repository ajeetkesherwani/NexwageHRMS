@extends('layout.main')

@section('content')
<div class="container-fluid">
    <h2>Create Attendance Policy</h2>
    <form action="{{ route('attendance_policies.store') }}" method="POST">
        @csrf
        @include('settings.attendance_policies._form', ['policy' => null])
        <button class="btn btn-primary">Save</button>
    </form>
</div>
@endsection
