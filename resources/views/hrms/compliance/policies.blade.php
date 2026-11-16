@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4>{{ __('Policy Management (HR Handbook)') }}</h4>
            <p class="small text-muted">{{ __('Create/edit policy text from Organization > Company Policy. Here you can attach the handbook file (versioned) and track employee acknowledgements.') }}
                <a href="{{ route('policy.index') }}">{{ __('Open Company Policy') }}</a></p>
            <div class="table-responsive"><table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Policy') }}</th><th>{{ __('Branch') }}</th><th>{{ __('Handbook file') }}</th><th>{{ __('Acknowledged') }}</th><th>{{ __('Upload new version') }}</th></tr></thead>
                <tbody>
                @forelse($policies as $p)
                    @php $latest = optional($files[$p->id] ?? null)->first(); $ackCount = count($acks[$p->id] ?? []); $total = $headcount[$p->company_id] ?? 0; @endphp
                    <tr>
                        <td>{{ $p->title }}</td><td>{{ $p->company->company_name ?? '' }}</td>
                        <td>@if($latest)<a href="{{ route('hrms.policies.file', $latest->id) }}"><i class="fa fa-file"></i> v{{ $latest->version }}</a>
                                <small class="text-muted d-block">{{ $latest->change_note }}</small>
                                @if(count($files[$p->id]) > 1)<details><summary class="small">{{ __('Older versions') }}</summary>
                                    @foreach($files[$p->id]->slice(1) as $f)<a class="small d-block" href="{{ route('hrms.policies.file', $f->id) }}">v{{ $f->version }} - {{ $f->created_at->format('d M Y') }}</a>@endforeach</details>@endif
                            @else - @endif</td>
                        <td><a href="{{ route('hrms.policies.acks', $p->id) }}">{{ $ackCount }} / {{ $total }}</a>
                            @if($total)<div class="progress" style="height:5px"><div class="progress-bar bg-success" style="width:{{ min(100, round($ackCount * 100 / $total)) }}%"></div></div>@endif</td>
                        <td><form method="POST" enctype="multipart/form-data" action="{{ route('hrms.policies.upload', $p->id) }}">@csrf
                                <input type="file" name="file" accept=".pdf,.doc,.docx" class="form-control-file mb-1" required>
                                <input name="change_note" class="form-control form-control-sm mb-1" placeholder="{{ __('Change note') }}">
                                <label class="small"><input type="checkbox" name="reset_ack" value="1"> {{ __('Ask everyone to re-acknowledge') }}</label>
                                <button class="btn btn-sm btn-primary">{{ __('Upload') }}</button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted text-center">{{ __('No policies yet') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</section>
@endsection
