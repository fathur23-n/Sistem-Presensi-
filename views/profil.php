<?php
Auth::guard();
$u = Auth::user();
$hasFace = !empty($u['has_face']);
?>

<div class="page-header">
  <h2><i class="fas fa-user"></i> Profil Saya</h2>
</div>

<div class="row-2">
  <!-- Data Diri -->
  <div class="card">
    <div class="card-header"><h3>Data Diri</h3></div>
    <div class="card-body">
      <div style="text-align:center;margin-bottom:20px">
        <div style="width:72px;height:72px;border-radius:50%;background:var(--tema);color:#fff;font-size:28px;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 10px">
          <?= mb_strtoupper(mb_substr($u['nama'],0,1)) ?>
        </div>
        <div style="font-weight:700;font-size:16px"><?= htmlspecialchars($u['nama']) ?></div>
        <div style="font-size:12px;color:var(--text-muted)"><?= ucfirst($u['role']) ?> — <?= htmlspecialchars($u['nama_unit']??'—') ?></div>
      </div>
      <div class="form-group"><label>Nama Lengkap</label>
        <input id="p-nama" class="form-control" value="<?= htmlspecialchars($u['nama']) ?>"></div>
      <div class="form-group"><label>Email</label>
        <input class="form-control" value="<?= htmlspecialchars($u['email']) ?>" disabled style="opacity:.6"></div>
      <div class="form-group"><label>NIP</label>
        <input class="form-control" value="<?= htmlspecialchars($u['nip']??'') ?>" disabled style="opacity:.6"></div>
      <div class="form-group"><label>No. HP (WhatsApp)</label>
        <input id="p-hp" class="form-control" value="<?= htmlspecialchars($u['no_hp']??'') ?>" placeholder="08xxxxxxxxxx"></div>
      <div class="form-group"><label>Alamat</label>
        <textarea id="p-alamat" class="form-control" rows="2"><?= htmlspecialchars($u['alamat']??'') ?></textarea></div>
      <button class="btn btn-primary" onclick="simpanProfil()"><i class="fas fa-save"></i> Simpan Profil</button>
    </div>
  </div>

  <!-- Ganti Password -->
  <div class="card">
    <div class="card-header"><h3>Ganti Password</h3></div>
    <div class="card-body">
      <div class="form-group"><label>Password Lama</label>
        <input id="p-old" type="password" class="form-control" placeholder="Password saat ini"></div>
      <div class="form-group"><label>Password Baru</label>
        <input id="p-new" type="password" class="form-control" placeholder="Min. 8 karakter"></div>
      <div class="form-group"><label>Konfirmasi Password Baru</label>
        <input id="p-new2" type="password" class="form-control" placeholder="Ulangi password baru"></div>
      <button class="btn btn-danger" onclick="gantiPassword()"><i class="fas fa-key"></i> Ganti Password</button>
    </div>
  </div>
</div>

