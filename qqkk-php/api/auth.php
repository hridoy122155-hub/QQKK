<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$action = (string) ($_GET['action'] ?? '');

try {
    if ($action === 'me') {
        $u = AuthService::currentUser();
        json_response([
            'ok' => true,
            'authenticated' => $u !== null,
            'user' => $u,
            'wallet' => $u ? WalletService::getForUser((int) $u['id']) : null,
            'csrf_token' => csrf_token('user'),
        ]);
    }

    require_csrf_post('user', true);
    $body = read_json_input();

    if ($action === 'register') {
        $rawPhone = $body['phone'] ?? ($body['mobile'] ?? '');
        $phone = is_string($rawPhone) ? trim($rawPhone) : '';
        $username = isset($body['username']) && is_string($body['username']) ? $body['username'] : '';
        $email = isset($body['email']) && is_string($body['email']) ? $body['email'] : '';
        $password = isset($body['password']) && is_string($body['password']) ? $body['password'] : '';
        $confirm = array_key_exists('password_confirm', $body)
            ? (is_string($body['password_confirm']) ? $body['password_confirm'] : '')
            : $password;
        $ref = isset($body['referral_code']) && is_string($body['referral_code']) ? $body['referral_code'] : '';
        $normPhone = $phone !== '' ? AuthService::normalizeBdPhone($phone) : '';
        if ($phone !== '' && $normPhone === '') {
            throw new InvalidArgumentException('Please enter a valid Bangladesh mobile number (e.g. 017XXXXXXXX or 17XXXXXXXX).');
        }
        $cleanEmail = trim($email);
        if ($normPhone === '' && $cleanEmail === '') {
            throw new InvalidArgumentException('Please enter a mobile number or email address.');
        }
        if ($cleanEmail !== '' && !filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Please enter a valid email address.');
        }
        if ($username === '' && $normPhone === '' && $cleanEmail !== '') {
            $base = preg_replace('/[^a-z0-9_]/', '', strtolower(explode('@', $cleanEmail)[0])) ?? 'member';
            $username = (strlen($base) >= 4 ? substr($base, 0, 18) : 'member') . random_int(100, 9999);
        }
        if ($password !== $confirm) {
            throw new InvalidArgumentException('Passwords do not match.');
        }
        $user = AuthService::registerUser($username, $cleanEmail, $password, $normPhone, $ref);
        json_response([
            'ok' => true,
            'message' => 'Account created successfully.',
            'user' => $user,
            'wallet' => WalletService::getForUser((int) $user['id']),
            'csrf_token' => csrf_token('user'),
        ], 201);
    }

    if ($action === 'login') {
        $identifier = trim((string) ($body['identifier'] ?? ($body['phone'] ?? ($body['mobile'] ?? ''))));
        $password = (string) ($body['password'] ?? '');
        if ($identifier === '') {
            throw new InvalidArgumentException('Please enter your mobile number or email.');
        }
        if (!str_contains($identifier, '@') && preg_match('/^[+\d\s\-()]+$/', $identifier) === 1 && AuthService::normalizeBdPhone($identifier) === '') {
            throw new InvalidArgumentException('Please enter a valid Bangladesh mobile number (e.g. 017XXXXXXXX or 17XXXXXXXX).');
        }
        $user = AuthService::loginUser($identifier, $password);
        json_response([
            'ok' => true,
            'message' => 'Signed in successfully.',
            'user' => $user,
            'wallet' => WalletService::getForUser((int) $user['id']),
            'csrf_token' => csrf_token('user'),
        ]);
    }

    if ($action === 'change_password') {
        $u = require_user_api();
        AuthService::changeLoginPassword(
            (int) $u['id'],
            (string) ($body['current_password'] ?? ''),
            (string) ($body['new_password'] ?? '')
        );
        json_response(['ok' => true, 'message' => 'Login password updated successfully.']);
    }

    if ($action === 'set_withdraw_password') {
        $u = require_user_api();
        AuthService::setWithdrawalPassword(
            (int) $u['id'],
            (string) ($body['new_password'] ?? ''),
            (string) ($body['current_password'] ?? '')
        );
        json_response(['ok' => true, 'message' => 'Withdrawal password saved successfully.']);
    }

    if ($action === 'logout') {
        AuthService::logoutUser();
        json_response(['ok' => true, 'message' => 'Signed out.']);
    }

    json_response(['ok' => false, 'error' => 'Unknown auth action.'], 404);
} catch (InvalidArgumentException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (RuntimeException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    error_log('[QQKK Auth API] Unexpected error: ' . $e::class . ': ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Unexpected server error.'], 500);
}
