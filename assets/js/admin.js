(function ($) {
    'use strict';

    $(document).on('click', '.hrmh-delete-link', function (event) {
        if (!window.confirm('Archive this record? It will be hidden from active lists but preserved in the database.')) {
            event.preventDefault();
        }
    });


    function showForm(targetSelector) {
        var $target = $(targetSelector);
        if (!$target.length) {
            return;
        }
        $target.removeClass('hrmh-is-hidden').attr('aria-hidden', 'false').show();
        $('html, body').animate({ scrollTop: Math.max(0, $target.offset().top - 80) }, 180);
        var $first = $target.find('input:not([type="hidden"]), select, textarea').filter(':visible:first');
        if ($first.length) {
            $first.trigger('focus');
        }
    }

    $(document).on('click', '.hrmh-add-new-button', function (event) {
        event.preventDefault();
        var target = $(this).attr('data-target') || $(this).data('target');
        showForm(target);
    });

    $(document).on('click', '.hrmh-cancel-form', function () {
        var $panel = $(this).closest('.hrmh-record-form-panel');
        if ($panel.hasClass('is-editing')) {
            window.location.href = window.location.href.replace(/([?&])(edit_id|edit_collection)=[^&]*/g, '').replace(/[?&]$/, '');
            return;
        }
        $panel.addClass('hrmh-is-hidden').attr('aria-hidden', 'true').hide();
        $panel.find('form').trigger('reset');
    });

    function setAjaxStatus($panel, type, message) {
        var $status = $panel.find('.hrmh-ajax-status');
        if (!$status.length) {
            $status = $('<div/>', { class: 'hrmh-ajax-status', role: 'status' }).prependTo($panel);
        }
        $status.removeClass('is-success is-error is-loading').addClass(type ? 'is-' + type : '').text(message || '');
    }

    $(document).on('submit', '#hrmh-form-crm_followups form', function (event) {
        if (!window.FormData || !window.coderslyERPAdmin || !coderslyERPAdmin.ajaxUrl || !coderslyERPAdmin.nonce) {
            return;
        }
        event.preventDefault();
        var $form = $(this);
        var $panel = $form.closest('.hrmh-record-form-panel');
        var $button = $form.find('button[type="submit"], input[type="submit"]').first();
        var defaultText = $button.is('input') ? $button.val() : $button.text();
        var formData = new FormData(this);
        formData.set('action', 'codersly_erp_save_followup');
        formData.set('nonce', coderslyERPAdmin.nonce);
        $button.prop('disabled', true);
        if ($button.is('input')) {
            $button.val('Saving...');
        } else {
            $button.text('Saving...');
        }
        setAjaxStatus($panel, 'loading', 'Saving follow-up...');
        $.ajax({
            url: coderslyERPAdmin.ajaxUrl,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false
        }).done(function (response) {
            if (!response || !response.success) {
                var fallback = response && response.data && response.data.message ? response.data.message : 'Could not save follow-up.';
                setAjaxStatus($panel, 'error', fallback);
                return;
            }
            setAjaxStatus($panel, 'success', response.data.message || 'Follow-up saved successfully.');
            if (response.data && response.data.redirect) {
                window.location.href = response.data.redirect;
            } else {
                window.location.reload();
            }
        }).fail(function (xhr) {
            var message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ? xhr.responseJSON.data.message : 'Could not save follow-up. Please try again.';
            setAjaxStatus($panel, 'error', message);
        }).always(function () {
            $button.prop('disabled', false);
            if ($button.is('input')) {
                $button.val(defaultText);
            } else {
                $button.text(defaultText);
            }
        });
    });

    function liveFilter($input) {
        var collection = $input.closest('[data-hrmh-live-search]').data('hrmh-live-search');
        var query = ($input.val() || '').toString().toLowerCase().trim();
        var $table = $('[data-hrmh-live-table="' + collection + '"]');
        if (!$table.length) {
            return;
        }
        var shown = 0;
        $table.find('tbody tr[data-hrmh-search-row]').each(function () {
            var $row = $(this);
            var matched = !query || $row.text().toLowerCase().indexOf(query) !== -1;
            $row.toggle(matched);
            if (matched) {
                shown++;
            }
        });
        $table.find('.hrmh-live-empty-row').toggle(shown === 0 && query.length > 0);
        $table.find('.hrmh-empty-row').toggle(query.length === 0);
    }

    $(document).on('input', '.hrmh-live-search-input', function () {
        liveFilter($(this));
    });
    $('.hrmh-live-search-input').each(function () {
        liveFilter($(this));
    });

    function syncAccountingHash() {
        if (!window.coderslyERPAdmin || coderslyERPAdmin.page !== 'codersly-erp-accounting') {
            return;
        }

        var hash = window.location.hash || '';
        if (!hash) {
            return;
        }

        var route = hash.replace(/^#\/?/, '').split('/')[0];
        var routeMap = {
            'dashboard': 'dashboard',
            'users': 'users',
            'transactions': 'transactions',
            'sales': 'transactions',
            'expenses': 'transactions',
            'payments': 'transactions',
            'products': 'products',
            'reports': 'reports',
            'settings': 'settings',
            'reimbursements': 'reimbursements',
            'inventory': 'inventory',
            'purchase-orders': 'purchase-orders',
            'woocommerce': 'woocommerce'
        };

        if (!routeMap[route]) {
            return;
        }

        $('.hrmh-wrap').attr('data-accounting-route', hash.replace('#/', ''));

        var current = new URL(window.location.href);
        var currentSection = current.searchParams.get('section') || 'dashboard';
        if (currentSection !== routeMap[route]) {
            current.searchParams.set('page', 'codersly-erp-accounting');
            current.searchParams.set('section', routeMap[route]);
            window.location.replace(current.toString());
        }
    }

    $(window).on('hashchange', syncAccountingHash);
    $(syncAccountingHash);
})(jQuery);

// v1.0.8: make custom checkbox rows reliably clickable even when theme/admin CSS overrides label behavior.
(function ($) {
    'use strict';
    $(document).on('click', '.hrmh-checkbox-line, .hrmh-checkbox-card', function (event) {
        var $target = $(event.target);
        if ($target.is('input[type="checkbox"]')) {
            return;
        }
        var $checkbox = $(this).find('input[type="checkbox"]').first();
        if (!$checkbox.length) {
            return;
        }
        event.preventDefault();
        $checkbox.prop('checked', !$checkbox.prop('checked')).trigger('change');
    });
})(jQuery);
