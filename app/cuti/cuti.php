<?php
// app/cuti/cuti.php

function get_index(): void {
    $u    = Auth::user();
    $page = (int)Request::get('page', 1);
    $tahun = (int)Request::get('tahun', date('Y'));

    $q = DB::table('cuti');

    if ($u['role'] === 'karyawan') {
        // Lihat cuti sendiri + cuti yang memilihku sebagai pengganti
        $q->whereRaw('(user_id = ? OR (pengganti_id = ? AND status_pengganti = ?))',
            [$u['id'], $u['id'], 'menunggu']);

    } elseif ($u['role'] === 'kanit') {
        $showUnit = Request::get('show', '') === 'unit'; // ?show=unit = tampil semua unit
        if ($showUnit && !empty($u['unit_id'])) {
            // Tampilkan semua karyawan di unitnya
            $unitUsers    = DB::table('users')->where('unit_id', (int)$u['unit_id'])->where('is_active', 1)->get();
            $unitUserIds  = array_column($unitUsers, 'id');
            if (!empty($unitUserIds)) {
                $placeholders = implode(',', array_fill(0, count($unitUserIds), '?'));
                $q->whereRaw("user_id IN ($placeholders)", $unitUserIds);
            } else {
                Response::success(['data' => [], 'total' => 0, 'per_page' => 15, 'current_page' => 1]);
                return;
            }
        } else {
            // Default: milik sendiri + yang memilihku sebagai pengganti
            $q->whereRaw('(user_id = ? OR (pengganti_id = ? AND status_pengganti = ?))',
                [$u['id'], $u['id'], 'menunggu']);
        }

    } elseif ($u['role'] === 'kabid') {
        $filterUnitId = (int)Request::get('unit_id', 0);

        // Ambil unit binaan
        $unitIds = array_column(
            DB::query("SELECT unit_id FROM kabid_unit_mapping WHERE kabid_id = ?", [$u['id']]) ?: [],
            'unit_id'
        );

        if ($filterUnitId && in_array($filterUnitId, $unitIds)) {
            // Filter unit tertentu — semua karyawan di unit itu
            $unitUserIds = array_column(
                DB::query("SELECT id FROM users WHERE unit_id = ? AND is_active = 1", [$filterUnitId]) ?: [],
                'id'
            );
            if (empty($unitUserIds)) {
                Response::success(['data' => [], 'total' => 0, 'per_page' => 15, 'current_page' => 1]);
                return;
            }
            $ph = implode(',', array_fill(0, count($unitUserIds), '?'));
            $q->whereRaw("user_id IN ($ph)", $unitUserIds);
        } else {
            // Default: hanya cuti milik sendiri
            $q->where('user_id', $u['id']);
        }

    } elseif ($u['role'] === 'direktur') {
        // Direktur: lihat semua, bisa filter unit
    }
    // hrd, superadmin, direktur: bisa filter per unit
    $filterUnit = (int)Request::get('unit_id', 0);
    $showSelf   = Request::get('show', '') === 'self';
    if ($showSelf && in_array($u['role'], ['hrd','superadmin'])) {
        // HRD lihat riwayat dirinya sendiri
        $q->where('user_id', $u['id']);
    } elseif ($filterUnit && in_array($u['role'], ['hrd','superadmin','direktur'])) {
        $unitUserIds = array_column(
            DB::query("SELECT id FROM users WHERE unit_id = ? AND is_active = 1", [$filterUnit]) ?: [],
            'id'
        );
        if (!empty($unitUserIds)) {
            $ph = implode(',', array_fill(0, count($unitUserIds), '?'));
            $q->whereRaw("user_id IN ($ph)", $unitUserIds);
        }
    }

    $q->whereRaw('YEAR(tgl_mulai) = ?', [$tahun])
      ->orderBy('created_at', 'DESC');

    $result = $q->paginate(15, $page);

    foreach ($result['data'] as &$row) {
        $usr = DB::table('users')->where('id', (int)$row['user_id'])->first();
        $row['nama_karyawan'] = $usr['nama']  ?? '—';
        $row['role_pengaju']  = $usr['role']  ?? 'karyawan';
        if (!empty($row['pengganti_id'])) {
            $pgg = DB::table('users')->where('id', (int)$row['pengganti_id'])->first();
            $row['nama_pengganti'] = $pgg['nama'] ?? '—';
        }
    }
    unset($row);

    Response::success($result);
}

function post_store(): void {
    $u    = Auth::user();
    $data = Request::json();

    if (empty($data['tgl_mulai']) || empty($data['tgl_selesai']) || empty($data['alasan'])) {
        Response::error('Tanggal dan alasan wajib diisi');
    }

    $mulai   = new DateTime($data['tgl_mulai']);
    $selesai = new DateTime($data['tgl_selesai']);
    $hari    = $selesai->diff($mulai)->days + 1;

    if ($hari < 1) Response::error('Tanggal selesai harus setelah tanggal mulai');

    $gs              = DB::table('global_settings')->first();
    $requireDirektur = !empty($gs['require_direktur_approval']);
    $minCutiHari     = (int)($gs['min_cuti_hari'] ?? 0);

    // Validasi H- pengajuan
    if ($minCutiHari > 0) {
        $tglMulai   = new \DateTime($data['tgl_mulai']);
        $tglSkrg    = new \DateTime(date('Y-m-d'));
        $selisih    = (int)$tglSkrg->diff($tglMulai)->format('%r%a');
        if ($selisih < $minCutiHari) {
            Response::error("Pengajuan cuti minimal H-{$minCutiHari} sebelum tanggal mulai. Silakan ajukan lebih awal.");
        }
    }

    // Validasi & kategori
    $kategoriList = ['tahunan','melahirkan','menikah','menikahkan_anak','khitanan','baptis',
                     'keluarga_inti_meninggal','anggota_rumah_meninggal'];
    $kategori = $data['kategori'] ?? 'tahunan';
    if (!in_array($kategori, $kategoriList)) Response::error('Kategori cuti tidak valid');

    // Validasi saldo hanya untuk cuti tahunan
    if ($kategori === 'tahunan') {
        $maxTahunan = (int)($gs['max_cuti_tahunan'] ?? 12);
        $saldoNow   = DB::table('saldo_cuti')
            ->where('user_id', $u['id'])
            ->whereRaw('tahun = ?', [date('Y')])
            ->whereRaw("kategori = ?", ['tahunan'])
            ->first();
        $sisaSaldo = $saldoNow ? (int)$saldoNow['sisa'] : $maxTahunan;
        if ($hari > $sisaSaldo) {
            Response::error("Saldo cuti tahunanmu tidak cukup. Sisa: {$sisaSaldo} hari, diajukan: {$hari} hari.");
        }
    }

    // Kabid: perlu direktur jika setting ON
    $statusDirektur = null;
    if ($u['role'] === 'kabid' && $requireDirektur) {
        $statusDirektur = 'menunggu';
    }

    // Pengganti (opsional, karyawan/kanit saja)
    $penggantiId     = !empty($data['pengganti_id']) ? (int)$data['pengganti_id'] : null;
    $statusPengganti = 'tidak_perlu';
    if ($penggantiId && in_array($u['role'], ['karyawan','kanit'])) {
        // Validasi pengganti harus se-unit
        $pengganti = DB::table('users')->where('id', $penggantiId)->where('is_active', 1)->first();
        if (!$pengganti || (int)$pengganti['unit_id'] !== (int)($u['unit_id'] ?? 0)) {
            Response::error('Pengganti harus dari unit yang sama.');
        }
        $statusPengganti = 'menunggu';
    } else {
        $penggantiId = null;
    }

    $id = DB::table('cuti')->insert([
        'user_id'          => $u['id'],
        'tgl_mulai'        => $data['tgl_mulai'],
        'tgl_selesai'      => $data['tgl_selesai'],
        'jumlah_hari'      => $hari,
        'kategori'         => $data['kategori'] ?? 'tahunan',
        'alasan'           => $data['alasan'],
        'pengganti_id'     => $penggantiId,
        'status_pengganti' => $statusPengganti,
        'status_kanit'     => 'menunggu',
        'status_direktur'  => $statusDirektur,
    ]);

    $tglInfo = $data['tgl_mulai'] . ' s/d ' . $data['tgl_selesai'] . " ({$hari} hari)";

    // Tentukan approver: direktur (kabid + requireDirektur) atau kanit/HRD
    if ($u['role'] === 'kabid' && $requireDirektur) {
        // Notif ke direktur
        $direkturs = DB::table('users')->where('role', 'direktur')->get() ?: [];
        if (empty($direkturs)) $direkturs = DB::table('users')->whereIn('role', ['hrd','superadmin'])->get() ?: [];
        foreach ($direkturs as $d) {
            kirimNotif((int)$d['id'], '📋 Pengajuan Cuti Kabid',
                "{$u['nama']} (Kabid) mengajukan cuti {$tglInfo}. Perlu persetujuan Direktur.",
                'cuti', $id);
            $cfg = DB::table('wa_settings')->first();
            if ($cfg && $cfg['is_active'] && $cfg['notif_cuti'] && !empty($d['no_hp'])) {
                deferWA($d['no_hp'],
                    "Halo {$d['nama']}, {$u['nama']} (Kabid) mengajukan cuti {$tglInfo}. "
                    . "Silakan buka aplikasi absensi untuk merespon. - RS Emma");
            }
        }
    } elseif ($u['role'] === 'kabid') {
        // Kabid tanpa direktur → langsung ke HRD
        $hrds = DB::table('users')->whereIn('role', ['hrd','superadmin'])->get() ?: [];
        foreach ($hrds as $h) {
            kirimNotif((int)$h['id'], '📋 Pengajuan Cuti Kabid',
                "{$u['nama']} (Kabid) mengajukan cuti {$tglInfo}. Menunggu persetujuan HRD.",
                'cuti', $id);
        }
    } else {
        // Karyawan / kanit biasa → notif ke kanit unit
        if (!empty($u['unit_id'])) {
            $kanits = DB::table('users')
                ->where('unit_id', (int)$u['unit_id'])
                ->whereIn('role', ['kanit','hrd','superadmin'])->get();
            foreach ($kanits as $k) {
                kirimNotif((int)$k['id'], '📋 Pengajuan Cuti Baru',
                    "{$u['nama']} mengajukan cuti {$tglInfo}. Alasan: {$data['alasan']}",
                    'cuti', $id);
            }
            $cfg = DB::table('wa_settings')->first();
            if ($cfg && $cfg['is_active'] && $cfg['notif_cuti']) {
                foreach ($kanits as $k) {
                    if (!empty($k['no_hp'])) {
                        deferWA($k['no_hp'],
                            "Halo {$k['nama']}, {$u['nama']} mengajukan cuti {$tglInfo}. "
                            . "Silakan buka aplikasi absensi untuk merespon. - RS Emma");
                    }
                }
            }
        }
    }

    // Jika ada pengganti → notif ke pengganti dulu
    if ($penggantiId && $statusPengganti === 'menunggu') {
        $pgg = DB::table('users')->where('id', $penggantiId)->first();
        kirimNotif($penggantiId, '🔄 Permintaan Pengganti Cuti',
            "{$u['nama']} memilihmu sebagai pengganti saat cuti {$tglInfo}. Silakan konfirmasi.",
            'cuti', $id);
        $cfgWA = DB::table('wa_settings')->first();
        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_cuti'] && !empty($pgg['no_hp'])) {
            deferWA($pgg['no_hp'],
                "🔄 *Permintaan Pengganti Cuti*

"
                . "Halo {$pgg['nama']}, {$u['nama']} memilihmu sebagai pengganti saat cuti.
"
                . "📅 Periode: {$tglInfo}
"
                . "📝 Alasan cuti: {$data['alasan']}

"
                . "Silakan buka aplikasi absensi untuk menyetujui atau menolak. - RS Emma"
            );
        }
        kirimNotif((int)$u['id'], '📋 Pengajuan Cuti Terkirim',
            "Pengajuan cutimu untuk {$tglInfo} sudah dikirim. Menunggu konfirmasi pengganti.",
            'cuti', $id);
    } else {
        // Tidak ada pengganti → notif ke approver sesuai role
        kirimNotif((int)$u['id'], '📋 Pengajuan Cuti Terkirim',
            "Pengajuan cutimu untuk {$tglInfo} sudah dikirim dan menunggu persetujuan.",
            'cuti', $id);
    }

    Response::success(['id' => $id], 'Pengajuan cuti berhasil dikirim');
}

function post_respon_pengganti(): void {
    $u      = Auth::user();
    $data   = Request::json();
    $id     = (int)($data['cuti_id'] ?? 0);
    $respon = $data['respon'] ?? '';

    if (!in_array($respon, ['disetujui','ditolak'])) Response::error('Respon tidak valid');

    $cuti    = DB::table('cuti')->where('id', $id)->first();
    if (!$cuti) Response::error('Pengajuan tidak ditemukan');
    if ((int)$cuti['pengganti_id'] !== (int)$u['id']) Response::forbidden();
    if ($cuti['status_pengganti'] !== 'menunggu') Response::error('Sudah direspon sebelumnya');

    DB::table('cuti')->where('id', $id)->update([
        'status_pengganti'  => $respon,
        'catatan_pengganti' => $data['catatan'] ?? '',
        'tgl_pengganti'     => date('Y-m-d H:i:s'),
    ]);

    $pemohon = DB::table('users')->where('id', (int)$cuti['user_id'])->first();
    $tglInfo = $cuti['tgl_mulai'] . ' s/d ' . $cuti['tgl_selesai'];
    $cfgWA   = DB::table('wa_settings')->first();

    if ($respon === 'disetujui') {
        kirimNotif((int)$cuti['user_id'], '✅ Pengganti Cuti Disetujui',
            "{$u['nama']} bersedia menggantikanmu saat cuti {$tglInfo}. Menunggu persetujuan Kabid.",
            'cuti', $id);
        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_cuti'] && !empty($pemohon['no_hp'])) {
            deferWA($pemohon['no_hp'],
                "✅ *Pengganti Cuti Disetujui*

"
                . "Halo {$pemohon['nama']}, {$u['nama']} bersedia menggantikanmu.
"
                . "📅 Periode: {$tglInfo}
"
                . "⏳ Menunggu persetujuan Kabid. - RS Emma"
            );
        }

        // Routing ke kabid berdasarkan unit pemohon
        $gs             = DB::table('global_settings')->first();
        $requireDir     = !empty($gs['require_direktur_approval']);
        $kabidRow       = !empty($pemohon['unit_id'])
            ? DB::query("SELECT u.* FROM kabid_unit_mapping m JOIN users u ON u.id=m.kabid_id WHERE m.unit_id=?", [$pemohon['unit_id']])
            : [];
        $approvers      = $kabidRow ?: DB::table('users')->whereIn('role',['hrd','superadmin'])->get() ?: [];
        $approverLbl    = $kabidRow ? 'Kabid' : 'HRD';

        foreach ($approvers as $ap) {
            kirimNotif((int)$ap['id'], '📋 Cuti Perlu Persetujuan',
                "{$pemohon['nama']} mengajukan cuti {$tglInfo}. Pengganti sudah setuju. Silakan review.",
                'cuti', $id);
            if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_cuti'] && !empty($ap['no_hp'])) {
                deferWA($ap['no_hp'],
                    "📋 *Cuti Perlu Persetujuan {$approverLbl}*

"
                    . "{$pemohon['nama']} mengajukan cuti {$tglInfo}.
"
                    . "✅ Pengganti ({$u['nama']}) sudah menyetujui.
"
                    . "Silakan buka aplikasi absensi untuk merespon. - RS Emma"
                );
            }
        }
    } else {
        // Pengganti tolak → notif ke pemohon untuk pilih pengganti lain atau lanjut tanpa pengganti
        kirimNotif((int)$cuti['user_id'], '❌ Pengganti Menolak',
            "{$u['nama']} menolak menjadi pengganti cutimu {$tglInfo}."
            . ($data['catatan'] ? " Alasan: {$data['catatan']}" : '')
            . " Kamu bisa pilih pengganti lain.",
            'cuti', $id);
        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_cuti'] && !empty($pemohon['no_hp'])) {
            deferWA($pemohon['no_hp'],
                "❌ *Pengganti Menolak*

"
                . "Halo {$pemohon['nama']}, {$u['nama']} menolak menjadi penggantimu.
"
                . ($data['catatan'] ? "📝 Alasan: {$data['catatan']}
" : '')
                . "Silakan buka aplikasi untuk memilih pengganti lain. - RS Emma"
            );
        }
    }

    Response::success(null, $respon === 'disetujui' ? 'Kamu menyetujui menjadi pengganti' : 'Kamu menolak menjadi pengganti');
}

// ── Respon Direktur untuk cuti kabid ──────────────
function post_respon_direktur(): void {
    $u      = Auth::user();
    $data   = Request::json();
    $id     = (int)($data['cuti_id'] ?? 0);
    $respon = $data['respon'] ?? '';

    if (!in_array($respon, ['disetujui','ditolak'])) Response::error('Respon tidak valid');
    if (!in_array($u['role'], ['direktur','hrd','superadmin'])) Response::forbidden();

    $cuti = DB::table('cuti')->where('id', $id)->first();
    if (!$cuti) Response::error('Pengajuan tidak ditemukan');
    if (($cuti['status_direktur'] ?? null) === null)       Response::error('Pengajuan ini tidak memerlukan persetujuan Direktur');
    if (($cuti['status_direktur'] ?? null) !== 'menunggu') Response::error('Sudah direspon sebelumnya');

    DB::table('cuti')->where('id', $id)->update([
        'status_direktur'  => $respon,
        'catatan_direktur' => $data['catatan'] ?? '',
        'tgl_direktur'     => date('Y-m-d H:i:s'),
    ]);

    $pengaju = DB::table('users')->where('id', (int)$cuti['user_id'])->first();
    $cfgWA   = DB::table('wa_settings')->first();
    $tglInfo = $cuti['tgl_mulai'] . ' s/d ' . $cuti['tgl_selesai'];

    if ($respon === 'disetujui') {
        $hrds = DB::table('users')->whereIn('role', ['hrd','superadmin'])->get() ?: [];
        kirimNotif((int)$cuti['user_id'], '✅ Cuti Disetujui Direktur',
            "{$u['nama']} (Direktur) menyetujui cutimu. Menunggu finalisasi HRD.", 'cuti', $id);
        foreach ($hrds as $h) {
            kirimNotif((int)$h['id'], '🔄 Cuti Kabid — Perlu Final Approve HRD',
                "Direktur menyetujui cuti {$pengaju['nama']}. Silakan finalisasi.", 'cuti', $id);
            if ($cfgWA && $cfgWA['is_active'] && !empty($h['no_hp'])) {
                deferWA($h['no_hp'],
                    "Direktur menyetujui cuti {$pengaju['nama']} ({$tglInfo}). "
                    . "Silakan finalisasi di aplikasi. - RS Emma");
            }
        }
        if ($cfgWA && $cfgWA['is_active'] && !empty($pengaju['no_hp'])) {
            deferWA($pengaju['no_hp'],
                "✅ Halo {$pengaju['nama']}, {$u['nama']} menyetujui cutimu ({$tglInfo}). "
                . "Menunggu finalisasi HRD. - RS Emma");
        }
    } else {
        kirimNotif((int)$cuti['user_id'], '❌ Cuti Ditolak Direktur',
            "{$u['nama']} menolak cutimu." . ($data['catatan'] ? " Alasan: {$data['catatan']}" : ''),
            'cuti', $id);
        if ($cfgWA && $cfgWA['is_active'] && !empty($pengaju['no_hp'])) {
            $p  = "❌ Halo {$pengaju['nama']}, {$u['nama']} menolak cutimu ({$tglInfo}).";
            if ($data['catatan']) $p .= " Alasan: {$data['catatan']}.";
            deferWA($pengaju['no_hp'], $p . " - RS Emma");
        }
    }

    Response::success(null, $respon === 'disetujui' ? 'Disetujui, menunggu HRD' : 'Ditolak');
}

