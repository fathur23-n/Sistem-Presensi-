<?php
// app/laporan/laporan.php

function _laporanFilter(): array {
    $mode    = Request::get('mode',   'bulanan');
    $tahun   = (int)Request::get('tahun',  date('Y'));
    $bulan   = (int)Request::get('bulan',  date('n'));
    $dari    = Request::get('dari',   date('Y-m-01'));
    $sampai  = Request::get('sampai', date('Y-m-t'));
    $unitId  = (int)Request::get('unit_id', 0);

    if ($mode === 'tahunan') {
        $dari   = "{$tahun}-01-01";
        $sampai = "{$tahun}-12-31";
    } elseif ($mode === 'bulanan') {
        $dari   = date('Y-m-01', mktime(0,0,0,$bulan,1,$tahun));
        $sampai = date('Y-m-t',  mktime(0,0,0,$bulan,1,$tahun));
    }
    return compact('mode','tahun','bulan','dari','sampai','unitId');
}

function get_index(): void {
    if (!Auth::is('hrd','superadmin','kanit')) Response::forbidden();
    $f = _laporanFilter();

    $q = "SELECT
              DATE(p.waktu)  AS tanggal,
              p.user_id,
              u.nama, u.nip, u.unit_id,
              un.nama        AS nama_unit,
              MAX(CASE WHEN p.tipe='masuk'   THEN TIME(p.waktu) END) AS jam_masuk,
              MAX(CASE WHEN p.tipe='pulang'  THEN TIME(p.waktu) END) AS jam_pulang,
              MAX(CASE WHEN p.tipe='masuk'   THEN p.status END)      AS status_masuk,
              MAX(CASE WHEN p.tipe='pulang'  THEN p.status END)      AS status_pulang,
              MAX(CASE WHEN p.tipe='masuk'   THEN p.terlambat_menit END) AS terlambat_menit
          FROM presensi p
          JOIN users u ON u.id = p.user_id
          LEFT JOIN units un ON un.id = u.unit_id
          WHERE DATE(p.waktu) BETWEEN ? AND ?";
    $params = [$f['dari'], $f['sampai']];

    if ($f['unitId']) { $q .= " AND u.unit_id = ?"; $params[] = $f['unitId']; }
    if (Auth::is('kanit')) {
        $me = Auth::user();
        $q .= " AND u.unit_id = ?"; $params[] = $me['unit_id'];
    }
    $q .= " GROUP BY DATE(p.waktu), p.user_id ORDER BY tanggal DESC, u.nama";

    $rows = DB::query($q, $params);

    $perUnit = [];
    $perUser = [];
    foreach ($rows as $r) {
        $uid  = $r['unit_id'];
        $usid = $r['user_id'];
        if (!isset($perUnit[$uid]))  $perUnit[$uid]  = ['unit_id'=>$uid,'nama_unit'=>$r['nama_unit']??'—','hadir'=>0,'terlambat'=>0,'pulang_awal'=>0,'absen'=>0];
        if (!isset($perUser[$usid])) $perUser[$usid] = ['nama'=>$r['nama'],'nip'=>$r['nip'],'nama_unit'=>$r['nama_unit']??'—','hadir'=>0,'terlambat'=>0,'pulang_awal'=>0,'absen'=>0,'terlambat_menit'=>0];

        $hadir = !empty($r['jam_masuk']);
        if ($hadir) { $perUnit[$uid]['hadir']++; $perUser[$usid]['hadir']++; }
        if ($r['status_masuk'] === 'terlambat')    { $perUnit[$uid]['terlambat']++;   $perUser[$usid]['terlambat']++; }
        if (empty($r['jam_pulang']) && $hadir)     { $perUnit[$uid]['pulang_awal']++; $perUser[$usid]['pulang_awal']++; }
        if (!$hadir)                               { $perUnit[$uid]['absen']++;       $perUser[$usid]['absen']++; }
        $perUser[$usid]['terlambat_menit'] += (int)($r['terlambat_menit'] ?? 0);
    }

    Response::success([
        'filter'   => $f,
        'summary'  => [
            'hadir'         => array_sum(array_column($perUnit,'hadir')),
            'terlambat'     => array_sum(array_column($perUnit,'terlambat')),
            'absen'         => array_sum(array_column($perUnit,'absen')),
            'total_records' => count($rows),
        ],
        'per_unit' => array_values($perUnit),
        'per_user' => array_values($perUser),
        'detail'   => array_slice($rows, 0, 200),
    ]);
}

