<?php
// app/tukar_jadwal/tukar_jadwal.php

function get_index(): void {
    $u    = Auth::user();
    $page = (int)Request::get('page', 1);
    $dari   = Request::get('dari', '');
    $sampai = Request::get('sampai', '');
    $unitId = (int)Request::get('unit_id', 0);

    $q = DB::table('tukar_jadwal');

    if ($u['role'] === 'karyawan') {
        // Karyawan hanya lihat yang melibatkan dirinya
        $q->whereRaw('(pemohon_id = ? OR lawan_id = ?)', [$u['id'], $u['id']]);

    } elseif ($u['role'] === 'kanit') {
        // Kanit hanya lihat tukar jadwal yang melibatkan karyawan di unitnya
        if (!empty($u['unit_id'])) {
            $unitUsers = DB::table('users')
                ->where('unit_id', (int)$u['unit_id'])
                ->where('is_active', 1)
                ->get();
            $unitUserIds = array_column($unitUsers, 'id');
            if (!empty($unitUserIds)) {
                $placeholders = implode(',', array_fill(0, count($unitUserIds), '?'));
                $q->whereRaw("(pemohon_id IN ($placeholders) OR lawan_id IN ($placeholders))",
                    array_merge($unitUserIds, $unitUserIds));
            } else {
                Response::success(['data' => [], 'total' => 0, 'per_page' => 15, 'current_page' => 1]);
                return;
            }
        } else {
            Response::success(['data' => [], 'total' => 0, 'per_page' => 15, 'current_page' => 1]);
            return;
        }

    } elseif ($u['role'] === 'kabid') {
        $filterUnitId = (int)Request::get('unit_id', 0);

        if ($filterUnitId) {
            // Filter by unit binaan — tampilkan semua tukar di unit tsb
            // Validasi: unit harus ada di mapping kabid ini
            $unitIds = array_column(
                DB::query("SELECT unit_id FROM kabid_unit_mapping WHERE kabid_id = ?", [$u['id']]) ?: [],
                'unit_id'
            );
            if (in_array($filterUnitId, $unitIds)) {
                $unitUserIds = array_column(
                    DB::table('users')->where('unit_id', $filterUnitId)->where('is_active', 1)->get() ?: [],
                    'id'
                );
                if (!empty($unitUserIds)) {
                    $ph = implode(',', array_fill(0, count($unitUserIds), '?'));
                    $q->whereRaw("(pemohon_id IN ($ph) OR lawan_id IN ($ph))",
                        array_merge($unitUserIds, $unitUserIds));
                } else {
                    $q->whereRaw('1=0'); // unit kosong
                }
            } else {
                $q->whereRaw('(pemohon_id = ? OR lawan_id = ?)', [$u['id'], $u['id']]);
            }
        } else {
            // Default: hanya milik sendiri + pengajuan dari kanit binaan yang perlu di-approve
            $unitIds = array_column(
                DB::query("SELECT unit_id FROM kabid_unit_mapping WHERE kabid_id = ?", [$u['id']]) ?: [],
                'unit_id'
            );
            $kanitIds = [];
            if (!empty($unitIds)) {
                $ph = implode(',', array_fill(0, count($unitIds), '?'));
                $kanitIds = array_column(
                    DB::query("SELECT id FROM users WHERE unit_id IN ($ph) AND role = 'kanit' AND is_active = 1", $unitIds) ?: [],
                    'id'
                );
            }
            if (!empty($kanitIds)) {
                $phk = implode(',', array_fill(0, count($kanitIds), '?'));
                $q->whereRaw("(pemohon_id = ? OR lawan_id = ? OR pemohon_id IN ($phk))",
                    array_merge([$u['id'], $u['id']], $kanitIds));
            } else {
                $q->whereRaw('(pemohon_id = ? OR lawan_id = ?)', [$u['id'], $u['id']]);
            }
        }
    }
    // hrd, superadmin, direktur: lihat semua

    // Filter periode (opsional - kosong = tampilkan semua)
    if (!empty($dari))   $q->whereRaw('`created_at` >= ?', [$dari . ' 00:00:00']);
    if (!empty($sampai)) $q->whereRaw('`created_at` <= ?', [$sampai . ' 23:59:59']);

    // Filter unit (untuk manager — join via pemohon_id)
    if ($unitId && in_array($u['role'], ['hrd', 'superadmin'])) {
        $userIds = array_column(
            DB::table('users')->where('unit_id', $unitId)->where('is_active', 1)->get() ?: [],
            'id'
        );
        if ($userIds) {
            $ph = implode(',', array_fill(0, count($userIds), '?'));
            $q->whereRaw("(pemohon_id IN ($ph) OR lawan_id IN ($ph))", array_merge($userIds, $userIds));
        } else {
            Response::success(['data' => [], 'total' => 0, 'per_page' => 15, 'current_page' => 1, 'last_page' => 1]);
            return;
        }
    }

    $q->orderBy('created_at', 'DESC');
    $result = $q->paginate(15, $page);

    foreach ($result['data'] as &$row) {
        $pemohon  = DB::table('users')->where('id', (int)$row['pemohon_id'])->first();
        $lawan    = DB::table('users')->where('id', (int)$row['lawan_id'])->first();
        $jpemohon = DB::table('jadwal_karyawan')->where('id', (int)$row['jadwal_pemohon_id'])->first();
        $jlawan   = DB::table('jadwal_karyawan')->where('id', (int)$row['jadwal_lawan_id'])->first();

        $row['nama_pemohon']       = $pemohon['nama']  ?? '—';
        $row['nama_lawan']         = $lawan['nama']    ?? '—';
        $row['role_pemohon']       = $pemohon['role']  ?? 'karyawan';
        // Unit
        $unitPemohon = !empty($pemohon['unit_id']) ? DB::table('units')->where('id', (int)$pemohon['unit_id'])->first() : null;
        $row['unit_pemohon']       = $unitPemohon['nama'] ?? '—';
        $row['tgl_pemohon']        = $jpemohon['tanggal'] ?? '—';
        $row['shift_pemohon']      = $jpemohon['shift']   ?? '';
        $row['is_libur_pemohon']   = (int)($jpemohon['is_libur'] ?? 0);
        $row['tgl_lawan']          = $jlawan['tanggal']   ?? '—';
        $row['shift_lawan']        = $jlawan['shift']     ?? '';
        $row['is_libur_lawan']     = (int)($jlawan['is_libur'] ?? 0);
        $row['tipe_tukar']         = $row['tipe_tukar'] ?? 'shift'; // 'shift' | 'libur'
    }
    unset($row);

    Response::success($result);
}


