<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Coretax_xml_generator
 * Pure DJP Coretax XML Schema Builder & SPT Masa PPN Calculator:
 * - TaxInvoiceBulk (Faktur Pajak Keluaran e-Faktur Coretax)
 * - BpuBulk (Bukti Potong Unifikasi PPh 23 / 4(2) / 22)
 * - Bp21Bulk (Bukti Potong PPh Pasal 21 Karyawan)
 * - Rekapitulasi SPT Masa PPN (Kurang Bayar / Lebih Bayar)
 */
class Coretax_xml_generator
{
    public static function normalizeTin($raw, $length = 16)
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if ($digits === '') {
            return '';
        }
        if ($length === 16 && strlen($digits) === 15) {
            return '0' . $digits;
        }
        return $digits;
    }

    public static function normalizeIdtku($nitku, $tin16)
    {
        $n = preg_replace('/\D+/', '', (string) $nitku);
        if (strlen($n) === 22) {
            return $n;
        }
        $t = self::normalizeTin($tin16, 16);
        if ($t === '') {
            $t = str_repeat('0', 16);
        } elseif (strlen($t) > 16) {
            $t = substr($t, 0, 16);
        } elseif (strlen($t) < 16) {
            $t = str_pad($t, 16, '0', STR_PAD_LEFT);
        }
        return $t . '000000';
    }

    public static function formatNum($val)
    {
        $num = round((float) $val, 2);
        if (abs($num - round($num)) < 0.0001) {
            return (string) ((int) round($num));
        }
        return number_format($num, 2, '.', '');
    }

    /**
     * Validate seller & invoice payloads against DJP Coretax rules before XML export.
     */
    public static function validateTaxInvoicesForCoretax(array $seller, array $invoices)
    {
        $errors   = [];
        $warnings = [];

        $sellerTin = self::normalizeTin($seller['npwp_16'] ?? '', 16);
        if (strlen($sellerTin) !== 16) {
            $errors[] = 'NPWP 16 Digit Perusahaan (Penjual) belum diatur atau tidak valid di Preferensi Perusahaan.';
        }

        if (empty($invoices)) {
            $errors[] = 'Tidak ada Faktur Pajak Keluaran yang dipilih/tersedia untuk diexport.';
        }

        foreach ($invoices as $idx => $inv) {
            $ref   = (string) ($inv['no_dokumen_sumber'] ?? ('#' . ($idx + 1)));
            $kode  = str_pad(trim((string) ($inv['kode_trx'] ?? '')), 2, '0', STR_PAD_LEFT);
            $bType = strtoupper(trim((string) ($inv['lawan_jenis_id'] ?? 'TIN')));
            $bTin  = self::normalizeTin($inv['lawan_npwp'] ?? '', 16);
            $bDoc  = trim((string) ($inv['lawan_no_dokumen'] ?? ''));

            if (empty($inv['tgl_faktur'])) {
                $errors[] = "Faktur {$ref}: Tanggal Faktur kosong.";
            }
            if (!preg_match('/^0[1-9]$/', $kode)) {
                $errors[] = "Faktur {$ref}: Kode Transaksi Pajak ('{$kode}') tidak valid (harus 01-09).";
            }
            if (trim((string) ($inv['lawan_nama'] ?? '')) === '') {
                $errors[] = "Faktur {$ref}: Nama Pembeli wajib diisi.";
            }
            if ($bType === 'TIN' && strlen($bTin) !== 16) {
                $errors[] = "Faktur {$ref} ({$inv['lawan_nama']}): NPWP Pembeli harus 16 digit (atau ubah Jenis ID ke National ID / NIK / Passport).";
            } elseif ($bType !== 'TIN' && strlen($bTin) !== 16 && $bDoc === '') {
                $warnings[] = "Faktur {$ref} ({$inv['lawan_nama']}): NIK / Nomor Dokumen Pembeli belum diisi.";
            }
            if (empty($inv['items']) || !is_array($inv['items'])) {
                $errors[] = "Faktur {$ref}: Minimal harus memiliki 1 baris barang/jasa.";
            }
        }

        return [
            'valid'    => empty($errors),
            'errors'   => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * Build Coretax `TaxInvoiceBulk` XML for Output VAT Invoices.
     */
    public static function buildTaxInvoiceBulkXml(array $seller, array $invoices)
    {
        $sellerTin   = self::normalizeTin($seller['npwp_16'] ?? '', 16);
        $sellerIdtku = self::normalizeIdtku($seller['nitku_22'] ?? '', $sellerTin);

        $xw = new XMLWriter();
        $xw->openMemory();
        $xw->setIndent(true);
        $xw->setIndentString('    ');
        $xw->startDocument('1.0', 'utf-8');

        $xw->startElement('TaxInvoiceBulk');
        $xw->writeAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xw->writeElement('TIN', $sellerTin);
        $xw->startElement('ListOfTaxInvoice');

        foreach ($invoices as $inv) {
            $kodeTrx = str_pad(trim((string) ($inv['kode_trx'] ?? '04')), 2, '0', STR_PAD_LEFT);
            $opsi    = (ucfirst(strtolower(trim((string) ($inv['opsi_faktur'] ?? 'Normal')))) === 'Replacement') ? 'Replacement' : 'Normal';
            $bTypeRaw = strtoupper(trim((string) ($inv['lawan_jenis_id'] ?? 'TIN')));
            $buyerDoc = 'TIN';
            if (in_array($bTypeRaw, ['NIK', 'NATIONAL ID', 'NATIONAL_ID'], true)) {
                $buyerDoc = 'National ID';
            } elseif ($bTypeRaw === 'PASSPORT') {
                $buyerDoc = 'Passport';
            } elseif ($bTypeRaw === 'OTHER ID' || $bTypeRaw === 'OTHER') {
                $buyerDoc = 'Other ID';
            }

            $rawBuyerTin = self::normalizeTin($inv['lawan_npwp'] ?? '', 16);
            $buyerTin    = ($buyerDoc === 'TIN' && strlen($rawBuyerTin) === 16) ? $rawBuyerTin : str_repeat('0', 16);
            $buyerDocNo  = ($buyerDoc === 'TIN') ? '' : (trim((string) ($inv['lawan_no_dokumen'] ?? '')) ?: $rawBuyerTin);
            $buyerIdtku  = self::normalizeIdtku($inv['lawan_nitku'] ?? '', $buyerTin);

            $xw->startElement('TaxInvoice');
            $xw->writeElement('TaxInvoiceDate', date('Y-m-d', strtotime((string) ($inv['tgl_faktur'] ?? date('Y-m-d')))));
            $xw->writeElement('TaxInvoiceOpt', $opsi);
            $xw->writeElement('TrxCode', $kodeTrx);
            $xw->writeElement('AddInfo', (string) ($inv['add_info'] ?? ''));
            $xw->writeElement('CustomDoc', (string) ($inv['custom_doc'] ?? ''));
            $xw->writeElement('RefDesc', (string) ($inv['no_dokumen_sumber'] ?? ''));
            $xw->writeElement('FacilityStamp', (string) ($inv['facility_stamp'] ?? ''));
            $xw->writeElement('SellerIDTKU', $sellerIdtku);
            $xw->writeElement('BuyerTin', $buyerTin);
            $xw->writeElement('BuyerDocument', $buyerDoc);
            $xw->writeElement('BuyerCountry', 'IDN');
            $xw->writeElement('BuyerDocumentNumber', $buyerDocNo);
            $xw->writeElement('BuyerName', (string) ($inv['lawan_nama'] ?? ''));
            $xw->writeElement('BuyerAdress', (string) ($inv['lawan_alamat'] ?? '-'));
            $xw->writeElement('BuyerEmail', (string) ($inv['lawan_email'] ?? ''));
            $xw->writeElement('BuyerIDTKU', $buyerIdtku);

            $xw->startElement('ListOfGoodService');
            $items = isset($inv['items']) && is_array($inv['items']) ? $inv['items'] : [];
            foreach ($items as $it) {
                $xw->startElement('GoodService');
                $xw->writeElement('Opt', (strtoupper((string) ($it['opt'] ?? 'A')) === 'B') ? 'B' : 'A');
                $xw->writeElement('Code', trim((string) ($it['code'] ?? '000000')) ?: '000000');
                $xw->writeElement('Name', (string) ($it['name'] ?? 'Barang Alat Kesehatan'));
                $xw->writeElement('Unit', trim((string) ($it['unit'] ?? 'UM.0033')) ?: 'UM.0033');
                $xw->writeElement('Price', self::formatNum($it['price'] ?? 0));
                $xw->writeElement('Qty', self::formatNum($it['qty'] ?? 1));
                $xw->writeElement('TotalDiscount', self::formatNum($it['total_discount'] ?? 0));
                $xw->writeElement('TaxBase', self::formatNum($it['tax_base'] ?? 0));
                $xw->writeElement('OtherTaxBase', self::formatNum($it['other_tax_base'] ?? 0));
                $xw->writeElement('VATRate', self::formatNum($it['vat_rate'] ?? 12));
                $xw->writeElement('VAT', self::formatNum($it['vat'] ?? 0));
                $xw->writeElement('STLGRate', self::formatNum($it['stlg_rate'] ?? 0));
                $xw->writeElement('STLG', self::formatNum($it['stlg'] ?? 0));
                $xw->endElement();
            }
            $xw->endElement(); // ListOfGoodService

            $xw->endElement(); // TaxInvoice
        }

        $xw->endElement(); // ListOfTaxInvoice
        $xw->endElement(); // TaxInvoiceBulk
        $xw->endDocument();

        return $xw->outputMemory();
    }

    /**
     * Build Coretax `BpuBulk` XML for e-Bupot Unifikasi (PPh 23, PPh 4(2), PPh 22).
     */
    public static function buildBpuBulkXml(array $withholder, array $records)
    {
        $tin   = self::normalizeTin($withholder['npwp_16'] ?? '', 16);
        $idtku = self::normalizeIdtku($withholder['nitku_22'] ?? '', $tin);

        $xw = new XMLWriter();
        $xw->openMemory();
        $xw->setIndent(true);
        $xw->setIndentString('    ');
        $xw->startDocument('1.0', 'utf-8');

        $xw->startElement('BpuBulk');
        $xw->writeAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xw->writeElement('TIN', $tin);
        $xw->startElement('ListOfBpu');

        foreach ($records as $r) {
            $cTin   = self::normalizeTin($r['npwp_lawan'] ?? '', 16) ?: str_repeat('0', 16);
            $cIdtku = self::normalizeIdtku($r['nitku_lawan'] ?? '', $cTin);
            $tgl    = !empty($r['tgl_potong']) ? date('Y-m-d', strtotime((string) $r['tgl_potong'])) : date('Y-m-d');

            $xw->startElement('Bpu');
            $xw->writeElement('TaxPeriodMonth', (string) ((int) ($r['masa_pajak'] ?? date('n', strtotime($tgl)))));
            $xw->writeElement('TaxPeriodYear', (string) ((int) ($r['tahun_pajak'] ?? date('Y', strtotime($tgl)))));
            $xw->writeElement('CounterpartTin', $cTin);
            $xw->writeElement('CounterpartName', (string) ($r['nama_lawan'] ?? ''));
            $xw->writeElement('IDPlaceOfBusinessActivityOfIncomeRecipient', $cIdtku);
            $xw->writeElement('TaxCertificate', 'Normal');
            $xw->writeElement('TaxObjectCode', trim((string) ($r['kode_objek_pajak'] ?? '24-104-01')) ?: '24-104-01');
            $xw->writeElement('TaxBase', self::formatNum($r['dpp_bruto_idr'] ?? 0));
            $xw->writeElement('Rate', self::formatNum($r['tarif_persen'] ?? 2));
            $xw->writeElement('WithheldTax', self::formatNum($r['pph_idr'] ?? 0));
            $xw->writeElement('Document', 'Invoice');
            $xw->writeElement('DocumentNumber', (string) ($r['no_dokumen_ref'] ?? '-'));
            $xw->writeElement('DocumentDate', $tgl);
            $xw->writeElement('IDPlaceOfBusinessActivity', $idtku);
            $xw->writeElement('GovEntity', 'N');
            $xw->writeElement('WithholdingDate', $tgl);
            $xw->endElement();
        }

        $xw->endElement(); // ListOfBpu
        $xw->endElement(); // BpuBulk
        $xw->endDocument();

        return $xw->outputMemory();
    }

    /**
     * Build Coretax `Bp21Bulk` XML for e-Bupot PPh Pasal 21 (Bulanan / Pegawai Tetap).
     */
    public static function buildBp21BulkXml(array $withholder, array $records)
    {
        $tin   = self::normalizeTin($withholder['npwp_16'] ?? '', 16);
        $idtku = self::normalizeIdtku($withholder['nitku_22'] ?? '', $tin);

        $xw = new XMLWriter();
        $xw->openMemory();
        $xw->setIndent(true);
        $xw->setIndentString('    ');
        $xw->startDocument('1.0', 'utf-8');

        $xw->startElement('Bp21Bulk');
        $xw->writeAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xw->writeElement('TIN', $tin);
        $xw->startElement('ListOfBp21');

        foreach ($records as $r) {
            $eTin = self::normalizeTin($r['npwp_lawan'] ?? '', 16) ?: str_repeat('0', 16);
            $tgl  = !empty($r['tgl_potong']) ? date('Y-m-d', strtotime((string) $r['tgl_potong'])) : date('Y-m-d');

            $xw->startElement('Bp21');
            $xw->writeElement('TaxPeriodMonth', (string) ((int) ($r['masa_pajak'] ?? date('n', strtotime($tgl)))));
            $xw->writeElement('TaxPeriodYear', (string) ((int) ($r['tahun_pajak'] ?? date('Y', strtotime($tgl)))));
            $xw->writeElement('EmployeeTin', $eTin);
            $xw->writeElement('EmployeeName', (string) ($r['nama_lawan'] ?? ''));
            $xw->writeElement('TaxObjectCode', trim((string) ($r['kode_objek_pajak'] ?? '21-100-01')) ?: '21-100-01');
            $xw->writeElement('GrossAmount', self::formatNum($r['dpp_bruto_idr'] ?? 0));
            $xw->writeElement('TaxRate', self::formatNum($r['tarif_persen'] ?? 0));
            $xw->writeElement('WithheldTax', self::formatNum($r['pph_idr'] ?? 0));
            $xw->writeElement('IDPlaceOfBusinessActivity', $idtku);
            $xw->writeElement('WithholdingDate', $tgl);
            $xw->endElement();
        }

        $xw->endElement(); // ListOfBp21
        $xw->endElement(); // Bp21Bulk
        $xw->endDocument();

        return $xw->outputMemory();
    }

    /**
     * Pure SPT Masa PPN summary computation (unit-testable without DB).
     */
    public static function calculateSptMasaPpn(
        array $keluaranRows,
        array $masukanRows,
        $returJualDpp = 0.0,
        $returJualPpn = 0.0,
        $returBeliDpp = 0.0,
        $returBeliPpn = 0.0
    ) {
        $out = [
            'sendiri_dpp'     => 0.0,
            'sendiri_ppn'     => 0.0,
            'pemungut_dpp'    => 0.0,
            'pemungut_ppn'    => 0.0,
            'bebas_dpp'       => 0.0,
            'bebas_ppn'       => 0.0,
            'retur_jual_dpp'  => round(max(0.0, (float) $returJualDpp), 2),
            'retur_jual_ppn'  => round(max(0.0, (float) $returJualPpn), 2),
            'net_keluaran_ppn'=> 0.0,
        ];

        foreach ($keluaranRows as $r) {
            if (strtoupper((string) ($r['status_coretax'] ?? '')) === 'CANCELLED') {
                continue;
            }
            $kode = str_pad(trim((string) ($r['kode_trx'] ?? '04')), 2, '0', STR_PAD_LEFT);
            $dpp  = round((float) ($r['dpp_idr'] ?? 0), 2);
            $ppn  = round((float) ($r['ppn_idr'] ?? 0), 2);

            if (in_array($kode, ['02', '03'], true) || !empty($r['is_dipungut_pemungut'])) {
                $out['pemungut_dpp'] = round($out['pemungut_dpp'] + $dpp, 2);
                $out['pemungut_ppn'] = round($out['pemungut_ppn'] + $ppn, 2);
            } elseif (in_array($kode, ['07', '08'], true)) {
                $out['bebas_dpp'] = round($out['bebas_dpp'] + $dpp, 2);
                $out['bebas_ppn'] = round($out['bebas_ppn'] + $ppn, 2);
            } else {
                $out['sendiri_dpp'] = round($out['sendiri_dpp'] + $dpp, 2);
                $out['sendiri_ppn'] = round($out['sendiri_ppn'] + $ppn, 2);
            }
        }
        $out['net_keluaran_ppn'] = round($out['sendiri_ppn'] - $out['retur_jual_ppn'], 2);

        $in = [
            'lokal_dpp'          => 0.0,
            'lokal_ppn'          => 0.0,
            'impor_dpp'          => 0.0,
            'impor_ppn'          => 0.0,
            'non_kredit_dpp'     => 0.0,
            'non_kredit_ppn'     => 0.0,
            'retur_beli_dpp'     => round(max(0.0, (float) $returBeliDpp), 2),
            'retur_beli_ppn'     => round(max(0.0, (float) $returBeliPpn), 2),
            'net_masukan_kredit' => 0.0,
        ];

        foreach ($masukanRows as $r) {
            if (strtoupper((string) ($r['status_coretax'] ?? '')) === 'CANCELLED') {
                continue;
            }
            $dpp    = round((float) ($r['dpp_idr'] ?? 0), 2);
            $ppn    = round((float) ($r['ppn_idr'] ?? 0), 2);
            $kredit = !isset($r['is_dikreditkan']) || (int) $r['is_dikreditkan'] === 1;
            $sumber = strtoupper((string) ($r['sumber_modul'] ?? ''));

            if (!$kredit) {
                $in['non_kredit_dpp'] = round($in['non_kredit_dpp'] + $dpp, 2);
                $in['non_kredit_ppn'] = round($in['non_kredit_ppn'] + $ppn, 2);
            } elseif ($sumber === 'LANDED_COST' || $sumber === 'PIB_IMPOR') {
                $in['impor_dpp'] = round($in['impor_dpp'] + $dpp, 2);
                $in['impor_ppn'] = round($in['impor_ppn'] + $ppn, 2);
            } else {
                $in['lokal_dpp'] = round($in['lokal_dpp'] + $dpp, 2);
                $in['lokal_ppn'] = round($in['lokal_ppn'] + $ppn, 2);
            }
        }
        $in['net_masukan_kredit'] = round($in['lokal_ppn'] + $in['impor_ppn'] - $in['retur_beli_ppn'], 2);

        $kurangLebih = round($out['net_keluaran_ppn'] - $in['net_masukan_kredit'], 2);
        $status      = abs($kurangLebih) <= 0.01 ? 'NIHIL' : ($kurangLebih > 0 ? 'KURANG_BAYAR' : 'LEBIH_BAYAR');

        return [
            'keluaran'          => $out,
            'masukan'           => $in,
            'kurang_lebih_bayar'=> $kurangLebih,
            'status'            => $status,
        ];
    }
}
