import { useEffect, useState } from 'react';
import { Trash2, Plus, Send, Lock, Search, Sparkles } from 'lucide-react';
import type { FirebaseLiveState } from '../firebaseService';
import { type AdminApi, fmtBdt, fmtTime, statusColor, statusDot } from './adminTypes';

interface PanelProps {
  api: AdminApi;
  state: FirebaseLiveState;
  notify: (kind: 'ok' | 'err', text: string) => void;
}

const inputCls =
  'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15';
const labelCls = 'block text-xs font-semibold text-slate-600 mb-1';
const btnPrimary =
  'inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 disabled:opacity-50 cursor-pointer';
const btnGhost =
  'inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-50 cursor-pointer';

function OwnerGateBanner({ isOwner }: { isOwner: boolean }) {
  if (isOwner) return null;
  return (
    <div className="mb-4 flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-800">
      <Lock className="h-4 w-4 shrink-0" />
      <span>Owner Admin permission is required to save changes in this module. Staff accounts have read-only access here.</span>
    </div>
  );
}

/* ==================== CMS: PROMOS, NOTIFICATIONS, APP CONFIG & POPUP ==================== */
export function CmsPanel({ api, state, notify }: PanelProps) {
  const [busy, setBusy] = useState(false);
  const [pTitle, setPTitle] = useState('');
  const [pCat, setPCat] = useState('recharge');
  const [pDesc, setPDesc] = useState('');
  const [pBanner, setPBanner] = useState('');
  const [nTitle, setNTitle] = useState('');
  const [nFull, setNFull] = useState('');

  const [marquee, setMarquee] = useState(state.appConfig?.marqueeText || '');
  const [newsTitle, setNewsTitle] = useState(state.appConfig?.latestNewsTitle || '');
  const [newsBody, setNewsBody] = useState(state.appConfig?.latestNewsBody || '');

  const bp = state.bonusPopupConfig || {};
  const [bpId, setBpId] = useState(bp.campaignId || 'christmas-red-packet-2026');
  const [bpTitle, setBpTitle] = useState(bp.bonusTitle || '');
  const [bpSub, setBpSub] = useState(bp.bonusSubtitle || '');
  const [bpAmt, setBpAmt] = useState(String(bp.rewardAmount ?? 0));
  const [bpMax, setBpMax] = useState(String(bp.maxClaims ?? 100));
  const [bpDays, setBpDays] = useState('7');
  const [bpEnabled, setBpEnabled] = useState(Boolean(bp.enabled));

  useEffect(() => {
    setMarquee(state.appConfig?.marqueeText || '');
    setNewsTitle(state.appConfig?.latestNewsTitle || '');
    setNewsBody(state.appConfig?.latestNewsBody || '');
  }, [state.appConfig]);

  useEffect(() => {
    if (!state.bonusPopupConfig) return;
    setBpId(state.bonusPopupConfig.campaignId || 'christmas-red-packet-2026');
    setBpTitle(state.bonusPopupConfig.bonusTitle || '');
    setBpSub(state.bonusPopupConfig.bonusSubtitle || '');
    setBpAmt(String(state.bonusPopupConfig.rewardAmount ?? 0));
    setBpMax(String(state.bonusPopupConfig.maxClaims ?? 100));
    setBpEnabled(Boolean(state.bonusPopupConfig.enabled));
  }, [state.bonusPopupConfig]);

  const run = async (fn: () => Promise<void>, okMsg: string) => {
    setBusy(true);
    try {
      await fn();
      notify('ok', okMsg);
    } catch (e) {
      notify('err', api.formatError(e));
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-lg font-bold text-slate-900">Banners, Promotions & Announcements</h2>
          <p className="text-xs text-slate-500">Manage live home marquee, promotional cards, system notices, and popup campaign rules.</p>
        </div>
        {state.isOwner && (
          <button
            type="button"
            disabled={busy}
            onClick={() => run(() => api.adminSeedStarterCms(), 'Starter CMS records synced to Firestore.')}
            className={btnGhost}
          >
            <Sparkles className="h-3.5 w-3.5" />
            Sync Starter CMS
          </button>
        )}
      </div>

      {/* App Marquee & News */}
      <div className="rounded-xl border border-slate-200 bg-white p-5">
        <h3 className="text-sm font-bold text-slate-900 mb-3">Site Marquee & Latest Notice</h3>
        <OwnerGateBanner isOwner={state.isOwner} />
        <div className="grid gap-3 md:grid-cols-2">
          <div className="md:col-span-2">
            <label className={labelCls}>Marquee Ticker Text</label>
            <input className={inputCls} value={marquee} onChange={(e) => setMarquee(e.target.value)} disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Latest Notice Title</label>
            <input className={inputCls} value={newsTitle} onChange={(e) => setNewsTitle(e.target.value)} disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Latest Notice Body</label>
            <input className={inputCls} value={newsBody} onChange={(e) => setNewsBody(e.target.value)} disabled={!state.isOwner} />
          </div>
        </div>
        {state.isOwner && (
          <div className="mt-4">
            <button
              type="button"
              disabled={busy}
              onClick={() =>
                run(
                  () => api.adminUpdateAppConfig({ marqueeText: marquee, latestNewsTitle: newsTitle, latestNewsBody: newsBody }),
                  'Marquee and latest notice updated.',
                )
              }
              className={btnPrimary}
            >
              Save Site Notice
            </button>
          </div>
        )}
      </div>

      {/* Popup Campaign */}
      <div className="rounded-xl border border-slate-200 bg-white p-5">
        <div className="flex items-center justify-between gap-2 mb-3">
          <h3 className="text-sm font-bold text-slate-900">Bonus Popup Campaign</h3>
          <span className={`inline-flex items-center gap-1.5 text-xs font-semibold ${bpEnabled ? 'text-emerald-700' : 'text-slate-500'}`}>
            <span className={`h-2 w-2 rounded-full ${bpEnabled ? 'bg-emerald-500' : 'bg-slate-400'}`} />
            {bpEnabled ? 'Active' : 'Paused'}
          </span>
        </div>
        <OwnerGateBanner isOwner={state.isOwner} />
        <div className="grid gap-3 md:grid-cols-3">
          <div>
            <label className={labelCls}>Campaign ID</label>
            <input className={inputCls} value={bpId} onChange={(e) => setBpId(e.target.value)} disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Title</label>
            <input className={inputCls} value={bpTitle} onChange={(e) => setBpTitle(e.target.value)} disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Subtitle</label>
            <input className={inputCls} value={bpSub} onChange={(e) => setBpSub(e.target.value)} disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Reward Amount (BDT)</label>
            <input className={inputCls} type="number" min="0" value={bpAmt} onChange={(e) => setBpAmt(e.target.value)} disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Max Claims</label>
            <input className={inputCls} type="number" min="0" value={bpMax} onChange={(e) => setBpMax(e.target.value)} disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Extend Expiry (Days from now)</label>
            <input className={inputCls} type="number" min="1" max="365" value={bpDays} onChange={(e) => setBpDays(e.target.value)} disabled={!state.isOwner} />
          </div>
        </div>
        <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
          <label className="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
            <input type="checkbox" checked={bpEnabled} onChange={(e) => setBpEnabled(e.target.checked)} disabled={!state.isOwner} className="h-4 w-4 accent-emerald-700" />
            Campaign Enabled
          </label>
          {state.isOwner && (
            <button
              type="button"
              disabled={busy}
              onClick={() =>
                run(
                  () =>
                    api.adminSaveBonusPopupConfig({
                      campaignId: bpId,
                      bonusTitle: bpTitle,
                      bonusSubtitle: bpSub,
                      rewardAmount: Number(bpAmt) || 0,
                      maxClaims: Number(bpMax) || 0,
                      endTimeMs: Date.now() + Math.max(1, Number(bpDays) || 7) * 86400000,
                      initialDelayMs: Number(bp.initialDelayMs) || 2500,
                      dismissCooldownMs: Number(bp.dismissCooldownMs) || 300000,
                      maxDismissals: Number(bp.maxDismissals) || 3,
                      enabled: bpEnabled,
                    }),
                  'Bonus popup campaign saved.',
                )
              }
              className={btnPrimary}
            >
              Save Campaign
            </button>
          )}
        </div>
      </div>

      {/* Promotions Grid */}
      <div className="grid gap-5 lg:grid-cols-2">
        <div className="rounded-xl border border-slate-200 bg-white p-5">
          <h3 className="text-sm font-bold text-slate-900 mb-3">Promotions ({state.promotions.length})</h3>
          <div className="space-y-2.5 mb-4">
            <div>
              <label className={labelCls}>Title</label>
              <input className={inputCls} value={pTitle} onChange={(e) => setPTitle(e.target.value)} placeholder="Promotion heading" />
            </div>
            <div className="grid grid-cols-2 gap-2.5">
              <div>
                <label className={labelCls}>Category</label>
                <select className={inputCls} value={pCat} onChange={(e) => setPCat(e.target.value)}>
                  <option value="recharge">Recharge</option>
                  <option value="christmas">Festival</option>
                  <option value="lottery">Lottery</option>
                  <option value="vip">VIP</option>
                  <option value="all">All</option>
                </select>
              </div>
              <div>
                <label className={labelCls}>Banner URL / Path</label>
                <input className={inputCls} value={pBanner} onChange={(e) => setPBanner(e.target.value)} placeholder="https://... or /src/assets/..." />
              </div>
            </div>
            <div>
              <label className={labelCls}>Description</label>
              <textarea className={inputCls} rows={2} value={pDesc} onChange={(e) => setPDesc(e.target.value)} placeholder="Terms and details" />
            </div>
            <button
              type="button"
              disabled={busy || !pTitle.trim() || !pDesc.trim()}
              onClick={() =>
                run(async () => {
                  await api.adminAddPromo({ title: pTitle, cat: pCat, desc: pDesc, bannerUrl: pBanner });
                  setPTitle('');
                  setPDesc('');
                  setPBanner('');
                }, 'Promotion published.')
              }
              className={btnPrimary}
            >
              <Plus className="h-4 w-4" />
              Add Promotion
            </button>
          </div>
          <div className="divide-y divide-slate-100 border-t border-slate-100">
            {state.promotions.length === 0 && <p className="py-6 text-center text-xs text-slate-400">No promotions yet.</p>}
            {state.promotions.map((p) => (
              <div key={p.id} className="flex items-start justify-between gap-3 py-3">
                <div className="min-w-0 flex items-start gap-2.5">
                  {p.bannerUrl && (
                    <img src={p.bannerUrl} alt={p.title} className="h-10 w-16 shrink-0 rounded object-cover border border-slate-200" />
                  )}
                  <div className="min-w-0">
                    <div className="truncate text-sm font-semibold text-slate-900">{p.title}</div>
                    <div className="text-xs text-slate-500">{p.cat}</div>
                  </div>
                </div>
                <button
                  type="button"
                  disabled={busy}
                  onClick={() => run(() => api.adminDeletePromo(p.id), 'Promotion deleted.')}
                  className="text-rose-600 hover:bg-rose-50 rounded p-1.5 cursor-pointer"
                  title="Delete"
                >
                  <Trash2 className="h-4 w-4" />
                </button>
              </div>
            ))}
          </div>
        </div>

        {/* Notifications */}
        <div className="rounded-xl border border-slate-200 bg-white p-5">
          <h3 className="text-sm font-bold text-slate-900 mb-3">Notifications ({state.notifications.length})</h3>
          <div className="space-y-2.5 mb-4">
            <div>
              <label className={labelCls}>Title</label>
              <input className={inputCls} value={nTitle} onChange={(e) => setNTitle(e.target.value)} placeholder="Notice title" />
            </div>
            <div>
              <label className={labelCls}>Message Body</label>
              <textarea className={inputCls} rows={3} value={nFull} onChange={(e) => setNFull(e.target.value)} placeholder="Full announcement text" />
            </div>
            <button
              type="button"
              disabled={busy || !nTitle.trim() || !nFull.trim()}
              onClick={() =>
                run(async () => {
                  await api.adminAddNotification({ title: nTitle, full: nFull });
                  setNTitle('');
                  setNFull('');
                }, 'Notification sent.')
              }
              className={btnPrimary}
            >
              <Plus className="h-4 w-4" />
              Publish Notice
            </button>
          </div>
          <div className="divide-y divide-slate-100 border-t border-slate-100">
            {state.notifications.length === 0 && <p className="py-6 text-center text-xs text-slate-400">No notifications yet.</p>}
            {state.notifications.map((n) => (
              <div key={n.id} className="flex items-start justify-between gap-3 py-3">
                <div className="min-w-0">
                  <div className="text-sm font-semibold text-slate-900">{n.title}</div>
                  <div className="text-xs text-slate-500 mt-0.5 line-clamp-2">{n.full}</div>
                  <div className="text-[11px] text-slate-400 mt-1">{n.date || fmtTime(n.createdAt)}</div>
                </div>
                <button
                  type="button"
                  disabled={busy}
                  onClick={() => run(() => api.adminDeleteNotification(n.id), 'Notification deleted.')}
                  className="text-rose-600 hover:bg-rose-50 rounded p-1.5 cursor-pointer"
                  title="Delete"
                >
                  <Trash2 className="h-4 w-4" />
                </button>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}

/* ==================== PLATFORM, PAYMENT NUMBERS & DAILY BONUS ==================== */
export function PlatformPanel({ api, state, notify }: PanelProps) {
  const cfg = state.platformConfig || {};
  const [busy, setBusy] = useState(false);
  const [form, setForm] = useState({
    supportName: cfg.supportName || 'QQKK Support',
    supportOnline: cfg.supportOnline !== false,
    supportGreeting: cfg.supportGreeting || '',
    supportTelegramLabel: cfg.supportTelegramLabel || 'QQKK Official',
    supportUrl: cfg.supportUrl || '',
    telegramUrl: cfg.telegramUrl || '',
    appDownloadUrl: cfg.appDownloadUrl || '',
    iosDownloadUrl: cfg.iosDownloadUrl || '',
    helpCenterBody: cfg.helpCenterBody || '',
    announcementBody: cfg.announcementBody || '',
    nagadNumber: cfg.nagadNumber || '',
    bkashNumber: cfg.bkashNumber || '',
    rocketNumber: cfg.rocketNumber || '',
    nagadEnabled: cfg.nagadEnabled !== false,
    bkashEnabled: cfg.bkashEnabled !== false,
    rocketEnabled: cfg.rocketEnabled !== false,
    dailyBonusEnabled: cfg.dailyBonusEnabled !== false,
    dailyBonusAmounts: Array.isArray(cfg.dailyBonusAmounts) ? cfg.dailyBonusAmounts.slice(0, 7).join(', ') : '7, 12, 17, 22, 27, 37, 57',
    dailyBonusRules: cfg.dailyBonusRules || '',
    dailyBonusTimezone: cfg.dailyBonusTimezone || 'Asia/Dhaka',
    dailyBonusResetHour: String(cfg.dailyBonusResetHour ?? 0),
    dailyBonusWindowStart: cfg.dailyBonusWindowStart || '',
    dailyBonusWindowEnd: cfg.dailyBonusWindowEnd || '',
    dailyBonusCooldownHours: String(cfg.dailyBonusCooldownHours ?? 0),
    dailyBonusMinDeposit: String(cfg.dailyBonusMinDeposit ?? 0),
    dailyBonusMinVipLevel: String(cfg.dailyBonusMinVipLevel ?? 0),
    dailyBonusEligibleScope: (cfg.dailyBonusEligibleScope === 'deposited' || cfg.dailyBonusEligibleScope === 'vip_min' ? cfg.dailyBonusEligibleScope : 'all_active') as 'all_active' | 'deposited' | 'vip_min',
    defaultLanguage: cfg.defaultLanguage === 'bn' ? 'bn' : 'en',
    maintenanceMode: Boolean(cfg.maintenanceMode),
    maintenanceMessage: cfg.maintenanceMessage || '',
  });
  const [logFilter, setLogFilter] = useState<'all' | 'approved' | 'rejected'>('all');

  useEffect(() => {
    const p = state.platformConfig || {};
    setForm({
      supportName: p.supportName || 'QQKK Support',
      supportOnline: p.supportOnline !== false,
      supportGreeting: p.supportGreeting || '',
      supportTelegramLabel: p.supportTelegramLabel || 'QQKK Official',
      supportUrl: p.supportUrl || '',
      telegramUrl: p.telegramUrl || '',
      appDownloadUrl: p.appDownloadUrl || '',
      iosDownloadUrl: p.iosDownloadUrl || '',
      helpCenterBody: p.helpCenterBody || '',
      announcementBody: p.announcementBody || '',
      nagadNumber: p.nagadNumber || '',
      bkashNumber: p.bkashNumber || '',
      rocketNumber: p.rocketNumber || '',
      nagadEnabled: p.nagadEnabled !== false,
      bkashEnabled: p.bkashEnabled !== false,
      rocketEnabled: p.rocketEnabled !== false,
      dailyBonusEnabled: p.dailyBonusEnabled !== false,
      dailyBonusAmounts: Array.isArray(p.dailyBonusAmounts) ? p.dailyBonusAmounts.slice(0, 7).join(', ') : '7, 12, 17, 22, 27, 37, 57',
      dailyBonusRules: p.dailyBonusRules || '',
      dailyBonusTimezone: p.dailyBonusTimezone || 'Asia/Dhaka',
      dailyBonusResetHour: String(p.dailyBonusResetHour ?? 0),
      dailyBonusWindowStart: p.dailyBonusWindowStart || '',
      dailyBonusWindowEnd: p.dailyBonusWindowEnd || '',
      dailyBonusCooldownHours: String(p.dailyBonusCooldownHours ?? 0),
      dailyBonusMinDeposit: String(p.dailyBonusMinDeposit ?? 0),
      dailyBonusMinVipLevel: String(p.dailyBonusMinVipLevel ?? 0),
      dailyBonusEligibleScope: (p.dailyBonusEligibleScope === 'deposited' || p.dailyBonusEligibleScope === 'vip_min' ? p.dailyBonusEligibleScope : 'all_active') as 'all_active' | 'deposited' | 'vip_min',
      defaultLanguage: p.defaultLanguage === 'bn' ? 'bn' : 'en',
      maintenanceMode: Boolean(p.maintenanceMode),
      maintenanceMessage: p.maintenanceMessage || '',
    });
  }, [state.platformConfig]);

  const dailyClaims = state.adminDailyBonusClaims || [];
  const dailyLogs = state.adminDailyBonusLogs || [];
  const totalDailyPaid = dailyClaims.reduce((s, c) => s + (Number(c.amount) || 0), 0);
  const rejectedDailyCount = dailyLogs.filter((l) => l.status === 'rejected').length;
  const filteredDailyLogs = dailyLogs.filter((l) => logFilter === 'all' || l.status === logFilter);

  const save = async () => {
    setBusy(true);
    try {
      const amounts = form.dailyBonusAmounts
        .split(',')
        .map((x: string) => Number(x.trim()))
        .filter((n: number) => Number.isFinite(n) && n >= 0)
        .slice(0, 7);
      await api.adminSavePlatformConfig({
        ...form,
        dailyBonusAmounts: amounts.length === 7 ? amounts : [7, 12, 17, 22, 27, 37, 57],
        dailyBonusResetHour: Number(form.dailyBonusResetHour) || 0,
        dailyBonusCooldownHours: Number(form.dailyBonusCooldownHours) || 0,
        dailyBonusMinDeposit: Number(form.dailyBonusMinDeposit) || 0,
        dailyBonusMinVipLevel: Number(form.dailyBonusMinVipLevel) || 0,
      });
      notify('ok', 'Platform & automatic Daily Bonus settings saved.');
    } catch (e) {
      notify('err', api.formatError(e));
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="space-y-5">
      <div>
        <h2 className="text-lg font-bold text-slate-900">Payment Methods, Daily Bonus & Site Settings</h2>
        <p className="text-xs text-slate-500">Changes apply immediately across the user website via Firestore.</p>
      </div>
      <OwnerGateBanner isOwner={state.isOwner} />

      <div className="rounded-xl border border-rose-200 bg-rose-50/40 p-5">
        <div className="flex flex-wrap items-center justify-between gap-2 mb-3">
          <div>
            <h3 className="text-sm font-bold text-slate-900">Global Site Maintenance Mode</h3>
            <p className="text-xs text-slate-600">When enabled, the user site shows a maintenance screen and blocks new bets. Admin panel stays accessible.</p>
          </div>
          <label className="inline-flex items-center gap-2 text-xs font-bold text-rose-800 cursor-pointer">
            <input
              type="checkbox"
              disabled={!state.isOwner}
              checked={form.maintenanceMode}
              onChange={(e) => setForm((f) => ({ ...f, maintenanceMode: e.target.checked }))}
              className="h-4 w-4 accent-rose-600"
            />
            {form.maintenanceMode ? 'ACTIVE (Site Paused)' : 'OFF (Site Live)'}
          </label>
        </div>
        <input
          className={inputCls}
          disabled={!state.isOwner}
          value={form.maintenanceMessage}
          onChange={(e) => setForm((f) => ({ ...f, maintenanceMessage: e.target.value }))}
          placeholder="Message shown to visitors during maintenance..."
        />
      </div>

      <div className="rounded-xl border border-slate-200 bg-white p-5">
        <div className="flex flex-wrap items-center justify-between gap-2 mb-3">
          <h3 className="text-sm font-bold text-slate-900">Receiving Wallet Numbers</h3>
          <span className="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
            Manual Admin Verification (Gateway API not connected)
          </span>
        </div>
        <div className="grid gap-4 md:grid-cols-3">
          {([
            ['Nagad', 'nagadNumber', 'nagadEnabled', '/assets/images/payments/nagad.svg', '#f15a24'],
            ['bKash', 'bkashNumber', 'bkashEnabled', '/assets/images/payments/bkash.svg', '#e2136e'],
            ['Rocket', 'rocketNumber', 'rocketEnabled', '/assets/images/payments/rocket.svg', '#8b3392'],
          ] as const).map(([label, numKey, enKey, logoSrc, accent]) => (
            <div key={label} className="rounded-lg border border-slate-200 p-3.5" style={{ borderTopWidth: 3, borderTopColor: accent }}>
              <div className="flex items-center justify-between gap-2 mb-3">
                <div className="flex items-center gap-2.5 min-w-0">
                  <div className="h-9 w-16 shrink-0 rounded-md border border-slate-200 bg-white p-1 flex items-center justify-center">
                    <img src={logoSrc} alt={`${label} official logo`} className="max-h-full max-w-full object-contain" />
                  </div>
                  <span className="text-sm font-bold text-slate-900">{label}</span>
                </div>
                <label className="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 cursor-pointer shrink-0">
                  <input
                    type="checkbox"
                    disabled={!state.isOwner}
                    checked={form[enKey]}
                    onChange={(e) => setForm((f) => ({ ...f, [enKey]: e.target.checked }))}
                    className="h-3.5 w-3.5 accent-emerald-700"
                  />
                  Active
                </label>
              </div>
              <input
                className={inputCls}
                disabled={!state.isOwner}
                value={form[numKey]}
                onChange={(e) => setForm((f) => ({ ...f, [numKey]: e.target.value }))}
                placeholder={`Enter ${label} number`}
              />
            </div>
          ))}
        </div>
      </div>

      <div className="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h3 className="text-sm font-bold text-slate-900">Automatic Daily Bonus Settings</h3>
            <p className="text-xs text-slate-500">Eligible claims credit main wallet balance immediately with zero manual approval.</p>
          </div>
          <label className="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
            <input
              type="checkbox"
              disabled={!state.isOwner}
              checked={form.dailyBonusEnabled}
              onChange={(e) => setForm((f) => ({ ...f, dailyBonusEnabled: e.target.checked }))}
              className="h-4 w-4 accent-emerald-700"
            />
            Enabled
          </label>
        </div>
        <div className="grid gap-3 md:grid-cols-3">
          <div className="md:col-span-2">
            <label className={labelCls}>Day 1–7 Amounts (comma separated, BDT)</label>
            <input
              className={inputCls}
              disabled={!state.isOwner}
              value={form.dailyBonusAmounts}
              onChange={(e) => setForm((f) => ({ ...f, dailyBonusAmounts: e.target.value }))}
            />
          </div>
          <div>
            <label className={labelCls}>Eligible Members</label>
            <select
              className={inputCls}
              disabled={!state.isOwner}
              value={form.dailyBonusEligibleScope}
              onChange={(e) => setForm((f) => ({ ...f, dailyBonusEligibleScope: e.target.value as 'all_active' | 'deposited' | 'vip_min' }))}
            >
              <option value="all_active">All Active Members</option>
              <option value="deposited">Deposited Members Only</option>
              <option value="vip_min">VIP Level Requirement</option>
            </select>
          </div>
          <div>
            <label className={labelCls}>Min Total Deposit (BDT)</label>
            <input
              type="number"
              min="0"
              className={inputCls}
              disabled={!state.isOwner}
              value={form.dailyBonusMinDeposit}
              onChange={(e) => setForm((f) => ({ ...f, dailyBonusMinDeposit: e.target.value }))}
            />
          </div>
          <div>
            <label className={labelCls}>Min VIP Level (0–20)</label>
            <input
              type="number"
              min="0"
              max="20"
              className={inputCls}
              disabled={!state.isOwner}
              value={form.dailyBonusMinVipLevel}
              onChange={(e) => setForm((f) => ({ ...f, dailyBonusMinVipLevel: e.target.value }))}
            />
          </div>
          <div>
            <label className={labelCls}>Cooldown (Hours, 0 = daily)</label>
            <input
              type="number"
              min="0"
              max="168"
              className={inputCls}
              disabled={!state.isOwner}
              value={form.dailyBonusCooldownHours}
              onChange={(e) => setForm((f) => ({ ...f, dailyBonusCooldownHours: e.target.value }))}
            />
          </div>
          <div>
            <label className={labelCls}>Claim Window Start (HH:MM)</label>
            <input
              className={inputCls}
              disabled={!state.isOwner}
              placeholder="09:00"
              value={form.dailyBonusWindowStart}
              onChange={(e) => setForm((f) => ({ ...f, dailyBonusWindowStart: e.target.value }))}
            />
          </div>
          <div>
            <label className={labelCls}>Claim Window End (HH:MM)</label>
            <input
              className={inputCls}
              disabled={!state.isOwner}
              placeholder="23:00"
              value={form.dailyBonusWindowEnd}
              onChange={(e) => setForm((f) => ({ ...f, dailyBonusWindowEnd: e.target.value }))}
            />
          </div>
          <div>
            <label className={labelCls}>Timezone</label>
            <input
              className={inputCls}
              disabled={!state.isOwner}
              value={form.dailyBonusTimezone}
              onChange={(e) => setForm((f) => ({ ...f, dailyBonusTimezone: e.target.value }))}
            />
          </div>
          <div>
            <label className={labelCls}>Default Language</label>
            <select
              className={inputCls}
              disabled={!state.isOwner}
              value={form.defaultLanguage}
              onChange={(e) => setForm((f) => ({ ...f, defaultLanguage: e.target.value }))}
            >
              <option value="en">English (en)</option>
              <option value="bn">Bangla (bn)</option>
            </select>
          </div>
          <div className="md:col-span-2">
            <label className={labelCls}>Daily Bonus Rules</label>
            <textarea
              className={inputCls}
              rows={2}
              disabled={!state.isOwner}
              value={form.dailyBonusRules}
              onChange={(e) => setForm((f) => ({ ...f, dailyBonusRules: e.target.value }))}
            />
          </div>
        </div>

        {/* Monitoring KPIs & Attempt Logs */}
        <div className="border-t border-slate-100 pt-4 space-y-3">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <div className="flex flex-wrap items-center gap-4 text-xs">
              <span className="font-semibold text-slate-600">Total Paid: <strong className="text-emerald-700 tabular-nums">৳ {fmtBdt(totalDailyPaid)}</strong></span>
              <span className="font-semibold text-slate-600">Credited: <strong className="text-slate-900 tabular-nums">{dailyClaims.length}</strong></span>
              <span className="font-semibold text-slate-600">Rejected Attempts: <strong className="text-rose-700 tabular-nums">{rejectedDailyCount}</strong></span>
            </div>
            <div className="flex items-center gap-1.5">
              {(['all', 'approved', 'rejected'] as const).map((st) => (
                <button
                  key={st}
                  type="button"
                  onClick={() => setLogFilter(st)}
                  className={`rounded-md px-2.5 py-1 text-[11px] font-semibold cursor-pointer ${
                    logFilter === st ? 'bg-emerald-700 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                  }`}
                >
                  {st === 'all' ? 'All' : st === 'approved' ? 'Credited' : 'Rejected'}
                </button>
              ))}
            </div>
          </div>
          {filteredDailyLogs.length === 0 ? (
            <p className="rounded-lg bg-slate-50 py-5 text-center text-xs text-slate-400">No Daily Bonus attempts recorded yet.</p>
          ) : (
            <div className="overflow-x-auto rounded-lg border border-slate-200">
              <table className="w-full text-left text-xs">
                <thead className="bg-slate-50 text-[11px] font-semibold text-slate-600">
                  <tr>
                    <th className="px-3 py-2">User</th>
                    <th className="px-3 py-2">Date / Time</th>
                    <th className="px-3 py-2">Day</th>
                    <th className="px-3 py-2 text-right">Amount</th>
                    <th className="px-3 py-2 text-right">Balance After</th>
                    <th className="px-3 py-2">Status</th>
                    <th className="px-3 py-2">Reason</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {filteredDailyLogs.slice(0, 50).map((l) => (
                    <tr key={l.id}>
                      <td className="px-3 py-2 font-medium text-slate-800">{l.accountId || l.userId}</td>
                      <td className="px-3 py-2 tabular-nums text-slate-600">{l.claimDate} · {fmtTime(l.createdAt)}</td>
                      <td className="px-3 py-2">Day {l.dayNumber}</td>
                      <td className="px-3 py-2 text-right font-semibold tabular-nums">৳ {fmtBdt(l.amount)}</td>
                      <td className="px-3 py-2 text-right tabular-nums">৳ {fmtBdt(l.balanceAfter)}</td>
                      <td className="px-3 py-2">
                        <span className={`inline-flex items-center gap-1 font-semibold ${statusColor(l.status)}`}>
                          <span className={`h-1.5 w-1.5 rounded-full ${statusDot(l.status)}`} />
                          {l.status === 'approved' ? 'Credited' : 'Rejected'}
                        </span>
                      </td>
                      <td className="px-3 py-2 text-slate-600 max-w-[200px] truncate">{l.reason}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      </div>

      <div className="rounded-xl border border-slate-200 bg-white p-5">
        <h3 className="text-sm font-bold text-slate-900 mb-3">Support, Telegram & App Links</h3>
        <div className="grid gap-3 md:grid-cols-2">
          <div>
            <label className={labelCls}>Support Agent Name</label>
            <input className={inputCls} disabled={!state.isOwner} value={form.supportName} onChange={(e) => setForm((f) => ({ ...f, supportName: e.target.value }))} />
          </div>
          <div>
            <label className={labelCls}>Telegram Label</label>
            <input className={inputCls} disabled={!state.isOwner} value={form.supportTelegramLabel} onChange={(e) => setForm((f) => ({ ...f, supportTelegramLabel: e.target.value }))} />
          </div>
          <div>
            <label className={labelCls}>Telegram URL</label>
            <input className={inputCls} disabled={!state.isOwner} value={form.telegramUrl} onChange={(e) => setForm((f) => ({ ...f, telegramUrl: e.target.value }))} placeholder="https://t.me/..." />
          </div>
          <div>
            <label className={labelCls}>External Support URL</label>
            <input className={inputCls} disabled={!state.isOwner} value={form.supportUrl} onChange={(e) => setForm((f) => ({ ...f, supportUrl: e.target.value }))} placeholder="https://..." />
          </div>
          <div>
            <label className={labelCls}>Android APK URL</label>
            <input className={inputCls} disabled={!state.isOwner} value={form.appDownloadUrl} onChange={(e) => setForm((f) => ({ ...f, appDownloadUrl: e.target.value }))} placeholder="https://..." />
          </div>
          <div>
            <label className={labelCls}>iOS App URL</label>
            <input className={inputCls} disabled={!state.isOwner} value={form.iosDownloadUrl} onChange={(e) => setForm((f) => ({ ...f, iosDownloadUrl: e.target.value }))} placeholder="https://..." />
          </div>
          <div className="md:col-span-2">
            <label className={labelCls}>Support Welcome Greeting</label>
            <textarea className={inputCls} rows={2} disabled={!state.isOwner} value={form.supportGreeting} onChange={(e) => setForm((f) => ({ ...f, supportGreeting: e.target.value }))} />
          </div>
          <div className="md:col-span-2">
            <label className={labelCls}>Help Center Body</label>
            <textarea className={inputCls} rows={2} disabled={!state.isOwner} value={form.helpCenterBody} onChange={(e) => setForm((f) => ({ ...f, helpCenterBody: e.target.value }))} />
          </div>
          <div className="md:col-span-2">
            <label className={labelCls}>Announcement Body</label>
            <textarea className={inputCls} rows={2} disabled={!state.isOwner} value={form.announcementBody} onChange={(e) => setForm((f) => ({ ...f, announcementBody: e.target.value }))} />
          </div>
        </div>
        {state.isOwner && (
          <div className="mt-4 flex items-center justify-between">
            <label className="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
              <input
                type="checkbox"
                checked={form.supportOnline}
                onChange={(e) => setForm((f) => ({ ...f, supportOnline: e.target.checked }))}
                className="h-4 w-4 accent-emerald-700"
              />
              Support Online
            </label>
            <button type="button" disabled={busy} onClick={save} className={btnPrimary}>
              Save All Platform Settings
            </button>
          </div>
        )}
      </div>
    </div>
  );
}

/* ==================== VIP CONFIGURATION ==================== */
export function VipPanel({ api, state, notify }: PanelProps) {
  const vc = state.vipConfig || {};
  const [busy, setBusy] = useState(false);
  const [enabled, setEnabled] = useState(vc.enabled !== false);
  const [unlockDays, setUnlockDays] = useState(String(vc.unlockPeriodDays ?? 30));
  const [rules, setRules] = useState(vc.rulesText || '');
  const [levels, setLevels] = useState<any[]>(
    Array.isArray(vc.levels) && vc.levels.length
      ? vc.levels
      : [
          { level: 1, name: 'VIP1', minDeposit: 100, minBet: 2000, salaryAmount: 0 },
          { level: 2, name: 'VIP2', minDeposit: 500, minBet: 10000, salaryAmount: 0 },
        ],
  );

  useEffect(() => {
    if (!state.vipConfig) return;
    setEnabled(state.vipConfig.enabled !== false);
    setUnlockDays(String(state.vipConfig.unlockPeriodDays ?? 30));
    setRules(state.vipConfig.rulesText || '');
    if (Array.isArray(state.vipConfig.levels)) setLevels(state.vipConfig.levels);
  }, [state.vipConfig]);

  const updateLevel = (idx: number, key: string, val: string) => {
    setLevels((prev) => prev.map((l, i) => (i === idx ? { ...l, [key]: key === 'name' ? val : Number(val) || 0 } : l)));
  };

  const save = async () => {
    setBusy(true);
    try {
      await api.adminSaveVipConfig({
        enabled,
        unlockPeriodDays: Number(unlockDays) || 0,
        rulesText: rules,
        levels,
      });
      notify('ok', 'VIP configuration saved.');
    } catch (e) {
      notify('err', api.formatError(e));
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="space-y-5">
      <div>
        <h2 className="text-lg font-bold text-slate-900">VIP Levels & Salary Rules</h2>
        <p className="text-xs text-slate-500">Define upgrade thresholds and salary rewards shown in the Member VIP screen.</p>
      </div>
      <OwnerGateBanner isOwner={state.isOwner} />
      <div className="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <label className="inline-flex items-center gap-2 text-sm font-semibold text-slate-800 cursor-pointer">
            <input type="checkbox" disabled={!state.isOwner} checked={enabled} onChange={(e) => setEnabled(e.target.checked)} className="h-4 w-4 accent-emerald-700" />
            VIP Program Enabled
          </label>
          <div className="w-48">
            <label className={labelCls}>Unlock Period (Days)</label>
            <input className={inputCls} type="number" disabled={!state.isOwner} value={unlockDays} onChange={(e) => setUnlockDays(e.target.value)} />
          </div>
        </div>
        <div>
          <label className={labelCls}>VIP Rules Text</label>
          <textarea className={inputCls} rows={3} disabled={!state.isOwner} value={rules} onChange={(e) => setRules(e.target.value)} />
        </div>
        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead>
              <tr className="border-b border-slate-200 text-slate-500">
                <th className="py-2 pr-2">Level</th>
                <th className="py-2 pr-2">Name</th>
                <th className="py-2 pr-2">Min Deposit</th>
                <th className="py-2 pr-2">Min Bet</th>
                <th className="py-2 pr-2">Salary (BDT)</th>
                {state.isOwner && <th className="py-2 text-right">Remove</th>}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {levels.map((lv, idx) => (
                <tr key={idx}>
                  <td className="py-2 pr-2">
                    <input className={inputCls} type="number" disabled={!state.isOwner} value={lv.level} onChange={(e) => updateLevel(idx, 'level', e.target.value)} />
                  </td>
                  <td className="py-2 pr-2">
                    <input className={inputCls} disabled={!state.isOwner} value={lv.name} onChange={(e) => updateLevel(idx, 'name', e.target.value)} />
                  </td>
                  <td className="py-2 pr-2">
                    <input className={inputCls} type="number" disabled={!state.isOwner} value={lv.minDeposit} onChange={(e) => updateLevel(idx, 'minDeposit', e.target.value)} />
                  </td>
                  <td className="py-2 pr-2">
                    <input className={inputCls} type="number" disabled={!state.isOwner} value={lv.minBet} onChange={(e) => updateLevel(idx, 'minBet', e.target.value)} />
                  </td>
                  <td className="py-2 pr-2">
                    <input className={inputCls} type="number" disabled={!state.isOwner} value={lv.salaryAmount} onChange={(e) => updateLevel(idx, 'salaryAmount', e.target.value)} />
                  </td>
                  {state.isOwner && (
                    <td className="py-2 text-right">
                      <button
                        type="button"
                        onClick={() => setLevels((prev) => prev.filter((_, i) => i !== idx))}
                        className="text-rose-600 hover:bg-rose-50 rounded p-1.5 cursor-pointer"
                      >
                        <Trash2 className="h-4 w-4" />
                      </button>
                    </td>
                  )}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {state.isOwner && (
          <div className="flex flex-wrap items-center justify-between gap-2 pt-2">
            <button
              type="button"
              onClick={() =>
                setLevels((prev) => [
                  ...prev,
                  { level: prev.length + 1, name: `VIP${prev.length + 1}`, minDeposit: 0, minBet: 0, salaryAmount: 0 },
                ])
              }
              className={btnGhost}
            >
              <Plus className="h-3.5 w-3.5" />
              Add Level
            </button>
            <button type="button" disabled={busy} onClick={save} className={btnPrimary}>
              Save VIP Rules
            </button>
          </div>
        )}
      </div>
    </div>
  );
}

/* ==================== REFERRAL CONFIG & RECORDS ==================== */
export function ReferralPanel({ api, state, notify }: PanelProps) {
  const rc = state.referralConfig || {};
  const [busy, setBusy] = useState(false);
  const [enabled, setEnabled] = useState(rc.enabled !== false);
  const [invAmt, setInvAmt] = useState(String(rc.inviteRewardAmount ?? 0));
  const [depPct, setDepPct] = useState(String(rc.depositRebatePct ?? 0));
  const [betPct, setBetPct] = useState(String(rc.bettingRebatePct ?? 0));
  const [minDep, setMinDep] = useState(String(rc.minValidDeposit ?? 100));
  const [intervalMin, setIntervalMin] = useState(String(rc.updateIntervalMinutes ?? 10));
  const [rules, setRules] = useState(rc.rulesText || '');

  const [refUid, setRefUid] = useState('');
  const [mask, setMask] = useState('');
  const [refStatus, setRefStatus] = useState<'registered' | 'valid' | 'deposited'>('valid');
  const [refType, setRefType] = useState<'invitation' | 'achievement' | 'deposit_rebate' | 'betting_rebate'>('invitation');
  const [refReward, setRefReward] = useState('0');
  const [refCredit, setRefCredit] = useState(false);

  useEffect(() => {
    if (!state.referralConfig) return;
    setEnabled(state.referralConfig.enabled !== false);
    setInvAmt(String(state.referralConfig.inviteRewardAmount ?? 0));
    setDepPct(String(state.referralConfig.depositRebatePct ?? 0));
    setBetPct(String(state.referralConfig.bettingRebatePct ?? 0));
    setMinDep(String(state.referralConfig.minValidDeposit ?? 100));
    setIntervalMin(String(state.referralConfig.updateIntervalMinutes ?? 10));
    setRules(state.referralConfig.rulesText || '');
  }, [state.referralConfig]);

  const saveCfg = async () => {
    setBusy(true);
    try {
      await api.adminSaveReferralConfig({
        enabled,
        inviteRewardAmount: Number(invAmt) || 0,
        depositRebatePct: Number(depPct) || 0,
        bettingRebatePct: Number(betPct) || 0,
        minValidDeposit: Number(minDep) || 0,
        updateIntervalMinutes: Number(intervalMin) || 10,
        rulesText: rules,
      });
      notify('ok', 'Referral configuration saved.');
    } catch (e) {
      notify('err', api.formatError(e));
    } finally {
      setBusy(false);
    }
  };

  const addRec = async () => {
    setBusy(true);
    try {
      await api.adminCreateReferralRecord({
        referrerId: refUid,
        inviteeMask: mask,
        status: refStatus,
        rewardType: refType,
        depositTotal: 0,
        rewardEarned: Number(refReward) || 0,
        creditBalance: refCredit,
      });
      setMask('');
      setRefReward('0');
      notify('ok', 'Referral record recorded.');
    } catch (e) {
      notify('err', api.formatError(e));
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="space-y-5">
      <div>
        <h2 className="text-lg font-bold text-slate-900">Referral Program & Records</h2>
        <p className="text-xs text-slate-500">Configure invite rewards, rebate rates, and verify referral records.</p>
      </div>
      <OwnerGateBanner isOwner={state.isOwner} />
      <div className="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
        <div className="grid gap-3 md:grid-cols-3">
          <div>
            <label className={labelCls}>Invite Reward (BDT)</label>
            <input className={inputCls} type="number" disabled={!state.isOwner} value={invAmt} onChange={(e) => setInvAmt(e.target.value)} />
          </div>
          <div>
            <label className={labelCls}>Deposit Rebate (%)</label>
            <input className={inputCls} type="number" step="0.1" disabled={!state.isOwner} value={depPct} onChange={(e) => setDepPct(e.target.value)} />
          </div>
          <div>
            <label className={labelCls}>Betting Rebate (%)</label>
            <input className={inputCls} type="number" step="0.1" disabled={!state.isOwner} value={betPct} onChange={(e) => setBetPct(e.target.value)} />
          </div>
          <div>
            <label className={labelCls}>Min Valid Deposit (BDT)</label>
            <input className={inputCls} type="number" disabled={!state.isOwner} value={minDep} onChange={(e) => setMinDep(e.target.value)} />
          </div>
          <div>
            <label className={labelCls}>Update Interval (min)</label>
            <input className={inputCls} type="number" disabled={!state.isOwner} value={intervalMin} onChange={(e) => setIntervalMin(e.target.value)} />
          </div>
          <div className="flex items-end pb-2">
            <label className="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
              <input type="checkbox" disabled={!state.isOwner} checked={enabled} onChange={(e) => setEnabled(e.target.checked)} className="h-4 w-4 accent-emerald-700" />
              Referral Enabled
            </label>
          </div>
          <div className="md:col-span-3">
            <label className={labelCls}>Referral Rules</label>
            <textarea className={inputCls} rows={2} disabled={!state.isOwner} value={rules} onChange={(e) => setRules(e.target.value)} />
          </div>
        </div>
        {state.isOwner && (
          <button type="button" disabled={busy} onClick={saveCfg} className={btnPrimary}>
            Save Referral Rules
          </button>
        )}
      </div>

      <div className="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
        <h3 className="text-sm font-bold text-slate-900">Record Verified Referral</h3>
        <div className="grid gap-3 md:grid-cols-3">
          <div>
            <label className={labelCls}>Referrer User</label>
            <select className={inputCls} value={refUid} onChange={(e) => setRefUid(e.target.value)}>
              <option value="">Select referrer...</option>
              {state.adminUsers.map((u) => (
                <option key={u.id} value={u.id}>
                  {u.accountId || u.id} — {u.displayName || 'Member'}
                </option>
              ))}
            </select>
          </div>
          <div>
            <label className={labelCls}>Invitee Mask</label>
            <input className={inputCls} value={mask} onChange={(e) => setMask(e.target.value)} placeholder="e.g. QQ****12" />
          </div>
          <div>
            <label className={labelCls}>Reward (BDT)</label>
            <input className={inputCls} type="number" min="0" value={refReward} onChange={(e) => setRefReward(e.target.value)} />
          </div>
          <div>
            <label className={labelCls}>Status</label>
            <select className={inputCls} value={refStatus} onChange={(e) => setRefStatus(e.target.value as any)}>
              <option value="registered">Registered</option>
              <option value="valid">Valid</option>
              <option value="deposited">Deposited</option>
            </select>
          </div>
          <div>
            <label className={labelCls}>Type</label>
            <select className={inputCls} value={refType} onChange={(e) => setRefType(e.target.value as any)}>
              <option value="invitation">Invitation</option>
              <option value="achievement">Achievement</option>
              <option value="deposit_rebate">Deposit Rebate</option>
              <option value="betting_rebate">Betting Rebate</option>
            </select>
          </div>
          <div className="flex items-end pb-2">
            <label className="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
              <input type="checkbox" checked={refCredit} onChange={(e) => setRefCredit(e.target.checked)} className="h-4 w-4 accent-emerald-700" />
              Credit Reward to Balance
            </label>
          </div>
        </div>
        <button type="button" disabled={busy || !refUid || !mask.trim()} onClick={addRec} className={btnPrimary}>
          <Plus className="h-4 w-4" />
          Add Record
        </button>

        <div className="overflow-x-auto border-t border-slate-100 pt-3">
          <table className="w-full text-left text-xs">
            <thead>
              <tr className="border-b border-slate-200 text-slate-500">
                <th className="py-2 pr-3">Date</th>
                <th className="py-2 pr-3">Invitee</th>
                <th className="py-2 pr-3">Type</th>
                <th className="py-2 pr-3">Status</th>
                <th className="py-2 text-right">Reward</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {state.adminReferrals.length === 0 && (
                <tr>
                  <td colSpan={5} className="py-6 text-center text-slate-400">No referral records yet.</td>
                </tr>
              )}
              {state.adminReferrals.map((r) => (
                <tr key={r.id}>
                  <td className="py-2.5 pr-3 text-slate-600">{r.registeredDate || fmtTime(r.createdAt)}</td>
                  <td className="py-2.5 pr-3 font-medium text-slate-900">{r.inviteeMask}</td>
                  <td className="py-2.5 pr-3 text-slate-600">{r.rewardType}</td>
                  <td className="py-2.5 pr-3">
                    <span className={`inline-flex items-center gap-1.5 font-semibold ${statusColor(r.status)}`}>
                      <span className={`h-1.5 w-1.5 rounded-full ${statusDot(r.status)}`} />
                      {r.status}
                    </span>
                  </td>
                  <td className="py-2.5 text-right font-semibold tabular-nums text-slate-900">৳ {fmtBdt(r.rewardEarned)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}

/* ==================== LIVE SUPPORT CHAT ==================== */
export function SupportPanel({ api, state, notify }: PanelProps) {
  const [reply, setReply] = useState('');
  const [sending, setSending] = useState(false);
  const activeId = state.adminActiveChatUserId;

  const send = async () => {
    if (!activeId || !reply.trim()) return;
    setSending(true);
    try {
      await api.adminReplySupport(activeId, reply);
      setReply('');
    } catch (e) {
      notify('err', api.formatError(e));
    } finally {
      setSending(false);
    }
  };

  return (
    <div className="space-y-4">
      <div>
        <h2 className="text-lg font-bold text-slate-900">Customer Service Live Chat</h2>
        <p className="text-xs text-slate-500">Reply to member inquiries in real time.</p>
      </div>
      <div className="grid gap-4 lg:grid-cols-3">
        <div className="rounded-xl border border-slate-200 bg-white overflow-hidden">
          <div className="border-b border-slate-100 px-4 py-3 text-xs font-bold uppercase tracking-wider text-slate-500">
            Conversations ({state.adminSupportChats.length})
          </div>
          <div className="max-h-[460px] overflow-y-auto divide-y divide-slate-100">
            {state.adminSupportChats.length === 0 && (
              <p className="p-6 text-center text-xs text-slate-400">No support threads yet.</p>
            )}
            {state.adminSupportChats.map((c) => (
              <button
                key={c.userId}
                type="button"
                onClick={() => api.adminOpenSupportChat(c.userId)}
                className={`w-full text-left px-4 py-3 transition hover:bg-slate-50 cursor-pointer ${
                  activeId === c.userId ? 'bg-emerald-50 border-l-2 border-l-emerald-700' : ''
                }`}
              >
                <div className="flex items-center justify-between gap-2">
                  <span className="truncate text-sm font-semibold text-slate-900">{c.displayName || c.accountId || c.userId}</span>
                  {c.unreadForAdmin && <span className="h-2 w-2 shrink-0 rounded-full bg-rose-500" title="Unread" />}
                </div>
                <p className="truncate text-xs text-slate-500 mt-0.5">{c.lastMessage || 'No messages'}</p>
              </button>
            ))}
          </div>
        </div>

        <div className="lg:col-span-2 rounded-xl border border-slate-200 bg-white flex flex-col min-h-[460px]">
          <div className="border-b border-slate-100 px-4 py-3 flex items-center justify-between">
            <span className="text-sm font-bold text-slate-900">
              {activeId ? state.adminSupportChats.find((c) => c.userId === activeId)?.displayName || activeId : 'Select a conversation'}
            </span>
            {activeId && <span className="text-xs text-slate-400">{activeId.slice(0, 12)}</span>}
          </div>
          <div className="flex-1 overflow-y-auto p-4 space-y-2.5 max-h-[360px] bg-slate-50/60">
            {!activeId && <p className="text-center text-xs text-slate-400 pt-16">Choose a member thread on the left to read and reply.</p>}
            {activeId && state.adminActiveChatMessages.length === 0 && (
              <p className="text-center text-xs text-slate-400 pt-16">No messages in this thread yet.</p>
            )}
            {state.adminActiveChatMessages.map((m) => {
              const isAdmin = m.senderRole === 'admin';
              return (
                <div key={m.id} className={`flex ${isAdmin ? 'justify-end' : 'justify-start'}`}>
                  <div
                    className={`max-w-[78%] rounded-xl px-3.5 py-2 text-sm ${
                      isAdmin ? 'bg-emerald-700 text-white' : 'bg-white border border-slate-200 text-slate-900'
                    }`}
                  >
                    <div className={`text-[10px] font-semibold mb-0.5 ${isAdmin ? 'text-emerald-100' : 'text-slate-400'}`}>
                      {m.senderName || (isAdmin ? 'Admin' : 'Member')}
                    </div>
                    <div className="whitespace-pre-wrap break-words">{m.text}</div>
                  </div>
                </div>
              );
            })}
          </div>
          <div className="border-t border-slate-100 p-3 flex items-center gap-2">
            <input
              className={inputCls}
              disabled={!activeId || sending}
              value={reply}
              onChange={(e) => setReply(e.target.value)}
              onKeyDown={(e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                  e.preventDefault();
                  void send();
                }
              }}
              placeholder={activeId ? 'Write a reply...' : 'Select a conversation first'}
            />
            <button type="button" disabled={!activeId || !reply.trim() || sending} onClick={send} className={btnPrimary}>
              <Send className="h-4 w-4" />
              Send
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

/* ==================== IMMUTABLE ACTIVITY LOGS ==================== */
export function AuditLogsPanel({ state }: PanelProps) {
  const [q, setQ] = useState('');
  const filtered = state.adminAuditLogs.filter((l) => {
    if (!q.trim()) return true;
    const hay = `${l.action || ''} ${l.adminEmail || ''} ${l.targetType || ''} ${l.targetId || ''} ${l.note || ''}`.toLowerCase();
    return hay.includes(q.trim().toLowerCase());
  });

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-lg font-bold text-slate-900">Admin Activity Logs</h2>
          <p className="text-xs text-slate-500">Immutable record of administrative actions stored in Firestore.</p>
        </div>
        <div className="relative w-full sm:w-64">
          <Search className="h-4 w-4 text-slate-400 absolute left-3 top-2.5" />
          <input className={`${inputCls} pl-9`} value={q} onChange={(e) => setQ(e.target.value)} placeholder="Search logs..." />
        </div>
      </div>
      <div className="rounded-xl border border-slate-200 bg-white overflow-hidden">
        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead className="bg-slate-50 border-b border-slate-200 text-slate-500">
              <tr>
                <th className="px-4 py-3 font-semibold">Time</th>
                <th className="px-4 py-3 font-semibold">Admin</th>
                <th className="px-4 py-3 font-semibold">Action</th>
                <th className="px-4 py-3 font-semibold">Target</th>
                <th className="px-4 py-3 font-semibold">Details</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {filtered.length === 0 && (
                <tr>
                  <td colSpan={5} className="px-4 py-8 text-center text-slate-400">No audit logs found.</td>
                </tr>
              )}
              {filtered.map((l) => (
                <tr key={l.id} className="hover:bg-slate-50/70">
                  <td className="px-4 py-3 whitespace-nowrap text-slate-500">{fmtTime(l.createdAt)}</td>
                  <td className="px-4 py-3 text-slate-700 font-medium">{l.adminEmail || l.adminUid}</td>
                  <td className="px-4 py-3 font-semibold text-slate-900">{l.action}</td>
                  <td className="px-4 py-3 text-slate-600">{l.targetType} / {String(l.targetId || '').slice(0, 12)}</td>
                  <td className="px-4 py-3 text-slate-500 max-w-xs truncate" title={l.note || ''}>{l.note || '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}

/* ==================== JACKPOT CAMPAIGNS & CLAIMS ==================== */
export function JackpotPanel({ api, state, notify }: PanelProps) {
  const cfg = state.jackpotConfig || {};
  const [busy, setBusy] = useState(false);
  const [enabled, setEnabled] = useState(cfg.enabled !== false);
  const [title, setTitle] = useState(cfg.title || 'JACKPOT');
  const [campaignId, setCampaignId] = useState(cfg.campaignId || 'qqkk-jackpot-default');
  const [logoUrl, setLogoUrl] = useState(cfg.logoUrl || '/assets/images/jackpot/jackpot_logo.svg');
  const [bannerUrl, setBannerUrl] = useState(cfg.bannerUrl || '');
  const [poolDisplay, setPoolDisplay] = useState(cfg.prizePoolDisplay || '');
  const [claimMode, setClaimMode] = useState<'disabled' | 'manual_review'>(
    cfg.claimMode === 'disabled' ? 'disabled' : 'manual_review',
  );
  const [rewardAmount, setRewardAmount] = useState(String(cfg.rewardAmount ?? 0));
  const [minDeposit, setMinDeposit] = useState(String(cfg.minDeposit ?? 0));
  const [minBet, setMinBet] = useState(String(cfg.minBet ?? 0));
  const [minVipLevel, setMinVipLevel] = useState(String(cfg.minVipLevel ?? 0));
  const [maxClaims, setMaxClaims] = useState(String(cfg.maxClaims ?? 0));
  const [description, setDescription] = useState(cfg.description || '');
  const [rulesText, setRulesText] = useState(cfg.rulesText || '');
  const [filter, setFilter] = useState<'all' | 'pending' | 'approved' | 'rejected'>('all');
  const [noteById, setNoteById] = useState<Record<string, string>>({});

  useEffect(() => {
    if (!state.jackpotConfig) return;
    const c = state.jackpotConfig;
    setEnabled(c.enabled !== false);
    setTitle(c.title || 'JACKPOT');
    setCampaignId(c.campaignId || 'qqkk-jackpot-default');
    setLogoUrl(c.logoUrl || '/assets/images/jackpot/jackpot_logo.svg');
    setBannerUrl(c.bannerUrl || '');
    setPoolDisplay(c.prizePoolDisplay || '');
    setClaimMode(c.claimMode === 'disabled' ? 'disabled' : 'manual_review');
    setRewardAmount(String(c.rewardAmount ?? 0));
    setMinDeposit(String(c.minDeposit ?? 0));
    setMinBet(String(c.minBet ?? 0));
    setMinVipLevel(String(c.minVipLevel ?? 0));
    setMaxClaims(String(c.maxClaims ?? 0));
    setDescription(c.description || '');
    setRulesText(c.rulesText || '');
  }, [state.jackpotConfig]);

  const claims = (state.adminJackpotClaims || []).filter((c) => filter === 'all' || c.status === filter);
  const pendingCount = (state.adminJackpotClaims || []).filter((c) => c.status === 'pending').length;

  const saveConfig = async () => {
    setBusy(true);
    try {
      await api.adminSaveJackpotConfig({
        enabled,
        title,
        campaignId,
        logoUrl,
        bannerUrl,
        description,
        rulesText,
        prizePoolDisplay: poolDisplay,
        rewardAmount: Number(rewardAmount) || 0,
        minDeposit: Number(minDeposit) || 0,
        minBet: Number(minBet) || 0,
        minVipLevel: Number(minVipLevel) || 0,
        maxClaims: Number(maxClaims) || 0,
        startsAtMs: Number(cfg.startsAtMs || 0),
        endsAtMs: Number(cfg.endsAtMs || 0),
        claimMode,
      });
      notify('ok', 'Jackpot campaign configuration saved.');
    } catch (e) {
      notify('err', api.formatError(e));
    } finally {
      setBusy(false);
    }
  };

  const reviewClaim = async (c: any, status: 'approved' | 'rejected') => {
    setBusy(true);
    try {
      await api.adminReviewJackpotClaim(c, status, noteById[c.id] || '');
      notify('ok', status === 'approved' ? 'Jackpot claim approved & wallet credited.' : 'Jackpot claim rejected.');
    } catch (e) {
      notify('err', api.formatError(e));
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-lg font-bold text-slate-900">Jackpot Management</h2>
          <p className="text-xs text-slate-500">Configure the preserved Jackpot banner, eligibility thresholds, rules, and review claims.</p>
        </div>
        <span className="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800">
          Live Provider Jackpot API: Not Connected
        </span>
      </div>

      <div className="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
        <OwnerGateBanner isOwner={state.isOwner} />
        <div className="grid gap-3 md:grid-cols-3">
          <div>
            <label className={labelCls}>Title</label>
            <input className={inputCls} value={title} onChange={(e) => setTitle(e.target.value)} disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Campaign ID</label>
            <input className={inputCls} value={campaignId} onChange={(e) => setCampaignId(e.target.value)} disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Claim Mode</label>
            <select className={inputCls} value={claimMode} onChange={(e) => setClaimMode(e.target.value === 'disabled' ? 'disabled' : 'manual_review')} disabled={!state.isOwner}>
              <option value="manual_review">Manual Admin Review</option>
              <option value="disabled">Disabled (Display Only)</option>
            </select>
          </div>
        </div>

        <div className="grid gap-3 md:grid-cols-4">
          <div>
            <label className={labelCls}>Prize Pool Display (blank = —)</label>
            <input className={inputCls} value={poolDisplay} onChange={(e) => setPoolDisplay(e.target.value)} placeholder="e.g. ৳ 100,000" disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Claimable Reward (BDT)</label>
            <input type="number" min="0" step="0.01" className={inputCls} value={rewardAmount} onChange={(e) => setRewardAmount(e.target.value)} disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Min Deposit (BDT)</label>
            <input type="number" min="0" step="0.01" className={inputCls} value={minDeposit} onChange={(e) => setMinDeposit(e.target.value)} disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Min Bet Total (BDT)</label>
            <input type="number" min="0" step="0.01" className={inputCls} value={minBet} onChange={(e) => setMinBet(e.target.value)} disabled={!state.isOwner} />
          </div>
        </div>

        <div className="grid gap-3 md:grid-cols-3">
          <div>
            <label className={labelCls}>Min VIP Level</label>
            <input type="number" min="0" max="20" className={inputCls} value={minVipLevel} onChange={(e) => setMinVipLevel(e.target.value)} disabled={!state.isOwner} />
          </div>
          <div>
            <label className={labelCls}>Max Total Claims (0 = unlimited)</label>
            <input type="number" min="0" className={inputCls} value={maxClaims} onChange={(e) => setMaxClaims(e.target.value)} disabled={!state.isOwner} />
          </div>
          <label className="flex items-center gap-2 pt-5 text-sm font-semibold text-slate-700 cursor-pointer">
            <input type="checkbox" checked={enabled} onChange={(e) => setEnabled(e.target.checked)} disabled={!state.isOwner} />
            Enable Jackpot on Home Screen
          </label>
        </div>

        <div className="grid gap-3 md:grid-cols-2">
          <div>
            <label className={labelCls}>Jackpot Logo URL</label>
            <div className="mb-2 rounded-lg bg-[#052e16] border border-amber-400/40 p-2 flex items-center justify-center">
              <img src={logoUrl || '/assets/images/jackpot/jackpot_logo.svg'} alt="Jackpot Logo" className="max-h-14 object-contain" />
            </div>
            <input className={inputCls} value={logoUrl} onChange={(e) => setLogoUrl(e.target.value)} disabled={!state.isOwner} />
            {state.isOwner && (
              <button type="button" onClick={() => setLogoUrl('/assets/images/jackpot/jackpot_logo.svg')} className="mt-1.5 text-[11px] font-semibold text-emerald-700 hover:underline cursor-pointer">
                Restore default JACKPOT logo
              </button>
            )}
          </div>
          <div>
            <label className={labelCls}>Optional Jackpot Banner URL</label>
            <input className={inputCls} value={bannerUrl} onChange={(e) => setBannerUrl(e.target.value)} placeholder="https://..." disabled={!state.isOwner} />
            <label className={`${labelCls} mt-3`}>Description</label>
            <textarea className={inputCls} rows={2} value={description} onChange={(e) => setDescription(e.target.value)} disabled={!state.isOwner} />
          </div>
        </div>

        <div>
          <label className={labelCls}>Rules (one per line)</label>
          <textarea className={inputCls} rows={3} value={rulesText} onChange={(e) => setRulesText(e.target.value)} disabled={!state.isOwner} />
        </div>

        {state.isOwner && (
          <button type="button" disabled={busy} onClick={saveConfig} className={btnPrimary}>
            Save Jackpot Configuration
          </button>
        )}
      </div>

      <div className="rounded-xl border border-slate-200 bg-white overflow-hidden">
        <div className="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 border-b border-slate-200">
          <h3 className="text-sm font-bold text-slate-900">Jackpot Claims Queue (Pending: {pendingCount})</h3>
          <div className="flex gap-1">
            {(['all', 'pending', 'approved', 'rejected'] as const).map((s) => (
              <button
                key={s}
                type="button"
                onClick={() => setFilter(s)}
                className={`rounded-md px-2.5 py-1 text-xs font-semibold cursor-pointer ${
                  filter === s ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                }`}
              >
                {s.charAt(0).toUpperCase() + s.slice(1)}
              </button>
            ))}
          </div>
        </div>
        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead className="bg-slate-50 border-b border-slate-200 text-slate-500">
              <tr>
                <th className="px-4 py-3 font-semibold">Member / Time</th>
                <th className="px-4 py-3 font-semibold">Campaign</th>
                <th className="px-4 py-3 font-semibold">Snapshot</th>
                <th className="px-4 py-3 font-semibold text-right">Amount</th>
                <th className="px-4 py-3 font-semibold">Status</th>
                <th className="px-4 py-3 font-semibold">Review</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {claims.length === 0 && (
                <tr><td colSpan={6} className="px-4 py-8 text-center text-slate-400">No Jackpot claims yet.</td></tr>
              )}
              {claims.map((c) => (
                <tr key={c.id} className="hover:bg-slate-50/70">
                  <td className="px-4 py-3">
                    <div className="font-semibold text-slate-900">{c.accountId || c.userId}</div>
                    <div className="text-[11px] text-slate-400">{fmtTime(c.createdAt)}</div>
                  </td>
                  <td className="px-4 py-3 text-slate-700">{c.campaignTitle || c.campaignId}</td>
                  <td className="px-4 py-3 text-slate-500">Dep ৳{fmtBdt(c.snapshotDeposit)} · Bet ৳{fmtBdt(c.snapshotBet)} · VIP{c.snapshotVip ?? 0}</td>
                  <td className="px-4 py-3 text-right font-bold text-slate-900">৳ {fmtBdt(c.amount)}</td>
                  <td className="px-4 py-3">
                    <span className={`inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-semibold ${statusColor(c.status)}`}>
                      <span className={`h-1.5 w-1.5 rounded-full ${statusDot(c.status)}`} />
                      {c.status}
                    </span>
                  </td>
                  <td className="px-4 py-3">
                    {c.status === 'pending' ? (
                      <div className="flex flex-wrap items-center gap-1.5">
                        <input
                          className="w-28 rounded border border-slate-200 px-2 py-1 text-[11px]"
                          placeholder="Note"
                          value={noteById[c.id] || ''}
                          onChange={(e) => setNoteById((prev) => ({ ...prev, [c.id]: e.target.value }))}
                        />
                        <button type="button" disabled={busy} onClick={() => reviewClaim(c, 'approved')} className="rounded bg-emerald-700 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-800 cursor-pointer">Approve</button>
                        <button type="button" disabled={busy} onClick={() => reviewClaim(c, 'rejected')} className="rounded bg-rose-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-rose-700 cursor-pointer">Reject</button>
                      </div>
                    ) : (
                      <span className="text-slate-500">{c.adminNote || 'Processed'}</span>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}

