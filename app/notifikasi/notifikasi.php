<?php
// app/notifikasi/notifikasi.php

function get_index(): void {
    Auth::guard();
    $u    = Auth::user();
    $page = (int)Request::get('page', 1);
    $result = DB::table('notifikasi')
        ->where('user_id', $u['id'])
        ->orderBy('created_at', 'DESC')
        ->paginate(20, $page);
    Response::success($result);
}

function get_unread_count(): void {
    Auth::guard();
    $u   = Auth::user();
    $cnt = DB::table('notifikasi')
        ->where('user_id', $u['id'])
        ->where('is_read', 0)
        ->count();
    Response::success(['count' => $cnt]);
}

function post_read(): void {
    Auth::guard();
    $u    = Auth::user();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);

    if ($id) {
        DB::table('notifikasi')
            ->where('id', $id)
            ->where('user_id', $u['id'])
            ->update(['is_read' => 1]);
    }
    Response::success(null, 'Notifikasi ditandai dibaca');
}

function post_read_all(): void {
    Auth::guard();
    $u = Auth::user();
    DB::table('notifikasi')
        ->where('user_id', $u['id'])
        ->where('is_read', 0)
        ->update(['is_read' => 1]);
    Response::success(null, 'Semua notifikasi ditandai dibaca');
}

function post_delete(): void {
    Auth::guard();
    $u    = Auth::user();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);
    if ($id) {
        DB::table('notifikasi')
            ->where('id', $id)
            ->where('user_id', $u['id'])
            ->delete();
    }
    Response::success(null, 'Notifikasi dihapus');
}
