<?php
if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Md_calonpelanggan extends CI_Model
{

    function addcalon($data)
    {
        $this->db->insert('calonpelanggan', $data);
    }
    function addpic($data)
    {
        $this->db->insert('calonpelangganpic', $data);
    }
    function addpiccalon($data)
    {
        $this->db->insert_batch('calonpelangganpic', $data);
    }

    function addberkasdokumenpelanggan($data1)
    {
        //$this->db->where('length(linkberkas)>0');
        $this->db->insert_batch('pelanggananberkas', $data1);
    }

    function addberkasdokumenlainpelanggan($data1)
    {
        //$this->db->where('length(linkberkas)>0');
        $this->db->insert_batch('pelanggananberkaslainnya', $data1);
    }


    function addpelanggan($data)
    {
        $this->db->insert('pelangganan', $data);
    }

    function updatecalonmejadipelanggan($idcalon)
    {
        $this->db->where('id', $idcalon);
        $this->db->update('calonpelanggan', array('statuscaloncustomer' => 0));
    }

    function update($id, $data)
    {
        $this->db->where('id', $id);
        $this->db->update('calonpelanggan', $data);
    }
    function updatepic($id, $data)
    {
        $this->db->where('id', $id);
        $this->db->update('calonpelangganpic', $data);
    }
    function hapus($id, $pengguna_id)
    {
        $data = array(
            'deleted' => 1
        );
        if ($pengguna_id != '33') {
            $data['pengguna_id'] = $pengguna_id;
        }
        $this->db->where('id', $id);
        $this->db->where('calonpelanggan.statuscaloncustomer', 1);
        $this->db->update('calonpelanggan', $data);
    }
    function hapusmodality($id, $pengguna_id)
    {
        $data = array(
            'deleted' => 1
        );
        if ($pengguna_id != '33') {
            $data['pengguna_id'] = $pengguna_id;
        }
        $this->db->where('id', $id);
        $this->db->update('pelanggananmodality', $data);
    }
    function hapuspic($id, $pengguna_id)
    {
        $data = array(
            'deleted' => 1
        );
        if ($pengguna_id != '33') {
            $data['pengguna_id'] = $pengguna_id;
        }
        $this->db->where('id', $id);
        $this->db->update('calonpelangganpic', $data);
    }

    function getAllCalonPelanggan($filterIds = null)
    {
        $this->db->order_by('calonpelanggan.id', 'desc');
        $dt = $this->datatables
            ->select('
				calonpelanggan.id,
                calonpelanggan.kodecaloncustomer,
                pengguna.nama as namamarketing,
				calonpelanggan.namacaloncustomer,
				calonpelanggan.statuscaloncustomer,
				calonpelanggan.tipecustomer,
				calonpelanggan.kelascustomer,
				calonpelanggan.namapihakketiga,
				calonpelanggan.provinsi as id_prov,
                provinsi.nama as provinsi,
                calonpelanggan.kota as id_kota,
                kota.nama as kota,
                calonpelanggan.alamatcaloncustomer,
                calonpelanggan.email,
                calonpelanggan.website,
                calonpelanggan.data_created
            ')
            ->from('calonpelanggan')
            ->join('pengguna', 'pengguna.pengguna_id = calonpelanggan.pengguna_id', 'left')
            ->join('provinsi', 'calonpelanggan.provinsi = provinsi.kode', 'left')
            ->join('kota', 'calonpelanggan.kota = kota.id', 'left')
            ->where('calonpelanggan.statuscaloncustomer', 1)
            ->where('calonpelanggan.deleted', 0);

        if (!empty($filterIds)) {
            $idArr = is_array($filterIds) ? $filterIds : explode(',', (string)$filterIds);
            $cleanIds = array_values(array_unique(array_filter(array_map('intval', $idArr), function ($v) {
                return $v > 0;
            })));
            if (!empty($cleanIds)) {
                $dt->where_in('calonpelanggan.id', $cleanIds);
            }
        }

        return $dt->generate();
    }
    function getAllCalonPelangganByPenggunaID($pengguna_id)
    {
        $this->db->order_by('calonpelanggan.id', 'desc');
        return $this->datatables
            ->select('
				calonpelanggan.id,
                calonpelanggan.kodecaloncustomer,
                pengguna.nama as namamarketing,
				calonpelanggan.namacaloncustomer,
				calonpelanggan.statuscaloncustomer,
				calonpelanggan.tipecustomer,
				calonpelanggan.kelascustomer,
				calonpelanggan.namapihakketiga,
				calonpelanggan.provinsi as id_prov,
                provinsi.nama as provinsi,
                calonpelanggan.kota as id_kota,
                kota.nama as kota,
                calonpelanggan.alamatcaloncustomer,
                calonpelanggan.email,
                calonpelanggan.website,
                calonpelanggan.data_created
            ')
            ->from('calonpelanggan')
            ->join('pengguna', 'pengguna.pengguna_id = calonpelanggan.pengguna_id', 'left')
            ->join('provinsi', 'calonpelanggan.provinsi = provinsi.kode', 'left')
            ->join('kota', 'calonpelanggan.kota = kota.id', 'left')
            ->where('calonpelanggan.statuscaloncustomer', 1)
            ->where('calonpelanggan.pengguna_id', $pengguna_id)
            ->generate();
    }
    function getAllCalonPelangganById($id)
    {
        $where = array('calonpelanggan.id' => $id);
        return $this->db
            ->select('
				calonpelanggan.id,
                calonpelanggan.kodecaloncustomer,
                pengguna.nama as namamarketing,
				calonpelanggan.namacaloncustomer,
				calonpelanggan.statuscaloncustomer,
				calonpelanggan.tipecustomer,
				calonpelanggan.kelascustomer,
				calonpelanggan.namapihakketiga,
				calonpelanggan.provinsi as id_prov,
                provinsi.nama as provinsi,
                calonpelanggan.kota as id_kota,
                kota.tipe,
                kota.nama as kota,
                calonpelanggan.alamatcaloncustomer,
                calonpelanggan.email,
                calonpelanggan.website,
                calonpelanggan.data_created
            ')
            ->join('pengguna', 'pengguna.pengguna_id = calonpelanggan.pengguna_id', 'left')
            ->join('provinsi', 'calonpelanggan.provinsi = provinsi.kode', 'left')
            ->join('kota', 'calonpelanggan.kota = kota.id', 'left')
            ->get_where('calonpelanggan', $where)
            ->result();
    }

    // Untuk export data ke Excel
    function getAllCalonPelangganByTGL($pengguna_id = NULL, $tglawal, $tglakhir)
    {
        $this->db->order_by('capel.data_created', 'DESC');
        $this->db->order_by('capel.id', 'DESC');
        $this->db->order_by('pelmod.id', 'ASC');
        $this->db->order_by('pic.id', 'ASC');
        //return $this->db
        $query = $this->db
            ->select('
                capel.id,
                capel.kodecaloncustomer,
                capel.idmarketing,
                p.nama as namamarketing,
				capel.namacaloncustomer,
				capel.statuscaloncustomer,
				capel.tipecustomer,
				capel.kelascustomer,
				capel.namapihakketiga,
				capel.provinsi as id_prov,
                prov.nama as provinsi,
                capel.kota as id_kota,
                kot.tipe,
                kot.nama as kota,
                capel.alamatcaloncustomer,
                capel.email,
                capel.website,
                capel.data_created,
                pelmod.id as id_modality,
                pelmod.nama as namamodality,
                pelmod.merk as merkmodality,
                masmod.nama as kategorimodality,
                pic.id as id_pic,
                pic.namapic,
                pic.jabatanpic,
                pic.teleponpic


            ')
            ->from('calonpelanggan capel')
            ->join('pengguna p', 'capel.idmarketing=p.pengguna_id')
            ->join('provinsi prov', 'capel.provinsi=prov.kode')
            ->join('kota kot', 'capel.kota = kot.id')
            ->join('pelanggananmodality pelmod', 'capel.id = pelmod.id_pelanggan AND pelmod.deleted = 0', 'left')
            ->join('masterkategorimodality masmod', 'pelmod.kategori=masmod.id', 'left')
            ->join('calonpelangganpic pic', 'capel.id=pic.idpic AND pic.deleted = 0', 'left')
            //->where('capel.idmarketing', $pengguna_id)
            ->where('capel.deleted', 0)
            ->where('capel.data_created >=', date('Y-m-d', strtotime($tglawal)))
            ->where('capel.data_created <=', date('Y-m-d', strtotime($tglakhir)));
        //->get()
        //->result();

        // Kondisi jika ada marketing yang dipilih
        if ($pengguna_id != NULL) {
            $query->where('capel.idmarketing', $pengguna_id);
        }

        return $query->get()->result();
    }


    function getAllPICCalonPelangganById($id)
    {
        $where = array(
            'calonpelangganpic.idpic' => $id,
            'calonpelangganpic.deleted' => 0
        );

        return $this->db
            ->select('
                 calonpelangganpic.id,    
                (CONCAT(calonpelangganpic.namapic,\' - \' ,calonpelangganpic.jabatanpic,\' - \',calonpelangganpic.teleponpic)) as namapic
            ')
            ->get_where('calonpelangganpic', $where)
            ->result();
    }

    function getAllModalityCalonPelangganan($id_pelanggan)
    {
        $this->db->order_by('id', 'DESC');
        return $this->datatables
            ->select('
            pelanggananmodality.id,
            pelanggananmodality.id_pelanggan,
            pelanggananmodality.kodepelanggan,
            pelanggananmodality.kategori as idkategori,
            masterkategorimodality.nama as kategori,
            pelanggananmodality.nama,
            pelanggananmodality.merk,
            pelanggananmodality.data_created
        ')
            ->from('pelanggananmodality')
            ->join('calonpelanggan', 'calonpelanggan.id=pelanggananmodality.id_pelanggan')
            ->join('masterkategorimodality', 'masterkategorimodality.id=pelanggananmodality.kategori')
            ->where('id_pelanggan', decrypt($id_pelanggan))
            ->where('pelanggananmodality.deleted', 0)
            ->generate();
    }
    function getAllPICCalonPelangganan($id_pelanggan)
    {
        $this->db->order_by('namapic', 'DESC');
        return $this->datatables
            ->select('
            calonpelangganpic.id,
            calonpelangganpic.namapic,
            calonpelangganpic.jabatanpic,
            calonpelangganpic.teleponpic,
            calonpelangganpic.idpic
        ')
            ->from('calonpelangganpic')
            ->where('idpic', decrypt($id_pelanggan))
            ->where('deleted', 0)
            ->generate();
    }

    function getPICByListIdCalon($id_list)
    {
        if (empty($id_list)) {
            return [];
        }
        return $this->db
            ->select('id, namapic, jabatanpic, teleponpic, idpic')
            ->from('calonpelangganpic')
            ->where_in('idpic', $id_list)
            ->where('deleted', 0)
            ->order_by('id', 'asc')
            ->get()->result();
    }

    function normalizeKotaNama($kotaNama)
    {
        $k = strtolower(trim((string)$kotaNama));
        $k = preg_replace('/[\.,\-\/\(\)]+/', ' ', $k);
        $k = preg_replace('/\s+/', ' ', trim($k));
        $k = preg_replace('/^(kota administrasi|kota adm|kota|kabupaten|kab)\s+/i', '', $k);
        return trim($k);
    }

    function normalizeNamaTokens($nama, $stripPrefix = false, $kotaNama = '')
    {
        $s = strtolower(trim((string)$nama));
        $s = preg_replace('/[\.,\-\/\(\)\'"]+/', ' ', $s);
        $s = preg_replace('/\s+/', ' ', trim($s));
        if ($stripPrefix) {
            $s = preg_replace('/^(rumah sakit umum daerah|rumah sakit umum|rumah sakit ibu dan anak|rumah sakit khusus|rumah sakit|rsud|rsu|rsia|rsk|rs|klinik utama|klinik pratama|klinik|puskesmas|pt|cv|ud)\s+/i', '', $s);
        }
        $kotaClean = $this->normalizeKotaNama($kotaNama);
        if ($kotaClean !== '' && strlen($kotaClean) >= 3) {
            $stripped = preg_replace('/\s+(?:kota\s+|kab(?:upaten)?\s+)?' . preg_quote($kotaClean, '/') . '$/i', '', $s);
            if ($stripped !== null && strlen(str_replace(' ', '', $stripped)) >= 3) {
                $s = trim($stripped);
            }
        }
        return trim($s);
    }

    function normalizeNamaCalon($nama, $stripPrefix = false, $kotaNama = '')
    {
        return str_replace(' ', '', $this->normalizeNamaTokens($nama, $stripPrefix, $kotaNama));
    }

    function normalizeAlamatCalon($alamat)
    {
        $a = strtolower(trim((string)$alamat));
        $a = preg_replace('/\bjalan\b/', 'jl', $a);
        $a = preg_replace('/\bnomor\b/', 'no', $a);
        $a = preg_replace('/\bkecamatan\b/', 'kec', $a);
        $a = preg_replace('/\bkelurahan\b/', 'kel', $a);
        $a = preg_replace('/\bkabupaten\b/', 'kab', $a);
        return preg_replace('/[^a-z0-9]+/', '', $a);
    }

    function checkDuplicateNamaCalon($nama, $excludeId = null, $alamat = '', $kotaId = null)
    {
        $kotaNama = '';
        if (!empty($kotaId)) {
            $kRow = $this->db->select('nama')->where('id', $kotaId)->get('kota')->row();
            if ($kRow) {
                $kotaNama = $kRow->nama;
            }
        }

        $normFull = $this->normalizeNamaCalon($nama, false, $kotaNama);
        $normCore = $this->normalizeNamaCalon($nama, true, $kotaNama);
        $coreWords = $this->normalizeNamaTokens($nama, true, $kotaNama);
        if ($normFull === '') {
            return null;
        }

        $this->db->select('calonpelanggan.id, calonpelanggan.kodecaloncustomer, calonpelanggan.namacaloncustomer, calonpelanggan.alamatcaloncustomer, calonpelanggan.kota as kota_id, kota.nama as kota, provinsi.nama as provinsi, pengguna.nama as namamarketing')
            ->from('calonpelanggan')
            ->join('pengguna', 'pengguna.pengguna_id = calonpelanggan.pengguna_id', 'left')
            ->join('provinsi', 'calonpelanggan.provinsi = provinsi.kode', 'left')
            ->join('kota', 'calonpelanggan.kota = kota.id', 'left')
            ->where('calonpelanggan.deleted', 0);

        if (!empty($excludeId)) {
            $this->db->where('calonpelanggan.id !=', $excludeId);
        }

        $normExpr = "REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(calonpelanggan.namacaloncustomer)), '.', ''), ',', ''), '-', ''), ' ', '')";
        $this->db->group_start()
            ->where($normExpr . ' = ' . $this->db->escape($normFull), NULL, FALSE);
        if ($coreWords !== '' && strlen(str_replace(' ', '', $coreWords)) >= 4) {
            $this->db->or_like('calonpelanggan.namacaloncustomer', $coreWords, 'both');
        }
        $normAlamat = $this->normalizeAlamatCalon($alamat);
        if (strlen($normAlamat) >= 15) {
            $addrExpr = "REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(calonpelanggan.alamatcaloncustomer)), '.', ''), ',', ''), '-', ''), ' ', '')";
            $this->db->or_where($addrExpr . ' = ' . $this->db->escape($normAlamat), NULL, FALSE);
        }
        $this->db->group_end();

        $query = $this->db->limit(40)->get();
        if (!$query) {
            return null;
        }
        $candidates = $query->result();
        foreach ($candidates as $row) {
            $rowKota = !empty($row->kota) ? $row->kota : $kotaNama;
            $rowFull = $this->normalizeNamaCalon($row->namacaloncustomer, false, $rowKota);
            $rowCore = $this->normalizeNamaCalon($row->namacaloncustomer, true, $rowKota);
            $sameOrEmptyKota = empty($kotaId) || empty($row->kota_id) || ((string)$kotaId === (string)$row->kota_id);
            if ($sameOrEmptyKota && ($rowFull === $normFull || ($normCore !== '' && strlen($normCore) >= 4 && $rowCore === $normCore))) {
                return $row;
            }
            if (strlen($normAlamat) >= 15) {
                $rowAddr = $this->normalizeAlamatCalon($row->alamatcaloncustomer);
                if ($rowAddr !== '' && $rowAddr === $normAlamat) {
                    return $row;
                }
            }
        }

        return null;
    }

    function searchSimilarCalon($nama, $alamat = '', $excludeId = null)
    {
        $nama = trim((string)$nama);
        $alamat = trim((string)$alamat);
        if (strlen($nama) < 3 && strlen($alamat) < 5) {
            return [];
        }

        $this->db->select('calonpelanggan.id, calonpelanggan.kodecaloncustomer, calonpelanggan.namacaloncustomer, calonpelanggan.alamatcaloncustomer, kota.nama as kota, provinsi.nama as provinsi, pengguna.nama as namamarketing')
            ->from('calonpelanggan')
            ->join('pengguna', 'pengguna.pengguna_id = calonpelanggan.pengguna_id', 'left')
            ->join('provinsi', 'calonpelanggan.provinsi = provinsi.kode', 'left')
            ->join('kota', 'calonpelanggan.kota = kota.id', 'left')
            ->where('calonpelanggan.deleted', 0);

        if (!empty($excludeId)) {
            $this->db->where('calonpelanggan.id !=', $excludeId);
        }

        $this->db->group_start();
        if (strlen($nama) >= 3) {
            $cleanKeyword = trim(preg_replace('/^(rumah sakit umum daerah|rumah sakit umum|rumah sakit|rsud|rsu|rsia|rs|pt|cv|klinik)\.?\s+/i', '', $nama));
            $this->db->like('calonpelanggan.namacaloncustomer', $nama, 'both');
            if ($cleanKeyword !== '' && strlen($cleanKeyword) >= 3 && strtolower($cleanKeyword) !== strtolower($nama)) {
                $this->db->or_like('calonpelanggan.namacaloncustomer', $cleanKeyword, 'both');
            }
        }
        if (strlen($alamat) >= 5) {
            $this->db->or_like('calonpelanggan.alamatcaloncustomer', $alamat, 'both');
        }
        $this->db->group_end();

        $this->db->order_by('calonpelanggan.namacaloncustomer', 'ASC');
        return $this->db->limit(8)->get()->result();
    }

    function getAllCalonPelangganFunnel()
    {
        $this->db->where('calonpelanggan.deleted', 0);
        $this->db->order_by('calonpelanggan.namacaloncustomer', 'ASC');
        return $this->db
            ->get('calonpelanggan')
            ->result();
    }

    function getAllCalonPelangganFunnelByPenggunaID($pengguna_id = null)
    {
        $this->db->where('calonpelanggan.deleted', 0);
        $this->db->order_by('calonpelanggan.namacaloncustomer', 'ASC');
        return $this->db
            ->get('calonpelanggan')
            ->result();
    }

    function getDetailCalonPelanggan($kodeTiket)
    {
        $this->db->order_by('t.created_at', 'DESC');
        return $this->datatables
            ->select('
                t.kode_tiket,
                p.provinsi,
				p.kota
            ')
            ->from('tiket t')
            ->join('calonpelanggan p', 't.id_cpelanggan=p.id_cpelanggan')
            ->where('t.kode_tiket', $kodeTiket)
            ->generate();
    }
    function getMasterBerkasPelanggan()
    {
        $this->db->order_by('id', 'ASC');
        return $this->db->get('masterberkaspelanggan')->result();
    }
    function getMasterJenisFakturPajak()
    {
        $this->db->order_by('id', 'ASC');
        return $this->db->get('masterjenisfakturpajak')->result();
    }
    function getMasterSyaratPembayaran()
    {
        $this->db->order_by('id', 'ASC');
        return $this->db->get('mastersyaratpembayaran')->result();
    }
    function getMasterBerkasLainPelanggan()
    {
        $this->db->order_by('id', 'ASC');
        return $this->db->get('masterberkaslainpelanggan')->result();
    }

    function getCalonNoUrut()
    {
        $nourut = $this->db->query("SELECT MAX(id) AS id FROM calonpelanggan;")->row(0);
        if ($nourut == null) {
            return 0;
        } else {
            return $nourut->id;
        }
    }
    function getNoUrut()
    {
        $nourut = $this->db->query("SELECT MAX(id) AS id FROM pelangganan;")->row(0);
        if ($nourut == null) {
            return 0;
        } else {
            return $nourut->id;
        }
    }
    function getmerkbyid($id)
    {
        $querys = "SELECT merk  FROM pelanggananmodality WHERE id=" . $id;
        $merk = $this->db->query($querys)->row(0);
        if ($merk == null) {
            return 0;
        } else {
            return $merk->merk;
        }
    }

    function getprovinsikota($id)
    {
        $querys = "SELECT (CONCAT(provinsi.nama,SPACE(1),'-',SPACE(1),kota.tipe,SPACE(1),kota.nama)) as provinsikota FROM calonpelanggan INNER JOIN provinsi ON calonpelanggan.provinsi = provinsi.kode INNER JOIN kota ON calonpelanggan.kota = kota.id WHERE calonpelanggan.id=" . $id;
        $provinsikota = $this->db->query($querys)->row(0);

        if ($provinsikota == null) {
            return 0;
        } else {
            return  $provinsikota->provinsikota;
        }
    }
    function getJumlahBerkasPelanggan()
    {
        $nourut = $this->db->query("SELECT COUNT(id) AS id FROM masterberkaspelanggan;")->row(0);
        if ($nourut == null) {
            return 0;
        } else {
            return $nourut->id;
        }
    }
    function getJumlahBerkasLainPelanggan()
    {
        $nourut = $this->db->query("SELECT COUNT(id) AS id FROM masterberkaslainpelanggan;")->row(0);
        if ($nourut == null) {
            return 0;
        } else {
            return $nourut->id;
        }
    }

    function groupDuplikatRows($rows)
    {
        $items = [];
        $byFull = [];
        $byCoreCity = [];
        $byCoreAny = [];
        $byAddr = [];

        foreach ($rows as $r) {
            $rawName = trim((string)($r->namacaloncustomer ?? ''));
            if ($rawName === '') {
                continue;
            }
            $idx = count($items);
            $kotaKey = $this->normalizeKotaNama($r->kota_nama ?? '');
            $provKey = trim((string)($r->provinsi ?? ''));
            $coreTokens = $this->normalizeNamaTokens($rawName, true, $kotaKey);
            $normCore = str_replace(' ', '', $coreTokens);
            $normFull = $this->normalizeNamaCalon($rawName, false, $kotaKey);
            $normAddr = $this->normalizeAlamatCalon($r->alamatcaloncustomer ?? '');

            $words = array_values(array_filter(explode(' ', $coreTokens), function ($w) {
                return strlen($w) >= 3;
            }));

            $items[$idx] = [
                'id'         => (int)$r->id,
                'nama'       => $rawName,
                'kota'       => $kotaKey,
                'prov'       => $provKey,
                'coreTokens' => $coreTokens,
                'normCore'   => $normCore,
                'normFull'   => $normFull,
                'normAddr'   => $normAddr,
                'words'      => $words,
            ];

            if ($normFull !== '') {
                $byFull[$normFull][] = $idx;
            }
            if (strlen($normCore) >= 4) {
                if ($kotaKey !== '') {
                    $byCoreCity[$normCore . '|' . $kotaKey][] = $idx;
                }
                $byCoreAny[$normCore][] = $idx;
            }
            if (strlen($normAddr) >= 18) {
                $byAddr[$normAddr][] = $idx;
            }
        }

        $n = count($items);
        if ($n < 2) {
            return [];
        }

        $parent = range(0, $n - 1);
        $find = function ($x) use (&$parent) {
            while ($parent[$x] !== $x) {
                $parent[$x] = $parent[$parent[$x]];
                $x = $parent[$x];
            }
            return $x;
        };
        $reasonByEdge = [];
        $union = function ($a, $b, $reason) use (&$parent, $find, &$reasonByEdge) {
            $ra = $find($a);
            $rb = $find($b);
            if ($ra !== $rb) {
                if ($ra < $rb) {
                    $parent[$rb] = $ra;
                    $reasonByEdge[$ra][$reason] = true;
                } else {
                    $parent[$ra] = $rb;
                    $reasonByEdge[$rb][$reason] = true;
                }
            } else {
                $reasonByEdge[$ra][$reason] = true;
            }
        };

        $sameRegion = function ($a, $b) use ($items) {
            $ka = $items[$a]['kota'];
            $kb = $items[$b]['kota'];
            if ($ka !== '' && $kb !== '') {
                return $ka === $kb;
            }
            $pa = $items[$a]['prov'];
            $pb = $items[$b]['prov'];
            return ($pa === '' || $pb === '' || $pa === $pb);
        };

        // 1. Nama penuh ter-normalisasi sama pada kota/wilayah yang cocok
        foreach ($byFull as $bucket) {
            $cnt = count($bucket);
            if ($cnt < 2) continue;
            for ($i = 0; $i < $cnt; $i++) {
                for ($j = $i + 1; $j < $cnt; $j++) {
                    if ($sameRegion($bucket[$i], $bucket[$j])) {
                        $union($bucket[$i], $bucket[$j], 'Nama sama');
                    }
                }
            }
        }

        // 2. Nama inti sama (mengabaikan prefix RS/RSU/RSUD/Rumah Sakit/Klinik & akhiran nama kota) pada kota sama
        foreach ($byCoreCity as $bucket) {
            $cnt = count($bucket);
            if ($cnt < 2) continue;
            for ($i = 1; $i < $cnt; $i++) {
                $union($bucket[0], $bucket[$i], 'Nama mirip');
            }
        }
        // Tangani kasus salah satu baris belum mengisi kolom kota tetapi nama inti & provinsi sama
        foreach ($byCoreAny as $bucket) {
            $cnt = count($bucket);
            if ($cnt < 2) continue;
            for ($i = 0; $i < $cnt; $i++) {
                if ($items[$bucket[$i]]['kota'] !== '') continue;
                for ($j = 0; $j < $cnt; $j++) {
                    if ($i === $j) continue;
                    if ($sameRegion($bucket[$i], $bucket[$j])) {
                        $union($bucket[$i], $bucket[$j], 'Nama mirip');
                    }
                }
            }
        }

        // 3. Alamat persis sama (ter-normalisasi >= 18 karakter) & nama saling terkait
        foreach ($byAddr as $bucket) {
            $cnt = count($bucket);
            if ($cnt < 2) continue;
            for ($i = 0; $i < $cnt; $i++) {
                for ($j = $i + 1; $j < $cnt; $j++) {
                    $ia = $items[$bucket[$i]];
                    $ib = $items[$bucket[$j]];
                    $overlap = !empty(array_intersect($ia['words'], $ib['words']));
                    $sim = 0.0;
                    if (!$overlap && $ia['normCore'] !== '' && $ib['normCore'] !== '') {
                        similar_text($ia['normCore'], $ib['normCore'], $sim);
                    }
                    if ($overlap || $sim >= 55.0) {
                        $union($bucket[$i], $bucket[$j], 'Alamat sama');
                    }
                }
            }
        }

        $components = [];
        for ($i = 0; $i < $n; $i++) {
            $root = $find($i);
            $components[$root][] = $i;
        }

        $groups = [];
        foreach ($components as $root => $members) {
            if (count($members) < 2) {
                continue;
            }
            $ids = [];
            $variasiMap = [];
            $coreCandidates = [];
            foreach ($members as $m) {
                $ids[] = $items[$m]['id'];
                $vKey = strtolower($items[$m]['nama']);
                if (!isset($variasiMap[$vKey])) {
                    $variasiMap[$vKey] = $items[$m]['nama'];
                }
                if ($items[$m]['coreTokens'] !== '') {
                    $coreCandidates[] = $items[$m]['coreTokens'];
                }
            }
            sort($ids);
            $variasi = array_values($variasiMap);
            $displayNama = $variasi[0];
            foreach ($variasi as $v) {
                if (strlen($v) < strlen($displayNama)) {
                    $displayNama = $v;
                }
            }

            $searchKeyword = $displayNama;
            if (count($variasi) > 1 && !empty($coreCandidates)) {
                $lcp = $coreCandidates[0];
                foreach ($coreCandidates as $cand) {
                    $maxLen = min(strlen($lcp), strlen($cand));
                    $k = 0;
                    while ($k < $maxLen && $lcp[$k] === $cand[$k]) {
                        $k++;
                    }
                    $lcp = trim(substr($lcp, 0, $k));
                }
                if (strlen($lcp) >= 4) {
                    $searchKeyword = $lcp;
                } else {
                    usort($coreCandidates, function ($a, $b) {
                        return strlen($a) - strlen($b);
                    });
                    $searchKeyword = $coreCandidates[0];
                }
            }

            $reasons = [];
            foreach ($members as $m) {
                if (!empty($reasonByEdge[$m])) {
                    foreach (array_keys($reasonByEdge[$m]) as $rk) {
                        $reasons[$rk] = true;
                    }
                }
            }
            if (!empty($reasonByEdge[$root])) {
                foreach (array_keys($reasonByEdge[$root]) as $rk) {
                    $reasons[$rk] = true;
                }
            }
            $alasan = (count($variasi) === 1) ? 'Nama sama' : implode(' & ', array_keys($reasons));
            if ($alasan === '') {
                $alasan = 'Nama/Alamat sama';
            }

            $groups[] = (object)[
                'nama'           => $displayNama,
                'jumlah'         => count($ids),
                'ids'            => $ids,
                'variasi'        => $variasi,
                'search_keyword' => $searchKeyword,
                'alasan'         => $alasan,
            ];
        }

        usort($groups, function ($a, $b) {
            if ($a->jumlah !== $b->jumlah) {
                return $b->jumlah - $a->jumlah;
            }
            return strcasecmp($a->nama, $b->nama);
        });

        return $groups;
    }

    function getDuplikatGroups()
    {
        $rows = $this->db
            ->select('c.id, c.namacaloncustomer, c.alamatcaloncustomer, c.kota, c.provinsi, k.nama as kota_nama')
            ->from('calonpelanggan c')
            ->join('kota k', 'c.kota = k.id', 'left')
            ->where('c.deleted', 0)
            ->where('c.statuscaloncustomer', 1)
            ->order_by('c.id', 'ASC')
            ->get()
            ->result();

        return $this->groupDuplikatRows($rows);
    }

    function getStatsCalon()
    {
        $base = "FROM calonpelanggan WHERE deleted = 0 AND statuscaloncustomer = 1";

        $total      = $this->db->query("SELECT COUNT(id) AS n $base")->row(0)->n ?? 0;
        $bulan_ini  = $this->db->query("SELECT COUNT(id) AS n $base AND MONTH(data_created)=MONTH(NOW()) AND YEAR(data_created)=YEAR(NOW())")->row(0)->n ?? 0;
        $dupGroups  = $this->getDuplikatGroups();
        $duplikat   = count($dupGroups);
        $jml_duplikat = 0;
        foreach ($dupGroups as $dg) {
            $jml_duplikat += (int)$dg->jumlah;
        }

        $per_marketing = $this->db->query("
            SELECT p.nama, COUNT(c.id) AS total
            FROM calonpelanggan c
            LEFT JOIN pengguna p ON p.pengguna_id = c.pengguna_id
            WHERE c.deleted = 0 AND c.statuscaloncustomer = 1
            GROUP BY c.pengguna_id
            ORDER BY total DESC
            LIMIT 10
        ")->result();

        $per_provinsi = $this->db->query("
            SELECT prov.nama as provinsi, COUNT(c.id) AS total
            FROM calonpelanggan c
            LEFT JOIN provinsi prov ON prov.kode = c.provinsi
            WHERE c.deleted = 0 AND c.statuscaloncustomer = 1
            GROUP BY c.provinsi
            ORDER BY total DESC
            LIMIT 10
        ")->result();

        $per_bulan = $this->db->query("
            SELECT DATE_FORMAT(data_created,'%Y-%m') as bulan, COUNT(id) AS total
            FROM calonpelanggan
            WHERE deleted = 0 AND statuscaloncustomer = 1
              AND data_created >= DATE_SUB(NOW(), INTERVAL 11 MONTH)
            GROUP BY bulan
            ORDER BY bulan ASC
        ")->result();

        return [
            'total'         => $total,
            'bulan_ini'     => $bulan_ini,
            'duplikat'      => (int)$duplikat,
            'jml_duplikat'  => (int)$jml_duplikat,
            'per_marketing' => $per_marketing,
            'per_provinsi'  => $per_provinsi,
            'per_bulan'     => $per_bulan,
        ];
    }

    function mergeDuplikatByIds($ids)
    {
        if (!is_array($ids)) {
            $ids = explode(',', (string)$ids);
        }
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) {
            return $v > 0;
        })));
        if (count($cleanIds) <= 1) {
            return ['merged_rows' => 0, 'moved_pics' => 0, 'master_id' => isset($cleanIds[0]) ? $cleanIds[0] : null];
        }

        $rows = $this->db
            ->where('deleted', 0)
            ->where('statuscaloncustomer', 1)
            ->where_in('id', $cleanIds)
            ->order_by('id', 'ASC')
            ->get('calonpelanggan')
            ->result();

        if (count($rows) <= 1) {
            return ['merged_rows' => 0, 'moved_pics' => 0, 'master_id' => isset($rows[0]) ? $rows[0]->id : null];
        }

        $master = $rows[0];
        $duplicates = array_slice($rows, 1);
        $dupIds = [];
        $enrichUpdate = [];
        $fillableFields = ['alamatcaloncustomer', 'email', 'website', 'provinsi', 'kota', 'tipecustomer', 'kelascustomer', 'namapihakketiga'];

        foreach ($duplicates as $dup) {
            $dupIds[] = (int)$dup->id;
            foreach ($fillableFields as $f) {
                $curVal = isset($enrichUpdate[$f]) ? $enrichUpdate[$f] : (isset($master->$f) ? trim((string)$master->$f) : '');
                $dupVal = isset($dup->$f) ? trim((string)$dup->$f) : '';
                if (($curVal === '' || $curVal === '-' || $curVal === '0') && $dupVal !== '' && $dupVal !== '-' && $dupVal !== '0') {
                    $enrichUpdate[$f] = $dup->$f;
                }
            }
        }

        $this->db->trans_start();

        if (!empty($enrichUpdate)) {
            $this->db->where('id', $master->id)->update('calonpelanggan', $enrichUpdate);
        }

        // Ambil kontak PIC yang sudah ada di data utama
        $masterPics = $this->db
            ->where('idpic', $master->id)
            ->where('deleted', 0)
            ->get('calonpelangganpic')
            ->result();

        $existingPicKeys = [];
        foreach ($masterPics as $mp) {
            $k = strtolower(trim((string)$mp->namapic)) . '|' . preg_replace('/[^0-9]/', '', (string)$mp->teleponpic);
            if ($k !== '|') {
                $existingPicKeys[$k] = true;
            }
        }

        // Ambil semua kontak PIC dari data duplikat
        $dupPics = $this->db
            ->where_in('idpic', $dupIds)
            ->where('deleted', 0)
            ->order_by('id', 'ASC')
            ->get('calonpelangganpic')
            ->result();

        $movedPics = 0;
        foreach ($dupPics as $dp) {
            $n = trim((string)$dp->namapic);
            $j = trim((string)$dp->jabatanpic);
            $t = trim((string)$dp->teleponpic);
            if ($n === '' && $j === '' && $t === '') {
                $this->db->where('id', $dp->id)->update('calonpelangganpic', ['deleted' => 1]);
                continue;
            }

            $k = strtolower($n) . '|' . preg_replace('/[^0-9]/', '', $t);
            if ($k !== '|' && isset($existingPicKeys[$k])) {
                $this->db->where('id', $dp->id)->update('calonpelangganpic', ['deleted' => 1]);
            } else {
                $this->db->where('id', $dp->id)->update('calonpelangganpic', ['idpic' => $master->id]);
                if ($k !== '|') {
                    $existingPicKeys[$k] = true;
                }
                $movedPics++;
            }
        }

        // Pindahkan relasi modality, funnel, dan pelangganan ke master
        $this->db->where_in('id_pelanggan', $dupIds)->update('pelanggananmodality', [
            'id_pelanggan'  => $master->id,
            'kodepelanggan' => $master->kodecaloncustomer
        ]);

        if ($this->db->table_exists('funnel')) {
            $this->db->where_in('idpelanggan', $dupIds)->update('funnel', ['idpelanggan' => $master->id]);
        }

        if ($this->db->table_exists('pelangganan')) {
            $this->db->where_in('idcalonpelanggan', $dupIds)->update('pelangganan', ['idcalonpelanggan' => $master->id]);
        }

        // Nonaktifkan (soft-delete) baris calonpelanggan yang duplikat
        $this->db->where_in('id', $dupIds)->update('calonpelanggan', ['deleted' => 1]);

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            return ['merged_rows' => 0, 'moved_pics' => 0, 'master_id' => null, 'error' => true];
        }

        return [
            'merged_rows' => count($dupIds),
            'moved_pics'  => $movedPics,
            'master_id'   => $master->id,
            'master_nama' => $master->namacaloncustomer
        ];
    }

    function mergeDuplikatByNama($nama)
    {
        $namaKey = strtolower(trim((string)$nama));
        if ($namaKey === '') {
            return ['merged_rows' => 0, 'moved_pics' => 0, 'master_id' => null];
        }

        $rows = $this->db
            ->select('id')
            ->where('deleted', 0)
            ->where('statuscaloncustomer', 1)
            ->where('LOWER(TRIM(namacaloncustomer)) =', $namaKey)
            ->order_by('id', 'ASC')
            ->get('calonpelanggan')
            ->result();

        $ids = array_map(function ($r) { return (int)$r->id; }, $rows);
        return $this->mergeDuplikatByIds($ids);
    }

    function mergeSemuaDuplikat()
    {
        $groups = $this->getDuplikatGroups();

        $totalGroups = 0;
        $totalMergedRows = 0;
        $totalMovedPics = 0;

        foreach ($groups as $g) {
            $res = $this->mergeDuplikatByIds($g->ids);
            if (!empty($res['merged_rows'])) {
                $totalGroups++;
                $totalMergedRows += $res['merged_rows'];
                $totalMovedPics  += $res['moved_pics'];
            }
        }

        return [
            'total_groups'      => $totalGroups,
            'total_merged_rows' => $totalMergedRows,
            'total_moved_pics'  => $totalMovedPics
        ];
    }
}
