// Utilitas bersama: satu request auth, CSRF, API client, toast, dan dirty-form guard.
// Dipakai semua halaman agar perilaku login/error/loading konsisten.
(function () {
    'use strict';

    const state = {
        authenticated: false,
        user: null,
        username: '',
        role: '',
        can: {},
        csrfToken: ''
    };

    // Satu-satunya pemanggilan /api/auth/status di seluruh aplikasi.
    const ready = fetch('/api/auth/status', {
        headers: {'Accept': 'application/json'},
        credentials: 'same-origin'
    })
        .then(response => response.json().catch(() => ({})))
        .then(data => {
            state.authenticated = !!data.authenticated;
            state.user = data.user || null;
            state.username = data.username || '';
            state.role = data.role || '';
            state.can = data.can || {};
            state.csrfToken = data.csrf_token || '';
            return state;
        })
        .catch(() => state);

    function api(url, options) {
        const opts = Object.assign({}, options || {});
        const method = String(opts.method || 'GET').toUpperCase();
        opts.headers = Object.assign({'Accept': 'application/json'}, opts.headers || {});

        if (!['GET', 'HEAD'].includes(method)) {
            opts.headers['X-CSRF-Token'] = state.csrfToken;
        }
        if (opts.body !== undefined && opts.body !== null && typeof opts.body !== 'string'
            && !(typeof FormData !== 'undefined' && opts.body instanceof FormData)) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(opts.body);
        }
        opts.credentials = 'same-origin';

        return fetch(url, opts).then(response => {
            return response.json().catch(() => ({})).then(data => {
                if (response.status === 401 && !/auth\/login/.test(url)) {
                    window.location.replace('/login');
                    throw new Error('Sesi berakhir. Silakan login lagi.');
                }
                if (!response.ok || data.success === false) {
                    const error = new Error(data.message || 'Permintaan gagal (' + response.status + ').');
                    error.status = response.status;
                    error.data = data;
                    throw error;
                }
                return data;
            });
        });
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    }

    function num(value) {
        const n = Number(value || 0);
        return n.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    function toast(message, type) {
        const map = {
            success: ['text-bg-success', 'bi-check-circle-fill'],
            danger: ['text-bg-danger', 'bi-exclamation-circle-fill'],
            warning: ['text-bg-warning', 'bi-exclamation-triangle-fill'],
            info: ['text-bg-primary', 'bi-info-circle-fill']
        };
        const pair = map[type] || map.info;
        const el = document.createElement('div');
        el.className = 'toast ' + pair[0] + ' border-0';
        el.setAttribute('role', type === 'danger' ? 'alert' : 'status');
        el.setAttribute('aria-live', type === 'danger' ? 'assertive' : 'polite');

        const body = document.createElement('div');
        body.className = 'toast-body d-flex align-items-start gap-2';
        const icon = document.createElement('i');
        icon.className = 'bi ' + pair[1] + ' mt-1';
        icon.setAttribute('aria-hidden', 'true');
        const text = document.createElement('span');
        text.textContent = String(message || '');
        body.appendChild(icon);
        body.appendChild(text);
        el.appendChild(body);

        let container = document.getElementById('toastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
        container.appendChild(el);
        if (window.bootstrap && bootstrap.Toast) {
            const instance = new bootstrap.Toast(el, {delay: 4000});
            instance.show();
            el.addEventListener('hidden.bs.toast', () => el.remove());
        } else {
            setTimeout(() => el.remove(), 4000);
        }
    }

    let dirty = false;
    function setDirty(value) {
        dirty = !!value;
        document.body.classList.toggle('is-dirty', dirty);
    }
    function isDirty() { return dirty; }

    function watchDirty(formId) {
        const form = typeof formId === 'string' ? document.getElementById(formId) : formId;
        if (!form) return;
        form.addEventListener('input', () => setDirty(true));
        form.addEventListener('change', () => setDirty(true));
        form.addEventListener('submit', () => setDirty(false));
        window.addEventListener('beforeunload', event => {
            if (!isDirty()) return;
            event.preventDefault();
            event.returnValue = '';
        });
    }

    window.App = {
        ready: ready,
        state: state,
        api: api,
        toast: toast,
        escapeHtml: escapeHtml,
        num: num,
        setDirty: setDirty,
        isDirty: isDirty,
        watchDirty: watchDirty
    };
})();
