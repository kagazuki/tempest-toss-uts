$(function () {
    function updateThemeToggleButtons(theme) {
        $('[data-theme-toggle]').each(function () {
            const btn = $(this);
            if (theme === 'dark') {
                btn.html('<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>')
                   .attr('title', 'Ganti ke Mode Terang').attr('aria-label', 'Mode Terang');
            } else {
                btn.html('<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>')
                   .attr('title', 'Ganti ke Mode Gelap').attr('aria-label', 'Mode Gelap');
            }
        });
    }

    const currentTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
    updateThemeToggleButtons(currentTheme);

    $(document).on('click', '[data-theme-toggle]', function () {
        const nextTheme = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', nextTheme);
        try { localStorage.setItem('tempest_theme', nextTheme); } catch (e) {}
        updateThemeToggleButtons(nextTheme);
    });

    $('[data-confirm]').on('submit', function (event) {
        if (!window.confirm($(this).data('confirm'))) {
            event.preventDefault();
        }
    });

    const role = $('#role');
    const studentFields = $('.student-fields');

    function syncStudentFields() {
        const isStudent = role.val() === 'student';
        studentFields.prop('hidden', !isStudent);
        $('.staff-fields').prop('hidden', isStudent);
        studentFields.find('[data-student-required]').prop('required', isStudent);
    }

    role.on('change', syncStudentFields);
    syncStudentFields();

    $('[data-service-search]').on('input', function () {
        const query = $(this).val().toLocaleLowerCase().trim();
        const cards = $('[data-service-card]');
        let visibleCount = 0;
        const totalCount = cards.length;
        const emptyMessage = $('.service-search-empty');

        cards.each(function () {
            const matches = $(this).data('search').toLocaleLowerCase().includes(query);
            $(this).prop('hidden', !matches);
            visibleCount += matches ? 1 : 0;
        });

        if (totalCount > 0) {
            emptyMessage.prop('hidden', visibleCount > 0);
        }
        $('.service-count').text(visibleCount + ' / ' + totalCount);
    });

    $('[data-json-form]').on('submit', function (event) {
        event.preventDefault();

        const form = $(this);
        const submitButton = form.find(':submit').first();
        const payload = {};
        new FormData(this).forEach(function (value, key) {
            if (key !== '_token' && key !== '_method') {
                payload[key] = value;
            }
        });

        form.find('.json-form-error').remove();
        submitButton.prop('disabled', true);

        $.ajax({
            url: form.attr('action'),
            method: form.data('json-method'),
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify(payload),
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
            .done(function (response) {
                if (response.data && response.data.id) {
                    window.location.assign('/applications/' + response.data.id);
                    return;
                }

                window.location.reload();
            })
            .fail(function (xhr) {
                let message = document.body.dataset.requestFailed;
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    message = Object.values(xhr.responseJSON.errors).flat().join(' ');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                $('<div class="alert alert-danger json-form-error" role="alert"></div>')
                    .text(message)
                    .prependTo(form);
                submitButton.prop('disabled', false);
            });
    });

    $('[data-refresh-stats]').on('click', function () {
        const target = $('#application-stats');
        const button = $(this);
        const label = button.text();
        button.prop('disabled', true).text(document.body.dataset.loadingText);

        $.getJSON(target.data('stats-url'))
            .done(function (stats) {
                $('.stats-refresh-error').text('');
                Object.entries(stats).forEach(function ([key, value]) {
                    target.find('[data-stat="' + key + '"]').text(value);
                });
            })
            .fail(function () {
                $('.stats-refresh-error').text(target.data('refresh-error'));
            })
            .always(function () {
                button.prop('disabled', false).text(label);
            });
    });

    function refreshTracking() {
        const tracking = $('.application-tracking');
        if (!tracking.length) {
            return;
        }

        $.ajax({
            url: tracking.data('tracking-url'),
            dataType: 'json',
            headers: { Accept: 'application/json' }
        }).done(function (response) {
            tracking.find('.tracking-hint').removeClass('text-danger').text(tracking.data('tracking-message'));
            const data = response.data;
            const badge = $('[data-live-status]');
            badge.removeClass('status-waiting status-approved status-rejected status-cancelled')
                .addClass('status-' + data.status)
                .text(data.status_label);

            const history = $('[data-status-history]').empty();
            data.history.forEach(function (item) {
                const entry = $('<div class="timeline-item"><span class="timeline-dot"></span></div>').addClass('is-' + item.tone);
                $('<strong></strong>').text(item.status_label).appendTo(entry);
                $('<small></small>').text(item.changed_at + ' · ' + item.changed_by).appendTo(entry);
                if (item.note) {
                    $('<p></p>').text(item.note).appendTo(entry);
                }
                history.append(entry);
            });
        }).fail(function () {
            tracking.find('.tracking-hint').addClass('text-danger').text(tracking.data('tracking-error'));
        });
    }

    if ($('.application-tracking').length) {
        window.setInterval(refreshTracking, 20000);
    }

    const stats = $('#application-stats[data-auto-refresh="true"]');
    if (stats.length) {
        window.setInterval(function () {
            $.getJSON(stats.data('stats-url'))
                .done(function (values) {
                    $('.stats-refresh-error').text('');
                    Object.entries(values).forEach(function ([key, value]) {
                        stats.find('[data-stat="' + key + '"]').text(value);
                    });
                })
                .fail(function () {
                    $('.stats-refresh-error').text(stats.data('refresh-error'));
                });
        }, 30000);
    }
});
