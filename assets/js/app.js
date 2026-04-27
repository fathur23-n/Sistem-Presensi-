/* ============================================================
   Sistem Absensi — app.js
   api() helper + utilities
   ============================================================ */

const BASE = '/absensi';

async function api(method, path, data) {
  const url  = BASE + path;
  const opts = { method: method.toUpperCase(), headers: {'Content-Type':'application/json'} };
  if (data !== undefined) opts.body = JSON.stringify(data);
  try {
    const res  = await fetch(url, opts);
    const text = await res.text();
    try {
      return JSON.parse(text);
    } catch(e) {
      console.error('API non-JSON response [' + res.status + ']:', text.substring(0, 200));
      return { status: 'error', message: 'Server error (' + res.status + '): ' + text.substring(0, 100), data: null };
    }
  } catch (e) {
    console.error('API fetch error:', e);
    return { status: 'error', message: 'Koneksi gagal: ' + e.message, data: null };
  }
}


// ── Button loading state ──────────────────────────────────────
// Pakai: const restore = btnLoading(btn); ... await api(...); restore();
// Atau:  const restore = btnLoading(document.getElementById('submit-btn'));
function btnLoading(btn, loadingText = null) {
  if (!btn) return () => {};
  const origHTML    = btn.innerHTML;
  const origDisabled = btn.disabled;
  const origOpacity  = btn.style.opacity;
  const text = loadingText || (btn.innerText?.trim() || 'Memproses');
  btn.disabled     = true;
  btn.style.opacity = '0.7';
  btn.style.cursor  = 'not-allowed';
  btn.innerHTML = '<span style="display:inline-flex;align-items:center;gap:6px">'
    + '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"'
    + ' style="animation:spin .7s linear infinite"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83'
    + 'M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>'
    + text + '...</span>';
  // Tambah keyframe spin kalau belum ada
  if (!document.getElementById('_spin_style')) {
    const st = document.createElement('style');
    st.id = '_spin_style';
    st.textContent = '@keyframes spin{to{transform:rotate(360deg)}}';
    document.head.appendChild(st);
  }
  return function restore() {
    btn.innerHTML  = origHTML;
    btn.disabled   = origDisabled;
    btn.style.opacity = origOpacity;
    btn.style.cursor  = '';
  };
}

// ── Shorthand: disable semua btn di dalam el saat loading ────
function setFormLoading(formEl, isLoading) {
  if (!formEl) return;
  formEl.querySelectorAll('button,input[type=submit]').forEach(b => {
    b.disabled     = isLoading;
    b.style.opacity = isLoading ? '0.6' : '';
  });
}

// ── Formatting utils ─────────────────────────────────────────
function fmtTime(t) {
  if (!t) return '—';
  return t.substring(0, 5);
}

function fmtDate(d) {
  if (!d) return '—';
  const bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  const parts = d.split('-');
  return `${parts[2]} ${bln[+parts[1]]} ${parts[0]}`;
}

function fmtDateTime(dt) {
  if (!dt) return '—';
  const [d, t] = dt.split(' ');
  return `${fmtDate(d)} ${t?.substring(0,5)||''}`;
}

// ── Status badge ─────────────────────────────────────────────
function statusBadge(status) {
  const map = {
    hadir:      ['#DCFCE7','#166534'],
    terlambat:  ['#FEF3C7','#92400E'],
    absen:      ['#FEE2E2','#991B1B'],
    izin:       ['#EDE9FE','#5B21B6'],
    cuti:       ['#E0F2FE','#0C4A6E'],
    lembur:     ['#FFF7ED','#9A3412'],
    pending:    ['#F1F5F9','#475569'],
    approved:   ['#DCFCE7','#166534'],
    rejected:   ['#FEE2E2','#991B1B'],
    resolved:   ['#DCFCE7','#166534'],
    pulang_awal:['#FEF3C7','#92400E'],
  };
  const [bg, fc] = map[status] || ['#F1F5F9','#475569'];
  return `<span style="padding:2px 10px;border-radius:20px;font-size:11px;font-weight:600;background:${bg};color:${fc}">${status}</span>`;
}
