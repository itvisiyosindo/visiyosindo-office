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

class Surat extends CI_Controller
{
	function __construct()
	{
		parent::__construct();
		date_default_timezone_set('Asia/Jakarta');
		$this->load->model('md_kategori_tiket');
		$this->load->model('md_tiket');
		$this->load->model('md_surat_list');
		$this->load->model('md_prov_kota');
		$this->load->helper('email_helper');
		$this->load->helper('terbilang_helper');
		$this->load->helper('tanggal_helper');
		$this->load->helper('whatsapp_helper');
		$this->load->helper('encrypt_helper');
	}

	function id_navbar()
	{
		$id_navbar = "helpdesk";
		return $id_navbar;
	}

	public function index()
	{
		grantAccessFor('all');

		$page_data['switch']      	= $this->id_navbar();
		$page_data['page_name']     = 'surat/v_surat_list';
		$page_data['page_title']    = 'Data Surat';
		$page_data['page_desc']     = 'Management Surat - Menyurat';
		$this->load->view('index', $page_data);
	}
	public function lainnya()
	{
		grantAccessFor('all');

		$page_data['switch']      	= $this->id_navbar();
		$page_data['page_name']     = 'surat/v_lainnya';
		$page_data['page_title']    = 'Menu Surat';
		$page_data['page_desc']     = 'Management Surat - Menyurat';
		$this->load->view('index', $page_data);
	}

	public function add($param1 = "", $param2 = "")
	{
		grantAccessFor('all');

		if ($param1 == "pb") {
			//menambah pengajuan pembiayaan (pb)
			$this->md_surat_list->reset_increment("surat_biaya_dinas");
			$idPb = $this->md_surat_list->getPbKodeId();
			$ambilId = $idPb->id_pb;
			$ambilId = ($ambilId + 1);
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kodePb = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kodePb = "0" . $ambilId;
			} else {
				$kodePb = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kodePb = $kodePb . "/PB/FAT/VYM/" . $bulan . "/" . $tahun;
			$data['kode_pb']			= $kodePb;
			$data['id_kat_surat']       = 1;
			$data['id_pengguna']      	= sessPenggunaId();
			$data['kota']          		= $this->input->post('kota', TRUE);
			$data['kota_pengajuan']		= $this->input->post('kota_aju', TRUE);
			$data['keperluan']         	= $this->input->post('perihal', TRUE);
			$data['lampiran_pengajuan'] = $this->input->post('lampiran', TRUE);
			$data['tgl_pengajuan']		= date_db_format($this->input->post('pengajuan', TRUE));
			$data['tgl_pergi']         	= date_db_format($this->input->post('pergi', TRUE));
			$data['tgl_kembali']    	= date_db_format($this->input->post('pulang', TRUE));
			$this->md_surat_list->addSurat('pb', $data);

			//menambah pengajuan pembiayaan (pb) baru ke surat-list
			$lastPbId = $this->md_surat_list->getPbLastId();
			$lastPbId = $lastPbId->id_pb;
			$dataList['id_srt']			= $lastPbId;
			$dataList['id_kat_surat']	= 1;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpb)
			$this->md_surat_list->reset_increment("surat_detail_biaya_dinas");
			$itung = $this->input->post('itung', TRUE);
			$dataDetailPB['id_pb']			= $lastPbId;
			$dataDetailPB['kode_laporan']	= 1;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailPB['keterangan']	= $this->input->post('keterangan[' . $x . ']', TRUE);
					$dataDetailPB['tanggal']	= date_db_format($this->input->post('tanggal[' . $x . ']', TRUE));
					$dataDetailPB['nominal']	= $this->input->post('nominal[' . $x . ']', TRUE);
					$this->md_surat_list->addSurat('dpb', $dataDetailPB);
				}
			}

			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> 106,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Biaya Perjalanan Dinas',
				'penerima' 	    => '_Head of Accounting and Tax_',
				'perihal' 	    => $data['keperluan'],
				'kode' 	        => $kodePb
			];

			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi 	= $this->md_pengguna->getById(107);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 1;
			$datanotifikasi['idsurat'] = $lastPbId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 107;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kodePb;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/PB/' . $lastPbId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();




			/** LOG */
			addLog('Pengajuan Pembiayaan Dinas', 'Pembiayaan Dinas Diajukan Dengan Kode ' . $kodePb);
			ajaxReturnDie('success', 'Pembiayaan Dinas Berhasil Diajukan');
		} else if ($param1 == "spp") {
			$this->md_surat_list->reset_increment("surat_permintaan_pembayaran");
			//$idSpp 		= $this->md_surat_list->getSppLastId();   Menyebabkan Kode tidak reset pertahun
			$idSpp 		= $this->md_surat_list->getSppKodeId();
			$ambilId 	= $idSpp->id;
			$ambilId 	= ($ambilId + 1); //dikurangin dengan id dari tabel surat_permintaan_pembayaran
			$panjangId 	= strlen($ambilId);

			if ($panjangId == 1) {
				$kodeSpp = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kodeSpp = "0" . $ambilId;
			} else {
				$kodeSpp = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kodeSpp = $kodeSpp . "/SPP/FAT/VYM/" . $bulan . "/" . $tahun;
			$data['kode']			= $kodeSpp;
			$data['id_kat_surat']	= 2;
			$data['id_pengaju']	    = sessPenggunaId();
			$data['rek_bank']    	= $this->input->post('bank', TRUE);
			$data['rek_norek']    	= $this->input->post('norek', TRUE);
			$data['rek_nama']    	= $this->input->post('nama', TRUE);
			$data['file_lampiran']	= $this->input->post('lampiran', TRUE);
			$data['kota_pengajuan']	= $this->input->post('kota_aju', TRUE);
			$data['kode_mata_uang']	= $this->input->post('mata_uang', TRUE);
			$data['tgl_pengajuan']	= date_db_format($this->input->post('tgl_aju', TRUE));
			$this->md_surat_list->addSurat('spp', $data);

			//menambah surat permintaan pembayaran (spp) baru ke surat-list
			$lastSppId = $this->md_surat_list->getSppLastId();
			$lastSppId = $lastSppId->id;
			$dataList['id_srt']			= $lastSppId;
			$dataList['id_kat_surat']	= 2;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah surat permintaan pembayaran (dspp)
			$this->md_surat_list->reset_increment("surat_permintaan_pembayaran_detail");
			$itung = $this->input->post('itung', TRUE);
			$dataDetailSpp['id_srt']		= $lastSppId;
			$dataDetailSpp['kode_detail']	= 1;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailSpp['keterangan']	= $this->input->post('keterangan[' . $x . ']', TRUE);
					$dataDetailSpp['tgl']			= date_db_format($this->input->post('tgl', TRUE));
					$dataDetailSpp['nominal']		= $this->input->post('nominal[' . $x . ']', TRUE);
					$this->md_surat_list->addSurat('dspp', $dataDetailSpp);
				}
			}

			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> 33,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Permintaan Pembayaran',
				'penerima' 	    => '_General Manager_',
				'perihal' 	    => '',
				'kode' 	        => $kodeSpp
			];

			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(33);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 2;
			$datanotifikasi['idsurat'] = $idSpp;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 33;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kodeSpp;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/spp/' . $idSpp . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Surat Permintaan Pembayaran', 'Surat Permintaan Pembayaran Diajukan Dengan Kode ' . $data['kode']);
			ajaxReturnDie('success', 'Permintaan Pembayaran Berhasil Diajukan');
		} else if ($param1 == "gc") {
			//menambah pengajuan gocorp (gc)
			$this->md_surat_list->reset_increment("surat_gojek_corp");
			//$idGc = $this->md_surat_list->getGcLastId();
			$idGc = $this->md_surat_list->getGcKodeId();
			$ambilId = $idGc->id;
			$ambilId = ($ambilId + 1); //dikurangin dari database tabel surat_gojek_gocorp
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kodeGc = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kodeGc = "0" . $ambilId;
			} else {
				$kodeGc = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kodeGc = $kodeGc . "/GC/FAT/VYM/" . $bulan . "/" . $tahun;
			$data['kode']			= $kodeGc;
			$data['id_kat_surat']   = 3;
			$data['id_pengaju']     = sessPenggunaId();
			$data['kota']          	= $this->input->post('kota', TRUE);
			$data['kota_pengajuan']	= $this->input->post('kota_aju', TRUE);
			$data['keperluan']      = $this->input->post('perihal', TRUE);
			$data['tgl_pengajuan']	= date_db_format($this->input->post('pengajuan', TRUE));
			$data['tgl_pergi']      = date_db_format($this->input->post('pergi', TRUE));
			$data['tgl_kembali']    = date_db_format($this->input->post('pulang', TRUE));
			$this->md_surat_list->addSurat('gc', $data);

			//menambah pengajuan gocorp (gc) baru ke surat-list
			$lastGcId = $this->md_surat_list->getGcLastId();
			$lastGcId = $lastGcId->id;
			$dataList['id_srt']			= $lastGcId;
			$dataList['id_kat_surat']	= 3;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan gocorp (dgc)
			$this->md_surat_list->reset_increment("surat_gojek_corp_detail");
			$itung = $this->input->post('itung', TRUE);
			$dataDetailGc['id_srt']			= $lastGcId;
			$dataDetailGc['kode_detail']	= 1;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailGc['keterangan']	= $this->input->post('keterangan[' . $x . ']', TRUE);
					$dataDetailGc['tanggal']	= date_db_format($this->input->post('tanggal[' . $x . ']', TRUE));
					$dataDetailGc['nominal']	= $this->input->post('nominal[' . $x . ']', TRUE);
					$this->md_surat_list->addSurat('dgc', $dataDetailGc);
				}
			}
			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> 777,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Pengajuan Limit Gojek Corporate',
				'penerima' 	    => '_Staff Accounting_',
				'perihal' 	    => $data['keperluan'],
				'kode' 	        => $data['kode']
			];
			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(777);
			$nope           = !empty($datapenggunanotifikasi) ? $datapenggunanotifikasi[0]->no_hp : '';
			$email          = !empty($datapenggunanotifikasi) ? $datapenggunanotifikasi[0]->email : '';

			$datanotifikasi['jenis'] = 3;
			$datanotifikasi['idsurat'] = $lastGcId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 777;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kodeGc;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/gc/' . $lastGcId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();


			/** LOG */
			addLog('Pengajuan Limit Grab', 'Limit Grab Diajukan Dengan Kode ' . $kodeGc);
			ajaxReturnDie('success', 'Limit Grab Berhasil Diajukan');
		} else if ($param1 == "pbok") {
			//menambah pengajuan PBOK
			$this->md_surat_list->reset_increment("surat_pbok");
			$idPbok = $this->md_surat_list->getPbokKodeId();
			$ambilId = $idPbok->id_pbok;
			$ambilId = ($ambilId + 1) + 1;
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kodePbok = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kodePbok = "0" . $ambilId;
			} else {
				$kodePbok = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kodePbok = $kodePbok . "/PBOK/FAT/VYM/" . $bulan . "/" . $tahun;
			$data['kode_pbok']			= $kodePbok;
			$data['id_kat_surat']       = 4;
			$data['id_pengguna']      	= sessPenggunaId();
			$data['alamat']  			= $this->input->post('alamat', TRUE);
			$kotaAju					= trim((string)$this->input->post('kota_aju', TRUE));
			$data['kota_aju']  			= $kotaAju !== '' ? $kotaAju : 'Pekanbaru';
			$data['bank']				= $this->input->post('bank', TRUE);
			$data['rekening']         	= $this->input->post('rekening', TRUE);
			$data['ats_nama']			= $this->input->post('ats_nama', TRUE);
			$data['lampiran']			= $this->input->post('lampiran', TRUE);
			$data1['trf_pajak']			= $this->input->post('trf_pajak', TRUE);
			$data1['nml_pajak']			= $this->input->post('nml_pajak', TRUE);
			$data1['pembayar_pajak']	= $this->input->post('pembayar_pajak', TRUE);
			$data['mata_uang']	= $this->input->post('mata_uang', TRUE) ?: '1';
			$idpbok 					= $this->input->post('id_pbok', TRUE);
			$data['tgl_pengajuan']		= date_db_format($this->input->post('tgl_pengajuan', TRUE));

			$this->md_surat_list->addSurat('pbok', $data);
			$this->md_surat_list->updateSuratPbok('pbok', $data1);

			//menambah pengajuan pembiayaan (pbok) baru ke surat-list
			$lastPbokId = $this->md_surat_list->getPbokLastId();
			$lastPbokId = $lastPbokId->id_pbok;
			$dataList['id_srt']			= $lastPbokId;
			$dataList['id_kat_surat']	= 4;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpbok)
			$this->md_surat_list->reset_increment("surat_pbok_detail");
			$itung = $this->input->post('itung', TRUE);
			$dataDetailPBOK['id_pbok']		= $lastPbokId;
			$dataDetailPBOK['kode_detail']	= 1;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailPBOK['keterangan']	= $this->input->post('keterangan[' . $x . ']', TRUE);
					$estRaw = str_replace(',', '.', (string)$this->input->post('estimasi[' . $x . ']', TRUE));
					$qtyRaw = str_replace(',', '.', (string)$this->input->post('qty[' . $x . ']', TRUE));
					$estVal = is_numeric($estRaw) ? round((float)$estRaw, 2) : 0;
					$qtyVal = is_numeric($qtyRaw) ? (float)$qtyRaw : 0;
					$dataDetailPBOK['estimasi']		= $estVal;
					$dataDetailPBOK['qty']			= $this->input->post('qty[' . $x . ']', TRUE);
					$dataDetailPBOK['total']		= round($estVal * $qtyVal, 2);
					$mata_uang_item					= $this->input->post('mata_uang_item[' . $x . ']', TRUE);
					$dataDetailPBOK['mata_uang']	= !empty($mata_uang_item) ? $mata_uang_item : $data['mata_uang'];

					$this->md_surat_list->addSurat('dpbok', $dataDetailPBOK);
				}
			}
			//send notif wa
			$dataWa = [
				'id'            => $lastPbokId,
				'link'          => 'surat/show/detail_surat/pbok/' . $lastPbokId . '/1',
				'idPenerima1' 	=> 107,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Pengajuan Biaya Operasional Kantor',
				'penerima' 	    => '_Head of Accounting and Tax_',
				'perihal' 	    => "",
				'kode' 	        => $kodePbok
			];
			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(107);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			//surat/show/detail_surat/pbok/700/1
			$datanotifikasi['jenis'] = 4;
			$datanotifikasi['idsurat'] = $lastPbokId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 107;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kodePbok;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/pbok/' . $lastPbokId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();


			/** LOG */
			addLog('Pengajuan PBOK', 'PBOK Diajukan Dengan Kode ' . $kodePbok);
			ajaxReturnDie('success', 'PBOK Berhasil Diajukan', TRUE);
		} else if ($param1 == "pkk") {
			//menambah pengajuan pembiayaan (pkk)
			$this->md_surat_list->reset_increment("surat_pkk");
			//$idPkk = $this->md_surat_list->getPkkLastId();
			$idPkk = $this->md_surat_list->getPkkKodeId();
			$ambilId = $idPkk->id_pkk;
			$ambilId = ($ambilId + 1); //dikurangin dengan id dari tabel surat_pkk
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kodePkk = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kodePkk = "0" . $ambilId;
			} else {
				$kodePkk = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			if (sessPenggunaId() == 81) {
				$id_pengaju = 54;
			} else {
				$id_pengaju = sessPenggunaId();
			}

			$kodePkk = $kodePkk . "/PKK/FAT/VYM/" . $bulan . "/" . $tahun;
			$data['kode_pkk']			= $kodePkk;
			$data['id_kat_surat']       = 5;
			$data['id_pengguna']      	= $id_pengaju;
			$data['nama_bank']  		= $this->input->post('nama_bank', TRUE);
			$data['no_rek']  			= $this->input->post('no_rek', TRUE);
			$data['ats_nama']			= $this->input->post('ats_nama', TRUE);
			$data['lampiran']         	= $this->input->post('lampiran', TRUE);
			$data['lampiran_finance']	= $this->input->post('lampiran_finance', TRUE);
			$data['keterangan_pengaju']	= $this->input->post('keterangan_pengaju', TRUE);
			$data['tgl_pengajuan']		= date_db_format($this->input->post('tgl_pengajuan', TRUE));
			$data['kota_aju']			= $this->input->post('kota_aju', TRUE);
			$data['type']				= $this->input->post('type', TRUE);

			$this->md_surat_list->addSurat('pkk', $data);

			//menambah pengajuan pembiayaan (pkk) baru ke surat-list
			$lastPkkId = $this->md_surat_list->getPkkLastId();
			$lastPkkId = $lastPkkId->id_pkk;
			$dataList['id_srt']			= $lastPkkId;
			$dataList['id_kat_surat']	= 5;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpkk)
			$this->md_surat_list->reset_increment("surat_pkk_detail");
			$itung = $this->input->post('itung', TRUE);
			$itung1 = $this->input->post('itung1', TRUE);
			$itung2 = $this->input->post('itung2', TRUE);
			// $itung1 = 2;		
			$dataDetailPKK['id_pkk']		= $lastPkkId;
			$dataDetailPKK['kode_detail']	= 1;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailPKK['tanggal']		= date_db_format($this->input->post('tanggal[' . $x . ']', TRUE));
					$dataDetailPKK['ket_detail']	= $this->input->post('ket_detail[' . $x . ']', TRUE);
					$dataDetailPKK['jenis_pengajuan']	= 1;
					$dataDetailPKK['nominal']		= $this->input->post('nominal[' . $x . ']', TRUE);
					$this->md_surat_list->addSurat('dpkk', $dataDetailPKK);
				}
			}
			if ($itung1 > 0) {
				for ($x1 = 1; $x1 < $itung1; $x1++) {
					$dataDetailPKK['tanggal']			= date_db_format($this->input->post('tanggal1[' . $x1 . ']', TRUE));
					$dataDetailPKK['ket_detail']		= $this->input->post('ket_detail1[' . $x1 . ']', TRUE);
					$dataDetailPKK['jenis_pengajuan']	= 2;
					$dataDetailPKK['nominal']			= $this->input->post('nominal1[' . $x1 . ']', TRUE);
					$this->md_surat_list->addSurat('dpkk', $dataDetailPKK);
				}
			}
			if ($itung2 > 0) {
				for ($x2 = 1; $x2 < $itung2; $x2++) {
					$dataDetailPKK['tanggal']			= date_db_format($this->input->post('tanggal2[' . $x2 . ']', TRUE));
					$dataDetailPKK['ket_detail']		= $this->input->post('ket_detail2[' . $x2 . ']', TRUE);
					$dataDetailPKK['jenis_pengajuan']	= 3;
					$dataDetailPKK['nominal']			= $this->input->post('nominal2[' . $x2 . ']', TRUE);
					$this->md_surat_list->addSurat('dpkk', $dataDetailPKK);
				}
			}

			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> 107,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Pengajuan Klaim Kas',
				'penerima' 	    => '_Head of Accounting and Tax_',
				'perihal' 	    => $data['keterangan_pengaju'],
				'kode' 	        => $kodePkk
			];
			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(107);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			//surat/show/detail_surat/pkk/700/1
			$datanotifikasi['jenis'] = 5;
			$datanotifikasi['idsurat'] = $lastPkkId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 107;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kodePkk;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/pkk/' . $lastPkkId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Klaim Kas', 'Klaim Kas Diajukan Dengan Kode ' . $kodePkk);
			ajaxReturnDie('success', 'Klaim Kas Berhasil Diajukan', TRUE);
		} else if ($param1 == "pkketoll") {
			//menambah pengajuan pembiayaan (pkk)
			$this->md_surat_list->reset_increment("surat_pkketoll");
			//$idPkk = $this->md_surat_list->getPkkEtollLastId();
			$idPkk = $this->md_surat_list->getPkkEtollKodeId();
			$ambilId = $idPkk->id_pkk;
			$ambilId = ($ambilId + 1);
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kodePkk = '00' . $ambilId;
			} else if ($panjangId == 2) {
				$kodePkk =  '0' . $ambilId;
			} else {
				$kodePkk = $ambilId;
			}


			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			if (sessPenggunaId() == 81) {
				$id_pengaju = 54;
			} else {
				$id_pengaju = sessPenggunaId();
			}

			$kodePkk = $kodePkk . "/PKE/FAT/VYM/" . $bulan . "/" . $tahun;
			$data['kode_pkk']			= $kodePkk;
			$data['id_kat_surat']       = 20;
			$data['id_pengguna']      	= $id_pengaju;
			$data['nama_bank']  		= $this->input->post('nama_bank', TRUE);
			$data['no_rek']  			= $this->input->post('no_rek', TRUE);
			$data['ats_nama']			= $this->input->post('ats_nama', TRUE);
			$data['lampiran']         	= $this->input->post('lampiran', TRUE);
			$data['lampiran_finance']	= $this->input->post('lampiran_finance', TRUE);
			$data['keterangan_pengaju']	= $this->input->post('keterangan_pengaju', TRUE);
			$data['tgl_pengajuan']		= date_db_format($this->input->post('tgl_pengajuan', TRUE));
			$data['kota_aju']			= $this->input->post('kota_aju', TRUE);
			$data['type']				= $this->input->post('type', TRUE);

			$this->md_surat_list->addSurat('pkketoll', $data);

			//menambah pengajuan pembiayaan (pkk) baru ke surat-list
			$lastPkkId = $this->md_surat_list->getPkkEtollLastId();
			$lastPkkId = $lastPkkId->id_pkk;
			$dataList['id_srt']			= $lastPkkId;
			$dataList['id_kat_surat']	= 20;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpkk)
			$this->md_surat_list->reset_increment("surat_pkketoll_detail");
			$itung = $this->input->post('itung', TRUE);
			$itung1 = $this->input->post('itung1', TRUE);
			$itung2 = $this->input->post('itung2', TRUE);
			// $itung1 = 2;		
			$dataDetailPKK['id_pkk']		= $lastPkkId;
			$dataDetailPKK['kode_detail']	= 1;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailPKK['tanggal']		= date_db_format($this->input->post('tanggal[' . $x . ']', TRUE));
					$dataDetailPKK['nokartu']	= $this->input->post('nokartu[' . $x . ']', TRUE);
					$dataDetailPKK['ket_detail']	= $this->input->post('ket_detail[' . $x . ']', TRUE);
					$dataDetailPKK['jenis_pengajuan']	= 1;
					$dataDetailPKK['nominal']		= $this->input->post('nominal[' . $x . ']', TRUE);
					$this->md_surat_list->addSurat('dpkketoll', $dataDetailPKK);
				}
			}
			if ($itung1 > 0) {
				for ($x1 = 1; $x1 < $itung1; $x1++) {
					$dataDetailPKK['tanggal']			= date_db_format($this->input->post('tanggal1[' . $x1 . ']', TRUE));
					$dataDetailPKK['nokartu']		= $this->input->post('nokartu1[' . $x1 . ']', TRUE);
					$dataDetailPKK['ket_detail']		= $this->input->post('ket_detail1[' . $x1 . ']', TRUE);
					$dataDetailPKK['jenis_pengajuan']	= 2;
					$dataDetailPKK['nominal']			= $this->input->post('nominal1[' . $x1 . ']', TRUE);
					$this->md_surat_list->addSurat('dpkketoll', $dataDetailPKK);
				}
			}
			if ($itung2 > 0) {
				for ($x2 = 1; $x2 < $itung2; $x2++) {
					$dataDetailPKK['tanggal']			= date_db_format($this->input->post('tanggal2[' . $x2 . ']', TRUE));
					$dataDetailPKK['nokartu']		= $this->input->post('nokartu2[' . $x1 . ']', TRUE);
					$dataDetailPKK['ket_detail']		= $this->input->post('ket_detail2[' . $x2 . ']', TRUE);
					$dataDetailPKK['jenis_pengajuan']	= 3;
					$dataDetailPKK['nominal']			= $this->input->post('nominal2[' . $x2 . ']', TRUE);
					$this->md_surat_list->addSurat('dpkketoll', $dataDetailPKK);
				}
			}

			//send notif wa cek cek
			$dataWa = [
				'idPenerima1' 	=> 107,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Pengajuan Klaim Kas E-Toll',
				'penerima' 	    => '_Head of Accounting and Tax_',
				'perihal' 	    => $data['keterangan_pengaju'],
				'kode' 	        => $kodePkk
			];
			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(107);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			//surat/show/detail_surat/pkk/700/1
			$datanotifikasi['jenis'] = 19;
			$datanotifikasi['idsurat'] = $lastPkkId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 107;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kodePkk;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/pkketoll/' . $lastPkkId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Klaim Kas E-Toll', 'Klaim Kas E-Toll Diajukan Dengan Kode ' . $kodePkk);

			ajaxReturnDie('success', 'Klaim Kas E-Toll Berhasil Diajukan', TRUE);
		} else if ($param1 == "kg") {
			//menambah kunjungan gudang (kg)
			$this->md_surat_list->reset_increment("surat_kunjungan_gudang");
			//$id = $this->md_surat_list->getKgLastId();
			$id = $this->md_surat_list->getKgKodeId();
			$ambilId = $id->id;
			$ambilId = ($ambilId + 1); //dikurangin dengan id dari tabel surat_kunjungan_gudang
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kode = $kode . "/KG/HRGA/PT.VYM/" . $bulan . "/" . $tahun;
			$data['kode']			= $kode;
			$data['id_kat_surat']   = 6;
			$data['id_pengguna']    = sessPenggunaId();
			$data['perihal']  		= $this->input->post('perihal', TRUE);
			$data['tgl_dinas']		= date_db_format($this->input->post('tgl_dinas', TRUE));
			$data['lampiran']		= $this->input->post('lampiran', TRUE);

			$this->md_surat_list->addSurat('kg', $data);

			//menambah pengajuan pembiayaan (pbok) baru ke surat-list
			$lastKgId = $this->md_surat_list->getKgLastId();
			$lastKgId = $lastKgId->id;
			$dataList['id_srt']			= $lastKgId;
			$dataList['id_kat_surat']	= 6;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> GA_USER_ID,
				'idPenerima2' 	=> "",
				'namaSurat' 	=> 'Surat Kunjungan Gudang',
				'penerima' 	    => '_General Affair_',
				'perihal' 	    => $data['perihal'],
				'kode' 	        => $data['kode']
			];
			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(GA_USER_ID);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;


			$datanotifikasi['jenis'] = 6;
			$datanotifikasi['idsurat'] = $lastKgId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = GA_USER_ID;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kode;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/kg/' . $lastKgId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Kunjungan Gudang', 'Kunjungan Gudang Diajukan Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Kunjungan Gudang Berhasil Diajukan', TRUE);
		} else if ($param1 == "ppa") {
			//menambah ppa
			$this->md_surat_list->reset_increment("surat_ppa");
			//$idppa = $this->md_surat_list->getPpaLastId();
			$idppa = $this->md_surat_list->getPpaKodeId();
			$ambilId = $idppa->id_ppa;
			$ambilId = ($ambilId + 1);
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kodePPA = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kodePPA = "0" . $ambilId;
			} else {
				$kodePPA = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kodePPA = $kodePPA . "/PPPA/FAT/VYM/" . $bulan . "/" . $tahun;
			$data['kode_ppa']			= $kodePPA;
			$data['id_kat_surat']       = 7;
			$data['id_pengguna']      	= sessPenggunaId();
			$data['alamat']  			= $this->input->post('alamat', TRUE);
			$kotaAju					= trim((string)$this->input->post('kota_aju', TRUE));
			$data['kota_aju']  			= $kotaAju !== '' ? $kotaAju : 'Pekanbaru';
			$data['bank']				= $this->input->post('bank', TRUE);
			$data['rekening']         	= $this->input->post('rekening', TRUE);
			$data['ats_nama']			= $this->input->post('ats_nama', TRUE);
			$data['lampiran']			= $this->input->post('lampiran', TRUE);
			$data1['trf_pajak']			= $this->input->post('trf_pajak', TRUE);
			$data1['nml_pajak']			= $this->input->post('nml_pajak', TRUE);
			$data1['pembayar_pajak']	= $this->input->post('pembayar_pajak', TRUE);
			$idpbok 					= $this->input->post('id_pbok', TRUE);
			$data['tgl_pengajuan']		= date_db_format($this->input->post('tgl_pengajuan', TRUE));

			$this->md_surat_list->addSurat('ppa', $data);
			$this->md_surat_list->updateSuratPbok('ppa', $data1);

			//menambah pengajuan pembiayaan (pbok) baru ke surat-list
			$lastPpaId = $this->md_surat_list->getPpaLastId();
			$lastPpaId = $lastPpaId->id_ppa;
			$dataList['id_srt']			= $lastPpaId;
			$dataList['id_kat_surat']	= 7;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpbok)
			$this->md_surat_list->reset_increment("surat_ppa_detail");
			$itung = $this->input->post('itung', TRUE);
			$dataDetailPPA['id_ppa']		= $lastPpaId;
			$dataDetailPPA['kode_detail']	= 1;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailPPA['keterangan']	= $this->input->post('keterangan[' . $x . ']', TRUE);
					$dataDetailPPA['estimasi']		= $this->input->post('estimasi[' . $x . ']', TRUE);
					$dataDetailPPA['qty']			= $this->input->post('qty[' . $x . ']', TRUE);
					$dataDetailPPA['total']		= $this->input->post('total[' . $x . ']', TRUE);

					$this->md_surat_list->addSurat('dppa', $dataDetailPPA);
				}
			}
			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> 106,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Pengajuan Pembelian dan Pemeliharaan Aset',
				'penerima' 	    => '_Head of Accounting and Tax_',
				'perihal' 	    => "",
				'kode' 	        => $kodePPA
			];
			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(107);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 7;
			$datanotifikasi['idsurat'] = $lastPpaId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 107;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kodePPA;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/ppa/' . $lastPpaId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Pembelian dan Pemeliharaan Aset', 'Pengajuan Pembelian dan Pemeliharaan Aset Dengan Kode ' . $kodePPA);
			ajaxReturnDie('success', 'PPA Berhasil Diajukan', TRUE);
		} else if ($param1 == "approval") {
			//menambah pengajuan pembiayaan (approval)
			$this->md_surat_list->reset_increment("surat_approval");
			$idapproval = $this->md_surat_list->getApprovalKodeId();
			$ambilId = $idapproval->id_approval;
			// var_dump($ambilId);
			// die;
			$ambilId = ($ambilId + 1);
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();
			// var_dump($bulan);
			// die;

			$kode = $kode . "/AHK/FAT/VYM/" . $bulan . "/" . $tahun;
			$data['kode']	= $kode;
			$data['id_kat_surat']   = 8;
			$data['id_pengguna']    = sessPenggunaId();
			$data['tgl']			= date_db_format($this->input->post('tgl', TRUE));
			$data['nama']			= $this->input->post('nama', TRUE);
			$data['nama_customer']	= $this->input->post('nama_customer', TRUE);
			$data['notifikasi']			= $this->input->post('notifikasi', TRUE);
			$data['detail_order']	= $this->input->post('detail_order', TRUE);
			$data['pajak']			= $this->input->post('pajak', TRUE);

			$lainnya = $this->input->post('payment', TRUE);
			if ($lainnya == "1") {
				// Jika opsi "Lainnya" dipilih, ambil nilai dari input teks "lainnyaInput"
				$data['sistem_pembayaran'] = $this->input->post('lainnyaInput', TRUE);
			} else {
				// Jika opsi selain "Lainnya" dipilih, ambil nilai dari dropdown "payment"
				$data['sistem_pembayaran'] = $lainnya;
			}

			$data['cicilan']          	= $this->input->post('cicilan', TRUE);
			$lainnyaOngkir = $this->input->post('ongkir', TRUE);
			if ($lainnyaOngkir == "1") {
				// Jika opsi "Lainnya" dipilih, ambil nilai dari input teks "lainnyaInput"
				$data['ongkir'] = $this->input->post('lainnyaOngkir', TRUE);
			} else {
				// Jika opsi selain "Lainnya" dipilih, ambil nilai dari dropdown "payment"
				$data['ongkir'] = $lainnyaOngkir;
			}

			$this->md_surat_list->addSurat('approval', $data);
			// $this->md_surat_list->updateSuratPkk('dpkk', $data1);

			//menambah pengajuan pembiayaan (pkk) baru ke surat-list
			$lastApprovalId 			= $this->md_surat_list->getApprovalLastId();
			$lastApprovalId 			= $lastApprovalId->id_approval;
			$dataList['id_srt']			= $lastApprovalId;
			$dataList['id_kat_surat']	= 8;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpkk)
			$this->md_surat_list->reset_increment("surat_approval_detail");
			$itung = $this->input->post('itung', TRUE);
			$itung1 = $this->input->post('itung1', TRUE);
			// $itung2 = $this->input->post('itung2', TRUE);
			// $itung1 = 2;	

			// var_dump($this->input->post('itung', TRUE));
			// die;


			$dataDetailAPPROVAL['id_approval']		= $lastApprovalId;
			$dataDetailAPPROVAL['kode_detail']	= 1;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailAPPROVAL['nama_barang']			= $this->input->post('nama_barang[' . $x . ']', TRUE);
					$dataDetailAPPROVAL['acuan_hrg']			= $this->input->post('acuan_hrg[' . $x . ']', TRUE);
					$dataDetailAPPROVAL['hrg_ditawarkan']		= $this->input->post('hrg_ditawarkan[' . $x . ']', TRUE);
					$dataDetailAPPROVAL['approvall']			= $this->input->post('approvall[' . $x . ']', TRUE);
					$this->md_surat_list->addSurat('dapproval', $dataDetailAPPROVAL);
					// var_dump('dpkk', $dataDetailPKK);
					// die;
				}
			}

			//APPROVAL NOTIFIKASI
			if ($data['notifikasi'] == 1) {

				//send notif wa ke Admin Visilab
				$dataWa = [
					'idPenerima1' 	=> 754,
					'idPenerima2' 	=> '',
					'namaSurat' 	=> 'Surat Approval',
					'penerima' 	    => '_Admin Visilab_',
					'perihal' 	    => "",
					'link' 	    	=> $dataDetailAPPROVAL['id_approval'],
					'kode' 	        => $data['kode']
				];

				$this->notifWaApproval(1, $dataWa);

				//send notif wa Ke GM
				$dataWa = [
					'idPenerima1' 	=> 33,
					'idPenerima2' 	=> '',
					'namaSurat' 	=> 'Surat Approval',
					'penerima' 	    => '_General Manager_',
					'perihal' 	    => "",
					'link' 	        => 'surat/show/detail_surat/approval/' . $lastApprovalId . '/1',
					'kode' 	        => $data['kode']
				];

				$this->notifWaAddSurat(1, $dataWa);
			} else {

				//send notif wa
				$dataWa = [
					'idPenerima1' 	=> 33,
					'idPenerima2' 	=> '',
					'namaSurat' 	=> 'Surat Approval',
					'penerima' 	    => '_General Manager_',
					'perihal' 	    => "",
					'link' 	        => 'surat/show/detail_surat/approval/' . $lastApprovalId . '/1',
					'kode' 	        => $data['kode']
				];

				$this->notifWaAddSurat(1, $dataWa);
			}

			$datapenggunanotifikasi = $this->md_pengguna->getById(107);
			$datapenggunanotifikasi = $this->md_pengguna->getById(72);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 8;
			$datanotifikasi['idsurat'] = $lastApprovalId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 107;
			$datanotifikasi['id_pengguna'] = 72;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kode;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/approval/' . $lastApprovalId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Approval Harga', 'Approval Harga Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Approval Harga Berhasil Diajukan', false);
		} else if ($param1 == "pd") {
			//menambah pengajuan pembiayaan (pd)
			$this->md_surat_list->reset_increment("surat_pd");
			$idPd = $this->md_surat_list->getPdKodeId();
			$ambilId = $idPd->id_pd;
			$ambilId = $ambilId + 1;
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();


			$kode = $kode . "/PRA/HRGA/VYM/" . $bulan . "/" . $tahun;
			$data['kode']			    = $kode;
			$data['id_kat_surat']       = 9;
			$data['id_pengguna']        = sessPenggunaId();
			$data['wilayah_dinas']      = $this->input->post('wilayah_dinas', TRUE);
			//$data['lama_dinas']  	    = $this->input->post('lama_dinas', TRUE);
			$data['transportasi']  	    = $this->input->post('transportasi', TRUE);
			$data['jenis_kendaraan']  	= $this->input->post('jenis_kendaraan', TRUE);
			$data['no_polisi']  	    = $this->input->post('no_polisi', TRUE);
			$data['lampiran']  	        = $this->input->post('lampiran', TRUE);
			$data['kota_aju']		    = $this->input->post('kota_aju', TRUE);
			$data['tgl_pengajuan']	    = date_db_format($this->input->post('tgl_pengajuan', TRUE));
			$idpd 				    	= $this->input->post('id_pd', TRUE);

			$data['mulai']	  			= date_db_format($this->input->post('mulai', TRUE));
			$data['akhir']			    = date_db_format($this->input->post('akhir', TRUE));
			$data['tujuan']  		    = $this->input->post('tujuan', TRUE);
			// Mengambil input tanggal dari POST request
			$pergi = date_db_format($this->input->post('mulai', TRUE));
			$pulang = date_db_format($this->input->post('akhir', TRUE));

			// Mengubah format tanggal menjadi d-m-Y
			$pergi1 = date('d-m-Y', strtotime($pergi));
			$pulang1 = date('d-m-Y', strtotime($pulang));

			// Membuat objek DateTime dari tanggal dengan format d-m-Y
			$mulai = date_create_from_format('d-m-Y', $pergi1);
			$akhir = date_create_from_format('d-m-Y', $pulang1);

			// Menghitung selisih antara dua objek DateTime
			$lama_hari = date_diff($mulai, $akhir);

			$jumlah_hari = $lama_hari->days + 1;

			// Menyimpan hasil selisih dalam format yang diinginkan
			$data['lama_dinas'] = $jumlah_hari . ' Hari';

			$this->md_surat_list->addSurat('pd', $data);

			//menambah pengajuan pembiayaan (pbok) baru ke surat-list
			$lastPdId = $this->md_surat_list->getPdLastId();
			$lastPdId = $lastPdId->id_pd;
			$dataList['id_srt']			= $lastPdId;
			$dataList['id_kat_surat']	= 9;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpd)
			$this->md_surat_list->reset_increment("surat_pd_detail");
			$itung = $this->input->post('itung', TRUE);
			// var_dump($this->input->post('itung', TRUE));
			// die;	
			$dataDetailPD['id_pd']		= $lastPdId;
			$dataDetailPD['kode_detail']	= 1;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailPD['nama_customer']	= $this->input->post('nama_customer[' . $x . ']', TRUE);
					$dataDetailPD['hari']			= $this->input->post('hari[' . $x . ']', TRUE);
					$dataDetailPD['tgl']			= date_db_format($this->input->post('tgl[' . $x . ']', TRUE));
					$dataDetailPD['tujuan_dinas']	= $this->input->post('tujuan_dinas[' . $x . ']', TRUE);
					$dataDetailPD['kota']			= $this->input->post('kota[' . $x . ']', TRUE);
					$dataDetailPD['pic']			= $this->input->post('pic[' . $x . ']', TRUE);

					$this->md_surat_list->addSurat('dpd', $dataDetailPD);
				}
			}

			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> 771,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Permintaan Dinas',
				'penerima' 	    => '_General  Affair_',
				'perihal' 	    => "",
				'link' 	        => 'surat/show/detail_surat/pd/' . $lastPdId . '/1',
				'kode' 	        => $data['kode']
			];

			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(771, 714);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 9;
			$datanotifikasi['idsurat'] = $lastPdId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 771;
			$datanotifikasi['id_pengguna'] = 714;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kode;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/pd/' . $lastPdId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Permintaan Dinas', 'Permintaan Dinas Diajukan Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Permintaan Dinas Berhasil Diajukan', TRUE);
		} else if ($param1 == "sd_marketing_auto") {
			//Fungsi untuk membuat Surat Dinas Marketing Secara Auto
			//menambah pengajuan Surat Dinas
			$this->md_surat_list->reset_increment("surat_pd_dinas");
			$idPd = $this->md_surat_list->getPDDKodeId();
			$ambilId = $idPd->id;
			$ambilId = $ambilId + 1;
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			//KODE SURAT DINAS MARKETING
			$kode = $kode . "/SPD/MKT/VYM/" . $bulan . "/" . $tahun;
			$data['kode']			    = $kode;

			//$id_pb 			= decrypt($this->input->post('id_pb'));

			$data_sd	 	=	$this->md_surat_list->getPdById($param2);
			$pengaju		=	$data_sd[0]->idPengaju;
			$ambilDataPengaju 	= $this->md_pengguna->getById($pengaju);




			$data['id_kat_surat']       = 10;
			$data['id_pengguna']      	= sessPenggunaId();
			$data['perihal']  			= $data_sd[0]->tujuan;
			$data['tgl_dinas']			= $data_sd[0]->mulai;
			$data['tgl_dinas_akhir']	= $data_sd[0]->akhir;
			$data['tgl_pengajuan']		= $data_sd[0]->tgl_pengajuan;
			$data['lampiran']			= $data_sd[0]->lampiran;
			$data['lampiran_2']			= 'https://office.visiyosindo.id/surat/print_page/pd/' . $param2;
			$data['lokasi_dinas']		= $data_sd[0]->wilayah_dinas;
			$data['nama_karyawan']		= $ambilDataPengaju[0]->nama;
			$data['jabatan_karyawan']	= $ambilDataPengaju[0]->jabatan;
			$data['nik_karyawan']		= $ambilDataPengaju[0]->nik;

			$this->md_surat_list->addSurat('sd', $data);


			//Update untuk info Surat Dinas Berhasil Dibuat
			$lastGcId = $this->md_surat_list->getLastCodeDinas();
			$lastGcId = $lastGcId->id;
			$datasudin['id_surat_dinas']		= $lastGcId;
			$this->md_surat_list->update_pd($param2, $datasudin);

			//menambah pengajuan Surat Dinas ke surat-list
			$lastSdId = $this->md_surat_list->getSdLastId();
			$lastSdId = $lastSdId->id;
			$dataList['id_srt']			= $lastSdId;
			$dataList['id_kat_surat']	= 10;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);


			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> "33",
				'idPenerima2' 	=> "",
				'namaSurat' 	=> 'Surat Dinas',
				'penerima' 	    => '_General Manager_',
				'perihal' 	    => $data['perihal'],
				'kode' 	        => $data['kode']
			];
			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(33);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 10;
			$datanotifikasi['idsurat'] = $lastSdId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 33;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kode;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/sd/' . $lastSdId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Surat Dinas', 'Surat Dinas Diajukan Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Surat Dinas Berhasil Diajukan', TRUE);
		} else if ($param1 == "sd_teknisi_auto") {
			//Fungsi untuk membuat Surat Dinas Teknisi Secara Auto
			//menambah pengajuan Surat Dinas
			$this->md_surat_list->reset_increment("surat_pd_dinas");
			$idPd = $this->md_surat_list->getPDDKodeId();
			$ambilId = $idPd->id;
			$ambilId = $ambilId + 1;
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			//KODE SURAT DINAS Teknisi
			$kode = $kode . "/SPD/TKN/VYM/" . $bulan . "/" . $tahun;
			$data['kode']			    = $kode;

			$data_sd	 	=	$this->md_surat_list->getPdtById($param2);
			$pengaju		=	$data_sd[0]->idPengaju;
			$ambilDataPengaju 	= $this->md_pengguna->getById($pengaju);


			$data['id_kat_surat']       = 10;
			$data['id_pengguna']      	= sessPenggunaId();
			$data['perihal']  			= $data_sd[0]->tujuan;
			$data['tgl_dinas']			= $data_sd[0]->mulai;
			$data['tgl_dinas_akhir']	= $data_sd[0]->akhir;
			$data['tgl_pengajuan']		= $data_sd[0]->tgl_pengajuan;
			$data['lampiran']			= $data_sd[0]->lampiran;
			$data['lampiran_2']			= 'https://office.visiyosindo.id/surat/print_page/pd_teknisi/' . $param2;
			$data['lokasi_dinas']		= $data_sd[0]->wilayah_dinas;
			$data['nama_karyawan']		= $ambilDataPengaju[0]->nama;
			$data['jabatan_karyawan']	= $ambilDataPengaju[0]->jabatan;
			$data['nik_karyawan']		= $ambilDataPengaju[0]->nik;

			$this->md_surat_list->addSurat('sd', $data);


			//Update untuk info Surat Dinas Berhasil Dibuat
			$lastGcId = $this->md_surat_list->getLastCodeDinas();
			$lastGcId = $lastGcId->id;
			$datasudin['id_surat_dinas']		= $lastGcId;
			$this->md_surat_list->updatesuratdinasteknisi($param2, $datasudin);

			//menambah pengajuan Surat Dinas ke surat-list
			$lastSdId = $this->md_surat_list->getSdLastId();
			$lastSdId = $lastSdId->id;
			$dataList['id_srt']			= $lastSdId;
			$dataList['id_kat_surat']	= 10;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);


			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> "33",
				'idPenerima2' 	=> "",
				'namaSurat' 	=> 'Surat Dinas',
				'penerima' 	    => '_General Manager_',
				'perihal' 	    => $data['perihal'],
				'kode' 	        => $data['kode']
			];
			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(33);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 10;
			$datanotifikasi['idsurat'] = $lastSdId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 33;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kode;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/sd/' . $lastSdId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Surat Dinas', 'Surat Dinas Diajukan Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Surat Dinas Berhasil Diajukan', TRUE);
		} else if ($param1 == "sd_karyawan_auto") {
			//Fungsi untuk membuat Surat Dinas karyawan Secara Auto
			//menambah pengajuan Surat Dinas
			$this->md_surat_list->reset_increment("surat_pd_dinas");
			$idPd = $this->md_surat_list->getPDDKodeId();
			$ambilId = $idPd->id;
			$ambilId = $ambilId + 1;
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			//KODE SURAT DINAS karyawan
			$kode = $kode . "/SPD/KRY/VYM/" . $bulan . "/" . $tahun;
			$data['kode']			    = $kode;

			$data_sd	 	=	$this->md_surat_list->getPdKaryawanById($param2);
			$pengaju		=	$data_sd[0]->idPengaju;
			$ambilDataPengaju 	= $this->md_pengguna->getById($pengaju);


			$data['id_kat_surat']       = 10;
			$data['id_pengguna']      	= sessPenggunaId();
			$data['perihal']  			= $data_sd[0]->tujuan;
			$data['tgl_dinas']			= $data_sd[0]->mulai;
			$data['tgl_dinas_akhir']	= $data_sd[0]->akhir;
			$data['tgl_pengajuan']		= $data_sd[0]->tgl_pengajuan;
			$data['lampiran']			= $data_sd[0]->lampiran;
			$data['lampiran_2']			= 'https://office.visiyosindo.id/surat/print_page/pd_karyawan/' . $param2;
			$data['lokasi_dinas']		= $data_sd[0]->wilayah_dinas;
			$data['nama_karyawan']		= $ambilDataPengaju[0]->nama;
			$data['jabatan_karyawan']	= $ambilDataPengaju[0]->jabatan;
			$data['nik_karyawan']		= $ambilDataPengaju[0]->nik;

			$this->md_surat_list->addSurat('sd', $data);


			//Update untuk info Surat Dinas Berhasil Dibuat
			$lastGcId = $this->md_surat_list->getLastCodeDinas();
			$lastGcId = $lastGcId->id;
			$datasudin['id_surat_dinas']		= $lastGcId;
			$this->md_surat_list->update_pd($param2, $datasudin);

			//menambah pengajuan Surat Dinas ke surat-list
			$lastSdId = $this->md_surat_list->getSdLastId();
			$lastSdId = $lastSdId->id;
			$dataList['id_srt']			= $lastSdId;
			$dataList['id_kat_surat']	= 10;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);


			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> "33",
				'idPenerima2' 	=> "",
				'namaSurat' 	=> 'Surat Dinas',
				'penerima' 	    => '_General Manager_',
				'perihal' 	    => $data['perihal'],
				'link' 	        => 'surat/show/detail_surat/sd/' . $lastSdId . '/1',
				'kode' 	        => $data['kode']
			];
			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(33);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 10;
			$datanotifikasi['idsurat'] = $lastSdId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 33;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kode;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/sd/' . $lastSdId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Surat Dinas', 'Surat Dinas Diajukan Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Surat Dinas Berhasil Diajukan', TRUE);
		} else if ($param1 == "sd") {
			//menambah pengajuan pembiayaan (pb)
			$this->md_surat_list->reset_increment("surat_pd_dinas");
			//$id = $this->md_surat_list->getSdLastId();
			$id = $this->md_surat_list->getSdKodeId();
			// var_dump($this->md_surat_list->getSdLastId());
			// die;
			$ambilId = $id->id;
			$ambilId = $ambilId + 1;
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			//$kode = $kode."/SPD/HRGA/VYM/".$bulan."/".$tahun;
			$data['kode']				= $this->input->post('kode', TRUE);
			$data['id_kat_surat']       = 10;
			$data['id_pengguna']      	= sessPenggunaId();
			$data['perihal']  			= $this->input->post('perihal', TRUE);
			$data['tgl_dinas']			= date_db_format($this->input->post('tgl_dinas', TRUE));
			$data['tgl_dinas_akhir']	= date_db_format($this->input->post('tgl_dinas_akhir', TRUE));
			$data['tgl_pengajuan']		= date_db_format($this->input->post('tgl_pengajuan', TRUE));
			$data['lampiran']			= $this->input->post('lampiran', TRUE);
			$data['laporan']			= $this->input->post('laporan', TRUE);
			$data['lokasi_dinas']		= $this->input->post('lokasi_dinas', TRUE);
			$data['nama_karyawan']		= $this->input->post('nama_karyawan', TRUE);
			$data['jabatan_karyawan']	= $this->input->post('jabatan_karyawan', TRUE);
			$data['nik_karyawan']		= $this->input->post('nik_karyawan', TRUE);

			// var_dump('data tarif pajak'.$data1);
			// die;

			$this->md_surat_list->addSurat('sd', $data);
			// $this->md_surat_list->updateSuratPbok('pbok', $data1);

			//menambah pengajuan pembiayaan (pbok) baru ke surat-list
			$lastSdId = $this->md_surat_list->getSdLastId();
			$lastSdId = $lastSdId->id;
			$dataList['id_srt']			= $lastSdId;
			$dataList['id_kat_surat']	= 10;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpbok)
			// $this->md_surat_list->reset_increment("surat_pbok_detail");
			// $itung = $this->input->post('itung', TRUE);		
			// $dataDetailPBOK['id_pbok']		= $lastPbokId;
			// $dataDetailPBOK['kode_detail']	= 1;
			// if($itung > 0){
			// 	for($x=1;$x<$itung;$x++){
			// 		$dataDetailPBOK['keterangan']	= $this->input->post('keterangan['.$x.']', TRUE);
			// 		$dataDetailPBOK['estimasi']		= $this->input->post('estimasi['.$x.']', TRUE);
			// 		$dataDetailPBOK['qty']			= $this->input->post('qty['.$x.']', TRUE);
			// 		$dataDetailPBOK['total']		= $this->input->post('total['.$x.']', TRUE);

			// 		$this->md_surat_list->addSurat('dpbok', $dataDetailPBOK);
			// 	}
			// }
			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> "33",
				'idPenerima2' 	=> "",
				'namaSurat' 	=> 'Surat Dinas',
				'penerima' 	    => '_General Manager_',
				'perihal' 	    => $data['perihal'],
				'link' 	        => 'surat/show/detail_surat/sd/' . $lastSdId . '/1',
				'kode' 	        => $data['kode']
			];
			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(33);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 10;
			$datanotifikasi['idsurat'] = $lastSdId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 33;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kode;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/sd/' . $lastSdId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Surat Dinas', 'Surat Dinas Diajukan Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Surat Dinas Berhasil Diajukan', TRUE);
		} else if ($param1 == "pd_teknisi") {
			//menambah pengajuan perjalanan dinas teknisi (pd)
			$this->md_surat_list->reset_increment("surat_pdt");
			$ambilidpengguna = sessPenggunaId();
			//$idPd = $this->md_surat_list->getPdtLastId();
			$idPd = $this->md_surat_list->getPdtKodeId();
			$ambilId = $idPd->id_pd;
			$ambilId = ($ambilId + 1);
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kode = $kode + 1 . "/PRA/HRGA/VYM/" . $bulan . "/" . $tahun;
			$data['kode'] = $kode;
			$data['id_pengguna'] = $ambilidpengguna;
			$data['id_kat_surat'] = 11;
			$data['tgl_pengajuan'] = date_db_format($this->input->post('tgl_pengajuan', TRUE));
			$data['kota_aju'] = $this->input->post('kota_aju', TRUE);
			$data['wilayah_dinas'] = $this->input->post('wilayah_dinas', TRUE);
			//$data['lama_dinas'] = $this->input->post('lama_dinas', TRUE);
			$data['transportasi'] = $this->input->post('transportasi', TRUE);
			$data['jenis_kendaraan'] = $this->input->post('jenis_kendaraan', TRUE);
			$data['no_polisi'] = $this->input->post('no_polisi', TRUE);
			$data['lampiran'] = $this->input->post('lampiran', TRUE);
			$data['kota_aju'] = $this->input->post('kota_aju', TRUE);
			$data['tgl_pengajuan'] = date_db_format($this->input->post('tgl_pengajuan', TRUE));
			$idpd = $this->input->post('id_pd', TRUE);

			$data['mulai']	  			= date_db_format($this->input->post('mulai', TRUE));
			$data['akhir']			    = date_db_format($this->input->post('akhir', TRUE));
			$data['tujuan']  		    = $this->input->post('tujuan', TRUE);
			// Mengambil input tanggal dari POST request
			$pergi = date_db_format($this->input->post('mulai', TRUE));
			$pulang = date_db_format($this->input->post('akhir', TRUE));


			// Mengubah format tanggal menjadi d-m-Y
			$pergi1 = date('d-m-Y', strtotime($pergi));
			$pulang1 = date('d-m-Y', strtotime($pulang));

			// Membuat objek DateTime dari tanggal dengan format d-m-Y
			$mulai = date_create_from_format('d-m-Y', $pergi1);
			$akhir = date_create_from_format('d-m-Y', $pulang1);

			// Menghitung selisih antara dua objek DateTime
			$lama_hari = date_diff($mulai, $akhir);

			$jumlah_hari = $lama_hari->days + 1;

			// Menyimpan hasil selisih dalam format yang diinginkan
			$data['lama_dinas'] = $jumlah_hari . ' Hari';
			$this->md_surat_list->addSurat('pd_teknisi', $data);

			//menambah pengajuan perjalanan dinas (pd) baru ke surat-list
			$lastPdId = $this->md_surat_list->getPdtLastId();
			$lastPdId = $lastPdId->id_pd;
			$dataList['id_srt']			= $lastPdId;
			$dataList['id_kat_surat']	= 11;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan perjalanan dinas (pd)
			$this->md_surat_list->reset_increment("surat_pdt_detail");
			$itung = $this->input->post('itung', TRUE);
			//$itung1 = $this->input->post('itung1', TRUE);
			// $itung2 = $this->input->post('itung2', TRUE);
			// $itung1 = 2;	

			// var_dump($this->input->post('itung', TRUE));
			// die;


			$dataDetailPd['id_pd']		= $lastPdId;
			$dataDetailPd['kode_detail']	=   1;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailPd['hari']				= $this->input->post('hari[' . $x . ']', TRUE);
					$dataDetailPd['tgl']			    = date_db_format($this->input->post('tgl[' . $x . ']', TRUE));
					$dataDetailPd['nama_customer']		= $this->input->post('nama_customer[' . $x . ']', TRUE);
					$dataDetailPd['tujuan_dinas']		= $this->input->post('tujuan_dinas[' . $x . ']', TRUE);
					$dataDetailPd['kota']				= $this->input->post('kota[' . $x . ']', TRUE);
					$dataDetailPd['pic']				= $this->input->post('pic[' . $x . ']', TRUE);
					$this->md_surat_list->addSurat('surat_pdt_detail', $dataDetailPd);
					// var_dump('dpkk', $dataDetailPKK);
					// die;
				}
			}

			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> 771,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Permintaan Dinas',
				'penerima' 	    => '_General  Affair_',
				'perihal' 	    => "",
				'link' 	        => 'surat/show/detail_surat/pd_teknisi/' . $lastPdId . '/1',
				'kode' 	        => $data['kode']
			];

			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(771, 714);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 11;
			$datanotifikasi['idsurat'] = $lastPdId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 771;
			$datanotifikasi['id_pengguna'] = 714;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kode;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/pd_teknisi/' . $lastPdId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan pertmintaan dinas Teknisi', 'Dinas Teknisi Diajukan Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Pengajuan pertmintaan dinas Teknisi Berhasil Diajukan');
		} else if ($param1 == "sd_teknisi") {
			//menambah pengajuan pembiayaan (pb)
			$this->md_surat_list->reset_increment("surat_pdt_dinas");
			$id = $this->md_surat_list->getSdtLastId();
			// var_dump($this->md_surat_list->getSdLastId());
			// die;
			$ambilId = $id->id;
			$ambilId = $ambilId + 1;
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kode = $kode . "/SPD/HRGA/VYM/" . $bulan . "/" . $tahun;
			$data['kode'] = $kode;
			$data['id_kat_surat'] = 10;
			$data['id_pengguna'] = sessPenggunaId();
			$data['perihal'] = $this->input->post('perihal', TRUE);
			$data['tgl_dinas'] = date_db_format($this->input->post('tgl_dinas', TRUE));
			$data['tgl_pengajuan'] = date_db_format($this->input->post('tgl_pengajuan', TRUE));
			$data['lampiran'] = $this->input->post('lampiran', TRUE);
			$data['laporan'] = $this->input->post('laporan', TRUE);
			$data['lokasi_dinas'] = $this->input->post('lokasi_dinas', TRUE);
			$data['nama_karyawan'] = $this->input->post('nama_karyawan', TRUE);
			$data['jabatan_karyawan'] = $this->input->post('jabatan_karyawan', TRUE);
			$data['nik_karyawan'] = $this->input->post('nik_karyawan', TRUE);
			$id_sd = $this->input->post('id_sd', TRUE);
			// var_dump('data tarif pajak'.$data1);
			// die;

			$this->md_surat_list->addSurat('surat_pdt_dinas', $data);
			// $this->md_surat_list->updateSuratPbok('pbok', $data1);

			//menambah pengajuan pembiayaan (pbok) baru ke surat-list
			$lastSdId = $this->md_surat_list->getSdtLastId();
			$lastSdId = $lastSdId->id;
			$dataList['id_srt'] = $lastSdId;
			$dataList['id_kat_surat'] = 10;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpbok)
			// $this->md_surat_list->reset_increment("surat_pbok_detail");
			// $itung = $this->input->post('itung', TRUE);		
			// $dataDetailPBOK['id_pbok']		= $lastPbokId;
			// $dataDetailPBOK['kode_detail']	= 1;
			// if($itung > 0){
			// 	for($x=1;$x<$itung;$x++){
			// 		$dataDetailPBOK['keterangan']	= $this->input->post('keterangan['.$x.']', TRUE);
			// 		$dataDetailPBOK['estimasi']		= $this->input->post('estimasi['.$x.']', TRUE);
			// 		$dataDetailPBOK['qty']			= $this->input->post('qty['.$x.']', TRUE);
			// 		$dataDetailPBOK['total']		= $this->input->post('total['.$x.']', TRUE);

			// 		$this->md_surat_list->addSurat('dpbok', $dataDetailPBOK);
			// 	}
			// }

			//send notif wa
			// $dataWa = [
			// 	'idPenerima1' => "15",
			// 	'idPenerima2' => "82",
			// 	'namaSurat' => 'Surat Dinas',
			// 	'penerima' => '_General Manager_',
			// 	'perihal' => $data['perihal'],
			// 	'kode' => $data['kode']
			// ];
			// $this->notifWaAddSurat(2, $dataWa);

			/** LOG */
			addLog('Pengajuan Surat Dinas', 'Surat Dinas Teknisi Diajukan Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Surat Dinas Teknisi Berhasil Diajukan', TRUE);
		} else if ($param1 == "pd_karyawan") {
			//menambah pengajuan pembiayaan (pd)
			$this->md_surat_list->reset_increment("surat_pd");
			//$idPd = $this->md_surat_list->getPdLastId();
			$idPd = $this->md_surat_list->getPdKodeId();
			$ambilId = $idPd->id_pd;
			$ambilId = $ambilId + 1;
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kode = $kode . "/PD/KYW/VYM/" . $bulan . "/" . $tahun;
			$data['kode']			    = $kode;
			$data['id_kat_surat']       = 12;
			$data['id_pengguna']        = sessPenggunaId();
			$data['wilayah_dinas']      = $this->input->post('wilayah_dinas', TRUE);
			//$data['lama_dinas']  	    = $this->input->post('lama_dinas', TRUE);
			$data['transportasi']  	    = $this->input->post('transportasi', TRUE);
			$data['jenis_kendaraan']  	= $this->input->post('jenis_kendaraan', TRUE);
			$data['no_polisi']  	    = $this->input->post('no_polisi', TRUE);
			$data['lampiran']  	        = $this->input->post('lampiran', TRUE);
			$data['kota_aju']		    = $this->input->post('kota_aju', TRUE);
			$data['tgl_pengajuan']	    = date_db_format($this->input->post('tgl_pengajuan', TRUE));
			$idpd 				    	= $this->input->post('id_pd', TRUE);

			$data['mulai']	  			= date_db_format($this->input->post('mulai', TRUE));
			$data['akhir']			    = date_db_format($this->input->post('akhir', TRUE));
			$data['tujuan']  		    = $this->input->post('tujuan', TRUE);

			// Mengambil input tanggal dari POST request
			$pergi = date_db_format($this->input->post('mulai', TRUE));
			$pulang = date_db_format($this->input->post('akhir', TRUE));

			// Mengubah format tanggal menjadi d-m-Y
			$pergi1 = date('d-m-Y', strtotime($pergi));
			$pulang1 = date('d-m-Y', strtotime($pulang));

			// Membuat objek DateTime dari tanggal dengan format d-m-Y
			$mulai = date_create_from_format('d-m-Y', $pergi1);
			$akhir = date_create_from_format('d-m-Y', $pulang1);

			// Menghitung selisih antara dua objek DateTime
			$lama_hari = date_diff($mulai, $akhir);

			$jumlah_hari = $lama_hari->days + 1;

			// Menyimpan hasil selisih dalam format yang diinginkan
			$data['lama_dinas'] = $jumlah_hari . ' Hari';

			$this->md_surat_list->addSurat('pd', $data);

			//menambah pengajuan pembiayaan (pbok) baru ke surat-list
			$lastPdId = $this->md_surat_list->getPdLastId();
			$lastPdId = $lastPdId->id_pd;
			$dataList['id_srt']			= $lastPdId;
			$dataList['id_kat_surat']	= 12;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpd)
			$this->md_surat_list->reset_increment("surat_pd_detail");
			$itung = $this->input->post('itung', TRUE);
			// var_dump($this->input->post('itung', TRUE));
			// die;	
			$dataDetailPD['id_pd']		= $lastPdId;
			$dataDetailPD['kode_detail']	= 1;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailPD['nama_customer']	= $this->input->post('nama_customer[' . $x . ']', TRUE);
					$dataDetailPD['hari']			= $this->input->post('hari[' . $x . ']', TRUE);
					$dataDetailPD['tgl']			= date_db_format($this->input->post('tgl[' . $x . ']', TRUE));
					$dataDetailPD['tujuan_dinas']	= $this->input->post('tujuan_dinas[' . $x . ']', TRUE);
					$dataDetailPD['kota']			= $this->input->post('kota[' . $x . ']', TRUE);
					$dataDetailPD['pic']			= $this->input->post('pic[' . $x . ']', TRUE);

					$this->md_surat_list->addSurat('dpd', $dataDetailPD);
				}
			}

			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> GA_USER_ID,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Permintaan Dinas Karyawan',
				'penerima' 	    => '_General  Affair_',
				'perihal' 	    => "",
				'link' 	        => 'surat/show/detail_surat/pd_karyawan/' . $lastPdId . '/1',
				'kode' 	        => $data['kode']
			];

			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(GA_USER_ID, 771, 714);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 12;
			$datanotifikasi['idsurat'] = $lastPdId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = GA_USER_ID;
			$datanotifikasi['id_pengguna'] = 771;
			$datanotifikasi['id_pengguna'] = 714;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kode;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/pd_karyawan/' . $lastPdId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Permintaan Dinas', 'Permintaan Dinas Diajukan Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Permintaan Dinas Berhasil Diajukan', TRUE);
		} else if ($param1 == "sp") { //addsp
			//menambah pengajuan peringatan (sp)
			$this->md_surat_list->ensureSpColumns();
			$this->md_surat_list->reset_increment("surat_peringatan");
			//$idSp = $this->md_surat_list->getSpLastId();
			$idSp = $this->md_surat_list->getSpKodeId();
			$ambilId = $idSp->id;
			$ambilId = ($ambilId + 1);
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$nomor_surat = trim((string) $this->input->post('nomor_surat', TRUE));
			$kode = !empty($nomor_surat) ? $nomor_surat : ($kode . "/SP/PT.VYM/PKU/" . $bulan . "/" . $tahun);

			$nama_karyawan = trim((string) $this->input->post('nama', TRUE));
			$jenis_sp      = trim((string) $this->input->post('jenis_sp', TRUE));
			$kesalahan     = trim((string) $this->input->post('kesalahan', TRUE));
			$tgl_pengajuan = trim((string) $this->input->post('tgl_pengajuan', TRUE));

			if (empty($nama_karyawan) || empty($jenis_sp) || empty($kesalahan) || empty($tgl_pengajuan)) {
				ajaxReturnDie('error', 'Mohon lengkapi data wajib (Karyawan, Jenis SP, Uraian Pelanggaran, dan Tanggal Surat).', FALSE);
			}

			$perihal_input = trim((string) $this->input->post('perihal', TRUE));
			$perihal_map = array(
				'SP1' => 'Surat Peringatan Pertama (SP1)',
				'SP2' => 'Surat Peringatan Kedua (SP2)',
				'SP3' => 'Surat Peringatan Ketiga (SP3)'
			);
			$perihal_default = isset($perihal_map[strtoupper($jenis_sp)]) ? $perihal_map[strtoupper($jenis_sp)] : ('Surat Peringatan ' . $jenis_sp);

			$tgl_pengajuan_db = date_db_format($tgl_pengajuan);
			$tgl_evaluasi_raw = $this->input->post('tgl_evaluasi', TRUE);
			$tgl_mulai_raw    = $this->input->post('tgl_mulai', TRUE);
			$tgl_berakhir_raw = $this->input->post('tgl_berakhir', TRUE);

			$data['kode']                  = $kode;
			$data['id_kat_surat']          = 14;
			$data['id_pengguna']           = sessPenggunaId();
			$data['perihal']               = !empty($perihal_input) ? $perihal_input : $perihal_default;
			$data['nama']                  = $nama_karyawan;
			$data['nik_karyawan']          = trim((string) $this->input->post('nik_karyawan', TRUE));
			$data['jabatan']               = trim((string) $this->input->post('jabatan', TRUE));
			$data['departemen']            = trim((string) $this->input->post('departemen', TRUE));
			$data['tgl_evaluasi']          = !empty($tgl_evaluasi_raw) ? date_db_format($tgl_evaluasi_raw) : $tgl_pengajuan_db;
			$data['tgl_salah']             = date_db_format($this->input->post('tgl_salah', TRUE));
			$data['kesalahan']             = $kesalahan;
			$data['pasal_pelanggaran']     = trim((string) $this->input->post('pasal_pelanggaran', TRUE));
			$data['judul_ketentuan']       = trim((string) $this->input->post('judul_ketentuan', TRUE));
			$data['jenis_sp']              = $jenis_sp;
			$data['sanksi']                = trim((string) $this->input->post('sanksi', TRUE));
			$data['masa']                  = trim((string) $this->input->post('masa', TRUE));
			$data['tgl_mulai']             = !empty($tgl_mulai_raw) ? date_db_format($tgl_mulai_raw) : $tgl_pengajuan_db;
			$data['tgl_berakhir']          = !empty($tgl_berakhir_raw) ? date_db_format($tgl_berakhir_raw) : null;
			$id_penandatangan_raw = trim((string) $this->input->post('id_penandatangan', TRUE));
			$nama_penandatangan   = trim((string) $this->input->post('nama_penandatangan', TRUE));
			$masterNotifAdd       = $this->md_surat_list->getmasternotifikasi(13);
			if (empty($id_penandatangan_raw) && !empty($nama_penandatangan)) {
				$matchTtd = $this->db->select('pengguna_id')->from('pengguna')->where('nama', $nama_penandatangan)->limit(1)->get()->row();
				if ($matchTtd) $id_penandatangan_raw = (string) $matchTtd->pengguna_id;
			}
			if (empty($id_penandatangan_raw) && !empty($masterNotifAdd[0]->disetujui1)) {
				$id_penandatangan_raw = (string) $masterNotifAdd[0]->disetujui1;
			}

			$data['id_penandatangan']      = !empty($id_penandatangan_raw) ? (int) $id_penandatangan_raw : null;
			$data['nama_penandatangan']    = $nama_penandatangan;
			$data['jabatan_penandatangan'] = trim((string) $this->input->post('jabatan_penandatangan', TRUE));
			$data['tempat_terbit']         = trim((string) $this->input->post('tempat_terbit', TRUE)) ?: 'Pekanbaru';
			$data['cara']                  = trim((string) $this->input->post('cara', TRUE));
			$data['tembusan']              = trim((string) $this->input->post('tembusan', TRUE));
			$data['tgl_pengajuan']         = $tgl_pengajuan_db;
			$data['ttd_3']                 = 0;

			$this->md_surat_list->addSurat('surat_peringatan', $data);

			//menambah pengajuan pembiayaan (pbok) baru ke surat-list
			$lastSpId = $this->md_surat_list->getSpLastId();
			$lastSpId = $lastSpId->id;
			$dataList['id_srt']			= $lastSpId;
			$dataList['id_kat_surat']	= 14;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			// Kirim notifikasi WA & in-app ke HRD dan Pihak Terkait (Atasan Langsung)
			$spRow = $this->md_surat_list->getSPById($lastSpId);
			$spObj = !empty($spRow[0]) ? $spRow[0] : null;
			$masterNotif = $this->md_surat_list->getmasternotifikasi(13);
			$hrdIds = array('69', '744');
			if (!empty($masterNotif[0]->disetujui1)) {
				$hrdIds[] = (string) $masterNotif[0]->disetujui1;
			}
			if ($spObj && !empty($spObj->id_penandatangan)) {
				$hrdIds[] = (string) $spObj->id_penandatangan;
			}
			$pihakTerkaitIds = array();
			if ($spObj && !empty($spObj->id_atasan_sp) && (string) $spObj->id_atasan_sp !== (string) sessPenggunaId()) {
				$pihakTerkaitIds[] = (string) $spObj->id_atasan_sp;
			}

			if ($spObj) {
				$namaKyw = !empty($spObj->namasp) ? $spObj->namasp : $spObj->nama;
				$this->_sendSpNotif(
					$hrdIds,
					$spObj,
					'Pengajuan Surat Peringatan Baru (Menunggu Persetujuan HRD)',
					'Terdapat pengajuan *' . $spObj->perihal . '* untuk karyawan *' . $namaKyw . '* yang memerlukan persetujuan HRD.',
					'Pengajuan SP Baru: ' . $kode . ' (' . $namaKyw . ')'
				);
				if (!empty($pihakTerkaitIds)) {
					$this->_sendSpNotif(
						$pihakTerkaitIds,
						$spObj,
						'Informasi Pengajuan Surat Peringatan',
						'Pengajuan *' . $spObj->perihal . '* untuk karyawan *' . $namaKyw . '* telah diajukan dan sedang menunggu persetujuan HRD.',
						'Info Pengajuan SP: ' . $kode . ' (' . $namaKyw . ')'
					);
				}
			}
			$this->md_surat_list->NotifikasiNonAktifExpired();

			/** LOG */
			addLog('Pengajuan Surat Peringatan', 'Permintaan Peringatan Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Surat Peringatan Berhasil Diajukan', TRUE);
		} else if ($param1 == "st") {
			//menambah pengajuan pembiayaan (pb)
			$this->md_surat_list->reset_increment("surat_tugas");
			$id = $this->md_surat_list->getStLastId();
			$ambilId = $id->id;
			$ambilId = $ambilId + 1;
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kode = $kode . "/STG/HRGA/VYM/" . $bulan . "/" . $tahun;
			$data['kode']				= $kode;
			$data['id_kat_surat']       = 15;
			$data['id_pengguna']      	= sessPenggunaId();
			$data['perihal']  			= $this->input->post('perihal', TRUE);
			$data['nama_kyw']  			= $this->input->post('nama_kyw', TRUE);
			$data['dasar']  			= $this->input->post('dasar', TRUE);
			$data['nip']  				= $this->input->post('nip', TRUE);
			$data['keterangan']  		= $this->input->post('keterangan', TRUE);
			$data['tgl_pengajuan']		= date_db_format($this->input->post('tgl_pengajuan', TRUE));
			$data['lampiran']			= $this->input->post('lampiran', TRUE);

			// var_dump('data tarif pajak'.$data1);
			// die;

			$this->md_surat_list->addSurat('st', $data);
			// $this->md_surat_list->updateSuratPbok('pbok', $data1);

			//menambah pengajuan pembiayaan (pbok) baru ke surat-list
			$lastStId = $this->md_surat_list->getStLastId();
			$lastStId = $lastStId->id;
			$dataList['id_srt']			= $lastStId;
			$dataList['id_kat_surat']	= 15;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpbok)
			// $this->md_surat_list->reset_increment("surat_pbok_detail");
			// $itung = $this->input->post('itung', TRUE);		
			// $dataDetailPBOK['id_pbok']		= $lastPbokId;
			// $dataDetailPBOK['kode_detail']	= 1;
			// if($itung > 0){
			// 	for($x=1;$x<$itung;$x++){
			// 		$dataDetailPBOK['keterangan']	= $this->input->post('keterangan['.$x.']', TRUE);
			// 		$dataDetailPBOK['estimasi']		= $this->input->post('estimasi['.$x.']', TRUE);
			// 		$dataDetailPBOK['qty']			= $this->input->post('qty['.$x.']', TRUE);
			// 		$dataDetailPBOK['total']		= $this->input->post('total['.$x.']', TRUE);

			// 		$this->md_surat_list->addSurat('dpbok', $dataDetailPBOK);
			// 	}
			// }

			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> 33,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Tugas',
				'penerima' 	    => '_HR and Legal_',
				'perihal' 	    => $data['perihal'],
				'link' 	        => 'surat/show/detail_surat/st/' . $lastStId . '/1',
				'kode' 	        => $kode
			];

			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(33);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 14;
			$datanotifikasi['idsurat'] = $lastStId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 33;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kode;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/st/' . $lastStId . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();




			/** LOG */
			addLog('Pengajuan Surat Tugas', 'Surat Tugas Diajukan Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Surat Tugas Berhasil Diajukan', TRUE);
		} else if ($param1 == "skd") { //addskdireksi
			//menambah pengajuan peringatan (skdireksi)
			$this->md_surat_list->ensureSkdColumns();
			$this->md_surat_list->reset_increment("surat_direksi");
			$id = $this->md_surat_list->getSkdLastId();
			$ambilId = $id->id;
			$ambilId = $ambilId + 1;
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kode = $kode . "/SK.DIR/HRGA/VYM/" . $bulan . "/" . $tahun;
			$data['kode'] = $kode;
			$data['id_kat_surat'] = 16;
			$data['id_pengguna'] = sessPenggunaId();
			$data['kategori_skd'] = $this->input->post('kategori_skd', TRUE) ?: 'Umum';
			$data['perihal'] = $this->input->post('perihal', TRUE);
			$data['isi1'] = $this->input->post('isi1', TRUE);
			$data['isi2'] = $this->input->post('isi2', FALSE);
			$data['link_lampiran'] = trim((string)$this->input->post('link_lampiran', TRUE)) ?: NULL;
			$data['kota'] = trim((string)$this->input->post('kota', TRUE)) ?: 'Pekanbaru';
			$data['id_penandatangan'] = $this->input->post('id_penandatangan', TRUE) ?: NULL;
			$data['tembusan'] = trim((string)$this->input->post('tembusan', TRUE)) ?: NULL;
			$data['tgl_pengajuan'] = date_db_format($this->input->post('tgl_pengajuan', TRUE));
			$data['ttd_persetujuan'] = $this->input->post('ttd_persetujuan', TRUE);
			$id = $this->input->post('id', TRUE);

			$this->md_surat_list->addSurat('surat_direksi', $data);

			//menambah pengajuan pembiayaan (pbok) baru ke surat-list
			$lastSpId = $this->md_surat_list->getSkdLastId();
			$lastSpId = $lastSpId->id;
			$dataList['id_srt'] = $lastSpId;
			$dataList['id_kat_surat'] = 16;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			$targetNotifId = !empty($data['id_penandatangan']) ? (int)$data['id_penandatangan'] : 715;
			$this->load->model('md_notifikasi');
			$this->md_notifikasi->pushInboxNotif(
				$targetNotifId,
				'Pengajuan Surat Keputusan Direksi ' . $kode . (!empty($data['perihal']) ? ' - ' . $data['perihal'] : ''),
				'surat/show/detail_surat/skd/' . $lastSpId . '/1',
				sessPenggunaId(),
				$lastSpId,
				15
			);
			$this->_sendSkdWa($targetNotifId, 'pengajuan', $lastSpId, $kode, $data['perihal'], sessPenggunaId());
			$this->md_surat_list->NotifikasiNonAktifExpired();
			//send notif wa
			// $dataWa = [
			// 	'idPenerima1' => 712,
			// 	'idPenerima2' => '',
			// 	'namaSurat' => 'Surat Peringatan Karywan',
			// 	'penerima' => 'Legal/HR',
			// 	'perihal' => "",
			// 	'kode' => $data['kode']
			// ];

			// $this->notifWaAddSurat(2, $dataWa);


			/** LOG */
			addLog('Pengajuan Surat Keputusan Direksi', 'Surat Keputusan Direksi' . $kode);
			ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
		} else if ($param1 == "rekom") {
			//menambah pengajuan rekomendasi
			$this->md_surat_list->reset_increment("surat_rekom");
			$id = $this->md_surat_list->getRekomLastId();
			$ambilId = $id->id;
			$ambilId = $ambilId + 1;
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kode = $kode . "/S.RKM/PT.VYM/" . $bulan . "/" . $tahun;
			$data['kode']				= $kode;
			$data['id_kat_surat']       = 17;
			$data['id_pengguna']      	= sessPenggunaId();
			$data['jumlah']  						= $this->input->post('kar', TRUE);
			$data['idkar1']  						= $this->input->post('idkar1', TRUE);
			$data['idkar2']  						= $this->input->post('idkar2', TRUE);
			$data['idkar3']  						= $this->input->post('idkar3', TRUE);
			$data['idkar4']  						= $this->input->post('idkar4', TRUE);
			$data['idkar5']  						= $this->input->post('idkar5', TRUE);
			$data['idkar6']  						= $this->input->post('idkar6', TRUE);
			$data['idkar7']  						= $this->input->post('idkar7', TRUE);
			$data['idkar8']  						= $this->input->post('idkar8', TRUE);
			$data['idkar9']  						= $this->input->post('idkar9', TRUE);
			$data['idkar10']  					= $this->input->post('idkar10', TRUE);
			$data['lampiran']  					= $this->input->post('lampiran', TRUE);
			$data['perihal']  					= $this->input->post('perihal', TRUE);
			//$data['nama_kyw']  				= $this->input->post('nama_kyw', TRUE);
			$data['keterangan_1']  			= $this->input->post('keterangan_1', TRUE);
			$data['keterangan_2']  			= $this->input->post('keterangan_2', TRUE);
			//$data['jabatan']  				= $this->input->post('jabatan', TRUE);
			$data['dasar']  						= $this->input->post('dasar', TRUE);
			$data['tgl']								= date_db_format($this->input->post('tgl', TRUE));
			$data['perubahan']					= $this->input->post('perubahan', TRUE);
			$data['tgl_pengajuan']			= date_db_format($this->input->post('tgl_pengajuan', TRUE));
			// $data['lampiran']				= $this->input->post('lampiran', TRUE);

			// var_dump('data tarif pajak'.$data1);
			// die;

			$this->md_surat_list->addSurat('rekom', $data);
			// $this->md_surat_list->updateSuratPbok('pbok', $data1);

			//menambah pengajuan pembiayaan (pbok) baru ke surat-list
			$lastStId = $this->md_surat_list->getRekomLastId();
			$lastStId = $lastStId->id;
			$dataList['id_srt']			= $lastStId;
			$dataList['id_kat_surat']	= 17;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpbok)
			// $this->md_surat_list->reset_increment("surat_pbok_detail");
			// $itung = $this->input->post('itung', TRUE);		
			// $dataDetailPBOK['id_pbok']		= $lastPbokId;
			// $dataDetailPBOK['kode_detail']	= 1;
			// if($itung > 0){
			// 	for($x=1;$x<$itung;$x++){
			// 		$dataDetailPBOK['keterangan']	= $this->input->post('keterangan['.$x.']', TRUE);
			// 		$dataDetailPBOK['estimasi']		= $this->input->post('estimasi['.$x.']', TRUE);
			// 		$dataDetailPBOK['qty']			= $this->input->post('qty['.$x.']', TRUE);
			// 		$dataDetailPBOK['total']		= $this->input->post('total['.$x.']', TRUE);

			// 		$this->md_surat_list->addSurat('dpbok', $dataDetailPBOK);
			// 	}
			// }

			//send notif wa


			$dataWa = [
				'idPenerima1' 	=> 33,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Rekomendasi',
				'penerima' 	    => '_General Manager_',
				'perihal' 	    => $data['perihal'],
				'link' 	        => 'surat/show/detail_surat/rekom/' . $lastStId . '/1',
				'kode' 	        => $kode
			];

			$this->notifWaAddSurat(1, $dataWa);


			$datapenggunanotifikasi = $this->md_pengguna->getById(33);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email          = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 16;
			$datanotifikasi['idsurat'] = $lastStId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 741;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kode;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/rekom/' . $lastStId  . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();


			/** LOG */
			addLog('Pengajuan Surat Rekomendasi', 'Surat Rekomendasi Diajukan Dengan Kode ' . $kode);
			ajaxReturnDie('success', 'Surat Rekomendasi Berhasil Diajukan', TRUE);
		} else if ($param1 == "keterangan") {
			//menambah pengajuan rekomendasi
			$this->md_surat_list->reset_increment("surat_keterangan");
			$id = $this->md_surat_list->getKeteranganKodeId();
			$ambilId = $id->id;
			$ambilId = $ambilId + 1;
			$panjangId = strlen($ambilId);

			if ($panjangId == 1) {
				$kode = "00" . $ambilId;
			} else if ($panjangId == 2) {
				$kode = "0" . $ambilId;
			} else {
				$kode = $ambilId;
			}

			$bulan = ambil_bulan();
			$tahun = ambil_tahun();

			$kode = $kode . "/S.Ket/HRGA/VYM/" . $bulan . "/" . $tahun;
			$data['kode']				= $kode;
			$data['id_kat_surat']       = 18;
			$data['id_pengguna']      	= sessPenggunaId();
			$data['perihal']  			= "Surat Keterangan Bekerja";
			$data['nama_kyw']  			= $this->input->post('nama_kyw', TRUE);
			//$data['jabatan']  			= $this->input->post('jabatan', TRUE);
			$data['tgl']				= date_db_format($this->input->post('tgl', TRUE));
			$data['tgl_pengajuan']		= date_db_format($this->input->post('tgl_pengajuan', TRUE));
			// $data['lampiran']			= $this->input->post('lampiran', TRUE);

			// var_dump('data tarif pajak'.$data1);
			// die;

			$this->md_surat_list->addSurat('keterangan', $data);
			// $this->md_surat_list->updateSuratPbok('pbok', $data1);

			//menambah pengajuan pembiayaan (pbok) baru ke surat-list
			$lastStId = $this->md_surat_list->getKeteranganLastId();
			$lastStId = $lastStId->id;
			$dataList['id_srt']			= $lastStId;
			$dataList['id_kat_surat']	= 18;
			$this->md_surat_list->reset_increment("surat_list");
			$this->md_surat_list->addSurat('list', $dataList);

			//menambah detail pengajuan pembiayaan (Dpbok)
			// $this->md_surat_list->reset_increment("surat_pbok_detail");
			// $itung = $this->input->post('itung', TRUE);		
			// $dataDetailPBOK['id_pbok']		= $lastPbokId;
			// $dataDetailPBOK['kode_detail']	= 1;
			// if($itung > 0){
			// 	for($x=1;$x<$itung;$x++){
			// 		$dataDetailPBOK['keterangan']	= $this->input->post('keterangan['.$x.']', TRUE);
			// 		$dataDetailPBOK['estimasi']		= $this->input->post('estimasi['.$x.']', TRUE);
			// 		$dataDetailPBOK['qty']			= $this->input->post('qty['.$x.']', TRUE);
			// 		$dataDetailPBOK['total']		= $this->input->post('total['.$x.']', TRUE);

			// 		$this->md_surat_list->addSurat('dpbok', $dataDetailPBOK);
			// 	}
			// }

			//send notif wa
			//send notif wa
			$dataWa = [
				'idPenerima1' 	=> 69,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Surat Keterangan Aktif Bekerja',
				'penerima' 	    => '_HR And Legal_',
				'perihal' 	    => "",
				'link' 	        => 'surat/show/detail_surat/keterangan/' . $lastStId . '/1',
				'kode' 	        => $kode
			];
			$this->notifWaAddSurat(1, $dataWa);

			$datapenggunanotifikasi = $this->md_pengguna->getById(741);
			$nope           = $datapenggunanotifikasi[0]->no_hp;
			$email           = $datapenggunanotifikasi[0]->email;

			$datanotifikasi['jenis'] = 17;
			$datanotifikasi['idsurat'] = $lastStId;
			$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
			$datanotifikasi['id_pengguna'] = 741;
			$datanotifikasi['keterangan'] = 'Pengajuan Surat ' . $kode;
			$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/keterangan/' . $lastStId  . '/1');
			$datanotifikasi['status'] = 0;
			$datanotifikasi['nohp'] = $nope;
			$datanotifikasi['email'] = $email;
			$this->md_surat_list->addNotifikasi($datanotifikasi);
			$this->md_surat_list->NotifikasiNonAktifExpired();



			/** LOG */
			addLog('Pengajuan Pembiayaan Dinas', 'Pembiayaan Dinas Diajukan Dengan Kode ' . $kodePbok);
			ajaxReturnDie('success', 'Pembiayaan Dinas Berhasil Diajukan', TRUE);
		}
	}

	public function show($param = "", $param2 = "", $param3 = "")
	{
		grantAccessFor('all');
		if ($param == 'detail_surat') {
			if ($param2 == 'PB') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['data_pb']		= $this->md_surat_list->getPBById($param3);
				$page_data['detail_pb']		= $this->md_surat_list->getDetailPb($param3);
				$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(1);
				$page_data['page_name']     = 'surat/v_detail_pb';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Pengajuan Biaya Dinas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'laporan_PB') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['ambil_id_pb']   = $param3;
				$page_data['data_pb']		= $this->md_surat_list->getPBById($param3);
				$page_data['detail_pb']		= $this->md_surat_list->getDetailLaporanPb($param3);
				$page_data['catatan_finance'] = $this->md_surat_list->getDetailCatatanFinance($param3);
				$page_data['estimasi']  	= $this->md_surat_list->getDetailPb($param3);
				$page_data['page_name']     = 'surat/v_detail_lapor_pb';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Laporan Biaya Perjalanan Dinas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'spp') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['data_spp']		= $this->md_surat_list->getSppById($param3);
				$page_data['detail_spp']	= $this->md_surat_list->getDetailSpp($param3);
				$page_data['page_name']     = 'surat/v_detail_permintaan_pembayaran';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Permintaan Pembayaran';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'gc') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['data_gc']		= $this->md_surat_list->getGcById($param3);
				$page_data['detail_gc']		= $this->md_surat_list->getDetailGc($param3);
				$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(3);
				$page_data['page_name']     = 'surat/v_detail_gc';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Pengajuan Limit Grab';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pbok') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId());
				$page_data['data_pbok']		= $this->md_surat_list->getPBOKById($param3);
				$page_data['detail_pbok']	= $this->md_surat_list->getDetailPbok($param3);
				$page_data['page_name']     = 'surat/v_detail_pbok';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Pengajuan Biaya Dinas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'kg') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId());
				$page_data['data_kg']	 	= $this->md_surat_list->getKGById($param3);
				$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(6);
				$page_data['page_name']     = 'surat/v_detail_kg';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Pengajuan Kunjungan Gudang';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pkk') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId());
				$page_data['data_pkk']	 	= $this->md_surat_list->getPKKById($param3);
				$page_data['detail_pkk']	= $this->md_surat_list->getDetailPkk($param3);
				$page_data['detail_pkk1']	= $this->md_surat_list->getDetailPkk1($param3);
				$page_data['detail_pkk2']	= $this->md_surat_list->getDetailPkk2($param3);
				$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(5);
				$page_data['page_name']     = 'surat/v_detail_pkk';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Pengajuan Klaim Kas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pkketoll') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId());
				$page_data['data_pkk']	 	= $this->md_surat_list->getPKKEtollById($param3);
				$page_data['detail_pkk']	= $this->md_surat_list->getDetailPkkEtoll($param3);
				$page_data['detail_pkk1']	= $this->md_surat_list->getDetailPkkEtoll1($param3);
				$page_data['detail_pkk2']	= $this->md_surat_list->getDetailPkkEtoll2($param3);
				$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(5);
				$page_data['page_name']     = 'surat/v_detail_pkketoll';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Pengajuan Klaim Kas E-toll';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'ppa') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId());
				$page_data['data_ppa']		= $this->md_surat_list->getPpaById($param3);
				$page_data['detail_ppa']	= $this->md_surat_list->getDetailPpa($param3);
				$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(7);
				$page_data['page_name']     = 'surat/v_detail_ppa';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Pengajuan Pembelian dan Pemeliharaan Aset';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'approval') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_approval']	= $this->md_surat_list->getApprovalById($param3);
				// var_dump($page_data['data_approval']);
				// die; 
				$page_data['detail_approval']	= $this->md_surat_list->getDetailApproval($param3);
				$page_data['detail_approvalrevisicount']	= $this->md_surat_list->getDetailApprovalrevisicount($param3);
				$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(8);
				$page_data['modal3'] 			= $this->md_surat_list->countApprovalModal($param3, 3)->num_rows();
				$page_data['modal2'] 			= $this->md_surat_list->countApprovalModal($param3, 2)->num_rows();
				$page_data['modal1'] 			= $this->md_surat_list->countApprovalModal($param3, 1)->num_rows();
				// var_dump($page_data['detail_approval']);
				// die; 
				//Untuk merangkum pergantian format
				$approval					= $this->md_surat_list->getApprovalById($param3);
				if (!empty($approval) && $approval[0]->id_approval > 1325) {
					$page_data['page_name']     = 'surat/v_detail_approval';
				} else if (!empty($approval) && $approval[0]->id_approval > 1162 && $approval[0]->id_approval <= 1325) {
					$page_data['page_name']     = 'surat/v_detail_approval_3';
				} else if (!empty($approval) && $approval[0]->id_approval > 1026 && $approval[0]->id_approval <= 1162) {
					$page_data['page_name']     = 'surat/v_detail_approval_2';
				} else {
					$page_data['page_name']     = 'surat/v_detail_approval_1';
				}
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Pengajuan Approval Harga';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pd') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_pd']		= $this->md_surat_list->getPdById($param3); //jika bernilai null cek di bagian json, apakah itung sudah ditambahkan atau belum
				// var_dump($page_data['data_pd']);
				// die; 
				$page_data['detail_pd']		= $this->md_surat_list->getDetailPd($param3);
				// var_dump($page_data['detail_pd']);
				// die;  
				$page_data['page_name']     = 'surat/v_detail_pd';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Pengajuan Permintaan Dinas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'sd') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_sd']	 	= $this->md_surat_list->getSDById($param3);
				$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(9);
				$page_data['can_upload_doc'] = $this->_can_upload_doc_sd();
				// var_dump($page_data['detail_pbok']);
				// die;  
				$page_data['page_name']     = 'surat/v_detail_sd';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Dinas Marketing';

				$this->load->view('index', $page_data);
			} else if ($param2 == 'pd_teknisi') { //detail surat pd
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId());
				$page_data['data_pdt']		= $this->md_surat_list->getPdtById($param3);
				$page_data['detail_pdt']	= $this->md_surat_list->getDetailPdt($param3);
				$page_data['page_name']     = 'surat/v_detail_pd_teknisi';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Pengajuan Perjalanan Dinas Teknisi';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'sd_teknisi') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_sdt']	 	= $this->md_surat_list->getSdtById($param3);
				$page_data['can_upload_doc'] = $this->_can_upload_doc_sd();
				// var_dump($page_data['detail_pbok']);
				// die;  
				$page_data['page_name']     = 'surat/v_detail_sd_teknisi';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Dinas Teknisi';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pd_karyawan') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_pd']		= $this->md_surat_list->getPdKaryawanById($param3); //jika bernilai null cek di bagian json, apakah itung sudah ditambahkan atau belum
				// var_dump($page_data['data_pd']);
				// die; 
				$page_data['detail_pd']		= $this->md_surat_list->getDetailPd($param3);
				// var_dump($page_data['detail_pd']);
				// die;  
				$page_data['page_name']     = 'surat/v_detail_pd_karyawan';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Pengajuan Permintaan Dinas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'serah_terima_kerja') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_spt']		= $this->md_surat_list->getSptById($param3); //jika bernilai null cek di bagian json, apakah itung sudah ditambahkan atau belum
				$page_data['detail_spt']		= $this->md_surat_list->getDetailSpt($param3);
				$page_data['page_name']     = 'surat/v_detail_spt';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Serah Terima Pekerjaan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'surat_peringatan') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_sp']		= $this->md_surat_list->getSpById($param3); //jika bernilai null cek di bagian json, apakah itung sudah ditambahkan atau belum
				$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(13);
				$page_data['penandatangan_id'] = !empty($page_data['data_sp'][0]) ? $this->_resolveSpPenandatanganId($page_data['data_sp'][0], $page_data['masternotifikasi']) : '';
				// $page_data['detail_sp']		= $this->md_surat_list->getDetailSp($param3);
				$page_data['page_name']     = 'surat/v_detail_sp';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Peringatan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'st') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_st']	 	= $this->md_surat_list->getSTById($param3);
				// var_dump($page_data['detail_pbok']);
				// die;  
				$page_data['page_name']     = 'surat/v_detail_st';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Tugas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'skd') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_skd']	 	= $this->md_surat_list->getSkdById($param3);
				// var_dump($page_data['detail_pbok']);
				// die;  
				$page_data['page_name']     = 'surat/v_detail_skd';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Direksi';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'rekom') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']			= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_rekom']	 	= $this->md_surat_list->getREKOMById($param3);
				$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(16);
				// var_dump($page_data['detail_pbok']);
				// die;  
				$page_data['page_name']     = 'surat/v_detail_rekom';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Rekomendasi';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'keterangan') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_keterangan']	 	= $this->md_surat_list->getKETERANGANById($param3);
				$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(17);
				// var_dump($page_data['detail_pbok']);
				// die;  
				$page_data['page_name']     = 'surat/v_detail_keterangan';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Keterangan';
				$this->load->view('index', $page_data);
			}
		} else if ($param == 'pengajuan') {
			if ($param2 == 'PB') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_aju_pb';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Pengajuan Biaya Dinas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_pembayaran') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_permintaan_pembayaran';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Permintaan Pembayaran';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'gc') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_aju_gc';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Pengajuan Limit Gojek Corporate';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_pbok') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_permintaan_pbok';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Pengajuan Biaya Operasional Kantor Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'kg') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_kg']		= $this->md_surat_list->getKGById($param3);
				$page_data['page_name']     = 'surat/v_permintaan_kg';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Pengajuan Kunjungan Gudang';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_pkk') {
				if (sessPenggunaId() == 81) {
					$id_pengaju = 54;
				} else {
					$id_pengaju = sessPenggunaId();
				}
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById($id_pengaju);
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_permintaan_pkk';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Pengajuan Klaim Kas Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_pkketoll') {
				if (sessPenggunaId() == 81) {
					$id_pengaju = 54;
				} else {
					$id_pengaju = sessPenggunaId();
				}
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById($id_pengaju);
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_permintaan_pkketoll';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Pengajuan Klaim Kas E-Toll Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_ppa') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_permintaan_ppa';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Pengajuan Biaya Operasional Kantor Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_approval') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['nama_marketing']  = $this->md_pengguna->getPenggunaMarketing();
				$page_data['page_name']     = 'surat/v_permintaan_approval';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Approval Harga Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_pd') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_permintaan_pd';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Permintaan Dinas Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_sd') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['data_pd']		= $this->md_surat_list->getPdById($param3); //testing
				$page_data['detail_pd']	    = $this->md_surat_list->getDetailPd($param3); //testing
				$page_data['page_name']     = 'surat/v_permintaan_sd';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Dinas Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_sd_teknisi') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_permintaan_sd_teknisi';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Pengajuan Surat Dinas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_pd_teknisi') {
				$page_data['switch'] = $this->id_navbar();
				$page_data['pengguna'] = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota'] = $this->md_prov_kota->getAllKota();
				$page_data['page_name'] = 'surat/v_permintaan_pd_teknisi';
				$page_data['page_title'] = 'Surat';
				$page_data['page_desc'] = 'Pengajuan Surat Dinas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_pd_karyawan') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_permintaan_pd_karyawan';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Permintaan Dinas Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pd_teknisi') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_permintaan_pd_teknisi';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Pengajuan Surat Dinas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'serah_terima_kerja') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_permintaan_spt';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Pengajuan Surat Serah Terima Pekerjaan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'surat_peringatan') {
				$idSp = $this->md_surat_list->getSpKodeId();
				$nextNo = ($idSp ? (int) $idSp->id : 0) + 1;
				$kodeSeq = str_pad((string) $nextNo, 3, '0', STR_PAD_LEFT);
				$page_data['kode_preview']     = $kodeSeq . '/SP/PT.VYM/PKU/' . ambil_bulan() . '/' . ambil_tahun();
				$page_data['karyawan_list']    = $this->md_surat_list->getKaryawanListSp();
				$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(13);
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_permintaan_sp';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Pengajuan Surat Peringatan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'st') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_st']		= $this->md_surat_list->getSTById($param3);
				$page_data['page_name']     = 'surat/v_permintaan_st';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Tugas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'skd') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_st']		= $this->md_surat_list->getSkdById($param3);
				$page_data['list_penandatangan'] = $this->db->select('pengguna_id, nama, jabatan')
					->where('is_active', 1)
					->order_by('nama', 'ASC')
					->get('pengguna')->result();
				$page_data['page_name']     = 'surat/v_tambah_skd';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Tugas';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_rekom') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_rekom']	= $this->md_surat_list->getREKOMById($param3);
				$page_data['list_nama']     = $this->md_surat_list->getBywhereActive();
				$page_data['page_name']     = 'surat/v_permintaan_rekom';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Rekomendasi';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_keterangan') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_keterangan']	= $this->md_surat_list->getKETERANGANById($param3);
				$page_data['page_name']     = 'surat/v_permintaan_keterangan';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Keterangan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'permintaan_perintah') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['pengguna']		= $this->md_pengguna->getById(sessPenggunaId()); //error
				$page_data['data_perintah']	= $this->md_surat_list->getPERINTAHById($param3);
				$page_data['page_name']     = 'surat/v_permintaan_perintah';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Detail Surat Perintah Istirahat';
				$this->load->view('index', $page_data);
			}
		} else if ($param == 'laporan') {
			if ($param2 == 'PB') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['data_pb']		= $this->md_surat_list->getPBById($param3);
				$page_data['detail_pb']		= $this->md_surat_list->getDetailLaporanPb($param3);
				$page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
				$page_data['list_kota']     = $this->md_prov_kota->getAllKota();
				$page_data['page_name']     = 'surat/v_lapor_pb';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Laporan Biaya Perjalanan Dinas';
				$this->load->view('index', $page_data);
			}
		} else if ($param == 'my_surat') {
			if ($param2 == 'spp') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['data_spp']		= $this->md_surat_list->getSppById($param3);
				$page_data['detail_spp']	= $this->md_surat_list->getDetailSpp($param3);
				$page_data['page_name']     = 'surat/v_pengajuan_spp';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Permintaan Biaya Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'gc') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['data_gc']		= $this->md_surat_list->getGcById($param3);
				$page_data['detail_gc']		= $this->md_surat_list->getDetailGc($param3);
				$page_data['page_name']     = 'surat/v_pengajuan_gc';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Limit Grab Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pbok') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['data_pbok']		= $this->md_surat_list->getPbokById($param3);
				$page_data['detail_pbok']	= $this->md_surat_list->getDetailPbok($param3);
				$page_data['page_name']     = 'surat/v_pengajuan_pbok';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Pengajuan Biaya Operasional Kantor Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'kg') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['data_pd']		= $this->md_surat_list->getKGById($param3);
				$page_data['page_name']     = 'surat/v_pengajuan_kg';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Kunjungan Gudang Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pkk') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['data_pkk']		= $this->md_surat_list->getPKKById($param3);
				$page_data['detail_pkk']	= $this->md_surat_list->getDetailPkk($param3);
				$page_data['page_name']     = 'surat/v_pengajuan_pkk';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Pengajuan Klaim Kas Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pkketoll') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['data_pkk']		= $this->md_surat_list->getPKKById($param3);
				$page_data['detail_pkk']	= $this->md_surat_list->getDetailPkk($param3);
				$page_data['page_name']     = 'surat/v_pengajuan_pkketoll';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Pengajuan Klaim E-Toll Kas Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'ppa') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['data_ppa']		= $this->md_surat_list->getPpaById($param3);
				$page_data['detail_ppa']	= $this->md_surat_list->getDetailPpa($param3);
				$page_data['page_name']     = 'surat/v_pengajuan_ppa';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Pengajuan Pembelian dan Pemeliharaan Aset Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'approval') {
				$page_data['switch']      		= $this->id_navbar();
				$page_data['data_approval']		= $this->md_surat_list->getApprovalById($param3);
				$page_data['detail_approval']	= $this->md_surat_list->getDetailApproval($param3);
				$page_data['page_name']    		= 'surat/v_pengajuan_approval';
				$page_data['page_title']    	= 'Surat';
				$page_data['page_desc']     	= 'Daftar Surat Approval Harga Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pd') {
				$page_data['switch']      		= $this->id_navbar();
				$page_data['data_pd']			= $this->md_surat_list->getPdById($param3);
				$page_data['detail_pd']			= $this->md_surat_list->getDetailPd($param3);
				$page_data['page_name']    		= 'surat/v_pengajuan_pd';
				$page_data['page_title']    	= 'Surat';
				$page_data['page_desc']     	= 'Daftar Surat Permintaan Dinas Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'sd') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['data_pd']		= $this->md_surat_list->getSDById($param3);
				$page_data['page_name']     = 'surat/v_pengajuan_sd';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Dinas Marketing Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pd_teknisi') {
				$page_data['switch']      		= $this->id_navbar();
				$page_data['data_pd']			= $this->md_surat_list->getPdtById($param3); //
				$page_data['detail_pd']			= $this->md_surat_list->getDetailPdt($param3); //
				$page_data['page_name']    		= 'surat/v_pengajuan_pd_teknisi';
				$page_data['page_title']    	= 'Surat';
				$page_data['page_desc']     	= 'Daftar Surat Pengajuan Dinas Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'sd_teknisi') {
				$page_data['switch'] = $this->id_navbar();
				$page_data['data_pd'] = $this->md_surat_list->getSdtById($param3);
				$page_data['page_name'] = 'surat/v_pengajuan_sd_teknisi';
				$page_data['page_title'] = 'Surat';
				$page_data['page_desc'] = 'Daftar Surat Dinas Teknisi Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pd_karyawan') {
				$page_data['switch']      		= $this->id_navbar();
				$page_data['data_pd']			= $this->md_surat_list->getPdById($param3);
				$page_data['detail_pd']			= $this->md_surat_list->getDetailPd($param3);
				$page_data['page_name']    		= 'surat/v_pengajuan_pd_karyawan';
				$page_data['page_title']    	= 'Surat';
				$page_data['page_desc']     	= 'Daftar Surat Permintaan Dinas Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'serah_terima_kerja') {
				$page_data['switch']      		= $this->id_navbar();
				$page_data['data_spt']			= $this->md_surat_list->getSptById($param3);
				$page_data['detail_spt']		= $this->md_surat_list->getDetailSpt($param3);
				$page_data['page_name']    		= 'surat/v_pengajuan_spt';
				$page_data['page_title']    	= 'Surat';
				$page_data['page_desc']     	= 'Daftar Surat Serah Terima Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'surat_peringatan') {
				$page_data['switch']      		= $this->id_navbar();
				$page_data['data_sp']			= $this->md_surat_list->getSpById($param3);
				// $page_data['detail_sp']		= $this->md_surat_list->getDetailSp($param3);
				$page_data['page_name']    		= 'surat/v_pengajuan_sp';
				$page_data['page_title']    	= 'Surat';
				$page_data['page_desc']     	= 'Daftar Surat Peringatan Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'st') {
				$page_data['switch']      		= $this->id_navbar();
				$page_data['data_st']			= $this->md_surat_list->getSTById($param3);
				// $page_data['detail_st']		= $this->md_surat_list->getDetailPd($param3);
				$page_data['page_name']    		= 'surat/v_pengajuan_st';
				$page_data['page_title']    	= 'Surat';
				$page_data['page_desc']     	= 'Daftar Surat Tugas Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'skd') {
				$page_data['switch']      		= $this->id_navbar();
				$page_data['data_skd']			= $this->md_surat_list->getSkdById($param3);
				// $page_data['detail_st']		= $this->md_surat_list->getDetailPd($param3);
				$page_data['page_name']    		= 'surat/v_pengajuan_skd';
				$page_data['page_title']    	= 'Surat';
				$page_data['page_desc']     	= 'Daftar Surat Keputusan Direksi Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'rekom') {
				$page_data['switch']      		= $this->id_navbar();
				$page_data['data_rekom']		= $this->md_surat_list->getREKOMById($param3);
				// $page_data['detail_st']		= $this->md_surat_list->getDetailPd($param3);
				$page_data['page_name']    		= 'surat/v_pengajuan_rekom';
				$page_data['page_title']    	= 'Surat';
				$page_data['page_desc']     	= 'Daftar Surat Rekomendasi Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'keterangan') {
				$page_data['switch']      		= $this->id_navbar();
				$page_data['data_keterangan']	= $this->md_surat_list->getKETERANGANById($param3);
				// $page_data['detail_st']		= $this->md_surat_list->getDetailPd($param3);
				$page_data['page_name']    		= 'surat/v_pengajuan_keterangan';
				$page_data['page_title']    	= 'Surat';
				$page_data['page_desc']     	= 'Daftar Surat Keterangan Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'perintah') {
				$page_data['switch']      		= $this->id_navbar();
				$page_data['data_perintah']	    = $this->md_surat_list->getPERINTAHById($param3);
				// $page_data['detail_st']		= $this->md_surat_list->getDetailPd($param3);
				$page_data['page_name']    		= 'surat/v_pengajuan_perintah';
				$page_data['page_title']    	= 'Surat';
				$page_data['page_desc']     	= 'Daftar Surat Perintah Istirahat Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			} else {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['data_pb']		= $this->md_surat_list->getPBById($param3);
				$page_data['detail_pb']		= $this->md_surat_list->getDetailPb($param3);
				$page_data['page_name']     = 'surat/v_pengajuan';
				$page_data['page_title']    = 'Surat';
				$page_data['page_desc']     = 'Daftar Surat Yang Anda Ajukan';
				$this->load->view('index', $page_data);
			}
		} else if ($param == 'list') {
			if ($param2 == 'spp') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_spp';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Permintaan Pembayaran Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'gc') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_gc';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Limit Grab Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pbok') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['list_pengaju']  = $this->md_surat_list->getPengajuPbokList();
				$page_data['page_name']     = 'surat/v_surat_list_pbok';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Biaya Operasional Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'kg') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_kg';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Pengajuan Kunjungan Gudang Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pkk') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_pkk';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Pengajuan Klaim Kas Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pkketoll') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_pkketoll';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Pengajuan Klaim Kas E-Toll Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'ppa') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['list_pengaju']  = $this->md_surat_list->getPengajuPpaList();
				$page_data['page_name']     = 'surat/v_surat_list_ppa';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Pengajuan Pembelian dan Pemeliharaan Aset Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'approval') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_approval';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Approval Harga Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pd') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_pd';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Permintaan Dinas Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pd_teknisi') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_pd_teknisi';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Permintaan Dinas Teknisi Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'pd_karyawan') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_pd_karyawan';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Permintaan Dinas Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'sd') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_sd';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Dinas Marketing Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'sd_teknisi') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_sdt';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Dinas Teknisi Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'serah_terima_kerja') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_spt';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Serah Terima Pekerjaan Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'surat_peringatan') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_sp';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Peringatan Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'st') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_st';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Tugas Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'skd') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_skd';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Keputusan Direksi';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'rekom') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_rekom';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Rekom Yang diajukan';
				$this->load->view('index', $page_data);
			} else if ($param2 == 'keterangan') {
				$page_data['switch']      	= $this->id_navbar();
				$page_data['page_name']     = 'surat/v_surat_list_keterangan';
				$page_data['page_title']    = 'Data Surat';
				$page_data['page_desc']     = 'Daftar Surat Keterangan Aktif bekerja Yang diajukan';
				$this->load->view('index', $page_data);
			}
		}
		// show_404();
	}

	public function edit($param1)
	{
		grantAccessFor('all');
		$id = decrypt($param1);
		$dt = $this->md_kategori_tiket->getById($id);
		foreach ($dt as $row) {
			$row->id_topik = encrypt($row->id_topik);
		}
		echo json_encode($dt);
		die;
	}

	public function updateFromFinance($id, $trf, $nml, $pbr_pajak)
	{
		grantAccessFor('all');

		$idpbok         = $this->input->post('id_pbok', TRUE);
		//$kategori_pajak = $this->input->post('kategori_pajak', TRUE);
		$trf_pajak      = $this->input->post('trf_pajak', TRUE);
		$nml_pajak      = $this->input->post('nml_pajak', TRUE);
		$pembayar_pajak = $this->input->post('pembayar_pajak', TRUE);

		$nml_raw = ($nml_pajak !== null && $nml_pajak !== '') ? $nml_pajak : $nml;
		$nml_val = str_replace(',', '.', (string)$nml_raw);
		$data = [
			'kategori_pajak' => '',
			'trf_pajak'     => $trf,
			'nml_pajak'     => is_numeric($nml_val) ? round((float)$nml_val, 2) : 0,
			'pembayar_pajak' => $pbr_pajak,
		];
		$this->md_surat_list->updateSuratPbok($id, $data);

		ajaxReturnDie('success', 'Data Detail Pajak Berhasil Ditambahkan', TRUE);
	}

	public function updateFromFinancePkk()
	{

		$this->md_surat_list->reset_increment("surat_pkk_detail");
		$this->md_surat_list->reset_increment("surat_pkk");
		$itung2 = $this->input->post('itung2', TRUE);
		$dataDetailPKK['id_pkk']		= $this->input->post('id_pkk', TRUE);
		$dataDetailPKK['kode_detail']	= 1;
		$lampiran_finance				= $this->input->post('lampiran_finance', TRUE);
		$data = [
			'lampiran_finance' => $lampiran_finance
		];
		$this->md_surat_list->update_pkk($dataDetailPKK['id_pkk'], $data);
		if ($itung2 > 0) {
			for ($x2 = 1; $x2 < $itung2; $x2++) {
				$dataDetailPKK['tanggal']			= date_db_format($this->input->post('tanggal2[' . $x2 . ']', TRUE));
				$dataDetailPKK['ket_detail']		= $this->input->post('ket_detail2[' . $x2 . ']', TRUE);
				$dataDetailPKK['jenis_pengajuan']	= 3;
				$dataDetailPKK['nominal']			= $this->input->post('nominal2[' . $x2 . ']', TRUE);
				$this->md_surat_list->addSurat('dpkk', $dataDetailPKK);
			}
		}
	}
	public function updateFromFinancePkkEtoll()
	{

		$this->md_surat_list->reset_increment("surat_pkketoll_detail");
		$this->md_surat_list->reset_increment("surat_pkketoll");
		$itung2 = $this->input->post('itung2', TRUE);
		$dataDetailPKK['id_pkk']		= $this->input->post('id_pkk', TRUE);
		$dataDetailPKK['kode_detail']	= 1;
		$lampiran_finance				= $this->input->post('lampiran_finance', TRUE);
		$data = [
			'lampiran_finance' => $lampiran_finance
		];
		$this->md_surat_list->update_pkk($dataDetailPKK['id_pkk'], $data);
		if ($itung2 > 0) {
			for ($x2 = 1; $x2 < $itung2; $x2++) {
				$dataDetailPKK['tanggal']			= date_db_format($this->input->post('tanggal2[' . $x2 . ']', TRUE));
				$dataDetailPKK['ket_detail']		= $this->input->post('ket_detail2[' . $x2 . ']', TRUE);
				$dataDetailPKK['jenis_pengajuan']	= 3;
				$dataDetailPKK['nominal']			= $this->input->post('nominal2[' . $x2 . ']', TRUE);
				$this->md_surat_list->addSurat('dpkketoll', $dataDetailPKK);
			}
		}
	}


	public function updateFromFinancePpa($id, $trf, $nml, $pbr_pajak)
	{
		grantAccessFor('all');

		$idppa = $this->input->post('id_ppa', TRUE);
		$trf_pajak = $this->input->post('trf_pajak', TRUE);
		$nml_pajak = $this->input->post('nml_pajak', TRUE);
		$pembayar_pajak = $this->input->post('pembayar_pajak', TRUE);

		$data = [
			'trf_pajak' => $trf,
			'nml_pajak' => $nml,
			'pembayar_pajak' => $pbr_pajak,
		];

		$this->md_surat_list->updateSuratPpa($id, $data);
	}

	public function updatecatatan()
	{
		grantAccessFor('all');

		$id = $this->input->post('id_ppa', TRUE);
		$catatan = $this->input->post('catatan', TRUE);

		$data = [
			'catatan' => $catatan,
		];

		$this->md_surat_list->updateSuratPpa($id, $data);
		echo json_encode(['status' => 'success']);
	}



	public function updatecatatanSpp($id)
	{
		//, $catatan){
		grantAccessFor('all');

		//$id = $this->input->post('id', TRUE);
		//$catatan = $this->input->post('catatan', TRUE);

		//$data = [
		//'catatan' => $catatan,
		//];

		$catatan = $this->input->post('catatan', TRUE);

		$data = [
			'catatan' => nl2br($catatan),
		];

		$this->md_surat_list->updateSuratSpp($id, $data);

		addLog('Update Pengajuan SPP', 'Update Catatan oleh Director');
		ajaxReturnDie('success', 'Catatan berhasil ditambahkan', TRUE);
	}

	public function updateFromAccountingApproval($id)
	{
		grantAccessFor('all');

		$catatan 		= $this->input->post('catatan', TRUE);
		$trf_komisi = $this->input->post('trf_komisi', TRUE);
		//$approvall 	= $this->input->post('approvall', TRUE);



		$data = [
			'trf_komisi' => nl2br($trf_komisi),
			'catatan' => nl2br($catatan),
			//'approvall' => $approvall,
		];


		$this->md_surat_list->updateSuratApprovall($id, $data);

		// Debugging
		addLog('Update approval', 'Catatan ' . $catatan);
		ajaxReturnDie('success', 'Catatan berhasil ditambahkan', TRUE);
	}

	public function updateItemApproval()
	{
		grantAccessFor('all');

		$id = decrypt($this->input->post('id'));
		$approvall 	= "1";



		$data = [
			'approvall' => $approvall,
		];

		$this->md_surat_list->updateSuratApprovallDetail($id, $data);

		// Debugging
		addLog('Update approval', 'Item ' . $id);
		ajaxReturnDie('success', 'Approve diubah', TRUE);
	}

	public function updateItemApprovalTolak()
	{
		grantAccessFor('all');

		$id = decrypt($this->input->post('id'));
		$approvall 	= "2";



		$data = [
			'approvall' => $approvall,
		];

		$this->md_surat_list->updateSuratApprovallDetail($id, $data);

		// Debugging
		addLog('Update approval', 'Item ' . $id);
		ajaxReturnDie('success', 'Approve diubah', TRUE);
	}

	public function editItem($param1)
	{
		grantAccessFor('all');
		$id = decrypt($param1);
		$dt = $this->md_surat_list->getDetailApprovalById($id);
		foreach ($dt as $row) {
			$row->id = encrypt($row->id);
		}
		echo json_encode($dt);
		die;
	}

	public function update($surat = "", $id_surat)
	{
		grantAccessFor('all');

		if ($surat == 'lpb') {
			$itung = $this->input->post('itung', TRUE);
			$dataDetailLpb['id_pb']		    = $id_surat;
			$dataDetailLpb['kode_laporan']	= 3;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailLpb['keterangan'] = $this->input->post('catatan_finance[' . $x . ']', TRUE);
					$this->md_surat_list->reset_increment("surat_detail_biaya_dinas");
					$this->md_surat_list->addSurat('dpb', $dataDetailLpb);
				}
			}
			ajaxReturnDie('success', 'Catatan Finance Berhasil Ditambahkan', TRUE);
		} else {
		}
	}
	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
	// Update Catatan Detail -------------------------------------------------------------------------------------------------------------------------------------------------------
	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
	public function catatan_update($param1 = "")
	{
		grantAccessFor('all');
		if ($param1 == "pbok") {
			$idpbok = decrypt($this->input->post('idpbok'));
			$id = decrypt($this->input->post('id'));
			$catatan = $this->input->post('dcatatan');
			//ajaxReturnDie('error',$id);
			$this->md_surat_list->update_detailcatatanpbokByIdPbokId($idpbok, $id, $catatan);


			addLog('Persetujuan Pengajuan PBOK', 'Update Detail Catatan PBOK');
			ajaxReturnDie('success', 'Catatan berhasil ditambahkan', TRUE);
		}
	}

	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
	// update ttd -------------------------------------------------------------------------------------------------------------------------------------------------------
	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
	public function ttd_update($param1 = "", $param2 = "", $param3 = "", $param4 = "")
	{
		grantAccessFor('all');
		if ($param1 == "pb") {
			if ($param2 == "1") {
				if ($param3 == "ttd_1") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['pengajuan_ttd_1'] = 1;
					$this->md_surat_list->update_pb($id_pb, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('1', $id_pb, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pb,
						'idPenerima1' 	=> 33,
						'idPenerima2' 	=> 1,
						'namaSurat' 	=> 'Surat Biaya Perjalanan Dinas',
						'penerima' 	    => '_General Manager_',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];

					$this->notifWaAprovPb(1, 1, $dataWa);

					$datapenggunanotifikasi 	= $this->md_pengguna->getById(33);
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 1;
					$datanotifikasi['idsurat'] = $id_pb;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = 33;
					$datanotifikasi['keterangan'] = 'Persetujuan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/PB/' . $id_pb . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;

					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 1, $id_pb);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();


					addLog('Update Pengajuan Biaya Dinas', 'Persetujuan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_2") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['pengajuan_ttd_2'] = 1;
					$this->md_surat_list->update_pb($id_pb, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('1', $id_pb, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pb,
						'idPenerima1' 	=> 23,
						'idPenerima2' 	=> 1,
						'namaSurat' 	=> 'Surat Biaya Perjalanan Dinas',
						'penerima' 	    => '_Director of Corp Planning and Bussinees Management_',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> ''
					];

					$this->notifWaAprovPb(1, 1, $dataWa);

					$datapenggunanotifikasi 	= $this->md_pengguna->getById(23);
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 1;
					$datanotifikasi['idsurat'] = $id_pb;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = 23;
					$datanotifikasi['keterangan'] = 'Persetujuan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/PB/' . $id_pb . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 1, $id_pb);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Pengajuan Biaya Dinas', 'Persetujuan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_3") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['pengajuan_ttd_3'] = 1;
					$this->md_surat_list->update_pb($id_pb, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('1', $id_pb, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pb,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'namaSurat' 	=> 'Surat Biaya Perjalanan Dinas',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];

					$this->notifWaAprovPb(1, 2, $dataWa);

					//send notif wa
					$dataWaFi = [
						'id' 	        => $id_pb,
						'idPenerima1' 	=> '107',
						'idPenerima2' 	=> '',
						'namaSurat' 	=> 'Surat Biaya Perjalanan Dinas',
						'penerima' 	    => '_Head of Accounting and Tax_',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];

					$this->notifWaAprov($param1, 1, 3, $dataWaFi);

					$datapenggunanotifikasi 	= $this->md_pengguna->getById(107);
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 1;
					$datanotifikasi['idsurat'] = $id_pb;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = 107;
					$datanotifikasi['keterangan'] = 'Persetujuan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/PB/' . $id_pb . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 1, $id_pb);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Pengajuan Biaya Dinas', 'Persetujuan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_1") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['pengajuan_ttd_1'] = 2;
					$this->md_surat_list->update_pb($id_pb, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('1', $id_pb, '4');

					//hapus semua semua tanda tangan jika ditolak
					// 	$this->md_surat_list->update_laporan_ttd($id_pb);

					//send notif wa
					$dataWa = [
						'namaSurat'     => 'Surat Biaya Perjalanan Dinas',
						'idSurat' 	    => $id_pb,
						'idPenolak'     => 106,
						'namaPenolak' 	=> '*Head of Accounting and Tax*'
					];
					$this->notifWaRejectPb($dataWa);

					$datapenggunanotifikasi 	= $this->md_pengguna->getById(107);
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 1;
					$datanotifikasi['idsurat'] = $id_pb;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = 107;
					$datanotifikasi['keterangan'] = 'Penolakan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/PB/' . $id_pb . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 1, $id_pb);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Pengajuan Biaya Dinas', 'Penolakan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_2") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['pengajuan_ttd_2'] = 2;
					$this->md_surat_list->update_pb($id_pb, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('1', $id_pb, '4');

					//hapus semua semua tanda tangan jika ditolak
					// 	$this->md_surat_list->update_laporan_ttd($id_pb);

					//send notif wa
					$dataWa = [
						'namaSurat'     => 'Surat Biaya Perjalanan Dinas',
						'idSurat' 	    => $id_pb,
						'idPenolak'     => 33,
						'namaPenolak' 	=> '*General Manager*'
					];
					$this->notifWaRejectPb($dataWa);

					$datapenggunanotifikasi 	= $this->md_pengguna->getById(33);
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 1;
					$datanotifikasi['idsurat'] = $id_pb;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = 33;
					$datanotifikasi['keterangan'] = 'Penolakan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/PB/' . $id_pb . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 1, $id_pb);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Pengajuan Biaya Dinas', 'Penolakan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_3") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['pengajuan_ttd_3'] = 2;
					$this->md_surat_list->update_pb($id_pb, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('1', $id_pb, '4');

					//hapus semua semua tanda tangan jika ditolak
					// 	$this->md_surat_list->update_laporan_ttd($id_pb);

					//send notif wa
					$dataWa = [
						'namaSurat'     => 'Surat Biaya Perjalanan Dinas',
						'idSurat' 	    => $id_pb,
						'idPenolak'     => 23,
						'namaPenolak' 	=> '*Director of Corp Planning and Bussinees Management*'
					];
					$this->notifWaRejectPb($dataWa);

					$datapenggunanotifikasi 	= $this->md_pengguna->getById(23);
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 1;
					$datanotifikasi['idsurat'] = $id_pb;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = 23;
					$datanotifikasi['keterangan'] = 'Penolakan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/PB/' . $id_pb . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 1, $id_pb);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Pengajuan Biaya Dinas', 'Penolakan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "laporan_pb") {
			if ($param2 == "1") {
				if ($param3 == "persetujuan_ga") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['persetujuan_ga'] = 1;
					$this->md_surat_list->update_pb($id_pb, $data);

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pb,
						'idPenerima1' 	=> '107',
						'idPenerima2' 	=> '',
						'penerima' 	    => '_Head of Accounting and Tax_',
						'ttd_sebelum1' 	=> 'General Affair',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 2, 1, $dataWa);

					addLog('Update Pengajuan Biaya Dinas', 'Persetujuan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_1") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['laporan_ttd_1'] = 1;
					$this->md_surat_list->update_pb($id_pb, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('1', $id_pb, '3');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pb,
						'idPenerima1' 	=> 33,
						'idPenerima2' 	=> 109,
						'namaSurat' 	=> 'Laporan Surat Biaya Perjalanan Dinas',
						'penerima' 	    => '_General Manager_',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];

					$this->notifWaAprovPb(1, 1, $dataWa);

					addLog('Update Pengajuan Biaya Dinas', 'Persetujuan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_2") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['laporan_ttd_2'] = 1;
					$this->md_surat_list->update_pb($id_pb, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('1', $id_pb, '3');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pb,
						'idPenerima1' 	=> 23,
						'idPenerima2' 	=> 109,
						'namaSurat' 	=> 'Laporan Surat Biaya Perjalanan Dinas',
						'penerima' 	    => '_Director of Corp Planning and Bussinees Management_',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> ''
					];

					$this->notifWaAprovPb(1, 1, $dataWa);

					addLog('Update Pengajuan Biaya Dinas', 'Persetujuan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_3") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['laporan_ttd_3'] = 1;
					$this->md_surat_list->update_pb($id_pb, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('1', $id_pb, '3');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pb,
						'idPenerima1' 	=> 1,
						'idPenerima2' 	=> '',
						'namaSurat' 	=> 'Laporan Surat Biaya Perjalanan Dinas',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];

					$this->notifWaAprovPb(1, 2, $dataWa);

					//send notif wa
					$dataWaFi = [
						'id' 	        => $id_pb,
						'idPenerima1' 	=> '107',
						'idPenerima2' 	=> '',
						'namaSurat' 	=> 'Surat Laporan Biaya Perjalanan Dinas',
						'penerima' 	    => '_Finance Staff_',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];

					$this->notifWaAprov($param1, 1, 3, $dataWaFi);

					addLog('Update Pengajuan Biaya Dinas', 'Persetujuan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_1") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['laporan_ttd_1'] = 2;
					$this->md_surat_list->update_pb($id_pb, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('1', $id_pb, '4');

					//send notif wa
					$dataWa = [
						'namaSurat'     => 'Laporan Surat Biaya Perjalanan Dinas',
						'idSurat' 	    => $id_pb,
						'idPenolak'     => 106,
						'namaPenolak' 	=> '*Head of Accounting and Tax*'
					];
					$this->notifWaRejectPb($dataWa);

					addLog('Update Pengajuan Biaya Dinas', 'Penolakan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_2") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['laporan_ttd_2'] = 2;
					$this->md_surat_list->update_pb($id_pb, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('1', $id_pb, '4');

					//send notif wa
					$dataWa = [
						'namaSurat'     => 'Laporan Surat Biaya Perjalanan Dinas',
						'idSurat' 	    => $id_pb,
						'idPenolak'     => 33,
						'namaPenolak' 	=> '*General Manager*'
					];
					$this->notifWaRejectPb($dataWa);

					addLog('Update Pengajuan Biaya Dinas', 'Penolakan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_3") {
					$id_pb = decrypt($this->input->post('id_pb'));
					$data['laporan_ttd_3'] = 2;
					$this->md_surat_list->update_pb($id_pb, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('1', $id_pb, '4');

					//send notif wa
					$dataWa = [
						'namaSurat'     => 'Laporan Surat Biaya Perjalanan Dinas',
						'idSurat' 	    => $id_pb,
						'idPenolak'     => 23,
						'namaPenolak' 	=> '*Director of Corp Planning and Bussinees Management*'
					];
					$this->notifWaRejectPb($dataWa);

					addLog('Update Pengajuan Biaya Dinas', 'Penolakan Biaya Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "spp") {
			if ($param2 == "1") {
				if ($param3 == "ttd_1") {
					$id_spp = decrypt($this->input->post('id_spp'));
					$cekSpp = $this->md_surat_list->getSppById($id_spp);
					if (!empty($cekSpp) && $cekSpp[0]->aju_ttd1 == 1) {
						ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
					}
					$data['ttd1'] = 1;
					$this->md_surat_list->update_spp($id_spp, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('2', $id_spp, 1);

					$dataWa = [
						'id' => $id_spp,
						'idPenerima1' => 23,
						'idPenerima2' => 1,
						'namaSurat' => 'Surat Permintaan Pembayaran',
						'penerima' => '_Director of Corp Planning And Bussinees Management_',
						'ttd_sebelum1' => 'General Manager',
						'ttd_sebelum2' => '',
						'ttd_sebelum3' => ''
					];

					$this->notifWaAprovSpp(1, 1, $dataWa);

					$datapenggunanotifikasi 	= $this->md_pengguna->getById(23);
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 2;
					$datanotifikasi['idsurat'] = $id_spp;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = 23;
					$datanotifikasi['keterangan'] = 'Persetujuan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/spp/' . $id_spp . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 1, $id_pb);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();


					addLog('Update Permintaan Pembayaran', 'Persetujuan Permintaan Pembayaran');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_2") {
					$id_spp = decrypt($this->input->post('id_spp'));
					$cekSpp = $this->md_surat_list->getSppById($id_spp);
					if (!empty($cekSpp) && $cekSpp[0]->aju_ttd2 == 1) {
						ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
					}
					$data['ttd2'] = 1;
					$this->md_surat_list->update_spp($id_spp, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('2', $id_spp, 1);

					//ambil data pengaju
					$ambilDataPengaju = $this->md_surat_list->getSppById($id_spp);
					$namaPengaju = $ambilDataPengaju[0]->pengaju;
					$kode = $ambilDataPengaju[0]->kode;
					$perihal = $ambilDataPengaju[0]->perihal;
					$idpengaju = $ambilDataPengaju[0]->idPengaju;

					//send notif wa
					$dataWa = [
						'id' => $id_spp,
						'idPenerima1' => '54',
						'idPenerima2' => 1,
						'namaSurat' => 'Surat Permintaan Pembayaran',
						'penerima' => '_Director_',
						'ttd_sebelum1' => 'General Manager',
						'ttd_sebelum2' => 'Director of Corp Planning And Bussinees Management',
						'ttd_sebelum3' => ''
					];

					$this->notifWaAprovSpp(1, 1, $dataWa);

					$datapenggunanotifikasi 	= $this->md_pengguna->getById(54);
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 2;
					$datanotifikasi['idsurat'] = $id_spp;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = 54;
					$datanotifikasi['keterangan'] = 'Persetujuan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/spp/' . $id_spp . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 1, $id_pb);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Permintaan Pembayaran', 'Persetujuan Permintaan Pembayaran');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_3") {
					$id_spp = decrypt($this->input->post('id_spp'));
					$cekSpp = $this->md_surat_list->getSppById($id_spp);
					if (!empty($cekSpp) && $cekSpp[0]->aju_ttd3 == 1) {
						ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
					}
					$data['ttd3'] = 1;
					$this->md_surat_list->update_spp($id_spp, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('2', $id_spp, 1);

					//send notif wa
					$dataWa = [
						'id' => $id_spp,
						'idPenerima1' => 107,
						'idPenerima2' => '',
						'namaSurat' => 'Surat Permintaan Pembayaran',
						'penerima' => '_Staff Finance_',
						'ttd_sebelum1' => 'General Manager',
						'ttd_sebelum2' => 'Director of Corp Planning And Bussinees Management',
						'ttd_sebelum3' => 'Director'
					];

					// Notifikasi ke pengaju hanya jika pengaju bukan penerima Finance (107)
					$idpengaju = !empty($cekSpp) ? $cekSpp[0]->idPengaju : null;
					if (!empty($idpengaju) && $idpengaju != 107) {
						$this->notifWaAprovSpp(1, 2, $dataWa);
					}

					// Notifikasi ke Finance untuk proses pembayaran
					$this->notifWaAprovSpp(1, 1, $dataWa);

					$datapenggunanotifikasi 	= $this->md_pengguna->getById(107);
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 2;
					$datanotifikasi['idsurat'] = $id_spp;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = 107;
					$datanotifikasi['keterangan'] = 'Persetujuan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/spp/' . $id_spp . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 1, $id_pb);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Permintaan Pembayaran', 'Persetujuan Permintaan Pembayaran');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_1") {
					$id_spp = decrypt($this->input->post('id_spp'));
					$data['ttd1'] = 2;
					$this->md_surat_list->update_spp($id_spp, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('2', $id_spp, '4');

					//send notif wa
					$dataWa = [
						'idSurat' => $id_spp,
						'idPenolak' => sessPenggunaId(),
						'namaPenolak' => '*Head of Accounting and Finance*'
					];
					$this->notifWaReject('spp', $dataWa);

					$datapenggunanotifikasi 	= $this->md_pengguna->getById(sessPenggunaId());
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 2;
					$datanotifikasi['idsurat'] = $id_spp;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = sessPenggunaId();
					$datanotifikasi['keterangan'] = 'Penolakan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/spp/' . $id_spp . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 1, $id_pb);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Permintaan Pembayaran', 'Penolakan Permintaan Pembayaran');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_2") {
					$id_spp = decrypt($this->input->post('id_spp'));
					$data['ttd2'] = 2;
					$this->md_surat_list->update_spp($id_spp, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('2', $id_spp, '4');

					//send notif wa
					$dataWa = [
						'idSurat' => $id_spp,
						'idPenolak' => sessPenggunaId(),
						'namaPenolak' => '*General Manager*'
					];
					$this->notifWaReject('spp', $dataWa);

					$datapenggunanotifikasi 	= $this->md_pengguna->getById(sessPenggunaId());
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 2;
					$datanotifikasi['idsurat'] = $id_spp;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = sessPenggunaId();
					$datanotifikasi['keterangan'] = 'Penolakan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/spp/' . $id_spp . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 1, $id_pb);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Permintaan Pembayaran', 'Penolakan Permintaan Pembayaran');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_3") {
					$id_spp = decrypt($this->input->post('id_spp'));
					$data['ttd3'] = 2;
					$this->md_surat_list->update_spp($id_spp, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('2', $id_spp, '4');

					//send notif wa
					$dataWa = [
						'idSurat' => $id_spp,
						'idPenolak' => sessPenggunaId(),
						'namaPenolak' => '*Director*'
					];
					$this->notifWaReject('spp', $dataWa);

					$datapenggunanotifikasi 	= $this->md_pengguna->getById(sessPenggunaId());
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 2;
					$datanotifikasi['idsurat'] = $id_spp;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = sessPenggunaId();
					$datanotifikasi['keterangan'] = 'Penolakan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/spp/' . $id_spp . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 1, $id_pb);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();


					addLog('Update Permintaan Pembayaran', 'Penolakan Permintaan Pembayaran');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "gc") {
			if ($param2 == "1") {
				if ($param3 == "ttd_1") {
					$id_gc = decrypt($this->input->post('id_gc'));
					$data['pengajuan_ttd_1'] = 1;
					$this->md_surat_list->update_gc($id_gc, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('3', $id_gc, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_gc,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> 'General Affair',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];

					$this->notifWaAprov($param1, 1, 2, $dataWa);

					$datapenggunanotifikasi = $this->md_pengguna->getById($this->input->post('idpengaju'));
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 3;
					$datanotifikasi['idsurat'] = $id_gc;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = $this->input->post('idpengaju');
					$datanotifikasi['keterangan'] = 'Persetujuan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/gc/' . $id_gc . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 3, $id_gc);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Pengajuan Limit Grab', 'Persetujuan Pengajuan Limit Grab');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_1") {
					$id_gc = decrypt($this->input->post('id_gc'));
					$data['pengajuan_ttd_1'] = 2;
					$this->md_surat_list->update_gc($id_gc, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('3', $id_gc, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id_gc,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*General Affair*'
					];
					$this->notifWaReject($param1, $dataWa);

					$datapenggunanotifikasi = $this->md_pengguna->getById($this->input->post('idpengaju'));
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					$datanotifikasi['jenis'] = 3;
					$datanotifikasi['idsurat'] = $id_gc;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = $this->input->post('idpengaju');
					$datanotifikasi['keterangan'] = 'Penolakan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/gc/' . $id_gc . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 3, $id_gc);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Pengajuan Limit Grab', 'Penolakan Pengajuan Limit Grab');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "pbok") {
			if ($param2 == "4") {
				if ($param3 == "ttd_1") {
					$id_pbok = decrypt($this->input->post('id_pbok'));
					$data['pengajuan_ttd_1'] = 1;
					$this->md_surat_list->update_pbok($id_pbok, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('4', $id_pbok, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pbok,
						'idPenerima1' 	=> '33',
						'idPenerima2' 	=> '109',
						'penerima' 	    => '*General Manager*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 1, $dataWa);

					$datapenggunanotifikasi = $this->md_pengguna->getById(33);
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					//surat/show/detail_surat/pbok/700/1
					$datanotifikasi['jenis'] = 4;
					$datanotifikasi['idsurat'] = $id_pbok;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = 33;
					$datanotifikasi['keterangan'] = 'Persetujuan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/pbok/' . $id_pbok . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 4, $id_pbok);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Pengajuan PBOK', 'Persetujuan Pengajuan PBOK');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_2") {
					# code...
					$id_pbok = decrypt($this->input->post('id_pbok'));
					$data['ttd_2'] = 1;
					$this->md_surat_list->update_pbok($id_pbok, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('4', $id_pbok, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pbok,
						'idPenerima1' 	=> '23',
						'idPenerima2' 	=> '109',
						'penerima' 	    => '*Director of Corp Planning and Bussinees Management*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 1, $dataWa);

					$datapenggunanotifikasi = $this->md_pengguna->getById(23);
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					//surat/show/detail_surat/pbok/700/1
					$datanotifikasi['jenis'] = 4;
					$datanotifikasi['idsurat'] = $id_pbok;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = 23;
					$datanotifikasi['keterangan'] = 'Persetujuan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/pbok/' . $id_pbok . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 4, $id_pbok);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Pengajuan PBOK', 'Persetujuan Pengajuan PBOK');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_3") {
					# code...
					$id_pbok = decrypt($this->input->post('id_pbok'));
					$data['ttd_3'] = 1;
					$this->md_surat_list->update_pbok($id_pbok, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('4', $id_pbok, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pbok,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];
					$this->notifWaAprov($param1, 1, 2, $dataWa);

					//send notif wa
					$dataWaFi = [
						'id' 	        => $id_pbok,
						'idPenerima1' 	=> '107',
						'idPenerima2' 	=> '',
						'namaSurat' 	=> 'Surat Biaya Perjalanan Dinas',
						'penerima' 	    => '*Head of Accounting and Tax*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];
					$this->notifWaAprov($param1, 1, 3, $dataWaFi);

					$datapenggunanotifikasi = $this->md_pengguna->getById(107);
					$nope           = $datapenggunanotifikasi[0]->no_hp;
					$email           = $datapenggunanotifikasi[0]->email;

					//surat/show/detail_surat/pbok/700/1
					$datanotifikasi['jenis'] = 4;
					$datanotifikasi['idsurat'] = $id_pbok;
					$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
					$datanotifikasi['id_pengguna'] = 107;
					$datanotifikasi['keterangan'] = 'Persetujuan Surat ' . $this->input->post('kodesurat');
					$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/pbok/' . $id_pbok . '/1');
					$datanotifikasi['status'] = 0;
					$datanotifikasi['nohp'] = $nope;
					$datanotifikasi['email'] = $email;
					$this->md_surat_list->NotifikasiNonAktif(sessPenggunaId(), 4, $id_pbok);
					$this->md_surat_list->addNotifikasi($datanotifikasi);
					$this->md_surat_list->NotifikasiNonAktifExpired();

					addLog('Update Pengajuan PBOK', 'Persetujuan Pengajuan PBOK');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_1") {
					$id_pbok = decrypt($this->input->post('id_pbok'));
					$data['pengajuan_ttd_1'] = 2;
					$this->md_surat_list->update_pbok($id_pbok, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('4', $id_pbok, '4');

					//send notif wa
					//$dataWa = [
					//'idSurat' 	    => $id_pbok,
					//'idPenolak'     => sessPenggunaId(),
					//'namaPenolak' 	=> '*Finance Staff*'
					//];
					//$this->notifWaReject($param1, $dataWa);


					addLog('Update Pengajuan PBOK', 'Penolakan Pengajuan PBOK');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_2") {
					$id_pbok = decrypt($this->input->post('id_pbok'));
					$data['ttd_2'] = 2;
					$this->md_surat_list->update_pbok($id_pbok, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('4', $id_pbok, '4');

					//send notif wa
					//$dataWa = [
					//'idSurat' 	    => $id_ppa,
					//'idPenolak'     => sessPenggunaId(),
					//'namaPenolak' 	=> '*General Manager*'
					//];
					//$this->notifWaReject($param1, $dataWa);

					addLog('Persetujuan Pengajuan PBOK', 'Penolakan Pengajuan PBOK');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_3") {
					$id_pbok = decrypt($this->input->post('id_pbok'));
					$data['ttd_3'] = 2;
					$this->md_surat_list->update_pbok($id_pbok, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('4', $id_pbok, '4');

					//send notif wa
					//$dataWa = [
					//'idSurat' 	    => $id_ppa,
					//'idPenolak'     => sessPenggunaId(),
					//'namaPenolak' 	=> '*Director of Corp Planning & Bussinees Management*'
					//];
					//$this->notifWaReject($param1, $dataWa);

					addLog('Persetujuan Pengajuan PBOK', 'Penolakan Pengajuan PBOK');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "pkk") {
			if ($param2 == "1") {
				if ($param3 == "ttd_1") {
					$id_pkk = decrypt($this->input->post('id_pkk'));
					$data['pengajuan_ttd_1'] = 1;
					$this->md_surat_list->update_pkk($id_pkk, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('5', $id_pkk, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pkk,
						'idPenerima1' 	=> '33',
						'idPenerima2' 	=> '109',
						'penerima' 	    => '*General Manager*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 1, $dataWa);

					addLog('Update Pengajuan Klaim Kas', 'Persetujuan Pengajuan Klaim Kas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_2") {
					# code...
					$id_pkk = decrypt($this->input->post('id_pkk'));
					$data['ttd_2'] = 1;
					$this->md_surat_list->update_pkk($id_pkk, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('5', $id_pkk, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pkk,
						'idPenerima1' 	=> '23',
						'idPenerima2' 	=> '109',
						'penerima' 	    => '*Director of Corp Planning and Bussinees Management*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 1, $dataWa);

					addLog('Update Pengajuan Klaim Kas', 'Persetujuan Pengajuan Klaim Kas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_3") {
					# code...
					$id_pkk = decrypt($this->input->post('id_pkk'));
					$data['ttd_3'] = 1;
					$this->md_surat_list->update_pkk($id_pkk, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('5', $id_pkk, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pkk,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];
					$this->notifWaAprov($param1, 1, 2, $dataWa);

					//send notif wa
					$dataWaFi = [
						'id' 	        => $id_pkk,
						'idPenerima1' 	=> '107',
						'idPenerima2' 	=> '',
						'namaSurat' 	=> 'Surat Pengajuan Klaim Kas',
						'penerima' 	    => '*Head of Accounting and Tax*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];
					$this->notifWaAprov($param1, 1, 3, $dataWaFi);

					addLog('Update Pengajuan Limit GoCorp', 'Persetujuan Pengajuan Limit GoCorp');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_1") {
					$id_pkk = decrypt($this->input->post('id_pkk'));
					$data['pengajuan_ttd_1'] = 2;
					$this->md_surat_list->update_pkk($id_pkk, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('5', $id_pkk, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id_pkk,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*Head of Accounting and Tax*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Limit GoCorp', 'Penolakan Pengajuan Limit GoCorp');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_2") {
					$id_pkk = decrypt($this->input->post('id_pkk'));
					$data['ttd_2'] = 2;
					$this->md_surat_list->update_pkk($id_pkk, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('5', $id_pkk, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id_pkk,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*General Manager*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Limit GoCorp', 'Penolakan Pengajuan Limit GoCorp');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_3") {
					$id_pkk = decrypt($this->input->post('id_pkk'));
					$data['ttd_3'] = 2;
					$this->md_surat_list->update_pkk($id_pkk, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('5', $id_pkk, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id_pkk,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*Director of Corp Planning and Bussinees Management*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Limit GoCorp', 'Penolakan Pengajuan Limit GoCorp');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "pkketoll") {
			if ($param2 == "1") {
				if ($param3 == "ttd_1") {
					$id_pkk = decrypt($this->input->post('id_pkk'));
					$data['pengajuan_ttd_1'] = 1;
					$this->md_surat_list->update_pkketoll($id_pkk, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('20', $id_pkk, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pkk,
						'idPenerima1' 	=> '33',
						'idPenerima2' 	=> '109',
						'penerima' 	    => '*General Manager*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 1, $dataWa);

					//CEK CEK

					addLog('Update Pengajuan Klaim Kas E-Toll', 'Persetujuan Pengajuan Klaim Kas E-Toll');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_2") {
					# code...
					$id_pkk = decrypt($this->input->post('id_pkk'));
					$data['ttd_2'] = 1;
					$this->md_surat_list->update_pkketoll($id_pkk, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('20', $id_pkk, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pkk,
						'idPenerima1' 	=> '23',
						'idPenerima2' 	=> '109',
						'penerima' 	    => '*Director of Corp Planning and Bussinees Management*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 1, $dataWa);

					addLog('Update Pengajuan Klaim Kas E-Toll', 'Persetujuan Pengajuan Klaim Kas E-Toll');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_3") {
					# code...
					$id_pkk = decrypt($this->input->post('id_pkk'));
					$data['ttd_3'] = 1;
					$this->md_surat_list->update_pkketoll($id_pkk, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('20', $id_pkk, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_pkk,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];
					$this->notifWaAprov($param1, 1, 2, $dataWa);

					//send notif wa
					$dataWaFi = [
						'id' 	        => $id_pkk,
						'idPenerima1' 	=> '107',
						'idPenerima2' 	=> '',
						'namaSurat' 	=> 'Surat Pengajuan Klaim Kas E-Toll',
						'penerima' 	    => '*Head of Accounting and Tax*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];
					$this->notifWaAprov($param1, 1, 3, $dataWaFi);

					addLog('Update Pengajuan Klaim Kas E-Toll', 'Persetujuan Pengajuan Klaim Kas E-Toll');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_1") {
					$id_pkk = decrypt($this->input->post('id_pkk'));
					$data['pengajuan_ttd_1'] = 2;
					$this->md_surat_list->update_pkk($id_pkk, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('20', $id_pkk, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id_pkk,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*Head of Accounting and Tax*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Limit GoCorp', 'Penolakan Pengajuan Limit GoCorp');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_2") {
					$id_pkk = decrypt($this->input->post('id_pkk'));
					$data['ttd_2'] = 2;
					$this->md_surat_list->update_pkk($id_pkk, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('20', $id_pkk, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id_pkk,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*General Manager*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Limit GoCorp', 'Penolakan Pengajuan Limit GoCorp');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_3") {
					$id_pkk = decrypt($this->input->post('id_pkk'));
					$data['ttd_3'] = 2;
					$this->md_surat_list->update_pkk($id_pkk, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('20', $id_pkk, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id_pkk,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*Director of Corp Planning and Bussinees Management*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Limit GoCorp', 'Penolakan Pengajuan Limit GoCorp');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "kg") {
			if ($param2 == "1") {
				if ($param3 == "persetujuan_ga") {
					$id = decrypt($this->input->post('id_kg'));
					$data['persetujuan_ga'] = 1;
					$this->md_surat_list->update_kg($id, $data);

					//send notif wa
					$dataWa = [
						'id' 	        => $id,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => 'General Manager',
						'ttd_sebelum1' 	=> 'General Affair',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 1, $dataWa);

					addLog('Update Pengajuan Kunjungan Gudang', 'Persetujuan Pengajuan Kunjungan Gudang');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_kg'));
					$data['ttd_3'] = 1;
					$this->md_surat_list->update_kg($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('6', $id, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> 'General Affair',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 2, $dataWa);

					//send notif WA to Security
					$dataWa = [
						'id' 	        => $id,
						'idPenerima1' 	=> '724',
						'idPenerima2' 	=> '',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> 'General Affair',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 4, $dataWa);

					addLog('Update Pengajuan Kunjungan Gudang', 'Persetujuan Pengajuan Kunjungan Gudang');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "persetujuan_laporan") {
					$id = decrypt($this->input->post('id_kg'));

					//update status surat
					$this->md_surat_list->update_surat_list('6', $id, '3');

					//send notif wa
					$dataWa = [
						'id' 	        => $id,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> 'General Affair',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov('lkg', 1, 2, $dataWa);

					addLog('Update Pengajuan Kunjungan Gudang', 'Persetujuan Pengajuan Kunjungan Gudang');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "persetujuan_ga") {
					$id = decrypt($this->input->post('id_kg'));
					$data['persetujuan_ga'] = 2;
					$this->md_surat_list->update_kg($id, $data);

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*General Affair*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Kunjungan Gudang', 'Penolakan Pengajuan Kunjungan Gudang');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_kg'));
					$data['ttd_3'] = 2;
					$this->md_surat_list->update_kg($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('6', $id, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*General Manager*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Kunjungan Gudang', 'Penolakan Pengajuan Kunjungan Gudang');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "ppa") {
			if ($param2 == "1") {
				if ($param3 == "ttd_1") {
					$id_ppa = decrypt($this->input->post('id_ppa'));
					$data['pengajuan_ttd_1'] = 1;
					$this->md_surat_list->update_ppa($id_ppa, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('7', $id_ppa, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_ppa,
						'idPenerima1' 	=> '33',
						'idPenerima2' 	=> '109',
						'penerima' 	    => '*General Manager*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 1, $dataWa);

					addLog('Update Pengajuan Pembelian dan Pemeliharaan Aset', 'Persetujuan Pengajuan Pembelian dan Pemeliharaan Aset');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_2") {
					# code...
					$id_ppa = decrypt($this->input->post('id_ppa'));
					$data['ttd_2'] = 1;
					$this->md_surat_list->update_ppa($id_ppa, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('7', $id_ppa, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_ppa,
						'idPenerima1' 	=> '23',
						'idPenerima2' 	=> '109',
						'penerima' 	    => '*Director of Corp Planning and Bussinees Management*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 1, $dataWa);

					addLog('Update Pengajuan Pembelian dan Pemeliharaan Aset', 'Persetujuan Pengajuan Pembelian dan Pemeliharaan Aset');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_3") {
					# code...
					$id_ppa = decrypt($this->input->post('id_ppa'));
					$data['ttd_3'] = 1;
					$this->md_surat_list->update_ppa($id_ppa, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('7', $id_ppa, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_ppa,
						'idPenerima1' 	=> '54',
						'idPenerima2' 	=> '109',
						'penerima' 	    => '*Director*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];
					$this->notifWaAprov($param1, 1, 1, $dataWa);

					addLog('Update Pengajuan Pembelian dan Pemeliharaan Aset', 'Persetujuan Pengajuan Pembelian dan Pemeliharaan Aset');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_4") {
					# code...
					$id_ppa = decrypt($this->input->post('id_ppa'));
					$data['ttd_4'] = 1;
					$this->md_surat_list->update_ppa($id_ppa, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('7', $id_ppa, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_ppa,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];
					$this->notifWaAprov($param1, 1, 2, $dataWa);

					//send notif wa
					$dataWaFi = [
						'id' 	        => $id_ppa,
						'idPenerima1' 	=> '70',
						'idPenerima2' 	=> '714',
						'namaSurat' 	=> 'Surat Pengajuan Pembelian dan Pemeliharaan Aset',
						'penerima' 	    => '*Head of Accounting and Tax*',
						'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> 'Director of Corp Planning and Bussinees Management'
					];
					$this->notifWaAprov($param1, 2, 3, $dataWaFi);

					addLog('Update Pengajuan Pembelian dan Pemeliharaan Aset', 'Persetujuan Pengajuan Pembelian dan Pemeliharaan Aset');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_1") {
					$id_ppa = decrypt($this->input->post('id_ppa'));
					$data['pengajuan_ttd_1'] = 2;
					$this->md_surat_list->update_ppa($id_ppa, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('7', $id_ppa, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id_ppa,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*Head of Accounting and Tax*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Pembelian dan Pemeliharaan Aset', 'Penolakan Pengajuan Pembelian dan Pemeliharaan Aset');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_2") {
					$id_ppa = decrypt($this->input->post('id_ppa'));
					$data['ttd_2'] = 2;
					$this->md_surat_list->update_ppa($id_ppa, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('7', $id_ppa, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id_ppa,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*General Manager*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Persetujuan Pengajuan Pembelian dan Pemeliharaan Aset', 'Penolakan Pengajuan Pembelian dan Pemeliharaan Aset');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_3") {
					$id_ppa = decrypt($this->input->post('id_ppa'));
					$data['ttd_3'] = 2;
					$this->md_surat_list->update_ppa($id_ppa, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('7', $id_ppa, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id_ppa,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*Director of Corp Planning and Bussinees Management*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Persetujuan Pengajuan Pembelian dan Pemeliharaan Aset', 'Penolakan Pengajuan Pembelian dan Pemeliharaan Aset');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_4") {
					$id_ppa = decrypt($this->input->post('id_ppa'));
					$data['ttd_4'] = 2;
					$this->md_surat_list->update_ppa($id_ppa, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('7', $id_ppa, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id_ppa,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*Director*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Persetujuan Pengajuan Pembelian dan Pemeliharaan Aset', 'Penolakan Pengajuan Pembelian dan Pemeliharaan Aset');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "approval") {
			if ($param2 == "1") {
				if ($param3 == "ttd_1") {
					$post = array();
					foreach ($_POST as $key => $value) {
						$post[$key] = decrypt($this->input->post($key));
						$datadetailapproval = $this->md_surat_list->getDetailApprovalModalApproval($post[$key]);
						if (count($datadetailapproval) <= 0) {
							ajaxReturnDie('error', 'Jenis Persetujuan Approval Harga tidak boleh kosong..!!'); //21072023
						} else {
							if (sessPenggunaId() == 54) {
								$id_approval = decrypt($this->input->post('id_approval'));
								$data['ttd_1'] = 1;
								$this->md_surat_list->update_approval($id_approval, $data);

								//update status surat
								$this->md_surat_list->update_surat_list('8', $id_approval, '1');

								//send notif wa
								$dataWa = [
									'id' 	        => $id_approval,
									'idPenerima1' 	=> '54',
									'idPenerima2' 	=> '72',
									'penerima' 	    => '*Director of Corp Planning and Bussinees Management*',
									'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
									'ttd_sebelum2' 	=> '',
									'ttd_sebelum3' 	=> ''
								];
								$this->notifWaAprov($param1, 2, 1, $dataWa);

								//send notif wa
								$dataWa = [
									'id' 	        => $id_approval,
									'idPenerima1' 	=> '23',
									'idPenerima2' 	=> '72',
									'penerima' 	    => '*Director of Corp Planning and Bussinees Management*',
									'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
									'ttd_sebelum2' 	=> '',
									'ttd_sebelum3' 	=> ''
								];

								$this->notifWaAprov($param1, 1, 1, $dataWa);

								//send notif wa
								$dataWa = [
									'id' 	        => $id_approval,
									'idPenerima1' 	=> '107',
									'idPenerima2' 	=> '72',
									'penerima' 	    => '*Head of Accounting and Tax*',
									'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
									'ttd_sebelum2' 	=> '',
									'ttd_sebelum3' 	=> ''
								];

								$this->notifWaAprov($param1, 1, 1, $dataWa);

								// $dataMail = [
								// 		'pengaju' 	=> '',
								//         'email' 	=> 'silviamiftaviana30@gmail.com'
								// ];
								// emailSuratAprovAll($dataMail);
								// var_dump( $dataMail);
								// die;

								addLog('Update Pengajuan Surat Approval', 'Persetujuan Pengajuan Surat Approval');
								ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
							} else {
								$id_approval = decrypt($this->input->post('id_approval'));
								$data['pengajuan_ttd_1'] = 1;
								$this->md_surat_list->update_approval($id_approval, $data);

								//update status surat
								$this->md_surat_list->update_surat_list('8', $id_approval, '1');

								// Cek apakah pengajuan memiliki barang Modal 2 atau Modal 3
								$modal2 = $this->md_surat_list->countApprovalModal($id_approval, 2)->num_rows();
								$modal3 = $this->md_surat_list->countApprovalModal($id_approval, 3)->num_rows();

								if ($modal2 > 0 || $modal3 > 0) {
									// Jika ada modal 2 atau modal 3, kirim notif ke Bu Mei (Director of Corp Planning)
									$dataWa = [
										'id' 	        => $id_approval,
										'idPenerima1' 	=> '23',
										'idPenerima2' 	=> '72',
										'penerima' 	    => '*Director of Corp Planning and Bussinees Management*',
										'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
										'ttd_sebelum2' 	=> '',
										'ttd_sebelum3' 	=> ''
									];
									$this->notifWaAprov($param1, 1, 1, $dataWa);
								} else {
									// Jika HANYA Modal 1 (atau Modal 0/1), persetujuan selesai -> kirim notif ke Pengaju/CRO
									$dataWa = [
										'id' 	        => $id_approval,
										'idPenerima1' 	=> '72',
										'idPenerima2' 	=> '',
										'namaSurat' 	=> 'Surat Approval Harga',
										'penerima' 	    => '*Customer Relation Officer*',
										'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
										'ttd_sebelum2' 	=> '',
										'ttd_sebelum3' 	=> ''
									];
									$this->notifWaAprov($param1, 1, 2, $dataWa);
								}

								addLog('Update Pengajuan Surat Approval', 'Persetujuan Pengajuan Surat Approval');
								ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
							}
						}
					}
				} else if ($param3 == "ttd_2") {
					$id_approval = decrypt($this->input->post('id_approval'));
					$data['ttd_2'] = 1;
					$this->md_surat_list->update_approval($id_approval, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('8', $id_approval, 1);

					//Kondisi jika modal 3 baru kirim notif ke pak Bob (Director)
					$modal3 = $this->md_surat_list->countApprovalModal($id_approval, 3)->num_rows();
					if ($modal3 > 0) {
						//send notif wa ke Director
						$dataWa = [
							'id' 	        => $id_approval,
							'idPenerima1' 	=> '54',
							'idPenerima2' 	=> '72',
							'namaSurat' 	=> 'Surat Approval Harga',
							'penerima' 	    => '*Director*',
							'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
							'ttd_sebelum2' 	=> 'Director of Corp Planning and Bussinees Management',
							'ttd_sebelum3' 	=> ''
						];

						$this->notifWaAprov($param1, 2, 1, $dataWa);
					} else {
						// Jika HANYA Modal 2 (tanpa Modal 3), persetujuan selesai sampai Director of Corp Planning, notifikasi selesai ke pengaju / CRO
						$dataWa = [
							'id' 	        => $id_approval,
							'idPenerima1' 	=> '72',
							'idPenerima2' 	=> '',
							'namaSurat' 	=> 'Surat Approval Harga',
							'penerima' 	    => '*Customer Relation Officer*',
							'ttd_sebelum1' 	=> 'Head of Accounting and Tax',
							'ttd_sebelum2' 	=> 'Director of Corp Planning and Bussinees Management',
							'ttd_sebelum3' 	=> ''
						];

						$this->notifWaAprov($param1, 1, 2, $dataWa);
					}

					addLog('Update Pengajuan Surat Approval', 'Persetujuan Pengajuan Surat Approval');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_gm") {
					$id_approval = decrypt($this->input->post('id_approval'));
					$data['ttd_gm'] = 1;
					$this->md_surat_list->update_approval($id_approval, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('8', $id_approval, 1);


					//send notif wa
					$dataWa = [
						'id' 	        => $id_approval,
						'idPenerima1' 	=> '107',
						'idPenerima2' 	=> '72',
						'namaSurat' 	=> 'Surat Approval Harga',
						'penerima' 	    => '*Head of Accounting and Tax*',
						'ttd_sebelum1' 	=> 'General Manager',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];

					$this->notifWaAprov($param1, 1, 1, $dataWa);


					addLog('Update Permintaan Pembayaran', 'Persetujuan Permintaan Pembayaran');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_1") {
					$id_approval = decrypt($this->input->post('id_approval'));
					$data['pengajuan_ttd_1'] = 2;
					$this->md_surat_list->update_approval($id_approval, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('8', $id_approval, '4 ');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id_approval,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*Head of Accounting and Tax*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Approval Harga', 'Penolakan Pengajuan Approval Harga');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_2") {
					$id_approval = decrypt($this->input->post('id_approval'));
					$data['ttd_2'] = 2;
					$this->md_surat_list->update_approval($id_approval, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('8', $id_approval, '4 ');

					// //send notif wa
					$dataWa = [
						'idSurat' 	    => $id_approval,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*Director of Corp Planning and Bussinees Management*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Approval Harga', 'Penolakan Pengajuan Approval Harga');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_gm") {
					$id_approval = decrypt($this->input->post('id_approval'));
					$data['ttd_gm'] = 2;
					$this->md_surat_list->update_approval($id_approval, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('8', $id_approval, '4 ');

					// //send notif wa
					$dataWa = [
						'idSurat' 	    => $id_approval,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*General Manager*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Approval Harga', 'Penolakan Pengajuan Approval Harga');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "pd") {
			if ($param2 == "1") {
				if ($param3 == "persetujuan_ga") {
					$id = decrypt($this->input->post('id_pd'));
					$data['persetujuan_ga'] = 1;
					$this->md_surat_list->update_pd($id, $data);


					//send notif wa
					$dataWa = [
						'id' 	        => $id,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => 'General Manager',
						'ttd_sebelum1' 	=> 'General Affair',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 1, $dataWa);

					addLog('Update Pengajuan Permintaan Dinas', 'Persetujuan Pengajuan Permintaan Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_pd'));
					$data['ttd_3'] = 1;
					$this->md_surat_list->update_pd($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('9', $id, '1');


					// //send notif wa
					// $dataWa = [
					// 	'id' 	        => $id,
					//     'idPenerima1' 	=> '',
					//     'idPenerima2' 	=> '',
					// 	'penerima' 	    => '',
					// 	'ttd_sebelum1' 	=> 'General Affair',
					// 	'ttd_sebelum2' 	=> 'General Manager',
					// 	'ttd_sebelum3' 	=> ''
					// ];
					// $this->notifWaAprov($param1, 1, 2, $dataWa);

					addLog('Update Pengajuan Permintaan Dinas', 'Persetujuan Pengajuan Permintaan Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "persetujuan_ga") {
					$id = decrypt($this->input->post('id_pd'));
					$data['persetujuan_ga'] = 2;
					$this->md_surat_list->update_pd($id, $data);

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*General Affair*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Permintaan Dinas', 'Penolakan Pengajuan Permintaan Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_pd'));
					$data['ttd_3'] = 2;
					$this->md_surat_list->update_pd($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('9', $id, '4');

					//send notif wa
					// $dataWa = [
					//     'idSurat' 	    => $id,
					// 	'idPenolak'     => sessPenggunaId(),
					// 	'namaPenolak' 	=> '*General Manager*'
					// ];
					// $this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Permintaan Dinas', 'Penolakan Pengajuan Permintaan Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "pd_teknisi") {
			if ($param2 == "1") {
				if ($param3 == "persetujuan_ga") {
					$id = decrypt($this->input->post('id_pd'));
					$data['persetujuan_ga'] = 1;
					$this->md_surat_list->updatesuratdinasteknisi($id, $data);

					//send notif wa
					$dataWa = [
						'id' 	        => $id,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'namaSurat' 	=> 'Surat Permintaan Dinas Teknisi',
						'penerima' 	    => '_General Manager_',
						'ttd_sebelum1' 	=> 'General Affair',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprovPdt(1, 1, $dataWa);

					addLog('Update Pengajuan Permintaan Dinas', 'Persetujuan Pengajuan Permintaan Dinas Teknisi');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_pd'));
					$data['ttd_3'] = 1;
					$this->md_surat_list->updatesuratdinasteknisi($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('11', $id, '1');

					// //send notif wa
					// $dataWa = [
					// 	'id' 	        => $id,
					//     'idPenerima1' 	=> '',
					//     'idPenerima2' 	=> '',
					// 	'penerima' 	    => '',
					// 	'ttd_sebelum1' 	=> 'General Affair',
					// 	'ttd_sebelum2' 	=> 'General Manager',
					// 	'ttd_sebelum3' 	=> ''
					// ];
					// $this->notifWaAprov($param1, 1, 2, $dataWa);

					addLog('Update Pengajuan Permintaan Dinas', 'Persetujuan Pengajuan Permintaan Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "persetujuan_ga") {
					$id = decrypt($this->input->post('id_pd'));
					$data['persetujuan_ga'] = 2;
					$this->md_surat_list->updatesuratdinasteknisi($id, $data);

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*General Affair*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Permintaan Dinas', 'Penolakan Pengajuan Permintaan Dinas Teknisi');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_pd'));
					$data['ttd_3'] = 2;
					$this->md_surat_list->updatesuratdinasteknisi($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('11', $id, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*General Manager*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Permintaan Dinas', 'Penolakan Pengajuan Permintaan Dinas Teknisi');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "pd_karyawan") {
			if ($param2 == "1") {
				if ($param3 == "persetujuan_ga") {
					$id = decrypt($this->input->post('id_pd'));
					$data['persetujuan_ga'] = 1;
					$this->md_surat_list->update_pd($id, $data);


					//send notif wa
					$dataWa = [
						'id' 	        => $id,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => 'General Manager',
						'ttd_sebelum1' 	=> 'General Affair',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];

					$this->notifWaAprov($param1, 1, 1, $dataWa);

					addLog('Update Pengajuan Permintaan Dinas', 'Persetujuan Pengajuan Permintaan Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_pd'));
					$data['ttd_3'] = 1;
					$this->md_surat_list->update_pd($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('12', $id, '1');

					// //send notif wa
					// $dataWa = [
					// 	'id' 	        => $id,
					//     'idPenerima1' 	=> '',
					//     'idPenerima2' 	=> '',
					// 	'penerima' 	    => '',
					// 	'ttd_sebelum1' 	=> 'General Affair',
					// 	'ttd_sebelum2' 	=> 'General Manager',
					// 	'ttd_sebelum3' 	=> ''
					// ];
					// $this->notifWaAprov($param1, 1, 2, $dataWa);

					addLog('Update Pengajuan Permintaan Dinas', 'Persetujuan Pengajuan Permintaan Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "persetujuan_ga") {
					$id = decrypt($this->input->post('id_pd'));
					$data['persetujuan_ga'] = 2;
					$this->md_surat_list->update_pd($id, $data);

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*General Affair*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Permintaan Dinas', 'Penolakan Pengajuan Permintaan Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_pd'));
					$data['ttd_3'] = 2;
					$this->md_surat_list->update_pd($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('12', $id, '4');

					//send notif wa
					// $dataWa = [
					//     'idSurat' 	    => $id,
					// 	'idPenolak'     => sessPenggunaId(),
					// 	'namaPenolak' 	=> '*General Manager*'
					// ];
					// $this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Permintaan Dinas', 'Penolakan Pengajuan Permintaan Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "sd") {
			if ($param2 == "1") {
				if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_sd'));
					$data['ttd_3'] = 1;
					$this->md_surat_list->update_sd($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('10', $id, '1');

					// //send notif wa
					$dataWa = [
						'id' 	        => $id,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> '',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 2, $dataWa);

					//send notif WA to Director
					$dataWa = [
						'id' 	        => $id,
						'idPenerima1' 	=> '54',
						'idPenerima2' 	=> '',
						'penerima' 	    => 'Director',
						'ttd_sebelum1' 	=> '',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> ''
					];

					$this->notifWaAprov($param1, 1, 5, $dataWa);

					// 1. Notif WhatsApp ke Staff Accounting
					$dataWaAcc = [
						'id' 	        => $id,
						'idPenerima1' 	=> '714',
						'idPenerima2' 	=> '',
						'penerima' 	    => '_Staff Accounting_',
						'ttd_sebelum1' 	=> '',
						'ttd_sebelum2' 	=> 'General Manager',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 1, $dataWaAcc);

					// 2. Notif Lonceng Sistem Web ke Staff Accounting
					$datapenggunanotifikasi = $this->md_pengguna->getById(714);
					if (!empty($datapenggunanotifikasi)) {
						$nope           = $datapenggunanotifikasi[0]->no_hp;
						$email          = $datapenggunanotifikasi[0]->email;

						$datanotifikasi['jenis'] = 10; // 10 adalah kode status Surat Dinas
						$datanotifikasi['idsurat'] = $id;
						$datanotifikasi['idpenggunaakses'] = sessPenggunaId();
						$datanotifikasi['id_pengguna'] = 714;
						$datanotifikasi['keterangan'] = 'Persetujuan Surat Dinas - Mohon Persiapkan Biaya';
						$datanotifikasi['link'] = encryptvym('surat/show/detail_surat/sd/' . $id . '/1');
						$datanotifikasi['status'] = 0;
						$datanotifikasi['nohp'] = $nope;
						$datanotifikasi['email'] = $email;

						$this->md_surat_list->addNotifikasi($datanotifikasi);
					}
					// ==================================================

					addLog('Update Surat Dinas', 'Persetujuan Pengajuan Surat Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_sd'));
					$data['ttd_3'] = 2;
					$this->md_surat_list->update_sd($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('10', $id, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '*General Manager*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Surat Dinas', 'Penolakan Surat Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "sd_teknisi") {
			if ($param2 == "1") {
				if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_sd'));
					$data['ttd_3'] = 1;
					$this->md_surat_list->update_sdt($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('10', $id, '1');

					// //send notif wa
					//       $dataWa = [
					//          			'id' 	        => $id,
					//                     'idPenerima1' 	=> '',
					//                     'idPenerima2' 	=> '',
					//          			'penerima' 	    => '',
					//          			'ttd_sebelum1' 	=> '',
					//          			'ttd_sebelum2' 	=> 'General Manager',
					//          			'ttd_sebelum3' 	=> ''
					//                 ];
					// 	$this->notifWaAprov($param1, 1, 2, $dataWa);

					//send notif WA to Director
					//       $dataWa = [
					//          			'id' 	        => $id,
					//                     'idPenerima1' 	=> '54',
					//                     'idPenerima2' 	=> '',
					//          			'penerima' 	    => 'Director',
					//          			'ttd_sebelum1' 	=> '',
					//          			'ttd_sebelum2' 	=> 'General Manager',
					//          			'ttd_sebelum3' 	=> ''
					//                 ];
					// 	$this->notifWaAprov($param1, 1, 5, $dataWa);

					addLog('Update Surat Dinas', 'Persetujuan Pengajuan Surat Dinas Teknisi');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_sd'));
					$data['ttd_3'] = 2;
					$this->md_surat_list->update_sdt($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('10', $id, '4');

					//send notif wa
					//     			$dataWa = [
					//                     'idSurat' 	    => $id,
					//         			'idPenolak'     => sessPenggunaId(),
					//         			'namaPenolak' 	=> '*General Manager*'
					//                 ];
					// 	$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Surat Dinas', 'Penolakan Surat Dinas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "sp") {
			if ($param2 == "1") {
				if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id'));
					$spRow = $this->md_surat_list->getSPById($id);
					if (empty($spRow[0])) {
						ajaxReturnDie('error', 'Data Surat Peringatan tidak ditemukan.', FALSE);
					}
					$spObj = $spRow[0];
					$masterNotif = $this->md_surat_list->getmasternotifikasi(13);
					$penandatanganId = $this->_resolveSpPenandatanganId($spObj, $masterNotif);

					if (!$this->_canAccSpPerusahaan(sessPenggunaId(), $penandatanganId)) {
						ajaxReturnDie('error', 'Hanya pejabat penandatangan yang tercantum di dalam surat yang dapat melakukan ACC.', FALSE);
					}

					$data['ttd_3'] = 1;
					$this->md_surat_list->update_sp($id, $data);
					$this->md_surat_list->update_surat_list('14', $id, '1');

					if ($spObj) {
						$idkar   = (string) $spObj->nama;
						$namaKyw = !empty($spObj->namasp) ? $spObj->namasp : $idkar;

						// 1. Notifikasi ke Karyawan Penerima SP agar segera menandatangani tanda terima
						$this->_sendSpNotif(
							array($idkar),
							$spObj,
							'Surat Peringatan Diterbitkan — Mohon Tanda Tangan Penerimaan',
							'Anda menerima *' . $spObj->perihal . '* yang telah disetujui oleh HRD. Mohon segera membuka tautan berikut untuk membaca isi surat dan menandatangani tanda terima SP.',
							'Anda menerima SP: ' . $spObj->kode . ' (Menunggu TTD Penerima)'
						);

						// 2. Notifikasi ke Pihak Terkait (Pengaju, Atasan Langsung) & HRD/GM
						$relatedIds = array();
						if (!empty($spObj->idPengaju) && (string) $spObj->idPengaju !== $idkar) {
							$relatedIds[] = (string) $spObj->idPengaju;
						}
						if (!empty($spObj->id_atasan_sp) && (string) $spObj->id_atasan_sp !== $idkar) {
							$relatedIds[] = (string) $spObj->id_atasan_sp;
						}
						$hrdRelated = array('69', '744');
						if (!empty($masterNotif[0]->disetujui1)) $hrdRelated[] = (string) $masterNotif[0]->disetujui1;
						if (!empty($masterNotif[0]->verifikasi1)) $hrdRelated[] = (string) $masterNotif[0]->verifikasi1;
						foreach ($hrdRelated as $hid) {
							if ($hid !== (string) sessPenggunaId() && $hid !== $idkar) {
								$relatedIds[] = $hid;
							}
						}

						if (!empty($relatedIds)) {
							$this->_sendSpNotif(
								$relatedIds,
								$spObj,
								'Surat Peringatan Disetujui HRD',
								'*' . $spObj->perihal . '* untuk karyawan *' . $namaKyw . '* telah disetujui HRD dan dikirimkan kepada karyawan yang bersangkutan untuk tanda tangan penerimaan.',
								'SP Disetujui HRD: ' . $spObj->kode . ' (' . $namaKyw . ')'
							);
						}
					}

					addLog('Update Surat Peringatan', 'Persetujuan Pengajuan Surat Peringatan');
					ajaxReturnDie('success', 'Surat Peringatan Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_penerima") {
					$this->md_surat_list->ensureSpColumns();
					$id = decrypt($this->input->post('id'));
					$spRow = $this->md_surat_list->getSPById($id);
					if (empty($spRow[0])) {
						ajaxReturnDie('error', 'Data Surat Peringatan tidak ditemukan.', FALSE);
					}
					$spObj = $spRow[0];

					if ((string) $spObj->ttd_3 !== '1') {
						ajaxReturnDie('error', 'Surat Peringatan belum disetujui HRD.', FALSE);
					}
					if ((string) sessPenggunaId() !== (string) $spObj->nama) {
						ajaxReturnDie('error', 'Hanya karyawan penerima SP yang tercantum di dalam surat yang dapat melakukan ACC penerimaan.', FALSE);
					}
					if (!empty($spObj->ttd_penerima)) {
						ajaxReturnDie('error', 'Tanda terima Surat Peringatan sudah ditandatangani sebelumnya.', FALSE);
					}

					$tglTerima = date('Y-m-d');
					$this->md_surat_list->update_sp($id, array(
						'ttd_penerima'   => 1,
						'tgl_penerimaan' => $tglTerima
					));

					$masterNotif = $this->md_surat_list->getmasternotifikasi(13);
					$namaKyw = !empty($spObj->namasp) ? $spObj->namasp : $spObj->nama;
					$notifyIds = array('69', '744');
					if (!empty($masterNotif[0]->disetujui1)) $notifyIds[] = (string) $masterNotif[0]->disetujui1;
					if (!empty($masterNotif[0]->verifikasi1)) $notifyIds[] = (string) $masterNotif[0]->verifikasi1;
					if (!empty($spObj->idPengaju)) $notifyIds[] = (string) $spObj->idPengaju;
					if (!empty($spObj->id_atasan_sp)) $notifyIds[] = (string) $spObj->id_atasan_sp;

					$this->_sendSpNotif(
						$notifyIds,
						$spObj,
						'Tanda Terima Surat Peringatan Ditandatangani',
						'Karyawan *' . $namaKyw . '* telah menerima dan menandatangani tanda terima *' . $spObj->perihal . '* pada tanggal *' . indo_dates($tglTerima) . '*.',
						'SP Diterima & Ditandatangani: ' . $spObj->kode . ' (' . $namaKyw . ')'
					);

					addLog('Update Surat Peringatan', 'Tanda Terima Surat Peringatan oleh Penerima (' . $spObj->kode . ')');
					ajaxReturnDie('success', 'Tanda Terima Surat Peringatan Berhasil Ditandatangani', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id'));
					$spRow = $this->md_surat_list->getSPById($id);
					if (empty($spRow[0])) {
						ajaxReturnDie('error', 'Data Surat Peringatan tidak ditemukan.', FALSE);
					}
					$masterNotif = $this->md_surat_list->getmasternotifikasi(13);
					$penandatanganId = $this->_resolveSpPenandatanganId($spRow[0], $masterNotif);
					if (!$this->_canAccSpPerusahaan(sessPenggunaId(), $penandatanganId)) {
						ajaxReturnDie('error', 'Hanya pejabat penandatangan yang tercantum di dalam surat yang dapat menolak surat ini.', FALSE);
					}
					$data['ttd_3'] = 2;
					$this->md_surat_list->update_sp($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('14', $id, '4');


					$dataWa = [
						'idSurat' 	    => $id,
						'idPenolak'     => 1,
						'namaPenolak' 	=> '*Legal/HR*'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Surat Peringatan', 'Penolakan Surat Peringatan');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "st") {
			if ($param2 == "1") {
				if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_st'));
					$data['ttd_3'] = 1;
					$this->md_surat_list->update_st($id, $data);
					$data['nama'] = $this->input->post('nama', TRUE);
					$idkar = $data['nama'] = $this->input->post('nama', TRUE);
					//update status surat
					$this->md_surat_list->update_surat_list('15', $id, '1');

					// //send notif wa
					$dataWa = [
						'id' 	        => $id,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> '_HR and Legal_',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 2, $dataWa);
					$dataWa = [
						'id' => $id,
						'idPenerima1' => $idkar,
						'idPenerima2' => '',
						'penerima' => 'Karyawan',
						'ttd_sebelum1' => '_HR and Legal_',
						'ttd_sebelum2' => '',
						'ttd_sebelum3' => ''
					];
					$this->notifWaAprov($param1, 1, 7, $dataWa);

					//send notif WA to Director
					// $dataWa = [
					// 	'id' 	        => $id,
					//     'idPenerima1' 	=> '82',
					//     'idPenerima2' 	=> '',
					// 	'penerima' 	    => 'Director',
					// 	'ttd_sebelum1' 	=> 'General Affair',
					// 	'ttd_sebelum2' 	=> 'General Manager',
					// 	'ttd_sebelum3' 	=> ''
					// ];
					// $this->notifWaAprov($param1, 1, 5, $dataWa); 

					addLog('Update Surat Tugas', 'Persetujuan Pengajuan Surat Tugas');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_3") {
					$id = decrypt($this->input->post('id_st'));
					$data['ttd_3'] = 2;
					$this->md_surat_list->update_st($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('15', $id, '4');

					//send notif wa
					$dataWa = [
						'idSurat' 	    => $id,
						'idPenolak'     => sessPenggunaId(),
						'namaPenolak' 	=> '_HR and Legal_'
					];
					$this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Surat Tugas', 'Penolakan Surat Tugas');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "skd") {
			if ($param2 == "1") {
				if ($param3 == "ttd_persetujuan") {
					//var_dump($id_penerima_sp);
					$id = decrypt($this->input->post('id'));
					$data['ttd_persetujuan'] = 1;
					$this->md_surat_list->update_skd($id, $data);
					//update status surat
					$this->md_surat_list->update_surat_list('16', $id, '1');

					$skdRows = $this->md_surat_list->getSkdById($id);
					if (!empty($skdRows[0]->id_pengguna)) {
						$this->load->model('md_notifikasi');
						$this->md_notifikasi->pushInboxNotif(
							(int)$skdRows[0]->id_pengguna,
							'Surat Keputusan Direksi ' . $skdRows[0]->kode . ' telah DISETUJUI',
							'surat/show/detail_surat/skd/' . $id . '/1',
							sessPenggunaId(),
							$id,
							15
						);
						$this->_sendSkdWa((int)$skdRows[0]->id_pengguna, 'approve', $id, $skdRows[0]->kode, $skdRows[0]->perihal, (int)$skdRows[0]->id_pengguna);
					}

					//send notif wa
					// //send notif wa ke HRD
					// $dataWa = [
					// 	'id' => $id,
					// 	'idPenerima1' => $idkar,
					// 	'idPenerima2' => '',
					// 	'penerima' => 'Karyawan',
					// 	'ttd_sebelum1' => 'Legal/HR',
					// 	'ttd_sebelum2' => '',
					// 	'ttd_sebelum3' => ''
					// ];
					// $this->notifWaAprov($param1, 1, 6, $dataWa);

					// $dataWa = [
					// 	'id' => $id,
					// 	'idPenerima1' => 96,
					// 	'idPenerima2' => '',
					// 	'penerima' => '',
					// 	'ttd_sebelum1' => 'Legal/HR',
					// 	'ttd_sebelum2' => '',
					// 	'ttd_sebelum3' => ''
					// ];
					// $this->notifWaAprov($param1, 1, 2, $dataWa);

					//send notif WA to Penerima SP


					addLog('Update Surat Keputusan Direksi', 'Persetujuan Surat Keputusan Direksi');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_persetujuan") {
					$id = decrypt($this->input->post('id'));
					$data['ttd_persetujuan'] = 2;
					$this->md_surat_list->update_skd($id, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('16', $id, '4');

					$skdRows = $this->md_surat_list->getSkdById($id);
					if (!empty($skdRows[0]->id_pengguna)) {
						$this->load->model('md_notifikasi');
						$this->md_notifikasi->pushInboxNotif(
							(int)$skdRows[0]->id_pengguna,
							'Surat Keputusan Direksi ' . $skdRows[0]->kode . ' DITOLAK',
							'surat/show/detail_surat/skd/' . $id . '/1',
							sessPenggunaId(),
							$id,
							15
						);
					}


					// $dataWa = [
					// 	'idSurat' => $id,
					// 	'idPenolak' => 1,
					// 	'namaPenolak' => '*Legal/HR*'
					// ];
					// $this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Surat Dinas', 'Penolakan Surat Peringatan');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "rekom") {
			if ($param2 == "1") {
				if ($param3 == "ttd_1") {
					$id_rekom = decrypt($this->input->post('id_rekom'));
					$data['ttd_1'] = 1;
					$this->md_surat_list->update_rekom($id_rekom, $data);
					$data['nama'] = $this->input->post('nama', TRUE);
					$idkar = $data['nama'] = $this->input->post('nama', TRUE);
					//update status surat
					$this->md_surat_list->update_surat_list('17', $id_rekom, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_rekom,
						'idPenerima1' 	=> 54,
						'idPenerima2' 	=> '',
						'penerima' 	    => 'Director',
						'ttd_sebelum1' 	=> 'General Manager',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 1, $dataWa);

					addLog('Update Pengajuan Surat Rekomendasi', 'Persetujuan Pengajuan Surat Rekomendasi');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				} else if ($param3 == "ttd_2") {
					# code...
					$id_rekom = decrypt($this->input->post('id_rekom'));
					$data['ttd_2'] = 1;
					$this->md_surat_list->update_rekom($id_rekom, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('17', $id_rekom, '1');

					//send notif wa
					$dataWa = [
						'id' 	        => $id_rekom,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> 'General Manager',
						'ttd_sebelum2' 	=> 'Director',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprov($param1, 1, 2, $dataWa);

					$dataWa = [
						'id' => $id,
						'idPenerima1' => $idkar,
						'idPenerima2' => '',
						'penerima' => 'Karyawan',
						'ttd_sebelum1' => 'HR And Legal Officer',
						'ttd_sebelum2' => 'Director',
						'ttd_sebelum3' => ''
					];
					$this->notifWaAprov($param1, 1, 7, $dataWa);

					addLog('Update Pengajuan Limit GoCorp', 'Persetujuan Pengajuan Limit GoCorp');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_1") {
					$id_rekom = decrypt($this->input->post('id_rekom'));
					$data['ttd_1'] = 2;
					$this->md_surat_list->update_rekom($id_rekom, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('17', $id_rekom, '4 ');

					//send notif wa
					// $dataWa = [
					//     'idSurat' 	    => $id_rekom,
					// 	'idPenolak'     => sessPenggunaId(),
					// 	'namaPenolak' 	=> '*Finance Staff*'
					// ];
					// $this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Limit GoCorp', 'Penolakan Pengajuan Limit GoCorp');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				} else if ($param3 == "ttd_2") {
					$id_rekom = decrypt($this->input->post('id_rekom'));
					$data['ttd_2'] = 2;
					$this->md_surat_list->update_rekom($id_rekom, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('17', $id_rekom, '4 ');

					//send notif wa
					// $dataWa = [
					//     'idSurat' 	    => $id_rekom,
					// 	'idPenolak'     => sessPenggunaId(),
					// 	'namaPenolak' 	=> '*Finance Staff*'
					// ];
					// $this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Limit GoCorp', 'Penolakan Pengajuan Limit GoCorp');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		} else if ($param1 == "keterangan") {
			if ($param2 == "1") {
				if ($param3 == "ttd_1") {
					# code...
					$id_keterangan = decrypt($this->input->post('id_keterangan'));
					$data['ttd_1'] = 1;
					$this->md_surat_list->update_keterangan($id_keterangan, $data);

					$ambilDataKar 	= $this->md_surat_list->getKETERANGANById($id_keterangan);
					$idkar           = $ambilDataKar[0]->nama_kyw;
					//$data['nama_kyw'] = $this->input->post('nama_kyw', TRUE);
					//$idkar = $data['nama_kyw'] = $this->input->post('nama_kyw', TRUE);;

					//update status surat
					$this->md_surat_list->update_surat_list('18', $id_keterangan, '1');

					//send notif wa Ke Karyawan
					$dataWa = [
						'id' => $id_keterangan,
						'idPenerima1' => $idkar,
						'idPenerima2' => '',
						'penerima' => 'Karyawan',
						'ttd_sebelum1' => 'HR and Legal',
						'ttd_sebelum2' => '',
						'ttd_sebelum3' => ''
					];
					$this->notifWaAprovKeterangan(1, 2, $dataWa);

					//Send Notif Ke GA
					$dataWa = [
						'id' 	        => $id_keterangan,
						'idPenerima1' 	=> '',
						'idPenerima2' 	=> '',
						'penerima' 	    => '',
						'ttd_sebelum1' 	=> 'HR and Legal',
						'ttd_sebelum2' 	=> '',
						'ttd_sebelum3' 	=> ''
					];
					$this->notifWaAprovKeterangan(1, 1, $dataWa);

					/*//send notif wa
			         $dataWa = [
             			'id' 	        => $id_keterangan,
                         'idPenerima1' 	=> '',
                         'idPenerima2' 	=> '',
             			'penerima' 	    => '',
             			'ttd_sebelum1' 	=> 'HR And Legal',
             			'ttd_sebelum2' 	=> '',
             			'ttd_sebelum3' 	=> ''
                     ];
					$this->notifWaAprov($param1, 1, 2, $dataWa); */

					// 	$dataWa = [
					// 		'id' => $id,
					// 		'idPenerima1' => $idkar,
					// 		'idPenerima2' => '',
					// 		'penerima' => 'Karyawan',
					// 		'ttd_sebelum1' => 'HR And Legal Officer',
					// 		'ttd_sebelum2' => 'Director',
					// 		'ttd_sebelum3' => ''
					// 	];
					// 	$this->notifWaAprov($param1, 1, 7, $dataWa);

					addLog('Update Pengajuan Limit GoCorp', 'Persetujuan Pengajuan Limit GoCorp');
					ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
				}
			} else if ($param2 == "2") {
				if ($param3 == "ttd_1") {
					$id_keterangan = decrypt($this->input->post('id_keterangan'));
					$data['ttd_1'] = 2;
					$this->md_surat_list->update_keterangan($id_keterangan, $data);

					//update status surat
					$this->md_surat_list->update_surat_list('18', $id_keterangan, '4 ');

					//send notif wa
					// $dataWa = [
					//     'idSurat' 	    => $id_rekom,
					// 	'idPenolak'     => sessPenggunaId(),
					// 	'namaPenolak' 	=> '*Finance Staff*'
					// ];
					// $this->notifWaReject($param1, $dataWa);

					addLog('Update Pengajuan Limit GoCorp', 'Penolakan Pengajuan Limit GoCorp');
					ajaxReturnDie('success', 'Surat Berhasil Ditolak', TRUE);
				}
			}
		}
	}

	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
	// add laporan -------------------------------------------------------------------------------------------------------------------------------------------------------
	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------	
	public function laporan_update($param1 = "", $param2 = "", $param3 = "", $param4 = "")
	{
		grantAccessFor('all');
		if ($param1 == "pb") {
			//update tgl_laporan on surat_biaya_dinas
			$id_pb = decrypt($this->input->post('id_pb'));
			$data['tgl_laporan'] = date_db_format($this->input->post('pengajuan', TRUE));
			$data['lampiran_laporan'] = $this->input->post('lampiran', TRUE);
			$this->md_surat_list->update_pb($id_pb, $data);

			//update status surat
			$this->md_surat_list->update_surat_list('1', $id_pb, '2');

			//add detail laporan to surat_detail_biaya_dinas
			$this->md_surat_list->reset_increment("surat_detail_biaya_dinas");
			$itung = $this->input->post('itung', TRUE);
			$dataDetailPB['id_pb']			= $id_pb;
			$dataDetailPB['kode_laporan']	= 2;
			if ($itung > 0) {
				for ($x = 1; $x < $itung; $x++) {
					$dataDetailPB['keterangan']	= $this->input->post('keterangan[' . $x . ']', TRUE);
					$dataDetailPB['tanggal']	= date_db_format($this->input->post('tanggal[' . $x . ']', TRUE));
					$dataDetailPB['nominal']	= $this->input->post('nominal[' . $x . ']', TRUE);
					$this->md_surat_list->addSurat('dpb', $dataDetailPB);
				}
			}

			//dataPb
			$ambilDataPb    = $this->md_surat_list->getPBById($id_pb);
			$perihal        = $ambilDataPb[0]->perihal;
			$kode           = $ambilDataPb[0]->kodePB;

			//send notif wa
			$dataWa = [
				'id' 	        => $id_pb,
				'idPenerima1' 	=> GA_USER_ID,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Laporan Surat Biaya Perjalanan Dinas',
				'penerima' 	    => 'General Affair',
				'perihal' 	    => $perihal,
				'kode'          => $kode
			];
			$this->notifWaAddSurat(1, $dataWa);

			addLog('Update Laporan Biaya Dinas', 'Submit Laporan Biaya Perjalanan Dinas');
			ajaxReturnDie('success', 'Laporan Biaya Perjalanan Dinas Berhasil Disubmit');
		}
		if ($param1 == "kg") {
			//update link laporan
			$id = decrypt($this->input->post('id_kg'));
			$data['laporan'] = $this->input->post('laporan', TRUE);
			$this->md_surat_list->update_kg($id, $data);

			//update status surat
			$this->md_surat_list->update_surat_list('6', $id, '2');

			//dataPb
			$ambilData    = $this->md_surat_list->getKGById($id);
			$perihal        = $ambilData[0]->perihal;
			$kode           = $ambilData[0]->kode;

			//send notif wa
			$dataWa = [
				'id' 	        => $id,
				'idPenerima1' 	=> GA_USER_ID,
				'idPenerima2' 	=> '',
				'namaSurat' 	=> 'Laporan Kunjungan Gudang',
				'penerima' 	    => 'General Affair',
				'perihal' 	    => $perihal,
				'kode'          => $kode
			];
			$this->notifWaAddSurat(1, $dataWa);

			//addLog('Update Laporan Kunjungan Gudang', 'Submit Laporan Kunjungan Gudang');
			ajaxReturnDie('success', 'Laporan Kunjungan Gudang Berhasil Disubmit', true);
		}
	}

	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
	// hapus surat -------------------------------------------------------------------------------------------------------------------------------------------------------
	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
	public function delete($param1, $param2, $param3)
	{
		grantAccessFor('all');

		if ($param1 == "kategori") {
			$topik_id    = decrypt($param1);
			$getUsedTopik = $this->md_tiket->getByIdTopik($topik_id);

			// print_r($getUsedTopik);die;
			if ($getUsedTopik) {
				ajaxReturnDie('error', 'Kategori yang sudah digunakan tidak dapat di hapus', 'reload_table');
			} else {
				$temp           = $this->md_kategori_tiket->getById($topik_id);
				$data['status'] = 2; //kategori di hapus
				$this->md_kategori_tiket->updateKategori($topik_id, $data);
				addLog('Menghapus Kategori', 'Menghapus kategori ' . $temp[0]->nama);
				ajaxReturnDie('success', 'Kategori berhasil dihapus', 'reload_table');
			}
		} else if ($param1 == "surat") {
			if ($param2 == "pb") {
				$id = $param3;
				$this->md_surat_list->hapus('id_pb = ' . $id, 'surat_biaya_dinas');
				$this->md_surat_list->hapus('id_pb = ' . $id, 'surat_detail_biaya_dinas');
				$this->md_surat_list->hapus('id_kat_surat = 1 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Pengajuan Biaya dinas');
				ajaxReturnDie('success', 'Pengajuan Biaya Dinas Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "spp") {
				$id = $param3;
				$this->md_surat_list->hapus('id = ' . $id, 'surat_permintaan_pembayaran');
				$this->md_surat_list->hapus('id_srt = ' . $id, 'surat_permintaan_pembayaran_detail');
				$this->md_surat_list->hapus('id_kat_surat = 2 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Pengajuan Biaya dinas');
				ajaxReturnDie('success', 'Pengajuan Biaya Dinas Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "gc") {
				$id = $param3;
				$this->md_surat_list->hapus('id = ' . $id, 'surat_gojek_corp');
				$this->md_surat_list->hapus('id_srt = ' . $id, 'surat_gojek_corp_detail');
				$this->md_surat_list->hapus('id_kat_surat = 3 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Pengajuan Limit GoCorp');
				ajaxReturnDie('success', 'Pengajuan Limit GoCorp Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "pbok") {
				$id = $param3;
				$this->md_surat_list->hapus('id_pbok = ' . $id, 'surat_pbok');
				$this->md_surat_list->hapus('id_pbok = ' . $id, 'surat_pbok_detail');
				$this->md_surat_list->hapus('id_kat_surat = 4 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Pengajuan Biaya dinas');
				ajaxReturnDie('success', 'Pengajuan Biaya Dinas Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "pkk") {
				$id = $param3;
				$this->md_surat_list->hapus('id_pkk = ' . $id, 'surat_pkk');
				$this->md_surat_list->hapus('id_pkk = ' . $id, 'surat_pkk_detail');
				$this->md_surat_list->hapus('id_kat_surat = 5 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Pengajuan Biaya dinas');
				ajaxReturnDie('success', 'Pengajuan Biaya Dinas Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "pkketoll") {
				$id = $param3;
				$this->md_surat_list->hapus('id_pkk = ' . $id, 'surat_pkketoll');
				$this->md_surat_list->hapus('id_pkk = ' . $id, 'surat_pkketoll_detail');
				$this->md_surat_list->hapus('id_kat_surat = 20 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Pengajuan Biaya dinas');
				ajaxReturnDie('success', 'Pengajuan Biaya Dinas Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "kg") {
				$id = $param3;
				$this->md_surat_list->hapus('id = ' . $id, 'surat_kunjungan_gudang');
				$this->md_surat_list->hapus('id_kat_surat = 6 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Pengajuan Kunjungan Gudang');
				ajaxReturnDie('success', 'Pengajuan Kunjungan Gudang Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "ppa") {
				$id = $param3;
				$this->md_surat_list->hapus('id_ppa = ' . $id, 'surat_ppa');
				$this->md_surat_list->hapus('id_ppa = ' . $id, 'surat_ppa_detail');
				$this->md_surat_list->hapus('id_kat_surat = 7 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus PPA');
				ajaxReturnDie('success', 'Pengajuan PPA Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "approval") {
				$id = $param3;
				$this->md_surat_list->hapus('id_approval = ' . $id, 'surat_approval');
				$this->md_surat_list->hapus('id_approval = ' . $id, 'surat_approval_detail');
				$this->md_surat_list->hapus('id_kat_surat = 8 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Approval Harga');
				ajaxReturnDie('success', 'Pengajuan Approval Harga Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "pd") {
				$id = $param3;
				$this->md_surat_list->hapus('id_pd = ' . $id, 'surat_pd');
				$this->md_surat_list->hapus('id_pd = ' . $id, 'surat_pd_detail');
				$this->md_surat_list->hapus('id_kat_surat = 9 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Permintaan Dinas Harga');
				ajaxReturnDie('success', 'Pengajuan Permintaan Dinas Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "pd_teknisi") {
				$id = $param3;
				$this->md_surat_list->hapus('id_pd = ' . $id, 'surat_pdt');
				$this->md_surat_list->hapus('id_pd = ' . $id, 'surat_pdt_detail');
				$this->md_surat_list->hapus('id_kat_surat = 11 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Surat Dinas Teknisi');
				ajaxReturnDie('success', 'Pengajuan Surat Dinas Teknisi Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "sd") {
				$id = $param3;
				$this->md_surat_list->hapus('id_sd = ' . $id, 'surat_pd_dinas');
				$this->md_surat_list->hapus('id_kat_surat = 10 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Surat Dinas');
				ajaxReturnDie('success', 'Pengajuan Surat Dinas Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "sd_teknisi") {
				$id = $param3;
				$this->md_surat_list->hapus('id_sd = ' . $id, 'surat_pd_dinas');
				$this->md_surat_list->hapus('id_kat_surat = 10 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Surat Dinas');
				ajaxReturnDie('success', 'Pengajuan Surat Dinas Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "sp") {
				$id = $param3;
				$this->md_surat_list->hapus('id = ' . $id, 'surat_peringatan');
				$this->md_surat_list->hapus('id_kat_surat = 14 AND id_srt = ' . $id, 'surat_list');
				addLog('Menghapus Surat', 'Menghapus Surat Dinas');
				ajaxReturnDie('success', 'Pengajuan Surat Dinas Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "st") {
				$id = $param3;
				$this->md_surat_list->hapus('id = ' . $id, 'surat_tugas');
				$this->md_surat_list->hapus('id_kat_surat = 15 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Pengajuan Surat Tugas');
				ajaxReturnDie('success', 'Pengajuan Surat Tugas Berhasil Dihapus', 'reload_table');
			} else if ($param2 == "skd") {
				$id = $param3;
				$this->md_surat_list->hapus('id = ' . $id, 'surat_direksi');
				$this->md_surat_list->hapus('id_kat_surat = 16 AND id_srt = ' . $id, 'surat_list');

				addLog('Menghapus Surat', 'Menghapus Pengajuan Surat Tugas');
				ajaxReturnDie('success', 'Pengajuan Surat Tugas Berhasil Dihapus', 'reload_table');
			}
		}
	}

	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
	// pagination -------------------------------------------------------------------------------------------------------------------------------------------------------
	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------

	public function pagination($param = "", $param2 = "")
	{
		grantAccessFor('all');
		//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
		// list pengajuan -------------------------------------------------------------------------------------------------------------------------------------------------------
		//-------------------------------------------------------------------------------------------------------------------------------------------------------------------		
		if ($param == 'my_surat') {
			$dt    = $this->md_surat_list->getAllSuratByPengaju(sessPenggunaId());
			$cooldownMap = getWaResendCooldownMapFromRows('pb', $dt['data'], 'idPB', 3600);
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					if ($row->aju_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
					} else if ($row->aju_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Finance</span>';
					}
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Laporan Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Laporan Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 3) {
					if ($row->lap_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Disetujui</span>';
					} else if ($row->lap_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Finance</span>';
					}
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				if ($row->tglLaporan == "" && $row->aju_ttd3 == "1") {
					$laporan	= '<a href="surat/show/laporan/PB/' . $row->idPB . '" id="btn-l-pb" class="badge badge-ecommerce badge-danger">Tambah Laporan</a>';
				} else if ($row->tglLaporan != "") {
					$laporan	= '<a href="surat/show/detail_surat/laporan_PB/' . $row->idPB . '" id="btn-l-pb" class="badge badge-ecommerce badge-success">Dilaporkan</a>';
				} else {
					$laporan	= '<span class="badge badge-ecommerce badge-warning">Belum Dapat Dilaporkan</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/PB/' . $row->idPB . '">' . $row->kodePB . '</a>';
				$cetak		= '<a href="surat/print_page/PB/' . $row->idPB . '">print</a>';
				$cooldownLeft = isset($cooldownMap[(int)$row->idPB]) ? $cooldownMap[(int)$row->idPB] : 0;
				$li_btn       = $this->_buildPbActionButtons($row, $cooldownLeft, false);

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $row->perihal;
				$th[] = $laporan;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_spp') {
			$dt    = $this->md_surat_list->getAllMySpp(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				$recipient = '';
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					$recipient = 'General Manager';
				} else if ($row->stat_persetujuan == 1) {
					if ($row->aju_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
						$recipient = $row->pengaju . ' & Staff Finance';
					} else if ($row->aju_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Director of Corp Planning and Bussinees Management</span>';
						$recipient = 'Director';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
						$recipient = 'Director of Corp Planning and Bussinees Management';
					}
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
					$recipient = $row->pengaju;
				}

				$kode_surat	= '<a href="surat/show/detail_surat/spp/' . $row->idSpp . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/spp/' . $row->idSpp . '">print</a>';

				$li_btn = '<div class="d-flex align-items-center justify-content-center" style="white-space: nowrap;">';
				$li_btn .= '<a href="javascript:void(0)" class="btn btn-sm btn-success btn-resend-wa" title="Resend WA" data-url="' . base_url('surat/resend_wa_surat/spp/' . encrypt($row->idSpp)) . '" data-recipient="' . htmlspecialchars($recipient) . '"><i class="fab fa-whatsapp"></i> Resend</a>';
				$li_btn .= '</div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_gc') {
			$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					/* $li_btn     = '
                    <div class="btn-group" role="group" aria-label="First group">
                        <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="'.$row->idGc.'" data-object="surat/delete/surat/gc/'.$row->idGc.'"><i class="bx bx-trash"></i></button>
                    </div>'; */
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
					// $li_btn     = '<span class="badge badge-ecommerce badge-danger">No Edit</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
					// $li_btn     = '<span class="badge badge-ecommerce badge-danger">No Edit</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/gc/' . $row->idGc . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/gc/' . $row->idGc . '">print</a>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $row->perihal;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_pbok') {
			$dt    = $this->md_surat_list->getAllMyPbok(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				$recipient = '';
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					$recipient = 'Head of Accounting and Tax';
				} else if ($row->stat_persetujuan == 1) {
					if ($row->aju_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
						$recipient = $row->pengguna . ' & Head of Accounting and Tax';
					} else if ($row->aju_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
						$recipient = 'Director of Corp Planning and Bussinees Management';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Finance</span>';
						$recipient = 'General Manager';
					}
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
					$recipient = $row->pengguna;
				}

				$kode_surat	= '<a href="surat/show/detail_surat/pbok/' . $row->idPbok . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/pbok/' . $row->idPbok . '">print</a>';

				$li_btn = '<div class="d-flex align-items-center justify-content-center" style="white-space: nowrap;">';
				$li_btn .= '<a href="javascript:void(0)" class="btn btn-sm btn-success btn-resend-wa" title="Resend WA" data-url="' . base_url('surat/resend_wa_surat/pbok/' . encrypt($row->idPbok)) . '" data-recipient="' . htmlspecialchars($recipient) . '"><i class="fab fa-whatsapp"></i> Resend</a>';
				$li_btn .= '</div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->keterangan;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_kg') {
			$dt    = $this->md_surat_list->getAllMyKg(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/kg/' . $row->id . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/kg/' . $row->id . '">print</a>';
				/*$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="'.$row->id.'" data-object="surat/delete/surat/kg/'.$row->id.'"><i class="bx bx-trash"></i></button>
                    </div>';*/

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_pkk') {

			$dt    = $this->md_surat_list->getAllMyPkk(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				$recipient = '';
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					$recipient = 'Head of Accounting and Tax';
				} else if ($row->stat_persetujuan == 1) {
					if ($row->aju_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
						$recipient = $row->pengaju . ' & Head of Accounting and Tax';
					} else if ($row->aju_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
						$recipient = 'Director of Corp Planning and Bussinees Management';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Finance</span>';
						$recipient = 'General Manager';
					}
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
					$recipient = $row->pengaju;
				}

				$kode_surat	= '<a href="surat/show/detail_surat/pkk/' . $row->idPKK . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/pkk/' . $row->idPKK . '">print</a>';

				$li_btn = '<div class="d-flex align-items-center justify-content-center" style="white-space: nowrap;">';
				$li_btn .= '<a href="javascript:void(0)" class="btn btn-sm btn-success btn-resend-wa" title="Resend WA" data-url="' . base_url('surat/resend_wa_surat/pkk/' . encrypt($row->idPKK)) . '" data-recipient="' . htmlspecialchars($recipient) . '"><i class="fab fa-whatsapp"></i> Resend</a>';
				$li_btn .= '</div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_pkketoll') {
			$dt    = $this->md_surat_list->getAllMyPkkEtoll(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					if ($row->aju_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
					} else if ($row->aju_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Finance</span>';
					}
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/pkketoll/' . $row->idPKK . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/pkketoll/' . $row->idPKK . '">print</a>';
				/*$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="'.$row->idPKK.'" data-object="surat/delete/surat/pkketoll/'.$row->idPKK.'"><i class="bx bx-trash"></i></button>
                    </div>';*/

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_ppa') {
			$dt    = $this->md_surat_list->getAllMyPpa(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				$recipient = '';
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					$recipient = 'Head of Accounting and Tax';
				} else if ($row->stat_persetujuan == 1) {
					if ($row->aju_ttd4 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
						$recipient = $row->pengguna . ' & Head of Accounting and Tax';
					} else if ($row->aju_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Director of Corp Planning and Bussinees Management</span>';
						$recipient = 'Director';
					} else if ($row->aju_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
						$recipient = 'Director of Corp Planning and Bussinees Management';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Staff Finance </span>';
						$recipient = 'General Manager';
					}
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
					$recipient = $row->pengguna;
				}

				$kode_surat	= '<a href="surat/show/detail_surat/ppa/' . $row->idppa . '">' . $row->kodePPA . '</a>';
				$cetak		= '<a href="surat/print_page/ppa/' . $row->idppa . '">print</a>';

				$li_btn = '<div class="d-flex align-items-center justify-content-center" style="white-space: nowrap;">';
				$li_btn .= '<a href="javascript:void(0)" class="btn btn-sm btn-success btn-resend-wa" title="Resend WA" data-url="' . base_url('surat/resend_wa_surat/ppa/' . encrypt($row->idppa)) . '" data-recipient="' . htmlspecialchars($recipient) . '"><i class="fab fa-whatsapp"></i> Resend</a>';
				$li_btn .= '</div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_approval') {
			$dt    = $this->md_surat_list->getAllMyApproval(sessPenggunaId());
			// var_dump($dt);
			// die;
			//02112023
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				$modal3 = $this->md_surat_list->countApprovalModal($row->id_approval, 3)->num_rows();
				$modal2 = $this->md_surat_list->countApprovalModal($row->id_approval, 2)->num_rows();
				$modal1 = $this->md_surat_list->countApprovalModal($row->id_approval, 1)->num_rows();
				$stat_surat = $this->_buildApprovalStatusBadge($row, $modal1, $modal2, $modal3);


				$kode_surat	= '<a href="surat/show/detail_surat/approval/' . $row->id_approval . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/approval/' . $row->id_approval . '">print</a>';
				$myObjedit = encrypt($row->id_approval);
				$parJSONedit = encryptvym($myObjedit);
				$li_btn   = '
											<div class="btn-group" role="group" aria-label="First group">
											<button type="button" class="btn btn-sm btn-primary btn-edit" title="Edit Data" data-id="' . $parJSONedit . '" data-object="surat/editapproval/' . $parJSONedit . '"><i class="bx bx-pencil"></i></button>
											<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id_approval . '" data-object="surat/delete/surat/approval"><i class="bx bx-trash"></i></button>
										</div>'; 


				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = date('Y-m-d', strtotime($row->tgl));
				$th[] = $row->kategori;
				if (isStafAdmin()) {
					$th[] = $row->nama;
				};
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_pd') {
			$dt    = $this->md_surat_list->getAllMyPd(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/pd/' . $row->id_pd . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/pd/' . $row->id_pd . '">print</a>';
				/*$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="'.$row->id_pd.'" data-object="surat/delete/surat/pd/'.$row->id_pd.'"><i class="bx bx-trash"></i></button>
                    </div>';*/

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_pd_teknisi') {
			$dt    = $this->md_surat_list->getAllMyPdt(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->persetujuan_ga == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->persetujuan_ga == 1) {

					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/pd_teknisi/' . $row->id_pd . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/pd_teknisi/' . $row->id_pd . '">print</a>';
				/*$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="'.$row->id_pd.'" data-object="surat/delete/surat/pd_teknisi/'.$row->id_pd.'"><i class="bx bx-trash"></i></button>
                    </div>';*/

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_pd_karyawan') {
			$dt    = $this->md_surat_list->getAllMyPdKaryawan(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/pd_karyawan/' . $row->id_pd . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/pd/' . $row->id_pd . '">print</a>';
				/*$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="'.$row->id_pd.'" data-object="surat/delete/surat/pd/'.$row->id_pd.'"><i class="bx bx-trash"></i></button>
                    </div>';*/

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_sd') {
			$dt    = $this->md_surat_list->getAllMySd(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/sd/' . $row->id . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/pd/' . $row->id . '">print</a>';
				$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/sd/' . $row->id . '"><i class="bx bx-trash"></i></button>
                    </div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_sd_teknisi') {
			$dt    = $this->md_surat_list->getAllMySdt(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/sd_teknisi/' . $row->id . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/pd_teknisi/' . $row->id . '">print</a>';
				$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/sd/' . $row->id . '"><i class="bx bx-trash"></i></button>
                    </div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_spt') {
			$dt    = $this->md_surat_list->getAllMySpt(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/serah_terima_kerja/' . $row->id . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/serah_terima_kerja/' . $row->id . '">print</a>';
				$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/serah_terima_kerja/' . $row->id . '"><i class="bx bx-trash"></i></button>
                    </div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_peringatan') {
			$dt    = $this->md_surat_list->getAllMySp(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/surat_peringatan/' . $row->id . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/surat_peringatan/' . $row->id . '">print</a>';
				$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-warning btn-resend-sp" title="Resend Notif ke Penerima SP" data-id="' . $row->id . '"><i class="bx bx-bell"></i></button>
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/sp/' . $row->id . '"><i class="bx bx-trash"></i></button>
                    </div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_st') {
			$dt    = $this->md_surat_list->getAllMySt(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/st/' . $row->id . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/st/' . $row->id . '">print</a>';
				$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/skd/' . $row->id . '"><i class="bx bx-trash"></i></button>
                    </div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_skd') {
			$dt = $this->md_surat_list->getAllMySkd(sessPenggunaId());
			$start = $this->input->post('start');
			$data = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat = '<a href="surat/show/detail_surat/skd/' . $row->id . '">' . $row->kode . '</a>';
				$cetak = '<a href="surat/print_page/skd/' . $row->id . '">print</a>';
				$li_btn = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/skd/' . $row->id . '"><i class="bx bx-trash"></i></button>
                    </div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_rekom') {
			$dt    = $this->md_surat_list->getAllMyRekom(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/rekom/' . $row->id . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/rekom/' . $row->id . '">print</a>';
				$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/rekom/' . $row->id . '"><i class="bx bx-trash"></i></button>
                    </div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_keterangan') {
			$dt    = $this->md_surat_list->getAllMyKeterangan(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Pengajuan telah terbit</span>';
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/keterangan/' . $row->id . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/keterangan/' . $row->id . '">print</a>';
				$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/keterangan/' . $row->id . '"><i class="bx bx-trash"></i></button>
                    </div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'my_surat_perintah') {
			$dt    = $this->md_surat_list->getAllMyPerintah(sessPenggunaId());
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Pengajuan telah terbit</span>';
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/keterangan/' . $row->id . '">' . $row->kode . '</a>';
				$cetak		= '<a href="surat/print_page/keterangan/' . $row->id . '">print</a>';
				$li_btn   = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/keterangan/' . $row->id . '"><i class="bx bx-trash"></i></button>
                    </div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $stat_surat;
				$th[] = $li_btn;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		}

		//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
		// list persetujuan -------------------------------------------------------------------------------------------------------------------------------------------------------
		//-------------------------------------------------------------------------------------------------------------------------------------------------------------------        
		else if ($param == 'list_spp') {
			$dt    = $this->md_surat_list->getAllSpp();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				$recipient = '';
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					$recipient = 'General Manager';
				} else if ($row->stat_persetujuan == 1) {
					if ($row->aju_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
						$recipient = $row->pengaju . ' & Staff Finance';
					} else if ($row->aju_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Director of Corp Planning and Bussinees Management</span>';
						$recipient = 'Director';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
						$recipient = 'Director of Corp Planning and Bussinees Management';
					}
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
					$recipient = $row->pengaju;
				}

				$kode_surat	= '<a href="surat/show/detail_surat/spp/' . $row->idSpp . '/1">' . $row->kode . '</a>';
				$aksi = '<div class="d-flex align-items-center justify-content-center" style="white-space: nowrap;">';
				if (isAdmin()) {
					$aksi .= '<a href="javascript:void(0)" onclick="openAdminEditModal(\'spp_pembayaran\', \'' . encrypt($row->idSpp) . '\')" class="btn btn-sm btn-warning mr-1" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
				}
				$aksi .= '<a href="javascript:void(0)" class="btn btn-sm btn-success btn-resend-wa" title="Resend WA" data-url="' . base_url('surat/resend_wa_surat/spp/' . encrypt($row->idSpp)) . '" data-recipient="' . htmlspecialchars($recipient) . '"><i class="fab fa-whatsapp"></i> Resend</a>';
				$aksi .= '</div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_gc') {
			$dt    = $this->md_surat_list->getAllGc();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/gc/' . $row->idGc . '/1">' . $row->kode . '</a>';
				$aksi = '';
				if (isAdmin()) {
					$aksi = '<a href="javascript:void(0)" onclick="openAdminEditModal(\'gc\', \'' . encrypt($row->idGc) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
				}

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_pbok') {
			$id_pengaju = $this->input->post('id_pengaju');
			$urutan_tanggal = $this->input->post('urutan_tanggal');
			$dt    = $this->md_surat_list->getAllPbok($id_pengaju, $urutan_tanggal);
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				$recipient = '';
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					$recipient = 'Head of Accounting and Tax';
				} else if ($row->stat_persetujuan == 1) {
					if ($row->aju_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
						$recipient = $row->pengguna . ' & Head of Accounting and Tax';
					} else if ($row->aju_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
						$recipient = 'Director of Corp Planning and Bussinees Management';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Finance</span>';
						$recipient = 'General Manager';
					}
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
					$recipient = $row->pengguna;
				}

				$kode_surat	= '<a href="surat/show/detail_surat/pbok/' . $row->idPbok . '/1">' . $row->kode . '</a>';
				$aksi = '<div class="d-flex align-items-center justify-content-center" style="white-space: nowrap;">';
				if (isAdmin()) {
					$aksi .= '<a href="javascript:void(0)" onclick="openAdminEditModal(\'pbok\', \'' . encrypt($row->idPbok) . '\')" class="btn btn-sm btn-warning mr-1" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
				}
				$aksi .= '<a href="javascript:void(0)" class="btn btn-sm btn-success btn-resend-wa" title="Resend WA" data-url="' . base_url('surat/resend_wa_surat/pbok/' . encrypt($row->idPbok)) . '" data-recipient="' . htmlspecialchars($recipient) . '"><i class="fab fa-whatsapp"></i> Resend</a>';
				$aksi .= '</div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->keterangan;
				$th[] = date('d - m - Y', strtotime($row->tgl_pengajuan));
				$th[] = $row->pengguna;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_kg') {
			$dt    = $this->md_surat_list->getAllKg();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-warning">Laporan Diajukan</span>';
				} else if ($row->stat_persetujuan == 3) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Diterima GA</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/kg/' . $row->id . '/1">' . $row->kode . '</a>';
				$aksi = '';
				if (isAdmin()) {
					$aksi = '<a href="javascript:void(0)" onclick="openAdminEditModal(\'kg\', \'' . encrypt($row->id) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
				}

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				// $th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_pkk') {
			$dt    = $this->md_surat_list->getAllPkk();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				$recipient = '';
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					$recipient = 'Head of Accounting and Tax';
				} else if ($row->stat_persetujuan == 1) {
					if ($row->aju_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
						$recipient = $row->pengaju . ' & Head of Accounting and Tax';
					} else if ($row->aju_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
						$recipient = 'Director of Corp Planning and Bussinees Management';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Finance</span>';
						$recipient = 'General Manager';
					}
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
					$recipient = $row->pengaju;
				}

				$kode_surat	= '<a href="surat/show/detail_surat/pkk/' . $row->idPKK . '/1">' . $row->kode . '</a>';
				$aksi = '<div class="d-flex align-items-center justify-content-center" style="white-space: nowrap;">';
				if (isAdmin()) {
					$aksi .= '<a href="javascript:void(0)" onclick="openAdminEditModal(\'pkk\', \'' . encrypt($row->idPKK) . '\')" class="btn btn-sm btn-warning mr-1" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
				}
				$aksi .= '<a href="javascript:void(0)" class="btn btn-sm btn-success btn-resend-wa" title="Resend WA" data-url="' . base_url('surat/resend_wa_surat/pkk/' . encrypt($row->idPKK)) . '" data-recipient="' . htmlspecialchars($recipient) . '"><i class="fab fa-whatsapp"></i> Resend</a>';
				$aksi .= '</div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				// $th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_pkketoll') {
			$dt    = $this->md_surat_list->getAllPkkEtoll();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					if ($row->aju_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
					} else if ($row->aju_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Finance</span>';
					}
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/pkketoll/' . $row->idPKK . '/1">' . $row->kode . '</a>';
				$aksi = '';
				if (isAdmin()) {
					$aksi = '<a href="javascript:void(0)" onclick="openAdminEditModal(\'pkketoll\', \'' . encrypt($row->idPKK) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
				}

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				// $th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_ppa') {
			$id_pengaju = $this->input->post('id_pengaju');
			$urutan_tanggal = $this->input->post('urutan_tanggal');
			$dt    = $this->md_surat_list->getAllPpa($id_pengaju, $urutan_tanggal);
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				$recipient = '';
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					$recipient = 'Head of Accounting and Tax';
				} else if ($row->stat_persetujuan == 1) {
					if ($row->aju_ttd4 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
						$recipient = $row->pengguna . ' & Head of Accounting and Tax';
					} else if ($row->aju_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Director of Corp Planning and Bussinees Management</span>';
						$recipient = 'Director';
					} else if ($row->aju_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
						$recipient = 'Director of Corp Planning and Bussinees Management';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Staff Finance </span>';
						$recipient = 'General Manager';
					}
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
					$recipient = $row->pengguna;
				}

				$kode_surat	= '<a href="surat/show/detail_surat/ppa/' . $row->idppa . '/1">' . $row->kodePPA . '</a>';
				$aksi = '<div class="d-flex align-items-center justify-content-center" style="white-space: nowrap;">';
				if (isAdmin()) {
					$aksi .= '<a href="javascript:void(0)" onclick="openAdminEditModal(\'ppa\', \'' . encrypt($row->idppa) . '\')" class="btn btn-sm btn-warning mr-1" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
				}
				$aksi .= '<a href="javascript:void(0)" class="btn btn-sm btn-success btn-resend-wa" title="Resend WA" data-url="' . base_url('surat/resend_wa_surat/ppa/' . encrypt($row->idppa)) . '" data-recipient="' . htmlspecialchars($recipient) . '"><i class="fab fa-whatsapp"></i> Resend</a>';
				$aksi .= '</div>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->keterangan;
				$th[] = date('d - m - Y', strtotime($row->tgl_pengajuan));
				$th[] = $row->pengguna;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_approval') {
			$dt    = $this->md_surat_list->getAllApproval();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				$modal3 = $this->md_surat_list->countApprovalModal($row->id_approval, 3)->num_rows();
				$modal2 = $this->md_surat_list->countApprovalModal($row->id_approval, 2)->num_rows();
				$modal1 = $this->md_surat_list->countApprovalModal($row->id_approval, 1)->num_rows();
				$stat_surat = $this->_buildApprovalStatusBadge($row, $modal1, $modal2, $modal3);


				$kode_surat	= '<a href="surat/show/detail_surat/approval/' . $row->id_approval . '/1">' . $row->kode . '</a>';
				$aksi = '';
				if (isAdmin()) {
					$aksi .= '<a href="javascript:void(0)" onclick="openAdminEditModal(\'approval_harga\', \'' . encrypt($row->id_approval) . '\')" class="btn btn-sm btn-warning mr-1" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a> ';
				}
				if (isAdmin() || sessPenggunaId() == $row->idPengaju || isGa()) {
					$aksi .= '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id_approval . '" data-object="surat/delete/surat/approval"><i class="fas fa-trash"></i></button>';
				}

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $row->nama;
				$th[] = $row->nama_customer;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_pd') {
			$dt    = $this->md_surat_list->getAllPd();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/pd/' . $row->id_pd . '/1">' . $row->kode . '</a>';
				$aksi = '';
				if (isAdmin()) {
					$aksi = '<a href="javascript:void(0)" onclick="openAdminEditModal(\'pd_marketing\', \'' . encrypt($row->id_pd) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
				}

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				// $th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_pd_teknisi') {
			$dt    = $this->md_surat_list->getAllPdt();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/pd_teknisi/' . $row->id_pd . '/1">' . $row->kode . '</a>';
				$aksi = '';
				if (isAdmin()) {
					$aksi = '<a href="javascript:void(0)" onclick="openAdminEditModal(\'pd_teknisi\', \'' . encrypt($row->id_pd) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
				}

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				// $th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_pd_karyawan') {
			$dt    = $this->md_surat_list->getAllPdKaryawan();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/pd_karyawan/' . $row->id_pd . '/1">' . $row->kode . '</a>';
				$aksi = '';
				if (isAdmin()) {
					$aksi = '<a href="javascript:void(0)" onclick="openAdminEditModal(\'pd_karyawan\', \'' . encrypt($row->id_pd) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
				}

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				// $th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_sd') {
			$dt    = $this->md_surat_list->getAllSd();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/sd/' . $row->id . '/1">' . $row->kode . '</a>';
				$aksi = '<button type="button" class="btn btn-sm btn-success btn-send-grup-sd mr-1" title="Kirim Notif ke Grup Visi Yosindo Medical" data-id="' . $row->id . '"><i class="fab fa-whatsapp"></i></button>';
				if (isAdmin()) {
					$aksi .= '<a href="javascript:void(0)" onclick="openAdminEditModal(\'surat_dinas\', \'' . encrypt($row->id) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
				}

				$karyawan_dinas = !empty($row->nama_karyawan) ? '<span class="font-weight-bold text-dark">' . htmlspecialchars($row->nama_karyawan) . '</span>' : '-';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $karyawan_dinas;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_sd_teknisi') {
			$dt    = $this->md_surat_list->getAllSdt();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/sd_teknisi/' . $row->id . '/1">' . $row->kode . '</a>';
				$aksi = '<button type="button" class="btn btn-sm btn-success btn-send-grup-sd mr-1" title="Kirim Notif ke Grup Visi Yosindo Medical" data-id="' . $row->id . '"><i class="fab fa-whatsapp"></i></button>';
				if (isAdmin()) {
					$aksi .= '<a href="javascript:void(0)" onclick="openAdminEditModal(\'surat_dinas\', \'' . encrypt($row->id) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
				}

				$karyawan_dinas = !empty($row->nama_karyawan) ? '<span class="font-weight-bold text-dark">' . htmlspecialchars($row->nama_karyawan) . '</span>' : '-';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $karyawan_dinas;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_spt') {
			$dt    = $this->md_surat_list->getAllSpt();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/serah_terima_kerja/' . $row->id . '/1">' . $row->kode . '</a>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				//$th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_surat_peringatan') {
			$tahun = $this->input->post('tahun');
			$dt    = $this->md_surat_list->getAllSp($tahun);
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/surat_peringatan/' . $row->id . '/1">' . $row->kode . '</a>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$nama_karyawan = !empty($row->nama_karyawan) ? $row->nama_karyawan : (!empty($row->nama) ? $row->nama : '-');
				$th[] = $nama_karyawan;
				$th[] = $row->kategori;
				// $th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_st') {
			$dt    = $this->md_surat_list->getAllSt();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/st/' . $row->id . '/1">' . $row->kode . '</a>';

				$aksi = '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/skd/' . $row->id . '"><i class="bx bx-trash"></i></button>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				// $th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_skd') {
			$dt    = $this->md_surat_list->getAllSkd();
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/skd/' . $row->id . '/1">' . $row->kode . '</a>';

				$aksi = '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/skd/' . $row->id . '"><i class="bx bx-trash"></i></button>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				// $th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_rekom') {
			$dt    = $this->md_surat_list->getAllRekom();
			// var_dump($dt);
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/rekom/' . $row->id . '/1">' . $row->kode . '</a>';

				$aksi = '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/skd/' . $row->id . '"><i class="bx bx-trash"></i></button>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				// $th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else if ($param == 'list_keterangan') {
			$dt    = $this->md_surat_list->getAllKeterangan();
			// var_dump($dt);
			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
				} else {
					$stat_surat = '<span class="badge badge-ecommerce badge-danger">Pengajuan Ditolak</span>';
				}

				$kode_surat	= '<a href="surat/show/detail_surat/keterangan/' . $row->id . '/1">' . $row->kode . '</a>';

				$aksi = '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="surat/delete/surat/skd/' . $row->id . '"><i class="bx bx-trash"></i></button>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				// $th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		} else {
			$dt    = $this->md_surat_list->getAllSurat();
			$cooldownMap = getWaResendCooldownMapFromRows('pb', $dt['data'], 'idPB', 3600);

			$start = $this->input->post('start');
			$data  = array();
			foreach ($dt['data'] as $row) {
				if ($row->stat_persetujuan == 0) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
				} else if ($row->stat_persetujuan == 1) {
					if ($row->aju_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
					} else if ($row->aju_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Finance</span>';
					}
				} else if ($row->stat_persetujuan == 2) {
					$stat_surat = '<span class="badge badge-ecommerce badge-primary">Laporan Diajukan</span>';
					if ($row->persetujuan_ga == 1) {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Disetujui GA</span>';
					} else if ($row->persetujuan_ga == 2) {
						$stat_surat = '<span class="badge badge-ecommerce badge-danger">Laporan Ditolak GA</span>';
					}
				} else if ($row->stat_persetujuan == 3) {
					if ($row->lap_ttd3 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-success">Laporan Disetujui</span>';
					} else if ($row->lap_ttd2 == "1") {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
					} else {
						$stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui Finance</span>';
					}
				} else {
					$stat_surat =  '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
				}

				if ($row->tglLaporan != "") {
					$laporan	= '<a href="surat/show/detail_surat/laporan_PB/' . $row->idPB . '" id="btn-l-pb" class="badge badge-ecommerce badge-success">Dilaporkan</a>';
				} else {
					$laporan	= '<span class="badge badge-ecommerce badge-warning">Menunggu</span>';
				}

				//$kategori 	= '<a href="surat/ttd_update/pb/1/ttd_1/'.$row->idPB.'">'.$row->kategori.'</a>';
				$kode_surat	= '<a href="surat/show/detail_surat/PB/' . $row->idPB . '/1">' . $row->kodePB . '</a>';
				$cooldownLeft = isset($cooldownMap[(int)$row->idPB]) ? $cooldownMap[(int)$row->idPB] : 0;
				$aksi         = $this->_buildPbActionButtons($row, $cooldownLeft, true);
				$cetak		= '<a href="surat/print_page/PB/' . $row->idPB . '">print</a>';

				$th = array();
				$th[] = ++$start;
				$th[] = $kode_surat;
				$th[] = $row->kategori;
				$th[] = $row->perihal;
				$th[] = $row->pengaju;
				$th[] = $laporan;
				$th[] = $stat_surat;
				$th[] = $aksi;
				$data[] = $th;
			}
			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		}
	}

	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
	// print ------------------------------------------------------------------------------------------------------------------------------------------------------------
	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------

	public function print_page($param1 = "", $param2 = "")
	{
		grantAccessFor('all');

		if ($param1 == 'PB') {
			$pb							= $this->md_surat_list->getPBById($param2);
			$page_data['page_name']     = 'v_print/print_pembiayaan';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Biaya Perjalanan Dinas';
			$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(1);
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'PB',
				'object'	=> $param1,
				'data_pb'	=> $this->md_surat_list->getPBById($param2),
				'detail'	=> $this->md_surat_list->getDetailPb($param2)
			];

			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Pengajuan Biaya Perjalanan Dinas ' . $pb[0]->kodePB;

			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_pembiayaan', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');

			//$this->load->view('pages/v_print/print_pembiayaan', $dt);

		} else if ($param1 == 'laporan_PB') {
			$pb	= $this->md_surat_list->getPBById($param2);

			$dt = [
				'title_pdf'	        => 'PB',
				'object'	        => $param1,
				'data_pb'	        => $this->md_surat_list->getPBById($param2),
				'detail'	        => $this->md_surat_list->getDetailLaporanPb($param2),
				'estimasi'	        => $this->md_surat_list->getDetailPb($param2),
				'catatan_finance'   => $this->md_surat_list->getDetailCatatanFinance($param2)
			];

			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Laporan Biaya Perjalanan Dinas ' . $pb[0]->kodePB;

			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_laporan_pembiayaan', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');

			//$this->load->view('pages/v_print/print_pembiayaan', $dt);	

		} else if ($param1 == 'spp') {
			$spp						= $this->md_surat_list->getSppById($param2);

			$dt = [
				'title_pdf'	=> 'spp',
				'object'	=> $param1,
				'data_spp'	=> $this->md_surat_list->getSppById($param2),
				'detail'	=> $this->md_surat_list->getDetailSpp($param2)
			];

			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Permintaan Pembayaran  ' . $spp[0]->kode;

			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_spp', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');
		} else if ($param1 == 'gc') {
			$gc							= $this->md_surat_list->getGcById($param2);

			$dt = [
				'title_pdf'	=> 'gc',
				'object'	=> $param1,
				'data_gc'	=> $this->md_surat_list->getGcById($param2),
				'detail'	=> $this->md_surat_list->getDetailGc($param2),
				'masternotifikasi' => $this->md_surat_list->getmasternotifikasi(3)
			];

			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Pengajuan Limit Gojek Corporate  ' . $gc[0]->kode;

			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_gc', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');
		} else if ($param1 == 'PBOK') {
			$pbok						= $this->md_surat_list->getPBOKById($param2);
			$page_data['page_name']     = 'v_print/print_pbok';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Biaya Perjalanan Dinas';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'PBOK',
				'object'	=> $param1,
				'data_pbok'	=> $this->md_surat_list->getPBOKById($param2),
				'detail'	=> $this->md_surat_list->getDetailPbok($param2)
			];

			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Pengajuan Biaya Oprasional Kantor ' . $pbok[0]->kodePBOK;

			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_pbok', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');
			//$this->load->view('pages/v_print/print_pembiayaan', $dt);
		} else if ($param1 == 'PBOK2') {
			$pbok	= $this->md_surat_list->getPBOKById($param2);
			$page_data['page_name']     = 'v_print/print_pbokdetail';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Biaya Perjalanan Dinas';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'PBOK',
				'object'	=> $param1,
				'data_pbok'	=> $this->md_surat_list->getPBOKById($param2),
				'detail'	=> $this->md_surat_list->getDetailPbok($param2)
			];

			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('L', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Pengajuan Biaya Oprasional Kantor ' . $pbok[0]->kodePBOK;

			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_pbokdetail', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');
			//$this->load->view('pages/v_print/print_pembiayaan', $dt);	
		} else if ($param1 == 'pbok_menjabat' || $param1 == 'PBOK_MENJABAT') {
			$this->print_pbok_menjabat($param2);
		} else if ($param1 == 'ppa_menjabat' || $param1 == 'PPA_MENJABAT') {
			$this->print_ppa_menjabat($param2);
		} else if ($param1 == 'kg') {
			$kg					= $this->md_surat_list->getKGById($param2);
			$page_data['pengguna']		= sessPenggunaId();
			$page_data['page_name']     = 'v_print/print_kg';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Kunjungan Gudang';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'kg',
				'object'	=> $param1,
				'data_kg'	=> $this->md_surat_list->getKGById($param2)
			];



			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Pengajuan Kunjungan Gudang ' . $kg[0]->kode;


			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_kg', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');
		} else if ($param1 == 'pkk') {
			$pkk						= $this->md_surat_list->getPKKById($param2);
			$page_data['pengguna']		= sessPenggunaId();
			$page_data['page_name']     = 'v_print/print_pkk';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Biaya Klaim Kas';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'pkk',
				'object'	=> $param1,
				'data_pkk'	=> $this->md_surat_list->getPKKById($param2),
				'detail'	=> $this->md_surat_list->getDetailPkk($param2),
				'detail1'	=> $this->md_surat_list->getDetailPkk1($param2),
				'detail2'	=> $this->md_surat_list->getDetailPkk2($param2)
			];

			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Pengajuan Klaim Kas ' . $pkk[0]->kodePKK;

			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_pkk', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');
		} else if ($param1 == 'pkketoll') {
			$pkk						= $this->md_surat_list->getPKKEtollById($param2);
			$page_data['pengguna']		= sessPenggunaId();
			$page_data['page_name']     = 'v_print/print_pkketoll';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Biaya Klaim Kas E-Toll';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'pkketoll',
				'object'	=> $param1,
				'data_pkk'	=> $this->md_surat_list->getPKKEtollById($param2),
				'detail'	=> $this->md_surat_list->getDetailPkkEtoll($param2),
				'detail1'	=> $this->md_surat_list->getDetailPkkEtoll1($param2),
				'detail2'	=> $this->md_surat_list->getDetailPkkEtoll2($param2)
			];

			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Pengajuan Klaim Kas E-Toll ' . $pkk[0]->kodePKK;

			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_pkketoll', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');
		} else if ($param1 == 'ppa') {
			$ppa							= $this->md_surat_list->getPpaById($param2);
			$page_data['page_name']     = 'v_print/print_ppa';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Pembelian dan Pemeliharaan Aset';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'ppa',
				'object'	=> $param1,
				'data_ppa'	=> $this->md_surat_list->getPpaById($param2),
				'detail'	=> $this->md_surat_list->getDetailPpa($param2)
			];

			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Pengajuan Pembelian dan Pemeliharaan Aset ' . $ppa[0]->kodePPA;

			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_ppa', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');
			//$this->load->view('pages/v_print/print_pembiayaan', $dt);
		} else if ($param1 == 'approval') {
			$approval					= $this->md_surat_list->getApprovalById($param2);
			$page_data['pengguna']		= sessPenggunaId();
			$page_data['page_name']     = 'v_print/print_approval';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Approval Harga';
			$page_data['masternotifikasi'] = $this->md_surat_list->getmasternotifikasi(8);
			$page_data['modal3'] 			= $this->md_surat_list->countApprovalModal($param2, 3)->num_rows();
			$page_data['modal2'] 			= $this->md_surat_list->countApprovalModal($param2, 2)->num_rows();
			$page_data['modal1'] 			= $this->md_surat_list->countApprovalModal($param2, 1)->num_rows();
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'approval',
				'object'	=> $param1,
				'data_approval'	=> $this->md_surat_list->getApprovalById($param2),
				'detail_approval'	=> $this->md_surat_list->getDetailApproval($param2)
			];
			// var_dump($dt['detail_approval']);
			// die;



			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Pengajuan Approval Harga ' . $approval[0]->kode;


			// page htmk yang akan di jadikan ke pdf
			if ($approval[0]->id_approval > 1162) {
				$html = $this->load->view('pages/v_print/print_approval', $dt, true);
			} else if ($approval[0]->id_approval > 1026 && $approval[0]->id_approval <= 1162) {
				$html = $this->load->view('pages/v_print/print_approval_2', $dt, true);
			} else {
				$html = $this->load->view('pages/v_print/print_approval_1', $dt, true);
			}
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');

			// $this->load->view('pages/v_print/print_pkk', $dt);

		} else if ($param1 == 'pd') {
			$pd					= $this->md_surat_list->getPdById($param2);
			$page_data['pengguna']		= sessPenggunaId();
			$page_data['page_name']     = 'v_print/print_pd';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Permintaan Dinas';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'Permintaan Dinas',
				'object'	=> $param1,
				'data_pd'	=> $this->md_surat_list->getPdById($param2),
				'detail_pd'	=> $this->md_surat_list->getDetailPd($param2)
			];
			// var_dump($dt['detail_approval']);
			// die;



			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Permintaan Dinas ' . $pd[0]->kode;


			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_pd', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');

			// $this->load->view('pages/v_print/print_pkk', $dt);

		} else if ($param1 == 'pd_karyawan') {
			$pd					= $this->md_surat_list->getPdKaryawanById($param2);
			$page_data['pengguna']		= sessPenggunaId();
			$page_data['page_name']     = 'v_print/print_pd_karyawan';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Permintaan Dinas';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'Permintaan Dinas',
				'object'	=> $param1,
				'data_pd'	=> $this->md_surat_list->getPdKaryawanById($param2),
				'detail_pd'	=> $this->md_surat_list->getDetailPdKaryawan($param2)
			];
			// var_dump($dt['detail_approval']);
			// die;



			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Permintaan Dinas ' . $pd[0]->kode;


			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_pd', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');

			// $this->load->view('pages/v_print/print_pkk', $dt);

		} else if ($param1 == 'pd_teknisi') {
			$pd					= $this->md_surat_list->getPdtById($param2);
			$page_data['pengguna']		= sessPenggunaId();
			$page_data['page_name']     = 'v_print/print_pd_teknisi';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Permintaan Dinas Teknisi';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'Permintaan Dinas Teknisi',
				'object'	=> $param1,
				'data_pdt'	=> $this->md_surat_list->getPdtById($param2),
				'detail_pdt'	=> $this->md_surat_list->getDetailPdt($param2)
			];
			// var_dump($dt['detail_approval']);
			// die;



			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Permintaan Dinas Teknisi ' . $pd[0]->kode;


			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_pd_teknisi', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');

			// $this->load->view('pages/v_print/print_pkk', $dt);

		} else if ($param1 == 'sd') {
			$sd					= $this->md_surat_list->getSDById($param2);
			$page_data['pengguna']		= sessPenggunaId();
			$page_data['page_name']     = 'v_print/print_sd';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Surat Dinas';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'sd',
				'object'	=> $param1,
				'data_sd'	=> $this->md_surat_list->getSDById($param2)
			];



			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Dinas ' . $sd[0]->kode;


			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_sd', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');

			// $this->load->view('pages/v_print/print_pkk', $dt);

		} else if ($param1 == 'sd_teknisi') {
			$sd					= $this->md_surat_list->getSdtById($param2);
			$page_data['pengguna']		= sessPenggunaId();
			$page_data['page_name']     = 'v_print/print_sd_teknisi';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Surat Dinas';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'sd',
				'object'	=> $param1,
				'data_sd'	=> $this->md_surat_list->getSdtById($param2)
			];



			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Dinas ' . $sd[0]->kode;


			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_sd_teknisi', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');

			// $this->load->view('pages/v_print/print_pkk', $dt);

		} else if ($param1 == 'st') {
			$st					= $this->md_surat_list->getSTById($param2);
			$page_data['pengguna']		= sessPenggunaId();
			$page_data['page_name']     = 'v_print/print_st';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Surat Tugas';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'st',
				'object'	=> $param1,
				'data_st'	=> $this->md_surat_list->getSTById($param2)
			];



			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Tugas ' . $st[0]->kode;


			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_st', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');

			// $this->load->view('pages/v_print/print_pkk', $dt);

		} else if ($param1 == 'sp') {
			$sp = $this->md_surat_list->getSPById($param2);
			$masterNotif = $this->md_surat_list->getmasternotifikasi(13);
			$dt = [
				'title_pdf'        => 'SURAT PERINGATAN KARYAWAN',
				'object'           => $param1,
				'data_sp'          => $sp,
				'masternotifikasi' => $masterNotif,
				'penandatangan_id' => !empty($sp[0]) ? $this->_resolveSpPenandatanganId($sp[0], $masterNotif) : ''
			];

			$mpdf = new Mpdf([
				'mode'             => 'utf-8',
				'format'           => 'A4',
				'orientation'      => 'P',
				'default_font'     => 'helvetica',
				'margin_top'       => 10,
				'margin_right'     => 16,
				'margin_bottom'    => 18,
				'margin_left'      => 16,
				'margin_footer'    => 6,
				'simpleTables'     => true,
				'packTableData'    => true,
				'useSubstitutions' => false,
				'autoScriptToLang' => false,
				'autoLangToFont'   => false,
				'dpi'              => 96,
				'img_dpi'          => 96
			]);

			$kode_safe = !empty($sp[0]->kode) ? str_replace(['/', '\\'], '-', $sp[0]->kode) : $param2;
			$file_pdf = 'Surat Peringatan ' . $kode_safe;

			if (!empty($sp) && $sp[0]->id > 65) {
				$mpdf->SetHTMLFooter(
					'<table width="100%" style="border-top: 1.5px solid #1b56a8; padding-top: 4px; font-family: helvetica, sans-serif; font-size: 8pt; color: #6b7280;">'
					. '<tr>'
					. '<td align="left"><b>PT Visi Yosindo Medikal</b> &mdash; Dokumen Resmi HRD</td>'
					. '<td align="center">Klasifikasi: Internal &amp; Rahasia &nbsp;|&nbsp; Kode: FRM-HRD-SP</td>'
					. '<td align="right">Hal. {PAGENO} / {nbpg}</td>'
					. '</tr></table>'
				);
				$html = $this->load->view('pages/v_print/print_sp', $dt, true);
			} else {
				$html = $this->load->view('pages/v_print/print_sp_1', $dt, true);
			}
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');
			exit;

		} else if ($param1 == 'skd') {
			$skd	= $this->md_surat_list->getSkdById($param2);

			$dt = [
				'title_pdf'	=> 'SURAT KEPUTUSAN DIREKSI',
				'object'	=> $param1,
				'data_skd'	=> $skd
			];

			$this->load->view('pages/v_print/print_skd', $dt);
			return;

		} else if ($param1 == 'rekom') {
			$reko					= $this->md_surat_list->getREKOMById($param2);
			$page_data['pengguna']		= sessPenggunaId();
			$page_data['page_name']     = 'v_print/print_rekom';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Surat Rekom';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'rekom',
				'object'	=> $param1,
				'data_rekom'	=> $this->md_surat_list->getREKOMById($param2)
			];



			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Rekom ' . $rekom[0]->kode;


			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_rekom', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');

			// $this->load->view('pages/v_print/print_pkk', $dt);

		} else if ($param1 == 'keterangan') {
			$reko					= $this->md_surat_list->getKETERANGANById($param2);
			$page_data['pengguna']		= sessPenggunaId();
			$page_data['page_name']     = 'v_print/print_keterangan';
			$page_data['page_title']    = 'Data Surat ';
			$page_data['page_desc']     = 'Pengajuan Surat Keterangan Aktif Bekerja';
			$this->load->view('index', $page_data);

			$dt = [
				'title_pdf'	=> 'keterangan',
				'object'	=> $param1,
				'data_keterangan'	=> $this->md_surat_list->getKETERANGANById($param2)
			];



			//load mpdf dan membuat page size 
			$mpdf = new Mpdf(['format' => 'A4']);

			//  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
			$mpdf->AddPage('P', '', '', '', '', '', '', '5', '5');

			// filename dari pdf ketika didownload
			$file_pdf = 'Surat Keterangan Aktif Bekerja ' . $keterangan[0]->kode;


			// page htmk yang akan di jadikan ke pdf
			$html = $this->load->view('pages/v_print/print_keterangan', $dt, true);
			$mpdf->WriteHTML($html);
			$mpdf->Output($file_pdf . '.pdf', 'I');

			// $this->load->view('pages/v_print/print_pkk', $dt);

		}
	}

	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
	// Notif Wa -------------------------------------------------------------------------------------------------------------------------------------------------------
	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------

	public function notifWaAddSurat($ulang, $detail)
	{
		//ambil data pengaju (gunakan namaPengaju eksplisit jika dikirim dari resend admin)
		if (!empty($detail['namaPengaju'])) {
			$namaPengaju = $detail['namaPengaju'];
		} else {
			$ambilDataPengaju = $this->md_pengguna->getById(sessPenggunaId());
			$namaPengaju      = !empty($ambilDataPengaju) ? $ambilDataPengaju[0]->nama : 'User';
		}

		for ($i = 1; $i <= $ulang; $i++) {
			if ($i == 1) {
				$idpenerima = $detail['idPenerima1'];
			} else if ($i == 2) {
				$idpenerima = $detail['idPenerima2'];
			}

			if (empty($idpenerima)) {
				continue;
			}

			$dataPenerima 	= $this->md_pengguna->getById($idpenerima);
			if (empty($dataPenerima)) {
				continue;
			}
			//abaikan error
			error_reporting(E_ALL & ~E_NOTICE);
			ini_set('display_errors', 0);
			//
			$nope           = $dataPenerima[0]->no_hp;
			$link_detail    = !empty($detail['link']) ? $detail['link'] : '';

			// Auto detect / fallback URL jika belum diisi
			if (empty($link_detail)) {
				$kode = !empty($detail['kode']) ? $detail['kode'] : '';
				$idSurat = !empty($detail['id']) ? $detail['id'] : '';

				if (empty($idSurat) && !empty($kode)) {
					if (strpos($kode, 'PBOK') !== false) {
						$row = $this->db->select('id_pbok')->where('kode_pbok', $kode)->get('surat_pbok')->row();
						if ($row) $idSurat = $row->id_pbok;
					} else if (strpos($kode, 'SPP') !== false) {
						$row = $this->db->select('id')->where('kode', $kode)->get('surat_permintaan_pembayaran')->row();
						if ($row) $idSurat = $row->id;
					} else if (strpos($kode, 'PB') !== false) {
						$row = $this->db->select('id_pb')->where('kode_pb', $kode)->get('surat_biaya_dinas')->row();
						if ($row) $idSurat = $row->id_pb;
					} else if (strpos($kode, 'GC') !== false) {
						$row = $this->db->select('id')->where('kode', $kode)->get('surat_gojek_corp')->row();
						if ($row) $idSurat = $row->id;
					} else if (strpos($kode, 'PKK') !== false) {
						$row = $this->db->select('id_pkk')->where('kode_pkk', $kode)->get('surat_pkk')->row();
						if ($row) $idSurat = $row->id_pkk;
					} else if (strpos($kode, 'PPA') !== false) {
						$row = $this->db->select('id_ppa')->where('kode_ppa', $kode)->get('surat_ppa')->row();
						if ($row) $idSurat = $row->id_ppa;
					} else if (strpos($kode, 'KG') !== false) {
						$row = $this->db->select('id')->where('kode', $kode)->get('surat_kunjungan_gudang')->row();
						if ($row) $idSurat = $row->id;
					} else if (strpos($kode, 'SPD') !== false || strpos($kode, 'SD') !== false) {
						$row = $this->db->select('id')->where('kode', $kode)->get('surat_pd_dinas')->row();
						if ($row) $idSurat = $row->id;
					} else if (strpos($kode, 'PD') !== false && $this->db->table_exists('surat_permintaan_dinas')) {
						$row = $this->db->select('id')->where('kode', $kode)->get('surat_permintaan_dinas')->row();
						if ($row) $idSurat = $row->id;
					} else if (strpos($kode, 'ST') !== false) {
						$row = $this->db->select('id')->where('kode', $kode)->get('surat_tugas')->row();
						if ($row) $idSurat = $row->id;
					}
				}

				if (!empty($idSurat)) {
					if (strpos($kode, 'PBOK') !== false) {
						$link_detail = 'surat/show/detail_surat/pbok/' . $idSurat . '/1';
					} else if (strpos($kode, 'PB') !== false) {
						$link_detail = 'surat/show/detail_surat/PB/' . $idSurat . '/1';
					} else if (strpos($kode, 'SPP') !== false) {
						$link_detail = 'surat/show/detail_surat/spp/' . $idSurat . '/1';
					} else if (strpos($kode, 'GC') !== false) {
						$link_detail = 'surat/show/detail_surat/gc/' . $idSurat . '/1';
					} else if (strpos($kode, 'PKK') !== false) {
						$link_detail = 'surat/show/detail_surat/pkk/' . $idSurat . '/1';
					} else if (strpos($kode, 'PPA') !== false) {
						$link_detail = 'surat/show/detail_surat/ppa/' . $idSurat . '/1';
					} else if (strpos($kode, 'KG') !== false) {
						$link_detail = 'surat/show/detail_surat/kg/' . $idSurat . '/1';
					} else if (strpos($kode, 'SPD') !== false || strpos($kode, 'SD') !== false) {
						$link_detail = 'surat/show/detail_surat/sd/' . $idSurat . '/1';
					} else if (strpos($kode, 'PD') !== false) {
						$link_detail = 'surat/show/detail_surat/pd/' . $idSurat . '/1';
					} else if (strpos($kode, 'ST') !== false) {
						$link_detail = 'surat/show/detail_surat/st/' . $idSurat . '/1';
					}
				}
			}

			$dataWa = [
				'namaSurat' 	=> $detail['namaSurat'],
				'noPenerima' 	=> $nope,
				'kodeSurat' 	=> $detail['kode'],
				'namaPengaju' 	=> $namaPengaju,
				'perihal' 		=> $detail['perihal'],
				'link' 		    => $link_detail,
				'namaPenerima' 	=> urlencode($detail['penerima'])
			];
			waSuratOpen($dataWa);
		}
	}

	public function notifWaApproval($ulang, $detail)
	{
		//ambil data pengaju
		$ambilDataPengaju 	= $this->md_pengguna->getById(sessPenggunaId());
		$namaPengaju		= $ambilDataPengaju[0]->nama;

		for ($i = 1; $i <= $ulang; $i++) {
			if ($i == 1) {
				$idpenerima = $detail['idPenerima1'];
			} else if ($i == 2) {
				$idpenerima = $detail['idPenerima2'];
			}

			if (empty($idpenerima)) {
				continue;
			}

			$dataPenerima 	= $this->md_pengguna->getById($idpenerima);
			if (empty($dataPenerima)) {
				continue;
			}
			//abaikan error
			error_reporting(E_ALL & ~E_NOTICE);
			ini_set('display_errors', 0);
			//
			$nope           = $dataPenerima[0]->no_hp;
			$dataWa = [
				'namaSurat' 	=> $detail['namaSurat'],
				'noPenerima' 	=> $nope,
				'kodeSurat' 	=> $detail['kode'],
				'namaPengaju' => $namaPengaju,
				'perihal' 		=> $detail['perihal'],
				'link'        => $detail['link'],
				'namaPenerima' 	=> urlencode($detail['penerima'])
			];
			waSuratOpenApproval($dataWa);
		}
	}

	public function notifWaAprov($surat, $ulang, $kirimWa, $detail)
	{
		//ambil data pengaju
		if ($surat == 'pb') {
			$ambilDataPengaju 	= $this->md_surat_list->getPBById($detail['id']);
			$namaSurat          = 'Surat Biaya Perjalanan Dinas';
		} else if ($surat == 'laporan_pb') {
			$ambilDataPengaju 	= $this->md_surat_list->getPBById($detail['id']);
			$namaSurat          = 'Surat Laporan Biaya Perjalanan Dinas';
		} else if ($surat == 'spp') {
			$ambilDataPengaju 	= $this->md_surat_list->getSppById($detail['id']);
			$namaSurat          = 'Surat Permintaan Pembayaran';
		} else if ($surat == 'gc') {
			$ambilDataPengaju 	= $this->md_surat_list->getGcById($detail['id']);
			$namaSurat          = 'Surat Pengajuan Limit Grab';
		} else if ($surat == 'pbok') {
			$ambilDataPengaju 	= $this->md_surat_list->getPBOKById($detail['id']);
			$namaSurat          = 'Surat Pengajuan Biaya Operasional Kantor';
		} else if ($surat == 'pkk') {
			$ambilDataPengaju 	= $this->md_surat_list->getPKKById($detail['id']);
			$namaSurat          = 'Surat Pengajuan Klaim Kas';
		} else if ($surat == 'pkketoll') {
			$ambilDataPengaju 	= $this->md_surat_list->getPKKEtollById($detail['id']);
			$namaSurat          = 'Surat Pengajuan Klaim E-Toll';
		} else if ($surat == 'kg') {
			$ambilDataPengaju 	= $this->md_surat_list->getKGById($detail['id']);
			$namaSurat          = 'Surat Kunjungan Gudang';
		} else if ($surat == 'lkg') {
			$ambilDataPengaju 	= $this->md_surat_list->getKGById($detail['id']);
			$namaSurat          = 'Laporan Kunjungan Gudang';
		} else if ($surat == 'ppa') {
			$ambilDataPengaju 	= $this->md_surat_list->getPpaById($detail['id']);
			$namaSurat          = 'Surat Pengajuan Pembelian dan Pemeliharaan Aset';
		} else if ($surat == 'approval') {
			$ambilDataPengaju 	= $this->md_surat_list->getApprovalById($detail['id']);
			$namaSurat          = 'Surat Approval';
		} else if ($surat == 'pd') {
			$ambilDataPengaju 	= $this->md_surat_list->getPdById($detail['id']);
			$namaSurat          = 'Surat Permintaan Dinas Marketing';
		} else if ($surat == 'sd') {
			$ambilDataPengaju 	= $this->md_surat_list->getSDById($detail['id']);
			$namaSurat          = 'Surat Dinas';
		} else if ($surat == 'pd_karyawan') {
			$ambilDataPengaju 	= $this->md_surat_list->getPdKaryawanById($detail['id']);
			$namaSurat          = 'Surat Permintaan Dinas Karyawan';
		} else if ($surat == 'st') {
			$ambilDataPengaju 	= $this->md_surat_list->getSTById($detail['id']);
			$namaSurat          = 'Surat Tugas';
		} else if ($surat == 'sp') {
			$ambilDataPengaju 	= $this->md_surat_list->getSPById($detail['id']);
			$namaSurat          = 'Surat Peringatan';
		} else if ($surat == 'rekom') {
			$ambilDataPengaju 	= $this->md_surat_list->getREKOMById($detail['id']);
			$namaSurat          = 'Surat Rekomendasi';
		} else if ($surat == 'keterangan') {
			$ambilDataPengaju 	= $this->md_surat_list->getKETERANGANById($detail['id']);
			$namaSurat          = 'Surat Keterangan';
		}


		$ttd_4 = "";

		if ($surat != 'pbok' && $surat != 'kg' && $surat != 'lkg' && $surat != 'pkk' && $surat != 'pkketoll' && $surat != 'ppa' && $surat != 'approval' && $surat != 'pd' && $surat != 'sd' && $surat != 'pd_karyawan'  && $surat != 'st' && $surat != 'sp' && $surat != 'rekom' && $surat != 'keterangan') {
			$namaPengaju		= $ambilDataPengaju[0]->pengaju;
			$kode               = $ambilDataPengaju[0]->kode;
			$perihal            = $ambilDataPengaju[0]->perihal;
			$idpengaju          = $ambilDataPengaju[0]->idPengaju;
		}

		if ($surat == 'pb' || $surat == 'laporan_pb') {
			$kode = $ambilDataPengaju[0]->kodePB;
		}
		if ($surat == 'pbok') {
			$kode           = $ambilDataPengaju[0]->kodePBOK;
			$perihal        = "";
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'pkk') {
			$kode           = $ambilDataPengaju[0]->kodePKK;
			$perihal        = $ambilDataPengaju[0]->keterangan_pengaju;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'pkketoll') {
			$kode           = $ambilDataPengaju[0]->kodePKK;
			$perihal        = $ambilDataPengaju[0]->keterangan_pengaju;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'kg' || $surat == 'lkg') {
			$kode           = $ambilDataPengaju[0]->kode;
			$perihal        = $ambilDataPengaju[0]->perihal;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'ppa') {
			$kode           = $ambilDataPengaju[0]->kodePPA;
			$perihal        = "";
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
			if ($kirimWa != 1) {
				$ttd_4  = "Director";
			}
		}
		if ($surat == 'approval') {
			$namaPengaju		= $ambilDataPengaju[0]->pengaju;
			$kode               = $ambilDataPengaju[0]->kode;
			$perihal 			= "";
			$idpengaju          = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'pd') {
			$namaPengaju		= $ambilDataPengaju[0]->pengaju;
			$kode               = $ambilDataPengaju[0]->kode;
			$perihal 			= "";
			$idpengaju          = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'sd') {
			$kode           = $ambilDataPengaju[0]->kode;
			$perihal        = $ambilDataPengaju[0]->perihal;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'pd_karyawan') {
			$namaPengaju		= $ambilDataPengaju[0]->pengaju;
			$kode               = $ambilDataPengaju[0]->kode;
			$perihal 			= "";
			$idpengaju          = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'st') {
			$kode           = $ambilDataPengaju[0]->kode;
			$perihal        = $ambilDataPengaju[0]->perihal;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'sp') {
			$kode           = $ambilDataPengaju[0]->kode;
			$perihal        = $ambilDataPengaju[0]->perihal;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'rekom') {
			$kode           = $ambilDataPengaju[0]->kode;
			$perihal        = $ambilDataPengaju[0]->perihal;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'keterangan') {
			$kode           = $ambilDataPengaju[0]->kode;
			$perihal        = $ambilDataPengaju[0]->perihal;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}

		// if($idpengaju == 1){
		//     $idpengaju == 63;
		// }

		//send notif wa
		$sentRecipients = [];
		for ($i = 1; $i <= $ulang; $i++) {
			if ($i == 1) {
				//id pengaju surat
				if ($kirimWa == 2) {
					$idpenerima = $idpengaju;
				} else {
					$idpenerima = $detail['idPenerima1'];
				}
			} else if ($i == 2) {
				//id ???
				$idpenerima = $detail['idPenerima2'];
			}

			if (empty($idpenerima) || in_array($idpenerima, $sentRecipients)) {
				continue;
			}
			$sentRecipients[] = $idpenerima;

			$dataPenerima 	= $this->md_pengguna->getById($idpenerima);
			if (empty($dataPenerima)) {
				continue;
			}
			error_reporting(E_ALL & ~E_NOTICE);
			ini_set('display_errors', 0);
			$nope           = $dataPenerima[0]->no_hp;
			$link_detail = "";
			if ($surat == 'pb' || $surat == 'laporan_pb') {
				$link_detail = 'surat/show/detail_surat/PB/' . $detail['id'] . '/1';
			} else if ($surat == 'spp') {
				$link_detail = 'surat/show/detail_surat/spp/' . $detail['id'] . '/1';
			} else if ($surat == 'gc') {
				$link_detail = 'surat/show/detail_surat/gc/' . $detail['id'] . '/1';
			} else if ($surat == 'pbok') {
				$link_detail = 'surat/show/detail_surat/pbok/' . $detail['id'] . '/1';
			} else if ($surat == 'pkk') {
				$link_detail = 'surat/show/detail_surat/pkk/' . $detail['id'] . '/1';
			} else if ($surat == 'pkketoll') {
				$link_detail = 'surat/show/detail_surat/pkketoll/' . $detail['id'] . '/1';
			} else if ($surat == 'kg' || $surat == 'lkg') {
				$link_detail = 'surat/show/detail_surat/kg/' . $detail['id'] . '/1';
			} else if ($surat == 'ppa') {
				$link_detail = 'surat/show/detail_surat/ppa/' . $detail['id'] . '/1';
			} else if ($surat == 'approval') {
				$link_detail = 'surat/show/detail_surat/approval/' . $detail['id'] . '/1';
			} else if ($surat == 'pd') {
				$link_detail = 'surat/show/detail_surat/pd/' . $detail['id'] . '/1';
			} else if ($surat == 'sd') {
				$link_detail = 'surat/show/detail_surat/sd/' . $detail['id'] . '/1';
			} else if ($surat == 'pd_karyawan') {
				$link_detail = 'surat/show/detail_surat/pd_karyawan/' . $detail['id'] . '/1';
			} else if ($surat == 'pd_teknisi') {
				$link_detail = 'surat/show/detail_surat/pd_teknisi/' . $detail['id'] . '/1';
			} else if ($surat == 'sp') {
				$link_detail = 'surat/show/detail_surat/surat_peringatan/' . $detail['id'] . '/1';
			} else if ($surat == 'st') {
				$link_detail = 'surat/show/detail_surat/st/' . $detail['id'] . '/1';
			} else if ($surat == 'rekom') {
				$link_detail = 'surat/show/detail_surat/rekom/' . $detail['id'] . '/1';
			} else if ($surat == 'keterangan') {
				$link_detail = 'surat/show/detail_surat/keterangan/' . $detail['id'] . '/1';
			}
			if (!empty($detail['link'])) {
				$link_detail = $detail['link'];
			}

			$dataWa = [
				'id'            => $detail['id'],
				'link'          => $link_detail,
				'namaSurat' 	=> $namaSurat,
				'noPenerima' 	=> $nope,
				'kodeSurat' 	=> $kode,
				'namaPengaju' 	=> $namaPengaju,
				'perihal' 		=> $perihal,
				'namaPenerima' 	=> $detail['penerima'],
				'ttd_sebelum1' 	=> $detail['ttd_sebelum1'],
				'ttd_sebelum2' 	=> $detail['ttd_sebelum2'],
				'ttd_sebelum3' 	=> $detail['ttd_sebelum3'],
				'ttd_sebelum4' 	=> $ttd_4
			];

			if ($kirimWa == '1') {
				waSuratAprovOnProg($dataWa);
			} else if ($kirimWa == '2') {
				waSuratAprovAll($dataWa);
			} else if ($kirimWa == '3') {
				waSuratAprovAllToFinance($dataWa);
			} else if ($kirimWa == '4') {
				waSuratAprovAllToSecurity($dataWa);
			} else if ($kirimWa == '5') {
				waSuratAprovAllToDirector($dataWa);
			} else if ($kirimWa == '6') {
				waSuratAprovAllToKaryawan($dataWa);
			} else if ($kirimWa == '7') {
				waSuratAprovAllToKaryawanTugas($dataWa);
			}
		}
	}

	public function notifWaAprovSpp($ulang, $param, $detail)
	{
		//ambil data pengaju
		$ambilDataPengaju 	= $this->md_surat_list->getSppById($detail['id']);
		$namaPengaju		= $ambilDataPengaju[0]->pengaju;
		$kode               = $ambilDataPengaju[0]->kode;
		$perihal            = $ambilDataPengaju[0]->perihal;
		$idpengaju          = $ambilDataPengaju[0]->idPengaju;

		if ($idpengaju == 1) {
			$idpengaju == 63;
		}

		//send notif wa
		$sentRecipients = [];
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

			if (empty($idpenerima) || in_array($idpenerima, $sentRecipients)) {
				continue;
			}
			$sentRecipients[] = $idpenerima;

			$dataPenerima 	= $this->md_pengguna->getById($idpenerima);
			if (empty($dataPenerima)) {
				continue;
			}
			$nope           = $dataPenerima[0]->no_hp;
			$dataWa = [
				'id'            => $detail['id'],
				'link'          => 'surat/show/detail_surat/spp/' . $detail['id'] . '/1',
				'namaSurat' 	=> $detail['namaSurat'],
				'noPenerima' 	=> $nope,
				'kodeSurat' 	=> $kode,
				'namaPengaju' 	=> $namaPengaju,
				'perihal' 		=> $perihal,
				'namaPenerima' 	=> ($param == 2 ? $namaPengaju : $detail['penerima']),
				'ttd_sebelum1' 	=> $detail['ttd_sebelum1'],
				'ttd_sebelum2' 	=> $detail['ttd_sebelum2'],
				'ttd_sebelum3' 	=> $detail['ttd_sebelum3'],
				'ttd_sebelum4' 	=> ''
			];

			if ($param == '1') {
				waSuratAprovOnProg($dataWa);
			} else if ($param == '2') {
				waSuratAprovAll($dataWa);
			}
		}
	}

	public function notifWaAprovPeringatan($ulang, $param, $detail)
	{
		//ambil data pengaju
		$ambilDataPengaju 	= $this->md_surat_list->getSPById($detail['id']);
		$kode           = $ambilDataPengaju[0]->kode;
		$perihal        = $ambilDataPengaju[0]->perihal;
		$namaPengaju		= $ambilDataPengaju[0]->pengaju;
		$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		$idKar					= $ambilDataPengaju[0]->nama;


		$namaSurat          = 'Surat Peringatan';

		if ($idpengaju == 1) {
			$idpengaju == 63;
		}

		//send notif wa
		$sentRecipients = [];
		for ($i = 1; $i <= $ulang; $i++) {
			if ($i == 1) {
				//id pengaju surat
				if ($param == 1) {
					$idpenerima = $idpengaju;
				} else {
					$idpenerima = $detail['idPenerima1'];
				}
			} else if ($i == 2) {
				//id ???
				$idpenerima = $detail['idPenerima2'];
			}

			if (empty($idpenerima) || in_array($idpenerima, $sentRecipients)) {
				continue;
			}
			$sentRecipients[] = $idpenerima;

			$dataPenerima 	= $this->md_pengguna->getById($idpenerima);
			if (empty($dataPenerima)) {
				continue;
			}
			$nope           = $dataPenerima[0]->no_hp;

			$dataPenerimaSP 	= $this->md_pengguna->getById($idKar);
			$namaSP           = !empty($dataPenerimaSP) ? $dataPenerimaSP[0]->nama : '-';

			$dataWa = [
				'id'            => $detail['id'],
				'link'          => 'surat/show/detail_surat/surat_peringatan/' . $detail['id'] . '/1',
				'namaSurat' 	=> $namaSurat,
				'noPenerima' 	=> $nope,
				'kodeSurat' 	=> $kode,
				'namaPengaju' 	=> $namaPengaju,
				'perihal' 		=> $perihal,
				'namaSP' 		=> $namaSP,
				'namaPenerima' 	=> $detail['penerima'],
				'ttd_sebelum1' 	=> $detail['ttd_sebelum1'],
				'ttd_sebelum2' 	=> $detail['ttd_sebelum2'],
				'ttd_sebelum3' 	=> $detail['ttd_sebelum3'],
				'ttd_sebelum4' 	=> ''
			];

			if ($param == '1') {
				waSuratAprovAll($dataWa);
			} else if ($param == '2') {
				waSuratAprovAllSpKar($dataWa);
			} else if ($param == '3') {
				// Deactivated logic for Kardonal notification by request
				// waApprovSpKardonal($dataWa);
			}
		}
	}

	private function _canAccSpPerusahaan($curUserId, $penandatanganId)
	{
		$cur = (string) $curUserId;
		$ttd = (string) $penandatanganId;
		if ($cur === '') return false;
		// Pejabat penandatangan di surat, atau akun HRD (69) & Dian Melati Amelia (744)
		return ($cur === $ttd || in_array($cur, array('69', '744'), true));
	}

	private function _resolveSpPenandatanganId($spObj, $masterNotif)
	{
		if (!empty($spObj->id_penandatangan)) {
			return (string) $spObj->id_penandatangan;
		}
		if (!empty($spObj->nama_penandatangan)) {
			$match = $this->db->select('pengguna_id')->from('pengguna')->where('nama', $spObj->nama_penandatangan)->limit(1)->get()->row();
			if ($match) {
				return (string) $match->pengguna_id;
			}
		}
		if ((int) $spObj->id > 65) {
			return !empty($masterNotif[0]->disetujui1) ? (string) $masterNotif[0]->disetujui1 : '744';
		}
		return !empty($masterNotif[0]->verifikasi1) ? (string) $masterNotif[0]->verifikasi1 : '33';
	}

	public function send_notif_grup_sd($id = '')
	{
		header('Content-Type: application/json');
		$id = (int) $id;
		if ($id <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'ID Surat Dinas tidak valid.'));
			die;
		}

		$linkGdrive = trim((string) $this->input->post('link_gdrive', TRUE));
		if (empty($linkGdrive)) {
			echo json_encode(array('status' => 'error', 'message' => 'Link Google Drive arsipan surat dinas wajib diisi.'));
			die;
		}

		$sdRow = $this->md_surat_list->getSDById($id);
		if (empty($sdRow[0])) {
			echo json_encode(array('status' => 'error', 'message' => 'Data Surat Dinas tidak ditemukan.'));
			die;
		}

		// Simpan link GDrive arsipan ke kolom lampiran surat_pd_dinas
		$this->db->where('id', $id)->update('surat_pd_dinas', array('lampiran' => $linkGdrive));

		$sd = $sdRow[0];
		$dataSd = array(
			'kode'             => !empty($sd->kode) ? $sd->kode : '-',
			'nama_karyawan'    => !empty($sd->nama_karyawan) ? $sd->nama_karyawan : (!empty($sd->pengaju) ? $sd->pengaju : '-'),
			'jabatan_karyawan' => !empty($sd->jabatan_karyawan) ? $sd->jabatan_karyawan : '-',
			'lokasi_dinas'     => !empty($sd->lokasi_dinas) ? $sd->lokasi_dinas : '-',
			'tgl_dinas'        => !empty($sd->tgl_dinas) ? $sd->tgl_dinas : '-',
			'tgl_dinas_akhir'  => !empty($sd->tgl_dinas_akhir) ? $sd->tgl_dinas_akhir : '-',
			'perihal'          => !empty($sd->perihal) ? $sd->perihal : '-',
			'link_gdrive'      => $linkGdrive,
		);

		$this->_sendNotifGrupSuratDinas($dataSd);

		echo json_encode(array('status' => 'success', 'message' => 'Link arsip GDrive disimpan & notifikasi Surat Dinas (' . $dataSd['kode'] . ') berhasil dikirim ke grup Visi Yosindo Medical.'));
		die;
	}

	private function _sendNotifGrupSuratDinas($dataSd)
	{
		if (empty($dataSd)) return;

		$this->config->load('fonnte_absensi', TRUE);
		$token   = $this->config->item('fonnte_absensi_token', 'fonnte_absensi');
		$groupId = $this->config->item('fonnte_absensi_group_id', 'fonnte_absensi');
		$apiUrl  = $this->config->item('fonnte_absensi_api_url', 'fonnte_absensi');

		if (empty($token) || empty($groupId) || empty($apiUrl)) {
			return;
		}

		$kode      = !empty($dataSd['kode']) ? $dataSd['kode'] : '-';
		$nama      = !empty($dataSd['nama_karyawan']) ? $dataSd['nama_karyawan'] : '-';
		$jabatan   = !empty($dataSd['jabatan_karyawan']) ? $dataSd['jabatan_karyawan'] : '-';
		$lokasi    = !empty($dataSd['lokasi_dinas']) ? $dataSd['lokasi_dinas'] : '-';
		$tglMulai  = !empty($dataSd['tgl_dinas']) ? $dataSd['tgl_dinas'] : '-';
		$tglAkhir   = !empty($dataSd['tgl_dinas_akhir']) ? $dataSd['tgl_dinas_akhir'] : '-';
		$perihal    = !empty($dataSd['perihal']) ? $dataSd['perihal'] : '-';
		$linkGdrive = !empty($dataSd['link_gdrive']) ? $dataSd['link_gdrive'] : '-';

		$pesan = "*Info Surat Dinas*\n\n"
			. "Surat Dinas Karyawan, telah disetujui General Affair & General Manager:\n"
			. "• *No. Surat:* {$kode}\n"
			. "• *Nama:* {$nama}\n"
			. "• *Jabatan:* {$jabatan}\n"
			. "• *Lokasi:* {$lokasi}\n"
			. "• *Tanggal:* {$tglMulai} s/d {$tglAkhir}\n"
			. "• *Perihal:* {$perihal}\n"
			. "• *Link Arsip:* {$linkGdrive}";

		$ch = curl_init();
		curl_setopt_array($ch, array(
			CURLOPT_URL            => $apiUrl,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING       => '',
			CURLOPT_MAXREDIRS      => 10,
			CURLOPT_TIMEOUT        => 10,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST  => 'POST',
			CURLOPT_POSTFIELDS     => array(
				'target'  => $groupId,
				'message' => $pesan,
				'delay'   => '3-5',
			),
			CURLOPT_HTTPHEADER     => array(
				'Authorization: ' . $token,
			),
		));
		@curl_exec($ch);
		curl_close($ch);
	}

	public function resend_notif_sp($id = '')
	{
		header('Content-Type: application/json');
		$id = (int) $id;
		if ($id <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'ID Surat Peringatan tidak valid.'));
			die;
		}

		$spRow = $this->md_surat_list->getSPById($id);
		if (empty($spRow[0])) {
			echo json_encode(array('status' => 'error', 'message' => 'Data Surat Peringatan tidak ditemukan.'));
			die;
		}

		$spObj = $spRow[0];
		if (empty($spObj->nama)) {
			echo json_encode(array('status' => 'error', 'message' => 'Penerima SP belum ditentukan pada surat ini.'));
			die;
		}

		$namaKyw = !empty($spObj->namasp) ? $spObj->namasp : $spObj->nama;
		$this->_sendSpNotif(
			array((string) $spObj->nama),
			$spObj,
			'Pemberitahuan Surat Peringatan',
			'Anda menerima *' . $spObj->perihal . '* yang ditujukan kepada *' . $namaKyw . '*. Silakan periksa detail surat melalui tautan berikut.',
			'Pemberitahuan SP: ' . $spObj->kode . ' (' . $namaKyw . ')'
		);

		echo json_encode(array('status' => 'success', 'message' => 'Notifikasi berhasil dikirim ulang kepada ' . $namaKyw . '.'));
		die;
	}

	private function _sendSpNotif($recipientIds, $spObj, $waTitle, $waBody, $notifKeterangan)
	{
		if (empty($recipientIds) || !$spObj) return;

		$detailRel = 'surat/show/detail_surat/surat_peringatan/' . $spObj->id . '/1';
		$detailUrl = 'https://office.visiyosindo.id/' . $detailRel;
		$sent = array();

		foreach ((array) $recipientIds as $uid) {
			$uid = trim((string) $uid);
			if (empty($uid) || $uid === '0' || in_array($uid, $sent, true)) {
				continue;
			}
			$sent[] = $uid;

			$userRows = $this->md_pengguna->getById($uid);
			if (empty($userRows[0])) {
				continue;
			}
			$user = $userRows[0];

			// 1. Notifikasi in-app
			$notif = array(
				'jenis'           => 13,
				'idsurat'         => $spObj->id,
				'idpenggunaakses' => sessPenggunaId(),
				'id_pengguna'     => $uid,
				'keterangan'      => $notifKeterangan,
				'link'            => encryptvym($detailRel),
				'status'          => 0,
				'nohp'            => !empty($user->no_hp) ? $user->no_hp : '',
				'email'           => !empty($user->email) ? $user->email : ''
			);
			$this->md_surat_list->addNotifikasi($notif);

			// 2. Notifikasi WhatsApp
			if (!empty($user->no_hp)) {
				$dataWa = array(
					'devId'    => hostWa('2'),
					'penerima' => $user->no_hp,
					'pesan'    => '*' . $waTitle . '*'
						. '%0A%0ADear ' . $user->nama . ','
						. '%0A' . $waBody
						. '%0A%0ANomor Surat : ' . $spObj->kode
						. '%0APerihal : ' . $spObj->perihal
						. '%0A%0ALihat detail surat:'
						. '%0A' . $detailUrl
						. '%0A%0ATerima kasih.'
				);
				sendWa($dataWa);
			}
		}
	}

	public function notifWaAprovKeterangan($ulang, $param, $detail)
	{
		//ambil data pengaju
		$ambilDataPengaju 	= $this->md_surat_list->getKETERANGANById($detail['id']);
		$kode           = $ambilDataPengaju[0]->kode;
		$perihal        = $ambilDataPengaju[0]->perihal;
		$namaPengaju		= $ambilDataPengaju[0]->nama;
		$idpengaju      = $ambilDataPengaju[0]->idPengaju;


		$namaSurat          = 'Surat Keterangan Bekerja';

		if ($idpengaju == 1) {
			$idpengaju == 63;
		}

		//send notif wa
		$sentRecipients = [];
		for ($i = 1; $i <= $ulang; $i++) {
			if ($i == 1) {
				//id pengaju surat
				if ($param == 1) {
					$idpenerima = $idpengaju;
				} else {
					$idpenerima = $detail['idPenerima1'];
				}
			} else if ($i == 2) {
				//id ???
				$idpenerima = $detail['idPenerima2'];
			}

			if (empty($idpenerima) || in_array($idpenerima, $sentRecipients)) {
				continue;
			}
			$sentRecipients[] = $idpenerima;

			$dataPenerima 	= $this->md_pengguna->getById($idpenerima);
			$nope           = $dataPenerima[0]->no_hp;

			$dataWa = [
				'id'            => $detail['id'],
				'link'          => 'surat/show/detail_surat/keterangan/' . $detail['id'] . '/1',
				'namaSurat' 	=> $namaSurat,
				'noPenerima' 	=> $nope,
				'kodeSurat' 	=> $kode,
				'namaPengaju' 	=> $namaPengaju,
				'perihal' 		=> $perihal,
				'namaPenerima' 	=> $detail['penerima'],
				'ttd_sebelum1' 	=> $detail['ttd_sebelum1'],
				'ttd_sebelum2' 	=> $detail['ttd_sebelum2'],
				'ttd_sebelum3' 	=> $detail['ttd_sebelum3'],
				'ttd_sebelum4' 	=> ''
			];

			if ($param == '1') {
				waSuratAprovAll($dataWa);
			} else if ($param == '2') {
				waSuratAprovAllKeterangan($dataWa);
			}
		}
	}


	public function notifWaAprovPdt($ulang, $param, $detail)
	{
		//ambil data pengaju
		$ambilDataPengaju = $this->md_surat_list->getPdtById($detail['id']);
		if (empty($ambilDataPengaju)) {
			// handle error data kosong
			return "Error: no data found for id " . $detail['id'];
		}
		$namaPengaju = $ambilDataPengaju[0]->pengaju;
		$kode = $ambilDataPengaju[0]->kode;
		$perihal = $ambilDataPengaju[0]->perihal;
		$idpengaju = $ambilDataPengaju[0]->idPengaju;
		// if($idpengaju == 1) {
		//     $idpengaju == 63;
		// }

		//send notif wa
		$sentRecipients = [];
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

			if (empty($idpenerima) || in_array($idpenerima, $sentRecipients)) {
				continue;
			}
			$sentRecipients[] = $idpenerima;

			$dataPenerima = $this->md_pengguna->getById($idpenerima);
			if (empty($dataPenerima)) {
				continue;
			}
			$nope = $dataPenerima[0]->no_hp;
			$dataWa = [
				'id'            => $detail['id'],
				'link'          => 'surat/show/detail_surat/pd_teknisi/' . $detail['id'] . '/1',
				'namaSurat'     => $detail['namaSurat'],
				'noPenerima'    => $nope,
				'kodeSurat'     => $kode,
				'namaPengaju'   => $namaPengaju,
				'perihal'       => $perihal,
				'namaPenerima'  => $detail['penerima'],
				'ttd_sebelum1'  => $detail['ttd_sebelum1'],
				'ttd_sebelum2'  => $detail['ttd_sebelum2'],
				'ttd_sebelum3'  => $detail['ttd_sebelum3'],
				'ttd_sebelum4'  => ''
			];

			if ($param == '1') {
				waSuratAprovOnProg($dataWa);
			} else if ($param == '2') {
				waSuratAprovAll($dataWa);
			}
		}
		ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
	}

	//notif approve sp
	public function notifWaAprovSp($ulang, $param, $detail)
	{
		//ambil data pengaju
		$ambilDataPengaju = $this->md_surat_list->getSpById($detail['id']);
		if (empty($ambilDataPengaju)) {
			// handle error data kosong
			return "Error: no data found for id " . $detail['id'];
		}
		$namaPengaju = $ambilDataPengaju[0]->pengaju;
		$kode = $ambilDataPengaju[0]->kode;
		$perihal = $ambilDataPengaju[0]->perihal;
		$idpengaju = $ambilDataPengaju[0]->idPengaju;
		// if($idpengaju == 1) {
		//     $idpengaju == 63;
		// }

		//send notif wa
		$sentRecipients = [];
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

			if (empty($idpenerima) || in_array($idpenerima, $sentRecipients)) {
				continue;
			}
			$sentRecipients[] = $idpenerima;

			$dataPenerima = $this->md_pengguna->getById($idpenerima);
			if (empty($dataPenerima)) {
				continue;
			}
			$nope = $dataPenerima[0]->no_hp;
			$dataWa = [
				'id'            => $detail['id'],
				'link'          => 'surat/show/detail_surat/surat_peringatan/' . $detail['id'] . '/1',
				'namaSurat'     => $detail['namaSurat'],
				'noPenerima'    => $nope,
				'kodeSurat'     => $kode,
				'namaPengaju'   => $namaPengaju,
				'perihal'       => $perihal,
				'namaPenerima'  => $detail['penerima'],
				'ttd_sebelum1'  => $detail['ttd_sebelum1'],
				'ttd_sebelum2'  => $detail['ttd_sebelum2'],
				'ttd_sebelum3'  => $detail['ttd_sebelum3'],
				'ttd_sebelum4'  => ''
			];

			if ($param == '1') {
				waSuratAprovOnProg($dataWa);
			} else if ($param == '2') {
				waSuratAprovAll($dataWa);
			}
		}
		ajaxReturnDie('success', 'Surat Berhasil Disetujui', TRUE);
	}
	//end
	public function notifWaAprovPb($ulang, $param, $detail)
	{
		//ambil data pengaju
		$ambilDataPengaju 	= $this->md_surat_list->getPBById($detail['id']);
		$namaPengaju		= $ambilDataPengaju[0]->pengaju;
		$kode               = $ambilDataPengaju[0]->kodePB;
		$perihal            = $ambilDataPengaju[0]->perihal;
		$idpengaju          = $ambilDataPengaju[0]->idPengaju;

		if ($idpengaju == 1) {
			$idpengaju == 63;
		}

		//send notif wa
		$sentRecipients = [];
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

			if (empty($idpenerima) || in_array($idpenerima, $sentRecipients)) {
				continue;
			}
			$sentRecipients[] = $idpenerima;

			$dataPenerima 	= $this->md_pengguna->getById($idpenerima);
			if (empty($dataPenerima)) {
				continue;
			}
			$nope           = $dataPenerima[0]->no_hp;
			$dataWa = [
				'id'            => $detail['id'],
				'link'          => !empty($detail['link']) ? $detail['link'] : 'surat/show/detail_surat/PB/' . $detail['id'] . '/1',
				'namaSurat' 	=> $detail['namaSurat'],
				'noPenerima' 	=> $nope,
				'kodeSurat' 	=> $kode,
				'namaPengaju' 	=> $namaPengaju,
				'perihal' 		=> $perihal,
				'namaPenerima' 	=> $detail['penerima'],
				'ttd_sebelum1' 	=> $detail['ttd_sebelum1'],
				'ttd_sebelum2' 	=> $detail['ttd_sebelum2'],
				'ttd_sebelum3' 	=> $detail['ttd_sebelum3'],
				'ttd_sebelum4' 	=> ''
			];

			if ($param == '1') {
				waSuratAprovOnProg($dataWa);
			} else if ($param == '2') {
				waSuratAprovAll($dataWa);
			}
		}
	}

	public function notifWaAprovGc($ulang, $param, $detail)
	{
		//ambil data pengaju
		$ambilDataPengaju 	= $this->md_surat_list->getGcById($detail['id']);
		$namaPengaju		= $ambilDataPengaju[0]->pengaju;
		$kode               = $ambilDataPengaju[0]->kode;
		$perihal            = $ambilDataPengaju[0]->perihal;
		$idpengaju          = $ambilDataPengaju[0]->idPengaju;

		if ($idpengaju == 1) {
			$idpengaju == 63;
		}

		//send notif wa
		$sentRecipients = [];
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

			if (empty($idpenerima) || in_array($idpenerima, $sentRecipients)) {
				continue;
			}
			$sentRecipients[] = $idpenerima;

			$dataPenerima 	= $this->md_pengguna->getById($idpenerima);
			$nope           = $dataPenerima[0]->no_hp;
			$dataWa = [
				'id'            => $detail['id'],
				'link'          => 'surat/show/detail_surat/gc/' . $detail['id'] . '/1',
				'namaSurat' 	=> $detail['namaSurat'],
				'noPenerima' 	=> $nope,
				'kodeSurat' 	=> $kode,
				'namaPengaju' 	=> $namaPengaju,
				'perihal' 		=> $perihal,
				'namaPenerima' 	=> $detail['penerima'],
				'ttd_sebelum1' 	=> $detail['ttd_sebelum1'],
				'ttd_sebelum2' 	=> $detail['ttd_sebelum2'],
				'ttd_sebelum3' 	=> $detail['ttd_sebelum3'],
				'ttd_sebelum4' 	=> ''
			];

			if ($param == '1') {
				waSuratAprovOnProg($dataWa);
			} else if ($param == '2') {
				waSuratAprovAll($dataWa);
			}
		}
	}

	public function notifWaRejectPb($detail)
	{
		//ambil data pengaju
		$ambilDataPengaju 	= $this->md_surat_list->getPBById($detail['idSurat']);
		$namaPengaju		= $ambilDataPengaju[0]->pengaju;
		$kode               = $ambilDataPengaju[0]->kodePB;
		$perihal            = $ambilDataPengaju[0]->perihal;
		$idpengaju          = $ambilDataPengaju[0]->idPengaju;

		if ($idpengaju == 1) {
			$idpengaju == 63;
		}

		//ambil nomor
		$dataPenerima 	= $this->md_pengguna->getById($idpengaju);
		$nope           = $dataPenerima[0]->no_hp;
		$dataPenolak 	= $this->md_pengguna->getById($detail['idPenolak']);
		$nopePenolak    = $dataPenolak[0]->no_hp;

		//send notif wa
		$dataWa = [
			'id'            => $detail['idSurat'],
			'link'          => 'surat/show/detail_surat/PB/' . $detail['idSurat'] . '/1',
			'namaSurat' 	=> $detail['namaSurat'],
			'noPenerima' 	=> $nope,
			'kodeSurat' 	=> $kode,
			'namaPengaju' 	=> $namaPengaju,
			'perihal' 		=> $perihal,
			'namaPenolak' 	=> $detail['namaPenolak'],
			'noPenolak' 	=> $nopePenolak
		];
		waSuratReject($dataWa);
	}

	public function notifWaReject($surat, $detail)
	{
		//ambil data pengaju
		if ($surat == 'spp') {
			$ambilDataPengaju 	= $this->md_surat_list->getSppById($detail['idSurat']);
			$namaSurat          = 'Surat Permintaan Pembayaran';
		} else if ($surat == 'gc') {
			$ambilDataPengaju 	= $this->md_surat_list->getGcById($detail['idSurat']);
			$namaSurat          = 'Surat Pengajuan Limit Grab';
		} else if ($surat == 'kg') {
			$ambilDataPengaju 	= $this->md_surat_list->getKGById($detail['idSurat']);
			$namaSurat          = 'Surat Kunjungan Gudang';
		} else if ($surat == 'lkg') {
			$ambilDataPengaju 	= $this->md_surat_list->getKGById($detail['idSurat']);
			$namaSurat          = 'Laporan Kunjungan Gudang';
		} else if ($surat == 'pkk') {
			$ambilDataPengaju 	= $this->md_surat_list->getPKKById($detail['idSurat']);
			$namaSurat          = 'Surat Pengajuan Klaim Kas';
		} else if ($surat == 'pkketoll') {
			$ambilDataPengaju 	= $this->md_surat_list->getPKKEtollById($detail['idSurat']);
			$namaSurat          = 'Surat Pengajuan Klaim E-Toll';
		} else if ($surat == 'ppa') {
			$ambilDataPengaju 	= $this->md_surat_list->getPpaById($detail['idSurat']);
			$namaSurat          = 'Surat Pengajuan Pembelian dan Pemeliharaan Aset';
		} else if ($surat == 'pd') {
			$ambilDataPengaju 	= $this->md_surat_list->getPdById($detail['idSurat']);
			$namaSurat          = 'Surat Permintaan Dinas Marketing';
		} else if ($surat == 'sd') {
			$ambilDataPengaju 	= $this->md_surat_list->getSDById($detail['idSurat']);
			$namaSurat          = 'Surat Dinas Marketing';
		} else if ($surat == 'pd_karyawan') {
			$ambilDataPengaju 	= $this->md_surat_list->getPdKaryawanById($detail['idSurat']);
			$namaSurat          = 'Surat Permintaan Dinas Karyawan';
		} else if ($surat == 'pd_teknisi') {
			$ambilDataPengaju 	= $this->md_surat_list->getPdtById($detail['idSurat']);
			$namaSurat          = 'Surat Permintaan Dinas Teknisi';
		} else if ($surat == 'approval') {
			$ambilDataPengaju 	= $this->md_surat_list->getApprovalById($detail['idSurat']);
			$namaSurat          = 'Surat Approval';
		} else if ($surat == 'st') {
			$ambilDataPengaju 	= $this->md_surat_list->getSTById($detail['idSurat']);
			$namaSurat          = 'Surat Tugas';
		} else if ($surat == 'sp') {
			$ambilDataPengaju 	= $this->md_surat_list->getSPById($detail['idSurat']);
			$namaSurat          = 'Surat Peringatan';
		}

		if ($surat != 'pbok' && $surat != 'kg' && $surat != 'lkg' && $surat != 'pkk' && $surat != 'pkketoll' && $surat != 'ppa' && $surat != 'pd' && $surat != 'sd' && $surat != 'pd_karyawan'  && $surat != 'pd_teknisi' && $surat != 'approval' && $surat != 'st' && $surat != 'sp') {
			$namaPengaju		= $ambilDataPengaju[0]->pengaju;
			$kode               = $ambilDataPengaju[0]->kode;
			$perihal            = $ambilDataPengaju[0]->perihal;
			$idpengaju          = $ambilDataPengaju[0]->idPengaju;
		}

		if ($surat == 'pb' || $surat == 'laporan_pb') {
			$kode = $ambilDataPengaju[0]->kodePB;
		}
		if ($surat == 'pbok') {
			$kode           = $ambilDataPengaju[0]->kodePBOK;
			$perihal        = "";
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'kg' || $surat == 'lkg') {
			$kode           = $ambilDataPengaju[0]->kode;
			$perihal        = $ambilDataPengaju[0]->perihal;;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'pkk') {
			$kode           = $ambilDataPengaju[0]->kodePKK;
			$perihal        = $ambilDataPengaju[0]->keterangan_pengaju;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'pkketoll') {
			$kode           = $ambilDataPengaju[0]->kodePKK;
			$perihal        = $ambilDataPengaju[0]->keterangan_pengaju;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'ppa') {
			$kode           = $ambilDataPengaju[0]->kodePPA;
			$perihal        = "";
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'pd') {
			$namaPengaju		= $ambilDataPengaju[0]->pengaju;
			$kode               = $ambilDataPengaju[0]->kode;
			$perihal 			= "";
			$idpengaju          = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'sd') {
			$kode           = $ambilDataPengaju[0]->kode;
			$perihal        = $ambilDataPengaju[0]->perihal;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'pd_karyawan') {
			$namaPengaju		= $ambilDataPengaju[0]->pengaju;
			$kode               = $ambilDataPengaju[0]->kode;
			$perihal 			= "";
			$idpengaju          = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'pd_teknisi') {
			$namaPengaju		= $ambilDataPengaju[0]->pengaju;
			$kode               = $ambilDataPengaju[0]->kode;
			$perihal 			= "";
			$idpengaju          = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'approval') {
			$namaPengaju		= $ambilDataPengaju[0]->pengaju;
			$kode               = $ambilDataPengaju[0]->kode;
			$perihal 			= "";
			$idpengaju          = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'st') {
			$kode           = $ambilDataPengaju[0]->kode;
			$perihal        = $ambilDataPengaju[0]->perihal;;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}
		if ($surat == 'sp') {
			$kode           = $ambilDataPengaju[0]->kode;
			$perihal        = $ambilDataPengaju[0]->perihal;;
			$namaPengaju	= $ambilDataPengaju[0]->nama;
			$idpengaju      = $ambilDataPengaju[0]->idPengaju;
		}

		//if($idpengaju == 1){
		//$idpengaju == 63;
		//}

		//ambil nomor
		$dataPenerima 	= $this->md_pengguna->getById($idpengaju);
		$nope           = $dataPenerima[0]->no_hp;
		$dataPenolak 	= $this->md_pengguna->getById($detail['idPenolak']);
		$nopePenolak    = $dataPenolak[0]->no_hp;

		$link_detail = "";
		if ($surat == 'pb' || $surat == 'laporan_pb') {
			$link_detail = 'surat/show/detail_surat/PB/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'spp') {
			$link_detail = 'surat/show/detail_surat/spp/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'gc') {
			$link_detail = 'surat/show/detail_surat/gc/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'pbok') {
			$link_detail = 'surat/show/detail_surat/pbok/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'pkk') {
			$link_detail = 'surat/show/detail_surat/pkk/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'pkketoll') {
			$link_detail = 'surat/show/detail_surat/pkketoll/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'kg' || $surat == 'lkg') {
			$link_detail = 'surat/show/detail_surat/kg/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'ppa') {
			$link_detail = 'surat/show/detail_surat/ppa/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'approval') {
			$link_detail = 'surat/show/detail_surat/approval/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'pd') {
			$link_detail = 'surat/show/detail_surat/pd/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'sd') {
			$link_detail = 'surat/show/detail_surat/sd/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'pd_karyawan') {
			$link_detail = 'surat/show/detail_surat/pd_karyawan/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'pd_teknisi') {
			$link_detail = 'surat/show/detail_surat/pd_teknisi/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'sp') {
			$link_detail = 'surat/show/detail_surat/surat_peringatan/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'st') {
			$link_detail = 'surat/show/detail_surat/st/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'rekom') {
			$link_detail = 'surat/show/detail_surat/rekom/' . $detail['idSurat'] . '/1';
		} else if ($surat == 'keterangan') {
			$link_detail = 'surat/show/detail_surat/keterangan/' . $detail['idSurat'] . '/1';
		}

		//send notif wa
		$dataWa = [
			'namaSurat' 	=> $namaSurat,
			'noPenerima' 	=> $nope,
			'kodeSurat' 	=> $kode,
			'namaPengaju' 	=> $namaPengaju,
			'perihal' 		=> $perihal,
			'namaPenolak' 	=> $detail['namaPenolak'],
			'noPenolak' 	=> $nopePenolak,
			'link'          => $link_detail
		];
		waSuratReject($dataWa);
	}

	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
	// edit surat Approval -------------------------------------------------------------------------------------------------------------------------------------------------------
	//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
	public function editmodalapproval($param1)
	{
		grantAccessFor('all');
		$par = explode(",", decryptvym($param1));
		$data['iddetail'] = $par[0];
		$data['namabarang'] = $par[1];
		$modalbarang = isset($par[2]) ? trim($par[2]) : '';
		if ($modalbarang == 'Margin > 45% Harga Modal' || $modalbarang == 'Margin > 25% Harga Modal') {
			$modalbarang = '1';
		} else if ($modalbarang == 'Margin < 45% Harga Modal' || $modalbarang == 'Margin < 25% Harga Modal') {
			$modalbarang = '2';
		} else if ($modalbarang == 'Margin < 20% Harga Modal' || $modalbarang == 'Margin < 10% Harga Modal') {
			$modalbarang = '3';
		}
		$data['modalbarang'] = $modalbarang;
		echo json_encode($data);
		die;
	}

	public function updatemodalapproval()
	{

		grantAccessFor('all');

		$id =  decrypt($this->input->post('iddetail'));
		$data['namabarang'] = $this->input->post('namabarang');
		$data['modal']  = $this->input->post('modalbarang');

		$this->md_surat_list->updatemodalapproval($id, $data['modal']);

		/** LOG */
		//addLog('Update PIC', 'Memperbarui data PIC "' . $data['namabarang'] . '"');
		ajaxReturnDie('success', 'Data Approval Modal ' . $data['namabarang'] . ' berhasil diperbarui', 'reload_table');
	}

	public function editapproval($param1)
	{
		grantAccessFor('all');
		$id = decryptvym($param1);

		$dt = $this->md_surat_list->getDetailApproval(decrypt($id));
		if (isset($dt[0]))
			echo json_encode($dt[0]);
		else
			ajaxReturnDie('error',  'error');
		die;
	}
	public function updateapproval()
	{
		grantAccessFor('all');

		if (empty($this->input->post('alasan'))) {
			ajaxReturnDie('error', 'Alasan Perubahan Tidak boleh kosong..!!');
		}

		$par = explode(",", decryptvym($this->input->post('id')));
		$id = $this->input->post('iddetail');
		$id_approval_dec = decrypt($par[0]);

		$query = $this->db->from('surat_approval')
			->where('id_approval', $id_approval_dec)
			->group_start()
				->where('pengajuan_ttd_1 IS NULL')
				->or_where('pengajuan_ttd_1', 0)
				->or_where('pengajuan_ttd_1', '')
			->group_end();
		$juml = $query->count_all_results();

		if ($juml == 0) {
			$checkList = $this->db->from('surat_list')->where('id_kat_surat', 8)->where('id_srt', $id_approval_dec)->where('status', 0)->count_all_results();
			if ($checkList == 0) {
				ajaxReturnDie('error', 'Anda tidak bisa mengupdate karena data sudah disetujui');
			}
		}

		$data['id_approval'] = $id_approval_dec;
		$data['nama_barang'] = $this->input->post('namabarang');
		$data['acuan_hrg']  = $this->input->post('acuanharga');
		$data['hrg_ditawarkan'] = $this->input->post('harga');


		$this->md_surat_list->updateSuratDetailApproval(decrypt($id), $data);

		$data['iddetail'] = decrypt($id);
		$data['namabarangsebelum'] = $this->input->post('namabarangsebelum');
		$data['acuanhargasebelum']  = $this->input->post('acuanhargasebelum');
		$data['hargasebelum'] = $this->input->post('hargasebelum');
		$data['alasan'] = $this->input->post('alasan');
		$data['pengguna_id'] = sessPenggunaId();
		$this->md_surat_list->addlogeditapproval($data);

		/** LOG */
		addLog('Update Approval', 'Memperbarui data Approval "' . $data['nama_barang'] . '"');
		ajaxReturnDie('success', 'Data Approval ' . $data['nama_barang']  . ' berhasil diperbarui', 'reload_table');
	}

	public function paginationapproval($param1)
	{
		grantAccessFor('all');
		if ($param1 != "") {
			$id = decryptvym($param1);
			$dt    = $this->md_surat_list->getDetailApprovaltable(decrypt($id));
			$data  = array();
			$index = 1;
			foreach ($dt['data'] as $row) {
				$myObjedit = encrypt($row->id) . ',' . $row->nama_barang . ',' . $row->acuan_hrg . ',' . $row->hrg_ditawarkan;
				$parJSONedit = encryptvym($myObjedit);
				$li_btn   	= '
                <div class="btn-group" role="group" aria-label="First group">
                   <button type="button" class="btn btn-sm btn-primary btn-editapproval" title="Edit Data" data-id="' . $parJSONedit . '"><i class="bx bx-pencil"></i></button>
                </div>';
				$th = array();
				$th[] = $index;
				$th[] = encrypt($row->id);
				$th[] = $row->nama_barang;
				$th[] = $row->acuan_hrg;
				$th[] = $row->hrg_ditawarkan;
				$th[] = $li_btn;
				$data[] = $th;
				$index++;
			}

			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		}
	}

	public function paginationapprovallog($param1)
	{
		grantAccessFor('all');
		if ($param1 != "") {
			$dt    = $this->md_surat_list->getDetailApprovalrevisi(decrypt($param1));
			$data  = array();
			$index = 1;
			foreach ($dt['data'] as $row) {
				$th = array();
				$th[] = $index;
				$th[] = $row->id;
				$th[] = $row->nama_barang;
				$th[] =  $row->acuan_hrg;
				$th[] =  $row->hrg_ditawarkan;
				$th[] = $row->alasan;
				$data[] = $th;
				$index++;
			}

			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		}
	}

	public function paginationapprovalmodal($param1)
	{
		grantAccessFor('all');
		if ($param1 != "") {
			$dt    = $this->md_surat_list->getDetailApprovalModaltable(decrypt($param1));
			$data  = array();
			$index = 1;
			foreach ($dt['data'] as $row) {
				$myObjedit = encrypt($row->id) . ',' . $row->nama_barang . ',' . $row->modal;
				$parJSONedit = encryptvym($myObjedit);
				$li_btn   	= '
						<div class="btn-group" role="group" aria-label="First group">
							<button type="button" class="btn btn-sm btn-primary btn-edit" title="Edit Data" data-id="' . $parJSONedit . '"><i class="bx bx-pencil"></i></button>
						</div>';
				$modal_label = trim($row->modal);
				switch ($modal_label) {
					case '1':
						$modal_label = 'Margin > 25% Harga Modal';
						break;
					case '2':
						$modal_label = 'Margin < 25% Harga Modal';
						break;
					case '3':
						$modal_label = 'Margin < 10% Harga Modal';
						break;
					case 'Margin > 45% Harga Modal':
						$modal_label = 'Margin > 25% Harga Modal';
						break;
					case 'Margin < 45% Harga Modal':
						$modal_label = 'Margin < 25% Harga Modal';
						break;
					case 'Margin < 20% Harga Modal':
						$modal_label = 'Margin < 10% Harga Modal';
						break;
				}
				$th = array();
				$th[] = $index;
				$th[] = $row->id;
				$th[] = $row->nama_barang;
				$th[] = $row->acuan_hrg;
				$th[] = $row->hrg_ditawarkan;
				$th[] = $modal_label;
				$th[] = $li_btn;
				$data[] = $th;
				$index++;
			}

			$dt['data'] = $data;
			echo json_encode($dt);
			die;
		}
	}


	public function exportlaporan()
	{

		$data = $this->md_surat_list->getApprovalByTgl($this->input->get('tglawal'), $this->input->get('tglakhir'));



		$spreadsheet = new Spreadsheet;
		$sheet = $spreadsheet->getActiveSheet();

		// Buat sebuah variabel untuk menampung pengaturan style dari header tabel
		$style_col = [
			'font' => ['bold' => true], // Set font nya jadi bold
			'alignment' => [
				'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, // Set text jadi ditengah secara horizontal (center)
				'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER // Set text jadi di tengah secara vertical (middle)
			],
			'borders' => [
				'top' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN], // Set border top dengan garis tipis
				'right' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN],  // Set border right dengan garis tipis
				'bottom' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN], // Set border bottom dengan garis tipis
				'left' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN] // Set border left dengan garis tipis
			]
		];


		// Buat sebuah variabel untuk menampung pengaturan style dari isi tabel
		$style_row = [
			'alignment' => [
				'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER // Set text jadi di tengah secara vertical (middle)
			],
			'borders' => [
				'top' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN], // Set border top dengan garis tipis
				'right' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN],  // Set border right dengan garis tipis
				'bottom' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN], // Set border bottom dengan garis tipis
				'left' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN] // Set border left dengan garis tipis
			]
		];

		$sheet->setCellValue('A1', "Rekap Data Approval"); // Set kolom A1 dengan tulisan "DATA SISWA"
		$sheet->mergeCells('A1:U1'); // Set Merge Cell pada kolom A1 sampai E1
		$sheet->getStyle('A1')->getFont()->setBold(true); // Set bold kolom A1

		// Buat header tabel nya pada baris ke 3
		$sheet->setCellValue('A4', 'No');
		$sheet->setCellValue('B4', 'Tanggal');
		$sheet->setCellValue('C4', 'No Surat');
		$sheet->setCellValue('D4', 'Nama Marketing');
		$sheet->setCellValue('E4', 'Nama Customer');
		$sheet->setCellValue('F4', 'Nama Produk');
		$sheet->setCellValue('G4', 'Acuan Harga Terendah');
		$sheet->setCellValue('H4', 'Harga yang Ditawarkan');
		$sheet->setCellValue('I4', 'Tarif komisi');
		$sheet->setCellValue('J4', 'Catatan');
		$sheet->setCellValue('K4', 'Link Approval');

		// Apply style header yang telah kita buat tadi ke masing-masing kolom header
		$sheet->getStyle('A4')->applyFromArray($style_col);
		$sheet->getStyle('B4')->applyFromArray($style_col);
		$sheet->getStyle('C4')->applyFromArray($style_col);
		$sheet->getStyle('D4')->applyFromArray($style_col);
		$sheet->getStyle('E4')->applyFromArray($style_col);
		$sheet->getStyle('F4')->applyFromArray($style_col);
		$sheet->getStyle('G4')->applyFromArray($style_col);
		$sheet->getStyle('H4')->applyFromArray($style_col);
		$sheet->getStyle('I4')->applyFromArray($style_col);
		$sheet->getStyle('J4')->applyFromArray($style_col);
		$sheet->getStyle('K4')->applyFromArray($style_col);


		$kolom = 5;
		$nomor = 1;

		foreach ($data as $marketing) {

			$spreadsheet->setActiveSheetIndex(0)
				->setCellValue('A' . $kolom, $nomor)
				->setCellValue('B' . $kolom, date('j F Y', strtotime($marketing->tgl)))
				->setCellValue('C' . $kolom, $marketing->kode)
				->setCellValue('D' . $kolom, $marketing->nama)
				->setCellValue('E' . $kolom, $marketing->nama_customer)
				->setCellValue('F' . $kolom, $marketing->nama_barang)
				->setCellValue('G' . $kolom, $marketing->acuan_hrg)
				->setCellValue('H' . $kolom, $marketing->hrg_ditawarkan)
				->setCellValue('I' . $kolom, $marketing->trf_komisi)
				->setCellValue('J' . $kolom, $marketing->catatan);
			//->setCellValue('K' . $kolom, "https://office.visiyosindo.id/surat/show/detail_surat/approval/".$marketing->id_approval);

			// Set hyperlink di kolom K
			$url = "https://office.visiyosindo.id/surat/show/detail_surat/approval/" . $marketing->id_approval;
			$sheet->setCellValue('K' . $kolom, 'https://office.visiyosindo.id/surat/show/detail_surat/approval/' . $marketing->id_approval);
			$sheet->getCell('K' . $kolom)->getHyperlink()->setUrl($url);



			$sheet = $spreadsheet->getActiveSheet();
			$sheet->getStyle('G' . $kolom)->getNumberFormat()->setFormatCode('Rp #,##0');
			$sheet->getStyle('H' . $kolom)->getNumberFormat()->setFormatCode('Rp #,##0');

			$kolom++;
			$nomor++;
		}

		// Set width kolom
		$sheet->getColumnDimension('A')->setWidth(5); // Set width kolom A
		$sheet->getColumnDimension('B')->setWidth(18); // Set width kolom B
		$sheet->getColumnDimension('C')->setWidth(35); // Set width kolom C
		$sheet->getColumnDimension('D')->setWidth(35); // Set width kolom D
		$sheet->getColumnDimension('E')->setWidth(55); // Set width kolom E
		$sheet->getColumnDimension('F')->setWidth(55); // Set width kolom F
		$sheet->getColumnDimension('G')->setWidth(40); // Set width kolom G
		$sheet->getColumnDimension('H')->setWidth(40); // Set width kolom H
		$sheet->getColumnDimension('I')->setWidth(55); // Set width kolom I
		$sheet->getColumnDimension('J')->setWidth(65); // Set width kolom J
		$sheet->getColumnDimension('K')->setWidth(65); // Set width kolom k

		// Set height semua kolom menjadi auto (mengikuti height isi dari kolommnya, jadi otomatis)
		$sheet->getDefaultRowDimension()->setRowHeight(-1);
		// Set orientasi kertas jadi LANDSCAPE
		$sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
		// Set judul file excel nya
		$sheet->setTitle("Data Approval");
		ob_end_clean();
		// Proses file excel
		$filename = "Data Approval.xlsx";
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment; filename=' . $filename);
		header('Cache-Control: max-age=0');
		$writer = new Xlsx($spreadsheet);
		$writer->save('php://output');
	}


	//Edit Laporan Biaya Dinas
	public function editLapPB($param1)
	{
		grantAccessFor('all');
		$id = decrypt($param1);
		$dt = $this->md_surat_list->getByIdDetaiLapPB($id);
		foreach ($dt as $row) {
			$row->id_detail_pb = encrypt($row->id_detail_pb);
		}
		echo json_encode($dt);
		die;
	}

	public function addDetailPB()
	{
		grantAccessFor('all');

		$data['id_pengguna']      = sessPenggunaId();
		$data['id_pb']       			= $this->input->post('id_pb', TRUE);
		$data['kode_laporan']     = 2;
		$data['tanggal']	        = date_db_format($this->input->post('tanggal_lap', TRUE));

		$data['keterangan']       = $this->input->post('keterangan_lap', TRUE);
		$data['nominal']          = $this->input->post('nominal_lap', TRUE);
		$this->md_surat_list->addDetailLapPB($data);


		/** LOG */
		addLog('Biaya Dinas', 'Tambah Detail Laporan Biaya Dinas "' . $data['keterangan'] . '"');
		ajaxReturnDie('success', 'Data berhasil diperbarui', TRUE);
	}


	public function updateLapPB()
	{
		grantAccessFor('all');
		$id = decrypt($this->input->post('id_pelanggan'));
		$data['tanggal']	        = date_db_format($this->input->post('tanggal_lap', TRUE));

		$data['keterangan']       = $this->input->post('keterangan_lap', TRUE);
		$data['nominal']          = $this->input->post('nominal_lap', TRUE);

		$this->md_surat_list->updateDetailLapPB($id, $data);

		/** LOG */
		addLog('Biaya Dinas', 'Update Detail Laporan Biaya Dinas Tanggal: ' . $data['tanggal'] . ' Ket: ' . $data['keterangan'] . ' Nominal: ' . $data['nominal'] . '');
		ajaxReturnDie('success', 'Data berhasil diperbarui', TRUE);
	}

	public function deleteLapPB($id)
	{
		grantAccessFor('all');

		$dtLaporan = $this->md_surat_list->getByIdDeleteDetailLapPB($id);
		$tanggal    = $dtLaporan->tanggal;
		$keterangan    = $dtLaporan->keterangan;
		$nominal    = $dtLaporan->nominal;

		// Langsung hapus data
		$this->md_surat_list->deleteDetailLapPB($id);


		addLog('Menghapus Biaya Dinas', 'Menghapus Biaya Dinas Tanggal : ' . $tanggal . ' Ket: ' . $keterangan . ' Nominal:' . $nominal);
		ajaxReturnDie('success', 'Laporan berhasil dihapus', TRUE);
	}

	private function _get_admin_edit_config()
	{
		return [
			'tagihan' => [
				'table' => 'tagihan_ekspedisi',
				'pk' => 'id_tagihan',
				'fields' => [
					'no_invoice' => ['label' => 'No. Invoice', 'type' => 'text', 'required' => false],
					'nilai_tagihan' => ['label' => 'Nilai Tagihan', 'type' => 'number', 'required' => false],
					'biaya_asuransi' => ['label' => 'Biaya Asuransi', 'type' => 'number', 'required' => false],
					'tanggal_invoice' => ['label' => 'Tanggal Invoice', 'type' => 'date', 'required' => false],
					'link_invoice' => ['label' => 'Link Invoice', 'type' => 'text', 'required' => false],
					'link_bukti_potong' => ['label' => 'Link Bukti Potong', 'type' => 'text', 'required' => false],
					'link_dokumen_lain' => ['label' => 'Link Dokumen Lain', 'type' => 'text', 'required' => false],
					// Override alamat gudang asal di halaman detail tagihan (kosong = ikut master gudang)
					'alamat_asal_custom' => [
						'label' => 'Alamat Gudang Asal',
						'type' => 'select',
						'required' => false,
						'options' => ['' => '(Ikut alamat master gudang)', '-' => '-'],
						'options_query' => "SELECT alamat_gudang AS value, CONCAT(nama_gudang, ' — ', alamat_gudang) AS label FROM gudang WHERE alamat_gudang IS NOT NULL AND TRIM(alamat_gudang) NOT IN ('', '-') ORDER BY nama_gudang"
					],
					// Override alamat gudang tujuan di halaman detail tagihan (kosong = ikut master gudang)
					'alamat_tujuan_custom' => [
						'label' => 'Alamat Gudang Tujuan',
						'type' => 'select',
						'required' => false,
						'options' => ['' => '(Ikut alamat master gudang)', '-' => '-'],
						'options_query' => "SELECT alamat_gudang AS value, CONCAT(nama_gudang, ' — ', alamat_gudang) AS label FROM gudang WHERE alamat_gudang IS NOT NULL AND TRIM(alamat_gudang) NOT IN ('', '-') ORDER BY nama_gudang"
					]
				]
			],
			'spp' => [ // SPP Ekspedisi
				'table' => 'spp',
				'pk' => 'id_spp',
				'fields' => [
					'no_spp' => ['label' => 'No. SPP', 'type' => 'text', 'required' => false],
					'no_invoice' => ['label' => 'No. Invoice', 'type' => 'text', 'required' => false],
					'nama_bank' => ['label' => 'Nama Bank', 'type' => 'text', 'required' => false],
					'no_rekening' => ['label' => 'No. Rekening', 'type' => 'text', 'required' => false],
					'atas_nama' => ['label' => 'Atas Nama', 'type' => 'text', 'required' => false],
					'total_nilai' => ['label' => 'Total Nilai', 'type' => 'number', 'required' => false],
					'diskon' => ['label' => 'Diskon', 'type' => 'number', 'required' => false],
					'ppn' => ['label' => 'PPN', 'type' => 'number', 'required' => false],
					'biaya_lainnya' => ['label' => 'Biaya Lainnya', 'type' => 'number', 'required' => false],
					'grand_total' => ['label' => 'Grand Total', 'type' => 'number', 'required' => false],
					'catatan' => ['label' => 'Catatan', 'type' => 'textarea', 'required' => false]
				]
			],
			'pb' => [ // Pembiayaan Dinas
				'table' => 'surat_biaya_dinas',
				'pk' => 'id_pb',
				'fields' => [
					'kota' => ['label' => 'Kota Tujuan', 'type' => 'text', 'required' => false],
					'kota_pengajuan' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'keperluan' => ['label' => 'Keperluan / Perihal', 'type' => 'textarea', 'required' => false],
					'tgl_pengajuan' => ['label' => 'Tanggal Pengajuan', 'type' => 'date', 'required' => false],
					'tgl_pergi' => ['label' => 'Tanggal Pergi', 'type' => 'date', 'required' => false],
					'tgl_kembali' => ['label' => 'Tanggal Kembali', 'type' => 'date', 'required' => false],
					'catatan_finance' => ['label' => 'Catatan Finance', 'type' => 'textarea', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_detail_biaya_dinas',
					'pk' => 'id_detail_pb',
					'fk' => 'id_pb',
					'where' => ['kode_laporan' => 1],
					'fields' => [
						'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
						'keterangan' => ['label' => 'Keterangan', 'type' => 'text', 'required' => false],
						'nominal' => ['label' => 'Nominal', 'type' => 'number', 'required' => false]
					]
				]
			],
			'pb_laporan' => [ // Laporan Pembiayaan Dinas
				'table' => 'surat_biaya_dinas',
				'pk' => 'id_pb',
				'fields' => [
					'kota' => ['label' => 'Kota Tujuan', 'type' => 'text', 'required' => false],
					'kota_pengajuan' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'keperluan' => ['label' => 'Keperluan / Perihal', 'type' => 'textarea', 'required' => false],
					'tgl_pengajuan' => ['label' => 'Tanggal Pengajuan', 'type' => 'date', 'required' => false],
					'tgl_pergi' => ['label' => 'Tanggal Pergi', 'type' => 'date', 'required' => false],
					'tgl_kembali' => ['label' => 'Tanggal Kembali', 'type' => 'date', 'required' => false],
					'catatan_finance' => ['label' => 'Catatan Finance', 'type' => 'textarea', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_detail_biaya_dinas',
					'pk' => 'id_detail_pb',
					'fk' => 'id_pb',
					'where' => ['kode_laporan' => 2],
					'fields' => [
						'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
						'keterangan' => ['label' => 'Keterangan', 'type' => 'text', 'required' => false],
						'nominal' => ['label' => 'Nominal', 'type' => 'number', 'required' => false]
					]
				]
			],
			'gc' => [ // Limit Grab
				'table' => 'surat_gojek_corp',
				'pk' => 'id',
				'fields' => [
					'kota' => ['label' => 'Kota Tujuan', 'type' => 'text', 'required' => false],
					'kota_pengajuan' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'keperluan' => ['label' => 'Keperluan / Perihal', 'type' => 'textarea', 'required' => false],
					'tgl_pengajuan' => ['label' => 'Tanggal Pengajuan', 'type' => 'date', 'required' => false],
					'tgl_pergi' => ['label' => 'Tanggal Pergi', 'type' => 'date', 'required' => false],
					'tgl_kembali' => ['label' => 'Tanggal Kembali', 'type' => 'date', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_gojek_corp_detail',
					'pk' => 'id',
					'fk' => 'id_srt',
					'where' => ['kode_detail' => 1],
					'fields' => [
						'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
						'keterangan' => ['label' => 'Keterangan', 'type' => 'text', 'required' => false],
						'nominal' => ['label' => 'Nominal', 'type' => 'number', 'required' => false]
					]
				]
			],
			'spp_pembayaran' => [ // Permintaan Pembayaran
				'table' => 'surat_permintaan_pembayaran',
				'pk' => 'id',
				'fields' => [
					'rek_bank' => ['label' => 'Bank Penerima', 'type' => 'text', 'required' => false],
					'rek_norek' => ['label' => 'No. Rekening', 'type' => 'text', 'required' => false],
					'rek_nama' => ['label' => 'Atas Nama', 'type' => 'text', 'required' => false],
					'file_lampiran' => ['label' => 'File Lampiran Link', 'type' => 'text', 'required' => false],
					'kota_pengajuan' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'tgl_pengajuan' => ['label' => 'Tanggal Pengajuan', 'type' => 'date', 'required' => false],
					'catatan' => ['label' => 'Catatan', 'type' => 'textarea', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_permintaan_pembayaran_detail',
					'pk' => 'id',
					'fk' => 'id_srt',
					'where' => ['kode_detail' => 1],
					'fields' => [
						'tgl' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
						'keterangan' => ['label' => 'Keterangan', 'type' => 'text', 'required' => false],
						'nominal' => ['label' => 'Nominal', 'type' => 'number', 'required' => false]
					]
				]
			],
			'pbok' => [
				'table' => 'surat_pbok',
				'pk' => 'id_pbok',
				'fields' => [
					'alamat' => ['label' => 'Alamat', 'type' => 'text', 'required' => false],
					'kota_aju' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'bank' => ['label' => 'Nama Bank', 'type' => 'text', 'required' => false],
					'rekening' => ['label' => 'No. Rekening', 'type' => 'text', 'required' => false],
					'ats_nama' => ['label' => 'Atas Nama', 'type' => 'text', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false],
					'trf_pajak' => ['label' => 'Tarif Pajak (%)', 'type' => 'number', 'required' => false],
					'nml_pajak' => ['label' => 'Nominal Pajak', 'type' => 'number', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_pbok_detail',
					'pk' => 'id',
					'fk' => 'id_pbok',
					'where' => ['kode_detail' => 1],
					'fields' => [
						'keterangan' => ['label' => 'Keterangan', 'type' => 'text', 'required' => false],
						'qty' => ['label' => 'Quantity', 'type' => 'number', 'required' => false],
						'estimasi' => ['label' => 'Estimasi', 'type' => 'number', 'required' => false],
						'total' => ['label' => 'Total', 'type' => 'number', 'required' => false],
						'catatan' => ['label' => 'Catatan', 'type' => 'text', 'required' => false]
					]
				]
			],
			'kg' => [ // Kunjungan Gudang
				'table' => 'surat_kunjungan_gudang',
				'pk' => 'id',
				'fields' => [
					'perihal' => ['label' => 'Perihal', 'type' => 'textarea', 'required' => false],
					'tgl_dinas' => ['label' => 'Tanggal Dinas', 'type' => 'date', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				]
			],
			'pkk' => [ // Klaim Kas
				'table' => 'surat_pkk',
				'pk' => 'id_pkk',
				'fields' => [
					'nama_bank' => ['label' => 'Nama Bank', 'type' => 'text', 'required' => false],
					'no_rek' => ['label' => 'No. Rekening', 'type' => 'text', 'required' => false],
					'ats_nama' => ['label' => 'Atas Nama', 'type' => 'text', 'required' => false],
					'keterangan_pengaju' => ['label' => 'Keterangan Pengaju', 'type' => 'textarea', 'required' => false],
					'tgl_pengajuan' => ['label' => 'Tanggal Pengajuan', 'type' => 'date', 'required' => false],
					'kota_aju' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_pkk_detail',
					'pk' => 'id_dpkk',
					'fk' => 'id_pkk',
					'where' => ['kode_detail' => 1],
					'fields' => [
						'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
						'ket_detail' => ['label' => 'Keterangan', 'type' => 'text', 'required' => false],
						'nominal' => ['label' => 'Nominal', 'type' => 'number', 'required' => false],
						'jenis_pengajuan' => ['label' => 'Jenis Pengajuan (Int)', 'type' => 'number', 'required' => false]
					]
				]
			],
			'pkketoll' => [ // Klaim Kas E-Toll
				'table' => 'surat_pkketoll',
				'pk' => 'id_pkk',
				'fields' => [
					'nama_bank' => ['label' => 'Nama Bank', 'type' => 'text', 'required' => false],
					'no_rek' => ['label' => 'No. Rekening', 'type' => 'text', 'required' => false],
					'ats_nama' => ['label' => 'Atas Nama', 'type' => 'text', 'required' => false],
					'keterangan_pengaju' => ['label' => 'Keterangan Pengaju', 'type' => 'textarea', 'required' => false],
					'tgl_pengajuan' => ['label' => 'Tanggal Pengajuan', 'type' => 'date', 'required' => false],
					'kota_aju' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_pkketoll_detail',
					'pk' => 'id_dpkk',
					'fk' => 'id_pkk',
					'where' => ['kode_detail' => 1],
					'fields' => [
						'nokartu' => ['label' => 'No Kartu', 'type' => 'text', 'required' => false],
						'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
						'ket_detail' => ['label' => 'Keterangan', 'type' => 'text', 'required' => false],
						'nominal' => ['label' => 'Nominal', 'type' => 'number', 'required' => false],
						'jenis_pengajuan' => ['label' => 'Jenis Pengajuan (Int)', 'type' => 'number', 'required' => false]
					]
				]
			],
			'ppa' => [
				'table' => 'surat_ppa',
				'pk' => 'id_ppa',
				'fields' => [
					'alamat' => ['label' => 'Alamat', 'type' => 'text', 'required' => false],
					'kota_aju' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'bank' => ['label' => 'Nama Bank', 'type' => 'text', 'required' => false],
					'rekening' => ['label' => 'No. Rekening', 'type' => 'text', 'required' => false],
					'ats_nama' => ['label' => 'Atas Nama', 'type' => 'text', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false],
					'tgl_pengajuan' => ['label' => 'Tanggal Pengajuan', 'type' => 'date', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_ppa_detail',
					'pk' => 'id',
					'fk' => 'id_ppa',
					'where' => ['kode_detail' => 1],
					'fields' => [
						'keterangan' => ['label' => 'Keterangan', 'type' => 'text', 'required' => false],
						'qty' => ['label' => 'Quantity', 'type' => 'number', 'required' => false],
						'estimasi' => ['label' => 'Estimasi', 'type' => 'number', 'required' => false],
						'total' => ['label' => 'Total', 'type' => 'number', 'required' => false]
					]
				]
			],
			'approval_harga' => [
				'table' => 'surat_approval',
				'pk' => 'id_approval',
				'fields' => [
					'tgl' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
					'nama' => ['label' => 'Nama Marketing', 'type' => 'text', 'required' => false],
					'nama_customer' => ['label' => 'Nama Customer', 'type' => 'text', 'required' => false],
					'sistem_pembayaran' => ['label' => 'Sistem Pembayaran', 'type' => 'text', 'required' => false],
					'cicilan' => ['label' => 'Cicilan', 'type' => 'text', 'required' => false],
					'ongkir' => ['label' => 'Ongkir', 'type' => 'text', 'required' => false],
					'pajak' => ['label' => 'Pajak', 'type' => 'text', 'required' => false],
					'detail_order' => ['label' => 'Detail Order', 'type' => 'textarea', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_approval_detail',
					'pk' => 'id',
					'fk' => 'id_approval',
					'where' => ['kode_detail' => 1],
					'fields' => [
						'nama_barang' => ['label' => 'Nama Barang', 'type' => 'text', 'required' => false],
						'acuan_hrg' => ['label' => 'Acuan Harga', 'type' => 'text', 'required' => false],
						'hrg_ditawarkan' => ['label' => 'Harga Ditawarkan', 'type' => 'text', 'required' => false],
						'modal' => ['label' => 'Modal', 'type' => 'number', 'required' => false],
						'approvall' => ['label' => 'Approval status', 'type' => 'text', 'required' => false],
						'trf_komisi' => ['label' => 'Trf Komisi', 'type' => 'text', 'required' => false],
						'catatan' => ['label' => 'Catatan', 'type' => 'text', 'required' => false]
					]
				]
			],
			'pd_marketing' => [
				'table' => 'surat_pd',
				'pk' => 'id_pd',
				'fields' => [
					'kota_aju' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'wilayah_dinas' => ['label' => 'Wilayah Dinas', 'type' => 'text', 'required' => false],
					'mulai' => ['label' => 'Tanggal Mulai', 'type' => 'date', 'required' => false],
					'akhir' => ['label' => 'Tanggal Akhir', 'type' => 'date', 'required' => false],
					'tujuan' => ['label' => 'Tujuan Perjalanan', 'type' => 'textarea', 'required' => false],
					'lama_dinas' => ['label' => 'Lama Dinas', 'type' => 'text', 'required' => false],
					'transportasi' => ['label' => 'Transportasi', 'type' => 'text', 'required' => false],
					'jenis_kendaraan' => ['label' => 'Jenis Kendaraan', 'type' => 'text', 'required' => false],
					'no_polisi' => ['label' => 'No Polisi', 'type' => 'text', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_pd_detail',
					'pk' => 'id',
					'fk' => 'id_pd',
					'where' => ['kode_detail' => 1],
					'fields' => [
						'hari' => ['label' => 'Hari', 'type' => 'text', 'required' => false],
						'tgl' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
						'nama_customer' => ['label' => 'Nama Customer', 'type' => 'text', 'required' => false],
						'tujuan_dinas' => ['label' => 'Tujuan Dinas', 'type' => 'text', 'required' => false],
						'kota' => ['label' => 'Kota', 'type' => 'text', 'required' => false],
						'pic' => ['label' => 'PIC', 'type' => 'text', 'required' => false]
					]
				]
			],
			'pd_teknisi' => [
				'table' => 'surat_pdt',
				'pk' => 'id_pd',
				'fields' => [
					'kota_aju' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'wilayah_dinas' => ['label' => 'Wilayah Dinas', 'type' => 'text', 'required' => false],
					'mulai' => ['label' => 'Tanggal Mulai', 'type' => 'date', 'required' => false],
					'akhir' => ['label' => 'Tanggal Akhir', 'type' => 'date', 'required' => false],
					'tujuan' => ['label' => 'Tujuan Perjalanan', 'type' => 'textarea', 'required' => false],
					'lama_dinas' => ['label' => 'Lama Dinas', 'type' => 'text', 'required' => false],
					'transportasi' => ['label' => 'Transportasi', 'type' => 'text', 'required' => false],
					'jenis_kendaraan' => ['label' => 'Jenis Kendaraan', 'type' => 'text', 'required' => false],
					'no_polisi' => ['label' => 'No Polisi', 'type' => 'text', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_pdt_detail',
					'pk' => 'id',
					'fk' => 'id_pd',
					'where' => ['kode_detail' => 1],
					'fields' => [
						'hari' => ['label' => 'Hari', 'type' => 'text', 'required' => false],
						'tgl' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
						'nama_customer' => ['label' => 'Nama Customer', 'type' => 'text', 'required' => false],
						'tujuan_dinas' => ['label' => 'Tujuan Dinas', 'type' => 'text', 'required' => false],
						'kota' => ['label' => 'Kota', 'type' => 'text', 'required' => false],
						'pic' => ['label' => 'PIC', 'type' => 'text', 'required' => false]
					]
				]
			],
			'pd_karyawan' => [
				'table' => 'surat_pd',
				'pk' => 'id_pd',
				'fields' => [
					'kota_aju' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'wilayah_dinas' => ['label' => 'Wilayah Dinas', 'type' => 'text', 'required' => false],
					'mulai' => ['label' => 'Tanggal Mulai', 'type' => 'date', 'required' => false],
					'akhir' => ['label' => 'Tanggal Akhir', 'type' => 'date', 'required' => false],
					'tujuan' => ['label' => 'Tujuan Perjalanan', 'type' => 'textarea', 'required' => false],
					'lama_dinas' => ['label' => 'Lama Dinas', 'type' => 'text', 'required' => false],
					'transportasi' => ['label' => 'Transportasi', 'type' => 'text', 'required' => false],
					'jenis_kendaraan' => ['label' => 'Jenis Kendaraan', 'type' => 'text', 'required' => false],
					'no_polisi' => ['label' => 'No Polisi', 'type' => 'text', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_pd_detail',
					'pk' => 'id',
					'fk' => 'id_pd',
					'where' => ['kode_detail' => 1],
					'fields' => [
						'hari' => ['label' => 'Hari', 'type' => 'text', 'required' => false],
						'tgl' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
						'nama_customer' => ['label' => 'Nama Customer', 'type' => 'text', 'required' => false],
						'tujuan_dinas' => ['label' => 'Tujuan Dinas', 'type' => 'text', 'required' => false],
						'kota' => ['label' => 'Kota', 'type' => 'text', 'required' => false],
						'pic' => ['label' => 'PIC', 'type' => 'text', 'required' => false]
					]
				]
			],
			'surat_dinas' => [
				'table' => 'surat_pd_dinas',
				'pk' => 'id',
				'fields' => [
					'perihal' => ['label' => 'Perihal / Keperluan', 'type' => 'textarea', 'required' => false],
					'lokasi_dinas' => ['label' => 'Lokasi Dinas', 'type' => 'textarea', 'required' => false],
					'tgl_dinas' => ['label' => 'Tanggal Dinas Mulai', 'type' => 'date', 'required' => false],
					'tgl_dinas_akhir' => ['label' => 'Tanggal Dinas Akhir', 'type' => 'date', 'required' => false],
					'tgl_pengajuan' => ['label' => 'Tanggal Pengajuan', 'type' => 'date', 'required' => false],
					'nama_karyawan' => ['label' => 'Nama Karyawan', 'type' => 'text', 'required' => false],
					'jabatan_karyawan' => ['label' => 'Jabatan Karyawan', 'type' => 'text', 'required' => false],
					'nik_karyawan' => ['label' => 'NIK Karyawan', 'type' => 'text', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false],
					'lampiran_2' => ['label' => 'Link Lampiran 2', 'type' => 'text', 'required' => false],
					'laporan' => ['label' => 'Laporan Perjalanan', 'type' => 'textarea', 'required' => false]
				]
			],
			'sijk' => [
				'table' => 'surat_izin_jam_kerja',
				'pk' => 'id',
				'fields' => [
					'jenis_izin' => ['label' => 'Jenis Izin', 'type' => 'text', 'required' => false],
					'alasan' => ['label' => 'Alasan / Keperluan', 'type' => 'textarea', 'required' => false],
					'total' => ['label' => 'Total', 'type' => 'text', 'required' => false],
					'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
					'jam_mulai' => ['label' => 'Jam Mulai', 'type' => 'text', 'required' => false],
					'jam_akhir' => ['label' => 'Jam Akhir', 'type' => 'text', 'required' => false]
				]
			],
			'simp' => [
				'table' => 'surat_izin_jam_kerja',
				'pk' => 'id',
				'fields' => [
					'jenis_izin' => ['label' => 'Jenis Izin', 'type' => 'text', 'required' => false],
					'alasan' => ['label' => 'Alasan / Keperluan', 'type' => 'textarea', 'required' => false],
					'total' => ['label' => 'Total Hari', 'type' => 'text', 'required' => false],
					'tgl_awal' => ['label' => 'Tanggal Awal', 'type' => 'date', 'required' => false],
					'tgl_akhir' => ['label' => 'Tanggal Akhir', 'type' => 'date', 'required' => false]
				]
			],
			'cuti' => [
				'table' => 'surat_cuti_tahunan',
				'pk' => 'id',
				'fields' => [
					'jenis_izin' => ['label' => 'Jenis Cuti', 'type' => 'text', 'required' => false],
					'alasan' => ['label' => 'Alasan', 'type' => 'textarea', 'required' => false],
					'total' => ['label' => 'Total Hari', 'type' => 'text', 'required' => false],
					'tgl_awal' => ['label' => 'Tanggal Awal', 'type' => 'date', 'required' => false],
					'tgl_akhir' => ['label' => 'Tanggal Akhir', 'type' => 'date', 'required' => false],
					'kota_pengajuan' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				]
			],
			'meetingroom' => [
				'table' => 'surat_meetingroom',
				'pk' => 'id',
				'fields' => [
					'perihal' => ['label' => 'Perihal', 'type' => 'textarea', 'required' => false],
					'tgl_pengajuan' => ['label' => 'Tanggal Pengajuan', 'type' => 'date', 'required' => false],
					'jam_mulai' => ['label' => 'Jam Mulai', 'type' => 'text', 'required' => false],
					'jam_akhir' => ['label' => 'Jam Akhir', 'type' => 'text', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				]
			],
			'sijk_sgm' => [
				'table' => 'surat_sgm',
				'pk' => 'id',
				'fields' => [
					'jenis_izin' => ['label' => 'Jenis Izin', 'type' => 'text', 'required' => false],
					'alasan' => ['label' => 'Alasan', 'type' => 'textarea', 'required' => false],
					'total' => ['label' => 'Total', 'type' => 'text', 'required' => false],
					'jam_mulai' => ['label' => 'Jam Mulai', 'type' => 'text', 'required' => false],
					'jam_akhir' => ['label' => 'Jam Akhir', 'type' => 'text', 'required' => false],
					'tgl_awal' => ['label' => 'Tanggal Awal', 'type' => 'date', 'required' => false],
					'tgl_akhir' => ['label' => 'Tanggal Akhir', 'type' => 'date', 'required' => false]
				]
			],
			'simp_sgm' => [
				'table' => 'surat_sgm',
				'pk' => 'id',
				'fields' => [
					'jenis_izin' => ['label' => 'Jenis Izin', 'type' => 'text', 'required' => false],
					'alasan' => ['label' => 'Alasan', 'type' => 'textarea', 'required' => false],
					'total' => ['label' => 'Total Hari', 'type' => 'text', 'required' => false],
					'tgl_awal' => ['label' => 'Tanggal Awal', 'type' => 'date', 'required' => false],
					'tgl_akhir' => ['label' => 'Tanggal Akhir', 'type' => 'date', 'required' => false]
				]
			],
			'cuti_sgm' => [
				'table' => 'surat_sgm',
				'pk' => 'id',
				'fields' => [
					'jenis_izin' => ['label' => 'Jenis Cuti', 'type' => 'text', 'required' => false],
					'alasan' => ['label' => 'Alasan', 'type' => 'textarea', 'required' => false],
					'total' => ['label' => 'Total Hari', 'type' => 'text', 'required' => false],
					'tgl_awal' => ['label' => 'Tanggal Awal', 'type' => 'date', 'required' => false],
					'tgl_akhir' => ['label' => 'Tanggal Akhir', 'type' => 'date', 'required' => false],
					'kota_pengajuan' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				]
			],
			'kendaraan' => [
				'table' => 'surat_kendaraan',
				'pk' => 'id',
				'fields' => [
					'keperluan' => ['label' => 'Keperluan', 'type' => 'textarea', 'required' => false],
					'mobil' => ['label' => 'Mobil', 'type' => 'text', 'required' => false],
					'nopol' => ['label' => 'Nomor Polisi', 'type' => 'text', 'required' => false],
					'lama' => ['label' => 'Lama Penggunaan (Hari)', 'type' => 'text', 'required' => false],
					'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				]
			],
			'po' => [
				'table' => 'surat_po',
				'pk' => 'id',
				'fields' => [
					'no_po' => ['label' => 'Nomor PO', 'type' => 'text', 'required' => false],
					'tanggal' => ['label' => 'Tanggal PO', 'type' => 'date', 'required' => false],
					'alasan' => ['label' => 'Alasan Pengajuan', 'type' => 'textarea', 'required' => false],
					'catatan' => ['label' => 'Catatan', 'type' => 'textarea', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				]
			],
			'appeks' => [
				'table' => 'surat_aprv',
				'pk' => 'id',
				'fields' => [
					'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
					'nama_customer' => ['label' => 'Nama Customer', 'type' => 'text', 'required' => false],
					'tujuan' => ['label' => 'Tujuan', 'type' => 'text', 'required' => false],
					'nama_barang' => ['label' => 'Nama Barang', 'type' => 'text', 'required' => false],
					'no_sj' => ['label' => 'Nomor Surat Jalan', 'type' => 'text', 'required' => false],
					'gudang_asal' => ['label' => 'Gudang Asal', 'type' => 'text', 'required' => false],
					'rencana_expedisi' => ['label' => 'Rencana Ekspedisi', 'type' => 'text', 'required' => false],
					'harga_expedisi' => ['label' => 'Harga Ekspedisi', 'type' => 'text', 'required' => false],
					'po_customer' => ['label' => 'PO Customer', 'type' => 'textarea', 'required' => false],
					'sph_customer' => ['label' => 'SPH Customer', 'type' => 'textarea', 'required' => false],
					'catatan_finance' => ['label' => 'Catatan Finance', 'type' => 'text', 'required' => false],
					'lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				],
				'detail' => [
					'table' => 'surat_aprv_detail',
					'pk' => 'id',
					'fk' => 'id_aprv',
					'fields' => [
						'namaekspedisi' => ['label' => 'Nama Ekspedisi', 'type' => 'text', 'required' => false],
						'berat' => ['label' => 'Berat', 'type' => 'text', 'required' => false],
						'fasilitas' => ['label' => 'Fasilitas', 'type' => 'text', 'required' => false],
						'harga' => ['label' => 'Harga', 'type' => 'text', 'required' => false],
						'acuanharga' => ['label' => 'Acuan Harga', 'type' => 'text', 'required' => false],
						'kekurangan' => ['label' => 'Kekurangan', 'type' => 'text', 'required' => false],
						'approval' => ['label' => 'Approval status (Int)', 'type' => 'number', 'required' => false]
					]
				]
			],
			'appdir' => [
				'table' => 'approval_director',
				'pk' => 'id',
				'fields' => [
					'nama_dokumen' => ['label' => 'Nama Dokumen', 'type' => 'text', 'required' => false],
					'ket' => ['label' => 'Keterangan', 'type' => 'textarea', 'required' => false],
					'link' => ['label' => 'Link Dokumen', 'type' => 'text', 'required' => false],
					'jenis' => ['label' => 'Jenis (Int)', 'type' => 'number', 'required' => false]
				]
			],
			'forwarder' => [
				'table' => 'approval_forwarder',
				'pk' => 'id',
				'fields' => [
					'nama' => ['label' => 'Nama Shipment', 'type' => 'text', 'required' => false],
					'sistem_pengiriman' => ['label' => 'Sistem Pengiriman', 'type' => 'text', 'required' => false],
					'pol' => ['label' => 'Port of Loading (POL)', 'type' => 'text', 'required' => false],
					'pod' => ['label' => 'Port of Discharge (POD)', 'type' => 'text', 'required' => false],
					'berat_dimensi' => ['label' => 'Berat / Dimensi', 'type' => 'text', 'required' => false],
					'mata_nilai_inv' => ['label' => 'Mata Uang Invoice', 'type' => 'text', 'required' => false],
					'nilai_inv' => ['label' => 'Nilai Invoice', 'type' => 'text', 'required' => false],
					'kota_aju' => ['label' => 'Kota Pengajuan', 'type' => 'text', 'required' => false],
					'tgl_aju' => ['label' => 'Tanggal Pengajuan', 'type' => 'date', 'required' => false],
					'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
					'kurs' => ['label' => 'Kurs (USD to IDR)', 'type' => 'text', 'required' => false],
					'link_final' => ['label' => 'Link Final', 'type' => 'text', 'required' => false]
				],
				'detail' => [
					'table' => 'approval_forwarder_detail',
					'pk' => 'id',
					'fk' => 'id_app',
					'fields' => [
						'id_forwarder' => ['label' => 'ID Forwarder Company', 'type' => 'number', 'required' => false],
						'freight_ocean' => ['label' => 'Ocean Freight', 'type' => 'text', 'required' => false],
						'freight_air' => ['label' => 'Air Freight', 'type' => 'text', 'required' => false],
						'dipilih' => ['label' => 'Dipilih (1=Ya, 2=Tidak)', 'type' => 'number', 'required' => false],
						'alasan' => ['label' => 'Alasan Dipilih', 'type' => 'text', 'required' => false]
					]
				]
			],
			'app_pajak' => [
				'table' => 'approval_faktur_pajak',
				'pk' => 'id',
				'fields' => [
					'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => false],
					'no_po' => ['label' => 'Nomor PO/INV', 'type' => 'text', 'required' => false],
					'dpp' => ['label' => 'DPP', 'type' => 'text', 'required' => false],
					'ppn' => ['label' => 'PPN', 'type' => 'text', 'required' => false],
					'pembayaran' => ['label' => 'Pembayaran', 'type' => 'text', 'required' => false],
					'alasan' => ['label' => 'Alasan', 'type' => 'textarea', 'required' => false],
					'link_lampiran' => ['label' => 'Link Lampiran', 'type' => 'text', 'required' => false]
				]
			]
		];
	}

	public function get_admin_edit_form()
	{
		if (!isAdmin()) {
			ajaxReturnDie('error', 'Akses ditolak. Anda bukan Administrator.');
		}

		$module = $this->input->post('module', TRUE);
		$id_enc = $this->input->post('id', TRUE);
		$id = decrypt($id_enc);

		$configs = $this->_get_admin_edit_config();
		if (!isset($configs[$module])) {
			ajaxReturnDie('error', 'Modul tidak valid.');
		}

		$config = $configs[$module];
		$row = $this->db->get_where($config['table'], [$config['pk'] => $id])->row();

		if (!$row) {
			ajaxReturnDie('error', 'Data tidak ditemukan.');
		}

		$html = '<form id="adminEditForm" class="form-horizontal" novalidate>';
		$html .= '<input type="hidden" name="module" value="' . htmlspecialchars($module) . '" />';
		$html .= '<input type="hidden" name="id" value="' . htmlspecialchars($id_enc) . '" />';

		foreach ($config['fields'] as $field => $info) {
			$val = isset($row->$field) ? $row->$field : '';
			$html .= '<div class="form-group row align-items-center mb-3">';
			$html .= '<label class="col-lg-3 control-label text-lg-right pt-2 font-weight-semibold">' . htmlspecialchars($info['label']) . '</label>';
			$html .= '<div class="col-lg-9">';

			if ($info['type'] === 'textarea') {
				$html .= '<textarea class="form-control" name="' . htmlspecialchars($field) . '" rows="3">' . htmlspecialchars($val) . '</textarea>';
			} else if ($info['type'] === 'date') {
				$formatted_date = (!empty($val) && substr($val, 0, 10) !== '0000-00-00' && strtotime($val) > 0) ? date('Y-m-d', strtotime($val)) : '';
				$html .= '<input type="date" class="form-control" name="' . htmlspecialchars($field) . '" value="' . htmlspecialchars($formatted_date) . '" />';
			} else if ($info['type'] === 'number') {
				$html .= '<input type="number" class="form-control" name="' . htmlspecialchars($field) . '" value="' . htmlspecialchars($val) . '" />';
			} else if ($info['type'] === 'select') {
				$opts = isset($info['options']) ? $info['options'] : [];
				if (!empty($info['options_query'])) {
					foreach ($this->db->query($info['options_query'])->result() as $o) {
						if (!isset($opts[$o->value])) $opts[$o->value] = $o->label;
					}
				}
				// Pastikan nilai tersimpan tetap muncul walau tidak ada di daftar
				if ($val !== null && $val !== '' && !isset($opts[$val])) $opts[$val] = $val;
				$html .= '<select class="form-control" name="' . htmlspecialchars($field) . '">';
				foreach ($opts as $ov => $ol) {
					$sel = ((string) $ov === (string) ($val ?? '')) ? ' selected' : '';
					$html .= '<option value="' . htmlspecialchars($ov) . '"' . $sel . '>' . htmlspecialchars($ol) . '</option>';
				}
				$html .= '</select>';
			} else {
				$html .= '<input type="text" class="form-control" name="' . htmlspecialchars($field) . '" value="' . htmlspecialchars($val) . '" />';
			}

			$html .= '</div>';
			$html .= '</div>';
		}

		if (isset($config['detail'])) {
			$det_cfg = $config['detail'];

			// fetch rows
			$this->db->where($det_cfg['fk'], $id);
			if (isset($det_cfg['where'])) {
				$this->db->where($det_cfg['where']);
			}
			$detail_rows = $this->db->get($det_cfg['table'])->result();

			$html .= '<div class="card mt-4 border border-warning">';
			$html .= '<div class="card-header bg-warning text-dark font-weight-bold py-2"><i class="fas fa-list mr-1"></i> Data Detail / Child Table</div>';
			$html .= '<div class="card-body p-2">';
			$html .= '<div class="table-responsive">';
			$html .= '<table class="table table-bordered table-striped table-sm mb-0" id="detail-rows-table">';
			$html .= '<thead><tr>';
			foreach ($det_cfg['fields'] as $df => $di) {
				$html .= '<th class="text-nowrap">' . htmlspecialchars($di['label']) . '</th>';
			}
			$html .= '<th style="width: 50px;" class="text-center">Aksi</th>';
			$html .= '</tr></thead>';
			$html .= '<tbody>';

			foreach ($detail_rows as $drow) {
				$pk_val = $drow->{$det_cfg['pk']};
				$html .= '<tr data-row-id="' . htmlspecialchars($pk_val) . '">';
				foreach ($det_cfg['fields'] as $df => $di) {
					$val = isset($drow->$df) ? $drow->$df : '';
					$html .= '<td>';
					if ($di['type'] === 'date') {
						$formatted_date = (!empty($val) && substr($val, 0, 10) !== '0000-00-00' && strtotime($val) > 0) ? date('Y-m-d', strtotime($val)) : '';
						$html .= '<input type="date" class="form-control form-control-sm" name="details[' . htmlspecialchars($pk_val) . '][' . htmlspecialchars($df) . ']" value="' . htmlspecialchars($formatted_date) . '" />';
					} else if ($di['type'] === 'number') {
						$html .= '<input type="number" class="form-control form-control-sm" name="details[' . htmlspecialchars($pk_val) . '][' . htmlspecialchars($df) . ']" value="' . htmlspecialchars($val) . '" />';
					} else {
						$html .= '<input type="text" class="form-control form-control-sm" name="details[' . htmlspecialchars($pk_val) . '][' . htmlspecialchars($df) . ']" value="' . htmlspecialchars($val) . '" />';
					}
					$html .= '</td>';
				}
				$html .= '<td class="text-center valign-middle">';
				$html .= '<button type="button" class="btn btn-sm btn-danger remove-detail-row" data-id="' . htmlspecialchars($pk_val) . '"><i class="fas fa-trash"></i></button>';
				$html .= '</td></tr>';
			}
			$html .= '</tbody>';
			$html .= '</table>';
			$html .= '</div>'; // table-responsive
			$html .= '<div class="mt-2 text-right">';
			$html .= '<button type="button" class="btn btn-sm btn-success font-weight-bold" id="add-detail-row-btn"><i class="fas fa-plus mr-1"></i>Tambah Baris</button>';
			$html .= '</div>';
			$html .= '</div></div>'; // card-body, card

			// javascript script block
			$html .= '<script>' . "\n";
			$html .= 'if (typeof jQuery !== "undefined") {' . "\n";
			$html .= '    (function($) {' . "\n";
			$html .= '        let newRowIndex = 0;' . "\n";
			$html .= '        ' . "\n";
			$html .= '        /* Add Row */' . "\n";
			$html .= '        $("#add-detail-row-btn").click(function() {' . "\n";
			$html .= '            newRowIndex++;' . "\n";
			$html .= '            let rowHtml = \'<tr class="new-detail-row">\';' . "\n";
			foreach ($det_cfg['fields'] as $df => $di) {
				$html .= '            rowHtml += \'<td>\';' . "\n";
				if ($di['type'] === 'date') {
					$html .= '            rowHtml += \'<input type="date" class="form-control form-control-sm" name="new_details[\' + newRowIndex + \'][' . htmlspecialchars($df) . ']" />\';' . "\n";
				} else if ($di['type'] === 'number') {
					$html .= '            rowHtml += \'<input type="number" class="form-control form-control-sm" name="new_details[\' + newRowIndex + \'][' . htmlspecialchars($df) . ']" />\';' . "\n";
				} else {
					$html .= '            rowHtml += \'<input type="text" class="form-control form-control-sm" name="new_details[\' + newRowIndex + \'][' . htmlspecialchars($df) . ']" />\';' . "\n";
				}
				$html .= '            rowHtml += \'</td>\';' . "\n";
			}
			$html .= '            rowHtml += \'<td class="text-center valign-middle">\';' . "\n";
			$html .= '            rowHtml += \'<button type="button" class="btn btn-sm btn-danger remove-new-row"><i class="fas fa-trash"></i></button>\';' . "\n";
			$html .= '            rowHtml += \'</td></tr>\';' . "\n";
			$html .= '            $("#detail-rows-table tbody").append(rowHtml);' . "\n";
			$html .= '        });' . "\n";
			$html .= '        ' . "\n";
			$html .= '        /* Remove Existing Row */' . "\n";
			$html .= '        $(document).off("click", ".remove-detail-row").on("click", ".remove-detail-row", function() {' . "\n";
			$html .= '            let rowId = $(this).attr("data-id");' . "\n";
			$html .= '            /* Append hidden input */' . "\n";
			$html .= '            $("#adminEditForm").append(\'<input type="hidden" name="deleted_details[]" value="\' + rowId + \'" />\');' . "\n";
			$html .= '            $(this).closest("tr").remove();' . "\n";
			$html .= '        });' . "\n";
			$html .= '        ' . "\n";
			$html .= '        /* Remove New Row */' . "\n";
			$html .= '        $(document).off("click", ".remove-new-row").on("click", ".remove-new-row", function() {' . "\n";
			$html .= '            $(this).closest("tr").remove();' . "\n";
			$html .= '        });' . "\n";
			$html .= '    })(jQuery);' . "\n";
			$html .= '}' . "\n";
			$html .= '</script>';
		}

		$html .= '<hr />';
		$html .= '<div class="text-right">';
		$html .= '<button type="button" class="btn btn-default mr-2" data-dismiss="modal">Batal</button>';
		$html .= '<button type="submit" class="btn btn-warning font-weight-bold text-dark"><i class="fas fa-save mr-1"></i>Simpan Perubahan</button>';
		$html .= '</div>';
		$html .= '</form>';

		echo $html;
		die;
	}

	public function save_admin_edit()
	{
		if (!isAdmin()) {
			ajaxReturnDie('error', 'Akses ditolak. Anda bukan Administrator.');
		}

		$module = $this->input->post('module', TRUE);
		$id_enc = $this->input->post('id', TRUE);
		$id = decrypt($id_enc);

		$configs = $this->_get_admin_edit_config();
		if (!isset($configs[$module])) {
			ajaxReturnDie('error', 'Modul tidak valid.');
		}

		$config = $configs[$module];

		// Cek informasi kolom tabel utama (untuk menangani kolom NOT NULL saat dikosongkan)
		$main_nullable = [];
		$main_cols = $this->db->query("SHOW COLUMNS FROM `{$config['table']}`")->result();
		foreach ($main_cols as $col) {
			$main_nullable[$col->Field] = (strtoupper($col->Null) === 'YES');
		}

		// Siapkan data tanpa wajib isi (boleh kosong)
		$data = [];
		foreach ($config['fields'] as $field => $info) {
			$val = $this->input->post($field);
			$is_empty = ($val === null || $val === '');
			$can_null = !empty($main_nullable[$field]);

			if ($info['type'] === 'number') {
				$data[$field] = !$is_empty ? floatval($val) : ($can_null ? null : 0);
			} else if ($info['type'] === 'date') {
				$data[$field] = !$is_empty ? date('Y-m-d', strtotime($val)) : ($can_null ? null : '0000-00-00');
			} else if ($info['type'] === 'select') {
				$data[$field] = !$is_empty ? $val : ($can_null ? null : '');
			} else {
				$data[$field] = !$is_empty ? $val : '';
			}
		}

		// Update database
		$this->db->trans_begin();

		$this->db->where($config['pk'], $id);
		$this->db->update($config['table'], $data);

		if (isset($config['detail'])) {
			$det_cfg = $config['detail'];

			// 1. Deletions
			$deleted_ids = $this->input->post('deleted_details');
			if (!empty($deleted_ids)) {
				$this->db->where_in($det_cfg['pk'], $deleted_ids);
				$this->db->where($det_cfg['fk'], $id);
				if (isset($det_cfg['where'])) {
					$this->db->where($det_cfg['where']);
				}
				$this->db->delete($det_cfg['table']);
			}

			// Fetch parent row to copy fields like 'perusahaan' if needed
			$row = $this->db->get_where($config['table'], [$config['pk'] => $id])->row();

			// Check detail table columns & 'perusahaan' field
			$has_perusahaan = false;
			$det_nullable = [];
			$det_cols = $this->db->query("SHOW COLUMNS FROM `{$det_cfg['table']}`")->result();
			foreach ($det_cols as $col) {
				$det_nullable[$col->Field] = (strtoupper($col->Null) === 'YES');
				if ($col->Field === 'perusahaan') {
					$has_perusahaan = true;
				}
			}

			// 2. Updates
			$details_input = $this->input->post('details');
			if (!empty($details_input)) {
				foreach ($details_input as $row_pk => $fields) {
					$update_data = [];
					foreach ($det_cfg['fields'] as $df => $di) {
						$val = isset($fields[$df]) ? $fields[$df] : null;
						$is_empty = ($val === null || $val === '');
						$can_null = !empty($det_nullable[$df]);

						if ($di['type'] === 'number') {
							$update_data[$df] = !$is_empty ? floatval($val) : ($can_null ? null : 0);
						} else if ($di['type'] === 'date') {
							$update_data[$df] = !$is_empty ? date('Y-m-d', strtotime($val)) : ($can_null ? null : '0000-00-00');
						} else {
							$update_data[$df] = !$is_empty ? $val : '';
						}
					}

					$this->db->where($det_cfg['pk'], $row_pk);
					$this->db->where($det_cfg['fk'], $id);
					if (isset($det_cfg['where'])) {
						$this->db->where($det_cfg['where']);
					}
					$this->db->update($det_cfg['table'], $update_data);
				}
			}

			// 3. Inserts
			$new_details_input = $this->input->post('new_details');
			if (!empty($new_details_input)) {
				$is_ai = $this->_is_auto_increment($det_cfg['table'], $det_cfg['pk']);
				$next_id = null;

				foreach ($new_details_input as $temp_idx => $fields) {
					$insert_data = [];
					foreach ($det_cfg['fields'] as $df => $di) {
						$val = isset($fields[$df]) ? $fields[$df] : null;
						$is_empty = ($val === null || $val === '');
						$can_null = !empty($det_nullable[$df]);

						if ($di['type'] === 'number') {
							$insert_data[$df] = !$is_empty ? floatval($val) : ($can_null ? null : 0);
						} else if ($di['type'] === 'date') {
							$insert_data[$df] = !$is_empty ? date('Y-m-d', strtotime($val)) : ($can_null ? null : '0000-00-00');
						} else {
							$insert_data[$df] = !$is_empty ? $val : '';
						}
					}

					// Set foreign key
					$insert_data[$det_cfg['fk']] = $id;

					// Set extra where parameters (e.g. kode_detail = 1)
					if (isset($det_cfg['where'])) {
						foreach ($det_cfg['where'] as $w_col => $w_val) {
							$insert_data[$w_col] = $w_val;
						}
					}

					// Copy perusahaan if it exists
					if ($has_perusahaan) {
						$insert_data['perusahaan'] = isset($row->perusahaan) ? $row->perusahaan : 0;
					}

					// Generate PK if not auto-increment
					if (!$is_ai) {
						if ($next_id === null) {
							$next_id = $this->_get_next_id($det_cfg['table'], $det_cfg['pk']);
						}
						$insert_data[$det_cfg['pk']] = $next_id;
						$next_id++;
					}

					$this->db->insert($det_cfg['table'], $insert_data);
				}
			}
		}

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			ajaxReturnDie('error', 'Gagal memperbarui data.');
		} else {
			$this->db->trans_commit();

			// Log action
			addLog('Admin Edit Data', 'Administrator mengedit data pada tabel ' . $config['table'] . ' ID: ' . $id);

			ajaxReturnDie('success', 'Data berhasil diperbarui.');
		}
	}

	/**
	 * Tentukan tahap & penerima aktif resend notifikasi WA Pembiayaan Dinas.
	 */
	private function _getPbResendTarget($row)
	{
		$stat = isset($row->stat_persetujuan) ? (int)$row->stat_persetujuan : 0;
		$isRejected = (
			$stat >= 4 ||
			(string)$row->persetujuan_ga === '2' ||
			(string)$row->aju_ttd1 === '2' ||
			(string)$row->aju_ttd2 === '2' ||
			(string)$row->aju_ttd3 === '2' ||
			(string)$row->lap_ttd1 === '2' ||
			(string)$row->lap_ttd2 === '2' ||
			(string)$row->lap_ttd3 === '2'
		);
		if ($isRejected) {
			return ['can_resend' => false, 'stage' => 'rejected', 'recipient' => ''];
		}

		if ((string)$row->aju_ttd1 !== '1') {
			return ['can_resend' => true, 'stage' => 'aju_1', 'recipient' => 'Head of Accounting and Tax'];
		}
		if ((string)$row->aju_ttd2 !== '1') {
			return ['can_resend' => true, 'stage' => 'aju_2', 'recipient' => 'General Manager'];
		}
		if ((string)$row->aju_ttd3 !== '1') {
			return ['can_resend' => true, 'stage' => 'aju_3', 'recipient' => 'Director of Corp Planning & Business Management'];
		}

		$hasLaporan = (trim((string)$row->tglLaporan) !== '' || $stat >= 2);
		if (!$hasLaporan) {
			return ['can_resend' => true, 'stage' => 'aju_done_fi', 'recipient' => 'Head of Accounting and Tax'];
		}

		if ((string)$row->persetujuan_ga !== '1') {
			return ['can_resend' => true, 'stage' => 'lap_ga', 'recipient' => 'General Affair'];
		}
		if ((string)$row->lap_ttd1 !== '1') {
			return ['can_resend' => true, 'stage' => 'lap_1', 'recipient' => 'Head of Accounting and Tax'];
		}
		if ((string)$row->lap_ttd2 !== '1') {
			return ['can_resend' => true, 'stage' => 'lap_2', 'recipient' => 'General Manager'];
		}
		if ((string)$row->lap_ttd3 !== '1') {
			return ['can_resend' => true, 'stage' => 'lap_3', 'recipient' => 'Director of Corp Planning & Business Management'];
		}

		return ['can_resend' => false, 'stage' => 'done', 'recipient' => ''];
	}

	/**
	 * Bangun tombol kolom Aksi pada daftar Pembiayaan Dinas.
	 */
	private function _buildPbActionButtons($row, $cooldownRemaining = 0, $includeAdminEdit = false)
	{
		$target = $this->_getPbResendTarget($row);
		$parts  = [];

		if ($includeAdminEdit && isAdmin()) {
			$parts[] = '<a href="javascript:void(0)" onclick="openAdminEditModal(\'pb\', \'' . encrypt($row->idPB) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
		}

		if ($target['can_resend']) {
			$resendUrl = base_url('surat/resend_wa_surat/pb/' . encrypt($row->idPB));
			$parts[]   = buildWaResendButton($resendUrl, $target['recipient'], $cooldownRemaining);
		}

		if (empty($parts)) {
			return '';
		}

		return '<div class="d-flex align-items-center justify-content-center" style="gap: 4px; white-space: nowrap;">' . implode('', $parts) . '</div>';
	}

	public function resend_wa_surat($surat_type, $id_encrypted)
	{
		grantAccessFor('all');
		$id = (int)decrypt($id_encrypted);

		$referer = $this->input->server('HTTP_REFERER');
		if (!$referer) {
			$referer = ($surat_type === 'pb') ? 'surat' : 'surat/show/my_surat/' . $surat_type;
		}

		if ($surat_type == 'pb') {
			if ($id <= 0) {
				$this->session->set_flashdata('error', 'Data Pembiayaan Dinas tidak valid.');
				redirect($referer);
				return;
			}

			$data = $this->md_surat_list->getPBById($id);
			if (empty($data)) {
				$this->session->set_flashdata('error', 'Data Pembiayaan Dinas tidak ditemukan.');
				redirect($referer);
				return;
			}

			$pb = $data[0];
			$statusRow = $this->db->select('status')->where(['id_kat_surat' => 1, 'id_srt' => $id])->get('surat_list')->row();
			$pb->stat_persetujuan = $statusRow ? $statusRow->status : '0';

			$myId        = (int)sessPenggunaId();
			$isOwner     = ((int)$pb->idPengaju === $myId);
			$isPrivilege = (isAdmin() || isHrd() || isGa() || in_array($myId, [1, 23, 33, 54, 58, 69, 81, 106, 107, 109, 744, (int)GA_USER_ID], true));
			if (!$isOwner && !$isPrivilege) {
				$this->session->set_flashdata('error', 'Anda tidak memiliki akses untuk mengirim ulang notifikasi surat ini.');
				redirect($referer);
				return;
			}

			$kode   = $pb->kodePB;
			$target = $this->_getPbResendTarget($pb);
			if (!$target['can_resend']) {
				$this->session->set_flashdata('error', 'Pembiayaan Dinas ' . $kode . ' sudah selesai disetujui atau ditolak.');
				redirect($referer);
				return;
			}

			$cooldown = claimWaResendCooldown('pb', $id, $myId, 3600);
			if (!$cooldown['allowed']) {
				$this->session->set_flashdata('error', formatWaCooldownMessage($cooldown['remaining']));
				redirect($referer);
				return;
			}

			$stage      = $target['stage'];
			$pbLink     = 'surat/show/detail_surat/PB/' . $id . '/1';
			$lapLink    = 'surat/show/detail_surat/laporan_PB/' . $id . '/1';

			if ($stage === 'aju_1') {
				$this->notifWaAddSurat(1, [
					'id'          => $id,
					'idPenerima1' => 106,
					'idPenerima2' => '',
					'namaSurat'   => 'Surat Biaya Perjalanan Dinas',
					'penerima'    => '_Head of Accounting and Tax_',
					'perihal'     => $pb->perihal,
					'kode'        => $kode,
					'namaPengaju' => $pb->pengaju,
					'link'        => $pbLink
				]);
			} elseif ($stage === 'aju_2') {
				$this->notifWaAprovPb(1, 1, [
					'id'           => $id,
					'idPenerima1'  => 33,
					'idPenerima2'  => '',
					'namaSurat'    => 'Surat Biaya Perjalanan Dinas',
					'penerima'     => '_General Manager_',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => '',
					'ttd_sebelum3' => '',
					'link'         => $pbLink
				]);
			} elseif ($stage === 'aju_3') {
				$this->notifWaAprovPb(1, 1, [
					'id'           => $id,
					'idPenerima1'  => 23,
					'idPenerima2'  => '',
					'namaSurat'    => 'Surat Biaya Perjalanan Dinas',
					'penerima'     => '_Director of Corp Planning and Bussinees Management_',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => '',
					'link'         => $pbLink
				]);
			} elseif ($stage === 'aju_done_fi') {
				$this->notifWaAprov('pb', 1, 3, [
					'id'           => $id,
					'idPenerima1'  => '107',
					'idPenerima2'  => '',
					'namaSurat'    => 'Surat Biaya Perjalanan Dinas',
					'penerima'     => '_Head of Accounting and Tax_',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => 'Director of Corp Planning and Bussinees Management',
					'link'         => $pbLink
				]);
			} elseif ($stage === 'lap_ga') {
				$sentPhones = [];
				foreach (array_unique([(int)GA_USER_ID, 58]) as $gaUid) {
					$gaUser = $this->md_pengguna->getById($gaUid);
					$hp     = !empty($gaUser[0]->no_hp) ? trim((string)$gaUser[0]->no_hp) : '';
					if ($hp !== '' && !isset($sentPhones[$hp])) {
						$sentPhones[$hp] = true;
						waSuratOpen([
							'namaSurat'    => 'Laporan Surat Biaya Perjalanan Dinas',
							'noPenerima'   => $hp,
							'kodeSurat'    => $kode,
							'namaPengaju'  => $pb->pengaju,
							'perihal'      => $pb->perihal,
							'link'         => $lapLink,
							'namaPenerima' => urlencode('General Affair')
						]);
					}
				}
			} elseif ($stage === 'lap_1') {
				$this->notifWaAprov('laporan_pb', 1, 1, [
					'id'           => $id,
					'idPenerima1'  => '107',
					'idPenerima2'  => '',
					'penerima'     => '_Head of Accounting and Tax_',
					'ttd_sebelum1' => 'General Affair',
					'ttd_sebelum2' => '',
					'ttd_sebelum3' => '',
					'link'         => $lapLink
				]);
			} elseif ($stage === 'lap_2') {
				$this->notifWaAprovPb(1, 1, [
					'id'           => $id,
					'idPenerima1'  => 33,
					'idPenerima2'  => '',
					'namaSurat'    => 'Laporan Surat Biaya Perjalanan Dinas',
					'penerima'     => '_General Manager_',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => '',
					'ttd_sebelum3' => '',
					'link'         => $lapLink
				]);
			} elseif ($stage === 'lap_3') {
				$this->notifWaAprovPb(1, 1, [
					'id'           => $id,
					'idPenerima1'  => 23,
					'idPenerima2'  => '',
					'namaSurat'    => 'Laporan Surat Biaya Perjalanan Dinas',
					'penerima'     => '_Director of Corp Planning and Bussinees Management_',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => '',
					'link'         => $lapLink
				]);
			}

			addLog('Resend Notif Pembiayaan Dinas', 'Mengirim ulang notifikasi WA Pembiayaan Dinas ' . $kode . ' ke ' . $target['recipient']);
			$this->session->set_flashdata('success', 'Berhasil mengirim ulang notifikasi WA untuk Pembiayaan Dinas ' . $kode . ' ke ' . $target['recipient'] . '.');
			redirect($referer);
			return;
		}

		if ($surat_type == 'pbok') {
			$data = $this->md_surat_list->getPBOKById($id);
			if (!$data) {
				$this->session->set_flashdata('error', 'Data PBOK tidak ditemukan.');
				redirect($referer);
				return;
			}
			$pbok = $data[0];
			$kode = $pbok->kodePBOK;

			if ($pbok->aju_ttd1 != 1) {
				$dataWa = [
					'idPenerima1' => 107,
					'idPenerima2' => '',
					'namaSurat' => 'Surat Pengajuan Biaya Operasional Kantor',
					'penerima' => '_Head of Accounting and Tax_',
					'perihal' => "",
					'kode' => $kode
				];
				$this->notifWaAddSurat(1, $dataWa);
			} else if ($pbok->aju_ttd2 != 1) {
				$dataWa = [
					'id' => $id,
					'idPenerima1' => '33',
					'idPenerima2' => '109',
					'penerima' => '*General Manager*',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => '',
					'ttd_sebelum3' => ''
				];
				$this->notifWaAprov('pbok', 1, 1, $dataWa);
			} else if ($pbok->aju_ttd3 != 1) {
				$dataWa = [
					'id' => $id,
					'idPenerima1' => '23',
					'idPenerima2' => '109',
					'penerima' => '*Director of Corp Planning and Bussinees Management*',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => ''
				];
				$this->notifWaAprov('pbok', 1, 1, $dataWa);
			} else {
				// Selesai
				$dataWa = [
					'id' => $id,
					'idPenerima1' => '',
					'idPenerima2' => '',
					'penerima' => '',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => 'Director of Corp Planning and Bussinees Management'
				];
				$this->notifWaAprov('pbok', 1, 2, $dataWa);

				$dataWaFi = [
					'id' => $id,
					'idPenerima1' => '107',
					'idPenerima2' => '',
					'namaSurat' => 'Surat Biaya Perjalanan Dinas',
					'penerima' => '*Head of Accounting and Tax*',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => 'Director of Corp Planning and Bussinees Management'
				];
				$this->notifWaAprov('pbok', 2, 3, $dataWaFi);
			}

			$this->session->set_flashdata('success', 'Berhasil mengirim ulang notifikasi WA untuk PBOK ' . $kode);
			redirect($referer);
		} else if ($surat_type == 'ppa') {
			$data = $this->md_surat_list->getPpaById($id);
			if (!$data) {
				$this->session->set_flashdata('error', 'Data PPA tidak ditemukan.');
				redirect($referer);
				return;
			}
			$ppa = $data[0];
			$kode = $ppa->kodePPA;

			if ($ppa->aju_ttd1 != 1) {
				$dataWa = [
					'idPenerima1' => 106,
					'idPenerima2' => '',
					'namaSurat' => 'Surat Pengajuan Pembelian dan Pemeliharaan Aset',
					'penerima' => '_Head of Accounting and Tax_',
					'perihal' => "",
					'kode' => $kode
				];
				$this->notifWaAddSurat(1, $dataWa);
			} else if ($ppa->aju_ttd2 != 1) {
				$dataWa = [
					'id' => $id,
					'idPenerima1' => '33',
					'idPenerima2' => '109',
					'penerima' => '*General Manager*',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => '',
					'ttd_sebelum3' => ''
				];
				$this->notifWaAprov('ppa', 1, 1, $dataWa);
			} else if ($ppa->aju_ttd3 != 1) {
				$dataWa = [
					'id' => $id,
					'idPenerima1' => '23',
					'idPenerima2' => '109',
					'penerima' => '*Director of Corp Planning and Bussinees Management*',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => ''
				];
				$this->notifWaAprov('ppa', 1, 1, $dataWa);
			} else if ($ppa->aju_ttd4 != 1) {
				$dataWa = [
					'id' => $id,
					'idPenerima1' => '54',
					'idPenerima2' => '109',
					'penerima' => '*Director*',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => 'Director of Corp Planning and Bussinees Management'
				];
				$this->notifWaAprov('ppa', 1, 1, $dataWa);
			} else {
				$dataWa = [
					'id' => $id,
					'idPenerima1' => '',
					'idPenerima2' => '',
					'penerima' => '',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => 'Director of Corp Planning and Bussinees Management'
				];
				$this->notifWaAprov('ppa', 1, 2, $dataWa);

				$dataWaFi = [
					'id' => $id,
					'idPenerima1' => '70',
					'idPenerima2' => '714',
					'namaSurat' => 'Surat Pengajuan Pembelian dan Pemeliharaan Aset',
					'penerima' => '*Head of Accounting and Tax*',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => 'Director of Corp Planning and Bussinees Management'
				];
				$this->notifWaAprov('ppa', 2, 3, $dataWaFi);
			}

			$this->session->set_flashdata('success', 'Berhasil mengirim ulang notifikasi WA untuk PPA ' . $kode);
			redirect($referer);
		} else if ($surat_type == 'spp') {
			$data = $this->md_surat_list->getSppById($id);
			if (!$data) {
				$this->session->set_flashdata('error', 'Data Permintaan Pembayaran tidak ditemukan.');
				redirect($referer);
				return;
			}
			$spp = $data[0];
			$kode = $spp->kode;

			if ($spp->aju_ttd1 != 1) {
				$dataWa = [
					'idPenerima1' => 33,
					'idPenerima2' => '',
					'namaSurat' => 'Surat Permintaan Pembayaran',
					'penerima' => '_General Manager_',
					'perihal' => '',
					'kode' => $kode
				];
				$this->notifWaAddSurat(1, $dataWa);
			} else if ($spp->aju_ttd2 != 1) {
				$dataWa = [
					'id' => $id,
					'idPenerima1' => 23,
					'idPenerima2' => 1,
					'namaSurat' => 'Surat Permintaan Pembayaran',
					'penerima' => '_Director of Corp Planning And Bussinees Management_',
					'ttd_sebelum1' => 'General Manager',
					'ttd_sebelum2' => '',
					'ttd_sebelum3' => ''
				];
				$this->notifWaAprovSpp(1, 1, $dataWa);
			} else if ($spp->aju_ttd3 != 1) {
				$dataWa = [
					'id' => $id,
					'idPenerima1' => '54',
					'idPenerima2' => 1,
					'namaSurat' => 'Surat Permintaan Pembayaran',
					'penerima' => '_Director_',
					'ttd_sebelum1' => 'General Manager',
					'ttd_sebelum2' => 'Director of Corp Planning And Bussinees Management',
					'ttd_sebelum3' => ''
				];
				$this->notifWaAprovSpp(1, 1, $dataWa);
			} else {
				$dataWa = [
					'id' => $id,
					'idPenerima1' => '',
					'idPenerima2' => '',
					'namaSurat' => 'Surat Permintaan Pembayaran',
					'penerima' => '',
					'ttd_sebelum1' => 'General Manager',
					'ttd_sebelum2' => 'Director of Corp Planning And Bussinees Management',
					'ttd_sebelum3' => 'Director',
					'ttd_sebelum4' => ''
				];
				if (!empty($spp->idPengaju) && $spp->idPengaju != 107) {
					$this->notifWaAprovSpp(1, 2, $dataWa);
				}

				$dataWaFi = [
					'id' => $id,
					'idPenerima1' => 107,
					'idPenerima2' => '',
					'namaSurat' => 'Surat Permintaan Pembayaran',
					'penerima' => '_Staff Finance_',
					'ttd_sebelum1' => 'General Manager',
					'ttd_sebelum2' => 'Director of Corp Planning And Bussinees Management',
					'ttd_sebelum3' => 'Director',
					'ttd_sebelum4' => ''
				];
				$this->notifWaAprovSpp(1, 1, $dataWaFi);
			}

			$this->session->set_flashdata('success', 'Berhasil mengirim ulang notifikasi WA untuk Permintaan Pembayaran ' . $kode);
			redirect($referer);
		} else if ($surat_type == 'pkk') {
			$data = $this->md_surat_list->getPKKById($id);
			if (!$data) {
				$this->session->set_flashdata('error', 'Data PKK tidak ditemukan.');
				redirect($referer);
				return;
			}
			$pkk = $data[0];
			$kode = $pkk->kodePKK;

			if ($pkk->aju_ttd1 != 1) {
				$dataWa = [
					'idPenerima1' => 107,
					'idPenerima2' => '',
					'namaSurat' => 'Surat Pengajuan Klaim Kas',
					'penerima' => '_Head of Accounting and Tax_',
					'perihal' => $pkk->keterangan_pengaju,
					'kode' => $kode
				];
				$this->notifWaAddSurat(1, $dataWa);
			} else if ($pkk->aju_ttd2 != 1) {
				$dataWa = [
					'id' => $id,
					'idPenerima1' => '33',
					'idPenerima2' => '109',
					'penerima' => '*General Manager*',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => '',
					'ttd_sebelum3' => ''
				];
				$this->notifWaAprov('pkk', 1, 1, $dataWa);
			} else if ($pkk->aju_ttd3 != 1) {
				$dataWa = [
					'id' => $id,
					'idPenerima1' => '23',
					'idPenerima2' => '109',
					'penerima' => '*Director of Corp Planning and Bussinees Management*',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => ''
				];
				$this->notifWaAprov('pkk', 1, 1, $dataWa);
			} else {
				$dataWa = [
					'id' => $id,
					'idPenerima1' => '',
					'idPenerima2' => '',
					'penerima' => '',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => 'Director of Corp Planning and Bussinees Management'
				];
				$this->notifWaAprov('pkk', 1, 2, $dataWa);

				$dataWaFi = [
					'id' => $id,
					'idPenerima1' => '107',
					'idPenerima2' => '',
					'namaSurat' => 'Surat Pengajuan Klaim Kas',
					'penerima' => '*Head of Accounting and Tax*',
					'ttd_sebelum1' => 'Head of Accounting and Tax',
					'ttd_sebelum2' => 'General Manager',
					'ttd_sebelum3' => 'Director of Corp Planning and Bussinees Management'
				];
				$this->notifWaAprov('pkk', 1, 3, $dataWaFi);
			}

			$this->session->set_flashdata('success', 'Berhasil mengirim ulang notifikasi WA untuk PKK ' . $kode);
			redirect($referer);
		}
	}

	private function _buildApprovalStatusBadge($row, $modal1, $modal2, $modal3)
	{
		$stat = (int)$row->stat_persetujuan;
		if ($stat === 0) {
			return '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
		}
		if ($stat !== 1) {
			return '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
		}

		$gm     = isset($row->ttd_gm)   ? (string)$row->ttd_gm   : '0';
		$ttd1   = isset($row->aju_ttd1) ? (string)$row->aju_ttd1 : '0';
		$ttd2   = isset($row->aju_ttd2) ? (string)$row->aju_ttd2 : '0';
		$ttd3   = isset($row->aju_ttd3) ? (string)$row->aju_ttd3 : '0';
		// Data lama <= 1026 tidak memakai alur TTD GM (lihat v_detail_approval_1.php)
		$needGm = ((int)$row->id_approval > 1026);
		$gmOk   = !$needGm || $gm === '1';

		$m1 = (int)$modal1;
		$m2 = (int)$modal2;
		$m3 = (int)$modal3;

		if (($needGm && $gm === '2') || $ttd1 === '2' || (($m2 > 0 || $m3 > 0) && $ttd2 === '2') || ($m3 > 0 && $ttd3 === '2')) {
			return '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
		}

		if ($m3 > 0) {
			$allApproved = ($gmOk && $ttd1 === '1' && $ttd2 === '1' && $ttd3 === '1');
		} else if ($m2 > 0) {
			$allApproved = ($gmOk && $ttd1 === '1' && $ttd2 === '1');
		} else if ($m1 > 0) {
			$allApproved = ($gmOk && $ttd1 === '1');
		} else {
			$allApproved = false;
		}

		if ($allApproved) {
			return '<span class="badge badge-ecommerce badge-success">Pengajuan Disetujui</span>';
		}

		if ($ttd3 === '1') {
			return '<span class="badge badge-ecommerce badge-info">Disetujui Director</span>';
		}
		if ($ttd2 === '1') {
			return '<span class="badge badge-ecommerce badge-info">Disetujui Director of Corporate Planning & Management Business</span>';
		}
		if ($ttd1 === '1') {
			return '<span class="badge badge-ecommerce badge-info">Disetujui Staff Admin Accounting And Tax</span>';
		}
		if ($gm === '1') {
			return '<span class="badge badge-ecommerce badge-info">Disetujui General Manager</span>';
		}

		return '<span class="badge badge-ecommerce badge-primary">Baru Diajukan</span>';
	}

	private function _is_auto_increment($table, $pk)
	{
		$query = $this->db->query("SHOW COLUMNS FROM `$table` WHERE Field = ?", [$pk]);
		if ($query->num_rows() > 0) {
			$row = $query->row();
			return strpos(strtolower($row->Extra), 'auto_increment') !== false;
		}
		return false;
	}

	private function _get_next_id($table, $pk)
	{
		$row = $this->db->select("MAX(`$pk`) as max_id")->get($table)->row();
		return ($row && $row->max_id) ? intval($row->max_id) + 1 : 1;
	}

	public function print_pbok_menjabat($id_pengaju = '')
	{
		grantAccessFor('all');
		$id = is_numeric($id_pengaju) ? $id_pengaju : decrypt($id_pengaju);

		$pengguna = $this->md_pengguna->getById($id);
		if (empty($pengguna)) {
			$pengguna = $this->db->get_where('pengguna', array('pengguna_id' => $id))->result();
		}
		if (empty($pengguna)) {
			show_404();
		}

		$pbok_raw = $this->md_surat_list->getPbokByPengajuId($id);

		foreach ($pbok_raw as $item) {
			$details = $this->md_surat_list->getDetailPbok($item->idPbok);
			$nom = 0;
			$items_arr = [];
			foreach ($details as $d) {
				$nom += (float) $d->ttl;
				if (!empty($d->keterangan)) {
					$items_arr[] = $d->keterangan . ($d->qty > 0 ? " ({$d->qty})" : "");
				}
			}

			$nom_pjk = (float) $item->nml_pajak;
			if ($item->pembayar_pajak == "1" || ($item->pembayar_pajak == 'undefined' && $nom_pjk > 0)) {
				$grnd_ttl = $nom - $nom_pjk;
			} else if ($item->pembayar_pajak == "2") {
				$grnd_ttl = $nom + $nom_pjk;
			} else {
				$grnd_ttl = $nom;
			}

			$item->grand_total = $grnd_ttl;
			$item->item_detail = !empty($items_arr) ? implode(', ', $items_arr) : '-';
		}

		$tgl_masuk = !empty($pengguna[0]->tgl_masuk) ? date('d-m-Y', strtotime($pengguna[0]->tgl_masuk)) : '';
		$tgl_keluar = !empty($pengguna[0]->tgl_keluar) ? date('d-m-Y', strtotime($pengguna[0]->tgl_keluar)) : 'Sekarang';
		$masa_menjabat_str = $tgl_masuk ? "{$tgl_masuk} s/d {$tgl_keluar}" : "Masa Menjabat Karyawan";

		$data = [
			'pengguna' => $pengguna,
			'pbok_list' => $pbok_raw,
			'masa_menjabat_str' => $masa_menjabat_str
		];

		$this->load->view('pages/v_print/print_pbok_menjabat', $data);
	}

	public function print_ppa_menjabat($id_pengaju = '')
	{
		grantAccessFor('all');
		$id = is_numeric($id_pengaju) ? $id_pengaju : decrypt($id_pengaju);

		$pengguna = $this->md_pengguna->getById($id);
		if (empty($pengguna)) {
			$pengguna = $this->db->get_where('pengguna', array('pengguna_id' => $id))->result();
		}
		if (empty($pengguna)) {
			show_404();
		}

		$ppa_raw = $this->md_surat_list->getPpaByPengajuId($id);

		foreach ($ppa_raw as $item) {
			$details = $this->md_surat_list->getDetailPpa($item->idppa);
			$nom = 0;
			$items_arr = [];
			foreach ($details as $d) {
				$nom += (float) $d->ttl;
				if (!empty($d->keterangan)) {
					$items_arr[] = $d->keterangan . ($d->qty > 0 ? " ({$d->qty})" : "");
				}
			}

			$nom_pjk = (float) $item->nml_pajak;
			if ($item->pembayar_pajak == "1" || ($item->pembayar_pajak == 'undefined' && $nom_pjk > 0)) {
				$grnd_ttl = $nom - $nom_pjk;
			} else if ($item->pembayar_pajak == "2") {
				$grnd_ttl = $nom + $nom_pjk;
			} else {
				$grnd_ttl = $nom;
			}

			$item->grand_total = $grnd_ttl;
			$item->item_detail = !empty($items_arr) ? implode(', ', $items_arr) : '-';
		}

		$tgl_masuk = !empty($pengguna[0]->tgl_masuk) ? date('d-m-Y', strtotime($pengguna[0]->tgl_masuk)) : '';
		$tgl_keluar = !empty($pengguna[0]->tgl_keluar) ? date('d-m-Y', strtotime($pengguna[0]->tgl_keluar)) : 'Sekarang';
		$masa_menjabat_str = $tgl_masuk ? "{$tgl_masuk} s/d {$tgl_keluar}" : "Masa Menjabat Karyawan";

		$data = [
			'pengguna' => $pengguna,
			'ppa_list' => $ppa_raw,
			'masa_menjabat_str' => $masa_menjabat_str
		];

		$this->load->view('pages/v_print/print_ppa_menjabat', $data);
	}

	private function _can_upload_doc_sd()
	{
		// shortcut: hardcoded user IDs mengikuti pola akses lampiran di v_detail_sd, ganti ke role/permission jika user bertambah
		return isAdmin() || isGa() || in_array((string)sessPenggunaId(), ['33', '54', '58', (string)GA_USER_ID]);
	}

	public function simpan_dokumen_sd()
	{
		header('Content-Type: application/json');
		if (!$this->_can_upload_doc_sd()) {
			echo json_encode(['status' => 'error', 'msg' => 'Anda tidak memiliki akses untuk mengubah dokumen surat dinas.']);
			return;
		}

		$jenis   = $this->input->post('jenis', true);
		$id      = (int) decrypt($this->input->post('id_sd'));
		$link    = trim((string) $this->input->post('link_dokumen_acc', true));
		$catatan = trim((string) $this->input->post('link_dokumen_catatan', true));

		$table = ($jenis === 'sd_teknisi') ? 'surat_pdt_dinas' : (($jenis === 'sd') ? 'surat_pd_dinas' : '');
		if ($table === '' || $id <= 0) {
			echo json_encode(['status' => 'error', 'msg' => 'Parameter surat dinas tidak valid.']);
			return;
		}

		if (!$this->db->field_exists('link_dokumen_acc', $table)) {
			echo json_encode(['status' => 'error', 'msg' => 'Kolom dokumen belum tersedia. Jalankan sql_dokumen_surat_dinas.sql terlebih dahulu.']);
			return;
		}

		if ($link !== '' && !preg_match('/^https?:\/\/.+/i', $link)) {
			echo json_encode(['status' => 'error', 'msg' => 'Format link harus diawali http:// atau https://']);
			return;
		}

		$row = $this->db->select('id, ttd_3')->where('id', $id)->get($table)->row();
		if (!$row) {
			echo json_encode(['status' => 'error', 'msg' => 'Data surat dinas tidak ditemukan.']);
			return;
		}
		if ((string) $row->ttd_3 !== '1') {
			echo json_encode(['status' => 'error', 'msg' => 'Dokumen hanya dapat diisi setelah surat dinas di-ACC.']);
			return;
		}

		$user = $this->md_pengguna->getById(sessPenggunaId());
		$updater = !empty($user[0]->nama) ? $user[0]->nama : ('User #' . sessPenggunaId());

		$this->db->where('id', $id)->update($table, [
			'link_dokumen_acc'        => $link !== '' ? $link : null,
			'link_dokumen_catatan'    => $catatan !== '' ? mb_substr($catatan, 0, 255) : null,
			'link_dokumen_updated_by' => $updater,
			'link_dokumen_updated_at' => date('Y-m-d H:i:s'),
		]);

		echo json_encode(['status' => 'success', 'msg' => 'Link dokumen surat dinas berhasil disimpan.']);
	}

	public function resend_notif_skd($id_enc = '')
	{
		$id = is_numeric($id_enc) ? (int)$id_enc : (int)decrypt($id_enc);
		if ($id <= 0) {
			ajaxReturnDie('error', 'ID SKD tidak valid.');
		}
		$rows = $this->md_surat_list->getSkdById($id);
		if (empty($rows[0])) {
			ajaxReturnDie('error', 'Data Surat Keputusan Direksi tidak ditemukan.');
		}
		$skd = $rows[0];
		$targetId = !empty($skd->id_penandatangan) ? (int)$skd->id_penandatangan : 715;
		$this->load->model('md_notifikasi');
		$sent = $this->md_notifikasi->pushInboxNotif(
			$targetId,
			'Reminder: Pengajuan Surat Keputusan Direksi ' . $skd->kode . (!empty($skd->perihal) ? ' - ' . $skd->perihal : ''),
			'surat/show/detail_surat/skd/' . $id . '/1',
			sessPenggunaId(),
			$id,
			15
		);
		$waSent = $this->_sendSkdWa($targetId, 'pengajuan', $id, $skd->kode, $skd->perihal, (int)$skd->id_pengguna);
		if ($sent || $waSent) {
			addLog('Resend Notif SKD', 'Kirim ulang notifikasi SKD ' . $skd->kode . ' ke user ID ' . $targetId);
			ajaxReturnDie('success', 'Notifikasi' . ($waSent ? ' (Inbox & WA)' : ' (Inbox)') . ' berhasil dikirim ulang ke penandatangan.');
		}
		ajaxReturnDie('info', 'Notifikasi baru saja dikirim (tunggu 60 detik untuk kirim ulang).');
	}

	private function _sendSkdWa($recipientId, $mode, $skdId, $kode, $perihal, $pengajuId = 0)
	{
		$penerima = $this->md_pengguna->getById((int)$recipientId);
		if (empty($penerima[0]->no_hp)) {
			return false;
		}
		$pengaju = $pengajuId > 0 ? $this->md_pengguna->getById((int)$pengajuId) : [];
		$namaPengaju = !empty($pengaju[0]->nama) ? $pengaju[0]->nama : 'Admin';
		$namaPenerima = !empty($penerima[0]->nama) ? $penerima[0]->nama : 'Penandatangan';

		$dataWa = [
			'id'           => $skdId,
			'link'         => 'surat/show/detail_surat/skd/' . $skdId . '/1',
			'namaSurat'    => 'Surat Keputusan Direksi',
			'noPenerima'   => $penerima[0]->no_hp,
			'kodeSurat'    => $kode,
			'namaPengaju'  => $namaPengaju,
			'perihal'      => (string)$perihal,
			'namaPenerima' => $namaPenerima,
			'ttd_sebelum1' => '',
			'ttd_sebelum2' => '',
			'ttd_sebelum3' => '',
			'ttd_sebelum4' => ''
		];

		if ($mode === 'approve' && function_exists('waSuratAprovAll')) {
			@waSuratAprovAll($dataWa);
			return true;
		}
		if ($mode === 'pengajuan' && function_exists('waSuratAprovOnProg')) {
			@waSuratAprovOnProg($dataWa);
			return true;
		}
		return false;
	}
}
