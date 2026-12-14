<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_internal_chat extends CI_Model
{
    private $_linkCache = null;

    public function __construct()
    {
        parent::__construct();
        $this->ensureTablesExist();
    }

    public function ensureTablesExist()
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        @$this->db->query("CREATE TABLE IF NOT EXISTS `internal_chat_rooms` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `room_type` ENUM('division','project') NOT NULL DEFAULT 'project',
            `title` VARCHAR(200) NOT NULL,
            `description` TEXT DEFAULT NULL,
            `divisi_id` INT(11) DEFAULT NULL,
            `wa_group_key` VARCHAR(64) DEFAULT NULL,
            `status` ENUM('ongoing','finished') NOT NULL DEFAULT 'ongoing',
            `ref_type` VARCHAR(40) DEFAULT NULL,
            `ref_id` VARCHAR(64) DEFAULT NULL,
            `ref_label` VARCHAR(255) DEFAULT NULL,
            `ref_url` VARCHAR(255) DEFAULT NULL,
            `is_default` TINYINT(1) NOT NULL DEFAULT 0,
            `created_by` INT(11) NOT NULL DEFAULT 0,
            `last_message_at` DATETIME DEFAULT NULL,
            `last_message_preview` VARCHAR(255) DEFAULT NULL,
            `deleted_at` DATETIME DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_divisi_default` (`divisi_id`),
            UNIQUE KEY `uq_wa_group_key` (`wa_group_key`),
            KEY `idx_room_type_status` (`room_type`, `status`),
            KEY `idx_last_message_at` (`last_message_at`),
            KEY `idx_ref` (`ref_type`, `ref_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        @$this->db->query("CREATE TABLE IF NOT EXISTS `internal_chat_members` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `room_id` INT(11) NOT NULL,
            `pengguna_id` INT(11) NOT NULL,
            `role` ENUM('owner','member') NOT NULL DEFAULT 'member',
            `last_read_message_id` INT(11) NOT NULL DEFAULT 0,
            `joined_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_room_user` (`room_id`, `pengguna_id`),
            KEY `idx_pengguna` (`pengguna_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        @$this->db->query("CREATE TABLE IF NOT EXISTS `internal_chat_messages` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `room_id` INT(11) NOT NULL,
            `sender_id` INT(11) NOT NULL,
            `message` TEXT DEFAULT NULL,
            `gdrive_url` TEXT DEFAULT NULL,
            `gdrive_title` VARCHAR(255) DEFAULT NULL,
            `gdrive_file_id` VARCHAR(128) DEFAULT NULL,
            `gdrive_kind` VARCHAR(20) DEFAULT NULL,
            `image_path` VARCHAR(255) DEFAULT NULL,
            `image_expires_at` DATETIME DEFAULT NULL,
            `reply_to_id` INT(11) DEFAULT NULL,
            `forwarded_from_id` INT(11) DEFAULT NULL,
            `mention_ids` TEXT DEFAULT NULL,
            `edited_at` DATETIME DEFAULT NULL,
            `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
            `deleted_at` DATETIME DEFAULT NULL,
            `is_system` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_room_msg` (`room_id`, `id`),
            KEY `idx_reply_to` (`reply_to_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // Auto-upgrade kolom baru untuk instalasi yang sudah sempat membuat tabel sebelumnya
        $chkRoomCol = @$this->db->query("SHOW COLUMNS FROM `internal_chat_rooms` LIKE 'wa_group_key'");
        if ($chkRoomCol && $chkRoomCol->num_rows() === 0) {
            @$this->db->query("ALTER TABLE `internal_chat_rooms` ADD COLUMN `wa_group_key` VARCHAR(64) DEFAULT NULL AFTER `divisi_id`, ADD UNIQUE KEY `uq_wa_group_key` (`wa_group_key`)");
        }
        $chkRoomDel = @$this->db->query("SHOW COLUMNS FROM `internal_chat_rooms` LIKE 'deleted_at'");
        if ($chkRoomDel && $chkRoomDel->num_rows() === 0) {
            @$this->db->query("ALTER TABLE `internal_chat_rooms` ADD COLUMN `deleted_at` DATETIME DEFAULT NULL AFTER `last_message_preview`");
        }
        $msgColsToAdd = [
            'image_path'       => "VARCHAR(255) DEFAULT NULL AFTER `gdrive_kind`",
            'image_expires_at' => "DATETIME DEFAULT NULL AFTER `image_path`",
            'mention_ids'      => "TEXT DEFAULT NULL AFTER `forwarded_from_id`",
            'edited_at'        => "DATETIME DEFAULT NULL AFTER `mention_ids`",
            'is_deleted'       => "TINYINT(1) NOT NULL DEFAULT 0 AFTER `edited_at`",
            'deleted_at'       => "DATETIME DEFAULT NULL AFTER `is_deleted`",
        ];
        foreach ($msgColsToAdd as $col => $def) {
            $chkCol = @$this->db->query("SHOW COLUMNS FROM `internal_chat_messages` LIKE '{$col}'");
            if ($chkCol && $chkCol->num_rows() === 0) {
                @$this->db->query("ALTER TABLE `internal_chat_messages` ADD COLUMN `{$col}` {$def}");
            }
        }

        @$this->db->query("CREATE TABLE IF NOT EXISTS `internal_chat_account_links` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `jabatan_pengguna_id` INT(11) NOT NULL,
            `pribadi_pengguna_id` INT(11) NOT NULL,
            `created_by` INT(11) NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_jabatan_user` (`jabatan_pengguna_id`),
            KEY `idx_pribadi_user` (`pribadi_pengguna_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // Auto-seed pasangan GA (58) <-> GA_USER_ID (771 / Novemby) bila kedua akun ada di tabel pengguna
        $gaPribadiId = defined('GA_USER_ID') ? (int) GA_USER_ID : 771;
        if ($gaPribadiId > 0 && $gaPribadiId !== 58) {
            $chkCount = @$this->db->query(
                "SELECT COUNT(*) AS cnt FROM `pengguna` WHERE `pengguna_id` IN (58, ?)",
                [$gaPribadiId]
            )->row();
            if ($chkCount && (int) $chkCount->cnt === 2) {
                @$this->db->query(
                    "INSERT IGNORE INTO `internal_chat_account_links` (`jabatan_pengguna_id`, `pribadi_pengguna_id`, `created_by`) VALUES (58, ?, 0)",
                    [$gaPribadiId]
                );
            }
        }

        $this->db->db_debug = $origDebug;
    }

    /**
     * Pure helper: bangun peta grup akun jabatan <-> akun pribadi.
     * Setiap akun jabatan dipetakan ke akun pribadi (canonical), dan semua ID dalam satu grup saling terhubung.
     */
    public function buildLinkGroups($linkRows)
    {
        $toCanonical = [];
        $groups = [];
        foreach ((array) $linkRows as $row) {
            $jabId = (int) (is_array($row) ? ($row['jabatan_pengguna_id'] ?? 0) : ($row->jabatan_pengguna_id ?? 0));
            $priId = (int) (is_array($row) ? ($row['pribadi_pengguna_id'] ?? 0) : ($row->pribadi_pengguna_id ?? 0));
            if ($jabId <= 0 || $priId <= 0 || $jabId === $priId) {
                continue;
            }
            $toCanonical[$jabId] = $priId;
            if (!isset($toCanonical[$priId])) {
                $toCanonical[$priId] = $priId;
            }
            if (!isset($groups[$priId])) {
                $groups[$priId] = [$priId];
            }
            if (!in_array($jabId, $groups[$priId], true)) {
                $groups[$priId][] = $jabId;
            }
        }
        return [
            'to_canonical' => $toCanonical,
            'groups'       => $groups,
        ];
    }

    private function _getLinkMap($forceRefresh = false)
    {
        if ($this->_linkCache !== null && !$forceRefresh) {
            return $this->_linkCache;
        }
        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $rows = @$this->db->select('jabatan_pengguna_id, pribadi_pengguna_id')->from('internal_chat_account_links')->get()->result();
        $this->db->db_debug = $origDebug;

        $this->_linkCache = $this->buildLinkGroups($rows ?: []);
        return $this->_linkCache;
    }

    public function getCanonicalUserId($penggunaId)
    {
        $uid = (int) $penggunaId;
        if ($uid <= 0) {
            return 0;
        }
        $map = $this->_getLinkMap();
        return isset($map['to_canonical'][$uid]) ? (int) $map['to_canonical'][$uid] : $uid;
    }

    public function getLinkedUserIds($penggunaId)
    {
        $uid = (int) $penggunaId;
        if ($uid <= 0) {
            return [];
        }
        $map = $this->_getLinkMap();
        $canonical = isset($map['to_canonical'][$uid]) ? (int) $map['to_canonical'][$uid] : $uid;
        if (isset($map['groups'][$canonical])) {
            $ids = $map['groups'][$canonical];
            if (!in_array($uid, $ids, true)) {
                $ids[] = $uid;
            }
            return array_values(array_unique(array_map('intval', $ids)));
        }
        return [$uid];
    }

    public function expandLinkedUserIds($userIds)
    {
        $expanded = [];
        foreach ((array) $userIds as $uid) {
            $uid = (int) $uid;
            if ($uid <= 0) {
                continue;
            }
            foreach ($this->getLinkedUserIds($uid) as $lid) {
                $expanded[$lid] = $lid;
            }
        }
        return array_values($expanded);
    }

    public function getAccountLinks()
    {
        return $this->db
            ->select('l.id, l.jabatan_pengguna_id, l.pribadi_pengguna_id, l.created_at, pj.nama AS jabatan_nama, pj.jabatan AS jabatan_title, pp.nama AS pribadi_nama, pp.jabatan AS pribadi_title')
            ->from('internal_chat_account_links l')
            ->join('pengguna pj', 'pj.pengguna_id = l.jabatan_pengguna_id', 'left')
            ->join('pengguna pp', 'pp.pengguna_id = l.pribadi_pengguna_id', 'left')
            ->order_by('pp.nama', 'ASC')
            ->get()
            ->result();
    }

    public function saveAccountLink($jabatanId, $pribadiId, $actorId)
    {
        $jabatanId = (int) $jabatanId;
        $pribadiId = (int) $pribadiId;
        if ($jabatanId <= 0 || $pribadiId <= 0 || $jabatanId === $pribadiId) {
            return ['error' => 'Pilih dua akun yang berbeda (Akun Jabatan dan Akun Pribadi).'];
        }

        // Ganti tautan lama jika akun jabatan ini sudah pernah ditautkan
        $this->db->where('jabatan_pengguna_id', $jabatanId)->delete('internal_chat_account_links');
        $this->db->insert('internal_chat_account_links', [
            'jabatan_pengguna_id' => $jabatanId,
            'pribadi_pengguna_id' => $pribadiId,
            'created_by'          => (int) $actorId,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);
        $this->_getLinkMap(true);

        // Sinkronisasi keanggotaan room yang sudah ada agar kedua akun langsung melihat room yang sama
        $now = date('Y-m-d H:i:s');
        $this->db->query(
            "INSERT IGNORE INTO internal_chat_members (room_id, pengguna_id, role, last_read_message_id, joined_at)
             SELECT room_id, ?, role, last_read_message_id, ? FROM internal_chat_members WHERE pengguna_id = ?",
            [$pribadiId, $now, $jabatanId]
        );
        $this->db->query(
            "INSERT IGNORE INTO internal_chat_members (room_id, pengguna_id, role, last_read_message_id, joined_at)
             SELECT room_id, ?, role, last_read_message_id, ? FROM internal_chat_members WHERE pengguna_id = ?",
            [$jabatanId, $now, $pribadiId]
        );

        return ['ok' => true];
    }

    public function deleteAccountLink($linkId)
    {
        $this->db->where('id', (int) $linkId)->delete('internal_chat_account_links');
        $this->_getLinkMap(true);
        return true;
    }

    /**
     * Sinkronisasi otomatis grup default berdasarkan tabel `divisi`
     * dan memastikan anggota divisi terkait (beserta akun tertautnya) terdaftar di room divisinya.
     */
    public function syncDefaultDivisionRooms()
    {
        static $synced = false;
        if ($synced) {
            return;
        }
        $synced = true;

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        $now = date('Y-m-d H:i:s');
        $gaPribadiId = defined('GA_USER_ID') ? (int) GA_USER_ID : 771;

        // 1. Seed grup WA standar PT. Visi Yosindo Medikal beserta anggota terkaitnya
        $waGroups = [
            [
                'key'   => 'wa_visi_yosindo_medical',
                'title' => 'Visi Yosindo Medical',
                'desc'  => 'Grup utama seluruh karyawan PT. Visi Yosindo Medikal',
                'where' => "1=1",
            ],
            [
                'key'   => 'wa_marketing_vym',
                'title' => 'MARKETING PT. VYM',
                'desc'  => 'Grup koordinasi umum tim Marketing',
                'where' => "(p.id_divisi = 3 OR LOWER(COALESCE(p.jabatan,'')) LIKE '%marketing%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%sales%' OR LOWER(COALESCE(d.nama,'')) LIKE '%marketing%')",
            ],
            [
                'key'   => 'wa_teknisi_vym',
                'title' => 'TEKNISI MEDIKAL PT. VYM',
                'desc'  => 'Grup pembagian tugas & koordinasi tim Teknisi / Engineer',
                'where' => "(p.id_divisi = 7 OR LOWER(COALESCE(p.jabatan,'')) LIKE '%teknisi%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%engineer%' OR LOWER(COALESCE(d.nama,'')) LIKE '%teknisi%' OR LOWER(COALESCE(d.nama,'')) LIKE '%engineer%')",
            ],
            [
                'key'   => 'wa_visilab',
                'title' => 'VISILAB',
                'desc'  => 'Grup komunikasi & operasional tim Visilab',
                'where' => "(LOWER(COALESCE(p.jabatan,'')) LIKE '%visilab%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%penguji%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%kalibrasi%' OR LOWER(COALESCE(d.nama,'')) LIKE '%visilab%')",
            ],
            [
                'key'   => 'wa_gudang_vym',
                'title' => 'Gudang PT. VYM',
                'desc'  => 'Grup operasional Gudang, Warehouse, Logistik & Inventory',
                'where' => "(LOWER(COALESCE(p.jabatan,'')) LIKE '%gudang%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%warehouse%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%logistik%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%inventory%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%pjt%' OR LOWER(COALESCE(d.nama,'')) LIKE '%gudang%' OR LOWER(COALESCE(d.nama,'')) LIKE '%inventory%' OR LOWER(COALESCE(d.nama,'')) LIKE '%warehouse%' OR p.pengguna_id IN (7, 15, 33, 61, 749, 769))",
            ],
            [
                'key'   => 'wa_kepegawaian_vym',
                'title' => 'Kepegawaian VYM',
                'desc'  => 'Grup informasi Kepegawaian, HRD & General Affair (GA)',
                'where' => "(p.level IN ('Hrd','Ga') OR p.pengguna_id IN (58, {$gaPribadiId}) OR LOWER(COALESCE(p.jabatan,'')) LIKE '%hrd%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%hrga%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%kepegawaian%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%general affair%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%personalia%' OR LOWER(COALESCE(d.nama,'')) LIKE '%kepegawaian%' OR LOWER(COALESCE(d.nama,'')) LIKE '%hrd%' OR LOWER(COALESCE(d.nama,'')) LIKE '%ga%')",
            ],
            [
                'key'   => 'wa_izin_k3_iso_cdakb',
                'title' => 'IZIN K3 ISO CDAKB VYM',
                'desc'  => 'Grup koordinasi Legal, Perizinan, K3, ISO & CDAKB',
                'where' => "(p.id_divisi = 8 OR LOWER(COALESCE(p.jabatan,'')) LIKE '%legal%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%iso%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%cdakb%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%regulatory%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%k3%' OR LOWER(COALESCE(d.nama,'')) LIKE '%legal%')",
            ],
            [
                'key'   => 'wa_finance_accounting',
                'title' => 'Finance & Accounting PT. VYM',
                'desc'  => 'Grup koordinasi Finance, Accounting & Pajak',
                'where' => "(p.pengguna_id IN (54, 110, 79, 106, 107, 714, 764, 777, 87, 23, 64) OR LOWER(COALESCE(p.jabatan,'')) LIKE '%finance%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%accounting%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%keuangan%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%pajak%' OR LOWER(COALESCE(d.nama,'')) LIKE '%finance%' OR LOWER(COALESCE(d.nama,'')) LIKE '%accounting%')",
            ],
            [
                'key'   => 'wa_cro_vym',
                'title' => 'CRO / Customer Relation VYM',
                'desc'  => 'Grup koordinasi Customer Relation Officer (CRO)',
                'where' => "(p.id_divisi = 9 OR p.pengguna_id IN (33, 72, 725) OR LOWER(COALESCE(p.jabatan,'')) LIKE '%customer relation%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%cro%' OR LOWER(COALESCE(d.nama,'')) LIKE '%cro%')",
            ],
        ];

        foreach ($waGroups as $wg) {
            $room = @$this->db->get_where('internal_chat_rooms', ['wa_group_key' => $wg['key']])->row();
            if (!$room) {
                @$this->db->insert('internal_chat_rooms', [
                    'room_type'            => 'division',
                    'title'                => $wg['title'],
                    'description'          => $wg['desc'],
                    'divisi_id'            => null,
                    'wa_group_key'         => $wg['key'],
                    'status'               => 'ongoing',
                    'is_default'           => 1,
                    'created_by'           => 0,
                    'last_message_at'      => $now,
                    'last_message_preview' => 'Grup divisi default siap digunakan',
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ]);
                $roomId = (int) $this->db->insert_id();
            } else {
                if (!empty($room->deleted_at)) {
                    continue; // Grup pernah dihapus, jangan buat ulang atau sinkronkan lagi
                }
                $roomId = (int) $room->id;
            }

            if ($roomId > 0) {
                // Tambahkan anggota yang cocok + Pimpinan/Admin
                @$this->db->query(
                    "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                     SELECT ?, p.`pengguna_id`,
                            CASE WHEN (p.`level` = 'Administrator' OR p.`hirarki` = '1' OR p.`pengguna_id` IN (1, 54)) THEN 'owner' ELSE 'member' END,
                            ?
                     FROM `pengguna` p
                     LEFT JOIN `divisi` d ON d.`id_divisi` = p.`id_divisi`
                     WHERE (p.`is_active` = 1 OR p.`is_active` IS NULL)
                       AND (p.`status` = 1 OR p.`status` IS NULL)
                       AND ({$wg['where']} OR p.`level` = 'Administrator' OR p.`hirarki` = '1' OR p.`pengguna_id` IN (1, 54))",
                    [$roomId, $now]
                );
                // Sinkronkan akun jabatan/pribadi yang tertaut
                @$this->db->query(
                    "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                     SELECT m.room_id, l.pribadi_pengguna_id, m.role, ?
                     FROM `internal_chat_members` m
                     INNER JOIN `internal_chat_account_links` l ON l.jabatan_pengguna_id = m.pengguna_id
                     WHERE m.room_id = ?",
                    [$now, $roomId]
                );
                @$this->db->query(
                    "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                     SELECT m.room_id, l.jabatan_pengguna_id, m.role, ?
                     FROM `internal_chat_members` m
                     INNER JOIN `internal_chat_account_links` l ON l.pribadi_pengguna_id = m.pengguna_id
                     WHERE m.room_id = ?",
                    [$now, $roomId]
                );
            }
        }

        // 2. Sinkronkan juga divisi lain dari tabel `divisi` yang mungkin belum tercakup di atas
        $divQuery = @$this->db->query(
            "SELECT `id_divisi`, `nama`
             FROM `divisi`
             WHERE (`status` IS NULL OR `status` = 1)
               AND (`is_active` IS NULL OR `is_active` = 1)
             ORDER BY `nama` ASC"
        );
        $divisions = $divQuery ? $divQuery->result() : [];

        if (!empty($divisions)) {
            $now = date('Y-m-d H:i:s');
            foreach ($divisions as $div) {
                $divId = (int) $div->id_divisi;
                $divName = trim((string) ($div->nama ?? ''));
                if ($divId <= 0 || $divName === '') {
                    continue;
                }
                // Hindari duplikat dengan grup WA standar yang sudah dibuat di atas
                if (preg_match('/(marketing|teknisi|engineer|visilab|gudang|warehouse|logistik|inventory|kepegawaian|hrd|general affair|\bga\b|legal|finance|accounting|\bcro\b)/i', $divName)) {
                    continue;
                }
                $room = $this->db->get_where('internal_chat_rooms', ['divisi_id' => $divId])->row();
                if (!$room) {
                    $this->db->insert('internal_chat_rooms', [
                        'room_type'            => 'division',
                        'title'                => 'Divisi ' . $divName,
                        'description'          => 'Grup komunikasi umum divisi ' . $divName,
                        'divisi_id'            => $divId,
                        'status'               => 'ongoing',
                        'is_default'           => 1,
                        'created_by'           => 0,
                        'last_message_at'      => $now,
                        'last_message_preview' => 'Grup divisi default siap digunakan',
                        'created_at'           => $now,
                        'updated_at'           => $now,
                    ]);
                    $roomId = (int) $this->db->insert_id();
                } else {
                    if (!empty($room->deleted_at)) {
                        continue; // Grup divisi pernah dihapus
                    }
                    $roomId = (int) $room->id;
                }

                if ($roomId > 0) {
                    // 1. Tambahkan semua karyawan aktif di divisi ini
                    @$this->db->query(
                        "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                         SELECT ?, `pengguna_id`, 'member', ?
                         FROM `pengguna`
                         WHERE `id_divisi` = ? AND (`is_active` = 1 OR `is_active` IS NULL) AND (`status` = 1 OR `status` IS NULL)",
                        [$roomId, $now, $divId]
                    );
                    // 2. Tambahkan Pimpinan (Eksekutif/Direktur) & Administrator agar bisa memantau/mengatur semua grup divisi
                    @$this->db->query(
                        "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                         SELECT ?, `pengguna_id`, 'owner', ?
                         FROM `pengguna`
                         WHERE (`is_active` = 1 OR `is_active` IS NULL)
                           AND (`level` = 'Administrator' OR `hirarki` = '1' OR `pengguna_id` IN (1, 54))",
                        [$roomId, $now]
                    );
                    // 3. Pastikan akun jabatan/pribadi yang tertaut juga ikut masuk room divisi yang sama
                    @$this->db->query(
                        "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                         SELECT m.room_id, l.pribadi_pengguna_id, m.role, ?
                         FROM `internal_chat_members` m
                         INNER JOIN `internal_chat_account_links` l ON l.jabatan_pengguna_id = m.pengguna_id
                         WHERE m.room_id = ?",
                        [$now, $roomId]
                    );
                    @$this->db->query(
                        "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                         SELECT m.room_id, l.jabatan_pengguna_id, m.role, ?
                         FROM `internal_chat_members` m
                         INNER JOIN `internal_chat_account_links` l ON l.pribadi_pengguna_id = m.pengguna_id
                         WHERE m.room_id = ?",
                        [$now, $roomId]
                    );
                }
            }
        }

        $this->db->db_debug = $origDebug;
    }

    public function isMember($roomId, $penggunaId)
    {
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return null;
        }
        $row = $this->db
            ->select('m.id, m.role')
            ->from('internal_chat_members m')
            ->join('internal_chat_rooms r', 'r.id = m.room_id AND r.deleted_at IS NULL', 'inner')
            ->where('m.room_id', (int) $roomId)
            ->where_in('m.pengguna_id', $linkedIds)
            ->order_by("FIELD(m.role, 'owner', 'member')", '', FALSE)
            ->limit(1)
            ->get()
            ->row();
        return $row ?: null;
    }

    public function getTotalUnread($penggunaId)
    {
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($linkedIds), '?'));
        $params = array_merge($linkedIds, $linkedIds);
        $sql = "SELECT COUNT(msg.id) AS total_unread
                FROM (
                    SELECT m.room_id, MAX(m.last_read_message_id) AS max_read_id
                    FROM internal_chat_members m
                    INNER JOIN internal_chat_rooms r ON r.id = m.room_id AND r.deleted_at IS NULL
                    WHERE m.pengguna_id IN ({$placeholders})
                    GROUP BY m.room_id
                ) mem
                INNER JOIN internal_chat_messages msg
                   ON msg.room_id = mem.room_id
                  AND msg.id > mem.max_read_id
                  AND msg.sender_id NOT IN ({$placeholders})";
        $row = $this->db->query($sql, $params)->row();
        return $row ? (int) $row->total_unread : 0;
    }

    public function getRoomsForUser($penggunaId, $roomType = '', $status = '', $search = '')
    {
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($linkedIds), '?'));
        $params = array_merge($linkedIds, $linkedIds);
        $whereSql = "WHERE r.deleted_at IS NULL";

        if ($roomType === 'division' || $roomType === 'project') {
            $whereSql .= " AND r.room_type = ?";
            $params[] = $roomType;
        }
        if ($status === 'ongoing' || $status === 'finished') {
            $whereSql .= " AND r.status = ?";
            $params[] = $status;
        }
        $search = trim((string) $search);
        if ($search !== '') {
            $whereSql .= " AND (r.title LIKE ? OR r.ref_label LIKE ? OR r.description LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT
                    r.*,
                    mem.my_role,
                    mem.max_read_id AS last_read_message_id,
                    (SELECT COUNT(*) FROM internal_chat_members m2 WHERE m2.room_id = r.id) AS member_count,
                    (SELECT COUNT(*) FROM internal_chat_messages msg
                      WHERE msg.room_id = r.id
                        AND msg.id > mem.max_read_id
                        AND msg.sender_id NOT IN ({$ph})) AS unread_count
                FROM (
                    SELECT
                        room_id,
                        CASE WHEN SUM(CASE WHEN role = 'owner' THEN 1 ELSE 0 END) > 0 THEN 'owner' ELSE 'member' END AS my_role,
                        MAX(last_read_message_id) AS max_read_id
                    FROM internal_chat_members
                    WHERE pengguna_id IN ({$ph})
                    GROUP BY room_id
                ) mem
                INNER JOIN internal_chat_rooms r ON r.id = mem.room_id
                {$whereSql}
                ORDER BY COALESCE(r.last_message_at, r.created_at) DESC, r.id DESC";

        return $this->db->query($sql, $params)->result();
    }

    public function getRoomById($roomId)
    {
        return $this->db
            ->where('id', (int) $roomId)
            ->where('deleted_at IS NULL', null, FALSE)
            ->get('internal_chat_rooms')
            ->row();
    }

    public function deleteRoom($roomId)
    {
        $roomId = (int) $roomId;
        // Bersihkan foto sementara yang masih ada di room ini
        $imgs = $this->db
            ->select('image_path')
            ->from('internal_chat_messages')
            ->where('room_id', $roomId)
            ->where('image_path IS NOT NULL', null, FALSE)
            ->where("image_path <> ''", null, FALSE)
            ->get()
            ->result();
        foreach ((array) $imgs as $img) {
            $this->deletePhysicalImage($img->image_path);
        }
        $this->db->where('room_id', $roomId)->update('internal_chat_messages', ['image_path' => null]);

        $this->db->where('id', $roomId)->update('internal_chat_rooms', [
            'deleted_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->db->affected_rows() > 0;
    }

    /**
     * Daftar anggota room, dengan akun jabatan & akun pribadi yang tertaut digabung menjadi 1 entri.
     */
    public function getRoomMembers($roomId)
    {
        $rows = $this->db
            ->select('m.pengguna_id, m.role, m.joined_at, p.nama, p.jabatan, d.nama AS nama_divisi')
            ->from('internal_chat_members m')
            ->join('pengguna p', 'p.pengguna_id = m.pengguna_id', 'inner')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('m.room_id', (int) $roomId)
            ->order_by("FIELD(m.role, 'owner', 'member')", '', FALSE)
            ->order_by('p.nama', 'ASC')
            ->get()
            ->result();

        return $this->mergeUsersByLinks($rows);
    }

    /**
     * Pure helper: menggabungkan baris user/member yang terhubung lewat internal_chat_account_links
     * menjadi 1 baris terpadu (contoh: "Novemby Ardiansyah Putra (GA)").
     */
    public function mergeUsersByLinks($rows, $linkMap = null)
    {
        if ($linkMap === null) {
            $linkMap = $this->_getLinkMap();
        }
        $toCanonical = $linkMap['to_canonical'] ?? [];
        $merged = [];

        foreach ((array) $rows as $r) {
            $uid = (int) $r->pengguna_id;
            $canonical = isset($toCanonical[$uid]) ? (int) $toCanonical[$uid] : $uid;
            $isCanonical = ($uid === $canonical);

            if (!isset($merged[$canonical])) {
                $entry = clone $r;
                $entry->pengguna_id = $canonical;
                $entry->linked_ids = [$uid];
                $entry->alias_names = $isCanonical ? [] : [trim((string) $r->nama)];
                $entry->_has_canonical = $isCanonical;
                $merged[$canonical] = $entry;
            } else {
                $entry = $merged[$canonical];
                if (!in_array($uid, $entry->linked_ids, true)) {
                    $entry->linked_ids[] = $uid;
                }
                if (isset($r->role) && $r->role === 'owner') {
                    $entry->role = 'owner';
                }
                if ($isCanonical) {
                    // Prioritaskan nama & data dari akun pribadi, pindahkan nama sebelumnya ke alias
                    if (!$entry->_has_canonical && trim((string) $entry->nama) !== '') {
                        $entry->alias_names[] = trim((string) $entry->nama);
                    }
                    $entry->nama = $r->nama;
                    if (!empty($r->jabatan)) {
                        $entry->jabatan = $r->jabatan;
                    }
                    if (!empty($r->nama_divisi)) {
                        $entry->nama_divisi = $r->nama_divisi;
                    }
                    $entry->_has_canonical = true;
                } else {
                    $alias = trim((string) $r->nama);
                    if ($alias !== '' && strcasecmp($alias, trim((string) $entry->nama)) !== 0) {
                        $entry->alias_names[] = $alias;
                    }
                }
            }
        }

        $result = [];
        foreach ($merged as $entry) {
            $aliases = array_values(array_unique(array_filter($entry->alias_names)));
            if (!empty($aliases)) {
                $entry->nama = trim((string) $entry->nama) . ' (' . implode(' / ', $aliases) . ')';
            }
            unset($entry->alias_names, $entry->_has_canonical);
            $result[] = $entry;
        }
        return $result;
    }

    public function getRoomGdriveFiles($roomId)
    {
        return $this->db
            ->select('msg.id, msg.gdrive_url, msg.gdrive_title, msg.gdrive_file_id, msg.gdrive_kind, msg.created_at, p.nama AS sender_name')
            ->from('internal_chat_messages msg')
            ->join('pengguna p', 'p.pengguna_id = msg.sender_id', 'left')
            ->where('msg.room_id', (int) $roomId)
            ->where('msg.is_deleted', 0)
            ->where('msg.gdrive_url IS NOT NULL', null, FALSE)
            ->where("msg.gdrive_url <> ''", null, FALSE)
            ->order_by('msg.id', 'DESC')
            ->limit(100)
            ->get()
            ->result();
    }

    public function findExistingRoomByRef($refType, $refId, $penggunaId)
    {
        if (empty($refType) || $refType === 'manual' || empty($refId)) {
            return null;
        }
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return null;
        }
        return $this->db
            ->select('r.id, r.title, r.status')
            ->from('internal_chat_rooms r')
            ->join('internal_chat_members m', 'm.room_id = r.id', 'inner')
            ->where('r.ref_type', $refType)
            ->where('r.ref_id', (string) $refId)
            ->where('r.deleted_at IS NULL', null, FALSE)
            ->where_in('m.pengguna_id', $linkedIds)
            ->limit(1)
            ->get()
            ->row();
    }

    public function createRoom($roomData, $memberIds, $creatorId, $creatorName)
    {
        $now = date('Y-m-d H:i:s');
        $insert = [
            'room_type'            => ($roomData['room_type'] === 'division') ? 'division' : 'project',
            'title'                => mb_substr(trim((string) $roomData['title']), 0, 200),
            'description'          => trim((string) ($roomData['description'] ?? '')) ?: null,
            'divisi_id'            => null,
            'status'               => 'ongoing',
            'ref_type'             => !empty($roomData['ref_type']) && $roomData['ref_type'] !== 'manual' ? $roomData['ref_type'] : null,
            'ref_id'               => !empty($roomData['ref_id']) ? (string) $roomData['ref_id'] : null,
            'ref_label'            => !empty($roomData['ref_label']) ? mb_substr((string) $roomData['ref_label'], 0, 255) : null,
            'ref_url'              => !empty($roomData['ref_url']) ? mb_substr((string) $roomData['ref_url'], 0, 255) : null,
            'is_default'           => !empty($roomData['is_default']) ? 1 : 0,
            'created_by'           => (int) $creatorId,
            'last_message_at'      => $now,
            'last_message_preview' => 'Room dibuat oleh ' . $creatorName,
            'created_at'           => $now,
            'updated_at'           => $now,
        ];

        $this->db->insert('internal_chat_rooms', $insert);
        $roomId = (int) $this->db->insert_id();
        if ($roomId <= 0) {
            return 0;
        }

        // Pembuat (dan semua akun tertautnya) otomatis jadi owner
        $creatorLinked = $this->getLinkedUserIds($creatorId);
        foreach ($creatorLinked as $cid) {
            $this->db->query(
                "INSERT IGNORE INTO internal_chat_members (room_id, pengguna_id, role, joined_at) VALUES (?, ?, 'owner', ?)",
                [$roomId, $cid, $now]
            );
        }

        // Anggota yang dipilih otomatis di-expand ke akun jabatan & pribadinya
        $expandedMembers = $this->expandLinkedUserIds($memberIds);
        foreach ($expandedMembers as $mid) {
            if (in_array($mid, $creatorLinked, true)) {
                continue;
            }
            $this->db->query(
                "INSERT IGNORE INTO internal_chat_members (room_id, pengguna_id, role, joined_at) VALUES (?, ?, 'member', ?)",
                [$roomId, $mid, $now]
            );
        }

        // System message awal
        $sysText = 'Room "' . $insert['title'] . '" dibuat oleh ' . $creatorName;
        if (!empty($insert['ref_label'])) {
            $sysText .= ' (Ref: ' . $insert['ref_label'] . ')';
        }
        $msgId = $this->insertSystemMessage($roomId, (int) $creatorId, $sysText);
        if ($msgId > 0) {
            $this->markAsRead($roomId, (int) $creatorId, $msgId);
        }

        return $roomId;
    }

    public function insertSystemMessage($roomId, $actorId, $text)
    {
        $now = date('Y-m-d H:i:s');
        $this->db->insert('internal_chat_messages', [
            'room_id'    => (int) $roomId,
            'sender_id'  => (int) $actorId,
            'message'    => $text,
            'is_system'  => 1,
            'created_at' => $now,
        ]);
        $msgId = (int) $this->db->insert_id();

        $this->db->where('id', (int) $roomId)->update('internal_chat_rooms', [
            'last_message_at'      => $now,
            'last_message_preview' => mb_substr($text, 0, 250),
            'updated_at'           => $now,
        ]);
        return $msgId;
    }

    public function updateRoomStatus($roomId, $status, $actorId, $actorName)
    {
        $status = ($status === 'finished') ? 'finished' : 'ongoing';
        $this->db->where('id', (int) $roomId)->update('internal_chat_rooms', [
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $label = ($status === 'finished')
            ? ($actorName . ' menandai case ini Selesai (History tetap tersimpan).')
            : ($actorName . ' membuka kembali case ini (Status: On-going).');
        $this->insertSystemMessage($roomId, $actorId, $label);
        return true;
    }

    public function addMembers($roomId, $memberIds, $actorId, $actorName)
    {
        $now = date('Y-m-d H:i:s');
        $addedCanonicals = [];
        $addedNames = [];

        foreach ((array) $memberIds as $rawMid) {
            $rawMid = (int) $rawMid;
            if ($rawMid <= 0) {
                continue;
            }
            $canonical = $this->getCanonicalUserId($rawMid);
            if (isset($addedCanonicals[$canonical]) || $this->isMember($roomId, $canonical)) {
                continue;
            }

            $linkedIds = $this->getLinkedUserIds($canonical);
            $insertedAny = false;
            foreach ($linkedIds as $lid) {
                $user = $this->db->select('pengguna_id, nama')->get_where('pengguna', ['pengguna_id' => $lid, 'is_active' => 1])->row();
                if (!$user) {
                    continue;
                }
                $this->db->query(
                    "INSERT IGNORE INTO internal_chat_members (room_id, pengguna_id, role, joined_at) VALUES (?, ?, 'member', ?)",
                    [(int) $roomId, $lid, $now]
                );
                $insertedAny = true;
            }

            if ($insertedAny) {
                $addedCanonicals[$canonical] = true;
                $primary = $this->db->select('nama')->get_where('pengguna', ['pengguna_id' => $canonical])->row();
                if ($primary) {
                    $addedNames[] = $primary->nama;
                }
            }
        }

        if (!empty($addedNames)) {
            $this->insertSystemMessage($roomId, $actorId, $actorName . ' menambahkan ' . implode(', ', $addedNames) . ' ke room.');
        }
        return count($addedCanonicals);
    }

    public function removeMember($roomId, $targetId, $actorId, $actorName)
    {
        $canonical = $this->getCanonicalUserId($targetId);
        $linkedIds = $this->getLinkedUserIds($canonical);
        $target = $this->db->select('nama')->get_where('pengguna', ['pengguna_id' => $canonical])->row();

        $this->db
            ->where('room_id', (int) $roomId)
            ->where_in('pengguna_id', $linkedIds)
            ->delete('internal_chat_members');
        if ($this->db->affected_rows() > 0 && $target) {
            $this->insertSystemMessage($roomId, $actorId, $actorName . ' mengeluarkan ' . $target->nama . ' dari room.');
            return true;
        }
        return false;
    }

    public function getMessages($roomId, $afterId = 0, $limit = 100)
    {
        $roomId = (int) $roomId;
        $afterId = (int) $afterId;
        $limit = max(1, min(200, (int) $limit));

        $params = [$roomId];
        $afterSql = '';
        if ($afterId > 0) {
            $afterSql = 'AND m.id > ?';
            $params[] = $afterId;
        }

        $sql = "SELECT * FROM (
                    SELECT
                        m.id,
                        m.room_id,
                        m.sender_id,
                        p.nama AS sender_name,
                        p.jabatan AS sender_jabatan,
                        m.message,
                        m.gdrive_url,
                        m.gdrive_title,
                        m.gdrive_file_id,
                        m.gdrive_kind,
                        m.image_path,
                        m.image_expires_at,
                        m.reply_to_id,
                        rm.message AS reply_message,
                        rm.gdrive_title AS reply_gdrive_title,
                        rm.gdrive_url AS reply_gdrive_url,
                        rm.image_path AS reply_image_path,
                        rm.is_deleted AS reply_is_deleted,
                        rp.nama AS reply_sender_name,
                        m.forwarded_from_id,
                        m.mention_ids,
                        m.edited_at,
                        m.is_deleted,
                        m.deleted_at,
                        m.is_system,
                        m.created_at
                    FROM internal_chat_messages m
                    LEFT JOIN pengguna p ON p.pengguna_id = m.sender_id
                    LEFT JOIN internal_chat_messages rm ON rm.id = m.reply_to_id
                    LEFT JOIN pengguna rp ON rp.pengguna_id = rm.sender_id
                    WHERE m.room_id = ? {$afterSql}
                    ORDER BY m.id DESC
                    LIMIT {$limit}
                ) sub
                ORDER BY sub.id ASC";

        return $this->db->query($sql, $params)->result();
    }

    public function getMessageById($msgId)
    {
        return $this->db->get_where('internal_chat_messages', ['id' => (int) $msgId])->row();
    }

    /**
     * Parse URL Google Drive / Google Docs agar bisa dirender sebagai preview card.
     * Hanya menerima host drive.google.com atau docs.google.com (http/https).
     */
    public function parseGdriveUrl($rawUrl)
    {
        $url = trim((string) $rawUrl);
        if ($url === '') {
            return null;
        }
        $parts = @parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }
        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }
        if ($host !== 'drive.google.com' && $host !== 'docs.google.com') {
            return null;
        }

        $fileId = null;
        $kind = 'link';

        if (preg_match('#drive\.google\.com/file/d/([a-zA-Z0-9_-]+)#i', $url, $m)) {
            $fileId = $m[1];
            $kind = 'file';
        } elseif (preg_match('#drive\.google\.com/drive/(?:u/\d+/)?folders/([a-zA-Z0-9_-]+)#i', $url, $m)) {
            $fileId = $m[1];
            $kind = 'folder';
        } elseif (preg_match('#drive\.google\.com/(?:open|uc)\?[^\#]*\bid=([a-zA-Z0-9_-]+)#i', $url, $m)) {
            $fileId = $m[1];
            $kind = 'file';
        } elseif (preg_match('#docs\.google\.com/document/d/([a-zA-Z0-9_-]+)#i', $url, $m)) {
            $fileId = $m[1];
            $kind = 'doc';
        } elseif (preg_match('#docs\.google\.com/spreadsheets/d/([a-zA-Z0-9_-]+)#i', $url, $m)) {
            $fileId = $m[1];
            $kind = 'sheet';
        } elseif (preg_match('#docs\.google\.com/presentation/d/([a-zA-Z0-9_-]+)#i', $url, $m)) {
            $fileId = $m[1];
            $kind = 'slide';
        }

        return [
            'url'     => $url,
            'file_id' => $fileId,
            'kind'    => $kind,
        ];
    }

    public function sendMessage($roomId, $senderId, $senderName, $payload)
    {
        $roomId = (int) $roomId;
        $senderId = (int) $senderId;
        $text = trim((string) ($payload['message'] ?? ''));
        $rawGdrive = trim((string) ($payload['gdrive_url'] ?? ''));
        $gdriveTitle = mb_substr(trim((string) ($payload['gdrive_title'] ?? '')), 0, 255);
        $replyToId = !empty($payload['reply_to_id']) ? (int) $payload['reply_to_id'] : null;
        $forwardedFromId = !empty($payload['forwarded_from_id']) ? (int) $payload['forwarded_from_id'] : null;

        if ($rawGdrive === '' && $text !== '') {
            if (preg_match('#https?://(?:drive|docs)\.google\.com/[^\s<>"\']+#i', $text, $match)) {
                $rawGdrive = rtrim($match[0], '.,;)');
            }
        }

        $parsedDrive = null;
        if ($rawGdrive !== '') {
            $parsedDrive = $this->parseGdriveUrl($rawGdrive);
            if (!$parsedDrive) {
                return ['error' => 'Link harus berupa URL Google Drive / Google Docs yang valid (drive.google.com atau docs.google.com).'];
            }
        }

        $imagePath = trim((string) ($payload['image_path'] ?? ''));
        $imageExpiresAt = trim((string) ($payload['image_expires_at'] ?? ''));
        if ($imagePath !== '' && $imageExpiresAt === '') {
            $imageExpiresAt = date('Y-m-d H:i:s', time() + 86400);
        }

        if ($text === '' && !$parsedDrive && $imagePath === '') {
            return ['error' => 'Pesan, foto, atau link Google Drive tidak boleh kosong.'];
        }

        if ($replyToId !== null) {
            $replyRow = $this->db->select('id')->get_where('internal_chat_messages', [
                'id'      => $replyToId,
                'room_id' => $roomId,
            ])->row();
            if (!$replyRow) {
                $replyToId = null;
            }
        }

        $now = date('Y-m-d H:i:s');
        $rawMentions = $payload['mention_ids'] ?? [];
        if (!is_array($rawMentions)) {
            $rawMentions = array_filter(explode(',', (string) $rawMentions));
        }
        $senderLinked = $this->getLinkedUserIds($senderId);
        $validMentions = [];
        foreach ($rawMentions as $mid) {
            $mid = (int) $mid;
            if ($mid <= 0) {
                continue;
            }
            $canonical = $this->getCanonicalUserId($mid);
            if (in_array($canonical, $senderLinked, true)) {
                continue;
            }
            if ($this->isMember($roomId, $canonical)) {
                $validMentions[$canonical] = $canonical;
            }
        }
        $mentionList = array_values($validMentions);

        $insert = [
            'room_id'           => $roomId,
            'sender_id'         => $senderId,
            'message'           => $text !== '' ? $text : null,
            'gdrive_url'        => $parsedDrive ? $parsedDrive['url'] : null,
            'gdrive_title'      => ($parsedDrive && $gdriveTitle !== '') ? $gdriveTitle : null,
            'gdrive_file_id'    => $parsedDrive ? $parsedDrive['file_id'] : null,
            'gdrive_kind'       => $parsedDrive ? $parsedDrive['kind'] : null,
            'image_path'        => $imagePath !== '' ? $imagePath : null,
            'image_expires_at'  => ($imagePath !== '' && $imageExpiresAt !== '') ? $imageExpiresAt : null,
            'reply_to_id'       => $replyToId,
            'forwarded_from_id' => $forwardedFromId,
            'mention_ids'       => !empty($mentionList) ? json_encode($mentionList) : null,
            'is_system'         => 0,
            'created_at'        => $now,
        ];

        $this->db->insert('internal_chat_messages', $insert);
        $msgId = (int) $this->db->insert_id();

        $previewText = $text !== ''
            ? $text
            : ($imagePath !== ''
                ? '[Foto sementara 24 jam]'
                : ('[GDrive] ' . ($gdriveTitle !== '' ? $gdriveTitle : 'Lampiran Google Drive')));
        $preview = mb_substr($senderName . ': ' . preg_replace('/\s+/', ' ', $previewText), 0, 250);

        $this->db->where('id', $roomId)->update('internal_chat_rooms', [
            'last_message_at'      => $now,
            'last_message_preview' => $preview,
            'updated_at'           => $now,
        ]);

        $this->markAsRead($roomId, $senderId, $msgId);

        if (!empty($mentionList)) {
            $this->sendMentionWaNotifications($roomId, $mentionList, $senderName, $previewText);
        }

        $rows = $this->getMessages($roomId, $msgId - 1, 1);
        return ['message' => !empty($rows) ? $rows[0] : null];
    }

    /**
     * Pure helper: cek apakah pesan boleh diedit/dihapus oleh user (pengirim sendiri & maksimal 1 jam).
     */
    public function canModifyMessage($msg, $actorLinkedIds, $nowTs = null)
    {
        if (!$msg || (int) ($msg->is_system ?? 0) === 1 || (int) ($msg->is_deleted ?? 0) === 1) {
            return ['ok' => false, 'error' => 'Pesan tidak dapat diubah atau dihapus.'];
        }
        $senderId = (int) ($msg->sender_id ?? 0);
        if (!in_array($senderId, array_map('intval', (array) $actorLinkedIds), true)) {
            return ['ok' => false, 'error' => 'Anda hanya dapat mengubah/menghapus pesan Anda sendiri.'];
        }
        $createdTs = strtotime((string) ($msg->created_at ?? ''));
        $now = ($nowTs !== null) ? (int) $nowTs : time();
        if (!$createdTs || ($now - $createdTs) > 3600) {
            return ['ok' => false, 'error' => 'Pesan hanya dapat diedit atau dihapus maksimal 1 jam setelah dikirim.'];
        }
        return ['ok' => true];
    }

    public function editMessage($msgId, $actorId, $actorName, $newText)
    {
        $msg = $this->getMessageById($msgId);
        $check = $this->canModifyMessage($msg, $this->getLinkedUserIds($actorId));
        if (!$check['ok']) {
            return ['error' => $check['error']];
        }

        $text = trim((string) $newText);
        if ($text === '' && empty($msg->gdrive_url) && empty($msg->image_path)) {
            return ['error' => 'Isi pesan tidak boleh kosong.'];
        }

        $update = [
            'message'   => $text !== '' ? $text : null,
            'edited_at' => date('Y-m-d H:i:s'),
        ];

        // Jika teks hasil edit memuat link GDrive baru dan sebelumnya belum ada lampiran GDrive
        if (empty($msg->gdrive_url) && $text !== '' && preg_match('#https?://(?:drive|docs)\.google\.com/[^\s<>"\']+#i', $text, $match)) {
            $parsed = $this->parseGdriveUrl(rtrim($match[0], '.,;)'));
            if ($parsed) {
                $update['gdrive_url'] = $parsed['url'];
                $update['gdrive_file_id'] = $parsed['file_id'];
                $update['gdrive_kind'] = $parsed['kind'];
            }
        }

        $this->db->where('id', (int) $msg->id)->update('internal_chat_messages', $update);

        // Update preview room jika ini pesan terakhir
        $latest = $this->db->select('id')->from('internal_chat_messages')->where('room_id', (int) $msg->room_id)->order_by('id', 'DESC')->limit(1)->get()->row();
        if ($latest && (int) $latest->id === (int) $msg->id) {
            $previewText = $text !== '' ? $text : '[GDrive] Lampiran Google Drive';
            $this->db->where('id', (int) $msg->room_id)->update('internal_chat_rooms', [
                'last_message_preview' => mb_substr($actorName . ': ' . preg_replace('/\s+/', ' ', $previewText), 0, 250),
            ]);
        }

        $rows = $this->getMessages((int) $msg->room_id, (int) $msg->id - 1, 1);
        return ['message' => !empty($rows) ? $rows[0] : null];
    }

    public function deleteMessage($msgId, $actorId)
    {
        $msg = $this->getMessageById($msgId);
        $check = $this->canModifyMessage($msg, $this->getLinkedUserIds($actorId));
        if (!$check['ok']) {
            return ['error' => $check['error']];
        }

        $now = date('Y-m-d H:i:s');
        if (!empty($msg->image_path)) {
            $this->deletePhysicalImage($msg->image_path);
        }
        $this->db->where('id', (int) $msg->id)->update('internal_chat_messages', [
            'message'          => null,
            'gdrive_url'       => null,
            'gdrive_title'     => null,
            'gdrive_file_id'   => null,
            'gdrive_kind'      => null,
            'image_path'       => null,
            'image_expires_at' => null,
            'is_deleted'       => 1,
            'deleted_at'       => $now,
        ]);

        $latest = $this->db->select('id')->from('internal_chat_messages')->where('room_id', (int) $msg->room_id)->order_by('id', 'DESC')->limit(1)->get()->row();
        if ($latest && (int) $latest->id === (int) $msg->id) {
            $this->db->where('id', (int) $msg->room_id)->update('internal_chat_rooms', [
                'last_message_preview' => 'Pesan telah dihapus',
            ]);
        }

        $rows = $this->getMessages((int) $msg->room_id, (int) $msg->id - 1, 1);
        return ['message' => !empty($rows) ? $rows[0] : null];
    }

    /**
     * Pure helper: cek apakah foto sementara sudah melewati batas 24 jam.
     */
    public function isImageExpired($expiresAt, $nowTs = null)
    {
        if (empty($expiresAt)) {
            return false;
        }
        $expTs = strtotime((string) $expiresAt);
        if (!$expTs) {
            return false;
        }
        $now = ($nowTs !== null) ? (int) $nowTs : time();
        return $now >= $expTs;
    }

    public function deletePhysicalImage($relativePath)
    {
        $relativePath = ltrim(str_replace('\\', '/', (string) $relativePath), '/');
        if ($relativePath === '' || strpos($relativePath, 'uploads/internal_chat/') !== 0) {
            return false;
        }
        if (!defined('FCPATH')) {
            return false;
        }
        $baseDir = realpath(FCPATH . 'uploads/internal_chat');
        $fullPath = realpath(FCPATH . $relativePath);
        if ($baseDir && $fullPath && strpos($fullPath, $baseDir) === 0 && is_file($fullPath)) {
            return @unlink($fullPath);
        }
        return false;
    }

    /**
     * Hapus otomatis foto chat yang sudah lebih dari 1 hari (24 jam) dari disk & bersihkan image_path di DB.
     * Dibatasi maksimal 1x setiap 5 menit (kecuali $force = true) agar ringan saat polling.
     */
    public function cleanupExpiredImages($force = false)
    {
        if (!defined('FCPATH')) {
            return 0;
        }
        $dir = FCPATH . 'uploads/internal_chat';
        $stampFile = $dir . '/.last_cleanup';
        if (!$force && is_file($stampFile)) {
            $lastRun = (int) @filemtime($stampFile);
            if ($lastRun > 0 && (time() - $lastRun) < 300) {
                return 0;
            }
        }
        if (is_dir($dir)) {
            @touch($stampFile);
        }

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        $nowStr = date('Y-m-d H:i:s');
        $expired = @$this->db
            ->select('id, image_path')
            ->from('internal_chat_messages')
            ->where('image_path IS NOT NULL', null, FALSE)
            ->where("image_path <> ''", null, FALSE)
            ->where('image_expires_at IS NOT NULL', null, FALSE)
            ->where('image_expires_at <=', $nowStr)
            ->limit(50)
            ->get()
            ->result();

        $cleaned = 0;
        if (!empty($expired)) {
            $ids = [];
            foreach ($expired as $row) {
                $this->deletePhysicalImage($row->image_path);
                $ids[] = (int) $row->id;
                $cleaned++;
            }
            if (!empty($ids)) {
                @$this->db->where_in('id', $ids)->update('internal_chat_messages', ['image_path' => null]);
            }
        }

        $this->db->db_debug = $origDebug;
        return $cleaned;
    }

    public function updateRoom($roomId, $title, $description, $actorId, $actorName)
    {
        $title = mb_substr(trim((string) $title), 0, 200);
        if ($title === '') {
            return ['error' => 'Nama room wajib diisi.'];
        }
        $desc = trim((string) $description);
        $this->db->where('id', (int) $roomId)->update('internal_chat_rooms', [
            'title'       => $title,
            'description' => $desc !== '' ? $desc : null,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        $this->insertSystemMessage($roomId, $actorId, $actorName . ' mengubah nama room menjadi "' . $title . '".');
        return ['room' => $this->getRoomById($roomId)];
    }

    /**
     * Kirim notifikasi WhatsApp pribadi ke setiap anggota yang di-@mention.
     * Memilih nomor WA dari akun pribadi (canonical) terlebih dahulu, fallback ke akun jabatan tertaut.
     */
    public function sendMentionWaNotifications($roomId, $canonicalUserIds, $senderName, $snippet)
    {
        if (empty($canonicalUserIds)) {
            return;
        }
        $this->load->helper('whatsapp_helper');
        if (!function_exists('sendWa') || !function_exists('hostWa')) {
            return;
        }

        $room = $this->getRoomById($roomId);
        if (!$room) {
            return;
        }
        $roomKind = ($room->room_type === 'division') ? 'Grup Divisi' : 'Project/Case Room';
        $shortMsg = mb_substr(trim(preg_replace('/\s+/', ' ', (string) $snippet)), 0, 220);

        foreach ($canonicalUserIds as $canonicalId) {
            $linkedIds = $this->getLinkedUserIds($canonicalId);
            // Urutkan agar akun pribadi (canonical) dicek lebih dulu
            usort($linkedIds, function ($a, $b) use ($canonicalId) {
                if ((int) $a === (int) $canonicalId) return -1;
                if ((int) $b === (int) $canonicalId) return 1;
                return $a - $b;
            });

            $phone = '';
            $targetName = '';
            foreach ($linkedIds as $uid) {
                $origDebug = $this->db->db_debug;
                $this->db->db_debug = FALSE;
                $u = @$this->db->select('pengguna_id, nama, no_hp')
                    ->from('pengguna')
                    ->where('pengguna_id', (int) $uid)
                    ->limit(1)
                    ->get()
                    ->row();
                $this->db->db_debug = $origDebug;

                if ($u) {
                    if ($targetName === '' && !empty($u->nama)) {
                        $targetName = $u->nama;
                    }
                    $rawHp = preg_replace('/[^0-9]/', '', (string) ($u->no_hp ?? ''));
                    if ($rawHp !== '') {
                        if (strpos($rawHp, '0') === 0) {
                            $rawHp = '62' . substr($rawHp, 1);
                        } elseif (strpos($rawHp, '8') === 0) {
                            $rawHp = '62' . $rawHp;
                        }
                        $phone = $rawHp;
                        break;
                    }
                }
            }

            if ($phone === '') {
                continue;
            }

            try {
                $pesan = "*Notifikasi Mention Internal Chat*"
                    . "%0A%0AHalo *" . urlencode($targetName ?: 'Rekan') . "*,"
                    . "%0AAnda ditandai (@tag) oleh *" . urlencode($senderName) . "*"
                    . "%0Adi " . urlencode($roomKind) . " *" . urlencode($room->title) . "*:"
                    . "%0A%0A_" . urlencode($shortMsg) . "_"
                    . "%0A%0ASilakan buka https://office.visiyosindo.id (tombol Chat di pojok kanan bawah) untuk membalas.";

                @sendWa([
                    'devId'    => hostWa('2'),
                    'penerima' => $phone,
                    'pesan'    => $pesan,
                ]);
            } catch (Throwable $e) {
                // Jangan sampai kegagalan WA menggagalkan pengiriman chat internal
                log_message('error', '[INTERNAL_CHAT_WA_MENTION] ' . $e->getMessage());
            }
        }
    }

    public function markAsRead($roomId, $penggunaId, $lastMsgId = 0)
    {
        $roomId = (int) $roomId;
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return;
        }
        $lastMsgId = (int) $lastMsgId;

        if ($lastMsgId <= 0) {
            $maxRow = $this->db->select_max('id')->get_where('internal_chat_messages', ['room_id' => $roomId])->row();
            $lastMsgId = $maxRow ? (int) $maxRow->id : 0;
        }
        if ($lastMsgId <= 0) {
            return;
        }

        $ph = implode(',', array_fill(0, count($linkedIds), '?'));
        $params = array_merge([$lastMsgId, $roomId], $linkedIds);
        $this->db->query(
            "UPDATE internal_chat_members
             SET last_read_message_id = GREATEST(last_read_message_id, ?)
             WHERE room_id = ? AND pengguna_id IN ({$ph})",
            $params
        );
    }

    public function getActiveUsers($q = '', $raw = false)
    {
        $rows = $this->db
            ->select('p.pengguna_id, p.nama, p.jabatan, d.nama AS nama_divisi')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('p.is_active', 1)
            ->order_by('p.nama', 'ASC')
            ->limit(400)
            ->get()
            ->result();

        if (!$raw) {
            $rows = $this->mergeUsersByLinks($rows);
            usort($rows, function ($a, $b) {
                return strcasecmp((string) $a->nama, (string) $b->nama);
            });
        }

        $q = trim((string) $q);
        if ($q !== '') {
            $ql = mb_strtolower($q);
            $rows = array_values(array_filter($rows, function ($u) use ($ql) {
                $hay = mb_strtolower((string) ($u->nama ?? '') . ' ' . (string) ($u->jabatan ?? '') . ' ' . (string) ($u->nama_divisi ?? ''));
                return mb_strpos($hay, $ql) !== false;
            }));
        }

        return $rows;
    }

    /**
     * Pencarian data referensi dari modul lain saat membuat Project/Case Room.
     */
    public function searchReferences($refType, $q = '')
    {
        $q = trim((string) $q);
        $items = [];
        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        if ($refType === 'task_proyek') {
            $this->db
                ->select('id_task, kode_task, judul, nama_proyek, id_pemberi, id_penerima, id_mengetahui')
                ->from('task_proyek')
                ->where('is_deleted', 0);
            if ($q !== '') {
                $this->db->group_start()
                    ->like('kode_task', $q)
                    ->or_like('judul', $q)
                    ->or_like('nama_proyek', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('id_task', 'DESC')->limit(25)->get()->result();
            foreach ((array) $rows as $r) {
                $proyek = trim((string) ($r->nama_proyek ?? ''));
                $label = trim($r->kode_task . ' - ' . $r->judul . ($proyek !== '' ? ' (' . $proyek . ')' : ''));
                $members = array_values(array_unique(array_filter([
                    $this->getCanonicalUserId((int) ($r->id_pemberi ?? 0)),
                    $this->getCanonicalUserId((int) ($r->id_penerima ?? 0)),
                    $this->getCanonicalUserId((int) ($r->id_mengetahui ?? 0)),
                ])));
                $items[] = [
                    'id'                => (string) $r->id_task,
                    'label'             => $label,
                    'suggested_title'   => $proyek !== '' ? ($proyek . ' - ' . $r->judul) : $r->judul,
                    'ref_url'           => 'task_proyek',
                    'suggested_members' => $members,
                ];
            }
        } elseif ($refType === 'purchase_order') {
            $this->db
                ->select('id, kode_po, no_po, jenis_po, tanggal, id_pengaju')
                ->from('purchase_order');
            if ($q !== '') {
                $this->db->group_start()
                    ->like('kode_po', $q)
                    ->or_like('no_po', $q)
                    ->or_like('jenis_po', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('id', 'DESC')->limit(25)->get()->result();
            foreach ((array) $rows as $r) {
                $code = !empty($r->no_po) ? $r->no_po : (!empty($r->kode_po) ? $r->kode_po : ('PO #' . $r->id));
                $jenis = !empty($r->jenis_po) ? (' [' . $r->jenis_po . ']') : '';
                $tgl = !empty($r->tanggal) ? (' - ' . $r->tanggal) : '';
                $items[] = [
                    'id'                => (string) $r->id,
                    'label'             => $code . $jenis . $tgl,
                    'suggested_title'   => 'PO ' . $code,
                    'ref_url'           => 'purchase_order/show/detail/purchase_order/' . $r->id,
                    'suggested_members' => array_values(array_filter([$this->getCanonicalUserId((int) ($r->id_pengaju ?? 0))])),
                ];
            }
        } elseif ($refType === 'pelanggan') {
            $this->db
                ->select('id_pelanggan, identitas_pelanggan, kota, provinsi')
                ->from('pelanggan');
            if ($q !== '') {
                $this->db->group_start()
                    ->like('identitas_pelanggan', $q)
                    ->or_like('kota', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('id_pelanggan', 'DESC')->limit(25)->get()->result();
            foreach ((array) $rows as $r) {
                $kota = trim((string) ($r->kota ?? ''));
                $label = trim((string) $r->identitas_pelanggan . ($kota !== '' ? ' - ' . $kota : ''));
                $items[] = [
                    'id'                => (string) $r->id_pelanggan,
                    'label'             => $label,
                    'suggested_title'   => trim((string) $r->identitas_pelanggan),
                    'ref_url'           => 'pelanggan',
                    'suggested_members' => [],
                ];
            }
        } elseif ($refType === 'funnel') {
            $this->db
                ->select('f.id, f.jenispekerjaan, f.pengguna_id, f.idmarketing2, cp.namacaloncustomer, b.nama_barang')
                ->from('funnel f')
                ->join('calonpelanggan cp', 'cp.id = f.idpelanggan', 'left')
                ->join('barang b', 'b.id_barang = f.idproduct', 'left')
                ->where('f.deleted', 0);
            if ($q !== '') {
                $this->db->group_start()
                    ->like('cp.namacaloncustomer', $q)
                    ->or_like('b.nama_barang', $q)
                    ->or_like('f.jenispekerjaan', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('f.id', 'DESC')->limit(25)->get()->result();
            foreach ((array) $rows as $r) {
                $cust = trim((string) ($r->namacaloncustomer ?? 'Calon Customer'));
                $brg = trim((string) ($r->nama_barang ?? ''));
                $label = $cust . ($brg !== '' ? ' - ' . $brg : '');
                $members = array_values(array_unique(array_filter([
                    $this->getCanonicalUserId((int) ($r->pengguna_id ?? 0)),
                    $this->getCanonicalUserId((int) ($r->idmarketing2 ?? 0)),
                ])));
                $items[] = [
                    'id'                => (string) $r->id,
                    'label'             => $label,
                    'suggested_title'   => 'Funnel: ' . $cust,
                    'ref_url'           => 'funnel',
                    'suggested_members' => $members,
                ];
            }
        } elseif ($refType === 'tiket') {
            $this->db
                ->select('id_tiket, kode_tiket, subject, pelanggan, id_pembuat, id_penerima')
                ->from('tiket')
                ->where('status_data', 1);
            if ($q !== '') {
                $this->db->group_start()
                    ->like('kode_tiket', $q)
                    ->or_like('subject', $q)
                    ->or_like('pelanggan', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('id_tiket', 'DESC')->limit(25)->get()->result();
            foreach ((array) $rows as $r) {
                $kode = !empty($r->kode_tiket) ? $r->kode_tiket : ('TIKET #' . $r->id_tiket);
                $label = $kode . ' - ' . trim((string) $r->subject) . (!empty($r->pelanggan) ? ' (' . $r->pelanggan . ')' : '');
                $url = function_exists('encrypt') ? ('tiket/show/detail_tiket/' . encrypt($r->id_tiket)) : 'tiket';
                $members = array_values(array_unique(array_filter([
                    $this->getCanonicalUserId((int) ($r->id_pembuat ?? 0)),
                    $this->getCanonicalUserId((int) ($r->id_penerima ?? 0)),
                ])));
                $items[] = [
                    'id'                => (string) $r->id_tiket,
                    'label'             => $label,
                    'suggested_title'   => $kode . ' - ' . trim((string) $r->subject),
                    'ref_url'           => $url,
                    'suggested_members' => $members,
                ];
            }
        }

        $this->db->db_debug = $origDebug;
        return $items;
    }
}
