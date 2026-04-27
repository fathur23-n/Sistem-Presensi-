<?php
// app/jadwal/jadwal.php

function get_index(): void {
    $user   = Auth::user();
    $bulan  = (int)Request::get('bulan', date('n'));
    $tahun  = (int)Request::get('tahun', date('Y'));
    $userId = Auth::is('karyawan') ? (int)$user['id'] : (int)Request::get('user_id', $user['id']);

    $jadwal = DB::table('jadwal_karyawan')
        ->whereRaw('user_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?', [$userId, $bulan, $tahun])
        ->orderBy('tanggal')
        ->get();

    // Enrich jam_kerja — coba jam_kerja dulu, fallback jam_jaga
    foreach ($jadwal as &$j) {
        if ($j['jam_kerja_id']) {
            $jk = DB::table('jam_kerja')->where('id', (int)$j['jam_kerja_id'])->first();
            if (!$jk) {
                $jk = DB::table('jam_jaga')->where('no_id', (int)$j['jam_kerja_id'])->first();
            }
            $j['shift_nama']  = $jk['shift']      ?? $j['shift'];
            $j['jam_masuk']   = $jk['jam_masuk']  ?? $j['jam_masuk'];
            $j['jam_pulang']  = $jk['jam_pulang'] ?? $j['jam_pulang'];
        }
    }
    unset($j);

    Response::success($jadwal);
}

function get_jam_kerja(): void {
    $userId = (int)Request::get('user_id', 0);

    if ($userId) {
        $user   = DB::table('users')->where('id', $userId)->first();
        $unitId = $user['unit_id'] ?? null;

        if ($unitId) {
            $unit = DB::table('units')->where('id', (int)$unitId)->first();
            $kode = $unit['kode'] ?? null;

            if ($kode) {
                // Ambil dari jam_jaga sesuai dep_id — deduplicate by shift+jam_masuk+jam_pulang
                $raw = DB::query(
                    "SELECT MIN(no_id) AS id, shift, jam_masuk, jam_pulang, dep_id, 1 AS is_active
                     FROM jam_jaga
                     WHERE dep_id = ?
                     GROUP BY shift, jam_masuk, jam_pulang
                     ORDER BY jam_masuk",
                    [$kode]
                );

                if (!empty($raw)) {
                    Response::success($raw);
                    return;
                }

                // Unit ada tapi tidak punya jam_jaga — kirim flag no_jam_jaga
                Response::json([
                    'status'      => 'success',
                    'data'        => [],
                    'no_jam_jaga' => true,
                    'message'     => "Unit {$unit['nama']} belum memiliki jam kerja departemen",
                ]);
                return;
            }
        }
    }

    // Fallback: jam_kerja umum
    $list = DB::table('jam_kerja')->where('is_active', 1)->orderBy('shift')->get();
    Response::success($list ?: []);
}

function get_units(): void {
    if (!Auth::is('kanit','hrd','superadmin','kabid','direktur')) Response::forbidden();
    $user = Auth::user();

    // Kanit hanya lihat unit sendiri
    if ($user['role'] === 'kanit') {
        if (empty($user['unit_id'])) { Response::success([]); return; }
        $unit = DB::table('units')->where('id', (int)$user['unit_id'])->first();
        if (!$unit || empty($unit['kode'])) { Response::success([]); return; }
        $list = DB::query("SELECT dep_id AS kode, nama FROM departemen WHERE dep_id = ? ORDER BY nama", [$unit['kode']]);
        Response::success($list ?: []);
        return;
    }

    // HRD, superadmin, kabid, direktur — lihat semua departemen
    $list = DB::query("SELECT dep_id AS kode, nama FROM departemen ORDER BY nama");
    Response::success($list ?: []);
}

