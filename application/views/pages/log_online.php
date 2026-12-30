<header class="page-header">
    <h2><i class="fas fa-broadcast-tower"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= $page_desc ?></span></li>
        </ol>
    </div>
</header>

<div class="row">
    <div class="col-12">
        <section class="card">
            <header class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="card-title mb-0">Akun Sedang Online (<span id="online_count">0</span>)</h2>
                    <small class="text-muted">Auto-refresh setiap 10 detik • Update terakhir: <span id="last_sync">-</span></small>
                </div>
                <div class="d-flex align-items-center" style="gap:8px;">
                    <select id="filter_minutes" class="form-control form-control-sm" style="width:auto;">
                        <option value="5">Aktif 5 menit terakhir</option>
                        <option value="15" selected>Aktif 15 menit terakhir</option>
                        <option value="30">Aktif 30 menit terakhir</option>
                        <option value="60">Aktif 1 jam terakhir</option>
                    </select>
                    <button type="button" id="btn_refresh_online" class="btn btn-sm btn-primary">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
            </header>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th width="45" class="text-center">#</th>
                                <th>Nama Karyawan</th>
                                <th>Jabatan</th>
                                <th>Menu / Halaman Dibuka</th>
                                <th>URL</th>
                                <th class="text-center">IP Address</th>
                                <th class="text-center">Terakhir Aktif</th>
                            </tr>
                        </thead>
                        <tbody id="online_tbody">
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Memuat data...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function esc(str) {
        return $('<div>').text(str || '-').html();
    }

    function loadOnlineUsers() {
        var minutes = $('#filter_minutes').val() || 15;
        $.getJSON('<?= base_url('log/online_data') ?>', { minutes: minutes }, function(res) {
            if (!res || res.status !== 'success') return;
            var rows = res.data || [];
            $('#online_count').text(rows.length);
            $('#last_sync').text(res.server_time || '-');

            if (rows.length === 0) {
                $('#online_tbody').html('<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada akun yang aktif pada rentang waktu ini.</td></tr>');
                return;
            }

            var html = '';
            rows.forEach(function(r, idx) {
                var url = r.current_url || '';
                html += '<tr>'
                    + '<td class="text-center">' + (idx + 1) + '</td>'
                    + '<td><span class="badge badge-success mr-1">Online</span> <strong>' + esc(r.nama || ('ID #' + r.pengguna_id)) + '</strong></td>'
                    + '<td>' + esc(r.jabatan || '-') + '</td>'
                    + '<td><span class="badge badge-info">' + esc(r.current_page || '-') + '</span></td>'
                    + '<td><a href="<?= base_url() ?>' + esc(url) + '" target="_blank"><code>/' + esc(url) + '</code></a></td>'
                    + '<td class="text-center"><code>' + esc(r.ip_address || '-') + '</code></td>'
                    + '<td class="text-center">' + esc(r.last_activity || '-') + '</td>'
                    + '</tr>';
            });
            $('#online_tbody').html(html);
        });
    }

    loadOnlineUsers();
    $('#btn_refresh_online').on('click', loadOnlineUsers);
    $('#filter_minutes').on('change', loadOnlineUsers);
    setInterval(function() {
        if (!document.hidden) loadOnlineUsers();
    }, 20000);
});
</script>
