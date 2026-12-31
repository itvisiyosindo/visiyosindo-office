<?php
$wfaSystemActive = isset($wfa_system_active) && (int) $wfa_system_active === 1;
$todayIsFriday = isset($today_is_friday) ? (bool) $today_is_friday : date('l') == 'Friday';
$realTodayIsFriday = isset($real_today_is_friday) ? (bool) $real_today_is_friday : date('l') == 'Friday';
$isSimulasiJumat = isset($is_simulasi_jumat) ? (bool) $is_simulasi_jumat : false;
$canUseWfa = $wfaSystemActive && $todayIsFriday;
$canToggleSimulasi = isAdmin() || isHrd() || isGa();
$previewBaseUrl = base_url('absensi/show/do_absen2/' . encrypt(sessPenggunaId()));

$attendanceButton = null;
if (!isset($data_absen[0]->waktu_absen)) {
    if (sessPenggunaId() == 94) {
        $masukA = !empty($config[0]->boleh_absen_malam) ? date($config[0]->boleh_absen_malam) : date('13:00:00');
        $masukB = date('23:00:00');
        $keluarA = !empty($config[0]->jam_keluar_malam) ? date($config[0]->jam_keluar_malam) : date('07:00:00');
        $keluarB = date('11:00:00');
        $now = date('H:i:s');

        if ($now >= $masukA && $now < $masukB) {
            if (!isset($data_absen_izin[0]->waktu_absen)) {
                $attendanceButton = [
                    'class' => 'is-masuk',
                    'label' => 'Absen Masuk',
                    'icon' => 'bx bx-log-in'
                ];
            }
        } else if ($now >= $keluarA && $now <= $keluarB) {
            $attendanceButton = [
                'class' => 'is-keluar',
                'label' => 'Absen Keluar',
                'icon' => 'bx bx-log-out'
            ];
        }
    } else {
        $hari = $todayIsFriday ? 'Friday' : date('l');
        if ($hari == 'Friday') {
            $rehatA = date($config[0]->mulai_rehat_a);
            $rehatB = date($config[0]->akhir_rehat_a);
        } else {
            $rehatA = date($config[0]->mulai_rehat_b);
            $rehatB = date($config[0]->akhir_rehat_b);
        }

        $pulang1 = date($config[0]->jam_keluar);
        $pulang2 = date('23:59:00');
        $now = date('H:i:s');

        if ($now < $rehatA) {
            if (!isset($data_absen_izin[0]->waktu_absen)) {
                $attendanceButton = [
                    'class' => 'is-masuk',
                    'label' => 'Absen Masuk',
                    'icon' => 'bx bx-log-in'
                ];
            }
        } else if ($now > $rehatA && $now < $rehatB) {
            $attendanceButton = [
                'class' => 'is-istirahat',
                'label' => 'Absen Istirahat',
                'icon' => 'bx bx-coffee-togo'
            ];
        } else if ($now > $pulang1 && $now < $pulang2) {
            $attendanceButton = [
                'class' => 'is-keluar',
                'label' => 'Absen Keluar',
                'icon' => 'bx bx-log-out'
            ];
        }
    }
}

$statusClass = 'status-ok';
$statusIcon = 'bx bx-check-circle';
$statusTitle = 'Absensi hari ini belum tercatat.';
$statusSubtitle = 'Silakan lakukan absensi pada jadwal yang tersedia.';

if (isset($data_absen[0]->waktu_absen)) {
    if (!empty($data_absen[0]->is_luar_radius)) {
        $gaSt = (int)($data_absen[0]->acc_ga ?? 0);
        $gaLabel = $gaSt === 1 ? 'ACC ✔' : ($gaSt === 2 ? 'Ditolak ✖' : 'Menunggu ⏳');

        if ($gaSt === 1) {
            $statusClass = 'status-ok';
            $statusIcon = 'bx bx-check-shield';
            $statusTitle = 'Absensi Luar Radius Diterima (' . $data_absen[0]->type_absen . ')';
        } elseif ($gaSt === 2) {
            $statusClass = 'status-danger';
            $statusIcon = 'bx bx-x-circle';
            $statusTitle = 'Absensi Luar Radius Ditolak (' . $data_absen[0]->type_absen . ')';
        } else {
            $statusClass = 'status-warning';
            $statusIcon = 'bx bx-time-five';
            $statusTitle = 'Absensi Luar Radius Tercatat — Menunggu ACC General Affair';
        }

        $jarakText = !empty($data_absen[0]->jarak_radius) ? (' | Jarak: ' . (int)$data_absen[0]->jarak_radius . 'm dari ' . htmlspecialchars($data_absen[0]->cabang_terdekat ?? '-')) : '';
        $alasanText = !empty($data_absen[0]->alasan_luar_radius) ? htmlspecialchars($data_absen[0]->alasan_luar_radius) : '-';
        $statusSubtitle = 'Waktu: ' . $data_absen[0]->waktu_absen . $jarakText . ' | GA: ' . $gaLabel . ' | Alasan: ' . $alasanText;
    } else {
        if ($data_absen[0]->status_absen == 'terlambat') {
            $statusClass = 'status-danger';
            $statusIcon = 'bx bx-error-circle';
            $statusTitle = 'Anda terlambat absen ' . $data_absen[0]->jenis_absen;
        } else if ($data_absen[0]->status_absen == 'tepat_waktu' || $data_absen[0]->status_absen == 'istirahat') {
            $statusClass = 'status-ok';
            $statusIcon = 'bx bx-check-circle';
            $statusTitle = 'Anda tepat waktu absen ' . $data_absen[0]->jenis_absen;
        } else {
            $statusClass = 'status-ok';
            $statusIcon = 'bx bx-badge-check';
            $statusTitle = 'Anda sudah absen ' . $data_absen[0]->type_absen;
        }

        $lokasiKerja = isset($data_absen[0]->jenis_lokasi) && $data_absen[0]->jenis_lokasi !== ''
            ? $data_absen[0]->jenis_lokasi
            : 'Kantor';
        $statusSubtitle = 'Waktu: ' . $data_absen[0]->waktu_absen . ' | Lokasi kerja: ' . $lokasiKerja;
    }
}
?>

