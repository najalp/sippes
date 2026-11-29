// Header + panel navigasi yang sama di seluruh halaman aplikasi.
(function () {
    if (document.querySelector('.app-header, .sidebar')) return;

    const links = [
        {href: '/dashboard', icon: 'bi-speedometer2', label: 'Dashboard'},
        {href: '/input', icon: 'bi-person-plus', label: 'Input Data Siswa'},
        {href: '/asal-sekolah', icon: 'bi-building', label: 'Input Asal Sekolah'},
        {href: '/ranking', icon: 'bi-trophy', label: 'Ranking & Hasil'}
    ];

    document.body.classList.add('has-app-shell');

    const header = document.createElement('header');
    header.className = 'app-header';
    header.innerHTML =
        '<a href="/dashboard" class="brand"><i class="bi bi-mortarboard-fill"></i> Sistem SNBP</a>' +
        '<div class="ms-auto d-flex align-items-center gap-3">' +
        '<span class="d-none d-sm-inline"><i class="bi bi-person-circle me-1"></i>' +
        '<span id="headerUser">Pengguna</span></span>' +
        '<button type="button" class="btn btn-sm btn-outline-light" id="logoutBtn" style="height:32px">' +
        '<i class="bi bi-box-arrow-right me-1"></i>Keluar</button></div>';

    const nav = document.createElement('nav');
    nav.className = 'sidebar';
    nav.setAttribute('aria-label', 'Navigasi utama');
    const path = window.location.pathname.replace(/\/$/, '') || '/dashboard';
    nav.innerHTML = links.map(link => {
        const active = path === link.href ? ' active' : '';
        return '<a href="' + link.href + '" class="' + active.trim() + '">' +
            '<i class="bi ' + link.icon + '"></i>' + link.label + '</a>';
    }).join('');

    const first = document.body.firstElementChild;
    if (first) {
        document.body.insertBefore(header, first);
        document.body.insertBefore(nav, first);
        if (first.tagName === 'MAIN') {
            first.classList.add('app-main');
        } else {
            const main = document.createElement('main');
            main.className = 'app-main';
            first.parentNode.insertBefore(main, first);
            main.appendChild(first);
        }
    } else {
        document.body.appendChild(header);
        document.body.appendChild(nav);
    }

    fetch('/api/auth/status', {headers: {'Accept': 'application/json'}})
        .then(r => r.json())
        .then(data => {
            const el = document.getElementById('headerUser');
            if (el) el.textContent = data.authenticated ? data.username + ' · ' + data.role : 'Tamu';
            if (!data.authenticated) window.location.replace('/login');
        })
        .catch(() => window.location.replace('/login'));

    const logout = document.getElementById('logoutBtn');
    if (logout) {
        logout.addEventListener('click', async () => {
            await fetch('/api/auth/logout', {method: 'POST'});
            window.location.href = '/login';
        });
    }
})();