function get_units(): void {
    Auth::guard();
    $list = DB::query("SELECT dep_id AS id, dep_id AS kode, nama FROM departemen ORDER BY nama");
    Response::success($list ?: []);
}

function get_evaluasi(): void {
    if (!Auth::is('hrd','superadmin','kanit')) Response::forbidden();
    $page     = (int)Request::get('page', 1);
    $unitId   = (int)Request::get('unit_id', 0);
    $resolved = Request::get('resolved', '');

    $q = DB::table('evaluasi_log')->orderBy('created_at','DESC');
    if ($resolved !== '') $q->where('is_resolved', (int)$resolved);
    if (Auth::is('kanit')) {
        $me = Auth::user();
        $q->whereRaw('user_id IN (SELECT id FROM users WHERE unit_id = ?)', [$me['unit_id']]);
    } elseif ($unitId) {
        $q->whereRaw('user_id IN (SELECT id FROM users WHERE unit_id = ?)', [$unitId]);
    }

    $result = $q->paginate(20, $page);
    foreach ($result['data'] as &$row) {
        $u = DB::table('users')->where('id', (int)$row['user_id'])->first();
        $row['nama_user'] = $u['nama'] ?? '—';
        $row['nama_unit'] = '—';
        if ($u && $u['unit_id']) {
            $un = DB::table('units')->where('id', (int)$u['unit_id'])->first();
            $row['nama_unit'] = $un['nama'] ?? '—';
        }
        if (!empty($row['resolved_by'])) {
            $resolver = DB::table('users')->where('id', (int)$row['resolved_by'])->first();
            $row['nama_resolver'] = $resolver['nama'] ?? '—';
        } else {
            $row['nama_resolver'] = null;
        }
    }
    unset($row);
    Response::success($result);
}

function post_resolve_evaluasi(): void {
    if (!Auth::is('hrd','superadmin','kanit')) Response::forbidden();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);
    if (!$id) Response::error('ID wajib');
    DB::table('evaluasi_log')->where('id', $id)->update([
        'is_resolved' => 1,
        'catatan_hrd' => $data['catatan'] ?? '',
        'resolved_by' => Auth::id(),
        'resolved_at' => date('Y-m-d H:i:s'),
    ]);
    logActivity(Auth::id(), 'Resolve Evaluasi', 'evaluasi', "ID #{$id}");
    Response::success(null, 'Evaluasi diselesaikan');
}

function post_tindak_kanit(): void {
    if (!Auth::is('kanit','hrd','superadmin')) Response::forbidden();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);
    if (!$id) Response::error('ID wajib');
    DB::table('evaluasi_log')->where('id', $id)->update([
        'ditangani_kanit' => 1,
        'catatan_kanit'   => $data['catatan'] ?? '',
        'tgl_kanit'       => date('Y-m-d H:i:s'),
    ]);
    $row  = DB::table('evaluasi_log')->where('id', $id)->first();
    $user = $row ? DB::table('users')->where('id', (int)$row['user_id'])->first() : null;
    $me   = Auth::user();
    if ($user) {
        $hrds = DB::table('users')->whereIn('role', ['hrd','superadmin'])->get();
        foreach ($hrds as $h) {
            kirimNotif((int)$h['id'], 'Evaluasi Ditindaklanjuti Kanit',
                "{$me['nama']} (Kanit) sudah menangani evaluasi {$user['nama']}. Menunggu resolve HRD.",
                'evaluasi', (int)$row['user_id'], 'user');
        }
    }
    logActivity(Auth::id(), 'Tindak Lanjut Evaluasi (Kanit)', 'evaluasi', "ID #{$id}");
    Response::success(null, 'Tindak lanjut dicatat, menunggu resolve HRD');
}

