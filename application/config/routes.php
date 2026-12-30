<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/user_guide/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
$route['default_controller'] = 'auth';
$route['login']['post'] = 'rest/index_post';
$route['login']['get']  = 'auth/index';
$route['dashboard_anggota/(:num)'] = 'anggota/show/detail/$1';
$route['laporan/show/detail/laporan_mingguan/(:any)/(-?[0-9]+)'] = 'laporan/show/detail/laporan_mingguan/$1/$2';
$route['laporan/show/detail/laporan_mingguan/(:any)'] = 'laporan/show/detail/laporan_mingguan/$1/0';
$route['laporan/show/list/my_data/(-?[0-9]+)'] = 'laporan/show/list/my_data/$1';
$route['laporan/show/list/my_data(:num)'] = 'laporan/show/list/my_data/$1';
$route['laporan/show/list/my_data'] = 'laporan/show/list/my_data/0';

//Yang ada New nya
$route['laporan/show/list/my/(-?[0-9]+)'] = 'laporan/show/list/my/$1';
$route['laporan/show/list/my(:num)'] = 'laporan/show/list/my/$1';
$route['laporan/show/list/my'] = 'laporan/show/list/my/0';
$route['laporan/show/detail/laporan/(:any)/(-?[0-9]+)'] = 'laporan/show/detail/laporan/$1/$2';
$route['laporan/show/detail/laporan/(:any)'] = 'laporan/show/detail/laporan/$1/0';
$route['laporan/show/list/nilai/(-?[0-9]+)'] = 'laporan/show/list/nilai/$1';
$route['laporan/show/list/nilai(:num)'] = 'laporan/show/list/nilai/$1';
$route['laporan/show/list/nilai'] = 'laporan/show/list/nilai/0';

//Setelah Tambah Pencapaian dan Nilai B / Atasan yang ada Rev1 nya
$route['laporan/show/list/mydata/(-?[0-9]+)'] = 'laporan/show/list/mydata/$1';
$route['laporan/show/list/mydata(:num)'] = 'laporan/show/list/mydata/$1';
$route['laporan/show/list/mydata'] = 'laporan/show/list/mydata/0';
$route['laporan/show/detail/laporan_detail/(:any)/(-?[0-9]+)'] = 'laporan/show/detail/laporan_detail/$1/$2';
$route['laporan/show/detail/laporan_detail/(:any)'] = 'laporan/show/detail/laporan_detail/$1/0';
$route['laporan/show/detail/my_detail_nilai/(:any)/(-?[0-9]+)'] = 'laporan/show/detail/my_detail_nilai/$1/$2';
$route['laporan/show/detail/my_detail_nilai/(:any)'] = 'laporan/show/detail/my_detail_nilai/$1/0';


//Rev2
$route['laporan/show/list/rev2/(-?[0-9]+)'] = 'laporan/show/list/rev2/$1';
$route['laporan/show/list/rev2(-?[0-9]+)'] = 'laporan/show/list/rev2/$1';
$route['laporan/show/list/rev2(:num)'] = 'laporan/show/list/rev2/$1';
$route['laporan/show/list/rev2'] = 'laporan/show/list/rev2/0';
$route['laporan/show/detail/laporan_detail_rev2/(:any)/(-?[0-9]+)'] = 'laporan/show/detail/laporan_detail_rev2/$1/$2';
$route['laporan/show/detail/laporan_detail_rev2/(:any)'] = 'laporan/show/detail/laporan_detail_rev2/$1/0';
$route['laporan/show/detail/my_detail_nilai_rev2/(:any)/(-?[0-9]+)'] = 'laporan/show/detail/my_detail_nilai_rev2/$1/$2';
$route['laporan/show/detail/my_detail_nilai_rev2/(:any)'] = 'laporan/show/detail/my_detail_nilai_rev2/$1/0';



// $route['login_admin'] = 'login/others/Administrator';
// $route['login_kampus'] = 'login/others/Kampus';
// $route['grup/guru_mode'] = 'grup/show/guru_mode';
// $route['verif']         = 'update/verifikasi';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// WFA management routes
$route['absensi_config/manage_pengguna_wfa'] = 'absensi_config/manage_pengguna_wfa';
$route['absensi_config/update_pengguna_wfa'] = 'absensi_config/update_pengguna_wfa';
$route['absensi_config/update_wfa_config'] = 'absensi_config/update_wfa_config';

