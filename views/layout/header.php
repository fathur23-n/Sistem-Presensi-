<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php
$appCfg    = require ROOT . '/config/app.php';
try { $setting = DB::table('global_settings')->first(); } catch(\Throwable $e) { $setting = []; }
$curUser   = Auth::check() ? Auth::user() : null;
$flash     = getFlash();
$pageTitle = $setting['nama_instansi'] ?? 'Sistem Presensi';
$temaKode  = $setting['tema_kode']     ?? 'biru';
?>
<title><?= htmlspecialchars($pageTitle) ?></title>
<link rel="stylesheet" href="/absensi/assets/css/app.css">
<link rel="stylesheet" href="/absensi/assets/css/themes.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script src="/absensi/assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/absensi/assets/js/app.js') ?>"></script>
</head>
<body>
<script>
// Apply tema dari DB (server-side), simpan ke localStorage agar konsisten
(function(){
  const t = '<?= htmlspecialchars($temaKode) ?>';
  document.documentElement.setAttribute('data-theme', t);
  localStorage.setItem('tema', t);
})();
</script>

<?php if ($curUser): ?>
<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <?php if (!empty($setting['logo'])): ?>
      <img src="/absensi/assets/uploads/<?= $setting['logo'] ?>" alt="Logo" class="brand-logo">
    <?php else: ?>
      <div style="width:36px;height:36px;border-radius:8px;background:var(--tema);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:16px;flex-shrink:0">RS</div>
    <?php endif; ?>
    <span class="brand-name"><?= htmlspecialchars($pageTitle) ?></span>
  </div>

  <nav class="sidebar-nav">
    <?php $role = $curUser['role']; ?>

    <a href="?page=dashboard"   class="nav-item <?= $page==='dashboard'?'active':''?>"><span class="nav-icon"><i class="fas fa-home"></i></span> Dashboard</a>
    <a href="?page=absensi"     class="nav-item <?= $page==='absensi'?'active':''?>"><span class="nav-icon"><i class="fas fa-map-marker-alt"></i></span> Absensi</a>
    <a href="?page=jadwal"      class="nav-item <?= $page==='jadwal'?'active':''?>"><span class="nav-icon"><i class="fas fa-calendar-alt"></i></span> Jadwal</a>
    <a href="?page=cuti"        class="nav-item <?= $page==='cuti'?'active':''?>"><span class="nav-icon"><i class="fas fa-umbrella-beach"></i></span> Cuti</a>
    <a href="?page=lembur"      class="nav-item <?= $page==='lembur'?'active':''?>"><span class="nav-icon"><i class="fas fa-clock"></i></span> Lembur</a>
    <a href="?page=tukar-jadwal" class="nav-item <?= $page==='tukar-jadwal'?'active':''?>"><span class="nav-icon"><i class="fas fa-exchange-alt"></i></span> Tukar Jadwal</a>
    <a href="?page=notifikasi"  class="nav-item <?= $page==='notifikasi'?'active':''?>"><span class="nav-icon"><i class="fas fa-bell"></i></span> Notifikasi <span class="notif-badge-nav" id="notif-nav-count" style="display:none"></span></a>

    <?php if (in_array($role, ['hrd','kanit','superadmin'])): ?>
    <div class="nav-divider">Manajemen</div>
    <a href="?page=laporan"    class="nav-item <?= $page==='laporan'?'active':''?>"><span class="nav-icon"><i class="fas fa-chart-bar"></i></span> Laporan</a>
    <a href="?page=evaluasi"   class="nav-item <?= $page==='evaluasi'?'active':''?>"><span class="nav-icon"><i class="fas fa-exclamation-triangle"></i></span> Evaluasi</a>
    <?php endif; ?>

    <?php if (in_array($role, ['superadmin','hrd'])): ?>
    <div class="nav-divider">Admin</div>
    <a href="?page=karyawan"  class="nav-item <?= $page==='karyawan'?'active':''?>"><span class="nav-icon"><i class="fas fa-users"></i></span> Karyawan & Akun</a>
    <a href="?page=jam-kerja" class="nav-item <?= $page==='jam-kerja'?'active':''?>"><span class="nav-icon"><i class="fas fa-business-time"></i></span> Jam Kerja</a>
    <?php endif; ?>

    <?php if ($role === 'superadmin'): ?>
    <a href="?page=log"         class="nav-item <?= $page==='log'?'active':''?>"><span class="nav-icon"><i class="fas fa-history"></i></span> Activity Log</a>
    <?php endif; ?>
    <?php if (in_array($role, ['superadmin','hrd'])): ?>
    <a href="?page=pengaturan"  class="nav-item <?= $page==='pengaturan'?'active':''?>"><span class="nav-icon"><i class="fas fa-cog"></i></span> Pengaturan</a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-user">
    <div class="user-avatar"><?= mb_substr($curUser['nama'], 0, 1) ?></div>
    <div class="user-info">
      <div class="user-name"><?= htmlspecialchars(mb_substr($curUser['nama'],0,20)) ?></div>
      <div class="user-role"><?= ucfirst($curUser['role']) ?></div>
    </div>
  </div>
