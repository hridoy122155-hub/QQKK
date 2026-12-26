<?php
declare(strict_types=1);

/**
 * VIP Level, Upgrade Requests & Salary Payout Service
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class VipService
{
    public static function config(): array
    {
        $cfg = SettingsService::all()['vip'] ?? [];
        $levels = array_values(is_array($cfg['levels'] ?? null) ? $cfg['levels'] : []);
        usort($levels, static fn(array $a, array $b): int => ((int) ($a['level'] ?? 0)) <=> ((int) ($b['level'] ?? 0)));
        return [
            'enabled' => !empty($cfg['enabled']),
            'unlock_period_days' => max(1, (int) ($cfg['unlock_period_days'] ?? 30)),
            'rules' => (string) ($cfg['rules'] ?? ''),
            'levels' => $levels,
        ];
    }

    public static function statusForUser(int $userId): array
    {
        $user = UserService::findById($userId) ?? [];
        $wallet = WalletService::getForUser($userId);
        $cfg = self::config();
        $level = (int) ($user['vip_level'] ?? 0);
        $totalDep = money($wallet['total_deposited'] ?? 0);
        $totalBet = money($wallet['total_bet'] ?? 0);

        $next = null;
        foreach ($cfg['levels'] as $lv) {
            if ((int) ($lv['level'] ?? 0) === $level + 1) {
                $next = $lv;
                break;
            }
        }

        $depPct = 0;
        $betPct = 0;
        $canUpgrade = false;
        if ($next) {
            $reqDep = max(0.0, money($next['min_deposit'] ?? 0));
            $reqBet = max(0.0, money($next['min_bet'] ?? 0));
            $depPct = $reqDep > 0 ? min(100, (int) round(($totalDep / $reqDep) * 100)) : 100;
            $betPct = $reqBet > 0 ? min(100, (int) round(($totalBet / $reqBet) * 100)) : 100;
            $canUpgrade = ($totalDep >= $reqDep && $totalBet >= $reqBet);
        }

        $history = array_reverse(array_values(array_filter(
            DataService::read('vip_history'),
            static fn(array $h): bool => (int) ($h['user_id'] ?? 0) === $userId
        )));

        $pendingReq = null;
        foreach (DataService::read('vip_upgrade_requests') as $req) {
            if ((int) ($req['user_id'] ?? 0) === $userId && ($req['status'] ?? '') === 'pending') {
                $pendingReq = $req;
                break;
            }
        }

        return [
            'config' => $cfg,
            'current_level' => $level,
            'total_deposit' => $totalDep,
            'total_bet' => $totalBet,
            'next_level' => $next,
            'dep_percent' => $depPct,
            'bet_percent' => $betPct,
            'can_upgrade' => $canUpgrade,
            'pending_request' => $pendingReq,
            'history' => $history,
        ];
    }

    public static function requestUpgrade(int $userId): array
    {
        $status = self::statusForUser($userId);
        if (!$status['config']['enabled']) {
            throw new RuntimeException('VIP program is currently paused.');
        }
        if (!$status['next_level']) {
            throw new RuntimeException('No higher VIP level is configured yet.');
        }
        if ($status['pending_request']) {
            throw new RuntimeException('You already have a pending VIP upgrade request.');
        }
        if (!$status['can_upgrade']) {
            throw new RuntimeException('You have not yet met the required Total Deposit and Total Bet thresholds for VIP' . $status['next_level']['level'] . '.');
        }

        $user = UserService::findById($userId) ?? [];
        $req = DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $user, $status): array {
            $rows = $store->read('vip_upgrade_requests');
            $item = [
                'id' => $store->nextId($rows),
                'user_id' => $userId,
                'account_id' => (string) ($user['account_id'] ?? make_account_id($userId)),
                'from_level' => (int) $status['current_level'],
                'to_level' => (int) $status['next_level']['level'],
                'total_deposit' => money($status['total_deposit']),
                'total_bet' => money($status['total_bet']),
                'status' => 'pending',
                'created_at' => now_iso(),
                'resolved_at' => null,
            ];
            $rows[] = $item;
            $store->write('vip_upgrade_requests', $rows);
            return $item;
        });

        AuditService::log('user', $userId, (string) ($user['account_id'] ?? make_account_id($userId)), 'vip_upgrade_request', 'vip', (string) $req['id'], ['to_level' => $req['to_level']]);
        return $req;
    }

    public static function adminSetLevel(int $userId, int $newLevel, float $salaryBonus, string $note, int $adminId, string $adminLabel): void
    {
        $lv = max(0, min(20, $newLevel));
        $sal = max(0.0, money($salaryBonus));
        DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $lv, $sal, $note, $adminId): void {
            $users = $store->read('users');
            $oldLevel = 0;
            $found = false;
            foreach ($users as $i => $u) {
                if ((int) ($u['id'] ?? 0) === $userId) {
                    $oldLevel = (int) ($u['vip_level'] ?? 0);
                    $users[$i]['vip_level'] = $lv;
                    $users[$i]['updated_at'] = now_iso();
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                throw new RuntimeException('User not found.');
            }
            $store->write('users', $users);

            $hist = $store->read('vip_history');
            $ref = make_ref('VIP');
            $hist[] = [
                'id' => $store->nextId($hist),
                'user_id' => $userId,
                'event_type' => $sal > 0 ? 'salary' : 'level_change',
                'from_level' => $oldLevel,
                'to_level' => $lv,
                'amount' => $sal,
                'note' => substr(trim($note) ?: "VIP updated to VIP{$lv}", 0, 255),
                'date' => today_key(),
                'created_at' => now_iso(),
            ];
            $store->write('vip_history', $hist);

            if ($sal > 0) {
                WalletService::credit($store, $userId, $sal, 'vip_salary', "VIP{$lv} Salary Payout", 'vip_salary', $ref, "VIP_{$ref}", $adminId);
            }

            // Close any pending upgrade requests for this user
            $reqs = $store->read('vip_upgrade_requests');
            foreach ($reqs as $i => $r) {
                if ((int) ($r['user_id'] ?? 0) === $userId && ($r['status'] ?? '') === 'pending') {
                    $reqs[$i]['status'] = 'approved';
                    $reqs[$i]['resolved_at'] = now_iso();
                }
            }
            $store->write('vip_upgrade_requests', $reqs);

            NotificationService::pushInTransaction(
                $store,
                $userId,
                'vip',
                'VIP Status Updated',
                "Your VIP tier is now VIP{$lv}." . ($sal > 0 ? ' Salary credited: ৳ ' . fmt_money($sal) : '')
            );
        });
        AuditService::log('admin', $adminId, $adminLabel, 'vip_set_level', 'vip', (string) $userId, ['level' => $lv, 'salary' => $sal]);
    }

    public static function listUpgradeRequests(): array
    {
        return array_reverse(DataService::read('vip_upgrade_requests'));
    }

    public static function listAllHistory(): array
    {
        return array_reverse(DataService::read('vip_history'));
    }
}
