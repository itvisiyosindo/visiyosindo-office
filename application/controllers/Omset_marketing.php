<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Omset_marketing extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_omset_marketing', 'md_omset');
        $this->load->helper('encrypt_helper');
    }

    private function canManageMapping()
    {
        return isAdmin() || isHrd() || isEksekutif() || (int) sessPenggunaId() === 754;
    }

    /**
     * Personal Marketing (non-Admin/CRO/Eksekutif/GM/Director/Head Regional)
     * tidak dapat membuka detail transaksi PO Penjualan Kantor (Kantor / CRO).
     */
    private function isRestrictedMarketingViewer()
    {
        $uid = (int) sessPenggunaId();
        if (isAdmin() || isCRO() || isEksekutif() || in_array($uid, [33, 54, 72, 77, 725], true)) {
            return false;
        }
        return isTeamMarketing() || in_array($uid, [105, 745], true);
    }

    private function resolveNavbarSwitch()
    {
        $from = strtolower((string) $this->input->get('from', true));
        if ($from === 'home') {
            return 'home';
        }
        $hasMarketingAccess = isAdmin() || isHrd() || isTeamMarketing() || isCRO() || isGa()
            || in_array((string) sessPenggunaId(), ['75', '755', '754', '64', '747'], true);
        return $hasMarketingAccess ? 'marketing' : 'home';
    }

    public function index()
    {
        grantAccessFor('all');

        $page_data['switch']             = $this->resolveNavbarSwitch();
        $page_data['page_name']          = 'marketing/v_omset_marketing';
        $page_data['page_title']         = 'Omset Marketing Realtime';
        $page_data['page_desc']          = 'Monitoring progress omset per marketing, tipe marketing, kantor/CRO/Visilab, dan produk secara realtime';
        $page_data['tahun_sekarang']     = (int) date('Y');
        $page_data['bulan_sekarang']     = (int) date('n');
        $page_data['minggu_sekarang']    = min(5, (int) ceil((int) date('j') / 7));
        $page_data['type_options']       = Md_omset_marketing::TYPE_OPTIONS;
        $page_data['kantor_options']     = Md_omset_marketing::KANTOR_OPTIONS;
        $page_data['canonical_groups']   = array_values(Md_omset_marketing::getCanonicalMarketingGroups());
        $page_data['mapping_users']      = $this->md_omset->getMappingList();
        $page_data['can_manage_mapping'] = $this->canManageMapping();

        $this->load->view('index', $page_data);
    }

    public function data()
    {
        grantAccessFor('all');

        $params = [
            'source'         => $this->input->get('source', true),
            'periode'        => $this->input->get('periode', true),
            'tahun'          => $this->input->get('tahun', true),
            'bulan'          => $this->input->get('bulan', true),
            'minggu'         => $this->input->get('minggu', true),
            'tanggal'        => $this->input->get('tanggal', true),
            'nilai_mode'     => $this->input->get('nilai_mode', true),
            'status_filter'  => $this->input->get('status_filter', true),
            'type_marketing' => $this->input->get('type_marketing', true),
            'kantor_unit'    => $this->input->get('kantor_unit', true),
            'marketing_id'   => $this->input->get('marketing_id', true),
            'produk'         => $this->input->get('produk', true),
            'visilab_only'   => $this->input->get('visilab_only', true),
            'pajak_filter'   => $this->input->get('pajak_filter', true),
            'marketing_only' => $this->input->get('marketing_only', true),
        ];

        $restrictKantorDetail = $this->isRestrictedMarketingViewer();

        if (function_exists('session_write_close')) {
            @session_write_close();
        }

        $result = $this->md_omset->getOmsetData($params);
        $result['meta']['restrict_kantor_detail'] = $restrictKantorDetail;
        if (!empty($result['by_marketing']) && is_array($result['by_marketing'])) {
            foreach ($result['by_marketing'] as &$bm) {
                $isKantorRow = (($bm['type_marketing'] ?? '') === 'Kantor / CRO');
                $bm['can_view_detail'] = !($restrictKantorDetail && $isKantorRow);
            }
            unset($bm);
        }
        if ($restrictKantorDetail && !empty($result['transactions']) && is_array($result['transactions'])) {
            $result['transactions'] = array_values(array_filter($result['transactions'], function ($t) {
                return ($t['type_marketing'] ?? '') !== 'Kantor / CRO';
            }));
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => 'success', 'data' => $result]));
    }

    public function activity_data()
    {
        grantAccessFor('all');

        $params = [
            'periode' => $this->input->get('periode', true),
            'tahun'   => $this->input->get('tahun', true),
            'bulan'   => $this->input->get('bulan', true),
            'minggu'  => $this->input->get('minggu', true),
            'tanggal' => $this->input->get('tanggal', true),
        ];

        if (function_exists('session_write_close')) {
            @session_write_close();
        }

        $result = $this->md_omset->getActivityAcquisitionData($params);
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => 'success', 'data' => $result]));
    }

    public function mapping_list()
    {
        grantAccessFor('all');

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status'         => 'success',
                'users'          => $this->md_omset->getMappingList(),
                'type_options'   => Md_omset_marketing::TYPE_OPTIONS,
                'kantor_options' => Md_omset_marketing::KANTOR_OPTIONS,
            ]));
    }

    public function save_mapping()
    {
        grantAccessFor('all');
        if (!$this->canManageMapping()) {
            $this->output
                ->set_status_header(403)
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => 'error', 'message' => 'Hanya Admin, HRD, atau Eksekutif yang dapat mengubah mapping tipe marketing.']));
            return;
        }

        $items = $this->input->post('items');
        if (!is_array($items) || empty($items)) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => 'error', 'message' => 'Data mapping kosong.']));
            return;
        }

        $updatedBy = (int) sessPenggunaId();
        $saved = 0;
        foreach ($items as $item) {
            $uid = isset($item['pengguna_id']) ? (int) $item['pengguna_id'] : 0;
            if ($uid <= 0) {
                continue;
            }
            $type   = isset($item['type_marketing']) ? trim((string) $item['type_marketing']) : 'Personal Marketing';
            $kantor = isset($item['kantor_unit']) ? trim((string) $item['kantor_unit']) : 'Kantor Pusat';
            $notes  = isset($item['catatan']) ? trim((string) $item['catatan']) : '';
            if ($this->md_omset->saveMapping($uid, $type, $kantor, $notes, $updatedBy)) {
                $saved++;
            }
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status'  => 'success',
                'message' => "Mapping tipe marketing berhasil disimpan ({$saved} personel).",
            ]));
    }
}
