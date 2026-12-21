<?php

use FontLib\Table\Type\post;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

defined('BASEPATH') or exit('No direct script access allowed');

class Forecast extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_forecast');
        $this->load->model('md_kategori_barang');

        $this->load->model('md_stock');
        $this->load->model('md_history_barang');
        $this->load->model('md_barang');
        $this->load->model('md_pelanggan');
        $this->load->model('md_pengguna');
        $this->load->model('md_prov_kota');
        $this->load->model('md_kategori_tiket');
        $this->load->model('md_tiket');
        $this->load->model('md_po_system');
        $this->load->model('md_notifikasi');
        $this->load->helper('mandatory_helper');
        $this->load->helper('terbilang_helper');
        $this->load->helper('tanggal_helper');
        $this->load->helper('datetime_helper');
        $this->load->helper('whatsapp_helper');
        $this->load->helper('encrypt_helper');
        $this->ensureLinkLampiranColumn();
        $this->md_forecast->ensureIntegrationSchema();
        $this->md_po_system->ensurePoPendingSchema();
    }

    private function _isCurrentUserPicForecast()
    {
        $uid = (int) sessPenggunaId();
        $jabatan = (string) $this->session->userdata('jabatan');
        if ($jabatan === '' && $uid > 0) {
            $uRow = $this->db->select('jabatan')->from('pengguna')->where('pengguna_id', $uid)->limit(1)->get()->row();
            $jabatan = $uRow ? (string) $uRow->jabatan : '';
        }
        return Md_forecast::isUserPicForecast(
            $uid,
            $jabatan,
            function_exists('isAdmin') && isAdmin(),
            function_exists('isEksekutif') && isEksekutif()
        );
    }

    private function _notifyWarehouseInApp($keterangan, $link = 'purchase_order/show/permintaan/purchase_order', $idsurat = 0)
    {
        $whUsers = $this->md_po_system->getWarehouseUsers();
        if (empty($whUsers)) {
            return 0;
        }
        $senderId = (int) sessPenggunaId() ?: 1;
        $sent = 0;
        foreach ($whUsers as $u) {
            $uid = (int) $u->pengguna_id;
            if ($uid > 0 && $this->md_notifikasi->pushInboxNotif($uid, $keterangan, $link, $senderId, (int) $idsurat, 3)) {
                $sent++;
            }
        }
        return $sent;
    }

    private function ensureLinkLampiranColumn()
    {
        if (!$this->db->field_exists('link_lampiran', 'forecast')) {
            $this->db->query("ALTER TABLE `forecast` ADD COLUMN `link_lampiran` TEXT DEFAULT NULL AFTER `status`");
        }
    }

    private function isValidOptionalUrl($url)
    {
        if ($url === '') {
            return true;
        }
        return filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $url) === 1;
    }
	
	function id_navbar(){
		$id_navbar = "inventory";
		return $id_navbar;
	}


    public function show($param = "", $param2 = "", $param3 = "")
    {
        grantAccessFor('all');
        if($param == 'list'){
            $this->md_po_system->syncIndentItemsToPoPending();
            $allQueue = $this->md_forecast->getPendingIndentQueue('all');
            $indentWaiting = [];
            $indentInForecast = [];
            $indentReadyPo = [];
            foreach ($allQueue as $qRow) {
                $fst = (string) ($qRow->forecast_status ?? 'menunggu_konfirmasi');
                if ($fst === 'menunggu_konfirmasi') {
                    $indentWaiting[] = $qRow;
                } elseif ($fst === 'proses_forecast') {
                    $indentInForecast[] = $qRow;
                } elseif (in_array($fst, ['disetujui_forecast', 'tanpa_forecast'], true)) {
                    $indentReadyPo[] = $qRow;
                }
            }

            $page_data['switch']             = $this->id_navbar();
		    $page_data['kategori_barang']    = $this->md_kategori_barang->getByWhere();
            $page_data['indent_waiting']     = $indentWaiting;
            $page_data['indent_in_forecast'] = $indentInForecast;
            $page_data['indent_ready_po']    = $indentReadyPo;
            $page_data['is_pic_forecast']    = $this->_isCurrentUserPicForecast();
            $page_data['page_name']  	     = 'forecast/v_forecast';
            $page_data['page_title']	     = 'Forecast';
            $page_data['page_desc']  	     = 'Master Data Forecast & Konfirmasi PO Indent';
            $this->load->view('index', $page_data);
          
        }else if($param == 'detail'){
            $page_data['switch']      	= $this->id_navbar();
            $id_kategori = $this->input->get('id_kategori'); // ambil dari query string
            $kategori = $this->md_forecast->getKategoriById($id_kategori);

            $fromIndentRaw = trim((string) $this->input->get('from_indent', TRUE));
            $linkedIndents = [];
            $linkedIndentIds = [];
            if ($fromIndentRaw !== '') {
                $rawIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $fromIndentRaw)), function ($v) {
                    return $v > 0;
                })));
                $linkedIndents = $this->md_forecast->getIndentsByIds($rawIds, true);
                foreach ($linkedIndents as $li) {
                    $linkedIndentIds[] = (int) $li->id;
                }
            }

            $catalogRows = $this->md_forecast->getAllTampil($id_kategori);
            $mergedRows  = Md_forecast::mergeIndentItemsIntoForecastRows($catalogRows, $linkedIndents);

            $page_data['id_kategori']       = $id_kategori;
            $page_data['nama_kategori']     = $kategori ? $kategori->nama_kategori : '-';
            $page_data['data_forecast']     = $mergedRows;
            $page_data['linked_indents']    = $linkedIndents;
            $page_data['linked_indent_ids'] = $linkedIndentIds;
            $page_data['page_name']         = 'forecast/v_detail_forecast';
            $page_data['page_title']        = 'Forecast';
            $page_data['page_desc']         = 'Master Data Forecast';
            $this->load->view('index', $page_data);
        }else if ($param == 'detailOLD') {
            $page_data['switch']       = $this->id_navbar();
            $id_kategori = $this->input->get('id_kategori'); 
            $page_data['id_kategori']   = $id_kategori;

            // cek apakah forecast sudah ada untuk user + kategori + tahun
            $id_pengaju = sessPenggunaId();
            $tahun = date('Y');
            $forecast = $this->md_forecast->getForecastByKategori($id_kategori, $id_pengaju, $tahun);

            if ($forecast) {
                $page_data['id_forecast']   = $forecast->id;
                $page_data['data_forecast'] = $this->md_forecast->getDetailForecast($forecast->id);
                $page_data['is_update']     = true; // flag untuk view
            } else {
                $page_data['id_forecast']   = null;
                $page_data['data_forecast'] = $this->md_forecast->getAllTampil($id_kategori);
                $page_data['is_update']     = false;
            }

            $page_data['page_name']     = 'forecast/v_detail_forecast';
            $page_data['page_title']    = 'Forecast';
            $page_data['page_desc']     = 'Master Data Forecast';
            $this->load->view('index', $page_data);
        } else if ($param == 'detail_data') {
            $page_data['switch'] = $this->id_navbar();

            $page_data['forecast'] = $this->md_forecast->getById($param3);
            $forecast = $this->md_forecast->getForecastById($param3);

            if ($forecast) {
                $page_data['id_forecast']    = $forecast->id;
                $page_data['data_forecast']  = $this->md_forecast->getDetailForecast($forecast->id,$forecast->status);
                $page_data['linked_indents'] = $this->md_forecast->getIndentsByForecastId($forecast->id);
                $page_data['is_update']      = true;
            } else {
                $this->session->set_flashdata('error', 'Data forecast tidak ditemukan atau belum dibuat.');
                redirect(base_url("forecast"));
            }

            $page_data['id_kategori'] = $param2;
            $kategori = $this->md_forecast->getKategoriById($param2);

            $page_data['nama_kategori'] = $kategori ? $kategori->nama_kategori : '-';
            $page_data['page_name']   = 'forecast/v_detail_forecast_isi'; // <- view khusus isi/update
            $page_data['page_title']  = 'Forecast';
            $page_data['page_desc']   = 'Data Forecast';
            $this->load->view('index', $page_data);
        }

    }

    public function save_detail()
    {
        $id_pengaju     = sessPenggunaId();
        $id_kategori    = $this->input->post('id_kategori'); 
        $link_lampiran  = trim((string) $this->input->post('link_lampiran', TRUE));
        $tahun_sekarang = date('Y');
        $tahun_lalu     = $tahun_sekarang - 1;

        if (!$this->isValidOptionalUrl($link_lampiran)) {
            echo json_encode(['status' => 'error', 'message' => 'Link lampiran tidak valid. Gunakan format URL (https://...)']);
            return;
        }

        // generate kode forecast
        $idFpp      = $this->md_forecast->getKodeId();
        $ambilId    = $idFpp->id + 1;
        $kodeFpp    = str_pad($ambilId, 3, "0", STR_PAD_LEFT);

        $bulan = ambil_bulan();
        $tahun = ambil_tahun();
        $kodeFpp = $kodeFpp . "/FC/VYM/" . $bulan . "/" . $tahun;

        // insert header
        $data_header = [
            'kode'          => $kodeFpp,
            'id_pengaju'    => $id_pengaju,
            'id_kategori'   => $id_kategori,
            'tahun_a'       => $tahun_lalu,
            'tahun_b'       => $tahun_sekarang,
            'status'        => 0,
            'link_lampiran' => $link_lampiran !== '' ? $link_lampiran : NULL,
            'created_at'    => date('Y-m-d H:i:s')
        ];
        $this->db->insert('forecast', $data_header);
        $id_forecast = $this->db->insert_id();

        // insert detail (dukung details_json agar aman dari batas max_input_vars)
        $detailsJson = $this->input->post('details_json');
        $details = is_string($detailsJson) && trim($detailsJson) !== ''
            ? json_decode($detailsJson, true)
            : $this->input->post('details');
        if (!empty($details) && is_array($details)) {
            $batch_data = [];
            foreach ($details as $d) {
                $norm = Md_forecast::normalizeForecastItemPayload($d);
                $batch_data[] = [
                    'id_forecast'       => $id_forecast,
                    'id_barang'         => (int) ($d['id_barang'] ?? 0),
                    'nama_barang'       => (string) ($d['nama_barang'] ?? ''),
                    'satuan'            => (string) ($d['satuan'] ?? ''),
                    'terjual_a'         => (int) ($d['terjual_tahun_lalu'] ?? 0),
                    'terjual_b'         => (int) ($d['terjual_tahun_ini'] ?? 0),
                    'stok'              => (int) ($d['total_stok'] ?? 0),
                    'demo'              => (int) ($d['demo_stok'] ?? 0),
                    'customer'          => (int) ($d['barang_customer_stok'] ?? 0),
                    'permintaan'        => $norm['permintaan'],
                    'permintaan_po'     => $norm['permintaan_po'],
                    'keterangan'        => $norm['keterangan'],
                    'rincian_marketing' => $norm['rincian_marketing'],
                    'status'            => 1
                ];
            }
            $this->db->insert_batch('forecast_detail', $batch_data);
        }

        // Tautkan PO Indent yang menjadi dasar pembuatan PO Forecast ini (cegah double counting)
        $indentIdsRaw = trim((string) $this->input->post('indent_ids', TRUE));
        if ($indentIdsRaw !== '') {
            $indentIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $indentIdsRaw)), function ($v) {
                return $v > 0;
            })));
            if (!empty($indentIds)) {
                $this->md_forecast->linkIndentsToForecast($indentIds, $id_forecast, $kodeFpp, $id_pengaju);
                addLog('Forecast', 'Menautkan ' . count($indentIds) . ' PO Indent ke Forecast ' . $kodeFpp);
            }
        }

        echo json_encode([
            'status'      => 'success',
            'message'     => 'Data forecast berhasil disimpan',
            'id_forecast' => $id_forecast,
            'id_kategori' => $id_kategori
        ]);
    }

    public function konfirmasi_tanpa_forecast()
    {
        grantAccessFor('all');

        if (!$this->_isCurrentUserPicForecast()) {
            ajaxReturnDie('error', 'Hanya PIC PO Forecast (GM / Regulatory / Management) yang dapat mengonfirmasi status forecast.', FALSE);
            return;
        }

        $indentIdsRaw = trim((string) $this->input->post('indent_ids', TRUE));
        $catatan      = trim((string) $this->input->post('catatan', TRUE));
        $indentIds    = array_values(array_unique(array_filter(array_map('intval', explode(',', $indentIdsRaw)), function ($v) {
            return $v > 0;
        })));

        if (empty($indentIds)) {
            ajaxReturnDie('error', 'Pilih minimal 1 PO Indent untuk dikonfirmasi.', FALSE);
            return;
        }

        $userId = (int) sessPenggunaId();
        $confirmedRows = $this->md_forecast->confirmIndentsWithoutForecast($indentIds, $userId, $catatan);
        if (empty($confirmedRows)) {
            ajaxReturnDie('error', 'Tidak ada PO Indent yang berstatus menunggu konfirmasi (mungkin sudah diproses sebelumnya).', FALSE);
            return;
        }

        $picUser = $this->md_pengguna->getById($userId);
        $picNama = !empty($picUser[0]->nama) ? $picUser[0]->nama : 'PIC PO Forecast';

        // Susun ringkasan item untuk WA Group Gudang & notifikasi in-app Warehouse
        $lines = [];
        foreach ($confirmedRows as $idx => $r) {
            $lines[] = ($idx + 1) . '. [' . $r->kode_indent . '] ' . $r->nama_barang . ' x' . (int) $r->qty . ' (' . $r->nama_customer . ')';
        }
        $ringkasan = implode("\n", $lines);

        if (function_exists('waPoIndentTanpaForecastGroup')) {
            @waPoIndentTanpaForecastGroup([
                'noPenerima' => 'Gudang PT. VYM',
                'picNama'    => $picNama,
                'catatan'    => $catatan,
                'ringkasan'  => $ringkasan,
            ]);
        }

        $cnt = count($confirmedRows);
        $first = $confirmedRows[0];
        $ketInApp = $cnt === 1
            ? "PO Indent {$first->kode_indent} ({$first->nama_barang} x{$first->qty}) dikonfirmasi TIDAK ADA FORECAST oleh {$picNama} - Siap diajukan PO Supplier"
            : "{$cnt} PO Indent ({$first->kode_indent}, dkk) dikonfirmasi TIDAK ADA FORECAST oleh {$picNama} - Siap diajukan PO Supplier";
        $this->_notifyWarehouseInApp($ketInApp, 'purchase_order/show/permintaan/purchase_order', 0);

        addLog('Forecast', 'Konfirmasi Tidak Ada Forecast untuk ' . $cnt . ' PO Indent: ' . implode(', ', array_map(function ($r) {
            return $r->kode_indent;
        }, $confirmedRows)));

        ajaxReturnDie('success', $cnt . ' PO Indent dikonfirmasi Tidak Ada Forecast. Notifikasi terkirim ke Warehouse & masuk daftar siap PO Supplier.', TRUE);
    }

    public function update_detail()
    {
        $id_forecast   = $this->input->post('id_forecast');
        $detailsJson   = $this->input->post('details_json');
        $details       = is_string($detailsJson) && trim($detailsJson) !== ''
            ? json_decode($detailsJson, true)
            : $this->input->post('details');
        $link_lampiran = trim((string) $this->input->post('link_lampiran', TRUE));

        if (!$id_forecast || empty($details) || !is_array($details)) {
            echo json_encode(['status' => 'error', 'message' => 'Data tidak valid.']);
            return;
        }

        if (!$this->isValidOptionalUrl($link_lampiran)) {
            echo json_encode(['status' => 'error', 'message' => 'Link lampiran tidak valid. Gunakan format URL (https://...)']);
            return;
        }

        $this->md_forecast->updateForecast($id_forecast, [
            'link_lampiran' => $link_lampiran !== '' ? $link_lampiran : NULL
        ]);

        foreach ($details as $row) {
            $norm = Md_forecast::normalizeForecastItemPayload($row);
            $detailId = (int) ($row['id_detail'] ?? 0);
            $this->db->where('id_forecast', $id_forecast);
            if ($detailId > 0) {
                $this->db->where('id', $detailId);
            } else {
                $this->db->where('id_barang', $row['id_barang']);
                if ((int) ($row['id_barang'] ?? 0) === 0 && !empty($row['nama_barang'])) {
                    $this->db->where('nama_barang', $row['nama_barang']);
                }
            }
            $this->db->update('forecast_detail', [
                'permintaan'        => $norm['permintaan'],
                'permintaan_po'     => $norm['permintaan_po'],
                'keterangan'        => $norm['keterangan'],
                'rincian_marketing' => $norm['rincian_marketing'],
            ]);
        }

        echo json_encode(['status' => 'success', 'message' => 'Draft berhasil diperbarui.']);
    }

    public function hapus_detail()
    {
        $id_forecast = $this->input->post('id_forecast');
        $id_detail   = (int) $this->input->post('id_detail');
        $id_barang   = $this->input->post('id_barang');
        $nama_barang = trim((string) $this->input->post('nama_barang', TRUE));

        if (!$id_forecast || ($id_detail <= 0 && ($id_barang === null || $id_barang === ''))) {
            echo json_encode(['status' => 'error', 'message' => 'Data tidak valid.']);
            return;
        }

        $this->db->where('id_forecast', $id_forecast);
        if ($id_detail > 0) {
            $this->db->where('id', $id_detail);
        } else {
            $this->db->where('id_barang', $id_barang);
            if ((int) $id_barang === 0 && $nama_barang !== '') {
                $this->db->where('nama_barang', $nama_barang);
            }
        }
        $this->db->update('forecast_detail', ['status' => 0]);

        echo json_encode(['status' => 'success', 'message' => 'Item berhasil dihapus (status=0).']);
    }







    public function save_detailOLD()
    {
        $id_pengaju = sessPenggunaId(); // misalnya ambil dari session
        $id_kategori = $this->input->post('id_kategori'); 
        $tahun_sekarang = date('Y');
        $tahun_lalu = $tahun_sekarang - 1;

        // 1. Insert ke header (forecast)

        $idFpp      = $this->md_forecast->getKodeId();
        $ambilId    = $idFpp->id + 1;
        $panjangId  = strlen($ambilId);

        if ($panjangId == 1) {
            $kodeFpp = "00" . $ambilId;
        } else if ($panjangId == 2) {
            $kodeFpp = "0" . $ambilId;
        } else {
            $kodeFpp = $ambilId;
        }

        $bulan = ambil_bulan();
        $tahun = ambil_tahun();
        $kodeFpp = $kodeFpp . "/FC/VYM/" . $bulan . "/" . $tahun;

        
        $data_header = [
            'kode'       => $kodeFpp,
            'id_pengaju' => $id_pengaju,
            'id_kategori' => $id_kategori,
            'tahun_a'    => $tahun_lalu,
            'tahun_b'    => $tahun_sekarang,
            'status'     => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];
        $this->db->insert('forecast', $data_header);
        $id_forecast = $this->db->insert_id();

        // 2. Ambil data detail dari form (AJAX)
        $details = $this->input->post('details');

        if (!empty($details)) {
            $batch_data = [];
            foreach ($details as $d) {
                $batch_data[] = [
                    'id_forecast' => $id_forecast,
                    'id_barang'   => $d['id_barang'],
                    'nama_barang' => $d['nama_barang'],
                    'satuan'      => $d['satuan'],
                    'terjual_a'   => $d['terjual_tahun_lalu'],
                    'terjual_b'   => $d['terjual_tahun_ini'],
                    'stok'        => $d['total_stok'],
                    'demo'        => $d['demo_stok'],
                    'customer'    => $d['barang_customer_stok'],
                    'permintaan'  => $d['permintaan'],
                    'keterangan'  => $d['keterangan'],
                    'status'      => 1
                ];
            }

            $this->db->insert_batch('forecast_detail', $batch_data);
        }

        echo json_encode(['status' => 'success', 'message' => 'Data forecast berhasil disimpan']);
    }




    public function pagination()
    {
        grantAccessFor('all');

        $dt    = $this->md_forecast->getAll();
        $start = $this->input->post('start');
        $data  = array();
        foreach ($dt['data'] as $row) {
            $id       	= encrypt($row->id);
            
            $kode = '<a href="'.base_url('forecast/show/detail_data/'.$row->id_kategori.'/'.$row->id).'">'.$row->kode.'</a>';




            if($row->status== "0"){
                $stat_surat = '<span class="badge badge-ecommerce badge-success">Draft</span>';
              }else if($row->status == "1"){
                $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
              }else if($row->status == "2"){
                $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Regulatory</span>';
              }else if($row->status == "3"){
                $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Director of Corporate Planning & Business Management</span>';
              }else if($row->status == "4"){
                $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Director</span>';
                if (!empty($row->id_po_supplier) && !empty($row->kode_po_supplier)) {
                    $stat_surat .= '<div class="mt-1"><a href="' . base_url('purchase_order/show/detail/purchase_order/' . (int) $row->id_po_supplier) . '" class="badge badge-primary"><i class="fas fa-external-link-alt mr-1"></i>' . htmlspecialchars($row->kode_po_supplier) . '</a></div>';
                } else {
                    $stat_surat .= '<div class="mt-1"><a href="' . base_url('purchase_order/show/pengajuan/purchase_order?from_forecast=' . (int) $row->id) . '" class="badge badge-success"><i class="fas fa-shopping-cart mr-1"></i>Siap PO Supplier</a></div>';
                }
              }else{
                 $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
              } 
                
            $th = array();
            $th[] = ++$start . '.';
            $th[] = $kode;
            $th[] = $row->nama_kategori;
            $th[] = $row->nama;
            $th[] = $stat_surat;
            
            $data[] = $th;

        }
        
        $dt['data'] = $data;
        echo json_encode($dt);
        die;
    }

    public function ajukan(){
    	grantAccessFor('all');
                      
          $id_sp = $this->input->post('id');
          $data['status'] = 1;
          if ($this->input->post('link_lampiran', TRUE) !== NULL) {
              $link_lampiran = trim((string) $this->input->post('link_lampiran', TRUE));
              if (!$this->isValidOptionalUrl($link_lampiran)) {
                  ajaxReturnDie('error', 'Link lampiran tidak valid. Gunakan format URL (https://...)');
              }
              $data['link_lampiran'] = $link_lampiran !== '' ? $link_lampiran : NULL;
          }
          $this->md_forecast->updateForecast($id_sp, $data);

          $ambilData 	= $this->md_forecast->getById($id_sp);
          $kode	        = $ambilData->kode;
          $id_kategori	= $ambilData->id_kategori;
          $kategori	    = $ambilData->nama_kategori;

                $urlNotif = "https://office.visiyosindo.id/forecast/show/detail_data/$id_kategori/$id_sp";  
                 

                $dataWa = [
                            'idPenerima1' 	=> '84',
                            'idPenerima2' 	=> '',
                            'namaSurat' 	=> 'Permintaan Forecast',
                            'urlNotif' 	    => $urlNotif,
                            'penerima' 	    => '_Regulatory_',
                            'perihal' 	    => $kategori,
                            'kode' 	        => $kode
                          ];
                        
                    $this->notifWaAddSuratLink(1, $dataWa);
      
        addLog('Forecast', 'Mengajukan Forecast No: '.$kode	);
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      

}

