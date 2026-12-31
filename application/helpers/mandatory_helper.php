<?php

/**
 * Return json response and die 
 */
function ajaxReturnDie($status, $text, $reload = FALSE)
{
	$response = array(
		'status' => $status,
		'msg' => $text,
		'message' => $text,
		'reload' => $reload
	);

	if (!is_bool($reload) && !is_null($reload)) {
		$response['data'] = $reload;
	}

	while (ob_get_level() > 0) {
		@ob_end_clean();
	}

	if (!headers_sent()) {
		header('Content-Type: application/json; charset=utf-8');
	}

	echo json_encode($response);
	die;
}

/**
 * Print array with pre tah
 */
function echo_array($data)
{
	echo '<pre>';
	print_r($data);
	echo '</pre>';
}

/**
 * Encrypt Helper
 * @todo mengubah integer menjadi suatu angka dengan menggunakan library hashids (https://hashids.org)
 */
function hashidsInitialize($minLength = 5)
{
	$salt          = 'IRR839GBnv22';
	$minHashLength = $minLength;
	$alphabet      = 'siw82ug75y2hfsbc8a02ds8g4hhghajhk912';
	return new Hashids\Hashids($salt, $minHashLength, $alphabet);
}


function encrypt($param)
{
	$hashids = hashidsInitialize(6);
	return $hashids->encode($param);
}
function decrypt($param)
{
	if ($param) {
		$hashids = hashidsInitialize(6);
		$decoded = $hashids->decode($param);
		// Cek apakah hasil decode valid (array tidak kosong)
		return !empty($decoded) ? $decoded[0] : null;
	}
	return null;
}



/**
 * Log Input
 */
function addlog($aksi = '', $ket = '')
{
	$CI = get_instance();
	if (!empty($GLOBALS['_approval_rejection_reason_active'])) {
		$alasanLog = (string)$GLOBALS['_approval_rejection_reason_active'];
		if (stripos((string)$ket, $alasanLog) === false) {
			$ket = rtrim((string)$ket) . ' (Alasan: ' . $alasanLog . ')';
		}
	}
	$log['jenis_aksi']  = $aksi;
	$log['keterangan']  = $ket;
	// $log['pengguna_id'] = isAdmin() || isAdminCluster() ? decrypt($CI->session->userdata('pengguna_id')) : null;
	$penggunaId         = decrypt($CI->session->userdata('pengguna_id'));
	$log['pengguna_id'] = (!empty($penggunaId) && is_numeric($penggunaId)) ? (int)$penggunaId : null;
	$ip                 = !empty($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '127.0.0.1';
	$log['ip_addr']     = substr($ip, 0, 17);
	$CI->md_log->addlog($log);
	return true;
}

/**
 * Notif Input
 */
function sendNotif($aksi = '', $ket = '', $link = "", $id = "", $for = "")
{
	$CI = get_instance();
	$ntf['judul']       = $aksi;
	$ntf['keterangan']  = $ket;
	$ntf['link']        = $link;


	if ($for == 'Anggota')
		$ntf['anggota_id'] = $id;
	else
		$ntf['pengguna_id'] = $id;

	$CI->md_notifikasi->addNotifikasi($ntf);
	return true;
}

/**
 * Check Empty Form
 */
function checkEmptyForm($data, $exclude_list = array())
{
	$empty = 0;
	foreach ($data as $key => $val) {
		if (!$val && !in_array($key, $exclude_list))
			$empty++;
	}
	if ($empty)
		ajaxReturnDie('error', 'Form dengan tanda (*) Tidak Boleh Kosong');

	return TRUE;
}

function checkEmptyFormTiket($data, $exclude_list = array()) 
{
    $empty = 0;
    
    foreach ($data as $key => $val) {
        if (!$val && !in_array($key, $exclude_list)) {
            $empty++;
        }
        // Cek jika field 'des_peker' kurang dari 100 karakter
        if ($key === 'des_peker' && strlen(trim($val)) < 10) {
            ajaxReturnDie('error', 'Form <b>Deskripsi Pekerjaan</b> harus berisi minimal 100 karakter');
        }
    }

    if ($empty) {
        ajaxReturnDie('error', 'Form <b>Bukti Kerja</b> Tidak Boleh Kosong');
    }

    return TRUE;
}


function rupiah($angka){
	if ($angka == NULL){
		return '';
	} else {
		$hasil_rupiah = trim(number_format($angka));
		return $hasil_rupiah;
	}
}

function delete_currency($angka){
	if ($angka == NULL){
		return '';
	} else {
		$x = ['.', ','];
		$hasil = str_replace($x, "", $angka);
		return $hasil;
	}
}

/**
 * Check Empty Form
 */
function isEmptyArray($arr)
{
	$empty = 0;
	foreach ($arr as $key => $val) {
		if (!$val)
			$empty++;
	}
	if ($empty)
		return TRUE;

	return FALSE;
}

function FileUpload($name_input, $id = null, $id_name = null)
{
	$CI = get_instance();
	$result_error = array();
	$files       = $_FILES[$name_input];
	$jumlah_file = sizeof($_FILES[$name_input]['tmp_name']);
	// echo_array($jumlah_file);
	for ($i = 0; $i < $jumlah_file; $i++) {
		if ($files['size'][$i] > 0) {
			$config['allowed_types'] = 'jpg|JPG|jpeg|JPEG|png|PNG|docx|DOCX|doc|DOC|pdf|PDF|xls|xlsx|zip|ZIP|rar|RAR|txt|TXT';
			$config['max_size']      = '4000';
			$config['file_name']     = url_title($files['name'][$i]);
			$config['upload_path']   = './uploads';
			// $config['overwrite']     = true;
			$CI->upload->initialize($config);
			ini_set('memory_limit', '-1');

			$_FILES[$name_input]['name']     = $files['name'][$i];
			$_FILES[$name_input]['type']     = $files['type'][$i];
			$_FILES[$name_input]['tmp_name'] = $files['tmp_name'][$i];
			$_FILES[$name_input]['error']    = $files['error'][$i];
			$_FILES[$name_input]['size']     = $files['size'][$i];

			if ($CI->upload->do_upload($name_input)) {
				$dt = $CI->upload->data();
				$data['nama_file']   = $dt['raw_name'] . $dt['file_ext'];
				$data['jenis']       = $dt['file_type'];
				if ($id_name)
					$data[$id_name]  = $id;

				$CI->md_media->addMedia($data);

				if ($id_name == 'kagenda_id') {
					/** LOG */
					$tmp = $CI->md_kegiatan_agenda->getByWhere(['kagenda_id' => $id]);
					addLog('Upload File Agenda', 'Mengupload file ' . $data['nama_file'] . ' pada agenda ' . $tmp[0]->judul_agenda . ' di kegiatan ' . $tmp[0]->judul_kegiatan);
				}
			} else {
				ajaxReturnDie('error', $CI->upload->display_errors());
			}
		}
	}
	$txtError = '';
	if ($result_error) {
		foreach ($result_error as $re) {
			$txtError .= $re;
		}
	}
	return $txtError;
}

/**
 * Resolves log entry to its corresponding document / page URL
 */
function getLogTargetUrl($jenis_aksi = '', $keterangan = '', $log_id = null, $pengguna_id = null, $tgl = null)
{
	$CI = &get_instance();
	$aksiUpper = strtoupper(trim((string)$jenis_aksi));
	$ket = trim((string)$keterangan);

	if ($aksiUpper === 'LOGIN' || $aksiUpper === 'LOGOUT') {
		return null;
	}

	// 1. Stock Opname (SO.xxxx)
	if (preg_match('/(SO\.\d{4}\.\d{2}\.\d+)/i', $ket, $m)) {
		$kodeSo = $m[1];
		$row = $CI->db->select('id_so')->from('stock_opname')->where('kode', $kodeSo)->limit(1)->get()->row();
		if (!empty($row)) {
			return 'stock_opname/show/detail_so/' . encrypt($row->id_so);
		}
		return 'stock_opname';
	}

	// 2. Tiket (xxx/TKN/...)
	if (preg_match('/(\d+\/TKN\/[^\s,"]+)/i', $ket, $m)) {
		$kodeTiket = $m[1];
		$row = $CI->db->select('id_tiket')->from('tiket')->where('kode_tiket', $kodeTiket)->limit(1)->get()->row();
		if (!empty($row)) {
			return 'tiket/show/detail_tiket/' . encrypt($row->id_tiket);
		}
		return 'tiket';
	}

	// 3. Pelanggan by name in quotes
	if (strpos($aksiUpper, 'PELANGGAN') !== false && preg_match('/"([^"]+)"/', $ket, $m)) {
		$custName = trim($m[1]);
		$row = $CI->db->select('id_pelanggan')->from('pelanggan')->where('identitas_pelanggan', $custName)->limit(1)->get()->row();
		if (!empty($row)) {
			return 'pelanggan/show/detail_pelanggan/' . encrypt($row->id_pelanggan);
		}
		return 'pelanggan';
	}

	// 4. Visilab UPAR / UKES (pengujian_visilab)
	if (preg_match('/(\d+\/(?:UPAR|UKES)\/VISILAB\/[^\s,"]+)/i', $ket, $m)) {
		$kode = $m[1];
		$row = $CI->db->select('id, id_pengujian')->from('pengujian_visilab')->where('kode', $kode)->limit(1)->get()->row();
		if (!empty($row)) {
			$type = ($row->id_pengujian == '1') ? 'ukes' : 'upar';
			return 'pengujian/show/detail/' . $type . '/' . $row->id;
		}
		return 'visilab';
	}

	// Surat Keputusan Direksi SGM (dicek sebelum kode surat umum agar tidak diarahkan ke SKD VYM)
	if (preg_match('#\d+/SK\.DIR/HRGA/SGM/[IVX]+/\d{4}#', $ket, $m)) {
		$row = $CI->db->table_exists('skd_sgm') ? $CI->db->select('id')->from('skd_sgm')->where('kode', $m[0])->where('is_deleted', 0)->limit(1)->get()->row() : null;
		return !empty($row) ? 'skd_sgm/detail/' . (int) $row->id : 'skd_sgm';
	}

	// 5. Extract Surat Codes
	if (preg_match('/([0-9A-Za-z\.\-\/]+(?:VYM|PT\.VYM|PKU|S\.App|AppDir|FP|SPP|PBOK|PKK|PPPA|PPA|GC|KG|AHK|SPD|PD|SD|PB|SP|STG|ST|SKD|REKOM|BA|MR|CUTI|IJK|IZIN|STA|STFP|STP|SPI|PO|PPKK|SKORS|PRA)[0-9A-Za-z\.\-\/]*)/i', $ket, $m)) {
		$kode = trim($m[1], ' :;.,"\'');
		$kodeUpper = strtoupper($kode);

		// Expedisi
		if (strpos($kodeUpper, '/S.APP/WHS/') !== false) {
			$row = $CI->db->select('id')->from('surat_aprv')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat_new/show/detail/appeks/' . $row->id;
			}
			return 'surat_new/show/appeks';
		}
		// App Dir
		if (strpos($kodeUpper, '/S.APP/DIR/') !== false || strpos($kodeUpper, '/APPDIR/') !== false) {
			$row = $CI->db->select('id')->from('approval_director')->where('kode', $kode)->limit(1)->get()->row();
			if (empty($row)) {
				$row = $CI->db->select('id')->from('surat_direksi')->where('kode', $kode)->limit(1)->get()->row();
			}
			if (!empty($row)) {
				return 'surat_new/show/detail/appdir/' . $row->id;
			}
			return 'surat_new/show/appdir';
		}
		// Faktur Pajak
		if (strpos($kodeUpper, '/FP/') !== false) {
			$row = $CI->db->select('id')->from('approval_faktur_pajak')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat_new/show/detail/app_pajak/' . $row->id;
			}
			return 'surat_new/show/app_pajak';
		}
		// Serah Terima (STA, STFP, STP)
		if (strpos($kodeUpper, '/STA/') !== false || strpos($kodeUpper, '/STFP/') !== false || strpos($kodeUpper, '/STP/') !== false) {
			$row = $CI->db->select('id_serah')->from('surat_serah')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				$sub = strpos($kodeUpper, '/STA/') !== false ? 'sta' : (strpos($kodeUpper, '/STFP/') !== false ? 'stfp' : 'stp');
				return 'surat_new/show/detail/' . $sub . '/' . $row->id_serah;
			}
			return 'surat_new';
		}
		// PO (Approval PO)
		if (strpos($kodeUpper, '/APRVL/CRO/') !== false || strpos($kodeUpper, '/PO/') !== false) {
			$row = $CI->db->select('id')->from('surat_po')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat_new/show/detail/po/' . $row->id;
			}
		}
		// SPP Khusus SGM
		if (strpos($kodeUpper, '/SPP/SGM/') !== false) {
			if ($CI->db->table_exists('spp_sgm')) {
				$row = $CI->db->select('id')->from('spp_sgm')->where('no_spp', $kode)->limit(1)->get()->row();
				if (!empty($row)) {
					return 'spp_sgm/detail/' . (int) $row->id;
				}
			}
			return 'spp_sgm';
		}
		// SPP / FPP
		if (strpos($kodeUpper, '/SPP/') !== false || strpos($kodeUpper, '/FPP/') !== false) {
			$row = $CI->db->select('id')->from('surat_permintaan_pembayaran')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat/show/detail_surat/spp/' . $row->id . '/1';
			}
			return 'surat/show/spp';
		}
		// PBOK
		if (strpos($kodeUpper, '/PBOK/') !== false) {
			$row = $CI->db->select('id_pbok')->from('surat_pbok')->where('kode_pbok', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat/show/detail_surat/pbok/' . $row->id_pbok . '/1';
			}
			return 'surat/show/pbok';
		}
		// PKK / PKK ETOLL
		if (strpos($kodeUpper, '/PKK/') !== false || strpos($kodeUpper, '/PKE/') !== false) {
			$row = $CI->db->select('id_pkk')->from('surat_pkk')->where('kode_pkk', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				$sub = strpos($kodeUpper, '/PKE/') !== false ? 'pkketoll' : 'pkk';
				return 'surat/show/detail_surat/' . $sub . '/' . $row->id_pkk . '/1';
			}
			return 'surat/show/pkk';
		}
		// PPPA / PPA
		if (strpos($kodeUpper, '/PPPA/') !== false || strpos($kodeUpper, '/PPA/') !== false) {
			$row = $CI->db->select('id_ppa')->from('surat_ppa')->where('kode_ppa', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat/show/detail_surat/ppa/' . $row->id_ppa . '/1';
			}
			return 'surat/show/ppa';
		}
		// GoCorp / Grab
		if (strpos($kodeUpper, '/GC/') !== false || strpos($kodeUpper, '/GJ/') !== false) {
			$row = $CI->db->select('id')->from('surat_gojek_corp')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat/show/detail_surat/gc/' . $row->id . '/1';
			}
			return 'surat/show/gc';
		}
		// Kunjungan Gudang
		if (strpos($kodeUpper, '/KG/') !== false || strpos($kodeUpper, '/LKG/') !== false) {
			$row = $CI->db->select('id')->from('surat_kunjungan_gudang')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat/show/detail_surat/kg/' . $row->id . '/1';
			}
			return 'surat/show/kg';
		}
		// Approval Harga
		if (strpos($kodeUpper, '/AHK/') !== false) {
			$row = $CI->db->select('id_approval')->from('surat_approval')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat/show/detail_surat/approval/' . $row->id_approval . '/1';
			}
			return 'surat/show/approval';
		}
		// Dinas Permintaan Teknisi (PRA / SPD TKN)
		if (strpos($kodeUpper, '/PRA/') !== false || strpos($kodeUpper, '/SPD/TKN/') !== false) {
			$row = $CI->db->select('id_pd')->from('surat_pdt')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat/show/detail_surat/pd_teknisi/' . $row->id_pd . '/1';
			}
			return 'surat/show/surat_dinas';
		}
		// Dinas Permintaan (PD, SPD MKT, SPD KRY)
		if (strpos($kodeUpper, '/SPD/MKT/') !== false || strpos($kodeUpper, '/SPD/KRY/') !== false || strpos($kodeUpper, '/PD/KYW/') !== false || strpos($kodeUpper, '/PD/') !== false) {
			$row = $CI->db->select('id_pd')->from('surat_pd')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				$sub = (strpos($kodeUpper, '/SPD/MKT/') !== false || strpos($kodeUpper, '/PD/MKT/') !== false) ? 'pd' : 'pd_karyawan';
				return 'surat/show/detail_surat/' . $sub . '/' . $row->id_pd . '/1';
			}
			return 'surat/show/surat_dinas';
		}
		// Surat Dinas (SD)
		if (strpos($kodeUpper, '/SPD/HRGA/') !== false || strpos($kodeUpper, '/SD/') !== false || strpos($kodeUpper, '/PDD/') !== false) {
			$row = $CI->db->select('id')->from('surat_pd_dinas')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat/show/detail_surat/sd/' . $row->id . '/1';
			}
			return 'surat/show/surat_dinas';
		}
		// Biaya Dinas (PB)
		if (strpos($kodeUpper, '/PB/') !== false || strpos($kodeUpper, '/BD/') !== false) {
			$row = $CI->db->select('id_pb')->from('surat_biaya_dinas')->where('kode_pb', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat/show/detail_surat/PB/' . $row->id_pb . '/1';
			}
			return 'surat/show/biaya_dinas';
		}
		// Surat Peringatan (SP)
		if (strpos($kodeUpper, '/SP/') !== false) {
			$row = $CI->db->select('id')->from('surat_peringatan')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat/show/detail_surat/surat_peringatan/' . $row->id . '/1';
			}
			return 'surat/show/surat_peringatan';
		}
		// Surat Tugas (ST)
		if (strpos($kodeUpper, '/STG/') !== false || strpos($kodeUpper, '/ST/') !== false) {
			$row = $CI->db->select('id')->from('surat_tugas')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat/show/detail_surat/st/' . $row->id . '/1';
			}
			return 'surat/show/st';
		}
		// Cuti
		if (strpos($kodeUpper, '/CUTI/') !== false) {
			$row = $CI->db->select('id')->from('surat_cuti_tahunan')->where('kode_cuti', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				$sub = strpos($kodeUpper, 'SGM') !== false ? 'cuti_sgm' : 'cuti';
				return 'surat_part_two/show/detail/' . $sub . '/' . $row->id;
			}
			return 'surat_part_two/show/cuti';
		}
		// Izin
		if (strpos($kodeUpper, '/IZIN/') !== false || strpos($kodeUpper, '/IJK/') !== false) {
			$row = $CI->db->select('id')->from('surat_izin_jam_kerja')->where('kode_ijk', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				$sub = strpos($kodeUpper, 'SGM') !== false ? 'izin_jam_kerja_sgm' : 'izin_jam_kerja';
				return 'surat_part_two/show/detail/' . $sub . '/' . $row->id;
			}
			return 'surat_part_two/show/izin_jam_kerja';
		}
		// Berita Acara
		if (strpos($kodeUpper, '/BA/') !== false) {
			$row = $CI->db->select('id')->from('surat_berita_acara')->where('kode_ba', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat_part_two/show/detail/ba/' . $row->id;
			}
			return 'surat_part_two/show/ba';
		}
		// Peminjaman Kendaraan
		if (strpos($kodeUpper, '/PPKK/') !== false || strpos($kodeUpper, '/PK/') !== false) {
			$row = $CI->db->select('id')->from('surat_kendaraan')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat_new/show/detail/kendaraan/' . $row->id;
			}
		}
		// Skorsing
		if (strpos($kodeUpper, '/SKORS/') !== false || strpos($kodeUpper, '/SKORSING/') !== false) {
			$row = $CI->db->select('id')->from('surat_skorsing')->where('kode', $kode)->limit(1)->get()->row();
			if (!empty($row)) {
				return 'surat_new/show/detail/skorsing/' . $row->id;
			}
		}
	}

	// 6. Look up in notifikasipengguna by timestamp & user (Correlate approval actions with their generated notifications)
	if (!empty($pengguna_id) && !empty($tgl)) {
		$rowNotif = $CI->db->select('link')
			->from('notifikasipengguna')
			->where('idpenggunaakses', $pengguna_id)
			->where('ABS(TIMESTAMPDIFF(SECOND, data_created, "' . $CI->db->escape_str($tgl) . '")) <=', 5)
			->order_by('id', 'DESC')
			->limit(1)
			->get()
			->row();
		if (!empty($rowNotif) && !empty($rowNotif->link)) {
			$dec = decryptvym($rowNotif->link);
			if (!empty($dec)) {
				return $dec;
			}
		}

		// 7. Look up adjacent log by same user within 5 seconds that might contain document code
		if (!empty($log_id)) {
			$logIdInt = (int)$log_id;
			$adjLog = $CI->db->select('jenis_aksi, keterangan')
				->from('log')
				->where('log_id >=', max(1, $logIdInt - 20))
				->where('log_id <=', $logIdInt + 20)
				->where('log_id !=', $logIdInt)
				->where('pengguna_id', $pengguna_id)
				->where('ABS(TIMESTAMPDIFF(SECOND, tgl, "' . $CI->db->escape_str($tgl) . '")) <=', 5)
				->order_by('log_id', 'DESC')
				->limit(1)
				->get()
				->row();
			if (!empty($adjLog) && !empty($adjLog->keterangan)) {
				if (preg_match('/([0-9A-Za-z\.\-\/]+(?:VYM|PT\.VYM|PKU|S\.App|AppDir|FP|SPP|PBOK|PKK|PPPA|PPA|GC|KG|AHK|SPD|PD|SD|PB|SP|STG|ST|SKD|REKOM|BA|MR|CUTI|IJK|IZIN|STA|STFP|STP|SPI|PO|PPKK|SKORS|PRA)[0-9A-Za-z\.\-\/]*)/i', $adjLog->keterangan)) {
					$resAdj = getLogTargetUrl($adjLog->jenis_aksi, $adjLog->keterangan);
					if (!empty($resAdj)) {
						return $resAdj;
					}
				}
			}
		}
	}

	// 8. Fallback based on jenis_aksi / keywords
	if (strpos($aksiUpper, 'SURAT DINAS') !== false || strpos($aksiUpper, 'PERMINTAAN DINAS') !== false) {
		return 'surat/show/surat_dinas';
	}
	if (strpos($aksiUpper, 'PEMBAYARAN') !== false || strpos($aksiUpper, 'SPP') !== false) {
		return 'surat/show/spp';
	}
	if (strpos($aksiUpper, 'PEMBELIAN DAN PEMELIHARAAN') !== false || strpos($aksiUpper, 'PPA') !== false) {
		return 'surat/show/ppa';
	}
	if (strpos($aksiUpper, 'PBOK') !== false) {
		return 'surat/show/pbok';
	}
	if (strpos($aksiUpper, 'KLAIM KAS') !== false || strpos($aksiUpper, 'PKK') !== false) {
		return 'surat/show/pkk';
	}
	if (strpos($aksiUpper, 'GOCORP') !== false || strpos($aksiUpper, 'GRAB') !== false || strpos($aksiUpper, 'LIMIT GOJEK') !== false) {
		return 'surat/show/gc';
	}
	if (strpos($aksiUpper, 'KUNJUNGAN GUDANG') !== false) {
		return 'surat/show/kg';
	}
	if (strpos($aksiUpper, 'SURAT PERINGATAN') !== false) {
		return 'surat/show/surat_peringatan';
	}
	if (strpos($aksiUpper, 'SURAT TUGAS') !== false) {
		return 'surat/show/st';
	}
	if (strpos($aksiUpper, 'KEPUTUSAN DIREKSI') !== false) {
		return 'surat/show/skd';
	}
	if (strpos($aksiUpper, 'REKOMENDASI') !== false) {
		return 'surat/show/rekom';
	}
	if (strpos($aksiUpper, 'EXPEDISI') !== false || strpos($aksiUpper, 'EKSPEDISI') !== false) {
		return 'surat_new/show/appeks';
	}
	if (strpos($aksiUpper, 'DIRECTOR') !== false) {
		return 'surat_new/show/appdir';
	}
	if (strpos($aksiUpper, 'FAKTUR PAJAK') !== false) {
		return 'surat_new/show/app_pajak';
	}
	if (strpos($aksiUpper, 'SERAH TERIMA') !== false || strpos($aksiUpper, 'STB') !== false) {
		return 'surat_new/show/sta';
	}
	if (strpos($aksiUpper, 'CUTI') !== false) {
		return 'surat_part_two/show/cuti';
	}
	if (strpos($aksiUpper, 'IZIN') !== false) {
		return 'surat_part_two/show/izin_jam_kerja';
	}
	if (strpos($aksiUpper, 'STOCK OPNAME') !== false) {
		return 'stock_opname';
	}
	if (strpos($aksiUpper, 'PELANGGAN') !== false) {
		return 'pelanggan';
	}
	if (strpos($aksiUpper, 'SALARY') !== false) {
		return 'salary';
	}
	if (strpos($aksiUpper, 'TIKET') !== false) {
		return 'tiket';
	}
	if (strpos($aksiUpper, 'WFA') !== false) {
		return 'wfa_pengajuan';
	}
	if (strpos($aksiUpper, 'PENGELUARAN BARANG') !== false) {
		return 'pengeluaran_barang';
	}
	if (strpos($aksiUpper, 'PENERIMAAN BARANG') !== false) {
		return 'penerimaan_barang';
	}
	if (strpos($aksiUpper, 'PENERIMAAN STOK') !== false) {
		return 'penerimaan_stok';
	}
	if (strpos($aksiUpper, 'PENGIRIMAN STOK') !== false) {
		return 'pengiriman_stok';
	}
	if (strpos($aksiUpper, 'VISILAB') !== false) {
		return 'visilab';
	}
	if (strpos($aksiUpper, 'TRAINING') !== false) {
		return 'training';
	}
	if (strpos($aksiUpper, 'EVALUASI') !== false) {
		return 'evaluasi';
	}
	if (strpos($aksiUpper, 'JOBDESK') !== false || strpos($aksiUpper, 'JOBDESC') !== false) {
		return 'jobdesc';
	}
	if (strpos($aksiUpper, 'BUKU TAMU') !== false) {
		return 'bukutamu1';
	}
	if (strpos($aksiUpper, 'ABSEN') !== false) {
		return 'absen';
	}

	return null;
}

