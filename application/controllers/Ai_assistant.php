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

        // 1. Cek Lokal (0 Token): Sisa Cuti Tahunan
        if (strpos($ql, 'cuti') !== false) {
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

        // 2. Cek Lokal (0 Token): Status CAPA & Audit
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
            $msg = "Rekap CAPA Anda tahun {$year}: <strong>{$open} OPEN</strong>, <strong>{$closed} CLOSED</strong>.<br><small class='text-muted'>Cek detail di menu <em>Kepegawaian → Audit → Lembar CAPA & NCR</em>.</small>";
            $this->_json('local', $msg);
            return;
        }

        // 3. Cek Lokal (0 Token): Cara Ajukan Izin
        if (strpos($ql, 'izin') !== false) {
            $msg = "Untuk mengajukan izin:<br>1. Buka <em>Helpdesk → Surat - Menyurat → Daftar Pengajuan</em>.<br>2. Pilih <strong>Izin Pada Jam Kerja</strong> atau <strong>Izin Meninggalkan Pekerjaan</strong>.<br>3. Isi alasan, pilih <strong>Karyawan Backup</strong> &amp; <strong>Atasan (Mengetahui)</strong>, lalu klik Ajukan.";
            $this->_json('local', $msg);
            return;
        }

        // 4. Cek Lokal (0 Token): Absen Luar Radius
        if (strpos($ql, 'radius') !== false) {
            $msg = "Jika Anda absen di luar radius kantor cabang, wajib mengisi <strong>alasan luar radius</strong> (min. 5 karakter). Pengajuan akan diverifikasi oleh <strong>General Affair (GA)</strong> dan hasilnya dikirim ke WhatsApp Anda.";
            $this->_json('local', $msg);
            return;
        }

        // 5. Mode AI (Gemini 2.5 Flash) dengan Rate Limit Harian per User
        $apiKey = getenv('GEMINI_API_KEY') ?: ($_ENV['GEMINI_API_KEY'] ?? '');
        if ($apiKey === '') {
            $this->_json('local', "Maaf <strong>{$nama}</strong>, pertanyaan tersebut belum ada di panduan cepat lokal. Anda dapat menanyakan seputar <em>sisa cuti</em>, <em>status CAPA</em>, <em>cara izin</em>, atau <em>absen luar radius</em>.");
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

        $this->_json('local', 'Asisten AI sedang sibuk. Silakan coba beberapa saat lagi.');
    }

    private function _callGemini($apiKey, $nama, $question)
    {
        if (!function_exists('curl_init')) return null;

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . urlencode($apiKey);
        $payload = [
            'contents' => [[
                'parts' => [[
                    'text' => "Kamu adalah VYRA (Visi Yosindo Responsive Assistant), asisten kerja AI internal PT Visi Yosindo Medikal. Jawablah dengan ramah, singkat, dan profesional dalam Bahasa Indonesia untuk karyawan bernama {$nama}. Pertanyaan: {$question}"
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