// Endpoint grafik per departemen
function get_grafik(): void {
    Auth::guard();
    $u      = Auth::user();
    if (!in_array($u['role'], ['kanit','kabid','direktur','hrd','superadmin'])) Response::forbidden();

    $dari   = Request::get('dari',   date('Y-m-01'));
    $sampai = Request::get('sampai', date('Y-m-d'));

    // Filter per role
    $unitFilter = '';
    $params     = [$dari, $sampai];
    if ($u['role'] === 'kanit' && !empty($u['unit_id'])) {
        $unitFilter = 'AND u.unit_id = ?';
        $params[]   = (int)$u['unit_id'];
    } elseif ($u['role'] === 'kabid') {
        // Kabid: hanya lihat unit binaannya
        $unitIds = array_column(
            DB::query("SELECT unit_id FROM kabid_unit_mapping WHERE kabid_id = ?", [$u['id']]) ?: [],
            'unit_id'
        );
        if (!empty($unitIds)) {
            $ph = implode(',', array_fill(0, count($unitIds), '?'));
            $unitFilter = "AND u.unit_id IN ($ph)";
            $params = array_merge([$dari, $sampai], $unitIds);
        }
    }

    $rows = DB::query("
        SELECT un.nama AS unit, un.id AS unit_id,
               COUNT(tj.id) AS total,
               SUM(CASE WHEN tj.status_kanit = 'disetujui' THEN 1 ELSE 0 END) AS disetujui,
               SUM(CASE WHEN tj.status_kanit = 'ditolak'   THEN 1 ELSE 0 END) AS ditolak,
               SUM(CASE WHEN tj.status_kanit = 'menunggu'  THEN 1 ELSE 0 END) AS menunggu
        FROM tukar_jadwal tj
        JOIN users u ON u.id = tj.pemohon_id
        JOIN units un ON un.id = u.unit_id
        WHERE DATE(tj.created_at) BETWEEN ? AND ?
        {$unitFilter}
        GROUP BY un.id, un.nama
        ORDER BY total DESC
    ", $params);

    Response::success($rows ?: []);
}

// Endpoint khusus untuk ambil daftar karyawan saat form tukar jadwal
// Accessible oleh semua role (karyawan perlu ini untuk memilih lawan tukar)
function get_karyawan(): void {
    $u = Auth::user();

    $q = DB::table('users')
        ->where('is_active', 1)
        ->whereIn('role', ['karyawan', 'kanit'])
        ->whereRaw('id != ?', [$u['id']]); // exclude diri sendiri

    // Filter sesuai unit user yang login
    if (!empty($u['unit_id'])) {
        $q->where('unit_id', (int)$u['unit_id']);
    }

    $list = $q->orderBy('nama')->get();
    foreach ($list as &$usr) {
        $unit = $usr['unit_id'] ? DB::table('units')->where('id', (int)$usr['unit_id'])->first() : null;
        $usr['nama_unit'] = $unit['nama'] ?? '—';
        unset($usr['password'], $usr['face_descriptor']);
    }
    unset($usr);

    Response::success($list);
}

// Endpoint untuk load jadwal milik user tertentu (untuk form tukar jadwal)
// Accessible semua role karena karyawan perlu lihat jadwal lawan
function get_jadwal_user(): void {
    $userId  = (int)Request::get('user_id', 0);
    $bulan   = (int)Request::get('bulan',  date('n'));
    $tahun   = (int)Request::get('tahun',  date('Y'));
    $semua   = (int)Request::get('semua',  0); // 1 = ambil 3 bulan ke depan

    if (!$userId) Response::error('user_id wajib');

    $q = DB::table('jadwal_karyawan')
        ->where('user_id', $userId)
        // is_libur tidak difilter: karyawan boleh pilih jadwal libur untuk ditukar
        ->orderBy('tanggal');

    if ($semua) {
        // Ambil dari hari ini sampai 2 bulan ke depan untuk cross-date swap
        $from = date('Y-m-d'); // mulai dari hari ini, bukan awal bulan
        $to   = date('Y-m-t', strtotime('+2 months'));
        $q->whereRaw('tanggal BETWEEN ? AND ?', [$from, $to]);
    } else {
        // Bulan tertentu — hanya tampilkan hari ini ke atas
        $today = date('Y-m-d');
        $q->whereRaw('MONTH(tanggal) = ? AND YEAR(tanggal) = ?', [$bulan, $tahun]);
        $q->whereRaw('tanggal >= ?', [$today]); // no backdate
    }

    $jadwal = $q->get();

    // Enrich shift info + label libur untuk frontend
    foreach ($jadwal as &$j) {
        $j['is_libur'] = (int)($j['is_libur'] ?? 0);
        if ($j['is_libur']) {
            $j['shift_nama'] = 'LIBUR';
            $j['jam_masuk']  = '';
            $j['jam_pulang'] = '';
        } elseif ($j['jam_kerja_id']) {
            $jk = DB::table('jam_kerja')->where('id', (int)$j['jam_kerja_id'])->first();
            if (!$jk) $jk = DB::table('jam_jaga')->where('no_id', (int)$j['jam_kerja_id'])->first();
            $j['shift_nama'] = $jk['shift']     ?? $j['shift'];
            $j['jam_masuk']  = $jk['jam_masuk'] ?? $j['jam_masuk'];
            $j['jam_pulang'] = $jk['jam_pulang'] ?? $j['jam_pulang'];
        }
    }
    unset($j);

    Response::success($jadwal);
}

// ── Helper: ambil info jadwal (tgl + shift + jam) untuk pesan WA ──
function _infoJadwal(?array $jadwal): string {
    if (!$jadwal) return '—';
    $tgl = !empty($jadwal['tanggal'])
        ? (new \DateTime($jadwal['tanggal']))->format('d/m/Y')
        : '—';

    // Jadwal libur: cukup tampilkan tanggal + label LIBUR
    if (!empty($jadwal['is_libur'])) return "{$tgl} | 🏖 Libur";

    $shift  = $jadwal['shift']      ?? '';
    $masuk  = $jadwal['jam_masuk']  ?? '';
    $pulang = $jadwal['jam_pulang'] ?? '';

    // Coba ambil dari tabel jam_kerja / jam_jaga
    if (!empty($jadwal['jam_kerja_id'])) {
        $jk = DB::table('jam_kerja')->where('id', (int)$jadwal['jam_kerja_id'])->first();
        if (!$jk) $jk = DB::table('jam_jaga')->where('no_id', (int)$jadwal['jam_kerja_id'])->first();
        if ($jk) {
            $shift  = $jk['shift']     ?? $shift;
            $masuk  = $jk['jam_masuk'] ?? $masuk;
            $pulang = $jk['jam_pulang'] ?? $pulang;
        }
    }

    $info = $tgl;
    if ($shift)             $info .= " | {$shift}";
    if ($masuk && $pulang)  $info .= " ({$masuk}–{$pulang})";
    return $info;
}

// ── Helper: info peringatan 2 shift sehari ──
// $withTataCara = true  → untuk karyawan (pemohon/lawan): muncul panduan absensi
// $withTataCara = false → untuk kanit: hanya peringatan dampak, tanpa panduan absensi
function _infoCrossDate(?array $jp, ?array $jl, bool $withTataCara = true): string {
    if (!$jp || !$jl) return '';
    if ($jp['tanggal'] === $jl['tanggal']) return ''; // same-date, aman

    // Kalau salah satu adalah libur (nyaur) → tidak ada double shift, skip warning
    if (!empty($jp['is_libur']) || !empty($jl['is_libur'])) return '';

    $out  = "\n\n⚠️ *Perhatian: Tukar Jadwal Beda Tanggal*\n";
    $out .= "Karena tanggal berbeda, salah satu pihak akan memiliki *2 shift dalam 1 hari*.\n";
    if ($withTataCara) {
        $out .= "\n📋 *Tata cara absensi jika punya 2 shift dalam sehari:*\n";
        $out .= "1️⃣ Absen *masuk* shift pertama\n";
        $out .= "2️⃣ Absen *pulang* shift pertama\n";
        $out .= "3️⃣ Absen *masuk* shift kedua\n";
        $out .= "4️⃣ Absen *pulang* shift kedua\n";
        $out .= "_(Total 4x absen di hari tersebut)_";
    }
    return $out;
}


// ── Helper: cek apakah dua jadwal overlap jam kerja ──
function _jadwalOverlap(?array $j1, ?array $j2): bool {
    if (!$j1 || !$j2) return false;
    // Ambil jam dari jam_kerja / jam_jaga kalau ada
    $resolveJam = function (?array $j): array {
        $masuk  = $j['jam_masuk']  ?? '';
        $pulang = $j['jam_pulang'] ?? '';
        if (!empty($j['jam_kerja_id'])) {
            $jk = DB::table('jam_kerja')->where('id', (int)$j['jam_kerja_id'])->first();
            if (!$jk) $jk = DB::table('jam_jaga')->where('no_id', (int)$j['jam_kerja_id'])->first();
            if ($jk) {
                $masuk  = $jk['jam_masuk']  ?? $masuk;
                $pulang = $jk['jam_pulang'] ?? $pulang;
            }
        }
        return [$masuk, $pulang];
    };

    [$m1, $p1] = $resolveJam($j1);
    [$m2, $p2] = $resolveJam($j2);

    if (!$m1 || !$p1 || !$m2 || !$p2) return false;

    // Normalise ke menit sejak tengah malam
    $toMin = fn(string $t): int => (int)substr($t,0,2)*60 + (int)substr($t,3,2);
    $s1 = $toMin($m1); $e1 = $toMin($p1);
    $s2 = $toMin($m2); $e2 = $toMin($p2);

    // Handle overnight: pulang < masuk → tambah 24 jam
    if ($e1 <= $s1) $e1 += 1440;
    if ($e2 <= $s2) $e2 += 1440;

    return $s1 < $e2 && $s2 < $e1; // overlap kalau saling irisan
}

function post_store(): void {
    $u    = Auth::user();
    $data = Request::json();

    // Kabid hanya bisa tukar jika setting allow_kabid_tukar aktif
    if ($u['role'] === 'kabid') {
        $gs = DB::table('global_settings')->first();
        if (empty($gs['allow_kabid_tukar'])) {
            Response::error('Fitur tukar jadwal untuk Kabid belum diaktifkan. Hubungi HRD/Admin.');
        }
    }

    if (empty($data['jadwal_pemohon_id']) || empty($data['lawan_id']) || empty($data['jadwal_lawan_id'])) {
        Response::error('Data tidak lengkap');
    }

    // Validasi: jadwal pemohon harus milik user ini
    $jp = DB::table('jadwal_karyawan')->where('id', (int)$data['jadwal_pemohon_id'])->first();
    if (!$jp || (int)$jp['user_id'] !== (int)$u['id']) {
        Response::error('Jadwal yang dipilih bukan milik kamu');
    }

    // Validasi: jadwal lawan harus milik user lawan
    $jl = DB::table('jadwal_karyawan')->where('id', (int)$data['jadwal_lawan_id'])->first();
    if (!$jl || (int)$jl['user_id'] !== (int)$data['lawan_id']) {
        Response::error('Jadwal lawan tidak valid');
    }

    // Validasi: jadwal pemohon belum pernah ditukar dan disetujui
    $sudahTukarPemohon = DB::query("
        SELECT COUNT(*) AS cnt FROM tukar_jadwal
        WHERE (jadwal_pemohon_id = ? OR jadwal_lawan_id = ?)
          AND status_kanit = 'disetujui'
    ", [$jp['id'], $jp['id']])[0]['cnt'] ?? 0;
    if ((int)$sudahTukarPemohon > 0) {
        $tglFmt = (new \DateTime($jp['tanggal']))->format('d/m/Y');
        Response::error("Jadwal kamu tanggal {$tglFmt} sudah pernah ditukar dan disetujui. Tidak bisa ditukar lagi.");
    }

    // Validasi: jadwal lawan belum pernah ditukar dan disetujui
    $sudahTukarLawan = DB::query("
        SELECT COUNT(*) AS cnt FROM tukar_jadwal
        WHERE (jadwal_pemohon_id = ? OR jadwal_lawan_id = ?)
          AND status_kanit = 'disetujui'
    ", [$jl['id'], $jl['id']])[0]['cnt'] ?? 0;
    if ((int)$sudahTukarLawan > 0) {
        $tglFmt = (new \DateTime($jl['tanggal']))->format('d/m/Y');
        Response::error("Jadwal lawan tanggal {$tglFmt} sudah pernah ditukar dan disetujui. Tidak bisa ditukar lagi.");
    }

    // Deteksi tipe tukar
    // - 'libur' : pemohon libur, lawan kerja (pemohon mau nyaur, lawan mau libur)
    // - 'shift' : keduanya kerja, swap shift
    $tipeLiburPemohon = !empty($jp['is_libur']);
    $tipeLiburLawan   = !empty($jl['is_libur']);

    if ($tipeLiburPemohon && $tipeLiburLawan) {
        Response::error('Tidak bisa tukar jadwal: kedua pihak sama-sama libur');
    }
    if (!$tipeLiburPemohon && $tipeLiburLawan) {
        Response::error('Tidak bisa tukar: kamu yang kerja, lawan yang libur. Pilih jadwal kerjamu dan jadwal lawan yang kerja.');
    }
    $tipeTukar = $tipeLiburPemohon ? 'libur' : 'shift';

    // Validasi: tidak boleh tukar shift yang sama persis (same jam_kerja_id)
    if ($tipeTukar === 'shift' && $jp['tanggal'] === $jl['tanggal']
        && !empty($jp['jam_kerja_id']) && $jp['jam_kerja_id'] == $jl['jam_kerja_id']
    ) {
        Response::error('Tidak bisa tukar jadwal: shift kamu dan lawan sama persis. Tidak ada yang berubah.');
    }

    // Validasi: cek overlap jam jadwal yang DITERIMA pemohon (jadwal lawan) dengan jadwal pemohon di tanggal yang sama
    if ($tipeTukar === 'shift') {
        // Setelah swap: pemohon mendapat jadwal lawan (tgl jl, jam jl)
        // Cek apakah pemohon sudah punya jadwal di tanggal $jl['tanggal'] yang overlap
        $jadwalPemohonDiTglLawan = DB::table('jadwal_karyawan')
            ->where('user_id', (int)$u['id'])
            ->where('tanggal', $jl['tanggal'])
            ->where('is_libur', 0)
            ->whereRaw('id != ?', [(int)$jp['id']]) // exclude jadwal yang sedang ditukar
            ->get();
        foreach ($jadwalPemohonDiTglLawan as $existing) {
            if (_jadwalOverlap($existing, $jl)) {
                $tglConflict = (new \DateTime($jl['tanggal']))->format('d/m/Y');
                Response::error("Jadwal yang kamu terima (tgl {$tglConflict}) bentrok dengan jadwal kamu yang sudah ada di tanggal tersebut. Tidak bisa tukar jadwal dengan jam yang overlapping.");
            }
        }

        // Juga cek overlap dari sisi lawan: jadwal yang lawan terima (jadwal pemohon) vs jadwal lawan di tanggal $jp['tanggal']
        $jadwalLawanDiTglPemohon = DB::table('jadwal_karyawan')
            ->where('user_id', (int)$data['lawan_id'])
            ->where('tanggal', $jp['tanggal'])
            ->where('is_libur', 0)
            ->whereRaw('id != ?', [(int)$jl['id']]) // exclude jadwal yang sedang ditukar
            ->get();
        foreach ($jadwalLawanDiTglPemohon as $existing) {
            if (_jadwalOverlap($existing, $jp)) {
                $tglConflict = (new \DateTime($jp['tanggal']))->format('d/m/Y');
                Response::error("Jadwal yang lawan terima (tgl {$tglConflict}) bentrok dengan jadwal lawan yang sudah ada di tanggal tersebut. Tidak bisa tukar jadwal dengan jam yang overlapping.");
            }
        }
    }

    // Validasi: minimal H- hari sebelum tanggal jadwal pemohon
    $setting     = DB::table('global_settings')->first();
    $minHari     = (int)($setting['min_tukar_hari']  ?? 1);
    $maxPerBulan = (int)($setting['max_tukar_bulan'] ?? 2);
    $tglPemohon  = new \DateTime($jp['tanggal']);
    $tglSekarang = new \DateTime(date('Y-m-d'));
    $selisih     = (int)$tglSekarang->diff($tglPemohon)->format('%r%a');

    // Backdate: tidak boleh tukar jadwal yang sudah lewat
    if ($selisih < 0) {
        $tglStr = (new \DateTime($jp['tanggal']))->format('d/m/Y');
        Response::error("Tidak bisa mengajukan tukar jadwal backdate. Jadwal pemohon tanggal {$tglStr} sudah lewat.");
    }

    // Backdate lawan: jadwal lawan juga tidak boleh sudah lewat
    $tglLawan  = new \DateTime($jl['tanggal']);
    $selisihLawan = (int)$tglSekarang->diff($tglLawan)->format('%r%a');
    if ($selisihLawan < 0) {
        $tglStr = $tglLawan->format('d/m/Y');
        Response::error("Tidak bisa mengajukan tukar jadwal backdate. Jadwal lawan tanggal {$tglStr} sudah lewat.");
    }

    if ($selisih < $minHari) {
        $ket = $minHari === 0
            ? 'Jadwal yang dipilih sudah lewat.'
            : "Pengajuan tukar jadwal minimal H-{$minHari} ({$minHari} hari sebelum tanggal jadwal). Jadwal {$jp['tanggal']} sudah terlalu dekat.";
        Response::error($ket);
    }

    // Validasi: maksimal X tukar disetujui per bulan jadwal (khusus pemohon)
    $bulanJadwal    = date('Y-m', strtotime($jp['tanggal']));
    $sudahDisetujui = (int)(DB::query("
        SELECT COUNT(*) AS cnt
        FROM tukar_jadwal tj
        JOIN jadwal_karyawan jk ON jk.id = tj.jadwal_pemohon_id
        WHERE tj.pemohon_id = ?
          AND DATE_FORMAT(jk.tanggal, '%Y-%m') = ?
          AND tj.status_kanit = 'disetujui'
    ", [$u['id'], $bulanJadwal])[0]['cnt'] ?? 0);

    if ($sudahDisetujui >= $maxPerBulan) {
        $blnFmt = (new \DateTime($jp['tanggal']))->format('m/Y');
        Response::error("Kamu sudah memiliki {$sudahDisetujui} tukar jadwal disetujui di bulan {$blnFmt}. Batas maksimal {$maxPerBulan}x per bulan.");
    }


    // Tentukan alur approval berdasarkan role pemohon
    // - karyawan : Lawan → Kanit → Selesai
    // - kanit    : Lawan → Kabid → Selesai
    // - kabid    : Lawan → [Direktur jika ON] → HRD → Selesai
    $gs               = DB::table('global_settings')->first();
    $requireDirektur  = !empty($gs['require_direktur_approval']);

    $statusKabid     = null;
    $statusDirektur  = null;

    if ($u['role'] === 'kanit') {
        $statusKabid = 'menunggu';
    } elseif ($u['role'] === 'kabid' && $requireDirektur) {
        // Parallel: direktur DAN hrd keduanya dapat notif, siapapun yang approve duluan eksekusi swap
        $statusDirektur = 'menunggu';
    }

    $id = DB::table('tukar_jadwal')->insert([
        'pemohon_id'        => $u['id'],
        'lawan_id'          => (int)$data['lawan_id'],
        'jadwal_pemohon_id' => (int)$data['jadwal_pemohon_id'],
        'jadwal_lawan_id'   => (int)$data['jadwal_lawan_id'],
        'alasan'            => $data['alasan'] ?? '',
        'tipe_tukar'        => $tipeTukar,
        'status_lawan'      => 'menunggu',
        'status_kanit'      => 'menunggu',
        'status_kabid'      => $statusKabid,
        'status_direktur'   => $statusDirektur,
    ]);

    // Format pesan sesuai tipe tukar
    $fmtTgl = fn($tgl) => $tgl ? (new \DateTime($tgl))->format('d/m/Y') : '—';
    $tglJadwalPemohon = $fmtTgl($jp['tanggal']);
    $tglJadwalLawan   = $fmtTgl($jl['tanggal']);
    $infoJP = _infoJadwal($jp);
    $infoJL = _infoJadwal($jl);

    if ($tipeTukar === 'libur') {
        // Pemohon libur, lawan kerja. Pemohon mau nyaur, lawan mau libur.
        $infoTukar   = "{$u['nama']} ingin nyaur di hari liburmu tgl {$tglJadwalLawan}. Sebagai gantinya kamu akan libur tgl {$tglJadwalPemohon}.";
        $judulNotif  = '🔄 Permintaan Nyaur (Tukar Libur)';
    } else {
        $isCrossDate = ($jp['tanggal'] !== $jl['tanggal']);
        $infoTukar   = $isCrossDate
            ? "Jadwalmu tgl {$tglJadwalLawan} ↔ jadwal {$u['nama']} tgl {$tglJadwalPemohon}"
            : "Jadwal tanggal {$tglJadwalLawan}";
        $judulNotif  = '🔄 Permintaan Tukar Jadwal';
    }

    // Notif dalam sistem ke lawan
    $lawan = DB::table('users')->where('id', (int)$data['lawan_id'])->first();
    kirimNotif(
        (int)$data['lawan_id'],
        $judulNotif,
        "{$u['nama']} mengajakmu tukar jadwal. {$infoTukar}. Silakan buka menu Tukar Jadwal untuk merespon.",
        'tukar_jadwal', $id
    );

    // WA ke lawan
    $cfg = DB::table('wa_settings')->first();
    if ($cfg && $cfg['is_active'] && $cfg['notif_tukar'] && $lawan && !empty($lawan['no_hp'])) {
        if ($tipeTukar === 'libur') {
            $pesanWA  = "🔄 *Permintaan Nyaur (Tukar Libur)*\n\n";
            $pesanWA .= "Halo {$lawan['nama']}, {$u['nama']} ingin nyaur di hari liburmu.\n\n";
            $pesanWA .= "⏰ Jadwal liburmu     : {$infoJL}\n";
            $pesanWA .= "⏰ Jadwal libur {$u['nama']}: {$infoJP}\n";
            $pesanWA .= "\n💡 Jika kamu setuju, kamu akan libur tgl {$tglJadwalPemohon} dan {$u['nama']} yang kerja tgl {$tglJadwalLawan}.";
        } else {
            $pesanWA  = "🔄 *Permintaan Tukar Jadwal*\n\n";
            $pesanWA .= "Halo {$lawan['nama']}, {$u['nama']} mengajakmu tukar jadwal.\n\n";
            $pesanWA .= "⏰ Jadwalmu         : {$infoJL}\n";
            $pesanWA .= "⏰ Jadwal {$u['nama']}: {$infoJP}\n";
        }
        if (!empty($data['alasan'])) $pesanWA .= "\n📝 Alasan: {$data['alasan']}";
        $pesanWA .= "\n\nSilakan buka aplikasi absensi untuk merespon. - RS Emma";
        deferWA($lawan['no_hp'], $pesanWA);
    }

    Response::success(['id' => $id], 'Pengajuan tukar jadwal berhasil dikirim');
}

function post_respon_lawan(): void {
    $u    = Auth::user();
    $data = Request::json();
    $id   = (int)($data['tukar_id'] ?? $data['id'] ?? 0);
    $respon = $data['respon'] ?? '';

    if (!in_array($respon, ['disetujui', 'ditolak'])) Response::error('Respon tidak valid');

    // Validasi: hanya lawan yang bisa respon
    $tj = DB::table('tukar_jadwal')->where('id', $id)->first();
    if (!$tj) Response::error('Pengajuan tidak ditemukan');
    if ((int)$tj['lawan_id'] !== (int)$u['id']) Response::forbidden();

    DB::table('tukar_jadwal')->where('id', $id)->update([
        'status_lawan'      => $respon,
        'catatan_lawan'     => $data['catatan'] ?? '',
        'approved_lawan_at' => date('Y-m-d H:i:s'),
    ]);

    // Ambil nama pemohon untuk notif
    $pemohon = DB::table('users')->where('id', (int)$tj['pemohon_id'])->first();

    if ($respon === 'disetujui') {
        // Cek role pemohon untuk tentukan approver berikutnya
        $pemohonRole    = $pemohon['role'] ?? 'karyawan';
        $isKanitPemohon = $pemohonRole === 'kanit';
        $isKabidPemohon = $pemohonRole === 'kabid';

        // Cari approver: kanit (karyawan biasa) atau kabid (jika pemohon=kanit) atau HRD (jika pemohon=kabid)
        $approvers   = [];
        $approverLbl = 'Kanit/HRD';

        if ($isKanitPemohon) {
            // Pemohon kanit → cari kabid yang handle unit pemohon
            $approverLbl = 'Kabid';
            if (!empty($pemohon['unit_id'])) {
                $kabidMap = DB::query(
                    "SELECT u.* FROM kabid_unit_mapping m JOIN users u ON u.id = m.kabid_id WHERE m.unit_id = ?",
                    [$pemohon['unit_id']]
                );
                $approvers = $kabidMap ?: [];
            }
            // Fallback ke HRD kalau tidak ada kabid
            if (empty($approvers)) {
                $approvers = DB::table('users')->whereIn('role', ['hrd','superadmin'])->get() ?: [];
                $approverLbl = 'HRD (Kabid belum dikonfigurasi)';
            }
        } elseif ($isKabidPemohon) {
            // Pemohon kabid → paralel: direktur DAN hrd keduanya dapat notif
            $gs2             = DB::table('global_settings')->first();
            $requireDirektur = !empty($gs2['require_direktur_approval']);
            if ($requireDirektur) {
                // Notif ke KEDUANYA — direktur + HRD sama-sama dapat, siapapun bisa approve
                $approverLbl = 'Direktur / HRD';
                $direkturs   = DB::table('users')->where('role', 'direktur')->get() ?: [];
                $hrds2       = DB::table('users')->whereIn('role', ['hrd','superadmin'])->get() ?: [];
                $approvers   = array_merge($direkturs, $hrds2);
                if (empty($approvers)) $approvers = $hrds2;
            } else {
                $approverLbl = 'HRD';
                $approvers   = DB::table('users')->whereIn('role', ['hrd','superadmin'])->get() ?: [];
            }
        } else {
            // Pemohon karyawan biasa → kanit di unit pemohon
            if (!empty($pemohon['unit_id'])) {
                $approvers = DB::table('users')
                    ->where('unit_id', (int)$pemohon['unit_id'])
                    ->whereIn('role', ['kanit','hrd','superadmin'])
                    ->get() ?: [];
            }
        }

        // Notif ke pemohon
        kirimNotif(
            (int)$tj['pemohon_id'],
            '✅ Tukar Jadwal Disetujui Lawan',
            "{$u['nama']} menyetujui permintaan tukar jadwalmu. Menunggu persetujuan {$approverLbl}.",
            'tukar_jadwal', $id
        );

        // Notif + WA ke approvers
        $cfgWA  = DB::table('wa_settings')->first();
        $jp2    = DB::table('jadwal_karyawan')->where('id', (int)$tj['jadwal_pemohon_id'])->first();
        $jl2    = DB::table('jadwal_karyawan')->where('id', (int)$tj['jadwal_lawan_id'])->first();
        $infoJP2 = _infoJadwal($jp2);
        $infoJL2 = _infoJadwal($jl2);
        $crossInfoKanit = _infoCrossDate($jp2, $jl2, false);
        $alasanTukar    = !empty($tj['alasan']) ? $tj['alasan'] : '(tidak disebutkan)';
        $isNyaur        = !empty($jp2['is_libur']) || !empty($jl2['is_libur']);

        foreach ($approvers as $k) {
            kirimNotif(
                (int)$k['id'],
                '🔄 Tukar Jadwal Menunggu Persetujuan',
                "{$pemohon['nama']} & {$u['nama']} mengajukan tukar jadwal dan sudah disetujui kedua pihak. Silakan review.",
                'tukar_jadwal', $id
            );
            if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_tukar'] && !empty($k['no_hp'])) {
                $pesanApprover  = "🔄 *Tukar Jadwal Perlu Persetujuan*\n\n";
                $pesanApprover .= "Halo {$k['nama']}, {$pemohon['nama']} & {$u['nama']} mengajukan tukar jadwal.\n\n";
                $pesanApprover .= "⏰ Jadwal {$pemohon['nama']}: {$infoJP2}\n";
                $pesanApprover .= "⏰ Jadwal {$u['nama']}     : {$infoJL2}\n";
                $pesanApprover .= "📝 Alasan: {$alasanTukar}";
                if ($isNyaur) $pesanApprover .= "\n\nℹ️ *Tipe: Tukar Libur (Nyaur)*";
                elseif ($crossInfoKanit) { $pesanApprover .= $crossInfoKanit; $pesanApprover .= "\n💡 Dampak: Salah satu karyawan akan bekerja 2 shift dalam 1 hari."; }
                $pesanApprover .= "\n\n✅ Sudah disetujui kedua pihak, menunggu acc-mu.\n\nSilakan buka aplikasi absensi. - RS Emma";
                deferWA($k['no_hp'], $pesanApprover);
            }
        }

        // WA ke pemohon
        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_tukar'] && !empty($pemohon['no_hp'])) {
            $crossInfoPemohon = _infoCrossDate($jp2, $jl2);
            $pesanWA  = "✅ *Tukar Jadwal Disetujui Lawan*\n\n";
            $pesanWA .= "Halo {$pemohon['nama']}, {$u['nama']} menyetujui permintaan tukar jadwalmu.\n\n";
            $pesanWA .= "⏰ Jadwalmu      : {$infoJP2}\n";
            $pesanWA .= "⏰ Jadwal lawan  : {$infoJL2}";
            $pesanWA .= $crossInfoPemohon;
            $pesanWA .= "\n\n⏳ Menunggu persetujuan {$approverLbl}. - RS Emma";
            deferWA($pemohon['no_hp'], $pesanWA);
        }

        // WA ke lawan (konfirmasi)
        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_tukar'] && !empty($u['no_hp'])) {
            $crossInfoLawan = _infoCrossDate($jp2, $jl2);
            $pesanLawan  = "✅ *Kamu Menyetujui Tukar Jadwal*\n\n";
            $pesanLawan .= "Halo {$u['nama']}, kamu telah menyetujui permintaan tukar jadwal dari {$pemohon['nama']}.\n\n";
            $pesanLawan .= "⏰ Jadwalmu saat ini          : {$infoJL2}\n";
            $pesanLawan .= "⏰ Jadwal yang akan kamu dapat: {$infoJP2}";
            $pesanLawan .= $crossInfoLawan;
            $pesanLawan .= "\n\n⏳ Menunggu persetujuan {$approverLbl}. - RS Emma";
            deferWA($u['no_hp'], $pesanLawan);
        }
    } else {
        // Notif ke pemohon: lawan menolak
        kirimNotif(
            (int)$tj['pemohon_id'],
            '❌ Tukar Jadwal Ditolak Lawan',
            "{$u['nama']} menolak permintaan tukar jadwalmu." . ($data['catatan'] ? " Alasan: {$data['catatan']}" : ''),
            'tukar_jadwal', $id
        );
        // WA ke pemohon
        $cfgWA = DB::table('wa_settings')->first();
        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_tukar'] && $pemohon && !empty($pemohon['no_hp'])) {
            $jp2     = DB::table('jadwal_karyawan')->where('id', (int)$tj['jadwal_pemohon_id'])->first();
            $infoJP2 = _infoJadwal($jp2);
            $pesanWA  = "❌ *Tukar Jadwal Ditolak*\n\n";
            $pesanWA .= "Halo {$pemohon['nama']}, {$u['nama']} menolak permintaan tukar jadwalmu.\n\n";
            $pesanWA .= "⏰ Jadwalmu: {$infoJP2}";
            if ($data['catatan']) $pesanWA .= "\n📝 Alasan: {$data['catatan']}";
            $pesanWA .= "\n\n- RS Emma";
            deferWA($pemohon['no_hp'], $pesanWA);
        }
    }

    Response::success(null, "Respon berhasil dikirim");
}

function _approverLabel(string $role): string {
    return match($role) {
        'kanit'      => 'Kanit',
        'kabid'      => 'Kabid',
        'direktur'   => 'Direktur',
        'hrd'        => 'HRD',
        'superadmin' => 'HRD',
        default      => ucfirst($role),
    };
}

function post_respon_kanit(): void {
    $u    = Auth::user();
    $data = Request::json();
    $id   = (int)($data['tukar_id'] ?? $data['id'] ?? 0);
    $respon = $data['respon'] ?? '';

    if (!in_array($respon, ['disetujui', 'ditolak'])) Response::error('Respon tidak valid');

    $tj = DB::table('tukar_jadwal')->where('id', $id)->first();
    if (!$tj) Response::error('Pengajuan tidak ditemukan');

    $pemohon = DB::table('users')->where('id', (int)$tj['pemohon_id'])->first();

    // Jika pemohon adalah kanit → yang approve kabid, bukan kanit
    if ($pemohon && $pemohon['role'] === 'kanit') {
        Response::error('Pengajuan ini dari Kanit. Gunakan menu Approve Kabid.');
    }

    // Jika pemohon adalah kabid → HRD/superadmin approve (bisa paralel dengan direktur)
    if ($pemohon && $pemohon['role'] === 'kabid') {
        if (!in_array($u['role'], ['hrd','superadmin'])) Response::forbidden();
        // Kalau direktur sudah tolak, HRD tidak bisa approve
        if (($tj['status_direktur'] ?? null) === 'ditolak') {
            Response::error('Pengajuan ini sudah ditolak oleh Direktur.');
        }
        // Kalau sudah ada yang approve (direktur atau HRD lain), tolak duplikat
        if ($tj['status_kanit'] === 'disetujui') {
            Response::error('Tukar jadwal ini sudah disetujui sebelumnya.');
        }
    } else {
        // Pemohon karyawan biasa — SECURITY: Kanit hanya boleh approve di unitnya
        if ($u['role'] === 'kanit') {
            if (empty($u['unit_id'])) Response::forbidden();
            if (!$pemohon || (int)$pemohon['unit_id'] !== (int)$u['unit_id']) Response::forbidden();
        } elseif (!in_array($u['role'], ['hrd','superadmin'])) {
            Response::forbidden();
        }
    }

    DB::table('tukar_jadwal')->where('id', $id)->update([
        'status_kanit'      => $respon,
        'catatan_kanit'     => $data['catatan'] ?? '',
        'approved_by'       => $u['id'],
        'approved_kanit_at' => date('Y-m-d H:i:s'),
    ]);

    if ($respon === 'disetujui') {
        $tj = DB::table('tukar_jadwal')->where('id', $id)->first();
        // Swap jadwal antar user
        $jp = DB::table('jadwal_karyawan')->where('id', (int)$tj['jadwal_pemohon_id'])->first();
        $jl = DB::table('jadwal_karyawan')->where('id', (int)$tj['jadwal_lawan_id'])->first();
        if ($jp && $jl) {
            if (($tj['tipe_tukar'] ?? 'shift') === 'libur') {
                // ── Tukar Libur: A libur → kerja, B kerja → libur ──
                // jp = jadwal libur pemohon (A), jl = jadwal kerja lawan (B)
                // A tetap di jadwalnya tapi is_libur diubah ke 0 dan pakai shift B
                DB::table('jadwal_karyawan')->where('id', (int)$jp['id'])->update([
                    'is_libur'    => 0,
                    'jam_kerja_id' => $jl['jam_kerja_id'],
                    'shift'       => $jl['shift'],
                    'jam_masuk'   => $jl['jam_masuk'],
                    'jam_pulang'  => $jl['jam_pulang'],
                    'tipe'        => 'libur_tukar', // keterangan khusus untuk laporan
                ]);
                // B tetap di jadwalnya tapi is_libur diubah ke 1 (jadi libur)
                DB::table('jadwal_karyawan')->where('id', (int)$jl['id'])->update([
                    'is_libur'     => 1,
                    'jam_kerja_id' => null,
                    'shift'        => '',
                    'jam_masuk'    => '00:00:00',
                    'jam_pulang'   => '00:00:00',
                    'tipe'         => 'libur_tukar',
                ]);
            } else {
                // ── Tukar Shift biasa: swap user_id ──
                $isCrossDate = $jp['tanggal'] !== $jl['tanggal'];
                $tipeTukar   = $isCrossDate ? 'rangkap' : 'normal';

                DB::table('jadwal_karyawan')->where('id', (int)$jp['id'])->update([
                    'user_id' => (int)$jl['user_id'],
                    'tipe'    => $tipeTukar,
                ]);
                DB::table('jadwal_karyawan')->where('id', (int)$jl['id'])->update([
                    'user_id' => (int)$jp['user_id'],
                    'tipe'    => $tipeTukar,
                ]);

                // Cross-date: buat jadwal libur untuk masing-masing di tanggal yang ditinggalkan
                // Pemohon kasih jadwalnya tgl jp['tanggal'] ke lawan → pemohon harus libur di tgl itu
                // Lawan kasih jadwalnya tgl jl['tanggal'] ke pemohon → lawan harus libur di tgl itu
                if ($isCrossDate) {
                    // Cek dulu apakah sudah ada jadwal libur di tanggal itu
                    $liburPemohon = DB::table('jadwal_karyawan')
                        ->where('user_id', (int)$jp['user_id'])
                        ->where('tanggal', $jp['tanggal'])
                        ->where('is_libur', 1)
                        ->first();
                    if (!$liburPemohon) {
                        DB::table('jadwal_karyawan')->insert([
                            'user_id'     => (int)$jp['user_id'],
                            'tanggal'     => $jp['tanggal'],
                            'is_libur'    => 1,
                            'jam_kerja_id' => null,
                            'shift'       => '',
                            'jam_masuk'   => '00:00:00',
                            'jam_pulang'  => '00:00:00',
                            'tipe'        => 'libur_tukar',
                        ]);
                    }

                    $liburLawan = DB::table('jadwal_karyawan')
                        ->where('user_id', (int)$jl['user_id'])
                        ->where('tanggal', $jl['tanggal'])
                        ->where('is_libur', 1)
                        ->first();
                    if (!$liburLawan) {
                        DB::table('jadwal_karyawan')->insert([
                            'user_id'     => (int)$jl['user_id'],
                            'tanggal'     => $jl['tanggal'],
                            'is_libur'    => 1,
                            'jam_kerja_id' => null,
                            'shift'       => '',
                            'jam_masuk'   => '00:00:00',
                            'jam_pulang'  => '00:00:00',
                            'tipe'        => 'libur_tukar',
                        ]);
                    }
                }
            }
        }
        // Label approver sesuai role yang login
        $approverLabel = match($u['role']) {
            'hrd'        => 'HRD',
            'superadmin' => 'HRD',
            'kanit'      => 'Kanit',
            'kabid'      => 'Kabid',
            'direktur'   => 'Direktur',
            default      => 'Atasan',
        };

        // Notif ke pemohon & lawan: disetujui, jadwal sudah ditukar
        $tglPemohon = $jp['tanggal'] ?? '—';
        $tglLawan   = $jl['tanggal'] ?? '—';
        kirimNotif(
            (int)$tj['pemohon_id'],
            "✅ Tukar Jadwal Disetujui {$approverLabel}",
            "Permintaan tukar jadwalmu telah disetujui oleh {$u['nama']}. Jadwal tanggal {$tglPemohon} sudah berhasil ditukar.",
            'tukar_jadwal', $id
        );
        kirimNotif(
            (int)$tj['lawan_id'],
            "✅ Tukar Jadwal Disetujui {$approverLabel}",
            "Tukar jadwal dengan rekanmu telah disetujui oleh {$u['nama']}. Jadwal tanggal {$tglLawan} sudah berhasil ditukar.",
            'tukar_jadwal', $id
        );
        // WA ke pemohon & lawan — bulk, Fonnte stagger 5 menit antar keduanya
        $cfgWA = DB::table('wa_settings')->first();
        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_tukar']) {
            $pemohonUser = DB::table('users')->where('id', (int)$tj['pemohon_id'])->first();
            $lawanUser   = DB::table('users')->where('id', (int)$tj['lawan_id'])->first();
            $infoJP = _infoJadwal($jp); // jadwal pemohon (sekarang sudah di-swap, tapi info lama masih di $jp)
            $infoJL = _infoJadwal($jl); // jadwal lawan
            $bulkKanit = [];
            $crossInfoFinal = _infoCrossDate($jp, $jl);
            if ($pemohonUser && !empty($pemohonUser['no_hp'])) {
                $pesanP  = "✅ *Tukar Jadwal Disetujui {$approverLabel}*\n\n";
                $pesanP .= "Halo {$pemohonUser['nama']}, permintaan tukar jadwalmu telah disetujui oleh {$u['nama']}.\n\n";
                $pesanP .= "⏰ Jadwal lama          : {$infoJP}\n";
                $pesanP .= "⏰ Jadwal setelah tukar : {$infoJL}";
                $pesanP .= $crossInfoFinal;
                $pesanP .= "\n\n🔔 Pastikan kamu hadir sesuai jadwal baru. - RS Emma";
                $bulkKanit[] = ['nomor' => $pemohonUser['no_hp'], 'nama' => $pemohonUser['nama'], 'pesan' => $pesanP];
            }
            if ($lawanUser && !empty($lawanUser['no_hp'])) {
                $pesanL  = "✅ *Tukar Jadwal Disetujui {$approverLabel}*\n\n";
                $pesanL .= "Halo {$lawanUser['nama']}, tukar jadwal dengan rekanmu telah disetujui oleh {$u['nama']}.\n\n";
                $pesanL .= "⏰ Jadwal lama          : {$infoJL}\n";
                $pesanL .= "⏰ Jadwal setelah tukar : {$infoJP}";
                $pesanL .= $crossInfoFinal;
                $pesanL .= "\n\n🔔 Pastikan kamu hadir sesuai jadwal baru. - RS Emma";
                $bulkKanit[] = ['nomor' => $lawanUser['no_hp'], 'nama' => $lawanUser['nama'], 'pesan' => $pesanL];
            }
            // Kirim bulk dengan pesan berbeda per orang via loop staggered delay
            foreach ($bulkKanit as $idx => $target) {
                $delayDetik = $idx * 300; // orang ke-1: 0s, orang ke-2: 300s (5 menit)
                deferWA($target['nomor'], $target['pesan']);
            }
        }
    } else {
        $tj      = DB::table('tukar_jadwal')->where('id', $id)->first();
        $catatan = $data['catatan'] ?? '';
        $approverLabel = match($u['role']) {
            'hrd'        => 'HRD',
            'superadmin' => 'HRD',
            'kanit'      => 'Kanit',
            'kabid'      => 'Kabid',
            'direktur'   => 'Direktur',
            default      => 'Atasan',
        };
        $jp2     = DB::table('jadwal_karyawan')->where('id', (int)$tj['jadwal_pemohon_id'])->first();
        $jl2     = DB::table('jadwal_karyawan')->where('id', (int)$tj['jadwal_lawan_id'])->first();
        $tP2     = $jp2 ? (new \DateTime($jp2['tanggal']))->format('d/m/Y') : '—';
        $tL2     = $jl2 ? (new \DateTime($jl2['tanggal']))->format('d/m/Y') : '—';
        kirimNotif(
            (int)$tj['pemohon_id'],
            "❌ Tukar Jadwal Ditolak {$approverLabel}",
            "Permintaan tukar jadwalmu ditolak oleh {$u['nama']}." . ($catatan ? " Alasan: {$catatan}" : ''),
            'tukar_jadwal', $id
        );
        kirimNotif(
            (int)$tj['lawan_id'],
            "❌ Tukar Jadwal Ditolak {$approverLabel}",
            "Pengajuan tukar jadwal yang melibatkan kamu ditolak oleh {$u['nama']}." . ($catatan ? " Alasan: {$catatan}" : ''),
            'tukar_jadwal', $id
        );
        // WA ke pemohon & lawan — staggered delay 5 menit
        $cfgWA = DB::table('wa_settings')->first();
        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_tukar']) {
            $pemohonUser = DB::table('users')->where('id', (int)$tj['pemohon_id'])->first();
            $lawanUser   = DB::table('users')->where('id', (int)$tj['lawan_id'])->first();
            $infoJP2 = _infoJadwal($jp2);
            $infoJL2 = _infoJadwal($jl2);
            $bulkDtl = [];
            if ($pemohonUser && !empty($pemohonUser['no_hp'])) {
                $pesanWA  = "❌ *Tukar Jadwal Ditolak {$approverLabel}*\n\n";
                $pesanWA .= "Halo {$pemohonUser['nama']}, pengajuan tukar jadwalmu ditolak oleh {$u['nama']}.\n\n";
                $pesanWA .= "⏰ Jadwal: {$infoJP2}";
                if ($catatan) $pesanWA .= "\n📝 Alasan: {$catatan}";
                $pesanWA .= "\n\n- RS Emma";
                $bulkDtl[] = ['nomor' => $pemohonUser['no_hp'], 'pesan' => $pesanWA];
            }
            if ($lawanUser && !empty($lawanUser['no_hp'])) {
                $pesanWA  = "❌ *Tukar Jadwal Ditolak {$approverLabel}*\n\n";
                $pesanWA .= "Halo {$lawanUser['nama']}, tukar jadwal yang melibatkan kamu ditolak oleh {$u['nama']}.\n\n";
                $pesanWA .= "⏰ Jadwal: {$infoJL2}";
                if ($catatan) $pesanWA .= "\n📝 Alasan: {$catatan}";
                $pesanWA .= "\n\n- RS Emma";
                $bulkDtl[] = ['nomor' => $lawanUser['no_hp'], 'pesan' => $pesanWA];
            }
            foreach ($bulkDtl as $idx => $target) {
                $delayDetik = $idx * 300;
                deferWA($target['nomor'], $target['pesan']);
            }
        }
    }

    Response::success(null, "Tukar jadwal berhasil $respon");
}


