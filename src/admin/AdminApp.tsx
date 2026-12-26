import { useEffect, useMemo, useState } from 'react';
import {
  LayoutDashboard,
  ArrowDownToLine,
  ArrowUpFromLine,
  Gift,
  Users,
  ReceiptText,
  Image as ImageIcon,
  Settings,
  Crown,
  Share2,
  Trophy,
  MessageSquare,
  ShieldCheck,
  LogOut,
  Menu,
  X,
  Check,
  Ban,
  Trash2,
  Search,
  Lock,
  Gamepad2,
} from 'lucide-react';
import type { FirebaseLiveState } from '../firebaseService';
import {
  type AdminModule,
  fmtBdt,
  fmtTime,
  getAdminApi,
  statusColor,
  statusDot,
} from './adminTypes';
import {
  AuditLogsPanel,
  CmsPanel,
  JackpotPanel,
  PlatformPanel,
  ReferralPanel,
  SupportPanel,
  VipPanel,
} from './AdminConfigPanels';
import { DemoGamesPanel } from './AdminDemoGamesPanel';

const NAV_ITEMS: Array<{ id: AdminModule; label: string; group: string; icon: any; ownerTag?: boolean }> = [
  { id: 'overview', label: 'Dashboard', group: 'Operations', icon: LayoutDashboard },
  { id: 'deposits', label: 'Deposits', group: 'Operations', icon: ArrowDownToLine },
  { id: 'withdrawals', label: 'Withdrawals', group: 'Operations', icon: ArrowUpFromLine },
  { id: 'rewards', label: 'Rewards & Claims', group: 'Operations', icon: Gift },
  { id: 'users', label: 'Users & Wallets', group: 'Operations', icon: Users },
  { id: 'transactions', label: 'Transactions', group: 'Operations', icon: ReceiptText },
  { id: 'cms', label: 'Banners & Notices', group: 'Content & Growth', icon: ImageIcon },
  { id: 'vip', label: 'VIP Program', group: 'Content & Growth', icon: Crown, ownerTag: true },
  { id: 'referral', label: 'Referral Program', group: 'Content & Growth', icon: Share2, ownerTag: true },
  { id: 'jackpot', label: 'Jackpot', group: 'Content & Growth', icon: Trophy, ownerTag: true },
  { id: 'games', label: 'Games Catalog', group: 'Content & Growth', icon: Gamepad2, ownerTag: true },
  { id: 'support', label: 'Support Chat', group: 'Content & Growth', icon: MessageSquare },
  { id: 'platform', label: 'Payments & Settings', group: 'System', icon: Settings, ownerTag: true },
  { id: 'logs', label: 'Activity Logs', group: 'System', icon: ShieldCheck },
];

const inputCls =
  'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15';

