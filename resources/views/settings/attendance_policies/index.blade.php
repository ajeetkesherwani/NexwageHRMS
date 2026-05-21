@extends('layout.main')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Attendance Policies</h2>
        <div>
            <a href="{{ route('attendance_policies.create') }}" class="btn btn-primary">Create Policy</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <table class="table mt-3">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Branch</th>
                <th>Auto actions</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($policies as $p)
                <tr>
                    <td>{{ $p->id }}</td>
                    <td>{{ $p->policy_name }}</td>
                    <td>{{ optional($branches->firstWhere('id', $p->branch_id) ?? $branches->firstWhere('user_id', $p->branch_id))->company_name ?: 'Company Default' }}</td>
                    <td>
                        @if($p->auto_lop_enabled)
                            <span class="badge badge-light border mr-1">LOP status</span>
                        @endif
                        @if($p->auto_leave_deduction)
                            <span class="badge badge-light border mr-1">Leave {{ $p->half_day_deduction_days ?? 0.5 }}/{{ $p->absent_deduction_days ?? 1 }}d</span>
                        @endif
                        @if(!$p->auto_lop_enabled && !$p->auto_leave_deduction)
                            <span class="text-muted">Status only</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $p->status ? 'badge-success' : 'badge-secondary' }}">
                            {{ $p->status ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('attendance_policies.edit', $p) }}" class="btn btn-sm btn-secondary">Edit</a>
                        <form action="{{ route('attendance_policies.destroy', $p) }}" method="POST" style="display:inline-block;">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-muted text-center">No attendance policies created yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $policies->links() }}
</div>
@endsection