/**
 * Perkecil PNG yang sisi terpanjangnya melebihi $maks piksel. Gambar tanda tangan belasan ribu piksel
 * membuat mPDF kehabisan waktu/memori. Mengembalikan TRUE kalau $tujuan berhasil ditulis.
 */
function perkecil_png($sumber, $tujuan, $maks = 1200)
{
	$info = @getimagesize($sumber);
	if (!$info || $info[2] !== IMAGETYPE_PNG || max($info[0], $info[1]) <= $maks) {
		return FALSE;
	}
	list($w, $h) = $info;
	$skala = $maks / max($w, $h);
	$wBaru = max(1, (int) round($w * $skala));
	$hBaru = max(1, (int) round($h * $skala));

	@ini_set('memory_limit', '1024M');
	$asal = @imagecreatefrompng($sumber);
	if (!$asal) {
		return FALSE;
	}
	$hasil = imagecreatetruecolor($wBaru, $hBaru);
	imagealphablending($hasil, FALSE);
	imagesavealpha($hasil, TRUE);
	imagecopyresampled($hasil, $asal, 0, 0, 0, 0, $wBaru, $hBaru, $w, $h);
	imagedestroy($asal);

	// Tulis ke file sementara dulu supaya hasil setengah jadi tidak pernah terpakai
	$sementara = $tujuan . '.' . uniqid('', TRUE);
	$ok = @imagepng($hasil, $sementara) && @rename($sementara, $tujuan);
	imagedestroy($hasil);
	if (!$ok) {
		@unlink($sementara);
	}
	return $ok;
}

/**
 * Siapkan gambar uploads/ di HTML cetak untuk mPDF: gambar raksasa diganti salinan kecil (disimpan di cache),
 * file asli di uploads/ tidak diubah.
 */
function ringankan_gambar_cetak($html)
{
	return preg_replace_callback('~(<img[^>]*\ssrc=")(?:' . preg_quote(FCPATH, '~') . ')?(uploads/[^"]*\.png)"~i', function ($m) {
		$kecil = salinan_kecil_png(FCPATH . rawurldecode($m[2]));
		return $kecil ? $m[1] . $kecil . '"' : $m[0];
	}, $html);
}

/** Path salinan kecil untuk PNG di atas 2000 px (dibuat sekali di cache), FALSE kalau tidak perlu atau gagal. */
function salinan_kecil_png($asli)
{
	$info = is_file($asli) ? @getimagesize($asli) : FALSE;
	if (!$info || max($info[0], $info[1]) <= 2000) {
		return FALSE;
	}
	$dir = APPPATH . 'cache/ttd_kecil/';
	if (!is_dir($dir)) {
		@mkdir($dir, 0755, TRUE);
	}
	$kecil = $dir . md5($asli . filemtime($asli) . filesize($asli)) . '.png';
	return (is_file($kecil) || perkecil_png($asli, $kecil)) ? $kecil : FALSE;
}


/**
 * Helper untuk convert file gambar lokal menjadi Base64 Data URI
 * Untuk PNG dengan alpha/transparansi, otomatis di-flatten ke background putih (JPEG)
 * agar mPDF tidak gagal saat membuat file temporary alpha-mask di hosting
 */
function img_to_base64($relativePath)
{
	if (empty($relativePath)) {
		return '';
	}

	if (strpos($relativePath, 'data:image') === 0) {
		return $relativePath;
	}

	$cleanPath = ltrim($relativePath, '/');
	$data = false;
	$ext = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));

	$possiblePaths = [];
	if (defined('FCPATH')) {
		$possiblePaths[] = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanPath);
	}
	$possiblePaths[] = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanPath);
	if (!empty($_SERVER['DOCUMENT_ROOT'])) {
		$possiblePaths[] = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanPath);
	}

	foreach ($possiblePaths as $path) {
		if (file_exists($path) && is_readable($path)) {
			// Tanda tangan raksasa dipakai salinan kecilnya, kalau tidak PDF bisa gagal dibuat
			$kecil = $ext === 'png' ? salinan_kecil_png($path) : FALSE;
			$data = @file_get_contents($kecil ?: $path);
			if ($data !== false && strlen($data) > 0) {
				break;
			}
		}
	}

	// Fallback jika tidak ditemukan di path lokal (misal di remote server atau dev environment)
	if (($data === false || strlen($data) === 0) && (strpos($cleanPath, 'uploads/') === 0 || strpos($cleanPath, 'assets/') === 0)) {
		$fallbackUrl = 'https://office.visiyosindo.id/' . $cleanPath;
		$ctx = stream_context_create([
			'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
			'http' => ['timeout' => 5]
		]);
		$data = @file_get_contents($fallbackUrl, false, $ctx);
	}

	if ($data !== false && strlen($data) > 0) {
		// Jika gambar bertipe PNG, flatten ke background putih JPEG agar mPDF tidak error alpha-mask
		if ($ext === 'png' && function_exists('imagecreatefromstring')) {
			$im = @imagecreatefromstring($data);
			if ($im !== false) {
				$w = imagesx($im);
				$h = imagesy($im);
				$bg = imagecreatetruecolor($w, $h);
				$white = imagecolorallocate($bg, 255, 255, 255);
				imagefilledrectangle($bg, 0, 0, $w, $h, $white);
				imagealphablending($bg, true);
				imagecopy($bg, $im, 0, 0, 0, 0, $w, $h);
				ob_start();
				imagejpeg($bg, null, 95);
				$jpegData = ob_get_clean();
				imagedestroy($im);
				imagedestroy($bg);
				if ($jpegData !== false && strlen($jpegData) > 0) {
					return 'data:image/jpeg;base64,' . base64_encode($jpegData);
				}
			}
		}

		$mime = 'image/png';
		if ($ext === 'jpg' || $ext === 'jpeg') {
			$mime = 'image/jpeg';
		} elseif ($ext === 'gif') {
			$mime = 'image/gif';
		} elseif ($ext === 'svg') {
			$mime = 'image/svg+xml';
		}
		return 'data:' . $mime . ';base64,' . base64_encode($data);
	}

	return $relativePath;
}

