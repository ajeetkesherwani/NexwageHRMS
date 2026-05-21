@extends('layout.main')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Attendance Penalty Rules</h2>
        <a href="{{ route('attendance_policies.index') }}" class="btn btn-outline-secondary btn-sm">Attendance Policies</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <h5 class="mb-3">Add Rule</h5>
            <form action="{{ route('attendance_penalty_rules.store') }}" method="POST">
                @csrf
                @include('settings.attendance_penalty_rules._form')
                <button class="btn btn-primary" {{ $policies->isEmpty() ? 'disabled' : '' }}>Save Rule</button>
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
                <th>Mode</th>
                <th>Value</th>
                <th>Leave</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rules as $r)
                <tr>
                    <td>{{ $r->id }}</td>
                    <td>{{ optional($r->attendancePolicy)->policy_name }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $r->event_type)) }}</td>
                    <td>{{ $r->threshold }}</td>
                    <td>{{ strtoupper($r->penalty_mode) }}</td>
                    <td>{{ number_format((float) $r->penalty_value, 2) }}</td>
                    <td>{{ optional($r->leaveType)->leave_type ?: '-' }}</td>
                    <td>
                        <span class="badge {{ $r->status ? 'badge-success' : 'badge-secondary' }}">
                            {{ $r->status ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('attendance_penalty_rules.edit', $r) }}" class="btn btn-sm btn-secondary">Edit</a>
                        <form action="{{ route('attendance_penalty_rules.destroy', $r) }}" method="POST" style="display:inline-block;">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-muted text-center">No penalty rules added yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $rules->links() }}
</div>
@endsection
