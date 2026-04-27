<?php
// views/login.php — Halaman login (standalone, tanpa layout)
$gs = DB::table('global_settings')->first();
$namaRs = $gs['nama_instansi'] ?? 'RS Emma Mojokerto';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — <?= htmlspecialchars($namaRs) ?></title>
  <link rel="stylesheet" href="/absensi/assets/css/app.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body { min-height:100vh; display:flex; align-items:center; justify-content:center;
           background:var(--bg); font-family:'Inter',sans-serif; }
    .login-card { background:var(--card-bg); border:1px solid var(--border); border-radius:16px;
                  padding:40px; width:100%; max-width:400px; box-shadow:0 8px 32px rgba(0,0,0,.08); }
    .login-logo  { text-align:center; margin-bottom:28px; }
    .login-logo i { font-size:2.5rem; color:var(--tema); }
    .login-logo h2 { margin:8px 0 4px; font-size:1.2rem; color:var(--text); font-weight:700; }
    .login-logo p  { color:var(--text-muted); font-size:13px; }
    .form-group    { margin-bottom:16px; }
    .form-group label { display:block; font-size:13px; font-weight:600; color:var(--text); margin-bottom:6px; }
    .input-icon    { position:relative; }
    .input-icon i  { position:absolute; left:12px; top:50%; transform:translateY(-50%);
                     color:var(--text-muted); font-size:14px; }
    .input-icon input { padding-left:36px; }
    .btn-login     { width:100%; padding:12px; font-size:15px; font-weight:600;
                     border-radius:10px; margin-top:8px; }
    .remember-row  { display:flex; align-items:center; gap:8px; font-size:13px; color:var(--text-muted); }
    .err-msg { background:#FEE2E2; color:#991B1B; border-radius:8px; padding:10px 14px;
               font-size:13px; margin-bottom:16px; display:none; }
  </style>
</head>
<body>
<div class="login-card">
  <div class="login-logo">
    <i class="fas fa-hospital-alt"></i>
    <h2><?= htmlspecialchars($namaRs) ?></h2>
    <p>Sistem Absensi Digital</p>
  </div>
  <div class="err-msg" id="err-msg"></div>
  <div class="form-group">
    <label>Email</label>
    <div class="input-icon">
      <i class="fas fa-envelope"></i>
      <input id="email" type="email" class="form-control" placeholder="email@rsemma.id" autocomplete="username">
    </div>
  </div>
  <div class="form-group">
    <label>Password</label>
    <div class="input-icon">
      <i class="fas fa-lock"></i>
      <input id="password" type="password" class="form-control" placeholder="••••••••" autocomplete="current-password">
    </div>
  </div>
  <div class="remember-row" style="margin-bottom:20px">
    <input type="checkbox" id="remember" style="accent-color:var(--tema)">
    <label for="remember">Ingat saya selama 7 hari</label>
  </div>
  <button class="btn btn-primary btn-login" id="btn-login" onclick="doLogin(this)">
    <i class="fas fa-sign-in-alt"></i> Masuk
  </button>
</div>
<script>
document.addEventListener('keydown', e => { if (e.key === 'Enter') doLogin(document.getElementById('btn-login')); });
async function doLogin(btn) {
  const email    = document.getElementById('email').value.trim();
  const password = document.getElementById('password').value;
  const remember = document.getElementById('remember').checked;
  const err      = document.getElementById('err-msg');
  err.style.display = 'none';
  if (!email || !password) { err.textContent = 'Email dan password wajib diisi'; err.style.display = 'block'; return; }
  const orig = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Masuk...';
  try {
    const r = await fetch('/absensi/app/auth/login', {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ email, password, remember })
    });
    const j = await r.json();
    if (j.status === 'success') { window.location.href = '/absensi/?page=dashboard'; }
    else { err.textContent = j.message || 'Login gagal'; err.style.display = 'block'; }
  } catch(e) { err.textContent = 'Gagal terhubung ke server'; err.style.display = 'block'; }
  btn.disabled = false; btn.innerHTML = orig;
}
</script>
</body>
</html>
<?php exit; ?>