function get_karyawan_unit(): void {
    if (!Auth::is('kanit','hrd','superadmin')) Response::forbidden();
    $user = Auth::user();
    // unit_id bisa berupa integer ID atau kode dep_id (string)
    $unitParam = Request::get('unit_id', '');

    // Paksa unit untuk kanit
    if ($user['role'] === 'kanit' && !empty($user['unit_id'])) {
        $unitId = (int)$user['unit_id'];
    } else {
        // Coba cari unit dari kode dep_id dulu
        $unitId = 0;
        if ($unitParam !== '' && !is_numeric($unitParam)) {
            // Kode string (dep_id) — cari di tabel units
            $unit = DB::table('units')->where('kode', $unitParam)->first();
            if ($unit) $unitId = (int)$unit['id'];
        } elseif (is_numeric($unitParam) && (int)$unitParam > 0) {
            $unitId = (int)$unitParam;
        }
    }
    
    // PERBAIKAN: Gunakan whereIn agar 'karyawan' dan 'kanit' ikut terpanggil
    $q = DB::table('users')
        ->where('is_active', 1)
        ->whereIn('role', ['karyawan', 'kanit', 'kabid', 'direktur', 'hrd', 'superadmin']);
        
    if ($unitId) $q->where('unit_id', $unitId);
    
    $list = $q->orderBy('nama')->get();
    foreach ($list as &$u) {
        $unit = $u['unit_id'] ? DB::table('units')->where('id',(int)$u['unit_id'])->first() : null;
        $u['nama_unit'] = $unit['nama'] ?? '—';
        unset($u['password'],$u['face_descriptor']);
    }
    unset($u);
    Response::success($list);
}

function post_store(): void {
    if (!Auth::is('kanit','hrd','superadmin')) Response::forbidden();
    $data = Request::json();

    $userId        = (int)($data['user_id']     ?? 0);
    $tanggal       = $data['tanggal']    ?? '';
    $rawJamKerjaId = (int)($data['jam_kerja_id'] ?? 0);
    $isLibur       = (int)($data['is_libur']    ?? 0);

    if (!$userId || !$tanggal) Response::error('user_id dan tanggal wajib');

    // Max 3 shift per hari
    $count = DB::table('jadwal_karyawan')
        ->where('user_id', $userId)->where('tanggal', $tanggal)
        ->where('is_libur', 0)->count();
    if ($count >= 3) Response::error('Maksimal 3 shift per hari');

    // Cek duplikat — berdasarkan jam_kerja_id atau nama shift
    if ($rawJamKerjaId) {
        $dup = DB::table('jadwal_karyawan')
            ->where('user_id', $userId)->where('tanggal', $tanggal)
            ->where('jam_kerja_id', $rawJamKerjaId)->count();
        if ($dup) Response::error('Shift ini sudah terdaftar untuk tanggal tersebut');
    } elseif (!empty($data['shift'])) {
        // Shift dari jam_jaga (jam_kerja_id = null) — cek berdasarkan nama shift + jam
        $dup = DB::table('jadwal_karyawan')
            ->where('user_id', $userId)->where('tanggal', $tanggal)
            ->whereRaw('shift = ? AND jam_masuk = ?', [$data['shift'], $data['jam_masuk'] ?? ''])
            ->count();
        if ($dup) Response::error('Shift ini sudah terdaftar untuk tanggal tersebut');
    }

    // Cari shift info: coba jam_kerja dulu, fallback ke jam_jaga
    $jk         = null;
    $jamKerjaId = null; // default null — jangan paksa FK ke jam_kerja

    if ($rawJamKerjaId) {
        // Cek apakah ada di jam_kerja (tabel kita)
        $jk = DB::table('jam_kerja')->where('id', $rawJamKerjaId)->first();
        if ($jk) {
            $jamKerjaId = $rawJamKerjaId; // valid FK
        } else {
            // Coba jam_jaga (SIMRS) — tidak bisa jadi FK, ambil data shift saja
            $jj = DB::table('jam_jaga')->where('no_id', $rawJamKerjaId)->first();
            if ($jj) $jk = ['shift' => $jj['shift'], 'jam_masuk' => $jj['jam_masuk'], 'jam_pulang' => $jj['jam_pulang']];
        }
    }

    $id = DB::table('jadwal_karyawan')->insert([
        'user_id'      => $userId,
        'jam_kerja_id' => $jamKerjaId, // NULL jika dari jam_jaga
        'tanggal'      => $tanggal,
        'shift'        => $jk['shift']      ?? ($data['shift'] ?? null),
        'jam_masuk'    => $jk['jam_masuk']  ?? ($data['jam_masuk'] ?? '07:00:00'),
        'jam_pulang'   => $jk['jam_pulang'] ?? ($data['jam_pulang'] ?? '14:00:00'),
        'is_libur'     => $isLibur,
        'keterangan'   => $data['keterangan'] ?? null,
    ]);

    Response::success(['id' => $id], 'Jadwal berhasil ditambahkan');
}