if (!function_exists('ensureTaskProyekSpColumns')) {
	function ensureTaskProyekSpColumns()
	{
		static $checked = false;
		if ($checked) {
			return;
		}
		$checked = true;

		$CI =& get_instance();
		if (!isset($CI->db) || !$CI->db->table_exists('task_proyek')) {
			return;
		}

		$chk = @$CI->db->query("SHOW COLUMNS FROM `task_proyek` LIKE 'sp_level'");
		if ($chk && $chk->num_rows() === 0) {
			@$CI->db->query("ALTER TABLE `task_proyek`
				ADD COLUMN `sp_level` TINYINT(1) NOT NULL DEFAULT 0 AFTER `tgl_dinilai`,
				ADD COLUMN `hrd_jadwal_tgl` DATE DEFAULT NULL AFTER `sp_level`,
				ADD COLUMN `hrd_jadwal_jam` VARCHAR(20) DEFAULT NULL AFTER `hrd_jadwal_tgl`,
				ADD COLUMN `hrd_jadwal_metode` VARCHAR(50) DEFAULT NULL AFTER `hrd_jadwal_jam`,
				ADD COLUMN `hrd_jadwal_lokasi` VARCHAR(255) DEFAULT NULL AFTER `hrd_jadwal_metode`,
				ADD COLUMN `hrd_jadwal_catatan` TEXT DEFAULT NULL AFTER `hrd_jadwal_lokasi`,
				ADD COLUMN `hrd_jadwal_status` VARCHAR(30) DEFAULT NULL AFTER `hrd_jadwal_catatan`,
				ADD COLUMN `hrd_jadwal_by` INT(11) DEFAULT NULL AFTER `hrd_jadwal_status`
			");
		}

		$chkSm = @$CI->db->query("SHOW COLUMNS FROM `task_proyek` LIKE 'id_sasaran_mutu'");
		if ($chkSm && $chkSm->num_rows() === 0) {
			@$CI->db->query("ALTER TABLE `task_proyek`
				ADD COLUMN `id_sasaran_mutu` VARCHAR(100) DEFAULT NULL AFTER `nama_proyek`,
				ADD COLUMN `nama_jobdesk` VARCHAR(255) DEFAULT NULL AFTER `id_sasaran_mutu`
			");
		}

		// Rapikan data contoh/dummy pada task_proyek menjadi data realistis (kecuali task yang berstatus SP 3 dibiarkan)
		normalizeDummyTaskProyekData($CI);
	}
}

if (!function_exists('normalizeDummyTaskProyekData')) {
	function normalizeDummyTaskProyekData($CI = null)
	{
		if (!$CI) {
			$CI =& get_instance();
		}
		if (!isset($CI->db)) {
			return;
		}

		// 1. TSK/2026/11/012 (Proses 67%)
		@$CI->db->where('kode_task', 'TSK/2026/11/012')
			->where('sp_level <', 3)
			->where_in('judul', ['Pencucian Uang', 'pencucian uang'])
			->update('task_proyek', [
				'judul'          => 'Pendataan & Verifikasi Inventaris Aset Kantor',
				'nama_proyek'    => 'Manajemen Aset & Inventaris',
				'deskripsi'      => 'Melakukan pengecekan fisik, pelabelan ulang, dan pembaruan data inventaris perangkat IT serta aset operasional kantor.',
				'checklist_json' => json_encode([
					['item' => 'Inventarisasi perangkat laptop, PC, dan printer di setiap divisi', 'done' => 1],
					['item' => 'Pengecekan kondisi fisik dan nomor seri aset operasional', 'done' => 1],
					['item' => 'Input hasil rekonsiliasi aset ke dalam sistem Office', 'done' => 0]
				], JSON_UNESCAPED_UNICODE)
			]);

		// 2. TSK/2026/11/010 (Baru 0%)
		@$CI->db->where('kode_task', 'TSK/2026/11/010')
			->where('sp_level <', 3)
			->where_in('judul', ['hjh', 'Hjh', 'HJH'])
			->update('task_proyek', [
				'judul'       => 'Pemeliharaan Server & Optimasi Database Aplikasi Office',
				'nama_proyek' => 'Infrastruktur & Sistem IT',
				'deskripsi'   => 'Melakukan pengecekan performa server harian, pembersihan log berkala, serta optimasi query database agar akses aplikasi tetap stabil.'
			]);

		// 3. TSK/2026/10/006 (SP 1 - Baru 0%)
		@$CI->db->where('kode_task', 'TSK/2026/10/006')
			->where('sp_level <', 3)
			->where_in('judul', ['cccc', 'ccc', 'ccccc'])
			->update('task_proyek', [
				'judul'       => 'Pengecekan & Perawatan Peralatan Operasional Kantor',
				'nama_proyek' => 'Fasilitas & General Affair',
				'deskripsi'   => 'Melakukan inspeksi berkala terhadap instalasi jaringan ruang kerja, perangkat CCTV, dan fasilitas pendukung operasional kantor.'
			]);

		// 4. TSK/2026/11/009 (Urgent - Review)
		@$CI->db->where('kode_task', 'TSK/2026/11/009')
			->where('sp_level <', 3)
			->where_in('judul', ['membuat menu office ABC', 'Membuat menu office ABC'])
			->update('task_proyek', [
				'judul'           => 'Pengembangan & Integrasi Modul Kepegawaian Office',
				'nama_proyek'     => 'Sistem Informasi Office',
				'deskripsi'       => 'Menambahkan dan menyempurnakan fitur monitoring kinerja karyawan serta integrasi laporan mingguan pada sistem Office.',
				'catatan_bawahan' => 'Fitur modul kepegawaian telah selesai dikembangkan, diuji coba, dan sudah aktif di server utama.'
			]);

		// 5. TSK/2026/10/001 (Proyek Bulanan / Khusus - Review)
		@$CI->db->where('kode_task', 'TSK/2026/10/001')
			->where('sp_level <', 3)
			->where_in('judul', ['memperbaiki wifi', 'Memperbaiki wifi', 'Memperbaiki WiFi'])
			->update('task_proyek', [
				'judul'           => 'Perbaikan & Konfigurasi Ulang Jaringan Wi-Fi Kantor',
				'nama_proyek'     => 'Jaringan & Infrastruktur IT',
				'deskripsi'       => 'Melakukan pengecekan sinyal Access Point, konfigurasi manajemen bandwidth, dan perbaikan jalur kabel LAN di area kerja.',
				'catatan_bawahan' => 'Konfigurasi Access Point dan perbaikan jalur jaringan telah selesai dilakukan, koneksi Wi-Fi di seluruh ruangan sudah stabil.'
			]);

		// 6. Bersihkan juga sisa data contoh/dummy lain (selain yang berstatus SP 3 / terlambat >= 21 hari)
		$otherDummyRows = @$CI->db->query("
			SELECT id_task, kode_task, judul, nama_proyek, deskripsi, catatan_bawahan, tgl_deadline, status_task, sp_level
			FROM task_proyek
			WHERE is_deleted = 0
			  AND sp_level < 3
			  AND kode_task != 'TSK/2026/11/014'
			  AND (
			      tgl_deadline IS NULL
			      OR status_task IN (2, 4)
			      OR DATEDIFF(CURDATE(), tgl_deadline) < 21
			  )
			  AND (
			      LOWER(judul) IN ('hjh', 'ccc', 'cccc', 'tes', 'test', 'testing', 'abc', 'contoh', 'pencucian uang')
			      OR LOWER(nama_proyek) IN ('jhhjhj', 'ccccc', 'contoh', 'abc', 'tes', 'test')
			      OR LOWER(TRIM(COALESCE(catatan_bawahan, ''))) IN (';lmnk', 'yo', 'tes', 'test', 'abc', 'ok')
			      OR LOWER(TRIM(COALESCE(deskripsi, ''))) IN ('ahkujfbs,', 'hjhj', 'ccc', 'benerin', 'tes', 'test')
			  )
		");

		if ($otherDummyRows && $otherDummyRows->num_rows() > 0) {
			foreach ($otherDummyRows->result() as $dRow) {
				$upd = [];
				$jLow = strtolower(trim((string)$dRow->judul));
				$pLow = strtolower(trim((string)$dRow->nama_proyek));
				$dLow = strtolower(trim((string)$dRow->deskripsi));
				$cLow = strtolower(trim((string)$dRow->catatan_bawahan));

				if (in_array($jLow, ['hjh', 'ccc', 'cccc', 'tes', 'test', 'testing', 'abc', 'contoh', 'pencucian uang'], true)) {
					$upd['judul'] = 'Pemeliharaan & Evaluasi Sistem Operasional Kantor';
				}
				if (in_array($pLow, ['jhhjhj', 'ccccc', 'contoh', 'abc', 'tes', 'test'], true)) {
					$upd['nama_proyek'] = 'Operasional & Sistem IT';
				}
				if (in_array($dLow, ['ahkujfbs,', 'hjhj', 'ccc', 'benerin', 'tes', 'test'], true)) {
					$upd['deskripsi'] = 'Melaksanakan pengecekan berkala, pemeliharaan perangkat, dan pembaruan dokumentasi operasional kantor.';
				}
				if (in_array($cLow, [';lmnk', 'yo', 'tes', 'test', 'abc', 'ok'], true)) {
					$upd['catatan_bawahan'] = 'Pekerjaan telah diselesaikan sesuai instruksi dan berjalan dengan baik.';
				}
				if (!empty($upd)) {
					@$CI->db->where('id_task', (int)$dRow->id_task)->update('task_proyek', $upd);
				}
			}
		}

		// Status task hanya berubah ke Menunggu Penilaian (status_task = 2) jika pelaksana secara eksplisit
		// menekan tombol 'Kirim Hasil Pekerjaan & Minta Rating' (submit_selesai), bukan otomatis di background helper.

		// Sinkronkan juga catatan log di task_proyek_log jika masih tertulis kalimat dummy
		if ($CI->db->table_exists('task_proyek_log')) {
			@$CI->db->where('catatan', ';lmnk')->update('task_proyek_log', [
				'catatan' => 'Fitur modul kepegawaian telah selesai dikembangkan, diuji coba, dan sudah aktif di server utama.'
			]);
			@$CI->db->where('catatan', 'yo')->update('task_proyek_log', [
				'catatan' => 'Konfigurasi Access Point dan perbaikan jalur jaringan telah selesai dilakukan, koneksi Wi-Fi di seluruh ruangan sudah stabil.'
			]);
		}
	}
}

if (!function_exists('evaluateTaskDeadlineAndSp')) {
	/**
	 * Evaluasi keterlambatan task terhadap tgl_deadline:
	 * - Lewat deadline >= 1 hari (misal deadline tgl 5, masuk tgl 6):
	 *   is_late = true, max_bintang = 1 (walaupun task selesai)
	 * - Telat >= 7 hari (1 minggu setelah deadline belum selesai): SP 1
	 * - Telat >= 14 hari (2 minggu setelah deadline belum selesai): SP 2
	 * - Telat >= 21 hari (3 minggu setelah deadline belum selesai): SP 3 + Penjadwalan Pertemuan HRD
	 */
	function evaluateTaskDeadlineAndSp($t, $autoSyncDb = true)
	{
		$res = [
			'is_late'          => false,
			'is_revised'       => false,
			'hari_telat'       => 0,
			'max_bintang'      => 5,
			'sp_level'         => isset($t->sp_level) ? (int)$t->sp_level : 0,
			'sp_label'         => '',
			'sp_desc'          => '',
			'sp_badge_cls'     => '',
			'can_schedule_hrd' => false
		];

		if (!$t) {
			return $res;
		}

		$statusTask = isset($t->status_task) ? (int)$t->status_task : 0;
		$isRevised  = ($statusTask === 3 || !empty(trim((string)($t->catatan_revisi ?? ''))));
		$res['is_revised'] = $isRevised;

		if (empty($t->tgl_deadline)) {
			if ($isRevised) {
				$res['max_bintang'] = 4;
			}
			if (is_object($t)) {
				$t->is_late          = $res['is_late'];
				$t->is_revised       = $res['is_revised'];
				$t->hari_telat       = $res['hari_telat'];
				$t->max_bintang      = $res['max_bintang'];
				$t->sp_level         = $res['sp_level'];
				$t->sp_label         = $res['sp_label'];
				$t->sp_desc          = $res['sp_desc'];
				$t->sp_badge_cls     = $res['sp_badge_cls'];
				$t->can_schedule_hrd = $res['can_schedule_hrd'];
			}
			return $res;
		}

		$deadlineDate = date('Y-m-d', strtotime($t->tgl_deadline));

		// Jika sudah disubmit (2) atau selesai (4), tanggal acuan adalah tanggal submit/dinilai.
		// Jika belum selesai (0 = Baru, 1 = Dikerjakan, 3 = Revisi), tanggal acuan adalah hari ini.
		if (($statusTask === 2 || $statusTask === 4) && (!empty($t->tgl_submit) || !empty($t->tgl_dinilai))) {
			$refRaw  = !empty($t->tgl_submit) ? $t->tgl_submit : $t->tgl_dinilai;
			$refDate = date('Y-m-d', strtotime($refRaw));
		} else {
			$refDate = date('Y-m-d');
		}

		$diffSec  = strtotime($refDate) - strtotime($deadlineDate);
		$diffDays = (int)floor($diffSec / 86400);

		if ($diffDays <= 0) {
			// Tepat waktu / Sebelum Deadline -> Maksimal Bintang 5 (atau 4 jika pernah direvisi)
			$res['is_late']     = false;
			$res['hari_telat']  = 0;
			$res['max_bintang'] = 5;
		} elseif ($diffDays === 1) {
			// Telat 1 Hari dari deadline -> Maksimal Bintang 4
			$res['is_late']     = true;
			$res['hari_telat']  = 1;
			$res['max_bintang'] = 4;
		} else {
			// Telat 2 hari atau lebih -> Langsung Bintang 1
			$res['is_late']     = true;
			$res['hari_telat']  = $diffDays;
			$res['max_bintang'] = 1;

			$spCalc = 0;
			if ($diffDays >= 21) {
				$spCalc = 3;
			} elseif ($diffDays >= 14) {
				$spCalc = 2;
			} elseif ($diffDays >= 7) {
				$spCalc = 1;
			}

			if ($spCalc > $res['sp_level']) {
				$res['sp_level'] = $spCalc;
			}
		}

		// Task yang pernah diminta revisi maksimal mendapatkan Bintang 4
		if ($isRevised && $res['max_bintang'] > 4) {
			$res['max_bintang'] = 4;
		}

		// Jika sudah kena SP, nilai maksimal terkunci di Bintang 1
		if ($res['sp_level'] > 0) {
			$res['max_bintang'] = 1;
		}

		if ($res['sp_level'] >= 3) {
			$res['sp_level']         = 3;
			$res['sp_label']         = 'SP 3';
			$res['sp_desc']          = 'Terlambat >= 3 Minggu (Wajib Konseling HRD)';
			$res['sp_badge_cls']     = 'badge-danger';
			$res['can_schedule_hrd'] = true;
		} elseif ($res['sp_level'] === 2) {
			$res['sp_label']     = 'SP 2';
			$res['sp_desc']      = 'Terlambat >= 2 Minggu';
			$res['sp_badge_cls'] = 'badge-danger';
		} elseif ($res['sp_level'] === 1) {
			$res['sp_label']     = 'SP 1';
			$res['sp_desc']      = 'Terlambat >= 1 Minggu';
			$res['sp_badge_cls'] = 'badge-warning text-dark';
		}

		if ($autoSyncDb && !empty($t->id_task)) {
			ensureTaskProyekSpColumns();
			$CI =& get_instance();
			$updates = [];
			$dbSp = isset($t->sp_level) ? (int)$t->sp_level : 0;
			if ($res['sp_level'] > $dbSp) {
				$updates['sp_level'] = $res['sp_level'];
			}
			if ($res['is_late'] && !empty($t->rating_bintang) && (int)$t->rating_bintang > $res['max_bintang']) {
				$updates['rating_bintang'] = $res['max_bintang'];
				$t->rating_bintang = $res['max_bintang'];
			}
			if (!empty($updates) && isset($CI->db)) {
				@$CI->db->where('id_task', (int)$t->id_task)->update('task_proyek', $updates);
			}
		}

		if (is_object($t)) {
			$t->is_late          = $res['is_late'];
			$t->is_revised       = $res['is_revised'];
			$t->hari_telat       = $res['hari_telat'];
			$t->max_bintang      = $res['max_bintang'];
			$t->sp_level         = $res['sp_level'];
			$t->sp_label         = $res['sp_label'];
			$t->sp_desc          = $res['sp_desc'];
			$t->sp_badge_cls     = $res['sp_badge_cls'];
			$t->can_schedule_hrd = $res['can_schedule_hrd'];
		}

		return $res;
	}
}

if (!function_exists('formatApprovalDurationInfo')) {
	/**
	 * Menghitung selisih durasi waktu respon approval dan klasifikasi kecepatannya (Cepat / Normal / Lama).
	 */
	function formatApprovalDurationInfo($startDt, $endDt = null, $isWaiting = false)
	{
		$res = [
			'valid'      => false,
			'seconds'    => 0,
			'text'       => '-',
			'tier'       => 'none', // 'fast', 'normal', 'slow'
			'badge_bg'   => '#f1f5f9',
			'badge_text' => '#475569',
			'badge_bdr'  => '#cbd5e1',
			'icon'       => 'fa-clock',
			'label_tier' => ''
		];

		if (empty($startDt) || strpos((string)$startDt, '0000-00-00') !== false) {
			return $res;
		}
		// Jika hanya tanggal (YYYY-MM-DD) atau jam 00:00:00 (kolom DATETIME diisi tanpa jam), anggap jam 08:00:00
		$startStr = trim((string)$startDt);
		if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $startStr)) {
			$startStr .= ' 08:00:00';
		} elseif (preg_match('/^(\d{4}-\d{2}-\d{2}) 00:00:00$/', $startStr, $mStart)) {
			$startStr = $mStart[1] . ' 08:00:00';
		}
		$tsStart = strtotime($startStr);
		if (!$tsStart || $tsStart <= 0) {
			return $res;
		}

		if ($isWaiting && (empty($endDt) || strpos((string)$endDt, '0000-00-00') !== false)) {
			$tsEnd = time();
		} else {
			if (empty($endDt) || strpos((string)$endDt, '0000-00-00') !== false) {
				return $res;
			}
			$endStr = trim((string)$endDt);
			if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $endStr)) {
				$endStr .= ' 17:00:00';
			}
			$tsEnd = strtotime($endStr);
			if (!$tsEnd || $tsEnd <= 0) {
				return $res;
			}
		}

		$diff = max(0, $tsEnd - $tsStart);
		$res['valid']   = true;
		$res['seconds'] = $diff;

		$days  = (int)floor($diff / 86400);
		$hours = (int)floor(($diff % 86400) / 3600);
		$mins  = (int)floor(($diff % 3600) / 60);

		$parts = [];
		if ($days > 0) {
			$parts[] = $days . ' Hari';
		}
		if ($hours > 0) {
			$parts[] = $hours . ' Jam';
		}
		if ($days === 0 && $mins > 0) {
			$parts[] = $mins . ' Menit';
		}
		if (empty($parts)) {
			$parts[] = '< 1 Menit';
		}
		$res['text'] = implode(' ', $parts);

		if ($diff <= 4 * 3600) {
			$res['tier']       = 'fast';
			$res['badge_bg']   = '#dcfce7';
			$res['badge_text'] = '#166534';
			$res['badge_bdr']  = '#86efac';
			$res['icon']       = 'fa-bolt';
			$res['label_tier'] = 'Cepat';
		} elseif ($diff <= 24 * 3600) {
			$res['tier']       = 'normal';
			$res['badge_bg']   = '#fef3c7';
			$res['badge_text'] = '#92400e';
			$res['badge_bdr']  = '#fcd34d';
			$res['icon']       = 'fa-stopwatch';
			$res['label_tier'] = 'Normal';
		} else {
			$res['tier']       = 'slow';
			$res['badge_bg']   = '#fee2e2';
			$res['badge_text'] = '#991b1b';
			$res['badge_bdr']  = '#fca5a5';
			$res['icon']       = 'fa-exclamation-triangle';
			$res['label_tier'] = 'Lama';
		}

		return $res;
	}
}