public function notifWaAddSuratLink($ulang, $detail){
        //ambil data pengaju
      $ambilDataPengaju 	= $this->md_pengguna->getById(sessPenggunaId());
      $namaPengaju		= $ambilDataPengaju[0]->nama;

      for($i=1; $i<=$ulang; $i++){
        if($i == 1){
            $idpenerima = $detail['idPenerima1'];
        }else if($i == 2){
            $idpenerima = $detail['idPenerima2'];
        }
        
        $dataPenerima 	= $this->md_pengguna->getById($idpenerima);
        //abaikan error
      error_reporting(E_ALL & ~E_NOTICE);
      ini_set('display_errors', 0);
      //
        $nope           = $dataPenerima[0]->no_hp;
        $dataWa = [
            'namaSurat' 	=> urlencode($detail['namaSurat']),
            'urlNotif' 	  => urlencode($detail['urlNotif']),
            'noPenerima' 	=> $nope,
            'kodeSurat' 	=> $detail['kode'],
            'namaPengaju' => $namaPengaju,
            'perihal' 		=> urlencode($detail['perihal']),
            'namaPenerima' 	=> urlencode($detail['penerima'])
            ];
            waSuratOpenLink($dataWa);
      }
}


    public function ttd_setujui($param1="", $param2="", $param3=""){
    	grantAccessFor('all');

      if($param1 == "ttd_1"){
                      
          $id_sp = $this->input->post('id');
          $data['status'] = 2;
          $data['ttd_1'] = 1;
          $this->md_forecast->updateForecast($id_sp, $data);


                $ambilData 	= $this->md_forecast->getById($id_sp);
                $kode	        = $ambilData->kode;
                $id_kategori	= $ambilData->id_kategori;

                $urlNotif = "https://office.visiyosindo.id/forecast/show/detail_data/$id_kategori/$id_sp";  
                    
                    
                 

                    $dataWa = [
                            'id' 	        => $id_sp,
                            'idPenerima1' 	=> '23',
                            'idPenerima2' 	=> '',
                            'namaSurat' 	=> 'Permintaan Forecast',
                            'urlNotif' 	    => $urlNotif,
                            'penerima' 	    => 'Meilina Safitri',
                            'ttd_sebelum1' 	=> 'Regulatory',
                            'ttd_sebelum2' 	=> '',
                            'ttd_sebelum3' 	=> '',
                            'ttd_sebelum4' 	=> ''
                        ];
                    
                    $this->notifWaAprovBa(1, 1, $dataWa);
      
               addLog('Forecast', 'Menyutujui Forecast No: '.$kode	);
               ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      
             }else if($param1 == "ttd_2"){

                $id_sp = $this->input->post('id');
                $data['status'] = 3;
                $data['ttd_2'] = 1;
                $this->md_forecast->updateForecast($id_sp, $data);


                $ambilData 	= $this->md_forecast->getById($id_sp);
                $kode	        = $ambilData->kode;
                $id_kategori	= $ambilData->id_kategori;

                $urlNotif = "https://office.visiyosindo.id/forecast/show/detail_data/$id_kategori/$id_sp";  
                    
                    
                 

                    $dataWa = [
                            'id' 	        => $id_sp,
                            'idPenerima1' 	=> '54',
                            'idPenerima2' 	=> '',
                            'namaSurat' 	=> 'Permintaan Forecast',
                            'urlNotif' 	    => $urlNotif,
                            'penerima' 	    => 'Director',
                            'ttd_sebelum1' 	=> 'Regulatory',
                            'ttd_sebelum2' 	=> 'Director of Corporate Planning and Business Management',
                            'ttd_sebelum3' 	=> '',
                            'ttd_sebelum4' 	=> ''
                        ];
                    
                    $this->notifWaAprovBa(1, 1, $dataWa);
      
               addLog('Forecast', 'Menyutujui Forecast No: '.$kode	);
               ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      
        }else if($param1 == "ttd_3"){

                $id_sp = $this->input->post('id');
                $data['status'] = 4;
                $data['ttd_3'] = 1;
                $this->md_forecast->updateForecast($id_sp, $data);


                $ambilData 	= $this->md_forecast->getById($id_sp);
                $kode	        = $ambilData->kode;
                $id_kategori	= $ambilData->id_kategori;
                $namaKategori   = $ambilData->nama_kategori ?? '-';

                // Perbarui status PO Indent terhubung menjadi "Sudah Masuk PO Forecast" (disetujui_forecast) & siap PO Supplier
                $this->md_forecast->markForecastIndentsApproved($id_sp, $kode);

                $urlNotif = "https://office.visiyosindo.id/forecast/show/detail_data/$id_kategori/$id_sp";  
                          
                          
                      

                          $dataWa = [
                                  'id' 	          => $id_sp,
                                  'idPenerima1' 	=> '84',
                                  'idPenerima2' 	=> '',
                                  'namaSurat' 	    => 'Permintaan Forecast',
                                  'urlNotif' 	    => $urlNotif,
                                  'penerima' 	    => '',
                                  'ttd_sebelum1' 	=> 'Regulatory',
                                  'ttd_sebelum2' 	=> 'Director of Corporate Planning and Business Management',
                                  'ttd_sebelum3' 	=> 'Director',
                                  'ttd_sebelum4' 	=> ''
                              ];
                          
                          $this->notifWaAprovBa(1, 2, $dataWa);


                    //send notif Group wa
                    $dataGroup = [
                        'id' 	          => $id_sp,
                        'idPenerima1' 	=> 'Gudang PT. VYM',
                        //'idPenerima1' 	=> 'Test Api Wa Group',
                        'idPenerima2' 	=> '',
                        'namaSurat' 	=> 'Permintaan Forecast',
                        'penerima' 	    => '',
                        'ttd_sebelum1' 	=> 'Regulatory',
                        'ttd_sebelum2' 	=> 'Director of Corporate Planning and Business Management',
                        'ttd_sebelum3' 	=> 'Director',
                        'ttd_sebelum4' 	=> ''
                  ];
              
                  $this->notifWaAprovGroup(1, 1, $dataGroup);

                // Notifikasi in-app ke tim Warehouse bahwa PO Forecast sudah disetujui & masuk daftar pengajuan PO Supplier
                $this->_notifyWarehouseInApp(
                    "PO Forecast {$kode} ({$namaKategori}) telah disetujui Director dan siap diajukan PO Supplier",
                    'purchase_order/show/permintaan/purchase_order',
                    $id_sp
                );
      
               addLog('Forecast', 'Menyutujui Forecast No: '.$kode	);
               ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      
        }

}


    public function notifWaAprovGroup($ulang, $param, $detail){
        //ambil data pengaju

        $ambilData 	    = $this->md_forecast->getById($detail['id']);
        $kode	        = $ambilData->kode;
        $perihal	    = $ambilData->nama_kategori;
        $namaPengaju    = $ambilData->nama;
        $idpengaju      = $ambilData->id_pengaju;
        
        
        //send notif wa
        for($i=1; $i<=$ulang; $i++){
            if($i == 1){
                //id pengaju surat
                if($param == 2){
                    $idpenerima = $idpengaju;
                }else{
                    $idpenerima = $detail['idPenerima1'];
                }
            }else if($i == 2){
                //id ???
                $idpenerima = $detail['idPenerima2'];
            }
                
            $dataWa = [
                'namaSurat' 	=> $detail['namaSurat'],
                'noPenerima'  	=> $idpenerima,
                'kodePO' 	    => $kode,
                'namaPengaju' 	=> urlencode($namaPengaju),
                'suplier'   	=> urlencode($perihal),
                'namaPenerima' 	=> urlencode($detail['penerima']),
                'noPo' 	        => $detail['noPo'],
                'ttd_sebelum1' 	=> urlencode($detail['ttd_sebelum1']),
                'ttd_sebelum2' 	=> urlencode($detail['ttd_sebelum2']),
                'ttd_sebelum3' 	=> urlencode($detail['ttd_sebelum3']),
                'ttd_sebelum4' 	=> urlencode($detail['ttd_sebelum4'])
            ];
            
            if($param == '1'){
                waForecastGroup($dataWa);
            }else if($param == '3'){
                waPoAprovAllGroupAdm($dataWa);
            }else if($param == '2'){
                waPoAprovAll($dataWa);
            }
        }
        }