function post_respon_kanit(): void {
    $u    = Auth::user();
    $data = Request::json();
    $id   = (int)($data['cuti_id'] ?? 0);
    $respon = $data['respon'] ?? '';

    if (!in_array($respon, ['disetujui','ditolak'])) Response::error('Respon tidak valid');

    $cuti    = DB::table('cuti')->where('id', $id)->first();
    if (!$cuti) Response::error('Pengajuan tidak ditemukan');
    $pengaju = DB::table('users')->where('id', (int)$cuti['user_id'])->first();

    // Kabid pengaju → HRD approve (setelah direktur jika ON)
    if ($pengaju && $pengaju['role'] === 'kabid') {
        if (!in_array($u['role'], ['hrd','superadmin'])) Response::forbidden();
        if (($cuti['status_direktur'] ?? null) === 'menunggu') {
            Response::error('Menunggu persetujuan Direktur terlebih dahulu.');
        }
        if (($cuti['status_direktur'] ?? null) === 'ditolak') {
            Response::error('Pengajuan ini sudah ditolak oleh Direktur.');
        }
    } elseif ($u['role'] === 'kanit') {
        if (empty($u['unit_id'])) Response::forbidden();
        if (!$pengaju || (int)$pengaju['unit_id'] !== (int)$u['unit_id']) Response::forbidden();
    } elseif (!in_array($u['role'], ['hrd','superadmin'])) {
        Response::forbidden();
    }

    DB::table('cuti')->where('id', $id)->update([
        'status_kanit'  => $respon,
        'catatan_kanit' => $data['catatan'] ?? '',
        'approved_by'   => $u['id'],
        'approved_at'   => date('Y-m-d H:i:s'),
    ]);

    $tglInfo = $cuti['tgl_mulai'] . ' s/d ' . $cuti['tgl_selesai'];
    $catatan = $data['catatan'] ?? '';

    if ($respon === 'disetujui') {
        $kategori = $cuti['kategori'] ?? 'tahunan';
        if ($kategori === 'tahunan') {
            // Kurangi saldo tahunan sesuai jumlah hari
            $saldo = DB::table('saldo_cuti')
                ->where('user_id', (int)$cuti['user_id'])
                ->whereRaw('tahun = ?', [date('Y')])
                ->whereRaw("kategori = ?", ['tahunan'])
                ->first();
            if ($saldo) {
                $newTerpakai = (int)$saldo['terpakai'] + (int)$cuti['jumlah_hari'];
                DB::table('saldo_cuti')->where('id', (int)$saldo['id'])->update([
                    'terpakai' => $newTerpakai,
                    'sisa'     => max(0, (int)$saldo['total_hari'] - $newTerpakai),
                ]);
            }
        } elseif ($kategori === 'melahirkan') {
            // Cuti melahirkan → saldo tahunan tahun ini hangus (sisa = 0)
            $saldo = DB::table('saldo_cuti')
                ->where('user_id', (int)$cuti['user_id'])
                ->whereRaw('tahun = ?', [date('Y')])
                ->whereRaw("kategori = ?", ['tahunan'])
                ->first();
            if ($saldo) {
                DB::table('saldo_cuti')->where('id', (int)$saldo['id'])->update([
                    'terpakai' => (int)$saldo['total_hari'],
                    'sisa'     => 0,
                ]);
            }
        }
        // Kategori lain (menikah, khitanan, baptis, dll) tidak mengurangi saldo tahunan
        kirimNotif((int)$cuti['user_id'], '✅ Cuti Disetujui',
            "Pengajuan cutimu tanggal {$tglInfo} telah disetujui oleh {$u['nama']}.", 'cuti', $id);
        $cfg = DB::table('wa_settings')->first();
        if ($cfg && $cfg['is_active'] && $cfg['notif_izin'] && $pengaju && !empty($pengaju['no_hp'])) {
            deferWA($pengaju['no_hp'],
                "Halo {$pengaju['nama']}, cutimu tanggal {$tglInfo} *disetujui* oleh {$u['nama']}. "
                . "Selamat beristirahat! - RS Emma");
        }
    } else {
        kirimNotif((int)$cuti['user_id'], '❌ Cuti Ditolak',
            "Pengajuan cutimu tanggal {$tglInfo} ditolak oleh {$u['nama']}."
            . ($catatan ? " Alasan: {$catatan}" : ''), 'cuti', $id);
        $cfg = DB::table('wa_settings')->first();
        if ($cfg && $cfg['is_active'] && $cfg['notif_izin'] && $pengaju && !empty($pengaju['no_hp'])) {
            deferWA($pengaju['no_hp'],
                "Halo {$pengaju['nama']}, cutimu tanggal {$tglInfo} *ditolak* oleh {$u['nama']}."
                . ($catatan ? " Alasan: {$catatan}" : '') . " - RS Emma");
        }
    }

    Response::success(null, "Cuti berhasil $respon");
}

