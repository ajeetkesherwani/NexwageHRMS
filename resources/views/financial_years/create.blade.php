@extends('layout.main')
@section('content')
    <section>
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h4>Add Financial Year</h4>
                </div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('financial-years.store') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Name (e.g. 2024-25) *</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Start Date *</label>
                                <input type="date" name="start_date" class="form-control" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>End Date *</label>
                                <input type="date" name="end_date" class="form-control" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Branch *</label>
                                <select name="company_id" id="branch_id" class="form-control" required>
                                    <option value="">Select Branch</option>
                                    @foreach($companyIds as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->company_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Set as Current?</label>
                                <div class="checkbox">
                                    <input type="checkbox" name="is_current" id="is_current" value="1">
                                    <label for="is_current">Yes</label>
                                </div>
                            </div>
                            <div class="col-md-12 form-group">
                                <button type="submit" class="btn btn-primary">Save</button>
                                <a href="{{ route('financial-years.index') }}" class="btn btn-secondary">Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection