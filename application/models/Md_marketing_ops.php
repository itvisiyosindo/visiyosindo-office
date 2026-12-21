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

    // =========================================================================
    // D1. WEEKLY PLAN & TRANSFER REQUEST
    // =========================================================================

    public function applyDueTransfers(): void
    {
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
            ->join('calonpelangganpic pic', 'pic.id = wp.pic_id', 'left')
            ->join('mkt_opportunities o', 'o.id = wp.opportunity_id', 'left')
            ->join('mkt_transfer_requests tr', 'tr.weekly_plan_id = wp.id', 'left')
            ->where('wp.deleted', 0);

        if (!empty($filters['tahun'])) {
            $this->db->where('wp.tahun', (int)$filters['tahun']);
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
        if (!empty($filters['approved_unrealized_only'])) {
            $this->db->where('wp.status', 'Approved');
            $this->db->where('wp.realized_activity_id IS NULL', null, false);
        }

        return $this->db->order_by('wp.planned_date', 'DESC')->order_by('wp.id', 'DESC')->get()->result_array();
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
        $produkTopik   = trim((string)($data['produk_topik'] ?? ''));
        $objective     = trim((string)($data['objective'] ?? ''));

        $dt = $this->_parseValidDate($plannedDate);
        if ($prospectId <= 0 || $picId <= 0 || !$dt || $activityType === '' || $produkTopik === '' || $objective === '') {
            return ['status' => 'error', 'message' => 'Prospect, PIC, Tanggal Rencana (YYYY-MM-DD valid), Jenis Aktivitas, Produk/Topik, dan Objective wajib diisi.'];
        }
        $tahun = (int)$dt->format('o');
        $mingguKe = (int)$dt->format('W');
        $weekStart = (clone $dt)->modify('monday this week')->format('Y-m-d');
        $weekEnd   = (clone $dt)->modify('sunday this week')->format('Y-m-d');

        $payload = [
            'tahun'          => $tahun,
            'minggu_ke'      => $mingguKe,
            'week_start_date'=> $weekStart,
            'week_end_date'  => $weekEnd,
            'marketing_id'   => $marketingId,
            'prospect_id'    => $prospectId,
            'pic_id'         => $picId,
            'opportunity_id' => $opportunityId,
            'activity_type'  => $activityType,
            'id_barang'      => !empty($data['id_barang']) ? (int)$data['id_barang'] : null,
            'produk_topik'   => $produkTopik,
            'objective'      => $objective,
            'expected_output'=> trim((string)($data['expected_output'] ?? '')),
            'planned_date'   => $plannedDate,
            'planned_time'   => !empty($data['planned_time']) ? $data['planned_time'] : null,
            'updated_by'     => $userId,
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

        $this->mkt_sys->logHistory(
            'plan',
            $planId,
            $submitNow ? 'plan_submitted' : 'plan_saved',
            'status',
            null,
            $payload['status'],
            ['plan_code' => $planCode, 'planned_date' => $plannedDate, 'activity_type' => $activityType],
            null,
            $userId,
            $opportunityId,
            $prospectId
        );

        $msg = "Weekly Plan {$planCode} berhasil disimpan" . ($submitNow ? ' dan dikirim ke approval GM.' : ' sebagai Draft.');
        if ($transferCreated) {
            $msg .= ' Transfer Request ke GM otomatis dibuat karena Opportunity milik marketing lain (owner lama tetap pemilik resmi sampai disetujui GM).';
        }
        return ['status' => 'success', 'message' => $msg, 'plan_id' => $planId, 'plan_code' => $planCode, 'transfer_id' => $transferId];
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
        $oldStatus = $plan->status;
        $this->db->where('id', $planId)->update('mkt_weekly_plans', [
            'status'         => $decision,
            'approved_by'    => $gmId,
            'approved_at'    => date('Y-m-d H:i:s'),
            'approval_notes' => $notes,
            'updated_by'     => $gmId,
        ]);

        $this->mkt_sys->logHistory(
            'plan',
            $planId,
            'plan_' . strtolower($decision),
            'status',
            $oldStatus,
            $decision,
            ['plan_code' => $plan->plan_code],
            $notes,
            $gmId,
            $plan->opportunity_id ? (int)$plan->opportunity_id : null,
            (int)$plan->prospect_id
        );

        return ['status' => 'success', 'message' => "Weekly Plan {$plan->plan_code} diubah ke status {$decision}."];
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
    // D2. DAILY ACTIVITY & VERIFICATION WORKFLOW
    // =========================================================================

    public function getDailyActivities(array $filters = []): array
    {
        $this->db->select('
            a.*,
            wp.plan_code, wp.planned_date,
            c.namacaloncustomer AS prospect_nama,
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
            $this->db->where('a.opportunity_id', (int)$filters['opportunity_id']);
        }
        if (!empty($filters['lead_status'])) {
            $this->db->where('a.lead_status', strtoupper((string)$filters['lead_status']));
        }

        $rows = $this->db->order_by('a.actual_date', 'DESC')->order_by('a.id', 'DESC')->get()->result_array();
        if (!empty($rows) && $this->db->table_exists('mkt_daily_activity_items')) {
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
     * Ambil konteks Prospect untuk form Daily Activity: PIC aktif, Opportunity non-closed (beserta product lines),
     * serta status COOL/WARM/HOT & kebutuhan produk dari Daily Activity terakhir agar marketing tidak ketik ulang.
     */
    public function getProspectActivityContext(int $prospectId): array
    {
        $hasActive = $this->db->field_exists('is_active', 'calonpelangganpic');
        $picQ = $this->db->select('id, namapic, jabatanpic, teleponpic' . ($hasActive ? ', is_active' : ''))
            ->from('calonpelangganpic')
            ->where('idpic', $prospectId)
            ->where('deleted', 0);
        if ($hasActive) {
            $picQ->where('is_active', 1);
        }
        $pics = $picQ->order_by('namapic', 'ASC')->get()->result_array();

        $opps = $this->db->select('o.id, o.opportunity_code, o.title, o.funnel_status, o.marketing_owner_id, p.nama AS owner_nama')
            ->from('mkt_opportunities o')
            ->join('pengguna p', 'p.pengguna_id = o.marketing_owner_id', 'left')
            ->where('o.prospect_id', $prospectId)
            ->where('o.deleted', 0)
            ->where_in('o.funnel_status', Marketing_kpi_engine::LEAD_STATUSES)
            ->order_by("FIELD(o.funnel_status, 'HOT', 'WARM', 'COOL')", 'ASC', false)
            ->order_by('o.id', 'DESC')
            ->get()
            ->result_array();

        if (!empty($opps)) {
            $oppIds = array_column($opps, 'id');
            $lineRows = $this->db->select('opportunity_id, id_barang, nama_produk, uom, rencana_qty AS qty')
                ->from('mkt_opportunity_lines')
                ->where_in('opportunity_id', $oppIds)
                ->where('deleted', 0)
                ->order_by('id', 'ASC')
                ->get()
                ->result_array();
            $lineMap = [];
            foreach ($lineRows as $lr) {
                $lineMap[(int)$lr['opportunity_id']][] = $lr;
            }
            foreach ($opps as &$o) {
                $o['lines'] = $lineMap[(int)$o['id']] ?? [];
            }
            unset($o);
        }

        $lastAct = $this->db->select('id, lead_status')
            ->from('mkt_daily_activities')
            ->where('prospect_id', $prospectId)
            ->where('deleted', 0)
            ->where('verification_status !=', 'Rejected')
            ->where('execution_category !=', 'Not Realized')
            ->where("lead_status IS NOT NULL AND lead_status <> ''", null, false)
            ->order_by('actual_date', 'DESC')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get()
            ->row_array();

        $lastItems = [];
        if ($lastAct && $this->db->table_exists('mkt_daily_activity_items')) {
            $lastItems = $this->db->select('id_barang, nama_produk, uom, qty')
                ->from('mkt_daily_activity_items')
                ->where('activity_id', (int)$lastAct['id'])
                ->order_by('id', 'ASC')
                ->get()
                ->result_array();
        }

        return [
            'pics'             => $pics,
            'opportunities'    => $opps,
            'last_lead_status' => $lastAct ? strtoupper((string)$lastAct['lead_status']) : null,
            'last_items'       => $lastItems,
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

        $planId        = !empty($data['plan_id']) ? (int)$data['plan_id'] : null;
        $prospectId    = (int)($data['prospect_id'] ?? 0);
        $opportunityId = !empty($data['opportunity_id']) ? (int)$data['opportunity_id'] : null;
        // Pertahankan link Opportunity saat edit jika form belum sempat memuat ulang dropdown Opportunity
        if ($id > 0 && $opportunityId === null && !empty($existing->opportunity_id)) {
            $opportunityId = (int)$existing->opportunity_id;
        }
        $actualDate    = trim((string)($data['actual_date'] ?? ''));
        $activityType  = trim((string)($data['activity_type'] ?? ''));
        $execCategory  = trim((string)($data['execution_category'] ?? ($planId ? 'Planned' : 'Unplanned')));
        $resultSummary = trim((string)($data['result_summary'] ?? ''));
        $leadStatusRaw = strtoupper(trim((string)($data['lead_status'] ?? '')));

        $validCats = ['Planned', 'Rescheduled', 'Replaced', 'Not Realized', 'Unplanned', 'Additional'];
        if (!in_array($execCategory, $validCats, true)) {
            $execCategory = $planId ? 'Planned' : 'Unplanned';
        }

        // Spec D2: Unplanned/Additional tidak boleh membawa Plan ID; Planned wajib memiliki Approved Plan ID
        $isOnSchedule = 0;
        $plan = null;
        if ($planId) {
            $plan = $this->db->get_where('mkt_weekly_plans', ['id' => $planId, 'deleted' => 0])->row();
            if (!$plan || $plan->status !== 'Approved') {
                return ['status' => 'error', 'message' => 'Plan ID harus merujuk pada Weekly Plan berstatus Approved.'];
            }
            // Anti-double-counting: 1 Plan ID hanya dapat direalisasikan 1 kali (kecuali edit record yang sama)
            $dupQ = $this->db->where('plan_id', $planId)
                ->where('deleted', 0)
                ->where('verification_status !=', 'Rejected')
                ->where('execution_category !=', 'Not Realized');
            if ($id > 0) {
                $dupQ->where('id !=', $id);
            }
            if ($execCategory !== 'Not Realized' && $dupQ->count_all_results('mkt_daily_activities') > 0) {
                return ['status' => 'error', 'message' => "Weekly Plan {$plan->plan_code} sudah memiliki realisasi Daily Activity aktif (anti penghitungan ganda, Spec D2)."];
            }
            if ($prospectId <= 0) {
                $prospectId = (int)$plan->prospect_id;
            }
            if ($opportunityId === null && !empty($plan->opportunity_id)) {
                $opportunityId = (int)$plan->opportunity_id;
            }
            if (in_array($execCategory, ['Unplanned', 'Additional'], true)) {
                $execCategory = 'Planned';
            }
            $isOnSchedule = ($execCategory === 'Planned' && $actualDate === $plan->planned_date) ? 1 : 0;
        } else {
            if (!in_array($execCategory, ['Unplanned', 'Additional'], true)) {
                $execCategory = 'Unplanned';
            }
        }

        if ($prospectId <= 0 || !$this->_parseValidDate($actualDate) || $activityType === '' || $resultSummary === '') {
            return ['status' => 'error', 'message' => 'Prospect, Tanggal Aktual (YYYY-MM-DD valid), Jenis Aktivitas, dan Hasil Pembahasan wajib diisi.'];
        }

        // Status prospek COOL / WARM / HOT wajib untuk aktivitas aktual (opsional bila Not Realized)
        $leadStatus = in_array($leadStatusRaw, Marketing_kpi_engine::LEAD_STATUSES, true) ? $leadStatusRaw : null;
        if ($execCategory !== 'Not Realized' && $leadStatus === null) {
            return ['status' => 'error', 'message' => 'Status prospek (COOL / WARM / HOT) wajib dipilih.'];
        }

        // Normalisasi & validasi multi-produk + qty kebutuhan (gabung duplikat produk yang sama)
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

        $mergedItems = [];
        foreach ($rawItems as $ri) {
            $bid  = !empty($ri['id_barang']) ? (int)$ri['id_barang'] : null;
            $name = trim((string)($ri['nama_produk'] ?? ''));
            $uom  = trim((string)($ri['uom'] ?? ''));
            $kat  = 'Lainnya';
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
            if (!isset($ri['qty']) || $ri['qty'] === '' || !is_numeric($ri['qty']) || (float)$ri['qty'] <= 0) {
                return ['status' => 'error', 'message' => "Jumlah kebutuhan (Qty) untuk produk '{$name}' wajib lebih dari 0."];
            }
            $qty = round((float)$ri['qty'], 2);
            $uom = $uom !== '' ? $uom : 'unit';
            $key = $bid ? ('b_' . $bid) : ('n_' . strtolower($name));
            if (isset($mergedItems[$key])) {
                $mergedItems[$key]['qty'] = round($mergedItems[$key]['qty'] + $qty, 2);
            } else {
                $mergedItems[$key] = [
                    'id_barang'   => $bid,
                    'nama_produk' => $name,
                    'kategori'    => $kat,
                    'uom'         => $uom,
                    'qty'         => $qty,
                ];
            }
        }
        $cleanItems = array_values($mergedItems);

        if ($execCategory !== 'Not Realized' && $leadStatus === 'HOT' && empty($cleanItems) && !$opportunityId) {
            return ['status' => 'error', 'message' => 'Untuk status HOT, minimal pilih 1 produk beserta jumlah kebutuhannya agar otomatis masuk ke Pipeline.'];
        }

        $produkTopik = !empty($cleanItems)
            ? Marketing_kpi_engine::summarizeActivityItems($cleanItems, 200)
            : trim((string)($data['produk_topik'] ?? ''));
        $firstIdBarang = (!empty($cleanItems) && !empty($cleanItems[0]['id_barang']))
            ? (int)$cleanItems[0]['id_barang']
            : (!empty($data['id_barang']) ? (int)$data['id_barang'] : null);

        // Spec D2: 3 peran terpisah (Marketing Assignment, Activity Owner, Follow-up Owner)
        $activityOwnerId = !empty($data['activity_owner_id']) ? (int)$data['activity_owner_id'] : $userId;
        $followupOwnerId = !empty($data['followup_owner_id']) ? (int)$data['followup_owner_id'] : $activityOwnerId;
        $assignmentId    = !empty($data['marketing_assignment_id']) ? (int)$data['marketing_assignment_id'] : $activityOwnerId;
        if ($opportunityId) {
            $oppRef = $this->db->get_where('mkt_opportunities', ['id' => $opportunityId, 'deleted' => 0])->row();
            if ($oppRef) {
                $assignmentId = (int)$oppRef->marketing_owner_id;
            }
        }

        $isActualContact = ($execCategory === 'Not Realized') ? 0 : (isset($data['is_actual_contact']) ? (int)(bool)$data['is_actual_contact'] : 1);

        // Cek status prospek sebelumnya (untuk audit progression COOL -> WARM -> HOT pada KPI E3)
        $prevQ = $this->db->select('lead_status')
            ->from('mkt_daily_activities')
            ->where('prospect_id', $prospectId)
            ->where('deleted', 0)
            ->where('verification_status !=', 'Rejected')
            ->where('execution_category !=', 'Not Realized')
            ->where("lead_status IS NOT NULL AND lead_status <> ''", null, false);
        if ($id > 0) {
            $prevQ->where('id !=', $id);
        }
        $prevAct = $prevQ->order_by('actual_date', 'DESC')->order_by('id', 'DESC')->limit(1)->get()->row();
        $prevLeadStatus = $prevAct ? strtoupper((string)$prevAct->lead_status) : null;

        $payload = [
            'plan_id'                 => $planId,
            'prospect_id'             => $prospectId,
            'opportunity_id'          => $opportunityId,
            'marketing_assignment_id' => $assignmentId,
            'activity_owner_id'       => $activityOwnerId,
            'followup_owner_id'       => $followupOwnerId,
            'actual_date'             => $actualDate,
            'actual_time'             => !empty($data['actual_time']) ? $data['actual_time'] : null,
            'actual_pic_id'           => !empty($data['actual_pic_id']) ? (int)$data['actual_pic_id'] : null,
            'actual_pic_name'         => trim((string)($data['actual_pic_name'] ?? '')),
            'activity_type'           => $activityType,
            'execution_category'      => $execCategory,
            'is_on_schedule'          => $isOnSchedule,
            'is_actual_contact'       => $isActualContact,
            'id_barang'               => $firstIdBarang,
            'produk_topik'            => $produkTopik,
            'lead_status'             => $leadStatus,
            'result_summary'          => $resultSummary,
            'customer_response'       => trim((string)($data['customer_response'] ?? '')),
            'next_action'             => trim((string)($data['next_action'] ?? '')),
            'next_followup_date'      => !empty($data['next_followup_date']) ? $data['next_followup_date'] : null,
            'evidence_notes'          => trim((string)($data['evidence_notes'] ?? '')),
            'verification_status'     => 'Submitted',
            'updated_by'              => $userId,
        ];
        if ($evidencePath !== null) {
            $payload['evidence_path'] = $evidencePath;
        }

        $this->db->trans_start();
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

        // Simpan detail multi-produk & qty kebutuhan
        if ($this->db->table_exists('mkt_daily_activity_items')) {
            $this->db->where('activity_id', $actId)->delete('mkt_daily_activity_items');
            if (!empty($cleanItems)) {
                $itemBatch = [];
                foreach ($cleanItems as $ci) {
                    $itemBatch[] = [
                        'activity_id' => $actId,
                        'id_barang'   => $ci['id_barang'],
                        'nama_produk' => $ci['nama_produk'],
                        'uom'         => $ci['uom'],
                        'qty'         => $ci['qty'],
                    ];
                }
                $this->db->insert_batch('mkt_daily_activity_items', $itemBatch);
            }
        }

        // Auto-sync Pipeline: HOT otomatis masuk Pipeline; turun ke COOL/WARM keluar dari Pipeline aktif
        $pipelineNote = '';
        if ($execCategory !== 'Not Realized' && $leadStatus !== null) {
            $probMaster = $this->mkt_sys->getProbabilityMaster();
            if ($leadStatus === 'HOT' && !$opportunityId) {
                $expDate  = date('Y-m-t', strtotime($actualDate));
                $expMonth = substr($expDate, 0, 7);
                $cust     = $this->db->where(['idcalonpelanggan' => $prospectId, 'deleted' => 0])
                    ->order_by('id', 'DESC')->limit(1)->get('pelangganan')->row();
                $prospectRow = $this->db->select('namacaloncustomer')->get_where('calonpelanggan', ['id' => $prospectId])->row();
                $oppTitle = $produkTopik !== ''
                    ? mb_strimwidth($produkTopik, 0, 180, '...')
                    : ('Peluang ' . ($prospectRow ? $prospectRow->namacaloncustomer : ('Prospect #' . $prospectId)));

                $this->db->insert('mkt_opportunities', [
                    'opportunity_code'       => $this->_tempCode('OP'),
                    'prospect_id'            => $prospectId,
                    'customer_id'            => $cust ? (int)$cust->id : null,
                    'pic_id'                 => $payload['actual_pic_id'],
                    'marketing_owner_id'     => $assignmentId,
                    'title'                  => $oppTitle,
                    'funnel_status'          => 'HOT',
                    'closing_probability'    => $probMaster['HOT'] ?? 0.0,
                    'opportunity_value'      => 0.00,
                    'expected_closing_date'  => $expDate,
                    'expected_closing_month' => $expMonth,
                    'next_action'            => $payload['next_action'],
                    'next_followup_date'     => $payload['next_followup_date'],
                    'notes'                  => "Otomatis masuk Pipeline dari Daily Activity {$actCode}",
                    'created_by'             => $userId,
                    'updated_by'             => $userId,
                ]);
                $oppId   = (int)$this->db->insert_id();
                $oppCode = $this->_finalizeCode('mkt_opportunities', 'opportunity_code', $oppId, 'OP');
                $this->db->where('id', $actId)->update('mkt_daily_activities', ['opportunity_id' => $oppId]);
                $opportunityId = $oppId;

                foreach ($cleanItems as $ci) {
                    $this->saveOpportunityLine($oppId, [
                        'id_barang'              => $ci['id_barang'],
                        'nama_produk'            => $ci['nama_produk'],
                        'kategori'               => $ci['kategori'],
                        'uom'                    => $ci['uom'],
                        'rencana_qty'            => $ci['qty'],
                        'est_unit_price'         => 0,
                        'target_order_date'      => $expDate,
                        'expected_delivery_date' => $expDate,
                        'last_confirmation_date' => $actualDate,
                        'last_activity_id'       => $actId,
                    ], "Otomatis dari Daily Activity {$actCode}", $userId, false);
                }

                $this->mkt_sys->logHistory(
                    'opportunity',
                    $oppId,
                    'opportunity_created',
                    'funnel_status',
                    $prevLeadStatus,
                    'HOT',
                    ['opportunity_code' => $oppCode, 'source_activity' => $actCode, 'expected_closing_month' => $expMonth],
                    "Otomatis masuk Pipeline dari Daily Activity {$actCode}",
                    $userId,
                    $oppId,
                    $prospectId
                );
                $this->mkt_sys->recordForecastSnapshot($oppId, 'created_from_daily_activity', $userId);
                $pipelineNote = " Peluang HOT otomatis masuk ke Pipeline ({$oppCode}).";
            } elseif ($opportunityId) {
                $opp = $this->db->get_where('mkt_opportunities', ['id' => $opportunityId, 'deleted' => 0])->row();
                if ($opp && !($opp->funnel_status === 'CLOSED-WON' && $opp->closing_validation_status === 'VALIDATED') && $opp->funnel_status !== 'CLOSED-LOST') {
                    $oldOppStatus = strtoupper((string)$opp->funnel_status);
                    if ($oldOppStatus !== $leadStatus) {
                        $newProb = $probMaster[$leadStatus] ?? 0.0;
                        $this->db->where('id', $opportunityId)->update('mkt_opportunities', [
                            'funnel_status'       => $leadStatus,
                            'closing_probability' => $newProb,
                            'updated_by'          => $userId,
                        ]);
                        $this->mkt_sys->logHistory(
                            'opportunity',
                            $opportunityId,
                            'funnel_change',
                            'funnel_status',
                            $oldOppStatus,
                            $leadStatus,
                            ['old_probability' => (float)$opp->closing_probability, 'new_probability' => $newProb, 'source_activity' => $actCode],
                            "Diperbarui dari Daily Activity {$actCode}",
                            $userId,
                            $opportunityId,
                            $prospectId
                        );
                        $this->mkt_sys->recordForecastSnapshot($opportunityId, "daily_activity_{$oldOppStatus}_to_{$leadStatus}", $userId);
                        $pipelineNote = ($leadStatus === 'HOT')
                            ? " Opportunity {$opp->opportunity_code} masuk kembali ke Pipeline (HOT)."
                            : " Opportunity {$opp->opportunity_code} turun ke {$leadStatus} dan keluar dari Pipeline aktif.";
                    }
                    if (!empty($cleanItems)) {
                        $this->_syncOpportunityLinesFromActivity($opportunityId, $cleanItems, $actId, $actCode, $actualDate, $userId, $opp);
                        if ($pipelineNote === '' && $leadStatus === 'HOT') {
                            $pipelineNote = " Kebutuhan produk Opportunity {$opp->opportunity_code} di Pipeline ikut tersinkron.";
                        }
                    }
                }
            }

            if ($prevLeadStatus !== $leadStatus) {
                $this->mkt_sys->logHistory(
                    'activity',
                    $actId,
                    'lead_status_change',
                    'lead_status',
                    $prevLeadStatus,
                    $leadStatus,
                    ['activity_code' => $actCode, 'item_count' => count($cleanItems)],
                    "Update status prospek melalui Daily Activity {$actCode}",
                    $userId,
                    $opportunityId,
                    $prospectId
                );
            }
        }

        $this->mkt_sys->logHistory(
            'activity',
            $actId,
            'activity_submitted',
            'verification_status',
            null,
            'Submitted',
            ['activity_code' => $actCode, 'plan_id' => $planId, 'execution_category' => $execCategory, 'lead_status' => $leadStatus],
            null,
            $userId,
            $opportunityId,
            $prospectId
        );

        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            return ['status' => 'error', 'message' => 'Gagal menyimpan Daily Activity karena gangguan transaksi database.'];
        }

        return [
            'status'         => 'success',
            'message'        => "Daily Activity {$actCode} berhasil dikirim (Pending Verification — belum masuk KPI final sebelum diverifikasi).{$pipelineNote}",
            'activity_id'    => $actId,
            'opportunity_id' => $opportunityId,
        ];
    }

    /**
     * Sinkronkan daftar produk & qty dari Daily Activity ke mkt_opportunity_lines
     * tanpa menimpa estimasi harga, status budget, dan jadwal delivery yang sudah dilengkapi di Pipeline.
     */
    private function _syncOpportunityLinesFromActivity(int $oppId, array $items, int $actId, string $actCode, string $actualDate, int $userId, $opp): void
    {
        $existingLines = $this->db->where(['opportunity_id' => $oppId, 'deleted' => 0])
            ->order_by('id', 'ASC')
            ->get('mkt_opportunity_lines')
            ->result();

        $byBarang = [];
        $byName   = [];
        foreach ($existingLines as $ln) {
            if (!empty($ln->id_barang)) {
                $byBarang[(int)$ln->id_barang][] = $ln;
            }
            $byName[strtolower(trim((string)$ln->nama_produk))][] = $ln;
        }

        $matchedIds = [];
        foreach ($items as $it) {
            $match = null;
            if (!empty($it['id_barang']) && !empty($byBarang[(int)$it['id_barang']])) {
                foreach ($byBarang[(int)$it['id_barang']] as $cand) {
                    if (!isset($matchedIds[(int)$cand->id])) {
                        $match = $cand;
                        break;
                    }
                }
            }
            if (!$match) {
                $nk = strtolower(trim((string)$it['nama_produk']));
                if (!empty($byName[$nk])) {
                    foreach ($byName[$nk] as $cand) {
                        if (!isset($matchedIds[(int)$cand->id])) {
                            $match = $cand;
                            break;
                        }
                    }
                }
            }

            if ($match) {
                $matchedIds[(int)$match->id] = true;
                $newQty = (float)$it['qty'];
                $newTotal = round($newQty * (float)$match->est_unit_price, 2);
                $this->db->where('id', (int)$match->id)->update('mkt_opportunity_lines', [
                    'rencana_qty'            => $newQty,
                    'est_total_value'        => $newTotal,
                    'uom'                    => $it['uom'],
                    'last_confirmation_date' => $actualDate,
                    'last_activity_id'       => $actId,
                    'updated_by'             => $userId,
                ]);
                if (abs((float)$match->rencana_qty - $newQty) > 0.001) {
                    $this->mkt_sys->logHistory(
                        'opportunity_line',
                        (int)$match->id,
                        'qty_change',
                        'rencana_qty',
                        $match->rencana_qty,
                        $newQty,
                        ['nama_produk' => $match->nama_produk, 'source_activity' => $actCode],
                        "Sinkron qty dari Daily Activity {$actCode}",
                        $userId,
                        $oppId,
                        (int)$opp->prospect_id
                    );
                }
            } else {
                $expDate = $opp->expected_closing_date ?: date('Y-m-t', strtotime($actualDate));
                $this->saveOpportunityLine($oppId, [
                    'id_barang'              => $it['id_barang'],
                    'nama_produk'            => $it['nama_produk'],
                    'kategori'               => $it['kategori'] ?? 'Lainnya',
                    'uom'                    => $it['uom'],
                    'rencana_qty'            => $it['qty'],
                    'est_unit_price'         => 0,
                    'target_order_date'      => $expDate,
                    'expected_delivery_date' => $expDate,
                    'last_confirmation_date' => $actualDate,
                    'last_activity_id'       => $actId,
                ], "Tambah kebutuhan dari Daily Activity {$actCode}", $userId, false);
            }
        }

        // Hapus (soft-delete) line yang tidak lagi ada pada daftar kebutuhan terbaru
        foreach ($existingLines as $ln) {
            if (!isset($matchedIds[(int)$ln->id])) {
                $this->db->where('id', (int)$ln->id)->update('mkt_opportunity_lines', [
                    'deleted'    => 1,
                    'updated_by' => $userId,
                ]);
                $this->mkt_sys->logHistory(
                    'opportunity_line',
                    (int)$ln->id,
                    'line_removed',
                    'deleted',
                    '0',
                    '1',
                    ['nama_produk' => $ln->nama_produk, 'source_activity' => $actCode],
                    "Dihapus saat sinkron Daily Activity {$actCode}",
                    $userId,
                    $oppId,
                    (int)$opp->prospect_id
                );
            }
        }

        $this->_recalcOpportunityValue($oppId, $userId, true);
        $this->mkt_sys->recordForecastSnapshot($oppId, 'synced_from_daily_activity', $userId);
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

        // Jika Verified: tandai Plan ID terealisasi (kecuali Not Realized) & perbarui last_actual_contact_date pada Opportunity (Spec D2 & D3)
        if ($decision === 'Verified') {
            if (!empty($act->plan_id) && in_array($act->execution_category, ['Planned', 'Rescheduled', 'Replaced'], true)) {
                $this->db->where('id', (int)$act->plan_id)->update('mkt_weekly_plans', [
                    'realized_activity_id' => $activityId,
                ]);
            }
            if (!empty($act->opportunity_id) && (int)$act->is_actual_contact === 1 && $act->execution_category !== 'Not Realized') {
                $opp = $this->db->get_where('mkt_opportunities', ['id' => (int)$act->opportunity_id])->row();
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
            p.nama AS owner_nama,
            (SELECT COUNT(*) FROM mkt_opportunity_lines l WHERE l.opportunity_id = o.id AND l.deleted = 0) AS line_count,
            (SELECT COALESCE(SUM(l.rencana_qty), 0) FROM mkt_opportunity_lines l WHERE l.opportunity_id = o.id AND l.deleted = 0) AS total_rencana_qty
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
        if (!empty($filters['funnel_status'])) {
            if ($filters['funnel_status'] === 'ACTIVE') {
                $this->db->where_in('o.funnel_status', Marketing_kpi_engine::ACTIVE_FUNNEL_STATUSES);
            } elseif ($filters['funnel_status'] === 'PIPELINE') {
                $this->db->where_in('o.funnel_status', Marketing_kpi_engine::PIPELINE_STATUSES);
            } else {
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
        // Filter level produk/kategori/brand pada Opportunity Product Lines (Spec D4, F, H12)
        if (!empty($filters['kategori']) || !empty($filters['brand']) || !empty($filters['id_barang'])) {
            $subConds = ['lf.opportunity_id = o.id', 'lf.deleted = 0'];
            if (!empty($filters['kategori'])) {
                $subConds[] = 'lf.kategori = ' . $this->db->escape((string)$filters['kategori']);
            }
            if (!empty($filters['brand'])) {
                $subConds[] = 'lf.brand = ' . $this->db->escape((string)$filters['brand']);
            }
            if (!empty($filters['id_barang'])) {
                $subConds[] = 'lf.id_barang = ' . (int)$filters['id_barang'];
            }
            $this->db->where('EXISTS (SELECT 1 FROM mkt_opportunity_lines lf WHERE ' . implode(' AND ', $subConds) . ')', null, false);
        }

        $rows = $this->db->order_by('o.id', 'DESC')->get()->result_array();
        $threshold = (int)$this->mkt_sys->getConfigValue('overdue_days_threshold', 30);
        $today = date('Y-m-d');

        foreach ($rows as &$r) {
            $ov = Marketing_kpi_engine::evaluateFollowupOverdue(
                $r['last_actual_contact_date'] ?: null,
                $r['created_at'] ?: null,
                (string)$r['funnel_status'],
                $today,
                $threshold
            );
            $r['is_overdue']         = $ov['is_overdue'];
            $r['days_since_contact'] = $ov['days_since_contact'];
            $r['weighted_value']     = round((float)$r['opportunity_value'] * ((float)$r['closing_probability'] / 100.0), 2);
        }
        unset($r);
        return $rows;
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
        if (!in_array($newStatus, ['COOL', 'WARM', 'HOT', 'CLOSED-LOST'], true)) {
            return ['status' => 'error', 'message' => 'Status funnel tidak valid.'];
        }
        $opp = $this->db->get_where('mkt_opportunities', ['id' => $oppId, 'deleted' => 0])->row();
        if (!$opp) {
            return ['status' => 'error', 'message' => 'Opportunity tidak ditemukan.'];
        }
        if ($opp->funnel_status === 'CLOSED-WON' && $opp->closing_validation_status === 'VALIDATED') {
            return ['status' => 'error', 'message' => 'Opportunity yang sudah CLOSED-WON tervalidasi tidak dapat diubah status funnelnya.'];
        }
        if ($newStatus === 'HOT' && (trim($nextAction) === '' || empty($nextFollowupDate))) {
            return ['status' => 'error', 'message' => 'Opportunity HOT wajib memiliki Next Action dan Next Follow-up Date (Spec D3).'];
        }
        if ($newStatus === 'CLOSED-LOST' && trim($lossReason) === '') {
            return ['status' => 'error', 'message' => 'Alasan gagal (Loss Reason) wajib diisi saat menandai CLOSED-LOST (Spec D3/H10).'];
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
            $update['loss_reason'] = trim($lossReason);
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
        $unitPrice = max(0.0, (float)($data['est_unit_price'] ?? 0));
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

        $subtotal = max(0.0, (float)($data['subtotal'] ?? 0));
        $discount = max(0.0, (float)($data['discount'] ?? 0));
        $total    = isset($data['total_amount']) && (float)$data['total_amount'] > 0
            ? (float)$data['total_amount']
            : max(0.0, $subtotal - $discount);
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
        $val     = max(0.0, (float)($data['closing_validated_value'] ?? $opp->opportunity_value));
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
