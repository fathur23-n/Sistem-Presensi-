<?php Auth::guard(); $u = Auth::user(); ?>

<div class="page-header">
  <h2><i class="fas fa-bell"></i> Notifikasi</h2>
  <button class="btn btn-outline" onclick="bacaSemua()"><i class="fas fa-check-double"></i> Tandai Semua Dibaca</button>
</div>

<div class="card">
  <div class="card-body" id="notif-list">
    <div class="text-center py-4"><div class="spinner-sm"></div></div>
  </div>
</div>

<script>
async function loadNotif() {
  const j = await api('GET', '/app/notifikasi/index');
  const data = j.data?.data || j.data || [];
  const el = document.getElementById('notif-list');
  if (!data.length) {
    el.innerHTML = '<div class="text-center text-muted py-5"><i class="fas fa-bell-slash" style="font-size:3rem;opacity:.2"></i><br><br>Belum ada notifikasi</div>';
    return;
  }
  el.innerHTML = data.map(n => `
    <div class="log-item ${!n.is_baca?'':'opacity-60'}" style="${!n.is_baca?'background:var(--tema-light);border-radius:8px;padding:8px 12px;margin-bottom:4px':'padding:8px 0;border-bottom:1px solid var(--border)'}">
      <div class="log-icon">${n.tipe==='cuti'?'🏖️':n.tipe==='lembur'?'⏰':n.tipe==='tukar_jadwal'?'🔄':'🔔'}</div>
      <div class="log-body">
        <div class="log-aksi" style="${!n.is_baca?'font-weight:700':''}">${n.judul}</div>
        <div style="font-size:13px;color:var(--text-muted);margin-top:2px">${n.isi}</div>
        <div class="log-meta">
          <span>${n.created_at ? new Date(n.created_at).toLocaleString('id-ID') : '—'}</span>
          ${!n.is_baca?`<button class="btn btn-sm btn-outline" style="padding:2px 8px;font-size:11px" onclick="bacaSatu(${n.id})">Tandai Dibaca</button>`:'<span style="color:#22c55e;font-size:11px">✓ Dibaca</span>'}
        </div>
      </div>
    </div>`).join('');
}

async function bacaSatu(id) {
  await api('POST', '/app/notifikasi/baca', {id});
  loadNotif();
}

async function bacaSemua() {
  await api('POST', '/app/notifikasi/baca-semua', {});
  showToast('Semua notifikasi ditandai dibaca');
  loadNotif();
}

loadNotif();
</script>
