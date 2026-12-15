<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Piutang_macet
 * Menu Office: Tracking Piutang Macet, Upload Bukti Bayar + ACC Accounting, & Keterangan Pernyataan Customer
 */
class Piutang_macet extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_piutang_macet', 'md_piutang_macet');
    }

    private function _requirePageAccess()
    {
        if (!sessPenggunaId() || !canAccessPiutangMacet()) {
            redirect(base_url('dashboard'));
        }
    }

    private function _requireAjaxAccess()
    {
        if (!sessPenggunaId() || !canAccessPiutangMacet()) {
            ajaxReturnDie('error', 'Akses ditolak: Khusus Marketing, CRO, Legal, Accounting, atau Administrator.');
        }
    }

    private function _resolveUserRole()
    {
        if (isAdmin()) {
            return 'ADMIN';
        }
        if (isAccountingUser()) {
            return 'ACCOUNTING';
        }
        if (isCRO()) {
            return 'CRO';
        }
        if (isLegalUser()) {
            return 'LEGAL';
        }
        if (isTeamMarketing() || isMarketing()) {
            return 'MARKETING';
        }
        return 'USER';
    }

    private function _canUploadBukti()
    {
        return canAccessPiutangMacet();
    }

    private function _canAccBukti()
    {
        return (isAdmin() || isAccountingUser());
    }

    private function _canAddKeterangan()
    {
        return (isAdmin() || isCRO() || isTeamMarketing() || isMarketing() || isLegalUser());
    }

    public function index()
    {
        $this->_requirePageAccess();
        if (!empty($this->md_piutang_macet->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Tracking Piutang Macet: ' . htmlspecialchars($this->md_piutang_macet->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']         = 'home';
        $page_data['page_name']      = 'v_piutang_macet';
        $page_data['page_title']     = 'Tracking Piutang Macet';
        $page_data['page_desc']      = 'Pengecekan customer macet, jadwal pembayaran, bukti pembayaran (ACC Accounting), dan pernyataan customer';
        $page_data['customers']      = $this->md_piutang_macet->getCustomerFilterOptions();
        $page_data['user_role']      = $this->_resolveUserRole();
        $page_data['can_upload']     = $this->_canUploadBukti();
        $page_data['can_acc']        = $this->_canAccBukti();
        $page_data['can_keterangan'] = $this->_canAddKeterangan();

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_piutang_macet->getPiutangList([
            'mode'        => trim((string) $this->input->get_post('mode', true)) ?: 'macet',
            'id_customer' => (int) $this->input->get_post('id_customer', true),
            'search'      => trim((string) $this->input->get_post('search', true)),
        ]);
        ajaxReturnDie('success', 'OK', $res);
    }

    public function ajax_detail($idInvoice = 0)
    {
        $this->_requireAjaxAccess();
        $inv = $this->md_piutang_macet->getInvoiceSummary((int) $idInvoice);
        if (!$inv) {
            ajaxReturnDie('error', 'Data invoice tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', [
            'invoice'    => $inv,
            'bukti'      => $this->md_piutang_macet->getBuktiByInvoice((int) $idInvoice),
            'keterangan' => $this->md_piutang_macet->getKeteranganByInvoice((int) $idInvoice),
        ]);
    }

    public function ajax_upload_bukti()
    {
        $this->_requireAjaxAccess();
        if (!$this->_canUploadBukti()) {
            ajaxReturnDie('error', 'Anda tidak memiliki izin upload bukti pembayaran.');
        }

        $idInvoice = (int) $this->input->post('id_invoice', true);
        $tglBayar  = trim((string) $this->input->post('tgl_bayar', true));
        $nominal   = Md_piutang_macet::parseNominal($this->input->post('nominal_bayar', true));
        $catatan   = trim((string) $this->input->post('keterangan', true));

        $inv = $this->md_piutang_macet->getInvoiceSummary($idInvoice);
        if (!$inv) {
            ajaxReturnDie('error', 'Invoice tidak ditemukan.');
        }
        if ($tglBayar === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglBayar)) {
            ajaxReturnDie('error', 'Tanggal pembayaran tidak valid.');
        }
        if ($nominal <= 0) {
            ajaxReturnDie('error', 'Nominal pembayaran harus lebih dari 0.');
        }
        if (empty($_FILES['file_bukti']['name']) || (int) $_FILES['file_bukti']['error'] !== UPLOAD_ERR_OK) {
            ajaxReturnDie('error', 'File bukti pembayaran wajib diunggah.');
        }

        $maxBytes = 5 * 1024 * 1024;
        if ((int) $_FILES['file_bukti']['size'] > $maxBytes) {
            ajaxReturnDie('error', 'Ukuran file maksimal 5 MB.');
        }

        $origName = (string) $_FILES['file_bukti']['name'];
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        if (!in_array($ext, $allowedExt, true)) {
            ajaxReturnDie('error', 'Format file harus JPG, PNG, WEBP, atau PDF.');
        }

        // Validasi MIME asli file pada trust boundary
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $fi ? finfo_file($fi, $_FILES['file_bukti']['tmp_name']) : '';
            if ($fi) {
                finfo_close($fi);
            }
            if (!in_array($mime, $allowedMimes, true)) {
                ajaxReturnDie('error', 'Tipe isi file tidak sesuai format gambar/PDF yang diizinkan.');
            }
        }

        $uploadDir = FCPATH . 'uploads/piutang_macet/';
        if (!is_dir($uploadDir)) {
            if (!@mkdir($uploadDir, 0755, true)) {
                ajaxReturnDie('error', 'Gagal membuat folder upload bukti pembayaran.');
            }
            @file_put_contents($uploadDir . 'index.html', '');
        }

        $safeName = 'bukti_' . $idInvoice . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destPath = $uploadDir . $safeName;
        if (!@move_uploaded_file($_FILES['file_bukti']['tmp_name'], $destPath)) {
            ajaxReturnDie('error', 'Gagal menyimpan file bukti pembayaran.');
        }

        $uid = (int) sessPenggunaId();
        $uname = (string) sessNama();
        $role = $this->_resolveUserRole();
        $statusAcc = Md_piutang_macet::initialApprovalStatus($role);

        $insertData = [
            'id_invoice'       => $idInvoice,
            'id_customer'      => (int) $inv->id_customer,
            'tgl_bayar'        => $tglBayar,
            'nominal_bayar'    => $nominal,
            'file_bukti'       => 'uploads/piutang_macet/' . $safeName,
            'file_nama_asli'   => substr(basename($origName), 0, 250),
            'keterangan'       => $catatan !== '' ? $catatan : null,
            'uploaded_by'      => $uid,
            'uploaded_by_name' => $uname,
            'uploaded_by_role' => $role,
            'status_acc'       => $statusAcc,
            'acc_by'           => $statusAcc === 'APPROVED' ? $uid : null,
            'acc_by_name'      => $statusAcc === 'APPROVED' ? $uname : null,
            'acc_at'           => $statusAcc === 'APPROVED' ? date('Y-m-d H:i:s') : null,
            'acc_note'         => $statusAcc === 'APPROVED' ? 'Diupload langsung oleh Tim Accounting' : null,
            'created_at'       => date('Y-m-d H:i:s'),
        ];

        $newId = $this->md_piutang_macet->insertBukti($insertData);
        if ($newId <= 0) {
            @unlink($destPath);
            ajaxReturnDie('error', 'Gagal menyimpan data bukti pembayaran ke database.');
        }

        if (function_exists('addLog')) {
            addLog('Tracking Piutang Macet', 'Upload bukti pembayaran invoice ' . $inv->no_invoice . ' (' . $statusAcc . ')');
        }

        $msg = $statusAcc === 'APPROVED'
            ? 'Bukti pembayaran berhasil diunggah dan langsung terverifikasi Accounting.'
            : 'Bukti pembayaran berhasil diunggah dan menunggu ACC Tim Accounting.';
        ajaxReturnDie('success', $msg, ['id' => $newId, 'status_acc' => $statusAcc]);
    }

    public function ajax_acc_bukti()
    {
        $this->_requireAjaxAccess();
        if (!$this->_canAccBukti()) {
            ajaxReturnDie('error', 'Akses ditolak: Hanya Tim Accounting yang dapat melakukan ACC bukti pembayaran.');
        }

        $id     = (int) $this->input->post('id', true);
        $action = strtoupper(trim((string) $this->input->post('action', true)));
        $note   = trim((string) $this->input->post('acc_note', true));

        if (!in_array($action, ['APPROVED', 'REJECTED'], true)) {
            ajaxReturnDie('error', 'Aksi ACC tidak valid.');
        }
        if ($action === 'REJECTED' && $note === '') {
            ajaxReturnDie('error', 'Alasan penolakan wajib diisi.');
        }

        $row = $this->md_piutang_macet->getBuktiById($id);
        if (!$row) {
            ajaxReturnDie('error', 'Data bukti pembayaran tidak ditemukan.');
        }
        if ($row->status_acc !== 'PENDING') {
            ajaxReturnDie('error', 'Bukti pembayaran ini sudah diproses sebelumnya (' . $row->status_acc . ').');
        }

        $ok = $this->md_piutang_macet->updateAccBukti($id, $action, sessPenggunaId(), sessNama(), $note);
        if (!$ok) {
            ajaxReturnDie('error', 'Gagal memperbarui status ACC.');
        }

        if (function_exists('addLog')) {
            addLog('Tracking Piutang Macet', 'ACC bukti #' . $id . ' menjadi ' . $action);
        }

        $msg = $action === 'APPROVED'
            ? 'Bukti pembayaran berhasil di-ACC Accounting.'
            : 'Bukti pembayaran ditolak oleh Accounting.';
        ajaxReturnDie('success', $msg);
    }

    public function ajax_add_keterangan()
    {
        $this->_requireAjaxAccess();
        if (!$this->_canAddKeterangan()) {
            ajaxReturnDie('error', 'Akses ditolak: Keterangan pernyataan customer hanya dapat diinput oleh Marketing, Legal, atau CRO.');
        }

        $idInvoice   = (int) $this->input->post('id_invoice', true);
        $pernyataan  = trim((string) $this->input->post('pernyataan_customer', true));
        $tglJanji    = trim((string) $this->input->post('tgl_janji_bayar', true));

        $inv = $this->md_piutang_macet->getInvoiceSummary($idInvoice);
        if (!$inv) {
            ajaxReturnDie('error', 'Invoice tidak ditemukan.');
        }
        if ($pernyataan === '') {
            ajaxReturnDie('error', 'Keterangan pernyataan customer wajib diisi.');
        }
        if ($tglJanji !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglJanji)) {
            ajaxReturnDie('error', 'Format tanggal janji bayar tidak valid.');
        }

        $newId = $this->md_piutang_macet->insertKeterangan([
            'id_invoice'          => $idInvoice,
            'id_customer'         => (int) $inv->id_customer,
            'pernyataan_customer' => $pernyataan,
            'tgl_janji_bayar'     => $tglJanji !== '' ? $tglJanji : null,
            'created_by'          => (int) sessPenggunaId(),
            'created_by_name'     => (string) sessNama(),
            'created_by_role'     => $this->_resolveUserRole(),
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        if ($newId <= 0) {
            ajaxReturnDie('error', 'Gagal menyimpan keterangan pernyataan customer.');
        }

        if (function_exists('addLog')) {
            addLog('Tracking Piutang Macet', 'Menambah keterangan pernyataan customer untuk invoice ' . $inv->no_invoice);
        }

        ajaxReturnDie('success', 'Keterangan pernyataan customer berhasil disimpan.', ['id' => $newId]);
    }

    public function file($id = 0)
    {
        $this->_requirePageAccess();
        $row = $this->md_piutang_macet->getBuktiById((int) $id);
        if (!$row || empty($row->file_bukti)) {
            show_404();
            return;
        }

        $baseDir = realpath(FCPATH . 'uploads/piutang_macet');
        $fullPath = realpath(FCPATH . ltrim($row->file_bukti, '/\\'));
        if (!$baseDir || !$fullPath || strpos($fullPath, $baseDir) !== 0 || !is_file($fullPath)) {
            show_404();
            return;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mimeMap = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'pdf'  => 'application/pdf',
        ];
        $mime = $mimeMap[$ext] ?? 'application/octet-stream';
        $dispName = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) ($row->file_nama_asli ?: basename($fullPath)));

        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: inline; filename="' . $dispName . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }
}
