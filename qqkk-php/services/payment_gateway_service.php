<?php
declare(strict_types=1);

/**
 * Payment Gateway Adapter & Printable Receipt Service
 *
 * SECURITY & HONESTY RULES:
 * - Supports authorized merchant API adapter metadata for BKASH, NAGAD, and ROCKET.
 * - NEVER stores plaintext API keys, app secrets, merchant passwords, or private keys.
 *   Only server ENV variable NAMES are persisted (e.g. BKASH_APP_SECRET).
 * - NEVER fabricates automated gateway approvals or fake transaction verifications.
 * - When authorized credentials are absent, status is honestly `not_connected` and
 *   deposits require Manual Admin TrxID verification.
 * - Real payment balances are strictly separated from Virtual Demo PTS gaming balances.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class PaymentGatewayService
{
    public const SUPPORTED_CODES = ['BKASH', 'NAGAD', 'ROCKET'];

    public const COMPLIANCE_NOTICE = 'Real-money betting, gambling-funded deposits, and gambling cashouts are disabled. All 38 games operate exclusively with non-cashable Virtual Points (Free Play), which cannot be converted to cash or withdrawn.';

    private static function defaults(): array
    {
        return [
            'BKASH' => [
                'provider_code' => 'BKASH',
                'display_name' => 'bKash Tokenized Checkout API',
                'api_base_url' => '',
                'merchant_id' => '',
                'env_key_name' => 'BKASH_APP_KEY',
                'env_secret_name' => 'BKASH_APP_SECRET',
                'env_user_name' => 'BKASH_USERNAME',
                'sandbox_mode' => true,
                'adapter_enabled' => false,
                'updated_at' => null,
            ],
            'NAGAD' => [
                'provider_code' => 'NAGAD',
                'display_name' => 'Nagad Merchant PGW API',
                'api_base_url' => '',
                'merchant_id' => '',
                'env_key_name' => 'NAGAD_MERCHANT_ID',
                'env_secret_name' => 'NAGAD_PRIVATE_KEY',
                'env_user_name' => 'NAGAD_PG_PUBLIC_KEY',
                'sandbox_mode' => true,
                'adapter_enabled' => false,
                'updated_at' => null,
            ],
            'ROCKET' => [
                'provider_code' => 'ROCKET',
                'display_name' => 'Rocket (DBBL) Merchant API',
                'api_base_url' => '',
                'merchant_id' => '',
                'env_key_name' => 'ROCKET_MERCHANT_ID',
                'env_secret_name' => 'ROCKET_API_SECRET',
                'env_user_name' => 'ROCKET_API_USER',
                'sandbox_mode' => true,
                'adapter_enabled' => false,
                'updated_at' => null,
            ],
        ];
    }

    public static function validateHttpsEndpoint(string $url): string
    {
        $u = trim($url);
        if ($u === '') {
            return '';
        }
        if (strlen($u) > 300 || !filter_var($u, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('API Base URL must be a valid HTTPS URL.');
        }
        $parts = parse_url($u);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($scheme !== 'https' || $host === '') {
            throw new InvalidArgumentException('Merchant API Base URL must use https://.');
        }
        $blocked = ['localhost', '127.0.0.1', '0.0.0.0', '::1', '169.254.169.254'];
        if (in_array($host, $blocked, true) || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('Loopback, link-local, or internal hosts are not allowed.');
        }
        if (filter_var($host, FILTER_VALIDATE_IP) && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new InvalidArgumentException('Private or reserved IP addresses are not allowed.');
        }
        return rtrim($u, '/');
    }

    public static function validateEnvName(string $name): string
    {
        $n = strtoupper(trim($name));
        if ($n === '') {
            return '';
        }
        if (!preg_match('/^[A-Z][A-Z0-9_]{2,63}$/', $n)) {
            throw new InvalidArgumentException('ENV variable name must contain only uppercase letters, digits, and underscores.');
        }
        return $n;
    }

    public static function merchantConfigs(): array
    {
        $defaults = self::defaults();
        $savedRows = DataService::read('payment_merchant_configs');
        $byCode = [];
        foreach ($savedRows as $row) {
            $c = strtoupper((string) ($row['provider_code'] ?? ''));
            if ($c !== '') {
                $byCode[$c] = $row;
            }
        }

        $out = [];
        foreach (self::SUPPORTED_CODES as $code) {
            $base = $defaults[$code];
            $cfg = array_merge($base, $byCode[$code] ?? []);
            $envKey = (string) ($cfg['env_key_name'] ?? '');
            $envSecret = (string) ($cfg['env_secret_name'] ?? '');
            $envKeySet = $envKey !== '' && env($envKey, '') !== '';
            $envSecretSet = $envSecret !== '' && env($envSecret, '') !== '';
            $hasUrl = trim((string) ($cfg['api_base_url'] ?? '')) !== '';
            $hasMerchant = trim((string) ($cfg['merchant_id'] ?? '')) !== '';
            $enabled = !empty($cfg['adapter_enabled']);

            // Honest status determination — never claims `connected` without real live handshake
            if (!$enabled || !$hasUrl || !$hasMerchant) {
                $status = 'not_connected';
                $statusLabel = 'Not Connected (Manual TrxID Verification)';
            } elseif (!$envKeySet || !$envSecretSet) {
                $status = 'not_connected';
                $statusLabel = 'ENV Credentials Missing (Manual Review)';
            } else {
                $status = 'configured_unverified';
                $statusLabel = 'Configured — Unverified (Manual Fallback Active)';
            }

            $out[$code] = [
                'provider_code' => $code,
                'display_name' => (string) $base['display_name'],
                'api_base_url' => (string) ($cfg['api_base_url'] ?? ''),
                'merchant_id' => (string) ($cfg['merchant_id'] ?? ''),
                'env_key_name' => $envKey,
                'env_secret_name' => $envSecret,
                'env_user_name' => (string) ($cfg['env_user_name'] ?? ''),
                'env_key_present' => $envKeySet,
                'env_secret_present' => $envSecretSet,
                'sandbox_mode' => !empty($cfg['sandbox_mode']),
                'adapter_enabled' => $enabled,
                'status' => $status,
                'status_label' => $statusLabel,
                'updated_at' => $cfg['updated_at'] ?? null,
            ];
        }
        return $out;
    }

    public static function saveMerchantConfig(array $input, int $adminId, string $adminLabel): array
    {
        $code = strtoupper(trim((string) ($input['provider_code'] ?? '')));
        if (!in_array($code, self::SUPPORTED_CODES, true)) {
            throw new InvalidArgumentException('Unsupported payment provider code.');
        }

        $apiUrl = self::validateHttpsEndpoint((string) ($input['api_base_url'] ?? ''));
        $merchantId = substr(preg_replace('/[^A-Za-z0-9._-]/', '', trim((string) ($input['merchant_id'] ?? ''))) ?? '', 0, 80);
        $envKeyName = self::validateEnvName((string) ($input['env_key_name'] ?? ''));
        $envSecretName = self::validateEnvName((string) ($input['env_secret_name'] ?? ''));
        $envUserName = self::validateEnvName((string) ($input['env_user_name'] ?? ''));
        $sandbox = !empty($input['sandbox_mode']);
        $enabled = !empty($input['adapter_enabled']);

        $saved = DataService::store()->transaction(static function (StorageInterface $store) use (
            $code, $apiUrl, $merchantId, $envKeyName, $envSecretName, $envUserName, $sandbox, $enabled
        ): array {
            $rows = $store->read('payment_merchant_configs');
            $entry = [
                'provider_code' => $code,
                'api_base_url' => $apiUrl,
                'merchant_id' => $merchantId,
                'env_key_name' => $envKeyName,
                'env_secret_name' => $envSecretName,
                'env_user_name' => $envUserName,
                'sandbox_mode' => $sandbox,
                'adapter_enabled' => $enabled,
                'updated_at' => now_iso(),
            ];
            $found = false;
            foreach ($rows as $i => $r) {
                if (strtoupper((string) ($r['provider_code'] ?? '')) === $code) {
                    $rows[$i] = $entry;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $rows[] = $entry;
            }
            $store->write('payment_merchant_configs', $rows);
            return $entry;
        });

        AuditService::log('admin', $adminId, $adminLabel, 'payment_merchant_config_save', 'payment_merchant', $code, [
            'api_base_url' => $apiUrl,
            'merchant_id' => $merchantId,
            'env_key_name' => $envKeyName,
            'env_secret_name' => $envSecretName,
            'sandbox_mode' => $sandbox,
            'adapter_enabled' => $enabled,
        ]);

        return $saved;
    }

    /**
     * Honest gateway verification stub.
     * NEVER approves or fabricates a payment transaction without an actual licensed SDK handshake.
     */
    public static function verifyTrxViaGateway(string $code, string $trxId, float $amount): array
    {
        $c = strtoupper(trim($code));
        $configs = self::merchantConfigs();
        if (!isset($configs[$c])) {
            return [
                'ok' => false,
                'verified' => false,
                'status' => 'unsupported',
                'trx_id' => $trxId,
                'amount' => money($amount),
                'message' => 'Payment method is not supported.',
            ];
        }
        $cfg = $configs[$c];
        if ($cfg['status'] !== 'configured_unverified') {
            return [
                'ok' => false,
                'verified' => false,
                'status' => 'not_connected',
                'trx_id' => $trxId,
                'amount' => money($amount),
                'message' => $cfg['display_name'] . ' is not connected. Manual Admin verification is required.',
            ];
        }
        return [
            'ok' => false,
            'verified' => false,
            'status' => 'configured_unverified',
            'trx_id' => $trxId,
            'amount' => money($amount),
            'message' => 'ENV metadata is present, but live gateway SDK verification is not enabled on this build. Use Manual Admin review.',
        ];
    }

    public static function findDepositByRef(string $ref): ?array
    {
        $clean = strtoupper(trim($ref));
        if ($clean === '') {
            return null;
        }
        foreach (DataService::read('deposits') as $d) {
            if (strtoupper((string) ($d['deposit_ref'] ?? '')) === $clean) {
                return $d;
            }
        }
        return null;
    }

    public static function findWithdrawalByRef(string $ref): ?array
    {
        $clean = strtoupper(trim($ref));
        if ($clean === '') {
            return null;
        }
        foreach (DataService::read('withdrawals') as $w) {
            if (strtoupper((string) ($w['withdrawal_ref'] ?? '')) === $clean) {
                return $w;
            }
        }
        return null;
    }

    public static function generateReceiptNo(string $type, array $record): string
    {
        $prefix = $type === 'withdrawal' ? 'RCP-WD' : 'RCP-DEP';
        $ref = strtoupper((string) ($record[$type === 'withdrawal' ? 'withdrawal_ref' : 'deposit_ref'] ?? ''));
        $id = (int) ($record['id'] ?? 0);
        $hash = strtoupper(substr(hash('sha256', $prefix . '|' . $ref . '|' . $id), 0, 8));
        return $prefix . '-' . $hash;
    }

    /**
     * Build a normalized printable receipt payload.
     * Pass $restrictToUserId for user-panel calls to strictly enforce ownership.
     */
    public static function buildReceipt(string $type, string $ref, ?int $restrictToUserId = null): ?array
    {
        $t = strtolower(trim($type));
        if (!in_array($t, ['deposit', 'withdrawal'], true)) {
            return null;
        }
        $rec = $t === 'deposit' ? self::findDepositByRef($ref) : self::findWithdrawalByRef($ref);
        if (!$rec) {
            return null;
        }
        $ownerId = (int) ($rec['user_id'] ?? 0);
        if ($restrictToUserId !== null && $ownerId !== $restrictToUserId) {
            return null;
        }

        $methodCode = strtoupper((string) ($rec['method_code'] ?? ''));
        $method = SettingsService::getPaymentMethod($methodCode);
        $logoUrl = trim((string) ($method['logo_url'] ?? ''));
        if ($logoUrl === '' || !is_safe_url($logoUrl)) {
            $logoUrl = SettingsService::defaultPaymentLogo($methodCode);
        }
        $brandColor = (string) ($method['brand_color'] ?? SettingsService::defaultPaymentBrandColor($methodCode));

        $refKey = $t === 'deposit' ? 'deposit_ref' : 'withdrawal_ref';
        $gatewayMode = (string) ($rec['gateway_mode'] ?? 'manual');
        $gatewayLabel = $gatewayMode === 'manual'
            ? 'Manual Admin Verification (Merchant API Not Connected)'
            : 'Gateway Mode: ' . ucfirst($gatewayMode);

        return [
            'receipt_no' => self::generateReceiptNo($t, $rec),
            'type' => $t,
            'type_label' => $t === 'deposit' ? 'Payment / Deposit Receipt' : 'Withdrawal Receipt',
            'reference_id' => (string) ($rec[$refKey] ?? ''),
            'user_id' => $ownerId,
            'account_id' => (string) ($rec['account_id'] ?? make_account_id($ownerId)),
            'method_code' => $methodCode,
            'method_name' => (string) ($method['name'] ?? $methodCode),
            'method_logo' => $logoUrl,
            'brand_color' => $brandColor,
            'trx_id' => (string) ($rec['trx_id'] ?? ''),
            'sender_number' => (string) ($rec['sender_number'] ?? ''),
            'receiving_number' => (string) ($rec['receiving_number'] ?? ''),
            'destination_number' => (string) ($rec['destination_number'] ?? ''),
            'amount' => money($rec['amount'] ?? 0),
            'bonus_amount' => money($rec['bonus_amount'] ?? 0),
            'currency' => 'BDT',
            'status' => strtolower((string) ($rec['status'] ?? 'pending')),
            'verification_mode' => $gatewayLabel,
            'admin_note' => (string) ($rec['admin_note'] ?? ''),
            'created_at' => (string) ($rec['created_at'] ?? ''),
            'reviewed_at' => (string) ($rec['reviewed_at'] ?? ''),
            'site_name' => (string) (SettingsService::all()['site_name'] ?? 'qqkk0.sbs'),
            'compliance_notice' => self::COMPLIANCE_NOTICE,
        ];
    }

    public static function reconciliationStats(): array
    {
        $deps = DataService::read('deposits');
        $wds = DataService::read('withdrawals');
        $seenTrx = [];
        $dupTrx = 0;

        $depPending = 0;
        $depApproved = 0;
        $depRejected = 0;
        $depPendingAmt = 0.0;
        $depApprovedAmt = 0.0;

        foreach ($deps as $d) {
            $trx = strtoupper(trim((string) ($d['trx_id'] ?? '')));
            if ($trx !== '') {
                if (isset($seenTrx[$trx])) {
                    $dupTrx++;
                }
                $seenTrx[$trx] = true;
            }
            $st = strtolower((string) ($d['status'] ?? ''));
            $amt = money($d['amount'] ?? 0);
            if ($st === 'pending') {
                $depPending++;
                $depPendingAmt += $amt;
            } elseif ($st === 'approved') {
                $depApproved++;
                $depApprovedAmt += $amt;
            } elseif ($st === 'rejected') {
                $depRejected++;
            }
        }

        $wdPending = 0;
        $wdApprovedAmt = 0.0;
        foreach ($wds as $w) {
            $st = strtolower((string) ($w['status'] ?? ''));
            if ($st === 'pending') {
                $wdPending++;
            } elseif ($st === 'approved') {
                $wdApprovedAmt += money($w['amount'] ?? 0);
            }
        }

        $configs = self::merchantConfigs();
        $connectedCount = 0;
        foreach ($configs as $c) {
            if ($c['status'] === 'configured_unverified') {
                $connectedCount++;
            }
        }

        return [
            'dep_total' => count($deps),
            'dep_pending' => $depPending,
            'dep_approved' => $depApproved,
            'dep_rejected' => $depRejected,
            'dep_pending_amount' => money($depPendingAmt),
            'dep_approved_amount' => money($depApprovedAmt),
            'duplicate_trx_detected' => $dupTrx,
            'wd_pending' => $wdPending,
            'wd_approved_amount' => money($wdApprovedAmt),
            'gateway_configured_count' => $connectedCount,
            'gateway_total_count' => count($configs),
            'gateway_mode_label' => $connectedCount > 0 ? 'Partial ENV — Manual Fallback' : 'Not Connected — Manual Verification',
        ];
    }
}
