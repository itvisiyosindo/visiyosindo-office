<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Internal_chat extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        grantAccessFor('all');
        $this->load->model('md_internal_chat');
    }

    private function _json($payload, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE))
            ->_display();
        exit;
    }

    private function _me()
    {
        $id = (int) sessPenggunaId();
        $nama = (string) $this->session->userdata('nama');
        if ($nama === '' && $id > 0) {
            $row = $this->db->select('nama')->get_where('pengguna', ['pengguna_id' => $id])->row();
            $nama = $row ? $row->nama : 'User #' . $id;
        }
        return [
            'id'         => $id,
            'linked_ids' => $this->md_internal_chat->getLinkedUserIds($id),
            'nama'       => $nama,
            'is_admin'   => isAdmin(),
        ];
    }

    public function unread_count()
    {
        $me = $this->_me();
        $this->md_internal_chat->syncDefaultDivisionRooms();
        $total = $this->md_internal_chat->getTotalUnread($me['id']);
        $this->_json([
            'status'       => 'ok',
            'total_unread' => $total,
        ]);
    }

    public function rooms()
    {
        $me = $this->_me();
        $this->md_internal_chat->syncDefaultDivisionRooms();
        $this->md_internal_chat->cleanupExpiredImages();

        $type = trim((string) $this->input->get('type', TRUE));
        $status = trim((string) $this->input->get('status', TRUE));
        $search = trim((string) $this->input->get('q', TRUE));

        $rooms = $this->md_internal_chat->getRoomsForUser($me['id'], $type, $status, $search);
        $totalUnread = $this->md_internal_chat->getTotalUnread($me['id']);

        $this->_json([
            'status'       => 'ok',
            'me'           => $me,
            'total_unread' => $totalUnread,
            'rooms'        => $rooms,
        ]);
    }

    public function room_detail($roomId = 0)
    {
        $me = $this->_me();
        $roomId = (int) $roomId;
        $membership = $this->md_internal_chat->isMember($roomId, $me['id']);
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
            'my_role'      => $membership->role,
            'can_manage'   => ($membership->role === 'owner' || $me['is_admin']),
            'members'      => $this->md_internal_chat->getRoomMembers($roomId),
            'gdrive_files' => $this->md_internal_chat->getRoomGdriveFiles($roomId),
        ]);
    }

    public function messages($roomId = 0)
    {
        $me = $this->_me();
        $roomId = (int) $roomId;
        $membership = $this->md_internal_chat->isMember($roomId, $me['id']);
        if (!$membership) {
            $this->_json(['status' => 'error', 'msg' => 'Anda tidak memiliki akses ke room ini.'], 403);
        }

        $afterId = (int) $this->input->get('after_id');
        if ($afterId === 0) {
            $this->md_internal_chat->cleanupExpiredImages();
        }
        $messages = $this->md_internal_chat->getMessages($roomId, $afterId, 120);

        if (!empty($messages)) {
            $last = end($messages);
            $this->md_internal_chat->markAsRead($roomId, $me['id'], (int) $last->id);
        } elseif ($afterId === 0) {
            $this->md_internal_chat->markAsRead($roomId, $me['id'], 0);
        }

        $room = $this->md_internal_chat->getRoomById($roomId);
        $payload = [
            'status'       => 'ok',
            'me'           => $me,
            'room'         => $room,
            'can_manage'   => ($membership->role === 'owner' || $me['is_admin']),
            'messages'     => $messages,
            'total_unread' => $this->md_internal_chat->getTotalUnread($me['id']),
            'server_now'   => time(),
        ];
        if ($afterId === 0) {
            $payload['members'] = $this->md_internal_chat->getRoomMembers($roomId);
        }

        $this->_json($payload);
    }

    private function _handleImageUpload()
    {
        if (empty($_FILES['image']) || empty($_FILES['image']['name']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            return ['path' => '', 'expires_at' => ''];
        }
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            return ['error' => 'Gagal mengunggah foto. Silakan coba lagi.'];
        }
        $maxBytes = 5 * 1024 * 1024; // 5 MB
        if ((int) $_FILES['image']['size'] > $maxBytes) {
            return ['error' => 'Ukuran foto maksimal 5 MB.'];
        }

        $tmpPath = $_FILES['image']['tmp_name'];
        $imgInfo = @getimagesize($tmpPath);
        if (!$imgInfo || empty($imgInfo['mime'])) {
            return ['error' => 'File harus berupa gambar yang valid (JPG, PNG, GIF, atau WEBP).'];
        }
        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
        ];
        $mime = strtolower((string) $imgInfo['mime']);
        if (!isset($mimeMap[$mime])) {
            return ['error' => 'Format foto hanya mendukung JPG, PNG, GIF, atau WEBP.'];
        }

        $targetDir = FCPATH . 'uploads/internal_chat/';
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['error' => 'Gagal menyiapkan folder penyimpanan foto.'];
        }
        $htaccess = $targetDir . '.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|phar)$\">\n    Require all denied\n</FilesMatch>\n");
        }

        $rand = function_exists('random_bytes') ? bin2hex(random_bytes(6)) : substr(md5(uniqid('', true)), 0, 12);
        $fileName = 'ic_' . date('Ymd_His') . '_' . $rand . '.' . $mimeMap[$mime];
        $destFull = $targetDir . $fileName;

        if (!@move_uploaded_file($tmpPath, $destFull)) {
            return ['error' => 'Gagal menyimpan file foto ke server.'];
        }

        return [
            'path'       => 'uploads/internal_chat/' . $fileName,
            'expires_at' => date('Y-m-d H:i:s', time() + 86400),
        ];
    }

    public function send_message()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        $membership = $this->md_internal_chat->isMember($roomId, $me['id']);
        if (!$membership) {
            $this->_json(['status' => 'error', 'msg' => 'Anda bukan anggota room ini.'], 403);
        }

        $upload = $this->_handleImageUpload();
        if (!empty($upload['error'])) {
            $this->_json(['status' => 'error', 'msg' => $upload['error']], 422);
        }

        $res = $this->md_internal_chat->sendMessage($roomId, $me['id'], $me['nama'], [
            'message'          => $this->input->post('message', FALSE),
            'gdrive_url'       => $this->input->post('gdrive_url', TRUE),
            'gdrive_title'     => $this->input->post('gdrive_title', TRUE),
            'image_path'       => $upload['path'],
            'image_expires_at' => $upload['expires_at'],
            'reply_to_id'      => $this->input->post('reply_to_id', TRUE),
            'mention_ids'      => $this->input->post('mention_ids'),
        ]);

        if (!empty($res['error'])) {
            if (!empty($upload['path'])) {
                $this->md_internal_chat->deletePhysicalImage($upload['path']);
            }
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }

        $this->_json([
            'status'     => 'ok',
            'message'    => $res['message'],
            'server_now' => time(),
        ]);
    }

    public function edit_message()
    {
        $me = $this->_me();
        $msgId = (int) $this->input->post('message_id');
        $newText = $this->input->post('message', FALSE);

        $res = $this->md_internal_chat->editMessage($msgId, $me['id'], $me['nama'], $newText);
        if (!empty($res['error'])) {
            $this->_json(['status' => 'error', 'msg' => $res['error']], 422);
        }

        $this->_json([
            'status'  => 'ok',
            'message' => $res['message'],
        ]);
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

        if (!$this->md_internal_chat->isMember((int) $sourceMsg->room_id, $me['id'])) {
            $this->_json(['status' => 'error', 'msg' => 'Anda tidak memiliki akses ke pesan asal.'], 403);
        }

        $sentCount = 0;
        foreach ($targetRoomIds as $tid) {
            $tid = (int) $tid;
            if ($tid <= 0) {
                continue;
            }
            if (!$this->md_internal_chat->isMember($tid, $me['id'])) {
                continue;
            }
            $fwdImagePath = '';
            $fwdImageExp = '';
            if (!empty($sourceMsg->image_path) && !$this->md_internal_chat->isImageExpired($sourceMsg->image_expires_at)) {
                $srcFull = FCPATH . ltrim($sourceMsg->image_path, '/');
                if (is_file($srcFull)) {
                    $ext = pathinfo($srcFull, PATHINFO_EXTENSION) ?: 'jpg';
                    $rand = function_exists('random_bytes') ? bin2hex(random_bytes(6)) : substr(md5(uniqid('', true)), 0, 12);
                    $copyRel = 'uploads/internal_chat/ic_' . date('Ymd_His') . '_' . $rand . '.' . $ext;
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
            $existing = $this->md_internal_chat->findExistingRoomByRef($refType, $refId, $me['id']);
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
        $membership = $this->md_internal_chat->isMember($roomId, $me['id']);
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

    public function delete_room()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        $membership = $this->md_internal_chat->isMember($roomId, $me['id']);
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

        $membership = $this->md_internal_chat->isMember($roomId, $me['id']);
        if (!$membership) {
            $this->_json(['status' => 'error', 'msg' => 'Anda tidak memiliki akses ke room ini.'], 403);
        }

        $room = $this->md_internal_chat->getRoomById($roomId);
        if (!$room || $room->room_type !== 'project') {
            $this->_json(['status' => 'error', 'msg' => 'Status hanya berlaku untuk Project/Case Room.'], 422);
        }

        $this->md_internal_chat->updateRoomStatus($roomId, $status, $me['id'], $me['nama']);
        $this->_json([
            'status' => 'ok',
            'room'   => $this->md_internal_chat->getRoomById($roomId),
        ]);
    }

    public function add_members()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        $membership = $this->md_internal_chat->isMember($roomId, $me['id']);
        if (!$membership) {
            $this->_json(['status' => 'error', 'msg' => 'Anda tidak memiliki akses ke room ini.'], 403);
        }

        $memberIds = $this->input->post('member_ids');
        if (!is_array($memberIds)) {
            $memberIds = array_filter(explode(',', (string) $memberIds));
        }
        $added = $this->md_internal_chat->addMembers($roomId, $memberIds, $me['id'], $me['nama']);
        $this->_json([
            'status'  => 'ok',
            'added'   => $added,
            'members' => $this->md_internal_chat->getRoomMembers($roomId),
        ]);
    }

    public function remove_member()
    {
        $me = $this->_me();
        $roomId = (int) $this->input->post('room_id');
        $targetId = (int) $this->input->post('pengguna_id');

        $membership = $this->md_internal_chat->isMember($roomId, $me['id']);
        if (!$membership || ($membership->role !== 'owner' && !$me['is_admin'])) {
            $this->_json(['status' => 'error', 'msg' => 'Hanya pembuat room atau Admin yang dapat mengeluarkan anggota.'], 403);
        }
        if (in_array($targetId, $me['linked_ids'], true)) {
            $this->_json(['status' => 'error', 'msg' => 'Tidak dapat mengeluarkan diri sendiri.'], 422);
        }

        $this->md_internal_chat->removeMember($roomId, $targetId, $me['id'], $me['nama']);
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
        if (!$me['is_admin']) {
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
        if (!$me['is_admin']) {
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
        if (!$me['is_admin']) {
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
}
