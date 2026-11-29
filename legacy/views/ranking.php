<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ranking & Hasil - Sistem SNBP</title>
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
        .btn{height:38px;border-radius:6px;font-size:14px;font-weight:500}
        .btn-primary{--bs-btn-bg:var(--primary);--bs-btn-border-color:var(--primary);--bs-btn-hover-bg:var(--primary-dark);--bs-btn-hover-border-color:var(--primary-dark)}
        .btn-accent{background:var(--accent);border:1px solid var(--accent);color:#fff}
        .btn-accent:hover{background:#5b4bd6;border-color:#5b4bd6;color:#fff}
        .btn-danger{--bs-btn-bg:var(--danger);--bs-btn-border-color:var(--danger)}
        .card{border:1px solid var(--border);border-radius:8px;box-shadow:0 1px 3px rgba(44,62,80,.08)}
        .card-header{background:#fff;border-bottom:1px solid var(--border);font-weight:600;padding:14px 20px}
        .form-control,.form-select{height:38px;border-color:var(--border);border-radius:6px;font-size:14px}
        .form-control:focus,.form-select:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(108,92,231,.18)}
        .form-label{font-size:13px;font-weight:600;margin-bottom:6px}
        .text-muted2{color:var(--muted)}
        h1.page-title{font-size:24px;font-weight:700;margin:0}
        .breadcrumb{font-size:13px;margin-bottom:12px}
        .breadcrumb a{color:var(--muted);text-decoration:none}
        .stat-card{padding:18px 20px;height:100%}
        .stat-card .stat-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px}
        .stat-card .stat-value{font-size:32px;font-weight:700;line-height:1.1;margin-top:10px}
        .stat-card .stat-label{font-size:12px;color:var(--muted)}
        .quick-link{display:flex;align-items:center;gap:10px;padding:14px 16px;border:1px solid var(--border);border-radius:8px;background:#fff;text-decoration:none;color:var(--primary);font-weight:600;transition:.15s}
        .quick-link:hover{transform:translateY(-2px);box-shadow:0 6px 18px rgba(44,62,80,.10);color:var(--accent);border-color:#cfc7f5}
        .quick-link i{font-size:20px;color:var(--accent)}
        .badge-status{display:inline-flex;align-items:center;gap:4px;border-radius:999px;padding:5px 10px;font-size:12px;font-weight:600;white-space:nowrap}
        .badge-layak{background:#eafaf1;color:var(--success)}
        .badge-tidak{background:#fdedec;color:var(--danger)}
        .table>thead th{background:#f8f9fa;font-size:12px;text-transform:uppercase;letter-spacing:.03em;color:var(--muted);white-space:nowrap}
        .table>tbody td{vertical-align:middle}
        .table-hover>tbody tr:hover{background:#f6f8fa}
        .num{text-align:right;font-variant-numeric:tabular-nums}
        .preview-box{background:#f8f7ff;border:1px solid #e4dfff;border-radius:8px;padding:16px}
        .preview-score{font-size:28px;font-weight:700;color:var(--accent)}
        .total-indicator{font-weight:700}
        .total-indicator.valid{color:var(--success)}
        .total-indicator.invalid{color:var(--danger)}
        .empty-state{text-align:center;padding:48px 16px;color:var(--muted)}
        .empty-state i{font-size:40px;color:#cfd6dd}
        .toast-container{position:fixed;top:20px;right:20px;z-index:1090}
        @media (max-width:991.98px){
            .sidebar{display:none}
            .app-main{margin-left:0;padding:16px}
            .app-header{padding:0 14px}
        }
        @media (max-width:599.98px){
            .app-main{padding:14px}
            .stat-card .stat-value{font-size:26px}
            .btn{height:44px}
            .form-control,.form-select{height:44px}
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-12 col-lg-10">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Ranking & Hasil</h4>
                        <div class="form-text small"><i class="bi bi-info-circle me-1"></i> Bobot aktif: Ujian <span id="bobotUjian">0,60</span> · Raport <span id="bobotRaport">0,40</span> · Ambang layak 70,00</div>
                    </div>
                    <div class="card-body">
                        <form>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <input type="search" class="form-control" id="searchSiswa" placeholder="🔍 Cari NISN / nama siswa">
                                </div>
                                <div class="col-md-3">
                                    <select class="form-select" id="filterStatus">
                                        <option value="all">Semua</option>
                                        <option value="eligible">Layak</option>
                                        <option value="not_eligible">Tidak Layak</option>
                                    </select>
                                </div>
                                <div class="col-md-5 text-md-end">
                                    <button class="btn btn-outline-secondary" id="exportBtn">
                                        <i class="bi bi-download me-1"></i>Export CSV
                                    </button>
                                </div>
                            </div>
                        </form>
                        
                        <div id="rankingArea">
                            <!-- Content loaded via AJAX -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="/assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize ranking page
        let rankPage = 1;
        let search = '';
        let filter = 'all';
        let selected = new Set();
        
        // Load initial ranking data
        loadRankingArea();
        
        // Search input
        document.getElementById('searchSiswa').addEventListener('input', e => {
            search = e.target.value;
            rankPage = 1;
            loadRankingArea();
        });
        
        // Filter change
        document.getElementById('filterStatus').addEventListener('change', e => {
            filter = e.target.value;
            rankPage = 1;
            loadRankingArea();
        });
        
        // Export CSV
        document.getElementById('exportBtn').addEventListener('click', exportCSV);
        
        function loadRankingArea() {
            fetch('/api/students?page=' + rankPage + '&limit=20&search=' + encodeURIComponent(search) + '&filter=' + filter)
                .then(response => response.json())
                .then(data => {
                    renderRankingArea(data);
                })
                .catch(err => {
                    console.error('Error loading ranking:', err);
                });
        }
        
        function renderRankingArea(data) {
            const area = document.getElementById('rankingArea');
            const list = data.students || [];
            const total = data.total || 0;
            const lastPage = data.last_page || 1;
            const page = data.page || 1;
            
            if (!list.length) {
                area.innerHTML = '<div class="empty-state"><i class="bi bi-inbox"></i><div class="mt-2">Tidak ada data yang cocok.</div><button class="btn btn-accent btn-sm mt-3" onclick="window.location.href=\'/input\'">Input Data Siswa</button></div>';
                return;
            }
            
            // Render table
            const rows = list.slice((page - 1) * 20, page * 20);
            let tableHtml = '<div class="table-responsive table-card"><table class="table table-hover mb-0"><thead><tr>';
            tableHtml += '<th style="width:44px"><input type="checkbox" id="checkAll" aria-label="Pilih semua"></th>';
            tableHtml += '<th>No</th><th>NISN</th><th>Nama</th>';
            tableHtml += '<th class="num">Total Skor</th><th>Status Eligible</th>';
            tableHtml += '<th style="width:90px">Aksi</th></tr></thead><tbody>';
            
            rows.forEach((s, i) => {
                const no = (page - 1) * 20 + i + 1;
                const badgeClass = s.status_eligible === 1 ? 'badge-layak' : 'badge-tidak';
                const badgeText = s.status_eligible === 1 ? '✓ Layak' : '✕ Tidak Layak';
                tableHtml += '<tr>';
                tableHtml += '<td><input type="checkbox" class="row-check" value="' + s.id + '" ' + (selected.has(s.id) ? 'checked' : '') + '></td>';
                tableHtml += '<td>' + no + '</td>';
                tableHtml += '<td>' + s.nisn + '</td>';
                tableHtml += '<td>' + s.nama + '</td>';
                tableHtml += '<td class="num">' + s.total_skor.toLocaleString('id-ID', {minimumFractionDigits:2, maximumFractionDigits:2}) + '</td>';
                tableHtml += '<td><span class="badge-status ' + badgeClass + '">' + badgeText + '</span></td>';
                tableHtml += '<td><button class="btn btn-sm btn-outline-primary detail-btn" data-id="' + s.id + '">Detail</button></td>';
                tableHtml += '</tr>';
            });
            tableHtml += '</tbody></table></div>';
            
            // Render mobile cards
            let cardsHtml = '<div class="mobile-cards p-3">';
            rows.forEach((s, i) => {
                const no = (page - 1) * 20 + i + 1;
                const badgeClass = s.status_eligible === 1 ? 'badge-layak' : 'badge-tidak';
                cardsHtml += '<div class="card mb-2 p-3">';
                cardsHtml += '<div class="d-flex justify-content-between"><div><b>' + no + '. ' + s.nama + '</b></div><div class="text-muted2" style="font-size:12px">NISN ' + s.nisn + '</div></div>';
                cardsHtml += '<div><span class="badge-status ' + badgeClass + '"></span></div>';
                cardsHtml += '<div class="d-flex justify-content-between align-items-center mt-2">';
                cardsHtml += '<span>Skor <b>' + s.total_skor.toLocaleString('id-ID', {minimumFractionDigits:2, maximumFractionDigits:2}) + '</b></span>';
                cardsHtml += '<button class="btn btn-sm btn-outline-primary detail-btn" data-id="' + s.id + '">Detail →</button>';
                cardsHtml += '</div></div>';
            });
            cardsHtml += '</div>';
            
            // Render pagination
            let paginationHtml = '';
            if (lastPage > 1) {
                paginationHtml = '<div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">';
                paginationHtml += '<span class="text-muted2" style="font-size:12px">Menampilkan ' + ((page - 1) * 20 + 1) + '–' + Math.min(page * 20, total) + ' dari ' + total + ' siswa</span>';
                paginationHtml += '<div class="d-flex gap-1">';
                
                // Previous button
                paginationHtml += '<button class="btn btn-sm btn-outline-secondary ' + (page === 1 ? 'disabled' : '') + '" id="prevPage" ' + (page === 1 ? 'disabled' : '') + '>«</button>';
                
                // Page numbers
                const maxPageLinks = 5;
                let startPage = Math.max(1, page - 2);
                let endPage = Math.min(lastPage, page + 2);
                
                if (startPage > 1) {
                    paginationHtml += '<button class="btn btn-sm btn-outline-secondary" data-pg="1">1</button>';
                    if (startPage > 2) paginationHtml += '<span class="text-muted2">...</span>';
                }
                
                for (let p = startPage; p <= endPage; p++) {
                    paginationHtml += '<button class="btn btn-sm ' + (p === page ? 'btn-primary' : 'btn-outline-secondary') + '" data-pg="' + p + '" style="width:34px;height:32px">' + p + '</button>';
                }
                
                if (endPage < lastPage) {
                    paginationHtml += '<span class="text-muted2">...</span>';
                    paginationHtml += '<button class="btn btn-sm btn-outline-secondary" data-pg="' + lastPage + '">' + lastPage + '</button>';
                }
                
                // Next button
                paginationHtml += '<button class="btn btn-sm btn-outline-secondary ' + (page === lastPage ? 'disabled' : '') + '" id="nextPage" ' + (page === lastPage ? 'disabled' : '') + '>»</button>';
                
                paginationHtml += '</div></div>';
            }
            
            area.innerHTML = tableHtml + cardsHtml + paginationHtml;
            
            // Add event listeners
            area.querySelectorAll('.detail-btn').forEach(b => b.addEventListener('click', () => showDetail(b.dataset.id)));
            area.querySelectorAll('.row-check').forEach(c => c.addEventListener('change', () => {
                if (c.checked) selected.add(+c.value);
                else selected.delete(+c.value);
            }));
            area.querySelector('#checkAll').addEventListener('change', e => {
                const checks = area.querySelectorAll('.row-check');
                checks.forEach(c => {
                    c.checked = e.target.checked;
                    if (e.target.checked) selected.add(+c.value);
                    else selected.delete(+c.value);
                });
                renderRankingArea({students: list, total: data.total, last_page: data.last_page, page: data.page});
            });
            area.querySelectorAll('[data-pg]').forEach(b => b.addEventListener('click', () => {
                rankPage = +b.dataset.pg;
                loadRankingArea();
            }));
            area.querySelector('#prevPage').addEventListener('click', () => {
                rankPage--;
                loadRankingArea();
            });
            area.querySelector('#nextPage').addEventListener('click', () => {
                rankPage++;
                loadRankingArea();
            });
        }
        
        function exportCSV() {
            if (!selected.size) {
                toast('Tidak ada data untuk diekspor.', 'warning');
                return;
            }
            
            // Get selected students from current page
            const area = document.getElementById('rankingArea');
            const pageStudents = Array.from(area.querySelectorAll('.row-check:checked')).map(c => +c.value);
            
            if (!pageStudents.length) {
                toast('Tidak ada data terpilih.', 'warning');
                return;
            }
            
            // Fetch detailed data for selected students
            fetch('/api/students?search=' + encodeURIComponent(search) + '&filter=' + filter)
                .then(response => response.json())
                .then(data => {
                    const list = data.students || [];
                    const selectedStudents = list.filter(s => selected.has(s.id));
                    
                    if (!selectedStudents.length) {
                        toast('Tidak ada data untuk diekspor.', 'warning');
                        return;
                    }
                    
                    const head = ['No', 'NISN', 'Nama', 'Total Skor', 'Status Eligible'];
                    const body = selectedStudents.map((s, i) => [
                        i + 1,
                        s.nisn,
                        s.nama,
                        s.total_skor.toLocaleString('id-ID', {minimumFractionDigits:2, maximumFractionDigits:2}),
                        s.status_eligible === 1 ? 'Layak' : 'Tidak Layak'
                    ]);
                    
                    const csv = '\uFEFF' + [head, ...body].map(r => r.map(v => '"' + String(v).replace(/"/g, '""') + '"').join(',')).join('\r\n');
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(new Blob([csv], {type: 'text/csv;charset=utf-8'}));
                    a.download = 'ranking-snbp.csv';
                    a.click();
                    URL.revokeObjectURL(a.href);
                    toast(selectedStudents.length + ' data berhasil diekspor ke CSV.', 'success');
                })
                .catch(err => {
                    console.error('Error exporting CSV:', err);
                    toast('Gagal mengeksport CSV.', 'danger');
                });
        }
        
        function showDetail(id) {
            fetch('/api/students/' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.student) {
                        const s = data.student;
                        const getBobot = name => {
                            const c = document.querySelector('criteria-row');
                            // Simplified - use default
                            return name === 'Nilai Ujian' ? 0.6 : 0.4;
                        };
                        
                        document.getElementById('detailModalLabel').textContent = 'Detail Perhitungan — ' + s.nama;
                        const detailBody = document.getElementById('detailBody');
                        detailBody.innerHTML = `
                            <div class="detail-grid">
                                <div><div class="text-muted2" style="font-size:12px">NISN</div><div class="fw-semibold">${s.nisn}</div></div>
                                <div><div class="text-muted2" style="font-size:12px">Waktu Hitung</div><div class="fw-semibold">${s.created_at}</div></div>
                                <div><div class="text-muted2" style="font-size:12px">Nilai Ujian (bobot 0,60)</div><div class="fw-semibold">${s.nilai_ujian}</div></div>
                                <div><div class="text-muted2" style="font-size:12px">Nilai Raport (bobot 0,40)</div><div class="fw-semibold">${s.nilai_raport}</div></div>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center">
                                <div><div class="text-muted2" style="font-size:12px">TOTAL SKOR</div><div style="font-size:26px;font-weight:700">${s.total_skor.toLocaleString('id-ID', {minimumFractionDigits:2, maximumFractionDigits:2})}</div></div>
                                <div>${s.status_eligible === 1 ? '<span class="badge-status badge-layak"><i class="bi bi-check-circle-fill"></i> Layak</span>' : '<span class="badge-status badge-tidak"><i class="bi bi-x-circle-fill"></i> Tidak Layak</span>'}</div>
                            </div>
                            <hr>
                            <div class="text-muted2 mb-1" style="font-size:12px">INPUT DATA (JSON — calculation_logs.input_data)</div>
                            <pre class="bg-light p-2 rounded small mb-0">' + JSON.stringify({nisn: s.nisn, nama: s.nama, nilai_ujian: s.nilai_ujian, nilai_raport: s.nilai_raport, bobot_ujian: 0.6, bobot_raport: 0.4}, null, 2) + '</pre>
                        `;
                        new bootstrap.Modal(document.getElementById('detailModal')).show();
                    }
                })
                .catch(err => {
                    console.error('Error loading detail:', err);
                });
        }
        
        function toast(msg, type = 'info') {
            const map = {
                success: ['text-bg-success', 'bi-check-circle'],
                danger: ['text-bg-danger', 'bi-exclamation-circle'],
                warning: ['text-bg-warning', 'bi-exclamation-triangle'],
                info: ['text-bg-primary', 'bi-info-circle']
            };
            const [cls, icon] = map[type] || map.info;
            const el = document.createElement('div');
            el.className = `toast ${cls} border-0`;
            el.setAttribute('role', type === 'danger' ? 'alert' : 'status');
            el.innerHTML = '<div class="toast-body"><i class="bi ' + icon + ' me-2"></i>' + msg + '</div>';
            document.getElementById('toastContainer').appendChild(el);
            const bsToast = new bootstrap.Toast(el, {delay: 4000});
            bsToast.show();
            el.addEventListener('hidden.bs.toast', () => el.remove());
        }
        
        // Format number Indo
        function num(v) { return v.toLocaleString('id-ID', {minimumFractionDigits:2, maximumFractionDigits:2}); }
    </script>
</body>
</html>