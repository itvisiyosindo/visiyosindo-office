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

        // 1. Opportunities & Pipeline (khusus HOT aktif + CLOSED-WON/CLOSED-LOST)
        $opps = $this->mkt_ops->getOpportunities([
            'marketing_id'   => $marketingId,
            'prospect_id'    => $prospectId,
            'opportunity_id' => $oppId,
            'provinsi'       => $provinsi !== '' ? $provinsi : null,
            'funnel_status'  => $funnelStatus !== '' ? $funnelStatus : 'PIPELINE',
            'kategori'       => $kategori !== '' ? $kategori : null,
            'brand'          => $brand !== '' ? $brand : null,
            'id_barang'      => $idBarang,
            'closing_month'  => $closingMonth !== '' ? $closingMonth : null,
        ]);
        $pipelineMetrics = Marketing_kpi_engine::computePipelineMetrics($opps, $selectedYm);

        // Gabungkan jumlah prospek COOL & WARM dari status Daily Activity terbaru ke Funnel Dashboard
        $leadFunnel = $this->getDailyActivityLeadSummary([
            'marketing_id' => $marketingId,
            'prospect_id'  => $prospectId,
            'provinsi'     => $provinsi,
            'id_barang'    => $idBarang,
        ]);
        foreach (['COOL', 'WARM'] as $ls) {
            $pipelineMetrics['by_status'][$ls] = [
                'count'    => (int)$leadFunnel[$ls]['count'],
                'gross'    => 0.0,
                'weighted' => 0.0,
                'need_qty' => (float)$leadFunnel[$ls]['need_qty'],
                'source'   => 'daily_activity',
            ];
        }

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

        return [
            'filters'           => [
                'tahun'                   => $tahun,
                'bulan'                   => $bulan,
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
        $rows = [];

        foreach ($mktUsers as $mu) {
            $uid     = (int)$mu['pengguna_id'];
            $userIds = ($uid === 54) ? [54, 72, 77] : [$uid];

            // --- E1. Activity Performance ---
            $approvedPlans = $this->db->select('id, plan_code')
                ->from('mkt_weekly_plans')
                ->where_in('marketing_id', $userIds)
                ->where(['deleted' => 0, 'status' => 'Approved'])
                ->where('planned_date >=', $firstDate)
                ->where('planned_date <=', $lastDate)
                ->get()->result_array();
            $approvedPlanCount = count($approvedPlans);
            $approvedPlanIds   = array_map('intval', array_column($approvedPlans, 'id'));

            // Numerator Plan Realization & Schedule Adherence memakai periode plan yang sama (Spec E1)
            $verifiedPlanned    = 0;
            $verifiedOnSchedule = 0;
            if (!empty($approvedPlanIds)) {
                $planActs = $this->db->select('plan_id, is_on_schedule')
                    ->from('mkt_daily_activities')
                    ->where_in('plan_id', $approvedPlanIds)
                    ->where(['deleted' => 0, 'verification_status' => 'Verified'])
                    ->where_in('execution_category', ['Planned', 'Rescheduled', 'Replaced'])
                    ->get()->result_array();
                $seenPlans = [];
                foreach ($planActs as $pa) {
                    $pid = (int)$pa['plan_id'];
                    if (isset($seenPlans[$pid])) {
                        continue; // guard anti double-counting 1 Plan ID
                    }
                    $seenPlans[$pid] = true;
                    $verifiedPlanned++;
                    if ((int)$pa['is_on_schedule'] === 1) {
                        $verifiedOnSchedule++;
                    }
                }
            }

            $allActsMonth = $this->db->select('id, activity_code, plan_id, activity_type, execution_category, is_on_schedule, verification_status')
                ->from('mkt_daily_activities')
                ->where_in('activity_owner_id', $userIds)
                ->where('deleted', 0)
                ->where('actual_date >=', $firstDate)
                ->where('actual_date <=', $lastDate)
                ->get()->result_array();

            $verifiedDaily       = 0;
            $mandatoryReports    = 0;
            $verifiedVisit       = 0;
            $verifiedPresDemo    = 0;
            $verifiedConsultFu   = 0;
            $verifiedActCodes    = [];

            foreach ($allActsMonth as $ac) {
                if ($ac['verification_status'] !== 'Rejected') {
                    $mandatoryReports++;
                }
                if ($ac['verification_status'] !== 'Verified') {
                    continue;
                }
                $verifiedDaily++;
                $verifiedActCodes[] = $ac['activity_code'];

                // Customer Engagement (Spec E2): termasuk Unplanned Verified asalkan bukan Not Realized
                if ($ac['execution_category'] !== 'Not Realized') {
                    $type = $ac['activity_type'];
                    if (in_array($type, ['Visit', 'Meeting'], true)) {
                        $verifiedVisit++;
                    } elseif (in_array($type, ['Presentation', 'Demo'], true)) {
                        $verifiedPresDemo++;
                    } elseif (in_array($type, ['Consultation', 'Follow-up', 'Negotiation'], true)) {
                        $verifiedConsultFu++;
                    }
                }
            }
            $mandatoryReports = max($approvedPlanCount, $mandatoryReports);

            // --- E3. Sales Funnel Performance ---
            $userIdsSql = implode(',', array_map('intval', $userIds));
            $newProspectValid = (int)$this->db->from('calonpelanggan c')
                ->where('c.deleted', 0)
                ->where("COALESCE(NULLIF(c.idmarketing, 0), c.pengguna_id) IN ({$userIdsSql})", null, false)
                ->where('c.data_created >=', $firstDt)
                ->where('c.data_created <=', $lastDt)
                ->count_all_results();

            $activeOpps = $this->db->select('id, opportunity_code, opportunity_value, closing_probability, funnel_status')
                ->from('mkt_opportunities')
                ->where_in('marketing_owner_id', $userIds)
                ->where('deleted', 0)
                ->where_in('funnel_status', Marketing_kpi_engine::ACTIVE_FUNNEL_STATUSES)
                ->get()->result_array();
            $activePipeCount = count($activeOpps);
            $activePipeVal   = 0.0;
            $weightedPipeVal = 0.0;
            foreach ($activeOpps as $ao) {
                $activePipeVal   += (float)$ao['opportunity_value'];
                $weightedPipeVal += ((float)$ao['opportunity_value'] * (float)$ao['closing_probability']) / 100.0;
            }

            // Funnel progression: gabungkan kenaikan tahap dari Daily Activity (COOL->WARM, COOL/WARM->HOT)
            // dan Pipeline (funnel_change naik + validated CLOSED-WON) tanpa penghitungan ganda.
            $progKeys = [];
            $actProgRows = $this->db->select('h.prospect_id')
                ->from('mkt_audit_history h')
                ->join('mkt_daily_activities a', 'a.id = h.entity_id', 'inner')
                ->where('h.entity_type', 'activity')
                ->where('h.event_type', 'lead_status_change')
                ->where("(a.activity_owner_id IN ({$userIdsSql}) OR a.marketing_assignment_id IN ({$userIdsSql}))", null, false)
                ->where('h.changed_at >=', $firstDt)
                ->where('h.changed_at <=', $lastDt)
                ->where("(
                    (h.old_value = 'COOL' AND h.new_value IN ('WARM', 'HOT')) OR
                    (h.old_value = 'WARM' AND h.new_value = 'HOT')
                )", null, false)
                ->get()->result_array();
            foreach ($actProgRows as $apr) {
                if (!empty($apr['prospect_id'])) {
                    $progKeys['P:' . (int)$apr['prospect_id']] = true;
                }
            }

            $oppProgRows = $this->db->select('h.opportunity_id, h.event_type, o.prospect_id')
                ->from('mkt_audit_history h')
                ->join('mkt_opportunities o', 'o.id = h.opportunity_id', 'inner')
                ->where_in('o.marketing_owner_id', $userIds)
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
            foreach ($oppProgRows as $opr) {
                if ($opr['event_type'] === 'closing_validated_won') {
                    $progKeys['WON:' . (int)$opr['opportunity_id']] = true;
                } elseif (!empty($opr['prospect_id'])) {
                    $progKeys['P:' . (int)$opr['prospect_id']] = true;
                }
            }
            $funnelProgCount = count($progKeys);

            // Closed Won Validated & Closed Lost pada bulan ini
            $wonOpps = $this->db->select('id, opportunity_code, closing_validated_value')
                ->from('mkt_opportunities')
                ->where_in('marketing_owner_id', $userIds)
                ->where(['deleted' => 0, 'funnel_status' => 'CLOSED-WON', 'closing_validation_status' => 'VALIDATED'])
                ->where('closing_date >=', $firstDate)
                ->where('closing_date <=', $lastDate)
                ->get()->result_array();
            $closedWonCount = count($wonOpps);

            $closedLostCount = (int)$this->db->from('mkt_opportunities')
                ->where_in('marketing_owner_id', $userIds)
                ->where(['deleted' => 0, 'funnel_status' => 'CLOSED-LOST'])
                ->where('updated_at >=', $firstDt)
                ->where('updated_at <=', $lastDt)
                ->count_all_results();

            $userLeads = $this->getDailyActivityLeadSummary(['marketing_id' => $uid]);
            $coolWarmProspectCount = (int)$userLeads['COOL']['count'] + (int)$userLeads['WARM']['count'];
            $funnelEligibleCount = max($funnelProgCount, $coolWarmProspectCount + $activePipeCount + $closedWonCount + $closedLostCount);

            // --- E4. Sales Achievement ---
            // Spec M7: Actual Invoice Revenue WAJIB dari Invoice POSTED Accounting (bukan CLOSED-WON!)
            $invEntry             = $invMap[$uid] ?? ['omzet' => 0.0, 'invoice_count' => 0];
            $actualInvoiceRevenue = (float)$invEntry['omzet'];
            $actualInvoiceCount   = (int)$invEntry['invoice_count'];

            // New Customer Acquisition: Customer ID baru (pelangganan baru pada periode ini; repeat order tidak buat baris baru)
            $newCustCount = (int)$this->db->from('pelangganan')
                ->where_in('pengguna_id', $userIds)
                ->where('deleted', 0)
                ->where('tanggalregistrasi >=', $firstDate)
                ->where('tanggalregistrasi <=', $lastDate)
                ->count_all_results();

            // Quotation Conversion: Won / (Won + Lost)
            $qtWon = (int)$this->db->from('mkt_quotations q')
                ->join('mkt_opportunities o', 'o.id = q.opportunity_id', 'inner')
                ->where_in('o.marketing_owner_id', $userIds)
                ->where(['q.deleted' => 0, 'q.status' => 'Won'])
                ->where('q.updated_at >=', $firstDt)
                ->where('q.updated_at <=', $lastDt)
                ->count_all_results();
            $qtLost = (int)$this->db->from('mkt_quotations q')
                ->join('mkt_opportunities o', 'o.id = q.opportunity_id', 'inner')
                ->where_in('o.marketing_owner_id', $userIds)
                ->where(['q.deleted' => 0, 'q.status' => 'Lost'])
                ->where('q.updated_at >=', $firstDt)
                ->where('q.updated_at <=', $lastDt)
                ->count_all_results();

            $targets = $this->mkt_sys->getKpiTargetForMonth($tahun, $bulan, $uid);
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

            $rows[] = [
                'marketing_id'        => $uid,
                'nama_marketing'      => $mu['nama'],
                'kpi'                 => $kpi,
                'contribution'        => [
                    'active_pipeline_count' => $activePipeCount,
                    'gross_pipeline'        => round($activePipeVal, 2),
                    'weighted_pipeline'     => round($weightedPipeVal, 2),
                    'closed_won_count'      => $closedWonCount,
                    'new_customer_count'    => $newCustCount,
                    'invoice_revenue'       => round($actualInvoiceRevenue, 2),
                    'invoice_count'         => $actualInvoiceCount,
                ],
                'drilldown'           => [
                    'approved_plans'     => array_column($approvedPlans, 'plan_code'),
                    'verified_activities'=> $verifiedActCodes,
                    'active_opps'        => array_column($activeOpps, 'opportunity_code'),
                    'won_opps'           => array_column($wonOpps, 'opportunity_code'),
                ],
            ];
        }

        usort($rows, function ($a, $b) {
            return ((float)($b['kpi']['final_score'] ?? -1)) <=> ((float)($a['kpi']['final_score'] ?? -1));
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
        if (!$this->db->table_exists('provinsi')) {
            return [];
        }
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
}