public function notifWaAprovBa($ulang, $param, $detail){

      $ambilData 	= $this->md_forecast->getById($detail['id']);
      $kode	        = $ambilData->kode;
      $perihal	    = $ambilData->nama_kategori;
      $namaPengaju  = $ambilData->nama;
      $idpengaju    = $ambilData->id_pengaju;

      
      //send notif wa
      for($i=1; $i<=$ulang; $i++){
          if($i == 1){
              //id pengaju surat
              if($param == 2){
                  $idpenerima = $idpengaju;
              }else{
                  $idpenerima = $detail['idPenerima1'];
              }
          }else if($i == 2){
              //id ???
              $idpenerima = $detail['idPenerima2'];
          }
            
          $dataPenerima 	= $this->md_pengguna->getById($idpenerima);
          $nope           = $dataPenerima[0]->no_hp;
          $dataWa = [
              'namaSurat' 	    => urlencode($detail['namaSurat']),
              'urlNotif' 	    => urlencode($detail['urlNotif']),
              'noPenerima'  	=> $nope,
              'kodeSurat' 	    => $kode,
              'namaPengaju' 	=> urlencode($namaPengaju),
              'namaPenerima' 	=> urlencode($detail['penerima']),
              'perihal' 		=> urlencode($perihal),
              'ttd_sebelum1' 	=> urlencode($detail['ttd_sebelum1']),
              'ttd_sebelum2' 	=> urlencode($detail['ttd_sebelum2']),
              'ttd_sebelum3' 	=> urlencode($detail['ttd_sebelum3']),
              'ttd_sebelum4' 	=> urlencode($detail['ttd_sebelum4'])
          ];
          
          if($param == '1'){
            waSuratAprovOnProgVisilab($dataWa);
          }else if($param == '2'){
              waSuratAprovAllVisilab($dataWa);
          }
      }
    }


