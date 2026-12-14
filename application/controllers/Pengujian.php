<?php

use FontLib\Table\Type\post;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

defined('BASEPATH') or exit('No direct script access allowed');

class Pengujian extends CI_Controller
{
    const ID_PENGUJI_BERKUALIFIKASI = 736; // Pak Anggi
    const ID_PPR = 25;                     // Pak Rizki (Rizki Sabtu)

    function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_pengujian');
		    $this->load->model('md_pelanggan');
        $this->load->model('md_pengguna');
        $this->load->model('Md_visilab_personil');
        $this->load->helper('terbilang_helper');
        $this->load->helper('tanggal_helper');
        $this->load->helper('whatsapp_helper');
        $this->load->helper('encrypt_helper');
    }
	
	function id_navbar(){
		$id_navbar = "visilab";
		return $id_navbar;
	}

   
    public function show($param = "", $param2 = "", $param3 = "")
    {
        grantAccessFor('all');
        if($param == 'permintaan'){  
          if ($param2 == 'ukes'){
            $page_data['switch']      	= $this->id_navbar();
		        $page_data['list_cust']     = $this->md_pelanggan->getByWhere(['p.status' => 1]);
            $page_data['list_teknisi']  = $this->Md_visilab_personil->getActiveByRole('teknisi');
            $page_data['list_penguji']  = $this->Md_visilab_personil->getActiveByRole('penguji');
            $page_data['page_name']  	= 'pengujian/v_ukes';
            $page_data['page_title']	= 'Uji Kesesuaian';
            $page_data['page_desc']  	= 'Management Data Uji Kesesuaian';
            $this->load->view('index', $page_data);
          }else if ($param2 == 'upar'){
            $page_data['switch']      	= $this->id_navbar();
		        $page_data['list_cust']     = $this->md_pelanggan->getByWhere(['p.status' => 1]);
            $page_data['list_teknisi']  = $this->Md_visilab_personil->getActiveByRole('teknisi');
            $page_data['list_penguji']  = $this->Md_visilab_personil->getActiveByRole('penguji');
			      $page_data['page_name']     = 'pengujian/v_upar';
            $page_data['page_title']    = 'Uji Paparan';
            $page_data['page_desc']     = 'Management Data Uji Paparan';
            $this->load->view('index', $page_data);
          }
        }else if($param == 'detail'){  
          if ($param2 == 'ukes'){
            $page_data['switch']      	= $this->id_navbar();
            $page_data['data_ukes']	  	= $this->md_pengujian->getBywhereID(['f.id' => $param3]);
            $page_data['verif_awal']    = $this->getVerifikatorAwalInfo();
            //Versi Terbaru
            $dataUkes	  	= $page_data['data_ukes'];
            $page_data['use_verif_awal'] = !empty($dataUkes) && self::isVerifikasiAwalAktif($dataUkes[0]);
            if ($dataUkes[0]->idGc <= 44) {
                $page_data['page_name']     = 'pengujian/v_detail_ukes_1';
            } else {
                $page_data['page_name']     = 'pengujian/v_detail_ukes';  
            }
            //$page_data['page_name']     = 'pengujian/v_detail_ukes';
            $page_data['page_title']    = 'Uji Kesesuaian';
            $page_data['page_desc']     = 'Detail Uji Kesesuaian';
            $this->load->view('index', $page_data);
          }else if ($param2 == 'upar'){
            $page_data['switch']      	= $this->id_navbar();
            $page_data['data_upar']	  	= $this->md_pengujian->getBywhereID(['f.id' => $param3]);
            $page_data['verif_awal']    = $this->getVerifikatorAwalInfo();
            //Versi Terbaru
            $dataUpar  	= $page_data['data_upar'];
            $page_data['use_verif_awal'] = !empty($dataUpar) && self::isVerifikasiAwalAktif($dataUpar[0]);
            if ($dataUpar[0]->idGc <= 45) {
                $page_data['page_name']     = 'pengujian/v_detail_upar_1';
            } else {
                $page_data['page_name']     = 'pengujian/v_detail_upar';  
            }
			      //$page_data['page_name']     = 'pengujian/v_detail_upar';
            $page_data['page_title']    = 'Uji Paparan';
            $page_data['page_desc']     = 'Detail Data Uji Paparan';
            $this->load->view('index', $page_data);
          }
        }

    }

    

    public function add($param = "")
    {
        grantAccessFor('all');

         if($param=="ukes"){
            //menambah pengajuan Ukes
            $this->md_pengujian->reset_increment("pengujian_visilab");
            $idFpp = $this->md_pengujian->getUkesKodeId();
            $ambilId = $idFpp->id;
            $ambilId = ($ambilId+1);
            $panjangId = strlen($ambilId);
            
            if ($panjangId == 1){
              $kodeFpp = "00".$ambilId;
            } else if ($panjangId == 2){
              $kodeFpp = "0".$ambilId;
            } else{
              $kodeFpp = $ambilId;
            }
            
            $bulan = ambil_bulan();
            $tahun = ambil_tahun();
            
            $kodeFpp = $kodeFpp."/UKES/VISILAB/VYM/".$bulan."/".$tahun;
            $data['kode']			= $kodeFpp;
            
            $data['id_pengaju']     = sessPenggunaId();
            $data['id_pelanggan']   = $this->input->post('id_pelanggan', TRUE);
            $data['nama_instansi']  = $this->input->post('nama_instansi', TRUE);
            $data['jenis_uji']      = $this->input->post('jenis_uji', TRUE);
            $data['jenis_alat']     = $this->input->post('jenis_alat', TRUE);
            $data['nama_alat']      = $this->input->post('nama_alat', TRUE);
            $data['serial_number']	= $this->input->post('serial_number', TRUE);
            $data['form_ceklis']  	= $this->input->post('form_ceklis', TRUE);
            $data['link_instalasi'] = $this->input->post('link_instalasi', TRUE);
            $data['jadwal']         = date_db_format($this->input->post('jadwal', TRUE));
            $data['jadwal_end']     = date_db_format($this->input->post('jadwal_end', TRUE));
            $data['link_sph']	      = $this->input->post('link_sph', TRUE);
            $data['id_pengujian']   = 1;
            $data['status']        	= 1;
            if ($this->md_pengujian->ensureVerifikasiAwalFields()) {
                // 0 = aktif menunggu verifikasi awal (surat lama tetap NULL agar tidak terpengaruh)
                $data['ttd_penguji'] = 0;
                $data['ttd_ppr']     = 0;
            }
            $this->appendPetugasPostData($data);
            $this->md_pengujian->add($data);
            $newUkesId              = $this->db->insert_id();
            
            
            $ambilDataPelanggan	= $this->md_pelanggan->getById($data['id_pelanggan']);
            $namaPelanggan		    = $ambilDataPelanggan[0]->identitas_pelanggan;

            $this->Md_visilab_personil->notifyAssignedPetugas(
                isset($data['teknisi_id']) ? $data['teknisi_id'] : null,
                isset($data['penguji_id']) ? $data['penguji_id'] : null,
                [
                    'jenis'     => 'Uji Kesesuaian (UKES)',
                    'kode'      => $kodeFpp,
                    'pelanggan' => $namaPelanggan . (!empty($data['nama_instansi']) ? ' / ' . $data['nama_instansi'] : ''),
                    'alat'      => $data['nama_alat'] . (!empty($data['serial_number']) ? ' (SN: ' . $data['serial_number'] . ')' : ''),
                    'jadwal'    => date('d-m-Y', strtotime($data['jadwal'])) . ' s/d ' . date('d-m-Y', strtotime($data['jadwal_end'])),
                    'link'      => base_url('pengujian/show/detail/ukes/' . $newUkesId),
                ]
            );

            //send notif wa tahap awal: Penguji Berkualifikasi & PPR (fallback ke Mega Ratu jika kolom verif belum dimigrasi)
            if ($this->md_pengujian->hasVerifikasiAwalFields()) {
                $this->notifWaVerifikasiAwal($newUkesId, 1, $kodeFpp, $data['nama_alat']);
            } else {
                $dataWa = [
                    'idPenerima1' 	=> 75,
                    'idPenerima2' 	=> '',
                    'namaSurat' 	=> 'Permintaan Uji Kesesuaian',
                    'penerima' 	    => '_Mega Ratu_',
                    'perihal' 	    => $data['nama_alat'],
                    'kode' 	        => $kodeFpp
                ];
                $this->notifWaAddSurat(1, $dataWa);
            }


            //send notif Group wa VISILAB
              $dataWa = [
                'idPenerima1' 	=> 'VISILAB',
                //'idPenerima1' 	=> 'Test Api Wa Group',
                'idPenerima2' 	=> '',
                'idPenerima3' 	=> '',
                'namaSurat'  	  => 'Permintaan Uji Kesesuaian',
                'penerima' 	    => '_Team Visilab_',
                'perihal' 	    => $namaPelanggan,
                'kode' 	        => $kodeFpp
            ];
            $this->notifWaVisilabGroup(1, $dataWa);
                      

            /** LOG */
            addLog('Visilab', 'Aju Ukes Kode ' . $data['kode']);
            ajaxReturnDie('success', 'Ukes Berhasil Diajukan', TRUE);
                  

        }else if($param=="upar"){
            //menambah pengajuan Upar
            $this->md_pengujian->reset_increment("pengujian_visilab");
            $idFpp = $this->md_pengujian->getUparKodeId();
            $ambilId = $idFpp->id;
            $ambilId = ($ambilId+1);
            $panjangId = strlen($ambilId);
            
            if ($panjangId == 1){
              $kodeFpp = "00".$ambilId;
            } else if ($panjangId == 2){
              $kodeFpp = "0".$ambilId;
            } else{
              $kodeFpp = $ambilId;
            }
            
            $bulan = ambil_bulan();
            $tahun = ambil_tahun();
            
            $kodeFpp = $kodeFpp."/UPAR/VISILAB/VYM/".$bulan."/".$tahun;
            $data['kode']			= $kodeFpp;
            
            $data['id_pengaju']     = sessPenggunaId();
            $data['id_pelanggan']   = $this->input->post('id_pelanggan', TRUE);
            $data['nama_instansi']  = $this->input->post('nama_instansi', TRUE);
            $data['jenis_uji']      = $this->input->post('jenis_uji', TRUE);
            $data['jenis_alat']     = $this->input->post('jenis_alat', TRUE);
            $data['nama_alat']      = $this->input->post('nama_alat', TRUE);
            $data['serial_number']	= $this->input->post('serial_number', TRUE);
            $data['form_ceklis']  	= $this->input->post('form_ceklis', TRUE);
            $data['link_instalasi'] = $this->input->post('link_instalasi', TRUE);
            $data['jadwal']         = date_db_format($this->input->post('jadwal', TRUE));
            $data['jadwal_end']     = date_db_format($this->input->post('jadwal_end', TRUE));
            $data['link_sph']	      = $this->input->post('link_sph', TRUE);
            $data['id_pengujian']   = 2;
            $data['status']        	= 1;
            if ($this->md_pengujian->ensureVerifikasiAwalFields()) {
                // 0 = aktif menunggu verifikasi awal (surat lama tetap NULL agar tidak terpengaruh)
                $data['ttd_penguji'] = 0;
                $data['ttd_ppr']     = 0;
            }
            $this->appendPetugasPostData($data);
            $this->md_pengujian->add($data);
            $newUparId              = $this->db->insert_id();
            
            $ambilDataPelanggan	= $this->md_pelanggan->getById($data['id_pelanggan']);
            $namaPelanggan		    = $ambilDataPelanggan[0]->identitas_pelanggan;

            $this->Md_visilab_personil->notifyAssignedPetugas(
                isset($data['teknisi_id']) ? $data['teknisi_id'] : null,
                isset($data['penguji_id']) ? $data['penguji_id'] : null,
                [
                    'jenis'     => 'Uji Paparan (UPAR)',
                    'kode'      => $kodeFpp,
                    'pelanggan' => $namaPelanggan . (!empty($data['nama_instansi']) ? ' / ' . $data['nama_instansi'] : ''),
                    'alat'      => $data['nama_alat'] . (!empty($data['serial_number']) ? ' (SN: ' . $data['serial_number'] . ')' : ''),
                    'jadwal'    => date('d-m-Y', strtotime($data['jadwal'])) . ' s/d ' . date('d-m-Y', strtotime($data['jadwal_end'])),
                    'link'      => base_url('pengujian/show/detail/upar/' . $newUparId),
                ]
            );

            //send notif wa tahap awal: Penguji Berkualifikasi & PPR (fallback ke Yasinta jika kolom verif belum dimigrasi)
            if ($this->md_pengujian->hasVerifikasiAwalFields()) {
                $this->notifWaVerifikasiAwal($newUparId, 2, $kodeFpp, $namaPelanggan);
            } else {
                $dataWa = [
                    'idPenerima1' 	=> 780,
                    'idPenerima2' 	=> '',
                    'namaSurat' 	  => 'Permintaan Uji Paparan',
                    'penerima' 	    => '_Yasinta Sekar Avita Hernawan_',
                    'perihal' 	    => $namaPelanggan,
                    'kode' 	        => $kodeFpp
                ];
                $this->notifWaAddSurat(1, $dataWa);
            }


           

            //send notif Group wa VISILAB
              $dataWa = [
                'idPenerima1' 	=> 'VISILAB',
                //'idPenerima1' 	=> 'Test Api Wa Group',
                'idPenerima2' 	=> '',
                'idPenerima3' 	=> '',
                'namaSurat'  	  => 'Permintaan Uji Paparan',
                'penerima' 	    => '_Team Visilab_',
                'perihal' 	    => $namaPelanggan,
                'kode' 	        => $kodeFpp
            ];
            $this->notifWaVisilabGroup(1, $dataWa);
                      

            /** LOG */
            addLog('Visilab', 'Aju Upar Kode ' . $data['kode']);
            ajaxReturnDie('success', 'Ukes Berhasil Diajukan', TRUE);
                  

        }

        
    }

    public function edit($param1)
    {
        grantAccessFor('all');

        $id = decrypt($param1);
        $dt = $this->md_pengujian->getById($id);
        foreach ($dt as $row) {
            $row->id = encrypt($row->id);
        }
        echo json_encode($dt);
        die;
    }

    public function delete($param)
    {
        grantAccessFor('all');

            $id    = decrypt($param);
            $data['status'] = 0;
            $this->md_pengujian->update(['id' => $id], $data);

            //add log
            $aksi = 'Visilab';
            $ket = 'Menghapus data';
            addlog($aksi, $ket);

            ajaxReturnDie('success', 'Data berhasil dihapus', 'reload_table');

       
    }

    public function update()
    {
            grantAccessFor('all');
            $id = decrypt($this->input->post('id'));
            $oldRows = $this->md_pengujian->getById($id);
            $oldRow  = !empty($oldRows) ? $oldRows[0] : null;
            $data['id_pelanggan']   = $this->input->post('id_pelanggan', TRUE);
            $data['nama_instansi']  = $this->input->post('nama_instansi', TRUE);
            $data['jenis_uji']      = $this->input->post('jenis_uji', TRUE);
            $data['jenis_alat']     = $this->input->post('jenis_alat', TRUE);
            $data['nama_alat']      = $this->input->post('nama_alat', TRUE);
            $data['serial_number']	= $this->input->post('serial_number', TRUE);
            $data['form_ceklis']  	= $this->input->post('form_ceklis', TRUE);
            $data['link_instalasi'] = $this->input->post('link_instalasi', TRUE);
            $data['jadwal']         = date_db_format($this->input->post('jadwal', TRUE));
            $data['jadwal_end']     = date_db_format($this->input->post('jadwal_end', TRUE));
            $data['link_sph']	      = $this->input->post('link_sph', TRUE);
            $this->appendPetugasPostData($data);
            
           
            $this->md_pengujian->update(['id' => $id], $data);

            $pelRows = $this->md_pelanggan->getById($data['id_pelanggan']);
            $namaPel = !empty($pelRows) ? $pelRows[0]->identitas_pelanggan : '';
            $isUpar  = ($oldRow && (int) $oldRow->id_pengujian === 2);
            $this->Md_visilab_personil->notifyAssignedPetugas(
                isset($data['teknisi_id']) ? $data['teknisi_id'] : null,
                isset($data['penguji_id']) ? $data['penguji_id'] : null,
                [
                    'jenis'     => $isUpar ? 'Uji Paparan (UPAR)' : 'Uji Kesesuaian (UKES)',
                    'kode'      => $oldRow ? $oldRow->kode : '',
                    'pelanggan' => $namaPel . (!empty($data['nama_instansi']) ? ' / ' . $data['nama_instansi'] : ''),
                    'alat'      => $data['nama_alat'] . (!empty($data['serial_number']) ? ' (SN: ' . $data['serial_number'] . ')' : ''),
                    'jadwal'    => date('d-m-Y', strtotime($data['jadwal'])) . ' s/d ' . date('d-m-Y', strtotime($data['jadwal_end'])),
                    'link'      => base_url('pengujian/show/detail/' . ($isUpar ? 'upar' : 'ukes') . '/' . $id),
                ],
                $oldRow && isset($oldRow->teknisi_id) ? $oldRow->teknisi_id : null,
                $oldRow && isset($oldRow->penguji_id) ? $oldRow->penguji_id : null
            );

            /** LOG */
            addLog('Visilab', 'Memperbarui data Ukes "' . $data['serial_number'] . '"');
            ajaxReturnDie('success', 'Data Pengujian berhasil diperbarui', 'reload_table');
			
    }

    //UPDATE
    public function ttd_setujui($param1="", $param2="", $param3="")
    {
    	grantAccessFor('all');
        
        if($param1 == "uji"){
          if($param2 == "ttd_penguji" || $param2 == "ttd_ppr"){
                    if (!$this->md_pengujian->hasVerifikasiAwalFields()) {
                        ajaxReturnDie('error', 'Kolom verifikasi awal belum tersedia di database. Jalankan migrasi SQL terlebih dahulu.', FALSE);
                    }
                    $uid = (int) sessPenggunaId();
                    $isPengujiStep = ($param2 === 'ttd_penguji');
                    $allowedId = $isPengujiStep ? self::ID_PENGUJI_BERKUALIFIKASI : self::ID_PPR;
                    if ($uid !== $allowedId && $uid !== 1) {
                        ajaxReturnDie('error', 'Anda tidak memiliki akses untuk tahap verifikasi ini.', FALSE);
                    }

                    $id = (int) $this->input->post('id');
                    $existing = $this->md_pengujian->getBywhereID(['f.id' => $id]);
                    if (empty($existing)) {
                        ajaxReturnDie('error', 'Data pengujian tidak ditemukan.', FALSE);
                    }
                    $row = $existing[0];
                    if (!self::isVerifikasiAwalAktif($row)) {
                        ajaxReturnDie('error', 'Pengajuan ini merupakan surat lama tanpa tahap verifikasi awal.', FALSE);
                    }

                    $data = [$param2 => 1];
                    if ($this->md_pengujian->hasVerifikasiAwalTimestampFields()) {
                        $data[$isPengujiStep ? 'verif_penguji_at' : 'verif_ppr_at'] = date('Y-m-d H:i:s');
                    }
                    // Jika sebelumnya ditolak di tahap awal, kembalikan status ke 1 bila sisi lainnya tidak sedang menolak
                    $otherCol = $isPengujiStep ? 'ttd_ppr' : 'ttd_penguji';
                    $otherVal = isset($row->$otherCol) ? (int) $row->$otherCol : 0;
                    if (in_array((int) $row->status, [11, 12], true) && $otherVal !== 2) {
                        $data['status'] = 1;
                    }
                    $this->md_pengujian->update(['id' => $id], $data);

                    $idPengujian = (int) $row->id_pengujian;
                    $kode        = $row->kode;
                    $surat       = ($idPengujian === 1) ? 'Permintaan Uji Kesesuaian' : 'Permintaan Uji Paparan';
                    $urlNotif    = ($idPengujian === 1)
                        ? "https://office.visiyosindo.id/pengujian/show/detail/ukes/$id"
                        : "https://office.visiyosindo.id/pengujian/show/detail/upar/$id";

                    // Jika Penguji Berkualifikasi & PPR keduanya sudah verifikasi, lanjutkan notif WA ke tahap berikutnya
                    if ($otherVal === 1) {
                        $verifInfo = $this->getVerifikatorAwalInfo();
                        $nextId    = ($idPengujian === 1) ? '75' : '780';
                        $nextName  = ($idPengujian === 1) ? '_Mega Ratu_' : '_Yasinta Sekar Avita Hernawan_';
                        $dataWa = [
                            'id'           => $id,
                            'idPenerima1'  => $nextId,
                            'idPenerima2'  => '',
                            'namaSurat'    => $surat,
                            'urlNotif'     => $urlNotif,
                            'penerima'     => $nextName,
                            'ttd_sebelum1' => 'Penguji Berkualifikasi (' . $verifInfo['penguji_nama'] . ')',
                            'ttd_sebelum2' => 'PPR (' . $verifInfo['ppr_nama'] . ')',
                            'ttd_sebelum3' => '',
                            'ttd_sebelum4' => ''
                        ];
                        $this->notifWaAprovPb(1, 1, $dataWa);
                    }

                    $peranLabel = $isPengujiStep ? 'Penguji Berkualifikasi' : 'PPR';
                    addLog('Visilab', 'Verifikasi Data (' . $peranLabel . ') ' . $surat . ' No : ' . $kode);
                    ajaxReturnDie('success', 'Verifikasi data berhasil disimpan', TRUE);

          }elseif($param2 == "ttd_1"){
                    
                    $id = $this->input->post('id');
                    $data['status'] = 2;
                    $data['ttd_1']  = 1;
                    $this->md_pengujian->update(['id' => $id], $data);

                    $ambilDataPengaju   = $this->md_pengujian->getBywhereID(['f.id' => $id]);
                    $idPengujian		    = $ambilDataPengaju[0]->id_pengujian;
                    $kode		            = $ambilDataPengaju[0]->kode;

                    if($idPengujian==1){
                      $surat  = "Permintaan Uji Kesesuaian";
                      $urlNotif = "https://office.visiyosindo.id/pengujian/show/detail/ukes/$id";
                    }else if($idPengujian==2){
                      $surat  = "Permintaan Uji Paparan";
                      $urlNotif = "https://office.visiyosindo.id/pengujian/show/detail/upar/$id";
                    }

                //send notif wa
                  $dataWa = [
                            'id' 	          => $id,
                            'idPenerima1' 	=> '75',
                            'idPenerima2' 	=> '',
                            'namaSurat' 	  => $surat,
                            'urlNotif' 	    => $urlNotif,
                            'penerima' 	    => '_Mega Ratu_',
                            'ttd_sebelum1' 	=> 'Yasinta Sekar Avita Hernawan',
                            'ttd_sebelum2' 	=> '',
                            'ttd_sebelum3' 	=> ''
                        ];
                    
                    $this->notifWaAprovPb(1, 1, $dataWa);

            addLog('Visilab', 'Persetujuan '.$surat.' No : '.$kode.'');
            ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);

          }elseif($param2 == "ttd_2"){
                  
              
                $id = $this->input->post('id');
                $data['status'] = 3;
                $data['ttd_2']  = 1;
                $this->md_pengujian->update(['id' => $id], $data);

                $ambilDataPengaju   = $this->md_pengujian->getBywhereID(['f.id' => $id]);
                $idPengujian		    = $ambilDataPengaju[0]->id_pengujian;
                $kode		            = $ambilDataPengaju[0]->kode;

                    if($idPengujian==1){
                      $surat  = "Permintaan Uji Kesesuaian";
                      $urlNotif = "https://office.visiyosindo.id/pengujian/show/detail/ukes/$id";
                    }else if($idPengujian==2){
                      $surat  = "Permintaan Uji Paparan";
                      $urlNotif = "https://office.visiyosindo.id/pengujian/show/detail/upar/$id";
                    }

                //send notif wa
                  $dataWa = [
                            'id' 	          => $id,
                            'idPenerima1' 	=> '107',
                            'idPenerima2' 	=> '',
                            'namaSurat' 	  => $surat,
                            'urlNotif' 	    => $urlNotif,
                            'penerima' 	    => '_Dirangga Madali_',
                            'ttd_sebelum1' 	=> ($idPengujian == 1) ? '' : 'Yasinta Sekar Avita Hernawan',
                            'ttd_sebelum2' 	=> 'Mega Ratu',
                            'ttd_sebelum3' 	=> ''
                        ];
                    
                    $this->notifWaAprovPb(1, 1, $dataWa);
                
                /** LOG */
                addLog('Visilab', 'Persetujuan '.$surat.' No : '.$kode.'');
                ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);

            }elseif($param2 == "ttd_3"){
                  
              
                $id = $this->input->post('id');
                $data['status'] = 4;
                $data['ttd_3']  = 1;
                $this->md_pengujian->update(['id' => $id], $data);

                $ambilDataPengaju   = $this->md_pengujian->getBywhereID(['f.id' => $id]);
                $idPengujian		    = $ambilDataPengaju[0]->id_pengujian;
                $kode		            = $ambilDataPengaju[0]->kode;

                    if($idPengujian==1){
                      $surat  = "Permintaan Uji Kesesuaian";
                      $urlNotif = "https://office.visiyosindo.id/pengujian/show/detail/ukes/$id";
                    }else if($idPengujian==2){
                      $surat  = "Permintaan Uji Paparan";
                      $urlNotif = "https://office.visiyosindo.id/pengujian/show/detail/upar/$id";
                    }

                //send notif wa
                  $dataWa = [
                            'id' 	          => $id,
                            'idPenerima1' 	=> '23',
                            'idPenerima2' 	=> '',
                            'namaSurat' 	  => $surat,
                            'urlNotif' 	    => $urlNotif,
                            'penerima' 	    => '_Meilina Safitri_',
                            'ttd_sebelum1' 	=> ($idPengujian == 1) ? '' : 'Yasinta Sekar Avita Hernawan',
                            'ttd_sebelum2' 	=> 'Mega Ratu',
                            'ttd_sebelum3' 	=> 'Dirangga Madali'
                        ];
                    
                    $this->notifWaAprovPb(1, 1, $dataWa);
                
                /** LOG */
                addLog('Visilab', 'Persetujuan '.$surat.' No : '.$kode.'');
                ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);

            }elseif($param2 == "ttd_4"){
                  
              
                $id = $this->input->post('id');
                $data['status'] = 5;
                $data['ttd_4']  = 1;
                $this->md_pengujian->update(['id' => $id], $data);

                $ambilDataPengaju   = $this->md_pengujian->getBywhereID(['f.id' => $id]);
                $idPengujian		    = $ambilDataPengaju[0]->id_pengujian;
                $kode		            = $ambilDataPengaju[0]->kode;

                    if($idPengujian==1){
                      $surat  = "Permintaan Uji Kesesuaian";
                    }else if($idPengujian==2){
                      $surat  = "Permintaan Uji Paparan";
                    }

                //send notif wa
                  $dataWa = [
                            'id' 	          => $id,
                            'idPenerima1' 	=> '',
                            'idPenerima2' 	=> '',
                            'namaSurat' 	  => $surat,
                            'penerima' 	    => '',
                            'ttd_sebelum1' 	=> ($idPengujian == 1) ? '' : 'Yasinta Sekar Avita Hernawan',
                            'ttd_sebelum2' 	=> 'Mega Ratu',
                            'ttd_sebelum3' 	=> 'Dirangga Madali',
                            'ttd_sebelum4' 	=> 'Meilina Safitri'
                        ];
                    
                    $this->notifWaAprovPb(1, 2, $dataWa);



                    //send notif Group wa
                    $dataGroup = [
                      'id' 	          => $id,
                      'idPenerima1' 	=> 'VISILAB',
                      //'idPenerima1' 	=> 'Test Api Wa Group',
                      'idPenerima2' 	=> '',
                      'namaSurat' 	  => $surat,
                      'penerima' 	    => '',
                            'ttd_sebelum1' 	=> ($idPengujian == 1) ? '' : 'Yasinta Sekar Avita Hernawan',
                            'ttd_sebelum2' 	=> 'Mega Ratu',
                            'ttd_sebelum3' 	=> 'Dirangga Madali',
                            'ttd_sebelum4' 	=> 'Meilina Safitri'
                  ];
              
                  $this->notifWaAprovGroup(1, 1, $dataGroup);
                
                /** LOG */
                addLog('Visilab', 'Persetujuan '.$surat.' No : '.$kode.'');
                ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);

            }
          }
    }


    public function ttd_tolak($param1="", $param2="", $param3="")
    {
    	grantAccessFor('all');
        
          if($param1 == "uji"){
            if($param2 == "ttd_penguji" || $param2 == "ttd_ppr"){
                      if (!$this->md_pengujian->hasVerifikasiAwalFields()) {
                          ajaxReturnDie('error', 'Kolom verifikasi awal belum tersedia di database. Jalankan migrasi SQL terlebih dahulu.', FALSE);
                      }
                      $uid = (int) sessPenggunaId();
                      $isPengujiStep = ($param2 === 'ttd_penguji');
                      $allowedId = $isPengujiStep ? self::ID_PENGUJI_BERKUALIFIKASI : self::ID_PPR;
                      if ($uid !== $allowedId && $uid !== 1) {
                          ajaxReturnDie('error', 'Anda tidak memiliki akses untuk tahap verifikasi ini.', FALSE);
                      }

                      $id = (int) $this->input->post('id');
                      $ambilDataPengaju = $this->md_pengujian->getBywhereID(['f.id' => $id]);
                      if (empty($ambilDataPengaju)) {
                          ajaxReturnDie('error', 'Data pengujian tidak ditemukan.', FALSE);
                      }
                      if (!self::isVerifikasiAwalAktif($ambilDataPengaju[0])) {
                          ajaxReturnDie('error', 'Pengajuan ini merupakan surat lama tanpa tahap verifikasi awal.', FALSE);
                      }

                      $data = [
                          'status' => $isPengujiStep ? 11 : 12,
                          $param2  => 2,
                      ];
                      if ($this->md_pengujian->hasVerifikasiAwalTimestampFields()) {
                          $data[$isPengujiStep ? 'verif_penguji_at' : 'verif_ppr_at'] = date('Y-m-d H:i:s');
                      }
                      $this->md_pengujian->update(['id' => $id], $data);

                      $idPengujian      = (int) $ambilDataPengaju[0]->id_pengujian;
                      $kode             = $ambilDataPengaju[0]->kode;
                      $surat            = ($idPengujian === 1) ? 'Permintaan Uji Kesesuaian' : 'Permintaan Uji Paparan';
                      $verifInfo        = $this->getVerifikatorAwalInfo();
                      $namaPenolak      = $isPengujiStep
                          ? $verifInfo['penguji_nama'] . ' (Penguji Berkualifikasi)'
                          : $verifInfo['ppr_nama'] . ' (PPR)';

                      $dataWa = [
                          'namaSurat'   => $surat,
                          'id'          => $id,
                          'idPenolak'   => $allowedId,
                          'namaPenolak' => '*' . $namaPenolak . '*'
                      ];
                      $this->notifWaRejectPb($dataWa);

                      addLog('Visilab', 'Penolakan Verifikasi Data (' . ($isPengujiStep ? 'Penguji Berkualifikasi' : 'PPR') . ') ' . $surat . ' No : ' . $kode);
                      ajaxReturnDie('success', 'Penolakan verifikasi data berhasil disimpan', TRUE);

              }elseif($param2 == "ttd_1"){
                      
                      
                      $id = $this->input->post('id');
                      $data['status'] = 6;
                      $data['ttd_1'] = 2;
                      $this->md_pengujian->update(['id' => $id], $data);

                      $ambilDataPengaju   = $this->md_pengujian->getBywhereID(['f.id' => $id]);
                      $idPengujian		    = $ambilDataPengaju[0]->id_pengujian;
                      $kode		            = $ambilDataPengaju[0]->kode;

                      if($idPengujian==1){
                        $surat  = "Permintaan Uji Kesesuaian";
                      }else if($idPengujian==2){
                        $surat  = "Permintaan Uji Paparan";
                      }

                  //send notif wa
                    $dataWa = [
                        'namaSurat'     => $surat,
                              'id' 	    => $id,
                        'idPenolak'     => 780,
                        'namaPenolak' 	=> '*Yasinta Sekar Avita Hernawan*'
                          ];
                          $this->notifWaRejectPb($dataWa);
                /** LOG */
                addLog('Visilab', 'Penolakan '.$surat.' No : '.$kode.'');
                ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);

              }elseif($param2 == "ttd_2"){

                      $id = $this->input->post('id');
                      $data['status'] = 7;
                      $data['ttd_2'] = 2;
                      $this->md_pengujian->update(['id' => $id], $data);

                      $ambilDataPengaju   = $this->md_pengujian->getBywhereID(['f.id' => $id]);
                      $idPengujian		    = $ambilDataPengaju[0]->id_pengujian;
                      $kode		            = $ambilDataPengaju[0]->kode;

                      if($idPengujian==1){
                        $surat  = "Permintaan Uji Kesesuaian";
                      }else if($idPengujian==2){
                        $surat  = "Permintaan Uji Paparan";
                      }

                  //send notif wa
                    $dataWa = [
                        'namaSurat'     => $surat,
                              'id' 	    => $id,
                        'idPenolak'     => 75,
                        'namaPenolak' 	=> '*Mega ratu*'
                          ];
                          $this->notifWaRejectPb($dataWa);
                  
                  /** LOG */
                  addLog('Visilab', 'Penolakan '.$surat.' No : '.$kode.'');
                  ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);

              }elseif($param2 == "ttd_3"){

                    $id = $this->input->post('id');
                    $data['status'] = 8;
                    $data['ttd_3'] = 2;
                    $this->md_pengujian->update(['id' => $id], $data);

                      $ambilDataPengaju   = $this->md_pengujian->getBywhereID(['f.id' => $id]);
                      $idPengujian		    = $ambilDataPengaju[0]->id_pengujian;
                      $kode		            = $ambilDataPengaju[0]->kode;

                      if($idPengujian==1){
                        $surat  = "Permintaan Uji Kesesuaian";
                      }else if($idPengujian==2){
                        $surat  = "Permintaan Uji Paparan";
                      }


                //send notif wa
                  $dataWa = [
                      'namaSurat'     => $surat,
                            'id' 	    => $id,
                      'idPenolak'     => 107,
                      'namaPenolak' 	=> '*Dirangga Madali*'
                        ];
                        $this->notifWaRejectPb($dataWa);
                
                /** LOG */
                addLog('Visilab', 'Penolakan '.$surat.' No : '.$kode.'');
                ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);

              }elseif($param2 == "ttd_4"){

                    $id = $this->input->post('id');
                    $data['status'] = 9;
                    $data['ttd_4'] = 2;
                    $this->md_pengujian->update(['id' => $id], $data);

                      $ambilDataPengaju   = $this->md_pengujian->getBywhereID(['f.id' => $id]);
                      $idPengujian		    = $ambilDataPengaju[0]->id_pengujian;
                      $kode		            = $ambilDataPengaju[0]->kode;

                      if($idPengujian==1){
                        $surat  = "Permintaan Uji Kesesuaian";
                      }else if($idPengujian==2){
                        $surat  = "Permintaan Uji Paparan";
                      }


                //send notif wa
                  $dataWa = [
                      'namaSurat'     => $surat,
                            'id' 	    => $id,
                      'idPenolak'     => 23,
                      'namaPenolak' 	=> '*Meilina Safitri*'
                        ];
                        $this->notifWaRejectPb($dataWa);
                
                /** LOG */
                addLog('Visilab', 'Penolakan '.$surat.' No : '.$kode.'');
                ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);

              }

          }


    }


        


   

    public function updateSetujuUji()
    {
            grantAccessFor('all');
            $id = decrypt($this->input->post('id'));
            $data['link_lhu']               = $this->input->post('link_lhu', TRUE);
            $data['link_sertifikat']        = $this->input->post('link_sertifikat', TRUE);
            $data['status']        	        = 10;
            
            $this->md_pengujian->update(['id' => $id], $data);

            $ambilDataPengaju   = $this->md_pengujian->getBywhereID(['f.id' => $id]);
            $idPengujian		    = $ambilDataPengaju[0]->id_pengujian;
            $kode		            = $ambilDataPengaju[0]->kode;

            if($idPengujian==1){
              $surat  = "Permintaan Uji Kesesuaian";
            }else if($idPengujian==2){
              $surat  = "Permintaan Uji Paparan";
            }

                  //send notif wa
                  $dataWa = [
                            'id' 	          => $id,
                            'idPenerima1' 	=> '737',
                            'idPenerima2' 	=> '',
                            'namaSurat' 	  => $surat,
                            'penerima' 	    => '_Grup Visilab_',
                            'ttd_sebelum1' 	=> 'Head of Technician, Media Technology, and Sec',
                            'ttd_sebelum2' 	=> 'Regulatory',
                            'ttd_sebelum3' 	=> 'Senior Accounting and Finance',
                            'ttd_sebelum3' 	=> 'Director of Corporate Planning and Business Management'
                        ];
                    
                    $this->notifWaAprovPb(1, 1, $dataWa);

            /** LOG */
                addLog('Submit Sertifikat', ''.$surat.' No : '.$kode.'');
                ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
			
    }



    private function appendPetugasPostData(&$data)
    {
        if (!$this->md_pengujian->hasPetugasFields()) {
            return;
        }
        $teknisi = $this->input->post('teknisi_id', TRUE);
        $penguji = $this->input->post('penguji_id', TRUE);
        $data['teknisi_id'] = $teknisi ? (int) $teknisi : null;
        $data['penguji_id'] = $penguji ? (int) $penguji : null;
    }

    private function formatPetugasCell($row)
    {
        $teknisi = !empty($row->teknisi_nama) ? htmlspecialchars($row->teknisi_nama) : '-';
        $penguji = !empty($row->penguji_nama) ? htmlspecialchars($row->penguji_nama) : '-';
        return '<small><b>Teknisi:</b> ' . $teknisi . '<br><b>Penguji:</b> ' . $penguji . '</small>';
    }

    private function getVerifikatorAwalInfo()
    {
        $pengujiRows = $this->md_pengguna->getById(self::ID_PENGUJI_BERKUALIFIKASI);
        $pprRows     = $this->md_pengguna->getById(self::ID_PPR);
        return [
            'penguji_id'   => self::ID_PENGUJI_BERKUALIFIKASI,
            'penguji_nama' => !empty($pengujiRows[0]->nama) ? $pengujiRows[0]->nama : 'Anggi',
            'ppr_id'       => self::ID_PPR,
            'ppr_nama'     => !empty($pprRows[0]->nama) ? $pprRows[0]->nama : 'Rizki Sabtu',
        ];
    }

    private function notifWaVerifikasiAwal($id, $idPengujian, $kode, $perihal)
    {
        $ambilDataPengaju = $this->md_pengguna->getById(sessPenggunaId());
        $namaPengaju      = !empty($ambilDataPengaju[0]->nama) ? $ambilDataPengaju[0]->nama : '';
        $isUkes           = ((int) $idPengujian === 1);
        $namaSurat        = $isUkes ? 'Permintaan Uji Kesesuaian' : 'Permintaan Uji Paparan';
        $urlNotif         = 'https://office.visiyosindo.id/pengujian/show/detail/' . ($isUkes ? 'ukes/' : 'upar/') . $id;

        $targets = [
            ['id' => self::ID_PENGUJI_BERKUALIFIKASI, 'role' => 'Penguji Berkualifikasi'],
            ['id' => self::ID_PPR,                    'role' => 'PPR'],
        ];

        error_reporting(E_ALL & ~E_NOTICE);
        ini_set('display_errors', 0);

        foreach ($targets as $t) {
            $dataPenerima = $this->md_pengguna->getById($t['id']);
            if (empty($dataPenerima[0]->no_hp)) {
                continue;
            }
            $dataWa = [
                'namaSurat'    => $namaSurat . ' (Verifikasi Data ' . $t['role'] . ')',
                'noPenerima'   => $dataPenerima[0]->no_hp,
                'idPenerima'   => $t['id'],
                'urlNotif'     => $urlNotif,
                'kodeSurat'    => $kode,
                'namaPengaju'  => urlencode($namaPengaju),
                'perihal'      => urlencode($perihal),
                'namaPenerima' => urlencode('_' . $dataPenerima[0]->nama . '_'),
            ];
            waSuratOpen($dataWa);
        }
    }

    public static function isVerifikasiAwalAktif($row)
    {
        if (!$row) {
            return false;
        }
        $hasPenguji = property_exists($row, 'ttd_penguji') && $row->ttd_penguji !== null && $row->ttd_penguji !== '';
        $hasPpr     = property_exists($row, 'ttd_ppr') && $row->ttd_ppr !== null && $row->ttd_ppr !== '';
        return $hasPenguji || $hasPpr;
    }

    public static function formatStatusBadge($row)
    {
        $status = (string) ($row->status ?? '');
        if ($status === '1') {
            if (!self::isVerifikasiAwalAktif($row)) {
                return '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
            }
            $vPenguji = isset($row->ttd_penguji) ? (int) $row->ttd_penguji : 0;
            $vPpr     = isset($row->ttd_ppr) ? (int) $row->ttd_ppr : 0;
            if ($vPenguji === 2) {
                return '<span class="badge badge-ecommerce badge-danger">Ditolak Penguji Berkualifikasi</span>';
            }
            if ($vPpr === 2) {
                return '<span class="badge badge-ecommerce badge-danger">Ditolak PPR</span>';
            }
            if ($vPenguji === 1 && $vPpr === 1) {
                return '<span class="badge badge-ecommerce badge-primary">Terverifikasi Penguji &amp; PPR</span>';
            }
            if ($vPenguji === 1) {
                return '<span class="badge badge-ecommerce badge-warning">Verif Penguji &#10003; | Menunggu PPR</span>';
            }
            if ($vPpr === 1) {
                return '<span class="badge badge-ecommerce badge-warning">Verif PPR &#10003; | Menunggu Penguji</span>';
            }
            return '<span class="badge badge-ecommerce badge-success">Menunggu Verif Penguji &amp; PPR</span>';
        }
        if ($status === '2') {
            return '<span class="badge badge-ecommerce badge-info">Disetujui Oleh Staff Teknis</span>';
        }
        if ($status === '3') {
            return '<span class="badge badge-ecommerce badge-info">Disetujui Oleh Manager Puncak</span>';
        }
        if ($status === '4') {
            return '<span class="badge badge-ecommerce badge-info">Disetujui Oleh Senior Accounting and Finance</span>';
        }
        if ($status === '5') {
            return '<span class="badge badge-ecommerce badge-info">Disetujui Oleh Director of Corporate Planning and Business Management</span>';
        }
        if ($status === '10') {
            return '<span class="badge badge-ecommerce badge-info">Sertifikat Sudah Disubmit</span>';
        }
        if ($status === '11') {
            return '<span class="badge badge-ecommerce badge-danger">Ditolak Penguji Berkualifikasi</span>';
        }
        if ($status === '12') {
            return '<span class="badge badge-ecommerce badge-danger">Ditolak PPR</span>';
        }
        return '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
    }

    public function pagination($param = "", $param2 = "")
    {
        grantAccessFor('all');
        if ($param == 'ukes') {
            $dt     = $this->md_pengujian->getAllUkes();
            $start = $this->input->post('start');
            $data  = array();
            foreach ($dt['data'] as $row) {
              $stat_surat = self::formatStatusBadge($row);

            $kode	= '<a href="pengujian/show/detail/ukes/'.$row->idGc.'">'.$row->kode.'</a>';
            $id       	= encrypt($row->idGc);
            $li_btn   	= '
                <div class="btn-group" role="group" aria-label="First group">
                   <button type="button" class="btn btn-sm btn-primary btn-edit" data-id="' . $id . '"><i class="bx bx-pencil"></i></button>
                   <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="'. $id .'" data-object="pengujian/delete/'. $id .'"><i class="bx bx-trash"></i></button>
                </div>';
              
              $th = array();
              $th[] = ++$start;
              $th[] = $kode;
              $th[] = $row->identitas_pelanggan;
              $th[] = $row->jenis_uji;
              $th[] = $row->jenis_alat;
              $th[] = $row->nama_alat;
              $th[] = $row->serial_number;
              $th[] = $row->pengaju;
              $th[] = $this->formatPetugasCell($row);
              $th[] = $stat_surat;
              $th[] = $li_btn;
              $data[] = $th;
            }
            $dt['data'] = $data;
            echo json_encode($dt);
            die;					
        
      }else if ($param == 'upar') {
            $dt     = $this->md_pengujian->getAllUpar();
            $start = $this->input->post('start');
            $data  = array();
            foreach ($dt['data'] as $row) {
              $stat_surat = self::formatStatusBadge($row);

            $kode	= '<a href="pengujian/show/detail/upar/'.$row->idGc.'">'.$row->kode.'</a>';
            $id       	= encrypt($row->idGc);
            $li_btn   	= '
                <div class="btn-group" role="group" aria-label="First group">
                   <button type="button" class="btn btn-sm btn-primary btn-edit" data-id="' . $id . '"><i class="bx bx-pencil"></i></button>
                   <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="'. $id .'" data-object="pengujian/delete/'. $id .'"><i class="bx bx-trash"></i></button>
                </div>';
              
              $th = array();
              $th[] = ++$start;
              $th[] = $kode;
              $th[] = $row->identitas_pelanggan;
              $th[] = $row->jenis_uji;
              $th[] = $row->jenis_alat;
              $th[] = $row->nama_alat;
              $th[] = $row->serial_number;
              $th[] = $row->pengaju;
              $th[] = $this->formatPetugasCell($row);
              $th[] = $stat_surat;
              $th[] = $li_btn;
              $data[] = $th;
            }
            $dt['data'] = $data;
            echo json_encode($dt);
            die;					
        
      }


    }


    //-------------------------------------------------------------------------------------------------------------------------------------------------------------------
    // Notif Wa -------------------------------------------------------------------------------------------------------------------------------------------------------
    //-------------------------------------------------------------------------------------------------------------------------------------------------------------------    
    public function notifWaAddSurat($ulang, $detail){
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
                'namaSurat' 	=> $detail['namaSurat'],
                'noPenerima' 	=> $nope,
                'kodeSurat' 	=> $detail['kode'],
                'namaPengaju' => urlencode($namaPengaju),
                'perihal' 		=> urlencode($detail['perihal']),
                'namaPenerima' 	=> urlencode($detail['penerima'])
                ];
                waSuratOpen($dataWa);
        }
    }


     public function notifWaAprovPb($ulang, $param, $detail){
      //ambil data pengaju
      $ambilDataPengaju   = $this->md_pengujian->getBywhereID(['f.id' => $detail['id']]);
      $namaPengaju		    = $ambilDataPengaju[0]->pengaju;
      $kode               = $ambilDataPengaju[0]->kode;
      $perihal            = $ambilDataPengaju[0]->identitas_pelanggan;
      $idpengaju          = $ambilDataPengaju[0]->idPengaju;
      
      //if($idpengaju == 1){
      //    $idpengaju == 63;
      //}
      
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
              'namaSurat' 	  => $detail['namaSurat'],
              'urlNotif' 	    => $detail['urlNotif'],
              'noPenerima'  	=> $nope,
              'kodeSurat' 	  => $kode,
              'namaPengaju' 	=> urlencode($namaPengaju),
              'namaPenerima' 	=> urlencode($detail['penerima']),
              'perihal' 		  => urlencode($perihal),
              'ttd_sebelum1' 	=> urlencode($detail['ttd_sebelum1']),
              'ttd_sebelum2' 	=> urlencode($detail['ttd_sebelum2']),
              'ttd_sebelum3' 	=> urlencode($detail['ttd_sebelum3']),
              'ttd_sebelum4' 	=> urlencode($detail['ttd_sebelum4'])
          ];
          
          if($param == '1'){
            waSuratAprovOnProgVisilab($dataWa);
          }else if($param == '2'){
              waSuratAprovAll($dataWa);
          }
      }
    }


    public function notifWaRejectPb($detail){
      //ambil data pengaju
      $ambilDataPengaju   = $this->md_pengujian->getBywhereID(['f.id' => $detail['id']]);
      $namaPengaju		    = $ambilDataPengaju[0]->pengaju;
      $kode               = $ambilDataPengaju[0]->kode;
      $perihal            = $ambilDataPengaju[0]->identitas_pelanggan;
      $idpengaju          = $ambilDataPengaju[0]->idPengaju;
      
      //if($idpengaju == 1){
      //   $idpengaju == 63;
      //}
      
      //ambil nomor
      $dataPenerima 	    = $this->md_pengguna->getById($idpengaju);
      $nope               = $dataPenerima[0]->no_hp;
      $dataPenolak 	      = $this->md_pengguna->getById($detail['idPenolak']);
      $nopePenolak        = $dataPenolak[0]->no_hp;
                  
      //send notif wa
      $dataWa = [
          'namaSurat' 	  => $detail['namaSurat'],
          'noPenerima' 	  => $nope,
          'kodeSurat' 	  => $kode,
          'namaPengaju'   => urlencode($namaPengaju),
          'perihal' 		  => urlencode($perihal),
          'namaPenolak'   => urlencode($detail['namaPenolak']),
          'noPenolak' 	  => $nopePenolak
      ];
      waSuratReject($dataWa);
    }

    public function notifWaVisilabGroup($ulang, $detail){
      //ambil data pengaju
      $ambilDataPengaju 	= $this->md_pengguna->getById(sessPenggunaId());
      $namaPengaju		    = $ambilDataPengaju[0]->nama;
      
        for($i=1; $i<=$ulang; $i++){
            if($i == 1){
                $idpenerima = $detail['idPenerima1'];
            }else if($i == 2){
                $idpenerima = $detail['idPenerima2'];
            }else if($i == 3){
                $idpenerima = $detail['idPenerima3'];
            }
            
            
            //abaikan error
          error_reporting(E_ALL & ~E_NOTICE);
          ini_set('display_errors', 0);
          //
            $dataWa = [
              'namaSurat'   	=> $detail['namaSurat'],
              'noPenerima'  	=> $idpenerima,
              'namaPengaju' 	=> urlencode($namaPengaju),
              'perihal' 	    => urlencode($detail['perihal']),
              'kode' 	        => $detail['kode'],
              'namaPenerima' 	=> urlencode($detail['penerima'])
                ];
                waPermintaanVisilabGroup($dataWa);
        }
      }


      public function notifWaAprovGroup($ulang, $param, $detail){
      //ambil data pengaju
      $ambilDataPengaju   = $this->md_pengujian->getBywhereID(['f.id' => $detail['id']]);
      $namaPengaju		    = $ambilDataPengaju[0]->pengaju;
      $kode               = $ambilDataPengaju[0]->kode;
      $perihal            = $ambilDataPengaju[0]->identitas_pelanggan;
      $idpengaju          = $ambilDataPengaju[0]->idPengaju;
      
      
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
            
          $dataPenerima 	= $this->md_pengguna->getById($idpengaju);
          $nope           = $dataPenerima[0]->no_hp;
          $nmPengaju      = $dataPenerima[0]->nama;
          $dataWa = [
              'namaSurat' 	  => $detail['namaSurat'],
              'noPenerima'  	=> $idpenerima,
              'kode' 	      => $kode,
              'namaPengaju' 	=> urlencode($namaPengaju),
              'perihal'   	  => urlencode($perihal),
              'namaPenerima' 	=> urlencode($detail['penerima']),
              'ttd_sebelum1' 	=> urlencode($detail['ttd_sebelum1']),
              'ttd_sebelum2' 	=> urlencode($detail['ttd_sebelum2']),
              'ttd_sebelum3' 	=> urlencode($detail['ttd_sebelum3']),
              'ttd_sebelum4' 	=> urlencode($detail['ttd_sebelum4'])
          ];
          
          if($param == '1'){
            waVisilabAprovAllGroup($dataWa);
          }else if($param == '2'){
            waPoAprovAll($dataWa);
          }
      }
    }



    public function print_page($param1="", $param2="")
    {
        grantAccessFor('all');

        if($param1 == 'ukes'){

            $gc							= $this->md_pengujian->getBywhereID(['f.id' => $param2]);
            
            $dt = [
              'title_pdf'      => 'ukes',
              'object'         => $param1,
              'data_ukes'      => $gc,
              'verif_awal'     => $this->getVerifikatorAwalInfo(),
              'use_verif_awal' => !empty($gc) && self::isVerifikasiAwalAktif($gc[0])
            ];
            
            //load mpdf dan membuat page size 
            $mpdf = new Mpdf(['format' => 'A4']);

           // $mpdf->SetMargins(0, 0, 0, true);

            //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
	          $mpdf->AddPage('P', '', '', '', '', '5', '5', '4', '1');
              
            // filename dari pdf ketika didownload
            $file_pdf = 'Permintaan Uji Kesesuaian  '.$gc[0]->identitas_pelanggan;
            
            // page html yang akan di jadikan ke pdf
            if ($gc[0]->idGc <= 44) {
                $html = $this->load->view('pages/v_print/print_ukes_1', $dt, true);
            } else {
                $html = $this->load->view('pages/v_print/print_ukes', $dt, true); 
            }
            //$html = $this->load->view('pages/v_print/print_ukes', $dt, true);
            
            $mpdf->WriteHTML($html);
            $mpdf->Output($file_pdf . '.pdf', 'I');

        }else if($param1 == 'upar'){

            $gc							= $this->md_pengujian->getBywhereID(['f.id' => $param2]);
            
            $dt = [
              'title_pdf'      => 'upar',
              'object'         => $param1,
              'data_ukes'      => $gc,
              'verif_awal'     => $this->getVerifikatorAwalInfo(),
              'use_verif_awal' => !empty($gc) && self::isVerifikasiAwalAktif($gc[0])
            ];
            
            //load mpdf dan membuat page size 
            $mpdf = new Mpdf(['format' => 'A4']);

           // $mpdf->SetMargins(0, 0, 0, true);

            //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
	          $mpdf->AddPage('P', '', '', '', '', '5', '5', '4', '1');
              
            // filename dari pdf ketika didownload
            $file_pdf = 'Permintaan Uji Paparan  '.$gc[0]->identitas_pelanggan;
            
            // page html yang akan di jadikan ke pdf
            if ($gc[0]->idGc <= 45) {
                $html = $this->load->view('pages/v_print/print_upar_1', $dt, true);
            } else {
                $html = $this->load->view('pages/v_print/print_upar', $dt, true); 
            }
            //$html = $this->load->view('pages/v_print/print_upar', $dt, true);
            
            $mpdf->WriteHTML($html);
            $mpdf->Output($file_pdf . '.pdf', 'I');

        }


                  
    }



    



}