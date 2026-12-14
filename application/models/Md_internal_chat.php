<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_internal_chat extends CI_Model
{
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
            `status` ENUM('ongoing','finished') NOT NULL DEFAULT 'ongoing',
            `ref_type` VARCHAR(40) DEFAULT NULL,
            `ref_id` VARCHAR(64) DEFAULT NULL,
            `ref_label` VARCHAR(255) DEFAULT NULL,
            `ref_url` VARCHAR(255) DEFAULT NULL,
            `is_default` TINYINT(1) NOT NULL DEFAULT 0,
            `created_by` INT(11) NOT NULL DEFAULT 0,
            `last_message_at` DATETIME DEFAULT NULL,
            `last_message_preview` VARCHAR(255) DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_divisi_default` (`divisi_id`),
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
            `reply_to_id` INT(11) DEFAULT NULL,
            `forwarded_from_id` INT(11) DEFAULT NULL,
            `is_system` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_room_msg` (`room_id`, `id`),
            KEY `idx_reply_to` (`reply_to_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->db->db_debug = $origDebug;
    }

    /**
     * Sinkronisasi otomatis grup default berdasarkan tabel `divisi`
     * dan memastikan anggota divisi terkait terdaftar di room divisinya.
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

        $divisions = @$this->db
            ->select('id_divisi, nama, deskripsi')
            ->from('divisi')
            ->where('status', 1)
            ->where('is_active', 1)
            ->order_by('nama', 'ASC')
            ->get()
            ->result();

        if (!empty($divisions)) {
            $now = date('Y-m-d H:i:s');
            foreach ($divisions as $div) {
                $divId = (int) $div->id_divisi;
                if ($divId <= 0) {
                    continue;
                }
                $room = $this->db->get_where('internal_chat_rooms', ['divisi_id' => $divId])->row();
                if (!$room) {
                    $this->db->insert('internal_chat_rooms', [
                        'room_type'            => 'division',
                        'title'                => 'Divisi ' . trim((string) $div->nama),
                        'description'          => !empty($div->deskripsi) ? $div->deskripsi : ('Grup komunikasi umum divisi ' . trim((string) $div->nama)),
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
                    $roomId = (int) $room->id;
                }

                if ($roomId > 0) {
                    @$this->db->query(
                        "INSERT IGNORE INTO `internal_chat_members` (`room_id`, `pengguna_id`, `role`, `joined_at`)
                         SELECT ?, `pengguna_id`, 'member', ?
                         FROM `pengguna`
                         WHERE `id_divisi` = ? AND `is_active` = 1",
                        [$roomId, $now, $divId]
                    );
                }
            }
        }

        $this->db->db_debug = $origDebug;
    }

    public function isMember($roomId, $penggunaId)
    {
        $row = $this->db
            ->select('id, role')
            ->from('internal_chat_members')
            ->where('room_id', (int) $roomId)
            ->where('pengguna_id', (int) $penggunaId)
            ->limit(1)
            ->get()
            ->row();
        return $row ?: null;
    }

    public function getTotalUnread($penggunaId)
    {
        $uid = (int) $penggunaId;
        if ($uid <= 0) {
            return 0;
        }
        $row = $this->db->query(
            "SELECT COUNT(msg.id) AS total_unread
             FROM internal_chat_members mem
             INNER JOIN internal_chat_messages msg
                ON msg.room_id = mem.room_id
               AND msg.id > mem.last_read_message_id
               AND msg.sender_id <> ?
             WHERE mem.pengguna_id = ?",
            [$uid, $uid]
        )->row();
        return $row ? (int) $row->total_unread : 0;
    }

    public function getRoomsForUser($penggunaId, $roomType = '', $status = '', $search = '')
    {
        $uid = (int) $penggunaId;
        $params = [$uid, $uid];
        $whereSql = "WHERE mem.pengguna_id = ?";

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
                    mem.role AS my_role,
                    mem.last_read_message_id,
                    (SELECT COUNT(*) FROM internal_chat_members m2 WHERE m2.room_id = r.id) AS member_count,
                    (SELECT COUNT(*) FROM internal_chat_messages msg
                      WHERE msg.room_id = r.id
                        AND msg.id > mem.last_read_message_id
                        AND msg.sender_id <> ?) AS unread_count
                FROM internal_chat_members mem
                INNER JOIN internal_chat_rooms r ON r.id = mem.room_id
                {$whereSql}
                ORDER BY COALESCE(r.last_message_at, r.created_at) DESC, r.id DESC";

        return $this->db->query($sql, $params)->result();
    }

    public function getRoomById($roomId)
    {
        return $this->db->get_where('internal_chat_rooms', ['id' => (int) $roomId])->row();
    }

    public function getRoomMembers($roomId)
    {
        return $this->db
            ->select('m.pengguna_id, m.role, m.joined_at, p.nama, p.jabatan, d.nama AS nama_divisi')
            ->from('internal_chat_members m')
            ->join('pengguna p', 'p.pengguna_id = m.pengguna_id', 'inner')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('m.room_id', (int) $roomId)
            ->order_by("FIELD(m.role, 'owner', 'member')", '', FALSE)
            ->order_by('p.nama', 'ASC')
            ->get()
            ->result();
    }

    public function getRoomGdriveFiles($roomId)
    {
        return $this->db
            ->select('msg.id, msg.gdrive_url, msg.gdrive_title, msg.gdrive_file_id, msg.gdrive_kind, msg.created_at, p.nama AS sender_name')
            ->from('internal_chat_messages msg')
            ->join('pengguna p', 'p.pengguna_id = msg.sender_id', 'left')
            ->where('msg.room_id', (int) $roomId)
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
        return $this->db
            ->select('r.id, r.title, r.status')
            ->from('internal_chat_rooms r')
            ->join('internal_chat_members m', 'm.room_id = r.id', 'inner')
            ->where('r.ref_type', $refType)
            ->where('r.ref_id', (string) $refId)
            ->where('m.pengguna_id', (int) $penggunaId)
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

        // Pembuat otomatis jadi owner
        $this->db->insert('internal_chat_members', [
            'room_id'     => $roomId,
            'pengguna_id' => (int) $creatorId,
            'role'        => 'owner',
            'joined_at'   => $now,
        ]);

        // Anggota yang dipilih
        $cleanIds = [];
        foreach ((array) $memberIds as $mid) {
            $mid = (int) $mid;
            if ($mid > 0 && $mid !== (int) $creatorId) {
                $cleanIds[$mid] = $mid;
            }
        }
        foreach ($cleanIds as $mid) {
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
        $addedNames = [];
        foreach ((array) $memberIds as $mid) {
            $mid = (int) $mid;
            if ($mid <= 0) {
                continue;
            }
            if ($this->isMember($roomId, $mid)) {
                continue;
            }
            $user = $this->db->select('pengguna_id, nama')->get_where('pengguna', ['pengguna_id' => $mid, 'is_active' => 1])->row();
            if (!$user) {
                continue;
            }
            $this->db->query(
                "INSERT IGNORE INTO internal_chat_members (room_id, pengguna_id, role, joined_at) VALUES (?, ?, 'member', ?)",
                [(int) $roomId, $mid, $now]
            );
            $addedNames[] = $user->nama;
        }

        if (!empty($addedNames)) {
            $this->insertSystemMessage($roomId, $actorId, $actorName . ' menambahkan ' . implode(', ', $addedNames) . ' ke room.');
        }
        return count($addedNames);
    }

    public function removeMember($roomId, $targetId, $actorId, $actorName)
    {
        $target = $this->db->select('nama')->get_where('pengguna', ['pengguna_id' => (int) $targetId])->row();
        $this->db
            ->where('room_id', (int) $roomId)
            ->where('pengguna_id', (int) $targetId)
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

        // Ambil pesan terbaru (limit), lalu urutkan ASC untuk tampilan chat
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
                        m.reply_to_id,
                        rm.message AS reply_message,
                        rm.gdrive_title AS reply_gdrive_title,
                        rm.gdrive_url AS reply_gdrive_url,
                        rp.nama AS reply_sender_name,
                        m.forwarded_from_id,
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

        // Jika user paste link GDrive langsung di teks tanpa input terpisah, auto-deteksi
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

        if ($text === '' && !$parsedDrive) {
            return ['error' => 'Pesan atau link Google Drive tidak boleh kosong.'];
        }

        // Validasi reply_to_id harus berasal dari room yang sama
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
        $insert = [
            'room_id'           => $roomId,
            'sender_id'         => $senderId,
            'message'           => $text !== '' ? $text : null,
            'gdrive_url'        => $parsedDrive ? $parsedDrive['url'] : null,
            'gdrive_title'      => ($parsedDrive && $gdriveTitle !== '') ? $gdriveTitle : null,
            'gdrive_file_id'    => $parsedDrive ? $parsedDrive['file_id'] : null,
            'gdrive_kind'       => $parsedDrive ? $parsedDrive['kind'] : null,
            'reply_to_id'       => $replyToId,
            'forwarded_from_id' => $forwardedFromId,
            'is_system'         => 0,
            'created_at'        => $now,
        ];

        $this->db->insert('internal_chat_messages', $insert);
        $msgId = (int) $this->db->insert_id();

        $previewText = $text !== ''
            ? $text
            : ('[GDrive] ' . ($gdriveTitle !== '' ? $gdriveTitle : 'Lampiran Google Drive'));
        $preview = mb_substr($senderName . ': ' . preg_replace('/\s+/', ' ', $previewText), 0, 250);

        $this->db->where('id', $roomId)->update('internal_chat_rooms', [
            'last_message_at'      => $now,
            'last_message_preview' => $preview,
            'updated_at'           => $now,
        ]);

        $this->markAsRead($roomId, $senderId, $msgId);

        $rows = $this->getMessages($roomId, $msgId - 1, 1);
        return ['message' => !empty($rows) ? $rows[0] : null];
    }

    public function markAsRead($roomId, $penggunaId, $lastMsgId = 0)
    {
        $roomId = (int) $roomId;
        $penggunaId = (int) $penggunaId;
        $lastMsgId = (int) $lastMsgId;

        if ($lastMsgId <= 0) {
            $maxRow = $this->db->select_max('id')->get_where('internal_chat_messages', ['room_id' => $roomId])->row();
            $lastMsgId = $maxRow ? (int) $maxRow->id : 0;
        }
        if ($lastMsgId <= 0) {
            return;
        }

        $this->db->query(
            "UPDATE internal_chat_members
             SET last_read_message_id = GREATEST(last_read_message_id, ?)
             WHERE room_id = ? AND pengguna_id = ?",
            [$lastMsgId, $roomId, $penggunaId]
        );
    }

    public function getActiveUsers($q = '')
    {
        $this->db
            ->select('p.pengguna_id, p.nama, p.jabatan, d.nama AS nama_divisi')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('p.is_active', 1);

        $q = trim((string) $q);
        if ($q !== '') {
            $this->db->group_start()
                ->like('p.nama', $q)
                ->or_like('p.jabatan', $q)
                ->or_like('d.nama', $q)
                ->group_end();
        }

        return $this->db
            ->order_by('p.nama', 'ASC')
            ->limit(250)
            ->get()
            ->result();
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
                    (int) ($r->id_pemberi ?? 0),
                    (int) ($r->id_penerima ?? 0),
                    (int) ($r->id_mengetahui ?? 0),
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
                    'suggested_members' => array_values(array_filter([(int) ($r->id_pengaju ?? 0)])),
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
                    (int) ($r->pengguna_id ?? 0),
                    (int) ($r->idmarketing2 ?? 0),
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
                    (int) ($r->id_pembuat ?? 0),
                    (int) ($r->id_penerima ?? 0),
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
