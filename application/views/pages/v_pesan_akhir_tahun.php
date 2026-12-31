<?php
/**
 * Pesan akhir tahun, muncul di halaman absen setelah absen pulang tersimpan.
 * VISION menyodorkan kado dulu; ucapan baru terbuka setelah kadonya dipencet.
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
    #pesan-akhir-tahun { position: fixed; inset: 0; z-index: 20000; display: flex; padding: 16px; overflow-y: auto; background: rgba(15, 23, 42, .85); }
    #pesan-akhir-tahun[hidden], #pesan-akhir-tahun [hidden] { display: none; }
    #pesan-akhir-tahun .pat-kado { margin: auto; padding: 20px; border: 0; background: none; color: #fff; font: inherit; text-align: center; cursor: pointer; animation: pat-muncul .45s ease-out; }
    #pesan-akhir-tahun .pat-kado .pat-ikon { font-size: 120px; }
    #pesan-akhir-tahun .pat-kado .pat-ikon .vision-3d-canvas { width: 280px; height: 280px; }
    #pesan-akhir-tahun .pat-kado strong { display: block; margin-top: 8px; font-size: 20px; line-height: 1.3; }
    #pesan-akhir-tahun .pat-ajakan { display: inline-block; margin-top: 14px; padding: 10px 22px; border-radius: 999px; background: #155eef; font-size: 15px; font-weight: 600; }
    #pesan-akhir-tahun .pat-kado:focus { outline: none; }
    #pesan-akhir-tahun .pat-kado:focus-visible .pat-ajakan { box-shadow: 0 0 0 3px rgba(255, 255, 255, .85); }
    #pesan-akhir-tahun .pat-kartu { width: 100%; max-width: 420px; margin: auto; overflow: hidden; border-radius: 16px; background: #fff; box-shadow: 0 20px 50px rgba(0, 0, 0, .3); text-align: center; animation: pat-muncul .35s ease-out; }
    #pesan-akhir-tahun .pat-atas { padding: 20px 20px 22px; background: #12326b; color: #fff; }
    #pesan-akhir-tahun .pat-ikon { font-size: 42px; line-height: 1.2; }
    #pesan-akhir-tahun .pat-ikon .vision-3d-canvas { width: 150px; height: 150px; margin: 0 auto; }
    #pesan-akhir-tahun h3 { margin: 8px 0 0; color: #fff; font-size: 22px; font-weight: 700; line-height: 1.3; }
    #pesan-akhir-tahun .pat-isi { padding: 22px 24px 24px; color: #334155; font-size: 15px; line-height: 1.6; }
    #pesan-akhir-tahun .pat-isi p { margin: 0 0 12px; }
    #pesan-akhir-tahun .pat-isi button { width: 100%; margin-top: 6px; padding: 12px; border: 0; border-radius: 10px; background: #155eef; color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; }
    @keyframes pat-muncul { from { opacity: 0; transform: translateY(24px) scale(.9); } }
    @media (prefers-reduced-motion: reduce) { #pesan-akhir-tahun * { animation: none !important; } }
</style>
<div id="pesan-akhir-tahun" role="dialog" aria-modal="true" aria-labelledby="pat-ajakan" hidden>
    <button type="button" class="pat-kado">
        <span class="pat-ikon" aria-hidden="true">&#127873;</span>
        <strong id="pat-ajakan">VISION punya hadiah untukmu!</strong>
        <span class="pat-ajakan">Ketuk kadonya</span>
    </button>
    <div class="pat-kartu" hidden>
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
    var kado = pesan.querySelector('.pat-kado');
    var kartu = pesan.querySelector('.pat-kartu');
    var tombolTutup = kartu.querySelector('button');
    var bot = null, rumahBot = null, jadwalGerak = null;

    // localStorage bisa diblokir browser; pesan tetap tampil kalau begitu.
    try {
        if (localStorage.getItem(kunci)) return;
    } catch (e) {}

    // Pinjam bot VISION dari pojok halaman selama pesan terbuka.
    // Kalau bot gagal dimuat, gambar kado dan kembang api tetap dipakai.
    function pinjamBot() {
        if (bot || pesan.hidden || typeof window.playVisionAnim !== 'function') return;
        bot = document.getElementById('vision3dCanvas');
        if (!bot) return;
        rumahBot = bot.parentNode;
        pasangBot();
    }

    // Taruh bot di langkah yang sedang tampil: kado atau kartu ucapan.
    function pasangBot() {
        if (!bot) return;
        var saatKado = !kado.hidden;
        var ikon = (saatKado ? kado : kartu).querySelector('.pat-ikon');
        var gerak = saatKado ? ['angguk', 'lompat'] : ['lompat', 'lambai', 'putar'];
        var giliran = 0;
        ikon.textContent = '';
        ikon.appendChild(bot);
        window.syncVisionCanvasSize();
        window.setVisionHadiah(saatKado);
        window.playVisionAnim(saatKado ? 'angguk' : 'lambai');
        clearInterval(jadwalGerak);
        jadwalGerak = setInterval(function() {
            window.playVisionAnim(gerak[giliran++ % gerak.length]);
        }, 3500);
    }

    function bukaKado() {
        kado.hidden = true;
        kartu.hidden = false;
        pesan.setAttribute('aria-labelledby', 'pat-judul');
        pasangBot();
        tombolTutup.focus();
    }

    function kembalikanBot() {
        clearInterval(jadwalGerak);
        if (!bot) return;
        window.setVisionHadiah(false);
        rumahBot.appendChild(bot);
        window.syncVisionCanvasSize();
    }

    function tungguBot() {
        // Foto profil VISION baru terisi setelah model 3D selesai dimuat.
        var foto = document.getElementById('visionHeaderPortrait');
        if (!foto) return;
        if (foto.getAttribute('src') && foto.complete) pinjamBot();
        foto.addEventListener('load', pinjamBot);
    }

    function tutup() {
        pesan.hidden = true;
        kembalikanBot();
        document.removeEventListener('keydown', saatEsc);
        // Kado yang belum dibuka akan ditawarkan lagi saat halaman dimuat ulang.
        if (kartu.hidden) return;
        try { localStorage.setItem(kunci, '1'); } catch (e) {}
    }

    function saatEsc(e) {
        if (e.key === 'Escape') tutup();
    }

    document.body.appendChild(pesan);
    pesan.hidden = false;
    kado.addEventListener('click', bukaKado);
    tombolTutup.addEventListener('click', tutup);
    document.addEventListener('keydown', saatEsc);
    kado.focus();
    document.addEventListener('DOMContentLoaded', tungguBot);
})();
</script>
