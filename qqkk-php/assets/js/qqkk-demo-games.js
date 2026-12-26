/* QQKK 38-Game Original Playable Demo Engine
 * --------------------------------------------------------------
 * IMPORTANT:
 * - Every game here is an ORIGINAL playable demo implementation clearly marked "DEMO VERSION".
 * - No proprietary/copyrighted provider game code or unauthorized external streams are used.
 * - Demo Virtual Wallet ("DEMO PTS") is 100% isolated from Real Money Wallets, Deposits, Withdrawals,
 *   Daily Bonus, Jackpot, and Real Transactions.
 * - Supports optional official sandboxed demo URL iframe if Admin configures a licensed HTTPS launch URL.
 */
(function (root) {
  'use strict';

  var DEFAULT_DEMO_BALANCE = 0;
  var LS_WALLET_KEY = 'qqkk_demo_wallet_v1';
  var LS_HISTORY_KEY = 'qqkk_demo_history_v1';
  var LS_SOUND_KEY = 'qqkk_demo_sound_v1';

  /* Exact 38-game catalog specs — every title gets a unique theme, symbol set, rules & tuned mechanic */
  var SPECS = {
    'super-ace': {
      name: 'Super Ace', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_card_cascade', p1: '#065f46', p2: '#052e16', accent: '#facc15', cols: 5, rows: 4,
      bonusName: 'Golden Card → WILD + x1/x2/x3/x5 Cascade',
      ladders: [1, 2, 3, 5],
      symbols: [
        { k: 'A', i: '🂡', l: 'ACE', v: 4.0, w: 7 }, { k: 'K', i: '👑', l: 'KING', v: 2.8, w: 9 },
        { k: 'Q', i: '💎', l: 'QUEEN', v: 2.2, w: 11 }, { k: 'J', i: '🃏', l: 'JACK', v: 1.8, w: 12 },
        { k: 'S', i: '♠️', l: 'SPADE', v: 1.1, w: 16 }, { k: 'H', i: '♥️', l: 'HEART', v: 1.0, w: 16 },
        { k: 'D', i: '♦️', l: 'DIAMOND', v: 0.9, w: 16 }, { k: 'C', i: '♣️', l: 'CLUB', v: 0.8, w: 17 },
        { k: 'WILD', i: '🌟', l: 'WILD', v: 0, w: 4, wild: true }, { k: 'SCAT', i: '🏆', l: 'FREE', v: 0, w: 3, scatter: true }
      ],
      desc: 'Classic playing-card cascade demo with Golden Cards turning into Wild Jokers and a rising combo multiplier ladder.',
      rules: 'Match 3+ identical card symbols on adjacent reels. Gold-framed cards transform into WILD on the next cascade. Each consecutive win boosts multiplier x1 → x2 → x3 → x5. 3+ Trophy Scatters trigger 5 Free Spins.'
    },
    'aviator': {
      name: 'Aviator', prov: 'SPRIBE', provFull: 'Spribe', cat: 'Crash',
      engine: 'crash', p1: '#7f1d1d', p2: '#111827', accent: '#ef4444',
      craft: '✈️', craftColor: '#ef4444', trailColor: 'rgba(239,68,68,0.28)', speedRate: 0.145, maxCap: 60,
      bonusName: 'Live Rising Multiplier + Auto Cashout',
      desc: 'Interactive flight multiplier crash demo. Cash out before the plane flies away!',
      rules: 'Place a virtual bet and launch the flight. The multiplier climbs from 1.00x upward. Tap CASH OUT before the plane crashes to lock in Bet × Multiplier. Optional Auto-Cashout automatically exits at your target.'
    },
    'queen-of-inca-2': {
      name: 'Queen of Inca 2', prov: 'FC', provFull: 'Fa Chai Gaming', cat: 'Slots',
      engine: 'slot_cluster_feature', p1: '#047857', p2: '#14532d', accent: '#f59e0b', cols: 5, rows: 4,
      bonusName: 'Sun Temple Charge → Golden Wild Burst',
      symbols: [
        { k: 'QN', i: '👸', l: 'QUEEN', v: 4.5, w: 6 }, { k: 'MSK', i: '🗿', l: 'MASK', v: 3.0, w: 9 },
        { k: 'SUN', i: '🌞', l: 'SUN', v: 2.3, w: 11 }, { k: 'GEM', i: '💚', l: 'JADE', v: 1.7, w: 13 },
        { k: 'POT', i: '🏺', l: 'RELIC', v: 1.2, w: 15 }, { k: 'JAG', i: '🐆', l: 'JAGUAR', v: 1.0, w: 16 },
        { k: 'FLR', i: '🌺', l: 'FLORA', v: 0.8, w: 17 }, { k: 'WILD', i: '🔥', l: 'WILD', v: 0, w: 4, wild: true }
      ],
      desc: 'Jungle temple cluster demo with a Sun Charge Meter that unleashes bonus Wild bursts.',
      rules: 'Land 4+ matching Inca relics anywhere to win and charge the Sun Meter. Reaching 100% triggers a bonus x3 Wild Burst round on your next win.'
    },
    'boxing-king': {
      name: 'Boxing King', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_cluster_feature', p1: '#991b1b', p2: '#1f1209', accent: '#f59e0b', cols: 5, rows: 4,
      bonusName: 'Knockout Ring Meter → Combo Multiplier',
      symbols: [
        { k: 'CHP', i: '🥊', l: 'GLOVE', v: 4.2, w: 7 }, { k: 'BLT', i: '🥇', l: 'BELT', v: 3.2, w: 8 },
        { k: 'RNG', i: '🔔', l: 'BELL', v: 2.4, w: 11 }, { k: 'RED', i: '🔴', l: 'RED', v: 1.5, w: 14 },
        { k: 'BLU', i: '🔵', l: 'BLUE', v: 1.4, w: 14 }, { k: 'WRP', i: '💪', l: 'POWER', v: 1.1, w: 16 },
        { k: 'TRP', i: '🏆', l: 'CUP', v: 0.9, w: 17 }, { k: 'WILD', i: '⚡', l: 'KO WILD', v: 0, w: 5, wild: true }
      ],
      desc: 'Championship ring combo demo with knockout wild combos and energy meter boosts.',
      rules: 'Connect 4+ ring icons for a combo payout. Winning rounds charge the KO Meter; at full power, a random KO strike boosts your next payout up to x4.'
    },
    'fortune-gems-2': {
      name: 'Fortune Gems 2', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_multiplier_reel', p1: '#b45309', p2: '#2e1005', accent: '#fde047',
      multPool: ['1x', '2x', '3x', '5x', '10x', '15x', 'WHEEL'],
      symbols: [
        { k: 'GRD', i: '🦚', l: 'GARUDA', v: 6.0, w: 7 }, { k: 'RED', i: '♦️', l: 'RUBY', v: 3.8, w: 11 },
        { k: 'BLU', i: '🔷', l: 'SAPPHIRE', v: 2.8, w: 13 }, { k: 'GRN', i: '❇️', l: 'EMERALD', v: 2.2, w: 15 },
        { k: 'A', i: '🅰️', l: 'ACE', v: 1.4, w: 18 }, { k: 'K', i: '👑', l: 'KING', v: 1.1, w: 18 },
        { k: 'WILD', i: '🌟', l: 'WILD', v: 0, w: 6, wild: true }
      ],
      desc: '3×3 gemstone reel demo featuring a dedicated 4th Multiplier & Bonus Wheel reel.',
      rules: 'Align 3 gems across any row or diagonal. All wins are multiplied by the 4th reel (1x to 15x, or Bonus Wheel spin for up to 25x!).'
    },
    'super-ace-deluxe': {
      name: 'Super Ace Deluxe', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_card_cascade', p1: '#047857', p2: '#052e16', accent: '#fbbf24', cols: 5, rows: 4,
      bonusName: 'Deluxe Gold Cards → x2/x4/x6/x10 Ladder',
      ladders: [2, 4, 6, 10],
      symbols: [
        { k: 'A', i: '🂡', l: 'ACE', v: 4.5, w: 7 }, { k: 'K', i: '♛', l: 'ROYAL', v: 3.0, w: 9 },
        { k: 'Q', i: '💍', l: 'CROWN', v: 2.4, w: 11 }, { k: 'J', i: '🃏', l: 'JOKER', v: 1.9, w: 12 },
        { k: 'S', i: '♠️', l: 'SPADE', v: 1.1, w: 16 }, { k: 'H', i: '♥️', l: 'HEART', v: 1.0, w: 16 },
        { k: 'D', i: '♦️', l: 'DIAMOND', v: 0.9, w: 16 }, { k: 'C', i: '♣️', l: 'CLUB', v: 0.8, w: 17 },
        { k: 'WILD', i: '💫', l: 'DLX WILD', v: 0, w: 5, wild: true }, { k: 'SCAT', i: '🎁', l: 'BONUS', v: 0, w: 3, scatter: true }
      ],
      desc: 'Enhanced Deluxe card cascade demo with boosted x2→x4→x6→x10 multiplier ladder.',
      rules: 'Higher-volatility Deluxe edition of the card cascade mechanic. Every consecutive tumble climbs x2, x4, x6, up to x10! Land 3+ Bonus gifts for Free Spins.'
    },
    'wild-bounty-showdown': {
      name: 'Wild Bounty', prov: 'PG', provFull: 'PG Soft', cat: 'Slots',
      engine: 'slot_ways_cascade', p1: '#78350f', p2: '#1c1917', accent: '#f59e0b', cols: 5, rows: 3,
      ladders: [1, 2, 4, 8],
      bonusName: 'Outlaw Tumble → Doubling Multiplier',
      symbols: [
        { k: 'SHF', i: '🤠', l: 'OUTLAW', v: 4.5, w: 7 }, { k: 'REV', i: '🔫', l: 'PISTOL', v: 3.0, w: 10 },
        { k: 'HAT', i: '🎩', l: 'HAT', v: 2.2, w: 12 }, { k: 'BTL', i: '🥃', l: 'BOTTLE', v: 1.6, w: 14 },
        { k: 'A', i: '⭐', l: 'BADGE', v: 1.2, w: 16 }, { k: 'K', i: '💰', l: 'LOOT', v: 1.0, w: 17 },
        { k: 'Q', i: '🪙', l: 'COIN', v: 0.8, w: 18 }, { k: 'WILD', i: '🏅', l: 'GOLD W', v: 0, w: 5, wild: true },
        { k: 'SCAT', i: '📦', l: 'VAULT', v: 0, w: 3, scatter: true }
      ],
      desc: 'Wild-west bounty tumble demo with doubling multiplier chains and vault Free Spins.',
      rules: 'Match 3+ symbols across the frontier reels. Each cascade doubles the multiplier (x1→x2→x4→x8). 3+ Vault Scatters award 6 Free Spins.'
    },
    'circus-joker-4096': {
      name: 'Circus Joker 4096', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_ways_cascade', p1: '#6d28d9', p2: '#2e1065', accent: '#f472b6', cols: 6, rows: 4,
      ladders: [1, 2, 3, 5, 8],
      bonusName: 'Big Top 6-Reel Cascade + Joker Wilds',
      symbols: [
        { k: 'JKR', i: '🤡', l: 'JOKER', v: 5.0, w: 6 }, { k: 'TNT', i: '🎪', l: 'CIRCUS', v: 3.2, w: 9 },
        { k: 'LION', i: '🦁', l: 'LION', v: 2.4, w: 11 }, { k: 'BLN', i: '🎈', l: 'BALLOON', v: 1.6, w: 14 },
        { k: 'HRT', i: '♥️', l: 'HEART', v: 1.0, w: 16 }, { k: 'STR', i: '⭐', l: 'STAR', v: 0.9, w: 17 },
        { k: 'HAT', i: '🎩', l: 'MAGIC', v: 0.8, w: 17 }, { k: 'WILD', i: '🃏', l: 'WILD', v: 0, w: 5, wild: true },
        { k: 'SCAT', i: '🎟️', l: 'TICKET', v: 0, w: 3, scatter: true }
      ],
      desc: 'Wide 6×4 carnival cascade demo featuring Joker wilds and up to x8 Big Top combos.',
      rules: 'Win across 6 reels when 4+ matching carnival symbols connect. Consecutive tumbles climb up to x8, and 3+ Tickets launch Free Spins.'
    },
    'money-coming': {
      name: 'Money Coming', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_multiplier_reel', p1: '#166534', p2: '#052e16', accent: '#4ade80',
      multPool: ['1x', '2x', '5x', '10x', 'RESPIN', '20x'],
      symbols: [
        { k: '100', i: '💵', l: '100', v: 6.5, w: 8 }, { k: '50', i: '💰', l: '50', v: 4.0, w: 11 },
        { k: '10', i: '🪙', l: '10', v: 2.4, w: 16 }, { k: '5', i: '💎', l: 'BONUS', v: 1.6, w: 18 },
        { k: '0', i: '🟩', l: 'CASH', v: 1.0, w: 20 }, { k: 'WILD', i: '🏦', l: 'VAULT', v: 0, w: 5, wild: true }
      ],
      desc: 'Fast-action cash number reel demo with a special Multiplier & Respin bonus reel.',
      rules: 'Line up 3 matching cash symbols and multiply your payout with the special right-hand reel (up to 20x or instant FREE RESPIN).'
    },
    'treasures-of-aztec': {
      name: 'Treasures of Aztec', prov: 'PG', provFull: 'PG Soft', cat: 'Slots',
      engine: 'slot_ways_cascade', p1: '#115e59', p2: '#0f291e', accent: '#fbbf24', cols: 5, rows: 4,
      ladders: [1, 2, 3, 5, 8],
      bonusName: 'Pyramid Tumble + Ancient Free Spins',
      symbols: [
        { k: 'GLD', i: '🗿', l: 'TOTEM', v: 4.8, w: 7 }, { k: 'MSK', i: '🎭', l: 'IDOL', v: 3.1, w: 9 },
        { k: 'SNK', i: '🐍', l: 'SERPENT', v: 2.3, w: 11 }, { k: 'SUN', i: '☀️', l: 'AZTEC', v: 1.8, w: 13 },
        { k: 'EMR', i: '💚', l: 'GEM', v: 1.2, w: 15 }, { k: 'A', i: '🔺', l: 'STONE', v: 0.9, w: 16 },
        { k: 'K', i: '🪙', l: 'COIN', v: 0.8, w: 17 }, { k: 'WILD', i: '👑', l: 'WILD', v: 0, w: 4, wild: true },
        { k: 'SCAT', i: '🏛️', l: 'TEMPLE', v: 0, w: 3, scatter: true }
      ],
      desc: 'Ancient Aztec pyramid tumble demo with progressive cascade multipliers and Temple Free Spins.',
      rules: 'Every winning cluster collapses and triggers a new tumble with increasing multiplier x1→x2→x3→x5→x8. 3+ Temples grant Free Spins.'
    },
    'fortune-gems-3': {
      name: 'Fortune Gems 3', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_multiplier_reel', p1: '#581c87', p2: '#1e1b4b', accent: '#fde047',
      multPool: ['1x', '2x', '3x', '5x', '10x', '25x', 'WHEEL'],
      symbols: [
        { k: 'GRD', i: '🦁', l: 'LION', v: 6.5, w: 7 }, { k: 'PUR', i: '🔮', l: 'AMETHYST', v: 4.0, w: 11 },
        { k: 'RUB', i: '❤️‍🔥', l: 'RUBY', v: 3.0, w: 13 }, { k: 'SKY', i: '💎', l: 'CRYSTAL', v: 2.2, w: 15 },
        { k: 'A', i: '✨', l: 'STAR', v: 1.3, w: 18 }, { k: 'K', i: '👑', l: 'CROWN', v: 1.1, w: 18 },
        { k: 'WILD', i: '🌠', l: 'WILD', v: 0, w: 6, wild: true }
      ],
      desc: 'Royal purple 3rd edition gem reel demo with a high-peak 25x & Wheel multiplier reel.',
      rules: 'Match 3 gem symbols on any payline and apply the 4th reel boost (up to 25x or a Bonus Wheel spin!).'
    },
    'magic-ace-wild-lock': {
      name: 'Magic Ace Wild Lock', prov: 'JDB', provFull: 'JDB Gaming', cat: 'Slots',
      engine: 'slot_card_cascade', p1: '#1e3a8a', p2: '#0f172a', accent: '#38bdf8', cols: 5, rows: 4,
      bonusName: 'Magic Wild Lock + Blue Cascade Ladder',
      ladders: [1, 2, 4, 6],
      symbols: [
        { k: 'A', i: '🂡', l: 'MAGIC A', v: 4.2, w: 7 }, { k: 'WND', i: '🪄', l: 'WAND', v: 3.0, w: 9 },
        { k: 'ORB', i: '🔮', l: 'ORB', v: 2.3, w: 11 }, { k: 'K', i: '🎩', l: 'HAT', v: 1.8, w: 12 },
        { k: 'S', i: '♠️', l: 'SPADE', v: 1.1, w: 16 }, { k: 'C', i: '♣️', l: 'CLUB', v: 0.9, w: 17 },
        { k: 'D', i: '♦️', l: 'DIAMOND', v: 0.9, w: 17 }, { k: 'WILD', i: '⚡', l: 'LOCK W', v: 0, w: 5, wild: true },
        { k: 'SCAT', i: '⭐', l: 'STAR', v: 0, w: 3, scatter: true }
      ],
      desc: 'Mystical Wild-Lock card cascade demo where magic wilds boost consecutive combos.',
      rules: 'Match cards across reels to climb x1→x2→x4→x6. Gold-bordered cards lock as Magic Wilds on the next tumble!'
    },
    'money-coming-expanded-bets': {
      name: 'Money Coming Exp', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_multiplier_reel', p1: '#065f46', p2: '#052e16', accent: '#a3e635',
      multPool: ['2x', '3x', '5x', '10x', '25x', 'RESPIN'],
      symbols: [
        { k: 'EXP', i: '💸', l: 'MEGA', v: 7.0, w: 7 }, { k: 'BAG', i: '💰', l: 'BAG', v: 4.2, w: 11 },
        { k: 'GLD', i: '🪙', l: 'GOLD', v: 2.5, w: 15 }, { k: 'GEM', i: '❇️', l: 'JADE', v: 1.8, w: 18 },
        { k: 'STK', i: '💳', l: 'BONUS', v: 1.1, w: 20 }, { k: 'WILD', i: '🏦', l: 'BANK', v: 0, w: 5, wild: true }
      ],
      desc: 'Expanded-bets edition of the cash reel demo with higher minimum multiplier odds.',
      rules: 'Win line payouts boosted by the expanded 4th reel starting at 2x up to 25x or an automatic FREE RESPIN.'
    },
    'super-elements': {
      name: 'Super Elements', prov: 'FC', provFull: 'Fa Chai Gaming', cat: 'Slots',
      engine: 'slot_cluster_feature', p1: '#0369a1', p2: '#1e1b4b', accent: '#38bdf8', cols: 5, rows: 4,
      bonusName: 'Elemental Surge Meter → 4x Burst',
      symbols: [
        { k: 'FIR', i: '🔥', l: 'FIRE', v: 4.0, w: 9 }, { k: 'WTR', i: '💧', l: 'WATER', v: 3.2, w: 11 },
        { k: 'THN', i: '⚡', l: 'STORM', v: 2.6, w: 12 }, { k: 'WND', i: '🌪️', l: 'WIND', v: 1.9, w: 14 },
        { k: 'ICE', i: '❄️', l: 'FROST', v: 1.3, w: 15 }, { k: 'ERT', i: '🌿', l: 'EARTH', v: 1.0, w: 16 },
        { k: 'SUN', i: '☀️', l: 'SOLAR', v: 0.9, w: 16 }, { k: 'WILD', i: '🌀', l: 'SURGE', v: 0, w: 5, wild: true }
      ],
      desc: 'Elemental power cluster demo charging Fire, Water, Storm & Wind surges.',
      rules: 'Match 4+ elemental orbs to win and fill the Surge Gauge. A full gauge unleashes an Elemental x3–x4 multiplier strike.'
    },
    'crazy-777': {
      name: 'Crazy 777', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_classic_3reel', p1: '#312e81', p2: '#1e1b4b', accent: '#f43f5e',
      bonusReel: ['—', 'x2', 'x5', 'x10', 'RESPIN', '+5x'],
      symbols: [
        { k: '777', i: '7️⃣', l: 'CRAZY 7', v: 12.0, w: 6 }, { k: 'R7', i: '🔴', l: 'RED 7', v: 6.0, w: 11 },
        { k: 'BAR3', i: '🟨', l: '3-BAR', v: 4.0, w: 14 }, { k: 'BAR2', i: '🟦', l: '2-BAR', v: 2.5, w: 17 },
        { k: 'BAR1', i: '⬜', l: 'BAR', v: 1.5, w: 20 }, { k: 'CHR', i: '🍒', l: 'CHERRY', v: 1.2, w: 22 }
      ],
      desc: 'Signature Row 5, Column 3 JILI 3-reel neon stepper demo with a Crazy 4th Bonus Reel!',
      rules: 'Spin the 3 classic stepper reels! Matching 3 symbols pays the paytable, while the 4th Special Reel adds x2, x5, x10, +5x bonus, or an instant RESPIN.'
    },
    'fortune-gems': {
      name: 'Fortune Gems', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_multiplier_reel', p1: '#92400e', p2: '#062819', accent: '#facc15',
      multPool: ['1x', '2x', '3x', '5x', '10x', '15x'],
      symbols: [
        { k: 'GRD', i: '🦅', l: 'BIRD', v: 5.5, w: 8 }, { k: 'RED', i: '♦️', l: 'RUBY', v: 3.5, w: 12 },
        { k: 'BLU', i: '🔷', l: 'BLUE', v: 2.5, w: 14 }, { k: 'GRN', i: '🟢', l: 'GREEN', v: 2.0, w: 16 },
        { k: 'A', i: '🅰️', l: 'ACE', v: 1.3, w: 18 }, { k: 'K', i: '👑', l: 'KING', v: 1.0, w: 18 },
        { k: 'WILD', i: '✨', l: 'WILD', v: 0, w: 5, wild: true }
      ],
      desc: 'Original classic 3×3 gem reel demo with a golden 4th multiplier reel.',
      rules: 'Match 3 identical symbols horizontally or diagonally. Every winning line is boosted by the 4th reel multiplier (1x–15x).'
    },
    'anubis-wrath': {
      name: 'Anubis Wrath', prov: 'PG', provFull: 'PG Soft', cat: 'Slots',
      engine: 'slot_ways_cascade', p1: '#334155', p2: '#0f172a', accent: '#eab308', cols: 5, rows: 4,
      ladders: [1, 2, 3, 6, 10],
      bonusName: 'Tomb Cascade + Jackal Multiplier',
      symbols: [
        { k: 'ANB', i: '🐺', l: 'ANUBIS', v: 4.8, w: 7 }, { k: 'ANK', i: '☥', l: 'ANKH', v: 3.2, w: 9 },
        { k: 'EYE', i: '👁️', l: 'HORUS', v: 2.5, w: 11 }, { k: 'SCB', i: '🪲', l: 'SCARAB', v: 1.7, w: 14 },
        { k: 'CAT', i: '🐈', l: 'BASTET', v: 1.2, w: 15 }, { k: 'A', i: '🏺', l: 'URN', v: 0.9, w: 17 },
        { k: 'K', i: '📜', l: 'SCROLL', v: 0.8, w: 17 }, { k: 'WILD', i: '🌞', l: 'RA WILD', v: 0, w: 4, wild: true },
        { k: 'SCAT', i: '🔺', l: 'PYRAMID', v: 0, w: 3, scatter: true }
      ],
      desc: 'Egyptian tomb cascade demo featuring rising Wrath multipliers up to x10.',
      rules: 'Connect 4+ matching tomb relics for tumble wins. Multipliers climb x1→x2→x3→x6→x10 on consecutive cascades.'
    },
    'god-smash': {
      name: 'God Smash', prov: 'OCTOPLAY', provFull: 'Octoplay', cat: 'Slots',
      engine: 'slot_cluster_feature', p1: '#7c2d12', p2: '#172554', accent: '#fb923c', cols: 5, rows: 4,
      bonusName: 'Titan Hammer Charge → Smash Burst',
      symbols: [
        { k: 'HMR', i: '🔨', l: 'HAMMER', v: 4.6, w: 7 }, { k: 'BLT', i: '⚡', l: 'BOLT', v: 3.4, w: 9 },
        { k: 'SHD', i: '🛡️', l: 'SHIELD', v: 2.4, w: 11 }, { k: 'HLM', i: '🪖', l: 'HELM', v: 1.8, w: 13 },
        { k: 'AXE', i: '🪓', l: 'AXE', v: 1.3, w: 15 }, { k: 'RN1', i: '🔶', l: 'RUNE', v: 1.0, w: 16 },
        { k: 'RN2', i: '🔷', l: 'SIGIL', v: 0.8, w: 17 }, { k: 'WILD', i: '💥', l: 'SMASH', v: 0, w: 5, wild: true }
      ],
      desc: 'Mythic titan hammer smash demo with a charging rage meter for big combo multipliers.',
      rules: 'Cluster 4+ mythic icons to power the Smash Meter. Full charge triggers a Thunder Smash multiplier burst!'
    },
    'mermaids-treasure': {
      name: "Mermaid's Treasure", prov: 'PP', provFull: 'Pragmatic Play', cat: 'Fish',
      engine: 'fish', p1: '#0e7490', p2: '#082f49', accent: '#38bdf8',
      bgTop: '#0369a1', bgBot: '#082f49', cannonColor: '#facc15',
      targets: [
        { n: 'Clam', i: '🐚', m: 2, r: 16, s: 1.2 }, { n: 'Fish', i: '🐠', m: 3, r: 18, s: 1.5 },
        { n: 'Turtle', i: '🐢', m: 5, r: 22, s: 0.9 }, { n: 'Octopus', i: '🐙', m: 8, r: 22, s: 1.4 },
        { n: 'Shark', i: '🦈', m: 15, r: 28, s: 2.0 }, { n: 'Mermaid', i: '🧜‍♀️', m: 30, r: 30, s: 1.1 }
      ],
      bonusName: 'Aim & Shoot Cannon • Boss Mermaid 30x',
      desc: 'Interactive underwater treasure shooting arcade. Aim and catch sea creatures for instant demo points!',
      rules: 'Tap or click anywhere on the ocean canvas to fire your cannon. Each shot deducts your selected bet. Bigger targets carry higher multipliers (up to 30x Mermaid Boss!).'
    },
    'wild-bandito': {
      name: 'Wild Bandito', prov: 'PG', provFull: 'PG Soft', cat: 'Slots',
      engine: 'slot_ways_cascade', p1: '#7e22ce', p2: '#1e1b4b', accent: '#fb923c', cols: 5, rows: 4,
      ladders: [1, 2, 3, 5],
      bonusName: 'Fiesta Cascade + Skull Free Spins',
      symbols: [
        { k: 'BND', i: '💀', l: 'SKULL', v: 4.4, w: 7 }, { k: 'GTR', i: '🎸', l: 'GUITAR', v: 3.0, w: 10 },
        { k: 'CHT', i: '🌮', l: 'FIESTA', v: 2.1, w: 12 }, { k: 'MRC', i: '🪇', l: 'MARACA', v: 1.6, w: 14 },
        { k: 'CHP', i: '🌶️', l: 'CHILI', v: 1.1, w: 16 }, { k: 'K', i: '🎩', l: 'HAT', v: 0.9, w: 17 },
        { k: 'Q', i: '🪙', l: 'PESO', v: 0.8, w: 17 }, { k: 'WILD', i: '🎭', l: 'WILD', v: 0, w: 5, wild: true },
        { k: 'SCAT', i: '🎺', l: 'BONUS', v: 0, w: 3, scatter: true }
      ],
      desc: 'Mariachi fiesta cascade demo with golden skull wilds and progressive tumble multipliers.',
      rules: 'Match 4+ fiesta symbols across the 5×4 board to trigger cascades up to x5. 3+ Trumpets launch Free Spins.'
    },
    '777-classic': {
      name: '777 Classic', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_classic_3reel', p1: '#b45309', p2: '#450a0a', accent: '#fde047',
      bonusReel: ['—', 'x2', 'x3', 'x5', 'RESPIN', 'x7'],
      symbols: [
        { k: '777', i: '7️⃣', l: 'GOLD 7', v: 14.0, w: 5 }, { k: 'DIA', i: '💎', l: 'DIAMOND', v: 7.0, w: 10 },
        { k: 'BEL', i: '🔔', l: 'BELL', v: 4.0, w: 14 }, { k: 'BAR', i: '🪙', l: 'BAR', v: 2.5, w: 17 },
        { k: 'LMN', i: '🍋', l: 'LEMON', v: 1.5, w: 20 }, { k: 'CHR', i: '🍒', l: 'CHERRY', v: 1.2, w: 22 }
      ],
      desc: 'Vintage golden 3-reel fruit & 7s stepper slot demo with a classic multiplier side reel.',
      rules: 'Hit 3 matching symbols on the classic reels. The 4th golden reel multiplies any win up to x7 or triggers a bonus RESPIN.'
    },
    'fortune-coins': {
      name: 'Fortune Coins', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_cluster_feature', p1: '#991b1b', p2: '#451a03', accent: '#facc15', cols: 5, rows: 3,
      bonusName: 'Golden Coin Collector → Bonus Burst',
      symbols: [
        { k: 'LCK', i: '🪙', l: 'COIN', v: 4.5, w: 9 }, { k: 'DRG', i: '🐉', l: 'DRAGON', v: 3.6, w: 8 },
        { k: 'ING', i: '🥇', l: 'INGOT', v: 2.5, w: 12 }, { k: 'PKT', i: '🧧', l: 'ENVELOPE', v: 1.8, w: 14 },
        { k: 'LNT', i: '🏮', l: 'LANTERN', v: 1.3, w: 15 }, { k: 'BMB', i: '🧨', l: 'FIRECRK', v: 1.0, w: 16 },
        { k: 'LOT', i: '🪷', l: 'LOTUS', v: 0.9, w: 16 }, { k: 'WILD', i: '🌟', l: 'FORTUNE', v: 0, w: 5, wild: true }
      ],
      desc: 'Lucky crimson coin collector demo with Prosperity Meter bonus blasts.',
      rules: 'Match 4+ lucky symbols to win and collect Prosperity charge. Full charge triggers a Golden Coin multiplier boost!'
    },
    'pinata-wins': {
      name: 'Pinata Wins', prov: 'PG', provFull: 'PG Soft', cat: 'Slots',
      engine: 'slot_ways_cascade', p1: '#be185d', p2: '#3b0764', accent: '#fde047', cols: 5, rows: 4,
      ladders: [1, 2, 3, 5, 8],
      bonusName: 'Pinata Burst Tumble + Candy Free Spins',
      symbols: [
        { k: 'PIN', i: '🪅', l: 'PINATA', v: 4.8, w: 7 }, { k: 'CND', i: '🍬', l: 'CANDY', v: 3.0, w: 10 },
        { k: 'CKE', i: '🧁', l: 'CAKE', v: 2.2, w: 12 }, { k: 'STR', i: '🌟', l: 'STAR', v: 1.6, w: 14 },
        { k: 'CON', i: '🎊', l: 'PARTY', v: 1.1, w: 16 }, { k: 'LMP', i: '🍭', l: 'POP', v: 0.9, w: 17 },
        { k: 'RBN', i: '🎀', l: 'RIBBON', v: 0.8, w: 17 }, { k: 'WILD', i: '🎉', l: 'WILD', v: 0, w: 5, wild: true },
        { k: 'SCAT', i: '🎁', l: 'GIFT', v: 0, w: 3, scatter: true }
      ],
      desc: 'Vibrant carnival pinata tumble demo packed with escalating candy multipliers.',
      rules: 'Burst clusters of 4+ treats to climb the multiplier ladder up to x8. Land 3+ Gifts for bonus Free Spins.'
    },
    'funky-time': {
      name: 'Funky Time', prov: 'EVO', provFull: 'Evolution', cat: 'Live',
      engine: 'wheel', p1: '#6b21a8', p2: '#1e1b4b', accent: '#f472b6',
      bonusName: 'Disco Prize Wheel + Bonus Multiplier Spin',
      segments: [
        { id: '1', label: '1', mult: 2, color: '#3b82f6', count: 8 },
        { id: '2', label: '2', mult: 3, color: '#22c55e', count: 5 },
        { id: '5', label: '5', mult: 6, color: '#f59e0b', count: 3 },
        { id: '10', label: '10', mult: 12, color: '#ec4899', count: 2 },
        { id: 'DISCO', label: 'DISCO', mult: 20, color: '#9333ea', count: 1 }
      ],
      desc: 'Retro disco live-show prize wheel demo with glowing wedges and a 20x DISCO bonus slot.',
      rules: 'Pick a wheel segment (1, 2, 5, 10 or DISCO Bonus) and spin! If the pointer lands on your pick, you win Bet × Multiplier (DISCO triggers a bonus extra boost).'
    },
    'fruity-bonanza': {
      name: 'Fruity Bonanza', prov: 'JDB', provFull: 'JDB Gaming', cat: 'Slots',
      engine: 'slot_ways_cascade', p1: '#7e22ce', p2: '#0c4a6e', accent: '#86efac', cols: 5, rows: 4,
      ladders: [1, 2, 4, 6, 10],
      bonusName: 'Sweet Fruit Tumble + x10 Cascade',
      symbols: [
        { k: 'WM', i: '🍉', l: 'MELON', v: 4.5, w: 7 }, { k: 'GRP', i: '🍇', l: 'GRAPE', v: 3.1, w: 10 },
        { k: 'STR', i: '🍓', l: 'BERRY', v: 2.3, w: 12 }, { k: 'ORG', i: '🍊', l: 'ORANGE', v: 1.6, w: 14 },
        { k: 'PNE', i: '🍍', l: 'PINE', v: 1.2, w: 15 }, { k: 'LMN', i: '🍋', l: 'LEMON', v: 0.9, w: 16 },
        { k: 'APL', i: '🍏', l: 'APPLE', v: 0.8, w: 17 }, { k: 'WILD', i: '🌈', l: 'WILD', v: 0, w: 4, wild: true },
        { k: 'SCAT', i: '🍭', l: 'BONANZA', v: 0, w: 3, scatter: true }
      ],
      desc: 'Juicy fruit cascade demo with tumbling wins and rainbow wild multiplier climbs.',
      rules: 'Match 4+ fruits anywhere on the grid for tumbling payouts climbing up to x10! 3+ Lollipops launch Free Spins.'
    },
    'mega-wheel': {
      name: 'Mega Wheel', prov: 'PP', provFull: 'Pragmatic Play', cat: 'Live',
      engine: 'wheel', p1: '#9a3412', p2: '#172554', accent: '#facc15',
      bonusName: 'Mega Number Wheel + Lucky Boost',
      segments: [
        { id: '1', label: '1', mult: 2, color: '#eab308', count: 7 },
        { id: '2', label: '2', mult: 3, color: '#2563eb', count: 5 },
        { id: '5', label: '5', mult: 6, color: '#16a34a', count: 3 },
        { id: '8', label: '8', mult: 9, color: '#dc2626', count: 2 },
        { id: '40', label: 'MEGA', mult: 25, color: '#9333ea', count: 1 }
      ],
      desc: 'Bright game-show Mega Wheel demo featuring instant lucky multiplier boosts up to 25x.',
      rules: 'Select your target number (1, 2, 5, 8 or MEGA) and spin the wheel. Landing on your number pays Bet × Multiplier.'
    },
    'super-ace-ii': {
      name: 'Super Ace II', prov: 'JILI', provFull: 'JILI Games', cat: 'Slots',
      engine: 'slot_card_cascade', p1: '#14532d', p2: '#052e16', accent: '#fbbf24', cols: 5, rows: 4,
      bonusName: 'Ace II Dual Wilds + x1/x3/x5/x8 Ladder',
      ladders: [1, 3, 5, 8],
      symbols: [
        { k: 'A', i: '🂡', l: 'ACE II', v: 4.8, w: 7 }, { k: 'K', i: '👑', l: 'KING', v: 3.1, w: 9 },
        { k: 'Q', i: '💎', l: 'QUEEN', v: 2.3, w: 11 }, { k: 'J', i: '🃏', l: 'JACK', v: 1.8, w: 12 },
        { k: 'S', i: '♠️', l: 'SPADE', v: 1.1, w: 16 }, { k: 'H', i: '♥️', l: 'HEART', v: 1.0, w: 16 },
        { k: 'D', i: '♦️', l: 'DIAMOND', v: 0.9, w: 16 }, { k: 'C', i: '♣️', l: 'CLUB', v: 0.8, w: 17 },
        { k: 'WILD', i: '🔥', l: 'GOLD W', v: 0, w: 5, wild: true }, { k: 'SCAT', i: '🪙', l: 'FREE', v: 0, w: 3, scatter: true }
      ],
      desc: 'Sequel card-cascade demo with boosted x1→x3→x5→x8 multiplier steps and extra Wilds.',
      rules: 'Chain card wins together to climb x1, x3, x5, up to x8! Golden Ace cards turn into WILD on consecutive cascades.'
    },
    'crazy-time': {
      name: 'Crazy Time', prov: 'EVO', provFull: 'Evolution', cat: 'Live',
      engine: 'wheel', p1: '#0f766e', p2: '#450a0a', accent: '#fde047',
      bonusName: 'Top Slot Wheel + Crazy Bonus Round',
      segments: [
        { id: '1', label: '1', mult: 2, color: '#0ea5e9', count: 7 },
        { id: '2', label: '2', mult: 3, color: '#facc15', count: 5 },
        { id: '5', label: '5', mult: 6, color: '#ec4899', count: 3 },
        { id: 'COIN', label: 'FLIP', mult: 10, color: '#16a34a', count: 2 },
        { id: 'CRAZY', label: 'CRAZY', mult: 30, color: '#ef4444', count: 1 }
      ],
      desc: 'Colorful carnival wheel show demo with FLIP and 30x CRAZY bonus wedges.',
      rules: 'Choose 1, 2, 5, FLIP, or CRAZY and spin the carnival wheel. Winning rounds pay Bet × Wedge Multiplier!'
    },
    'fortune-koi': {
      name: 'Fortune Koi', prov: 'FC', provFull: 'Fa Chai Gaming', cat: 'Fish',
      engine: 'fish', p1: '#b45309', p2: '#064e3b', accent: '#fde047',
      bgTop: '#065f46', bgBot: '#042f2e', cannonColor: '#fb923c',
      targets: [
        { n: 'Lotus', i: '🪷', m: 2, r: 16, s: 1.0 }, { n: 'Carp', i: '🐟', m: 3, r: 18, s: 1.5 },
        { n: 'Goldfish', i: '🐡', m: 5, r: 21, s: 1.3 }, { n: 'Koi', i: '🐠', m: 10, r: 24, s: 1.8 },
        { n: 'Dragon', i: '🐉', m: 25, r: 30, s: 1.4 }, { n: 'Gold Koi', i: '✨', m: 35, r: 28, s: 1.2 }
      ],
      bonusName: 'Koi Pond Cannon • Golden Koi 35x',
      desc: 'Golden jade koi pond arcade demo. Catch lucky koi and dragon bosses for virtual rewards.',
      rules: 'Aim and tap the pond canvas to shoot pearls at swimming koi. Each shot uses your selected cannon power bet and rewards instant multiplier hits.'
    },
    'flyx': {
      name: 'FlyX', prov: 'GG', provFull: 'Games Global / Buck Stakes', cat: 'Crash',
      engine: 'crash', p1: '#18181b', p2: '#450a0a', accent: '#f97316',
      craft: '🚀', craftColor: '#f97316', trailColor: 'rgba(249,115,22,0.32)', speedRate: 0.165, maxCap: 75,
      bonusName: 'High-Speed Rocket Multiplier + Auto Exit',
      desc: 'Fast neon rocket crash demo with steeper flight acceleration and auto-cashout.',
      rules: 'Set your bet and optional auto-cashout target, then launch the rocket. Cash out before it explodes to claim your virtual win.'
    },
    'high-flyer': {
      name: 'High Flyer', prov: 'PP', provFull: 'Pragmatic Play', cat: 'Crash',
      engine: 'crash', p1: '#0c4a6e', p2: '#082f49', accent: '#38bdf8',
      craft: '🛩️', craftColor: '#38bdf8', trailColor: 'rgba(56,189,248,0.3)', speedRate: 0.135, maxCap: 50,
      bonusName: 'Cloud Jet Curve + Instant Cashout',
      desc: 'Smooth sky-blue prop jet crash demo featuring calm climb pacing and live round history.',
      rules: 'Launch the High Flyer jet and watch the multiplier soar. Hit CASH OUT anytime before the flight ends to bank virtual points.'
    },
    'lucky-neko': {
      name: 'Lucky Neko', prov: 'PG', provFull: 'PG Soft', cat: 'Slots',
      engine: 'slot_ways_cascade', p1: '#be123c', p2: '#450a0a', accent: '#fde047', cols: 5, rows: 4,
      ladders: [1, 2, 4, 6, 8],
      bonusName: 'Maneki-Neko Cat Cascade + Free Spins',
      symbols: [
        { k: 'CAT', i: '🐱', l: 'NEKO', v: 4.6, w: 7 }, { k: 'SUS', i: '🍣', l: 'SUSHI', v: 3.0, w: 10 },
        { k: 'LNT', i: '🏮', l: 'LANTERN', v: 2.2, w: 12 }, { k: 'FAN', i: '🪭', l: 'FAN', v: 1.7, w: 14 },
        { k: 'DRM', i: '🥁', l: 'DRUM', v: 1.2, w: 15 }, { k: 'FLR', i: '🌸', l: 'SAKURA', v: 0.9, w: 16 },
        { k: 'CON', i: '🪙', l: 'YEN', v: 0.8, w: 17 }, { k: 'WILD', i: '😺', l: 'WILD', v: 0, w: 5, wild: true },
        { k: 'SCAT', i: '⛩️', l: 'SHRINE', v: 0, w: 3, scatter: true }
      ],
      desc: 'Lucky Japanese cat cascade demo with booming sakura tumble multipliers up to x8.',
      rules: 'Match 4+ lucky icons to trigger tumbling wins with rising x1→x2→x4→x6→x8 multiplier! 3+ Shrines award Free Spins.'
    },
    'royal-ace': {
      name: 'Royal Ace', prov: 'YB', provFull: 'Yellow Bat', cat: 'Poker',
      engine: 'poker', pokerMode: 'video_poker', p1: '#1e293b', p2: '#0f172a', accent: '#facc15',
      bonusName: '5-Card Jacks-or-Better • Hold & Draw',
      desc: 'Interactive 5-card Jacks-or-Better video poker demo with Hold, Draw & full hand paytable.',
      rules: 'Tap DEAL for 5 cards. Tap any cards you want to HOLD, then tap DRAW to replace the rest. Jacks or Better pays up to 100x Royal Flush!'
    },
    'poker-kingdom-win': {
      name: 'Poker Kingdom Win', prov: 'PG', provFull: 'PG Soft', cat: 'Poker',
      engine: 'poker', pokerMode: 'kingdom_3card', p1: '#7f1d1d', p2: '#052e16', accent: '#fde047',
      bonusName: '3-Card Kingdom Showdown vs Dealer',
      desc: 'Royal 3-card showdown poker demo! Beat the Dealer hand with Flush, Straight or Three-of-a-Kind bonuses.',
      rules: 'Tap DEAL to receive 3 cards face-up against the Dealer. Choose PLAY to challenge the Dealer (win 2x + hand bonus) or FOLD to forfeit half.'
    },
    'ocean-king-fish': {
      name: 'Ocean King Fish', prov: 'JILI', provFull: 'JILI Games', cat: 'Fish',
      engine: 'fish', p1: '#0c4a6e', p2: '#021324', accent: '#22d3ee',
      bgTop: '#0284c7', bgBot: '#041e38', cannonColor: '#22d3ee',
      targets: [
        { n: 'Crab', i: '🦀', m: 2, r: 16, s: 1.3 }, { n: 'Clown', i: '🐠', m: 3, r: 17, s: 1.6 },
        { n: 'Jelly', i: '🪼', m: 6, r: 21, s: 1.1 }, { n: 'Squid', i: '🦑', m: 9, r: 23, s: 1.7 },
        { n: 'Whale', i: '🐋', m: 18, r: 30, s: 1.3 }, { n: 'King', i: '👑', m: 40, r: 29, s: 1.1 }
      ],
      bonusName: 'Deep-Sea Cannon • Ocean King 40x Boss',
      desc: 'Classic deep-sea Ocean King shooting arcade demo with whale & royal boss targets.',
      rules: 'Tap/click targets to fire laser shells from the bottom cannon. Higher-multiplier bosses take extra skill and reward up to 40x!'
    },
    'bd-sportsbook': {
      name: 'BD Sportsbook', prov: 'SABA', provFull: 'SABA Sports', cat: 'Sports',
      engine: 'sports', p1: '#166534', p2: '#052e16', accent: '#4ade80',
      bonusName: 'Virtual Cricket • Football • Kabaddi Odds',
      desc: 'Interactive virtual sportsbook demo with live-style odds board, bet slip & instant match simulation.',
      rules: 'Select any market odds (Home / Draw / Away) from Cricket, Football, or Kabaddi virtual matches. Set your virtual stake and tap PLACE BET to simulate the match!'
    },
    'lucky-lottery-06': {
      name: 'Lucky Lottery 06', prov: 'QQKK', provFull: 'QQKK', cat: 'Lottery',
      engine: 'lottery', p1: '#0a3d24', p2: '#041a10', accent: '#facc15',
      bonusName: 'Pick 6 of 36 or Quick Pick + Live Ball Draw',
      desc: 'Official QQKK 6/36 virtual lottery draw demo with animated numbered balls and tiered prizes.',
      rules: 'Pick 6 lucky numbers from 1–36 (or press Quick Pick), set your ticket bet, and tap DRAW! Match 2+ balls to win up to 100x.'
    },
    'arena-cockfight': {
      name: 'Arena Cockfight', prov: 'SV388', provFull: 'SV388', cat: 'Cockfight',
      engine: 'cockfight', p1: '#991b1b', p2: '#1c0f08', accent: '#facc15',
      bonusName: 'Meron (Red) vs Wala (Blue) vs Draw (BDD)',
      desc: 'Virtual arena duel demo featuring Meron, Wala & Draw odds, live bout bar & result bead road.',
      rules: 'Choose Meron (Red 1.92x), Wala (Blue 1.95x), or Draw (BDD 7.0x), set your virtual bet, and tap START BOUT to simulate the match!'
    }
  };

  /* Helper functions */
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function fmt(n) {
    var num = Number(n) || 0;
    return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function round2(n) { return Math.round((Number(n) || 0) * 100) / 100; }
  function secureRandom() {
    try {
      var g = typeof crypto !== 'undefined' ? crypto : (root && root.crypto ? root.crypto : null);
      if (g && typeof g.getRandomValues === 'function') {
        var buf = new Uint32Array(1);
        g.getRandomValues(buf);
        return buf[0] / 4294967296;
      }
    } catch (e) {}
    // Fallback only for stripped environments without Web Crypto
    return (Date.now() % 100000) / 100000;
  }
  function makeRoundHash(slug, seed, nonce) {
    var raw = String(slug || 'qqkk') + ':' + String(seed || '') + ':' + String(nonce || 0) + ':' + Date.now();
    var h1 = 0x811c9dc5;
    var h2 = 0x01000193;
    for (var i = 0; i < raw.length; i++) {
      var c = raw.charCodeAt(i);
      h1 ^= c; h1 = Math.imul(h1, 0x01000193) >>> 0;
      h2 ^= (c + i); h2 = Math.imul(h2, 0x85ebca6b) >>> 0;
    }
    return ('00000000' + h1.toString(16)).slice(-8) + ('00000000' + h2.toString(16)).slice(-8);
  }
  function rand(min, max) { return min + secureRandom() * (max - min); }
  function randInt(min, max) { return Math.floor(secureRandom() * (max - min + 1)) + min; }
  function weightedPick(items) {
    var total = 0;
    for (var i = 0; i < items.length; i++) total += (items[i].w || 1);
    var r = secureRandom() * total;
    for (var j = 0; j < items.length; j++) {
      r -= (items[j].w || 1);
      if (r <= 0) return items[j];
    }
    return items[items.length - 1];
  }
  function isSafeHttpsUrl(u) {
    return typeof u === 'string' && /^https:\/\/[^\s]+$/i.test(u.trim());
  }

  /* Procedural Web Audio API SFX (engine-specific sound profiles) */
  function createAudio() {
    var ctx = null;
    var enabled = true;
    var audioProfile = 'slot';
    try { enabled = localStorage.getItem(LS_SOUND_KEY) !== '0'; } catch (e) {}
    function ensure() {
      if (!enabled) return null;
      try {
        if (!ctx) {
          var AC = root.AudioContext || root.webkitAudioContext;
          if (!AC) return null;
          ctx = new AC();
        }
        if (ctx.state === 'suspended') ctx.resume();
      } catch (e) { return null; }
      return ctx;
    }
    function tone(freq, dur, type, vol, endFreq) {
      var c = ensure();
      if (!c) return;
      try {
        var o = c.createOscillator();
        var g = c.createGain();
        o.type = type || 'sine';
        o.frequency.setValueAtTime(freq, c.currentTime);
        if (endFreq) o.frequency.exponentialRampToValueAtTime(endFreq, c.currentTime + dur);
        g.gain.setValueAtTime(vol || 0.08, c.currentTime);
        g.gain.exponentialRampToValueAtTime(0.001, c.currentTime + dur);
        o.connect(g); g.connect(c.destination);
        o.start(); o.stop(c.currentTime + dur);
      } catch (e) {}
    }
    return {
      isOn: function () { return enabled; },
      setProfile: function (engineName) { audioProfile = String(engineName || 'slot').toLowerCase(); },
      getProfile: function () { return audioProfile; },
      toggle: function () {
        enabled = !enabled;
        try { localStorage.setItem(LS_SOUND_KEY, enabled ? '1' : '0'); } catch (e) {}
        if (enabled) tone(580, 0.09, 'triangle', 0.07, 740);
        return enabled;
      },
      click: function () { tone(440, 0.045, 'triangle', 0.05); },
      spin: function () {
        if (audioProfile === 'crash') { tone(180, 0.24, 'sawtooth', 0.04, 620); }
        else if (audioProfile === 'fish') { tone(360, 0.09, 'sine', 0.045, 720); }
        else if (audioProfile === 'wheel') { tone(320, 0.14, 'triangle', 0.05, 580); }
        else if (audioProfile === 'poker') { tone(520, 0.045, 'square', 0.03, 280); setTimeout(function () { tone(600, 0.045, 'triangle', 0.035, 340); }, 55); }
        else if (audioProfile === 'sports') { tone(1650, 0.08, 'sine', 0.045, 1950); setTimeout(function () { tone(1750, 0.11, 'sine', 0.045, 2050); }, 95); }
        else if (audioProfile === 'lottery') { tone(480, 0.07, 'sine', 0.05, 860); }
        else if (audioProfile === 'cockfight') { tone(310, 0.2, 'triangle', 0.07, 290); setTimeout(function () { tone(620, 0.18, 'sine', 0.05, 590); }, 90); }
        else { tone(260, 0.11, 'sawtooth', 0.032, 490); setTimeout(function () { tone(340, 0.08, 'triangle', 0.028, 520); }, 70); }
      },
      win: function () {
        var base = audioProfile === 'crash' ? 660 : (audioProfile === 'fish' ? 740 : 523);
        tone(base, 0.12, 'triangle', 0.08);
        setTimeout(function () { tone(Math.round(base * 1.25), 0.12, 'triangle', 0.08); }, 85);
        setTimeout(function () { tone(Math.round(base * 1.5), 0.24, 'triangle', 0.09); }, 170);
      },
      bigWin: function () {
        var notes = audioProfile === 'cockfight' ? [392, 523, 659, 784, 1046] : [523, 659, 784, 1046];
        notes.forEach(function (f, i) {
          setTimeout(function () { tone(f, 0.22, 'triangle', 0.1); }, i * 85);
        });
      },
      lose: function () { tone(210, 0.18, 'sine', 0.055, 130); },
      shoot: function () {
        if (audioProfile === 'fish') { tone(820, 0.05, 'sine', 0.035, 320); }
        else { tone(680, 0.06, 'square', 0.03, 210); }
      },
      pop: function () { tone(740, 0.08, 'sine', 0.06, 980); },
      crash: function () { tone(190, 0.35, 'sawtooth', 0.1, 55); },
      tick: function () { tone(audioProfile === 'wheel' ? 1050 : 900, 0.02, 'square', 0.025); }
    };
  }

  /* Safe Background URL check (https:// or safe relative assets/ path only) */
  function isSafeBgUrl(url) {
    var s = String(url || '').trim();
    if (!s) return false;
    if (/^https:\/\/[^\s"'<>]+$/i.test(s)) return true;
    if (/^\.?\/?assets\/[a-zA-Z0-9._\-\/]+$/.test(s) && s.indexOf('..') === -1) return true;
    return false;
  }

  function makeRequestId(prefix) {
    var r = Math.floor(secureRandom() * 0xffffffff).toString(36).slice(0, 8);
    var cleanPrefix = String(prefix || 'qdg').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 24);
    return cleanPrefix + '-' + Date.now().toString(36) + '-' + r;
  }

  /* Isolated Game Wallet Adapter:
   * - 'server': PHP/MySQL api/demo.php session ledger (PTS — never mutates real BDT deposit balance!)
   * - 'local': localStorage guest Free Play mode
   * Includes client-side Idempotency Key (request_id) & inFlight lock against double-tap/race conditions. */
  function createWalletAdapter(opts) {
    var mode = opts.mode === 'server' ? 'server' : 'local';
    var apiUrl = opts.apiUrl || 'api/demo.php';
    var csrf = opts.csrf || '';
    var gameId = opts.gameId || 0;
    var slug = opts.slug || '';
    var title = opts.title || slug || 'QQKK Game';
    var provider = opts.provider || 'QQKK';
    var clientSeed = String(opts.clientSeed || makeRequestId('seed'));
    var processedLocal = {};
    var inFlight = {};

    function readLocalBalance() {
      try {
        var raw = localStorage.getItem(LS_WALLET_KEY);
        if (raw == null) {
          localStorage.setItem(LS_WALLET_KEY, String(DEFAULT_DEMO_BALANCE));
          return DEFAULT_DEMO_BALANCE;
        }
        var n = Number(raw);
        return isFinite(n) && n >= 0 ? round2(n) : DEFAULT_DEMO_BALANCE;
      } catch (e) { return DEFAULT_DEMO_BALANCE; }
    }
    function writeLocalBalance(val) {
      var v = Math.max(0, round2(val));
      try { localStorage.setItem(LS_WALLET_KEY, String(v)); } catch (e) {}
      return v;
    }
    function readLocalHistory(filterSlug) {
      try {
        var raw = localStorage.getItem(LS_HISTORY_KEY);
        var arr = raw ? JSON.parse(raw) : [];
        if (!Array.isArray(arr)) arr = [];
        return filterSlug ? arr.filter(function (x) { return x.slug === filterSlug; }) : arr;
      } catch (e) { return []; }
    }
    function pushLocalHistory(entry) {
      var arr = readLocalHistory();
      arr.unshift(entry);
      if (arr.length > 80) arr = arr.slice(0, 80);
      try { localStorage.setItem(LS_HISTORY_KEY, JSON.stringify(arr)); } catch (e) {}
      return arr;
    }
    function postJson(payload) {
      return fetch(apiUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify(payload)
      }).then(function (r) { return r.json(); });
    }

    return {
      mode: mode,
      clientSeed: clientSeed,
      loadStatus: function () {
        if (mode === 'server') {
          return fetch(apiUrl + '?action=status&slug=' + encodeURIComponent(slug), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
              if (d && d.ok) {
                return {
                  authenticated: Boolean(d.authenticated),
                  pointsEnabled: d.points_enabled !== false,
                  balance: round2(d.balance),
                  freeSpins: Number(d.free_spins || 0),
                  charge: Number(d.charge || 0),
                  openRound: d.open_round || null,
                  history: Array.isArray(d.history) ? d.history : []
                };
              }
              return { authenticated: false, pointsEnabled: false, balance: 0, freeSpins: 0, charge: 0, openRound: null, history: [] };
            })
            .catch(function () {
              return { authenticated: false, pointsEnabled: false, balance: 0, freeSpins: 0, charge: 0, openRound: null, history: [] };
            });
        }
        return Promise.resolve({ authenticated: true, pointsEnabled: true, balance: readLocalBalance(), freeSpins: 0, charge: 0, openRound: null, history: readLocalHistory(slug) });
      },
      placeBet: function (bet, requestId) {
        var b = Math.max(0, round2(bet));
        var reqId = String(requestId || makeRequestId(slug || 'bet')).slice(0, 80);
        if (inFlight['p:' + reqId]) return inFlight['p:' + reqId];
        var pr;
        var cur = readLocalBalance();
        if (b <= 0 || b > cur) pr = Promise.resolve({ ok: false, error: 'Insufficient balance.' });
        else pr = Promise.resolve({ ok: true, betId: reqId, balance: round2(cur - b), betAmount: b });
        inFlight['p:' + reqId] = pr;
        pr.then(function () { delete inFlight['p:' + reqId]; }, function () { delete inFlight['p:' + reqId]; });
        return pr;
      },
      settleBet: function (requestId, bet, payout, summary, roundHash) {
        var b = Math.max(0, round2(bet));
        var p = Math.max(0, round2(payout));
        var mult = b > 0 ? Math.min(120, Math.round((p / b) * 10000) / 10000) : 0;
        var reqId = String(requestId || '').slice(0, 80);
        var rHash = String(roundHash || makeRoundHash(slug, clientSeed, Math.floor(secureRandom() * 1e9)));
        if (inFlight['s:' + reqId]) return inFlight['s:' + reqId];
        var pr;
        var cur = readLocalBalance();
        var next = writeLocalBalance(cur - b + p);
        var net = round2(p - b);
        var ts = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        var ent = { slug: slug, request_id: reqId, bet: b, payout: p, net: net, balance_after: next, result: String(summary || (net >= 0 ? 'Win' : 'No win')), round_hash: rHash, time: ts };
        pushLocalHistory(ent);
        pr = Promise.resolve({ ok: true, balance: next, entry: ent });
        inFlight['s:' + reqId] = pr;
        pr.then(function () { delete inFlight['s:' + reqId]; }, function () { delete inFlight['s:' + reqId]; });
        return pr;
      },
      recordRound: function (bet, payout, summary, requestId, roundHash) {
        var b = Math.max(0, round2(bet));
        var p = Math.max(0, round2(payout));
        var net = round2(p - b);
        var reqId = String(requestId || makeRequestId(slug || 'rnd')).slice(0, 80);
        var rHash = String(roundHash || makeRoundHash(slug, clientSeed, Math.floor(secureRandom() * 1e9)));
        if (inFlight[reqId]) return inFlight[reqId];
        if (processedLocal[reqId]) {
          var dupRes = processedLocal[reqId];
          return Promise.resolve({ ok: true, duplicate: true, balance: dupRes.balance, entry: dupRes.entry });
        }
        var ts = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        var promise;
        if (mode === 'server') {
          return Promise.resolve({ ok: false, error: 'Use server-authoritative round actions in server mode.' });
        } else {
          var cur = readLocalBalance();
          if (b > cur) return Promise.resolve({ ok: false, error: 'Insufficient balance — request credits or deposit via Admin.' });
          var next = writeLocalBalance(cur - b + p);
          var ent = { slug: slug, request_id: reqId, bet: b, payout: p, net: net, balance_after: next, result: String(summary || (net >= 0 ? 'Win' : 'No win')), round_hash: rHash, time: ts };
          pushLocalHistory(ent);
          var done = { ok: true, balance: next, entry: ent };
          processedLocal[reqId] = done;
          promise = Promise.resolve(done);
        }
        inFlight[reqId] = promise;
        promise.then(function () { delete inFlight[reqId]; }, function () { delete inFlight[reqId]; });
        return promise;
      },
      playServerRound: function (bet, extraParams, requestId) {
        var reqId = String(requestId || makeRequestId(slug || 'rnd')).slice(0, 80);
        if (inFlight[reqId]) return inFlight[reqId];
        var payload = Object.assign({
          action: 'round',
          game_id: gameId,
          slug: slug,
          bet: round2(bet),
          idempotency_key: reqId
        }, extraParams || {});
        // Never send client-computed payout, balance, multiplier, or result fields
        delete payload.payout; delete payload.winnings; delete payload.balance;
        delete payload.multiplier; delete payload.result; delete payload.outcome;
        var pr = postJson(payload).then(function (d) {
          if (d && d.ok) {
            return {
              ok: true,
              duplicate: Boolean(d.duplicate),
              balance: round2(d.balance),
              entry: d.entry,
              outcome: d.outcome,
              freeSpins: Number(d.free_spins || 0),
              charge: Number(d.charge || 0)
            };
          }
          return { ok: false, error: (d && d.error) ? d.error : 'Round rejected by server.' };
        }).catch(function () {
          return { ok: false, error: 'Server connection error — round not processed.' };
        });
        inFlight[reqId] = pr;
        pr.then(function () { delete inFlight[reqId]; }, function () { delete inFlight[reqId]; });
        return pr;
      },
      crashStart: function (bet, autoCashout, requestId) {
        var reqId = String(requestId || makeRequestId(slug || 'cr')).slice(0, 80);
        return postJson({
          action: 'crash_start',
          game_id: gameId,
          slug: slug,
          bet: round2(bet),
          auto_cashout: Number(autoCashout || 0),
          idempotency_key: reqId
        }).catch(function () { return { ok: false, error: 'Server connection error — flight not started.' }; });
      },
      crashCashout: function (roundId, requestId) {
        var reqId = String(requestId || makeRequestId(slug || 'co')).slice(0, 80);
        return postJson({
          action: 'crash_cashout',
          round_id: String(roundId || ''),
          idempotency_key: reqId
        }).catch(function () { return { ok: false, error: 'Server connection error — cashout not processed.' }; });
      },
      crashCheck: function (roundId) {
        return postJson({
          action: 'crash_check',
          round_id: String(roundId || '')
        }).catch(function () { return { ok: false, error: 'Network check failed.' }; });
      },
      pokerDeal: function (bet, requestId) {
        var reqId = String(requestId || makeRequestId(slug || 'pk')).slice(0, 80);
        return postJson({
          action: 'poker_deal',
          game_id: gameId,
          slug: slug,
          bet: round2(bet),
          idempotency_key: reqId
        }).catch(function () { return { ok: false, error: 'Server connection error — hand not dealt.' }; });
      },
      pokerAct: function (roundId, actionPayload, requestId) {
        var reqId = String(requestId || makeRequestId(slug || 'pa')).slice(0, 80);
        var payload = Object.assign({
          action: 'poker_act',
          round_id: String(roundId || ''),
          idempotency_key: reqId
        }, actionPayload || {});
        return postJson(payload).catch(function () { return { ok: false, error: 'Server connection error — action not processed.' }; });
      },
      reset: function () {
        if (mode === 'server') {
          return postJson({ action: 'reset' })
            .then(function (d) {
              if (d && d.ok) return round2(d.balance);
              return 0;
            })
            .catch(function () { return 0; });
        }
        return Promise.resolve(writeLocalBalance(DEFAULT_DEMO_BALANCE));
      }
    };
  }

  /* Poker Hand Evaluators */
  var SUITS = ['♠', '♥', '♦', '♣'];
  var RANKS = ['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'];
  function makeDeck() {
    var d = [];
    for (var s = 0; s < 4; s++) {
      for (var r = 0; r < 13; r++) {
        d.push({ rank: RANKS[r], val: r + 2, suit: SUITS[s], red: s === 1 || s === 2 });
      }
    }
    for (var i = d.length - 1; i > 0; i--) {
      var j = Math.floor(secureRandom() * (i + 1));
      var tmp = d[i]; d[i] = d[j]; d[j] = tmp;
    }
    return d;
  }
  function eval5CardPoker(hand) {
    var vals = hand.map(function (c) { return c.val; }).sort(function (a, b) { return a - b; });
    var suits = hand.map(function (c) { return c.suit; });
    var flush = suits.every(function (s) { return s === suits[0]; });
    var straight = (vals[4] - vals[0] === 4 && new Set(vals).size === 5) ||
      (vals[0] === 2 && vals[1] === 3 && vals[2] === 4 && vals[3] === 5 && vals[4] === 14);
    var counts = {};
    vals.forEach(function (v) { counts[v] = (counts[v] || 0) + 1; });
    var grp = Object.keys(counts).map(function (k) { return { v: Number(k), c: counts[k] }; })
      .sort(function (a, b) { return b.c - a.c || b.v - a.v; });
    if (flush && straight && vals[0] === 10) return { name: 'Royal Flush', mult: 100 };
    if (flush && straight) return { name: 'Straight Flush', mult: 40 };
    if (grp[0].c === 4) return { name: 'Four of a Kind', mult: 20 };
    if (grp[0].c === 3 && grp[1].c === 2) return { name: 'Full House', mult: 9 };
    if (flush) return { name: 'Flush', mult: 6 };
    if (straight) return { name: 'Straight', mult: 4 };
    if (grp[0].c === 3) return { name: 'Three of a Kind', mult: 3 };
    if (grp[0].c === 2 && grp[1].c === 2) return { name: 'Two Pair', mult: 2 };
    if (grp[0].c === 2 && grp[0].v >= 11) return { name: 'Jacks or Better', mult: 1.5 };
    return { name: 'High Card', mult: 0 };
  }
  function eval3CardPoker(hand) {
    var vals = hand.map(function (c) { return c.val; }).sort(function (a, b) { return b - a; });
    var flush = hand[0].suit === hand[1].suit && hand[1].suit === hand[2].suit;
    var straight = (vals[0] - vals[1] === 1 && vals[1] - vals[2] === 1) || (vals[0] === 14 && vals[1] === 3 && vals[2] === 2);
    var trip = vals[0] === vals[1] && vals[1] === vals[2];
    var pair = vals[0] === vals[1] || vals[1] === vals[2] || vals[0] === vals[2];
    if (flush && straight) return { rank: 6, name: 'Straight Flush', bonus: 6, score: 6e6 + vals[0] * 1e4 };
    if (trip) return { rank: 5, name: 'Three of a Kind', bonus: 5, score: 5e6 + vals[0] * 1e4 };
    if (straight) return { rank: 4, name: 'Straight', bonus: 3, score: 4e6 + vals[0] * 1e4 };
    if (flush) return { rank: 3, name: 'Flush', bonus: 2, score: 3e6 + vals[0] * 1e4 + vals[1] * 100 };
    if (pair) {
      var pv = (vals[0] === vals[1] || vals[0] === vals[2]) ? vals[0] : vals[1];
      return { rank: 2, name: 'Pair', bonus: 1, score: 2e6 + pv * 1e4 + vals[0] * 100 };
    }
    return { rank: 1, name: 'High Card', bonus: 0, score: 1e6 + vals[0] * 1e4 + vals[1] * 100 + vals[2] };
  }

  /* Virtual Sports Matches */
  var VIRTUAL_MATCHES = [
    { id: 'm1', league: 'BPL T20 Virtual', a: 'Dhaka Royals', b: 'Sylhet Strikers', opts: [{ k: 'H', l: 'Dhaka', o: 1.85 }, { k: 'D', l: 'Tie', o: 8.0 }, { k: 'A', l: 'Sylhet', o: 2.05 }] },
    { id: 'm2', league: 'Cricket Cup Sim', a: 'Bangladesh XI', b: 'India Legends', opts: [{ k: 'H', l: 'BD XI', o: 2.15 }, { k: 'D', l: 'Tie', o: 7.5 }, { k: 'A', l: 'India', o: 1.75 }] },
    { id: 'm3', league: 'Football Virtual', a: 'Arsenal VFC', b: 'Madrid VFC', opts: [{ k: 'H', l: 'Home', o: 2.2 }, { k: 'D', l: 'Draw', o: 3.15 }, { k: 'A', l: 'Away', o: 2.65 }] },
    { id: 'm4', league: 'Kabaddi Arena', a: 'Bengal Raiders', b: 'Chattogram Bulls', opts: [{ k: 'H', l: 'Bengal', o: 1.9 }, { k: 'D', l: 'Draw', o: 5.5 }, { k: 'A', l: 'Chattogram', o: 2.0 }] }
  ];

  /* Main Mount Controller */
  function mount(container, config) {
    if (!container) return null;
    var cfg = config || {};
    var slug = String(cfg.slug || '').toLowerCase();
    var spec = SPECS[slug] || SPECS['super-ace'];
    var title = cfg.title || spec.name;
    var provider = cfg.provider || spec.prov;
    var providerFull = cfg.providerFull || spec.provFull;
    var artworkUrl = cfg.imageUrl || '';
    var bgUrl = isSafeBgUrl(cfg.backgroundUrl) ? String(cfg.backgroundUrl).trim() : '';
    var description = cfg.description || spec.desc;
    var minBet = Math.max(1, Number(cfg.minBet || 10));
    var maxBet = Math.max(minBet, Number(cfg.maxBet || 500));
    var rtpProfile = cfg.rtpProfile === 'balanced' || cfg.rtpProfile === 'high_vol' ? cfg.rtpProfile : 'standard';
    var theoreticalRtp = Number.isFinite(Number(cfg.theoreticalRtp)) ? Math.max(90, Math.min(98, Number(cfg.theoreticalRtp))) : 96;
    var isActive = cfg.isActive !== false;
    var demoEnabled = cfg.demoEnabled !== false;
    var maintenance = Boolean(cfg.maintenanceMode);
    var officialDemoUrl = (cfg.demoMode === 'official_url' && isSafeHttpsUrl(cfg.demoLaunchUrl)) ? cfg.demoLaunchUrl.trim() : '';
    var inlineMode = Boolean(cfg.inline);

    var audio = createAudio();
    if (audio && audio.setProfile) audio.setProfile(spec.engine);
    var wallet = createWalletAdapter({
      mode: cfg.walletMode || 'local',
      apiUrl: cfg.apiUrl || 'api/demo.php',
      csrf: cfg.csrf || '',
      gameId: cfg.gameId || 0,
      slug: slug,
      title: title,
      provider: providerFull || provider
    });

    var state = {
      balance: DEFAULT_DEMO_BALANCE,
      bet: clampBet(Math.min(50, maxBet)),
      lastWin: 0,
      lastNet: null,
      history: [],
      busy: false,
      destroyed: false,
      timers: [],
      rafIds: [],
      freeSpins: 0,
      charge: 0,
      autoSpin: false,
      authenticated: cfg.isAuthenticated !== false,
      pointsEnabled: cfg.pointsEnabled !== false,
      openRound: null
    };

    function clampBet(v) {
      var n = Math.round(Number(v) || minBet);
      return Math.max(minBet, Math.min(maxBet, n));
    }
    function addTimer(fn, ms) {
      var id = setTimeout(function () { if (!state.destroyed) fn(); }, ms);
      state.timers.push(id);
      return id;
    }
    function clearAllAsync() {
      state.timers.forEach(clearTimeout);
      state.timers = [];
      state.rafIds.forEach(cancelAnimationFrame);
      state.rafIds = [];
    }

    var rootEl = document.createElement('div');
    rootEl.className = 'qdg-overlay' + (inlineMode ? ' qdg-inline' : '');
    rootEl.setAttribute('data-engine', spec.engine || 'slot');
    rootEl.setAttribute('data-slug', slug);
    rootEl.style.setProperty('--qdg-p1', spec.p1 || '#0d3f29');
    rootEl.style.setProperty('--qdg-p2', spec.p2 || '#041910');
    rootEl.style.setProperty('--qdg-accent', spec.accent || '#facc15');
    var crestIcon = (spec.symbols && spec.symbols[0] && spec.symbols[0].i) || spec.craft || '🎮';
    rootEl.innerHTML =
      '<div class="qdg-topbar">' +
        '<div class="qdg-top-left">' +
          '<button type="button" class="qdg-icon-btn" data-act="exit" title="Exit to Lobby" aria-label="Exit">&#8249;</button>' +
          '<div class="qdg-title-wrap">' +
            '<div class="qdg-title"><span>' + esc(title) + '</span><span class="qdg-demo-tag">FREE PLAY</span></div>' +
            '<div class="qdg-prov">' + esc(providerFull) + ' · ' + esc(spec.cat) + (officialDemoUrl ? ' · Official Free Play' : ' · Virtual Points') + '</div>' +
          '</div>' +
        '</div>' +
        '<div class="qdg-top-right">' +
          '<button type="button" class="qdg-icon-btn' + (audio.isOn() ? '' : ' muted') + '" data-act="sound" title="Sound ON/OFF" aria-label="Sound">' + (audio.isOn() ? '🔊' : '🔇') + '</button>' +
          '<button type="button" class="qdg-icon-btn" data-act="rules" title="Game Rules" aria-label="Rules">?</button>' +
          '<button type="button" class="qdg-icon-btn" data-act="history" title="Demo History" aria-label="History">☰</button>' +
          '<button type="button" class="qdg-icon-btn" data-act="fullscreen" title="Fullscreen" aria-label="Fullscreen">⛶</button>' +
        '</div>' +
      '</div>' +
      '<div class="qdg-wallet-bar">' +
        '<div class="qdg-bal-group">' +
          '<span class="qdg-bal-label">' + (wallet.mode === 'server' ? 'Game Wallet (PTS)' : 'Guest Balance (PTS)') + '</span>' +
          '<span class="qdg-bal-val" data-el="bal">0.00</span>' +
          '<button type="button" class="qdg-reset-btn" data-act="sync">↻ Sync</button>' +
        '</div>' +
        '<div class="qdg-win-pill" data-el="lastwin">No round yet</div>' +
      '</div>' +
      '<div class="qdg-stage-shell" style="flex:1 1 auto;display:flex;flex-direction:column;min-height:0;overflow:hidden;">' +
        '<div class="qdg-stage' + (bgUrl ? ' has-custom-bg' : '') + '" data-el="stagewrap"' + (bgUrl ? ' style="background-image:url(\'' + esc(bgUrl) + '\');"' : '') + '>' +
          '<div class="qdg-hero-banner">' +
            '<div class="qdg-hero-left">' +
              '<div class="qdg-hero-crest">' + (artworkUrl ? '<img src="' + esc(artworkUrl) + '" alt="' + esc(title) + '">' : esc(crestIcon)) + '</div>' +
              '<div class="qdg-hero-text">' +
                '<div class="qdg-hero-title">' + esc(title) + '</div>' +
                '<div class="qdg-hero-sub">' + esc(spec.bonusName || spec.desc) + '</div>' +
              '</div>' +
            '</div>' +
            '<div class="qdg-hero-right">' +
              '<span class="qdg-hero-prov">' + esc(provider) + '</span>' +
              '<span class="qdg-hero-mode">' + (officialDemoUrl ? 'OFFICIAL FREE PLAY' : 'VIRTUAL POINTS') + '</span>' +
            '</div>' +
          '</div>' +
          '<div data-el="stage" style="width:100%;display:flex;flex-direction:column;align-items:center;position:relative;z-index:1;"></div>' +
        '</div>' +
      '</div>' +
      '<div class="qdg-console-hud-wrap" style="background:rgba(4,12,8,0.96);padding:6px 12px 2px;border-top:1px solid rgba(250,204,21,0.22);">' +
        '<div class="qdg-console-hud">' +
          '<div class="qdg-hud-box"><span>Balance</span><strong data-el="hudbal">0.00</strong></div>' +
          '<div class="qdg-hud-box"><span>Bet</span><strong data-el="hudbet">' + state.bet + '.00</strong></div>' +
          '<div class="qdg-hud-box win"><span>Last Win</span><strong data-el="hudwin">0.00</strong></div>' +
        '</div>' +
      '</div>' +
      '<div class="qdg-controls" data-el="controls"></div>' +
      '<div class="qdg-loading" data-el="loading">' +
        '<div class="qdg-load-art">' +
          (artworkUrl ? '<img src="' + esc(artworkUrl) + '" alt="' + esc(title) + '">' : '<div style="font-size:38px;">' + esc(crestIcon) + '</div>') +
        '</div>' +
        '<div class="qdg-demo-tag" style="font-size:11px;padding:4px 10px;">FREE PLAY</div>' +
        '<div class="qdg-load-title">' + esc(title) + '</div>' +
        '<div class="qdg-load-sub">' + esc(providerFull) + ' · Loading Virtual Table...</div>' +
        '<div class="qdg-load-bar"><div class="qdg-load-fill" data-el="loadfill"></div></div>' +
      '</div>';

    container.innerHTML = '';
    container.appendChild(rootEl);

    var stageEl = rootEl.querySelector('[data-el="stage"]');
    var ctrlEl = rootEl.querySelector('[data-el="controls"]');
    var balEl = rootEl.querySelector('[data-el="bal"]');
    var hudBalEl = rootEl.querySelector('[data-el="hudbal"]');
    var hudBetEl = rootEl.querySelector('[data-el="hudbet"]');
    var hudWinEl = rootEl.querySelector('[data-el="hudwin"]');
    var lastWinEl = rootEl.querySelector('[data-el="lastwin"]');
    var loadEl = rootEl.querySelector('[data-el="loading"]');
    var loadFill = rootEl.querySelector('[data-el="loadfill"]');

    function updateHud() {
      if (balEl) balEl.textContent = fmt(state.balance);
      if (hudBalEl) hudBalEl.textContent = fmt(state.balance);
      if (hudBetEl) hudBetEl.textContent = fmt(state.bet);
      if (hudWinEl) hudWinEl.textContent = fmt(state.lastWin || 0);
      if (lastWinEl && state.lastNet !== null) {
        if (state.lastNet > 0) {
          lastWinEl.className = 'qdg-win-pill win';
          lastWinEl.textContent = 'WIN +' + fmt(state.lastNet) + ' PTS';
        } else if (state.lastNet === 0) {
          lastWinEl.className = 'qdg-win-pill';
          lastWinEl.textContent = 'PUSH 0.00 PTS';
        } else {
          lastWinEl.className = 'qdg-win-pill lose';
          lastWinEl.textContent = fmt(state.lastNet) + ' PTS';
        }
      }
      var betValEl = rootEl.querySelector('[data-el="betval"]');
      if (betValEl) betValEl.textContent = state.bet + ' PTS';
      rootEl.querySelectorAll('.qdg-preset').forEach(function (b) {
        b.classList.toggle('active', Number(b.getAttribute('data-bet')) === state.bet);
      });
    }

    function openModal(titleText, bodyHtml) {
      var prev = rootEl.querySelector('.qdg-modal-bg');
      if (prev) prev.remove();
      var bg = document.createElement('div');
      bg.className = 'qdg-modal-bg';
      bg.innerHTML =
        '<div class="qdg-modal">' +
          '<div class="qdg-modal-head"><h3>' + esc(titleText) + '</h3><button type="button" class="qdg-icon-btn" data-close="1" style="width:28px;height:28px;">✕</button></div>' +
          '<div>' + bodyHtml + '</div>' +
        '</div>';
      bg.addEventListener('click', function (ev) {
        if (ev.target === bg || ev.target.closest('[data-close="1"]')) bg.remove();
      });
      rootEl.appendChild(bg);
    }

    function showRules() {
      var body =
        '<p style="margin:0 0 8px;font-size:12.5px;color:#e2e8f0;line-height:1.55;">' + esc(description) + '</p>' +
        '<div style="background:rgba(0,0,0,0.35);border-radius:10px;padding:10px;font-size:12px;color:#cbd5e1;line-height:1.55;margin-bottom:10px;">' +
          '<strong style="color:#fde047;">How to Play:</strong><br>' + esc(spec.rules) +
        '</div>' +
        '<div style="font-size:11.5px;color:#94a3b8;line-height:1.5;">' +
          '<div>• <strong>Provider:</strong> ' + esc(providerFull) + ' (' + esc(provider) + ')</div>' +
          '<div>• <strong>Mode:</strong> ' + (officialDemoUrl ? 'Official Free Play URL' : 'Free Play (Non-Cashable Virtual Points)') + '</div>' +
          '<div>• <strong>Bet Range:</strong> ' + minBet + ' – ' + maxBet + ' PTS</div>' +
          '<div>• <strong>Fairness &amp; RNG:</strong> Server CSPRNG (' + esc(rtpProfile) + ' · ~' + theoreticalRtp.toFixed(1) + '% theoretical RTP)</div>' +
          '<div>• <strong>Wallet Sync:</strong> ' + (wallet.mode === 'server' ? 'PHP/MySQL Server Ledger (PTS)' : 'Local Guest Free Play (PTS)') + '</div>' +
          '<div>• <strong>Feature:</strong> ' + esc(spec.bonusName || 'Virtual Demo Mechanics') + '</div>' +
          '<div style="margin-top:8px;color:#fde68a;">⚠ Virtual Game Wallet (PTS) is strictly isolated from real BDT deposits and withdrawals.</div>' +
        '</div>';
      openModal(title + ' — Rules & Info', body);
    }

    function showHistory() {
      var items = state.history || [];
      var html = items.length ? '<div class="qdg-hist-list">' + items.map(function (h) {
        var net = Number(h.net != null ? h.net : ((Number(h.payout) || 0) - (Number(h.bet) || 0)));
        var hashTag = h.round_hash ? (' · #' + esc(String(h.round_hash).slice(0, 8))) : '';
        return '<div class="qdg-hist-row">' +
          '<div style="min-width:0;"><div style="font-weight:800;color:#fff;">' + esc(h.result || (net >= 0 ? 'Win' : 'Loss')) + '</div>' +
          '<div style="font-size:10px;color:#94a3b8;">Bet ' + fmt(h.bet) + ' · Bal ' + fmt(h.balance_after) + (h.time ? ' · ' + esc(h.time) : '') + hashTag + '</div></div>' +
          '<div class="' + (net >= 0 ? 'w' : 'l') + '">' + (net >= 0 ? '+' : '') + fmt(net) + '</div>' +
        '</div>';
      }).join('') + '</div>' : '<p style="font-size:12.5px;color:#94a3b8;text-align:center;margin:12px 0;">No rounds played yet in this game.</p>';
      openModal('Round History (' + title + ')', html);
    }

    function destroy() {
      state.destroyed = true;
      state.autoSpin = false;
      clearAllAsync();
      if (document.fullscreenElement && rootEl.contains(document.fullscreenElement)) {
        try { document.exitFullscreen(); } catch (e) {}
      }
      if (rootEl.parentNode) rootEl.parentNode.removeChild(rootEl);
      if (typeof cfg.onExit === 'function') cfg.onExit();
    }

    /* Top bar button actions */
    rootEl.addEventListener('click', function (ev) {
      var actBtn = ev.target.closest('[data-act]');
      if (!actBtn) return;
      var act = actBtn.getAttribute('data-act');
      if (act === 'exit') {
        audio.click();
        destroy();
      } else if (act === 'sound') {
        var on = audio.toggle();
        actBtn.textContent = on ? '🔊' : '🔇';
        actBtn.classList.toggle('muted', !on);
      } else if (act === 'rules') {
        audio.click();
        showRules();
      } else if (act === 'history') {
        audio.click();
        showHistory();
      } else if (act === 'fullscreen') {
        audio.click();
        try {
          if (!document.fullscreenElement) rootEl.requestFullscreen && rootEl.requestFullscreen();
          else document.exitFullscreen && document.exitFullscreen();
        } catch (e) {}
      } else if (act === 'sync' || act === 'reset') {
        audio.click();
        wallet.loadStatus().then(function (d) {
          if (state.destroyed) return;
          state.balance = round2(d && d.balance != null ? d.balance : 0);
          if (d && Array.isArray(d.history)) state.history = d.history;
          if (lastWinEl) { lastWinEl.className = 'qdg-win-pill'; lastWinEl.textContent = 'Synced'; }
          updateHud();
        });
      }
    });

    /* Build shared bet selector markup */
    function betControlsHtml(presets) {
      var list = presets || [minBet, clampBet(minBet * 2), clampBet(minBet * 5), clampBet(minBet * 10), maxBet]
        .filter(function (v, i, a) { return a.indexOf(v) === i && v >= minBet && v <= maxBet; });
      return '<div class="qdg-bet-box">' +
        '<button type="button" class="qdg-bet-btn" data-bet-step="-1">−</button>' +
        '<div class="qdg-bet-val" data-el="betval">' + state.bet + ' PTS</div>' +
        '<button type="button" class="qdg-bet-btn" data-bet-step="1">+</button>' +
      '</div>' +
      '<div class="qdg-chip-row">' + list.map(function (b) {
        return '<button type="button" class="qdg-preset' + (b === state.bet ? ' active' : '') + '" data-bet="' + b + '">' + b + '</button>';
      }).join('') + '</div>';
    }
    function bindBetControls(onChange) {
      ctrlEl.querySelectorAll('[data-bet-step]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (state.busy) return;
          var dir = Number(btn.getAttribute('data-bet-step'));
          var step = state.bet >= 100 ? 50 : (state.bet >= 20 ? 10 : 5);
          state.bet = clampBet(state.bet + dir * step);
          audio.click();
          updateHud();
          if (onChange) onChange(state.bet);
        });
      });
      ctrlEl.querySelectorAll('.qdg-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (state.busy) return;
          state.bet = clampBet(Number(btn.getAttribute('data-bet')));
          audio.click();
          updateHud();
          if (onChange) onChange(state.bet);
        });
      });
    }

    function setBanner(text, kind) {
      var b = stageEl.querySelector('[data-el="banner"]');
      if (!b) return;
      b.textContent = text;
      b.className = 'qdg-banner' + (kind ? ' ' + kind : '');
    }

    function commitRound(bet, payout, summary, requestId) {
      var reqId = requestId || makeRequestId(slug || 'rnd');
      return wallet.recordRound(bet, payout, summary, reqId).then(function (res) {
        if (!res.ok) {
          setBanner(res.error || 'Insufficient balance — request credits or deposit via Admin.', 'lose');
          return res;
        }
        state.balance = res.balance;
        if (!res.duplicate) {
          state.lastWin = payout;
          state.lastNet = round2(payout - bet);
          if (res.entry) {
            state.history.unshift(res.entry);
            if (state.history.length > 50) state.history.pop();
          }
        }
        updateHud();
        return res;
      });
    }

    /* Check Admin disabled / maintenance / official demo URL */
    function finishLoading() {
      if (loadFill) loadFill.style.width = '100%';
      addTimer(function () {
        if (loadEl) loadEl.classList.add('hide');
      }, 360);
    }

    if (!isActive || !demoEnabled || maintenance) {
      stageEl.innerHTML =
        '<div class="qdg-state-box">' +
          '<div style="font-size:42px;">' + (maintenance ? '🛠️' : '⏸️') + '</div>' +
          '<h2>' + (maintenance ? 'Under Maintenance' : (!isActive ? 'Game Disabled' : 'Demo Unavailable')) + '</h2>' +
          '<p>' + esc(maintenance
            ? (title + ' is temporarily in maintenance mode by the Admin. Please try another game or check back soon.')
            : (!isActive ? (title + ' is currently turned OFF by the Admin.') : ('Demo play for ' + title + ' is currently disabled by the Admin.'))) +
          '</p>' +
          '<button type="button" class="qdg-main-btn gold" style="margin-top:12px;" data-act="exit">Back to Lobby</button>' +
        '</div>';
      ctrlEl.style.display = 'none';
      finishLoading();
      return { destroy: destroy };
    }

    if (officialDemoUrl) {
      stageEl.style.padding = '0';
      stageEl.innerHTML = '<iframe class="qdg-iframe" src="' + esc(officialDemoUrl) + '" sandbox="allow-scripts allow-same-origin allow-forms" referrerpolicy="no-referrer" allowfullscreen title="' + esc(title) + ' Official Demo"></iframe>';
      ctrlEl.innerHTML = '<div class="qdg-ctrl-row" style="font-size:11px;color:#fde68a;">Official Provider Demo URL configured by Admin · Isolated from your Real QQKK Wallet.</div>';
      finishLoading();
      return { destroy: destroy };
    }

    function applyServerEntry(res) {
      if (!res || !res.ok) return;
      state.balance = round2(res.balance);
      if (res.entry) {
        state.lastWin = round2(res.entry.payout || 0);
        state.lastNet = round2(res.entry.net != null ? res.entry.net : ((res.entry.payout || 0) - (res.entry.bet || 0)));
        if (!res.duplicate) {
          state.history.unshift(res.entry);
          if (state.history.length > 50) state.history.pop();
        }
      }
      if (res.freeSpins != null) state.freeSpins = Number(res.freeSpins) || 0;
      if (res.charge != null) state.charge = Number(res.charge) || 0;
      updateHud();
    }

    function symByKey(key) {
      var arr = spec.symbols || [];
      for (var i = 0; i < arr.length; i++) {
        if (arr[i].k === key) return arr[i];
      }
      return arr[0] || { k: key, i: '?', l: key, v: 0 };
    }

    /* Initialize Wallet & Mount Engine */
    wallet.loadStatus().then(function (data) {
      if (state.destroyed) return;
      state.balance = data.balance;
      state.history = data.history || [];
      if (data.authenticated != null) state.authenticated = Boolean(data.authenticated);
      if (data.pointsEnabled != null) state.pointsEnabled = Boolean(data.pointsEnabled);
      if (data.freeSpins != null) state.freeSpins = Number(data.freeSpins) || 0;
      if (data.charge != null) state.charge = Number(data.charge) || 0;
      state.openRound = data.openRound || null;
      updateHud();
      mountEngine();
      finishLoading();
    });

    function mountEngine() {
      var eng = spec.engine;
      if (eng === 'slot_card_cascade' || eng === 'slot_ways_cascade' || eng === 'slot_cluster_feature') {
        mountGridSlot(eng);
      } else if (eng === 'slot_multiplier_reel') {
        mountMultiplierSlot();
      } else if (eng === 'slot_classic_3reel') {
        mountClassic3Reel();
      } else if (eng === 'crash') {
        mountCrash();
      } else if (eng === 'fish') {
        mountFish();
      } else if (eng === 'wheel') {
        mountWheel();
      } else if (eng === 'poker') {
        mountPoker();
      } else if (eng === 'sports') {
        mountSports();
      } else if (eng === 'lottery') {
        mountLottery();
      } else if (eng === 'cockfight') {
        mountCockfight();
      } else {
        mountGridSlot('slot_ways_cascade');
      }
    }

    /* =================================================================
     * ENGINE 1: GRID SLOTS (card_cascade, ways_cascade, cluster_feature)
     * ================================================================= */
    function mountGridSlot(subType) {
      var cols = spec.cols || 5;
      var rows = spec.rows || 4;
      var total = cols * rows;
      var ladders = spec.ladders || [1, 2, 3, 5];
      var isCard = subType === 'slot_card_cascade';
      var isCluster = subType === 'slot_cluster_feature';

      var metaHtml = isCluster
        ? '<div class="qdg-slot-meta"><span>' + esc(spec.bonusName) + '</span><div class="qdg-meter"><div class="qdg-meter-fill" data-el="meter" style="width:' + state.charge + '%"></div></div><span data-el="meterlbl">' + state.charge + '%</span></div>'
        : '<div class="qdg-slot-meta"><div class="qdg-mult-ladder" data-el="ladder">' + ladders.map(function (m, idx) {
            return '<span class="qdg-mult-step' + (idx === 0 ? ' active' : '') + '">x' + m + '</span>';
          }).join('') + '</div><span style="color:#fde68a;" data-el="fs">Free Spins: 0</span></div>';

      stageEl.innerHTML =
        '<div class="qdg-stage-inner">' +
          '<div class="qdg-note-strip"><span><strong>' + esc(title) + '</strong> · ' + esc(spec.bonusName) + '</span><span>Min ' + minBet + ' / Max ' + maxBet + '</span></div>' +
          '<div class="qdg-banner" data-el="banner">Tap SPIN to play DEMO round!</div>' +
          '<div class="qdg-slot-frame">' +
            metaHtml +
            '<div class="qdg-reel-grid" data-el="grid" style="grid-template-columns:repeat(' + cols + ',minmax(0,1fr));"></div>' +
          '</div>' +
        '</div>';

      ctrlEl.innerHTML =
        '<div class="qdg-ctrl-row">' + betControlsHtml() + '</div>' +
        '<div class="qdg-ctrl-row">' +
          '<button type="button" class="qdg-sub-btn" data-el="autospin">AUTO: OFF</button>' +
          '<button type="button" class="qdg-main-btn gold" data-el="spin">SPIN (' + state.bet + ')</button>' +
        '</div>';

      var gridEl = stageEl.querySelector('[data-el="grid"]');
      var spinBtn = ctrlEl.querySelector('[data-el="spin"]');
      var autoBtn = ctrlEl.querySelector('[data-el="autospin"]');

      function renderCells(cells, winIdxs, spinning) {
        gridEl.innerHTML = cells.map(function (c, i) {
          var cls = 'qdg-cell';
          if (spinning) cls += ' spinning';
          if (c.gold) cls += ' gold';
          if (c.sym.wild) cls += ' wild';
          if (c.sym.scatter) cls += ' scatter';
          if (winIdxs && winIdxs.indexOf(i) !== -1) cls += ' win';
          return '<div class="' + cls + '"><div class="qdg-sym-icon">' + esc(c.sym.i) + '</div><div class="qdg-sym-lbl">' + esc(c.sym.l) + '</div></div>';
        }).join('');
      }
      function rollBoard() {
        var arr = [];
        for (var i = 0; i < total; i++) {
          var s = weightedPick(spec.symbols);
          var gold = isCard && !s.wild && !s.scatter && secureRandom() < 0.14;
          arr.push({ sym: s, gold: gold });
        }
        return arr;
      }
      function evaluate(board) {
        var wilds = 0, scats = 0, counts = {}, idxs = {};
        board.forEach(function (c, idx) {
          if (c.sym.wild) wilds++;
          if (c.sym.scatter) scats++;
          if (!c.sym.wild && !c.sym.scatter) {
            counts[c.sym.k] = (counts[c.sym.k] || 0) + 1;
            idxs[c.sym.k] = idxs[c.sym.k] || [];
            idxs[c.sym.k].push(idx);
          }
        });
        var minMatch = isCluster ? 4 : (cols >= 6 ? 4 : 3);
        var hits = [], baseMult = 0, bestLabel = '';
        spec.symbols.forEach(function (s) {
          if (s.wild || s.scatter) return;
          var cnt = (counts[s.k] || 0) + (wilds > 0 ? Math.min(wilds, 2) : 0);
          if (cnt >= minMatch) {
            var scale = 0.24 + (cnt - minMatch) * 0.22;
            var m = s.v * scale;
            if (m > baseMult) { baseMult = m; bestLabel = s.l + '×' + cnt; }
            hits = hits.concat(idxs[s.k] || []);
          }
        });
        if (hits.length && wilds) {
          board.forEach(function (c, i) { if (c.sym.wild && hits.indexOf(i) === -1) hits.push(i); });
        }
        return { baseMult: round2(baseMult), hits: hits, bestLabel: bestLabel, scats: scats };
      }

      renderCells(rollBoard(), [], false);

      function updateMeta(ladderIdx) {
        var ladEl = stageEl.querySelector('[data-el="ladder"]');
        if (ladEl) {
          ladEl.querySelectorAll('.qdg-mult-step').forEach(function (el, i) {
            el.classList.toggle('active', i === Math.min(ladderIdx, ladders.length - 1));
          });
        }
        var fsEl = stageEl.querySelector('[data-el="fs"]');
        if (fsEl) fsEl.textContent = 'Free Spins: ' + state.freeSpins;
        var mEl = stageEl.querySelector('[data-el="meter"]');
        var mlEl = stageEl.querySelector('[data-el="meterlbl"]');
        if (mEl) mEl.style.width = Math.min(100, state.charge) + '%';
        if (mlEl) mlEl.textContent = Math.min(100, state.charge) + '%';
      }

      function refreshSpinText() {
        spinBtn.textContent = state.freeSpins > 0 ? ('FREE SPIN (' + state.freeSpins + ')') : ('SPIN (' + state.bet + ')');
      }

      bindBetControls(refreshSpinText);
      autoBtn.addEventListener('click', function () {
        state.autoSpin = !state.autoSpin;
        autoBtn.textContent = 'AUTO: ' + (state.autoSpin ? 'ON' : 'OFF');
        autoBtn.classList.toggle('active', state.autoSpin);
        if (state.autoSpin && !state.busy) doSpin();
      });

      function doSpin() {
        if (state.busy || state.destroyed) return;
        var isFree = state.freeSpins > 0;
        var bet = isFree ? 0 : state.bet;
        if (bet > state.balance) {
          state.autoSpin = false;
          autoBtn.textContent = 'AUTO: OFF';
          autoBtn.classList.remove('active');
          setBanner('Insufficient balance (0.00 PTS). Lower your bet or contact Admin.', 'lose');
          return;
        }
        state.busy = true;
        spinBtn.disabled = true;
        audio.spin();
        setBanner(isFree ? 'FREE SPIN tumbling...' : 'Spinning...', '');
        renderCells(rollBoard(), [], true);

        addTimer(function () {
          if (wallet.mode === 'server') {
            if (!state.authenticated) {
              state.autoSpin = false; autoBtn.textContent = 'AUTO: OFF'; autoBtn.classList.remove('active');
              setBanner('Please sign in to play with non-cashable Virtual Points.', 'lose');
              state.busy = false; spinBtn.disabled = false; refreshSpinText();
              return;
            }
            wallet.playServerRound(bet, {}, makeRequestId(slug || 'slot')).then(function (res) {
              if (!res || !res.ok) {
                state.autoSpin = false; autoBtn.textContent = 'AUTO: OFF'; autoBtn.classList.remove('active');
                setBanner((res && res.error) || 'Round could not be processed.', 'lose');
                state.busy = false; spinBtn.disabled = false; refreshSpinText();
                return;
              }
              var out = res.outcome || {};
              var srvBoard = Array.isArray(out.board) ? out.board.map(function (c) { return { sym: symByKey(c.k), gold: Boolean(c.gold) }; }) : rollBoard();
              var payout = round2(out.payout || 0);
              var fsAdded = Number(out.free_spins_added || 0);
              var summary = String(out.summary || (payout > 0 ? 'Win' : 'No match'));
              applyServerEntry(res);
              renderCells(srvBoard, Array.isArray(out.hits) ? out.hits : [], false);
              updateMeta(Math.max(0, Number(out.win_steps || 0) - 1));
              if (payout >= state.bet * 3) audio.bigWin();
              else if (payout > 0 || fsAdded) audio.win();
              else audio.lose();
              setBanner(payout > 0 ? ('🎉 WIN ' + fmt(payout) + ' PTS (' + summary + ')') : (fsAdded ? '🎁 +5 FREE SPINS TRIGGERED!' : 'No win — try again!'), payout > 0 || fsAdded ? 'win' : 'lose');
              state.busy = false; spinBtn.disabled = false; refreshSpinText();
              if (state.autoSpin && !state.destroyed) addTimer(doSpin, 680);
            });
            return;
          }
          var board = rollBoard();
          var res = evaluate(board);
          var winSteps = 0;
          var totalMult = 0;
          var notes = [];

          if (res.baseMult > 0) {
            totalMult += res.baseMult * ladders[0];
            notes.push(res.bestLabel + ' x' + ladders[0]);
            winSteps = 1;
            // Simulate cascade tumbles up to 3 extra steps for card/ways engines
            if (!isCluster && secureRandom() < 0.42) {
              var extra = randInt(1, Math.min(2, ladders.length - 1));
              for (var s = 1; s <= extra; s++) {
                winSteps++;
                totalMult += round2(rand(0.4, 1.3) * ladders[s]);
                notes.push('Cascade x' + ladders[s]);
              }
            }
            if (isCluster) {
              state.charge = Math.min(100, state.charge + 35);
              if (state.charge >= 100) {
                state.charge = 0;
                totalMult *= 3;
                notes.push('SURGE x3!');
              }
            }
          } else if (isCluster) {
            state.charge = Math.min(100, state.charge + 10);
          }

          var fsAdded = 0;
          if (!isCluster && res.scats >= 3) {
            fsAdded = 5;
            state.freeSpins += 5;
            notes.push('+5 FREE SPINS');
          }
          if (isFree) state.freeSpins = Math.max(0, state.freeSpins - 1);

          var payout = round2(Math.min(50, totalMult) * state.bet);
          renderCells(board, res.hits, false);
          updateMeta(Math.max(0, winSteps - 1));

          var summary = payout > 0 ? notes.join(' · ') : (fsAdded ? '+5 Free Spins!' : 'No match');
          commitRound(bet, payout, summary).then(function () {
            if (payout >= state.bet * 3) audio.bigWin();
            else if (payout > 0 || fsAdded) audio.win();
            else audio.lose();
            setBanner(payout > 0 ? ('🎉 WIN ' + fmt(payout) + ' PTS (' + summary + ')') : (fsAdded ? '🎁 +5 FREE SPINS TRIGGERED!' : 'No win — try again!'), payout > 0 || fsAdded ? 'win' : 'lose');
            state.busy = false;
            spinBtn.disabled = false;
            refreshSpinText();
            if (state.autoSpin && !state.destroyed) addTimer(doSpin, 680);
          });
        }, 420);
      }
      spinBtn.addEventListener('click', doSpin);
    }

    /* =================================================================
     * ENGINE 2: MULTIPLIER 4TH-REEL SLOTS (Fortune Gems 1/2/3, Money Coming)
     * ================================================================= */
    function mountMultiplierSlot() {
      var multPool = spec.multPool || ['1x', '2x', '3x', '5x', '10x'];
      stageEl.innerHTML =
        '<div class="qdg-stage-inner">' +
          '<div class="qdg-note-strip"><span><strong>' + esc(title) + '</strong> · 4th Multiplier Reel</span><span>Pool: ' + esc(multPool.join(' · ')) + '</span></div>' +
          '<div class="qdg-banner" data-el="banner">Align 3 gems/symbols + spin the 4th Multiplier Reel!</div>' +
          '<div class="qdg-slot-frame">' +
            '<div class="qdg-mult-layout">' +
              '<div class="qdg-reel-grid" data-el="grid" style="grid-template-columns:repeat(3,1fr);"></div>' +
              '<div class="qdg-mult-side">' +
                '<div class="qdg-mult-side-lbl">MULTIPLIER<br>REEL</div>' +
                '<div class="qdg-mult-reel-box" data-el="mreel">1x</div>' +
              '</div>' +
            '</div>' +
          '</div>' +
        '</div>';

      ctrlEl.innerHTML =
        '<div class="qdg-ctrl-row">' + betControlsHtml() + '</div>' +
        '<div class="qdg-ctrl-row">' +
          '<button type="button" class="qdg-sub-btn" data-el="autospin">AUTO: OFF</button>' +
          '<button type="button" class="qdg-main-btn gold" data-el="spin">SPIN (' + state.bet + ')</button>' +
        '</div>';

      var gridEl = stageEl.querySelector('[data-el="grid"]');
      var mReelEl = stageEl.querySelector('[data-el="mreel"]');
      var spinBtn = ctrlEl.querySelector('[data-el="spin"]');
      var autoBtn = ctrlEl.querySelector('[data-el="autospin"]');

      function render(cells, hits, spinCls) {
        gridEl.innerHTML = cells.map(function (s, i) {
          var cls = 'qdg-cell' + (spinCls ? ' spinning' : '') + (s.wild ? ' wild' : '') + (hits.indexOf(i) !== -1 ? ' win' : '');
          return '<div class="' + cls + '"><div class="qdg-sym-icon">' + esc(s.i) + '</div><div class="qdg-sym-lbl">' + esc(s.l) + '</div></div>';
        }).join('');
      }
      function roll3x3() {
        var arr = [];
        for (var i = 0; i < 9; i++) arr.push(weightedPick(spec.symbols));
        return arr;
      }
      render(roll3x3(), [], false);
      bindBetControls(function () { spinBtn.textContent = 'SPIN (' + state.bet + ')'; });
      autoBtn.addEventListener('click', function () {
        state.autoSpin = !state.autoSpin;
        autoBtn.textContent = 'AUTO: ' + (state.autoSpin ? 'ON' : 'OFF');
        autoBtn.classList.toggle('active', state.autoSpin);
        if (state.autoSpin && !state.busy) doSpin();
      });

      var lines = [[0,1,2],[3,4,5],[6,7,8],[0,4,8],[2,4,6]];
      function doSpin() {
        if (state.busy || state.destroyed) return;
        if (state.bet > state.balance) {
          state.autoSpin = false; autoBtn.textContent = 'AUTO: OFF'; autoBtn.classList.remove('active');
          setBanner('Insufficient balance — request credits or deposit via Admin.', 'lose');
          return;
        }
        state.busy = true; spinBtn.disabled = true; audio.spin();
        render(roll3x3(), [], true);
        mReelEl.textContent = '⚡';

        addTimer(function () {
          if (wallet.mode === 'server') {
            if (!state.authenticated) {
              state.autoSpin = false; autoBtn.textContent = 'AUTO: OFF'; autoBtn.classList.remove('active');
              setBanner('Please sign in to play with non-cashable Virtual Points.', 'lose');
              state.busy = false; spinBtn.disabled = false;
              return;
            }
            wallet.playServerRound(state.bet, {}, makeRequestId(slug || 'mslot')).then(function (res) {
              if (!res || !res.ok) {
                state.autoSpin = false; autoBtn.textContent = 'AUTO: OFF'; autoBtn.classList.remove('active');
                setBanner((res && res.error) || 'Round could not be processed.', 'lose');
                state.busy = false; spinBtn.disabled = false;
                return;
              }
              var out = res.outcome || {};
              var cells = Array.isArray(out.cells) ? out.cells.map(symByKey) : roll3x3();
              var mRaw = String(out.mult_raw || '1x');
              var mVal = Number(out.mult_val || 1);
              var mLabel = String(out.mult_label || mRaw);
              var payout = round2(out.payout || 0);
              applyServerEntry(res);
              mReelEl.textContent = mRaw === 'WHEEL' ? ('🎡' + mVal + 'x') : mRaw;
              render(cells, Array.isArray(out.hits) ? out.hits : [], false);
              if (payout >= state.bet * 4) audio.bigWin();
              else if (payout > 0) audio.win();
              else audio.lose();
              setBanner(payout > 0 ? ('💎 WIN ' + fmt(payout) + ' PTS (' + mLabel + ')!') : ('No match · 4th reel: ' + mRaw), payout > 0 ? 'win' : 'lose');
              state.busy = false; spinBtn.disabled = false;
              if (state.autoSpin && !state.destroyed) addTimer(doSpin, 680);
            });
            return;
          }
          var cells = roll3x3();
          // Tune playful demo win frequency (~44%)
          var mRaw = multPool[randInt(0, multPool.length - 1)];
          var mVal = 1;
          var mLabel = mRaw;
          if (mRaw === 'WHEEL') { mVal = [5, 10, 15, 25][randInt(0, 3)]; mLabel = 'WHEEL ' + mVal + 'x'; }
          else if (mRaw === 'RESPIN') { mVal = 2; mLabel = 'RESPIN 2x'; }
          else { mVal = parseInt(mRaw, 10) || 1; }

          var hits = [], base = 0;
          lines.forEach(function (ln) {
            var a = cells[ln[0]], b = cells[ln[1]], c = cells[ln[2]];
            var ref = [a, b, c].find(function (x) { return !x.wild; }) || a;
            var ok = [a, b, c].every(function (x) { return x.wild || x.k === ref.k; });
            if (ok) {
              base += ref.v * 0.45;
              hits.push(ln[0], ln[1], ln[2]);
            }
          });
          // Small consolation pair boost on 2 matching center line + high multiplier for fun feel
          if (!hits.length && secureRandom() < 0.25) {
            var forced = weightedPick(spec.symbols.filter(function (x) { return !x.wild; }));
            cells[3] = forced; cells[4] = forced; cells[5] = forced;
            hits = [3, 4, 5];
            base = forced.v * 0.35;
          }
          var payout = round2(Math.min(60, base * mVal) * state.bet);
          mReelEl.textContent = mRaw === 'WHEEL' ? ('🎡' + mVal + 'x') : mRaw;
          render(cells, hits, false);
          commitRound(state.bet, payout, payout > 0 ? ('Line Hit × ' + mLabel) : ('No line (' + mRaw + ')')).then(function () {
            if (payout >= state.bet * 4) audio.bigWin();
            else if (payout > 0) audio.win();
            else audio.lose();
            setBanner(payout > 0 ? ('💎 WIN ' + fmt(payout) + ' PTS (' + mLabel + ')!') : ('No match · 4th reel: ' + mRaw), payout > 0 ? 'win' : 'lose');
            state.busy = false; spinBtn.disabled = false;
            if (state.autoSpin && !state.destroyed) addTimer(doSpin, 680);
          });
        }, 420);
      }
      spinBtn.addEventListener('click', doSpin);
    }

    /* =================================================================
     * ENGINE 3: CLASSIC 3-REEL STEPPER (Crazy 777 R5C3 JILI, 777 Classic)
     * ================================================================= */
    function mountClassic3Reel() {
      var bReel = spec.bonusReel || ['—', 'x2', 'x5', 'x10', 'RESPIN'];
      stageEl.innerHTML =
        '<div class="qdg-stage-inner">' +
          '<div class="qdg-note-strip"><span><strong>' + esc(title) + '</strong> · Classic 3-Reel + Bonus Reel</span><span>' + esc(provider) + ' Stepper</span></div>' +
          '<div class="qdg-banner" data-el="banner">Hit 3 symbols on the payline + boost on the 4th reel!</div>' +
          '<div class="qdg-slot-frame">' +
            '<div class="qdg-reel-grid" data-el="grid" style="grid-template-columns:repeat(4,1fr);gap:8px;"></div>' +
          '</div>' +
          '<div class="qdg-paytable">' +
            spec.symbols.map(function (s) {
              return '<div class="qdg-pay-row"><span>' + esc(s.i) + ' ' + esc(s.l) + ' ×3</span><strong>' + s.v + 'x</strong></div>';
            }).join('') +
          '</div>' +
        '</div>';

      ctrlEl.innerHTML =
        '<div class="qdg-ctrl-row">' + betControlsHtml() + '</div>' +
        '<div class="qdg-ctrl-row">' +
          '<button type="button" class="qdg-sub-btn" data-el="autospin">AUTO: OFF</button>' +
          '<button type="button" class="qdg-main-btn gold" data-el="spin">SPIN (' + state.bet + ')</button>' +
        '</div>';

      var gridEl = stageEl.querySelector('[data-el="grid"]');
      var spinBtn = ctrlEl.querySelector('[data-el="spin"]');
      var autoBtn = ctrlEl.querySelector('[data-el="autospin"]');

      function render(r, bVal, win, spin) {
        var html = r.map(function (s) {
          return '<div class="qdg-cell' + (spin ? ' spinning' : '') + (win ? ' win' : '') + '" style="aspect-ratio:1/1.25;"><div class="qdg-sym-icon" style="font-size:clamp(28px,7vw,42px);">' + esc(s.i) + '</div><div class="qdg-sym-lbl">' + esc(s.l) + '</div></div>';
        }).join('');
        html += '<div class="qdg-cell bonus-reel' + (spin ? ' spinning' : '') + (win && bVal !== '—' ? ' win' : '') + '" style="aspect-ratio:1/1.25;"><div style="font-size:clamp(18px,4.5vw,26px);font-weight:900;color:#fde047;">' + esc(bVal) + '</div><div class="qdg-sym-lbl" style="color:#fde68a;">BONUS</div></div>';
        gridEl.innerHTML = html;
      }
      render([spec.symbols[0], spec.symbols[0], spec.symbols[0]], 'x5', false, false);
      bindBetControls(function () { spinBtn.textContent = 'SPIN (' + state.bet + ')'; });
      autoBtn.addEventListener('click', function () {
        state.autoSpin = !state.autoSpin;
        autoBtn.textContent = 'AUTO: ' + (state.autoSpin ? 'ON' : 'OFF');
        autoBtn.classList.toggle('active', state.autoSpin);
        if (state.autoSpin && !state.busy) doSpin();
      });

      function doSpin() {
        if (state.busy || state.destroyed) return;
        if (state.bet > state.balance) {
          state.autoSpin = false; autoBtn.textContent = 'AUTO: OFF'; autoBtn.classList.remove('active');
          setBanner('Insufficient balance — request credits or deposit via Admin.', 'lose');
          return;
        }
        state.busy = true; spinBtn.disabled = true; audio.spin();
        render([spec.symbols[1], spec.symbols[2], spec.symbols[3]], '...', false, true);

        addTimer(function () {
          if (wallet.mode === 'server') {
            if (!state.authenticated) {
              state.autoSpin = false; autoBtn.textContent = 'AUTO: OFF'; autoBtn.classList.remove('active');
              setBanner('Please sign in to play with non-cashable Virtual Points.', 'lose');
              state.busy = false; spinBtn.disabled = false;
              return;
            }
            wallet.playServerRound(state.bet, {}, makeRequestId(slug || 'c3r')).then(function (res) {
              if (!res || !res.ok) {
                state.autoSpin = false; autoBtn.textContent = 'AUTO: OFF'; autoBtn.classList.remove('active');
                setBanner((res && res.error) || 'Round could not be processed.', 'lose');
                state.busy = false; spinBtn.disabled = false;
                return;
              }
              var out = res.outcome || {};
              var r = Array.isArray(out.reels) ? out.reels.map(symByKey) : [spec.symbols[0], spec.symbols[0], spec.symbols[0]];
              var bVal = String(out.bonus_val || '—');
              var payout = round2(out.payout || 0);
              var label = String(out.summary || 'No match');
              applyServerEntry(res);
              render(r, bVal, payout > 0, false);
              if (payout >= state.bet * 5) audio.bigWin();
              else if (payout > 0) audio.win();
              else audio.lose();
              setBanner(payout > 0 ? ('7️⃣ WIN ' + fmt(payout) + ' PTS (' + label + ')!') : ('No match · Bonus Reel: ' + bVal), payout > 0 ? 'win' : 'lose');
              state.busy = false; spinBtn.disabled = false;
              if (state.autoSpin && !state.destroyed) addTimer(doSpin, 680);
            });
            return;
          }
          var r = [weightedPick(spec.symbols), weightedPick(spec.symbols), weightedPick(spec.symbols)];
          var bVal = bReel[randInt(0, bReel.length - 1)];
          if (secureRandom() < 0.28) {
            var forced = weightedPick(spec.symbols.slice(1));
            r = [forced, forced, forced];
          }
          var allMatch = r[0].k === r[1].k && r[1].k === r[2].k;
          var any7 = r.filter(function (x) { return x.k === '777' || x.k === 'R7'; }).length;
          var baseMult = allMatch ? r[0].v : (any7 >= 2 ? 1.5 : 0);
          var bonusM = 1;
          if (bVal === 'x2') bonusM = 2;
          else if (bVal === 'x3') bonusM = 3;
          else if (bVal === 'x5' || bVal === '+5x') bonusM = 5;
          else if (bVal === 'x7') bonusM = 7;
          else if (bVal === 'x10') bonusM = 10;
          else if (bVal === 'RESPIN' && baseMult === 0) { baseMult = 1.2; bonusM = 1; }
          var payout = round2(Math.min(100, baseMult * bonusM) * state.bet);
          render(r, bVal, payout > 0, false);
          var label = allMatch ? (r[0].l + '×3 ' + bVal) : (payout > 0 ? ('7s Bonus ' + bVal) : 'No match');
          commitRound(state.bet, payout, label).then(function () {
            if (payout >= state.bet * 5) audio.bigWin();
            else if (payout > 0) audio.win();
            else audio.lose();
            setBanner(payout > 0 ? ('7️⃣ WIN ' + fmt(payout) + ' PTS (' + label + ')!') : ('No match · Bonus Reel: ' + bVal), payout > 0 ? 'win' : 'lose');
            state.busy = false; spinBtn.disabled = false;
            if (state.autoSpin && !state.destroyed) addTimer(doSpin, 680);
          });
        }, 420);
      }
      spinBtn.addEventListener('click', doSpin);
    }

    /* =================================================================
     * ENGINE 4: CRASH / AVIATOR (Aviator, FlyX, High Flyer)
     * ================================================================= */
    function mountCrash() {
      var recent = [];
      stageEl.innerHTML =
        '<div class="qdg-stage-inner">' +
          '<div class="qdg-history-chips" data-el="chips"></div>' +
          '<div class="qdg-canvas-wrap">' +
            '<canvas data-el="cv" width="680" height="320"></canvas>' +
            '<div class="qdg-crash-overlay">' +
              '<div class="qdg-crash-mult" data-el="mult">1.00x</div>' +
              '<div class="qdg-crash-sub" data-el="sub">Ready for takeoff</div>' +
            '</div>' +
          '</div>' +
          '<div class="qdg-banner" data-el="banner">Set Bet + Auto Cashout, then tap FLY!</div>' +
        '</div>';

      ctrlEl.innerHTML =
        '<div class="qdg-ctrl-row">' + betControlsHtml() +
          '<label style="font-size:11px;font-weight:800;color:#fde68a;display:flex;align-items:center;gap:4px;">Auto <input type="number" class="qdg-auto-input" data-el="autocash" min="1.1" max="50" step="0.1" value="2.0">x</label>' +
        '</div>' +
        '<div class="qdg-ctrl-row">' +
          '<button type="button" class="qdg-main-btn" data-el="action">🚀 FLY (' + state.bet + ')</button>' +
        '</div>';

      var cv = stageEl.querySelector('[data-el="cv"]');
      var ctx = cv.getContext('2d');
      var multEl = stageEl.querySelector('[data-el="mult"]');
      var subEl = stageEl.querySelector('[data-el="sub"]');
      var chipsEl = stageEl.querySelector('[data-el="chips"]');
      var actBtn = ctrlEl.querySelector('[data-el="action"]');
      var autoIn = ctrlEl.querySelector('[data-el="autocash"]');

      var flying = false, cashedOut = false, crashPoint = 2.0, startTs = 0, currentM = 1.0, activeBet = 0;

      function renderChips() {
        if (!recent.length) {
          chipsEl.innerHTML = '<span style="font-size:10px;color:#94a3b8;font-weight:700;">No rounds recorded yet</span>';
          return;
        }
        chipsEl.innerHTML = recent.slice(0, 10).map(function (v) {
          var cls = v >= 10 ? 'mega' : (v >= 2 ? 'hi' : 'lo');
          return '<span class="qdg-chip ' + cls + '">' + v.toFixed(2) + 'x</span>';
        }).join('');
      }
      function drawScene(m, status) {
        var W = cv.width, H = cv.height;
        ctx.clearRect(0, 0, W, H);
        var grad = ctx.createLinearGradient(0, 0, 0, H);
        grad.addColorStop(0, spec.p1 || '#18181b');
        grad.addColorStop(1, '#030b14');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, W, H);

        // Grid lines
        ctx.strokeStyle = 'rgba(255,255,255,0.06)';
        ctx.lineWidth = 1;
        for (var gx = 60; gx < W; gx += 80) { ctx.beginPath(); ctx.moveTo(gx, 0); ctx.lineTo(gx, H); ctx.stroke(); }
        for (var gy = 40; gy < H; gy += 60) { ctx.beginPath(); ctx.moveTo(0, gy); ctx.lineTo(W, gy); ctx.stroke(); }

        var progress = Math.min(1, Math.log(Math.max(1, m)) / Math.log(12));
        var px = 38 + progress * (W - 95);
        var py = H - 36 - Math.pow(progress, 0.85) * (H - 110);

        // Area fill
        ctx.beginPath();
        ctx.moveTo(30, H - 30);
        ctx.quadraticCurveTo(30 + (px - 30) * 0.6, H - 30, px, py);
        ctx.lineTo(px, H - 30);
        ctx.closePath();
        ctx.fillStyle = status === 'crashed' ? 'rgba(239,68,68,0.22)' : (spec.trailColor || 'rgba(56,189,248,0.25)');
        ctx.fill();

        // Curve line
        ctx.beginPath();
        ctx.moveTo(30, H - 30);
        ctx.quadraticCurveTo(30 + (px - 30) * 0.6, H - 30, px, py);
        ctx.strokeStyle = status === 'crashed' ? '#ef4444' : (status === 'cashed' ? '#4ade80' : (spec.craftColor || '#ef4444'));
        ctx.lineWidth = 4;
        ctx.stroke();

        // Aircraft icon
        ctx.font = '32px sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(status === 'crashed' ? '💥' : (spec.craft || '✈️'), px, py - 8);
      }

      renderChips();
      drawScene(1.0, 'idle');
      bindBetControls(function () { if (!flying) actBtn.textContent = (spec.craft || '🚀') + ' FLY (' + state.bet + ')'; });

      var activeBetId = '';
      var roundNonce = 0;
      var pollTimer = null;
      var serverSpeedRate = spec.speedRate || 0.145;

      function stopPoll() {
        if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
      }

      function rollCrash() {
        var rtpFactor = Math.max(0.90, Math.min(0.98, theoreticalRtp / 100));
        var r = secureRandom();
        if (r < (1 - rtpFactor) * 1.4) return round2(rand(1.01, 1.12));
        var cp = rtpFactor / Math.max(0.015, 1 - secureRandom());
        return round2(Math.min(spec.maxCap || 50, Math.max(1.02, cp)));
      }

      function finishServerCrashView(res) {
        flying = false;
        cashedOut = true;
        stopPoll();
        var cp = Number(res.crash_point || currentM || 1);
        var exitM = Number(res.exit_mult || 0);
        var payout = round2(res.payout || 0);
        recent.unshift(cp);
        if (recent.length > 12) recent.pop();
        renderChips();
        if (res.won) {
          audio.bigWin();
          multEl.textContent = exitM.toFixed(2) + 'x';
          multEl.className = 'qdg-crash-mult cashed';
          subEl.textContent = 'CASHED OUT @ ' + exitM.toFixed(2) + 'x!';
          setBanner('🎉 WIN ' + fmt(payout) + ' PTS at ' + exitM.toFixed(2) + 'x!', 'win');
          drawScene(exitM, 'cashed');
        } else {
          audio.crash();
          multEl.textContent = cp.toFixed(2) + 'x';
          multEl.className = 'qdg-crash-mult crashed';
          subEl.textContent = 'FLEW AWAY!';
          setBanner('💥 Crashed at ' + cp.toFixed(2) + 'x — Lost ' + fmt(activeBet) + ' PTS', 'lose');
          drawScene(cp, 'crashed');
        }
        applyServerEntry({ ok: true, balance: res.balance, entry: res.entry, duplicate: res.duplicate });
        activeBetId = '';
        actBtn.className = 'qdg-main-btn';
        actBtn.disabled = false;
        actBtn.textContent = (spec.craft || '🚀') + ' FLY (' + state.bet + ')';
      }

      function settleCrash(won, exitMult) {
        flying = false;
        stopPoll();
        recent.unshift(crashPoint);
        if (recent.length > 12) recent.pop();
        renderChips();
        var payout = won ? round2(activeBet * exitMult) : 0;
        var rHash = makeRoundHash(slug, wallet.clientSeed, roundNonce);
        var settleId = activeBetId || makeRequestId(slug || 'crash');
        activeBetId = '';
        var summary = won ? ('Cashed @ ' + exitMult.toFixed(2) + 'x') : ('Crashed @ ' + crashPoint.toFixed(2) + 'x');
        var done = commitRound(activeBet, payout, summary, settleId);
        Promise.resolve(done).then(function () {
          actBtn.className = 'qdg-main-btn';
          actBtn.disabled = false;
          actBtn.textContent = (spec.craft || '🚀') + ' FLY (' + state.bet + ')';
        });
      }

      function doCashOut() {
        if (!flying || cashedOut) return;
        cashedOut = true;
        if (wallet.mode === 'server') {
          stopPoll();
          actBtn.disabled = true;
          var rId = activeBetId;
          wallet.crashCashout(rId, makeRequestId(slug || 'co')).then(function (res) {
            if (!res || !res.ok) {
              flying = false;
              activeBetId = '';
              setBanner((res && res.error) || 'Cashout could not be processed.', 'lose');
              actBtn.className = 'qdg-main-btn';
              actBtn.disabled = false;
              actBtn.textContent = (spec.craft || '🚀') + ' FLY (' + state.bet + ')';
              return;
            }
            finishServerCrashView(res);
          });
          return;
        }
        var exitM = round2(currentM);
        audio.bigWin();
        multEl.className = 'qdg-crash-mult cashed';
        subEl.textContent = 'CASHED OUT @ ' + exitM.toFixed(2) + 'x!';
        setBanner('🎉 WIN ' + fmt(activeBet * exitM) + ' PTS at ' + exitM.toFixed(2) + 'x!', 'win');
        drawScene(exitM, 'cashed');
        settleCrash(true, exitM);
      }

      function beginServerFlightLoop(roundId, speedRate) {
        flying = true;
        cashedOut = false;
        activeBetId = roundId;
        serverSpeedRate = speedRate || spec.speedRate || 0.145;
        currentM = 1.0;
        startTs = performance.now();
        audio.spin();
        multEl.className = 'qdg-crash-mult';
        subEl.textContent = 'In flight — server-verified!';
        actBtn.disabled = false;
        actBtn.className = 'qdg-main-btn danger';
        actBtn.textContent = 'CASH OUT @ 1.00x';
        setBanner('Flight live! Tap CASH OUT before crash.', '');

        stopPoll();
        pollTimer = setInterval(function () {
          if (!flying || cashedOut || state.destroyed) { stopPoll(); return; }
          wallet.crashCheck(activeBetId).then(function (res) {
            if (!flying || cashedOut || state.destroyed || !res || !res.ok) return;
            if (res.settled) {
              finishServerCrashView(res);
            }
          });
        }, 450);

        function stepServer(now) {
          if (!flying || cashedOut || state.destroyed) return;
          var t = (now - startTs) / 1000;
          currentM = round2(Math.min(spec.maxCap || 50, Math.exp(serverSpeedRate * t)));
          multEl.textContent = currentM.toFixed(2) + 'x';
          actBtn.textContent = 'CASH OUT (' + fmt(activeBet * currentM) + ')';
          drawScene(currentM, 'fly');
          state.rafIds.push(requestAnimationFrame(stepServer));
        }
        state.rafIds.push(requestAnimationFrame(stepServer));
      }

      function beginFlightLoop() {
        flying = true;
        cashedOut = false;
        roundNonce++;
        crashPoint = rollCrash();
        currentM = 1.0;
        startTs = performance.now();
        audio.spin();
        multEl.className = 'qdg-crash-mult';
        subEl.textContent = 'In flight — cash out!';
        actBtn.disabled = false;
        actBtn.className = 'qdg-main-btn danger';
        actBtn.textContent = 'CASH OUT @ 1.00x';
        setBanner('Flight live! Tap CASH OUT before crash.', '');

        var autoTarget = Math.max(1.1, Number(autoIn.value) || 0);
        function step(now) {
          if (!flying || cashedOut || state.destroyed) return;
          var t = (now - startTs) / 1000;
          currentM = round2(Math.exp((spec.speedRate || 0.145) * t));
          if (currentM >= autoTarget && autoTarget >= 1.1 && currentM < crashPoint) {
            currentM = autoTarget;
            doCashOut();
            return;
          }
          if (currentM >= crashPoint) {
            currentM = crashPoint;
            multEl.textContent = crashPoint.toFixed(2) + 'x';
            multEl.className = 'qdg-crash-mult crashed';
            subEl.textContent = 'FLEW AWAY!';
            drawScene(crashPoint, 'crashed');
            audio.crash();
            setBanner('💥 Crashed at ' + crashPoint.toFixed(2) + 'x — Lost ' + fmt(activeBet) + ' PTS', 'lose');
            settleCrash(false, 0);
            return;
          }
          multEl.textContent = currentM.toFixed(2) + 'x';
          actBtn.textContent = 'CASH OUT (' + fmt(activeBet * currentM) + ')';
          drawScene(currentM, 'fly');
          state.rafIds.push(requestAnimationFrame(step));
        }
        state.rafIds.push(requestAnimationFrame(step));
      }

      function startFlight() {
        if (flying || state.destroyed || actBtn.disabled) return;
        if (wallet.mode === 'server') {
          if (!state.authenticated) {
            setBanner('Please sign in to play with non-cashable Virtual Points.', 'lose');
            return;
          }
          if (state.bet > state.balance) {
            setBanner('Insufficient balance — lower your bet or check your Game Wallet balance.', 'lose');
            return;
          }
          activeBet = state.bet;
          var autoVal = Number(autoIn.value) || 0;
          var startReqId = makeRequestId(slug || 'crash');
          actBtn.disabled = true;
          setBanner('Launching server-verified flight...', '');
          wallet.crashStart(activeBet, autoVal >= 1.1 ? autoVal : 0, startReqId).then(function (res) {
            if (state.destroyed) return;
            if (!res || !res.ok) {
              actBtn.disabled = false;
              setBanner((res && res.error) || 'Flight could not be started.', 'lose');
              return;
            }
            state.balance = round2(res.balance);
            updateHud();
            beginServerFlightLoop(res.round_id, res.speed_rate);
          });
          return;
        }
        if (state.bet > state.balance) {
          setBanner('Insufficient balance — lower your bet or check your Game Wallet balance.', 'lose');
          return;
        }
        activeBet = state.bet;
        activeBetId = makeRequestId(slug || 'crash');
        beginFlightLoop();
      }

      actBtn.addEventListener('click', function () {
        if (flying) doCashOut();
        else startFlight();
      });
    }

    /* =================================================================
     * ENGINE 5: FISH SHOOTING ARCADE (Mermaid's Treasure, Fortune Koi, Ocean King)
     * ================================================================= */
    function mountFish() {
      var targets = spec.targets || [
        { n: 'Fish', i: '🐠', m: 2, r: 18, s: 1.4 },
        { n: 'Shark', i: '🦈', m: 12, r: 28, s: 2.0 }
      ];
      var fishFreePlayOnly = (wallet.mode === 'server' && !state.pointsEnabled);
      if (fishFreePlayOnly) {
        var fishBanner = stageEl.querySelector('[data-el="banner"]');
        if (fishBanner) fishBanner.textContent = 'Visual Free-Play Only — PTS scoring is disabled for canvas arcade games.';
      }
      stageEl.innerHTML =
        '<div class="qdg-stage-inner">' +
          '<div class="qdg-note-strip"><span><strong>' + esc(title) + '</strong> · ' + (fishFreePlayOnly ? 'Visual Free-Play Only (No PTS Changes)' : 'Tap/Click Fish to Shoot!') + '</span><span>Boss: ' + esc(targets[targets.length - 1].n) + ' ' + targets[targets.length - 1].m + 'x</span></div>' +
          '<div class="qdg-canvas-wrap">' +
            '<canvas data-el="cv" width="680" height="360" style="cursor:crosshair;"></canvas>' +
          '</div>' +
          '<div class="qdg-banner" data-el="banner">' + (fishFreePlayOnly ? 'Visual Free-Play mode: no Virtual PTS are deducted or awarded.' : 'Aim anywhere on the water to fire your cannon!') + '</div>' +
        '</div>';

      ctrlEl.innerHTML = '<div class="qdg-ctrl-row"><span style="font-size:11px;font-weight:800;color:#fde68a;">' + (fishFreePlayOnly ? 'Visual Free-Play Arcade (Points Disabled on Server)' : 'Cannon Power:') + '</span>' + (fishFreePlayOnly ? '' : betControlsHtml()) + '</div>';
      if (!fishFreePlayOnly) bindBetControls();

      var cv = stageEl.querySelector('[data-el="cv"]');
      var ctx = cv.getContext('2d');
      var W = cv.width, H = cv.height;
      var cannonAngle = -Math.PI / 2;
      var fish = [], bullets = [], pops = [];

      function spawnFish() {
        var t = targets[secureRandom() < 0.14 ? targets.length - 1 : randInt(0, targets.length - 2)];
        var left = secureRandom() < 0.5;
        fish.push({
          t: t, x: left ? -36 : W + 36, y: rand(42, H - 96),
          vx: (left ? 1 : -1) * t.s * rand(0.9, 1.35),
          hp: t.m >= 20 ? 2 : 1, maxHp: t.m >= 20 ? 2 : 1,
          phase: rand(0, 6.28)
        });
      }
      for (var i = 0; i < 9; i++) {
        spawnFish();
        fish[i].x = rand(40, W - 40);
      }

      function fireAt(cx, cy) {
        if (state.destroyed) return;
        if (!fishFreePlayOnly && state.bet > state.balance) {
          setBanner('Insufficient Game Wallet PTS.', 'lose');
          return;
        }
        var bx = W / 2, by = H - 22;
        cannonAngle = Math.atan2(cy - by, cx - bx);
        if (cannonAngle > -0.15) cannonAngle = -0.15;
        if (cannonAngle < -Math.PI + 0.15) cannonAngle = -Math.PI + 0.15;
        audio.shoot();
        var shotBet = fishFreePlayOnly ? 0 : state.bet;
        bullets.push({
          x: bx + Math.cos(cannonAngle) * 26,
          y: by + Math.sin(cannonAngle) * 26,
          vx: Math.cos(cannonAngle) * 9.5,
          vy: Math.sin(cannonAngle) * 9.5,
          bet: shotBet,
          life: 90
        });
      }

      cv.addEventListener('pointerdown', function (ev) {
        var rect = cv.getBoundingClientRect();
        var sx = ((ev.clientX - rect.left) / rect.width) * W;
        var sy = ((ev.clientY - rect.top) / rect.height) * H;
        fireAt(sx, sy);
      });

      function loop() {
        if (state.destroyed) return;
        var bg = ctx.createLinearGradient(0, 0, 0, H);
        bg.addColorStop(0, spec.bgTop || '#0369a1');
        bg.addColorStop(1, spec.bgBot || '#041e38');
        ctx.fillStyle = bg;
        ctx.fillRect(0, 0, W, H);

        // Ambient bubbles
        ctx.fillStyle = 'rgba(255,255,255,0.08)';
        var nowT = performance.now() / 1000;
        for (var b = 0; b < 10; b++) {
          var bux = (b * 73 + 20) % W;
          var buy = H - ((nowT * (18 + b * 3) + b * 40) % H);
          ctx.beginPath(); ctx.arc(bux, buy, 3 + (b % 3), 0, Math.PI * 2); ctx.fill();
        }

        // Update & draw fish
        for (var i = fish.length - 1; i >= 0; i--) {
          var f = fish[i];
          f.x += f.vx;
          f.y += Math.sin(nowT * 2.5 + f.phase) * 0.45;
          if (f.x < -60 || f.x > W + 60) { fish.splice(i, 1); spawnFish(); continue; }
          ctx.save();
          ctx.translate(f.x, f.y);
          if (f.vx < 0) ctx.scale(-1, 1);
          ctx.font = Math.round(f.t.r * 1.45) + 'px sans-serif';
          ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
          ctx.fillText(f.t.i, 0, 0);
          ctx.restore();
          ctx.font = 'bold 10px sans-serif';
          ctx.fillStyle = '#fde047';
          ctx.textAlign = 'center';
          ctx.fillText(f.t.m + 'x', f.x, f.y + f.t.r + 6);
        }

        // Update bullets & collision
        for (var j = bullets.length - 1; j >= 0; j--) {
          var bl = bullets[j];
          bl.x += bl.vx; bl.y += bl.vy; bl.life--;
          var hitIdx = -1;
          for (var k = 0; k < fish.length; k++) {
            var ff = fish[k];
            var dx = bl.x - ff.x, dy = bl.y - ff.y;
            if (dx * dx + dy * dy <= (ff.t.r + 8) * (ff.t.r + 8)) { hitIdx = k; break; }
          }
          if (hitIdx !== -1) {
            var target = fish[hitIdx];
            bullets.splice(j, 1);
            var catchChance = Math.max(0.18, Math.min(0.78, 1.05 / Math.sqrt(target.t.m)));
            if (secureRandom() < catchChance || target.hp <= 0) {
              audio.pop();
              if (fishFreePlayOnly) {
                pops.push({ x: target.x, y: target.y, txt: 'FREE HIT!', life: 45, col: '#38bdf8' });
                setBanner('🎯 Caught ' + target.t.n + ' (Visual Free-Play — no PTS changed)', 'win');
              } else {
                var winPts = round2(bl.bet * target.t.m);
                pops.push({ x: target.x, y: target.y, txt: '+' + fmt(winPts), life: 45, col: '#4ade80' });
                commitRound(bl.bet, winPts, 'Caught ' + target.t.n + ' (' + target.t.m + 'x)');
                setBanner('🎯 Caught ' + target.t.n + '! WIN +' + fmt(winPts) + ' PTS', 'win');
              }
              fish.splice(hitIdx, 1); spawnFish();
            } else {
              target.hp--;
              pops.push({ x: target.x, y: target.y, txt: 'HIT!', life: 28, col: '#fde047' });
              if (!fishFreePlayOnly) commitRound(bl.bet, 0, 'Shot ' + target.t.n + ' (missed)');
            }
            continue;
          }
          if (bl.x < 0 || bl.x > W || bl.y < 0 || bl.y > H || bl.life <= 0) {
            bullets.splice(j, 1);
            if (!fishFreePlayOnly) commitRound(bl.bet, 0, 'Missed shot');
            continue;
          }
          ctx.beginPath();
          ctx.arc(bl.x, bl.y, 5, 0, Math.PI * 2);
          ctx.fillStyle = spec.cannonColor || '#facc15';
          ctx.fill();
        }

        // Draw floating pops
        for (var p = pops.length - 1; p >= 0; p--) {
          var pp = pops[p];
          pp.y -= 0.9; pp.life--;
          ctx.font = 'bold 14px sans-serif';
          ctx.fillStyle = pp.col;
          ctx.textAlign = 'center';
          ctx.fillText(pp.txt, pp.x, pp.y);
          if (pp.life <= 0) pops.splice(p, 1);
        }

        // Draw Cannon
        ctx.save();
        ctx.translate(W / 2, H - 18);
        ctx.rotate(cannonAngle + Math.PI / 2);
        ctx.fillStyle = spec.cannonColor || '#facc15';
        ctx.fillRect(-8, -32, 16, 30);
        ctx.restore();
        ctx.beginPath(); ctx.arc(W / 2, H - 14, 20, 0, Math.PI * 2);
        ctx.fillStyle = '#0f172a'; ctx.fill();
        ctx.strokeStyle = spec.cannonColor || '#facc15'; ctx.lineWidth = 3; ctx.stroke();

        state.rafIds.push(requestAnimationFrame(loop));
      }
      state.rafIds.push(requestAnimationFrame(loop));
    }

    /* =================================================================
     * ENGINE 6: LIVE PRIZE WHEEL (Funky Time, Mega Wheel, Crazy Time)
     * ================================================================= */
    function mountWheel() {
      var segDefs = spec.segments || [
        { id: '1', label: '1', mult: 2, color: '#3b82f6', count: 7 },
        { id: '2', label: '2', mult: 3, color: '#22c55e', count: 5 },
        { id: '5', label: '5', mult: 6, color: '#f59e0b', count: 3 },
        { id: 'BONUS', label: 'BONUS', mult: 15, color: '#ec4899', count: 1 }
      ];
      var slices = [];
      segDefs.forEach(function (d) {
        for (var i = 0; i < (d.count || 1); i++) slices.push(d);
      });
      // Interleave slices evenly
      slices.sort(function (a, b) { return (a.mult % 7) - (b.mult % 7); });
      var selectedId = segDefs[0].id;
      var angle = 0;

      stageEl.innerHTML =
        '<div class="qdg-stage-inner">' +
          '<div class="qdg-banner" data-el="banner">Pick a wheel segment below & spin!</div>' +
          '<div class="qdg-canvas-wrap" style="max-width:340px;background:transparent;border:0;box-shadow:none;">' +
            '<canvas data-el="cv" width="320" height="320"></canvas>' +
          '</div>' +
          '<div class="qdg-wheel-bets" data-el="bets"></div>' +
        '</div>';

      ctrlEl.innerHTML =
        '<div class="qdg-ctrl-row">' + betControlsHtml() + '</div>' +
        '<div class="qdg-ctrl-row"><button type="button" class="qdg-main-btn gold" data-el="spin">🎡 SPIN WHEEL (' + state.bet + ')</button></div>';

      var cv = stageEl.querySelector('[data-el="cv"]');
      var ctx = cv.getContext('2d');
      var betsEl = stageEl.querySelector('[data-el="bets"]');
      var spinBtn = ctrlEl.querySelector('[data-el="spin"]');

      function renderBets() {
        betsEl.innerHTML = segDefs.map(function (d) {
          return '<button type="button" class="qdg-seg-btn' + (d.id === selectedId ? ' active' : '') + '" data-seg="' + esc(d.id) + '" style="background:' + d.color + '44;">' +
            esc(d.label) + '<small>Pays ' + d.mult + 'x</small></button>';
        }).join('');
        betsEl.querySelectorAll('[data-seg]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            if (state.busy) return;
            selectedId = btn.getAttribute('data-seg');
            audio.click();
            renderBets();
          });
        });
      }
      function drawWheel(rot) {
        var W = cv.width, H = cv.height, cx = W / 2, cy = H / 2, r = 138;
        ctx.clearRect(0, 0, W, H);
        var step = (Math.PI * 2) / slices.length;
        slices.forEach(function (s, idx) {
          var a0 = rot + idx * step, a1 = a0 + step;
          ctx.beginPath(); ctx.moveTo(cx, cy); ctx.arc(cx, cy, r, a0, a1); ctx.closePath();
          ctx.fillStyle = s.color; ctx.fill();
          ctx.strokeStyle = 'rgba(255,255,255,0.4)'; ctx.lineWidth = 2; ctx.stroke();
          ctx.save();
          ctx.translate(cx, cy); ctx.rotate(a0 + step / 2);
          ctx.textAlign = 'right'; ctx.fillStyle = '#fff'; ctx.font = 'bold 11px sans-serif';
          ctx.fillText(s.label, r - 12, 4);
          ctx.restore();
        });
        ctx.beginPath(); ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.strokeStyle = '#fde047'; ctx.lineWidth = 6; ctx.stroke();
        ctx.beginPath(); ctx.arc(cx, cy, 24, 0, Math.PI * 2);
        ctx.fillStyle = '#0b2419'; ctx.fill();
        ctx.strokeStyle = '#fde047'; ctx.lineWidth = 4; ctx.stroke();
        // Top pointer
        ctx.beginPath();
        ctx.moveTo(cx - 12, 8); ctx.lineTo(cx + 12, 8); ctx.lineTo(cx, 32); ctx.closePath();
        ctx.fillStyle = '#fde047'; ctx.fill(); ctx.strokeStyle = '#111827'; ctx.lineWidth = 2; ctx.stroke();
      }
      renderBets();
      drawWheel(angle);
      bindBetControls(function () { spinBtn.textContent = '🎡 SPIN WHEEL (' + state.bet + ')'; });

      spinBtn.addEventListener('click', function () {
        if (state.busy || state.destroyed) return;
        if (wallet.mode === 'server' && !state.authenticated) {
          setBanner('Please sign in to play with non-cashable Virtual Points.', 'lose');
          return;
        }
        if (state.bet > state.balance) { setBanner('Insufficient balance — request credits or deposit via Admin.', 'lose'); return; }
        state.busy = true; spinBtn.disabled = true; audio.spin();

        function animateToSlice(winSliceIdx, onDone) {
          var step = (Math.PI * 2) / slices.length;
          var targetAngle = angle + Math.PI * 2 * 5 + ((-Math.PI / 2 - (winSliceIdx * step + step / 2)) - angle) % (Math.PI * 2);
          if (targetAngle < angle + Math.PI * 6) targetAngle += Math.PI * 2;
          var startA = angle, t0 = performance.now(), dur = 2600;
          var lastTickIdx = -1;
          function anim(now) {
            if (state.destroyed) return;
            var p = Math.min(1, (now - t0) / dur);
            var ease = 1 - Math.pow(1 - p, 3);
            angle = startA + (targetAngle - startA) * ease;
            drawWheel(angle);
            var curIdx = Math.floor(angle / step);
            if (curIdx !== lastTickIdx) { lastTickIdx = curIdx; if (p < 0.92) audio.tick(); }
            if (p < 1) { state.rafIds.push(requestAnimationFrame(anim)); return; }
            onDone();
          }
          state.rafIds.push(requestAnimationFrame(anim));
        }

        if (wallet.mode === 'server') {
          wallet.playServerRound(state.bet, { pick: selectedId }, makeRequestId(slug || 'wheel')).then(function (res) {
            if (!res || !res.ok) {
              setBanner((res && res.error) || 'Spin could not be processed.', 'lose');
              state.busy = false; spinBtn.disabled = false;
              return;
            }
            var out = res.outcome || {};
            var winSliceIdx = Number(out.slice_index || 0);
            animateToSlice(winSliceIdx, function () {
              applyServerEntry(res);
              var hit = Boolean(out.hit);
              var payout = round2(out.payout || 0);
              var lbl = String(out.landed_label || '');
              var mult = Number(out.landed_mult || 0);
              if (hit) audio.bigWin(); else audio.lose();
              setBanner(hit ? ('🎡 WIN ' + fmt(payout) + ' PTS on ' + lbl + ' (' + mult + 'x)!') : ('Wheel landed on ' + lbl + ' — try again!'), hit ? 'win' : 'lose');
              state.busy = false; spinBtn.disabled = false;
            });
          });
          return;
        }

        var localIdx = randInt(0, slices.length - 1);
        animateToSlice(localIdx, function () {
          var landed = slices[localIdx];
          var hit = landed.id === selectedId;
          var payout = hit ? round2(state.bet * landed.mult) : 0;
          commitRound(state.bet, payout, 'Landed ' + landed.label + (hit ? ' (WIN ' + landed.mult + 'x)' : ' (Pick: ' + selectedId + ')')).then(function () {
            if (hit) audio.bigWin(); else audio.lose();
            setBanner(hit ? ('🎡 WIN ' + fmt(payout) + ' PTS on ' + landed.label + ' (' + landed.mult + 'x)!') : ('Wheel landed on ' + landed.label + ' — try again!'), hit ? 'win' : 'lose');
            state.busy = false; spinBtn.disabled = false;
          });
        });
      });
    }

    /* =================================================================
     * ENGINE 7: POKER / CARDS (Royal Ace 5-card Draw & Poker Kingdom 3-card)
     * ================================================================= */
    function mountPoker() {
      var isKingdom = spec.pokerMode === 'kingdom_3card';
      var deck = [], hand = [], dealer = [], held = [false, false, false, false, false], phase = 'deal';

      if (isKingdom) {
        stageEl.innerHTML =
          '<div class="qdg-stage-inner">' +
            '<div class="qdg-banner" data-el="banner">Tap DEAL to start a 3-Card Kingdom Showdown!</div>' +
            '<div class="qdg-poker-area">' +
              '<div style="font-size:11px;font-weight:800;color:#fca5a5;">DEALER HAND</div>' +
              '<div class="qdg-cards-row" data-el="dealer"></div>' +
              '<div style="font-size:11px;font-weight:800;color:#86efac;margin-top:6px;">YOUR HAND</div>' +
              '<div class="qdg-cards-row" data-el="player"></div>' +
            '</div>' +
          '</div>';
        ctrlEl.innerHTML =
          '<div class="qdg-ctrl-row">' + betControlsHtml() + '</div>' +
          '<div class="qdg-ctrl-row">' +
            '<button type="button" class="qdg-sub-btn" data-el="fold" disabled>FOLD (½ Back)</button>' +
            '<button type="button" class="qdg-main-btn gold" data-el="deal">DEAL (' + state.bet + ')</button>' +
          '</div>';

        var dEl = stageEl.querySelector('[data-el="dealer"]');
        var pEl = stageEl.querySelector('[data-el="player"]');
        var dealBtn = ctrlEl.querySelector('[data-el="deal"]');
        var foldBtn = ctrlEl.querySelector('[data-el="fold"]');

        function drawCards(el, cards, hidden) {
          el.innerHTML = cards.map(function (c) {
            if (hidden) return '<div class="qdg-card back"></div>';
            return '<div class="qdg-card' + (c.red ? ' red' : '') + '"><div class="qdg-card-corner">' + esc(c.rank) + '<br>' + esc(c.suit) + '</div><div class="qdg-card-mid">' + esc(c.suit) + '</div></div>';
          }).join('');
        }
        drawCards(dEl, [1,2,3], true);
        drawCards(pEl, [1,2,3], true);
        bindBetControls(function () { if (phase === 'deal') dealBtn.textContent = 'DEAL (' + state.bet + ')'; });

        var activePokerRoundId = '';

        foldBtn.addEventListener('click', function () {
          if (phase !== 'act') return;
          if (wallet.mode === 'server') {
            foldBtn.disabled = true; dealBtn.disabled = true;
            wallet.pokerAct(activePokerRoundId, { decision: 'fold' }, makeRequestId(slug || 'pfold')).then(function (res) {
              activePokerRoundId = '';
              phase = 'deal'; dealBtn.disabled = false; dealBtn.textContent = 'DEAL (' + state.bet + ')';
              if (res && res.ok) {
                applyServerEntry(res);
                audio.lose(); setBanner('Folded — half stake returned.', 'lose');
              } else {
                setBanner((res && res.error) || 'Action failed.', 'lose');
              }
            });
            return;
          }
          phase = 'deal'; foldBtn.disabled = true;
          dealBtn.textContent = 'DEAL (' + state.bet + ')';
          commitRound(state.bet, round2(state.bet * 0.5), 'Folded hand').then(function () {
            audio.lose(); setBanner('Folded — half stake returned.', 'lose');
          });
        });

        dealBtn.addEventListener('click', function () {
          if (phase === 'deal') {
            if (wallet.mode === 'server') {
              if (!state.authenticated) { setBanner('Please sign in to play with non-cashable Virtual Points.', 'lose'); return; }
              if (state.bet > state.balance) { setBanner('Insufficient balance — request credits or deposit via Admin.', 'lose'); return; }
              dealBtn.disabled = true;
              wallet.pokerDeal(state.bet, makeRequestId(slug || 'pdeal')).then(function (res) {
                dealBtn.disabled = false;
                if (!res || !res.ok) { setBanner((res && res.error) || 'Deal failed.', 'lose'); return; }
                activePokerRoundId = res.round_id;
                hand = res.hand || [];
                state.balance = round2(res.balance);
                updateHud();
                drawCards(dEl, [1,2,3], true); drawCards(pEl, hand, false);
                phase = 'act'; foldBtn.disabled = false;
                dealBtn.textContent = 'PLAY SHOWDOWN';
                audio.click();
                setBanner('Hand: ' + String(res.player_eval_preview || 'Ready') + ' — PLAY or FOLD!', '');
              });
              return;
            }
            if (state.bet > state.balance) { setBanner('Insufficient balance — request credits or deposit via Admin.', 'lose'); return; }
            deck = makeDeck(); hand = deck.splice(0, 3); dealer = deck.splice(0, 3);
            drawCards(dEl, dealer, true); drawCards(pEl, hand, false);
            phase = 'act'; foldBtn.disabled = false;
            dealBtn.textContent = 'PLAY SHOWDOWN';
            audio.click();
            setBanner('Hand: ' + eval3CardPoker(hand).name + ' — PLAY or FOLD!', '');
          } else {
            if (wallet.mode === 'server') {
              foldBtn.disabled = true; dealBtn.disabled = true;
              wallet.pokerAct(activePokerRoundId, { decision: 'play' }, makeRequestId(slug || 'pplay')).then(function (res) {
                activePokerRoundId = '';
                phase = 'deal'; dealBtn.disabled = false; dealBtn.textContent = 'DEAL (' + state.bet + ')';
                if (!res || !res.ok) { setBanner((res && res.error) || 'Showdown failed.', 'lose'); return; }
                var out = res.outcome || {};
                drawCards(dEl, out.dealer || [1,2,3], false);
                applyServerEntry(res);
                var payout = round2(out.payout || 0);
                var peName = (out.player_eval && out.player_eval.name) || '';
                var deName = (out.dealer_eval && out.dealer_eval.name) || '';
                var won = out.outcome === 'win', tie = out.outcome === 'tie';
                if (won) audio.bigWin(); else audio.lose();
                setBanner(won ? ('👑 YOU WIN ' + fmt(payout) + ' PTS (' + peName + ' beats ' + deName + ')!') : (tie ? 'PUSH — Bet returned!' : ('Dealer wins (' + deName + ' beats ' + peName + ')')), won ? 'win' : (tie ? '' : 'lose'));
              });
              return;
            }
            drawCards(dEl, dealer, false);
            var pe = eval3CardPoker(hand), de = eval3CardPoker(dealer);
            var won = pe.score > de.score, tie = pe.score === de.score;
            var mult = won ? (2 + (pe.bonus >= 2 ? pe.bonus : 0)) : (tie ? 1 : 0);
            var payout = round2(state.bet * mult);
            phase = 'deal'; foldBtn.disabled = true;
            dealBtn.textContent = 'DEAL (' + state.bet + ')';
            commitRound(state.bet, payout, pe.name + ' vs ' + de.name).then(function () {
              if (won) audio.bigWin(); else audio.lose();
              setBanner(won ? ('👑 YOU WIN ' + fmt(payout) + ' PTS (' + pe.name + ' beats ' + de.name + ')!') : (tie ? 'PUSH — Bet returned!' : ('Dealer wins (' + de.name + ' beats ' + pe.name + ')')), won ? 'win' : (tie ? '' : 'lose'));
            });
          }
        });
        return;
      }

      /* 5-Card Video Poker (Royal Ace) */
      var payRows = [
        ['Royal Flush', '100x'], ['Straight Flush', '40x'], ['Four of a Kind', '20x'],
        ['Full House', '9x'], ['Flush', '6x'], ['Straight', '4x'],
        ['Three of a Kind', '3x'], ['Two Pair', '2x'], ['Jacks or Better', '1.5x']
      ];
      stageEl.innerHTML =
        '<div class="qdg-stage-inner">' +
          '<div class="qdg-paytable" data-el="pt">' + payRows.map(function (r) {
            return '<div class="qdg-pay-row" data-hr="' + esc(r[0]) + '"><span>' + esc(r[0]) + '</span><strong>' + esc(r[1]) + '</strong></div>';
          }).join('') + '</div>' +
          '<div class="qdg-banner" data-el="banner">Tap DEAL to start Royal Ace Video Poker!</div>' +
          '<div class="qdg-cards-row" data-el="cards"></div>' +
        '</div>';
      ctrlEl.innerHTML =
        '<div class="qdg-ctrl-row">' + betControlsHtml() + '</div>' +
        '<div class="qdg-ctrl-row"><button type="button" class="qdg-main-btn gold" data-el="deal">DEAL (' + state.bet + ')</button></div>';

      var cardsEl = stageEl.querySelector('[data-el="cards"]');
      var dealBtn = ctrlEl.querySelector('[data-el="deal"]');

      function renderHand(hidden) {
        cardsEl.innerHTML = (hand.length ? hand : [0,1,2,3,4]).map(function (c, i) {
          if (hidden || !hand.length) return '<div class="qdg-card back"></div>';
          return '<button type="button" class="qdg-card' + (c.red ? ' red' : '') + (held[i] ? ' held' : '') + '" data-hi="' + i + '">' +
            '<div class="qdg-card-corner">' + esc(c.rank) + '<br>' + esc(c.suit) + '</div>' +
            '<div class="qdg-card-mid">' + esc(c.suit) + '</div>' +
            (held[i] ? '<span class="qdg-card-hold-tag">HOLD</span>' : '') +
          '</button>';
        }).join('');
        cardsEl.querySelectorAll('[data-hi]').forEach(function (el) {
          el.addEventListener('click', function () {
            if (phase !== 'hold') return;
            var idx = Number(el.getAttribute('data-hi'));
            held[idx] = !held[idx];
            audio.click();
            renderHand(false);
          });
        });
      }
      function highlightPay(name) {
        stageEl.querySelectorAll('.qdg-pay-row').forEach(function (r) {
          r.classList.toggle('hit', r.getAttribute('data-hr') === name);
        });
      }
      renderHand(true);
      bindBetControls(function () { if (phase === 'deal') dealBtn.textContent = 'DEAL (' + state.bet + ')'; });

      var activeVpRoundId = '';

      dealBtn.addEventListener('click', function () {
        if (phase === 'deal') {
          if (wallet.mode === 'server') {
            if (!state.authenticated) { setBanner('Please sign in to play with non-cashable Virtual Points.', 'lose'); return; }
            if (state.bet > state.balance) { setBanner('Insufficient balance — request credits or deposit via Admin.', 'lose'); return; }
            dealBtn.disabled = true;
            wallet.pokerDeal(state.bet, makeRequestId(slug || 'vpdeal')).then(function (res) {
              dealBtn.disabled = false;
              if (!res || !res.ok) { setBanner((res && res.error) || 'Deal failed.', 'lose'); return; }
              activeVpRoundId = res.round_id;
              hand = res.hand || [];
              held = [false, false, false, false, false];
              state.balance = round2(res.balance);
              updateHud();
              phase = 'hold'; highlightPay('');
              renderHand(false);
              dealBtn.textContent = 'DRAW CARDS';
              audio.click();
              setBanner('Tap cards to HOLD, then press DRAW CARDS.', '');
            });
            return;
          }
          if (state.bet > state.balance) { setBanner('Insufficient balance — request credits or deposit via Admin.', 'lose'); return; }
          deck = makeDeck(); hand = deck.splice(0, 5); held = [false, false, false, false, false];
          phase = 'hold'; highlightPay('');
          renderHand(false);
          dealBtn.textContent = 'DRAW CARDS';
          audio.click();
          setBanner('Tap cards to HOLD, then press DRAW CARDS.', '');
        } else {
          if (wallet.mode === 'server') {
            dealBtn.disabled = true;
            wallet.pokerAct(activeVpRoundId, { hold: held.slice(0, 5).map(Boolean) }, makeRequestId(slug || 'vpdraw')).then(function (res) {
              activeVpRoundId = '';
              phase = 'deal'; dealBtn.disabled = false; dealBtn.textContent = 'DEAL (' + state.bet + ')';
              if (!res || !res.ok) { setBanner((res && res.error) || 'Draw failed.', 'lose'); return; }
              var out = res.outcome || {};
              hand = out.hand || hand;
              renderHand(false);
              var ev = out.eval || { name: 'High Card', mult: 0 };
              highlightPay(ev.name);
              var payout = round2(out.payout || 0);
              applyServerEntry(res);
              if (payout >= state.bet * 4) audio.bigWin();
              else if (payout > 0) audio.win();
              else audio.lose();
              setBanner(payout > 0 ? ('🃏 ' + ev.name + '! WIN ' + fmt(payout) + ' PTS!') : (ev.name + ' — No payout'), payout > 0 ? 'win' : 'lose');
            });
            return;
          }
          for (var i = 0; i < 5; i++) {
            if (!held[i]) hand[i] = deck.pop();
          }
          renderHand(false);
          var ev = eval5CardPoker(hand);
          highlightPay(ev.name);
          var payout = round2(state.bet * ev.mult);
          phase = 'deal';
          dealBtn.textContent = 'DEAL (' + state.bet + ')';
          commitRound(state.bet, payout, ev.name + (ev.mult ? ' (' + ev.mult + 'x)' : '')).then(function () {
            if (payout >= state.bet * 4) audio.bigWin();
            else if (payout > 0) audio.win();
            else audio.lose();
            setBanner(payout > 0 ? ('🃏 ' + ev.name + '! WIN ' + fmt(payout) + ' PTS!') : (ev.name + ' — No payout'), payout > 0 ? 'win' : 'lose');
          });
        }
      });
    }

    /* =================================================================
     * ENGINE 8: VIRTUAL SPORTSBOOK (BD Sportsbook)
     * ================================================================= */
    function mountSports() {
      var pick = { matchId: VIRTUAL_MATCHES[0].id, optKey: 'H' };
      stageEl.innerHTML =
        '<div class="qdg-stage-inner">' +
          '<div class="qdg-banner" data-el="banner">Pick a virtual match outcome & simulate!</div>' +
          '<div class="qdg-sports-grid" data-el="list"></div>' +
          '<div class="qdg-match" data-el="sim" style="display:none;width:100%;">' +
            '<div style="display:flex;justify-content:space-between;font-size:12px;font-weight:800;"><span data-el="simlbl">Simulating match...</span><span data-el="simclock">0\'</span></div>' +
            '<div class="qdg-sim-bar"><div class="qdg-sim-fill" data-el="simfill"></div></div>' +
          '</div>' +
        '</div>';
      ctrlEl.innerHTML =
        '<div class="qdg-ctrl-row">' + betControlsHtml() + '</div>' +
        '<div class="qdg-ctrl-row"><button type="button" class="qdg-main-btn" data-el="place">⚽ PLACE VIRTUAL BET</button></div>';

      var listEl = stageEl.querySelector('[data-el="list"]');
      var simEl = stageEl.querySelector('[data-el="sim"]');
      var simFill = stageEl.querySelector('[data-el="simfill"]');
      var simClk = stageEl.querySelector('[data-el="simclock"]');
      var simLbl = stageEl.querySelector('[data-el="simlbl"]');
      var placeBtn = ctrlEl.querySelector('[data-el="place"]');

      function renderMatches() {
        listEl.innerHTML = VIRTUAL_MATCHES.map(function (m) {
          return '<div class="qdg-match">' +
            '<div class="qdg-match-head"><span>' + esc(m.league) + '</span><span>VIRTUAL DEMO</span></div>' +
            '<div class="qdg-match-teams"><span>' + esc(m.a) + ' vs ' + esc(m.b) + '</span></div>' +
            '<div class="qdg-odds-row">' + m.opts.map(function (o) {
              var act = pick.matchId === m.id && pick.optKey === o.k;
              return '<button type="button" class="qdg-odd-btn' + (act ? ' active' : '') + '" data-m="' + m.id + '" data-o="' + o.k + '"><span>' + esc(o.l) + '</span><strong>' + o.o.toFixed(2) + 'x</strong></button>';
            }).join('') + '</div>' +
          '</div>';
        }).join('');
        listEl.querySelectorAll('[data-m]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            if (state.busy) return;
            pick.matchId = btn.getAttribute('data-m');
            pick.optKey = btn.getAttribute('data-o');
            audio.click();
            renderMatches();
          });
        });
      }
      renderMatches();
      bindBetControls();

      placeBtn.addEventListener('click', function () {
        if (state.busy || state.destroyed) return;
        if (wallet.mode === 'server' && !state.authenticated) { setBanner('Please sign in to play with non-cashable Virtual Points.', 'lose'); return; }
        if (state.bet > state.balance) { setBanner('Insufficient balance — request credits or deposit via Admin.', 'lose'); return; }
        var match = VIRTUAL_MATCHES.find(function (m) { return m.id === pick.matchId; }) || VIRTUAL_MATCHES[0];
        var chosen = match.opts.find(function (o) { return o.k === pick.optKey; }) || match.opts[0];
        state.busy = true; placeBtn.disabled = true; audio.spin();
        simEl.style.display = 'block';
        simLbl.textContent = match.a + ' vs ' + match.b;
        var pct = 0;
        function tick() {
          if (state.destroyed) return;
          pct += 25;
          simFill.style.width = pct + '%';
          simClk.textContent = Math.round(pct * 0.9) + "'";
          if (pct < 100) { addTimer(tick, 220); return; }
          if (wallet.mode === 'server') {
            wallet.playServerRound(state.bet, { match_id: match.id, pick: chosen.k }, makeRequestId(slug || 'spt')).then(function (res) {
              if (!res || !res.ok) {
                setBanner((res && res.error) || 'Match simulation failed.', 'lose');
                state.busy = false; placeBtn.disabled = false;
                return;
              }
              var out = res.outcome || {};
              var hit = Boolean(out.hit);
              var payout = round2(out.payout || 0);
              var winLbl = String(out.win_opt_label || '');
              applyServerEntry(res);
              if (hit) audio.bigWin(); else audio.lose();
              setBanner(hit ? ('🏆 WIN ' + fmt(payout) + ' PTS! Result: ' + winLbl) : ('Result: ' + winLbl + ' (Picked ' + chosen.l + ')'), hit ? 'win' : 'lose');
              state.busy = false; placeBtn.disabled = false;
            });
            return;
          }
          // Fair inverse-odds weighted outcome
          var weights = match.opts.map(function (o) { return { o: o, w: 1 / o.o }; });
          var winOpt = weightedPick(weights).o;
          var hit = winOpt.k === chosen.k;
          var payout = hit ? round2(state.bet * chosen.o) : 0;
          commitRound(state.bet, payout, match.a + ' vs ' + match.b + ': ' + winOpt.l).then(function () {
            if (hit) audio.bigWin(); else audio.lose();
            setBanner(hit ? ('🏆 WIN ' + fmt(payout) + ' PTS! Result: ' + winOpt.l) : ('Result: ' + winOpt.l + ' (Picked ' + chosen.l + ')'), hit ? 'win' : 'lose');
            state.busy = false; placeBtn.disabled = false;
          });
        }
        tick();
      });
    }

    /* =================================================================
     * ENGINE 9: LOTTERY (Lucky Lottery 06 — Pick 6 of 36)
     * ================================================================= */
    function mountLottery() {
      var selected = [3, 7, 12, 18, 25, 31];
      var drawn = [];
      stageEl.innerHTML =
        '<div class="qdg-stage-inner">' +
          '<div class="qdg-banner" data-el="banner">Pick 6 numbers (1–36) or tap Quick Pick!</div>' +
          '<div class="qdg-lotto-balls" data-el="balls"></div>' +
          '<div class="qdg-num-grid" data-el="grid"></div>' +
          '<div style="font-size:10.5px;color:#cbd5e1;text-align:center;">Match: 2 = 2x · 3 = 5x · 4 = 15x · 5 = 40x · 6 = 100x</div>' +
        '</div>';
      ctrlEl.innerHTML =
        '<div class="qdg-ctrl-row">' + betControlsHtml() + '</div>' +
        '<div class="qdg-ctrl-row">' +
          '<button type="button" class="qdg-sub-btn" data-el="qp">🎲 QUICK PICK</button>' +
          '<button type="button" class="qdg-main-btn gold" data-el="draw">DRAW 6 BALLS</button>' +
        '</div>';

      var ballsEl = stageEl.querySelector('[data-el="balls"]');
      var gridEl = stageEl.querySelector('[data-el="grid"]');
      var qpBtn = ctrlEl.querySelector('[data-el="qp"]');
      var drawBtn = ctrlEl.querySelector('[data-el="draw"]');

      function render() {
        var bHtml = '';
        for (var i = 0; i < 6; i++) {
          var v = drawn[i];
          var isMatch = v != null && selected.indexOf(v) !== -1;
          bHtml += '<div class="qdg-ball' + (v == null ? ' empty' : (isMatch ? ' match' : '')) + '">' + (v == null ? '?' : v) + '</div>';
        }
        ballsEl.innerHTML = bHtml;
        var gHtml = '';
        for (var n = 1; n <= 36; n++) {
          var sel = selected.indexOf(n) !== -1;
          var drw = drawn.indexOf(n) !== -1;
          gHtml += '<button type="button" class="qdg-num-btn' + (sel ? ' sel' : '') + (drw ? ' drawn' : '') + '" data-num="' + n + '">' + n + '</button>';
        }
        gridEl.innerHTML = gHtml;
        gridEl.querySelectorAll('[data-num]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            if (state.busy) return;
            var num = Number(btn.getAttribute('data-num'));
            var idx = selected.indexOf(num);
            if (idx !== -1) selected.splice(idx, 1);
            else if (selected.length < 6) selected.push(num);
            selected.sort(function (a, b) { return a - b; });
            drawn = [];
            audio.click();
            render();
          });
        });
      }
      function quickPick() {
        var pool = [];
        for (var i = 1; i <= 36; i++) pool.push(i);
        selected = [];
        for (var k = 0; k < 6; k++) selected.push(pool.splice(randInt(0, pool.length - 1), 1)[0]);
        selected.sort(function (a, b) { return a - b; });
        drawn = [];
        audio.click();
        render();
      }
      render();
      bindBetControls();
      qpBtn.addEventListener('click', function () { if (!state.busy) quickPick(); });

      drawBtn.addEventListener('click', function () {
        if (state.busy || state.destroyed) return;
        if (selected.length !== 6) { setBanner('Please select exactly 6 numbers!', 'lose'); return; }
        if (wallet.mode === 'server' && !state.authenticated) { setBanner('Please sign in to play with non-cashable Virtual Points.', 'lose'); return; }
        if (state.bet > state.balance) { setBanner('Insufficient balance — request credits or deposit via Admin.', 'lose'); return; }
        state.busy = true; drawBtn.disabled = true; drawn = []; render(); audio.spin();

        if (wallet.mode === 'server') {
          wallet.playServerRound(state.bet, { numbers: selected.slice() }, makeRequestId(slug || 'lotto')).then(function (res) {
            if (!res || !res.ok) {
              setBanner((res && res.error) || 'Draw could not be processed.', 'lose');
              state.busy = false; drawBtn.disabled = false;
              return;
            }
            var out = res.outcome || {};
            var serverBalls = Array.isArray(out.drawn) ? out.drawn : [];
            var idx = 0;
            function revealBall() {
              if (state.destroyed) return;
              if (idx < serverBalls.length) {
                drawn.push(serverBalls[idx++]);
                audio.pop();
                render();
                addTimer(revealBall, 220);
                return;
              }
              applyServerEntry(res);
              var hits = Number(out.hits || 0);
              var payout = round2(out.payout || 0);
              if (payout >= state.bet * 5) audio.bigWin();
              else if (payout > 0) audio.win();
              else audio.lose();
              setBanner(payout > 0 ? ('🎱 Matched ' + hits + '/6! WIN ' + fmt(payout) + ' PTS!') : ('Matched ' + hits + '/6 — No prize this draw'), payout > 0 ? 'win' : 'lose');
              state.busy = false; drawBtn.disabled = false;
            }
            revealBall();
          });
          return;
        }

        var pool = [];
        for (var i = 1; i <= 36; i++) pool.push(i);
        function pullOne() {
          if (state.destroyed) return;
          if (drawn.length < 6) {
            drawn.push(pool.splice(randInt(0, pool.length - 1), 1)[0]);
            audio.pop();
            render();
            addTimer(pullOne, 220);
            return;
          }
          var hits = drawn.filter(function (v) { return selected.indexOf(v) !== -1; }).length;
          var payMap = { 0: 0, 1: 0, 2: 2, 3: 5, 4: 15, 5: 40, 6: 100 };
          var mult = payMap[hits] || 0;
          var payout = round2(state.bet * mult);
          commitRound(state.bet, payout, 'Matched ' + hits + '/6 (' + drawn.join(',') + ')').then(function () {
            if (payout >= state.bet * 5) audio.bigWin();
            else if (payout > 0) audio.win();
            else audio.lose();
            setBanner(payout > 0 ? ('🎱 Matched ' + hits + '/6! WIN ' + fmt(payout) + ' PTS!') : ('Matched ' + hits + '/6 — No prize this draw'), payout > 0 ? 'win' : 'lose');
            state.busy = false; drawBtn.disabled = false;
          });
        }
        pullOne();
      });
    }

    /* =================================================================
     * ENGINE 10: COCKFIGHT ARENA (Arena Cockfight)
     * ================================================================= */
    function mountCockfight() {
      var side = 'M';
      var road = [];
      stageEl.innerHTML =
        '<div class="qdg-stage-inner">' +
          '<div class="qdg-banner" data-el="banner">Pick MERON (Red), WALA (Blue), or DRAW!</div>' +
          '<div class="qdg-arena">' +
            '<div class="qdg-fighters">' +
              '<div class="qdg-fighter meron"><div class="qdg-fighter-emoji">🐓</div><div style="font-weight:900;color:#fca5a5;">MERON (RED)</div><div style="font-size:11px;">Odds 1.92x</div></div>' +
              '<div class="qdg-vs">VS</div>' +
              '<div class="qdg-fighter wala"><div class="qdg-fighter-emoji">🦃</div><div style="font-weight:900;color:#93c5fd;">WALA (BLUE)</div><div style="font-size:11px;">Odds 1.95x</div></div>' +
            '</div>' +
            '<div class="qdg-sim-bar" style="margin-bottom:10px;"><div class="qdg-sim-fill" data-el="bfill"></div></div>' +
            '<div class="qdg-pick-row">' +
              '<button type="button" class="qdg-pick-btn meron active" data-side="M">MERON<br><small>1.92x</small></button>' +
              '<button type="button" class="qdg-pick-btn draw" data-side="D">DRAW<br><small>7.00x</small></button>' +
              '<button type="button" class="qdg-pick-btn wala" data-side="W">WALA<br><small>1.95x</small></button>' +
            '</div>' +
            '<div class="qdg-road" data-el="road"></div>' +
          '</div>' +
        '</div>';

      ctrlEl.innerHTML =
        '<div class="qdg-ctrl-row">' + betControlsHtml() + '</div>' +
        '<div class="qdg-ctrl-row"><button type="button" class="qdg-main-btn danger" data-el="fight">⚔ START BOUT (' + state.bet + ')</button></div>';

      var roadEl = stageEl.querySelector('[data-el="road"]');
      var fillEl = stageEl.querySelector('[data-el="bfill"]');
      var fightBtn = ctrlEl.querySelector('[data-el="fight"]');

      function renderRoad() {
        if (!road.length) {
          roadEl.innerHTML = '<span style="font-size:10px;color:#94a3b8;font-weight:700;">No bouts yet</span>';
          return;
        }
        roadEl.innerHTML = road.slice(-14).map(function (r) {
          return '<span class="qdg-bead ' + r + '">' + r + '</span>';
        }).join('');
      }
      stageEl.querySelectorAll('[data-side]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (state.busy) return;
          side = btn.getAttribute('data-side');
          stageEl.querySelectorAll('[data-side]').forEach(function (b) { b.classList.toggle('active', b === btn); });
          audio.click();
        });
      });
      renderRoad();
      bindBetControls(function () { fightBtn.textContent = '⚔ START BOUT (' + state.bet + ')'; });

      fightBtn.addEventListener('click', function () {
        if (state.busy || state.destroyed) return;
        if (wallet.mode === 'server' && !state.authenticated) { setBanner('Please sign in to play with non-cashable Virtual Points.', 'lose'); return; }
        if (state.bet > state.balance) { setBanner('Insufficient balance — request credits or deposit via Admin.', 'lose'); return; }
        state.busy = true; fightBtn.disabled = true; audio.spin();
        var pct = 0;
        function step() {
          if (state.destroyed) return;
          pct += 20;
          fillEl.style.width = pct + '%';
          if (pct < 100) { audio.tick(); addTimer(step, 200); return; }
          if (wallet.mode === 'server') {
            wallet.playServerRound(state.bet, { side: side }, makeRequestId(slug || 'cf')).then(function (res) {
              if (!res || !res.ok) {
                setBanner((res && res.error) || 'Bout failed.', 'lose');
                state.busy = false; fightBtn.disabled = false; fillEl.style.width = '0%';
                return;
              }
              var out = res.outcome || {};
              var winner = String(out.winner || 'M');
              var wName = String(out.winner_name || winner);
              var hit = Boolean(out.hit);
              var payout = round2(out.payout || 0);
              road.push(winner);
              renderRoad();
              applyServerEntry(res);
              if (hit) audio.bigWin(); else audio.lose();
              setBanner(hit ? ('⚔ ' + wName + ' WINS! +' + fmt(payout) + ' PTS!') : ('Winner: ' + wName + ' — Try again!'), hit ? 'win' : 'lose');
              state.busy = false; fightBtn.disabled = false; fillEl.style.width = '0%';
            });
            return;
          }
          var roll = secureRandom();
          var res = roll < 0.44 ? 'M' : (roll < 0.88 ? 'W' : 'D');
          var odds = { M: 1.92, W: 1.95, D: 7.0 };
          var names = { M: 'MERON (Red)', W: 'WALA (Blue)', D: 'DRAW (BDD)' };
          road.push(res);
          renderRoad();
          var hit = res === side;
          var payout = hit ? round2(state.bet * odds[res]) : 0;
          commitRound(state.bet, payout, 'Bout Winner: ' + names[res]).then(function () {
            if (hit) audio.bigWin(); else audio.lose();
            setBanner(hit ? ('⚔ ' + names[res] + ' WINS! +' + fmt(payout) + ' PTS!') : ('Winner: ' + names[res] + ' — Try again!'), hit ? 'win' : 'lose');
            state.busy = false; fightBtn.disabled = false; fillEl.style.width = '0%';
          });
        }
        step();
      });
    }

    return {
      destroy: destroy,
      getState: function () { return state; },
      testResetWallet: function () { return wallet.reset().then(function (nb) { state.balance = nb; updateHud(); return nb; }); }
    };
  }

  /* Public API */
  var QQKKDemoGames = {
    VERSION: '3.0.0',
    SPECS: SPECS,
    DEFAULT_BALANCE: DEFAULT_DEMO_BALANCE,
    mount: mount,
    listSlugs: function () { return Object.keys(SPECS); },
    getSpec: function (slug) { return SPECS[String(slug || '').toLowerCase()] || null; },
    createWalletAdapter: createWalletAdapter,
    getEngineSummary: function () {
      var counts = {};
      Object.keys(SPECS).forEach(function (k) {
        var e = SPECS[k].engine;
        counts[e] = (counts[e] || 0) + 1;
      });
      return counts;
    },
    getLocalBalance: function () {
      try {
        var raw = localStorage.getItem(LS_WALLET_KEY);
        return raw == null ? DEFAULT_DEMO_BALANCE : (Number(raw) || 0);
      } catch (e) { return DEFAULT_DEMO_BALANCE; }
    },
    resetLocalBalance: function () {
      try { localStorage.setItem(LS_WALLET_KEY, String(DEFAULT_DEMO_BALANCE)); } catch (e) {}
      return DEFAULT_DEMO_BALANCE;
    }
  };

  root.QQKKDemoGames = QQKKDemoGames;
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = QQKKDemoGames;
  }
})(typeof window !== 'undefined' ? window : globalThis);