<!-- Daftar Wajah (full width) -->
<div class="card mt-3">
  <div class="card-header">
    <h3><i class="fas fa-user-check"></i> Verifikasi Wajah (Face Recognition)</h3>
    <div id="face-status-badge" style="padding:4px 14px;border-radius:20px;font-size:12px;font-weight:600;
      background:<?= $hasFace ? '#DCFCE7' : '#FEF3C7' ?>;
      color:<?= $hasFace ? '#166534' : '#92400E' ?>">
      <?= $hasFace ? '✅ Wajah Terdaftar' : '⚠️ Belum Terdaftar' ?>
    </div>
  </div>
  <div class="card-body">

    <?php if ($hasFace): ?>
    <!-- ── STATUS TERDAFTAR ─────────────────────── -->
    <div style="display:flex;gap:16px;align-items:stretch;margin-bottom:20px;flex-wrap:wrap">
      <!-- Info terdaftar -->
      <div style="flex:1;min-width:220px;background:#DCFCE7;border:1.5px solid #BBF7D0;border-radius:12px;padding:16px">
        <div style="font-weight:700;color:#166534;font-size:14px;margin-bottom:8px">✅ Wajah Terdaftar</div>
        <div style="font-size:12px;color:#166534;line-height:1.7">
          📅 Terdaftar sejak: <b id="face-reg-date">—</b><br>
          🔢 Dimensi descriptor: <b>128 float</b><br>
          🤖 Model: <b>face-api.js / FaceNet</b>
        </div>
        <button onclick="hapusFace()" style="margin-top:10px;background:#FEE2E2;color:#991B1B;border:none;border-radius:8px;padding:5px 12px;font-size:12px;cursor:pointer;font-weight:600">
          <i class="fas fa-trash"></i> Hapus & Daftar Ulang
        </button>
      </div>
      <!-- Test kemiripan live -->
      <div style="flex:2;min-width:280px;background:var(--bg);border:1.5px solid var(--border);border-radius:12px;padding:16px">
        <div style="font-weight:700;font-size:14px;margin-bottom:6px">🔍 Test Kemiripan Live</div>
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:10px">Hadapkan wajah ke kamera — sistem akan menghitung persentase kemiripan dengan wajah yang tersimpan secara real-time.</div>
        <div id="test-match-bar-wrap" style="background:#E2E8F0;border-radius:8px;height:14px;overflow:hidden;margin-bottom:4px">
          <div id="test-match-fill" style="height:100%;width:0%;background:#94a3b8;transition:width .4s,background .4s;border-radius:8px"></div>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:12px">
          <span id="test-match-label" style="font-weight:700;color:var(--text-muted)">Menunggu wajah...</span>
          <span id="test-match-pct" style="font-weight:700;font-size:14px;color:var(--tema)">—</span>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <div class="row-2" style="align-items:flex-start">
      <!-- Kamera -->
      <div>
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:10px">
          <?php if ($hasFace): ?>Kamera aktif untuk test kemiripan. Untuk daftar ulang, hapus data wajah dulu.
          <?php else: ?>Posisikan wajah di tengah kotak, pastikan pencahayaan cukup, lalu klik <b>Ambil & Daftar</b>.<?php endif; ?>
        </p>
        <div class="face-wrap" id="face-enroll-wrap">
          <video id="enroll-video" autoplay playsinline muted class="face-video"></video>
          <canvas id="enroll-canvas" class="face-canvas"></canvas>
          <div class="face-overlay">
            <div class="face-guide-box"></div>
            <div id="enroll-status" class="face-status">Memulai kamera...</div>
          </div>
        </div>
        <!-- Score bar (saat enroll) -->
        <div id="enroll-score-bar" style="display:none;margin-top:8px;background:#E2E8F0;border-radius:8px;height:10px;overflow:hidden">
          <div id="enroll-score-fill" style="height:100%;width:0%;background:#22c55e;transition:width .3s"></div>
        </div>
        <div id="enroll-score-text" style="font-size:12px;color:var(--text-muted);margin-top:4px;text-align:center"></div>
      </div>

      <!-- Kontrol -->
      <div style="display:flex;flex-direction:column;gap:12px;padding-top:4px">
        <div id="enroll-info" style="background:var(--bg);border-radius:10px;padding:14px;font-size:13px">
          <?php if ($hasFace): ?>
          <div style="font-weight:700;margin-bottom:6px">💡 Cara baca kemiripan:</div>
          <div style="color:var(--text-muted);line-height:1.8;font-size:12px">
            <span style="color:#22c55e;font-weight:700">≥ 70%</span> — Cocok, absensi diizinkan<br>
            <span style="color:#f59e0b;font-weight:700">50–69%</span> — Kurang jelas, ubah posisi<br>
            <span style="color:#ef4444;font-weight:700">&lt; 50%</span> — Tidak cocok / bukan kamu
          </div>
          <?php else: ?>
          <div style="font-weight:700;margin-bottom:6px">📋 Petunjuk Daftar:</div>
          <ol style="margin:0;padding-left:18px;line-height:1.8;color:var(--text-muted)">
            <li>Wajah jelas di kamera</li>
            <li>Tanpa topi/masker/kacamatan hitam</li>
            <li>Cahaya dari depan</li>
            <li>Tunggu confidence ≥ 70%</li>
            <li>Klik <b>Ambil & Daftar</b></li>
          </ol>
          <?php endif; ?>
        </div>
        <?php if (!$hasFace): ?>
        <button class="btn btn-primary" id="btn-enroll" onclick="ambilDaftarWajah()" disabled>
          <i class="fas fa-camera"></i> Ambil & Daftar Wajah
        </button>
        <?php endif; ?>
        <button class="btn btn-outline" onclick="restartCamera()">
          <i class="fas fa-redo"></i> Restart Kamera
        </button>
        <div id="enroll-result" style="display:none"></div>
      </div>
    </div>
  </div>
