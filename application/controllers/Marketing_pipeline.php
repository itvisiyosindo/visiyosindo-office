<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller Opportunity, Sales Funnel, Demand Forecast (Product Lines & Delivery Schedules),
 * Quotation (terhubung SPH), Validasi Closing (CLOSED-WON terpisah dari Omzet Invoice), & Prospect 360.
 * Covers Spec D3, D4, D6, K4-K10, L1-L6.
 */
class Marketing_pipeline extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_marketing_system', 'mkt_sys');
        $this->load->model('Md_marketing_ops', 'mkt_ops');
        $this->load->library('Marketing_kpi_engine');
        $this->load->helper('encrypt_helper');
    }

    public function index()
    {
        grantAccessFor('all');
        $this->load->model('Md_marketing_analytics', 'mkt_ana');

        $uid        = (int)sessPenggunaId();
        $isManager  = $this->mkt_sys->isMarketingManagerOrAdmin();
        $status     = trim((string)$this->input->get('funnel_status', true));
        $allowedSt  = ['ACTIVE', 'WARM', 'HOT', 'HOLD', 'CLOSED-WON', 'CLOSED-LOST', 'STAGNAN', 'ALL'];
        if ($status !== '' && !in_array($status, $allowedSt, true)) {
            $status = '';
        }
        $month         = trim((string)$this->input->get('closing_month', true));
        $snapshotMonth = trim((string)$this->input->get('snapshot_month', true));
        if ($snapshotMonth !== '' && !preg_match('/^\d{4}-\d{2}$/', $snapshotMonth)) {
            $snapshotMonth = '';
        }
        $mktFilter  = $isManager ? (int)$this->input->get('marketing_id') : $uid;
        $valStatus  = trim((string)$this->input->get('closing_validation_status', true));
        $prospectId = (int)$this->input->get('prospect_id') ?: null;
        $provinsi   = trim((string)$this->input->get('provinsi', true));
        $kategori   = trim((string)$this->input->get('kategori', true));
        $brand      = trim((string)$this->input->get('brand', true));
        $idBarang   = (int)$this->input->get('id_barang') ?: null;

        $filters = [
            'marketing_id'              => $mktFilter > 0 ? $mktFilter : null,
            'prospect_id'               => $prospectId,
            'provinsi'                  => $provinsi !== '' ? $provinsi : null,
            'funnel_status'             => $status !== '' ? $status : 'PIPELINE',
            'closing_month'             => $month !== '' ? $month : null,
            'closing_validation_status' => $valStatus !== '' ? $valStatus : null,
            'kategori'                  => $kategori !== '' ? $kategori : null,
            'brand'                     => $brand !== '' ? $brand : null,
            'id_barang'                 => $idBarang,
        ];

        $opportunities = $this->mkt_ops->getOpportunities($filters);
        // Hitung metrik menyeluruh (tanpa terpotong filter tab status) agar KPI header selalu akurat
        $allForMetrics = ($status !== '' && $status !== 'ALL' && $status !== 'PIPELINE')
            ? $this->mkt_ops->getOpportunities(array_merge($filters, ['funnel_status' => 'PIPELINE']))
            : $opportunities;
        $metrics       = Marketing_kpi_engine::computePipelineMetrics($allForMetrics, $month ?: date('Y-m'));
        $snapshotRows  = $snapshotMonth !== ''
            ? $this->mkt_ops->getMonthlyPipelineSnapshot($snapshotMonth, ['marketing_id' => $filters['marketing_id'], 'provinsi' => $filters['provinsi']])
            : [];

        $page_data['switch']              = 'marketing';
        $page_data['page_name']           = 'marketing_v2/v_pipeline';
        $page_data['page_title']          = 'Data Pipeline & Opportunity';
        $page_data['page_desc']           = 'Dynamic Pipeline (WARM & HOT Aktif), Lost Management, Won Sales Report, Reopen GM & Forecast Stok Seluruh Gudang';
        $page_data['opportunities']       = $opportunities;
        $page_data['pipeline_metrics']    = $metrics;
        $page_data['snapshot_month']      = $snapshotMonth;
        $page_data['snapshot_rows']       = $snapshotRows;
        $page_data['prob_master']         = $this->mkt_sys->getProbabilityMaster();
        $page_data['is_manager']          = $isManager;
        $page_data['can_validate']        = $this->mkt_sys->canValidateClosing($uid);
        $page_data['can_approve']         = $this->mkt_sys->canApproveWeeklyPlan($uid);
        $page_data['status_filter']       = $status;
        $page_data['month_filter']        = $month;
        $page_data['marketing_filter']    = $mktFilter;
        $page_data['prospect_filter']     = $prospectId;
        $page_data['provinsi_filter']     = $provinsi;
        $page_data['kategori_filter']     = $kategori;
        $page_data['brand_filter']        = $brand;
        $page_data['barang_filter']       = $idBarang;
        $page_data['marketing_users']     = $this->mkt_sys->getMarketingUsers();
        $page_data['provinces']           = $this->mkt_ana->getAvailableProvinces();
        $page_data['lost_reason_options'] = Md_marketing_system::LOST_REASON_OPTIONS;

        $this->load->view('index', $page_data);
    }

    /**
     * Tab 4 Google Sheet: Data Funnel (Otomatis masuk dari Daily Activity) + Aksi Transfer GM langsung.
     */
    public function funnel()
    {
        grantAccessFor('all');
        $this->load->model('Md_marketing_analytics', 'mkt_ana');

        $uid        = (int)sessPenggunaId();
        $isManager  = $this->mkt_sys->isMarketingManagerOrAdmin();
        $tahun      = $this->input->get('tahun') !== null && $this->input->get('tahun') !== '' ? (int)$this->input->get('tahun') : (int)date('Y');
        $bulan      = $this->input->get('bulan') !== null && $this->input->get('bulan') !== '' ? (int)$this->input->get('bulan') : 0;
        $mktFilter  = $isManager ? (int)$this->input->get('marketing_id') : $uid;
        $prospectId = (int)$this->input->get('prospect_id') ?: null;
        $provinsi   = trim((string)$this->input->get('provinsi', true));
        $status     = trim((string)$this->input->get('lead_status', true));

        $rows = $this->mkt_ops->getFunnelHistoryRows([
            'tahun'        => $tahun > 0 ? $tahun : null,
            'bulan'        => $bulan > 0 ? $bulan : null,
            'marketing_id' => $mktFilter > 0 ? $mktFilter : null,
            'prospect_id'  => $prospectId,
            'provinsi'     => $provinsi !== '' ? $provinsi : null,
            'lead_status'  => $status !== '' ? $status : null,
        ]);

        $page_data['switch']           = 'marketing';
        $page_data['page_name']        = 'marketing_v2/v_data_funnel';
        $page_data['page_title']       = 'Data Funnel (Riwayat Aktivitas Marketing)';
        $page_data['page_desc']        = 'Database riwayat aktivitas marketing otomatis dari Daily Activity per RS & per Produk + Transfer Funnel GM';
        $page_data['rows']             = $rows;
        $page_data['tahun']            = $tahun;
        $page_data['bulan']            = $bulan;
        $page_data['marketing_filter'] = $mktFilter;
        $page_data['prospect_filter']  = $prospectId;
        $page_data['provinsi_filter']  = $provinsi;
        $page_data['status_filter']    = $status;
        $page_data['is_manager']       = $isManager;
        $page_data['can_transfer']     = $this->mkt_sys->canApproveWeeklyPlan($uid);
        $page_data['selected_prospect_opt'] = $this->mkt_sys->getProspectOptionById($prospectId);
        $page_data['marketing_users']       = $this->mkt_sys->getMarketingUsers();
        $page_data['provinces']             = $this->mkt_ana->getAvailableProvinces();

        $this->load->view('index', $page_data);
    }

    public function request_reopen()
    {
        grantAccessFor('all');
        $uid          = (int)sessPenggunaId();
        $oppId        = (int)$this->input->post('opportunity_id');
        $reason       = trim((string)$this->input->post('reason', true));
        $targetStatus = trim((string)$this->input->post('target_status', true)) ?: 'WARM';
        if (!$this->_canEditOpp($oppId, $uid)) {
            $this->_json(['status' => 'error', 'message' => 'Anda tidak berwenang mengajukan Reopen untuk Opportunity ini.']);
            return;
        }
        $isGm = $this->mkt_sys->canApproveWeeklyPlan($uid);
        $res  = $this->mkt_ops->requestReopenLost($oppId, $reason, $targetStatus, $uid, $isGm);
        if ($res['status'] === 'success') {
            addLog('Reopen Opportunity LOST', $res['message']);
            if (!$isGm) {
                $this->mkt_sys->notifyReopenRequested($oppId, $reason, sessNama() ?: 'Marketing');
            }
        }
        $this->_json($res);
    }

    public function decide_reopen()
    {
        grantAccessFor('all');
        $uid = (int)sessPenggunaId();
        if (!$this->mkt_sys->canApproveWeeklyPlan($uid)) {
            $this->_json(['status' => 'error', 'message' => 'Hanya GM / Eksekutif / Admin yang berwenang memutuskan Reopen Opportunity LOST.']);
            return;
        }
        $oppId    = (int)$this->input->post('opportunity_id');
        $decision = trim((string)$this->input->post('decision', true));
        $notes    = trim((string)$this->input->post('notes', true));
        $res      = $this->mkt_ops->decideReopenLost($oppId, $decision, $notes, $uid);
        if ($res['status'] === 'success') {
            addLog('Keputusan Reopen Opportunity LOST', $res['message']);
            $this->mkt_sys->notifyReopenDecision($oppId, strtoupper($decision), $notes, sessNama() ?: 'General Manager');
        }
        $this->_json($res);
    }

    public function detail($opportunityId)
    {
        grantAccessFor('all');
        $id = (int)$opportunityId;
        $detail = $this->mkt_ops->getOpportunityDetail($id);
        if (!$detail) {
            $this->session->set_flashdata('error', 'Opportunity tidak ditemukan.');
            redirect(base_url('marketing_pipeline'));
            return;
        }

        $uid = (int)sessPenggunaId();
        $sphList = [];
        if ($this->db->table_exists('sph_penawaran')) {
            $sphList = $this->db->select('id, nomor_surat, tanggal_surat, nama_penerima, status')
                ->from('sph_penawaran')
                ->where('status !=', 'cancelled')
                ->order_by('id', 'DESC')
                ->limit(150)
                ->get()
                ->result_array();
        }

        $page_data['switch']            = 'marketing';
        $page_data['page_name']         = 'marketing_v2/v_opportunity_detail';
        $page_data['page_title']        = 'Detail Opportunity ' . $detail['opportunity']['opportunity_code'];
        $page_data['page_desc']         = 'Funnel History, Rencana Kebutuhan Order, Delivery Schedule, Quotation & Validasi Closing';
        $page_data['detail']            = $detail;
        $page_data['prob_master']       = $this->mkt_sys->getProbabilityMaster();
        $page_data['closing_doc_types'] = $this->mkt_sys->getClosingDocTypes();
        $page_data['products']          = $this->mkt_sys->getProductCatalog();
        $page_data['sph_list']          = $sphList;
        $page_data['can_validate']      = $this->mkt_sys->canValidateClosing($uid);
        $page_data['is_owner_or_mgr']   = ((int)$detail['opportunity']['marketing_owner_id'] === $uid || $this->mkt_sys->isMarketingManagerOrAdmin());

        $this->load->view('index', $page_data);
    }

    public function prospect_360($prospectId)
    {
        grantAccessFor('all');
        $pid = (int)$prospectId;
        $data360 = $this->mkt_sys->getProspect360($pid);
        if (!$data360) {
            $this->session->set_flashdata('error', 'Data Prospect tidak ditemukan.');
            redirect(base_url('marketing_pipeline'));
            return;
        }

        $page_data['switch']          = 'marketing';
        $page_data['page_name']       = 'marketing_v2/v_prospect_360';
        $page_data['page_title']      = 'Prospect 360: ' . $data360['prospect']['namacaloncustomer'];
        $page_data['page_desc']       = 'Seluruh PIC, Opportunity, Aktivitas Lintas Marketing & Customer ID (Spec C, K1, K10)';
        $page_data['data360']         = $data360;
        $page_data['products']        = $this->mkt_sys->getProductCatalog();
        $page_data['marketing_users'] = $this->mkt_sys->getMarketingUsers();
        $page_data['is_manager']      = $this->mkt_sys->isMarketingManagerOrAdmin();

        $this->load->view('index', $page_data);
    }

    public function create()
    {
        grantAccessFor('all');
        $this->_json([
            'status'  => 'error',
            'message' => 'Pembuatan Opportunity manual dinonaktifkan. Catat melalui Daily Activity dengan status HOT agar otomatis masuk ke Pipeline.',
        ]);
    }

    public function update_funnel()
    {
        grantAccessFor('all');
        $uid   = (int)sessPenggunaId();
        $oppId = (int)$this->input->post('opportunity_id');
        if (!$this->_canEditOpp($oppId, $uid)) {
            $this->_json(['status' => 'error', 'message' => 'Hanya Marketing Owner atau Manajemen yang dapat mengubah status funnel Opportunity ini.']);
            return;
        }
        $res = $this->mkt_ops->updateFunnelStage(
            $oppId,
            (string)$this->input->post('funnel_status', true),
            (string)$this->input->post('reason', true),
            (string)$this->input->post('next_action', true),
            $this->input->post('next_followup_date', true) ?: null,
            (string)$this->input->post('loss_reason', true),
            $uid
        );
        if ($res['status'] === 'success') {
            addLog('Funnel Update', $res['message']);
        }
        $this->_json($res);
    }

    public function shift_closing()
    {
        grantAccessFor('all');
        $uid   = (int)sessPenggunaId();
        $oppId = (int)$this->input->post('opportunity_id');
        if (!$this->_canEditOpp($oppId, $uid)) {
            $this->_json(['status' => 'error', 'message' => 'Tidak memiliki akses menggeser Expected Closing Opportunity ini.']);
            return;
        }
        $res = $this->mkt_ops->shiftExpectedClosing(
            $oppId,
            (string)$this->input->post('expected_closing_date', true),
            (string)$this->input->post('reason', true),
            $uid
        );
        $this->_json($res);
    }

    public function update_value()
    {
        grantAccessFor('all');
        $uid   = (int)sessPenggunaId();
        $oppId = (int)$this->input->post('opportunity_id');
        if (!$this->_canEditOpp($oppId, $uid)) {
            $this->_json(['status' => 'error', 'message' => 'Hanya Marketing Owner atau Manajemen yang dapat mengubah Nilai Opportunity ini.']);
            return;
        }
        $res = $this->mkt_ops->updateOpportunityValue($oppId, $this->input->post(null, true), $uid);
        if ($res['status'] === 'success') {
            addLog('Update Nilai Opportunity Marketing', $res['message']);
        }
        $this->_json($res);
    }

    public function save_line()
    {
        grantAccessFor('all');
        $uid   = (int)sessPenggunaId();
        $oppId = (int)$this->input->post('opportunity_id');
        if (!$this->_canEditOpp($oppId, $uid)) {
            $this->_json(['status' => 'error', 'message' => 'Tidak memiliki akses mengubah Product Line Opportunity ini.']);
            return;
        }
        $post = $this->input->post(null, true);
        if (!empty($_FILES['line_evidence']['name'])) {
            if (!isset($_FILES['line_evidence']['error']) || (int)$_FILES['line_evidence']['error'] !== UPLOAD_ERR_OK) {
                $this->_json(['status' => 'error', 'message' => 'Gagal mengunggah lampiran kebutuhan produk (maks 10 MB).']);
                return;
            }
            $dir = FCPATH . 'uploads/marketing_lines/';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $ext = strtolower(pathinfo($_FILES['line_evidence']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'], true)) {
                $this->_json(['status' => 'error', 'message' => 'Format lampiran tidak didukung (pdf, jpg, png, doc/x, xls/x).']);
                return;
            }
            if ((int)$_FILES['line_evidence']['size'] > 10 * 1024 * 1024) {
                $this->_json(['status' => 'error', 'message' => 'Ukuran file lampiran maksimal 10 MB.']);
                return;
            }
            $fname = 'line_' . $oppId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            if (!move_uploaded_file($_FILES['line_evidence']['tmp_name'], $dir . $fname)) {
                $this->_json(['status' => 'error', 'message' => 'Gagal menyimpan file lampiran ke server.']);
                return;
            }
            $post['evidence_path'] = 'uploads/marketing_lines/' . $fname;
        }
        $res  = $this->mkt_ops->saveOpportunityLine($oppId, $post, (string)($post['reason'] ?? ''), $uid, true);
        $this->_json($res);
    }

    public function delete_line()
    {
        grantAccessFor('all');
        $uid    = (int)sessPenggunaId();
        $lineId = (int)$this->input->post('line_id');
        $line   = $this->db->get_where('mkt_opportunity_lines', ['id' => $lineId, 'deleted' => 0])->row();
        if (!$line || !$this->_canEditOpp((int)$line->opportunity_id, $uid)) {
            $this->_json(['status' => 'error', 'message' => 'Tidak memiliki akses menghapus Product Line ini.']);
            return;
        }
        $this->_json($this->mkt_ops->deleteOpportunityLine($lineId, $uid));
    }

    public function save_schedules()
    {
        grantAccessFor('all');
        $uid    = (int)sessPenggunaId();
        $lineId = (int)$this->input->post('opportunity_line_id');
        $line   = $this->db->get_where('mkt_opportunity_lines', ['id' => $lineId, 'deleted' => 0])->row();
        if (!$line || !$this->_canEditOpp((int)$line->opportunity_id, $uid)) {
            $this->_json(['status' => 'error', 'message' => 'Tidak memiliki akses mengubah jadwal pengiriman line ini.']);
            return;
        }

        $dates   = (array)$this->input->post('delivery_date', true);
        $qtys    = (array)$this->input->post('qty', true);
        $statuses= (array)$this->input->post('status', true);
        $notes   = (array)$this->input->post('notes', true);
        $rows = [];
        foreach ($dates as $i => $d) {
            $rows[] = [
                'delivery_date' => $d,
                'qty'           => $qtys[$i] ?? 0,
                'status'        => $statuses[$i] ?? 'Planned',
                'notes'         => $notes[$i] ?? '',
            ];
        }
        $this->_json($this->mkt_ops->saveDeliverySchedules($lineId, $rows, $uid));
    }

    public function save_quotation()
    {
        grantAccessFor('all');
        $uid   = (int)sessPenggunaId();
        $oppId = (int)$this->input->post('opportunity_id');
        if (!$this->_canEditOpp($oppId, $uid)) {
            $this->_json(['status' => 'error', 'message' => 'Tidak memiliki akses menambah Quotation pada Opportunity ini.']);
            return;
        }
        $this->_json($this->mkt_ops->saveQuotation($oppId, $this->input->post(null, true), $uid));
    }

    public function update_quotation_status()
    {
        grantAccessFor('all');
        $uid  = (int)sessPenggunaId();
        $qtId = (int)$this->input->post('id');
        $qt   = $this->db->get_where('mkt_quotations', ['id' => $qtId, 'deleted' => 0])->row();
        if (!$qt || !$this->_canEditOpp((int)$qt->opportunity_id, $uid)) {
            $this->_json(['status' => 'error', 'message' => 'Tidak memiliki akses mengubah status Quotation ini.']);
            return;
        }
        $this->_json($this->mkt_ops->updateQuotationStatus($qtId, (string)$this->input->post('status', true), $uid));
    }

    public function submit_closing()
    {
        grantAccessFor('all');
        $uid   = (int)sessPenggunaId();
        $oppId = (int)$this->input->post('opportunity_id');
        if (!$this->_canEditOpp($oppId, $uid)) {
            $this->_json(['status' => 'error', 'message' => 'Hanya Marketing Owner atau Manajemen yang dapat mengajukan closing.']);
            return;
        }

        $evidencePath = null;
        if (!empty($_FILES['closing_evidence']['name'])) {
            if (!isset($_FILES['closing_evidence']['error']) || (int)$_FILES['closing_evidence']['error'] !== UPLOAD_ERR_OK) {
                $this->_json(['status' => 'error', 'message' => 'Gagal mengunggah dokumen bukti closing (periksa ukuran file maksimal 15 MB).']);
                return;
            }
            $dir = FCPATH . 'uploads/marketing_closing/';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $ext = strtolower(pathinfo($_FILES['closing_evidence']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'], true)) {
                $this->_json(['status' => 'error', 'message' => 'Format dokumen bukti closing tidak didukung.']);
                return;
            }
            if ((int)$_FILES['closing_evidence']['size'] > 15 * 1024 * 1024) {
                $this->_json(['status' => 'error', 'message' => 'Ukuran file bukti maksimal 15 MB.']);
                return;
            }
            $fname = 'close_' . $oppId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            if (!move_uploaded_file($_FILES['closing_evidence']['tmp_name'], $dir . $fname)) {
                $this->_json(['status' => 'error', 'message' => 'Gagal menyimpan file bukti closing ke server.']);
                return;
            }
            $evidencePath = 'uploads/marketing_closing/' . $fname;
        }

        $res = $this->mkt_ops->submitClosing($oppId, $this->input->post(null, true), $evidencePath, $uid);
        if ($res['status'] === 'success') {
            addLog('Pengajuan Closing Marketing', $res['message']);
            $this->mkt_sys->notifyClosingSubmitted($oppId);
        }
        $this->_json($res);
    }

    public function validate_closing()
    {
        grantAccessFor('all');
        $uid = (int)sessPenggunaId();
        if (!$this->mkt_sys->canValidateClosing($uid)) {
            $this->_json(['status' => 'error', 'message' => 'Anda tidak terdaftar sebagai Validator Closing (atur di Master Konfigurasi).']);
            return;
        }
        $oppId = (int)$this->input->post('opportunity_id');
        $dec   = (string)$this->input->post('decision', true);
        $val   = $this->input->post('closing_validated_value', true);
        $cDate = $this->input->post('closing_date', true) ?: null;
        $notes = (string)$this->input->post('notes', true);

        $res = $this->mkt_ops->validateClosing($oppId, $dec, ($val !== '' && is_numeric($val)) ? (float)$val : null, $cDate, $notes, $uid);
        if ($res['status'] === 'success') {
            addLog('Validasi Closing Marketing', $res['message']);
            $this->mkt_sys->notifyClosingDecision($oppId, $dec, $notes, sessNama() ?: 'Validator Closing');
        }
        $this->_json($res);
    }

    public function toggle_pic_status()
    {
        grantAccessFor('all');
        if (!$this->mkt_sys->isMarketingManagerOrAdmin() && !isTeamMarketing() && !isCRO() && (int)sessPenggunaId() !== 754) {
            $this->_json(['status' => 'error', 'message' => 'Hanya Tim Marketing, CRO, atau Manajemen yang dapat mengubah status PIC.']);
            return;
        }
        $picId    = (int)$this->input->post('pic_id');
        $isActive = (int)$this->input->post('is_active');
        $reason   = trim((string)$this->input->post('reason', true));
        $ok = $this->mkt_sys->setPicActiveStatus($picId, $isActive, (int)sessPenggunaId(), $reason);
        $this->_json($ok
            ? ['status' => 'success', 'message' => $isActive ? 'PIC berhasil diaktifkan kembali.' : 'PIC dinonaktifkan tanpa menghapus riwayat (Spec C).']
            : ['status' => 'error', 'message' => 'Data PIC tidak ditemukan atau kolom is_active belum tersedia.']);
    }

    public function import_legacy_targets()
    {
        grantAccessFor('all');
        if (!$this->mkt_sys->isMarketingManagerOrAdmin()) {
            $this->_json(['status' => 'error', 'message' => 'Hanya Admin/Manajemen yang dapat menjalankan impor data target lama.']);
            return;
        }
        $this->_json($this->mkt_ops->importLegacyTargets((int)sessPenggunaId()));
    }

    private function _canEditOpp(int $oppId, int $uid): bool
    {
        if ($this->mkt_sys->isMarketingManagerOrAdmin()) {
            return true;
        }
        $opp = $this->db->select('marketing_owner_id')->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
        return ($opp && (int)$opp->marketing_owner_id === $uid);
    }

    private function _json(array $payload)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($payload));
    }
}
