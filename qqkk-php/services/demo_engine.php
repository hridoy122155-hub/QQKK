<?php
declare(strict_types=1);

/**
 * Server-Authoritative Virtual Demo Game Engine
 *
 * - Calculates ALL supported demo game outcomes & payouts strictly on the PHP server
 *   using cryptographically secure randomness (random_int()).
 * - Never trusts client-supplied payouts, multipliers, crash points, cards, balls, or outcomes.
 * - Client-side canvas arcade games (`fish`: mermaids-treasure, fortune-koi, ocean-king-fish)
 *   cannot be verified server-side without a full physics simulation, so their points-changing
 *   functionality is explicitly disabled (`isPointsDisabled() === true`).
 * - Strictly operates on isolated Virtual DEMO PTS — zero link to real BDT wallets.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class DemoEngine
{
    public const MAX_MULTIPLIER_HARD_CAP = 120.0;
    public const DEFAULT_THEORETICAL_RTP = 0.96;

    /** @var array<string, mixed>|null */
    private static ?array $catalogCache = null;

    /**
     * @return array{specs: array<string, array<string, mixed>>, matches: array<int, array<string, mixed>>}
     */
    private static function catalog(): array
    {
        if (self::$catalogCache === null) {
            /** @var array{specs: array<string, array<string, mixed>>, matches: array<int, array<string, mixed>>} $loaded */
            $loaded = require __DIR__ . '/demo_specs.php';
            self::$catalogCache = $loaded;
        }
        return self::$catalogCache;
    }

    /** @return array<string, mixed>|null */
    public static function specForSlug(string $slug): ?array
    {
        $key = strtolower(trim($slug));
        $specs = self::catalog()['specs'];
        return isset($specs[$key]) && is_array($specs[$key]) ? $specs[$key] : null;
    }

    public static function engineForSlug(string $slug): string
    {
        $spec = self::specForSlug($slug);
        return is_array($spec) ? (string) ($spec['engine'] ?? '') : '';
    }

    public static function isPointsDisabled(string $slug): bool
    {
        return self::engineForSlug($slug) === 'fish';
    }

    /** @return array<int, array<string, mixed>> */
    public static function virtualMatches(): array
    {
        return self::catalog()['matches'];
    }

    /** Uniform float in [0, 1) using CSPRNG random_int() */
    public static function randFloat(): float
    {
        return random_int(0, 0xFFFFFF) / 0x1000000;
    }

    public static function randRange(float $min, float $max): float
    {
        return $min + self::randFloat() * ($max - $min);
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<string, mixed>
     */
    private static function weightedPick(array $items): array
    {
        $total = 0.0;
        foreach ($items as $it) {
            $total += max(0.0001, (float) ($it['w'] ?? 1));
        }
        $r = self::randFloat() * $total;
        foreach ($items as $it) {
            $r -= max(0.0001, (float) ($it['w'] ?? 1));
            if ($r <= 0.0) {
                return $it;
            }
        }
        return $items[count($items) - 1];
    }

    /**
     * Play a grid slot round (`slot_card_cascade`, `slot_ways_cascade`, `slot_cluster_feature`).
     * Uses server-tracked free spins and charge meter exclusively.
     *
     * @param array<string, mixed> $spec
     * @return array<string, mixed>
     */
    public static function playGridSlot(
        array $spec,
        float $requestedBet,
        int $currentFreeSpins,
        int $currentCharge,
        float $storedFreeSpinBet
    ): array {
        $engine = (string) ($spec['engine'] ?? 'slot_ways_cascade');
        $isCard = $engine === 'slot_card_cascade';
        $isCluster = $engine === 'slot_cluster_feature';
        $cols = max(3, min(6, (int) ($spec['cols'] ?? 5)));
        $rows = max(3, min(5, (int) ($spec['rows'] ?? 4)));
        $total = $cols * $rows;
        $ladders = is_array($spec['ladders'] ?? null) && count($spec['ladders']) > 0
            ? array_values(array_map('floatval', $spec['ladders']))
            : [1.0, 2.0, 3.0, 5.0];
        /** @var array<int, array<string, mixed>> $symbols */
        $symbols = $spec['symbols'];

        $isFree = !$isCluster && $currentFreeSpins > 0;
        $chargedBet = $isFree ? 0.0 : round($requestedBet, 2);
        $payoutBet = $isFree ? max(1.0, round($storedFreeSpinBet > 0 ? $storedFreeSpinBet : $requestedBet, 2)) : $chargedBet;

        $board = [];
        $wilds = 0;
        $scats = 0;
        $counts = [];
        $idxs = [];
        for ($i = 0; $i < $total; $i++) {
            $sym = self::weightedPick($symbols);
            $isWild = !empty($sym['wild']);
            $isScat = !empty($sym['scatter']);
            $gold = $isCard && !$isWild && !$isScat && self::randFloat() < 0.14;
            $board[] = ['k' => (string) $sym['k'], 'gold' => $gold];
            if ($isWild) {
                $wilds++;
            }
            if ($isScat) {
                $scats++;
            }
            if (!$isWild && !$isScat) {
                $k = (string) $sym['k'];
                $counts[$k] = ($counts[$k] ?? 0) + 1;
                $idxs[$k][] = $i;
            }
        }

        $minMatch = $isCluster ? 4 : ($cols >= 6 ? 4 : 3);
        $hits = [];
        $baseMult = 0.0;
        $bestLabel = '';
        foreach ($symbols as $s) {
            if (!empty($s['wild']) || !empty($s['scatter'])) {
                continue;
            }
            $k = (string) $s['k'];
            $cnt = ($counts[$k] ?? 0) + ($wilds > 0 ? min($wilds, 2) : 0);
            if ($cnt >= $minMatch) {
                $scale = 0.24 + ($cnt - $minMatch) * 0.22;
                $m = (float) ($s['v'] ?? 0) * $scale;
                if ($m > $baseMult) {
                    $baseMult = $m;
                    $bestLabel = ((string) ($s['l'] ?? $k)) . '×' . $cnt;
                }
                foreach ($idxs[$k] ?? [] as $hitIdx) {
                    $hits[] = $hitIdx;
                }
            }
        }
        $baseMult = round($baseMult, 2);
        if (count($hits) > 0 && $wilds > 0) {
            foreach ($board as $idx => $cell) {
                $isW = false;
                foreach ($symbols as $s) {
                    if ((string) $s['k'] === $cell['k'] && !empty($s['wild'])) {
                        $isW = true;
                        break;
                    }
                }
                if ($isW && !in_array($idx, $hits, true)) {
                    $hits[] = $idx;
                }
            }
        }
        sort($hits);

        $winSteps = 0;
        $totalMult = 0.0;
        $notes = [];
        $nextCharge = max(0, min(100, $currentCharge));

        if ($baseMult > 0.0) {
            $totalMult += $baseMult * $ladders[0];
            $notes[] = $bestLabel . ' x' . rtrim(rtrim(number_format($ladders[0], 2, '.', ''), '0'), '.');
            $winSteps = 1;
            if (!$isCluster && count($ladders) > 1 && self::randFloat() < 0.42) {
                $maxExtra = min(2, count($ladders) - 1);
                $extra = random_int(1, $maxExtra);
                for ($step = 1; $step <= $extra; $step++) {
                    $winSteps++;
                    $stepMult = $ladders[$step] ?? $ladders[count($ladders) - 1];
                    $totalMult += round(self::randRange(0.4, 1.3) * $stepMult, 2);
                    $notes[] = 'Cascade x' . rtrim(rtrim(number_format($stepMult, 2, '.', ''), '0'), '.');
                }
            }
            if ($isCluster) {
                $nextCharge = min(100, $nextCharge + 35);
                if ($nextCharge >= 100) {
                    $nextCharge = 0;
                    $totalMult *= 3.0;
                    $notes[] = 'SURGE x3!';
                }
            }
        } elseif ($isCluster) {
            $nextCharge = min(100, $nextCharge + 10);
        }

        $nextFreeSpins = max(0, $currentFreeSpins);
        $nextFreeSpinBet = $storedFreeSpinBet;
        $fsAdded = 0;
        if ($isFree) {
            $nextFreeSpins = max(0, $nextFreeSpins - 1);
        }
        if (!$isCluster && $scats >= 3) {
            $fsAdded = 5;
            if ($nextFreeSpins === 0) {
                $nextFreeSpinBet = $payoutBet;
            }
            $nextFreeSpins = min(50, $nextFreeSpins + 5);
            $notes[] = '+5 FREE SPINS';
        }
        if ($nextFreeSpins === 0) {
            $nextFreeSpinBet = 0.0;
        }

        $cappedMult = round(min(50.0, max(0.0, $totalMult)), 4);
        $payout = round($cappedMult * $payoutBet, 2);
        $summary = $payout > 0 ? implode(' · ', $notes) : ($fsAdded > 0 ? '+5 Free Spins!' : 'No match');

        return [
            'engine' => $engine,
            'charged_bet' => $chargedBet,
            'payout_bet' => $payoutBet,
            'is_free_spin' => $isFree,
            'free_spins_added' => $fsAdded,
            'free_spins_after' => $nextFreeSpins,
            'free_spin_bet_after' => $nextFreeSpinBet,
            'charge_after' => $nextCharge,
            'win_steps' => $winSteps,
            'multiplier' => $cappedMult,
            'payout' => $payout,
            'summary' => substr($summary, 0, 120),
            'board' => $board,
            'hits' => $hits,
        ];
    }

    /**
     * Play a 3x3 + 4th Multiplier Reel slot round.
     *
     * @param array<string, mixed> $spec
     * @return array<string, mixed>
     */
    public static function playMultiplierSlot(array $spec, float $bet): array
    {
        /** @var array<int, array<string, mixed>> $symbols */
        $symbols = $spec['symbols'];
        $multPool = is_array($spec['multPool'] ?? null) && count($spec['multPool']) > 0
            ? array_values(array_map('strval', $spec['multPool']))
            : ['1x', '2x', '3x', '5x', '10x'];

        $cells = [];
        for ($i = 0; $i < 9; $i++) {
            $cells[] = self::weightedPick($symbols);
        }

        $mRaw = $multPool[random_int(0, count($multPool) - 1)];
        $mVal = 1.0;
        $mLabel = $mRaw;
        if ($mRaw === 'WHEEL') {
            $wheelChoices = [5.0, 10.0, 15.0, 25.0];
            $mVal = $wheelChoices[random_int(0, count($wheelChoices) - 1)];
            $mLabel = 'WHEEL ' . (int) $mVal . 'x';
        } elseif ($mRaw === 'RESPIN') {
            $mVal = 2.0;
            $mLabel = 'RESPIN 2x';
        } else {
            $mVal = max(1.0, (float) ((int) preg_replace('/\D/', '', $mRaw)));
        }

        $lines = [[0, 1, 2], [3, 4, 5], [6, 7, 8], [0, 4, 8], [2, 4, 6]];
        $hits = [];
        $base = 0.0;
        foreach ($lines as $ln) {
            $trio = [$cells[$ln[0]], $cells[$ln[1]], $cells[$ln[2]]];
            $ref = $trio[0];
            foreach ($trio as $c) {
                if (empty($c['wild'])) {
                    $ref = $c;
                    break;
                }
            }
            $refKey = (string) $ref['k'];
            $ok = true;
            foreach ($trio as $c) {
                if (empty($c['wild']) && (string) $c['k'] !== $refKey) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                $base += (float) ($ref['v'] ?? 0) * 0.45;
                $hits[] = $ln[0];
                $hits[] = $ln[1];
                $hits[] = $ln[2];
            }
        }

        if (count($hits) === 0 && self::randFloat() < 0.25) {
            $nonWild = array_values(array_filter($symbols, static fn(array $x): bool => empty($x['wild'])));
            if (count($nonWild) > 0) {
                $forced = self::weightedPick($nonWild);
                $cells[3] = $forced;
                $cells[4] = $forced;
                $cells[5] = $forced;
                $hits = [3, 4, 5];
                $base = (float) ($forced['v'] ?? 0) * 0.35;
            }
        }

        $hits = array_values(array_unique($hits));
        sort($hits);
        $cappedMult = round(min(60.0, max(0.0, $base * $mVal)), 4);
        $payout = round($cappedMult * $bet, 2);
        $summary = $payout > 0 ? ('Line Hit × ' . $mLabel) : ('No line (' . $mRaw . ')');

        return [
            'engine' => 'slot_multiplier_reel',
            'charged_bet' => round($bet, 2),
            'multiplier' => $cappedMult,
            'payout' => $payout,
            'summary' => substr($summary, 0, 120),
            'cells' => array_map(static fn(array $s): string => (string) $s['k'], $cells),
            'hits' => $hits,
            'mult_raw' => $mRaw,
            'mult_val' => $mVal,
            'mult_label' => $mLabel,
        ];
    }

    /**
     * Play a classic 3-reel + 4th bonus reel slot round.
     *
     * @param array<string, mixed> $spec
     * @return array<string, mixed>
     */
    public static function playClassic3Reel(array $spec, float $bet): array
    {
        /** @var array<int, array<string, mixed>> $symbols */
        $symbols = $spec['symbols'];
        $bReel = is_array($spec['bonusReel'] ?? null) && count($spec['bonusReel']) > 0
            ? array_values(array_map('strval', $spec['bonusReel']))
            : ['—', 'x2', 'x5', 'x10', 'RESPIN'];

        $r = [self::weightedPick($symbols), self::weightedPick($symbols), self::weightedPick($symbols)];
        $bVal = $bReel[random_int(0, count($bReel) - 1)];

        if (self::randFloat() < 0.28 && count($symbols) > 1) {
            $forced = self::weightedPick(array_slice($symbols, 1));
            $r = [$forced, $forced, $forced];
        }

        $allMatch = (string) $r[0]['k'] === (string) $r[1]['k'] && (string) $r[1]['k'] === (string) $r[2]['k'];
        $any7 = 0;
        foreach ($r as $sym) {
            $k = (string) $sym['k'];
            if ($k === '777' || $k === 'R7') {
                $any7++;
            }
        }
        $baseMult = $allMatch ? (float) ($r[0]['v'] ?? 0) : ($any7 >= 2 ? 1.5 : 0.0);
        $bonusM = match ($bVal) {
            'x2' => 2.0,
            'x3' => 3.0,
            'x5', '+5x' => 5.0,
            'x7' => 7.0,
            'x10' => 10.0,
            default => 1.0,
        };
        if ($bVal === 'RESPIN' && $baseMult === 0.0) {
            $baseMult = 1.2;
            $bonusM = 1.0;
        }

        $cappedMult = round(min(100.0, max(0.0, $baseMult * $bonusM)), 4);
        $payout = round($cappedMult * $bet, 2);
        $label = $allMatch
            ? (((string) ($r[0]['l'] ?? $r[0]['k'])) . '×3 ' . $bVal)
            : ($payout > 0 ? ('7s Bonus ' . $bVal) : 'No match');

        return [
            'engine' => 'slot_classic_3reel',
            'charged_bet' => round($bet, 2),
            'multiplier' => $cappedMult,
            'payout' => $payout,
            'summary' => substr($label, 0, 120),
            'reels' => array_map(static fn(array $s): string => (string) $s['k'], $r),
            'bonus_val' => $bVal,
        ];
    }

    /**
     * Play a prize wheel round (`wheel`).
     *
     * @param array<string, mixed> $spec
     * @return array<string, mixed>
     */
    public static function playWheel(array $spec, float $bet, string $pickId): array
    {
        /** @var array<int, array<string, mixed>> $segDefs */
        $segDefs = $spec['segments'];
        $allowedIds = [];
        $slices = [];
        foreach ($segDefs as $d) {
            $id = (string) $d['id'];
            $allowedIds[$id] = true;
            $cnt = max(1, (int) ($d['count'] ?? 1));
            for ($i = 0; $i < $cnt; $i++) {
                $slices[] = $d;
            }
        }
        if ($pickId === '' || !isset($allowedIds[$pickId])) {
            throw new InvalidArgumentException('Invalid wheel segment selection.');
        }

        // Interleave identically to mountWheel() in qqkk-demo-games.js
        usort($slices, static function (array $a, array $b): int {
            return (((int) $a['mult']) % 7) <=> (((int) $b['mult']) % 7);
        });

        $winSliceIdx = random_int(0, count($slices) - 1);
        $landed = $slices[$winSliceIdx];
        $hit = ((string) $landed['id']) === $pickId;
        $mult = $hit ? min(self::MAX_MULTIPLIER_HARD_CAP, (float) $landed['mult']) : 0.0;
        $payout = round($bet * $mult, 2);
        $summary = 'Landed ' . (string) $landed['label'] . ($hit ? (' (WIN ' . (string) $landed['mult'] . 'x)') : (' (Pick: ' . $pickId . ')'));

        return [
            'engine' => 'wheel',
            'charged_bet' => round($bet, 2),
            'multiplier' => $mult,
            'payout' => $payout,
            'summary' => substr($summary, 0, 120),
            'slice_index' => $winSliceIdx,
            'slice_count' => count($slices),
            'landed_id' => (string) $landed['id'],
            'landed_label' => (string) $landed['label'],
            'landed_mult' => (float) $landed['mult'],
            'pick_id' => $pickId,
            'hit' => $hit,
        ];
    }

    /**
     * Play a 6/36 virtual lottery draw (`lottery`).
     *
     * @param array<int, mixed> $selectedRaw
     * @return array<string, mixed>
     */
    public static function playLottery(float $bet, array $selectedRaw): array
    {
        if (count($selectedRaw) !== 6) {
            throw new InvalidArgumentException('Please select exactly 6 unique numbers between 1 and 36.');
        }
        $selected = [];
        foreach ($selectedRaw as $v) {
            if (!is_int($v) && !(is_string($v) && preg_match('/^\d+$/', $v) === 1)) {
                throw new InvalidArgumentException('Lottery selections must be integers between 1 and 36.');
            }
            $n = (int) $v;
            if ($n < 1 || $n > 36) {
                throw new InvalidArgumentException('Lottery numbers must be between 1 and 36.');
            }
            if (in_array($n, $selected, true)) {
                throw new InvalidArgumentException('Lottery numbers must all be unique.');
            }
            $selected[] = $n;
        }
        sort($selected);

        $pool = range(1, 36);
        for ($i = count($pool) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$pool[$i], $pool[$j]] = [$pool[$j], $pool[$i]];
        }
        $drawn = array_slice($pool, 0, 6);
        $hits = count(array_intersect($selected, $drawn));
        $payMap = [0 => 0.0, 1 => 0.0, 2 => 2.0, 3 => 5.0, 4 => 15.0, 5 => 40.0, 6 => 100.0];
        $mult = $payMap[$hits] ?? 0.0;
        $payout = round($bet * $mult, 2);
        $summary = 'Matched ' . $hits . '/6 (' . implode(',', $drawn) . ')';

        return [
            'engine' => 'lottery',
            'charged_bet' => round($bet, 2),
            'multiplier' => $mult,
            'payout' => $payout,
            'summary' => substr($summary, 0, 120),
            'selected' => $selected,
            'drawn' => $drawn,
            'hits' => $hits,
        ];
    }

    /**
     * Play a virtual sportsbook match simulation (`sports`).
     *
     * @return array<string, mixed>
     */
    public static function playSports(float $bet, string $matchId, string $optKey): array
    {
        $match = null;
        foreach (self::virtualMatches() as $m) {
            if ((string) ($m['id'] ?? '') === $matchId) {
                $match = $m;
                break;
            }
        }
        if ($match === null) {
            throw new InvalidArgumentException('Invalid virtual match selection.');
        }

        $chosen = null;
        $weights = [];
        foreach ($match['opts'] as $o) {
            if ((string) $o['k'] === $optKey) {
                $chosen = $o;
            }
            $weights[] = ['opt' => $o, 'w' => 1.0 / max(1.01, (float) $o['o'])];
        }
        if ($chosen === null) {
            throw new InvalidArgumentException('Invalid virtual market selection.');
        }

        $winOpt = self::weightedPick($weights)['opt'];
        $hit = ((string) $winOpt['k']) === ((string) $chosen['k']);
        $odds = min(self::MAX_MULTIPLIER_HARD_CAP, (float) $chosen['o']);
        $mult = $hit ? $odds : 0.0;
        $payout = round($bet * $mult, 2);
        $summary = (string) $match['a'] . ' vs ' . (string) $match['b'] . ': ' . (string) $winOpt['l'];

        return [
            'engine' => 'sports',
            'charged_bet' => round($bet, 2),
            'multiplier' => $mult,
            'payout' => $payout,
            'summary' => substr($summary, 0, 120),
            'match_id' => $matchId,
            'win_opt_key' => (string) $winOpt['k'],
            'win_opt_label' => (string) $winOpt['l'],
            'pick_key' => (string) $chosen['k'],
            'pick_label' => (string) $chosen['l'],
            'hit' => $hit,
        ];
    }

    /**
     * Play a virtual cockfight bout (`cockfight`).
     *
     * @return array<string, mixed>
     */
    public static function playCockfight(float $bet, string $side): array
    {
        $cleanSide = strtoupper(trim($side));
        if (!in_array($cleanSide, ['M', 'W', 'D'], true)) {
            throw new InvalidArgumentException('Invalid arena side selection. Choose M, W, or D.');
        }
        $roll = random_int(0, 99);
        $res = $roll < 44 ? 'M' : ($roll < 88 ? 'W' : 'D');
        $odds = ['M' => 1.92, 'W' => 1.95, 'D' => 7.0];
        $names = ['M' => 'MERON (Red)', 'W' => 'WALA (Blue)', 'D' => 'DRAW (BDD)'];
        $hit = $res === $cleanSide;
        $mult = $hit ? $odds[$res] : 0.0;
        $payout = round($bet * $mult, 2);
        $summary = 'Bout Winner: ' . $names[$res];

        return [
            'engine' => 'cockfight',
            'charged_bet' => round($bet, 2),
            'multiplier' => $mult,
            'payout' => $payout,
            'summary' => substr($summary, 0, 120),
            'winner' => $res,
            'winner_name' => $names[$res],
            'pick' => $cleanSide,
            'hit' => $hit,
        ];
    }

    /**
     * Roll a secret server-side crash point (`crash`).
     *
     * @param array<string, mixed> $spec
     */
    public static function rollCrashPoint(array $spec): float
    {
        $maxCap = min(self::MAX_MULTIPLIER_HARD_CAP, max(2.0, (float) ($spec['maxCap'] ?? 50.0)));
        $rtp = self::DEFAULT_THEORETICAL_RTP;
        if (self::randFloat() < (1.0 - $rtp) * 1.4) {
            return round(self::randRange(1.01, 1.12), 2);
        }
        $denom = max(0.015, 1.0 - self::randFloat());
        $cp = $rtp / $denom;
        return round(min($maxCap, max(1.02, $cp)), 2);
    }

    /**
     * Compute crash curve multiplier strictly from server elapsed milliseconds.
     *
     * @param array<string, mixed> $spec
     */
    public static function crashMultiplierAt(array $spec, int $elapsedMs): float
    {
        $speedRate = max(0.05, min(0.5, (float) ($spec['speedRate'] ?? 0.145)));
        $maxCap = min(self::MAX_MULTIPLIER_HARD_CAP, max(2.0, (float) ($spec['maxCap'] ?? 50.0)));
        $sec = max(0.0, $elapsedMs / 1000.0);
        return round(min($maxCap, max(1.0, exp($speedRate * $sec))), 2);
    }

    /**
     * Build a CSPRNG-shuffled 52-card deck.
     *
     * @return array<int, array{rank: string, val: int, suit: string, red: bool}>
     */
    public static function makeDeck(): array
    {
        $suits = ['♠', '♥', '♦', '♣'];
        $ranks = ['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'];
        $deck = [];
        foreach ($suits as $sIdx => $suit) {
            foreach ($ranks as $rIdx => $rank) {
                $deck[] = [
                    'rank' => $rank,
                    'val' => $rIdx + 2,
                    'suit' => $suit,
                    'red' => $sIdx === 1 || $sIdx === 2,
                ];
            }
        }
        for ($i = count($deck) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$deck[$i], $deck[$j]] = [$deck[$j], $deck[$i]];
        }
        return $deck;
    }

    /**
     * @param array<int, array{rank: string, val: int, suit: string, red: bool}> $hand
     * @return array{name: string, mult: float}
     */
    public static function eval5CardPoker(array $hand): array
    {
        $vals = array_map(static fn(array $c): int => (int) $c['val'], $hand);
        sort($vals);
        $suits = array_map(static fn(array $c): string => (string) $c['suit'], $hand);
        $flush = count(array_unique($suits)) === 1;
        $uniqueCount = count(array_unique($vals));
        $straight = ($vals[4] - $vals[0] === 4 && $uniqueCount === 5)
            || ($vals === [2, 3, 4, 5, 14]);
        $counts = array_count_values($vals);
        $grp = [];
        foreach ($counts as $v => $c) {
            $grp[] = ['v' => (int) $v, 'c' => (int) $c];
        }
        usort($grp, static fn(array $a, array $b): int => ($b['c'] <=> $a['c']) ?: ($b['v'] <=> $a['v']));

        if ($flush && $straight && $vals[0] === 10) return ['name' => 'Royal Flush', 'mult' => 100.0];
        if ($flush && $straight) return ['name' => 'Straight Flush', 'mult' => 40.0];
        if ($grp[0]['c'] === 4) return ['name' => 'Four of a Kind', 'mult' => 20.0];
        if ($grp[0]['c'] === 3 && $grp[1]['c'] === 2) return ['name' => 'Full House', 'mult' => 9.0];
        if ($flush) return ['name' => 'Flush', 'mult' => 6.0];
        if ($straight) return ['name' => 'Straight', 'mult' => 4.0];
        if ($grp[0]['c'] === 3) return ['name' => 'Three of a Kind', 'mult' => 3.0];
        if ($grp[0]['c'] === 2 && $grp[1]['c'] === 2) return ['name' => 'Two Pair', 'mult' => 2.0];
        if ($grp[0]['c'] === 2 && $grp[0]['v'] >= 11) return ['name' => 'Jacks or Better', 'mult' => 1.5];
        return ['name' => 'High Card', 'mult' => 0.0];
    }

    /**
     * @param array<int, array{rank: string, val: int, suit: string, red: bool}> $hand
     * @return array{rank: int, name: string, bonus: int, score: int}
     */
    public static function eval3CardPoker(array $hand): array
    {
        $vals = array_map(static fn(array $c): int => (int) $c['val'], $hand);
        rsort($vals);
        $flush = $hand[0]['suit'] === $hand[1]['suit'] && $hand[1]['suit'] === $hand[2]['suit'];
        $straight = ($vals[0] - $vals[1] === 1 && $vals[1] - $vals[2] === 1)
            || ($vals[0] === 14 && $vals[1] === 3 && $vals[2] === 2);
        $trip = $vals[0] === $vals[1] && $vals[1] === $vals[2];
        $pair = $vals[0] === $vals[1] || $vals[1] === $vals[2] || $vals[0] === $vals[2];

        if ($flush && $straight) return ['rank' => 6, 'name' => 'Straight Flush', 'bonus' => 6, 'score' => 6000000 + $vals[0] * 10000];
        if ($trip) return ['rank' => 5, 'name' => 'Three of a Kind', 'bonus' => 5, 'score' => 5000000 + $vals[0] * 10000];
        if ($straight) return ['rank' => 4, 'name' => 'Straight', 'bonus' => 3, 'score' => 4000000 + $vals[0] * 10000];
        if ($flush) return ['rank' => 3, 'name' => 'Flush', 'bonus' => 2, 'score' => 3000000 + $vals[0] * 10000 + $vals[1] * 100];
        if ($pair) {
            $pv = ($vals[0] === $vals[1] || $vals[0] === $vals[2]) ? $vals[0] : $vals[1];
            return ['rank' => 2, 'name' => 'Pair', 'bonus' => 1, 'score' => 2000000 + $pv * 10000 + $vals[0] * 100];
        }
        return ['rank' => 1, 'name' => 'High Card', 'bonus' => 0, 'score' => 1000000 + $vals[0] * 10000 + $vals[1] * 100 + $vals[2]];
    }
}
