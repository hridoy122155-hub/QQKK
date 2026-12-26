import { useMemo, useState } from 'react';
import { Gamepad2, Save, Search, Wrench } from 'lucide-react';
import type { FirebaseLiveState } from '../firebaseService';
import type { AdminApi } from './adminTypes';

const CATALOG: Array<{ slug: string; name: string; prov: string; cat: string; pos: string }> = [
  { slug: 'super-ace', name: 'Super Ace', prov: 'JILI', cat: 'Slots', pos: 'R1C1' },
  { slug: 'aviator', name: 'Aviator', prov: 'SPRIBE', cat: 'Crash', pos: 'R1C2' },
  { slug: 'queen-of-inca-2', name: 'Queen of Inca 2', prov: 'FC', cat: 'Slots', pos: 'R1C3' },
  { slug: 'boxing-king', name: 'Boxing King', prov: 'JILI', cat: 'Slots', pos: 'R2C1' },
  { slug: 'fortune-gems-2', name: 'Fortune Gems 2', prov: 'JILI', cat: 'Slots', pos: 'R2C2' },
  { slug: 'super-ace-deluxe', name: 'Super Ace Deluxe', prov: 'JILI', cat: 'Slots', pos: 'R2C3' },
  { slug: 'wild-bounty-showdown', name: 'Wild Bounty', prov: 'PG', cat: 'Slots', pos: 'R3C1' },
  { slug: 'circus-joker-4096', name: 'Circus Joker 4096', prov: 'JILI', cat: 'Slots', pos: 'R3C2' },
  { slug: 'money-coming', name: 'Money Coming', prov: 'JILI', cat: 'Slots', pos: 'R3C3' },
  { slug: 'treasures-of-aztec', name: 'Treasures of Aztec', prov: 'PG', cat: 'Slots', pos: 'R4C1' },
  { slug: 'fortune-gems-3', name: 'Fortune Gems 3', prov: 'JILI', cat: 'Slots', pos: 'R4C2' },
  { slug: 'magic-ace-wild-lock', name: 'Magic Ace Wild Lock', prov: 'JDB', cat: 'Slots', pos: 'R4C3' },
  { slug: 'money-coming-expanded-bets', name: 'Money Coming Exp', prov: 'JILI', cat: 'Slots', pos: 'R5C1' },
  { slug: 'super-elements', name: 'Super Elements', prov: 'FC', cat: 'Slots', pos: 'R5C2' },
  { slug: 'crazy-777', name: 'Crazy 777', prov: 'JILI', cat: 'Slots', pos: 'R5C3' },
  { slug: 'fortune-gems', name: 'Fortune Gems', prov: 'JILI', cat: 'Slots', pos: 'R6C1' },
  { slug: 'anubis-wrath', name: 'Anubis Wrath', prov: 'PG', cat: 'Slots', pos: 'R6C2' },
  { slug: 'god-smash', name: 'God Smash', prov: 'OCTOPLAY', cat: 'Slots', pos: 'R6C3' },
  { slug: 'mermaids-treasure', name: "Mermaid's Treasure", prov: 'PP', cat: 'Fish', pos: 'R7C1' },
  { slug: 'wild-bandito', name: 'Wild Bandito', prov: 'PG', cat: 'Slots', pos: 'R7C2' },
  { slug: '777-classic', name: '777 Classic', prov: 'JILI', cat: 'Slots', pos: 'R7C3' },
  { slug: 'fortune-coins', name: 'Fortune Coins', prov: 'JILI', cat: 'Slots', pos: 'R8C1' },
  { slug: 'pinata-wins', name: 'Pinata Wins', prov: 'PG', cat: 'Slots', pos: 'R8C2' },
  { slug: 'funky-time', name: 'Funky Time', prov: 'EVO', cat: 'Live', pos: 'R8C3' },
  { slug: 'fruity-bonanza', name: 'Fruity Bonanza', prov: 'JDB', cat: 'Slots', pos: 'R9C1' },
  { slug: 'mega-wheel', name: 'Mega Wheel', prov: 'PP', cat: 'Live', pos: 'R9C2' },
  { slug: 'super-ace-ii', name: 'Super Ace II', prov: 'JILI', cat: 'Slots', pos: 'R9C3' },
  { slug: 'crazy-time', name: 'Crazy Time', prov: 'EVO', cat: 'Live', pos: 'R10C1' },
  { slug: 'fortune-koi', name: 'Fortune Koi', prov: 'FC', cat: 'Fish', pos: 'R10C2' },
  { slug: 'flyx', name: 'FlyX', prov: 'GG', cat: 'Crash', pos: 'R10C3' },
  { slug: 'high-flyer', name: 'High Flyer', prov: 'PP', cat: 'Crash', pos: 'R11C1' },
  { slug: 'lucky-neko', name: 'Lucky Neko', prov: 'PG', cat: 'Slots', pos: 'R11C2' },
  { slug: 'royal-ace', name: 'Royal Ace', prov: 'YB', cat: 'Poker', pos: 'R11C3' },
  { slug: 'poker-kingdom-win', name: 'Poker Kingdom Win', prov: 'PG', cat: 'Poker', pos: 'R12C1' },
  { slug: 'ocean-king-fish', name: 'Ocean King Fish', prov: 'JILI', cat: 'Fish', pos: 'R12C2' },
  { slug: 'bd-sportsbook', name: 'BD Sportsbook', prov: 'SABA', cat: 'Sports', pos: 'R12C3' },
  { slug: 'lucky-lottery-06', name: 'Lucky Lottery 06', prov: 'QQKK', cat: 'Lottery', pos: 'R13C1' },
  { slug: 'arena-cockfight', name: 'Arena Cockfight', prov: 'SV388', cat: 'Cockfight', pos: 'R13C2' },
];

