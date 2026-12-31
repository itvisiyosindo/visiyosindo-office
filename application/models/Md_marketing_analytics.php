<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Analytics & Reporting model for all 10 required dashboards (Spec F),
 * 7 Demand Forecast widgets (Spec L7), Target vs Revenue Accounting Invoice (Spec D5 & M),
 * and 4-Component Marketing KPI Scorecard with source drill-down (Spec E & G).
 */
class Md_marketing_analytics extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_marketing_system', 'mkt_sys');
        $this->load->model('Md_marketing_ops', 'mkt_ops');
        $this->load->model('Md_marketing_target');
        $this->load->library('Marketing_kpi_engine');
    }

    /**
     * Kumpulkan seluruh dataset dashboard berdasarkan filter seragam Spec F & L7.
     */
    public function buildDashboardPayload(array $filters): array
    {
        $tahun        = (int)($filters['tahun'] ?: date('Y'));
        $bulan        = (int)($filters['bulan'] ?: date('n'));
        $marketingId  = !empty($filters['marketing_id']) ? (int)$filters['marketing_id'] : null;
        $prospectId   = !empty($filters['prospect_id']) ? (int)$filters['prospect_id'] : null;
        $oppId        = !empty($filters['opportunity_id']) ? (int)$filters['opportunity_id'] : null;
        $provinsi     = trim((string)($filters['provinsi'] ?? ''));
        $funnelStatus = trim((string)($filters['funnel_status'] ?? ''));
        if ($funnelStatus !== '' && !in_array($funnelStatus, ['ACTIVE', 'HOT', 'CLOSED-WON', 'CLOSED-LOST'], true)) {
            $funnelStatus = '';
        }
        $kategori     = trim((string)($filters['kategori'] ?? ''));
        $brand        = trim((string)($filters['brand'] ?? ''));
        $idBarang     = !empty($filters['id_barang']) ? (int)$filters['id_barang'] : null;
        $closingMonth = trim((string)($filters['closing_month'] ?? ''));
        $orderMonth   = trim((string)($filters['target_order_month'] ?? ''));
        $delivMonth   = trim((string)($filters['expected_delivery_month'] ?? ''));
        $selectedYm   = $closingMonth !== '' ? $closingMonth : sprintf('%04d-%02d', $tahun, $bulan);

        // 1. Opportunities & Pipeline (WARM + HOT aktif + HOLD + CLOSED-WON/CLOSED-LOST)
        $opps = $this->mkt_ops->getOpportunities([
            'marketing_id'   => $marketingId,
            'prospect_id'    => $prospectId,
            'opportunity_id' => $oppId,
            'provinsi'       => $provinsi !== '' ? $provinsi : null,
            'funnel_status'  => $funnelStatus !== '' ? $funnelStatus : 'ALL',
            'kategori'       => $kategori !== '' ? $kategori : null,
            'brand'          => $brand !== '' ? $brand : null,
            'id_barang'      => $idBarang,
            'closing_month'  => $closingMonth !== '' ? $closingMonth : null,
        ]);
        $pipelineMetrics = Marketing_kpi_engine::computePipelineMetrics($opps, $selectedYm);

        // 2. Follow-up Overdue Alerts (>threshold days from last_actual_contact_date, Spec D3/F)
        $overdueAlerts = array_values(array_filter($opps, function ($o) {
            return !empty($o['is_overdue']);
        }));

        // 3. Demand Forecast & Stock Readiness (Spec L7 & L8)
        $demandData = $this->getDemandForecastReport([
            'marketing_id'            => $marketingId,
            'prospect_id'             => $prospectId,
            'opportunity_id'          => $oppId,
            'provinsi'                => $provinsi,
            'funnel_status'           => $funnelStatus,
            'kategori'                => $kategori,
            'brand'                   => $brand,
            'id_barang'               => $idBarang,
            'target_order_month'      => $orderMonth,
            'expected_delivery_month' => $delivMonth,
            'tahun'                   => $tahun,
        ]);

        // 4. Target vs Revenue (Sumber tunggal Invoice POSTED Accounting — Spec D5 & M)
        $invoiceSummary = $this->Md_marketing_target->get_omzet_invoice_summary($tahun, $bulan, $marketingId);
        // Hitung forecast sisa tahun (bulan >= bulan terpilih pada tahun yang sama)
        $remainingWeightedForecast = 0.0;
        $remainingGrossForecast    = 0.0;
        foreach ($pipelineMetrics['by_month'] as $bm) {
            if (substr($bm['month'], 0, 4) === (string)$tahun && $bm['month'] >= sprintf('%04d-%02d', $tahun, $bulan)) {
                $remainingGrossForecast    += (float)$bm['gross'];
                $remainingWeightedForecast += (float)$bm['weighted'];
            }
        }
        $invoiceSummary['remaining_gross_forecast']    = round($remainingGrossForecast, 2);
        $invoiceSummary['remaining_weighted_forecast'] = round($remainingWeightedForecast, 2);
        $invoiceSummary['projected_eoy_weighted']      = round((float)$invoiceSummary['omzet_ytd'] + $remainingWeightedForecast, 2);

        // 5. Weekly Plan & Daily Activity Monitoring (Spec F)
        $plans = $this->mkt_ops->getWeeklyPlans([
            'tahun'        => $tahun,
            'bulan'        => $bulan,
            'marketing_id' => $marketingId,
            'prospect_id'  => $prospectId,
        ]);
        $planSummary = ['Draft' => 0, 'Submitted' => 0, 'Approved' => 0, 'Revision' => 0, 'Rejected' => 0, 'Cancelled' => 0, 'Realized' => 0];
        foreach ($plans as $pl) {
            $st = $pl['status'];
            if (isset($planSummary[$st])) {
                $planSummary[$st]++;
            }
            if (!empty($pl['realized_activity_id'])) {
                $planSummary['Realized']++;
            }
        }

        $activities = $this->mkt_ops->getDailyActivities([
            'tahun'          => $tahun,
            'bulan'          => $bulan,
            'marketing_id'   => $marketingId,
            'opportunity_id' => $oppId,
        ]);
        $actSummary = ['Submitted' => 0, 'Verified' => 0, 'Revision Required' => 0, 'Rejected' => 0, 'Planned' => 0, 'Unplanned' => 0, 'COOL' => 0, 'WARM' => 0, 'HOT' => 0];
        foreach ($activities as $ac) {
            $vs = $ac['verification_status'];
            if (isset($actSummary[$vs])) {
                $actSummary[$vs]++;
            }
            if (in_array($ac['execution_category'], ['Unplanned', 'Additional'], true)) {
                $actSummary['Unplanned']++;
            } else {
                $actSummary['Planned']++;
            }
            $ls = strtoupper(trim((string)($ac['lead_status'] ?? '')));
            if (isset($actSummary[$ls])) {
                $actSummary[$ls]++;
            }
        }

        // 6. Prospect & New Prospect Monitoring (Spec F)
        $prospectSummary = $this->getProspectMonitoring($tahun, $bulan, $marketingId);

        // 7. KPI Marketing Scorecard & Marketing Contribution (Spec E & F)
        // Reuse by_marketing dari $invoiceSummary agar tidak mengulang query invoice per marketing (hindari N+1)
        $kpiReport = $this->getMarketingKpiReport($tahun, $bulan, $marketingId, $invoiceSummary['by_marketing'] ?? null);

        // 8. Rata-rata Penilaian KPI untuk rentang bulan (opsional, hanya dihitung bila filternya dipakai)
        $kpiDari   = (int)($filters['kpi_dari'] ?? 0);
        $kpiSampai = (int)($filters['kpi_sampai'] ?? 0);
        $kpiRange  = null;
        if ($kpiDari >= 1 && $kpiDari <= 12 && $kpiSampai >= 1 && $kpiSampai <= 12) {
            if ($kpiDari > $kpiSampai) {
                [$kpiDari, $kpiSampai] = [$kpiSampai, $kpiDari];
            }
            $kpiRange = [
                'dari'   => $kpiDari,
                'sampai' => $kpiSampai,
                'rows'   => $this->getMarketingKpiRange($tahun, $kpiDari, $kpiSampai, $marketingId, [$bulan => $kpiReport]),
            ];
        } else {
            $kpiDari = $kpiSampai = null;
        }

        return [
            'kpi_range'         => $kpiRange,
            'filters'           => [
                'tahun'                   => $tahun,
                'bulan'                   => $bulan,
                'kpi_dari'                => $kpiDari,
                'kpi_sampai'              => $kpiSampai,
                'selected_ym'             => $selectedYm,
                'marketing_id'            => $marketingId,
                'prospect_id'             => $prospectId,
                'opportunity_id'          => $oppId,
                'provinsi'                => $provinsi,
                'funnel_status'           => $funnelStatus,
                'kategori'                => $kategori,
                'brand'                   => $brand,
                'id_barang'               => $idBarang,
                'closing_month'           => $closingMonth,
                'target_order_month'      => $orderMonth,
                'expected_delivery_month' => $delivMonth,
            ],
            'prob_master'       => $this->mkt_sys->getProbabilityMaster(),
            'pipeline_metrics'  => $pipelineMetrics,
            'opportunities'     => $opps,
            'overdue_alerts'    => $overdueAlerts,
            'demand_forecast'   => $demandData,
            'invoice_summary'   => $invoiceSummary,
            'plan_summary'      => $planSummary,
            'plans'             => array_slice($plans, 0, 50),
            'activity_summary'  => $actSummary,
            'activities'        => array_slice($activities, 0, 50),
            'prospect_summary'  => $prospectSummary,
            'kpi_report'        => $kpiReport,
        ];
    }

    /**
     * Spec L7 & L8: Demand Forecast by Product, Order Month vs Delivery Month, Confirmed Orders,
     * Forecast vs Actual (Snapshot), dan Product/Stock Readiness dengan timestamp & indikator risiko.
     */
    public function getDemandForecastReport(array $filters = []): array
    {
        $this->db->select('
            l.*,
            o.opportunity_code, o.title AS opp_title, o.funnel_status, o.closing_probability,
            o.closing_validation_status, o.marketing_owner_id, o.prospect_id,
            p.nama AS owner_nama, c.namacaloncustomer AS prospect_nama
        ')
            ->from('mkt_opportunity_lines l')
            ->join('mkt_opportunities o', 'o.id = l.opportunity_id', 'inner')
            ->join('pengguna p', 'p.pengguna_id = o.marketing_owner_id', 'left')
            ->join('calonpelanggan c', 'c.id = o.prospect_id', 'left')
            ->where('l.deleted', 0)
            ->where('o.deleted', 0);

        if (!empty($filters['marketing_id'])) {
            $mid = (int)$filters['marketing_id'];
            $mIds = in_array($mid, [54, 72, 77], true) ? [54, 72, 77] : [$mid];
            $this->db->where_in('o.marketing_owner_id', $mIds);
        }
        if (!empty($filters['prospect_id'])) {
            $this->db->where('o.prospect_id', (int)$filters['prospect_id']);
        }
        if (!empty($filters['opportunity_id'])) {
            $this->db->where('o.id', (int)$filters['opportunity_id']);
        }
        if (!empty($filters['provinsi'])) {
            $this->db->where('c.provinsi', (string)$filters['provinsi']);
        }
        if (!empty($filters['funnel_status'])) {
            if ($filters['funnel_status'] === 'ACTIVE') {
                $this->db->where_in('o.funnel_status', Marketing_kpi_engine::ACTIVE_FUNNEL_STATUSES);
            } else {
                $this->db->where('o.funnel_status', $filters['funnel_status']);
            }
        }
        if (!empty($filters['kategori'])) {
            $this->db->where('l.kategori', $filters['kategori']);
        }
        if (!empty($filters['brand'])) {
            $this->db->where('l.brand', $filters['brand']);
        }
        if (!empty($filters['id_barang'])) {
            $this->db->where('l.id_barang', (int)$filters['id_barang']);
        }
        $lines = $this->db->get()->result_array();

        // Lampirkan delivery schedules bertahap per line
        $lineIds = array_column($lines, 'id');
        $schedMap = [];
        if (!empty($lineIds)) {
            $scheds = $this->db->where_in('opportunity_line_id', $lineIds)->get('mkt_delivery_schedules')->result_array();
            foreach ($scheds as $sc) {
                $schedMap[(int)$sc['opportunity_line_id']][] = $sc;
            }
        }
        $barangIds = [];
        foreach ($lines as &$ln) {
            $ln['delivery_schedules'] = $schedMap[(int)$ln['id']] ?? [];
            if (!empty($ln['id_barang'])) {
                $barangIds[] = (int)$ln['id_barang'];
            }
        }
        unset($ln);

        $computed  = Marketing_kpi_engine::computeDemandForecast(
            $lines,
            $filters['target_order_month'] ?: null,
            $filters['expected_delivery_month'] ?: null
        );
        $stockInfo = $this->mkt_sys->getStockReadinessMap($barangIds);

        // Gabungkan Stock Readiness + Lead Time Risk per produk (Spec L7/L8)
        $today = new DateTime(date('Y-m-d'));
        $earliestDeliveryByProd = [];
        $maxLeadTimeByProd      = [];
        foreach ($lines as $ln) {
            if (!in_array(strtoupper((string)$ln['funnel_status']), Marketing_kpi_engine::ACTIVE_FUNNEL_STATUSES, true)) {
                continue;
            }
            $pk = !empty($ln['id_barang']) ? 'b_' . (int)$ln['id_barang'] : 'n_' . strtolower(trim((string)$ln['nama_produk']));
            if (!empty($ln['expected_delivery_date'])) {
                if (!isset($earliestDeliveryByProd[$pk]) || $ln['expected_delivery_date'] < $earliestDeliveryByProd[$pk]) {
                    $earliestDeliveryByProd[$pk] = $ln['expected_delivery_date'];
                }
            }
            if ($ln['lead_time_days'] !== null) {
                $maxLeadTimeByProd[$pk] = max($maxLeadTimeByProd[$pk] ?? 0, (int)$ln['lead_time_days']);
            }
        }

        foreach ($computed['by_product'] as &$bp) {
            $bid = $bp['id_barang'];
            $pk  = $bid ? 'b_' . $bid : 'n_' . strtolower(trim($bp['nama_produk']));
            $avail    = ($bid && isset($stockInfo['items'][$bid])) ? (float)$stockInfo['items'][$bid]['available_stock'] : null;
            $comm     = ($bid && isset($stockInfo['items'][$bid])) ? (float)($stockInfo['items'][$bid]['committed_stock'] ?? 0) : null;
            $free     = ($avail !== null) ? max(0.0, round($avail - (float)$comm, 2)) : null;
            $shortage = ($free !== null) ? max(0.0, round($bp['gross_qty'] - $free, 2)) : null;

            $ltDays   = $maxLeadTimeByProd[$pk] ?? null;
            $earlDel  = $earliestDeliveryByProd[$pk] ?? null;
            $leadRisk = false;
            if ($ltDays !== null && $earlDel) {
                $daysToDel = (int)$today->diff(new DateTime($earlDel))->format('%r%a');
                if ($daysToDel < $ltDays) {
                    $leadRisk = true;
                }
            }

            $bp['available_stock']   = $avail;
            $bp['committed_stock']   = $comm;
            $bp['free_stock']        = $free;
            $bp['procurement_need']  = $shortage;
            $bp['lead_time_days']    = $ltDays;
            $bp['earliest_delivery'] = $earlDel;
            $bp['has_stock_risk']    = ($shortage !== null && $shortage > 0);
            $bp['has_leadtime_risk'] = $leadRisk;
        }
        unset($bp);

        // Forecast vs Actual (Snapshot awal per bulan vs Confirmed Order Aktual, Delivery Aktual & Omzet Invoice Aktual — Spec L7 & UAT L9.7)
        $tahun = (int)($filters['tahun'] ?? date('Y'));
        $mIdsFilter = null;
        if (!empty($filters['marketing_id'])) {
            $mid = (int)$filters['marketing_id'];
            $mIdsFilter = in_array($mid, [54, 72, 77], true) ? [54, 72, 77] : [$mid];
        }

        $snapQ = $this->db->select('
            s.snapshot_month AS month,
            COUNT(DISTINCT s.opportunity_id) AS opp_count,
            COALESCE(SUM(s.rencana_qty), 0) AS snap_gross_qty,
            COALESCE(SUM(s.weighted_qty), 0) AS snap_weighted_qty,
            COALESCE(SUM(s.est_total_value), 0) AS snap_gross_value,
            COALESCE(SUM(s.weighted_value), 0) AS snap_weighted_value
        ', false)
            ->from('mkt_forecast_snapshots s')
            ->where('LEFT(s.snapshot_month, 4) =', (string)$tahun)
            ->where('s.id IN (SELECT MIN(id) FROM mkt_forecast_snapshots GROUP BY snapshot_month, opportunity_id, COALESCE(opportunity_line_id, 0))', null, false);
        if ($mIdsFilter !== null) {
            $snapQ->where_in('s.marketing_owner_id', $mIdsFilter);
        }
        if (!empty($filters['prospect_id'])) {
            $snapQ->where('s.prospect_id', (int)$filters['prospect_id']);
        }
        if (!empty($filters['opportunity_id'])) {
            $snapQ->where('s.opportunity_id', (int)$filters['opportunity_id']);
        }
        if (!empty($filters['id_barang'])) {
            $snapQ->where('s.id_barang', (int)$filters['id_barang']);
        }
        $snapRows = $snapQ->group_by('s.snapshot_month')
            ->order_by('s.snapshot_month', 'ASC')
            ->get()
            ->result_array();

        // Confirmed Orders aktual (CLOSED-WON tervalidasi pada tahun terpilih + bulan forecast awal untuk ketepatan waktu)
        $confQ = $this->db->select("
            o.id,
            LEFT(COALESCE(o.closing_date, o.closing_validated_at), 7) AS closing_month,
            COALESCE((SELECT SUM(CASE WHEN l.confirmed_qty > 0 THEN l.confirmed_qty ELSE l.rencana_qty END) FROM mkt_opportunity_lines l WHERE l.opportunity_id = o.id AND l.deleted = 0), 0) AS confirmed_qty,
            COALESCE(NULLIF(o.closing_validated_value, 0), o.opportunity_value, 0) AS confirmed_value,
            (SELECT s0.expected_closing_month FROM mkt_forecast_snapshots s0 WHERE s0.opportunity_id = o.id ORDER BY s0.id ASC LIMIT 1) AS initial_forecast_month
        ", false)
            ->from('mkt_opportunities o')
            ->where(['o.deleted' => 0, 'o.funnel_status' => 'CLOSED-WON', 'o.closing_validation_status' => 'VALIDATED'])
            ->where("LEFT(COALESCE(o.closing_date, o.closing_validated_at), 4) =", (string)$tahun);
        if ($mIdsFilter !== null) {
            $confQ->where_in('o.marketing_owner_id', $mIdsFilter);
        }
        if (!empty($filters['prospect_id'])) {
            $confQ->where('o.prospect_id', (int)$filters['prospect_id']);
        }
        if (!empty($filters['opportunity_id'])) {
            $confQ->where('o.id', (int)$filters['opportunity_id']);
        }
        $confirmedRows = $confQ->get()->result_array();

        // Delivery aktual (mkt_delivery_schedules berstatus Delivered)
        $delivQ = $this->db->select('ds.delivery_month, COALESCE(SUM(ds.qty), 0) AS delivered_qty', false)
            ->from('mkt_delivery_schedules ds')
            ->join('mkt_opportunities o', 'o.id = ds.opportunity_id', 'inner')
            ->where(['ds.status' => 'Delivered', 'o.deleted' => 0])
            ->where('LEFT(ds.delivery_month, 4) =', (string)$tahun);
        if ($mIdsFilter !== null) {
            $delivQ->where_in('o.marketing_owner_id', $mIdsFilter);
        }
        if (!empty($filters['opportunity_id'])) {
            $delivQ->where('o.id', (int)$filters['opportunity_id']);
        }
        $deliveredRows = $delivQ->group_by('ds.delivery_month')->get()->result_array();

        // Omzet Invoice aktual (Accounting POSTED, non-PROFORMA, dikurangi retur) per bulan pada tahun terpilih
        $safeLegacy = "CASE WHEN REPLACE(REPLACE(TRIM(COALESCE(i.total_keseluruhan, '')), '.', ''), ',', '') REGEXP '^[0-9]+$' "
            . "THEN CAST(REPLACE(REPLACE(TRIM(i.total_keseluruhan), '.', ''), ',', '') AS DECIMAL(18,2)) ELSE 0 END";
        $netExpr = "GREATEST(0, (CASE WHEN i.grand_total_dec > 0 THEN i.grand_total_dec ELSE {$safeLegacy} END) - COALESCE(i.total_retur_dec, 0)) * COALESCE(NULLIF(i.kurs, 0), 1)";
        $invQ = $this->db->select("DATE_FORMAT(i.tgl_invoice, '%Y-%m') AS month, COALESCE(SUM({$netExpr}), 0) AS omzet", false)
            ->from('invoice i')
            ->where('i.status', 1)
            ->where('i.status_posting', 'POSTED')
            ->where("(i.jenis_faktur IS NULL OR i.jenis_faktur <> 'PROFORMA')", null, false)
            ->where('YEAR(i.tgl_invoice)', $tahun);
        if ($mIdsFilter !== null) {
            $invQ->where_in('i.id_marketing', $mIdsFilter);
        }
        $invMonthRows = $invQ->group_by("DATE_FORMAT(i.tgl_invoice, '%Y-%m')")->get()->result_array();

        $forecastVsActual = Marketing_kpi_engine::computeForecastVsActual(
            $snapRows,
            $confirmedRows,
            $deliveredRows,
            $invMonthRows
        );

        return [
            'totals'               => $computed['totals'],
            'by_product'           => $computed['by_product'],
            'by_order_month'       => $computed['by_order_month'],
            'by_delivery_month'    => $computed['by_delivery_month'],
            'confirmed_by_product' => $computed['confirmed_by_product'],
            'stock_sync'           => [
                'synced_at'             => $stockInfo['synced_at'],
                'latest_stock_movement' => $stockInfo['latest_stock_movement'] ?? null,
                'status'                => $stockInfo['status'],
            ],
            'forecast_vs_actual'   => $forecastVsActual,
        ];
    }

    /**
     * Rekap prospek berstatus COOL & WARM berdasarkan Daily Activity terbaru per Prospect
     * (mengecualikan Prospect yang sudah memiliki Opportunity HOT aktif di Pipeline).
     */
    public function getDailyActivityLeadSummary(array $filters = []): array
    {
        $out = [
            'COOL' => ['count' => 0, 'need_qty' => 0.0, 'prospect_ids' => []],
            'WARM' => ['count' => 0, 'need_qty' => 0.0, 'prospect_ids' => []],
        ];
        if (!$this->db->table_exists('mkt_daily_activities') || !$this->db->field_exists('lead_status', 'mkt_daily_activities')) {
            return $out;
        }

        // Prospect yang sudah punya Opportunity HOT aktif tidak dihitung lagi sebagai COOL/WARM
        $hotQ = $this->db->select('DISTINCT prospect_id', false)
            ->from('mkt_opportunities')
            ->where(['deleted' => 0, 'funnel_status' => 'HOT']);
        if (!empty($filters['marketing_id'])) {
            $mid  = (int)$filters['marketing_id'];
            $mIds = in_array($mid, [54, 72, 77], true) ? [54, 72, 77] : [$mid];
            $hotQ->where_in('marketing_owner_id', $mIds);
        }
        $hotProspects = array_flip(array_map('intval', array_column($hotQ->get()->result_array(), 'prospect_id')));

        $q = $this->db->select('a.id, a.prospect_id, a.lead_status')
            ->from('mkt_daily_activities a')
            ->join('calonpelanggan c', 'c.id = a.prospect_id', 'left')
            ->where('a.deleted', 0)
            ->where('a.verification_status !=', 'Rejected')
            ->where('a.execution_category !=', 'Not Realized')
            ->where("a.lead_status IS NOT NULL AND a.lead_status <> ''", null, false);

        if (!empty($filters['marketing_id'])) {
            $mid     = (int)$filters['marketing_id'];
            $mIds    = in_array($mid, [54, 72, 77], true) ? [54, 72, 77] : [$mid];
            $mIdsSql = implode(',', $mIds);
            $q->where("(a.activity_owner_id IN ({$mIdsSql}) OR a.marketing_assignment_id IN ({$mIdsSql}))", null, false);
        }
        if (!empty($filters['prospect_id'])) {
            $q->where('a.prospect_id', (int)$filters['prospect_id']);
        }
        if (!empty($filters['provinsi'])) {
            $q->where('c.provinsi', (string)$filters['provinsi']);
        }
        if (!empty($filters['id_barang']) && $this->db->table_exists('mkt_daily_activity_items')) {
            $bid = (int)$filters['id_barang'];
            $q->where("EXISTS (SELECT 1 FROM mkt_daily_activity_items ai WHERE ai.activity_id = a.id AND ai.id_barang = {$bid})", null, false);
        }

        $rows = $q->order_by('a.actual_date', 'DESC')->order_by('a.id', 'DESC')->get()->result_array();
        $latestByProspect = [];
        foreach ($rows as $r) {
            $pid = (int)$r['prospect_id'];
            if (isset($latestByProspect[$pid])) {
                continue;
            }
            $latestByProspect[$pid] = [
                'activity_id' => (int)$r['id'],
                'lead_status' => strtoupper(trim((string)$r['lead_status'])),
            ];
        }

        $actIdsByStatus = ['COOL' => [], 'WARM' => []];
        foreach ($latestByProspect as $pid => $info) {
            if (isset($hotProspects[$pid])) {
                continue;
            }
            $st = $info['lead_status'];
            if (isset($out[$st])) {
                $out[$st]['count']++;
                $out[$st]['prospect_ids'][] = $pid;
                $actIdsByStatus[$st][] = $info['activity_id'];
            }
        }

        if ($this->db->table_exists('mkt_daily_activity_items')) {
            foreach (['COOL', 'WARM'] as $st) {
                if (empty($actIdsByStatus[$st])) {
                    continue;
                }
                $iq = $this->db->select_sum('qty')
                    ->from('mkt_daily_activity_items')
                    ->where_in('activity_id', $actIdsByStatus[$st]);
                if (!empty($filters['id_barang'])) {
                    $iq->where('id_barang', (int)$filters['id_barang']);
                }
                $sumRow = $iq->get()->row();
                $out[$st]['need_qty'] = ($sumRow && $sumRow->qty !== null) ? round((float)$sumRow->qty, 2) : 0.0;
            }
        }

        return $out;
    }

    public function getProspectMonitoring(int $tahun, int $bulan, ?int $marketingId = null): array
    {
        $first = sprintf('%04d-%02d-01 00:00:00', $tahun, $bulan);
        $last  = date('Y-m-t 23:59:59', strtotime($first));
        $mIdsSql = null;
        if ($marketingId) {
            $mIds = in_array($marketingId, [54, 72, 77], true) ? [54, 72, 77] : [$marketingId];
            $mIdsSql = implode(',', $mIds);
        }

        $this->db->from('calonpelanggan c')->where('c.deleted', 0);
        if ($mIdsSql !== null) {
            $this->db->where("COALESCE(NULLIF(c.idmarketing, 0), c.pengguna_id) IN ({$mIdsSql})", null, false);
        }
        $totalProspects = (int)$this->db->count_all_results();

        $this->db->select('c.id, c.kodecaloncustomer, c.namacaloncustomer, c.tipecustomer, c.data_created, p.nama AS owner_nama')
            ->from('calonpelanggan c')
            ->join('pengguna p', 'p.pengguna_id = COALESCE(NULLIF(c.idmarketing, 0), c.pengguna_id)', 'left', false)
            ->where('c.deleted', 0)
            ->where('c.data_created >=', $first)
            ->where('c.data_created <=', $last);
        if ($mIdsSql !== null) {
            $this->db->where("COALESCE(NULLIF(c.idmarketing, 0), c.pengguna_id) IN ({$mIdsSql})", null, false);
        }
        $newRows = $this->db->order_by('c.data_created', 'DESC')->limit(50)->get()->result_array();

        // Hitung grup duplikat terdeteksi
        $dupGroups = $this->db->query("
            SELECT COUNT(*) AS cnt FROM (
                SELECT LOWER(TRIM(namacaloncustomer)) AS nm
                FROM calonpelanggan WHERE deleted = 0
                GROUP BY LOWER(TRIM(namacaloncustomer))
                HAVING COUNT(*) > 1
            ) d
        ")->row();

        return [
            'total_prospects'   => $totalProspects,
            'new_this_month'    => count($newRows),
            'duplicate_groups'  => $dupGroups ? (int)$dupGroups->cnt : 0,
            'recent_prospects'  => $newRows,
        ];
    }

    /**
     * Rata-rata Penilaian KPI per marketing untuk rentang bulan dalam satu tahun.
     * $preloaded: laporan bulanan yang sudah dihitung, [bulan => baris getMarketingKpiReport].
     */
    public function getMarketingKpiRange(int $tahun, int $dari, int $sampai, ?int $marketingId = null, array $preloaded = []): array
    {
        $names   = [];
        $monthly = [];
        for ($b = $dari; $b <= $sampai; $b++) {
            $report = $preloaded[$b] ?? $this->getMarketingKpiReport($tahun, $b, $marketingId);
            foreach ($report as $row) {
                $uid = (int)$row['marketing_id'];
                $names[$uid]       = $row['nama_marketing'];
                $monthly[$uid][$b] = $row['penilaian_kpi'];
            }
        }

        $out = [];
        foreach ($names as $uid => $nama) {
            $months = [];
            for ($b = $dari; $b <= $sampai; $b++) {
                $months[$b] = $monthly[$uid][$b] ?? null;
            }
            $avg = Marketing_kpi_engine::averagePenilaianKpi6($months);
            $detail = [];
            foreach ($months as $b => $p) {
                $detail[] = [
                    'bulan'      => $b,
                    'counted'    => in_array($b, $avg['months_counted'], true),
                    'has_manual' => !empty($p['has_manual']),
                    'pct'        => $p ? array_map(function ($ind) { return $ind['pct']; }, $p['indicators']) : null,
                    'total'      => $p['total_penilaian'] ?? null,
                ];
            }
            $out[] = ['marketing_id' => $uid, 'nama_marketing' => $nama, 'average' => $avg, 'months' => $detail];
        }
        usort($out, function ($a, $b) {
            return ($b['average']['total_penilaian'] ?? -1) <=> ($a['average']['total_penilaian'] ?? -1);
        });
        return $out;
    }

    /**
     * Spec E1-E5 & M7: Hitung KPI Marketing lengkap 4 Komponen per Marketing + Drill-down sumber.
     */
    public function getMarketingKpiReport(int $tahun, int $bulan, ?int $marketingId = null, ?array $invoiceByMarketing = null): array
    {
        $firstDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $lastDate  = date('Y-m-t', strtotime($firstDate));
        $firstDt   = $firstDate . ' 00:00:00';
        $lastDt    = $lastDate . ' 23:59:59';

        $mktUsers = $this->mkt_sys->getMarketingUsers();
        if ($marketingId !== null && $marketingId > 0) {
            $mktUsers = array_values(array_filter($mktUsers, function ($u) use ($marketingId) {
                return (int)$u['pengguna_id'] === $marketingId;
            }));
        }

        // Indeks omzet invoice per marketing (hindari N+1 query ke tabel invoice)
        if ($invoiceByMarketing === null) {
            $allInv = $this->Md_marketing_target->get_omzet_invoice_summary($tahun, $bulan, $marketingId);
            $invoiceByMarketing = $allInv['by_marketing'] ?? [];
        }
        $invMap = [];
        foreach ($invoiceByMarketing as $im) {
            $invMap[(int)$im['marketing_id']] = [
                'omzet'         => (float)($im['omzet'] ?? 0),
                'invoice_count' => (int)($im['invoice_count'] ?? 0),
            ];
        }

        $capMax = (float)$this->mkt_sys->getConfigValue('kpi_cap_max', 120);
        $normUid = function ($id): int {
            $i = (int)$id;
            return in_array($i, [54, 72, 77], true) ? 54 : $i;
        };

        // Pre-fetch seluruh metrik KPI dalam ~8 batch query (menghindari N+1 100+ query!)
        $allPlans = $this->db->select('id, plan_code, marketing_id')
            ->from('mkt_weekly_plans')
            ->where(['deleted' => 0, 'status' => 'Approved'])
            ->where('planned_date >=', $firstDate)
            ->where('planned_date <=', $lastDate)
            ->get()->result_array();
        $plansByUser = [];
        $allPlanIds = [];
        foreach ($allPlans as $pl) {
            $plansByUser[$normUid($pl['marketing_id'])][] = $pl;
            $allPlanIds[] = (int)$pl['id'];
        }

        $planActsMap = [];
        if (!empty($allPlanIds)) {
            $paRows = $this->db->select('plan_id, is_on_schedule')
                ->from('mkt_daily_activities')
                ->where_in('plan_id', $allPlanIds)
                ->where(['deleted' => 0, 'verification_status' => 'Verified'])
                ->where_in('execution_category', ['Planned', 'Rescheduled', 'Replaced'])
                ->get()->result_array();
            foreach ($paRows as $pa) {
                $pid = (int)$pa['plan_id'];
                if (!isset($planActsMap[$pid])) {
                    $planActsMap[$pid] = (int)$pa['is_on_schedule'];
                }
            }
        }

        $actsByUser = [];
        $allActs = $this->db->select('id, activity_code, activity_owner_id, plan_id, activity_type, output_tags, execution_category, is_on_schedule, verification_status')
            ->from('mkt_daily_activities')
            ->where('deleted', 0)
            ->where('actual_date >=', $firstDate)
            ->where('actual_date <=', $lastDate)
            ->get()->result_array();
        foreach ($allActs as $ac) {
            $actsByUser[$normUid($ac['activity_owner_id'])][] = $ac;
        }

        $newProspectByUser = [];
        $npRows = $this->db->select('COALESCE(NULLIF(idmarketing, 0), pengguna_id) AS owner_id, COUNT(*) AS cnt', false)
            ->from('calonpelanggan')
            ->where('deleted', 0)
            ->where('data_created >=', $firstDt)
            ->where('data_created <=', $lastDt)
            ->group_by('owner_id')
            ->get()->result_array();
        foreach ($npRows as $nr) {
            $k = $normUid($nr['owner_id']);
            $newProspectByUser[$k] = ($newProspectByUser[$k] ?? 0) + (int)$nr['cnt'];
        }

        $allOppRows = $this->db->select('id, opportunity_code, marketing_owner_id, funnel_status, opportunity_value, closing_probability, closing_validation_status, closing_date, closing_validated_value, updated_at')
            ->from('mkt_opportunities')
            ->where('deleted', 0)
            ->get()->result_array();
        $activeOppsByUser = [];
        $coolByUser = [];
        $wonByUser = [];
        $closingDealByUser = [];
        $lostByUser = [];
        foreach ($allOppRows as $or) {
            $k  = $normUid($or['marketing_owner_id']);
            $st = strtoupper((string)$or['funnel_status']);
            if (in_array($st, Marketing_kpi_engine::ACTIVE_FUNNEL_STATUSES, true)) {
                $activeOppsByUser[$k][] = $or;
            } elseif ($st === 'COOL') {
                $coolByUser[$k] = ($coolByUser[$k] ?? 0) + 1;
            } elseif ($st === 'CLOSED-WON') {
                $cDate = !empty($or['closing_date']) ? substr((string)$or['closing_date'], 0, 10) : substr((string)$or['updated_at'], 0, 10);
                if ($cDate >= $firstDate && $cDate <= $lastDate && strtoupper((string)$or['closing_validation_status']) !== 'REJECTED') {
                    $closingDealByUser[$k][] = $or;
                    if (strtoupper((string)$or['closing_validation_status']) === 'VALIDATED') {
                        $wonByUser[$k][] = $or;
                    }
                }
            } elseif ($st === 'CLOSED-LOST' && $or['updated_at'] >= $firstDt && $or['updated_at'] <= $lastDt) {
                $lostByUser[$k] = ($lostByUser[$k] ?? 0) + 1;
            }
        }

        $progByUser = [];
        $progRows = $this->db->select('h.opportunity_id, h.event_type, o.prospect_id, o.marketing_owner_id')
            ->from('mkt_audit_history h')
            ->join('mkt_opportunities o', 'o.id = h.opportunity_id', 'inner')
            ->where('h.changed_at >=', $firstDt)
            ->where('h.changed_at <=', $lastDt)
            ->where("(
                (h.event_type = 'funnel_change' AND (
                    (h.old_value = 'COOL' AND h.new_value IN ('WARM', 'HOT')) OR
                    (h.old_value = 'WARM' AND h.new_value = 'HOT')
                ))
                OR h.event_type = 'closing_validated_won'
            )", null, false)
            ->get()->result_array();
        foreach ($progRows as $pr) {
            $k = $normUid($pr['marketing_owner_id']);
            if ($pr['event_type'] === 'closing_validated_won') {
                $progByUser[$k]['WON:' . (int)$pr['opportunity_id']] = true;
            } else {
                $progByUser[$k]['O:' . (int)$pr['opportunity_id']] = true;
            }
        }

        $newCustByUser = [];
        if ($this->db->table_exists('pelangganan')) {
            $ncRows = $this->db->select('pengguna_id, COUNT(*) AS cnt', false)
                ->from('pelangganan')
                ->where('deleted', 0)
                ->where('tanggalregistrasi >=', $firstDate)
                ->where('tanggalregistrasi <=', $lastDate)
                ->group_by('pengguna_id')
                ->get()->result_array();
            foreach ($ncRows as $ncr) {
                $k = $normUid($ncr['pengguna_id']);
                $newCustByUser[$k] = ($newCustByUser[$k] ?? 0) + (int)$ncr['cnt'];
            }
        }
        // Master pelanggan aktif (tabel `pelanggan`, kolom `tanggal` & `marketing`)
        if ($this->db->table_exists('pelanggan')) {
            $nameToUid = [];
            foreach ($mktUsers as $muMap) {
                $nameToUid[strtolower(trim((string)$muMap['nama']))] = (int)$muMap['pengguna_id'];
            }
            $pelRows = $this->db->select('marketing, COUNT(*) AS cnt', false)
                ->from('pelanggan')
                ->where('status', 1)
                ->where('tanggal >=', $firstDate)
                ->where('tanggal <=', $lastDate)
                ->group_by('marketing')
                ->get()->result_array();
            foreach ($pelRows as $pr) {
                $mName = strtolower(trim((string)($pr['marketing'] ?? '')));
                if ($mName === '') continue;
                $uidMatch = null;
                if (isset($nameToUid[$mName])) {
                    $uidMatch = $nameToUid[$mName];
                } elseif (strpos($mName, 'kantor pusat') !== false || strpos($mName, 'office') !== false || strpos($mName, 'bob ariyos') !== false || strpos($mName, 'buldani') !== false) {
                    $uidMatch = 54;
                } else {
                    foreach ($nameToUid as $kn => $kv) {
                        if ($kn !== '' && (strpos($kn, $mName) !== false || strpos($mName, $kn) !== false)) {
                            $uidMatch = $kv;
                            break;
                        }
                    }
                }
                if ($uidMatch !== null) {
                    $newCustByUser[$uidMatch] = ($newCustByUser[$uidMatch] ?? 0) + (int)$pr['cnt'];
                }
            }
        }

        // Penawaran (FPP / Form Permintaan Penawaran + mkt_quotations bulan terpilih)
        $penawaranByUser = [];
        if ($this->db->table_exists('fpp')) {
            $fppRows = $this->db->select('id_pengaju, COUNT(*) AS cnt', false)
                ->from('fpp')
                ->where('status !=', 5)
                ->where("COALESCE(tgl, DATE(tgl_pengajuan)) >=", $firstDate)
                ->where("COALESCE(tgl, DATE(tgl_pengajuan)) <=", $lastDate)
                ->group_by('id_pengaju')
                ->get()->result_array();
            foreach ($fppRows as $fr) {
                $k = $normUid($fr['id_pengaju']);
                $penawaranByUser[$k] = ($penawaranByUser[$k] ?? 0) + (int)$fr['cnt'];
            }
        }
        $qtCreatedRows = $this->db->select('o.marketing_owner_id, COUNT(*) AS cnt', false)
            ->from('mkt_quotations q')
            ->join('mkt_opportunities o', 'o.id = q.opportunity_id', 'inner')
            ->where('q.deleted', 0)
            ->where('q.created_at >=', $firstDt)
            ->where('q.created_at <=', $lastDt)
            ->group_by('o.marketing_owner_id')
            ->get()->result_array();
        foreach ($qtCreatedRows as $qcr) {
            $k = $normUid($qcr['marketing_owner_id']);
            $penawaranByUser[$k] = ($penawaranByUser[$k] ?? 0) + (int)$qcr['cnt'];
        }

        // Demo / Presentasi (Pengajuan Presentasi/Demo + Form Presentase legacy bulan terpilih)
        $demoFormByUser = [];
        if ($this->db->table_exists('tb_pengajuan_demo')) {
            $dmRows = $this->db->select('id_pengguna, COUNT(*) AS cnt', false)
                ->from('tb_pengajuan_demo')
                ->where('status !=', 'ditolak')
                ->where("DATE(COALESCE(tanggal_mulai, created_at)) >=", $firstDate)
                ->where("DATE(COALESCE(tanggal_mulai, created_at)) <=", $lastDate)
                ->group_by('id_pengguna')
                ->get()->result_array();
            foreach ($dmRows as $dr) {
                $k = $normUid($dr['id_pengguna']);
                $demoFormByUser[$k] = ($demoFormByUser[$k] ?? 0) + (int)$dr['cnt'];
            }
        }
        if ($this->db->table_exists('presentase')) {
            $prRows = $this->db->select('id_pengaju, COUNT(*) AS cnt', false)
                ->from('presentase')
                ->where('status !=', 5)
                ->where('tgl_pengajuan >=', $firstDate)
                ->where('tgl_pengajuan <=', $lastDate)
                ->group_by('id_pengaju')
                ->get()->result_array();
            foreach ($prRows as $pr) {
                $k = $normUid($pr['id_pengaju']);
                $demoFormByUser[$k] = ($demoFormByUser[$k] ?? 0) + (int)$pr['cnt'];
            }
        }

        $qtByUser = [];
        $qtRows = $this->db->select('o.marketing_owner_id, q.status, COUNT(*) AS cnt', false)
            ->from('mkt_quotations q')
            ->join('mkt_opportunities o', 'o.id = q.opportunity_id', 'inner')
            ->where('q.deleted', 0)
            ->where_in('q.status', ['Won', 'Lost'])
            ->where('q.updated_at >=', $firstDt)
            ->where('q.updated_at <=', $lastDt)
            ->group_by(['o.marketing_owner_id', 'q.status'])
            ->get()->result_array();
        foreach ($qtRows as $qtr) {
            $k = $normUid($qtr['marketing_owner_id']);
            $qtByUser[$k][$qtr['status']] = ($qtByUser[$k][$qtr['status']] ?? 0) + (int)$qtr['cnt'];
        }

        // Batch-load target KPI bulanan (Standar Default marketing_id=0 + target khusus per marketing)
        $baseTarget = $this->mkt_sys->getKpiTargetForMonth($tahun, $bulan, null);
        $customKpiTargetByUser = [];
        $ktRows = $this->db->where(['tahun' => $tahun, 'bulan' => $bulan])
            ->where('marketing_id >', 0)
            ->get('mkt_kpi_targets')
            ->result_array();
        foreach ($ktRows as $ktr) {
            $k = $normUid($ktr['marketing_id']);
            $customKpiTargetByUser[$k] = [
                'target_laporan_funnel'        => isset($ktr['target_laporan_funnel']) && $ktr['target_laporan_funnel'] !== null ? (float)$ktr['target_laporan_funnel'] : null,
                'target_visit'                 => isset($ktr['target_visit']) && $ktr['target_visit'] !== null ? (float)$ktr['target_visit'] : null,
                'target_presentation_demo'     => isset($ktr['target_presentation_demo']) && $ktr['target_presentation_demo'] !== null ? (float)$ktr['target_presentation_demo'] : null,
                'target_consultation_followup' => isset($ktr['target_consultation_followup']) && $ktr['target_consultation_followup'] !== null ? (float)$ktr['target_consultation_followup'] : null,
                'target_new_prospect'          => isset($ktr['target_new_prospect']) && $ktr['target_new_prospect'] !== null ? (float)$ktr['target_new_prospect'] : null,
                'target_penawaran'             => isset($ktr['target_penawaran']) && $ktr['target_penawaran'] !== null ? (float)$ktr['target_penawaran'] : null,
                'target_active_pipeline_count' => isset($ktr['target_active_pipeline_count']) && $ktr['target_active_pipeline_count'] !== null ? (float)$ktr['target_active_pipeline_count'] : null,
                'target_active_pipeline_value' => isset($ktr['target_active_pipeline_value']) && $ktr['target_active_pipeline_value'] !== null ? (float)$ktr['target_active_pipeline_value'] : null,
                'active_pipeline_mode'         => $ktr['active_pipeline_mode'] ?? 'count',
                'target_closing_count'         => isset($ktr['target_closing_count']) && $ktr['target_closing_count'] !== null ? (float)$ktr['target_closing_count'] : null,
                'target_new_customer'          => isset($ktr['target_new_customer']) && $ktr['target_new_customer'] !== null ? (float)$ktr['target_new_customer'] : null,
                'target_omzet'                 => isset($ktr['target_omzet']) && $ktr['target_omzet'] !== null ? (float)$ktr['target_omzet'] : null,
            ];
        }

        // Sertakan user aktif non-marketing (mis. GM/Yolanda) yang memiliki Opportunity/Aktivitas/Target di periode ini agar Marketing Contribution tidak terputus
        $manualByUser = $this->mkt_sys->getKpiManualMonth($tahun, $bulan);
        $knownUids = [];
        foreach ($mktUsers as $muCheck) {
            $knownUids[(int)$muCheck['pengguna_id']] = true;
        }
        $extraUids = array_unique(array_merge(
            array_keys($activeOppsByUser),
            array_keys($closingDealByUser),
            array_keys($actsByUser),
            array_keys($plansByUser),
            array_keys($customKpiTargetByUser),
            array_keys($manualByUser)
        ));
        $missingUids = [];
        foreach ($extraUids as $eUid) {
            $eUid = (int)$eUid;
            if ($eUid > 0 && !isset($knownUids[$eUid]) && ($marketingId === null || $marketingId <= 0 || $eUid === $marketingId)) {
                $missingUids[] = $eUid;
            }
        }
        if (!empty($missingUids)) {
            $uExtraRows = $this->db->select('pengguna_id, nama, jabatan')
                ->from('pengguna')
                ->where_in('pengguna_id', $missingUids)
                ->get()->result_array();
            foreach ($uExtraRows as $ue) {
                $mktUsers[] = [
                    'pengguna_id' => (int)$ue['pengguna_id'],
                    'nama'        => (string)$ue['nama'],
                    'jabatan'     => (string)($ue['jabatan'] ?? ''),
                ];
            }
        }

        // Hitung hari kerja bulan terpilih sebagai fallback target Laporan Funnel jika belum diisi di Master Konfigurasi
        $workingDaysMonth = 0;
        $daysInMonth = (int)date('t', strtotime($firstDate));
        for ($dDay = 1; $dDay <= $daysInMonth; $dDay++) {
            $dow = (int)date('N', strtotime(sprintf('%04d-%02d-%02d', $tahun, $bulan, $dDay)));
            if ($dow <= 5) $workingDaysMonth++;
        }
        $workingDaysMonth = max(1, $workingDaysMonth);

        $targetOmzetByUser = [];
        if ($this->db->table_exists('marketing_target_bulanan')) {
            $tbRows = $this->db->select('marketing_id, COALESCE(SUM(target_nominal), 0) AS nom', false)
                ->from('marketing_target_bulanan')
                ->where(['tahun' => $tahun, 'bulan' => $bulan])
                ->group_by('marketing_id')
                ->get()->result_array();
            foreach ($tbRows as $tbr) {
                $k = $normUid($tbr['marketing_id']);
                $targetOmzetByUser[$k] = ($targetOmzetByUser[$k] ?? 0.0) + (float)$tbr['nom'];
            }
        }

        $rows = [];
        foreach ($mktUsers as $mu) {
            $uid = (int)$mu['pengguna_id'];

            // --- E1 & E2 ---
            $approvedPlans     = $plansByUser[$uid] ?? [];
            $approvedPlanCount = count($approvedPlans);
            $verifiedPlanned   = 0;
            $verifiedOnSchedule = 0;
            foreach ($approvedPlans as $pl) {
                $pid = (int)$pl['id'];
                if (isset($planActsMap[$pid])) {
                    $verifiedPlanned++;
                    if ($planActsMap[$pid] === 1) {
                        $verifiedOnSchedule++;
                    }
                }
            }

            $allActsMonth      = $actsByUser[$uid] ?? [];
            $verifiedDaily     = 0;
            $laporanFunnelCnt  = 0;
            $mandatoryReports  = 0;
            $verifiedVisit     = 0;
            $verifiedPresDemo  = 0;
            $dailyPresDemoAll  = 0;
            $verifiedConsultFu = 0;
            $verifiedActCodes  = [];

            foreach ($allActsMonth as $ac) {
                if ($ac['verification_status'] !== 'Rejected') {
                    $mandatoryReports++;
                    $laporanFunnelCnt++;
                    if ($ac['execution_category'] !== 'Not Realized') {
                        $bAll = Marketing_kpi_engine::classifyActivityTrendBucket((string)$ac['activity_type'], (string)($ac['output_tags'] ?? ''));
                        if ($bAll === 'Presentasi/Demo') {
                            $dailyPresDemoAll++;
                        }
                    }
                }
                if ($ac['verification_status'] !== 'Verified') {
                    continue;
                }
                $verifiedDaily++;
                $verifiedActCodes[] = $ac['activity_code'];

                if ($ac['execution_category'] !== 'Not Realized') {
                    $bucket = Marketing_kpi_engine::classifyActivityTrendBucket((string)$ac['activity_type'], (string)($ac['output_tags'] ?? ''));
                    if ($bucket === 'Kunjungan') {
                        $verifiedVisit++;
                    } elseif ($bucket === 'Presentasi/Demo') {
                        $verifiedPresDemo++;
                    } else {
                        $verifiedConsultFu++;
                    }
                }
            }
            $mandatoryReports = max($approvedPlanCount, $mandatoryReports);

            // --- E3 ---
            $newProspectValid = (int)($newProspectByUser[$uid] ?? 0);
            $activeOpps       = $activeOppsByUser[$uid] ?? [];
            $activePipeCount  = count($activeOpps);
            $activePipeVal    = 0.0;
            $weightedPipeVal  = 0.0;
            foreach ($activeOpps as $ao) {
                $activePipeVal   += (float)$ao['opportunity_value'];
                $weightedPipeVal += ((float)$ao['opportunity_value'] * (float)$ao['closing_probability']) / 100.0;
            }

            $funnelProgCount  = isset($progByUser[$uid]) ? count($progByUser[$uid]) : 0;
            $wonOpps          = $wonByUser[$uid] ?? [];
            $closedWonCount   = count($wonOpps);
            $closedLostCount  = (int)($lostByUser[$uid] ?? 0);
            $coolCount        = (int)($coolByUser[$uid] ?? 0);
            $funnelEligibleCount = max($funnelProgCount, $coolCount + $activePipeCount + $closedWonCount + $closedLostCount);

            // --- E4 ---
            $invEntry             = $invMap[$uid] ?? ['omzet' => 0.0, 'invoice_count' => 0];
            $actualInvoiceRevenue = (float)$invEntry['omzet'];
            $actualInvoiceCount   = (int)$invEntry['invoice_count'];
            $newCustCount         = (int)($newCustByUser[$uid] ?? 0);
            $qtWon                = (int)($qtByUser[$uid]['Won'] ?? 0);
            $qtLost               = (int)($qtByUser[$uid]['Lost'] ?? 0);

            $hasCustomTarget = isset($customKpiTargetByUser[$uid]);
            $targets = $hasCustomTarget ? $customKpiTargetByUser[$uid] : $baseTarget;
            $hasCustomOmzet = $hasCustomTarget && isset($targets['target_omzet']) && (float)$targets['target_omzet'] > 0;
            if (!$hasCustomOmzet && !empty($targetOmzetByUser[$uid]) && (float)$targetOmzetByUser[$uid] > 0) {
                $targets['target_omzet'] = (float)$targetOmzetByUser[$uid];
            }
            $actuals = [
                'approved_planned_activities'     => $approvedPlanCount,
                'verified_planned_activities'     => $verifiedPlanned,
                'verified_on_schedule_activities' => $verifiedOnSchedule,
                'verified_daily_activities'       => $verifiedDaily,
                'mandatory_report_activities'     => $mandatoryReports,
                'verified_visit'                  => $verifiedVisit,
                'verified_presentation_demo'      => $verifiedPresDemo,
                'verified_consultation_followup'  => $verifiedConsultFu,
                'new_prospect_valid'              => $newProspectValid,
                'active_pipeline_count'           => $activePipeCount,
                'active_pipeline_value'           => $activePipeVal,
                'funnel_eligible_count'           => $funnelEligibleCount,
                'funnel_progressed_count'         => $funnelProgCount,
                'closed_won_count'                => $closedWonCount,
                'closed_lost_count'               => $closedLostCount,
                'actual_invoice_revenue'          => $actualInvoiceRevenue,
                'closed_won_validated'            => $closedWonCount,
                'new_customer_count'              => $newCustCount,
                'quotation_won_count'             => $qtWon,
                'quotation_decided_count'         => $qtWon + $qtLost,
            ];

            $kpi = Marketing_kpi_engine::computeMarketingKpi($actuals, $targets, ['kpi_cap_max' => $capMax]);

            // Penilaian KPI 6 Indikator Utama (Laporan Funnel, Omzet, New Customer Min 4, Closing Deal Min 4, Penawaran Min 40, Demo/Presentasi Min 4)
            $closingDealOpps = $closingDealByUser[$uid] ?? [];
            $penawaranActual = (int)($penawaranByUser[$uid] ?? 0);
            $demoActual      = (int)($demoFormByUser[$uid] ?? 0) + $dailyPresDemoAll;
            $targets6 = [
                'target_laporan_funnel'    => !empty($targets['target_laporan_funnel']) ? (float)$targets['target_laporan_funnel'] : (float)$workingDaysMonth,
                'target_omzet'             => !empty($targets['target_omzet']) ? (float)$targets['target_omzet'] : null,
                'target_new_customer'      => !empty($targets['target_new_customer']) ? (float)$targets['target_new_customer'] : 4.0,
                'target_closing_count'     => !empty($targets['target_closing_count']) ? (float)$targets['target_closing_count'] : 4.0,
                'target_penawaran'         => !empty($targets['target_penawaran']) ? (float)$targets['target_penawaran'] : 40.0,
                'target_presentation_demo' => !empty($targets['target_presentation_demo']) ? (float)$targets['target_presentation_demo'] : 4.0,
            ];
            $penilaian6 = Marketing_kpi_engine::computePenilaianKpi6([
                'laporan_funnel'  => $laporanFunnelCnt,
                'omset'           => $actualInvoiceRevenue,
                'new_customer'    => $newCustCount,
                'closing_deal'    => count($closingDealOpps),
                'penawaran'       => $penawaranActual,
                'demo_presentasi' => $demoActual,
            ], $targets6, $manualByUser[$uid] ?? []);

            $rows[] = [
                'marketing_id'        => $uid,
                'nama_marketing'      => $mu['nama'],
                'kpi'                 => $kpi,
                'penilaian_kpi'       => $penilaian6,
                'contribution'        => [
                    'active_pipeline_count' => $activePipeCount,
                    'gross_pipeline'        => round($activePipeVal, 2),
                    'weighted_pipeline'     => round($weightedPipeVal, 2),
                    'closed_won_count'      => count($closingDealOpps),
                    'new_customer_count'    => $newCustCount,
                    'invoice_revenue'       => round($actualInvoiceRevenue, 2),
                    'invoice_count'         => $actualInvoiceCount,
                ],
                'drilldown'           => [
                    'approved_plans'     => array_column($approvedPlans, 'plan_code'),
                    'verified_activities'=> $verifiedActCodes,
                    'active_opps'        => array_column($activeOpps, 'opportunity_code'),
                    'won_opps'           => array_column($closingDealOpps, 'opportunity_code'),
                ],
            ];
        }

        usort($rows, function ($a, $b) {
            return ((float)($b['penilaian_kpi']['total_penilaian'] ?? -1)) <=> ((float)($a['penilaian_kpi']['total_penilaian'] ?? -1));
        });

        return $rows;
    }

    public function getAvailableCategories(): array
    {
        $rows = $this->db->select('DISTINCT kategori', false)
            ->from('mkt_opportunity_lines')
            ->where('deleted', 0)
            ->where("kategori IS NOT NULL AND kategori <> ''", null, false)
            ->order_by('kategori', 'ASC')
            ->get()->result_array();
        return array_column($rows, 'kategori');
    }

    public function getAvailableBrands(): array
    {
        $rows = $this->db->select('DISTINCT brand', false)
            ->from('mkt_opportunity_lines')
            ->where('deleted', 0)
            ->where("brand IS NOT NULL AND brand <> ''", null, false)
            ->order_by('brand', 'ASC')
            ->get()->result_array();
        return array_column($rows, 'brand');
    }

    public function getAvailableProvinces(): array
    {
        return $this->db->select('kode, nama')
            ->from('provinsi')
            ->order_by('nama', 'ASC')
            ->get()->result_array();
    }

    public function getOpportunityOptions(?int $marketingId = null): array
    {
        $this->db->select('o.id, o.opportunity_code, o.title, c.namacaloncustomer AS prospect_nama')
            ->from('mkt_opportunities o')
            ->join('calonpelanggan c', 'c.id = o.prospect_id', 'left')
            ->where('o.deleted', 0)
            ->where_in('o.funnel_status', Marketing_kpi_engine::PIPELINE_STATUSES);
        if ($marketingId !== null && $marketingId > 0) {
            $mIds = in_array($marketingId, [54, 72, 77], true) ? [54, 72, 77] : [$marketingId];
            $this->db->where_in('o.marketing_owner_id', $mIds);
        }
        return $this->db->order_by('o.id', 'DESC')->limit(200)->get()->result_array();
    }

    // =========================================================================
    // CRM DASHBOARD PAYLOAD (SESUAI MOCKUP DASHBOARD MARKETING & SALES FUNNEL)
    // =========================================================================

    public function buildCrmDashboardPayload(array $filters): array
    {
        $tahun       = (int)($filters['tahun'] ?: date('Y'));
        $bulan       = (int)($filters['bulan'] ?: date('n'));
        $periodMode  = in_array(($filters['period_mode'] ?? 'bulanan'), ['harian', 'mingguan', 'bulanan', 'tahunan'], true)
            ? $filters['period_mode']
            : 'bulanan';
        $marketingId = !empty($filters['marketing_id']) ? (int)$filters['marketing_id'] : null;
        $provinsi    = trim((string)($filters['provinsi'] ?? ''));
        $search      = trim((string)($filters['search'] ?? ''));
        $selectedYm  = sprintf('%04d-%02d', $tahun, $bulan);
        $today       = date('Y-m-d');
        $yesterday   = date('Y-m-d', strtotime('-1 day'));

        // Tentukan rentang tanggal periode aktif & pembanding
        if ($periodMode === 'harian') {
            $startDate = $today;
            $endDate   = $today;
            $prevStart = $yesterday;
            $prevEnd   = $yesterday;
            $deltaLabel = 'vs kemarin';
        } elseif ($periodMode === 'mingguan') {
            $startDate = date('Y-m-d', strtotime('monday this week'));
            $endDate   = date('Y-m-d', strtotime('sunday this week'));
            $prevStart = date('Y-m-d', strtotime('monday last week'));
            $prevEnd   = date('Y-m-d', strtotime('sunday last week'));
            $deltaLabel = 'vs minggu lalu';
        } elseif ($periodMode === 'tahunan') {
            $startDate = sprintf('%04d-01-01', $tahun);
            $endDate   = sprintf('%04d-12-31', $tahun);
            $prevStart = sprintf('%04d-01-01', $tahun - 1);
            $prevEnd   = sprintf('%04d-12-31', $tahun - 1);
            $deltaLabel = 'vs tahun lalu';
        } else {
            $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
            $endDate   = date('Y-m-t', strtotime($startDate));
            $prevMonthTs = strtotime('-1 month', strtotime($startDate));
            $prevStart = date('Y-m-01', $prevMonthTs);
            $prevEnd   = date('Y-m-t', $prevMonthTs);
            $deltaLabel = 'vs bulan lalu';
        }

        $mIds = $marketingId ? (in_array($marketingId, [54, 72, 77], true) ? [54, 72, 77] : [$marketingId]) : null;
        $mIdsSql = $mIds ? implode(',', array_map('intval', $mIds)) : null;

        // 1. Seluruh Opportunity (COOL/WARM/HOT/HOLD/CLOSED-WON/CLOSED-LOST) sesuai filter
        $allOpps = $this->mkt_ops->getOpportunities([
            'marketing_id' => $marketingId,
            'provinsi'     => $provinsi !== '' ? $provinsi : null,
            'search'       => $search !== '' ? $search : null,
            'funnel_status'=> 'ALL',
        ]);
        $pm = Marketing_kpi_engine::computePipelineMetrics($allOpps, $selectedYm);

        // Kelompokkan untuk Tab Filter Pipeline & KPI Cards
        $buckets = [
            'pipeline_aktif' => [],
            'hot'            => [],
            'warm'           => [],
            'cool'           => [],
            'stagnan'        => [],
            'next_action'    => [],
            'closing'        => [],
            'lost'           => [],
        ];
        $activeProspectSet = [];
        $closingPeriodCount = 0;
        $closingPeriodValue = 0.0;
        $expectedClosingMonth = 0.0;
        $hotDelta = 0;
        $warmDelta = 0;
        $coolDelta = 0;
        $newProspectsThisPeriod = 0;

        foreach ($allOpps as $o) {
            $st = strtoupper((string)$o['funnel_status']);
            if (in_array($st, ['COOL', 'WARM', 'HOT'], true)) {
                $activeProspectSet[(int)$o['prospect_id']] = true;
                $createdDate = substr((string)($o['created_at'] ?? ''), 0, 10);
                if ($createdDate >= $startDate && $createdDate <= $endDate) {
                    $newProspectsThisPeriod++;
                    if ($st === 'HOT') $hotDelta++;
                    if ($st === 'WARM') $warmDelta++;
                    if ($st === 'COOL') $coolDelta++;
                }
            }
            if (in_array($st, Marketing_kpi_engine::ACTIVE_FUNNEL_STATUSES, true)) {
                $buckets['pipeline_aktif'][] = $o;
                if (($o['expected_closing_month'] ?? '') === $selectedYm) {
                    $expectedClosingMonth += (float)$o['opportunity_value'];
                }
            }
            if ($st === 'HOT')  $buckets['hot'][]  = $o;
            if ($st === 'WARM') $buckets['warm'][] = $o;
            if ($st === 'COOL') $buckets['cool'][] = $o;
            if (!empty($o['is_stagnan'])) {
                $buckets['stagnan'][] = $o;
            }
            if (in_array($st, ['COOL', 'WARM', 'HOT'], true) && trim((string)($o['next_action'] ?? '')) !== '') {
                $buckets['next_action'][] = $o;
            }
            if ($st === 'CLOSED-WON') {
                $buckets['closing'][] = $o;
                $cDate = (string)($o['closing_date'] ?: substr((string)($o['closing_validated_at'] ?? $o['updated_at']), 0, 10));
                if ($cDate >= $startDate && $cDate <= $endDate) {
                    $closingPeriodCount++;
                    $closingPeriodValue += (float)($o['closing_validated_value'] > 0 ? $o['closing_validated_value'] : $o['opportunity_value']);
                }
            }
            if ($st === 'CLOSED-LOST') {
                $buckets['lost'][] = $o;
            }
        }

        // 2. Aktivitas Hari Ini, Kemarin, Follow-up Periode Aktif & Sebelumnya (1 query gabungan menggantikan 4 query)
        $minActDate = min($yesterday, $prevStart, $startDate);
        $maxActDate = max($today, $endDate);
        $eToday     = $this->db->escape($today);
        $eYest      = $this->db->escape($yesterday);
        $eStart     = $this->db->escape($startDate);
        $eEnd       = $this->db->escape($endDate);
        $ePrevStart = $this->db->escape($prevStart);
        $ePrevEnd   = $this->db->escape($prevEnd);
        $fuCond     = "(UPPER(a.activity_type) LIKE '%FU%' OR UPPER(a.activity_type) LIKE '%FOLLOW%' OR TRIM(COALESCE(a.next_action, '')) <> '')";

        $kpiActQ = $this->db->select("
            SUM(CASE WHEN a.actual_date = {$eToday} THEN 1 ELSE 0 END) AS act_today,
            SUM(CASE WHEN a.actual_date = {$eYest} THEN 1 ELSE 0 END) AS act_yest,
            COUNT(DISTINCT CASE WHEN a.actual_date BETWEEN {$eStart} AND {$eEnd} AND {$fuCond} THEN a.prospect_id END) AS fu_cur,
            COUNT(DISTINCT CASE WHEN a.actual_date BETWEEN {$ePrevStart} AND {$ePrevEnd} AND {$fuCond} THEN a.prospect_id END) AS fu_prev
        ", false)
            ->from('mkt_daily_activities a')
            ->join('calonpelanggan c', 'c.id = a.prospect_id', 'left')
            ->where('a.deleted', 0)
            ->where('a.actual_date >=', $minActDate)
            ->where('a.actual_date <=', $maxActDate);
        if ($mIdsSql) $kpiActQ->where("(a.activity_owner_id IN ({$mIdsSql}) OR a.marketing_assignment_id IN ({$mIdsSql}))", null, false);
        if ($provinsi !== '') $kpiActQ->where('c.provinsi', $provinsi);
        $kpiActRow = $kpiActQ->get()->row();

        $actTodayCount = (int)($kpiActRow->act_today ?? 0);
        $actYestCount  = (int)($kpiActRow->act_yest ?? 0);
        $fuCurCount    = (int)($kpiActRow->fu_cur ?? 0);
        $fuPrevCount   = (int)($kpiActRow->fu_prev ?? 0);

        $calcPctDelta = function (int $cur, int $prev): array {
            $diff = $cur - $prev;
            $pct  = $prev > 0 ? round(($diff / $prev) * 100) : ($cur > 0 ? 100 : 0);
            return ['diff' => $diff, 'pct' => $pct];
        };

        // 3. Funnel Movement (Minggu Ini / Periode Aktif) dari mkt_audit_history
        $movStart = ($periodMode === 'bulanan') ? date('Y-m-d', strtotime('monday this week')) : $startDate;
        $movEnd   = ($periodMode === 'bulanan') ? date('Y-m-d', strtotime('sunday this week')) : $endDate;
        $movQ = $this->db->select('h.old_value, h.new_value, h.event_type')
            ->from('mkt_audit_history h')
            ->join('mkt_opportunities o', 'o.id = h.opportunity_id', 'left')
            ->join('calonpelanggan c', 'c.id = COALESCE(h.prospect_id, o.prospect_id)', 'left', false)
            ->where_in('h.event_type', ['funnel_change', 'closing_validated_won', 'opportunity_created'])
            ->where('h.changed_at >=', $movStart . ' 00:00:00')
            ->where('h.changed_at <=', $movEnd . ' 23:59:59');
        if ($mIds) $movQ->where_in('o.marketing_owner_id', $mIds);
        if ($provinsi !== '') $movQ->where('c.provinsi', $provinsi);
        $movRows = $movQ->get()->result_array();

        $movement = [
            'cool_to_warm' => 0,
            'warm_to_hot'  => 0,
            'hot_to_won'   => 0,
            'hot_to_warm'  => 0,
            'lost'         => 0,
            'label'        => ($periodMode === 'bulanan') ? 'Minggu Ini' : ucfirst($periodMode),
        ];
        foreach ($movRows as $mr) {
            $old = strtoupper(trim((string)($mr['old_value'] ?? '')));
            $new = strtoupper(trim((string)($mr['new_value'] ?? '')));
            if ($old === 'COOL' && $new === 'WARM') {
                $movement['cool_to_warm']++;
            } elseif ($old === 'WARM' && $new === 'HOT') {
                $movement['warm_to_hot']++;
            } elseif ($new === 'CLOSED-WON' || $mr['event_type'] === 'closing_validated_won') {
                $movement['hot_to_won']++;
            } elseif ($old === 'HOT' && $new === 'WARM') {
                $movement['hot_to_warm']++;
            } elseif ($new === 'CLOSED-LOST') {
                $movement['lost']++;
            }
        }

        // 4. Tren Aktivitas Mingguan (W1-W4 pada bulan terpilih)
        $monthStart = sprintf('%04d-%02d-01', $tahun, $bulan);
        $monthEnd   = date('Y-m-t', strtotime($monthStart));
        $trendQ = $this->db->select('a.actual_date, a.activity_type, a.output_tags')
            ->from('mkt_daily_activities a')
            ->join('calonpelanggan c', 'c.id = a.prospect_id', 'left')
            ->where('a.deleted', 0)
            ->where('a.execution_category !=', 'Not Realized')
            ->where('a.actual_date >=', $monthStart)
            ->where('a.actual_date <=', $monthEnd);
        if ($mIdsSql) $trendQ->where("(a.activity_owner_id IN ({$mIdsSql}) OR a.marketing_assignment_id IN ({$mIdsSql}))", null, false);
        if ($provinsi !== '') $trendQ->where('c.provinsi', $provinsi);
        $trendRows = $trendQ->get()->result_array();

        $weeklyTrend = [
            'W1' => ['Kunjungan' => 0, 'Presentasi/Demo' => 0, 'Quotation' => 0, 'Follow-up' => 0],
            'W2' => ['Kunjungan' => 0, 'Presentasi/Demo' => 0, 'Quotation' => 0, 'Follow-up' => 0],
            'W3' => ['Kunjungan' => 0, 'Presentasi/Demo' => 0, 'Quotation' => 0, 'Follow-up' => 0],
            'W4' => ['Kunjungan' => 0, 'Presentasi/Demo' => 0, 'Quotation' => 0, 'Follow-up' => 0],
        ];
        foreach ($trendRows as $tr) {
            $day = (int)date('j', strtotime((string)$tr['actual_date']));
            $wk  = 'W' . min(4, max(1, (int)ceil($day / 7)));
            $bkt = Marketing_kpi_engine::classifyActivityTrendBucket((string)$tr['activity_type'], (string)($tr['output_tags'] ?? ''));
            $weeklyTrend[$wk][$bkt]++;
        }

        // 5. Customer Funnel History List (reuse $allOpps agar tidak mengulang query mkt_opportunities!)
        $custList = $this->getCustomerHistoryList($marketingId, $provinsi, $search, $allOpps);
        $selectedProspectId = !empty($filters['selected_prospect'])
            ? (int)$filters['selected_prospect']
            : (!empty($custList) ? (int)$custList[0]['prospect_id'] : 0);
        $selectedOpps = $selectedProspectId > 0
            ? array_values(array_filter($allOpps, function ($o) use ($selectedProspectId) { return (int)$o['prospect_id'] === $selectedProspectId; }))
            : null;
        $selectedCustomerDetail = $selectedProspectId > 0
            ? $this->getCustomerFunnelHistoryDetail($selectedProspectId, $marketingId, $selectedOpps)
            : null;

        // Hitung persentase corong HOT / WARM / COOL
        $hotCnt  = $pm['by_status']['HOT']['count'];
        $warmCnt = $pm['by_status']['WARM']['count'];
        $coolCnt = $pm['by_status']['COOL']['count'];
        $funnelTotal = max(0, $hotCnt + $warmCnt + $coolCnt);

        return [
            'filters' => [
                'tahun'             => $tahun,
                'bulan'             => $bulan,
                'selected_ym'       => $selectedYm,
                'period_mode'       => $periodMode,
                'marketing_id'      => $marketingId,
                'provinsi'          => $provinsi,
                'search'            => $search,
                'selected_prospect' => $selectedProspectId,
            ],
            'kpi_cards' => [
                'total_prospect_aktif' => [
                    'count' => count($activeProspectSet),
                    'delta' => $newProspectsThisPeriod,
                    'pct'   => count($activeProspectSet) > 0 ? round(($newProspectsThisPeriod / max(1, count($activeProspectSet))) * 100) : 0,
                    'label' => $deltaLabel,
                ],
                'aktivitas_hari_ini' => [
                    'count' => $actTodayCount,
                    'delta' => $calcPctDelta($actTodayCount, $actYestCount)['diff'],
                    'pct'   => $calcPctDelta($actTodayCount, $actYestCount)['pct'],
                    'label' => 'vs kemarin',
                ],
                'followup' => [
                    'count' => $fuCurCount,
                    'delta' => $calcPctDelta($fuCurCount, $fuPrevCount)['diff'],
                    'pct'   => $calcPctDelta($fuCurCount, $fuPrevCount)['pct'],
                    'label' => $deltaLabel,
                ],
                'opp_hot' => [
                    'count' => $hotCnt,
                    'delta' => $hotDelta,
                    'pct'   => $hotCnt > 0 ? round(($hotDelta / $hotCnt) * 100) : 0,
                ],
                'opp_warm' => [
                    'count' => $warmCnt,
                    'delta' => $warmDelta,
                    'pct'   => $warmCnt > 0 ? round(($warmDelta / $warmCnt) * 100) : 0,
                ],
                'opp_cool' => [
                    'count' => $coolCnt,
                    'delta' => $coolDelta,
                    'pct'   => $coolCnt > 0 ? round(($coolDelta / $coolCnt) * 100) : 0,
                ],
                'closing' => [
                    'count' => $closingPeriodCount,
                    'value' => round($closingPeriodValue, 2),
                ],
                'lost' => [
                    'count' => count($buckets['lost']),
                    'value' => round((float)($pm['lost_value'] ?? 0), 2),
                ],
            ],
            'sales_funnel' => [
                'hot'                    => ['count' => $hotCnt,  'pct' => $funnelTotal > 0 ? round(($hotCnt / $funnelTotal) * 100) : 0,  'value' => round((float)($pm['by_status']['HOT']['gross'] ?? 0), 2)],
                'warm'                   => ['count' => $warmCnt, 'pct' => $funnelTotal > 0 ? round(($warmCnt / $funnelTotal) * 100) : 0, 'value' => round((float)($pm['by_status']['WARM']['gross'] ?? 0), 2)],
                'cool'                   => ['count' => $coolCnt, 'pct' => $funnelTotal > 0 ? round(($coolCnt / $funnelTotal) * 100) : 0, 'value' => round((float)($pm['by_status']['COOL']['gross'] ?? 0), 2)],
                'total_pipeline_value'   => $pm['gross_pipeline'],
                'weighted_pipeline'      => $pm['weighted_pipeline'],
                'expected_closing_month' => round($expectedClosingMonth, 2),
                'lost_count'             => count($buckets['lost']),
                'lost_value'             => $pm['lost_value'],
            ],
            'funnel_movement'   => $movement,
            'weekly_trend'      => $weeklyTrend,
            'pipeline_buckets'  => $buckets,
            'pipeline_counts'   => [
                'pipeline_aktif' => count($buckets['pipeline_aktif']),
                'hot'            => count($buckets['hot']),
                'warm'           => count($buckets['warm']),
                'cool'           => count($buckets['cool']),
                'stagnan'        => count($buckets['stagnan']),
                'next_action'    => count($buckets['next_action']),
                'closing'        => count($buckets['closing']),
                'lost'           => count($buckets['lost']),
            ],
            'customer_list'     => $custList,
            'selected_customer' => $selectedCustomerDetail,
            'notifications'     => $this->mkt_sys->getPendingNotificationSummary(),
            'prob_master'       => $this->mkt_sys->getProbabilityMaster(),
            'overdue_threshold' => (int)$this->mkt_sys->getConfigValue('overdue_days_threshold', 30),
        ];
    }

    public function getCustomerHistoryList(?int $marketingId = null, string $provinsi = '', string $search = '', ?array $preloadedOpps = null): array
    {
        $mIds = $marketingId ? (in_array($marketingId, [54, 72, 77], true) ? [54, 72, 77] : [$marketingId]) : null;
        $mIdsSql = $mIds ? implode(',', array_map('intval', $mIds)) : null;

        if ($preloadedOpps !== null) {
            $oppRows = $preloadedOpps;
        } else {
            $oppQ = $this->db->select('o.prospect_id, o.funnel_status, o.opportunity_value, o.updated_at')
                ->from('mkt_opportunities o')
                ->join('calonpelanggan c', 'c.id = o.prospect_id', 'inner')
                ->where(['o.deleted' => 0, 'c.deleted' => 0]);
            if ($mIds) $oppQ->where_in('o.marketing_owner_id', $mIds);
            if ($provinsi !== '') $oppQ->where('c.provinsi', $provinsi);
            if ($search !== '') $oppQ->like('c.namacaloncustomer', $search);
            $oppRows = $oppQ->get()->result_array();
        }

        $actQ = $this->db->select('a.prospect_id, COUNT(*) AS act_cnt, MAX(a.actual_date) AS last_date', false)
            ->from('mkt_daily_activities a')
            ->join('calonpelanggan c', 'c.id = a.prospect_id', 'inner')
            ->where(['a.deleted' => 0, 'c.deleted' => 0]);
        if ($mIdsSql) $actQ->where("(a.activity_owner_id IN ({$mIdsSql}) OR a.marketing_assignment_id IN ({$mIdsSql}))", null, false);
        if ($provinsi !== '') $actQ->where('c.provinsi', $provinsi);
        if ($search !== '') $actQ->like('c.namacaloncustomer', $search);
        $actRows = $actQ->group_by('a.prospect_id')->get()->result_array();

        $rankMap = ['HOT' => 4, 'WARM' => 3, 'COOL' => 2, 'CLOSED-WON' => 1, 'HOLD' => 1, 'CLOSED-LOST' => 0];
        $stats = [];
        foreach ($oppRows as $or) {
            $pid = (int)$or['prospect_id'];
            if (!isset($stats[$pid])) {
                $stats[$pid] = ['top_status' => 'COOL', 'top_rank' => -1, 'act_cnt' => 0, 'opp_val' => 0.0, 'last_ts' => ''];
            }
            $st = strtoupper((string)$or['funnel_status']);
            $rk = $rankMap[$st] ?? 0;
            if ($rk > $stats[$pid]['top_rank']) {
                $stats[$pid]['top_rank']   = $rk;
                $stats[$pid]['top_status'] = $st;
            }
            if (in_array($st, ['WARM', 'HOT'], true)) {
                $stats[$pid]['opp_val'] += (float)$or['opportunity_value'];
            }
            if ((string)$or['updated_at'] > $stats[$pid]['last_ts']) {
                $stats[$pid]['last_ts'] = (string)$or['updated_at'];
            }
        }
        foreach ($actRows as $ar) {
            $pid = (int)$ar['prospect_id'];
            if (!isset($stats[$pid])) {
                $stats[$pid] = ['top_status' => 'COOL', 'top_rank' => 2, 'act_cnt' => 0, 'opp_val' => 0.0, 'last_ts' => ''];
            }
            $stats[$pid]['act_cnt'] = (int)$ar['act_cnt'];
            if ((string)$ar['last_date'] > $stats[$pid]['last_ts']) {
                $stats[$pid]['last_ts'] = (string)$ar['last_date'];
            }
        }
        if (empty($stats)) {
            return [];
        }

        $pIds = array_keys($stats);
        $pRows = $this->db->select('c.id, c.kodecaloncustomer, c.namacaloncustomer, prov.nama AS nama_provinsi, k.nama AS nama_kota')
            ->from('calonpelanggan c')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('kota k', 'k.id = c.kota', 'left')
            ->where_in('c.id', $pIds)
            ->get()->result_array();

        $out = [];
        foreach ($pRows as $pr) {
            $pid = (int)$pr['id'];
            $st  = $stats[$pid];
            $out[] = [
                'prospect_id'    => $pid,
                'prospect_code'  => (string)$pr['kodecaloncustomer'],
                'prospect_nama'  => (string)$pr['namacaloncustomer'],
                'nama_provinsi'  => (string)($pr['nama_provinsi'] ?: '-'),
                'nama_kota'      => (string)($pr['nama_kota'] ?: ''),
                'top_status'     => $st['top_status'],
                'activity_count' => $st['act_cnt'],
                'active_value'   => round($st['opp_val'], 2),
                'sort_rank'      => $st['top_rank'],
                'last_ts'        => $st['last_ts'],
            ];
        }

        usort($out, function ($a, $b) {
            if ($b['sort_rank'] !== $a['sort_rank']) {
                return $b['sort_rank'] <=> $a['sort_rank'];
            }
            if ($b['activity_count'] !== $a['activity_count']) {
                return $b['activity_count'] <=> $a['activity_count'];
            }
            return strcmp($b['last_ts'], $a['last_ts']);
        });
        return array_slice($out, 0, 50);
    }

    /**
     * Detail lengkap panel Customer Funnel History di Dashboard Marketing (Mockup Bottom Panel).
     */
    public function getCustomerFunnelHistoryDetail(int $prospectId, ?int $marketingId = null, ?array $preloadedOpps = null): ?array
    {
        $prospect = $this->db->select('c.id, c.kodecaloncustomer, c.namacaloncustomer, prov.nama AS nama_provinsi, k.nama AS nama_kota, p.nama AS default_owner_nama')
            ->from('calonpelanggan c')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('kota k', 'k.id = c.kota', 'left')
            ->join('pengguna p', 'p.pengguna_id = COALESCE(NULLIF(c.idmarketing, 0), c.pengguna_id)', 'left', false)
            ->where(['c.id' => $prospectId, 'c.deleted' => 0])
            ->get()->row_array();
        if (!$prospect) {
            return null;
        }

        $pics = $this->db->select('id, namapic, jabatanpic, teleponpic')
            ->where(['idpic' => $prospectId, 'deleted' => 0])
            ->order_by('id', 'ASC')->get('calonpelangganpic')->result_array();

        $opps = $preloadedOpps !== null ? $preloadedOpps : $this->mkt_ops->getOpportunities([
            'prospect_id'   => $prospectId,
            'marketing_id'  => $marketingId,
            'funnel_status' => 'ALL',
        ]);
        $activities = $this->mkt_ops->getDailyActivities([
            'prospect_id'  => $prospectId,
            'marketing_id' => $marketingId,
        ]);
        $auditLogs = $this->mkt_sys->getAuditHistory(null, null, null, $prospectId, 40);

        $rankMap = ['HOT' => 4, 'WARM' => 3, 'COOL' => 2, 'CLOSED-WON' => 1, 'HOLD' => 1, 'CLOSED-LOST' => 0];
        $topStatus = 'COOL';
        $topRank = -1;
        $activeOppCount = 0;
        $totalActiveVal = 0.0;
        $ownerNames = [];
        $nextAction = null;

        foreach ($opps as $o) {
            $st = strtoupper((string)$o['funnel_status']);
            if (($rankMap[$st] ?? 0) > $topRank) {
                $topRank = $rankMap[$st] ?? 0;
                $topStatus = $st;
            }
            if (!empty($o['owner_nama'])) {
                $ownerNames[$o['owner_nama']] = true;
            }
            if (in_array($st, ['WARM', 'HOT'], true)) {
                $activeOppCount++;
                $totalActiveVal += (float)$o['opportunity_value'];
            }
            if ($nextAction === null && in_array($st, ['COOL', 'WARM', 'HOT'], true) && trim((string)($o['next_action'] ?? '')) !== '') {
                $nextAction = [
                    'opportunity_id' => (int)$o['id'],
                    'text'           => (string)$o['next_action'],
                    'schedule_date'  => (string)($o['next_followup_date'] ?? ''),
                    'pic_label'      => trim(($o['pic_nama'] ?: '') . (!empty($o['pic_jabatan']) ? ' (' . $o['pic_jabatan'] . ')' : '')),
                ];
            }
        }

        // Hitung Ringkasan Funnel RS Ini (COOL -> WARM -> HOT aktivitas) & kumpulkan Dokumen/Evidence
        $stageCounts = ['COOL' => 0, 'WARM' => 0, 'HOT' => 0];
        $evidences = [];
        $timeline = [];
        foreach ($activities as $a) {
            $stageBadges = [];
            if (!empty($a['items'])) {
                foreach ($a['items'] as $it) {
                    $st = strtoupper((string)($it['funnel_status'] ?? ''));
                    if (isset($stageCounts[$st])) $stageCounts[$st]++;
                    $prev = strtoupper((string)($it['prev_funnel_status'] ?? ''));
                    $stageBadges[] = [
                        'produk' => $it['nama_produk'],
                        'prev'   => ($prev !== '' && $prev !== $st) ? $prev : null,
                        'status' => $st,
                        'value'  => (float)$it['opportunity_value'],
                    ];
                }
            } else {
                $ls = strtoupper((string)($a['lead_status'] ?? ''));
                if (isset($stageCounts[$ls])) $stageCounts[$ls]++;
            }

            if (!empty($a['gdrive_link'])) {
                $evidences[] = [
                    'date'  => $a['actual_date'],
                    'code'  => $a['activity_code'],
                    'type'  => 'Google Drive',
                    'label' => $a['produk_topik'] ?: $a['activity_type'],
                    'url'   => $a['gdrive_link'],
                    'owner' => $a['activity_owner_nama'] ?: '-',
                ];
            }
            if (!empty($a['evidence_path'])) {
                $evidences[] = [
                    'date'  => $a['actual_date'],
                    'code'  => $a['activity_code'],
                    'type'  => 'File Upload',
                    'label' => $a['evidence_notes'] ?: ($a['produk_topik'] ?: 'Lampiran'),
                    'url'   => base_url($a['evidence_path']),
                    'owner' => $a['activity_owner_nama'] ?: '-',
                ];
            }

            $timeline[] = [
                'id'            => (int)$a['id'],
                'code'          => $a['activity_code'],
                'date'          => $a['actual_date'],
                'reschedule_date'=> $a['reschedule_date'] ?? null,
                'category'      => $a['execution_category'],
                'activity_type' => $a['activity_type'],
                'output'        => $a['output_tags'] ?: $a['activity_type'],
                'summary'       => $a['result_summary'],
                'owner'         => $a['activity_owner_nama'] ?: '-',
                'lead_status'   => $a['lead_status'],
                'stages'        => $stageBadges,
                'gdrive_link'   => $a['gdrive_link'] ?? null,
                'modality'      => $a['added_modality_label'] ?? null,
            ];
        }

        if ($nextAction === null && !empty($activities)) {
            foreach ($activities as $a) {
                if (trim((string)($a['next_action'] ?? '')) !== '') {
                    $nextAction = [
                        'opportunity_id' => !empty($a['opportunity_id']) ? (int)$a['opportunity_id'] : null,
                        'text'           => (string)$a['next_action'],
                        'schedule_date'  => (string)($a['next_followup_date'] ?? ''),
                        'pic_label'      => (string)($a['pic_master_nama'] ?: $a['actual_pic_name'] ?: ''),
                    ];
                    break;
                }
            }
        }

        $firstPic = !empty($pics)
            ? trim($pics[0]['namapic'] . (!empty($pics[0]['jabatanpic']) ? ' (' . $pics[0]['jabatanpic'] . ')' : ''))
            : '-';

        return [
            'prospect'         => $prospect,
            'pic_label'        => $firstPic,
            'owner_label'      => !empty($ownerNames) ? implode(', ', array_keys($ownerNames)) : ($prospect['default_owner_nama'] ?: '-'),
            'top_status'       => $topStatus,
            'total_activities' => count($activities),
            'active_opp_count' => $activeOppCount,
            'total_value'      => round($totalActiveVal, 2),
            'stage_counts'     => $stageCounts,
            'timeline'         => $timeline,
            'opportunities'    => $opps,
            'evidences'        => $evidences,
            'audit_logs'       => $auditLogs,
            'next_action'      => $nextAction ?: ['opportunity_id' => null, 'text' => 'Belum ada Next Action terjadwal', 'schedule_date' => '', 'pic_label' => $firstPic],
        ];
    }
}
