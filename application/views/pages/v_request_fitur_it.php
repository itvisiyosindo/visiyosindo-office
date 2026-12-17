<?php
$statusMeta = [
    'baru'       => ['label' => 'Baru',       'cls' => 'badge-primary'],
    'diskusi'    => ['label' => 'Diskusi',    'cls' => 'badge-info'],
    'dikerjakan' => ['label' => 'Dikerjakan', 'cls' => 'badge-warning'],
    'selesai'    => ['label' => 'Selesai',    'cls' => 'badge-success'],
    'ditolak'    => ['label' => 'Ditolak',    'cls' => 'badge-danger'],
];
$prioMeta = [
    'normal' => ['label' => 'Normal', 'cls' => 'badge-secondary'],
    'tinggi' => ['label' => 'Tinggi', 'cls' => 'badge-warning'],
    'urgent' => ['label' => 'Urgent', 'cls' => 'badge-danger'],
];

$requestsById = [];
foreach ($requests as $r) {
    $requestsById[(int) $r->id] = [
        'id'                  => (int) $r->id,
        'kode_request'        => (string) $r->kode_request,
        'nama_fitur'          => (string) $r->nama_fitur,
        'tujuan'              => (string) $r->tujuan,
        'role_pengguna'       => (string) $r->role_pengguna,
        'pihak_terkait_ids'   => array_values((array) ($r->pihak_terkait_list ?? [])),
        'pihak_terkait_nama'  => (string) ($r->pihak_terkait_nama ?? ''),
        'alur_sistem'         => (string) $r->alur_sistem,
        'data_input'          => (string) $r->data_input,
        'data_output'         => (string) ($r->data_output ?? ''),
        'aturan_khusus'       => (string) ($r->aturan_khusus ?? ''),
        'integrasi_referensi' => (string) ($r->integrasi_referensi ?? ''),
        'link_drive'          => (string) ($r->link_drive ?? ''),
        'prioritas'           => (string) $r->prioritas,
        'status'              => (string) $r->status,
        'catatan_it'          => (string) ($r->catatan_it ?? ''),
        'created_by'          => (int) $r->created_by,
        'pemohon_nama'        => (string) ($r->pemohon_nama ?: $r->created_by_nama ?: '-'),
        'pemohon_divisi'      => (string) ($r->pemohon_divisi ?? ''),
        'created_at'          => (string) $r->created_at,
        'prompt'              => (string) ($prompt_map[(int) $r->id] ?? ''),
    ];
}
?>