// Backward compatibility for older mixed-case endpoint links
$route['absensi_config/managePenggunaWFA'] = 'absensi_config/manage_pengguna_wfa';
$route['absensi_config/updatePenggunaWFA'] = 'absensi_config/update_pengguna_wfa';
$route['absensi_config/updateWFAConfig'] = 'absensi_config/update_wfa_config';

// Buku Tamu aliases (including typo-compatible endpoint)
$route['bukutamu'] = 'BukuTamu/index';
$route['bukutamu/event/(:any)'] = 'BukuTamu/index/$1';
$route['BukuTamu/event/(:any)'] = 'BukuTamu/index/$1';
$route['dataBukuTamu'] = 'BukuTamu/dataBukutamu';
$route['dataBukutamu'] = 'BukuTamu/dataBukutamu';
$route['BukuTamu/dataBukuTamu'] = 'BukuTamu/dataBukutamu';
$route['dataBukuttamu'] = 'BukuTamu/dataBukutamu';
$route['BukuTamu/dataBukuttamu'] = 'BukuTamu/dataBukutamu';

// Preventif Maintenance routes (CI3 naming convention: Preventif_maintenance with underscore)
$route['preventif-maintenance'] = 'Preventif_maintenance/index';
$route['preventif-maintenance/add'] = 'Preventif_maintenance/add';
$route['preventif-maintenance/edit/(:any)'] = 'Preventif_maintenance/edit/$1';
$route['preventif-maintenance/detail/(:any)'] = 'Preventif_maintenance/detail/$1';
$route['preventif-maintenance/save'] = 'Preventif_maintenance/save';
$route['preventif-maintenance/addUpdate'] = 'Preventif_maintenance/addUpdate';
$route['preventif-maintenance/updateStatus'] = 'Preventif_maintenance/updateStatus';
$route['preventif-maintenance/delete'] = 'Preventif_maintenance/delete';
$route['preventif-maintenance/export'] = 'Preventif_maintenance/export';
$route['preventif-maintenance/pagination/(:any)'] = 'Preventif_maintenance/pagination/$1';
$route['preventif-maintenance/pagination'] = 'Preventif_maintenance/pagination';
$route['preventif-maintenance/pagination_dt'] = 'Preventif_maintenance/pagination_dt';
$route['preventif-maintenance/show/(:any)'] = 'Preventif_maintenance/show/$1';
$route['preventif-maintenance/show/(:any)/(:any)'] = 'Preventif_maintenance/show/$1/$2';

// WhatsApp Convia Webhook & Session Reminder Routes
$route['webhook_convia'] = 'Webhook_convia/index';
$route['webhook_fonnte'] = 'Webhook_convia/index';
$route['webhook_whacenter'] = 'Webhook_convia/index';
$route['webhook_whacenter/(:any)'] = 'Webhook_convia/$1';
$route['webhook'] = 'Webhook_convia/index';
$route['webhook_fonnte/(:any)'] = 'Webhook_convia/$1';
$route['webhook/(:any)'] = 'Webhook_convia/$1';
$route['webhook_convia/(:any)'] = 'Webhook_convia/$1';
$route['reminder_wa'] = 'Reminder_wa/index';
$route['reminder_wa/(:any)'] = 'Reminder_wa/$1';

$route['chat'] = 'Wa_chat/index';
$route['chat/(:any)'] = 'Wa_chat/$1';

$route['reminder'] = 'Reminder/index';
$route['reminder/(:any)'] = 'Reminder/$1';
$route['reminder/(:any)/(:any)'] = 'Reminder/$1/$2';





// Routes for Sasaran Mutu
$route['sasaran_mutu'] = 'sasaran_mutu/index';
$route['sasaran_mutu/(:any)'] = 'sasaran_mutu/$1';
$route['sasaran-mutu'] = 'sasaran_mutu/index';
$route['sasaran-mutu/(:any)'] = 'sasaran_mutu/$1';

// Routes for Audit (Audit Kinerja & Audit Keuangan)
$route['audit'] = 'audit/kinerja';
$route['audit/kinerja'] = 'audit/kinerja';
$route['audit/keuangan'] = 'audit/keuangan';
$route['audit/capa'] = 'audit/capa';
$route['audit/cetak_capa/(:any)'] = 'audit/cetak_capa/$1';
$route['audit/save_capa_item'] = 'audit/save_capa_item';
$route['audit/save_kinerja'] = 'audit/save_kinerja';
$route['audit/save_keuangan'] = 'audit/save_keuangan';
$route['audit_kinerja'] = 'audit/kinerja';
$route['audit_kinerja/(:any)'] = 'audit/kinerja';
$route['audit_keuangan'] = 'audit/keuangan';
$route['audit_keuangan/(:any)'] = 'audit/keuangan';

