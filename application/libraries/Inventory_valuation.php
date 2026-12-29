<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Inventory_valuation
 * Dual Costing Engine (Moving Average & FIFO per layer/batch) + Auto-Jurnal Persediaan & HPP
 */
class Inventory_valuation
{
    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        if (function_exists('get_instance')) {
            $this->CI = &get_instance();
            if ($this->CI && isset($this->CI->load)) {
                $this->CI->load->model('Md_acc_core', 'md_acc_core');
                $this->CI->load->model('Md_acc_inventory', 'md_acc_inventory');
                $this->CI->load->library('Accounting_engine', null, 'acc_engine');
            }
        }
    }

    /**
     * Pure Moving Average computation (unit-testable without DB).
     */
    public static function computeMovingAverage($oldQty, $oldValue, $inQty, $inUnitCost)
    {
        $oq   = max(0.0, (float) $oldQty);
        $ov   = max(0.0, (float) $oldValue);
        $iq   = max(0.0, (float) $inQty);
        $ic   = max(0.0, (float) $inUnitCost);
        $newQ = round($oq + $iq, 4);
        $newV = round($ov + ($iq * $ic), 2);
        $avg  = $newQ > 0 ? round($newV / $newQ, 4) : round($ic, 4);
        return ['qty' => $newQ, 'value' => $newV, 'avg_cost' => $avg];
    }

    /**
     * Pure FIFO layer consumption (unit-testable without DB).
     * $layers = array of ['id' => int, 'qty_sisa' => float, 'total_unit_cost_idr' => float] ordered oldest-first.
     */
    public static function consumeFifoLayers(array $layers, $qtyOut)
    {
        $need        = max(0.0, round((float) $qtyOut, 4));
        $remaining   = $need;
        $totalCost   = 0.0;
        $allocations = [];

        foreach ($layers as $ly) {
            if ($remaining <= 0.00001) {
                break;
            }
            $avail = round((float) ($ly['qty_sisa'] ?? 0), 4);
            if ($avail <= 0) {
                continue;
            }
            $take  = min($remaining, $avail);
            $ucost = (float) ($ly['total_unit_cost_idr'] ?? 0);
            $cost  = round($take * $ucost, 2);

            $allocations[] = [
                'id_layer'     => (int) ($ly['id'] ?? 0),
                'qty_taken'    => round($take, 4),
                'qty_remaining'=> round($avail - $take, 4),
                'unit_cost_idr'=> round($ucost, 4),
                'cost_idr'     => $cost,
            ];
            $totalCost  = round($totalCost + $cost, 2);
            $remaining  = round($remaining - $take, 4);
        }

        $consumed = round($need - $remaining, 4);
        $unitCost = $consumed > 0 ? round($totalCost / $consumed, 4) : 0.0;

        return [
            'qty_requested' => $need,
            'qty_consumed'  => $consumed,
            'shortfall'     => max(0.0, $remaining),
            'total_cost'    => $totalCost,
            'unit_cost'     => $unitCost,
            'allocations'   => $allocations,
        ];
    }

    /**
     * Pure Moving Average layer consumption & proportional re-weighting (unit-testable without DB).
     * Ensures SUM(remaining qty_sisa * reweighted unit_cost) === beforeVal - totalCost
     * so GL Inventory and Subledger Stock Valuation never drift under AVERAGE mode.
     */
    public static function consumeMovingAverageLayers(array $layers, $qtyOut)
    {
        $need      = max(0.0, round((float) $qtyOut, 4));
        $beforeQty = 0.0;
        $beforeVal = 0.0;
        foreach ($layers as $ly) {
            $avail = max(0.0, round((float) ($ly['qty_sisa'] ?? 0), 4));
            if ($avail <= 0) {
                continue;
            }
            $beforeQty = round($beforeQty + $avail, 4);
            $beforeVal = round($beforeVal + ($avail * (float) ($ly['total_unit_cost_idr'] ?? 0)), 2);
        }

        $avgUnit  = $beforeQty > 0 ? round($beforeVal / $beforeQty, 4) : 0.0;
        $fifoRes  = self::consumeFifoLayers($layers, $need);
        $consumed = $fifoRes['qty_consumed'];
        $afterQty = round(max(0.0, $beforeQty - $consumed), 4);

        // When clearing remaining stock completely, absorb exact residual value so GL ends at Rp 0.00
        if ($afterQty <= 0.00001 && $beforeQty > 0) {
            $totalCost = $beforeVal;
            $unitCost  = $consumed > 0 ? round($totalCost / $consumed, 4) : $avgUnit;
            $afterVal  = 0.0;
            $newUnit   = $avgUnit;
        } else {
            $unitCost  = $avgUnit;
            $totalCost = round($consumed * $unitCost, 2);
            $afterVal  = round(max(0.0, $beforeVal - $totalCost), 2);
            $newUnit   = $afterQty > 0 ? round($afterVal / $afterQty, 4) : $avgUnit;
        }

        $reweighted = [];
        $allocMap   = [];
        foreach ($fifoRes['allocations'] as $al) {
            $allocMap[$al['id_layer']] = $al['qty_remaining'];
        }
        foreach ($layers as $ly) {
            $id    = (int) ($ly['id'] ?? 0);
            $remQ  = array_key_exists($id, $allocMap) ? $allocMap[$id] : round((float) ($ly['qty_sisa'] ?? 0), 4);
            if ($remQ > 0.00001) {
                $reweighted[] = ['id_layer' => $id, 'qty_remaining' => $remQ, 'new_unit_cost_idr' => $newUnit];
            }
        }

        return [
            'qty_requested'     => $need,
            'qty_consumed'      => $consumed,
            'shortfall'         => $fifoRes['shortfall'],
            'total_cost'        => $totalCost,
            'unit_cost'         => $unitCost,
            'before_qty'        => $beforeQty,
            'before_val'        => $beforeVal,
            'after_qty'         => $afterQty,
            'after_val'         => $afterVal,
            'new_avg_unit_cost' => $newUnit,
            'allocations'       => $fifoRes['allocations'],
            'reweighted'        => $reweighted,
        ];
    }

    public function getActiveMethod()
    {
        $setting = $this->CI->acc_engine->getSetting();
        $m       = $setting ? strtoupper((string) $setting->metode_hpp) : 'AVERAGE';
        return in_array($m, ['FIFO', 'AVERAGE'], true) ? $m : 'AVERAGE';
    }

    public function getItemInventoryCoaId($idBarang)
    {
        $brg = $this->CI->db->select('id_coa_persediaan')->where('id_barang', (int) $idBarang)->get('barang')->row();
        if ($brg && !empty($brg->id_coa_persediaan)) {
            return (int) $brg->id_coa_persediaan;
        }
        return $this->CI->acc_engine->getDefaultCoaId('coa_persediaan');
    }

    public function getItemCogsCoaId($idBarang)
    {
        $brg = $this->CI->db->select('id_coa_hpp')->where('id_barang', (int) $idBarang)->get('barang')->row();
        if ($brg && !empty($brg->id_coa_hpp)) {
            return (int) $brg->id_coa_hpp;
        }
        return $this->CI->acc_engine->getDefaultCoaId('coa_hpp');
    }

    private function _getCurrentPosition($idBarang, $idGudang = 0)
    {
        $db = $this->CI->db;
        $db->select('COALESCE(SUM(qty_sisa), 0) AS qty, COALESCE(SUM(qty_sisa * total_unit_cost_idr), 0) AS val')
            ->from('acc_stok_layer')
            ->where('id_barang', (int) $idBarang)
            ->where('qty_sisa >', 0);
        if ((int) $idGudang > 0) {
            $db->where('id_gudang', (int) $idGudang);
        }
        $row = $db->get()->row();
        return [
            'qty' => $row ? round((float) $row->qty, 4) : 0.0,
            'val' => $row ? round((float) $row->val, 2) : 0.0,
        ];
    }

    private function _recalcGlobalItemAvg($idBarang)
    {
        $pos = $this->_getCurrentPosition($idBarang, 0);
        if ($pos['qty'] > 0) {
            $avg = round($pos['val'] / $pos['qty'], 4);
            $this->CI->db->where('id_barang', (int) $idBarang)->update('barang', ['avg_cost_idr' => $avg]);
            return $avg;
        }
        $brg = $this->CI->db->select('avg_cost_idr')->where('id_barang', (int) $idBarang)->get('barang')->row();
        return $brg ? (float) $brg->avg_cost_idr : 0.0;
    }

    /**
     * Record Stock IN (Penerimaan / Opening / Adjustment IN / Landed)
     */
    public function recordStockIn(array $p, $postJournal = true, $creditCoaId = null)
    {
        $db         = $this->CI->db;
        $now        = date('Y-m-d H:i:s');
        $tgl        = !empty($p['tgl_transaksi']) ? date('Y-m-d', strtotime($p['tgl_transaksi'])) : date('Y-m-d');
        $idBarang   = (int) ($p['id_barang'] ?? 0);
        $idGudang   = (int) ($p['id_gudang'] ?? 0);
        $qty        = round(max(0, (float) ($p['qty'] ?? 0)), 4);
        $curr       = strtoupper(trim((string) ($p['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kurs       = (float) ($p['kurs'] ?? 1.0);
        $origPrice  = (float) ($p['harga_beli_orig'] ?? 0);
        $unitCost   = isset($p['unit_cost_idr']) ? (float) $p['unit_cost_idr'] : round($origPrice * $kurs, 4);
        $landedUnit = (float) ($p['landed_cost_idr'] ?? 0);
        $totalUnit  = round($unitCost + $landedUnit, 4);
        $totalVal   = round($qty * $totalUnit, 2);
        $method     = $this->getActiveMethod();
        $jenis      = $p['jenis_mutasi'] ?? 'IN';
        $userId     = !empty($p['created_by']) ? (int) $p['created_by'] : (function_exists('sessPenggunaId') ? (int) sessPenggunaId() : null);

        if ($idBarang <= 0 || $qty <= 0) {
            return ['ok' => false, 'error' => 'Barang dan Qty masuk harus > 0.'];
        }

        $beforePos = $this->_getCurrentPosition($idBarang, $idGudang);
        $avgCalc   = self::computeMovingAverage($beforePos['qty'], $beforePos['val'], $qty, $totalUnit);

        $layerInsert = [
            'id_barang'           => $idBarang,
            'id_gudang'           => $idGudang,
            'id_detail_barang'    => isset($p['id_detail_barang']) ? (int) $p['id_detail_barang'] : null,
            'no_batch'            => $p['no_batch'] ?? null,
            'exp_date'            => (!empty($p['exp_date']) && $p['exp_date'] !== '0000-00-00') ? $p['exp_date'] : null,
            'tgl_masuk'           => $tgl,
            'sumber_modul'        => $p['sumber_modul'] ?? 'PENERIMAAN',
            'sumber_id'           => isset($p['sumber_id']) ? (int) $p['sumber_id'] : null,
            'sumber_no'           => $p['sumber_no'] ?? null,
            'qty_masuk'           => $qty,
            'qty_sisa'            => $qty,
            'currency_code'       => $curr,
            'kurs'                => $kurs,
            'harga_beli_orig'     => $origPrice > 0 ? $origPrice : $unitCost,
            'unit_cost_idr'       => $unitCost,
            'landed_cost_idr'     => $landedUnit,
            'total_unit_cost_idr' => $totalUnit,
            'created_at'          => $now,
            'updated_at'          => $now,
        ];
        if (!empty($p['no_seri']) && $db->field_exists('no_seri', 'acc_stok_layer')) {
            $layerInsert['no_seri'] = substr(trim((string) $p['no_seri']), 0, 100);
        }
        $db->insert('acc_stok_layer', $layerInsert);
        $idLayer = (int) $db->insert_id();

        if (!empty($p['id_detail_barang'])) {
            $db->where('id_detail_barang', (int) $p['id_detail_barang'])->update('detail_barang', [
                'harga_beli_orig' => $origPrice > 0 ? $origPrice : $unitCost,
                'currency_code'   => $curr,
                'kurs'            => $kurs,
                'unit_cost_idr'   => $unitCost,
                'landed_cost_idr' => $landedUnit,
            ]);
        }

        $globalAvg = $this->_recalcGlobalItemAvg($idBarang);
        $srcModIn  = strtoupper(trim((string) ($p['sumber_modul'] ?? 'PENERIMAAN')));
        if ($totalUnit > 0 && in_array($srcModIn, ['PENERIMAAN', 'PENERIMAAN_BARANG', 'PEMBELIAN'], true)) {
            $db->where('id_barang', $idBarang)->update('barang', ['harga_beli_terakhir' => round($totalUnit, 2)]);
        }

        $idJurnal = null;
        if ($postJournal && $totalVal > 0) {
            $invCoa = $this->getItemInventoryCoaId($idBarang);
            $crCoa  = $creditCoaId ?: $this->CI->acc_engine->getDefaultCoaId('coa_hutang_belum_ditagih');
            if ($invCoa && $crCoa) {
                $jRes = $this->CI->acc_engine->postJournal([
                    'tgl_jurnal'   => $tgl,
                    'sumber_modul' => $p['sumber_modul'] ?? 'PERSEDIAAN_IN',
                    'sumber_id'    => $p['sumber_id'] ?? $idLayer,
                    'sumber_no'    => $p['sumber_no'] ?? null,
                    'deskripsi'    => $p['keterangan'] ?? ('Penerimaan persediaan #' . $idBarang),
                    'is_auto'      => 1,
                    'created_by'   => $userId,
                ], [
                    ['id_coa' => $invCoa, 'debit_idr' => $totalVal, 'kredit_idr' => 0, 'id_gudang' => $idGudang, 'keterangan' => $p['keterangan'] ?? 'Masuk Gudang'],
                    ['id_coa' => $crCoa,  'debit_idr' => 0, 'kredit_idr' => $totalVal, 'id_gudang' => $idGudang, 'keterangan' => $p['keterangan'] ?? 'Akrual GRN'],
                ], false);
                if (empty($jRes['ok'])) {
                    return ['ok' => false, 'error' => $jRes['error'] ?? 'Gagal memposting jurnal stok masuk.'];
                }
                $idJurnal = (int) $jRes['id_jurnal'];
            }
        }

        $ksIn = [
            'tgl_transaksi'    => $tgl,
            'id_barang'        => $idBarang,
            'id_gudang'        => $idGudang,
            'id_detail_barang' => isset($p['id_detail_barang']) ? (int) $p['id_detail_barang'] : null,
            'no_batch'         => $p['no_batch'] ?? null,
            'jenis_mutasi'     => $jenis,
            'sumber_modul'     => $p['sumber_modul'] ?? 'PENERIMAAN',
            'sumber_id'        => isset($p['sumber_id']) ? (int) $p['sumber_id'] : null,
            'sumber_no'        => $p['sumber_no'] ?? null,
            'metode_hpp'       => $method,
            'qty_masuk'        => $qty,
            'qty_keluar'       => 0,
            'unit_cost_idr'    => $totalUnit,
            'nilai_mutasi_idr' => $totalVal,
            'saldo_qty'        => $avgCalc['qty'],
            'saldo_nilai_idr'  => $avgCalc['value'],
            'avg_cost_after'   => $globalAvg,
            'id_jurnal'        => $idJurnal,
            'keterangan'       => $p['keterangan'] ?? null,
            'created_by'       => $userId,
            'created_at'       => $now,
        ];
        if (!empty($p['no_seri']) && $db->field_exists('no_seri', 'acc_kartu_stok')) {
            $ksIn['no_seri'] = substr(trim((string) $p['no_seri']), 0, 100);
        }
        $db->insert('acc_kartu_stok', $ksIn);

        return [
            'ok'         => true,
            'id_layer'   => $idLayer,
            'id_jurnal'  => $idJurnal,
            'unit_cost'  => $totalUnit,
            'total_cost' => $totalVal,
        ];
    }

    /**
     * Record Stock OUT using active costing method (FIFO or Moving Average).
     */
    public function recordStockOut(array $p, $postJournal = true, $debitCoaId = null)
    {
        $db       = $this->CI->db;
        $now      = date('Y-m-d H:i:s');
        $tgl      = !empty($p['tgl_transaksi']) ? date('Y-m-d', strtotime($p['tgl_transaksi'])) : date('Y-m-d');
        $idBarang = (int) ($p['id_barang'] ?? 0);
        $idGudang = (int) ($p['id_gudang'] ?? 0);
        $idDetBrg = isset($p['id_detail_barang']) ? (int) $p['id_detail_barang'] : 0;
        $qty      = round(max(0, (float) ($p['qty'] ?? 0)), 4);
        $method   = $this->getActiveMethod();
        $jenis    = $p['jenis_mutasi'] ?? 'OUT';
        $userId   = !empty($p['created_by']) ? (int) $p['created_by'] : (function_exists('sessPenggunaId') ? (int) sessPenggunaId() : null);

        if ($idBarang <= 0 || $qty <= 0) {
            return ['ok' => false, 'error' => 'Barang dan Qty keluar harus > 0.'];
        }

        $allowExpired = !empty($p['allow_expired']);
        $hasNoSeri    = $db->field_exists('no_seri', 'acc_stok_layer');
        $selCols      = $hasNoSeri ? 'id, qty_sisa, total_unit_cost_idr, exp_date, no_seri' : 'id, qty_sisa, total_unit_cost_idr, exp_date';

        // Load available layers in warehouse up to transaction date (cut-off safe), ordered FEFO (earliest expiry first, then FIFO)
        $db->select($selCols)
            ->from('acc_stok_layer')
            ->where('id_barang', $idBarang)
            ->where('qty_sisa >', 0)
            ->where('tgl_masuk <=', $tgl);
        if ($idGudang > 0) {
            $db->where('id_gudang', $idGudang);
        }
        $reqBatch = trim((string) ($p['no_batch'] ?? ''));
        if ($reqBatch !== '') {
            $db->where('no_batch', $reqBatch);
        }
        if (!$allowExpired) {
            // CDAKB Alkes compliance: exclude expired batches from normal shipment/consumption
            $db->group_start()
                ->where('exp_date IS NULL', null, false)
                ->or_where('exp_date >=', $tgl)
                ->group_end();
        }
        $fefoOrder = "(exp_date IS NULL) ASC, exp_date ASC, tgl_masuk ASC, id ASC";
        $db->order_by($idDetBrg > 0 ? "(id_detail_barang = {$idDetBrg}) DESC, {$fefoOrder}" : $fefoOrder, '', false);
        $layerRows = $db->get()->result_array();

        if (!$allowExpired) {
            $availValidQty = 0.0;
            foreach ($layerRows as $lr) {
                $availValidQty += (float) ($lr['qty_sisa'] ?? 0);
            }
            if ($availValidQty + 0.0001 < $qty) {
                $expQ = $db->select('COALESCE(SUM(qty_sisa), 0) AS exp_qty', false)
                    ->from('acc_stok_layer')
                    ->where('id_barang', $idBarang)
                    ->where('qty_sisa >', 0)
                    ->where('tgl_masuk <=', $tgl)
                    ->where('exp_date IS NOT NULL', null, false)
                    ->where('exp_date <', $tgl);
                if ($idGudang > 0) {
                    $expQ->where('id_gudang', $idGudang);
                }
                $expRow = $expQ->get()->row();
                if ($expRow && (float) $expRow->exp_qty > 0.0001) {
                    return [
                        'ok'    => false,
                        'error' => 'Stok batch yang tersedia sudah KADALUARSA (CDAKB block). Gunakan Penyesuaian Stok (RUSAK_EXPIRED / allow_expired) untuk pemusnahan.',
                    ];
                }
            }
        }

        $beforePos = $this->_getCurrentPosition($idBarang, $idGudang);

        $totalCost  = 0.0;
        $unitCost   = 0.0;
        $expDateOut = null;
        $noSeriOut  = !empty($p['no_seri']) ? substr(trim((string) $p['no_seri']), 0, 100) : null;
        if (!empty($layerRows)) {
            if (!empty($layerRows[0]['exp_date'])) {
                $expDateOut = $layerRows[0]['exp_date'];
            }
            if ($noSeriOut === null && !empty($layerRows[0]['no_seri'])) {
                $noSeriOut = $layerRows[0]['no_seri'];
            }
        }
        if ($method === 'FIFO') {
            $fifoRes   = self::consumeFifoLayers($layerRows, $qty);
            $totalCost = $fifoRes['total_cost'];
            $unitCost  = $fifoRes['unit_cost'];
            foreach ($fifoRes['allocations'] as $al) {
                $db->where('id', $al['id_layer'])->update('acc_stok_layer', [
                    'qty_sisa'   => $al['qty_remaining'],
                    'updated_at' => $now,
                ]);
            }
            // Fallback cost if layer qty wasn't initialized yet
            if ($fifoRes['shortfall'] > 0) {
                $brg = $db->select('avg_cost_idr, harga_beli_terakhir')->where('id_barang', $idBarang)->get('barang')->row();
                $fb  = $brg ? (float) ($brg->avg_cost_idr > 0 ? $brg->avg_cost_idr : $brg->harga_beli_terakhir) : 0.0;
                $totalCost = round($totalCost + ($fifoRes['shortfall'] * $fb), 2);
                $unitCost  = $qty > 0 ? round($totalCost / $qty, 4) : $fb;
            }
        } else {
            // Moving Average: compute blended average and proportionally re-weight remaining layers so GL == Subledger
            $avgRes    = self::consumeMovingAverageLayers($layerRows, $qty);
            $totalCost = $avgRes['total_cost'];
            $unitCost  = $avgRes['unit_cost'];
            foreach ($avgRes['allocations'] as $al) {
                $db->where('id', $al['id_layer'])->update('acc_stok_layer', [
                    'qty_sisa'   => $al['qty_remaining'],
                    'updated_at' => $now,
                ]);
            }
            foreach ($avgRes['reweighted'] as $rw) {
                $db->where('id', $rw['id_layer'])->update('acc_stok_layer', [
                    'unit_cost_idr'       => $rw['new_unit_cost_idr'],
                    'landed_cost_idr'     => 0.0,
                    'total_unit_cost_idr' => $rw['new_unit_cost_idr'],
                    'updated_at'          => $now,
                ]);
            }
            if ($avgRes['shortfall'] > 0) {
                $brg = $db->select('avg_cost_idr, harga_beli_terakhir')->where('id_barang', $idBarang)->get('barang')->row();
                $fb  = $brg ? (float) ($brg->avg_cost_idr > 0 ? $brg->avg_cost_idr : $brg->harga_beli_terakhir) : 0.0;
                $totalCost = round($totalCost + ($avgRes['shortfall'] * $fb), 2);
                $unitCost  = $qty > 0 ? round($totalCost / $qty, 4) : $fb;
            }
        }

        $afterQty  = round($beforePos['qty'] - $qty, 4);
        $afterVal  = round(max(0.0, $beforePos['val'] - $totalCost), 2);
        $globalAvg = $this->_recalcGlobalItemAvg($idBarang);

        $idJurnal = null;
        if ($postJournal && $totalCost > 0) {
            $invCoa = $this->getItemInventoryCoaId($idBarang);
            $drCoa  = $debitCoaId ?: $this->getItemCogsCoaId($idBarang);
            if ($invCoa && $drCoa) {
                $jRes = $this->CI->acc_engine->postJournal([
                    'tgl_jurnal'   => $tgl,
                    'sumber_modul' => $p['sumber_modul'] ?? 'PERSEDIAAN_OUT',
                    'sumber_id'    => $p['sumber_id'] ?? null,
                    'sumber_no'    => $p['sumber_no'] ?? null,
                    'deskripsi'    => $p['keterangan'] ?? ('Pengeluaran persediaan #' . $idBarang),
                    'is_auto'      => 1,
                    'created_by'   => $userId,
                ], [
                    ['id_coa' => $drCoa,  'debit_idr' => $totalCost, 'kredit_idr' => 0, 'id_gudang' => $idGudang, 'keterangan' => $p['keterangan'] ?? 'HPP Keluar'],
                    ['id_coa' => $invCoa, 'debit_idr' => 0, 'kredit_idr' => $totalCost, 'id_gudang' => $idGudang, 'keterangan' => $p['keterangan'] ?? 'Persediaan Keluar'],
                ], false);
                if (empty($jRes['ok'])) {
                    return ['ok' => false, 'error' => $jRes['error'] ?? 'Gagal memposting jurnal stok keluar.'];
                }
                $idJurnal = (int) $jRes['id_jurnal'];
            }
        }

        $ksOut = [
            'tgl_transaksi'    => $tgl,
            'id_barang'        => $idBarang,
            'id_gudang'        => $idGudang,
            'id_detail_barang' => $idDetBrg > 0 ? $idDetBrg : null,
            'no_batch'         => $p['no_batch'] ?? null,
            'jenis_mutasi'     => $jenis,
            'sumber_modul'     => $p['sumber_modul'] ?? 'PENGELUARAN',
            'sumber_id'        => isset($p['sumber_id']) ? (int) $p['sumber_id'] : null,
            'sumber_no'        => $p['sumber_no'] ?? null,
            'metode_hpp'       => $method,
            'qty_masuk'        => 0,
            'qty_keluar'       => $qty,
            'unit_cost_idr'    => $unitCost,
            'nilai_mutasi_idr' => $totalCost,
            'saldo_qty'        => $afterQty,
            'saldo_nilai_idr'  => $afterVal,
            'avg_cost_after'   => $globalAvg,
            'id_jurnal'        => $idJurnal,
            'keterangan'       => $p['keterangan'] ?? null,
            'created_by'       => $userId,
            'created_at'       => $now,
        ];
        if ($noSeriOut !== null && $db->field_exists('no_seri', 'acc_kartu_stok')) {
            $ksOut['no_seri'] = $noSeriOut;
        }
        $db->insert('acc_kartu_stok', $ksOut);

        return [
            'ok'         => true,
            'id_jurnal'  => $idJurnal,
            'unit_cost'  => $unitCost,
            'total_cost' => $totalCost,
            'exp_date'   => $expDateOut,
            'no_seri'    => $noSeriOut,
            'metode'     => $method,
        ];
    }

    /**
     * Allocate Landed Cost (Bea Masuk / Forwarder / Freight) to an existing stock layer.
     */
    public function applyLandedCost($idLayer, $additionalTotalIdr, $tgl, $sumberNo, $keterangan = 'Alokasi Landed Cost Impor')
    {
        $db    = $this->CI->db;
        $layer = $db->where('id', (int) $idLayer)->get('acc_stok_layer')->row();
        if (!$layer || (float) $layer->qty_masuk <= 0) {
            return ['ok' => false, 'error' => 'Layer stok tidak ditemukan.'];
        }
        $addTotal = round(max(0, (float) $additionalTotalIdr), 2);
        if ($addTotal <= 0) {
            return ['ok' => true, 'added_per_unit' => 0];
        }

        $addPerUnit = round($addTotal / (float) $layer->qty_masuk, 4);
        $newLanded  = round((float) $layer->landed_cost_idr + $addPerUnit, 4);
        $newTotalU  = round((float) $layer->unit_cost_idr + $newLanded, 4);

        $db->where('id', (int) $layer->id)->update('acc_stok_layer', [
            'landed_cost_idr'     => $newLanded,
            'total_unit_cost_idr' => $newTotalU,
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);
        if (!empty($layer->id_detail_barang)) {
            $db->where('id_detail_barang', (int) $layer->id_detail_barang)->update('detail_barang', [
                'landed_cost_idr' => $newLanded,
            ]);
        }

        $pos       = $this->_getCurrentPosition((int) $layer->id_barang, (int) $layer->id_gudang);
        $globalAvg = $this->_recalcGlobalItemAvg((int) $layer->id_barang);

        $db->insert('acc_kartu_stok', [
            'tgl_transaksi'    => $tgl ?: date('Y-m-d'),
            'id_barang'        => (int) $layer->id_barang,
            'id_gudang'        => (int) $layer->id_gudang,
            'id_detail_barang' => $layer->id_detail_barang,
            'no_batch'         => $layer->no_batch,
            'jenis_mutasi'     => 'LANDED_COST',
            'sumber_modul'     => 'LANDED_COST',
            'sumber_id'        => (int) $layer->id,
            'sumber_no'        => $sumberNo,
            'metode_hpp'       => $this->getActiveMethod(),
            'qty_masuk'        => 0,
            'qty_keluar'       => 0,
            'unit_cost_idr'    => $addPerUnit,
            'nilai_mutasi_idr' => round($addPerUnit * (float) $layer->qty_sisa, 2),
            'saldo_qty'        => $pos['qty'],
            'saldo_nilai_idr'  => $pos['val'],
            'avg_cost_after'   => $globalAvg,
            'keterangan'       => $keterangan,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        return ['ok' => true, 'added_per_unit' => $addPerUnit];
    }

    /**
     * Safe idempotent hook for Penerimaan_barang::add()
     */
    public function syncPenerimaanBarang($idPenerimaanBarang)
    {
        $db = $this->CI->db;
        $already = $db->where('sumber_modul', 'PENERIMAAN_BARANG')
            ->where('sumber_id', (int) $idPenerimaanBarang)
            ->count_all_results('acc_kartu_stok');
        if ($already > 0) {
            return ['ok' => true, 'skipped' => true];
        }

        $pb = $db->where('id_penerimaan_barang', (int) $idPenerimaanBarang)->get('penerimaan_barang')->row();
        if (!$pb) {
            return ['ok' => false, 'error' => 'Penerimaan barang tidak ditemukan.'];
        }
        // Transfer antar gudang ditangani langsung oleh syncPengirimanStok() agar cost layer berpindah akurat tanpa double-count
        if (!empty($pb->id_gudang_asal)) {
            return ['ok' => true, 'skipped' => true];
        }
        $details = $db->where('id_penerimaan_barang', (int) $idPenerimaanBarang)->where('status', 1)->get('detail_barang')->result();

        foreach ($details as $d) {
            $brg      = $db->select('avg_cost_idr, harga_beli_terakhir')->where('id_barang', (int) $d->id_barang)->get('barang')->row();
            $unitCost = (float) ($d->unit_cost_idr > 0 ? $d->unit_cost_idr : ($brg && $brg->harga_beli_terakhir > 0 ? $brg->harga_beli_terakhir : ($brg ? $brg->avg_cost_idr : 0)));

            $this->recordStockIn([
                'tgl_transaksi'    => $pb->tgl_masuk ?: date('Y-m-d'),
                'id_barang'        => (int) $d->id_barang,
                'id_gudang'        => (int) $pb->id_gudang,
                'id_detail_barang' => (int) $d->id_detail_barang,
                'no_batch'         => $d->no_batch,
                'exp_date'         => $d->exp_date,
                'jenis_mutasi'     => 'IN',
                'sumber_modul'     => 'PENERIMAAN_BARANG',
                'sumber_id'        => (int) $pb->id_penerimaan_barang,
                'sumber_no'        => $pb->no_terima,
                'unit_cost_idr'    => $unitCost,
                'qty'              => (float) $d->qty,
                'keterangan'       => 'Penerimaan Gudang ' . $pb->no_terima . ($pb->no_po ? ' (PO: ' . $pb->no_po . ')' : ''),
            ], $unitCost > 0);
        }

        return ['ok' => true];
    }

    /**
     * Safe idempotent hook for Pengeluaran_barang::add()
     */
    public function syncPengeluaranBarang($idPengeluaranBarang)
    {
        $db = $this->CI->db;
        $already = $db->where('sumber_modul', 'PENGELUARAN_BARANG')
            ->where('sumber_id', (int) $idPengeluaranBarang)
            ->count_all_results('acc_kartu_stok');
        if ($already > 0) {
            return ['ok' => true, 'skipped' => true];
        }

        $pb = $db->where('id_pengeluaran_barang', (int) $idPengeluaranBarang)->get('pengeluaran_barang')->row();
        if (!$pb) {
            return ['ok' => false, 'error' => 'Pengeluaran barang tidak ditemukan.'];
        }
        $details = $db->where('id_pengeluaran_barang', (int) $idPengeluaranBarang)->where('status', 1)->get('detail_barang_keluar')->result();

        // If already linked to invoice, debit HPP (5-1001); if Surat Jalan standalone, debit Barang Terkirim (1-1409)
        $hasInv = (!empty($pb->from_invoice) || !empty($pb->id_invoice));
        $drCoa  = $hasInv
            ? $this->CI->acc_engine->getDefaultCoaId('coa_hpp')
            : $this->CI->acc_engine->getDefaultCoaId('coa_barang_terkirim');

        foreach ($details as $d) {
            $res = $this->recordStockOut([
                'tgl_transaksi'    => $pb->tgl_keluar ?: date('Y-m-d'),
                'id_barang'        => (int) $d->id_barang,
                'id_gudang'        => (int) $pb->id_gudang,
                'id_detail_barang' => (int) $d->id_detail_barang,
                'no_batch'         => $d->no_batch,
                'jenis_mutasi'     => 'OUT',
                'sumber_modul'     => 'PENGELUARAN_BARANG',
                'sumber_id'        => (int) $pb->id_pengeluaran_barang,
                'sumber_no'        => $pb->no_pengiriman,
                'qty'              => (float) $d->qty,
                'keterangan'       => 'Surat Jalan ' . $pb->no_pengiriman,
            ], true, $drCoa);

            if ($res['ok']) {
                $db->where('id_detail_barang_keluar', (int) $d->id_detail_barang_keluar)->update('detail_barang_keluar', [
                    'hpp_unit_idr'  => $res['unit_cost'],
                    'hpp_total_idr' => $res['total_cost'],
                ]);
            }
        }

        return ['ok' => true];
    }

    /**
     * Post Stock Adjustment (Opname / Penambahan / Pengurangan / Rusak) with consolidated double-entry journal.
     */
    public function postStockAdjustment(array $header, array $lines)
    {
        $db       = $this->CI->db;
        $idEdit   = (int) ($header['id'] ?? 0);
        $tgl      = !empty($header['tgl_adjustment']) ? date('Y-m-d', strtotime($header['tgl_adjustment'])) : date('Y-m-d');
        $idGudang = (int) ($header['id_gudang'] ?? 0);
        $idCoaLaw = (int) ($header['id_coa_lawan'] ?? 0);
        $userId   = !empty($header['created_by']) ? (int) $header['created_by'] : (function_exists('sessPenggunaId') ? (int) sessPenggunaId() : null);

        if ($idGudang <= 0) {
            return ['ok' => false, 'error' => 'Gudang wajib dipilih.'];
        }
        if (empty($lines)) {
            return ['ok' => false, 'error' => 'Minimal 1 baris penyesuaian barang wajib diisi.'];
        }

        $periodCheck = $this->CI->acc_engine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $existing = null;
        if ($idEdit > 0) {
            $existing = $this->CI->md_acc_inventory->getAdjustmentById($idEdit);
            if (!$existing || $existing->status !== 'POSTED') {
                return ['ok' => false, 'error' => 'Dokumen penyesuaian stok tidak ditemukan atau sudah VOID.'];
            }
            $oldPer = $this->CI->acc_engine->assertPeriodOpen($existing->tgl_adjustment);
            if (!$oldPer['ok']) {
                return ['ok' => false, 'error' => 'Periode tanggal penyesuaian lama (' . $existing->tgl_adjustment . ') sudah ditutup.'];
            }
        }

        if ($idCoaLaw <= 0) {
            $idCoaLaw = (int) $this->CI->acc_engine->getDefaultCoaId('coa_selisih_stok');
        }

        $setting = $this->CI->acc_engine->getSetting();
        $prefix  = !empty($setting->prefix_penyesuaian_stok) ? $setting->prefix_penyesuaian_stok : 'ADJ';

        $db->trans_begin();

        if ($existing) {
            if (!empty($existing->id_jurnal)) {
                $vOld = $this->CI->acc_engine->voidJournal((int) $existing->id_jurnal, 'Revisi Penyesuaian Stok ' . $existing->no_adjustment, $existing->tgl_adjustment, false);
                if (!$vOld['ok']) {
                    $db->trans_rollback();
                    return $vOld;
                }
            }
            foreach (($existing->lines ?? []) as $ol) {
                if ((float) $ol->qty_selisih > 0) {
                    $rOut = $this->recordStockOut([
                        'tgl_transaksi' => $existing->tgl_adjustment,
                        'id_barang'     => (int) $ol->id_barang,
                        'id_gudang'     => (int) $existing->id_gudang,
                        'jenis_mutasi'  => 'ADJ_OUT',
                        'sumber_modul'  => 'REVISI_PENYESUAIAN',
                        'sumber_id'     => (int) $existing->id,
                        'sumber_no'     => $existing->no_adjustment,
                        'qty'           => abs((float) $ol->qty_selisih),
                        'allow_expired' => true,
                        'keterangan'    => 'Revisi ' . $existing->no_adjustment,
                        'created_by'    => $userId,
                    ], false);
                    if (empty($rOut['ok'])) {
                        $db->trans_rollback();
                        return ['ok' => false, 'error' => $rOut['error'] ?? 'Gagal membalik stok masuk penyesuaian lama (stok sudah terpakai).'];
                    }
                } elseif ((float) $ol->qty_selisih < 0) {
                    $rIn = $this->recordStockIn([
                        'tgl_transaksi' => $existing->tgl_adjustment,
                        'id_barang'     => (int) $ol->id_barang,
                        'id_gudang'     => (int) $existing->id_gudang,
                        'jenis_mutasi'  => 'ADJ_IN',
                        'sumber_modul'  => 'REVISI_PENYESUAIAN',
                        'sumber_id'     => (int) $existing->id,
                        'sumber_no'     => $existing->no_adjustment,
                        'unit_cost_idr' => (float) $ol->unit_cost_idr,
                        'qty'           => abs((float) $ol->qty_selisih),
                        'keterangan'    => 'Revisi ' . $existing->no_adjustment,
                        'created_by'    => $userId,
                    ], false);
                    if (empty($rIn['ok'])) {
                        $db->trans_rollback();
                        return ['ok' => false, 'error' => $rIn['error'] ?? 'Gagal mengembalikan stok penyesuaian lama.'];
                    }
                }
            }
            $db->where('id_adjustment', (int) $existing->id)->delete('acc_stock_adjustment_detail');
        }

        $noAdj = $existing
            ? $existing->no_adjustment
            : (!empty($header['no_adjustment'])
                ? trim((string) $header['no_adjustment'])
                : $this->CI->acc_engine->generateNoDokumen('PENYESUAIAN_STOK', $prefix, $tgl));

        $now = date('Y-m-d H:i:s');
        $adjPayload = [
            'no_adjustment'   => $noAdj,
            'tgl_adjustment'  => $tgl,
            'id_gudang'       => $idGudang,
            'tipe_adjustment' => strtoupper((string) ($header['tipe_adjustment'] ?? 'OPNAME')),
            'id_so_ref'       => !empty($header['id_so_ref']) ? (int) $header['id_so_ref'] : null,
            'id_coa_lawan'    => $idCoaLaw ?: null,
            'keterangan'      => $header['keterangan'] ?? null,
            'status'          => 'POSTED',
            'updated_at'      => $now,
        ];
        if ($existing) {
            $idAdj = (int) $existing->id;
            $db->where('id', $idAdj)->update('acc_stock_adjustment', $adjPayload);
        } else {
            $adjPayload['created_by'] = $userId;
            $adjPayload['created_at'] = $now;
            $db->insert('acc_stock_adjustment', $adjPayload);
            $idAdj = (int) $db->insert_id();
        }

        $totIn   = 0.0;
        $totOut  = 0.0;
        $jLines  = [];

        foreach ($lines as $ln) {
            $idBarang   = (int) ($ln['id_barang'] ?? 0);
            $qtySistem  = round((float) ($ln['qty_sistem'] ?? 0), 4);
            $qtyFisik   = round((float) ($ln['qty_fisik'] ?? 0), 4);
            $qtySelisih = round($qtyFisik - $qtySistem, 4);
            $unitCost   = round(max(0, (float) ($ln['unit_cost_idr'] ?? 0)), 4);

            if ($idBarang <= 0 || abs($qtySelisih) < 0.0001) {
                continue;
            }

            $invCoa = $this->getItemInventoryCoaId($idBarang);
            if ($qtySelisih > 0) {
                $res = $this->recordStockIn([
                    'tgl_transaksi' => $tgl,
                    'id_barang'     => $idBarang,
                    'id_gudang'     => $idGudang,
                    'jenis_mutasi'  => 'ADJ_IN',
                    'sumber_modul'  => 'PENYESUAIAN_STOK',
                    'sumber_id'     => $idAdj,
                    'sumber_no'     => $noAdj,
                    'unit_cost_idr' => $unitCost,
                    'qty'           => $qtySelisih,
                    'keterangan'    => 'Penyesuaian Tambah ' . $noAdj,
                    'created_by'    => $userId,
                ], false);
                if (empty($res['ok'])) {
                    $db->trans_rollback();
                    return ['ok' => false, 'error' => $res['error'] ?? 'Gagal mencatat penyesuaian stok masuk.'];
                }
                $nilaiSelisih = round((float) $res['total_cost'], 2);
                $totIn        = round($totIn + $nilaiSelisih, 2);

                if ($nilaiSelisih > 0 && $invCoa && $idCoaLaw) {
                    $jLines[] = ['id_coa' => $invCoa,   'debit_idr' => $nilaiSelisih, 'kredit_idr' => 0, 'id_gudang' => $idGudang, 'keterangan' => 'Surplus Stok ' . $noAdj];
                    $jLines[] = ['id_coa' => $idCoaLaw, 'debit_idr' => 0, 'kredit_idr' => $nilaiSelisih, 'id_gudang' => $idGudang, 'keterangan' => 'Selisih Surplus ' . $noAdj];
                }
            } else {
                $qtyOut = abs($qtySelisih);
                $res    = $this->recordStockOut([
                    'tgl_transaksi' => $tgl,
                    'id_barang'     => $idBarang,
                    'id_gudang'     => $idGudang,
                    'jenis_mutasi'  => 'ADJ_OUT',
                    'sumber_modul'  => 'PENYESUAIAN_STOK',
                    'sumber_id'     => $idAdj,
                    'sumber_no'     => $noAdj,
                    'qty'           => $qtyOut,
                    'allow_expired' => true,
                    'keterangan'    => 'Penyesuaian Kurang ' . $noAdj,
                    'created_by'    => $userId,
                ], false);
                if (empty($res['ok'])) {
                    $db->trans_rollback();
                    return ['ok' => false, 'error' => $res['error'] ?? 'Gagal mencatat penyesuaian stok keluar.'];
                }
                $unitCost     = $res['unit_cost'] > 0 ? $res['unit_cost'] : $unitCost;
                $nilaiSelisih = round((float) ($res['total_cost'] > 0 ? $res['total_cost'] : $qtyOut * $unitCost), 2);
                $totOut       = round($totOut + $nilaiSelisih, 2);

                if ($nilaiSelisih > 0 && $invCoa && $idCoaLaw) {
                    $jLines[] = ['id_coa' => $idCoaLaw, 'debit_idr' => $nilaiSelisih, 'kredit_idr' => 0, 'id_gudang' => $idGudang, 'keterangan' => 'Selisih Kurang ' . $noAdj];
                    $jLines[] = ['id_coa' => $invCoa,   'debit_idr' => 0, 'kredit_idr' => $nilaiSelisih, 'id_gudang' => $idGudang, 'keterangan' => 'Pengurangan Stok ' . $noAdj];
                }
            }

            $db->insert('acc_stock_adjustment_detail', [
                'id_adjustment'     => $idAdj,
                'id_barang'         => $idBarang,
                'qty_sistem'        => $qtySistem,
                'qty_fisik'         => $qtyFisik,
                'qty_selisih'       => $qtySelisih,
                'unit_cost_idr'     => $unitCost,
                'nilai_selisih_idr' => $nilaiSelisih,
                'keterangan'        => $ln['keterangan'] ?? null,
            ]);
        }

        $idJurnal = null;
        if (!empty($jLines)) {
            $jRes = $this->CI->acc_engine->postJournal([
                'tgl_jurnal'   => $tgl,
                'sumber_modul' => 'PENYESUAIAN_STOK',
                'sumber_id'    => $idAdj,
                'sumber_no'    => $noAdj,
                'deskripsi'    => 'Penyesuaian Persediaan ' . $noAdj . ' — ' . ($header['keterangan'] ?? ''),
                'is_auto'      => 1,
                'created_by'   => $userId,
            ], $jLines, false);

            if (!$jRes['ok']) {
                $db->trans_rollback();
                return $jRes;
            }
            $idJurnal = (int) $jRes['id_jurnal'];
            $db->where('sumber_modul', 'PENYESUAIAN_STOK')->where('sumber_id', $idAdj)->update('acc_kartu_stok', ['id_jurnal' => $idJurnal]);
        }

        $db->where('id', $idAdj)->update('acc_stock_adjustment', [
            'total_nilai_in_idr'  => $totIn,
            'total_nilai_out_idr' => $totOut,
            'id_jurnal'           => $idJurnal,
        ]);

        if ($db->trans_status() === false) {
            $db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan penyesuaian persediaan.'];
        }
        $db->trans_commit();

        return ['ok' => true, 'id' => $idAdj, 'no_adjustment' => $noAdj, 'id_jurnal' => $idJurnal, 'revised' => (bool) $existing];
    }

    public function voidStockAdjustment($idAdj, $reason = 'Void penyesuaian stok')
    {
        $db  = $this->CI->db;
        $adj = $this->CI->md_acc_inventory->getAdjustmentById($idAdj);
        if (!$adj) {
            return ['ok' => false, 'error' => 'Dokumen penyesuaian tidak ditemukan.'];
        }
        if ($adj->status === 'VOID') {
            return ['ok' => false, 'error' => 'Dokumen sudah berstatus VOID.'];
        }
        $periodCheck = $this->CI->acc_engine->assertPeriodOpen($adj->tgl_adjustment);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $db->trans_begin();
        if (!empty($adj->id_jurnal)) {
            $vRes = $this->CI->acc_engine->voidJournal((int) $adj->id_jurnal, $reason, $adj->tgl_adjustment, false);
            if (!$vRes['ok']) {
                $db->trans_rollback();
                return $vRes;
            }
        }

        foreach ($adj->lines as $l) {
            if ((float) $l->qty_selisih > 0) {
                $rOut = $this->recordStockOut([
                    'tgl_transaksi' => $adj->tgl_adjustment,
                    'id_barang'     => (int) $l->id_barang,
                    'id_gudang'     => (int) $adj->id_gudang,
                    'jenis_mutasi'  => 'ADJ_OUT',
                    'sumber_modul'  => 'VOID_PENYESUAIAN',
                    'sumber_id'     => (int) $adj->id,
                    'sumber_no'     => $adj->no_adjustment,
                    'qty'           => abs((float) $l->qty_selisih),
                    'allow_expired' => true,
                    'keterangan'    => 'Void ' . $adj->no_adjustment . ': ' . $reason,
                ], false);
                if (empty($rOut['ok'])) {
                    $db->trans_rollback();
                    return ['ok' => false, 'error' => $rOut['error'] ?? 'Gagal membalik stok masuk penyesuaian.'];
                }
            } else {
                $rIn = $this->recordStockIn([
                    'tgl_transaksi' => $adj->tgl_adjustment,
                    'id_barang'     => (int) $l->id_barang,
                    'id_gudang'     => (int) $adj->id_gudang,
                    'jenis_mutasi'  => 'ADJ_IN',
                    'sumber_modul'  => 'VOID_PENYESUAIAN',
                    'sumber_id'     => (int) $adj->id,
                    'sumber_no'     => $adj->no_adjustment,
                    'unit_cost_idr' => (float) $l->unit_cost_idr,
                    'qty'           => abs((float) $l->qty_selisih),
                    'keterangan'    => 'Void ' . $adj->no_adjustment . ': ' . $reason,
                ], false);
                if (empty($rIn['ok'])) {
                    $db->trans_rollback();
                    return ['ok' => false, 'error' => $rIn['error'] ?? 'Gagal mengembalikan stok penyesuaian.'];
                }
            }
        }

        $userId = function_exists('sessPenggunaId') ? (int) sessPenggunaId() : null;
        $db->where('id', (int) $adj->id)->update('acc_stock_adjustment', [
            'status'      => 'VOID',
            'void_by'     => $userId,
            'void_at'     => date('Y-m-d H:i:s'),
            'void_reason' => $reason,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        if ($db->trans_status() === false) {
            $db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal membatalkan penyesuaian stok.'];
        }
        $db->trans_commit();

        return ['ok' => true, 'no_adjustment' => $adj->no_adjustment];
    }

    /**
     * Safe idempotent hook for Pengiriman_stok::add() — transfers stock valuation layer from origin warehouse to destination warehouse.
     */
    public function syncPengirimanStok($idPengirimanStok)
    {
        $db      = $this->CI->db;
        $already = $db->where('sumber_modul', 'PENGIRIMAN_STOK')
            ->where('sumber_id', (int) $idPengirimanStok)
            ->count_all_results('acc_kartu_stok');
        if ($already > 0) {
            return ['ok' => true, 'skipped' => true];
        }

        $ps = $db->where('id_pengiriman_stok', (int) $idPengirimanStok)->get('pengiriman_stok')->row();
        if (!$ps || (int) $ps->id_gudang_asal <= 0 || (int) $ps->id_gudang_tujuan <= 0) {
            return ['ok' => false, 'error' => 'Data pengiriman stok tidak lengkap.'];
        }

        $details = $db->where('id_pengiriman_stok', (int) $idPengirimanStok)->where('status', 1)->get('detail_barang_pengiriman_stok')->result();
        $tgl     = !empty($ps->tgl_pengiriman) && $ps->tgl_pengiriman !== '0000-00-00' ? $ps->tgl_pengiriman : date('Y-m-d');

        foreach ($details as $d) {
            $outRes = $this->recordStockOut([
                'tgl_transaksi'    => $tgl,
                'id_barang'        => (int) $d->id_barang,
                'id_gudang'        => (int) $ps->id_gudang_asal,
                'id_detail_barang' => (int) $d->id_detail_barang,
                'no_batch'         => $d->no_batch,
                'jenis_mutasi'     => 'OUT',
                'sumber_modul'     => 'PENGIRIMAN_STOK',
                'sumber_id'        => (int) $ps->id_pengiriman_stok,
                'sumber_no'        => $ps->no_pemindahan,
                'qty'              => (float) $d->qty,
                'keterangan'       => 'Transfer Keluar ' . $ps->no_pemindahan,
            ], false);

            $unitCost = ($outRes['ok'] && (float) $outRes['unit_cost'] > 0) ? (float) $outRes['unit_cost'] : 0.0;
            $this->recordStockIn([
                'tgl_transaksi'    => $tgl,
                'id_barang'        => (int) $d->id_barang,
                'id_gudang'        => (int) $ps->id_gudang_tujuan,
                'id_detail_barang' => (int) $d->id_detail_barang,
                'no_batch'         => $d->no_batch,
                'jenis_mutasi'     => 'IN',
                'sumber_modul'     => 'PENGIRIMAN_STOK',
                'sumber_id'        => (int) $ps->id_pengiriman_stok,
                'sumber_no'        => $ps->no_pemindahan,
                'unit_cost_idr'    => $unitCost,
                'qty'              => (float) $d->qty,
                'keterangan'       => 'Transfer Masuk ' . $ps->no_pemindahan,
            ], false);
        }

        return ['ok' => true];
    }
}