<header class="page-header">
    <h2><i class="icons fas fa-user"></i>&nbsp;<?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= $page_desc ?></span></li>
        </ol>
    </div>
</header>

<style>
@import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap');

:root {
    --absen-bg: #f2f5f9;
    --panel: #ffffff;
    --line: #dbe3ee;
    --text: #10233f;
    --text-soft: #5b6f8c;
    --brand: #155eef;
    --brand-dark: #0f4cd6;
    --teal: #0e9384;
    --teal-soft: #d8f6f2;
    --amber: #b54708;
    --amber-soft: #fff1de;
    --danger: #b42318;
    --danger-soft: #ffe4e8;
    --ok: #067647;
    --ok-soft: #dcfae6;
    --radius-lg: 18px;
    --radius-md: 12px;
    --shadow: 0 12px 28px rgba(12, 33, 70, 0.1);
}

.absen-shell,
.absen-shell * {
    font-family: 'Manrope', 'Segoe UI', sans-serif;
}

.absen-wrap {
    background: radial-gradient(circle at 15% 0%, #e4edff 0%, #f2f5f9 45%), linear-gradient(135deg, #edf2f8, #f7f9fc);
    padding: 24px 14px 36px;
    border-radius: var(--radius-lg);
}

.absen-shell {
    max-width: 980px;
    margin: 0 auto;
    background: var(--panel);
    border: 1px solid var(--line);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow);
    overflow: hidden;
}

.hero {
    background: linear-gradient(120deg, #0d4fd3 0%, #1877f2 52%, #1ea5f8 100%);
    color: #fff;
    padding: 26px 24px;
}

.hero h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 800;
    letter-spacing: 0.2px;
}

.hero p {
    margin: 6px 0 0;
    opacity: 0.95;
    font-size: 14px;
}

.hero-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 14px;
}

.preview-tools {
    margin-top: 14px;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.preview-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 999px;
    padding: 8px 12px;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    border: 1px solid rgba(255, 255, 255, 0.26);
}

.preview-link.enable {
    color: #fff;
    background: rgba(255, 255, 255, 0.16);
}

.preview-link.enable:hover,
.preview-link.enable:focus {
    color: #fff;
    background: rgba(255, 255, 255, 0.24);
    text-decoration: none;
}

.preview-link.disable {
    color: #113074;
    background: #ecf2ff;
    border-color: #bfceee;
}

.preview-link.disable:hover,
.preview-link.disable:focus {
    color: #113074;
    background: #dfebff;
    text-decoration: none;
}

.hero-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255, 255, 255, 0.16);
    border: 1px solid rgba(255, 255, 255, 0.22);
    color: #fff;
    border-radius: 999px;
    padding: 7px 12px;
    font-size: 12px;
    font-weight: 700;
}

.absen-content {
    padding: 22px;
}

