<script>
    (function ($) {
        "use strict";

        var formSelector = @json($formSelector);
        var submitUrl = @json($submitUrl);
        var redirectUrl = @json($redirectUrl);

        function renderMessages(messages, type) {
            var html = '<div class="alert alert-' + type + '">';

            $.each(messages, function (_, message) {
                html += '<p class="mb-1">' + message + '</p>';
            });

            html += '</div>';

            return html;
        }

        function toggleDayRow($toggle) {
            var index = $toggle.data('target');
            var isOff = $toggle.is(':checked');
            var $row = $(formSelector).find('.shift-day-row[data-day-index="' + index + '"]');
            var $timeInputs = $row.find('.js-day-time');

            if (isOff) {
                $timeInputs.val('').prop('disabled', true);
            } else {
                $timeInputs.prop('disabled', false);
            }
        }

        $(formSelector).find('.time').clockpicker({
            placement: 'top',
            align: 'left',
            donetext: 'done',
            twelvehour: true
        });

        $(document).on('change', formSelector + ' .js-off-day-toggle', function () {
            toggleDayRow($(this));
        });

        $(formSelector).find('.js-off-day-toggle').each(function () {
            toggleDayRow($(this));
        });

        $(document).on('submit', formSelector, function (event) {
            event.preventDefault();

            $.ajax({
                url: submitUrl,
                method: 'POST',
                data: new FormData(this),
                contentType: false,
                cache: false,
                processData: false,
                dataType: 'json',
                success: function (data) {
                    var html = '';

                    if (data.errors) {
                        html = renderMessages(data.errors, 'danger');
                    }

                    if (data.error) {
                        html = renderMessages([data.error], 'danger');
                    }

                    if (data.success) {
                        html = renderMessages([data.success], 'success');

                        setTimeout(function () {
                            window.location.href = redirectUrl;
                        }, 1000);
                    }

                    $(formSelector).find('#form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                },
                error: function (xhr) {
                    var response = xhr.responseJSON || {};
                    var messages = response.errors || [];

                    if (!messages.length && response.error) {
                        messages = [response.error];
                    }

                    if (!messages.length) {
                        messages = ['{{ __("Something went wrong. Please try again.") }}'];
                    }

                    $(formSelector).find('#form_result')
                        .html(renderMessages(messages, 'danger'))
                        .slideDown(300).delay(5000).slideUp(300);
                }
            });
        });
    })(jQuery);
</script>
