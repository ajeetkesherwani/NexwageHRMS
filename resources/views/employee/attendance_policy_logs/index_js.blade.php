        if (! $.fn.DataTable.isDataTable('#attendance_policy_logs_table')) {
            $('#attendance_policy_logs_table').DataTable({
                responsive: true,
                processing: true,
                serverSide: true,
                ajax: "{{ route('employee.attendance_policy_logs.index', $employee) }}",
                columns: [
                    {data: 'action_date', name: 'action_date'},
                    {data: 'attendance_status', name: 'attendance_status'},
                    {data: 'action_label', name: 'action_type'},
                    {data: 'days', name: 'days'},
                    {data: 'leave_type_name', name: 'leave_type_id', orderable: false},
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: function (data) {
                            if (data.leave_balance_before === null) return '—';
                            return data.leave_balance_before + ' → ' + (data.leave_balance_after ?? '—');
                        }
                    },
                    {data: 'payroll_status', name: 'included_in_payroll', orderable: false},
                    {data: 'remarks', name: 'remarks'},
                ],
                order: [[0, 'desc']],
            });
        }
