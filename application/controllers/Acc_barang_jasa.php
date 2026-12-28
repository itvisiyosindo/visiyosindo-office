<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_barang_jasa
 * Pusat Persediaan Accurate Online (Sync Office VYM):
 * Barang & Jasa, Kategori, Satuan, Gudang, Barang per Gudang, Stok Minimum,
 * Permintaan Barang Antar Gudang, & Perintah/Hasil Stok Opname 2-Tahap.
 */
class Acc_barang_jasa extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_inv_ext', 'md_inv_ext');
        $this->load->library('Accounting_engine', null, 'acc_engine');
        $this->load->library('Inventory_valuation', null, 'inv_val');
    }

    private function _requirePageAccess()
    {
        if (!isAccountingUser() && !isAdmin()) redirect(base_url('dashboard'));
    }

    private function _requireAjaxAccess()
    {
        if (!isAccountingUser() && !isAdmin()) ajaxReturnDie('error', 'Akses ditolak.');
    }

    public function index()
    {
        $this->_requirePageAccess();
        $tab = strtolower(trim((string) $this->input->get('tab', true)));
        if (!in_array($tab, ['barang', 'kategori', 'satuan', 'gudang', 'per_gudang', 'stok_min', 'permintaan', 'opname'], true)) {
            $tab = 'barang';
        }
        $page_data['switch']        = 'accounting';
        $page_data['page_name']     = 'acc_core/v_barang_jasa';
        $page_data['page_title']    = 'Persediaan — Barang & Jasa, Gudang, Permintaan & Opname';
        $page_data['page_desc']     = 'Sinkron Master Barang/Kategori/Satuan/Gudang Office + Stok per Gudang, Stok Minimum, Permintaan Barang & Opname 2-Tahap';
        $page_data['active_tab']    = $tab;
        $page_data['kategori_list'] = $this->md_inv_ext->getKategoriList();
        $page_data['satuan_list']   = $this->md_inv_ext->getSatuanList();
        $page_data['gudang_list']   = $this->md_inv_ext->getGudangList();
        $page_data['barang_list']   = $this->md_inv_ext->getBarangMaster('');
        $this->load->view('index', $page_data);
    }

    public function ajax_data()
    {
        $this->_requireAjaxAccess();
        $tab = strtolower(trim((string) $this->input->get_post('tab', true))) ?: 'barang';
        switch ($tab) {
            case 'barang':     ajaxReturnDie('success', 'OK', $this->md_inv_ext->getBarangMaster(trim((string) $this->input->get_post('keyword', true)))); break;
            case 'kategori':   ajaxReturnDie('success', 'OK', $this->md_inv_ext->getKategoriList()); break;
            case 'satuan':     ajaxReturnDie('success', 'OK', $this->md_inv_ext->getSatuanList()); break;
            case 'gudang':     ajaxReturnDie('success', 'OK', $this->md_inv_ext->getGudangList()); break;
            case 'per_gudang': ajaxReturnDie('success', 'OK', $this->md_inv_ext->getBarangPerGudang((int) $this->input->get_post('id_gudang', true))); break;
            case 'stok_min':   ajaxReturnDie('success', 'OK', $this->md_inv_ext->getStokMinimumAlert()); break;
            case 'permintaan': ajaxReturnDie('success', 'OK', $this->md_inv_ext->getPermintaanBarangList()); break;
            case 'opname':     ajaxReturnDie('success', 'OK', $this->md_inv_ext->getPerintahOpnameList()); break;
            default:           ajaxReturnDie('error', 'Tab tidak dikenal.');
        }
    }

    public function ajax_save_master()
    {
        $this->_requireAjaxAccess();
        $entity = strtolower(trim((string) $this->input->post('entity', true)));
        $post   = $this->input->post(null, true) ?: [];
        switch ($entity) {
            case 'barang':   $res = $this->md_inv_ext->saveBarang($post); break;
            case 'kategori': $res = $this->md_inv_ext->saveKategori($post); break;
            case 'satuan':   $res = $this->md_inv_ext->saveSatuan($post); break;
            case 'gudang':   $res = $this->md_inv_ext->saveGudang($post); break;
            default: ajaxReturnDie('error', 'Entitas tidak dikenal.'); return;
        }
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan.');
        addlog('Master Persediaan (' . strtoupper($entity) . ')', 'Simpan ' . $entity . ' #' . ($res['id'] ?? ''));
        $msg = !empty($res['kode_barang'])
            ? ('Data berhasil disimpan (Kode: ' . $res['kode_barang'] . ') & tersinkron ke Office.')
            : 'Data berhasil disimpan & tersinkron ke Office.';
        ajaxReturnDie('success', $msg, $res);
    }

    public function ajax_save_permintaan()
    {
        $this->_requireAjaxAccess();
        $bIds = (array) $this->input->post('line_id_barang');
        $qtys = (array) $this->input->post('line_qty');
        $kets = (array) $this->input->post('line_keterangan');
        $items = [];
        foreach ($bIds as $i => $bid) {
            $items[] = ['id_barang' => (int) $bid, 'qty' => (float) ($qtys[$i] ?? 0), 'keterangan' => $kets[$i] ?? ''];
        }
        $res = $this->md_inv_ext->savePermintaanBarang($this->input->post(null, true) ?: [], $items, (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan permintaan barang.');
        ajaxReturnDie('success', 'Permintaan barang ' . ($res['no_permintaan'] ?? '') . ' berhasil dibuat.', $res);
    }

    public function ajax_create_opname()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_inv_ext->createPerintahOpname($this->input->post(null, true) ?: [], (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal membuat perintah opname.');
        ajaxReturnDie('success', 'Perintah Stok Opname ' . ($res['no_opname'] ?? '') . ' berhasil dibuat.', $res);
    }

    public function ajax_opname_detail($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_inv_ext->getPerintahOpnameDetail((int) $id);
        if (!$row) ajaxReturnDie('error', 'Perintah opname tidak ditemukan.');
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_save_hasil_opname($id = 0)
    {
        $this->_requireAjaxAccess();
        $detIds  = (array) $this->input->post('det_id');
        $fisiks  = (array) $this->input->post('det_fisik');
        $map = [];
        foreach ($detIds as $i => $did) {
            $map[(int) $did] = (float) ($fisiks[$i] ?? 0);
        }
        $postAdj = $this->input->post('post_adjust', true) === '1';
        $res = $this->md_inv_ext->saveHasilOpname((int) $id, $map, $postAdj, (int) sessPenggunaId(), $this->inv_val, $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan hasil opname.');
        addlog('Stok Opname 2-Tahap', 'Opname #' . $id . ' -> ' . ($res['status'] ?? ''));
        ajaxReturnDie('success', 'Hasil Stok Opname berhasil disimpan (' . ($res['status'] ?? '') . ').', $res);
    }
}