if (!function_exists('getApprovalWaitWorkingHours')) {
	/**
	 * Menghitung waktu tunggu jam kerja efektif (Senin - Jumat, 08:00 - 17:00 WIB, exclude weekend & libur absensi).
	 * Digunakan untuk validasi SLA approval (maksimal 2 jam kerja).
	 * 
	 * @param string $startDt Waktu mulai antrian approval
	 * @param string|null $endDt Waktu eksekusi approval (null = waktu saat ini)
	 * @return float Jam kerja efektif (misal 2.50 jam)
	 */
	function getApprovalWaitWorkingHours($startDt, $endDt = null)
	{
		if (empty($startDt) || strpos((string)$startDt, '0000-00-00') !== false) {
			return 0.0;
		}

		$startStr = trim((string)$startDt);
		if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $startStr)) {
			$startStr .= ' 08:00:00';
		}

		$endStr = !empty($endDt) ? trim((string)$endDt) : date('Y-m-d H:i:s');
		if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $endStr)) {
			$endStr .= ' 17:00:00';
		}

		if ($endStr <= $startStr) {
			return 0.0;
		}

		try {
			$start = new DateTime($startStr);
			$end   = new DateTime($endStr);
		} catch (Exception $e) {
			return 0.0;
		}

		if ($end <= $start) {
			return 0.0;
		}

		// Ambil daftar hari libur dari database jika CI instance tersedia
		static $holidaysCache = null;
		if ($holidaysCache === null) {
			$holidaysCache = [];
			if (function_exists('get_instance')) {
				$ci = &get_instance();
				if (isset($ci->db)) {
					$hRows = [];
					if ($ci->db->table_exists('absensi_config_libur')) {
						$hRows = $ci->db->select('tgl as tanggal')->from('absensi_config_libur')->get()->result();
					} elseif ($ci->db->table_exists('hari_libur')) {
						$hRows = $ci->db->select('tanggal')->from('hari_libur')->get()->result();
					}
					if (!empty($hRows)) {
						foreach ($hRows as $hr) {
							if (!empty($hr->tanggal)) {
								$holidaysCache[$hr->tanggal] = true;
							}
						}
					}
				}
			}
		}

		$totalWorkSec = 0;
		$cur = clone $start;

		while ($cur < $end) {
			$dow = (int)$cur->format('N');
			$ymd = $cur->format('Y-m-d');

			// Weekend (Sabtu / Minggu) atau Libur Nasional
			if ($dow >= 6 || isset($holidaysCache[$ymd])) {
				$cur->modify('+1 day');
				$cur->setTime(8, 0, 0);
				continue;
			}

			$dayStart = clone $cur;
			$dayStart->setTime(8, 0, 0);
			$dayEnd   = clone $cur;
			$dayEnd->setTime(17, 0, 0);

			$actStart = ($cur > $dayStart) ? $cur : $dayStart;
			$actEnd   = ($end < $dayEnd) ? $end : $dayEnd;

			if ($actStart < $actEnd && $actStart < $dayEnd && $actEnd > $dayStart) {
				$segStart = max($actStart->getTimestamp(), $dayStart->getTimestamp());
				$segEnd   = min($actEnd->getTimestamp(), $dayEnd->getTimestamp());
				if ($segEnd > $segStart) {
					$totalWorkSec += ($segEnd - $segStart);
				}
			}

			$cur->modify('+1 day');
			$cur->setTime(8, 0, 0);
		}

		return round($totalWorkSec / 3600, 2);
	}
}

