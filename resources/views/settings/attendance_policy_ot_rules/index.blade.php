@extends('layout.main')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Attendance Policy OT Rules</h2>
        <div>
            <a href="{{ route('attendance_policy_ot_rules.create') }}" class="btn btn-primary">Create OT Rule</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <table class="table mt-3">
        <thead>
            <tr>
                <th>ID</th>
                <th>Policy Name</th>
                <th>Calculation Type</th>
                <th>Start After (Min)</th>
                <th>Multipliers (Normal/Holiday/Weekend)</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rules as $r)
                <tr>
                    <td>{{ $r->id }}</td>
                    <td>{{ optional($r->attendancePolicy)->policy_name }}</td>
                    <td>{{ str_replace('_', ' ', ucfirst($r->ot_calculation_type)) }}</td>
                    <td>{{ $r->ot_start_after_minutes }}</td>
                    <td>{{ $r->normal_ot_multiplier }} / {{ $r->holiday_ot_multiplier }} / {{ $r->weekend_ot_multiplier }}</td>
                    <td>
                        <span class="badge {{ $r->status ? 'badge-success' : 'badge-secondary' }}">
                            {{ $r->status ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('attendance_policy_ot_rules.edit', $r) }}" class="btn btn-sm btn-secondary">Edit</a>
                        <form action="{{ route('attendance_policy_ot_rules.destroy', $r) }}" method="POST" style="display:inline-block;">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-muted text-center">No OT rules created yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $rules->links() }}
</div>
@endsection