// Digital QR Asset Passport (Public & Admin)
$route['passport'] = 'Passport/index';
$route['passport/lapor_kerusakan'] = 'Passport/lapor_kerusakan';
$route['passport/(:any)'] = 'Passport/view/$1';
$route['asset_passport'] = 'Asset_passport/index';
$route['asset_passport/(:any)'] = 'Asset_passport/$1';
$route['asset_passport/(:any)/(:any)'] = 'Asset_passport/$1/$2';

// Survey Kepuasan Pelanggan (Public)
$route['survey/submit'] = 'Survey/submit';
$route['survey/sukses'] = 'Survey/sukses';
$route['survey/(:any)'] = 'Survey/isi/$1';

// Survey Kepuasan Pelanggan (Admin / Monitoring)
$route['survey_monitoring'] = 'Survey_monitoring/index';
$route['survey_monitoring/(:any)'] = 'Survey_monitoring/$1';

// Visiyosindo Afiliasi (alias untuk Member_visiacademy)
$route['visiyosindo_afiliasi'] = 'Member_visiacademy/index';
$route['visiyosindo_afiliasi/(:any)'] = 'Member_visiacademy/$1';
$route['visiyosindo_afiliasi/(:any)/(:any)'] = 'Member_visiacademy/$1/$2';

// Knowledge Center Regulatory Advice (OSS, Kemenkes, BAPETEN)
$route['knowledge_center'] = 'Regulatory_knowledge/index';
$route['knowledge_center/(:any)'] = 'Regulatory_knowledge/instansi/$1';
$route['knowledge_center/(:any)/(:any)'] = 'Regulatory_knowledge/instansi/$1/$2';
$route['regulatory_knowledge'] = 'Regulatory_knowledge/index';
$route['regulatory_knowledge/instansi/(:any)'] = 'Regulatory_knowledge/instansi/$1';
$route['regulatory_knowledge/instansi/(:any)/(:any)'] = 'Regulatory_knowledge/instansi/$1/$2';
$route['regulatory_knowledge/(:any)'] = 'Regulatory_knowledge/$1';
$route['regulatory_knowledge/(:any)/(:any)'] = 'Regulatory_knowledge/$1/$2';