</div>

<!-- Load face-api.js dari CDN -->
<script src="/absensi/assets/js/face-api.min.js"></script>

<script>
const MODELS_PATH  = '/absensi/assets/models';
let enrollStream   = null;
let enrollInterval = null;
let detectedDesc   = null;
let modelsReady    = false;

// ── Start kamera & load model ─────────────────────
async function initEnroll() {
  const st = document.getElementById('enroll-status');

  // Cek face-api tersedia
  if (typeof faceapi === 'undefined') {
    st.textContent = '❌ face-api.js tidak ditemukan. Download & taruh di /assets/js/face-api.min.js';
    st.style.color = '#ef4444';
    document.getElementById('enroll-info').innerHTML += `
      <div style="margin-top:10px;padding:10px;background:#FEE2E2;border-radius:8px;font-size:12px;color:#991B1B">
        <b>Cara fix:</b><br>
        1. Download dari: <a href="https://github.com/justadudewhohacks/face-api.js/releases/download/v0.22.2/face-api.min.js" target="_blank" style="color:#1D4ED8">face-api.min.js</a><br>
        2. Upload ke: <code>/absensi/assets/js/face-api.min.js</code><br>
        3. Refresh halaman ini
      </div>`;
    return;
  }

  // Kamera dulu — biar tidak terasa lambat
  st.textContent = 'Memulai kamera...';
  await startEnrollCamera();

  // Baru load model di background
  st.textContent = '⏳ Memuat model AI (harap tunggu)...';
  try {
    await Promise.all([
      faceapi.nets.tinyFaceDetector.loadFromUri(MODELS_PATH),
      faceapi.nets.faceLandmark68Net.loadFromUri(MODELS_PATH),
      faceapi.nets.faceRecognitionNet.loadFromUri(MODELS_PATH),
    ]);
    modelsReady = true;
    st.textContent = 'Posisikan wajah di dalam kotak...';
    st.style.color = '';
  } catch(e) {
    st.textContent = '❌ Gagal muat model AI. Cek folder /assets/models/';
    st.style.color = '#ef4444';
    console.error('Model load error:', e);
  }
}

async function startEnrollCamera() {
  const video = document.getElementById('enroll-video');
  const st    = document.getElementById('enroll-status');
  try {
    enrollStream = await navigator.mediaDevices.getUserMedia({
      video: { width: { ideal: 480 }, height: { ideal: 360 }, facingMode: 'user' }
    });
    video.srcObject = enrollStream;
    await video.play();
    st.textContent = 'Posisikan wajah di dalam kotak...';
    runDetection();
  } catch(e) {
    st.textContent = '❌ Kamera tidak bisa diakses: ' + e.message;
  }
}

function restartCamera() {
  if (enrollStream) enrollStream.getTracks().forEach(t => t.stop());
  if (enrollInterval) clearInterval(enrollInterval);
  detectedDesc = null;
  document.getElementById('btn-enroll').disabled = true;
  document.getElementById('enroll-score-bar').style.display = 'none';
  document.getElementById('enroll-score-text').textContent = '';
  startEnrollCamera();
}

