<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Input Data Siswa - Sistem SNBP</title>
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
        .form-text{font-size:12px;color:var(--muted)}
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
            <div class="col-md-8 col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Input Data Siswa</h4>
                    </div>
                    <div class="card-body">
                        <form id="studentForm">
                            <input type="hidden" id="formAction" value="create">
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="fNisn">NISN <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="fNisn" inputmode="numeric" placeholder="1234567890" required>
                                    <div class="form-text" id="errNisn">16 digit angka, harus unik.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="fNama">Nama Siswa <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="fNama" placeholder="Nama lengkap siswa" required>
                                    <div class="form-text" id="errNama">Sesuai ijazah.</div>
                                </div>
                            </div>
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="fUjian">Nilai Ujian <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="fUjian" min="0" max="100" step="0.01" placeholder="0 – 100" required>
                                    <div class="form-text" id="errUjian">Rentang nilai 0–100.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="fRaport">Nilai Raport <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="fRaport" min="0" max="100" step="0.01" placeholder="0 – 100" required>
                                    <div class="form-text" id="errRaport">Rentang nilai 0–100.</div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info py-2 mt-3 small mb-0">
                                <i class="bi bi-info-circle me-1"></i> Bobot saat ini: Ujian 60% · Raport 40% (dari Kelola Kriteria).
                            </div>
                            
                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="button" class="btn btn-outline-secondary" onclick="window.history.back()">Batal</button>
                                <button type="submit" class="btn btn-primary" id="submitStudent">
                                    <i class="bi bi-calculator me-1"></i>Hitung & Simpan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="preview-box mt-3" id="previewBox">
        <div class="fw-semibold mb-2"><i class="bi bi-clipboard-data me-1"></i> Pratinjau Perhitungan</div>
        <div class="text-muted2" style="font-size:12px">Skor = (Ujian × 0,60) + (Raport × 0,40)</div>
        <hr style="border-color:#ddd7f7">
        <div class="text-muted2" style="font-size:12px">ESTIMASI SKOR</div>
        <div class="preview-score" id="previewScore">--,--</div>
        <div class="mt-2" id="previewStatus"><span class="text-muted2" style="font-size:12px">Status: —</span></div>
        <div class="form-text mt-3"><i class="bi bi-info-circle me-1"></i> Pratinjau memakai bobot saat ini. Hasil final dihitung oleh Python engine.</div>
    </div>

    <script src="/assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update preview when inputs change
        const previewScore = document.getElementById('previewScore');
        const previewStatus = document.getElementById('previewStatus');
        const ujianInput = document.getElementById('fUjian');
        const raportInput = document.getElementById('fRaport');
        let weights = {ujian: 0.6, raport: 0.4};
        
        // Ambil bobot aktif dari database
        fetch('/api/criteria')
            .then(r => r.json())
            .then(d => {
                if (d.criteria && d.criteria.length >= 2) {
                    weights.ujian = d.criteria[0].bobot;
                    weights.raport = d.criteria[1].bobot;
                    updatePreview();
                }
            })
            .catch(() => {});
        
        function updatePreview() {
            const u = parseFloat(ujianInput.value) || 0;
            const r = parseFloat(raportInput.value) || 0;
            
            if (isNaN(u) || isNaN(r)) {
                previewScore.textContent = '--,--';
                previewStatus.innerHTML = '<span class="text-muted2" style="font-size:12px">Status: —</span>';
                return;
            }
            
            // Send to API to calculate with current criteria
            fetch('/api/calculate', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    nilai_ujian: u,
                    nilai_raport: r,
                    bobot_ujian: weights.ujian,
                    bobot_raport: weights.raport
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    previewScore.textContent = data.total_skor.toLocaleString('id-ID', {minimumFractionDigits:2, maximumFractionDigits:2});
                    previewStatus.innerHTML = data.status_eligible 
                        ? '<span class="badge-status badge-layak"><i class="bi bi-check-circle-fill"></i> Layak</span>'
                        : '<span class="badge-status badge-tidak"><i class="bi bi-x-circle-fill"></i> Tidak Layak</span>';
                } else {
                    previewScore.textContent = '--,--';
                    previewStatus.innerHTML = '<span class="text-muted2" style="font-size:12px">Status: —</span>';
                }
            })
            .catch(err => {
                previewScore.textContent = '--,--';
                previewStatus.innerHTML = '<span class="text-muted2" style="font-size:12px">Status: —</span>';
            });
        }
        
        [ujianInput, raportInput].forEach(el => el.addEventListener('input', updatePreview));
        
        // Form submit
        document.getElementById('studentForm').addEventListener('submit', async e => {
            e.preventDefault();
            
            const nisn = document.getElementById('fNisn').value.trim();
            const nama = document.getElementById('fNama').value.trim();
            const u = parseFloat(document.getElementById('fUjian').value);
            const r = parseFloat(document.getElementById('fRaport').value);
            
            // Client-side validation
            let ok = true;
            const errNisn = document.getElementById('errNisn');
            const errNama = document.getElementById('errNama');
            const errUjian = document.getElementById('errUjian');
            const errRaport = document.getElementById('errRaport');
            
            // NISN validation
            const nisnPattern = /^\d{10,16}$/;
            if (!nisnPattern.test(nisn)) {
                errNisn.textContent = 'NISN harus 10-16 digit angka';
                errNisn.parentElement.classList.add('has-error');
                ok = false;
            } else {
                errNisn.textContent = '';
                errNisn.parentElement.classList.remove('has-error');
            }
            
            // Nama validation
            if (nama.length < 3) {
                errNama.textContent = 'Nama minimal 3 karakter';
                errNama.parentElement.classList.add('has-error');
                ok = false;
            } else {
                errNama.textContent = '';
                errNama.parentElement.classList.remove('has-error');
            }
            
            // Nilai validation
            if (isNaN(u) || u < 0 || u > 100) {
                errUjian.textContent = 'Nilai harus antara 0-100';
                errUjian.parentElement.classList.add('has-error');
                ok = false;
            } else {
                errUjian.textContent = '';
                errUjian.parentElement.classList.remove('has-error');
            }
            
            if (isNaN(r) || r < 0 || r > 100) {
                errRaport.textContent = 'Nilai harus antara 0-100';
                errRaport.parentElement.classList.add('has-error');
                ok = false;
            } else {
                errRaport.textContent = '';
                errRaport.parentElement.classList.remove('has-error');
            }
            
            if (!ok) {
                toast('Periksa kembali field yang ditandai.', 'danger');
                return;
            }
            
            // Show loading state
            const btn = document.getElementById('submitStudent');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menghitung…';
            
            // Submit form via API
            const formData = {
                nisn,
                nama,
                nilai_ujian: u,
                nilai_raport: r
            };
            
            const response = await fetch('/api/students', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(formData)
            });
            
            const data = await response.json();
            
            if (data.success) {
                toast('Data siswa berhasil disimpan.', 'success');
                // Redirect to ranking after a short delay
                setTimeout(() => {
                    window.location.href = '/ranking';
                }, 1000);
            } else {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-calculator me-1"></i>Hitung & Simpan';
                toast(data.message || 'Gagal menyimpan data', 'danger');
            }
        });
        
        // Initialize preview on load
        updatePreview();
        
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
            el.innerHTML = `<div class="toast-body"><i class="bi ${icon} me-2"></i>${msg}</div>`;
            document.getElementById('toastContainer').appendChild(el);
            const bsToast = new bootstrap.Toast(el, {delay: 4000});
            bsToast.show();
            el.addEventListener('hidden.bs.toast', () => el.remove());
        }
    </script>
</body>
</html>