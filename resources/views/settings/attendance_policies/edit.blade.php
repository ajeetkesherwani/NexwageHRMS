@extends('layout.main')

@section('content')
<div class="container-fluid">
    <h2>Edit Attendance Policy</h2>
    <form action="{{ route('attendance_policies.update', $policy) }}" method="POST">
        @csrf
        @method('PUT')
        @include('settings.attendance_policies._form')
        <button class="btn btn-primary">Update</button>
    </form>
</div>
@endsection