type Override = {
  isActive: boolean;
  demoEnabled: boolean;
  maintenanceMode: boolean;
  minBet: number;
  maxBet: number;
  rtpProfile: 'standard' | 'balanced' | 'high_vol';
  theoreticalRtp: number;
  description: string;
  demoMode: 'original_demo' | 'official_url';
  demoLaunchUrl: string;
};

const defaultOv = (): Override => ({
  isActive: true,
  demoEnabled: true,
  maintenanceMode: false,
  minBet: 10,
  maxBet: 500,
  rtpProfile: 'standard',
  theoreticalRtp: 96,
  description: '',
  demoMode: 'original_demo',
  demoLaunchUrl: '',
});

const inputCls =
  'w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none';

export function DemoGamesPanel({
  api,
  state,
  notify,
}: {
  api: AdminApi;
  state: FirebaseLiveState;
  notify: (kind: 'ok' | 'err', text: string) => void;
}) {
  const PROVIDERS: Array<{ code: string; name: string; count: number; status: string }> = [
    { code: 'JILI', name: 'JILI Games', count: 12, status: 'NOT CONNECTED' },
    { code: 'PG', name: 'PG Soft', count: 7, status: 'NOT CONNECTED' },
    { code: 'FC', name: 'Fa Chai Gaming', count: 3, status: 'NOT CONNECTED' },
    { code: 'PP', name: 'Pragmatic Play', count: 4, status: 'NOT CONNECTED' },
    { code: 'JDB', name: 'JDB Gaming', count: 2, status: 'NOT CONNECTED' },
    { code: 'EVO', name: 'Evolution', count: 2, status: 'NOT CONNECTED' },
    { code: 'SPRIBE', name: 'Spribe', count: 1, status: 'NOT CONNECTED' },
    { code: 'OCTOPLAY', name: 'Octoplay', count: 1, status: 'NOT CONNECTED' },
    { code: 'GG', name: 'Games Global / Buck Stakes', count: 1, status: 'NOT CONNECTED' },
    { code: 'YB', name: 'Yellow Bat', count: 1, status: 'NOT CONNECTED' },
    { code: 'SABA', name: 'SABA Sports', count: 1, status: 'NOT CONNECTED' },
    { code: 'QQKK', name: 'QQKK', count: 1, status: 'NOT CONNECTED' },
    { code: 'SV388', name: 'SV388', count: 1, status: 'NOT CONNECTED' },
  ];

  const savedGames = (state.demoGamesConfig?.games || {}) as Record<string, Partial<Override>>;
  const allGameBets = state.adminGameBets || [];
  const [subTab, setSubTab] = useState<'games' | 'livebets' | 'providers' | 'compliance'>('games');
  const [draft, setDraft] = useState<Record<string, Override>>({});
  const [q, setQ] = useState('');
  const [cat, setCat] = useState('All');
  const [editingSlug, setEditingSlug] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const [refundingId, setRefundingId] = useState<string | null>(null);
  const [wipeConfirmText, setWipeConfirmText] = useState('');
  const [wipeGameBets, setWipeGameBets] = useState(true);
  const [wipeResetWallets, setWipeResetWallets] = useState(true);
  const [wipeBettingRecs, setWipeBettingRecs] = useState(true);
  const [wipeWinners, setWipeWinners] = useState(false);
  const [wiping, setWiping] = useState(false);

  const telemetryBySlug = useMemo(() => {
    const map: Record<string, { rounds: number; pending: number; wagered: number; payout: number; exposure: number }> = {};
    allGameBets.forEach((b) => {
      const s = String(b.gameSlug || '');
      if (!s) return;
      if (!map[s]) map[s] = { rounds: 0, pending: 0, wagered: 0, payout: 0, exposure: 0 };
      const amt = Number(b.betAmount) || 0;
      const pay = Number(b.payout) || 0;
      if (b.status === 'pending') {
        map[s].pending += 1;
        map[s].exposure += amt;
      } else if (b.status === 'won' || b.status === 'lost') {
        map[s].rounds += 1;
        map[s].wagered += amt;
        map[s].payout += pay;
      }
    });
    return map;
  }, [allGameBets]);

  const totals = useMemo(() => {
    let rounds = 0, pending = 0, wagered = 0, payout = 0, exposure = 0;
    Object.values(telemetryBySlug).forEach((t) => {
      rounds += t.rounds;
      pending += t.pending;
      wagered += t.wagered;
      payout += t.payout;
      exposure += t.exposure;
    });
    const observedRtp = wagered > 0 ? (payout / wagered) * 100 : 0;
    return { rounds, pending, wagered, payout, exposure, observedRtp, netDelta: wagered - payout };
  }, [telemetryBySlug]);

  const handleRefundBet = async (betId: string) => {
    setRefundingId(betId);
    try {
      await api.adminRefundPendingGameBet(betId, 'Refunded stuck round by Admin');
      notify('ok', 'Pending bet refunded to player Game Wallet.');
    } catch (e) {
      notify('err', api.formatError(e));
    } finally {
      setRefundingId(null);
    }
  };

  const handleWipeDemoRecords = async () => {
    if (!state.isOwner) {
      notify('err', 'Owner access required to wipe test/demo records.');
      return;
    }
    if (wipeConfirmText.trim().toUpperCase() !== 'WIPE') {
      notify('err', 'Type WIPE in the confirmation box to proceed.');
      return;
    }
    setWiping(true);
    try {
      const res = await api.adminWipeDemoRecords({
        wipeGameBets,
        resetGameWallets: wipeResetWallets,
        wipeBettingRecords: wipeBettingRecs,
        wipeTestWinners: wipeWinners,
      });
      setWipeConfirmText('');
      notify(
        'ok',
        `Wiped: ${res.gameBetsDeleted || 0} game bets, ${res.gameWalletsReset || 0} wallets reset to 0, ${res.bettingRecordsDeleted || 0} legacy betting records, ${res.winnersDeleted || 0} winner feed entries.`,
      );
    } catch (e) {
      notify('err', api.formatError(e));
    } finally {
      setWiping(false);
    }
  };

  const getCfg = (slug: string): Override => ({
    ...defaultOv(),
    ...(savedGames[slug] || {}),
    ...(draft[slug] || {}),
  });

  const patchGame = (slug: string, partial: Partial<Override>) => {
    setDraft((prev) => ({
      ...prev,
      [slug]: { ...getCfg(slug), ...partial },
    }));
  };

  const filtered = useMemo(() => {
    const needle = q.trim().toLowerCase();
    return CATALOG.filter((g) => {
      if (cat !== 'All' && g.cat !== cat) return false;
      if (!needle) return true;
      return g.name.toLowerCase().includes(needle) || g.prov.toLowerCase().includes(needle) || g.slug.includes(needle);
    });
  }, [q, cat]);

  const handleSave = async () => {
    if (!state.isOwner) {
      notify('err', 'Owner access required to save Demo Games configuration.');
      return;
    }
    setSaving(true);
    try {
      const merged: Record<string, Override> = {};
      CATALOG.forEach((g) => {
        merged[g.slug] = getCfg(g.slug);
      });
      await api.adminSaveDemoGamesConfig(merged);
      setDraft({});
      notify('ok', 'All 38 Demo Game settings saved and synced live.');
    } catch (e) {
      notify('err', api.formatError(e));
    } finally {
      setSaving(false);
    }
  };

  const editingItem = editingSlug ? CATALOG.find((g) => g.slug === editingSlug) : null;
  const editingCfg = editingSlug ? getCfg(editingSlug) : null;
  const dirtyCount = Object.keys(draft).length;

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-lg font-bold text-slate-900 flex items-center gap-2">
            <Gamepad2 className="h-5 w-5 text-emerald-700" />
            Games, Providers &amp; Compliance Control (38 Titles)
          </h2>
          <p className="text-xs text-slate-500">
            Official provider APIs are not connected yet — all 38 titles run Free Play mode with isolated, non-cashable Virtual Points.
          </p>
        </div>
        {subTab === 'games' && (
          <button
            type="button"
            disabled={saving || !state.isOwner}
            onClick={handleSave}
            className="inline-flex items-center gap-2 rounded-lg bg-[#0b2318] px-4 py-2 text-xs font-bold text-white hover:bg-[#113324] disabled:opacity-50 cursor-pointer"
          >
            <Save className="h-4 w-4" />
            {saving ? 'Saving…' : dirtyCount > 0 ? `Save Changes (${dirtyCount})` : 'Save All Settings'}
          </button>
        )}
      </div>

      <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-6">
        {[
          { label: 'Settled Rounds', val: String(totals.rounds), cls: 'text-slate-900' },
          { label: 'Pending Bets', val: `${totals.pending} (${totals.exposure.toFixed(0)} PTS)`, cls: totals.pending > 0 ? 'text-amber-700' : 'text-slate-700' },
          { label: 'Total Wagered', val: `${totals.wagered.toFixed(0)} PTS`, cls: 'text-slate-900' },
          { label: 'Total Payout', val: `${totals.payout.toFixed(0)} PTS`, cls: 'text-emerald-700' },
          { label: 'Observed RTP', val: totals.wagered > 0 ? `${totals.observedRtp.toFixed(1)}%` : '—', cls: 'text-sky-700' },
          { label: 'Net Delta', val: `${totals.netDelta >= 0 ? '+' : ''}${totals.netDelta.toFixed(0)} PTS`, cls: totals.netDelta >= 0 ? 'text-emerald-700' : 'text-rose-700' },
        ].map((k) => (
          <div key={k.label} className="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
            <div className="text-[10px] font-semibold uppercase tracking-wide text-slate-500">{k.label}</div>
            <div className={`mt-0.5 text-sm font-black tabular-nums ${k.cls}`}>{k.val}</div>
          </div>
        ))}
      </div>

      <div className="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
        {([
          ['games', '38 Games'],
          ['livebets', `Live Bets (${allGameBets.length})`],
          ['providers', 'Providers (13)'],
          ['compliance', 'Fairness & Compliance'],
        ] as const).map(([key, label]) => (
          <button
            key={key}
            type="button"
            onClick={() => setSubTab(key)}
            className={`rounded-lg px-3 py-1.5 text-xs font-bold cursor-pointer ${
              subTab === key ? 'bg-[#0b2318] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
            }`}
          >
            {label}
          </button>
        ))}
      </div>

      {subTab === 'livebets' && (
        <div className="rounded-xl border border-slate-200 bg-white overflow-hidden">
          <div className="bg-emerald-50 border-b border-emerald-200 px-4 py-2.5 text-xs text-emerald-900">
            Live cloud-synced <strong>gameBets</strong> ledger (Web Crypto CSPRNG). Rounds cannot be manually overridden or rigged after bet placement; admins may refund stuck pending bets.
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead className="bg-slate-50 border-b border-slate-200 text-slate-500">
                <tr>
                  <th className="px-3 py-2.5 font-semibold">Game</th>
                  <th className="px-3 py-2.5 font-semibold">Player</th>
                  <th className="px-3 py-2.5 font-semibold text-right">Bet</th>
                  <th className="px-3 py-2.5 font-semibold text-right">Mult</th>
                  <th className="px-3 py-2.5 font-semibold text-right">Payout</th>
                  <th className="px-3 py-2.5 font-semibold">Status</th>
                  <th className="px-3 py-2.5 font-semibold">Hash</th>
                  <th className="px-3 py-2.5 font-semibold text-right">Action</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {allGameBets.map((b) => (
                  <tr key={b.id} className="hover:bg-slate-50/70">
                    <td className="px-3 py-2 font-semibold text-slate-900">{b.gameTitle || b.gameSlug}</td>
                    <td className="px-3 py-2 font-mono text-slate-600">{b.accountId || String(b.userId || '').slice(0, 8)}</td>
                    <td className="px-3 py-2 text-right tabular-nums">{Number(b.betAmount || 0).toFixed(2)}</td>
                    <td className="px-3 py-2 text-right tabular-nums">{Number(b.multiplier || 0).toFixed(2)}x</td>
                    <td className="px-3 py-2 text-right font-semibold tabular-nums text-emerald-700">{Number(b.payout || 0).toFixed(2)}</td>
                    <td className="px-3 py-2">
                      <span className={`rounded px-1.5 py-0.5 text-[10px] font-bold uppercase ${
                        b.status === 'won' ? 'bg-emerald-100 text-emerald-800' :
                        b.status === 'lost' ? 'bg-rose-100 text-rose-700' :
                        b.status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600'
                      }`}>{b.status}</span>
                    </td>
                    <td className="px-3 py-2 font-mono text-[10px] text-slate-500">{b.roundHash ? `#${String(b.roundHash).slice(0, 8)}` : '—'}</td>
                    <td className="px-3 py-2 text-right">
                      {b.status === 'pending' ? (
                        <button
                          type="button"
                          disabled={refundingId === b.id}
                          onClick={() => handleRefundBet(b.id)}
                          className="rounded border border-amber-300 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800 hover:bg-amber-100 cursor-pointer disabled:opacity-50"
                        >
                          {refundingId === b.id ? 'Refunding…' : 'Refund'}
                        </button>
                      ) : (
                        <span className="text-[10px] text-slate-400">—</span>
                      )}
                    </td>
                  </tr>
                ))}
                {allGameBets.length === 0 && (
                  <tr>
                    <td colSpan={8} className="px-4 py-8 text-center text-slate-400">No cloud-synced rounds recorded yet.</td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {subTab === 'providers' && (
        <div className="rounded-xl border border-slate-200 bg-white overflow-hidden">
          <div className="bg-amber-50 border-b border-amber-200 px-4 py-2.5 text-xs text-amber-900">
            All 13 providers currently report <strong>NOT CONNECTED</strong>. Official provider credentials must be configured strictly via server-side environment variables in the PHP cPanel deployment — never in client code.
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead className="bg-slate-50 border-b border-slate-200 text-slate-500">
                <tr>
                  <th className="px-3 py-2.5 font-semibold">Code</th>
                  <th className="px-3 py-2.5 font-semibold">Provider Name</th>
                  <th className="px-3 py-2.5 font-semibold">Catalog Games</th>
                  <th className="px-3 py-2.5 font-semibold">API Status</th>
                  <th className="px-3 py-2.5 font-semibold">Active Mode</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {PROVIDERS.map((p) => (
                  <tr key={p.code} className="hover:bg-slate-50/70">
                    <td className="px-3 py-2 font-mono font-bold text-slate-900">{p.code}</td>
                    <td className="px-3 py-2 text-slate-700">{p.name}</td>
                    <td className="px-3 py-2 tabular-nums text-slate-600">{CATALOG.filter((g) => g.prov === p.code).length}</td>
                    <td className="px-3 py-2">
                      <span className="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">{p.status}</span>
                    </td>
                    <td className="px-3 py-2 text-emerald-700 font-semibold">Free Play (Virtual Points)</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {subTab === 'compliance' && (
        <div className="grid gap-4 sm:grid-cols-2">
          <div className="rounded-xl border border-rose-200 bg-rose-50/60 p-4 space-y-1.5">
            <div className="text-xs font-bold uppercase tracking-wide text-rose-700">Real-Money Wagering</div>
            <div className="text-lg font-black text-rose-900">DISABLED BY DEFAULT</div>
            <p className="text-xs text-rose-800/90">
              Bangladesh (BD) is explicitly locked as <strong>prohibited_disabled</strong>. The PHP endpoint <code>api/real-bet.php</code> returns HTTP 403 unless licensed ENV configuration, verified license reference, KYC/AML, and age checks all pass.
            </p>
          </div>
          <div className="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 space-y-1.5">
            <div className="text-xs font-bold uppercase tracking-wide text-emerald-700">Wallet Separation &amp; Clean Start</div>
            <div className="text-lg font-black text-emerald-900">0.00 DEFAULT · NO AUTO-SEED</div>
            <p className="text-xs text-emerald-800/90">
              All new accounts start at <strong>0.00 BDT</strong> and <strong>0.00 Game Wallet PTS</strong> with zero auto-seeded demo points. Client games run fair Web Crypto CSPRNG rounds on the isolated cloud-synced Game Wallet (`PTS`); real BDT deposits, withdrawals, Daily Bonus, and Jackpot balances are never altered by client gameplay.
            </p>
          </div>
          <div className="rounded-xl border border-rose-300 bg-white p-4 space-y-3 sm:col-span-2">
            <div>
              <div className="text-xs font-bold uppercase tracking-wide text-rose-700">Owner Utility — Wipe Demo / Test Records</div>
              <p className="text-xs text-slate-600 mt-0.5">
                Removes old test rounds and resets Game Wallets to <strong>0.00 PTS</strong>. Real user accounts, approved bKash/Nagad/Rocket deposits, withdrawals, and transaction ledger entries are <strong>never deleted</strong>.
              </p>
            </div>
            <div className="grid gap-2 sm:grid-cols-2 text-xs text-slate-700">
              <label className="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" checked={wipeGameBets} onChange={(e) => setWipeGameBets(e.target.checked)} className="h-4 w-4 accent-rose-600" />
                Delete all <code>gameBets</code> round logs
              </label>
              <label className="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" checked={wipeResetWallets} onChange={(e) => setWipeResetWallets(e.target.checked)} className="h-4 w-4 accent-rose-600" />
                Reset all <code>gameWallets</code> to 0.00 PTS
              </label>
              <label className="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" checked={wipeBettingRecs} onChange={(e) => setWipeBettingRecs(e.target.checked)} className="h-4 w-4 accent-rose-600" />
                Delete all legacy <code>bettingRecords</code>
              </label>
              <label className="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" checked={wipeWinners} onChange={(e) => setWipeWinners(e.target.checked)} className="h-4 w-4 accent-rose-600" />
                Clear public winner feed docs (<code>bonusWinners</code>/<code>jackpotWinners</code>)
              </label>
            </div>
            <div className="flex flex-wrap items-center gap-2 pt-1">
              <input
                className={`${inputCls} max-w-[180px]`}
                disabled={!state.isOwner || wiping}
                value={wipeConfirmText}
                onChange={(e) => setWipeConfirmText(e.target.value)}
                placeholder="Type WIPE to confirm"
              />
              <button
                type="button"
                disabled={!state.isOwner || wiping || wipeConfirmText.trim().toUpperCase() !== 'WIPE'}
                onClick={handleWipeDemoRecords}
                className="rounded-lg bg-rose-700 px-4 py-2 text-xs font-bold text-white hover:bg-rose-800 disabled:opacity-40 cursor-pointer"
              >
                {wiping ? 'Wiping…' : 'Wipe Demo / Test Records'}
              </button>
            </div>
          </div>
          <div className="rounded-xl border border-amber-200 bg-amber-50/60 p-4 space-y-1.5 sm:col-span-2">
            <div className="text-xs font-bold uppercase tracking-wide text-amber-700">Future Legal Architecture Stubs</div>
            <p className="text-xs text-amber-900">
              Jurisdiction Registry (<strong>0 real-money licenses configured</strong>) · KYC/AML Interface (<strong>DISABLED</strong>) · Age Verification 18+ Interface (<strong>DISABLED</strong>) · Immutable Audit Logs &amp; Financial Reconciliation Snapshots (<strong>ACTIVE in PHP Admin</strong>).
            </p>
          </div>
        </div>
      )}

      {subTab === 'games' && (<>
      {editingItem && editingCfg && (
        <div className="rounded-xl border border-emerald-300 bg-emerald-50/40 p-4 space-y-3">
          <div className="flex items-center justify-between">
            <div>
              <h3 className="text-sm font-bold text-slate-900">
                Edit: {editingItem.name} ({editingItem.prov}) · {editingItem.pos}
              </h3>
              <p className="text-[11px] text-slate-500">Slug: {editingItem.slug} · Click &quot;Save Changes&quot; above to publish live.</p>
            </div>
            <button type="button" onClick={() => setEditingSlug(null)} className="text-xs font-semibold text-slate-600 hover:underline cursor-pointer">
              Close
            </button>
          </div>
          <div className="grid gap-3 sm:grid-cols-3">
            <div>
              <label className="block text-[11px] font-semibold text-slate-600 mb-1">Min Demo Bet (PTS)</label>
              <input className={inputCls} type="number" min={1} value={editingCfg.minBet} onChange={(e) => patchGame(editingItem.slug, { minBet: Number(e.target.value) || 10 })} />
            </div>
            <div>
              <label className="block text-[11px] font-semibold text-slate-600 mb-1">Max Demo Bet (PTS)</label>
              <input className={inputCls} type="number" min={1} value={editingCfg.maxBet} onChange={(e) => patchGame(editingItem.slug, { maxBet: Number(e.target.value) || 500 })} />
            </div>
            <div>
              <label className="block text-[11px] font-semibold text-slate-600 mb-1">Demo Mode</label>
              <select
                className={inputCls}
                value={editingCfg.demoMode}
                onChange={(e) => patchGame(editingItem.slug, { demoMode: e.target.value === 'official_url' ? 'official_url' : 'original_demo' })}
              >
                <option value="original_demo">Original Playable Demo</option>
                <option value="official_url">Official Demo URL (HTTPS)</option>
              </select>
            </div>
            <div>
              <label className="block text-[11px] font-semibold text-slate-600 mb-1">Fair Volatility Profile</label>
              <select
                className={inputCls}
                value={editingCfg.rtpProfile}
                onChange={(e) => patchGame(editingItem.slug, { rtpProfile: (e.target.value === 'balanced' || e.target.value === 'high_vol' ? e.target.value : 'standard') })}
              >
                <option value="standard">Standard (Fair CSPRNG)</option>
                <option value="balanced">Balanced Low-Volatility</option>
                <option value="high_vol">High Volatility</option>
              </select>
            </div>
            <div>
              <label className="block text-[11px] font-semibold text-slate-600 mb-1">Theoretical RTP Target (90%–98%)</label>
              <input
                className={inputCls}
                type="number"
                min={90}
                max={98}
                step={0.5}
                value={editingCfg.theoreticalRtp}
                onChange={(e) => patchGame(editingItem.slug, { theoreticalRtp: Math.max(90, Math.min(98, Number(e.target.value) || 96)) })}
              />
            </div>
            <div className="flex items-end">
              <div className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] text-slate-600">
                Observed: <strong>{telemetryBySlug[editingItem.slug]?.wagered > 0 ? `${((telemetryBySlug[editingItem.slug].payout / telemetryBySlug[editingItem.slug].wagered) * 100).toFixed(1)}%` : '—'}</strong> · Rounds: <strong>{telemetryBySlug[editingItem.slug]?.rounds || 0}</strong>
              </div>
            </div>
            <div className="sm:col-span-3">
              <label className="block text-[11px] font-semibold text-slate-600 mb-1">Custom Rules Description (optional)</label>
              <input className={inputCls} value={editingCfg.description} onChange={(e) => patchGame(editingItem.slug, { description: e.target.value })} placeholder="Overrides default description inside the game info modal" />
            </div>
            <div className="sm:col-span-3">
              <label className="block text-[11px] font-semibold text-slate-600 mb-1">Official Provider Demo Launch URL (optional https://)</label>
              <input className={inputCls} type="url" value={editingCfg.demoLaunchUrl} onChange={(e) => patchGame(editingItem.slug, { demoLaunchUrl: e.target.value })} placeholder="https://official-provider-demo.example/..." />
            </div>
          </div>
        </div>
      )}

      <div className="flex flex-wrap items-center gap-2">
        <div className="relative flex-1 min-w-[200px]">
          <Search className="h-4 w-4 text-slate-400 absolute left-3 top-2" />
          <input className={`${inputCls} pl-9 py-2`} value={q} onChange={(e) => setQ(e.target.value)} placeholder="Search game name or provider..." />
        </div>
        <select className={`${inputCls} w-36 py-2`} value={cat} onChange={(e) => setCat(e.target.value)}>
          {['All', 'Slots', 'Crash', 'Fish', 'Live', 'Poker', 'Sports', 'Lottery', 'Cockfight'].map((c) => (
            <option key={c} value={c}>{c}</option>
          ))}
        </select>
      </div>

      <div className="rounded-xl border border-slate-200 bg-white overflow-hidden">
        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead className="bg-slate-50 border-b border-slate-200 text-slate-500">
              <tr>
                <th className="px-3 py-2.5 font-semibold">Pos</th>
                <th className="px-3 py-2.5 font-semibold">Game</th>
                <th className="px-3 py-2.5 font-semibold">Provider</th>
                <th className="px-3 py-2.5 font-semibold">Category</th>
                <th className="px-3 py-2.5 font-semibold">Bet Range</th>
                <th className="px-3 py-2.5 font-semibold">Active</th>
                <th className="px-3 py-2.5 font-semibold">Demo</th>
                <th className="px-3 py-2.5 font-semibold">Maint</th>
                <th className="px-3 py-2.5 font-semibold text-right">Config</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {filtered.map((g) => {
                const c = getCfg(g.slug);
                return (
                  <tr key={g.slug} className="hover:bg-slate-50/70">
                    <td className="px-3 py-2 font-mono text-slate-500">{g.pos}</td>
                    <td className="px-3 py-2 font-semibold text-slate-900">
                      {g.name}
                      {c.demoMode === 'official_url' && c.demoLaunchUrl && (
                        <span className="ml-1.5 rounded bg-sky-100 px-1.5 py-0.5 text-[10px] font-bold text-sky-700">Official URL</span>
                      )}
                    </td>
                    <td className="px-3 py-2 text-slate-600">{g.prov}</td>
                    <td className="px-3 py-2 text-slate-500">{g.cat}</td>
                    <td className="px-3 py-2 tabular-nums text-slate-700">{c.minBet}–{c.maxBet}</td>
                    <td className="px-3 py-2">
                      <input type="checkbox" className="h-4 w-4 accent-emerald-700 cursor-pointer" checked={c.isActive} onChange={(e) => patchGame(g.slug, { isActive: e.target.checked })} />
                    </td>
                    <td className="px-3 py-2">
                      <input type="checkbox" className="h-4 w-4 accent-emerald-700 cursor-pointer" checked={c.demoEnabled} onChange={(e) => patchGame(g.slug, { demoEnabled: e.target.checked })} />
                    </td>
                    <td className="px-3 py-2">
                      <button
                        type="button"
                        onClick={() => patchGame(g.slug, { maintenanceMode: !c.maintenanceMode })}
                        className={`inline-flex items-center gap-1 rounded px-2 py-0.5 text-[10px] font-bold cursor-pointer ${
                          c.maintenanceMode ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-500'
                        }`}
                      >
                        <Wrench className="h-3 w-3" />
                        {c.maintenanceMode ? 'ON' : 'OFF'}
                      </button>
                    </td>
                    <td className="px-3 py-2 text-right">
                      <button
                        type="button"
                        onClick={() => setEditingSlug(g.slug)}
                        className="rounded border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                      >
                        Edit
                      </button>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      </div>
      </>)}
    </div>
  );
}
