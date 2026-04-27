<?php
// app/lembur/lembur.php

function get_index(): void {
    Auth::guard();
    $u    = Auth::user();
    $page = (int)Request::get('page', 1);
    $tahun = (int)Request::get('tahun', date('Y'));

    $q = DB::table('lembur')->whereRaw('YEAR(tgl_lembur) = ?', [$tahun]);

    if (in_array($u['role'], ['hrd','superadmin'])) {
        // lihat semua
    } elseif ($u['role'] === 'kanit') {
        $q->whereRaw('user_id IN (SELECT id FROM users WHERE unit_id = ? AND is_active = 1)', [$u['unit_id']]);
    } else {
        $q->where('user_id', $u['id']);
    }

    $result = $q->orderBy('tgl_lembur','DESC')->paginate(15, $page);
    foreach ($result['data'] as &$row) {
        $usr = DB::table('users')->where('id',(int)$row['user_id'])->first();
        $row['nama_karyawan'] = $usr['nama'] ?? '—';
    }
    Response::success($result);
}

function post_store(): void {
    Auth::guard();
    $u    = Auth::user();
    $data = Request::json();

    if (empty($data['tgl_lembur'])) Response::error('Tanggal lembur wajib diisi');
    if (empty($data['jam_mulai']))  Response::error('Jam mulai wajib diisi');
    if (empty($data['jam_selesai'])) Response::error('Jam selesai wajib diisi');

    $mulai   = strtotime($data['tgl_lembur'] . ' ' . $data['jam_mulai']);
    $selesai = strtotime($data['tgl_lembur'] . ' ' . $data['jam_selesai']);
    $durasi  = (int)round(($selesai - $mulai) / 60);
    if ($durasi <= 0) Response::error('Jam selesai harus setelah jam mulai');

    $id = DB::table('lembur')->insert([
        'user_id'      => $u['id'],
        'tgl_lembur'   => $data['tgl_lembur'],
        'jam_mulai'    => $data['jam_mulai'],
        'jam_selesai'  => $data['jam_selesai'],
        'durasi_menit' => $durasi,
        'alasan'       => $data['alasan'] ?? '',
        'status'       => 'menunggu',
    ]);

    // Notif ke kanit
    if (!empty($u['unit_id'])) {
        $kanits = DB::table('users')->where('unit_id',(int)$u['unit_id'])->where('role','kanit')->get() ?: [];
        foreach ($kanits as $k) {
            kirimNotif((int)$k['id'], '📋 Pengajuan Lembur Baru',
                "{$u['nama']} mengajukan lembur tanggal {$data['tgl_lembur']}.",
                'lembur', $id);
        }
    }

    Response::success(['id' => $id], 'Pengajuan lembur berhasil dikirim');
}

function post_respon(): void {
    if (!Auth::is('kanit','hrd','superadmin')) Response::forbidden();
    $u    = Auth::user();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);
    $respon = $data['respon'] ?? '';

    if (!in_array($respon, ['disetujui','ditolak'])) Response::error('Respon tidak valid');

    $lembur = DB::table('lembur')->where('id', $id)->first();
    if (!$lembur) Response::error('Pengajuan tidak ditemukan');

    DB::table('lembur')->where('id', $id)->update([
        'status'        => $respon,
        'catatan_kanit' => $data['catatan'] ?? '',
        'approved_by'   => $u['id'],
        'approved_at'   => date('Y-m-d H:i:s'),
    ]);

    $pengaju = DB::table('users')->where('id',(int)$lembur['user_id'])->first();
    $icon    = $respon === 'disetujui' ? '✅' : '❌';
    kirimNotif((int)$lembur['user_id'], "$icon Lembur " . ucfirst($respon),
        "Lembur kamu tanggal {$lembur['tgl_lembur']} telah {$respon} oleh {$u['nama']}.",
        'lembur', $id);

    Response::success(null, 'Respon lembur berhasil');
}

function post_batal(): void {
    Auth::guard();
    $u    = Auth::user();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);

    $lembur = DB::table('lembur')->where('id',$id)->where('user_id',$u['id'])->first();
    if (!$lembur) Response::error('Pengajuan tidak ditemukan');
    if ($lembur['status'] !== 'menunggu') Response::error('Tidak bisa dibatalkan');

    DB::table('lembur')->delete($id);
    Response::success(null, 'Pengajuan lembur dibatalkan');
}
