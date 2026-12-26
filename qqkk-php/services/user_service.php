<?php
declare(strict_types=1);

/**
 * User Profile, Wallet Binding, Restrictions & Password Service
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class UserService
{
    public static function findById(int $userId): ?array
    {
        return DataService::store()->findBy('users', 'id', $userId);
    }

    public static function sanitizePublic(array $user): array
    {
        unset($user['password_hash'], $user['withdraw_password_hash']);
        return $user;
    }

    public static function getProfile(int $userId): array
    {
        $row = DataService::store()->findBy('user_profiles', 'user_id', $userId);
        return $row ?? [
            'user_id' => $userId,
            'real_name' => '',
            'withdraw_name' => '',
            'birthday' => '',
            'id_number' => '',
            'bkash_number' => '',
            'nagad_number' => '',
            'rocket_number' => '',
        ];
    }

    public static function updateProfile(int $userId, array $input): array
    {
        $withdrawName = substr(trim((string) ($input['withdraw_name'] ?? '')), 0, 80);
        $birthday = substr(trim((string) ($input['birthday'] ?? '')), 0, 20);
        $idNumber = substr(trim((string) ($input['id_number'] ?? '')), 0, 40);
        $email = substr(trim((string) ($input['email'] ?? '')), 0, 140);
        $countryCode = substr(trim((string) ($input['country_code'] ?? '+880')), 0, 10);
        $phone = preg_replace('/\s+/', '', trim((string) ($input['phone'] ?? ''))) ?? '';

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Please enter a valid email address.');
        }
        if ($phone !== '' && !preg_match('/^\d{6,15}$/', $phone)) {
            throw new InvalidArgumentException('Please enter a valid numeric phone number.');
        }

        $normEmail = strtolower($email);
        $normPhone = $phone !== '' ? AuthService::normalizeBdPhone($phone) : '';
        $storedPhone = $normPhone !== '' ? $normPhone : $phone;

        return DataService::store()->transaction(static function (StorageInterface $store) use (
            $userId, $withdrawName, $birthday, $idNumber, $normEmail, $countryCode, $storedPhone, $normPhone
        ): array {
            $users = $store->read('users');
            $targetIdx = null;
            foreach ($users as $i => $u) {
                $uidRow = (int) ($u['id'] ?? 0);
                if ($uidRow === $userId) {
                    $targetIdx = $i;
                    continue;
                }
                if ($normEmail !== '' && strtolower(trim((string) ($u['email'] ?? ''))) === $normEmail) {
                    throw new RuntimeException('This email address is already registered.');
                }
                if ($storedPhone !== '') {
                    $otherRaw = preg_replace('/\D/', '', (string) ($u['phone'] ?? '')) ?? '';
                    $otherNorm = $otherRaw !== '' ? AuthService::normalizeBdPhone($otherRaw) : '';
                    if (($normPhone !== '' && $otherNorm !== '' && $otherNorm === $normPhone)
                        || ($otherRaw !== '' && $otherRaw === $storedPhone)) {
                        throw new RuntimeException('This mobile number is already registered.');
                    }
                }
            }
            if ($targetIdx === null) {
                throw new RuntimeException('User not found.');
            }

            $profiles = $store->read('user_profiles');
            $pIdx = null;
            foreach ($profiles as $i => $p) {
                if ((int) ($p['user_id'] ?? 0) === $userId) {
                    $pIdx = $i;
                    break;
                }
            }
            $entry = [
                'user_id' => $userId,
                'real_name' => $withdrawName,
                'withdraw_name' => $withdrawName,
                'birthday' => $birthday,
                'id_number' => $idNumber,
                'bkash_number' => $pIdx !== null ? (string) ($profiles[$pIdx]['bkash_number'] ?? '') : '',
                'nagad_number' => $pIdx !== null ? (string) ($profiles[$pIdx]['nagad_number'] ?? '') : '',
                'rocket_number' => $pIdx !== null ? (string) ($profiles[$pIdx]['rocket_number'] ?? '') : '',
                'updated_at' => now_iso(),
            ];
            if ($pIdx !== null) {
                $profiles[$pIdx] = $entry;
            } else {
                $profiles[] = $entry;
            }
            $store->write('user_profiles', $profiles);

            if ($withdrawName !== '') {
                $users[$targetIdx]['display_name'] = $withdrawName;
            }
            if ($normEmail !== '') {
                $users[$targetIdx]['email'] = $normEmail;
            }
            if ($storedPhone !== '') {
                $users[$targetIdx]['country_code'] = $countryCode;
                $users[$targetIdx]['phone'] = $storedPhone;
            }
            $users[$targetIdx]['updated_at'] = now_iso();
            $store->write('users', $users);
            return $entry;
        });
    }

    public static function bindWalletNumber(int $userId, string $method, string $number): array
    {
        $m = strtoupper(trim($method));
        if (!in_array($m, ['BKASH', 'NAGAD', 'ROCKET'], true)) {
            throw new InvalidArgumentException('Unsupported wallet provider.');
        }
        $clean = preg_replace('/\D/', '', $number) ?? '';
        if (strlen($clean) < 10 || strlen($clean) > 14) {
            throw new InvalidArgumentException('Wallet number must be 10 to 14 digits.');
        }
        $field = match ($m) {
            'BKASH' => 'bkash_number',
            'ROCKET' => 'rocket_number',
            default => 'nagad_number',
        };
        return DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $field, $clean): array {
            $profiles = $store->read('user_profiles');
            $idx = null;
            foreach ($profiles as $i => $p) {
                if ((int) ($p['user_id'] ?? 0) === $userId) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) {
                $profiles[] = [
                    'user_id' => $userId,
                    'real_name' => '',
                    'withdraw_name' => '',
                    'birthday' => '',
                    'id_number' => '',
                    'bkash_number' => '',
                    'nagad_number' => '',
                    'rocket_number' => '',
                ];
                $idx = count($profiles) - 1;
            }
            $profiles[$idx][$field] = $clean;
            $profiles[$idx]['updated_at'] = now_iso();
            $store->write('user_profiles', $profiles);
            return $profiles[$idx];
        });
    }

    public static function securityScore(int $userId): array
    {
        $user = self::findById($userId) ?? [];
        $profile = self::getProfile($userId);
        $flags = [
            'personal' => ($profile['withdraw_name'] ?? '') !== '',
            'ewallet' => ($profile['bkash_number'] ?? '') !== '' || ($profile['nagad_number'] ?? '') !== '' || ($profile['rocket_number'] ?? '') !== '',
            'login_pwd' => true,
            'withdraw_pwd' => !empty($user['withdraw_password_hash']),
            'phone' => !empty($user['phone_verified']),
        ];
        $done = count(array_filter($flags));
        $pct = $done * 20;
        $level = $pct < 40 ? 'Low' : ($pct < 80 ? 'Medium' : 'High');
        return ['flags' => $flags, 'percent' => $pct, 'level' => $level, 'score' => $done];
    }

    public static function listAll(string $search = '', string $status = 'all'): array
    {
        $users = array_reverse(DataService::read('users'));
        $walletsByUid = [];
        foreach (DataService::read('wallets') as $w) {
            $walletsByUid[(int) ($w['user_id'] ?? 0)] = $w;
        }
        $q = strtolower(trim($search));
        $out = [];
        foreach ($users as $u) {
            if ($status !== '' && $status !== 'all' && ($u['account_status'] ?? 'active') !== $status) {
                continue;
            }
            if ($q !== '') {
                $hay = strtolower(($u['account_id'] ?? '') . ' ' . ($u['username'] ?? '') . ' ' . ($u['email'] ?? '') . ' ' . ($u['display_name'] ?? ''));
                if (!str_contains($hay, $q)) {
                    continue;
                }
            }
            $pub = self::sanitizePublic($u);
            $pub['wallet'] = $walletsByUid[(int) ($u['id'] ?? 0)] ?? ['available_balance' => 0, 'held_balance' => 0, 'is_on_hold' => false];
            $out[] = $pub;
        }
        return $out;
    }

    public static function adminUpdateRestrictions(
        int $userId,
        string $status,
        bool $withdrawBlocked,
        bool $walletHold,
        string $reason,
        int $adminId,
        string $adminLabel
    ): array {
        if (!in_array($status, ['active', 'hold', 'suspended'], true)) {
            throw new InvalidArgumentException('Invalid account status.');
        }
        $user = DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $status, $withdrawBlocked): array {
            $users = $store->read('users');
            foreach ($users as $i => $u) {
                if ((int) ($u['id'] ?? 0) === $userId) {
                    $users[$i]['account_status'] = $status;
                    $users[$i]['withdraw_blocked'] = $withdrawBlocked;
                    $users[$i]['updated_at'] = now_iso();
                    $store->write('users', $users);
                    return self::sanitizePublic($users[$i]);
                }
            }
            throw new RuntimeException('User not found.');
        });
        WalletService::adminSetWalletHold($userId, $walletHold, $reason, $adminId, $adminLabel);
        AuditService::log('admin', $adminId, $adminLabel, 'user_restrictions_update', 'user', (string) $userId, [
            'account_status' => $status,
            'withdraw_blocked' => $withdrawBlocked,
            'wallet_hold' => $walletHold,
            'reason' => $reason,
        ]);
        return $user;
    }
}
