@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        @if ($onboardings->isEmpty())
            <div class="hrms-card">
                <h4 class="mb-2">{{ __('My Onboarding Documents') }}</h4>
                <div class="alert alert-info mb-0">{{ __('No onboarding record has been created for your account yet.') }}</div>
            </div>
        @else
            @foreach ($onboardings as $ob)
                <div class="hrms-card mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                        <div>
                            <h4 class="mb-1">{{ __('Onboarding Documents') }} @if($ob->company) — {{ $ob->company->company_name }} @endif</h4>
                            <small class="text-muted">
                                {{ __('Status') }}: <strong>{{ ucwords(str_replace('_', ' ', (string) $ob->status)) }}</strong>
                                | {{ __('Progress') }}: <strong>{{ $ob->progress() }}%</strong>
                            </small>
                        </div>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>{{ __('Document Name') }}</th>
                                    <th>{{ __('Required') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Uploaded File') }}</th>
                                    <th>{{ __('Remarks') }}</th>
                                    <th>{{ __('Upload / Replace') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($ob->documents as $doc)
                                    <tr>
                                        <td>{{ $doc->document_name }}</td>
                                        <td>{{ $doc->is_mandatory ? __('Yes') : __('No') }}</td>
                                        <td>
                                            @php
                                                $badge = match($doc->status) {
                                                    'verified' => 'success',
                                                    'rejected' => 'danger',
                                                    'uploaded' => 'info',
                                                    default => 'secondary',
                                                };
                                            @endphp
                                            <span class="badge badge-{{ $badge }}">{{ ucfirst((string) $doc->status) }}</span>
                                        </td>
                                        <td>
                                            @if ($doc->file_path)
                                                <a href="{{ route('hrms.my.onboarding.download', $doc->id) }}" class="btn btn-xs btn-outline-primary">
                                                    <i class="dripicons-download"></i> {{ $doc->original_name ?? __('Download') }}
                                                </a>
                                            @else
                                                <span class="text-muted">{{ __('Not uploaded') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $doc->remarks ?? '-' }}</td>
                                        <td>
                                            @if ($doc->status !== 'verified')
                                                <form method="POST" action="{{ route('hrms.my.onboarding.upload', $doc->id) }}" enctype="multipart/form-data" class="d-flex align-items-center" style="gap:6px;">
                                                    @csrf
                                                    <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="form-control-file form-control-sm">
                                                    <button type="submit" class="btn btn-sm btn-primary">{{ __('Upload') }}</button>
                                                </form>
                                            @else
                                                <span class="text-success">{{ __('Verified') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted">{{ __('No requested documents yet.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="border-top pt-3">
                        <h6 class="mb-2">{{ __('Upload Additional Document') }}</h6>
                        <form method="POST" action="{{ route('hrms.my.onboarding.add') }}" enctype="multipart/form-data" class="row align-items-end">
                            @csrf
                            <input type="hidden" name="onboarding_id" value="{{ $ob->id }}">
                            <div class="col-md-4 form-group mb-2">
                                <label>{{ __('Document Name') }} *</label>
                                <input type="text" name="document_name" class="form-control" required placeholder="{{ __('e.g. PAN Card / Aadhaar / Relieving Letter') }}">
                            </div>
                            <div class="col-md-5 form-group mb-2">
                                <label>{{ __('File (PDF, JPG, PNG, DOC, DOCX - max 10MB)') }} *</label>
                                <input type="file" name="file" class="form-control" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                            </div>
                            <div class="col-md-3 form-group mb-2">
                                <button type="submit" class="btn btn-success">{{ __('Upload Document') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</section>
@endsection
