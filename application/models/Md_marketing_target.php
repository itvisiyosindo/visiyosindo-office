<?php
if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Md_marketing_target extends CI_Model
{
    // === Target Penjualan CRUD ===
    function add_target($data)
    {
        $this->db->insert('marketing_target_penjualan', $data);
        return $this->db->insert_id();
    }

    function update_target($id, $data)
    {
        $this->db->where('id', $id);
        return $this->db->update('marketing_target_penjualan', $data);
    }

    function delete_target($id)
    {
        $this->db->where('id', $id);
        return $this->db->update('marketing_target_penjualan', ['deleted' => 1]);
    }

    function get_target_by_id($id)
    {
        return $this->db->get_where('marketing_target_penjualan', ['id' => $id])->row();
    }

    // === Target Produk Items CRUD ===
    function get_produk_by_target_id($target_id)
    {
        return $this->db->get_where('marketing_target_produk', ['target_id' => $target_id])->result();
    }

    function save_target_produk($target_id, $items)
    {
        // Delete existing items for this target
        $this->db->where('target_id', $target_id)->delete('marketing_target_produk');

        if (!empty($items) && is_array($items)) {
            $insert_batch = [];
            foreach ($items as $item) {
                if (empty(trim($item['nama_produk'] ?? ''))) {
                    continue;
                }
                $insert_batch[] = [
                    'target_id'   => $target_id,
                    'id_barang'   => !empty($item['id_barang']) ? (int)$item['id_barang'] : NULL,
                    'nama_produk' => trim($item['nama_produk']),
                    'harga_jual'  => (float)($item['harga_jual'] ?? 0),
                    'komisi'      => (float)($item['komisi'] ?? 0),
                ];
            }
            if (!empty($insert_batch)) {
                $this->db->insert_batch('marketing_target_produk', $insert_batch);
            }
        }
        return true;
    }

    function get_all_barang_inventory()
    {
        return $this->db->select('id_barang, kode_barang, nama_barang')
                        ->from('barang')
                        ->where('status', 1)
                        ->order_by('nama_barang', 'ASC')
                        ->get()
                        ->result();
    }

    function get_targets($marketing_id = NULL, $tahun = NULL, $bulan = NULL)
    {
        $this->db->select('t.*, p.nama as nama_marketing, prov.nama as nama_provinsi, k.nama as nama_kota');
        $this->db->from('marketing_target_penjualan t');
        $this->db->join('pengguna p', 't.marketing_id = p.pengguna_id', 'left');
        $this->db->join('provinsi prov', 't.provinsi_kode = prov.kode', 'left');
        $this->db->join('kota k', 't.kota_id = k.id', 'left');
        $this->db->where('t.deleted', 0);

        if ($marketing_id !== NULL) {
            if ($marketing_id == 54) {
                $this->db->where_in('t.marketing_id', [54, 72, 77]);
            } else {
                $this->db->where('t.marketing_id', $marketing_id);
            }
        }
        if ($tahun !== NULL) {
            $this->db->where('t.tahun', $tahun);
        }
        if ($bulan !== NULL && $bulan !== 'all') {
            $this->db->where('MONTH(t.estimasi_closing)', (int)$bulan);
        }

        $this->db->order_by('t.id', 'DESC');
        $result = $this->db->get()->result();

        foreach ($result as $row) {
            if (in_array($row->marketing_id, [54, 72, 77])) {
                $row->nama_marketing = 'Kantor Pusat [Bob Ariyos, CRO & Buldani]';
            } elseif ($row->marketing_id == 747) {
                $row->nama_marketing = 'After Sales Service';
            } elseif ($row->marketing_id == 754) {
                $row->nama_marketing = 'VISILAB';
            }
        }

        return $result;
    }

    // === Target Bulanan CRUD ===
    function save_target_bulanan($marketing_id, $tahun, $bulan, $target_nominal)
    {
        $this->db->where([
            'marketing_id' => $marketing_id,
            'tahun' => $tahun,
            'bulan' => $bulan
        ]);
        $exists = $this->db->get('marketing_target_bulanan')->num_rows() > 0;

        $data = [
            'marketing_id' => $marketing_id,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'target_nominal' => $target_nominal
        ];

        if ($exists) {
            $this->db->where([
                'marketing_id' => $marketing_id,
                'tahun' => $tahun,
                'bulan' => $bulan
            ]);
            return $this->db->update('marketing_target_bulanan', $data);
        } else {
            return $this->db->insert('marketing_target_bulanan', $data);
        }
    }

    function get_target_bulanan($marketing_id, $tahun, $bulan)
    {
        $bulan_int = (int)$bulan;
        $tahun_int = (int)$tahun;
        if (in_array($marketing_id, [54, 72, 77])) {
            $this->db->select_sum('target_nominal');
            $this->db->where_in('marketing_id', [54, 72, 77]);
            $this->db->where([
                'tahun' => $tahun_int,
                'bulan' => $bulan_int
            ]);
            $row = $this->db->get('marketing_target_bulanan')->row();
            return ($row && isset($row->target_nominal)) ? (float)$row->target_nominal : 0.0;
        } else {
            $row = $this->db->get_where('marketing_target_bulanan', [
                'marketing_id' => $marketing_id,
                'tahun' => $tahun_int,
                'bulan' => $bulan_int
            ])->row();
            return ($row && isset($row->target_nominal)) ? (float)$row->target_nominal : 0.0;
        }
    }

    function get_all_targets_bulanan($tahun, $bulan)
    {
        return $this->db->get_where('marketing_target_bulanan', [
            'tahun' => $tahun,
            'bulan' => (int)$bulan
        ])->result();
    }

    // === Rekapitulasi Dashboard ===
    function get_rekap_dashboard($tahun, $bulan, $marketing_id = NULL)
    {
        // Ambil semua marketing aktif yang jabatannya mengandung kata "marketing", 
        // atau yang memiliki data target aktif
        $this->db->select('pengguna_id, nama');
        $this->db->from('pengguna');
        $this->db->group_start();
        $this->db->like('jabatan', 'marketing', 'both');
        $this->db->or_where('id_divisi', 3); // Divisi marketing
        $this->db->or_where('pengguna_id IN (SELECT DISTINCT marketing_id FROM marketing_target_penjualan WHERE deleted = 0)', NULL, FALSE);
        $this->db->group_end();
        $this->db->where('is_active', 1);
        
        if ($marketing_id !== NULL) {
            if ($marketing_id == 54 || $marketing_id == 72 || $marketing_id == 77) {
                $this->db->where_in('pengguna_id', [54, 72, 77]);
            } else {
                $this->db->where('pengguna_id', $marketing_id);
            }
        }
        
        $marketings = $this->db->get()->result();

        $rekap = [];
        $has_combined = false;

        foreach ($marketings as $m) {
            $m_id = $m->pengguna_id;

            // Jika m_id adalah 72 atau 77, kita lewati karena digabung ke 54; 33 (GM) juga dilewati kecuali diminta eksplisit
            if ($m_id == 72 || $m_id == 77 || ($m_id == 33 && (int)$marketing_id !== 33)) {
                continue;
            }

            $query_ids = [$m_id];
            $display_name = $m->nama;

            if ($m_id == 54) {
                $query_ids = [54, 72, 77];
                $display_name = 'Kantor Pusat [Bob Ariyos, CRO & Buldani]';
                $has_combined = true;
            } elseif ($m_id == 747) {
                $display_name = 'After Sales Service';
            } elseif ($m_id == 754) {
                $display_name = 'VISILAB';
            }

            // 1. Jumlah Funnel Hot yang BELUM closing (status_funnel = 'Hot', tahun berjalan, is_achieved = 0)
            $this->db->where_in('marketing_id', $query_ids);
            $this->db->where([
                'tahun' => $tahun,
                'status_funnel' => 'Hot',
                'is_achieved' => 0,
                'deleted' => 0
            ]);
            $jml_hot = $this->db->count_all_results('marketing_target_penjualan');

            // 2. Nilai Hot Pipeline (SUM harga_jual untuk status_funnel = 'Hot', tahun berjalan, is_achieved = 0)
            $this->db->select_sum('harga_jual');
            $this->db->where_in('marketing_id', $query_ids);
            $this->db->where([
                'tahun' => $tahun,
                'status_funnel' => 'Hot',
                'is_achieved' => 0,
                'deleted' => 0
            ]);
            $query_val = $this->db->get('marketing_target_penjualan')->row();
            $nilai_hot = $query_val->harga_jual ? (float)$query_val->harga_jual : 0.0;

            // 3. Target Bulanan untuk bulan ini
            $target_bulanan = $this->get_target_bulanan($m_id, $tahun, $bulan);

            // 4. Potensi Closing Bulan Ini yang BELUM closing (Forecast Closing = Harga Jual * Persentase)
            $first_day = date('Y-m-01', strtotime("$tahun-$bulan-01"));
            $last_day = date('Y-m-t', strtotime("$tahun-$bulan-01"));

            $this->db->select('harga_jual, persentase_kecapaian');
            $this->db->from('marketing_target_penjualan');
            $this->db->where_in('marketing_id', $query_ids);
            $this->db->where([
                'is_achieved' => 0,
                'deleted' => 0
            ]);
            $this->db->where("estimasi_closing >= '$first_day'");
            $this->db->where("estimasi_closing <= '$last_day'");
            $funnels_month = $this->db->get()->result();

            $potensi_closing = 0;
            foreach ($funnels_month as $f) {
                $potensi_closing += ((float)$f->harga_jual * (int)$f->persentase_kecapaian) / 100;
            }

            // 5. Achievement Forecast (%) = (Potensi Closing Bulan Ini / Target Bulanan) * 100
            $achievement = 0;
            if ($target_bulanan > 0) {
                $achievement = ($potensi_closing / $target_bulanan) * 100;
            }

            // 6. Realisasi Achievement Penjualan (is_achieved = 1 pada bulan ini)
            $this->db->where_in('marketing_id', $query_ids);
            $this->db->where([
                'is_achieved' => 1,
                'deleted' => 0
            ]);
            $this->db->where("tgl_achievement >= '$first_day'");
            $this->db->where("tgl_achievement <= '$last_day'");
            $jumlah_achieved = $this->db->count_all_results('marketing_target_penjualan');

            $this->db->select_sum('nilai_achievement');
            $this->db->where_in('marketing_id', $query_ids);
            $this->db->where([
                'is_achieved' => 1,
                'deleted' => 0
            ]);
            $this->db->where("tgl_achievement >= '$first_day'");
            $this->db->where("tgl_achievement <= '$last_day'");
            $query_ach = $this->db->get('marketing_target_penjualan')->row();
            $nilai_achievement = $query_ach->nilai_achievement ? (float)$query_ach->nilai_achievement : 0.0;

            // 7. Realisasi vs Target (%) = (Nilai Achievement / Target Bulanan) * 100
            $realisasi_pct = 0;
            if ($target_bulanan > 0) {
                $realisasi_pct = ($nilai_achievement / $target_bulanan) * 100;
            }

            // 8. Gross & Weighted Pipeline (seluruh status aktif COOL/WARM/HOT per Spec D4)
            $this->db->select('harga_jual, persentase_kecapaian');
            $this->db->from('marketing_target_penjualan');
            $this->db->where_in('marketing_id', $query_ids);
            $this->db->where([
                'tahun' => $tahun,
                'is_achieved' => 0,
                'deleted' => 0
            ]);
            $active_opps = $this->db->get()->result();
            $gross_pipeline = 0.0;
            $weighted_pipeline = 0.0;
            foreach ($active_opps as $op) {
                $val = (float)$op->harga_jual;
                $gross_pipeline += $val;
                $weighted_pipeline += ($val * (int)$op->persentase_kecapaian) / 100;
            }

            // 9. Omzet Realisasi dari Faktur Penjualan / Invoice Accounting (POSTED, non-PROFORMA, per Spec M)
            $inv_row = $this->_query_invoice_omzet_aggregate($first_day, $last_day, $query_ids);
            $omzet_invoice = $inv_row['omzet'];
            $omzet_invoice_cnt = $inv_row['cnt'];
            $omzet_invoice_pct = ($target_bulanan > 0) ? (($omzet_invoice / $target_bulanan) * 100) : 0.0;

            $rekap[] = [
                'marketing_id' => $m_id,
                'nama_marketing' => $display_name,
                'jumlah_hot' => $jml_hot,
                'nilai_hot_pipeline' => $nilai_hot,
                'gross_pipeline' => $gross_pipeline,
                'weighted_pipeline' => $weighted_pipeline,
                'target_bulanan' => $target_bulanan,
                'potensi_closing' => $potensi_closing,
                'achievement' => round($achievement, 2),
                'jumlah_achieved' => $jumlah_achieved,
                'nilai_achievement' => $nilai_achievement,
                'realisasi_pct' => round($realisasi_pct, 2),
                'omzet_invoice' => round($omzet_invoice, 2),
                'omzet_invoice_cnt' => $omzet_invoice_cnt,
                'omzet_invoice_pct' => round($omzet_invoice_pct, 2)
            ];
        }

        return $rekap;
    }

    // === Integrasi Omzet Faktur Penjualan (Invoice Accounting) ===

    private function _invoice_net_expr()
    {
        $safeLegacy = "CASE WHEN REPLACE(REPLACE(TRIM(COALESCE(i.total_keseluruhan, '')), '.', ''), ',', '') REGEXP '^[0-9]+$' "
            . "THEN CAST(REPLACE(REPLACE(TRIM(i.total_keseluruhan), '.', ''), ',', '') AS DECIMAL(18,2)) ELSE 0 END";
        return "GREATEST(0, (CASE WHEN i.grand_total_dec > 0 THEN i.grand_total_dec ELSE {$safeLegacy} END) - COALESCE(i.total_retur_dec, 0)) * COALESCE(NULLIF(i.kurs, 0), 1)";
    }

    private function _apply_valid_invoice_filter()
    {
        $this->db->where('i.status', 1);
        $this->db->where('i.status_posting', 'POSTED');
        $this->db->where("(i.jenis_faktur IS NULL OR i.jenis_faktur <> 'PROFORMA')", NULL, FALSE);
    }

    private function _normalize_marketing_group($id_marketing, $nama_pengguna = NULL)
    {
        $id = (int)$id_marketing;
        if (in_array($id, [54, 72, 77], true)) {
            return ['id' => 54, 'nama' => 'Kantor Pusat [Bob Ariyos, CRO & Buldani]'];
        }
        if ($id === 747) {
            return ['id' => 747, 'nama' => 'After Sales Service'];
        }
        if ($id === 754) {
            return ['id' => 754, 'nama' => 'VISILAB'];
        }
        if ($id <= 0) {
            return ['id' => 0, 'nama' => 'Tanpa Kategori Marketing'];
        }
        return ['id' => $id, 'nama' => $nama_pengguna ?: ('Marketing #' . $id)];
    }

    private function _query_invoice_omzet_aggregate($tgl_dari, $tgl_sampai, $marketing_ids = NULL)
    {
        $netExpr = $this->_invoice_net_expr();
        $this->db->select("COUNT(DISTINCT i.id_invoice) AS cnt, COALESCE(SUM({$netExpr}), 0) AS total_omzet", FALSE);
        $this->db->from('invoice i');
        $this->_apply_valid_invoice_filter();
        $this->db->where('i.tgl_invoice >=', $tgl_dari);
        $this->db->where('i.tgl_invoice <=', $tgl_sampai);
        if (!empty($marketing_ids)) {
            $this->db->where_in('i.id_marketing', $marketing_ids);
        }
        $row = $this->db->get()->row();
        return [
            'cnt'   => $row ? (int)$row->cnt : 0,
            'omzet' => $row ? (float)$row->total_omzet : 0.0,
        ];
    }

    private function _count_working_days($tahun, $bulan)
    {
        $days = (int)date('t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));

        // Hormati metode alokasi target harian dari Master Konfigurasi Marketing (Spec I.3) jika tersedia
        if ($this->db && $this->db->table_exists('mkt_config')) {
            $rows = $this->db->where_in('config_key', ['daily_target_method', 'daily_target_custom_days'])
                ->get('mkt_config')->result();
            $cfg = [];
            foreach ($rows as $r) {
                $cfg[$r->config_key] = $r->config_value;
            }
            $method = $cfg['daily_target_method'] ?? 'working_days';
            if ($method === 'calendar_days') {
                return max(1, $days);
            }
            if ($method === 'custom_days' && !empty($cfg['daily_target_custom_days']) && is_numeric($cfg['daily_target_custom_days'])) {
                return max(1, min(31, (int)$cfg['daily_target_custom_days']));
            }
        }

        $workdays = 0;
        for ($d = 1; $d <= $days; $d++) {
            $dow = (int)date('N', strtotime(sprintf('%04d-%02d-%02d', $tahun, $bulan, $d)));
            if ($dow <= 5) {
                $workdays++;
            }
        }
        return max(1, $workdays);
    }

    /**
     * Ringkasan Dashboard Omzet Harian, Bulanan, YTD, per Marketing & Pivot Kategori Produk.
     * Sumber tunggal: tabel `invoice` (status_posting = POSTED, non-PROFORMA) & `detail_barang_invoice`.
     */
    public function get_omzet_invoice_summary($tahun, $bulan, $marketing_id = NULL, $tanggal = NULL)
    {
        $tahun = (int)$tahun ?: (int)date('Y');
        $bulan = (int)$bulan ?: (int)date('m');
        $days_in_month = (int)date('t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));
        $first_day = sprintf('%04d-%02d-01', $tahun, $bulan);
        $last_day  = sprintf('%04d-%02d-%02d', $tahun, $bulan, $days_in_month);
        $ytd_start = sprintf('%04d-01-01', $tahun);

        if ($tanggal && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $ref_date = $tanggal;
        } elseif ($tahun === (int)date('Y') && $bulan === (int)date('m')) {
            $ref_date = date('Y-m-d');
        } else {
            $ref_date = $last_day;
        }

        $filter_ids = NULL;
        if ($marketing_id !== NULL && $marketing_id !== '' && $marketing_id !== 'all') {
            $mid = (int)$marketing_id;
            $filter_ids = in_array($mid, [54, 72, 77], true) ? [54, 72, 77] : [$mid];
        }

        // 1. Target Bulanan & Tahunan: utamakan marketing_target_bulanan, fallback ke mkt_kpi_targets (Spec D5 & I)
        $this->db->select_sum('target_nominal');
        $this->db->where('tahun', $tahun);
        $this->db->where('bulan', $bulan);
        if ($filter_ids !== NULL) {
            $this->db->where_in('marketing_id', $filter_ids);
        }
        $t_bul = $this->db->get('marketing_target_bulanan')->row();
        $target_bulanan = ($t_bul && $t_bul->target_nominal) ? (float)$t_bul->target_nominal : 0.0;

        $this->db->select_sum('target_nominal');
        $this->db->where('tahun', $tahun);
        if ($filter_ids !== NULL) {
            $this->db->where_in('marketing_id', $filter_ids);
        }
        $t_thn = $this->db->get('marketing_target_bulanan')->row();
        $target_tahunan = ($t_thn && $t_thn->target_nominal) ? (float)$t_thn->target_nominal : 0.0;

        if (($target_bulanan <= 0.0 || $target_tahunan <= 0.0) && $this->db->table_exists('mkt_kpi_targets')) {
            if ($filter_ids !== NULL) {
                if ($target_bulanan <= 0.0) {
                    $kbRow = $this->db->select_sum('target_omzet')
                        ->where(['tahun' => $tahun, 'bulan' => $bulan])
                        ->where_in('marketing_id', $filter_ids)
                        ->get('mkt_kpi_targets')->row();
                    if ($kbRow && (float)$kbRow->target_omzet > 0) {
                        $target_bulanan = round((float)$kbRow->target_omzet, 2);
                    } else {
                        $kbDef = $this->db->select('target_omzet')
                            ->where(['tahun' => $tahun, 'bulan' => $bulan, 'marketing_id' => 0])
                            ->get('mkt_kpi_targets')->row();
                        if ($kbDef && (float)$kbDef->target_omzet > 0) {
                            $target_bulanan = round((float)$kbDef->target_omzet, 2);
                        }
                    }
                }
                if ($target_tahunan <= 0.0) {
                    $ktRow = $this->db->select_sum('target_omzet')
                        ->where('tahun', $tahun)
                        ->where_in('marketing_id', $filter_ids)
                        ->get('mkt_kpi_targets')->row();
                    if ($ktRow && (float)$ktRow->target_omzet > 0) {
                        $target_tahunan = round((float)$ktRow->target_omzet, 2);
                    } else {
                        $ktDef = $this->db->select_sum('target_omzet')
                            ->where(['tahun' => $tahun, 'marketing_id' => 0])
                            ->get('mkt_kpi_targets')->row();
                        if ($ktDef && (float)$ktDef->target_omzet > 0) {
                            $target_tahunan = round((float)$ktDef->target_omzet, 2);
                        }
                    }
                }
            } else {
                $this->load->model('md_pengguna');
                $mktUsersList = $this->md_pengguna->getPenggunaMarketing();
                $allKtRows = $this->db->select('bulan, marketing_id, target_omzet')
                    ->where('tahun', $tahun)
                    ->get('mkt_kpi_targets')->result_array();
                $ktMap = [];
                foreach ($allKtRows as $kr) {
                    $ktMap[(int)$kr['marketing_id']][(int)$kr['bulan']] = (float)($kr['target_omzet'] ?? 0);
                }
                if ($target_bulanan <= 0.0) {
                    $sumB = 0.0;
                    foreach ($mktUsersList as $mu) {
                        $uidM = (int)($mu->pengguna_id ?? 0);
                        $valM = $ktMap[$uidM][$bulan] ?? ($ktMap[0][$bulan] ?? 0.0);
                        $sumB += $valM;
                    }
                    if ($sumB > 0) {
                        $target_bulanan = round($sumB, 2);
                    }
                }
                if ($target_tahunan <= 0.0) {
                    $sumT = 0.0;
                    foreach ($mktUsersList as $mu) {
                        $uidM = (int)($mu->pengguna_id ?? 0);
                        for ($m = 1; $m <= 12; $m++) {
                            $sumT += $ktMap[$uidM][$m] ?? ($ktMap[0][$m] ?? 0.0);
                        }
                    }
                    if ($sumT > 0) {
                        $target_tahunan = round($sumT, 2);
                    }
                }
            }
        }

        $working_days  = $this->_count_working_days($tahun, $bulan);
        $target_harian = ($target_bulanan > 0) ? round($target_bulanan / $working_days, 2) : 0.0;

        // 2. Omzet Harian dalam bulan terpilih (per tanggal invoice)
        $netExpr = $this->_invoice_net_expr();
        $this->db->select("DATE(i.tgl_invoice) AS tgl, COUNT(DISTINCT i.id_invoice) AS cnt, COALESCE(SUM({$netExpr}), 0) AS total_omzet", FALSE);
        $this->db->from('invoice i');
        $this->_apply_valid_invoice_filter();
        $this->db->where('i.tgl_invoice >=', $first_day);
        $this->db->where('i.tgl_invoice <=', $last_day);
        if ($filter_ids !== NULL) {
            $this->db->where_in('i.id_marketing', $filter_ids);
        }
        $this->db->group_by('DATE(i.tgl_invoice)');
        $daily_rows = $this->db->get()->result();

        $daily_map = [];
        foreach ($daily_rows as $dr) {
            $daily_map[$dr->tgl] = [
                'omzet' => (float)$dr->total_omzet,
                'cnt'   => (int)$dr->cnt,
            ];
        }

        $daily_series = [];
        $omzet_bulanan = 0.0;
        $invoice_count_bulan = 0;
        for ($d = 1; $d <= $days_in_month; $d++) {
            $dt = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
            $val = isset($daily_map[$dt]) ? $daily_map[$dt]['omzet'] : 0.0;
            $cnt = isset($daily_map[$dt]) ? $daily_map[$dt]['cnt'] : 0;
            $omzet_bulanan += $val;
            $invoice_count_bulan += $cnt;
            $daily_series[] = [
                'tanggal'         => $dt,
                'label'           => sprintf('%02d', $d),
                'omzet'           => round($val, 2),
                'invoice_count'   => $cnt,
                'target_harian'   => $target_harian,
                'achievement_pct' => ($target_harian > 0) ? round(($val / $target_harian) * 100, 2) : 0.0,
            ];
        }

        $omzet_harian = isset($daily_map[$ref_date]) ? $daily_map[$ref_date]['omzet'] : 0.0;
        $invoice_count_harian = isset($daily_map[$ref_date]) ? $daily_map[$ref_date]['cnt'] : 0;

        // 3. Omzet YTD (awal tahun s/d ref_date atau akhir bulan terpilih)
        $ytd_end = ($ref_date <= $last_day) ? $last_day : $ref_date;
        $ytd_agg = $this->_query_invoice_omzet_aggregate($ytd_start, $ytd_end, $filter_ids);
        $omzet_ytd = $ytd_agg['omzet'];

        // 4. Metadata sinkronisasi & jumlah invoice DRAFT pada bulan ini
        $this->db->select("MAX(COALESCE(i.posted_at, i.tgl_invoice)) AS last_sync", FALSE);
        $this->db->from('invoice i');
        $this->_apply_valid_invoice_filter();
        $sync_row = $this->db->get()->row();
        $last_invoice_at = ($sync_row && !empty($sync_row->last_sync)) ? $sync_row->last_sync : NULL;

        $this->db->from('invoice i');
        $this->db->where('i.status', 1);
        $this->db->where('i.status_posting', 'DRAFT');
        $this->db->where('i.tgl_invoice >=', $first_day);
        $this->db->where('i.tgl_invoice <=', $last_day);
        if ($filter_ids !== NULL) {
            $this->db->where_in('i.id_marketing', $filter_ids);
        }
        $draft_count_bulan = (int)$this->db->count_all_results();

        // 5. Rekap per Marketing (atribusi langsung dari invoice.id_marketing sesuai Spec M6)
        $this->db->select("i.id_marketing, p.nama AS nama_marketing, COUNT(DISTINCT i.id_invoice) AS cnt, COALESCE(SUM({$netExpr}), 0) AS total_omzet", FALSE);
        $this->db->from('invoice i');
        $this->db->join('pengguna p', 'p.pengguna_id = i.id_marketing', 'left');
        $this->_apply_valid_invoice_filter();
        $this->db->where('i.tgl_invoice >=', $first_day);
        $this->db->where('i.tgl_invoice <=', $last_day);
        if ($filter_ids !== NULL) {
            $this->db->where_in('i.id_marketing', $filter_ids);
        }
        $this->db->group_by('i.id_marketing, p.nama');
        $mkt_rows = $this->db->get()->result();

        $by_marketing = [];
        foreach ($mkt_rows as $mr) {
            $grp = $this->_normalize_marketing_group($mr->id_marketing, $mr->nama_marketing);
            $gid = $grp['id'];
            if (!isset($by_marketing[$gid])) {
                $by_marketing[$gid] = [
                    'marketing_id'   => $gid,
                    'nama_marketing' => $grp['nama'],
                    'invoice_count'  => 0,
                    'omzet'          => 0.0,
                ];
            }
            $by_marketing[$gid]['invoice_count'] += (int)$mr->cnt;
            $by_marketing[$gid]['omzet'] = round($by_marketing[$gid]['omzet'] + (float)$mr->total_omzet, 2);
        }
        usort($by_marketing, function ($a, $b) {
            return $b['omzet'] <=> $a['omzet'];
        });

        // 6. Pivot Silang Marketing x Kategori Produk direkonsiliasi penuh terhadap net omzet invoice (Spec M5, M6 & M8.3-M8.5)
        $this->db->select("i.id_invoice, i.id_marketing, p.nama AS nama_marketing, ({$netExpr}) AS net_omzet", FALSE);
        $this->db->from('invoice i');
        $this->db->join('pengguna p', 'p.pengguna_id = i.id_marketing', 'left');
        $this->_apply_valid_invoice_filter();
        $this->db->where('i.tgl_invoice >=', $first_day);
        $this->db->where('i.tgl_invoice <=', $last_day);
        if ($filter_ids !== NULL) {
            $this->db->where_in('i.id_marketing', $filter_ids);
        }
        $validInvRows = $this->db->get()->result();

        $invListForPivot = [];
        $validInvIds     = [];
        foreach ($validInvRows as $vr) {
            $grp = $this->_normalize_marketing_group($vr->id_marketing, $vr->nama_marketing);
            $invListForPivot[] = [
                'id_invoice'     => (int)$vr->id_invoice,
                'group_id'       => $grp['id'],
                'nama_marketing' => $grp['nama'],
                'net_omzet'      => (float)$vr->net_omzet,
            ];
            $validInvIds[] = (int)$vr->id_invoice;
        }

        $lineItemsForPivot = [];
        if (!empty($validInvIds)) {
            $lineExpr = "GREATEST(0, COALESCE(NULLIF(dbi.harga_total, 0), (COALESCE(dbi.qty, 0) * COALESCE(dbi.harga, 0)) - COALESCE(dbi.discount, 0))) * COALESCE(NULLIF(i.kurs, 0), 1)";
            $this->db->select("dbi.id_invoice, COALESCE(kb.nama_kategori, 'Lainnya') AS nama_kategori, COALESCE(SUM({$lineExpr}), 0) AS line_omzet, COALESCE(SUM(dbi.qty), 0) AS qty", FALSE);
            $this->db->from('detail_barang_invoice dbi');
            $this->db->join('invoice i', 'i.id_invoice = dbi.id_invoice', 'inner');
            $this->db->join('barang b', 'b.id_barang = dbi.id_barang', 'left');
            $this->db->join('kategori_barang kb', 'kb.id_kategori = b.id_kategori', 'left');
            $this->db->where('dbi.status', 1);
            $this->db->where_in('dbi.id_invoice', $validInvIds);
            $this->db->group_by('dbi.id_invoice, kb.nama_kategori');
            $lineItemsForPivot = $this->db->get()->result_array();
        }

        $this->load->library('Marketing_kpi_engine');
        $pivotRes       = Marketing_kpi_engine::allocateInvoicePivot($invListForPivot, $lineItemsForPivot);
        $by_category    = $pivotRes['by_category'];
        $category_names = $pivotRes['pivot_categories'];
        $pivot_matrix   = $pivotRes['pivot_matrix'];

        $ach_harian_pct  = ($target_harian > 0) ? round(($omzet_harian / $target_harian) * 100, 2) : 0.0;
        $ach_bulanan_pct = ($target_bulanan > 0) ? round(($omzet_bulanan / $target_bulanan) * 100, 2) : 0.0;
        $ach_ytd_pct     = ($target_tahunan > 0) ? round(($omzet_ytd / $target_tahunan) * 100, 2) : 0.0;

        return [
            'tahun'                  => $tahun,
            'bulan'                  => $bulan,
            'ref_date'               => $ref_date,
            'working_days'           => $working_days,
            'target_harian'          => $target_harian,
            'target_bulanan'         => round($target_bulanan, 2),
            'target_tahunan'         => round($target_tahunan, 2),
            'omzet_harian'           => round($omzet_harian, 2),
            'gap_harian'             => round($omzet_harian - $target_harian, 2),
            'achievement_harian_pct' => $ach_harian_pct,
            'kpi_harian_capped_pct'  => min(120.0, $ach_harian_pct),
            'omzet_bulanan'          => round($omzet_bulanan, 2),
            'gap_bulanan'            => round($omzet_bulanan - $target_bulanan, 2),
            'achievement_bulanan_pct'=> $ach_bulanan_pct,
            'kpi_bulanan_capped_pct' => min(120.0, $ach_bulanan_pct),
            'omzet_ytd'              => round($omzet_ytd, 2),
            'gap_tahunan'            => round($omzet_ytd - $target_tahunan, 2),
            'achievement_ytd_pct'    => $ach_ytd_pct,
            'invoice_count_harian'   => $invoice_count_harian,
            'invoice_count_bulan'    => $invoice_count_bulan,
            'draft_count_bulan'      => $draft_count_bulan,
            'last_invoice_at'        => $last_invoice_at,
            'daily_series'           => $daily_series,
            'by_marketing'           => array_values($by_marketing),
            'by_category'            => array_values($by_category),
            'pivot_categories'       => $category_names,
            'pivot_matrix'           => array_values($pivot_matrix),
        ];
    }
}
