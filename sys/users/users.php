<?php
// sys/users/users.php

function _stripSensitive(array &$u): void {
    unset($u['password'], $u['face_descriptor']);
}

function _enrichUser(array &$u): void {
    _stripSensitive($u);
    try {
        $unit = !empty($u['unit_id']) ? DB::table('units')->where('id',(int)$u['unit_id'])->first() : null;
        $u['nama_unit'] = $unit['nama'] ?? null;
    } catch (\Throwable $e) {
        $u['nama_unit'] = null;
    }
}

function get_index(): void {
    if (!Auth::is('superadmin','hrd','kanit')) Response::forbidden();

    $page    = (int)Request::get('page', 1);
    $search  = Request::get('search', '');
    $unitId  = (int)Request::get('unit_id', 0);
    $role    = Request::get('role', '');
    $active  = Request::get('is_active', '');

    $q = DB::table('users');
    if ($search) {
        $hasEmail = DB::hasColumn('users','email');
        if ($hasEmail) {
            $q->whereRaw('(nama LIKE ? OR nip LIKE ? OR email LIKE ?)', ["%$search%","%$search%","%$search%"]);
        } else {
            $q->whereRaw('(nama LIKE ? OR nip LIKE ?)', ["%$search%","%$search%"]);
        }
    }
    if ($unitId)      $q->where('unit_id', $unitId);
    if ($role)        $q->where('role', $role);
    if ($active !== '') $q->where('is_active', (int)$active);
    if (Auth::is('kanit')) {
        $me = Auth::user();
        $q->where('unit_id', (int)$me['unit_id']);
    }

    $result = $q->orderBy('nama')->paginate(20, $page);
    foreach ($result['data'] as &$u) _enrichUser($u);
    unset($u);
    Response::success($result);
}

function get_show(): void {
    if (!Auth::is('superadmin','hrd','kanit')) Response::forbidden();
    $id = (int)Request::get('id');
    $u  = DB::table('users')->where('id',$id)->first();
    if (!$u) Response::notFound();
    _enrichUser($u);
    Response::success($u);
}

function post_store(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data = Request::json();

    if (empty($data['nama']) || empty($data['email']) || empty($data['password']) || empty($data['role']))
        Response::error('Nama, email, password, dan role wajib');

    if (DB::table('users')->where('email', $data['email'])->count())
        Response::error('Email sudah terdaftar');

    if (!empty($data['nip']) && DB::table('users')->where('nip', $data['nip'])->count())
        Response::error('NIP sudah terdaftar');

    if (strlen($data['password']) < 8) Response::error('Password minimal 8 karakter');

    $id = DB::table('users')->insert([
        'nama'          => trim($data['nama']),
        'email'         => strtolower(trim($data['email'])),
        'password'      => password_hash($data['password'], PASSWORD_BCRYPT, ['cost'=>12]),
        'role'          => $data['role'],
        'nip'           => trim($data['nip'] ?? ''),
        'no_hp'         => trim($data['no_hp'] ?? ''),
        'unit_id'       => $data['unit_id'] ? (int)$data['unit_id'] : null,
        'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
        'is_active'     => (int)($data['is_active'] ?? 1),
    ]);

    // Init saldo cuti jika karyawan
    if (($data['role'] ?? '') === 'karyawan') {
        DB::table('saldo_cuti')->insert(['user_id'=>$id,'tahun'=>date('Y'),'kategori'=>'tahunan','total_hari'=>12,'terpakai'=>0,'sisa'=>12]);
    }

    try { logActivity(Auth::id(), 'Buat Akun', 'users', "ID #{$id} — {$data['nama']} ({$data['role']})"); } catch(\Throwable $e) {}
    Response::success(['id'=>$id], 'Akun berhasil dibuat');
}

function post_update(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);
    if (!$id) Response::error('ID wajib');

    // Cek duplikat email (kecuali milik sendiri)
    if (!empty($data['email'])) {
        $exist = DB::table('users')->where('email',$data['email'])->whereRaw('id != ?',[$id])->count();
        if ($exist) Response::error('Email sudah digunakan user lain');
    }

    $allowed = ['nama','email','nip','no_hp','unit_id','jenis_kelamin','role','is_active','alamat','tanggal_lahir'];
    $upd = [];
    foreach ($allowed as $k) {
        if (array_key_exists($k, $data)) $upd[$k] = $data[$k];
    }
    DB::table('users')->where('id',$id)->update($upd);

    try { logActivity(Auth::id(), 'Update Akun', 'users', "ID #{$id}"); } catch(\Throwable $e) {}
    Response::success(null, 'Data berhasil diperbarui');
}

