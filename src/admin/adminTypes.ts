import type { FirebaseLiveState } from '../firebaseService';

export type AdminModule =
  | 'overview'
  | 'deposits'
  | 'withdrawals'
  | 'rewards'
  | 'users'
  | 'transactions'
  | 'cms'
  | 'platform'
  | 'vip'
  | 'referral'
  | 'jackpot'
  | 'games'
  | 'support'
  | 'logs';

export interface AdminApi {
  getState: () => FirebaseLiveState;
  subscribe: (fn: () => void) => () => void;
  formatError: (err: unknown) => string;
  signInWithGoogle: () => Promise<any>;
  signInWithEmail: (email: string, password: string) => Promise<any>;
  logout: () => Promise<void>;
  adminReviewDeposit: (dep: any, status: 'approved' | 'rejected', note?: string) => Promise<void>;
  adminDeleteDeposit: (id: string) => Promise<void>;
  adminReviewWithdrawal: (w: any, status: 'approved' | 'rejected', note?: string) => Promise<void>;
  adminDeleteWithdrawal: (id: string) => Promise<void>;
  adminReviewReward: (c: any, status: 'approved' | 'rejected', note?: string) => Promise<void>;
  adminDeleteReward: (id: string) => Promise<void>;
  adminReviewBonusClaim: (c: any, status: 'approved' | 'rejected', note?: string) => Promise<void>;
  adminDeleteBonusClaim: (id: string) => Promise<void>;
  adminSaveBonusPopupConfig: (data: {
    campaignId: string;
    bonusTitle: string;
    bonusSubtitle: string;
    endTimeMs: number;
    rewardAmount: number;
    maxClaims: number;
    initialDelayMs: number;
    dismissCooldownMs: number;
    maxDismissals: number;
    enabled: boolean;
  }) => Promise<void>;
  adminUpdateUserBalance: (userId: string, newBalance: number, reason?: string) => Promise<void>;
  adminSetUserHoldStatus: (
    userId: string,
    payload: {
      accountStatus: 'active' | 'hold' | 'suspended';
      walletHold: boolean;
      withdrawBlocked: boolean;
      note?: string;
    },
  ) => Promise<void>;
  adminSetUserVipLevel: (userId: string, newLevel: number, salaryAmount?: number, note?: string) => Promise<void>;
  adminAddPromo: (data: { title: string; cat: string; desc: string; bannerUrl?: string }) => Promise<void>;
  adminDeletePromo: (id: string) => Promise<void>;
  adminAddNotification: (data: { title: string; full: string }) => Promise<void>;
  adminDeleteNotification: (id: string) => Promise<void>;
  adminUpdateAppConfig: (data: { marqueeText: string; latestNewsTitle: string; latestNewsBody: string }) => Promise<void>;
  adminSeedStarterCms: () => Promise<void>;
  adminSavePlatformConfig: (data: Record<string, any>) => Promise<void>;
  adminSaveVipConfig: (data: {
    enabled: boolean;
    rulesText: string;
    unlockPeriodDays: number;
    levels: Array<{ level: number; name: string; minDeposit: number; minBet: number; salaryAmount: number }>;
  }) => Promise<void>;
  adminSaveReferralConfig: (data: {
    enabled: boolean;
    inviteRewardAmount: number;
    depositRebatePct: number;
    bettingRebatePct: number;
    minValidDeposit: number;
    updateIntervalMinutes: number;
    rulesText: string;
  }) => Promise<void>;
  adminSaveJackpotConfig: (data: {
    enabled: boolean;
    title: string;
    campaignId: string;
    logoUrl: string;
    bannerUrl: string;
    description: string;
    rulesText: string;
    prizePoolDisplay: string;
    rewardAmount: number;
    minDeposit: number;
    minBet: number;
    minVipLevel: number;
    maxClaims: number;
    startsAtMs: number;
    endsAtMs: number;
    claimMode: 'disabled' | 'manual_review';
  }) => Promise<void>;
  adminReviewJackpotClaim: (claim: any, status: 'approved' | 'rejected', note?: string) => Promise<void>;
  adminSaveDemoGamesConfig: (gamesMap: Record<string, Record<string, any>>) => Promise<void>;
  adminAdjustGameWallet: (userId: string, newBalance: number, reason?: string) => Promise<void>;
  adminRefundPendingGameBet: (betId: string, reason?: string) => Promise<void>;
  adminWipeDemoRecords: (opts: {
    wipeGameBets?: boolean;
    resetGameWallets?: boolean;
    wipeBettingRecords?: boolean;
    wipeTestWinners?: boolean;
  }) => Promise<Record<string, number>>;
  adminOpenSupportChat: (userId: string) => void;
  adminReplySupport: (userId: string, text: string) => Promise<void>;
  adminCreateReferralRecord: (payload: {
    referrerId: string;
    inviteeMask: string;
    status: 'registered' | 'valid' | 'deposited';
    rewardType: 'invitation' | 'achievement' | 'deposit_rebate' | 'betting_rebate';
    depositTotal: number;
    rewardEarned: number;
    creditBalance: boolean;
  }) => Promise<void>;
}

export function getAdminApi(): AdminApi {
  return (window as unknown as { QQKK_FIREBASE: AdminApi }).QQKK_FIREBASE;
}

export function fmtBdt(n: unknown): string {
  const num = Number(n ?? 0);
  if (!Number.isFinite(num)) return '0.00';
  return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

export function fmtTime(ts: any): string {
  if (!ts) return '—';
  try {
    const d = ts.toDate ? ts.toDate() : ts.toMillis ? new Date(ts.toMillis()) : new Date(ts);
    if (Number.isNaN(d.getTime())) return '—';
    return d.toLocaleString('en-GB', {
      year: 'numeric',
      month: 'short',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
    });
  } catch {
    return '—';
  }
}

export function statusColor(status: string): string {
  const s = String(status || '').toLowerCase();
  if (s === 'approved' || s === 'active' || s === 'valid' || s === 'deposited') return 'text-emerald-700';
  if (s === 'rejected' || s === 'suspended' || s === 'hold') return 'text-rose-700';
  return 'text-amber-700';
}

export function statusDot(status: string): string {
  const s = String(status || '').toLowerCase();
  if (s === 'approved' || s === 'active' || s === 'valid' || s === 'deposited') return 'bg-emerald-500';
  if (s === 'rejected' || s === 'suspended' || s === 'hold') return 'bg-rose-500';
  return 'bg-amber-500';
}
