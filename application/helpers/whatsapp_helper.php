<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
// Menentukan Host Wa -----------------------------------------------------------------------------------------------------------------------------------------------------
//----------------------------------------------------------------------------------------------------------------------------------------------------------------------	
function hostWa($param = null)
{
	$devId = 'bbe8ce03e61d0c490e850bce5f3df56c'; // Device ID Databank (Utama Connected) di WhaCenter
	if ($param == '1') {
		$devId = 'bbe8ce03e61d0c490e850bce5f3df56c'; // device ID IT di WhaCenter
	} else if ($param == '2') {
		$devId = 'bbe8ce03e61d0c490e850bce5f3df56c'; // device ID Notifikasi IT di WhaCenter
	} else if ($param == '3') {
		$devId = 'bbe8ce03e61d0c490e850bce5f3df56c'; // device ID Databank (Connected) di WhaCenter
	}
	return $devId;
}

//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
// notif tiketing -----------------------------------------------------------------------------------------------------------------------------------------------------
//----------------------------------------------------------------------------------------------------------------------------------------------------------------------		
function waTiketOpen_noEnter($data)
{
	// Nonaktifkan notifikasi tiketing untuk Ricky Arindi
	if ((!empty($data['namaPenerima']) && (stripos($data['namaPenerima'], 'Ricky') !== false || stripos($data['namaPenerima'], 'Arindi') !== false)) || (!empty($data['idPenerima']) && $data['idPenerima'] == 14)) {
		return true;
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   'Dear ' . $data['namaPenerima'] . ', Anda mendapatkan Tiket: ' . $data['kodeTiket'] . ' dengan Subjek ' . $data['subject'] .
		' Segera periksa detail tiket anda di https://helpdesk.visiyosindo.id Terima Kasih';
	sendWa($dataWa);
	return true;
}

function waTiketOpen($data)
{
	// Nonaktifkan notifikasi tiketing untuk Ricky Arindi
	if ((!empty($data['namaPenerima']) && (stripos($data['namaPenerima'], 'Ricky') !== false || stripos($data['namaPenerima'], 'Arindi') !== false)) || (!empty($data['idPenerima']) && $data['idPenerima'] == 14)) {
		return true;
	}

	$dataWa['devId']    = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];

	// [MODIFIKASI PESAN]
	$dataWa['pesan']    =   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0AAnda mendapatkan Tiket :' .
		'%0AKode   : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0A_Nama Pelanggan : *' . $data['namaPelanggan'] . '*_' . // <--- TAMBAHAN
		'%0A%0ASegera periksa detail tiket anda di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waTiketOpenGroup($data)
{
	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['groupPenerima'];

	$namaCp = isset($data['nama_cp']) ? urldecode($data['nama_cp']) : '-';
	$nomerCp = isset($data['nomer_cp']) ? urldecode($data['nomer_cp']) : '-';
	$deskripsi = isset($data['deskripsi']) ? urldecode($data['deskripsi']) : '-';
	$namaPelanggan = isset($data['namaPelanggan']) ? urldecode($data['namaPelanggan']) : '-';
	$subject = isset($data['subject']) ? urldecode($data['subject']) : '-';
	$teknisi = isset($data['namaPenerima']) ? $data['namaPenerima'] : '-';

	$dataWa['pesan']	=   '*Notifikasi Job Ticketing (Dispatch)*' .
		'%0A%0ATiket Baru telah di-Dispatch ke Teknisi :' .
		'%0A%0AKode Tiket : ' . $data['kodeTiket'] .
		'%0ASubjek     : ' . $subject .
		'%0APelanggan  : *' . $namaPelanggan . '*' .
		'%0ANama CP    : ' . $namaCp .
		'%0ANomor CP   : ' . $nomerCp .
		'%0ATeknisi    : *' . $teknisi . '*' .
		'%0A%0ADeskripsi   : ' . $deskripsi .
		'%0A%0ASegera periksa detail tiket di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}

function waTiketGroup($data)
{
	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['groupPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear Customer Relation Officer' .
		',%0A%0A' . $data['namaPengaju'] . ' ' . $data['melakukan'] . '  untuk Tiket :' .
		'%0AKode  : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0A%0ASegera periksa detail tiket ' . $data['detailTiket'] . ' Tiket di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}

function waTiketGroupNew($data)
{
	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['groupPenerima'];

	// Tambahkan response time jika tersedia
	$infoResponseTime = '';
	if (isset($data['responseTime']) && !empty($data['responseTime'])) {
		$infoResponseTime = '%0AResponse Time: ' . $data['responseTime'];
	}
	if (isset($data['duration']) && !empty($data['duration'])) {
		$infoResponseTime .= '%0ADurasi Tiket: ' . $data['duration'];
	}

	$dataWa['pesan']	=   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear Customer Relation Officer' .
		',%0A%0A' . $data['namaPengaju'] . ' ' . $data['melakukan'] . '  untuk Tiket :' .
		'%0AKode  : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0AKeterangan: ' . $data['ketPeker'] .
		'%0ALink: ' . $data['linkBukti'] .
		$infoResponseTime .
		'%0A%0ASegera periksa detail tiket ' . $data['detailTiket'] . ' Tiket di https://office.visiyosindo.id/tiket/show/dashboard' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}

function waTiketAjuVisit($data)
{
	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= '0895410953259';
	$dataWa['pesan']	=   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear General Affair' .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan visit untuk Tiket :' .
		'%0AKode  : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0A%0ASegera periksa detail tiket dan terbitkan surat dinas di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waTiketPertama($data)
{
	// Nonaktifkan notifikasi tiketing untuk Ricky Arindi
	if ((!empty($data['namaPenerima']) && (stripos($data['namaPenerima'], 'Ricky') !== false || stripos($data['namaPenerima'], 'Arindi') !== false)) || (!empty($data['idPenerima']) && $data['idPenerima'] == 14)) {
		return true;
	}

	$dataWa['devId']    = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];

	// [MODIFIKASI PESAN]
	$dataWa['pesan']    =   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0AAnda mendapatkan Tiket untuk di Dispath ke teknisi yang bersangkutan :' .
		'%0AKode   : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0A_Nama Pelanggan : *' . $data['namaPelanggan'] . '*_' .
		'%0A%0ASegera Dispath tiket anda di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

//Uji Coba Notif Update
function waTiketLogUpdate($data)
{
	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= '081261457547';

	// Tambahkan response time jika tersedia
	$infoResponseTime = '';
	if (isset($data['responseTime']) && !empty($data['responseTime'])) {
		$infoResponseTime = '%0AResponse Time: ' . $data['responseTime'];
	}
	if (isset($data['duration']) && !empty($data['duration'])) {
		$infoResponseTime .= '%0ADurasi Tiket: ' . $data['duration'];
	}

	$dataWa['pesan']	=   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear Customer Relation Officer' .
		',%0A%0A' . $data['namaPengaju'] . ' melakukan update untuk Tiket :' .
		'%0AKode  : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		$infoResponseTime .
		'%0A%0ADetail Log Tiket cek di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waTiketTerbitSudin($data)
{
	// Nonaktifkan notifikasi tiketing untuk Ricky Arindi
	if ((!empty($data['namaPenerima']) && (stripos($data['namaPenerima'], 'Ricky') !== false || stripos($data['namaPenerima'], 'Arindi') !== false)) || (!empty($data['idPenerima']) && $data['idPenerima'] == 14)) {
		return true;
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0ASurat Dinas anda untuk Tiket :' .
		'%0AKode   : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0ASudah diterbitkan.' .
		'%0A%0ASegera periksa surat dinas dan detail tiket anda di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waTiketAjuBiaya($data)
{
	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear Finance Staff' .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan biaya untuk Tiket :' .
		'%0AKode  : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0A%0ASegera periksa detail tiket dan setujui pembiayaan dinas di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waTiketSetujuBiaya($data)
{
	// Nonaktifkan notifikasi tiketing untuk Ricky Arindi
	if ((!empty($data['namaPenerima']) && (stripos($data['namaPenerima'], 'Ricky') !== false || stripos($data['namaPenerima'], 'Arindi') !== false)) || (!empty($data['idPenerima']) && $data['idPenerima'] == 14)) {
		return true;
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0APengajuan biaya anda untuk Tiket :' .
		'%0AKode  : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0ASudah disetujui.' .
		'%0A%0ASegera periksa detail tiket di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waTiketAjuLaporan($data)
{
	$dataGa['devId']	= hostWa('2');
	$dataGa['penerima']	= '081261457547';
	$dataGa['pesan']	=   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear Customer Relation Officer' .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan laporan akhir untuk Tiket :' .
		'%0AKode  : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0A%0ASegera periksa detail tiket dan lakukan penutupan terhadap tiket terkait di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';

	if ($data['cek'] == 1) {
		$dataFi['devId']	= hostWa('2');
		$dataFi['penerima']	= $data['noPenerima2'];
		$dataFi['pesan']	=   '*Notifikasi Job Ticketing*' .
			'%0A%0ADear Finance Staff' .
			',%0A%0A' . $data['namaPengaju'] . ' mengajukan laporkan biaya untuk Tiket :' .
			'%0AKode  : ' . $data['kodeTiket'] .
			'%0ASubjek: ' . $data['subject'] .
			'%0A%0ASegera periksa detail tiket dan setujui laporan biaya di https://office.visiyosindo.id' .
			'%0A%0ATerima Kasih';
		sendWa($dataFi);
	}

	sendWa($dataGa);
	return true;
}

function waTiketGantiPIC($data)
{
	// Nonaktifkan notifikasi tiketing untuk Ricky Arindi
	$isRicky1 = ((!empty($data['idPenerima1']) && $data['idPenerima1'] == 14) || (!empty($data['nama1']) && (stripos($data['nama1'], 'Ricky') !== false || stripos($data['nama1'], 'Arindi') !== false)));
	$isRicky2 = ((!empty($data['idPenerima2']) && $data['idPenerima2'] == 14) || (!empty($data['nama2']) && (stripos($data['nama2'], 'Ricky') !== false || stripos($data['nama2'], 'Arindi') !== false)));

	$data1['devId']	    = hostWa('2');
	$data1['penerima']	= $data['noPenerima1'];
	$data1['pesan']	    =   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear ' . $data['nama1'] .
		',%0A%0ATiket anda dengan detail:' .
		'%0AKode  : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0A%0ADipindahkan kepada ' . $data['nama2'] .
		'%0A%0ASegera periksa detail tiket terkait di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';

	$data2['devId']	    = hostWa('2');
	$data2['penerima']	= $data['noPenerima2'];
	$data2['pesan']	    =   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear ' . $data['nama2'] .
		',%0A%0ATiket dengan detail:' .
		'%0AKode  : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0A%0ADipindahkan dari ' . $data['nama1'] . ' kepada anda' .
		'%0A%0ASegera periksa detail tiket terkait di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	if (!$isRicky1) {
		sendWa($data1);
	}
	if (!$isRicky2) {
		sendWa($data2);
	}
	return true;
}

function waTiketMultiPicKetua($data)
{
	// Nonaktifkan notifikasi tiketing untuk Ricky Arindi
	if ((!empty($data['namaKetua']) && (stripos($data['namaKetua'], 'Ricky') !== false || stripos($data['namaKetua'], 'Arindi') !== false)) || (!empty($data['idKetua']) && $data['idKetua'] == 14)) {
		return true;
	}

	$dataKetua['devId']	    = hostWa('2');
	$dataKetua['penerima']	= $data['noPenerima'];
	$dataKetua['pesan']	    =   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear ' . $data['namaKetua'] .
		',%0A%0AAnda mendapatkan Tiket :' .
		'%0AKode  : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0A%0ADengan PIC Support:' .
		$data['pic_support'] .
		'%0A%0ASegera periksa detail tiket anda di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWa($dataKetua);
	return true;
}

function waTiketMultiPicSupport($data)
{
	// Nonaktifkan notifikasi tiketing untuk Ricky Arindi
	if ((!empty($data['namaSupport']) && (stripos($data['namaSupport'], 'Ricky') !== false || stripos($data['namaSupport'], 'Arindi') !== false)) || (!empty($data['idSupport']) && $data['idSupport'] == 14)) {
		return true;
	}

	$dataSupport['devId']	= hostWa('2');
	$dataSupport['penerima'] = $data['noPenerima'];
	$dataSupport['pesan']	=   '*Notifikasi Job Ticketing*' .
		'%0A%0ADear ' . $data['namaSupport'] .
		',%0A%0AAnda mendapatkan Tiket :' .
		'%0AKode  : ' . $data['kodeTiket'] .
		'%0ASubjek: ' . $data['subject'] .
		'%0A%0AYang diketuai oleh:' .
		'%0A- ' . $data['namaKetua'] .
		'%0A%0ASegera hubungi ' . $data['namaKetua'] . ' untuk informasi lebih lengkap' .
		'%0A%0ATerima Kasih';
	sendWa($dataSupport);
	return true;
}

//WA CP Customer
function waTiketOpenToCust($data)
{
	$datapesan['devId']	    = hostWa('2');
	$datapesan['penerima']  = $data['noCpCustomer'];
	$datapesan['pesan']	    =   '*' . 'Halo ' . $data['cpCustomer'] . '*' .
		'%0A%0AAduan anda terkait ' . $data['mesin'] . ' di ' . $data['customer'] .
		'%0ATelah kami proses dengan detail:' .
		'%0ATiket  : ' . $data['kodeTiket'] .
		'%0ATeknisi: ' . $data['pic'] .
		'%0A%0AKami meminta kesediaan anda untuk menunggu' .
		'%0ATeknisi kami akan menghubungi dengan segera' .
		'%0A%0A' . '*Jam Pelayanan*' .
		'%0A' . '*Senin-Jumat 08:30 - 17:00*' .
		'%0A' . '*Sabtu 08:30 - 13:00*' .
		'%0A%0A' . '*Salam Hangat*' .
		'%0A*PT. VISI YOSINDO MEDIKAL*';
	sendWa($datapesan);
	return true;
}

function waTiketGantiPicToCust($data)
{
	$datapesan['devId']	    = hostWa('2');
	$datapesan['penerima']  = $data['noCpCustomer'];
	$datapesan['pesan']	    =   '*' . 'Halo ' . $data['cpCustomer'] . '*' .
		'%0A%0AAduan anda terkait ' . $data['mesin'] . ' di ' . $data['customer'] .
		'%0ADengan detail:' .
		'%0ATiket  : ' . $data['kodeTiket'] .

		'%0ATeknisi: ' . $data['pic'] .
		'%0A%0AKami meminta kesediaan anda untuk menunggu' .
		'%0ATeknisi kami akan menghubungi dengan segera' .
		'%0A%0A' . '*Jam Pelayanan*' .
		'%0A' . '*Senin-Jumat 08:30 - 17:00*' .
		'%0A' . '*Sabtu 08:30 - 13:00*' .
		'%0A%0A' . '*Salam Hangat*' .
		'%0A*PT. VISI YOSINDO MEDIKAL*';
	sendWa($datapesan);
	return true;
}

function waTiketCloseToCust($data)
{
	$datapesan['devId']	    = hostWa('2');
	$datapesan['penerima']  = $data['noCpCustomer'];
	$datapesan['pesan']	    =   '*' . 'Halo ' . $data['cpCustomer'] . '*' .
		'%0A%0AAduan anda terkait ' . $data['mesin'] . ' di ' . $data['customer'] .
		'%0ATelah kami proses dengan detail:' .
		'%0ATiket  : ' . $data['kodeTiket'] .

		'%0ATeknisi: ' . $data['pic'] .
		'%0A%0AKami meminta kesediaan anda untuk menunggu' .
		'%0ATeknisi kami akan menghubungi dengan segera' .
		'%0A%0A' . '*Jam Pelayanan*' .
		'%0A' . '*Senin-Jumat 08:30 - 17:00*' .
		'%0A' . '*Sabtu 08:30 - 13:00*' .
		'%0A%0A' . '*Salam Hangat*' .
		'%0A*PT. VISI YOSINDO MEDIKAL*';
	sendWa($datapesan);
	return true;
}
function waSuratAprovAllToKaryawan($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = getSuratDetailUrl($data);

	$dataWa['devId'] = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan'] = '*Anda mendapatkan Surat Peringatan*' .
		'%0A%0ADetail Surat :' .
		'%0A%0ASurat Peringatan : ' . $data['namaSurat'] .
		'%0AKode Surat: ' . $data['kodeSurat'] .
		'%0APerihal: ' . $data['perihal'] .
		'%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0AMohon segera periksa detail surat pada ' . $linkUrl . ' dan hubungi GA jika diperlukan.' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waSuratAprovAllSpKar($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$dataWa['devId'] = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan'] = '*Anda mendapatkan Surat Peringatan*' .
		'%0A%0ADetail Surat :' .
		'%0A%0ASurat Peringatan : ' . $data['namaSurat'] .
		'%0AKode Surat: ' . $data['kodeSurat'] .
		'%0APerihal: ' . $data['perihal'] .
		'%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0AMohon segera periksa detail surat pada https://office.visiyosindo.id/surat/print_page/sp/' . $data['link'] . ' dan hubungi GA jika diperlukan.' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waApprovSpKardonal($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$dataWa['devId'] = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan'] = '*Notifikasi Surat Peringatan*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaSP'] . ' mendapatkan *Surat Peringatan*' .
		'%0AKode Surat: ' . $data['kodeSurat'] .
		$data['perihal'] .
		'%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0AMohon segera periksa detail surat pada https://office.visiyosindo.id/surat/print_page/sp/' . $data['link'] . ' dan hubungi GA jika diperlukan.' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waSuratAprovAllKeterangan($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$dataWa['devId'] = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan'] = '*Anda mendapatkan Surat Keterangan Bekerja*' .
		'%0A%0ADetail Surat :' .
		'%0A%0ASurat : ' . $data['namaSurat'] .
		'%0AKode Surat: ' . $data['kodeSurat'] .
		'%0APerihal: ' . $data['perihal'] .
		'%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0AMohon segera periksa detail surat pada https://office.visiyosindo.id/surat/print_page/keterangan/' . $data['link'] . ' dan hubungi GA jika diperlukan.' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waSuratAprovAllSkors($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$dataWa['devId'] = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan'] = '*Anda mendapatkan Surat Skorsing*' .
		'%0A%0ADetail Surat :' .
		'%0AKode Surat: ' . $data['kodeSurat'] .
		'%0APerihal: ' . $data['perihal'] .
		'%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0AMohon segera periksa detail surat pada https://office.visiyosindo.id/surat_new/print_page/spi/' . $data['link'] . ' dan hubungi GA jika diperlukan.' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}


function waEvaluasi($data)
{
	$dataWa['devId']    = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	if (!empty($data['idPenerima1'])) {
		$dataWa['idPenerima1'] = $data['idPenerima1'];
	}

	$namaSurat    = urldecode($data['namaSurat'] ?? 'Evaluasi Pegawai');
	$namaPenerima = urldecode($data['namaPenerima'] ?? '');
	$namaPengaju  = urldecode($data['namaPengaju'] ?? 'HRD');
	$namaPegawai  = urldecode($data['namaPegawai'] ?? '');
	$smt          = urldecode($data['smt'] ?? '');
	$tahun        = urldecode($data['tahun'] ?? '');
	$link         = urldecode($data['link'] ?? '');

	$dataWa['pesan'] = "*Notifikasi " . $namaSurat . "*\n\n" .
		"Dear " . $namaPenerima . ",\n\n" .
		$namaPengaju . " meminta Anda untuk mengisi penilaian " . $namaSurat . " :\n" .
		"• Nama Pegawai : " . $namaPegawai . "\n" .
		"• Periode      : Semester " . $smt . " Tahun " . $tahun . "\n\n" .
		"Mohon segera periksa detail " . $namaSurat . " pada link berikut:\n" .
		"https://office.visiyosindo.id/evaluasi/show/detail/penilaian/" . $link . "\n\n" .
		"Terima Kasih.\n_Sistem Office PT Visi Yosindo Medikal_";

	return sendWa($dataWa);
}

function waEvaluasiSimpan($data)
{

	$dataWa['devId'] = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' selesai mengisi nilai ' . $data['namaSurat'] .
		' :%0ANama Pegawai    : ' . $data['namaPegawai'] .
		'%0APeriode : Semester ' . $data['smt'] . '  Tahun ' . $data['tahun'] .

		'%0A%0AMohon segera periksa detail ' . $data['namaSurat'] . ' pada https://office.visiyosindo.id/evaluasi/show/detail/evaluasi/' . $data['link'] .
		'%0A%0ATerima Kasih';

	sendWa($dataWa);
	return true;
}


function waLaporan($data)
{

	$dataWa['devId'] = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' meminta anda untuk mengisi Nilai ' . $data['namaSurat'] .
		' :%0ANama Pegawai    : ' . $data['namaPegawai'] .
		'%0APeriode : ' . $data['startDate'] . ' sampai ' . $data['endDate'] .

		'%0A%0AMohon segera periksa detail ' . $data['namaSurat'] . ' pada https://office.visiyosindo.id/laporan/show/detail/my_detail_nilai/' . $data['link'] .
		'%0A%0ATerima Kasih';

	sendWa($dataWa);
	return true;
}

function waLaporanRev2($data)
{

	$dataWa['devId'] = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' meminta anda untuk mengisi Nilai ' . $data['namaSurat'] .
		' :%0ANama Pegawai    : ' . $data['namaPegawai'] .
		'%0APeriode : ' . $data['startDate'] . ' sampai ' . $data['endDate'] .

		'%0A%0AMohon segera periksa detail ' . $data['namaSurat'] . ' pada https://office.visiyosindo.id/laporan/show/detail/my_detail_nilai_rev2/' . $data['link'] .
		'%0A%0ATerima Kasih';

	sendWa($dataWa);
	return true;
}

function waLaporanSelesai($data)
{

	$dataWa['devId'] = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' selesai mengisi nilai ' . $data['namaSurat'] .
		' :%0ANama Pegawai    : ' . $data['namaPegawai'] .
		'%0APeriode : ' . $data['startDate'] . ' sampai ' . $data['endDate'] .

		'%0A%0AMohon segera periksa detail ' . $data['namaSurat'] . ' pada https://office.visiyosindo.id/laporan/show/detail/laporan_detail/' . $data['link'] .
		'%0A%0ATerima Kasih';

	sendWa($dataWa);
	return true;
}

function waLaporanSelesaiRev2($data)
{

	$dataWa['devId'] = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' selesai mengisi nilai ' . $data['namaSurat'] .
		' :%0ANama Pegawai    : ' . $data['namaPegawai'] .
		'%0APeriode : ' . $data['startDate'] . ' sampai ' . $data['endDate'] .

		'%0A%0AMohon segera periksa detail ' . $data['namaSurat'] . ' pada https://office.visiyosindo.id/laporan/show/detail/laporan_detail_rev2/' . $data['link'] .
		'%0A%0ATerima Kasih';

	sendWa($dataWa);
	return true;
}


function waSuratAprovAllToKaryawanTugas($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = getSuratDetailUrl($data);

	$dataWa['devId'] = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan'] = '*Anda mendapatkan Surat Tugas*' .
		'%0A%0ADetail Surat:' .
		'%0A%0AJenis Surat : ' . $data['namaSurat'] .
		'%0ANama Penerima: ' . $data['namaPenerima'] .
		'%0ANama Pengaju: ' . $data['namaPengaju'] .
		'%0AKode Surat: ' . $data['kodeSurat'] .
		'%0APerihal: ' . $data['perihal'] .
		'%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0AMohon segera periksa detail surat pada ' . $linkUrl . ' dan hubungi Legal/HR jika diperlukan.' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waSuratAprovAllToKaryawanEngineer($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$dataWa['devId'] = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan'] = '*Notifikasi ' . $data['namaSurat'] . '*' .
		'%0A%0ADear *Kardonal*, bawahan Anda mendapatkan :' .
		'%0A%0AJenis Surat : ' . $data['namaSurat'] .
		'%0ANama Penerima: ' . $data['namaPenerima'] .
		'%0ANama Pengaju: ' . $data['namaPengaju'] .
		'%0AKode Surat: ' . $data['kodeSurat'] .
		'%0APerihal: ' . $data['perihal'] .
		'%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0AMohon segera periksa detail surat pada https://office.visiyosindo.id/' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
// notif surat -----------------------------------------------------------------------------------------------------------------------------------------------------
//----------------------------------------------------------------------------------------------------------------------------------------------------------------------		
function cekPerihal($param)
{
	if ($param != "") {
		$param = '%0A_Perihal : ' . $param . '_';
	} else {
		$param = "";
	}
	return $param;
}

function cekLink($param)
{
	if ($param != "") {
		$param = '%0A_Link : ' . $param . '_';
	} else {
		$param = "";
	}
	return $param;
}

function cekTtd($param)
{
	if ($param != "") {
		$param = '%0A-' . $param;
	} else {
		$param = "";
	}
	return $param;
}

function getSuratDetailUrl($data)
{
	if (isset($data['link']) && !empty($data['link'])) {
		if (strpos($data['link'], 'http://') === 0 || strpos($data['link'], 'https://') === 0) {
			return $data['link'];
		}
		if (strpos($data['link'], '/') !== false) {
			return 'https://office.visiyosindo.id/' . ltrim($data['link'], '/');
		}
	}

	if (isset($data['urlNotif']) && !empty($data['urlNotif'])) {
		if (strpos($data['urlNotif'], 'http://') === 0 || strpos($data['urlNotif'], 'https://') === 0) {
			return $data['urlNotif'];
		}
		if (strpos($data['urlNotif'], '/') !== false) {
			return 'https://office.visiyosindo.id/' . ltrim($data['urlNotif'], '/');
		}
	}

	if (isset($data['url']) && !empty($data['url'])) {
		if (strpos($data['url'], 'http://') === 0 || strpos($data['url'], 'https://') === 0) {
			return $data['url'];
		}
		if (strpos($data['url'], '/') !== false) {
			return 'https://office.visiyosindo.id/' . ltrim($data['url'], '/');
		}
	}

	if (isset($data['idBA']) && !empty($data['idBA'])) {
		return 'https://office.visiyosindo.id/surat_part_two/show/detail/ba/' . $data['idBA'];
	}

	$id = null;
	if (isset($data['id']) && !empty($data['id'])) {
		$id = $data['id'];
	} else if (isset($data['idSurat']) && !empty($data['idSurat'])) {
		$id = $data['idSurat'];
	} else if (isset($data['id_srt']) && !empty($data['id_srt'])) {
		$id = $data['id_srt'];
	} else if (isset($data['link']) && is_numeric($data['link'])) {
		$id = $data['link'];
	}

	$kode = isset($data['kodeSurat']) ? trim(urldecode($data['kodeSurat'])) : (isset($data['kode']) ? trim(urldecode($data['kode'])) : '');
	$nama = isset($data['namaSurat']) ? strtolower(trim(urldecode($data['namaSurat']))) : '';
	$kodeUpper = strtoupper($kode);

	// Jika $id belum ada tapi ada kode, query database untuk mendapatkan ID surat
	if (empty($id) && !empty($kode) && function_exists('get_instance')) {
		$ci = &get_instance();
		if (isset($ci->db)) {
			if (strpos($kodeUpper, '/S.APP/WHS/') !== false || strpos($nama, 'expedisi') !== false || strpos($nama, 'ekspedisi') !== false) {
				$row = $ci->db->select('id')->from('surat_aprv')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/S.APP/DIR/') !== false || strpos($kodeUpper, '/APPDIR/') !== false || strpos($nama, 'approval director') !== false) {
				$row = $ci->db->select('id')->from('approval_director')->where('kode', $kode)->limit(1)->get()->row();
				if (empty($row)) {
					$row = $ci->db->select('id')->from('surat_direksi')->where('kode', $kode)->limit(1)->get()->row();
				}
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/STA/') !== false || strpos($kodeUpper, '/STFP/') !== false || strpos($kodeUpper, '/STP/') !== false) {
				$row = $ci->db->select('id_serah')->from('surat_serah')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id_serah; }
			} else if (strpos($kodeUpper, '/AHK/') !== false) {
				$row = $ci->db->select('id_approval')->from('surat_approval')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id_approval; }
			} else if (strpos($kodeUpper, '/SPP/') !== false || strpos($kodeUpper, '/FPP/') !== false) {
				$row = $ci->db->select('id')->from('surat_permintaan_pembayaran')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/PBOK/') !== false) {
				$row = $ci->db->select('id_pbok')->from('surat_pbok')->where('kode_pbok', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id_pbok; }
			} else if (strpos($kodeUpper, '/PB/') !== false || strpos($kodeUpper, '/BD/') !== false) {
				$row = $ci->db->select('id_pb')->from('surat_biaya_dinas')->where('kode_pb', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id_pb; }
			} else if (strpos($kodeUpper, '/PKK/') !== false || strpos($kodeUpper, '/PKE/') !== false) {
				$row = $ci->db->select('id_pkk')->from('surat_pkk')->where('kode_pkk', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id_pkk; }
			} else if (strpos($kodeUpper, '/PPPA/') !== false || strpos($kodeUpper, '/PPA/') !== false) {
				$row = $ci->db->select('id_ppa')->from('surat_ppa')->where('kode_ppa', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id_ppa; }
			} else if (strpos($kodeUpper, '/GC/') !== false || strpos($kodeUpper, '/GJ/') !== false) {
				$row = $ci->db->select('id')->from('surat_gojek_corp')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/SPD/MKT/') !== false || strpos($kodeUpper, '/SPD/TKN/') !== false || strpos($kodeUpper, '/SPD/KRY/') !== false || strpos($kodeUpper, '/PD/KYW/') !== false || strpos($kodeUpper, '/PD/') !== false) {
				$row = $ci->db->select('id_pd')->from('surat_pd')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id_pd; }
			} else if (strpos($kodeUpper, '/SPD/HRGA/') !== false || strpos($kodeUpper, '/SD/') !== false || strpos($kodeUpper, '/PDD/') !== false) {
				$row = $ci->db->select('id')->from('surat_pd_dinas')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/APRVL/CRO/') !== false || strpos($kodeUpper, '/PO/') !== false) {
				$row = $ci->db->select('id')->from('surat_po')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/PPKK/') !== false || strpos($kodeUpper, '/PK/') !== false) {
				$row = $ci->db->select('id')->from('surat_kendaraan')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/FP/') !== false) {
				$row = $ci->db->select('id')->from('approval_faktur_pajak')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/SKORSING/') !== false || strpos($kodeUpper, '/SKORS/') !== false) {
				$row = $ci->db->select('id')->from('surat_skorsing')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/BA/') !== false) {
				$row = $ci->db->select('id')->from('surat_berita_acara')->where('kode_ba', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/CUTI/') !== false) {
				$row = $ci->db->select('id')->from('surat_cuti_tahunan')->where('kode_cuti', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/IZIN/') !== false || strpos($kodeUpper, '/IJK/') !== false) {
				$row = $ci->db->select('id')->from('surat_izin_jam_kerja')->where('kode_ijk', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/MR/') !== false) {
				$row = $ci->db->select('id')->from('meeting_room')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			} else if (strpos($kodeUpper, '/KG/') !== false || strpos($kodeUpper, '/LKG/') !== false) {
				$row = $ci->db->select('id')->from('surat_kunjungan_gudang')->where('kode', $kode)->limit(1)->get()->row();
				if (!empty($row)) { $id = $row->id; }
			}
		}
	}

	if (!empty($id)) {
		// 1. Surat Modul Baru (Surat_new.php)
		if (strpos($kodeUpper, '/S.APP/WHS/') !== false || strpos($nama, 'expedisi') !== false || strpos($nama, 'ekspedisi') !== false) {
			return 'https://office.visiyosindo.id/surat_new/show/detail/appeks/' . $id;
		}
		if (strpos($kodeUpper, '/S.APP/DIR/') !== false || strpos($kodeUpper, '/APPDIR/') !== false || strpos($nama, 'approval director') !== false) {
			return 'https://office.visiyosindo.id/surat_new/show/detail/appdir/' . $id;
		}
		if (strpos($kodeUpper, '/STA/') !== false || strpos($nama, 'serah terima aset') !== false) {
			return 'https://office.visiyosindo.id/surat_new/show/detail/sta/' . $id;
		}
		if (strpos($kodeUpper, '/STFP/') !== false || strpos($nama, 'fasilitas perusahaan') !== false || strpos($nama, 'fisik perlengkapan') !== false) {
			return 'https://office.visiyosindo.id/surat_new/show/detail/stfp/' . $id;
		}
		if (strpos($kodeUpper, '/STP/') !== false || strpos($nama, 'serah terima pekerjaan') !== false || strpos($nama, 'serah terima peralatan') !== false) {
			return 'https://office.visiyosindo.id/surat_new/show/detail/stp/' . $id;
		}
		if (strpos($kodeUpper, '/SPI/') !== false || strpos($nama, 'perintah instalasi') !== false) {
			return 'https://office.visiyosindo.id/surat_new/show/detail/spi/' . $id;
		}
		if (strpos($kodeUpper, '/APRVL/CRO/') !== false || strpos($kodeUpper, '/PO/') !== false || strpos($nama, 'approval po') !== false || strpos($nama, 'purchase order') !== false) {
			return 'https://office.visiyosindo.id/surat_new/show/detail/po/' . $id;
		}
		if (strpos($kodeUpper, '/PPKK/') !== false || strpos($kodeUpper, '/PK/') !== false || strpos($nama, 'peminjaman kendaraan') !== false || strpos($nama, 'penggunaan kendaraan') !== false || strpos($nama, 'kendaraan') !== false) {
			return 'https://office.visiyosindo.id/surat_new/show/detail/kendaraan/' . $id;
		}
		if (strpos($kodeUpper, '/FP/') !== false || strpos($nama, 'faktur pajak') !== false || strpos($nama, 'approval pajak') !== false) {
			return 'https://office.visiyosindo.id/surat_new/show/detail/app_pajak/' . $id;
		}
		if (strpos($kodeUpper, '/SKORSING/') !== false || strpos($kodeUpper, '/SKORS/') !== false || strpos($nama, 'skorsing') !== false) {
			return 'https://office.visiyosindo.id/surat_new/show/detail/skorsing/' . $id;
		}

		// 2. Surat Modul Part Two (Surat_part_two.php)
		if (strpos($kodeUpper, '/BA/') !== false || strpos($nama, 'berita acara') !== false) {
			return 'https://office.visiyosindo.id/surat_part_two/show/detail/ba/' . $id;
		}
		if (strpos($kodeUpper, '/MR/') !== false || strpos($nama, 'meeting') !== false) {
			return 'https://office.visiyosindo.id/surat_part_two/show/detail/meetingroom/' . $id;
		}
		if (strpos($kodeUpper, '/CUTI/') !== false || strpos($nama, 'cuti') !== false) {
			if (strpos($kodeUpper, 'SGM') !== false || strpos($nama, 'sgm') !== false) {
				return 'https://office.visiyosindo.id/surat_part_two/show/detail/cuti_sgm/' . $id;
			}
			return 'https://office.visiyosindo.id/surat_part_two/show/detail/cuti/' . $id;
		}
		if (strpos($kodeUpper, '/IZIN/') !== false || strpos($kodeUpper, '/IJK/') !== false || strpos($nama, 'jam kerja') !== false || strpos($nama, 'meninggalkan') !== false || strpos($nama, 'izin') !== false) {
			if (strpos($kodeUpper, 'SGM') !== false || strpos($nama, 'sgm') !== false) {
				if (strpos($nama, 'meninggalkan') !== false) {
					return 'https://office.visiyosindo.id/surat_part_two/show/detail/izin_meninggalkan_sgm/' . $id;
				}
				return 'https://office.visiyosindo.id/surat_part_two/show/detail/izin_jam_kerja_sgm/' . $id;
			}
			if (strpos($nama, 'meninggalkan') !== false) {
				return 'https://office.visiyosindo.id/surat_part_two/show/detail/izin_meninggalkan/' . $id;
			}
			return 'https://office.visiyosindo.id/surat_part_two/show/detail/izin_jam_kerja/' . $id;
		}

		// 3. Surat Modul Utama (Surat.php)
		if (strpos($kodeUpper, '/SPP/') !== false || strpos($kodeUpper, '/FPP/') !== false || strpos($nama, 'permintaan pembayaran') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/spp/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/PBOK/') !== false || strpos($nama, 'operasional kantor') !== false || strpos($nama, 'operasional kas') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/pbok/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/PKE/') !== false || strpos($kodeUpper, 'ETOLL') !== false || (strpos($nama, 'klaim kas') !== false && strpos($nama, 'toll') !== false)) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/pkketoll/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/PKK/') !== false || strpos($nama, 'klaim kas') !== false || strpos($nama, 'kasbon kurir') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/pkk/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/PPPA/') !== false || strpos($kodeUpper, '/PPA/') !== false || strpos($nama, 'pemeliharaan aset') !== false || strpos($nama, 'pembelian dan pemeliharaan') !== false || strpos($nama, 'pembayaran awal') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/ppa/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/GC/') !== false || strpos($kodeUpper, '/GJ/') !== false || strpos($nama, 'gojek') !== false || strpos($nama, 'grab') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/gc/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/KG/') !== false || strpos($kodeUpper, '/LKG/') !== false || strpos($nama, 'kunjungan gudang') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/kg/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/AHK/') !== false || strpos($nama, 'approval harga') !== false || strpos($nama, 'surat approval') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/approval/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/SPD/MKT/') !== false || (strpos($kodeUpper, '/PD/') !== false && strpos($nama, 'marketing') !== false) || strpos($nama, 'dinas marketing') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/pd/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/SPD/TKN/') !== false || strpos($kodeUpper, '/PDT/') !== false || strpos($nama, 'dinas teknisi') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/pd_teknisi/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/SPD/KRY/') !== false || strpos($kodeUpper, '/PD/KYW/') !== false || strpos($kodeUpper, '/PDK/') !== false || strpos($nama, 'dinas karyawan') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/pd_karyawan/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/SPD/HRGA/') !== false || strpos($kodeUpper, '/SD/') !== false || strpos($kodeUpper, '/PDD/') !== false || strpos($nama, 'pertanggungjawaban dinas') !== false || strpos($nama, 'surat dinas') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/sd/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/PB/') !== false || strpos($kodeUpper, '/BD/') !== false || strpos($nama, 'perjalanan dinas') !== false || strpos($nama, 'biaya dinas') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/PB/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/SP/') !== false || strpos($nama, 'peringatan') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/surat_peringatan/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/STG/') !== false || strpos($kodeUpper, '/ST/') !== false || strpos($nama, 'surat tugas') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/st/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/SK.DIR/HRGA/SGM/') !== false) {
			return 'https://office.visiyosindo.id/skd_sgm/detail/' . $id;
		}
		if (strpos($kodeUpper, '/SK.DIR/') !== false || strpos($kodeUpper, '/SKD/') !== false || strpos($nama, 'keputusan direksi') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/skd/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/S.RKM/') !== false || strpos($kodeUpper, '/REKOM/') !== false || strpos($nama, 'rekomendasi') !== false) {
			return 'https://office.visiyosindo.id/surat/show/detail_surat/rekom/' . $id . '/1';
		}
		if (strpos($kodeUpper, '/S.KET/') !== false || strpos($kodeUpper, '/KET/') !== false || strpos($nama, 'keterangan') !== false) {
			if (strpos($kodeUpper, 'PKU') !== false || strpos($nama, 'paklaring') !== false) {
				return 'https://office.visiyosindo.id/surat_part_two/show/detail/paklaring/' . $id;
			}
			return 'https://office.visiyosindo.id/surat/show/detail_surat/keterangan/' . $id . '/1';
		}
	}

	return "https://office.visiyosindo.id";
}

function waSuratOpen($data)
{
	$data['perihal']    = cekPerihal($data['perihal']);
	$linkUrl            = getSuratDetailUrl($data);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
	$dataWa['inbox_link'] = $linkUrl;
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan ' . $data['namaSurat'] .
		':%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ASegera periksa detail surat dan lakukan persetujuan pada ' . $linkUrl .
		'%0A%0ATerima Kasih%0A_Sistem Office PT Visi Yosindo Medikal_';
	sendWa($dataWa);
	return true;
}


function waSuratOpenLink($data)
{
	$data['perihal']    = cekPerihal($data['perihal']);
	$linkUrl            = getSuratDetailUrl($data);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
	$dataWa['inbox_link'] = $linkUrl;
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan ' . $data['namaSurat'] .
		':%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ASegera periksa detail surat dan lakukan persetujuan pada ' . $linkUrl .
		'%0A%0ATerima Kasih%0A_Sistem Office PT Visi Yosindo Medikal_';
	sendWa($dataWa);
	return true;
}

function waSuratOpenApproval($data)
{
	$data['perihal']    = cekPerihal($data['perihal']);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan ' . $data['namaSurat'] . ' produk *UKES, UPAR atau TLD* ' .
		':%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ASegera periksa detail surat pada https://office.visiyosindo.id/surat/show/detail_surat/approval/' . $data['link'] .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waSuratOpenGroup($data)
{
	$data['perihal']    = cekPerihal($data['perihal']);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan ' . $data['namaSurat'] .
		':%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ASegera periksa detail surat dan lakukan persetujuan pada ' . $data['url'] .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}


function waDokumenGroup($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *' . $data['status'] . '* ' . $data['namaSurat'] .
		':%0A_Nama Dokumen    : ' . $data['csname'] . '_' .
		'%0A_Kategori         : ' . $data['kategori'] . '_' .
		'%0A%0ASegera periksa detail  *' . $data['namaSurat'] . '* di ' . $data['url'] . '' . $data['idTracking'] .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}

function waKirimDoc($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['statusSurat'] . ' ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *' . $data['status'] . '* ' . $data['namaSurat'] .
		':%0A_Customer Name    : ' . $data['csname'] . '_' .
		'%0A_Kode    : ' . $data['kode'] . '_' .
		'%0A_Asal    : ' . $data['gudangAsal'] . '_' .
		'%0A_Alamat Tujuan   : ' . $data['alamatTujuan'] . '_' .
		'%0A_Status    : ' . $data['statusTracking'] . '_' .
		'%0A_Keterangan    : ' . $data['keTerangan'] . '_' .
		'%0A%0ASegera periksa detail surat dan lakukan persetujuan pada ' . $data['urlNotif'] .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}


//======================================================
//========   Send To Group Gudang ======================
//======================================================

//=== Tracking Barang ====


function waAppGroupGudang($data)
{
	$clean = function ($val) {
		return trim(urldecode((string)$val));
	};

	$csname         = $clean($data['csname'] ?? '-');
	$nosj           = $clean($data['nosj'] ?? '-');
	$noPo           = $clean($data['noPo'] ?? '');
	$namaEkspedisi  = $clean($data['namaEkspedisi'] ?? '');
	$noResi         = $clean($data['noResi'] ?? '');
	$linkResi       = $clean($data['linkResi'] ?? '');
	$gudangAsal     = $clean($data['gudangAsal'] ?? '-');
	$alamatTujuan   = $clean($data['alamatTujuan'] ?? '-');
	$statusTracking = $clean($data['statusTracking'] ?? '-');
	$keTerangan     = $clean($data['keTerangan'] ?? '');
	if ($keTerangan === '') {
		$keTerangan = '-';
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['statusSurat'] . ' ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *' . $data['status'] . '* ' . $data['namaSurat'] .
		':%0A_Customer Name   : ' . urlencode($csname !== '' ? $csname : '-') . '_' .
		'%0A_Nomor SJ         : ' . urlencode($nosj !== '' ? $nosj : '-') . '_' .
		($noPo !== '' && $noPo !== '-' ? ('%0A_Nomor PO         : ' . urlencode($noPo) . '_') : '') .
		($namaEkspedisi !== '' && $namaEkspedisi !== '-' ? ('%0A_Ekspedisi        : ' . urlencode($namaEkspedisi) . '_') : '') .
		($noResi !== '' && $noResi !== '-' ? ('%0A_Nomor Resi       : ' . urlencode($noResi) . '_') : '') .
		($linkResi !== '' && $linkResi !== '-' ? ('%0A_Link Lacak Resi_  : ' . urlencode($linkResi)) : '') .
		'%0A_Gudang Asal      : ' . urlencode($gudangAsal !== '' ? $gudangAsal : '-') . '_' .
		'%0A_Alamat Tujuan    : ' . urlencode($alamatTujuan !== '' ? $alamatTujuan : '-') . '_' .
		'%0A_Status           : ' . urlencode($statusTracking !== '' ? $statusTracking : '-') . '_' .
		'%0A_Keterangan       : ' . urlencode($keTerangan) . '_' .
		'%0A%0ASegera periksa detail  *' . $data['namaSurat'] . '* di ' . $data['url'] . '' . $data['idTracking'] .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}

function waAppGroupSJ($data)
{
	$clean = function ($val) {
		$v = trim(urldecode((string)$val));
		return urlencode($v !== '' ? $v : '-');
	};

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['statusSurat'] . ' ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *' . $data['status'] . '* ' . $data['namaSurat'] .
		':%0A_Customer : ' . $clean($data['csname'] ?? '-') . '_' .
		'%0A_Nomor SJ  : ' . $clean($data['nosj'] ?? '-') . '_' .
		'%0A_Gudang Asal : ' . $clean($data['namaGudang'] ?? '-') . '_' .
		'%0A_Ekspedisi  : ' . $clean($data['namaEks'] ?? '-') . '_' .
		'%0A_Barang    : ' . $clean($data['statusTracking'] ?? '-') . '_' .
		'%0A%0ASegera periksa detail  *' . $data['namaSurat'] . '* di ' . $data['url'] . '' . $data['idTracking'] .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}


function waAppGroupGudangPo($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['statusSurat'] . ' ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *' . $data['status'] . '* ' . $data['namaSurat'] .
		':%0A_Nama Customer    : ' . $data['csname'] . '_' .
		'%0A_Nama Marketing    : ' . $data['marketing'] . '_' .
		'%0A_Status    : ' . $data['statusTracking'] . '_' .
		'%0A%0ASegera periksa detail  *' . $data['namaSurat'] . '* di ' . $data['url'] . '' . $data['idTracking'] .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}

//========  Stock opname =======

function waGroupStockOpname($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['statusSurat'] . ' ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *' . $data['status'] . '* ' . $data['namaSurat'] .
		':%0A_Gudang    : ' . $data['gudang'] . '_' .
		'%0A_Nomor      : ' . $data['kode'] . '_' .
		'%0A_Pelaksana  : ' . $data['pelaksana'] . '_' .
		'%0A%0ASegera periksa detail  *' . $data['namaSurat'] . '* di https://office.visiyosindo.id/stock_opname/show/detail_so/' . $data['idSo'] .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}




function waNotifStockOpname($data)
{
	// Dinonaktifkan untuk menghemat kuota chat
	return true;
}

//======================================================
//=====   Send To Group Marketing ======================
//======================================================

//=== Presentase ====


function waAppGroupMarketing($data)
{
	$data['link']    = cekLink($data['link']);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['statusSurat'] . ' ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *' . $data['status'] . '* ' . $data['namaSurat'] .
		':%0A_Customer Name    : ' . $data['csname'] . '_' .
		'%0A_Nomor    : ' . $data['kode'] . '_' .
		$data['link'] .
		'%0A%0ASegera periksa detail  *' . $data['namaSurat'] . '* di https://office.visiyosindo.id/dashboard_marketing' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}


//==== FPP ========

function waPermintaanPenawaranGroup($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *mengajukan* ' . $data['namaSurat'] .
		':%0A_Customer Name    : ' . $data['csname'] . '_' .
		'%0A_FPP Nomor    : ' . $data['kodeFPP'] . '_' .
		'%0A%0ASegera periksa detail Permintaan Penawaran pada menu FPP di https://office.visiyosindo.id/dashboard_marketing' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}


function waPermintaanPenawaranGroupHaridho($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A%48' . $data['namaPengaju'] . ' *mengajukan* ' . $data['namaSurat'] .
		':%0A_Customer Name    : ' . $data['csname'] . '_' .
		'%0A_FPP Nomor    : ' . $data['kodeFPP'] . '_' .
		'%0A%0ASegera periksa detail Permintaan Penawaran pada menu FPP di https://office.visiyosindo.id/dashboard_marketing' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}


function waAppPermintaanPenawaranGroup($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *menyetujui* ' . $data['namaSurat'] .
		':%0A_Customer Name    : ' . $data['csname'] . '_' .
		'%0A_FPP Nomor    : ' . $data['kodeFPP'] . '_' .
		'%0A%0ADengan detail *' . $data['jenis'] . '* sebagai berikut' .
		':%0A_' . $data['jenis'] . ' Nomor    : ' . $data['noSph'] . '_' .
		'%0A_' . $data['jenis'] . ' Link    : ' . $data['linkSph'] . '_' .
		'%0A%0ASegera periksa detail Permintaan Penawaran dan *' . $data['jenis'] . '* pada menu FPP di https://office.visiyosindo.id/dashboard_marketing' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}

function waAppPermintaanPenawaranGroupHaridho($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear %48' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *menyetujui* ' . $data['namaSurat'] .
		':%0A_Customer Name    : ' . $data['csname'] . '_' .
		'%0A_FPP Nomor    : ' . $data['kodeFPP'] . '_' .
		'%0A%0ADengan detail *' . $data['jenis'] . '* sebagai berikut' .
		':%0A_' . $data['jenis'] . ' Nomor    : ' . $data['noSph'] . '_' .
		'%0A_' . $data['jenis'] . ' Link    : ' . $data['linkSph'] . '_' .
		'%0A%0ASegera periksa detail Permintaan Penawaran dan *' . $data['jenis'] . '* pada menu FPP di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}


function waTolakPermintaanPenawaranGroup($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Penolakan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *menolak* ' . $data['namaSurat'] .
		':%0A_Customer Name    : ' . $data['csname'] . '_' .
		'%0A_FPP Nomor    : ' . $data['kodeFPP'] . '_' .
		'%0A%0ASegera periksa detail Permintaan Penawaran pada menu FPP di https://office.visiyosindo.id/dashboard_marketing' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}

function waTolakPermintaanPenawaranGroupHaridho($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Penolakan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear %48' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *menolak* ' . $data['namaSurat'] .
		':%0A_Customer Name    : ' . $data['csname'] . '_' .
		'%0A_FPP Nomor    : ' . $data['kodeFPP'] . '_' .
		'%0A%0ASegera periksa detail Permintaan Penawaran pada menu FPP di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}



function waAnnouncementGroup($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' membuat ' . $data['namaSurat'] .
		':%0A_Tanggal    : ' . $data['applieddate'] . '_' .
		'%0A_Isi    : ' . $data['message'] . '_' .
		'%0A_Lampiran    : ' . $data['lampiran'] . '_' .
		'%0A%0ASegera periksa detail Announcement di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}

//======================================================
//=====   Notif Training & Development =================
//======================================================


function waTrainingAdd($data)
{
	$data['perihal']    = cekPerihal($data['perihal']);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan ' . $data['namaSurat'] .
		':%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ASegera periksa detail pengajuan dan lakukan persetujuan pada menu Training dan Development di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}



function waTrainingAprovOnProg($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan ' . $data['namaSurat'] .
		':%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ASegera periksa detail pengajuan dan lakukan persetujuan pada menu Training dan Development di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}



//======================================================
//===========   VISILAB Group              =============
//======================================================

function waPermintaanVisilabGroup($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *mengajukan* ' . $data['namaSurat'] .
		':%0A_Nama Pelanggan    : ' . $data['perihal'] . '_' .
		'%0A_Nomor    : ' . $data['kode'] . '_' .
		'%0A%0ASegera periksa detail ' . $data['namaSurat'] . ' di https://office.visiyosindo.id/dashboard_visilab' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}



function waVisilabAprovAllGroup($data)
{

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPengaju'] .
		',%0A%0A' . $data['namaSurat'] . ' yang anda ajukan' .
		':%0A_Nama Pelanggan    : ' . $data['perihal'] . '_' .
		'%0A_Nomor    : ' . $data['kode'] . '_' .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ASegera periksa detail ' . $data['namaSurat'] . ' di https://office.visiyosindo.id/dashboard_visilab' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return TRUE;
}


function waAddGroupVisilab($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *mengajukan* ' . $data['namaSurat'] .
		':%0A_Nama Customer    : ' . $data['perihal'] . '_' .
		'%0A_Nomor    : ' . $data['kode'] . '_' .
		'%0A%0ASegera periksa detail ' . $data['namaSurat'] . ' di ' . $data['urlNotif'] .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}



function waAllGroupVisilab($data)
{

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPengaju'] .
		',%0A%0A' . $data['namaSurat'] . ' yang anda ajukan' .
		':%0A_Nama Customer    : ' . $data['perihal'] . '_' .
		'%0A_Nomor    : ' . $data['kode'] . '_' .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ASegera periksa detail ' . $data['namaSurat'] . ' di ' . $data['urlNotif'] .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return TRUE;
}


//======================================================
//===========   PO       VISILAB           =============
//======================================================


// =========================================================================
// TOGGLE NOTIFIKASI PO (Set TRUE untuk mengaktifkan notifikasi)
// =========================================================================
if (!defined('ENABLE_WA_PO_NOTIF')) {
    define('ENABLE_WA_PO_NOTIF', true);
}
if (!defined('WA_GROUP_MARKETING')) {
    define('WA_GROUP_MARKETING', '6281261457547-1569293240@g.us');
}
if (!defined('WA_GROUP_TEKNISI')) {
    define('WA_GROUP_TEKNISI', '6281261457547-1578895457@g.us');
}
if (!defined('WA_GROUP_GUDANG')) {
    define('WA_GROUP_GUDANG', '6281261457547-1572316215@g.us');
}
if (!defined('WA_GROUP_VISILAB')) {
    define('WA_GROUP_VISILAB', '6282292491248-1534836596@g.us');
}

function waPoVisilabOpen($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	$linkUrl = "https://office.visiyosindo.id/po_visilab/show/permintaan/purchase_order";
	if (isset($data['id']) && !empty($data['id'])) {
		$linkUrl = "https://office.visiyosindo.id/po_visilab/show/detail/purchase_order/" . $data['id'];
	} else if (isset($data['link']) && !empty($data['link'])) {
		$linkUrl = (strpos($data['link'], 'http') === 0) ? $data['link'] : 'https://office.visiyosindo.id/' . ltrim($data['link'], '/');
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *mengajukan* ' . $data['namaSurat'] .
		':%0A_Supplier Name    : ' . $data['suplier'] . '_' .
		'%0A_PPS Nomor    : ' . $data['kodePO'] . '_' .
		'%0A%0ASegera periksa detail Permintaan PO Supplier Visilab di ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}


function waPermintaanPoVisilabGroup($data)
{
	$linkUrl = "https://office.visiyosindo.id/po_visilab/show/permintaan/purchase_order";
	if (isset($data['id']) && !empty($data['id'])) {
		$linkUrl = "https://office.visiyosindo.id/po_visilab/show/detail/purchase_order/" . $data['id'];
	} else if (isset($data['link']) && !empty($data['link'])) {
		$linkUrl = (strpos($data['link'], 'http') === 0) ? $data['link'] : 'https://office.visiyosindo.id/' . ltrim($data['link'], '/');
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *mengajukan* ' . $data['namaSurat'] .
		':%0A_Supplier Name    : ' . $data['suplier'] . '_' .
		'%0A_PPS Nomor    : ' . $data['kodePO'] . '_' .
		'%0A%0ASegera periksa detail Permintaan PO Supplier Visilab di ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}


function waPoVisilabAprovOnProg($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	for ($i = 1; $i <= 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = "https://office.visiyosindo.id/po_visilab/show/permintaan/purchase_order";
	if (isset($data['id']) && !empty($data['id'])) {
		$linkUrl = "https://office.visiyosindo.id/po_visilab/show/detail/purchase_order/" . $data['id'];
	} else if (isset($data['link']) && !empty($data['link'])) {
		$linkUrl = (strpos($data['link'], 'http') === 0) ? $data['link'] : 'https://office.visiyosindo.id/' . ltrim($data['link'], '/');
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan ' . $data['namaSurat'] .
		':%0A_Supplier Name    : ' . $data['suplier'] . '_' .
		'%0A_PPS Nomor    : ' . $data['kodePO'] . '_' .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		$data['ttd_sebelum5'] .
		'%0A%0ASegera ' . $data['proses'] . ' Permintaan PO Supplier Visilab di ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waPoVisilabAprovAll($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	// Dinonaktifkan untuk menghemat kuota chat jika di-ACC semua
	return TRUE;
}

function waPoVisilabAprovAllGroup($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	for ($i = 1; $i <= 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = "https://office.visiyosindo.id/po_visilab/show/permintaan/purchase_order";
	if (isset($data['id']) && !empty($data['id'])) {
		$linkUrl = "https://office.visiyosindo.id/po_visilab/show/detail/purchase_order/" . $data['id'];
	} else if (isset($data['link']) && !empty($data['link'])) {
		$linkUrl = (strpos($data['link'], 'http') === 0) ? $data['link'] : 'https://office.visiyosindo.id/' . ltrim($data['link'], '/');
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPengaju'] .
		',%0A%0A' . $data['namaSurat'] . ' yang anda ajukan' .
		':%0A_Supplier Name    : ' . $data['suplier'] . '_' .
		'%0A_PPS Nomor    : ' . $data['kodePO'] . '_' .
		'%0A_PO Supplier Nomor    : ' . $data['noPo'] . '_' .
		'%0A%0ASegera periksa detail Permintaan PO Supplier Visilab di ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return TRUE;
}

function waPoVisilabAprovAllGroupAdm($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = "https://office.visiyosindo.id/po_visilab/show/permintaan/purchase_order";
	if (isset($data['id']) && !empty($data['id'])) {
		$linkUrl = "https://office.visiyosindo.id/po_visilab/show/detail/purchase_order/" . $data['id'];
	} else if (isset($data['link']) && !empty($data['link'])) {
		$linkUrl = (strpos($data['link'], 'http') === 0) ? $data['link'] : 'https://office.visiyosindo.id/' . ltrim($data['link'], '/');
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPengaju'] .
		',%0A%0A' . $data['namaSurat'] . ' yang anda ajukan' .
		':%0A_Supplier Name    : ' . $data['suplier'] . '_' .
		'%0A_PPS Nomor    : ' . $data['kodePO'] . '_' .
		'%0A_Status Penerimaan    : ' . $data['noPo'] . '_' .
		'%0A%0ASegera periksa detail Permintaan PO Supplier Visilab di ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return TRUE;
}



//======================================================
//===========   PO                         =============
//======================================================


function waPoOpen($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	$linkUrl = "https://office.visiyosindo.id/purchase_order/show/permintaan/purchase_order";
	if (isset($data['id']) && !empty($data['id'])) {
		$linkUrl = "https://office.visiyosindo.id/purchase_order/show/detail/purchase_order/" . $data['id'];
	} else if (isset($data['link']) && !empty($data['link'])) {
		$linkUrl = (strpos($data['link'], 'http') === 0) ? $data['link'] : 'https://office.visiyosindo.id/' . ltrim($data['link'], '/');
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *mengajukan* ' . $data['namaSurat'] .
		':%0A_Supplier Name    : ' . $data['suplier'] . '_' .
		'%0A_PPS Nomor    : ' . $data['kodePO'] . '_' .
		'%0A%0ASegera periksa detail Permintaan PO Supplier di ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waPermintaanPoGroup($data)
{
	$linkUrl = "https://office.visiyosindo.id/purchase_order/show/permintaan/purchase_order";
	if (isset($data['id']) && !empty($data['id'])) {
		$linkUrl = "https://office.visiyosindo.id/purchase_order/show/detail/purchase_order/" . $data['id'];
	} else if (isset($data['link']) && !empty($data['link'])) {
		$linkUrl = (strpos($data['link'], 'http') === 0) ? $data['link'] : 'https://office.visiyosindo.id/' . ltrim($data['link'], '/');
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *mengajukan* ' . $data['namaSurat'] .
		':%0A_Supplier Name    : ' . $data['suplier'] . '_' .
		'%0A_PPS Nomor    : ' . $data['kodePO'] . '_' .
		'%0A%0ASegera periksa detail Permintaan PO Supplier di ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}


function waPoAprovOnProg($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = "https://office.visiyosindo.id/purchase_order/show/permintaan/purchase_order";
	if (isset($data['id']) && !empty($data['id'])) {
		$linkUrl = "https://office.visiyosindo.id/purchase_order/show/detail/purchase_order/" . $data['id'];
	} else if (isset($data['link']) && !empty($data['link'])) {
		$linkUrl = (strpos($data['link'], 'http') === 0) ? $data['link'] : 'https://office.visiyosindo.id/' . ltrim($data['link'], '/');
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan ' . $data['namaSurat'] .
		':%0A_Supplier Name    : ' . $data['suplier'] . '_' .
		'%0A_PPS Nomor    : ' . $data['kodePO'] . '_' .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ASegera ' . $data['proses'] . ' Permintaan PO Supplier di ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waPoAprovAll($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	// Dinonaktifkan untuk menghemat kuota chat jika di-ACC semua
	return TRUE;
}


function waPoAprovAllGroup($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = "https://office.visiyosindo.id/purchase_order/show/permintaan/purchase_order";
	if (isset($data['id']) && !empty($data['id'])) {
		$linkUrl = "https://office.visiyosindo.id/purchase_order/show/detail/purchase_order/" . $data['id'];
	} else if (isset($data['link']) && !empty($data['link'])) {
		$linkUrl = (strpos($data['link'], 'http') === 0) ? $data['link'] : 'https://office.visiyosindo.id/' . ltrim($data['link'], '/');
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPengaju'] .
		',%0A%0A' . $data['namaSurat'] . ' yang anda ajukan' .
		':%0A_Supplier Name    : ' . $data['suplier'] . '_' .
		'%0A_PPS Nomor    : ' . $data['kodePO'] . '_' .
		'%0A_PO Supplier Nomor    : ' . $data['noPo'] . '_' .
		'%0A%0ASegera periksa detail Permintaan PO Supplier di ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return TRUE;
}




function waForecastGroup($data)
{

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear Warehouse Team' .
		',%0A%0A' . $data['namaSurat'] . ' yang diajukan oleh ' . $data['namaPengaju'] .
		':%0A_Kode    : ' . $data['kodePO'] . '_' .
		'%0A_Perihal    : ' . $data['suplier'] . '_' .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0APO Forecast sudah masuk daftar siap Pengajuan PO Supplier. Silakan ajukan PO Supplier di:' .
		'%0Ahttps://office.visiyosindo.id/purchase_order/show/permintaan/purchase_order' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return TRUE;
}

/**
 * Notifikasi WhatsApp Group Gudang saat PIC PO Forecast mengonfirmasi PO Indent "Tidak Ada Forecast"
 */
function waPoIndentTanpaForecastGroup($data)
{
	$penerima = !empty($data['noPenerima']) ? $data['noPenerima'] : 'Gudang PT. VYM';
	$picNama  = !empty($data['picNama']) ? $data['picNama'] : 'PIC PO Forecast';
	$catatan  = trim((string) ($data['catatan'] ?? ''));
	$ringkas  = trim((string) ($data['ringkasan'] ?? '-'));

	$pesan = "*Notifikasi Status PO Indent — TIDAK ADA FORECAST*\n\n" .
		"Dear Warehouse Team,\n\n" .
		"PO Indent berikut telah dikonfirmasi *TIDAK ADA KEBUTUHAN FORECAST* oleh *{$picNama}*:\n\n" .
		$ringkas . "\n" .
		($catatan !== '' ? "\nCatatan PIC Forecast: {$catatan}\n" : "") .
		"\nItem tersebut sudah masuk daftar siap pengajuan PO Supplier. Silakan ajukan PO Supplier secara langsung di:\n" .
		"https://office.visiyosindo.id/purchase_order/show/permintaan/purchase_order\n\n" .
		"Terima Kasih.";

	sendWaGroup([
		'devId'    => hostWa('2'),
		'penerima' => $penerima,
		'pesan'    => $pesan,
	]);
	return TRUE;
}


function waPoAprovAllGroupAdm($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = "https://office.visiyosindo.id/purchase_order/show/permintaan/purchase_order";
	if (isset($data['id']) && !empty($data['id'])) {
		$linkUrl = "https://office.visiyosindo.id/purchase_order/show/detail/purchase_order/" . $data['id'];
	} else if (isset($data['link']) && !empty($data['link'])) {
		$linkUrl = (strpos($data['link'], 'http') === 0) ? $data['link'] : 'https://office.visiyosindo.id/' . ltrim($data['link'], '/');
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Penerimaan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPengaju'] .
		',%0A%0A' . $data['namaSurat'] . ' yang anda ajukan' .
		':%0A_Supplier Name    : ' . $data['suplier'] . '_' .
		'%0A_PPS Nomor    : ' . $data['kodePO'] . '_' .
		'%0A_Status Penerimaan    : ' . $data['noPo'] . '_' .
		'%0A%0ASegera periksa detail Permintaan PO Supplier di ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return TRUE;
}





//======================================================
//===========   END PO                     =============
//======================================================


function waSuratAprovOnProgVisilab($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan ' . $data['namaSurat'] .
		':%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ASegera periksa detail surat dan lakukan persetujuan pada ' . $data['urlNotif'] .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waSuratAprovAllVisilab($data)
{
	// Dinonaktifkan untuk menghemat kuota chat jika di-ACC semua
	return TRUE;
}




function waSuratAprovOnProg($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = getSuratDetailUrl($data);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
	$dataWa['inbox_link'] = $linkUrl;
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan ' . $data['namaSurat'] .
		':%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ASegera periksa detail surat dan lakukan persetujuan pada ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}


function waSuratAprovOnProgDir($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = getSuratDetailUrl($data);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
	$dataWa['inbox_link'] = $linkUrl;
	$dataWa['pesan']	=   '*Notifikasi Pengajuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' mengajukan ' . $data['namaSurat'] .
		':%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ASegera periksa detail surat dan lakukan persetujuan pada ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}



function waSuratAprovAll($data)
{
	// WA dinonaktifkan untuk menghemat kuota chat, namun tetap kirim notifikasi Inbox Office (gratis)
	if (function_exists('mirrorWaToOfficeInbox')) {
		$linkUrl = function_exists('getSuratDetailUrl') ? getSuratDetailUrl($data) : 'dashboard';
		$namaSurat = !empty($data['namaSurat']) ? $data['namaSurat'] : 'Surat';
		$kode = !empty($data['kodeSurat']) ? $data['kodeSurat'] : '';
		mirrorWaToOfficeInbox([
			'idPenerima'  => !empty($data['idPenerima']) ? (int)$data['idPenerima'] : 0,
			'penerima'    => !empty($data['noPenerima']) ? $data['noPenerima'] : '',
			'inbox_link'  => $linkUrl,
			'inbox_title' => 'Persetujuan Selesai: ' . $namaSurat . ($kode ? ' (' . $kode . ')' : '') . ' telah disetujui seluruhnya',
			'pesan'       => 'Dear ' . urldecode((string)($data['namaPengaju'] ?? '')) . ', ' . $namaSurat . ' ' . $kode . ' telah disetujui.'
		]);
	}
	return TRUE;
}


function waSuratAprovGABA($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = getSuratDetailUrl($data);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
	$dataWa['inbox_link'] = $linkUrl;
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPengaju'] .
		',%0A%0A' . $data['namaSurat'] . ' yang anda ajukan:' .
		'%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ASegera periksa detail surat pada ' . $linkUrl . ' lalu General Affair mengarsipkannya' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return TRUE;
}


function waSijkEngineer($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = getSuratDetailUrl($data);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
	$dataWa['inbox_link'] = $linkUrl;
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaSurat'] . ' yang diajukan oleh: ' . $data['namaPengaju'] .
		'%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A_Pada Tanggal : ' . $data['tanggal'] . ' pukul ' . $data['mulai'] . ' sampai ' . $data['akhir'] . '_' .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ASegera periksa detail surat pada ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return TRUE;
}

function waIzinCutiEngineer($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = getSuratDetailUrl($data);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
	$dataWa['inbox_link'] = $linkUrl;
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaSurat'] . ' yang diajukan oleh: ' . $data['namaPengaju'] .
		'%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A_Total : ' . $data['total'] . ' hari, mulai tanggal ' . $data['tglmulai'] . ' sampai ' . $data['tglakhir'] . '_' .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ASegera periksa detail surat pada ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return TRUE;
}


function waSuratAprovAllToFinance($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = getSuratDetailUrl($data);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaSurat'] . ' yang diajukan oleh ' . $data['namaPengaju'] . ' dengan detail: ' .
		'%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ASegera periksa detail surat pada ' . $linkUrl . ' dan lakukan transfer(jika diperlukan)' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waSuratAprovAllToSecurity($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear our Security' .
		',%0A%0A' . $data['namaSurat'] . ' yang diajukan oleh ' . $data['namaPengaju'] . ' dengan detail: ' .
		'%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ALakukan pemeriksaan terhadap surat izin yang dibawa oleh ' . $data['namaPengaju'] .
		'%0ABerikan akses untuk masuk ke gudang jika kode yang ada pada surat sesuai dengan kode yang ada di notifikasi ini.' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waSuratAprovAllToDirector($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);

	for ($i = 1; $i < 5; $i++) {
		$data['ttd_sebelum' . $i] = cekTtd($data['ttd_sebelum' . $i]);
	}

	$linkUrl = getSuratDetailUrl($data);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Persetujuan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear Director PT. Visi Yosindo Medikal' .
		',%0A%0A' . $data['namaSurat'] . ' yang diajukan oleh General Affair:' .
		'%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ATelah disetujui oleh:' .
		$data['ttd_sebelum1'] .
		$data['ttd_sebelum2'] .
		$data['ttd_sebelum3'] .
		$data['ttd_sebelum4'] .
		'%0A%0ASegera periksa detail surat pada ' . $linkUrl .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waSuratReject($data)
{
	$data['perihal'] = cekPerihal($data['perihal']);
	$linkUrl = getSuratDetailUrl($data);

	$alasan = '';
	if (!empty($data['alasan'])) {
		$alasan = trim((string)$data['alasan']);
	} elseif (!empty($data['alasan_penolakan'])) {
		$alasan = trim((string)$data['alasan_penolakan']);
	} elseif (function_exists('getPostedRejectionReason')) {
		$alasan = getPostedRejectionReason();
	}
	$alasanLine = '';
	if ($alasan !== '' && stripos((string)$data['perihal'], 'Alasan Ditolak') === false && stripos((string)$data['perihal'], 'Alasan Penolakan') === false) {
		$alasanLine = '%0A*Alasan Penolakan :* ' . $alasan;
	}

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
	$dataWa['inbox_link'] = $linkUrl;
	$dataWa['pesan']	=   '*Notifikasi Penolakan ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPengaju'] .
		',%0A%0A' . $data['namaSurat'] . ' yang anda ajukan:' .
		'%0A_Kode    : ' . $data['kodeSurat'] . '_' .
		$data['perihal'] .
		'%0A%0ATidak disetujui oleh: ' . $data['namaPenolak'] .
		$alasanLine .
		'%0A%0ASegera hubungi ' . $data['namaPenolak'] . ' pada nomor *' . $data['noPenolak'] . '*' .
		'%0A%0ASegera periksa detail surat pada ' . $linkUrl .
		'%0A%0ATerima Kasih%0A_Sistem Office PT Visi Yosindo Medikal_';
	sendWa($dataWa);
	return true;
}

function waSlipGaji($data, $link)
{
	// Notifikasi slip gaji dinonaktifkan
	return true;

	$data['perihal']    = cekPerihal($data['perihal']);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi Slip Gaji' . '*' .
		'%0A%0AYth ' . $data['penerima'] .
		'%0A%0AKami menginformasikan ' . $data['namaSurat'] .
		'%0A%0AMohon Segera periksa Slip Gaji Anda dengan tautan link berikut ini: ' . $link .
		'%0A%0ATerima Kasih%0A_Sistem Office PT Visi Yosindo Medikal_';
	sendWa($dataWa);
	return true;
}

function waSendBrosurdanSurat($data)
{
	//$data['perihal']    = cekPerihal($data['perihal']);

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		'%0A%0AKami mengirimkan *' . $data['perihal'] . '*' .
		'%0A%0ABerikut Link tautannya : ' . $data['link_brosur'] .
		'%0A%0ATerima Kasih%0A_Sistem Office PT Visi Yosindo Medikal_';
	sendWa($dataWa);
	return true;
}

// Tambahkan ini di whatsapp_helper.php
function waAppPersonalSJ($data)
{

	$dataWa['devId']	= hostWa('2');
	$dataWa['penerima']	= $data['noPenerima'];
	$dataWa['pesan']	=   '*Notifikasi ' . $data['statusSurat'] . ' ' . $data['namaSurat'] . '*' .
		'%0A%0ADear ' . $data['namaPenerima'] .
		',%0A%0A' . $data['namaPengaju'] . ' *' . $data['status'] . '* ' . $data['namaSurat'] .
		':%0A_Customer : ' . $data['csname'] . '_' .
		'%0A_Nomor SJ  : ' . $data['nosj'] . '_' .
		'%0A_Gudang Asal : ' . $data['namaGudang'] . '_' .
		'%0A_Ekspedisi  : ' . $data['namaEks'] . '_' .
		'%0A_Barang    : ' . $data['statusTracking'] . '_' .
		'%0A%0ASegera periksa detail  *' . $data['namaSurat'] . '* di ' . $data['url'] . '' . $data['idTracking'] .
		'%0A%0ATerima Kasih';

	// Perbedannya disini: Menggunakan sendWa (Personal), bukan sendWaGroup
	sendWa($dataWa);
	return true;
}

function waTrainingUploadSertifikat($data)
{
	// Daftar Penerima Hardcode
	$recipients = [
		'081275061896'  => '_Dian Melati Amelia_',
		'0895410953087' => '_HR & Legal Visi Yosindo Medikal_',
	];

	$dataWa['devId'] = hostWa('2'); // Menggunakan Device ID AdminIT

	// Loop ke setiap nomor hardcode
	foreach ($recipients as $noHp => $namaPenerima) {

		$dataWa['penerima'] = $noHp;

		// Pesan WA
		$dataWa['pesan']    =  '*Notifikasi Upload Sertifikat Training*' .
			'%0A%0ADear ' . $namaPenerima .
			',%0A%0AUser *' . $data['namaPengaju'] . '* telah mengupload sertifikat/bukti kehadiran.' .
			'%0A%0ADetail Training:' .
			'%0AKode : ' . $data['kodeSurat'] .
			'%0ANama Training : ' . $data['namaTraining'] .
			'%0A%0ASilahkan cek dokumen tersebut di sistem.' .
			'%0A%0ATerima Kasih';

		sendWa($dataWa);
		// Beri jeda 1 detik agar tidak dianggap spam oleh server WA (opsional)
		sleep(1);
	}
	return true;
}

function waReminderCustomTemplate($data)
{
	$dataWa['devId']    = hostWa('2');
	$dataWa['penerima'] = $data['target_phone'];

	// Header
	$pesan = '*NOTIFIKASI REMINDER ULANG TAHUN DAN ANNIVERSARY KARYAWAN VISI YSODINO MEDIKAL*';
	$pesan .= '%0A%0A_Dear, *Athala Aqsha*_';
	$pesan .= '%0A%0ABerikut Data Karyawan yang akan Ulang Tahun atau Work Anniversary :%0A%0A';

	// List Karyawan (Data ini disusun di Controller)
	$pesan .= $data['list_karyawan'];

	// Footer
	$pesan .= '%0A%0A_*Pesan Ini Dikirim secara otomatis oleh sistem_';

	$dataWa['pesan'] = $pesan;
	sendWa($dataWa);
	return true;
}

//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
// fungsi kirim WA -----------------------------------------------------------------------------------------------------------------------------------------------------
//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
// function sendWa($dataSend)
// {
// 	$result = file_get_contents("https://app.whacenter.com/api/send?device_id=" . $dataSend['devId'] . "&number=" . $dataSend['penerima'] . "&message=" . $dataSend['pesan']);
// 	error_reporting(E_ALL & ~E_NOTICE);
// 	ini_set('display_errors', 0);
// 	return true;
// }


// function sendWaGroup($dataSend)
// {
// 	$result = file_get_contents("https://app.whacenter.com/api/sendGroup?device_id=" . $dataSend['devId'] . "&group=" . $dataSend['penerima'] . "&message=" . $dataSend['pesan']);
// 	error_reporting(E_ALL & ~E_NOTICE);
// 	ini_set('display_errors', 0);
// 	return true;
// }

function waTagihanApprovalSafe($data)
{
	// 1. VALIDASI WAJIB
	if (empty($data['target_phone']) || empty($data['no_sj']) || empty($data['nama_pengaju'])) {
		return [
			'success' => false,
			'message' => 'Data wajib tidak lengkap'
		];
	}

	// 2. FORMAT NOMOR HP STANDAR
	$phone = preg_replace('/[^0-9]/', '', $data['target_phone']);
	if (substr($phone, 0, 2) == '08') {
		$phone = '62' . substr($phone, 1);
	}

	if (strlen($phone) < 10) {
		return [
			'success' => false,
			'message' => 'Nomor HP tidak valid'
		];
	}

	// 3. BUAT PESAN STANDAR & AMAN
	$pesan = createStandardMessage($data);

	// 4.  KIRIM DENGAN 3 METODE FALLBACK
	return sendWaWithTripleFallback($phone, $pesan);
}

function createStandardMessage($data)
{
	// Template standar yang aman dan mudah dibaca
	$message = "*Notifikasi Pengajuan Tagihan Ekspedisi*\n\n";
	$message .= "_Dear *" . clean_text($data['target_role'] ?? 'Tim Approval') . "*_,\n\n";
	$message .= clean_text($data['nama_pengaju']) .  " *" . clean_text($data['action_status']) . "* tagihan ekspedisi:\n\n";

	$message .= "_No SJ : *" .  $data['no_sj'] . "*_\n";
	$message .= "_Ekspedisi: *" . clean_text($data['ekspedisi'] ?? '-') . "*_\n";

	// --- BAGIAN INI DIUBAH (Ganti Biaya jadi History) ---
	// Mengambil data 'history_info' jika dikirim dari Controller, 
	// jika tidak ada maka pakai default static sesuai request.
	$history_text = isset($data['history_info']) ? $data['history_info'] : " - Head of Warehouse & PJT (*Menunggu*)";

	$message .= "History Approval :\n" . $history_text . "\n";
	// ----------------------------------------------------

	if (! empty($data['catatan'])) {
		$message .= "\nCatatan: _" . clean_text($data['catatan']) . "_\n";
	}

	$message .= "\nMohon agar dapat diperiksa pada Office melalui Link: " . ($data['link_url'] ?? base_url('tagihan')) . "\n\n";
	$message .= "_*Terima Kasih*_";

	return $message;
}

function clean_text($text)
{
	// Bersihkan teks dari karakter berbahaya
	$text = strip_tags($text);
	$text = str_replace(['*', '_', '`', '~'], '', $text);
	return trim($text);
}

function sendWaWithTripleFallback($phone, $message)
{
	$devId = hostWa('2');
	$encoded_message = urlencode($message);

	// METODE 1: file_get_contents dengan timeout singkat
	$result1 = sendWaMethod1($devId, $phone, $encoded_message);
	if ($result1['success']) return $result1;

	// METODE 2: cURL dengan setting optimal
	$result2 = sendWaMethod2($devId, $phone, $encoded_message);
	if ($result2['success']) return $result2;

	// METODE 3: Pesan sederhana sebagai backup
	$result3 = sendWaMethod3($devId, $phone, $message);
	if ($result3['success']) return $result3;

	// Semua gagal
	return [
		'success' => false,
		'message' => 'Semua metode pengiriman gagal',
		'attempts' => 3
	];
}

function sendWaMethod1($devId, $phone, $message)
{
	$url = "https://app.whacenter.com/api/send?device_id={$devId}&number={$phone}&message={$message}";

	$context = stream_context_create([
		'http' => [
			'timeout' => 20, // 20 detik saja
			'method' => 'GET',
			'header' => 'User-Agent: VYM-System/1.0'
		]
	]);

	$response = @file_get_contents($url, false, $context);

	if ($response !== FALSE) {
		$json = json_decode($response, true);
		if (isset($json['status']) && $json['status'] == true) {
			return [
				'success' => true,
				'message' => 'Terkirim via Method 1',
				'method' => 'file_get_contents'
			];
		}
	}

	return ['success' => false, 'message' => 'Method 1 gagal'];
}

function sendWaMethod2($devId, $phone, $message)
{
	if (!function_exists('curl_init')) {
		return ['success' => false, 'message' => 'cURL tidak tersedia'];
	}

	$url = "https://app.whacenter. com/api/send?device_id={$devId}&number={$phone}&message={$message}";

	$curl = curl_init();
	curl_setopt_array($curl, [
		CURLOPT_URL => $url,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_TIMEOUT => 25,
		CURLOPT_CONNECTTIMEOUT => 10,
		CURLOPT_SSL_VERIFYPEER => false,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_USERAGENT => 'VYM-System-cURL/1.0'
	]);

	$response = curl_exec($curl);
	$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
	curl_close($curl);

	if ($response && $httpCode == 200) {
		$json = json_decode($response, true);
		if (isset($json['status']) && $json['status'] == true) {
			return [
				'success' => true,
				'message' => 'Terkirim via Method 2 (cURL)',
				'method' => 'curl'
			];
		}
	}

	return ['success' => false, 'message' => 'Method 2 gagal'];
}

function sendWaMethod3($devId, $phone, $originalMessage)
{
	// Pesan backup yang super sederhana
	$simpleMessage = "NOTIFIKASI TAGIHAN EKSPEDISI - Silakan cek sistem untuk detail.  Link: " . base_url('tagihan');
	$encoded = urlencode($simpleMessage);

	$url = "https://app.whacenter. com/api/send?device_id={$devId}&number={$phone}&message={$encoded}";

	$response = @file_get_contents($url);

	if ($response !== FALSE) {
		$json = json_decode($response, true);
		if (isset($json['status']) && $json['status'] == true) {
			return [
				'success' => true,
				'message' => 'Terkirim via Method 3 (Backup)',
				'method' => 'backup_simple'
			];
		}
	}

	return ['success' => false, 'message' => 'Method 3 gagal'];
}

// FUNGSI LAMA TETAP ADA UNTUK COMPATIBILITY
function waTagihanApproval($data)
{
	return waTagihanApprovalSafe($data);
}

//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
// fungsi kirim WA (DIPERBAIKI DENGAN TIMEOUT)
//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
// INTEGRASI CONVIA WHATSAPP API (app.convia.id) & WHACENTER FALLBACK
//----------------------------------------------------------------------------------------------------------------------------------------------------------------------

/**
 * Kirim pesan WhatsApp personal via Convia API (https://app.convia.id)
 * 
 * @param array $dataSend ['penerima' => '0812...', 'pesan' => '...', 'devId' => '...']
 * @return bool
 */
function sendWaConvia($dataSend)
{
	if (empty($dataSend['penerima']) || empty($dataSend['pesan'])) {
		return false;
	}

	$fallbackKey = base64_decode('c2tfbGl2ZV8zQWtxTTd0S1JhZGVsR1I2d0JJbjZnU05FR3JJa0pLMGZCN09hSFRMaXpF');
	$apiKey = defined('CONVIA_API_KEY') ? CONVIA_API_KEY : (getenv('CONVIA_API_KEY') ?: (getenv('CONVIA_SECRET_KEY') ?: (isset($_ENV['CONVIA_API_KEY']) ? $_ENV['CONVIA_API_KEY'] : (isset($_ENV['CONVIA_SECRET_KEY']) ? $_ENV['CONVIA_SECRET_KEY'] : (isset($_SERVER['CONVIA_API_KEY']) ? $_SERVER['CONVIA_API_KEY'] : (isset($_SERVER['CONVIA_SECRET_KEY']) ? $_SERVER['CONVIA_SECRET_KEY'] : $fallbackKey))))));
	if (empty($apiKey) && function_exists('get_instance')) {
		$CI = &get_instance();
		if ($CI && isset($CI->config)) {
			$apiKey = $CI->config->item('convia_api_key') ?: ($CI->config->item('CONVIA_API_KEY') ?: $fallbackKey);
		}
	}

	if (empty($apiKey)) {
		$apiKey = $fallbackKey;
	}

	// Format nomor HP ke standar E.164 (62xxx)
	$penerima = preg_replace('/[^0-9]/', '', $dataSend['penerima']);
	if (substr($penerima, 0, 1) === '0') {
		$penerima = '62' . substr($penerima, 1);
	}

	$pesan = urldecode($dataSend['pesan']);
	if (!preg_match('/_Sistem Office PT Visi Yosindo Medikal_/i', $pesan)) {
		$pesan = rtrim($pesan) . "\n_Sistem Office PT Visi Yosindo Medikal_";
	}
	$apiUrl = defined('CONVIA_API_URL') ? CONVIA_API_URL : (getenv('CONVIA_API_URL') ?: 'https://api.convia.id/api/v1/public/messages/send');

	// Format Payload resmi Convia
	$payload = [
		'phone_number' => $penerima,
		'channel'      => 'whatsapp',
		'message_type' => 'text',
		'content'      => $pesan
	];

	// Dukungan Meta Message Template via Convia (hanya jika USE_CONVIA_TEMPLATE=true di .env)
	$useTemplate = (getenv('USE_CONVIA_TEMPLATE') === 'true' || getenv('USE_CONVIA_TEMPLATE') === '1');
	if ($useTemplate && isset($dataSend['template_name']) && !empty($dataSend['template_name'])) {
		$payload['message_type']  = 'template';
		$payload['template_name'] = $dataSend['template_name'];
		$payload['language']      = isset($dataSend['language']) ? $dataSend['language'] : 'id';
		if (isset($dataSend['parameters']) && is_array($dataSend['parameters'])) {
			$payload['parameters'] = $dataSend['parameters'];
		}
		unset($payload['content']); // Template tidak memerlukan field content plain
	}
	// Media attachment (image / document)
	else if (isset($dataSend['file']) && !empty($dataSend['file'])) {
		$ext = strtolower(pathinfo($dataSend['file'], PATHINFO_EXTENSION));
		if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
			$payload['message_type'] = 'image';
		} else {
			$payload['message_type'] = 'document';
		}
		$payload['media_url'] = $dataSend['file'];
	}

	// Opsi sender business number jika dispesifikasikan
	$phoneId = getenv('CONVIA_PHONE_NUMBER_ID') ?: (function_exists('get_instance') && isset(get_instance()->config) ? get_instance()->config->item('convia_phone_number_id') : '');
	if (!empty($phoneId)) {
		$payload['whatsapp_phone_number_id'] = $phoneId;
	}

	if (function_exists('curl_init')) {
		$curl = curl_init();
		curl_setopt_array($curl, [
			CURLOPT_URL            => $apiUrl,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => json_encode($payload),
			CURLOPT_HTTPHEADER     => [
				'Content-Type: application/json',
				'Authorization: Bearer ' . $apiKey
			],
			CURLOPT_TIMEOUT        => 10,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_SSL_VERIFYHOST => false
		]);

		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
		curl_close($curl);

		// Jika penerima belum terdaftar di Convia (HTTP 404), otomatis daftarkan customer lalu kirim ulang
		if ($httpCode == 404) {
			$custCh = curl_init('https://api.convia.id/api/v1/public/customers');
			curl_setopt_array($custCh, [
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_POST           => true,
				CURLOPT_POSTFIELDS     => json_encode(['phone_number' => $penerima]),
				CURLOPT_HTTPHEADER     => [
					'Content-Type: application/json',
					'Authorization: Bearer ' . $apiKey
				],
				CURLOPT_TIMEOUT        => 5
			]);
			curl_exec($custCh);
			curl_close($custCh);

			// Kirim ulang pesan
			$curl2 = curl_init();
			curl_setopt_array($curl2, [
				CURLOPT_URL            => $apiUrl,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_POST           => true,
				CURLOPT_POSTFIELDS     => json_encode($payload),
				CURLOPT_HTTPHEADER     => [
					'Content-Type: application/json',
					'Authorization: Bearer ' . $apiKey
				],
				CURLOPT_TIMEOUT        => 10
			]);
			$response = curl_exec($curl2);
			$httpCode = curl_getinfo($curl2, CURLINFO_HTTP_CODE);
			curl_close($curl2);
		}

		if ($response && ($httpCode >= 200 && $httpCode < 300)) {
			$json = json_decode($response, true);
			if (is_array($json)) {
				// Cek jika API mengembalikan status error eksplisit
				if (isset($json['status']) && ($json['status'] === false || $json['status'] === 'error' || $json['status'] === 'failed')) {
					if (function_exists('log_message')) {
						log_message('error', 'Convia Send WA Error status: ' . $response);
					}
					return false;
				}
				if (isset($json['success']) && ($json['success'] === false || $json['success'] === 'false')) {
					if (function_exists('log_message')) {
						log_message('error', 'Convia Send WA Error success=false: ' . $response);
					}
					return false;
				}
			}
			// HTTP 2xx diterima oleh Convia gateway, anggap sukses terkirim
			return true;
		}

		if (function_exists('log_message')) {
			log_message('error', 'Convia Send WA Error (HTTP ' . $httpCode . '): ' . $response);
		}
	}

	return false;
}

/**
 * Kirim pesan WhatsApp group via Convia API (https://app.convia.id)
 */
function sendWaConviaGroup($dataSend)
{
	if (empty($dataSend['penerima']) || empty($dataSend['pesan'])) {
		return false;
	}

	$fallbackKey = base64_decode('c2tfbGl2ZV8zQWtxTTd0S1JhZGVsR1I2d0JJbjZnU05FR3JJa0pLMGZCN09hSFRMaXpF');
	$apiKey = defined('CONVIA_API_KEY') ? CONVIA_API_KEY : (getenv('CONVIA_API_KEY') ?: (getenv('CONVIA_SECRET_KEY') ?: (isset($_ENV['CONVIA_API_KEY']) ? $_ENV['CONVIA_API_KEY'] : (isset($_ENV['CONVIA_SECRET_KEY']) ? $_ENV['CONVIA_SECRET_KEY'] : (isset($_SERVER['CONVIA_API_KEY']) ? $_SERVER['CONVIA_API_KEY'] : (isset($_SERVER['CONVIA_SECRET_KEY']) ? $_SERVER['CONVIA_SECRET_KEY'] : $fallbackKey))))));
	if (empty($apiKey) && function_exists('get_instance')) {
		$CI = &get_instance();
		if ($CI && isset($CI->config)) {
			$apiKey = $CI->config->item('convia_api_key') ?: ($CI->config->item('CONVIA_API_KEY') ?: $fallbackKey);
		}
	}

	if (empty($apiKey)) {
		$apiKey = $fallbackKey;
	}

	$pesan = urldecode($dataSend['pesan']);
	if (!preg_match('/_Sistem Office PT Visi Yosindo Medikal_/i', $pesan)) {
		$pesan = rtrim($pesan) . "\n_Sistem Office PT Visi Yosindo Medikal_";
	}
	$apiUrl = defined('CONVIA_API_URL') ? CONVIA_API_URL : (getenv('CONVIA_API_URL') ?: 'https://api.convia.id/api/v1/public/messages/send');

	$payload = [
		'target'  => $dataSend['penerima'],
		'group'   => $dataSend['penerima'],
		'message' => $pesan,
		'is_group'=> true
	];

	if (function_exists('curl_init')) {
		$curl = curl_init();
		curl_setopt_array($curl, [
			CURLOPT_URL            => $apiUrl,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => json_encode($payload),
			CURLOPT_HTTPHEADER     => [
				'Content-Type: application/json',
				'Authorization: Bearer ' . $apiKey,
				'x-api-key: ' . $apiKey
			],
			CURLOPT_TIMEOUT        => 8,
			CURLOPT_CONNECTTIMEOUT => 4,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_SSL_VERIFYHOST => false
		]);

		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
		curl_close($curl);

		if ($response && ($httpCode >= 200 && $httpCode < 300)) {
			$json = json_decode($response, true);
			if (is_array($json)) {
				if (isset($json['status']) && ($json['status'] === false || $json['status'] === 'error' || $json['status'] === 'failed')) {
					return false;
				}
				if (isset($json['success']) && ($json['success'] === false || $json['success'] === 'false')) {
					return false;
				}
			}
			return true;
		}
	}

	return false;
}

//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
// INTEGRASI FONNTE WHATSAPP API (md.fonnte.com / fonnte.com) + ANTI-BAN SEQUENTIAL QUEUE (1-BY-1)
//----------------------------------------------------------------------------------------------------------------------------------------------------------------------

/**
 * Ambil slot waktu pengiriman berikutnya secara berurutan (1 per 1, tidak pernah bersamaan)
 * Menggunakan atomic file-locking (flock) agar aman meskipun banyak request/loop bersamaan.
 *
 * @param bool $isGroup Apakah target adalah grup WA (@g.us)
 * @param int|null $customMinDelay Minimal jeda detik khusus (opsional)
 * @return int Unix timestamp jadwal pengiriman berikutnya
 */
function getNextFonnteQueueSlot($isGroup = false, $customMinDelay = null)
{
	$now = time();
	$queueDir = (defined('APPPATH') && is_dir(APPPATH . 'cache') && is_writable(APPPATH . 'cache'))
		? rtrim(APPPATH . 'cache', '/\\') . DIRECTORY_SEPARATOR . 'vym_wa_locks'
		: sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vym_wa_locks';

	if (!is_dir($queueDir)) {
		@mkdir($queueDir, 0777, true);
	}

	$queueFile = $queueDir . DIRECTORY_SEPARATOR . 'fonnte_sequential_queue.lock';
	$fp = @fopen($queueFile, 'c+');

	// Tentukan jeda acak (random jitter) seperti manusia agar tidak terdeteksi pola robot
	if ($isGroup) {
		$minGap = ($customMinDelay !== null && (int)$customMinDelay > 0) ? (int)$customMinDelay : 60;
		$randomGap = mt_rand($minGap, $minGap + 15); // 60 - 75 detik untuk grup
		$firstWait = $randomGap;
	} else {
		$minGap = ($customMinDelay !== null && (int)$customMinDelay > 0) ? (int)$customMinDelay : 20;
		$randomGap = mt_rand($minGap, $minGap + 20); // 20 - 40 detik antar pesan personal
		$firstWait = mt_rand(5, 10); // 5 - 10 detik untuk pesan pertama saat antrean kosong
	}

	if (!$fp) {
		return $now + $firstWait;
	}

	if (@flock($fp, LOCK_EX)) {
		rewind($fp);
		$content = trim((string)stream_get_contents($fp));
		$lastScheduled = is_numeric($content) ? (int)$content : 0;

		if ($lastScheduled < $now) {
			// Antrean sedang kosong: jadwalkan pesan pertama dengan jeda awal
			$nextSchedule = $now + $firstWait;
		} else {
			// Antrean sedang berjalan: susun pesan ini tepat SETELAH pesan terakhir + jeda acak
			$nextSchedule = $lastScheduled + $randomGap;
		}

		ftruncate($fp, 0);
		rewind($fp);
		fwrite($fp, (string)$nextSchedule);
		fflush($fp);
		@flock($fp, LOCK_UN);
	} else {
		$nextSchedule = $now + $randomGap;
	}

	fclose($fp);
	return $nextSchedule;
}

/**
 * Kirim pesan WhatsApp personal/group via Fonnte API (https://fonnte.com)
 * Dilengkapi proteksi Anti-Ban: Sequential Queue 1-per-1, Random Delay, Typing Indicator, & Unique Message Hash.
 * 
 * @param array $dataSend ['penerima' => '0812...', 'pesan' => '...', 'file' => '...']
 * @return bool
 */
function sendWaFonnte($dataSend)
{
	if (empty($dataSend['penerima']) || empty($dataSend['pesan'])) {
		return false;
	}

	$token = defined('FONNTE_TOKEN') ? FONNTE_TOKEN : (getenv('FONNTE_TOKEN') ?: (isset($_ENV['FONNTE_TOKEN']) ? $_ENV['FONNTE_TOKEN'] : ''));
	if (empty($token) && function_exists('get_instance')) {
		$CI = &get_instance();
		if ($CI && isset($CI->config)) {
			$token = $CI->config->item('fonnte_token');
		}
	}
	if (empty($token)) {
		$token = 'fBHmpx7vjoVqVzMwawSa';
	}

	$raw_penerima = trim((string)$dataSend['penerima']);
	$group_mappings = [
		'MARKETING PT. VYM'       => '6281261457547-1569293240@g.us',
		'TEKNISI MEDIKAL PT. VYM' => '6281261457547-1578895457@g.us',
		'Gudang PT. VYM'          => '6281261457547-1572316215@g.us',
		'VISILAB'                 => '6282292491248-1534836596@g.us',
		'Notifikasi tes'          => '120363429248456823@g.us'
	];

	if (isset($group_mappings[$raw_penerima])) {
		$penerima = $group_mappings[$raw_penerima];
	} elseif (isset($group_mappings[urldecode($raw_penerima)])) {
		$penerima = $group_mappings[urldecode($raw_penerima)];
	} elseif (strpos($raw_penerima, '@g.us') !== false) {
		$penerima = $raw_penerima;
	} else {
		$penerima = preg_replace('/[^0-9]/', '', $raw_penerima);
		if (substr($penerima, 0, 2) == '08') {
			$penerima = '0' . substr($penerima, 1);
		}
		if (empty($penerima)) {
			$penerima = $raw_penerima;
		}
	}

	$isGroup = (strpos($penerima, '@g.us') !== false);

	$pesan = urldecode($dataSend['pesan']);
	if (empty($dataSend['raw_chat'])) {
		if (!preg_match('/_Sistem Office PT Visi Yosindo Medikal_/i', $pesan)) {
			$pesan = rtrim($pesan) . "\n_Sistem Office PT Visi Yosindo Medikal_";
		}

		// Tambahkan penanda waktu & kode referensi mikro unik agar hash pesan tidak 100% identik saat kirim beruntun (Anti-Bulk Fingerprint)
		$uniqueRef = date('H:i') . ' • #' . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 4));
		if (strpos($pesan, '• #') === false) {
			$pesan = rtrim($pesan) . "\n`[" . $uniqueRef . "]`";
		}
	}

	$apiUrl = defined('FONNTE_API_URL') ? FONNTE_API_URL : 'https://api.fonnte.com/send';

	if (!empty($dataSend['immediate'])) {
		$payload = [
			'target'      => $penerima,
			'message'     => $pesan,
			'countryCode' => '62',
			'delay'       => '0',
			'typing'      => false
		];
	} else {
		// Hitung slot antrean 1-per-1 secara berurutan (tidak pernah kirim serentak di detik yang sama)
		$customMinDelay = (isset($dataSend['delay']) && is_numeric($dataSend['delay'])) ? (int)$dataSend['delay'] : null;
		$scheduledSlot = getNextFonnteQueueSlot($isGroup, $customMinDelay);

		$payload = [
			'target'      => $penerima,
			'message'     => $pesan,
			'countryCode' => '62',
			'delay'       => $isGroup ? '60-75' : '20-40',
			'schedule'    => (string)$scheduledSlot,
			'typing'      => true,
			'duration'    => (string)mt_rand(3, 6)
		];
	}

	if (isset($dataSend['file']) && !empty($dataSend['file'])) {
		$payload['url'] = $dataSend['file'];
	}

	if (function_exists('curl_init')) {
		$curl = curl_init();
		curl_setopt_array($curl, [
			CURLOPT_URL            => $apiUrl,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => $payload,
			CURLOPT_HTTPHEADER     => [
				'Authorization: ' . $token
			],
			CURLOPT_TIMEOUT        => 8,
			CURLOPT_CONNECTTIMEOUT => 4,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_SSL_VERIFYHOST => false
		]);

		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
		curl_close($curl);

		if ($response && ($httpCode >= 200 && $httpCode < 300)) {
			$json = json_decode($response, true);
			if (is_array($json)) {
				if (isset($json['status']) && ($json['status'] === false || $json['status'] === 'false' || $json['status'] === 'error' || $json['status'] === 'failed')) {
					return false;
				}
			}
			return true;
		}
	}

	return false;
}

function sendWaFonnteGroup($dataSend)
{
	if (!isset($dataSend['delay'])) {
		$dataSend['delay'] = '60';
	}
	if (!isset($dataSend['schedule'])) {
		$dataSend['schedule'] = time() + 60;
	}
	return sendWaFonnte($dataSend);
}

/**
 * Helper untuk mendeteksi apakah suatu PO merupakan PO After Sales (produk / jasa teknisi / sparepart / diajukan oleh After Sales atau Teknisi)
 */
if (!function_exists('isPoAfterSales')) {
	function isPoAfterSales($data = [], $po = null)
	{
		// 1. Cek explicit flag
		if (isset($data['is_after_sales'])) {
			return (bool)$data['is_after_sales'];
		}

		$nama_sales = !empty($data['nama_sales']) ? $data['nama_sales'] : (!empty($po->nama_sales) ? $po->nama_sales : (!empty($po->nama_pembuat) ? $po->nama_pembuat : ''));

		// 2. Cek nama sales / pengaju
		if (!empty($nama_sales)) {
			if (
				stripos($nama_sales, 'after sales') !== false ||
				stripos($nama_sales, 'aftersales') !== false ||
				stripos($nama_sales, 'after-sales') !== false ||
				stripos($nama_sales, 'teknisi') !== false
			) {
				return true;
			}
		}

		// 3. Cek id_sales atau created_by (747 = After Sales, 737 = Teknisi)
		$id_sales   = !empty($data['id_sales']) ? (int)$data['id_sales'] : (!empty($po->id_sales) ? (int)$po->id_sales : 0);
		$created_by = !empty($data['created_by']) ? (int)$data['created_by'] : (!empty($po->created_by) ? (int)$po->created_by : 0);
		if ($id_sales === 747 || $id_sales === 737 || $created_by === 747 || $created_by === 737) {
			return true;
		}

		// 4. Cek jabatan pembuat / pengaju
		if (!empty($po->jabatan_pembuat)) {
			if (stripos($po->jabatan_pembuat, 'after sales') !== false || stripos($po->jabatan_pembuat, 'teknisi') !== false) {
				return true;
			}
		}

		// 5. Cek items dari array $data jika dikirim langsung
		$raw_items = $data['items'] ?? ($data['indent_items'] ?? []);
		if (!empty($raw_items) && is_array($raw_items)) {
			foreach ($raw_items as $it) {
				$nm = is_object($it) ? ($it->nama_barang ?? '') : ($it['nama_barang'] ?? '');
				$tp = is_object($it) ? ($it->tipe_barang ?? '') : ($it['tipe_barang'] ?? '');
				if (
					stripos($nm, 'after sales') !== false || stripos($nm, 'aftersales') !== false || stripos($nm, 'after-sales') !== false ||
					stripos($nm, 'spare part') !== false || stripos($nm, 'sparepart') !== false ||
					stripos($nm, 'service') !== false || stripos($nm, 'servis') !== false ||
					stripos($tp, 'after sales') !== false || stripos($tp, 'aftersales') !== false || stripos($tp, 'after-sales') !== false ||
					stripos($tp, 'spare part') !== false || stripos($tp, 'sparepart') !== false ||
					stripos($tp, 'service') !== false || stripos($tp, 'servis') !== false
				) {
					return true;
				}
			}
		}

		// 6. Cek items di database jika id_po tersedia
		$id_po = !empty($data['id_po']) ? (int)$data['id_po'] : (!empty($po->id_po) ? (int)$po->id_po : 0);
		if ($id_po > 0) {
			$CI =& get_instance();
			if (isset($CI->db)) {
				$found = $CI->db->select('id_item')
					->from('po_masuk_item')
					->where('id_po', $id_po)
					->group_start()
						->like('nama_barang', 'after sales')
						->or_like('nama_barang', 'aftersales')
						->or_like('nama_barang', 'after-sales')
						->or_like('nama_barang', 'spare part')
						->or_like('nama_barang', 'sparepart')
						->or_like('nama_barang', 'service')
						->or_like('nama_barang', 'servis')
						->or_like('tipe_barang', 'after sales')
						->or_like('tipe_barang', 'aftersales')
						->or_like('tipe_barang', 'after-sales')
						->or_like('tipe_barang', 'spare part')
						->or_like('tipe_barang', 'sparepart')
						->or_like('tipe_barang', 'service')
						->or_like('tipe_barang', 'servis')
					->group_end()
					->limit(1)
					->get()
					->row();
				if ($found) {
					return true;
				}
			}
		}

		return false;
	}
}

if (!function_exists('isPoVisilab')) {
	/**
	 * Deteksi apakah PO merupakan produk / layanan Visilab (Kalibrasi, UKES, UPAR, TLD, dll.)
	 * agar notifikasi PO ikut masuk ke Grup WhatsApp VISILAB.
	 */
	function isPoVisilab($data = [], $po = null)
	{
		if (empty($po) && !empty($data['po']) && is_object($data['po'])) {
			$po = $data['po'];
		}
		if (!empty($po->is_proses_visilab) || !empty($data['is_proses_visilab']) || !empty($po->is_visilab) || !empty($data['is_visilab'])) {
			return true;
		}
		// Visilab hanya bila dicentang manual di form (tidak lagi ditebak dari kata kunci item).
		return false;
	}
}

if (!function_exists('isPoPenjualanKantor')) {
	/**
	 * Deteksi PO Penjualan Kantor (Kantor Pusat / CRO: Yolanda, Bob Ariyos, Buldani, CRO, Agata)
	 * yang nominalnya disembunyikan ("Rp xxxx") di notifikasi grup WA & tampilan marketing.
	 */
	function isPoPenjualanKantor($data = [], $po = null)
	{
		if (empty($po) && !empty($data['po']) && is_object($data['po'])) {
			$po = $data['po'];
		}
		if (isPoVisilab($data, $po) || isPoAfterSales($data, $po)) {
			return false;
		}

		$idSales = (int)($data['id_sales'] ?? ($po->id_sales ?? 0));
		if (in_array($idSales, [105, 745, 754, 755, 737], true)) {
			return false;
		}
		if (in_array($idSales, [33, 54, 72, 77, 725, 747], true)) {
			return true;
		}

		$namaSales = strtolower(trim((string)($data['nama_sales'] ?? ($po->nama_sales ?? ''))));
		if ($namaSales === '' || strpos($namaSales, 'tamrin') !== false || strpos($namaSales, 'nurdiansyah') !== false) {
			return false;
		}
		return (bool)preg_match('/kantor\s*pusat|\bcro\b|customer\s*relation|yolanda|bob\s*ariyos|buldani|syarifah|agata/i', $namaSales);
	}
}

if (!function_exists('maskPoNominalLeadingDigit')) {
	/**
	 * Masking nominal untuk notifikasi WA Grup: hanya tampil angka depan, sisanya 'x'.
	 * Contoh: 150000000 -> "Rp 1xx.xxx.xxx", 5000000 -> "Rp 5.xxx.xxx".
	 */
	function maskPoNominalLeadingDigit($rawNominal)
	{
		if (!is_numeric($rawNominal) || (float)$rawNominal <= 0) {
			return !empty($rawNominal) ? (string)$rawNominal : '-';
		}
		$formatted = number_format((float)$rawNominal, 0, ',', '.');
		$keptFirst = false;
		$masked = preg_replace_callback('/\d/', function ($m) use (&$keptFirst) {
			if (!$keptFirst) {
				$keptFirst = true;
				return $m[0];
			}
			return 'x';
		}, $formatted);
		return 'Rp ' . $masked;
	}
}

if (!function_exists('maskPoNominalForGroup')) {
	function maskPoNominalForGroup($rawNominal, $data = [], $po = null)
	{
		if (isPoPenjualanKantor($data, $po)) {
			return 'Rp xxxx';
		}
		return maskPoNominalLeadingDigit($rawNominal);
	}
}

if (!function_exists('_appendVisilabGroupIfNeeded')) {
	function _appendVisilabGroupIfNeeded($targets, $data = [], $po = null)
	{
		if (isPoVisilab($data, $po)) {
			$targets[] = defined('WA_GROUP_VISILAB') ? WA_GROUP_VISILAB : '6282292491248-1534836596@g.us';
		}
		return array_values(array_unique(array_filter($targets)));
	}
}

/**
 * Notifikasi Pengajuan PO Baru dari Marketing / After Sales ke Grup WhatsApp
 */
function waPoPengajuanBaruGroup($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	$marketingGroup = defined('WA_GROUP_MARKETING') ? WA_GROUP_MARKETING : (getenv('WA_GROUP_MARKETING') ?: (isset($_ENV['WA_GROUP_MARKETING']) ? $_ENV['WA_GROUP_MARKETING'] : '6281261457547-1569293240@g.us'));
	$teknisiGroup   = defined('WA_GROUP_TEKNISI') ? WA_GROUP_TEKNISI : (getenv('WA_GROUP_TEKNISI') ?: (isset($_ENV['WA_GROUP_TEKNISI']) ? $_ENV['WA_GROUP_TEKNISI'] : '6281261457547-1578895457@g.us'));

	$is_after_sales = isPoAfterSales($data);
	$targetGroup    = $is_after_sales ? $teknisiGroup : $marketingGroup;
	if (!empty($data['groupPenerima'])) {
		$targetGroup = $data['groupPenerima'];
	}

	$no_po = !empty($data['no_po']) ? $data['no_po'] : '-';
	$kode_masuk = !empty($data['kode_masuk']) ? $data['kode_masuk'] : '-';
	$nama_customer = !empty($data['nama_customer']) ? $data['nama_customer'] : '-';
	$nama_sales = !empty($data['nama_sales']) ? $data['nama_sales'] : '-';
	$nominal_po = maskPoNominalForGroup($data['nominal_po'] ?? 0, $data, $data['po'] ?? null);
	$sistem_bayar = !empty($data['sistem_pembayaran']) ? $data['sistem_pembayaran'] : '-';
	$sistem_pajak = !empty($data['sistem_perpajakan']) ? $data['sistem_perpajakan'] : '-';
	$link = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';

	$pesan = "*NOTIFIKASI PENGAJUAN PO BARU*\n\n" .
		"Halo Tim Marketing, CRO, & Management,\n" .
		"Marketing telah menginput pengajuan *PO Customer Baru* ke dalam sistem:\n\n" .
		"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
		"📄 *No. PO*: " . $no_po . "\n" .
		"🏢 *Customer*: " . $nama_customer . "\n" .
		"👤 *Marketing/Sales*: " . $nama_sales . "\n" .
		"💳 *Sistem Bayar*: " . $sistem_bayar . "\n" .
		"🏛 *Perpajakan*: " . $sistem_pajak . "\n" .
		"💰 *Nilai Total*: " . $nominal_po . "\n\n" .
		"Mohon kepada PIC terkait (*CRO & Management*) untuk memeriksa dan mengkroscek data pada tautan berikut:\n" .
		$link . "\n\n" .
		"Terima Kasih.";

	$targets = _appendVisilabGroupIfNeeded([$targetGroup], $data, $data['po'] ?? null);
	$res = false;
	foreach ($targets as $tg) {
		$res = sendWaGroup([
			'penerima' => $tg,
			'pesan'    => $pesan
		]);
	}

	return $res;
}

/**
 * Notifikasi WhatsApp Group (Fonnte) saat PO Masuk lolos kroscek (Status = Sesuai / Di-ACC CRO)
 */

/**
 * Notifikasi WhatsApp Group saat Stok PO Tidak Ready (Status = HOLD / INDENT)
 */
function waPoIndentGroup($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	$marketingGroup = defined('WA_GROUP_MARKETING') ? WA_GROUP_MARKETING : (getenv('WA_GROUP_MARKETING') ?: (isset($_ENV['WA_GROUP_MARKETING']) ? $_ENV['WA_GROUP_MARKETING'] : '6281261457547-1569293240@g.us'));
	$teknisiGroup   = defined('WA_GROUP_TEKNISI') ? WA_GROUP_TEKNISI : (getenv('WA_GROUP_TEKNISI') ?: (isset($_ENV['WA_GROUP_TEKNISI']) ? $_ENV['WA_GROUP_TEKNISI'] : '6281261457547-1578895457@g.us'));
	$gudangGroup    = defined('WA_GROUP_GUDANG') ? WA_GROUP_GUDANG : '6281261457547-1572316215@g.us';

	$po = $data['po'] ?? null;
	$is_after_sales = isPoAfterSales($data, $po);
	$baseGroup      = $is_after_sales ? $teknisiGroup : $marketingGroup;

	$no_po = !empty($data['no_po']) ? $data['no_po'] : '-';
	$kode_masuk = !empty($data['kode_masuk']) ? $data['kode_masuk'] : '-';
	$nama_customer = !empty($data['nama_customer']) ? $data['nama_customer'] : '-';
	$nama_sales = !empty($data['nama_sales']) ? $data['nama_sales'] : '-';
	$catatan = !empty($data['catatan']) ? $data['catatan'] : 'Stok barang tidak ready di gudang (Indent).';
	$link = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';

	$pesan = "🟠 *NOTIFIKASI PO STATUS: HOLD / INDENT*\n\n" .
		"Halo Tim Gudang, " . ($is_after_sales ? "Teknisi" : "Marketing") . ", & Visilab,\n" .
		"PO Masuk berikut saat ini berstatus *HOLD / INDENT* karena stok barang belum tersedia di gudang:\n\n" .
		"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
		"📄 *No. PO*: " . $no_po . "\n" .
		"🏢 *Customer*: " . $nama_customer . "\n" .
		"👤 *Sales*: " . $nama_sales . "\n" .
		"🟠 *Informasi Status [ORANYE - INDENT]*: Stok barang belum ready di gudang.\n" .
		"📝 *Catatan CRO*: " . $catatan . "\n\n" .
		"PO akan dilanjutkan ke tahap berikutnya setelah stok fisik barang tiba dan ready di gudang.\n" .
		"Cek detail PO:\n" . $link . "\n\n" .
		"Terima Kasih.";

	$targets = !empty($data['groupPenerima']) ? [$data['groupPenerima']] : _appendVisilabGroupIfNeeded([$baseGroup, $gudangGroup], $data, $po);
	$res = false;
	foreach ($targets as $idx => $tg) {
		$res = sendWaGroup([
			'penerima' => $tg,
			'pesan'    => $pesan
		]);
	}

	return $res;
}

/**
 * Notifikasi WhatsApp Group saat PO Disetujui GM (PO BISA DIPROSES - Semua Divisi & Gudang)
 */
function waPoSiapDiprosesGroup($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	$marketingGroup = defined('WA_GROUP_MARKETING') ? WA_GROUP_MARKETING : (getenv('WA_GROUP_MARKETING') ?: (isset($_ENV['WA_GROUP_MARKETING']) ? $_ENV['WA_GROUP_MARKETING'] : '6281261457547-1569293240@g.us'));
	$teknisiGroup   = defined('WA_GROUP_TEKNISI') ? WA_GROUP_TEKNISI : (getenv('WA_GROUP_TEKNISI') ?: (isset($_ENV['WA_GROUP_TEKNISI']) ? $_ENV['WA_GROUP_TEKNISI'] : '6281261457547-1578895457@g.us'));
	$gudangGroup    = defined('WA_GROUP_GUDANG') ? WA_GROUP_GUDANG : '6281261457547-1572316215@g.us';

	$po = $data['po'] ?? null;
	$is_after_sales = isPoAfterSales($data, $po);
	$baseGroup      = $is_after_sales ? $teknisiGroup : $marketingGroup;

	$no_po = !empty($data['no_po']) ? $data['no_po'] : '-';
	$kode_masuk = !empty($data['kode_masuk']) ? $data['kode_masuk'] : '-';
	$nama_customer = !empty($data['nama_customer']) ? $data['nama_customer'] : '-';
	$nama_sales = !empty($data['nama_sales']) ? $data['nama_sales'] : '-';
	$nominal_po = maskPoNominalForGroup($data['nominal_po'] ?? 0, $data, $data['po'] ?? null);
	$link = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';

	$pesan = "🟢 *NOTIFIKASI PO DISETUJUI GM — PO BISA DIPROSES*\n\n" .
		"Halo Tim " . ($is_after_sales ? "Teknisi" : "Marketing") . ", Visilab, Gudang, Accounting, & Pajak,\n" .
		"PO berikut telah *DISETUJUI SEMUA HINGGA GENERAL MANAGER (GM)*:\n" .
		"🟢 *Keterangan*: *PO BISA DIPROSES*\n\n" .
		"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
		"📄 *No. PO*: " . $no_po . "\n" .
		"🏢 *Customer*: " . $nama_customer . "\n" .
		"👤 *Sales*: " . $nama_sales . "\n" .
		"💰 *Nilai Total*: " . $nominal_po . "\n\n" .
		"📋 *MOHON MASUKKAN DOKUMEN KELENGKAPAN PO PADA LINK SISTEM:*\n" .
		"1. *ACCOUNTING (ACC)*: Masukkan Link Invoice, Kwitansi, berkas pembayaran lainnya.\n" .
		"2. *GUDANG*: Masukkan Link Surat Jalan (SJ), Resi Pengiriman, Packing List, SSTB/BAST.\n" .
		"3. *PAJAK*: Masukkan Link Faktur Pajak, Bukti Potong, Link PPBJ dan Endorsement jika ada.\n" .
		"4. *CRO*: Masukkan bukti link pengiriman dokumen digital ke customer jika ada.\n\n" .
		"Tautan Sistem PO:\n" . $link . "\n\n" .
		"Terima Kasih atas kerja sama seluruh divisi!";

	$targets = !empty($data['groupPenerima']) ? [$data['groupPenerima']] : _appendVisilabGroupIfNeeded([$baseGroup, $gudangGroup], $data, $po);
	$res = false;
	foreach ($targets as $idx => $tg) {
		$res = sendWaGroup([
			'penerima' => $tg,
			'pesan'    => $pesan
		]);
	}

	return $res;
}

/**
 * Notifikasi WhatsApp Group saat Kelengkapan Dokumen Diperbarui oleh Suatu Divisi
 */
function waPoUpdateDokumenGroup($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	$marketingGroup = defined('WA_GROUP_MARKETING') ? WA_GROUP_MARKETING : (getenv('WA_GROUP_MARKETING') ?: (isset($_ENV['WA_GROUP_MARKETING']) ? $_ENV['WA_GROUP_MARKETING'] : '6281261457547-1569293240@g.us'));
	$teknisiGroup   = defined('WA_GROUP_TEKNISI') ? WA_GROUP_TEKNISI : (getenv('WA_GROUP_TEKNISI') ?: (isset($_ENV['WA_GROUP_TEKNISI']) ? $_ENV['WA_GROUP_TEKNISI'] : '6281261457547-1578895457@g.us'));

	$po = $data['po'] ?? null;
	if (!$po && !empty($data['no_po'])) {
		$CI =& get_instance();
		if (isset($CI->db)) {
			$po = $CI->db->get_where('po_masuk', ['no_po' => $data['no_po'], 'deleted' => 0])->row();
		}
	}

	$is_after_sales  = isPoAfterSales($data, $po);
	$is_visilab_flow = !empty($po->is_proses_visilab) || !empty($data['is_proses_visilab']);
	$targetGroup     = ($is_after_sales && !$is_visilab_flow) ? $teknisiGroup : $marketingGroup;
	if (!empty($data['groupPenerima'])) {
		$targetGroup = $data['groupPenerima'];
	}

	$no_po = !empty($data['no_po']) ? $data['no_po'] : '-';
	$divisi = !empty($data['divisi']) ? $data['divisi'] : 'Operasional';
	$user_nama = !empty($data['user_nama']) ? $data['user_nama'] : 'Staf';
	$detail_doc = !empty($data['detail_doc']) ? $data['detail_doc'] : 'Dokumen kelengkapan';
	$link = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';

	$pesan = "📂 *UPDATE DOKUMEN KELENGKAPAN PO (" . strtoupper($divisi) . ")*\n\n" .
		"Tim *" . strtoupper($divisi) . "* (" . $user_nama . ") telah memperbarui dokumen pemenuhan untuk:\n\n" .
		"📄 *No. PO*: " . $no_po . "\n" .
		"📑 *Dokumen Diperbarui*: " . $detail_doc . "\n\n" .
		"Silakan cek tautan berikut:\n" . $link . "\n\n" .
		"Terima Kasih.";

	$targets = _appendVisilabGroupIfNeeded([$targetGroup], $data, $po);
	$res = false;
	foreach ($targets as $tg) {
		$res = sendWaGroup([
			'penerima' => $tg,
			'pesan'    => $pesan
		]);
	}

	return $res;
}

function waPoLolosKroscekGroup($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	$marketingGroup = defined('WA_GROUP_MARKETING') ? WA_GROUP_MARKETING : (getenv('WA_GROUP_MARKETING') ?: (isset($_ENV['WA_GROUP_MARKETING']) ? $_ENV['WA_GROUP_MARKETING'] : '6281261457547-1569293240@g.us'));
	$teknisiGroup   = defined('WA_GROUP_TEKNISI') ? WA_GROUP_TEKNISI : (getenv('WA_GROUP_TEKNISI') ?: (isset($_ENV['WA_GROUP_TEKNISI']) ? $_ENV['WA_GROUP_TEKNISI'] : '6281261457547-1578895457@g.us'));

	$is_after_sales = isPoAfterSales($data);
	$targetGroup    = $is_after_sales ? $teknisiGroup : $marketingGroup;
	if (!empty($data['groupPenerima'])) {
		$targetGroup = $data['groupPenerima'];
	}

	$no_po = !empty($data['no_po']) ? $data['no_po'] : '-';
	$nama_customer = !empty($data['nama_customer']) ? $data['nama_customer'] : '-';
	$nama_sales = !empty($data['nama_sales']) ? $data['nama_sales'] : '-';
	$nominal_po = maskPoNominalForGroup($data['nominal_po'] ?? 0, $data, $data['po'] ?? null);
	$verifier = !empty($data['verifier']) ? $data['verifier'] : 'CRO';
	$catatan = !empty($data['catatan']) ? $data['catatan'] : '-';
	$link = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';

	$pesan = "*NOTIFIKASI PO LOLOS KROSCEK (CRO)*\n\n" .
		"Halo Rekan-Rekan Tim Marketing & Operasional,\n" .
		"PO Masuk berikut telah *DIVERIFIKASI / DISETUJUI (SESUAI)* oleh CRO:\n\n" .
		"📄 *No. PO*: " . $no_po . "\n" .
		"🏢 *Customer*: " . $nama_customer . "\n" .
		"👤 *Sales*: " . $nama_sales . "\n" .
		"💰 *Nilai PO*: " . $nominal_po . "\n" .
		"✅ *Kroscek oleh*: " . $verifier . "\n" .
		"📝 *Catatan CRO*: " . $catatan . "\n\n" .
		"Silakan periksa detail PO pada tautan berikut:\n" .
		$link . "\n\n" .
		"Terima Kasih.";

	$targets = _appendVisilabGroupIfNeeded([$targetGroup], $data, $data['po'] ?? null);
	$res = false;
	foreach ($targets as $tg) {
		$res = sendWaGroup([
			'penerima' => $tg,
			'pesan'    => $pesan
		]);
	}

	return $res;
}


/**
 * Notifikasi Tracking Progres Approval PO Customer ke Grup WhatsApp Marketing (& Grup Gudang untuk Indent / ACC GM)
 */
function waPoProgressGroup($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false; // Notifikasi PO dimatikan sementara
	}
	$marketingGroup = defined('WA_GROUP_MARKETING') ? WA_GROUP_MARKETING : (getenv('WA_GROUP_MARKETING') ?: (isset($_ENV['WA_GROUP_MARKETING']) ? $_ENV['WA_GROUP_MARKETING'] : '6281261457547-1569293240@g.us'));
	$teknisiGroup   = defined('WA_GROUP_TEKNISI') ? WA_GROUP_TEKNISI : (getenv('WA_GROUP_TEKNISI') ?: (isset($_ENV['WA_GROUP_TEKNISI']) ? $_ENV['WA_GROUP_TEKNISI'] : '6281261457547-1578895457@g.us'));
	$gudangGroup    = defined('WA_GROUP_GUDANG') ? WA_GROUP_GUDANG : '6281261457547-1572316215@g.us';

	$po = $data['po'] ?? null;

	$no_po         = !empty($data['no_po']) ? $data['no_po'] : (!empty($po->no_po) ? $po->no_po : '-');
	$kode_masuk    = !empty($data['kode_masuk']) ? $data['kode_masuk'] : (!empty($po->kode_masuk) ? $po->kode_masuk : '-');
	$nama_customer = !empty($data['nama_customer']) ? $data['nama_customer'] : (!empty($po->nama_customer) ? $po->nama_customer : (!empty($po->master_nama_customer) ? $po->master_nama_customer : '-'));
	$nama_sales    = !empty($data['nama_sales']) ? $data['nama_sales'] : (!empty($po->nama_sales) ? $po->nama_sales : (!empty($po->nama_pembuat) ? $po->nama_pembuat : '-'));

	$is_po_kantor  = isPoPenjualanKantor($data, $po);
	$raw_nominal   = $data['nominal_po'] ?? ($po->nominal_total_akhir ?? ($po->nominal_po ?? 0));
	$nominal       = maskPoNominalForGroup($raw_nominal, $data, $po);
	$link          = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';

	$stage         = strtolower($data['stage'] ?? '');
	$action_by     = $data['action_by'] ?? '';
	$action_status = strtolower($data['action_status'] ?? '');

	$cro_st = strtolower($data['cro_status'] ?? ($po->cro_status ?? ''));
	$acc_st = strtolower($data['acc_status'] ?? ($po->acc_status ?? ''));
	$pjk_st = strtolower($data['pajak_status'] ?? ($po->pajak_status ?? ''));
	$gm_st  = strtolower($data['gm_status'] ?? ($po->gm_status ?? ''));

	$cro_stok      = strtoupper(trim($po->cro_cek_stok ?? ''));
	$status_proses = strtoupper(trim($po->status_proses ?? ''));
	$indent_items  = $data['indent_items'] ?? [];
	$has_indent    = ($action_status === 'hold_indent' || $cro_st === 'hold_indent' || $status_proses === 'HOLD / INDENT' || $cro_stok === 'STOK TIDAK READY' || $cro_stok === 'PROSES SEBAGIAN' || !empty($indent_items));
	$is_batal_dp   = ($stage === 'batal_dp' || $action_status === 'dibatalkan' || $status_proses === 'DIBATALKAN');
	$is_gm_acc     = !$is_batal_dp && ($gm_st === 'disetujui' || ($stage === 'gm' && $action_status === 'disetujui'));
	$has_bukti_bayar          = !empty($data['bukti_bayar_link']) || !empty($po->doc_cro_bukti_bayar);
	$fin_bayar_st             = strtolower(trim((string)($po->finance_bayar_status ?? '')));
	$fin_bayar_jenis          = strtolower(trim((string)($data['finance_bayar_jenis'] ?? ($po->finance_bayar_jenis ?? ''))));
	$fin_bayar_nominal        = (float)($data['finance_bayar_nominal'] ?? ($po->finance_bayar_nominal ?? 0));
	$fin_bayar_label          = ($fin_bayar_jenis === 'dp') ? 'DP' : (($fin_bayar_jenis === 'lunas') ? 'LUNAS' : 'DANA MASUK');
	$is_bukti_bayar_approved  = ($fin_bayar_st === 'disetujui') || ($has_bukti_bayar && $fin_bayar_st === '');
	$is_waiting_payment       = !($stage === 'finance_bayar' && $action_status === 'disetujui') && (
		!empty($data['waiting_payment']) ||
		($is_gm_acc && $status_proses === 'MENUNGGU PEMBAYARAN' && !$is_bukti_bayar_approved)
	);
	$is_visilab      = isPoVisilab($data, $po);
	$is_visilab_flow = !empty($po->is_proses_visilab) || !empty($data['is_proses_visilab']);
	$visilab_jenis   = strtolower(trim((string)($po->visilab_jenis ?? ($data['visilab_jenis'] ?? ''))));
	$is_visilab_jasa = ($is_visilab_flow && $visilab_jenis === 'jasa');
	$finalApproverNm = $is_visilab_flow ? 'MANAGER VISILAB (BU MEGA)' : 'GM';
	$stage2RoleNm    = $is_visilab_flow ? 'Admin Visilab' : 'Accounting';

	$headerText = "*📋 UPDATE PROGRES APPROVAL PO CUSTOMER*";
	$statusHighlight = "";
	$statusColorInfo = "";

	if ($stage === 'baru') {
		$headerText = "*🔵 PENGAJUAN PO CUSTOMER BARU*";
		$statusHighlight = "🔵 *Status*: Menunggu Kroscek CRO\n";
		$statusColorInfo = "🔵 *Informasi Status [BIRU - BARU]*: PO baru telah diinput dan menunggu kroscek CRO.";
	} elseif ($stage === 'visilab_dispatch') {
		$headerText = "*🔬 PEMBERITAHUAN PROSES PO UNIT VISILAB*";
		$statusHighlight = "🟣 *Status Terkini*: Unit Visilab — Diteruskan CRO (" . $action_by . ") ke Grup Visilab ➡️ Menunggu PI / Cek Administrasi & Invoice (Admin Visilab)\n";
		$statusColorInfo = "🟣 *Informasi Status [PROSES VISILAB]*: CRO telah mengecek barang dan mengalihkan PO ini ke alur *PO Visilab* (*Admin Visilab* [PI, Administrasi & Invoice] ➔ *Pak Azhari* [Faktur Pajak] ➔ *Manager Visilab Bu Mega* [Approval Akhir]).";
	} elseif ($stage === 'visilab_pi') {
		$headerText = "*🧾 PROFORMA INVOICE (PI) TERBIT*";
		$statusHighlight = "🟣 *Status Terkini*: Proforma Invoice (PI) diterbitkan oleh *" . $action_by . "* ➡️ Menunggu Pembayaran Customer\n";
		$statusColorInfo = "🟣 *Informasi Status [PI TERBIT]*: Proforma Invoice (PI) telah diterbitkan. Setelah customer melakukan pembayaran, *Team Accounting / Senior Finance (Pak Dirangga)* dapat langsung melakukan *Approval Pembayaran (LUNAS / DP)* di dalam Sistem Office (atau setelah bukti bayar diupload).";
	} elseif ($stage === 'dokumen_lengkap') {
		$headerText = "*▶️ DOKUMEN PO DILENGKAPI — TIMER CRO BERJALAN KEMBALI*";
		$statusHighlight = "▶️ *Status Terkini*: Dokumen dilengkapi oleh " . $action_by . " ➡️ Menunggu Kroscek CRO (Timer Berjalan Kembali)\n";
		$statusColorInfo = "▶️ *Informasi Status [LANJUT KROSCEK]*: Marketing telah melengkapi dokumen PO. Timer SLA CRO otomatis berjalan kembali dan menunggu pemeriksaan CRO.";
	} elseif ($stage === 'bukti_bayar') {
		$sisa_inden = (int)($data['sisa_inden'] ?? 0);
		if ($action_status === 'menunggu_finance') {
			$headerText = "*💳 BUKTI PEMBAYARAN DIUPLOAD — MENUNGGU APPROVAL FINANCE*";
			$statusHighlight = "🟡 *Status Terkini*: Bukti pembayaran diupload oleh *" . $action_by . "* ➡️ Menunggu Approval *Senior Finance (Pak Dirangga)*\n";
			$statusColorInfo = "🟡 *Informasi Status [VERIFIKASI FINANCE]*: Bukti pembayaran telah diupload. Menunggu konfirmasi/approval *Pak Dirangga (Senior Finance)* bahwa dana sudah masuk ke rekening perusahaan.";
		} elseif ($is_gm_acc || $action_status === 'lunas_dp') {
			$headerText = "*🟢 BUKTI PEMBAYARAN DITERIMA — PO DAPAT DIPROSES SELURUHNYA*";
			$statusHighlight = ($sisa_inden > 0)
				? "🟢 *Status / Keterangan*: *PO dapat di proses seluruhnya* (Catatan: masih ada " . $sisa_inden . " item indent)\n"
				: "🟢 *Status / Keterangan*: *PO dapat di proses seluruhnya*\n";
			$statusColorInfo = "🟢 *Informasi Status [HIJAU - PEMBAYARAN DITERIMA]*: Bukti pembayaran telah diinput oleh " . $action_by . ". Status PO berubah menjadi *PO dapat di proses seluruhnya*.";
		} else {
			$headerText = "*💳 UPDATE BUKTI PEMBAYARAN PO*";
			$statusHighlight = "💳 *Status Terkini*: Bukti pembayaran telah diinput oleh " . $action_by . "\n";
			$statusColorInfo = "💳 *Informasi Status*: Bukti pembayaran telah diinput sebelum persetujuan final " . $finalApproverNm . ".";
		}
	} elseif ($stage === 'finance_bayar') {
		$sisa_inden = (int)($data['sisa_inden'] ?? 0);
		if ($action_status === 'disetujui') {
			$payDot      = ($fin_bayar_jenis === 'dp') ? '🔵' : '🟢';
			$nomInfoTxt  = ($fin_bayar_nominal > 0)
				? (' sebesar *' . maskPoNominalForGroup($fin_bayar_nominal, $data, $po) . '*')
				: '';
			$sisaInfoTxt = ($fin_bayar_jenis === 'dp' && $fin_bayar_nominal > 0 && is_numeric($raw_nominal) && (float)$raw_nominal > $fin_bayar_nominal)
				? (' (Sisa pelunasan: *' . maskPoNominalForGroup((float)$raw_nominal - $fin_bayar_nominal, $data, $po) . '*)')
				: '';
			if ($is_gm_acc) {
				$headerText = "*" . $payDot . " PEMBAYARAN " . $fin_bayar_label . " (APPROVED ACCOUNTING) — PO DAPAT DIPROSES*";
				$statusHighlight = ($sisa_inden > 0)
					? $payDot . " *Status / Keterangan*: Pembayaran *" . $fin_bayar_label . "*" . $nomInfoTxt . $sisaInfoTxt . " (Approved " . $action_by . ") — *PO dapat di proses seluruhnya* (Catatan: masih ada " . $sisa_inden . " item indent)\n"
					: $payDot . " *Status / Keterangan*: Pembayaran *" . $fin_bayar_label . "*" . $nomInfoTxt . $sisaInfoTxt . " (Approved " . $action_by . ") — *PO dapat di proses seluruhnya*\n";
				$statusColorInfo = $payDot . " *Informasi Status [APPROVAL PEMBAYARAN - " . $fin_bayar_label . "]*: Team Accounting (" . $action_by . ") mengonfirmasi pembayaran *" . $fin_bayar_label . "*" . $nomInfoTxt . $sisaInfoTxt . " telah masuk ke perusahaan. *PO dapat di proses seluruhnya*.";
			} else {
				$headerText = "*" . $payDot . " PEMBAYARAN " . $fin_bayar_label . " — APPROVED ACCOUNTING*";
				$nextAfterPay = $is_visilab_flow
					? '*Admin Visilab* update Invoice Final & minta terbit Faktur Pajak ke *Pak Azhari*'
					: '*Staff Accounting* terbitkan Invoice & lanjutkan proses PO';
				$statusHighlight = $payDot . " *Status Terkini*: Pembayaran *" . $fin_bayar_label . "*" . $nomInfoTxt . $sisaInfoTxt . " disetujui *" . $action_by . "* ➡️ Lanjut " . $nextAfterPay . "\n";
				$statusColorInfo = $payDot . " *Informasi Status [APPROVAL PEMBAYARAN - " . $fin_bayar_label . "]*: Team Accounting (" . $action_by . ") telah menyetujui pembayaran *" . $fin_bayar_label . "*" . $nomInfoTxt . $sisaInfoTxt . ". Mohon " . $nextAfterPay . ".";
			}
		} else {
			$headerText = "*🔴 PEMBAYARAN DITOLAK ACCOUNTING*";
			$statusHighlight = "🔴 *Status Terkini*: Pembayaran *BELUM SESUAI / BELUM MASUK* (oleh *" . $action_by . "*)\n";
			$statusColorInfo = "🔴 *Informasi Status [MERAH - PEMBAYARAN DITOLAK]*: Team Accounting (" . $action_by . ") menolak verifikasi pembayaran. Mohon periksa kembali mutasi/bukti transfer dan upload ulang.";
		}
	} elseif ($stage === 'inden_ready') {
		$updated_items = $data['updated_items'] ?? [];
		$sisa_inden    = (int)($data['sisa_inden'] ?? 0);
		$headerText    = "*🟢 UPDATE PEMENUHAN BARANG INDENT PO*";
		if ($is_gm_acc && $is_waiting_payment && $sisa_inden === 0) {
			$statusHighlight = "🟡 *Status / Keterangan*: Seluruh Barang Indent Ready — *PO dapat di Proses setelah pembayaran*\n";
			$statusColorInfo = "🟡 *Informasi Status [KUNING - MENUNGGU PEMBAYARAN]*: Seluruh barang indent telah tiba di gudang (" . implode(', ', $updated_items) . "). Karena pembayaran DP/Cash, *PO dapat di Proses setelah pembayaran* diinput CRO.";
		} elseif ($is_gm_acc && $sisa_inden === 0) {
			$statusHighlight = "🟢 *Status / Keterangan*: *PO BISA DIPROSES* (Seluruh Barang Indent Sudah Ready)\n";
			$statusColorInfo = "🟢 *Informasi Status [HIJAU - PO BISA DIPROSES]*: Seluruh barang indent telah tiba di gudang (" . implode(', ', $updated_items) . "). *PO BISA DIPROSES*.";
		} elseif ($sisa_inden === 0) {
			$statusHighlight = "🟢 *Status Terkini*: Seluruh Barang Indent Sudah READY (Oleh " . $action_by . ")\n";
			$statusColorInfo = "🟢 *Informasi Status [HIJAU - STOK READY]*: Barang indent telah ready di gudang (" . implode(', ', $updated_items) . ").";
		} else {
			$statusHighlight = "🟡 *Status Terkini*: Sebagian Barang Indent Sudah READY — Sisa " . $sisa_inden . " Item Indent\n";
			$statusColorInfo = "🟡 *Informasi Status [KUNING - PROSES SEBAGIAN]*: Barang tiba: " . implode(', ', $updated_items) . " (Masih ada " . $sisa_inden . " item indent).";
		}
	} elseif ($action_status === 'hold_pending' || $cro_st === 'hold_pending') {
		$headerText = "*⏸️ NOTIFIKASI PO HOLD PENDING — DOKUMEN BELUM LENGKAP*";
		$statusHighlight = "⏸️ *Status Terkini*: *HOLD PENDING — Dokumen Marketing Belum Lengkap* (oleh " . $action_by . ")\n";
		$statusColorInfo = "⏸️ *Informasi Status [HOLD PENDING - TIMER DIJEDA]*: Dokumen PO dari Marketing belum lengkap. Timer SLA CRO dihentikan sementara dan akan berjalan kembali setelah Marketing melengkapi dokumen.";
	} elseif ($stage === 'revisi_gm') {
		$alasanRevTxt = trim((string)($data['revisi_alasan'] ?? ($po->revisi_gm_alasan ?? '')));
		$headerText = "*🟠 REVISI PO PASCA-APPROVAL " . $finalApproverNm . "*";
		$statusHighlight = "🟠 *Status Terkini*: *PERLU REVISI* (dibuka oleh " . $action_by . " — Approval di-reset mulai dari tahap CRO)\n";
		$statusColorInfo = "🟠 *Informasi Status [REVISI PASCA-" . $finalApproverNm . "]*: PO yang sebelumnya telah disetujui " . $finalApproverNm . " dibuka kembali untuk revisi oleh *" . $action_by . "*." . ($alasanRevTxt !== '' ? " Alasan Revisi: \"" . $alasanRevTxt . "\"" : "");
	} elseif ($action_status === 'revisi') {
		$headerText = "*🔴 NOTIFIKASI REVISI PO CUSTOMER*";
		$statusHighlight = "🔴 *Status Terkini*: *PERLU REVISI* (oleh " . $action_by . ")\n";
		$statusColorInfo = "🔴 *Informasi Status [MERAH - REVISI]*: Data PO memerlukan perbaikan/revisi sebelum dapat dilanjutkan.";
	} elseif ($is_batal_dp) {
		$alasanBatalTxt = trim((string)($data['batal_alasan'] ?? ($po->batal_alasan ?? '')));
		$headerText = "*🚫 NOTIFIKASI PEMBATALAN PO — DP / PEMBAYARAN BELUM DITERIMA*";
		$statusHighlight = "🚫 *Status Terkini*: *PO DIBATALKAN* oleh " . $action_by . " (DP / Pembayaran belum diterima)\n";
		$statusColorInfo = "🚫 *Informasi Status [DIBATALKAN]*: PO dibatalkan oleh *" . $action_by . "* karena pembayaran DP/Cash belum diterima." . ($alasanBatalTxt !== '' ? " Alasan: \"" . $alasanBatalTxt . "\"" : "");
	} elseif ($action_status === 'ditolak') {
		$headerText = "*🔴 NOTIFIKASI PENOLAKAN PO CUSTOMER*";
		$statusHighlight = "🔴 *Status Terkini*: *PO DITOLAK* (oleh " . $action_by . ")\n";
		$statusColorInfo = "🔴 *Informasi Status [MERAH - DITOLAK]*: Pengajuan PO ditolak oleh " . $action_by . ".";
	} elseif ($action_status === 'hold_indent' || $cro_st === 'hold_indent') {
		$headerText = "*🟠 NOTIFIKASI PO STATUS: HOLD / INDENT*";
		$statusHighlight = "🟠 *Status Terkini*: *HOLD / INDENT - Stok Belum Ready* (oleh " . $action_by . ")\n";
		$statusColorInfo = "🟠 *Informasi Status [ORANYE - PO INDENT]*: Stok barang belum tersedia di gudang (Indent). Menunggu barang tiba di gudang.";
	} elseif ($stage === 'cro' && $action_status === 'sesuai') {
		$nextStage2Txt = $is_visilab_flow ? 'Admin Visilab (Cek Administrasi & Invoice)' : 'Verifikasi Accounting';
		if ($cro_stok === 'PROSES SEBAGIAN') {
			$statusHighlight = "🟡 *Status Terkini*: Lolos Kroscek CRO (Proses Sebagian / Ada Barang Indent) ➡️ Lanjut " . $nextStage2Txt . "\n";
			$statusColorInfo = "🟡 *Informasi Status [KUNING - PROSES SEBAGIAN / INDENT]*: Sebagian stok ready dan sebagian barang berstatus INDENT.";
		} else {
			$statusHighlight = "🟢 *Status Terkini*: Lolos Kroscek CRO (Stok Ready) ➡️ Lanjut " . $nextStage2Txt . "\n";
			$statusColorInfo = "🟢 *Informasi Status [HIJAU - LOLOS CRO]*: Stok Ready Warehouse, lanjut " . $nextStage2Txt . ".";
		}
	} elseif ($stage === 'acc' && $action_status === 'sesuai') {
		if ($is_visilab_flow) {
			$statusHighlight = "🟢 *Status Terkini*: Administrasi & Invoice Selesai (Admin Visilab) ➡️ Lanjut Faktur Pajak (Pak Azhari)\n";
			$statusColorInfo = "🟢 *Informasi Status [HIJAU - LOLOS ADMIN VISILAB]*: Pengecekan administrasi & proses Invoice selesai oleh Admin Visilab, lanjut pembuatan/verifikasi Faktur Pajak oleh Pak Azhari.";
		} else {
			$statusHighlight = "🟢 *Status Terkini*: Disetujui Accounting ➡️ Lanjut Verifikasi Pajak\n";
			$statusColorInfo = "🟢 *Informasi Status [HIJAU - LOLOS ACCOUNTING]*: Verifikasi harga & pembayaran sesuai, lanjut tahap Pajak.";
		}
	} elseif ($stage === 'pajak' && $action_status === 'sesuai') {
		if ($is_visilab_flow) {
			$statusHighlight = "🟢 *Status Terkini*: Faktur Pajak Selesai (Pak Azhari) ➡️ Menunggu Approval Akhir Manager Visilab (Bu Mega)\n";
			$statusColorInfo = "🟢 *Informasi Status [HIJAU - LOLOS PAJAK]*: Verifikasi & Faktur Pajak selesai oleh Pak Azhari, menunggu approval akhir Manager Visilab (Bu Mega).";
		} else {
			$statusHighlight = "🟢 *Status Terkini*: Disetujui Pajak ➡️ Menunggu Persetujuan Final GM\n";
			$statusColorInfo = "🟢 *Informasi Status [HIJAU - LOLOS PAJAK]*: Verifikasi perpajakan sesuai, menunggu approval General Manager.";
		}
	} elseif ($is_gm_acc) {
		if ($is_waiting_payment) {
			$sistemBayarLabel = !empty($po->sistem_pembayaran) ? $po->sistem_pembayaran : 'DP / Cash';
			$headerText = "*🟡 NOTIFIKASI PO DISETUJUI " . $finalApproverNm . " — MENUNGGU PEMBAYARAN*";
			$statusHighlight = "🟡 *Status / Keterangan*: *PO dapat di Proses setelah pembayaran*\n";
			$statusColorInfo = "🟡 *Informasi Status [KUNING - MENUNGGU PEMBAYARAN]*: Seluruh approval hingga " . $finalApproverNm . " telah ACC untuk PO sistem bayar *" . $sistemBayarLabel . "*. *PO dapat di Proses setelah pembayaran*. Setelah Bukti Pembayaran diupload & di-approve *Senior Finance (Pak Dirangga)*, status otomatis berubah menjadi *PO dapat di proses seluruhnya*.";
		} else {
			$headerText = "*🟢 NOTIFIKASI PO DISETUJUI " . $finalApproverNm . " — PO BISA DIPROSES*";
			$statusHighlight = "🟢 *Status / Keterangan*: *PO BISA DIPROSES*\n";
			$alurLengkapTxt = $is_visilab_flow ? 'CRO, Admin Visilab, Pajak Pak Azhari, & Manager Visilab Bu Mega' : 'CRO, Accounting, Pajak, & GM';
			if ($has_indent && !empty($indent_items)) {
				$statusColorInfo = "🟢 *Informasi Status [HIJAU - PO BISA DIPROSES]*: Seluruh tahapan approval telah ACC (*PO BISA DIPROSES*).\n🟠 *Catatan Stok [ORANYE - PROSES SEBAGIAN]*: Terdapat " . count($indent_items) . " item yang masih berstatus INDENT.";
			} elseif ($is_visilab_jasa) {
				$statusColorInfo = "🟢 *Informasi Status [HIJAU - PO JASA VISILAB BISA DIPROSES]*: Seluruh tahapan approval (" . $alurLengkapTxt . ") telah ACC — lanjut pengisian Form Customer/Marketing & penentuan Jadwal Staff Teknis.";
			} else {
				$statusColorInfo = "🟢 *Informasi Status [HIJAU - PO BISA DIPROSES]*: Seluruh tahapan approval (" . $alurLengkapTxt . ") telah ACC — *PO BISA DIPROSES* & diteruskan ke Gudang.";
			}
		}
	}

	// 1. Marketing
	$p_mkt = "🟢 Selesai (" . $nama_sales . ")";

	// 2. CRO
	$cro_by = $data['nama_kroscek'] ?? ($po->nama_kroscek ?? 'CRO');
	if ($cro_st === 'sesuai') {
		$p_cro = ($cro_stok === 'PROSES SEBAGIAN') ? "🟡 Sesuai - Proses Sebagian (" . $cro_by . ")" : "🟢 Sesuai (" . $cro_by . ")";
	} elseif ($cro_st === 'hold_pending') {
		$p_cro = "⏸️ Hold Pending - Dokumen Belum Lengkap / Timer Dijeda (" . $cro_by . ")";
	} elseif ($cro_st === 'hold_indent') {
		$p_cro = "🟠 Hold / Indent (" . $cro_by . ")";
	} elseif ($cro_st === 'revisi') {
		$p_cro = "🔴 Revisi (" . $cro_by . ")";
	} elseif ($cro_st === 'ditolak') {
		$p_cro = "🔴 Ditolak (" . $cro_by . ")";
	} else {
		$p_cro = "⏳ Menunggu Kroscek";
	}

	// 3. Accounting / Admin Visilab
	$acc_by = $data['nama_acc'] ?? ($po->nama_acc ?? $stage2RoleNm);
	if ($acc_st === 'sesuai') {
		$p_acc = "🟢 Disetujui (" . $acc_by . ")";
	} elseif ($acc_st === 'revisi') {
		$p_acc = "🔴 Revisi (" . $acc_by . ")";
	} elseif ($acc_st === 'ditolak') {
		$p_acc = "🔴 Ditolak (" . $acc_by . ")";
	} elseif ($cro_st === 'sesuai') {
		$p_acc = $is_visilab_flow ? "⏳ Menunggu Cek Adm & Invoice" : "⏳ Menunggu Verifikasi";
	} else {
		$p_acc = "⏸️ Menunggu Tahap CRO";
	}

	// 4. Pajak (Pak Azhari)
	$pjk_by = $data['nama_pajak'] ?? ($po->nama_pajak ?? 'Pak Azhari');
	if ($pjk_st === 'sesuai') {
		$p_pjk = "🟢 Disetujui (" . $pjk_by . ")";
	} elseif ($pjk_st === 'revisi') {
		$p_pjk = "🔴 Revisi (" . $pjk_by . ")";
	} elseif ($pjk_st === 'ditolak') {
		$p_pjk = "🔴 Ditolak (" . $pjk_by . ")";
	} elseif ($acc_st === 'sesuai') {
		$p_pjk = $is_visilab_flow ? "⏳ Menunggu Faktur Pajak" : "⏳ Menunggu Verifikasi";
	} else {
		$p_pjk = $is_visilab_flow ? "⏸️ Menunggu Tahap Admin Visilab" : "⏸️ Menunggu Tahap ACC";
	}

	// 5. GM / Manager Visilab (Bu Mega)
	$gm_by = $data['nama_gm'] ?? ($po->nama_gm ?? ($is_visilab_flow ? 'Bu Mega' : 'GM'));
	$gmLabelShort = $is_visilab_flow ? 'Manager Visilab' : 'GM';
	if ($gm_st === 'disetujui') {
		if ($is_batal_dp) {
			$p_gm = "🚫 Disetujui " . $gmLabelShort . " (" . $gm_by . ") — *DIBATALKAN (DP Belum Diterima)*";
		} elseif ($is_waiting_payment) {
			$p_gm = "🟡 Disetujui " . $gmLabelShort . " (" . $gm_by . ") — *PO dapat di Proses setelah pembayaran*";
		} elseif ($is_bukti_bayar_approved) {
			$p_gm = "🟢 Disetujui " . $gmLabelShort . " (" . $gm_by . ") — *PO dapat di proses seluruhnya*";
		} else {
			$p_gm = "🟢 Disetujui " . $gmLabelShort . " (" . $gm_by . ") — *PO BISA DIPROSES*";
		}
	} elseif ($gm_st === 'ditolak') {
		$p_gm = "🔴 Ditolak " . $gmLabelShort . " (" . $gm_by . ")";
	} elseif ($pjk_st === 'sesuai') {
		$p_gm = "⏳ Menunggu Persetujuan Final";
	} else {
		$p_gm = "⏸️ Menunggu Tahap Pajak";
	}

	// Kumpulkan seluruh catatan & informasi dengan indikator warna status
	$ket_pengaju = trim($po->keterangan ?? '');
	$cro_catatan = trim($data['cro_catatan'] ?? ($po->cro_catatan ?? ''));
	$acc_catatan = trim($data['acc_catatan'] ?? ($po->acc_catatan ?? ''));
	$pjk_catatan = trim($data['pajak_catatan'] ?? ($po->pajak_catatan ?? ''));
	$gm_catatan  = trim($data['gm_catatan'] ?? ($po->gm_catatan ?? ''));

	$catatanList = [];
	if (!empty($statusColorInfo)) {
		$catatanList[] = $statusColorInfo;
	}
	$hasSyaratFaktur = stripos((string)($po->dokumen_dilampirkan ?? ''), 'Syarat Pembayaran') !== false;
	if ($hasSyaratFaktur) {
		$catatanList[] = "⚠️ *Ketentuan Dokumen*: Customer mewajibkan *Faktur Pajak sebagai Syarat Pembayaran*.";
	}
	if (!empty($ket_pengaju)) {
		$catatanList[] = "🔵 *Catatan Pengaju* (" . $nama_sales . "): \"" . $ket_pengaju . "\"";
	}
	if (!empty($cro_catatan)) {
		$croDot = ($cro_st === 'sesuai') ? (($cro_stok === 'PROSES SEBAGIAN') ? '🟡' : '🟢') : (($cro_st === 'hold_indent') ? '🟠' : (($cro_st === 'hold_pending') ? '⏸️' : '🔴'));
		$catatanList[] = $croDot . " *Catatan CRO* (" . $cro_by . "): \"" . $cro_catatan . "\"";
	}
	if (!empty($acc_catatan)) {
		$accDot = ($acc_st === 'sesuai') ? '🟢' : '🔴';
		$catatanList[] = $accDot . " *Catatan " . $stage2RoleNm . "* (" . $acc_by . "): \"" . $acc_catatan . "\"";
	}
	$poIdEncDoc = !empty($po->id_po) ? encrypt($po->id_po) : '';
	if ($is_visilab_flow && $stage === 'acc' && !empty($po->doc_acc_invoice)) {
		$invGateLink   = $poIdEncDoc !== '' ? base_url('po_system/akses_dokumen/invoice/' . $poIdEncDoc) : trim($po->doc_acc_invoice);
		$catatanList[] = "🧾 *Link Invoice (Admin Visilab - Berpassword)*: " . $invGateLink;
	}
	if (!empty($pjk_catatan)) {
		$pjkDot = ($pjk_st === 'sesuai') ? '🟢' : '🔴';
		$catatanList[] = $pjkDot . " *Catatan Pajak* (" . $pjk_by . "): \"" . $pjk_catatan . "\"";
	}
	if ($stage === 'pajak' && !empty($po->pajak_link_approval_faktur)) {
		$catatanList[] = "🏛 *Link Faktur Pajak*: " . trim($po->pajak_link_approval_faktur);
	}
	if (!empty($gm_catatan)) {
		$gmDot = ($gm_st === 'disetujui') ? '🟢' : '🔴';
		$catatanList[] = $gmDot . " *Catatan " . $gmLabelShort . "* (" . $gm_by . "): \"" . $gm_catatan . "\"";
	}
	$buktiLink  = trim((string)($data['bukti_bayar_link'] ?? ($po->doc_cro_bukti_bayar ?? '')));
	$buktiCat   = trim((string)($data['bukti_bayar_catatan'] ?? ($po->cro_bukti_bayar_catatan ?? '')));
	$mutasiLink = trim((string)($data['bukti_mutasi_link'] ?? ($po->doc_finance_bukti_mutasi ?? '')));
	$piLink     = trim((string)($data['pi_link'] ?? ($po->doc_visilab_pi ?? '')));
	$piCat     = trim((string)($data['pi_catatan'] ?? ''));
	$finCat    = trim((string)($data['finance_bayar_catatan'] ?? ($po->finance_bayar_catatan ?? '')));
	if ($stage === 'visilab_pi' && $piLink !== '') {
		$piGateLink    = $poIdEncDoc !== '' ? base_url('po_system/akses_dokumen/pi/' . $poIdEncDoc) : $piLink;
		$catatanList[] = "🧾 *Link Proforma Invoice (PI - Berpassword)*: " . $piGateLink;
		if ($piCat !== '') {
			$catatanList[] = "📝 *Catatan PI*: \"" . $piCat . "\"";
		}
	}
	if (($stage === 'bukti_bayar' || $stage === 'finance_bayar') && $buktiLink !== '') {
		$catatanList[] = "💳 *Bukti Pembayaran*: " . $buktiLink;
		if ($buktiCat !== '') {
			$catatanList[] = "📝 *Catatan Pembayaran*: \"" . $buktiCat . "\"";
		}
	}
	if ($stage === 'finance_bayar' && $mutasiLink !== '') {
		$catatanList[] = "🏦 *Bukti Mutasi Bank (Accounting)*: " . $mutasiLink;
	}
	if ($stage === 'finance_bayar' && $finCat !== '') {
		$finDot = ($action_status === 'disetujui') ? '🟢' : '🔴';
		$catatanList[] = $finDot . " *Catatan Finance* (" . $action_by . "): \"" . $finCat . "\"";
	}

	// Daftar barang indent jika ada
	if (!empty($indent_items) && is_array($indent_items)) {
		$indentLines = [];
		foreach ($indent_items as $ii) {
			$nm = $ii->nama_barang ?? '-';
			$sat = $ii->satuan ?? 'Unit';
			$qtyTot = isset($ii->qty) ? (float)$ii->qty : 0;
			$qtyRdy = (isset($ii->qty_ready) && $ii->qty_ready !== null && $ii->qty_ready !== '')
				? max(0.0, min($qtyTot, (float)$ii->qty_ready))
				: ((($ii->status_item ?? 'ready') === 'indent') ? 0.0 : $qtyTot);
			$qtyInd = max(0.0, round($qtyTot - $qtyRdy, 2));
			$qt = ($qtyRdy > 0 && $qtyInd > 0)
				? ('Ready ' . $qtyRdy . '/' . $qtyTot . ', Inden ' . $qtyInd . ' ' . $sat)
				: ($qtyTot . ' ' . $sat);
			$est = !empty($ii->tanggal_ready) ? ' (Est: ' . date('d/m/Y', strtotime($ii->tanggal_ready)) . ')' : '';
			$ct  = !empty($ii->catatan_item) ? ' - ' . $ii->catatan_item : '';
			$indentLines[] = "   • " . $nm . " [" . $qt . "]" . $est . $ct;
		}
		if (!empty($indentLines)) {
			$catatanList[] = "🟠 *Daftar Barang Indent (" . count($indentLines) . " Item):*\n" . implode("\n", $indentLines);
		}
	}

	$catatanSection = "";
	if (!empty($catatanList)) {
		$catatanSection = "\n📝 *Catatan & Informasi Status:*\n" . implode("\n", $catatanList) . "\n";
	}

	// Instruksi pengisian dokumen / pembayaran pasca-ACC Final
	$fulfillmentSection = "";
	if ($is_gm_acc && $is_waiting_payment) {
		$payStepMsg = ($has_bukti_bayar && $fin_bayar_st === 'menunggu_approval')
			? "• Bukti pembayaran sudah diupload — menunggu *Approval Senior Finance (Pak Dirangga)* bahwa dana sudah masuk ke perusahaan.\n"
			: "• Mohon upload *Bukti Pembayaran* pada tautan sistem setelah customer melunasi/DP agar diverifikasi *Senior Finance (Pak Dirangga)*.\n";
		$fulfillmentSection = "\n💳 *Tindak Lanjut Pembayaran (DP / Cash):*\n" .
			"• *PO dapat di Proses setelah pembayaran* diterima & di-approve Finance.\n" .
			$payStepMsg;
	} elseif ($is_gm_acc) {
		$prosesLabel = (($stage === 'finance_bayar' && $action_status === 'disetujui') || $is_bukti_bayar_approved) ? 'PO dapat di proses seluruhnya' : 'PO BISA DIPROSES';
		if ($is_visilab_jasa) {
			$fulfillmentSection = "\n🔬 *Instruksi Tindak Lanjut PO Jasa Visilab (*" . $prosesLabel . "*):*\n" .
				"1. *Admin Visilab*: Minta Customer / Marketing mengisi Form & pastikan Invoice Final sudah lengkap\n" .
				"2. *Tim Teknis Visilab*: Tentukan Jadwal Staff Teknis pengerjaan\n" .
				"3. *Pajak (Pak Azhari)*: Pastikan Faktur Pajak & Bukti Potong / Dokumen Terkait sudah lengkap\n";
		} elseif ($is_visilab_flow) {
			$fulfillmentSection = "\n📦 *Instruksi Tindak Lanjut (*" . $prosesLabel . "*):*\n" .
				"1. *Gudang*: Siapkan pengiriman & lampirkan Surat Jalan (SJ) / Resi / Packing List / BAST\n" .
				"2. *Admin Visilab*: Pastikan Invoice & Kwitansi Penjualan sudah lengkap\n" .
				"3. *Pajak (Pak Azhari)*: Pastikan Faktur Pajak & Bukti Potong / Dokumen Terkait sudah lengkap\n";
		} else {
			$fulfillmentSection = "\n📦 *Instruksi Tindak Lanjut (*" . $prosesLabel . "*):*\n" .
				"1. *Gudang*: Siapkan pengiriman & lampirkan Surat Jalan (SJ) / Resi / Packing List / BAST\n" .
				"2. *Accounting*: Lampirkan Invoice & Kwitansi Penjualan\n" .
				"3. *Pajak*: Lampirkan Faktur Pajak & Bukti Potong / Dokumen Terkait\n";
		}
	}

	$sistemBayarLine = (($is_waiting_payment || $stage === 'bukti_bayar' || $stage === 'finance_bayar') && !empty($po->sistem_pembayaran))
		? "💳 *Sistem Bayar*: " . $po->sistem_pembayaran . "\n"
		: "";
	$statusBayarAccLine = "";
	if ($is_bukti_bayar_approved) {
		$accPayDot = ($fin_bayar_jenis === 'dp') ? '🔵' : '🟢';
		$accPayNom = ($fin_bayar_nominal > 0)
			? (' (' . maskPoNominalForGroup($fin_bayar_nominal, $data, $po) . ')')
			: '';
		$accPayBy  = !empty($po->nama_finance_bayar) ? (' — ' . $po->nama_finance_bayar) : (($stage === 'finance_bayar' && $action_by !== '') ? (' — ' . $action_by) : '');
		$statusBayarAccLine = "🏦 *Approval Pembayaran (Accounting)*: " . $accPayDot . " *" . $fin_bayar_label . "*" . $accPayNom . $accPayBy . "\n";
	} elseif ($fin_bayar_st === 'menunggu_approval') {
		$statusBayarAccLine = "🏦 *Approval Pembayaran (Accounting)*: 🟡 Menunggu Verifikasi Lunas/DP\n";
	} elseif ($fin_bayar_st === 'ditolak') {
		$statusBayarAccLine = "🏦 *Approval Pembayaran (Accounting)*: 🔴 Ditolak\n";
	}

	$labelStage3 = $is_visilab_flow ? "3️⃣ Admin Visilab (Adm & Invoice) : " : "3️⃣ Verifikasi Accounting : ";
	$labelStage4 = $is_visilab_flow ? "4️⃣ Pajak / Faktur Pajak (Pak Azhari) : " : "4️⃣ Verifikasi Pajak : ";
	$labelStage5 = $is_visilab_flow ? "5️⃣ Approval Manager Visilab (Bu Mega) : " : "5️⃣ Persetujuan GM : ";

	$visJenisLabelMap = [
		'jasa'     => 'PO Unit Visilab (Jasa)',
		'barang'   => 'PO Unit Visilab (Barang)',
		'tld'      => 'PO Unit Visilab (Barang — TLD)',
		'tld_soca' => 'PO Unit Visilab (Barang — TLD Soca Mata)',
	];
	$jalurVisilabLine = "";
	if ($is_visilab_flow) {
		$jalurVisilabLine = "🔬 *Jalur Proses*: *" . ($visJenisLabelMap[$visilab_jenis] ?? 'PO Unit Visilab') . "*\n";
	} elseif ($is_visilab) {
		$jalurVisilabLine = "🔬 *Divisi / Layanan*: *Visilab*\n";
	}

	$pesan = $headerText . "\n\n" .
		$statusHighlight .
		"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
		"📄 *No. PO*: " . $no_po . "\n" .
		"🏢 *Customer*: " . $nama_customer . "\n" .
		"👤 *Diajukan Oleh*: " . $nama_sales . "\n" .
		$jalurVisilabLine .
		$sistemBayarLine .
		$statusBayarAccLine .
		"💰 *Nilai Total*: " . $nominal . "\n" .
		($hasSyaratFaktur ? "⚠️ *Syarat Bayar*: *Wajib Faktur Pajak*\n" : "") . "\n" .
		"📊 *Tracking Tahapan Approval:*\n" .
		"1️⃣ Input PO : " . $p_mkt . "\n" .
		"2️⃣ Kroscek CRO : " . $p_cro . "\n" .
		$labelStage3 . $p_acc . "\n" .
		$labelStage4 . $p_pjk . "\n" .
		$labelStage5 . $p_gm . "\n" .
		$catatanSection .
		$fulfillmentSection . "\n" .
		"🔗 *Detail & Tindak Lanjut PO*:\n" . $link . "\n\n" .
		"_Sistem Office PT Visi Yosindo Medikal_";

	// Tentukan grup penerima:
	// - Jika PO dialihkan CRO ke Jalur Proses Visilab: selalu kirim ke Grup VISILAB & Grup MARKETING (+ Grup GUDANG saat sudah bisa diproses & bukan Jasa-only, atau saat ada indent)
	// - Jika PO After Sales / Produk After Sales / diajukan After Sales atau Teknisi: diarahkan ke Grup Teknisi (TEKNISI MEDIKAL PT. VYM)
	// - Jika PO Marketing biasa: dikirim ke Grup Marketing (MARKETING PT. VYM)
	// - Saat upload bukti bayar menunggu Finance atau saat terbit PI: belum dikirim ke Grup Gudang
	$is_after_sales = isPoAfterSales($data, $po);
	$baseGroup      = ($is_after_sales && !$is_visilab_flow) ? $teknisiGroup : $marketingGroup;

	if (!empty($data['groupPenerima'])) {
		$targets = is_array($data['groupPenerima']) ? $data['groupPenerima'] : [$data['groupPenerima']];
	} else {
		$targets = [$baseGroup];
		$isPendingOnlyStage = (
			$is_batal_dp ||
			$stage === 'visilab_pi' ||
			($stage === 'bukti_bayar' && $action_status === 'menunggu_finance') ||
			($stage === 'finance_bayar' && $action_status !== 'disetujui')
		);
		$readyForGudang = (
			!$isPendingOnlyStage && (
				$has_indent ||
				$stage === 'inden_ready' ||
				(!$is_visilab_jasa && (
					($is_gm_acc && !$is_waiting_payment) ||
					($stage === 'finance_bayar' && $action_status === 'disetujui' && $is_gm_acc) ||
					($stage === 'bukti_bayar' && $action_status === 'lunas_dp' && $is_gm_acc)
				))
			)
		);
		if ($readyForGudang) {
			$targets[] = $gudangGroup;
		}
		$targets = _appendVisilabGroupIfNeeded($targets, $data, $po);
	}

	$res = false;
	foreach ($targets as $idx => $tg) {
		$res = sendWaGroup([
			'penerima' => $tg,
			'pesan'    => $pesan
		]);
	}

	// Kirim juga notifikasi personal WhatsApp ke PIC yang dibutuhkan TTD / Approval berikutnya
	waPoSendApproverPersonal($data, $po);

	return $res;
}

/**
 * Notifikasi WhatsApp untuk tindak lanjut operasional PO Visilab (Surat Zero Check TLD, Instruksi Pindah Stok TLD, Soca Mata -> Nuklindo, & Jadwal Teknis Jasa)
 */
function waPoVisilabOpsGroup($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false;
	}

	$marketingGroup = defined('WA_GROUP_MARKETING') ? WA_GROUP_MARKETING : (getenv('WA_GROUP_MARKETING') ?: (isset($_ENV['WA_GROUP_MARKETING']) ? $_ENV['WA_GROUP_MARKETING'] : '6281261457547-1569293240@g.us'));
	$gudangGroup    = defined('WA_GROUP_GUDANG') ? WA_GROUP_GUDANG : '6281261457547-1572316215@g.us';
	$visilabGroup   = defined('WA_GROUP_VISILAB') ? WA_GROUP_VISILAB : '6282292491248-1534836596@g.us';

	$po        = $data['po'] ?? null;
	$ops       = is_array($data['ops'] ?? null) ? $data['ops'] : [];
	$section   = strtolower(trim((string)($data['section'] ?? '')));
	$event     = strtolower(trim((string)($data['event'] ?? '')));
	$action_by = $data['action_by'] ?? 'Tim Visilab';
	$link      = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';

	$no_po         = !empty($po->no_po) ? $po->no_po : '-';
	$kode_masuk    = !empty($po->kode_masuk) ? $po->kode_masuk : '-';
	$nama_customer = !empty($po->nama_customer) ? $po->nama_customer : (!empty($po->master_nama_customer) ? $po->master_nama_customer : '-');

	$lines   = [];
	$targets = [$visilabGroup, $marketingGroup];

	if ($event === 'zero_check') {
		$header = "*📄 SURAT PERMOHONAN ZERO CHECK TLD*";
		$intro  = "Admin Visilab (*" . $action_by . "*) telah membuat *Surat Permohonan Zero Check* untuk dikirim bersamaan dengan TLD:";
		if (!empty($ops['zero_check_link'])) $lines[] = "🔗 *Link Surat Zero Check*: " . $ops['zero_check_link'];
		if (!empty($ops['ktp_status']))      $lines[] = "🪪 *Status KTP User*: " . strtoupper($ops['ktp_status']);
		$lines[] = "📦 *Mohon Warehouse*: Kirimkan surat Zero Check ini bersamaan dengan TLD ke customer.";
		$targets[] = $gudangGroup;
	} elseif ($event === 'instruksi_stok_tld') {
		$header = "*📦 INSTRUKSI PINDAH STOK TLD KE STOK CUSTOMER*";
		$intro  = "Admin Visilab (*" . $action_by . "*) menginstruksikan *Warehouse* untuk memindahkan jumlah TLD ke stok customer pada PO berikut:";
		if (!empty($ops['ktp_status'])) $lines[] = "🪪 *Status KTP User*: " . strtoupper($ops['ktp_status']);
		$targets[] = $gudangGroup;
	} elseif ($event === 'soca_finance_info_admin') {
		$header = "*🔬 UPDATE TLD SOCA MATA — DIPROSES FINANCE*";
		$intro  = "Finance (*" . $action_by . "*) menginformasikan PO TLD Soca Mata telah diproses. *Admin Visilab* dapat melanjutkan pemesanan ke *Nuklindo*:";
		if (!empty($ops['soca_po_tld_no'])) $lines[] = "📑 *No. PO TLD*: " . $ops['soca_po_tld_no'];
		$targets = [$visilabGroup];
	} elseif ($section === 'jasa') {
		$header = "*📅 UPDATE OPERASIONAL PO VISILAB (JASA)*";
		$intro  = "*" . $action_by . "* memperbarui tindak lanjut PO Jasa Visilab:";
		if (!empty($ops['form_status']))    $lines[] = "📋 *Form Customer/Marketing*: " . strtoupper($ops['form_status']) . (!empty($ops['form_link']) ? ' (' . $ops['form_link'] . ')' : '');
		if (!empty($ops['jadwal_tanggal'])) $lines[] = "🗓️ *Jadwal Staff Teknis*: " . date('d/m/Y', strtotime($ops['jadwal_tanggal']));
		if (!empty($ops['jadwal_teknisi'])) $lines[] = "👷 *Staff Teknis*: " . $ops['jadwal_teknisi'];
		if (!empty($ops['jadwal_catatan'])) $lines[] = "📝 *Catatan*: \"" . $ops['jadwal_catatan'] . "\"";
	} else {
		$header = "*🔬 UPDATE OPERASIONAL PO VISILAB (TLD / BARANG)*";
		$intro  = "*" . $action_by . "* memperbarui progres operasional TLD / Barang Visilab:";
		if (!empty($ops['ktp_status']))     $lines[] = "🪪 *KTP User TLD*: " . strtoupper($ops['ktp_status']);
		$lines[] = "📦 *Pindah Stok TLD Customer (WH)*: " . (!empty($ops['wh_pindah_stok']) ? '✅ Sudah Dipindahkan' : '⏳ Belum');
		if (!empty($ops['zero_check_link'])) $lines[] = "📄 *Surat Zero Check*: " . $ops['zero_check_link'];
		if (($po->visilab_jenis ?? '') === 'tld_soca') {
			$lines[] = "🔄 *TLD Soca Mata*: PO WH (" . strtoupper($ops['soca_po_tld_status'] ?? 'belum') . ") ➔ Finance (" . strtoupper($ops['soca_finance_status'] ?? 'belum') . ") ➔ Nuklindo (" . strtoupper($ops['soca_nuklindo_status'] ?? 'belum') . ")";
		}
		$targets[] = $gudangGroup;
	}

	$pesan = $header . "\n\n" .
		$intro . "\n\n" .
		"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
		"📄 *No. PO*: " . $no_po . "\n" .
		"🏢 *Customer*: " . $nama_customer . "\n" .
		(!empty($lines) ? "\n" . implode("\n", $lines) . "\n" : "") . "\n" .
		"🔗 *Detail & Tindak Lanjut PO*:\n" . $link . "\n\n" .
		"_Sistem Office PT Visi Yosindo Medikal_";

	$targets = array_values(array_unique(array_filter($targets)));
	$res = false;
	foreach ($targets as $tg) {
		$res = sendWaGroup(['penerima' => $tg, 'pesan' => $pesan]);
	}

	if ($event === 'soca_finance_info_admin') {
		foreach (_getPenggunaContactsByRole('admin_visilab', 754) as $uVis) {
			if (!empty($uVis['phone'])) {
				sendWa([
					'penerima'     => $uVis['phone'],
					'pesan'        => $pesan,
					'idPenerima'   => $uVis['id'] ?? null,
					'namaPenerima' => $uVis['nama'] ?? 'Admin Visilab',
				]);
			}
		}
	}

	return $res;
}

/**
 * Notifikasi WhatsApp saat CRO me-release PO ke Warehouse (Notice CRO -> Warehouse & Info ke Marketing)
 */
function waPoReleaseWarehouse($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false;
	}

	$marketingGroup = defined('WA_GROUP_MARKETING') ? WA_GROUP_MARKETING : (getenv('WA_GROUP_MARKETING') ?: (isset($_ENV['WA_GROUP_MARKETING']) ? $_ENV['WA_GROUP_MARKETING'] : '6281261457547-1569293240@g.us'));
	$teknisiGroup   = defined('WA_GROUP_TEKNISI') ? WA_GROUP_TEKNISI : (getenv('WA_GROUP_TEKNISI') ?: (isset($_ENV['WA_GROUP_TEKNISI']) ? $_ENV['WA_GROUP_TEKNISI'] : '6281261457547-1578895457@g.us'));
	$gudangGroup    = defined('WA_GROUP_GUDANG') ? WA_GROUP_GUDANG : '6281261457547-1572316215@g.us';

	$po        = $data['po'] ?? null;
	$items     = $data['items'] ?? [];
	$action_by = $data['action_by'] ?? 'CRO';
	$catatan   = trim((string)($data['catatan'] ?? ($po->release_wh_catatan ?? '')));
	$is_update = !empty($data['is_update']);
	$link      = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';

	$no_po         = !empty($po->no_po) ? $po->no_po : '-';
	$kode_masuk    = !empty($po->kode_masuk) ? $po->kode_masuk : '-';
	$nama_customer = !empty($po->nama_customer) ? $po->nama_customer : (!empty($po->master_nama_customer) ? $po->master_nama_customer : '-');
	$alamat_kirim  = !empty($po->alamat_pengiriman) ? $po->alamat_pengiriman : (!empty($po->alamat_customer) ? $po->alamat_customer : '-');
	$pic_penerima  = trim((string)($po->pic_penerima_nama ?? ''));
	$pic_nohp      = trim((string)($po->pic_penerima_nohp ?? ''));
	$nama_sales    = !empty($po->nama_sales) ? $po->nama_sales : (!empty($po->nama_pembuat) ? $po->nama_pembuat : '-');
	$is_gm_acc     = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);

	$itemLines = [];
	if (!empty($items) && is_array($items)) {
		foreach ($items as $idx => $it) {
			$nm  = $it->nama_barang ?? '-';
			$sat = $it->satuan ?? 'Unit';
			$qtyTot = isset($it->qty) ? (float)$it->qty : 0;
			$qtyRdy = (isset($it->qty_ready) && $it->qty_ready !== null && $it->qty_ready !== '')
				? max(0.0, min($qtyTot, (float)$it->qty_ready))
				: ((($it->status_item ?? 'ready') === 'indent') ? 0.0 : $qtyTot);
			$qtyInd = max(0.0, round($qtyTot - $qtyRdy, 2));
			if ($qtyInd <= 0) {
				$st = ' [READY]';
			} elseif ($qtyRdy > 0) {
				$st = ' [READY ' . $qtyRdy . '/' . $qtyTot . ' | INDEN ' . $qtyInd . ']';
			} else {
				$st = ' [INDENT]';
			}
			$itemLines[] = ($idx + 1) . '. ' . $nm . ' (' . $qtyTot . ' ' . $sat . ')' . $st;
		}
	}

	$header = $is_update
		? "*📢 UPDATE NOTICE RELEASE PO (CRO ➔ WAREHOUSE)*"
		: "*🚀 NOTICE RELEASE PO: CRO ➔ WAREHOUSE*";

	$earlyInfo = !$is_gm_acc
		? "⚡ *Keterangan*: Early Release oleh CRO (verifikasi lanjutan ACC/Pajak/GM tetap berjalan paralel)\n"
		: "✅ *Keterangan*: Approval PO lengkap & resmi di-release CRO ke Warehouse\n";

	$pesan = $header . "\n\n" .
		"PO Customer berikut telah di-*RELEASE* oleh *CRO (" . $action_by . ")* ke *WAREHOUSE* untuk diproses pengirimannya:\n\n" .
		"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
		"📄 *No. PO*: " . $no_po . "\n" .
		"🏢 *Customer*: " . $nama_customer . "\n" .
		"👤 *Marketing / Sales*: " . $nama_sales . "\n" .
		"📍 *Alamat Kirim*: " . $alamat_kirim . "\n" .
		($pic_penerima !== '' ? "📞 *PIC Penerima*: " . $pic_penerima . ($pic_nohp !== '' ? " (" . $pic_nohp . ")" : "") . "\n" : "") .
		$earlyInfo .
		($catatan !== '' ? "📝 *Catatan CRO*: \"" . $catatan . "\"\n" : "") .
		(!empty($itemLines) ? "\n📦 *Rincian Barang (" . count($itemLines) . " Item):*\n" . implode("\n", $itemLines) . "\n" : "") .
		"\n👉 *Mohon Tim Warehouse* segera menerima & memperbarui progres pengiriman (Packing ➔ Dikirim ➔ Diterima Customer) melalui link Office berikut agar *Team Marketing* dapat memantau secara langsung:\n" .
		"🔗 " . $link . "\n\n" .
		"_Sistem Office PT Visi Yosindo Medikal_";

	$is_after_sales = isPoAfterSales($data, $po);
	$baseGroup      = $is_after_sales ? $teknisiGroup : $marketingGroup;
	$targets        = _appendVisilabGroupIfNeeded([$gudangGroup, $baseGroup], $data, $po);

	$res = false;
	foreach ($targets as $tg) {
		$res = sendWaGroup([
			'penerima' => $tg,
			'pesan'    => $pesan
		]);
	}

	// Kirim juga WA personal ke Sales / Marketing pemilik PO agar langsung tahu PO sudah di-release ke Warehouse
	$sentPhones = [];
	$salesId = !empty($po->id_sales) ? $po->id_sales : (!empty($po->created_by) ? $po->created_by : null);
	if (!empty($salesId)) {
		$uSales = _getPenggunaContactById($salesId);
		if ($uSales && !empty($uSales['phone'])) {
			$salesPhone = preg_replace('/[^0-9]/', '', (string)$uSales['phone']);
			if ($salesPhone !== '') {
				$sentPhones[$salesPhone] = true;
			}
			$pesanSales = "*🚀 INFO PO CUSTOMER ANDA — RELEASED KE WAREHOUSE*\n\n" .
				"Halo *" . ($uSales['nama'] ?? $nama_sales) . "*,\n" .
				"Order customer Anda telah di-*RELEASE oleh CRO (" . $action_by . ")* ke *Warehouse* untuk diproses pengiriman:\n\n" .
				"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
				"📄 *No. PO*: " . $no_po . "\n" .
				"🏢 *Customer*: " . $nama_customer . "\n" .
				($catatan !== '' ? "📝 *Catatan CRO*: \"" . $catatan . "\"\n" : "") .
				"\nPantau progres pengiriman secara real-time di Sistem Office:\n" .
				"🔗 " . $link . "\n\n" .
				"_Sistem Office PT Visi Yosindo Medikal_";

			sendWa([
				'penerima'     => $uSales['phone'],
				'pesan'        => $pesanSales,
				'idPenerima'   => $uSales['id'] ?? null,
				'namaPenerima' => $uSales['nama'] ?? $nama_sales
			]);
		}
	}

	// shortcut: lookup Sinta Kartika & Pak Moko (Sulistyo Harmoko) pakai pola nama di tabel pengguna karena DB produksi tidak dicek lokal; kunci ke pengguna_id tetap bila ada duplikat nama
	$releasePersonalTargets = _lookupPenggunaTargetsByNameSpecs([
		[
			'label'    => 'Sinta Kartika',
			'patterns' => ['Sinta Kartika'],
			'fallback' => '',
		],
		[
			'label'    => 'Sulistyo Harmoko',
			'patterns' => ['Sulistyo', 'Harmoko'],
			'fallback' => '',
		],
	], 'waPoReleaseWarehouse');

	foreach ($releasePersonalTargets as $target) {
		if (isset($sentPhones[$target['phone']])) {
			continue;
		}
		$sentPhones[$target['phone']] = true;

		$pesanPersonal = $header . "\n\n" .
			"Halo *" . $target['nama'] . "*,\n" .
			"PO Customer berikut telah di-*RELEASE* oleh *CRO (" . $action_by . ")* ke *WAREHOUSE* untuk diproses pengeluarannya:\n\n" .
			"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
			"📄 *No. PO*: " . $no_po . "\n" .
			"🏢 *Customer*: " . $nama_customer . "\n" .
			"👤 *Marketing / Sales*: " . $nama_sales . "\n" .
			"📍 *Alamat Kirim*: " . $alamat_kirim . "\n" .
			($pic_penerima !== '' ? "📞 *PIC Penerima*: " . $pic_penerima . ($pic_nohp !== '' ? " (" . $pic_nohp . ")" : "") . "\n" : "") .
			$earlyInfo .
			($catatan !== '' ? "📝 *Catatan CRO*: \"" . $catatan . "\"\n" : "") .
			(!empty($itemLines) ? "\n📦 *Rincian Barang (" . count($itemLines) . " Item):*\n" . implode("\n", $itemLines) . "\n" : "") .
			"\n🔗 *Detail PO di Office*:\n" . $link . "\n\n" .
			"_Sistem Office PT Visi Yosindo Medikal_";

		try {
			// skip_inbox karena Po_system::release_warehouse sudah mengirim lonceng Office ke getWarehouseUsers()
			sendWa([
				'penerima'     => $target['phone'],
				'pesan'        => $pesanPersonal,
				'idPenerima'   => $target['id'],
				'namaPenerima' => $target['nama'],
				'inbox_link'   => $link,
				'skip_inbox'   => true,
			]);
		} catch (\Throwable $e) {
			if (function_exists('log_message')) {
				log_message('error', 'waPoReleaseWarehouse personal gagal ke ' . $target['phone'] . ': ' . $e->getMessage());
			}
		}
	}

	return $res;
}

/**
 * Notifikasi WhatsApp untuk Release PO Jasa oleh CRO ke Sistem Ticketing (Approval Teknisi)
 * atau Sistem Instalasi (Grup Teknisi / Grup Visilab) — hanya untuk Mode Release Baru (bukan Arsip).
 */
function waPoReleaseJasa($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false;
	}

	$marketingGroup = defined('WA_GROUP_MARKETING') ? WA_GROUP_MARKETING : (getenv('WA_GROUP_MARKETING') ?: (isset($_ENV['WA_GROUP_MARKETING']) ? $_ENV['WA_GROUP_MARKETING'] : '6281261457547-1569293240@g.us'));
	$teknisiGroup   = defined('WA_GROUP_TEKNISI') ? WA_GROUP_TEKNISI : (getenv('WA_GROUP_TEKNISI') ?: (isset($_ENV['WA_GROUP_TEKNISI']) ? $_ENV['WA_GROUP_TEKNISI'] : '6281261457547-1578895457@g.us'));
	$visilabGroup   = defined('WA_GROUP_VISILAB') ? WA_GROUP_VISILAB : '6282292491248-1534836596@g.us';

	$po         = $data['po'] ?? null;
	$items      = $data['items'] ?? [];
	$target     = strtolower(trim((string)($data['target'] ?? 'ticketing')));
	$subTarget  = strtolower(trim((string)($data['sub_target'] ?? 'teknisi')));
	$action_by  = $data['action_by'] ?? 'CRO';
	$catatan    = trim((string)($data['catatan'] ?? ($po->release_wh_catatan ?? '')));
	$is_update  = !empty($data['is_update']);
	$link       = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';
	$picUsers   = is_array($data['pic_users'] ?? null) ? $data['pic_users'] : [];

	$no_po         = !empty($po->no_po) ? $po->no_po : '-';
	$kode_masuk    = !empty($po->kode_masuk) ? $po->kode_masuk : '-';
	$nama_customer = !empty($po->nama_customer) ? $po->nama_customer : (!empty($po->master_nama_customer) ? $po->master_nama_customer : '-');
	$alamat_kirim  = !empty($po->alamat_pengiriman) ? $po->alamat_pengiriman : (!empty($po->alamat_customer) ? $po->alamat_customer : '-');
	$pic_penerima  = trim((string)($po->pic_penerima_nama ?? ''));
	$pic_nohp      = trim((string)($po->pic_penerima_nohp ?? ''));
	$nama_sales    = !empty($po->nama_sales) ? $po->nama_sales : (!empty($po->nama_pembuat) ? $po->nama_pembuat : '-');

	$itemLines = [];
	if (!empty($items) && is_array($items)) {
		foreach ($items as $idx => $it) {
			$nm  = $it->nama_barang ?? '-';
			$sat = $it->satuan ?? 'Unit';
			$qty = isset($it->qty) ? (float)$it->qty : 0;
			$itemLines[] = ($idx + 1) . '. ' . $nm . ' (' . $qty . ' ' . $sat . ')';
		}
	}

	$subLabelMap = ['teknisi' => 'TEKNISI', 'visilab' => 'VISILAB', 'teknisi_visilab' => 'TEKNISI & VISILAB'];
	$subLabel    = $subLabelMap[$subTarget] ?? 'TEKNISI';

	if ($target === 'ticketing') {
		$header = $is_update
			? "*🎫 UPDATE RELEASE PO JASA ➔ SISTEM TICKETING*"
			: "*🎫 RELEASE PO JASA: CRO ➔ SISTEM TICKETING (APPROVAL " . $subLabel . ")*";
		$instruksi = "👉 *Mohon PIC " . $subLabel . "* meninjau & melakukan *Approval Support Ticketing* pada tautan Detail PO berikut, lalu lanjutkan pembuatan tiket di Sistem Ticketing:\n" .
			"🔗 *Detail & Approval PO*: " . $link . "\n" .
			"🎫 *Menu Ticketing*: " . base_url('tiket');
		$groupTargets = ($subTarget === 'visilab') ? [$visilabGroup, $marketingGroup] : [$teknisiGroup, $marketingGroup];
	} else {
		$header = $is_update
			? "*🛠️ UPDATE RELEASE PO JASA ➔ SISTEM INSTALASI*"
			: "*🛠️ RELEASE PO JASA: CRO ➔ SISTEM INSTALASI (GRUP " . $subLabel . ")*";
		$instruksi = "👉 *Mohon Tim " . $subLabel . "* segera membuka jadwal pada *Sistem Instalasi* dan memperbarui status tindak lanjut di Detail PO:\n" .
			"🔗 *Open Sistem Instalasi*: " . base_url('jadwal_instalasi') . "\n" .
			"📋 *Detail PO*: " . $link;
		$groupTargets = [];
		if ($subTarget === 'visilab') {
			$groupTargets[] = $visilabGroup;
		} elseif ($subTarget === 'teknisi_visilab') {
			$groupTargets[] = $teknisiGroup;
			$groupTargets[] = $visilabGroup;
		} else {
			$groupTargets[] = $teknisiGroup;
		}
		$groupTargets[] = $marketingGroup;
	}

	$pesan = $header . "\n\n" .
		"PO Jasa berikut telah di-*RELEASE* oleh *CRO (" . $action_by . ")*:\n\n" .
		"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
		"📄 *No. PO*: " . $no_po . "\n" .
		"🏢 *Customer*: " . $nama_customer . "\n" .
		"👤 *Marketing / Sales*: " . $nama_sales . "\n" .
		"📍 *Alamat / Lokasi*: " . $alamat_kirim . "\n" .
		($pic_penerima !== '' ? "📞 *PIC Customer*: " . $pic_penerima . ($pic_nohp !== '' ? " (" . $pic_nohp . ")" : "") . "\n" : "") .
		($catatan !== '' ? "📝 *Catatan CRO*: \"" . $catatan . "\"\n" : "") .
		(!empty($itemLines) ? "\n🧾 *Rincian Jasa / Item (" . count($itemLines) . "):*\n" . implode("\n", $itemLines) . "\n" : "") .
		"\n" . $instruksi . "\n\n" .
		"_Sistem Office PT Visi Yosindo Medikal_";

	$groupTargets = array_values(array_unique(array_filter($groupTargets)));
	$res = false;
	foreach ($groupTargets as $tg) {
		$res = sendWaGroup([
			'penerima' => $tg,
			'pesan'    => $pesan,
		]);
	}

	$seenPhones = [];
	if ($target === 'ticketing' && !empty($picUsers)) {
		foreach ($picUsers as $pu) {
			$rawHp = !empty($pu->no_hp) ? $pu->no_hp : (!empty($pu->nohp) ? $pu->nohp : '');
			$phone = preg_replace('/[^0-9]/', '', (string)$rawHp);
			if ($phone !== '' && strpos($phone, '0') === 0) {
				$phone = '62' . substr($phone, 1);
			}
			if ($phone === '' || isset($seenPhones[$phone])) {
				continue;
			}
			$seenPhones[$phone] = true;
			sendWa([
				'penerima'     => $phone,
				'pesan'        => $pesan,
				'idPenerima'   => !empty($pu->pengguna_id) ? (int)$pu->pengguna_id : null,
				'namaPenerima' => $pu->nama ?? 'PIC Teknisi',
				'skip_inbox'   => true,
			]);
		}
	}

	$salesId = !empty($po->id_sales) ? $po->id_sales : (!empty($po->created_by) ? $po->created_by : null);
	if (!empty($salesId)) {
		$uSales = _getPenggunaContactById($salesId);
		if ($uSales && !empty($uSales['phone'])) {
			$salesPhone = preg_replace('/[^0-9]/', '', (string)$uSales['phone']);
			if ($salesPhone !== '' && !isset($seenPhones[$salesPhone])) {
				$seenPhones[$salesPhone] = true;
				$tujuanTxt = ($target === 'ticketing') ? 'Sistem Ticketing (Approval ' . $subLabel . ')' : 'Sistem Instalasi (Grup ' . $subLabel . ')';
				$pesanSales = "*🚀 INFO PO JASA ANDA — RELEASED KE " . strtoupper($target) . "*\n\n" .
					"Halo *" . ($uSales['nama'] ?? $nama_sales) . "*,\n" .
					"PO Jasa customer Anda telah di-*RELEASE oleh CRO (" . $action_by . ")* ke *" . $tujuanTxt . "*:\n\n" .
					"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
					"📄 *No. PO*: " . $no_po . "\n" .
					"🏢 *Customer*: " . $nama_customer . "\n" .
					($catatan !== '' ? "📝 *Catatan CRO*: \"" . $catatan . "\"\n" : "") .
					"\n🔗 Pantau progres di Sistem Office:\n" . $link . "\n\n" .
					"_Sistem Office PT Visi Yosindo Medikal_";
				sendWa([
					'penerima'     => $uSales['phone'],
					'pesan'        => $pesanSales,
					'idPenerima'   => $uSales['id'] ?? null,
					'namaPenerima' => $uSales['nama'] ?? $nama_sales,
					'skip_inbox'   => true,
				]);
			}
		}
	}

	return $res;
}

/**
 * Notifikasi WhatsApp saat PIC Teknisi / Visilab mengupdate Approval Ticketing atau Progres Instalasi PO Jasa
 */
function waPoReleaseJasaUpdate($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false;
	}

	$po = $data['po'] ?? null;
	if (!$po) {
		return false;
	}

	$target      = strtolower(trim((string)($data['target'] ?? 'ticketing')));
	$statusText  = (string)($data['status_text'] ?? 'DIPERBARUI');
	$action_by   = (string)($data['action_by'] ?? 'Teknisi');
	$catatan     = trim((string)($data['catatan'] ?? ''));
	$tiketKode   = trim((string)($data['tiket_kode'] ?? ''));
	$jadwalKode  = trim((string)($data['jadwal_kode'] ?? ''));
	$link        = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';

	$no_po         = !empty($po->no_po) ? $po->no_po : '-';
	$kode_masuk    = !empty($po->kode_masuk) ? $po->kode_masuk : '-';
	$nama_customer = !empty($po->nama_customer) ? $po->nama_customer : (!empty($po->master_nama_customer) ? $po->master_nama_customer : '-');
	$targetLabel   = ($target === 'ticketing') ? 'SISTEM TICKETING' : 'SISTEM INSTALASI';

	$targets = [];
	foreach (_getPenggunaContactsByRole('cro', 725) as $uCro) {
		if (!empty($uCro['phone'])) $targets[] = $uCro;
	}
	$salesId = !empty($po->id_sales) ? $po->id_sales : (!empty($po->created_by) ? $po->created_by : null);
	if (!empty($salesId)) {
		$uSales = _getPenggunaContactById($salesId);
		if ($uSales && !empty($uSales['phone'])) $targets[] = $uSales;
	}

	$seenPhones = [];
	foreach ($targets as $t) {
		$phone = preg_replace('/[^0-9]/', '', (string)($t['phone'] ?? ''));
		if ($phone === '' || isset($seenPhones[$phone])) {
			continue;
		}
		$seenPhones[$phone] = true;
		$pesan = "*📋 UPDATE PO JASA (" . $targetLabel . ")*\n\n" .
			"Halo *" . ($t['nama'] ?? 'Bapak/Ibu') . "*,\n" .
			"*" . $action_by . "* memperbarui tindak lanjut PO Jasa berikut:\n\n" .
			"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
			"📄 *No. PO*: " . $no_po . "\n" .
			"🏢 *Customer*: " . $nama_customer . "\n" .
			"✅ *Status*: *" . $statusText . "*\n" .
			($tiketKode !== '' ? "🎫 *No. Tiket*: " . $tiketKode . "\n" : "") .
			($jadwalKode !== '' ? "🛠️ *Kode Jadwal*: " . $jadwalKode . "\n" : "") .
			($catatan !== '' ? "📝 *Catatan*: \"" . $catatan . "\"\n" : "") .
			"\n🔗 Detail PO:\n" . $link . "\n\n" .
			"_Sistem Office PT Visi Yosindo Medikal_";
		sendWa([
			'penerima'     => $phone,
			'pesan'        => $pesan,
			'idPenerima'   => $t['id'] ?? null,
			'namaPenerima' => $t['nama'] ?? 'Staf',
			'skip_inbox'   => true,
		]);
	}

	return true;
}

/**
 * Notifikasi WhatsApp saat Warehouse mengupdate progres pengiriman PO (dipantau Team Marketing & CRO)
 */
function waPoShippingProgress($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false;
	}

	$marketingGroup = defined('WA_GROUP_MARKETING') ? WA_GROUP_MARKETING : (getenv('WA_GROUP_MARKETING') ?: (isset($_ENV['WA_GROUP_MARKETING']) ? $_ENV['WA_GROUP_MARKETING'] : '6281261457547-1569293240@g.us'));
	$teknisiGroup   = defined('WA_GROUP_TEKNISI') ? WA_GROUP_TEKNISI : (getenv('WA_GROUP_TEKNISI') ?: (isset($_ENV['WA_GROUP_TEKNISI']) ? $_ENV['WA_GROUP_TEKNISI'] : '6281261457547-1578895457@g.us'));
	$gudangGroup    = defined('WA_GROUP_GUDANG') ? WA_GROUP_GUDANG : '6281261457547-1572316215@g.us';

	$po        = $data['po'] ?? null;
	$status    = strtolower(trim((string)($data['release_wh_status'] ?? ($po->release_wh_status ?? ''))));
	$action_by = $data['action_by'] ?? 'Tim Warehouse';
	$link      = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';

	$no_po         = !empty($po->no_po) ? $po->no_po : '-';
	$kode_masuk    = !empty($po->kode_masuk) ? $po->kode_masuk : '-';
	$nama_customer = !empty($po->nama_customer) ? $po->nama_customer : (!empty($po->master_nama_customer) ? $po->master_nama_customer : '-');
	$nama_sales    = !empty($po->nama_sales) ? $po->nama_sales : (!empty($po->nama_pembuat) ? $po->nama_pembuat : '-');

	$statusMeta = [
		'released'         => ['emoji' => '📤', 'label' => 'RELEASED KE WAREHOUSE (Menunggu Diproses Gudang)'],
		'diproses_gudang'  => ['emoji' => '📦', 'label' => 'DIPROSES / PACKING GUDANG'],
		'dalam_pengiriman' => ['emoji' => '🚚', 'label' => 'DALAM PENGIRIMAN KE CUSTOMER'],
		'terkirim'         => ['emoji' => '✅', 'label' => 'TERKIRIM / DITERIMA CUSTOMER'],
	];
	$meta = $statusMeta[$status] ?? ['emoji' => '📋', 'label' => strtoupper($status)];

	$detailLines = [];
	if (!empty($po->wh_ekspedisi)) {
		$detailLines[] = "🚛 *Ekspedisi / Kurir*: " . $po->wh_ekspedisi;
	}
	if (!empty($po->wh_no_resi)) {
		$detailLines[] = "🔖 *No. Resi / SJ*: " . $po->wh_no_resi;
	}
	if (!empty($po->wh_kirim_date)) {
		$detailLines[] = "📅 *Tgl Kirim*: " . date('d/m/Y H:i', strtotime($po->wh_kirim_date));
	}
	if (!empty($po->wh_penerima_nama)) {
		$detailLines[] = "🙋 *Diterima Oleh*: " . $po->wh_penerima_nama;
	}
	if (!empty($po->wh_terkirim_date)) {
		$detailLines[] = "🗓️ *Tgl Diterima*: " . date('d/m/Y H:i', strtotime($po->wh_terkirim_date));
	}
	if (!empty($po->wh_catatan)) {
		$detailLines[] = "📝 *Catatan Warehouse*: \"" . trim($po->wh_catatan) . "\"";
	}

	$pesan = "*" . $meta['emoji'] . " UPDATE PROGRES PENGIRIMAN PO CUSTOMER*\n\n" .
		"Status pengiriman PO berikut telah diperbarui oleh *" . $action_by . "*:\n\n" .
		"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
		"📄 *No. PO*: " . $no_po . "\n" .
		"🏢 *Customer*: " . $nama_customer . "\n" .
		"👤 *Marketing / Sales*: " . $nama_sales . "\n" .
		"📊 *Status Pengiriman*: *" . $meta['label'] . "*\n" .
		(!empty($detailLines) ? "\n" . implode("\n", $detailLines) . "\n" : "") .
		"\n🔗 Pantau detail & bukti pengiriman di Sistem Office:\n" . $link . "\n\n" .
		"_Sistem Office PT Visi Yosindo Medikal_";

	$is_after_sales = isPoAfterSales($data, $po);
	$baseGroup      = $is_after_sales ? $teknisiGroup : $marketingGroup;
	$targets        = _appendVisilabGroupIfNeeded([$baseGroup, $gudangGroup], $data, $po);

	$res = false;
	foreach ($targets as $tg) {
		$res = sendWaGroup([
			'penerima' => $tg,
			'pesan'    => $pesan
		]);
	}

	// Kirim WA personal langsung ke Sales / Marketing pemilik PO agar langsung tahu posisi barang customer-nya
	$salesId = !empty($po->id_sales) ? $po->id_sales : (!empty($po->created_by) ? $po->created_by : null);
	if (!empty($salesId)) {
		$uSales = _getPenggunaContactById($salesId);
		if ($uSales && !empty($uSales['phone'])) {
			sendWa([
				'penerima'     => $uSales['phone'],
				'pesan'        => $pesan,
				'idPenerima'   => $uSales['id'] ?? null,
				'namaPenerima' => $uSales['nama'] ?? $nama_sales
			]);
		}
	}

	return $res;
}

/**
 * Lookup target WA personal di tabel pengguna berdasarkan daftar pola nama (dedup nomor HP + normalisasi 62xxx).
 */
function _lookupPenggunaTargetsByNameSpecs($recipientSpecs, $logTag = 'waPoPersonal')
{
	$normalizePhone = function ($raw) {
		$phone = preg_replace('/[^0-9]/', '', (string)$raw);
		if (strpos($phone, '0') === 0) {
			$phone = '62' . substr($phone, 1);
		} elseif (strpos($phone, '8') === 0) {
			$phone = '62' . $phone;
		}
		return strlen($phone) >= 10 ? $phone : '';
	};

	$ci = function_exists('get_instance') ? get_instance() : null;
	$targets = [];
	$seenPhones = [];

	foreach ((array)$recipientSpecs as $spec) {
		$row = null;
		if ($ci && isset($ci->db) && !empty($spec['patterns'])) {
			try {
				$ci->db->select('pengguna_id, nama, no_hp, nohp')
					->from('pengguna')
					->where('status', 1)
					->group_start();
				foreach ($spec['patterns'] as $i => $pattern) {
					if ($i === 0) {
						$ci->db->like('nama', $pattern, 'both');
					} else {
						$ci->db->or_like('nama', $pattern, 'both');
					}
				}
				$row = $ci->db->group_end()
					->order_by('is_active', 'DESC')
					->order_by('pengguna_id', 'ASC')
					->limit(1)
					->get()
					->row();
			} catch (\Throwable $e) {
				if (function_exists('log_message')) {
					log_message('error', $logTag . ' lookup gagal (' . ($spec['label'] ?? '-') . '): ' . $e->getMessage());
				}
			}
		}

		$rawHp = '';
		if ($row) {
			$rawHp = !empty($row->no_hp) ? $row->no_hp : (!empty($row->nohp) ? $row->nohp : '');
		}
		$phone = $normalizePhone($rawHp);
		if ($phone === '' && !empty($spec['fallback'])) {
			$phone = $normalizePhone($spec['fallback']);
		}
		if ($phone === '') {
			if (function_exists('log_message')) {
				log_message('error', $logTag . ': nomor HP kosong untuk ' . ($spec['label'] ?? '-'));
			}
			continue;
		}
		if (isset($seenPhones[$phone])) {
			continue;
		}
		$seenPhones[$phone] = true;

		$targets[] = [
			'id'    => $row ? (int)$row->pengguna_id : null,
			'nama'  => ($row && !empty($row->nama)) ? $row->nama : ($spec['label'] ?? 'Bapak/Ibu'),
			'phone' => $phone,
		];
	}

	return $targets;
}

/**
 * Notifikasi WhatsApp personal ke Pak Moko (Sulistyo Harmoko) & Pak Budi (Budi Pradikno)
 * saat status pengiriman PO di Card 3B diperbarui ke "2. Diproses / Packing Gudang".
 */
function waPoPackingPersonal($data)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false;
	}

	$po = $data['po'] ?? null;
	if (!$po) {
		return false;
	}

	$items     = is_array($data['items'] ?? null) ? $data['items'] : [];
	$action_by = !empty($data['action_by']) ? $data['action_by'] : 'Tim Warehouse';
	$link      = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';

	// shortcut: lookup Pak Moko & Pak Budi pakai pola nama di tabel pengguna (fallback 6281378969997 untuk Pak Budi) karena DB produksi tidak dicek lokal; kunci ke pengguna_id tetap bila ada duplikat nama
	$targets = _lookupPenggunaTargetsByNameSpecs([
		[
			'label'    => 'Sulistyo Harmoko',
			'patterns' => ['Sulistyo', 'Harmoko'],
			'fallback' => '',
		],
		[
			'label'    => 'Budi Pradikno',
			'patterns' => ['Budi Pradikno'],
			'fallback' => '6281378969997',
		],
	], 'waPoPackingPersonal');

	if (empty($targets)) {
		return false;
	}

	$no_po         = !empty($po->no_po) ? $po->no_po : '-';
	$kode_masuk    = !empty($po->kode_masuk) ? $po->kode_masuk : '-';
	$nama_customer = !empty($po->nama_customer) ? $po->nama_customer : (!empty($po->master_nama_customer) ? $po->master_nama_customer : '-');
	$alamat_kirim  = !empty($po->alamat_pengiriman) ? $po->alamat_pengiriman : (!empty($po->alamat_customer) ? $po->alamat_customer : '');
	$pic_penerima  = trim((string)($po->pic_penerima_nama ?? ''));
	$pic_nohp      = trim((string)($po->pic_penerima_nohp ?? ''));

	$detailLines = [];
	if ($alamat_kirim !== '') {
		$detailLines[] = "📍 *Alamat Kirim*: " . $alamat_kirim;
	}
	if ($pic_penerima !== '') {
		$detailLines[] = "📞 *PIC Penerima*: " . $pic_penerima . ($pic_nohp !== '' ? " (" . $pic_nohp . ")" : "");
	}
	if (!empty($po->wh_ekspedisi)) {
		$detailLines[] = "🚛 *Ekspedisi / Kurir*: " . $po->wh_ekspedisi;
	}
	if (!empty($po->wh_no_resi)) {
		$detailLines[] = "🔖 *No. Resi / SJ*: " . $po->wh_no_resi;
	}
	if (!empty($po->release_wh_catatan)) {
		$detailLines[] = "📝 *Catatan Release CRO*: \"" . trim($po->release_wh_catatan) . "\"";
	}
	if (!empty($po->wh_catatan)) {
		$detailLines[] = "📝 *Catatan Warehouse*: \"" . trim($po->wh_catatan) . "\"";
	}

	$itemLines = [];
	foreach ($items as $idx => $it) {
		$nm  = $it->nama_barang ?? '-';
		$sat = $it->satuan ?? 'Unit';
		$qty = isset($it->qty) ? (float)$it->qty : 0;
		$itemLines[] = ($idx + 1) . '. ' . $nm . ' (' . $qty . ' ' . $sat . ')';
	}

	$docLines = [];
	if (!empty($po->doc_gudang_sj)) {
		$docLines[] = "📄 *Surat Jalan*: " . trim($po->doc_gudang_sj);
	}
	if (!empty($po->doc_gudang_packing_list)) {
		$docLines[] = "📋 *Packing List*: " . trim($po->doc_gudang_packing_list);
	}
	if (!empty($po->doc_gudang_sstb)) {
		$docLines[] = "📑 *SSTB / BAST*: " . trim($po->doc_gudang_sstb);
	}
	if (!empty($po->doc_gudang_dokumentasi)) {
		$docLines[] = "📸 *Dokumentasi Pengiriman*: " . trim($po->doc_gudang_dokumentasi);
	}

	$sent = false;
	foreach ($targets as $target) {
		$pesan = "*📦 NOTIFIKASI PACKING BARANG PO*\n\n" .
			"Halo *" . $target['nama'] . "*,\n" .
			"Status PO berikut telah diperbarui ke *DIPROSES / PACKING GUDANG* oleh *" . $action_by . "*. Mohon segera diproses packing barangnya:\n\n" .
			"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
			"📄 *No. PO*: " . $no_po . "\n" .
			"🏢 *Customer*: " . $nama_customer . "\n" .
			(!empty($detailLines) ? implode("\n", $detailLines) . "\n" : "") .
			(!empty($itemLines) ? "\n📦 *Rincian Barang (" . count($itemLines) . " Item):*\n" . implode("\n", $itemLines) . "\n" : "") .
			(!empty($docLines) ? "\n📂 *Dokumen Gudang:*\n" . implode("\n", $docLines) . "\n" : "") .
			"\n🔗 *Detail PO di Office*:\n" . $link . "\n\n" .
			"_Sistem Office PT Visi Yosindo Medikal_";

		try {
			if (sendWa([
				'penerima'     => $target['phone'],
				'pesan'        => $pesan,
				'idPenerima'   => $target['id'],
				'namaPenerima' => $target['nama'],
				'inbox_link'   => $link,
			])) {
				$sent = true;
			}
		} catch (\Throwable $e) {
			if (function_exists('log_message')) {
				log_message('error', 'waPoPackingPersonal kirim gagal ke ' . $target['phone'] . ': ' . $e->getMessage());
			}
		}
	}

	return $sent;
}

/**
 * Kirim notifikasi WhatsApp personal langsung ke PIC yang bertugas melakukan TTD / Approval PO
 * Alur bergiliran:
 * 1. Baru diajukan / Revisi selesai -> CRO
 * 2. CRO Sesuai -> Accounting (Mulia / Staff Accounting: 0895629410710)
 * 3. Accounting Sesuai -> Pajak (Staff Tax)
 * 4. Pajak Sesuai -> General Manager (GM)
 * 5. Revisi / Ditolak / Selesai Disetujui GM -> Notifikasi personal ke Sales / Pembuat PO
 */
function waPoSendApproverPersonal($data, $po = null)
{
	if (!ENABLE_WA_PO_NOTIF) {
		return false;
	}

	$stage         = strtolower($data['stage'] ?? '');
	$action_status = strtolower($data['action_status'] ?? '');
	$action_by     = $data['action_by'] ?? '';

	$no_po         = !empty($data['no_po']) ? $data['no_po'] : (!empty($po->no_po) ? $po->no_po : '-');
	$kode_masuk    = !empty($data['kode_masuk']) ? $data['kode_masuk'] : (!empty($po->kode_masuk) ? $po->kode_masuk : '-');
	$nama_customer = !empty($data['nama_customer']) ? $data['nama_customer'] : (!empty($po->nama_customer) ? $po->nama_customer : (!empty($po->master_nama_customer) ? $po->master_nama_customer : '-'));
	$nama_sales    = !empty($data['nama_sales']) ? $data['nama_sales'] : (!empty($po->nama_sales) ? $po->nama_sales : (!empty($po->nama_pembuat) ? $po->nama_pembuat : '-'));
	$link          = !empty($data['link']) ? $data['link'] : 'https://office.visiyosindo.id/po_system';

	$raw_nominal   = $data['nominal_po'] ?? ($po->nominal_total_akhir ?? ($po->nominal_po ?? 0));
	$nominal       = (is_numeric($raw_nominal) && $raw_nominal > 0) ? 'Rp ' . number_format($raw_nominal, 0, ',', '.') : (!empty($raw_nominal) ? $raw_nominal : '-');

	$nextRole = '';
	$targetUsers = [];
	$is_visilab_flow = !empty($po->is_proses_visilab) || !empty($data['is_proses_visilab']);
	$fin_bayar_st    = strtolower(trim((string)($po->finance_bayar_status ?? '')));
	$is_paid_ok      = ($fin_bayar_st === 'disetujui') || (!empty($po->doc_cro_bukti_bayar) && $fin_bayar_st === '');
	$is_waiting_payment = !($stage === 'finance_bayar' && $action_status === 'disetujui') && (
		!empty($data['waiting_payment']) ||
		(strtoupper(trim((string)($po->status_proses ?? ''))) === 'MENUNGGU PEMBAYARAN' && !$is_paid_ok)
	);

	// 0a. Upload Bukti Pembayaran -> Target: Pak Dirangga / Senior Finance (ID 106) untuk approval dana masuk
	if ($stage === 'bukti_bayar' && $action_status === 'menunggu_finance') {
		$nextRole    = 'Approval Bukti Pembayaran (Dana Masuk ke Perusahaan)';
		$targetUsers = _getPenggunaContactsByRole('senior_finance', 106);
	}
	// 0b. Hasil Approval Bukti Pembayaran oleh Senior Finance (Pak Dirangga)
	elseif ($stage === 'finance_bayar') {
		$nextRole = ($action_status === 'disetujui') ? 'Pembayaran Diverifikasi Masuk (Finance)' : 'Bukti Pembayaran Ditolak Finance';
		$salesId  = !empty($po->id_sales) ? $po->id_sales : (!empty($po->created_by) ? $po->created_by : null);
		if (!empty($salesId)) {
			$uSales = _getPenggunaContactById($salesId);
			if ($uSales && !empty($uSales['phone'])) $targetUsers[] = $uSales;
		}
		if (!empty($po->cro_bukti_bayar_user_id)) {
			$uUp = _getPenggunaContactById((int)$po->cro_bukti_bayar_user_id);
			if ($uUp && !empty($uUp['phone'])) $targetUsers[] = $uUp;
		}
		foreach (_getPenggunaContactsByRole('cro', 725) as $uCro) {
			if (!empty($uCro['phone'])) $targetUsers[] = $uCro;
		}
		if ($action_status === 'disetujui' && ($po->acc_status ?? '') !== 'sesuai') {
			if ($is_visilab_flow) {
				foreach (_getPenggunaContactsByRole('admin_visilab', 754) as $uVis) {
					if (!empty($uVis['phone'])) $targetUsers[] = $uVis;
				}
			} else {
				$targetUsers[] = ['nama' => 'Mulia (Staff Accounting)', 'phone' => '62895629410710', 'id' => 777];
			}
		}
	}
	// 0c. Proforma Invoice (PI) Terbit -> Target: Sales & CRO
	elseif ($stage === 'visilab_pi') {
		$nextRole = 'Proforma Invoice (PI) Terbit';
		$salesId  = !empty($po->id_sales) ? $po->id_sales : (!empty($po->created_by) ? $po->created_by : null);
		if (!empty($salesId)) {
			$uSales = _getPenggunaContactById($salesId);
			if ($uSales && !empty($uSales['phone'])) $targetUsers[] = $uSales;
		}
		foreach (_getPenggunaContactsByRole('cro', 725) as $uCro) {
			if (!empty($uCro['phone'])) $targetUsers[] = $uCro;
		}
	}
	// 0d. Pembatalan PO pasca-verif GM karena DP / pembayaran belum diterima -> Kirim ke GM/Manager Visilab & Sales pemilik PO
	elseif ($stage === 'batal_dp' || $action_status === 'dibatalkan') {
		$nextRole = 'Pembatalan PO (DP Belum Diterima)';
		$salesId  = !empty($po->id_sales) ? $po->id_sales : (!empty($po->created_by) ? $po->created_by : null);
		if (!empty($salesId)) {
			$uSales = _getPenggunaContactById($salesId);
			if ($uSales && !empty($uSales['phone'])) $targetUsers[] = $uSales;
		}
		$gmContacts = $is_visilab_flow
			? _getPenggunaContactsByRole('mgr_visilab', 75)
			: _getPenggunaContactsByRole('gm', 33);
		foreach ($gmContacts as $uGm) {
			if (!empty($uGm['phone'])) $targetUsers[] = $uGm;
		}
	}
	// 1. Jika PO Perlu Revisi, Hold Pending (Dokumen Belum Lengkap), atau Ditolak -> Kirim ke Sales / Pengaju
	elseif ($action_status === 'revisi' || $action_status === 'ditolak' || $action_status === 'hold_pending') {
		$nextRole = ($action_status === 'hold_pending') ? 'Hold Pending Dokumen PO' : (($action_status === 'revisi') ? 'Revisi PO' : 'Penolakan PO');
		$salesId  = !empty($po->id_sales) ? $po->id_sales : (!empty($po->created_by) ? $po->created_by : null);
		if (!empty($salesId)) {
			$uSales = _getPenggunaContactById($salesId);
			if ($uSales && !empty($uSales['phone'])) {
				$targetUsers[] = $uSales;
			}
		}
	}
	// 2. Tahap Baru / Pengajuan Awal / Dokumen Dilengkapi -> Target: CRO
	elseif ($stage === 'baru' || $action_status === 'baru' || $stage === 'dokumen_lengkap') {
		$nextRole = ($stage === 'dokumen_lengkap') ? 'Kroscek CRO (Dokumen Dilengkapi — Timer Berjalan Kembali)' : 'Kroscek CRO';
		// CRO ID default 725 atau jabatan CRO
		$targetUsers = _getPenggunaContactsByRole('cro', 725);
	}
	// 3. Tahap CRO Selesai / Dialihkan ke Visilab -> Target: Admin Visilab (jika jalur Visilab) atau Accounting (Mulia)
	elseif ($stage === 'visilab_dispatch' || ($stage === 'cro' && $action_status === 'sesuai')) {
		if ($is_visilab_flow) {
			$nextRole    = 'Pengecekan Administrasi & Invoice (Admin Visilab)';
			$targetUsers = _getPenggunaContactsByRole('admin_visilab', 754);
		} else {
			$nextRole = 'Verifikasi Accounting';
			// Nomor khusus Mulia Accounting: 0895629410710
			$targetUsers[] = [
				'nama'  => 'Mulia (Staff Accounting)',
				'phone' => '62895629410710',
				'id'    => 777
			];
		}
	}
	// 4. Tahap Accounting / Admin Visilab Selesai -> Target: Pajak (Staff Tax / Azhari Pratama)
	elseif ($stage === 'acc' && $action_status === 'sesuai') {
		$nextRole = $is_visilab_flow ? 'Faktur Pajak PO Visilab (Pak Azhari)' : 'Verifikasi Pajak';
		// Pajak ID default 64 atau jabatan Tax / Pajak
		$targetUsers = _getPenggunaContactsByRole('pajak', 64);
	}
	// 5. Tahap Pajak Selesai -> Target: Manager Visilab Bu Mega (75) jika jalur Visilab, atau GM Yolanda (33)
	elseif ($stage === 'pajak' && $action_status === 'sesuai') {
		if ($is_visilab_flow) {
			$nextRole    = 'Approval Akhir Manager Visilab (Bu Mega)';
			$targetUsers = _getPenggunaContactsByRole('mgr_visilab', 75);
		} else {
			$nextRole = 'Approval General Manager (GM)';
			// GM ID default 33 atau jabatan GM
			$targetUsers = _getPenggunaContactsByRole('gm', 33);
		}
	}
	// 6. Tahap GM Selesai Disetujui -> Kirim personal ke Sales (& CRO jika menunggu pembayaran DP/Cash)
	elseif ($stage === 'gm' && $action_status === 'disetujui') {
		$nextRole = $is_waiting_payment ? 'Menunggu Pembayaran (Input Bukti Bayar CRO)' : 'PO Disetujui Penuh';
		$salesId  = !empty($po->id_sales) ? $po->id_sales : (!empty($po->created_by) ? $po->created_by : null);
		if (!empty($salesId)) {
			$uSales = _getPenggunaContactById($salesId);
			if ($uSales && !empty($uSales['phone'])) {
				$targetUsers[] = $uSales;
			}
		}
		if ($is_waiting_payment) {
			foreach (_getPenggunaContactsByRole('cro', 725) as $uCro) {
				if (!empty($uCro['phone'])) {
					$targetUsers[] = $uCro;
				}
			}
		}
	}
	// 7. CRO Input Bukti Pembayaran -> Kirim personal ke Sales / Pengaju bahwa PO dapat diproses seluruhnya
	elseif ($stage === 'bukti_bayar' && $action_status === 'lunas_dp') {
		$nextRole = 'Bukti Pembayaran Diterima';
		$salesId  = !empty($po->id_sales) ? $po->id_sales : (!empty($po->created_by) ? $po->created_by : null);
		if (!empty($salesId)) {
			$uSales = _getPenggunaContactById($salesId);
			if ($uSales && !empty($uSales['phone'])) {
				$targetUsers[] = $uSales;
			}
		}
	}

	if (empty($targetUsers)) {
		return false;
	}

	// Deduplikasi berdasarkan nomor HP agar tidak mengirim ganda bila Sales & CRO sama
	$seenPhones = [];

	// Kirim pesan ke masing-masing target
	foreach ($targetUsers as $target) {
		$phone = preg_replace('/[^0-9]/', '', (string)($target['phone'] ?? ''));
		if (empty($phone) || isset($seenPhones[$phone])) {
			continue;
		}
		$seenPhones[$phone] = true;

		$namaPenerima = $target['nama'] ?? 'Bapak/Ibu';

		if ($stage === 'bukti_bayar' && $action_status === 'menunggu_finance') {
			$buktiUrl = trim((string)($data['bukti_bayar_link'] ?? ($po->doc_cro_bukti_bayar ?? '')));
			$pesanPersonal = "*💳 PERMOHONAN APPROVAL BUKTI PEMBAYARAN PO*\n\n" .
				"Halo *" . $namaPenerima . "*,\n" .
				"*" . $action_by . "* telah mengupload *Bukti Pembayaran* untuk PO berikut. Mohon verifikasi & approval bahwa pembayaran sudah benar-benar masuk ke rekening perusahaan:\n\n" .
				"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
				"📄 *No. PO*: " . $no_po . "\n" .
				"🏢 *Customer*: " . $nama_customer . "\n" .
				"💰 *Nilai Total*: " . $nominal . "\n" .
				($buktiUrl !== '' ? "🧾 *Bukti Bayar*: " . $buktiUrl . "\n" : "") . "\n" .
				"Silakan cek mutasi & lakukan *Approval Bukti Pembayaran* pada tautan berikut:\n" .
				"🔗 " . $link . "\n\n" .
				"_Sistem Office PT Visi Yosindo Medikal_";
		} elseif ($stage === 'finance_bayar') {
			$finNote   = trim((string)($data['finance_bayar_catatan'] ?? ($po->finance_bayar_catatan ?? '')));
			$mutasiUrl = trim((string)($data['bukti_mutasi_link'] ?? ($po->doc_finance_bukti_mutasi ?? '')));
			if ($action_status === 'disetujui') {
				$isGmDone = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);
				$nextTxt  = $isGmDone
					? "🟢 *Status*: *PO dapat di proses seluruhnya*."
					: ($is_visilab_flow
						? "➡️ Mohon *Admin Visilab* update Invoice Final & minta terbit Faktur Pajak ke *Pak Azhari*."
						: "➡️ Mohon *Staff Accounting* terbitkan Invoice & lanjutkan proses PO.");
				$pesanPersonal = "*🟢 PEMBAYARAN APPROVED FINANCE (DANA SUDAH MASUK)*\n\n" .
					"Halo *" . $namaPenerima . "*,\n" .
					"Senior Finance (*" . $action_by . "*) telah mengonfirmasi & menyetujui pembayaran PO berikut sudah masuk ke perusahaan:\n\n" .
					"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
					"📄 *No. PO*: " . $no_po . "\n" .
					"🏢 *Customer*: " . $nama_customer . "\n" .
					"💰 *Nilai Total*: " . $nominal . "\n" .
					($mutasiUrl !== '' ? "🏦 *Bukti Mutasi Bank*: " . $mutasiUrl . "\n" : "") .
					($finNote !== '' ? "📝 *Catatan Finance*: \"" . $finNote . "\"\n" : "") . "\n" .
					$nextTxt . "\n" .
					"🔗 " . $link . "\n\n" .
					"_Sistem Office PT Visi Yosindo Medikal_";
			} else {
				$pesanPersonal = "*🔴 BUKTI PEMBAYARAN DITOLAK FINANCE*\n\n" .
					"Halo *" . $namaPenerima . "*,\n" .
					"Senior Finance (*" . $action_by . "*) menandai bukti pembayaran PO berikut *BELUM SESUAI / BELUM MASUK*:\n\n" .
					"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
					"📄 *No. PO*: " . $no_po . "\n" .
					"🏢 *Customer*: " . $nama_customer . "\n" .
					"📝 *Catatan Finance*: " . ($finNote !== '' ? $finNote : '-') . "\n\n" .
					"Mohon cek ulang bukti transfer dan upload kembali melalui tautan berikut:\n" .
					"🔗 " . $link . "\n\n" .
					"_Sistem Office PT Visi Yosindo Medikal_";
			}
		} elseif ($stage === 'visilab_pi') {
			$piUrl = trim((string)($data['pi_link'] ?? ($po->doc_visilab_pi ?? '')));
			$piPersonalLink = ($piUrl !== '' && !empty($po->id_po))
				? base_url('po_system/akses_dokumen/pi/' . encrypt($po->id_po))
				: $piUrl;
			$pesanPersonal = "*🧾 PROFORMA INVOICE (PI) TERBIT*\n\n" .
				"Halo *" . $namaPenerima . "*,\n" .
				"*" . $action_by . "* telah menerbitkan *Proforma Invoice (PI)* untuk PO berikut:\n\n" .
				"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
				"📄 *No. PO*: " . $no_po . "\n" .
				"🏢 *Customer*: " . $nama_customer . "\n" .
				"💰 *Nilai Total*: " . $nominal . "\n" .
				($piPersonalLink !== '' ? "🧾 *Link PI (Berpassword)*: " . $piPersonalLink . "\n" : "") . "\n" .
				"Setelah customer membayar, mohon upload *Bukti Pembayaran* pada tautan berikut agar diverifikasi Pak Dirangga (Senior Finance):\n" .
				"🔗 " . $link . "\n\n" .
				"_Sistem Office PT Visi Yosindo Medikal_";
		} elseif ($action_status === 'hold_pending') {
			$croNote = trim((string)($data['cro_catatan'] ?? ($po->cro_catatan ?? '-')));
			$pesanPersonal = "*⏸️ NOTIFIKASI PO HOLD PENDING (DOKUMEN BELUM LENGKAP)*\n\n" .
				"Halo *" . $namaPenerima . "*,\n" .
				"PO Customer berikut di-*HOLD PENDING* oleh CRO (*" . $action_by . "*) karena dokumen belum lengkap. Timer CRO dijeda sampai Anda melengkapi dokumen:\n\n" .
				"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
				"📄 *No. PO*: " . $no_po . "\n" .
				"🏢 *Customer*: " . $nama_customer . "\n" .
				"📝 *Dokumen yang Perlu Dilengkapi*: " . ($croNote !== '' ? $croNote : '-') . "\n\n" .
				"Silakan lengkapi dokumen melalui tombol Edit PO pada tautan berikut agar timer CRO berjalan kembali:\n" .
				"🔗 " . $link . "\n\n" .
				"_Sistem Office PT Visi Yosindo Medikal_";
		} elseif ($stage === 'dokumen_lengkap') {
			$pesanPersonal = "*▶️ DOKUMEN PO DILENGKAPI — TIMER CRO BERJALAN KEMBALI*\n\n" .
				"Halo *" . $namaPenerima . "*,\n" .
				"Marketing (*" . $action_by . "*) telah melengkapi dokumen PO berikut. Timer SLA CRO otomatis berjalan kembali dan menunggu kroscek Anda:\n\n" .
				"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
				"📄 *No. PO*: " . $no_po . "\n" .
				"🏢 *Customer*: " . $nama_customer . "\n" .
				"💰 *Nilai Total*: " . $nominal . "\n\n" .
				"Silakan lanjutkan pemeriksaan PO melalui link berikut:\n" .
				"🔗 " . $link . "\n\n" .
				"_Sistem Office PT Visi Yosindo Medikal_";
		} elseif ($action_status === 'revisi') {
			$pesanPersonal = "*🔴 NOTIFIKASI REVISI PO CUSTOMER*\n\n" .
				"Halo *" . $namaPenerima . "*,\n" .
				"PO Customer berikut memerlukan *REVISI/PERBAIKAN* oleh Anda:\n\n" .
				"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
				"📄 *No. PO*: " . $no_po . "\n" .
				"🏢 *Customer*: " . $nama_customer . "\n" .
				"👤 *Catatan Dari*: " . $action_by . "\n" .
				"📝 *Catatan*: " . (!empty($data['acc_catatan']) ? $data['acc_catatan'] : (!empty($data['cro_catatan']) ? $data['cro_catatan'] : (!empty($data['pajak_catatan']) ? $data['pajak_catatan'] : '-'))) . "\n\n" .
				"Silakan periksa dan perbaiki data PO melalui link berikut:\n" .
				"🔗 " . $link . "\n\n" .
				"_Sistem Office PT Visi Yosindo Medikal_";
		} elseif ($stage === 'batal_dp' || $action_status === 'dibatalkan') {
			$alasanBtl = trim((string)($data['batal_alasan'] ?? ($po->batal_alasan ?? '-')));
			$pesanPersonal = "*🚫 NOTIFIKASI PEMBATALAN PO (DP / PEMBAYARAN BELUM DITERIMA)*\n\n" .
				"Halo *" . $namaPenerima . "*,\n" .
				"PO Customer berikut telah *DIBATALKAN* oleh *" . $action_by . "* karena pembayaran DP/Cash belum diterima:\n\n" .
				"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
				"📄 *No. PO*: " . $no_po . "\n" .
				"🏢 *Customer*: " . $nama_customer . "\n" .
				"📝 *Alasan Pembatalan*: " . ($alasanBtl !== '' ? $alasanBtl : '-') . "\n\n" .
				"🔗 Detail PO:\n" . $link . "\n\n" .
				"_Sistem Office PT Visi Yosindo Medikal_";
		} elseif ($action_status === 'ditolak') {
			$pesanPersonal = "*🔴 NOTIFIKASI PENOLAKAN PO CUSTOMER*\n\n" .
				"Halo *" . $namaPenerima . "*,\n" .
				"Pengajuan PO Customer berikut telah *DITOLAK* oleh " . $action_by . ":\n\n" .
				"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
				"📄 *No. PO*: " . $no_po . "\n" .
				"🏢 *Customer*: " . $nama_customer . "\n\n" .
				"🔗 Detail PO:\n" . $link . "\n\n" .
				"_Sistem Office PT Visi Yosindo Medikal_";
		} elseif ($stage === 'gm' && $action_status === 'disetujui') {
			$approverTitle = $is_visilab_flow ? 'MANAGER VISILAB (BU MEGA)' : 'GM';
			if ($is_waiting_payment) {
				$pesanPersonal = "*🟡 NOTIFIKASI PO DISETUJUI " . $approverTitle . " — MENUNGGU PEMBAYARAN*\n\n" .
					"Halo *" . $namaPenerima . "*,\n" .
					"PO Customer berikut telah *DISETUJUI OLEH " . $approverTitle . "*. Karena pembayaran *" . ($po->sistem_pembayaran ?? 'DP / Cash') . "*:\n" .
					"🟡 *Status*: *PO dapat di Proses setelah pembayaran*\n\n" .
					"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
					"📄 *No. PO*: " . $no_po . "\n" .
					"🏢 *Customer*: " . $nama_customer . "\n" .
					"💰 *Total*: " . $nominal . "\n\n" .
					"Setelah pembayaran diterima, mohon *CRO* input *Bukti Pembayaran* pada tautan berikut agar status berubah menjadi *PO dapat di proses seluruhnya*:\n" .
					"🔗 " . $link . "\n\n" .
					"_Sistem Office PT Visi Yosindo Medikal_";
			} else {
				$pesanPersonal = "*🟢 NOTIFIKASI PO DISETUJUI " . $approverTitle . " (PO BISA DIPROSES)*\n\n" .
					"Halo *" . $namaPenerima . "*,\n" .
					"Kabar baik! PO Customer Anda telah *DISETUJUI PENUH OLEH " . $approverTitle . "* dan *BISA DIPROSES*:\n\n" .
					"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
					"📄 *No. PO*: " . $no_po . "\n" .
					"🏢 *Customer*: " . $nama_customer . "\n" .
					"💰 *Total*: " . $nominal . "\n\n" .
					"🔗 Cek status & dokumen PO:\n" . $link . "\n\n" .
					"_Sistem Office PT Visi Yosindo Medikal_";
			}
		} elseif ($stage === 'bukti_bayar' && $action_status === 'lunas_dp') {
			$pesanPersonal = "*🟢 BUKTI PEMBAYARAN DITERIMA — PO DAPAT DIPROSES SELURUHNYA*\n\n" .
				"Halo *" . $namaPenerima . "*,\n" .
				"CRO (*" . $action_by . "*) telah menginput Bukti Pembayaran untuk PO Customer berikut.\n" .
				"🟢 *Status*: *PO dapat di proses seluruhnya*\n\n" .
				"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
				"📄 *No. PO*: " . $no_po . "\n" .
				"🏢 *Customer*: " . $nama_customer . "\n" .
				"💰 *Total*: " . $nominal . "\n\n" .
				"🔗 Cek detail & progres pengiriman PO:\n" . $link . "\n\n" .
				"_Sistem Office PT Visi Yosindo Medikal_";
		} else {
			$pesanPersonal = "*📋 PERMOHONAN APPROVAL / TTD PO CUSTOMER*\n\n" .
				"Halo *" . $namaPenerima . "*,\n" .
				"Terdapat PO Customer yang *MENUNGGU TTD / VERIFIKASI ANDA* pada tahap *" . $nextRole . "*:\n\n" .
				"📌 *Kode Masuk*: " . $kode_masuk . "\n" .
				"📄 *No. PO*: " . $no_po . "\n" .
				"🏢 *Customer*: " . $nama_customer . "\n" .
				"👤 *Diajukan Oleh*: " . $nama_sales . "\n" .
				"💰 *Nilai Total*: " . $nominal . "\n\n" .
				"Mohon segera lakukan pemeriksaan dan verifikasi/TTD melalui link berikut:\n" .
				"🔗 " . $link . "\n\n" .
				"_Sistem Office PT Visi Yosindo Medikal_";
		}

		sendWa([
			'penerima'     => $phone,
			'pesan'        => $pesanPersonal,
			'idPenerima'   => $target['id'] ?? null,
			'namaPenerima' => $namaPenerima
		]);
	}

	return true;
}

/**
 * Helper internal untuk mengambil nomor HP dan nama PIC berdasarkan User ID
 */
function _getPenggunaContactById($userId)
{
	if (!function_exists('get_instance')) {
		return null;
	}
	$ci = &get_instance();
	if (!isset($ci->db)) {
		return null;
	}

	$u = $ci->db->select('pengguna_id, nama, jabatan, no_hp, nohp')
		->from('pengguna')
		->where('pengguna_id', $userId)
		->where('status', 1)
		->limit(1)
		->get()
		->row();

	if (!$u) {
		return null;
	}

	$hp = !empty($u->no_hp) ? $u->no_hp : (!empty($u->nohp) ? $u->nohp : '');
	$phone = preg_replace('/[^0-9]/', '', (string)$hp);
	if (strpos($phone, '0') === 0) {
		$phone = '62' . substr($phone, 1);
	} elseif (strpos($phone, '8') === 0) {
		$phone = '62' . $phone;
	}

	return [
		'id'    => $u->pengguna_id,
		'nama'  => $u->nama,
		'phone' => $phone
	];
}

/**
 * Helper internal untuk mencari nomor HP PIC approver PO berdasarkan role (cro, pajak, gm)
 */
function _getPenggunaContactsByRole($role, $defaultUserId = null)
{
	$contacts = [];

	if (!function_exists('get_instance')) {
		return $contacts;
	}
	$ci = &get_instance();
	if (!isset($ci->db)) {
		return $contacts;
	}

	$ci->db->select('pengguna_id, nama, jabatan, no_hp, nohp')
		->from('pengguna')
		->where('status', 1);

	if ($role === 'cro') {
		$ci->db->group_start()
			->where('pengguna_id', $defaultUserId ?: 725)
			->or_like('jabatan', 'Customer Relationship', 'both')
			->or_like('jabatan', 'CRO', 'both')
		->group_end();
		if ($defaultUserId) {
			$ci->db->order_by("CASE WHEN pengguna_id = " . (int)$defaultUserId . " THEN 0 ELSE 1 END", 'ASC', false);
		}
	} elseif ($role === 'pajak') {
		$ci->db->group_start()
			->where('pengguna_id', $defaultUserId ?: 64)
			->or_like('jabatan', 'Staff Tax', 'both')
			->or_like('jabatan', 'Tax', 'both')
			->or_like('jabatan', 'Pajak', 'both')
		->group_end();
		if ($defaultUserId) {
			$ci->db->order_by("CASE WHEN pengguna_id = " . (int)$defaultUserId . " THEN 0 ELSE 1 END", 'ASC', false);
		}
	} elseif ($role === 'gm') {
		$ci->db->group_start()
			->where('pengguna_id', $defaultUserId ?: 33)
			->or_like('jabatan', 'General Manager', 'both')
			->or_like('jabatan', 'Direktur', 'both')
		->group_end();
		if ($defaultUserId) {
			$ci->db->order_by("CASE WHEN pengguna_id = " . (int)$defaultUserId . " THEN 0 ELSE 1 END", 'ASC', false);
		}
	} elseif ($role === 'admin_visilab') {
		// shortcut: prioritaskan jabatan Admin Visilab lalu pengguna_id 754 karena DB produksi tidak dicek lokal; kunci ke pengguna_id tetap bila diperlukan
		$ci->db->where('is_active', 1)
			->group_start()
				->where('pengguna_id', $defaultUserId ?: 754)
				->or_like('jabatan', 'Admin Visilab', 'both')
				->or_like('jabatan', 'Administrasi Visilab', 'both')
				->or_like('jabatan', 'Staff Visilab', 'both')
			->group_end()
			->order_by("CASE WHEN LOWER(jabatan) LIKE '%admin%visilab%' THEN 0 WHEN pengguna_id = " . (int)($defaultUserId ?: 754) . " THEN 1 ELSE 2 END", 'ASC', false);
	} elseif ($role === 'mgr_visilab') {
		$ci->db->group_start()
			->where('pengguna_id', $defaultUserId ?: 75)
			->or_like('jabatan', 'Head of Visilab', 'both')
			->or_like('jabatan', 'Manager Visilab', 'both')
			->or_like('nama', 'Mega Ratu', 'both')
		->group_end();
		$ci->db->order_by("CASE WHEN pengguna_id = " . (int)($defaultUserId ?: 75) . " THEN 0 ELSE 1 END", 'ASC', false);
	} elseif ($role === 'senior_finance') {
		$ci->db->group_start()
			->where('pengguna_id', $defaultUserId ?: 106)
			->or_where('pengguna_id', 107)
			->or_like('nama', 'Dirangga', 'both')
			->or_like('jabatan', 'Head of Accounting', 'both')
			->or_like('jabatan', 'Senior Finance', 'both')
		->group_end();
		$ci->db->order_by("CASE WHEN pengguna_id = 106 THEN 0 WHEN pengguna_id = 107 THEN 1 WHEN LOWER(nama) LIKE '%dirangga%' THEN 2 ELSE 3 END", 'ASC', false);
	}

	$rows = $ci->db->limit(3)->get()->result();

	if (!empty($rows)) {
		foreach ($rows as $r) {
			$hp = !empty($r->no_hp) ? $r->no_hp : (!empty($r->nohp) ? $r->nohp : '');
			$phone = preg_replace('/[^0-9]/', '', (string)$hp);
			if (strpos($phone, '0') === 0) {
				$phone = '62' . substr($phone, 1);
			} elseif (strpos($phone, '8') === 0) {
				$phone = '62' . $phone;
			}
			if (strlen($phone) >= 10) {
				$contacts[] = [
					'id'    => $r->pengguna_id,
					'nama'  => $r->nama,
					'phone' => $phone
				];
				// Ambil satu kontak prioritas utama
				break;
			}
		}
	}

	return $contacts;
}

/**
 * Fungsi Utama Kirim WA (Fonnte API -> Convia API -> Automatic Fallback ke Whacenter)
 */
/**
 * Cerminkan notifikasi WA personal ke Inbox Office (notifikasipengguna) agar popup kanan bawah
 * muncul untuk semua modul (BA, Izin, Cuti, Tiket, Visilab, dll.) meski WA terblokir sesi 24 jam.
 */
if (!function_exists('mirrorWaToOfficeInbox')) {
	function mirrorWaToOfficeInbox($dataSend)
	{
		if (!is_array($dataSend) || !function_exists('get_instance')) {
			return false;
		}
		if (!empty($dataSend['_from_queue_worker']) || !empty($dataSend['skip_inbox']) || !empty($dataSend['raw_chat'])) {
			return false;
		}

		$rawTarget = trim((string)($dataSend['penerima'] ?? ''));
		$isGroup = (
			!empty($dataSend['is_group']) ||
			!empty($dataSend['group']) ||
			strpos($rawTarget, '@g.us') !== false ||
			in_array(urldecode($rawTarget), [
				'MARKETING PT. VYM',
				'TEKNISI MEDIKAL PT. VYM',
				'Gudang PT. VYM',
				'Notifikasi tes',
				'Visilab',
				'VISILAB'
			], true)
		);
		if ($isGroup) {
			return false;
		}

		$pesanRaw = (string)($dataSend['pesan'] ?? '');
		$pesanDecoded = urldecode($pesanRaw);
		$inboxTitle = trim((string)($dataSend['inbox_title'] ?? ''));
		if ($pesanDecoded === '' && $inboxTitle === '') {
			return false;
		}

		try {
			$ci = &get_instance();
			if (!isset($ci->db) || !$ci->db->table_exists('notifikasipengguna')) {
				return false;
			}
			if (!isset($ci->md_notifikasi)) {
				$ci->load->model('md_notifikasi');
			}

			$recipientId = !empty($dataSend['idPenerima']) ? (int)$dataSend['idPenerima'] : 0;
			if ($recipientId <= 0 && !empty($dataSend['idPenerima1']) && is_numeric($dataSend['idPenerima1'])) {
				$recipientId = (int)$dataSend['idPenerima1'];
			}

			// Fallback lookup pengguna aktif berdasarkan nomor HP jika caller tidak mengirim idPenerima
			if ($recipientId <= 0 && $rawTarget !== '') {
				$digits = preg_replace('/[^0-9]/', '', $rawTarget);
				if (strlen($digits) >= 8) {
					$variants = [$digits];
					if (substr($digits, 0, 2) === '62') {
						$variants[] = '0' . substr($digits, 2);
					} elseif (substr($digits, 0, 1) === '0') {
						$variants[] = '62' . substr($digits, 1);
					}
					$variants = array_values(array_unique($variants));

					$cands = $ci->db->select('pengguna_id, nama, jabatan, username')
						->from('pengguna')
						->where('status', 1)
						->where_in("REPLACE(REPLACE(REPLACE(REPLACE(TRIM(no_hp),'-',''),' ',''),'+',''),'.','')", $variants)
						->get()
						->result();

					if (count($cands) === 1) {
						$recipientId = (int)$cands[0]->pengguna_id;
					} elseif (count($cands) > 1) {
						// Pilih akun paling cocok bila 1 nomor dipakai beberapa akun (mis. Novem 771 vs GA 58)
						$bestId = 0;
						$bestScore = -1;
						foreach ($cands as $c) {
							$score = 0;
							$nama = trim((string)$c->nama);
							$hasUser = trim((string)$c->username) !== '';
							if ($hasUser) $score += 10;
							if ($nama !== '' && stripos($pesanDecoded, $nama) !== false) {
								$score += 100 + strlen($nama);
							} else {
								$parts = preg_split('/\s+/', $nama);
								if (!empty($parts[0]) && strlen($parts[0]) >= 4 && stripos($pesanDecoded, $parts[0]) !== false) {
									$score += 50 + strlen($parts[0]);
								}
							}
							if ($score > $bestScore) {
								$bestScore = $score;
								$bestId = (int)$c->pengguna_id;
							}
						}
						$recipientId = $bestId;
					}
				}
			}

			if ($recipientId <= 0) {
				return false;
			}

			// Hormati aturan nonaktif notif tiketing untuk Ricky Arindi (ID 14)
			if ($recipientId === 14 && (stripos($pesanDecoded, 'Notifikasi Job Ticketing') !== false || stripos($pesanDecoded, 'detail tiket') !== false)) {
				return false;
			}

			// Ekstrak link detail Office
			$link = trim((string)($dataSend['inbox_link'] ?? ''));
			if ($link === '' && preg_match('#https?://(?:office\.visiyosindo\.id|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)/[^\s<>\'"\)]+#i', $pesanDecoded, $lm)) {
				$link = rtrim($lm[0], '.,;:)');
			}
			if ($link === '') {
				$link = 'dashboard';
			}

			// Buat ringkasan bersih untuk Inbox Office
			$summary = $inboxTitle;
			if ($summary === '') {
				$clean = preg_replace('#https?://\S+#i', '', $pesanDecoded);
				$clean = str_replace(['*', '_', "\r"], ['', '', ''], $clean);
				$lines = preg_split('/\n+/', $clean);
				$kept = [];
				foreach ($lines as $ln) {
					$ln = trim(preg_replace('/[^\x20-\x7E\xA0-\xFF]/u', '', $ln));
					$ln = trim(preg_replace('/\s+/', ' ', $ln));
					if ($ln === '') continue;
					// Hapus salam pembuka "Halo <nama>!" tanpa membuang isi kalimat setelahnya
					$ln = preg_replace('/^Halo\s+[^!,.]{1,80}[!,.]\s*/i', '', $ln);
					$ln = trim($ln);
					if ($ln === '') continue;
					if (preg_match('/^(Dear|Yth\.?)\b/i', $ln)) continue;
					if (preg_match('/^(Yuk bantu|Kamu bisa cek|Segera periksa|Segera hubungi|Detail Log|Semangat beraktivitas|Terima Kasih|Sistem Office PT Visi Yosindo Medikal)/i', $ln)) continue;
					$ln = preg_replace('/\s*\(Kode:\s*-\)\s*/i', ' ', $ln);
					$ln = preg_replace('/\s+nih\.?$/i', '', $ln);
					$kept[] = trim($ln);
				}
				$summary = trim(implode(' | ', array_slice($kept, 0, 3)));
			}

			if ($summary === '') {
				return false;
			}

			$senderId = function_exists('sessPenggunaId') ? (int)sessPenggunaId() : 0;
			return $ci->md_notifikasi->pushInboxNotif($recipientId, $summary, $link, $senderId > 0 ? $senderId : 1, 0, 0);
		} catch (\Throwable $e) {
			log_message('debug', 'mirrorWaToOfficeInbox error: ' . $e->getMessage());
			return false;
		}
	}
}

if (!function_exists('isWaExcludedEmployee')) {
	function isWaExcludedEmployee($text = '', $userId = null)
	{
		if ($userId !== null && (int)$userId === 724) {
			return true;
		}
		if ($text === null || $text === '') {
			return false;
		}
		$decoded = urldecode((string)$text);
		$norm = strtolower(preg_replace('/\s+/', ' ', $decoded));
		foreach (['amitisari', 'amiti sari', 'muammar', 'muamar'] as $pattern) {
			if (strpos($norm, $pattern) !== false) {
				return true;
			}
		}
		return false;
	}
}

if (!function_exists('isWaExcludedPayload')) {
	function isWaExcludedPayload($dataSend, $isGroup = false)
	{
		if (!is_array($dataSend)) {
			return false;
		}

		foreach (['idPenerima', 'idPenerima1', 'idPenerima2', 'pengguna_id'] as $idKey) {
			if (!empty($dataSend[$idKey]) && isWaExcludedEmployee('', $dataSend[$idKey])) {
				return true;
			}
		}

		foreach (['pesan', 'namaPenerima', 'namaPengaju', 'namaKaryawan'] as $textKey) {
			if (!empty($dataSend[$textKey]) && isWaExcludedEmployee($dataSend[$textKey])) {
				return true;
			}
		}

		if (!$isGroup && !empty($dataSend['penerima']) && function_exists('get_instance')) {
			$rawTarget = trim((string)$dataSend['penerima']);
			$cleanPhone = preg_replace('/[^0-9]/', '', $rawTarget);
			if ($cleanPhone !== '' && strlen($cleanPhone) >= 9 && strpos($rawTarget, '@g.us') === false) {
				$localPhone = (substr($cleanPhone, 0, 2) === '62') ? '0' . substr($cleanPhone, 2) : $cleanPhone;
				static $phoneExcludedCache = [];
				if (array_key_exists($cleanPhone, $phoneExcludedCache)) {
					return $phoneExcludedCache[$cleanPhone];
				}
				try {
					$ci = &get_instance();
					if (isset($ci->db)) {
						$row = $ci->db->select('pengguna_id')
							->from('pengguna')
							->group_start()
								->where('pengguna_id', 724)
								->or_like('nama', 'amitisari', 'both')
								->or_like('nama', 'amiti sari', 'both')
								->or_like('nama', 'muammar', 'both')
								->or_like('nama', 'muamar', 'both')
							->group_end()
							->group_start()
								->where('no_hp', $localPhone)
								->or_where('no_hp', $cleanPhone)
								->or_where('nohp', $localPhone)
								->or_where('nohp', $cleanPhone)
							->group_end()
							->limit(1)
							->get()
							->row();
						$phoneExcludedCache[$cleanPhone] = !empty($row);
						return $phoneExcludedCache[$cleanPhone];
					}
				} catch (\Throwable $e) {
					// Abaikan error DB agar pengiriman WA lain tidak terganggu
				}
			}
		}

		return false;
	}
}

function sendWa($dataSend)
{
	// Cerminkan notifikasi personal ke Inbox Office sebelum rewrite nomor & batas sesi WA 24 jam
	mirrorWaToOfficeInbox($dataSend);

	// Kecualikan karyawan Amitisari & Muammar dari seluruh notifikasi WA
	if (isWaExcludedPayload($dataSend, false)) {
		return true;
	}

	// 0. Alihkan seluruh notifikasi untuk Mulya / Mulia / Staff Accounting ke nomor: 62895629410710 (+62 895-6294-10710)
	// Untuk karyawan lainnya, notifikasi selalu dikirim ke nomor HP pribadi mereka
	if (!empty($dataSend['penerima'])) {
		$cleanPenerima = preg_replace('/[^0-9]/', '', (string)$dataSend['penerima']);
		if (substr($cleanPenerima, 0, 2) === '62') {
			$localPenerima = '0' . substr($cleanPenerima, 2);
		} else {
			$localPenerima = $cleanPenerima;
		}

		if (in_array($cleanPenerima, ['6285668033598', '085668033598', '85668033598', '6281378941122', '081378941122', '81378941122', '62895629410710', '0895629410710', '895629410710'])) {
			$dataSend['penerima'] = '62895629410710';
		} elseif (isset($dataSend['idPenerima1']) && in_array($dataSend['idPenerima1'], ['777', 777, '714', 714])) {
			$dataSend['penerima'] = '62895629410710';
		} elseif (isset($dataSend['idPenerima2']) && in_array($dataSend['idPenerima2'], ['777', 777, '714', 714])) {
			$dataSend['penerima'] = '62895629410710';
		} elseif (function_exists('get_instance')) {
			$ci = &get_instance();
			if (isset($ci->db)) {
				$checkKantor = $ci->db->select('no_hp_kantor, nama, pengguna_id')
					->from('pengguna')
					->group_start()
						->where('no_hp', $localPenerima)
						->or_where('no_hp', $cleanPenerima)
						->or_where('nohp', $localPenerima)
						->or_where('nohp', $cleanPenerima)
					->group_end()
					->group_start()
						->where('pengguna_id', 777)
						->or_where('pengguna_id', 714)
						->or_like('nama', 'Mulia', 'both')
						->or_like('nama', 'Mulya', 'both')
						->or_like('nama', 'Staff Accounting', 'both')
					->group_end()
					->where('status', 1)
					->limit(1)
					->get()
					->row();

				if (!empty($checkKantor)) {
					$dataSend['penerima'] = '62895629410710';
				}
			}
		}
	}

	// 0.05 Nonaktifkan seluruh notifikasi WhatsApp terkait Tiketing untuk Ricky Arindi (ID: 14)
	if (!empty($dataSend['pesan']) && (stripos($dataSend['pesan'], 'Notifikasi Job Ticketing') !== false || stripos($dataSend['pesan'], 'detail tiket') !== false)) {
		if (
			(!empty($dataSend['namaPenerima']) && (stripos($dataSend['namaPenerima'], 'Ricky') !== false || stripos($dataSend['namaPenerima'], 'Arindi') !== false)) ||
			(!empty($dataSend['idPenerima']) && $dataSend['idPenerima'] == 14) ||
			(!empty($dataSend['idPenerima1']) && $dataSend['idPenerima1'] == 14) ||
			(!empty($dataSend['idPenerima2']) && $dataSend['idPenerima2'] == 14)
		) {
			return true;
		}

		if (function_exists('get_instance') && !empty($dataSend['penerima'])) {
			$ci = &get_instance();
			if (isset($ci->db)) {
				$checkRicky = $ci->db->select('pengguna_id')
					->from('pengguna')
					->group_start()
						->where('pengguna_id', 14)
						->or_like('nama', 'Ricky Arindi', 'both')
					->group_end()
					->group_start()
						->where('no_hp', $localPenerima)
						->or_where('no_hp', $cleanPenerima)
						->or_where('nohp', $localPenerima)
						->or_where('nohp', $cleanPenerima)
					->group_end()
					->limit(1)
					->get()
					->row();

				if (!empty($checkRicky)) {
					return true;
				}
			}
		}
	}

	// 0.1 Aturan 24-Hour Messaging Window (Khusus Nomor Pribadi):
	// Pesan ke GRUP WhatsApp (@g.us / nama grup) bebas dikirim 24/7 tanpa batas.
	// Pesan ke NOMOR PRIBADI hanya diizinkan jika nomor tujuan ada chat masuk dalam 24 jam terakhir (sesi aktif).
	$rawPenerimaTarget = trim((string)($dataSend['penerima'] ?? ''));
	$isGroupTarget = (
		!empty($dataSend['is_group']) ||
		!empty($dataSend['group']) ||
		strpos($rawPenerimaTarget, '@g.us') !== false ||
		in_array($rawPenerimaTarget, [
			'MARKETING PT. VYM',
			'TEKNISI MEDIKAL PT. VYM',
			'Gudang PT. VYM',
			'Notifikasi tes',
			'Visilab',
			'VISILAB'
		]) ||
		in_array(urldecode($rawPenerimaTarget), [
			'MARKETING PT. VYM',
			'TEKNISI MEDIKAL PT. VYM',
			'Gudang PT. VYM',
			'Notifikasi tes',
			'Visilab',
			'VISILAB'
		])
	);

	if (!$isGroupTarget && empty($dataSend['bypass_24h'])) {
		if (function_exists('get_instance')) {
			$ci = &get_instance();
			if (!isset($ci->Md_whatsapp_session)) {
				$ci->load->model('Md_whatsapp_session');
			}
			if (isset($ci->Md_whatsapp_session)) {
				if (!$ci->Md_whatsapp_session->is_session_active($rawPenerimaTarget)) {
					// Abaikan pengiriman pesan pribadi karena sesi 24 jam tidak aktif
					log_message('debug', 'WhatsApp sendWa dibatalkan: Sesi 24 jam nomor ' . $rawPenerimaTarget . ' tidak aktif.');
					return false;
				}
			}
		}
	}

	// Pastikan link dalam pesan selalu mengarah ke domain publik yang bisa dibuka dari HP
	if (isset($dataSend['pesan'])) {
		$dataSend['pesan'] = preg_replace(
			'#https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/#i',
			'https://office.visiyosindo.id/',
			$dataSend['pesan']
		);

		// Pastikan footer resmi selalu ada di setiap pesan (hanya untuk notifikasi otomatis)
		if (empty($dataSend['raw_chat'])) {
			$pesanDecoded = urldecode($dataSend['pesan']);
			if (!preg_match('/_Sistem Office PT Visi Yosindo Medikal_/i', $pesanDecoded)) {
				if (strpos($dataSend['pesan'], '%0A') !== false || strpos($dataSend['pesan'], '%0a') !== false) {
					$dataSend['pesan'] .= '%0A_Sistem Office PT Visi Yosindo Medikal_';
				} else {
					$dataSend['pesan'] .= "\n_Sistem Office PT Visi Yosindo Medikal_";
				}
			}
		}
	}

	// Deduplikasi pengiriman pesan yang identik ke nomor yang sama (in-process + file-based lock 60 detik)
	// (Dilewati saat dieksekusi ulang oleh worker antrian karena sudah tervalidasi saat masuk antrian)
	if (empty($dataSend['_from_queue_worker'])) {
		static $sent_messages = [];
		$penerimaClean = preg_replace('/[^0-9]/', '', (string)$dataSend['penerima']);
		if (substr($penerimaClean, 0, 2) === '62') {
			$penerimaClean = '0' . substr($penerimaClean, 2);
		}
		$cleanMsg = preg_replace('/\s+/', ' ', trim(strip_tags(urldecode((string)($dataSend['pesan'] ?? '')))));
		$msgHash = md5($penerimaClean . '_' . $cleanMsg);
		if (isset($sent_messages[$msgHash])) {
			return true; // Lewati karena pesan yang sama persis sudah dikirim ke nomor ini dalam satu proses
		}
		$sent_messages[$msgHash] = true;

		$lockDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vym_wa_locks';
		if (!is_dir($lockDir)) {
			@mkdir($lockDir, 0777, true);
		}
		$lockFile = $lockDir . DIRECTORY_SEPARATOR . 'wa_' . $msgHash . '.lock';
		if (file_exists($lockFile) && (time() - filemtime($lockFile)) < 60) {
			return true; // Lewati karena pesan yang sama persis sudah dikirim dalam 60 detik terakhir
		}
		@file_put_contents($lockFile, (string)time());
	}

	// Sistem Antrian Sequential 1-per-1 (mencegah pesan terkirim serentak/bersamaan)
	if (empty($dataSend['_from_queue_worker']) && empty($dataSend['immediate'])) {
		$customDelay = (isset($dataSend['delay']) && is_numeric($dataSend['delay'])) ? (int)$dataSend['delay'] : null;
		$minStartTs  = (isset($dataSend['min_start_ts']) && is_numeric($dataSend['min_start_ts'])) ? (int)$dataSend['min_start_ts'] : 0;
		$slotInfo = acquireWaSequentialQueueSlot(false, $customDelay, $minStartTs);
		if (empty($slotInfo['send_now'])) {
			if (enqueueWaSequentialMessage($dataSend, false, (int)$slotInfo['slot_ts'])) {
				return true;
			}
			// Fallback jadwal ke API jika tabel DB belum tersedia
			$dataSend['schedule_ts'] = (int)$slotInfo['slot_ts'];
		}
	}

	// 1. Utamakan kirim via Whacenter Gateway (Device ID Databank: bbe8ce03e61d0c490e850bce5f3df56c)
	if (sendWaWhacenter($dataSend)) {
		return true;
	}

	// 2. Fallback ke Fonnte API jika Whacenter gagal
	if (sendWaFonnte($dataSend)) {
		return true;
	}

	// 3. Fallback ke Convia API jika keduanya gagal
	return sendWaConvia($dataSend);
}

/**
 * Direktori penyimpanan lock antrian WhatsApp
 */
if (!function_exists('getWaQueueLockDir')) {
	function getWaQueueLockDir()
	{
		$dir = (defined('APPPATH') && is_dir(APPPATH . 'cache') && is_writable(APPPATH . 'cache'))
			? rtrim(APPPATH . 'cache', '/\\') . DIRECTORY_SEPARATOR . 'vym_wa_locks'
			: sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vym_wa_locks';
		if (!is_dir($dir)) {
			@mkdir($dir, 0777, true);
		}
		return $dir;
	}
}

/**
 * Pastikan tabel antrian WhatsApp (tbl_wa_queue) tersedia di database
 */
if (!function_exists('ensureWaQueueTable')) {
	function ensureWaQueueTable()
	{
		static $ensured = false;
		if ($ensured) {
			return true;
		}
		if (!function_exists('get_instance')) {
			return false;
		}
		$CI =& get_instance();
		if (!isset($CI->db)) {
			return false;
		}
		@$CI->db->query("CREATE TABLE IF NOT EXISTS `tbl_wa_queue` (
			`id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			`is_group` TINYINT(1) NOT NULL DEFAULT 0,
			`penerima` VARCHAR(120) NOT NULL DEFAULT '',
			`payload_json` MEDIUMTEXT NOT NULL,
			`scheduled_at` INT(11) UNSIGNED NOT NULL DEFAULT 0,
			`status` VARCHAR(20) NOT NULL DEFAULT 'pending',
			`attempts` TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
			`created_at` DATETIME DEFAULT NULL,
			`sent_at` DATETIME DEFAULT NULL,
			PRIMARY KEY (`id`),
			KEY `idx_status_sched` (`status`, `scheduled_at`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
		@$CI->db->query("ALTER TABLE `tbl_wa_queue` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
		$ensured = true;
		return true;
	}
}

/**
 * Ambil slot waktu pengiriman berurutan (1 per 1, tidak pernah serentak).
 * - Jika antrian kosong, pesan pertama dikirim langsung (send_now = true) dan mengunci jeda untuk pesan berikutnya.
 * - Jika ada pesan yang baru saja dikirim atau sedang mengantri, pesan berikutnya diberi jadwal berurutan (send_now = false).
 */
if (!function_exists('acquireWaSequentialQueueSlot')) {
	function acquireWaSequentialQueueSlot($isGroup = false, $customMinDelay = null, $minStartTs = 0)
	{
		$now = time();
		$lockDir = getWaQueueLockDir();
		$queueFile = $lockDir . DIRECTORY_SEPARATOR . 'wa_global_sequential_queue.lock';
		$fp = @fopen($queueFile, 'c+');

		if ($isGroup) {
			$minGap = ($customMinDelay !== null && (int)$customMinDelay > 0) ? (int)$customMinDelay : 30;
			$randomGap = mt_rand($minGap, $minGap + 15); // 30 - 45 detik antar pesan grup
		} else {
			$minGap = ($customMinDelay !== null && (int)$customMinDelay > 0) ? (int)$customMinDelay : 15;
			$randomGap = mt_rand($minGap, $minGap + 10); // 15 - 25 detik antar pesan personal
		}

		$sendNow = true;
		$assignedSlot = $now;

		if ($fp && @flock($fp, LOCK_EX)) {
			rewind($fp);
			$content = trim((string)stream_get_contents($fp));
			$nextFreeSlot = is_numeric($content) ? (int)$content : 0;

			if ((int)$minStartTs > $now) {
				// Jika ada target waktu mulai minimum (misal: Jumat pukul 18:00 WIB), antrikan mulai waktu tersebut
				$sendNow = false;
				$assignedSlot = max($nextFreeSlot, (int)$minStartTs);
				$newNextFreeSlot = $assignedSlot + $randomGap;
			} elseif ($nextFreeSlot <= $now) {
				// Antrian sedang kosong: kirim pesan pertama sekarang, dan tahan pesan berikutnya sejauh $randomGap detik
				$sendNow = true;
				$assignedSlot = $now;
				$newNextFreeSlot = $now + $randomGap;
			} else {
				// Antrian sedang aktif: masukkan pesan ini ke slot berikutnya secara berurutan
				$sendNow = false;
				$assignedSlot = $nextFreeSlot;
				$newNextFreeSlot = $assignedSlot + $randomGap;
			}

			ftruncate($fp, 0);
			rewind($fp);
			fwrite($fp, (string)$newNextFreeSlot);
			fflush($fp);
			@flock($fp, LOCK_UN);
			fclose($fp);
		} else {
			if ($fp) {
				fclose($fp);
			}
			if ((int)$minStartTs > $now) {
				$sendNow = false;
				$assignedSlot = (int)$minStartTs;
			}
		}

		return [
			'send_now' => $sendNow,
			'slot_ts'  => $assignedSlot,
			'wait_sec' => max(0, $assignedSlot - $now)
		];
	}
}

/**
 * Masukkan pesan WA ke dalam tabel antrian (tbl_wa_queue) dan aktifkan background worker
 */
if (!function_exists('enqueueWaSequentialMessage')) {
	function enqueueWaSequentialMessage($dataSend, $isGroup = false, $slotTs = 0)
	{
		if (!ensureWaQueueTable()) {
			return false;
		}
		$CI =& get_instance();
		if (!isset($CI->db)) {
			return false;
		}

		$scheduledAt = ($slotTs > time()) ? (int)$slotTs : (time() + 15);
		$payload = $dataSend;
		unset($payload['_from_queue_worker']);

		@$CI->db->query("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");
		$ok = @$CI->db->insert('tbl_wa_queue', [
			'is_group'     => $isGroup ? 1 : 0,
			'penerima'     => substr(trim((string)($dataSend['penerima'] ?? '')), 0, 120),
			'payload_json' => json_encode($payload),
			'scheduled_at' => $scheduledAt,
			'status'       => 'pending',
			'attempts'     => 0,
			'created_at'   => date('Y-m-d H:i:s')
		]);

		if ($ok) {
			registerWaQueueShutdownRunner();
			triggerWaQueueWorkerAsync();
			return true;
		}

		return false;
	}
}

/**
 * Daftarkan runner antrian pada saat PHP selesai mengirim response ke browser/client
 * sehingga user/browser tidak perlu menunggu loading, namun antrian tetap diproses 1-per-1 di background.
 */
if (!function_exists('registerWaQueueShutdownRunner')) {
	function registerWaQueueShutdownRunner()
	{
		static $registered = false;
		if ($registered) {
			return;
		}
		$registered = true;

		register_shutdown_function(function () {
			@ignore_user_abort(true);
			@set_time_limit(0);

			if (function_exists('fastcgi_finish_request')) {
				@fastcgi_finish_request();
			} else {
				if (ob_get_level() > 0) {
					@ob_end_flush();
				}
				@flush();
			}

			processWaQueueWorker(900);
		});
	}
}

/**
 * Trigger worker antrian via non-blocking loopback HTTP (cadangan jika proses utama berhenti)
 */
if (!function_exists('triggerWaQueueWorkerAsync')) {
	function triggerWaQueueWorkerAsync()
	{
		static $triggeredInRequest = false;
		if ($triggeredInRequest) {
			return;
		}

		// Cek apakah worker sudah aktif memegang lock
		$lockDir = getWaQueueLockDir();
		$workerLockFile = $lockDir . DIRECTORY_SEPARATOR . 'wa_queue_worker_active.lock';
		$fp = @fopen($workerLockFile, 'c+');
		if ($fp) {
			if (!@flock($fp, LOCK_EX | LOCK_NB)) {
				// Worker sedang berjalan aktif di proses lain
				fclose($fp);
				$triggeredInRequest = true;
				return;
			}
			@flock($fp, LOCK_UN);
			fclose($fp);
		}

		$triggeredInRequest = true;
		$workerUrl = function_exists('base_url') ? base_url('reminder_wa/process_queue') : 'https://office.visiyosindo.id/reminder_wa/process_queue';
		$parts = @parse_url($workerUrl);
		if (!$parts || empty($parts['host'])) {
			return;
		}

		$scheme = isset($parts['scheme']) && $parts['scheme'] === 'https' ? 'ssl://' : '';
		$port   = isset($parts['port']) ? (int)$parts['port'] : ($scheme === 'ssl://' ? 443 : 80);
		$path   = (isset($parts['path']) ? $parts['path'] : '/reminder_wa/process_queue') . (isset($parts['query']) ? '?' . $parts['query'] : '');

		$sock = @fsockopen($scheme . $parts['host'], $port, $errno, $errstr, 1.5);
		if ($sock) {
			stream_set_blocking($sock, false);
			$req = "GET " . $path . " HTTP/1.1\r\n";
			$req .= "Host: " . $parts['host'] . "\r\n";
			$req .= "User-Agent: VYM-WA-Queue-Trigger/1.0\r\n";
			$req .= "Connection: Close\r\n\r\n";
			@fwrite($sock, $req);
			@fclose($sock);
		}
	}
}

/**
 * Proses 1 item tertua dari antrian tbl_wa_queue secara aman (atomic lock)
 * Digunakan oleh AJAX Queue Runner maupun Background Worker agar 100% jalan di LiteSpeed/cPanel.
 */
if (!function_exists('processOneWaQueueItem')) {
	function processOneWaQueueItem($ignoreScheduleTime = false)
	{
		if (!ensureWaQueueTable()) {
			return ['processed' => 0, 'remaining' => 0, 'item' => null];
		}
		$CI =& get_instance();
		if (!isset($CI->db)) {
			return ['processed' => 0, 'remaining' => 0, 'item' => null];
		}

		$lockDir = getWaQueueLockDir();
		$workerLockFile = $lockDir . DIRECTORY_SEPARATOR . 'wa_queue_worker_active.lock';
		$fp = @fopen($workerLockFile, 'c+');
		if (!$fp || !@flock($fp, LOCK_EX | LOCK_NB)) {
			if ($fp) {
				fclose($fp);
			}
			$rem = (int)($CI->db->query("SELECT COUNT(*) AS cnt FROM `tbl_wa_queue` WHERE `status` = 'pending'")->row()->cnt ?? 0);
			return ['processed' => 0, 'remaining' => $rem, 'item' => null, 'busy' => true];
		}

		$processed = 0;
		$itemInfo = null;

		try {
			// Kembalikan pesan yang macet di status 'processing' lebih dari 2 menit ke 'pending'
			@$CI->db->query("UPDATE `tbl_wa_queue` SET `status` = 'pending' WHERE `status` = 'processing' AND `created_at` < DATE_SUB(NOW(), INTERVAL 2 MINUTE)");
			// Batalkan baris yang nomor penerimanya tidak valid (misal '-')
			@$CI->db->query("UPDATE `tbl_wa_queue` SET `status` = 'failed', `sent_at` = NOW() WHERE `status` = 'pending' AND (`penerima` = '' OR `penerima` = '-' OR CHAR_LENGTH(`penerima`) < 7)");

			@$CI->db->query("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");
			$row = @$CI->db->query("SELECT * FROM `tbl_wa_queue` WHERE `status` = 'pending' ORDER BY `scheduled_at` ASC, `id` ASC LIMIT 1")->row();
			if ($row) {
				$now = time();
				$waitSec = (int)$row->scheduled_at - $now;
				if (!$ignoreScheduleTime && $waitSec > 0 && $waitSec <= 8) {
					sleep($waitSec);
				}

				@$CI->db->where('id', (int)$row->id)->where('status', 'pending')->update('tbl_wa_queue', [
					'status'   => 'processing',
					'attempts' => (int)$row->attempts + 1
				]);

				if ($CI->db->affected_rows() > 0) {
					$payload = @json_decode($row->payload_json, true);
					$cleanTarget = isset($payload['penerima']) ? preg_replace('/[^0-9]/', '', (string)$payload['penerima']) : '';
					if (!is_array($payload) || empty($payload['penerima']) || ((int)$row->is_group === 0 && strlen($cleanTarget) < 9)) {
						@$CI->db->where('id', (int)$row->id)->update('tbl_wa_queue', [
							'status'  => 'failed',
							'sent_at' => date('Y-m-d H:i:s')
						]);
					} else {
						$payload['_from_queue_worker'] = true;
						$payload['immediate'] = true;
						unset($payload['schedule_ts']);

						$ok = ((int)$row->is_group === 1) ? sendWaGroup($payload) : sendWa($payload);

						@$CI->db->where('id', (int)$row->id)->update('tbl_wa_queue', [
							'status'  => $ok ? 'sent' : 'failed',
							'sent_at' => date('Y-m-d H:i:s')
						]);

						// Sinkronkan juga slot lock global agar kiriman berikutnya tetap berjarak aman
						$queueFile = $lockDir . DIRECTORY_SEPARATOR . 'wa_global_sequential_queue.lock';
						@file_put_contents($queueFile, (string)(time() + 6));

						$processed = 1;
						$itemInfo = [
							'id'       => (int)$row->id,
							'penerima' => $row->penerima,
							'status'   => $ok ? 'sent' : 'failed'
						];
					}
				}
			}
		} catch (\Throwable $e) {
		}

		$rem = (int)($CI->db->query("SELECT COUNT(*) AS cnt FROM `tbl_wa_queue` WHERE `status` = 'pending'")->row()->cnt ?? 0);

		@flock($fp, LOCK_UN);
		@fclose($fp);

		return [
			'processed' => $processed,
			'remaining' => $rem,
			'item'      => $itemInfo
		];
	}
}

/**
 * Worker Pemroses Antrian WhatsApp (Single-Instance Mutex Lock)
 * Mengirim pesan dari tbl_wa_queue satu per satu sesuai jadwal (tidak pernah serentak).
 */
if (!function_exists('processWaQueueWorker')) {
	function processWaQueueWorker($maxRunSeconds = 900)
	{
		if (!ensureWaQueueTable()) {
			return 0;
		}
		$startTime = time();
		$processedCount = 0;

		while ((time() - $startTime) < $maxRunSeconds) {
			$step = processOneWaQueueItem(true);
			if (!empty($step['busy'])) {
				break;
			}
			$processedCount += (int)($step['processed'] ?? 0);
			if ((int)($step['remaining'] ?? 0) <= 0) {
				break;
			}
			sleep(5);
		}

		return $processedCount;
	}
}

/**
 * Kirim pesan via Whacenter Gateway
 */
function sendWaWhacenter($dataSend)
{
	$deviceId = !empty($dataSend['devId']) ? $dataSend['devId'] : hostWa('3');
	if (empty($deviceId)) {
		$deviceId = 'bbe8ce03e61d0c490e850bce5f3df56c';
	}

	$penerima = preg_replace('/[^0-9]/', '', (string)$dataSend['penerima']);
	if (substr($penerima, 0, 2) == '08') {
		$penerima = '62' . substr($penerima, 1);
	}

	if (empty($penerima)) {
		return false;
	}

	$pesanText = urldecode($dataSend['pesan']);
	if (empty($dataSend['raw_chat'])) {
		if (!preg_match('/_Sistem Office PT Visi Yosindo Medikal_/i', $pesanText)) {
			$pesanText = rtrim($pesanText) . "\n_Sistem Office PT Visi Yosindo Medikal_";
		}
	}

	$url = "https://app.whacenter.com/api/send";
	$postData = [
		'device_id' => $deviceId,
		'number'    => $penerima,
		'message'   => $pesanText
	];
	if (!empty($dataSend['file'])) {
		$postData['file'] = $dataSend['file'];
	}
	if (!empty($dataSend['schedule_ts']) && (int)$dataSend['schedule_ts'] > time()) {
		$postData['schedule'] = date('Y-m-d H:i:s', (int)$dataSend['schedule_ts']);
	}

	if (function_exists('curl_init')) {
		$curl = curl_init();
		curl_setopt_array($curl, [
			CURLOPT_URL            => $url,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => $postData,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT        => 10,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_SSL_VERIFYHOST => false,
			CURLOPT_FOLLOWLOCATION => true
		]);
		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
		curl_close($curl);

		if ($response && ($httpCode == 200 || $httpCode == 201)) {
			return true;
		}
	}

	$getUrl = "https://app.whacenter.com/api/send?device_id=" . urlencode($deviceId) . "&number=" . urlencode($penerima) . "&message=" . urlencode($pesanText);
	if (!empty($postData['schedule'])) {
		$getUrl .= "&schedule=" . urlencode($postData['schedule']);
	}
	$ctx = stream_context_create([
		'http' => [
			'timeout' => 8,
			'header'  => "User-Agent: VYM-System/1.0\r\n"
		],
		'ssl' => [
			'verify_peer'      => false,
			'verify_peer_name' => false
		]
	]);
	@file_get_contents($getUrl, false, $ctx);

	return true;
}

/**
 * Cerminkan notifikasi grup WhatsApp ke grup Internal Chat Office yang sesuai.
 * Dijalankan sekali saat sendWaGroup dipanggil (bukan saat queue worker mengirim ulang).
 */
if (!function_exists('mirrorWaGroupToInternalChat')) {
	function mirrorWaGroupToInternalChat($dataSend)
	{
		if (!is_array($dataSend) || !function_exists('get_instance')) {
			return false;
		}
		if (!empty($dataSend['_from_queue_worker']) || !empty($dataSend['skip_internal_chat']) || !empty($dataSend['raw_chat'])) {
			return false;
		}
		$target = trim((string)($dataSend['penerima'] ?? ''));
		$pesan  = (string)($dataSend['pesan'] ?? '');
		if ($target === '' || trim($pesan) === '') {
			return false;
		}
		try {
			$CI =& get_instance();
			if (!$CI || !isset($CI->db)) {
				return false;
			}
			if (!isset($CI->md_internal_chat)) {
				$CI->load->model('md_internal_chat');
			}
			if (isset($CI->md_internal_chat) && method_exists($CI->md_internal_chat, 'mirrorWaGroupNotification')) {
				return (bool) $CI->md_internal_chat->mirrorWaGroupNotification($target, $pesan);
			}
		} catch (Throwable $e) {
			log_message('error', '[MIRROR_WA_GROUP_CHAT] ' . $e->getMessage());
		}
		return false;
	}
}

/**
 * Fungsi Utama Kirim WA Group (Fonnte API -> Fallback ke Whacenter)
 */
function sendWaGroup($dataSend)
{
	// Kecualikan karyawan Amitisari & Muammar dari seluruh notifikasi WA
	if (isWaExcludedPayload($dataSend, true)) {
		return true;
	}

	if (isset($dataSend['pesan'])) {
		$dataSend['pesan'] = preg_replace(
			'#https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/#i',
			'https://office.visiyosindo.id/',
			$dataSend['pesan']
		);

		// Pastikan footer resmi selalu ada di setiap pesan group
		$pesanDecoded = urldecode($dataSend['pesan']);
		if (!preg_match('/_Sistem Office PT Visi Yosindo Medikal_/i', $pesanDecoded)) {
			if (strpos($dataSend['pesan'], '%0A') !== false || strpos($dataSend['pesan'], '%0a') !== false) {
				$dataSend['pesan'] .= '%0A_Sistem Office PT Visi Yosindo Medikal_';
			} else {
				$dataSend['pesan'] .= "\n_Sistem Office PT Visi Yosindo Medikal_";
			}
		}
	}

	// Deduplikasi pengiriman pesan group yang identik (in-process + file-based lock 60 detik)
	if (empty($dataSend['_from_queue_worker'])) {
		static $sent_group_messages = [];
		$groupTarget = trim((string)($dataSend['penerima'] ?? ''));
		$cleanGroupMsg = preg_replace('/\s+/', ' ', trim(strip_tags(urldecode((string)($dataSend['pesan'] ?? '')))));
		$msgGroupHash = md5($groupTarget . '_' . $cleanGroupMsg);

		if (isset($sent_group_messages[$msgGroupHash])) {
			return true;
		}
		$sent_group_messages[$msgGroupHash] = true;

		$lockDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vym_wa_locks';
		if (!is_dir($lockDir)) {
			@mkdir($lockDir, 0777, true);
		}
		$lockFile = $lockDir . DIRECTORY_SEPARATOR . 'wa_group_' . $msgGroupHash . '.lock';
		if (file_exists($lockFile) && (time() - filemtime($lockFile)) < 60) {
			return true;
		}
		@file_put_contents($lockFile, (string)time());

		// Cerminkan notifikasi grup WA ke grup Internal Chat Office segera (1x saja, tidak diulang oleh queue worker)
		mirrorWaGroupToInternalChat($dataSend);
	}

	// Sistem Antrian Sequential 1-per-1 untuk Group (mencegah pesan terkirim serentak)
	if (empty($dataSend['_from_queue_worker']) && empty($dataSend['immediate'])) {
		$customDelay = (isset($dataSend['delay']) && is_numeric($dataSend['delay'])) ? (int)$dataSend['delay'] : null;
		$slotInfo = acquireWaSequentialQueueSlot(true, $customDelay);
		if (empty($slotInfo['send_now'])) {
			if (enqueueWaSequentialMessage($dataSend, true, (int)$slotInfo['slot_ts'])) {
				return true;
			}
			$dataSend['schedule_ts'] = (int)$slotInfo['slot_ts'];
		}
	}

	// 1. Utamakan kirim via Whacenter Group Gateway (Device ID Databank: bbe8ce03e61d0c490e850bce5f3df56c)
	if (sendWaWhacenterGroup($dataSend)) {
		return true;
	}

	// 2. Fallback Fonnte API Group jika Whacenter gagal
	if (sendWaFonnteGroup($dataSend)) {
		return true;
	}

	// 3. Fallback Convia Group
	return sendWaConviaGroup($dataSend);
}

/**
 * Kirim pesan group via Whacenter Gateway
 */
function sendWaWhacenterGroup($dataSend)
{
	if (empty($dataSend['penerima'])) {
		return false;
	}

	$deviceId = !empty($dataSend['devId']) ? $dataSend['devId'] : hostWa('3');
	if (empty($deviceId)) {
		$deviceId = 'bbe8ce03e61d0c490e850bce5f3df56c';
	}

	$targetGroup = trim(urldecode((string)($dataSend['penerima'] ?? '')));
	$group_mappings_to_name = [
		'6281261457547-1569293240@g.us' => 'MARKETING PT. VYM',
		'6281261457547-1578895457@g.us' => 'TEKNISI MEDIKAL PT. VYM',
		'6281261457547-1572316215@g.us' => 'Gudang PT. VYM',
		'120363429248456823@g.us'        => 'Notifikasi tes'
	];
	$groupParam = isset($group_mappings_to_name[$targetGroup]) ? $group_mappings_to_name[$targetGroup] : $targetGroup;

	$pesanText = urldecode($dataSend['pesan']);
	if (empty($dataSend['raw_chat'])) {
		if (!preg_match('/_Sistem Office PT Visi Yosindo Medikal_/i', $pesanText)) {
			$pesanText = rtrim($pesanText) . "\n_Sistem Office PT Visi Yosindo Medikal_";
		}
	}

	$url = "https://app.whacenter.com/api/sendGroup";
	$postData = [
		'device_id' => $deviceId,
		'group'     => $groupParam,
		'message'   => $pesanText
	];
	if (!empty($dataSend['file'])) {
		$postData['file'] = $dataSend['file'];
	}
	if (!empty($dataSend['schedule_ts']) && (int)$dataSend['schedule_ts'] > time()) {
		$postData['schedule'] = date('Y-m-d H:i:s', (int)$dataSend['schedule_ts']);
	}

	if (function_exists('curl_init')) {
		$curl = curl_init();
		curl_setopt_array($curl, [
			CURLOPT_URL            => $url,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => $postData,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT        => 10,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_SSL_VERIFYHOST => false,
			CURLOPT_FOLLOWLOCATION => true
		]);
		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
		curl_close($curl);

		if ($response && ($httpCode == 200 || $httpCode == 201)) {
			return true;
		}

		if ($groupParam !== $targetGroup) {
			$postData['group'] = $targetGroup;
			$curl = curl_init();
			curl_setopt_array($curl, [
				CURLOPT_URL            => $url,
				CURLOPT_POST           => true,
				CURLOPT_POSTFIELDS     => $postData,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_TIMEOUT        => 10,
				CURLOPT_CONNECTTIMEOUT => 5,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_SSL_VERIFYHOST => false,
				CURLOPT_FOLLOWLOCATION => true
			]);
			$response = curl_exec($curl);
			$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
			curl_close($curl);

			if ($response && ($httpCode == 200 || $httpCode == 201)) {
				return true;
			}
		}
	}

	$getUrl = "https://app.whacenter.com/api/sendGroup?device_id=" . urlencode($deviceId) . "&group=" . urlencode($groupParam) . "&message=" . urlencode($pesanText);
	$ctx = stream_context_create([
		'http' => [
			'timeout' => 8,
			'header'  => "User-Agent: VYM-System/1.0\r\n"
		],
		'ssl' => [
			'verify_peer'      => false,
			'verify_peer_name' => false
		]
	]);
	@file_get_contents($getUrl, false, $ctx);

	return true;
}

//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
// Notifikasi Training Teknisi
//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
function waTrainingTeknisiOpen($data)
{
	$dataWa['devId']    = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan']    = '*Notifikasi Training Teknisi*' .
		'%0A%0ADear ' . $data['namaPenerima'] . ',' .
		'%0A%0AAnda telah ditugaskan untuk mengikuti Training Teknisi dengan detail sebagai berikut:' .
		'%0AKode Training : ' . $data['kodeTraining'] .
		'%0ARekanan       : ' . $data['rekanan'] .
		'%0ACP Customer   : ' . $data['contactPerson'] .
		'%0ASubjek        : ' . $data['subject'] .
		'%0AKategori      : ' . $data['kategori'] .
		'%0APrioritas     : ' . $data['prioritas'] .
		'%0AWaktu         : ' . $data['waktu'] .
		'%0A%0ASegera periksa detail training Anda di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waTrainingTeknisiUpdate($data)
{
	$dataWa['devId']    = hostWa('2');
	$dataWa['penerima'] = $data['noPenerima'];
	$dataWa['pesan']    = '*Notifikasi Update Training Teknisi*' .
		'%0A%0ADear Karyawan / Teknisi,' .
		'%0A%0ATerdapat update baru untuk Training Teknisi Anda:' .
		'%0AKode Training : ' . $data['kodeTraining'] .
		'%0ASubjek        : ' . $data['subject'] .
		'%0AUpdate Baru    : ' . $data['update'] .
		'%0A%0ASegera periksa detail update training Anda di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWa($dataWa);
	return true;
}

function waTrainingTeknisiOpenGroup($data)
{
	$dataWa['devId']    = hostWa('2');
	$dataWa['penerima'] = $data['groupPenerima'];
	$dataWa['pesan']    = '*Notifikasi Training Teknisi (Group)*' .
		'%0A%0ATelah dibuat penugasan Training Teknisi baru dengan detail sebagai berikut:' .
		'%0AKode Training : ' . $data['kodeTraining'] .
		'%0ATeknisi       : ' . $data['namaTeknisi'] .
		'%0ARekanan       : ' . $data['rekanan'] .
		'%0ACP Customer   : ' . $data['contactPerson'] .
		'%0ASubjek        : ' . $data['subject'] .
		'%0AKategori      : ' . $data['kategori'] .
		'%0APrioritas     : ' . $data['prioritas'] .
		'%0AWaktu         : ' . $data['waktu'] .
		'%0A%0ASegera periksa detail training di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}

function waTrainingTeknisiUpdateGroup($data)
{
	$dataWa['devId']    = hostWa('2');
	$dataWa['penerima'] = $data['groupPenerima'];
	$dataWa['pesan']    = '*Notifikasi Update Training Teknisi (Group)*' .
		'%0A%0ATerdapat update progres baru untuk Training Teknisi:' .
		'%0AKode Training : ' . $data['kodeTraining'] .
		'%0ASubjek        : ' . $data['subject'] .
		'%0AUpdate Oleh    : ' . $data['namaPengaju'] .
		'%0AUpdate Baru    : ' . $data['update'] .
		'%0A%0ASegera periksa detail update training di https://office.visiyosindo.id' .
		'%0A%0ATerima Kasih';
	sendWaGroup($dataWa);
	return true;
}

//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
// Notifikasi Pengajuan (Fonnte API Compatible) ------------------------------------------------------------------------------------------------------------------------
//----------------------------------------------------------------------------------------------------------------------------------------------------------------------
if (!function_exists('waPengajuanBaru')) {
	function waPengajuanBaru($data)
	{
		$kodeSurat = !empty($data['kodeSurat']) ? $data['kodeSurat'] : (!empty($data['kode']) ? $data['kode'] : '-');
		$dataWa['penerima']      = $data['noPenerima'];
		if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
		if (!empty($data['linkDetail'])) $dataWa['inbox_link'] = $data['linkDetail'];
		$dataWa['template_name'] = 'notifikasi_pengajuan';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaApprover'],
			$data['jenisPengajuan'],
			$data['namaPemohon'],
			$kodeSurat,
			$data['linkDetail']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaApprover'] . "*! ✨ Ada pengajuan *" . $data['jenisPengajuan'] . "* baru dari *" . $data['namaPemohon'] . "* (Kode: " . $kodeSurat . ") nih." .
			"%0A%0AYuk bantu periksa dan berikan persetujuanmu melalui tautan berikut:" .
			"%0A🔗 " . $data['linkDetail'] .
			"%0A%0ASemangat beraktivitas dan semoga harimu menyenangkan! 🚀" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";

		return sendWa($dataWa);
	}
}

if (!function_exists('waPengajuanApproved')) {
	function waPengajuanApproved($data)
	{
		// WA dinonaktifkan untuk menghemat kuota chat, tetap kirim ke Inbox Office (gratis)
		if (function_exists('mirrorWaToOfficeInbox')) {
			$kodeSurat = !empty($data['kodeSurat']) ? $data['kodeSurat'] : (!empty($data['kode']) ? $data['kode'] : '');
			$jenis = !empty($data['jenisPengajuan']) ? $data['jenisPengajuan'] : 'Pengajuan';
			mirrorWaToOfficeInbox([
				'idPenerima'  => !empty($data['idPenerima']) ? (int)$data['idPenerima'] : 0,
				'penerima'    => !empty($data['noPenerima']) ? $data['noPenerima'] : '',
				'inbox_link'  => !empty($data['linkDetail']) ? $data['linkDetail'] : 'dashboard',
				'inbox_title' => 'Pengajuan ' . $jenis . ($kodeSurat ? ' (' . $kodeSurat . ')' : '') . ' telah DISETUJUI',
				'pesan'       => 'Dear ' . (string)($data['namaPemohon'] ?? '') . ', ' . $jenis . ' ' . $kodeSurat . ' telah disetujui.'
			]);
		}
		return TRUE;
	}
}

if (!function_exists('waPengajuanRejected')) {
	function waPengajuanRejected($data)
	{
		$kodeSurat = !empty($data['kodeSurat']) ? $data['kodeSurat'] : (!empty($data['kode']) ? $data['kode'] : '-');
		$dataWa['penerima']      = $data['noPenerima'];
		if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
		if (!empty($data['linkDetail'])) $dataWa['inbox_link'] = $data['linkDetail'];
		$dataWa['template_name'] = 'notifikasi_hasil_approval_v1';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaPemohon'],
			$data['jenisPengajuan'],
			$kodeSurat,
			'DITOLAK',
			$data['namaApprover'],
			$data['linkDetail']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaPemohon'] . "*! Kabar terbaru nih, pengajuan *" . $data['jenisPengajuan'] . "* kamu (Kode: " . $kodeSurat . ") telah *DITOLAK* oleh *" . $data['namaApprover'] . "*." .
			"%0A%0AKamu bisa cek detail lengkapnya melalui tautan berikut ya:" .
			"%0A🔗 " . $data['linkDetail'] .
			"%0A%0ATerima kasih dan tetap semangat selalu! 😊" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";

		return sendWa($dataWa);
	}
}

// ==============================================================================
// TEMPLATE NOTIFIKASI WA - MODUL KEPEGAWAIAN & HRD (via Convia)
// Semua fungsi menggunakan sendWa() → otomatis kirim via Convia API
// ==============================================================================

// ------------------------------------------------------------------------------
// 1. SLIP GAJI
// Trigger  : Tutup buku bulanan / kirim satuan oleh HRD
// Penerima : Karyawan (personal)
// ------------------------------------------------------------------------------
if (!function_exists('waSlipGajiBaru')) {
	function waSlipGajiBaru($data)
	{
		// Notifikasi slip gaji dinonaktifkan
		return true;

		// $data: noPenerima, namaKaryawan, periodeBulan, linkSlip
		$dataWa['penerima']      = $data['noPenerima'];
		$dataWa['template_name'] = 'notifikasi_slip_gaji';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaKaryawan'],
			$data['periodeBulan'],
			$data['linkSlip']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaKaryawan'] . "*! 🥳 Payday is here! Slip gaji kamu untuk periode *" . $data['periodeBulan'] . "* sudah siap diunduh nih." .
			"%0A%0AYuk cek dan unduh slip gaji kamu melalui tautan berikut:" .
			"%0A🔗 " . $data['linkSlip'] .
			"%0A%0ATerima kasih banyak atas kerja keras dan dedikasimu yang luar biasa! Tetap semangat! 💪✨" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

// ------------------------------------------------------------------------------
// 2. CUTI TAHUNAN
// ------------------------------------------------------------------------------
if (!function_exists('waCutiPengajuan')) {
	function waCutiPengajuan($data)
	{
		// $data: noPenerima, namaApprover, namaPengaju, kodeSurat, tglMulai, tglAkhir, totalHari, alasan, linkApproval
		$dataWa['penerima']      = $data['noPenerima'];
		if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
		if (!empty($data['linkApproval'])) $dataWa['inbox_link'] = $data['linkApproval'];
		$dataWa['template_name'] = 'notifikasi_pengajuan';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaApprover'],
			'Cuti Tahunan',
			$data['namaPengaju'],
			$data['kodeSurat'],
			$data['linkApproval']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaApprover'] . "*! ✨ Ada pengajuan *Cuti Tahunan* baru dari *" . $data['namaPengaju'] . "* (Kode: " . $data['kodeSurat'] . ") nih." .
			"%0A%0AYuk bantu periksa dan berikan persetujuanmu melalui tautan berikut:" .
			"%0A🔗 " . $data['linkApproval'] .
			"%0A%0ASemangat beraktivitas dan semoga harimu menyenangkan! 🚀" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

if (!function_exists('waCutiDisetujui')) {
	function waCutiDisetujui($data)
	{
		// Dinonaktifkan untuk menghemat kuota chat jika di-ACC semua
		return TRUE;
	}
}

if (!function_exists('waCutiDitolak')) {
	function waCutiDitolak($data)
	{
		// $data: noPenerima, namaKaryawan, kodeSurat, tglMulai, tglAkhir, namaApprover, alasan, linkDetail
		$dataWa['penerima']      = $data['noPenerima'];
		$dataWa['template_name'] = 'notifikasi_hasil_approval_v1';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaKaryawan'],
			'Cuti Tahunan',
			$data['kodeSurat'],
			'DITOLAK',
			$data['namaApprover'],
			$data['linkDetail']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaKaryawan'] . "*! Kabar terbaru nih, pengajuan *Cuti Tahunan* kamu (Kode: " . $data['kodeSurat'] . ") telah *DITOLAK* oleh *" . $data['namaApprover'] . "*." .
			"%0A%0AKamu bisa cek detail lengkapnya melalui tautan berikut ya:" .
			"%0A🔗 " . $data['linkDetail'] .
			"%0A%0ATerima kasih dan tetap semangat selalu! 😊" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

// ------------------------------------------------------------------------------
// 3. IZIN PADA JAM KERJA (SIJK)
// ------------------------------------------------------------------------------
if (!function_exists('waIzinJamKerjaPengajuan')) {
	function waIzinJamKerjaPengajuan($data)
	{
		// $data: noPenerima, namaApprover, namaPengaju, kodeSurat, tglIzin, jamMulai, jamSelesai, keperluan, linkApproval
		$dataWa['penerima']      = $data['noPenerima'];
		if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
		if (!empty($data['linkApproval'])) $dataWa['inbox_link'] = $data['linkApproval'];
		$dataWa['template_name'] = 'notifikasi_pengajuan';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaApprover'],
			'Izin Pada Jam Kerja',
			$data['namaPengaju'],
			$data['kodeSurat'],
			$data['linkApproval']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaApprover'] . "*! ✨ Ada pengajuan *Izin Pada Jam Kerja* baru dari *" . $data['namaPengaju'] . "* (Kode: " . $data['kodeSurat'] . ") nih." .
			"%0A%0AYuk bantu periksa dan berikan persetujuanmu melalui tautan berikut:" .
			"%0A🔗 " . $data['linkApproval'] .
			"%0A%0ASemangat beraktivitas dan semoga harimu menyenangkan! 🚀" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

if (!function_exists('waIzinJamKerjaHasil')) {
	function waIzinJamKerjaHasil($data)
	{
		// Dinonaktifkan jika disetujui demi menghemat kuota chat
		if (isset($data['status']) && $data['status'] === 'DISETUJUI') {
			return TRUE;
		}

		// $data: noPenerima, namaKaryawan, kodeSurat, status (DISETUJUI/DITOLAK), namaApprover, alasan, linkDetail
		$statusText = ($data['status'] === 'DISETUJUI') ? 'DISETUJUI' : 'DITOLAK';
		$dataWa['penerima']      = $data['noPenerima'];
		$dataWa['template_name'] = 'notifikasi_hasil_approval_v1';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaKaryawan'],
			'Izin Pada Jam Kerja',
			$data['kodeSurat'],
			$statusText,
			$data['namaApprover'],
			$data['linkDetail']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaKaryawan'] . "*! 🎉 Kabar terbaru nih, pengajuan *Izin Pada Jam Kerja* kamu (Kode: " . $data['kodeSurat'] . ") telah *" . $statusText . "* oleh *" . $data['namaApprover'] . "*." .
			"%0A%0AKamu bisa cek detail lengkapnya melalui tautan berikut ya:" .
			"%0A🔗 " . $data['linkDetail'] .
			"%0A%0ATerima kasih dan tetap semangat selalu! 😊" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

// ------------------------------------------------------------------------------
// 4. IZIN MENINGGALKAN PEKERJAAN (SIMP)
// ------------------------------------------------------------------------------
if (!function_exists('waIzinMeninggalkanPengajuan')) {
	function waIzinMeninggalkanPengajuan($data)
	{
		// $data: noPenerima, namaApprover, namaPengaju, kodeSurat, tglMulai, tglAkhir, totalHari, alasan, linkApproval
		$dataWa['penerima']      = $data['noPenerima'];
		if (!empty($data['idPenerima'])) $dataWa['idPenerima'] = (int)$data['idPenerima'];
		if (!empty($data['linkApproval'])) $dataWa['inbox_link'] = $data['linkApproval'];
		$dataWa['template_name'] = 'notifikasi_pengajuan';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaApprover'],
			'Izin Meninggalkan Pekerjaan',
			$data['namaPengaju'],
			$data['kodeSurat'],
			$data['linkApproval']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaApprover'] . "*! ✨ Ada pengajuan *Izin Meninggalkan Pekerjaan* baru dari *" . $data['namaPengaju'] . "* (Kode: " . $data['kodeSurat'] . ") nih." .
			"%0A%0AYuk bantu periksa dan berikan persetujuanmu melalui tautan berikut:" .
			"%0A🔗 " . $data['linkApproval'] .
			"%0A%0ASemangat beraktivitas dan semoga harimu menyenangkan! 🚀" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

if (!function_exists('waIzinMeninggalkanHasil')) {
	function waIzinMeninggalkanHasil($data)
	{
		// Dinonaktifkan jika disetujui demi menghemat kuota chat
		if (isset($data['status']) && $data['status'] === 'DISETUJUI') {
			return TRUE;
		}

		// $data: noPenerima, namaKaryawan, kodeSurat, status, namaApprover, alasan, linkDetail
		$statusText = ($data['status'] === 'DISETUJUI') ? 'DISETUJUI' : 'DITOLAK';
		$dataWa['penerima']      = $data['noPenerima'];
		$dataWa['template_name'] = 'notifikasi_hasil_approval_v1';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaKaryawan'],
			'Izin Meninggalkan Pekerjaan',
			$data['kodeSurat'],
			$statusText,
			$data['namaApprover'],
			$data['linkDetail']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaKaryawan'] . "*! 🎉 Kabar terbaru nih, pengajuan *Izin Meninggalkan Pekerjaan* kamu (Kode: " . $data['kodeSurat'] . ") telah *" . $statusText . "* oleh *" . $data['namaApprover'] . "*." .
			"%0A%0AKamu bisa cek detail lengkapnya melalui tautan berikut ya:" .
			"%0A🔗 " . $data['linkDetail'] .
			"%0A%0ATerima kasih dan tetap semangat selalu! 😊" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

// ------------------------------------------------------------------------------
// 5. WFA (WORK FROM ANYWHERE)
// ------------------------------------------------------------------------------
if (!function_exists('waWfaPengajuan')) {
	function waWfaPengajuan($data)
	{
		// $data: noPenerima, namaApprover, namaPengaju, tglWfa, lokasiWfa, alasan, linkApproval
		$kodeSurat = !empty($data['kodeSurat']) ? $data['kodeSurat'] : 'WFA';
		$dataWa['penerima']      = $data['noPenerima'];
		$dataWa['template_name'] = 'notifikasi_pengajuan';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaApprover'],
			'Work From Anywhere (WFA)',
			$data['namaPengaju'],
			$kodeSurat,
			$data['linkApproval']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaApprover'] . "*! ✨ Ada pengajuan *Work From Anywhere (WFA)* baru dari *" . $data['namaPengaju'] . "* (Kode: " . $kodeSurat . ") nih." .
			"%0A%0AYuk bantu periksa dan berikan persetujuanmu melalui tautan berikut:" .
			"%0A🔗 " . $data['linkApproval'] .
			"%0A%0ASemangat beraktivitas dan semoga harimu menyenangkan! 🚀" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

if (!function_exists('waWfaHasil')) {
	function waWfaHasil($data)
	{
		// Dinonaktifkan jika disetujui demi menghemat kuota chat
		if (isset($data['status']) && $data['status'] === 'DISETUJUI') {
			return TRUE;
		}

		// $data: noPenerima, namaKaryawan, tglWfa, status, namaApprover, alasan, linkDetail
		$statusText = ($data['status'] === 'DISETUJUI') ? 'DISETUJUI' : 'DITOLAK';
		$kodeSurat = !empty($data['kodeSurat']) ? $data['kodeSurat'] : 'WFA';
		$dataWa['penerima']      = $data['noPenerima'];
		$dataWa['template_name'] = 'notifikasi_hasil_approval_v1';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaKaryawan'],
			'Work From Anywhere (WFA)',
			$kodeSurat,
			$statusText,
			$data['namaApprover'],
			$data['linkDetail']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaKaryawan'] . "*! 🎉 Kabar terbaru nih, pengajuan *Work From Anywhere (WFA)* kamu (Kode: " . $kodeSurat . ") telah *" . $statusText . "* oleh *" . $data['namaApprover'] . "*." .
			"%0A%0AKamu bisa cek detail lengkapnya melalui tautan berikut ya:" .
			"%0A🔗 " . $data['linkDetail'] .
			"%0A%0ATerima kasih dan tetap semangat selalu! 😊" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

// ------------------------------------------------------------------------------
// 6. SURAT PERINGATAN (SP)
// Trigger  : SP diterbitkan & ditandatangani
// Penerima : Karyawan bersangkutan (personal)
// ------------------------------------------------------------------------------
if (!function_exists('waSuratPeringatan')) {
	function waSuratPeringatan($data)
	{
		// $data: noPenerima, namaKaryawan, jenisSP, kodeSurat, perihal, linkDetail
		// jenisSP: 'SP 1' / 'SP 2' / 'SP 3' / 'Skorsing'
		$dataWa['penerima'] = $data['noPenerima'];
		$dataWa['pesan']    =
			"*⚠️ Notifikasi " . $data['jenisSP'] . "*" .
			"%0A%0AYth. *" . $data['namaKaryawan'] . "*," .
			"%0A%0AKami menginformasikan bahwa Anda menerima *" . $data['jenisSP'] . "* dari perusahaan." .
			"%0A%0A• *Kode Surat* : " . $data['kodeSurat'] .
			"%0A• *Perihal*       : " . $data['perihal'] .
			"%0A%0AMohon segera periksa dan tindak lanjuti:" .
			"%0A🔗 " . $data['linkDetail'] .
			"%0A%0AJika ada pertanyaan, hubungi HRD/GA." .
			"%0A%0ATerima Kasih.%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

// ------------------------------------------------------------------------------
// 7. SURAT TUGAS
// Trigger  : Surat tugas diterbitkan/disetujui
// Penerima : Karyawan yang ditugaskan
// ------------------------------------------------------------------------------
if (!function_exists('waSuratTugas')) {
	function waSuratTugas($data)
	{
		// $data: noPenerima, namaKaryawan, kodeSurat, perihal, tglTugas, lokasi, linkDetail
		$dataWa['penerima'] = $data['noPenerima'];
		$dataWa['pesan']    =
			"*📌 Notifikasi Surat Tugas*" .
			"%0A%0AYth. *" . $data['namaKaryawan'] . "*," .
			"%0A%0AAnda mendapatkan Surat Tugas dari perusahaan." .
			"%0A%0A• *Kode Surat* : " . $data['kodeSurat'] .
			"%0A• *Perihal*       : " . $data['perihal'] .
			"%0A• *Tanggal*       : " . $data['tglTugas'] .
			"%0A• *Lokasi*         : " . $data['lokasi'] .
			"%0A%0ADetail surat tugas:%0A🔗 " . $data['linkDetail'] .
			"%0A%0ATerima Kasih.%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

// ------------------------------------------------------------------------------
// 8. PAKLARING (Surat Keterangan Pengalaman Kerja)
// Trigger  : Paklaring selesai diterbitkan
// Penerima : Karyawan bersangkutan
// ------------------------------------------------------------------------------
if (!function_exists('waPaklaring')) {
	function waPaklaring($data)
	{
		// $data: noPenerima, namaKaryawan, kodeSurat, linkDownload
		$dataWa['penerima'] = $data['noPenerima'];
		$dataWa['pesan']    =
			"*📄 Surat Keterangan Kerja (Paklaring) Siap*" .
			"%0A%0AYth. *" . $data['namaKaryawan'] . "*," .
			"%0A%0ASurat Keterangan Pengalaman Kerja Anda telah selesai diterbitkan." .
			"%0A%0A• *Kode Surat* : " . $data['kodeSurat'] .
			"%0A%0ASilakan unduh melalui:%0A🔗 " . $data['linkDownload'] .
			"%0A%0AJika ada pertanyaan, hubungi HRD." .
			"%0A%0ATerima Kasih.%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

// ------------------------------------------------------------------------------
// 9. EVALUASI KINERJA
// 9a. Reminder ke Atasan/Penilai untuk mengisi evaluasi
// 9b. Notifikasi hasil ke Karyawan
// ------------------------------------------------------------------------------
if (!function_exists('waEvaluasiReminder')) {
	function waEvaluasiReminder($data)
	{
		// $data: noPenerima, namaApprover, namaPegawai, periode, linkEvaluasi
		$dataWa['penerima'] = $data['noPenerima'];
		$dataWa['pesan']    =
			"*📊 Reminder: Evaluasi Kinerja Karyawan*" .
			"%0A%0AYth. *" . $data['namaApprover'] . "*," .
			"%0A%0AMohon segera lakukan penilaian kinerja untuk:" .
			"%0A%0A• *Karyawan* : " . $data['namaPegawai'] .
			"%0A• *Periode*    : " . $data['periode'] .
			"%0A%0ASilakan isi penilaian:%0A🔗 " . $data['linkEvaluasi'] .
			"%0A%0ATerima Kasih.%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

if (!function_exists('waEvaluasiSelesai')) {
	function waEvaluasiSelesai($data)
	{
		// $data: noPenerima, namaKaryawan, periode, linkHasil
		$dataWa['penerima'] = $data['noPenerima'];
		$dataWa['pesan']    =
			"*📊 Hasil Evaluasi Kinerja Telah Tersedia*" .
			"%0A%0AYth. *" . $data['namaKaryawan'] . "*," .
			"%0A%0AHasil evaluasi kinerja Anda periode *" . $data['periode'] . "* telah selesai dinilai." .
			"%0A%0ASilakan lihat hasilnya:%0A🔗 " . $data['linkHasil'] .
			"%0A%0AJika ada pertanyaan, hubungi HRD." .
			"%0A%0ATerima Kasih.%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

// ------------------------------------------------------------------------------
// 10. TRAINING & PELATIHAN KARYAWAN
// 10a. Undangan/penugasan training ke peserta
// 10b. Reminder upload sertifikat
// ------------------------------------------------------------------------------
if (!function_exists('waTrainingUndangan')) {
	function waTrainingUndangan($data)
	{
		// $data: noPenerima, namaKaryawan, namaTraining, tanggal, lokasi, penyelenggara, linkDetail
		$dataWa['penerima'] = $data['noPenerima'];
		$dataWa['pesan']    =
			"*🎓 Undangan Training / Pelatihan*" .
			"%0A%0AYth. *" . $data['namaKaryawan'] . "*," .
			"%0A%0AAnda ditugaskan mengikuti training:" .
			"%0A%0A• *Nama Training*    : " . $data['namaTraining'] .
			"%0A• *Tanggal*               : " . $data['tanggal'] .
			"%0A• *Lokasi*                 : " . $data['lokasi'] .
			"%0A• *Penyelenggara*    : " . $data['penyelenggara'] .
			"%0A%0ADetail training:%0A🔗 " . $data['linkDetail'] .
			"%0A%0AMohon hadir tepat waktu." .
			"%0A%0ATerima Kasih.%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

if (!function_exists('waTrainingReminderSertifikat')) {
	function waTrainingReminderSertifikat($data)
	{
		// $data: noPenerima, namaKaryawan, namaTraining, deadline, linkUpload
		$dataWa['penerima'] = $data['noPenerima'];
		$dataWa['pesan']    =
			"*📎 Reminder: Upload Sertifikat Training*" .
			"%0A%0AYth. *" . $data['namaKaryawan'] . "*," .
			"%0A%0AMohon segera upload sertifikat untuk training:" .
			"%0A%0A• *Nama Training* : " . $data['namaTraining'] .
			"%0A• *Deadline*           : " . $data['deadline'] .
			"%0A%0ASilakan upload:%0A🔗 " . $data['linkUpload'] .
			"%0A%0ATerima Kasih.%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

// ------------------------------------------------------------------------------
// 11. BERITA ACARA
// 11a. Notifikasi pengajuan ke approver
// 11b. Notifikasi hasil ke pengaju
// ------------------------------------------------------------------------------
if (!function_exists('waBeritaAcaraPengajuan')) {
	function waBeritaAcaraPengajuan($data)
	{
		// $data: noPenerima, namaApprover, namaPengaju, kodeSurat, perihal, tanggal, linkApproval
		$dataWa['penerima']      = $data['noPenerima'];
		$dataWa['template_name'] = 'notifikasi_pengajuan';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaApprover'],
			'Berita Acara',
			$data['namaPengaju'],
			$data['kodeSurat'],
			$data['linkApproval']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaApprover'] . "*! ✨ Ada pengajuan *Berita Acara* baru dari *" . $data['namaPengaju'] . "* (Kode: " . $data['kodeSurat'] . ") nih." .
			"%0A%0AYuk bantu periksa dan berikan persetujuanmu melalui tautan berikut:" .
			"%0A🔗 " . $data['linkApproval'] .
			"%0A%0ASemangat beraktivitas dan semoga harimu menyenangkan! 🚀" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

if (!function_exists('waBeritaAcaraHasil')) {
	function waBeritaAcaraHasil($data)
	{
		// Dinonaktifkan jika disetujui demi menghemat kuota chat
		if (isset($data['status']) && $data['status'] === 'DISETUJUI') {
			return TRUE;
		}

		// $data: noPenerima, namaPengaju, kodeSurat, perihal, status, namaApprover, alasan, linkDetail
		$statusText = ($data['status'] === 'DISETUJUI') ? 'DISETUJUI' : 'DITOLAK';
		$dataWa['penerima']      = $data['noPenerima'];
		$dataWa['template_name'] = 'notifikasi_hasil_approval_v1';
		$dataWa['language']      = 'id';
		$dataWa['parameters']    = [
			$data['namaPengaju'],
			'Berita Acara',
			$data['kodeSurat'],
			$statusText,
			$data['namaApprover'],
			$data['linkDetail']
		];
		$dataWa['pesan']         =
			"Halo *" . $data['namaPengaju'] . "*! 🎉 Kabar terbaru nih, pengajuan *Berita Acara* kamu (Kode: " . $data['kodeSurat'] . ") telah *" . $statusText . "* oleh *" . $data['namaApprover'] . "*." .
			"%0A%0AKamu bisa cek detail lengkapnya melalui tautan berikut ya:" .
			"%0A🔗 " . $data['linkDetail'] .
			"%0A%0ATerima kasih dan tetap semangat selalu! 😊" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

// ------------------------------------------------------------------------------
// 12. UCAPAN OTOMATIS (JUMAT SORE & SENIN PAGI)
// ------------------------------------------------------------------------------
if (!function_exists('waSalamWeekend')) {
	function waSalamWeekend($data)
	{
		// $data: noPenerima, namaKaryawan
		$dataWa['penerima'] = $data['noPenerima'];
		if (!empty($data['min_start_ts'])) {
			$dataWa['min_start_ts'] = (int)$data['min_start_ts'];
		}
		if (!empty($data['template_name'])) {
			$dataWa['template_name'] = $data['template_name'];
			$dataWa['language']      = 'id';
			$dataWa['parameters']    = [$data['namaKaryawan']];
		}
		$dataWa['pesan'] =
			"Halo *" . $data['namaKaryawan'] . "*, selamat sore! 🌤️✨" .
			"%0A%0ATerima kasih banyak sudah berjuang dan memberikan yang terbaik sepanjang minggu ini. Setiap usaha, ketelitian, dan langkah kecil yang kamu lakukan sangat berarti bagi perjalanan kita bersama di PT Visi Yosindo Medikal. 🤝💛" .
			"%0A%0AApa pun tantangan yang sudah dilewati pekan ini, kamu hebat sudah menyelesaikannya sampai hari Jumat! Sekarang saatnya melepas lelah sejenak, mengistirahatkan pikiran, dan menikmati waktu hangat bersama keluarga maupun orang-orang tersayang. 🏡☕" .
			"%0A%0AJaga kesehatan selalu, semoga akhir pekanmu penuh kebahagiaan dan ketenangan. Sampai jumpa kembali di hari Senin dengan semangat dan senyum yang baru! 🌿😊" .
			"%0A%0A*Selamat beristirahat & Happy Weekend!* 🎉✨" .
			"%0A_Sistem Office PT Visi Yosindo Medikal_";
		return sendWa($dataWa);
	}
}

if (!function_exists('waSalamSenin')) {
	function waSalamSenin($data)
	{
		// $data: noPenerima, namaKaryawan
		$dataWa['penerima'] = $data['noPenerima'];
		
		if (!empty($data['template_name'])) {
			$dataWa['template_name'] = $data['template_name'];
			$dataWa['language']      = 'id';
			$dataWa['parameters']    = [$data['namaKaryawan']];
		} else {
			$dataWa['pesan'] =
				"Selamat pagi *" . $data['namaKaryawan'] . "*! ☀️ Semangat hari Senin!" .
				"%0A%0ASemoga akhir pekan kemarin menyenangkan dan energimu sudah terisi penuh kembali. Yuk kita mulai minggu ini dengan senyuman dan optimisme baru!" .
				"%0A%0AHave a productive and wonderful week ahead! 🚀💪" .
				"%0A_Sistem Office PT Visi Yosindo Medikal_";
		}
		return sendWa($dataWa);
	}
}

// ==============================================================================
// 13. ANTI-SPAM COOLDOWN RESEND NOTIFIKASI WA (MAKS 1X PER JAM PER SURAT)
// ==============================================================================
if (!function_exists('_ensureWaResendCooldownTable')) {
	function _ensureWaResendCooldownTable($CI)
	{
		static $ensured = false;
		if ($ensured) {
			return;
		}
		$CI->db->query(
			"CREATE TABLE IF NOT EXISTS `wa_resend_cooldown` (
				`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
				`surat_type` VARCHAR(40) NOT NULL,
				`surat_id` INT UNSIGNED NOT NULL,
				`last_sent_at` DATETIME NOT NULL,
				`last_sent_by` INT UNSIGNED NOT NULL DEFAULT 0,
				PRIMARY KEY (`id`),
				UNIQUE KEY `uq_surat` (`surat_type`, `surat_id`),
				KEY `idx_last_sent` (`last_sent_at`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
		);
		$ensured = true;
	}
}

if (!function_exists('getWaResendCooldownMapFromRows')) {
	/**
	 * Ambil sisa detik cooldown resend WA per surat dalam satu batch query DataTables.
	 */
	function getWaResendCooldownMapFromRows($suratType, array $rows, $idField, $cooldownSeconds = 3600)
	{
		$ids = [];
		foreach ($rows as $row) {
			if (is_object($row) && isset($row->$idField)) {
				$idVal = (int)$row->$idField;
			} elseif (is_array($row) && isset($row[$idField])) {
				$idVal = (int)$row[$idField];
			} else {
				$idVal = 0;
			}
			if ($idVal > 0) {
				$ids[$idVal] = $idVal;
			}
		}
		if (empty($ids)) {
			return [];
		}

		$CI = &get_instance();
		$prevDebug = isset($CI->db->db_debug) ? $CI->db->db_debug : TRUE;
		$CI->db->db_debug = FALSE;
		try {
			_ensureWaResendCooldownTable($CI);

			$idList       = array_values($ids);
			$placeholders = implode(',', array_fill(0, count($idList), '?'));
			$params       = array_merge([(int)$cooldownSeconds, (string)$suratType], $idList, [(int)$cooldownSeconds]);

			$sql = "SELECT surat_id, GREATEST(0, ? - TIMESTAMPDIFF(SECOND, last_sent_at, NOW())) AS remaining
					FROM wa_resend_cooldown
					WHERE surat_type = ?
					  AND surat_id IN ($placeholders)
					  AND TIMESTAMPDIFF(SECOND, last_sent_at, NOW()) < ?";
			$query = $CI->db->query($sql, $params);
			$CI->db->db_debug = $prevDebug;
			if (!$query) {
				return [];
			}

			$map = [];
			foreach ($query->result() as $r) {
				$rem = (int)$r->remaining;
				if ($rem > 0) {
					$map[(int)$r->surat_id] = $rem;
				}
			}
			return $map;
		} catch (\Throwable $e) {
			$CI->db->db_debug = $prevDebug;
			return [];
		}
	}
}

if (!function_exists('claimWaResendCooldown')) {
	/**
	 * Klaim slot resend WA secara atomik (maks 1x per $cooldownSeconds per surat).
	 * Return ['allowed' => bool, 'remaining' => int].
	 */
	function claimWaResendCooldown($suratType, $suratId, $userId = 0, $cooldownSeconds = 3600)
	{
		$suratType       = (string)$suratType;
		$suratId         = (int)$suratId;
		$userId          = (int)$userId;
		$cooldownSeconds = (int)$cooldownSeconds;

		$CI = &get_instance();
		_ensureWaResendCooldownTable($CI);

		$CI->db->query(
			"INSERT IGNORE INTO wa_resend_cooldown (surat_type, surat_id, last_sent_at, last_sent_by)
			 VALUES (?, ?, NOW(), ?)",
			[$suratType, $suratId, $userId]
		);
		if ($CI->db->affected_rows() > 0) {
			return ['allowed' => true, 'remaining' => 0];
		}

		$CI->db->query(
			"UPDATE wa_resend_cooldown
			 SET last_sent_at = NOW(), last_sent_by = ?
			 WHERE surat_type = ?
			   AND surat_id = ?
			   AND TIMESTAMPDIFF(SECOND, last_sent_at, NOW()) >= ?",
			[$userId, $suratType, $suratId, $cooldownSeconds]
		);
		if ($CI->db->affected_rows() > 0) {
			return ['allowed' => true, 'remaining' => 0];
		}

		$row = $CI->db->query(
			"SELECT GREATEST(0, ? - TIMESTAMPDIFF(SECOND, last_sent_at, NOW())) AS remaining
			 FROM wa_resend_cooldown
			 WHERE surat_type = ? AND surat_id = ?
			 LIMIT 1",
			[$cooldownSeconds, $suratType, $suratId]
		)->row();

		$remaining = $row ? max(1, (int)$row->remaining) : $cooldownSeconds;
		return ['allowed' => false, 'remaining' => $remaining];
	}
}

if (!function_exists('formatWaCooldownMessage')) {
	function formatWaCooldownMessage($remainingSeconds)
	{
		$mins = max(1, (int)ceil(((int)$remainingSeconds) / 60));
		return 'Notifikasi WA sudah dikirim sebelumnya. Batas kirim ulang adalah 1 kali per jam; silakan tunggu ' . $mins . ' menit lagi.';
	}
}

if (!function_exists('buildWaResendButton')) {
	/**
	 * Render tombol Resend Notif aktif atau tombol disabled saat cooldown berjalan.
	 */
	function buildWaResendButton($resendUrl, $recipient, $cooldownRemaining = 0)
	{
		$cooldownRemaining = (int)$cooldownRemaining;
		if ($cooldownRemaining > 0) {
			$mins = max(1, (int)ceil($cooldownRemaining / 60));
			return '<button type="button" class="btn btn-sm btn-secondary" disabled style="cursor: not-allowed; opacity: 0.78;" title="Sudah dikirim, tunggu ' . $mins . ' menit lagi (maks. 1x per jam)"><i class="fas fa-clock"></i> Tunggu ' . $mins . ' mnt</button>';
		}
		$recipientEsc = htmlspecialchars((string)$recipient, ENT_QUOTES, 'UTF-8');
		$urlEsc       = htmlspecialchars((string)$resendUrl, ENT_QUOTES, 'UTF-8');
		return '<a href="javascript:void(0)" class="btn btn-sm btn-success btn-resend-wa" title="Kirim Ulang Notifikasi WA ke ' . $recipientEsc . '" data-url="' . $urlEsc . '" data-recipient="' . $recipientEsc . '"><i class="fab fa-whatsapp"></i> Resend Notif</a>';
	}
}

// ==============================================================================
// END OF KEPEGAWAIAN & HRD TEMPLATES
// ==============================================================================


// ==============================================================================
// NOTIFIKASI AFTER SALES SERVICE (LAYANAN PURNA JUAL)
// ==============================================================================
if (!function_exists('waAfterSalesBaru')) {
	function waAfterSalesBaru($ticket, $items = [])
	{
		$teknisiNama = !empty($ticket['nama_teknisi']) ? $ticket['nama_teknisi'] : '- Belum Ditugaskan -';
		$alamat = !empty($ticket['alamat_pelanggan']) ? $ticket['alamat_pelanggan'] : '-';
		$pic = !empty($ticket['pic_nama']) ? $ticket['pic_nama'] : '-';
		$kontak = !empty($ticket['pic_kontak']) ? $ticket['pic_kontak'] : '-';
		$alat = !empty($ticket['nama_alat']) ? $ticket['nama_alat'] : '-';
		$merk = !empty($ticket['merk_tipe']) ? $ticket['merk_tipe'] : '-';
		$sn = !empty($ticket['nomor_seri']) ? $ticket['nomor_seri'] : '-';
		$keluhan = !empty($ticket['keluhan']) ? $ticket['keluhan'] : '-';
		$skema = strtoupper($ticket['status_pembayaran'] ?? 'BERBAYAR');

		$pesan = "*NOTIFIKASI TIKET AFTER SALES SERVICE BARU*" . "\n\n" .
			"Telah didaftarkan tiket layanan purna jual / servis baru:" . "\n" .
			"• *No. Tiket*     : " . $ticket['nomor_tiket'] . "\n" .
			"• *Layanan*       : " . $ticket['jenis_layanan'] . " (" . $skema . ")\n" .
			"• *Pelanggan*     : *" . $ticket['nama_pelanggan'] . "*\n" .
			"• *Alamat*        : " . $alamat . "\n" .
			"• *PIC / Kontak*  : " . $pic . " (" . $kontak . ")\n\n" .
			"• *Unit Alat*     : *" . $alat . "*\n" .
			"• *Merk / Tipe*   : " . $merk . "\n" .
			"• *No. Seri (SN)* : " . $sn . "\n" .
			"• *Keluhan*       : _\"" . $keluhan . "\"_\n\n" .
			"• *Teknisi*       : *" . $teknisiNama . "*\n\n" .
			"Mohon untuk segera dikroscek dan ditindaklanjuti.\n" .
			"Detail Tiket: https://office.visiyosindo.id/after_sales";

		// 1. Kirim ke Grup Teknisi Medikal
		sendWaGroup([
			'penerima' => 'TEKNISI MEDIKAL PT. VYM',
			'pesan'    => $pesan
		]);

		// 2. Jika ada teknisi spesifik yang ditugaskan & memiliki no_hp, kirim notifikasi personal
		if (!empty($ticket['id_teknisi'])) {
			$CI = &get_instance();
			$tek = $CI->db->select('no_hp, nama')->where('pengguna_id', $ticket['id_teknisi'])->get('pengguna')->row();
			if ($tek && !empty($tek->no_hp)) {
				sendWaGroup([
					'penerima' => $tek->no_hp,
					'pesan'    => "*PENUGASAN TIKET AFTER SALES SERVICE*\n\nHalo " . $tek->nama . ",\nAnda ditugaskan pada tiket servis berikut:\n• *No. Tiket*: " . $ticket['nomor_tiket'] . "\n• *Instansi*: " . $ticket['nama_pelanggan'] . "\n• *Alat*: " . $alat . " (" . $sn . ")\n• *Keluhan*: _\"" . $keluhan . "\"_\n\nSilakan buka https://office.visiyosindo.id/after_sales"
				]);
			}
		}

		return true;
	}
}

if (!function_exists('waAfterSalesUpdateStatus')) {
	function waAfterSalesUpdateStatus($ticket, $statusBaru, $catatan = '')
	{
		$statusLabel = strtoupper(str_replace('_', ' ', $statusBaru));
		$teknisiNama = !empty($ticket->teknisi_nama_lengkap) ? $ticket->teknisi_nama_lengkap : (!empty($ticket->nama_teknisi) ? $ticket->nama_teknisi : '-');
		$alat = !empty($ticket->nama_alat) ? $ticket->nama_alat : '-';
		$tindakan = !empty($ticket->tindakan_perbaikan) ? $ticket->tindakan_perbaikan : '-';

		$pesan = "*UPDATE STATUS AFTER SALES SERVICE*" . "\n\n" .
			"• *No. Tiket*     : *" . $ticket->nomor_tiket . "*\n" .
			"• *Status Baru*   : *" . $statusLabel . "*\n" .
			"• *Pelanggan*     : " . $ticket->nama_pelanggan . "\n" .
			"• *Unit Alat*     : " . $alat . "\n" .
			"• *Teknisi*       : " . $teknisiNama . "\n";

		if ($statusBaru === 'selesai') {
			$pesan .= "• *Biaya Total*   : *Rp " . number_format($ticket->biaya_total, 0, ',', '.') . "*\n" .
				"• *Hasil/Solusi*  : _\"" . $tindakan . "\"_\n\n" .
				"Alat telah dinyatakan *SELESAI*. Lembar Kerja / Berita Acara Servis dapat diunduh di sistem.";
		} else {
			if (!empty($catatan)) {
				$pesan .= "• *Catatan*       : _\"" . $catatan . "\"_\n";
			}
			if (!empty($tindakan)) {
				$pesan .= "• *Tindakan*      : _\"" . $tindakan . "\"_\n";
			}
		}

		$pesan .= "\nDetail Tiket: https://office.visiyosindo.id/after_sales";

		// Kirim ke Grup Teknisi Medikal
		sendWaGroup([
			'penerima' => 'TEKNISI MEDIKAL PT. VYM',
			'pesan'    => $pesan
		]);

		return true;
	}
}