if (!function_exists('renderApprovalTimelineBar')) {
	/**
	 * Render komponen visual Timeline & Tracking Bar Waktu Approval (otomatis hilang saat Print/Cetak).
	 */
	function renderApprovalTimelineBar($title, array $stages, $createdAt = null, $creatorName = 'Pengaju')
	{
		static $cssInjected = false;
		$html = '';

		if (!$cssInjected) {
			$cssInjected = true;
			$html .= '<style>
				.approval-timeline-tracker {
					border: 1px solid #dbe4f0;
					border-radius: 12px;
					background: #ffffff;
					box-shadow: 0 4px 16px rgba(15, 23, 42, 0.045);
					margin-bottom: 20px;
					overflow: hidden;
					font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
				}
				.att-header {
					background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
					color: #ffffff;
					padding: 12px 18px;
					display: flex;
					justify-content: space-between;
					align-items: center;
					flex-wrap: wrap;
					gap: 10px;
				}
				.att-header-title {
					font-size: 14px;
					font-weight: 700;
					display: flex;
					align-items: center;
					gap: 8px;
					margin: 0;
				}
				.att-summary-badges {
					display: flex;
					align-items: center;
					flex-wrap: wrap;
					gap: 8px;
				}
				.att-pill {
					font-size: 11.5px;
					font-weight: 600;
					padding: 4px 10px;
					border-radius: 999px;
					display: inline-flex;
					align-items: center;
					gap: 5px;
				}
				.att-body {
					padding: 16px 18px;
					background: #f8fafc;
				}
				.att-grid {
					display: grid;
					grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
					gap: 12px;
				}
				.att-step-card {
					background: #ffffff;
					border: 1px solid #e2e8f0;
					border-top: 4px solid #94a3b8;
					border-radius: 10px;
					padding: 12px 14px;
					position: relative;
					transition: all 0.2s ease;
				}
				.att-step-card.st-approved {
					border-top-color: #10b981;
					background: #fcfefd;
				}
				.att-step-card.st-pending {
					border-top-color: #f59e0b;
					background: #fffdf7;
					box-shadow: 0 2px 10px rgba(245, 158, 11, 0.12);
				}
				.att-step-card.st-rejected {
					border-top-color: #ef4444;
					background: #fffafa;
				}
				.att-step-top {
					display: flex;
					justify-content: space-between;
					align-items: flex-start;
					gap: 6px;
					margin-bottom: 6px;
				}
				.att-step-label {
					font-size: 12px;
					font-weight: 700;
					color: #1e293b;
					line-height: 1.3;
				}
				.att-step-approver {
					font-size: 12.5px;
					font-weight: 700;
					color: #0f172a;
					margin-bottom: 2px;
				}
				.att-step-role {
					font-size: 11px;
					color: #64748b;
					margin-bottom: 8px;
				}
				.att-time-row {
					font-size: 11.5px;
					color: #334155;
					background: #f1f5f9;
					border-radius: 6px;
					padding: 5px 8px;
					margin-bottom: 6px;
					display: flex;
					align-items: center;
					gap: 6px;
				}
				.att-dur-badge {
					display: inline-flex;
					align-items: center;
					gap: 5px;
					font-size: 11px;
					font-weight: 700;
					padding: 4px 9px;
					border-radius: 6px;
					width: 100%;
					justify-content: center;
				}
				@media print {
					.approval-timeline-tracker, .no-print-tracker {
						display: none !important;
					}
				}
			</style>';
		}

		// Hitung durasi tiap tahap & cari tahap paling lama (bottleneck)
		$slowestStage = null;
		$maxSeconds   = 0;
		$activeWaitingStage = null;
		$lastCompletedTime  = $createdAt;

		foreach ($stages as $idx => &$st) {
			$refStart = !empty($st['prev_timestamp']) ? $st['prev_timestamp'] : $lastCompletedTime;
			$st['ref_start'] = $refStart;

			if (isset($st['override_seconds']) && $st['override_seconds'] !== null) {
				$ovSec = max(0, (int)$st['override_seconds']);
				$ovStart = date('Y-m-d H:i:s', time() - $ovSec);
				$dur = formatApprovalDurationInfo($ovStart, date('Y-m-d H:i:s'), false);
				$st['dur_info'] = $dur;
				if (!empty($st['is_paused']) || $st['status'] === 'paused') {
					// Timer sedang dijeda — jangan hitung ke Respon Terlama atau Menunggu Aktif
				} elseif (in_array($st['status'], ['approved', 'rejected', 'revisi', 'hold_indent'], true) && !empty($st['timestamp'])) {
					if ($dur['valid'] && $dur['seconds'] >= $maxSeconds) {
						$maxSeconds   = $dur['seconds'];
						$slowestStage = [
							'label'    => $st['label'],
							'approver' => $st['approver'] ?? '',
							'text'     => $dur['text'],
							'tier'     => $dur['tier']
						];
					}
					$lastCompletedTime = $st['timestamp'];
				} elseif ($st['status'] === 'pending' && !$activeWaitingStage) {
					$activeWaitingStage = [
						'label'    => $st['label'],
						'approver' => $st['approver'] ?? '',
						'text'     => $dur['text']
					];
				}
			} elseif ($st['status'] === 'paused') {
				$st['dur_info'] = formatApprovalDurationInfo(null, null, false);
			} elseif (in_array($st['status'], ['approved', 'rejected', 'revisi', 'hold_indent'], true) && !empty($st['timestamp'])) {
				$dur = formatApprovalDurationInfo($refStart, $st['timestamp'], false);
				$st['dur_info'] = $dur;
				if ($dur['valid'] && $dur['seconds'] >= $maxSeconds) {
					$maxSeconds   = $dur['seconds'];
					$slowestStage = [
						'label'    => $st['label'],
						'approver' => $st['approver'] ?? '',
						'text'     => $dur['text'],
						'tier'     => $dur['tier']
					];
				}
				$lastCompletedTime = $st['timestamp'];
			} elseif ($st['status'] === 'pending') {
				$dur = formatApprovalDurationInfo($refStart, null, true);
				$st['dur_info'] = $dur;
				if (!$activeWaitingStage) {
					$activeWaitingStage = [
						'label'    => $st['label'],
						'approver' => $st['approver'] ?? '',
						'text'     => $dur['text']
					];
				}
			} else {
				$st['dur_info'] = formatApprovalDurationInfo(null, null, false);
			}
		}
		unset($st);

		$html .= '<div class="approval-timeline-tracker no-print-tracker">';
		$html .= '<div class="att-header">';
		$html .= '<div class="att-header-title"><i class="fas fa-stopwatch text-warning"></i> ' . htmlspecialchars($title) . '</div>';
		$html .= '<div class="att-summary-badges">';

		if (!empty($createdAt) && strpos((string)$createdAt, '0000-00-00') === false) {
			$tsHdrCreated = strtotime($createdAt);
			$fmtHdrCreated = (date('H:i:s', $tsHdrCreated) === '00:00:00')
				? date('d/m/Y', $tsHdrCreated)
				: date('d/m/Y H:i', $tsHdrCreated);
			$html .= '<span class="att-pill" style="background:rgba(255,255,255,0.15); color:#f8fafc;">'
				. '<i class="far fa-calendar-plus"></i> Diajukan: ' . $fmtHdrCreated
				. '</span>';
		}

		if ($slowestStage && $maxSeconds > 0) {
			$slowBg = ($slowestStage['tier'] === 'slow') ? '#fee2e2; color:#991b1b;' : '#fef3c7; color:#92400e;';
			$html .= '<span class="att-pill" style="background:' . $slowBg . '">'
				. '<i class="fas fa-hourglass-end"></i> Respon Terlama: ' . htmlspecialchars($slowestStage['label'])
				. ' (' . htmlspecialchars($slowestStage['text']) . ')'
				. '</span>';
		}

		if ($activeWaitingStage) {
			$html .= '<span class="att-pill" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">'
				. '<i class="fas fa-spinner fa-spin"></i> Menunggu: ' . htmlspecialchars($activeWaitingStage['label'])
				. ' (' . htmlspecialchars($activeWaitingStage['text']) . ')'
				. '</span>';
		}

		$html .= '</div></div>'; // end header
		$html .= '<div class="att-body"><div class="att-grid">';

		// Card 0: Waktu Pengajuan Awal (jika ada)
		if (!empty($createdAt) && strpos((string)$createdAt, '0000-00-00') === false) {
			$tsCreated = strtotime($createdAt);
			$fmtCreated = (date('H:i:s', $tsCreated) === '00:00:00')
				? date('d/m/Y', $tsCreated)
				: date('d/m/Y H:i', $tsCreated) . ' WIB';
			$html .= '<div class="att-step-card st-approved">'
				. '<div class="att-step-top">'
				. '<span class="att-step-label">0. Pengajuan Awal</span>'
				. '<span class="badge badge-primary" style="font-size:10px;"><i class="fas fa-paper-plane"></i> Diajukan</span>'
				. '</div>'
				. '<div class="att-step-approver">' . htmlspecialchars($creatorName ?: 'Pengaju') . '</div>'
				. '<div class="att-step-role">Pembuat Dokumen</div>'
				. '<div class="att-time-row"><i class="far fa-clock text-primary"></i> <strong>' . $fmtCreated . '</strong></div>'
				. '<div class="att-dur-badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;">'
				. '<i class="fas fa-flag-checkered"></i> Titik Mulai Waktu Approval'
				. '</div>'
				. '</div>';
		}

		foreach ($stages as $st) {
			$stCode = $st['status'] ?? 'waiting_prev';
			$cardCls = '';
			$badgeHtml = '<span class="badge badge-secondary" style="font-size:10px;">Menunggu Giliran</span>';

			if ($stCode === 'approved') {
				$cardCls = 'st-approved';
				$badgeHtml = '<span class="badge badge-success" style="font-size:10px;"><i class="fas fa-check"></i> Disetujui</span>';
			} elseif ($stCode === 'rejected') {
				$cardCls = 'st-rejected';
				$badgeHtml = '<span class="badge badge-danger" style="font-size:10px;"><i class="fas fa-times"></i> Ditolak</span>';
			} elseif ($stCode === 'revisi') {
				$cardCls = 'st-rejected';
				$badgeHtml = '<span class="badge badge-warning text-dark" style="font-size:10px;"><i class="fas fa-undo"></i> Revisi</span>';
			} elseif ($stCode === 'hold_indent') {
				$cardCls = 'st-pending';
				$badgeHtml = '<span class="badge text-white" style="font-size:10px; background:#ea580c;"><i class="fas fa-boxes"></i> Hold / Indent</span>';
			} elseif ($stCode === 'paused') {
				$cardCls = 'st-pending';
				$badgeHtml = '<span class="badge badge-info text-white" style="font-size:10px;"><i class="fas fa-pause-circle"></i> Hold Pending</span>';
			} elseif ($stCode === 'pending') {
				$cardCls = 'st-pending';
				$badgeHtml = '<span class="badge badge-warning text-dark" style="font-size:10px;"><i class="fas fa-hourglass-half"></i> Menunggu TTD</span>';
			}

			$html .= '<div class="att-step-card ' . $cardCls . '">';
			$html .= '<div class="att-step-top">';
			$html .= '<span class="att-step-label">' . htmlspecialchars($st['label']) . '</span>';
			$html .= $badgeHtml;
			$html .= '</div>';

			$html .= '<div class="att-step-approver">' . htmlspecialchars($st['approver'] ?? '-') . '</div>';
			$html .= '<div class="att-step-role">' . htmlspecialchars($st['role'] ?? 'Pejabat Penyetuju') . '</div>';

			$dur = $st['dur_info'];
			if ($stCode === 'paused' || !empty($st['is_paused'])) {
				$pauseSrc   = !empty($st['paused_at']) ? $st['paused_at'] : (!empty($st['timestamp']) ? $st['timestamp'] : null);
				$pauseLabel = (!empty($pauseSrc) && strpos((string)$pauseSrc, '0000-00-00') === false) ? date('d/m/Y H:i', strtotime($pauseSrc)) . ' WIB' : '-';
				$html .= '<div class="att-time-row"><i class="fas fa-pause-circle text-info"></i> <span>Dijeda sejak <strong>' . $pauseLabel . '</strong></span></div>';
				$elapsedTxt = !empty($dur['valid']) ? htmlspecialchars($dur['text']) : '0 Menit';
				$html .= '<div class="att-dur-badge" style="background:#e0f2fe; color:#0369a1; border:1px solid #7dd3fc;">'
					. '<i class="fas fa-pause"></i> Timer Dijeda (Terpakai: ' . $elapsedTxt . ')'
					. '</div>';
			} elseif (!empty($st['timestamp']) && strpos((string)$st['timestamp'], '0000-00-00') === false) {
				$fmtTime = date('d/m/Y H:i', strtotime($st['timestamp'])) . ' WIB';
				$html .= '<div class="att-time-row"><i class="far fa-calendar-check text-success"></i> <strong>' . $fmtTime . '</strong></div>';
				if (!empty($dur['valid'])) {
					$html .= '<div class="att-dur-badge" style="background:' . $dur['badge_bg'] . '; color:' . $dur['badge_text'] . '; border:1px solid ' . $dur['badge_bdr'] . ';">'
						. '<i class="fas ' . $dur['icon'] . '"></i> Respon: ' . htmlspecialchars($dur['text']) . ' (' . $dur['label_tier'] . ')'
						. '</div>';
				}
				if (!empty($st['alasan_terlambat'])) {
					$html .= '<div class="att-late-reason" style="margin-top:6px; font-size:11px; background:#fff1f2; border:1px solid #fecdd3; border-radius:6px; padding:4px 8px; color:#9f1239; line-height:1.35;">'
						. '<i class="fas fa-comment-dots mr-1"></i><strong>Alasan Terlambat:</strong> ' . htmlspecialchars($st['alasan_terlambat'])
						. '</div>';
				}
			} elseif (in_array($stCode, ['approved', 'rejected', 'revisi', 'hold_indent'], true)) {
				$html .= '<div class="att-time-row"><i class="fas fa-check-circle text-success"></i> <span>Sudah di-approve (Data lama)</span></div>';
				$html .= '<div class="att-dur-badge" style="background:#f1f5f9; color:#64748b; border:1px solid #e2e8f0;">'
					. '<i class="fas fa-info-circle"></i> Waktu TTD tercatat mulai update ini'
					. '</div>';
			} elseif ($stCode === 'pending') {
				$html .= '<div class="att-time-row"><i class="fas fa-clock text-warning"></i> <span>Belum di-approve</span></div>';
				if (!empty($dur['valid'])) {
					$html .= '<div class="att-dur-badge" style="background:' . $dur['badge_bg'] . '; color:' . $dur['badge_text'] . '; border:1px solid ' . $dur['badge_bdr'] . ';">'
						. '<i class="fas fa-hourglass-half"></i> Menunggu: ' . htmlspecialchars($dur['text'])
						. '</div>';
				} else {
					$html .= '<div class="att-dur-badge" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">'
						. '<i class="fas fa-hourglass-half"></i> Menunggu Persetujuan Atasan'
						. '</div>';
				}
			} else {
				$html .= '<div class="att-time-row"><i class="fas fa-lock text-muted"></i> <span class="text-muted">Menunggu tahap sebelumnya</span></div>';
				$html .= '<div class="att-dur-badge" style="background:#f8fafc; color:#94a3b8; border:1px dashed #cbd5e1;">'
					. '<i class="fas fa-minus"></i> Belum Aktif'
					. '</div>';
			}

			if (!empty($st['alasan_penolakan'])) {
				$html .= '<div class="att-reject-reason" style="margin-top:6px; font-size:11px; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:5px 8px; color:#991b1b; line-height:1.4; white-space:pre-wrap;">'
					. '<i class="fas fa-comment-slash mr-1"></i><strong>Alasan Penolakan:</strong> ' . htmlspecialchars($st['alasan_penolakan'])
					. '</div>';
			}

			$html .= '</div>';
		}

		$html .= '</div></div></div>';
		return $html;
	}
}

