<?php

use FontLib\Table\Type\post;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

defined('BASEPATH') or exit('No direct script access allowed');

class Stock extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_detail_barang');
        $this->load->model('md_stock');
        $this->load->model('md_history_barang');
        $this->load->model('md_barang');
        $this->load->model('md_gudang');
        $this->load->model('md_kategori_barang');
        $this->load->model('md_pelanggan');
        $this->load->model('md_pengguna');
        $this->load->model('md_prov_kota');
        $this->load->model('md_kategori_tiket');
        $this->load->model('md_tiket');
        $this->load->helper('mandatory_helper');
    }
	
	function id_navbar(){
		$id_navbar = "inventory";
		return $id_navbar;
	}

    public function index()
    {
        grantAccessFor('all');
             
        $page_data['switch']      	= $this->id_navbar();
		$page_data['page_name']     = 'stock/v_stock';
        $page_data['page_title']    = 'Stock Barang';
        $page_data['page_desc']     = 'Management Data Stock Barang';
        $id_barang                  = decrypt($this->input->get('id_barang')); 
        $list_data                  = $this->md_stock->getBarangStock($id_barang);

        // Hitung total stok
        $totalSTOCK = array_sum(array_map(function($row) {
            return (!empty($row->current_stock) && is_numeric($row->current_stock) && $row->current_stock > 0)
                ? (float) $row->current_stock
                : 0;
        }, $list_data));


        // Hitung total stok yang bisa dijual (hanya gudang 1, 2, 3)
        $totalSTOCKjual = array_sum(array_map(function($row) {
            if (in_array($row->id_gudang, [1, 2, 3])) {
                return (!empty($row->current_stock) && is_numeric($row->current_stock) && $row->current_stock > 0)
                    ? (float) $row->current_stock
                    : 0;
            }
            return 0;
        }, $list_data));

        $page_data['list_data']    = $list_data;
        $page_data['totalSTOCK']   = $totalSTOCK;
        $page_data['totalSTOCKjual'] = $totalSTOCKjual;
        $gudang_ids_in_list = [];
        foreach ($list_data as $row) {
            if (!empty($row->id_gudang)) {
                $gudang_ids_in_list[] = (int)$row->id_gudang;
            }
        }
        $page_data['audit_foto_map'] = (!empty($id_barang) && !empty($gudang_ids_in_list))
            ? $this->md_detail_barang->getAuditWarehouseFotoMapByBarang($id_barang, $gudang_ids_in_list)
            : [];

        $page_data['gudang_list']   = $this->md_gudang->getByWhere(['g.status' => 1]);
        $page_data['kategori_list'] = $this->md_kategori_barang->getByWhere();
        $page_data['stock_summary'] = empty($id_barang) ? $this->md_stock->getSummaryAllStock() : null;
        $page_data['data_barang']   = !empty($id_barang) ? $this->md_barang->getByWhere(['b.id_barang' => $id_barang]) : [];
        $this->load->view('index', $page_data);
    }

    public function pagination()
    {
        grantAccessFor('all');

        $dt = $this->md_stock->getAllStockDatatable();
        $start = (int)$this->input->post('start');
        $canEditInfo = canEditStockDetailInfo();

        $barangIds = [];
        $gudangIds = [];
        foreach ($dt['data'] as $row) {
            if (!empty($row->id_barang)) $barangIds[] = (int)$row->id_barang;
            if (!empty($row->id_gudang)) $gudangIds[] = (int)$row->id_gudang;
        }
        $auditFotoMap = $this->md_detail_barang->getBulkAuditFotoByBarangGudangPairs($barangIds, $gudangIds);

        $data = [];
        foreach ($dt['data'] as $row) {
            $tglMfgDb     = Md_detail_barang::parseDateInput($row->tgl_manufaktur ?? '');
            $tanpaMfg     = !empty($row->tanpa_manufaktur) && empty($tglMfgDb);
            $tglMfgLbl    = Md_detail_barang::formatDateDisplay($tglMfgDb);
            $ownFotoItems = Md_detail_barang::extractFotoItems($row->foto_produk ?? '');
            $fotoLinks    = array_map(function ($it) { return $it['raw']; }, $ownFotoItems);
            $auditKey     = (int)$row->id_barang . '_' . (int)$row->id_gudang;
            $auditFotoRaw = $auditFotoMap[$auditKey] ?? '';
            $fotoItems    = Md_detail_barang::mergeFotoItems($row->foto_produk ?? '', $auditFotoRaw);
            $fisikVal     = isset($row->fisik) && in_array((string)$row->fisik, ['1', '2'], true) ? (string)$row->fisik : '';
            $kondisiText  = (string)($row->kondisi_produk ?? '');

            $namaHtml = '<a href="' . base_url('stock/index/search?id_barang=' . urlencode(encrypt($row->id_barang))) . '" class="font-weight-semibold text-dark" title="Lihat ringkasan stok barang ini">'
                . htmlspecialchars((string)$row->nama_barang, ENT_QUOTES, 'UTF-8') . '</a>';
            if (!empty($row->nama_kategori)) {
                $namaHtml .= '<div><span class="badge badge-light border text-muted" style="font-size:10px;">'
                    . htmlspecialchars((string)$row->nama_kategori, ENT_QUOTES, 'UTF-8') . '</span></div>';
            }

            $noTerimaHtml = '<a href="' . site_url('penerimaan_barang/edit/' . encrypt($row->id_penerimaan_barang)) . '">'
                . htmlspecialchars((string)$row->no_terima, ENT_QUOTES, 'UTF-8') . '</a>';

            if ($tanpaMfg) {
                $mfgHtml = '<span class="badge badge-secondary">Tidak ada</span>';
            } elseif ($tglMfgLbl !== '-') {
                $mfgHtml = htmlspecialchars($tglMfgLbl, ENT_QUOTES, 'UTF-8');
            } else {
                $mfgHtml = '<span class="badge badge-light border text-muted">Belum diisi</span>';
            }

            if ($fisikVal === '1') {
                $kondisiHtml = '<span class="badge badge-success">Baik</span>';
            } elseif ($fisikVal === '2') {
                $kondisiHtml = '<span class="badge badge-danger">Tidak Baik / Rusak</span>';
            } else {
                $kondisiHtml = '<span class="badge badge-secondary">Belum diisi</span>';
            }
            if (trim($kondisiText) !== '') {
                $kondisiHtml .= '<div class="small mt-1">' . nl2br(htmlspecialchars($kondisiText, ENT_QUOTES, 'UTF-8')) . '</div>';
            }

            if (!empty($fotoItems)) {
                $fotoHtml = '<div class="stock-drive-list">';
                foreach ($fotoItems as $fi) {
                    $fiUrl = htmlspecialchars($fi['url'], ENT_QUOTES, 'UTF-8');
                    $fiLbl = htmlspecialchars($fi['label'], ENT_QUOTES, 'UTF-8');
                    $fiIcon = !empty($fi['is_folder']) ? 'fas fa-folder-open text-warning' : (!empty($fi['is_drive']) ? 'fab fa-google-drive text-primary' : 'fas fa-external-link-alt text-primary');
                    $fotoHtml .= '<a href="' . $fiUrl . '" target="_blank" rel="noopener noreferrer" class="stock-drive-card" title="Buka di tab baru">';
                    if (!empty($fi['preview_url'])) {
                        $fotoHtml .= '<img src="' . htmlspecialchars($fi['preview_url'], ENT_QUOTES, 'UTF-8') . '" alt="' . $fiLbl . '" class="stock-drive-thumb" loading="lazy" onerror="this.style.display=\'none\'">';
                    }
                    $fotoHtml .= '<span class="stock-drive-label"><i class="' . $fiIcon . '"></i><span>' . $fiLbl . '</span></span></a>';
                }
                $fotoHtml .= '</div>';
            } else {
                $fotoHtml = '<span class="text-muted small">-</span>';
            }

            $satuan = !empty($row->nama_satuan) ? ' <span class="text-muted small">' . htmlspecialchars((string)$row->nama_satuan, ENT_QUOTES, 'UTF-8') . '</span>' : '';
            $stokHtml = '<span class="badge badge-success px-2 py-1" style="font-size:12px;">' . htmlspecialchars((string)$row->current_stock, ENT_QUOTES, 'UTF-8') . '</span>' . $satuan;

            $tr = [];
            $tr[] = ++$start . '.';
            $tr[] = $namaHtml;
            $tr[] = htmlspecialchars((string)$row->no_batch, ENT_QUOTES, 'UTF-8');
            $tr[] = htmlspecialchars((string)$row->nama_gudang, ENT_QUOTES, 'UTF-8');
            $tr[] = $noTerimaHtml;
            $tr[] = $mfgHtml;
            $tr[] = $kondisiHtml;
            $tr[] = $fotoHtml;
            $tr[] = $stokHtml;
            if ($canEditInfo) {
                $tr[] = '<button type="button" class="btn btn-xs btn-primary btn-edit-detail-stok-inline"'
                    . ' data-id="' . htmlspecialchars(encrypt($row->id_detail_barang), ENT_QUOTES, 'UTF-8') . '"'
                    . ' data-batch="' . htmlspecialchars((string)$row->no_batch, ENT_QUOTES, 'UTF-8') . '"'
                    . ' data-nama-barang="' . htmlspecialchars((string)$row->nama_barang, ENT_QUOTES, 'UTF-8') . '"'
                    . ' data-nama-gudang="' . htmlspecialchars((string)$row->nama_gudang, ENT_QUOTES, 'UTF-8') . '"'
                    . ' data-tgl-manufaktur="' . htmlspecialchars((string)($tglMfgDb ?: ''), ENT_QUOTES, 'UTF-8') . '"'
                    . ' data-tanpa-manufaktur="' . ($tanpaMfg ? '1' : '0') . '"'
                    . ' data-fisik="' . htmlspecialchars($fisikVal, ENT_QUOTES, 'UTF-8') . '"'
                    . ' data-kondisi="' . htmlspecialchars($kondisiText, ENT_QUOTES, 'UTF-8') . '"'
                    . ' data-foto-links="' . htmlspecialchars(json_encode($fotoLinks), ENT_QUOTES, 'UTF-8') . '">'
                    . '<i class="fas fa-edit mr-1"></i>Edit</button>';
            }
            $data[] = $tr;
        }

        $dt['data'] = $data;
        echo json_encode($dt);
        die;
    }


   

    /*


    public function pagination11()
    {
        grantAccessFor('all');

        $dt    = $this->md_history_barang->getAll();
        $start = $this->input->post('start');
        $data  = array();
        foreach ($dt['data'] as $row) {
            
            $th = array();
            
            $th[] = $row->tgl_masuk;
            $th[] = $row->no_terima;
            $th[] = 'Penerimaan Stok';
            $th[] = $row->nama_barang;
            $th[] = $row->no_batch;
            $th[] = $row->exp_date;
            $th[] = $row->nama_gudang;
            $th[] = $row->current_stock;
            $data[] = $th;

        }
        
        $dt['data'] = $data;
        echo json_encode($dt);
        die;
    }


    public function pagination17()
    {
        grantAccessFor('all');

        // Ambil data dari getAll()
        $dt    = $this->md_history_barang->getAll();
        $start = $this->input->post('start');
        $data  = array();

        foreach ($dt['data'] as $row) {
            
            // Tentukan kategori untuk Penerimaan Stok
            if (!is_null($row->penerimaan_barang_id)) {
                $penerimaan_stok_kategori = 'Penerimaan Stok';
            } elseif (!is_null($row->id_pemasok)) {
                $penerimaan_stok_kategori = 'Penerimaan Barang'; // Jika id_pemasok tidak null, berarti Penerimaan Barang
            } else {
                $penerimaan_stok_kategori = null; // Tidak ada kategori
            }

            // Tentukan kategori untuk Pengiriman Stok
            if (!is_null($row->pengiriman_stok_id)) {
                $pengiriman_stok_kategori = 'Pengiriman Stok';
            } else {
                $pengiriman_stok_kategori = null; // Tidak ada pengiriman stok
            }

            // Jika keduanya ada (Penerimaan Stok dan Pengiriman Stok), buat dua baris data
            if ($penerimaan_stok_kategori == 'Penerimaan Stok' && $pengiriman_stok_kategori == 'Pengiriman Stok') {
                // Baris pertama: Penerimaan Stok
                $th1 = array();
                $th1[] = $row->tgl_masuk;
                $th1[] = $row->no_terima;
                $th1[] = $penerimaan_stok_kategori;  // Kategori Penerimaan Stok
                $th1[] = $row->nama_barang;
                $th1[] = $row->no_batch;
                $th1[] = $row->exp_date;
                $th1[] = $row->nama_gudang;
                $th1[] = $row->qty;

                // Baris kedua: Pengiriman Stok
                $th2 = array();
                $th2[] = $row->tgl_masuk;
                $th2[] = $row->no_terima;
                $th2[] = $pengiriman_stok_kategori;  // Kategori Pengiriman Stok
                $th2[] = $row->nama_barang;
                $th2[] = $row->no_batch;
                $th2[] = $row->exp_date;
                $th2[] = $row->gudang_asal;
                $th2[] = $row->qty;

                // Tambahkan kedua baris ke data
                $data[] = $th1;
                $data[] = $th2;

            } else {
                // Jika hanya ada salah satu kategori (Penerimaan Stok atau Pengiriman Stok)
                $th = array();
                $th[] = $row->tgl_masuk;
                $th[] = $row->no_terima;
                $th[] = $penerimaan_stok_kategori ?: $pengiriman_stok_kategori; // Pilih kategori yang ada
                $th[] = $row->nama_barang;
                $th[] = $row->no_batch;
                $th[] = $row->exp_date;
                $th[] = $row->nama_gudang;
                $th[] = $row->qty;

                // Tambahkan baris ke data
                $data[] = $th;
            }
        }

        // Set data yang sudah diproses ke variabel dt
        $dt['data'] = $data;

        // Kirimkan response JSON
        echo json_encode($dt);
        die;
    }



    public function paginationOK()
    {
        grantAccessFor('all');

        // Ambil data dari getAll()
        $dt = $this->md_history_barang->getAll();
        $start = $this->input->post('start');
        $data = array();

        foreach ($dt['data'] as $row) {

            // Tentukan kategori untuk Penerimaan Stok
            if (!is_null($row->penerimaan_barang_id)) {
                $penerimaan_stok_kategori = 'Penerimaan Stok';
            } elseif (!is_null($row->id_pemasok)) {
                $penerimaan_stok_kategori = 'Penerimaan Barang';
            } else {
                $penerimaan_stok_kategori = null;
            }

            // Tentukan kategori untuk Pengiriman Stok
            if (!is_null($row->pengiriman_stok_id)) {
                $pengiriman_stok_kategori = 'Pengiriman Stok';
            } else {
                $pengiriman_stok_kategori = null;
            }

            // Tentukan kategori untuk Pengeluaran Barang
            if (!is_null($row->detail_barang_exit)) { // Jika detail_barang_exit tidak null
                $pengeluaran_kategori = 'Pengeluaran Barang';
            } else {
                $pengeluaran_kategori = null;
            }

            // Jika ada data untuk Pengeluaran Barang
            if (!is_null($pengeluaran_kategori)) {
                $th = array();
                $th[] = $row->tgl_keluar;          // Tanggal keluar
                $th[] = $row->no_pengiriman;      // No pengiriman
                $th[] = $pengeluaran_kategori;    // Kategori Pengeluaran Barang
                $th[] = $row->nama_barang_exit;   // Nama barang dari dbk
                $th[] = $row->no_batch_exit;      // No batch dari dbk
                $th[] = $row->exp_date_exit;      // Exp date dari dbk
                $th[] = $row->nama_gudang_exit;   // Gudang tujuan
                $th[] = $row->qty_exit;           // Kuantitas dari dbk

                // Tambahkan ke data
                $data[] = $th;
            }

            // Jika ada data untuk Penerimaan Stok atau Pengiriman Stok
            if ($penerimaan_stok_kategori == 'Penerimaan Stok' && $pengiriman_stok_kategori == 'Pengiriman Stok') {
                // Baris pertama: Penerimaan Stok
                $th1 = array();
                $th1[] = $row->tgl_masuk;
                $th1[] = $row->no_terima;
                $th1[] = $penerimaan_stok_kategori;
                $th1[] = $row->nama_barang;
                $th1[] = $row->no_batch;
                $th1[] = $row->exp_date;
                $th1[] = $row->nama_gudang;
                $th1[] = $row->qty;

                // Baris kedua: Pengiriman Stok
                $th2 = array();
                $th2[] = $row->tgl_masuk;
                $th2[] = $row->no_terima;
                $th2[] = $pengiriman_stok_kategori;
                $th2[] = $row->nama_barang;
                $th2[] = $row->no_batch;
                $th2[] = $row->exp_date;
                $th2[] = $row->gudang_asal;
                $th2[] = $row->qty;

                // Tambahkan kedua baris ke data
                $data[] = $th1;
                $data[] = $th2;

            } elseif ($penerimaan_stok_kategori || $pengiriman_stok_kategori) {
                // Jika hanya ada salah satu kategori
                $th = array();
                $th[] = $row->tgl_masuk;
                $th[] = $row->no_terima;
                $th[] = $penerimaan_stok_kategori ?: $pengiriman_stok_kategori;
                $th[] = $row->nama_barang;
                $th[] = $row->no_batch;
                $th[] = $row->exp_date;
                $th[] = $row->nama_gudang;
                $th[] = $row->qty;

                // Tambahkan ke data
                $data[] = $th;
            }
        }

        // Set data yang sudah diproses ke variabel dt
        $dt['data'] = $data;

        // Kirimkan response JSON
        echo json_encode($dt);
        die;
    }

    public function pagination()
    {
        grantAccessFor('all');

        // Ambil data dari getAll()
        $id_barang = decrypt($this->input->get('id_barang'));
        $tglawal = $this->input->post('tglawal');
        $tglakhir = $this->input->post('tglakhir');

        // Call the model method with the filters
        $dt = $this->md_history_barang->getAllbyTGL($id_barang, $tglawal, $tglakhir);
        
        //$dt = $this->md_history_barang->getAll();
        $start = $this->input->post('start');
        $data = array();

        foreach ($dt['data'] as $row) {

            // Tentukan kategori untuk Penerimaan Stok
            if (!is_null($row->penerimaan_barang_id)) {
                $penerimaan_stok_kategori = 'Penerimaan Stok';
            } elseif (!is_null($row->id_pemasok)) {
                $penerimaan_stok_kategori = 'Penerimaan Barang';
            } else {
                $penerimaan_stok_kategori = null;
            }

            // Tentukan kategori untuk Pengiriman Stok
            if (!is_null($row->pengiriman_stok_id)) {
                $pengiriman_stok_kategori = 'Pengiriman Stok';
            } else {
                $pengiriman_stok_kategori = null;
            }

            // Tentukan kategori untuk Pengeluaran Barang
            if (!is_null($row->detail_barang_exit)) { // Jika detail_barang_exit tidak null
                $pengeluaran_kategori = 'Pengeluaran Barang';
            } else {
                $pengeluaran_kategori = null;
            }

            // Jika ada data untuk Pengeluaran Barang
            if (!is_null($pengeluaran_kategori)) {
                $th = array();
                $th[] = $row->tgl_keluar;          // Tanggal keluar
                $th[] = $row->no_pengiriman;      // No pengiriman
                $th[] = $pengeluaran_kategori;    // Kategori Pengeluaran Barang
                $th[] = $row->nama_barang_exit;   // Nama barang dari dbk
                $th[] = $row->no_batch_exit;      // No batch dari dbk
                $th[] = $row->exp_date_exit;      // Exp date dari dbk
                $th[] = $row->nama_gudang_exit;   // Gudang tujuan
                $th[] = $row->qty_exit;           // Kuantitas dari dbk

                // Tambahkan ke data
                $data[] = $th;
            }

            // Jika ada data untuk Penerimaan Stok atau Pengiriman Stok
            if ($penerimaan_stok_kategori == 'Penerimaan Stok' && $pengiriman_stok_kategori == 'Pengiriman Stok') {
                // Baris pertama: Penerimaan Stok
                $th1 = array();
                $th1[] = date('d-M-Y',strtotime($row->tgl_masuk));
                $th1[] = $row->no_terima;
                $th1[] = $penerimaan_stok_kategori;
                $th1[] = $row->nama_barang;
                $th1[] = $row->no_batch;
                $th1[] = $row->exp_date;
                $th1[] = $row->nama_gudang;
                $th1[] = $row->qty;

                // Baris kedua: Pengiriman Stok
                $th2 = array();
                $th2[] = date('d-M-Y',strtotime($row->tgl_masuk));
                $th2[] = $row->no_terima;
                $th2[] = $pengiriman_stok_kategori;
                $th2[] = $row->nama_barang;
                $th2[] = $row->no_batch;
                $th2[] = $row->exp_date;
                $th2[] = $row->gudang_asal;
                $th2[] = $row->qty;

                // Tambahkan kedua baris ke data
                $data[] = $th1;
                $data[] = $th2;

            } elseif ($penerimaan_stok_kategori || $pengiriman_stok_kategori) {
                // Jika hanya ada salah satu kategori
                $th = array();
                $th[] = date('d-M-Y',strtotime($row->tgl_masuk));
                $th[] = $row->no_terima;
                $th[] = $penerimaan_stok_kategori ?: $pengiriman_stok_kategori;
                $th[] = $row->nama_barang;
                $th[] = $row->no_batch;
                $th[] = $row->exp_date;
                $th[] = $row->nama_gudang;
                $th[] = $row->qty;

                // Tambahkan ke data
                $data[] = $th;
            }
        }

        // Set data yang sudah diproses ke variabel dt
        $dt['data'] = $data;

        // Kirimkan response JSON
        echo json_encode($dt);
        die;
    }



    */





}