function get_export(): void {
    if (!Auth::is('hrd','superadmin','kanit')) Response::forbidden();
    $f = _laporanFilter();

    $q = "SELECT u.nip, u.nama, un.nama AS unit,
                 DATE_FORMAT(DATE(p.waktu),'%d/%m/%Y') AS tanggal,
                 MAX(CASE WHEN p.tipe='masuk'  THEN TIME_FORMAT(TIME(p.waktu),'%H:%i') END) AS jam_masuk,
                 MAX(CASE WHEN p.tipe='pulang' THEN TIME_FORMAT(TIME(p.waktu),'%H:%i') END) AS jam_pulang,
                 MAX(CASE WHEN p.tipe='masuk'  THEN p.status END) AS status_masuk,
                 MAX(CASE WHEN p.tipe='pulang' THEN p.status END) AS status_pulang,
                 MAX(CASE WHEN p.tipe='masuk'  THEN p.terlambat_menit END) AS terlambat_menit
          FROM presensi p
          JOIN users u ON u.id = p.user_id
          LEFT JOIN units un ON un.id = u.unit_id
          WHERE DATE(p.waktu) BETWEEN ? AND ?";
    $params = [$f['dari'], $f['sampai']];
    if ($f['unitId']) { $q .= " AND u.unit_id = ?"; $params[] = $f['unitId']; }
    $q .= " GROUP BY DATE(p.waktu), p.user_id ORDER BY DATE(p.waktu), u.nama";
    $rows = DB::query($q, $params);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_'.$f['dari'].'_sd_'.$f['sampai'].'.csv"');
    $out = fopen('php://output','w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['NIP','Nama','Unit','Tanggal','Jam Masuk','Jam Pulang','Status Masuk','Status Pulang','Lembur (menit)']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['nip'],$r['nama'],$r['unit'],$r['tanggal'],$r['jam_masuk']??'-',$r['jam_pulang']??'-',$r['status_masuk']??'-',$r['status_pulang']??'-',$r['lembur_menit']]);
    }
    fclose($out);
    exit;
}