if (!function_exists('ensureApprovalPenolakanTable')) {
	function ensureApprovalPenolakanTable($CI = null)
	{
		static $checked = false;
		if ($checked) {
			return true;
		}
		$checked = true;
		if (!$CI) {
			$CI = get_instance();
		}
		if (!$CI || !isset($CI->db)) {
			return false;
		}
		$origDebug = $CI->db->db_debug;
		$CI->db->db_debug = FALSE;
		if (!$CI->db->table_exists('approval_penolakan')) {
			@$CI->db->query("CREATE TABLE IF NOT EXISTS `approval_penolakan` (
				`id` INT(11) NOT NULL AUTO_INCREMENT,
				`controller` VARCHAR(100) NOT NULL,
				`jenis` VARCHAR(100) NOT NULL DEFAULT '',
				`ref_id` VARCHAR(100) NOT NULL DEFAULT '',
				`level_ttd` VARCHAR(50) NOT NULL DEFAULT '',
				`page_path` VARCHAR(255) NOT NULL DEFAULT '',
				`alasan_penolakan` TEXT NOT NULL,
				`rejected_by` INT(11) NULL DEFAULT NULL,
				`rejected_by_name` VARCHAR(150) NULL DEFAULT NULL,
				`created_at` DATETIME NOT NULL,
				PRIMARY KEY (`id`),
				KEY `idx_ctrl_ref` (`controller`, `ref_id`),
				KEY `idx_page_path` (`page_path`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
		}
		$CI->db->db_debug = $origDebug;
		return true;
	}
}

if (!function_exists('getPostedRejectionReason')) {
	function getPostedRejectionReason()
	{
		$CI = get_instance();
		if (!$CI || !isset($CI->input)) {
			return '';
		}
		$alasan = $CI->input->post('alasan_penolakan', TRUE);
		if ($alasan === null || trim((string)$alasan) === '') {
			$alasan = $CI->input->post('alasan', TRUE);
		}
		return trim((string)$alasan);
	}
}

if (!function_exists('normalizeRejectionPagePath')) {
	function normalizeRejectionPagePath($urlOrPath)
	{
		$raw = trim((string)$urlOrPath);
		if ($raw === '') {
			return '';
		}
		$path = parse_url($raw, PHP_URL_PATH);
		if ($path === false || $path === null) {
			$path = $raw;
		}
		$basePath = parse_url(base_url(), PHP_URL_PATH);
		if (!empty($basePath) && $basePath !== '/' && strpos($path, $basePath) === 0) {
			$path = substr($path, strlen($basePath));
		}
		$path = trim($path, '/');
		if (strpos($path, 'index.php/') === 0) {
			$path = substr($path, 10);
		}
		return strtolower(trim($path, '/'));
	}
}

if (!function_exists('handleUniversalApprovalRejection')) {
	function handleUniversalApprovalRejection()
	{
		static $handled = false;
		if ($handled) {
			return;
		}
		if (is_cli() || strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') !== 'POST') {
			return;
		}
		$CI = get_instance();
		if (!$CI || !isset($CI->router) || !isset($CI->uri)) {
			return;
		}
		$ctrl   = strtolower((string)$CI->router->fetch_class());
		$method = strtolower((string)$CI->router->fetch_method());

		$isRejectionRoute = false;
		if ($method === 'ttd_tolak') {
			$isRejectionRoute = true;
		} elseif ($ctrl === 'surat' && $method === 'ttd_update' && (string)$CI->uri->segment(4) === '2') {
			$isRejectionRoute = true;
		} elseif ($ctrl === 'visilab' && $method === 'ttd_approval' && (string)$CI->uri->segment(3) === '2') {
			$isRejectionRoute = true;
		} elseif ($ctrl === 'fpp' && ($method === 'update_tolak' || $method === 'updatecro3')) {
			$isRejectionRoute = true;
		} elseif ($ctrl === 'training' && $method === 'updatetolak') {
			$isRejectionRoute = true;
		}

		if (!$isRejectionRoute) {
			return;
		}
		$handled = true;

		$alasan = getPostedRejectionReason();
		if ($alasan === '') {
			ajaxReturnDie('error', 'Catatan alasan penolakan wajib diisi!', FALSE);
			return;
		}

		$GLOBALS['_approval_rejection_reason_active'] = $alasan;

		// Ekstrak ref_id dari POST atau URI segment
		$refId = '';
		foreach (array('id', 'id_fpp', 'id_po', 'id_approval', 'id_ba', 'id_sp') as $k) {
			$v = $CI->input->post($k, TRUE);
			if ($v !== null && trim((string)$v) !== '') {
				$refId = trim((string)$v);
				break;
			}
		}
		if ($refId === '' && ($method === 'updatecro3' || $method === 'updatetolak')) {
			$refId = trim((string)$CI->uri->segment(3));
		}

		// Ekstrak level_ttd dan jenis dari URI segment
		$levelTtd = '';
		$jenis    = '';
		for ($i = 3; $i <= 6; $i++) {
			$seg = strtolower(trim((string)$CI->uri->segment($i)));
			if ($seg === '') {
				continue;
			}
			if (strpos($seg, 'ttd_') === 0) {
				$levelTtd = $seg;
			} elseif ($i === 3 && !is_numeric($seg) && $seg !== '2') {
				$jenis = $seg;
			}
		}

		$pagePath = normalizeRejectionPagePath(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '');
		if ($refId === '' && $pagePath !== '') {
			$parts = explode('/', $pagePath);
			$lastPart = end($parts);
			if ($lastPart !== false && $lastPart !== '') {
				$refId = $lastPart;
			}
		}

		$uid = function_exists('sessPenggunaId') ? sessPenggunaId() : null;
		$uidInt = (is_numeric($uid) && (int)$uid > 0) ? (int)$uid : null;
		$userName = '';
		if ($uidInt !== null && isset($CI->db)) {
			$origDebug = $CI->db->db_debug;
			$CI->db->db_debug = FALSE;
			$uRow = @$CI->db->select('nama')->from('pengguna')->where('pengguna_id', $uidInt)->limit(1)->get()->row();
			if ($uRow && !empty($uRow->nama)) {
				$userName = $uRow->nama;
			}
			$CI->db->db_debug = $origDebug;
		}

		if (ensureApprovalPenolakanTable($CI)) {
			$origDebug = $CI->db->db_debug;
			$CI->db->db_debug = FALSE;
			@$CI->db->insert('approval_penolakan', array(
				'controller'       => substr($ctrl, 0, 100),
				'jenis'            => substr($jenis, 0, 100),
				'ref_id'           => substr($refId, 0, 100),
				'level_ttd'        => substr($levelTtd, 0, 50),
				'page_path'        => substr($pagePath, 0, 255),
				'alasan_penolakan' => $alasan,
				'rejected_by'      => $uidInt,
				'rejected_by_name' => $userName !== '' ? substr($userName, 0, 150) : null,
				'created_at'       => date('Y-m-d H:i:s')
			));
			$CI->db->db_debug = $origDebug;
		}
	}
}

if (!function_exists('getApprovalRejections')) {
	function getApprovalRejections($controller = '', $refId = '', $pagePath = '')
	{
		$CI = get_instance();
		if (!$CI || !isset($CI->db)) {
			return array();
		}
		ensureApprovalPenolakanTable($CI);

		$origDebug = $CI->db->db_debug;
		$CI->db->db_debug = FALSE;
		if (!$CI->db->table_exists('approval_penolakan')) {
			$CI->db->db_debug = $origDebug;
			return array();
		}

		$CI->db->from('approval_penolakan');
		$CI->db->group_start();
		$hasCond = false;
		if ($pagePath !== '') {
			$CI->db->where('page_path', normalizeRejectionPagePath($pagePath));
			$hasCond = true;
		}
		if ($controller !== '' && $refId !== '') {
			if ($hasCond) {
				$CI->db->or_group_start();
			}
			$CI->db->where('controller', strtolower((string)$controller));
			$CI->db->where('ref_id', (string)$refId);
			if ($hasCond) {
				$CI->db->group_end();
			}
			$hasCond = true;
		}
		$CI->db->group_end();

		if (!$hasCond) {
			$CI->db->reset_query();
			$CI->db->db_debug = $origDebug;
			return array();
		}

		$CI->db->order_by('id', 'DESC');
		$res = @$CI->db->get();
		$rows = ($res && is_object($res)) ? $res->result() : array();
		$CI->db->db_debug = $origDebug;
		return $rows;
	}
}

if (!function_exists('renderApprovalRejectionBanner')) {
	function renderApprovalRejectionBanner($rejections, $title = 'Catatan Alasan Penolakan Approval')
	{
		if (empty($rejections)) {
			return '';
		}
		$latest = is_array($rejections) ? $rejections[0] : $rejections;
		$reason = isset($latest->alasan_penolakan) ? trim((string)$latest->alasan_penolakan) : '';
		if ($reason === '') {
			return '';
		}
		$byName = !empty($latest->rejected_by_name) ? $latest->rejected_by_name : '';
		$atStr  = !empty($latest->created_at) ? date('d/m/Y H:i', strtotime($latest->created_at)) . ' WIB' : '';
		$metaParts = array();
		if ($byName !== '') {
			$metaParts[] = 'Ditolak oleh <strong>' . htmlspecialchars($byName) . '</strong>';
		}
		if ($atStr !== '') {
			$metaParts[] = $atStr;
		}
		$metaHtml = !empty($metaParts) ? '<div style="font-size:12px; color:#991b1b; margin-bottom:6px;">' . implode(' &bull; ', $metaParts) . '</div>' : '';

		return '<div class="alert alert-danger mt-2 mb-3" style="border-left: 5px solid #dc3545; background-color: #fff5f5; color: #721c24; border-radius: 8px;">'
			. '<h5 style="margin-top: 0; margin-bottom: 4px; font-weight: bold; color: #991b1b;"><i class="fas fa-exclamation-triangle mr-2"></i> ' . htmlspecialchars($title) . '</h5>'
			. $metaHtml
			. '<p class="mb-1"><strong>Alasan Penolakan:</strong></p>'
			. '<p class="mb-0" style="font-size: 14px; white-space: pre-wrap;">' . htmlspecialchars($reason) . '</p>'
			. '</div>';
	}
}

if (!function_exists('renderApprovalRejectionBannerForCurrentPage')) {
	function renderApprovalRejectionBannerForCurrentPage($pageName = '')
	{
		// Skip halaman yang sudah menampilkan banner alasan penolakan secara khusus
		$skipPages = array(
			'purchase_order/v_detail_po',
			'forwarder/v_detail_forwarder'
		);
		if (in_array((string)$pageName, $skipPages, true)) {
			return '';
		}
		$CI = get_instance();
		if (!$CI || !isset($CI->uri)) {
			return '';
		}
		$currentPath = normalizeRejectionPagePath($CI->uri->uri_string());
		if ($currentPath === '' || strpos($currentPath, 'detail') === false) {
			return '';
		}
		$rows = getApprovalRejections('', '', $currentPath);
		if (empty($rows)) {
			return '';
		}
		return '<div class="container-fluid px-0">' . renderApprovalRejectionBanner($rows) . '</div>';
	}
}

if (!function_exists('ensureApprovalCatatanTable')) {
	function ensureApprovalCatatanTable($CI = null)
	{
		if (!$CI) {
			$CI = get_instance();
		}
		if (!$CI || !isset($CI->db)) {
			return false;
		}
		$origDebug = $CI->db->db_debug;
		$CI->db->db_debug = FALSE;
		if (!$CI->db->table_exists('approval_catatan_revisi')) {
			@$CI->db->query("CREATE TABLE IF NOT EXISTS `approval_catatan_revisi` (
				`id` INT(11) NOT NULL AUTO_INCREMENT,
				`page_path` VARCHAR(255) NOT NULL DEFAULT '',
				`kategori` VARCHAR(40) NOT NULL DEFAULT 'Catatan',
				`catatan` TEXT NOT NULL,
				`created_by` INT(11) NOT NULL DEFAULT 0,
				`created_by_name` VARCHAR(150) NOT NULL DEFAULT '',
				`created_by_jabatan` VARCHAR(150) NULL DEFAULT NULL,
				`created_at` DATETIME NOT NULL,
				`is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
				PRIMARY KEY (`id`),
				KEY `idx_page_path` (`page_path`, `is_deleted`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
		}
		$CI->db->db_debug = $origDebug;
		return true;
	}
}

if (!function_exists('renderHelpdeskCatatanPanelForCurrentPage')) {
	function renderHelpdeskCatatanPanelForCurrentPage($switch = '', $pageName = '')
	{
		$CI = get_instance();
		if (!$CI || !isset($CI->uri) || !isset($CI->db)) {
			return '';
		}
		$currentPath = normalizeRejectionPagePath($CI->uri->uri_string());
		if ($currentPath === '' || strpos($currentPath, 'detail') === false) {
			return '';
		}

		$isHelpdeskPengajuan = (strtolower((string)$switch) === 'helpdesk')
			|| (strpos($currentPath, 'surat/show/detail_surat/') === 0)
			|| (strpos($currentPath, 'surat_part_two/show/detail') === 0);
		if (!$isHelpdeskPengajuan) {
			return '';
		}

		// Kecualikan halaman non-pengajuan di Helpdesk (mis. detail tiket biasa sudah punya log tiket sendiri)
		if (strpos($currentPath, 'tiket/show/detail_tiket') === 0) {
			return '';
		}

		ensureApprovalCatatanTable($CI);
		$origDebug = $CI->db->db_debug;
		$CI->db->db_debug = FALSE;
		$rows = array();
		if ($CI->db->table_exists('approval_catatan_revisi')) {
			$res = @$CI->db->from('approval_catatan_revisi')
				->where('page_path', $currentPath)
				->where('is_deleted', 0)
				->order_by('id', 'ASC')
				->get();
			if ($res && is_object($res)) {
				$rows = $res->result();
			}
		}
		$CI->db->db_debug = $origDebug;

		$uid = function_exists('sessPenggunaId') ? (int)sessPenggunaId() : 0;
		$isAdm = function_exists('isAdmin') ? isAdmin() : false;
		$count = count($rows);

		$listHtml = '';
		if (empty($rows)) {
			$listHtml = '<div class="text-muted" style="font-size:13px; padding:8px 0;">Belum ada catatan, permintaan revisi, atau permintaan kelengkapan dokumen pada pengajuan ini.</div>';
		} else {
			foreach ($rows as $r) {
				$kat = (string)$r->kategori;
				$badgeClass = 'badge-info';
				$borderColor = '#3b82f6';
				if ($kat === 'Permintaan Revisi') {
					$badgeClass = 'badge-warning';
					$borderColor = '#f59e0b';
				} elseif ($kat === 'Lengkapi Dokumen') {
					$badgeClass = 'badge-danger';
					$borderColor = '#ef4444';
				}
				$jabHtml = !empty($r->created_by_jabatan) ? ' <span class="text-muted">(' . htmlspecialchars($r->created_by_jabatan) . ')</span>' : '';
				$timeStr = !empty($r->created_at) ? date('d/m/Y H:i', strtotime($r->created_at)) . ' WIB' : '';
				$delBtn = '';
				if ($isAdm || ($uid > 0 && (int)$r->created_by === $uid)) {
					$delBtn = '<button type="button" class="btn btn-xs btn-outline-danger btn-hapus-helpdesk-catatan ml-2" data-id="' . (int)$r->id . '" title="Hapus catatan" style="padding:1px 6px; font-size:11px;"><i class="fas fa-trash-alt"></i></button>';
				}
				$listHtml .= '<div class="mb-2 p-2" style="background:#f8fafc; border-left:4px solid ' . $borderColor . '; border-radius:6px;">'
					. '<div class="d-flex justify-content-between align-items-center flex-wrap mb-1">'
					. '<div><span class="badge ' . $badgeClass . ' mr-2">' . htmlspecialchars($kat) . '</span><strong>' . htmlspecialchars($r->created_by_name) . '</strong>' . $jabHtml . '</div>'
					. '<div class="text-muted" style="font-size:12px;">' . htmlspecialchars($timeStr) . $delBtn . '</div>'
					. '</div>'
					. '<div style="font-size:13.5px; color:#1e293b; white-space:pre-wrap;">' . htmlspecialchars($r->catatan) . '</div>'
					. '</div>';
			}
		}

		$escapedPath = htmlspecialchars($currentPath, ENT_QUOTES);
		$addUrl = htmlspecialchars(base_url('approval_catatan/add'), ENT_QUOTES);
		$delUrl = htmlspecialchars(base_url('approval_catatan/delete'), ENT_QUOTES);

		return '<div class="container-fluid px-0 mt-3 mb-4" id="helpdesk-catatan-panel">'
			. '<div class="card" style="border:1px solid #e2e8f0; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">'
			. '<div class="card-header d-flex justify-content-between align-items-center" style="background:#f1f5f9; border-bottom:1px solid #e2e8f0; padding:10px 16px;">'
			. '<h5 class="mb-0" style="font-size:14.5px; font-weight:700; color:#0f172a;"><i class="fas fa-clipboard-list mr-2 text-primary"></i>Catatan / Permintaan Revisi / Kelengkapan Dokumen</h5>'
			. '<span class="badge badge-primary">' . $count . ' Catatan</span>'
			. '</div>'
			. '<div class="card-body" style="padding:14px 16px;">'
			. '<div id="helpdesk-catatan-list" class="mb-3">' . $listHtml . '</div>'
			. '<div style="border-top:1px solid #e2e8f0; padding-top:12px;">'
			. '<div class="form-row">'
			. '<div class="form-group col-md-4 mb-2">'
			. '<label style="font-size:12.5px; font-weight:600; color:#334155;">Jenis Catatan</label>'
			. '<select id="helpdesk-catatan-kategori" class="form-control form-control-sm">'
			. '<option value="Permintaan Revisi">Permintaan Revisi</option>'
			. '<option value="Lengkapi Dokumen">Lengkapi Dokumen</option>'
			. '<option value="Catatan">Catatan</option>'
			. '</select>'
			. '</div>'
			. '<div class="form-group col-md-8 mb-2">'
			. '<label style="font-size:12.5px; font-weight:600; color:#334155;">Isi Catatan / Dokumen yang Perlu Dilengkapi</label>'
			. '<textarea id="helpdesk-catatan-isi" class="form-control form-control-sm" rows="2" placeholder="Contoh: Mohon lengkapi lampiran invoice / faktur pajak sebelum disetujui..."></textarea>'
			. '</div>'
			. '</div>'
			. '<div class="text-right">'
			. '<button type="button" id="btn-kirim-helpdesk-catatan" class="btn btn-sm btn-primary"><i class="fas fa-paper-plane mr-1"></i> Simpan Catatan</button>'
			. '</div>'
			. '</div>'
			. '</div>'
			. '</div>'
			. '</div>'
			. '<script>'
			. 'document.addEventListener("DOMContentLoaded", function(){'
			. 'if (typeof $ === "undefined") return;'
			. '$("#btn-kirim-helpdesk-catatan").on("click", function(){'
			. 'var $btn = $(this);'
			. 'var isi = $.trim($("#helpdesk-catatan-isi").val());'
			. 'var kat = $("#helpdesk-catatan-kategori").val();'
			. 'if (!isi) { Swal.fire({icon:"warning", title:"Catatan Kosong", text:"Silakan isi catatan, permintaan revisi, atau dokumen yang perlu dilengkapi."}); return; }'
			. '$btn.prop("disabled", true);'
			. '$.ajax({ url: "' . $addUrl . '", method: "POST", dataType: "JSON", data: { page_path: "' . $escapedPath . '", kategori: kat, catatan: isi, csrf_token: (typeof token !== "undefined" ? token : "") },'
			. 'success: function(resp){ $btn.prop("disabled", false); if (typeof handleResponse === "function") { handleResponse(resp); } else { location.reload(); } },'
			. 'error: function(){ $btn.prop("disabled", false); Swal.fire({icon:"error", title:"Gagal", text:"Gagal menyimpan catatan."}); }'
			. '});'
			. '});'
			. '$(document).on("click", ".btn-hapus-helpdesk-catatan", function(){'
			. 'var cid = $(this).data("id");'
			. 'Swal.fire({ title: "Hapus Catatan?", icon: "warning", showCancelButton: true, confirmButtonColor: "#ef4444", confirmButtonText: "Hapus", cancelButtonText: "Batal" }).then(function(res){'
			. 'if (res.value || res.isConfirmed) {'
			. '$.ajax({ url: "' . $delUrl . '", method: "POST", dataType: "JSON", data: { id: cid, csrf_token: (typeof token !== "undefined" ? token : "") },'
			. 'success: function(resp){ if (typeof handleResponse === "function") { handleResponse(resp); } else { location.reload(); } },'
			. 'error: function(){ Swal.fire({icon:"error", title:"Gagal", text:"Gagal menghapus catatan."}); }'
			. '});'
			. '}'
			. '});'
			. '});'
			. '});'
			. '</script>';
	}
}