// ── Respon Kabid (untuk pengajuan dari Kanit) ─────────────────
function post_respon_kabid(): void {
    $u    = Auth::user();
    $data = Request::json();
    $id   = (int)($data['tukar_id'] ?? $data['id'] ?? 0);
    $respon = $data['respon'] ?? '';

    if (!in_array($respon, ['disetujui', 'ditolak'])) Response::error('Respon tidak valid');
    if (!in_array($u['role'], ['kabid','hrd','superadmin'])) Response::forbidden();

    $tj = DB::table('tukar_jadwal')->where('id', $id)->first();
    if (!$tj) Response::error('Pengajuan tidak ditemukan');
    if ($tj['status_kabid'] === null) Response::error('Pengajuan ini tidak memerlukan persetujuan Kabid');
    if ($tj['status_kabid'] !== 'menunggu') Response::error('Sudah direspon sebelumnya');

    // Kabid hanya approve pengajuan dari kanit di unit binaannya
    if ($u['role'] === 'kabid') {
        $pemohon = DB::table('users')->where('id', (int)$tj['pemohon_id'])->first();
        $unitIds = array_column(
            DB::query("SELECT unit_id FROM kabid_unit_mapping WHERE kabid_id = ?", [$u['id']]) ?: [],
            'unit_id'
        );
        if (!$pemohon || !in_array($pemohon['unit_id'], $unitIds)) Response::forbidden();
    }

    DB::table('tukar_jadwal')->where('id', $id)->update([
        'status_kabid'   => $respon,
        'catatan_kabid'  => $data['catatan'] ?? '',
        'tgl_kabid'      => date('Y-m-d H:i:s'),
    ]);

    $tj      = DB::table('tukar_jadwal')->where('id', $id)->first();
    $pemohon = DB::table('users')->where('id', (int)$tj['pemohon_id'])->first();
    $lawan   = DB::table('users')->where('id', (int)$tj['lawan_id'])->first();
    $jp      = DB::table('jadwal_karyawan')->where('id', (int)$tj['jadwal_pemohon_id'])->first();
    $jl      = DB::table('jadwal_karyawan')->where('id', (int)$tj['jadwal_lawan_id'])->first();
    $infoJP  = _infoJadwal($jp);
    $infoJL  = _infoJadwal($jl);
    $cfgWA   = DB::table('wa_settings')->first();

    if ($respon === 'disetujui') {
        // Eksekusi swap jadwal
        if ($jp && $jl) {
            if (($tj['tipe_tukar'] ?? 'shift') === 'libur') {
                DB::table('jadwal_karyawan')->where('id', (int)$jp['id'])->update([
                    'is_libur' => 0, 'jam_kerja_id' => $jl['jam_kerja_id'],
                    'shift' => $jl['shift'], 'jam_masuk' => $jl['jam_masuk'], 'jam_pulang' => $jl['jam_pulang'],
                    'tipe' => 'libur_tukar',
                ]);
                DB::table('jadwal_karyawan')->where('id', (int)$jl['id'])->update([
                    'is_libur' => 1, 'jam_kerja_id' => null,
                    'shift' => '', 'jam_masuk' => '00:00:00', 'jam_pulang' => '00:00:00',
                    'tipe' => 'libur_tukar',
                ]);
            } else {
                DB::table('jadwal_karyawan')->where('id', (int)$jp['id'])->update(['user_id' => (int)$jl['user_id']]);
                DB::table('jadwal_karyawan')->where('id', (int)$jl['id'])->update(['user_id' => (int)$jp['user_id']]);
            }
        }

        kirimNotif((int)$tj['pemohon_id'], '✅ Tukar Jadwal Disetujui Kabid',
            "{$u['nama']} (Kabid) menyetujui tukar jadwalmu. Jadwal berhasil ditukar.", 'tukar_jadwal', $id);
        kirimNotif((int)$tj['lawan_id'], '✅ Tukar Jadwal Disetujui',
            "Tukar jadwal dengan {$pemohon['nama']} telah disetujui Kabid. Jadwal berhasil ditukar.", 'tukar_jadwal', $id);

        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_tukar']) {
            foreach ([[$pemohon, $infoJP, $infoJL], [$lawan, $infoJL, $infoJP]] as [$usr, $infoA, $infoB]) {
                if (!empty($usr['no_hp'])) {
                    $p  = "✅ *Tukar Jadwal Disetujui Kabid*

Halo {$usr['nama']}, tukar jadwal telah disetujui.

";
                    $p .= "⏰ Jadwal lama : {$infoA}
⏰ Jadwal baru : {$infoB}

- RS Emma";
                    deferWA($usr['no_hp'], $p);
                }
            }
        }
    } else {
        kirimNotif((int)$tj['pemohon_id'], '❌ Tukar Jadwal Ditolak Kabid',
            "{$u['nama']} (Kabid) menolak tukar jadwalmu." . ($data['catatan'] ? " Alasan: {$data['catatan']}" : ''), 'tukar_jadwal', $id);

        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_tukar'] && !empty($pemohon['no_hp'])) {
            $p  = "❌ *Tukar Jadwal Ditolak Kabid*

Halo {$pemohon['nama']}, {$u['nama']} menolak tukar jadwalmu.
";
            if ($data['catatan']) $p .= "📝 Alasan: {$data['catatan']}
";
            $p .= "
- RS Emma";
            deferWA($pemohon['no_hp'], $p);
        }
    }

    Response::success(null, $respon === 'disetujui' ? 'Tukar jadwal disetujui dan jadwal berhasil ditukar' : 'Pengajuan ditolak');
}