// ── Simpan jadwal 1 bulan sekaligus (dari grid UI) ───────────
function post_bulk(): void {
    if (!Auth::is('kanit','hrd','superadmin')) Response::forbidden();
    $data   = Request::json();
    $userId = (int)($data['user_id'] ?? 0);
    $bulan  = (int)($data['bulan']   ?? date('n'));
    $tahun  = (int)($data['tahun']   ?? date('Y'));
    $jadwal = $data['jadwal'] ?? []; // array of {tanggal, slots:[{jam_kerja_id},...]}

    if (!$userId || empty($jadwal)) Response::error('Data tidak lengkap');

    $inserted = 0; $errors = [];

    foreach ($jadwal as $entry) {
        $tgl   = $entry['tanggal'] ?? '';
        $slots = $entry['slots']   ?? [];
        if (!$tgl || empty($slots)) continue;

        // Hapus jadwal lama di tanggal ini untuk user ini
        DB::table('jadwal_karyawan')->where('user_id', $userId)->where('tanggal', $tgl)->delete();

        $slotNum = 0;
        foreach (array_slice($slots, 0, 3) as $slot) {
            $jkId = (int)($slot['jam_kerja_id'] ?? 0);
            if (!$jkId) continue;

            // Coba jam_kerja dulu, fallback ke jam_jaga
            $jk = DB::table('jam_kerja')->where('id', $jkId)->first();
            if (!$jk) {
                $jj = DB::table('jam_jaga')->where('no_id', $jkId)->first();
                if ($jj) $jk = ['shift' => $jj['shift'], 'jam_masuk' => $jj['jam_masuk'], 'jam_pulang' => $jj['jam_pulang']];
            }
            if (!$jk) continue;

            DB::table('jadwal_karyawan')->insert([
                'user_id'      => $userId,
                'jam_kerja_id' => $jkId,
                'tanggal'      => $tgl,
                'shift'        => $jk['shift'],
                'jam_masuk'    => $jk['jam_masuk'],
                'jam_pulang'   => $jk['jam_pulang'],
                'is_libur'     => 0,
            ]);
            $inserted++;
            $slotNum++;
        }
    }
    try { logActivity(Auth::id(), 'Buat Jadwal Bulk', 'jadwal', "User #{$userId}, {$bulan}/{$tahun}, {$inserted} slot"); } catch(\Throwable $e) {}
    Response::success(['inserted' => $inserted], "Jadwal berhasil disimpan ({$inserted} slot)");
}

// ── Copy jadwal dari bulan/user lain ─────────────────────────
function post_copy(): void {
    if (!Auth::is('kanit','hrd','superadmin')) Response::forbidden();
    $data = Request::json();

    $fromUser  = (int)($data['from_user_id'] ?? 0);
    $fromBulan = (int)($data['from_bulan']   ?? 0);
    $fromTahun = (int)($data['from_tahun']   ?? 0);
    $toUser    = (int)($data['to_user_id']   ?? $fromUser);
    $toBulan   = (int)($data['to_bulan']     ?? 0);
    $toTahun   = (int)($data['to_tahun']     ?? 0);
    $overwrite = (bool)($data['overwrite']   ?? false);

    if (!$fromUser || !$fromBulan || !$toBulan) Response::error('Parameter tidak lengkap');

    // Ambil jadwal sumber
    $sumber = DB::table('jadwal_karyawan')
        ->whereRaw('user_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?',
            [$fromUser, $fromBulan, $fromTahun ?: date('Y')])
        ->get();

    if (empty($sumber)) Response::error('Jadwal sumber kosong');

    // Hitung offset hari
    $fromFirst = new DateTime("{$fromTahun}-{$fromBulan}-01");
    $toFirst   = new DateTime("{$toTahun}-{$toBulan}-01");
    $toLastDay = (int)$toFirst->format('t');

    $copied = 0; $skipped = 0;
    foreach ($sumber as $s) {
        $tglSrc  = new DateTime($s['tanggal']);
        $dayNum  = (int)$tglSrc->format('j');
        if ($dayNum > $toLastDay) continue; // bulan tujuan lebih pendek

        $tglDst  = sprintf('%04d-%02d-%02d', $toTahun, $toBulan, $dayNum);

        // Cek existing
        $existing = DB::table('jadwal_karyawan')
            ->where('user_id', $toUser)->where('tanggal', $tglDst)->count();

        if ($existing && !$overwrite) { $skipped++; continue; }
        if ($existing && $overwrite) {
            DB::table('jadwal_karyawan')->where('user_id', $toUser)->where('tanggal', $tglDst)->delete();
        }

        DB::table('jadwal_karyawan')->insert([
            'user_id'      => $toUser,
            'jam_kerja_id' => $s['jam_kerja_id'],
            'tanggal'      => $tglDst,
            'shift'        => $s['shift'],
            'jam_masuk'    => $s['jam_masuk'],
            'jam_pulang'   => $s['jam_pulang'],
            'is_libur'     => $s['is_libur'],
            'catatan'      => $s['catatan'],
        ]);
        $copied++;
    }

    try { logActivity(Auth::id(), 'Copy Jadwal', 'jadwal', "From #{$fromUser} {$fromBulan}/{$fromTahun} → #{$toUser} {$toBulan}/{$toTahun}"); } catch(\Throwable $e) {}
    Response::success(['copied'=>$copied,'skipped'=>$skipped],
        "Berhasil copy {$copied} jadwal" . ($skipped ? ", {$skipped} dilewati" : ''));
}

