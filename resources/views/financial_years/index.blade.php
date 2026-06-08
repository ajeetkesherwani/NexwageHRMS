@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid mb-3">
        <a href="{{ route('financial-years.create') }}" class="btn btn-info"><i class="fa fa-plus"></i> Add Financial Year</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Current</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($financialYears as $fy)
                <tr>
                    <td>{{ $fy->name }}</td>
                    <td>{{ $fy->start_date->format('Y-m-d') }}</td>
                    <td>{{ $fy->end_date->format('Y-m-d') }}</td>
                    <td>
                        @if($fy->is_current)
                            <span class="badge badge-success">Yes</span>
                        @else
                            <span class="badge badge-secondary">No</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('financial-years.edit', $fy->id) }}" class="btn btn-sm btn-primary">Edit</a>
                        <form action="{{ route('financial-years.destroy', $fy->id) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
