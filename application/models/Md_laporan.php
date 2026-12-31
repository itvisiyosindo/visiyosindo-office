<?php
if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Md_laporan extends CI_Model
{


    function getAllPenggunaAktif()
    {
        $this->db->order_by('pg.nama', 'ASC');

        return $this->datatables
            ->select('  
							pg.pengguna_id,
							pg.nama,
							pg.jabatan,
							pg.no_pegawai,
              lp.id as id_lp,
              lp.id_pengguna,
              lp.penilai_a,
              lp.penilai_b,
              p2.nama as penilai,
					')
            ->from('pengguna pg')
            ->join('laporan_penilai lp', 'lp.id_pengguna=pg.pengguna_id', 'left')
            ->join('pengguna p2', 'lp.penilai_b=p2.pengguna_id', 'left')
            ->where('pg.status', 1)
            ->where('pg.is_active', 1)
            ->where("pg.pengguna_id NOT IN (1, 727, 714, 84, 109, 110, 79, 54, 72, 81, 70, 58, 69, 57, 74, 56, 83, 55, 107, 86, 37, 73, 68, 724, 77)", NULL, FALSE) // Ubah ke string SQL langsung
            ->generate();
    }

    function getAllPenilai($id)
    {
        $this->db->order_by('p.nama', 'ASC');
        return $this->datatables
            ->select('
							lp.id as id_po,
							lp.id_pengguna,
							lp.penilai_a,
							lp.penilai_b,
							p.nama,
							p.no_pegawai,
							p.jabatan,
              p.pengguna_id
							')
            ->from('laporan_penilai lp')
            ->join('pengguna p', 'lp.id_pengguna=p.pengguna_id')
            ->where('lp.penilai_b', $id)
            //->where('f.status = 1')
            ->generate();
    }

    public function getPenilaiLaporan()
    {
        $this->db->select('penilai_b, id_pengguna');
        $this->db->from('laporan_penilai');
        $query = $this->db->get();
        return $query->result();
    }


    public function getBywhereActive()
    {
        $sql = "SELECT * FROM pengguna p 
							WHERE p.is_active = 1 
							AND p.pengguna_id NOT IN (1, 727, 714, 84, 109, 110, 79, 54, 72, 81, 70, 58, 69, 57, 74, 56, 83, 55, 107, 86, 749) 
							ORDER BY p.nama ASC";

        $query = $this->db->query($sql);
        return $query->result(); // Mengembalikan hasil query dalam bentuk array objek
    }


    public function getByJobs($id)
    {
        $sql = "SELECT 
									f.id AS id_pod,
									f.id_jobdesc,
									f.nilai,
									f.point,
									f.idPengguna,
									f.deskripsi,
									f.status
							FROM jobdesc_detail f
							WHERE f.idPengguna = ? 
							AND f.status = 1
							ORDER BY f.id ASC";

        $query = $this->db->query($sql, array($id));
        return $query->result(); // Mengembalikan hasil query dalam bentuk array objek
    }


    // Add
    function add($data)
    {
        $this->db->insert('laporan', $data);
    }

    function addPencapaian($data)
    {
        $this->db->insert('pencapaian', $data);
    }


    function addNilai($data)
    {
        $this->db->insert('nilai_point', $data);
    }

    function update($id, $data)
    {
        $this->db->where('id', $id);
        $this->db->update('laporan', $data);
    }

    function updatePencapaian($id, $data)
    {
        $this->db->where('id', $id);
        $this->db->update('pencapaian', $data);
    }


    function updatePenilai($id, $data)
    {
        $this->db->where('id', $id);
        $this->db->update('laporan_penilai', $data);
    }

    function deleteLaporan($id)
    {
        $this->db->where('id', $id);
        return $this->db->delete('laporan');
    }

    function deletePencapaian($id)
    {
        $this->db->where('id', $id);
        return $this->db->delete('pencapaian');
    }


    function getAllLaporan($id)
    {
        $this->db->order_by('tanggal', 'DESC');
        return $this->datatables
            ->select('
								id,
								tanggal,
								id_pengaju,
                jobdesc,
								jenis,
								progress,
								kendala,
								solusi,
								status_pekerjaan,
								link,
								ket_hasil,
								pihak,
								keterangan,
								nilai,
								status,
								created_at
            ')
            ->from('laporan')
            ->where('id_pengaju', $id)
            ->where('status != 3')
            ->generate();
    }


    function getById($id)
    {
        return $this->db->get_where('laporan p', array('p.id' => $id))->result();
    }

    function getByIdPencapaian($id)
    {
        return $this->db->get_where('pencapaian p', array('p.id' => $id))->result();
    }

    function getByIdDelete($id)
    {
        return $this->db->get_where('laporan p', array('p.id' => $id))->row();
    }

    function getByIdDeletePencapaian($id)
    {
        return $this->db->get_where('pencapaian p', array('p.id' => $id))->row();
    }



    function getByIdPenilai($id)
    {
        return $this->db->get_where('laporan_penilai p', array('p.id' => $id))->result();
    }

    function getByIdJob($id)
    {
        return $this->db->get_where('jobdesc_detail p', array('p.id' => $id))->result();
    }


    function getPengguna($id)
    {
        $this->db->select('
							pg.pengguna_id,
							pg.nama,
							pg.jabatan,
							pg.no_pegawai,
							lp.penilai_a,
							lp.penilai_b,
							pa.nama as nama_penilai_a,
							pa.jabatan as jabatan_penilai_a,
							pb.nama as nama_penilai_b,
							pb.nama as penilai,
							pb.jabatan as jabatan_penilai_b
					')
            ->from('pengguna pg')
            ->join('laporan_penilai lp', 'lp.id_pengguna = pg.pengguna_id', 'left')
            ->join('pengguna pa', 'lp.penilai_a = pa.pengguna_id', 'left')
            ->join('pengguna pb', 'lp.penilai_b = pb.pengguna_id', 'left')
            ->where('pg.pengguna_id', $id);
        return $this->db->get()->row();
    }


    function getLaporanBywhereID($where)
    {
        $this->db->select('
								id,
								tanggal,
								id_pengaju,
                jobdesc,
								jenis,
								progress,
								kendala,
								solusi,
								status_pekerjaan,
								link,
								ket_hasil,
								pihak,
								keterangan,
								nilai,
								status,
								created_at
									')
            ->from('laporan')
            ->where($where)
            ->order_by('tanggal', 'DESC');
        return $this->db->get()->result();
    }



    function getLaporanPerMinggu($start_date, $end_date, $id_pengaju)
    {
        $this->db->select('
        id, 
				tanggal, 
				id_pengaju, 
				jobdesc, 
				jenis, 
				progress, 
				kendala,
        solusi, 
				status_pekerjaan, 
				link,
				ket_hasil, 
				pihak, 
				keterangan, 
				nilai, 
				status, 
				created_at
    ');
        $this->db->from('laporan');
        $this->db->where('tanggal >=', $start_date);
        $this->db->where('tanggal <=', $end_date);
        $this->db->where('id_pengaju', $id_pengaju);
        $this->db->where('status !=', 3); // Tambahkan kondisi untuk mengecualikan status 3
        $this->db->order_by('tanggal', 'ASC');

        return $this->db->get()->result();
    }

    function getLaporanMingguanOLD($start_date, $end_date, $id)
    {
        $this->db->select('
        jd.id, 
        jd.deskripsi, 
        jd.idPengguna,
        l.id as id_lap, 
        l.tanggal, 
        l.id_pengaju, 
				l.id_job,
        l.jobdesc, 
        l.jenis, 
        l.progress, 
        l.kendala,
        l.solusi, 
        l.status_pekerjaan, 
        l.link, 
				l.ket_hasil,
        l.pihak, 
        l.keterangan, 
        l.nilai, 
        l.status, 
        l.created_at
    ');
        $this->db->from('jobdesc_detail jd');

        // LEFT JOIN dengan kondisi khusus agar data tetap muncul meskipun laporan kosong
        $this->db->join('laporan l', "jd.id = l.id_job AND (l.tanggal IS NULL OR (l.tanggal >= '$start_date' AND l.tanggal <= '$end_date'))", 'left');

        $this->db->where('jd.idPengguna', $id);
        $this->db->where('jd.status', 1);

        // Menyaring status agar status = 3 tidak muncul
        $this->db->group_start();
        $this->db->where('l.status !=', 3);
        $this->db->or_where('l.status IS NULL');
        $this->db->group_end();

        $this->db->order_by('jd.id', 'ASC');

        return $this->db->get()->result();
    }


    function getLaporanMingguan($start_date, $end_date, $id)
    {
        $this->db->select('
        jd.id, 
        jd.deskripsi, 
				jd.nilai as nilai_isi,
				jd.point,
        jd.idPengguna,
        l.id as id_lap, 
        l.tanggal, 
        l.id_pengaju, 
        l.id_job,
        l.jobdesc, 
        l.jenis, 
        l.progress, 
        l.kendala,
        l.solusi, 
        l.status_pekerjaan, 
        l.link,
				l.ket_hasil, 
        l.pihak, 
        l.keterangan, 
        l.nilai, 
        l.status, 
        l.created_at
    ');
        $this->db->from('jobdesc_detail jd');

        // LEFT JOIN dengan laporan agar jobdesc tetap muncul meskipun tidak ada laporan
        $this->db->join('laporan l', "jd.id = l.id_job AND (l.tanggal IS NULL OR (l.tanggal >= '$start_date' AND l.tanggal <= '$end_date'))", 'left');

        $this->db->where('jd.idPengguna', $id);
        $this->db->where('jd.status', 1);

        // Menyaring status agar status = 3 tidak muncul
        $this->db->group_start();
        $this->db->where('l.status !=', 3);
        $this->db->or_where('l.status IS NULL');
        $this->db->group_end();

        // Urutan pertama berdasarkan jd.id (supaya jobdesc urut)
        $this->db->order_by('jd.id', 'ASC');

        // Urutan kedua berdasarkan tanggal laporan ASC dalam setiap jobdesc
        $this->db->order_by('l.tanggal', 'ASC');

        return $this->db->get()->result();
    }

    function getLaporanMingguanRev1($start_date, $end_date, $id)
    {
        $this->db->select('
        jd.id, 
        jd.deskripsi, 
				jd.nilai as nilai_isi,
				jd.point,
        jd.idPengguna,
        l.id as id_lap, 
        l.tanggal, 
        l.id_pengaju, 
        l.id_job,
        l.jobdesc, 
        l.jenis, 
        l.progress, 
        l.kendala,
        l.solusi, 
        l.status_pekerjaan, 
        l.link,
				l.ket_hasil, 
        l.pihak, 
        l.keterangan, 
        l.nilai,  
        l.nilai_b,  
        l.nilai_pencapaian_a,  
        l.nilai_pencapaian_b, 
        l.status, 
        l.created_at
    ');
        $this->db->from('jobdesc_detail jd');

        // LEFT JOIN dengan laporan agar jobdesc tetap muncul meskipun tidak ada laporan
        $this->db->join('laporan l', "jd.id = l.id_job AND (l.tanggal IS NULL OR (l.tanggal >= '$start_date' AND l.tanggal <= '$end_date'))", 'left');

        $this->db->where('jd.idPengguna', $id);
        $this->db->where('jd.status', 1);

        // Menyaring status agar status = 3 tidak muncul
        $this->db->group_start();
        $this->db->where('l.status !=', 3);
        $this->db->or_where('l.status IS NULL');
        $this->db->group_end();

        // Urutan pertama berdasarkan jd.id (supaya jobdesc urut)
        $this->db->order_by('jd.id', 'ASC');

        // Urutan kedua berdasarkan tanggal laporan ASC dalam setiap jobdesc
        $this->db->order_by('l.tanggal', 'ASC');

        return $this->db->get()->result();
    }


    function getPencapaianMingguanRev1($start_date, $end_date, $id)
    {
        $this->db->select('
        jd.id, 
        jd.deskripsi, 
        jd.nilai as nilai_isi,
        jd.point,
        jd.idPengguna,
        l.id as id_lap, 
        l.tanggal, 
        l.id_pengaju, 
        l.id_job,
        l.jobdesc, 
        l.jenis, 
        l.progress, 
        l.kendala,
        l.solusi, 
        l.status_pekerjaan, 
        l.link,
        l.ket_hasil, 
        l.pihak, 
        l.keterangan, 
        l.nilai,  
        l.nilai_b,  
        l.nilai_pencapaian_a,  
        l.nilai_pencapaian_b, 
        l.status, 
        l.pencapaian,
        l.created_at
    ');
        $this->db->from('jobdesc_detail jd');

        // LEFT JOIN laporan dan filter waktu serta pencapaian di bagian ON
        $this->db->join('laporan l', "jd.id = l.id_job AND (l.tanggal IS NULL OR (l.tanggal >= '$start_date' AND l.tanggal <= '$end_date')) AND (l.pencapaian = 2 OR l.pencapaian IS NULL)", 'left');

        $this->db->where('jd.idPengguna', $id);
        $this->db->where('jd.status', 1);

        // Menyaring status agar status = 3 tidak muncul
        $this->db->group_start();
        $this->db->where('l.status !=', 3);
        $this->db->or_where('l.status IS NULL');
        $this->db->group_end();

        //$this->db->order_by('jd.id', 'ASC');
        $this->db->order_by('jd.id_urut', 'ASC');
        $this->db->order_by('l.tanggal', 'ASC');

        return $this->db->get()->result();
    }


    function getAllNilai($start_date, $end_date)
    {
        $this->db->select('
        pengguna.pengguna_id, 
        pengguna.nama, 
        pengguna.no_pegawai, 
        pengguna.jabatan, 
        COALESCE(AVG(laporan.nilai), 0) AS rataNilai
    ');
        $this->db->from('pengguna');
        $this->db->join(
            'laporan',
            'pengguna.pengguna_id = laporan.id_pengaju 
        AND laporan.tanggal >= "' . $start_date . '" 
        AND laporan.tanggal <= "' . $end_date . '" 
        AND laporan.status = 0',
            'inner' // Ubah dari LEFT JOIN ke INNER JOIN
        );
        $this->db->group_by('pengguna.pengguna_id, pengguna.nama, pengguna.no_pegawai, pengguna.jabatan');
        $this->db->order_by('pengguna.nama', 'ASC');

        return $this->db->get()->result();
    }




    //Update 12 06 2025
    // function getLaporanMingguanRev2($start_date, $end_date, $id)
    // {
    //     $this->db->select('
    //     jd.id, 
    //     jd.deskripsi, 
				// jd.nilai as nilai_isi,
				// jd.point,
    //     jd.idPengguna,
    //     l.id as id_lap, 
    //     l.tanggal, 
    //     l.id_pengaju, 
    //     l.id_job,
    //     l.jobdesc, 
    //     l.jenis, 
    //     l.progress, 
    //     l.kendala,
    //     l.solusi, 
    //     l.status_pekerjaan, 
    //     l.link,
				// l.ket_hasil, 
    //     l.pihak, 
    //     l.keterangan, 
    //     l.nilai,  
    //     l.nilai_b,  
    //     l.nilai_pencapaian_a,  
    //     l.nilai_pencapaian_b, 
    //     l.status, 
    //     l.created_at
    // ');
    //     $this->db->from('jobdesc_detail jd');

    //     // LEFT JOIN dengan laporan agar jobdesc tetap muncul meskipun tidak ada laporan
    //     // $this->db->join('laporan l', "jd.id = l.id_job AND (l.tanggal IS NULL OR (l.tanggal >= '$start_date' AND l.tanggal <= '$end_date'))", 'left');
    //     $this->db->join('laporan l', "jd.id = l.id_job AND l.id_pengaju = '$id' AND (l.tanggal >= '$start_date' AND l.tanggal <= '$end_date')", 'left');

    //     $this->db->where('jd.idPengguna', $id);
    //     $this->db->where('jd.status', 1);


    //     // Urutan pertama berdasarkan jd.id (supaya jobdesc urut)
    //     //$this->db->order_by('jd.id', 'ASC');
    //     $this->db->order_by('jd.id_urut', 'ASC');

    //     // Urutan kedua berdasarkan tanggal laporan ASC dalam setiap jobdesc
    //     $this->db->order_by('l.tanggal', 'ASC');

    //     return $this->db->get()->result();
    // }
    
            // Update Laporan Mingguan Rev2 dengan penanganan laporan terpisah / unlinked
        // Pastikan kolom id_task_beta_log tersedia di tabel laporan (aman & idempoten)
        public function ensureBetaSyncColumn()
        {
            static $checked = false;
            if ($checked) {
                return true;
            }
            $checked = true;
            $prevDebug = $this->db->db_debug;
            $this->db->db_debug = FALSE;
            $q = @$this->db->query("SHOW COLUMNS FROM `laporan` LIKE 'id_task_beta_log'");
            if ($q && $q->num_rows() === 0) {
                @$this->db->query("ALTER TABLE `laporan` ADD COLUMN `id_task_beta_log` INT(11) DEFAULT NULL AFTER `status`, ADD KEY `idx_task_beta_log` (`id_task_beta_log`)");
            }
            $this->db->db_debug = $prevDebug;
            return true;
        }

        // UPDATE PERMANEN: Menampilkan Jobdesk Baru untuk minggu berjalan & Jobdesk Lama untuk histori minggu lalu
        // UPDATE PERMANEN: Menarik Jobdesk Berdasarkan Rentang Tanggal Berlaku (Date Range Versioning)
        function getLaporanMingguanRev2($start_date, $end_date, $id)
    {
        $this->ensureBetaSyncColumn();
        $id        = (int)$id;
        $start_esc = $this->db->escape($start_date);
        $end_esc   = $this->db->escape($end_date);

        // Pilih 1 versi jobdesc aktif untuk minggu ini agar tidak double saat 2 versi overlap di minggu yang sama
        $active_jobdesc_id = null;
        $q_hdr = $this->db->query("
            SELECT j.id
            FROM jobdesc j
            WHERE j.id_pengguna = {$id}
              AND (j.tgl_mulai IS NULL OR j.tgl_mulai = '0000-00-00' OR j.tgl_mulai <= {$end_esc})
              AND (j.tgl_selesai IS NULL OR j.tgl_selesai = '0000-00-00' OR j.tgl_selesai >= {$start_esc})
              AND EXISTS (
                    SELECT 1 FROM jobdesc_detail jd2
                    WHERE jd2.id_jobdesc = j.id
                      AND jd2.idPengguna = {$id}
                      AND jd2.status = 1
              )
            ORDER BY
                (
                    SELECT COUNT(*)
                    FROM jobdesc_detail jd3
                    INNER JOIN laporan l3
                        ON l3.id_job = jd3.id
                       AND l3.tanggal >= {$start_esc}
                       AND l3.tanggal <= {$end_esc}
                       AND (l3.status IS NULL OR l3.status != 3)
                    WHERE jd3.id_jobdesc = j.id
                      AND jd3.idPengguna = {$id}
                      AND jd3.status = 1
                ) DESC,
                CASE WHEN j.tgl_mulai IS NULL OR j.tgl_mulai = '0000-00-00' THEN 0 ELSE 1 END DESC,
                j.tgl_mulai DESC,
                j.id DESC
            LIMIT 1
        ");
        if ($q_hdr && $q_hdr->num_rows() > 0) {
            $active_jobdesc_id = (int)$q_hdr->row()->id;
        } else {
            // Fallback: ambil 1 versi jobdesc terbaru yang memiliki detail aktif
            $q_fb = $this->db->query("
                SELECT j.id
                FROM jobdesc j
                WHERE j.id_pengguna = {$id}
                  AND EXISTS (
                        SELECT 1 FROM jobdesc_detail jd2
                        WHERE jd2.id_jobdesc = j.id
                          AND jd2.idPengguna = {$id}
                          AND jd2.status = 1
                  )
                ORDER BY j.tgl_mulai DESC, j.id DESC
                LIMIT 1
            ");
            if ($q_fb && $q_fb->num_rows() > 0) {
                $active_jobdesc_id = (int)$q_fb->row()->id;
            }
        }

        $this->db->select('
            jd.id, 
            jd.deskripsi, 
            jd.nilai as nilai_isi,
            jd.point,
            jd.id_urut,
            jd.idPengguna,
            l.id as id_lap, 
            l.tanggal, 
            l.id_pengaju, 
            l.id_job,
            l.jobdesc, 
            l.jenis, 
            l.progress, 
            l.kendala,
            l.solusi, 
            l.status_pekerjaan, 
            l.link,
            l.ket_hasil, 
            l.pihak, 
            l.keterangan, 
            l.nilai,  
            l.nilai_b,  
            l.nilai_pencapaian_a,  
            l.nilai_pencapaian_b, 
            l.status, 
            l.id_task_beta_log,
            l.created_at
        ');
        $this->db->from('jobdesc_detail jd');
        $this->db->join(
            'laporan l',
            "jd.id = l.id_job AND l.tanggal >= {$start_esc} AND l.tanggal <= {$end_esc} AND (l.status IS NULL OR l.status != 3)",
            'left'
        );
        $this->db->where('jd.idPengguna', $id);
        $this->db->where('jd.status', 1);

        if ($active_jobdesc_id !== null) {
            // Tampilkan detail dari 1 versi jobdesc aktif; detail versi lama hanya ikut jika sudah ada laporan terisi di minggu ini
            $this->db->group_start();
                $this->db->where('jd.id_jobdesc', $active_jobdesc_id);
                $this->db->or_where('l.id IS NOT NULL', null, false);
            $this->db->group_end();
        }

        $this->db->order_by('jd.point', 'ASC');
        $this->db->order_by('jd.id_urut', 'ASC');
        $this->db->order_by('l.tanggal', 'ASC');

        $rows = $this->db->get()->result();
        if (empty($rows)) {
            return $rows; // pemanggil punya fallback sendiri
        }

        return array_merge($rows, $this->_getLaporanLepas($start_date, $end_date, $id, $rows));
    }

    /**
     * Laporan yang id_job-nya tidak lagi menunjuk ke poin jobdesk yang tampil
     * (poin dihapus / dibuat ulang). Tetap ditampilkan agar isi laporan tidak terlihat hilang.
     * Barisnya tidak punya point, jadi tidak membuat kolom nilai baru (tandanya: is_lepas = 1).
     */
    private function _getLaporanLepas($start_date, $end_date, $id, array $rows)
    {
        $tampil = [];
        foreach ($rows as $r) {
            if (!empty($r->id_lap)) {
                $tampil[(int)$r->id_lap] = true;
            }
        }

        $this->db->select('
            l.id as id_lap, 
            l.tanggal, 
            l.id_pengaju, 
            l.id_job,
            l.jobdesc, 
            l.jenis, 
            l.progress, 
            l.kendala,
            l.solusi, 
            l.status_pekerjaan, 
            l.link,
            l.ket_hasil, 
            l.pihak, 
            l.keterangan, 
            l.nilai,  
            l.nilai_b,  
            l.nilai_pencapaian_a,  
            l.nilai_pencapaian_b, 
            l.status, 
            l.id_task_beta_log,
            l.created_at,
            jd.deskripsi as deskripsi_lama
        ');
        $this->db->from('laporan l');
        $this->db->join('jobdesc_detail jd', 'jd.id = l.id_job AND jd.idPengguna = l.id_pengaju', 'left');
        $this->db->where('l.id_pengaju', (int)$id);
        $this->db->where('l.tanggal >=', $start_date);
        $this->db->where('l.tanggal <=', $end_date);
        $this->db->where('(l.status IS NULL OR l.status != 3)', null, false);
        $this->db->order_by('l.id_job', 'ASC');
        $this->db->order_by('l.tanggal', 'ASC');

        $lepas = [];
        foreach ($this->db->get()->result() as $l) {
            if (isset($tampil[(int)$l->id_lap])) {
                continue;
            }
            $nama = trim((string)$l->deskripsi_lama) !== '' ? $l->deskripsi_lama : htmlspecialchars(trim((string)$l->jobdesc), ENT_QUOTES, 'UTF-8');
            $l->deskripsi = $nama !== '' ? $nama : 'Jobdesk lama (sudah diubah)';
            $l->id        = 'lepas_' . (int)$l->id_job . '_' . md5($l->deskripsi);
            $l->nilai_isi = 2;
            $l->point     = null;
            $l->id_urut   = null;
            $l->is_lepas  = 1;
            $lepas[] = $l;
        }
        return $lepas;
    }



    function getPencapaianPerMingguRev2($start_date, $end_date, $id_pengguna)
    {
        $this->db->select('
        id, 
        tanggal, 
        id_pengguna, 
        detail, 
        link,
        keterangan,
        nilai_a,
        nilai_b,
        catatan_a,
        catatan_b,
        created_at
    ');
        $this->db->from('pencapaian');
        $this->db->where('tanggal >=', $start_date);
        $this->db->where('tanggal <=', $end_date);
        $this->db->where('id_pengguna', $id_pengguna);
        $this->db->order_by('tanggal', 'ASC');

        return $this->db->get()->result();
    }


    public function getProjectSelesaiPerMinggu($start_date, $end_date, $id_pengguna)
    {
        if (!$this->db->table_exists('task_proyek')) {
            return [];
        }

        if (function_exists('ensureTaskProyekSpColumns')) {
            ensureTaskProyekSpColumns();
        }

        $this->db->select('
            t.*,
            p_beri.nama AS nama_pemberi,
            p_beri.jabatan AS jabatan_pemberi,
            p_terima.nama AS nama_penerima,
            p_terima.jabatan AS jabatan_penerima
        ');
        $this->db->from('task_proyek t');
        $this->db->join('pengguna p_beri', 'p_beri.pengguna_id = t.id_pemberi', 'left');
        $this->db->join('pengguna p_terima', 'p_terima.pengguna_id = t.id_penerima', 'left');
        $this->db->where('t.is_deleted', 0);
        $this->db->where('t.id_penerima', $id_pengguna);

        // Selama belum selesai (status_task < 4), task tetap tampil terus sejak tgl_mulai/created_at.
        // Jika sudah selesai (status_task = 4), tampil pada minggu task tersebut selesai/berjalan.
        $this->db->group_start();
            $this->db->group_start();
                $this->db->where('t.status_task <', 4);
                $this->db->where("DATE(COALESCE(t.tgl_mulai, t.created_at)) <=", $end_date);
            $this->db->group_end();
            $this->db->or_group_start();
                $this->db->where('t.status_task', 4);
                $this->db->group_start();
                    $this->db->group_start();
                        $this->db->where("DATE(COALESCE(t.tgl_dinilai, t.tgl_submit, t.updated_at)) >=", $start_date);
                        $this->db->where("DATE(COALESCE(t.tgl_dinilai, t.tgl_submit, t.updated_at)) <=", $end_date);
                    $this->db->group_end();
                    $this->db->or_group_start();
                        $this->db->where("DATE(t.tgl_submit) >=", $start_date);
                        $this->db->where("DATE(t.tgl_submit) <=", $end_date);
                    $this->db->group_end();
                    $this->db->or_group_start();
                        $this->db->where("DATE(t.tgl_dinilai) >=", $start_date);
                        $this->db->where("DATE(t.tgl_dinilai) <=", $end_date);
                    $this->db->group_end();
                    $this->db->or_group_start();
                        $this->db->where("DATE(COALESCE(t.tgl_mulai, t.created_at)) <=", $end_date);
                        $this->db->where("DATE(COALESCE(t.tgl_dinilai, t.tgl_submit, t.updated_at)) >=", $start_date);
                    $this->db->group_end();
                $this->db->group_end();
            $this->db->group_end();
        $this->db->group_end();

        $this->db->order_by('FIELD(t.status_task, 3, 1, 0, 2, 4)', '', FALSE);
        $this->db->order_by('COALESCE(t.tgl_dinilai, t.tgl_submit, t.tgl_deadline, t.updated_at) DESC', '', FALSE);
        $this->db->order_by('t.id_task', 'DESC');

        $rows = $this->db->get()->result();
        if (!empty($rows) && function_exists('evaluateTaskDeadlineAndSp')) {
            foreach ($rows as $r) {
                evaluateTaskDeadlineAndSp($r, true);
            }
        }

        // Mulai Januari (LAPORAN_AUTO_START_DATE): ikut tampilkan Project aktif/selesai dari Penugasan & Rutin (task_beta)
        $autoStart = defined('LAPORAN_AUTO_START_DATE') ? LAPORAN_AUTO_START_DATE : '2027-01-01';
        if ($end_date >= $autoStart && $this->db->table_exists('task_beta')) {
            $this->db->select('
                t.id_task,
                t.kode_task,
                t.judul,
                t.deskripsi,
                t.nama_proyek,
                t.jenis_project AS jenis,
                t.prioritas,
                t.id_pemberi,
                t.id_penerima,
                t.tgl_mulai,
                t.tgl_deadline,
                t.progres,
                t.status_task,
                t.catatan_selesai AS catatan_bawahan,
                t.bukti_selesai,
                t.tgl_submit,
                t.rating_pelaksana AS rating_bintang,
                t.ulasan_atasan,
                t.tgl_dinilai,
                t.created_at,
                t.updated_at,
                p_beri.nama AS nama_pemberi,
                p_beri.jabatan AS jabatan_pemberi,
                p_terima.nama AS nama_penerima,
                p_terima.jabatan AS jabatan_penerima
            ');
            $this->db->from('task_beta t');
            $this->db->join('pengguna p_beri', 'p_beri.pengguna_id = t.id_pemberi', 'left');
            $this->db->join('pengguna p_terima', 'p_terima.pengguna_id = t.id_penerima', 'left');
            $this->db->where('t.is_deleted', 0);
            $this->db->where('t.kategori_tugas', 'project');
            $this->db->where('t.status_task !=', 5);
            $this->db->where('t.id_penerima', $id_pengguna);
            $this->db->group_start();
                $this->db->group_start();
                    $this->db->where('t.status_task <', 4);
                    $this->db->where("DATE(COALESCE(t.tgl_mulai, t.created_at)) <=", $end_date);
                $this->db->group_end();
                $this->db->or_group_start();
                    $this->db->where('t.status_task', 4);
                    $this->db->where("DATE(COALESCE(t.tgl_mulai, t.created_at)) <=", $end_date);
                    $this->db->where("DATE(COALESCE(t.tgl_dinilai, t.tgl_submit, t.updated_at)) >=", $start_date);
                $this->db->group_end();
            $this->db->group_end();
            $this->db->order_by('FIELD(t.status_task, 3, 1, 0, 2, 4)', '', FALSE);
            $this->db->order_by('COALESCE(t.tgl_dinilai, t.tgl_submit, t.tgl_deadline, t.updated_at) DESC', '', FALSE);
            $betaRows = $this->db->get()->result();
            foreach ($betaRows as $br) {
                if (!empty($br->bukti_selesai) && !preg_match('/^https?:\/\//i', $br->bukti_selesai) && strpos($br->bukti_selesai, 'uploads/') === 0) {
                    $br->bukti_selesai = base_url($br->bukti_selesai);
                }
                $br->sp_level    = 0;
                $br->is_late     = (!empty($br->tgl_deadline) && (int)$br->status_task < 4 && date('Y-m-d') > $br->tgl_deadline);
                $br->hari_telat  = $br->is_late ? (int)floor((strtotime(date('Y-m-d')) - strtotime($br->tgl_deadline)) / 86400) : 0;
                $br->max_bintang = $br->is_late ? 1 : 5;
                $br->is_revised  = ((int)$br->status_task === 3);
                $rows[] = $br;
            }
        }

        return $rows;
    }

    private function _weekBoundsFromDate($date)
    {
        $ts = !empty($date) ? strtotime($date) : time();
        if (!$ts) $ts = time();
        $dow = (int)date('N', $ts); // 1 (Mon) .. 7 (Sun)
        $monTs = strtotime('-' . ($dow - 1) . ' days', strtotime(date('Y-m-d', $ts)));
        $sunTs = $monTs + (6 * 86400);
        return [date('Y-m-d', $monTs), date('Y-m-d', $sunTs)];
    }

    public function getNilaiPointMap($id_pengguna, $monday, $friday)
    {
        $this->db->where('id_pengguna', $id_pengguna);
        $this->db->where('date >=', $monday);
        $this->db->where('date <=', $friday);
        $this->db->order_by('date', 'DESC');
        $this->db->order_by('id', 'DESC');
        $rows = $this->db->get('nilai_point')->result();

        $map = [];
        foreach ($rows as $np) {
            $pt = $np->point;
            if (!isset($map[$pt])) {
                $map[$pt] = clone $np;
            } else {
                if (($map[$pt]->nilai_a === '' || $map[$pt]->nilai_a === null) && isset($np->nilai_a) && $np->nilai_a !== '' && $np->nilai_a !== null) {
                    $map[$pt]->nilai_a = $np->nilai_a;
                }
                if (($map[$pt]->nilai_b === '' || $map[$pt]->nilai_b === null) && isset($np->nilai_b) && $np->nilai_b !== '' && $np->nilai_b !== null) {
                    $map[$pt]->nilai_b = $np->nilai_b;
                }
            }
        }
        return $map;
    }

    public function saveOrUpdateNilaiAdm($data)
    {
        list($mon, $sun) = $this->_weekBoundsFromDate($data['date'] ?? null);
        $this->db->where('point', $data['point']);
        $this->db->where('id_pengguna', $data['id_pengguna']);
        $this->db->where('date >=', $mon);
        $this->db->where('date <=', $sun);

        $query = $this->db->get('nilai_point');

        if ($query->num_rows() > 0) {
            $this->db->where('point', $data['point']);
            $this->db->where('id_pengguna', $data['id_pengguna']);
            $this->db->where('date >=', $mon);
            $this->db->where('date <=', $sun);
            $this->db->update('nilai_point', [
                'nilai_a' => $data['nilai_a']
            ]);
        } else {
            $this->db->insert('nilai_point', $data);
        }
    }

    public function saveOrUpdateNilaiAdmBatch($pengguna_id, $date, $items)
    {
        if (empty($items)) return;

        list($mon, $sun) = $this->_weekBoundsFromDate($date);
        $this->db->where('id_pengguna', $pengguna_id);
        $this->db->where('date >=', $mon);
        $this->db->where('date <=', $sun);
        $existing = $this->db->get('nilai_point')->result();
        $existing_points = [];
        foreach ($existing as $row) {
            $existing_points[$row->point][] = $row->id;
        }

        foreach ($items as $point => $nilai_a) {
            if ($nilai_a === '' || $nilai_a === null) continue;
            if (!empty($existing_points[$point])) {
                $this->db->where_in('id', $existing_points[$point]);
                $this->db->update('nilai_point', ['nilai_a' => $nilai_a]);
            } else {
                $this->db->insert('nilai_point', [
                    'point' => $point,
                    'nilai_a' => $nilai_a,
                    'id_pengguna' => $pengguna_id,
                    'date' => $date
                ]);
                $existing_points[$point] = [$this->db->insert_id()];
            }
        }
    }

    public function saveOrUpdateNilaiPenilaiBatch($pengguna_id, $date, $items)
    {
        if (empty($items)) return;

        list($mon, $sun) = $this->_weekBoundsFromDate($date);
        $this->db->where('id_pengguna', $pengguna_id);
        $this->db->where('date >=', $mon);
        $this->db->where('date <=', $sun);
        $existing = $this->db->get('nilai_point')->result();
        $existing_points = [];
        foreach ($existing as $row) {
            $existing_points[$row->point][] = $row->id;
        }

        foreach ($items as $point => $nilai_b) {
            if ($nilai_b === '' || $nilai_b === null) continue;
            if (!empty($existing_points[$point])) {
                $this->db->where_in('id', $existing_points[$point]);
                $this->db->update('nilai_point', ['nilai_b' => $nilai_b]);
            } else {
                $this->db->insert('nilai_point', [
                    'point'       => $point,
                    'nilai_b'     => $nilai_b,
                    'id_pengguna' => $pengguna_id,
                    'date'        => $date
                ]);
                $existing_points[$point] = [$this->db->insert_id()];
            }
        }
    }

    public function saveOrUpdateNilai($data)
    {
        list($mon, $sun) = $this->_weekBoundsFromDate($data['date'] ?? null);
        $this->db->where('point', $data['point']);
        $this->db->where('id_pengguna', $data['id_pengguna']);
        $this->db->where('date >=', $mon);
        $this->db->where('date <=', $sun);

        $query = $this->db->get('nilai_point');

        if ($query->num_rows() > 0) {
            $this->db->where('point', $data['point']);
            $this->db->where('id_pengguna', $data['id_pengguna']);
            $this->db->where('date >=', $mon);
            $this->db->where('date <=', $sun);
            $this->db->update('nilai_point', [
                'nilai_b' => $data['nilai_b']
            ]);
        } else {
            $this->db->insert('nilai_point', $data);
        }
    }

    public function saveOrUpdateNilaiUmumAdm($data)
    {
        list($mon, $sun) = $this->_weekBoundsFromDate($data['date'] ?? null);
        $this->db->where('id_pengguna', $data['id_pengguna']);
        $this->db->where('date >=', $mon);
        $this->db->where('date <=', $sun);
        $query = $this->db->get('penilaian_umum');

        if ($query->num_rows() > 0) {
            $upd = [
                'nilaia1' => $data['nilaia1'],
                'nilaia2' => $data['nilaia2'],
                'nilaia3' => $data['nilaia3'],
                'nilaia4' => $data['nilaia4'],
                'nilaia5' => $data['nilaia5'],
            ];
            for ($i = 1; $i <= 5; $i++) {
                if (array_key_exists('catatana' . $i, $data) && $data['catatana' . $i] !== null) {
                    $upd['catatana' . $i] = $data['catatana' . $i];
                }
            }
            $this->db->where('id_pengguna', $data['id_pengguna']);
            $this->db->where('date >=', $mon);
            $this->db->where('date <=', $sun);
            $this->db->update('penilaian_umum', $upd);
        } else {
            $this->db->insert('penilaian_umum', $data);
        }
    }

    public function saveOrUpdateNilaiUmum($data)
    {
        list($mon, $sun) = $this->_weekBoundsFromDate($data['date'] ?? null);
        $this->db->where('id_pengguna', $data['id_pengguna']);
        $this->db->where('date >=', $mon);
        $this->db->where('date <=', $sun);
        $query = $this->db->get('penilaian_umum');

        if ($query->num_rows() > 0) {
            $upd = [
                'nilaib1' => $data['nilaib1'],
                'nilaib2' => $data['nilaib2'],
                'nilaib3' => $data['nilaib3'],
                'nilaib4' => $data['nilaib4'],
                'nilaib5' => $data['nilaib5'],
            ];
            for ($i = 1; $i <= 5; $i++) {
                if (array_key_exists('catatanb' . $i, $data) && $data['catatanb' . $i] !== null) {
                    $upd['catatanb' . $i] = $data['catatanb' . $i];
                }
            }
            $this->db->where('id_pengguna', $data['id_pengguna']);
            $this->db->where('date >=', $mon);
            $this->db->where('date <=', $sun);
            $this->db->update('penilaian_umum', $upd);
        } else {
            $this->db->insert('penilaian_umum', $data);
        }
    }

    public function getPenilaianUmum($id_pengguna, $tanggal, $monday = null, $friday = null)
    {
        // 1. Ambil semua baris penilaian_umum untuk user ini dalam rentang minggu (atau tanggal yang diberikan)
        $this->db->where('id_pengguna', $id_pengguna);
        if (!empty($monday) && !empty($friday)) {
            $this->db->group_start();
                $this->db->where('date >=', $monday);
                $this->db->where('date <=', $friday);
                if (!empty($tanggal)) {
                    $this->db->or_where('date', $tanggal);
                }
            $this->db->group_end();
        } else if (!empty($tanggal)) {
            $this->db->where('date', $tanggal);
        }
        $this->db->order_by('date', 'DESC');
        $this->db->order_by('id', 'DESC');
        $rows = $this->db->get('penilaian_umum')->result();

        if (empty($rows)) {
            // Fallback toleransi tanggal (+/- 3 hari) jika ada selisih perhitungan offset
            if (!empty($monday) && !empty($friday)) {
                $ext_monday = date('Y-m-d', strtotime($monday . ' -3 days'));
                $ext_friday = date('Y-m-d', strtotime($friday . ' +3 days'));
                $this->db->where('id_pengguna', $id_pengguna);
                $this->db->where('date >=', $ext_monday);
                $this->db->where('date <=', $ext_friday);
                $this->db->order_by('date', 'DESC');
                $rows = $this->db->get('penilaian_umum')->result();
            }
        }

        if (empty($rows)) {
            return null;
        }

        // Susun objek gabungan agar nilai penilai A dan penilai B tidak saling menimpa bila tersimpan di tanggal berbeda
        $merged = (object)[
            'id' => $rows[0]->id ?? null,
            'id_pengguna' => $id_pengguna,
            'date' => $rows[0]->date ?? $tanggal,
            'nilaia1' => '', 'nilaib1' => '', 'catatana1' => '', 'catatanb1' => '',
            'nilaia2' => '', 'nilaib2' => '', 'catatana2' => '', 'catatanb2' => '',
            'nilaia3' => '', 'nilaib3' => '', 'catatana3' => '', 'catatanb3' => '',
            'nilaia4' => '', 'nilaib4' => '', 'catatana4' => '', 'catatanb4' => '',
            'nilaia5' => '', 'nilaib5' => '', 'catatana5' => '', 'catatanb5' => '',
        ];

        foreach ($rows as $r) {
            for ($i = 1; $i <= 5; $i++) {
                $na = "nilaia$i";
                $nb = "nilaib$i";
                $ca = "catatana$i";
                $cb = "catatanb$i";
                if ($merged->$na === '' && isset($r->$na) && $r->$na !== '' && $r->$na !== null) {
                    $merged->$na = $r->$na;
                }
                if ($merged->$nb === '' && isset($r->$nb) && $r->$nb !== '' && $r->$nb !== null) {
                    $merged->$nb = $r->$nb;
                }
                if ($merged->$ca === '' && isset($r->$ca) && $r->$ca !== '' && $r->$ca !== null) {
                    $merged->$ca = $r->$ca;
                }
                if ($merged->$cb === '' && isset($r->$cb) && $r->$cb !== '' && $r->$cb !== null) {
                    $merged->$cb = $r->$cb;
                }
            }
        }

        return $merged;
    }



    public function getAllPencapaianByTgl11($pengguna_id = NULL, $tglawal, $tglakhir)
    {
        $this->db->order_by('tanggal', 'ASC');

        $query = $this->db
            ->select('
            id,
            id_pengguna,
            tanggal,
            detail,
            link,
            keterangan,
            nilai_a,
            nilai_b,
            catatan_a,
            catatan_b
        ')
            ->from('pencapaian')
            ->where('tanggal >=', date('Y-m-d', strtotime($tglawal)))
            ->where('tanggal <=', date('Y-m-d', strtotime($tglakhir)));

        if ($pengguna_id != NULL) {
            $query->where('id_pengguna', $pengguna_id);
        }

        return $query->get()->result();
    }

    public function getAllPencapaianByTgl($pengguna_id = NULL, $tglawal, $tglakhir)
    {
        $this->db->order_by('pencapaian.tanggal', 'ASC');

        $query = $this->db
            ->select('
            pencapaian.id,
            pencapaian.id_pengguna,
            pencapaian.tanggal,
            pencapaian.detail,
            pencapaian.link,
            pencapaian.keterangan,
            pencapaian.nilai_a,
            pencapaian.nilai_b,
            pencapaian.catatan_a,
            pencapaian.catatan_b,
            pengguna.nama AS nama
        ')
            ->from('pencapaian')
            ->join('pengguna', 'pengguna.pengguna_id = pencapaian.id_pengguna', 'left')
            ->where('pencapaian.tanggal >=', date('Y-m-d', strtotime($tglawal)))
            ->where('pencapaian.tanggal <=', date('Y-m-d', strtotime($tglakhir)));

        if ($pengguna_id != NULL) {
            $query->where('pencapaian.id_pengguna', $pengguna_id);
        }

        return $query->get()->result();
    }

    function addPenilai($data)
    {
        $this->db->insert('laporan_penilai', $data);
        return $this->db->insert_id();
    }

    public function getKaryawanBelumIsiLaporanMingguan($monday = null, $friday = null)
    {
        if (empty($monday)) {
            $monday = date('Y-m-d', strtotime('monday this week'));
        }
        if (empty($friday)) {
            $friday = date('Y-m-d', strtotime('friday this week'));
        }

        $sql = "SELECT p.pengguna_id, p.nama, p.no_hp, p.jabatan
                FROM pengguna p
                WHERE p.is_active = 1 
                AND p.pengguna_id NOT IN (1, 727, 714, 84, 109, 110, 79, 54, 72, 81, 70, 58, 69, 57, 74, 56, 83, 55, 107, 86, 749)
                AND p.pengguna_id NOT IN (
                    SELECT DISTINCT id_pengaju 
                    FROM laporan 
                    WHERE tanggal BETWEEN ? AND ? AND status != 3
                )
                ORDER BY p.nama ASC";

        $query = $this->db->query($sql, array($monday, $friday));
        return $query->result();
    }

    public function getLaporanPerBulan($start_date, $end_date, $id_pengguna)
    {
        $this->db->select('
            l.id, 
            l.tanggal, 
            l.id_pengaju, 
            l.id_job,
            l.jobdesc, 
            l.jenis, 
            l.progress, 
            l.kendala,
            l.solusi, 
            l.status_pekerjaan, 
            l.link,
            l.ket_hasil, 
            l.pihak, 
            l.keterangan, 
            l.nilai,  
            l.nilai_b,  
            l.status, 
            l.created_at,
            jd.deskripsi as jobdesc_master,
            jd.point
        ');
        $this->db->from('laporan l');
        $this->db->join('jobdesc_detail jd', 'l.id_job = jd.id', 'left');
        $this->db->where('l.tanggal >=', $start_date);
        $this->db->where('l.tanggal <=', $end_date);
        $this->db->where('l.id_pengaju', $id_pengguna);
        $this->db->where('l.status !=', 3);
        $rows = $this->db->get()->result();

        $cur = strtotime($start_date);
        $end = strtotime($end_date);
        if (!$cur || !$end || $cur > $end) {
            return $rows;
        }

        $existing = [];
        foreach ($rows as $r) {
            if (!empty($r->tanggal)) {
                $t = date('Y-m-d', strtotime($r->tanggal));
                $existing[$t][] = $r;
            }
        }

        $result = [];
        while ($cur <= $end) {
            $ymd = date('Y-m-d', $cur);
            if (!empty($existing[$ymd])) {
                foreach ($existing[$ymd] as $r) {
                    $result[] = $r;
                }
            } else {
                $obj = new stdClass();
                $obj->id = null;
                $obj->tanggal = $ymd;
                $obj->id_pengaju = $id_pengguna;
                $obj->id_job = null;
                $obj->jobdesc = '-';
                $obj->jobdesc_master = '-';
                $obj->point = null;
                $obj->jenis = '';
                $obj->progress = '';
                $obj->kendala = '';
                $obj->solusi = '';
                $obj->status_pekerjaan = '';
                $obj->link = '';
                $obj->ket_hasil = '';
                $obj->pihak = '';
                $obj->keterangan = '';
                $obj->nilai = null;
                $obj->nilai_b = null;
                $obj->status = 1;
                $obj->created_at = null;
                $result[] = $obj;
            }
            $cur = strtotime('+1 day', $cur);
        }

        return $result;
    }

    /**
     * Rangkuman bulanan yang sumber datanya SAMA dengan print mingguan.
     * Mengambil data per minggu (Senin - Minggu) menggunakan getLaporanMingguanRev2
     * lalu digabung & disaring hanya tanggal di dalam bulan yang dipilih.
     * Tujuannya agar isi dan status "Terlambat" konsisten dengan print mingguan,
     * termasuk laporan yang id_job-nya tidak lagi terhubung ke jobdesk aktif.
     */
    public function getLaporanPerBulanRev2($start_date, $end_date, $id_pengguna)
    {
        $start_ts = strtotime($start_date);
        $end_ts   = strtotime($end_date);
        if (!$start_ts || !$end_ts || $start_ts > $end_ts) {
            return [];
        }

        $result = [];
        $seen   = [];
        $cur    = strtotime('monday this week', $start_ts);

        while ($cur <= $end_ts) {
            $mon = date('Y-m-d', $cur);
            $sun = date('Y-m-d', strtotime('sunday this week', $cur));

            // Sama persis dengan Laporan::print_mingguan
            $weekly = $this->getLaporanMingguanRev2($mon, $sun, $id_pengguna);
            $is_fallback = false;
            if (empty($weekly)) {
                $weekly = $this->getLaporanPerMinggu($mon, $sun, $id_pengguna);
                $is_fallback = true;
            }

            foreach ($weekly as $r) {
                if (empty($r->tanggal)) {
                    continue; // jobdesk yang belum diisi
                }
                $tgl = date('Y-m-d', strtotime($r->tanggal));
                if ($tgl < $start_date || $tgl > $end_date) {
                    continue; // minggu yang terpotong awal/akhir bulan
                }

                $key = $is_fallback ? 'f' . $r->id : 'l' . (isset($r->id_lap) ? $r->id_lap : '');
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                if (!$is_fallback) {
                    $r->jobdesc_master = $r->deskripsi;
                }
                $result[] = $r;
            }

            $cur = strtotime('+1 week', $cur);
        }

        usort($result, function ($a, $b) {
            $ta = date('Y-m-d', strtotime($a->tanggal));
            $tb = date('Y-m-d', strtotime($b->tanggal));
            if ($ta !== $tb) {
                return strcmp($ta, $tb);
            }
            $pa = isset($a->point) ? (int)$a->point : 0;
            $pb = isset($b->point) ? (int)$b->point : 0;
            if ($pa !== $pb) {
                return $pa - $pb;
            }
            $ua = isset($a->id_urut) ? (int)$a->id_urut : 0;
            $ub = isset($b->id_urut) ? (int)$b->id_urut : 0;
            return $ua - $ub;
        });

        return $result;
    }


    public function getPencapaianPerBulan($start_date, $end_date, $id_pengguna)
    {
        $this->db->select('
            id, 
            tanggal, 
            id_pengguna, 
            detail, 
            link,
            keterangan,
            nilai_a,
            nilai_b,
            catatan_a,
            catatan_b,
            created_at
        ');
        $this->db->from('pencapaian');
        $this->db->where('tanggal >=', $start_date);
        $this->db->where('tanggal <=', $end_date);
        $this->db->where('id_pengguna', $id_pengguna);
        $this->db->order_by('COALESCE(tanggal, created_at) ASC', '', FALSE);

        return $this->db->get()->result();
    }

    public function getRekapStatusBulan($start_date, $end_date, $id_pengguna)
    {
        $sql = "SELECT 
                    COUNT(*) as total_pekerjaan,
                    SUM(CASE WHEN UPPER(status_pekerjaan) LIKE '%SELESAI%' THEN 1 ELSE 0 END) as total_selesai,
                    SUM(CASE WHEN UPPER(status_pekerjaan) LIKE '%PROSES%' THEN 1 ELSE 0 END) as total_proses,
                    SUM(CASE WHEN UPPER(status_pekerjaan) LIKE '%KENDALA%' OR UPPER(status_pekerjaan) LIKE '%PENDING%' OR UPPER(status_pekerjaan) LIKE '%TIDAK%' THEN 1 ELSE 0 END) as total_kendala
                FROM laporan 
                WHERE (tanggal BETWEEN ? AND ?)
                AND id_pengaju = ? 
                AND status != 3";

        $query = $this->db->query($sql, array($start_date, $end_date, $id_pengguna));
        return $query->row();
    }
}

