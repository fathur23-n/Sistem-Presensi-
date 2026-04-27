<?php if (Auth::check()): ?>
</div><!-- /.main-content -->

<!-- MODAL CONTAINER (global) -->
<div id="modal-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center">
  <div id="modal-box" style="background:var(--card-bg);border-radius:12px;max-width:520px;width:94%;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.3)">
    <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid var(--border)">
      <h4 id="modal-title" style="margin:0;font-size:15px"></h4>
      <button onclick="closeModal()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--text-muted)">×</button>
    </div>
    <div id="modal-body" style="padding:20px"></div>
  </div>
</div>

<?php endif; ?>

<script>
// ═══════════════════════════════════════════════════
//  GLOBAL JS
// ═══════════════════════════════════════════════════

// ── Notifikasi count ─────────────────────────────
async function cekNotif() {
  try {
    const r = await fetch('/absensi/app/auth/me');
    const j = await r.json();
    if (j.status === 'success') {
      const n = j.data.notif_unread || 0;
      ['notif-count','notif-nav-count'].forEach(id => {
        const el = document.getElementById(id);
        if (el) { el.textContent = n; el.style.display = n > 0 ? 'inline-flex' : 'none'; }
      });
    }
  } catch(e) {}
}
cekNotif(); setInterval(cekNotif, 60000);

// ── Logout ───────────────────────────────────────
async function logout() {
  if (!confirm('Yakin ingin keluar?')) return;
  try { await fetch('/absensi/app/auth/logout', {method:'POST'}); } catch(e) {}
  location.href = '/absensi/?page=login';
}

// ── Sidebar ──────────────────────────────────────
function toggleSidebar() {
  const sidebar = document.getElementById('sidebar');
  const isMobile = window.innerWidth <= 768;
  if (isMobile) {
    // Mobile: toggle class 'open' + tampilkan/sembunyikan overlay
    sidebar.classList.toggle('open');
    const ov = document.getElementById('sidebar-overlay');
    if (ov) ov.style.display = sidebar.classList.contains('open') ? 'block' : 'none';
  } else {
    // Desktop: toggle class 'collapsed' (sidebar slide kiri)
    sidebar.classList.toggle('collapsed');
    document.getElementById('main-content').classList.toggle('expanded');
  }
}

function closeSidebar() {
  const sidebar = document.getElementById('sidebar');
  sidebar.classList.remove('open');
  const ov = document.getElementById('sidebar-overlay');
  if (ov) ov.style.display = 'none';
}

// Tutup sidebar kalau resize ke desktop
window.addEventListener('resize', function() {
  if (window.innerWidth > 768) {
    document.getElementById('sidebar').classList.remove('open');
    const ov = document.getElementById('sidebar-overlay');
    if (ov) ov.style.display = 'none';
  }
});

// ── Modal ─────────────────────────────────────────
function openModal(title, bodyHtml) {
  document.getElementById('modal-title').textContent = title;
  document.getElementById('modal-body').innerHTML = bodyHtml;
  const ov = document.getElementById('modal-overlay');
  ov.style.display = 'flex';
}
function closeModal() {
  document.getElementById('modal-overlay').style.display = 'none';
}
document.getElementById('modal-overlay').addEventListener('click', function(e){
  if(e.target === this) closeModal();
});

// ── Toast / Alert ─────────────────────────────────
function showToast(msg, type='success') {
  const colors = {success:'#22c55e',error:'#ef4444',warning:'#f59e0b',info:'#3b82f6'};
  const t = document.createElement('div');
  const isMob = window.innerWidth <= 600;
  t.style.cssText = isMob
    ? `position:fixed;top:70px;left:50%;transform:translateX(-50%);background:#1e293b;color:#fff;padding:12px 18px;border-radius:10px;z-index:9999;font-size:13px;width:calc(100vw - 32px);max-width:360px;text-align:center;box-shadow:0 8px 24px rgba(0,0,0,.35);border-left:4px solid ${colors[type]||colors.info};animation:slideInDown .3s ease`
    : `position:fixed;top:70px;right:20px;background:#1e293b;color:#fff;padding:12px 20px;border-radius:10px;z-index:9999;font-size:13px;max-width:320px;box-shadow:0 8px 24px rgba(0,0,0,.2);border-left:4px solid ${colors[type]||colors.info};animation:slideIn .3s ease`;
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.style.opacity='0', 3000);
  setTimeout(() => t.remove(), 3300);
}

// ── TEMA PICKER ───────────────────────────────────
const TEMAS = [
  {kode:'biru',   warna:'#3B82F6', label:'Biru'},
  {kode:'hijau',  warna:'#10B981', label:'Hijau Medis'},
  {kode:'ungu',   warna:'#8B5CF6', label:'Ungu'},
  {kode:'merah',  warna:'#EF4444', label:'Merah'},
  {kode:'oranye', warna:'#F97316', label:'Oranye'},
  {kode:'teal',   warna:'#14B8A6', label:'Teal'},
  {kode:'dark',   warna:'#6366F1', label:'Dark'},
  {kode:'pink',   warna:'#EC4899', label:'Pink'},
  {kode:'coklat', warna:'#92400E', label:'Coklat'},
  {kode:'cyan',   warna:'#0EA5E9', label:'Cyan'},
];