export default function AdminApp() {
  const api = getAdminApi();
  const [state, setState] = useState<FirebaseLiveState>(() => api.getState());
  const [mod, setMod] = useState<AdminModule>('overview');
  const [mobileOpen, setMobileOpen] = useState(false);
  const [toast, setToast] = useState<{ kind: 'ok' | 'err'; text: string } | null>(null);

  // Login form state
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [authBusy, setAuthBusy] = useState(false);
  const [authErr, setAuthErr] = useState('');

  // List filters
  const [statusFilter, setStatusFilter] = useState<'all' | 'pending' | 'approved' | 'rejected'>('all');
  const [searchQ, setSearchQ] = useState('');
  const [editingUser, setEditingUser] = useState<any | null>(null);
  const [editBal, setEditBal] = useState('');
  const [editGameBal, setEditGameBal] = useState('');
  const [editReason, setEditReason] = useState('');
  const [editStatus, setEditStatus] = useState<'active' | 'hold' | 'suspended'>('active');
  const [editWalletHold, setEditWalletHold] = useState(false);
  const [editWdBlock, setEditWdBlock] = useState(false);
  const [editVipLv, setEditVipLv] = useState('0');
  const [editVipSalary, setEditVipSalary] = useState('0');
  const [busyId, setBusyId] = useState<string | null>(null);

  useEffect(() => {
    const unsub = api.subscribe(() => {
      setState({ ...api.getState() });
    });
    return () => {
      unsub();
    };
  }, [api]);

  const notify = (kind: 'ok' | 'err', text: string) => {
    setToast({ kind, text });
    window.setTimeout(() => {
      setToast((prev) => (prev?.text === text ? null : prev));
    }, 4200);
  };

  const pendingCounts = useMemo(
    () => ({
      deposits: state.adminDeposits.filter((d) => d.status === 'pending').length,
      withdrawals: state.adminWithdrawals.filter((w) => w.status === 'pending').length,
      rewards:
        state.adminRewardClaims.filter((r) => r.status === 'pending').length +
        state.adminBonusClaims.filter((b) => b.status === 'pending').length,
      support: state.adminSupportChats.filter((c) => c.unreadForAdmin).length,
    }),
    [state.adminDeposits, state.adminWithdrawals, state.adminRewardClaims, state.adminBonusClaims, state.adminSupportChats],
  );

  // Loading state
  if (!state.authReady) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-[#f4f6f8] font-[Plus_Jakarta_Sans,sans-serif]">
        <div className="text-center">
          <div className="h-8 w-8 mx-auto rounded-full border-2 border-emerald-700 border-t-transparent animate-spin" />
          <p className="mt-3 text-sm font-medium text-slate-500">Verifying admin session…</p>
        </div>
      </div>
    );
  }

  // Dedicated Standalone Login Screen
  if (!state.user) {
    const handleEmailLogin = async (e: React.FormEvent) => {
      e.preventDefault();
      setAuthErr('');
      setAuthBusy(true);
      try {
        await api.signInWithEmail(email, password);
      } catch (err) {
        setAuthErr(api.formatError(err));
      } finally {
        setAuthBusy(false);
      }
    };
    const handleGoogle = async () => {
      setAuthErr('');
      setAuthBusy(true);
      try {
        await api.signInWithGoogle();
      } catch (err) {
        setAuthErr(api.formatError(err));
      } finally {
        setAuthBusy(false);
      }
    };

    return (
      <div className="min-h-screen bg-[#f4f6f8] flex items-center justify-center p-4 font-[Plus_Jakarta_Sans,sans-serif]">
        <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
          <div className="flex items-center gap-3 mb-6">
            <div className="h-10 w-10 rounded-xl bg-[#0b2318] flex items-center justify-center text-white font-extrabold text-sm tracking-tight">
              QK
            </div>
            <div>
              <h1 className="text-lg font-extrabold text-slate-900 leading-tight">
                QQKK Admin Console
              </h1>
              <p className="text-xs text-slate-500">
                Restricted Owner &amp; Staff Workspace
              </p>
            </div>
          </div>

          {authErr && (
            <div className="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs font-medium text-rose-700">
              {authErr}
            </div>
          )}

          <button
            type="button"
            disabled={authBusy}
            onClick={handleGoogle}
            className="w-full flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition cursor-pointer disabled:opacity-50"
          >
            <ShieldCheck className="h-4 w-4 text-emerald-700" />
            Sign in with Google Admin Account
          </button>

          <div className="my-5 flex items-center gap-3">
            <div className="h-px flex-1 bg-slate-200" />
            <span className="text-[11px] font-medium uppercase tracking-wider text-slate-400">Or Email</span>
            <div className="h-px flex-1 bg-slate-200" />
          </div>

          <form onSubmit={handleEmailLogin} className="space-y-3.5">
            <div>
              <label className="block text-xs font-semibold text-slate-600 mb-1">Admin Email</label>
              <input
                type="email"
                required
                className={inputCls}
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="admin@domain.com"
                autoComplete="username"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-slate-600 mb-1">Password</label>
              <input
                type="password"
                required
                className={inputCls}
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="Enter password"
                autoComplete="current-password"
              />
            </div>
            <button
              type="submit"
              disabled={authBusy}
              className="w-full rounded-lg bg-[#0b2318] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#113324] transition cursor-pointer disabled:opacity-50"
            >
              {authBusy ? 'Signing in…' : 'Sign In to Admin Panel'}
            </button>
          </form>

          <p className="mt-6 text-center text-[11px] text-slate-400">
            Regular member accounts cannot access this panel. All actions are audited.
          </p>
        </div>
      </div>
    );
  }

  // Strict 403 Access Denied for non-admin users
  if (!state.isAdmin) {
    return (
      <div className="min-h-screen bg-[#f4f6f8] flex items-center justify-center p-4 font-[Plus_Jakarta_Sans,sans-serif]">
        <div className="w-full max-w-md rounded-2xl border border-rose-200 bg-white p-8 text-center shadow-sm">
          <div className="mx-auto mb-4 h-12 w-12 rounded-full bg-rose-50 flex items-center justify-center text-rose-600">
            <Lock className="h-6 w-6" />
          </div>
          <h1 className="text-xl font-extrabold text-slate-900">403 — Access Denied</h1>
          <p className="mt-2 text-sm text-slate-600">
            Signed in as <span className="font-semibold text-slate-900">{state.user.email}</span>. This account does not have Owner or Staff Admin permissions.
          </p>
          <div className="mt-6 flex items-center justify-center gap-3">
            <a
              href="/"
              className="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
            >
              Back to Website
            </a>
            <button
              type="button"
              onClick={() => void api.logout()}
              className="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 cursor-pointer"
            >
              Sign Out
            </button>
          </div>
        </div>
      </div>
    );
  }

  const runAction = async (id: string, fn: () => Promise<void>, okMsg: string) => {
    setBusyId(id);
    try {
      await fn();
      notify('ok', okMsg);
    } catch (e) {
      notify('err', api.formatError(e));
    } finally {
      setBusyId(null);
    }
  };

  const openUserEdit = (u: any) => {
    setEditingUser(u);
    setEditBal(String(u.balance ?? 0));
    const gw = (state.adminGameWallets || []).find((w) => w.id === u.id || w.userId === u.id);
    setEditGameBal(String(gw ? gw.balance ?? 0 : 0));
    setEditReason('');
    setEditStatus(u.accountStatus === 'suspended' ? 'suspended' : u.accountStatus === 'hold' ? 'hold' : 'active');
    setEditWalletHold(Boolean(u.walletHold));
    setEditWdBlock(Boolean(u.withdrawBlocked));
    setEditVipLv(String(u.vipLevel ?? 0));
    setEditVipSalary('0');
  };

  const groups = ['Operations', 'Content & Growth', 'System'];

  const renderSidebar = () => (
    <div className="flex h-full flex-col bg-[#0b2318] text-slate-100">
      <div className="flex items-center justify-between px-5 py-5 border-b border-white/10">
        <div className="flex items-center gap-2.5">
          <div className="h-8 w-8 rounded-lg bg-emerald-500 text-[#052215] flex items-center justify-center font-extrabold text-xs">
            QK
          </div>
          <div>
            <div className="text-sm font-extrabold leading-tight">QQKK Admin</div>
            <div className="text-[11px] text-emerald-300/80">{state.isOwner ? 'Owner Access' : 'Staff Access'}</div>
          </div>
        </div>
        <button type="button" onClick={() => setMobileOpen(false)} className="lg:hidden text-white/70 hover:text-white cursor-pointer">
          <X className="h-5 w-5" />
        </button>
      </div>
      <nav className="flex-1 overflow-y-auto px-3 py-4 space-y-5">
        {groups.map((grp) => (
          <div key={grp}>
            <div className="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-emerald-300/50">{grp}</div>
            <div className="space-y-0.5">
              {NAV_ITEMS.filter((it) => it.group === grp).map((item) => {
                const Icon = item.icon;
                const active = mod === item.id;
                const badge =
                  item.id === 'deposits'
                    ? pendingCounts.deposits
                    : item.id === 'withdrawals'
                    ? pendingCounts.withdrawals
                    : item.id === 'rewards'
                    ? pendingCounts.rewards
                    : item.id === 'support'
                    ? pendingCounts.support
                    : 0;
                return (
                  <button
                    key={item.id}
                    type="button"
                    onClick={() => {
                      setMod(item.id);
                      setSearchQ('');
                      setStatusFilter('all');
                      setMobileOpen(false);
                    }}
                    className={`w-full flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm font-medium transition cursor-pointer ${
                      active ? 'bg-emerald-600/25 text-white' : 'text-emerald-100/75 hover:bg-white/5 hover:text-white'
                    }`}
                  >
                    <span className="flex items-center gap-2.5 truncate">
                      <Icon className="h-4 w-4 shrink-0" />
                      <span className="truncate">{item.label}</span>
                    </span>
                    {badge > 0 && (
                      <span className="rounded bg-amber-400 px-1.5 py-0.5 text-[10px] font-extrabold text-slate-900 tabular-nums">
                        {badge}
                      </span>
                    )}
                  </button>
                );
              })}
            </div>
          </div>
        ))}
      </nav>
      <div className="border-t border-white/10 p-4 space-y-2">
        <div className="truncate text-xs font-medium text-emerald-100/80">{state.user?.email}</div>
        <button
          type="button"
          onClick={() => void api.logout()}
          className="w-full flex items-center justify-center gap-2 rounded-lg border border-white/15 bg-white/5 px-3 py-2 text-xs font-semibold text-white hover:bg-white/10 cursor-pointer"
        >
          <LogOut className="h-3.5 w-3.5" />
          Sign Out
        </button>
      </div>
    </div>
  );

  const filterList = <T extends Record<string, any>>(items: T[], fields: string[]) =>
    items.filter((row) => {
      if (statusFilter !== 'all' && String(row.status || '').toLowerCase() !== statusFilter) return false;
      if (!searchQ.trim()) return true;
      const needle = searchQ.trim().toLowerCase();
      return fields.some((k) => String(row[k] || '').toLowerCase().includes(needle));
    });

  return (
    <div className="min-h-screen bg-[#f4f6f8] flex font-[Plus_Jakarta_Sans,sans-serif]">
      {/* Desktop Sidebar */}
      <aside className="hidden lg:block lg:w-64 lg:shrink-0 lg:sticky lg:top-0 lg:h-screen">
        {renderSidebar()}
      </aside>

      {/* Mobile Drawer */}
      {mobileOpen && (
        <div className="fixed inset-0 z-50 lg:hidden flex">
          <div className="fixed inset-0 bg-slate-900/50" onClick={() => setMobileOpen(false)} />
          <div className="relative z-10 w-64 max-w-[82vw] h-full">{renderSidebar()}</div>
        </div>
      )}

      {/* Main Content */}
      <div className="flex-1 min-w-0 flex flex-col">
        <header className="sticky top-0 z-30 h-14 bg-white border-b border-slate-200 px-4 lg:px-8 flex items-center justify-between gap-4">
          <div className="flex items-center gap-3 min-w-0">
            <button type="button" onClick={() => setMobileOpen(true)} className="lg:hidden rounded-lg p-1.5 text-slate-600 hover:bg-slate-100 cursor-pointer">
              <Menu className="h-5 w-5" />
            </button>
            <h1 className="text-sm lg:text-base font-bold text-slate-900 truncate">
              {NAV_ITEMS.find((n) => n.id === mod)?.label || 'Dashboard'}
            </h1>
          </div>
          <div className="flex items-center gap-3">
            <span className="hidden sm:inline text-xs font-medium text-slate-500">
              {state.isOwner ? 'Owner Admin' : 'Staff Admin'}
            </span>
          </div>
        </header>

        {toast && (
          <div
            className={`fixed bottom-5 right-5 z-50 rounded-xl border px-4 py-3 text-sm font-semibold shadow-lg ${
              toast.kind === 'ok'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                : 'border-rose-200 bg-rose-50 text-rose-800'
            }`}
          >
            {toast.text}
          </div>
        )}

        <main className="flex-1 p-4 lg:p-8 max-w-7xl w-full mx-auto">
          {/* OVERVIEW */}
          {mod === 'overview' && (
            <div className="space-y-6">
              <div>
                <h2 className="text-lg font-bold text-slate-900">Operations Overview</h2>
                <p className="text-xs text-slate-500">Live Firestore metrics synced from the QQKK database.</p>
              </div>
              <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {[
                  { label: 'Pending Deposits', value: pendingCounts.deposits, sub: `${state.adminDeposits.length} total`, target: 'deposits' as AdminModule },
                  { label: 'Pending Withdrawals', value: pendingCounts.withdrawals, sub: `${state.adminWithdrawals.length} total`, target: 'withdrawals' as AdminModule },
                  { label: 'Pending Rewards', value: pendingCounts.rewards, sub: 'Claims + Bonus Popups', target: 'rewards' as AdminModule },
                  { label: 'Registered Members', value: state.adminUsers.length, sub: `${pendingCounts.support} unread chats`, target: 'users' as AdminModule },
                ].map((kpi) => (
                  <button
                    key={kpi.label}
                    type="button"
                    onClick={() => setMod(kpi.target)}
                    className="text-left rounded-xl border border-slate-200 bg-white p-5 transition hover:border-emerald-300 cursor-pointer"
                  >
                    <div className="text-xs font-semibold text-slate-500">{kpi.label}</div>
                    <div className="mt-2 text-3xl font-extrabold text-slate-900 tabular-nums">{kpi.value}</div>
                    <div className="mt-1 text-xs text-slate-400">{kpi.sub}</div>
                  </button>
                ))}
              </div>

              <div className="grid gap-5 lg:grid-cols-2">
                <div className="rounded-xl border border-slate-200 bg-white p-5">
                  <div className="flex items-center justify-between mb-3">
                    <h3 className="text-sm font-bold text-slate-900">Latest Deposits</h3>
                    <button type="button" onClick={() => setMod('deposits')} className="text-xs font-semibold text-emerald-700 hover:underline cursor-pointer">
                      View all
                    </button>
                  </div>
                  <div className="divide-y divide-slate-100">
                    {state.adminDeposits.slice(0, 5).map((d) => (
                      <div key={d.id} className="py-2.5 flex items-center justify-between text-xs">
                        <div>
                          <div className="font-semibold text-slate-900">{d.accountId || d.userId?.slice(0, 8)} · {d.method}</div>
                          <div className="text-slate-400">TrxID: {d.trxId || '—'}</div>
                        </div>
                        <div className="text-right">
                          <div className="font-bold text-slate-900 tabular-nums">৳ {fmtBdt(d.amount)}</div>
                          <div className={`font-semibold ${statusColor(d.status)}`}>{d.status}</div>
                        </div>
                      </div>
                    ))}
                    {state.adminDeposits.length === 0 && <p className="py-6 text-center text-xs text-slate-400">No deposits recorded yet.</p>}
                  </div>
                </div>

                <div className="rounded-xl border border-slate-200 bg-white p-5">
                  <div className="flex items-center justify-between mb-3">
                    <h3 className="text-sm font-bold text-slate-900">Recent Admin Activity</h3>
                    <button type="button" onClick={() => setMod('logs')} className="text-xs font-semibold text-emerald-700 hover:underline cursor-pointer">
                      View all
                    </button>
                  </div>
                  <div className="divide-y divide-slate-100">
                    {state.adminAuditLogs.slice(0, 5).map((l) => (
                      <div key={l.id} className="py-2.5 flex items-center justify-between gap-2 text-xs">
                        <div className="min-w-0">
                          <div className="font-semibold text-slate-900 truncate">{l.action}</div>
                          <div className="text-slate-400 truncate">{l.adminEmail}</div>
                        </div>
                        <div className="shrink-0 text-slate-400">{fmtTime(l.createdAt)}</div>
                      </div>
                    ))}
                    {state.adminAuditLogs.length === 0 && <p className="py-6 text-center text-xs text-slate-400">No activity logs yet.</p>}
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* DEPOSITS & WITHDRAWALS SHARED TOOLBAR */}
          {(mod === 'deposits' || mod === 'withdrawals') && (
            <div className="space-y-4">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <h2 className="text-lg font-bold text-slate-900">{mod === 'deposits' ? 'Deposit Queue' : 'Withdrawal Queue'}</h2>
                  <p className="text-xs text-slate-500">Approve or reject requests atomically. Balances update inside Firestore transactions.</p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                  <div className="relative">
                    <Search className="h-4 w-4 text-slate-400 absolute left-3 top-2.5" />
                    <input className={`${inputCls} pl-9 w-52`} value={searchQ} onChange={(e) => setSearchQ(e.target.value)} placeholder="Search account / TrxID" />
                  </div>
                  <select className={`${inputCls} w-36`} value={statusFilter} onChange={(e) => setStatusFilter(e.target.value as any)}>
                    <option value="all">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                  </select>
                </div>
              </div>

              <div className="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div className="overflow-x-auto">
                  <table className="w-full text-left text-xs">
                    <thead className="bg-slate-50 border-b border-slate-200 text-slate-500">
                      <tr>
                        <th className="px-4 py-3 font-semibold">Member</th>
                        <th className="px-4 py-3 font-semibold">Method</th>
                        <th className="px-4 py-3 font-semibold">{mod === 'deposits' ? 'TrxID' : 'Wallet Number'}</th>
                        <th className="px-4 py-3 font-semibold text-right">Amount</th>
                        <th className="px-4 py-3 font-semibold">Status</th>
                        <th className="px-4 py-3 font-semibold">Requested</th>
                        <th className="px-4 py-3 font-semibold text-right">Actions</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                      {filterList(
                        mod === 'deposits' ? state.adminDeposits : state.adminWithdrawals,
                        ['accountId', 'method', 'trxId', 'walletNumber', 'userId'],
                      ).map((row) => (
                        <tr key={row.id} className="hover:bg-slate-50/70">
                          <td className="px-4 py-3 font-semibold text-slate-900">{row.accountId || row.userId?.slice(0, 10)}</td>
                          <td className="px-4 py-3 text-slate-600">{row.method}</td>
                          <td className="px-4 py-3 font-mono text-slate-700">{mod === 'deposits' ? row.trxId || '—' : row.walletNumber || '—'}</td>
                          <td className="px-4 py-3 text-right font-bold tabular-nums text-slate-900">৳ {fmtBdt(row.amount)}</td>
                          <td className="px-4 py-3">
                            <span className={`inline-flex items-center gap-1.5 font-semibold ${statusColor(row.status)}`}>
                              <span className={`h-1.5 w-1.5 rounded-full ${statusDot(row.status)}`} />
                              {row.status}
                            </span>
                          </td>
                          <td className="px-4 py-3 text-slate-500 whitespace-nowrap">{fmtTime(row.createdAt)}</td>
                          <td className="px-4 py-3 text-right whitespace-nowrap">
                            <div className="inline-flex items-center gap-1.5">
                              {row.status === 'pending' && (
                                <>
                                  <button
                                    type="button"
                                    disabled={busyId === row.id}
                                    onClick={() =>
                                      runAction(
                                        row.id,
                                        () =>
                                          mod === 'deposits'
                                            ? api.adminReviewDeposit(row, 'approved')
                                            : api.adminReviewWithdrawal(row, 'approved'),
                                        `${mod === 'deposits' ? 'Deposit' : 'Withdrawal'} approved.`,
                                      )
                                    }
                                    className="inline-flex items-center gap-1 rounded bg-emerald-700 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-800 cursor-pointer disabled:opacity-50"
                                  >
                                    <Check className="h-3 w-3" /> Approve
                                  </button>
                                  <button
                                    type="button"
                                    disabled={busyId === row.id}
                                    onClick={() =>
                                      runAction(
                                        row.id,
                                        () =>
                                          mod === 'deposits'
                                            ? api.adminReviewDeposit(row, 'rejected')
                                            : api.adminReviewWithdrawal(row, 'rejected'),
                                        `${mod === 'deposits' ? 'Deposit' : 'Withdrawal'} rejected.`,
                                      )
                                    }
                                    className="inline-flex items-center gap-1 rounded border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer disabled:opacity-50"
                                  >
                                    <Ban className="h-3 w-3" /> Reject
                                  </button>
                                </>
                              )}
                              {state.isOwner && (
                                <button
                                  type="button"
                                  disabled={busyId === row.id}
                                  onClick={() =>
                                    runAction(
                                      row.id,
                                      () => (mod === 'deposits' ? api.adminDeleteDeposit(row.id) : api.adminDeleteWithdrawal(row.id)),
                                      'Record deleted.',
                                    )
                                  }
                                  className="rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600 cursor-pointer"
                                  title="Owner delete"
                                >
                                  <Trash2 className="h-3.5 w-3.5" />
                                </button>
                              )}
                            </div>
                          </td>
                        </tr>
                      ))}
                      {(mod === 'deposits' ? state.adminDeposits : state.adminWithdrawals).length === 0 && (
                        <tr>
                          <td colSpan={7} className="px-4 py-8 text-center text-slate-400">No records found.</td>
                        </tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {/* REWARDS & BONUS CLAIMS */}
          {mod === 'rewards' && (
            <div className="space-y-6">
              <div>
                <h2 className="text-lg font-bold text-slate-900">Rewards &amp; Bonus Popup Claims</h2>
                <p className="text-xs text-slate-500">Review daily bonuses, vouchers, VIP upgrades, and popup red packet claims.</p>
              </div>
              {[
                { title: 'Reward Claims', rows: state.adminRewardClaims, isPopup: false },
                { title: 'Bonus Popup Claims', rows: state.adminBonusClaims, isPopup: true },
              ].map((sec) => (
                <div key={sec.title} className="rounded-xl border border-slate-200 bg-white overflow-hidden">
                  <div className="border-b border-slate-100 px-4 py-3 text-sm font-bold text-slate-900">
                    {sec.title} ({sec.rows.length})
                  </div>
                  <div className="overflow-x-auto">
                    <table className="w-full text-left text-xs">
                      <thead className="bg-slate-50 border-b border-slate-200 text-slate-500">
                        <tr>
                          <th className="px-4 py-2.5 font-semibold">Member</th>
                          <th className="px-4 py-2.5 font-semibold">Reward</th>
                          <th className="px-4 py-2.5 font-semibold text-right">Amount</th>
                          <th className="px-4 py-2.5 font-semibold">Status</th>
                          <th className="px-4 py-2.5 font-semibold text-right">Actions</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-100">
                        {sec.rows.length === 0 && (
                          <tr>
                            <td colSpan={5} className="px-4 py-6 text-center text-slate-400">No claims yet.</td>
                          </tr>
                        )}
                        {sec.rows.map((c) => (
                          <tr key={c.id} className="hover:bg-slate-50/70">
                            <td className="px-4 py-2.5 font-semibold text-slate-900">{c.accountId || c.userId?.slice(0, 10)}</td>
                            <td className="px-4 py-2.5 text-slate-600">{c.label || c.claimType || c.campaignId}</td>
                            <td className="px-4 py-2.5 text-right font-bold tabular-nums text-slate-900">৳ {fmtBdt(c.amount)}</td>
                            <td className="px-4 py-2.5">
                              <span className={`inline-flex items-center gap-1.5 font-semibold ${statusColor(c.status)}`}>
                                <span className={`h-1.5 w-1.5 rounded-full ${statusDot(c.status)}`} />
                                {c.status}
                              </span>
                            </td>
                            <td className="px-4 py-2.5 text-right whitespace-nowrap">
                              <div className="inline-flex items-center gap-1.5">
                                {c.status === 'pending' && (
                                  <>
                                    <button
                                      type="button"
                                      disabled={busyId === c.id}
                                      onClick={() =>
                                        runAction(
                                          c.id,
                                          () => (sec.isPopup ? api.adminReviewBonusClaim(c, 'approved') : api.adminReviewReward(c, 'approved')),
                                          'Claim approved.',
                                        )
                                      }
                                      className="rounded bg-emerald-700 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-800 cursor-pointer"
                                    >
                                      Approve
                                    </button>
                                    <button
                                      type="button"
                                      disabled={busyId === c.id}
                                      onClick={() =>
                                        runAction(
                                          c.id,
                                          () => (sec.isPopup ? api.adminReviewBonusClaim(c, 'rejected') : api.adminReviewReward(c, 'rejected')),
                                          'Claim rejected.',
                                        )
                                      }
                                      className="rounded border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer"
                                    >
                                      Reject
                                    </button>
                                  </>
                                )}
                                {state.isOwner && (
                                  <button
                                    type="button"
                                    disabled={busyId === c.id}
                                    onClick={() =>
                                      runAction(
                                        c.id,
                                        () => (sec.isPopup ? api.adminDeleteBonusClaim(c.id) : api.adminDeleteReward(c.id)),
                                        'Claim deleted.',
                                      )
                                    }
                                    className="rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600 cursor-pointer"
                                  >
                                    <Trash2 className="h-3.5 w-3.5" />
                                  </button>
                                )}
                              </div>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </div>
              ))}
            </div>
          )}

          {/* USERS & WALLETS */}
          {mod === 'users' && (
            <div className="space-y-4">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <h2 className="text-lg font-bold text-slate-900">Members &amp; Wallet Controls</h2>
                  <p className="text-xs text-slate-500">Adjust balances, manage holds, and update VIP levels with full audit logging.</p>
                </div>
                <div className="relative w-full sm:w-64">
                  <Search className="h-4 w-4 text-slate-400 absolute left-3 top-2.5" />
                  <input className={`${inputCls} pl-9`} value={searchQ} onChange={(e) => setSearchQ(e.target.value)} placeholder="Search account or name..." />
                </div>
              </div>
              <div className="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div className="overflow-x-auto">
                  <table className="w-full text-left text-xs">
                    <thead className="bg-slate-50 border-b border-slate-200 text-slate-500">
                      <tr>
                        <th className="px-4 py-3 font-semibold">Account</th>
                        <th className="px-4 py-3 font-semibold">Name</th>
                        <th className="px-4 py-3 font-semibold text-right">Available (BDT)</th>
                        <th className="px-4 py-3 font-semibold text-right">Game PTS</th>
                        <th className="px-4 py-3 font-semibold">VIP</th>
                        <th className="px-4 py-3 font-semibold">Status</th>
                        <th className="px-4 py-3 font-semibold text-right">Manage</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                      {filterList(state.adminUsers, ['accountId', 'displayName', 'id']).map((u) => {
                        const gw = (state.adminGameWallets || []).find((w) => w.id === u.id || w.userId === u.id);
                        return (
                        <tr key={u.id} className="hover:bg-slate-50/70">
                          <td className="px-4 py-3 font-mono font-semibold text-slate-900">{u.accountId || u.id.slice(0, 10)}</td>
                          <td className="px-4 py-3 text-slate-700">{u.displayName || 'Member'}</td>
                          <td className="px-4 py-3 text-right font-bold tabular-nums text-slate-900">৳ {fmtBdt(u.balance)}</td>
                          <td className="px-4 py-3 text-right tabular-nums font-semibold text-amber-700">{gw ? fmtBdt(gw.balance) : '—'}</td>
                          <td className="px-4 py-3 font-semibold text-emerald-700">VIP{u.vipLevel ?? 0}</td>
                          <td className="px-4 py-3">
                            <span className={`inline-flex items-center gap-1.5 font-semibold ${statusColor(u.accountStatus || 'active')}`}>
                              <span className={`h-1.5 w-1.5 rounded-full ${statusDot(u.accountStatus || 'active')}`} />
                              {u.accountStatus || 'active'}
                            </span>
                          </td>
                          <td className="px-4 py-3 text-right">
                            <button
                              type="button"
                              onClick={() => openUserEdit(u)}
                              className="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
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
            </div>
          )}

          {/* TRANSACTIONS */}
          {mod === 'transactions' && (
            <div className="space-y-4">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <h2 className="text-lg font-bold text-slate-900">Transaction Ledger</h2>
                  <p className="text-xs text-slate-500">Verified deposits, withdrawals, rewards, and VIP payouts.</p>
                </div>
                <div className="relative w-full sm:w-64">
                  <Search className="h-4 w-4 text-slate-400 absolute left-3 top-2.5" />
                  <input className={`${inputCls} pl-9`} value={searchQ} onChange={(e) => setSearchQ(e.target.value)} placeholder="Search ref or title..." />
                </div>
              </div>
              <div className="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div className="overflow-x-auto">
                  <table className="w-full text-left text-xs">
                    <thead className="bg-slate-50 border-b border-slate-200 text-slate-500">
                      <tr>
                        <th className="px-4 py-3 font-semibold">Ref</th>
                        <th className="px-4 py-3 font-semibold">Description</th>
                        <th className="px-4 py-3 font-semibold">Type</th>
                        <th className="px-4 py-3 font-semibold text-right">Amount</th>
                        <th className="px-4 py-3 font-semibold">Status</th>
                        <th className="px-4 py-3 font-semibold">Date</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                      {filterList(state.adminTransactions, ['ref', 'title', 'type', 'userId']).map((t) => (
                        <tr key={t.id} className="hover:bg-slate-50/70">
                          <td className="px-4 py-3 font-mono font-semibold text-slate-800">{t.ref || t.id.slice(0, 8)}</td>
                          <td className="px-4 py-3 text-slate-700">{t.title}</td>
                          <td className="px-4 py-3 text-slate-500">{t.type}</td>
                          <td className={`px-4 py-3 text-right font-bold tabular-nums ${Number(t.amount) < 0 ? 'text-rose-600' : 'text-emerald-700'}`}>
                            ৳ {fmtBdt(t.amount)}
                          </td>
                          <td className="px-4 py-3">
                            <span className={`font-semibold ${statusColor(t.status)}`}>{t.status}</span>
                          </td>
                          <td className="px-4 py-3 text-slate-500 whitespace-nowrap">{t.date || fmtTime(t.createdAt)}</td>
                        </tr>
                      ))}
                      {state.adminTransactions.length === 0 && (
                        <tr>
                          <td colSpan={6} className="px-4 py-8 text-center text-slate-400">No transactions yet.</td>
                        </tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {mod === 'cms' && <CmsPanel api={api} state={state} notify={notify} />}
          {mod === 'platform' && <PlatformPanel api={api} state={state} notify={notify} />}
          {mod === 'vip' && <VipPanel api={api} state={state} notify={notify} />}
          {mod === 'referral' && <ReferralPanel api={api} state={state} notify={notify} />}
          {mod === 'jackpot' && <JackpotPanel api={api} state={state} notify={notify} />}
          {mod === 'games' && <DemoGamesPanel api={api} state={state} notify={notify} />}
          {mod === 'support' && <SupportPanel api={api} state={state} notify={notify} />}
          {mod === 'logs' && <AuditLogsPanel api={api} state={state} notify={notify} />}
        </main>
      </div>

      {/* Member Edit Modal */}
      {editingUser && (
        <div className="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-3 sm:p-4">
          <div className="w-full max-w-lg max-h-[92vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 p-5 sm:p-6 shadow-xl space-y-4">
            <div className="flex items-center justify-between">
              <div>
                <h3 className="text-base font-bold text-slate-900">Manage Member</h3>
                <p className="text-xs text-slate-500">{editingUser.accountId || editingUser.id} · {editingUser.displayName}</p>
              </div>
              <button type="button" onClick={() => setEditingUser(null)} className="text-slate-400 hover:text-slate-600 cursor-pointer">
                <X className="h-5 w-5" />
              </button>
            </div>

            <div className="grid gap-3 sm:grid-cols-2">
              <div>
                <label className="block text-xs font-semibold text-slate-600 mb-1">Set Real Balance (BDT)</label>
                <input className={inputCls} type="number" step="0.01" value={editBal} onChange={(e) => setEditBal(e.target.value)} />
                <div className="mt-1.5 flex flex-wrap gap-1">
                  {[100, 500, 1000, -100, -500].map((d) => (
                    <button
                      key={d}
                      type="button"
                      onClick={() => setEditBal(String(Math.max(0, (Number(editBal) || 0) + d)))}
                      className={`rounded px-2 py-0.5 text-[10px] font-bold cursor-pointer ${
                        d > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'
                      }`}
                    >
                      {d > 0 ? `+${d}` : d}
                    </button>
                  ))}
                </div>
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-600 mb-1">Adjustment Reason</label>
                <input className={inputCls} value={editReason} onChange={(e) => setEditReason(e.target.value)} placeholder="Audit note" />
              </div>
              <div className="sm:col-span-2 flex flex-wrap items-center gap-2">
                <button
                  type="button"
                  onClick={() =>
                    runAction(editingUser.id, async () => {
                      await api.adminUpdateUserBalance(editingUser.id, Number(editBal), editReason);
                      setEditingUser(null);
                    }, 'Balance updated.')
                  }
                  className="rounded-lg bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800 cursor-pointer"
                >
                  Update BDT Balance
                </button>
              </div>
            </div>

            <div className="border-t border-slate-100 pt-4 grid gap-3 sm:grid-cols-2">
              <div>
                <label className="block text-xs font-semibold text-slate-600 mb-1">Cloud Game Wallet (PTS)</label>
                <input className={inputCls} type="number" step="1" min="0" value={editGameBal} onChange={(e) => setEditGameBal(e.target.value)} />
                <div className="mt-1.5 flex flex-wrap gap-1">
                  {[100, 500, 1000, -100].map((d) => (
                    <button
                      key={d}
                      type="button"
                      onClick={() => setEditGameBal(String(Math.max(0, (Number(editGameBal) || 0) + d)))}
                      className={`rounded px-2 py-0.5 text-[10px] font-bold cursor-pointer ${
                        d > 0 ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-rose-50 text-rose-700 border border-rose-200'
                      }`}
                    >
                      {d > 0 ? `+${d}` : d}
                    </button>
                  ))}
                </div>
              </div>
              <div className="flex items-end gap-2">
                <button
                  type="button"
                  onClick={() =>
                    runAction(editingUser.id, async () => {
                      await api.adminAdjustGameWallet(editingUser.id, Number(editGameBal), editReason || 'Admin PTS adjust');
                    }, 'Game Wallet PTS updated.')
                  }
                  className="rounded-lg bg-amber-600 px-3 py-2 text-xs font-semibold text-white hover:bg-amber-700 cursor-pointer"
                >
                  Save PTS
                </button>
                <button
                  type="button"
                  onClick={() =>
                    runAction(editingUser.id, async () => {
                      setEditGameBal('0');
                      await api.adminAdjustGameWallet(editingUser.id, 0, 'Zeroed out to 0 PTS');
                    }, 'Game Wallet zeroed to 0 PTS.')
                  }
                  className="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                >
                  Zero (0)
                </button>
              </div>
            </div>

            <div className="border-t border-slate-100 pt-4 space-y-3">
              <div className="grid gap-3 sm:grid-cols-3">
                <div>
                  <label className="block text-xs font-semibold text-slate-600 mb-1">Account Status</label>
                  <select className={inputCls} value={editStatus} onChange={(e) => setEditStatus(e.target.value as any)}>
                    <option value="active">Active</option>
                    <option value="hold">Hold</option>
                    <option value="suspended">Suspended</option>
                  </select>
                </div>
                <label className="flex items-center gap-2 text-xs font-semibold text-slate-700 sm:pt-6 cursor-pointer">
                  <input type="checkbox" checked={editWalletHold} onChange={(e) => setEditWalletHold(e.target.checked)} className="h-4 w-4 accent-emerald-700" />
                  Wallet Hold
                </label>
                <label className="flex items-center gap-2 text-xs font-semibold text-slate-700 sm:pt-6 cursor-pointer">
                  <input type="checkbox" checked={editWdBlock} onChange={(e) => setEditWdBlock(e.target.checked)} className="h-4 w-4 accent-emerald-700" />
                  Block Withdraw
                </label>
              </div>
              <button
                type="button"
                onClick={() =>
                  runAction(editingUser.id, async () => {
                    await api.adminSetUserHoldStatus(editingUser.id, {
                      accountStatus: editStatus,
                      walletHold: editWalletHold,
                      withdrawBlocked: editWdBlock,
                      note: editReason,
                    });
                    setEditingUser(null);
                  }, 'Account status updated.')
                }
                className="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 cursor-pointer"
              >
                Save Hold Status
              </button>
            </div>

            <div className="border-t border-slate-100 pt-4 grid gap-3 sm:grid-cols-2">
              <div>
                <label className="block text-xs font-semibold text-slate-600 mb-1">VIP Level</label>
                <input className={inputCls} type="number" min="0" max="20" value={editVipLv} onChange={(e) => setEditVipLv(e.target.value)} />
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-600 mb-1">Optional Salary Payout (BDT)</label>
                <input className={inputCls} type="number" min="0" value={editVipSalary} onChange={(e) => setEditVipSalary(e.target.value)} />
              </div>
              <div className="sm:col-span-2">
                <button
                  type="button"
                  onClick={() =>
                    runAction(editingUser.id, async () => {
                      await api.adminSetUserVipLevel(editingUser.id, Number(editVipLv), Number(editVipSalary) || 0, editReason);
                      setEditingUser(null);
                    }, 'VIP level updated.')
                  }
                  className="rounded-lg bg-[#0b2318] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#113324] cursor-pointer"
                >
                  Save VIP Level
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