public function ttd_tolak($param1="", $param2="", $param3=""){
    	grantAccessFor('all');

          if($param1 == "ttd_1"){
                          
                $id_sp = $this->input->post('id');
                $data['status'] = 5;
                $data['ttd_1'] = 2;
                $this->md_forecast->updateForecast($id_sp, $data);
                $this->md_forecast->releaseForecastIndentsOnReject($id_sp);
                          
    
                      //send notif wa
                        $dataWa = [
                            'namaSurat'     => 'Permintaan Forecast',
                                  'id' 	    => $id_sp,
                            'idPenolak'     => '84',
                            'namaPenolak' 	=> 'Regulatory'
                              ];
                              $this->notifWaRejectBa($dataWa);
                  /** LOG */
                  addLog('Forecast', 'Menolak');
                  ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
    
          }else if($param1 == "ttd_2"){
                          
                $id_sp = $this->input->post('id');
                $data['status'] = 6;
                $data['ttd_2'] = 2;
                $this->md_forecast->updateForecast($id_sp, $data);
                $this->md_forecast->releaseForecastIndentsOnReject($id_sp);
                          
    
                      //send notif wa
                        $dataWa = [
                            'namaSurat'     => 'Permintaan Forecast',
                                  'id' 	    => $id_sp,
                            'idPenolak'     => '23',
                            'namaPenolak' 	=> 'Director of Corporate Planning and Business Management'
                              ];
                              $this->notifWaRejectBa($dataWa);
                  /** LOG */
                  addLog('Forecast', 'Menolak');
                  ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
    
          }else if($param1 == "ttd_3"){
                          
                $id_sp = $this->input->post('id');
                $data['status'] = 7;
                $data['ttd_3'] = 2;
                $this->md_forecast->updateForecast($id_sp, $data);
                $this->md_forecast->releaseForecastIndentsOnReject($id_sp);
                          
    
                      //send notif wa
                        $dataWa = [
                            'namaSurat'     => 'Permintaan Forecast',
                                  'id' 	    => $id_sp,
                            'idPenolak'     => '54',
                            'namaPenolak' 	=> 'Director'
                              ];
                              $this->notifWaRejectBa($dataWa);
                  /** LOG */
                  addLog('Forecast', 'Menolakk');
                  ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
    
          }
    
}  


