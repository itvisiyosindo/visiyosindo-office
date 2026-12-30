<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Internal_chat extends CI_Controller
{
    private $_meCache = null;

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        grantAccessFor('all');
        $this->load->model('md_internal_chat');

        // Baca data session user sekali lalu lepaskan session lock agar polling & kirim pesan tidak saling tunggu
        $this->_meCache = $this->_buildMeFromSession();
        if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
    }

    private function _buildMeFromSession()
    {
        $id = (int) sessPenggunaId();
        $nama = (string) $this->session->userdata('nama');
        if ($nama === '' && $id > 0) {
            $row = $this->db->select('nama')->get_where('pengguna', ['pengguna_id' => $id])->row();
            $nama = $row ? $row->nama : 'User #' . $id;
        }
        $nama = $this->md_internal_chat->formatChatDisplayName($id, $nama);
        $linkedIds = $this->md_internal_chat->getLinkedUserIds($id);
        $isSessionAdmin = isAdmin();
        $isAdmin = $isSessionAdmin || $this->md_internal_chat->hasAdminInLinkedIds($linkedIds);
        $canPurge = $this->md_internal_chat->canUserPurgeMessages($id, $isAdmin);
        return [
            'id'                 => $id,
            'linked_ids'         => $linkedIds,
            'nama'               => $nama,
            'is_admin'           => $isAdmin,
            'is_session_admin'   => $isSessionAdmin,
            'can_purge_messages' => $canPurge,
        ];
    }

    private function _json($payload, $statusCode = 200)
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_header('Pragma: no-cache')
            ->set_header('Expires: 0')
            ->set_header('Content-Length: ' . strlen($json))
            ->set_output($json)
            ->_display();
        exit;
    }

    /**
     * Kirim response JSON & tutup koneksi HTTP ke browser segera sebelum menjalankan pekerjaan background
     * (seperti memasukkan notifikasi WA mention ke tbl_wa_queue) agar tombol Kirim tidak pernah freeze.
     */
    private function _jsonAndContinue($payload, $statusCode = 200)
    {
        @ignore_user_abort(true);
        @ini_set('zlib.output_compression', '0');

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        http_response_code((int) $statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Encoding: none');
        header('Content-Length: ' . strlen($json));
        header('Connection: close');
        echo $json;
        @flush();

        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            @litespeed_finish_request();
        }
    }

    private function _me()
    {
        if ($this->_meCache === null) {
            $this->_meCache = $this->_buildMeFromSession();
        }
        return $this->_meCache;
    }

    public function app()
    {
        $this->load->view('pages/v_internal_chat_app');
    }

    public function unread_count()
    {
        $me = $this->_me();
        $this->md_internal_chat->syncDefaultDivisionRooms();
        $this->md_internal_chat->processDueReminders();
        $total = $this->md_internal_chat->getTotalUnread($me['id']);
        $latest = $total > 0 ? $this->md_internal_chat->getLatestUnreadNotification($me['id']) : null;
        $this->_json([
            'status'       => 'ok',
            'total_unread' => $total,
            'latest_notif' => $latest,
        ]);
    }

    public function rooms()
    {
        $me = $this->_me();
        $this->md_internal_chat->syncDefaultDivisionRooms();
        $this->md_internal_chat->cleanupExpiredImages();
        $this->md_internal_chat->processDueReminders();

        $type = trim((string) $this->input->get('type', TRUE));
        $status = trim((string) $this->input->get('status', TRUE));
        $search = trim((string) $this->input->get('q', TRUE));

        $rooms = $this->md_internal_chat->getRoomsForUser($me['id'], $type, $status, $search, !empty($me['is_admin']));
        if ($type === '' && $status === '' && $search === '') {
            $totalUnread = 0;
            foreach ($rooms as $rm) {
                $totalUnread += (int) ($rm->unread_count ?? 0);
            }
        } else {
            $totalUnread = $this->md_internal_chat->getTotalUnread($me['id']);
        }
        $latestNotif = $totalUnread > 0
            ? $this->md_internal_chat->getLatestUnreadNotification($me['id'])
            : null;
        $roomIds = [];
        foreach ($rooms as $rm) {
            $roomIds[] = (int) $rm->id;
        }
        $typingMap = $this->md_internal_chat->getTypingUsersForRooms($roomIds, $me['id']);

        $this->_json([
            'status'       => 'ok',
            'me'           => $me,
            'total_unread' => $totalUnread,
            'latest_notif' => $latestNotif,
            'rooms'        => $rooms,
            'typing_map'   => $typingMap,
            'ui_version'   => Md_internal_chat::CHAT_UI_VERSION,
        ]);
    }

    public function room_detail($roomId = 0)
    {
        $me = $this->_me();
        $roomId = (int) $roomId;
        $membership = $this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']));
        if (!$membership) {
            $this->_json(['status' => 'error', 'msg' => 'Anda tidak memiliki akses ke room ini.'], 403);
        }

        $room = $this->md_internal_chat->getRoomById($roomId);
        if (!$room) {
            $this->_json(['status' => 'error', 'msg' => 'Room tidak ditemukan.'], 404);
        }

        $this->_json([
            'status'       => 'ok',
            'room'         => $room,
            'my_role'            => $membership->role,
            'can_manage'         => ($membership->role === 'owner' || $me['is_admin']),
            'can_manage_members' => (in_array($membership->role, ['owner', 'admin'], true) || $me['is_admin']),
            'members'      => $this->md_internal_chat->getRoomMembers($roomId),
            'decisions'    => $this->md_internal_chat->getRoomDecisions($roomId),
            'reminders'    => $this->md_internal_chat->getRoomReminders($roomId, $me['id'], !empty($me['is_admin'])),
            'gdrive_files' => $this->md_internal_chat->getRoomGdriveFiles($roomId),
        ]);
    }

    public function messages($roomId = 0)
    {
        $me = $this->_me();
        $roomId = (int) $roomId;
        $membership = $this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']));
        if (!$membership) {
            $this->_json(['status' => 'error', 'msg' => 'Anda tidak memiliki akses ke room ini.'], 403);
        }

        $afterId = (int) $this->input->get('after_id');
        $beforeId = (int) $this->input->get('before_id');
        $aroundId = (int) $this->input->get('around_id');
        $syncSince = trim((string) $this->input->get('sync_since', TRUE));
        $limit = (int) $this->input->get('limit');
        if ($limit <= 0) {
            $limit = 50;
        }

        $isInitial = ($afterId === 0 && $beforeId === 0 && $aroundId === 0);
        if ($isInitial || $aroundId > 0) {
            $this->md_internal_chat->cleanupExpiredImages();
        }

        // Ambil posisi baca lama SEBELUM markAsRead agar tahu pesan @mention & posisi awal belum dibaca
        $prevReadId = ($isInitial || $aroundId > 0)
            ? $this->md_internal_chat->getUserPreviousLastReadId($roomId, $me['id'])
            : 0;
        $unreadStart = $isInitial
            ? $this->md_internal_chat->getUnreadStartInfo($roomId, $me['id'], $prevReadId)
            : ['first_unread_id' => 0, 'unread_count' => 0];

        // Jika pesan belum dibaca banyak (> 35), muat window di sekitar pesan belum dibaca pertama seperti WhatsApp
        $effectiveAroundId = $aroundId;
        if ($isInitial && $unreadStart['first_unread_id'] > 0 && $unreadStart['unread_count'] > 35) {
            $effectiveAroundId = $unreadStart['first_unread_id'];
        }

        $page = $this->md_internal_chat->getMessagesPage($roomId, $me['id'], [
            'after_id'   => $afterId,
            'before_id'  => $beforeId,
            'around_id'  => $effectiveAroundId,
            'sync_since' => $syncSince,
            'limit'      => $limit,
        ]);
        $messages = $page['messages'];

        // Hanya update posisi baca saat initial / ada pesan baru / around (hindari query extra saat poll kosong)
        $didMarkRead = false;
        if ($beforeId === 0 && (!empty($messages) || $isInitial)) {
            $latestInRoom = $this->md_internal_chat->getLatestMessageId($roomId);
            if (!empty($messages)) {
                $last = end($messages);
                $this->md_internal_chat->markAsRead($roomId, $me['id'], max((int) $last->id, $latestInRoom));
                $didMarkRead = true;
            } elseif ($isInitial) {
                $this->md_internal_chat->markAsRead($roomId, $me['id'], $latestInRoom);
                $didMarkRead = true;
            }
        }

        $isLitePoll = (!$isInitial && $aroundId === 0 && $beforeId === 0 && ((int) $this->input->get('lite')) === 1);
        $hasDelta = !empty($messages) || !empty($page['updated_messages']);
        $uiVersion = (int) $this->input->get('ui_v');
        $messagesForClient = $this->md_internal_chat->adaptMessagesForUiVersion($messages, $uiVersion);
        $updatedForClient = $this->md_internal_chat->adaptMessagesForUiVersion($page['updated_messages'], $uiVersion);
        $nowTs = time();
        $payload = [
            'status'             => 'ok',
            'me'                 => $me,
            'can_manage'         => ($membership->role === 'owner' || $me['is_admin']),
            'can_manage_members' => (in_array($membership->role, ['owner', 'admin'], true) || $me['is_admin']),
            'messages'           => $messagesForClient,
            'updated_messages'   => $updatedForClient,
            'purged_ids'         => $this->md_internal_chat->getRecentPurgedMessageIds($roomId),
            'has_more_older'          => $page['has_more_older'],
            'has_more_newer'          => $page['has_more_newer'],
            'resolved_thread_root_id' => (int) ($page['resolved_thread_root_id'] ?? 0),
            'read_states'        => $this->md_internal_chat->getRoomReadStates($roomId),
            'typing_users'       => $this->md_internal_chat->getTypingUsers($roomId, $me['id']),
            'server_now'         => $nowTs,
            'sync_token'         => date('Y-m-d H:i:s', $nowTs - 1),
            'ui_version'         => Md_internal_chat::CHAT_UI_VERSION,
        ];
        if (!$isLitePoll || $hasDelta) {
            $payload['room'] = $this->md_internal_chat->getRoomById($roomId);
            $payload['pinned_messages'] = $this->md_internal_chat->getRoomPinnedMessages($roomId);
        }
        if (!$isLitePoll || $didMarkRead || $hasDelta) {
            $payload['total_unread'] = $this->md_internal_chat->getTotalUnread($me['id']);
        }

        $hasSystemMsg = false;
        if ($afterId > 0 && !empty($messages)) {
            foreach ($messages as $m) {
                if ((int) ($m->is_system ?? 0) === 1) {
                    $hasSystemMsg = true;
                    break;
                }
            }
        }

        if ($isInitial || $aroundId > 0) {
            $payload['members'] = $this->md_internal_chat->getRoomMembers($roomId);
            $allMentionIds = $this->md_internal_chat->getRoomMentionMessageIds($roomId, $me['id'], 0);
            $payload['all_mention_ids'] = $allMentionIds;
            $payload['unread_mention_ids'] = $prevReadId > 0
                ? array_values(array_filter($allMentionIds, function ($id) use ($prevReadId) {
                    return (int) $id > $prevReadId;
                }))
                : $allMentionIds;
            if ($isInitial) {
                $payload['first_unread_id'] = (int) $unreadStart['first_unread_id'];
                $payload['unread_count_before_open'] = (int) $unreadStart['unread_count'];
            }
        } elseif ($afterId > 0) {
            $newMentions = [];
            foreach ($messages as $m) {
                if (!empty($m->is_mentioning_me) && !in_array((int) $m->sender_id, $me['linked_ids'], true)) {
                    $newMentions[] = (int) $m->id;
                }
            }
            $payload['new_mention_ids'] = $newMentions;
        }

        if ($isInitial || $aroundId > 0 || $hasSystemMsg) {
            $slashAcl = $this->md_internal_chat->getAllowedSlashCommandsForUserInRoom($me['id'], $roomId, !empty($me['is_admin']));
            $payload['allowed_slash_commands'] = $slashAcl['commands'];
            $payload['shared_slash_commands'] = $slashAcl['shared_commands'];
        }

        $this->_json($payload);
    }

    private function _compressImageUnderLimit($srcPath, $mime, $destFull, $maxBytes = Md_internal_chat::IMAGE_TARGET_MAX_BYTES)
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
            return false;
        }
        $src = null;
        if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
            $src = @imagecreatefromjpeg($srcPath);
        } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
            $src = @imagecreatefrompng($srcPath);
        } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
            $src = @imagecreatefromwebp($srcPath);
        }
        if (!$src) {
            return false;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        if ($origW <= 0 || $origH <= 0) {
            imagedestroy($src);
            return false;
        }

        $dims = [1280, 960, 720, 540, 420];
        $qualities = [78, 64, 50, 38, 28];
        $bestBytes = null;

        foreach ($dims as $maxDim) {
            $scale = min(1.0, $maxDim / max($origW, $origH));
            $tw = max(1, (int) round($origW * $scale));
            $th = max(1, (int) round($origH * $scale));

            $dst = imagecreatetruecolor($tw, $th);
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefilledrectangle($dst, 0, 0, $tw, $th, $white);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $origW, $origH);

            foreach ($qualities as $q) {
                ob_start();
                imagejpeg($dst, null, $q);
                $bytes = ob_get_clean();
                if ($bytes !== false && ($bestBytes === null || strlen($bytes) < strlen($bestBytes))) {
                    $bestBytes = $bytes;
                }
                if ($bytes !== false && strlen($bytes) <= $maxBytes) {
                    imagedestroy($dst);
                    imagedestroy($src);
                    return @file_put_contents($destFull, $bytes) !== false;
                }
            }
            imagedestroy($dst);
        }

        imagedestroy($src);
        if ($bestBytes !== null) {
            return @file_put_contents($destFull, $bestBytes) !== false;
        }
        return false;
    }

    private function _validatePdfFile($filePath, $origName, $maxBytes = Md_internal_chat::PDF_MAX_BYTES)
    {
        if (!is_file($filePath)) {
            return ['ok' => false, 'error' => 'File PDF tidak ditemukan saat validasi.'];
        }
        $size = (int) @filesize($filePath);
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'error' => 'Ukuran file PDF maksimal 10 MB.'];
        }
        $fh = @fopen($filePath, 'rb');
        $head = $fh ? @fread($fh, 1024) : false;
        if ($fh) {
            @fclose($fh);
        }
        if ($head === false || strpos($head, '%PDF-') === false) {
            return ['ok' => false, 'error' => 'File bukan dokumen PDF yang valid.'];
        }
        $extOrig = strtolower((string) pathinfo((string) $origName, PATHINFO_EXTENSION));
        $detectedMime = '';
        if (function_exists('finfo_open')) {
            $fi = @finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) {
                $detectedMime = strtolower((string) @finfo_file($fi, $filePath));
                @finfo_close($fi);
            }
        }
        $mimeAllowed = ($detectedMime === '' || in_array($detectedMime, ['application/pdf', 'application/x-pdf', 'application/octet-stream'], true));
        if (!$mimeAllowed || ($extOrig !== 'pdf' && !in_array($detectedMime, ['application/pdf', 'application/x-pdf'], true))) {
            return ['ok' => false, 'error' => 'Format file harus berupa dokumen PDF yang valid.'];
        }
        return ['ok' => true, 'size' => $size];
    }

    private function _ensureUploadDirs(&$targetDir, &$chunkDir)
    {
        $targetDir = FCPATH . 'uploads/internal_chat/';
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return false;
        }
        $htaccess = $targetDir . '.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|phar)$\">\n    Require all denied\n</FilesMatch>\n");
        }
        $chunkDir = $targetDir . '.chunks/';
        if (!is_dir($chunkDir) && !@mkdir($chunkDir, 0755, true) && !is_dir($chunkDir)) {
            return false;
        }
        $chunkHt = $chunkDir . '.htaccess';
        if (!is_file($chunkHt)) {
            @file_put_contents($chunkHt, "Require all denied\n");
        }
        return true;
    }

    private function _consumeStagedUpload($stagedId, $canonicalId, $roomId)
    {
        $stagedId = trim((string) $stagedId);
        if (!preg_match('/^[a-f0-9]{16,40}$/', $stagedId)) {
            return ['error' => 'Token lampiran tidak valid. Silakan unggah ulang file PDF.'];
        }
        $receiptPath = FCPATH . 'uploads/internal_chat/.chunks/ready_' . (int) $canonicalId . '_' . $stagedId . '.json';
        if (!is_file($receiptPath)) {
            return ['error' => 'Lampiran sementara sudah kedaluwarsa. Silakan unggah ulang file PDF.'];
        }
        $raw = @file_get_contents($receiptPath);
        @unlink($receiptPath);
        $data = $raw ? @json_decode($raw, true) : null;
        if (!is_array($data) || (int) ($data['room_id'] ?? 0) !== (int) $roomId) {
            return ['error' => 'Lampiran tidak cocok dengan room tujuan.'];
        }
        if ((int) ($data['created_at'] ?? 0) < (time() - 1800)) {
            if (!empty($data['path'])) {
                $this->md_internal_chat->deletePhysicalImage($data['path']);
            }
            return ['error' => 'Lampiran sementara sudah kedaluwarsa. Silakan unggah ulang.'];
        }
        $rel = ltrim(str_replace('\\', '/', (string) ($data['path'] ?? '')), '/');
        if (strpos($rel, 'uploads/internal_chat/') !== 0 || !is_file(FCPATH . $rel)) {
            return ['error' => 'File lampiran tidak ditemukan di server.'];
        }
        return [
            'path'       => $rel,
            'expires_at' => (string) ($data['expires_at'] ?? date('Y-m-d H:i:s', time() + Md_internal_chat::IMAGE_RETENTION_SECONDS)),
        ];
    }

    public function upload_chunk()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        if ($roomId <= 0 || !$this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']))) {
            $this->_json(['status' => 'error', 'msg' => 'Anda tidak memiliki akses ke room ini.'], 403);
        }

        $uploadId = trim((string) $this->input->post('upload_id', TRUE));
        $chunkIndex = (int) $this->input->post('chunk_index');
        $totalChunks = (int) $this->input->post('total_chunks');
        $origName = (string) $this->input->post('filename', TRUE);

        if (!preg_match('/^[a-f0-9]{16,40}$/', $uploadId) || $totalChunks < 1 || $totalChunks > 12 || $chunkIndex < 0 || $chunkIndex >= $totalChunks) {
            $this->_json(['status' => 'error', 'msg' => 'Parameter potongan upload tidak valid.'], 422);
        }
        if (empty($_FILES['chunk']) || $_FILES['chunk']['error'] !== UPLOAD_ERR_OK) {
            $this->_json(['status' => 'error', 'msg' => 'Gagal menerima potongan file PDF. Silakan coba lagi.'], 422);
        }
        $chunkSize = (int) ($_FILES['chunk']['size'] ?? 0);
        if ($chunkSize <= 0 || $chunkSize > 1572864) { // maks 1.5 MB per chunk agar selalu lolos batas 2M/4M server
            $this->_json(['status' => 'error', 'msg' => 'Ukuran potongan file tidak valid.'], 422);
        }

        $targetDir = '';
        $chunkDir = '';
        if (!$this->_ensureUploadDirs($targetDir, $chunkDir)) {
            $this->_json(['status' => 'error', 'msg' => 'Gagal menyiapkan folder penyimpanan lampiran.'], 500);
        }

        // Bersihkan potongan upload gagal/lama (> 30 menit) saat memulai upload baru
        if ($chunkIndex === 0) {
            $staleFiles = @glob($chunkDir . '{part_,ready_}*', GLOB_BRACE);
            $cutoff = time() - 1800;
            if (is_array($staleFiles)) {
                foreach ($staleFiles as $sf) {
                    if (is_file($sf) && (int) @filemtime($sf) < $cutoff) {
                        @unlink($sf);
                    }
                }
            }
        }

        $canonicalId = $this->md_internal_chat->getCanonicalUserId($me['id']);
        $partPath = $chunkDir . 'part_' . $canonicalId . '_' . $uploadId . '.part';
        if ($chunkIndex > 0 && !is_file($partPath)) {
            $this->_json(['status' => 'error', 'msg' => 'Sesi upload potongan tidak ditemukan. Silakan ulangi.'], 422);
        }

        $currentSize = ($chunkIndex === 0) ? 0 : (int) @filesize($partPath);
        if (($currentSize + $chunkSize) > Md_internal_chat::PDF_MAX_BYTES) {
            @unlink($partPath);
            $this->_json(['status' => 'error', 'msg' => 'Ukuran file PDF maksimal 10 MB.'], 422);
        }

        $in = @fopen($_FILES['chunk']['tmp_name'], 'rb');
        $out = @fopen($partPath, $chunkIndex === 0 ? 'wb' : 'ab');
        if (!$in || !$out) {
            if ($in) @fclose($in);
            if ($out) @fclose($out);
            $this->_json(['status' => 'error', 'msg' => 'Gagal menulis potongan file di server.'], 500);
        }
        $copied = @stream_copy_to_stream($in, $out);
        @fclose($in);
        @fclose($out);
        if ($copied === false) {
            @unlink($partPath);
            $this->_json(['status' => 'error', 'msg' => 'Gagal menggabungkan potongan file PDF.'], 500);
        }

        if ($chunkIndex < $totalChunks - 1) {
            $this->_json([
                'status'   => 'ok',
                'done'     => false,
                'received' => $chunkIndex + 1,
                'total'    => $totalChunks,
            ]);
        }

        // Potongan terakhir: validasi PDF penuh lalu pindahkan ke folder lampiran permanen (30 hari)
        $chk = $this->_validatePdfFile($partPath, $origName);
        if (empty($chk['ok'])) {
            @unlink($partPath);
            $this->_json(['status' => 'error', 'msg' => $chk['error'] ?? 'File PDF tidak valid.'], 422);
        }

        $rand = function_exists('random_bytes') ? bin2hex(random_bytes(6)) : substr(md5(uniqid('', true)), 0, 12);
        $cleanPdf = $this->md_internal_chat->sanitizePdfDisplayName($origName);
        $slug = preg_replace('/\.pdf$/i', '', $cleanPdf);
        $fileName = 'ic_' . date('Ymd_His') . '_' . $rand . '__' . $slug . '.pdf';
        $destFull = $targetDir . $fileName;

        if (!@rename($partPath, $destFull)) {
            @unlink($partPath);
            $this->_json(['status' => 'error', 'msg' => 'Gagal menyimpan file PDF ke server.'], 500);
        }

        $expiresAt = date('Y-m-d H:i:s', time() + Md_internal_chat::IMAGE_RETENTION_SECONDS);
        $receiptPath = $chunkDir . 'ready_' . $canonicalId . '_' . $uploadId . '.json';
        @file_put_contents($receiptPath, json_encode([
            'path'       => 'uploads/internal_chat/' . $fileName,
            'room_id'    => $roomId,
            'expires_at' => $expiresAt,
            'created_at' => time(),
        ]));

        $this->_json([
            'status'    => 'ok',
            'done'      => true,
            'staged_id' => $uploadId,
        ]);
    }

    private function _handleImageUpload()
    {
        if (empty($_FILES['image']) || empty($_FILES['image']['name']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            return ['path' => '', 'expires_at' => ''];
        }
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            if ($_FILES['image']['error'] === UPLOAD_ERR_INI_SIZE || $_FILES['image']['error'] === UPLOAD_ERR_FORM_SIZE) {
                return ['error' => 'Ukuran file melebihi batas upload server. Silakan muat ulang halaman dan coba lagi.'];
            }
            return ['error' => 'Gagal mengunggah lampiran. Silakan coba lagi.'];
        }

        $tmpPath = $_FILES['image']['tmp_name'];
        $origName = (string) ($_FILES['image']['name'] ?? '');
        $fileSize = (int) ($_FILES['image']['size'] ?? 0);

        $targetDir = '';
        $chunkDir = '';
        if (!$this->_ensureUploadDirs($targetDir, $chunkDir)) {
            return ['error' => 'Gagal menyiapkan folder penyimpanan lampiran.'];
        }

        $rand = function_exists('random_bytes') ? bin2hex(random_bytes(6)) : substr(md5(uniqid('', true)), 0, 12);
        $baseName = 'ic_' . date('Ymd_His') . '_' . $rand;

        // Cek apakah file adalah dokumen PDF valid (%PDF- magic header)
        $pdfChk = $this->_validatePdfFile($tmpPath, $origName);
        if (!empty($pdfChk['ok'])) {
            $cleanPdf = $this->md_internal_chat->sanitizePdfDisplayName($origName);
            $slug = preg_replace('/\.pdf$/i', '', $cleanPdf);
            $fileName = $baseName . '__' . $slug . '.pdf';
            $destFull = $targetDir . $fileName;
            if (!@move_uploaded_file($tmpPath, $destFull)) {
                return ['error' => 'Gagal menyimpan file PDF ke server.'];
            }
            return [
                'path'       => 'uploads/internal_chat/' . $fileName,
                'expires_at' => date('Y-m-d H:i:s', time() + Md_internal_chat::IMAGE_RETENTION_SECONDS),
            ];
        } elseif (strtolower((string) pathinfo($origName, PATHINFO_EXTENSION)) === 'pdf') {
            return ['error' => $pdfChk['error'] ?? 'File bukan dokumen PDF yang valid.'];
        }

        $maxBytes = 5 * 1024 * 1024; // 5 MB untuk foto
        if ($fileSize > $maxBytes) {
            return ['error' => 'Ukuran foto maksimal 5 MB.'];
        }

        $imgInfo = @getimagesize($tmpPath);
        if (!$imgInfo || empty($imgInfo['mime'])) {
            return ['error' => 'File harus berupa foto (JPG, PNG, GIF, WEBP) atau dokumen PDF yang valid.'];
        }
        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
        ];
        $mime = strtolower((string) $imgInfo['mime']);
        if (!isset($mimeMap[$mime])) {
            return ['error' => 'Format lampiran hanya mendukung JPG, PNG, GIF, WEBP, atau PDF.'];
        }

        $fileName = $baseName . '.' . $mimeMap[$mime];
        $destFull = $targetDir . $fileName;

        // Safety net server-side: bila file non-GIF masih > 100 KB, kompres ulang ke JPEG < 100 KB via GD
        $saved = false;
        if ($mime !== 'image/gif' && $fileSize > Md_internal_chat::IMAGE_TARGET_MAX_BYTES) {
            $jpgName = $baseName . '.jpg';
            if ($this->_compressImageUnderLimit($tmpPath, $mime, $targetDir . $jpgName)) {
                $fileName = $jpgName;
                $saved = true;
            }
        }
        if (!$saved && !@move_uploaded_file($tmpPath, $destFull)) {
            return ['error' => 'Gagal menyimpan file foto ke server.'];
        }

        return [
            'path'       => 'uploads/internal_chat/' . $fileName,
            'expires_at' => date('Y-m-d H:i:s', time() + Md_internal_chat::IMAGE_RETENTION_SECONDS),
        ];
    }

    public function download_image($msgId = 0)
    {
        $me = $this->_me();
        $msgId = (int) $msgId;
        $msg = $this->md_internal_chat->getMessageById($msgId);
        if (!$msg || empty($msg->image_path) || (int) ($msg->is_deleted ?? 0) === 1) {
            show_404();
            return;
        }
        if (!$this->md_internal_chat->isMember((int) $msg->room_id, $me['id'], !empty($me['is_admin']))) {
            $this->_json(['status' => 'error', 'msg' => 'Anda tidak memiliki akses ke lampiran ini.'], 403);
        }
        if ($this->md_internal_chat->isImageExpired($msg->image_expires_at)) {
            show_404();
            return;
        }

        $rel = ltrim(str_replace('\\', '/', (string) $msg->image_path), '/');
        $baseDir = realpath(FCPATH . 'uploads/internal_chat');
        $fullPath = realpath(FCPATH . $rel);
        if (!$baseDir || !$fullPath || strpos($fullPath, $baseDir) !== 0 || !is_file($fullPath)) {
            show_404();
            return;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION) ?: 'jpg');
        $mimeByExt = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            'pdf'  => 'application/pdf',
        ];
        $mime = $mimeByExt[$ext] ?? 'application/octet-stream';
        $downloadName = $this->md_internal_chat->extractAttachmentDisplayName($msg->image_path, $msgId);
        $downloadName = preg_replace('/["\r\n]/', '', $downloadName);
        $isInline = ($ext === 'pdf' && ((int) $this->input->get('inline')) === 1);

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . ($isInline ? 'inline' : 'attachment') . '; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($fullPath));
        header('Cache-Control: private, max-age=86400');
        readfile($fullPath);
        exit;
    }

    public function send_message()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        if ($roomId <= 0 && empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
            $this->_json(['status' => 'error', 'msg' => 'Ukuran file melebihi batas POST server. Silakan muat ulang halaman dan coba lagi.'], 413);
        }
        $membership = $this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']));
        if (!$membership) {
            $this->_json(['status' => 'error', 'msg' => 'Anda bukan anggota room ini.'], 403);
        }

        $cardJson = $this->input->post('card_json', FALSE);
        if (!empty($cardJson)) {
            $parsedCard = $this->md_internal_chat->parseCardPayload($cardJson);
            if ($parsedCard) {
                $acl = $this->md_internal_chat->getAllowedSlashCommandsForUserInRoom($me['id'], $roomId, !empty($me['is_admin']));
                if (!in_array($parsedCard['type'], $acl['commands'], true)) {
                    $this->_json([
                        'status' => 'error',
                        'msg'    => 'Anda tidak memiliki akses mengirim kartu /' . $parsedCard['type'] . ' di room ini.',
                    ], 403);
                }
            }
        }

        $stagedId = trim((string) $this->input->post('staged_upload_id', TRUE));
        if ($stagedId !== '') {
            $canonicalId = $this->md_internal_chat->getCanonicalUserId($me['id']);
            $upload = $this->_consumeStagedUpload($stagedId, $canonicalId, $roomId);
        } else {
            $upload = $this->_handleImageUpload();
        }
        if (!empty($upload['error'])) {
            $this->_json(['status' => 'error', 'msg' => $upload['error']], 422);
        }

        $res = $this->md_internal_chat->sendMessage($roomId, $me['id'], $me['nama'], [
            'message'          => $this->input->post('message', FALSE),
            'gdrive_url'       => $this->input->post('gdrive_url', TRUE),
            'gdrive_title'     => $this->input->post('gdrive_title', TRUE),
            'image_path'       => $upload['path'],
            'image_expires_at' => $upload['expires_at'],
            'card_json'        => $cardJson,
            'poll_json'        => $this->input->post('poll_json', FALSE),
            'reply_to_id'      => $this->input->post('reply_to_id', TRUE),
            'thread_root_id'   => $this->input->post('thread_root_id', TRUE),
            'require_ack'      => ((int) $this->input->post('require_ack')) === 1,
            'mention_ids'      => $this->input->post('mention_ids'),
            'mention_all'      => ((int) $this->input->post('mention_all')) === 1,
        ], true);

        if (!empty($res['error'])) {
            if (!empty($upload['path'])) {
                $this->md_internal_chat->deletePhysicalImage($upload['path']);
            }
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }

        $this->md_internal_chat->clearTyping($roomId, $me['id']);

        $responsePayload = [
            'status'     => 'ok',
            'message'    => $res['message'],
            'server_now' => time(),
        ];

        // Jika ada mention WA, kirim response ke browser lebih dulu lalu masukkan ke antrian WA di background
        if (!empty($res['wa_job'])) {
            $this->_jsonAndContinue($responsePayload, 200);
            $job = $res['wa_job'];
            $this->md_internal_chat->sendMentionWaNotifications(
                $job['room_id'],
                $job['mention_ids'],
                $job['sender_name'],
                $job['snippet'],
                $job['msg_id'],
                !empty($job['is_mention_all'])
            );
            exit;
        }

        $this->_json($responsePayload);
    }

    public function typing()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        if ($roomId <= 0) {
            $this->_json(['status' => 'error', 'msg' => 'Room tidak valid.'], 422);
        }
        $membership = $this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']));
        if (!$membership) {
            $this->_json(['status' => 'error', 'msg' => 'Anda tidak memiliki akses ke room ini.'], 403);
        }
        $isTyping = ((int) $this->input->post('is_typing')) === 1;
        $this->md_internal_chat->setTyping($roomId, $me['id'], $me['nama'], $isTyping);
        $this->_json(['status' => 'ok']);
    }

    public function edit_message()
    {
        $me = $this->_me();
        $msgId = (int) $this->input->post('message_id');
        $newText = $this->input->post('message', FALSE);

        $res = $this->md_internal_chat->editMessage($msgId, $me['id'], $me['nama'], $newText, [
            'mention_ids' => $this->input->post('mention_ids'),
            'mention_all' => ((int) $this->input->post('mention_all')) === 1,
        ], true);
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }

        $responsePayload = [
            'status'  => 'ok',
            'message' => $res['message'],
        ];

        if (!empty($res['wa_job'])) {
            $this->_jsonAndContinue($responsePayload, 200);
            $job = $res['wa_job'];
            $this->md_internal_chat->sendMentionWaNotifications(
                $job['room_id'],
                $job['mention_ids'],
                $job['sender_name'],
                $job['snippet'],
                $job['msg_id'],
                !empty($job['is_mention_all'])
            );
            exit;
        }

        $this->_json($responsePayload);
    }

    public function delete_message()
    {
        $me = $this->_me();
        $msgId = (int) $this->input->post('message_id');

        $res = $this->md_internal_chat->deleteMessage($msgId, $me['id']);
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }

        $this->_json([
            'status'  => 'ok',
            'message' => $res['message'],
        ]);
    }

    public function purge_message()
    {
        $me = $this->_me();
        if (empty($me['can_purge_messages'])) {
            $this->_json(['status' => 'error', 'msg' => 'Hanya Dimas Chandra Winata dan Administrator yang dapat menghapus pesan tanpa jejak.'], 403);
        }
        $msgId = (int) $this->input->post('message_id');
        $res = $this->md_internal_chat->purgeMessage($msgId, $me['id'], !empty($me['is_admin']));
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'     => 'ok',
            'purged_id'  => $res['purged_id'],
            'purged_ids' => $res['purged_ids'],
            'room_id'    => $res['room_id'],
        ]);
    }

    public function forward_message()
    {
        $me = $this->_me();
        $sourceMsgId = (int) $this->input->post('message_id');
        $targetRoomIds = $this->input->post('target_room_ids');
        if (!is_array($targetRoomIds)) {
            $targetRoomIds = array_filter(explode(',', (string) $targetRoomIds));
        }

        $sourceMsg = $this->md_internal_chat->getMessageById($sourceMsgId);
        if (!$sourceMsg || (int) $sourceMsg->is_system === 1 || (int) ($sourceMsg->is_deleted ?? 0) === 1) {
            $this->_json(['status' => 'error', 'msg' => 'Pesan sumber tidak valid untuk diteruskan.'], 404);
        }

        if (!$this->md_internal_chat->isMember((int) $sourceMsg->room_id, $me['id'], !empty($me['is_admin']))) {
            $this->_json(['status' => 'error', 'msg' => 'Anda tidak memiliki akses ke pesan asal.'], 403);
        }

        $sentCount = 0;
        foreach ($targetRoomIds as $tid) {
            $tid = (int) $tid;
            if ($tid <= 0) {
                continue;
            }
            if (!$this->md_internal_chat->isMember($tid, $me['id'], !empty($me['is_admin']))) {
                continue;
            }
            $fwdImagePath = '';
            $fwdImageExp = '';
            if (!empty($sourceMsg->image_path) && !$this->md_internal_chat->isImageExpired($sourceMsg->image_expires_at)) {
                $srcFull = FCPATH . ltrim($sourceMsg->image_path, '/');
                if (is_file($srcFull)) {
                    $ext = strtolower(pathinfo($srcFull, PATHINFO_EXTENSION) ?: 'jpg');
                    $rand = function_exists('random_bytes') ? bin2hex(random_bytes(6)) : substr(md5(uniqid('', true)), 0, 12);
                    if ($ext === 'pdf') {
                        $cleanPdf = $this->md_internal_chat->extractAttachmentDisplayName($sourceMsg->image_path, $sourceMsgId);
                        $slug = preg_replace('/\.pdf$/i', '', $cleanPdf);
                        $copyRel = 'uploads/internal_chat/ic_' . date('Ymd_His') . '_' . $rand . '__' . $slug . '.pdf';
                    } else {
                        $copyRel = 'uploads/internal_chat/ic_' . date('Ymd_His') . '_' . $rand . '.' . $ext;
                    }
                    if (@copy($srcFull, FCPATH . $copyRel)) {
                        $fwdImagePath = $copyRel;
                        $fwdImageExp = $sourceMsg->image_expires_at;
                    }
                }
            }
            $res = $this->md_internal_chat->sendMessage($tid, $me['id'], $me['nama'], [
                'message'           => $sourceMsg->message,
                'gdrive_url'        => $sourceMsg->gdrive_url,
                'gdrive_title'      => $sourceMsg->gdrive_title,
                'image_path'        => $fwdImagePath,
                'image_expires_at'  => $fwdImageExp,
                'card_json'         => $sourceMsg->card_json ?? null,
                'forwarded_from_id' => (int) $sourceMsg->id,
            ]);
            if (empty($res['error'])) {
                $sentCount++;
            }
        }

        if ($sentCount === 0) {
            $this->_json(['status' => 'error', 'msg' => 'Pilih minimal satu room tujuan yang valid.'], 422);
        }

        $this->_json([
            'status'     => 'ok',
            'sent_count' => $sentCount,
            'msg'        => 'Pesan berhasil diteruskan ke ' . $sentCount . ' room.',
        ]);
    }

    public function create_room()
    {
        $me = $this->_me();
        $roomType = trim((string) $this->input->post('room_type', TRUE));
        if ($roomType !== 'division') {
            $roomType = 'project';
        }

        $title = trim((string) $this->input->post('title', TRUE));
        if ($title === '') {
            $this->_json(['status' => 'error', 'msg' => 'Judul room wajib diisi.'], 422);
        }

        $refType = trim((string) $this->input->post('ref_type', TRUE));
        $refId = trim((string) $this->input->post('ref_id', TRUE));
        $refLabel = trim((string) $this->input->post('ref_label', TRUE));
        $refUrl = trim((string) $this->input->post('ref_url', TRUE));
        $description = trim((string) $this->input->post('description', TRUE));

        $memberIds = $this->input->post('member_ids');
        if (!is_array($memberIds)) {
            $memberIds = array_filter(explode(',', (string) $memberIds));
        }

        $forceCreate = (int) $this->input->post('force_create');
        if ($forceCreate !== 1 && $refType !== '' && $refType !== 'manual' && $refId !== '') {
            $existing = $this->md_internal_chat->findExistingRoomByRef($refType, $refId, $me['id'], !empty($me['is_admin']));
            if ($existing) {
                $this->_json([
                    'status'        => 'exists',
                    'existing_room' => $existing,
                    'msg'           => 'Room untuk referensi ini sudah ada: "' . $existing->title . '".',
                ]);
            }
        }

        $roomId = $this->md_internal_chat->createRoom([
            'room_type'   => $roomType,
            'title'       => $title,
            'description' => $description,
            'ref_type'    => $refType,
            'ref_id'      => $refId,
            'ref_label'   => $refLabel,
            'ref_url'     => $refUrl,
            'is_default'  => ($roomType === 'division') ? 1 : 0,
        ], $memberIds, $me['id'], $me['nama']);

        if ($roomId <= 0) {
            $this->_json(['status' => 'error', 'msg' => 'Gagal membuat room chat.'], 500);
        }

        $this->_json([
            'status'  => 'ok',
            'room_id' => $roomId,
            'room'    => $this->md_internal_chat->getRoomById($roomId),
        ]);
    }

    public function update_room()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        $membership = $this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']));
        if (!$membership || ($membership->role !== 'owner' && !$me['is_admin'])) {
            $this->_json(['status' => 'error', 'msg' => 'Hanya pembuat room atau Admin yang dapat mengubah nama room.'], 403);
        }

        $res = $this->md_internal_chat->updateRoom(
            $roomId,
            $this->input->post('title', TRUE),
            $this->input->post('description', TRUE),
            $me['id'],
            $me['nama']
        );
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status' => 'ok',
            'room'   => $res['room'],
        ]);
    }

    public function update_room_avatar()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        $membership = $this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']));
        if (!$membership || ($membership->role !== 'owner' && !$me['is_admin'])) {
            $this->_json(['status' => 'error', 'msg' => 'Hanya pembuat room atau Admin yang dapat mengubah foto profil grup.'], 403);
        }

        if ((int) $this->input->post('remove') === 1) {
            $res = $this->md_internal_chat->updateRoomAvatar($roomId, null, $me['id'], $me['nama']);
            if (!empty($res['error'])) {
                $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
            }
            $this->_json(['status' => 'ok', 'room' => $res['room']]);
        }

        if (empty($_FILES['avatar']) || empty($_FILES['avatar']['name']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            $this->_json(['status' => 'error', 'msg' => 'Pilih file foto profil grup terlebih dahulu.'], 422);
        }
        if ((int) $_FILES['avatar']['size'] > 5 * 1024 * 1024) {
            $this->_json(['status' => 'error', 'msg' => 'Ukuran foto maksimal 5 MB.'], 422);
        }

        $tmpPath = $_FILES['avatar']['tmp_name'];
        $imgInfo = @getimagesize($tmpPath);
        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $mime = ($imgInfo && !empty($imgInfo['mime'])) ? strtolower((string) $imgInfo['mime']) : '';
        if (!isset($mimeMap[$mime])) {
            $this->_json(['status' => 'error', 'msg' => 'Format foto profil grup hanya mendukung JPG, PNG, atau WEBP.'], 422);
        }

        $targetDir = FCPATH . 'uploads/internal_chat/';
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            $this->_json(['status' => 'error', 'msg' => 'Gagal menyiapkan folder penyimpanan foto.'], 500);
        }
        $htaccess = $targetDir . '.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|phar)$\">\n    Require all denied\n</FilesMatch>\n");
        }

        $rand = function_exists('random_bytes') ? bin2hex(random_bytes(6)) : substr(md5(uniqid('', true)), 0, 12);
        $baseName = 'avatar_' . $roomId . '_' . $rand;
        $fileName = $baseName . '.' . $mimeMap[$mime];
        $saved = false;
        if ((int) $_FILES['avatar']['size'] > 81920) {
            $jpgName = $baseName . '.jpg';
            if ($this->_compressImageUnderLimit($tmpPath, $mime, $targetDir . $jpgName, 81920)) {
                $fileName = $jpgName;
                $saved = true;
            }
        }
        if (!$saved && !@move_uploaded_file($tmpPath, $targetDir . $fileName)) {
            $this->_json(['status' => 'error', 'msg' => 'Gagal menyimpan foto profil grup ke server.'], 500);
        }

        $relPath = 'uploads/internal_chat/' . $fileName;
        $res = $this->md_internal_chat->updateRoomAvatar($roomId, $relPath, $me['id'], $me['nama']);
        if (!empty($res['error'])) {
            $this->md_internal_chat->deletePhysicalImage($relPath);
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status' => 'ok',
            'room'   => $res['room'],
        ]);
    }

    public function delete_room()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        $membership = $this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']));
        if (!$membership || ($membership->role !== 'owner' && !$me['is_admin'])) {
            $this->_json(['status' => 'error', 'msg' => 'Hanya pembuat room atau Admin yang dapat menghapus grup.'], 403);
        }

        $this->md_internal_chat->deleteRoom($roomId);
        $this->_json([
            'status' => 'ok',
            'msg'    => 'Grup berhasil dihapus.',
        ]);
    }

    public function update_status()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        $status = trim((string) $this->input->post('status', TRUE));

        $membership = $this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']));
        if (!$membership) {
            $this->_json(['status' => 'error', 'msg' => 'Anda tidak memiliki akses ke room ini.'], 403);
        }

        $room = $this->md_internal_chat->getRoomById($roomId);
        if (!$room || $room->room_type !== 'project') {
            $this->_json(['status' => 'error', 'msg' => 'Status hanya berlaku untuk Project/Case Room.'], 422);
        }

        $summaryNote = $this->input->post('summary_note', FALSE);
        $this->md_internal_chat->updateRoomStatus($roomId, $status, $me['id'], $me['nama'], $summaryNote);
        $this->_json([
            'status' => 'ok',
            'room'   => $this->md_internal_chat->getRoomById($roomId),
        ]);
    }

    public function add_members()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        $membership = $this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']));
        if (!$membership || (!in_array($membership->role, ['owner', 'admin'], true) && !$me['is_admin'])) {
            $this->_json(['status' => 'error', 'msg' => 'Hanya Pembuat Room atau Admin Grup yang dapat menambahkan anggota.'], 403);
        }

        $memberIds = $this->input->post('member_ids');
        if (!is_array($memberIds)) {
            $memberIds = array_filter(explode(',', (string) $memberIds));
        }
        $added = $this->md_internal_chat->addMembers($roomId, $memberIds, $me['id'], $me['nama']);
        $slashAcl = $this->md_internal_chat->getAllowedSlashCommandsForUserInRoom($me['id'], $roomId, !empty($me['is_admin']));
        $this->_json([
            'status'                 => 'ok',
            'added'                  => $added,
            'members'                => $this->md_internal_chat->getRoomMembers($roomId),
            'allowed_slash_commands' => $slashAcl['commands'],
            'shared_slash_commands'  => $slashAcl['shared_commands'],
        ]);
    }

    public function remove_member()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        $targetId = (int) $this->input->post('pengguna_id');

        $membership = $this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']));
        if (!$membership || (!in_array($membership->role, ['owner', 'admin'], true) && !$me['is_admin'])) {
            $this->_json(['status' => 'error', 'msg' => 'Hanya Pembuat Room atau Admin Grup yang dapat mengeluarkan anggota.'], 403);
        }
        if (in_array($targetId, $me['linked_ids'], true)) {
            $this->_json(['status' => 'error', 'msg' => 'Tidak dapat mengeluarkan diri sendiri.'], 422);
        }
        // Admin grup tidak boleh mengeluarkan owner room
        if ($membership->role === 'admin' && !$me['is_admin']) {
            $targetMem = $this->md_internal_chat->isMember($roomId, $targetId, false);
            if ($targetMem && $targetMem->role === 'owner') {
                $this->_json(['status' => 'error', 'msg' => 'Admin grup tidak dapat mengeluarkan pembuat room.'], 403);
            }
        }

        $res = $this->md_internal_chat->removeMember($roomId, $targetId, $me['id'], $me['nama']);
        if (is_array($res) && !empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $slashAcl = $this->md_internal_chat->getAllowedSlashCommandsForUserInRoom($me['id'], $roomId, !empty($me['is_admin']));
        $this->_json([
            'status'                 => 'ok',
            'members'                => $this->md_internal_chat->getRoomMembers($roomId),
            'allowed_slash_commands' => $slashAcl['commands'],
            'shared_slash_commands'  => $slashAcl['shared_commands'],
        ]);
    }

    public function set_member_role()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        $targetId = (int) $this->input->post('pengguna_id');
        $role = trim((string) $this->input->post('role'));

        $membership = $this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']));
        if (!$membership || ($membership->role !== 'owner' && !$me['is_admin'])) {
            $this->_json(['status' => 'error', 'msg' => 'Hanya Pembuat Room atau Administrator yang dapat mengatur Admin Grup.'], 403);
        }
        if (in_array($targetId, $me['linked_ids'], true)) {
            $this->_json(['status' => 'error', 'msg' => 'Tidak dapat mengubah role diri sendiri.'], 422);
        }

        $res = $this->md_internal_chat->setMemberRole($roomId, $targetId, $role, $me['id'], $me['nama']);
        if (is_array($res) && !empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'  => 'ok',
            'members' => $this->md_internal_chat->getRoomMembers($roomId),
        ]);
    }

    public function users()
    {
        $q = trim((string) $this->input->get('q', TRUE));
        $raw = ((int) $this->input->get('raw')) === 1;
        $users = $this->md_internal_chat->getActiveUsers($q, $raw);
        $this->_json([
            'status' => 'ok',
            'users'  => $users,
        ]);
    }

    public function account_links()
    {
        $me = $this->_me();
        if (empty($me['is_session_admin'])) {
            $this->_json(['status' => 'error', 'msg' => 'Hanya Administrator yang dapat mengelola tautan akun.'], 403);
        }
        $this->_json([
            'status' => 'ok',
            'links'  => $this->md_internal_chat->getAccountLinks(),
            'users'  => $this->md_internal_chat->getActiveUsers('', true),
        ]);
    }

    public function save_account_link()
    {
        $me = $this->_me();
        if (empty($me['is_session_admin'])) {
            $this->_json(['status' => 'error', 'msg' => 'Hanya Administrator yang dapat menautkan akun.'], 403);
        }
        $jabId = (int) $this->input->post('jabatan_pengguna_id');
        $priId = (int) $this->input->post('pribadi_pengguna_id');
        $res = $this->md_internal_chat->saveAccountLink($jabId, $priId, $me['id']);
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status' => 'ok',
            'links'  => $this->md_internal_chat->getAccountLinks(),
        ]);
    }

    public function delete_account_link()
    {
        $me = $this->_me();
        if (empty($me['is_session_admin'])) {
            $this->_json(['status' => 'error', 'msg' => 'Hanya Administrator yang dapat menghapus tautan akun.'], 403);
        }
        $linkId = (int) $this->input->post('id');
        $this->md_internal_chat->deleteAccountLink($linkId);
        $this->_json([
            'status' => 'ok',
            'links'  => $this->md_internal_chat->getAccountLinks(),
        ]);
    }

    public function search_references()
    {
        $refType = trim((string) $this->input->get('type', TRUE));
        $q = trim((string) $this->input->get('q', TRUE));
        $items = $this->md_internal_chat->searchReferences($refType, $q);
        $this->_json([
            'status' => 'ok',
            'items'  => $items,
        ]);
    }

    public function find_by_ref()
    {
        $me = $this->_me();
        $refType = trim((string) $this->input->get('ref_type', TRUE));
        $refId = trim((string) $this->input->get('ref_id', TRUE));
        $existing = $this->md_internal_chat->findExistingRoomByRef($refType, $refId, $me['id'], !empty($me['is_admin']));
        $this->_json([
            'status' => 'ok',
            'room'   => $existing,
        ]);
    }

    public function toggle_reaction()
    {
        $me = $this->_me();
        $msgId = (int) $this->input->post('message_id');
        $emoji = trim((string) $this->input->post('emoji', FALSE));
        $res = $this->md_internal_chat->toggleReaction($msgId, $me['id'], $emoji, !empty($me['is_admin']));
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'  => 'ok',
            'message' => $res['message'],
        ]);
    }

    public function toggle_pin()
    {
        $me = $this->_me();
        $msgId = (int) $this->input->post('message_id');
        $res = $this->md_internal_chat->togglePinMessage($msgId, $me['id'], !empty($me['is_admin']));
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'          => 'ok',
            'is_pinned'       => $res['is_pinned'],
            'message'         => $res['message'],
            'pinned_messages' => $res['pinned_messages'],
        ]);
    }

    public function toggle_pin_room()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        if (!$this->md_internal_chat->isMember($roomId, $me['id'])) {
            $this->_json(['status' => 'error', 'msg' => 'Gabung ke room terlebih dahulu untuk menyematkan room ini.'], 422);
        }
        $res = $this->md_internal_chat->togglePinRoom($roomId, $me['id']);
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'    => 'ok',
            'is_pinned' => $res['is_pinned'],
        ]);
    }

    public function toggle_mute_room()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        if (!$this->md_internal_chat->isMember($roomId, $me['id'])) {
            $this->_json(['status' => 'error', 'msg' => 'Gabung ke room terlebih dahulu untuk mengatur notifikasi room ini.'], 422);
        }
        $res = $this->md_internal_chat->toggleMuteRoom($roomId, $me['id']);
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'   => 'ok',
            'is_muted' => $res['is_muted'],
        ]);
    }

    public function vote_poll()
    {
        $me = $this->_me();
        $msgId = (int) $this->input->post('message_id');
        $optionId = (int) $this->input->post('option_id');
        $res = $this->md_internal_chat->votePoll($msgId, $me['id'], $optionId, !empty($me['is_admin']));
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'  => 'ok',
            'message' => $res['message'],
        ]);
    }

    public function toggle_checklist()
    {
        $me = $this->_me();
        $msgId = (int) $this->input->post('message_id');
        $itemId = (int) $this->input->post('item_id');
        $res = $this->md_internal_chat->toggleChecklistItem($msgId, $me['id'], $me['nama'], $itemId, !empty($me['is_admin']));
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'  => 'ok',
            'message' => $res['message'],
        ]);
    }

    public function add_checklist_item()
    {
        $me = $this->_me();
        $msgId = (int) $this->input->post('message_id');
        $text = trim((string) $this->input->post('text', FALSE));
        $res = $this->md_internal_chat->addChecklistItem($msgId, $me['id'], $text, !empty($me['is_admin']));
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'  => 'ok',
            'message' => $res['message'],
        ]);
    }

    public function toggle_star()
    {
        $me = $this->_me();
        $msgId = (int) $this->input->post('message_id');
        $res = $this->md_internal_chat->toggleStar($msgId, $me['id'], !empty($me['is_admin']));
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'  => 'ok',
            'starred' => !empty($res['starred']),
            'message' => $res['message'],
        ]);
    }

    public function starred_messages()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->get('room_id');
        if ($roomId > 0 && !$this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']))) {
            $this->_json(['status' => 'error', 'msg' => 'Anda bukan anggota room ini.'], 403);
        }
        $items = $this->md_internal_chat->getStarredMessages($me['id'], $roomId, 60, !empty($me['is_admin']));
        $this->_json([
            'status' => 'ok',
            'items'  => $items,
        ]);
    }

    public function search_messages()
    {
        $me = $this->_me();
        $q = trim((string) $this->input->get('q', TRUE));
        $date = trim((string) $this->input->get('date', TRUE));
        $roomId = (int) $this->input->get('room_id');
        if ($roomId > 0 && !$this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']))) {
            $this->_json(['status' => 'error', 'msg' => 'Anda bukan anggota room ini.'], 403);
        }
        $items = $this->md_internal_chat->searchMessages($me['id'], $q, $roomId, 60, !empty($me['is_admin']), $date);
        $this->_json([
            'status' => 'ok',
            'date'   => $this->md_internal_chat->parseSearchDate($date),
            'items'  => $items,
        ]);
    }

    public function message_dates()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->get('room_id');
        $month = trim((string) $this->input->get('month', TRUE));
        if ($month === '') {
            $month = date('Y-m');
        }
        if ($roomId <= 0 || !$this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']))) {
            $this->_json(['status' => 'error', 'msg' => 'Anda bukan anggota room ini.'], 403);
        }
        $validMonth = $this->md_internal_chat->parseSearchMonth($month);
        if ($validMonth === '') {
            $this->_json(['status' => 'error', 'msg' => 'Format bulan tidak valid.'], 422);
        }
        $this->_json([
            'status' => 'ok',
            'month'  => $validMonth,
            'days'   => $this->md_internal_chat->getRoomMessageDaysInMonth($roomId, $validMonth),
        ]);
    }

    public function slash_search()
    {
        $me = $this->_me();
        $cmd = strtolower(trim((string) $this->input->get('cmd', TRUE)));
        $q = trim((string) $this->input->get('q', TRUE));
        $roomId = (int) $this->input->get('room_id');
        if ($roomId > 0 && !$this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']))) {
            $this->_json(['status' => 'error', 'msg' => 'Anda bukan anggota room ini.'], 403);
        }
        $acl = $this->md_internal_chat->getAllowedSlashCommandsForUserInRoom($me['id'], $roomId, !empty($me['is_admin']));
        if (!in_array($cmd, $acl['commands'], true)) {
            $this->_json([
                'status' => 'error',
                'msg'    => 'Perintah /' . $cmd . ' hanya untuk role terkait (atau room yang beranggotakan role tersebut).',
            ], 403);
        }
        $items = $this->md_internal_chat->searchSlashCommand($cmd, $q);
        $this->_json([
            'status' => 'ok',
            'cmd'    => $cmd,
            'items'  => $items,
        ]);
    }

    public function toggle_decision()
    {
        $me = $this->_me();
        $msgId = (int) $this->input->post('message_id');
        $res = $this->md_internal_chat->toggleDecisionMessage($msgId, $me['id'], $me['nama'], !empty($me['is_admin']));
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'      => 'ok',
            'is_decision' => $res['is_decision'],
            'message'     => $res['message'],
            'decisions'   => $res['decisions'],
        ]);
    }

    public function thread_messages($rootId = 0)
    {
        $me = $this->_me();
        $res = $this->md_internal_chat->getThreadMessages((int) $rootId, $me['id'], !empty($me['is_admin']));
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 403);
        }
        $uiVersion = (int) $this->input->get('ui_v');
        $rootMsg = is_object($res['root'])
            ? (($uiVersion >= 2) ? $res['root'] : $this->md_internal_chat->adaptMessageForLegacyClient($res['root']))
            : $res['root'];
        $replies = $this->md_internal_chat->adaptMessagesForUiVersion($res['replies'], $uiVersion);
        $this->_json([
            'status'     => 'ok',
            'root'       => $rootMsg,
            'replies'    => $replies,
            'server_now' => time(),
            'ui_version' => Md_internal_chat::CHAT_UI_VERSION,
        ]);
    }

    public function acknowledge_message()
    {
        $me = $this->_me();
        $msgId = (int) $this->input->post('message_id');
        $status = trim((string) $this->input->post('status', TRUE));
        $note = trim((string) $this->input->post('note', TRUE));
        $res = $this->md_internal_chat->setAcknowledge($msgId, $me['id'], $status, $note, !empty($me['is_admin']));
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'  => 'ok',
            'message' => $res['message'],
        ]);
    }

    public function set_reminder()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        $msgId = (int) $this->input->post('message_id');
        $targetUserId = (int) $this->input->post('target_user_id');
        $preset = trim((string) $this->input->post('preset', TRUE));
        $customAt = trim((string) $this->input->post('custom_at', TRUE));
        $note = trim((string) $this->input->post('note', TRUE));

        $remindAt = $this->md_internal_chat->parseReminderOffset($preset, $customAt);
        if (!$remindAt) {
            $this->_json(['status' => 'error', 'msg' => 'Waktu pengingat tidak valid (harus waktu yang akan datang).'], 422);
        }

        $res = $this->md_internal_chat->createReminder($roomId, $msgId, $me['id'], $targetUserId, $remindAt, $note, !empty($me['is_admin']));
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'    => 'ok',
            'id'        => $res['id'],
            'remind_at' => $res['remind_at'],
            'reminders' => $res['reminders'],
            'msg'       => 'Pengingat dijadwalkan untuk ' . date('d M Y H:i', strtotime($res['remind_at'])) . ' WIB.',
        ]);
    }

    public function cancel_reminder()
    {
        $me = $this->_me();
        $remId = (int) $this->input->post('reminder_id');
        $res = $this->md_internal_chat->cancelReminder($remId, $me['id'], !empty($me['is_admin']));
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }
        $this->_json([
            'status'    => 'ok',
            'reminders' => $this->md_internal_chat->getRoomReminders($res['room_id'], $me['id'], !empty($me['is_admin'])),
        ]);
    }

    public function process_reminders()
    {
        $sent = $this->md_internal_chat->processDueReminders(true);
        $this->_json([
            'status' => 'ok',
            'sent'   => $sent,
        ]);
    }

    public function room_minutes_summary($roomId = 0)
    {
        $me = $this->_me();
        $roomId = (int) $roomId;
        if (!$this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']))) {
            $this->_json(['status' => 'error', 'msg' => 'Anda tidak memiliki akses ke room ini.'], 403);
        }
        $data = $this->md_internal_chat->buildRoomMinutesData($roomId, $me['id']);
        if (!$data) {
            $this->_json(['status' => 'error', 'msg' => 'Room tidak ditemukan.'], 404);
        }
        $this->_json([
            'status'       => 'ok',
            'summary_note' => (string) ($data['room']->summary_note ?? ''),
            'stats'        => $data['stats'],
        ]);
    }

    public function export_minutes($roomId = 0)
    {
        $me = $this->_me();
        $roomId = (int) $roomId;
        if (!$this->md_internal_chat->isMember($roomId, $me['id'], !empty($me['is_admin']))) {
            show_error('Anda tidak memiliki akses ke notulen room ini.', 403);
            return;
        }
        $data = $this->md_internal_chat->buildRoomMinutesData($roomId, $me['id']);
        if (!$data) {
            show_404();
            return;
        }
        $data['exported_by'] = $me['nama'];
        $data['exported_at'] = date('d M Y H:i') . ' WIB';
        $this->load->view('pages/v_internal_chat_minutes', $data);
    }
}
