<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Sistem SNBP</title>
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
        .card{border:1px solid var(--border);border-radius:12px;box-shadow:0 12px 40px rgba(44,62,80,.16);padding:32px}
        .login-logo{width:52px;height:52px;border-radius:14px;background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;display:flex;align-items:center;justify-content:center;font-size:26px;margin:0 auto 12px}
        .form-control,.form-select{height:38px;border-color:var(--border);border-radius:6px;font-size:14px}
        .form-control:focus,.form-select:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(108,92,231,.18)}
        .form-label{font-size:13px;font-weight:600;margin-bottom:6px}
        .toast-container{position:fixed;top:20px;right:20px;z-index:1090}
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card">
                    <div class="login-logo"><i class="bi bi-mortarboard-fill"></i></div>
                    <div class="text-center mb-4">
                        <h2 style="font-size:20px;font-weight:700;margin-bottom:4px">Sistem SNBP</h2>
                        <div class="text-muted2" style="font-size:13px">Peneringkatan & Penetapan Siswa Eligible</div>
                    </div>
                    <form id="loginForm" method="POST" style="padding:0 24px 24px">
                        <div class="mb-3">
                            <label for="loginUsername" class="form-label">Username</label>
                            <input type="text" class="form-control" id="loginUsername" placeholder="Masukkan username" autocomplete="username" required>
                        </div>
                        <div class="mb-4">
                            <label for="loginPassword" class="form-label">Password</label>
                            <input type="password" class="form-control" id="loginPassword" placeholder="Masukkan password" autocomplete="current-password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right me-2"></i>Masuk</button>
                    </form>
                    <div class="text-center text-muted2 mt-3" style="font-size:12px">Demo: gunakan username <b>admin</b> atau <b>guru</b>, password bebas.</div>
                    <div class="text-center text-muted2 mt-3" style="font-size:12px">© 2026 Sistem Informasi SNBP</div>
                </div>
            </div>
        </div>
    </div>

    <script src="/assets/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('loginForm').addEventListener('submit', async e => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const response = await fetch('/api/auth/login', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    username: formData.get('loginUsername'),
                    password: formData.get('loginPassword')
                })
            });
            const data = await response.json();
            if (data.success) {
                window.location.href = '/dashboard';
            } else {
                alert(data.message || 'Login gagal');
            }
        });
    </script>
</body>
</html>