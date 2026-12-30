<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Ai_assistant extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('md_dashboard');
        $this->load->model('md_audit_system');
    }

    public function ask()
    {
        grantAccessFor('all');
        $userId = (int)sessPenggunaId();
        $nama   = (string)sessNama();
        $q      = trim((string)$this->input->post('question', TRUE));

        if ($q === '') {
            $this->_json('local', 'Silakan ketik pertanyaan Anda terlebih dahulu.');
            return;
        }

        $ql = mb_strtolower($q, 'UTF-8');

        // Sapaan, terima kasih, dan obrolan santai hanya dijawab otomatis kalau pesannya memang pendek,
        // supaya "Pagi, sisa cuti saya berapa?" tidak berhenti di sapaan.
        $kata   = preg_split('/[^\p{L}\p{N}]+/u', $ql, -1, PREG_SPLIT_NO_EMPTY);
        $pendek = count($kata) <= 4;
        $sapaan = ['halo','hai','hi','hello','selamat','pagi','siang','sore','malam','assalamualaikum','vision','kak','min'];
        $hanyaSapaan = !empty($kata) && count(array_diff($kata, $sapaan)) === 0;

        // 0. Sapaan & Identitas VISION (0 Token)
        if ($hanyaSapaan) {
            $this->_json('local', "Hai <strong>{$nama}</strong>! 👋 Semangat ya kerjaannya hari ini! Ada yang bisa <strong>VISION</strong> bantu?");
            return;
        }
        if (preg_match('/\b(siapa (kamu|vision|namamu)|(kamu|vision) (ini )?(siapa|apa)|nama kamu|kamu bisa apa|bisa bantu apa)\b/u', $ql)) {
            $this->_json('local', "Kenalin, aku <strong>VISION</strong> — asisten virtualnya teman-teman VYM! 😊 Kamu bisa tanya aku soal <em>sisa cuti</em>, <em>status CAPA</em>, <em>cara ajukan izin</em>, <em>absen luar radius</em>, <em>job tiket</em>, sampai kontak PIC HRD/GA/IT!");
            return;
        }
        if ($pendek && preg_match('/\b(makasih|terima kasih|thanks|thank you|oke|ok|siap)\b/i', $ql)) {
            $this->_json('local', "Sama-sama, <strong>{$nama}</strong>! 🙌 Lancar terus ya kerjaannya. Kalau butuh apa-apa, colek aja aku lagi!");
            return;
        }

        // 1. Sisa Cuti & Kuota Cuti (0 Token)
        if (strpos($ql, 'cuti') !== false) {
            if (strpos($ql, 'ditolak') !== false || strpos($ql, 'kuota') !== false || strpos($ql, 'penuh') !== false) {
                $this->_json('local', "Jadi gini, aturan cuti tahunan kita maksimal <strong>2 orang per hari</strong> dan harus dari <strong>divisi yang berbeda</strong> ya. Kalau tanggalnya udah penuh atau ada rekan satu divisi yang duluan cuti di tanggal itu, sistem bakal otomatis nolak. Coba pilih tanggal lain ya! 📅");
                return;
            }
            $pemerintah = 8;
            $sisaBase   = 12 - $pemerintah;
            $totalCuti  = (int)$this->md_dashboard->countCutiTahunan($userId);
            $masaKerja  = $this->md_dashboard->getMasaKerjaKategori($userId);

            if ($masaKerja == 'A') {
                $sisa = ($sisaBase + 2) - $totalCuti;
                $info = "Sisa cuti tahunan kamu untuk tahun " . date('Y') . " masih ada <strong>{$sisa} hari</strong> nih (masa kerja > 5 tahun). Lumayan buat healing! 🌴";
            } elseif ($masaKerja == 'B') {
                $sisa = $sisaBase - $totalCuti;
                $info = "Sisa cuti tahunan kamu untuk tahun " . date('Y') . " ada <strong>{$sisa} hari</strong> ya (masa kerja > 1 tahun).";
            } else {
                $info = "Wah, saat ini kamu belum punya jatah cuti tahunan nih (masa kerja < 1 tahun atau tanggal kontrak belum terdata).";
            }
            $info .= "<br><small class='text-muted'>Kalau mau ajukan, langsung ke: <em>Helpdesk → Surat - Menyurat → Daftar Pengajuan → Cuti Tahunan</em>.</small>";
            $this->_json('local', $info);
            return;
        }

        // 2. Backup Pekerjaan & Persetujuan Atasan (0 Token)
        if (strpos($ql, 'backup') !== false || strpos($ql, 'atasan') !== false || strpos($ql, 'mengetahui') !== false) {
            $this->_json('local', "Biar kerjaan tetap aman saat kamu izin/cuti, jangan lupa pilih <strong>Karyawan Backup</strong> dan <strong>Atasan (Mengetahui)</strong> ya! Nanti notifikasinya langsung masuk ke inbox mereka, dan mereka bisa klik setuju di menu <em>Helpdesk → Surat - Menyurat → Daftar Persetujuan</em>. 👍");
            return;
        }

        // 3. Cara Ajukan Izin (0 Token)
        if (strpos($ql, 'izin') !== false) {
            $this->_json('local', "Gampang banget kok! Ini langkahnya:<br>1. Buka <em>Helpdesk → Surat - Menyurat → Daftar Pengajuan</em>.<br>2. Pilih <strong>Izin Pada Jam Kerja</strong> atau <strong>Izin Meninggalkan Pekerjaan</strong>.<br>3. Isi alasannya, pilih <strong>Karyawan Backup</strong> &amp; <strong>Atasan</strong>, terus klik Ajukan deh! ✨");
            return;
        }

        // 4. Absen Luar Radius & Absensi (0 Token)
        if (strpos($ql, 'radius') !== false) {
            $this->_json('local', "Kalau lagi absen di luar radius kantor, jangan lupa isi <strong>alasan luar radius</strong> (minimal 5 karakter) ya. Nanti dicek sama <strong>General Affair (GA)</strong>, dan hasilnya + catatan dari GA langsung dikirim ke WhatsApp kamu! 📱");
            return;
        }
        if (strpos($ql, 'absen') !== false || strpos($ql, 'telat') !== false || strpos($ql, 'dinas') !== false) {
            $this->_json('local', "Buat absen harian, pakai menu <em>Absensi</em> sesuai lokasi kamu (Kantor/Dinas) ya. Kalau lagi dinas luar atau di luar jangkauan kantor, tinggal isi alasan luar radiusnya dengan jelas biar gampang di-ACC.");
            return;
        }

        // 5. Audit, CAPA, 5-Why & Validasi Temuan (0 Token)
        if (strpos($ql, '5-why') !== false || strpos($ql, '5 why') !== false || strpos($ql, 'validasi') !== false) {
            $this->_json('local', "Santai, isi <em>Validasi Temuan</em> itu simpel kok:<br>• <strong>5-Why:</strong> Ceritain aja kenapa kendalanya bisa kejadian.<br>• <strong>Koreksi:</strong> Apa yang langsung diberesin sekarang.<br>• <strong>Pencegahan:</strong> Biar nggak keulang lagi bulan depan.<br>• Jangan lupa link Google Drive-nya diset <em>Anyone with the link can view</em> ya (batas 14 hari kalender). ✅");
            return;
        }
        if (strpos($ql, 'capa') !== false || strpos($ql, 'audit') !== false || strpos($ql, 'temuan') !== false) {
            $year = (int)date('Y');
            $all  = $this->md_audit_system->getAllCapaList($year, 'all', null);
            $mine = array_filter($all, function ($c) use ($userId) {
                return (int)($c['pengguna_id'] ?? 0) === $userId;
            });
            $open = 0;
            $closed = 0;
            foreach ($mine as $m) {
                if (($m['status_capa'] ?? 'OPEN') === 'CLOSED') $closed++;
                else $open++;
            }
            $this->_json('local', "Ini catatan CAPA kamu tahun {$year}: <strong>{$open} OPEN</strong>, <strong>{$closed} CLOSED</strong>.<br><small class='text-muted'>Cek detailnya di menu <em>Kepegawaian → Audit → Lembar CAPA & NCR</em> ya!</small>");
            return;
        }

        // 6. Helpdesk & Tiket (0 Token)
        if (strpos($ql, 'tiket') !== false || strpos($ql, 'helpdesk') !== false) {
            $this->_json('local', "Ada kendala IT atau GA? Langsung aja lapor lewat menu <em>Helpdesk → Job Tiket → Tiket Saya</em> ya! 🛠️");
            return;
        }

        // 7. Slip Gaji & Tunjangan (0 Token)
        if (strpos($ql, 'gaji') !== false || strpos($ql, 'slip') !== false || strpos($ql, 'tunjangan') !== false) {
            $this->_json('local', "Untuk slip gaji dan tunjangan, hubungi <strong>HRD</strong> atau <strong>GA</strong> ya. Kalau ada yang dirasa kurang pas, langsung kabari mereka! 💼");
            return;
        }

        // 8. Profil, Password & TTD Digital (0 Token)
        if (strpos($ql, 'password') !== false || strpos($ql, 'profil') !== false || strpos($ql, 'ttd') !== false || strpos($ql, 'tanda tangan') !== false) {
            $this->_json('local', "Mau ganti password atau update profil/TTD digital? Klik aja nama kamu di pojok kanan atas → <em>Profil Saya</em>, atau colek Tim IT/HRD ya!");
            return;
        }

        // 9. PIC HRD / GA / IT (0 Token)
        if (preg_match('/\b(pic|hubungi|hrd|ga)\b/u', $ql)) {
            $this->_json('local', "Ini daftar PIC yang bisa kamu hubungi:<br>• <strong>HR &amp; Legal:</strong> Dian Melati Amelia<br>• <strong>General Affair (GA):</strong> Novemby Ardiansyah P.L.<br>• <strong>IT Support:</strong> Dimas Chandra Winata");
            return;
        }

        // 9.5. Obrolan Santai & Pertanyaan Umum di Luar Pekerjaan (0 Token)
        // Hanya untuk tanya waktu sekarang; "jam masuk kantor jam berapa" adalah pertanyaan aturan, bukan jam.
        if ($pendek && preg_match('/\b(jam berapa|tanggal berapa|hari apa)\b/i', $ql)
            && !preg_match('/\b(masuk|pulang|kerja|istirahat|buka|tutup|absen)\b/i', $ql)) {
            $wib = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
            $this->_json('local', "Sekarang hari <strong>" . $wib->format('l, d-m-Y') . "</strong> pukul <strong>" . $wib->format('H:i') . " WIB</strong> ya, {$nama}! ⏰");
            return;
        }
        if ($pendek && preg_match('/\b(lapar|laper|makan|kopi|ngopi|teh|haus|minum)\b/i', $ql)) {
            $this->_json('local', "Wah, jangan sampai telat makan atau minum ya {$nama}! 🍱☕ Biar fokus dan energi tetap full sampai sore!");
            return;
        }
        if ($pendek && preg_match('/\b(capek|lelah|ngantuk|jenuh|bosan|burnout|pusing|stres)\b/i', $ql)) {
            $this->_json('local', "Istirahat sebentar yuk {$nama}, tarik napas dalam, minum air putih, atau stretching 2 menit dulu. Kalau terasa berat terus, ngobrol sama HRD atau orang yang kamu percaya ya. 😊");
            return;
        }
        if ($pendek && preg_match('/\b(joke|lucu|ngakak|hibur|bercanda|pantun)\b/i', $ql)) {
            $jokes = [
                "Kenapa komputer nggak pernah masuk angin? Karena dia punya Windows tapi selalu ditutup! 😄",
                "Ikan apa yang paling sabar? Ikan yang nungguin jam pulang kerja! 🐟⏰",
                "Kerjaan boleh numpuk, tapi senyum jangan sampai luntur ya {$nama}! ✨"
            ];
            $this->_json('local', $jokes[array_rand($jokes)]);
            return;
        }
        if ($pendek && preg_match('/\b(libur|weekend|sabtu|minggu|pulang|gajian)\b/i', $ql)) {
            $this->_json('local', "Haha, sabar ya {$nama}! Fokus selesaikan target hari ini dulu, nanti waktu libur/pulangnya pasti terasa lebih lega! 🎉");
            return;
        }
        if ($pendek && preg_match('/\b(cuaca|hujan|panas|mendung)\b/i', $ql)) {
            $this->_json('local', "Apapun cuacanya di luar sana, pastikan tetap jaga kesehatan ya {$nama}! Kalau hujan, hati-hati di jalan nanti. ☔");
            return;
        }

        // 10. Mode AI (Gemini 3.5 Flash-Lite) dengan Rate Limit Harian per User
        $apiKey = getenv('GEMINI_API_KEY') ?: ($_ENV['GEMINI_API_KEY'] ?? '');
        if ($apiKey === '') {
            $this->_json('local', 'aduh maaf ya, aku belum ngerti maksud kamu, karna aku masih belajar dan dilatih oleh tim IT VYM');
            return;
        }

        $rateKey = 'ai_assist_' . date('Y-m-d');
        $count   = (int)$this->session->userdata($rateKey);
        if ($count >= 20) {
            $this->_json('local', 'Kuota pertanyaan AI harian Anda (20/hari) sudah habis. Silakan gunakan pertanyaan data lokal atau coba lagi besok.');
            return;
        }

        $reply = $this->_callGemini($apiKey, $nama, $q);
        if ($reply !== null) {
            $this->session->set_userdata($rateKey, $count + 1);
            $this->_json('ai', nl2br(htmlspecialchars($reply, ENT_QUOTES, 'UTF-8')));
            return;
        }

        $this->_json('local', 'VISION sedang sibuk. Silakan coba beberapa saat lagi.');
    }

    private function _callGemini($apiKey, $nama, $question)
    {
        if (!function_exists('curl_init')) return null;

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key=' . urlencode($apiKey);
        // Aturan kantor diambil dari buku panduan (folder application/ tidak bisa diakses dari browser)
        $panduan = @file_get_contents(APPPATH . 'config/vision_panduan.md');
        if ($panduan === false) {
            $panduan = 'Panduan kantor tidak tersedia. Untuk aturan kantor, arahkan karyawan ke HRD, GA, atau IT.';
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => "Kamu adalah VISION, asisten virtual karyawan PT Visi Yosindo Medikal. Ikuti panduan berikut.\n\n{$panduan}"]]
            ],
            'contents' => [[
                'role'  => 'user',
                'parts' => [['text' => "Nama karyawan: {$nama}\nPertanyaan: {$question}"]]
            ]],
            'generationConfig' => [
                'maxOutputTokens' => 600,
                'temperature'     => 0.3,
                'thinkingConfig'  => ['thinkingLevel' => 'minimal'],
            ],
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $res  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $galat = curl_error($ch);
        curl_close($ch);

        if ($res === false || $code >= 400) {
            // Catat penyebabnya di application/logs (tanpa API key)
            $err = json_decode((string)$res, true);
            log_message('error', 'Gemini gagal: HTTP ' . $code . ' ' . ($err['error']['message'] ?? $galat));
            return null;
        }
        $json = json_decode($res, true);
        return $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
    }

    private function _json($mode, $html)
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'success', 'mode' => $mode, 'reply' => $html]);
    }
}
