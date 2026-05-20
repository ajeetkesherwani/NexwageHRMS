@extends('layout.main')

@section('content')
<div class="container">
    <h2>Attendance Penalty Rules</h2>

    {{-- Inline create form --}}
    <div class="card mb-3">
        <div class="card-body">
            <form action="{{ route('attendance_penalty_rules.store') }}" method="POST">
                @csrf
                @include('settings.attendance_penalty_rules._form')
                <button class="btn btn-primary">Save</button>
            </form>
        </div>
    </div>

    <table class="table mt-3">
        <thead>
            <tr>
                <th>ID</th>
                <th>Policy</th>
                <th>Event</th>
                <th>Threshold</th>
                <th>Penalty</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rules as $r)
                <tr>
                    <td>{{ $r->id }}</td>
                    <td>{{ optional($r->attendancePolicy)->policy_name }}</td>
                    <td>{{ $r->event_type }}</td>
                    <td>{{ $r->threshold }}</td>
                    <td>{{ $r->penalty_mode }} {{ $r->penalty_value }}</td>
                    <td>
                        <a href="{{ route('attendance_penalty_rules.edit', $r) }}" class="btn btn-sm btn-secondary">Edit</a>
                        <form action="{{ route('attendance_penalty_rules.destroy', $r) }}" method="POST" style="display:inline-block;">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{ $rules->links() }}
</div>
@endsection
