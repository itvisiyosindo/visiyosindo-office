<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Operational transactional model for Sistem Marketing Terintegrasi VYM.
 * Covers Spec D1 (Weekly Plan + GM Approval + Transfer Request),
 * D2 (Daily Activity + Verification + Anti-Double-Counting),
 * D3/D4 (Opportunity + Funnel History + Expected Closing Shift),
 * D6 (Quotation + Closing Validation + Customer ID Link), and
 * L1-L6 (Opportunity Product Lines + Delivery Schedules).
 */
class Md_marketing_ops extends CI_Model
{
    private static $dueTransfersApplied = false;

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_marketing_system', 'mkt_sys');
        $this->load->library('Marketing_kpi_engine');
    }

    private function _tempCode(string $prefix): string
    {
        return $prefix . '-TMP-' . bin2hex(random_bytes(5));
    }

    private function _finalizeCode(string $table, string $column, int $id, string $prefix): string
    {
        $code = sprintf('%s-%06d', $prefix, $id);
        $this->db->where('id', $id)->update($table, [$column => $code]);
        return $code;
    }

    private function _parseValidDate(?string $str): ?DateTime
    {
        $s = trim((string)$str);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
            return null;
        }
        $dt = DateTime::createFromFormat('!Y-m-d', $s);
        return ($dt && $dt->format('Y-m-d') === $s) ? $dt : null;
    }

    private function _expandMarketingIds(int $marketingId): array
    {
        return in_array($marketingId, [54, 72, 77], true) ? [54, 72, 77] : [$marketingId];
    }

    private function _normalizeProductName(?string $name): string
    {
        return strtolower(preg_replace('/\s+/', ' ', trim((string)$name)));
    }

    /**
     * Aturan lintas marketing: 2 marketing boleh menggarap RS yang sama,
     * ASALKAN produk yang digarap tidak sama (untuk opportunity aktif/non-closed).
     */
    public function findConflictingProductOpportunity(int $prospectId, ?int $idBarang, string $namaProduk, int $marketingId, ?int $excludeOppId = null): ?array
    {
        if ($prospectId <= 0 || ($idBarang === null && trim($namaProduk) === '')) {
            return null;
        }
        $myIds = $this->_expandMarketingIds($marketingId);
        $q = $this->db->select('o.id, o.opportunity_code, o.id_barang, o.nama_produk, o.title, o.funnel_status, o.marketing_owner_id, p.nama AS owner_nama')
            ->from('mkt_opportunities o')
            ->join('pengguna p', 'p.pengguna_id = o.marketing_owner_id', 'left')
            ->where('o.prospect_id', $prospectId)
            ->where('o.deleted', 0)
            ->where_in('o.funnel_status', ['COOL', 'WARM', 'HOT', 'HOLD'])
            ->where_not_in('o.marketing_owner_id', $myIds);
        if ($excludeOppId) {
            $q->where('o.id !=', $excludeOppId);
        }
        $rows = $q->get()->result_array();
        $normTarget = $this->_normalizeProductName($namaProduk);

        foreach ($rows as $r) {
            if ($idBarang !== null && !empty($r['id_barang']) && (int)$r['id_barang'] === $idBarang) {
                return $r;
            }
            $rName = $this->_normalizeProductName($r['nama_produk'] ?: $r['title']);
            if ($normTarget !== '' && $rName !== '' && $rName === $normTarget) {
                return $r;
            }
        }
        return null;
    }

    /**
     * Cari opportunity eksisting milik marketing ini untuk pasangan (prospect_id, produk).
     */
    private function _findOwnOpenProductOpportunity(int $prospectId, ?int $idBarang, string $namaProduk, int $marketingId): ?object
    {
        $myIds = $this->_expandMarketingIds($marketingId);
        $rows = $this->db->where('prospect_id', $prospectId)
            ->where('deleted', 0)
            ->where_in('funnel_status', ['COOL', 'WARM', 'HOT', 'HOLD'])
            ->where_in('marketing_owner_id', $myIds)
            ->order_by('id', 'DESC')
            ->get('mkt_opportunities')
            ->result();
        $normTarget = $this->_normalizeProductName($namaProduk);
        foreach ($rows as $r) {
            if ($idBarang !== null && !empty($r->id_barang) && (int)$r->id_barang === $idBarang) {
                return $r;
            }
            $rName = $this->_normalizeProductName($r->nama_produk ?: $r->title);
            if ($normTarget !== '' && $rName !== '' && $rName === $normTarget) {
                return $r;
            }
        }
        return null;
    }

    public static function parseNumericMoney($raw): float
    {
        if ($raw === null || $raw === '') {
            return 0.0;
        }
        if (is_int($raw) || is_float($raw)) {
            return max(0.0, (float)$raw);
        }
        $s = trim((string)$raw);
        // Handle Indonesian format 150.000.000 / 150.000.000,00 / 5000,50 / plain 150000000 / DB decimal 5000.00
        $s = preg_replace('/[^0-9.,\-]/', '', $s);
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $s)) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (substr_count($s, '.') > 1) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (preg_match('/^\d+,\d{1,2}$/', $s)) {
            $s = str_replace(',', '.', $s);
        } else {
            $s = str_replace(',', '', $s);
        }
        return max(0.0, (float)$s);
    }

    private function _parseNumericMoney($raw): float
    {
        return self::parseNumericMoney($raw);
    }

    // =========================================================================
    // D1. WEEKLY PLAN & TRANSFER REQUEST
    // =========================================================================

    public function applyDueTransfers(): void
    {
        if (self::$dueTransfersApplied) {
            return;
        }
        self::$dueTransfersApplied = true;
        $today = date('Y-m-d');
        $due = $this->db->select('t.*, o.marketing_owner_id AS current_owner_id, o.prospect_id')
            ->from('mkt_transfer_requests t')
            ->join('mkt_opportunities o', 'o.id = t.opportunity_id', 'inner')
            ->where('t.status', 'Approved')
            ->where('t.effective_date <=', $today)
            ->where('o.marketing_owner_id != t.requested_owner_id', null, false)
            ->get()
            ->result();

        foreach ($due as $tr) {
            $this->db->where('id', $tr->opportunity_id)->update('mkt_opportunities', [
                'marketing_owner_id' => (int)$tr->requested_owner_id,
                'updated_by'         => (int)$tr->approver_id,
            ]);
            $this->mkt_sys->logHistory(
                'opportunity',
                (int)$tr->opportunity_id,
                'owner_transfer_effective',
                'marketing_owner_id',
                (int)$tr->current_owner_id,
                (int)$tr->requested_owner_id,
                ['transfer_id' => (int)$tr->id, 'effective_date' => $tr->effective_date],
                $tr->reason,
                (int)$tr->approver_id,
                (int)$tr->opportunity_id,
                (int)$tr->prospect_id
            );
        }
    }

    public function getWeeklyPlans(array $filters = []): array
    {
        $this->applyDueTransfers();

        $this->db->select('
            wp.*,
            p.nama AS marketing_nama,
            ap.nama AS approver_nama,
            c.namacaloncustomer AS prospect_nama,
            c.kodecaloncustomer AS prospect_code,
            prov.nama AS nama_provinsi,
            pic.namapic AS pic_nama,
            pic.jabatanpic AS pic_jabatan,
            o.opportunity_code,
            o.title AS opp_title,
            o.funnel_status,
            tr.id AS transfer_id,
            tr.status AS transfer_status
        ')
            ->from('mkt_weekly_plans wp')
            ->join('pengguna p', 'p.pengguna_id = wp.marketing_id', 'left')
            ->join('pengguna ap', 'ap.pengguna_id = wp.approved_by', 'left')
            ->join('calonpelanggan c', 'c.id = wp.prospect_id', 'left')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('calonpelangganpic pic', 'pic.id = wp.pic_id', 'left')
            ->join('mkt_opportunities o', 'o.id = wp.opportunity_id', 'left')
            ->join('mkt_transfer_requests tr', 'tr.weekly_plan_id = wp.id', 'left')
            ->where('wp.deleted', 0);

        if (!empty($filters['tahun'])) {
            $this->db->where('YEAR(wp.planned_date)', (int)$filters['tahun']);
        }
        if (!empty($filters['bulan'])) {
            $this->db->where('MONTH(wp.planned_date)', (int)$filters['bulan']);
        }
        if (!empty($filters['minggu_ke'])) {
            $this->db->where('wp.minggu_ke', (int)$filters['minggu_ke']);
        }
        if (!empty($filters['marketing_id'])) {
            $this->db->where_in('wp.marketing_id', $this->_expandMarketingIds((int)$filters['marketing_id']));
        }
        if (!empty($filters['status'])) {
            $this->db->where('wp.status', $filters['status']);
        }
        if (!empty($filters['prospect_id'])) {
            $this->db->where('wp.prospect_id', (int)$filters['prospect_id']);
        }
        if (!empty($filters['provinsi'])) {
            $this->db->where('c.provinsi', (string)$filters['provinsi']);
        }
        if (!empty($filters['approved_unrealized_only'])) {
            $this->db->where('wp.status', 'Approved');
            $this->db->where('wp.realized_activity_id IS NULL', null, false);
            $this->db->where("NOT EXISTS (SELECT 1 FROM mkt_daily_activities da WHERE da.plan_id = wp.id AND da.deleted = 0 AND da.verification_status <> 'Rejected')", null, false);
        }

        $rows = $this->db->order_by('wp.planned_date', 'DESC')->order_by('wp.id', 'DESC')->get()->result_array();
        if (!empty($rows)) {
            $planIds = array_column($rows, 'id');
            $itemRows = $this->db->where_in('plan_id', $planIds)->order_by('id', 'ASC')->get('mkt_weekly_plan_items')->result_array();
            $itemMap = [];
            foreach ($itemRows as $ir) {
                $itemMap[(int)$ir['plan_id']][] = $ir;
            }
            $actRows = $this->db->select('id, plan_id, activity_code, execution_category, verification_status, reschedule_date')
                ->from('mkt_daily_activities')
                ->where_in('plan_id', $planIds)
                ->where('deleted', 0)
                ->where('verification_status !=', 'Rejected')
                ->order_by('id', 'DESC')
                ->get()->result_array();
            $actMap = [];
            foreach ($actRows as $ar) {
                $pid = (int)$ar['plan_id'];
                if (!isset($actMap[$pid])) {
                    $actMap[$pid] = $ar;
                }
            }
            foreach ($rows as &$r) {
                $pid = (int)$r['id'];
                $r['items'] = $itemMap[$pid] ?? [];
                $la = $actMap[$pid] ?? null;
                $r['latest_activity_id']          = $la ? (int)$la['id'] : null;
                $r['latest_activity_code']        = $la ? (string)$la['activity_code'] : null;
                $r['latest_execution_category']   = $la ? (string)$la['execution_category'] : null;
                $r['latest_verification_status']  = $la ? (string)$la['verification_status'] : null;
                $r['latest_reschedule_date']      = $la ? ($la['reschedule_date'] ?: null) : null;
                $day = (int)date('j', strtotime((string)$r['planned_date']));
                $r['minggu_bulan'] = max(1, (int)ceil($day / 7));
            }
            unset($r);
        }
        return $rows;
    }

    /**
     * Daftar aktivitas minggu sebelumnya (aktif COOL/WARM/HOT saja — CLOSED-LOST/CLOSED-WON/HOLD dikeluarkan),
     * daftar Rescheduled (aktif saja), dan daftar Funnel HOLD untuk pilihan "Reopen Funnel HOLD".
     */
    public function getCarryoverCandidates(?int $marketingId = null): array
    {
        $cutoff = date('Y-m-d', strtotime('-90 days'));
        $mIds   = $marketingId ? $this->_expandMarketingIds($marketingId) : null;

        $planQ = $this->db->select('wp.id, wp.plan_code, wp.planned_date, wp.marketing_id, wp.prospect_id, wp.pic_id, wp.opportunity_id, wp.activity_type, wp.produk_topik, wp.objective, wp.expected_output, wp.is_searching_need, c.namacaloncustomer AS prospect_nama, c.kodecaloncustomer AS prospect_code, prov.nama AS nama_provinsi, p.nama AS marketing_nama')
            ->from('mkt_weekly_plans wp')
            ->join('calonpelanggan c', 'c.id = wp.prospect_id', 'left')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('pengguna p', 'p.pengguna_id = wp.marketing_id', 'left')
            ->where('wp.deleted', 0)
            ->where('wp.planned_date >=', $cutoff);
        if ($mIds) {
            $planQ->where_in('wp.marketing_id', $mIds);
        }
        $rawPrevPlans = $planQ->order_by('wp.planned_date', 'DESC')->order_by('wp.id', 'DESC')->limit(150)->get()->result_array();

        $reschedQ = $this->db->select('a.id, a.activity_code, a.plan_id, a.prospect_id, a.actual_pic_id, a.activity_owner_id, a.opportunity_id, a.activity_type, a.produk_topik, a.actual_date, a.reschedule_date, a.next_action, c.namacaloncustomer AS prospect_nama, c.kodecaloncustomer AS prospect_code, prov.nama AS nama_provinsi, p.nama AS marketing_nama')
            ->from('mkt_daily_activities a')
            ->join('calonpelanggan c', 'c.id = a.prospect_id', 'left')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('pengguna p', 'p.pengguna_id = a.activity_owner_id', 'left')
            ->where('a.deleted', 0)
            ->where('a.execution_category', 'Rescheduled')
            ->where('a.actual_date >=', $cutoff);
        if ($mIds) {
            $reschedQ->where_in('a.activity_owner_id', $mIds);
        }
        $rawResched = $reschedQ->order_by('COALESCE(a.reschedule_date, a.actual_date)', 'DESC', false)->order_by('a.id', 'DESC')->limit(100)->get()->result_array();

        // Kumpulkan semua prospect_id yang terlibat untuk 1 batch lookup status Opportunity terkini
        $prospectIds = [];
        foreach ($rawPrevPlans as $pp) {
            if (!empty($pp['prospect_id'])) $prospectIds[] = (int)$pp['prospect_id'];
        }
        foreach ($rawResched as $rs) {
            if (!empty($rs['prospect_id'])) $prospectIds[] = (int)$rs['prospect_id'];
        }
        $prospectIds = array_values(array_unique($prospectIds));

        $oppById = [];
        $latestOppByProd = []; // key: prospect_id|b:id_barang or prospect_id|n:norm_name -> newest opp
        if (!empty($prospectIds)) {
            $oRows = $this->db->select('id, prospect_id, id_barang, nama_produk, title, funnel_status, opportunity_value, marketing_owner_id')
                ->from('mkt_opportunities')
                ->where('deleted', 0)
                ->where_in('prospect_id', $prospectIds)
                ->order_by('id', 'DESC')
                ->get()->result_array();
            foreach ($oRows as $or) {
                $oid = (int)$or['id'];
                $pid = (int)$or['prospect_id'];
                $oppById[$oid] = $or;
                if (!empty($or['id_barang'])) {
                    $bk = $pid . '|b:' . (int)$or['id_barang'];
                    if (!isset($latestOppByProd[$bk])) $latestOppByProd[$bk] = $or;
                }
                $nm = $this->_normalizeProductName((string)($or['nama_produk'] ?: $or['title']));
                if ($nm !== '') {
                    $nk = $pid . '|n:' . $nm;
                    if (!isset($latestOppByProd[$nk])) $latestOppByProd[$nk] = $or;
                }
            }
        }

        // Helper: cocokkan item ke Opportunity live; kembalikan null jika sudah CLOSED-LOST / CLOSED-WON / HOLD
        $excludedStatuses = ['CLOSED-LOST', 'CLOSED-WON', 'HOLD'];
        $resolveActiveItem = function (int $pid, array $it) use ($oppById, $latestOppByProd, $excludedStatuses): ?array {
            $matched = null;
            if (!empty($it['opportunity_id']) && isset($oppById[(int)$it['opportunity_id']])) {
                $matched = $oppById[(int)$it['opportunity_id']];
            } else {
                if (!empty($it['id_barang'])) {
                    $bk = $pid . '|b:' . (int)$it['id_barang'];
                    if (isset($latestOppByProd[$bk])) $matched = $latestOppByProd[$bk];
                }
                if (!$matched) {
                    $nm = $this->_normalizeProductName((string)($it['nama_produk'] ?? ''));
                    if ($nm !== '' && isset($latestOppByProd[$pid . '|n:' . $nm])) {
                        $matched = $latestOppByProd[$pid . '|n:' . $nm];
                    }
                }
            }
            if ($matched) {
                $liveSt = strtoupper(trim((string)($matched['funnel_status'] ?? '')));
                if (in_array($liveSt, $excludedStatuses, true)) {
                    return null;
                }
                $it['opportunity_id']        = (int)$matched['id'];
                $it['current_funnel_status'] = $liveSt;
                $it['funnel_status']         = $liveSt;
                if ((float)($matched['opportunity_value'] ?? 0) > 0) {
                    $it['opportunity_value'] = (float)$matched['opportunity_value'];
                }
            } else {
                $rawSt = strtoupper(trim((string)($it['current_funnel_status'] ?? ($it['funnel_status'] ?? ''))));
                if (in_array($rawSt, $excludedStatuses, true)) {
                    return null;
                }
            }
            return $it;
        };

        $prevPlans = [];
        if (!empty($rawPrevPlans)) {
            $pIds = array_column($rawPrevPlans, 'id');
            $iRows = $this->db->where_in('plan_id', $pIds)->order_by('id', 'ASC')->get('mkt_weekly_plan_items')->result_array();
            $iMap = [];
            foreach ($iRows as $ir) {
                $iMap[(int)$ir['plan_id']][] = $ir;
            }
            $seenPlanKeys = [];
            foreach ($rawPrevPlans as $pp) {
                $pid = (int)$pp['prospect_id'];
                $rawItems = $iMap[(int)$pp['id']] ?? [];
                $isSearch = (int)($pp['is_searching_need'] ?? 0) === 1 || strtoupper(trim((string)$pp['produk_topik'])) === 'BARU MENCARI KEBUTUHAN';

                if (!empty($rawItems)) {
                    $activeItems = [];
                    foreach ($rawItems as $it) {
                        $checked = $resolveActiveItem($pid, $it);
                        if ($checked !== null) {
                            $activeItems[] = $checked;
                        }
                    }
                    // Jika seluruh produk pada plan ini sudah CLOSED-LOST / CLOSED-WON / HOLD -> jangan tampil di lanjutan!
                    if (empty($activeItems)) {
                        continue;
                    }
                    $pp['items'] = $activeItems;
                    $pp['produk_topik'] = implode(', ', array_column($activeItems, 'nama_produk'));
                } elseif (!$isSearch) {
                    // Legacy plan tanpa baris mkt_weekly_plan_items: cek header opportunity_id / produk_topik
                    $checked = $resolveActiveItem($pid, [
                        'opportunity_id' => $pp['opportunity_id'] ?? null,
                        'id_barang'      => null,
                        'nama_produk'    => $pp['produk_topik'] ?? '',
                    ]);
                    if ($checked === null) {
                        continue;
                    }
                    $pp['items'] = [];
                } else {
                    $pp['items'] = [];
                }

                $prodKeys = [];
                foreach ($pp['items'] as $it) {
                    $prodKeys[] = !empty($it['id_barang']) ? ('b:' . (int)$it['id_barang']) : ('n:' . $this->_normalizeProductName((string)($it['nama_produk'] ?? '')));
                }
                sort($prodKeys);
                $sig = $pid . '|' . (!empty($prodKeys) ? implode(',', $prodKeys) : $this->_normalizeProductName((string)($pp['produk_topik'] ?? '')));
                if (isset($seenPlanKeys[$sig])) {
                    continue;
                }
                $seenPlanKeys[$sig] = true;
                $prevPlans[] = $pp;
            }
        }

        $rescheduled = [];
        if (!empty($rawResched)) {
            $aIds = array_column($rawResched, 'id');
            $aiRows = $this->db->where_in('activity_id', $aIds)->order_by('id', 'ASC')->get('mkt_daily_activity_items')->result_array();
            $aiMap = [];
            foreach ($aiRows as $air) {
                $aiMap[(int)$air['activity_id']][] = $air;
            }
            $seenReschedKeys = [];
            foreach ($rawResched as $rs) {
                $pid = (int)$rs['prospect_id'];
                $rawItems = $aiMap[(int)$rs['id']] ?? [];
                if (!empty($rawItems)) {
                    $activeItems = [];
                    foreach ($rawItems as $it) {
                        $checked = $resolveActiveItem($pid, $it);
                        if ($checked !== null) {
                            $activeItems[] = $checked;
                        }
                    }
                    if (empty($activeItems)) {
                        continue;
                    }
                    $rs['items'] = $activeItems;
                    $rs['produk_topik'] = implode(', ', array_column($activeItems, 'nama_produk'));
                } else {
                    $checked = $resolveActiveItem($pid, [
                        'opportunity_id' => $rs['opportunity_id'] ?? null,
                        'id_barang'      => null,
                        'nama_produk'    => $rs['produk_topik'] ?? '',
                    ]);
                    if ($checked === null) {
                        continue;
                    }
                    $rs['items'] = [];
                }

                $prodKeys = [];
                foreach ($rs['items'] as $it) {
                    $prodKeys[] = !empty($it['id_barang']) ? ('b:' . (int)$it['id_barang']) : ('n:' . $this->_normalizeProductName((string)($it['nama_produk'] ?? '')));
                }
                sort($prodKeys);
                $sig = $pid . '|' . (!empty($prodKeys) ? implode(',', $prodKeys) : $this->_normalizeProductName((string)($rs['produk_topik'] ?? '')));
                if (isset($seenReschedKeys[$sig])) {
                    continue;
                }
                $seenReschedKeys[$sig] = true;
                $rescheduled[] = $rs;
            }
        }

        // Daftar Funnel berstatus HOLD khusus untuk opsi "Reopen Funnel HOLD" di Sumber Perencanaan Weekly Plan
        $holdQ = $this->db->select('
            o.id, o.opportunity_code, o.prospect_id, o.pic_id, o.marketing_owner_id,
            o.id_barang, o.nama_produk, o.title, o.qty, o.uom, o.opportunity_value,
            o.expected_closing_month, o.reopen_status, o.reopen_reason, o.updated_at,
            c.namacaloncustomer AS prospect_nama, c.kodecaloncustomer AS prospect_code,
            prov.nama AS nama_provinsi,
            p.nama AS owner_nama
        ')
            ->from('mkt_opportunities o')
            ->join('calonpelanggan c', 'c.id = o.prospect_id', 'left')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('pengguna p', 'p.pengguna_id = o.marketing_owner_id', 'left')
            ->where('o.deleted', 0)
            ->where('o.funnel_status', 'HOLD');
        if ($mIds) {
            $holdQ->where_in('o.marketing_owner_id', $mIds);
        }
        $holdOpps = $holdQ->order_by('o.updated_at', 'DESC')->order_by('o.id', 'DESC')->limit(150)->get()->result_array();
        foreach ($holdOpps as &$ho) {
            if (empty($ho['nama_produk'])) {
                $ho['nama_produk'] = $ho['title'];
            }
        }
        unset($ho);

        return [
            'previous_plans'     => $prevPlans,
            'rescheduled'        => $rescheduled,
            'hold_opportunities' => $holdOpps,
        ];
    }

    public function saveWeeklyPlan(array $data, int $userId, bool $submitNow = false): array
    {
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $marketingId   = !empty($data['marketing_id']) ? (int)$data['marketing_id'] : $userId;
        $prospectId    = (int)($data['prospect_id'] ?? 0);
        $picId         = (int)($data['pic_id'] ?? 0);
        $opportunityId = !empty($data['opportunity_id']) ? (int)$data['opportunity_id'] : null;
        $plannedDate   = trim((string)($data['planned_date'] ?? ''));
        $activityType  = trim((string)($data['activity_type'] ?? ''));
        $objective     = trim((string)($data['objective'] ?? ''));
        $isSearching   = !empty($data['is_searching_need']) ? 1 : 0;
        $sourcePlanId  = !empty($data['source_plan_id']) ? (int)$data['source_plan_id'] : null;
        $sourceActId   = !empty($data['source_activity_id']) ? (int)$data['source_activity_id'] : null;
        $isReopenHold  = !empty($data['is_reopen_hold']) ? 1 : 0;
        $reopenReason  = trim((string)($data['reopen_reason'] ?? ''));
        $reopenTarget  = Marketing_kpi_engine::normalizeFunnelStatus((string)($data['reopen_target_status'] ?? 'WARM'));
        if (!in_array($reopenTarget, ['COOL', 'WARM', 'HOT'], true)) {
            $reopenTarget = 'WARM';
        }
        $reopenOppId   = !empty($data['reopen_opportunity_id']) ? (int)$data['reopen_opportunity_id'] : ($isReopenHold ? $opportunityId : null);
        $holdOppRow    = null;

        if ($isReopenHold) {
            if ($reopenReason === '') {
                return ['status' => 'error', 'message' => 'Alasan Reopen Funnel HOLD wajib diisi agar dapat direview dan disetujui GM.'];
            }
            if (!$reopenOppId) {
                return ['status' => 'error', 'message' => 'Pilih Funnel HOLD yang akan di-reopen terlebih dahulu.'];
            }
            $holdOppRow = $this->db->get_where('mkt_opportunities', ['id' => $reopenOppId, 'deleted' => 0])->row();
            if (!$holdOppRow || strtoupper((string)$holdOppRow->funnel_status) !== 'HOLD') {
                return ['status' => 'error', 'message' => 'Hanya Funnel berstatus HOLD yang dapat diajukan Reopen. Funnel berstatus CLOSED-LOST tidak dapat di-reopen (buat aktivitas baru jika ada kebutuhan lagi).'];
            }
            $opportunityId = (int)$holdOppRow->id;
            $prospectId    = (int)$holdOppRow->prospect_id;
            $isSearching   = 0;
        }

        // Parse multi-product opportunity items (atau BARU MENCARI KEBUTUHAN)
        $rawItems = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];
        $cleanItems = [];
        if (!$isSearching && !empty($rawItems)) {
            $barangIds = [];
            foreach ($rawItems as $ri) {
                if (!empty($ri['id_barang']) && (int)$ri['id_barang'] > 0) {
                    $barangIds[] = (int)$ri['id_barang'];
                }
            }
            $barangMap = [];
            if (!empty($barangIds)) {
                $bRows = $this->db->select('id_barang, nama_barang')
                    ->from('barang')
                    ->where_in('id_barang', array_values(array_unique($barangIds)))
                    ->get()->result_array();
                foreach ($bRows as $br) {
                    $barangMap[(int)$br['id_barang']] = (string)$br['nama_barang'];
                }
            }

            $seenKeys = [];
            foreach ($rawItems as $ri) {
                $bid   = !empty($ri['id_barang']) ? (int)$ri['id_barang'] : null;
                $oppId = !empty($ri['opportunity_id']) ? (int)$ri['opportunity_id'] : null;
                $nama  = trim((string)($ri['nama_produk'] ?? ''));
                if ($bid && $nama === '' && isset($barangMap[$bid])) {
                    $nama = $barangMap[$bid];
                }
                if ($nama === '') {
                    continue;
                }
                if (strtoupper($nama) === 'BARU MENCARI KEBUTUHAN') {
                    $isSearching = 1;
                    $cleanItems = [];
                    break;
                }
                $st = Marketing_kpi_engine::normalizeFunnelStatus((string)($ri['current_funnel_status'] ?? '-')) ?? '-';
                $val = $this->_parseNumericMoney($ri['opportunity_value'] ?? 0);

                // Cek konflik multi-marketing untuk produk yang sama di RS yang sama
                $conflict = $this->findConflictingProductOpportunity($prospectId, $bid, $nama, $marketingId, $oppId);
                if ($conflict) {
                    return [
                        'status'  => 'error',
                        'message' => "Produk \"{$nama}\" pada customer ini sedang digarap oleh {$conflict['owner_nama']} (Status: {$conflict['funnel_status']}). Marketing berbeda di RS yang sama harus menggunakan produk yang berbeda, atau minta GM melakukan Transfer Funnel.",
                    ];
                }

                // Tautkan otomatis ke opportunity milik sendiri jika sudah ada
                if (!$oppId) {
                    $ownOpp = $this->_findOwnOpenProductOpportunity($prospectId, $bid, $nama, $marketingId);
                    if ($ownOpp) {
                        if (!$isReopenHold && strtoupper((string)$ownOpp->funnel_status) === 'HOLD') {
                            return [
                                'status'  => 'error',
                                'message' => "Produk \"{$nama}\" pada customer ini sedang berstatus HOLD. Pilih Sumber Perencanaan \"Reopen Funnel HOLD\" (isi alasan & ajukan approval GM) untuk melanjutkannya.",
                            ];
                        }
                        $oppId = (int)$ownOpp->id;
                        if ($st === '-') {
                            $st = (string)$ownOpp->funnel_status;
                        }
                        if ($val <= 0) {
                            $val = (float)$ownOpp->opportunity_value;
                        }
                    }
                } elseif (!$isReopenHold) {
                    $chkOpp = $this->db->select('funnel_status')->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
                    if ($chkOpp && strtoupper((string)$chkOpp->funnel_status) === 'HOLD') {
                        return [
                            'status'  => 'error',
                            'message' => "Produk \"{$nama}\" sedang berstatus HOLD. Gunakan opsi Sumber Perencanaan \"Reopen Funnel HOLD\" (isi alasan & approval GM) untuk membuka kembali funnel HOLD.",
                        ];
                    }
                    if ($chkOpp && in_array(strtoupper((string)$chkOpp->funnel_status), ['CLOSED-LOST', 'CLOSED-WON'], true)) {
                        // CLOSED-LOST/WON tidak dilanjutkan dari opportunity lama -> lepaskan link agar membuat kebutuhan baru jika input aktivitas baru
                        $oppId = null;
                    }
                }

                $key = $bid ? ('b_' . $bid) : ('n_' . $this->_normalizeProductName($nama));
                if (isset($seenKeys[$key])) {
                    continue;
                }
                $seenKeys[$key] = true;
                $cleanItems[] = [
                    'opportunity_id'        => $oppId,
                    'id_barang'             => $bid,
                    'nama_produk'           => $nama,
                    'current_funnel_status' => $st,
                    'opportunity_value'     => $val,
                ];
            }
        }

        // Jika Reopen Funnel HOLD dan user belum menambahkan baris produk manual, isikan otomatis dari HOLD opportunity
        if ($isReopenHold && $holdOppRow && empty($cleanItems)) {
            $cleanItems[] = [
                'opportunity_id'        => (int)$holdOppRow->id,
                'id_barang'             => $holdOppRow->id_barang ? (int)$holdOppRow->id_barang : null,
                'nama_produk'           => (string)($holdOppRow->nama_produk ?: $holdOppRow->title),
                'current_funnel_status' => 'HOLD',
                'opportunity_value'     => (float)$holdOppRow->opportunity_value,
            ];
        }

        if ($isSearching) {
            $produkTopik = 'BARU MENCARI KEBUTUHAN';
            $firstBarang = null;
            $opportunityId = null;
        } elseif (!empty($cleanItems)) {
            $names = array_column($cleanItems, 'nama_produk');
            $joined = implode(', ', $names);
            $produkTopik = strlen($joined) > 200 ? (substr($joined, 0, 197) . '...') : $joined;
            $firstBarang = $cleanItems[0]['id_barang'];
            if (!$opportunityId && !empty($cleanItems[0]['opportunity_id'])) {
                $opportunityId = (int)$cleanItems[0]['opportunity_id'];
            }
        } else {
            $produkTopik = trim((string)($data['produk_topik'] ?? ''));
            $firstBarang = !empty($data['id_barang']) ? (int)$data['id_barang'] : null;
        }

        $dt = $this->_parseValidDate($plannedDate);
        if ($prospectId <= 0 || !$dt || $activityType === '' || $produkTopik === '' || $objective === '') {
            return ['status' => 'error', 'message' => 'Customer, Tanggal Rencana (YYYY-MM-DD valid), Product Opportunity (atau Baru Mencari Kebutuhan), Rencana Aktivitas, dan Tujuan wajib diisi.'];
        }
        // Fallback PIC jika customer belum punya PIC di master -> ijinkan 0 agar tidak buntu, tapi utamakan PIC dipilih bila tersedia
        if ($picId <= 0) {
            $firstPic = $this->db->select('id')->where(['idpic' => $prospectId, 'deleted' => 0])->order_by('id', 'ASC')->limit(1)->get('calonpelangganpic')->row();
            $picId = $firstPic ? (int)$firstPic->id : 0;
        }

        $tahun = (int)$dt->format('Y');
        $mingguKe = (int)$dt->format('W');
        $weekStart = (clone $dt)->modify('monday this week')->format('Y-m-d');
        $weekEnd   = (clone $dt)->modify('sunday this week')->format('Y-m-d');

        $payload = [
            'tahun'             => $tahun,
            'minggu_ke'         => $mingguKe,
            'week_start_date'   => $weekStart,
            'week_end_date'     => $weekEnd,
            'marketing_id'      => $marketingId,
            'prospect_id'       => $prospectId,
            'pic_id'            => $picId,
            'opportunity_id'    => $opportunityId,
            'activity_type'     => $activityType,
            'id_barang'         => $firstBarang,
            'produk_topik'      => $produkTopik,
            'objective'         => $objective,
            'expected_output'   => trim((string)($data['expected_output'] ?? '')),
            'planned_date'      => $plannedDate,
            'planned_time'      => !empty($data['planned_time']) ? $data['planned_time'] : null,
            'is_searching_need'    => $isSearching,
            'source_plan_id'       => $sourcePlanId,
            'source_activity_id'   => $sourceActId,
            'is_reopen_hold'       => $isReopenHold,
            'reopen_reason'        => $isReopenHold ? $reopenReason : null,
            'reopen_target_status' => $isReopenHold ? $reopenTarget : null,
            'updated_by'           => $userId,
        ];

        if ($id > 0) {
            $existing = $this->db->get_where('mkt_weekly_plans', ['id' => $id, 'deleted' => 0])->row();
            if (!$existing) {
                return ['status' => 'error', 'message' => 'Weekly Plan tidak ditemukan.'];
            }
            if (!in_array($existing->status, ['Draft', 'Revision'], true)) {
                return ['status' => 'error', 'message' => 'Hanya Weekly Plan berstatus Draft atau Revision yang dapat diedit penuh. Untuk plan Approved, gunakan Edit Tanggal/PIC.'];
            }
            if ($submitNow) {
                $payload['status'] = 'Submitted';
                $payload['submitted_at'] = date('Y-m-d H:i:s');
            } else {
                $payload['status'] = $existing->status;
            }
            $this->db->where('id', $id)->update('mkt_weekly_plans', $payload);
            $planId = $id;
            $planCode = $existing->plan_code;
        } else {
            $payload['plan_code']    = $this->_tempCode('WP');
            $payload['status']       = $submitNow ? 'Submitted' : 'Draft';
            $payload['submitted_at'] = $submitNow ? date('Y-m-d H:i:s') : null;
            $payload['created_by']   = $userId;
            $this->db->insert('mkt_weekly_plans', $payload);
            $planId   = (int)$this->db->insert_id();
            $planCode = $this->_finalizeCode('mkt_weekly_plans', 'plan_code', $planId, 'WP');
        }

        // Simpan multi-product items ke mkt_weekly_plan_items
        if ($this->db->table_exists('mkt_weekly_plan_items')) {
            $this->db->where('plan_id', $planId)->delete('mkt_weekly_plan_items');
            if (!empty($cleanItems)) {
                $batch = [];
                foreach ($cleanItems as $ci) {
                    $batch[] = [
                        'plan_id'               => $planId,
                        'opportunity_id'        => $ci['opportunity_id'],
                        'id_barang'             => $ci['id_barang'],
                        'nama_produk'           => $ci['nama_produk'],
                        'current_funnel_status' => $ci['current_funnel_status'],
                        'opportunity_value'     => $ci['opportunity_value'],
                    ];
                }
                $this->db->insert_batch('mkt_weekly_plan_items', $batch);
            }
        }

        // Spec D1 & K9: Deteksi jika Opportunity dimiliki marketing lain -> buat Transfer Request ke GM
        $transferCreated = false;
        $transferId      = null;
        if ($opportunityId) {
            $opp = $this->db->get_where('mkt_opportunities', ['id' => $opportunityId, 'deleted' => 0])->row();
            if ($opp && (int)$opp->marketing_owner_id !== $marketingId) {
                $existsTr = $this->db->get_where('mkt_transfer_requests', [
                    'opportunity_id'     => $opportunityId,
                    'requested_owner_id' => $marketingId,
                    'status'             => 'Pending',
                ])->row();
                if (!$existsTr) {
                    $transferReason = trim((string)($data['transfer_reason'] ?? '')) ?: 'Permintaan follow-up / alih Opportunity melalui Weekly Plan ' . $planCode;
                    $this->db->insert('mkt_transfer_requests', [
                        'opportunity_id'     => $opportunityId,
                        'weekly_plan_id'     => $planId,
                        'previous_owner_id'  => (int)$opp->marketing_owner_id,
                        'requested_owner_id' => $marketingId,
                        'reason'             => $transferReason,
                        'status'             => 'Pending',
                    ]);
                    $transferId      = (int)$this->db->insert_id();
                    $transferCreated = true;
                    $this->mkt_sys->logHistory(
                        'transfer',
                        $transferId,
                        'transfer_requested',
                        'marketing_owner_id',
                        (int)$opp->marketing_owner_id,
                        $marketingId,
                        ['weekly_plan_id' => $planId, 'plan_code' => $planCode],
                        $transferReason,
                        $userId,
                        $opportunityId,
                        $prospectId
                    );
                }
            }
        }

        // Jika Reopen Funnel HOLD langsung di-submit ke GM, tandai reopen_status = PENDING pada opportunity HOLD terkait
        if ($isReopenHold && $holdOppRow && $submitNow) {
            $this->db->where('id', (int)$holdOppRow->id)->update('mkt_opportunities', [
                'reopen_status'        => 'PENDING',
                'reopen_reason'        => $reopenReason,
                'reopen_target_status' => $reopenTarget,
                'updated_by'           => $userId,
            ]);
            $this->mkt_sys->logHistory(
                'opportunity',
                (int)$holdOppRow->id,
                'reopen_hold_requested',
                'reopen_status',
                'HOLD',
                'PENDING',
                ['weekly_plan_id' => $planId, 'plan_code' => $planCode, 'target_status' => $reopenTarget],
                $reopenReason,
                $userId,
                (int)$holdOppRow->id,
                $prospectId
            );
        }

        $this->mkt_sys->logHistory(
            'plan',
            $planId,
            $submitNow ? 'plan_submitted' : 'plan_saved',
            'status',
            null,
            $payload['status'],
            ['plan_code' => $planCode, 'planned_date' => $plannedDate, 'activity_type' => $activityType, 'is_reopen_hold' => $isReopenHold],
            $isReopenHold ? $reopenReason : null,
            $userId,
            $opportunityId,
            $prospectId
        );

        $msg = $isReopenHold
            ? ("Pengajuan Reopen Funnel HOLD ({$planCode}) berhasil disimpan" . ($submitNow ? ' dan dikirim untuk approval GM.' : ' sebagai Draft.'))
            : ("Weekly Plan {$planCode} berhasil disimpan" . ($submitNow ? ' dan dikirim ke approval GM.' : ' sebagai Draft.'));
        if ($transferCreated) {
            $msg .= ' Transfer Request ke GM otomatis dibuat karena Opportunity milik marketing lain (owner lama tetap pemilik resmi sampai disetujui GM).';
        }
        return [
            'status'         => 'success',
            'message'        => $msg,
            'plan_id'        => $planId,
            'plan_code'      => $planCode,
            'transfer_id'    => $transferId,
            'is_reopen_hold' => $isReopenHold,
            'opportunity_id' => $opportunityId,
        ];
    }

    public function decideWeeklyPlan(int $planId, string $decision, string $notes, int $gmId): array
    {
        if (!in_array($decision, ['Approved', 'Revision', 'Rejected', 'Cancelled'], true)) {
            return ['status' => 'error', 'message' => 'Keputusan status Weekly Plan tidak valid.'];
        }
        $plan = $this->db->get_where('mkt_weekly_plans', ['id' => $planId, 'deleted' => 0])->row();
        if (!$plan) {
            return ['status' => 'error', 'message' => 'Weekly Plan tidak ditemukan.'];
        }
        $oldStatus    = $plan->status;
        $isReopenHold = !empty($plan->is_reopen_hold) && !empty($plan->opportunity_id);
        $reopenNote   = '';

        $this->db->trans_start();
        $this->db->where('id', $planId)->update('mkt_weekly_plans', [
            'status'         => $decision,
            'approved_by'    => $gmId,
            'approved_at'    => date('Y-m-d H:i:s'),
            'approval_notes' => $notes,
            'updated_by'     => $gmId,
        ]);

        // Jika ini Weekly Plan Reopen Funnel HOLD -> buka kembali opportunity HOLD saat GM Approve!
        if ($isReopenHold) {
            $oppId = (int)$plan->opportunity_id;
            $opp   = $this->db->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
            if ($opp && strtoupper((string)$opp->funnel_status) === 'HOLD') {
                if ($decision === 'Approved') {
                    $target = in_array(strtoupper((string)$plan->reopen_target_status), ['COOL', 'WARM', 'HOT'], true)
                        ? strtoupper((string)$plan->reopen_target_status)
                        : 'WARM';
                    $probMaster = $this->mkt_sys->getProbabilityMaster();
                    $newProb    = (float)($probMaster[$target] ?? 0.0);
                    $reopenDate = date('Y-m-d');

                    $this->db->where('id', $oppId)->update('mkt_opportunities', [
                        'funnel_status'        => $target,
                        'closing_probability'  => $newProb,
                        'reopened_date'        => $reopenDate,
                        'reopen_reason'        => $plan->reopen_reason ?: $notes,
                        'reopen_status'        => 'APPROVED',
                        'reopen_target_status' => $target,
                        'reopen_approved_by'   => $gmId,
                        'reopen_approved_at'   => date('Y-m-d H:i:s'),
                        'updated_by'           => $gmId,
                    ]);
                    // Perbarui status item di weekly plan agar saat marketing klik Update Realisasi di Daily langsung berstatus target (WARM/HOT/COOL)
                    $this->db->where(['plan_id' => $planId, 'opportunity_id' => $oppId])
                        ->update('mkt_weekly_plan_items', ['current_funnel_status' => $target]);

                    $this->mkt_sys->logHistory(
                        'opportunity',
                        $oppId,
                        'opportunity_reopened',
                        'funnel_status',
                        'HOLD',
                        $target,
                        ['reopened_date' => $reopenDate, 'weekly_plan_id' => $planId, 'plan_code' => $plan->plan_code],
                        trim(($plan->reopen_reason ?: '') . ($notes !== '' ? " | Catatan GM: {$notes}" : '')),
                        $gmId,
                        $oppId,
                        (int)$plan->prospect_id
                    );
                    $this->mkt_sys->recordForecastSnapshot($oppId, "reopen_hold_approved_to_{$target}", $gmId);
                    $reopenNote = " Funnel HOLD ({$opp->opportunity_code}) resmi dibuka kembali ke status {$target} dan siap dilanjutkan di Daily Activity.";
                } elseif (in_array($decision, ['Rejected', 'Cancelled'], true)) {
                    $this->db->where('id', $oppId)->update('mkt_opportunities', [
                        'reopen_status'      => 'REJECTED',
                        'reopen_approved_by' => $gmId,
                        'reopen_approved_at' => date('Y-m-d H:i:s'),
                        'updated_by'         => $gmId,
                    ]);
                    $this->mkt_sys->logHistory(
                        'opportunity',
                        $oppId,
                        'reopen_rejected',
                        'reopen_status',
                        'PENDING',
                        'REJECTED',
                        ['weekly_plan_id' => $planId, 'plan_code' => $plan->plan_code],
                        $notes,
                        $gmId,
                        $oppId,
                        (int)$plan->prospect_id
                    );
                    $reopenNote = " Pengajuan Reopen Funnel HOLD ({$opp->opportunity_code}) ditolak (tetap berstatus HOLD).";
                }
            }
        }

        $this->mkt_sys->logHistory(
            'plan',
            $planId,
            'plan_' . strtolower($decision),
            'status',
            $oldStatus,
            $decision,
            ['plan_code' => $plan->plan_code, 'is_reopen_hold' => $isReopenHold ? 1 : 0],
            $notes,
            $gmId,
            $plan->opportunity_id ? (int)$plan->opportunity_id : null,
            (int)$plan->prospect_id
        );
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return ['status' => 'error', 'message' => 'Gagal memproses keputusan Weekly Plan.'];
        }
        return ['status' => 'success', 'message' => "Weekly Plan {$plan->plan_code} diubah ke status {$decision}.{$reopenNote}"];
    }

    /**
     * Spec D1 & H3: Perubahan tanggal atau PIC setelah Approved TIDAK memerlukan approval ulang,
     * namun WAJIB menyimpan nilai lama, nilai baru, pengguna, timestamp, dan alasan ke audit trail.
     */
    public function updateApprovedPlanDateOrPic(int $planId, string $newDate, int $newPicId, string $reason, int $userId): array
    {
        $plan = $this->db->get_where('mkt_weekly_plans', ['id' => $planId, 'deleted' => 0])->row();
        if (!$plan) {
            return ['status' => 'error', 'message' => 'Weekly Plan tidak ditemukan.'];
        }
        if ($plan->status !== 'Approved') {
            return ['status' => 'error', 'message' => 'Fitur ini khusus untuk Weekly Plan berstatus Approved.'];
        }
        $dt = $this->_parseValidDate($newDate);
        if (!$dt || $newPicId <= 0) {
            return ['status' => 'error', 'message' => 'Tanggal rencana baru (YYYY-MM-DD valid) dan PIC baru wajib diisi.'];
        }

        $changes = [];
        if ($plan->planned_date !== $newDate) {
            $changes['planned_date'] = ['old' => $plan->planned_date, 'new' => $newDate];
        }
        if ((int)$plan->pic_id !== $newPicId) {
            $changes['pic_id'] = ['old' => (int)$plan->pic_id, 'new' => $newPicId];
        }
        if (empty($changes)) {
            return ['status' => 'error', 'message' => 'Tidak ada perubahan tanggal atau PIC.'];
        }

        $this->db->where('id', $planId)->update('mkt_weekly_plans', [
            'planned_date'   => $newDate,
            'tahun'          => (int)$dt->format('o'),
            'minggu_ke'      => (int)$dt->format('W'),
            'week_start_date'=> (clone $dt)->modify('monday this week')->format('Y-m-d'),
            'week_end_date'  => (clone $dt)->modify('sunday this week')->format('Y-m-d'),
            'pic_id'         => $newPicId,
            'updated_by'     => $userId,
        ]);

        foreach ($changes as $field => $chg) {
            $this->mkt_sys->logHistory(
                'plan',
                $planId,
                'plan_edit_post_approval',
                $field,
                $chg['old'],
                $chg['new'],
                ['plan_code' => $plan->plan_code, 'status_preserved' => 'Approved'],
                $reason ?: 'Perubahan jadwal/PIC pasca-approval (tanpa approval ulang)',
                $userId,
                $plan->opportunity_id ? (int)$plan->opportunity_id : null,
                (int)$plan->prospect_id
            );
        }

        return ['status' => 'success', 'message' => "Tanggal/PIC Weekly Plan {$plan->plan_code} berhasil diperbarui tanpa approval ulang dan tercatat di audit trail."];
    }

    public function deleteWeeklyPlan(int $planId, int $userId, bool $isManager = false, string $reason = ''): array
    {
        $plan = $this->db->get_where('mkt_weekly_plans', ['id' => $planId, 'deleted' => 0])->row();
        if (!$plan) {
            return ['status' => 'error', 'message' => 'Weekly Plan tidak ditemukan atau sudah dihapus.'];
        }
        if ((int)$plan->marketing_id !== $userId && (int)$plan->created_by !== $userId && !$isManager) {
            return ['status' => 'error', 'message' => 'Anda tidak berhak menghapus Weekly Plan ini.'];
        }
        $hasAct = !empty($plan->realized_activity_id)
            || $this->db->where(['plan_id' => $planId, 'deleted' => 0])->count_all_results('mkt_daily_activities') > 0;
        if ($hasAct) {
            return ['status' => 'error', 'message' => "Weekly Plan {$plan->plan_code} sudah memiliki Daily Activity. Hapus Daily Activity terkait terlebih dahulu."];
        }

        $this->db->where('id', $planId)->update('mkt_weekly_plans', [
            'deleted'    => 1,
            'status'     => 'Cancelled',
            'updated_by' => $userId,
        ]);

        $this->mkt_sys->logHistory(
            'plan',
            $planId,
            'plan_deleted',
            'deleted',
            '0',
            '1',
            ['plan_code' => $plan->plan_code, 'prev_status' => $plan->status, 'planned_date' => $plan->planned_date],
            trim($reason) !== '' ? trim($reason) : 'Weekly Plan dihapus',
            $userId,
            $plan->opportunity_id ? (int)$plan->opportunity_id : null,
            (int)$plan->prospect_id
        );

        return ['status' => 'success', 'message' => "Weekly Plan {$plan->plan_code} berhasil dihapus."];
    }

    public function deleteDailyActivity(int $activityId, int $userId, bool $isManager = false, string $reason = ''): array
    {
        $act = $this->db->get_where('mkt_daily_activities', ['id' => $activityId, 'deleted' => 0])->row();
        if (!$act) {
            return ['status' => 'error', 'message' => 'Daily Activity tidak ditemukan atau sudah dihapus.'];
        }
        if ((int)$act->activity_owner_id !== $userId && (int)$act->created_by !== $userId && !$isManager) {
            return ['status' => 'error', 'message' => 'Anda tidak berhak menghapus Daily Activity ini.'];
        }
        if ($act->verification_status === 'Verified' && !$isManager) {
            return ['status' => 'error', 'message' => 'Daily Activity yang sudah Verified hanya dapat dihapus oleh GM / Manajemen.'];
        }

        $this->db->trans_start();
        $this->db->where('id', $activityId)->update('mkt_daily_activities', [
            'deleted'    => 1,
            'updated_by' => $userId,
        ]);
        if (!empty($act->plan_id)) {
            $this->db->where(['id' => (int)$act->plan_id, 'realized_activity_id' => $activityId])
                ->update('mkt_weekly_plans', ['realized_activity_id' => null, 'updated_by' => $userId]);
        }
        $this->mkt_sys->logHistory(
            'activity',
            $activityId,
            'activity_deleted',
            'deleted',
            '0',
            '1',
            ['activity_code' => $act->activity_code, 'prev_verification_status' => $act->verification_status, 'actual_date' => $act->actual_date],
            trim($reason) !== '' ? trim($reason) : 'Daily Activity dihapus',
            $userId,
            $act->opportunity_id ? (int)$act->opportunity_id : null,
            (int)$act->prospect_id
        );
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return ['status' => 'error', 'message' => 'Gagal menghapus Daily Activity.'];
        }
        return ['status' => 'success', 'message' => "Daily Activity {$act->activity_code} berhasil dihapus."];
    }

    public function getTransferRequests(?string $status = null): array
    {
        $this->db->select('
            t.*,
            o.opportunity_code, o.title AS opp_title, o.funnel_status,
            c.namacaloncustomer AS prospect_nama,
            p_old.nama AS previous_owner_nama,
            p_req.nama AS requested_owner_nama,
            p_app.nama AS approver_nama,
            wp.plan_code
        ')
            ->from('mkt_transfer_requests t')
            ->join('mkt_opportunities o', 'o.id = t.opportunity_id', 'left')
            ->join('calonpelanggan c', 'c.id = o.prospect_id', 'left')
            ->join('pengguna p_old', 'p_old.pengguna_id = t.previous_owner_id', 'left')
            ->join('pengguna p_req', 'p_req.pengguna_id = t.requested_owner_id', 'left')
            ->join('pengguna p_app', 'p_app.pengguna_id = t.approver_id', 'left')
            ->join('mkt_weekly_plans wp', 'wp.id = t.weekly_plan_id', 'left');
        if ($status) {
            $this->db->where('t.status', $status);
        }
        return $this->db->order_by('t.id', 'DESC')->get()->result_array();
    }

    public function decideTransferRequest(int $transferId, string $decision, ?string $effectiveDate, string $notes, int $gmId): array
    {
        if (!in_array($decision, ['Approved', 'Rejected'], true)) {
            return ['status' => 'error', 'message' => 'Keputusan transfer tidak valid.'];
        }
        $tr = $this->db->get_where('mkt_transfer_requests', ['id' => $transferId])->row();
        if (!$tr || $tr->status !== 'Pending') {
            return ['status' => 'error', 'message' => 'Transfer Request tidak ditemukan atau sudah diputuskan.'];
        }
        $eff = $effectiveDate ?: date('Y-m-d');
        $this->db->where('id', $transferId)->update('mkt_transfer_requests', [
            'status'         => $decision,
            'approver_id'    => $gmId,
            'approved_at'    => date('Y-m-d H:i:s'),
            'effective_date' => $decision === 'Approved' ? $eff : null,
            'decision_notes' => $notes,
        ]);

        $opp = $this->db->get_where('mkt_opportunities', ['id' => $tr->opportunity_id])->row();
        if ($decision === 'Approved' && $eff <= date('Y-m-d') && $opp) {
            $this->db->where('id', $opp->id)->update('mkt_opportunities', [
                'marketing_owner_id' => (int)$tr->requested_owner_id,
                'updated_by'         => $gmId,
            ]);
        }

        $this->mkt_sys->logHistory(
            'transfer',
            $transferId,
            'transfer_' . strtolower($decision),
            'marketing_owner_id',
            (int)$tr->previous_owner_id,
            (int)$tr->requested_owner_id,
            [
                'previous_owner_id'  => (int)$tr->previous_owner_id,
                'requested_owner_id' => (int)$tr->requested_owner_id,
                'approver_id'        => $gmId,
                'effective_date'     => $eff,
            ],
            $notes ?: $tr->reason,
            $gmId,
            (int)$tr->opportunity_id,
            $opp ? (int)$opp->prospect_id : null
        );

        return ['status' => 'success', 'message' => "Transfer Request #{$transferId} telah {$decision}" . ($decision === 'Approved' ? " (efektif {$eff})." : '.')];
    }

    // =========================================================================
    // D2. DAILY ACTIVITY & VERIFICATION WORKFLOW (PER-PRODUK)
    // =========================================================================

    public function getDailyActivities(array $filters = []): array
    {
        $this->db->select('
            a.*,
            wp.plan_code, wp.planned_date, wp.activity_type AS plan_activity_type,
            wp.produk_topik AS plan_produk_topik, wp.objective AS plan_objective,
            wp.expected_output AS plan_expected_output, wp.approval_notes AS plan_gm_notes,
            wp.status AS plan_status,
            c.namacaloncustomer AS prospect_nama,
            c.kodecaloncustomer AS prospect_code,
            prov.nama AS nama_provinsi,
            o.opportunity_code, o.title AS opp_title, o.funnel_status AS opp_funnel_status,
            po.nama AS activity_owner_nama,
            pm.nama AS marketing_assignment_nama,
            pf.nama AS followup_owner_nama,
            pv.nama AS verifier_nama,
            pic.namapic AS pic_master_nama
        ')
            ->from('mkt_daily_activities a')
            ->join('mkt_weekly_plans wp', 'wp.id = a.plan_id', 'left')
            ->join('calonpelanggan c', 'c.id = a.prospect_id', 'left')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('mkt_opportunities o', 'o.id = a.opportunity_id', 'left')
            ->join('pengguna po', 'po.pengguna_id = a.activity_owner_id', 'left')
            ->join('pengguna pm', 'pm.pengguna_id = a.marketing_assignment_id', 'left')
            ->join('pengguna pf', 'pf.pengguna_id = a.followup_owner_id', 'left')
            ->join('pengguna pv', 'pv.pengguna_id = a.verified_by', 'left')
            ->join('calonpelangganpic pic', 'pic.id = a.actual_pic_id', 'left')
            ->where('a.deleted', 0);

        if (!empty($filters['tahun'])) {
            $this->db->where('YEAR(a.actual_date)', (int)$filters['tahun']);
        }
        if (!empty($filters['bulan'])) {
            $this->db->where('MONTH(a.actual_date)', (int)$filters['bulan']);
        }
        if (!empty($filters['marketing_id'])) {
            $mIdsSql = implode(',', $this->_expandMarketingIds((int)$filters['marketing_id']));
            $this->db->where("(a.activity_owner_id IN ({$mIdsSql}) OR a.marketing_assignment_id IN ({$mIdsSql}))", null, false);
        }
        if (!empty($filters['verification_status'])) {
            $this->db->where('a.verification_status', $filters['verification_status']);
        }
        if (!empty($filters['execution_category'])) {
            $this->db->where('a.execution_category', $filters['execution_category']);
        }
        if (!empty($filters['opportunity_id'])) {
            $oid = (int)$filters['opportunity_id'];
            $this->db->where("(a.opportunity_id = {$oid} OR EXISTS (SELECT 1 FROM mkt_daily_activity_items ai WHERE ai.activity_id = a.id AND ai.opportunity_id = {$oid}))", null, false);
        }
        if (!empty($filters['prospect_id'])) {
            $this->db->where('a.prospect_id', (int)$filters['prospect_id']);
        }
        if (!empty($filters['provinsi'])) {
            $this->db->where('c.provinsi', (string)$filters['provinsi']);
        }
        if (!empty($filters['lead_status'])) {
            $ls = $this->db->escape(strtoupper((string)$filters['lead_status']));
            $this->db->where("(a.lead_status = {$ls} OR EXISTS (SELECT 1 FROM mkt_daily_activity_items ai WHERE ai.activity_id = a.id AND ai.funnel_status = {$ls}))", null, false);
        }

        $rows = $this->db->order_by('a.actual_date', 'DESC')->order_by('a.id', 'DESC')->get()->result_array();
        if (!empty($rows)) {
            $actIds = array_column($rows, 'id');
            $itemRows = $this->db->where_in('activity_id', $actIds)
                ->order_by('id', 'ASC')
                ->get('mkt_daily_activity_items')
                ->result_array();
            $itemMap = [];
            foreach ($itemRows as $ir) {
                $itemMap[(int)$ir['activity_id']][] = $ir;
            }
            foreach ($rows as &$r) {
                $r['items'] = $itemMap[(int)$r['id']] ?? [];
            }
            unset($r);
        }
        return $rows;
    }

    /**
     * Ambil konteks Prospect untuk form Weekly Plan & Daily Activity:
     * Info customer (kode & provinsi), PIC aktif, seluruh Opportunity per-produk (COOL/WARM/HOT/HOLD),
     * serta daftar Modality eksisting di customer tsb.
     */
    public function getProspectActivityContext(int $prospectId, ?int $currentUserId = null): array
    {
        $prospect = $this->db->select('c.id, c.kodecaloncustomer, c.namacaloncustomer, c.provinsi AS kode_provinsi, prov.nama AS nama_provinsi, k.nama AS nama_kota')
            ->from('calonpelanggan c')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('kota k', 'k.id = c.kota', 'left')
            ->where('c.id', $prospectId)
            ->get()->row_array();

        $pics = $this->db->select('id, namapic, jabatanpic, teleponpic, is_active')
            ->from('calonpelangganpic')
            ->where('idpic', $prospectId)
            ->where('deleted', 0)
            ->where('is_active', 1)
            ->order_by('namapic', 'ASC')
            ->get()->result_array();

        $myIds = $currentUserId ? $this->_expandMarketingIds($currentUserId) : [];
        $opps = $this->db->select('o.id, o.opportunity_code, o.id_barang, o.nama_produk, o.title, o.qty, o.uom, o.funnel_status, o.opportunity_value, o.closing_probability, o.expected_closing_month, o.marketing_owner_id, p.nama AS owner_nama')
            ->from('mkt_opportunities o')
            ->join('pengguna p', 'p.pengguna_id = o.marketing_owner_id', 'left')
            ->where('o.prospect_id', $prospectId)
            ->where('o.deleted', 0)
            ->where_in('o.funnel_status', ['COOL', 'WARM', 'HOT', 'HOLD'])
            ->order_by("FIELD(o.funnel_status, 'HOT', 'WARM', 'COOL', 'HOLD')", 'ASC', false)
            ->order_by('o.id', 'DESC')
            ->get()
            ->result_array();

        foreach ($opps as &$o) {
            if (empty($o['nama_produk'])) {
                $o['nama_produk'] = $o['title'];
            }
            $o['is_mine'] = empty($myIds) || in_array((int)$o['marketing_owner_id'], $myIds, true);
        }
        unset($o);

        $modalities = $this->db->select('pm.id, pm.kategori, mk.nama AS nama_kategori, pm.merk, pm.nama')
            ->from('pelanggananmodality pm')
            ->join('masterkategorimodality mk', 'mk.id = pm.kategori', 'left')
            ->where(['pm.id_pelanggan' => $prospectId, 'pm.deleted' => 0])
            ->order_by('pm.id', 'DESC')
            ->limit(30)
            ->get()->result_array();

        return [
            'prospect'      => $prospect,
            'pics'          => $pics,
            'opportunities' => $opps,
            'modalities'    => $modalities,
        ];
    }

    public function saveDailyActivity(array $data, int $userId, ?string $evidencePath = null): array
    {
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $existing = null;
        if ($id > 0) {
            $existing = $this->db->get_where('mkt_daily_activities', ['id' => $id, 'deleted' => 0])->row();
            if (!$existing) {
                return ['status' => 'error', 'message' => 'Daily Activity tidak ditemukan.'];
            }
            if ($existing->verification_status === 'Verified') {
                return ['status' => 'error', 'message' => 'Daily Activity yang sudah Verified tidak dapat diubah langsung.'];
            }
        }

        $planId          = !empty($data['plan_id']) ? (int)$data['plan_id'] : null;
        $prospectId      = (int)($data['prospect_id'] ?? 0);
        $actualDate      = trim((string)($data['actual_date'] ?? ''));
        $rescheduleDate  = trim((string)($data['reschedule_date'] ?? ''));
        $activityType    = trim((string)($data['activity_type'] ?? ''));
        $execCategory    = trim((string)($data['execution_category'] ?? ($planId ? 'Planned' : 'Unplanned')));
        $resultSummary   = trim((string)($data['result_summary'] ?? ''));
        $customerResp    = trim((string)($data['customer_response'] ?? ''));
        if ($resultSummary === '' && $customerResp !== '') {
            $resultSummary = $customerResp;
        }
        if ($customerResp === '' && $resultSummary !== '') {
            $customerResp = $resultSummary;
        }

        $validCats = ['Planned', 'Rescheduled', 'Replaced', 'Not Realized', 'Unplanned', 'Additional'];
        if (!in_array($execCategory, $validCats, true)) {
            $execCategory = $planId ? 'Planned' : 'Unplanned';
        }

        if ($execCategory === 'Rescheduled') {
            if ($rescheduleDate === '' || !$this->_parseValidDate($rescheduleDate)) {
                return ['status' => 'error', 'message' => 'Tanggal Reschedule (YYYY-MM-DD valid) wajib diisi jika status realisasi adalah Rescheduled.'];
            }
            if ($actualDate === '' || !$this->_parseValidDate($actualDate)) {
                $actualDate = date('Y-m-d');
            }
        }

        $isOnSchedule = 0;
        $plan = null;
        if ($planId) {
            $plan = $this->db->get_where('mkt_weekly_plans', ['id' => $planId, 'deleted' => 0])->row();
            if (!$plan || $plan->status !== 'Approved') {
                return ['status' => 'error', 'message' => 'Plan ID harus merujuk pada Weekly Plan berstatus Approved.'];
            }
            // Anti-double-counting hanya untuk realisasi non-Rescheduled/non-Not Realized
            if (!in_array($execCategory, ['Not Realized', 'Rescheduled'], true)) {
                $dupQ = $this->db->where('plan_id', $planId)
                    ->where('deleted', 0)
                    ->where('verification_status !=', 'Rejected')
                    ->where_not_in('execution_category', ['Not Realized', 'Rescheduled']);
                if ($id > 0) {
                    $dupQ->where('id !=', $id);
                }
                if ($dupQ->count_all_results('mkt_daily_activities') > 0) {
                    return ['status' => 'error', 'message' => "Weekly Plan {$plan->plan_code} sudah memiliki realisasi Daily Activity aktif."];
                }
            }
            if ($prospectId <= 0) {
                $prospectId = (int)$plan->prospect_id;
            }
            if ($activityType === '') {
                $activityType = (string)$plan->activity_type;
            }
            if (in_array($execCategory, ['Unplanned', 'Additional'], true)) {
                $execCategory = 'Planned';
            }
            $isOnSchedule = ($execCategory === 'Planned' && $actualDate === $plan->planned_date) ? 1 : 0;
        } else {
            if (!in_array($execCategory, ['Unplanned', 'Additional', 'Rescheduled'], true)) {
                $execCategory = 'Unplanned';
            }
        }

        if ($prospectId <= 0 || !$this->_parseValidDate($actualDate) || $activityType === '' || $resultSummary === '') {
            return ['status' => 'error', 'message' => 'Customer, Tanggal Aktual (valid), Rencana/Jenis Aktivitas, dan Hasil Respon Customer wajib diisi.'];
        }

        $activityOwnerId = !empty($data['activity_owner_id']) ? (int)$data['activity_owner_id'] : $userId;
        $followupOwnerId = !empty($data['followup_owner_id']) ? (int)$data['followup_owner_id'] : $activityOwnerId;
        $assignmentId    = !empty($data['marketing_assignment_id']) ? (int)$data['marketing_assignment_id'] : $activityOwnerId;

        // Output tags (multi-select)
        $outputArr = [];
        if (!empty($data['output_tags'])) {
            $rawOut = is_array($data['output_tags']) ? $data['output_tags'] : explode(',', (string)$data['output_tags']);
            foreach ($rawOut as $ot) {
                $ot = trim((string)$ot);
                if ($ot !== '') {
                    $outputArr[] = $ot;
                }
            }
        }
        $outputStr = implode(', ', array_values(array_unique($outputArr)));

        // Kompetitor & Lampiran Link GDrive
        $competitorName  = trim((string)($data['competitor_name'] ?? ''));
        $competitorValue = $this->_parseNumericMoney($data['competitor_value'] ?? 0);
        $gdriveLink      = trim((string)($data['gdrive_link'] ?? ''));
        if ($gdriveLink !== '' && !preg_match('#^https?://#i', $gdriveLink)) {
            $gdriveLink = 'https://' . $gdriveLink;
        }

        $probMaster = $this->mkt_sys->getProbabilityMaster();

        // Normalisasi & validasi multi-produk PER PRODUK (status, qty, nilai, prob, exp closing, lost reason)
        $rawItems = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];
        $barangIds = [];
        foreach ($rawItems as $ri) {
            if (!empty($ri['id_barang']) && (int)$ri['id_barang'] > 0) {
                $barangIds[] = (int)$ri['id_barang'];
            }
        }
        $barangMap = [];
        if (!empty($barangIds)) {
            $bRows = $this->db->select('b.id_barang, b.nama_barang, COALESCE(kb.nama_kategori, "Lainnya") AS nama_kategori, COALESCE(sb.nama_satuan, "unit") AS nama_satuan', false)
                ->from('barang b')
                ->join('kategori_barang kb', 'kb.id_kategori = b.id_kategori', 'left')
                ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
                ->where_in('b.id_barang', array_values(array_unique($barangIds)))
                ->get()
                ->result_array();
            foreach ($bRows as $br) {
                $barangMap[(int)$br['id_barang']] = $br;
            }
        }

        $cleanItems = [];
        foreach ($rawItems as $ri) {
            $oppId = !empty($ri['opportunity_id']) ? (int)$ri['opportunity_id'] : null;
            $bid   = !empty($ri['id_barang']) ? (int)$ri['id_barang'] : null;
            $name  = trim((string)($ri['nama_produk'] ?? ''));
            $uom   = trim((string)($ri['uom'] ?? ''));
            $kat   = 'Lainnya';

            if ($bid && isset($barangMap[$bid])) {
                if ($name === '') {
                    $name = (string)$barangMap[$bid]['nama_barang'];
                }
                if ($uom === '' || strtolower($uom) === 'unit') {
                    $uom = (string)$barangMap[$bid]['nama_satuan'];
                }
                $kat = (string)$barangMap[$bid]['nama_kategori'];
            }
            if ($name === '') {
                continue;
            }

            $st = Marketing_kpi_engine::normalizeFunnelStatus((string)($ri['funnel_status'] ?? ''));
            if ($execCategory !== 'Not Realized' && $st === null) {
                return ['status' => 'error', 'message' => "Status prospek lanjutan untuk produk \"{$name}\" wajib dipilih (COOL / WARM / HOT / HOLD / CLOSSING DEAL / LOSE)."];
            }

            // Cek konflik produk yang sama milik marketing lain di RS yang sama
            if ($st !== null) {
                $conflict = $this->findConflictingProductOpportunity($prospectId, $bid, $name, $activityOwnerId, $oppId);
                if ($conflict) {
                    return [
                        'status'  => 'error',
                        'message' => "Produk \"{$name}\" di customer ini sedang dimiliki {$conflict['owner_nama']} ({$conflict['funnel_status']}). Marketing berbeda di RS yang sama hanya boleh menggarap produk yang berbeda.",
                    ];
                }
                // Cegah bypass Reopen Funnel HOLD langsung di Daily Activity tanpa approval GM di Weekly Plan
                if ($execCategory !== 'Not Realized' && $st !== 'HOLD') {
                    $holdCheck = null;
                    if ($oppId) {
                        $holdCheck = $this->db->select('id, funnel_status')->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
                    }
                    if (!$holdCheck) {
                        $holdCheck = $this->_findOwnOpenProductOpportunity($prospectId, $bid, $name, $activityOwnerId);
                    }
                    if ($holdCheck && strtoupper((string)$holdCheck->funnel_status) === 'HOLD') {
                        return [
                            'status'  => 'error',
                            'message' => "Produk \"{$name}\" pada customer ini berstatus HOLD. Untuk membuka kembali funnel HOLD, ajukan melalui Weekly Plan → Sumber Perencanaan \"Reopen Funnel HOLD\" (isi alasan & tunggu approval GM).",
                        ];
                    }
                }
            }

            $qty = isset($ri['qty']) && $ri['qty'] !== '' && is_numeric($ri['qty']) ? max(0.0, round((float)$ri['qty'], 2)) : 1.0;
            if ($st !== 'CLOSED-LOST' && $qty <= 0) {
                $qty = 1.0;
            }
            $oppVal = $this->_parseNumericMoney($ri['opportunity_value'] ?? 0);

            // Probabilitas: default dari Master Konfigurasi, boleh di-override manual marketing (0-100)
            $rawProb = isset($ri['closing_probability']) && $ri['closing_probability'] !== '' ? $ri['closing_probability'] : null;
            if ($st === 'CLOSED-WON') {
                $prob = 100.0;
            } elseif ($st === 'CLOSED-LOST' || $st === 'HOLD') {
                $prob = 0.0;
            } elseif ($rawProb !== null && is_numeric($rawProb)) {
                $prob = max(0.0, min(100.0, round((float)$rawProb, 2)));
            } else {
                $prob = (float)($probMaster[$st] ?? 0.0);
            }

            $expMonth = trim((string)($ri['expected_closing_month'] ?? ''));
            if ($expMonth !== '' && !preg_match('/^\d{4}-\d{2}$/', $expMonth)) {
                $expMonth = '';
            }
            $lostCode = trim((string)($ri['lost_reason_code'] ?? ''));
            $lostDesc = trim((string)($ri['lost_description'] ?? ''));
            if ($st === 'CLOSED-LOST') {
                if ($lostCode === '') {
                    return ['status' => 'error', 'message' => "Alasan batal/LOSE wajib dipilih untuk produk \"{$name}\"."];
                }
                if (stripos($lostCode, 'LAINNYA') !== false && $lostDesc === '') {
                    return ['status' => 'error', 'message' => "Deskripsi alasan batal/LOSE (manual) wajib diisi untuk produk \"{$name}\"."];
                }
                if ($lostDesc === '') {
                    $lostDesc = $lostCode;
                }
            }

            $cleanItems[] = [
                'opportunity_id'         => $oppId,
                'id_barang'              => $bid,
                'nama_produk'            => $name,
                'kategori'               => $kat,
                'uom'                    => $uom !== '' ? $uom : 'unit',
                'qty'                    => $qty,
                'funnel_status'          => $st,
                'opportunity_value'      => $oppVal,
                'closing_probability'    => $prob,
                'expected_closing_month' => $expMonth !== '' ? $expMonth : null,
                'lost_reason_code'       => $st === 'CLOSED-LOST' ? $lostCode : null,
                'lost_description'       => $st === 'CLOSED-LOST' ? $lostDesc : null,
            ];
        }

        if ($execCategory !== 'Not Realized' && empty($cleanItems)) {
            return ['status' => 'error', 'message' => 'Minimal pilih 1 produk opportunity (atau kebutuhan baru) yang dilaporkan beserta status prospek lanjutannya.'];
        }

        // Tentukan summary lead_status tertinggi untuk kompatibilitas kolom header activity
        $priorityRank = ['CLOSED-WON' => 5, 'HOT' => 4, 'WARM' => 3, 'COOL' => 2, 'HOLD' => 1, 'CLOSED-LOST' => 0];
        $topStatus = null;
        $topRank   = -1;
        $firstExpMonth = null;
        foreach ($cleanItems as $ci) {
            $st = $ci['funnel_status'];
            if ($st !== null && ($priorityRank[$st] ?? -1) > $topRank) {
                $topRank   = $priorityRank[$st];
                $topStatus = $st;
            }
            if ($firstExpMonth === null && !empty($ci['expected_closing_month'])) {
                $firstExpMonth = $ci['expected_closing_month'];
            }
        }
        $leadStatusHeader = in_array($topStatus, ['COOL', 'WARM', 'HOT'], true) ? $topStatus : $topStatus;

        $produkTopik = !empty($cleanItems)
            ? Marketing_kpi_engine::summarizeActivityItems($cleanItems, 200)
            : trim((string)($data['produk_topik'] ?? ''));
        $firstIdBarang = (!empty($cleanItems) && !empty($cleanItems[0]['id_barang']))
            ? (int)$cleanItems[0]['id_barang']
            : null;
        $isActualContact = ($execCategory === 'Not Realized') ? 0 : (isset($data['is_actual_contact']) ? (int)(bool)$data['is_actual_contact'] : 1);

        $this->db->trans_start();

        // Integrasi langsung Tambah Modality -> pelanggananmodality
        $addedModId    = $existing ? ($existing->added_modality_id ? (int)$existing->added_modality_id : null) : null;
        $addedModLabel = $existing ? (string)($existing->added_modality_label ?? '') : '';
        $modKat  = (int)($data['mod_kategori'] ?? 0);
        $modMerk = trim((string)($data['mod_merk'] ?? ''));
        $modNama = trim((string)($data['mod_nama'] ?? ''));
        if ($modKat > 0 && ($modMerk !== '' || $modNama !== '')) {
            $modRes = $this->mkt_sys->addCustomerModality($prospectId, $modKat, $modMerk, $modNama, $userId);
            if ($modRes) {
                $addedModId    = $modRes['id'];
                $addedModLabel = $modRes['label'];
            }
        }

        $payload = [
            'plan_id'                 => $planId,
            'prospect_id'             => $prospectId,
            'opportunity_id'          => null,
            'marketing_assignment_id' => $assignmentId,
            'activity_owner_id'       => $activityOwnerId,
            'followup_owner_id'       => $followupOwnerId,
            'actual_date'             => $actualDate,
            'reschedule_date'         => $execCategory === 'Rescheduled' ? $rescheduleDate : null,
            'actual_time'             => !empty($data['actual_time']) ? $data['actual_time'] : null,
            'actual_pic_id'           => !empty($data['actual_pic_id']) ? (int)$data['actual_pic_id'] : null,
            'actual_pic_name'         => trim((string)($data['actual_pic_name'] ?? '')),
            'activity_type'           => $activityType,
            'execution_category'      => $execCategory,
            'is_on_schedule'          => $isOnSchedule,
            'is_actual_contact'       => $isActualContact,
            'id_barang'               => $firstIdBarang,
            'produk_topik'            => $produkTopik,
            'lead_status'             => $leadStatusHeader,
            'result_summary'          => $resultSummary,
            'customer_response'       => $customerResp,
            'output_tags'             => $outputStr !== '' ? $outputStr : null,
            'next_action'             => trim((string)($data['next_action'] ?? '')),
            'next_followup_date'      => !empty($data['next_followup_date']) ? $data['next_followup_date'] : ($execCategory === 'Rescheduled' ? $rescheduleDate : null),
            'competitor_name'         => $competitorName !== '' ? $competitorName : null,
            'competitor_value'        => $competitorValue > 0 ? $competitorValue : null,
            'gdrive_link'             => $gdriveLink !== '' ? $gdriveLink : null,
            'added_modality_id'       => $addedModId,
            'added_modality_label'    => $addedModLabel !== '' ? $addedModLabel : null,
            'expected_closing_month'  => $firstExpMonth,
            'evidence_notes'          => trim((string)($data['evidence_notes'] ?? '')),
            'verification_status'     => 'Submitted',
            'updated_by'              => $userId,
        ];
        if ($evidencePath !== null) {
            $payload['evidence_path'] = $evidencePath;
        }

        if ($id > 0) {
            $this->db->where('id', $id)->update('mkt_daily_activities', $payload);
            $actId   = $id;
            $actCode = $existing->activity_code;
        } else {
            $payload['activity_code'] = $this->_tempCode('ACT');
            $payload['created_by']    = $userId;
            $this->db->insert('mkt_daily_activities', $payload);
            $actId   = (int)$this->db->insert_id();
            $actCode = $this->_finalizeCode('mkt_daily_activities', 'activity_code', $actId, 'ACT');
        }

        // Auto-sync setiap produk ke mkt_opportunities (1 produk = 1 opportunity) + simpan mkt_daily_activity_items
        $custRow = $this->db->where(['idcalonpelanggan' => $prospectId, 'deleted' => 0])
            ->order_by('id', 'DESC')->limit(1)->get('pelangganan')->row();

        $primaryOppId = null;
        $syncNotes = [];
        $itemBatch = [];

        foreach ($cleanItems as $ci) {
            $st      = $ci['funnel_status'];
            $oppId   = $ci['opportunity_id'];
            $oppRow  = null;
            if ($oppId) {
                $oppRow = $this->db->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
                if ($oppRow && strtoupper((string)$oppRow->funnel_status) === 'CLOSED-LOST') {
                    // CLOSED-LOST bersifat final dan tidak boleh di-reopen; lepas link agar membuat opportunity baru jika ada kebutuhan lagi
                    $oppRow = null;
                    $oppId  = null;
                }
            }
            if (!$oppRow) {
                $oppRow = $this->_findOwnOpenProductOpportunity($prospectId, $ci['id_barang'], $ci['nama_produk'], $activityOwnerId);
                if ($oppRow) {
                    $oppId = (int)$oppRow->id;
                }
            }

            $prevStatus   = $oppRow ? strtoupper((string)$oppRow->funnel_status) : null;
            $expMonth     = $ci['expected_closing_month'] ?: ($oppRow && !empty($oppRow->expected_closing_month) ? $oppRow->expected_closing_month : date('Y-m', strtotime($actualDate)));
            $expDate      = date('Y-m-t', strtotime($expMonth . '-01'));
            $effectiveVal = $ci['opportunity_value'];

            if ($execCategory !== 'Not Realized' && $st !== null) {
                if (!$oppRow) {
                    // Buat per-product opportunity baru (COOL / WARM / HOT / HOLD / WON / LOST)
                    $insOpp = [
                        'opportunity_code'       => $this->_tempCode('OP'),
                        'prospect_id'            => $prospectId,
                        'customer_id'            => $custRow ? (int)$custRow->id : null,
                        'pic_id'                 => $payload['actual_pic_id'],
                        'marketing_owner_id'     => $activityOwnerId,
                        'id_barang'              => $ci['id_barang'],
                        'nama_produk'            => $ci['nama_produk'],
                        'title'                  => $ci['nama_produk'],
                        'qty'                    => $ci['qty'],
                        'uom'                    => $ci['uom'],
                        'funnel_status'          => $st,
                        'closing_probability'    => $ci['closing_probability'],
                        'opportunity_value'      => $ci['opportunity_value'],
                        'expected_closing_date'  => $expDate,
                        'expected_closing_month' => $expMonth,
                        'next_action'            => $payload['next_action'],
                        'next_followup_date'     => $payload['next_followup_date'],
                        'last_actual_contact_date'=> $isActualContact ? $actualDate : null,
                        'competitor_name'        => $payload['competitor_name'],
                        'competitor_value'       => $payload['competitor_value'],
                        'last_output'            => $payload['output_tags'],
                        'last_gdrive_link'       => $payload['gdrive_link'],
                        'notes'                  => "Otomatis dari Daily Activity {$actCode}",
                        'created_by'             => $userId,
                        'updated_by'             => $userId,
                    ];
                    if ($st === 'CLOSED-LOST') {
                        $insOpp['lost_date']        = $actualDate;
                        $insOpp['lost_reason_code'] = $ci['lost_reason_code'];
                        $insOpp['lost_description'] = $ci['lost_description'];
                        $insOpp['loss_reason']      = trim($ci['lost_reason_code'] . ($ci['lost_description'] && $ci['lost_description'] !== $ci['lost_reason_code'] ? ' — ' . $ci['lost_description'] : ''));
                        $insOpp['lost_value']       = $ci['opportunity_value'];
                    } elseif ($st === 'CLOSED-WON') {
                        $insOpp['closing_validation_status'] = 'PENDING';
                        $insOpp['closing_submitted_by']      = $userId;
                        $insOpp['closing_submitted_at']      = date('Y-m-d H:i:s');
                        $insOpp['closing_date']              = $actualDate;
                        $insOpp['closing_validated_value']   = $ci['opportunity_value'];
                    }

                    $this->db->insert('mkt_opportunities', $insOpp);
                    $oppId   = (int)$this->db->insert_id();
                    $oppCode = $this->_finalizeCode('mkt_opportunities', 'opportunity_code', $oppId, 'OP');
                    $this->_syncSingleProductLine($oppId, $ci, $actId, $actCode, $actualDate, $expDate, $userId);

                    $this->mkt_sys->logHistory(
                        'opportunity',
                        $oppId,
                        'opportunity_created',
                        'funnel_status',
                        null,
                        $st,
                        ['opportunity_code' => $oppCode, 'produk' => $ci['nama_produk'], 'value' => $ci['opportunity_value'], 'probability' => $ci['closing_probability'], 'source_activity' => $actCode],
                        "Dibuat otomatis dari Daily Activity {$actCode}",
                        $userId,
                        $oppId,
                        $prospectId
                    );
                    $this->mkt_sys->recordForecastSnapshot($oppId, 'created_from_daily_activity', $userId);
                    $syncNotes[] = "{$ci['nama_produk']} ({$st})";
                } elseif (!($oppRow->funnel_status === 'CLOSED-WON' && $oppRow->closing_validation_status === 'VALIDATED')) {
                    $oldVal       = (float)$oppRow->opportunity_value;
                    $newVal       = $ci['opportunity_value'] > 0 ? $ci['opportunity_value'] : $oldVal;
                    $effectiveVal = $newVal;
                    $updOpp    = [
                        'id_barang'              => $ci['id_barang'] ?? $oppRow->id_barang,
                        'nama_produk'            => $ci['nama_produk'],
                        'title'                  => $ci['nama_produk'],
                        'qty'                    => $ci['qty'],
                        'uom'                    => $ci['uom'],
                        'funnel_status'          => $st,
                        'closing_probability'    => $ci['closing_probability'],
                        'opportunity_value'      => $newVal,
                        'expected_closing_date'  => $expDate,
                        'expected_closing_month' => $expMonth,
                        'updated_by'             => $userId,
                    ];
                    if ($isActualContact && (empty($oppRow->last_actual_contact_date) || $actualDate >= $oppRow->last_actual_contact_date)) {
                        $updOpp['last_actual_contact_date'] = $actualDate;
                    }
                    if (!empty($payload['next_action'])) {
                        $updOpp['next_action'] = $payload['next_action'];
                    }
                    if (!empty($payload['next_followup_date'])) {
                        $updOpp['next_followup_date'] = $payload['next_followup_date'];
                    }
                    if (!empty($payload['competitor_name'])) {
                        $updOpp['competitor_name']  = $payload['competitor_name'];
                        $updOpp['competitor_value'] = $payload['competitor_value'];
                    }
                    if (!empty($payload['output_tags'])) {
                        $updOpp['last_output'] = $payload['output_tags'];
                    }
                    if (!empty($payload['gdrive_link'])) {
                        $updOpp['last_gdrive_link'] = $payload['gdrive_link'];
                    }
                    if ($st === 'CLOSED-LOST') {
                        // Simpan nilai saat dinyatakan LOST (tidak pernah hapus record!)
                        $updOpp['lost_date']        = $actualDate;
                        $updOpp['lost_reason_code'] = $ci['lost_reason_code'];
                        $updOpp['lost_description'] = $ci['lost_description'];
                        $updOpp['loss_reason']      = trim($ci['lost_reason_code'] . ($ci['lost_description'] && $ci['lost_description'] !== $ci['lost_reason_code'] ? ' — ' . $ci['lost_description'] : ''));
                        $updOpp['lost_value']       = $newVal > 0 ? $newVal : $oldVal;
                    } elseif ($st === 'CLOSED-WON') {
                        $updOpp['closing_validation_status'] = 'PENDING';
                        $updOpp['closing_submitted_by']      = $userId;
                        $updOpp['closing_submitted_at']      = date('Y-m-d H:i:s');
                        $updOpp['closing_date']              = $actualDate;
                        $updOpp['closing_validated_value']   = $newVal;
                    }

                    $this->db->where('id', $oppId)->update('mkt_opportunities', $updOpp);
                    $this->_syncSingleProductLine($oppId, array_merge($ci, ['opportunity_value' => $newVal]), $actId, $actCode, $actualDate, $expDate, $userId);

                    if ($prevStatus !== $st) {
                        $this->mkt_sys->logHistory(
                            'opportunity',
                            $oppId,
                            'funnel_change',
                            'funnel_status',
                            $prevStatus,
                            $st,
                            ['old_probability' => (float)$oppRow->closing_probability, 'new_probability' => $ci['closing_probability'], 'produk' => $ci['nama_produk'], 'lost_reason' => $ci['lost_reason_code'], 'source_activity' => $actCode],
                            $st === 'CLOSED-LOST' ? ($updOpp['loss_reason'] ?? '') : "Update status dari Daily Activity {$actCode}",
                            $userId,
                            $oppId,
                            $prospectId
                        );
                    }
                    if (abs($newVal - $oldVal) > 0.01) {
                        $this->mkt_sys->logHistory(
                            'opportunity',
                            $oppId,
                            'value_change',
                            'opportunity_value',
                            $oldVal,
                            $newVal,
                            ['produk' => $ci['nama_produk'], 'source_activity' => $actCode],
                            "Perubahan nilai opportunity dari Daily Activity {$actCode}",
                            $userId,
                            $oppId,
                            $prospectId
                        );
                    }
                    $this->mkt_sys->recordForecastSnapshot($oppId, "daily_activity_{$prevStatus}_to_{$st}", $userId);
                    $syncNotes[] = "{$ci['nama_produk']} (" . ($prevStatus ? "{$prevStatus}→" : '') . "{$st})";
                }
            }

            if ($primaryOppId === null && $oppId) {
                $primaryOppId = $oppId;
            }

            $itemBatch[] = [
                'activity_id'            => $actId,
                'opportunity_id'         => $oppId,
                'id_barang'              => $ci['id_barang'],
                'nama_produk'            => $ci['nama_produk'],
                'uom'                    => $ci['uom'],
                'qty'                    => $ci['qty'],
                'prev_funnel_status'     => $prevStatus,
                'funnel_status'          => $st,
                'opportunity_value'      => $effectiveVal,
                'closing_probability'    => $ci['closing_probability'],
                'expected_closing_month' => $expMonth,
                'lost_reason_code'       => $ci['lost_reason_code'],
                'lost_description'       => $ci['lost_description'],
            ];
        }

        if ($primaryOppId) {
            $this->db->where('id', $actId)->update('mkt_daily_activities', ['opportunity_id' => $primaryOppId]);
        }

        if ($this->db->table_exists('mkt_daily_activity_items')) {
            $this->db->where('activity_id', $actId)->delete('mkt_daily_activity_items');
            if (!empty($itemBatch)) {
                $this->db->insert_batch('mkt_daily_activity_items', $itemBatch);
            }
        }

        $this->mkt_sys->logHistory(
            'activity',
            $actId,
            'activity_submitted',
            'verification_status',
            null,
            'Submitted',
            ['activity_code' => $actCode, 'plan_id' => $planId, 'execution_category' => $execCategory, 'items' => count($itemBatch), 'output' => $outputStr],
            null,
            $userId,
            $primaryOppId,
            $prospectId
        );

        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            return ['status' => 'error', 'message' => 'Gagal menyimpan Daily Activity karena gangguan transaksi database.'];
        }

        $syncSummary = !empty($syncNotes) ? (' Tersinkron ke Funnel & Pipeline: ' . implode(', ', $syncNotes) . '.') : '';
        $modSummary  = ($addedModLabel !== '' && $modKat > 0) ? " Modality \"{$addedModLabel}\" ditambahkan ke Master Customer." : '';
        return [
            'status'         => 'success',
            'message'        => "Daily Activity {$actCode} berhasil disimpan (menunggu verifikasi GM).{$syncSummary}{$modSummary}",
            'activity_id'    => $actId,
            'opportunity_id' => $primaryOppId,
        ];
    }

    /**
     * Sinkronkan 1 baris produk pada mkt_opportunity_lines agar Demand Forecast & Detail Opportunity tetap selaras.
     */
    private function _syncSingleProductLine(int $oppId, array $item, int $actId, string $actCode, string $actualDate, string $expDate, int $userId): void
    {
        $qty = max(0.01, (float)$item['qty']);
        $val = max(0.0, (float)$item['opportunity_value']);
        $unitPrice = $qty > 0 ? round($val / $qty, 2) : 0.0;
        $existing = $this->db->where(['opportunity_id' => $oppId, 'deleted' => 0])
            ->order_by('id', 'ASC')->limit(1)->get('mkt_opportunity_lines')->row();

        $lineData = [
            'opportunity_id'          => $oppId,
            'id_barang'               => $item['id_barang'],
            'nama_produk'             => $item['nama_produk'],
            'kategori'                => $item['kategori'] ?? 'Lainnya',
            'uom'                     => $item['uom'] ?? 'unit',
            'rencana_qty'             => $qty,
            'est_unit_price'          => $unitPrice,
            'est_total_value'         => $val,
            'status_kebutuhan'        => ($item['funnel_status'] === 'CLOSED-LOST') ? 'Dibatalkan' : (($item['funnel_status'] === 'CLOSED-WON') ? 'Terkonfirmasi' : 'Terkonfirmasi Parsial'),
            'target_order_date'       => $expDate,
            'target_order_month'      => substr($expDate, 0, 7),
            'expected_delivery_date'  => $expDate,
            'expected_delivery_month' => substr($expDate, 0, 7),
            'last_confirmation_date'  => $actualDate,
            'last_activity_id'        => $actId,
            'updated_by'              => $userId,
        ];
        if ($existing) {
            $this->db->where('id', (int)$existing->id)->update('mkt_opportunity_lines', $lineData);
        } else {
            $lineData['created_by'] = $userId;
            $this->db->insert('mkt_opportunity_lines', $lineData);
        }
    }

    public function verifyDailyActivity(int $activityId, string $decision, string $notes, int $verifierId): array
    {
        if (!in_array($decision, ['Verified', 'Revision Required', 'Rejected'], true)) {
            return ['status' => 'error', 'message' => 'Status verifikasi tidak valid.'];
        }
        $act = $this->db->get_where('mkt_daily_activities', ['id' => $activityId, 'deleted' => 0])->row();
        if (!$act) {
            return ['status' => 'error', 'message' => 'Daily Activity tidak ditemukan.'];
        }
        $oldStatus = $act->verification_status;

        $this->db->where('id', $activityId)->update('mkt_daily_activities', [
            'verification_status' => $decision,
            'verified_by'         => $verifierId,
            'verified_at'         => date('Y-m-d H:i:s'),
            'verification_notes'  => $notes,
            'updated_by'          => $verifierId,
        ]);

        // Jika Verified: tandai Plan ID terealisasi (hanya bila bukan Rescheduled/Not Realized) & perbarui kontak aktual semua opp terkait
        if ($decision === 'Verified') {
            if (!empty($act->plan_id) && in_array($act->execution_category, ['Planned', 'Replaced'], true)) {
                $this->db->where('id', (int)$act->plan_id)->update('mkt_weekly_plans', [
                    'realized_activity_id' => $activityId,
                ]);
            }
            if ((int)$act->is_actual_contact === 1 && $act->execution_category !== 'Not Realized') {
                $oppIds = [];
                if (!empty($act->opportunity_id)) {
                    $oppIds[] = (int)$act->opportunity_id;
                }
                if ($this->db->table_exists('mkt_daily_activity_items')) {
                    $aiOpps = $this->db->select('DISTINCT opportunity_id', false)
                        ->where('activity_id', $activityId)
                        ->where('opportunity_id IS NOT NULL', null, false)
                        ->get('mkt_daily_activity_items')->result_array();
                    foreach ($aiOpps as $ao) {
                        $oppIds[] = (int)$ao['opportunity_id'];
                    }
                }
                foreach (array_values(array_unique(array_filter($oppIds))) as $oid) {
                    $opp = $this->db->get_where('mkt_opportunities', ['id' => $oid])->row();
                    if ($opp) {
                        $updateOpp = [];
                        if (empty($opp->last_actual_contact_date) || $act->actual_date >= $opp->last_actual_contact_date) {
                            $updateOpp['last_actual_contact_date'] = $act->actual_date;
                        }
                        if (!empty($act->next_action)) {
                            $updateOpp['next_action'] = $act->next_action;
                        }
                        if (!empty($act->next_followup_date)) {
                            $updateOpp['next_followup_date'] = $act->next_followup_date;
                        }
                        if (!empty($updateOpp)) {
                            $this->db->where('id', $opp->id)->update('mkt_opportunities', $updateOpp);
                        }
                    }
                }
            }
        } elseif (!empty($act->plan_id)) {
            $this->db->where('id', (int)$act->plan_id)
                ->where('realized_activity_id', $activityId)
                ->update('mkt_weekly_plans', ['realized_activity_id' => null]);
        }

        $this->mkt_sys->logHistory(
            'activity',
            $activityId,
            'activity_' . strtolower(str_replace(' ', '_', $decision)),
            'verification_status',
            $oldStatus,
            $decision,
            ['activity_code' => $act->activity_code, 'execution_category' => $act->execution_category],
            $notes,
            $verifierId,
            $act->opportunity_id ? (int)$act->opportunity_id : null,
            (int)$act->prospect_id
        );

        return ['status' => 'success', 'message' => "Daily Activity {$act->activity_code} diubah ke status {$decision}."];
    }

    // =========================================================================
    // D3, D4, D6, L: OPPORTUNITY, FUNNEL, ORDER LINES, QUOTATION & CLOSING
    // =========================================================================

    public function getOpportunities(array $filters = []): array
    {
        $this->applyDueTransfers();

        $this->db->select('
            o.*,
            c.namacaloncustomer AS prospect_nama,
            c.kodecaloncustomer AS prospect_code,
            prov.nama AS nama_provinsi,
            k.nama AS nama_kota,
            pel.kodecustomer AS customer_code,
            pic.namapic AS pic_nama,
            pic.jabatanpic AS pic_jabatan,
            p.nama AS owner_nama,
            (SELECT COUNT(*) FROM mkt_opportunity_lines l WHERE l.opportunity_id = o.id AND l.deleted = 0) AS line_count,
            (SELECT COALESCE(SUM(l.rencana_qty), 0) FROM mkt_opportunity_lines l WHERE l.opportunity_id = o.id AND l.deleted = 0) AS total_rencana_qty,
            (SELECT a.actual_date FROM mkt_daily_activities a WHERE a.deleted = 0 AND (a.opportunity_id = o.id OR EXISTS (SELECT 1 FROM mkt_daily_activity_items ai WHERE ai.activity_id = a.id AND ai.opportunity_id = o.id)) ORDER BY a.actual_date DESC, a.id DESC LIMIT 1) AS last_activity_date,
            (SELECT a.result_summary FROM mkt_daily_activities a WHERE a.deleted = 0 AND (a.opportunity_id = o.id OR EXISTS (SELECT 1 FROM mkt_daily_activity_items ai WHERE ai.activity_id = a.id AND ai.opportunity_id = o.id)) ORDER BY a.actual_date DESC, a.id DESC LIMIT 1) AS last_activity_summary
        ', false)
            ->from('mkt_opportunities o')
            ->join('calonpelanggan c', 'c.id = o.prospect_id', 'left')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('kota k', 'k.id = c.kota', 'left')
            ->join('pelangganan pel', 'pel.id = o.customer_id', 'left')
            ->join('calonpelangganpic pic', 'pic.id = o.pic_id', 'left')
            ->join('pengguna p', 'p.pengguna_id = o.marketing_owner_id', 'left')
            ->where('o.deleted', 0);

        if (!empty($filters['marketing_id'])) {
            $this->db->where_in('o.marketing_owner_id', $this->_expandMarketingIds((int)$filters['marketing_id']));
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
        if (!empty($filters['search'])) {
            $kw = trim((string)$filters['search']);
            $this->db->group_start()
                ->like('c.namacaloncustomer', $kw)
                ->or_like('o.opportunity_code', $kw)
                ->or_like('o.nama_produk', $kw)
                ->or_like('o.title', $kw)
                ->or_like('prov.nama', $kw)
                ->or_like('p.nama', $kw)
                ->group_end();
        }
        if (!empty($filters['funnel_status']) && $filters['funnel_status'] !== 'ALL') {
            if ($filters['funnel_status'] === 'ACTIVE') {
                $this->db->where_in('o.funnel_status', Marketing_kpi_engine::ACTIVE_FUNNEL_STATUSES);
            } elseif ($filters['funnel_status'] === 'PIPELINE') {
                $this->db->where_in('o.funnel_status', Marketing_kpi_engine::PIPELINE_STATUSES);
            } elseif ($filters['funnel_status'] === 'OPEN') {
                $this->db->where_in('o.funnel_status', Marketing_kpi_engine::OPEN_FUNNEL_STATUSES);
            } elseif ($filters['funnel_status'] === 'NEXT_ACTION') {
                $this->db->where_in('o.funnel_status', Marketing_kpi_engine::OPEN_FUNNEL_STATUSES);
                $this->db->where("TRIM(COALESCE(o.next_action, '')) <> ''", null, false);
            } elseif ($filters['funnel_status'] !== 'STAGNAN') {
                $this->db->where('o.funnel_status', $filters['funnel_status']);
            }
        }
        if (!empty($filters['closing_month'])) {
            $this->db->where('o.expected_closing_month', $filters['closing_month']);
        }
        if (!empty($filters['tahun'])) {
            $this->db->where('LEFT(o.expected_closing_month, 4) =', (string)(int)$filters['tahun']);
        }
        if (!empty($filters['closing_validation_status'])) {
            $this->db->where('o.closing_validation_status', $filters['closing_validation_status']);
        }
        if (!empty($filters['kategori']) || !empty($filters['brand']) || !empty($filters['id_barang'])) {
            if (!empty($filters['id_barang'])) {
                $bid = (int)$filters['id_barang'];
                $this->db->where("(o.id_barang = {$bid} OR EXISTS (SELECT 1 FROM mkt_opportunity_lines lf WHERE lf.opportunity_id = o.id AND lf.deleted = 0 AND lf.id_barang = {$bid}))", null, false);
            }
            if (!empty($filters['kategori']) || !empty($filters['brand'])) {
                $subConds = ['lf.opportunity_id = o.id', 'lf.deleted = 0'];
                if (!empty($filters['kategori'])) {
                    $subConds[] = 'lf.kategori = ' . $this->db->escape((string)$filters['kategori']);
                }
                if (!empty($filters['brand'])) {
                    $subConds[] = 'lf.brand = ' . $this->db->escape((string)$filters['brand']);
                }
                $this->db->where('EXISTS (SELECT 1 FROM mkt_opportunity_lines lf WHERE ' . implode(' AND ', $subConds) . ')', null, false);
            }
        }

        $rows = $this->db->order_by('o.id', 'DESC')->get()->result_array();
        $threshold = (int)$this->mkt_sys->getConfigValue('overdue_days_threshold', 30);
        $today = date('Y-m-d');

        // Kumpulkan id_barang untuk cek Stock Readiness (SELURUH GUDANG aktif!)
        $barangIds = [];
        foreach ($rows as $r) {
            if (!empty($r['id_barang'])) {
                $barangIds[] = (int)$r['id_barang'];
            }
        }
        $stockInfo = !empty($barangIds) ? $this->mkt_sys->getStockReadinessMap($barangIds, false) : ['items' => []];

        $out = [];
        foreach ($rows as $r) {
            if (empty($r['nama_produk'])) {
                $r['nama_produk'] = $r['title'];
            }
            $needQty = (float)($r['qty'] > 0 ? $r['qty'] : ($r['total_rencana_qty'] > 0 ? $r['total_rencana_qty'] : 1));
            $r['qty'] = $needQty;
            $r['pipeline_status'] = Marketing_kpi_engine::resolvePipelineStatus((string)$r['funnel_status']);

            $bid = !empty($r['id_barang']) ? (int)$r['id_barang'] : null;
            $availStock = ($bid && isset($stockInfo['items'][$bid])) ? (float)$stockInfo['items'][$bid]['available_stock'] : ($bid ? 0.0 : null);
            $r['stock_readiness'] = Marketing_kpi_engine::evaluateStockReadiness($needQty, $availStock);

            $ov = Marketing_kpi_engine::evaluateFollowupOverdue(
                $r['last_actual_contact_date'] ?: ($r['last_activity_date'] ?: null),
                $r['created_at'] ?: null,
                (string)$r['funnel_status'],
                $today,
                $threshold,
                Marketing_kpi_engine::OPEN_FUNNEL_STATUSES
            );
            $r['is_overdue']         = $ov['is_overdue'];
            $r['is_stagnan']         = $ov['is_overdue'];
            $r['days_since_contact'] = $ov['days_since_contact'];
            $r['weighted_value']     = round((float)$r['opportunity_value'] * ((float)$r['closing_probability'] / 100.0), 2);

            if (($filters['funnel_status'] ?? '') === 'STAGNAN' && !$r['is_stagnan']) {
                continue;
            }
            $out[] = $r;
        }
        return $out;
    }

    /**
     * Tab 4 Google Sheet: Data Funnel (Riwayat Aktivitas Marketing per RS & per Produk) + info transfer.
     */
    public function getFunnelHistoryRows(array $filters = []): array
    {
        $activities = $this->getDailyActivities($filters);
        $stockCache = [];
        $allBarangIds = [];
        foreach ($activities as $a) {
            foreach (($a['items'] ?? []) as $it) {
                if (!empty($it['id_barang'])) {
                    $allBarangIds[] = (int)$it['id_barang'];
                }
            }
        }
        if (!empty($allBarangIds)) {
            $stockCache = $this->mkt_sys->getStockReadinessMap($allBarangIds, false)['items'] ?? [];
        }

        // Ambil current owner & status dari opportunity agar tombol Transfer GM selalu akurat
        $oppIds = [];
        foreach ($activities as $a) {
            if (!empty($a['opportunity_id'])) $oppIds[] = (int)$a['opportunity_id'];
            foreach (($a['items'] ?? []) as $it) {
                if (!empty($it['opportunity_id'])) $oppIds[] = (int)$it['opportunity_id'];
            }
        }
        $oppMap = [];
        if (!empty($oppIds)) {
            $oRows = $this->db->select('o.id, o.opportunity_code, o.marketing_owner_id, o.funnel_status, p.nama AS owner_nama')
                ->from('mkt_opportunities o')
                ->join('pengguna p', 'p.pengguna_id = o.marketing_owner_id', 'left')
                ->where_in('o.id', array_values(array_unique($oppIds)))
                ->get()->result_array();
            foreach ($oRows as $or) {
                $oppMap[(int)$or['id']] = $or;
            }
        }

        foreach ($activities as &$a) {
            foreach ($a['items'] as &$it) {
                $oid = !empty($it['opportunity_id']) ? (int)$it['opportunity_id'] : null;
                $it['current_owner_id']   = ($oid && isset($oppMap[$oid])) ? (int)$oppMap[$oid]['marketing_owner_id'] : (int)$a['activity_owner_id'];
                $it['current_owner_nama'] = ($oid && isset($oppMap[$oid])) ? (string)$oppMap[$oid]['owner_nama'] : (string)$a['activity_owner_nama'];
                $it['current_opp_status'] = ($oid && isset($oppMap[$oid])) ? (string)$oppMap[$oid]['funnel_status'] : (string)$it['funnel_status'];
                $it['opportunity_code']   = ($oid && isset($oppMap[$oid])) ? (string)$oppMap[$oid]['opportunity_code'] : '';
                $bid = !empty($it['id_barang']) ? (int)$it['id_barang'] : null;
                $avail = ($bid && isset($stockCache[$bid])) ? (float)$stockCache[$bid]['available_stock'] : ($bid ? 0.0 : null);
                $it['stock_readiness'] = Marketing_kpi_engine::evaluateStockReadiness((float)$it['qty'], $avail);
            }
            unset($it);
        }
        unset($a);
        return $activities;
    }

    /**
     * Transfer langsung oleh GM / PIC Pelaporan di Data Funnel:
     * Memindahkan kepemilikan 1 atau beberapa Opportunity ke marketing baru TANPA menghapus/mengganggu histori lama.
     */
    public function directTransferOpportunities(array $oppIds, int $newOwnerId, string $reason, ?string $effectiveDate, int $gmId): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $oppIds))));
        if (empty($cleanIds) || $newOwnerId <= 0 || trim($reason) === '') {
            return ['status' => 'error', 'message' => 'Pilih minimal 1 Opportunity, Marketing tujuan, dan isi alasan transfer.'];
        }
        $eff = ($effectiveDate && $this->_parseValidDate($effectiveDate)) ? $effectiveDate : date('Y-m-d');
        $newOwner = $this->db->select('pengguna_id, nama')->get_where('pengguna', ['pengguna_id' => $newOwnerId])->row();
        if (!$newOwner) {
            return ['status' => 'error', 'message' => 'Marketing tujuan tidak ditemukan.'];
        }

        $transferred = 0;
        $transferIds = [];
        $this->db->trans_start();
        foreach ($cleanIds as $oppId) {
            $opp = $this->db->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
            if (!$opp || (int)$opp->marketing_owner_id === $newOwnerId) {
                continue;
            }
            $prevOwnerId = (int)$opp->marketing_owner_id;
            $this->db->insert('mkt_transfer_requests', [
                'opportunity_id'     => $oppId,
                'weekly_plan_id'     => null,
                'previous_owner_id'  => $prevOwnerId,
                'requested_owner_id' => $newOwnerId,
                'reason'             => trim($reason),
                'status'             => 'Approved',
                'approver_id'        => $gmId,
                'approved_at'        => date('Y-m-d H:i:s'),
                'effective_date'     => $eff,
                'decision_notes'     => 'Transfer langsung oleh GM (melanjutkan buku kerja tanpa menghapus histori)',
            ]);
            $trId = (int)$this->db->insert_id();
            $transferIds[] = $trId;

            if ($eff <= date('Y-m-d')) {
                $this->db->where('id', $oppId)->update('mkt_opportunities', [
                    'marketing_owner_id' => $newOwnerId,
                    'updated_by'         => $gmId,
                ]);
            }

            $this->mkt_sys->logHistory(
                'transfer',
                $trId,
                'owner_transfer_direct',
                'marketing_owner_id',
                $prevOwnerId,
                $newOwnerId,
                ['opportunity_code' => $opp->opportunity_code, 'produk' => $opp->nama_produk ?: $opp->title, 'effective_date' => $eff],
                trim($reason),
                $gmId,
                $oppId,
                (int)$opp->prospect_id
            );
            $transferred++;
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === false || $transferred === 0) {
            return ['status' => 'error', 'message' => 'Tidak ada Opportunity yang berhasil ditransfer (pastikan marketing tujuan berbeda dari owner saat ini).'];
        }
        return [
            'status'       => 'success',
            'message'      => "{$transferred} Opportunity berhasil ditransfer ke {$newOwner->nama} (efektif {$eff}). Seluruh riwayat histori tetap terjaga.",
            'transfer_ids' => $transferIds,
        ];
    }

    /**
     * Reopen pada menu Pipeline dinonaktifkan: CLOSED-LOST/CLOSED-WON tidak dapat di-reopen.
     * Reopen khusus Funnel HOLD dilakukan melalui Weekly Plan (Sumber Perencanaan -> Reopen Funnel HOLD) + Approval GM.
     */
    public function requestReopenLost(int $oppId, string $reason, string $targetStatus, int $userId, bool $isGmDirect = false): array
    {
        return [
            'status'  => 'error',
            'message' => 'Opportunity berstatus CLOSED-LOST tidak dapat di-reopen (buat aktivitas baru di Weekly Plan jika ada kebutuhan lagi). Untuk Funnel HOLD, ajukan melalui Weekly Plan → Reopen Funnel HOLD.',
        ];
    }

    public function decideReopenLost(int $oppId, string $decision, string $notes, int $gmId): array
    {
        return [
            'status'  => 'error',
            'message' => 'Approval Reopen Funnel HOLD dilakukan langsung oleh GM melalui menu Weekly Plan.',
        ];
    }

    /**
     * Tab 5: Snapshot Pipeline Historis akhir bulan tertentu dari mkt_forecast_snapshots.
     */
    public function getMonthlyPipelineSnapshot(string $snapshotMonth, array $filters = []): array
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $snapshotMonth)) {
            return [];
        }
        $endDate = date('Y-m-t', strtotime($snapshotMonth . '-01'));
        $subSql = "SELECT MAX(id) FROM mkt_forecast_snapshots WHERE snapshot_date <= " . $this->db->escape($endDate) . " GROUP BY opportunity_id";

        $q = $this->db->select('
            s.*,
            o.opportunity_code,
            c.namacaloncustomer AS prospect_nama,
            prov.nama AS nama_provinsi,
            p.nama AS owner_nama
        ')
            ->from('mkt_forecast_snapshots s')
            ->join('mkt_opportunities o', 'o.id = s.opportunity_id', 'left')
            ->join('calonpelanggan c', 'c.id = s.prospect_id', 'left')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('pengguna p', 'p.pengguna_id = s.marketing_owner_id', 'left')
            ->where("s.id IN ({$subSql})", null, false);

        if (!empty($filters['marketing_id'])) {
            $q->where_in('s.marketing_owner_id', $this->_expandMarketingIds((int)$filters['marketing_id']));
        }
        if (!empty($filters['provinsi'])) {
            $q->where('c.provinsi', (string)$filters['provinsi']);
        }
        $rows = $q->order_by('s.est_total_value', 'DESC')->get()->result_array();
        foreach ($rows as &$r) {
            $r['pipeline_status'] = Marketing_kpi_engine::resolvePipelineStatus((string)$r['funnel_status']);
        }
        unset($r);
        return $rows;
    }

    /**
     * Quick Update Next Action dari Dashboard Customer Funnel History panel.
     */
    public function updateQuickNextAction(int $prospectId, ?int $oppId, string $nextAction, ?string $nextFollowupDate, int $userId): array
    {
        $nextAction = trim($nextAction);
        if ($nextAction === '') {
            return ['status' => 'error', 'message' => 'Next Action wajib diisi.'];
        }
        if ($nextFollowupDate && !$this->_parseValidDate($nextFollowupDate)) {
            return ['status' => 'error', 'message' => 'Format jadwal follow-up tidak valid (YYYY-MM-DD).'];
        }

        $targetOpp = null;
        if ($oppId) {
            $targetOpp = $this->db->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
        }
        if (!$targetOpp && $prospectId > 0) {
            $targetOpp = $this->db->where(['prospect_id' => $prospectId, 'deleted' => 0])
                ->where_in('funnel_status', Marketing_kpi_engine::OPEN_FUNNEL_STATUSES)
                ->order_by("FIELD(funnel_status, 'HOT', 'WARM', 'COOL')", 'ASC', false)
                ->order_by('id', 'DESC')
                ->limit(1)->get('mkt_opportunities')->row();
        }
        if (!$targetOpp) {
            return ['status' => 'error', 'message' => 'Tidak ditemukan Opportunity aktif pada customer ini untuk diperbarui Next Action-nya.'];
        }

        $this->db->where('id', (int)$targetOpp->id)->update('mkt_opportunities', [
            'next_action'        => $nextAction,
            'next_followup_date' => $nextFollowupDate ?: $targetOpp->next_followup_date,
            'updated_by'         => $userId,
        ]);
        $this->mkt_sys->logHistory(
            'opportunity',
            (int)$targetOpp->id,
            'next_action_updated',
            'next_action',
            $targetOpp->next_action,
            $nextAction,
            ['next_followup_date' => $nextFollowupDate],
            'Update Next Action dari Dashboard Marketing',
            $userId,
            (int)$targetOpp->id,
            (int)$targetOpp->prospect_id
        );
        return ['status' => 'success', 'message' => 'Next Action berhasil diperbarui.'];
    }

    public function getOpportunityDetail(int $opportunityId): ?array
    {
        $this->applyDueTransfers();

        $opp = $this->db->select('
            o.*,
            c.namacaloncustomer AS prospect_nama, c.kodecaloncustomer AS prospect_code,
            c.alamatcaloncustomer, prov.nama AS nama_provinsi, k.nama AS nama_kota,
            pel.kodecustomer AS customer_code,
            pic.namapic AS pic_nama, pic.jabatanpic AS pic_jabatan, pic.teleponpic AS pic_telepon,
            p.nama AS owner_nama,
            pv.nama AS validator_nama
        ')
            ->from('mkt_opportunities o')
            ->join('calonpelanggan c', 'c.id = o.prospect_id', 'left')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('kota k', 'k.id = c.kota', 'left')
            ->join('pelangganan pel', 'pel.id = o.customer_id', 'left')
            ->join('calonpelangganpic pic', 'pic.id = o.pic_id', 'left')
            ->join('pengguna p', 'p.pengguna_id = o.marketing_owner_id', 'left')
            ->join('pengguna pv', 'pv.pengguna_id = o.closing_validated_by', 'left')
            ->where('o.id', $opportunityId)
            ->where('o.deleted', 0)
            ->get()
            ->row_array();
        if (!$opp) {
            return null;
        }

        $threshold = (int)$this->mkt_sys->getConfigValue('overdue_days_threshold', 30);
        $ov = Marketing_kpi_engine::evaluateFollowupOverdue($opp['last_actual_contact_date'] ?: null, $opp['created_at'] ?: null, (string)$opp['funnel_status'], date('Y-m-d'), $threshold);
        $opp['is_overdue']         = $ov['is_overdue'];
        $opp['days_since_contact'] = $ov['days_since_contact'];
        $opp['weighted_value']     = round((float)$opp['opportunity_value'] * ((float)$opp['closing_probability'] / 100.0), 2);

        $lines = $this->db->where(['opportunity_id' => $opportunityId, 'deleted' => 0])
            ->order_by('id', 'ASC')
            ->get('mkt_opportunity_lines')
            ->result_array();

        $schedules = $this->db->where('opportunity_id', $opportunityId)
            ->order_by('delivery_date', 'ASC')
            ->get('mkt_delivery_schedules')
            ->result_array();
        $schedMap = [];
        foreach ($schedules as $s) {
            $schedMap[(int)$s['opportunity_line_id']][] = $s;
        }
        $barangIds = [];
        foreach ($lines as &$ln) {
            $ln['schedules'] = $schedMap[(int)$ln['id']] ?? [];
            if (!empty($ln['id_barang'])) {
                $barangIds[] = (int)$ln['id_barang'];
            }
        }
        unset($ln);

        $stockInfo = $this->mkt_sys->getStockReadinessMap($barangIds);

        $quotations = $this->db->select('q.*, p.nama AS creator_nama')
            ->from('mkt_quotations q')
            ->join('pengguna p', 'p.pengguna_id = q.created_by', 'left')
            ->where(['q.opportunity_id' => $opportunityId, 'q.deleted' => 0])
            ->order_by('q.id', 'DESC')
            ->get()
            ->result_array();

        $activities = $this->getDailyActivities(['opportunity_id' => $opportunityId]);
        $plans      = $this->db->select('wp.*, p.nama AS marketing_nama')
            ->from('mkt_weekly_plans wp')
            ->join('pengguna p', 'p.pengguna_id = wp.marketing_id', 'left')
            ->where(['wp.opportunity_id' => $opportunityId, 'wp.deleted' => 0])
            ->order_by('wp.planned_date', 'DESC')
            ->get()
            ->result_array();

        $snapshots = $this->db->where('opportunity_id', $opportunityId)
            ->order_by('id', 'DESC')
            ->limit(30)
            ->get('mkt_forecast_snapshots')
            ->result_array();

        $transfers = $this->db->select('t.*, po.nama AS prev_nama, pr.nama AS req_nama, pa.nama AS app_nama')
            ->from('mkt_transfer_requests t')
            ->join('pengguna po', 'po.pengguna_id = t.previous_owner_id', 'left')
            ->join('pengguna pr', 'pr.pengguna_id = t.requested_owner_id', 'left')
            ->join('pengguna pa', 'pa.pengguna_id = t.approver_id', 'left')
            ->where('t.opportunity_id', $opportunityId)
            ->order_by('t.id', 'DESC')
            ->get()
            ->result_array();

        return [
            'opportunity' => $opp,
            'lines'       => $lines,
            'stock_info'  => $stockInfo,
            'quotations'  => $quotations,
            'activities'  => $activities,
            'plans'       => $plans,
            'snapshots'   => $snapshots,
            'transfers'   => $transfers,
            'audit_logs'  => $this->mkt_sys->getAuditHistory(null, null, $opportunityId, null, 80),
        ];
    }

    public function createOpportunity(array $data, array $lines, int $userId): array
    {
        $prospectId = (int)($data['prospect_id'] ?? 0);
        $title      = trim((string)($data['title'] ?? ''));
        $ownerId    = !empty($data['marketing_owner_id']) ? (int)$data['marketing_owner_id'] : $userId;
        $status     = strtoupper(trim((string)($data['funnel_status'] ?? 'COOL')));
        $expDate    = trim((string)($data['expected_closing_date'] ?? ''));

        if (!in_array($status, Marketing_kpi_engine::ACTIVE_FUNNEL_STATUSES, true)) {
            $status = 'COOL';
        }
        if ($prospectId <= 0 || $title === '' || !$this->_parseValidDate($expDate)) {
            return ['status' => 'error', 'message' => 'Prospect, Judul Peluang, dan Expected Closing Date (YYYY-MM-DD valid) wajib diisi.'];
        }
        if ($status === 'HOT' && (empty(trim((string)($data['next_action'] ?? ''))) || empty($data['next_followup_date']))) {
            return ['status' => 'error', 'message' => 'Opportunity berstatus HOT wajib memiliki Next Action dan Next Follow-up Date (Spec D3).'];
        }

        // Hubungkan otomatis ke Customer ID jika institusi sudah punya record pelangganan
        $cust = $this->db->where(['idcalonpelanggan' => $prospectId, 'deleted' => 0])
            ->order_by('id', 'DESC')->limit(1)->get('pelangganan')->row();

        $probMaster = $this->mkt_sys->getProbabilityMaster();
        $prob = $probMaster[$status] ?? 0.0;
        $expMonth = substr($expDate, 0, 7);

        $oppValue = max(0.0, (float)($data['opportunity_value'] ?? 0));

        $this->db->trans_start();
        $this->db->insert('mkt_opportunities', [
            'opportunity_code'       => $this->_tempCode('OP'),
            'prospect_id'            => $prospectId,
            'customer_id'            => $cust ? (int)$cust->id : null,
            'pic_id'                 => !empty($data['pic_id']) ? (int)$data['pic_id'] : null,
            'marketing_owner_id'     => $ownerId,
            'title'                  => $title,
            'funnel_status'          => $status,
            'closing_probability'    => $prob,
            'opportunity_value'      => $oppValue,
            'expected_closing_date'  => $expDate,
            'expected_closing_month' => $expMonth,
            'next_action'            => trim((string)($data['next_action'] ?? '')),
            'next_followup_date'     => !empty($data['next_followup_date']) ? $data['next_followup_date'] : null,
            'notes'                  => trim((string)($data['notes'] ?? '')),
            'legacy_target_id'       => !empty($data['legacy_target_id']) ? (int)$data['legacy_target_id'] : null,
            'created_by'             => $userId,
            'updated_by'             => $userId,
        ]);
        $oppId = (int)$this->db->insert_id();
        $code  = $this->_finalizeCode('mkt_opportunities', 'opportunity_code', $oppId, 'OP');

        if (!empty($lines)) {
            foreach ($lines as $ln) {
                if (empty(trim((string)($ln['nama_produk'] ?? ''))) && empty($ln['id_barang'])) {
                    continue;
                }
                $this->saveOpportunityLine($oppId, $ln, 'Pembuatan awal Opportunity', $userId, false);
            }
            $this->_recalcOpportunityValue($oppId, $userId, false);
        }

        $this->mkt_sys->logHistory(
            'opportunity',
            $oppId,
            'opportunity_created',
            'funnel_status',
            null,
            $status,
            ['opportunity_code' => $code, 'expected_closing_month' => $expMonth, 'probability' => $prob],
            'Opportunity baru dibuat',
            $userId,
            $oppId,
            $prospectId
        );
        $this->mkt_sys->recordForecastSnapshot($oppId, 'created', $userId);
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return ['status' => 'error', 'message' => 'Gagal menyimpan Opportunity karena gangguan transaksi database.'];
        }

        return ['status' => 'success', 'message' => "Opportunity {$code} berhasil dibuat.", 'opportunity_id' => $oppId, 'opportunity_code' => $code];
    }

    public function updateFunnelStage(int $oppId, string $newStatus, string $reason, string $nextAction, ?string $nextFollowupDate, string $lossReason, int $userId): array
    {
        $newStatus = strtoupper(trim($newStatus));
        if ($newStatus === 'CLOSED-WON') {
            return ['status' => 'error', 'message' => 'Perubahan ke CLOSED-WON wajib melalui workflow Pengajuan & Validasi Closing (Spec D6).'];
        }
        if (!in_array($newStatus, ['COOL', 'WARM', 'HOT', 'HOLD', 'CLOSED-LOST'], true)) {
            return ['status' => 'error', 'message' => 'Status funnel tidak valid.'];
        }
        $opp = $this->db->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
        if (!$opp) {
            return ['status' => 'error', 'message' => 'Opportunity tidak ditemukan.'];
        }
        if ($opp->funnel_status === 'CLOSED-WON' && $opp->closing_validation_status === 'VALIDATED') {
            return ['status' => 'error', 'message' => 'Opportunity yang sudah CLOSED-WON tervalidasi tidak dapat diubah status funnelnya.'];
        }
        if ($opp->funnel_status === 'CLOSED-LOST') {
            return ['status' => 'error', 'message' => 'Opportunity berstatus CLOSED-LOST bersifat final dan tidak dapat di-reopen. Buat aktivitas baru di Weekly Plan jika ada kebutuhan lagi.'];
        }
        if ($opp->funnel_status === 'HOLD' && $newStatus !== 'HOLD') {
            return ['status' => 'error', 'message' => 'Funnel berstatus HOLD hanya dapat dibuka kembali melalui Weekly Plan → Sumber Perencanaan "Reopen Funnel HOLD" dengan alasan dan persetujuan GM.'];
        }
        if ($newStatus === 'CLOSED-LOST' && trim($lossReason) === '') {
            return ['status' => 'error', 'message' => 'Alasan gagal (Loss Reason) wajib diisi saat menandai CLOSED-LOST.'];
        }

        $probMaster = $this->mkt_sys->getProbabilityMaster();
        $newProb    = $probMaster[$newStatus] ?? 0.0;

        $update = [
            'funnel_status'       => $newStatus,
            'closing_probability' => $newProb,
            'updated_by'          => $userId,
        ];
        if (trim($nextAction) !== '') {
            $update['next_action'] = trim($nextAction);
        }
        if (!empty($nextFollowupDate)) {
            $update['next_followup_date'] = $nextFollowupDate;
        }
        if ($newStatus === 'CLOSED-LOST') {
            $update['loss_reason']      = trim($lossReason);
            $update['lost_date']        = date('Y-m-d');
            $update['lost_reason_code'] = trim($lossReason);
            $update['lost_description'] = trim($reason) ?: trim($lossReason);
            $update['lost_value']       = (float)$opp->opportunity_value;
            $this->db->where(['opportunity_id' => $oppId, 'deleted' => 0])
                ->update('mkt_opportunity_lines', ['status_kebutuhan' => 'Dibatalkan']);
        }

        // Spec D3: Perubahan status funnel TIDAK memperbarui last_actual_contact_date!
        $this->db->where('id', $oppId)->update('mkt_opportunities', $update);

        $this->mkt_sys->logHistory(
            'opportunity',
            $oppId,
            'funnel_change',
            'funnel_status',
            $opp->funnel_status,
            $newStatus,
            [
                'old_probability' => (float)$opp->closing_probability,
                'new_probability' => $newProb,
                'loss_reason'     => $newStatus === 'CLOSED-LOST' ? $lossReason : null,
            ],
            $reason ?: ($newStatus === 'CLOSED-LOST' ? $lossReason : 'Pembaruan tahap funnel'),
            $userId,
            $oppId,
            (int)$opp->prospect_id
        );
        $this->mkt_sys->recordForecastSnapshot($oppId, "funnel_{$opp->funnel_status}_to_{$newStatus}", $userId);

        $extra = in_array($newStatus, ['COOL', 'WARM'], true) ? ' dan keluar dari Pipeline aktif.' : " (Probabilitas {$newProb}%).";
        return ['status' => 'success', 'message' => "Status funnel {$opp->opportunity_code} diperbarui: {$opp->funnel_status} → {$newStatus}{$extra}"];
    }

    /**
     * Spec D4, K6, H8: Geser Expected Closing Date -> forecast berpindah bulan & histori tersimpan.
     */
    public function shiftExpectedClosing(int $oppId, string $newDate, string $reason, int $userId): array
    {
        $opp = $this->db->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
        if (!$opp) {
            return ['status' => 'error', 'message' => 'Opportunity tidak ditemukan.'];
        }
        if (!$this->_parseValidDate($newDate) || trim($reason) === '') {
            return ['status' => 'error', 'message' => 'Tanggal Expected Closing baru (YYYY-MM-DD valid) dan alasan perubahan wajib diisi.'];
        }

        $oldDate  = $opp->expected_closing_date;
        $oldMonth = $opp->expected_closing_month;
        $newMonth = substr($newDate, 0, 7);

        $this->db->where('id', $oppId)->update('mkt_opportunities', [
            'expected_closing_date'  => $newDate,
            'expected_closing_month' => $newMonth,
            'updated_by'             => $userId,
        ]);

        $this->mkt_sys->logHistory(
            'opportunity',
            $oppId,
            'closing_date_shift',
            'expected_closing_date',
            $oldDate,
            $newDate,
            [
                'old_month'   => $oldMonth,
                'new_month'   => $newMonth,
                'value'       => (float)$opp->opportunity_value,
                'probability' => (float)$opp->closing_probability,
            ],
            $reason,
            $userId,
            $oppId,
            (int)$opp->prospect_id
        );
        $this->mkt_sys->recordForecastSnapshot($oppId, "closing_shift_{$oldMonth}_to_{$newMonth}", $userId);

        return ['status' => 'success', 'message' => "Expected Closing Date dipindahkan dari {$oldDate} ke {$newDate}. Histori forecast bulan lama tetap tersimpan."];
    }

    /**
     * Perbarui Nilai Opportunity, Qty, Peluang (%) & Exp. Closing langsung dari Pipeline / Detail Opportunity
     * beserta sinkronisasi line produk dan pencatatan audit trail + forecast snapshot.
     */
    public function updateOpportunityValue(int $oppId, array $data, int $userId): array
    {
        $opp = $this->db->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
        if (!$opp) {
            return ['status' => 'error', 'message' => 'Opportunity tidak ditemukan.'];
        }
        if ($opp->funnel_status === 'CLOSED-WON' && $opp->closing_validation_status === 'VALIDATED') {
            return ['status' => 'error', 'message' => 'Opportunity CLOSED-WON tervalidasi tidak dapat diubah nilainya.'];
        }

        $oldVal = (float)$opp->opportunity_value;
        $newVal = $this->_parseNumericMoney($data['opportunity_value'] ?? $oldVal);
        $newQty = (isset($data['qty']) && $data['qty'] !== '' && is_numeric($data['qty']) && (float)$data['qty'] > 0)
            ? round((float)$data['qty'], 2)
            : max(1.0, (float)$opp->qty);
        $newProb = (isset($data['closing_probability']) && $data['closing_probability'] !== '' && is_numeric($data['closing_probability']))
            ? max(0.0, min(100.0, round((float)$data['closing_probability'], 2)))
            : (float)$opp->closing_probability;
        $expMonth = trim((string)($data['expected_closing_month'] ?? ''));
        if ($expMonth === '' || !preg_match('/^\d{4}-\d{2}$/', $expMonth)) {
            $expMonth = (string)($opp->expected_closing_month ?: date('Y-m'));
        }
        $expDate = date('Y-m-t', strtotime($expMonth . '-01'));
        $reason  = trim((string)($data['reason'] ?? ''));

        $upd = [
            'opportunity_value'      => $newVal,
            'qty'                    => $newQty,
            'closing_probability'    => $newProb,
            'expected_closing_month' => $expMonth,
            'expected_closing_date'  => $expDate,
            'updated_by'             => $userId,
        ];
        if ($opp->funnel_status === 'CLOSED-LOST') {
            $upd['lost_value'] = $newVal;
        } elseif ($opp->funnel_status === 'CLOSED-WON') {
            $upd['closing_validated_value'] = $newVal;
        }

        $this->db->trans_start();
        $this->db->where('id', $oppId)->update('mkt_opportunities', $upd);

        $lines = $this->db->where(['opportunity_id' => $oppId, 'deleted' => 0])
            ->order_by('id', 'ASC')->get('mkt_opportunity_lines')->result();
        $unitPrice = $newQty > 0 ? round($newVal / $newQty, 2) : 0.0;
        if (count($lines) === 1) {
            $this->db->where('id', (int)$lines[0]->id)->update('mkt_opportunity_lines', [
                'rencana_qty'             => $newQty,
                'est_unit_price'          => $unitPrice,
                'est_total_value'         => $newVal,
                'target_order_date'       => $expDate,
                'target_order_month'      => $expMonth,
                'expected_delivery_date'  => $expDate,
                'expected_delivery_month' => $expMonth,
                'updated_by'              => $userId,
            ]);
        } elseif (empty($lines)) {
            $this->db->insert('mkt_opportunity_lines', [
                'opportunity_id'          => $oppId,
                'id_barang'               => $opp->id_barang,
                'nama_produk'             => $opp->nama_produk ?: $opp->title,
                'kategori'                => 'Lainnya',
                'uom'                     => $opp->uom ?: 'unit',
                'rencana_qty'             => $newQty,
                'est_unit_price'          => $unitPrice,
                'est_total_value'         => $newVal,
                'status_kebutuhan'        => 'Terkonfirmasi Parsial',
                'target_order_date'       => $expDate,
                'target_order_month'      => $expMonth,
                'expected_delivery_date'  => $expDate,
                'expected_delivery_month' => $expMonth,
                'last_confirmation_date'  => date('Y-m-d'),
                'created_by'              => $userId,
                'updated_by'              => $userId,
            ]);
        }

        $this->mkt_sys->logHistory(
            'opportunity',
            $oppId,
            'value_change',
            'opportunity_value',
            $oldVal,
            $newVal,
            ['qty' => $newQty, 'probability' => $newProb, 'expected_closing_month' => $expMonth],
            $reason ?: 'Pembaruan Nilai Opportunity dari Pipeline',
            $userId,
            $oppId,
            (int)$opp->prospect_id
        );
        $this->mkt_sys->recordForecastSnapshot($oppId, 'value_updated', $userId);
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return ['status' => 'error', 'message' => 'Gagal menyimpan perubahan Nilai Opportunity.'];
        }
        return ['status' => 'success', 'message' => "Nilai Opportunity {$opp->opportunity_code} berhasil diperbarui menjadi Rp " . number_format($newVal, 0, ',', '.') . '.'];
    }

    public function saveOpportunityLine(int $oppId, array $data, string $reason, int $userId, bool $recalcAndSnapshot = true): array
    {
        $opp = $this->db->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
        if (!$opp) {
            return ['status' => 'error', 'message' => 'Opportunity tidak ditemukan.'];
        }

        $lineId   = !empty($data['id']) ? (int)$data['id'] : 0;
        $idBarang = !empty($data['id_barang']) ? (int)$data['id_barang'] : null;
        $namaProd = trim((string)($data['nama_produk'] ?? ''));
        $kategori = trim((string)($data['kategori'] ?? ''));
        $brand    = trim((string)($data['brand'] ?? ''));
        $uom      = trim((string)($data['uom'] ?? 'unit'));

        if ($idBarang) {
            $b = $this->db->select('b.nama_barang, kb.nama_kategori, sb.nama_satuan')
                ->from('barang b')
                ->join('kategori_barang kb', 'kb.id_kategori = b.id_kategori', 'left')
                ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
                ->where('b.id_barang', $idBarang)
                ->get()->row();
            if ($b) {
                if ($namaProd === '') $namaProd = $b->nama_barang;
                if ($kategori === '') $kategori = $b->nama_kategori ?: 'Lainnya';
                if ($uom === '' || $uom === 'unit') $uom = $b->nama_satuan ?: 'unit';
            }
        }
        if ($namaProd === '') {
            return ['status' => 'error', 'message' => 'Nama Produk wajib diisi.'];
        }

        $qty       = max(0.01, (float)($data['rencana_qty'] ?? 1));
        $unitPrice = $this->_parseNumericMoney($data['est_unit_price'] ?? 0);
        $totalVal  = round($qty * $unitPrice, 2);

        $orderDate    = !empty($data['target_order_date']) ? $data['target_order_date'] : null;
        $deliveryDate = !empty($data['expected_delivery_date']) ? $data['expected_delivery_date'] : null;

        $payload = [
            'opportunity_id'          => $oppId,
            'id_barang'               => $idBarang,
            'nama_produk'             => $namaProd,
            'kategori'                => $kategori ?: 'Lainnya',
            'brand'                   => $brand,
            'uom'                     => $uom ?: 'unit',
            'rencana_qty'             => $qty,
            'est_unit_price'          => $unitPrice,
            'est_total_value'         => $totalVal,
            'alasan_order'            => trim((string)($data['alasan_order'] ?? 'Pembelian Baru')),
            'status_kebutuhan'        => trim((string)($data['status_kebutuhan'] ?? 'Belum Terkonfirmasi')),
            'target_order_date'       => $orderDate,
            'target_order_month'      => $orderDate ? substr($orderDate, 0, 7) : null,
            'expected_delivery_date'  => $deliveryDate,
            'expected_delivery_month' => $deliveryDate ? substr($deliveryDate, 0, 7) : null,
            'budget_status'           => trim((string)($data['budget_status'] ?? 'Belum Diketahui')),
            'sumber_anggaran'         => trim((string)($data['sumber_anggaran'] ?? '')),
            'proses_pengadaan'        => trim((string)($data['proses_pengadaan'] ?? '')),
            'lead_time_days'          => (isset($data['lead_time_days']) && $data['lead_time_days'] !== '') ? max(0, (int)$data['lead_time_days']) : null,
            'catatan_kesiapan'        => trim((string)($data['catatan_kesiapan'] ?? '')),
            'last_confirmation_date'  => !empty($data['last_confirmation_date']) ? $data['last_confirmation_date'] : date('Y-m-d'),
            'last_activity_id'        => !empty($data['last_activity_id']) ? (int)$data['last_activity_id'] : null,
            'updated_by'              => $userId,
        ];
        if (!empty($data['evidence_path'])) {
            $payload['evidence_path'] = (string)$data['evidence_path'];
        }

        if ($lineId > 0) {
            $old = $this->db->get_where('mkt_opportunity_lines', ['id' => $lineId, 'opportunity_id' => $oppId, 'deleted' => 0])->row();
            if (!$old) {
                return ['status' => 'error', 'message' => 'Baris kebutuhan produk tidak ditemukan.'];
            }
            $this->db->where('id', $lineId)->update('mkt_opportunity_lines', $payload);

            // Rekam perubahan penting (qty, harga, target_order_month, expected_delivery_month) — Spec L6/L9.2/L9.3
            $tracked = [
                'rencana_qty'             => 'qty_change',
                'est_unit_price'          => 'value_change',
                'target_order_month'      => 'order_month_shift',
                'expected_delivery_month' => 'delivery_month_shift',
            ];
            foreach ($tracked as $field => $evt) {
                if ((string)$old->$field !== (string)$payload[$field]) {
                    $this->mkt_sys->logHistory(
                        'opportunity_line',
                        $lineId,
                        $evt,
                        $field,
                        $old->$field,
                        $payload[$field],
                        ['nama_produk' => $namaProd, 'old_total' => (float)$old->est_total_value, 'new_total' => $totalVal],
                        $reason ?: 'Pembaruan rencana kebutuhan order',
                        $userId,
                        $oppId,
                        (int)$opp->prospect_id
                    );
                }
            }
        } else {
            $payload['created_by'] = $userId;
            $this->db->insert('mkt_opportunity_lines', $payload);
            $lineId = (int)$this->db->insert_id();
            $this->mkt_sys->logHistory(
                'opportunity_line',
                $lineId,
                'line_added',
                'rencana_qty',
                null,
                $qty,
                ['nama_produk' => $namaProd, 'est_total_value' => $totalVal, 'target_order_month' => $payload['target_order_month'], 'expected_delivery_month' => $payload['expected_delivery_month']],
                $reason ?: 'Tambah rencana kebutuhan produk',
                $userId,
                $oppId,
                (int)$opp->prospect_id
            );
        }

        if ($recalcAndSnapshot) {
            $this->_recalcOpportunityValue($oppId, $userId, true);
            $this->mkt_sys->recordForecastSnapshot($oppId, 'line_updated', $userId);
        }

        return ['status' => 'success', 'message' => 'Rencana kebutuhan produk berhasil disimpan.', 'line_id' => $lineId];
    }

    public function deleteOpportunityLine(int $lineId, int $userId): array
    {
        $line = $this->db->get_where('mkt_opportunity_lines', ['id' => $lineId, 'deleted' => 0])->row();
        if (!$line) {
            return ['status' => 'error', 'message' => 'Baris produk tidak ditemukan.'];
        }
        $this->db->where('id', $lineId)->update('mkt_opportunity_lines', ['deleted' => 1, 'updated_by' => $userId]);
        $this->_recalcOpportunityValue((int)$line->opportunity_id, $userId, true);
        $this->mkt_sys->recordForecastSnapshot((int)$line->opportunity_id, 'line_deleted', $userId);
        return ['status' => 'success', 'message' => 'Rencana kebutuhan produk dihapus dan nilai Opportunity dihitung ulang.'];
    }

    private function _recalcOpportunityValue(int $oppId, int $userId, bool $logIfChanged = true): void
    {
        $opp = $this->db->get_where('mkt_opportunities', ['id' => $oppId])->row();
        if (!$opp) {
            return;
        }
        $sumRow = $this->db->select_sum('est_total_value')
            ->where(['opportunity_id' => $oppId, 'deleted' => 0])
            ->get('mkt_opportunity_lines')
            ->row();
        $newVal = ($sumRow && $sumRow->est_total_value !== null) ? round((float)$sumRow->est_total_value, 2) : 0.0;
        if (abs($newVal - (float)$opp->opportunity_value) > 0.009) {
            $this->db->where('id', $oppId)->update('mkt_opportunities', [
                'opportunity_value' => $newVal,
                'updated_by'        => $userId,
            ]);
            if ($logIfChanged) {
                $this->mkt_sys->logHistory(
                    'opportunity',
                    $oppId,
                    'value_change',
                    'opportunity_value',
                    (float)$opp->opportunity_value,
                    $newVal,
                    null,
                    'Rekalkulasi otomatis dari Opportunity Product Lines',
                    $userId,
                    $oppId,
                    (int)$opp->prospect_id
                );
            }
        }
    }

    /**
     * Spec L4, L6, L9.5: Simpan jadwal pengiriman bertahap dengan guard SUM(qty) <= rencana/confirmed qty.
     */
    public function saveDeliverySchedules(int $lineId, array $schedules, int $userId): array
    {
        $line = $this->db->get_where('mkt_opportunity_lines', ['id' => $lineId, 'deleted' => 0])->row();
        if (!$line) {
            return ['status' => 'error', 'message' => 'Product Line tidak ditemukan.'];
        }
        $opp = $this->db->get_where('mkt_opportunities', ['id' => $line->opportunity_id])->row();
        $maxQty = ($opp && $opp->funnel_status === 'CLOSED-WON' && (float)$line->confirmed_qty > 0)
            ? (float)$line->confirmed_qty
            : (float)$line->rencana_qty;

        $qtys = [];
        $cleanRows = [];
        foreach ($schedules as $s) {
            $dt = trim((string)($s['delivery_date'] ?? ''));
            $q  = (float)($s['qty'] ?? 0);
            if ($dt === '' && $q <= 0) {
                continue;
            }
            if ($dt === '') {
                return ['status' => 'error', 'message' => 'Tanggal pengiriman wajib diisi pada tiap jadwal.'];
            }
            $qtys[] = $q;
            $cleanRows[] = [
                'opportunity_line_id' => $lineId,
                'opportunity_id'      => (int)$line->opportunity_id,
                'delivery_date'       => $dt,
                'delivery_month'      => substr($dt, 0, 7),
                'qty'                 => $q,
                'status'              => in_array(($s['status'] ?? 'Planned'), ['Planned', 'Confirmed', 'Delivered'], true) ? $s['status'] : 'Planned',
                'notes'               => trim((string)($s['notes'] ?? '')),
                'created_by'          => $userId,
            ];
        }

        if (!empty($qtys)) {
            $check = Marketing_kpi_engine::validateDeliverySchedule($maxQty, $qtys);
            if (!$check['valid']) {
                return ['status' => 'error', 'message' => $check['message']];
            }
        }

        $this->db->trans_start();
        $this->db->where('opportunity_line_id', $lineId)->delete('mkt_delivery_schedules');
        if (!empty($cleanRows)) {
            $this->db->insert_batch('mkt_delivery_schedules', $cleanRows);
        }

        $this->mkt_sys->logHistory(
            'opportunity_line',
            $lineId,
            'delivery_schedule_updated',
            'delivery_schedules',
            null,
            json_encode($cleanRows),
            ['max_qty' => $maxQty],
            'Update jadwal pengiriman bertahap',
            $userId,
            (int)$line->opportunity_id,
            $opp ? (int)$opp->prospect_id : null
        );
        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            return ['status' => 'error', 'message' => 'Gagal menyimpan jadwal pengiriman karena gangguan transaksi database.'];
        }

        return ['status' => 'success', 'message' => 'Jadwal pengiriman bertahap berhasil disimpan.'];
    }

    // =========================================================================
    // D6. QUOTATION & VALIDASI CLOSING (TERPISAH DARI OMZET INVOICE)
    // =========================================================================

    public function saveQuotation(int $oppId, array $data, int $userId): array
    {
        $opp = $this->db->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
        if (!$opp) {
            return ['status' => 'error', 'message' => 'Opportunity tidak ditemukan.'];
        }
        $qtNo   = trim((string)($data['quotation_no'] ?? ''));
        $qtDate = trim((string)($data['quotation_date'] ?? date('Y-m-d')));
        $sphId  = !empty($data['sph_id']) ? (int)$data['sph_id'] : null;

        if ($sphId && $qtNo === '' && $this->db->table_exists('sph_penawaran')) {
            $sph = $this->db->get_where('sph_penawaran', ['id' => $sphId])->row();
            if ($sph) {
                $qtNo   = $sph->nomor_surat ?: ('SPH-' . $sphId);
                $qtDate = $sph->tanggal_surat ?: $qtDate;
            }
        }
        if ($qtNo === '') {
            return ['status' => 'error', 'message' => 'Nomor Quotation / SPH wajib diisi.'];
        }

        $parentId   = !empty($data['parent_quotation_id']) ? (int)$data['parent_quotation_id'] : null;
        $revisionNo = 1;
        if ($parentId) {
            $parent = $this->db->get_where('mkt_quotations', ['id' => $parentId])->row();
            if ($parent) {
                $revisionNo = (int)$parent->revision_no + 1;
                $this->db->where('id', $parentId)->update('mkt_quotations', ['status' => 'Revised']);
            }
        }

        $subtotal = $this->_parseNumericMoney($data['subtotal'] ?? 0);
        $discount = $this->_parseNumericMoney($data['discount'] ?? 0);
        $rawTotal = isset($data['total_amount']) ? $this->_parseNumericMoney($data['total_amount']) : 0.0;
        $total    = $rawTotal > 0 ? $rawTotal : max(0.0, $subtotal - $discount);
        $status   = in_array(($data['status'] ?? 'Sent'), ['Draft', 'Sent', 'Revised', 'Won', 'Lost', 'Expired'], true) ? $data['status'] : 'Sent';

        $this->db->insert('mkt_quotations', [
            'quotation_code'      => $this->_tempCode('QT'),
            'opportunity_id'      => $oppId,
            'sph_id'              => $sphId,
            'quotation_no'        => $qtNo,
            'revision_no'         => $revisionNo,
            'parent_quotation_id' => $parentId,
            'quotation_date'      => $qtDate,
            'valid_until'         => !empty($data['valid_until']) ? $data['valid_until'] : null,
            'subtotal'            => $subtotal,
            'discount'            => $discount,
            'total_amount'        => $total,
            'status'              => $status,
            'notes'               => trim((string)($data['notes'] ?? '')),
            'created_by'          => $userId,
            'updated_by'          => $userId,
        ]);
        $qtId = (int)$this->db->insert_id();
        $code = $this->_finalizeCode('mkt_quotations', 'quotation_code', $qtId, 'QT');

        if ($sphId && $this->db->field_exists('opportunity_id', 'sph_penawaran')) {
            $this->db->where('id', $sphId)->update('sph_penawaran', ['opportunity_id' => $oppId]);
        }

        $this->mkt_sys->logHistory(
            'quotation',
            $qtId,
            $parentId ? 'quotation_revised' : 'quotation_created',
            'status',
            null,
            $status,
            ['quotation_no' => $qtNo, 'revision_no' => $revisionNo, 'total_amount' => $total, 'sph_id' => $sphId],
            trim((string)($data['notes'] ?? '')),
            $userId,
            $oppId,
            (int)$opp->prospect_id
        );

        return ['status' => 'success', 'message' => "Quotation {$qtNo} (Rev {$revisionNo}) berhasil dicatat."];
    }

    public function updateQuotationStatus(int $qtId, string $status, int $userId): array
    {
        if (!in_array($status, ['Draft', 'Sent', 'Revised', 'Won', 'Lost', 'Expired'], true)) {
            return ['status' => 'error', 'message' => 'Status Quotation tidak valid.'];
        }
        $qt = $this->db->get_where('mkt_quotations', ['id' => $qtId, 'deleted' => 0])->row();
        if (!$qt) {
            return ['status' => 'error', 'message' => 'Quotation tidak ditemukan.'];
        }
        $this->db->where('id', $qtId)->update('mkt_quotations', ['status' => $status, 'updated_by' => $userId]);
        $this->mkt_sys->logHistory('quotation', $qtId, 'quotation_status_change', 'status', $qt->status, $status, null, null, $userId, (int)$qt->opportunity_id);
        return ['status' => 'success', 'message' => "Status Quotation {$qt->quotation_no} diubah ke {$status}."];
    }

    public function submitClosing(int $oppId, array $data, ?string $evidencePath, int $userId): array
    {
        $opp = $this->db->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
        if (!$opp) {
            return ['status' => 'error', 'message' => 'Opportunity tidak ditemukan.'];
        }
        if ($opp->funnel_status === 'CLOSED-WON' && $opp->closing_validation_status === 'VALIDATED') {
            return ['status' => 'error', 'message' => 'Opportunity ini sudah berstatus CLOSED-WON tervalidasi.'];
        }
        $docType = trim((string)($data['closing_doc_type'] ?? ''));
        $val     = isset($data['closing_validated_value']) && trim((string)$data['closing_validated_value']) !== ''
            ? $this->_parseNumericMoney($data['closing_validated_value'])
            : (float)$opp->opportunity_value;
        $cDate   = trim((string)($data['closing_date'] ?? date('Y-m-d')));
        if ($docType === '' || $val <= 0) {
            return ['status' => 'error', 'message' => 'Jenis dokumen bukti closing dan nilai transaksi wajib diisi.'];
        }

        $upd = [
            'closing_validation_status' => 'PENDING',
            'closing_submitted_by'      => $userId,
            'closing_submitted_at'      => date('Y-m-d H:i:s'),
            'closing_doc_type'          => $docType,
            'closing_validated_value'   => $val,
            'closing_date'              => $cDate,
            'closing_notes'             => trim((string)($data['closing_notes'] ?? '')),
            'updated_by'                => $userId,
        ];
        if ($evidencePath !== null) {
            $upd['closing_evidence_path'] = $evidencePath;
        }
        $this->db->where('id', $oppId)->update('mkt_opportunities', $upd);

        $this->mkt_sys->logHistory(
            'closing',
            $oppId,
            'closing_submitted',
            'closing_validation_status',
            $opp->closing_validation_status,
            'PENDING',
            ['doc_type' => $docType, 'submitted_value' => $val, 'closing_date' => $cDate],
            $upd['closing_notes'],
            $userId,
            $oppId,
            (int)$opp->prospect_id
        );

        return ['status' => 'success', 'message' => "Pengajuan Closing {$opp->opportunity_code} dikirim (Pending Validation). Belum keluar pipeline dan belum masuk omzet aktual."];
    }

    /**
     * Spec D6, K7, L9.6, M1 & M8.1:
     * Validasi CLOSED-WON oleh pejabat berwenang:
     * - Opportunity -> CLOSED-WON (keluar pipeline aktif)
     * - Line item rencana_qty -> confirmed_qty (pindah ke Confirmed Orders)
     * - Hubungkan Customer ID (pakai pelangganan yang ada atau buat baru sambil pertahankan Prospect ID)
     * - TIDAK mencatat omzet realisasi (omzet hanya dari Invoice POSTED Accounting!)
     */
    public function validateClosing(int $oppId, string $decision, ?float $validatedValue, ?string $closingDate, string $notes, int $validatorId): array
    {
        if (!in_array($decision, ['VALIDATED', 'REJECTED'], true)) {
            return ['status' => 'error', 'message' => 'Keputusan validasi closing tidak valid.'];
        }
        $opp = $this->db->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
        if (!$opp || $opp->closing_validation_status !== 'PENDING') {
            return ['status' => 'error', 'message' => 'Opportunity tidak dalam status Pending Validation.'];
        }

        if ($decision === 'REJECTED') {
            $this->db->where('id', $oppId)->update('mkt_opportunities', [
                'closing_validation_status' => 'REJECTED',
                'closing_validated_by'      => $validatorId,
                'closing_validated_at'      => date('Y-m-d H:i:s'),
                'closing_notes'             => $notes,
                'updated_by'                => $validatorId,
            ]);
            $this->mkt_sys->logHistory('closing', $oppId, 'closing_rejected', 'closing_validation_status', 'PENDING', 'REJECTED', null, $notes, $validatorId, $oppId, (int)$opp->prospect_id);
            return ['status' => 'success', 'message' => "Pengajuan Closing {$opp->opportunity_code} ditolak dan tetap berada di pipeline aktif."];
        }

        // Atomik: link/buat Customer ID, update Opportunity CLOSED-WON, salin confirmed_qty, & catat histori/snapshot
        $this->db->trans_start();
        $customerId = $this->_ensureCustomerForProspect((int)$opp->prospect_id, (int)$opp->marketing_owner_id);
        $finalVal   = ($validatedValue !== null && $validatedValue > 0) ? $validatedValue : (float)($opp->closing_validated_value ?: $opp->opportunity_value);
        $finalDate  = $closingDate ?: ($opp->closing_date ?: date('Y-m-d'));

        $this->db->where('id', $oppId)->update('mkt_opportunities', [
            'funnel_status'             => 'CLOSED-WON',
            'closing_probability'       => 100.00,
            'closing_validation_status' => 'VALIDATED',
            'closing_validated_by'      => $validatorId,
            'closing_validated_at'      => date('Y-m-d H:i:s'),
            'closing_validated_value'   => $finalVal,
            'closing_date'              => $finalDate,
            'closing_notes'             => $notes ?: $opp->closing_notes,
            'customer_id'               => $customerId,
            'updated_by'                => $validatorId,
        ]);

        // Pindahkan rencana_qty -> confirmed_qty (keluar dari open demand forecast, masuk Confirmed Orders)
        $this->db->query(
            "UPDATE mkt_opportunity_lines SET confirmed_qty = rencana_qty, status_kebutuhan = 'Terkonfirmasi', updated_by = ? WHERE opportunity_id = ? AND deleted = 0",
            [$validatorId, $oppId]
        );
        $this->db->where('opportunity_id', $oppId)->update('mkt_delivery_schedules', ['status' => 'Confirmed']);

        $this->mkt_sys->logHistory(
            'closing',
            $oppId,
            'closing_validated_won',
            'funnel_status',
            $opp->funnel_status,
            'CLOSED-WON',
            [
                'validated_value' => $finalVal,
                'closing_date'    => $finalDate,
                'customer_id'     => $customerId,
                'note'            => 'Omzet aktual tetap menunggu Invoice POSTED dari Accounting (Spec M).',
            ],
            $notes,
            $validatorId,
            $oppId,
            (int)$opp->prospect_id
        );
        $this->mkt_sys->recordForecastSnapshot($oppId, 'closed_won_validated', $validatorId);
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return ['status' => 'error', 'message' => 'Gagal memvalidasi Closing karena gangguan transaksi database.'];
        }

        return [
            'status'  => 'success',
            'message' => "Closing {$opp->opportunity_code} VALIDATED (CLOSED-WON). Keluar dari pipeline aktif, Customer ID #{$customerId} tertaut, dan Confirmed Orders tercatat. Omzet aktual akan otomatis masuk setelah Invoice POSTED diinput Accounting.",
        ];
    }

    private function _ensureCustomerForProspect(int $prospectId, int $ownerId): ?int
    {
        $existing = $this->db->where(['idcalonpelanggan' => $prospectId, 'deleted' => 0])
            ->order_by('id', 'DESC')->limit(1)->get('pelangganan')->row();
        if ($existing) {
            return (int)$existing->id;
        }
        $prospect = $this->db->get_where('calonpelanggan', ['id' => $prospectId])->row();
        if (!$prospect) {
            return null;
        }
        $maxRow = $this->db->select_max('id')->get('pelangganan')->row();
        $nextNo = ($maxRow && $maxRow->id) ? ((int)$maxRow->id + 1) : 1;
        $kodeCust = sprintf('CUST/%s/%04d', date('Y'), $nextNo);

        // Isi default aman untuk semua kolom legacy NOT NULL pada tabel pelangganan (hindari error MySQL STRICT mode)
        $candidate = [
            'idcalonpelanggan'  => $prospectId,
            'kodecaloncustomer' => (string)($prospect->kodecaloncustomer ?? ''),
            'kodecustomer'      => $kodeCust,
            'namapelanggan'     => (string)($prospect->namacaloncustomer ?? 'Customer'),
            'tanggalregistrasi' => date('Y-m-d'),
            'nik'               => '-',
            'nonpwp'            => '-',
            'namanpwp'          => (string)($prospect->namacaloncustomer ?? '-'),
            'jenisfakturpajak'  => 0,
            'syaratpembayaran'  => 0,
            'pengirimandokumen' => '-',
            'statuspiutang'     => '-',
            'limitpiutang'      => 0,
            'alamatpengiriman'  => (string)($prospect->alamatcaloncustomer ?? ''),
            'alamatpenagihan'   => (string)($prospect->alamatcaloncustomer ?? ''),
            'keterangan'        => 'Auto-linked dari Validasi CLOSED-WON Sistem Marketing',
            'pengguna_id'       => $ownerId,
            'deleted'           => 0,
        ];
        $tableFields = $this->db->list_fields('pelangganan');
        $insertData  = !empty($tableFields) ? array_intersect_key($candidate, array_flip($tableFields)) : $candidate;
        $this->db->insert('pelangganan', $insertData);
        $newCustId = (int)$this->db->insert_id();
        if ($this->db->field_exists('lifecycle_status', 'calonpelanggan')) {
            $this->db->where('id', $prospectId)->update('calonpelanggan', ['lifecycle_status' => 'Customer']);
        }
        return $newCustId;
    }

    /**
     * Opsional: Impor prospek aktif dari tabel lama marketing_target_penjualan ke mkt_opportunities.
     */
    public function importLegacyTargets(int $userId): array
    {
        if (!$this->db->table_exists('marketing_target_penjualan')) {
            return ['status' => 'error', 'message' => 'Tabel marketing_target_penjualan tidak ditemukan.'];
        }
        $legacyRows = $this->db->where(['deleted' => 0, 'is_achieved' => 0])
            ->order_by('id', 'DESC')->limit(200)->get('marketing_target_penjualan')->result();

        $imported = 0;
        $skipped  = 0;
        foreach ($legacyRows as $row) {
            $already = $this->db->where(['legacy_target_id' => $row->id, 'deleted' => 0])->count_all_results('mkt_opportunities') > 0;
            if ($already) {
                $skipped++;
                continue;
            }
            // Cari prospect berdasarkan nama instansi
            $prospect = $this->db->where('deleted', 0)
                ->where('LOWER(TRIM(namacaloncustomer)) =', strtolower(trim((string)$row->nama_instansi)))
                ->limit(1)->get('calonpelanggan')->row();
            if (!$prospect) {
                $skipped++;
                continue;
            }
            $stMap = ['hot' => 'HOT', 'warm' => 'WARM', 'cold' => 'COOL', 'cool' => 'COOL'];
            $st = $stMap[strtolower((string)$row->status_funnel)] ?? 'COOL';
            $res = $this->createOpportunity([
                'prospect_id'           => (int)$prospect->id,
                'marketing_owner_id'    => (int)$row->marketing_id,
                'title'                 => trim($row->nama_unit ?: $row->nama_instansi),
                'funnel_status'         => $st === 'HOT' ? 'WARM' : $st, // mulai WARM jika belum ada next_action
                'opportunity_value'     => (float)$row->harga_jual,
                'expected_closing_date' => $row->estimasi_closing ?: date('Y-m-t'),
                'notes'                 => 'Impor dari Target Penjualan #' . $row->id,
                'legacy_target_id'      => (int)$row->id,
            ], [[
                'nama_produk'            => $row->nama_unit ?: 'Produk',
                'rencana_qty'            => 1,
                'est_unit_price'         => (float)$row->harga_jual,
                'target_order_date'      => $row->estimasi_closing ?: date('Y-m-t'),
                'expected_delivery_date' => $row->estimasi_closing ?: date('Y-m-t'),
            ]], $userId);
            if ($res['status'] === 'success') {
                $imported++;
            } else {
                $skipped++;
            }
        }
        return ['status' => 'success', 'message' => "Impor selesai: {$imported} Opportunity baru dibuat, {$skipped} dilewati (sudah ada atau nama instansi belum cocok di Calon Pelanggan)."];
    }
}
