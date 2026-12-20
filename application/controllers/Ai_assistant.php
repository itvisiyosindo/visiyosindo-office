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

        // 0. Sapaan & Identitas VISION (0 Token)
        if (preg_match('/\b(halo|hai|hi|hello|pagi|siang|sore|malam|assalamualaikum)\b/i', $ql)) {
            $this->_json('local', "Halo <strong>{$nama}</strong>! Saya <strong>VISION</strong>, asisten kerja cerdas Anda di PT Visi Yosindo Medikal. Ada yang bisa saya bantu hari ini?");
            return;
        }
        if (strpos($ql, 'siapa') !== false || strpos($ql, 'nama kamu') !== false || strpos($ql, 'kamu ini apa') !== false || strpos($ql, 'bisa apa') !== false) {
            $this->_json('local', "Saya <strong>VISION</strong>, asisten kerja digital PT Visi Yosindo Medikal. Saya bisa membantu cek <em>sisa cuti</em>, <em>status CAPA</em>, <em>cara ajukan izin</em>, <em>info absen luar radius</em>, <em>job tiket</em>, hingga kontak PIC HRD/GA/IT.");
            return;
        }
        if (preg_match('/\b(makasih|terima kasih|thanks|thank you|oke|ok|siap)\b/i', $ql)) {
            $this->_json('local', "Sama-sama, <strong>{$nama}</strong>! Semangat bekerja ya. Kalau butuh bantuan lagi, klik saya saja.");
            return;
        }

        // 1. Sisa Cuti & Kuota Cuti (0 Token)
        if (strpos($ql, 'cuti') !== false) {
            if (strpos($ql, 'ditolak') !== false || strpos($ql, 'kuota') !== false || strpos($ql, 'penuh') !== false) {
                $this->_json('local', "Aturan cuti tahunan: maksimal <strong>2 orang per hari</strong> dan harus berasal dari <strong>divisi yang berbeda</strong>. Jika tanggal yang dipilih sudah penuh atau ada rekan satu divisi yang cuti di tanggal tersebut, pengajuan otomatis ditolak sistem.");
                return;
            }
            $pemerintah = 8;
            $sisaBase   = 12 - $pemerintah;
            $totalCuti  = (int)$this->md_dashboard->countCutiTahunan($userId);
            $masaKerja  = $this->md_dashboard->getMasaKerjaKategori($userId);

            if ($masaKerja == 'A') {
                $sisa = ($sisaBase + 2) - $totalCuti;
                $info = "Sisa cuti tahunan Anda saat ini adalah <strong>{$sisa} hari</strong> (masa kerja > 5 tahun).";
            } elseif ($masaKerja == 'B') {
                $sisa = $sisaBase - $totalCuti;
                $info = "Sisa cuti tahunan Anda saat ini adalah <strong>{$sisa} hari</strong> (masa kerja > 1 tahun).";
            } else {
                $info = "Saat ini Anda belum memiliki jatah cuti tahunan (masa kerja < 1 tahun atau tanggal kontrak belum terdata).";
            }
            $info .= "<br><small class='text-muted'>Ajukan melalui: <em>Helpdesk → Surat - Menyurat → Daftar Pengajuan → Cuti Tahunan</em>.</small>";
            $this->_json('local', $info);
            return;
        }

        // 2. Backup Pekerjaan & Persetujuan Atasan (0 Token)
        if (strpos($ql, 'backup') !== false || strpos($ql, 'atasan') !== false || strpos($ql, 'mengetahui') !== false) {
            $this->_json('local', "Saat mengajukan Izin/Cuti, Anda wajib memilih <strong>Karyawan Backup</strong> dan <strong>Atasan (Mengetahui)</strong>. Notifikasi otomatis masuk ke inbox mereka, dan mereka dapat menyetujui melalui menu <em>Helpdesk → Surat - Menyurat → Daftar Persetujuan</em>.");
            return;
        }

        // 3. Cara Ajukan Izin (0 Token)
        if (strpos($ql, 'izin') !== false) {
            $this->_json('local', "Untuk mengajukan izin:<br>1. Buka <em>Helpdesk → Surat - Menyurat → Daftar Pengajuan</em>.<br>2. Pilih <strong>Izin Pada Jam Kerja</strong> atau <strong>Izin Meninggalkan Pekerjaan</strong>.<br>3. Isi alasan, pilih <strong>Karyawan Backup</strong> &amp; <strong>Atasan (Mengetahui)</strong>, lalu klik Ajukan.");
            return;
        }

        // 4. Absen Luar Radius & Absensi (0 Token)
        if (strpos($ql, 'radius') !== false) {
            $this->_json('local', "Jika absen di luar radius kantor cabang, wajib mengisi <strong>alasan luar radius</strong> (min. 5 karakter). Pengajuan akan diverifikasi oleh <strong>General Affair (GA)</strong> dan hasilnya beserta catatan GA dikirim ke WhatsApp Anda.");
            return;
        }
        if (strpos($ql, 'absen') !== false || strpos($ql, 'telat') !== false || strpos($ql, 'dinas') !== false) {
            $this->_json('local', "Untuk absensi harian gunakan menu <em>Absensi</em> sesuai lokasi (Kantor/Dinas). Jika dinas luar kota atau di luar jangkauan kantor, pastikan memilih opsi yang sesuai atau isi alasan luar radius dengan jelas.");
            return;
        }

        // 5. Audit, CAPA, 5-Why & Validasi Temuan (0 Token)
        if (strpos($ql, '5-why') !== false || strpos($ql, '5 why') !== false || strpos($ql, 'validasi') !== false) {
            $this->_json('local', "Di menu <em>Validasi Temuan</em>:<br>• <strong>5-Why:</strong> Jelaskan akar penyebab masalah terjadi.<br>• <strong>Koreksi:</strong> Perbaikan langsung saat ini.<br>• <strong>Pencegahan:</strong> Langkah agar tidak terulang.<br>• Pastikan link Google Drive diset <em>Anyone with the link can view</em> (batas waktu 14 hari kalender).");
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
            $this->_json('local', "Rekap CAPA Anda tahun {$year}: <strong>{$open} OPEN</strong>, <strong>{$closed} CLOSED</strong>.<br><small class='text-muted'>Cek detail di menu <em>Kepegawaian → Audit → Lembar CAPA & NCR</em>.</small>");
            return;
        }

        // 6. Helpdesk & Tiket (0 Token)
        if (strpos($ql, 'tiket') !== false || strpos($ql, 'helpdesk') !== false) {
            $this->_json('local', "Untuk membuat atau memantau kendala IT/GA, buka menu <em>Helpdesk → Job Tiket → Tiket Saya</em>.");
            return;
        }

        // 7. Slip Gaji & Tunjangan (0 Token)
        if (strpos($ql, 'gaji') !== false || strpos($ql, 'slip') !== false || strpos($ql, 'tunjangan') !== false) {
            $this->_json('local', "Informasi slip gaji dan tunjangan dapat dilihat di menu <em>Kepegawaian → Salary / Slip Gaji</em>. Jika ada ketidaksesuaian data, silakan hubungi HRD atau General Affair.");
            return;
        }

        // 8. Profil, Password & TTD Digital (0 Token)
        if (strpos($ql, 'password') !== false || strpos($ql, 'profil') !== false || strpos($ql, 'ttd') !== false || strpos($ql, 'tanda tangan') !== false) {
            $this->_json('local', "Untuk mengubah password atau melengkapi profil/tanda tangan digital, klik nama Anda di pojok kanan atas → <em>Profil Saya</em>, atau hubungi Tim IT/HRD.");
            return;
        }

        // 9. PIC HRD / GA / IT (0 Token)
        if (strpos($ql, 'pic') !== false || strpos($ql, 'hubungi') !== false || strpos($ql, 'hrd') !== false || strpos($ql, 'ga') !== false) {
            $this->_json('local', "Kontak internal:<br>• <strong>HR &amp; Legal:</strong> Dian Melati Amelia<br>• <strong>General Affair (GA):</strong> Novemby Ardiansyah P.L.<br>• <strong>IT Support:</strong> Dimas Chandra Winata");
            return;
        }

        // 10. Mode AI (Gemini 2.5 Flash) dengan Rate Limit Harian per User
        $apiKey = getenv('GEMINI_API_KEY') ?: ($_ENV['GEMINI_API_KEY'] ?? '');
        if ($apiKey === '') {
            $this->_json('local', "Maaf <strong>{$nama}</strong>, pertanyaan tersebut belum ada di panduan cepat lokal. Anda bisa menanyakan seputar <em>sisa cuti</em>, <em>cara izin</em>, <em>backup/atasan</em>, <em>absen luar radius</em>, <em>status CAPA</em>, <em>5-Why</em>, <em>tiket</em>, atau <em>slip gaji</em>.");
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

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . urlencode($apiKey);
        $payload = [
            'contents' => [[
                'parts' => [[
                    'text' => "Kamu adalah VISION, asisten kerja AI internal PT Visi Yosindo Medikal. Jawablah dengan ramah, singkat, dan profesional dalam Bahasa Indonesia untuk karyawan bernama {$nama}. Pertanyaan: {$question}"
                ]]
            ]],
            'generationConfig' => [
                'maxOutputTokens' => 300,
                'temperature'     => 0.5,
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
        curl_close($ch);

        if ($res === false || $code >= 400) return null;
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
