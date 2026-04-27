/* ============================================================
   assets/js/face.js — Face Recognition Module
   Menggunakan face-api.js (harus di-load sebelum file ini)
   v2: + EAR Blink Detection + Passive Liveness
   ============================================================ */

const FaceRecog = (() => {
  const MODELS_URL = '/absensi/assets/models';
  let modelsLoaded = false;

  // Indeks landmark mata (68-point model face-api.js)
  const EYE_LEFT  = [36, 37, 38, 39, 40, 41];
  const EYE_RIGHT = [42, 43, 44, 45, 46, 47];
  const EAR_BLINK_THRESHOLD = 0.21;
  const EAR_OPEN_THRESHOLD  = 0.26;

  // ── Load Models ────────────────────────────────────────────
  async function loadModels() {
    if (modelsLoaded) return;
    await Promise.all([
      faceapi.nets.tinyFaceDetector.loadFromUri(MODELS_URL),
      faceapi.nets.faceLandmark68Net.loadFromUri(MODELS_URL),
      faceapi.nets.faceRecognitionNet.loadFromUri(MODELS_URL),
    ]);
    modelsLoaded = true;
  }

  // ── Start Camera ───────────────────────────────────────────
  async function startCamera(videoEl) {
    const stream = await navigator.mediaDevices.getUserMedia({
      video: { width: 480, height: 360, facingMode: 'user' },
      audio: false,
    });
    videoEl.srcObject = stream;
    return stream;
  }

  // ── Stop Camera ────────────────────────────────────────────
  function stopCamera(stream) {
    if (stream) stream.getTracks().forEach(t => t.stop());
  }

  // ── Get Face Descriptor ────────────────────────────────────
  async function getDescriptor(videoEl) {
    const detection = await faceapi
      .detectSingleFace(videoEl, new faceapi.TinyFaceDetectorOptions())
      .withFaceLandmarks()
      .withFaceDescriptor();
    if (!detection) return null;
    return { descriptor: Array.from(detection.descriptor), score: detection.detection.score };
  }

  // ── Verify ─────────────────────────────────────────────────
  function verify(current, stored, threshold = 0.45) {
    if (!current || !stored) return { match: false, distance: 1 };
    const storedArr = typeof stored === 'string' ? JSON.parse(stored) : stored;
    const dist = faceapi.euclideanDistance(current, storedArr);
    return { match: dist <= threshold, distance: parseFloat(dist.toFixed(4)), score: +(1 - dist).toFixed(4) };
  }

  // ── Capture Photo ──────────────────────────────────────────
  function capturePhoto(videoEl) {
    const canvas  = document.createElement('canvas');
    canvas.width  = videoEl.videoWidth  || 480;
    canvas.height = videoEl.videoHeight || 360;
    canvas.getContext('2d').drawImage(videoEl, 0, 0);
    return canvas.toDataURL('image/jpeg', 0.82);
  }

  // ══════════════════════════════════════════════════════════
  //  EAR Blink Detection
  // ══════════════════════════════════════════════════════════
  function calcEAR(positions, indices) {
    const p    = indices.map(i => positions[i]);
    const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);
    const A = dist(p[1], p[5]);
    const B = dist(p[2], p[4]);
    const C = dist(p[0], p[3]);
    return (A + B) / (2.0 * C + 1e-6);
  }

  function getEAR(detection) {
    if (!detection || !detection.landmarks) return 1.0;
    const pos = detection.landmarks.positions;
    return (calcEAR(pos, EYE_LEFT) + calcEAR(pos, EYE_RIGHT)) / 2;
  }

  // ══════════════════════════════════════════════════════════
  //  Passive Liveness (Canvas Texture Analysis)
  // ══════════════════════════════════════════════════════════
  function passiveLiveness(videoEl, bbox) {
    try {
      const canvas = document.createElement('canvas');
      const W = videoEl.videoWidth || 480;
      const H = videoEl.videoHeight || 360;
      canvas.width = W; canvas.height = H;
      const ctx = canvas.getContext('2d');
      ctx.drawImage(videoEl, 0, 0, W, H);

      let x = 0, y = 0, w = W, h = H;
      if (bbox) {
        x = Math.max(0, Math.floor(bbox.x - bbox.width  * 0.1));
        y = Math.max(0, Math.floor(bbox.y - bbox.height * 0.1));
        w = Math.min(W - x, Math.floor(bbox.width  * 1.2));
        h = Math.min(H - y, Math.floor(bbox.height * 1.2));
      }

      const imgData = ctx.getImageData(x, y, w, h);
      const pixels  = imgData.data;
      const n       = pixels.length / 4;

      const brightness = [];
      for (let i = 0; i < pixels.length; i += 4) {
        brightness.push(0.299 * pixels[i] + 0.587 * pixels[i+1] + 0.114 * pixels[i+2]);
      }

      const mean     = brightness.reduce((a, b) => a + b, 0) / n;
      const variance = brightness.reduce((a, b) => a + (b - mean) ** 2, 0) / n;

      let gradSum = 0;
      for (let row = 1; row < h - 1; row++) {
        for (let col = 1; col < w - 1; col++) {
          const idx = row * w + col;
          const gx  = brightness[idx + 1] - brightness[idx - 1];
          const gy  = brightness[idx + w] - brightness[idx - w];
          gradSum  += Math.sqrt(gx * gx + gy * gy);
        }
      }
      const avgGrad = gradSum / ((w - 2) * (h - 2));

      const varScore  = Math.min(variance / 1500, 1.0);
      const gradScore = Math.min(avgGrad  / 20,   1.0);
      const score     = varScore * 0.6 + gradScore * 0.4;

      return { live: score >= 0.35, score: parseFloat(score.toFixed(3)) };
    } catch (e) {
      return { live: true, score: 0.5 };
    }
  }

  // ══════════════════════════════════════════════════════════
  //  detectBlink — Promise resolve saat blink terdeteksi
  // ══════════════════════════════════════════════════════════
  function detectBlink(videoEl, timeoutMs = 5000) {
    return new Promise((resolve) => {
      const opts  = new faceapi.TinyFaceDetectorOptions({ inputSize: 160, scoreThreshold: 0.4 });
      let state   = 'OPEN';
      let blinkOk = false;
      let timerId, rafId;

      const cleanup = () => { cancelAnimationFrame(rafId); clearTimeout(timerId); };

      timerId = setTimeout(() => { cleanup(); resolve({ detected: false, ear: 1.0 }); }, timeoutMs);

      const check = async () => {
        if (videoEl.paused || videoEl.ended) { rafId = requestAnimationFrame(check); return; }
        try {
          const det = await faceapi.detectSingleFace(videoEl, opts).withFaceLandmarks();
          if (det) {
            const ear = getEAR(det);
            if      (state === 'OPEN'   && ear < EAR_BLINK_THRESHOLD) { state = 'CLOSED'; }
            else if (state === 'CLOSED' && ear > EAR_OPEN_THRESHOLD)  {
              blinkOk = true; cleanup(); resolve({ detected: true, ear }); return;
            }
          }
        } catch(e) { /* ignore */ }
        if (!blinkOk) rafId = requestAnimationFrame(check);
      };

      if (videoEl.readyState >= 2) { rafId = requestAnimationFrame(check); }
      else { videoEl.addEventListener('loadeddata', () => { rafId = requestAnimationFrame(check); }, { once: true }); }
    });
  }

  // ── Live Detection Loop ────────────────────────────────────
  function startDetectionLoop(videoEl, canvasEl, onResult) {
    let animId;
    const opts = new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 });

    async function detect() {
      if (videoEl.paused || videoEl.ended) { animId = requestAnimationFrame(detect); return; }
      const det = await faceapi
        .detectSingleFace(videoEl, opts)
        .withFaceLandmarks()
        .withFaceDescriptor();

      if (canvasEl) {
        const dims = faceapi.matchDimensions(canvasEl, videoEl, true);
        faceapi.draw.drawDetections(canvasEl, faceapi.resizeResults(det ? [det] : [], dims));
        if (det) faceapi.draw.drawFaceLandmarks(canvasEl, faceapi.resizeResults([det], dims));
      }

      if (onResult) {
        onResult(det ? {
          found: true, descriptor: Array.from(det.descriptor),
          score: parseFloat(det.detection.score.toFixed(3)),
          box: det.detection.box, ear: getEAR(det),
        } : { found: false });
      }
      animId = requestAnimationFrame(detect);
    }

    videoEl.addEventListener('play', detect, { once: true });
    return () => cancelAnimationFrame(animId);
  }

  return {
    loadModels, startCamera, stopCamera, getDescriptor,
    verify, capturePhoto, startDetectionLoop,
    calcEAR, getEAR, detectBlink, passiveLiveness,
  };
})();