<style>
    .rfi-card { border: 1px solid #e2e8f0; border-radius: 10px; transition: box-shadow .15s ease; }
    .rfi-card:hover { box-shadow: 0 4px 14px rgba(15, 23, 42, .07); }
    .rfi-section-title { font-size: 13px; font-weight: 700; color: #1e293b; border-left: 3px solid #0ea5e9; padding-left: 8px; margin: 14px 0 8px; }
    .rfi-prompt-box { background: #0f172a; color: #e2e8f0; border-radius: 8px; padding: 12px 14px; font-family: Consolas, Monaco, monospace; font-size: 12px; white-space: pre-wrap; max-height: 360px; overflow-y: auto; }
    .rfi-filter-pills .btn { border-radius: 20px; font-size: 12px; padding: 4px 12px; }
    .rfi-meta { font-size: 12px; color: #64748b; }
</style>

<header class="page-header">
    <h2>Minta Fitur ke IT</h2>
    <div class="right-wrapper text-right">
        <ol class="breadcrumbs">
            <li><a href="<?= base_url('dashboard') ?>"><i class="fas fa-home"></i></a></li>
            <li><span>Minta Fitur ke IT</span></li>
        </ol>
        <span class="sidebar-right-toggle"></span>
    </div>
</header>

<?php if ($this->session->flashdata('req_it_success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle mr-1"></i>
        <?= htmlspecialchars($this->session->flashdata('req_it_success'), ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
<?php endif; ?>
<?php if ($this->session->flashdata('req_it_error')): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle mr-1"></i>
        <?= htmlspecialchars($this->session->flashdata('req_it_error'), ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-body py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
            <div>
                <h5 class="font-weight-bold text-dark mb-1">
                    <i class="fas fa-lightbulb text-warning mr-1"></i> Pengajuan Fitur &amp; Alur Sistem ke Tim IT
                </h5>
                <div class="rfi-meta">
                    Tulis alur sistem sesuai template di bawah agar tim IT bisa langsung memproses atau mendiskusikannya di Chat Office.
                </div>
            </div>
            <div>
                <button type="button" class="btn btn-primary font-weight-bold" id="btnOpenNewReq">
                    <i class="fas fa-plus mr-1"></i> Minta Fitur Baru
                </button>
            </div>
        </div>

        <hr class="my-3">

        <form method="get" action="<?= base_url('request_fitur_it') ?>" class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
            <div class="rfi-filter-pills d-flex flex-wrap" style="gap: 6px;">
                <a href="<?= base_url('request_fitur_it') ?>" class="btn <?= ($filter_status === '' && !$filter_mine) ? 'btn-dark' : 'btn-outline-secondary' ?>">
                    Semua (<?= (int) ($counts['all'] ?? 0) ?>)
                </a>
                <?php foreach ($statusMeta as $stKey => $stInfo): ?>
                    <a href="<?= base_url('request_fitur_it?status=' . $stKey) ?>" class="btn <?= $filter_status === $stKey ? 'btn-primary' : 'btn-outline-secondary' ?>">
                        <?= $stInfo['label'] ?> (<?= (int) ($counts[$stKey] ?? 0) ?>)
                    </a>
                <?php endforeach; ?>
                <a href="<?= base_url('request_fitur_it?mine=1') ?>" class="btn <?= $filter_mine ? 'btn-info' : 'btn-outline-info' ?>">
                    <i class="fas fa-user mr-1"></i> Pengajuan Saya
                </a>
            </div>
            <div class="input-group input-group-sm" style="max-width: 280px;">
                <?php if ($filter_status !== ''): ?>
                    <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <?php if ($filter_mine): ?>
                    <input type="hidden" name="mine" value="1">
                <?php endif; ?>
                <input type="text" name="q" class="form-control" placeholder="Cari kode, fitur, pemohon..." value="<?= htmlspecialchars($filter_q, ENT_QUOTES, 'UTF-8') ?>">
                <div class="input-group-append">
                    <button class="btn btn-secondary" type="submit"><i class="fas fa-search"></i></button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if (empty($requests)): ?>
    <div class="card">
        <div class="card-body text-center py-5 text-muted">
            <i class="fas fa-inbox fa-3x mb-3" style="opacity:.35;"></i>
            <p class="mb-2">Belum ada pengajuan fitur yang cocok.</p>
            <button type="button" class="btn btn-primary btn-sm" onclick="$('#btnOpenNewReq').trigger('click')">
                <i class="fas fa-plus mr-1"></i> Buat Pengajuan Pertama
            </button>
        </div>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($requests as $r):
            $st = $statusMeta[$r->status] ?? ['label' => $r->status, 'cls' => 'badge-secondary'];
            $pr = $prioMeta[$r->prioritas] ?? ['label' => $r->prioritas, 'cls' => 'badge-secondary'];
            $canEdit   = $is_it || ((int) $r->created_by === (int) $current_uid && in_array($r->status, ['baru', 'diskusi'], true));
            $canDelete = $is_it || ((int) $r->created_by === (int) $current_uid && $r->status === 'baru');
            $pemohon   = trim((string) ($r->pemohon_nama ?: $r->created_by_nama ?: '-'));
            $divisi    = trim((string) ($r->pemohon_divisi ?? ''));

            $suggMembers = array_values(array_unique(array_filter(array_merge(
                [(int) $r->created_by],
                (array) ($r->pihak_terkait_list ?? [])
            ))));

            $chatOpts = json_encode([
                'ref_type'          => 'request_fitur_it',
                'ref_id'            => (string) $r->id,
                'title'             => 'Fitur IT: ' . (string) $r->nama_fitur,
                'ref_label'         => trim($r->kode_request . ' - ' . $r->nama_fitur),
                'ref_url'           => 'request_fitur_it?open=' . (int) $r->id,
                'description'       => mb_substr(trim((string) $r->tujuan), 0, 240),
                'suggested_members' => $suggMembers,
            ], JSON_UNESCAPED_UNICODE);
        ?>
        <div class="col-lg-6 mb-3">
            <div class="card rfi-card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap:6px;">
                        <div class="d-flex flex-wrap align-items-center" style="gap:5px;">
                            <span class="badge badge-dark"><?= htmlspecialchars($r->kode_request, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="badge <?= $st['cls'] ?>"><?= $st['label'] ?></span>
                            <span class="badge <?= $pr['cls'] ?>">Prioritas: <?= $pr['label'] ?></span>
                        </div>
                        <span class="rfi-meta"><?= date('d M Y H:i', strtotime($r->created_at)) ?></span>
                    </div>

                    <h5 class="font-weight-bold text-dark mb-1">
                        <?= htmlspecialchars($r->nama_fitur, ENT_QUOTES, 'UTF-8') ?>
                    </h5>
                    <div class="rfi-meta mb-2">
                        <i class="fas fa-user mr-1"></i> <?= htmlspecialchars($pemohon, ENT_QUOTES, 'UTF-8') ?>
                        <?= $divisi !== '' ? ' (' . htmlspecialchars($divisi, ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                        &nbsp;&bull;&nbsp;
                        <i class="fas fa-users mr-1"></i> Role: <?= htmlspecialchars($r->role_pengguna, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                    <p class="text-dark small mb-2" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                        <strong>Tujuan:</strong> <?= htmlspecialchars($r->tujuan, ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <?php if (!empty($r->pihak_terkait_names)): ?>
                        <div class="mb-2 d-flex flex-wrap align-items-center" style="gap:4px;">
                            <span class="rfi-meta mr-1"><i class="fas fa-handshake mr-1"></i>Pihak Terkait:</span>
                            <?php foreach ($r->pihak_terkait_names as $pNama): ?>
                                <span class="badge badge-light border text-dark font-weight-normal"><?= htmlspecialchars($pNama, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($r->link_drive)): ?>
                        <div class="mb-2">
                            <a href="<?= htmlspecialchars($r->link_drive, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="badge badge-light border text-primary py-1 px-2">
                                <i class="fab fa-google-drive mr-1 text-success"></i> Lampiran Google Drive <i class="fas fa-external-link-alt ml-1" style="font-size:10px;"></i>
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($r->catatan_it)): ?>
                        <div class="small px-2 py-1 mb-2 rounded" style="background:#f0f9ff; border:1px solid #bae6fd; color:#0369a1;">
                            <strong>Catatan IT:</strong> <?= htmlspecialchars($r->catatan_it, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <div class="mt-auto pt-2 border-top d-flex flex-wrap align-items-center justify-content-between" style="gap:6px;">
                        <div class="d-flex flex-wrap" style="gap:6px;">
                            <button type="button" class="btn btn-outline-dark btn-sm font-weight-bold btn-detail-req" data-id="<?= (int) $r->id ?>">
                                <i class="fas fa-eye mr-1"></i> <?= $is_it ? 'Detail &amp; Prompt' : 'Lihat Detail' ?>
                            </button>
                            <button type="button" class="btn btn-primary btn-sm font-weight-bold" onclick="window.openInternalChatForRef && window.openInternalChatForRef(<?= htmlspecialchars($chatOpts, ENT_QUOTES, 'UTF-8') ?>)">
                                <i class="fas fa-comments mr-1"></i> Diskusikan di Chat Office
                            </button>
                        </div>
                        <div class="d-flex" style="gap:4px;">
                            <?php if ($canEdit): ?>
                                <button type="button" class="btn btn-outline-secondary btn-sm btn-edit-req" data-id="<?= (int) $r->id ?>" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                            <?php endif; ?>
                            <?php if ($canDelete): ?>
                                <a href="<?= base_url('request_fitur_it/delete/' . (int) $r->id) ?>" class="btn btn-outline-danger btn-sm" title="Hapus" onclick="return confirm('Hapus pengajuan fitur ini?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- MODAL FORM BUAT / EDIT REQUEST -->
<div class="modal fade" id="modalFormReq" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <form method="post" action="<?= base_url('request_fitur_it/save') ?>" class="modal-content">
            <input type="hidden" name="id" id="rfi-id" value="0">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title font-weight-bold" id="rfi-form-title">
                    <i class="fas fa-lightbulb mr-1"></i> Minta Fitur Baru ke IT
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="rfi-section-title mt-0">1. Info Singkat</div>
                <div class="form-row">
                    <div class="form-group col-md-8">
                        <label class="font-weight-bold small">Nama Fitur / Tugas <span class="text-danger">*</span></label>
                        <input type="text" name="nama_fitur" id="rfi-nama" class="form-control" required maxlength="200" placeholder="Contoh: Form Pengajuan Cuti Karyawan">
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold small">Prioritas</label>
                        <select name="prioritas" id="rfi-prioritas" class="form-control">
                            <option value="normal">Normal</option>
                            <option value="tinggi">Tinggi</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold small">Tujuan <span class="text-danger">*</span></label>
                    <textarea name="tujuan" id="rfi-tujuan" class="form-control" rows="2" required placeholder="Contoh: Mengganti pengajuan lewat WA supaya data cuti terekap otomatis dan mudah dicek HRD"></textarea>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold small">Siapa saja penggunanya (Role) <span class="text-danger">*</span></label>
                    <input type="text" name="role_pengguna" id="rfi-role" class="form-control" required maxlength="255" placeholder="Contoh: Karyawan, Manager Divisi, HRD">
                </div>
                <div class="form-group">
                    <label class="font-weight-bold small">Pihak Terkait (Bisa pilih lebih dari 1, opsional)</label>
                    <select name="pihak_terkait_ids[]" id="rfi-pihak-terkait" class="form-control" multiple="multiple" style="width:100%;">
                        <?php foreach ((array) ($users ?? []) as $u): ?>
                            <option value="<?= (int) $u->pengguna_id ?>">
                                <?= htmlspecialchars(trim((string) $u->nama) . (!empty($u->nama_divisi) ? ' (' . $u->nama_divisi . ')' : ''), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted">Orang yang dipilih otomatis ikut disarankan saat klik "Diskusikan di Chat Office".</small>
                </div>

                <div class="rfi-section-title">2. Alur Sistem (Urutan dari Awal sampai Selesai)</div>
                <div class="form-group">
                    <label class="font-weight-bold small">Langkah per langkah <span class="text-danger">*</span></label>
                    <textarea name="alur_sistem" id="rfi-alur" class="form-control" rows="5" required placeholder="1. Karyawan mengisi form pengajuan -> status jadi Menunggu Approval&#10;2. Manager mengecek pengajuan:&#10;   - Jika Setuju -> lanjut ke HRD&#10;   - Jika Ditolak -> kembali ke Karyawan beserta alasan&#10;3. Hasil Akhir: status Disetujui/Ditolak, notif WA terkirim, saldo cuti terpotong"></textarea>
                </div>

                <div class="rfi-section-title">3. Data yang Masuk &amp; Keluar</div>
                <div class="form-group">
                    <label class="font-weight-bold small">Data yang diisi (Input) <span class="text-danger">*</span></label>
                    <textarea name="data_input" id="rfi-input" class="form-control" rows="2" required placeholder="Contoh: Nama, Tanggal Mulai, Tanggal Selesai, Alasan, Upload Surat Dokter (opsional)"></textarea>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold small">Hasil / Laporan (Output)</label>
                    <textarea name="data_output" id="rfi-output" class="form-control" rows="2" placeholder="Contoh: Status pengajuan, Rekap bulanan format Excel / PDF"></textarea>
                </div>

                <div class="rfi-section-title">4. Aturan &amp; Kondisi Khusus</div>
                <div class="form-group">
                    <textarea name="aturan_khusus" id="rfi-aturan" class="form-control" rows="3" placeholder="Contoh:&#10;- Pengajuan minimal H-3 sebelum tanggal cuti&#10;- Jika sisa cuti 0, tidak bisa submit&#10;- Manager hanya bisa lihat pengajuan divisinya sendiri"></textarea>
                </div>

                <div class="rfi-section-title">5. Tambahan / Referensi (Opsional)</div>
                <div class="form-group">
                    <label class="font-weight-bold small"><i class="fab fa-google-drive text-success mr-1"></i> Link Google Drive (Contoh Form / Excel / Mockup / Dokumen)</label>
                    <input type="url" name="link_drive" id="rfi-link-drive" class="form-control" placeholder="https://drive.google.com/file/d/...">
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold small">Notifikasi / Integrasi / Catatan Lain</label>
                    <textarea name="integrasi_referensi" id="rfi-integrasi" class="form-control" rows="2" placeholder="Contoh: Kirim notif WA ke grup HRD, atau terhubung dengan modul Inventory"></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary font-weight-bold">
                    <i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Kirim ke IT
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL DETAIL, COPY PROMPT AI & UPDATE STATUS IT -->
<div class="modal fade" id="modalDetailReq" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2">
                <div>
                    <span class="badge badge-info mr-1" id="det-kode"></span>
                    <span class="font-weight-bold" id="det-nama"></span>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
                    <div class="rfi-meta" id="det-meta"></div>
                    <div class="d-flex flex-wrap" style="gap:6px;">
                        <a href="#" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm font-weight-bold d-none" id="btnDetDrive">
                            <i class="fab fa-google-drive mr-1"></i> Buka Google Drive
                        </a>
                        <?php if ($is_it): ?>
                            <button type="button" class="btn btn-success btn-sm font-weight-bold" id="btnCopyPrompt">
                                <i class="fas fa-copy mr-1"></i> Copy Prompt AI
                            </button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="btnDetChat">
                            <i class="fas fa-comments mr-1"></i> Diskusikan di Chat Office
                        </button>
                    </div>
                </div>

                <?php if ($is_it): ?>
                    <div class="rfi-section-title">Teks Siap Paste ke Prompt AI</div>
                    <div class="rfi-prompt-box" id="det-prompt"></div>
                <?php else: ?>
                    <div class="rfi-section-title">1. Info Singkat</div>
                    <div class="small mb-2"><strong>Tujuan:</strong> <span id="det-tujuan" style="white-space:pre-line;"></span></div>
                    <div class="small mb-2"><strong>Pengguna (Role):</strong> <span id="det-role"></span></div>
                    <div class="small mb-2"><strong>Pihak Terkait:</strong> <span id="det-pihak-terkait"></span></div>

                    <div class="rfi-section-title">2. Alur Sistem</div>
                    <div class="small mb-2" id="det-alur" style="white-space:pre-line;"></div>

                    <div class="rfi-section-title">3. Data Masuk &amp; Keluar</div>
                    <div class="small mb-1"><strong>Input:</strong> <span id="det-input" style="white-space:pre-line;"></span></div>
                    <div class="small mb-2"><strong>Output:</strong> <span id="det-output" style="white-space:pre-line;"></span></div>

                    <div class="rfi-section-title">4. Aturan &amp; Kondisi Khusus</div>
                    <div class="small mb-2" id="det-aturan" style="white-space:pre-line;"></div>

                    <div class="rfi-section-title">5. Tambahan / Referensi</div>
                    <div class="small mb-2" id="det-integrasi" style="white-space:pre-line;"></div>
                <?php endif; ?>

                <?php if ($is_it): ?>
                    <hr>
                    <form method="post" action="<?= base_url('request_fitur_it/update_status') ?>">
                        <input type="hidden" name="id" id="det-status-id" value="0">
                        <div class="rfi-section-title mt-0">Update Status (Khusus Tim IT)</div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label class="small font-weight-bold">Status</label>
                                <select name="status" id="det-status-select" class="form-control form-control-sm">
                                    <?php foreach ($statusMeta as $stKey => $stInfo): ?>
                                        <option value="<?= $stKey ?>"><?= $stInfo['label'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group col-md-8">
                                <label class="small font-weight-bold">Catatan IT (estimasi / feedback / alasan)</label>
                                <input type="text" name="catatan_it" id="det-catatan-it" class="form-control form-control-sm" placeholder="Contoh: Sudah masuk antrian minggu ini">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-dark btn-sm font-weight-bold">
                            <i class="fas fa-save mr-1"></i> Simpan Status IT
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var DATA = <?= json_encode($requestsById, JSON_UNESCAPED_UNICODE) ?>;
    var OPEN_ID = <?= (int) $open_id ?>;
    var activeDetail = null;

    function resetForm() {
        $('#rfi-id').val(0);
        $('#rfi-form-title').html('<i class="fas fa-lightbulb mr-1"></i> Minta Fitur Baru ke IT');
        $('#rfi-nama, #rfi-tujuan, #rfi-role, #rfi-alur, #rfi-input, #rfi-output, #rfi-aturan, #rfi-integrasi, #rfi-link-drive').val('');
        $('#rfi-pihak-terkait').val([]).trigger('change');
        $('#rfi-prioritas').val('normal');
    }

    function openDetail(id) {
        var item = DATA[id];
        if (!item) return;
        activeDetail = item;
        $('#det-kode').text(item.kode_request);
        $('#det-nama').text(item.nama_fitur);
        $('#det-meta').text('Pemohon: ' + item.pemohon_nama + (item.pemohon_divisi ? ' (' + item.pemohon_divisi + ')' : '') + ' • ' + item.created_at);
        $('#det-prompt').text(item.prompt);
        $('#det-tujuan').text(item.tujuan || '-');
        $('#det-role').text(item.role_pengguna || '-');
        $('#det-pihak-terkait').text(item.pihak_terkait_nama || '-');
        $('#det-alur').text(item.alur_sistem || '-');
        $('#det-input').text(item.data_input || '-');
        $('#det-output').text(item.data_output || '-');
        $('#det-aturan').text(item.aturan_khusus || '-');
        $('#det-integrasi').text(item.integrasi_referensi || '-');
        if (item.link_drive) {
            $('#btnDetDrive').attr('href', item.link_drive).removeClass('d-none');
        } else {
            $('#btnDetDrive').attr('href', '#').addClass('d-none');
        }
        $('#det-status-id').val(item.id);
        $('#det-status-select').val(item.status);
        $('#det-catatan-it').val(item.catatan_it);
        $('#modalDetailReq').modal('show');
    }

    document.addEventListener('DOMContentLoaded', function() {
        if ($.fn && $.fn.select2) {
            $('#rfi-pihak-terkait').select2({
                dropdownParent: $('#modalFormReq'),
                width: '100%',
                placeholder: 'Pilih 1 atau lebih karyawan terkait (opsional)...',
                allowClear: true
            });
        }

        $('#btnOpenNewReq').on('click', function() {
            resetForm();
            $('#modalFormReq').modal('show');
        });

        $(document).on('click', '.btn-edit-req', function() {
            var item = DATA[$(this).data('id')];
            if (!item) return;
            $('#rfi-id').val(item.id);
            $('#rfi-form-title').html('<i class="fas fa-edit mr-1"></i> Edit Pengajuan: ' + item.kode_request);
            $('#rfi-nama').val(item.nama_fitur);
            $('#rfi-prioritas').val(item.prioritas);
            $('#rfi-tujuan').val(item.tujuan);
            $('#rfi-role').val(item.role_pengguna);
            $('#rfi-pihak-terkait').val((item.pihak_terkait_ids || []).map(String)).trigger('change');
            $('#rfi-alur').val(item.alur_sistem);
            $('#rfi-input').val(item.data_input);
            $('#rfi-output').val(item.data_output);
            $('#rfi-aturan').val(item.aturan_khusus);
            $('#rfi-integrasi').val(item.integrasi_referensi);
            $('#rfi-link-drive').val(item.link_drive);
            $('#modalFormReq').modal('show');
        });

        $(document).on('click', '.btn-detail-req', function() {
            openDetail($(this).data('id'));
        });

        $('#btnCopyPrompt').on('click', function() {
            if (!activeDetail) return;
            var text = activeDetail.prompt || '';
            var $btn = $(this);
            function done() {
                var orig = $btn.html();
                $btn.html('<i class="fas fa-check mr-1"></i> Tersalin!');
                setTimeout(function() { $btn.html(orig); }, 1800);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(function() {
                    var ta = document.createElement('textarea');
                    ta.value = text;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    done();
                });
            } else {
                var ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                done();
            }
        });

        $('#btnDetChat').on('click', function() {
            if (!activeDetail || !window.openInternalChatForRef) return;
            $('#modalDetailReq').modal('hide');
            var members = [];
            if (activeDetail.created_by) members.push(activeDetail.created_by);
            (activeDetail.pihak_terkait_ids || []).forEach(function(uid) {
                if (uid && members.indexOf(uid) === -1) members.push(uid);
            });
            window.openInternalChatForRef({
                ref_type: 'request_fitur_it',
                ref_id: String(activeDetail.id),
                title: 'Fitur IT: ' + activeDetail.nama_fitur,
                ref_label: activeDetail.kode_request + ' - ' + activeDetail.nama_fitur,
                ref_url: 'request_fitur_it?open=' + activeDetail.id,
                description: (activeDetail.tujuan || '').slice(0, 240),
                suggested_members: members
            });
        });

        if (OPEN_ID > 0 && DATA[OPEN_ID]) {
            openDetail(OPEN_ID);
        }
    });
})();
</script>