function post_toggle_active(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);
    $val  = (int)($data['is_active'] ?? 0);
    DB::table('users')->where('id',$id)->update(['is_active'=>$val]);
    try { logActivity(Auth::id(), $val?'Aktifkan Akun':'Nonaktifkan Akun', 'users', "ID #{$id}"); } catch(\Throwable $e) {}
    Response::success(null, $val ? 'Akun diaktifkan' : 'Akun dinonaktifkan');
}

function post_ganti_password(): void {
    $data  = Request::json();
    $id    = (int)($data['id'] ?? 0);
    $force = $data['force'] ?? false; // Admin reset

    if ($force && !Auth::is('superadmin','hrd')) Response::forbidden();
    if (!$force && $id !== Auth::id()) Response::forbidden();

    $pass = $data['password'] ?? '';
    if (strlen($pass) < 8) Response::error('Password minimal 8 karakter');

    if (!$force) {
        $u    = DB::table('users')->where('id',(int)Auth::id())->first();
        $old  = $data['password_lama'] ?? '';
        if (!password_verify($old, $u['password'])) Response::error('Password lama salah');
    }

    DB::table('users')->where('id',$id)->update(['password'=>password_hash($pass,PASSWORD_BCRYPT,['cost'=>12])]);
    try { logActivity(Auth::id(), $force?'Reset Password':'Ganti Password', 'users', "ID #{$id}"); } catch(\Throwable $e) {}
    Response::success(null,'Password berhasil diubah');
}

function post_update_profil(): void {
    $data = Request::json();
    $id   = Auth::id();
    DB::table('users')->where('id',$id)->update([
        'nama'    => $data['nama']   ?? '',
        'no_hp'   => $data['no_hp']  ?? '',
        'alamat'  => $data['alamat'] ?? '',
    ]);
    Response::success(null,'Profil diperbarui');
}

function post_save_face(): void {
    $data = Request::json();
    $id   = Auth::id();
    $desc = $data['face_descriptor'] ?? null;

    if (!$desc) Response::error('Data wajah tidak valid');

    // Validasi: harus array 128 float
    $arr = is_string($desc) ? json_decode($desc, true) : $desc;
    if (!is_array($arr) || count($arr) !== 128) Response::error('Descriptor wajah tidak valid (harus 128 nilai)');

    DB::table('users')->where('id', $id)->update([
        'face_descriptor' => json_encode($arr),
        'has_face'        => 1,
    ]);
    try { logActivity($id, 'Daftar Wajah', 'users', "User #{$id}"); } catch(\Throwable $e) {}
    Response::success(null, 'Wajah berhasil didaftarkan');
}

function post_hapus_face(): void {
    $id = Auth::id();
    DB::table('users')->where('id', $id)->update(['face_descriptor' => null, 'has_face' => 0]);
    try { logActivity($id, 'Hapus Wajah', 'users', "User #{$id}"); } catch(\Throwable $e) {}
    Response::success(null, 'Data wajah dihapus');
}

// ── Get roles dari enum DB ────────────────────────
function get_roles(): void {
    $row = DB::query("
        SELECT COLUMN_TYPE FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME   = 'users'
          AND COLUMN_NAME  = 'role'
        LIMIT 1
    ");
    $type = $row[0]['COLUMN_TYPE'] ?? '';
    preg_match_all("/'([^']+)'/", $type, $m);
    $roles = $m[1] ?? ['karyawan','kanit','kabid','direktur','hrd','superadmin'];

    $labels = [
        'karyawan'   => 'Karyawan',
        'kanit'      => 'Kepala Unit',
        'kabid'      => 'Kepala Bidang',
        'direktur'   => 'Direktur',
        'hrd'        => 'HRD',
        'superadmin' => 'Super Admin',
    ];

    $result = [];
    foreach ($roles as $r) {
        $result[] = ['value' => $r, 'label' => $labels[$r] ?? ucfirst($r)];
    }

    Response::success($result);
}
