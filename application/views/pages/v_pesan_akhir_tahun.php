<?php
/**
 * Pesan akhir tahun, muncul di halaman absen setelah absen pulang tersimpan.
 *
 * Hanya membaca data absen yang sudah diambil halaman, jadi tidak ikut campur
 * dalam proses absen. Tahun depan cukup ganti tanggal dan teks di bawah.
 * 1 Januari ikut dihitung untuk shift malam yang pulang pagi.
 */
$patTanggal = ['2026-12-31', '2027-01-01'];

if (!in_array(date('Y-m-d'), $patTanggal, true)) {
    return;
}
if (!isset($data_absen[0]->type_absen) || $data_absen[0]->type_absen !== 'keluar') {
    return;
}

$patNama  = htmlspecialchars(trim((string) sessNama()), ENT_QUOTES, 'UTF-8');
$patKunci = 'pesan_akhir_tahun_2026_' . (int) sessPenggunaId();
?>
<style>
    #pesan-akhir-tahun { position: fixed; inset: 0; z-index: 20000; display: flex; padding: 16px; overflow-y: auto; background: rgba(15, 23, 42, .65); }
    #pesan-akhir-tahun[hidden] { display: none; }
    #pesan-akhir-tahun .pat-kartu { width: 100%; max-width: 420px; margin: auto; overflow: hidden; border-radius: 16px; background: #fff; box-shadow: 0 20px 50px rgba(0, 0, 0, .3); text-align: center; }
    #pesan-akhir-tahun .pat-atas { padding: 26px 20px 22px; background: #12326b; color: #fff; }
    #pesan-akhir-tahun .pat-ikon { font-size: 42px; line-height: 1.2; }
    #pesan-akhir-tahun h3 { margin: 8px 0 0; color: #fff; font-size: 22px; font-weight: 700; line-height: 1.3; }
    #pesan-akhir-tahun .pat-isi { padding: 22px 24px 24px; color: #334155; font-size: 15px; line-height: 1.6; }
    #pesan-akhir-tahun .pat-isi p { margin: 0 0 12px; }
    #pesan-akhir-tahun button { width: 100%; margin-top: 6px; padding: 12px; border: 0; border-radius: 10px; background: #155eef; color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; }
</style>
<div id="pesan-akhir-tahun" role="dialog" aria-modal="true" aria-labelledby="pat-judul" hidden>
    <div class="pat-kartu">
        <div class="pat-atas">
            <div class="pat-ikon" aria-hidden="true">&#127878;</div>
            <h3 id="pat-judul">Selamat Tahun Baru 2027!</h3>
        </div>
        <div class="pat-isi">
            <p><strong>Halo<?= $patNama !== '' ? ', ' . $patNama : '' ?>!</strong></p>
            <p>Absen pulangmu sudah tercatat. Terima kasih untuk kerja keras dan kebersamaanmu sepanjang 2026.</p>
            <p>Selamat beristirahat dan berkumpul dengan orang-orang tersayang. Semoga 2027 membawa kesehatan, kebahagiaan, dan rezeki yang lancar untukmu dan keluarga.</p>
            <p>Hati-hati di jalan, sampai jumpa di tahun baru!</p>
            <button type="button">Terima kasih</button>
        </div>
    </div>
</div>
<script>
(function() {
    var kunci = <?= json_encode($patKunci) ?>;
    var pesan = document.getElementById('pesan-akhir-tahun');

    // localStorage bisa diblokir browser; pesan tetap tampil kalau begitu.
    try {
        if (localStorage.getItem(kunci)) return;
    } catch (e) {}

    function tutup() {
        pesan.hidden = true;
        document.removeEventListener('keydown', saatEsc);
        try { localStorage.setItem(kunci, '1'); } catch (e) {}
    }

    function saatEsc(e) {
        if (e.key === 'Escape') tutup();
    }

    document.body.appendChild(pesan);
    pesan.hidden = false;
    pesan.querySelector('button').addEventListener('click', tutup);
    document.addEventListener('keydown', saatEsc);
    pesan.querySelector('button').focus();
})();
</script>
