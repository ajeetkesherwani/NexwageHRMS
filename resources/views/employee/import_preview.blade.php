@extends('layout.main')
@section('content')

<section>
    <div class="container-fluid">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">{{ __('Preview & Edit Employee Import') }}</h3>
                <a href="{{ route('employees.import') }}" class="btn btn-secondary btn-sm">
                    <i class="fa fa-arrow-left"></i> {{ __('Back') }}
                </a>
            </div>
            <div class="card-body">
                @if (!empty($successMessage))
                    <div class="alert alert-success">{{ $successMessage }}</div>
                @endif
                @if (!empty($rowErrors))
                    <div class="alert alert-danger">
                        <strong>{{ __('Please fix the highlighted validation error(s) below before importing:') }}</strong>
                    </div>
                @endif
                <p class="text-muted">{{ __('Review and edit any cell below before confirming the import. You can also remove rows you do not want to import.') }}</p>

                <form action="{{ route('employees.importConfirm') }}" method="POST">
                    @csrf
                    <div class="table-responsive" style="max-height: 550px; overflow: auto;">
                        <table class="table table-bordered table-sm table-striped">
                            <thead class="thead-dark">
                                <tr>
                                    <th>#</th>
                                    <th style="min-width: 220px;">{{ __('Validation Status') }}</th>
                                    @foreach($headers as $header)
                                        <th style="min-width: 150px;">{{ str_replace('_', ' ', ucfirst($header)) }}</th>
                                    @endforeach
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $index => $row)
                                    @php $errs = $rowErrors[$index] ?? []; @endphp
                                    <tr class="preview-row {{ !empty($errs) ? 'table-danger' : '' }}">
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            @if (!empty($errs))
                                                <ul class="mb-0 pl-3 text-danger small">
                                                    @foreach($errs as $err)
                                                        <li>{{ $err }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <span class="badge badge-success">{{ __('Valid') }}</span>
                                            @endif
                                        </td>
                                        @foreach($headers as $header)
                                            <td>
                                                <input type="text"
                                                       class="form-control form-control-sm"
                                                       name="rows[{{ $index }}][{{ $header }}]"
                                                       value="{{ $row[$header] ?? '' }}">
                                            </td>
                                        @endforeach
                                        <td>
                                            <button type="button" class="btn btn-danger btn-sm remove-preview-row">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 d-flex justify-content-end">
                        <a href="{{ route('employees.import') }}" class="btn btn-secondary mr-2">{{ __('Cancel') }}</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-check"></i> {{ __('Confirm & Import') }} ({{ count($rows) }})
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
$(document).on('click', '.remove-preview-row', function () {
    $(this).closest('tr.preview-row').remove();
});
</script>
@endpush