public function notifWaRejectBa($detail){
  

      $ambilData 	= $this->md_forecast->getById($detail['id']);
      $kode	        = $ambilData->kode;
      $perihal	    = $ambilData->nama_kategori;
      $namaPengaju  = $ambilData->nama;
      $idpengaju    = $ambilData->id_pengaju;
      
      //ambil nomor
      $dataPenerima 	= $this->md_pengguna->getById($idpengaju);
      $nope           = $dataPenerima[0]->no_hp;
      $dataPenolak 	  = $this->md_pengguna->getById($detail['idPenolak']);
      $nopePenolak    = $dataPenolak[0]->no_hp;

      $perihal = '';
                  
      //send notif wa
      $dataWa = [
          'namaSurat' 	=> $detail['namaSurat'],
          'noPenerima' 	=> $nope,
          'kodeSurat' 	=> $kode,
          'perihal' 	=> urlencode($perihal),
          'namaPengaju' => $namaPengaju,
          'namaPenolak' => $detail['namaPenolak'],
          'noPenolak' 	=> $nopePenolak
      ];
      waSuratReject($dataWa);
    }


    public function print_page($param1="", $param2="")
    {
            grantAccessFor('all');

                $gc							= $this->md_forecast->getById($param1);
                
                $dt = [
                'title_pdf'	=> 'fc',
                'object'	=> 'forecast',
                'forecast'	=> $this->md_forecast->getById($param1),
                'data_forecast'	=> $this->md_forecast->getDetailForecast($param1, $gc->status)
                ];
                
                //load mpdf dan membuat page size 
                $mpdf = new Mpdf(['format' => 'A4']);

            // $mpdf->SetMargins(0, 0, 0, true);

                //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
                $mpdf->AddPage('P', '', '', '', '', '5', '5', '4', '1');
                
                // filename dari pdf ketika didownload
                $file_pdf = 'Rencana Forecast  '.$gc->nama;

                // page htmk yang akan di jadikan ke pdf
                
                $html = $this->load->view('pages/v_print/print_forecast', $dt, true);
              
                $mpdf->WriteHTML($html);
                $mpdf->Output($file_pdf . '.pdf', 'I');


            
                
    }

   





}