function runDetection() {
  if (enrollInterval) clearInterval(enrollInterval);
  const video  = document.getElementById('enroll-video');
  const canvas = document.getElementById('enroll-canvas');
  const st     = document.getElementById('enroll-status');
  const bar    = document.getElementById('enroll-score-bar');
  const fill   = document.getElementById('enroll-score-fill');
  const txt    = document.getElementById('enroll-score-text');
  const btn    = document.getElementById('btn-enroll');

  // Ambil descriptor tersimpan dari PHP (untuk mode test kemiripan)
<?php
$_profFaceDesc = null;
if ($hasFace) {
    $_profFaceRow = DB::table('users')->where('id', Auth::id())->first();
    $_profFaceDesc = $_profFaceRow['face_descriptor'] ?? null;
}
?>
  const SAVED_DESCRIPTOR = <?= $_profFaceDesc ?: 'null' ?>;

  enrollInterval = setInterval(async () => {
    if (!modelsReady || video.readyState < 2) return;

    canvas.width  = video.videoWidth;
    canvas.height = video.videoHeight;

    try {
      const det = await faceapi
        .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320 }))
        .withFaceLandmarks()
        .withFaceDescriptor();

      if (!det) {
        st.textContent = '❓ Wajah tidak terdeteksi — dekatkan ke kamera';
        st.style.color = '#f59e0b';
        bar.style.display = 'none';
        // Reset test match
        const mFill = document.getElementById('test-match-fill');
        const mLabel = document.getElementById('test-match-label');
        const mPct = document.getElementById('test-match-pct');
        if (mFill) { mFill.style.width='0%'; mFill.style.background='#94a3b8'; }
        if (mLabel) { mLabel.textContent='Wajah tidak terdeteksi'; mLabel.style.color='var(--text-muted)'; }
        if (mPct) mPct.textContent = '—';
        detectedDesc = null;
        if (btn) btn.disabled = true;
        return;
      }

      // Gambar landmark
      const displaySize = { width: video.videoWidth, height: video.videoHeight };
      faceapi.matchDimensions(canvas, displaySize);
      const resized = faceapi.resizeResults(det, displaySize);
      const ctx = canvas.getContext('2d');
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      faceapi.draw.drawFaceLandmarks(canvas, resized);

      const score = Math.round(det.detection.score * 100);

      // ── Mode TEST KEMIRIPAN (sudah terdaftar) ──
      if (SAVED_DESCRIPTOR) {
        const savedArr = new Float32Array(SAVED_DESCRIPTOR);
        const dist     = faceapi.euclideanDistance(savedArr, det.descriptor);
        // distance 0 = identik, ~0.6 = beda orang. Convert ke persen kemiripan
        const similarity = Math.max(0, Math.round((1 - dist / 0.8) * 100));
        const clampedSim = Math.min(100, similarity);

        const mFill  = document.getElementById('test-match-fill');
        const mLabel = document.getElementById('test-match-label');
        const mPct   = document.getElementById('test-match-pct');

        if (mFill && mLabel && mPct) {
          mFill.style.width = clampedSim + '%';
          if (clampedSim >= 70) {
            mFill.style.background = '#22c55e';
            mLabel.textContent = '✅ Cocok — ini kamu';
            mLabel.style.color = '#166534';
          } else if (clampedSim >= 50) {
            mFill.style.background = '#f59e0b';
            mLabel.textContent = '⚠️ Kurang jelas — ubah posisi/cahaya';
            mLabel.style.color = '#92400E';
          } else {
            mFill.style.background = '#ef4444';
            mLabel.textContent = '❌ Tidak cocok';
            mLabel.style.color = '#991B1B';
          }
          mPct.textContent = clampedSim + '%';
        }
        st.textContent = `Kemiripan: ${clampedSim}% (distance: ${dist.toFixed(3)})`;
        st.style.color = clampedSim >= 70 ? '#22c55e' : clampedSim >= 50 ? '#f59e0b' : '#ef4444';
        return; // mode test, tidak perlu enroll
      }

      // ── Mode ENROLL (belum terdaftar) ──
      bar.style.display = 'block';
      fill.style.width  = score + '%';
      fill.style.background = score >= 70 ? '#22c55e' : '#f59e0b';
      txt.textContent = `Confidence: ${score}%`;

      if (score >= 70) {
        st.textContent = '✅ Wajah terdeteksi dengan baik — siap didaftarkan!';
        st.style.color = '#22c55e';
        detectedDesc   = Array.from(det.descriptor);
        if (btn) btn.disabled = false;
      } else {
        st.textContent = `⚠️ Deteksi kurang jelas (${score}%) — perbaiki posisi/cahaya`;
        st.style.color = '#f59e0b';
        detectedDesc   = null;
        if (btn) btn.disabled = true;
      }
    } catch(e) { /* ignore frame errors */ }
  }, 800);
}

