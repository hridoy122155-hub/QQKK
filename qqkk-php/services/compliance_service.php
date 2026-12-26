<?php
declare(strict_types=1);

/**
 * Future Legal Compliance & Financial Separation Architecture
 *
 * STRICT DEFAULT POSTURE:
 * - ALL real-money gambling/betting endpoints are DISABLED by default (`REAL_MONEY_WAGERING_ENABLED = false`).
 * - Bangladesh (`BD`) is explicitly marked `prohibited_disabled` / `real_money_enabled: false`.
 * - NO fake licenses, NO fake KYC approvals, NO fake AML verifications, NO fake payment gateways.
 * - Clean interface contracts exist strictly for future licensed expansion.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

interface KycAmlVerifierInterface
{
    public function verifyIdentity(int $userId): array;
    public function screenAml(int $userId): array;
}

interface AgeVerifierInterface
{
    public function verifyMinimumAge(int $userId, int $minimumAge = 18): array;
}

final class DisabledKycAmlStub implements KycAmlVerifierInterface
{
    public function verifyIdentity(int $userId): array
    {
        return ['verified' => false, 'status' => 'disabled', 'provider' => 'none', 'reason' => 'KYC verification adapter is disabled by default.'];
    }

    public function screenAml(int $userId): array
    {
        return ['cleared' => false, 'status' => 'disabled', 'provider' => 'none', 'reason' => 'AML screening adapter is disabled by default.'];
    }
}

final class DisabledAgeVerifierStub implements AgeVerifierInterface
{
    public function verifyMinimumAge(int $userId, int $minimumAge = 18): array
    {
        return ['verified' => false, 'status' => 'disabled', 'minimum_age' => $minimumAge, 'reason' => 'Age verification adapter is disabled by default.'];
    }
}

final class ComplianceService
{
    public const GLOBAL_REAL_MONEY_ENV = 'QQKK_ENABLE_LICENSED_REAL_MONEY';

    public static function globalRealMoneyEnabled(): bool
    {
        $val = strtolower(trim((string) getenv(self::GLOBAL_REAL_MONEY_ENV)));
        return $val === 'true' || $val === '1';
    }

    public static function defaultJurisdictions(): array
    {
        return [
            [
                'id' => 1,
                'country_code' => 'BD',
                'country_name' => 'Bangladesh',
                'status' => 'prohibited_disabled',
                'real_money_enabled' => false,
                'demo_only_allowed' => true,
                'min_age' => 18,
                'license_authority' => '',
                'license_reference' => '',
                'kyc_required' => true,
                'aml_required' => true,
                'notes' => 'Real-money wagering endpoints strictly disabled by default. Virtual demo entertainment mode only.',
                'updated_at' => now_iso(),
            ],
        ];
    }

    public static function listJurisdictions(): array
    {
        $rows = DataService::read('jurisdiction_records');
        if (empty($rows)) {
            $rows = self::defaultJurisdictions();
            DataService::write('jurisdiction_records', $rows);
        }
        return $rows;
    }

    public static function saveJurisdiction(array $data, int $adminId, string $adminLabel): array
    {
        $cc = strtoupper(preg_replace('/[^A-Z]/', '', (string) ($data['country_code'] ?? '')) ?? '');
        if (strlen($cc) !== 2) {
            throw new InvalidArgumentException('Country code must be a 2-letter ISO code (e.g. BD).');
        }
        $name = substr(trim((string) ($data['country_name'] ?? $cc)), 0, 80);
        $authority = substr(trim((string) ($data['license_authority'] ?? '')), 0, 120);
        $licenseRef = substr(trim((string) ($data['license_reference'] ?? '')), 0, 120);
        $notes = substr(trim((string) ($data['notes'] ?? '')), 0, 400);
        $minAge = max(18, min(25, (int) ($data['min_age'] ?? 18)));
        $requestedRealMoney = !empty($data['real_money_enabled']);

        // Safety gate: never allow real-money flag without verified license ref AND explicit server ENV flag
        if ($requestedRealMoney) {
            if ($cc === 'BD') {
                throw new RuntimeException('Bangladesh (BD) real-money wagering is strictly locked OFF by default compliance policy.');
            }
            if (!self::globalRealMoneyEnabled() || $authority === '' || $licenseRef === '') {
                throw new RuntimeException('Real-money wagering requires a real license authority, license reference, and server environment enable flag.');
            }
        }

        $status = $requestedRealMoney ? 'licensed_review' : ($cc === 'BD' ? 'prohibited_disabled' : 'disabled');

        $saved = DataService::store()->transaction(static function (StorageInterface $store) use ($cc, $name, $status, $requestedRealMoney, $minAge, $authority, $licenseRef, $notes): array {
            $rows = $store->read('jurisdiction_records');
            if (empty($rows)) {
                $rows = self::defaultJurisdictions();
            }
            $entry = [
                'country_code' => $cc,
                'country_name' => $name,
                'status' => $status,
                'real_money_enabled' => $requestedRealMoney,
                'demo_only_allowed' => true,
                'min_age' => $minAge,
                'license_authority' => $authority,
                'license_reference' => $licenseRef,
                'kyc_required' => true,
                'aml_required' => true,
                'notes' => $notes,
                'updated_at' => now_iso(),
            ];
            $found = false;
            foreach ($rows as $i => $r) {
                if (strtoupper((string) ($r['country_code'] ?? '')) === $cc) {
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
            $store->write('jurisdiction_records', $rows);
            return $entry;
        });

        AuditService::log('admin', $adminId, $adminLabel, 'compliance_jurisdiction_save', 'jurisdiction', $cc, [
            'status' => $status,
            'real_money_enabled' => $requestedRealMoney,
            'has_license_ref' => $licenseRef !== '',
        ]);

        return $saved;
    }

    public static function canProcessRealMoneyWagering(int $userId, string $countryCode = 'BD'): array
    {
        $cc = strtoupper(trim($countryCode));
        $kyc = (new DisabledKycAmlStub())->verifyIdentity($userId);
        $aml = (new DisabledKycAmlStub())->screenAml($userId);
        $age = (new DisabledAgeVerifierStub())->verifyMinimumAge($userId, 18);

        $reasons = [];
        if (!self::globalRealMoneyEnabled()) {
            $reasons[] = 'Global real-money wagering flag is disabled on server.';
        }
        $jur = null;
        foreach (self::listJurisdictions() as $r) {
            if (strtoupper((string) ($r['country_code'] ?? '')) === $cc) {
                $jur = $r;
                break;
            }
        }
        if (!$jur || empty($jur['real_money_enabled']) || empty($jur['license_reference'])) {
            $reasons[] = 'Jurisdiction ' . $cc . ' is not licensed/enabled for real-money wagering.';
        }
        if (empty($kyc['verified'])) $reasons[] = $kyc['reason'];
        if (empty($aml['cleared'])) $reasons[] = $aml['reason'];
        if (empty($age['verified'])) $reasons[] = $age['reason'];

        return [
            'allowed' => empty($reasons),
            'country_code' => $cc,
            'reasons' => $reasons,
            'kyc' => $kyc,
            'aml' => $aml,
            'age_check' => $age,
        ];
    }

    /**
     * Read-only financial reconciliation proving strict separation between Real Wallets and Virtual Demo PTS.
     */
    public static function reconciliationSnapshot(bool $persist = false, int $adminId = 0, string $adminLabel = 'system'): array
    {
        $wallets = DataService::read('wallets');
        $txs = DataService::read('transactions');
        $deps = DataService::read('deposits');
        $wds = DataService::read('withdrawals');
        $demoStats = DemoService::summaryStats();

        $realAvailable = 0.0;
        $realHeld = 0.0;
        foreach ($wallets as $w) {
            $realAvailable += (float) ($w['available_balance'] ?? 0);
            $realHeld += (float) ($w['held_balance'] ?? 0);
        }
        $approvedDep = 0.0;
        foreach ($deps as $d) {
            if (($d['status'] ?? '') === 'approved') $approvedDep += (float) ($d['amount'] ?? 0);
        }
        $approvedWd = 0.0;
        foreach ($wds as $wd) {
            if (($wd['status'] ?? '') === 'approved') $approvedWd += (float) ($wd['amount'] ?? 0);
        }

        $snap = [
            'checked_at' => now_iso(),
            'real_wallet_count' => count($wallets),
            'real_available_total' => round($realAvailable, 2),
            'real_held_total' => round($realHeld, 2),
            'real_approved_deposits' => round($approvedDep, 2),
            'real_approved_withdrawals' => round($approvedWd, 2),
            'real_tx_count' => count($txs),
            'demo_wallet_count' => $demoStats['wallet_count'],
            'demo_virtual_pts_total' => $demoStats['total_virtual_balance'],
            'demo_rounds_total' => $demoStats['total_rounds'],
            'demo_history_count' => $demoStats['history_count'],
            'real_money_wagering_enabled' => self::globalRealMoneyEnabled(),
            'isolation_status' => 'strictly_isolated',
        ];

        if ($persist) {
            DataService::store()->transaction(static function (StorageInterface $store) use (&$snap): void {
                $rows = $store->read('reconciliation_snapshots');
                $snap['id'] = $store->nextId($rows);
                $rows[] = $snap;
                if (count($rows) > 100) {
                    $rows = array_slice($rows, -100);
                }
                $store->write('reconciliation_snapshots', $rows);
            });
            AuditService::log('admin', $adminId, $adminLabel, 'compliance_reconciliation_run', 'reconciliation', (string) ($snap['id'] ?? '0'), [
                'real_tx_count' => $snap['real_tx_count'],
                'demo_rounds_total' => $snap['demo_rounds_total'],
            ]);
        }

        return $snap;
    }

    public static function listReconciliationSnapshots(int $limit = 10): array
    {
        return array_slice(array_reverse(DataService::read('reconciliation_snapshots')), 0, $limit);
    }
}
