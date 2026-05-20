@extends('layout.main')

@section('content')
<div class="container-fluid">
    <h2>Attendance Policies</h2>
    <a href="{{ route('attendance_policies.create') }}" class="btn btn-primary mb-3">Create Policy</a>
    {{-- Inline create form --}}
    

    <table class="table mt-3">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Company</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($policies as $p)
                <tr>
                    <td>{{ $p->id }}</td>
                    <td>{{ $p->policy_name }}</td>
                    <td>{{ $p->company_id }}</td>
                    <td>{{ $p->status ? 'Active' : 'Inactive' }}</td>
                    <td>
                        <a href="{{ route('attendance_policies.edit', $p) }}" class="btn btn-sm btn-secondary">Edit</a>
                        <form action="{{ route('attendance_policies.destroy', $p) }}" method="POST" style="display:inline-block;">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{ $policies->links() }}
</div>
@endsection