// ── Ambil & Daftar ─────────────────────────────────
async function ambilDaftarWajah() {
  if (!detectedDesc || detectedDesc.length !== 128) {
    showToast('Pastikan wajah terdeteksi dengan baik dulu', 'warning');
    return;
  }

  const btn = document.getElementById('btn-enroll');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Mendaftarkan...';

  const j = await api('POST', '/sys/users/save-face', { face_descriptor: detectedDesc });

  const res = document.getElementById('enroll-result');
  res.style.display = 'block';

  if (j.status === 'success') {
    if (enrollInterval) clearInterval(enrollInterval);
    if (enrollStream)   enrollStream.getTracks().forEach(t => t.stop());

    res.innerHTML = `<div style="background:#DCFCE7;border:1px solid #BBF7D0;color:#166534;border-radius:8px;padding:12px;font-size:13px">
      ✅ <b>Wajah berhasil didaftarkan!</b><br>Kamu sudah bisa absensi menggunakan verifikasi wajah.
    </div>`;
    document.getElementById('face-status-badge').textContent = '✅ Wajah Terdaftar';
    document.getElementById('face-status-badge').style.background = '#DCFCE7';
    document.getElementById('face-status-badge').style.color = '#166534';
    showToast('Wajah berhasil didaftarkan!');
    btn.innerHTML = '<i class="fas fa-check"></i> Terdaftar';
  } else {
    res.innerHTML = `<div style="background:#FEE2E2;border:1px solid #FECACA;color:#991B1B;border-radius:8px;padding:12px;font-size:13px">
      ❌ ${j.message}
    </div>`;
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-camera"></i> Ambil & Daftar Wajah';
  }
}

async function hapusFace() {
  if (!confirm('Hapus data wajah? Kamu harus daftar ulang untuk bisa verifikasi wajah.')) return;
  const j = await api('POST', '/sys/users/hapus-face', {});
  if (j.status === 'success') {
    showToast('Data wajah dihapus');
    location.reload();
  } else {
    showToast(j.message, 'error');
  }
}

// ── Profil & Password ─────────────────────────────
async function simpanProfil() {
  const j = await api('POST', '/sys/users/update-profil', {
    nama:   document.getElementById('p-nama').value.trim(),
    no_hp:  document.getElementById('p-hp').value.trim(),
    alamat: document.getElementById('p-alamat').value.trim(),
  });
  if (j.status === 'success') showToast(j.message);
  else showToast(j.message, 'error');
}

async function gantiPassword() {
  const old  = document.getElementById('p-old').value;
  const nw   = document.getElementById('p-new').value;
  const nw2  = document.getElementById('p-new2').value;
  if (!old || !nw)  { showToast('Semua field wajib diisi', 'error'); return; }
  if (nw.length < 8){ showToast('Password minimal 8 karakter', 'error'); return; }
  if (nw !== nw2)   { showToast('Konfirmasi password tidak cocok', 'error'); return; }
  const j = await api('POST', '/sys/users/ganti-password', { password_lama: old, password: nw });
  if (j.status === 'success') {
    showToast(j.message);
    ['p-old','p-new','p-new2'].forEach(id => document.getElementById(id).value = '');
  } else showToast(j.message, 'error');
}

// Mulai saat halaman siap
initEnroll();
</script>