// ── Ambil daftar calon pengganti (se-unit, aktif, bukan diri sendiri) ──
function get_pengganti(): void {
    $u = Auth::user();
    if (empty($u['unit_id'])) { Response::success([]); return; }

    $list = DB::table('users')
        ->where('unit_id', (int)$u['unit_id'])
        ->where('is_active', 1)
        ->whereRaw('id != ?', [$u['id']])
        ->whereIn('role', ['karyawan','kanit','kabid'])
        ->orderBy('nama')
        ->get();

    Response::success($list ?: []);
}

// ── Ganti pengganti setelah ditolak ──────────────────────────
function post_ganti_pengganti(): void {
    $u    = Auth::user();
    $data = Request::json();
    $id   = (int)($data['cuti_id'] ?? 0);
    $newPggId = (int)($data['pengganti_id'] ?? 0);

    $cuti = DB::table('cuti')->where('id', $id)->where('user_id', $u['id'])->first();
    if (!$cuti) Response::error('Pengajuan tidak ditemukan');
    if ($cuti['status_pengganti'] !== 'ditolak') Response::error('Pengganti hanya bisa diganti jika sebelumnya ditolak');
    if ($cuti['status_kanit'] !== 'menunggu') Response::error('Cuti sudah diproses');

    if ($newPggId) {
        $pgg = DB::table('users')->where('id', $newPggId)->where('is_active',1)->first();
        if (!$pgg || (int)$pgg['unit_id'] !== (int)($u['unit_id']??0))
            Response::error('Pengganti harus dari unit yang sama');

        DB::table('cuti')->where('id', $id)->update([
            'pengganti_id'    => $newPggId,
            'status_pengganti'=> 'menunggu',
            'catatan_pengganti'=> null,
            'tgl_pengganti'   => null,
        ]);

        $tglInfo = $cuti['tgl_mulai'] . ' s/d ' . $cuti['tgl_selesai'];
        kirimNotif($newPggId, '🔄 Permintaan Pengganti Cuti',
            "{$u['nama']} memilihmu sebagai pengganti saat cuti {$tglInfo}.",
            'cuti', $id);
        $cfgWA = DB::table('wa_settings')->first();
        if ($cfgWA && $cfgWA['is_active'] && $cfgWA['notif_cuti'] && !empty($pgg['no_hp'])) {
            deferWA($pgg['no_hp'],
                "🔄 *Permintaan Pengganti Cuti*\n\n"
                . "Halo {$pgg['nama']}, {$u['nama']} memilihmu sebagai pengganti saat cuti.\n"
                . "📅 {$tglInfo}\n\nSilakan buka aplikasi absensi. - RS Emma"
            );
        }
        Response::success(null, 'Pengganti baru berhasil dipilih, menunggu konfirmasi');
    } else {
        // Lanjut tanpa pengganti
        DB::table('cuti')->where('id', $id)->update(['status_pengganti' => 'tidak_perlu', 'pengganti_id' => null]);
        // Notif ke kabid langsung
        $pemohon = DB::table('users')->where('id', $u['id'])->first();
        $tglInfo = $cuti['tgl_mulai'] . ' s/d ' . $cuti['tgl_selesai'];
        $kabidRow = !empty($u['unit_id'])
            ? DB::query("SELECT u.* FROM kabid_unit_mapping m JOIN users u ON u.id=m.kabid_id WHERE m.unit_id=?", [$u['unit_id']])
            : [];
        $approvers = $kabidRow ?: DB::table('users')->whereIn('role',['hrd','superadmin'])->get() ?: [];
        foreach ($approvers as $ap) {
            kirimNotif((int)$ap['id'], '📋 Cuti Perlu Persetujuan',
                "{$u['nama']} mengajukan cuti {$tglInfo} tanpa pengganti. Silakan review.", 'cuti', $id);
        }
        Response::success(null, 'Melanjutkan tanpa pengganti');
    }
}

