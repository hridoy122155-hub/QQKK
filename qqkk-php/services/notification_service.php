<?php
declare(strict_types=1);

/**
 * Notifications, Announcements, Mailbox & Live Support Chat Service
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class NotificationService
{
    // ===== ANNOUNCEMENTS =====
    public static function listAnnouncements(bool $publishedOnly = true): array
    {
        $rows = array_reverse(DataService::read('announcements'));
        if (!$publishedOnly) {
            return $rows;
        }
        return array_values(array_filter($rows, static fn(array $a): bool => !empty($a['is_published'])));
    }

    public static function createAnnouncement(string $title, string $body, string $category, bool $isPublished, int $adminId, string $adminLabel): array
    {
        $t = substr(trim($title), 0, 140);
        $b = substr(trim($body), 0, 4000);
        if ($t === '' || $b === '') {
            throw new InvalidArgumentException('Announcement title and message are required.');
        }
        $cat = in_array($category, ['general', 'maintenance', 'promo', 'security'], true) ? $category : 'general';
        $entry = DataService::store()->transaction(static function (StorageInterface $store) use ($t, $b, $cat, $isPublished): array {
            $rows = $store->read('announcements');
            $item = [
                'id' => $store->nextId($rows),
                'title' => $t,
                'body' => $b,
                'category' => $cat,
                'is_published' => $isPublished,
                'date' => today_key(),
                'created_at' => now_iso(),
                'updated_at' => now_iso(),
            ];
            $rows[] = $item;
            $store->write('announcements', $rows);
            return $item;
        });
        AuditService::log('admin', $adminId, $adminLabel, 'announcement_create', 'announcement', (string) $entry['id'], ['title' => $t]);
        return $entry;
    }

    public static function toggleAnnouncement(int $id, bool $isPublished, int $adminId, string $adminLabel): void
    {
        DataService::store()->transaction(static function (StorageInterface $store) use ($id, $isPublished): void {
            $rows = $store->read('announcements');
            foreach ($rows as $i => $a) {
                if ((int) ($a['id'] ?? 0) === $id) {
                    $rows[$i]['is_published'] = $isPublished;
                    $rows[$i]['updated_at'] = now_iso();
                    $store->write('announcements', $rows);
                    return;
                }
            }
            throw new RuntimeException('Announcement not found.');
        });
        AuditService::log('admin', $adminId, $adminLabel, 'announcement_toggle', 'announcement', (string) $id, ['published' => $isPublished]);
    }

    public static function deleteAnnouncement(int $id, int $adminId, string $adminLabel): void
    {
        DataService::store()->transaction(static function (StorageInterface $store) use ($id): void {
            $rows = array_values(array_filter($store->read('announcements'), static fn(array $a): bool => (int) ($a['id'] ?? 0) !== $id));
            $store->write('announcements', $rows);
        });
        AuditService::log('admin', $adminId, $adminLabel, 'announcement_delete', 'announcement', (string) $id);
    }

    // ===== USER NOTIFICATIONS & MAILBOX =====
    public static function pushInTransaction(StorageInterface $store, int $userId, string $type, string $title, string $message): array
    {
        $rows = $store->read('notifications');
        $item = [
            'id' => $store->nextId($rows),
            'user_id' => $userId,
            'type' => substr($type, 0, 40),
            'title' => substr(trim($title), 0, 140),
            'message' => substr(trim($message), 0, 2000),
            'is_read' => false,
            'date' => today_key(),
            'created_at' => now_iso(),
        ];
        $rows[] = $item;
        $store->write('notifications', $rows);
        return $item;
    }

    public static function sendNotification(int $userId, string $type, string $title, string $message, ?int $adminId = null, string $adminLabel = 'system'): array
    {
        if (trim($title) === '' || trim($message) === '') {
            throw new InvalidArgumentException('Notification title and message are required.');
        }
        $item = DataService::store()->transaction(static fn(StorageInterface $s): array => self::pushInTransaction($s, $userId, $type, $title, $message));
        if ($adminId !== null) {
            AuditService::log('admin', $adminId, $adminLabel, 'notification_send', 'notification', (string) $item['id'], ['user_id' => $userId, 'type' => $type]);
        }
        return $item;
    }

    public static function forUser(int $userId): array
    {
        $rows = array_reverse(DataService::read('notifications'));
        return array_values(array_filter($rows, static fn(array $n): bool => (int) ($n['user_id'] ?? 0) === $userId || (int) ($n['user_id'] ?? 0) === 0));
    }

    public static function unreadCount(int $userId): int
    {
        $cnt = 0;
        foreach (DataService::read('notifications') as $n) {
            if ((int) ($n['user_id'] ?? 0) === $userId && empty($n['is_read'])) {
                $cnt++;
            }
        }
        return $cnt;
    }

    public static function markRead(int $userId, int $notificationId = 0): void
    {
        DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $notificationId): void {
            $rows = $store->read('notifications');
            foreach ($rows as $i => $n) {
                if ((int) ($n['user_id'] ?? 0) !== $userId) {
                    continue;
                }
                if ($notificationId === 0 || (int) ($n['id'] ?? 0) === $notificationId) {
                    $rows[$i]['is_read'] = true;
                }
            }
            $store->write('notifications', $rows);
        });
    }

    public static function listAllNotifications(): array
    {
        return array_reverse(DataService::read('notifications'));
    }

    public static function deleteNotification(int $id, int $adminId, string $adminLabel): void
    {
        DataService::store()->transaction(static function (StorageInterface $store) use ($id): void {
            $rows = array_values(array_filter($store->read('notifications'), static fn(array $n): bool => (int) ($n['id'] ?? 0) !== $id));
            $store->write('notifications', $rows);
        });
        AuditService::log('admin', $adminId, $adminLabel, 'notification_delete', 'notification', (string) $id);
    }

    public static function sendMailboxMessage(int $userId, string $subject, string $body, int $adminId, string $adminLabel): array
    {
        $subj = substr(trim($subject), 0, 160);
        $txt = substr(trim($body), 0, 4000);
        if ($subj === '' || $txt === '') {
            throw new InvalidArgumentException('Subject and message body are required.');
        }
        $item = DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $subj, $txt, $adminId): array {
            $rows = $store->read('mailbox_messages');
            $entry = [
                'id' => $store->nextId($rows),
                'user_id' => $userId,
                'sender_role' => 'admin',
                'sender_id' => $adminId,
                'subject' => $subj,
                'body' => $txt,
                'is_read' => false,
                'date' => today_key(),
                'created_at' => now_iso(),
            ];
            $rows[] = $entry;
            $store->write('mailbox_messages', $rows);
            if ($userId > 0) {
                self::pushInTransaction($store, $userId, 'mailbox', 'New Mailbox Message: ' . $subj, substr($txt, 0, 200));
            }
            return $entry;
        });
        AuditService::log('admin', $adminId, $adminLabel, 'mailbox_send', 'mailbox', (string) $item['id'], ['user_id' => $userId]);
        return $item;
    }

    public static function mailboxForUser(int $userId): array
    {
        $rows = array_reverse(DataService::read('mailbox_messages'));
        return array_values(array_filter($rows, static fn(array $m): bool => (int) ($m['user_id'] ?? 0) === $userId || (int) ($m['user_id'] ?? 0) === 0));
    }

    public static function listAllMailbox(): array
    {
        return array_reverse(DataService::read('mailbox_messages'));
    }

    public static function deleteMailboxMessage(int $id, int $adminId, string $adminLabel): void
    {
        DataService::store()->transaction(static function (StorageInterface $store) use ($id): void {
            $rows = array_values(array_filter($store->read('mailbox_messages'), static fn(array $m): bool => (int) ($m['id'] ?? 0) !== $id));
            $store->write('mailbox_messages', $rows);
        });
        AuditService::log('admin', $adminId, $adminLabel, 'mailbox_delete', 'mailbox', (string) $id);
    }

    // ===== SUPPORT CHAT THREADS & MESSAGES =====
    public static function threadForUser(int $userId): array
    {
        $messages = DataService::read('support_messages');
        return array_values(array_filter($messages, static fn(array $m): bool => (int) ($m['user_id'] ?? 0) === $userId));
    }

    public static function sendSupportMessage(int $userId, string $senderRole, string $body, ?int $adminId = null, string $senderName = ''): array
    {
        $txt = substr(trim($body), 0, 2000);
        if ($txt === '') {
            throw new InvalidArgumentException('Message cannot be empty.');
        }
        $role = $senderRole === 'admin' ? 'admin' : 'user';
        $entry = DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $role, $txt, $adminId, $senderName): array {
            $msgs = $store->read('support_messages');
            $item = [
                'id' => $store->nextId($msgs),
                'user_id' => $userId,
                'sender_role' => $role,
                'sender_id' => $role === 'admin' ? $adminId : $userId,
                'sender_name' => substr($senderName, 0, 80),
                'body' => $txt,
                'read_by_admin' => $role === 'admin',
                'read_by_user' => $role === 'user',
                'date' => today_key(),
                'created_at' => now_iso(),
            ];
            $msgs[] = $item;
            $store->write('support_messages', $msgs);

            $threads = $store->read('support_threads');
            $found = false;
            foreach ($threads as $i => $th) {
                if ((int) ($th['user_id'] ?? 0) === $userId) {
                    $threads[$i]['last_message'] = substr($txt, 0, 120);
                    $threads[$i]['last_sender_role'] = $role;
                    $threads[$i]['updated_at'] = now_iso();
                    $threads[$i]['status'] = 'open';
                    if ($role === 'user') {
                        $threads[$i]['unread_admin'] = (int) ($threads[$i]['unread_admin'] ?? 0) + 1;
                    } else {
                        $threads[$i]['unread_user'] = (int) ($threads[$i]['unread_user'] ?? 0) + 1;
                    }
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $threads[] = [
                    'id' => $store->nextId($threads),
                    'user_id' => $userId,
                    'status' => 'open',
                    'last_message' => substr($txt, 0, 120),
                    'last_sender_role' => $role,
                    'unread_admin' => $role === 'user' ? 1 : 0,
                    'unread_user' => $role === 'admin' ? 1 : 0,
                    'created_at' => now_iso(),
                    'updated_at' => now_iso(),
                ];
            }
            $store->write('support_threads', $threads);

            if ($role === 'admin') {
                self::pushInTransaction($store, $userId, 'support', 'Customer Service Reply', substr($txt, 0, 180));
            }
            return $item;
        });
        if ($role === 'admin' && $adminId !== null) {
            AuditService::log('admin', $adminId, $senderName ?: 'Admin', 'support_reply', 'support', (string) $userId);
        }
        return $entry;
    }

    public static function markSupportRead(int $userId, string $readerRole): void
    {
        DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $readerRole): void {
            $threads = $store->read('support_threads');
            foreach ($threads as $i => $th) {
                if ((int) ($th['user_id'] ?? 0) === $userId) {
                    if ($readerRole === 'admin') {
                        $threads[$i]['unread_admin'] = 0;
                    } else {
                        $threads[$i]['unread_user'] = 0;
                    }
                    break;
                }
            }
            $store->write('support_threads', $threads);

            $msgs = $store->read('support_messages');
            foreach ($msgs as $i => $m) {
                if ((int) ($m['user_id'] ?? 0) !== $userId) {
                    continue;
                }
                if ($readerRole === 'admin') {
                    $msgs[$i]['read_by_admin'] = true;
                } else {
                    $msgs[$i]['read_by_user'] = true;
                }
            }
            $store->write('support_messages', $msgs);
        });
    }

    public static function listSupportThreads(): array
    {
        $threads = DataService::read('support_threads');
        usort($threads, static fn(array $a, array $b): int => strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? '')));
        $usersById = [];
        foreach (DataService::read('users') as $u) {
            $usersById[(int) ($u['id'] ?? 0)] = UserService::sanitizePublic($u);
        }
        foreach ($threads as $i => $th) {
            $uid = (int) ($th['user_id'] ?? 0);
            $threads[$i]['account_id'] = $usersById[$uid]['account_id'] ?? make_account_id($uid);
            $threads[$i]['username'] = $usersById[$uid]['username'] ?? 'unknown';
        }
        return $threads;
    }

    public static function unreadSupportCountForAdmin(): int
    {
        $cnt = 0;
        foreach (DataService::read('support_threads') as $th) {
            $cnt += (int) ($th['unread_admin'] ?? 0);
        }
        return $cnt;
    }
}
