<?php
declare(strict_types=1);

/**
 * Jackpot Campaign & Reward Claim Service
 *
 * Provides strictly server-verified Jackpot configuration, eligibility checks,
 * duplicate-proof reward claims, and Admin approve/reject workflows.
 *
 * HONESTY NOTICE:
 * - No live Game Provider Jackpot API is connected by default.
 * - Prize Pool display value is strictly Admin-configured (blank shows "—").
 * - Approved Winners list contains ONLY real Admin-approved claims (empty if none).
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class JackpotService
{
    public const DEFAULT_LOGO = 'assets/images/jackpot/jackpot_logo.svg';

    public static function defaults(): array
    {
        return [
            'enabled' => true,
            'title' => 'JACKPOT',
            'campaign_id' => 'qqkk-jackpot-default',
            'logo_url' => self::DEFAULT_LOGO,
            'banner_url' => '',
            'description' => 'Eligible active members can submit a Jackpot reward claim when meeting the Admin-configured campaign requirements.',
            'rules' => "1. Eligibility is verified server-side from your approved deposit total, betting total, VIP level, and account status.\n2. Each member may claim once per active campaign.\n3. In Manual Review mode, rewards are credited only after Admin approval.\n4. Live Game Provider Jackpot Pool API is not connected; the displayed pool is Admin-configured.",
            'prize_pool_display' => '',
            'reward_amount' => 0.0,
            'min_deposit' => 0.0,
            'min_bet' => 0.0,
            'min_vip_level' => 0,
            'max_claims' => 0,
            'starts_at' => '',
            'ends_at' => '',
            'claim_mode' => 'manual_review', // disabled | manual_review | instant_eligible
            'provider_feed_status' => 'not_connected',
            'updated_at' => '',
        ];
    }

    public static function config(): array
    {
        $settings = SettingsService::all();
        $raw = is_array($settings['jackpot'] ?? null) ? $settings['jackpot'] : [];
        $cfg = array_replace(self::defaults(), $raw);

        $cfg['enabled'] = !empty($cfg['enabled']);
        $cfg['title'] = substr(trim((string) $cfg['title']) ?: 'JACKPOT', 0, 80);
        $cid = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) $cfg['campaign_id'])) ?? '';
        $cfg['campaign_id'] = substr($cid !== '' ? $cid : 'qqkk-jackpot-default', 0, 64);

        $logo = trim((string) $cfg['logo_url']);
        $cfg['logo_url'] = ($logo !== '' && is_safe_url($logo)) ? $logo : self::DEFAULT_LOGO;

        $banner = trim((string) $cfg['banner_url']);
        $cfg['banner_url'] = ($banner !== '' && is_safe_url($banner)) ? $banner : '';

        $cfg['prize_pool_display'] = substr(trim((string) $cfg['prize_pool_display']), 0, 48);
        $cfg['reward_amount'] = max(0.0, money($cfg['reward_amount'] ?? 0));
        $cfg['min_deposit'] = max(0.0, money($cfg['min_deposit'] ?? 0));
        $cfg['min_bet'] = max(0.0, money($cfg['min_bet'] ?? 0));
        $cfg['min_vip_level'] = max(0, min(20, (int) ($cfg['min_vip_level'] ?? 0)));
        $cfg['max_claims'] = max(0, (int) ($cfg['max_claims'] ?? 0));
        $cfg['starts_at'] = substr(trim((string) ($cfg['starts_at'] ?? '')), 0, 32);
        $cfg['ends_at'] = substr(trim((string) ($cfg['ends_at'] ?? '')), 0, 32);

        $mode = (string) ($cfg['claim_mode'] ?? 'manual_review');
        $cfg['claim_mode'] = in_array($mode, ['disabled', 'manual_review', 'instant_eligible'], true) ? $mode : 'manual_review';
        $cfg['provider_feed_status'] = 'not_connected';

        return $cfg;
    }

    public static function saveConfig(array $input, int $adminId, string $adminLabel): array
    {
        $current = self::config();
        $logoUrl = trim((string) ($input['logo_url'] ?? $current['logo_url']));
        if ($logoUrl === '') {
            $logoUrl = self::DEFAULT_LOGO;
        }
        if (!is_safe_url($logoUrl)) {
            throw new InvalidArgumentException('Logo URL must be a valid https:// URL or local assets/ path.');
        }

        $bannerUrl = trim((string) ($input['banner_url'] ?? $current['banner_url']));
        if ($bannerUrl !== '' && !is_safe_url($bannerUrl)) {
            throw new InvalidArgumentException('Banner URL must be a valid https:// URL or local assets/ path.');
        }

        $campaignId = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) ($input['campaign_id'] ?? $current['campaign_id']))) ?? '';
        if ($campaignId === '' || strlen($campaignId) > 64) {
            throw new InvalidArgumentException('Campaign ID must be 1-64 characters using letters, numbers, dashes, or underscores.');
        }

        $startsAt = trim((string) ($input['starts_at'] ?? ''));
        $endsAt = trim((string) ($input['ends_at'] ?? ''));
        if ($startsAt !== '' && strtotime($startsAt) === false) {
            throw new InvalidArgumentException('Invalid Start Date/Time format.');
        }
        if ($endsAt !== '' && strtotime($endsAt) === false) {
            throw new InvalidArgumentException('Invalid End Date/Time format.');
        }
        if ($startsAt !== '' && $endsAt !== '' && strtotime($endsAt) <= strtotime($startsAt)) {
            throw new InvalidArgumentException('End Date/Time must be after Start Date/Time.');
        }

        $mode = (string) ($input['claim_mode'] ?? 'manual_review');
        if (!in_array($mode, ['disabled', 'manual_review', 'instant_eligible'], true)) {
            $mode = 'manual_review';
        }

        $rewardAmount = money($input['reward_amount'] ?? 0);
        if ($rewardAmount < 0 || $rewardAmount > 1000000) {
            throw new InvalidArgumentException('Claimable Reward Amount must be between 0 and 1,000,000 BDT.');
        }

        $next = [
            'enabled' => !empty($input['enabled']),
            'title' => substr(trim((string) ($input['title'] ?? 'JACKPOT')) ?: 'JACKPOT', 0, 80),
            'campaign_id' => $campaignId,
            'logo_url' => $logoUrl,
            'banner_url' => $bannerUrl,
            'description' => substr(trim((string) ($input['description'] ?? '')), 0, 1000),
            'rules' => substr(trim((string) ($input['rules'] ?? '')), 0, 2500),
            'prize_pool_display' => substr(trim((string) ($input['prize_pool_display'] ?? '')), 0, 48),
            'reward_amount' => $rewardAmount,
            'min_deposit' => max(0.0, money($input['min_deposit'] ?? 0)),
            'min_bet' => max(0.0, money($input['min_bet'] ?? 0)),
            'min_vip_level' => max(0, min(20, (int) ($input['min_vip_level'] ?? 0))),
            'max_claims' => max(0, (int) ($input['max_claims'] ?? 0)),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'claim_mode' => $mode,
            'provider_feed_status' => 'not_connected',
            'updated_at' => now_iso(),
        ];

        SettingsService::updateSection([
            'jackpot' => $next,
            'jackpot_display' => $next['prize_pool_display'],
        ], $adminId, $adminLabel);

        AuditService::log('admin', $adminId, $adminLabel, 'jackpot_config_save', 'jackpot', $campaignId, [
            'enabled' => $next['enabled'],
            'claim_mode' => $next['claim_mode'],
            'reward_amount' => $next['reward_amount'],
            'min_deposit' => $next['min_deposit'],
            'min_bet' => $next['min_bet'],
            'min_vip_level' => $next['min_vip_level'],
            'max_claims' => $next['max_claims'],
        ]);

        return $next;
    }

    public static function isInWindow(array $cfg): bool
    {
        $now = time();
        if ($cfg['starts_at'] !== '') {
            $s = strtotime($cfg['starts_at']);
            if ($s !== false && $now < $s) {
                return false;
            }
        }
        if ($cfg['ends_at'] !== '') {
            $e = strtotime($cfg['ends_at']);
            if ($e !== false && $now > $e) {
                return false;
            }
        }
        return true;
    }

    private static function claimStatsForCampaign(array $claims, string $campaignId): array
    {
        $activeCount = 0;
        $approvedCount = 0;
        $pendingCount = 0;
        foreach ($claims as $c) {
            if ((string) ($c['campaign_id'] ?? '') !== $campaignId) {
                continue;
            }
            $st = (string) ($c['status'] ?? '');
            if ($st === 'pending') {
                $pendingCount++;
                $activeCount++;
            } elseif ($st === 'approved') {
                $approvedCount++;
                $activeCount++;
            }
        }
        return [
            'active' => $activeCount,
            'pending' => $pendingCount,
            'approved' => $approvedCount,
        ];
    }

    public static function statusForUser(?int $userId): array
    {
        $cfg = self::config();
        $claims = DataService::read('jackpot_claims');
        $stats = self::claimStatsForCampaign($claims, $cfg['campaign_id']);
        $slotsLeft = $cfg['max_claims'] > 0 ? max(0, $cfg['max_claims'] - $stats['active']) : null;
        $inWindow = self::isInWindow($cfg);

        $user = $userId ? UserService::findById($userId) : null;
        $wallet = $userId ? WalletService::getForUser($userId) : null;

        $totalDeposit = money($wallet['total_deposited'] ?? 0);
        $totalBet = money($wallet['total_bet'] ?? 0);
        $vipLevel = (int) ($user['vip_level'] ?? 0);
        $accountActive = $user !== null && ($user['status'] ?? 'active') === 'active';

        $userClaim = null;
        $userHistory = [];
        if ($userId) {
            foreach ($claims as $c) {
                if ((int) ($c['user_id'] ?? 0) === $userId) {
                    $userHistory[] = $c;
                    if ((string) ($c['campaign_id'] ?? '') === $cfg['campaign_id']) {
                        $userClaim = $c;
                    }
                }
            }
            usort($userHistory, static fn(array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));
        }

        $alreadyClaimed = $userClaim !== null;
        $meetsDeposit = $totalDeposit >= $cfg['min_deposit'];
        $meetsBet = $totalBet >= $cfg['min_bet'];
        $meetsVip = $vipLevel >= $cfg['min_vip_level'];
        $hasSlot = $slotsLeft === null || $slotsLeft > 0;
        $rewardConfigured = $cfg['reward_amount'] > 0;
        $modeOpen = $cfg['claim_mode'] !== 'disabled';

        $reason = '';
        if (!$cfg['enabled']) {
            $reason = 'Jackpot campaign is currently disabled by Admin.';
        } elseif (!$modeOpen) {
            $reason = 'Reward claims are currently disabled for this campaign.';
        } elseif (!$rewardConfigured) {
            $reason = 'No claimable reward amount is currently configured by Admin.';
        } elseif (!$inWindow) {
            $reason = 'This Jackpot campaign is outside its active date window.';
        } elseif (!$hasSlot) {
            $reason = 'Maximum number of claims for this campaign has been reached.';
        } elseif (!$user) {
            $reason = 'Please log in to check your personal eligibility and claim.';
        } elseif (!$accountActive) {
            $reason = 'Your account is not active and cannot submit a Jackpot claim.';
        } elseif ($alreadyClaimed) {
            $reason = 'You have already submitted a claim for this campaign (status: ' . strtoupper((string) $userClaim['status']) . ').';
        } elseif (!$meetsDeposit) {
            $reason = 'Requires at least BDT ' . fmt_money($cfg['min_deposit']) . ' in approved deposits.';
        } elseif (!$meetsBet) {
            $reason = 'Requires at least BDT ' . fmt_money($cfg['min_bet']) . ' in verified betting total.';
        } elseif (!$meetsVip) {
            $reason = 'Requires VIP ' . $cfg['min_vip_level'] . ' or higher.';
        }

        $canClaim = $user !== null
            && $cfg['enabled']
            && $modeOpen
            && $rewardConfigured
            && $inWindow
            && $hasSlot
            && $accountActive
            && !$alreadyClaimed
            && $meetsDeposit
            && $meetsBet
            && $meetsVip;

        return [
            'config' => $cfg,
            'stats' => $stats,
            'slots_left' => $slotsLeft,
            'in_window' => $inWindow,
            'logged_in' => $user !== null,
            'account_active' => $accountActive,
            'total_deposit' => $totalDeposit,
            'total_bet' => $totalBet,
            'vip_level' => $vipLevel,
            'meets_deposit' => $meetsDeposit,
            'meets_bet' => $meetsBet,
            'meets_vip' => $meetsVip,
            'already_claimed' => $alreadyClaimed,
            'can_claim' => $canClaim,
            'block_reason' => $reason,
            'user_claim' => $userClaim,
            'user_history' => array_slice($userHistory, 0, 20),
            'approved_winners' => self::approvedWinnersPublic(10),
        ];
    }

    public static function submitClaim(int $userId): array
    {
        $cfg = self::config();
        if (!$cfg['enabled']) {
            throw new RuntimeException('Jackpot campaign is currently disabled.');
        }
        if ($cfg['claim_mode'] === 'disabled') {
            throw new RuntimeException('Reward claiming is currently disabled for this campaign.');
        }
        if ($cfg['reward_amount'] <= 0) {
            throw new RuntimeException('No claimable Jackpot reward amount is configured.');
        }
        if (!self::isInWindow($cfg)) {
            throw new RuntimeException('This Jackpot campaign is not active right now.');
        }

        $claimKey = 'jackpot_' . $cfg['campaign_id'] . '_' . $userId;

        $result = DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $cfg, $claimKey): array {
            $users = $store->read('users');
            $user = null;
            foreach ($users as $u) {
                if ((int) ($u['id'] ?? 0) === $userId) {
                    $user = $u;
                    break;
                }
            }
            if (!$user) {
                throw new RuntimeException('User account not found.');
            }
            if (($user['status'] ?? 'active') !== 'active') {
                throw new RuntimeException('Account is suspended or inactive.');
            }

            $claims = $store->read('jackpot_claims');
            $activeCount = 0;
            foreach ($claims as $c) {
                if ((string) ($c['claim_key'] ?? '') === $claimKey) {
                    throw new RuntimeException('You have already claimed this Jackpot campaign.');
                }
                if ((string) ($c['campaign_id'] ?? '') === $cfg['campaign_id']
                    && in_array((string) ($c['status'] ?? ''), ['pending', 'approved'], true)) {
                    $activeCount++;
                }
            }
            if ($cfg['max_claims'] > 0 && $activeCount >= $cfg['max_claims']) {
                throw new RuntimeException('Maximum claims limit reached for this campaign.');
            }

            $wallets = $store->read('wallets');
            $wallet = null;
            foreach ($wallets as $w) {
                if ((int) ($w['user_id'] ?? 0) === $userId) {
                    $wallet = $w;
                    break;
                }
            }
            $totalDeposit = money($wallet['total_deposited'] ?? 0);
            $totalBet = money($wallet['total_bet'] ?? 0);
            $vipLevel = (int) ($user['vip_level'] ?? 0);

            if ($totalDeposit < $cfg['min_deposit']) {
                throw new RuntimeException('Minimum approved deposit of BDT ' . fmt_money($cfg['min_deposit']) . ' required.');
            }
            if ($totalBet < $cfg['min_bet']) {
                throw new RuntimeException('Minimum verified bet total of BDT ' . fmt_money($cfg['min_bet']) . ' required.');
            }
            if ($vipLevel < $cfg['min_vip_level']) {
                throw new RuntimeException('VIP level ' . $cfg['min_vip_level'] . ' or higher required.');
            }

            $instant = $cfg['claim_mode'] === 'instant_eligible';
            $amount = money($cfg['reward_amount']);
            $claimId = $store->nextId($claims);
            $entry = [
                'id' => $claimId,
                'claim_key' => $claimKey,
                'campaign_id' => $cfg['campaign_id'],
                'campaign_title' => $cfg['title'],
                'user_id' => $userId,
                'account_id' => (string) ($user['account_id'] ?? make_account_id($userId)),
                'amount' => $amount,
                'snapshot_deposit' => $totalDeposit,
                'snapshot_bet' => $totalBet,
                'snapshot_vip' => $vipLevel,
                'status' => $instant ? 'approved' : 'pending',
                'admin_note' => $instant ? 'Auto-approved (Instant Eligible mode)' : '',
                'reviewed_by' => null,
                'reviewed_at' => $instant ? now_iso() : null,
                'created_at' => now_iso(),
                'updated_at' => now_iso(),
            ];
            $claims[] = $entry;
            $store->write('jackpot_claims', $claims);

            if ($instant) {
                WalletService::credit(
                    $store,
                    $userId,
                    $amount,
                    'jackpot_reward',
                    'Jackpot Reward: ' . $cfg['title'],
                    'jackpot_claim',
                    (string) $claimId,
                    'JP_INSTANT_' . $claimKey
                );
                NotificationService::pushInTransaction(
                    $store,
                    $userId,
                    'bonus',
                    'Jackpot Reward Credited',
                    'BDT ' . fmt_money($amount) . ' has been credited to your wallet for ' . $cfg['title'] . '.'
                );
            } else {
                NotificationService::pushInTransaction(
                    $store,
                    $userId,
                    'bonus',
                    'Jackpot Claim Submitted',
                    'Your claim for BDT ' . fmt_money($amount) . ' (' . $cfg['title'] . ') is pending Admin verification.'
                );
            }

            return $entry;
        });

        AuditService::log(
            'user',
            $userId,
            (string) ($result['account_id'] ?? ('user#' . $userId)),
            'jackpot_claim_submit',
            'jackpot_claim',
            (string) $result['id'],
            ['campaign_id' => $result['campaign_id'], 'amount' => $result['amount'], 'status' => $result['status']]
        );

        return $result;
    }

    public static function approveClaim(int $claimId, string $note, int $adminId, string $adminLabel): array
    {
        $approved = DataService::store()->transaction(static function (StorageInterface $store) use ($claimId, $note, $adminId): array {
            $claims = $store->read('jackpot_claims');
            foreach ($claims as $i => $c) {
                if ((int) ($c['id'] ?? 0) !== $claimId) {
                    continue;
                }
                if (($c['status'] ?? '') !== 'pending') {
                    throw new RuntimeException('Only pending Jackpot claims can be approved.');
                }
                $amount = money($c['amount'] ?? 0);
                if ($amount <= 0) {
                    throw new RuntimeException('Claim amount must be greater than zero.');
                }
                $userId = (int) $c['user_id'];
                WalletService::credit(
                    $store,
                    $userId,
                    $amount,
                    'jackpot_reward',
                    'Jackpot Reward Approved: ' . ($c['campaign_title'] ?? 'JACKPOT'),
                    'jackpot_claim',
                    (string) $claimId,
                    'JP_APPROVE_' . $claimId,
                    $adminId
                );
                $claims[$i]['status'] = 'approved';
                $claims[$i]['admin_note'] = substr(trim($note) ?: 'Approved by Admin', 0, 240);
                $claims[$i]['reviewed_by'] = $adminId;
                $claims[$i]['reviewed_at'] = now_iso();
                $claims[$i]['updated_at'] = now_iso();
                $store->write('jackpot_claims', $claims);

                NotificationService::pushInTransaction(
                    $store,
                    $userId,
                    'bonus',
                    'Jackpot Claim Approved',
                    'Your Jackpot reward of BDT ' . fmt_money($amount) . ' has been approved and credited.'
                );
                return $claims[$i];
            }
            throw new RuntimeException('Jackpot claim not found.');
        });

        AuditService::log('admin', $adminId, $adminLabel, 'jackpot_claim_approve', 'jackpot_claim', (string) $claimId, [
            'user_id' => $approved['user_id'],
            'amount' => $approved['amount'],
            'note' => $approved['admin_note'],
        ]);

        return $approved;
    }

    public static function rejectClaim(int $claimId, string $note, int $adminId, string $adminLabel): array
    {
        $rejected = DataService::store()->transaction(static function (StorageInterface $store) use ($claimId, $note, $adminId): array {
            $claims = $store->read('jackpot_claims');
            foreach ($claims as $i => $c) {
                if ((int) ($c['id'] ?? 0) !== $claimId) {
                    continue;
                }
                if (($c['status'] ?? '') !== 'pending') {
                    throw new RuntimeException('Only pending Jackpot claims can be rejected.');
                }
                $claims[$i]['status'] = 'rejected';
                $claims[$i]['admin_note'] = substr(trim($note) ?: 'Rejected by Admin', 0, 240);
                $claims[$i]['reviewed_by'] = $adminId;
                $claims[$i]['reviewed_at'] = now_iso();
                $claims[$i]['updated_at'] = now_iso();
                $store->write('jackpot_claims', $claims);

                NotificationService::pushInTransaction(
                    $store,
                    (int) $c['user_id'],
                    'bonus',
                    'Jackpot Claim Rejected',
                    'Your Jackpot claim was not approved. Reason: ' . $claims[$i]['admin_note']
                );
                return $claims[$i];
            }
            throw new RuntimeException('Jackpot claim not found.');
        });

        AuditService::log('admin', $adminId, $adminLabel, 'jackpot_claim_reject', 'jackpot_claim', (string) $claimId, [
            'user_id' => $rejected['user_id'],
            'amount' => $rejected['amount'],
            'note' => $rejected['admin_note'],
        ]);

        return $rejected;
    }

    public static function listClaims(string $status = 'all', string $search = ''): array
    {
        $claims = DataService::read('jackpot_claims');
        $q = strtolower(trim($search));
        $out = array_filter($claims, static function (array $c) use ($status, $q): bool {
            if ($status !== 'all' && ($c['status'] ?? '') !== $status) {
                return false;
            }
            if ($q !== '') {
                $hay = strtolower(($c['account_id'] ?? '') . ' ' . ($c['campaign_id'] ?? '') . ' ' . ($c['claim_key'] ?? '') . ' ' . ($c['admin_note'] ?? ''));
                return str_contains($hay, $q);
            }
            return true;
        });
        $out = array_values($out);
        usort($out, static fn(array $a, array $b): int => ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0)));
        return $out;
    }

    /**
     * Public anonymized list of REAL Admin-approved winners only.
     * Zero PII, zero fake/placeholder entries.
     */
    public static function approvedWinnersPublic(int $limit = 10): array
    {
        $claims = DataService::read('jackpot_claims');
        $approved = array_values(array_filter($claims, static fn(array $c): bool => ($c['status'] ?? '') === 'approved' && money($c['amount'] ?? 0) > 0));
        usort($approved, static fn(array $a, array $b): int => strcmp((string) ($b['reviewed_at'] ?? $b['created_at'] ?? ''), (string) ($a['reviewed_at'] ?? $a['created_at'] ?? '')));
        $out = [];
        foreach (array_slice($approved, 0, max(1, $limit)) as $c) {
            $acc = (string) ($c['account_id'] ?? 'QQ000000');
            $mask = strlen($acc) >= 5 ? (substr($acc, 0, 3) . '***' . substr($acc, -2)) : 'QQ***';
            $out[] = [
                'mask' => $mask,
                'campaign_title' => (string) ($c['campaign_title'] ?? 'JACKPOT'),
                'amount' => money($c['amount'] ?? 0),
                'approved_at' => (string) ($c['reviewed_at'] ?? $c['updated_at'] ?? $c['created_at'] ?? ''),
            ];
        }
        return $out;
    }
}