// ── Durasi default per kategori dari settings ────────────────
function get_durasi_kategori(): void {
    Auth::guard();
    $gs = DB::table('global_settings')->first() ?: [];
    Response::success([
        'tahunan'                   => (int)($gs['max_cuti_tahunan']               ?? 12),
        'melahirkan'                => (int)($gs['durasi_melahirkan']              ?? 90),
        'menikah'                   => (int)($gs['durasi_menikah']                 ?? 3),
        'menikahkan_anak'           => (int)($gs['durasi_menikahkan_anak']         ?? 2),
        'khitanan'                  => (int)($gs['durasi_khitanan']                ?? 2),
        'baptis'                    => (int)($gs['durasi_baptis']                  ?? 2),
        'keluarga_inti_meninggal'   => (int)($gs['durasi_keluarga_inti_meninggal'] ?? 2),
        'anggota_rumah_meninggal'   => (int)($gs['durasi_anggota_rumah_meninggal'] ?? 1),
    ]);
}

function get_saldo(): void {
    $u       = Auth::user();
    $setting = DB::table('global_settings')->first();
    $maxTahunan = (int)($setting['max_cuti_tahunan'] ?? 12);
    $tahun   = date('Y');

    $saldoList = DB::table('saldo_cuti')
        ->where('user_id', (int)$u['id'])
        ->whereRaw('tahun = ?', [$tahun])
        ->get();

    foreach ($saldoList as &$s) {
        if ($s['kategori'] === 'tahunan' && (int)$s['total_hari'] !== $maxTahunan) {
            $newSisa = max(0, $maxTahunan - (int)$s['terpakai']);
            DB::table('saldo_cuti')->where('id', (int)$s['id'])->update([
                'total_hari' => $maxTahunan,
                'sisa'       => $newSisa,
            ]);
            $s['total_hari'] = $maxTahunan;
            $s['sisa']       = $newSisa;
        }
    }
    unset($s);

    $hasTahunan = !empty(array_filter($saldoList, fn($s) => $s['kategori'] === 'tahunan'));
    if (!$hasTahunan) {
        $newId = DB::table('saldo_cuti')->insert([
            'user_id'    => (int)$u['id'],
            'tahun'      => (int)$tahun,
            'kategori'   => 'tahunan',
            'total_hari' => $maxTahunan,
            'terpakai'   => 0,
            'sisa'       => $maxTahunan,
        ]);
        $saldoList[] = [
            'id' => $newId, 'user_id' => (int)$u['id'], 'tahun' => (int)$tahun,
            'kategori' => 'tahunan', 'total_hari' => $maxTahunan, 'terpakai' => 0, 'sisa' => $maxTahunan,
        ];
    }

    Response::success($saldoList);
}

function post_batal(): void {
    $u    = Auth::user();
    $data = Request::json();
    $id   = (int)($data['cuti_id'] ?? 0);
    if (!$id) Response::error('ID cuti tidak valid');

    $cuti = DB::table('cuti')->where('id', $id)->where('user_id', $u['id'])->first();
    if (!$cuti) Response::error('Pengajuan tidak ditemukan');
    if ($cuti['status_kanit'] !== 'menunggu') Response::error('Pengajuan sudah diproses, tidak bisa dibatalkan');
    if ($cuti['status_pengganti'] === 'disetujui') Response::error('Pengganti sudah menyetujui, pengajuan tidak bisa dibatalkan');

    DB::table('cuti')->delete($id);

    // Notif ke pengganti jika ada
    if (!empty($cuti['pengganti_id'])) {
        $pemohon = DB::table('users')->where('id', $u['id'])->first();
        kirimNotif((int)$cuti['pengganti_id'], '❌ Pengajuan Cuti Dibatalkan',
            "{$u['nama']} membatalkan pengajuan cuti. Kamu tidak perlu lagi menggantikan.",
            'cuti', $id);
    }

    Response::success(null, 'Pengajuan cuti dibatalkan');
}
