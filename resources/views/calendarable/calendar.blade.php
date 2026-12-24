    <script>
        (function($) {
            "use strict";

            $(document).ready(function () {
                let calendarEl = document.getElementById('calendar');

                if (calendarEl && typeof FullCalendar !== 'undefined') {
                    try {
                        let calendar = new FullCalendar.Calendar(calendarEl, {
                            aspectRatio: 1.35,
                            plugins: ['interaction', 'dayGrid', 'timeGrid', 'list'],
                            header: {
                                left: 'prev,next today',
                                center: 'title',
                                right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
                            },
                            editable: true,
                            selectable: false,
                            navLinks: true,
                            events: {
                                url: '{{route('calendar.load')}}',
                                textColor: 'white',
                            },
                            eventTimeFormat: {
                                hour: '2-digit',
                                minute: '2-digit',
                                meridiem: true
                            },
                            eventClick: function (event) {
                                $.ajax({
                                    url: event.event.groupId,
                                    success: function (data) {
                                        $('#model_name').html(event.event.overlap);
                                        $('#details_model').modal('show');
                                        for (let key in data.data) {
                                            $('#table_data').append('<tr><th>' + key + '</th><td>' + data.data[key] + '</td></tr>');
                                        }
                                    }
                                });
                            },
                        });
                        $('.close').on('click', function () {
                            calendar.refetchEvents();
                        });
                        calendar.render();
                    } catch (e) {
                        console.error('Calendar init error:', e);
                    }
                }

                let date = $('.date');
                date.datepicker({
                    format: '{{ env('Date_Format_JS')}}',
                    autoclose: true,
                    todayHighlight: true
                });

                $(document).on('click', '[data-record="0"]', function () { $('#holidayModal').modal('show'); });
                $(document).on('click', '[data-record="1"]', function () { $('#leaveModal').modal('show'); });
                $(document).on('click', '[data-record="2"]', function () { $('#travelModal').modal('show'); });
                $(document).on('click', '[data-record="3"]', function () { $('#trainingModal').modal('show'); });
                $(document).on('click', '[data-record="4"]', function () { $('#projectModal').modal('show'); });

                $('[data-record="5"]').on('click', function (e) {
                    $('#taskModal').modal('show');
                });

                $('[data-record="6"]').on('click', function (e) {
                    $('#eventModal').modal('show');
                });

                $('[data-record="7"]').on('click', function (e) {
                    $('#meetingModal').modal('show');
                });


                $('#holiday_sample_form').on('submit', function (event) {
                    event.preventDefault();

                    $.ajax({
                        url: "{{ route('holidays.store') }}",
                        method: "POST",
                        data: new FormData(this),
                        contentType: false,
                        cache: false,
                        processData: false,
                        dataType: "json",
                        success: function (data) {
                            let html = '';
                            if (data.errors) {
                                html = '<div class="alert alert-danger">';
                                for (var count = 0; count < data.errors.length; count++) {
                                    html += '<p>' + data.errors[count] + '</p>';
                                }
                                html += '</div>';
                            }
                            if (data.error) {
                                html = '<div class="alert alert-danger">' + data.error + '</div>';
                            }
                            if (data.success) {
                                html = '<div class="alert alert-success">' + data.success + '</div>';
                                $('#holiday_sample_form')[0].reset();
                                $('select').selectpicker('refresh');
                                $('.date').datepicker('update');
                            }
                            $('#holiday_form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                        }
                    })
                });

                $('#leave_sample_form').on('submit', function (event) {
                    event.preventDefault();

                    let start_date = $("#leave_start_date").datepicker('getDate');
                    let end_date = $("#leave_end_date").datepicker('getDate');
                    let dayDiff = Math.ceil((end_date - start_date) / (1000 * 60 * 60 * 24)) + 1;

                    $('#diff_date_hidden').val(dayDiff);


                    $.ajax({
                        url: "{{ route('leaves.store') }}",
                        method: "POST",
                        data: new FormData(this),
                        contentType: false,
                        cache: false,
                        processData: false,
                        dataType: "json",
                        success: function (data) {
                            let html = '';
                            if (data.errors) {
                                html = '<div class="alert alert-danger">';
                                for (var count = 0; count < data.errors.length; count++) {
                                    html += '<p>' + data.errors[count] + '</p>';
                                }
                                html += '</div>';
                            }
                            if (data.limit) {
                                html = '<div class="alert alert-danger">' + data.limit + '</div>';
                            }
                            if (data.success) {
                                html = '<div class="alert alert-success">' + data.success + '</div>';
                                $('#leave_sample_form')[0].reset();
                                $('select').selectpicker('refresh');
                                $('.date').datepicker('update');
                            }
                            $('#leave_form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                        }
                    })
                });

                $('#travel_sample_form').on('submit', function (event) {
                    event.preventDefault();

                    $.ajax({
                        url: "{{ route('travels.store') }}",
                        method: "POST",
                        data: new FormData(this),
                        contentType: false,
                        cache: false,
                        processData: false,
                        dataType: "json",
                        success: function (data) {
                            let html = '';
                            if (data.errors) {
                                html = '<div class="alert alert-danger">';
                                for (var count = 0; count < data.errors.length; count++) {
                                    html += '<p>' + data.errors[count] + '</p>';
                                }
                                html += '</div>';
                            }
                            if (data.error) {
                                html = '<div class="alert alert-danger">' + data.error + '</div>';
                            }
                            if (data.success) {
                                html = '<div class="alert alert-success">' + data.success + '</div>';
                                $('#travel_sample_form')[0].reset();
                                $('select').selectpicker('refresh');
                                $('.date').datepicker('update');
                            }
                            $('#travel_form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                        }
                    })
                });

                $('#training_sample_form').on('submit', function (event) {
                    event.preventDefault();

                    $.ajax({
                        url: "{{ route('training_lists.store') }}",
                        method: "POST",
                        data: new FormData(this),
                        contentType: false,
                        cache: false,
                        processData: false,
                        dataType: "json",
                        success: function (data) {
                            let html = '';
                            if (data.errors) {
                                html = '<div class="alert alert-danger">';
                                for (let count = 0; count < data.errors.length; count++) {
                                    html += '<p>' + data.errors[count] + '</p>';
                                }
                                html += '</div>';
                            }
                            if (data.success) {
                                html = '<div class="alert alert-success">' + data.success + '</div>';
                                $('#training_sample_form')[0].reset();
                                $('select').selectpicker('refresh');
                                $('.date').datepicker('update');
                            }
                            $('#training_form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                        }
                    })
                });

                $('#project_sample_form').on('submit', function (event) {
                    event.preventDefault();

                    $.ajax({
                        url: "{{ route('projects.store') }}",
                        method: "POST",
                        data: new FormData(this),
                        contentType: false,
                        cache: false,
                        processData: false,
                        dataType: "json",
                        success: function (data) {
                            let html = '';
                            if (data.errors) {
                                html = '<div class="alert alert-danger">';
                                for (var count = 0; count < data.errors.length; count++) {
                                    html += '<p>' + data.errors[count] + '</p>';
                                }
                                html += '</div>';
                            }
                            if (data.success) {
                                html = '<div class="alert alert-success">' + data.success + '</div>';
                                $('#project_sample_form')[0].reset();
                                $('select').selectpicker('refresh');
                                $('.js-example-responsive').val(null).trigger('change');
                            }
                            $('#project_form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                        }
                    })
                });

                $('#task_sample_form').on('submit', function (event) {
                    event.preventDefault();

                    $.ajax({
                        url: "{{ route('tasks.store') }}",
                        method: "POST",
                        data: new FormData(this),
                        contentType: false,
                        cache: false,
                        processData: false,
                        dataType: "json",
                        success: function (data) {
                            let html = '';
                            if (data.errors) {
                                html = '<div class="alert alert-danger">';
                                for (var count = 0; count < data.errors.length; count++) {
                                    html += '<p>' + data.errors[count] + '</p>';
                                }
                                html += '</div>';
                            }
                            if (data.success) {
                                html = '<div class="alert alert-success">' + data.success + '</div>';
                                $('#task_sample_form')[0].reset();
                                $('select').selectpicker('refresh');
                                $('.js-example-responsive').val(null).trigger('change');
                            }
                            $('#task_form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                        }
                    });
                });

                $('#event_sample_form').on('submit', function (event) {
                    event.preventDefault();

                    $.ajax({
                        url: "{{ route('events.store') }}",
                        method: "POST",
                        data: new FormData(this),
                        contentType: false,
                        cache: false,
                        processData: false,
                        dataType: "json",
                        success: function (data) {
                            let html = '';
                            if (data.errors) {
                                html = '<div class="alert alert-danger">';
                                for (let count = 0; count < data.errors.length; count++) {
                                    html += '<p>' + data.errors[count] + '</p>';
                                }
                                html += '</div>';
                            }
                            if (data.success) {
                                html = '<div class="alert alert-success">' + data.success + '</div>';
                                $('#event_sample_form')[0].reset();
                                $('select').selectpicker('refresh');
                                $('.date').datepicker('update');
                            }
                            $('#event_form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                        }
                    })
                });

                $('#meeting_sample_form').on('submit', function (event) {
                    event.preventDefault();
                    $.ajax({
                        url: "{{ route('meetings.store') }}",
                        method: "POST",
                        data: new FormData(this),
                        contentType: false,
                        cache: false,
                        processData: false,
                        dataType: "json",
                        success: function (data) {
                            let html = '';
                            if (data.errors) {
                                html = '<div class="alert alert-danger">';
                                for (let count = 0; count < data.errors.length; count++) {
                                    html += '<p>' + data.errors[count] + '</p>';
                                }
                                html += '</div>';
                            }
                            if (data.success) {
                                html = '<div class="alert alert-success">' + data.success + '</div>';
                                $('#meeting_sample_form')[0].reset();
                                $('select').selectpicker('refresh');
                                $('.date').datepicker('update');
                            }
                            $('#meeting_form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                        }
                    })
                });


                $('.dynamic').change(function () {
                    if ($(this).val() !== '') {
                        let value = $(this).val();
                        let dependent = $(this).data('dependent');
                        let _token = $('input[name="_token"]').val();
                        $.ajax({
                            url: "{{ route('dynamic_department') }}",
                            method: "POST",
                            data: {value: value, _token: _token, dependent: dependent},
                            success: function (result) {
                                $('select').selectpicker("destroy");
                                $('.department').html(result);
                                $('select').selectpicker();

                            }
                        });
                    }
                });
                $('.department').change(function () {
                    if ($(this).val() !== '') {
                        let value = $(this).val();
                        let first_name = $(this).data('first_name');
                        let last_name = $(this).data('last_name');
                        let _token = $('input[name="_token"]').val();
                        $.ajax({
                            url: "{{ route('dynamic_employee_department') }}",
                            method: "POST",
                            data: {value: value, _token: _token, first_name: first_name, last_name: last_name},
                            success: function (result) {
                                $('select').selectpicker("destroy");
                                $('.employee').html(result);
                                $('select').selectpicker();

                            }
                        });
                    }
                });
                $('.get_employee').change(function () {
                    if ($(this).val() !== '') {
                        let value = $(this).val();
                        let first_name = $(this).data('first_name');
                        let last_name = $(this).data('last_name');
                        let _token = $('input[name="_token"]').val();
                        $.ajax({
                            url: "{{ route('dynamic_employee') }}",
                            method: "POST",
                            data: {value: value, _token: _token, first_name: first_name, last_name: last_name},
                            success: function (result) {
                                $('select').selectpicker("destroy");
                                $('.employee').html(result);
                                $('select').selectpicker();
                            }
                        });
                    }
                });


                $('.modal').on('hidden.bs.modal', function () {
                    $('#travel_sample_form')[0].reset();
                    $('#holiday_sample_form')[0].reset();
                    $('#training_sample_form')[0].reset();
                    $('#project_sample_form')[0].reset();
                    $('#leave_sample_form')[0].reset();
                    $('#task_sample_form')[0].reset();
                    $('#table_data').html('');
                    $('select').selectpicker('refresh');
                    $('.date').datepicker('update');
                });

                $('.js-example-responsive').select2({
                    placeholder: '{{__('Assign Employee...')}}',
                    width: 'resolve',
                    theme: "classic",
                });


            });

            tinymce.init({
                selector: '.des-editor',
                setup: function (editor) {
                    editor.on('change', function () {
                        editor.save();
                    });
                },
                height: 130,



                plugins: [
                    'advlist autolink lists link image charmap print preview anchor textcolor',
                    'searchreplace visualblocks code fullscreen',
                    'insertdatetime media table contextmenu paste code wordcount'
                ],
                toolbar: 'insert | undo redo |  formatselect | bold italic backcolor  | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat',
                branding: false
            });
        })(jQuery);

    </script>
    <section class="mt-4">
        <div class="container-fluid px-0">
            <div class="calendar-section-card">
                <div class="calendar-section-header">
                    <div class="title-area">
                        <h3>
                            <i class="dripicons-calendar text-primary"></i>
                            {{ __('Company Calendar & Schedules') }}
                        </h3>
                        <p>{{ __('View organizational events, official holidays, employee leave requests, and deadlines.') }}</p>
                    </div>
                </div>

                <div class="row no-gutters">
                    <!-- Left Options / Quick Action Sidebar -->
                    <div class="col-lg-3 col-md-4">
                        <div class="calendar-sidebar-panel">
                            <div class="sidebar-subheading">{{ trans('file.Options') }} / {{ __('Quick Actions') }}</div>
                            <input type="hidden" id="exact_date" value="">

                            <div id="list_group" class="d-flex flex-column">
                                @can('store-holiday')
                                    <button class="action-tile-btn tile-holiday calendar-options" data-record="0" type="button">
                                        <div class="tile-icon">
                                            <i class="dripicons-brightness-max"></i>
                                        </div>
                                        <div class="tile-text">
                                            <span>{{ trans('file.Holidays') }}</span>
                                            <small>{{ __('Add public or company holiday') }}</small>
                                        </div>
                                        <div class="tile-arrow">
                                            <i class="dripicons-chevron-right"></i>
                                        </div>
                                    </button>
                                @endcan

                                @can('store-leave')
                                    <button class="action-tile-btn tile-leave calendar-options" data-record="1" type="button">
                                        <div class="tile-icon">
                                            <i class="dripicons-mail"></i>
                                        </div>
                                        <div class="tile-text">
                                            <span>{{ __('Leave Request') }}</span>
                                            <small>{{ __('Apply employee leave request') }}</small>
                                        </div>
                                        <div class="tile-arrow">
                                            <i class="dripicons-chevron-right"></i>
                                        </div>
                                    </button>
                                @endcan

                                @can('store-travel')
                                    <button class="action-tile-btn tile-travel calendar-options" data-record="2" type="button">
                                        <div class="tile-icon">
                                            <i class="fa fa-plane"></i>
                                        </div>
                                        <div class="tile-text">
                                            <span>{{ __('Travel Request') }}</span>
                                            <small>{{ __('Log business trip details') }}</small>
                                        </div>
                                        <div class="tile-arrow">
                                            <i class="dripicons-chevron-right"></i>
                                        </div>
                                    </button>
                                @endcan

                                @can('store-training')
                                    <button class="action-tile-btn tile-training calendar-options" data-record="3" type="button">
                                        <div class="tile-icon">
                                            <i class="dripicons-trophy"></i>
                                        </div>
                                        <div class="tile-text">
                                            <span>{{ trans('file.Trainings') }}</span>
                                            <small>{{ __('Schedule employee trainings') }}</small>
                                        </div>
                                        <div class="tile-arrow">
                                            <i class="dripicons-chevron-right"></i>
                                        </div>
                                    </button>
                                @endcan

                                @can('store-project')
                                    <button class="action-tile-btn tile-project calendar-options" data-record="4" type="button">
                                        <div class="tile-icon">
                                            <i class="dripicons-to-do"></i>
                                        </div>
                                        <div class="tile-text">
                                            <span>{{ trans('file.Projects') }}</span>
                                            <small>{{ __('Create milestones & deadlines') }}</small>
                                        </div>
                                        <div class="tile-arrow">
                                            <i class="dripicons-chevron-right"></i>
                                        </div>
                                    </button>
                                @endcan

                                @can('store-task')
                                    <button class="action-tile-btn tile-task calendar-options" data-record="5" type="button">
                                        <div class="tile-icon">
                                            <i class="dripicons-checklist"></i>
                                        </div>
                                        <div class="tile-text">
                                            <span>{{ trans('file.Tasks') }}</span>
                                            <small>{{ __('Assign calendar task') }}</small>
                                        </div>
                                        <div class="tile-arrow">
                                            <i class="dripicons-chevron-right"></i>
                                        </div>
                                    </button>
                                @endcan
                            </div>

                            <!-- Visual Legend Guide -->
                            <div class="calendar-legend-box mt-3">
                                <div class="sidebar-subheading mb-2">{{ __('Legend') }}</div>
                                <div class="legend-item">
                                    <span class="legend-dot legend-holiday"></span>
                                    <span>{{ __('Official Holidays') }}</span>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-dot legend-leave"></span>
                                    <span>{{ __('Approved Leaves') }}</span>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-dot legend-project"></span>
                                    <span>{{ __('Project Deadlines') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Calendar Main Pane -->
                    <div class="col-lg-9 col-md-8">
                        <div class="calendar-main-pane">
                            <div id='calendar'></div>
                            <div class='container'></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


<div class="modal fade" id="details_model" tabindex="-1" role="dialog" aria-labelledby="basicModal"
     aria-hidden="true"
    >
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel"><span id="model_name"></span> {{trans('file.Info')}}</h4>
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
            </div>
            <div class="modal-body">

                <div class="row">
                    <div class="col-md-12">

                        <div class="table-responsive">

                            <table id="table_data" class="table  table-bordered">

                            </table>

                        </div>

                    </div>
                </div>


            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">{{trans('file.Close')}}</button>
        </div>
    </div>
</div>


@include('calendarable.holiday')
@include('calendarable.leave')
@include('calendarable.travel')
@include('calendarable.training')
@include('calendarable.project')
@include('calendarable.task')
@include('calendarable.event')
@include('calendarable.meeting')
