@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <a href="{{ url()->previous() }}" class="btn btn-light mb-3"><i class="fa fa-arrow-left"></i> {{ __('Back') }}</a>
        <div class="hrms-card" style="max-width:900px">
            <h4>{{ $review->review_type === 'self' ? __('Self-assessment') : ucfirst($review->review_type) . ' ' . __('review') }} &mdash; {{ $review->employee->first_name ?? '' }} {{ $review->employee->last_name ?? '' }}</h4>
            <p class="text-muted">{{ $review->cycle->name }} ({{ $review->cycle->start_date }} &rarr; {{ $review->cycle->end_date }})
                @if($readonly && $review->reviewer) | {{ __('Reviewer') }}: {{ $review->reviewer->first_name }} {{ $review->reviewer->last_name }}@endif</p>
            @php $saved = $review->ratings ?? []; @endphp
            <form method="POST" action="{{ route('hrms.performance.review.submit', $review->id) }}">@csrf
                <table class="table table-sm">
                    <thead><tr><th>{{ __('Criteria / KPI') }}</th>@for($i = 1; $i <= 5; $i++)<th class="text-center">{{ $i }}</th>@endfor</tr></thead>
                    <tbody>
                    @foreach($criteria as $idx => $c)
                        <tr><td>{{ $c }}</td>
                            @for($i = 1; $i <= 5; $i++)
                                <td class="text-center"><input type="radio" name="ratings[{{ $idx }}]" value="{{ $i }}" @checked((int) old("ratings.$idx", $saved[$c] ?? 0) === $i) @disabled($readonly) required></td>
                            @endfor</tr>
                    @endforeach
                    </tbody>
                </table>
                <p class="small text-muted">1 = {{ __('Poor') }}, 2 = {{ __('Below expectations') }}, 3 = {{ __('Meets expectations') }}, 4 = {{ __('Exceeds') }}, 5 = {{ __('Outstanding') }}</p>
                <div class="form-group"><label>{{ __('Key strengths / achievements') }}</label><textarea name="strengths" class="form-control" rows="3" @disabled($readonly)>{{ old('strengths', $review->strengths) }}</textarea></div>
                <div class="form-group"><label>{{ __('Areas of improvement') }}</label><textarea name="improvements" class="form-control" rows="3" @disabled($readonly)>{{ old('improvements', $review->improvements) }}</textarea></div>
                <div class="form-group"><label>{{ __('Additional comments') }}</label><textarea name="comments" class="form-control" rows="2" @disabled($readonly)>{{ old('comments', $review->comments) }}</textarea></div>
                @if($readonly)
                    <p><b>{{ __('Overall rating') }}:</b> {{ $review->overall_rating ?? '-' }} @if($review->submitted_at) | {{ __('Submitted') }} {{ $review->submitted_at->format('d M Y') }}@endif</p>
                @else
                    <button name="action" value="save" class="btn btn-light" formnovalidate>{{ __('Save draft') }}</button>
                    <button name="action" value="submit" class="btn btn-primary" onclick="return confirm('{{ __('Submit? You cannot edit after submitting.') }}')">{{ __('Submit review') }}</button>
                @endif
            </form>
        </div>
    </div>
</section>
@endsection
