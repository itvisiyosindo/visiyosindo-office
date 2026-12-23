<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_checklist_xray extends CI_Model
{
    private $table = 'checklist_kebersihan_xray';
    private static $schemaChecked = false;

    public static function defaultItems()
    {
        return [
            1  => 'Lantai ruangan bersih dari debu dan kotoran',
            2  => 'Dinding dan sudut ruangan bersih',
            3  => 'Meja dan permukaan ruangan bersih',
            4  => 'Pintu dan gagang pintu bersih',
            5  => 'Tempat sampah bersih dan tidak penuh',
            6  => 'Bagian luar Mobile X-Ray bersih',
            7  => 'Panel kontrol dan pegangan Mobile X-Ray bersih',
            8  => 'Kabel dan aksesori Mobile X-Ray tertata rapi',
            9  => 'Area penyimpanan Mobile X-Ray bersih dan rapi',
            10 => 'Ruangan dalam kondisi rapi dan tidak berdebu',
        ];
    }

    /**
     * Validasi dan normalisasi 10 item checklist dari input POST.
     * Mengembalikan array ['items' => ..., 'total_ya' => int, 'total_tidak' => int, 'error' => string|null].
     */
    public static function normalizeItems(array $statusInput, array $ketInput)
    {
        $defaults = self::defaultItems();
        $items = [];
        $totalYa = 0;
        $totalTidak = 0;

        foreach ($defaults as $no => $uraian) {
            $rawStatus = isset($statusInput[$no]) ? strtolower(trim((string) $statusInput[$no])) : '';
            if (!in_array($rawStatus, ['ya', 'tidak'], true)) {
                return [
                    'items' => [],
                    'total_ya' => 0,
                    'total_tidak' => 0,
                    'error' => 'Item nomor ' . $no . ' wajib dipilih Ya atau Tidak.',
                ];
            }

            if ($rawStatus === 'ya') {
                $totalYa++;
            } else {
                $totalTidak++;
            }

            $ket = isset($ketInput[$no]) ? trim((string) $ketInput[$no]) : '';
            $items[] = [
                'no'         => $no,
                'uraian'     => $uraian,
                'status'     => $rawStatus,
                'keterangan' => substr($ket, 0, 255),
            ];
        }

        return [
            'items'       => $items,
            'total_ya'    => $totalYa,
            'total_tidak' => $totalTidak,
            'error'       => null,
        ];
    }

    public function ensureSchema()
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `{$this->table}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tanggal` DATE NOT NULL,
                `nama_ruangan` VARCHAR(120) NOT NULL DEFAULT 'Ruangan X-Ray',
                `items_json` TEXT NOT NULL,
                `total_ya` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `total_tidak` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `kesimpulan` ENUM('bersih', 'perlu_ulang') NOT NULL DEFAULT 'bersih',
                `catatan` TEXT DEFAULT NULL,
                `petugas_id` INT DEFAULT NULL,
                `petugas_nama` VARCHAR(120) NOT NULL DEFAULT '',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_tanggal_ruangan` (`tanggal`, `nama_ruangan`),
                KEY `idx_tanggal` (`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function getByDateAndRoom($tanggal, $namaRuangan)
    {
        $this->ensureSchema();
        $row = $this->db
            ->where('tanggal', $tanggal)
            ->where('nama_ruangan', $namaRuangan)
            ->limit(1)
            ->get($this->table)
            ->row();
        return $this->hydrateRow($row);
    }

    public function getByDate($tanggal)
    {
        $this->ensureSchema();
        $rows = $this->db
            ->where('tanggal', $tanggal)
            ->order_by('updated_at', 'DESC')
            ->get($this->table)
            ->result();
        return array_map([$this, 'hydrateRow'], $rows);
    }

    public function getById($id)
    {
        $this->ensureSchema();
        $row = $this->db
            ->where('id', (int) $id)
            ->limit(1)
            ->get($this->table)
            ->row();
        return $this->hydrateRow($row);
    }

    public function getHistory($bulan = '', $ruangan = '')
    {
        $this->ensureSchema();
        $this->db->from($this->table);

        if ($bulan !== '' && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $this->db->where('tanggal >=', $bulan . '-01');
            $this->db->where('tanggal <=', date('Y-m-t', strtotime($bulan . '-01')));
        }
        if ($ruangan !== '') {
            $this->db->where('nama_ruangan', $ruangan);
        }

        $rows = $this->db
            ->order_by('tanggal', 'DESC')
            ->order_by('updated_at', 'DESC')
            ->limit(200)
            ->get()
            ->result();

        return array_map([$this, 'hydrateRow'], $rows);
    }

    public function getKnownRooms()
    {
        $this->ensureSchema();
        $rows = $this->db
            ->distinct()
            ->select('nama_ruangan')
            ->order_by('nama_ruangan', 'ASC')
            ->get($this->table)
            ->result();

        $rooms = [];
        foreach ($rows as $r) {
            if (!empty($r->nama_ruangan)) {
                $rooms[] = $r->nama_ruangan;
            }
        }
        if (empty($rooms)) {
            $rooms[] = 'Ruangan X-Ray';
        }
        return $rooms;
    }

    public function upsertDaily(array $data)
    {
        $this->ensureSchema();
        $existing = $this->db
            ->select('id')
            ->where('tanggal', $data['tanggal'])
            ->where('nama_ruangan', $data['nama_ruangan'])
            ->limit(1)
            ->get($this->table)
            ->row();

        $now = date('Y-m-d H:i:s');
        if ($existing) {
            $data['updated_at'] = $now;
            $this->db->where('id', (int) $existing->id)->update($this->table, $data);
            return (int) $existing->id;
        }

        $data['created_at'] = $now;
        $data['updated_at'] = $now;
        $this->db->insert($this->table, $data);
        return (int) $this->db->insert_id();
    }

    public function deleteById($id)
    {
        $this->ensureSchema();
        return $this->db->where('id', (int) $id)->delete($this->table);
    }

    private function hydrateRow($row)
    {
        if (!$row) {
            return null;
        }
        $decoded = json_decode((string) $row->items_json, true);
        $row->items = is_array($decoded) ? $decoded : [];
        return $row;
    }
}