// ── PDF Theme definitions ─────────────────────────────────────
function _pdfTheme(int $tpl): array {
    $themes = [
        1  => ['name'=>'Profesional Biru',  'primary'=>'#1a73e8','secondary'=>'#EFF6FF','accent'=>'#0d47a1','text_on_primary'=>'#fff','border'=>'#BFDBFE','summary_bg'=>'#EFF6FF','summary_border'=>'#BFDBFE'],
        2  => ['name'=>'Elegan Hijau',      'primary'=>'#16a34a','secondary'=>'#F0FDF4','accent'=>'#14532d','text_on_primary'=>'#fff','border'=>'#BBF7D0','summary_bg'=>'#F0FDF4','summary_border'=>'#BBF7D0'],
        3  => ['name'=>'Formal Abu',        'primary'=>'#334155','secondary'=>'#F8FAFC','accent'=>'#1e293b','text_on_primary'=>'#fff','border'=>'#CBD5E1','summary_bg'=>'#F1F5F9','summary_border'=>'#CBD5E1'],
        4  => ['name'=>'Minimalis Putih',   'primary'=>'#0ea5e9','secondary'=>'#F0F9FF','accent'=>'#0369a1','text_on_primary'=>'#fff','border'=>'#BAE6FD','summary_bg'=>'#F0F9FF','summary_border'=>'#BAE6FD'],
        5  => ['name'=>'Medis Teal',        'primary'=>'#0d9488','secondary'=>'#F0FDFA','accent'=>'#134e4a','text_on_primary'=>'#fff','border'=>'#99F6E4','summary_bg'=>'#F0FDFA','summary_border'=>'#99F6E4'],
        6  => ['name'=>'Klasik Merah',      'primary'=>'#dc2626','secondary'=>'#FFF5F5','accent'=>'#7f1d1d','text_on_primary'=>'#fff','border'=>'#FECACA','summary_bg'=>'#FFF5F5','summary_border'=>'#FECACA'],
        7  => ['name'=>'Modern Ungu',       'primary'=>'#7c3aed','secondary'=>'#F5F3FF','accent'=>'#4c1d95','text_on_primary'=>'#fff','border'=>'#DDD6FE','summary_bg'=>'#F5F3FF','summary_border'=>'#DDD6FE'],
        8  => ['name'=>'Tropis Oranye',     'primary'=>'#ea580c','secondary'=>'#FFF7ED','accent'=>'#7c2d12','text_on_primary'=>'#fff','border'=>'#FED7AA','summary_bg'=>'#FFF7ED','summary_border'=>'#FED7AA'],
        9  => ['name'=>'Gelap Navy',        'primary'=>'#1e3a5f','secondary'=>'#EFF6FF','accent'=>'#0f172a','text_on_primary'=>'#fff','border'=>'#BFDBFE','summary_bg'=>'#EFF6FF','summary_border'=>'#BFDBFE'],
        10 => ['name'=>'Soft Rose',         'primary'=>'#e11d48','secondary'=>'#FFF1F2','accent'=>'#881337','text_on_primary'=>'#fff','border'=>'#FECDD3','summary_bg'=>'#FFF1F2','summary_border'=>'#FECDD3'],
    ];
    return $themes[$tpl] ?? $themes[1];
}

