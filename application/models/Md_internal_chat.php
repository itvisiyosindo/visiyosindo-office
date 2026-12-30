<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_internal_chat extends CI_Model
{
    const IMAGE_RETENTION_SECONDS = 2592000; // 30 hari (30 * 86400)
    const IMAGE_TARGET_MAX_BYTES = 100352;   // ~98 KB (< 100 KB)
    const PDF_MAX_BYTES = 10485760;          // 10 MB untuk lampiran PDF
    const TYPING_TTL_SECONDS = 6;            // Status mengetik aktif 6 detik per ping
    const CHAT_UI_VERSION = 2;               // Versi UI chat (2 = dukungan kartu PDF native)

    private $_linkCache = null;
    private $_mandatoryProjectMemberIdsCache = null;
    private $_roomCache = [];
    private $_roomMemberRowsCache = [];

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

        // Hindari 20+ query DDL/SHOW COLUMNS di setiap request AJAX dengan file stamp versi skema
        $stampFile = defined('FCPATH') ? (FCPATH . 'uploads/internal_chat/.schema_v20261223') : '';
        if ($stampFile !== '' && is_file($stampFile)) {
            return;
        }

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        @$this->db->query("CREATE TABLE IF NOT EXISTS `internal_chat_rooms` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `room_type` ENUM('division','project') NOT NULL DEFAULT 'project',
            `title` VARCHAR(200) NOT NULL,
            `description` TEXT DEFAULT NULL,
            `avatar_path` VARCHAR(255) DEFAULT NULL,
            `summary_note` TEXT DEFAULT NULL,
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
            `role` ENUM('owner','admin','member') NOT NULL DEFAULT 'member',
            `last_read_message_id` INT(11) NOT NULL DEFAULT 0,
            `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
            `is_muted` TINYINT(1) NOT NULL DEFAULT 0,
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
            `card_json` MEDIUMTEXT DEFAULT NULL,
            `poll_json` MEDIUMTEXT DEFAULT NULL,
            `reply_to_id` INT(11) DEFAULT NULL,
            `forwarded_from_id` INT(11) DEFAULT NULL,
            `mention_ids` TEXT DEFAULT NULL,
            `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
            `pinned_by` INT(11) DEFAULT NULL,
            `pinned_at` DATETIME DEFAULT NULL,
            `edited_at` DATETIME DEFAULT NULL,
            `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
            `deleted_at` DATETIME DEFAULT NULL,
            `is_system` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_room_msg` (`room_id`, `id`),
            KEY `idx_room_updated` (`room_id`, `updated_at`),
            KEY `idx_room_pinned` (`room_id`, `is_pinned`),
            KEY `idx_reply_to` (`reply_to_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        @$this->db->query("CREATE TABLE IF NOT EXISTS `internal_chat_reactions` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `message_id` INT(11) NOT NULL,
            `room_id` INT(11) NOT NULL,
            `pengguna_id` INT(11) NOT NULL,
            `emoji` VARCHAR(16) NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_msg_user_emoji` (`message_id`, `pengguna_id`, `emoji`),
            KEY `idx_room_msg` (`room_id`, `message_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        @$this->db->query("CREATE TABLE IF NOT EXISTS `internal_chat_poll_votes` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `message_id` INT(11) NOT NULL,
            `room_id` INT(11) NOT NULL,
            `pengguna_id` INT(11) NOT NULL,
            `option_id` INT(11) NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_poll_vote` (`message_id`, `pengguna_id`, `option_id`),
            KEY `idx_poll_msg` (`message_id`)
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
        $chkRoomAv = @$this->db->query("SHOW COLUMNS FROM `internal_chat_rooms` LIKE 'avatar_path'");
        if ($chkRoomAv && $chkRoomAv->num_rows() === 0) {
            @$this->db->query("ALTER TABLE `internal_chat_rooms` ADD COLUMN `avatar_path` VARCHAR(255) DEFAULT NULL AFTER `description`");
        }
        $chkRoomSum = @$this->db->query("SHOW COLUMNS FROM `internal_chat_rooms` LIKE 'summary_note'");
        if ($chkRoomSum && $chkRoomSum->num_rows() === 0) {
            @$this->db->query("ALTER TABLE `internal_chat_rooms` ADD COLUMN `summary_note` TEXT DEFAULT NULL AFTER `avatar_path`");
        }
        $memColsToAdd = [
            'is_pinned' => "TINYINT(1) NOT NULL DEFAULT 0 AFTER `last_read_message_id`",
            'is_muted'  => "TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_pinned`",
        ];
        foreach ($memColsToAdd as $col => $def) {
            $chkCol = @$this->db->query("SHOW COLUMNS FROM `internal_chat_members` LIKE '{$col}'");
            if ($chkCol && $chkCol->num_rows() === 0) {
                @$this->db->query("ALTER TABLE `internal_chat_members` ADD COLUMN `{$col}` {$def}");
            }
        }
        $chkRoleCol = @$this->db->query("SHOW COLUMNS FROM `internal_chat_members` LIKE 'role'");
        if ($chkRoleCol && $chkRoleCol->num_rows() > 0) {
            $roleColRow = $chkRoleCol->row();
            if ($roleColRow && stripos((string) $roleColRow->Type, "'admin'") === false) {
                @$this->db->query("ALTER TABLE `internal_chat_members` MODIFY COLUMN `role` ENUM('owner','admin','member') NOT NULL DEFAULT 'member'");
            }
        }
        $msgColsToAdd = [
            'image_path'       => "VARCHAR(255) DEFAULT NULL AFTER `gdrive_kind`",
            'image_expires_at' => "DATETIME DEFAULT NULL AFTER `image_path`",
            'card_json'        => "MEDIUMTEXT DEFAULT NULL AFTER `image_expires_at`",
            'poll_json'        => "MEDIUMTEXT DEFAULT NULL AFTER `card_json`",
            'mention_ids'      => "TEXT DEFAULT NULL AFTER `forwarded_from_id`",
            'is_pinned'        => "TINYINT(1) NOT NULL DEFAULT 0 AFTER `mention_ids`",
            'pinned_by'        => "INT(11) DEFAULT NULL AFTER `is_pinned`",
            'pinned_at'        => "DATETIME DEFAULT NULL AFTER `pinned_by`",
            'is_decision'      => "TINYINT(1) NOT NULL DEFAULT 0 AFTER `pinned_at`",
            'decision_by'      => "INT(11) DEFAULT NULL AFTER `is_decision`",
            'decision_at'      => "DATETIME DEFAULT NULL AFTER `decision_by`",
            'thread_root_id'   => "INT(11) DEFAULT NULL AFTER `reply_to_id`",
            'require_ack'      => "TINYINT(1) NOT NULL DEFAULT 0 AFTER `decision_at`",
            'edited_at'        => "DATETIME DEFAULT NULL AFTER `pinned_at`",
            'is_deleted'       => "TINYINT(1) NOT NULL DEFAULT 0 AFTER `edited_at`",
            'deleted_at'       => "DATETIME DEFAULT NULL AFTER `is_deleted`",
            'updated_at'       => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`",
        ];
        foreach ($msgColsToAdd as $col => $def) {
            $chkCol = @$this->db->query("SHOW COLUMNS FROM `internal_chat_messages` LIKE '{$col}'");
            if ($chkCol && $chkCol->num_rows() === 0) {
                @$this->db->query("ALTER TABLE `internal_chat_messages` ADD COLUMN `{$col}` {$def}");
                if ($col === 'updated_at') {
                    @$this->db->query("UPDATE `internal_chat_messages` SET `updated_at` = COALESCE(`edited_at`, `deleted_at`, `created_at`, NOW())");
                    @$this->db->query("ALTER TABLE `internal_chat_messages` ADD KEY `idx_room_updated` (`room_id`, `updated_at`)");
                } elseif ($col === 'thread_root_id') {
                    @$this->db->query("ALTER TABLE `internal_chat_messages` ADD KEY `idx_thread_root` (`room_id`, `thread_root_id`, `id`)");
                }
            }
        }

        @$this->db->query("CREATE TABLE IF NOT EXISTS `internal_chat_acknowledges` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `message_id` INT(11) NOT NULL,
            `room_id` INT(11) NOT NULL,
            `pengguna_id` INT(11) NOT NULL,
            `status` ENUM('paham','setuju','diskusi') NOT NULL DEFAULT 'paham',
            `note` VARCHAR(255) DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ack_msg_user` (`message_id`, `pengguna_id`),
            KEY `idx_ack_room` (`room_id`, `message_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        @$this->db->query("CREATE TABLE IF NOT EXISTS `internal_chat_reminders` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `room_id` INT(11) NOT NULL,
            `message_id` INT(11) NOT NULL,
            `created_by` INT(11) NOT NULL,
            `target_user_id` INT(11) NOT NULL,
            `note` VARCHAR(255) DEFAULT NULL,
            `remind_at` DATETIME NOT NULL,
            `status` ENUM('pending','sent','cancelled') NOT NULL DEFAULT 'pending',
            `sent_at` DATETIME DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_rem_due` (`status`, `remind_at`),
            KEY `idx_rem_room` (`room_id`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        @$this->db->query("CREATE TABLE IF NOT EXISTS `internal_chat_stars` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `message_id` INT(11) NOT NULL,
            `room_id` INT(11) NOT NULL,
            `pengguna_id` INT(11) NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_star_msg_user` (`message_id`, `pengguna_id`),
            KEY `idx_star_user_created` (`pengguna_id`, `created_at`),
            KEY `idx_star_room_user` (`room_id`, `pengguna_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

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

        @$this->db->query("CREATE TABLE IF NOT EXISTS `internal_chat_member_exclusions` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `room_id` INT(11) NOT NULL,
            `pengguna_id` INT(11) NOT NULL,
            `removed_by` INT(11) NOT NULL DEFAULT 0,
            `removed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_room_user` (`room_id`, `pengguna_id`),
            KEY `idx_pengguna` (`pengguna_id`)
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

        if ($stampFile !== '') {
            $dir = dirname($stampFile);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (is_dir($dir)) {
                @file_put_contents($stampFile, date('Y-m-d H:i:s'));
            }
        }
    }

    /**
     * Pure helper: bangun peta grup akun jabatan <-> akun pribadi secara transitif (connected components).
     * Mendukung tautan berantai atau terbalik (misal 58->771 dan X->58) agar seluruh akun dalam satu klaster menyatu utuh.
     */
    public function buildLinkGroups($linkRows)
    {
        $adj = [];
        $jabSet = [];
        $priOrder = [];
        foreach ((array) $linkRows as $row) {
            $jabId = (int) (is_array($row) ? ($row['jabatan_pengguna_id'] ?? 0) : ($row->jabatan_pengguna_id ?? 0));
            $priId = (int) (is_array($row) ? ($row['pribadi_pengguna_id'] ?? 0) : ($row->pribadi_pengguna_id ?? 0));
            if ($jabId <= 0 || $priId <= 0 || $jabId === $priId) {
                continue;
            }
            $adj[$jabId][$priId] = true;
            $adj[$priId][$jabId] = true;
            $jabSet[$jabId] = true;
            $priOrder[] = $priId;
        }

        $visited = [];
        $toCanonical = [];
        $groups = [];

        foreach (array_keys($adj) as $start) {
            if (isset($visited[$start])) {
                continue;
            }
            $comp = [];
            $queue = [$start];
            $visited[$start] = true;
            while (!empty($queue)) {
                $curr = array_shift($queue);
                $comp[] = $curr;
                foreach (array_keys($adj[$curr]) as $nb) {
                    if (!isset($visited[$nb])) {
                        $visited[$nb] = true;
                        $queue[] = $nb;
                    }
                }
            }

            // Pilih canonical: prioritaskan akun pribadi murni (muncul sebagai pribadi & bukan jabatan)
            $compLookup = array_flip($comp);
            $canonical = 0;
            foreach ($priOrder as $pid) {
                if (isset($compLookup[$pid]) && !isset($jabSet[$pid])) {
                    $canonical = $pid;
                }
            }
            if ($canonical === 0) {
                foreach ($priOrder as $pid) {
                    if (isset($compLookup[$pid])) {
                        $canonical = $pid;
                    }
                }
            }
            if ($canonical === 0) {
                $canonical = $comp[0];
            }

            $ordered = [$canonical];
            foreach ($comp as $uid) {
                if ($uid !== $canonical) {
                    $ordered[] = $uid;
                }
                $toCanonical[$uid] = $canonical;
            }
            $groups[$canonical] = $ordered;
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

    public function hasAdminInLinkedIds($linkedIds)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $linkedIds))));
        if (empty($ids)) {
            return false;
        }
        $row = $this->db
            ->select('pengguna_id')
            ->from('pengguna')
            ->where_in('pengguna_id', $ids)
            ->where('level', 'Administrator')
            ->where('(is_active = 1 OR is_active IS NULL)', null, false)
            ->limit(1)
            ->get()
            ->row();
        return (bool) $row;
    }

    public function saveAccountLink($jabatanId, $pribadiId, $actorId)
    {
        $jabatanId = (int) $jabatanId;
        $pribadiId = (int) $pribadiId;
        if ($jabatanId <= 0 || $pribadiId <= 0 || $jabatanId === $pribadiId) {
            return ['error' => 'Pilih dua akun yang berbeda (Akun Jabatan dan Akun Pribadi).'];
        }

        // Ganti tautan lama untuk akun jabatan ini & bersihkan tautan terbalik agar tidak terjadi duplikat siklus
        $this->db->where('jabatan_pengguna_id', $jabatanId)->delete('internal_chat_account_links');
        $this->db->where(['jabatan_pengguna_id' => $pribadiId, 'pribadi_pengguna_id' => $jabatanId])->delete('internal_chat_account_links');
        $this->db->insert('internal_chat_account_links', [
            'jabatan_pengguna_id' => $jabatanId,
            'pribadi_pengguna_id' => $pribadiId,
            'created_by'          => (int) $actorId,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);
        $this->_getLinkMap(true);

        // Sinkronisasi keanggotaan room across seluruh klaster akun tertaut agar semua akun langsung melihat room yang sama
        $now = date('Y-m-d H:i:s');
        $groupIds = $this->getLinkedUserIds($pribadiId);
        if (count($groupIds) > 1) {
            $ph = implode(',', array_fill(0, count($groupIds), '?'));
            foreach ($groupIds as $targetUid) {
                $this->db->query(
                    "INSERT IGNORE INTO internal_chat_members (room_id, pengguna_id, role, last_read_message_id, joined_at)
                     SELECT room_id, ?,
                            CASE WHEN SUM(CASE WHEN role = 'owner' THEN 1 ELSE 0 END) > 0 THEN 'owner' ELSE 'member' END,
                            MAX(last_read_message_id), ?
                     FROM internal_chat_members
                     WHERE pengguna_id IN ({$ph})
                       AND NOT EXISTS (
                           SELECT 1 FROM internal_chat_member_exclusions ex
                           WHERE ex.room_id = internal_chat_members.room_id AND ex.pengguna_id = ?
                       )
                     GROUP BY room_id",
                    array_merge([$targetUid, $now], $groupIds, [$targetUid])
                );
            }
        }
        $this->syncDefaultDivisionRooms(true);

        return ['ok' => true];
    }

    public function deleteAccountLink($linkId)
    {
        $this->db->where('id', (int) $linkId)->delete('internal_chat_account_links');
        $this->_getLinkMap(true);
        return true;
    }

    /**
     * Pure helper: mendeteksi akun Direktur Bob Ariyos (ID 54 atau nama/email bobariyos).
     */
    public function isBobAriyosRow($userRow)
    {
        if (is_array($userRow)) {
            $userRow = (object) $userRow;
        }
        if (!is_object($userRow)) {
            return false;
        }
        $uid = (int) ($userRow->pengguna_id ?? 0);
        if ($uid === 54) {
            return true;
        }
        $normNama = strtolower(preg_replace('/\s+/', '', (string) ($userRow->nama ?? '')));
        if ($normNama !== '' && strpos($normNama, 'bobariyos') !== false) {
            return true;
        }
        $normEmail = strtolower(preg_replace('/[^a-z0-9]/', '', (string) ($userRow->email ?? '')));
        return $normEmail !== '' && strpos($normEmail, 'bobariyos') !== false;
    }

    /**
     * Daftar pengguna_id (beserta akun tertaut) yang wajib bergabung di setiap Open Case (room_type = 'project').
     * Saat ini: Direktur Bob Ariyos (pengguna_id 54 + akun alternatif/tertautnya).
     */
    public function getMandatoryProjectMemberIds()
    {
        if ($this->_mandatoryProjectMemberIdsCache !== null) {
            return $this->_mandatoryProjectMemberIdsCache;
        }
        $ids = [];
        $q = @$this->db->query(
            "SELECT `pengguna_id`, `nama`, `email`
             FROM `pengguna`
             WHERE (`is_active` = 1 OR `is_active` IS NULL)
               AND (`status` = 1 OR `status` IS NULL)
               AND (
                    `pengguna_id` = 54
                    OR LOWER(REPLACE(COALESCE(`nama`, ''), ' ', '')) LIKE '%bobariyos%'
                    OR LOWER(REPLACE(REPLACE(COALESCE(`email`, ''), '.', ''), '_', '')) LIKE '%bobariyos%'
               )"
        );
        $rows = $q ? $q->result() : [];
        foreach ($rows as $r) {
            if ($this->isBobAriyosRow($r)) {
                $ids[] = (int) $r->pengguna_id;
            }
        }
        $this->_mandatoryProjectMemberIdsCache = !empty($ids) ? $this->expandLinkedUserIds($ids) : [];
        return $this->_mandatoryProjectMemberIdsCache;
    }

    /**
     * Memastikan Direktur (Bob Ariyos) tergabung di seluruh Open Case (room_type = 'project') yang belum dihapus.
     */
    public function syncMandatoryProjectMembers()
    {
        $mandatoryIds = $this->getMandatoryProjectMemberIds();
        if (empty($mandatoryIds)) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        foreach ($mandatoryIds as $mid) {
            @$this->db->query(
                "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                 SELECT r.`id`, ?, 'owner', ?
                 FROM `internal_chat_rooms` r
                 WHERE r.`room_type` = 'project'
                   AND r.`deleted_at` IS NULL",
                [(int) $mid, $now]
            );
        }
    }

    /**
     * Sinkronisasi otomatis grup default berdasarkan tabel `divisi`
     * dan memastikan anggota divisi terkait (beserta akun tertautnya) terdaftar di room divisinya.
     */
    public function syncDefaultDivisionRooms($force = false)
    {
        static $synced = false;
        if ($synced && !$force) {
            return;
        }
        $synced = true;

        // Backfill 1x segera agar seluruh Open Case lama juga otomatis mengikutsertakan Direktur (Bob Ariyos)
        $bobSyncStamp = defined('FCPATH') ? (FCPATH . 'uploads/internal_chat/.bob_project_sync_v1') : '';
        if ($bobSyncStamp !== '' && !is_file($bobSyncStamp)) {
            $origDbgBob = $this->db->db_debug;
            $this->db->db_debug = FALSE;
            $this->syncMandatoryProjectMembers();
            $this->db->db_debug = $origDbgBob;
            $bobDir = dirname($bobSyncStamp);
            if (!is_dir($bobDir)) {
                @mkdir($bobDir, 0755, true);
            }
            if (is_dir($bobDir)) {
                @file_put_contents($bobSyncStamp, date('Y-m-d H:i:s'));
            }
        }

        // Throttle sinkronisasi grup divisi default maksimal 1x tiap 10 menit agar polling & kirim chat ringan
        $syncStamp = defined('FCPATH') ? (FCPATH . 'uploads/internal_chat/.last_sync_rooms') : '';
        if (!$force && $syncStamp !== '' && is_file($syncStamp)) {
            $lastSync = (int) @filemtime($syncStamp);
            if ($lastSync > 0 && (time() - $lastSync) < 600) {
                return;
            }
        }
        if ($syncStamp !== '') {
            $dir = dirname($syncStamp);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (is_dir($dir)) {
                @touch($syncStamp);
            }
        }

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
                // Tambahkan anggota yang cocok + Pimpinan/Admin (lewati yang pernah dikeluarkan secara manual)
                @$this->db->query(
                    "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                     SELECT ?, p.`pengguna_id`,
                            CASE WHEN (p.`level` = 'Administrator' OR p.`hirarki` = '1' OR p.`pengguna_id` IN (1, 54)) THEN 'owner' ELSE 'member' END,
                            ?
                     FROM `pengguna` p
                     LEFT JOIN `divisi` d ON d.`id_divisi` = p.`id_divisi`
                     WHERE (p.`is_active` = 1 OR p.`is_active` IS NULL)
                       AND (p.`status` = 1 OR p.`status` IS NULL)
                       AND ({$wg['where']} OR p.`level` = 'Administrator' OR p.`hirarki` = '1' OR p.`pengguna_id` IN (1, 54))
                       AND NOT EXISTS (
                           SELECT 1 FROM `internal_chat_member_exclusions` ex
                           WHERE ex.`room_id` = ? AND ex.`pengguna_id` = p.`pengguna_id`
                       )",
                    [$roomId, $now, $roomId]
                );
                // Sinkronkan akun jabatan/pribadi yang tertaut
                @$this->db->query(
                    "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                     SELECT m.room_id, l.pribadi_pengguna_id, m.role, ?
                     FROM `internal_chat_members` m
                     INNER JOIN `internal_chat_account_links` l ON l.jabatan_pengguna_id = m.pengguna_id
                     WHERE m.room_id = ?
                       AND NOT EXISTS (
                           SELECT 1 FROM `internal_chat_member_exclusions` ex
                           WHERE ex.`room_id` = m.room_id AND ex.`pengguna_id` = l.pribadi_pengguna_id
                       )",
                    [$now, $roomId]
                );
                @$this->db->query(
                    "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                     SELECT m.room_id, l.jabatan_pengguna_id, m.role, ?
                     FROM `internal_chat_members` m
                     INNER JOIN `internal_chat_account_links` l ON l.pribadi_pengguna_id = m.pengguna_id
                     WHERE m.room_id = ?
                       AND NOT EXISTS (
                           SELECT 1 FROM `internal_chat_member_exclusions` ex
                           WHERE ex.`room_id` = m.room_id AND ex.`pengguna_id` = l.jabatan_pengguna_id
                       )",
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
                    // 1. Tambahkan semua karyawan aktif di divisi ini (lewati yang pernah dikeluarkan secara manual)
                    @$this->db->query(
                        "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                         SELECT ?, `pengguna_id`, 'member', ?
                         FROM `pengguna`
                         WHERE `id_divisi` = ? AND (`is_active` = 1 OR `is_active` IS NULL) AND (`status` = 1 OR `status` IS NULL)
                           AND NOT EXISTS (
                               SELECT 1 FROM `internal_chat_member_exclusions` ex
                               WHERE ex.`room_id` = ? AND ex.`pengguna_id` = `pengguna`.`pengguna_id`
                           )",
                        [$roomId, $now, $divId, $roomId]
                    );
                    // 2. Tambahkan Pimpinan (Eksekutif/Direktur) & Administrator agar bisa memantau/mengatur semua grup divisi
                    @$this->db->query(
                        "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                         SELECT ?, `pengguna_id`, 'owner', ?
                         FROM `pengguna`
                         WHERE (`is_active` = 1 OR `is_active` IS NULL)
                           AND (`level` = 'Administrator' OR `hirarki` = '1' OR `pengguna_id` IN (1, 54))
                           AND NOT EXISTS (
                               SELECT 1 FROM `internal_chat_member_exclusions` ex
                               WHERE ex.`room_id` = ? AND ex.`pengguna_id` = `pengguna`.`pengguna_id`
                           )",
                        [$roomId, $now, $roomId]
                    );
                    // 3. Pastikan akun jabatan/pribadi yang tertaut juga ikut masuk room divisi yang sama
                    @$this->db->query(
                        "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                         SELECT m.room_id, l.pribadi_pengguna_id, m.role, ?
                         FROM `internal_chat_members` m
                         INNER JOIN `internal_chat_account_links` l ON l.jabatan_pengguna_id = m.pengguna_id
                         WHERE m.room_id = ?
                           AND NOT EXISTS (
                               SELECT 1 FROM `internal_chat_member_exclusions` ex
                               WHERE ex.`room_id` = m.room_id AND ex.`pengguna_id` = l.pribadi_pengguna_id
                           )",
                        [$now, $roomId]
                    );
                    @$this->db->query(
                        "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                         SELECT m.room_id, l.jabatan_pengguna_id, m.role, ?
                         FROM `internal_chat_members` m
                         INNER JOIN `internal_chat_account_links` l ON l.pribadi_pengguna_id = m.pengguna_id
                         WHERE m.room_id = ?
                           AND NOT EXISTS (
                               SELECT 1 FROM `internal_chat_member_exclusions` ex
                               WHERE ex.`room_id` = m.room_id AND ex.`pengguna_id` = l.jabatan_pengguna_id
                           )",
                        [$now, $roomId]
                    );
                }
            }
        }

        // 3. Pastikan Direktur (Bob Ariyos) selalu tergabung di seluruh Open Case aktif
        $this->syncMandatoryProjectMembers();

        $this->db->db_debug = $origDebug;
    }

    public function isMember($roomId, $penggunaId, $allowAdmin = false)
    {
        $roomId = (int) $roomId;
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (!empty($linkedIds)) {
            $row = $this->db
                ->select('m.id, m.role')
                ->from('internal_chat_members m')
                ->join('internal_chat_rooms r', 'r.id = m.room_id AND r.deleted_at IS NULL', 'inner')
                ->where('m.room_id', $roomId)
                ->where_in('m.pengguna_id', $linkedIds)
                ->order_by("FIELD(m.role, 'owner', 'admin', 'member')", '', FALSE)
                ->limit(1)
                ->get()
                ->row();
            if ($row) {
                $row->is_joined = true;
                return $row;
            }
        }
        // Administrator dapat mengakses & memantau semua room aktif meski belum bergabung
        if ($allowAdmin && $roomId > 0) {
            $room = $this->getRoomById($roomId);
            if ($room) {
                return (object) [
                    'id'        => 0,
                    'role'      => 'owner',
                    'is_joined' => false,
                ];
            }
        }
        return null;
    }

    private function _cut($str, $len)
    {
        $s = (string) $str;
        return function_exists('mb_substr') ? mb_substr($s, 0, (int) $len) : substr($s, 0, (int) $len);
    }

    private function _len($str)
    {
        $s = (string) $str;
        return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);
    }

    /**
     * Pure helper: tampilkan akun Administrator (pengguna_id = 1 / nama "Administrator")
     * sebagai "Dimas Chandra Winata" di seluruh tampilan Internal Chat.
     */
    public function formatChatDisplayName($penggunaId, $rawName = '')
    {
        $uid = (int) $penggunaId;
        $name = trim((string) $rawName);
        if ($uid === 1 || strcasecmp($name, 'Administrator') === 0) {
            return 'Dimas Chandra Winata';
        }
        return $name;
    }

    public function getAllowedReactions()
    {
        return ['👍', '✅', '👀', '🙏', '🔥', '❤️'];
    }

    public function getAllowedAckStatuses()
    {
        return ['paham', 'setuju', 'diskusi'];
    }

    /**
     * Pure helper: hitung waktu pengingat follow-up dari preset ('30m', '1h', '3h', 'tomorrow_9') atau datetime custom.
     * Mengembalikan string 'Y-m-d H:i:s' bila valid, atau null bila tidak valid / sudah lewat.
     */
    public function parseReminderOffset($preset, $customAt = '', $nowTs = null)
    {
        $now = ($nowTs !== null) ? (int) $nowTs : time();
        $p = strtolower(trim((string) $preset));
        if ($p === '30m') {
            return date('Y-m-d H:i:s', $now + 1800);
        }
        if ($p === '1h') {
            return date('Y-m-d H:i:s', $now + 3600);
        }
        if ($p === '3h') {
            return date('Y-m-d H:i:s', $now + 10800);
        }
        if ($p === 'tomorrow_9') {
            $tomorrow = strtotime('tomorrow 09:00:00', $now);
            return $tomorrow ? date('Y-m-d H:i:s', $tomorrow) : null;
        }
        $raw = str_replace('T', ' ', trim((string) $customAt));
        if ($raw === '') {
            return null;
        }
        $ts = strtotime($raw);
        if (!$ts || $ts <= ($now + 30)) {
            return null;
        }
        return date('Y-m-d H:i:s', $ts);
    }

    /**
     * Pure helper: cek apakah teks mengandung tag @semua atau @all.
     */
    public function hasMentionAll($text)
    {
        $t = (string) $text;
        if ($t === '') {
            return false;
        }
        return preg_match('/(?:^|[\s(])@(?:semua|all)(?=$|[\s.,!?:;)])/iu', $t) === 1;
    }

    /**
     * Pure helper: tentukan ID pengirim pesan yang dibalas agar otomatis dianggap @tag,
     * kecuali pesan sistem/bot atau balasan terhadap pesan milik sendiri (termasuk akun tertaut).
     */
    public function resolveReplyMentionTarget($replyRow, $senderLinkedIds = [])
    {
        if (!$replyRow) {
            return 0;
        }
        $isSystem = (int) (is_array($replyRow) ? ($replyRow['is_system'] ?? 0) : ($replyRow->is_system ?? 0));
        $targetId = (int) (is_array($replyRow) ? ($replyRow['sender_id'] ?? 0) : ($replyRow->sender_id ?? 0));
        if ($isSystem === 1 || $targetId <= 0) {
            return 0;
        }
        $linked = array_map('intval', (array) $senderLinkedIds);
        if (in_array($targetId, $linked, true)) {
            return 0;
        }
        return $targetId;
    }

    /**
     * Pure helper: cek apakah mention_ids JSON memuat salah satu user ID pada $targetUserIds.
     */
    public function doesMentionMatch($mentionJson, $targetUserIds)
    {
        if (empty($mentionJson) || empty($targetUserIds)) {
            return false;
        }
        $decoded = is_array($mentionJson) ? $mentionJson : @json_decode((string) $mentionJson, true);
        if (!is_array($decoded) || empty($decoded)) {
            return false;
        }
        $needles = array_map('intval', (array) $targetUserIds);
        foreach ($decoded as $id) {
            if (in_array((int) $id, $needles, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Pure helper: bangun URL deep link menuju room & pesan tertentu.
     */
    public function buildMentionDeepLink($roomId, $msgId = 0, $baseUrl = 'https://office.visiyosindo.id')
    {
        $base = rtrim((string) $baseUrl, '/');
        $qs = 'chat_room=' . (int) $roomId;
        if ((int) $msgId > 0) {
            $qs .= '&chat_msg=' . (int) $msgId;
        }
        return $base . '/internal_chat/app?' . $qs;
    }

    public function getAllowedSlashCommands()
    {
        return array_keys($this->getSlashCommandRoleMap());
    }

    /**
     * Peta hak akses role fungsional untuk tiap slash command.
     * 'all' = semua karyawan; selain itu hanya role terkait (atau 1 room dengan pemegang role terkait).
     */
    public function getSlashCommandRoleMap()
    {
        return [
            'po'         => ['gudang', 'finance', 'cro', 'marketing'],
            'pomasuk'    => ['marketing', 'cro', 'gudang', 'finance'],
            'stok'       => ['gudang', 'marketing', 'cro', 'teknisi'],
            'tracking'   => ['gudang', 'finance', 'marketing', 'cro'],
            'forecast'   => ['gudang', 'marketing', 'finance', 'cro'],
            'task'       => ['all'],
            'izin'       => ['regulatory', 'gudang', 'marketing'],
            'visilab'    => ['visilab', 'marketing', 'cro', 'regulatory'],
            'tiket'      => ['teknisi', 'cro', 'marketing', 'visilab'],
            'training'   => ['teknisi', 'cro', 'marketing', 'hrga'],
            'funnel'     => ['marketing', 'cro'],
            'pelanggan'  => ['marketing', 'cro', 'teknisi', 'visilab', 'finance'],
            'karyawan'   => ['all'],
            'kompetitor' => ['marketing'],
        ];
    }

    /**
     * Pure helper: deteksi role fungsional & status super-user (Admin/Direksi) dari baris pengguna.
     */
    public function detectUserSlashRoles($userRow)
    {
        if (!$userRow) {
            return ['is_super' => false, 'roles' => []];
        }
        $uid = (int) (is_array($userRow) ? ($userRow['pengguna_id'] ?? 0) : ($userRow->pengguna_id ?? 0));
        $level = strtolower(trim((string) (is_array($userRow) ? ($userRow['level'] ?? '') : ($userRow->level ?? ''))));
        $hirarki = trim((string) (is_array($userRow) ? ($userRow['hirarki'] ?? '') : ($userRow->hirarki ?? '')));
        $divId = (int) (is_array($userRow) ? ($userRow['id_divisi'] ?? 0) : ($userRow->id_divisi ?? 0));
        $jab = strtolower(trim((string) (is_array($userRow) ? ($userRow['jabatan'] ?? '') : ($userRow->jabatan ?? ''))));
        $divNama = strtolower(trim((string) (is_array($userRow) ? ($userRow['nama_divisi'] ?? '') : ($userRow->nama_divisi ?? ''))));
        $gaPribadiId = defined('GA_USER_ID') ? (int) GA_USER_ID : 771;

        $isSuper = (
            $level === 'administrator'
            || $hirarki === '1'
            || in_array($uid, [1, 54], true)
            || strpos($jab, 'direktur') !== false
            || strpos($jab, 'director') !== false
            || strpos($jab, 'general manager') !== false
        );

        $roles = [];
        $hay = $jab . ' ' . $divNama;

        if ($divId === 3 || preg_match('/\b(marketing|sales)\b/i', $hay)) {
            $roles['marketing'] = true;
        }
        if ($divId === 7 || preg_match('/(teknisi|engineer)/i', $hay)) {
            $roles['teknisi'] = true;
        }
        if (preg_match('/(visilab|penguji|kalibrasi)/i', $hay)) {
            $roles['visilab'] = true;
        }
        if (in_array($uid, [7, 15, 33, 61, 749, 769], true) || preg_match('/(gudang|warehouse|logistik|inventory|purchasing|import|\bpjt\b)/i', $hay)) {
            $roles['gudang'] = true;
        }
        if ($divId === 8 || preg_match('/(legal|\biso\b|cdakb|regulatory|\bk3\b|perizinan)/i', $hay)) {
            $roles['regulatory'] = true;
        }
        if (in_array($uid, [54, 110, 79, 106, 107, 714, 764, 777, 87, 23, 64], true) || preg_match('/(finance|accounting|keuangan|pajak|\btax\b)/i', $hay)) {
            $roles['finance'] = true;
        }
        if ($divId === 9 || in_array($uid, [33, 72, 725], true) || preg_match('/(customer relation|\bcro\b)/i', $hay)) {
            $roles['cro'] = true;
        }
        if (in_array($level, ['hrd', 'ga'], true) || in_array($uid, [58, $gaPribadiId], true) || preg_match('/(hrd|hrga|kepegawaian|general affair|personalia)/i', $hay)) {
            $roles['hrga'] = true;
        }

        return [
            'is_super' => $isSuper,
            'roles'    => array_keys($roles),
        ];
    }

    /**
     * Pure helper: hitung daftar slash command yang boleh dipakai user pada suatu room.
     * - User mendapat semua command sesuai rolenya sendiri (Admin/Direksi mendapat semua command).
     * - Jika ada anggota lain di room yang memiliki role fungsional tertentu, user di room yang sama ikut bisa memakai command tersebut (shared_commands).
     *   (Wildcard is_super milik Admin/Direksi tidak diwariskan ke member lain agar grup divisi tetap sesuai rolenya.)
     */
    public function computeAllowedSlashCommands($selfUserRows, $roomMemberRows = [], $isAdmin = false)
    {
        $roleMap = $this->getSlashCommandRoleMap();
        $selfSuper = (bool) $isAdmin;
        $selfRoles = [];

        foreach ((array) $selfUserRows as $u) {
            $det = $this->detectUserSlashRoles($u);
            if ($det['is_super']) {
                $selfSuper = true;
            }
            foreach ($det['roles'] as $r) {
                $selfRoles[$r] = true;
            }
        }

        $roomRoles = [];
        foreach ((array) $roomMemberRows as $m) {
            $det = $this->detectUserSlashRoles($m);
            foreach ($det['roles'] as $r) {
                $roomRoles[$r] = true;
            }
        }

        $allowed = [];
        $shared = [];
        foreach ($roleMap as $cmd => $reqRoles) {
            if ($selfSuper || in_array('all', $reqRoles, true)) {
                $allowed[] = $cmd;
                continue;
            }
            $ownMatch = false;
            foreach ($reqRoles as $rr) {
                if (isset($selfRoles[$rr])) {
                    $ownMatch = true;
                    break;
                }
            }
            if ($ownMatch) {
                $allowed[] = $cmd;
                continue;
            }
            foreach ($reqRoles as $rr) {
                if (isset($roomRoles[$rr])) {
                    $allowed[] = $cmd;
                    $shared[] = $cmd;
                    break;
                }
            }
        }

        return [
            'commands'        => $allowed,
            'shared_commands' => $shared,
        ];
    }

    /**
     * Ambil daftar slash command yang diizinkan untuk user pada room tertentu (termasuk warisan role rekan satu room).
     */
    public function getAllowedSlashCommandsForUserInRoom($penggunaId, $roomId = 0, $isAdmin = false)
    {
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        $selfRows = [];
        if (!empty($linkedIds)) {
            $selfRows = $this->db
                ->select('p.pengguna_id, p.level, p.hirarki, p.id_divisi, p.jabatan, d.nama AS nama_divisi')
                ->from('pengguna p')
                ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
                ->where_in('p.pengguna_id', $linkedIds)
                ->get()
                ->result();
        }

        $roomRows = [];
        if ((int) $roomId > 0) {
            $rawMembers = $this->_getRoomMemberRawRows((int) $roomId);
            $presentIds = [];
            $expandedIds = [];
            foreach ($rawMembers as $mr) {
                $uid = (int) $mr->pengguna_id;
                $presentIds[$uid] = true;
                $roomRows[] = $mr;
                foreach ($this->getLinkedUserIds($uid) as $lid) {
                    $expandedIds[$lid] = true;
                }
            }
            $missingIds = array_values(array_diff(array_keys($expandedIds), array_keys($presentIds)));
            if (!empty($missingIds)) {
                $extraRows = $this->db
                    ->select('p.pengguna_id, p.level, p.hirarki, p.id_divisi, p.jabatan, d.nama AS nama_divisi')
                    ->from('pengguna p')
                    ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
                    ->where_in('p.pengguna_id', $missingIds)
                    ->get()
                    ->result();
                $roomRows = array_merge($roomRows, $extraRows ?: []);
            }
        }

        return $this->computeAllowedSlashCommands($selfRows, $roomRows, $isAdmin);
    }

    /**
     * Pure helper: validasi & normalisasi payload Smart Card (/po, /pomasuk, /stok, /tracking, /task, /izin, /visilab, /tiket, /training, /funnel, /pelanggan, /karyawan, /kompetitor, /forecast).
     */
    public function parseCardPayload($rawCard)
    {
        if (empty($rawCard)) {
            return null;
        }
        $data = is_array($rawCard) ? $rawCard : @json_decode((string) $rawCard, true);
        if (!is_array($data)) {
            return null;
        }
        $type = strtolower(trim((string) ($data['type'] ?? '')));
        if (!in_array($type, $this->getAllowedSlashCommands(), true)) {
            return null;
        }
        $title = $this->_cut(trim((string) ($data['title'] ?? '')), 200);
        if ($title === '') {
            return null;
        }
        $meta = [];
        if (!empty($data['meta']) && is_array($data['meta'])) {
            foreach (array_slice($data['meta'], 0, 6) as $row) {
                if (!is_array($row)) continue;
                $k = $this->_cut(trim((string) ($row['label'] ?? '')), 60);
                $v = $this->_cut(trim((string) ($row['value'] ?? '')), 160);
                if ($k !== '' && $v !== '') {
                    $meta[] = ['label' => $k, 'value' => $v];
                }
            }
        }
        $url = trim((string) ($data['url'] ?? ''));
        if ($url !== '' && preg_match('/^(?:javascript|data):/i', $url)) {
            $url = '';
        }
        return [
            'type'     => $type,
            'id'       => $this->_cut(trim((string) ($data['id'] ?? '')), 64),
            'code'     => $this->_cut(trim((string) ($data['code'] ?? '')), 80),
            'title'    => $title,
            'subtitle' => $this->_cut(trim((string) ($data['subtitle'] ?? '')), 200),
            'status'   => $this->_cut(trim((string) ($data['status'] ?? '')), 60),
            'badge'    => $this->_cut(trim((string) ($data['badge'] ?? 'info')), 20),
            'meta'     => $meta,
            'url'      => $this->_cut($url, 255),
        ];
    }

    /**
     * Pure helper: validasi & normalisasi payload Mini Polling atau Checklist.
     */
    public function parsePollOrChecklistPayload($rawPoll)
    {
        if (empty($rawPoll)) {
            return null;
        }
        $data = is_array($rawPoll) ? $rawPoll : @json_decode((string) $rawPoll, true);
        if (!is_array($data)) {
            return null;
        }
        $kind = strtolower(trim((string) ($data['kind'] ?? '')));
        if ($kind === 'poll') {
            $question = $this->_cut(trim((string) ($data['question'] ?? '')), 240);
            $rawOpts = is_array($data['options'] ?? null) ? $data['options'] : [];
            $options = [];
            $idx = 1;
            foreach ($rawOpts as $opt) {
                $txt = is_array($opt) ? trim((string) ($opt['text'] ?? '')) : trim((string) $opt);
                if ($txt === '') continue;
                $options[] = [
                    'id'   => $idx++,
                    'text' => $this->_cut($txt, 140),
                ];
                if (count($options) >= 8) break;
            }
            if ($question === '' || count($options) < 2) {
                return null;
            }
            return [
                'kind'     => 'poll',
                'question' => $question,
                'multi'    => !empty($data['multi']),
                'options'  => $options,
            ];
        }
        if ($kind === 'checklist') {
            $title = $this->_cut(trim((string) ($data['title'] ?? '')), 200);
            $rawItems = is_array($data['items'] ?? null) ? $data['items'] : [];
            $items = [];
            $idx = 1;
            foreach ($rawItems as $it) {
                $txt = is_array($it) ? trim((string) ($it['text'] ?? '')) : trim((string) $it);
                if ($txt === '') continue;
                $items[] = [
                    'id'           => $idx++,
                    'text'         => $this->_cut($txt, 180),
                    'done'         => !empty($it['done']),
                    'done_by'      => !empty($it['done_by']) ? (int) $it['done_by'] : null,
                    'done_by_name' => !empty($it['done_by_name']) ? $this->_cut((string) $it['done_by_name'], 100) : null,
                    'done_at'      => !empty($it['done_at']) ? (string) $it['done_at'] : null,
                ];
                if (count($items) >= 30) break;
            }
            if ($title === '' || count($items) < 1) {
                return null;
            }
            return [
                'kind'  => 'checklist',
                'title' => $title,
                'items' => $items,
            ];
        }
        return null;
    }

    public function getLatestUnreadNotification($penggunaId)
    {
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return null;
        }
        $ph = implode(',', array_fill(0, count($linkedIds), '?'));
        $params = array_merge($linkedIds, $linkedIds);
        $sql = "SELECT
                    msg.id,
                    msg.room_id,
                    msg.sender_id,
                    r.title AS room_title,
                    r.room_type,
                    COALESCE(p.nama, CASE WHEN msg.sender_id = 0 THEN 'Sistem Office' ELSE NULL END) AS sender_name,
                    msg.message,
                    msg.gdrive_title,
                    msg.image_path,
                    msg.card_json,
                    msg.poll_json,
                    msg.mention_ids,
                    mem.is_muted,
                    msg.created_at
                FROM (
                    SELECT m.room_id,
                           MAX(m.last_read_message_id) AS max_read_id,
                           MAX(m.is_muted) AS is_muted
                    FROM internal_chat_members m
                    INNER JOIN internal_chat_rooms r2 ON r2.id = m.room_id AND r2.deleted_at IS NULL
                    WHERE m.pengguna_id IN ({$ph})
                    GROUP BY m.room_id
                ) mem
                INNER JOIN internal_chat_rooms r ON r.id = mem.room_id
                INNER JOIN internal_chat_messages msg
                   ON msg.room_id = mem.room_id
                  AND msg.id > mem.max_read_id
                  AND msg.sender_id NOT IN ({$ph})
                  AND msg.is_system = 0
                  AND msg.is_deleted = 0
                LEFT JOIN pengguna p ON p.pengguna_id = msg.sender_id
                ORDER BY msg.id DESC
                LIMIT 1";
        $row = $this->db->query($sql, $params)->row();
        if (!$row) {
            return null;
        }
        $row->sender_name = $this->formatChatDisplayName($row->sender_id ?? 0, $row->sender_name ?? '');
        $preview = trim((string) ($row->message ?? ''));
        if ($preview === '') {
            if (!empty($row->card_json)) {
                $c = @json_decode($row->card_json, true);
                $preview = '[' . strtoupper($c['type'] ?? 'Card') . '] ' . ($c['title'] ?? 'Smart Card');
            } elseif (!empty($row->poll_json)) {
                $pl = @json_decode($row->poll_json, true);
                $preview = ($pl['kind'] ?? '') === 'checklist'
                    ? ('[Checklist] ' . ($pl['title'] ?? ''))
                    : ('[Polling] ' . ($pl['question'] ?? ''));
            } elseif (!empty($row->image_path)) {
                $preview = $this->isPdfAttachmentPath($row->image_path)
                    ? ('[PDF] ' . $this->extractAttachmentDisplayName($row->image_path, (int) $row->id))
                    : '[Foto]';
            } elseif (!empty($row->gdrive_title)) {
                $preview = '[GDrive] ' . $row->gdrive_title;
            } else {
                $preview = 'Pesan baru';
            }
        }
        return [
            'id'          => (int) $row->id,
            'room_id'     => (int) $row->room_id,
            'room_title'  => (string) $row->room_title,
            'room_type'   => (string) $row->room_type,
            'sender_name' => (string) ($row->sender_name ?: 'Rekan'),
            'preview'     => mb_substr(preg_replace('/\s+/', ' ', $preview), 0, 140),
            'is_mention'  => $this->doesMentionMatch($row->mention_ids, $linkedIds),
            'is_muted'    => ((int) $row->is_muted) === 1,
            'created_at'  => $row->created_at,
        ];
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
                  AND msg.sender_id NOT IN ({$placeholders})
                  AND msg.is_deleted = 0";
        $row = $this->db->query($sql, $params)->row();
        return $row ? (int) $row->total_unread : 0;
    }

    public function getRoomsForUser($penggunaId, $roomType = '', $status = '', $search = '', $isAdmin = false)
    {
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($linkedIds), '?'));
        $params = array_merge($linkedIds, $linkedIds, $linkedIds);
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

        $unreadJoinSql = "LEFT JOIN (
                        SELECT msg.room_id, COUNT(*) AS cnt
                        FROM (
                            SELECT room_id, MAX(last_read_message_id) AS max_read_id
                            FROM internal_chat_members
                            WHERE pengguna_id IN ({$ph})
                            GROUP BY room_id
                        ) um
                        INNER JOIN internal_chat_messages msg
                           ON msg.room_id = um.room_id
                          AND msg.id > um.max_read_id
                          AND msg.sender_id NOT IN ({$ph})
                          AND msg.is_deleted = 0
                        GROUP BY msg.room_id
                    ) uc ON uc.room_id = r.id";
        $memberCountJoinSql = "LEFT JOIN (
                        SELECT room_id, COUNT(*) AS cnt
                        FROM internal_chat_members
                        GROUP BY room_id
                    ) mc ON mc.room_id = r.id";

        if ($isAdmin) {
            // Administrator melihat seluruh room aktif meski belum join (room yang belum di-join tidak membanjiri badge unread)
            $sql = "SELECT
                        r.*,
                        COALESCE(mem.my_role, 'owner') AS my_role,
                        COALESCE(mem.max_read_id, 0) AS last_read_message_id,
                        COALESCE(mem.is_pinned, 0) AS is_pinned,
                        COALESCE(mem.is_muted, 0) AS is_muted,
                        CASE WHEN mem.room_id IS NOT NULL THEN 1 ELSE 0 END AS is_joined,
                        COALESCE(mc.cnt, 0) AS member_count,
                        CASE WHEN mem.room_id IS NOT NULL THEN COALESCE(uc.cnt, 0) ELSE 0 END AS unread_count
                    FROM internal_chat_rooms r
                    LEFT JOIN (
                        SELECT
                            room_id,
                            CASE WHEN SUM(CASE WHEN role = 'owner' THEN 1 ELSE 0 END) > 0 THEN 'owner' ELSE 'member' END AS my_role,
                            MAX(last_read_message_id) AS max_read_id,
                            MAX(is_pinned) AS is_pinned,
                            MAX(is_muted) AS is_muted
                        FROM internal_chat_members
                        WHERE pengguna_id IN ({$ph})
                        GROUP BY room_id
                    ) mem ON mem.room_id = r.id
                    {$memberCountJoinSql}
                    {$unreadJoinSql}
                    {$whereSql}
                    ORDER BY COALESCE(mem.is_pinned, 0) DESC, COALESCE(r.last_message_at, r.created_at) DESC, r.id DESC";
        } else {
            $sql = "SELECT
                        r.*,
                        mem.my_role,
                        mem.max_read_id AS last_read_message_id,
                        mem.is_pinned,
                        mem.is_muted,
                        1 AS is_joined,
                        COALESCE(mc.cnt, 0) AS member_count,
                        COALESCE(uc.cnt, 0) AS unread_count
                    FROM (
                        SELECT
                            room_id,
                            CASE WHEN SUM(CASE WHEN role = 'owner' THEN 1 ELSE 0 END) > 0 THEN 'owner' ELSE 'member' END AS my_role,
                            MAX(last_read_message_id) AS max_read_id,
                            MAX(is_pinned) AS is_pinned,
                            MAX(is_muted) AS is_muted
                        FROM internal_chat_members
                        WHERE pengguna_id IN ({$ph})
                        GROUP BY room_id
                    ) mem
                    INNER JOIN internal_chat_rooms r ON r.id = mem.room_id
                    {$memberCountJoinSql}
                    {$unreadJoinSql}
                    {$whereSql}
                    ORDER BY mem.is_pinned DESC, COALESCE(r.last_message_at, r.created_at) DESC, r.id DESC";
        }

        $rooms = $this->db->query($sql, $params)->result();
        if (empty($rooms)) {
            return [];
        }

        // Hitung unread_mention_count per room (hanya scan pesan setelah max_read_id agar tidak full-scan riwayat lama)
        $mentionCounts = [];
        $mSql = "SELECT msg.room_id, msg.id, msg.mention_ids
                 FROM (
                     SELECT room_id, MAX(last_read_message_id) AS max_read_id
                     FROM internal_chat_members
                     WHERE pengguna_id IN ({$ph})
                     GROUP BY room_id
                 ) mem
                 INNER JOIN internal_chat_messages msg
                    ON msg.room_id = mem.room_id
                   AND msg.id > mem.max_read_id
                   AND msg.is_deleted = 0
                   AND msg.mention_ids IS NOT NULL
                   AND msg.mention_ids <> ''
                 WHERE msg.sender_id NOT IN ({$ph})";
        $mRows = $this->db->query($mSql, array_merge($linkedIds, $linkedIds))->result();
        foreach ((array) $mRows as $mr) {
            if ($this->doesMentionMatch($mr->mention_ids, $linkedIds)) {
                $rid = (int) $mr->room_id;
                $mentionCounts[$rid] = ($mentionCounts[$rid] ?? 0) + 1;
            }
        }

        foreach ($rooms as $r) {
            $rid = (int) $r->id;
            $r->is_joined = (int) ($r->is_joined ?? 1);
            $r->is_pinned = (int) ($r->is_pinned ?? 0);
            $r->is_muted = (int) ($r->is_muted ?? 0);
            $r->unread_mention_count = (int) ($mentionCounts[$rid] ?? 0);
            if ($this->isHiddenAdminMembershipRoom($r)) {
                $r->member_count = count($this->getRoomMembers($rid));
            }
        }

        return $rooms;
    }

    public function togglePinRoom($roomId, $penggunaId)
    {
        $roomId = (int) $roomId;
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return ['error' => 'Akun tidak valid.'];
        }
        $row = $this->db
            ->select_max('is_pinned')
            ->from('internal_chat_members')
            ->where('room_id', $roomId)
            ->where_in('pengguna_id', $linkedIds)
            ->get()
            ->row();
        $next = ($row && (int) $row->is_pinned === 1) ? 0 : 1;
        $this->db
            ->where('room_id', $roomId)
            ->where_in('pengguna_id', $linkedIds)
            ->update('internal_chat_members', ['is_pinned' => $next]);
        return ['is_pinned' => $next];
    }

    public function toggleMuteRoom($roomId, $penggunaId)
    {
        $roomId = (int) $roomId;
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return ['error' => 'Akun tidak valid.'];
        }
        $row = $this->db
            ->select_max('is_muted')
            ->from('internal_chat_members')
            ->where('room_id', $roomId)
            ->where_in('pengguna_id', $linkedIds)
            ->get()
            ->row();
        $next = ($row && (int) $row->is_muted === 1) ? 0 : 1;
        $this->db
            ->where('room_id', $roomId)
            ->where_in('pengguna_id', $linkedIds)
            ->update('internal_chat_members', ['is_muted' => $next]);
        return ['is_muted' => $next];
    }

    public function getRoomById($roomId, $forceRefresh = false)
    {
        $roomId = (int) $roomId;
        if (!$forceRefresh && array_key_exists($roomId, $this->_roomCache)) {
            return $this->_roomCache[$roomId];
        }
        $row = $this->db
            ->where('id', $roomId)
            ->where('deleted_at IS NULL', null, FALSE)
            ->get('internal_chat_rooms')
            ->row();
        $this->_roomCache[$roomId] = $row ?: null;
        return $this->_roomCache[$roomId];
    }

    /**
     * Ambil baris mentah anggota room + pengguna + divisi 1x per request agar
     * getRoomMembers, getRoomReadStates, dan getAllowedSlashCommandsForUserInRoom tidak mengulang query yang sama.
     */
    private function _getRoomMemberRawRows($roomId, $forceRefresh = false)
    {
        $roomId = (int) $roomId;
        if (!$forceRefresh && array_key_exists($roomId, $this->_roomMemberRowsCache)) {
            return $this->_roomMemberRowsCache[$roomId];
        }
        $rows = $this->db
            ->select('m.pengguna_id, m.role, m.joined_at, m.last_read_message_id, p.nama, p.jabatan, p.level, p.hirarki, p.id_divisi, d.nama AS nama_divisi')
            ->from('internal_chat_members m')
            ->join('pengguna p', 'p.pengguna_id = m.pengguna_id', 'inner')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('m.room_id', $roomId)
            ->order_by("FIELD(m.role, 'owner', 'admin', 'member')", '', FALSE)
            ->order_by('p.nama', 'ASC')
            ->get()
            ->result();
        $this->_roomMemberRowsCache[$roomId] = $rows ?: [];
        return $this->_roomMemberRowsCache[$roomId];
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

        $room = $this->getRoomById($roomId);
        if ($room && !empty($room->avatar_path)) {
            $this->deletePhysicalImage($room->avatar_path);
        }

        $this->db->where('id', $roomId)->update('internal_chat_rooms', [
            'avatar_path' => null,
            'deleted_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        return $this->db->affected_rows() > 0;
    }

    /**
     * Pure helper: cek apakah room termasuk grup yang menyembunyikan keanggotaan Dimas & Administrator.
     */
    public function isHiddenAdminMembershipRoom($room)
    {
        if (is_array($room)) {
            $room = (object) $room;
        }
        if (!is_object($room)) {
            return false;
        }
        $waKey = strtolower(trim((string) ($room->wa_group_key ?? '')));
        if (in_array($waKey, ['wa_kepegawaian_vym', 'wa_finance_accounting', 'wa_izin_k3_iso_cdakb'], true)) {
            return true;
        }
        $normTitle = trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower((string) ($room->title ?? ''))));
        if ($normTitle === '') {
            return false;
        }
        return (bool) preg_match(
            '/\b(kepegawaian|finance|sgm accounting|izin|perizinan|medikal import|medical import|aplicants?|applicants?|sgm production|sgm produksi)\b/',
            $normTitle
        );
    }

    /**
     * Pure helper: cek apakah baris pengguna termasuk Dimas Chandra Winata atau Administrator.
     */
    public function isHiddenAdminUserRow($userRow)
    {
        if (is_array($userRow)) {
            $userRow = (object) $userRow;
        }
        if (!is_object($userRow)) {
            return false;
        }
        if ((int) ($userRow->pengguna_id ?? 0) === 778) {
            return true;
        }
        if ($this->canPurgeMessagesRow($userRow, false)) {
            return true;
        }
        $rawNama = strtolower(trim((string) ($userRow->nama ?? '')));
        return $rawNama !== '' && strpos($rawNama, 'administrator') !== false;
    }

    /**
     * Pure helper: sembunyikan anggota Dimas & Administrator (beserta akun tertautnya) pada grup tertentu.
     */
    public function filterHiddenAdminMemberRows($room, $rawRows, $linkMap = null)
    {
        if (!$this->isHiddenAdminMembershipRoom($room) || empty($rawRows)) {
            return $rawRows ?: [];
        }
        if ($linkMap === null) {
            $linkMap = $this->_getLinkMap();
        }
        $toCanonical = $linkMap['to_canonical'] ?? [];
        $hiddenCanonicals = [];
        foreach ((array) $rawRows as $r) {
            if ($this->isHiddenAdminUserRow($r)) {
                $uid = (int) ($r->pengguna_id ?? 0);
                $canon = isset($toCanonical[$uid]) ? (int) $toCanonical[$uid] : $uid;
                $hiddenCanonicals[$canon] = true;
            }
        }
        if (empty($hiddenCanonicals)) {
            return $rawRows;
        }
        $visible = [];
        foreach ((array) $rawRows as $r) {
            $uid = (int) ($r->pengguna_id ?? 0);
            $canon = isset($toCanonical[$uid]) ? (int) $toCanonical[$uid] : $uid;
            if (isset($hiddenCanonicals[$canon])) {
                continue;
            }
            $visible[] = $r;
        }
        return $visible;
    }

    /**
     * Daftar anggota room, dengan akun jabatan & akun pribadi yang tertaut digabung menjadi 1 entri.
     */
    public function getRoomMembers($roomId)
    {
        $rows = $this->_getRoomMemberRawRows($roomId);
        $room = $this->getRoomById($roomId);
        $rows = $this->filterHiddenAdminMemberRows($room, $rows);

        $members = $this->mergeUsersByLinks($rows);
        if ($room && $room->room_type === 'project') {
            $mandatoryIds = $this->getMandatoryProjectMemberIds();
            if (!empty($mandatoryIds)) {
                foreach ($members as $mem) {
                    $memLinked = !empty($mem->linked_ids) ? $mem->linked_ids : [(int) $mem->pengguna_id];
                    $mem->is_mandatory = !empty(array_intersect($memLinked, $mandatoryIds));
                }
            }
        }
        return $members;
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
            $rowName = $this->formatChatDisplayName($uid, $r->nama ?? '');
            $canonical = isset($toCanonical[$uid]) ? (int) $toCanonical[$uid] : $uid;
            $isCanonical = ($uid === $canonical);

            if (!isset($merged[$canonical])) {
                $entry = clone $r;
                $entry->pengguna_id = $canonical;
                $entry->nama = $rowName;
                $entry->linked_ids = [$uid];
                $entry->alias_names = $isCanonical ? [] : [$rowName];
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
                    $entry->nama = $rowName;
                    if (!empty($r->jabatan)) {
                        $entry->jabatan = $r->jabatan;
                    }
                    if (!empty($r->nama_divisi)) {
                        $entry->nama_divisi = $r->nama_divisi;
                    }
                    $entry->_has_canonical = true;
                } else {
                    if ($rowName !== '' && strcasecmp($rowName, trim((string) $entry->nama)) !== 0) {
                        $entry->alias_names[] = $rowName;
                    }
                }
            }
        }

        $result = [];
        foreach ($merged as $entry) {
            $canonName = trim((string) $entry->nama);
            $aliases = array_values(array_unique(array_filter($entry->alias_names, function ($al) use ($canonName) {
                return $al !== '' && strcasecmp($al, $canonName) !== 0;
            })));
            if (!empty($aliases)) {
                $entry->nama = $canonName . ' (' . implode(' / ', $aliases) . ')';
            }
            unset($entry->alias_names, $entry->_has_canonical);
            $result[] = $entry;
        }
        return $result;
    }

    public function getRoomGdriveFiles($roomId)
    {
        $rows = $this->db
            ->select('msg.id, msg.sender_id, msg.gdrive_url, msg.gdrive_title, msg.gdrive_file_id, msg.gdrive_kind, msg.created_at, p.nama AS sender_name')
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
        foreach ((array) $rows as $r) {
            $r->sender_name = $this->formatChatDisplayName($r->sender_id ?? 0, $r->sender_name ?? '');
        }
        return $rows;
    }

    public function findExistingRoomByRef($refType, $refId, $penggunaId, $isAdmin = false)
    {
        if (empty($refType) || $refType === 'manual' || empty($refId)) {
            return null;
        }
        if ($isAdmin) {
            return $this->db
                ->select('r.id, r.title, r.status')
                ->from('internal_chat_rooms r')
                ->where('r.ref_type', $refType)
                ->where('r.ref_id', (string) $refId)
                ->where('r.deleted_at IS NULL', null, FALSE)
                ->order_by('r.id', 'DESC')
                ->limit(1)
                ->get()
                ->row();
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

        // Setiap Open Case (project) wajib menyertakan Direktur (Bob Ariyos) secara otomatis
        $mandatoryProjectIds = ($insert['room_type'] === 'project') ? $this->getMandatoryProjectMemberIds() : [];
        foreach ($mandatoryProjectIds as $bid) {
            if (in_array($bid, $creatorLinked, true)) {
                continue;
            }
            $this->db->query(
                "INSERT IGNORE INTO internal_chat_members (room_id, pengguna_id, role, joined_at) VALUES (?, ?, 'owner', ?)",
                [$roomId, $bid, $now]
            );
        }

        // Anggota yang dipilih otomatis di-expand ke akun jabatan & pribadinya
        $expandedMembers = $this->expandLinkedUserIds($memberIds);
        foreach ($expandedMembers as $mid) {
            if (in_array($mid, $creatorLinked, true) || in_array($mid, $mandatoryProjectIds, true)) {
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

    public function updateRoomStatus($roomId, $status, $actorId, $actorName, $summaryNote = null)
    {
        $status = ($status === 'finished') ? 'finished' : 'ongoing';
        $upd = [
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $cleanSummary = ($summaryNote !== null) ? trim((string) $summaryNote) : null;
        if ($status === 'finished' && $cleanSummary !== null) {
            $upd['summary_note'] = $cleanSummary !== '' ? $cleanSummary : null;
        }
        $this->db->where('id', (int) $roomId)->update('internal_chat_rooms', $upd);
        if ($status === 'finished') {
            $label = $actorName . ' menandai case ini Selesai (History tetap tersimpan).';
            if ($cleanSummary !== null && $cleanSummary !== '') {
                $label .= ' Kesimpulan: ' . $this->_cut(preg_replace('/\s+/', ' ', $cleanSummary), 180);
            }
        } else {
            $label = $actorName . ' membuka kembali case ini (Status: On-going).';
        }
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
                $user = $this->db
                    ->select('pengguna_id, nama')
                    ->from('pengguna')
                    ->where('pengguna_id', $lid)
                    ->where('(is_active = 1 OR is_active IS NULL)', null, false)
                    ->limit(1)
                    ->get()
                    ->row();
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
                // Hapus catatan pengecualian jika sebelumnya pernah dikeluarkan dari room ini
                $this->db
                    ->where('room_id', (int) $roomId)
                    ->where_in('pengguna_id', $linkedIds)
                    ->delete('internal_chat_member_exclusions');
                unset($this->_roomMemberRowsCache[(int) $roomId]);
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

        $room = $this->getRoomById($roomId);
        if ($room && $room->room_type === 'project') {
            $mandatoryIds = $this->getMandatoryProjectMemberIds();
            if (!empty($mandatoryIds) && !empty(array_intersect($linkedIds, $mandatoryIds))) {
                return ['error' => 'Direktur (Bob Ariyos) wajib bergabung di setiap Open Case dan tidak dapat dikeluarkan.'];
            }
        }

        $target = $this->db->select('nama')->get_where('pengguna', ['pengguna_id' => $canonical])->row();

        $this->db
            ->where('room_id', (int) $roomId)
            ->where_in('pengguna_id', $linkedIds)
            ->delete('internal_chat_members');
        if ($this->db->affected_rows() > 0) {
            // Catat pengecualian agar sinkronisasi otomatis grup divisi tidak memasukkan kembali anggota ini
            $now = date('Y-m-d H:i:s');
            foreach ($linkedIds as $lid) {
                @$this->db->query(
                    "INSERT INTO `internal_chat_member_exclusions` (`room_id`, `pengguna_id`, `removed_by`, `removed_at`)
                     VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE `removed_by` = VALUES(`removed_by`), `removed_at` = VALUES(`removed_at`)",
                    [(int) $roomId, (int) $lid, (int) $actorId, $now]
                );
            }
            unset($this->_roomMemberRowsCache[(int) $roomId]);
            if ($target) {
                $this->insertSystemMessage($roomId, $actorId, $actorName . ' mengeluarkan ' . $target->nama . ' dari room.');
            }
            return true;
        }
        return false;
    }

    public function setMemberRole($roomId, $targetId, $newRole, $actorId, $actorName)
    {
        $newRole = ($newRole === 'admin') ? 'admin' : 'member';
        $canonical = $this->getCanonicalUserId($targetId);
        $linkedIds = $this->getLinkedUserIds($canonical);
        if (empty($linkedIds)) {
            return ['error' => 'Anggota tidak ditemukan.'];
        }

        // Pastikan target bukan owner room
        $existing = $this->db
            ->select('role')
            ->from('internal_chat_members')
            ->where('room_id', (int) $roomId)
            ->where_in('pengguna_id', $linkedIds)
            ->order_by("FIELD(role, 'owner', 'admin', 'member')", '', FALSE)
            ->limit(1)
            ->get()
            ->row();
        if (!$existing) {
            return ['error' => 'Pengguna bukan anggota room ini.'];
        }
        if ($existing->role === 'owner') {
            return ['error' => 'Role pembuat room tidak dapat diubah.'];
        }

        $this->db
            ->where('room_id', (int) $roomId)
            ->where_in('pengguna_id', $linkedIds)
            ->where('role !=', 'owner')
            ->update('internal_chat_members', ['role' => $newRole]);
        unset($this->_roomMemberRowsCache[(int) $roomId]);

        $target = $this->db->select('nama')->get_where('pengguna', ['pengguna_id' => $canonical])->row();
        if ($target) {
            $msg = ($newRole === 'admin')
                ? ($actorName . ' menjadikan ' . $target->nama . ' sebagai Admin grup.')
                : ($actorName . ' mencabut status Admin grup dari ' . $target->nama . '.');
            $this->insertSystemMessage($roomId, $actorId, $msg);
        }
        return true;
    }

    private function _messageSelectSql()
    {
        return "SELECT
                    m.id,
                    m.room_id,
                    m.sender_id,
                    COALESCE(p.nama, CASE WHEN m.sender_id = 0 THEN 'Sistem Office' ELSE NULL END) AS sender_name,
                    p.jabatan AS sender_jabatan,
                    m.message,
                    m.gdrive_url,
                    m.gdrive_title,
                    m.gdrive_file_id,
                    m.gdrive_kind,
                    m.image_path,
                    m.image_expires_at,
                    m.card_json,
                    m.poll_json,
                    m.reply_to_id,
                    m.thread_root_id,
                    rm.message AS reply_message,
                    rm.gdrive_title AS reply_gdrive_title,
                    rm.gdrive_url AS reply_gdrive_url,
                    rm.image_path AS reply_image_path,
                    rm.card_json AS reply_card_json,
                    rm.poll_json AS reply_poll_json,
                    rm.is_deleted AS reply_is_deleted,
                    rp.nama AS reply_sender_name,
                    m.forwarded_from_id,
                    m.mention_ids,
                    m.is_pinned,
                    m.pinned_by,
                    m.pinned_at,
                    ppin.nama AS pinned_by_name,
                    m.is_decision,
                    m.decision_by,
                    m.decision_at,
                    pdec.nama AS decision_by_name,
                    m.require_ack,
                    m.edited_at,
                    m.is_deleted,
                    m.deleted_at,
                    m.is_system,
                    m.created_at,
                    m.updated_at
                FROM internal_chat_messages m
                LEFT JOIN pengguna p ON p.pengguna_id = m.sender_id
                LEFT JOIN internal_chat_messages rm ON rm.id = m.reply_to_id
                LEFT JOIN pengguna rp ON rp.pengguna_id = rm.sender_id
                LEFT JOIN pengguna ppin ON ppin.pengguna_id = m.pinned_by
                LEFT JOIN pengguna pdec ON pdec.pengguna_id = m.decision_by";
    }

    /**
     * Lengkapi array pesan dengan reactions, card, poll (plus votes), dan flag is_mentioning_me.
     */
    public function enrichMessages($rows, $viewerId = 0)
    {
        if (empty($rows)) {
            return [];
        }
        $msgIds = [];
        $pollMsgIds = [];
        $ackMsgIds = [];
        foreach ($rows as $r) {
            $id = (int) $r->id;
            $msgIds[] = $id;
            if (!empty($r->poll_json)) {
                $pollMsgIds[] = $id;
            }
            if ((int) ($r->require_ack ?? 0) === 1) {
                $ackMsgIds[] = $id;
            }
        }
        $viewerLinked = $viewerId > 0 ? $this->getLinkedUserIds($viewerId) : [];
        $viewerCanonical = $viewerId > 0 ? $this->getCanonicalUserId($viewerId) : 0;

        // Batch load reactions
        $reactionsByMsg = [];
        if (!empty($msgIds)) {
            $origDebug = $this->db->db_debug;
            $this->db->db_debug = FALSE;
            $rRows = @$this->db
                ->select('rx.message_id, rx.pengguna_id, rx.emoji, p.nama')
                ->from('internal_chat_reactions rx')
                ->join('pengguna p', 'p.pengguna_id = rx.pengguna_id', 'left')
                ->where_in('rx.message_id', $msgIds)
                ->order_by('rx.id', 'ASC')
                ->get()
                ->result();
            $this->db->db_debug = $origDebug;
            foreach ((array) $rRows as $rr) {
                $mid = (int) $rr->message_id;
                $em = (string) $rr->emoji;
                if (!isset($reactionsByMsg[$mid][$em])) {
                    $reactionsByMsg[$mid][$em] = [
                        'emoji'         => $em,
                        'count'         => 0,
                        'reacted_by_me' => false,
                        'users'         => [],
                    ];
                }
                $reactionsByMsg[$mid][$em]['count']++;
                if ($viewerCanonical > 0 && ((int) $rr->pengguna_id === $viewerCanonical || in_array((int) $rr->pengguna_id, $viewerLinked, true))) {
                    $reactionsByMsg[$mid][$em]['reacted_by_me'] = true;
                }
                if (!empty($rr->nama)) {
                    $reactionsByMsg[$mid][$em]['users'][] = $this->formatChatDisplayName($rr->pengguna_id ?? 0, $rr->nama);
                }
            }
        }

        // Batch load poll votes
        $votesByMsg = [];
        if (!empty($pollMsgIds)) {
            $origDebug = $this->db->db_debug;
            $this->db->db_debug = FALSE;
            $vRows = @$this->db
                ->select('pv.message_id, pv.pengguna_id, pv.option_id, p.nama')
                ->from('internal_chat_poll_votes pv')
                ->join('pengguna p', 'p.pengguna_id = pv.pengguna_id', 'left')
                ->where_in('pv.message_id', $pollMsgIds)
                ->order_by('pv.id', 'ASC')
                ->get()
                ->result();
            $this->db->db_debug = $origDebug;
            foreach ((array) $vRows as $vr) {
                $mid = (int) $vr->message_id;
                $oid = (int) $vr->option_id;
                $uid = (int) $vr->pengguna_id;
                $votesByMsg[$mid][$oid][] = [
                    'uid'  => $uid,
                    'nama' => $this->formatChatDisplayName($uid, $vr->nama ?: ('User #' . $uid)),
                ];
            }
        }

        // Batch load thread reply counts (untuk pesan root), sertakan filter room_id agar pakai idx_thread_root
        $threadStats = [];
        if (!empty($msgIds)) {
            $origDebug = $this->db->db_debug;
            $this->db->db_debug = FALSE;
            $roomIdsInBatch = [];
            foreach ($rows as $r) {
                $ridTmp = (int) ($r->room_id ?? 0);
                if ($ridTmp > 0) {
                    $roomIdsInBatch[$ridTmp] = $ridTmp;
                }
            }
            $roomIdsInBatch = array_values($roomIdsInBatch);
            $ph = implode(',', array_fill(0, count($msgIds), '?'));
            if (!empty($roomIdsInBatch)) {
                $rPh = implode(',', array_fill(0, count($roomIdsInBatch), '?'));
                $tRows = @$this->db->query(
                    "SELECT t.thread_root_id, COUNT(*) AS cnt, MAX(t.created_at) AS last_at,
                            (SELECT COALESCE(p2.nama, 'User') FROM internal_chat_messages t2 LEFT JOIN pengguna p2 ON p2.pengguna_id = t2.sender_id WHERE t2.room_id = t.room_id AND t2.thread_root_id = t.thread_root_id AND t2.is_deleted = 0 ORDER BY t2.id DESC LIMIT 1) AS last_sender
                     FROM internal_chat_messages t
                     WHERE t.room_id IN ({$rPh}) AND t.thread_root_id IN ({$ph}) AND t.is_deleted = 0
                     GROUP BY t.room_id, t.thread_root_id",
                    array_merge($roomIdsInBatch, $msgIds)
                )->result();
            } else {
                $tRows = @$this->db->query(
                    "SELECT t.thread_root_id, COUNT(*) AS cnt, MAX(t.created_at) AS last_at,
                            (SELECT COALESCE(p2.nama, 'User') FROM internal_chat_messages t2 LEFT JOIN pengguna p2 ON p2.pengguna_id = t2.sender_id WHERE t2.thread_root_id = t.thread_root_id AND t2.is_deleted = 0 ORDER BY t2.id DESC LIMIT 1) AS last_sender
                     FROM internal_chat_messages t
                     WHERE t.thread_root_id IN ({$ph}) AND t.is_deleted = 0
                     GROUP BY t.thread_root_id",
                    $msgIds
                )->result();
            }
            $this->db->db_debug = $origDebug;
            foreach ((array) $tRows as $tr) {
                $threadStats[(int) $tr->thread_root_id] = [
                    'count'       => (int) $tr->cnt,
                    'last_at'     => (string) ($tr->last_at ?? ''),
                    'last_sender' => (string) ($tr->last_sender ?? ''),
                ];
            }
        }

        // Batch load konfirmasi wajib (acknowledges)
        $acksByMsg = [];
        if (!empty($ackMsgIds)) {
            $origDebug = $this->db->db_debug;
            $this->db->db_debug = FALSE;
            $aRows = @$this->db
                ->select('a.message_id, a.pengguna_id, a.status, a.note, a.updated_at, p.nama')
                ->from('internal_chat_acknowledges a')
                ->join('pengguna p', 'p.pengguna_id = a.pengguna_id', 'left')
                ->where_in('a.message_id', $ackMsgIds)
                ->order_by('a.updated_at', 'DESC')
                ->get()
                ->result();
            $this->db->db_debug = $origDebug;
            foreach ((array) $aRows as $ar) {
                $mid = (int) $ar->message_id;
                $uid = (int) $ar->pengguna_id;
                $st = (string) ($ar->status ?? 'paham');
                if (!isset($acksByMsg[$mid])) {
                    $acksByMsg[$mid] = [
                        'counts'          => ['paham' => 0, 'setuju' => 0, 'diskusi' => 0],
                        'my_status'       => '',
                        'confirmed_count' => 0,
                        'entries'         => [],
                    ];
                }
                if (isset($acksByMsg[$mid]['counts'][$st])) {
                    $acksByMsg[$mid]['counts'][$st]++;
                }
                $acksByMsg[$mid]['confirmed_count']++;
                if ($viewerCanonical > 0 && ($uid === $viewerCanonical || in_array($uid, $viewerLinked, true))) {
                    $acksByMsg[$mid]['my_status'] = $st;
                }
                $acksByMsg[$mid]['entries'][] = [
                    'pengguna_id' => $uid,
                    'nama'        => $this->formatChatDisplayName($uid, $ar->nama ?: ('User #' . $uid)),
                    'status'      => $st,
                    'note'        => (string) ($ar->note ?? ''),
                    'updated_at'  => (string) ($ar->updated_at ?? ''),
                ];
            }
        }

        // Batch load pesan berbintang (per-user, mengikuti akun tertaut)
        $starredByMsg = [];
        if (!empty($msgIds) && !empty($viewerLinked)) {
            $origDebug = $this->db->db_debug;
            $this->db->db_debug = FALSE;
            $sRows = @$this->db
                ->select('message_id')
                ->from('internal_chat_stars')
                ->where_in('message_id', $msgIds)
                ->where_in('pengguna_id', $viewerLinked)
                ->get()
                ->result();
            $this->db->db_debug = $origDebug;
            foreach ((array) $sRows as $sr) {
                $starredByMsg[(int) $sr->message_id] = true;
            }
        }

        $nowTs = time();
        foreach ($rows as $r) {
            $mid = (int) $r->id;
            $r->sender_name = $this->formatChatDisplayName($r->sender_id ?? 0, $r->sender_name ?? '');
            $r->is_starred = !empty($starredByMsg[$mid]);
            $r->image_is_expired = false;
            $r->image_remaining_sec = null;
            if (!empty($r->image_expires_at)) {
                $expTs = strtotime((string) $r->image_expires_at);
                if ($expTs !== false) {
                    $remSec = $expTs - $nowTs;
                    $r->image_is_expired = ($remSec <= 0);
                    $r->image_remaining_sec = max(0, $remSec);
                }
            }
            if (!empty($r->reply_sender_name)) {
                $r->reply_sender_name = $this->formatChatDisplayName(0, $r->reply_sender_name);
            }
            if (!empty($r->pinned_by_name)) {
                $r->pinned_by_name = $this->formatChatDisplayName($r->pinned_by ?? 0, $r->pinned_by_name);
            }
            if (!empty($r->decision_by_name)) {
                $r->decision_by_name = $this->formatChatDisplayName($r->decision_by ?? 0, $r->decision_by_name);
            }
            $r->is_pinned = (int) ($r->is_pinned ?? 0);
            $r->is_decision = (int) ($r->is_decision ?? 0);
            $r->require_ack = (int) ($r->require_ack ?? 0);
            $r->thread_root_id = !empty($r->thread_root_id) ? (int) $r->thread_root_id : null;
            $r->thread_reply_count = isset($threadStats[$mid]) ? $threadStats[$mid]['count'] : 0;
            $r->thread_last_at = isset($threadStats[$mid]) ? $threadStats[$mid]['last_at'] : '';
            $r->thread_last_sender = isset($threadStats[$mid]) ? $this->formatChatDisplayName(0, $threadStats[$mid]['last_sender']) : '';
            $r->ack = ($r->require_ack === 1)
                ? ($acksByMsg[$mid] ?? ['counts' => ['paham' => 0, 'setuju' => 0, 'diskusi' => 0], 'my_status' => '', 'confirmed_count' => 0, 'entries' => []])
                : null;
            $r->reactions = isset($reactionsByMsg[$mid]) ? array_values($reactionsByMsg[$mid]) : [];
            $r->card = !empty($r->card_json) ? @json_decode((string) $r->card_json, true) : null;
            $r->poll = null;
            if (!empty($r->poll_json)) {
                $pData = @json_decode((string) $r->poll_json, true);
                if (is_array($pData)) {
                    if (($pData['kind'] ?? '') === 'poll') {
                        $msgVotes = $votesByMsg[$mid] ?? [];
                        $uniqueVoters = [];
                        $totalVotes = 0;
                        foreach ($pData['options'] as &$opt) {
                            $oid = (int) ($opt['id'] ?? 0);
                            $list = $msgVotes[$oid] ?? [];
                            $opt['votes'] = count($list);
                            $opt['voters'] = array_map(function ($v) { return $v['nama']; }, $list);
                            $opt['voted_by_me'] = false;
                            foreach ($list as $v) {
                                $uniqueVoters[$v['uid']] = true;
                                $totalVotes++;
                                if ($viewerCanonical > 0 && ($v['uid'] === $viewerCanonical || in_array($v['uid'], $viewerLinked, true))) {
                                    $opt['voted_by_me'] = true;
                                }
                            }
                        }
                        unset($opt);
                        $pData['total_votes'] = $totalVotes;
                        $pData['total_voters'] = count($uniqueVoters);
                    }
                    $r->poll = $pData;
                }
            }
            $r->is_mentioning_me = $this->doesMentionMatch($r->mention_ids ?? '', $viewerLinked);
        }
        return $rows;
    }

    public function getMessages($roomId, $afterId = 0, $limit = 100, $viewerId = 0)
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

        $selectSql = $this->_messageSelectSql();
        $sql = "SELECT * FROM (
                    {$selectSql}
                    WHERE m.room_id = ? {$afterSql}
                    ORDER BY m.id DESC
                    LIMIT {$limit}
                ) sub
                ORDER BY sub.id ASC";

        $rows = $this->db->query($sql, $params)->result();
        return $this->enrichMessages($rows, $viewerId);
    }

    /**
     * Ambil pesan dengan dukungan unlimited history (before_id), jump ke pesan lama (around_id),
     * dan live sync edit/delete/reaction/pin/poll (after_id + sync_since).
     */
    public function getMessagesPage($roomId, $viewerId, $opts = [])
    {
        $roomId = (int) $roomId;
        $afterId = (int) ($opts['after_id'] ?? 0);
        $beforeId = (int) ($opts['before_id'] ?? 0);
        $aroundId = (int) ($opts['around_id'] ?? 0);
        $syncSince = trim((string) ($opts['sync_since'] ?? ''));
        $limit = max(10, min(100, (int) ($opts['limit'] ?? 50)));

        $selectSql = $this->_messageSelectSql();
        $hasMoreOlder = false;
        $hasMoreNewer = false;
        $resolvedThreadRootId = 0;
        $updatedMessages = [];

        if ($aroundId > 0) {
            // Bila target loncat adalah balasan di dalam thread, arahkan ke pesan root-nya di timeline utama
            $tChk = $this->db->select('thread_root_id')->get_where('internal_chat_messages', ['id' => $aroundId, 'room_id' => $roomId])->row();
            if ($tChk && !empty($tChk->thread_root_id)) {
                $aroundId = (int) $tChk->thread_root_id;
                $resolvedThreadRootId = $aroundId;
            }
            $half = max(10, (int) floor($limit / 2));
            $olderLimit = $half + 1;
            $newerLimit = $half + 1;

            $olderRows = $this->db->query(
                "SELECT * FROM (
                    {$selectSql}
                    WHERE m.room_id = ? AND m.thread_root_id IS NULL AND m.id <= ?
                    ORDER BY m.id DESC
                    LIMIT {$olderLimit}
                ) sub ORDER BY sub.id ASC",
                [$roomId, $aroundId]
            )->result();
            if (count($olderRows) > $half) {
                $hasMoreOlder = true;
                array_shift($olderRows);
            }

            $newerRows = $this->db->query(
                "{$selectSql}
                 WHERE m.room_id = ? AND m.thread_root_id IS NULL AND m.id > ?
                 ORDER BY m.id ASC
                 LIMIT {$newerLimit}",
                [$roomId, $aroundId]
            )->result();
            if (count($newerRows) > $half) {
                $hasMoreNewer = true;
                array_pop($newerRows);
            }

            $rows = array_merge($olderRows, $newerRows);
        } elseif ($beforeId > 0) {
            $fetchLimit = $limit + 1;
            $rows = $this->db->query(
                "SELECT * FROM (
                    {$selectSql}
                    WHERE m.room_id = ? AND m.thread_root_id IS NULL AND m.id < ?
                    ORDER BY m.id DESC
                    LIMIT {$fetchLimit}
                ) sub ORDER BY sub.id ASC",
                [$roomId, $beforeId]
            )->result();
            if (count($rows) > $limit) {
                $hasMoreOlder = true;
                array_shift($rows);
            }
        } elseif ($afterId > 0) {
            $rows = $this->db->query(
                "{$selectSql}
                 WHERE m.room_id = ? AND m.thread_root_id IS NULL AND m.id > ?
                 ORDER BY m.id ASC
                 LIMIT {$limit}",
                [$roomId, $afterId]
            )->result();

            if ($syncSince !== '') {
                $updRows = $this->db->query(
                    "{$selectSql}
                     WHERE m.room_id = ? AND m.thread_root_id IS NULL AND m.id <= ? AND m.updated_at >= ?
                     ORDER BY m.id ASC
                     LIMIT 100",
                    [$roomId, $afterId, $syncSince]
                )->result();
                $updatedMessages = $this->enrichMessages($updRows, $viewerId);
            }
        } else {
            $fetchLimit = $limit + 1;
            $rows = $this->db->query(
                "SELECT * FROM (
                    {$selectSql}
                    WHERE m.room_id = ? AND m.thread_root_id IS NULL
                    ORDER BY m.id DESC
                    LIMIT {$fetchLimit}
                ) sub ORDER BY sub.id ASC",
                [$roomId]
            )->result();
            if (count($rows) > $limit) {
                $hasMoreOlder = true;
                array_shift($rows);
            }
        }

        return [
            'messages'                => $this->enrichMessages($rows, $viewerId),
            'updated_messages'        => $updatedMessages,
            'has_more_older'          => $hasMoreOlder,
            'has_more_newer'          => $hasMoreNewer,
            'resolved_thread_root_id' => $resolvedThreadRootId,
        ];
    }

    /**
     * Ambil status baca (read receipts) tiap anggota room, sudah digabung untuk akun tertaut.
     */
    public function getRoomReadStates($roomId)
    {
        $rows = $this->_getRoomMemberRawRows($roomId);

        $linkMap = $this->_getLinkMap();
        $rows = $this->filterHiddenAdminMemberRows($this->getRoomById($roomId), $rows, $linkMap);
        $toCanonical = $linkMap['to_canonical'] ?? [];
        $maxReadByCanonical = [];
        foreach ((array) $rows as $r) {
            $uid = (int) $r->pengguna_id;
            $canonical = isset($toCanonical[$uid]) ? (int) $toCanonical[$uid] : $uid;
            $rid = (int) ($r->last_read_message_id ?? 0);
            if (!isset($maxReadByCanonical[$canonical]) || $rid > $maxReadByCanonical[$canonical]) {
                $maxReadByCanonical[$canonical] = $rid;
            }
        }

        $merged = $this->mergeUsersByLinks($rows, $linkMap);
        $out = [];
        foreach ($merged as $m) {
            $cid = (int) $m->pengguna_id;
            $out[] = [
                'pengguna_id'          => $cid,
                'linked_ids'           => $m->linked_ids ?? [$cid],
                'nama'                 => (string) $m->nama,
                'last_read_message_id' => (int) ($maxReadByCanonical[$cid] ?? 0),
            ];
        }
        return $out;
    }

    /**
     * Ambil ID pesan belum dibaca pertama & jumlah pesan belum dibaca pada room (sebelum markAsRead),
     * agar saat room dibuka chat otomatis scroll ke pesan belum dibaca pertama seperti WhatsApp.
     */
    public function getUnreadStartInfo($roomId, $penggunaId, $prevReadId)
    {
        $roomId = (int) $roomId;
        $prevReadId = (int) $prevReadId;
        if ($roomId <= 0 || $prevReadId <= 0) {
            return ['first_unread_id' => 0, 'unread_count' => 0];
        }
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        $params = [$roomId, $prevReadId];
        $senderSql = '';
        if (!empty($linkedIds)) {
            $ph = implode(',', array_fill(0, count($linkedIds), '?'));
            $senderSql = "AND sender_id NOT IN ({$ph})";
            $params = array_merge($params, $linkedIds);
        }
        $row = $this->db->query(
            "SELECT MIN(id) AS first_unread_id, COUNT(*) AS unread_count
             FROM internal_chat_messages
             WHERE room_id = ?
               AND thread_root_id IS NULL
               AND is_deleted = 0
               AND is_system = 0
               AND id > ?
               {$senderSql}",
            $params
        )->row();

        return [
            'first_unread_id' => (int) ($row->first_unread_id ?? 0),
            'unread_count'    => (int) ($row->unread_count ?? 0),
        ];
    }

    public function getUserPreviousLastReadId($roomId, $penggunaId)
    {
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return 0;
        }
        $row = $this->db
            ->select_max('last_read_message_id')
            ->from('internal_chat_members')
            ->where('room_id', (int) $roomId)
            ->where_in('pengguna_id', $linkedIds)
            ->get()
            ->row();
        return $row ? (int) $row->last_read_message_id : 0;
    }

    public function getRoomMentionMessageIds($roomId, $penggunaId, $afterId = 0)
    {
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return [];
        }
        $this->db
            ->select('id, mention_ids')
            ->from('internal_chat_messages')
            ->where('room_id', (int) $roomId)
            ->where('is_deleted', 0)
            ->where('mention_ids IS NOT NULL', null, FALSE)
            ->where("mention_ids <> ''", null, FALSE)
            ->where_not_in('sender_id', $linkedIds);
        if ((int) $afterId > 0) {
            $this->db->where('id >', (int) $afterId);
        }
        $rows = $this->db->order_by('id', 'ASC')->get()->result();
        $ids = [];
        foreach ((array) $rows as $r) {
            if ($this->doesMentionMatch($r->mention_ids, $linkedIds)) {
                $ids[] = (int) $r->id;
            }
        }
        return $ids;
    }

    public function getRoomPinnedMessages($roomId)
    {
        $rows = $this->db
            ->select("m.id, m.message, m.gdrive_title, m.card_json, m.poll_json, m.image_path, m.pinned_at, m.created_at, COALESCE(p.nama, CASE WHEN m.sender_id = 0 THEN 'Sistem Office' ELSE NULL END) AS sender_name, ppin.nama AS pinned_by_name", FALSE)
            ->from('internal_chat_messages m')
            ->join('pengguna p', 'p.pengguna_id = m.sender_id', 'left')
            ->join('pengguna ppin', 'ppin.pengguna_id = m.pinned_by', 'left')
            ->where('m.room_id', (int) $roomId)
            ->where('m.is_pinned', 1)
            ->where('m.is_deleted', 0)
            ->order_by('m.pinned_at', 'DESC')
            ->order_by('m.id', 'DESC')
            ->limit(15)
            ->get()
            ->result();

        $out = [];
        foreach ((array) $rows as $r) {
            $preview = trim((string) ($r->message ?? ''));
            if ($preview === '') {
                if (!empty($r->card_json)) {
                    $c = @json_decode($r->card_json, true);
                    $preview = '[' . strtoupper($c['type'] ?? 'Card') . '] ' . ($c['title'] ?? 'Smart Card');
                } elseif (!empty($r->poll_json)) {
                    $pl = @json_decode($r->poll_json, true);
                    $preview = ($pl['kind'] ?? '') === 'checklist'
                        ? ('[Checklist] ' . ($pl['title'] ?? ''))
                        : ('[Polling] ' . ($pl['question'] ?? ''));
                } elseif (!empty($r->gdrive_title)) {
                    $preview = '[GDrive] ' . $r->gdrive_title;
                } elseif (!empty($r->image_path)) {
                    $preview = $this->isPdfAttachmentPath($r->image_path)
                        ? ('[PDF] ' . $this->extractAttachmentDisplayName($r->image_path, (int) $r->id))
                        : '[Foto]';
                } else {
                    $preview = 'Pesan disematkan';
                }
            }
            $out[] = [
                'id'             => (int) $r->id,
                'sender_name'    => $this->formatChatDisplayName(0, $r->sender_name ?: 'Pengguna'),
                'pinned_by_name' => $this->formatChatDisplayName(0, $r->pinned_by_name ?: ''),
                'preview'        => mb_substr(preg_replace('/\s+/', ' ', $preview), 0, 140),
                'created_at'     => $r->created_at,
                'pinned_at'      => $r->pinned_at,
            ];
        }
        return $out;
    }

    public function getMessageById($msgId)
    {
        return $this->db->get_where('internal_chat_messages', ['id' => (int) $msgId])->row();
    }

    public function getEnrichedMessageById($msgId, $viewerId = 0)
    {
        $selectSql = $this->_messageSelectSql();
        $rows = $this->db->query("{$selectSql} WHERE m.id = ? LIMIT 1", [(int) $msgId])->result();
        if (empty($rows)) {
            return null;
        }
        $enriched = $this->enrichMessages($rows, $viewerId);
        return $enriched[0] ?? null;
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

    public function sendMessage($roomId, $senderId, $senderName, $payload, $deferWa = false)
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
            $imageExpiresAt = date('Y-m-d H:i:s', time() + self::IMAGE_RETENTION_SECONDS);
        }

        $parsedCard = !empty($payload['card_json']) ? $this->parseCardPayload($payload['card_json']) : null;
        $parsedPoll = !empty($payload['poll_json']) ? $this->parsePollOrChecklistPayload($payload['poll_json']) : null;

        if ($text === '' && !$parsedDrive && $imagePath === '' && !$parsedCard && !$parsedPoll) {
            return ['error' => 'Pesan, foto, lampiran, kartu data, atau polling tidak boleh kosong.'];
        }

        $threadRootId = !empty($payload['thread_root_id']) ? (int) $payload['thread_root_id'] : null;
        $threadRootRow = null;
        if ($threadRootId !== null) {
            $threadRootRow = $this->db->select('id, sender_id, is_system, thread_root_id')->get_where('internal_chat_messages', [
                'id'      => $threadRootId,
                'room_id' => $roomId,
            ])->row();
            if (!$threadRootRow) {
                $threadRootId = null;
            } elseif (!empty($threadRootRow->thread_root_id)) {
                $threadRootId = (int) $threadRootRow->thread_root_id;
                $threadRootRow = $this->db->select('id, sender_id, is_system')->get_where('internal_chat_messages', [
                    'id'      => $threadRootId,
                    'room_id' => $roomId,
                ])->row();
            }
        }
        $requireAck = (!empty($payload['require_ack']) && $threadRootId === null && $senderId > 0) ? 1 : 0;

        $replyRow = null;
        if ($replyToId !== null) {
            $replyRow = $this->db->select('id, sender_id, is_system')->get_where('internal_chat_messages', [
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
        $senderLinked = $senderId > 0 ? $this->getLinkedUserIds($senderId) : [];

        // Membalas pesan orang lain (atau membalas dalam thread) otomatis men-tag pengirim pesan asal
        $replyTargetId = $senderId > 0 ? $this->resolveReplyMentionTarget($replyRow ?: $threadRootRow, $senderLinked) : 0;
        if ($replyTargetId > 0) {
            $rawMentions[] = $replyTargetId;
        }

        $validMentions = [];
        $isMentionAll = ($senderId > 0) && (!empty($payload['mention_all']) || $this->hasMentionAll($text));
        if ($isMentionAll) {
            foreach ($this->getRoomMembers($roomId) as $rmem) {
                $cid = (int) ($rmem->pengguna_id ?? 0);
                if ($cid <= 0) continue;
                $mLinked = !empty($rmem->linked_ids) ? array_map('intval', (array) $rmem->linked_ids) : [$cid];
                if (count(array_intersect($mLinked, $senderLinked)) > 0) {
                    continue;
                }
                $validMentions[$cid] = $cid;
            }
        }
        if ($senderId > 0) {
            foreach ($rawMentions as $mid) {
                $mid = (int) $mid;
                if ($mid <= 0) {
                    continue;
                }
                $canonical = $this->getCanonicalUserId($mid);
                if (in_array($canonical, $senderLinked, true)) {
                    continue;
                }
                if ($this->isMember($roomId, $canonical, $this->hasAdminInLinkedIds([$canonical]))) {
                    $validMentions[$canonical] = $canonical;
                }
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
            'card_json'         => $parsedCard ? json_encode($parsedCard, JSON_UNESCAPED_UNICODE) : null,
            'poll_json'         => $parsedPoll ? json_encode($parsedPoll, JSON_UNESCAPED_UNICODE) : null,
            'reply_to_id'       => $replyToId,
            'thread_root_id'    => $threadRootId,
            'forwarded_from_id' => $forwardedFromId,
            'mention_ids'       => !empty($mentionList) ? json_encode($mentionList) : null,
            'require_ack'       => $requireAck,
            'is_system'         => 0,
            'created_at'        => $now,
            'updated_at'        => $now,
        ];

        $this->db->insert('internal_chat_messages', $insert);
        $msgId = (int) $this->db->insert_id();

        if ($threadRootId !== null) {
            $this->db->where('id', $threadRootId)->update('internal_chat_messages', ['updated_at' => $now]);
        }

        if ($text !== '') {
            $previewText = ($threadRootId !== null ? '[Thread] ' : '') . $text;
        } elseif ($parsedPoll) {
            $previewText = ($parsedPoll['kind'] === 'checklist')
                ? ('[Checklist] ' . $parsedPoll['title'])
                : ('[Polling] ' . $parsedPoll['question']);
        } elseif ($parsedCard) {
            $previewText = '[' . strtoupper($parsedCard['type']) . '] ' . $parsedCard['title'];
        } elseif ($imagePath !== '') {
            $previewText = $this->isPdfAttachmentPath($imagePath)
                ? ('[PDF] ' . $this->extractAttachmentDisplayName($imagePath, $msgId))
                : '[Foto (bertahan 30 hari)]';
        } else {
            $previewText = '[GDrive] ' . ($gdriveTitle !== '' ? $gdriveTitle : 'Lampiran Google Drive');
        }
        $preview = mb_substr($senderName . ': ' . preg_replace('/\s+/', ' ', $previewText), 0, 250);

        $this->db->where('id', $roomId)->update('internal_chat_rooms', [
            'last_message_at'      => $now,
            'last_message_preview' => $preview,
            'updated_at'           => $now,
        ]);

        if ($senderId > 0) {
            $this->markAsRead($roomId, $senderId, $msgId);
        }

        $waJob = null;
        if ($senderId > 0 && !empty($mentionList)) {
            if ($deferWa) {
                $waJob = [
                    'room_id'        => $roomId,
                    'mention_ids'    => $mentionList,
                    'sender_name'    => $senderName,
                    'snippet'        => $previewText,
                    'msg_id'         => $msgId,
                    'is_mention_all' => $isMentionAll,
                ];
            } else {
                $this->sendMentionWaNotifications($roomId, $mentionList, $senderName, $previewText, $msgId, $isMentionAll);
            }
        }

        $rows = $this->getMessages($roomId, $msgId - 1, 1, $senderId);
        return [
            'message' => !empty($rows) ? $rows[0] : null,
            'wa_job'  => $waJob,
        ];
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

    /**
     * Pure helper: gabungkan mention_ids lama dengan mention baru saat edit pesan
     * dan pisahkan mana saja yang baru ditambahkan agar notifikasi WA tidak dobel.
     */
    public function mergeEditedMentionIds($existingMentionJson, $incomingMentionIds)
    {
        $existing = [];
        if (!empty($existingMentionJson)) {
            $decoded = is_array($existingMentionJson) ? $existingMentionJson : @json_decode((string) $existingMentionJson, true);
            if (is_array($decoded)) {
                foreach ($decoded as $id) {
                    $id = (int) $id;
                    if ($id > 0) {
                        $existing[$id] = $id;
                    }
                }
            }
        }

        $merged = $existing;
        $added = [];
        foreach ((array) $incomingMentionIds as $id) {
            $id = (int) $id;
            if ($id <= 0) {
                continue;
            }
            $merged[$id] = $id;
            if (!isset($existing[$id])) {
                $added[$id] = $id;
            }
        }

        return [
            'merged' => array_values($merged),
            'added'  => array_values($added),
        ];
    }

    public function editMessage($msgId, $actorId, $actorName, $newText, $mentionOpts = [], $deferWa = false)
    {
        $msg = $this->getMessageById($msgId);
        $actorLinked = $this->getLinkedUserIds($actorId);
        $check = $this->canModifyMessage($msg, $actorLinked);
        if (!$check['ok']) {
            return ['error' => $check['error']];
        }

        $text = trim((string) $newText);
        if ($text === '' && empty($msg->gdrive_url) && empty($msg->image_path) && empty($msg->card_json) && empty($msg->poll_json)) {
            return ['error' => 'Isi pesan tidak boleh kosong.'];
        }

        $roomId = (int) $msg->room_id;
        $rawMentions = is_array($mentionOpts) ? ($mentionOpts['mention_ids'] ?? []) : [];
        if (!is_array($rawMentions)) {
            $rawMentions = array_filter(explode(',', (string) $rawMentions));
        }
        $isMentionAll = (!empty($mentionOpts['mention_all']) || $this->hasMentionAll($text));

        $incomingValid = [];
        if ($isMentionAll) {
            foreach ($this->getRoomMembers($roomId) as $rmem) {
                $cid = (int) ($rmem->pengguna_id ?? 0);
                if ($cid <= 0) continue;
                $mLinked = !empty($rmem->linked_ids) ? array_map('intval', (array) $rmem->linked_ids) : [$cid];
                if (count(array_intersect($mLinked, $actorLinked)) > 0) {
                    continue;
                }
                $incomingValid[$cid] = $cid;
            }
        }
        foreach ($rawMentions as $mid) {
            $mid = (int) $mid;
            if ($mid <= 0) {
                continue;
            }
            $canonical = $this->getCanonicalUserId($mid);
            if (in_array($canonical, $actorLinked, true)) {
                continue;
            }
            if ($this->isMember($roomId, $canonical, $this->hasAdminInLinkedIds([$canonical]))) {
                $incomingValid[$canonical] = $canonical;
            }
        }

        $mentionDiff = $this->mergeEditedMentionIds($msg->mention_ids ?? '', array_values($incomingValid));

        $now = date('Y-m-d H:i:s');
        $update = [
            'message'    => $text !== '' ? $text : null,
            'edited_at'  => $now,
            'updated_at' => $now,
        ];
        if (!empty($mentionDiff['added'])) {
            $update['mention_ids'] = json_encode($mentionDiff['merged']);
        }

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
        $latest = $this->db->select('id')->from('internal_chat_messages')->where('room_id', $roomId)->order_by('id', 'DESC')->limit(1)->get()->row();
        if ($latest && (int) $latest->id === (int) $msg->id) {
            $previewText = $text !== '' ? $text : '[Lampiran]';
            $this->db->where('id', $roomId)->update('internal_chat_rooms', [
                'last_message_preview' => mb_substr($actorName . ': ' . preg_replace('/\s+/', ' ', $previewText), 0, 250),
                'updated_at'           => $now,
            ]);
        }

        $waJob = null;
        if (!empty($mentionDiff['added'])) {
            $snippet = $text !== '' ? $text : '[Lampiran]';
            if ($deferWa) {
                $waJob = [
                    'room_id'        => $roomId,
                    'mention_ids'    => $mentionDiff['added'],
                    'sender_name'    => $actorName,
                    'snippet'        => $snippet,
                    'msg_id'         => (int) $msg->id,
                    'is_mention_all' => $isMentionAll,
                ];
            } else {
                $this->sendMentionWaNotifications($roomId, $mentionDiff['added'], $actorName, $snippet, (int) $msg->id, $isMentionAll);
            }
        }

        $rows = $this->getMessages($roomId, (int) $msg->id - 1, 1, $actorId);
        return [
            'message' => !empty($rows) ? $rows[0] : null,
            'wa_job'  => $waJob,
        ];
    }

    /**
     * Pure helper: cek apakah akun termasuk Dimas Chandra Winata atau Administrator (boleh hapus pesan tanpa jejak).
     */
    public function canPurgeMessagesRow($userRow, $isAdmin = false)
    {
        if ($isAdmin) {
            return true;
        }
        if (is_array($userRow)) {
            $userRow = (object) $userRow;
        }
        if (!is_object($userRow)) {
            return false;
        }
        $uid = (int) ($userRow->pengguna_id ?? 0);
        if ($uid === 1) {
            return true;
        }
        if (strcasecmp(trim((string) ($userRow->level ?? '')), 'Administrator') === 0) {
            return true;
        }
        $normNama = strtolower(preg_replace('/\s+/', '', (string) ($userRow->nama ?? '')));
        return $normNama !== '' && strpos($normNama, 'dimaschandra') !== false;
    }

    /**
     * Cek apakah user (atau salah satu akun tertautnya) adalah Dimas Chandra Winata / Administrator.
     */
    public function canUserPurgeMessages($penggunaId, $isAdmin = false)
    {
        if ($isAdmin) {
            return true;
        }
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return false;
        }
        if (in_array(1, $linkedIds, true)) {
            return true;
        }
        $rows = $this->db
            ->select('pengguna_id, nama, level')
            ->from('pengguna')
            ->where_in('pengguna_id', $linkedIds)
            ->get()
            ->result();
        foreach ((array) $rows as $r) {
            if ($this->canPurgeMessagesRow($r, false)) {
                return true;
            }
        }
        return false;
    }

    private function _purgedFilePath($roomId)
    {
        $roomId = (int) $roomId;
        if ($roomId <= 0 || !defined('FCPATH')) {
            return '';
        }
        return FCPATH . 'uploads/internal_chat/.typing/purged_' . $roomId . '.json';
    }

    private function _recordPurgedMessageIds($roomId, $ids)
    {
        $path = $this->_purgedFilePath($roomId);
        if ($path === '' || empty($ids)) {
            return;
        }
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!is_dir($dir)) {
            return;
        }
        $now = time();
        $fp = @fopen($path, 'c+');
        if (!$fp) {
            return;
        }
        if (@flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $decoded = ($raw !== false && $raw !== '') ? json_decode($raw, true) : [];
            $active = [];
            if (is_array($decoded)) {
                foreach ($decoded as $mid => $exp) {
                    if ((int) $exp > $now) {
                        $active[(string) (int) $mid] = (int) $exp;
                    }
                }
            }
            foreach ((array) $ids as $id) {
                $id = (int) $id;
                if ($id > 0) {
                    $active[(string) $id] = $now + 120; // simpan 2 menit agar semua tab aktif ikut hapus live
                }
            }
            @rewind($fp);
            @ftruncate($fp, 0);
            @fwrite($fp, json_encode($active));
            @fflush($fp);
            @flock($fp, LOCK_UN);
        }
        @fclose($fp);
    }

    public function getRecentPurgedMessageIds($roomId)
    {
        $path = $this->_purgedFilePath($roomId);
        if ($path === '' || !is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $now = time();
        $ids = [];
        foreach ($decoded as $mid => $exp) {
            if ((int) $exp > $now && (int) $mid > 0) {
                $ids[] = (int) $mid;
            }
        }
        if (empty($ids)) {
            $mtime = (int) @filemtime($path);
            if ($mtime > 0 && ($now - $mtime) >= 120) {
                @unlink($path);
            }
        }
        return $ids;
    }

    /**
     * Hapus pesan permanen TANPA JEJAK (khusus Dimas Chandra Winata & Administrator):
     * - Menghapus baris pesan (beserta balasan thread, reaksi, vote, bintang, pengingat, & file lampiran)
     * - Tidak meninggalkan label "Pesan telah dihapus"
     * - Mengembalikan preview room ke pesan terakhir yang masih ada
     */
    public function purgeMessage($msgId, $actorId, $isAdmin = false)
    {
        if (!$this->canUserPurgeMessages($actorId, $isAdmin)) {
            return ['error' => 'Hanya Dimas Chandra Winata dan Administrator yang dapat menghapus pesan tanpa jejak.'];
        }
        $msgId = (int) $msgId;
        $msg = $this->getMessageById($msgId);
        if (!$msg) {
            return ['error' => 'Pesan tidak ditemukan.'];
        }
        $roomId = (int) $msg->room_id;

        // Kumpulkan ID pesan target + seluruh balasan thread di bawahnya (bila ada)
        $allIds = [$msgId];
        $imagePaths = [];
        if (!empty($msg->image_path)) {
            $imagePaths[] = $msg->image_path;
        }
        $threadChildren = $this->db
            ->select('id, image_path')
            ->from('internal_chat_messages')
            ->where('thread_root_id', $msgId)
            ->get()
            ->result();
        foreach ((array) $threadChildren as $tc) {
            $allIds[] = (int) $tc->id;
            if (!empty($tc->image_path)) {
                $imagePaths[] = $tc->image_path;
            }
        }

        // Hapus file fisik lampiran (foto / PDF)
        foreach ($imagePaths as $ip) {
            $this->deletePhysicalImage($ip);
        }

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        // Bersihkan seluruh tabel turunan
        @$this->db->where_in('message_id', $allIds)->delete('internal_chat_reactions');
        @$this->db->where_in('message_id', $allIds)->delete('internal_chat_poll_votes');
        @$this->db->where_in('message_id', $allIds)->delete('internal_chat_acknowledges');
        @$this->db->where_in('message_id', $allIds)->delete('internal_chat_reminders');
        @$this->db->where_in('message_id', $allIds)->delete('internal_chat_stars');

        // Lepas referensi quote dari pesan lain yang pernah membalas pesan ini agar tidak ada jejak "Pesan telah dihapus"
        @$this->db->where_in('reply_to_id', $allIds)->update('internal_chat_messages', ['reply_to_id' => null]);

        // Hapus permanen dari tabel pesan
        @$this->db->where_in('id', $allIds)->delete('internal_chat_messages');

        // Hitung ulang preview & waktu pesan terakhir room dari pesan tersisa
        $prev = @$this->db
            ->select("m.id, m.sender_id, m.message, m.gdrive_title, m.image_path, m.card_json, m.poll_json, m.is_system, m.is_deleted, m.created_at, COALESCE(p.nama, CASE WHEN m.sender_id = 0 THEN 'Sistem Office' ELSE NULL END) AS sender_name", FALSE)
            ->from('internal_chat_messages m')
            ->join('pengguna p', 'p.pengguna_id = m.sender_id', 'left')
            ->where('m.room_id', $roomId)
            ->where('m.thread_root_id IS NULL', null, FALSE)
            ->order_by('m.id', 'DESC')
            ->limit(1)
            ->get()
            ->row();

        if ($prev) {
            if ((int) ($prev->is_deleted ?? 0) === 1) {
                $preview = 'Pesan telah dihapus';
            } elseif ((int) ($prev->is_system ?? 0) === 1) {
                $preview = $this->_cut(preg_replace('/\s+/', ' ', (string) ($prev->message ?? '')), 250);
            } else {
                $pSender = $this->formatChatDisplayName($prev->sender_id ?? 0, $prev->sender_name ?: 'Pengguna');
                $pBody = trim((string) ($prev->message ?? ''));
                if ($pBody === '') {
                    if (!empty($prev->poll_json)) {
                        $pl = @json_decode($prev->poll_json, true);
                        $pBody = ($pl['kind'] ?? '') === 'checklist'
                            ? ('[Checklist] ' . ($pl['title'] ?? ''))
                            : ('[Polling] ' . ($pl['question'] ?? ''));
                    } elseif (!empty($prev->card_json)) {
                        $c = @json_decode($prev->card_json, true);
                        $pBody = '[' . strtoupper($c['type'] ?? 'Card') . '] ' . ($c['title'] ?? '');
                    } elseif (!empty($prev->image_path)) {
                        $pBody = $this->isPdfAttachmentPath($prev->image_path)
                            ? ('[PDF] ' . $this->extractAttachmentDisplayName($prev->image_path, (int) $prev->id))
                            : '[Foto]';
                    } elseif (!empty($prev->gdrive_title)) {
                        $pBody = '[GDrive] ' . $prev->gdrive_title;
                    } else {
                        $pBody = '[Lampiran]';
                    }
                }
                $preview = $this->_cut($pSender . ': ' . preg_replace('/\s+/', ' ', $pBody), 250);
            }
            @$this->db->where('id', $roomId)->update('internal_chat_rooms', [
                'last_message_at'      => $prev->created_at,
                'last_message_preview' => $preview,
                'updated_at'           => date('Y-m-d H:i:s'),
            ]);
        } else {
            @$this->db->where('id', $roomId)->update('internal_chat_rooms', [
                'last_message_preview' => 'Belum ada pesan',
                'updated_at'           => date('Y-m-d H:i:s'),
            ]);
        }

        $this->db->db_debug = $origDebug;

        // Catat sementara agar user lain yang sedang membuka room langsung menghapus bubble ini secara live
        $this->_recordPurgedMessageIds($roomId, $allIds);

        return [
            'purged_id'  => $msgId,
            'purged_ids' => $allIds,
            'room_id'    => $roomId,
        ];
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
            'card_json'        => null,
            'poll_json'        => null,
            'is_pinned'        => 0,
            'pinned_by'        => null,
            'pinned_at'        => null,
            'is_deleted'       => 1,
            'deleted_at'       => $now,
            'updated_at'       => $now,
        ]);

        $latest = $this->db->select('id')->from('internal_chat_messages')->where('room_id', (int) $msg->room_id)->order_by('id', 'DESC')->limit(1)->get()->row();
        if ($latest && (int) $latest->id === (int) $msg->id) {
            $this->db->where('id', (int) $msg->room_id)->update('internal_chat_rooms', [
                'last_message_preview' => 'Pesan telah dihapus',
                'updated_at'           => $now,
            ]);
        }

        $rows = $this->getMessages((int) $msg->room_id, (int) $msg->id - 1, 1, $actorId);
        return ['message' => !empty($rows) ? $rows[0] : null];
    }

    /**
     * Pure helper: cek apakah foto sementara sudah melewati batas masa simpan (30 hari).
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

    public function isPdfAttachmentPath($relativePath)
    {
        $ext = strtolower((string) pathinfo((string) $relativePath, PATHINFO_EXTENSION));
        return $ext === 'pdf';
    }

    /**
     * Pure helper: bersihkan nama file PDF asli agar aman di disk & header Content-Disposition.
     */
    public function sanitizePdfDisplayName($originalName, $fallback = 'dokumen.pdf')
    {
        $base = basename(str_replace('\\', '/', trim((string) $originalName)));
        $base = preg_replace('/\.pdf$/i', '', $base);
        $clean = preg_replace('/[^A-Za-z0-9._-]+/', '_', $base);
        $clean = preg_replace('/_+/', '_', (string) $clean);
        $clean = trim((string) $clean, '._-');
        if ($clean === '') {
            $clean = preg_replace('/\.pdf$/i', '', basename((string) $fallback)) ?: 'dokumen';
        }
        $clean = $this->_cut($clean, 80);
        $clean = rtrim($clean, '._-');
        if ($clean === '') {
            $clean = 'dokumen';
        }
        return $clean . '.pdf';
    }

    /**
     * Pure helper: ekstrak nama file yang ramah dibaca dari path lampiran (foto/PDF).
     */
    public function extractAttachmentDisplayName($relativePath, $msgId = 0)
    {
        $base = basename(str_replace('\\', '/', (string) $relativePath));
        $ext = strtolower((string) pathinfo($base, PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            if (preg_match('/^ic_\d{8}_\d{6}_[a-f0-9]+__(.+)\.pdf$/i', $base, $m)) {
                return $this->sanitizePdfDisplayName($m[1] . '.pdf', 'chat_dokumen_' . (int) $msgId . '.pdf');
            }
            return 'chat_dokumen_' . ((int) $msgId > 0 ? (int) $msgId : 'file') . '.pdf';
        }
        $safeExt = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'jpg';
        return 'chat_foto_' . ((int) $msgId > 0 ? (int) $msgId : 'file') . '.' . $safeExt;
    }

    /**
     * Pure helper: adaptasi pesan PDF untuk browser lama (belum refresh / ui_v < 2).
     * Browser lama mencoba memuat image_path sebagai <img> sehingga .pdf gagal & muncul "Foto telah dihapus otomatis".
     * Untuk browser lama, kirim sebagai Smart Card yang bisa langsung diklik buka/download tanpa perlu refresh.
     */
    public function adaptMessageForLegacyClient($msg, $nowTs = null)
    {
        if (!is_object($msg) || empty($msg->image_path) || !$this->isPdfAttachmentPath($msg->image_path)) {
            return $msg;
        }
        $m = clone $msg;
        $now = ($nowTs !== null) ? (int) $nowTs : time();
        $isExp = $this->isImageExpired($m->image_expires_at ?? null, $now);
        $pdfName = $this->extractAttachmentDisplayName($m->image_path, (int) ($m->id ?? 0));

        $remainLabel = 'Bertahan 30 hari';
        if (!empty($m->image_expires_at)) {
            $expTs = strtotime((string) $m->image_expires_at);
            if ($expTs !== false && $expTs > $now) {
                $diff = $expTs - $now;
                $remainLabel = ($diff >= 86400)
                    ? ('Sisa ' . (int) ceil($diff / 86400) . ' hari')
                    : ('Sisa ' . max(1, (int) ceil($diff / 3600)) . ' jam');
            }
        }

        // Kosongkan image_path/image_expires_at khusus response klien lama agar tidak dirender ke <img>
        $m->image_path = null;
        $m->image_expires_at = null;
        if (!$isExp && empty($m->card)) {
            $m->card = [
                'type'     => 'Dokumen PDF',
                'title'    => $pdfName,
                'subtitle' => 'Dokumen PDF (hapus otomatis > 30 hari) — klik tombol di bawah untuk membuka',
                'status'   => $remainLabel,
                'badge'    => 'info',
                'url'      => 'internal_chat/download_image/' . (int) ($m->id ?? 0) . '?inline=1',
            ];
        } elseif ($isExp && trim((string) ($m->message ?? '')) === '') {
            $m->message = '[Dokumen PDF telah dihapus otomatis (> 30 hari)]';
        }
        return $m;
    }

    public function adaptMessagesForUiVersion($rows, $uiVersion = 0)
    {
        if ((int) $uiVersion >= 2 || empty($rows)) {
            return $rows;
        }
        $now = time();
        $out = [];
        foreach ($rows as $r) {
            $out[] = $this->adaptMessageForLegacyClient($r, $now);
        }
        return $out;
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
     * Hapus otomatis foto chat yang sudah melewati batas masa simpan (30 hari) dari disk & bersihkan image_path di DB.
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

    public function updateRoomAvatar($roomId, $avatarPath, $actorId, $actorName)
    {
        $roomId = (int) $roomId;
        $room = $this->getRoomById($roomId);
        if (!$room) {
            return ['error' => 'Room tidak ditemukan.'];
        }
        $cleanPath = trim((string) $avatarPath);
        if ($cleanPath !== '' && strpos($cleanPath, 'uploads/internal_chat/') !== 0) {
            return ['error' => 'Path foto profil grup tidak valid.'];
        }
        if (!empty($room->avatar_path) && $room->avatar_path !== $cleanPath) {
            $this->deletePhysicalImage($room->avatar_path);
        }
        $this->db->where('id', $roomId)->update('internal_chat_rooms', [
            'avatar_path' => $cleanPath !== '' ? $cleanPath : null,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        $sysText = $cleanPath !== ''
            ? ($actorName . ' memperbarui foto profil grup.')
            : ($actorName . ' menghapus foto profil grup.');
        $this->insertSystemMessage($roomId, $actorId, $sysText);
        return ['room' => $this->getRoomById($roomId)];
    }

    /**
     * Pure helper: cek apakah target mention sudah melewati masa jeda anti-spam WA di room yang sama.
     */
    public function isMentionWaCooldownElapsed($lastSentTs, $nowTs = null, $cooldownSec = 90)
    {
        $last = (int) $lastSentTs;
        if ($last <= 0) {
            return true;
        }
        $now = ($nowTs !== null) ? (int) $nowTs : time();
        return ($now - $last) >= max(0, (int) $cooldownSec);
    }

    /**
     * Kirim notifikasi WhatsApp pribadi ke setiap anggota yang di-@mention via antrian sequential (tbl_wa_queue).
     * - Selalu masuk antrian berurutan (min_start_ts > now) dengan jeda 15-25 detik agar tidak spam & tidak memblokir chat.
     * - Menerapkan cooldown anti-spam 90 detik per (room, penerima) bila di-tag berulang kali berturut-turut.
     * - Memilih nomor WA dari akun pribadi (canonical) terlebih dahulu, fallback ke akun jabatan tertaut.
     */
    public function sendMentionWaNotifications($roomId, $canonicalUserIds, $senderName, $snippet, $msgId = 0, $isMentionAll = false)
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
        if (count($canonicalUserIds) > 10 && function_exists('set_time_limit')) {
            @set_time_limit(60);
        }
        $roomKind = ($room->room_type === 'division') ? 'Grup Divisi' : 'Project/Case Room';
        $shortMsg = $this->_cut(trim(preg_replace('/\s+/', ' ', (string) $snippet)), 220);
        $deepLink = $this->buildMentionDeepLink($roomId, $msgId);
        $tagPhrase = $isMentionAll ? 'ditandai (@semua)' : 'ditandai (@tag)';

        $lockDir = function_exists('getWaQueueLockDir')
            ? getWaQueueLockDir()
            : (sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vym_wa_locks');
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0777, true);
        }
        $nowTs = time();
        $queueStartTs = $nowTs + 3; // Paksa masuk tbl_wa_queue agar 1-per-1 dan tidak langsung blokir

        foreach ($canonicalUserIds as $canonicalId) {
            $canonicalId = (int) $canonicalId;
            if ($canonicalId <= 0) {
                continue;
            }

            // Anti-spam cooldown: maksimal 1 notifikasi WA per 90 detik untuk penerima & room yang sama
            $cdFile = $lockDir . DIRECTORY_SEPARATOR . 'icw_mention_cd_' . (int) $roomId . '_' . $canonicalId . '.lock';
            $lastSent = is_file($cdFile) ? (int) @filemtime($cdFile) : 0;
            if (!$this->isMentionWaCooldownElapsed($lastSent, $nowTs, 90)) {
                continue;
            }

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
                @file_put_contents($cdFile, (string) $nowTs);
                $pesan = "*Notifikasi Mention Internal Chat*"
                    . "%0A%0AHalo *" . urlencode($targetName ?: 'Rekan') . "*,"
                    . "%0AAnda " . urlencode($tagPhrase) . " oleh *" . urlencode($senderName) . "*"
                    . "%0Adi " . urlencode($roomKind) . " *" . urlencode($room->title) . "*:"
                    . "%0A%0A_" . urlencode($shortMsg) . "_"
                    . "%0A%0ABuka langsung percakapan:%0A" . urlencode($deepLink);

                @sendWa([
                    'devId'        => hostWa('2'),
                    'penerima'     => $phone,
                    'pesan'        => $pesan,
                    'delay'        => 15,
                    'min_start_ts' => $queueStartTs,
                    'skip_inbox'   => true,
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
        } elseif ($refType === 'tracking_perizinan') {
            $this->db
                ->select('t.id, t.kode_tracking, t.nama_produk, t.status, t.created_by, i.nama AS nama_instansi, j.nama AS nama_jenis')
                ->from('tp_tracking t')
                ->join('tp_instansi i', 'i.id = t.id_instansi', 'left')
                ->join('tp_jenis_perizinan j', 'j.id = t.id_jenis', 'left')
                ->where('t.is_deleted', 0);
            if ($q !== '') {
                $this->db->group_start()
                    ->like('t.kode_tracking', $q)
                    ->or_like('t.nama_produk', $q)
                    ->or_like('i.nama', $q)
                    ->or_like('j.nama', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('t.id', 'DESC')->limit(25)->get()->result();
            foreach ((array) $rows as $r) {
                $inst = trim((string) ($r->nama_instansi ?? ''));
                $label = trim($r->kode_tracking . ' - ' . $r->nama_produk . ($inst !== '' ? ' (' . $inst . ')' : ''));
                $url = function_exists('encrypt') ? ('tracking_perizinan/detail/' . encrypt($r->id)) : 'tracking_perizinan';
                $members = array_values(array_unique(array_filter([
                    $this->getCanonicalUserId((int) ($r->created_by ?? 0)),
                ])));
                $items[] = [
                    'id'                => (string) $r->id,
                    'label'             => $label,
                    'suggested_title'   => 'Izin: ' . trim((string) $r->nama_produk),
                    'ref_url'           => $url,
                    'suggested_members' => $members,
                ];
            }
        } elseif ($refType === 'request_fitur_it') {
            if ($this->db->table_exists('request_fitur_it')) {
                $selCols = 'id, kode_request, nama_fitur, status, created_by';
                if ($this->db->field_exists('pihak_terkait_ids', 'request_fitur_it')) {
                    $selCols .= ', pihak_terkait_ids';
                }
                $this->db
                    ->select($selCols)
                    ->from('request_fitur_it')
                    ->where('is_deleted', 0);
                if ($q !== '') {
                    $this->db->group_start()
                        ->like('kode_request', $q)
                        ->or_like('nama_fitur', $q)
                        ->or_like('tujuan', $q)
                        ->group_end();
                }
                $rows = @$this->db->order_by('id', 'DESC')->limit(25)->get()->result();
                foreach ((array) $rows as $r) {
                    $label = trim($r->kode_request . ' - ' . $r->nama_fitur);
                    $rawMembers = [$this->getCanonicalUserId((int) ($r->created_by ?? 0))];
                    if (!empty($r->pihak_terkait_ids)) {
                        foreach (explode(',', (string) $r->pihak_terkait_ids) as $pid) {
                            $pid = (int) trim($pid);
                            if ($pid > 0) {
                                $rawMembers[] = $this->getCanonicalUserId($pid);
                            }
                        }
                    }
                    $members = array_values(array_unique(array_filter($rawMembers)));
                    $items[] = [
                        'id'                => (string) $r->id,
                        'label'             => $label,
                        'suggested_title'   => 'Fitur IT: ' . trim((string) $r->nama_fitur),
                        'ref_url'           => 'request_fitur_it?open=' . (int) $r->id,
                        'suggested_members' => $members,
                    ];
                }
            }
        }

        $this->db->db_debug = $origDebug;
        return $items;
    }

    /**
     * Toggle reaksi emoji cepat pada pesan dan update updated_at agar live sync ke semua anggota.
     */
    public function toggleReaction($msgId, $actorId, $emoji, $isAdmin = false)
    {
        $emoji = trim((string) $emoji);
        if (!in_array($emoji, $this->getAllowedReactions(), true)) {
            return ['error' => 'Emoji reaksi tidak didukung.'];
        }
        $msg = $this->getMessageById($msgId);
        if (!$msg || (int) ($msg->is_deleted ?? 0) === 1 || (int) ($msg->is_system ?? 0) === 1) {
            return ['error' => 'Pesan tidak valid untuk diberi reaksi.'];
        }
        if (!$this->isMember((int) $msg->room_id, $actorId, $isAdmin)) {
            return ['error' => 'Anda bukan anggota room ini.'];
        }

        $canonical = $this->getCanonicalUserId($actorId);
        $linkedIds = $this->getLinkedUserIds($actorId);
        $existing = $this->db
            ->where('message_id', (int) $msg->id)
            ->where_in('pengguna_id', $linkedIds)
            ->where('emoji', $emoji)
            ->get('internal_chat_reactions')
            ->row();

        if ($existing) {
            $this->db
                ->where('message_id', (int) $msg->id)
                ->where_in('pengguna_id', $linkedIds)
                ->where('emoji', $emoji)
                ->delete('internal_chat_reactions');
        } else {
            $this->db->query(
                "INSERT IGNORE INTO internal_chat_reactions (message_id, room_id, pengguna_id, emoji, created_at) VALUES (?, ?, ?, ?, ?)",
                [(int) $msg->id, (int) $msg->room_id, $canonical, $emoji, date('Y-m-d H:i:s')]
            );
        }

        $this->db->where('id', (int) $msg->id)->update('internal_chat_messages', [
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $rows = $this->getMessages((int) $msg->room_id, (int) $msg->id - 1, 1, $actorId);
        return ['message' => !empty($rows) ? $rows[0] : null];
    }

    /**
     * Toggle pin pesan penting pada room.
     */
    public function togglePinMessage($msgId, $actorId, $isAdmin = false)
    {
        $msg = $this->getMessageById($msgId);
        if (!$msg || (int) ($msg->is_deleted ?? 0) === 1 || (int) ($msg->is_system ?? 0) === 1) {
            return ['error' => 'Pesan ini tidak dapat disematkan.'];
        }
        if (!$this->isMember((int) $msg->room_id, $actorId, $isAdmin)) {
            return ['error' => 'Anda bukan anggota room ini.'];
        }

        $now = date('Y-m-d H:i:s');
        $nextPin = ((int) ($msg->is_pinned ?? 0) === 1) ? 0 : 1;
        $this->db->where('id', (int) $msg->id)->update('internal_chat_messages', [
            'is_pinned'  => $nextPin,
            'pinned_by'  => $nextPin ? $this->getCanonicalUserId($actorId) : null,
            'pinned_at'  => $nextPin ? $now : null,
            'updated_at' => $now,
        ]);

        $rows = $this->getMessages((int) $msg->room_id, (int) $msg->id - 1, 1, $actorId);
        return [
            'is_pinned'       => $nextPin,
            'message'         => !empty($rows) ? $rows[0] : null,
            'pinned_messages' => $this->getRoomPinnedMessages((int) $msg->room_id),
        ];
    }

    /**
     * Voting pada Mini Polling di dalam room.
     */
    public function votePoll($msgId, $actorId, $optionId, $isAdmin = false)
    {
        $msg = $this->getMessageById($msgId);
        if (!$msg || (int) ($msg->is_deleted ?? 0) === 1 || empty($msg->poll_json)) {
            return ['error' => 'Polling tidak ditemukan.'];
        }
        if (!$this->isMember((int) $msg->room_id, $actorId, $isAdmin)) {
            return ['error' => 'Anda bukan anggota room ini.'];
        }

        $poll = @json_decode((string) $msg->poll_json, true);
        if (!is_array($poll) || ($poll['kind'] ?? '') !== 'poll') {
            return ['error' => 'Pesan ini bukan polling.'];
        }
        $optionId = (int) $optionId;
        $validOpt = false;
        foreach ((array) ($poll['options'] ?? []) as $opt) {
            if ((int) ($opt['id'] ?? 0) === $optionId) {
                $validOpt = true;
                break;
            }
        }
        if (!$validOpt) {
            return ['error' => 'Opsi polling tidak valid.'];
        }

        $canonical = $this->getCanonicalUserId($actorId);
        $linkedIds = $this->getLinkedUserIds($actorId);
        $multi = !empty($poll['multi']);

        $existing = $this->db
            ->where('message_id', (int) $msg->id)
            ->where_in('pengguna_id', $linkedIds)
            ->where('option_id', $optionId)
            ->get('internal_chat_poll_votes')
            ->row();

        if ($existing) {
            $this->db
                ->where('message_id', (int) $msg->id)
                ->where_in('pengguna_id', $linkedIds)
                ->where('option_id', $optionId)
                ->delete('internal_chat_poll_votes');
        } else {
            if (!$multi) {
                $this->db
                    ->where('message_id', (int) $msg->id)
                    ->where_in('pengguna_id', $linkedIds)
                    ->delete('internal_chat_poll_votes');
            }
            $this->db->query(
                "INSERT IGNORE INTO internal_chat_poll_votes (message_id, room_id, pengguna_id, option_id, created_at) VALUES (?, ?, ?, ?, ?)",
                [(int) $msg->id, (int) $msg->room_id, $canonical, $optionId, date('Y-m-d H:i:s')]
            );
        }

        $this->db->where('id', (int) $msg->id)->update('internal_chat_messages', [
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $rows = $this->getMessages((int) $msg->room_id, (int) $msg->id - 1, 1, $actorId);
        return ['message' => !empty($rows) ? $rows[0] : null];
    }

    /**
     * Centang / batal centang item pada Checklist di dalam room.
     */
    public function toggleChecklistItem($msgId, $actorId, $actorName, $itemId, $isAdmin = false)
    {
        $msg = $this->getMessageById($msgId);
        if (!$msg || (int) ($msg->is_deleted ?? 0) === 1 || empty($msg->poll_json)) {
            return ['error' => 'Checklist tidak ditemukan.'];
        }
        if (!$this->isMember((int) $msg->room_id, $actorId, $isAdmin)) {
            return ['error' => 'Anda bukan anggota room ini.'];
        }

        $data = @json_decode((string) $msg->poll_json, true);
        if (!is_array($data) || ($data['kind'] ?? '') !== 'checklist') {
            return ['error' => 'Pesan ini bukan checklist.'];
        }

        $itemId = (int) $itemId;
        $found = false;
        $now = date('Y-m-d H:i:s');
        foreach ($data['items'] as &$it) {
            if ((int) ($it['id'] ?? 0) === $itemId) {
                $nextDone = empty($it['done']);
                $it['done'] = $nextDone;
                $it['done_by'] = $nextDone ? $this->getCanonicalUserId($actorId) : null;
                $it['done_by_name'] = $nextDone ? mb_substr((string) $actorName, 0, 100) : null;
                $it['done_at'] = $nextDone ? $now : null;
                $found = true;
                break;
            }
        }
        unset($it);

        if (!$found) {
            return ['error' => 'Item checklist tidak ditemukan.'];
        }

        $this->db->where('id', (int) $msg->id)->update('internal_chat_messages', [
            'poll_json'  => json_encode($data, JSON_UNESCAPED_UNICODE),
            'updated_at' => $now,
        ]);

        $rows = $this->getMessages((int) $msg->room_id, (int) $msg->id - 1, 1, $actorId);
        return ['message' => !empty($rows) ? $rows[0] : null];
    }

    /**
     * Tambah item baru pada Checklist yang sudah ada di room.
     */
    public function addChecklistItem($msgId, $actorId, $text, $isAdmin = false)
    {
        $text = mb_substr(trim((string) $text), 0, 180);
        if ($text === '') {
            return ['error' => 'Teks item checklist wajib diisi.'];
        }
        $msg = $this->getMessageById($msgId);
        if (!$msg || (int) ($msg->is_deleted ?? 0) === 1 || empty($msg->poll_json)) {
            return ['error' => 'Checklist tidak ditemukan.'];
        }
        if (!$this->isMember((int) $msg->room_id, $actorId, $isAdmin)) {
            return ['error' => 'Anda bukan anggota room ini.'];
        }

        $data = @json_decode((string) $msg->poll_json, true);
        if (!is_array($data) || ($data['kind'] ?? '') !== 'checklist') {
            return ['error' => 'Pesan ini bukan checklist.'];
        }
        if (count($data['items'] ?? []) >= 30) {
            return ['error' => 'Maksimal 30 item per checklist.'];
        }

        $maxId = 0;
        foreach ((array) ($data['items'] ?? []) as $it) {
            if ((int) ($it['id'] ?? 0) > $maxId) {
                $maxId = (int) $it['id'];
            }
        }
        $data['items'][] = [
            'id'           => $maxId + 1,
            'text'         => $text,
            'done'         => false,
            'done_by'      => null,
            'done_by_name' => null,
            'done_at'      => null,
        ];

        $this->db->where('id', (int) $msg->id)->update('internal_chat_messages', [
            'poll_json'  => json_encode($data, JSON_UNESCAPED_UNICODE),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $rows = $this->getMessages((int) $msg->room_id, (int) $msg->id - 1, 1, $actorId);
        return ['message' => !empty($rows) ? $rows[0] : null];
    }

    /**
     * Pure helper: validasi tanggal pencarian format YYYY-MM-DD (mengembalikan '' jika tidak valid).
     */
    public function parseSearchDate($dateStr)
    {
        $dateStr = trim((string) $dateStr);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateStr, $m)) {
            return '';
        }
        $y = (int) $m[1];
        $mo = (int) $m[2];
        $d = (int) $m[3];
        if ($y < 2000 || $y > 2100 || !checkdate($mo, $d, $y)) {
            return '';
        }
        return sprintf('%04d-%02d-%02d', $y, $mo, $d);
    }

    /**
     * Pure helper: validasi bulan kalender format YYYY-MM (mengembalikan '' jika tidak valid).
     */
    public function parseSearchMonth($monthStr)
    {
        $monthStr = trim((string) $monthStr);
        if (!preg_match('/^(\d{4})-(\d{2})$/', $monthStr, $m)) {
            return '';
        }
        $y = (int) $m[1];
        $mo = (int) $m[2];
        if ($y < 2000 || $y > 2100 || $mo < 1 || $mo > 12) {
            return '';
        }
        return sprintf('%04d-%02d', $y, $mo);
    }

    /**
     * Daftar tanggal (1..31) dalam 1 bulan tertentu yang memiliki pesan di room ini (untuk titik penanda kalender).
     */
    public function getRoomMessageDaysInMonth($roomId, $monthStr)
    {
        $roomId = (int) $roomId;
        $validMonth = $this->parseSearchMonth($monthStr);
        if ($roomId <= 0 || $validMonth === '') {
            return [];
        }
        $start = $validMonth . '-01 00:00:00';
        $end = date('Y-m-01 00:00:00', strtotime($start . ' +1 month'));

        $rows = $this->db->query(
            "SELECT DISTINCT DAY(created_at) AS day_num
             FROM internal_chat_messages
             WHERE room_id = ?
               AND is_deleted = 0
               AND is_system = 0
               AND created_at >= ?
               AND created_at < ?
             ORDER BY day_num ASC",
            [$roomId, $start, $end]
        )->result();

        $days = [];
        foreach ((array) $rows as $r) {
            $d = (int) ($r->day_num ?? 0);
            if ($d >= 1 && $d <= 31) {
                $days[] = $d;
            }
        }
        return $days;
    }

    /**
     * Pure helper: memecah query pencarian menjadi kata-kata unik (maks. 6 kata) agar pencarian
     * seperti "kas bank" cocok dengan "kas / bank" atau "bank ... kas" seperti di WhatsApp.
     */
    public function extractSearchTerms($q, $maxTerms = 6)
    {
        $q = trim((string) $q);
        if ($q === '') {
            return [];
        }
        $parts = preg_split('/\s+/', $q);
        $terms = [];
        $seen = [];
        foreach ((array) $parts as $p) {
            $p = trim((string) $p);
            if ($p === '') {
                continue;
            }
            $key = strtolower($p);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $terms[] = $p;
            if (count($terms) >= max(1, (int) $maxTerms)) {
                break;
            }
        }
        return $terms;
    }

    /**
     * Pencarian isi pesan di dalam satu room (In-Room Search) atau lintas semua room user (Global Search).
     * Mendukung pencarian multi-kata (semua kata harus ada di dalam pesan, tidak harus berurutan persis),
     * filter tanggal (YYYY-MM-DD), atau kombinasi keduanya.
     */
    public function searchMessages($penggunaId, $q, $roomId = 0, $limit = 40, $isAdmin = false, $date = '')
    {
        $q = trim((string) $q);
        $validDate = $this->parseSearchDate($date);
        $terms = ($this->_len($q) >= 2) ? $this->extractSearchTerms($q, 6) : [];
        $hasKeyword = !empty($terms);
        if (!$hasKeyword && $validDate === '') {
            return [];
        }
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (!$isAdmin && empty($linkedIds)) {
            return [];
        }

        $roomId = (int) $roomId;
        $limit = max(1, min(60, (int) $limit));

        $params = [];
        $memberJoinSql = '';
        if (!$isAdmin) {
            $ph = implode(',', array_fill(0, count($linkedIds), '?'));
            $params = $linkedIds;
            $memberJoinSql = "INNER JOIN (
                    SELECT DISTINCT room_id
                    FROM internal_chat_members
                    WHERE pengguna_id IN ({$ph})
                ) mem ON mem.room_id = m.room_id";
        }
        $roomSql = '';
        if ($roomId > 0) {
            $roomSql = 'AND m.room_id = ?';
            $params[] = $roomId;
        }
        $dateSql = '';
        if ($validDate !== '') {
            $dayStart = $validDate . ' 00:00:00';
            $dayEnd = date('Y-m-d 00:00:00', strtotime($dayStart . ' +1 day'));
            $dateSql = 'AND m.created_at >= ? AND m.created_at < ?';
            $params[] = $dayStart;
            $params[] = $dayEnd;
        }
        $keywordSql = '';
        if ($hasKeyword) {
            $termClauses = [];
            foreach ($terms as $term) {
                $like = '%' . $term . '%';
                $termClauses[] = "(
                      m.message LIKE ?
                      OR m.gdrive_title LIKE ?
                      OR m.card_json LIKE ?
                      OR m.poll_json LIKE ?
                      OR m.image_path LIKE ?
                  )";
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
            $keywordSql = 'AND ' . implode(' AND ', $termClauses);
        }
        // Saat loncat ke tanggal tertentu tanpa kata kunci, urutkan kronologis (awal hari di paling atas) seperti WhatsApp
        $orderSql = (!$hasKeyword && $validDate !== '') ? 'ORDER BY m.id ASC' : 'ORDER BY m.id DESC';

        $sql = "SELECT
                    m.id,
                    m.room_id,
                    r.title AS room_title,
                    r.room_type,
                    COALESCE(p.nama, CASE WHEN m.sender_id = 0 THEN 'Sistem Office' ELSE NULL END) AS sender_name,
                    m.message,
                    m.gdrive_title,
                    m.image_path,
                    m.card_json,
                    m.poll_json,
                    m.created_at
                FROM internal_chat_messages m
                {$memberJoinSql}
                INNER JOIN internal_chat_rooms r ON r.id = m.room_id AND r.deleted_at IS NULL
                LEFT JOIN pengguna p ON p.pengguna_id = m.sender_id
                WHERE m.is_deleted = 0
                  AND m.is_system = 0
                  {$roomSql}
                  {$dateSql}
                  {$keywordSql}
                {$orderSql}
                LIMIT {$limit}";

        $rows = $this->db->query($sql, $params)->result();
        $out = [];
        foreach ((array) $rows as $r) {
            $snippet = trim((string) ($r->message ?? ''));
            if ($snippet === '' && !empty($r->card_json)) {
                $c = @json_decode($r->card_json, true);
                $snippet = '[' . strtoupper($c['type'] ?? 'Card') . '] ' . ($c['title'] ?? '');
            } elseif ($snippet === '' && !empty($r->poll_json)) {
                $pl = @json_decode($r->poll_json, true);
                $snippet = ($pl['kind'] ?? '') === 'checklist'
                    ? ('[Checklist] ' . ($pl['title'] ?? ''))
                    : ('[Polling] ' . ($pl['question'] ?? ''));
            } elseif ($snippet === '' && !empty($r->image_path)) {
                $snippet = $this->isPdfAttachmentPath($r->image_path)
                    ? ('[PDF] ' . $this->extractAttachmentDisplayName($r->image_path, (int) $r->id))
                    : '[Foto]';
            } elseif ($snippet === '' && !empty($r->gdrive_title)) {
                $snippet = '[GDrive] ' . $r->gdrive_title;
            }
            $out[] = [
                'id'          => (int) $r->id,
                'room_id'     => (int) $r->room_id,
                'room_title'  => (string) $r->room_title,
                'room_type'   => (string) $r->room_type,
                'sender_name' => $this->formatChatDisplayName(0, $r->sender_name ?: 'Pengguna'),
                'snippet'     => mb_substr(preg_replace('/\s+/', ' ', $snippet), 0, 160),
                'created_at'  => $r->created_at,
            ];
        }
        return $out;
    }

    /**
     * Pencarian live data ERP untuk Slash Command Smart Card (/po, /stok, /task, /izin).
     */
    public function searchSlashCommand($cmd, $q = '')
    {
        $cmd = strtolower(trim((string) $cmd));
        $q = trim((string) $q);
        $items = [];
        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        if ($cmd === 'po') {
            $this->db
                ->select("f.id, f.kode_po, f.no_po, f.jenis_po, f.tanggal, f.tgl_pengajuan, f.ttd_gm, f.ttd_1, f.ttd_2, f.ttd_3, f.ttd_4, p.nama AS pengaju, (SELECT ff.supplier FROM purchase_order_detail ff WHERE ff.id_po = f.id LIMIT 1) AS supplier", FALSE)
                ->from('purchase_order f')
                ->join('pengguna p', 'p.pengguna_id = f.id_pengaju', 'left');
            if ($q !== '') {
                $this->db->group_start()
                    ->like('f.kode_po', $q)
                    ->or_like('f.no_po', $q)
                    ->or_like('f.jenis_po', $q)
                    ->or_like('p.nama', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('f.id', 'DESC')->limit(15)->get()->result();
            foreach ((array) $rows as $r) {
                $code = !empty($r->no_po) ? $r->no_po : (!empty($r->kode_po) ? $r->kode_po : ('PO #' . $r->id));
                $status = 'Menunggu GM';
                $badge = 'warning';
                if ((string) $r->ttd_gm === '2' || (string) $r->ttd_1 === '2' || (string) $r->ttd_2 === '2' || (string) $r->ttd_3 === '2' || (string) $r->ttd_4 === '2') {
                    $status = 'Ditolak';
                    $badge = 'danger';
                } elseif ((string) $r->ttd_4 === '1') {
                    $status = 'Approved Lengkap (Dir)';
                    $badge = 'success';
                } elseif ((string) $r->ttd_3 === '1') {
                    $status = 'Menunggu TTD Direktur';
                    $badge = 'info';
                } elseif ((string) $r->ttd_2 === '1') {
                    $status = 'Menunggu Dir Corp';
                    $badge = 'info';
                } elseif ((string) $r->ttd_1 === '1') {
                    $status = 'Menunggu Accounting';
                    $badge = 'info';
                } elseif ((string) $r->ttd_gm === '1') {
                    $status = 'Menunggu PJT/Warehouse';
                    $badge = 'info';
                }
                $meta = [];
                if (!empty($r->supplier)) $meta[] = ['label' => 'Supplier', 'value' => $r->supplier];
                if (!empty($r->pengaju)) $meta[] = ['label' => 'Pengaju', 'value' => $r->pengaju];
                if (!empty($r->jenis_po)) $meta[] = ['label' => 'Jenis', 'value' => $r->jenis_po];
                if (!empty($r->tgl_pengajuan ?: $r->tanggal)) $meta[] = ['label' => 'Tanggal', 'value' => (string) ($r->tgl_pengajuan ?: $r->tanggal)];

                $items[] = [
                    'type'     => 'po',
                    'id'       => (string) $r->id,
                    'code'     => $code,
                    'title'    => 'PO ' . $code . (!empty($r->supplier) ? (' — ' . $r->supplier) : ''),
                    'subtitle' => trim(($r->jenis_po ?: 'Purchase Order') . ($r->pengaju ? ' • ' . $r->pengaju : '')),
                    'status'   => $status,
                    'badge'    => $badge,
                    'meta'     => $meta,
                    'url'      => 'purchase_order/show/detail/purchase_order/' . $r->id,
                ];
            }
        } elseif ($cmd === 'stok') {
            $likeSql = '';
            $params = [];
            if ($q !== '') {
                $likeSql = "WHERE (b.nama_barang LIKE ? OR kb.kode_barang LIKE ?)";
                $params[] = '%' . $q . '%';
                $params[] = '%' . $q . '%';
            }
            $sql = "SELECT
                        b.id_barang,
                        b.nama_barang,
                        kb.kode_barang,
                        s.nama_satuan,
                        COALESCE(SUM(CASE WHEN db.status = 1 AND CAST(db.current_stock AS DECIMAL(12,2)) > 0 THEN CAST(db.current_stock AS DECIMAL(12,2)) ELSE 0 END), 0) AS total_stok,
                        COALESCE(SUM(CASE WHEN db.status = 1 AND pb.id_gudang IN (1,2,3) AND CAST(db.current_stock AS DECIMAL(12,2)) > 0 THEN CAST(db.current_stock AS DECIMAL(12,2)) ELSE 0 END), 0) AS stok_jual,
                        COUNT(CASE WHEN db.status = 1 AND CAST(db.current_stock AS DECIMAL(12,2)) > 0 THEN db.id_detail_barang ELSE NULL END) AS batch_count
                    FROM barang b
                    LEFT JOIN kode_barang kb ON kb.id_kode_barang = b.id_kode_barang
                    LEFT JOIN satuan_barang s ON s.id_satuan = b.id_satuan
                    LEFT JOIN detail_barang db ON db.id_barang = b.id_barang
                    LEFT JOIN penerimaan_barang pb ON pb.id_penerimaan_barang = db.id_penerimaan_barang
                    {$likeSql}
                    GROUP BY b.id_barang, b.nama_barang, kb.kode_barang, s.nama_satuan
                    ORDER BY total_stok DESC, b.nama_barang ASC
                    LIMIT 15";
            $rows = @$this->db->query($sql, $params)->result();
            foreach ((array) $rows as $r) {
                $tot = (float) ($r->total_stok ?? 0);
                $jual = (float) ($r->stok_jual ?? 0);
                $sat = trim((string) ($r->nama_satuan ?? 'unit'));
                $totFmt = rtrim(rtrim(number_format($tot, 2, '.', ''), '0'), '.');
                $jualFmt = rtrim(rtrim(number_format($jual, 2, '.', ''), '0'), '.');
                $status = $jual > 0 ? ('Siap Jual: ' . $jualFmt . ' ' . $sat) : ($tot > 0 ? ('Stok Total: ' . $totFmt . ' ' . $sat) : 'Stok Kosong');
                $badge = $jual > 0 ? 'success' : ($tot > 0 ? 'warning' : 'danger');
                $url = function_exists('encrypt') ? ('stock?id_barang=' . urlencode(encrypt($r->id_barang))) : 'barang';
                $items[] = [
                    'type'     => 'stok',
                    'id'       => (string) $r->id_barang,
                    'code'     => !empty($r->kode_barang) ? (string) $r->kode_barang : ('BRG-' . $r->id_barang),
                    'title'    => (string) $r->nama_barang,
                    'subtitle' => 'Total: ' . $totFmt . ' ' . $sat . ' • Siap Jual (Gdg 1-3): ' . $jualFmt . ' ' . $sat,
                    'status'   => $status,
                    'badge'    => $badge,
                    'meta'     => [
                        ['label' => 'Total Stok', 'value' => $totFmt . ' ' . $sat],
                        ['label' => 'Siap Jual', 'value' => $jualFmt . ' ' . $sat],
                        ['label' => 'Batch Aktif', 'value' => (int) ($r->batch_count ?? 0) . ' batch'],
                    ],
                    'url'      => $url,
                ];
            }
        } elseif ($cmd === 'task') {
            $this->db
                ->select('t.id_task, t.kode_task, t.judul, t.nama_proyek, t.prioritas, t.tgl_deadline, t.progres, t.status_task, p.nama AS penerima_nama')
                ->from('task_proyek t')
                ->join('pengguna p', 'p.pengguna_id = t.id_penerima', 'left')
                ->where('t.is_deleted', 0);
            if ($q !== '') {
                $this->db->group_start()
                    ->like('t.kode_task', $q)
                    ->or_like('t.judul', $q)
                    ->or_like('t.nama_proyek', $q)
                    ->or_like('p.nama', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('t.id_task', 'DESC')->limit(15)->get()->result();
            $stMap = [
                0 => ['Baru', 'secondary'],
                1 => ['Dikerjakan', 'info'],
                2 => ['Menunggu Review', 'warning'],
                3 => ['Revisi', 'danger'],
                4 => ['Selesai', 'success'],
                5 => ['Menunggu ACC HRD', 'warning'],
            ];
            foreach ((array) $rows as $r) {
                $st = $stMap[(int) ($r->status_task ?? 0)] ?? ['Aktif', 'info'];
                $prog = (int) ($r->progres ?? 0);
                $meta = [
                    ['label' => 'Progres', 'value' => $prog . '%'],
                    ['label' => 'Prioritas', 'value' => (string) ($r->prioritas ?: 'Medium')],
                ];
                if (!empty($r->penerima_nama)) $meta[] = ['label' => 'PIC', 'value' => $r->penerima_nama];
                if (!empty($r->tgl_deadline)) $meta[] = ['label' => 'Deadline', 'value' => $r->tgl_deadline];

                $items[] = [
                    'type'     => 'task',
                    'id'       => (string) $r->id_task,
                    'code'     => (string) ($r->kode_task ?: ('TASK #' . $r->id_task)),
                    'title'    => (string) $r->judul,
                    'subtitle' => trim(($r->nama_proyek ?: 'Task Proyek') . ($r->penerima_nama ? ' • ' . $r->penerima_nama : '')),
                    'status'   => $st[0] . ' (' . $prog . '%)',
                    'badge'    => $st[1],
                    'meta'     => $meta,
                    'url'      => 'task_proyek',
                ];
            }
        } elseif ($cmd === 'izin') {
            $likeSql = '';
            $params = [];
            if ($q !== '') {
                $likeSql = "AND (t.kode_tracking LIKE ? OR t.nama_produk LIKE ? OR t.no_pengajuan LIKE ? OR i.nama LIKE ? OR j.nama LIKE ?)";
                $l = '%' . $q . '%';
                $params = [$l, $l, $l, $l, $l];
            }
            $sql = "SELECT
                        t.id,
                        t.kode_tracking,
                        t.nama_produk,
                        t.no_pengajuan,
                        t.pic_regulatory,
                        t.status,
                        i.nama AS nama_instansi,
                        j.nama AS nama_jenis,
                        (SELECT COUNT(*) FROM tp_tracking_dokumen d WHERE d.id_tracking = t.id) AS total_dok,
                        (SELECT COUNT(*) FROM tp_tracking_dokumen d WHERE d.id_tracking = t.id AND d.status_dokumen = 'lengkap') AS lengkap_dok
                    FROM tp_tracking t
                    LEFT JOIN tp_instansi i ON i.id = t.id_instansi
                    LEFT JOIN tp_jenis_perizinan j ON j.id = t.id_jenis
                    WHERE t.is_deleted = 0
                    {$likeSql}
                    ORDER BY t.id DESC
                    LIMIT 15";
            $rows = @$this->db->query($sql, $params)->result();
            $stMap = [
                'proses'  => ['Proses', 'info'],
                'revisi'  => ['Revisi', 'warning'],
                'selesai' => ['Selesai', 'success'],
                'batal'   => ['Batal', 'secondary'],
            ];
            foreach ((array) $rows as $r) {
                $st = $stMap[strtolower((string) ($r->status ?? 'proses'))] ?? ['Proses', 'info'];
                $tot = (int) ($r->total_dok ?? 0);
                $ok = (int) ($r->lengkap_dok ?? 0);
                $pct = $tot > 0 ? round(($ok / $tot) * 100) : 0;
                $url = function_exists('encrypt') ? ('tracking_perizinan/detail/' . encrypt($r->id)) : 'tracking_perizinan';
                $meta = [
                    ['label' => 'Instansi', 'value' => (string) ($r->nama_instansi ?: '-')],
                    ['label' => 'Jenis', 'value' => (string) ($r->nama_jenis ?: '-')],
                    ['label' => 'Dokumen', 'value' => $ok . '/' . $tot . ' (' . $pct . '%)'],
                ];
                if (!empty($r->pic_regulatory)) $meta[] = ['label' => 'PIC', 'value' => $r->pic_regulatory];

                $items[] = [
                    'type'     => 'izin',
                    'id'       => (string) $r->id,
                    'code'     => (string) ($r->kode_tracking ?: ('IZIN #' . $r->id)),
                    'title'    => (string) $r->nama_produk,
                    'subtitle' => trim(($r->nama_instansi ?: '') . ($r->nama_jenis ? ' • ' . $r->nama_jenis : '')),
                    'status'   => $st[0] . ' • ' . $pct . '%',
                    'badge'    => $st[1],
                    'meta'     => $meta,
                    'url'      => $url,
                ];
            }
        } elseif ($cmd === 'pomasuk') {
            $this->db
                ->select('p.id_po, p.kode_masuk, p.no_po, p.tanggal_po, p.nama_customer, p.nama_sales, p.status, p.status_proses, pl.identitas_pelanggan AS master_pelanggan, (SELECT COUNT(*) FROM po_masuk_item i WHERE i.id_po = p.id_po) AS total_item', FALSE)
                ->from('po_masuk p')
                ->join('pelanggan pl', 'pl.id_pelanggan = p.id_pelanggan', 'left')
                ->where('(p.deleted IS NULL OR p.deleted = 0)', null, FALSE);
            if ($q !== '') {
                $this->db->group_start()
                    ->like('p.kode_masuk', $q)
                    ->or_like('p.no_po', $q)
                    ->or_like('p.nama_customer', $q)
                    ->or_like('pl.identitas_pelanggan', $q)
                    ->or_like('p.nama_sales', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('p.id_po', 'DESC')->limit(15)->get()->result();
            foreach ((array) $rows as $r) {
                $cust = trim((string) ($r->master_pelanggan ?: ($r->nama_customer ?: 'Customer')));
                $code = !empty($r->no_po) ? $r->no_po : (!empty($r->kode_masuk) ? $r->kode_masuk : ('POM #' . $r->id_po));
                $sp = strtoupper(trim((string) ($r->status_proses ?? '')));
                $badge = 'info';
                if (strpos($sp, 'SUDAH') !== false || strpos($sp, 'SELESAI') !== false) $badge = 'success';
                elseif (strpos($sp, 'HOLD') !== false || strpos($sp, 'BELUM') !== false) $badge = 'warning';
                elseif (strpos($sp, 'BATAL') !== false || strpos($sp, 'TOLAK') !== false) $badge = 'danger';
                $url = function_exists('encrypt') ? ('po_system/detail/' . encrypt($r->id_po)) : 'po_system';
                $meta = [
                    ['label' => 'Customer', 'value' => $cust],
                    ['label' => 'Item', 'value' => (int) ($r->total_item ?? 0) . ' item'],
                ];
                if (!empty($r->nama_sales)) $meta[] = ['label' => 'Sales', 'value' => $r->nama_sales];
                if (!empty($r->tanggal_po)) $meta[] = ['label' => 'Tgl PO', 'value' => (string) $r->tanggal_po];

                $items[] = [
                    'type'     => 'pomasuk',
                    'id'       => (string) $r->id_po,
                    'code'     => (string) $code,
                    'title'    => $cust . ' — ' . $code,
                    'subtitle' => trim(($r->kode_masuk ?: '') . ($r->nama_sales ? ' • Sales: ' . $r->nama_sales : '')),
                    'status'   => $sp ?: ((string) ($r->status ?: 'Aktif')),
                    'badge'    => $badge,
                    'meta'     => $meta,
                    'url'      => $url,
                ];
            }
        } elseif ($cmd === 'tracking') {
            // Gabungan Tracking PO Impor & Tracking PO Domestik
            if (@$this->db->table_exists('tracking_import')) {
                $this->db
                    ->select('id_import, kode_import, no_po_manufacture, nama_manufacture, negara_asal, nama_gudang_tujuan, current_stage, is_batal, tgl_estimasi_sampai_gudang')
                    ->from('tracking_import')
                    ->where('stat', 1);
                if ($q !== '') {
                    $this->db->group_start()
                        ->like('kode_import', $q)
                        ->or_like('no_po_manufacture', $q)
                        ->or_like('nama_manufacture', $q)
                        ->or_like('daftar_unit', $q)
                        ->group_end();
                }
                $impRows = @$this->db->order_by('id_import', 'DESC')->limit(8)->get()->result();
                foreach ((array) $impRows as $r) {
                    $stg = (int) ($r->current_stage ?? 1);
                    $isBatal = ((int) ($r->is_batal ?? 0)) === 1;
                    $status = $isBatal ? 'Batal' : ($stg >= 9 ? 'Selesai (9/9)' : ('Impor Tahap ' . $stg . '/9'));
                    $badge = $isBatal ? 'danger' : ($stg >= 9 ? 'success' : 'info');
                    $url = function_exists('encrypt') ? ('tracking/detail_import/' . encrypt($r->id_import)) : 'tracking/tracking_import';
                    $meta = [
                        ['label' => 'No. PO', 'value' => (string) ($r->no_po_manufacture ?: '-')],
                        ['label' => 'Gudang', 'value' => (string) ($r->nama_gudang_tujuan ?: 'Gudang Pusat')],
                    ];
                    if (!empty($r->negara_asal)) $meta[] = ['label' => 'Asal', 'value' => $r->negara_asal];
                    if (!empty($r->tgl_estimasi_sampai_gudang)) $meta[] = ['label' => 'ETA Gudang', 'value' => $r->tgl_estimasi_sampai_gudang];
                    $items[] = [
                        'type'     => 'tracking',
                        'id'       => 'imp_' . $r->id_import,
                        'code'     => (string) ($r->kode_import ?: ('IMP #' . $r->id_import)),
                        'title'    => '[Impor] ' . trim((string) $r->nama_manufacture),
                        'subtitle' => 'PO: ' . ($r->no_po_manufacture ?: '-') . ' • ' . ($r->nama_gudang_tujuan ?: 'Gudang Pusat'),
                        'status'   => $status,
                        'badge'    => $badge,
                        'meta'     => $meta,
                        'url'      => $url,
                    ];
                }
            }
            if (@$this->db->table_exists('tracking_domestik')) {
                $this->db
                    ->select('id_domestik, kode_domestik, no_po_supplier, nama_supplier, nama_ekspedisi, no_resi, nama_gudang_tujuan, current_stage, is_batal')
                    ->from('tracking_domestik')
                    ->where('stat', 1);
                if ($q !== '') {
                    $this->db->group_start()
                        ->like('kode_domestik', $q)
                        ->or_like('no_po_supplier', $q)
                        ->or_like('nama_supplier', $q)
                        ->or_like('daftar_unit', $q)
                        ->group_end();
                }
                $domRows = @$this->db->order_by('id_domestik', 'DESC')->limit(8)->get()->result();
                foreach ((array) $domRows as $r) {
                    $stg = (int) ($r->current_stage ?? 1);
                    $isBatal = ((int) ($r->is_batal ?? 0)) === 1;
                    $status = $isBatal ? 'Batal' : ($stg >= 5 ? 'Selesai' : ('Domestik Tahap ' . $stg));
                    $badge = $isBatal ? 'danger' : ($stg >= 5 ? 'success' : 'warning');
                    $url = function_exists('encrypt') ? ('tracking/detail_domestik/' . encrypt($r->id_domestik)) : 'tracking/tracking_domestik';
                    $meta = [
                        ['label' => 'No. PO', 'value' => (string) ($r->no_po_supplier ?: '-')],
                        ['label' => 'Gudang', 'value' => (string) ($r->nama_gudang_tujuan ?: 'Gudang Pusat')],
                    ];
                    if (!empty($r->nama_ekspedisi)) $meta[] = ['label' => 'Ekspedisi', 'value' => $r->nama_ekspedisi];
                    if (!empty($r->no_resi)) $meta[] = ['label' => 'Resi', 'value' => $r->no_resi];
                    $items[] = [
                        'type'     => 'tracking',
                        'id'       => 'dom_' . $r->id_domestik,
                        'code'     => (string) ($r->kode_domestik ?: ('DOM #' . $r->id_domestik)),
                        'title'    => '[Domestik] ' . trim((string) $r->nama_supplier),
                        'subtitle' => 'PO: ' . ($r->no_po_supplier ?: '-') . ' • ' . ($r->nama_gudang_tujuan ?: 'Gudang Pusat'),
                        'status'   => $status,
                        'badge'    => $badge,
                        'meta'     => $meta,
                        'url'      => $url,
                    ];
                }
            }
        } elseif ($cmd === 'tiket') {
            $this->db
                ->select('t.id_tiket, t.kode_tiket, t.subject, t.prioritas, t.status_tiket, t.waktu_selesai, COALESCE(p.identitas_pelanggan, t.pelanggan) AS nama_pelanggan, pr.nama AS penerima_nama', FALSE)
                ->from('tiket t')
                ->join('pelanggan p', 'p.id_pelanggan = t.id_pelanggan', 'left')
                ->join('pengguna pr', 'pr.pengguna_id = t.id_penerima', 'left')
                ->where('t.status_data', 1);
            if ($q !== '') {
                $this->db->group_start()
                    ->like('t.kode_tiket', $q)
                    ->or_like('t.subject', $q)
                    ->or_like('t.pelanggan', $q)
                    ->or_like('p.identitas_pelanggan', $q)
                    ->or_like('pr.nama', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('t.id_tiket', 'DESC')->limit(15)->get()->result();
            $stMap = [
                1 => ['Baru', 'secondary'],
                2 => ['Dalam Proses', 'info'],
                3 => ['Revisi', 'warning'],
                4 => ['Selesai', 'success'],
                5 => ['Tidak Selesai', 'danger'],
            ];
            foreach ((array) $rows as $r) {
                $st = $stMap[(int) ($r->status_tiket ?? 1)] ?? ['Aktif', 'info'];
                $url = function_exists('encrypt') ? ('tiket/show/detail_tiket/' . encrypt($r->id_tiket)) : 'tiket';
                $meta = [];
                if (!empty($r->nama_pelanggan)) $meta[] = ['label' => 'Pelanggan', 'value' => $r->nama_pelanggan];
                if (!empty($r->penerima_nama)) $meta[] = ['label' => 'Teknisi/PIC', 'value' => $r->penerima_nama];
                if (!empty($r->prioritas)) $meta[] = ['label' => 'Prioritas', 'value' => (string) $r->prioritas];
                if (!empty($r->waktu_selesai)) $meta[] = ['label' => 'Target', 'value' => (string) $r->waktu_selesai];

                $items[] = [
                    'type'     => 'tiket',
                    'id'       => (string) $r->id_tiket,
                    'code'     => (string) ($r->kode_tiket ?: ('TIKET #' . $r->id_tiket)),
                    'title'    => (string) $r->subject,
                    'subtitle' => trim(($r->nama_pelanggan ?: 'Internal') . ($r->penerima_nama ? ' • ' . $r->penerima_nama : '')),
                    'status'   => $st[0],
                    'badge'    => $st[1],
                    'meta'     => $meta,
                    'url'      => $url,
                ];
            }
        } elseif ($cmd === 'training') {
            $this->db
                ->select('t.id_training, t.kode_training, t.rekanan, t.subject, t.prioritas, t.status_training, t.waktu_mulai, p.nama AS nama_teknisi')
                ->from('training_teknisi t')
                ->join('pengguna p', 'p.pengguna_id = t.id_teknisi', 'left')
                ->where('t.status_data', 1);
            if ($q !== '') {
                $this->db->group_start()
                    ->like('t.kode_training', $q)
                    ->or_like('t.rekanan', $q)
                    ->or_like('t.subject', $q)
                    ->or_like('p.nama', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('t.id_training', 'DESC')->limit(15)->get()->result();
            $stMap = [
                1 => ['Baru', 'secondary'],
                2 => ['Proses', 'info'],
                3 => ['Revisi', 'warning'],
                4 => ['Selesai', 'success'],
                5 => ['Batal', 'danger'],
            ];
            foreach ((array) $rows as $r) {
                $st = $stMap[(int) ($r->status_training ?? 1)] ?? ['Aktif', 'info'];
                $meta = [];
                if (!empty($r->rekanan)) $meta[] = ['label' => 'Rekanan/RS', 'value' => $r->rekanan];
                if (!empty($r->nama_teknisi)) $meta[] = ['label' => 'Teknisi', 'value' => $r->nama_teknisi];
                if (!empty($r->waktu_mulai)) $meta[] = ['label' => 'Jadwal', 'value' => (string) $r->waktu_mulai];
                if (!empty($r->prioritas)) $meta[] = ['label' => 'Prioritas', 'value' => (string) $r->prioritas];

                $items[] = [
                    'type'     => 'training',
                    'id'       => (string) $r->id_training,
                    'code'     => (string) ($r->kode_training ?: ('TRN #' . $r->id_training)),
                    'title'    => (string) $r->subject,
                    'subtitle' => trim(($r->rekanan ?: '-') . ($r->nama_teknisi ? ' • ' . $r->nama_teknisi : '')),
                    'status'   => $st[0],
                    'badge'    => $st[1],
                    'meta'     => $meta,
                    'url'      => 'training_teknisi',
                ];
            }
        } elseif ($cmd === 'funnel') {
            $this->db
                ->select('f.id, f.jenispekerjaan, cp.namacaloncustomer, b.nama_barang, p.nama AS pic_nama, sf.namastatus')
                ->from('funnel f')
                ->join('calonpelanggan cp', 'cp.id = f.idpelanggan', 'left')
                ->join('barang b', 'b.id_barang = f.idproduct', 'left')
                ->join('pengguna p', 'p.pengguna_id = f.pengguna_id', 'left')
                ->join('statusfunnel sf', 'sf.id = f.idstatusfunnel', 'left')
                ->where('f.deleted', 0);
            if ($q !== '') {
                $this->db->group_start()
                    ->like('cp.namacaloncustomer', $q)
                    ->or_like('b.nama_barang', $q)
                    ->or_like('f.jenispekerjaan', $q)
                    ->or_like('p.nama', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('f.id', 'DESC')->limit(15)->get()->result();
            foreach ((array) $rows as $r) {
                $cust = trim((string) ($r->namacaloncustomer ?: 'Calon Customer'));
                $brg = trim((string) ($r->nama_barang ?: ''));
                $stStr = trim((string) ($r->namastatus ?: 'Pipeline'));
                $stLow = strtolower($stStr);
                $badge = (strpos($stLow, 'win') !== false || strpos($stLow, 'deal') !== false || strpos($stLow, 'closing') !== false)
                    ? 'success'
                    : ((strpos($stLow, 'lose') !== false || strpos($stLow, 'batal') !== false) ? 'danger' : 'info');
                $meta = [];
                if ($brg !== '') $meta[] = ['label' => 'Produk', 'value' => $brg];
                if (!empty($r->pic_nama)) $meta[] = ['label' => 'Marketing', 'value' => $r->pic_nama];
                if (!empty($r->jenispekerjaan)) $meta[] = ['label' => 'Pekerjaan', 'value' => $r->jenispekerjaan];

                $items[] = [
                    'type'     => 'funnel',
                    'id'       => (string) $r->id,
                    'code'     => 'FNL #' . $r->id,
                    'title'    => $cust . ($brg !== '' ? (' — ' . $brg) : ''),
                    'subtitle' => trim(($r->jenispekerjaan ?: 'Marketing Funnel') . ($r->pic_nama ? ' • ' . $r->pic_nama : '')),
                    'status'   => $stStr,
                    'badge'    => $badge,
                    'meta'     => $meta,
                    'url'      => 'funnel',
                ];
            }
        } elseif ($cmd === 'pelanggan') {
            $this->db
                ->select('id_pelanggan, identitas_pelanggan, kota, provinsi, cpname, kontak, tipe_bisnis, email')
                ->from('pelanggan');
            if ($q !== '') {
                $this->db->group_start()
                    ->like('identitas_pelanggan', $q)
                    ->or_like('kota', $q)
                    ->or_like('provinsi', $q)
                    ->or_like('cpname', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('id_pelanggan', 'DESC')->limit(15)->get()->result();
            foreach ((array) $rows as $r) {
                $loc = trim(($r->kota ?: '') . ($r->provinsi ? ', ' . $r->provinsi : ''), ', ');
                $meta = [];
                if ($loc !== '') $meta[] = ['label' => 'Lokasi', 'value' => $loc];
                if (!empty($r->cpname)) $meta[] = ['label' => 'CP', 'value' => $r->cpname];
                if (!empty($r->kontak)) $meta[] = ['label' => 'Kontak', 'value' => $r->kontak];
                if (!empty($r->tipe_bisnis)) $meta[] = ['label' => 'Tipe', 'value' => $r->tipe_bisnis];

                $items[] = [
                    'type'     => 'pelanggan',
                    'id'       => (string) $r->id_pelanggan,
                    'code'     => 'CUST #' . $r->id_pelanggan,
                    'title'    => (string) $r->identitas_pelanggan,
                    'subtitle' => $loc ?: ($r->tipe_bisnis ?: 'Pelanggan / Instansi'),
                    'status'   => (string) ($r->tipe_bisnis ?: 'Pelanggan'),
                    'badge'    => 'info',
                    'meta'     => $meta,
                    'url'      => 'pelanggan',
                ];
            }
        } elseif ($cmd === 'karyawan') {
            $this->db
                ->select('p.pengguna_id, p.nama, p.jabatan, p.no_hp, p.email, d.nama AS nama_divisi')
                ->from('pengguna p')
                ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
                ->where('p.is_active', 1);
            if ($q !== '') {
                $this->db->group_start()
                    ->like('p.nama', $q)
                    ->or_like('p.jabatan', $q)
                    ->or_like('d.nama', $q)
                    ->or_like('p.no_hp', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('p.nama', 'ASC')->limit(15)->get()->result();
            foreach ((array) $rows as $r) {
                $meta = [];
                if (!empty($r->jabatan)) $meta[] = ['label' => 'Jabatan', 'value' => $r->jabatan];
                if (!empty($r->nama_divisi)) $meta[] = ['label' => 'Divisi', 'value' => $r->nama_divisi];
                if (!empty($r->no_hp)) $meta[] = ['label' => 'No. HP / WA', 'value' => $r->no_hp];
                if (!empty($r->email)) $meta[] = ['label' => 'Email', 'value' => $r->email];

                $items[] = [
                    'type'     => 'karyawan',
                    'id'       => (string) $r->pengguna_id,
                    'code'     => 'ID-' . $r->pengguna_id,
                    'title'    => (string) $r->nama,
                    'subtitle' => trim(($r->jabatan ?: '') . ($r->nama_divisi ? ' • ' . $r->nama_divisi : '')),
                    'status'   => (string) ($r->nama_divisi ?: 'Aktif'),
                    'badge'    => 'success',
                    'meta'     => $meta,
                    'url'      => '',
                ];
            }
        } elseif ($cmd === 'visilab') {
            if (@$this->db->table_exists('visilab_perizinan_alat')) {
                $this->db
                    ->select('id, nama_instansi, jenis_alat, status_perizinan, marketing_nama, tgl_jatuh_tempo, tgl_exp_kalibrasi')
                    ->from('visilab_perizinan_alat');
                if ($q !== '') {
                    $this->db->group_start()
                        ->like('nama_instansi', $q)
                        ->or_like('jenis_alat', $q)
                        ->or_like('status_perizinan', $q)
                        ->or_like('marketing_nama', $q)
                        ->group_end();
                }
                $rows = @$this->db->order_by('id', 'DESC')->limit(15)->get()->result();
                foreach ((array) $rows as $r) {
                    $stStr = trim((string) ($r->status_perizinan ?: 'Proses'));
                    $stLow = strtolower($stStr);
                    $badge = (strpos($stLow, 'terbit') !== false || strpos($stLow, 'selesai') !== false || strpos($stLow, 'aktif') !== false) ? 'success' : 'info';
                    $meta = [];
                    if (!empty($r->jenis_alat)) $meta[] = ['label' => 'Alat', 'value' => $r->jenis_alat];
                    if (!empty($r->marketing_nama)) $meta[] = ['label' => 'Marketing', 'value' => $r->marketing_nama];
                    if (!empty($r->tgl_jatuh_tempo)) $meta[] = ['label' => 'Jatuh Tempo', 'value' => $r->tgl_jatuh_tempo];
                    if (!empty($r->tgl_exp_kalibrasi)) $meta[] = ['label' => 'Exp Kalibrasi', 'value' => $r->tgl_exp_kalibrasi];

                    $items[] = [
                        'type'     => 'visilab',
                        'id'       => (string) $r->id,
                        'code'     => 'VLAB #' . $r->id,
                        'title'    => trim($r->nama_instansi . ' — ' . $r->jenis_alat),
                        'subtitle' => trim(($r->jenis_alat ?: '') . ($r->marketing_nama ? ' • ' . $r->marketing_nama : '')),
                        'status'   => $stStr,
                        'badge'    => $badge,
                        'meta'     => $meta,
                        'url'      => 'perizinan_visilab',
                    ];
                }
            }
        } elseif ($cmd === 'kompetitor') {
            if (@$this->db->table_exists('database_kompetitor')) {
                $this->db
                    ->select('id, nama_perusahaan, nama_produk, brand, model_tipe, kategori_alat, lokal_import, harga_ekatalog, harga_reguler')
                    ->from('database_kompetitor')
                    ->where('deleted', 0);
                if ($q !== '') {
                    $this->db->group_start()
                        ->like('nama_perusahaan', $q)
                        ->or_like('nama_produk', $q)
                        ->or_like('brand', $q)
                        ->or_like('model_tipe', $q)
                        ->or_like('kategori_alat', $q)
                        ->group_end();
                }
                $rows = @$this->db->order_by('id', 'DESC')->limit(15)->get()->result();
                foreach ((array) $rows as $r) {
                    $meta = [
                        ['label' => 'Brand/Tipe', 'value' => trim(($r->brand ?: '-') . ($r->model_tipe ? ' ' . $r->model_tipe : ''))],
                        ['label' => 'Kategori', 'value' => (string) ($r->kategori_alat ?: '-')],
                    ];
                    if (!empty($r->harga_ekatalog) && (float) $r->harga_ekatalog > 0) {
                        $meta[] = ['label' => 'E-Katalog', 'value' => 'Rp ' . number_format((float) $r->harga_ekatalog, 0, ',', '.')];
                    }
                    if (!empty($r->harga_reguler) && (float) $r->harga_reguler > 0) {
                        $meta[] = ['label' => 'Reguler', 'value' => 'Rp ' . number_format((float) $r->harga_reguler, 0, ',', '.')];
                    }
                    $items[] = [
                        'type'     => 'kompetitor',
                        'id'       => (string) $r->id,
                        'code'     => (string) ($r->lokal_import ?: 'Kompetitor'),
                        'title'    => trim($r->nama_produk . ' (' . $r->brand . ')'),
                        'subtitle' => trim($r->nama_perusahaan . ($r->kategori_alat ? ' • ' . $r->kategori_alat : '')),
                        'status'   => (string) ($r->lokal_import ?: 'Import'),
                        'badge'    => ($r->lokal_import === 'Lokal') ? 'success' : 'warning',
                        'meta'     => $meta,
                        'url'      => 'kompetitor',
                    ];
                }
            }
        } elseif ($cmd === 'forecast') {
            $this->db
                ->select('f.id, f.kode, f.status, f.id_kategori, f.kode_po_supplier, f.created_at, p.nama AS pengaju, k.nama_kategori')
                ->from('forecast f')
                ->join('pengguna p', 'p.pengguna_id = f.id_pengaju', 'left')
                ->join('kategori_barang k', 'k.id_kategori = f.id_kategori', 'left');
            if ($q !== '') {
                $this->db->group_start()
                    ->like('f.kode', $q)
                    ->or_like('k.nama_kategori', $q)
                    ->or_like('p.nama', $q)
                    ->or_like('f.kode_po_supplier', $q)
                    ->group_end();
            }
            $rows = @$this->db->order_by('f.id', 'DESC')->limit(15)->get()->result();
            foreach ((array) $rows as $r) {
                $stStr = trim((string) ($r->status ?: 'Draft'));
                $stLow = strtolower($stStr);
                $badge = (strpos($stLow, 'approve') !== false || strpos($stLow, 'selesai') !== false || strpos($stLow, 'done') !== false)
                    ? 'success'
                    : ((strpos($stLow, 'tolak') !== false || strpos($stLow, 'reject') !== false) ? 'danger' : 'info');
                $meta = [];
                if (!empty($r->nama_kategori)) $meta[] = ['label' => 'Kategori', 'value' => $r->nama_kategori];
                if (!empty($r->pengaju)) $meta[] = ['label' => 'Pengaju', 'value' => $r->pengaju];
                if (!empty($r->kode_po_supplier)) $meta[] = ['label' => 'PO Supplier', 'value' => $r->kode_po_supplier];
                if (!empty($r->created_at)) $meta[] = ['label' => 'Dibuat', 'value' => substr((string) $r->created_at, 0, 10)];

                $items[] = [
                    'type'     => 'forecast',
                    'id'       => (string) $r->id,
                    'code'     => (string) ($r->kode ?: ('FC #' . $r->id)),
                    'title'    => 'Forecast ' . ($r->kode ?: ('#' . $r->id)) . (!empty($r->nama_kategori) ? (' — ' . $r->nama_kategori) : ''),
                    'subtitle' => trim(($r->nama_kategori ?: 'PO Forecast') . ($r->pengaju ? ' • ' . $r->pengaju : '')),
                    'status'   => $stStr,
                    'badge'    => $badge,
                    'meta'     => $meta,
                    'url'      => 'forecast/show/detail_data/' . (int) ($r->id_kategori ?? 0) . '/' . (int) $r->id,
                ];
            }
        }

        $this->db->db_debug = $origDebug;
        return $items;
    }

    /**
     * Pure helper: normalisasi target grup WA (nama atau JID @g.us) ke wa_group_key & nama kanonik.
     * Mengembalikan null untuk target kosong, nomor pribadi, grup testing, atau JID @g.us yang tidak dikenal.
     */
    public function normalizeWaGroupTarget($rawTarget)
    {
        $raw = trim((string) $rawTarget);
        if ($raw === '') {
            return null;
        }
        $decoded = trim(urldecode($raw));
        if ($decoded === '') {
            return null;
        }
        // Nomor HP pribadi (bukan grup)
        if (preg_match('/^\+?[0-9\s\-]{8,20}$/', $decoded)) {
            return null;
        }

        $lower = strtolower(preg_replace('/\s+/', ' ', $decoded));
        // Abaikan grup percobaan / test
        $ignored = [
            'notifikasi tes',
            '120363429248456823@g.us',
            'api wa group test',
            'test api wa group',
        ];
        if (in_array($lower, $ignored, true) || strpos($lower, 'notifikasi tes') !== false) {
            return null;
        }

        // Pemetaan JID @g.us ke grup standar VYM
        $jidMap = [
            '6281261457547-1569293240@g.us' => ['key' => 'wa_marketing_vym', 'name' => 'MARKETING PT. VYM'],
            '6281261457547-1578895457@g.us' => ['key' => 'wa_teknisi_vym',   'name' => 'TEKNISI MEDIKAL PT. VYM'],
            '6281261457547-1572316215@g.us' => ['key' => 'wa_gudang_vym',    'name' => 'Gudang PT. VYM'],
            '6282292491248-1534836596@g.us' => ['key' => 'wa_visilab',       'name' => 'VISILAB'],
        ];
        if (isset($jidMap[$lower])) {
            return [
                'key'  => $jidMap[$lower]['key'],
                'name' => $jidMap[$lower]['name'],
                'raw'  => $decoded,
            ];
        }
        // JID @g.us asing yang tidak terpetakan jangan dibuat room mentah
        if (strpos($lower, '@g.us') !== false) {
            return null;
        }

        // Normalisasi tanda baca untuk mencocokkan alias nama grup standar
        $norm = trim(preg_replace('/[^a-z0-9]+/', ' ', $lower));
        $aliasMap = [
            'visi yosindo medical'        => ['key' => 'wa_visi_yosindo_medical', 'name' => 'Visi Yosindo Medical'],
            'visi yosindo medikal'        => ['key' => 'wa_visi_yosindo_medical', 'name' => 'Visi Yosindo Medical'],
            'pt visi yosindo medikal'     => ['key' => 'wa_visi_yosindo_medical', 'name' => 'Visi Yosindo Medical'],
            'marketing pt vym'            => ['key' => 'wa_marketing_vym',        'name' => 'MARKETING PT. VYM'],
            'marketing vym'               => ['key' => 'wa_marketing_vym',        'name' => 'MARKETING PT. VYM'],
            'team marketing'              => ['key' => 'wa_marketing_vym',        'name' => 'MARKETING PT. VYM'],
            'marketing'                   => ['key' => 'wa_marketing_vym',        'name' => 'MARKETING PT. VYM'],
            'teknisi medikal pt vym'      => ['key' => 'wa_teknisi_vym',          'name' => 'TEKNISI MEDIKAL PT. VYM'],
            'teknisi medikal vym'         => ['key' => 'wa_teknisi_vym',          'name' => 'TEKNISI MEDIKAL PT. VYM'],
            'teknisi medikal'             => ['key' => 'wa_teknisi_vym',          'name' => 'TEKNISI MEDIKAL PT. VYM'],
            'visilab'                     => ['key' => 'wa_visilab',              'name' => 'VISILAB'],
            'team visilab'                => ['key' => 'wa_visilab',              'name' => 'VISILAB'],
            'gudang pt vym'               => ['key' => 'wa_gudang_vym',           'name' => 'Gudang PT. VYM'],
            'gudang vym'                  => ['key' => 'wa_gudang_vym',           'name' => 'Gudang PT. VYM'],
            'gudang'                      => ['key' => 'wa_gudang_vym',           'name' => 'Gudang PT. VYM'],
            'kepegawaian vym'             => ['key' => 'wa_kepegawaian_vym',      'name' => 'Kepegawaian VYM'],
            'kepegawaian'                 => ['key' => 'wa_kepegawaian_vym',      'name' => 'Kepegawaian VYM'],
            'izin k3 iso cdakb vym'       => ['key' => 'wa_izin_k3_iso_cdakb',    'name' => 'IZIN K3 ISO CDAKB VYM'],
            'izin k3 iso cdakb'           => ['key' => 'wa_izin_k3_iso_cdakb',    'name' => 'IZIN K3 ISO CDAKB VYM'],
            'finance accounting pt vym'   => ['key' => 'wa_finance_accounting',   'name' => 'Finance & Accounting PT. VYM'],
            'finance accounting vym'      => ['key' => 'wa_finance_accounting',   'name' => 'Finance & Accounting PT. VYM'],
            'cro customer relation vym'   => ['key' => 'wa_cro_vym',              'name' => 'CRO / Customer Relation VYM'],
            'cro vym'                     => ['key' => 'wa_cro_vym',              'name' => 'CRO / Customer Relation VYM'],
        ];
        if (isset($aliasMap[$norm])) {
            return [
                'key'  => $aliasMap[$norm]['key'],
                'name' => $aliasMap[$norm]['name'],
                'raw'  => $decoded,
            ];
        }

        // Grup WA bernama lain (misal "Medikal Import", grup IT, dsb.)
        return [
            'key'  => null,
            'name' => $decoded,
            'raw'  => $decoded,
        ];
    }

    /**
     * Pure helper: bersihkan & decode teks notifikasi WA agar rapi dibaca di Internal Chat.
     */
    public function formatWaTextForChat($rawPesan)
    {
        $raw = (string) $rawPesan;
        if (trim($raw) === '') {
            return '';
        }
        // Gunakan rawurldecode jika sudah memakai %20 atau tidak memakai '+' sebagai spasi (menjaga +62 tetap utuh)
        if (strpos($raw, '%20') !== false || (strpos($raw, '%0A') !== false && strpos($raw, '+') === false)) {
            $text = rawurldecode($raw);
        } elseif (preg_match('/%[0-9A-Fa-f]{2}/', $raw)) {
            // Lindungi pola nomor telepon +62 / +0-9 sebelum urldecode
            $protected = preg_replace('/\+(?=[0-9])/', '__PLUS__', $raw);
            $text = str_replace('__PLUS__', '+', urldecode($protected));
        } else {
            $text = $raw;
        }

        $text = str_replace(["\r\n", "\r"], "\n", $text);
        // Hapus footer standar WA agar bubble chat internal tidak terlalu panjang
        $text = preg_replace('/\n?_Sistem Office PT\.?\s*Visi Yosindo Medikal_\s*$/i', '', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", trim($text));
        return $text;
    }

    /**
     * Cari (atau auto-buat jika grup WA valid belum punya room) room Internal Chat untuk target grup WA.
     */
    public function resolveWaGroupRoom($rawTarget)
    {
        $info = $this->normalizeWaGroupTarget($rawTarget);
        if (!$info) {
            return null;
        }

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        // 1. Prioritas pertama: cocokkan judul room persis (case-insensitive) agar rename room manual langsung cocok
        $room = @$this->db
            ->from('internal_chat_rooms')
            ->where('deleted_at IS NULL', null, FALSE)
            ->where('LOWER(TRIM(title)) =', strtolower($info['raw']))
            ->limit(1)
            ->get()
            ->row();
        if ($room) {
            $this->db->db_debug = $origDebug;
            return $room;
        }

        // 2. Cocokkan berdasarkan wa_group_key standar (seed dulu jika belum pernah dibuat)
        if (!empty($info['key'])) {
            $room = @$this->db->get_where('internal_chat_rooms', ['wa_group_key' => $info['key']])->row();
            if (!$room) {
                $this->syncDefaultDivisionRooms(true);
                $room = @$this->db->get_where('internal_chat_rooms', ['wa_group_key' => $info['key']])->row();
            }
            if ($room) {
                $this->db->db_debug = $origDebug;
                return empty($room->deleted_at) ? $room : null;
            }
        }

        // 3. Cocokkan judul ter-normalisasi pada grup divisi yang ada
        $targetNorm = trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($info['name'])));
        $divRooms = @$this->db
            ->select('id, title, room_type, wa_group_key')
            ->from('internal_chat_rooms')
            ->where('room_type', 'division')
            ->where('deleted_at IS NULL', null, FALSE)
            ->get()
            ->result();
        foreach ((array) $divRooms as $dr) {
            $rn = trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower((string) $dr->title)));
            if ($rn !== '' && $rn === $targetNorm) {
                $this->db->db_debug = $origDebug;
                return $dr;
            }
        }

        // 4. Grup WA bernama khusus (misal "Medikal Import") belum ada room-nya: buat otomatis sekali
        $autoKey = 'wa_auto_' . substr(md5($targetNorm ?: strtolower($info['name'])), 0, 16);
        $existingAuto = @$this->db->get_where('internal_chat_rooms', ['wa_group_key' => $autoKey])->row();
        if ($existingAuto) {
            $this->db->db_debug = $origDebug;
            return empty($existingAuto->deleted_at) ? $existingAuto : null;
        }

        $now = date('Y-m-d H:i:s');
        @$this->db->insert('internal_chat_rooms', [
            'room_type'            => 'division',
            'title'                => $this->_cut($info['name'], 200),
            'description'          => 'Grup sinkronisasi notifikasi WA: ' . $info['name'],
            'divisi_id'            => null,
            'wa_group_key'         => $autoKey,
            'status'               => 'ongoing',
            'is_default'           => 1,
            'created_by'           => 0,
            'last_message_at'      => $now,
            'last_message_preview' => 'Grup notifikasi WA siap digunakan',
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);
        $newRoomId = (int) $this->db->insert_id();
        if ($newRoomId > 0) {
            // Tambahkan Admin, Pimpinan, dan karyawan yang cocok kata kunci nama grup (mis. import/gudang/it)
            $extraWhere = "0=1";
            if (strpos($targetNorm, 'import') !== false || strpos($targetNorm, 'purchasing') !== false) {
                $extraWhere = "(LOWER(COALESCE(p.jabatan,'')) LIKE '%import%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%purchasing%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%gudang%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%warehouse%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%logistik%' OR LOWER(COALESCE(p.jabatan,'')) LIKE '%pjt%' OR p.pengguna_id IN (7, 15, 23, 33, 61, 107, 749, 769))";
            } elseif (preg_match('/\bit\b/', $targetNorm)) {
                $extraWhere = "(LOWER(COALESCE(p.jabatan,'')) LIKE '%it %' OR LOWER(COALESCE(p.jabatan,'')) LIKE '% it%' OR LOWER(COALESCE(p.jabatan,'')) = 'it' OR LOWER(COALESCE(d.nama,'')) LIKE '%it%')";
            }
            @$this->db->query(
                "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                 SELECT ?, p.`pengguna_id`,
                        CASE WHEN (p.`level` = 'Administrator' OR p.`hirarki` = '1' OR p.`pengguna_id` IN (1, 54)) THEN 'owner' ELSE 'member' END,
                        ?
                 FROM `pengguna` p
                 LEFT JOIN `divisi` d ON d.`id_divisi` = p.`id_divisi`
                 WHERE (p.`is_active` = 1 OR p.`is_active` IS NULL)
                   AND (p.`status` = 1 OR p.`status` IS NULL)
                   AND ({$extraWhere} OR p.`level` = 'Administrator' OR p.`hirarki` = '1' OR p.`pengguna_id` IN (1, 54))",
                [$newRoomId, $now]
            );
            // Sinkronkan akun tertaut
            @$this->db->query(
                "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                 SELECT m.room_id, l.pribadi_pengguna_id, m.role, ?
                 FROM `internal_chat_members` m
                 INNER JOIN `internal_chat_account_links` l ON l.jabatan_pengguna_id = m.pengguna_id
                 WHERE m.room_id = ?",
                [$now, $newRoomId]
            );
            @$this->db->query(
                "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                 SELECT m.room_id, l.jabatan_pengguna_id, m.role, ?
                 FROM `internal_chat_members` m
                 INNER JOIN `internal_chat_account_links` l ON l.pribadi_pengguna_id = m.pengguna_id
                 WHERE m.room_id = ?",
                [$now, $newRoomId]
            );
            $room = $this->getRoomById($newRoomId);
            $this->db->db_debug = $origDebug;
            return $room;
        }

        $this->db->db_debug = $origDebug;
        return null;
    }

    /**
     * Cerminkan notifikasi grup WhatsApp ke room Internal Chat Office yang sesuai.
     * Menggunakan sender_id = 0 ("Sistem Office") sehingga tidak memicu ulang notifikasi WA.
     */
    public function mirrorWaGroupNotification($rawTarget, $rawPesan)
    {
        $cleanText = $this->formatWaTextForChat($rawPesan);
        if ($cleanText === '') {
            return false;
        }
        $room = $this->resolveWaGroupRoom($rawTarget);
        if (!$room || empty($room->id)) {
            return false;
        }

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $res = $this->sendMessage((int) $room->id, 0, 'Sistem Office', [
            'message' => $cleanText,
        ], false);
        $this->db->db_debug = $origDebug;

        return empty($res['error']);
    }

    public function getLatestMessageId($roomId)
    {
        $row = $this->db->select_max('id')->from('internal_chat_messages')->where('room_id', (int) $roomId)->get()->row();
        return $row ? (int) $row->id : 0;
    }

    /**
     * #2 Tandai / lepas tanda "Keputusan Final" pada pesan.
     */
    public function toggleDecisionMessage($msgId, $penggunaId, $actorName, $isAdmin = false)
    {
        $msg = $this->getMessageById((int) $msgId);
        if (!$msg || (int) ($msg->is_deleted ?? 0) === 1 || (int) ($msg->is_system ?? 0) === 1) {
            return ['error' => 'Pesan tidak dapat ditandai sebagai keputusan.'];
        }
        $roomId = (int) $msg->room_id;
        if (!$this->isMember($roomId, $penggunaId, $isAdmin)) {
            return ['error' => 'Anda bukan anggota room ini.'];
        }
        $next = ((int) ($msg->is_decision ?? 0) === 1) ? 0 : 1;
        $now = date('Y-m-d H:i:s');
        $canonical = $this->getCanonicalUserId($penggunaId);
        $this->db->where('id', (int) $msgId)->update('internal_chat_messages', [
            'is_decision' => $next,
            'decision_by' => $next ? $canonical : null,
            'decision_at' => $next ? $now : null,
            'updated_at'  => $now,
        ]);
        return [
            'is_decision' => $next,
            'message'     => $this->getEnrichedMessageById($msgId, $penggunaId),
            'decisions'   => $this->getRoomDecisions($roomId),
        ];
    }

    public function getRoomDecisions($roomId)
    {
        $rows = $this->db
            ->select('m.id, m.room_id, m.sender_id, m.decision_by, m.message, m.gdrive_title, m.card_json, m.created_at, m.decision_at, COALESCE(p.nama, "Sistem Office") AS sender_name, pdec.nama AS decision_by_name')
            ->from('internal_chat_messages m')
            ->join('pengguna p', 'p.pengguna_id = m.sender_id', 'left')
            ->join('pengguna pdec', 'pdec.pengguna_id = m.decision_by', 'left')
            ->where('m.room_id', (int) $roomId)
            ->where('m.is_decision', 1)
            ->where('m.is_deleted', 0)
            ->order_by('m.decision_at', 'DESC')
            ->order_by('m.id', 'DESC')
            ->limit(100)
            ->get()
            ->result();
        foreach ((array) $rows as $r) {
            $r->sender_name = $this->formatChatDisplayName($r->sender_id ?? 0, $r->sender_name ?? '');
            if (!empty($r->decision_by_name)) {
                $r->decision_by_name = $this->formatChatDisplayName($r->decision_by ?? 0, $r->decision_by_name);
            }
        }
        return $rows;
    }

    /**
     * #3 Ambil pesan root dan seluruh balasan berutas (Thread) di bawahnya.
     */
    public function getThreadMessages($rootId, $viewerId, $isAdmin = false)
    {
        $root = $this->getEnrichedMessageById((int) $rootId, $viewerId);
        if (!$root) {
            return ['error' => 'Pesan utama thread tidak ditemukan.'];
        }
        if (!empty($root->thread_root_id)) {
            $root = $this->getEnrichedMessageById((int) $root->thread_root_id, $viewerId);
            if (!$root) {
                return ['error' => 'Pesan utama thread tidak ditemukan.'];
            }
        }
        $roomId = (int) $root->room_id;
        if (!$this->isMember($roomId, $viewerId, $isAdmin)) {
            return ['error' => 'Anda bukan anggota room ini.'];
        }
        $selectSql = $this->_messageSelectSql();
        $replies = $this->db->query(
            "{$selectSql}
             WHERE m.room_id = ? AND m.thread_root_id = ?
             ORDER BY m.id ASC
             LIMIT 200",
            [$roomId, (int) $root->id]
        )->result();
        return [
            'root'    => $root,
            'replies' => $this->enrichMessages($replies, $viewerId),
        ];
    }

    /**
     * #7 Catat konfirmasi wajib anggota (paham / setuju / diskusi) pada suatu pesan.
     */
    public function setAcknowledge($msgId, $penggunaId, $status, $note = '', $isAdmin = false)
    {
        $status = strtolower(trim((string) $status));
        if (!in_array($status, $this->getAllowedAckStatuses(), true)) {
            return ['error' => 'Status konfirmasi tidak valid.'];
        }
        $msg = $this->getMessageById((int) $msgId);
        if (!$msg || (int) ($msg->is_deleted ?? 0) === 1 || (int) ($msg->require_ack ?? 0) !== 1) {
            return ['error' => 'Pesan ini tidak memerlukan konfirmasi.'];
        }
        $roomId = (int) $msg->room_id;
        if (!$this->isMember($roomId, $penggunaId, $isAdmin)) {
            return ['error' => 'Anda bukan anggota room ini.'];
        }
        $canonical = $this->getCanonicalUserId($penggunaId);
        $cleanNote = $this->_cut(trim((string) $note), 240);
        $now = date('Y-m-d H:i:s');

        $this->db->query(
            "INSERT INTO internal_chat_acknowledges (message_id, room_id, pengguna_id, status, note, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), note = VALUES(note), updated_at = VALUES(updated_at)",
            [(int) $msgId, $roomId, $canonical, $status, ($cleanNote !== '' ? $cleanNote : null), $now, $now]
        );
        $this->db->where('id', (int) $msgId)->update('internal_chat_messages', ['updated_at' => $now]);

        return [
            'message' => $this->getEnrichedMessageById($msgId, $penggunaId),
        ];
    }

    /**
     * #4 Pengingat Follow-Up Pesan (untuk diri sendiri atau PIC lain di room).
     */
    public function createReminder($roomId, $msgId, $creatorId, $targetUserId, $remindAt, $note = '', $isAdmin = false)
    {
        $roomId = (int) $roomId;
        $msgId = (int) $msgId;
        if (!$this->isMember($roomId, $creatorId, $isAdmin)) {
            return ['error' => 'Anda bukan anggota room ini.'];
        }
        $msg = $this->getMessageById($msgId);
        if (!$msg || (int) $msg->room_id !== $roomId || (int) ($msg->is_deleted ?? 0) === 1) {
            return ['error' => 'Pesan target pengingat tidak ditemukan.'];
        }
        $targetCanonical = $targetUserId > 0 ? $this->getCanonicalUserId($targetUserId) : $this->getCanonicalUserId($creatorId);
        if (!$this->isMember($roomId, $targetCanonical, $this->hasAdminInLinkedIds([$targetCanonical]))) {
            return ['error' => 'PIC tujuan bukan anggota room ini.'];
        }
        $cleanNote = $this->_cut(trim((string) $note), 240);
        $this->db->insert('internal_chat_reminders', [
            'room_id'        => $roomId,
            'message_id'     => $msgId,
            'created_by'     => $this->getCanonicalUserId($creatorId),
            'target_user_id' => $targetCanonical,
            'note'           => $cleanNote !== '' ? $cleanNote : null,
            'remind_at'      => $remindAt,
            'status'         => 'pending',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $remId = (int) $this->db->insert_id();
        return [
            'id'        => $remId,
            'remind_at' => $remindAt,
            'reminders' => $this->getRoomReminders($roomId, $creatorId, $isAdmin),
        ];
    }

    public function getRoomReminders($roomId, $viewerId, $isAdmin = false)
    {
        $qb = $this->db
            ->select('r.id, r.room_id, r.message_id, r.created_by, r.target_user_id, r.note, r.remind_at, r.status, pt.nama AS target_name, pc.nama AS creator_name, m.message AS msg_snippet')
            ->from('internal_chat_reminders r')
            ->join('pengguna pt', 'pt.pengguna_id = r.target_user_id', 'left')
            ->join('pengguna pc', 'pc.pengguna_id = r.created_by', 'left')
            ->join('internal_chat_messages m', 'm.id = r.message_id', 'left')
            ->where('r.room_id', (int) $roomId)
            ->where('r.status', 'pending');
        if (!$isAdmin) {
            $linked = $this->getLinkedUserIds($viewerId);
            if (!empty($linked)) {
                $qb->group_start()
                    ->where_in('r.target_user_id', $linked)
                    ->or_where_in('r.created_by', $linked)
                    ->group_end();
            }
        }
        return $qb->order_by('r.remind_at', 'ASC')->limit(30)->get()->result();
    }

    public function cancelReminder($reminderId, $penggunaId, $isAdmin = false)
    {
        $rem = $this->db->get_where('internal_chat_reminders', ['id' => (int) $reminderId, 'status' => 'pending'])->row();
        if (!$rem) {
            return ['error' => 'Pengingat tidak ditemukan atau sudah terkirim.'];
        }
        $linked = $this->getLinkedUserIds($penggunaId);
        if (!$isAdmin && !in_array((int) $rem->created_by, $linked, true) && !in_array((int) $rem->target_user_id, $linked, true)) {
            return ['error' => 'Anda tidak berhak membatalkan pengingat ini.'];
        }
        $this->db->where('id', (int) $reminderId)->update('internal_chat_reminders', ['status' => 'cancelled']);
        return ['ok' => true, 'room_id' => (int) $rem->room_id];
    }

    /**
     * Eksekusi pengingat follow-up yang sudah jatuh tempo (throttle 1x / 60 detik agar ringan).
     */
    public function processDueReminders($force = false)
    {
        $stampFile = defined('FCPATH') ? (FCPATH . 'uploads/internal_chat/.last_reminders') : '';
        if (!$force && $stampFile !== '' && is_file($stampFile)) {
            $lastRun = (int) @filemtime($stampFile);
            if ($lastRun > 0 && (time() - $lastRun) < 60) {
                return 0;
            }
        }
        if ($stampFile !== '') {
            $dir = dirname($stampFile);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (is_dir($dir)) {
                @touch($stampFile);
            }
        }

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $now = date('Y-m-d H:i:s');
        $due = @$this->db
            ->select('r.*, pt.nama AS target_name, pc.nama AS creator_name, m.message AS msg_snippet')
            ->from('internal_chat_reminders r')
            ->join('pengguna pt', 'pt.pengguna_id = r.target_user_id', 'left')
            ->join('pengguna pc', 'pc.pengguna_id = r.created_by', 'left')
            ->join('internal_chat_messages m', 'm.id = r.message_id', 'left')
            ->where('r.status', 'pending')
            ->where('r.remind_at <=', $now)
            ->order_by('r.remind_at', 'ASC')
            ->limit(15)
            ->get()
            ->result();

        $sentCount = 0;
        foreach ((array) $due as $rem) {
            // Klaim atomik agar request polling bersamaan tidak mengirim dua kali
            @$this->db
                ->where('id', (int) $rem->id)
                ->where('status', 'pending')
                ->update('internal_chat_reminders', ['status' => 'sent', 'sent_at' => $now]);
            if ($this->db->affected_rows() <= 0) {
                continue;
            }

            $targetId = (int) $rem->target_user_id;
            $targetName = trim((string) ($rem->target_name ?: ('User #' . $targetId)));
            $snippet = $this->_cut(trim(preg_replace('/\s+/', ' ', (string) ($rem->msg_snippet ?? ''))), 120);
            $body = "⏰ Pengingat Follow-Up untuk @{$targetName}";
            if (!empty($rem->note)) {
                $body .= "\nCatatan: " . trim((string) $rem->note);
            }
            if ($snippet !== '') {
                $body .= "\nPesan terkait: \"" . $snippet . "\"";
            }

            // Kirim pesan pengingat sebagai Sistem Office + tandai target di mention_ids
            $insert = [
                'room_id'     => (int) $rem->room_id,
                'sender_id'   => 0,
                'message'     => $body,
                'reply_to_id' => (int) $rem->message_id,
                'mention_ids' => json_encode([$targetId]),
                'is_system'   => 0,
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
            @$this->db->insert('internal_chat_messages', $insert);
            $newMsgId = (int) $this->db->insert_id();
            if ($newMsgId > 0) {
                @$this->db->where('id', (int) $rem->room_id)->update('internal_chat_rooms', [
                    'last_message_at'      => $now,
                    'last_message_preview' => $this->_cut('Sistem Office: ⏰ Pengingat untuk ' . $targetName, 250),
                    'updated_at'           => $now,
                ]);
                $this->sendMentionWaNotifications(
                    (int) $rem->room_id,
                    [$targetId],
                    'Pengingat Office',
                    $body,
                    $newMsgId,
                    false
                );
                $sentCount++;
            }
        }
        $this->db->db_debug = $origDebug;
        return $sentCount;
    }

    /**
     * #6 Susun data lengkap Notulen & Ringkasan Case untuk tampilan cetak / ekspor PDF browser.
     */
    public function buildRoomMinutesData($roomId, $viewerId = 0)
    {
        $roomId = (int) $roomId;
        $room = $this->getRoomById($roomId);
        if (!$room) {
            return null;
        }
        $members = $this->getRoomMembers($roomId);
        $decisions = $this->getRoomDecisions($roomId);
        $gdriveFiles = $this->getRoomGdriveFiles($roomId);

        $pollRows = $this->db
            ->select('m.*, COALESCE(p.nama, "Sistem Office") AS sender_name')
            ->from('internal_chat_messages m')
            ->join('pengguna p', 'p.pengguna_id = m.sender_id', 'left')
            ->where('m.room_id', $roomId)
            ->where('m.is_deleted', 0)
            ->where('m.poll_json IS NOT NULL', null, FALSE)
            ->where("m.poll_json <> ''", null, FALSE)
            ->order_by('m.id', 'ASC')
            ->get()
            ->result();
        $polls = $this->enrichMessages($pollRows, $viewerId);

        $ackRows = $this->db
            ->select('m.*, COALESCE(p.nama, "Sistem Office") AS sender_name')
            ->from('internal_chat_messages m')
            ->join('pengguna p', 'p.pengguna_id = m.sender_id', 'left')
            ->where('m.room_id', $roomId)
            ->where('m.is_deleted', 0)
            ->where('m.require_ack', 1)
            ->order_by('m.id', 'ASC')
            ->get()
            ->result();
        $acks = $this->enrichMessages($ackRows, $viewerId);

        $statRow = $this->db->query(
            "SELECT
                COUNT(*) AS total_messages,
                SUM(CASE WHEN thread_root_id IS NOT NULL THEN 1 ELSE 0 END) AS thread_replies,
                MIN(created_at) AS first_at,
                MAX(created_at) AS last_at
             FROM internal_chat_messages
             WHERE room_id = ? AND is_deleted = 0 AND is_system = 0",
            [$roomId]
        )->row();

        return [
            'room'         => $room,
            'members'      => $members,
            'decisions'    => $decisions,
            'polls'        => $polls,
            'acks'         => $acks,
            'gdrive_files' => $gdriveFiles,
            'stats'        => [
                'total_messages' => (int) ($statRow->total_messages ?? 0),
                'thread_replies' => (int) ($statRow->thread_replies ?? 0),
                'decisions'      => count($decisions),
                'polls'          => count($polls),
                'acks'           => count($acks),
                'gdrive_files'   => count($gdriveFiles),
                'first_at'       => (string) ($statRow->first_at ?? $room->created_at),
                'last_at'        => (string) ($statRow->last_at ?? $room->last_message_at),
            ],
        ];
    }

    /**
     * Pure helper: menyaring daftar pengetik aktif (belum kedaluwarsa & bukan viewer sendiri).
     */
    public function pruneTypingEntries($entries, $nowTs = null, $excludeCanonicalId = 0)
    {
        $now = ($nowTs !== null) ? (int) $nowTs : time();
        $exclude = (int) $excludeCanonicalId;
        $active = [];
        $visible = [];

        if (!is_array($entries)) {
            return ['active' => [], 'names' => []];
        }
        foreach ($entries as $uidKey => $row) {
            if (!is_array($row)) {
                continue;
            }
            $uid = (int) $uidKey;
            $exp = (int) ($row['expires_at'] ?? 0);
            $name = trim((string) ($row['name'] ?? ''));
            if ($uid <= 0 || $exp <= $now || $name === '') {
                continue;
            }
            $active[(string) $uid] = [
                'name'       => $name,
                'expires_at' => $exp,
                'updated_at' => (int) ($row['updated_at'] ?? $now),
            ];
            if ($exclude <= 0 || $uid !== $exclude) {
                $visible[] = [
                    'name'       => $name,
                    'updated_at' => (int) ($row['updated_at'] ?? $now),
                ];
            }
        }

        usort($visible, function ($a, $b) {
            if ($a['updated_at'] !== $b['updated_at']) {
                return $b['updated_at'] <=> $a['updated_at'];
            }
            return strcasecmp($a['name'], $b['name']);
        });

        $names = [];
        foreach ($visible as $v) {
            if (!in_array($v['name'], $names, true)) {
                $names[] = $v['name'];
            }
        }
        return ['active' => $active, 'names' => $names];
    }

    private function _typingFilePath($roomId)
    {
        $roomId = (int) $roomId;
        if ($roomId <= 0 || !defined('FCPATH')) {
            return '';
        }
        return FCPATH . 'uploads/internal_chat/.typing/room_' . $roomId . '.json';
    }

    /**
     * Simpan / hapus status mengetik user pada room di file ephemeral per-room (nol beban query DB).
     * shortcut: state file lokal di disk server, upgrade ke Redis jika suatu saat multi-node web server.
     */
    public function setTyping($roomId, $penggunaId, $userName = '', $isTyping = true)
    {
        $path = $this->_typingFilePath($roomId);
        if ($path === '') {
            return false;
        }
        $canonical = $this->getCanonicalUserId($penggunaId);
        if ($canonical <= 0) {
            return false;
        }
        if (!$isTyping && !is_file($path)) {
            return true;
        }

        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!is_dir($dir)) {
            return false;
        }

        $fp = @fopen($path, 'c+');
        if (!$fp) {
            return false;
        }
        $shouldUnlink = false;
        if (@flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $decoded = ($raw !== false && $raw !== '') ? json_decode($raw, true) : [];
            $now = time();
            $pruned = $this->pruneTypingEntries(is_array($decoded) ? $decoded : [], $now, 0);
            $active = $pruned['active'];

            if ($isTyping) {
                $displayName = $this->formatChatDisplayName($canonical, $userName);
                if ($displayName === '') {
                    $displayName = 'Rekan Tim';
                }
                $active[(string) $canonical] = [
                    'name'       => $displayName,
                    'expires_at' => $now + self::TYPING_TTL_SECONDS,
                    'updated_at' => $now,
                ];
            } else {
                unset($active[(string) $canonical]);
            }

            if (empty($active)) {
                @ftruncate($fp, 0);
                $shouldUnlink = true;
            } else {
                @rewind($fp);
                @ftruncate($fp, 0);
                @fwrite($fp, json_encode($active, JSON_UNESCAPED_UNICODE));
                @fflush($fp);
            }
            @flock($fp, LOCK_UN);
        }
        @fclose($fp);
        if ($shouldUnlink) {
            @unlink($path);
        }
        return true;
    }

    public function clearTyping($roomId, $penggunaId)
    {
        return $this->setTyping($roomId, $penggunaId, '', false);
    }

    public function getTypingUsers($roomId, $viewerId)
    {
        $path = $this->_typingFilePath($roomId);
        if ($path === '' || !is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        $now = time();
        $exclude = $this->getCanonicalUserId($viewerId);
        $pruned = $this->pruneTypingEntries(is_array($decoded) ? $decoded : [], $now, $exclude);
        if (empty($pruned['active'])) {
            $mtime = (int) @filemtime($path);
            if ($mtime > 0 && ($now - $mtime) >= self::TYPING_TTL_SECONDS) {
                @unlink($path);
            }
        }
        return $pruned['names'];
    }

    /**
     * Toggle pesan berbintang (personal per-user, mengikuti akun tertaut) seperti WhatsApp.
     */
    public function toggleStar($msgId, $penggunaId, $isAdmin = false)
    {
        $msgId = (int) $msgId;
        $msg = $this->getMessageById($msgId);
        if (!$msg || (int) ($msg->is_deleted ?? 0) === 1 || (int) ($msg->is_system ?? 0) === 1) {
            return ['error' => 'Pesan tidak valid untuk diberi bintang.'];
        }
        $roomId = (int) $msg->room_id;
        if (!$this->isMember($roomId, $penggunaId, $isAdmin)) {
            return ['error' => 'Anda bukan anggota room ini.'];
        }
        $canonical = $this->getCanonicalUserId($penggunaId);
        $linkedIds = $this->getLinkedUserIds($canonical);

        $existing = $this->db
            ->select('id')
            ->from('internal_chat_stars')
            ->where('message_id', $msgId)
            ->where_in('pengguna_id', $linkedIds)
            ->limit(1)
            ->get()
            ->row();

        if ($existing) {
            $this->db
                ->where('message_id', $msgId)
                ->where_in('pengguna_id', $linkedIds)
                ->delete('internal_chat_stars');
            $starred = false;
        } else {
            @$this->db->query(
                "INSERT IGNORE INTO internal_chat_stars (message_id, room_id, pengguna_id, created_at) VALUES (?, ?, ?, ?)",
                [$msgId, $roomId, $canonical, date('Y-m-d H:i:s')]
            );
            $starred = true;
        }

        return [
            'starred' => $starred,
            'message' => $this->getEnrichedMessageById($msgId, $penggunaId),
        ];
    }

    /**
     * Daftar pesan berbintang milik user (bisa lintas semua room atau difilter 1 room).
     */
    public function getStarredMessages($penggunaId, $roomId = 0, $limit = 60, $isAdmin = false)
    {
        $linkedIds = $this->getLinkedUserIds($penggunaId);
        if (empty($linkedIds)) {
            return [];
        }
        $roomId = (int) $roomId;
        $limit = max(1, min(100, (int) $limit));

        $ph = implode(',', array_fill(0, count($linkedIds), '?'));
        $params = $linkedIds;
        $roomSql = '';
        if ($roomId > 0) {
            $roomSql = 'AND s.room_id = ?';
            $params[] = $roomId;
        }
        $memberJoinSql = '';
        if (!$isAdmin) {
            $memberJoinSql = "INNER JOIN (
                    SELECT DISTINCT room_id
                    FROM internal_chat_members
                    WHERE pengguna_id IN ({$ph})
                ) mem ON mem.room_id = m.room_id";
            $params = array_merge($params, $linkedIds);
        }

        $sql = "SELECT
                    m.id,
                    m.room_id,
                    r.title AS room_title,
                    r.room_type,
                    COALESCE(p.nama, CASE WHEN m.sender_id = 0 THEN 'Sistem Office' ELSE NULL END) AS sender_name,
                    m.message,
                    m.gdrive_title,
                    m.image_path,
                    m.card_json,
                    m.poll_json,
                    m.created_at,
                    MAX(s.created_at) AS starred_at
                FROM internal_chat_stars s
                INNER JOIN internal_chat_messages m ON m.id = s.message_id AND m.is_deleted = 0 AND m.is_system = 0
                INNER JOIN internal_chat_rooms r ON r.id = m.room_id AND r.deleted_at IS NULL
                {$memberJoinSql}
                LEFT JOIN pengguna p ON p.pengguna_id = m.sender_id
                WHERE s.pengguna_id IN ({$ph})
                  {$roomSql}
                GROUP BY m.id
                ORDER BY starred_at DESC
                LIMIT {$limit}";

        $rows = $this->db->query($sql, $params)->result();
        $out = [];
        foreach ((array) $rows as $r) {
            $snippet = trim((string) ($r->message ?? ''));
            if ($snippet === '' && !empty($r->card_json)) {
                $c = @json_decode($r->card_json, true);
                $snippet = '[' . strtoupper($c['type'] ?? 'Card') . '] ' . ($c['title'] ?? '');
            } elseif ($snippet === '' && !empty($r->poll_json)) {
                $pl = @json_decode($r->poll_json, true);
                $snippet = ($pl['kind'] ?? '') === 'checklist'
                    ? ('[Checklist] ' . ($pl['title'] ?? ''))
                    : ('[Polling] ' . ($pl['question'] ?? ''));
            } elseif ($snippet === '' && !empty($r->image_path)) {
                $snippet = $this->isPdfAttachmentPath($r->image_path)
                    ? ('[PDF] ' . $this->extractAttachmentDisplayName($r->image_path, (int) $r->id))
                    : '[Foto]';
            } elseif ($snippet === '' && !empty($r->gdrive_title)) {
                $snippet = '[GDrive] ' . $r->gdrive_title;
            }
            $out[] = [
                'id'          => (int) $r->id,
                'room_id'     => (int) $r->room_id,
                'room_title'  => (string) $r->room_title,
                'room_type'   => (string) $r->room_type,
                'sender_name' => $this->formatChatDisplayName(0, $r->sender_name ?: 'Pengguna'),
                'snippet'     => $this->_cut(preg_replace('/\s+/', ' ', $snippet), 160),
                'created_at'  => $r->created_at,
                'starred_at'  => $r->starred_at,
            ];
        }
        return $out;
    }

    public function getTypingUsersForRooms($roomIds, $viewerId)
    {
        $map = [];
        foreach ((array) $roomIds as $rid) {
            $rid = (int) $rid;
            if ($rid <= 0) {
                continue;
            }
            $names = $this->getTypingUsers($rid, $viewerId);
            if (!empty($names)) {
                $map[(string) $rid] = $names;
            }
        }
        return $map;
    }
}
