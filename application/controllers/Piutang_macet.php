<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Piutang_macet
 * Menu Office: Tracking Piutang Macet (Input Manual), Upload Bukti Bayar + ACC Accounting/Finance,
 * & Keterangan Pernyataan Customer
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
            ajaxReturnDie('error', 'Akses ditolak: Anda tidak memiliki izin mengakses halaman Tracking Piutang.');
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
        if (function_exists('isFinanceUser') && isFinanceUser()) {
            return 'FINANCE';
        }
        if (isCRO()) {
            return 'CRO';
        }
        if (function_exists('isHrUser') ? isHrUser() : isHrd()) {
            return 'HR';
        }
        if (function_exists('isAdminVisilab') && isAdminVisilab()) {
            return 'ADMIN_VISILAB';
        }
        if (isLegalUser()) {
            return 'LEGAL';
        }
        if ((function_exists('isMarketingUser') && isMarketingUser()) || isTeamMarketing() || isMarketing()) {
            return 'MARKETING';
        }
        return 'USER';
    }

    private function _canManagePiutang()
    {
        return function_exists('canManagePiutangMacet')
            ? canManagePiutangMacet()
            : (isAdmin() || isCRO() || isAccountingUser());
    }

    private function _canUploadBukti()
    {
        return canAccessPiutangMacet();
    }

    private function _canAccBukti()
    {
        return function_exists('canAccPiutangMacet')
            ? canAccPiutangMacet()
            : (isAdmin() || isAccountingUser());
    }

    private function _canAddKeterangan()
    {
        $uid = (int) sessPenggunaId();
        return (isAdmin()
            || isCRO()
            || (function_exists('isHrUser') ? isHrUser() : isHrd())
            || (function_exists('isMarketingUser') ? isMarketingUser() : (isTeamMarketing() || isMarketing()))
            || in_array($uid, [744, 54, 79, 110, 23, 33], true));
    }

    private function _canLimpahkanLegal()
    {
        $uid = (int) sessPenggunaId();
        return (isAdmin() || isCRO() || in_array($uid, [33, 54, 79, 110, 23], true));
    }

    private function _canUpdateLegal()
    {
        $uid = (int) sessPenggunaId();
        return (isAdmin() || isLegalUser() || $uid === 744);
    }

    public function index()
    {
        $this->_requirePageAccess();
        if (!empty($this->md_piutang_macet->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Tracking Piutang: ' . htmlspecialchars($this->md_piutang_macet->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']             = 'marketing';
        $page_data['page_name']          = 'v_piutang_macet';
        $page_data['page_title']         = 'Tracking Piutang';
        $page_data['page_desc']          = 'Input manual data piutang, skema DP & cicilan, jadwal pembayaran, bukti bayar (ACC Accounting/Finance), dan pernyataan customer';
        $page_data['customers']          = $this->md_piutang_macet->getCustomerFilterOptions();
        $page_data['marketings']         = $this->md_piutang_macet->getMarketingOptions();
        $page_data['available_years']    = $this->md_piutang_macet->getAvailableYears();
        $page_data['user_role']          = $this->_resolveUserRole();
        $page_data['can_manage']         = $this->_canManagePiutang();
        $page_data['can_upload']         = $this->_canUploadBukti();
        $page_data['can_acc']            = $this->_canAccBukti();
        $page_data['can_keterangan']     = $this->_canAddKeterangan();
        $page_data['can_limpah_legal']   = $this->_canLimpahkanLegal();
        $page_data['can_update_legal']   = $this->_canUpdateLegal();

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_piutang_macet->getPiutangList([
            'mode'         => trim((string) $this->input->get_post('mode', true)) ?: 'semua_piutang',
            'tahun'        => (int) $this->input->get_post('tahun', true),
            'id_customer'  => (int) $this->input->get_post('id_customer', true),
            'id_marketing' => (int) $this->input->get_post('id_marketing', true),
            'skema_bayar'  => strtoupper(trim((string) $this->input->get_post('skema_bayar', true))),
            'search'       => trim((string) $this->input->get_post('search', true)),
        ]);
        ajaxReturnDie('success', 'OK', $res);
    }

    public function ajax_detail($idPiutang = 0)
    {
        $this->_requireAjaxAccess();
        $pm = $this->md_piutang_macet->getPiutangById((int) $idPiutang);
        if (!$pm) {
            ajaxReturnDie('error', 'Data piutang tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', [
            'piutang'        => $pm,
            'bukti'          => $this->md_piutang_macet->getBuktiByPiutang((int) $idPiutang),
            'keterangan'     => $this->md_piutang_macet->getKeteranganByPiutang((int) $idPiutang, 'REMARK'),
            'legal_progress' => $this->md_piutang_macet->getKeteranganByPiutang((int) $idPiutang, 'LEGAL'),
        ]);
    }

    public function ajax_save_piutang()
    {
        $this->_requireAjaxAccess();
        if (!$this->_canManagePiutang()) {
            ajaxReturnDie('error', 'Akses ditolak: Hanya CRO, Admin Visilab, Accounting, Finance, atau Administrator yang dapat input/edit piutang.');
        }

        $id             = (int) $this->input->post('id', true);
        $noInvoice      = trim((string) $this->input->post('no_invoice', true));
        $tglInvoice     = trim((string) $this->input->post('tgl_invoice', true));
        $noPo           = trim((string) $this->input->post('no_po', true));
        $idCustomer     = (int) $this->input->post('id_customer', true);
        $idMarketing    = (int) $this->input->post('id_marketing', true);
        $skemaBayar     = strtoupper(trim((string) $this->input->post('skema_bayar', true)));
        if (!in_array($skemaBayar, ['TEMPO', 'DP_CICILAN'], true)) {
            $skemaBayar = 'TEMPO';
        }
        $jadwalBayar    = trim((string) $this->input->post('jadwal_bayar', true));
        $nominalPiutang = Md_piutang_macet::parseNominal($this->input->post('nominal_piutang', true));
        $nominalDp      = Md_piutang_macet::parseNominal($this->input->post('nominal_dp', true));
        $tenorCicilan   = max(0, (int) $this->input->post('tenor_cicilan', true));
        $rawLinkDok     = trim((string) $this->input->post('link_dokumen', true));
        $catatan        = trim((string) $this->input->post('catatan', true));

        if ($noInvoice === '') {
            ajaxReturnDie('error', 'Nomor invoice wajib diisi.');
        }
        if ($tglInvoice !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglInvoice)) {
            ajaxReturnDie('error', 'Format tanggal invoice tidak valid.');
        }
        if ($idCustomer <= 0 || !$this->md_piutang_macet->customerExists($idCustomer)) {
            ajaxReturnDie('error', 'Customer wajib dipilih dari data master customer.');
        }
        if ($idMarketing <= 0 || !$this->md_piutang_macet->marketingExists($idMarketing)) {
            ajaxReturnDie('error', 'Marketing wajib dipilih dari data master pengguna.');
        }
        if ($jadwalBayar === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $jadwalBayar)) {
            ajaxReturnDie('error', 'Jadwal bayar / jatuh tempo wajib diisi dengan format tanggal yang valid.');
        }
        if ($nominalPiutang <= 0) {
            ajaxReturnDie('error', 'Nominal piutang harus lebih dari 0.');
        }
        if ($nominalDp < 0) {
            ajaxReturnDie('error', 'Nominal DP tidak boleh negatif.');
        }
        if ($nominalDp > $nominalPiutang) {
            ajaxReturnDie('error', 'Nominal DP tidak boleh melebihi nominal piutang.');
        }
        $linkDokumen = Md_piutang_macet::normalizeBuktiLink($rawLinkDok);
        if ($linkDokumen === false) {
            ajaxReturnDie('error', 'Link dokumen PJB/perjanjian harus berupa URL valid (http:// atau https://).');
        }
        if (($nominalDp > 0 || $tenorCicilan > 0) && $skemaBayar === 'TEMPO') {
            $skemaBayar = 'DP_CICILAN';
        }

        $uid   = (int) sessPenggunaId();
        $uname = (string) sessNama();
        $role  = $this->_resolveUserRole();
        $now   = date('Y-m-d H:i:s');

        if ($id > 0) {
            $existing = $this->md_piutang_macet->getPiutangById($id);
            if (!$existing) {
                ajaxReturnDie('error', 'Data piutang yang akan diubah tidak ditemukan.');
            }
            $this->md_piutang_macet->updatePiutang($id, [
                'no_invoice'      => substr($noInvoice, 0, 120),
                'tgl_invoice'     => $tglInvoice !== '' ? $tglInvoice : null,
                'no_po'           => $noPo !== '' ? substr($noPo, 0, 120) : null,
                'id_customer'     => $idCustomer,
                'id_marketing'    => $idMarketing,
                'skema_bayar'     => $skemaBayar,
                'jadwal_bayar'    => $jadwalBayar,
                'nominal_piutang' => $nominalPiutang,
                'nominal_dp'      => $nominalDp,
                'tenor_cicilan'   => $tenorCicilan,
                'link_dokumen'    => $linkDokumen,
                'catatan'         => $catatan !== '' ? $catatan : null,
                'updated_by'      => $uid,
                'updated_at'      => $now,
            ]);
            if (function_exists('addLog')) {
                addLog('Tracking Piutang', 'Edit piutang manual #' . $id . ' (' . $noInvoice . ')');
            }
            ajaxReturnDie('success', 'Data piutang berhasil diperbarui.', ['id' => $id]);
        }

        $initCalc = Md_piutang_macet::computePaymentSummary($nominalPiutang, 0.0, $nominalDp);
        $newId = $this->md_piutang_macet->insertPiutang([
            'id_invoice_ref'  => null,
            'no_invoice'      => substr($noInvoice, 0, 120),
            'tgl_invoice'     => $tglInvoice !== '' ? $tglInvoice : null,
            'no_po'           => $noPo !== '' ? substr($noPo, 0, 120) : null,
            'id_customer'     => $idCustomer,
            'id_marketing'    => $idMarketing,
            'skema_bayar'     => $skemaBayar,
            'jadwal_bayar'    => $jadwalBayar,
            'nominal_piutang' => $nominalPiutang,
            'nominal_dp'      => $nominalDp,
            'tenor_cicilan'   => $tenorCicilan,
            'total_terbayar'  => $initCalc['total_terbayar'],
            'sisa_piutang'    => $initCalc['sisa_piutang'],
            'status_piutang'  => $initCalc['status_piutang'],
            'link_dokumen'    => $linkDokumen,
            'catatan'         => $catatan !== '' ? $catatan : null,
            'created_by'      => $uid,
            'created_by_name' => $uname,
            'created_by_role' => $role,
            'created_at'      => $now,
            'status'          => 1,
        ]);

        if ($newId <= 0) {
            ajaxReturnDie('error', 'Gagal menyimpan data piutang ke database.');
        }

        if (function_exists('addLog')) {
            addLog('Tracking Piutang', 'Input piutang manual ' . $noInvoice);
        }
        ajaxReturnDie('success', 'Data piutang berhasil ditambahkan.', ['id' => $newId]);
    }

    public function ajax_delete_piutang()
    {
        $this->_requireAjaxAccess();
        if (!$this->_canManagePiutang()) {
            ajaxReturnDie('error', 'Akses ditolak: Hanya CRO, Admin Visilab, Accounting, Finance, atau Administrator yang dapat menghapus piutang.');
        }

        $id = (int) $this->input->post('id', true);
        $existing = $this->md_piutang_macet->getPiutangById($id);
        if (!$existing) {
            ajaxReturnDie('error', 'Data piutang tidak ditemukan.');
        }

        $ok = $this->md_piutang_macet->softDeletePiutang($id, sessPenggunaId());
        if (!$ok) {
            ajaxReturnDie('error', 'Gagal menghapus data piutang.');
        }

        if (function_exists('addLog')) {
            addLog('Tracking Piutang', 'Hapus piutang manual #' . $id . ' (' . $existing->no_invoice . ')');
        }
        ajaxReturnDie('success', 'Data piutang berhasil dihapus.');
    }

    /**
     * Import data piutang dari file Excel "Rekap Penjualan & Piutang" (.xlsx / .xls).
     */
    public function ajax_import_excel()
    {
        $this->_requireAjaxAccess();
        if (!$this->_canManagePiutang()) {
            ajaxReturnDie('error', 'Akses ditolak: Anda tidak memiliki izin mengimpor data piutang.');
        }
        if (empty($_FILES['file_excel']['tmp_name']) || !is_uploaded_file($_FILES['file_excel']['tmp_name'])) {
            ajaxReturnDie('error', 'File Excel belum dipilih.');
        }
        $ext = strtolower(pathinfo((string) ($_FILES['file_excel']['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls'], true)) {
            ajaxReturnDie('error', 'Format file harus .xlsx atau .xls.');
        }
        if ((int) ($_FILES['file_excel']['size'] ?? 0) > 10 * 1024 * 1024) {
            ajaxReturnDie('error', 'Ukuran file maksimal 10 MB.');
        }
        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            ajaxReturnDie('error', 'Library PhpSpreadsheet tidak tersedia di server.');
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($_FILES['file_excel']['tmp_name']);
        } catch (\Throwable $e) {
            ajaxReturnDie('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        $sheet = $spreadsheet->getSheetByName('Rekap Penjualan & Piutang');
        if (!$sheet) {
            foreach ($spreadsheet->getAllSheets() as $candidate) {
                if (stripos($candidate->getTitle(), 'rekap') !== false) {
                    $sheet = $candidate;
                    break;
                }
            }
        }
        if (!$sheet) {
            $sheet = $spreadsheet->getActiveSheet();
        }

        $highestRow = (int) $sheet->getHighestDataRow();
        $headerRow = 4;
        for ($r = 1; $r <= min(10, $highestRow); $r++) {
            $aVal = strtolower(trim((string) $sheet->getCell('A' . $r)->getFormattedValue()));
            $dVal = strtolower(trim((string) $sheet->getCell('D' . $r)->getFormattedValue()));
            if (strpos($aVal, 'invoice') !== false && strpos($dVal, 'customer') !== false) {
                $headerRow = $r;
                break;
            }
        }

        $uid   = (int) sessPenggunaId();
        $uname = (string) sessNama();
        $role  = $this->_resolveUserRole();
        $now   = date('Y-m-d H:i:s');
        $colKeys = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'P', 'V', 'W', 'X', 'Y', 'AA', 'AB', 'AC'];

        $imported = 0;
        $skipped  = 0;
        $errors   = [];

        for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
            $cols = [];
            foreach ($colKeys as $ck) {
                $cell = $sheet->getCell($ck . $r);
                $val  = in_array($ck, ['B', 'P', 'X', 'H', 'I', 'J', 'K', 'L'], true)
                    ? $cell->getCalculatedValue()
                    : $cell->getFormattedValue();
                $cols[$ck] = $val;
            }
            $linkCell = $sheet->getCell('C' . $r);
            if ($linkCell->hasHyperlink()) {
                $cols['C_LINK'] = (string) $linkCell->getHyperlink()->getUrl();
            }

            $parsed = Md_piutang_macet::parseRekapRow($cols);
            if (!$parsed) {
                continue;
            }

            if ($this->md_piutang_macet->findActiveByNoInvoice($parsed['no_invoice'])) {
                $skipped++;
                continue;
            }

            $idCustomer = $this->md_piutang_macet->findOrCreateCustomerByName($parsed['customer_name']);
            if ($idCustomer <= 0) {
                $errors[] = 'Baris ' . $r . ' (' . $parsed['no_invoice'] . '): gagal memproses customer.';
                continue;
            }

            $mkt = $this->md_piutang_macet->findMarketingByName($parsed['marketing_name'], $uid);
            $catatan = $parsed['catatan'];
            if (!$mkt['matched'] && $parsed['marketing_name'] !== '') {
                $catatan = trim(($catatan ? ($catatan . ' | ') : '') . 'Marketing Excel: ' . $parsed['marketing_name']);
            }

            $initCalc = Md_piutang_macet::computePaymentSummary($parsed['nominal_piutang'], 0.0, $parsed['nominal_dp']);
            $newId = $this->md_piutang_macet->insertPiutang([
                'id_invoice_ref'  => null,
                'no_invoice'      => $parsed['no_invoice'],
                'tgl_invoice'     => $parsed['tgl_invoice'],
                'no_po'           => null,
                'id_customer'     => $idCustomer,
                'id_marketing'    => (int) $mkt['id'],
                'skema_bayar'     => $parsed['skema_bayar'],
                'jadwal_bayar'    => $parsed['jadwal_bayar'],
                'nominal_piutang' => $parsed['nominal_piutang'],
                'nominal_dp'      => $parsed['nominal_dp'],
                'tenor_cicilan'   => $parsed['tenor_cicilan'],
                'total_terbayar'  => $initCalc['total_terbayar'],
                'sisa_piutang'    => $initCalc['sisa_piutang'],
                'status_piutang'  => $initCalc['status_piutang'],
                'link_dokumen'    => $parsed['link_dokumen'],
                'catatan'         => $catatan ?: null,
                'created_by'      => $uid,
                'created_by_name' => $uname,
                'created_by_role' => $role,
                'created_at'      => $now,
                'status'          => 1,
            ]);

            if ($newId <= 0) {
                $errors[] = 'Baris ' . $r . ' (' . $parsed['no_invoice'] . '): gagal simpan ke database.';
                continue;
            }

            // Simpan saldo cicilan yang sudah diterima sebagai bukti APPROVED agar recalculatePiutang() tetap akurat
            if ($parsed['cicilan_diterima'] > 0) {
                $ketCicilan = 'Import saldo cicilan diterima dari Excel' . ($parsed['cicilan_kali'] > 0 ? (' (' . $parsed['cicilan_kali'] . 'x)') : '');
                $this->md_piutang_macet->insertBukti([
                    'id_piutang'        => $newId,
                    'id_invoice'        => 0,
                    'id_customer'       => $idCustomer,
                    'tgl_bayar'         => $parsed['tgl_invoice'] ?: date('Y-m-d'),
                    'jenis_bayar'       => 'CICILAN',
                    'cicilan_ke'        => $parsed['cicilan_kali'] > 0 ? $parsed['cicilan_kali'] : null,
                    'nominal_bayar'     => $parsed['cicilan_diterima'],
                    'jadwal_berikutnya' => null,
                    'file_bukti'        => null,
                    'file_nama_asli'    => null,
                    'keterangan'        => $ketCicilan,
                    'uploaded_by'       => $uid,
                    'uploaded_by_name'  => $uname,
                    'uploaded_by_role'  => $role,
                    'status_acc'        => 'APPROVED',
                    'acc_by'            => $uid,
                    'acc_by_name'       => $uname,
                    'acc_at'            => $now,
                    'acc_note'          => 'Auto-ACC hasil import Excel',
                    'created_at'        => $now,
                ]);
                $this->md_piutang_macet->recalculatePiutang($newId);
            }

            if ($parsed['remark_text'] !== '') {
                $this->md_piutang_macet->insertKeterangan([
                    'id_piutang'          => $newId,
                    'id_invoice'          => 0,
                    'id_customer'         => $idCustomer,
                    'pernyataan_customer' => $parsed['remark_text'],
                    'tgl_janji_bayar'     => $parsed['tgl_janji_bayar'],
                    'created_by'          => $uid,
                    'created_by_name'     => $uname,
                    'created_by_role'     => $role,
                    'created_at'          => $now,
                ]);
            }

            $imported++;
        }

        if (function_exists('addLog')) {
            addLog('Tracking Piutang', 'Import Excel piutang: ' . $imported . ' masuk, ' . $skipped . ' dilewati (duplikat)');
        }

        $msg = 'Import selesai: ' . $imported . ' data berhasil diimpor' . ($skipped > 0 ? (', ' . $skipped . ' dilewati (sudah ada)') : '') . (!empty($errors) ? (', ' . count($errors) . ' gagal') : '') . '.';
        ajaxReturnDie('success', $msg, [
            'imported' => $imported,
            'skipped'  => $skipped,
            'errors'   => array_slice($errors, 0, 10),
        ]);
    }

    public function ajax_upload_bukti()
    {
        $this->_requireAjaxAccess();
        if (!$this->_canUploadBukti()) {
            ajaxReturnDie('error', 'Anda tidak memiliki izin upload bukti pembayaran.');
        }

        $idPiutang = (int) $this->input->post('id_piutang', true);
        $tglBayar  = trim((string) $this->input->post('tgl_bayar', true));
        $jenisBayar = strtoupper(trim((string) $this->input->post('jenis_bayar', true)));
        if (!in_array($jenisBayar, ['DP', 'CICILAN', 'PELUNASAN'], true)) {
            $jenisBayar = 'CICILAN';
        }
        $cicilanKe = (int) $this->input->post('cicilan_ke', true);
        if ($jenisBayar !== 'CICILAN' || $cicilanKe <= 0) {
            $cicilanKe = null;
        }
        $nominal   = Md_piutang_macet::parseNominal($this->input->post('nominal_bayar', true));
        $jadwalNext = trim((string) $this->input->post('jadwal_berikutnya', true));
        $rawLink   = trim((string) ($this->input->post('link_bukti', true) ?: $this->input->post('file_bukti', true)));
        $catatan   = trim((string) $this->input->post('keterangan', true));

        $pm = $this->md_piutang_macet->getPiutangById($idPiutang);
        if (!$pm) {
            ajaxReturnDie('error', 'Data piutang tidak ditemukan.');
        }
        if ($tglBayar === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglBayar)) {
            ajaxReturnDie('error', 'Tanggal pembayaran tidak valid.');
        }
        if ($nominal <= 0) {
            ajaxReturnDie('error', 'Nominal pembayaran harus lebih dari 0.');
        }
        if ($jadwalNext !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $jadwalNext)) {
            ajaxReturnDie('error', 'Format jadwal cicilan berikutnya tidak valid.');
        }

        $linkBukti = Md_piutang_macet::normalizeBuktiLink($rawLink);
        if ($linkBukti === false) {
            ajaxReturnDie('error', 'Link bukti harus berupa URL valid yang diawali http:// atau https://.');
        }

        $uid = (int) sessPenggunaId();
        $uname = (string) sessNama();
        $role = $this->_resolveUserRole();
        $statusAcc = Md_piutang_macet::initialApprovalStatus($role);

        $insertData = [
            'id_piutang'        => $idPiutang,
            'id_invoice'        => (int) ($pm->id_invoice_ref ?? 0),
            'id_customer'       => (int) $pm->id_customer,
            'tgl_bayar'         => $tglBayar,
            'jenis_bayar'       => $jenisBayar,
            'cicilan_ke'        => $cicilanKe,
            'nominal_bayar'     => $nominal,
            'jadwal_berikutnya' => $jadwalNext !== '' ? $jadwalNext : null,
            'file_bukti'        => $linkBukti,
            'file_nama_asli'    => null,
            'keterangan'        => $catatan !== '' ? $catatan : null,
            'uploaded_by'       => $uid,
            'uploaded_by_name'  => $uname,
            'uploaded_by_role'  => $role,
            'status_acc'        => $statusAcc,
            'acc_by'            => $statusAcc === 'APPROVED' ? $uid : null,
            'acc_by_name'       => $statusAcc === 'APPROVED' ? $uname : null,
            'acc_at'            => $statusAcc === 'APPROVED' ? date('Y-m-d H:i:s') : null,
            'acc_note'          => $statusAcc === 'APPROVED' ? 'Diinput langsung oleh Tim ' . $role : null,
            'created_at'        => date('Y-m-d H:i:s'),
        ];

        $newId = $this->md_piutang_macet->insertBukti($insertData);
        if ($newId <= 0) {
            ajaxReturnDie('error', 'Gagal menyimpan data bukti pembayaran ke database.');
        }

        $calc = null;
        if ($statusAcc === 'APPROVED') {
            $calc = $this->md_piutang_macet->recalculatePiutang($idPiutang);
        }

        if (function_exists('addLog')) {
            addLog('Tracking Piutang', 'Input bukti pembayaran (' . $jenisBayar . ') piutang ' . $pm->no_invoice . ' (' . $statusAcc . ')');
        }

        $msg = $statusAcc === 'APPROVED'
            ? 'Bukti pembayaran berhasil disimpan, terverifikasi, dan sisa piutang otomatis diperbarui.'
            : 'Bukti pembayaran berhasil disimpan dan menunggu ACC Tim Accounting/Finance.';
        ajaxReturnDie('success', $msg, ['id' => $newId, 'status_acc' => $statusAcc, 'calc' => $calc]);
    }

    public function ajax_acc_bukti()
    {
        $this->_requireAjaxAccess();
        if (!$this->_canAccBukti()) {
            ajaxReturnDie('error', 'Akses ditolak: Hanya Tim Accounting / Finance yang dapat melakukan ACC bukti pembayaran.');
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

        $calc = null;
        $jadwalUpdated = false;
        if ($action === 'APPROVED' && (int) ($row->id_piutang ?? 0) > 0) {
            $calc = $this->md_piutang_macet->recalculatePiutang((int) $row->id_piutang);
            $nextDue = trim((string) ($row->jadwal_berikutnya ?? ''));
            if ($calc && $calc['status_piutang'] !== 'LUNAS' && $nextDue !== '' && $nextDue !== '0000-00-00') {
                $jadwalUpdated = $this->md_piutang_macet->updateJadwalBayar((int) $row->id_piutang, $nextDue);
            }
        }

        if (function_exists('addLog')) {
            addLog('Tracking Piutang', 'ACC bukti #' . $id . ' menjadi ' . $action);
        }

        $msg = $action === 'APPROVED'
            ? ('Bukti pembayaran di-ACC dan sisa piutang otomatis dikurangi.' . ($jadwalUpdated ? ' Jadwal bayar berikutnya ikut diperbarui.' : ''))
            : 'Bukti pembayaran ditolak.';
        ajaxReturnDie('success', $msg, ['calc' => $calc, 'jadwal_updated' => $jadwalUpdated]);
    }

    public function ajax_add_keterangan()
    {
        $this->_requireAjaxAccess();
        if (!$this->_canAddKeterangan()) {
            ajaxReturnDie('error', 'Akses ditolak: Keterangan pernyataan customer hanya dapat diinput oleh CRO, HR, Marketing, atau Administrator.');
        }

        $idPiutang  = (int) $this->input->post('id_piutang', true);
        $pernyataan = trim((string) $this->input->post('pernyataan_customer', true));
        $tglJanji   = trim((string) $this->input->post('tgl_janji_bayar', true));

        $pm = $this->md_piutang_macet->getPiutangById($idPiutang);
        if (!$pm) {
            ajaxReturnDie('error', 'Data piutang tidak ditemukan.');
        }
        if ($pernyataan === '') {
            ajaxReturnDie('error', 'Keterangan pernyataan customer wajib diisi.');
        }
        if ($tglJanji !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglJanji)) {
            ajaxReturnDie('error', 'Format tanggal janji bayar tidak valid.');
        }

        $authorName = (string) sessNama();
        $authorRole = $this->_resolveUserRole();

        $newId = $this->md_piutang_macet->insertKeterangan([
            'id_piutang'          => $idPiutang,
            'id_invoice'          => (int) ($pm->id_invoice_ref ?? 0),
            'id_customer'         => (int) $pm->id_customer,
            'pernyataan_customer' => $pernyataan,
            'tgl_janji_bayar'     => $tglJanji !== '' ? $tglJanji : null,
            'is_limpah_legal'     => 0,
            'entry_type'          => 'REMARK',
            'created_by'          => (int) sessPenggunaId(),
            'created_by_name'     => $authorName,
            'created_by_role'     => $authorRole,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        if ($newId <= 0) {
            ajaxReturnDie('error', 'Gagal menyimpan keterangan pernyataan customer.');
        }

        $waSent = false;
        $officeUrl = rtrim(base_url('piutang_macet'), '/');
        $pesan = Md_piutang_macet::buildRemarkMarketingNotifMessage(
            $pm,
            $pernyataan,
            $authorName,
            $authorRole,
            $tglJanji,
            $officeUrl,
            false
        );

        $this->load->helper('whatsapp_helper');
        if (function_exists('sendWaGroup')) {
            $waSent = (bool) sendWaGroup([
                'devId'    => function_exists('hostWa') ? hostWa('2') : '',
                'penerima' => 'MARKETING PT. VYM',
                'pesan'    => $pesan,
            ]);
        }

        if (function_exists('addLog')) {
            addLog('Tracking Piutang', 'Menambah keterangan pernyataan customer untuk piutang ' . $pm->no_invoice);
        }

        $msg = $waSent
            ? 'Remarks berhasil disimpan dan notifikasi otomatis dikirim ke Grup Marketing.'
            : 'Remarks berhasil disimpan (notifikasi WA ke Grup Marketing gagal terkirim).';
        ajaxReturnDie('success', $msg, [
            'id'                => $newId,
            'wa_marketing_sent' => $waSent,
        ]);
    }

    /**
     * CRO melimpahkan piutang ke Tim Legal (membuka kunci Tab Legal untuk Bu Dian).
     */
    public function ajax_limpahkan_legal()
    {
        $this->_requireAjaxAccess();
        if (!$this->_canLimpahkanLegal()) {
            ajaxReturnDie('error', 'Akses ditolak: Hanya CRO atau Administrator yang dapat melimpahkan piutang ke Legal.');
        }

        $idPiutang = (int) $this->input->post('id_piutang', true);
        $catatan   = trim((string) $this->input->post('catatan', true));

        $pm = $this->md_piutang_macet->getPiutangById($idPiutang);
        if (!$pm) {
            ajaxReturnDie('error', 'Data piutang tidak ditemukan.');
        }
        if ((int) ($pm->is_dilimpahkan_legal ?? 0) === 1) {
            ajaxReturnDie('error', 'Piutang ini sudah dilimpahkan ke Legal sebelumnya.');
        }

        $authorId   = (int) sessPenggunaId();
        $authorName = (string) sessNama();
        $authorRole = $this->_resolveUserRole();
        $noteText   = $catatan !== '' ? $catatan : 'Piutang dilimpahkan ke Tim Legal untuk tindak lanjut.';

        $ok = $this->md_piutang_macet->markDilimpahkanLegal($idPiutang, $authorId, $authorName, $noteText);
        if (!$ok) {
            ajaxReturnDie('error', 'Gagal memproses pelimpahan ke Legal.');
        }

        // Catat penanda di timeline Remarks agar histori FU CRO terlihat utuh sampai titik pelimpahan
        $this->md_piutang_macet->insertKeterangan([
            'id_piutang'          => $idPiutang,
            'id_invoice'          => (int) ($pm->id_invoice_ref ?? 0),
            'id_customer'         => (int) $pm->id_customer,
            'pernyataan_customer' => $noteText,
            'tgl_janji_bayar'     => null,
            'is_limpah_legal'     => 1,
            'entry_type'          => 'REMARK',
            'created_by'          => $authorId,
            'created_by_name'     => $authorName,
            'created_by_role'     => $authorRole,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        $officeUrl = rtrim(base_url('piutang_macet'), '/');
        $pesan = Md_piutang_macet::buildRemarkMarketingNotifMessage(
            $pm,
            $noteText,
            $authorName,
            $authorRole,
            '',
            $officeUrl,
            true
        );

        $this->load->helper('whatsapp_helper');
        $this->load->model('md_notifikasi');
        if (function_exists('sendWaGroup')) {
            sendWaGroup([
                'devId'    => function_exists('hostWa') ? hostWa('2') : '',
                'penerima' => 'MARKETING PT. VYM',
                'pesan'    => $pesan,
            ]);
        }

        $legalNotified = 0;
        $legalList = $this->md_piutang_macet->getLegalRecipients();
        $inboxTitle = 'Pelimpahan Piutang ke Legal: ' . $pm->no_invoice . ' (' . ($pm->nama_customer ?: '-') . ')';
        foreach ($legalList as $lg) {
            $rid = (int) $lg->pengguna_id;
            $phone = trim((string) ($lg->no_hp ?? ''));
            if ($phone !== '' && function_exists('sendWa')) {
                sendWa([
                    'devId'        => function_exists('hostWa') ? hostWa('2') : '',
                    'penerima'     => $phone,
                    'idPenerima'   => $rid,
                    'namaPenerima' => $lg->nama,
                    'pesan'        => $pesan,
                    'inbox_title'  => $inboxTitle,
                    'inbox_link'   => 'piutang_macet',
                ]);
                $legalNotified++;
            } elseif (method_exists($this->md_notifikasi, 'pushInboxNotif')) {
                $this->md_notifikasi->pushInboxNotif($rid, $inboxTitle, 'piutang_macet');
                $legalNotified++;
            }
        }

        if (function_exists('addLog')) {
            addLog('Tracking Piutang', 'Melimpahkan piutang ' . $pm->no_invoice . ' ke Tim Legal');
        }

        ajaxReturnDie('success', 'Piutang berhasil dilimpahkan ke Legal. Tab Legal kini terbuka untuk Bu Dian dan notifikasi telah dikirim.', [
            'legal_notified' => $legalNotified,
        ]);
    }

    /**
     * Tim Legal (Bu Dian) menambahkan update progress di Tab Legal (hanya aktif setelah dilimpahkan CRO).
     */
    public function ajax_add_legal_progress()
    {
        $this->_requireAjaxAccess();
        if (!$this->_canUpdateLegal()) {
            ajaxReturnDie('error', 'Akses ditolak: Progress Legal hanya dapat diisi oleh Tim Legal (Bu Dian) atau Administrator.');
        }

        $idPiutang   = (int) $this->input->post('id_piutang', true);
        $statusLegal = trim((string) $this->input->post('status_legal', true));
        $catatan     = trim((string) $this->input->post('catatan_legal', true));
        $rawLink     = trim((string) $this->input->post('link_dokumen_legal', true));

        $pm = $this->md_piutang_macet->getPiutangById($idPiutang);
        if (!$pm) {
            ajaxReturnDie('error', 'Data piutang tidak ditemukan.');
        }
        if ((int) ($pm->is_dilimpahkan_legal ?? 0) !== 1) {
            ajaxReturnDie('error', 'Tab Legal masih terkunci. Menunggu CRO melimpahkan piutang ini ke Legal terlebih dahulu.');
        }
        if ($catatan === '') {
            ajaxReturnDie('error', 'Catatan progress Legal wajib diisi.');
        }
        $linkDok = Md_piutang_macet::normalizeBuktiLink($rawLink);
        if ($linkDok === false) {
            ajaxReturnDie('error', 'Link dokumen Legal harus berupa URL valid (http:// atau https://).');
        }

        $authorName = (string) sessNama();
        $authorRole = $this->_resolveUserRole();
        $statusClean = $statusLegal !== '' ? substr($statusLegal, 0, 80) : null;

        $newId = $this->md_piutang_macet->insertKeterangan([
            'id_piutang'          => $idPiutang,
            'id_invoice'          => (int) ($pm->id_invoice_ref ?? 0),
            'id_customer'         => (int) $pm->id_customer,
            'pernyataan_customer' => $catatan,
            'tgl_janji_bayar'     => null,
            'is_limpah_legal'     => 0,
            'entry_type'          => 'LEGAL',
            'status_legal'        => $statusClean,
            'link_dokumen'        => $linkDok,
            'created_by'          => (int) sessPenggunaId(),
            'created_by_name'     => $authorName,
            'created_by_role'     => $authorRole === 'USER' ? 'LEGAL' : $authorRole,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        if ($newId <= 0) {
            ajaxReturnDie('error', 'Gagal menyimpan progress Legal.');
        }

        $this->load->helper('whatsapp_helper');
        if (function_exists('sendWaGroup')) {
            $bodyText = ($statusClean ? ('[' . $statusClean . '] ') : '') . $catatan . ($linkDok ? ("\nDokumen: " . $linkDok) : '');
            $pesan = Md_piutang_macet::buildRemarkMarketingNotifMessage(
                $pm,
                $bodyText,
                $authorName,
                'LEGAL',
                '',
                rtrim(base_url('piutang_macet'), '/'),
                false
            );
            sendWaGroup([
                'devId'    => function_exists('hostWa') ? hostWa('2') : '',
                'penerima' => 'MARKETING PT. VYM',
                'pesan'    => $pesan,
            ]);
        }

        if (function_exists('addLog')) {
            addLog('Tracking Piutang', 'Update progress Legal (' . ($statusClean ?: '-') . ') piutang ' . $pm->no_invoice);
        }

        ajaxReturnDie('success', 'Progress Legal berhasil disimpan dan notifikasi dikirim ke Grup Marketing.', ['id' => $newId]);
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

    /**
     * Cron harian notifikasi piutang jatuh tempo ke CRO (WA + Inbox Office).
     * Panggil via CLI: php index.php piutang_macet cron_notif_jatuh_tempo
     * atau HTTP dengan secret key: /piutang_macet/cron_notif_jatuh_tempo/vysi_medikal_2026
     */
    public function cron_notif_jatuh_tempo($secret_key = '')
    {
        $myKey = 'vysi_medikal_2026';
        if (!is_cli() && $secret_key !== $myKey) {
            show_404();
            return;
        }

        $res = $this->_dispatchDueNotifToCro('CRON', 0);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
    }

    /**
     * Trigger manual dari UI untuk mengirim notifikasi jatuh tempo ke CRO (semua atau 1 piutang).
     */
    public function ajax_kirim_notif_cro()
    {
        $this->_requireAjaxAccess();
        $idPiutang = (int) $this->input->post('id_piutang', true);
        $res = $this->_dispatchDueNotifToCro('MANUAL', $idPiutang);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['msg']);
        }
        if (function_exists('addLog')) {
            addLog('Tracking Piutang', 'Kirim notifikasi jatuh tempo ke CRO (' . $res['sent_recipients'] . ' penerima, ' . $res['invoice_count'] . ' piutang)');
        }
        ajaxReturnDie('success', $res['msg'], $res);
    }

    private function _dispatchDueNotifToCro($triggerType = 'CRON', $idPiutang = 0)
    {
        $this->load->helper('whatsapp_helper');
        $this->load->model('md_notifikasi');

        $dueItems = $this->md_piutang_macet->getDuePiutangForNotif($idPiutang);
        if (empty($dueItems)) {
            return [
                'ok' => false,
                'msg' => $idPiutang > 0 ? 'Piutang ini belum jatuh tempo atau sudah lunas.' : 'Tidak ada piutang yang jatuh tempo saat ini.',
                'sent_recipients' => 0,
                'invoice_count' => 0,
            ];
        }

        $croList = $this->md_piutang_macet->getCroRecipients();
        if (empty($croList)) {
            return [
                'ok' => false,
                'msg' => 'Penerima CRO aktif tidak ditemukan di database pengguna.',
                'sent_recipients' => 0,
                'invoice_count' => count($dueItems),
            ];
        }

        $today = date('Y-m-d');
        $officeUrl = rtrim(base_url('piutang_macet'), '/');
        $sentRecipients = 0;
        $loggedRows = 0;

        foreach ($croList as $cro) {
            $rid = (int) $cro->pengguna_id;
            $itemsForCro = [];
            foreach ($dueItems as $it) {
                if ($triggerType === 'CRON' && $this->md_piutang_macet->wasNotifiedToday($it->id, $rid, $today)) {
                    continue;
                }
                $itemsForCro[] = $it;
            }
            if (empty($itemsForCro)) {
                continue;
            }

            $pesan = Md_piutang_macet::buildCroNotifMessage($cro->nama, $itemsForCro, $officeUrl);
            $inboxTitle = 'Piutang Jatuh Tempo: ' . count($itemsForCro) . ' invoice perlu follow-up CRO';
            $phone = trim((string) ($cro->no_hp ?? ''));

            if ($phone !== '' && function_exists('sendWa')) {
                sendWa([
                    'devId'        => function_exists('hostWa') ? hostWa('2') : '',
                    'penerima'     => $phone,
                    'idPenerima'   => $rid,
                    'namaPenerima' => $cro->nama,
                    'pesan'        => $pesan,
                    'inbox_title'  => $inboxTitle,
                    'inbox_link'   => 'piutang_macet',
                ]);
            } elseif (method_exists($this->md_notifikasi, 'pushInboxNotif')) {
                $this->md_notifikasi->pushInboxNotif($rid, $inboxTitle, 'piutang_macet');
            }

            $sentRecipients++;
            foreach ($itemsForCro as $it) {
                $this->md_piutang_macet->logNotif([
                    'id_piutang'      => (int) $it->id,
                    'id_invoice'      => 0,
                    'recipient_id'    => $rid,
                    'recipient_name'  => (string) $cro->nama,
                    'recipient_phone' => $phone !== '' ? $phone : null,
                    'notif_date'      => $today,
                    'trigger_type'    => $triggerType === 'MANUAL' ? 'MANUAL' : 'CRON',
                    'overdue_days'    => (int) ($it->overdue_days ?? 0),
                    'status_kirim'    => $phone !== '' ? 'WA_AND_INBOX' : 'INBOX_ONLY',
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
                $loggedRows++;
            }
        }

        if ($sentRecipients === 0) {
            return [
                'ok' => true,
                'msg' => 'Semua piutang jatuh tempo sudah dinotifikasikan ke CRO hari ini.',
                'sent_recipients' => 0,
                'invoice_count' => count($dueItems),
                'logged_rows' => 0,
            ];
        }

        return [
            'ok' => true,
            'msg' => 'Notifikasi piutang jatuh tempo (' . count($dueItems) . ' piutang) berhasil dikirim ke ' . $sentRecipients . ' CRO (WA & Inbox Office).',
            'sent_recipients' => $sentRecipients,
            'invoice_count' => count($dueItems),
            'logged_rows' => $loggedRows,
        ];
    }
}
