$(function () {
    'use strict';

    const baseUrl = ($('body').data('base-url') || '').replace(/\/$/, '');
    const apiBase = baseUrl + '/api/v1';

    function escHtml(text) {
        return $('<div>').text(text == null ? '' : String(text)).html();
    }

    // Confirm before destructive actions: <form data-confirm="Message?"> (replaces inline onsubmit)
    $('form[data-confirm]').on('submit', function () {
        return window.confirm($(this).data('confirm'));
    });

    // Post a comment with AJAX and show it without reloading the page.
    $('#comment-form').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $msg = $('#comment-msg').removeClass('nt-error nt-flash').text('');
        const $btn = $form.find('button[type=submit]').prop('disabled', true);

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .done(function (res) {
                const c = res.data || {};
                if (c.status === 'approved') {
                    const $item = $('<div class="comment">')
                        .append($('<span class="comment-author">').text(c.author_name))
                        .append(document.createTextNode(' (' + c.created_at + '):'))
                        .append('<br>')
                        .append(document.createTextNode(c.body));
                    $('#comment-list').prepend($item);
                    $('#comment-count').text(Number($('#comment-count').text()) + 1);
                    $('#no-comments').addClass('nt-hidden');
                }
                $form.find('textarea').val('');
                $msg.addClass('nt-flash').text(res.message);
                updateCsrf($form, res.csrf);
            })
            .fail(function (xhr) {
                const json = xhr.responseJSON || {};
                $msg.addClass('nt-error').text(json.message || 'Could not post comment. Please reload the page.');
                updateCsrf($form, json.csrf);
            })
            .always(function () {
                $btn.prop('disabled', false);
            });
    });

    // CodeIgniter regenerates the CSRF token after each POST; keep the form's hidden field current.
    function updateCsrf($form, token) {
        if (token) {
            $form.find('input[type=hidden]').first().val(token);
        }
    }

    // Client-side validation convenience on article form
    $('#article-editor-form').on('submit', function (e) {
        const title = $.trim($('#title').val());
        const summary = $.trim($('#summary').val());
        const body = $.trim($('#body').val());
        const $err = $('#client-form-error');
        const problems = [];

        if (title.length < 3) problems.push('Title must be at least 3 characters.');
        if (summary.length < 5) problems.push('Summary must be at least 5 characters.');
        if (body.length < 10) problems.push('Body must be at least 10 characters.');

        if (problems.length > 0) {
            e.preventDefault();
            $err.html('<b>' + problems.map(escHtml).join('<br>') + '</b>').removeClass('nt-hidden');
        } else {
            $err.addClass('nt-hidden');
        }
    });

    const $liveApp = $('#nt-live-app');
    if ($liveApp.length === 0) return;

    const state = {
        page: 1,
        perPage: 4,
        category: '',
        search: '',
        token: sessionStorage.getItem('newstech_api_token') || '',
        user: JSON.parse(sessionStorage.getItem('newstech_api_user') || 'null'),
    };

    const $grid = $('#api-feed-grid');

    function updateAuthUI() {
        if (state.token && state.user) {
            $('#api-auth-status').text('Token active for ' + state.user.name + ' (' + state.user.role + ')');
            $('#api-logout-btn').removeClass('nt-hidden');
        } else {
            $('#api-auth-status').text('Not authenticated.');
            $('#api-logout-btn').addClass('nt-hidden');
        }
    }

    function renderCard(a) {
        const img = a.image
            ? '<img src="' + escHtml(baseUrl + '/uploads/' + a.image) + '" class="nt-thumb" alt="' + escHtml(a.title) + '"><br>'
            : '';
        const url = baseUrl + '/article/' + encodeURIComponent(a.slug);

        return (
            '<div class="article-card">' +
                '<p class="nt-category">' + escHtml(a.category_name) + '</p>' +
                img +
                '<h3>' + escHtml(a.title) + '</h3>' +
                '<p>' + escHtml(a.summary) + '</p>' +
                '<p class="nt-card-preview nt-hidden">' + escHtml(a.body) + '</p>' +
                '<p>' +
                    '<a href="' + escHtml(url) + '">Read more</a> | ' +
                    '<button type="button" class="btn btn-sm btn-outline-dark nt-read-toggle">Preview</button>' +
                '</p>' +
            '</div>'
        );
    }

    function loadArticles(append) {
        $('#api-error, #api-empty').addClass('nt-hidden');
        $('#api-loading').removeClass('nt-hidden');

        $.getJSON(apiBase + '/articles', {
            page: state.page,
            per_page: state.perPage,
            category: state.category,
            search: state.search,
        })
            .done(function (res) {
                const items = (res && res.data) || [];
                const meta = (res && res.meta) || {};
                if (!append) $grid.empty();

                if (items.length === 0 && !append) {
                    $('#api-empty').removeClass('nt-hidden');
                } else {
                    items.forEach(function (item) {
                        $grid.append(renderCard(item));
                    });
                }
                $('#api-load-more').toggleClass('nt-hidden', !meta.has_more);
            })
            .fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to load articles.';
                $('#api-error').text(msg).removeClass('nt-hidden');
            })
            .always(function () {
                $('#api-loading').addClass('nt-hidden');
            });
    }

    $grid.on('click', '.nt-read-toggle', function () {
        const $btn = $(this);
        const $prev = $btn.closest('div').find('.nt-card-preview');
        $prev.toggleClass('nt-hidden');
        $btn.text($prev.hasClass('nt-hidden') ? 'Preview' : 'Hide');
    });

    $('#api-category-tabs').on('click', 'button', function () {
        state.category = $(this).data('category') || '';
        state.page = 1;
        loadArticles(false);
    });

    let timer = null;
    $('#api-live-search').on('input', function () {
        clearTimeout(timer);
        const q = $.trim($(this).val());
        timer = setTimeout(function () {
            state.search = q;
            state.page = 1;
            loadArticles(false);
        }, 250);
    });

    $('#api-search-clear').on('click', function () {
        $('#api-live-search').val('');
        state.search = '';
        state.page = 1;
        loadArticles(false);
    });

    $('#api-load-more').on('click', function () {
        state.page += 1;
        loadArticles(true);
    });

    $('#api-login-form').on('submit', function (e) {
        e.preventDefault();
        $.ajax({
            url: apiBase + '/auth/login',
            method: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({
                email: $('#api-email').val(),
                password: $('#api-password').val(),
            }),
        })
            .done(function (res) {
                state.token = res.data.token;
                state.user = res.data.user;
                sessionStorage.setItem('newstech_api_token', state.token);
                sessionStorage.setItem('newstech_api_user', JSON.stringify(state.user));
                updateAuthUI();
            })
            .fail(function (xhr) {
                $('#api-auth-status').text((xhr.responseJSON && xhr.responseJSON.message) || 'Login failed.');
            });
    });

    $('#api-logout-btn').on('click', function () {
        $.ajax({
            url: apiBase + '/auth/logout',
            method: 'POST',
            headers: { Authorization: 'Bearer ' + state.token },
        }).always(function () {
            state.token = '';
            state.user = null;
            sessionStorage.removeItem('newstech_api_token');
            sessionStorage.removeItem('newstech_api_user');
            updateAuthUI();
        });
    });

    $('#api-create-form').on('submit', function (e) {
        e.preventDefault();
        const $fb = $('#api-create-feedback').text('Sending...');
        $.ajax({
            url: apiBase + '/articles',
            method: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            headers: state.token ? { Authorization: 'Bearer ' + state.token } : {},
            data: JSON.stringify({
                title: $('#api-art-title').val(),
                category_id: Number($('#api-art-category').val()),
                summary: $('#api-art-summary').val(),
                body: $('#api-art-body').val(),
                status: 'published',
            }),
        })
            .done(function (res) {
                $fb.text(res.message || 'Created.');
                $('#api-create-form')[0].reset();
                state.page = 1;
                loadArticles(false);
            })
            .fail(function (xhr) {
                const json = xhr.responseJSON || {};
                let msg = json.message || 'Error ' + xhr.status;
                if (xhr.status === 422 && json.errors) {
                    msg += ' ' + Object.values(json.errors).join(' ');
                }
                $fb.text(msg);
            });
    });

    updateAuthUI();
    loadArticles(false);
});