// ── Respon Direktur (untuk pengajuan dari Kabid jika require_direktur ON) ──
function post_respon_direktur(): void {
    $u      = Auth::user();
    $data   = Request::json();
    $id     = (int)($data['tukar_id'] ?? $data['id'] ?? 0);
    $respon = $data['respon'] ?? '';

    if (!in_array($respon, ['disetujui','ditolak'])) Response::error('Respon tidak valid');
    if (!in_array($u['role'], ['direktur','hrd','superadmin'])) Response::forbidden();

    $tj = DB::table('tukar_jadwal')->where('id', $id)->first();
    if (!$tj) Response::error('Pengajuan tidak ditemukan');
    if ($tj['status_direktur'] === null)        Response::error('Pengajuan ini tidak memerlukan persetujuan Direktur');
    if ($tj['status_direktur'] !== 'menunggu')  Response::error('Sudah direspon sebelumnya');

    DB::table('tukar_jadwal')->where('id', $id)->update([
        'status_direktur'   => $respon,
        'catatan_direktur'  => $data['catatan'] ?? '',
        'tgl_direktur'      => date('Y-m-d H:i:s'),
    ]);

    $pemohon = DB::table('users')->where('id', (int)$tj['pemohon_id'])->first();
    $lawan   = DB::table('users')->where('id', (int)$tj['lawan_id'])->first();
    $jp      = DB::table('jadwal_karyawan')->where('id', (int)$tj['jadwal_pemohon_id'])->first();
    $jl      = DB::table('jadwal_karyawan')->where('id', (int)$tj['jadwal_lawan_id'])->first();
    $cfgWA   = DB::table('wa_settings')->first();

    if ($respon === 'disetujui') {
        // Cek apakah HRD sudah approve duluan (paralel)
        if ($tj['status_kanit'] === 'disetujui') {
            Response::error('Tukar jadwal ini sudah disetujui oleh HRD.');
        }

        // Eksekusi swap langsung — direktur approve = selesai
        if ($jp && $jl) {
            if (($tj['tipe_tukar'] ?? 'shift') === 'libur') {
                // jp = jadwal libur pemohon (kabid), jl = jadwal kerja lawan
                DB::table('jadwal_karyawan')->where('id', (int)$jp['id'])->update([
                    'is_libur'     => 0,
                    'jam_kerja_id' => $jl['jam_kerja_id'],
                    'shift'        => $jl['shift'],
                    'jam_masuk'    => $jl['jam_masuk'],
                    'jam_pulang'   => $jl['jam_pulang'],
                    'tipe'         => 'libur_tukar',
                ]);
                DB::table('jadwal_karyawan')->where('id', (int)$jl['id'])->update([
                    'is_libur'     => 1,
                    'jam_kerja_id' => null,
                    'shift'        => '',
                    'jam_masuk'    => '00:00:00',
                    'jam_pulang'   => '00:00:00',
                    'tipe'         => 'libur_tukar',
                ]);
            } else {
                // Tukar shift biasa — swap user_id
                DB::table('jadwal_karyawan')->where('id', (int)$jp['id'])->update(['user_id' => (int)$jl['user_id']]);
                DB::table('jadwal_karyawan')->where('id', (int)$jl['id'])->update(['user_id' => (int)$jp['user_id']]);
            }
        }

        // Tandai status_kanit juga disetujui agar HRD tahu sudah selesai
        DB::table('tukar_jadwal')->where('id', $id)->update(['status_kanit' => 'disetujui']);

        $infoJP = _infoJadwal($jp);
        $infoJL = _infoJadwal($jl);

        kirimNotif((int)$tj['pemohon_id'], '✅ Tukar Jadwal Disetujui Direktur',
            "{$u['nama']} (Direktur) menyetujui tukar jadwalmu. Jadwal berhasil ditukar.",
            'tukar_jadwal', $id);
        kirimNotif((int)$tj['lawan_id'], '✅ Tukar Jadwal Disetujui',
            "Tukar jadwal dengan {$pemohon['nama']} telah disetujui Direktur. Jadwal berhasil ditukar.",
            'tukar_jadwal', $id);

        // Notif HRD sebagai informasi (bukan request approve lagi)
        $hrds = DB::table('users')->whereIn('role', ['hrd','superadmin'])->get() ?: [];
        foreach ($hrds as $h) {
            kirimNotif((int)$h['id'], 'ℹ️ Tukar Jadwal Kabid Disetujui Direktur',
                "Direktur telah menyetujui tukar jadwal {$pemohon['nama']}. Jadwal sudah ditukar.",
                'tukar_jadwal', $id);
        }

        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_tukar']) {
            foreach ([[$pemohon, $infoJP, $infoJL], [$lawan, $infoJL, $infoJP]] as [$usr, $iA, $iB]) {
                if (!empty($usr['no_hp'])) {
                    $p  = "✅ *Tukar Jadwal Disetujui Direktur*\n\n";
                    $p .= "Halo {$usr['nama']}, tukar jadwal telah disetujui oleh {$u['nama']} (Direktur).\n\n";
                    $p .= "⏰ Jadwal lama : {$iA}\n⏰ Jadwal baru : {$iB}\n\n- RS Emma";
                    deferWA($usr['no_hp'], $p);
                }
            }
        }
    } else {
        kirimNotif((int)$tj['pemohon_id'], '❌ Tukar Jadwal Ditolak Direktur',
            "{$u['nama']} (Direktur) menolak tukar jadwalmu." . ($data['catatan'] ? " Alasan: {$data['catatan']}" : ''),
            'tukar_jadwal', $id);

        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_tukar'] && !empty($pemohon['no_hp'])) {
            $p  = "❌ *Tukar Jadwal Ditolak Direktur*\n\n";
            $p .= "Halo {$pemohon['nama']}, {$u['nama']} menolak tukar jadwalmu.\n";
            if ($data['catatan']) $p .= "📝 Alasan: {$data['catatan']}\n";
            $p .= "\n- RS Emma";
            deferWA($pemohon['no_hp'], $p);
        }
    }

    Response::success(null, $respon === 'disetujui' ? 'Tukar jadwal disetujui dan jadwal berhasil ditukar' : 'Pengajuan ditolak');
}

