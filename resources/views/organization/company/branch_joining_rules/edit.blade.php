@extends('layout.main')

@section('content')
    <section>
        <div class="container-fluid mb-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h3 class="mb-1">{{ __('Edit Branch Joining Leave Rule') }}</h3>
                    <p class="text-muted mb-0">{{ $company->company_name }} - {{ optional($rule->branch)->branch_name ?? __('N/A') }}</p>
                </div>
                <a href="{{ route('company.branch-joining-rules.index', $company->id) }}" class="btn btn-secondary">
                    {{ __('Back to Rules') }}
                </a>
            </div>
        </div>

        <div class="container-fluid">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('company.branch-joining-rules.update', [$company->id, $rule->id]) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="branch_id" value="{{ old('branch_id', $rule->company_id) }}">

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{ __('Branch Name') }}</label>
                                <input type="text" class="form-control" value="{{ optional($rule->company)->company_name ?? __('N/A') }}" readonly>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ __('Allowed Leaves') }} *</label>
                                <input type="number" step="0.01" min="0" name="allowed_leaves" class="form-control @error('allowed_leaves') is-invalid @enderror"
                                       value="{{ old('allowed_leaves', $rule->allowed_leaves) }}" required>
                                @error('allowed_leaves')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{ __('Joining Day From') }} *</label>
                                <input type="number" min="1" max="31" name="joining_day_from" class="form-control @error('joining_day_from') is-invalid @enderror"
                                       value="{{ old('joining_day_from', $rule->joining_day_from) }}" required>
                                @error('joining_day_from')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ __('Joining Day To') }} *</label>
                                <input type="number" min="1" max="31" name="joining_day_to" class="form-control @error('joining_day_to') is-invalid @enderror"
                                       value="{{ old('joining_day_to', $rule->joining_day_to) }}" required>
                                @error('joining_day_to')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            @can('update-branch-leave-rules')
                                <button type="submit" class="btn btn-primary">{{ __('Update Rule') }}</button>
                            @endcan
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
