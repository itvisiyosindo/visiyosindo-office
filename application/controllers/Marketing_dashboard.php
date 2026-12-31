<?php
defined('BASEPATH') or exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Unified Dashboard & Reporting Hub for Sistem Marketing Terintegrasi VYM.
 * Covers all 10 required dashboards (Spec F), 7 Demand Forecast widgets (Spec L7),
 * Target vs Actual Invoice Revenue (Spec D5 & M), KPI Marketing Scorecard (Spec E),
 * and multi-sheet Excel Export.
 */
class Marketing_dashboard extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_marketing_system', 'mkt_sys');
        $this->load->model('Md_marketing_analytics', 'mkt_ana');
        $this->load->helper('encrypt_helper');
    }

    private function _resolveFilters(): array
    {
        $uid       = (int)sessPenggunaId();
        $isManager = $this->mkt_sys->isMarketingManagerOrAdmin();
        $mktInput  = (int)$this->input->get('marketing_id');

        return [
            'tahun'                   => (int)($this->input->get('tahun') ?: date('Y')),
            'bulan'                   => (int)($this->input->get('bulan') ?: date('n')),
            'kpi_dari'                => (int)$this->input->get('kpi_dari'),
            'kpi_sampai'              => (int)$this->input->get('kpi_sampai'),
            'marketing_id'            => $isManager ? ($mktInput > 0 ? $mktInput : null) : $uid,
            'prospect_id'             => (int)$this->input->get('prospect_id') ?: null,
            'opportunity_id'          => (int)$this->input->get('opportunity_id') ?: null,
            'provinsi'                => trim((string)$this->input->get('provinsi', true)),
            'funnel_status'           => trim((string)$this->input->get('funnel_status', true)),
            'kategori'                => trim((string)$this->input->get('kategori', true)),
            'brand'                   => trim((string)$this->input->get('brand', true)),
            'id_barang'               => (int)$this->input->get('id_barang') ?: null,
            'closing_month'           => trim((string)$this->input->get('closing_month', true)),
            'target_order_month'      => trim((string)$this->input->get('target_order_month', true)),
            'expected_delivery_month' => trim((string)$this->input->get('expected_delivery_month', true)),
        ];
    }

    public function index()
    {
        grantAccessFor('all');

        $uid       = (int)sessPenggunaId();
        $isManager = $this->mkt_sys->isMarketingManagerOrAdmin();
        $mktInput  = (int)$this->input->get('marketing_id');

        $filters = [
            'tahun'             => (int)($this->input->get('tahun') ?: date('Y')),
            'bulan'             => (int)($this->input->get('bulan') ?: date('n')),
            'period_mode'       => trim((string)($this->input->get('period_mode', true) ?: 'bulanan')),
            'marketing_id'      => $isManager ? ($mktInput > 0 ? $mktInput : null) : $uid,
            'provinsi'          => trim((string)$this->input->get('provinsi', true)),
            'search'            => trim((string)$this->input->get('q', true)),
            'selected_prospect' => (int)$this->input->get('prospect_id') ?: null,
        ];

        $crm = $this->mkt_ana->buildCrmDashboardPayload($filters);

        $page_data['switch']          = 'marketing';
        $page_data['page_name']       = 'marketing_v2/v_dashboard';
        $page_data['page_title']      = 'Dashboard Marketing — Marketing CRM & Sales Funnel';
        $page_data['page_desc']       = 'Monitoring aktivitas, perkembangan funnel, dan potensi penjualan per Rumah Sakit / Klinik';
        $page_data['crm']             = $crm;
        $page_data['is_manager']      = $isManager;
        $page_data['marketing_users'] = $this->mkt_sys->getMarketingUsers();
        $page_data['provinces']       = $this->mkt_ana->getAvailableProvinces();

        $this->load->view('index', $page_data);
    }

    /**
     * Halaman analitik lanjutan: Target vs Omzet Invoice Accounting, Demand Forecast & KPI 4 Komponen.
     */
    public function kpi()
    {
        grantAccessFor('all');

        $filters   = $this->_resolveFilters();
        $payload   = $this->mkt_ana->buildDashboardPayload($filters);
        $isManager = $this->mkt_sys->isMarketingManagerOrAdmin();

        $page_data['switch']              = 'marketing';
        $page_data['page_name']           = 'marketing_v2/v_kpi_report';
        $page_data['page_title']          = 'Target, KPI & Omzet Marketing';
        $page_data['page_desc']           = 'KPI 4 Komponen, Demand Forecast Stok Gudang & Realisasi Omzet Invoice Accounting';
        $page_data['dashboard']           = $payload;
        $page_data['is_manager']          = $isManager;
        $page_data['can_input_kpi']       = $this->mkt_sys->canManageConfig();
        $page_data['marketing_users']       = $this->mkt_sys->getMarketingUsers();
        $page_data['selected_prospect_opt'] = $this->mkt_sys->getProspectOptionById($filters['prospect_id']);
        $page_data['opportunity_options']   = $this->mkt_ana->getOpportunityOptions($isManager ? null : (int)sessPenggunaId());
        $page_data['provinces']             = $this->mkt_ana->getAvailableProvinces();
        $page_data['categories']            = $this->mkt_ana->getAvailableCategories();
        $page_data['brands']                = $this->mkt_ana->getAvailableBrands();
        $page_data['products']              = $this->mkt_sys->getProductCatalog();

        $this->load->view('index', $page_data);
    }

    /**
     * AJAX detail Customer Funnel History (untuk panel bawah Dashboard Marketing).
     */
    public function customer_history($prospectId)
    {
        grantAccessFor('all');
        $uid       = (int)sessPenggunaId();
        $isManager = $this->mkt_sys->isMarketingManagerOrAdmin();
        $mktFilter = $isManager ? ((int)$this->input->get('marketing_id') ?: null) : $uid;
        $detail    = $this->mkt_ana->getCustomerFunnelHistoryDetail((int)$prospectId, $mktFilter);
        if (!$detail) {
            $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'Data RS/Klinik tidak ditemukan.']));
            return;
        }
        $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'success', 'data' => $detail]));
    }

    /**
     * AJAX Update Next Action langsung dari panel Customer Funnel History di Dashboard.
     */
    public function update_next_action()
    {
        grantAccessFor('all');
        $this->load->model('Md_marketing_ops', 'mkt_ops');
        $res = $this->mkt_ops->updateQuickNextAction(
            (int)$this->input->post('prospect_id'),
            $this->input->post('opportunity_id') ? (int)$this->input->post('opportunity_id') : null,
            (string)$this->input->post('next_action', true),
            $this->input->post('next_followup_date', true) ?: null,
            (int)sessPenggunaId()
        );
        if ($res['status'] === 'success') {
            addLog('Update Next Action Marketing', $res['message']);
        }
        $this->output->set_content_type('application/json')->set_output(json_encode($res));
    }

    public function export_excel()
    {
        grantAccessFor('all');

        $filters = $this->_resolveFilters();
        $payload = $this->mkt_ana->buildDashboardPayload($filters);

        $spreadsheet = new Spreadsheet();

        // Sheet 1: KPI Marketing Scorecard
        $s1 = $spreadsheet->getActiveSheet();
        $s1->setTitle('KPI Marketing');
        $s1->fromArray([
            ['Marketing', 'Activity (25%)', 'Engagement (20%)', 'Funnel (25%)', 'Sales Ach (30%)', 'KPI Akhir', 'Grade', 'Gross Pipeline', 'Weighted Pipeline', 'Closing WON', 'New Customer', 'Omzet Invoice (Accounting)'],
        ], null, 'A1');
        $r = 2;
        foreach ($payload['kpi_report'] as $row) {
            $c = $row['kpi']['components'];
            $ct = $row['contribution'];
            $s1->fromArray([[
                $row['nama_marketing'],
                $c['activity_performance']['score'] ?? '-',
                $c['customer_engagement']['score'] ?? '-',
                $c['sales_funnel_performance']['score'] ?? '-',
                $c['sales_achievement']['score'] ?? '-',
                $row['kpi']['final_score'] ?? '-',
                $row['kpi']['grade'],
                $ct['gross_pipeline'],
                $ct['weighted_pipeline'],
                $ct['closed_won_count'],
                $ct['new_customer_count'],
                $ct['invoice_revenue'],
            ]], null, 'A' . $r++);
        }

        // Sheet Penilaian KPI 6 indikator (nilai yang tampil di tab KPI Marketing)
        $sp = $spreadsheet->createSheet();
        $sp->setTitle('Penilaian KPI');
        $head = ['Marketing'];
        foreach (['Laporan Funnel', 'Omzet', 'New Customer', 'Closing Deal', 'Penawaran', 'Demo/Presentasi'] as $lbl) {
            array_push($head, $lbl . ' Aktual', $lbl . ' Target', $lbl . ' (%)');
        }
        array_push($head, 'Total Penilaian (%)', 'Kategori', 'Sumber');
        $sp->fromArray([$head], null, 'A1');
        $r = 2;
        foreach ($payload['kpi_report'] as $row) {
            $p6   = $row['penilaian_kpi'];
            $line = [$row['nama_marketing']];
            foreach (Marketing_kpi_engine::KPI6_KEYS as $k) {
                $ind = $p6['indicators'][$k];
                array_push($line, $ind['actual'], $ind['target'] ?? '-', $ind['pct'] ?? '-');
            }
            array_push($line, $p6['total_penilaian'] ?? '-', $p6['kategori']['label'], $p6['has_manual'] ? 'Ada input manual' : 'Otomatis');
            $sp->fromArray([$line], null, 'A' . $r++, true);
        }

        // Sheet Rata-rata KPI (hanya bila filter rentang bulan dipakai)
        if (!empty($payload['kpi_range'])) {
            $range = $payload['kpi_range'];
            $sa = $spreadsheet->createSheet();
            $sa->setTitle('Rata-rata KPI');
            $nmBulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $head = ['Marketing', 'Laporan Funnel (%)', 'Omzet (%)', 'New Customer (%)', 'Closing Deal (%)', 'Penawaran (%)', 'Demo/Presentasi (%)', 'Rata-rata Total (%)', 'Kategori', 'Bulan Dihitung'];
            for ($b = $range['dari']; $b <= $range['sampai']; $b++) {
                $head[] = 'Total ' . $nmBulan[$b] . ' (%)';
            }
            $sa->fromArray([[sprintf('Periode %s s/d %s %d', $nmBulan[$range['dari']], $nmBulan[$range['sampai']], $payload['filters']['tahun'])], $head], null, 'A1');
            $r = 3;
            foreach ($range['rows'] as $row) {
                $avg  = $row['average'];
                $line = [$row['nama_marketing']];
                foreach (Marketing_kpi_engine::KPI6_KEYS as $k) {
                    $line[] = $avg['pct'][$k] ?? '-';
                }
                array_push($line, $avg['total_penilaian'] ?? '-', $avg['kategori']['label'], count($avg['months_counted']));
                foreach ($row['months'] as $mo) {
                    $line[] = $mo['counted'] ? $mo['total'] : '-';
                }
                $sa->fromArray([$line], null, 'A' . $r++, true);
            }
        }

        // Sheet 2: Opportunity Pipeline
        $s2 = $spreadsheet->createSheet();
        $s2->setTitle('Pipeline');
        $s2->fromArray([
            ['Opportunity ID', 'Prospect', 'Judul', 'Owner', 'Funnel Status', 'Prob (%)', 'Gross Value', 'Weighted Value', 'Expected Closing', 'Last Actual Contact', 'Overdue?'],
        ], null, 'A1');
        $r = 2;
        foreach ($payload['opportunities'] as $o) {
            $s2->fromArray([[
                $o['opportunity_code'],
                $o['prospect_nama'],
                $o['title'],
                $o['owner_nama'],
                $o['funnel_status'],
                (float)$o['closing_probability'],
                (float)$o['opportunity_value'],
                (float)$o['weighted_value'],
                $o['expected_closing_date'],
                $o['last_actual_contact_date'] ?: '-',
                !empty($o['is_overdue']) ? ('YA (' . $o['days_since_contact'] . ' hr)') : 'Tidak',
            ]], null, 'A' . $r++);
        }

        // Sheet 3: Demand Forecast by Product
        $s3 = $spreadsheet->createSheet();
        $s3->setTitle('Demand Forecast');
        $s3->fromArray([
            ['Produk', 'Kategori', 'UoM', 'Gross Demand Qty', 'Weighted Demand Qty', 'Gross Value', 'Weighted Value', 'Stok Tersedia (Read-Only)', 'Stok Terikat', 'Kebutuhan Pengadaan'],
        ], null, 'A1');
        $r = 2;
        foreach ($payload['demand_forecast']['by_product'] as $bp) {
            $s3->fromArray([[
                $bp['nama_produk'],
                $bp['kategori'],
                $bp['uom'],
                $bp['gross_qty'],
                $bp['weighted_qty'],
                $bp['gross_value'],
                $bp['weighted_value'],
                $bp['available_stock'] !== null ? $bp['available_stock'] : 'N/A',
                $bp['committed_stock'] !== null ? $bp['committed_stock'] : 'N/A',
                $bp['procurement_need'] !== null ? $bp['procurement_need'] : 'N/A',
            ]], null, 'A' . $r++);
        }

        // Sheet 4: Pivot Omzet Invoice Accounting (Spec M5)
        $s4 = $spreadsheet->createSheet();
        $s4->setTitle('Pivot Omzet Invoice');
        $inv = $payload['invoice_summary'];
        $cats = $inv['pivot_categories'] ?? [];
        $head = array_merge(['Kategori Marketing'], $cats, ['Total Omzet']);
        $s4->fromArray([$head], null, 'A1');
        $r = 2;
        foreach (($inv['pivot_matrix'] ?? []) as $pmRow) {
            $line = [$pmRow['nama_marketing']];
            foreach ($cats as $cat) {
                $line[] = (float)($pmRow['categories'][$cat] ?? 0);
            }
            $line[] = (float)$pmRow['total'];
            $s4->fromArray([$line], null, 'A' . $r++);
        }

        // Sheet 5: Forecast vs Actual (Spec L7 & L9.7)
        $s5 = $spreadsheet->createSheet();
        $s5->setTitle('Forecast vs Actual');
        $s5->fromArray([
            ['Bulan', 'Forecast Gross Qty', 'Forecast Weighted Value', 'Confirmed Qty Aktual', 'Confirmed Value Aktual', 'Delivered Qty', 'Omzet Invoice Aktual', 'Selisih Qty', 'Selisih Nilai vs Weighted', 'Ketepatan Waktu (%)'],
        ], null, 'A1');
        $r = 2;
        foreach (($payload['demand_forecast']['forecast_vs_actual'] ?? []) as $fa) {
            $s5->fromArray([[
                $fa['month'],
                $fa['snap_gross_qty'],
                $fa['snap_weighted_value'],
                $fa['actual_confirmed_qty'],
                $fa['actual_confirmed_value'],
                $fa['actual_delivered_qty'],
                $fa['actual_invoice_revenue'],
                $fa['variance_qty'],
                $fa['variance_value'],
                $fa['ontime_rate_pct'] !== null ? $fa['ontime_rate_pct'] : '-',
            ]], null, 'A' . $r++);
        }

        $filename = sprintf('Rekap_Sistem_Marketing_%04d_%02d.xlsx', $filters['tahun'], $filters['bulan']);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Endpoint Cron / Manual Manajemen: Kirim rekap WA Follow-up Overdue (>30 hari) per Marketing Owner + ringkasan ke GM.
     * Contoh Cron: https://office.visiyosindo.id/marketing_dashboard/cron_overdue_wa?token=vym_mkt_overdue_2026
     * Tambahkan &dry_run=1 untuk simulasi tanpa mengirim WA.
     */
    public function cron_overdue_wa()
    {
        $expectedToken = (string)$this->mkt_sys->getConfigValue('cron_overdue_token', 'vym_mkt_overdue_2026');
        $givenToken    = trim((string)$this->input->get_post('token', true));
        $hasSession = !empty($this->session->userdata('pengguna_id'));
        $authorized = is_cli()
            || ($givenToken !== '' && $expectedToken !== '' && hash_equals($expectedToken, $givenToken))
            || ($hasSession && (int)sessPenggunaId() > 0 && $this->mkt_sys->canManageConfig());

        if (!$authorized) {
            $this->output->set_status_header(403)
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => 'error', 'message' => 'Token cron tidak valid atau akses ditolak.']));
            return;
        }

        $dryRun = !empty($this->input->get_post('dry_run'));
        $this->load->model('Md_marketing_ops', 'mkt_ops');
        $activeOpps = $this->mkt_ops->getOpportunities(['funnel_status' => 'ACTIVE']);
        $overdue    = array_values(array_filter($activeOpps, function ($o) { return !empty($o['is_overdue']); }));

        $result = $this->mkt_sys->sendOverdueWaDigest($overdue, $dryRun);
        if (!$dryRun && (int)($result['messages_sent'] ?? 0) > 0 && $hasSession && (int)sessPenggunaId() > 0) {
            addLog('WA Overdue Marketing', "Kirim rekap WA Overdue ({$result['overdue_count']} opp, {$result['messages_sent']} pesan)");
        }

        $this->output->set_content_type('application/json')->set_output(json_encode($result));
    }
}
