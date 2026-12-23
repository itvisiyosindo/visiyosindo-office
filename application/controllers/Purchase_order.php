<?php
//abaikan error
error_reporting(E_ALL & ~E_NOTICE);
ini_set('display_errors', 0);
//
use FontLib\Table\Type\post;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

defined('BASEPATH') or exit('No direct script access allowed');

class Purchase_order extends CI_Controller
{

  function id_navbar()
  {
    $id_navbar = "inventory";
    return $id_navbar;
  }

  public function index()
  {
    grantAccessFor('all');

    $page_data['switch']        = $this->id_navbar();
    $page_data['page_name']     = 'surat/v_purchase_order';
    $page_data['page_title']    = 'Data Purchase Order';
    $page_data['page_desc']     = 'Management Purchase Order';
    $this->load->view('index', $page_data);
  }


  function __construct()
  {
    parent::__construct();
    date_default_timezone_set('Asia/Jakarta');
    $this->load->model('md_kategori_tiket');
    $this->load->model('md_tiket');
    $this->load->model('md_fpp');
    $this->load->model('md_purchase_order');
    $this->load->model('md_tracking');
    $this->load->model('md_forecast');
    $this->load->model('md_po_system');
    $this->load->model('md_surat_part_two');
    $this->load->model('md_surat_list');
    $this->load->model('md_prov_kota');
    $this->load->helper('email_helper');
    $this->load->helper('terbilang_helper');
    $this->load->helper('tanggal_helper');
    $this->load->helper('whatsapp_helper');
    $this->load->helper('encrypt_helper');
  }

