@extends('layout.main')
@section('content')


<link rel="stylesheet" href="<?php echo asset('css/kendo.default.v2.min.css') ?>" type="text/css">

<script type="text/javascript" src="<?php echo asset('js/kendo.all.min.js') ?>"></script>

<section>
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <span id="form_result_permission"></span>

                <h1 class="text-center mt-2">{{$role->name}}</h1>
                <p>{{__('You can assign permission for this role')}}</p>

                <div id="all_resources">
                    <div class="demo-section k-content">

                        <h4>{{__('Select modules')}}</h4>
                        <div class="row">
                            <div class="col-md-4">
                                <div id="treeview1"></div>
                            </div>
                            <div class="col-md-4">
                                <div id="treeview2"></div>
                            </div>
                            <div class="col-md-4">
                                <div id="treeview3"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group row mt-4">
                    <div class="col-md-6 offset-md-3">
                        <input id="role_id" type="hidden" name="role_id" value={{$role->id}}>
                        <button class="btn btn-primary btn-block" id="set_permission_btn" type="submit"
                            class="roles-btn btn-primary">
                            {{ __('Submit') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>


@endsection

@push('scripts')
<script type="text/javascript">
    (function($) {
        "use strict";

        var checkedNodes;


        $(document).ready(function() {

            $("ul#setting").siblings('a').attr('aria-expanded', 'true');
            $("ul#setting").addClass("show");
            $("ul#setting #role-menu").addClass("active");

            var target = '{{route('
            permissionDetails ', $role->id)}}';
            $.ajax({
                type: "GET",
                url: target,
                dataType: 'json',
                success: function(result) {


                    $("#treeview1").empty();
                    $("#treeview1").kendoTreeView({
                        checkboxes: {
                            checkChildren: true
                        },
                        check: onCheck,
                        dataSource: [{
                                id: "user",
                                text: "{{trans('User')}}",
                                expanded: true,
                                checked: ($.inArray("user", result) >= 0),
                                items: [{
                                        id: "view-user",
                                        text: "{{__('View User')}}",
                                        checked: ($.inArray("view-user", result) >= 0)
                                    },
                                    {
                                        id: "store-user",
                                        text: "{{__('Add User')}}",
                                        checked: ($.inArray("store-user", result) >= 0)
                                    },
                                    {
                                        id: "edit-user",
                                        text: "{{__('Edit User')}}",
                                        checked: ($.inArray("edit-user", result) >= 0)
                                    },
                                    {
                                        id: "delete-user",
                                        text: "{{__('Delete User')}}",
                                        checked: ($.inArray("delete-user", result) >= 0)
                                    },
                                    {
                                        id: "last-login-user",
                                        text: "{{__('Users Last Login')}}",
                                        checked: ($.inArray("last-login-user", result) >= 0)
                                    },
                                    {
                                        id: "role-access-user",
                                        text: "{{__('Assign Role')}}",
                                        checked: ($.inArray("role-access-user", result) >= 0)
                                    }
                                ]
                            },
                            {
                                id: "details-employee",
                                text: "{{trans('Employees')}}",
                                expanded: true,
                                checked: ($.inArray("details-employee", result) >= 0),
                                items: [{
                                        id: "view-details-employee",
                                        text: "{{__('View Employee Lists')}}",
                                        checked: ($.inArray("view-details-employee", result) >= 0)
                                    },
                                    {
                                        id: "import-employee",
                                        text: "{{__('Import Employee')}}",
                                        checked: ($.inArray("import-employee", result) >= 0)
                                    },
                                ]
                            },
                            {
                                id: "customize-setting",
                                text: "{{__('Customize Setting')}}",
                                expanded: true,
                                checked: ($.inArray("customize-setting", result) >= 0),
                                items: [{
                                        id: "view-role",
                                        text: "{{__('Roles And Access')}}",
                                        checked: ($.inArray("view-role", result) >= 0)
                                    },
                                    {
                                        id: "view-general-setting",
                                        text: "{{__('General Settings')}}",
                                        checked: ($.inArray("view-general-setting", result) >= 0)
                                    },
                                    {
                                        id: "access-variable_type",
                                        text: "{{__('Variable Type')}}",
                                        checked: ($.inArray("access-variable_type", result) >= 0)
                                    },
                                    {
                                        id: "access-variable_method",
                                        text: "{{__('Variable Method')}}",
                                        checked: ($.inArray("access-variable_method", result) >= 0)
                                    },
                                    {
                                        id: "view-payroll-components",
                                        text: "{{__('Payroll Components')}}",
                                        checked: ($.inArray("view-payroll-components", result) >= 0)
                                    },
                                    {
                                        id: "view-allowance-master",
                                        text: "{{__('Allowance Master')}}",
                                        checked: ($.inArray("view-allowance-master", result) >= 0)
                                    },
                                    {
                                        id: "view-perquisite-master",
                                        text: "{{__('Perquisite Master')}}",
                                        checked: ($.inArray("view-perquisite-master", result) >= 0)
                                    },
                                    {
                                        id: "view-attendance-policies",
                                        text: "{{__('Attendance Policies')}}",
                                        checked: ($.inArray("view-attendance-policies", result) >= 0)
                                    },
                                    {
                                        id: "view-ot-rules",
                                        text: "{{__('OT Rules')}}",
                                        checked: ($.inArray("view-ot-rules", result) >= 0)
                                    }
                                ]
                            },
                            {
                                id: "project-management",
                                text: "{{__('Project Management')}}",
                                expanded: true,
                                items: [{
                                        id: "project",
                                        text: "{{trans('file.Projects')}}",
                                        expanded: true,
                                        items: [{
                                                id: "view-project",
                                                text: "{{__('View Projects')}}",
                                                checked: ($.inArray("view-project", result) >= 0)
                                            },
                                            {
                                                id: "store-project",
                                                text: "{{__('Add Project')}}",
                                                checked: ($.inArray("store-project", result) >= 0)
                                            },
                                            {
                                                id: "edit-project",
                                                text: "{{__('Edit Project')}}",
                                                checked: ($.inArray("edit-project", result) >= 0)
                                            },
                                            {
                                                id: "delete-project",
                                                text: "{{__('Delete Project')}}",
                                                checked: ($.inArray("delete-project", result) >= 0)
                                            },
                                            {
                                                id: "assign-project",
                                                text: "{{__('Assign Project')}}",
                                                checked: ($.inArray("assign-project", result) >= 0)
                                            }
                                        ]
                                    },
                                    {
                                        id: "task",
                                        text: "{{trans('file.Tasks')}}",
                                        expanded: true,
                                        items: [{
                                                id: "view-task",
                                                text: "{{__('View Tasks')}}",
                                                checked: ($.inArray("view-task", result) >= 0)
                                            },
                                            {
                                                id: "store-task",
                                                text: "{{__('Add Task')}}",
                                                checked: ($.inArray("store-task", result) >= 0)
                                            },
                                            {
                                                id: "edit-task",
                                                text: "{{__('Edit Task')}}",
                                                checked: ($.inArray("edit-task", result) >= 0)
                                            },
                                            {
                                                id: "delete-task",
                                                text: "{{__('Delete Task')}}",
                                                checked: ($.inArray("delete-task", result) >= 0)
                                            },
                                            {
                                                id: "assign-task",
                                                text: "{{__('Assign Task')}}",
                                                checked: ($.inArray("assign-task", result) >= 0)
                                            }
                                        ]
                                    }
                                ]
                            }
                        ]
                    });

                    $("#treeview2").empty();
                    $("#treeview2").kendoTreeView({
                        checkboxes: {
                            checkChildren: true
                        },
                        check: onCheck,
                        dataSource: [{
                                id: "core_hr",
                                text: "{{trans('Core HR')}}",
                                expanded: true,
                                checked: ($.inArray("core_hr", result) >= 0),
                                items: [{
                                        id: "view-reimbursements",
                                        text: "{{__('Reimbursements')}}",
                                        checked: ($.inArray("view-reimbursements", result) >= 0)
                                    },
                                    {
                                        id: "view-expense_categories",
                                        text: "{{__('Expense Categories')}}",
                                        checked: ($.inArray("view-expense_categories", result) >= 0)
                                    }
                                ]
                            },
                            {
                                id: "organization",
                                text: "{{trans('Organization')}}",
                                expanded: true,
                                checked: ($.inArray("company", result) >= 0 || $.inArray("department", result) >= 0),
                                items: [{
                                        id: "view-company",
                                        text: "{{__('Branch / Financial Year')}}",
                                        checked: ($.inArray("view-company", result) >= 0)
                                    },
                                    {
                                        id: "view-department",
                                        text: "{{__('Department')}}",
                                        checked: ($.inArray("view-department", result) >= 0)
                                    },
                                    {
                                        id: "view-location",
                                        text: "{{__('Location')}}",
                                        checked: ($.inArray("view-location", result) >= 0)
                                    },
                                    {
                                        id: "view-designation",
                                        text: "{{__('Designation')}}",
                                        checked: ($.inArray("view-designation", result) >= 0)
                                    },
                                    {
                                        id: "view-announcement",
                                        text: "{{__('Announcements')}}",
                                        checked: ($.inArray("view-announcement", result) >= 0)
                                    },
                                    {
                                        id: "view-company_policy",
                                        text: "{{__('Company Policy')}}",
                                        checked: ($.inArray("view-company_policy", result) >= 0)
                                    }
                                ]
                            },
                            {
                                id: "timesheet",
                                text: "{{trans('Timesheets')}}",
                                expanded: true,
                                checked: ($.inArray("timesheet", result) >= 0),
                                items: [{
                                        id: "view-attendance",
                                        text: "{{__('View Attendances')}}",
                                        checked: ($.inArray("view-attendance", result) >= 0)
                                    },
                                    {
                                        id: "edit-attendance",
                                        text: "{{__('Add/Update Attendances')}}",
                                        checked: ($.inArray("edit-attendance", result) >= 0)
                                    },
                                    {
                                        id: "import-attendance",
                                        text: "{{__('Import Attendances')}}",
                                        checked: ($.inArray("import-attendance", result) >= 0)
                                    },
                                    {
                                        id: "view-office_shift",
                                        text: "{{__('Office Shift')}}",
                                        checked: ($.inArray("view-office_shift", result) >= 0)
                                    },
                                    {
                                        id: "view-holiday",
                                        text: "{{__('Manage Holiday')}}",
                                        checked: ($.inArray("view-holiday", result) >= 0)
                                    },
                                    {
                                        id: "view-leave",
                                        text: "{{__('Manage Leaves')}}",
                                        checked: ($.inArray("view-leave", result) >= 0)
                                    },
                                    {
                                        id: "approve-overtime",
                                        text: "{{__('Overtime Requests')}}",
                                        checked: ($.inArray("approve-overtime", result) >= 0)
                                    }
                                ]
                            }
                        ]
                    });

                    $("#treeview3").empty();
                    $("#treeview3").kendoTreeView({
                        checkboxes: {
                            checkChildren: true
                        },
                        check: onCheck,
                        dataSource: [{
                                id: "payroll",
                                text: "{{trans('Payroll')}}",
                                expanded: true,
                                items: [{
                                        id: "view-payslip",
                                        text: {
                                            {
                                                \
                                                Illuminate\ Support\ Js::from(__('Pay Salary & Reports'))
                                            }
                                        },
                                        checked: ($.inArray("view-payslip", result) >= 0)
                                    },
                                    {
                                        id: "view-automated-payroll-report",
                                        text: "{{__('Automated Payroll Report')}}",
                                        checked: ($.inArray("view-automated-payroll-report", result) >= 0)
                                    },
                                    {
                                        id: "view-paylist",
                                        text: "{{__('Payment History')}}",
                                        checked: ($.inArray("view-paylist", result) >= 0)
                                    },
                                    {
                                        id: "view-payroll-batch",
                                        text: "{{__('Payroll Configurations')}}",
                                        checked: ($.inArray("view-payroll-batch", result) >= 0)
                                    },
                                    {
                                        id: "view-deduction-preview",
                                        text: {
                                            {
                                                \
                                                Illuminate\ Support\ Js::from(__('Deduction Preview (PF, ESI, PT)'))
                                            }
                                        },
                                        checked: ($.inArray("view-deduction-preview", result) >= 0)
                                    },
                                    {
                                        id: "view-pt-slabs",
                                        text: "{{__('PT Slabs Setup')}}",
                                        checked: ($.inArray("view-pt-slabs", result) >= 0)
                                    },
                                    {
                                        id: "view-tax-configuration",
                                        text: "{{__('Tax Configuration')}}",
                                        checked: ($.inArray("view-tax-configuration", result) >= 0)
                                    }
                                ]
                            },
                            {
                                id: "hr_report",
                                text: "{{trans('HR Reports')}}",
                                expanded: true,
                                checked: ($.inArray("hr_report", result) >= 0),
                                items: [{
                                        id: "report-payslip",
                                        text: "{{__('Payslip Report')}}",
                                        checked: ($.inArray("report-payslip", result) >= 0)
                                    },
                                    {
                                        id: "report-attendance",
                                        text: "{{__('Attendance Report')}}",
                                        checked: ($.inArray("report-attendance", result) >= 0)
                                    },
                                    {
                                        id: "report-task",
                                        text: "{{__('Task Report')}}",
                                        checked: ($.inArray("report-task", result) >= 0)
                                    },
                                    {
                                        id: "report-employee",
                                        text: "{{__('Employees Report')}}",
                                        checked: ($.inArray("report-employee", result) >= 0)
                                    }
                                ]
                            },
                            {
                                id: "view-ticket",
                                text: "{{__('Support Tickets')}}",
                                checked: ($.inArray("view-ticket", result) >= 0)
                            }
                        ]
                    });

                    // function that gathers IDs of checked nodes
                    function checkedNodeIds(nodes, checkedNodes) {

                        for (var i = 0; i < nodes.length; i++) {
                            if (nodes[i].checked) {
                                getParentIds(nodes[i], checkedNodes);
                                checkedNodes.push(nodes[i].id);
                            }

                            if (nodes[i].hasChildren) {
                                checkedNodeIds(nodes[i].children.view(), checkedNodes);
                            }
                        }
                    }

                    function getParentIds(node, checkedNodes) {
                        if (node.parent() && node.parent().parent() && checkedNodes.indexOf(node.parent().parent().id) == -1) {
                            getParentIds(node.parent().parent(), checkedNodes);
                            checkedNodes.push(node.parent().parent().id);
                        }
                    }

                    // show checked node IDs on datasource change
                    function onCheck() {
                        checkedNodes = [];
                        var treeView1 = $('#treeview1').data("kendoTreeView"),
                            message;
                        var treeView2 = $('#treeview2').data("kendoTreeView"),
                            message;
                        var treeView3 = $('#treeview3').data("kendoTreeView"),
                            message;

                        //console.log(treeView.dataSource.view());
                        //console.log(checkedNodes);

                        checkedNodeIds(treeView1.dataSource.view(), checkedNodes);
                        checkedNodeIds(treeView2.dataSource.view(), checkedNodes);
                        checkedNodeIds(treeView3.dataSource.view(), checkedNodes);

                        // if (checkedNodes.length > 0) {
                        //     message = "IDs of checked nodes: " + checkedNodes.join();
                        // } else {
                        //     message = "No nodes checked.";
                        // }
                        // $("#result").html(message);
                    }

                }
            });


            $('#set_permission_btn').on('click', function() {

                if (checkedNodes) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-T{{trans('
                            file.OK ')}}EN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });
                    var target = '{{route('
                    set_permission ')}}';

                    $.ajax({
                        type: 'POST',
                        url: target,
                        data: {
                            checkedId: checkedNodes,
                            roleId: "{{ $role->id}}",
                        },
                        success: function(data) {
                            var html = '';
                            if (data.errors) {
                                html = '<div class="alert alert-danger">';
                                for (var count = 0; count < data.errors.length; count++) {
                                    html += '<p>' + data.errors[count] + '</p>';
                                }
                                html += '</div>';
                            }
                            if (data.success) {
                                html = '<div class="alert alert-success">' + data.success + '</div>';
                            }
                            if (data.error) {
                                html = '<div class="alert alert-danger">' + data.error + '</div>';
                            }
                            $('#form_result_permission').html(html).slideDown(100).delay(3000).slideUp(100);
                        }
                    });
                } else {
                    alert('{{__('
                        Please select atleast one checkbox ')}}');
                }


            });

        });
    })(jQuery);
</script>
@endpush