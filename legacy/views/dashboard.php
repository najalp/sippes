<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Sistem SNBP</title>
    <link href="/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root{
            --primary:#2c3e50; --primary-dark:#1f2d3d; --accent:#6c5ce7;
            --success:#27ae60; --danger:#e74c3c; --warning:#f39c12; --info:#3498db;
            --bg:#f4f4f4; --surface:#fff; --muted:#7f8c8d; --border:#e1e5ea;
        }
        *{box-sizing:border-box}
        body{font-family:"Segoe UI",system-ui,-apple-system,sans-serif;background:var(--bg);color:var(--primary);font-size:14px}
        .app-header{position:sticky;top:0;z-index:1030;height:56px;background:var(--primary);color:#fff;display:flex;align-items:center;padding:0 22px;gap:14px}
        .app-header .brand{color:#fff;text-decoration:none;font-weight:700;font-size:16px;display:flex;align-items:center;gap:8px}
        .sidebar{position:fixed;top:56px;bottom:0;left:0;width:230px;background:var(--primary);padding:14px 10px;overflow-y:auto}
        .sidebar a{display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:7px;color:#cfd8e3;text-decoration:none;font-weight:500;margin-bottom:4px}
        .sidebar a:hover{background:rgba(255,255,255,.08);color:#fff}
        .sidebar a.active{background:var(--accent);color:#fff}
        .app-main{margin-left:230px;padding:22px}
        .card{border:1px solid var(--border);border-radius:10px;box-shadow:0 1px 3px rgba(44,62,80,.08);background:var(--surface)}
        .card-header{background:#fff;border-bottom:1px solid var(--border);font-weight:600;padding:14px 20px;border-radius:10px 10px 0 0}
        .stat-card{padding:18px 20px;height:100%}
        .stat-card .stat-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px}
        .stat-card .stat-value{font-size:30px;font-weight:700;line-height:1.1;margin-top:10px}
        .stat-card .stat-label{font-size:12px;color:var(--muted)}
        .quick-link{display:flex;align-items:center;gap:10px;padding:14px 16px;border:1px solid var(--border);border-radius:8px;background:#fff;text-decoration:none;color:var(--primary);font-weight:600;transition:.15s;margin-bottom:10px}
        .quick-link:hover{transform:translateY(-2px);box-shadow:0 6px 18px rgba(44,62,80,.10);color:var(--accent);border-color:#cfc7f5}
        .quick-link i{font-size:20px;color:var(--accent)}
        .badge-status{display:inline-flex;align-items:center;gap:4px;border-radius:999px;padding:5px 10px;font-size:12px;font-weight:600}
        .badge-layak{background:#eafaf1;color:var(--success)}
        .badge-tidak{background:#fdedec;color:var(--danger)}
        .table>thead th{background:#f8f9fa;font-size:12px;text-transform:uppercase;letter-spacing:.03em;color:var(--muted)}
        .num{text-align:right;font-variant-numeric:tabular-nums}
        .btn{height:38px;border-radius:6px;font-size:14px;font-weight:500}
        .btn-primary{--bs-btn-bg:var(--primary);--bs-btn-border-color:var(--primary);--bs-btn-hover-bg:var(--primary-dark);--bs-btn-hover-border-color:var(--primary-dark)}
        .btn-accent{background:var(--accent);border:1px solid var(--accent);color:#fff}
        .btn-accent:hover{background:#5b4bd6;border-color:#5b4bd6;color:#fff}
        .form-control,.form-select{height:38px;border-color:var(--border);border-radius:6px;font-size:14px}
        .form-control:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(108,92,231,.18)}
        .toast-container{position:fixed;top:20px;right:20px;z-index:1090}
        @media (max-width:991.98px){
            .sidebar{display:none}
            .app-main{margin-left:0;padding:16px}
        }
    </style>
</head>
<body>
    <header class="app-header">
        <a href="/dashboard" class="brand"><i class="bi bi-mortarboard-fill"></i> Sistem SNBP</a>
        <div class="ms-auto d-flex align-items-center gap-3">
            <span class="d-none d-sm-inline"><i class="bi bi-person-circle me-1"></i><span id="headerUser">Admin</span></span>
            <button class="btn btn-sm btn-outline-light" id="logoutBtn" style="height:32px"><i class="bi bi-box-arrow-right me-1"></i>Keluar</button>
        </div>
    </header>

    <nav class="sidebar" aria-label="Navigasi utama">
        <a href="/dashboard" class="active"><i class="bi bi-speedometer2"></i>Dashboard</a>
        <a href="/input"><i class="bi bi-person-plus"></i>Input Data Siswa</a>
        <a href="#criteria"><i class="bi bi-sliders"></i>Kelola Kriteria</a>
        <a href="/ranking"><i class="bi bi-trophy"></i>Ranking &amp; Hasil</a>
    </nav>

    <main class="app-main" id="mainContent">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h1 style="font-size:24px;font-weight:700;margin:0">Dashboard</h1>
                <div class="text-muted" style="font-size:13px">Ringkasan peneringkatan siswa eligible SNBP</div>
            </div>
            <a href="/input" class="btn btn-accent"><i class="bi bi-plus-lg me-1"></i>Input Data</a>
        </div>

        <div class="row g-3 mb-4" id="statCards">
            <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-icon" style="background:#eef0ff;color:var(--accent)"><i class="bi bi-people-fill"></i></div><div class="stat-value" id="statTotal">—</div><div class="stat-label">Total Siswa</div></div></div>
            <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-icon" style="background:#eaf4ff;color:var(--info)"><i class="bi bi-graph-up"></i></div><div class="stat-value" id="statAvg">—</div><div class="stat-label">Rata-rata Skor</div></div></div>
            <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-icon" style="background:#eafaf1;color:var(--success)"><i class="bi bi-check-circle-fill"></i></div><div class="stat-value" id="statLayak">—</div><div class="stat-label">Siswa Layak</div></div></div>
            <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-icon" style="background:#fdedec;color:var(--danger)"><i class="bi bi-x-circle-fill"></i></div><div class="stat-value" id="statTidak">—</div><div class="stat-label">Tidak Layak</div></div></div>
        </div>

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Ranking Teratas</span>
                        <a href="/ranking" style="font-size:12px;color:var(--accent);text-decoration:none">Lihat semua →</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>#</th><th>NISN</th><th>Nama</th><th class="num">Skor</th><th>Status</th></tr></thead>
                            <tbody id="topRanking"><tr><td colspan="5" class="text-center text-muted py-4">Memuat data…</td></tr></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card mb-3" id="criteria">
                    <div class="card-header">Kelola Kriteria</div>
                    <div class="card-body">
                        <form id="criteriaForm">
                            <div class="mb-2">
                                <label class="form-label" style="font-size:13px;font-weight:600">Bobot Nilai Ujian</label>
                                <input type="number" class="form-control" id="bobotUjian" min="0" max="1" step="0.01" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label" style="font-size:13px;font-weight:600">Bobot Nilai Raport</label>
                                <input type="number" class="form-control" id="bobotRaport" min="0" max="1" step="0.01" required>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">Total: <b id="totalBobot">—</b> (harus 1.00)</small>
                                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">Akses Cepat</div>
                    <div class="card-body">
                        <a class="quick-link" href="/input"><i class="bi bi-person-plus"></i><span>Input Data Siswa Baru</span><i class="bi bi-arrow-right ms-auto"></i></a>
                        <a class="quick-link" href="/ranking"><i class="bi bi-trophy"></i><span>Lihat Ranking Hari Ini</span><i class="bi bi-arrow-right ms-auto"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div class="toast-container" id="toastContainer"></div>
    <script src="/assets/js/bootstrap.bundle.min.js"></script>
    <script>
        let criteriaData = [];

        fetch('/api/auth/status')
            .then(r => r.json())
            .then(data => {
                if (!data.authenticated) {
                    window.location.href = '/login';
                    return;
                }
                document.getElementById('headerUser').textContent = data.username + ' · ' + data.role;
                loadDashboard();
            })
            .catch(() => window.location.href = '/login');

        document.getElementById('logoutBtn').addEventListener('click', async () => {
            await fetch('/api/auth/logout', {method: 'POST'});
            window.location.href = '/login';
        });

        function loadDashboard() {
            fetch('/api/students?limit=1000')
                .then(r => r.json())
                .then(data => {
                    const list = data.students || [];
                    const total = data.total || list.length;
                    const avg = list.length ? list.reduce((a, s) => a + Number(s.total_skor), 0) / list.length : 0;
                    const layak = list.filter(s => s.status_eligible == 1).length;
                    document.getElementById('statTotal').textContent = total;
                    document.getElementById('statAvg').textContent = num(avg);
                    document.getElementById('statLayak').textContent = layak;
                    document.getElementById('statTidak').textContent = total - layak;
                    renderTop(list.slice(0, 5));
                })
                .catch(() => renderTop([]));

            fetch('/api/criteria')
                .then(r => r.json())
                .then(data => {
                    criteriaData = data.criteria || [];
                    const u = criteriaData[0];
                    const r = criteriaData[1];
                    if (u) document.getElementById('bobotUjian').value = u.bobot;
                    if (r) document.getElementById('bobotRaport').value = r.bobot;
                    updateTotal();
                });
        }

        function renderTop(list) {
            const body = document.getElementById('topRanking');
            if (!list.length) {
                body.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Belum ada data siswa. Silakan input data.</td></tr>';
                return;
            }
            body.innerHTML = list.map((s, i) => `
                <tr>
                    <td>${i + 1}</td>
                    <td>${s.nisn}</td>
                    <td class="fw-semibold">${s.nama}</td>
                    <td class="num">${num(s.total_skor)}</td>
                    <td>${s.status_eligible == 1 ? '<span class="badge-status badge-layak">Layak</span>' : '<span class="badge-status badge-tidak">Tidak Layak</span>'}</td>
                </tr>`).join('');
        }

        function updateTotal() {
            const u = parseFloat(document.getElementById('bobotUjian').value) || 0;
            const r = parseFloat(document.getElementById('bobotRaport').value) || 0;
            const total = u + r;
            const el = document.getElementById('totalBobot');
            el.textContent = num(total);
            el.style.color = Math.abs(total - 1) < 0.001 ? 'var(--success)' : 'var(--danger)';
        }
        document.getElementById('bobotUjian').addEventListener('input', updateTotal);
        document.getElementById('bobotRaport').addEventListener('input', updateTotal);

        document.getElementById('criteriaForm').addEventListener('submit', async e => {
            e.preventDefault();
            const items = [
                {id: criteriaData[0] && criteriaData[0].id, bobot: parseFloat(document.getElementById('bobotUjian').value)},
                {id: criteriaData[1] && criteriaData[1].id, bobot: parseFloat(document.getElementById('bobotRaport').value)}
            ].filter(i => i.id);
            const res = await fetch('/api/criteria', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({items})
            });
            const data = await res.json();
            toast(data.success ? 'Bobot kriteria berhasil diperbarui.' : (data.message || 'Gagal menyimpan bobot.'), data.success ? 'success' : 'danger');
            if (data.success) loadDashboard();
        });

        function num(v) { return Number(v).toLocaleString('id-ID', {minimumFractionDigits:2, maximumFractionDigits:2}); }

        function toast(msg, type = 'info') {
            const map = {success:['text-bg-success','bi-check-circle'], danger:['text-bg-danger','bi-exclamation-circle'], warning:['text-bg-warning','bi-exclamation-triangle'], info:['text-bg-primary','bi-info-circle']};
            const [cls, icon] = map[type] || map.info;
            const el = document.createElement('div');
            el.className = `toast ${cls} border-0`;
            el.innerHTML = `<div class="toast-body"><i class="bi ${icon} me-2"></i>${msg}</div>`;
            document.getElementById('toastContainer').appendChild(el);
            new bootstrap.Toast(el, {delay: 4000}).show();
            el.addEventListener('hidden.bs.toast', () => el.remove());
        }
    </script>
</body>
</html>
