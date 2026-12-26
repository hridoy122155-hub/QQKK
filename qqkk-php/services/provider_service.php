<?php
declare(strict_types=1);

/**
 * Authorized Provider Demo API Adapter Service
 *
 * SECURITY & HONESTY RULES:
 * - Never stores plaintext API secrets/keys in JSON or client responses.
 * - Stores ONLY non-secret endpoint metadata & server environment variable NAMES (e.g. JILI_API_KEY).
 * - Never reports a provider as "connected" unless an HTTPS endpoint AND the referenced server ENV variable
 *   are actually present on the server runtime.
 * - Zero fake API connections, zero fake credentials.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class ProviderService
{
    public static function listConfigs(): array
    {
        $providers = GameService::listProviders();
        $saved = DataService::read('provider_connections');
        $byCode = [];
        foreach ($saved as $row) {
            $code = strtoupper((string) ($row['provider_code'] ?? ''));
            if ($code !== '') {
                $byCode[$code] = $row;
            }
        }

        $out = [];
        foreach ($providers as $p) {
            $code = strtoupper((string) ($p['code'] ?? ''));
            $cfg = $byCode[$code] ?? [];
            $apiBaseUrl = trim((string) ($cfg['api_base_url'] ?? ''));
            $demoLaunchPath = trim((string) ($cfg['demo_launch_path'] ?? ''));
            $envKeyName = strtoupper(preg_replace('/[^A-Z0-9_]/', '', (string) ($cfg['env_secret_name'] ?? '')) ?? '');
            $sandboxOnly = !array_key_exists('sandbox_mode', $cfg) || !empty($cfg['sandbox_mode']);
            $adapterEnabled = !empty($cfg['adapter_enabled']);

            $hasHttpsUrl = ($apiBaseUrl !== '' && preg_match('#^https://[^\s]+$#i', $apiBaseUrl) === 1);
            $hasEnvSecret = ($envKeyName !== '' && getenv($envKeyName) !== false && trim((string) getenv($envKeyName)) !== '');

            if (empty($p['is_active'])) {
                $status = 'disabled';
                $statusLabel = 'Disabled by Admin';
            } elseif ($adapterEnabled && $hasHttpsUrl && $hasEnvSecret) {
                $status = 'configured_unverified';
                $statusLabel = 'Configured (Needs Live Handshake Test)';
            } elseif ($hasHttpsUrl || $envKeyName !== '') {
                $status = 'incomplete';
                $statusLabel = 'Not Connected (Missing URL/ENV Secret)';
            } else {
                $status = 'not_connected';
                $statusLabel = 'Not Connected — Using Original Demo';
            }

            $out[] = [
                'id' => (int) ($p['id'] ?? 0),
                'code' => $code,
                'name' => (string) ($p['name'] ?? $code),
                'is_active' => !empty($p['is_active']),
                'api_base_url' => $apiBaseUrl,
                'demo_launch_path' => $demoLaunchPath,
                'env_secret_name' => $envKeyName,
                'env_secret_present' => $hasEnvSecret,
                'sandbox_mode' => $sandboxOnly,
                'adapter_enabled' => $adapterEnabled,
                'connection_status' => $status,
                'connection_label' => $statusLabel,
                'updated_at' => (string) ($cfg['updated_at'] ?? $p['updated_at'] ?? ''),
            ];
        }
        return $out;
    }

    public static function saveConfig(array $data, int $adminId, string $adminLabel): array
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) ($data['provider_code'] ?? ''))) ?? '');
        if ($code === '') {
            throw new InvalidArgumentException('Provider code is required.');
        }

        $apiBaseUrl = trim((string) ($data['api_base_url'] ?? ''));
        if ($apiBaseUrl !== '') {
            if (preg_match('#^https://[^\s]+$#i', $apiBaseUrl) !== 1) {
                throw new InvalidArgumentException('Provider API Base URL must use https://.');
            }
            $host = strtolower((string) (parse_url($apiBaseUrl, PHP_URL_HOST) ?? ''));
            if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1', '169.254.169.254'], true)) {
                throw new InvalidArgumentException('Loopback or link-local provider endpoints are not allowed.');
            }
        }

        $demoPath = substr(trim((string) ($data['demo_launch_path'] ?? '')), 0, 200);
        if ($demoPath !== '' && !str_starts_with($demoPath, '/')) {
            $demoPath = '/' . $demoPath;
        }
        $envName = strtoupper(preg_replace('/[^A-Z0-9_]/', '', (string) ($data['env_secret_name'] ?? '')) ?? '');
        $sandbox = !empty($data['sandbox_mode']);
        $adapterEnabled = !empty($data['adapter_enabled']);

        $saved = DataService::store()->transaction(static function (StorageInterface $store) use ($code, $apiBaseUrl, $demoPath, $envName, $sandbox, $adapterEnabled): array {
            $rows = $store->read('provider_connections');
            $entry = [
                'provider_code' => $code,
                'api_base_url' => substr($apiBaseUrl, 0, 300),
                'demo_launch_path' => $demoPath,
                'env_secret_name' => substr($envName, 0, 64),
                'sandbox_mode' => $sandbox,
                'adapter_enabled' => $adapterEnabled,
                'updated_at' => now_iso(),
            ];
            $found = false;
            foreach ($rows as $i => $r) {
                if (strtoupper((string) ($r['provider_code'] ?? '')) === $code) {
                    $entry['id'] = (int) ($r['id'] ?? ($i + 1));
                    $rows[$i] = $entry;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $entry['id'] = $store->nextId($rows);
                $rows[] = $entry;
            }
            $store->write('provider_connections', $rows);
            return $entry;
        });

        AuditService::log('admin', $adminId, $adminLabel, 'provider_config_save', 'provider_connection', $code, [
            'has_url' => $apiBaseUrl !== '',
            'env_secret_name' => $envName,
            'sandbox_mode' => $sandbox,
            'adapter_enabled' => $adapterEnabled,
        ]);

        return $saved;
    }

    /**
     * Public-safe summary (never exposes env var names or internal adapter URLs).
     */
    public static function publicStatusList(): array
    {
        return array_map(static fn(array $c): array => [
            'code' => $c['code'],
            'name' => $c['name'],
            'is_active' => $c['is_active'],
            'api_status' => $c['connection_status'],
            'status_label' => $c['connection_label'],
            'demo_fallback' => 'original_demo',
        ], self::listConfigs());
    }

    /**
     * Server-side contract for authorized official demo launch URLs.
     * Always returns null unless genuinely configured with HTTPS base URL + live server ENV secret.
     */
    public static function buildAuthorizedDemoLaunchUrl(array $game): ?string
    {
        $rawDirect = trim((string) ($game['demo_launch_url'] ?? ''));
        if (($game['demo_mode'] ?? '') === 'official_url' && $rawDirect !== '' && preg_match('#^https://[^\s]+$#i', $rawDirect) === 1) {
            return $rawDirect;
        }
        $code = strtoupper((string) ($game['provider_code'] ?? ''));
        foreach (self::listConfigs() as $cfg) {
            if ($cfg['code'] === $code && $cfg['connection_status'] === 'configured_unverified') {
                // Deliberately requires provider-specific signed handshake adapter before returning a live launch URL.
                return null;
            }
        }
        return null;
    }
}