function renderTemaPicker() {
  const container = document.getElementById('tema-picker');
  if (!container) return;
  const current = localStorage.getItem('tema') || 'biru';
  container.innerHTML = TEMAS.map(t =>
    `<div class="tema-swatch ${t.kode===current?'active':''}" title="${t.label}"
      style="background:${t.warna}" onclick="setTema('${t.kode}')"></div>`
  ).join('');
}

function setTema(kode) {
  localStorage.setItem('tema', kode);
  document.documentElement.setAttribute('data-theme', kode);
  // Tutup menu setelah pilih
  const m = document.getElementById('tema-menu');
  if (m) m.style.display = 'none';
}

function toggleTemaMenu() {
  const m = document.getElementById('tema-menu');
  if (!m) return;
  const isOpen = m.style.display === 'block';
  if (isOpen) {
    m.style.display = 'none';
    return;
  }
  // Hitung posisi berdasarkan layar
  const isMob = window.innerWidth <= 600;
  if (isMob) {
    // Mobile: full-width di bawah topbar
    m.style.cssText = `display:block;position:fixed;top:56px;left:0;right:0;width:100%;border-radius:0 0 14px 14px;padding:16px;background:var(--card-bg);border:1px solid var(--border);border-top:none;box-shadow:0 8px 24px rgba(0,0,0,.16);z-index:1200`;
  } else {
    // Desktop: dropdown pojok kanan
    const btn = document.getElementById('tema-toggle-btn');
    const rect = btn ? btn.getBoundingClientRect() : {right: window.innerWidth - 12, bottom: 60};
    m.style.cssText = `display:block;position:fixed;top:${Math.round(rect.bottom + 6)}px;right:${Math.round(window.innerWidth - rect.right)}px;width:216px;border-radius:12px;padding:14px;background:var(--card-bg);border:1px solid var(--border);box-shadow:0 8px 32px rgba(0,0,0,.16);z-index:1200`;
  }
  renderTemaPicker();
}

document.addEventListener('click', function(e){
  if (!e.target.closest('[onclick="toggleTemaMenu()"]') && !e.target.closest('#tema-menu')) {
    const m = document.getElementById('tema-menu');
    if (m) m.style.display = 'none';
  }
});

// Apply tema from localStorage
(function(){
  const t = localStorage.getItem('tema') || 'biru';
  document.documentElement.setAttribute('data-theme', t);
})();

// ── Topbar scroll ─────────────────────────────────

