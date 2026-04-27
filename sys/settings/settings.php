<?php
// sys/settings/settings.php

function get_index(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $setting = DB::table('global_settings')->first();
    Response::success($setting ?? []);
}

// Return IP client — dipakai admin untuk whitelist kiosk
function get_my_ip(): void {
    $ip = '0.0.0.0';
    foreach (['HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            $candidate = trim(explode(',', $_SERVER[$key])[0]);
            if (filter_var($candidate, FILTER_VALIDATE_IP)) { $ip = $candidate; break; }
        }
    }
    Response::success(['ip' => $ip]);
}

function post_update(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data = Request::json();
    $isSuperadmin = Auth::is('superadmin');

    // Superadmin: semua field
    // HRD: hanya field umum + wa (tidak boleh ubah GPS, kiosk, tema)
    $allowedAll = ['nama_instansi','jam_masuk','jam_pulang','toleransi_menit',
                   'gps_wajib','face_wajib','blink_wajib',
                   'kiosk_ip_whitelist','kiosk_footer_text',
                   'toleransi_telat_menit','min_lembur_menit','max_cuti_tahunan',
                   'max_cuti_melahirkan','min_tukar_hari','max_tukar_bulan','durasi_default_jam','pdf_template','min_lembur_menit',
                   'allow_kabid_tukar', 'require_direktur_approval', 'min_cuti_hari', 'durasi_melahirkan', 'durasi_menikah', 'durasi_menikahkan_anak', 'durasi_khitanan', 'durasi_baptis', 'durasi_keluarga_inti_meninggal', 'durasi_anggota_rumah_meninggal',
                   'tema_kode'];

    $allowedHrd = ['nama_instansi','toleransi_telat_menit','min_lembur_menit',
                   'max_cuti_tahunan','max_cuti_melahirkan',
                   'min_tukar_hari','max_tukar_bulan','durasi_default_jam','pdf_template','min_lembur_menit','allow_kabid_tukar','require_direktur_approval','min_cuti_hari','durasi_melahirkan','durasi_menikah','durasi_menikahkan_anak','durasi_khitanan','durasi_baptis','durasi_keluarga_inti_meninggal','durasi_anggota_rumah_meninggal'];

    $allowed = $isSuperadmin ? $allowedAll : $allowedHrd;

    $upd = [];
    foreach ($allowed as $k) {
        if (array_key_exists($k, $data)) $upd[$k] = $data[$k];
    }

    if (empty($upd)) { Response::success(DB::table('global_settings')->first(), 'Tidak ada perubahan'); return; }

    $exists = DB::table('global_settings')->count();
    if ($exists) DB::table('global_settings')->where('id',1)->update($upd);
    else         DB::table('global_settings')->insert(array_merge(['id'=>1], $upd));

    try { logActivity(Auth::id(), 'Update Pengaturan', 'settings', implode(',', array_keys($upd))); } catch(\Throwable $e) {}
    Response::success(DB::table('global_settings')->first(), 'Pengaturan disimpan');
}

// ── CRUD Lokasi Absensi ───────────────────────────────────────
function get_lokasi(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $list = DB::table('lokasi_absensi')->orderBy('nama')->get();
    Response::success($list);
}

function post_store_lokasi(): void {
    if (!Auth::is('superadmin')) Response::forbidden();
    $data = Request::json();
    if (empty($data['nama']) || empty($data['lat']) || empty($data['lng']))
        Response::error('Nama, lat, dan lng wajib');

    $id = DB::table('lokasi_absensi')->insert([
        'nama'         => trim($data['nama']),
        'lat'          => (float)$data['lat'],
        'lng'          => (float)$data['lng'],
        'radius_meter' => (int)($data['radius_meter'] ?? 100),
        'keterangan'   => $data['keterangan'] ?? null,
        'is_active'    => 1,
    ]);
    try { logActivity(Auth::id(), 'Tambah Lokasi Absensi', 'settings', $data['nama']); } catch(\Throwable $e) {}
    Response::success(['id'=>$id], 'Lokasi berhasil ditambahkan');
}

function post_update_lokasi(): void {
    if (!Auth::is('superadmin')) Response::forbidden();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);
    if (!$id) Response::error('ID wajib');

    DB::table('lokasi_absensi')->where('id',$id)->update([
        'nama'         => trim($data['nama']),
        'lat'          => (float)$data['lat'],
        'lng'          => (float)$data['lng'],
        'radius_meter' => (int)($data['radius_meter'] ?? 100),
        'keterangan'   => $data['keterangan'] ?? null,
        'is_active'    => (int)($data['is_active'] ?? 1),
    ]);
    try { logActivity(Auth::id(), 'Update Lokasi Absensi', 'settings', "ID #{$id}"); } catch(\Throwable $e) {}
    Response::success(null, 'Lokasi diperbarui');
}

function post_delete_lokasi(): void {
    if (!Auth::is('superadmin')) Response::forbidden();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);
    if (!$id) Response::error('ID wajib');
    DB::table('lokasi_absensi')->where('id',$id)->delete();
    try { logActivity(Auth::id(), 'Hapus Lokasi Absensi', 'settings', "ID #{$id}"); } catch(\Throwable $e) {}
    Response::success(null, 'Lokasi dihapus');
}