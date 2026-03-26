@extends('layout.main')

@section('content')
    <section>
        <div class="container-fluid mb-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h3 class="mb-1">{{ __('Branch Joining Leave Rules') }}</h3>
                    <p class="text-muted mb-0">{{ $company->company_name }}</p>
                </div>
                <a href="{{ route('companies.index') }}" class="btn btn-secondary">{{ __('Back to Companies') }}</a>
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

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Add Branch Joining Leave Rule') }}</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('company.branch-joining-rules.store', $company->id) }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>{{ __('Branch Name') }} *</label>
                                <select name="branch_id" class="form-control selectpicker @error('branch_id') is-invalid @enderror"
                                        data-live-search="true" title="{{ __('Select Branch') }}">
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" {{ (string) old('branch_id') === (string) $branch->id ? 'selected' : '' }}>
                                            {{ $branch->company_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('branch_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-3 form-group">
                                <label>{{ __('Joining Day From') }} *</label>
                                <input type="number" min="1" max="31" name="joining_day_from"
                                       class="form-control @error('joining_day_from') is-invalid @enderror"
                                       value="{{ old('joining_day_from') }}" required>
                                @error('joining_day_from')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-3 form-group">
                                <label>{{ __('Joining Day To') }} *</label>
                                <input type="number" min="1" max="31" name="joining_day_to"
                                       class="form-control @error('joining_day_to') is-invalid @enderror"
                                       value="{{ old('joining_day_to') }}" required>
                                @error('joining_day_to')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-2 form-group">
                                <label>{{ __('Allowed Leaves') }} *</label>
                                <input type="number" step="0.01" min="0" name="allowed_leaves"
                                       class="form-control @error('allowed_leaves') is-invalid @enderror"
                                       value="{{ old('allowed_leaves') }}" required>
                                @error('allowed_leaves')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            @can('update-branch-leave-rules')
                                <button type="submit" class="btn btn-primary">{{ __('Add Rule') }}</button>
                            @endcan
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>{{ __('Branch Name') }}</th>
                                    <th>{{ __('Joining Day From') }}</th>
                                    <th>{{ __('Joining Day To') }}</th>
                                    <th>{{ __('Allowed Leaves') }}</th>
                                    <th>{{ trans('file.action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rules as $rule)
                                    <tr>
                                        <td>{{ optional($rule->branch)->branch_name ?? __('N/A') }}</td>
                                        <td>{{ $rule->joining_day_from }}</td>
                                        <td>{{ $rule->joining_day_to }}</td>
                                        <td>{{ number_format((float) $rule->allowed_leaves, 2) }}</td>
                                        <td>
                                            @can('update-branch-leave-rules')
                                                <a href="{{ route('company.branch-joining-rules.edit', [$company->id, $rule->id]) }}"
                                                   class="btn btn-primary btn-sm">
                                                    <i class="dripicons-pencil"></i>
                                                </a>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">{{ __('No branch joining leave rules found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
