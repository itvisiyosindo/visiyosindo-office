<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_laporan
 * Katalog Laporan Keuangan Lengkap (Accurate Online Style):
 * Laba Rugi, Laba Rugi 12 Bulan, Neraca (Balance Check), Arus Kas, Perubahan Ekuitas,
 * Analisa Laba Kotor (Produk/Customer/Marketing), Cetak A4/PDF, Export Excel & Tutup Buku Tahunan.
 */
class Acc_laporan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_reports', 'md_acc_reports');
        $this->load->model('Md_acc_reports_catalog', 'md_acc_reports_catalog');
        $this->load->model('Md_acc_closing', 'md_acc_closing');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
        $this->load->library('Accounting_engine', null, 'acc_engine');
    }

    private function _requirePageAccess()
    {
        if (!isAccountingUser() && !isAdmin()) {
            redirect(base_url('dashboard'));
        }
    }

    private function _requireAjaxAccess()
    {
        if (!isAccountingUser() && !isAdmin()) {
            ajaxReturnDie('error', 'Akses ditolak: Hanya tim Accounting atau Administrator.');
        }
    }

    public function index()
    {
        $this->_requirePageAccess();
        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_laporan';
        $page_data['page_title']     = 'Daftar Laporan';
        $page_data['page_desc']      = 'Katalog Daftar Laporan Accurate Style — Keuangan, Penjualan, Persediaan, Pajak & Analisa';
        $page_data['default_dari']   = date('Y-m-01');
        $page_data['default_sampai'] = date('Y-m-d');
        $page_data['default_tahun']  = (int) date('Y');
        $page_data['divisi_list']    = $this->md_acc_closing->getDivisiList(true);
        $page_data['kategori_list']  = $this->md_acc_inventory->getKategoriOptions();
        $page_data['gudang_list']    = $this->md_acc_inventory->getGudangOptions();
        $page_data['sales_list']     = $this->db->select('pengguna_id, nama')->from('pengguna')->where('status', 1)->order_by('nama', 'ASC')->get()->result();
        $page_data['catalog_defs']   = Md_acc_reports_catalog::getCatalogDefinitions();
        $page_data['memorize_list']  = $this->md_acc_reports_catalog->getMemorizeList((int) sessPenggunaId());
        $page_data['pengaturan']     = $this->md_acc_core->getPengaturan();

        $this->load->view('index', $page_data);
    }

    private function _parseDivisiFilter()
    {
        $divisiIdsRaw = $this->input->get_post('divisi_ids', true);
        if (is_string($divisiIdsRaw) && trim($divisiIdsRaw) !== '') {
            $divisiIdsRaw = explode(',', $divisiIdsRaw);
        }
        if (is_array($divisiIdsRaw)) {
            $clean = array_values(array_filter(array_map('intval', $divisiIdsRaw), function ($v) { return $v > 0; }));
            if (!empty($clean)) {
                return $clean;
            }
        }
        return (int) $this->input->get_post('id_divisi', true);
    }

    public function ajax_laba_rugi()
    {
        $this->_requireAjaxAccess();
        $dari     = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-m-01');
        $sampai   = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $divisi   = $this->_parseDivisiFilter();
        $compare  = strtoupper(trim((string) $this->input->get_post('compare', true))) ?: 'NONE';
        $options  = [
            'only_total'          => $this->input->get_post('only_total', true) === '1',
            'show_parent'         => $this->input->get_post('show_parent', true) !== '0',
            'show_child'          => $this->input->get_post('show_child', true) !== '0',
            'include_zero'        => $this->input->get_post('include_zero', true) === '1',
            'show_parent_balance' => $this->input->get_post('show_parent_balance', true) !== '0',
        ];
        $data = ($compare !== 'NONE')
            ? $this->md_acc_reports->getLabaRugiComparative($dari, $sampai, $compare, is_array($divisi) ? 0 : (int) $divisi)
            : $this->md_acc_reports->getLabaRugi($dari, $sampai, $divisi, $options);
        ajaxReturnDie('success', 'OK', $data);
    }

    public function ajax_grafik_penjualan()
    {
        $this->_requireAjaxAccess();
        $dari   = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01');
        $sampai = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $divisi = $this->_parseDivisiFilter();
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getGrafikPenjualanBulanan($dari, $sampai, $divisi));
    }

    public function ajax_nilai_persediaan()
    {
        $this->_requireAjaxAccess();
        $dari    = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-m-01');
        $sampai  = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $filters = [
            'id_kategori'  => (int) $this->input->get_post('id_kategori', true),
            'include_zero' => $this->input->get_post('include_zero', true) === '1',
            'keyword'      => trim((string) $this->input->get_post('keyword', true)),
            'page'         => (int) ($this->input->get_post('page', true) ?: 1),
            'per_page'     => (int) ($this->input->get_post('per_page', true) ?: 50),
        ];
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getNilaiPersediaan($dari, $sampai, $filters));
    }

    public function ajax_save_divisi()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_closing->saveDivisi([
            'kode_divisi' => trim((string) $this->input->post('kode_divisi', true)),
            'nama_divisi' => trim((string) $this->input->post('nama_divisi', true)),
            'keterangan'  => trim((string) $this->input->post('keterangan', true)),
        ]);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        ajaxReturnDie('success', 'Divisi berhasil ditambahkan.', $this->md_acc_closing->getDivisiList(true));
    }

    public function ajax_laba_rugi_bulanan()
    {
        $this->_requireAjaxAccess();
        $tahun = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getLabaRugiBulanan($tahun));
    }

    public function ajax_neraca()
    {
        $this->_requireAjaxAccess();
        $asOf    = trim((string) $this->input->get_post('as_of', true)) ?: date('Y-m-d');
        $compare = strtoupper(trim((string) $this->input->get_post('compare', true))) ?: 'NONE';
        $data    = ($compare !== 'NONE')
            ? $this->md_acc_reports->getNeracaComparative($asOf, $compare)
            : $this->md_acc_reports->getNeraca($asOf);
        ajaxReturnDie('success', 'OK', $data);
    }

    public function ajax_neraca_skontro()
    {
        $this->_requireAjaxAccess();
        $asOf = trim((string) $this->input->get_post('as_of', true))
            ?: (trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d'));
        $options = [
            'only_total'          => $this->input->get_post('only_total', true) === '1',
            'show_parent'         => $this->input->get_post('show_parent', true) !== '0',
            'show_child'          => $this->input->get_post('show_child', true) !== '0',
            'include_zero'        => $this->input->get_post('include_zero', true) === '1',
            'show_parent_balance' => $this->input->get_post('show_parent_balance', true) !== '0',
        ];
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getNeracaSkontro($asOf, $options));
    }

    public function ajax_rasio_keuangan()
    {
        $this->_requireAjaxAccess();
        $dari     = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01');
        $sampai   = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $idDivisi = (int) $this->input->get_post('id_divisi', true);
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getFinancialRatios($dari, $sampai, $idDivisi));
    }

    public function ajax_health_check()
    {
        $this->_requireAjaxAccess();
        $asOf = trim((string) $this->input->get_post('as_of', true)) ?: date('Y-m-d');
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getPreClosingHealthCheck($asOf));
    }

    public function ajax_real_omset_ppn_cost()
    {
        $this->_requireAjaxAccess();
        $dari     = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01');
        $sampai   = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $idDivisi = (int) $this->input->get_post('id_divisi', true);
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getRealOmsetPpnCost($dari, $sampai, $idDivisi));
    }

    public function ajax_update_coa_pajak()
    {
        $this->_requireAjaxAccess();
        $idCoa = (int) $this->input->post('id_coa', true);
        $klas  = strtoupper(trim((string) $this->input->post('klasifikasi_pajak', true)));
        if ($idCoa <= 0 || !in_array($klas, ['DIAKUI_PPN', 'DIAKUI_PAJAK', 'TIDAK_DIAKUI_PAJAK'], true)) {
            ajaxReturnDie('error', 'Parameter akun atau klasifikasi pajak tidak valid.');
        }
        $coa = $this->md_acc_core->getCoaById($idCoa);
        if (!$coa) {
            ajaxReturnDie('error', 'Akun COA tidak ditemukan.');
        }
        $this->md_acc_core->saveCoa(['klasifikasi_pajak' => $klas], $idCoa);
        addlog('Klasifikasi Pajak COA', "Ubah {$coa->kode_akun} ({$coa->nama_akun}) -> {$klas}");
        ajaxReturnDie('success', 'Klasifikasi pajak akun diperbarui.');
    }

    public function ajax_arus_kas()
    {
        $this->_requireAjaxAccess();
        $dari   = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01');
        $sampai = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $metode = strtoupper(trim((string) $this->input->get_post('metode', true)));
        $data   = ($metode === 'TAK_LANGSUNG' || $metode === 'INDIRECT')
            ? $this->md_acc_reports->getArusKasTakLangsung($dari, $sampai)
            : $this->md_acc_reports->getArusKas($dari, $sampai);
        ajaxReturnDie('success', 'OK', $data);
    }

    public function ajax_cashflow_forecast()
    {
        $this->_requireAjaxAccess();
        $asOf = trim((string) $this->input->get_post('as_of', true)) ?: date('Y-m-d');
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getCashFlowForecast($asOf));
    }

    public function ajax_accurate_extra()
    {
        $this->_requireAjaxAccess();
        $rep    = strtolower(trim((string) $this->input->get_post('report', true)));
        $dari   = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01');
        $sampai = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $zero   = $this->input->get_post('include_zero', true) === '1';

        switch ($rep) {
            case 'laba_rugi_cabang':
                $data = $this->md_acc_reports->getLabaRugiPerCabang($dari, $sampai);
                break;
            case 'arus_kas_tak_langsung':
                $data = $this->md_acc_reports->getArusKasTakLangsung($dari, $sampai);
                $data['tgl_dari']   = $dari;
                $data['tgl_sampai'] = $sampai;
                break;
            case 'neraca_percobaan':
                $data = $this->md_acc_reports->getNeracaPercobaan($dari, $sampai, $zero);
                break;
            case 'rincian_buku_besar':
                $data = $this->md_acc_reports->getRincianBukuBesar($dari, $sampai, 0, false);
                break;
            case 'rekening_koran':
                $data = $this->md_acc_reports->getRincianBukuBesar($dari, $sampai, 0, true);
                break;
            case 'penjualan_pelanggan':
                $data = $this->md_acc_reports->getPenjualanPerEntitas($dari, $sampai, 'CUSTOMER');
                break;
            case 'penjualan_barang':
                $data = $this->md_acc_reports->getPenjualanPerEntitas($dari, $sampai, 'PRODUK');
                break;
            case 'penjualan_sales':
                $data = $this->md_acc_reports->getPenjualanPerEntitas($dari, $sampai, 'SALES');
                break;
            default:
                ajaxReturnDie('error', 'Jenis laporan tidak dikenali.');
                return;
        }
        ajaxReturnDie('success', 'OK', $data);
    }

    /**
     * Unified 16-Category Accurate Report Catalog Executor (100+ generic reports).
     */
    public function ajax_catalog_report()
    {
        $this->_requireAjaxAccess();
        $rep = strtolower(trim((string) $this->input->get_post('report', true)));
        if ($rep === '') {
            ajaxReturnDie('error', 'Parameter jenis laporan wajib diisi.');
        }
        $divisi = $this->_parseDivisiFilter();
        $sampai = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $params = [
            'tgl_dari'     => trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01'),
            'tgl_sampai'   => $sampai,
            'as_of'        => trim((string) $this->input->get_post('as_of', true)) ?: $sampai,
            'id_divisi'    => is_array($divisi) ? (int) ($divisi[0] ?? 0) : (int) $divisi,
            'divisi_ids'   => is_array($divisi) ? $divisi : [],
            'id_gudang'    => (int) $this->input->get_post('id_gudang', true),
            'id_kategori'  => (int) $this->input->get_post('id_kategori', true),
            'status_pajak' => strtoupper(trim((string) $this->input->get_post('status_pajak', true))) ?: 'ALL',
            'id_sales'     => (int) $this->input->get_post('id_sales', true),
            'include_zero' => $this->input->get_post('include_zero', true) === '1',
        ];
        $data = $this->md_acc_reports_catalog->runReport($rep, $params, $this->md_acc_reports);
        ajaxReturnDie('success', 'OK', $data);
    }

    public function ajax_memorize_list()
    {
        $this->_requireAjaxAccess();
        ajaxReturnDie('success', 'OK', $this->md_acc_reports_catalog->getMemorizeList((int) sessPenggunaId()));
    }

    public function ajax_memorize_save()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_reports_catalog->saveMemorize([
            'report_id'    => trim((string) $this->input->post('report_id', true)),
            'judul_custom' => trim((string) $this->input->post('judul_custom', true)),
            'kategori'     => trim((string) $this->input->post('kategori', true)) ?: 'keuangan',
            'deskripsi'    => trim((string) $this->input->post('deskripsi', true)),
            'params_json'  => (string) $this->input->post('params_json', false),
        ], (int) sessPenggunaId());
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        ajaxReturnDie('success', 'Laporan berhasil disimpan ke Memorize.', [
            'id'   => $res['id'],
            'list' => $this->md_acc_reports_catalog->getMemorizeList((int) sessPenggunaId()),
        ]);
    }

    public function ajax_memorize_delete($id = 0)
    {
        $this->_requireAjaxAccess();
        $delId = (int) $id ?: (int) $this->input->post('id', true);
        if ($delId <= 0) {
            ajaxReturnDie('error', 'ID Memorize tidak valid.');
        }
        $this->md_acc_reports_catalog->deleteMemorize($delId);
        ajaxReturnDie('success', 'Shortcut Memorize dihapus.', $this->md_acc_reports_catalog->getMemorizeList((int) sessPenggunaId()));
    }

    public function ajax_ekuitas()
    {
        $this->_requireAjaxAccess();
        $tahun = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getPerubahanEkuitas($tahun));
    }

    public function ajax_laba_kotor()
    {
        $this->_requireAjaxAccess();
        $dari   = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01');
        $sampai = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $grp    = trim((string) $this->input->get_post('group_by', true)) ?: 'PRODUK';
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getLabaKotorAnalisa($dari, $sampai, $grp));
    }

    public function ajax_tutup_buku_tahunan()
    {
        $this->_requireAjaxAccess();
        $tahun = (int) ($this->input->post('tahun', true) ?: date('Y'));
        $res   = $this->md_acc_closing->postYearEndClosing($tahun, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Tutup Buku Tahunan', "Year-End Closing Tahun {$tahun} -> {$res['no_jurnal']}");
        ajaxReturnDie('success', "Tutup Buku Tahunan {$tahun} berhasil diposting ({$res['no_jurnal']}).", $res);
    }

    public function print_report()
    {
        $this->_requirePageAccess();
        $type   = strtolower(trim((string) $this->input->get('type', true))) ?: 'laba_rugi';
        $dari   = trim((string) $this->input->get('tgl_dari', true)) ?: date('Y-01-01');
        $sampai = trim((string) $this->input->get('tgl_sampai', true)) ?: date('Y-m-d');
        $tahun  = (int) ($this->input->get('tahun', true) ?: date('Y'));

        $data = [
            'type'       => $type,
            'pengaturan' => $this->md_acc_core->getPengaturan(),
            'tgl_dari'   => $dari,
            'tgl_sampai' => $sampai,
            'tahun'      => $tahun,
        ];

        if ($type === 'neraca') {
            $data['report'] = $this->md_acc_reports->getNeraca($sampai);
        } elseif ($type === 'neraca_skontro') {
            $asOf = trim((string) $this->input->get('as_of', true)) ?: $sampai;
            $data['tgl_sampai'] = $asOf;
            $data['report'] = $this->md_acc_reports->getNeracaSkontro($asOf, [
                'only_total'          => $this->input->get('only_total', true) === '1',
                'show_parent'         => $this->input->get('show_parent', true) !== '0',
                'show_child'          => $this->input->get('show_child', true) !== '0',
                'include_zero'        => $this->input->get('include_zero', true) === '1',
                'show_parent_balance' => $this->input->get('show_parent_balance', true) !== '0',
            ]);
        } elseif ($type === 'arus_kas' || $type === 'arus_kas_tak_langsung') {
            $data['type']   = 'arus_kas';
            $data['report'] = ($type === 'arus_kas_tak_langsung')
                ? $this->md_acc_reports->getArusKasTakLangsung($dari, $sampai)
                : $this->md_acc_reports->getArusKas($dari, $sampai);
        } elseif ($type === 'laba_rugi_cabang') {
            $data['report'] = $this->md_acc_reports->getLabaRugiPerCabang($dari, $sampai);
        } elseif ($type === 'neraca_percobaan') {
            $data['report'] = $this->md_acc_reports->getNeracaPercobaan($dari, $sampai, $this->input->get('include_zero', true) === '1');
        } elseif ($type === 'rincian_buku_besar') {
            $data['report'] = $this->md_acc_reports->getRincianBukuBesar($dari, $sampai, 0, false);
        } elseif ($type === 'rekening_koran') {
            $data['report'] = $this->md_acc_reports->getRincianBukuBesar($dari, $sampai, 0, true);
        } elseif ($type === 'penjualan_pelanggan') {
            $data['report'] = $this->md_acc_reports->getPenjualanPerEntitas($dari, $sampai, 'CUSTOMER');
        } elseif ($type === 'penjualan_barang') {
            $data['report'] = $this->md_acc_reports->getPenjualanPerEntitas($dari, $sampai, 'PRODUK');
        } elseif ($type === 'penjualan_sales') {
            $data['report'] = $this->md_acc_reports->getPenjualanPerEntitas($dari, $sampai, 'SALES');
        } elseif ($type === 'ekuitas') {
            $data['report'] = $this->md_acc_reports->getPerubahanEkuitas($tahun);
        } elseif ($type === 'grafik_penjualan') {
            $divisi         = $this->_parseDivisiFilter();
            $data['report'] = $this->md_acc_reports->getGrafikPenjualanBulanan($dari, $sampai, $divisi);
        } elseif ($type === 'nilai_persediaan') {
            $data['report'] = $this->md_acc_reports->getNilaiPersediaan($dari, $sampai, [
                'id_kategori'  => (int) $this->input->get('id_kategori', true),
                'include_zero' => $this->input->get('include_zero', true) === '1',
                'all_rows'     => true,
            ]);
        } elseif ($type === 'laba_rugi' || $type === 'laba_rugi_standar') {
            $data['type']   = 'laba_rugi';
            $divisi         = $this->_parseDivisiFilter();
            $options        = [
                'only_total'          => $this->input->get('only_total', true) === '1',
                'show_parent'         => $this->input->get('show_parent', true) !== '0',
                'show_child'          => $this->input->get('show_child', true) !== '0',
                'include_zero'        => $this->input->get('include_zero', true) === '1',
                'show_parent_balance' => $this->input->get('show_parent_balance', true) !== '0',
            ];
            $data['report'] = $this->md_acc_reports->getLabaRugi($dari, $sampai, $divisi, $options);
        } else {
            $divisi = $this->_parseDivisiFilter();
            $params = [
                'tgl_dari'     => $dari,
                'tgl_sampai'   => $sampai,
                'as_of'        => trim((string) $this->input->get('as_of', true)) ?: $sampai,
                'id_divisi'    => is_array($divisi) ? (int) ($divisi[0] ?? 0) : (int) $divisi,
                'divisi_ids'   => is_array($divisi) ? $divisi : [],
                'id_gudang'    => (int) $this->input->get('id_gudang', true),
                'id_kategori'  => (int) $this->input->get('id_kategori', true),
                'status_pajak' => strtoupper(trim((string) $this->input->get('status_pajak', true))) ?: 'ALL',
                'id_sales'     => (int) $this->input->get('id_sales', true),
                'include_zero' => $this->input->get('include_zero', true) === '1',
            ];
            $data['type']   = 'generic_catalog';
            $data['report'] = $this->md_acc_reports_catalog->runReport($type, $params, $this->md_acc_reports);
        }

        $this->load->view('pages/acc_core/v_print_laporan', $data);
    }

    public function export_excel()
    {
        $this->_requirePageAccess();
        $type   = strtolower(trim((string) $this->input->get('type', true))) ?: 'laba_rugi';
        $dari   = trim((string) $this->input->get('tgl_dari', true)) ?: date('Y-01-01');
        $sampai = trim((string) $this->input->get('tgl_sampai', true)) ?: date('Y-m-d');
        $tahun  = (int) ($this->input->get('tahun', true) ?: date('Y'));

        $rows = [];
        if ($type === 'neraca' || $type === 'neraca_skontro') {
            $asOf = trim((string) $this->input->get('as_of', true)) ?: $sampai;
            $r = $this->md_acc_reports->getNeraca($asOf);
            $rows[] = ['NERACA (INDUK SKONTRO) PER ' . $asOf, '', ''];
            $rows[] = ['Kode Akun', 'Nama Akun', 'Saldo (IDR)'];
            foreach (['aset_lancar' => 'ASET LANCAR', 'aset_tidak_lancar' => 'ASET TIDAK LANCAR', 'liabilitas_pendek' => 'LIABILITAS JANGKA PENDEK', 'liabilitas_panjang' => 'LIABILITAS JANGKA PANJANG', 'ekuitas' => 'EKUITAS'] as $k => $lbl) {
                $rows[] = [$lbl, '', ''];
                foreach ($r['sections'][$k] as $it) {
                    $rows[] = [$it['kode_akun'], $it['nama_akun'], $it['nilai']];
                }
            }
            $rows[] = ['', 'TOTAL ASET', $r['total_aset']];
            $rows[] = ['', 'TOTAL LIABILITAS + EKUITAS', $r['total_liabilitas_ekuitas']];
        } elseif ($type === 'arus_kas' || $type === 'arus_kas_tak_langsung') {
            $r = ($type === 'arus_kas_tak_langsung')
                ? $this->md_acc_reports->getArusKasTakLangsung($dari, $sampai)
                : $this->md_acc_reports->getArusKas($dari, $sampai);
            $rows[] = ['LAPORAN ARUS KAS ' . ($type === 'arus_kas_tak_langsung' ? '(METODE TAK LANGSUNG)' : '(METODE LANGSUNG)') . " ({$dari} s/d {$sampai})", ''];
            $rows[] = ['Aktivitas', 'Kas Masuk / (Keluar)'];
            foreach (['operasi' => 'Aktivitas Operasi', 'investasi' => 'Aktivitas Investasi', 'pendanaan' => 'Aktivitas Pendanaan'] as $k => $lbl) {
                $rows[] = [$lbl, ''];
                foreach (($r['sections'][$k] ?? []) as $it) {
                    $rows[] = [$it['label'], $it['nilai']];
                }
            }
            $rows[] = ['Arus Kas Bersih Aktivitas Operasi', $r['net_operasi'] ?? 0];
            $rows[] = ['Arus Kas Bersih Aktivitas Investasi', $r['net_investasi'] ?? 0];
            $rows[] = ['Arus Kas Bersih Aktivitas Pendanaan', $r['net_pendanaan'] ?? 0];
            $rows[] = ['Saldo Kas Awal', $r['opening_cash'] ?? 0];
            $rows[] = ['Kenaikan / (Penurunan) Kas', $r['net_change'] ?? 0];
            $rows[] = ['Saldo Kas Akhir', $r['closing_cash'] ?? 0];
        } elseif ($type === 'real_ppn_cost') {
            $idDivisi = (int) $this->input->get('id_divisi', true);
            $r = $this->md_acc_reports->getRealOmsetPpnCost($dari, $sampai, $idDivisi);
            $rows[] = ["LAPORAN REAL OMSET, REAL PPN & COST FISKAL ({$dari} s/d {$sampai})", '', ''];
            $rows[] = ['Kategori / Kode Akun', 'Uraian', 'Nilai (IDR)'];
            $rows[] = ['A. REAL OMSET & PPN', '', ''];
            $rows[] = ['', 'Omset Kena PPN (DPP Invoice)', $r['omset']['omset_ppn_idr']];
            $rows[] = ['', 'Omset Non-PPN (Invoice)', $r['omset']['omset_non_ppn_idr']];
            $rows[] = ['', 'TOTAL REAL OMSET (GL / Komersial)', $r['omset']['real_omset_idr']];
            $rows[] = ['', 'Real PPN Keluaran', $r['ppn']['ppn_keluaran_idr']];
            $rows[] = ['', 'Real PPN Masukan', $r['ppn']['ppn_masukan_idr']];
            $rows[] = ['', 'PPN Net (' . $r['ppn']['status_ppn'] . ')', $r['ppn']['ppn_net_idr']];
            $rows[] = ['B. PEMBELIAN (PPN vs NON-PPN)', '', ''];
            $rows[] = ['', 'Pembelian Diakui PPN (DPP)', $r['pembelian']['beli_ppn_idr']];
            $rows[] = ['', 'Pembelian Non-PPN', $r['pembelian']['beli_non_ppn_idr']];
            foreach (['DIAKUI_PPN' => 'C1. COST REAL DIAKUI PPN', 'DIAKUI_PAJAK' => 'C2. COST DIAKUI PAJAK (NON-PPN / DEDUCTIBLE)', 'TIDAK_DIAKUI_PAJAK' => 'C3. COST TIDAK DIAKUI PAJAK (KOREKSI FISKAL)'] as $k => $lbl) {
                $rows[] = [$lbl, '', ''];
                foreach ($r['cost']['sections'][$k] as $it) {
                    $rows[] = [$it['kode_akun'], $it['nama_akun'], $it['nilai']];
                }
            }
            $rows[] = ['', 'TOTAL COST FISKAL (DIAKUI PAJAK)', $r['cost']['total_cost_fiskal_idr']];
            $rows[] = ['', 'TOTAL COST TIDAK DIAKUI PAJAK', $r['cost']['tidak_diakui_pajak_idr']];
            $rows[] = ['', 'TOTAL REAL COST (KOMERSIAL)', $r['cost']['total_real_cost_idr']];
            $rows[] = ['D. REKONSILIASI LABA', '', ''];
            $rows[] = ['', 'Laba Komersial (Real)', $r['rekonsiliasi']['laba_komersial_idr']];
            $rows[] = ['', 'Koreksi Fiskal Positif', $r['rekonsiliasi']['koreksi_fiskal_positif_idr']];
            $rows[] = ['', 'Laba Fiskal (Dasar PPh Badan)', $r['rekonsiliasi']['laba_fiskal_idr']];
        } elseif ($type === 'grafik_penjualan') {
            $divisi = $this->_parseDivisiFilter();
            $r = $this->md_acc_reports->getGrafikPenjualanBulanan($dari, $sampai, $divisi);
            $rows[] = ["GRAFIK PENJUALAN BULANAN ({$dari} s/d {$sampai})", ''];
            $rows[] = ['Bulan', 'Penjualan (IDR)'];
            foreach ($r['items'] as $it) {
                $rows[] = [$it['label'], $it['nilai']];
            }
            $rows[] = ['TOTAL PENJUALAN', $r['grand_total']];
        } elseif ($type === 'nilai_persediaan') {
            $r = $this->md_acc_reports->getNilaiPersediaan($dari, $sampai, [
                'id_kategori'  => (int) $this->input->get('id_kategori', true),
                'include_zero' => $this->input->get('include_zero', true) === '1',
                'all_rows'     => true,
            ]);
            $rows[] = ["NILAI PERSEDIAAN ({$dari} s/d {$sampai})", '', '', '', '', '', '', '', '', ''];
            $rows[] = ['Nama Barang', 'Kode Barang', 'Saldo Awal Qty', 'Saldo Awal Nilai', 'Masuk Qty', 'Masuk Nilai', 'Keluar Qty', 'Keluar Nilai', 'Saldo Akhir Qty', 'Saldo Akhir Nilai'];
            foreach ($r['rows'] as $it) {
                $rows[] = [
                    $it['nama_barang'],
                    $it['kode_barang'],
                    $it['qty_awal'],
                    $it['nilai_awal'],
                    $it['qty_masuk'],
                    $it['nilai_masuk'],
                    $it['qty_keluar'],
                    $it['nilai_keluar'],
                    $it['qty_akhir'],
                    $it['nilai_akhir'],
                ];
            }
            $t = $r['totals'];
            $rows[] = ['TOTAL', '', $t['qty_awal'], $t['nilai_awal'], $t['qty_masuk'], $t['nilai_masuk'], $t['qty_keluar'], $t['nilai_keluar'], $t['qty_akhir'], $t['nilai_akhir']];
        } elseif ($type === 'laba_rugi_cabang') {
            $r = $this->md_acc_reports->getLabaRugiPerCabang($dari, $sampai);
            $hdr = ['Pos Laba/Rugi'];
            foreach ($r['columns'] as $c) { $hdr[] = $c['nama']; }
            $hdr[] = 'TOTAL';
            $rows[] = $hdr;
            foreach (['pendapatan' => 'Pendapatan', 'hpp' => 'HPP', 'laba_kotor' => 'Laba Kotor', 'beban' => 'Beban Operasional', 'pend_lain' => 'Pendapatan Lain', 'beban_lain' => 'Beban Lain', 'laba_bersih' => 'LABA BERSIH'] as $k => $lbl) {
                $ln = [$lbl];
                foreach ($r['columns'] as $c) { $ln[] = $r['matrix'][$c['id']][$k] ?? 0; }
                $ln[] = $r['totals'][$k] ?? 0;
                $rows[] = $ln;
            }
        } elseif ($type === 'neraca_percobaan') {
            $r = $this->md_acc_reports->getNeracaPercobaan($dari, $sampai, $this->input->get('include_zero', true) === '1');
            $rows[] = ['Kode Akun', 'Nama Akun', 'Saldo Awal Debit', 'Saldo Awal Kredit', 'Mutasi Debit', 'Mutasi Kredit', 'Saldo Akhir Debit', 'Saldo Akhir Kredit'];
            foreach ($r['rows'] as $it) {
                $rows[] = [$it['kode_akun'], $it['nama_akun'], $it['awal_dr'], $it['awal_cr'], $it['mut_dr'], $it['mut_cr'], $it['akhir_dr'], $it['akhir_cr']];
            }
            $t = $r['totals'];
            $rows[] = ['', 'TOTAL', $t['awal_dr'], $t['awal_cr'], $t['mut_dr'], $t['mut_cr'], $t['akhir_dr'], $t['akhir_cr']];
        } elseif ($type === 'rincian_buku_besar' || $type === 'rekening_koran') {
            $r = $this->md_acc_reports->getRincianBukuBesar($dari, $sampai, 0, $type === 'rekening_koran');
            $rows[] = ['Akun', 'Tanggal', 'No. Sumber', 'Tipe', 'Keterangan', 'Debit', 'Kredit', 'Saldo'];
            foreach ($r['accounts'] as $ac) {
                $rows[] = [$ac['kode_akun'] . ' - ' . $ac['nama_akun'], '', '', 'SALDO AWAL', '', 0, 0, $ac['saldo_awal']];
                foreach ($ac['lines'] as $ln) {
                    $rows[] = [$ac['kode_akun'], $ln['tgl_jurnal'], $ln['no_sumber'], $ln['tipe'], $ln['keterangan'], $ln['debit_idr'], $ln['kredit_idr'], $ln['saldo_idr']];
                }
            }
        } elseif (in_array($type, ['penjualan_pelanggan', 'penjualan_barang', 'penjualan_sales'], true)) {
            $grp = $type === 'penjualan_barang' ? 'PRODUK' : ($type === 'penjualan_sales' ? 'SALES' : 'CUSTOMER');
            $r   = $this->md_acc_reports->getPenjualanPerEntitas($dari, $sampai, $grp);
            if ($grp === 'PRODUK') {
                $rows[] = ['Barang', 'Qty', 'Penjualan (IDR)', 'HPP (IDR)', 'Laba Kotor (IDR)', 'Margin (%)'];
                foreach ($r['rows'] as $it) { $rows[] = [$it['label'], $it['qty'], $it['penjualan'], $it['hpp'], $it['laba_kotor'], $it['margin_pct']]; }
            } else {
                $rows[] = [$grp === 'SALES' ? 'Tenaga Penjual' : 'Pelanggan', 'Jml Faktur', 'DPP (IDR)', 'PPN (IDR)', 'Total (IDR)', 'Terbayar (IDR)', 'Sisa Piutang (IDR)'];
                foreach ($r['rows'] as $it) { $rows[] = [$it['label'], $it['cnt_inv'], $it['dpp_idr'], $it['ppn_idr'], $it['total_idr'], $it['bayar_idr'], $it['sisa_idr']]; }
            }
        } elseif ($type === 'laba_rugi' || $type === 'laba_rugi_standar') {
            $divisi = $this->_parseDivisiFilter();
            $options = [
                'include_zero' => $this->input->get('include_zero', true) === '1',
            ];
            $r = $this->md_acc_reports->getLabaRugi($dari, $sampai, $divisi, $options);
            $rows[] = ["LAPORAN LABA RUGI ({$dari} s/d {$sampai})", '', ''];
            $rows[] = ['Kode Akun', 'Nama Akun', 'Nilai (IDR)'];
            foreach (['pendapatan' => 'PENDAPATAN', 'hpp' => 'HPP', 'beban_operasional' => 'BEBAN OPERASIONAL', 'pendapatan_lain' => 'PENDAPATAN LAIN', 'beban_lain' => 'BEBAN LAIN'] as $k => $lbl) {
                $rows[] = [$lbl, '', ''];
                foreach ($r['sections'][$k] as $it) {
                    $rows[] = [$it['kode_akun'], $it['nama_akun'], $it['nilai']];
                }
            }
            $rows[] = ['', 'LABA KOTOR', $r['laba_kotor']];
            $rows[] = ['', 'LABA OPERASIONAL', $r['laba_operasional']];
            $rows[] = ['', 'LABA BERSIH', $r['laba_bersih']];
        } else {
            $divisi = $this->_parseDivisiFilter();
            $params = [
                'tgl_dari'     => $dari,
                'tgl_sampai'   => $sampai,
                'as_of'        => trim((string) $this->input->get('as_of', true)) ?: $sampai,
                'id_divisi'    => is_array($divisi) ? (int) ($divisi[0] ?? 0) : (int) $divisi,
                'divisi_ids'   => is_array($divisi) ? $divisi : [],
                'id_gudang'    => (int) $this->input->get('id_gudang', true),
                'id_kategori'  => (int) $this->input->get('id_kategori', true),
                'status_pajak' => strtoupper(trim((string) $this->input->get('status_pajak', true))) ?: 'ALL',
                'id_sales'     => (int) $this->input->get('id_sales', true),
                'include_zero' => $this->input->get('include_zero', true) === '1',
            ];
            $repData = $this->md_acc_reports_catalog->runReport($type, $params, $this->md_acc_reports);
            $cols = $repData['columns'] ?? [];
            $rows[] = [strtoupper((string) ($repData['title'] ?? $type)) . ' (' . (string) ($repData['period_label'] ?? '') . ')'];
            $hdr = [];
            foreach ($cols as $c) {
                $hdr[] = (string) ($c['label'] ?? $c['key'] ?? '');
            }
            $rows[] = $hdr;
            foreach (($repData['rows'] ?? []) as $r) {
                $ln = [];
                foreach ($cols as $c) {
                    $k = $c['key'] ?? '';
                    $ln[] = isset($r[$k]) ? $r[$k] : '';
                }
                $rows[] = $ln;
            }
            if (!empty($repData['totals']) && is_array($repData['totals'])) {
                $tl = [];
                foreach ($cols as $c) {
                    $k = $c['key'] ?? '';
                    $tl[] = isset($repData['totals'][$k]) ? $repData['totals'][$k] : '';
                }
                $rows[] = $tl;
            }
        }

        $filename = 'Laporan_' . preg_replace('/[^A-Za-z0-9_]/', '_', ucfirst($type)) . '_' . date('Ymd');
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sh = $ss->getActiveSheet();
            $sh->fromArray($rows, null, 'A1');
            $maxCols = 1;
            foreach ($rows as $rowArr) {
                if (is_array($rowArr) && count($rowArr) > $maxCols) {
                    $maxCols = count($rowArr);
                }
            }
            $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($maxCols);
            $sh->getStyle("A1:{$lastCol}2")->getFont()->setBold(true);
            for ($ci = 1; $ci <= $maxCols; $ci++) {
                $sh->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
            }
            $wr = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
            $wr->save('php://output');
            exit;
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="' . $filename . '.csv"');
        $out = fopen('php://output', 'w');
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    }
}
