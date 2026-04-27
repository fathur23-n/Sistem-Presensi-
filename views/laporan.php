<?php Auth::guard(); if (!Auth::is('hrd','superadmin','kanit')) { header('Location: ?page=dashboard'); exit; } ?>

<style>
.filter-pill { display:inline-flex;gap:4px;background:var(--bg);border-radius:30px;padding:4px;margin-bottom:16px; }
.filter-pill button { padding:6px 16px;border-radius:20px;border:none;cursor:pointer;font-size:13px;font-weight:500;background:transparent;color:var(--text-muted);transition:all .2s; }
.filter-pill button.active { background:var(--card-bg);color:var(--tema);box-shadow:0 1px 4px rgba(0,0,0,.1); }
.summary-grid { display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px; }
@media(max-width:700px){.summary-grid{grid-template-columns:repeat(2,1fr)}}
.scard { background:var(--card-bg);border-radius:12px;padding:18px;border:1px solid var(--border);position:relative;overflow:hidden; }
.scard::before { content:'';position:absolute;top:0;left:0;right:0;height:3px; }
.scard.hadir::before{background:#22c55e}
.scard.terlambat::before{background:#f59e0b}
.scard.absen::before{background:#ef4444}
.scard.total::before{background:var(--tema)}
.scard-num{font-size:2rem;font-weight:800;line-height:1}
.scard-lbl{font-size:12px;color:var(--text-muted);margin-top:4px}
.tabs{display:flex;gap:0;border-bottom:2px solid var(--border);margin-bottom:16px}
.tab{padding:10px 20px;cursor:pointer;font-weight:500;font-size:13px;color:var(--text-muted);border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .2s}
.tab.active{color:var(--tema);border-color:var(--tema)}
.tab-content{display:none}.tab-content.active{display:block}
</style>

<div class="page-header">
  <h2><i class="fas fa-chart-bar"></i> Laporan Kehadiran</h2>
  <div class="d-flex gap-2">
    <button class="btn btn-success" onclick="exportData('csv')"><i class="fas fa-file-csv"></i> Export CSV</button>
  </div>
</div>

<!-- FILTER -->
<div class="card mb-3">
  <div class="card-body">
    <div class="filter-pill">
      <button id="pill-tahunan" onclick="setMode('tahunan')">📅 Tahunan</button>
      <button id="pill-bulanan" onclick="setMode('bulanan')" class="active">📆 Bulanan</button>
      <button id="pill-custom"  onclick="setMode('custom')">🗓️ Custom</button>
    </div>
    <div class="row-flex gap-3 flex-wrap align-items-end">
      <div class="form-group mb-0 fil-tahunan fil-bulanan">
        <label>Tahun</label>
        <select id="fil-tahun" class="form-control" onchange="loadLaporan()">
          <?php for($y=date('Y')-2;$y<=date('Y');$y++): ?><option value="<?=$y?>" <?=$y==date('Y')?'selected':''?>><?=$y?></option><?php endfor; ?>
        </select>
      </div>
      <div class="form-group mb-0 fil-bulanan">
        <label>Bulan</label>
        <select id="fil-bulan" class="form-control" onchange="loadLaporan()">
          <?php $bln=['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
          for($m=1;$m<=12;$m++): ?><option value="<?=$m?>" <?=$m==date('n')?'selected':''?>><?=$bln[$m]?></option><?php endfor; ?>
        </select>
      </div>
      <div class="form-group mb-0 fil-custom" style="display:none">
        <label>Dari</label>
        <input id="fil-dari" type="date" class="form-control" value="<?=date('Y-m-01')?>">
      </div>
      <div class="form-group mb-0 fil-custom" style="display:none">
        <label>Sampai</label>
        <input id="fil-sampai" type="date" class="form-control" value="<?=date('Y-m-t')?>">
      </div>
      <div class="form-group mb-0" id="wrap-unit">
        <label>Unit / Departemen</label>
        <select id="fil-unit" class="form-control" onchange="loadLaporan()">
          <option value="">Semua Unit</option>
        </select>
      </div>
      <div class="form-group mb-0 fil-custom">
        <label>&nbsp;</label>
        <button class="btn btn-primary" onclick="loadLaporan()"><i class="fas fa-search"></i> Tampilkan</button>
      </div>
    </div>
  </div>
</div>

<!-- SUMMARY CARDS -->
<div class="summary-grid" id="summary-cards">
  <div class="scard hadir"><div class="scard-num" id="s-hadir">—</div><div class="scard-lbl">Total Kehadiran</div></div>
  <div class="scard terlambat"><div class="scard-num" id="s-terlambat">—</div><div class="scard-lbl">Terlambat</div></div>
  <div class="scard absen"><div class="scard-num" id="s-absen">—</div><div class="scard-lbl">Absen</div></div>
  <div class="scard total"><div class="scard-num" id="s-total">—</div><div class="scard-lbl">Total Records</div></div>
</div>

<!-- CHART ROW -->
<div class="row-2 mb-3">
  <div class="card">
    <div class="card-header"><h3>Kehadiran per Unit</h3></div>
    <div class="card-body"><div class="chart-wrap"><canvas id="chart-unit"></canvas></div></div>
  </div>
  <div class="card">
    <div class="card-header"><h3>Tren Status Kehadiran</h3></div>
    <div class="card-body"><div class="chart-wrap"><canvas id="chart-status"></canvas></div></div>
  </div>
</div>

<!-- TABS -->
<div class="card">
  <div class="card-body pb-0">
    <div class="tabs">
      <div class="tab active" onclick="switchTab('per-unit')">📊 Ringkasan per Unit</div>
      <div class="tab" onclick="switchTab('per-user')">👤 Detail per Karyawan</div>
      <div class="tab" onclick="switchTab('detail')">📋 Data Lengkap</div>
    </div>
  </div>

  <!-- Per Unit -->
  <div id="tab-per-unit" class="tab-content active card-body p-0">
    <div class="table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Unit</th><th>Hadir</th><th>Terlambat</th><th>Pulang Awal</th><th>Absen</th><th>% Kehadiran</th><th>Aksi</th></tr></thead>
      <tbody id="tbody-unit"><tr><td colspan="7" class="text-center py-4 text-muted">Klik "Tampilkan" untuk memuat data</td></tr></tbody>
    </table>
    </div>
  </div>

  <!-- Per User -->
  <div id="tab-per-user" class="tab-content card-body p-0">
    <div class="table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Nama</th><th>NIP</th><th>Unit</th><th>Hadir</th><th>Terlambat</th><th>Pulang Awal</th><th>Absen</th><th>Lembur</th></tr></thead>
      <tbody id="tbody-user"></tbody>
    </table>
    </div>
  </div>

  <!-- Detail -->
  <div id="tab-detail" class="tab-content card-body p-0">
    <div class="table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Tanggal</th><th>Nama</th><th>Unit</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead>
      <tbody id="tbody-detail"></tbody>
    </table>
    </div>
  </div>
</div>

<script>
let chartUnit = null, chartStatus = null;
let currentMode = 'bulanan';
let lastData = null;

// ── Mode Filter ───────────────────────────────────
function setMode(mode) {
  currentMode = mode;
  ['tahunan','bulanan','custom'].forEach(m => {
    document.getElementById('pill-'+m).classList.toggle('active', m===mode);
    document.querySelectorAll('.fil-'+m).forEach(el => el.style.display = m===mode ? '' : 'none');
  });
}

// ── Load Units ────────────────────────────────────
async function loadUnits() {
  const j = await api('GET','/app/laporan/units');
  const sel = document.getElementById('fil-unit');
  (j.data||[]).forEach(u => {
    const o = document.createElement('option'); o.value=u.id; o.textContent=u.nama; sel.appendChild(o);
  });
}

// ── Load Laporan ──────────────────────────────────
async function loadLaporan() {
  document.getElementById('s-hadir').textContent = '...';
  let url = `/app/laporan/index?mode=${currentMode}`;
  url += `&tahun=${document.getElementById('fil-tahun')?.value||new Date().getFullYear()}`;
  url += `&bulan=${document.getElementById('fil-bulan')?.value||new Date().getMonth()+1}`;
  url += `&unit_id=${document.getElementById('fil-unit').value||''}`;
  if (currentMode==='custom') {
    url += `&dari=${document.getElementById('fil-dari').value}&sampai=${document.getElementById('fil-sampai').value}`;
  }

  const j = await api('GET', url);
  if (j.status !== 'success') { showToast('Gagal memuat laporan','error'); return; }
  lastData = j.data;

  const s = j.data.summary;
  document.getElementById('s-hadir').textContent     = s.hadir.toLocaleString();
  document.getElementById('s-terlambat').textContent = s.terlambat.toLocaleString();
  document.getElementById('s-absen').textContent     = s.absen.toLocaleString();
  document.getElementById('s-total').textContent     = s.total_records.toLocaleString();

  renderPerUnit(j.data.per_unit);
  renderPerUser(j.data.per_user);
  renderDetail(j.data.detail);
  renderCharts(j.data.per_unit);
}

function renderPerUnit(data) {
  const tbody = document.getElementById('tbody-unit');
  if (!data.length) { tbody.innerHTML='<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data</td></tr>'; return; }
  tbody.innerHTML = data.map(u => {
    const total = u.hadir + u.absen;
    const pct   = total ? Math.round(u.hadir/total*100) : 0;
    const bar   = `<div style="height:6px;border-radius:3px;background:var(--border);margin-top:4px"><div style="height:100%;width:${pct}%;border-radius:3px;background:${pct>=80?'#22c55e':pct>=60?'#f59e0b':'#ef4444'}"></div></div>`;
    return `<tr>
      <td><b>${u.nama_unit}</b></td>
      <td><span style="color:#22c55e;font-weight:600">${u.hadir}</span></td>
      <td><span style="color:#f59e0b;font-weight:600">${u.terlambat}</span></td>
      <td><span style="color:#6366f1;font-weight:600">${u.pulang_awal}</span></td>
      <td><span style="color:#ef4444;font-weight:600">${u.absen}</span></td>
      <td>${pct}%${bar}</td>
      <td>
        <button class="btn btn-sm" onclick="downloadPdfUnit(${u.unit_id}, '${u.nama_unit.replace(/'/g,'\\\'')}')"
          style="background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;font-size:12px;padding:5px 12px"
          title="Download PDF semua karyawan unit ini">
          <i class="fas fa-file-pdf" style="color:#ef4444"></i> Download ZIP
        </button>
      </td>
    </tr>`;
  }).join('');
}

function renderPerUser(data) {
  const tbody = document.getElementById('tbody-user');
  if (!data.length) { tbody.innerHTML='<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data</td></tr>'; return; }
  tbody.innerHTML = data.map(u => `<tr>
    <td><b>${u.nama}</b></td>
    <td style="color:var(--text-muted);font-size:12px">${u.nip||'—'}</td>
    <td>${u.nama_unit}</td>
    <td style="color:#22c55e;font-weight:600">${u.hadir}</td>
    <td style="color:#f59e0b;font-weight:600">${u.terlambat}</td>
    <td style="color:#6366f1;font-weight:600">${u.pulang_awal}</td>
    <td style="color:#ef4444;font-weight:600">${u.absen}</td>
    <td style="font-size:12px">${u.lembur_menit?Math.floor(u.lembur_menit/60)+'j '+u.lembur_menit%60+'m':'—'}</td>
  </tr>`).join('');
}

function renderDetail(data) {
  const tbody = document.getElementById('tbody-detail');
  if (!data.length) { tbody.innerHTML='<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data</td></tr>'; return; }
  tbody.innerHTML = data.map(r => {
    const st = r.status_masuk||'hadir';
    const badgeColor = {hadir:'#dcfce7:#166534',terlambat:'#fef3c7:#92400e',absen:'#fee2e2:#991b1b',izin:'#ede9fe:#5b21b6'}[st]||'#f1f5f9:#475569';
    const [bg,fc] = badgeColor.split(':');
    return `<tr>
      <td><b>${r.tanggal}</b></td>
      <td>${r.nama}</td>
      <td style="font-size:12px">${r.nama_unit||'—'}</td>
      <td>${r.jam_masuk||'—'}</td>
      <td>${r.jam_pulang||'—'}</td>
      <td><span style="padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;background:${bg};color:${fc}">${st}</span></td>
    </tr>`;
  }).join('');
}

function _getFilterDates() {
  const mode   = currentMode || 'bulanan';
  const tahun  = document.getElementById('fil-tahun')?.value  || new Date().getFullYear();
  const bulan  = document.getElementById('fil-bulan')?.value  || (new Date().getMonth()+1);

  if (mode === 'tahunan') {
    return { dari: `${tahun}-01-01`, sampai: `${tahun}-12-31`, label: `Tahun ${tahun}` };
  } else if (mode === 'bulanan') {
    const lastDay = new Date(tahun, bulan, 0).getDate();
    const bln = String(bulan).padStart(2,'0');
    const namaBulan = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'][parseInt(bulan)];
    return { dari: `${tahun}-${bln}-01`, sampai: `${tahun}-${bln}-${lastDay}`, label: `${namaBulan} ${tahun}` };
  } else {
    const dari   = document.getElementById('fil-dari')?.value;
    const sampai = document.getElementById('fil-sampai')?.value;
    return { dari, sampai, label: `${dari} sd ${sampai}` };
  }
}

function downloadPdfUnit(unitId, namaUnit) {
  const { dari, sampai, label } = _getFilterDates();
  if (!dari || !sampai) { showToast('Pilih periode terlebih dahulu','error'); return; }

  const mode   = currentMode || 'bulanan';
  const tahun  = document.getElementById('fil-tahun')?.value  || new Date().getFullYear();
  const bulan  = document.getElementById('fil-bulan')?.value  || (new Date().getMonth()+1);

  const btn  = event.target.closest('button');
  const orig = btn.innerHTML;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
  btn.disabled  = true;

  const params = new URLSearchParams({ unit_id: unitId, mode, tahun, bulan, dari, sampai });
  window.location.href = BASE + `/app/laporan/export-unit-pdf?${params}`;

  setTimeout(() => { btn.innerHTML = orig; btn.disabled = false; }, 4000);
}

function renderCharts(perUnit) {
  const labels  = perUnit.map(u => u.nama_unit);
  const hadir   = perUnit.map(u => u.hadir);
  const tlmbat  = perUnit.map(u => u.terlambat);
  const absen   = perUnit.map(u => u.absen);

  // Destroy old
  if (chartUnit)   { chartUnit.destroy();   chartUnit   = null; }
  if (chartStatus) { chartStatus.destroy(); chartStatus = null; }

  const tema = getComputedStyle(document.documentElement).getPropertyValue('--tema').trim() || '#3B82F6';

  // Chart 1: Kehadiran per Unit (bar)
  chartUnit = new Chart(document.getElementById('chart-unit'), {
    type: 'bar',
    data: { labels, datasets: [{label:'Hadir',data:hadir,backgroundColor:'#22c55e'},{label:'Terlambat',data:tlmbat,backgroundColor:'#f59e0b'},{label:'Absen',data:absen,backgroundColor:'#ef4444'}] },
    options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{position:'top'}}, scales:{x:{stacked:false},y:{beginAtZero:true}} }
  });

  // Chart 2: Doughnut status
  const totalH = hadir.reduce((a,b)=>a+b,0);
  const totalT = tlmbat.reduce((a,b)=>a+b,0);
  const totalA = absen.reduce((a,b)=>a+b,0);
  chartStatus = new Chart(document.getElementById('chart-status'), {
    type: 'doughnut',
    data: { labels:['Hadir Tepat Waktu','Terlambat','Absen'], datasets:[{data:[totalH-totalT,totalT,totalA],backgroundColor:['#22c55e','#f59e0b','#ef4444'],borderWidth:0}] },
    options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{position:'bottom'}} }
  });
}

function switchTab(name) {
  document.querySelectorAll('.tab').forEach((t,i) => t.classList.toggle('active', i===['per-unit','per-user','detail'].indexOf(name)));
  document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
  document.getElementById('tab-'+name).classList.add('active');
}

function exportData(fmt) {
  let url = `/absensi/app/laporan/export?mode=${currentMode}&format=${fmt}`;
  url += `&tahun=${document.getElementById('fil-tahun')?.value||''}`;
  url += `&bulan=${document.getElementById('fil-bulan')?.value||''}`;
  url += `&unit_id=${document.getElementById('fil-unit').value||''}`;
  if (currentMode==='custom') {
    url += `&dari=${document.getElementById('fil-dari').value}&sampai=${document.getElementById('fil-sampai').value}`;
  }
  window.open(url,'_blank');
}

loadUnits();
loadLaporan();
</script>