function post_batal(): void {
    $u    = Auth::user();
    $data = Request::json();
    $id   = (int)($data['tukar_id'] ?? 0);
    if (!$id) Response::error('ID tidak valid');

    $tj = DB::table('tukar_jadwal')->where('id', $id)->where('pemohon_id', $u['id'])->first();
    if (!$tj) Response::error('Pengajuan tidak ditemukan');
    if ($tj['status_lawan'] !== 'menunggu') Response::error('Sudah direspon lawan, tidak bisa dibatalkan');

    DB::table('tukar_jadwal')->where('id', $id)->delete();

    // Hapus notif terkait tukar jadwal ini yang belum dibaca
    DB::table('notifikasi')
        ->where('user_id', (int)$tj['lawan_id'])
        ->where('tipe', 'tukar_jadwal')
        ->where('is_baca', 0)
        ->whereRaw('isi LIKE ?', ["%{$u['nama']}%"])
        ->delete();

    Response::success(null, 'Pengajuan tukar jadwal dibatalkan');
}


// ── Unit binaan kabid (untuk filter dropdown di view) ─────────
function get_kabid_units(): void {
    $u = Auth::user();
    if ($u['role'] !== 'kabid') {
        // Bukan kabid — kembalikan semua unit dari departemen
        $list = DB::query("SELECT dep_id AS id, dep_id AS kode, nama FROM departemen ORDER BY nama");
        Response::success($list ?: []);
        return;
    }
    $depIds = array_column(
        DB::query("SELECT dep_id FROM kabid_unit_mapping WHERE kabid_id = ?", [$u['id']]) ?: [],
        'dep_id'
    );
    if (empty($depIds)) { Response::success([]); return; }
    $ph   = implode(',', array_fill(0, count($depIds), '?'));
    $list = DB::query("SELECT dep_id AS id, dep_id AS kode, nama FROM departemen WHERE dep_id IN ($ph) ORDER BY nama", $depIds);
    Response::success($list ?: []);
}