// ── Export PDF per Unit ───────────────────────────────────────
function get_export_unit_pdf(): void {
    if (!Auth::is('hrd','superadmin','kanit')) Response::forbidden();

    $f      = _laporanFilter();
    $unitId = (int)Request::get('unit_id', 0);
    if (!$unitId) { echo json_encode(['status'=>'error','message'=>'unit_id wajib']); exit; }

    $autoload = ROOT . '/vendor/autoload.php';
    if (!file_exists($autoload)) {
        echo json_encode(['status'=>'error','message'=>'mPDF belum terinstall. Jalankan: composer install']); exit;
    }
    require_once $autoload;

    $unit = DB::table('units')->where('id', $unitId)->first();
    if (!$unit) { echo json_encode(['status'=>'error','message'=>'Unit tidak ditemukan']); exit; }

    $karyawans = DB::table('users')
        ->where('unit_id', $unitId)->where('is_active', 1)
        ->whereIn('role', ['karyawan','kanit','kabid','direktur'])->orderBy('nama')->get();
    if (!$karyawans) { echo json_encode(['status'=>'error','message'=>'Tidak ada karyawan']); exit; }

    $gs           = DB::table('global_settings')->first();
    $namaRs       = $gs['nama_instansi'] ?? 'RS Emma';
    $toleransiMnt = (int)($gs['toleransi_telat_menit'] ?? 15);
    $tplId        = (int)($gs['pdf_template'] ?? 1);
    $theme        = _pdfTheme($tplId);
    $namaUnit     = $unit['nama'];

    $bulanNama  = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $periodeStr = match($f['mode']) {
        'tahunan' => 'Tahun ' . $f['tahun'],
        'bulanan' => $bulanNama[$f['bulan']] . ' ' . $f['tahun'],
        default   => date('d M Y', strtotime($f['dari'])) . ' - ' . date('d M Y', strtotime($f['sampai'])),
    };
    $periodeDetail = date('d M Y', strtotime($f['dari'])) . ' s/d ' . date('d M Y', strtotime($f['sampai']));

    $baseTemp = ROOT . '/assets/uploads/tmp';
    if (!is_dir($baseTemp)) mkdir($baseTemp, 0777, true);
    $tmpDir   = $baseTemp . '/laporan_' . $unitId . '_' . time();
    mkdir($tmpDir, 0777, true);
    $mpdfTemp = $baseTemp . '/mpdf_cache';
    if (!is_dir($mpdfTemp)) mkdir($mpdfTemp, 0777, true);

    $bulanId = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];
    $hariId  = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];

    foreach ($karyawans as $kar) {
        $rows = DB::query("
            SELECT DATE(p.waktu) AS tgl,
                   MAX(CASE WHEN p.tipe='masuk'  THEN TIME_FORMAT(TIME(p.waktu),'%H:%i') END) AS jam_masuk_absen,
                   MAX(CASE WHEN p.tipe='pulang' THEN TIME_FORMAT(TIME(p.waktu),'%H:%i') END) AS jam_pulang_absen,
                   MAX(CASE WHEN p.tipe='masuk'  THEN p.status END)           AS status_masuk,
                   MAX(CASE WHEN p.tipe='masuk'  THEN p.terlambat_menit END)  AS terlambat_menit,
                   MAX(CASE WHEN p.tipe='pulang' THEN p.status END)           AS status_pulang,
                   MAX(jk.shift)                                               AS shift_nama,
                   MAX(TIME_FORMAT(jk.jam_masuk,'%H:%i'))                     AS jam_masuk_jadwal,
                   MAX(TIME_FORMAT(jk.jam_pulang,'%H:%i'))                    AS jam_pulang_jadwal
            FROM presensi p
            LEFT JOIN jadwal_karyawan jk ON jk.user_id = p.user_id
                AND jk.tanggal = DATE(p.waktu) AND jk.is_libur = 0
            WHERE p.user_id = ? AND DATE(p.waktu) BETWEEN ? AND ?
            GROUP BY DATE(p.waktu) ORDER BY tgl ASC
        ", [$kar['id'], $f['dari'], $f['sampai']]);

        $totHadir=0; $totTelat=0; $totTelatMenit=0; $totAbsen=0; $totLupaPulang=0;
        foreach ($rows as $r) {
            $st = $r['status_masuk'] ?? '';
            if ($r['jam_masuk_absen']) $totHadir++; else $totAbsen++;
            if ($st === 'terlambat' || (int)$r['terlambat_menit'] > 0) {
                $totTelat++; $totTelatMenit += (int)$r['terlambat_menit'];
            }
            if ($r['jam_masuk_absen'] && !$r['jam_pulang_absen']) $totLupaPulang++;
            if ($r['status_pulang'] === 'lupa_pulang') $totLupaPulang++;
        }
        $totLupaPulang = min($totLupaPulang, count($rows));
        $telatJam = floor($totTelatMenit/60); $telatMnt = $totTelatMenit % 60;
        $telatFmt = $totTelatMenit > 0 ? ($telatJam > 0 ? "{$telatJam}j {$telatMnt}m" : "{$telatMnt}m") : '0m';

        $rowsHtml = '';
        foreach ($rows as $r) {
            $dt     = new \DateTime($r['tgl']);
            $tglFmt = $dt->format('d') . ' ' . $bulanId[(int)$dt->format('n')] . ' ' . $dt->format('Y');
            $hari   = $hariId[(int)$dt->format('w')];
            $st     = $r['status_masuk'] ?? 'hadir';

            $shiftInfo = '—';
            if ($r['shift_nama'] && $r['jam_masuk_jadwal']) {
                $shiftInfo = '<b>'.$r['shift_nama'].'</b><br><span style="font-size:8px;color:#64748b">'
                    .$r['jam_masuk_jadwal'].'–'.$r['jam_pulang_jadwal'].'</span>';
            } elseif ($r['shift_nama']) {
                $shiftInfo = $r['shift_nama'];
            }

            [$stLabel,$stColor,$stBg] = match($st) {
                'terlambat'    => ['Terlambat',   '#92400E','#FEF3C7'],
                'tanpa_jadwal' => ['Tanpa Jadwal','#1D4ED8','#DBEAFE'],
                'lupa_pulang'  => ['Tidak Absen Pulang', '#C2410C','#FFEDD5'],
                default        => ['Hadir',        '#166534','#DCFCE7'],
            };
            if ($r['status_pulang'] === 'lupa_pulang' && $st !== 'lupa_pulang')
                $stLabel .= '<br><span style="font-size:8px;color:#f97316">+Tidak Absen Pulang</span>';

            $telatCell  = (int)$r['terlambat_menit'] > 0
                ? '<span style="color:#92400E;font-weight:bold">'.$r['terlambat_menit'].' m</span>'
                : '<span style="color:#94a3b8">—</span>';
            $masukCell  = $r['jam_masuk_absen']  ?? '<span style="color:#ef4444">—</span>';
            $pulangCell = $r['jam_pulang_absen'] ?? '<span style="color:#f97316">—</span>';

            $ket = '';
            if ($st === 'tanpa_jadwal') $ket = 'Tidak ada jadwal terdaftar';
            elseif ($r['status_pulang'] === 'lupa_pulang') $ket = 'Tidak absen pulang';
            elseif ((int)$r['terlambat_menit'] > 0)
                $ket = 'Terlambat '.$r['terlambat_menit'].' m (toleransi '.$toleransiMnt.' m)';

            $rowsHtml .= "<tr>
                <td style='font-weight:bold'><b>{$tglFmt}</b><br><span style='color:#64748b;font-size:8px'>{$hari}</span></td>
                <td>{$shiftInfo}</td>
                <td style='text-align:center;font-weight:bold'>{$masukCell}</td>
                <td style='text-align:center'>{$pulangCell}</td>
                <td style='text-align:center'>
                  <span style='background:{$stBg};color:{$stColor};padding:3px 8px;border-radius:10px;font-size:8px;font-weight:bold'>{$stLabel}</span>
                </td>
                <td style='text-align:center'>{$telatCell}</td>
                <td style='font-size:8px;color:#64748b;font-style:italic'>{$ket}</td>
            </tr>\n";
        }

        $tglCetak = date('d/m/Y H:i');
        $noData   = !$rows
            ? "<tr><td colspan='7' style='text-align:center;padding:24px;color:#94a3b8;font-style:italic'>Tidak ada data presensi pada periode ini</td></tr>"
            : '';

        $tPrimary   = $theme['primary'];
        $tSecondary = $theme['secondary'];
        $tAccent    = $theme['accent'];
        $tBorder    = $theme['border'];
        $tSumBorder = $theme['summary_border'];

        $html = <<<HTML
<!DOCTYPE html><html><head><meta charset="UTF-8">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: DejaVu Sans, sans-serif; font-size:9px; color:#1e293b; background:#fff; }

/* HEADER */
.doc-header { display:table; width:100%; padding-bottom:10px; margin-bottom:14px; border-bottom:1px solid #e2e8f0; }
.dh-left    { display:table-cell; vertical-align:top; width:70%; }
.dh-right   { display:table-cell; text-align:right; vertical-align:top; }
.rs-name    { font-size:14px; font-weight:bold; color:#334155; }
.rs-sub     { font-size:8.5px; color:#64748b; margin-top:2px; }
.doc-type   { font-size:10px; font-weight:bold; color:#334155; letter-spacing:0.5px; }

/* Periode pill — pakai table-cell agar mPDF tidak full-width */
.pill-wrap  { margin-top:6px; }
.periode-pill {
    display:inline;
    font-size:8.5px; font-weight:bold;
    color:{$tPrimary};
    background:{$tSecondary};
    padding:3px 10px;
    border-radius:4px;
    border:1px solid {$tBorder};
}

/* DATA KARYAWAN */
.emp-card       { width:100%; margin-bottom:12px; border:1px solid #e2e8f0; border-radius:6px; overflow:hidden; }
.emp-card-title { background:{$tPrimary}; color:#fff; font-size:8px; font-weight:bold; padding:6px 12px; text-transform:uppercase; }
.emp-table      { width:100%; border-collapse:collapse; background:#fff; }
.emp-table td   { padding:9px 12px; border-right:1px solid #f1f5f9; vertical-align:top; }
.ef-lbl         { font-size:7px; color:#94a3b8; text-transform:uppercase; margin-bottom:3px; font-weight:bold; }
.ef-val         { font-size:10px; font-weight:bold; color:#1e293b; }

/* CATATAN TOLERANSI */
.tol-note       { font-size:8px; color:#64748b; margin-bottom:12px; padding:0 2px; line-height:1.5; }
.tol-note span  { color:{$tPrimary}; font-weight:bold; }

/* TABEL DATA */
table.dt              { width:100%; border-collapse:collapse; margin-bottom:14px; }
table.dt thead tr     { background:{$tPrimary}; }
table.dt thead th     { color:#fff; padding:8px 9px; font-size:8.5px; font-weight:bold; text-align:center; border:none; }
table.dt thead th.tl  { text-align:left; }
table.dt tbody td     { padding:8px 9px; border-bottom:1px solid #f1f5f9; vertical-align:middle; font-size:8.5px; }
table.dt tbody tr:nth-child(even) { background:#fafafa; }

/* SUMMARY */
.sum-box    { border:1px solid #e2e8f0; border-radius:6px; overflow:hidden; margin-top:10px; }
.sum-title  { background:{$tPrimary}; color:#fff; font-size:8px; font-weight:bold; padding:6px 12px; text-transform:uppercase; }
.sum-grid   { width:100%; border-collapse:collapse; }
.sum-cell   { text-align:center; padding:12px 5px; border-right:1px solid #f1f5f9; width:20%; }
.sum-num    { font-size:18px; font-weight:bold; margin-bottom:3px; }
.sum-lbl    { font-size:7.5px; color:#64748b; font-weight:bold; }
.sum-note   { font-size:7.5px; color:#94a3b8; margin-top:2px; }

/* FOOTER */
.doc-footer { display:table; width:100%; margin-top:14px; padding-top:8px; border-top:1px solid #f1f5f9; }
.df-left    { display:table-cell; font-size:7.5px; color:#94a3b8; }
.df-right   { display:table-cell; text-align:right; font-size:7.5px; color:#94a3b8; }
</style>
</head><body>

<div class="doc-header">
  <div class="dh-left">
    <div class="rs-name">{$namaRs}</div>
    <div class="rs-sub">Laporan Kehadiran Karyawan &mdash; Unit: {$namaUnit}</div>
    <div class="pill-wrap"><span class="periode-pill">{$periodeStr}</span></div>
  </div>
  <div class="dh-right">
    <div class="doc-type">LAPORAN ABSENSI</div>
    <div class="rs-sub" style="margin-top:3px">{$periodeDetail}</div>
  </div>
</div>

<div class="emp-card">
  <div class="emp-card-title">Data Karyawan</div>
  <table class="emp-table">
    <tr>
      <td style="width:35%"><div class="ef-lbl">Nama Lengkap</div><div class="ef-val">{$kar['nama']}</div></td>
      <td style="width:15%"><div class="ef-lbl">NIP</div><div class="ef-val">{$kar['nip']}</div></td>
      <td style="width:30%"><div class="ef-lbl">Unit / Departemen</div><div class="ef-val">{$namaUnit}</div></td>
      <td style="width:20%;border-right:none"><div class="ef-lbl">Toleransi Telat</div><div class="ef-val">{$toleransiMnt} menit</div></td>
    </tr>
  </table>
</div>

<div class="tol-note">
  Catatan: Keterlambatan dihitung setelah toleransi {$toleransiMnt} menit. Contoh: masuk pukul 07:20 dengan jadwal 07:00 = <span>terlambat 5 menit</span> (setelah dikurangi toleransi).
</div>

<table class="dt">
  <thead>
    <tr>
      <th class="tl" style="width:15%">Tanggal</th>
      <th class="tl" style="width:17%">Shift / Jadwal</th>
      <th style="width:11%">Jam Masuk</th>
      <th style="width:11%">Jam Pulang</th>
      <th style="width:14%">Status</th>
      <th style="width:9%">Telat</th>
      <th class="tl">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    {$rowsHtml}
    {$noData}
  </tbody>
</table>

<div class="sum-box">
  <div class="sum-title">Ringkasan Kehadiran &mdash; {$periodeStr}</div>
  <table class="sum-grid"><tr>
    <td class="sum-cell">
      <div class="sum-num" style="color:#22c55e">{$totHadir}</div>
      <div class="sum-lbl">Hari Hadir</div>
    </td>
    <td class="sum-cell">
      <div class="sum-num" style="color:#f59e0b">{$totTelat}</div>
      <div class="sum-lbl">Terlambat</div>
      <div class="sum-note">Total: {$telatFmt}</div>
    </td>
    <td class="sum-cell">
      <div class="sum-num" style="color:#ef4444">{$totAbsen}</div>
      <div class="sum-lbl">Hari Absen</div>
    </td>
    <td class="sum-cell">
      <div class="sum-num" style="color:#f97316">{$totLupaPulang}</div>
      <div class="sum-lbl">Tidak Absen Pulang</div>
    </td>
    <td class="sum-cell" style="border-right:none">
      <div class="sum-num" style="color:#6366f1">{$totHadir}</div>
      <div class="sum-lbl">Total Hari Tercatat</div>
    </td>
  </tr></table>
</div>

<div class="doc-footer">
  <div class="df-left">Dokumen digenerate otomatis oleh Sistem Absensi {$namaRs}</div>
  <div class="df-right">Dicetak: {$tglCetak}</div>
</div>

</body></html>
HTML;

        $mpdf = new \Mpdf\Mpdf([
            'format'       => 'A4',
            'margin_top'   => 12, 'margin_bottom' => 12,
            'margin_left'  => 14, 'margin_right'  => 14,
            'default_font' => 'dejavusans',
            'tempDir'      => $mpdfTemp,
        ]);
        $mpdf->SetTitle('Laporan ' . $kar['nama'] . ' - ' . $periodeStr);
        $mpdf->WriteHTML($html);
        $fname = preg_replace('/[^a-zA-Z0-9_]/', '_', $kar['nama']) . '_' . ($kar['nip']??'nip') . '.pdf';
        $mpdf->Output($tmpDir . '/' . $fname, 'F');
    }

    $zipName = 'Laporan_' . preg_replace('/[^a-zA-Z0-9]/', '_', $namaUnit)
        . '_' . str_replace('-','', $f['dari'])
        . '_sd_' . str_replace('-','', $f['sampai']) . '.zip';
    $zipPath = $tmpDir . '/' . $zipName;

    $zip = new \ZipArchive();
    $zip->open($zipPath, \ZipArchive::CREATE);
    foreach (glob($tmpDir . '/*.pdf') as $pdf) {
        $zip->addFile($pdf, basename($pdf));
    }
    $zip->close();

    ob_end_clean();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $zipName . '"');
    header('Content-Length: ' . filesize($zipPath));
    header('Cache-Control: no-cache');
    readfile($zipPath);

    foreach (glob($tmpDir . '/*') as $f2) { unlink($f2); }
    rmdir($tmpDir);
    exit;
}