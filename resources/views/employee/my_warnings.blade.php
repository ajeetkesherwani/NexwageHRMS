@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">{{ __('My Warnings') }}</h4>
            </div>
            <div class="card-body">
                @if ($warnings->isEmpty())
                    <div class="alert alert-info mb-0">{{ __('No warnings have been issued to your account.') }}</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Company / Branch') }}</th>
                                    <th>{{ __('Warning Type') }}</th>
                                    <th>{{ __('Subject') }}</th>
                                    <th>{{ __('Description') }}</th>
                                    <th>{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($warnings as $w)
                                    <tr>
                                        <td>{{ $w->warning_date }}</td>
                                        <td>{{ $w->company->company_name ?? '-' }}</td>
                                        <td>{{ $w->WarningType->warning_title ?? '-' }}</td>
                                        <td>{{ $w->subject }}</td>
                                        <td>{!! nl2br(e($w->description)) !!}</td>
                                        <td><span class="badge badge-warning">{{ ucfirst((string) $w->status) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
