// Header + panel navigasi yang sama di seluruh halaman setelah login.
// Auth diambil sekali melalui App.ready (app.js) - tidak ada fetch duplikat.
(function () {
    'use strict';

    if (!window.App || document.querySelector('.app-header, .sidebar')) return;

    const links = [
        {href: '/dashboard', icon: 'bi-speedometer2', label: 'Dashboard'},
        {href: '/input', icon: 'bi-person-plus', label: 'Input Data Siswa'},
        {href: '/asal-sekolah', icon: 'bi-building', label: 'Input Asal Sekolah'},
        {href: '/ranking', icon: 'bi-trophy', label: 'Ranking & Hasil'},
        {href: '/riwayat', icon: 'bi-clock-history', label: 'Riwayat Aktivitas'}
    ];

    document.body.classList.add('has-app-shell');

    const skip = document.createElement('a');
    skip.className = 'skip-link';
    skip.href = '#mainContent';
    skip.textContent = 'Lewati ke konten utama';

    const header = document.createElement('header');
    header.className = 'app-header';
    header.innerHTML =
        '<button type="button" class="nav-toggle" id="navToggle" aria-label="Buka menu" aria-expanded="false" aria-controls="sidebarNav">' +
        '<i class="bi bi-list"></i></button>' +
        '<a href="/dashboard" class="brand"><i class="bi bi-mortarboard-fill"></i> Sistem SNBP</a>' +
        '<div class="ms-auto d-flex align-items-center gap-3">' +
        '<span class="d-none d-sm-inline"><i class="bi bi-person-circle me-1"></i>' +
        '<span id="headerUser">Pengguna</span></span>' +
        '<button type="button" class="btn btn-sm btn-outline-light" id="logoutBtn">' +
        '<i class="bi bi-box-arrow-right me-1"></i>Keluar</button></div>';

    const nav = document.createElement('nav');
    nav.className = 'sidebar';
    nav.id = 'sidebarNav';
    nav.setAttribute('aria-label', 'Navigasi utama');
    const rawPath = window.location.pathname.replace(/\/$/, '') || '/dashboard';
    const path = rawPath.endsWith('.html') ? rawPath.slice(0, -5) : rawPath;
    nav.innerHTML = links.map(link => {
        const active = path === link.href ? ' active' : '';
        return '<a href="' + link.href + '" class="' + active.trim() + '"' +
            (active ? ' aria-current="page"' : '') + '>' +
            '<i class="bi ' + link.icon + '" aria-hidden="true"></i>' + link.label + '</a>';
    }).join('');

    const first = document.body.firstElementChild;
    document.body.insertBefore(skip, first);
    document.body.insertBefore(header, first);
    document.body.insertBefore(nav, first);

    let main = document.getElementById('mainContent');
    if (!main) {
        main = document.createElement('main');
        main.id = 'mainContent';
        main.className = 'app-main';
        // Elemen konten pertama sekarang berada tepat setelah nav.
        const target = nav.nextElementSibling;
        if (target && target !== skip && target !== header) {
            target.parentNode.insertBefore(main, target);
            main.appendChild(target);
        }
    } else {
        main.classList.add('app-main');
    }

    App.ready.then(state => {
        const el = document.getElementById('headerUser');
        if (!state.authenticated) {
            window.location.replace('/login');
            return;
        }
        if (el) el.textContent = state.username + ' · ' + state.role;
    });

    const toggle = document.getElementById('navToggle');
    if (toggle) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    nav.addEventListener('click', event => {
        const link = event.target.closest('a');
        if (!link) return;
        if (App.isDirty() && !window.confirm('Perubahan belum disimpan. Tetap tinggalkan halaman ini?')) {
            event.preventDefault();
            return;
        }
        nav.classList.remove('open');
        if (toggle) toggle.setAttribute('aria-expanded', 'false');
    });

    const logout = document.getElementById('logoutBtn');
    if (logout) {
        logout.addEventListener('click', () => {
            if (App.isDirty() && !window.confirm('Perubahan belum disimpan. Tetap keluar?')) return;
            logout.disabled = true;
            App.api('/api/auth/logout', {method: 'POST'})
                .catch(() => {})
                .then(() => window.location.href = '/login');
        });
    }
})();