function post_delete(): void {
    if (!Auth::is('kanit','hrd','superadmin')) Response::forbidden();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);
    if (!$id) Response::error('ID wajib');
    DB::table('jadwal_karyawan')->where('id', $id)->delete();
    Response::success(null, 'Jadwal dihapus');
}

function post_delete_tanggal(): void {
    if (!Auth::is('kanit','hrd','superadmin')) Response::forbidden();
    $data   = Request::json();
    $userId = (int)($data['user_id'] ?? 0);
    $tgl    = $data['tanggal'] ?? '';
    if (!$userId || !$tgl) Response::error('Data tidak lengkap');
    $n = DB::table('jadwal_karyawan')->where('user_id', $userId)->where('tanggal', $tgl)->delete();
    Response::success(['deleted'=>$n], "{$n} jadwal dihapus");
}

// ── CRUD Jam Kerja ────────────────────────────────────────────
function post_store_jam(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data = Request::json();
    if (empty($data['shift']) || empty($data['jam_masuk']) || empty($data['jam_pulang']))
        Response::error('Data tidak lengkap');
    $id = DB::table('jam_kerja')->insert([
        'shift'      => $data['shift'],
        'jam_masuk'  => $data['jam_masuk'],
        'jam_pulang' => $data['jam_pulang'],
        'keterangan' => $data['keterangan'] ?? null,
    ]);
    Response::success(['id'=>$id], 'Jam kerja ditambahkan');
}

function post_update_jam(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);
    DB::table('jam_kerja')->where('id', $id)->update([
        'shift'      => $data['shift'],
        'jam_masuk'  => $data['jam_masuk'],
        'jam_pulang' => $data['jam_pulang'],
        'keterangan' => $data['keterangan'] ?? null,
        'is_active'  => (int)($data['is_active'] ?? 1),
    ]);
    Response::success(null, 'Jam kerja diperbarui');
}

function post_delete_jam(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data = Request::json();
    DB::table('jam_kerja')->where('id', (int)($data['id']??0))->delete();
    Response::success(null, 'Jam kerja dihapus');
}

// ── CRUD Jam Jaga (per departemen) ────────────────────────────
function get_jam_jaga_all(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    // Ambil semua jam_jaga + nama unit
    $list = DB::raw(
        "SELECT jj.no_id AS id, jj.shift, jj.jam_masuk, jj.jam_pulang, jj.dep_id,
                u.nama AS nama_unit, 'jam_jaga' AS sumber
         FROM jam_jaga jj
         LEFT JOIN units u ON u.kode = jj.dep_id
         ORDER BY u.nama, jj.jam_masuk"
    );
    Response::success($list);
}

function post_store_jam_jaga(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data = Request::json();
    if (empty($data['shift']) || empty($data['jam_masuk']) || empty($data['jam_pulang']) || empty($data['dep_id']))
        Response::error('Shift, jam masuk, jam pulang, dan departemen wajib diisi');

    DB::raw(
        "INSERT INTO jam_jaga (shift, jam_masuk, jam_pulang, dep_id) VALUES (?, ?, ?, ?)",
        [$data['shift'], $data['jam_masuk'], $data['jam_pulang'], $data['dep_id']]
    );
    Response::success(null, 'Jam jaga departemen ditambahkan');
}

function post_update_jam_jaga(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);
    if (!$id) Response::error('ID tidak valid');
    DB::raw(
        "UPDATE jam_jaga SET shift=?, jam_masuk=?, jam_pulang=?, dep_id=? WHERE no_id=?",
        [$data['shift'], $data['jam_masuk'], $data['jam_pulang'], $data['dep_id'], $id]
    );
    Response::success(null, 'Jam jaga departemen diperbarui');
}

function post_delete_jam_jaga(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data = Request::json();
    DB::raw("DELETE FROM jam_jaga WHERE no_id=?", [(int)($data['id']??0)]);
    Response::success(null, 'Jam jaga departemen dihapus');
}