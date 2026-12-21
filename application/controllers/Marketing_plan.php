<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller Weekly Plan (Spec D1), Transfer Request (Spec D1/K9),
 * dan Daily Activity + Verification Workflow (Spec D2).
 */
class Marketing_plan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_marketing_system', 'mkt_sys');
        $this->load->model('Md_marketing_ops', 'mkt_ops');
        $this->load->helper('encrypt_helper');
    }

    public function index()
    {
        grantAccessFor('all');

        $uid       = (int)sessPenggunaId();
        $isManager = $this->mkt_sys->isMarketingManagerOrAdmin();
        $tahun     = (int)($this->input->get('tahun') ?: date('Y'));
        $bulan     = $this->input->get('bulan') !== null && $this->input->get('bulan') !== '' ? (int)$this->input->get('bulan') : (int)date('n');
        $status    = trim((string)$this->input->get('status', true));
        $mktFilter = $isManager ? (int)$this->input->get('marketing_id') : $uid;

        $filters = [
            'tahun'        => $tahun,
            'bulan'        => $bulan > 0 ? $bulan : null,
            'status'       => $status !== '' ? $status : null,
            'marketing_id' => $mktFilter > 0 ? $mktFilter : null,
        ];

        $page_data['switch']            = 'marketing';
        $page_data['page_name']         = 'marketing_v2/v_weekly_plan';
        $page_data['page_title']        = 'Weekly Plan Marketing';
        $page_data['page_desc']         = 'Perencanaan Aktivitas Mingguan, Approval GM & Transfer Request (Spec D1)';
        $page_data['tahun']             = $tahun;
        $page_data['bulan']             = $bulan;
        $page_data['status_filter']     = $status;
        $page_data['marketing_filter']  = $mktFilter;
        $page_data['is_manager']        = $isManager;
        $page_data['can_approve']       = $this->mkt_sys->canApproveWeeklyPlan($uid);
        $page_data['plans']             = $this->mkt_ops->getWeeklyPlans($filters);
        $page_data['transfers']         = $this->mkt_ops->getTransferRequests();
        $page_data['prospects']         = $this->mkt_sys->getProspectList();
        $page_data['products']          = $this->mkt_sys->getProductCatalog();
        $page_data['stock_map']         = $this->mkt_sys->getStockReadinessMap();
        $page_data['marketing_users']   = $this->mkt_sys->getMarketingUsers();
        $page_data['activity_types']    = Md_marketing_system::ACTIVITY_TYPES;

        $this->load->view('index', $page_data);
    }

    public function daily()
    {
        grantAccessFor('all');

        $uid       = (int)sessPenggunaId();
        $isManager = $this->mkt_sys->isMarketingManagerOrAdmin();
        $canVerify = $this->mkt_sys->canVerifyDailyActivity($uid);
        $tahun     = (int)($this->input->get('tahun') ?: date('Y'));
        $bulan     = $this->input->get('bulan') !== null && $this->input->get('bulan') !== '' ? (int)$this->input->get('bulan') : (int)date('n');
        $vStatus    = trim((string)$this->input->get('verification_status', true));
        $leadStatus = strtoupper(trim((string)$this->input->get('lead_status', true)));
        if (!in_array($leadStatus, Marketing_kpi_engine::LEAD_STATUSES, true)) {
            $leadStatus = '';
        }
        $mktFilter  = ($isManager || $canVerify) ? (int)$this->input->get('marketing_id') : $uid;

        $filters = [
            'tahun'               => $tahun,
            'bulan'               => $bulan > 0 ? $bulan : null,
            'verification_status' => $vStatus !== '' ? $vStatus : null,
            'lead_status'         => $leadStatus !== '' ? $leadStatus : null,
            'marketing_id'        => $mktFilter > 0 ? $mktFilter : null,
        ];

        $page_data['switch']             = 'marketing';
        $page_data['page_name']          = 'marketing_v2/v_daily_activity';
        $page_data['page_title']         = 'Daily Activity & Verifikasi';
        $page_data['page_desc']          = 'Pencatatan Aktivitas, Status COOL/WARM/HOT, Multi-Produk Kebutuhan & Auto-Sync Pipeline HOT';
        $page_data['tahun']              = $tahun;
        $page_data['bulan']              = $bulan;
        $page_data['verif_filter']       = $vStatus;
        $page_data['lead_status_filter'] = $leadStatus;
        $page_data['marketing_filter']   = $mktFilter;
        $page_data['can_verify']         = $canVerify;
        $page_data['is_manager']         = $isManager;
        $page_data['activities']         = $this->mkt_ops->getDailyActivities($filters);
        $page_data['approved_plans']     = $this->mkt_ops->getWeeklyPlans([
            'approved_unrealized_only' => true,
            'marketing_id'             => $isManager ? null : $uid,
        ]);
        $page_data['prospects']          = $this->mkt_sys->getProspectList();
        $page_data['products']           = $this->mkt_sys->getProductCatalog();
        $page_data['marketing_users']    = $this->mkt_sys->getMarketingUsers();
        $page_data['active_users']       = $this->mkt_sys->getActiveUsers();
        $page_data['activity_types']     = Md_marketing_system::ACTIVITY_TYPES;

        $this->load->view('index', $page_data);
    }

    public function save_plan()
    {
        grantAccessFor('all');
        $uid  = (int)sessPenggunaId();
        $post = $this->input->post(null, true);
        if (!$this->mkt_sys->isMarketingManagerOrAdmin()) {
            $post['marketing_id'] = $uid;
            if (!empty($post['id'])) {
                $existing = $this->db->select('marketing_id')->get_where('mkt_weekly_plans', ['id' => (int)$post['id'], 'deleted' => 0])->row();
                if (!$existing || (int)$existing->marketing_id !== $uid) {
                    $this->_json(['status' => 'error', 'message' => 'Anda tidak berhak mengubah Weekly Plan milik marketing lain.']);
                    return;
                }
            }
        }
        $submitNow = !empty($post['submit_now']);
        $res = $this->mkt_ops->saveWeeklyPlan($post, $uid, $submitNow);
        if ($res['status'] === 'success') {
            addLog('Weekly Plan Marketing', $res['message']);
            if ($submitNow && !empty($res['plan_id'])) {
                $this->mkt_sys->notifyWeeklyPlanSubmitted((int)$res['plan_id']);
            }
            if (!empty($res['transfer_id'])) {
                $this->mkt_sys->notifyTransferRequested((int)$res['transfer_id']);
            }
        }
        $this->_json($res);
    }

    public function submit_plan()
    {
        grantAccessFor('all');
        $planId = (int)$this->input->post('id');
        $plan   = $this->db->get_where('mkt_weekly_plans', ['id' => $planId, 'deleted' => 0])->row();
        if (!$plan) {
            $this->_json(['status' => 'error', 'message' => 'Weekly Plan tidak ditemukan.']);
            return;
        }
        if ((int)$plan->marketing_id !== (int)sessPenggunaId() && !$this->mkt_sys->isMarketingManagerOrAdmin()) {
            $this->_json(['status' => 'error', 'message' => 'Anda tidak berhak mengirim Weekly Plan milik orang lain.']);
            return;
        }
        if (!in_array($plan->status, ['Draft', 'Revision'], true)) {
            $this->_json(['status' => 'error', 'message' => 'Hanya plan Draft/Revision yang dapat dikirim ke approval GM.']);
            return;
        }
        $this->db->where('id', $planId)->update('mkt_weekly_plans', [
            'status'       => 'Submitted',
            'submitted_at' => date('Y-m-d H:i:s'),
            'updated_by'   => (int)sessPenggunaId(),
        ]);
        $this->mkt_sys->logHistory('plan', $planId, 'plan_submitted', 'status', $plan->status, 'Submitted', ['plan_code' => $plan->plan_code], null, (int)sessPenggunaId(), $plan->opportunity_id ? (int)$plan->opportunity_id : null, (int)$plan->prospect_id);
        $this->mkt_sys->notifyWeeklyPlanSubmitted($planId);
        $this->_json(['status' => 'success', 'message' => "Weekly Plan {$plan->plan_code} berhasil dikirim untuk approval GM."]);
    }

    public function approve_plan()
    {
        grantAccessFor('all');
        $uid = (int)sessPenggunaId();
        if (!$this->mkt_sys->canApproveWeeklyPlan($uid)) {
            $this->_json(['status' => 'error', 'message' => 'Hanya General Manager / Eksekutif / Admin yang berwenang menyetujui Weekly Plan.']);
            return;
        }
        $planId   = (int)$this->input->post('id');
        $decision = trim((string)$this->input->post('decision', true));
        $notes    = trim((string)$this->input->post('notes', true));
        $res      = $this->mkt_ops->decideWeeklyPlan($planId, $decision, $notes, $uid);
        if ($res['status'] === 'success') {
            addLog('Approval Weekly Plan', $res['message']);
            $this->mkt_sys->notifyWeeklyPlanDecision($planId, $decision, $notes, sessNama() ?: 'General Manager');
        }
        $this->_json($res);
    }

    public function edit_approved_plan()
    {
        grantAccessFor('all');
        $uid     = (int)sessPenggunaId();
        $planId  = (int)$this->input->post('id');
        $newDate = trim((string)$this->input->post('planned_date', true));
        $newPic  = (int)$this->input->post('pic_id');
        $reason  = trim((string)$this->input->post('reason', true));

        $plan = $this->db->get_where('mkt_weekly_plans', ['id' => $planId, 'deleted' => 0])->row();
        if (!$plan) {
            $this->_json(['status' => 'error', 'message' => 'Weekly Plan tidak ditemukan.']);
            return;
        }
        if ((int)$plan->marketing_id !== $uid && !$this->mkt_sys->isMarketingManagerOrAdmin()) {
            $this->_json(['status' => 'error', 'message' => 'Tidak memiliki akses mengubah Weekly Plan ini.']);
            return;
        }
        $res = $this->mkt_ops->updateApprovedPlanDateOrPic($planId, $newDate, $newPic, $reason, $uid);
        $this->_json($res);
    }

    public function decide_transfer()
    {
        grantAccessFor('all');
        $uid = (int)sessPenggunaId();
        if (!$this->mkt_sys->canApproveWeeklyPlan($uid)) {
            $this->_json(['status' => 'error', 'message' => 'Hanya GM / Admin yang berwenang memutuskan Transfer Request Opportunity.']);
            return;
        }
        $trId     = (int)$this->input->post('id');
        $decision = trim((string)$this->input->post('decision', true));
        $effDate  = trim((string)$this->input->post('effective_date', true)) ?: date('Y-m-d');
        $notes    = trim((string)$this->input->post('notes', true));
        $res      = $this->mkt_ops->decideTransferRequest($trId, $decision, $effDate, $notes, $uid);
        if ($res['status'] === 'success') {
            addLog('Transfer Request Opportunity', $res['message']);
            $this->mkt_sys->notifyTransferDecision($trId, $decision, $effDate, $notes, sessNama() ?: 'General Manager');
        }
        $this->_json($res);
    }

    public function save_activity()
    {
        grantAccessFor('all');
        $uid  = (int)sessPenggunaId();
        $post = $this->input->post(null, true);
        if (!$this->mkt_sys->isMarketingManagerOrAdmin()) {
            $post['activity_owner_id'] = $uid;
            if (!empty($post['id'])) {
                $existing = $this->db->select('activity_owner_id')->get_where('mkt_daily_activities', ['id' => (int)$post['id'], 'deleted' => 0])->row();
                if (!$existing || (int)$existing->activity_owner_id !== $uid) {
                    $this->_json(['status' => 'error', 'message' => 'Anda tidak berhak mengubah Daily Activity milik marketing lain.']);
                    return;
                }
            }
        }

        $evidencePath = null;
        if (!empty($_FILES['evidence_file']['name'])) {
            if (!isset($_FILES['evidence_file']['error']) || (int)$_FILES['evidence_file']['error'] !== UPLOAD_ERR_OK) {
                $this->_json(['status' => 'error', 'message' => 'Gagal mengunggah file lampiran (periksa ukuran file maksimal 10 MB).']);
                return;
            }
            $uploadDir = FCPATH . 'uploads/marketing_activity/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $ext = strtolower(pathinfo($_FILES['evidence_file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'xls', 'xlsx'], true)) {
                $this->_json(['status' => 'error', 'message' => 'Format lampiran tidak didukung (izinkan: jpg, png, pdf, doc/x, xls/x).']);
                return;
            }
            if ((int)$_FILES['evidence_file']['size'] > 10 * 1024 * 1024) {
                $this->_json(['status' => 'error', 'message' => 'Ukuran file lampiran maksimal 10 MB.']);
                return;
            }
            $fname = 'act_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (!move_uploaded_file($_FILES['evidence_file']['tmp_name'], $uploadDir . $fname)) {
                $this->_json(['status' => 'error', 'message' => 'Gagal menyimpan file lampiran ke server.']);
                return;
            }
            $evidencePath = 'uploads/marketing_activity/' . $fname;
        }

        // Rakit array multi-produk & qty kebutuhan dari input form
        $items = [];
        $itemBarang = isset($post['item_id_barang']) && is_array($post['item_id_barang']) ? $post['item_id_barang'] : [];
        $itemNama   = isset($post['item_nama_produk']) && is_array($post['item_nama_produk']) ? $post['item_nama_produk'] : [];
        $itemUom    = isset($post['item_uom']) && is_array($post['item_uom']) ? $post['item_uom'] : [];
        $itemQty    = isset($post['item_qty']) && is_array($post['item_qty']) ? $post['item_qty'] : [];
        $rowCount   = max(count($itemBarang), count($itemNama));
        for ($i = 0; $i < $rowCount; $i++) {
            $bid  = $itemBarang[$i] ?? '';
            $nama = trim((string)($itemNama[$i] ?? ''));
            if (($bid === '' || (int)$bid <= 0) && $nama === '') {
                continue;
            }
            $items[] = [
                'id_barang'   => ($bid !== '' && (int)$bid > 0) ? (int)$bid : null,
                'nama_produk' => $nama,
                'uom'         => trim((string)($itemUom[$i] ?? 'unit')),
                'qty'         => $itemQty[$i] ?? '',
            ];
        }
        $post['items'] = $items;

        $res = $this->mkt_ops->saveDailyActivity($post, $uid, $evidencePath);
        if ($res['status'] === 'success') {
            addLog('Daily Activity Marketing', $res['message']);
        }
        $this->_json($res);
    }

    public function verify_activity()
    {
        grantAccessFor('all');
        $uid = (int)sessPenggunaId();
        if (!$this->mkt_sys->canVerifyDailyActivity($uid)) {
            $this->_json(['status' => 'error', 'message' => 'Anda tidak terdaftar sebagai Verifikator Daily Activity (atur di Master Konfigurasi).']);
            return;
        }
        $actId    = (int)$this->input->post('id');
        $decision = trim((string)$this->input->post('decision', true));
        $notes    = trim((string)$this->input->post('notes', true));
        $res      = $this->mkt_ops->verifyDailyActivity($actId, $decision, $notes, $uid);
        if ($res['status'] === 'success') {
            addLog('Verifikasi Daily Activity', $res['message']);
            $this->mkt_sys->notifyDailyActivityNeedsAttention($actId, $decision, $notes, sessNama() ?: 'Verifikator');
        }
        $this->_json($res);
    }

    public function get_pics_by_prospect($prospectId)
    {
        grantAccessFor('all');
        $pid = (int)$prospectId;
        $hasActive = $this->db->field_exists('is_active', 'calonpelangganpic');
        $q = $this->db->select('id, namapic, jabatanpic, teleponpic' . ($hasActive ? ', is_active' : ''))
            ->from('calonpelangganpic')
            ->where('idpic', $pid)
            ->where('deleted', 0);
        if ($hasActive) {
            $q->where('is_active', 1);
        }
        $rows = $q->order_by('namapic', 'ASC')->get()->result_array();
        $this->_json(['status' => 'success', 'data' => $rows]);
    }

    public function get_opportunities_by_prospect($prospectId)
    {
        grantAccessFor('all');
        $pid = (int)$prospectId;
        $rows = $this->db->select('o.id, o.opportunity_code, o.title, o.funnel_status, o.marketing_owner_id, p.nama AS owner_nama')
            ->from('mkt_opportunities o')
            ->join('pengguna p', 'p.pengguna_id = o.marketing_owner_id', 'left')
            ->where('o.prospect_id', $pid)
            ->where('o.deleted', 0)
            ->where_in('o.funnel_status', Marketing_kpi_engine::ACTIVE_FUNNEL_STATUSES)
            ->order_by('o.id', 'DESC')
            ->get()
            ->result_array();
        $this->_json(['status' => 'success', 'data' => $rows]);
    }

    public function get_prospect_activity_context($prospectId)
    {
        grantAccessFor('all');
        $ctx = $this->mkt_ops->getProspectActivityContext((int)$prospectId);
        $this->_json(['status' => 'success', 'data' => $ctx]);
    }

    public function get_plan_history($planId)
    {
        grantAccessFor('all');
        $logs = $this->mkt_sys->getAuditHistory('plan', (int)$planId, null, null, 40);
        $this->_json(['status' => 'success', 'data' => $logs]);
    }

    private function _json(array $payload)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($payload));
    }
}
