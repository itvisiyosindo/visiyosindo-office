<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Master Konfigurasi Sistem Marketing Terintegrasi VYM (Spec C & Spec I).
 * Mengelola Funnel Probability Master, Target KPI Bulanan/Tahunan, Kewenangan Verifikator/Validator,
 * Jenis Dokumen Bukti Closing, Metode Target Harian, dan Aturan KPI tanpa hardcode permanen.
 */
class Marketing_config extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_marketing_system', 'mkt_sys');
        $this->load->helper('encrypt_helper');
    }

    private function guardManager()
    {
        grantAccessFor('all');
        if (!$this->mkt_sys->canManageConfig()) {
            if ($this->input->is_ajax_request()) {
                $this->output->set_status_header(403)
                    ->set_content_type('application/json')
                    ->set_output(json_encode(['status' => 'error', 'message' => 'Hanya Manajemen (Admin/GM/Eksekutif/HRD) yang dapat mengubah Master Konfigurasi Marketing.']));
                exit;
            }
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses ke Master Konfigurasi Marketing.');
            redirect(base_url('marketing_dashboard'));
        }
    }

    public function index()
    {
        $this->guardManager();

        $tahun       = (int)($this->input->get('tahun') ?: date('Y'));
        $marketingId = max(0, (int)$this->input->get('marketing_id'));
        $tabParam    = trim((string)$this->input->get('tab', true));
        $activeTab   = ($tabParam === 'targets' || $this->input->get('tahun') !== null || $this->input->get('marketing_id') !== null)
            ? 'targets'
            : ($tabParam ?: 'prob');
        $cfg         = $this->mkt_sys->getAllConfig();

        $page_data['switch']               = 'marketing';
        $page_data['page_name']            = 'marketing_v2/v_config';
        $page_data['page_title']           = 'Master Konfigurasi Marketing';
        $page_data['page_desc']            = 'Funnel Probability Master, Target KPI per Marketing, dan Parameter Go-Live';
        $page_data['tahun']                = $tahun;
        $page_data['marketing_id']         = $marketingId;
        $page_data['active_tab']           = $activeTab;
        $page_data['cfg']                  = $cfg;
        $page_data['prob_master']          = $this->mkt_sys->getProbabilityMaster();
        $page_data['closing_doc_types']    = $this->mkt_sys->getClosingDocTypes();
        $page_data['verifier_ids']         = array_map('intval', json_decode($cfg['verifier_user_ids'] ?: '[]', true) ?: []);
        $page_data['validator_ids']        = array_map('intval', json_decode($cfg['closing_validator_user_ids'] ?: '[]', true) ?: []);
        $page_data['active_users']         = $this->mkt_sys->getActiveUsers();
        $page_data['marketing_users']      = $this->mkt_sys->getMarketingUsers();
        $page_data['configured_mkt_ids']   = $this->mkt_sys->getConfiguredKpiMarketingIds($tahun);
        $page_data['kpi_targets_year']     = $this->mkt_sys->getKpiTargetsYear($tahun, $marketingId);
        $page_data['default_targets_year'] = $marketingId > 0 ? $this->mkt_sys->getKpiTargetsYear($tahun, 0) : [];
        $page_data['audit_logs']           = $this->mkt_sys->getAuditHistory('config', null, null, null, 30);

        $this->load->view('index', $page_data);
    }

    public function save_probability()
    {
        $this->guardManager();

        $cool = $this->input->post('prob_cool', true);
        $warm = $this->input->post('prob_warm', true);
        $hot  = $this->input->post('prob_hot', true);

        foreach (['COOL' => $cool, 'WARM' => $warm, 'HOT' => $hot] as $lbl => $val) {
            if ($val === '' || !is_numeric($val) || (float)$val < 0 || (float)$val > 100) {
                $this->_json(['status' => 'error', 'message' => "Probabilitas {$lbl} wajib angka 0–100."]);
                return;
            }
        }

        $pairs = [
            'prob_cool'            => round((float)$cool, 2),
            'prob_warm'            => round((float)$warm, 2),
            'prob_hot'             => round((float)$hot, 2),
            'prob_confirmed'       => $this->input->post('prob_confirmed') ? '1' : '0',
            'funnel_criteria_cool' => trim((string)$this->input->post('funnel_criteria_cool', true)),
            'funnel_criteria_warm' => trim((string)$this->input->post('funnel_criteria_warm', true)),
            'funnel_criteria_hot'  => trim((string)$this->input->post('funnel_criteria_hot', true)),
        ];

        $this->mkt_sys->saveConfigBatch($pairs, (int)sessPenggunaId(), 'probability');

        // Opsi sinkronkan probabilitas seluruh Opportunity aktif (COOL/WARM/HOT) ke master baru
        if ($this->input->post('sync_active_opportunities')) {
            foreach (['COOL' => $pairs['prob_cool'], 'WARM' => $pairs['prob_warm'], 'HOT' => $pairs['prob_hot']] as $st => $pr) {
                $this->db->where(['funnel_status' => $st, 'deleted' => 0])
                    ->update('mkt_opportunities', ['closing_probability' => $pr, 'updated_by' => (int)sessPenggunaId()]);
            }
        }

        addLog('Master Konfigurasi Marketing', 'Memperbarui Funnel Probability Master (COOL/WARM/HOT)');
        $this->_json(['status' => 'success', 'message' => 'Funnel Probability Master berhasil disimpan.']);
    }

    public function save_operational()
    {
        $this->guardManager();

        $verifierIds  = array_values(array_unique(array_filter(array_map('intval', (array)$this->input->post('verifier_user_ids')))));
        $validatorIds = array_values(array_unique(array_filter(array_map('intval', (array)$this->input->post('closing_validator_user_ids')))));

        $docTypesRaw = trim((string)$this->input->post('closing_doc_types_text', true));
        $docTypes = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $docTypesRaw))));
        if (empty($docTypes)) {
            $docTypes = Md_marketing_system::DEFAULT_CLOSING_DOC_TYPES;
        }

        $method = (string)$this->input->post('daily_target_method', true);
        if (!in_array($method, ['working_days', 'calendar_days', 'custom_days'], true)) {
            $method = 'working_days';
        }
        $customDays = max(1, min(31, (int)$this->input->post('daily_target_custom_days', true)));
        $overdue    = max(1, min(365, (int)$this->input->post('overdue_days_threshold', true)));
        $capMax     = max(100, min(200, (int)$this->input->post('kpi_cap_max', true)));
        $cutoff     = max(1, min(31, (int)$this->input->post('cutoff_day', true)));

        $cronToken = trim((string)$this->input->post('cron_overdue_token', true));
        if ($cronToken === '') {
            $cronToken = 'vym_mkt_overdue_2026';
        }

        $pairs = [
            'verifier_user_ids'          => json_encode($verifierIds),
            'closing_validator_user_ids' => json_encode($validatorIds),
            'closing_doc_types'          => json_encode($docTypes),
            'daily_target_method'        => $method,
            'daily_target_custom_days'   => (string)$customDays,
            'overdue_days_threshold'     => (string)$overdue,
            'kpi_cap_max'                => (string)$capMax,
            'kpi_empty_target_rule'      => 'reweight_active',
            'cutoff_day'                 => (string)$cutoff,
            'revenue_recognition_note'   => trim((string)$this->input->post('revenue_recognition_note', true)),
            'enable_wa_notif'            => $this->input->post('enable_wa_notif') ? '1' : '0',
            'cron_overdue_token'         => $cronToken,
        ];

        $this->mkt_sys->saveConfigBatch($pairs, (int)sessPenggunaId(), 'operational');
        addLog('Master Konfigurasi Marketing', 'Memperbarui Parameter Operasional & Kewenangan Verifikasi/Validasi');
        $this->_json(['status' => 'success', 'message' => 'Parameter operasional & kewenangan berhasil disimpan.']);
    }

    public function save_kpi_targets()
    {
        $this->guardManager();

        $tahun       = (int)$this->input->post('tahun');
        $marketingId = max(0, (int)$this->input->post('marketing_id'));
        $months      = $this->input->post('months');
        if ($tahun < 2020 || $tahun > 2100 || !is_array($months)) {
            $this->_json(['status' => 'error', 'message' => 'Data target KPI tidak valid.']);
            return;
        }

        $scopeLabel = 'Standar Default (Semua Marketing)';
        if ($marketingId > 0) {
            $uRow = $this->db->select('nama')->get_where('pengguna', ['pengguna_id' => $marketingId])->row();
            $scopeLabel = $uRow && !empty($uRow->nama) ? $uRow->nama : ("Marketing #{$marketingId}");
        }

        $uid = (int)sessPenggunaId();
        $saved = 0;
        foreach ($months as $bulanKey => $row) {
            $bulan = (int)$bulanKey;
            if ($bulan < 1 || $bulan > 12 || !is_array($row)) {
                continue;
            }
            $this->mkt_sys->saveKpiTargetMonth($tahun, $bulan, $row, $uid, $marketingId);
            $saved++;
        }

        addLog('Master Konfigurasi Marketing', "Memperbarui Target KPI {$scopeLabel} Tahun {$tahun} ({$saved} bulan)");
        $this->_json(['status' => 'success', 'message' => "Target KPI untuk {$scopeLabel} tahun {$tahun} berhasil disimpan ({$saved} bulan)."]);
    }

    /** AJAX: aktual KPI manual satu tahun untuk satu marketing. */
    public function kpi_manual_year()
    {
        $this->guardManager();
        $tahun       = (int)$this->input->get('tahun');
        $marketingId = (int)$this->input->get('marketing_id');
        if ($tahun < 2020 || $tahun > 2100 || $marketingId <= 0) {
            $this->_json(['status' => 'error', 'message' => 'Tahun atau marketing tidak valid.']);
            return;
        }
        $this->_json(['status' => 'success', 'data' => (object)$this->mkt_sys->getKpiManualYear($tahun, $marketingId)]);
    }

    public function save_kpi_manual()
    {
        $this->guardManager();
        $tahun       = (int)$this->input->post('tahun');
        $marketingId = (int)$this->input->post('marketing_id');
        $months      = $this->input->post('months');
        $uRow = $marketingId > 0
            ? $this->db->select('nama')->get_where('pengguna', ['pengguna_id' => $marketingId])->row()
            : null;
        if ($tahun < 2020 || $tahun > 2100 || !$uRow || !is_array($months)) {
            $this->_json(['status' => 'error', 'message' => 'Data KPI manual tidak valid.']);
            return;
        }

        $saved = 0;
        $this->db->trans_begin();
        try {
            foreach ($months as $bulanKey => $row) {
                $bulan = (int)$bulanKey;
                if ($bulan >= 1 && $bulan <= 12 && is_array($row)
                    && $this->mkt_sys->saveKpiManualMonth($tahun, $bulan, $marketingId, $row, (int)sessPenggunaId())) {
                    $saved++;
                }
            }
            if ($this->db->trans_status() === false) {
                throw new RuntimeException('Transaksi KPI manual gagal.');
            }
            $this->db->trans_commit();
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            log_message('error', 'save_kpi_manual: ' . $e->getMessage());
            $this->_json(['status' => 'error', 'message' => 'KPI manual gagal disimpan. Tidak ada data yang berubah.']);
            return;
        }

        if ($saved > 0) {
            addLog('KPI Marketing', "Input manual KPI {$uRow->nama} Tahun {$tahun} ({$saved} bulan berubah)");
        }
        $this->_json(['status' => 'success', 'message' => "KPI manual {$uRow->nama} tahun {$tahun} tersimpan ({$saved} bulan berubah)."]);
    }

    private function _json(array $payload)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($payload));
    }
}
