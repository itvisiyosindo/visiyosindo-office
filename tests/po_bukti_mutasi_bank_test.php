<?php
// Self-check fitur Upload Bukti Screenshot Mutasi Bank saat Approval Pembayaran PO (REQ-IT-202612-007)

$root = dirname(__DIR__);
$modelSrc  = file_get_contents($root . '/application/models/Md_po_system.php');
$ctrlSrc   = file_get_contents($root . '/application/controllers/Po_system.php');
$viewSrc   = file_get_contents($root . '/application/views/pages/po/v_po_detail.php');
$waSrc     = file_get_contents($root . '/application/helpers/whatsapp_helper.php');

// 1. Skema kolom terpisah untuk bukti mutasi bank Accounting
assert(strpos($modelSrc, "'doc_finance_bukti_mutasi' => \"TEXT NULL\"") !== false, 'Kolom doc_finance_bukti_mutasi harus ada di ensureSchema Md_po_system');

// 2. Controller: upload ke po_bukti_mutasi, validasi wajib saat disetujui, reset saat CRO upload ulang, kirim ke WA
assert(strpos($ctrlSrc, "_uploadPoAttachment('file_bukti_mutasi', 'po_bukti_mutasi'") !== false, 'Controller harus mengupload file_bukti_mutasi ke folder po_bukti_mutasi');
assert(strpos($ctrlSrc, "'doc_finance_bukti_mutasi' => null,") !== false, 'input_bukti_bayar harus mereset doc_finance_bukti_mutasi saat bukti baru diupload');
assert(strpos($ctrlSrc, 'Bukti Screenshot Mutasi Bank / Rekening Koran wajib diupload') !== false, 'Controller harus memvalidasi bukti mutasi wajib saat approval dana masuk');
assert(strpos($ctrlSrc, "'bukti_mutasi_link'     => \$po_updated->doc_finance_bukti_mutasi") !== false, 'Controller harus meneruskan bukti_mutasi_link ke notifikasi WA');

// 3. View: multipart form, input file & link, serta tampilan terpisah dari bukti bayar customer
assert(strpos($viewSrc, 'id="formFinanceBayar" action="<?= base_url(\'po_system/verifikasi_bukti_bayar_finance\') ?>" method="post" enctype="multipart/form-data"') !== false, 'Form modalFinanceBayar harus enctype multipart/form-data');
assert(strpos($viewSrc, 'name="file_bukti_mutasi"') !== false, 'Modal approval harus punya input file_bukti_mutasi');
assert(strpos($viewSrc, 'name="doc_finance_bukti_mutasi"') !== false, 'Modal approval harus punya input doc_finance_bukti_mutasi');
assert(strpos($viewSrc, 'Lihat Bukti Mutasi Bank') !== false, 'Halaman detail PO harus menampilkan tombol/tautan Lihat Bukti Mutasi Bank');
assert(strpos($viewSrc, 'Bukti Bayar Customer') !== false, 'Bukti bayar customer harus dibedakan labelnya dengan bukti mutasi bank');

// 4. WhatsApp helper: tampilkan tautan bukti mutasi bank di notifikasi grup & personal
assert(strpos($waSrc, "🏦 *Bukti Mutasi Bank (Accounting)*:") !== false, 'WA grup harus menyertakan link bukti mutasi bank saat finance_bayar');
assert(strpos($waSrc, "🏦 *Bukti Mutasi Bank*:") !== false, 'WA personal harus menyertakan link bukti mutasi bank saat approval disetujui');

echo "PASS: po_bukti_mutasi_bank_test\n";
