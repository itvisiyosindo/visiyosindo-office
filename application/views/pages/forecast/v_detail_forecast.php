<header class="page-header">
	<h2><i class="icons icon-layers"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span><?= $page_desc ?></span></li>
		</ol>
	</div>
</header>

<div class="row">
	<div class="col">
        <input type="hidden" id="from_indent_ids" value="<?= !empty($linked_indent_ids) ? htmlspecialchars(implode(',', $linked_indent_ids)) : '' ?>">

        <?php if (!empty($linked_indents)): ?>
        <div class="alert alert-info py-2 px-3 mb-3" style="border-left:4px solid #2563eb; font-size:13px;">
            <div class="font-weight-bold mb-1">
                <i class="fas fa-link mr-1"></i> Terhubung dengan <?= count($linked_indents) ?> PO Indent (otomatis terisi di tabel bawah, jangan dihitung ganda):
            </div>
            <ul class="mb-0 pl-3">
                <?php foreach ($linked_indents as $li): ?>
                    <li>
                        <strong><?= htmlspecialchars($li->kode_indent) ?></strong> — <?= htmlspecialchars($li->nama_customer) ?>:
                        <strong><?= htmlspecialchars($li->nama_barang) ?></strong> (Qty: <?= (int) $li->qty ?>)
                        <?= !empty($li->no_po_customer) ? ' [PO: ' . htmlspecialchars($li->no_po_customer) . ']' : '' ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="form-group mb-3" style="max-width: 650px;">
            <label for="link_lampiran" class="font-weight-bold mb-1">
                <i class="fas fa-link"></i> Link Lampiran <small class="text-muted font-weight-normal">(opsional)</small>
            </label>
            <input type="url" id="link_lampiran" name="link_lampiran" class="form-control" placeholder="https://drive.google.com/...">
        </div>

        <div class="table-responsive">
          <div class="d-flex justify-content-between align-items-center mb-2">
                <h4 class="mb-0">
                    Detail Barang Forecast <strong>(Kategori <?= $nama_kategori ?>)</strong>
                </h4>
                <input type="hidden" class="id_kategori" value="<?= $id_kategori ?>">

                <!-- Input pencarian di kanan -->
                <div class="input-group" style="width: 250px;">
                <span class="input-group-text">
                        <i class="fa fa-search"></i>
                    </span>
                    <input type="text" id="searchNamaBarang" class="form-control" placeholder="Cari Nama Barang...">
                    
                </div>
            </div>


            <table class="table table-bordered table-striped text-center" id="tabel-forecast">
                <thead class="table-dark">
                    <tr>
                        <th>No</th>
                        <th hidden>ID Barang</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                        <th>Terjual <?= date('Y') - 1 ?></th>
                        <th>Terjual <?= date('Y') ?></th>
                        <th>Total Stok</th>
                        <th>Demo</th>
                        <th>Barang Customer</th>
                        <th>Permintaan PO</th>
                        <th>Keterangan PO</th>
                        <th style="min-width:270px;">Permintaan Marketing / Stok</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    $init_total_po = 0;
                    if (!empty($data_forecast)) {
                        foreach ($data_forecast as $row) {
                            $isFromIndent = !empty($row->is_from_indent);
                            $prefillQty   = isset($row->prefill_permintaan) && $row->prefill_permintaan !== '' ? (int) $row->prefill_permintaan : '';
                            $prefillKet   = isset($row->prefill_keterangan) ? (string) $row->prefill_keterangan : '';
                            $init_total_po += ($prefillQty !== '' ? (int) $prefillQty : 0);
                        ?>
                            <tr class="<?= $isFromIndent ? 'table-warning' : '' ?>">
                                <td class="align-middle"><?= $no++ ?></td>
                                <td hidden>
                                    <input type="hidden" class="id_barang" value="<?= (int) $row->id_barang ?>">
                                </td>
                                <td class="nama_barang align-middle text-left" data-raw-name="<?= htmlspecialchars($row->nama_barang, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($row->nama_barang) ?>
                                    <?php if ($isFromIndent): ?>
                                        <div><span class="badge badge-primary" style="font-size:10px;">PO Indent</span></div>
                                    <?php endif; ?>
                                </td>
                                <td class="satuan align-middle"><?= htmlspecialchars($row->nama_satuan) ?></td>
                                <td class="terjual_lalu align-middle"><?= $row->terjual_tahun_lalu ?></td>
                                <td class="terjual_ini align-middle"><?= $row->terjual_tahun_ini ?></td>
                                <td class="stok align-middle"><?= $row->jual_stok ?></td>
                                <td class="demo align-middle"><?= $row->demo_stok ?></td>
                                <td class="customer align-middle"><?= $row->barang_customer_stok ?></td>
                                <td class="align-middle">
                                    <input type="number" min="0" class="form-control form-control-sm permintaan-po text-center" style="min-width:75px;" placeholder="0" value="<?= htmlspecialchars((string) $prefillQty, ENT_QUOTES, 'UTF-8') ?>">
                                </td>
                                <td class="align-middle">
                                    <input type="text" class="form-control form-control-sm keterangan" style="min-width:150px;" placeholder="Keterangan PO" value="<?= htmlspecialchars($prefillKet, ENT_QUOTES, 'UTF-8') ?>">
                                </td>
                                <td class="align-middle text-left">
                                    <div class="marketing-list"></div>
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-add-mkt mt-1" title="Tambah baris permintaan marketing / stok untuk barang ini">
                                        <i class="fas fa-plus mr-1"></i> Tambah
                                    </button>
                                </td>
                                <td class="align-middle">
                                    <span class="badge badge-dark row-total-qty" style="font-size:12.5px;"><?= $prefillQty !== '' ? (int) $prefillQty : 0 ?></span>
                                </td>
                                <td class="text-center align-middle">
                                    <button type="button" class="btn btn-sm btn-danger btn-hapus">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                    <?php } 
                    } else { ?>
                        <tr>
                            <td colspan="14" class="text-center">Tidak ada data ditemukan</td>
                        </tr>
                    <?php } ?>
                </tbody>
                <?php if (!empty($data_forecast)): ?>
                <tfoot>
                    <tr class="table-secondary font-weight-bold">
                        <td colspan="8" class="text-right"><strong>Total :</strong></td>
                        <td><strong id="grand-total-po"><?= $init_total_po ?></strong></td>
                        <td></td>
                        <td class="text-left small">Total Marketing: <strong id="grand-total-mkt">0</strong></td>
                        <td><span class="badge badge-primary" id="grand-total-all" style="font-size:13px;"><?= $init_total_po ?></span></td>
                        <td></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>

        <div class="mt-3 d-flex justify-content-between">
            <button type="button" onclick="goBack()" class="btn btn-secondary btn-clear-form">
                <i class="fa fa-arrow-left"></i> Kembali
            </button>

            <button type="button" id="btn-simpan" class="btn btn-success">
                <i class="fa fa-save"></i> Simpan Draft
            </button>
        </div>

    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {

    function buildMarketingRowHtml() {
        return '<div class="d-flex align-items-center mb-1 mkt-item-row" style="gap:4px;">' +
            '<input type="number" min="1" class="form-control form-control-sm mkt-qty text-center" style="width:68px; flex-shrink:0;" placeholder="Qty">' +
            '<input type="text" class="form-control form-control-sm mkt-ket" placeholder="Ket. stok / marketing...">' +
            '<button type="button" class="btn btn-xs btn-outline-danger btn-del-mkt" title="Hapus baris"><i class="fas fa-times"></i></button>' +
            '</div>';
    }

    function recalcForecastTotals() {
        var grandPo = 0, grandMkt = 0;
        $('#tabel-forecast tbody tr').each(function () {
            var row = $(this);
            if (row.find('.id_barang').length === 0) return;
            var poQty = Math.max(0, parseInt(row.find('.permintaan-po').val(), 10) || 0);
            var mktQty = 0;
            row.find('.mkt-qty').each(function () {
                mktQty += Math.max(0, parseInt($(this).val(), 10) || 0);
            });
            var rowTotal = poQty + mktQty;
            row.find('.row-total-qty').text(rowTotal);
            grandPo += poQty;
            grandMkt += mktQty;
        });
        $('#grand-total-po').text(grandPo);
        $('#grand-total-mkt').text(grandMkt);
        $('#grand-total-all').text(grandPo + grandMkt);
    }

    // Tambah sub-baris Permintaan Marketing / Stok di dalam baris barang yang sama
    $(document).on('click', '.btn-add-mkt', function() {
        var list = $(this).closest('td').find('.marketing-list');
        var $added = $(buildMarketingRowHtml());
        list.append($added);
        $added.find('.mkt-qty').focus();
    });

    $(document).on('click', '.btn-del-mkt', function() {
        $(this).closest('.mkt-item-row').remove();
        recalcForecastTotals();
    });

    $(document).on('input', '.permintaan-po, .mkt-qty', recalcForecastTotals);

    // Hapus baris
    $(document).on('click', '.btn-hapus', function() {
        $(this).closest('tr').remove();
        recalcForecastTotals();
    });

    // Filter pencarian berdasarkan nama barang
    $('#searchNamaBarang').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $('#tabel-forecast tbody tr').filter(function() {
            $(this).toggle($(this).find('.nama_barang').text().toLowerCase().indexOf(value) > -1)
        });
    });

    // SIMPAN
    $('#btn-simpan').click(function () {
        var details = [];
        var invalidMktMsg = '';

        $('#tabel-forecast tbody tr').each(function () {
            var row = $(this);

            if (row.find('.id_barang').length > 0) {
                var namaCell = row.find('.nama_barang');
                var namaRaw = namaCell.attr('data-raw-name') || namaCell.text().trim();
                var poQty = Math.max(0, parseInt(row.find('.permintaan-po').val(), 10) || 0);
                var mktItems = [];
                row.find('.mkt-item-row').each(function () {
                    var q = Math.max(0, parseInt($(this).find('.mkt-qty').val(), 10) || 0);
                    var k = ($(this).find('.mkt-ket').val() || '').trim();
                    if (k !== '' && q <= 0 && !invalidMktMsg) {
                        invalidMktMsg = 'Qty tambahan marketing pada "' + namaRaw + '" harus diisi (> 0) atau hapus baris tersebut.';
                    }
                    if (q > 0) {
                        mktItems.push({ qty: q, keterangan: k });
                    }
                });
                details.push({
                    id_barang: row.find('.id_barang').val(),
                    nama_barang: namaRaw,
                    satuan: row.find('.satuan').text().trim(),
                    terjual_tahun_lalu: row.find('.terjual_lalu').text().trim(),
                    terjual_tahun_ini: row.find('.terjual_ini').text().trim(),
                    total_stok: row.find('.stok').text().trim(),
                    demo_stok: row.find('.demo').text().trim(),
                    barang_customer_stok: row.find('.customer').text().trim(),
                    permintaan_po: poQty,
                    keterangan: row.find('.keterangan').val(),
                    marketing_items: mktItems
                });
            }
        });

        if (invalidMktMsg) {
            Swal.fire('Perhatian', invalidMktMsg, 'warning');
            return;
        }

        if (details.length === 0) {
            Swal.fire('Oops', 'Tidak ada data untuk disimpan!', 'warning');
            return;
        }

        Swal.fire({
            title: 'Simpan Draft Pengajuan Forecast?',
            text: "Data forecast akan disimpan ke database",
            type: 'question',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Simpan',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed || result.value) {
                $.ajax({
                    method: 'POST',
                    url: "<?= base_url('forecast/save_detail') ?>",
                    dataType: 'JSON',
                    data: {
                        id_kategori: $('.id_kategori').val(),
                        link_lampiran: $('#link_lampiran').val().trim(),
                        indent_ids: $('#from_indent_ids').val() || '',
                        csrf_token: (typeof token !== 'undefined' ? token : ''),
                        details_json: JSON.stringify(details)
                    },
                    success: function (res) {
                        if(res.status === 'success'){
                            Swal.fire('Berhasil', res.message, 'success').then(() => {
                                window.location.href = "<?= base_url('forecast/show/detail_data') ?>/" 
                                                        + res.id_kategori + "/" + res.id_forecast;
                            });
                        } else {
                            Swal.fire('Gagal', res.message || 'Terjadi kesalahan saat menyimpan.', 'error');
                        }
                    },
                    error: function () {
                        Swal.fire('Error', 'Tidak dapat menghubungi server.', 'error');
                    }
                });
            }
        });
    });

    recalcForecastTotals();
});

function goBack() {
    window.history.back();
}
</script>
