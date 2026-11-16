<div class="mb-3">
    @can('manage-performance-reviews')
        <a href="{{ route('hrms.performance.dashboard') }}" class="btn btn-outline-primary {{ request()->routeIs('hrms.performance.dashboard') ? 'active' : '' }}">{{ __('Rating Dashboard') }}</a>
        <a href="{{ route('hrms.performance.cycles') }}" class="btn btn-outline-primary {{ request()->routeIs('hrms.performance.cycle*') ? 'active' : '' }}">{{ __('Appraisal Cycles') }}</a>
    @endcan
    @if(auth()->user()->can('manage-performance-reviews') || auth()->user()->can('approve-increments'))
        <a href="{{ route('hrms.performance.increments') }}" class="btn btn-outline-primary {{ request()->routeIs('hrms.performance.increment*') ? 'active' : '' }}">{{ __('Promotions & Increments') }}</a>
    @endif
    <a href="{{ route('hrms.performance.my') }}" class="btn btn-outline-primary {{ request()->routeIs('hrms.performance.my') ? 'active' : '' }}">{{ __('My Reviews') }}</a>
    @if(Route::has('performance.goal-tracking.index'))
        @can('view-goal-tracking')<a href="{{ route('performance.goal-tracking.index') }}" class="btn btn-outline-secondary">{{ __('Goal Tracking') }}</a>@endcan
    @endif
</div>