// Core Accounting & Accurate-Style ERP Routes
$route['acc_coa'] = 'Acc_coa/index';
$route['acc_coa/(:any)'] = 'Acc_coa/$1';
$route['acc_coa/(:any)/(:any)'] = 'Acc_coa/$1/$2';
$route['acc_preferensi'] = 'Acc_preferensi/index';
$route['acc_preferensi/(:any)'] = 'Acc_preferensi/$1';
$route['acc_mata_uang'] = 'Acc_mata_uang/index';
$route['acc_mata_uang/(:any)'] = 'Acc_mata_uang/$1';
$route['acc_mata_uang/(:any)/(:any)'] = 'Acc_mata_uang/$1/$2';
$route['acc_periode'] = 'Acc_periode/index';
$route['acc_periode/(:any)'] = 'Acc_periode/$1';
$route['acc_jurnal'] = 'Acc_jurnal/index';
$route['acc_jurnal/(:any)'] = 'Acc_jurnal/$1';
$route['acc_jurnal/(:any)/(:any)'] = 'Acc_jurnal/$1/$2';
$route['acc_buku_besar'] = 'Acc_buku_besar/index';
$route['acc_buku_besar/(:any)'] = 'Acc_buku_besar/$1';
$route['acc_saldo_awal'] = 'Acc_saldo_awal/index';
$route['acc_saldo_awal/(:any)'] = 'Acc_saldo_awal/$1';
$route['acc_persediaan'] = 'Acc_persediaan/index';
$route['acc_persediaan/(:any)'] = 'Acc_persediaan/$1';
$route['acc_penyesuaian_stok'] = 'Acc_penyesuaian_stok/index';
$route['acc_penyesuaian_stok/(:any)'] = 'Acc_penyesuaian_stok/$1';
$route['acc_penyesuaian_stok/(:any)/(:any)'] = 'Acc_penyesuaian_stok/$1/$2';
$route['acc_penjualan'] = 'Acc_penjualan/index';
$route['acc_penjualan/(:any)'] = 'Acc_penjualan/$1';
$route['acc_penjualan/(:any)/(:any)'] = 'Acc_penjualan/$1/$2';
$route['acc_piutang'] = 'Acc_piutang/index';
$route['acc_piutang/(:any)'] = 'Acc_piutang/$1';
$route['acc_piutang/(:any)/(:any)'] = 'Acc_piutang/$1/$2';
$route['acc_kwitansi'] = 'Acc_kwitansi/index';
$route['acc_kwitansi/(:any)'] = 'Acc_kwitansi/$1';
$route['acc_kwitansi/(:any)/(:any)'] = 'Acc_kwitansi/$1/$2';
$route['acc_retur_jual'] = 'Acc_retur_jual/index';
$route['acc_retur_jual/(:any)'] = 'Acc_retur_jual/$1';
$route['acc_retur_jual/(:any)/(:any)'] = 'Acc_retur_jual/$1/$2';
$route['acc_pembelian'] = 'Acc_pembelian/index';
$route['acc_pembelian/(:any)'] = 'Acc_pembelian/$1';
$route['acc_pembelian/(:any)/(:any)'] = 'Acc_pembelian/$1/$2';
$route['acc_landed_cost'] = 'Acc_landed_cost/index';
$route['acc_landed_cost/(:any)'] = 'Acc_landed_cost/$1';
$route['acc_landed_cost/(:any)/(:any)'] = 'Acc_landed_cost/$1/$2';
$route['acc_hutang'] = 'Acc_hutang/index';
$route['acc_hutang/(:any)'] = 'Acc_hutang/$1';
$route['acc_hutang/(:any)/(:any)'] = 'Acc_hutang/$1/$2';
$route['acc_retur_beli'] = 'Acc_retur_beli/index';
$route['acc_retur_beli/(:any)'] = 'Acc_retur_beli/$1';
$route['acc_retur_beli/(:any)/(:any)'] = 'Acc_retur_beli/$1/$2';
$route['acc_kas_bank'] = 'Acc_kas_bank/index';
$route['acc_kas_bank/(:any)'] = 'Acc_kas_bank/$1';
$route['acc_kas_bank/(:any)/(:any)'] = 'Acc_kas_bank/$1/$2';
$route['acc_pajak_keluaran'] = 'Acc_pajak_keluaran/index';
$route['acc_pajak_keluaran/(:any)'] = 'Acc_pajak_keluaran/$1';
$route['acc_pajak_keluaran/(:any)/(:any)'] = 'Acc_pajak_keluaran/$1/$2';
$route['acc_pajak_masukan'] = 'Acc_pajak_masukan/index';
$route['acc_pajak_masukan/(:any)'] = 'Acc_pajak_masukan/$1';
$route['acc_pajak_masukan/(:any)/(:any)'] = 'Acc_pajak_masukan/$1/$2';
$route['acc_spt_ppn'] = 'Acc_spt_ppn/index';
$route['acc_spt_ppn/(:any)'] = 'Acc_spt_ppn/$1';
$route['acc_spt_ppn/(:any)/(:any)'] = 'Acc_spt_ppn/$1/$2';
$route['acc_pph'] = 'Acc_pph/index';
$route['acc_pph/(:any)'] = 'Acc_pph/$1';
$route['acc_pph/(:any)/(:any)'] = 'Acc_pph/$1/$2';
$route['acc_aset_penyusutan'] = 'Acc_aset_penyusutan/index';
$route['acc_aset_penyusutan/(:any)'] = 'Acc_aset_penyusutan/$1';
$route['acc_aset_penyusutan/(:any)/(:any)'] = 'Acc_aset_penyusutan/$1/$2';
$route['acc_payroll_posting'] = 'Acc_payroll_posting/index';
$route['acc_payroll_posting/(:any)'] = 'Acc_payroll_posting/$1';
$route['acc_payroll_posting/(:any)/(:any)'] = 'Acc_payroll_posting/$1/$2';
$route['acc_revaluasi_kurs'] = 'Acc_revaluasi_kurs/index';
$route['acc_revaluasi_kurs/(:any)'] = 'Acc_revaluasi_kurs/$1';
$route['acc_revaluasi_kurs/(:any)/(:any)'] = 'Acc_revaluasi_kurs/$1/$2';
$route['acc_laporan'] = 'Acc_laporan/index';
$route['acc_laporan/(:any)'] = 'Acc_laporan/$1';
$route['acc_laporan/(:any)/(:any)'] = 'Acc_laporan/$1/$2';
$route['acc_uang_muka'] = 'Acc_uang_muka/index';
$route['acc_uang_muka/(:any)'] = 'Acc_uang_muka/$1';
$route['acc_uang_muka/(:any)/(:any)'] = 'Acc_uang_muka/$1/$2';
$route['acc_perusahaan'] = 'Acc_perusahaan/index';
$route['acc_perusahaan/(:any)'] = 'Acc_perusahaan/$1';
$route['acc_perusahaan/(:any)/(:any)'] = 'Acc_perusahaan/$1/$2';
$route['acc_proyek'] = 'Acc_proyek/index';
$route['acc_proyek/(:any)'] = 'Acc_proyek/$1';
$route['acc_proyek/(:any)/(:any)'] = 'Acc_proyek/$1/$2';
$route['acc_anggaran'] = 'Acc_anggaran/index';
$route['acc_anggaran/(:any)'] = 'Acc_anggaran/$1';
$route['acc_anggaran/(:any)/(:any)'] = 'Acc_anggaran/$1/$2';
$route['acc_transaksi_berulang'] = 'Acc_transaksi_berulang/index';
$route['acc_transaksi_berulang/(:any)'] = 'Acc_transaksi_berulang/$1';
$route['acc_transaksi_berulang/(:any)/(:any)'] = 'Acc_transaksi_berulang/$1/$2';
$route['acc_persetujuan'] = 'Acc_persetujuan/index';
$route['acc_persetujuan/(:any)'] = 'Acc_persetujuan/$1';
$route['acc_persetujuan/(:any)/(:any)'] = 'Acc_persetujuan/$1/$2';
$route['acc_giro'] = 'Acc_giro/index';
$route['acc_giro/(:any)'] = 'Acc_giro/$1';
$route['acc_giro/(:any)/(:any)'] = 'Acc_giro/$1/$2';
$route['acc_pelanggan'] = 'Acc_pelanggan/index';
$route['acc_pelanggan/(:any)'] = 'Acc_pelanggan/$1';
$route['acc_pelanggan/(:any)/(:any)'] = 'Acc_pelanggan/$1/$2';
$route['acc_harga_jual'] = 'Acc_harga_jual/index';
$route['acc_harga_jual/(:any)'] = 'Acc_harga_jual/$1';
$route['acc_harga_jual/(:any)/(:any)'] = 'Acc_harga_jual/$1/$2';
$route['acc_penjualan_siklus'] = 'Acc_penjualan_siklus/index';
$route['acc_penjualan_siklus/(:any)'] = 'Acc_penjualan_siklus/$1';
$route['acc_penjualan_siklus/(:any)/(:any)'] = 'Acc_penjualan_siklus/$1/$2';
$route['acc_pembelian_siklus'] = 'Acc_pembelian_siklus/index';
$route['acc_pembelian_siklus/(:any)'] = 'Acc_pembelian_siklus/$1';
$route['acc_pembelian_siklus/(:any)/(:any)'] = 'Acc_pembelian_siklus/$1/$2';
$route['acc_barang_jasa'] = 'Acc_barang_jasa/index';
$route['acc_barang_jasa/(:any)'] = 'Acc_barang_jasa/$1';
$route['acc_barang_jasa/(:any)/(:any)'] = 'Acc_barang_jasa/$1/$2';
$route['acc_aset_tetap'] = 'Acc_aset_tetap/index';
$route['acc_aset_tetap/(:any)'] = 'Acc_aset_tetap/$1';
$route['acc_aset_tetap/(:any)/(:any)'] = 'Acc_aset_tetap/$1/$2';
$route['acc_pos'] = 'Acc_pos/index';
$route['acc_pos/(:any)'] = 'Acc_pos/$1';
$route['acc_pos/(:any)/(:any)'] = 'Acc_pos/$1/$2';
$route['acc_pekerjaan_pesanan'] = 'Acc_pekerjaan_pesanan/index';
$route['acc_pekerjaan_pesanan/(:any)'] = 'Acc_pekerjaan_pesanan/$1';
$route['acc_pekerjaan_pesanan/(:any)/(:any)'] = 'Acc_pekerjaan_pesanan/$1/$2';
$route['acc_manufaktur'] = 'Acc_manufaktur/index';
$route['acc_manufaktur/(:any)'] = 'Acc_manufaktur/$1';
$route['acc_manufaktur/(:any)/(:any)'] = 'Acc_manufaktur/$1/$2';
$route['acc_modul/(:any)'] = 'Acc_preferensi/modul_roadmap/$1';

// Pengajuan SPP Khusus SGM (REQ-IT-202612-005)
$route['spp_sgm'] = 'Spp_sgm/index';
$route['spp_sgm/(:any)'] = 'Spp_sgm/$1';
$route['spp_sgm/(:any)/(:any)'] = 'Spp_sgm/$1/$2';