  public function show($param = "", $param2 = "", $param3 = "")
  {
    grantAccessFor('all');
    if ($param == 'detail') {
      if ($param2 == 'purchase_order') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['data_po']        = $this->md_purchase_order->getPOById($param3);
        $page_data['data_detail']    = $this->md_purchase_order->getDetailPOById($param3);

        $gc  = $this->md_purchase_order->getPOById($param3);
        if (!empty($gc[0]) && in_array((int)$gc[0]->status, [4, 7, 8, 9], true)) {
          $this->_syncPoToTrackingSafe($param3);
        }
        $page_data['tracking_info']   = $this->md_tracking->getTrackingByPoId($param3);
        $page_data['linked_indents']  = $this->md_purchase_order->getIndentsByPoSupplierId($param3);
        $page_data['linked_forecast'] = (!empty($gc[0]->id_forecast)) ? $this->md_forecast->getById((int) $gc[0]->id_forecast) : null;
        if ($gc[0]->id_po > 102) {
          $page_data['page_name']     = 'purchase_order/v_detail_po';
        } else if ($gc[0]->id_po > 18 && $gc[0]->id_po <= 102) {
          $page_data['page_name']     = 'purchase_order/v_detail_po_2';
        } else {
          $page_data['page_name']     = 'purchase_order/v_detail_po_1';
        }
        $page_data['page_title']    = 'Purchase Order';
        $page_data['page_desc']     = 'Detail Purchase Order';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'purchase_order1') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['data_po']        = $this->md_purchase_order->getPOById($param3);
        $page_data['data_detail']    = $this->md_purchase_order->getDetailPOById($param3);

        $gc  = $this->md_purchase_order->getPOById($param3);
        if ($gc[0]->id_po > 18) {
          $page_data['page_name']     = 'purchase_order/v_detail_po1';
        } else {
          $page_data['page_name']     = 'purchase_order/v_detail_po_1';
        }
        $page_data['page_title']    = 'Purchase Order';
        $page_data['page_desc']     = 'Detail Purchase Order';
        $this->load->view('index', $page_data);
      }
    } else if ($param == 'permintaan') {
      if ($param2 == 'purchase_order') {
        $this->md_po_system->ensurePoPendingSchema();
        $this->md_po_system->syncIndentItemsToPoPending();
        $page_data['switch']                    = $this->id_navbar();
        $page_data['list_supplier']             = $this->md_purchase_order->getSupplier();
        $page_data['ready_forecasts']           = $this->md_forecast->getApprovedForecastsReadyForPo();
        $page_data['ready_indents_no_forecast'] = $this->md_forecast->getPendingIndentQueue('tanpa_forecast');
        $page_data['page_name']                 = 'purchase_order/v_purchase_order';
        $page_data['page_title']                = 'Purchase Order';
        $page_data['page_desc']                 = 'Daftar Pengajuan Purchase Order';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'purchase_order1') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['list_supplier'] = $this->md_purchase_order->getSupplier();
        $page_data['page_name']     = 'purchase_order/v_purchase_order1';
        $page_data['page_title']    = 'Purchase Order';
        $page_data['page_desc']     = 'Daftar Pengajuan Purchase Order';
        $this->load->view('index', $page_data);
      }
    } else if ($param == 'pengajuan') {
      if ($param2 == 'purchase_order') {
        $this->md_po_system->ensurePoPendingSchema();
        $page_data['switch']        = $this->id_navbar();
        $page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['list_kota']     = $this->md_prov_kota->getAllKota();
        $page_data['list_supplier'] = $this->md_purchase_order->getSupplier();

        $prefillIndentItems             = [];
        $prefillIndentIds               = [];
        $prefillForecast                = null;
        $skippedUnconfirmedIndentCount  = 0;

        // Opsi 1: Pre-fill dari PO Forecast yang sudah disetujui final (?from_forecast=ID)
        $fromForecastId = (int) $this->input->get('from_forecast', TRUE);
        if ($fromForecastId > 0) {
          $fcRow = $this->md_forecast->getById($fromForecastId);
          if ($fcRow && (int) $fcRow->status === 4 && empty($fcRow->id_po_supplier)) {
            $prefillForecast = $fcRow;
            $fcItems = $this->md_forecast->getForecastItemsForPoSupplier($fromForecastId);
            $fcIndents = $this->md_forecast->getIndentsByForecastId($fromForecastId);
            foreach ($fcIndents as $fi) {
              if ((int) $fi->status === 0) {
                $prefillIndentIds[] = (int) $fi->id;
              }
            }
            foreach ($fcItems as $fci) {
              $detText = Md_forecast::formatForecastDetailForPo($fcRow->kode, $fci);
              $prefillIndentItems[] = [
                'nama_barang'   => (string) $fci->nama_barang,
                'kode_barang'   => (string) ($fci->kode_barang ?: ''),
                'supplier'      => '',
                'stok_gudang'   => (int) ($fci->stok ?: 0),
                'kebutuhan'     => (int) $fci->permintaan,
                'rencana'       => (int) $fci->permintaan,
                'detail'        => $detText,
                'indent_ids'    => [],
                'from_forecast' => true,
              ];
            }
          }
        }

        // Opsi 2: Pre-fill dari konsolidasi PO Indent yang sudah dikonfirmasi PIC Forecast (?from_indent=1,2,3)
        $fromIndentRaw = trim((string) $this->input->get('from_indent', TRUE));
        if (!$prefillForecast && $fromIndentRaw !== '' && $this->db->table_exists('po_indent')) {
          $rawIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $fromIndentRaw)), function ($v) {
            return $v > 0;
          })));
          if (!empty($rawIds)) {
            $allRequested = $this->db->from('po_indent')
              ->where_in('id', $rawIds)
              ->where('status', 0)
              ->where('is_deleted', 0)
              ->order_by('nama_barang', 'ASC')
              ->get()
              ->result();
            $indentRows = [];
            foreach ($allRequested as $ar) {
              if (Md_po_system::isIndentReadyForPoSupplier($ar)) {
                $indentRows[] = $ar;
              } else {
                $skippedUnconfirmedIndentCount++;
              }
            }
            $grouped = [];
            foreach ($indentRows as $ir) {
              $prefillIndentIds[] = (int) $ir->id;
              $gKey = strtolower(trim((string) $ir->kode_barang)) . '||' . strtolower(trim((string) $ir->nama_barang));
              if (!isset($grouped[$gKey])) {
                $grouped[$gKey] = [
                  'nama_barang' => (string) $ir->nama_barang,
                  'kode_barang' => (string) ($ir->kode_barang ?: ''),
                  'supplier'    => (string) ($ir->supplier_rencana ?: ''),
                  'qty'         => 0,
                  'notes'       => [],
                  'indent_ids'  => [],
                ];
              }
              $grouped[$gKey]['qty'] += (int) $ir->qty;
              $grouped[$gKey]['indent_ids'][] = (int) $ir->id;
              if ($grouped[$gKey]['supplier'] === '' && !empty($ir->supplier_rencana)) {
                $grouped[$gKey]['supplier'] = (string) $ir->supplier_rencana;
              }
              $notePart = $ir->nama_customer . ' (' . (int) $ir->qty . ')';
              if (!empty($ir->no_po_customer)) {
                $notePart .= ' [PO: ' . $ir->no_po_customer . ']';
              }
              $notePart .= ' #' . $ir->kode_indent;
              $grouped[$gKey]['notes'][] = $notePart;
            }
            foreach ($grouped as $g) {
              $prefillIndentItems[] = [
                'nama_barang' => $g['nama_barang'],
                'kode_barang' => $g['kode_barang'],
                'supplier'    => $g['supplier'],
                'kebutuhan'   => $g['qty'],
                'rencana'     => $g['qty'],
                'detail'      => 'PO Pending (Tanpa Forecast): ' . implode('; ', $g['notes']),
                'indent_ids'  => $g['indent_ids'],
              ];
            }
          }
        }
        $page_data['prefill_indent_items']            = $prefillIndentItems;
        $page_data['prefill_indent_ids']              = $prefillIndentIds;
        $page_data['prefill_forecast']                = $prefillForecast;
        $page_data['skipped_unconfirmed_indent_count'] = $skippedUnconfirmedIndentCount;

        $page_data['page_name']     = 'purchase_order/v_aju_po';
        $page_data['page_title']    = 'Purchase Order';
        $page_data['page_desc']     = 'Form Pengajuan Purchase Order';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'purchase_order1') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['list_kota']     = $this->md_prov_kota->getAllKota();
        $page_data['list_supplier'] = $this->md_purchase_order->getSupplier();
        $page_data['page_name']     = 'purchase_order/v_aju_po1';
        $page_data['page_title']    = 'Purchase Order';
        $page_data['page_desc']     = 'Form Pengajuan Purchase Order';
        $this->load->view('index', $page_data);
      }
    }
  }


  //ADD
  public function add()
  {
    grantAccessFor('all');

    $this->md_po_system->ensurePoPendingSchema();
    $this->md_forecast->ensureIntegrationSchema();

    // Validasi PO Forecast sumber jika pengajuan berasal dari PO Forecast
    $idForecast   = (int) $this->input->post('id_forecast', TRUE);
    $kodeForecast = null;
    if ($idForecast > 0) {
      $fcSrc = $this->md_forecast->getById($idForecast);
      if (!$fcSrc || (int) $fcSrc->status !== 4) {
        ajaxReturnDie('error', 'PO Forecast belum disetujui final oleh Director sehingga belum dapat diajukan ke PO Supplier.', FALSE);
        return;
      }
      if (!empty($fcSrc->id_po_supplier)) {
        ajaxReturnDie('error', 'PO Forecast ' . $fcSrc->kode . ' sudah pernah diajukan ke PO Supplier (' . $fcSrc->kode_po_supplier . ').', FALSE);
        return;
      }
      $kodeForecast = (string) $fcSrc->kode;
    }

    $indentIdsRaw = trim((string) $this->input->post('indent_ids', TRUE));
    $indentIds = $indentIdsRaw !== ''
      ? array_values(array_unique(array_filter(array_map('intval', explode(',', $indentIdsRaw)), function ($v) { return $v > 0; })))
      : [];

    //menambah pengajuan PO
    $this->md_purchase_order->reset_increment("purchase_order");
    $idFpp = $this->md_purchase_order->getKodeId();
    $ambilId = $idFpp->id;
    $ambilId = ($ambilId + 1);
    $panjangId = strlen($ambilId);

    if ($panjangId == 1) {
      $kodeFpp = "00" . $ambilId;
    } else if ($panjangId == 2) {
      $kodeFpp = "0" . $ambilId;
    } else {
      $kodeFpp = $ambilId;
    }

    $bulan = ambil_bulan();
    $tahun = ambil_tahun();

    $kodeFpp = $kodeFpp . "/PPS/GDG/VYM/" . $bulan . "/" . $tahun;
    $data['kode_po']      = $kodeFpp;

    $data['id_pengaju']   = sessPenggunaId();
    $data['bulan_1']      = $this->input->post('bulan_1', TRUE);
    $data['bulan_2']      = $this->input->post('bulan_2', TRUE);
    $data['bulan_3']      = $this->input->post('bulan_3', TRUE);
    $data['lampiran']      = $this->input->post('lampiran', TRUE);
    $gudangTujuan          = trim((string) $this->input->post('nama_gudang_tujuan', TRUE));
    $allowedGudang         = ['Gudang Pusat', 'Gudang Jakarta', 'Gudang Jogja'];
    $data['nama_gudang_tujuan'] = in_array($gudangTujuan, $allowedGudang, true) ? $gudangTujuan : null;
    $jenisPo               = trim((string) $this->input->post('jenis_po', TRUE));
    $allowedJenisPo        = ['PO Supplier Impor', 'PO Supplier Domestik'];
    $data['jenis_po']      = in_array($jenisPo, $allowedJenisPo, true) ? $jenisPo : null;
    $data['id_forecast']   = $idForecast > 0 ? $idForecast : null;
    $data['kode_forecast'] = $kodeForecast;
    $data['sumber_pengajuan'] = $idForecast > 0 ? 'forecast' : (!empty($indentIds) ? 'indent_tanpa_forecast' : 'manual');
    $data['kota_pengajuan']  = $this->input->post('kota_aju', TRUE);
    //$data['tanggal']	      = date_db_format($this->input->post('tanggal', TRUE));
    $data['tgl_pengajuan']  = date_db_format($this->input->post('pengajuan', TRUE));
    $data['status']         = 0;
    $this->md_purchase_order->addPO($data);



    $lastGcId = $this->md_purchase_order->getLastId();
    $lastGcId = $lastGcId->id;

    //menambah detail po
    $this->md_purchase_order->reset_increment("purchase_order_detail");
    $itung = $this->input->post('itung', TRUE);
    $dataDetailGc['id_po']      = $lastGcId;
    if ($itung > 0) {
      for ($x = 1; $x < $itung; $x++) {
        $dataDetailGc['nama_barang']    = $this->input->post('nama[' . $x . ']', TRUE);
        $dataDetailGc['kode_barang']    = $this->input->post('kodebarang[' . $x . ']', TRUE);
        $dataDetailGc['isibulan_1']      = $this->input->post('bulan1[' . $x . ']', TRUE);
        $dataDetailGc['isibulan_2']      = $this->input->post('bulan2[' . $x . ']', TRUE);
        $dataDetailGc['isibulan_3']      = $this->input->post('bulan3[' . $x . ']', TRUE);
        $dataDetailGc['stok_gudang']     = $this->input->post('gudang[' . $x . ']', TRUE);
        $dataDetailGc['stok_po']         = $this->input->post('stokpo[' . $x . ']', TRUE);
        $dataDetailGc['kebutuhan_po']   = $this->input->post('kebutuhan[' . $x . ']', TRUE);
        $dataDetailGc['rencana_po']     = $this->input->post('rencana[' . $x . ']', TRUE);
        $dataDetailGc['supplier']       = $this->input->post('supplier[' . $x . ']', TRUE);
        //$dataDetailGc['keterangan']   	= $this->input->post('keterangan['.$x.']', TRUE);
        $dataDetailGc['detail']         = $this->input->post('detail[' . $x . ']', TRUE);
        $this->md_purchase_order->addPOdetail($dataDetailGc);
      }
    }

    // Kunci PO Forecast & PO Indent terkait agar tidak diajukan double ke PO Supplier
    if ($idForecast > 0) {
      $this->md_forecast->updateForecast($idForecast, [
        'id_po_supplier'   => (int) $lastGcId,
        'kode_po_supplier' => $kodeFpp,
      ]);
      if ($this->db->table_exists('po_indent')) {
        $this->db->where('id_forecast', $idForecast)
          ->where('status', 0)
          ->where('is_deleted', 0)
          ->update('po_indent', [
            'status'           => 1,
            'id_po_supplier'   => (int) $lastGcId,
            'kode_po_supplier' => $kodeFpp,
          ]);
      }
    }
    if (!empty($indentIds) && $this->db->table_exists('po_indent')) {
      $this->db->where_in('id', $indentIds)
        ->where('status', 0)
        ->where('is_deleted', 0)
        ->where_in('forecast_status', ['tanpa_forecast', 'disetujui_forecast'])
        ->update('po_indent', [
          'status'           => 1,
          'id_po_supplier'   => (int) $lastGcId,
          'kode_po_supplier' => $kodeFpp,
        ]);
    }




    //send notif wa po
    $dataWa = [
      'id'            => $lastGcId,
      'idPenerima1'   => 33,
      //'idPenerima1' 	=> 737,
      'idPenerima2'   => '',
      'namaSurat'     => 'Permintaan PO Supplier',
      'penerima'       => '_General Manager_',
      'suplier'       => $dataDetailGc['supplier'],
      'kode'           => $kodeFpp
    ];

    $this->notifWaAddSurat(1, $dataWa);


    //send notif Group wa Gudang
    $dataWa = [
      'id'            => $lastGcId,
      'idPenerima1'   => 'Gudang PT. VYM',
      //'idPenerima1' 	=> 'Test Api Wa Group',
      'idPenerima2'   => '',
      'idPenerima3'   => '',
      'namaSurat'      => 'Permintaan PO Supplier',
      'penerima'       => '_Warehouse Team_',
      'suplier'       => $dataDetailGc['supplier'],
      'kode'           => $kodeFpp
    ];
    $this->notifWaPoGroup(1, $dataWa);



    /** LOG */
    addLog('Pengajuan Purchase Order', 'Permintaan Purchase Order');
    ajaxReturnDie('success', 'Purchase Order Berhasil Diajukan', TRUE);
  }

  public function add1()
  {
    grantAccessFor('all');

    $this->md_po_system->ensurePoPendingSchema();
    $this->md_forecast->ensureIntegrationSchema();

    // Validasi PO Forecast sumber jika pengajuan berasal dari PO Forecast
    $idForecast   = (int) $this->input->post('id_forecast', TRUE);
    $kodeForecast = null;
    if ($idForecast > 0) {
      $fcSrc = $this->md_forecast->getById($idForecast);
      if (!$fcSrc || (int) $fcSrc->status !== 4) {
        ajaxReturnDie('error', 'PO Forecast belum disetujui final oleh Director sehingga belum dapat diajukan ke PO Supplier.', FALSE);
        return;
      }
      if (!empty($fcSrc->id_po_supplier)) {
        ajaxReturnDie('error', 'PO Forecast ' . $fcSrc->kode . ' sudah pernah diajukan ke PO Supplier (' . $fcSrc->kode_po_supplier . ').', FALSE);
        return;
      }
      $kodeForecast = (string) $fcSrc->kode;
    }

    $indentIdsRaw = trim((string) $this->input->post('indent_ids', TRUE));
    $indentIds = $indentIdsRaw !== ''
      ? array_values(array_unique(array_filter(array_map('intval', explode(',', $indentIdsRaw)), function ($v) { return $v > 0; })))
      : [];

    //menambah pengajuan PO
    $this->md_purchase_order->reset_increment("purchase_order");
    $idFpp = $this->md_purchase_order->getKodeId();
    $ambilId = $idFpp->id;
    $ambilId = ($ambilId + 1);
    $panjangId = strlen($ambilId);

    if ($panjangId == 1) {
      $kodeFpp = "00" . $ambilId;
    } else if ($panjangId == 2) {
      $kodeFpp = "0" . $ambilId;
    } else {
      $kodeFpp = $ambilId;
    }

    $bulan = ambil_bulan();
    $tahun = ambil_tahun();

    $kodeFpp = $kodeFpp . "/PPS/GDG/VYM/" . $bulan . "/" . $tahun;
    $data['kode_po']      = $kodeFpp;

    $data['id_pengaju']   = sessPenggunaId();
    $data['bulan_1']      = $this->input->post('bulan_1', TRUE);
    $data['bulan_2']      = $this->input->post('bulan_2', TRUE);
    $data['bulan_3']      = $this->input->post('bulan_3', TRUE);
    $data['lampiran']      = $this->input->post('lampiran', TRUE);
    $gudangTujuan          = trim((string) $this->input->post('nama_gudang_tujuan', TRUE));
    $allowedGudang         = ['Gudang Pusat', 'Gudang Jakarta', 'Gudang Jogja'];
    $data['nama_gudang_tujuan'] = in_array($gudangTujuan, $allowedGudang, true) ? $gudangTujuan : null;
    $jenisPo               = trim((string) $this->input->post('jenis_po', TRUE));
    $allowedJenisPo        = ['PO Supplier Impor', 'PO Supplier Domestik'];
    $data['jenis_po']      = in_array($jenisPo, $allowedJenisPo, true) ? $jenisPo : null;
    $data['id_forecast']   = $idForecast > 0 ? $idForecast : null;
    $data['kode_forecast'] = $kodeForecast;
    $data['sumber_pengajuan'] = $idForecast > 0 ? 'forecast' : (!empty($indentIds) ? 'indent_tanpa_forecast' : 'manual');
    $data['kota_pengajuan']  = $this->input->post('kota_aju', TRUE);
    //$data['tanggal']	      = date_db_format($this->input->post('tanggal', TRUE));
    $data['tgl_pengajuan']  = date_db_format($this->input->post('pengajuan', TRUE));
    $data['status']         = 0;
    $this->md_purchase_order->addPO($data);



    $lastGcId = $this->md_purchase_order->getLastId();
    $lastGcId = $lastGcId->id;

    //menambah detail po
    $this->md_purchase_order->reset_increment("purchase_order_detail");
    $itung = $this->input->post('itung', TRUE);
    $dataDetailGc['id_po']      = $lastGcId;
    if ($itung > 0) {
      for ($x = 1; $x < $itung; $x++) {
        $dataDetailGc['nama_barang']    = $this->input->post('nama[' . $x . ']', TRUE);
        $dataDetailGc['kode_barang']    = $this->input->post('kodebarang[' . $x . ']', TRUE);
        $dataDetailGc['isibulan_1']      = $this->input->post('bulan1[' . $x . ']', TRUE);
        $dataDetailGc['isibulan_2']      = $this->input->post('bulan2[' . $x . ']', TRUE);
        $dataDetailGc['isibulan_3']      = $this->input->post('bulan3[' . $x . ']', TRUE);
        $dataDetailGc['stok_gudang']     = $this->input->post('gudang[' . $x . ']', TRUE);
        $dataDetailGc['stok_po']         = $this->input->post('stokpo[' . $x . ']', TRUE);
        $dataDetailGc['kebutuhan_po']   = $this->input->post('kebutuhan[' . $x . ']', TRUE);
        $dataDetailGc['rencana_po']     = $this->input->post('rencana[' . $x . ']', TRUE);
        $dataDetailGc['supplier']       = $this->input->post('supplier[' . $x . ']', TRUE);
        //$dataDetailGc['keterangan']   	= $this->input->post('keterangan['.$x.']', TRUE);
        $dataDetailGc['detail']         = $this->input->post('detail[' . $x . ']', TRUE);
        $this->md_purchase_order->addPOdetail($dataDetailGc);
      }
    }

    // Kunci PO Forecast & PO Indent terkait agar tidak diajukan double ke PO Supplier
    if ($idForecast > 0) {
      $this->md_forecast->updateForecast($idForecast, [
        'id_po_supplier'   => (int) $lastGcId,
        'kode_po_supplier' => $kodeFpp,
      ]);
      if ($this->db->table_exists('po_indent')) {
        $this->db->where('id_forecast', $idForecast)
          ->where('status', 0)
          ->where('is_deleted', 0)
          ->update('po_indent', [
            'status'           => 1,
            'id_po_supplier'   => (int) $lastGcId,
            'kode_po_supplier' => $kodeFpp,
          ]);
      }
    }
    if (!empty($indentIds) && $this->db->table_exists('po_indent')) {
      $this->db->where_in('id', $indentIds)
        ->where('status', 0)
        ->where('is_deleted', 0)
        ->where_in('forecast_status', ['tanpa_forecast', 'disetujui_forecast'])
        ->update('po_indent', [
          'status'           => 1,
          'id_po_supplier'   => (int) $lastGcId,
          'kode_po_supplier' => $kodeFpp,
        ]);
    }




    //send notif wa po
    $dataWa = [
      'id'            => $lastGcId,
      'idPenerima1'   => 769,
      //'idPenerima1' 	=> 737,
      'idPenerima2'   => '',
      'namaSurat'     => 'Permintaan PO Supplier',
      'penerima'       => '_Penanggung Jawab Teknis_',
      'suplier'       => $dataDetailGc['supplier'],
      'kode'           => $kodeFpp
    ];

    $this->notifWaAddSurat(1, $dataWa);


    //send notif Group wa Gudang
    $dataWa = [
      'id'            => $lastGcId,
      'idPenerima1'   => 'Gudang PT. VYM',
      //'idPenerima1' 	=> 'Test Api Wa Group',
      'idPenerima2'   => '',
      'idPenerima3'   => '',
      'namaSurat'      => 'Permintaan PO Supplier',
      'penerima'       => '_Warehouse Team_',
      'suplier'       => $dataDetailGc['supplier'],
      'kode'           => $kodeFpp
    ];
    $this->notifWaPoGroup(1, $dataWa);



    /** LOG */
    addLog('Pengajuan Purchase Order', 'Permintaan Purchase Order');
    ajaxReturnDie('success', 'Purchase Order Berhasil Diajukan', TRUE);
  }


  //UPDATE

  public function ttd_setujui($param1 = "", $param2 = "", $param3 = "")
  {
    grantAccessFor('all');

    if ($param1 == "po") {
      if ($param2 == "ttd_gm") {

        $id_sp = $this->input->post('id');
        $data['status'] = 10;
        $data['ttd_gm'] = 1;
        $this->md_purchase_order->updatePO($id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '769',
          'idPenerima2'   => '',
          'namaSurat'     => 'Permintaan PO Supplier',
          'penerima'       => '_Penanggung Jawab Teknis_',
          'proses'         => 'periksa detail',
          'ttd_sebelum1'   => 'General Manager',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovPb(1, 1, $dataWa);

        addLog('Pengajuan Purchase Order Disetujui oleh GM', 'Permintaan Purchase Order Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } else if ($param2 == "ttd_1") {

        $id_sp = $this->input->post('id');
        $data['status'] = 1;
        $data['ttd_1'] = 1;
        $this->md_purchase_order->updatePO($id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '107',
          'idPenerima2'   => '',
          'namaSurat'     => 'Permintaan PO Supplier',
          'penerima'       => '_Head Accounting and Finance_',
          'proses'         => 'periksa detail',
          'ttd_sebelum1'   => 'Penanggung Jawab Teknis',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovPb(1, 1, $dataWa);

        addLog('Pengajuan Purchase Order Disetujui oleh PJT', 'Permintaan Purchase Order Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {

        $id_sp = $this->input->post('id');
        $data['status'] = 2;
        $data['ttd_2'] = 1;
        $this->md_purchase_order->updatePO($id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '23',
          'idPenerima2'   => '',
          'namaSurat'     => 'Permintaan PO Supplier',
          'penerima'       => '_Director of Corporate Planning and Business Management_',
          'proses'         => 'periksa detail',
          'ttd_sebelum1'   => 'General Manager',
          //'ttd_sebelum2' 	=> 'Penanggung Jawab Teknis',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => 'Head Accounting and Finance',
          'ttd_sebelum4'   => ''
        ];

        $this->notifWaAprovPb(1, 1, $dataWa);


        addLog('Pengajuan Purchase Order oleh Finance ', 'Permintaan Purchase Order Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_3") {


        $id_sp = $this->input->post('id');
        $data['status'] = 3;
        $data['ttd_3'] = 1;
        $this->md_purchase_order->updatePO($id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '54',
          'idPenerima2'   => '',
          'namaSurat'     => 'Permintaan PO Supplier',
          'penerima'       => '_Director_',
          'proses'         => 'periksa detail',
          //'ttd_sebelum1' 	=> 'Penanggung Jawab Teknis',
          'ttd_sebelum1'   => 'General Manager',
          'ttd_sebelum2'   => 'Head Accounting and Finance',
          'ttd_sebelum3'   => 'Director of Corporate Planning and Business Management'
        ];

        $this->notifWaAprovPb(1, 1, $dataWa);

        /** LOG */
        addLog('Pengajuan Purchase Order oleh Corporate ', 'Permintaan Purchase Order Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_4") {


        $id_sp = $this->input->post('id');
        $data['status'] = 4;
        $data['ttd_4'] = 1;
        $this->md_purchase_order->updatePO($id_sp, $data);
        $this->_syncPoToTrackingSafe($id_sp);



        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '777',
          'idPenerima2'   => '',
          'namaSurat'     => 'Permintaan PO Supplier',
          'penerima'       => 'Staff Accounting',
          'proses'         => 'Masukkan No dan Link PO pada',
          'ttd_sebelum1'   => 'General Manager',
          'ttd_sebelum2'   => 'Head Accounting and Finance',
          'ttd_sebelum3'   => 'Director of Corporate Planning and Business Management',
          'ttd_sebelum4'   => 'Director'
        ];

        $this->notifWaAprovPb(1, 1, $dataWa);



        /** LOG */
        addLog('Pengajuan Purchase Order Disetujui oleh Direktor ', 'Permintaan Purchase Order Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    }
  }

  public function updateFinance($id_sp)
  {
    grantAccessFor('all');

    $no_po = $this->input->post('no_po');
    $link_sph = $this->input->post('lampiran_finance');
    $status_new = "7";

    $data = [
      'status' => nl2br($status_new),
      'no_po' => nl2br($no_po),
      'lampiran_finance' => nl2br($link_sph),
    ];


    $this->md_purchase_order->updatePO($id_sp, $data);
    $this->_syncPoToTrackingSafe($id_sp, true);

    //send notif wa
    $dataWa = [
      'id'             => $id_sp,
      'idPenerima1'   => '',
      'idPenerima2'   => '',
      'namaSurat'     => 'Permintaan PO Supplier',
      'penerima'       => '',
      'ttd_sebelum1'   => 'General Manager',
      'ttd_sebelum2'   => 'Head Accounting and Finance',
      'ttd_sebelum3'   => 'Director of Corporate Planning and Business Management',
      'ttd_sebelum4'   => 'Director'
    ];

    $this->notifWaAprovPb(1, 2, $dataWa);

    //send notif Group wa
    $dataGroup = [
      'id'             => $id_sp,
      'idPenerima1'   => 'Gudang PT. VYM',
      //'idPenerima1' 	=> 'Test Api Wa Group',
      'idPenerima2'   => '',
      'namaSurat'     => 'Permintaan PO Supplier',
      'penerima'       => '',
      'noPo'          => $no_po
    ];

    $this->notifWaAprovGroup(1, 1, $dataGroup);

    /** LOG */
    addLog('Pengajuan Purchase Order oleh Finance ', 'Permintaan Purchase Order Disetujui');
    ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
  }


  public function updateAdmwhs($id_sp)
  {
    grantAccessFor('all');

    $status_new = $this->input->post('status_new');
    $lampiran_adm = $this->input->post('lampiran_adm');
    $ket_adm = $this->input->post('ket_adm');

    $data = [
      'status' => nl2br($status_new),
      'ket_adm' => nl2br($ket_adm),
      'lampiran_adm' => nl2br($lampiran_adm),
    ];


    $this->md_purchase_order->updatePO($id_sp, $data);
    $this->_syncPoToTrackingSafe($id_sp);

    //send notif wa
    /* $dataWa = [
                        'id' 	          => $id_sp,
                        'idPenerima1' 	=> '',
                        'idPenerima2' 	=> '',
                        'namaSurat' 	  => 'Permintaan PO Supplier',
                        'penerima' 	    => '',
                        'ttd_sebelum1' 	=> 'General Manager',
                        'ttd_sebelum2' 	=> 'Senior Accounting and Finance',
                        'ttd_sebelum3' 	=> 'Director of Corporate Planning and Business Management',
                        'ttd_sebelum4' 	=> 'Director'
                    ];
                
                    $this->notifWaAprovPb(1, 2, $dataWa); */

    if ($status_new == 8) {
      $stat = "Barang Diterima Seluruh";
    } else if ($status_new == 9) {
      $stat = "Barang Diterima Sebagian";
    }

    //send notif Group wa
    $dataGroup = [
      'id'             => $id_sp,
      'idPenerima1'   => 'Gudang PT. VYM',
      //'idPenerima1' 	=> 'Test Api Wa Group',
      'idPenerima2'   => '',
      'namaSurat'     => 'PO Supplier',
      'penerima'       => '',
      'noPo'          => $stat
    ];

    $this->notifWaAprovGroup(1, 3, $dataGroup);

    /** LOG */
    addLog('Pengajuan Purchase Order oleh Adm Warehouse ', 'Permintaan Purchase Order Disetujui');
    ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
  }


  private function _syncPoToTrackingSafe($id_po_supplier, $forceSyncNoPo = false)
  {
    try {
      $this->md_tracking->syncPoSupplierToTracking((int) $id_po_supplier, (bool) $forceSyncNoPo);
    } catch (\Throwable $e) {
      log_message('error', 'Sync PO Supplier to Tracking failed (PO #' . (int) $id_po_supplier . '): ' . $e->getMessage());
    }
  }

  public function update_tracking_meta($id_po = null)
  {
    grantAccessFor('all');

    $idPo = (int) $id_po;
    if ($idPo <= 0) {
      ajaxReturnDie('error', 'ID Purchase Order tidak valid.', FALSE);
      return;
    }

    $poRows = $this->md_purchase_order->getPOById($idPo);
    if (empty($poRows[0])) {
      ajaxReturnDie('error', 'Data Purchase Order tidak ditemukan.', FALSE);
      return;
    }
    $po = $poRows[0];

    $uid = (string) sessPenggunaId();
    $allowedUsers = ['1', '7', '23', '33', '54', '107', '737', '749', '764', '769', '777', (string) $po->idPengaju];
    if (!in_array($uid, $allowedUsers, true)) {
      ajaxReturnDie('error', 'Anda tidak memiliki izin mengubah klasifikasi PO ini.', FALSE);
      return;
    }

    $jenisPo       = trim((string) $this->input->post('jenis_po', TRUE));
    $gudangTujuan  = trim((string) $this->input->post('nama_gudang_tujuan', TRUE));
    $allowedJenis  = ['PO Supplier Impor', 'PO Supplier Domestik'];
    $allowedGudang = ['Gudang Pusat', 'Gudang Jakarta', 'Gudang Jogja'];

    if (!in_array($jenisPo, $allowedJenis, true)) {
      ajaxReturnDie('error', 'Pilih Jenis PO (Impor atau Domestik) terlebih dahulu.', FALSE);
      return;
    }

    $upd = ['jenis_po' => $jenisPo];
    if (in_array($gudangTujuan, $allowedGudang, true)) {
      $upd['nama_gudang_tujuan'] = $gudangTujuan;
    }

    $this->md_purchase_order->updatePO($idPo, $upd);
    if (in_array((int) $po->status, [4, 7, 8, 9], true)) {
      $this->_syncPoToTrackingSafe($idPo, true);
    }

    addLog('Update Klasifikasi PO', 'Memperbarui Jenis PO ' . $po->kode_po . ' menjadi ' . $jenisPo);
    ajaxReturnDie('success', 'Jenis PO berhasil diperbarui dan disinkronkan ke Sistem Tracking.', TRUE);
  }

  private function _releasePoIndentLinks($id_po_supplier)
  {
    $idPo = (int) $id_po_supplier;
    if ($idPo > 0 && $this->db->table_exists('po_indent')) {
      $this->db->where('id_po_supplier', $idPo)
        ->where('status', 1)
        ->where('is_deleted', 0)
        ->update('po_indent', [
          'status'           => 0,
          'id_po_supplier'   => null,
          'kode_po_supplier' => null
        ]);
    }
    if ($idPo > 0 && $this->db->table_exists('forecast') && $this->db->field_exists('id_po_supplier', 'forecast')) {
      $this->db->where('id_po_supplier', $idPo)
        ->update('forecast', [
          'id_po_supplier'   => null,
          'kode_po_supplier' => null
        ]);
    }
  }

  public function ttd_tolak($param1 = "", $param2 = "", $param3 = "")
  {
    grantAccessFor('all');

    $alasan = function_exists('getPostedRejectionReason') ? getPostedRejectionReason() : trim((string)$this->input->post('alasan', TRUE));
    if ($alasan === '') {
      ajaxReturnDie('error', 'Catatan alasan penolakan wajib diisi!', FALSE);
      return;
    }

    if ($param1 == "po") {
      if ($param2 == "ttd_gm") {


        $id_sp = $this->input->post('id');
        $data['status'] = 6;
        $data['ttd_gm'] = 2;
        $data['alasan_penolakan'] = $alasan;
        $this->md_purchase_order->updatePO($id_sp, $data);
        $this->_releasePoIndentLinks($id_sp);
        $this->_syncPoToTrackingSafe($id_sp);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Permintaan PO Supplier',
          'id'       => $id_sp,
          'idPenolak'     => 33,
          'namaPenolak'   => '*General Manager*',
          'alasan'        => $alasan
        ];
        $this->notifWaRejectPb($dataWa);
        /** LOG */
        addLog('Pengajuan Purchase Order Ditolak oleh GM', 'Permintaan Purchase Order Ditolak');
        ajaxReturnDie('success', 'Pengajuan Purchase Order berhasil ditolak', TRUE);
      } else if ($param2 == "ttd_1") {


        $id_sp = $this->input->post('id');
        $data['status'] = 6;
        $data['ttd_1'] = 2;
        $data['alasan_penolakan'] = $alasan;
        $this->md_purchase_order->updatePO($id_sp, $data);
        $this->_releasePoIndentLinks($id_sp);
        $this->_syncPoToTrackingSafe($id_sp);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Permintaan PO Supplier',
          'id'       => $id_sp,
          'idPenolak'     => 769,
          'namaPenolak'   => '*Penanggung Jawab Teknis*',
          'alasan'        => $alasan
        ];
        $this->notifWaRejectPb($dataWa);
        /** LOG */
        addLog('Pengajuan Purchase Order Ditolak oleh PJT', 'Permintaan Purchase Order Ditolak');
        ajaxReturnDie('success', 'Pengajuan Purchase Order berhasil ditolak', TRUE);
      } elseif ($param2 == "ttd_2") {

        $id_sp = $this->input->post('id');
        $data['status'] = 6;
        $data['ttd_2'] = 2;
        $data['alasan_penolakan'] = $alasan;
        $this->md_purchase_order->updatePO($id_sp, $data);
        $this->_releasePoIndentLinks($id_sp);
        $this->_syncPoToTrackingSafe($id_sp);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Permintaan PO Supplier',
          'id'       => $id_sp,
          'idPenolak'     => 107,
          'namaPenolak'   => '*Head Accounting and Finance*',
          'alasan'        => $alasan
        ];
        $this->notifWaRejectPb($dataWa);

        /** LOG */
        addLog('Pengajuan Purchase Order Ditolak oleh Finance', 'Permintaan Purchase Order Ditolak');
        ajaxReturnDie('success', 'Pengajuan Purchase Order berhasil ditolak', TRUE);
      } elseif ($param2 == "ttd_3") {

        $id_sp = $this->input->post('id');
        $data['status'] = 6;
        $data['ttd_3'] = 2;
        $data['alasan_penolakan'] = $alasan;
        $this->md_purchase_order->updatePO($id_sp, $data);
        $this->_releasePoIndentLinks($id_sp);
        $this->_syncPoToTrackingSafe($id_sp);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Permintaan PO Supplier',
          'id'       => $id_sp,
          'idPenolak'     => 23,
          'namaPenolak'   => '*Director of Corporate Planning and Business Management*',
          'alasan'        => $alasan
        ];
        $this->notifWaRejectPb($dataWa);

        /** LOG */
        addLog('Pengajuan Purchase Order Ditolak oleh Director Corporate', 'Permintaan Purchase Order Ditolak');
        ajaxReturnDie('success', 'Pengajuan Purchase Order berhasil ditolak', TRUE);
      } elseif ($param2 == "ttd_4") {

        $id_sp = $this->input->post('id');
        $data['status'] = 6;
        $data['ttd_4'] = 2;
        $data['alasan_penolakan'] = $alasan;
        $this->md_purchase_order->updatePO($id_sp, $data);
        $this->_releasePoIndentLinks($id_sp);
        $this->_syncPoToTrackingSafe($id_sp);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Permintaan PO Supplier',
          'id'       => $id_sp,
          'idPenolak'     => 54,
          'namaPenolak'   => '*Director*',
          'alasan'        => $alasan
        ];
        $this->notifWaRejectPb($dataWa);

        /** LOG */
        addLog('Pengajuan Purchase Order Ditolak oleh Director', 'Permintaan Purchase Order Ditolak');
        ajaxReturnDie('success', 'Pengajuan Purchase Order berhasil ditolak', TRUE);
      }
    }
  }


  //DELETE
  public function delete($id)
  {
    grantAccessFor('all');

    //$status = $this->input->post('status', TRUE);

    $data = [
      'status' => "5",
    ];


    $this->md_purchase_order->updatePO($id, $data);
    $this->_releasePoIndentLinks($id);
    $this->_syncPoToTrackingSafe($id);

    addLog('Menghapus purchase order', 'Menghapus purchase order  ');
    ajaxReturnDie('success', 'purchase order berhasil dihapus', 'reload_table');
  }


  public function edit($param1)
  {
    grantAccessFor('all');
    $id = decrypt($param1);
    $dt = $this->md_purchase_order->getDetailPOByIdEdit($id);

    if (isset($dt[0]))
      echo json_encode($dt[0]);
    else
      ajaxReturnDie('error', 'error');
    die;
  }



  public function update()
  {

    grantAccessFor('all');

    $id =  $this->input->post('id');
    if (sessPenggunaId() == '23') {
      $data['nama_barang'] = $this->input->post('namabarang');
      $data['keterangan2']  = $this->input->post('keterangan2');
    } else {

      $data['nama_barang'] = $this->input->post('namabarang');
      $data['kode_barang']  = $this->input->post('kodebarang');
      $data['isibulan_1']  = $this->input->post('isibulan_1');
      $data['isibulan_2']  = $this->input->post('isibulan_2');
      $data['isibulan_3']  = $this->input->post('isibulan_3');
      $data['stok_gudang']  = $this->input->post('stok_gudang');
      $data['stok_po']  = $this->input->post('stok_po');
      $data['kebutuhan_po']  = $this->input->post('kebutuhan_po');
      $data['rencana_po']  = $this->input->post('rencana_po');
      $data['supplier']  = $this->input->post('supplier');
      $data['detail']  = $this->input->post('detail');
    }
    $this->md_purchase_order->updateKeterangan($id, $data);

    /** LOG */
    addLog('Update PO', 'Memperbarui data PO "' . $data['nama_barang'] . '"');
    ajaxReturnDie('success', 'Data PO ' . $data['nama_barang'] . ' berhasil diperbarui', 'reload_table');
  }





  //-------------------------------------------------------------------------------------------------------------------------------------------------------------------
  // pagination -------------------------------------------------------------------------------------------------------------------------------------------------------
  //-------------------------------------------------------------------------------------------------------------------------------------------------------------------

  public function pagination($param = "", $param2 = "")
  {
    grantAccessFor('all');
    if ($param == 'permintaan_po') {

      //if(sessPenggunaId()==1 || sessPenggunaId()==107 || sessPenggunaId()==722 || sessPenggunaId()==23 || sessPenggunaId()==33 || sessPenggunaId()==15 || sessPenggunaId()==7 || sessPenggunaId()==54){
      $dt     = $this->md_purchase_order->getAllPo();
      //}else{
      //  $dt     = $this->md_purchase_order->getAllPObyID(sessPenggunaId());
      // }
      $start = $this->input->post('start');
      $data  = array();
      $poIds = array_map(function ($r) { return (int) $r->id_po; }, $dt['data']);
      $trackingMap = [];
      try {
        $trackingMap = $this->md_tracking->getTrackingSummaryByPoIds($poIds);
      } catch (\Throwable $e) {
        log_message('error', 'getTrackingSummaryByPoIds failed: ' . $e->getMessage());
      }
      foreach ($dt['data'] as $row) {


        $kode_po  = '<a href="purchase_order/show/detail/purchase_order/' . $row->id_po . '">' . $row->kode_po . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';



        if ($row->id_po < 101) {
          if ($row->status == "0") {
            $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
          } else if ($row->status == "1") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Penanggung Jawab Teknis</span>';
          } else if ($row->status == "2") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Head Accounting and Finance</span>';
          } else if ($row->status == "3") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Director of Corporate Planning & Business Management</span>';
          } else if ($row->status == "4") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Director</span>';
          } else {
            $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
          }
        } else {
          if ($row->status == "0") {
            $stat_surat = '<span class="badge badge-ecommerce badge-secondary">Baru Diajukan</span>';
          } else if ($row->status == "10") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Manager</span>';
          } else if ($row->status == "1") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Penanggung Jawab Teknis</span>';
          } else if ($row->status == "2") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Head Accounting and Finance</span>';
          } else if ($row->status == "3") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Director of Corporate Planning & Business Management</span>';
          } else if ($row->status == "4") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Director</span>';
          } else if ($row->status == "6") {
            $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';;
          } else if ($row->status == "7") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">PO Supplier Sudah Terbit</span>';
          } else if ($row->status == "8") {
            $stat_surat = '<span class="badge badge-ecommerce badge-success">Barang Diterima Seluruh</span>';
          } else if ($row->status == "9") {
            $stat_surat = '<span class="badge badge-ecommerce badge-success">Barang Diterima Sebagian</span>';
          }
        }



        /* $li_btn   = '
                <div class="btn-group" role="group" aria-label="First group">
                    ' . ($row->status== '100' ? '<a href="surat/show/edit/penawaran/' . $row->id_po . '" class="btn btn-sm btn-primary btn-edit"><i class="bx bx-pencil"></i></a>' : '') . ' &nbsp;
                    ' . ($row->status== '0' ? '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id_po . '" data-object="purchase_order/delete"><i class="bx bx-trash"></i></button>' : '') . '
                </div>'; */

        if (!empty($row->jenis_po)) {
          $jenisBadge = ($row->jenis_po === 'PO Supplier Impor')
            ? '<span class="badge badge-primary">PO Supplier Impor</span>'
            : '<span class="badge badge-success">PO Supplier Domestik</span>';
        } else {
          $jenisBadge = '<span class="text-muted">-</span>';
        }

        $trackingBadge = '';
        $tInfo = $trackingMap[(int) $row->id_po] ?? null;
        if ($tInfo) {
          if ($tInfo['is_batal']) {
            $tClass = 'badge-danger';
            $tText  = $tInfo['kode'] . ' (Batal)';
          } elseif ($tInfo['is_all_done']) {
            $tClass = 'badge-success';
            $tText  = $tInfo['kode'] . ' (' . $tInfo['completed_cnt'] . '/' . $tInfo['total_stages'] . ' Selesai)';
          } else {
            $tClass = $tInfo['type'] === 'domestik' ? 'badge-primary' : 'badge-dark';
            $tText  = $tInfo['kode'] . ' (' . $tInfo['completed_cnt'] . '/' . $tInfo['total_stages'] . ')';
          }
          $trackingBadge = '<div class="mt-1"><a href="' . htmlspecialchars($tInfo['url']) . '" class="badge ' . $tClass . '" title="Buka ' . htmlspecialchars($tInfo['type_label']) . ': ' . htmlspecialchars($tInfo['active_label']) . '"><i class="fas fa-route mr-1"></i>' . htmlspecialchars($tText) . '</a></div>';
        }

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_po;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = date('d-M-Y', strtotime($row->tgl_Pengajuan));
        $th[] = $jenisBadge;
        $th[] = $row->supplier;
        $th[] = $row->no_po;
        $th[] = $stat_surat . $trackingBadge;
        //$th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'permintaan_po1') {

      //if(sessPenggunaId()==1 || sessPenggunaId()==107 || sessPenggunaId()==722 || sessPenggunaId()==23 || sessPenggunaId()==33 || sessPenggunaId()==15 || sessPenggunaId()==7 || sessPenggunaId()==54){
      $dt     = $this->md_purchase_order->getAllPo();
      //}else{
      //  $dt     = $this->md_purchase_order->getAllPObyID(sessPenggunaId());
      // }
      $start = $this->input->post('start');
      $data  = array();
      $poIds = array_map(function ($r) { return (int) $r->id_po; }, $dt['data']);
      $trackingMap = [];
      try {
        $trackingMap = $this->md_tracking->getTrackingSummaryByPoIds($poIds);
      } catch (\Throwable $e) {
        log_message('error', 'getTrackingSummaryByPoIds failed: ' . $e->getMessage());
      }
      foreach ($dt['data'] as $row) {


        $kode_po  = '<a href="purchase_order/show/detail/purchase_order1/' . $row->id_po . '">' . $row->kode_po . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';



        if ($row->id_po < 101) {
          if ($row->status == "0") {
            $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
          } else if ($row->status == "1") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Penanggung Jawab Teknis</span>';
          } else if ($row->status == "2") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Head Accounting and Finance</span>';
          } else if ($row->status == "3") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Director of Corporate Planning & Business Management</span>';
          } else if ($row->status == "4") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Director</span>';
          } else {
            $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
          }
        } else {
          if ($row->status == "0") {
            $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
          } else if ($row->status == "10") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Manager</span>';
          } else if ($row->status == "1") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Penanggung Jawab Teknis</span>';
          } else if ($row->status == "2") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Head Accounting and Finance</span>';
          } else if ($row->status == "3") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Director of Corporate Planning & Business Management</span>';
          } else if ($row->status == "4") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh Director</span>';
          } else if ($row->status == "6") {
            $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';;
          } else if ($row->status == "7") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">PO Supplier Sudah Terbit</span>';
          } else if ($row->status == "8") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Barang Diterima Seluruh</span>';
          } else if ($row->status == "9") {
            $stat_surat = '<span class="badge badge-ecommerce badge-info">Barang Diterima Sebagian</span>';
          }
        }



        /* $li_btn   = '
                <div class="btn-group" role="group" aria-label="First group">
                    ' . ($row->status== '100' ? '<a href="surat/show/edit/penawaran/' . $row->id_po . '" class="btn btn-sm btn-primary btn-edit"><i class="bx bx-pencil"></i></a>' : '') . ' &nbsp;
                    ' . ($row->status== '0' ? '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id_po . '" data-object="purchase_order/delete"><i class="bx bx-trash"></i></button>' : '') . '
                </div>'; */

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_po;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = date('d-M-Y', strtotime($row->tgl_Pengajuan));
        $th[] = $row->supplier;
        $th[] = $row->no_po;
        $th[] = $stat_surat;
        //$th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    }
  }




  //-------------------------------------------------------------------------------------------------------------------------------------------------------------------
  // Notif Wa -------------------------------------------------------------------------------------------------------------------------------------------------------
  //-------------------------------------------------------------------------------------------------------------------------------------------------------------------    
  public function notifWaAddSurat($ulang, $detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_pengguna->getById(sessPenggunaId());
    $namaPengaju    = $ambilDataPengaju[0]->nama;

    for ($i = 1; $i <= $ulang; $i++) {
      if ($i == 1) {
        $idpenerima = $detail['idPenerima1'];
      } else if ($i == 2) {
        $idpenerima = $detail['idPenerima2'];
      }

      $dataPenerima   = $this->md_pengguna->getById($idpenerima);
      //abaikan error
      error_reporting(E_ALL & ~E_NOTICE);
      ini_set('display_errors', 0);
      //
      $nope           = $dataPenerima[0]->no_hp;
      $dataWa = [
        'id'          => isset($detail['id']) ? $detail['id'] : '',
        'namaSurat'   => $detail['namaSurat'],
        'noPenerima'   => $nope,
        'kodePO'       => $detail['kode'],
        'namaPengaju' => $namaPengaju,
        'suplier'     => $detail['suplier'],
        'namaPenerima'   => $detail['penerima']
      ];
      waPoOpen($dataWa);
    }
  }


  public function notifWaPoGroup($ulang, $detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_pengguna->getById(sessPenggunaId());
    $namaPengaju        = $ambilDataPengaju[0]->nama;

    for ($i = 1; $i <= $ulang; $i++) {
      if ($i == 1) {
        $idpenerima = $detail['idPenerima1'];
      } else if ($i == 2) {
        $idpenerima = $detail['idPenerima2'];
      } else if ($i == 3) {
        $idpenerima = $detail['idPenerima3'];
      }


      //abaikan error
      error_reporting(E_ALL & ~E_NOTICE);
      ini_set('display_errors', 0);
      //
      $dataWa = [
        'id'            => isset($detail['id']) ? $detail['id'] : '',
        'namaSurat'     => $detail['namaSurat'],
        'noPenerima'    => $idpenerima,
        'namaPengaju'   => $namaPengaju,
        'suplier'       => urlencode($detail['suplier']),
        'kodePO'         => $detail['kode'],
        'namaPenerima'   => urlencode($detail['penerima'])
      ];
      waPermintaanPoGroup($dataWa);
    }
  }



  public function notifWaAprovPb($ulang, $param, $detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_purchase_order->getNotifPoId($detail['id']);
    $suplier            = $ambilDataPengaju[0]->supplier;
    $namaPengaju        = $ambilDataPengaju[0]->pengaju;
    $kode                = $ambilDataPengaju[0]->kode_po;
    $idpengaju          = $ambilDataPengaju[0]->idPengaju;


    //send notif wa
    for ($i = 1; $i <= $ulang; $i++) {
      if ($i == 1) {
        //id pengaju surat
        if ($param == 2) {
          $idpenerima = $idpengaju;
        } else {
          $idpenerima = $detail['idPenerima1'];
        }
      } else if ($i == 2) {
        //id ???
        $idpenerima = $detail['idPenerima2'];
      }

      $dataPenerima   = $this->md_pengguna->getById($idpenerima);
      $nope           = $dataPenerima[0]->no_hp;
      $nmPengaju      = $dataPenerima[0]->nama;
      $dataWa = [
        'id'             => $detail['id'],
        'namaSurat'     => $detail['namaSurat'],
        'noPenerima'    => $nope,
        'kodePO'         => $kode,
        'namaPengaju'   => $namaPengaju,
        'suplier'       => urlencode($suplier),
        'namaPenerima'   => urlencode($detail['penerima']),
        'proses'         => $detail['proses'],
        'ttd_sebelum1'   => $detail['ttd_sebelum1'],
        'ttd_sebelum2'   => $detail['ttd_sebelum2'],
        'ttd_sebelum3'   => $detail['ttd_sebelum3'],
        'ttd_sebelum4'   => $detail['ttd_sebelum4']
      ];

      if ($param == '1') {
        waPoAprovOnProg($dataWa);
      } else if ($param == '2') {
        waPoAprovAll($dataWa);
      } else if ($param == '3') {
        waPoAprovAllGroup($dataWa);
      }
    }
  }

  public function notifWaAprovGroup($ulang, $param, $detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_purchase_order->getNotifPoId($detail['id']);
    $suplier            = $ambilDataPengaju[0]->supplier;
    $namaPengaju        = $ambilDataPengaju[0]->pengaju;
    $kode                = $ambilDataPengaju[0]->kode_po;
    $idpengaju          = $ambilDataPengaju[0]->idPengaju;


    //send notif wa
    for ($i = 1; $i <= $ulang; $i++) {
      if ($i == 1) {
        //id pengaju surat
        if ($param == 2) {
          $idpenerima = $idpengaju;
        } else {
          $idpenerima = $detail['idPenerima1'];
        }
      } else if ($i == 2) {
        //id ???
        $idpenerima = $detail['idPenerima2'];
      }

      $dataPenerima   = $this->md_pengguna->getById($idpengaju);
      $nope           = $dataPenerima[0]->no_hp;
      $nmPengaju      = $dataPenerima[0]->nama;
      $dataWa = [
        'id'             => $detail['id'],
        'namaSurat'     => $detail['namaSurat'],
        'noPenerima'    => $idpenerima,
        'kodePO'         => $kode,
        'namaPengaju'   => urlencode($namaPengaju),
        'suplier'       => urlencode($suplier),
        'namaPenerima'   => urlencode($detail['penerima']),
        'noPo'           => $detail['noPo']
      ];

      if ($param == '1') {
        waPoAprovAllGroup($dataWa);
      } else if ($param == '3') {
        waPoAprovAllGroupAdm($dataWa);
      } else if ($param == '2') {
        waPoAprovAll($dataWa);
      }
    }
  }





  public function notifWaRejectPb($detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_purchase_order->getNotifPoId($detail['id']);
    $suplier            = $ambilDataPengaju[0]->supplier;
    $namaPengaju        = $ambilDataPengaju[0]->pengaju;
    $kode                = $ambilDataPengaju[0]->kode_po;
    $idpengaju          = $ambilDataPengaju[0]->idPengaju;

    //if($idpengaju == 1){
    //   $idpengaju == 63;
    //}

    //ambil nomor
    $dataPenerima   = $this->md_pengguna->getById($idpengaju);
    $nope           = $dataPenerima[0]->no_hp;
    $dataPenolak     = $this->md_pengguna->getById($detail['idPenolak']);
    $nopePenolak    = $dataPenolak[0]->no_hp;

    //send notif wa
    $dataWa = [
      'id'          => $detail['id'],
      'namaSurat'   => $detail['namaSurat'],
      'noPenerima'   => $nope,
      'kodeSurat'   => $kode,
      'namaPengaju'   => $namaPengaju,
      'perihal'     => 'Supplier: ' . $suplier,
      'namaPenolak'   => $detail['namaPenolak'],
      'noPenolak'   => $nopePenolak,
      'alasan'      => isset($detail['alasan']) ? $detail['alasan'] : '',
      'link'        => 'purchase_order/show/detail/purchase_order/' . $detail['id']
    ];
    waSuratReject($dataWa);
  }










  //==================================================
  //================== Notif WA       ================
  //==================================================





  //-------------------------------------------------------------------------------------------------------------------------------------------------------------------
  // print ------------------------------------------------------------------------------------------------------------------------------------------------------------
  //-------------------------------------------------------------------------------------------------------------------------------------------------------------------

  public function print_page($param1 = "", $param2 = "")
  {
    grantAccessFor('all');

    if ($param1 == 'purchase_order') {

      $gc              = $this->md_purchase_order->getPOById($param2);

      $dt = [
        'title_pdf'  => 'po',
        'object'  => $param1,
        'data_po'  => $this->md_purchase_order->getPOById($param2),
        'data_detail'  => $this->md_purchase_order->getDetailPOById($param2)
      ];

      //load mpdf dan membuat page size 
      $mpdf = new Mpdf(['format' => 'A4']);

      // $mpdf->SetMargins(0, 0, 0, true);

      //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
      $mpdf->AddPage('L', '', '', '', '', '5', '5', '4', '1');

      // filename dari pdf ketika didownload
      $file_pdf = 'Rencana Purchase Order (PO)  ' . $gc[0]->pengaju;

      // page htmk yang akan di jadikan ke pdf
      if ($gc[0]->id_po > 102) {
        $html = $this->load->view('pages/v_print/print_po', $dt, true);
      } else if ($gc[0]->id_po > 18 && $gc[0]->id_po <= 102) {
        $html = $this->load->view('pages/v_print/print_po_2', $dt, true);
      } else {
        $html = $this->load->view('pages/v_print/print_po_1', $dt, true);
      }
      $mpdf->WriteHTML($html);
      $mpdf->Output($file_pdf . '.pdf', 'I');
    }
  }
}
