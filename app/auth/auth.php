<?php
// app/auth/auth.php

function post_login(): void {
    $data  = Request::json();
    $email = trim($data['email'] ?? '');
    $pass  = $data['password'] ?? '';

    if (!$email || !$pass) Response::error('Email dan password wajib diisi');

    $user = DB::table('users')
        ->where('email', $email)
        ->where('is_active', 1)
        ->first();

    if (!$user || !password_verify($pass, $user['password']))
        Response::error('Email atau password salah');

    $remember = !empty($data['remember']);
    Auth::login($user, $remember);
    logActivity($user['id'], 'Login', 'auth', 'Login berhasil dari ' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    Response::success(['role' => $user['role']], 'Login berhasil');
}

function post_logout(): void {
    $u = Auth::user();
    if ($u) logActivity($u['id'], 'Logout', 'auth', '');
    Auth::logout();
    Response::success(null, 'Logout berhasil');
}

function post_change_password(): void {
    $u    = Auth::guard();
    $data = Request::json();
    $user = Auth::user();

    if (empty($data['password_lama']))  Response::error('Password lama wajib diisi');
    if (empty($data['password_baru']))  Response::error('Password baru wajib diisi');
    if (strlen($data['password_baru']) < 6) Response::error('Password minimal 6 karakter');

    $dbUser = DB::table('users')->where('id', $user['id'])->first();
    if (!password_verify($data['password_lama'], $dbUser['password']))
        Response::error('Password lama tidak sesuai');

    DB::table('users')->where('id', $user['id'])->update([
        'password' => password_hash($data['password_baru'], PASSWORD_BCRYPT, ['cost' => 12]),
    ]);

    logActivity($user['id'], 'Ganti Password', 'auth', '');
    Response::success(null, 'Password berhasil diubah');
}

function get_me(): void {
    Auth::guard();
    Response::success(Auth::user());
}