</div>

<!-- SIDEBAR OVERLAY (mobile) -->
<div id="sidebar-overlay" onclick="closeSidebar()" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999"></div>

<!-- TEMA MENU (di body level biar fixed positioning tidak kena parent) -->
<div id="tema-menu" style="display:none;position:fixed;right:12px;top:60px;background:var(--card-bg);border:1px solid var(--border);border-radius:12px;padding:14px;z-index:1200;width:216px;box-shadow:0 8px 32px rgba(0,0,0,.16)">
  <div style="font-size:11px;font-weight:600;color:var(--text-muted);margin-bottom:10px;letter-spacing:.5px">PILIH TEMA</div>
  <div class="tema-picker" id="tema-picker"></div>
</div>

<!-- TOPBAR -->
<div class="topbar" id="topbar">
  <button class="topbar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
  <div class="topbar-right">
    <!-- Tema Switcher -->
    <button class="topbar-btn" id="tema-toggle-btn" onclick="toggleTemaMenu()" title="Ganti Tema"><i class="fas fa-palette"></i></button>
    <a href="?page=notifikasi" class="topbar-btn notif-btn" id="notif-btn">
      <i class="fas fa-bell"></i>
      <span class="notif-badge" id="notif-count" style="display:none">0</span>
    </a>
    <a href="?page=profil" class="topbar-btn" title="Profil"><i class="fas fa-user"></i><span class="topbar-label"> Profil</span></a>
    <a href="#" onclick="logout()" class="topbar-btn" title="Keluar"><i class="fas fa-sign-out-alt"></i><span class="topbar-label"> Keluar</span></a>
  </div>
</div>

<div class="main-content" id="main-content">
<?php endif; ?>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['type'] ?>" id="flash-msg" class="flash-msg-responsive">
  <?= htmlspecialchars($flash['message']) ?>
  <button onclick="this.parentElement.remove()" style="float:right;background:none;border:none;cursor:pointer;font-size:16px">×</button>
</div>
<script>setTimeout(()=>{const el=document.getElementById('flash-msg');if(el)el.remove();},4000);</script>
<?php endif; ?>

<style>
@keyframes slideIn{from{opacity:0;transform:translateX(40px)}to{opacity:1;transform:translateX(0)}}
@keyframes slideInDown{from{opacity:0;transform:translateX(-50%) translateY(-10px)}to{opacity:1;transform:translateX(-50%) translateY(0)}}

/* Flash alert — desktop: pojok kanan, mobile: center atas */
.flash-msg-responsive {
  position: fixed;
  top: 68px;
  right: 20px;
  z-index: 9999;
  min-width: 280px;
  max-width: 380px;
  animation: slideIn .3s ease;
  box-shadow: 0 4px 20px rgba(0,0,0,.15);
}
@media (max-width: 600px) {
  .flash-msg-responsive {
    left: 50%;
    right: auto;
    width: calc(100vw - 32px);
    max-width: 100%;
    transform: translateX(-50%);
    animation: slideInDown .3s ease;
  }
}
.notif-badge-nav{background:var(--tema);color:#fff;border-radius:10px;padding:1px 6px;font-size:10px;margin-left:auto}
.sidebar-nav .nav-item{display:flex;align-items:center;gap:8px}
.nav-icon{width:20px;text-align:center;flex-shrink:0}
</style>