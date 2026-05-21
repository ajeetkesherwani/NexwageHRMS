<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h5 class="mb-2">{{ __('Attendance Policy Actions') }}</h5>
        <p class="text-muted small mb-3">
            Har punch par leave cut / LOP yahan record hota hai. Payroll isi se LOP days calculate karta hai.
        </p>
        <table class="table table-striped w-100" id="attendance_policy_logs_table">
            <thead>
                <tr>
                    <th>{{ __('Date') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Action') }}</th>
                    <th>{{ __('Days') }}</th>
                    <th>{{ __('Leave Type') }}</th>
                    <th>{{ __('Balance') }}</th>
                    <th>{{ __('Payroll') }}</th>
                    <th>{{ __('Note') }}</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
