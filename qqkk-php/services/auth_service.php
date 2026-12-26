<?php
declare(strict_types=1);

/**
 * Isolated Authentication & RBAC Service (User Session vs Admin Session)
 *
 * - Uses PHP password_hash() / password_verify() exclusively.
 * - Regenerates session ID on login to prevent session fixation.
 * - Admin login CANNOT share or escalate from a User session.
 * - Owner Admin holds full permissions; Staff Admins hold granular permissions.
 * - First-owner admin setup is permanently disabled once an owner exists.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class AuthService
{
    public static function permissionsCatalog(): array
    {
        return [
            'dashboard'      => 'Dashboard & Statistics',
            'users'          => 'Users Management',
            'wallets'        => 'Wallets & Balance Adjustments',
            'deposits'       => 'Deposit Reviews',
            'withdrawals'    => 'Withdrawal Reviews',
            'transactions'   => 'Transaction History',
            'games'          => 'Games, Providers & Categories',
            'banners'        => 'Home Banners & Media Library',
            'bonuses'        => 'Daily Bonus & Promotions',
            'jackpot'        => 'Jackpot Campaigns & Claims',
            'vip'            => 'VIP Program',
            'referral'       => 'Referral Program',
            'payments'       => 'Payment Method Numbers',
            'communications' => 'Announcements, Popups & Mailbox',
            'support'        => 'Support Live Chat',
            'branding'       => 'Site Logo & Branding',
            'settings'       => 'General Website Settings',
            'security'       => 'Security Settings',
            'logs'           => 'Admin Activity Logs',
        ];
    }

    public static function minAdminPasswordLength(): int
    {
        if (class_exists('SettingsService')) {
            $settings = SettingsService::all();
            $min = (int) ($settings['security_min_admin_password'] ?? 10);
            return max(8, min(32, $min));
        }
        return 10;
    }

    public static function adminHasPermission(?array $admin, string $permission): bool
    {
        if (!$admin || empty($admin['is_active'])) {
            return false;
        }
        if (($admin['role'] ?? '') === 'owner') {
            return true;
        }
        $perms = $admin['permissions'] ?? [];
        if (!is_array($perms)) {
            return false;
        }
        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }

    public static function listAdmins(): array
    {
        $rows = DataService::read('admins');
        foreach ($rows as &$r) {
            unset($r['password_hash']);
            if (!isset($r['permissions']) || !is_array($r['permissions'])) {
                $r['permissions'] = (($r['role'] ?? '') === 'owner') ? ['*'] : ['dashboard', 'deposits', 'withdrawals', 'support'];
            }
        }
        unset($r);
        usort($rows, static fn(array $a, array $b): int => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));
        return $rows;
    }

    public static function createStaffAdmin(string $username, string $email, string $displayName, string $password, string $role, array $permissions, int $ownerId, string $ownerLabel): array
    {
        $u = strtolower(trim($username));
        $em = strtolower(trim($email));
        $r = in_array($role, ['admin', 'finance', 'support'], true) ? $role : 'admin';
        $minPw = self::minAdminPasswordLength();
        if (!preg_match('/^[a-z0-9_]{4,32}$/', $u) || !filter_var($em, FILTER_VALIDATE_EMAIL) || strlen($password) < $minPw) {
            throw new InvalidArgumentException('Invalid username (4-32 chars), email, or password (min ' . $minPw . ' chars).');
        }
        $catalog = array_keys(self::permissionsCatalog());
        $cleanPerms = array_values(array_intersect($catalog, array_map('strval', $permissions)));
        if (!in_array('dashboard', $cleanPerms, true)) {
            array_unshift($cleanPerms, 'dashboard');
        }

        $created = DataService::store()->transaction(static function (StorageInterface $store) use ($u, $em, $displayName, $password, $r, $cleanPerms): array {
            $admins = $store->read('admins');
            foreach ($admins as $a) {
                if (strtolower((string) ($a['username'] ?? '')) === $u || strtolower((string) ($a['email'] ?? '')) === $em) {
                    throw new RuntimeException('Admin username or email already exists.');
                }
            }
            $entry = [
                'id' => $store->nextId($admins),
                'username' => $u,
                'email' => $em,
                'display_name' => substr(trim($displayName) ?: 'Staff', 0, 80),
                'password_hash' => hash_password_secure($password),
                'role' => $r,
                'permissions' => $cleanPerms,
                'is_active' => true,
                'last_login_at' => null,
                'last_login_ip' => '',
                'created_at' => now_iso(),
                'updated_at' => now_iso(),
            ];
            $admins[] = $entry;
            $store->write('admins', $admins);
            unset($entry['password_hash']);
            return $entry;
        });
        AuditService::log('admin', $ownerId, $ownerLabel, 'admin_staff_create', 'admin', (string) $created['id'], ['email' => $em, 'role' => $r, 'permissions' => $cleanPerms]);
        return $created;
    }

    public static function updateStaffAdmin(int $targetId, string $role, array $permissions, bool $isActive, string $newPassword, int $ownerId, string $ownerLabel): void
    {
        $catalog = array_keys(self::permissionsCatalog());
        $cleanPerms = array_values(array_intersect($catalog, array_map('strval', $permissions)));
        if (!in_array('dashboard', $cleanPerms, true)) {
            array_unshift($cleanPerms, 'dashboard');
        }
        $r = in_array($role, ['admin', 'finance', 'support'], true) ? $role : 'admin';

        DataService::store()->transaction(static function (StorageInterface $store) use ($targetId, $r, $cleanPerms, $isActive, $newPassword): void {
            $admins = $store->read('admins');
            foreach ($admins as $i => $a) {
                if ((int) ($a['id'] ?? 0) !== $targetId) {
                    continue;
                }
                if (($a['role'] ?? '') === 'owner') {
                    throw new RuntimeException('Owner Admin role and permissions cannot be downgraded here.');
                }
                $admins[$i]['role'] = $r;
                $admins[$i]['permissions'] = $cleanPerms;
                $admins[$i]['is_active'] = $isActive;
                if ($newPassword !== '') {
                    $minPw = self::minAdminPasswordLength();
                    if (strlen($newPassword) < $minPw) {
                        throw new InvalidArgumentException('Reset password must be at least ' . $minPw . ' characters.');
                    }
                    $admins[$i]['password_hash'] = hash_password_secure($newPassword);
                }
                $admins[$i]['updated_at'] = now_iso();
                $store->write('admins', $admins);
                return;
            }
            throw new RuntimeException('Staff admin not found.');
        });
        AuditService::log('admin', $ownerId, $ownerLabel, 'admin_staff_update', 'admin', (string) $targetId, ['role' => $r, 'active' => $isActive, 'permissions' => $cleanPerms, 'password_reset' => $newPassword !== '']);
    }

    public static function deleteStaffAdmin(int $targetId, int $ownerId, string $ownerLabel): void
    {
        DataService::store()->transaction(static function (StorageInterface $store) use ($targetId): void {
            $admins = $store->read('admins');
            $next = [];
            foreach ($admins as $a) {
                if ((int) ($a['id'] ?? 0) === $targetId) {
                    if (($a['role'] ?? '') === 'owner') {
                        throw new RuntimeException('Owner Admin account cannot be deleted.');
                    }
                    continue;
                }
                $next[] = $a;
            }
            $store->write('admins', $next);
        });
        AuditService::log('admin', $ownerId, $ownerLabel, 'admin_staff_delete', 'admin', (string) $targetId);
    }

    // ===== USER AUTH =====
    public static function currentUser(): ?array
    {
        if (QQKK_SESSION_MODE !== 'user') {
            return null;
        }
        $uid = $_SESSION['qqkk_user_id'] ?? null;
        if (!is_int($uid) || $uid <= 0) {
            return null;
        }
        $u = UserService::findById($uid);
        if (!$u) {
            unset($_SESSION['qqkk_user_id']);
            return null;
        }
        return UserService::sanitizePublic($u);
    }

    public static function normalizeBdPhone(string $raw): string
    {
        $cleaned = preg_replace('/[\s\-()]/', '', trim($raw)) ?? '';
        if ($cleaned === '') {
            return '';
        }
        $digits = str_starts_with($cleaned, '+') ? substr($cleaned, 1) : $cleaned;
        if (preg_match('/^\d+$/', $digits) !== 1) {
            return '';
        }
        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            $digits = '0' . substr($digits, 3);
        } elseif (strlen($digits) === 10 && preg_match('/^1[3-9]\d{8}$/', $digits) === 1) {
            $digits = '0' . $digits;
        }
        return preg_match('/^01[3-9]\d{8}$/', $digits) === 1 ? $digits : '';
    }

    public static function registerUser(string $username, string $email, string $password, string $phone = '', string $referralCode = ''): array
    {
        $settings = SettingsService::all();
        if (empty($settings['registration_enabled'])) {
            throw new RuntimeException('New registrations are currently disabled.');
        }
        $uname = strtolower(trim($username));
        $mail = strtolower(trim($email));
        $rawPhone = trim($phone);
        $normPhone = $rawPhone !== '' ? self::normalizeBdPhone($rawPhone) : '';

        if ($rawPhone !== '' && $normPhone === '') {
            throw new InvalidArgumentException('Please enter a valid Bangladesh mobile number (e.g. 017XXXXXXXX or 17XXXXXXXX).');
        }
        if ($uname === '' && $normPhone !== '') {
            $uname = 'm' . $normPhone;
        }
        if (!preg_match('/^[a-z0-9_]{4,24}$/', $uname)) {
            throw new InvalidArgumentException('Username must be 4-24 lowercase letters, numbers, or underscores.');
        }
        if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Please enter a valid email address.');
        }
        if ($mail === '' && $normPhone === '') {
            throw new InvalidArgumentException('Please enter a mobile number or email address.');
        }
        if (strlen($password) < 6 || strlen($password) > 64) {
            throw new InvalidArgumentException('Password must be between 6 and 64 characters.');
        }
        $cleanRef = preg_replace('/[^a-z0-9]/', '', strtolower(trim($referralCode))) ?? '';

        $created = DataService::store()->transaction(static function (StorageInterface $store) use ($uname, $mail, $password, $normPhone, $cleanRef): array {
            $users = $store->read('users');
            foreach ($users as $u) {
                if (strtolower((string) ($u['username'] ?? '')) === $uname) {
                    throw new RuntimeException('This account or mobile number is already registered.');
                }
                if ($mail !== '' && strtolower((string) ($u['email'] ?? '')) === $mail) {
                    throw new RuntimeException('This email address is already registered.');
                }
                if ($normPhone !== '') {
                    $existingPhone = self::normalizeBdPhone((string) ($u['phone'] ?? ''));
                    if ($existingPhone !== '' && $existingPhone === $normPhone) {
                        throw new RuntimeException('This mobile number is already registered.');
                    }
                }
            }
            $newId = $store->nextId($users);
            $inviteCode = make_invite_code($newId);
            $referrerId = null;
            $validRefCode = '';
            if ($cleanRef !== '' && $cleanRef !== $inviteCode) {
                foreach ($users as $u) {
                    if (strtolower((string) ($u['invite_code'] ?? '')) === $cleanRef) {
                        $referrerId = (int) $u['id'];
                        $validRefCode = $cleanRef;
                        break;
                    }
                }
            }
            $user = [
                'id' => $newId,
                'account_id' => make_account_id($newId),
                'username' => $uname,
                'email' => $mail,
                'phone' => $normPhone,
                'country_code' => '+880',
                'password_hash' => hash_password_secure($password),
                'withdraw_password_hash' => '',
                'display_name' => $normPhone !== '' ? ('+880 ' . substr($normPhone, 1)) : $uname,
                'invite_code' => $inviteCode,
                'referred_by_user_id' => $referrerId,
                'referred_by_code' => $validRefCode,
                'vip_level' => 0,
                'account_status' => 'active',
                'withdraw_blocked' => false,
                'phone_verified' => false,
                'last_login_at' => now_iso(),
                'last_login_ip' => client_ip(),
                'created_at' => now_iso(),
                'updated_at' => now_iso(),
            ];
            $users[] = $user;
            $store->write('users', $users);

            WalletService::ensureWallet($store, $newId);

            if ($referrerId !== null && $referrerId !== $newId) {
                $refs = $store->read('referrals');
                $refs[] = [
                    'id' => $store->nextId($refs),
                    'referrer_id' => $referrerId,
                    'invitee_id' => $newId,
                    'invitee_mask' => substr($user['account_id'], 0, 2) . '****' . substr($user['account_id'], -2),
                    'status' => 'registered',
                    'first_deposit_amount' => 0.0,
                    'registered_date' => today_key(),
                    'created_at' => now_iso(),
                ];
                $store->write('referrals', $refs);
            }
            return UserService::sanitizePublic($user);
        });

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['qqkk_user_id'] = (int) $created['id'];
        unset($_SESSION['qqkk_pending_ref']);
        try {
            AuditService::log('user', (int) $created['id'], $created['account_id'], 'user_register', 'user', (string) $created['id']);
        } catch (Throwable $auditErr) {
            error_log('[QQKK Auth] Post-register audit log failed: ' . $auditErr->getMessage());
        }
        return $created;
    }

    public static function loginUser(string $identifier, string $password): array
    {
        $id = strtolower(trim($identifier));
        if ($id === '' || $password === '') {
            throw new InvalidArgumentException('Enter your mobile number or email and password.');
        }
        $normPhone = self::normalizeBdPhone($id);
        $rateKey = $normPhone !== '' ? $normPhone : $id;
        $rl = rate_limit_check('user_login', $rateKey, RATE_LIMIT_LOGIN_MAX, RATE_LIMIT_LOGIN_WINDOW);
        if (!$rl['allowed']) {
            throw new RuntimeException('Too many failed attempts. Try again in ' . $rl['retry_after'] . ' seconds.');
        }
        $found = null;
        $users = DataService::read('users');
        foreach ($users as $u) {
            $uPhone = self::normalizeBdPhone((string) ($u['phone'] ?? ''));
            $matchPhone = ($normPhone !== '' && $uPhone !== '' && $uPhone === $normPhone);
            $matchUsername = (strtolower((string) ($u['username'] ?? '')) === $id);
            $matchEmail = (($u['email'] ?? '') !== '' && strtolower((string) ($u['email'] ?? '')) === $id);
            if ($matchPhone || $matchUsername || $matchEmail) {
                $found = $u;
                break;
            }
        }
        if (!$found || !verify_password_secure($password, (string) ($found['password_hash'] ?? ''))) {
            rate_limit_hit('user_login', $rateKey, RATE_LIMIT_LOGIN_WINDOW);
            throw new RuntimeException('Invalid credentials. Please check your mobile number/email and password.');
        }
        if (($found['account_status'] ?? 'active') === 'suspended') {
            throw new RuntimeException('This account is suspended. Contact Customer Service.');
        }
        rate_limit_clear('user_login', $rateKey);
        DataService::store()->transaction(static function (StorageInterface $store) use ($found): void {
            $list = $store->read('users');
            foreach ($list as $i => $u) {
                if ((int) ($u['id'] ?? 0) === (int) $found['id']) {
                    $list[$i]['last_login_at'] = now_iso();
                    $list[$i]['last_login_ip'] = client_ip();
                    break;
                }
            }
            $store->write('users', $list);
        });
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['qqkk_user_id'] = (int) $found['id'];
        try {
            AuditService::log('user', (int) $found['id'], (string) $found['account_id'], 'user_login', 'user', (string) $found['id']);
        } catch (Throwable $auditErr) {
            error_log('[QQKK Auth] Post-login audit log failed: ' . $auditErr->getMessage());
        }
        return UserService::sanitizePublic($found);
    }

    public static function loginOrRegisterOAuthUser(
        string $provider,
        string $providerUserId,
        string $email,
        string $displayName,
        bool $emailVerified = false
    ): array {
        $prov = strtolower(trim($provider));
        if (!in_array($prov, ['google', 'facebook'], true)) {
            throw new InvalidArgumentException('Unsupported OAuth provider.');
        }
        $pid = preg_replace('/[^a-zA-Z0-9._-]/', '', trim($providerUserId)) ?? '';
        $mail = strtolower(trim($email));
        if ($pid === '') {
            throw new RuntimeException('OAuth provider did not return a valid account identifier.');
        }
        if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('OAuth provider returned an invalid email address.');
        }
        if ($prov === 'google' && ($mail === '' || !$emailVerified)) {
            throw new RuntimeException('A verified Google email address is required to sign in.');
        }

        $isNew = false;
        $user = DataService::store()->transaction(static function (StorageInterface $store) use ($prov, $pid, $mail, $displayName, $emailVerified, &$isNew): array {
            $users = $store->read('users');
            $foundIdx = -1;
            // 1. Match exact (oauth_provider, oauth_id)
            foreach ($users as $i => $u) {
                if (($u['oauth_provider'] ?? '') === $prov && (string) ($u['oauth_id'] ?? '') === $pid) {
                    $foundIdx = $i;
                    break;
                }
            }
            // 2. Link existing account only if email is verified by provider
            if ($foundIdx === -1 && $mail !== '' && $emailVerified) {
                foreach ($users as $i => $u) {
                    if (strtolower((string) ($u['email'] ?? '')) === $mail) {
                        $foundIdx = $i;
                        $users[$i]['oauth_provider'] = $prov;
                        $users[$i]['oauth_id'] = $pid;
                        break;
                    }
                }
            }
            if ($foundIdx !== -1) {
                if (($users[$foundIdx]['account_status'] ?? 'active') === 'suspended') {
                    throw new RuntimeException('This account is suspended. Contact Customer Service.');
                }
                $users[$foundIdx]['last_login_at'] = now_iso();
                $users[$foundIdx]['last_login_ip'] = client_ip();
                $users[$foundIdx]['updated_at'] = now_iso();
                $store->write('users', $users);
                return UserService::sanitizePublic($users[$foundIdx]);
            }

            $settings = SettingsService::all();
            if (empty($settings['registration_enabled'])) {
                throw new RuntimeException('New registrations are currently disabled.');
            }
            $isNew = true;
            $newId = $store->nextId($users);
            $base = preg_replace('/[^a-z0-9_]/', '', strtolower(explode('@', $mail !== '' ? $mail : $prov)[0])) ?? 'member';
            if (strlen($base) < 3) {
                $base = 'member';
            }
            $uname = substr($base, 0, 16) . '_' . $newId;
            $cleanName = substr(trim($displayName) !== '' ? trim($displayName) : $uname, 0, 60);

            $entry = [
                'id' => $newId,
                'account_id' => make_account_id($newId),
                'username' => $uname,
                'email' => $mail,
                'phone' => '',
                'country_code' => '+880',
                'password_hash' => hash_password_secure(bin2hex(random_bytes(24))),
                'withdraw_password_hash' => '',
                'display_name' => $cleanName,
                'invite_code' => make_invite_code($newId),
                'referred_by_user_id' => null,
                'referred_by_code' => '',
                'oauth_provider' => $prov,
                'oauth_id' => $pid,
                'vip_level' => 0,
                'account_status' => 'active',
                'withdraw_blocked' => false,
                'phone_verified' => false,
                'last_login_at' => now_iso(),
                'last_login_ip' => client_ip(),
                'created_at' => now_iso(),
                'updated_at' => now_iso(),
            ];
            $users[] = $entry;
            $store->write('users', $users);
            WalletService::ensureWallet($store, $newId);
            return UserService::sanitizePublic($entry);
        });

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['qqkk_user_id'] = (int) $user['id'];
        try {
            AuditService::log(
                'user',
                (int) $user['id'],
                (string) ($user['account_id'] ?? $user['username']),
                $isNew ? 'user_oauth_register' : 'user_oauth_login',
                'user',
                (string) $user['id'],
                ['provider' => $prov]
            );
        } catch (Throwable $auditErr) {
            error_log('[QQKK Auth] Post-OAuth audit log failed: ' . $auditErr->getMessage());
        }
        return $user;
    }

    public static function logoutUser(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function changeLoginPassword(int $userId, string $currentPassword, string $newPassword): void
    {
        if (!preg_match('/^[A-Za-z0-9]{6,16}$/', $newPassword)) {
            throw new InvalidArgumentException('New password must be 6-16 letters or numbers only.');
        }
        $rl = rate_limit_check('pwd_change', (string) $userId, RATE_LIMIT_LOGIN_MAX, RATE_LIMIT_LOGIN_WINDOW);
        if (!$rl['allowed']) {
            throw new RuntimeException('Too many password verification attempts. Try again in ' . $rl['retry_after'] . ' seconds.');
        }
        DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $currentPassword, $newPassword): void {
            $users = $store->read('users');
            foreach ($users as $i => $u) {
                if ((int) ($u['id'] ?? 0) === $userId) {
                    if (!verify_password_secure($currentPassword, (string) ($u['password_hash'] ?? ''))) {
                        rate_limit_hit('pwd_change', (string) $userId, RATE_LIMIT_LOGIN_WINDOW);
                        throw new RuntimeException('Current login password is incorrect.');
                    }
                    $users[$i]['password_hash'] = hash_password_secure($newPassword);
                    $users[$i]['updated_at'] = now_iso();
                    $store->write('users', $users);
                    return;
                }
            }
            throw new RuntimeException('User not found.');
        });
        rate_limit_clear('pwd_change', (string) $userId);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        AuditService::log('user', $userId, make_account_id($userId), 'password_change', 'user', (string) $userId);
    }

    public static function setWithdrawalPassword(int $userId, string $newPassword, string $currentWithdrawPwd = ''): void
    {
        if (!preg_match('/^[A-Za-z0-9]{6,16}$/', $newPassword)) {
            throw new InvalidArgumentException('Withdrawal password must be 6-16 letters or numbers only.');
        }
        $rl = rate_limit_check('wd_pwd_change', (string) $userId, RATE_LIMIT_LOGIN_MAX, RATE_LIMIT_LOGIN_WINDOW);
        if (!$rl['allowed']) {
            throw new RuntimeException('Too many password verification attempts. Try again in ' . $rl['retry_after'] . ' seconds.');
        }
        DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $newPassword, $currentWithdrawPwd): void {
            $users = $store->read('users');
            foreach ($users as $i => $u) {
                if ((int) ($u['id'] ?? 0) === $userId) {
                    $existing = (string) ($u['withdraw_password_hash'] ?? '');
                    if ($existing !== '' && !verify_password_secure($currentWithdrawPwd, $existing)) {
                        rate_limit_hit('wd_pwd_change', (string) $userId, RATE_LIMIT_LOGIN_WINDOW);
                        throw new RuntimeException('Current withdrawal password is incorrect.');
                    }
                    $users[$i]['withdraw_password_hash'] = hash_password_secure($newPassword);
                    $users[$i]['updated_at'] = now_iso();
                    $store->write('users', $users);
                    return;
                }
            }
            throw new RuntimeException('User not found.');
        });
        rate_limit_clear('wd_pwd_change', (string) $userId);
        AuditService::log('user', $userId, make_account_id($userId), 'withdraw_password_set', 'user', (string) $userId);
    }

    public static function verifyWithdrawalPassword(int $userId, string $password): bool
    {
        $u = UserService::findById($userId);
        if (!$u || empty($u['withdraw_password_hash'])) {
            return false;
        }
        return verify_password_secure($password, (string) $u['withdraw_password_hash']);
    }

    // ===== COMPLETELY ISOLATED ADMIN AUTH =====
    public static function hasOwnerAdmin(): bool
    {
        foreach (DataService::read('admins') as $a) {
            if (($a['role'] ?? '') === 'owner' && !empty($a['is_active'])) {
                return true;
            }
        }
        return false;
    }

    public static function setupFirstOwner(string $username, string $email, string $displayName, string $password): array
    {
        if (self::hasOwnerAdmin()) {
            throw new RuntimeException('Owner setup is already completed and permanently disabled.');
        }
        $uname = strtolower(trim($username));
        $mail = strtolower(trim($email));
        if (!preg_match('/^[a-z0-9_]{4,32}$/', $uname)) {
            throw new InvalidArgumentException('Admin username must be 4-32 lowercase letters, numbers, or underscores.');
        }
        if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Valid owner email is required.');
        }
        $minPw = self::minAdminPasswordLength();
        if (strlen($password) < $minPw) {
            throw new InvalidArgumentException('Owner password must be at least ' . $minPw . ' characters long.');
        }
        $owner = DataService::store()->transaction(static function (StorageInterface $store) use ($uname, $mail, $displayName, $password): array {
            $admins = $store->read('admins');
            foreach ($admins as $a) {
                if (($a['role'] ?? '') === 'owner') {
                    throw new RuntimeException('Owner account already exists.');
                }
            }
            $entry = [
                'id' => $store->nextId($admins),
                'username' => $uname,
                'email' => $mail,
                'display_name' => substr(trim($displayName) ?: 'Owner', 0, 80),
                'password_hash' => hash_password_secure($password),
                'role' => 'owner',
                'permissions' => ['*'],
                'is_active' => true,
                'last_login_at' => now_iso(),
                'last_login_ip' => client_ip(),
                'created_at' => now_iso(),
                'updated_at' => now_iso(),
            ];
            $admins[] = $entry;
            $store->write('admins', $admins);
            unset($entry['password_hash']);
            return $entry;
        });
        AuditService::log('system', (int) $owner['id'], $owner['email'], 'owner_bootstrap_setup', 'admin', (string) $owner['id']);
        return $owner;
    }

    public static function currentAdmin(): ?array
    {
        if (QQKK_SESSION_MODE !== 'admin') {
            return null;
        }
        $aid = $_SESSION['qqkk_admin_id'] ?? null;
        if (!is_int($aid) || $aid <= 0) {
            return null;
        }
        foreach (DataService::read('admins') as $a) {
            if ((int) ($a['id'] ?? 0) === $aid && !empty($a['is_active'])) {
                unset($a['password_hash']);
                if (!isset($a['permissions']) || !is_array($a['permissions'])) {
                    $a['permissions'] = (($a['role'] ?? '') === 'owner') ? ['*'] : ['dashboard', 'deposits', 'withdrawals', 'support'];
                }
                return $a;
            }
        }
        unset($_SESSION['qqkk_admin_id']);
        return null;
    }

    public static function loginAdmin(string $identifier, string $password): array
    {
        $id = strtolower(trim($identifier));
        if ($id === '' || $password === '') {
            throw new InvalidArgumentException('Enter admin username/email and password.');
        }
        $rl = rate_limit_check('admin_login', $id, RATE_LIMIT_ADMIN_MAX, RATE_LIMIT_ADMIN_WINDOW);
        if (!$rl['allowed']) {
            throw new RuntimeException('Too many failed admin login attempts. Locked for ' . $rl['retry_after'] . ' seconds.');
        }
        $found = null;
        foreach (DataService::read('admins') as $a) {
            if (strtolower((string) ($a['username'] ?? '')) === $id || strtolower((string) ($a['email'] ?? '')) === $id) {
                $found = $a;
                break;
            }
        }
        if (!$found || empty($found['is_active']) || !verify_password_secure($password, (string) ($found['password_hash'] ?? ''))) {
            rate_limit_hit('admin_login', $id, RATE_LIMIT_ADMIN_WINDOW);
            AuditService::log('system', null, $id, 'admin_login_failed', 'admin', $id);
            throw new RuntimeException('Invalid admin credentials.');
        }
        rate_limit_clear('admin_login', $id);
        DataService::store()->transaction(static function (StorageInterface $store) use ($found): void {
            $admins = $store->read('admins');
            foreach ($admins as $i => $a) {
                if ((int) ($a['id'] ?? 0) === (int) $found['id']) {
                    $admins[$i]['last_login_at'] = now_iso();
                    $admins[$i]['last_login_ip'] = client_ip();
                    break;
                }
            }
            $store->write('admins', $admins);
        });
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['qqkk_admin_id'] = (int) $found['id'];
        $_SESSION['qqkk_admin_role'] = (string) ($found['role'] ?? 'admin');
        try {
            AuditService::log('admin', (int) $found['id'], (string) $found['email'], 'admin_login', 'admin', (string) $found['id']);
        } catch (Throwable $auditErr) {
            error_log('[QQKK Auth] Post-admin-login audit log failed: ' . $auditErr->getMessage());
        }
        unset($found['password_hash']);
        return $found;
    }

    public static function logoutAdmin(): void
    {
        $adm = self::currentAdmin();
        if ($adm) {
            AuditService::log('admin', (int) $adm['id'], (string) $adm['email'], 'admin_logout', 'admin', (string) $adm['id']);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