.status-box {
    border: 1px solid;
    border-radius: var(--radius-md);
    padding: 14px 16px;
    margin-bottom: 18px;
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.status-box i {
    font-size: 24px;
    margin-top: -1px;
}

.status-box h5 {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
}

.status-box p {
    margin: 3px 0 0;
    font-size: 13px;
    font-weight: 600;
}

.status-ok {
    background: var(--ok-soft);
    border-color: #a4e8c3;
    color: var(--ok);
}

.status-danger {
    background: var(--danger-soft);
    border-color: #ffc4cc;
    color: var(--danger);
}

.status-warning {
    background: var(--amber-soft);
    border-color: #fed7aa;
    color: var(--amber);
}

.grid-two {
    display: grid;
    grid-template-columns: 1.25fr 1fr;
    gap: 16px;
}

.panel {
    border: 1px solid var(--line);
    border-radius: var(--radius-md);
    padding: 16px;
    background: #fff;
}

.panel h4 {
    margin: 0 0 12px;
    font-size: 15px;
    font-weight: 800;
    color: var(--text);
    display: flex;
    align-items: center;
    gap: 8px;
}

.panel-subtitle {
    color: var(--text-soft);
    font-size: 12px;
    font-weight: 600;
    margin-top: -6px;
    margin-bottom: 12px;
}

.camera-box {
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid #c9d8f1;
    min-height: 290px;
    background: linear-gradient(145deg, #f4f8ff, #eef4ff);
    display: flex;
    align-items: center;
    justify-content: center;
}

.camera-placeholder {
    text-align: center;
    color: #5f7394;
    font-size: 13px;
    font-weight: 700;
    padding: 18px;
}

.camera-placeholder i {
    display: block;
    font-size: 30px;
    margin-bottom: 8px;
    color: #7f94b3;
}

.my_camera,
.my_camera video {
    width: 100% !important;
    height: auto !important;
}

.my_camera video,
.my_camera canvas {
    transform: scaleX(1) !important;
    filter: none;
}

.camera-controls {
    margin-top: 10px;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.camera-toggle {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: 1px solid #c9d8f1;
    background: #f6f9ff;
    border-radius: 999px;
    padding: 6px 10px;
    font-size: 12px;
    font-weight: 700;
    color: #2b4f86;
    cursor: pointer;
    user-select: none;
}

.camera-toggle input {
    width: 15px;
    height: 15px;
    accent-color: var(--brand);
}

.camera-flip-btn {
    outline: none;
    transition: background .15s ease, border-color .15s ease, color .15s ease;
}

.camera-flip-btn.is-back {
    background: #e6f0ff;
    border-color: var(--brand);
    color: var(--brand);
}

.camera-toggle.is-disabled {
    opacity: 0.55;
    cursor: not-allowed;
}

.camera-controls-note {
    margin-top: 8px;
    font-size: 11px;
    font-weight: 700;
    color: var(--text-soft);
}

.clock-value {
    margin: 0;
    font-size: 48px;
    font-weight: 800;
    letter-spacing: 1px;
    color: var(--brand);
}

.clock-date {
    margin: 6px 0 0;
    color: var(--text-soft);
    font-size: 13px;
    font-weight: 700;
}

.location-panel {
    margin-top: 16px;
}

.grid-two .location-panel {
    margin-top: 0;
}

.hint {
    border-radius: 10px;
    padding: 10px 12px;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 12px;
}

.hint-info {
    background: #e8f0ff;
    color: #1c4fb9;
    border: 1px solid #bdd3ff;
}

.hint-warning {
    background: var(--amber-soft);
    color: var(--amber);
    border: 1px solid #ffd99f;
}

.wfa-check-wrap {
    border: 1px solid #bdd3ff;
    border-radius: 12px;
    background: #f6f9ff;
    padding: 12px;
    margin-top: 10px;
}

.wfa-check-label {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    color: #1c4fb9;
    font-weight: 800;
    cursor: pointer;
}

.wfa-check-label input[type="checkbox"] {
    width: 18px;
    height: 18px;
}

.wfa-check-caption {
    margin-top: 8px;
    color: var(--text-soft);
    font-size: 12px;
    font-weight: 700;
}

.location-picker {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-top: 10px;
}

.location-option {
    position: relative;
}

.location-option input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.location-option label {
    border: 1px solid #b8c8e3;
    border-radius: 12px;
    padding: 12px;
    display: block;
    cursor: pointer;
    font-size: 13px;
    font-weight: 800;
    color: #23416a;
    text-align: center;
    transition: all 0.18s ease;
    background: #f7faff;
}

.location-option label i {
    margin-right: 6px;
}

.location-option input:checked + label {
    border-color: var(--brand);
    background: #e5eeff;
    color: var(--brand);
    box-shadow: inset 0 0 0 1px var(--brand);
}

.location-preview {
    border: 1px solid var(--line);
    border-radius: var(--radius-md);
    overflow: hidden;
    background: #fafcff;
    min-height: 250px;
}

.location-preview iframe {
    width: 100%;
    height: 250px;
    border: 0;
}

.location-status {
    padding: 9px 12px;
    border-top: 1px solid var(--line);
    font-size: 12px;
    color: var(--text-soft);
    font-weight: 700;
}

.actions {
    margin-top: 16px;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.btn-main {
    border: 0;
    border-radius: 10px;
    padding: 11px 16px;
    font-size: 13px;
    font-weight: 800;
    color: #fff;
    cursor: pointer;
    min-width: 180px;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.btn-main:hover {
    transform: translateY(-1px);
}

.is-masuk {
    background: linear-gradient(120deg, #0e9384, #12b59f);
    box-shadow: 0 8px 20px rgba(18, 181, 159, 0.24);
}

.is-istirahat {
    background: linear-gradient(120deg, #1570ef, #53a3ff);
    box-shadow: 0 8px 20px rgba(21, 112, 239, 0.24);
}

.is-keluar {
    background: linear-gradient(120deg, #b54708, #f38744);
    box-shadow: 0 8px 20px rgba(245, 140, 66, 0.24);
}

.is-plain {
    background: #4c6389;
    box-shadow: none;
}

.text-note {
    margin-top: 12px;
    padding: 10px 12px;
    border-radius: 10px;
    border: 1px dashed #c5d1e3;
    background: #f8fbff;
    color: #4f6488;
    font-size: 12px;
    font-weight: 700;
}

@media (max-width: 900px) {
    .grid-two {
        grid-template-columns: 1fr;
    }

    .location-picker {
        grid-template-columns: 1fr;
    }

    .clock-value {
        font-size: 40px;
    }

    .btn-main {
        width: 100%;
    }
}
</style>

<div class="absen-wrap">
    <div class="absen-shell">
        <div class="hero">
            <h3>Absensi Kantor dan WFA</h3>
            <p class="text-white">Absensi harian terintegrasi kamera dan geolokasi untuk validasi kehadiran yang akurat.</p>
            <div class="hero-chips">
                <span class="hero-chip"><i class="bx bx-calendar"></i> <?= date('d-m-Y') ?></span>
                <span class="hero-chip"><i class="bx bx-map-pin"></i> <?= $canUseWfa ? 'Centang untuk mode WFA' : 'Mode kantor aktif' ?></span>
                <?php if ($isSimulasiJumat && !$realTodayIsFriday): ?>
                    <span class="hero-chip"><i class="bx bx-test-tube"></i> Simulasi Jumat Aktif</span>
                <?php endif; ?>
                <span class="hero-chip"><i class="bx bx-shield"></i> Validasi GPS dan foto</span>
                <a href="<?= base_url('absensi/show/do_absen_dinas2/' . encrypt(sessPenggunaId())) ?>" class="hero-chip text-white" style="text-decoration: none; border-color: rgba(255,255,255,0.4);" title="Beralih ke Absen Dinas">
                    <i class="bx bx-briefcase"></i> Beralih ke Absen Dinas
                </a>
            </div>

            <?php if ($canToggleSimulasi && !$realTodayIsFriday): ?>
                <div class="preview-tools">
                    <?php if ($isSimulasiJumat): ?>
                        <a class="preview-link disable" href="<?= $previewBaseUrl ?>">
                            <i class="bx bx-reset"></i> Kembali ke Mode Hari Ini
                        </a>
                    <?php else: ?>
                        <a class="preview-link enable" href="<?= $previewBaseUrl ?>?simulasi_jumat=1">
                            <i class="bx bx-test-tube"></i> Preview Tampilan Jumat
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="absen-content">
            <div class="status-box <?= $statusClass ?>">
                <i class="<?= $statusIcon ?>"></i>
                <div>
                    <h5><?= $statusTitle ?></h5>
                    <p><?= $statusSubtitle ?></p>
                </div>
            </div>

            <?= form_open('absensi/addPhoto', ['id' => 'absen-form', 'autocomplete' => 'off']); ?>
            <input type="hidden" name="pengguna_id" id="pengguna_id" value="<?= encrypt(sessPenggunaId()) ?>">
            <input type="hidden" id="latitude" value="">
            <input type="hidden" id="longitude" value="">
            <input type="hidden" id="imageData" name="imageData" value="">

            <div class="grid-two">
                <div class="panel">
                    <h4><i class="bx bx-camera"></i> Kamera Absensi</h4>
                    <?php if (!isset($data_absen[0]->waktu_absen)): ?>
                        <div class="panel-subtitle">Foto diambil otomatis saat tombol absen ditekan.</div>
                        <div class="camera-box">
                            <div class="my_camera"></div>
                        </div>
                        <div class="camera-controls">
                            <button type="button" id="btn_flip_camera" class="camera-toggle camera-flip-btn">
                                <i class="bx bx-refresh"></i>
                                <span id="flip_camera_label">Kamera Depan</span>
                            </button>
                            <label class="camera-toggle" for="toggle_beauty_effect">
                                <input type="checkbox" id="toggle_beauty_effect" checked>
                                <span>Beauty Effect</span>
                            </label>
                            <label class="camera-toggle" for="toggle_mirror_correction" id="label_mirror_correction">
                                <input type="checkbox" id="toggle_mirror_correction" checked>
                                <span>Mirror Correction</span>
                            </label>
                        </div>
                        <div class="camera-controls-note" id="camera_controls_note">
                            Mirror Correction aktif: preview tidak terbalik. Nonaktif: mode cermin.
                        </div>
                    <?php else: ?>
                        <div class="panel-subtitle">Foto sudah diambil saat absensi diproses.</div>
                        <div class="camera-box">
                            <div class="camera-placeholder">
                                <i class="bx bx-check-shield"></i>
                                Bukti foto absensi sudah tercatat.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="panel location-panel">
                    <h4><i class="bx bx-current-location"></i> Lokasi Kerja</h4>

                <?php if ($canUseWfa): ?>
                    <input type="hidden" name="jenis_lokasi" id="jenis_lokasi_input" value="Kantor">
                    <?php if ($isSimulasiJumat && !$realTodayIsFriday): ?>
                        <div class="hint hint-warning">
                            Mode simulasi Jumat aktif untuk preview tampilan. Penyimpanan absensi tetap mengikuti hari asli server.
                        </div>
                    <?php endif; ?>
                    <div class="hint hint-info">
                        Hari ini Jumat dan fitur WFA aktif. Centang checkbox di bawah jika Anda WFA.
                    </div>
                    <div class="wfa-check-wrap mb-3">
                        <label class="wfa-check-label" for="check_wfa_mode">
                            <input type="checkbox" id="check_wfa_mode" value="1">
                            <span><i class="bx bx-wifi"></i> Saya WFA hari ini</span>
                        </label>
                        <div class="wfa-check-caption" id="wfa_check_caption">Status lokasi kerja: Kantor</div>
                    </div>
                <?php elseif ($wfaSystemActive): ?>
                    <input type="hidden" name="jenis_lokasi" id="jenis_lokasi_input" value="Kantor">
                    <div class="hint hint-warning">
                        WFA hanya berlaku pada hari Jumat. Hari ini sistem menetapkan lokasi kerja Kantor.
                    </div>
                <?php else: ?>
                    <input type="hidden" name="jenis_lokasi" id="jenis_lokasi_input" value="Kantor">
                    <div class="hint hint-info">
                        Konfigurasi WFA belum diaktifkan. Lokasi kerja menggunakan mode Kantor.
                    </div>
                <?php endif; ?>

                    <div class="location-preview" id="showlokasi"></div>
                    <div class="location-status" id="locationStatus">Membaca lokasi GPS...</div>

                    <div class="actions">
                        <?php if (isset($data_absen[0]->waktu_absen)): ?>
                            <button type="button" class="btn-main is-plain btn-lihat-posisi">
                                <i class="bx bx-map"></i> Lihat Posisi Absensi
                            </button>
                        <?php else: ?>
                            <?php if (!empty($attendanceButton)): ?>
                                <button type="button" class="btn-main <?= $attendanceButton['class'] ?> btn-absen1">
                                    <i class="<?= $attendanceButton['icon'] ?>"></i> <?= $attendanceButton['label'] ?>
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn-main is-plain" disabled>
                                    <i class="bx bx-time"></i> Menunggu Jadwal Absensi
                                </button>
                            <?php endif; ?>

                            <button type="button" class="btn-main is-plain btn-segarkan">
                                <i class="bx bx-refresh"></i> Segarkan Lokasi
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?= form_close(); ?>

            <div class="text-note">
                Absen izin tetap terintegrasi dengan surat izin resmi perusahaan. Gunakan menu surat izin untuk pengajuan tidak hadir.
            </div>
        </div>
    </div>
</div>

<div id="main-modal" class="modal fade" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-light">
                <h4 id="modal-label"><i class="flaticon2-avatar icon-2x text-grey-light"></i>Lokasi Absen</h4>
                <button type="button" class="close" style="color:white;margin: -1px" data-dismiss="modal" aria-label="Close"><i class="far fa-times-circle"></i></button>
            </div>
            <div class="modal-body">
                <div id="dvMap" style="height: 700px"></div><br>
                <div class="text-right">
                    <?php if (isset($data_absen[0]->latitude)): ?>
                        <input type="hidden" id="longitudeuser" value="<?= $data_absen[0]->longitude ?>">
                        <input type="hidden" id="latitudeuser" value="<?= $data_absen[0]->latitude ?>">
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/webcamjs/1.0.26/webcam.min.js"></script>
<script>
(function() {
    const HAS_ATTENDANCE_TODAY = <?= isset($data_absen[0]->waktu_absen) ? 'true' : 'false' ?>;
    const IS_SIMULASI_JUMAT = <?= !empty($is_simulasi_jumat) ? 'true' : 'false' ?>;
    const REAL_TODAY_IS_FRIDAY = <?= !empty($real_today_is_friday) ? 'true' : 'false' ?>;
    const SAVED_LATITUDE = <?= isset($data_absen[0]->latitude) && $data_absen[0]->latitude !== '' ? json_encode($data_absen[0]->latitude) : 'null' ?>;
    const SAVED_LONGITUDE = <?= isset($data_absen[0]->longitude) && $data_absen[0]->longitude !== '' ? json_encode($data_absen[0]->longitude) : 'null' ?>;
    const LIST_CABANG = <?= json_encode($list_cabang ?? []) ?>;
    const IS_EXEMPT_LUAR_RADIUS = <?= !empty($is_exempt_luar_radius) ? 'true' : 'false' ?>;
    const CAMERA_PREF_KEY = 'absen_camera_pref_office_v1';

    function calculateDistanceMeters(lat1, lon1, lat2, lon2) {
        const R = 6371000;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                  Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                  Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c;
    }

    function findClosestBranch(userLat, userLng) {
        if (!LIST_CABANG || !LIST_CABANG.length) return null;
        let closest = null;
        let minDistance = Infinity;

        LIST_CABANG.forEach(function(branch) {
            if (branch.latitude && branch.longitude) {
                const bLat = parseFloat(String(branch.latitude).replace(',', '.'));
                const bLng = parseFloat(String(branch.longitude).replace(',', '.'));
                if (!isNaN(bLat) && !isNaN(bLng)) {
                    const dist = calculateDistanceMeters(userLat, userLng, bLat, bLng);
                    if (dist < minDistance) {
                        minDistance = dist;
                        closest = {
                            ...branch,
                            distance: dist
                        };
                    }
                }
            }
        });

        return closest;
    }

    const cameraPreference = {
        beautyEffect: true,
        mirrorCorrection: true,
        facingMode: 'user'
    };

    function isBackCamera() {
        return cameraPreference.facingMode === 'environment';
    }

    function shouldMirror() {
        return !isBackCamera() && cameraPreference.mirrorCorrection;
    }

    function loadCameraPreference() {
        try {
            const raw = localStorage.getItem(CAMERA_PREF_KEY);
            if (!raw) {
                return;
            }

            const parsed = JSON.parse(raw);
            if (typeof parsed.beautyEffect === 'boolean') {
                cameraPreference.beautyEffect = parsed.beautyEffect;
            }
            if (typeof parsed.mirrorCorrection === 'boolean') {
                cameraPreference.mirrorCorrection = parsed.mirrorCorrection;
            }
            if (parsed.facingMode === 'user' || parsed.facingMode === 'environment') {
                cameraPreference.facingMode = parsed.facingMode;
            }
        } catch (e) {
            // Abaikan jika browser memblokir storage.
        }
    }

    function saveCameraPreference() {
        try {
            localStorage.setItem(CAMERA_PREF_KEY, JSON.stringify(cameraPreference));
        } catch (e) {
            // Abaikan jika browser memblokir storage.
        }
    }

    function applyCameraPreviewStyle() {
        const transformValue = shouldMirror() ? 'scaleX(-1)' : 'scaleX(1)';
        const filterValue = cameraPreference.beautyEffect
            ? 'brightness(1.05) contrast(1.04) saturate(1.08)'
            : 'none';

        const mediaEls = document.querySelectorAll('.my_camera video, .my_camera canvas');
        mediaEls.forEach(function(el) {
            el.style.setProperty('transform', transformValue, 'important');
            el.style.setProperty('filter', filterValue, 'important');
        });
    }

    function syncCameraToggleUI() {
        const beautyToggle = document.getElementById('toggle_beauty_effect');
        const mirrorToggle = document.getElementById('toggle_mirror_correction');
        const mirrorLabel = document.getElementById('label_mirror_correction');
        const flipBtn = document.getElementById('btn_flip_camera');
        const flipLabel = document.getElementById('flip_camera_label');
        const noteEl = document.getElementById('camera_controls_note');
        const backMode = isBackCamera();

        if (beautyToggle) {
            beautyToggle.checked = cameraPreference.beautyEffect;
        }
        if (mirrorToggle) {
            mirrorToggle.checked = cameraPreference.mirrorCorrection;
            mirrorToggle.disabled = backMode;
        }
        if (mirrorLabel) {
            mirrorLabel.classList.toggle('is-disabled', backMode);
        }
        if (flipBtn) {
            flipBtn.classList.toggle('is-back', backMode);
            flipBtn.title = backMode ? 'Ganti ke Kamera Depan' : 'Ganti ke Kamera Belakang';
        }
        if (flipLabel) {
            flipLabel.textContent = backMode ? 'Kamera Belakang' : 'Kamera Depan';
        }
        if (noteEl) {
            noteEl.textContent = backMode
                ? 'Mode kamera belakang: mirror nonaktif & konfirmasi absen otomatis diterima (1x tekan).'
                : 'Mirror Correction aktif: preview tidak terbalik. Nonaktif: mode cermin.';
        }
    }

    function bindCameraToggleEvents() {
        const beautyToggle = document.getElementById('toggle_beauty_effect');
        const mirrorToggle = document.getElementById('toggle_mirror_correction');
        const flipBtn = document.getElementById('btn_flip_camera');

        if (beautyToggle) {
            beautyToggle.addEventListener('change', function() {
                cameraPreference.beautyEffect = beautyToggle.checked;
                saveCameraPreference();
                applyCameraPreviewStyle();
            });
        }

        if (mirrorToggle) {
            mirrorToggle.addEventListener('change', function() {
                cameraPreference.mirrorCorrection = mirrorToggle.checked;
                saveCameraPreference();
                applyCameraPreviewStyle();
            });
        }

        if (flipBtn) {
            flipBtn.addEventListener('click', function() {
                cameraPreference.facingMode = isBackCamera() ? 'user' : 'environment';
                saveCameraPreference();
                syncCameraToggleUI();
                initCamera();
            });
        }
    }

    function buildMapEmbedUrl(latitude, longitude, zoomLevel) {
        return 'https://maps.google.com/maps?q=' + encodeURIComponent(latitude + ',' + longitude) +
            '&z=' + (zoomLevel || 19) +
            '&output=embed';
    }

    function setLocationStatus(text) {
        const statusEl = document.getElementById('locationStatus');
        if (statusEl) {
            statusEl.textContent = text;
        }
    }

    let lastMapCoords = null;
    let activeGeoWatchId = null;
    let activeGeoSettleTimer = null;
    let activeGeoTimeoutTimer = null;
    let lastBestFix = null;

    const GPS_SAMPLE_WINDOW_MS = 4000;
    const GPS_MAX_WAIT_MS = 12000;
    const GPS_CACHE_MAX_AGE_MS = 60000;
    const GPS_GOOD_ACCURACY_M = 50;

    function isInsideBranchRadius(latitude, longitude) {
        const closest = findClosestBranch(parseFloat(latitude), parseFloat(longitude));
        if (!closest) {
            return false;
        }
        const allowedRadius = parseInt(closest.radius, 10) || 100;
        return closest.distance <= allowedRadius;
    }

    function pickBetterFix(currentBest, candidate) {
        if (!currentBest) {
            return candidate;
        }

        const candAcc = Number.isFinite(candidate.accuracy) ? candidate.accuracy : Infinity;
        const bestAcc = Number.isFinite(currentBest.accuracy) ? currentBest.accuracy : Infinity;
        const candInside = isInsideBranchRadius(candidate.latitude, candidate.longitude);
        const bestInside = isInsideBranchRadius(currentBest.latitude, currentBest.longitude);

        if (candInside && !bestInside && candAcc <= 150) {
            return candidate;
        }
        if (bestInside && !candInside && candAcc > bestAcc) {
            return currentBest;
        }
        if (candAcc < bestAcc) {
            return candidate;
        }
        if (candAcc <= 30 && bestAcc <= 30 && candidate.timestamp >= currentBest.timestamp) {
            return candidate;
        }
        return currentBest;
    }

    function stopLocationWatch() {
        if (activeGeoWatchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(activeGeoWatchId);
            activeGeoWatchId = null;
        }
        if (activeGeoSettleTimer !== null) {
            clearTimeout(activeGeoSettleTimer);
            activeGeoSettleTimer = null;
        }
        if (activeGeoTimeoutTimer !== null) {
            clearTimeout(activeGeoTimeoutTimer);
            activeGeoTimeoutTimer = null;
        }
    }

    function renderLocationPreview(latitude, longitude, accuracy, isRefining) {
        const mapEl = document.getElementById('showlokasi');
        if (!mapEl) {
            return;
        }

        const latNum = parseFloat(latitude);
        const lngNum = parseFloat(longitude);
        const movedEnough = !lastMapCoords ||
            calculateDistanceMeters(lastMapCoords.lat, lastMapCoords.lng, latNum, lngNum) > 15;

        if (!mapEl.querySelector('iframe') || movedEnough) {
            mapEl.innerHTML = '<iframe loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade" src="' +
                buildMapEmbedUrl(latitude, longitude, 19) + '"></iframe>';
            lastMapCoords = { lat: latNum, lng: lngNum };
        }

        const statusEl = document.getElementById('locationStatus');
        if (statusEl) {
            const accText = Number.isFinite(accuracy) ? 'Akurasi GPS ±' + Math.round(accuracy) + 'm.' : 'Lokasi terdeteksi.';
            const refiningText = isRefining ? ' (Mengunci akurasi GPS...)' : '';
            const closest = findClosestBranch(latNum, lngNum);
            if (closest) {
                const distMeter = Math.round(closest.distance);
                const allowedRadius = parseInt(closest.radius, 10) || 100;
                const isInside = closest.distance <= allowedRadius;
                const isAllowed = isInside || IS_EXEMPT_LUAR_RADIUS;
                const badgeColor = isAllowed ? '#067647' : '#b42318';
                const badgeBg = isAllowed ? '#dcfae6' : '#ffe4e8';
                const statusLabel = isInside ? 'Dalam Radius Kantor' : (IS_EXEMPT_LUAR_RADIUS ? 'Di Luar Radius (Bebas Radius)' : 'Di Luar Radius (Wajib Alasan)');
                statusEl.innerHTML = accText + refiningText + ' | Cabang terdekat: <b>' + closest.nama_cabang + '</b> (' + distMeter + 'm / maks ' + allowedRadius + 'm) ' +
                    '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:800;color:' + badgeColor + ';background:' + badgeBg + ';">' + statusLabel + '</span>';
            } else {
                statusEl.innerHTML = accText + refiningText;
            }
        }
    }

    function refreshLocation(onSuccess) {
        stopLocationWatch();

        if (!navigator.geolocation) {
            setLocationStatus('Browser tidak mendukung geolocation.');
            if (typeof onSuccess === 'function') {
                onSuccess(null, null, { message: 'Browser tidak mendukung geolocation.' });
            }
            return;
        }

        setLocationStatus('Membaca & mengunci lokasi GPS...');

        let bestFix = null;
        let finished = false;

        function finish(chosenFix, error) {
            if (finished) {
                return;
            }
            finished = true;
            stopLocationWatch();

            const now = Date.now();
            const freshCached = lastBestFix && (now - lastBestFix.timestamp <= GPS_CACHE_MAX_AGE_MS)
                ? lastBestFix
                : null;

            if (!chosenFix) {
                if (freshCached && (!error || error.code !== 1)) {
                    chosenFix = freshCached;
                } else {
                    setLocationStatus('Gagal membaca lokasi. Izinkan akses GPS lalu coba lagi.');
                    if (typeof onSuccess === 'function') {
                        onSuccess(null, null, error);
                    }
                    return;
                }
            } else if (freshCached) {
                chosenFix = pickBetterFix(freshCached, chosenFix);
            }

            lastBestFix = chosenFix;
            $('#latitude').val(chosenFix.latitude);
            $('#longitude').val(chosenFix.longitude);
            renderLocationPreview(chosenFix.latitude, chosenFix.longitude, chosenFix.accuracy, false);

            if (typeof onSuccess === 'function') {
                onSuccess(chosenFix.latitude, chosenFix.longitude);
            }
        }

        activeGeoTimeoutTimer = setTimeout(function() {
            finish(bestFix, bestFix ? null : { message: 'Timeout membaca GPS.' });
        }, GPS_MAX_WAIT_MS);

        // Sampling singkat via watchPosition agar bacaan kasar cell-tower/WiFi tidak langsung dipakai.
        activeGeoWatchId = navigator.geolocation.watchPosition(function(position) {
            const candidate = {
                latitude: position.coords.latitude,
                longitude: position.coords.longitude,
                accuracy: position.coords.accuracy,
                timestamp: Date.now()
            };

            bestFix = pickBetterFix(bestFix, candidate);
            $('#latitude').val(bestFix.latitude);
            $('#longitude').val(bestFix.longitude);

            const acc = Number.isFinite(bestFix.accuracy) ? bestFix.accuracy : Infinity;
            const noRadiusCheck = getSelectedJenisLokasi() === 'WFA' || IS_EXEMPT_LUAR_RADIUS || !LIST_CABANG.length;
            const lockedGood = acc <= GPS_GOOD_ACCURACY_M &&
                (noRadiusCheck || isInsideBranchRadius(bestFix.latitude, bestFix.longitude));

            if (lockedGood) {
                finish(bestFix, null);
                return;
            }

            renderLocationPreview(bestFix.latitude, bestFix.longitude, bestFix.accuracy, true);

            if (activeGeoSettleTimer === null) {
                activeGeoSettleTimer = setTimeout(function() {
                    finish(bestFix, null);
                }, GPS_SAMPLE_WINDOW_MS);
            }
        }, function(error) {
            if (error && error.code === 1) {
                finish(null, error);
                return;
            }
            if (bestFix) {
                finish(bestFix, null);
                return;
            }
            finish(null, error);
        }, {
            enableHighAccuracy: true,
            timeout: GPS_MAX_WAIT_MS,
            maximumAge: 0
        });
    }

    function initCamera() {
        const cameraEl = document.querySelector('.my_camera');
        if (!cameraEl) {
            return;
        }

        if (typeof Webcam === 'undefined') {
            cameraEl.innerHTML = '<div class="camera-placeholder"><i class="bx bx-camera-off"></i>Library kamera tidak termuat. Muat ulang halaman.</div>';
            return;
        }

        try {
            if (Webcam.loaded || Webcam.stream) {
                Webcam.reset();
            }
        } catch (e) {
            // Abaikan jika kamera belum aktif.
        }

        Webcam.set({
            width: 400,
            height: 300,
            image_format: 'jpeg',
            jpeg_quality: 92,
            force_flash: false,
            flip_horiz: false,
            constraints: {
                facingMode: cameraPreference.facingMode
            }
        });

        Webcam.off('live');
        Webcam.on('live', applyCameraPreviewStyle);
        Webcam.attach('.my_camera');
        setTimeout(applyCameraPreviewStyle, 60);
        setTimeout(applyCameraPreviewStyle, 240);
    }

    function applyBeautyEffect(dataUri, callback) {
        if (!dataUri) {
            callback('');
            return;
        }

        const mirrorActive = shouldMirror();
        if (!cameraPreference.beautyEffect && !mirrorActive) {
            callback(dataUri);
            return;
        }

        const img = new Image();
        img.onload = function() {
            const canvas = document.createElement('canvas');
            canvas.width = img.width;
            canvas.height = img.height;

            const ctx = canvas.getContext('2d');
            if (!ctx) {
                callback(dataUri);
                return;
            }

            if (mirrorActive) {
                ctx.save();
                ctx.translate(canvas.width, 0);
                ctx.scale(-1, 1);
            }

            ctx.filter = cameraPreference.beautyEffect
                ? 'brightness(1.06) contrast(1.05) saturate(1.08)'
                : 'none';
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

            if (mirrorActive) {
                ctx.restore();
            }

            if (cameraPreference.beautyEffect) {
                ctx.globalCompositeOperation = 'soft-light';
                ctx.fillStyle = 'rgba(255, 226, 206, 0.08)';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.globalCompositeOperation = 'source-over';
            }

            callback(canvas.toDataURL('image/jpeg', 0.92));
        };

        img.onerror = function() {
            callback(dataUri);
        };

        img.src = dataUri;
    }

    function takeSnapshot(callback) {
        if (typeof Webcam === 'undefined' || !document.querySelector('.my_camera')) {
            callback('');
            return;
        }

        Webcam.snap(function(dataUri) {
            const rawPhoto = dataUri || '';
            applyBeautyEffect(rawPhoto, function(enhancedPhoto) {
                const photoData = enhancedPhoto || rawPhoto;
                $('#imageData').val(photoData);
                callback(photoData);
            });
        });
    }

    function getSelectedJenisLokasi() {
        const hiddenLokasi = document.getElementById('jenis_lokasi_input');
        if (hiddenLokasi) {
            return hiddenLokasi.value || 'Kantor';
        }

        const selected = document.querySelector('input[name="jenis_lokasi"]:checked');
        if (selected) {
            return selected.value;
        }

        const hidden = document.querySelector('input[name="jenis_lokasi"]');
        return hidden ? hidden.value : 'Kantor';
    }

    function sendAttendanceAjax(latitude, longitude, imageData, alasanLuarRadius) {
        Swal.fire({
            title: 'Mengirim Absensi...',
            text: 'Mohon tunggu sebentar.',
            allowOutsideClick: false,
            didOpen: function() {
                Swal.showLoading();
            }
        });

        $.ajax({
            method: 'POST',
            url: 'absensi/addPhoto',
            dataType: 'JSON',
            data: {
                latitude: latitude,
                longitude: longitude,
                jenis_lokasi: getSelectedJenisLokasi(),
                imageData: imageData,
                alasan_luar_radius: alasanLuarRadius || '',
                csrf_token: token
            },
            success: function(resp) {
                handleResponse(resp);
            },
            error: function(xhr) {
                const isHtml = xhr.responseText && xhr.responseText.indexOf('<html') !== -1;
                if (xhr.status === 401 || xhr.status === 403 || isHtml) {
                    Swal.fire({
                        title: 'Sesi Berakhir',
                        text: 'Sesi login atau halaman sudah kedaluwarsa. Silakan login ulang lalu absen kembali.',
                        icon: 'warning',
                        confirmButtonText: 'Muat Ulang'
                    }).then(function() {
                        window.location.reload();
                    });
                    return;
                }
                if (xhr.status === 0) {
                    Swal.fire('Koneksi Terputus', 'Koneksi internet terputus. Periksa jaringan Anda lalu coba absen lagi.', 'error');
                    return;
                }
                Swal.fire('Gagal', 'Terjadi kesalahan saat mengirim data absensi (HTTP ' + xhr.status + ').', 'error');
            }
        });
    }

    function submitAttendance(latitude, longitude, imageData, alasanLuarRadius) {
        if (alasanLuarRadius || isBackCamera()) {
            sendAttendanceAjax(latitude, longitude, imageData, alasanLuarRadius || '');
            return;
        }

        Swal.fire({
            title: 'Konfirmasi Absensi',
            text: 'Pastikan Anda sudah berada di lokasi yang benar.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Proses',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (!result.value) {
                return;
            }
            sendAttendanceAjax(latitude, longitude, imageData, '');
        });
    }

    function proceedCaptureAndSubmit(latitude, longitude, alasanLuarRadius) {
        takeSnapshot(function(imageData) {
            if (!imageData) {
                Swal.fire('Kamera belum siap', 'Foto absensi belum berhasil diambil. Izinkan kamera lalu coba lagi.', 'warning');
                return;
            }
            submitAttendance(latitude, longitude, imageData, alasanLuarRadius);
        });
    }

    function handleAbsenClick() {
        if (IS_SIMULASI_JUMAT && !REAL_TODAY_IS_FRIDAY) {
            Swal.fire('Mode Simulasi', 'Ini mode simulasi tampilan Jumat. Proses absen nyata tetap mengikuti hari asli server.', 'info');
            return;
        }

        Swal.fire({
            title: 'Mengunci Lokasi GPS...',
            text: 'Mohon tunggu sebentar agar posisi GPS lebih akurat.',
            allowOutsideClick: false,
            didOpen: function() {
                Swal.showLoading();
            }
        });

        refreshLocation(function(latitude, longitude, error) {
            if (error || latitude === null || longitude === null) {
                Swal.fire('Lokasi tidak tersedia', 'Aktifkan GPS dan coba lagi.', 'warning');
                return;
            }

            // Cek radius multi-cabang sebelum ambil foto
            const isWfa = getSelectedJenisLokasi() === 'WFA';
            if (!isWfa && !IS_EXEMPT_LUAR_RADIUS && typeof LIST_CABANG !== 'undefined' && LIST_CABANG.length > 0) {
                const closest = findClosestBranch(latitude, longitude);
                if (closest) {
                    const distMeter = Math.round(closest.distance);
                    const allowedRadius = parseInt(closest.radius, 10) || 100;
                    if (closest.distance > allowedRadius) {
                        Swal.fire({
                            title: 'Absen di Luar Radius Kantor',
                            html: `<div class="text-left" style="font-size:13.5px;">
                                     <div class="alert alert-warning p-2 mb-3">
                                       <div><b>Cabang Terdekat:<\/b> ${closest.nama_cabang}<\/div>
                                       <div><b>Jarak Anda:<\/b> <span class="text-danger font-weight-bold">${distMeter} meter<\/span> (Maks: ${allowedRadius} meter)<\/div>
                                     <\/div>
                                     <p class="mb-2 text-muted">Untuk tugas luar / kunjungan (Teknisi, Marketing, dll), silakan masukkan alasan Anda di bawah. Absensi akan tercatat dengan status <b>Menunggu ACC General Affair<\/b>.<\/p>
                                     <label class="font-weight-bold mb-1">Alasan Absen di Luar Radius <span class="text-danger">*<\/span>:<\/label>
                                   <\/div>`,
                            input: 'textarea',
                            inputPlaceholder: 'Contoh: Kunjungan customer ke RSUD X / Troubleshooting alat di Klinik Y...',
                            inputAttributes: {
                                'aria-label': 'Alasan absen luar radius',
                                rows: 3
                            },
                            showCancelButton: true,
                            confirmButtonText: 'Lanjut Ambil Foto & Absen',
                            cancelButtonText: 'Batal',
                            confirmButtonColor: '#155eef',
                            inputValidator: function(value) {
                                if (!value || value.trim().length < 5) {
                                    return 'Wajib mengisi alasan minimal 5 karakter!';
                                }
                            }
                        }).then(function(result) {
                            if (result.value) {
                                proceedCaptureAndSubmit(latitude, longitude, result.value.trim());
                            }
                        });
                        return;
                    }
                }
            }

            Swal.close();
            proceedCaptureAndSubmit(latitude, longitude, '');
        });
    }

    function handleLihatPosisi() {
        const latitude = $('#latitudeuser').val();
        const longitude = $('#longitudeuser').val();

        if (!latitude || !longitude) {
            document.getElementById('dvMap').innerHTML = '';
            Swal.fire('Informasi', 'Lokasi absensi tidak ditemukan.', 'info');
            return;
        }

        $('#main-modal').modal();
        document.getElementById('dvMap').innerHTML = '<iframe style="overflow:hidden;height:100%;width:100%" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade" src="' +
            buildMapEmbedUrl(latitude, longitude, 21) + '"></iframe>';
    }

    document.addEventListener('DOMContentLoaded', function() {
        const wfaCheckbox = document.getElementById('check_wfa_mode');
        const jenisLokasiInput = document.getElementById('jenis_lokasi_input');
        const wfaCaption = document.getElementById('wfa_check_caption');

        loadCameraPreference();
        syncCameraToggleUI();
        bindCameraToggleEvents();

        if (wfaCheckbox && jenisLokasiInput) {
            const syncWfaValue = function() {
                const isWfa = wfaCheckbox.checked;
                jenisLokasiInput.value = isWfa ? 'WFA' : 'Kantor';
                if (wfaCaption) {
                    wfaCaption.textContent = 'Status lokasi kerja: ' + (isWfa ? 'WFA' : 'Kantor');
                }
            };

            wfaCheckbox.addEventListener('change', syncWfaValue);
            syncWfaValue();
        }

        initCamera();
        applyCameraPreviewStyle();

        if (HAS_ATTENDANCE_TODAY && SAVED_LATITUDE !== null && SAVED_LONGITUDE !== null) {
            $('#latitude').val(SAVED_LATITUDE);
            $('#longitude').val(SAVED_LONGITUDE);
            renderLocationPreview(SAVED_LATITUDE, SAVED_LONGITUDE, null);
            setLocationStatus('Lokasi dari data absensi yang sudah tersimpan.');
        } else {
            refreshLocation();

            if (HAS_ATTENDANCE_TODAY) {
                setLocationStatus('Lokasi absensi tersimpan tidak ditemukan. Menampilkan lokasi saat ini.');
            }
        }

        $(document).on('click', '.btn-segarkan', function() {
            refreshLocation();
        });

        $(document).on('click', '.btn-absen1', function() {
            handleAbsenClick();
        });

        $(document).on('click', '.btn-lihat-posisi', function() {
            handleLihatPosisi();
        });

        window.addEventListener('beforeunload', stopLocationWatch);
    });
})();
</script>


<?php include __DIR__ . '/v_pesan_akhir_tahun.php'; ?>