// ══ Custom Datepicker ══════════════════════════════
const _DP = (() => {
  const HARI  = ['Mg','Sn','Sl','Rb','Km','Jm','Sb'];
  const BULAN = ['Januari','Februari','Maret','April','Mei','Juni',
                 'Juli','Agustus','September','Oktober','November','Desember'];
  const inst  = {}; // id → { hidden, btn, popup, year, month, selected, minStr, maxStr, opts }

  function fmt(ymd) {
    if (!ymd) return 'Pilih tanggal';
    const [y,m,d] = ymd.split('-');
    return `${parseInt(d)} ${BULAN[parseInt(m)-1]} ${y}`;
  }

  function render(id) {
    const s = inst[id];
    if (!s || !s.popup.classList.contains('open')) return;
    const today = new Date();
    const todayStr = `${today.getFullYear()}-${String(today.getMonth()+1).padStart(2,'0')}-${String(today.getDate()).padStart(2,'0')}`;
    const firstDay = new Date(s.year, s.month, 1).getDay();
    const lastDate = new Date(s.year, s.month + 1, 0).getDate();

    // Range partner
    const rsId = s.opts.rangeStart, reId = s.opts.rangeEnd;
    const rsVal = rsId ? (document.getElementById(rsId)?.value || '') : '';
    const reVal = reId ? (document.getElementById(reId)?.value || '') : '';

    let html = `<div class="dp-nav">
      <button type="button" class="dp-nav-btn" onclick="_DP.nav('${id}',-1)">&#8249;</button>
      <span class="dp-month-label">${BULAN[s.month]} ${s.year}</span>
      <button type="button" class="dp-nav-btn" onclick="_DP.nav('${id}',1)">&#8250;</button>
    </div>
    <div class="dp-days-header">
      ${HARI.map((h,i)=>`<div class="dp-day-name${i===0||i===6?' weekend':''}">${h}</div>`).join('')}
    </div>
    <div class="dp-days-grid">`;

    for (let i = 0; i < firstDay; i++) html += `<div class="dp-day dp-empty"></div>`;

    for (let d = 1; d <= lastDate; d++) {
      const dStr = `${s.year}-${String(s.month+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
      const dow  = new Date(s.year, s.month, d).getDay();
      const isWeekend  = dow === 0 || dow === 6;
      const isToday    = dStr === todayStr;
      const isSelected = dStr === s.selected;
      const isDisabled = (s.minStr && dStr < s.minStr) || (s.maxStr && dStr > s.maxStr);
      const inRange    = rsVal && reVal && dStr > rsVal && dStr < reVal;
      const isRangeS   = rsVal && dStr === rsVal;
      const isRangeE   = reVal && dStr === reVal;

      let cls = 'dp-day';
      if (isDisabled) cls += ' dp-disabled';
      else {
        if (isSelected || isRangeS || isRangeE) cls += ' selected';
        else if (inRange) cls += ' in-range';
        if (isRangeS && reVal && rsVal !== reVal) cls += ' range-start';
        if (isRangeE && rsVal && rsVal !== reVal) cls += ' range-end';
      }
      if (isToday)    cls += ' today';
      if (isWeekend && !isSelected && !inRange) cls += ' weekend';

      html += `<div class="${cls}"${isDisabled ? '' : ` onclick="_DP.pick('${id}','${dStr}')"`}>${d}</div>`;
    }
    html += `</div>`;
    s.popup.innerHTML = html;
  }

  function open(id) {
    const s = inst[id];
    // Sync month/year ke selected jika ada
    if (s.selected) { s.year = parseInt(s.selected.slice(0,4)); s.month = parseInt(s.selected.slice(5,7)) - 1; }
    s.popup.classList.add('open');
    s.btn.classList.add('open');
    render(id);
  }

  function close(id) {
    const s = inst[id];
    if (!s) return;
    s.popup.classList.remove('open');
    s.btn.classList.remove('open');
  }

  return {
    nav(id, dir) {
      const s = inst[id];
      if (!s) return;
      s.month += dir;
      if (s.month > 11) { s.month = 0;  s.year++; }
      if (s.month <  0) { s.month = 11; s.year--; }
      render(id);
    },

    pick(id, val) {
      const s = inst[id];
      if (!s) return;
      s.selected = val;
      s.hidden.value = val;
      s.btn.querySelector('.dp-val').textContent = fmt(val);
      close(id);
      // Update range partner min
      if (s.opts.rangeEnd) {
        const pe = inst[s.opts.rangeEnd];
        if (pe) {
          pe.minStr = val;
          if (pe.selected && pe.selected < val) {
            pe.selected = val;
            pe.hidden.value = val;
            pe.btn.querySelector('.dp-val').textContent = fmt(val);
          }
        }
      }
      // Re-render partner untuk update range highlight
      if (s.opts.rangeStart && inst[s.opts.rangeStart]) render(s.opts.rangeStart);
      if (s.opts.rangeEnd   && inst[s.opts.rangeEnd])   render(s.opts.rangeEnd);
      // Trigger events
      s.hidden.dispatchEvent(new Event('change', {bubbles:true}));
      s.hidden.dispatchEvent(new Event('input',  {bubbles:true}));
      if (s.opts.onChange) s.opts.onChange(val);
    },

    init(id, opts = {}) {
      const hidden = document.getElementById(id);
      if (!hidden || hidden.dataset.dpInit) return;
      hidden.dataset.dpInit = '1';
      hidden.type = 'hidden'; // pastikan hidden

      const today = new Date();
      const initVal = hidden.value || '';
      const s = {
        hidden, opts,
        year    : initVal ? parseInt(initVal.slice(0,4)) : today.getFullYear(),
        month   : initVal ? parseInt(initVal.slice(5,7)) - 1 : today.getMonth(),
        selected: initVal,
        minStr  : opts.min || '',
        maxStr  : opts.max || '',
      };

      // Buat wrapper
      const wrap = document.createElement('div');
      wrap.className = 'dp-wrap';
      hidden.parentNode.insertBefore(wrap, hidden);
      wrap.appendChild(hidden);

      // Tombol display
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'dp-input form-control';
      btn.innerHTML = `<span class="dp-val">${fmt(initVal)}</span><i class="fas fa-calendar-alt dp-icon"></i>`;
      wrap.insertBefore(btn, hidden);

      // Popup
      const popup = document.createElement('div');
      popup.className = 'dp-popup';
      wrap.appendChild(popup);

      s.btn = btn; s.popup = popup;
      inst[id] = s;

      btn.addEventListener('click', e => {
        e.stopPropagation();
        // Tutup yang lain
        Object.keys(inst).forEach(k => { if (k !== id) close(k); });
        if (popup.classList.contains('open')) close(id);
        else open(id);
      });
    },

    setValue(id, val) {
      const s = inst[id]; if (!s) return;
      s.selected = val; s.hidden.value = val;
      s.btn.querySelector('.dp-val').textContent = fmt(val);
    },
    setMin(id, val) {
      const s = inst[id]; if (s) s.minStr = val;
    },
  };
})();

// Tutup datepicker klik di luar
document.addEventListener('click', e => {
  if (!e.target.closest('.dp-wrap')) {
    document.querySelectorAll('.dp-popup.open').forEach(p => {
      const w = p.closest('.dp-wrap');
      p.classList.remove('open');
      w?.querySelector('.dp-input')?.classList.remove('open');
    });
  }
});


</script>
</body>
</html>