// ── List semua unit aktif (untuk mapping kabid) ───
function get_units(): void {
    Auth::guard();
    $list = DB::query("SELECT dep_id AS id, dep_id AS kode, nama FROM departemen ORDER BY nama");
    Response::success($list ?: []);
}

// ── Kabid list untuk pengaturan ──────────────────────────────
function get_kabid_list(): void {
    if (!Auth::is('hrd','superadmin')) Response::forbidden();
    $kabids = DB::table('users')
        ->where('role', 'kabid')->where('is_active', 1)->orderBy('nama')->get();
    foreach ($kabids as &$k) {
        $unitIds = array_column(
            DB::query("SELECT unit_id FROM kabid_unit_mapping WHERE kabid_id = ?", [$k['id']]) ?: [],
            'unit_id'
        );
        $k['unit_ids'] = $unitIds;
        unset($k['password'], $k['face_descriptor']);
    }
    unset($k);
    Response::success($kabids);
}

// ── Save mapping kabid → units ────────────────────────────────
function post_save_kabid_mapping(): void {
    if (!Auth::is('hrd','superadmin')) Response::forbidden();
    $data    = Request::json();
    $kabidId = (int)($data['kabid_id'] ?? 0);
    $unitIds = $data['unit_ids'] ?? [];
    if (!$kabidId) Response::error('kabid_id wajib');

    // Hapus mapping lama
    DB::query("DELETE FROM kabid_unit_mapping WHERE kabid_id = ?", [$kabidId]);
    // Insert baru
    foreach ($unitIds as $uid) {
        $uid = (int)$uid;
        if ($uid) {
            DB::query(
                "INSERT INTO kabid_unit_mapping (kabid_id, unit_id) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE kabid_id = ?",
                [$kabidId, $uid, $kabidId]
            );
        }
    }
    logActivity(Auth::id(), 'Update Mapping Kabid', 'tukar_jadwal', "Kabid #{$kabidId}");
    Response::success(null, 'Mapping kabid berhasil disimpan');
}