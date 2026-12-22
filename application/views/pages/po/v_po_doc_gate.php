<?php
defined('BASEPATH') or exit('No direct script access allowed');
$noPoLabel = !empty($po->no_po) ? $po->no_po : ($po->kode_masuk ?? ('#' . (int)($po->id_po ?? 0)));
$custLabel = !empty($po->nama_customer) ? $po->nama_customer : ($po->master_nama_customer ?? '-');
$salesLabel = !empty($po->nama_sales) ? $po->nama_sales : '-';
$isKhusus  = (($tier ?? 'umum') === 'khusus');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Dokumen <?= htmlspecialchars($doc_label ?? 'Invoice/PI') ?> - PT Visi Yosindo Medikal</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #0284c7 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #1e293b;
        }
        .gate-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.35);
            overflow: hidden;
        }
        .gate-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 22px 24px 18px;
        }
        .gate-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 999px;
            margin-bottom: 10px;
        }
        .gate-badge-khusus { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .gate-badge-umum   { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .gate-title { margin: 0 0 4px; font-size: 19px; font-weight: 700; color: #0f172a; }
        .gate-sub { margin: 0; font-size: 13px; color: #64748b; }
        .gate-body { padding: 22px 24px 24px; }
        .meta-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 18px;
            font-size: 13px;
        }
        .meta-row { display: flex; justify-content: space-between; gap: 12px; padding: 3px 0; }
        .meta-key { color: #64748b; }
        .meta-val { font-weight: 600; color: #0f172a; text-align: right; }
        .alert-err {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            border-radius: 10px;
            padding: 11px 13px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .alert-warn {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            border-radius: 10px;
            padding: 11px 13px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #334155; }
        input[type="password"], input[type="text"] {
            width: 100%;
            padding: 11px 44px 11px 13px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 15px;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }
        input[type="password"]:focus, input[type="text"]:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .pw-wrap { position: relative; }
        .pw-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: 0;
            color: #64748b;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            padding: 4px 6px;
        }
        .pw-toggle:hover { color: #0f172a; }
        .btn-row { display: flex; gap: 10px; margin-top: 16px; }
        .btn {
            flex: 1;
            border: 0;
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
        }
        .btn-primary { background: #1d4ed8; color: #fff; }
        .btn-primary:hover { background: #1e40af; }
        .btn-secondary { background: #e2e8f0; color: #0f172a; }
        .btn-secondary:hover { background: #cbd5e1; }
        .gate-foot {
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
            padding: 0 24px 18px;
        }
    </style>
</head>
<body>
    <div class="gate-card">
        <div class="gate-header">
            <span class="gate-badge <?= $isKhusus ? 'gate-badge-khusus' : 'gate-badge-umum' ?>">
                <?= $isKhusus ? '🔒 Password Khusus' : '🔐 Password Dokumen' ?>
            </span>
            <h1 class="gate-title">Buka <?= htmlspecialchars($doc_label ?? 'Dokumen') ?></h1>
            <p class="gate-sub">Masukkan password untuk melihat atau mengunduh dokumen.</p>
        </div>

        <div class="gate-body">
            <div class="meta-box">
                <div class="meta-row"><span class="meta-key">No. PO</span><span class="meta-val"><?= htmlspecialchars($noPoLabel) ?></span></div>
                <div class="meta-row"><span class="meta-key">Customer</span><span class="meta-val"><?= htmlspecialchars($custLabel) ?></span></div>
                <div class="meta-row"><span class="meta-key">Marketing</span><span class="meta-val"><?= htmlspecialchars($salesLabel) ?></span></div>
                <div class="meta-row"><span class="meta-key">Kategori</span><span class="meta-val"><?= htmlspecialchars($tier_label ?? '-') ?></span></div>
            </div>

            <?php if (!empty($error_msg)): ?>
                <div class="alert-err"><?= htmlspecialchars($error_msg) ?></div>
            <?php endif; ?>

            <?php if (!empty($is_blocked)): ?>
                <div class="btn-row">
                    <a href="<?= base_url('po_system') ?>" class="btn btn-secondary">Kembali ke Daftar PO</a>
                </div>
            <?php elseif (empty($is_configured)): ?>
                <div class="alert-warn">
                    Password untuk kategori <b><?= htmlspecialchars($tier_label ?? '-') ?></b> belum diatur oleh Admin/Finance. Silakan hubungi Finance/Admin untuk mengatur password di menu Daftar PO Masuk.
                </div>
            <?php else: ?>
                <form method="post" action="<?= base_url('po_system/akses_dokumen/' . urlencode($jenis) . '/' . urlencode($id_encrypted)) ?>">
                    <label for="doc_password">Password Dokumen</label>
                    <div class="pw-wrap">
                        <input type="password" id="doc_password" name="doc_password" required autofocus autocomplete="off" placeholder="Masukkan password...">
                        <button type="button" class="pw-toggle" id="btnToggleGatePass" aria-label="Lihat Password">Lihat</button>
                    </div>
                    <div class="btn-row">
                        <button type="submit" name="download" value="0" class="btn btn-primary">Buka Dokumen</button>
                        <button type="submit" name="download" value="1" class="btn btn-secondary">Download</button>
                    </div>
                </form>
                <script>
                    (function() {
                        var btn = document.getElementById('btnToggleGatePass');
                        var inp = document.getElementById('doc_password');
                        if (btn && inp) {
                            btn.addEventListener('click', function() {
                                var isPw = inp.type === 'password';
                                inp.type = isPw ? 'text' : 'password';
                                btn.textContent = isPw ? 'Tutup' : 'Lihat';
                            });
                        }
                    })();
                </script>
            <?php endif; ?>
        </div>

        <div class="gate-foot">PT Visi Yosindo Medikal &bull; Akses Terproteksi Password</div>
    </div>
</body>
</html>
