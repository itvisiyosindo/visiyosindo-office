<?php
defined('BASEPATH') or exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Jadwal_instalasi extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_jadwal_instalasi');
        $this->load->model('Md_visilab_personil');
        $this->load->model('Md_notifikasi');
        $this->load->helper(['url', 'form']);
        $this->Md_jadwal_instalasi->ensureTable();
    }

    private function jsonOut($payload, $status = 200)
    {
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }

    private function getRoleFlags()
    {
        $uid = (int) sessPenggunaId();
        $isAdmin = function_exists('isAdmin') && isAdmin();
        $isCRO = function_exists('isCRO') && isCRO();
        $isGA = function_exists('isGa') && isGa();
        $isAccounting = function_exists('isAccountingUser') && isAccountingUser();

        // Cek apakah user terdaftar sebagai teknisi di master personil Visilab
        $teknisiList = $this->Md_visilab_personil->getActiveByRole('teknisi');
        $isTeknisi = false;
        foreach ($teknisiList as $t) {
            if ((int) $t->pengguna_id === $uid) {
                $isTeknisi = true;
                break;
            }
        }

        return [
            'uid' => $uid,
            'is_admin' => $isAdmin,
            'is_visilab_cro' => $isAdmin || $isCRO,
            'is_teknisi' => $isTeknisi,
            'is_ga' => $isAdmin || $isGA,
            'is_accounting' => $isAdmin || $isAccounting,
            'teknisi_list' => $teknisiList,
        ];
    }

    public function index()
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();

        $this->db->select('id_pelanggan, identitas_pelanggan, alamat, kota, provinsi');
        $this->db->order_by('identitas_pelanggan', 'ASC');
        $pelangganList = $this->db->get('pelanggan')->result();

        $page_data['switch'] = 'helpdesk';
        $page_data['page_name'] = 'jadwal_instalasi/v_jadwal_instalasi';
        $page_data['page_title'] = 'Jadwal Instalasi Unit';
        $page_data['roles'] = $roles;
        $page_data['teknisi_list'] = $roles['teknisi_list'];
        $page_data['pelanggan_list'] = $pelangganList;
        $page_data['form_customer_url'] = Md_jadwal_instalasi::FORM_CUSTOMER_URL;
        $page_data['min_date_h3'] = date('Y-m-d', strtotime('+3 days'));

        $this->load->view('index', $page_data);
    }

    public function get_events()
    {
        grantAccessFor('all');
        $year = (int) ($this->input->get('year') ?: date('Y'));
        $events = $this->Md_jadwal_instalasi->getCalendarEvents($year);

        $out = [];
        foreach ($events as $e) {
            $color = '#6c757d'; // draft
            if ($e->status === 'rencana') $color = '#ffc107';
            elseif ($e->status === 'terkunci') $color = '#007bff';
            elseif ($e->status === 'selesai') $color = '#28a745';

            $endDate = $e->tanggal_selesai ?: $e->tanggal_mulai;
            $endCal = date('Y-m-d', strtotime($endDate . ' +1 day'));

            $out[] = [
                'id' => 'inst_' . $e->id,
                'title' => '[' . $e->jenis_po . '] ' . $e->nama_customer . ($e->teknisi_nama ? ' (' . $e->teknisi_nama . ')' : ''),
                'start' => $e->tanggal_mulai,
                'end' => $endCal,
                'allDay' => true,
                'color' => $color,
                'extendedProps' => [
                    'source' => 'instalasi',
                    'record_id' => (int) $e->id,
                    'status' => $e->status,
                    'is_locked' => (int) $e->is_locked,
                    'teknisi_nama' => $e->teknisi_nama ?: '-',
                ]
            ];
        }

        // Tampilkan juga jadwal Visilab lain (read-only) agar terlihat slot teknisi yang terpakai
        if ($this->db->table_exists('visilab_jadwal')) {
            $this->load->model('Md_visilab_jadwal');
            $vjEvents = $this->Md_visilab_jadwal->getEventsByYear($year);
            $linkedIds = array_filter(array_map(function ($e) { return (int) $e->visilab_jadwal_id; }, $events));
            foreach ($vjEvents as $v) {
                if (in_array((int) $v->id, $linkedIds, true)) {
                    continue;
                }
                $start = !empty($v->event_start) ? $v->event_start : $v->tanggal;
                if (!$start) continue;
                $end = !empty($v->event_end) ? $v->event_end : $start;
                $out[] = [
                    'id' => 'vj_' . $v->id,
                    'title' => '[Visilab] ' . ($v->teknisi_nama ?: 'Teknisi') . ' - ' . substr((string) $v->lokasi_alamat, 0, 28),
                    'start' => $start,
                    'end' => date('Y-m-d', strtotime($end . ' +1 day')),
                    'allDay' => true,
                    'color' => '#6f42c1',
                    'extendedProps' => ['source' => 'visilab_readonly']
                ];
            }
        }

        $this->jsonOut($out);
    }

    public function list_json()
    {
        grantAccessFor('all');
        $filters = [
            'status' => $this->input->get('status'),
            'teknisi_id' => $this->input->get('teknisi_id'),
            'month' => $this->input->get('month'),
            'year' => $this->input->get('year'),
        ];
        $rows = $this->Md_jadwal_instalasi->getList($filters);
        $this->jsonOut(['status' => true, 'data' => $rows]);
    }

    public function detail($id)
    {
        grantAccessFor('all');
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
        $this->jsonOut(['status' => true, 'data' => $row]);
    }

    public function recommend_teknisi()
    {
        grantAccessFor('all');
        $kota = trim((string) $this->input->get('kota'));
        $provinsi = trim((string) $this->input->get('provinsi'));
        $start = trim((string) $this->input->get('tanggal_mulai'));
        $end = trim((string) $this->input->get('tanggal_selesai')) ?: $start;
        $excludeId = (int) $this->input->get('exclude_id') ?: null;

        $teknisiList = $this->Md_visilab_personil->getActiveByRole('teknisi');
        $recs = $this->Md_jadwal_instalasi->recommendTeknisi($teknisiList, $kota, $provinsi, $start, $end, $excludeId);
        $this->jsonOut(['status' => true, 'data' => $recs]);
    }

    public function save()
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $id = (int) $this->input->post('id');
        $existing = $id ? $this->Md_jadwal_instalasi->getById($id) : null;

        // Jika sudah terkunci, hanya Teknisi (atau Admin) yang boleh mengubah jadwal
        if ($existing && (int) $existing->is_locked === 1) {
            if (!$roles['is_teknisi'] && !$roles['is_admin']) {
                return $this->jsonOut([
                    'status' => false,
                    'message' => 'Jadwal sudah terkunci setelah verifikasi. Hanya Teknisi yang dapat mengubah jadwal.'
                ], 403);
            }
        } elseif (!$roles['is_visilab_cro'] && !$roles['is_teknisi']) {
            return $this->jsonOut(['status' => false, 'message' => 'Anda tidak memiliki izin untuk menginput/mengubah jadwal.'], 403);
        }

        $namaCustomer = trim((string) $this->input->post('nama_customer'));
        $unitInstalasi = trim((string) $this->input->post('unit_instalasi'));
        $jenisPo = trim((string) $this->input->post('jenis_po')) ?: 'PO Mesin';
        $tanggalMulai = trim((string) $this->input->post('tanggal_mulai')) ?: null;
        $tanggalSelesai = trim((string) $this->input->post('tanggal_selesai')) ?: $tanggalMulai;
        $teknisiId = (int) $this->input->post('teknisi_id') ?: null;

        if ($namaCustomer === '' || $unitInstalasi === '') {
            return $this->jsonOut(['status' => false, 'message' => 'Nama customer dan unit yang diinstalasi wajib diisi.'], 422);
        }

        // Validasi aturan H-3 (berlaku saat input/ubah tanggal rencana baru yang belum terkunci)
        if ($tanggalMulai && (!$existing || (int) $existing->is_locked === 0)) {
            $dateChanged = !$existing || $existing->tanggal_mulai !== $tanggalMulai;
            if ($dateChanged && !Md_jadwal_instalasi::isValidHMinus3($tanggalMulai)) {
                return $this->jsonOut([
                    'status' => false,
                    'message' => 'Pengajuan jadwal instalasi maksimal H-3 hari (minimal tanggal ' . date('d-m-Y', strtotime('+3 days')) . ').'
                ], 422);
            }
        }

        if ($tanggalMulai && $tanggalSelesai && $tanggalSelesai < $tanggalMulai) {
            return $this->jsonOut(['status' => false, 'message' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'], 422);
        }

        // Cek bentrok teknisi lintas Jadwal Instalasi & Kalender Visilab
        if ($teknisiId && $tanggalMulai) {
            $conflict = $this->Md_jadwal_instalasi->checkTeknisiConflict(
                $teknisiId,
                $tanggalMulai,
                $tanggalSelesai,
                $existing ? $existing->id : null,
                $existing ? $existing->visilab_jadwal_id : null
            );
            if ($conflict) {
                return $this->jsonOut([
                    'status' => false,
                    'message' => 'Teknisi bentrok dengan ' . $conflict['source'] . ': ' . $conflict['label'] . '. Silakan pilih teknisi atau tanggal lain.'
                ], 409);
            }
        }

        $data = [
            'jenis_po' => in_array($jenisPo, ['PO Mesin', 'PO Ukes & Upar', 'PO Kalibrasi'], true) ? $jenisPo : 'PO Mesin',
            'no_po' => trim((string) $this->input->post('no_po')) ?: null,
            'id_pelanggan' => (int) $this->input->post('id_pelanggan') ?: null,
            'nama_customer' => $namaCustomer,
            'alamat_customer' => trim((string) $this->input->post('alamat_customer')) ?: null,
            'provinsi' => trim((string) $this->input->post('provinsi')) ?: null,
            'kota' => trim((string) $this->input->post('kota')) ?: null,
            'unit_instalasi' => $unitInstalasi,
            'catatan' => trim((string) $this->input->post('catatan')) ?: null,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'teknisi_id' => $teknisiId,
            'estimasi_biaya' => $this->input->post('estimasi_biaya') !== '' ? (float) $this->input->post('estimasi_biaya') : null,
            'updated_by' => $roles['uid'],
        ];

        if ($existing) {
            if ((int) $existing->is_locked === 0) {
                $data['status'] = ($tanggalMulai && $teknisiId) ? 'rencana' : 'draft';
            }
            $this->Md_jadwal_instalasi->update($existing->id, $data);
            $savedId = $existing->id;
        } else {
            $data['kode_jadwal'] = $this->Md_jadwal_instalasi->generateKode();
            $data['status'] = ($tanggalMulai && $teknisiId) ? 'rencana' : 'draft';
            $data['created_by'] = $roles['uid'];
            $savedId = $this->Md_jadwal_instalasi->insert($data);
        }

        $saved = $this->Md_jadwal_instalasi->getById($savedId);

        // Jika sudah terkunci & diubah oleh teknisi, sinkron ulang ke visilab_jadwal
        if ($saved && (int) $saved->is_locked === 1) {
            $this->Md_jadwal_instalasi->syncToVisilabJadwal($saved);
        }

        // Kirim notifikasi ke Teknisi jika ada penugasan rencana instalasi
        if ($teknisiId && $tanggalMulai) {
            $this->Md_notifikasi->pushInboxNotif(
                $teknisiId,
                'Rencana Jadwal Instalasi ' . $saved->kode_jadwal . ' (' . $saved->nama_customer . ') tgl ' . date('d/m/Y', strtotime($tanggalMulai)),
                'jadwal_instalasi',
                $roles['uid']
            );
        }

        $this->jsonOut(['status' => true, 'message' => 'Jadwal instalasi berhasil disimpan.', 'data' => $saved]);
    }

    public function mark_form_sent($id)
    {
        grantAccessFor('all');
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
        $this->Md_jadwal_instalasi->update($id, ['form_customer_sent_at' => date('Y-m-d H:i:s')]);
        $this->jsonOut(['status' => true, 'message' => 'Status pengiriman form customer dicatat.']);
    }

    public function verify($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
        if (empty($row->tanggal_mulai) || empty($row->teknisi_id)) {
            return $this->jsonOut(['status' => false, 'message' => 'Tentukan tanggal dan teknisi terlebih dahulu sebelum verifikasi.'], 422);
        }

        $side = $this->input->post('side');
        $update = ['updated_by' => $roles['uid']];

        if ($side === 'visilab') {
            if (!$roles['is_visilab_cro']) {
                return $this->jsonOut(['status' => false, 'message' => 'Hanya Admin Visilab/CRO yang dapat memverifikasi sisi Visilab.'], 403);
            }
            $update['verif_visilab_by'] = $roles['uid'];
            $update['verif_visilab_at'] = date('Y-m-d H:i:s');
        } elseif ($side === 'teknisi') {
            if (!$roles['is_teknisi'] && !$roles['is_admin']) {
                return $this->jsonOut(['status' => false, 'message' => 'Hanya Teknisi yang dapat memverifikasi sisi Teknisi.'], 403);
            }
            $update['verif_teknisi_by'] = $roles['uid'];
            $update['verif_teknisi_at'] = date('Y-m-d H:i:s');
        } else {
            return $this->jsonOut(['status' => false, 'message' => 'Parameter verifikasi tidak valid.'], 422);
        }

        $this->Md_jadwal_instalasi->update($id, $update);
        $updated = $this->Md_jadwal_instalasi->getById($id);

        // Jika kedua pihak sudah verifikasi -> LOCK jadwal, sinkron kalender, & notif GA + Accounting
        $justLocked = false;
        if (!empty($updated->verif_visilab_at) && !empty($updated->verif_teknisi_at) && (int) $updated->is_locked === 0) {
            $conflict = $this->Md_jadwal_instalasi->checkTeknisiConflict(
                $updated->teknisi_id,
                $updated->tanggal_mulai,
                $updated->tanggal_selesai,
                $updated->id,
                $updated->visilab_jadwal_id
            );
            if ($conflict) {
                return $this->jsonOut([
                    'status' => false,
                    'message' => 'Gagal mengunci jadwal karena teknisi bentrok dengan ' . $conflict['label']
                ], 409);
            }

            $this->Md_jadwal_instalasi->update($id, [
                'is_locked' => 1,
                'status' => 'terkunci',
                'akomodasi_status' => 'menunggu'
            ]);
            $updated = $this->Md_jadwal_instalasi->getById($id);
            $this->Md_jadwal_instalasi->syncToVisilabJadwal($updated);
            $justLocked = true;

            // Notifikasi ke GA & Accounting
            $gaIds = $this->Md_jadwal_instalasi->getRecipientIdsByKeyword(['GA', 'General Affair']);
            foreach ($gaIds as $gid) {
                $this->Md_notifikasi->pushInboxNotif(
                    $gid,
                    'Jadwal Instalasi Terkunci ' . $updated->kode_jadwal . ' (' . $updated->nama_customer . ') - Siap pengajuan Surat Dinas teknisi',
                    'jadwal_instalasi',
                    $roles['uid']
                );
            }
            $accIds = $this->Md_jadwal_instalasi->getRecipientIdsByKeyword(['Accounting', 'Finance', 'Keuangan']);
            foreach ($accIds as $aid) {
                $this->Md_notifikasi->pushInboxNotif(
                    $aid,
                    'Jadwal Instalasi Terkunci ' . $updated->kode_jadwal . ' (' . $updated->nama_customer . ') - Mohon pemesanan akomodasi & verifikasi pembiayaan',
                    'jadwal_instalasi',
                    $roles['uid']
                );
            }
        }

        $msg = $justLocked
            ? 'Verifikasi lengkap! Jadwal telah TERKUNCI, tersinkron ke kalender, dan notifikasi dikirim ke GA & Accounting.'
            : 'Verifikasi berhasil dicatat. Menunggu verifikasi pihak lainnya untuk mengunci jadwal.';

        $this->jsonOut(['status' => true, 'message' => $msg, 'data' => $updated]);
    }

    public function ajukan_surat_dinas($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row || (int) $row->is_locked !== 1) {
            return $this->jsonOut(['status' => false, 'message' => 'Pengajuan surat dinas hanya tersedia setelah jadwal terkunci.'], 422);
        }

        $perluPesawat = (int) $this->input->post('perlu_pesawat') ? 1 : 0;
        $opsiPesawat = trim((string) $this->input->post('opsi_jadwal_pesawat')) ?: null;

        $this->Md_jadwal_instalasi->update($id, [
            'surat_dinas_status' => 'diajukan',
            'surat_dinas_diajukan_by' => $roles['uid'],
            'surat_dinas_diajukan_at' => date('Y-m-d H:i:s'),
            'perlu_pesawat' => $perluPesawat,
            'opsi_jadwal_pesawat' => $opsiPesawat,
        ]);

        $gaIds = $this->Md_jadwal_instalasi->getRecipientIdsByKeyword(['GA', 'General Affair']);
        foreach ($gaIds as $gid) {
            $this->Md_notifikasi->pushInboxNotif(
                $gid,
                'Pengajuan Surat Dinas Teknisi ' . $row->kode_jadwal . ' (' . $row->nama_customer . ')' . ($perluPesawat ? ' + Opsi Pesawat' : ''),
                'jadwal_instalasi',
                $roles['uid']
            );
        }

        $this->jsonOut(['status' => true, 'message' => 'Pengajuan surat dinas berhasil dikirim ke GA.']);
    }

    public function update_ga($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        if (!$roles['is_ga']) {
            return $this->jsonOut(['status' => false, 'message' => 'Hanya General Affair (GA) yang dapat memperbarui status surat dinas.'], 403);
        }
        $status = $this->input->post('surat_dinas_status');
        if (!in_array($status, ['diajukan', 'diproses', 'selesai'], true)) {
            return $this->jsonOut(['status' => false, 'message' => 'Status surat dinas tidak valid.'], 422);
        }
        $this->Md_jadwal_instalasi->update($id, [
            'surat_dinas_status' => $status,
            'surat_dinas_nomor' => trim((string) $this->input->post('surat_dinas_nomor')) ?: null,
            'updated_by' => $roles['uid'],
        ]);
        $this->jsonOut(['status' => true, 'message' => 'Status surat dinas GA berhasil diperbarui.']);
    }

    public function update_accounting($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        if (!$roles['is_accounting']) {
            return $this->jsonOut(['status' => false, 'message' => 'Hanya Accounting yang dapat memverifikasi akomodasi & pembiayaan.'], 403);
        }
        $status = $this->input->post('akomodasi_status');
        if (!in_array($status, ['menunggu', 'diproses', 'disetujui'], true)) {
            return $this->jsonOut(['status' => false, 'message' => 'Status akomodasi tidak valid.'], 422);
        }
        $this->Md_jadwal_instalasi->update($id, [
            'akomodasi_status' => $status,
            'estimasi_biaya' => $this->input->post('estimasi_biaya') !== '' ? (float) $this->input->post('estimasi_biaya') : null,
            'akomodasi_catatan' => trim((string) $this->input->post('akomodasi_catatan')) ?: null,
            'akomodasi_verified_by' => $roles['uid'],
            'akomodasi_verified_at' => date('Y-m-d H:i:s'),
            'updated_by' => $roles['uid'],
        ]);
        $this->jsonOut(['status' => true, 'message' => 'Status akomodasi & pembiayaan Accounting berhasil diperbarui.']);
    }

    public function upload_dokumentasi($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        $uploadDir = FCPATH . 'uploads/jadwal_instalasi/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        $config = [
            'upload_path' => $uploadDir,
            'allowed_types' => 'jpg|jpeg|png|pdf',
            'max_size' => 10240,
            'encrypt_name' => true,
        ];
        $this->load->library('upload', $config);

        if (!$this->upload->do_upload('dokumentasi')) {
            return $this->jsonOut(['status' => false, 'message' => strip_tags($this->upload->display_errors())], 422);
        }

        $fileData = $this->upload->data();
        $update = [
            'dokumentasi' => 'uploads/jadwal_instalasi/' . $fileData['file_name'],
            'updated_by' => $roles['uid'],
        ];
        if ((int) $this->input->post('tandai_selesai') === 1) {
            $update['status'] = 'selesai';
        }
        $this->Md_jadwal_instalasi->update($id, $update);
        $updated = $this->Md_jadwal_instalasi->getById($id);
        if ($updated && (int) $updated->is_locked === 1) {
            $this->Md_jadwal_instalasi->syncToVisilabJadwal($updated);
        }

        $this->jsonOut(['status' => true, 'message' => 'Dokumentasi instalasi berhasil diunggah.', 'data' => $updated]);
    }

    public function export_rekap()
    {
        grantAccessFor('all');
        $month = (int) ($this->input->get('month') ?: date('m'));
        $year = (int) ($this->input->get('year') ?: date('Y'));
        $teknisiId = (int) $this->input->get('teknisi_id') ?: null;

        $rows = $this->Md_jadwal_instalasi->getList([
            'month' => $month,
            'year' => $year,
            'teknisi_id' => $teknisiId,
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Instalasi');

        $headers = ['No', 'Kode', 'Jenis PO', 'No PO', 'Tanggal Mulai', 'Tanggal Selesai', 'Teknisi', 'Nama Customer', 'Alamat Customer', 'Kota/Provinsi', 'Unit Instalasi', 'Status', 'Surat Dinas', 'Akomodasi', 'Estimasi Biaya', 'Dokumentasi'];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '1', $h);
            $sheet->getStyle($col . '1')->getFont()->setBold(true);
            $col++;
        }

        $rNum = 2;
        foreach ($rows as $idx => $r) {
            $sheet->setCellValue('A' . $rNum, $idx + 1);
            $sheet->setCellValue('B' . $rNum, $r->kode_jadwal);
            $sheet->setCellValue('C' . $rNum, $r->jenis_po);
            $sheet->setCellValue('D' . $rNum, $r->no_po ?: '-');
            $sheet->setCellValue('E' . $rNum, $r->tanggal_mulai ?: '-');
            $sheet->setCellValue('F' . $rNum, $r->tanggal_selesai ?: '-');
            $sheet->setCellValue('G' . $rNum, $r->teknisi_nama ?: '-');
            $sheet->setCellValue('H' . $rNum, $r->nama_customer);
            $sheet->setCellValue('I' . $rNum, $r->alamat_customer ?: '-');
            $sheet->setCellValue('J' . $rNum, trim(($r->kota ?: '') . ' / ' . ($r->provinsi ?: ''), ' /'));
            $sheet->setCellValue('K' . $rNum, $r->unit_instalasi);
            $sheet->setCellValue('L' . $rNum, strtoupper($r->status));
            $sheet->setCellValue('M' . $rNum, strtoupper($r->surat_dinas_status));
            $sheet->setCellValue('N' . $rNum, strtoupper($r->akomodasi_status));
            $sheet->setCellValue('O' . $rNum, $r->estimasi_biaya ?: 0);
            $sheet->setCellValue('P' . $rNum, $r->dokumentasi ? base_url($r->dokumentasi) : 'Belum ada');
            $rNum++;
        }

        foreach (range('A', 'P') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        $filename = sprintf('Rekap_Jadwal_Instalasi_%04d_%02d.xlsx', $year, $month);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
