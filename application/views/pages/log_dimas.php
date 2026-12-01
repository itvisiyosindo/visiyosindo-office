<header class="page-header">
    <h2><i class="icons icon-notebook"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
    <div class="right-wrapper text-left"><ol class="breadcrumbs"><li><span><?= $page_desc ?></span></li></ol></div>
</header>

<?php if ($this->session->flashdata('log_dimas_err')) { ?>
    <div class="alert alert-danger"><?= html_escape($this->session->flashdata('log_dimas_err')) ?></div>
<?php } ?>

<section class="card">
    <header class="card-header">
        <button class="btn btn-primary btn-sm" onclick="logDimasForm()"><i class="fa fa-plus"></i> Tambah Log</button>
    </header>
    <div class="card-body">
        <table class="table table-bordered table-striped mb-0">
            <thead><tr><th>Tanggal</th><th>Judul</th><th>Deskripsi</th><th>Status</th><th width="120">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r) { ?>
                <tr>
                    <td><?= date('d M Y', strtotime($r->tanggal)) ?></td>
                    <td><?= html_escape($r->judul) ?></td>
                    <td><?= nl2br(html_escape($r->deskripsi)) ?></td>
                    <td><?= html_escape($r->status) ?></td>
                    <td>
                        <button class="btn btn-warning btn-xs" onclick='logDimasForm(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG) ?>)'><i class="fa fa-edit"></i></button>
                        <form method="post" action="<?= base_url('log_dimas/delete/' . (int)$r->id) ?>" class="d-inline" onsubmit="return confirm('Hapus log ini?')">
                            <button class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal fade" id="logDimasModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= base_url('log_dimas/save') ?>" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Log Kerja</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="ld_id">
                <div class="form-group"><label>Tanggal</label><input type="date" name="tanggal" id="ld_tanggal" class="form-control" required></div>
                <div class="form-group"><label>Judul</label><input type="text" name="judul" id="ld_judul" class="form-control" required></div>
                <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" id="ld_deskripsi" rows="4" class="form-control"></textarea></div>
                <div class="form-group"><label>Status</label>
                    <select name="status" id="ld_status" class="form-control">
                        <?php foreach ($status_list as $s) { ?><option><?= $s ?></option><?php } ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<script>
function logDimasForm(r) {
    r = r || {id: '', tanggal: '<?= date('Y-m-d') ?>', judul: '', deskripsi: '', status: 'Rencana'};
    ['id', 'tanggal', 'judul', 'deskripsi', 'status'].forEach(function (k) { document.getElementById('ld_' + k).value = r[k]; });
    $('#logDimasModal').modal('show');
}
</script>
