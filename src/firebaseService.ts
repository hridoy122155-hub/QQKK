import {
  onAuthStateChanged,
  signInWithPopup,
  signInWithEmailAndPassword,
  createUserWithEmailAndPassword,
  updatePassword,
  signOut,
  type User,
} from 'firebase/auth';
import {
  collection,
  doc,
  getDoc,
  getDocs,
  setDoc,
  addDoc,
  updateDoc,
  deleteDoc,
  onSnapshot,
  query,
  where,
  limit,
  serverTimestamp,
  writeBatch,
  runTransaction,
  increment,
  arrayUnion,
  type Unsubscribe,
} from 'firebase/firestore';
import {
  auth,
  db,
  googleProvider,
  BOOTSTRAPPED_ADMIN_EMAIL,
  OperationType,
  handleFirestoreError,
  formatUserFriendlyError,
  testConnection,
} from './firebase';

type ListenerFn = () => void;

export interface FirebaseLiveState {
  authReady: boolean;
  connected: boolean;
  connectionError: string | null;
  user: User | null;
  isAdmin: boolean;
  isOwner: boolean;
  profile: Record<string, any> | null;
  privateInfo: Record<string, any> | null;
  myDeposits: any[];
  myWithdrawals: any[];
  myRewardClaims: any[];
  myTransactions: any[];
  promotions: any[];
  notifications: any[];
  vouchers: any[];
  appConfig: Record<string, any> | null;
  platformConfig: Record<string, any> | null;
  vipConfig: Record<string, any> | null;
  referralConfig: Record<string, any> | null;
  jackpotConfig: Record<string, any> | null;
  demoGamesConfig: Record<string, any> | null;
  bonusPopupConfig: Record<string, any> | null;
  bonusCounter: Record<string, any> | null;
  bonusWinners: any[];
  jackpotWinners: any[];
  myPopupStatuses: Record<string, any>;
  myBonusClaims: any[];
  myJackpotClaims: any[];
  myDailyBonusClaims: any[];
  mySupportMessages: any[];
  myBettingRecords: any[];
  gameWallet: Record<string, any> | null;
  myGameBets: any[];
  myVipHistory: any[];
  myReferrals: any[];
  // Admin live data
  adminDeposits: any[];
  adminWithdrawals: any[];
  adminRewardClaims: any[];
  adminBonusClaims: any[];
  adminJackpotClaims: any[];
  adminDailyBonusClaims: any[];
  adminDailyBonusLogs: any[];
  adminUsers: any[];
  adminTransactions: any[];
  adminSupportChats: any[];
  adminActiveChatUserId: string | null;
  adminActiveChatMessages: any[];
  adminBettingRecords: any[];
  adminGameWallets: any[];
  adminGameBets: any[];
  adminReferrals: any[];
  adminAuditLogs: any[];
  mySupportThread: Record<string, any> | null;
  lastError: string | null;
}

const liveState: FirebaseLiveState = {
  authReady: false,
  connected: true,
  connectionError: null,
  user: null,
  isAdmin: false,
  isOwner: false,
  profile: null,
  privateInfo: null,
  myDeposits: [],
  myWithdrawals: [],
  myRewardClaims: [],
  myTransactions: [],
  promotions: [],
  notifications: [],
  vouchers: [],
  appConfig: null,
  platformConfig: null,
  vipConfig: null,
  referralConfig: null,
  jackpotConfig: null,
  demoGamesConfig: null,
  bonusPopupConfig: null,
  bonusCounter: null,
  bonusWinners: [],
  jackpotWinners: [],
  myPopupStatuses: {},
  myBonusClaims: [],
  myJackpotClaims: [],
  myDailyBonusClaims: [],
  mySupportMessages: [],
  mySupportThread: null,
  myBettingRecords: [],
  gameWallet: null,
  myGameBets: [],
  myVipHistory: [],
  myReferrals: [],
  adminDeposits: [],
  adminWithdrawals: [],
  adminRewardClaims: [],
  adminBonusClaims: [],
  adminJackpotClaims: [],
  adminDailyBonusClaims: [],
  adminDailyBonusLogs: [],
  adminUsers: [],
  adminTransactions: [],
  adminSupportChats: [],
  adminActiveChatUserId: null,
  adminActiveChatMessages: [],
  adminBettingRecords: [],
  adminGameWallets: [],
  adminGameBets: [],
  adminReferrals: [],
  adminAuditLogs: [],
  lastError: null,
};

let userUnsubs: Unsubscribe[] = [];
let adminUnsubs: Unsubscribe[] = [];
let adminActiveChatUnsub: Unsubscribe | null = null;
let bonusCounterUnsub: Unsubscribe | null = null;
let bonusCounterCampaignId: string | null = null;
let publicUnsubsStarted = false;
const subscribers = new Set<ListenerFn>();

function emit() {
  subscribers.forEach((fn) => {
    try {
      fn();
    } catch (e) {
      console.error(e);
    }
  });
}

function clearUnsubs(list: Unsubscribe[]) {
  while (list.length) {
    const u = list.pop();
    try {
      u && u();
    } catch {
      // ignore
    }
  }
}

function todayStr(): string {
  const d = new Date();
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

function utcDateKey(): string {
  return new Date().toISOString().slice(0, 10).replace(/-/g, '');
}

function makeAccountId(uid: string): string {
  const clean = uid.replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
  return 'QQ' + clean.slice(0, 8);
}

function makeInviteCode(uid: string): string {
  return uid.replace(/[^a-zA-Z0-9]/g, '').toLowerCase().slice(0, 8);
}

function mapDocs(snap: any): any[] {
  const rows: any[] = [];
  snap.forEach((d: any) => rows.push({ id: d.id, ...d.data() }));
  rows.sort((a, b) => {
    const ta = a.createdAt?.toMillis ? a.createdAt.toMillis() : 0;
    const tb = b.createdAt?.toMillis ? b.createdAt.toMillis() : 0;
    return tb - ta;
  });
  return rows;
}

function recordError(err: unknown) {
  liveState.lastError = formatUserFriendlyError(err);
  emit();
}

function bytesToHex(bytes: Uint8Array): string {
  return Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
}

async function hashFundPassword(password: string, existingSalt?: string): Promise<{ hash: string; salt: string }> {
  const salt = existingSalt || bytesToHex(crypto.getRandomValues(new Uint8Array(16)));
  const data = new TextEncoder().encode(`${salt}:${password}:qqkk-fund-v1`);
  const digest = await crypto.subtle.digest('SHA-256', data);
  return { hash: bytesToHex(new Uint8Array(digest)), salt };
}

function roundMoney(n: number): number {
  return Math.round((Number(n) || 0) * 100) / 100;
}

function buildTrxLockKey(trxId: string): string {
  const clean = String(trxId || '').trim().toUpperCase().replace(/[^A-Z0-9_-]/g, '');
  return clean ? `TRX_${clean.slice(0, 80)}` : '';
}

function sanitizeDocIdPart(raw: string, maxLen = 40): string {
  return String(raw || '').replace(/[^a-zA-Z0-9_-]/g, '_').replace(/_+/g, '_').replace(/^_|_$/g, '').slice(0, maxLen) || 'item';
}

function isSafeHttpUrl(url: string): boolean {
  const v = String(url || '').trim();
  if (!v) return true;
  return /^https?:\/\/[^\s]+$/i.test(v);
}

function writeAuditLog(
  writer: { set: (ref: any, data: any) => any },
  action: string,
  targetType: string,
  targetId: string,
  note = '',
) {
  const u = auth.currentUser;
  if (!u) return;
  const ref = doc(collection(db, 'adminAuditLogs'));
  writer.set(ref, {
    adminUid: u.uid,
    adminEmail: String(u.email || '').slice(0, 120),
    action: String(action).slice(0, 80),
    targetType: String(targetType).slice(0, 40),
    targetId: String(targetId || '').slice(0, 128),
    note: String(note || '').slice(0, 300),
    createdAt: serverTimestamp(),
  });
}

async function logAdminAction(action: string, targetType: string, targetId: string, note = '') {
  try {
    const batch = writeBatch(db);
    writeAuditLog(batch, action, targetType, targetId, note);
    await batch.commit();
  } catch (err) {
    console.warn('audit log error:', err);
  }
}

function startPublicListeners() {
  if (publicUnsubsStarted) return;
  publicUnsubsStarted = true;

  // Promotions (public CMS)
  onSnapshot(
    query(collection(db, 'promotions'), limit(50)),
    (snap) => {
      const items = mapDocs(snap);
      items.sort((a, b) => (a.sortOrder ?? 0) - (b.sortOrder ?? 0));
      liveState.promotions = items;
      emit();
    },
    (error) => {
      console.warn('promotions listen error:', error);
    },
  );

  // Notifications (public CMS)
  onSnapshot(
    query(collection(db, 'notifications'), limit(50)),
    (snap) => {
      liveState.notifications = mapDocs(snap);
      emit();
    },
    (error) => {
      console.warn('notifications listen error:', error);
    },
  );

  // Vouchers (public CMS)
  onSnapshot(
    query(collection(db, 'vouchers'), limit(50)),
    (snap) => {
      liveState.vouchers = mapDocs(snap);
      emit();
    },
    (error) => {
      console.warn('vouchers listen error:', error);
    },
  );

  // App Config (public)
  onSnapshot(
    doc(db, 'config', 'app'),
    (snap) => {
      liveState.appConfig = snap.exists() ? snap.data() : null;
      emit();
    },
    (error) => {
      console.warn('config/app listen error:', error);
    },
  );

  // Bonus Popup Campaign Config (public) + live atomic slot counter
  onSnapshot(
    doc(db, 'config', 'bonusPopup'),
    (snap) => {
      liveState.bonusPopupConfig = snap.exists() ? snap.data() : null;
      const cid = String(liveState.bonusPopupConfig?.campaignId || '').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 48);
      if (cid !== bonusCounterCampaignId) {
        if (bonusCounterUnsub) {
          try {
            bonusCounterUnsub();
          } catch {
            // ignore
          }
          bonusCounterUnsub = null;
        }
        bonusCounterCampaignId = cid || null;
        liveState.bonusCounter = null;
        if (cid) {
          bonusCounterUnsub = onSnapshot(
            doc(db, 'bonusCounters', cid),
            (cSnap) => {
              liveState.bonusCounter = cSnap.exists() ? cSnap.data() : null;
              emit();
            },
            (err) => {
              console.warn('bonusCounters listen error:', err);
            },
          );
        }
      }
      emit();
    },
    (error) => {
      console.warn('config/bonusPopup listen error:', error);
    },
  );

  // Public anonymized recent bonus winners (zero PII)
  onSnapshot(
    query(collection(db, 'bonusWinners'), limit(15)),
    (snap) => {
      liveState.bonusWinners = mapDocs(snap);
      emit();
    },
    (error) => {
      console.warn('bonusWinners listen error:', error);
    },
  );

  // Platform Config (support branding, Telegram, app links, payment numbers, help/announcement)
  onSnapshot(
    doc(db, 'config', 'platform'),
    (snap) => {
      liveState.platformConfig = snap.exists() ? snap.data() : null;
      emit();
    },
    (error) => {
      console.warn('config/platform listen error:', error);
    },
  );

  // VIP Config (requirements, salary, unlock days, rules)
  onSnapshot(
    doc(db, 'config', 'vip'),
    (snap) => {
      liveState.vipConfig = snap.exists() ? snap.data() : null;
      emit();
    },
    (error) => {
      console.warn('config/vip listen error:', error);
    },
  );

  // Referral Config (rewards, rebates, eligibility, update interval)
  onSnapshot(
    doc(db, 'config', 'referral'),
    (snap) => {
      liveState.referralConfig = snap.exists() ? snap.data() : null;
      emit();
    },
    (error) => {
      console.warn('config/referral listen error:', error);
    },
  );

  // Jackpot Config (Admin-configured campaign, rules, logo, display pool)
  onSnapshot(
    doc(db, 'config', 'jackpot'),
    (snap) => {
      liveState.jackpotConfig = snap.exists() ? snap.data() : null;
      emit();
    },
    (error) => {
      console.warn('config/jackpot listen error:', error);
    },
  );

  // Demo Games Config (Owner overrides for all 38 playable demo games)
  onSnapshot(
    doc(db, 'config', 'demoGames'),
    (snap) => {
      liveState.demoGamesConfig = snap.exists() ? snap.data() : null;
      emit();
    },
    (error) => {
      console.warn('config/demoGames listen error:', error);
    },
  );

  // Public anonymized approved Jackpot winners (zero PII)
  onSnapshot(
    query(collection(db, 'jackpotWinners'), limit(15)),
    (snap) => {
      const list = mapDocs(snap);
      list.sort((a, b) => (b.createdAt?.toMillis ? b.createdAt.toMillis() : 0) - (a.createdAt?.toMillis ? a.createdAt.toMillis() : 0));
      liveState.jackpotWinners = list;
      emit();
    },
    (error) => {
      console.warn('jackpotWinners listen error:', error);
    },
  );
}

function checkIsOwner(user: User): boolean {
  return Boolean(user.emailVerified && user.email?.toLowerCase() === BOOTSTRAPPED_ADMIN_EMAIL.toLowerCase());
}

async function checkIsAdmin(user: User): Promise<boolean> {
  if (checkIsOwner(user)) {
    return true;
  }
  try {
    const adminDoc = await getDoc(doc(db, 'admins', user.uid));
    return adminDoc.exists();
  } catch {
    return false;
  }
}

async function ensureUserDocuments(user: User): Promise<void> {
  const userRef = doc(db, 'users', user.uid);
  let snap;
  try {
    snap = await getDoc(userRef);
  } catch (err) {
    handleFirestoreError(err, OperationType.GET, `users/${user.uid}`);
  }
  const accId = makeAccountId(user.uid);
  if (!snap.exists()) {
    const inviteCode = makeInviteCode(user.uid);
    let pendingRef = '';
    try {
      pendingRef = String(sessionStorage.getItem('qqkk_ref') || '').trim().toLowerCase().replace(/[^a-z0-9]/g, '').slice(0, 32);
    } catch {
      pendingRef = '';
    }
    const profilePayload: Record<string, any> = {
      uid: user.uid,
      accountId: accId,
      displayName: (user.displayName || user.email?.split('@')[0] || 'Member').slice(0, 80),
      role: 'user',
      balance: 0,
      heldBalance: 0,
      vipLevel: 0,
      accountStatus: 'active',
      walletHold: false,
      withdrawBlocked: false,
      inviteCode,
      referralsCount: 0,
      withdrawRemain: 99,
      rescueLoss: 0,
      rescueClaimable: 0,
      temuTotal: 0,
      claimedDays: [],
      claimedMilestones: [],
      tasksDone: { payout: false, mobile: false, deposit: false },
      securityFlags: {
        personal: Boolean(user.displayName),
        ewallet: false,
        loginPwd: true,
        txPwd: false,
        phone: false,
      },
      createdAt: serverTimestamp(),
      updatedAt: serverTimestamp(),
    };
    if (pendingRef && pendingRef !== inviteCode) {
      profilePayload.referredBy = pendingRef;
    }
    try {
      await setDoc(userRef, profilePayload);
      if (pendingRef && pendingRef !== inviteCode) {
        try {
          sessionStorage.removeItem('qqkk_ref');
        } catch {
          // ignore
        }
      }
    } catch (err) {
      handleFirestoreError(err, OperationType.CREATE, `users/${user.uid}`);
    }
  }

  const privRef = doc(db, 'users', user.uid, 'private', 'info');
  let privSnap;
  try {
    privSnap = await getDoc(privRef);
  } catch (err) {
    handleFirestoreError(err, OperationType.GET, `users/${user.uid}/private/info`);
  }
  if (!privSnap.exists()) {
    try {
      await setDoc(privRef, {
        uid: user.uid,
        email: (user.email || '').slice(0, 120),
        phone: (user.phoneNumber || '').slice(0, 32),
        realName: (user.displayName || '').slice(0, 80),
        bkashNumber: '',
        nagadNumber: '',
        txPinSet: false,
        updatedAt: serverTimestamp(),
      });
    } catch (err) {
      handleFirestoreError(err, OperationType.CREATE, `users/${user.uid}/private/info`);
    }
  }
}

function attachUserListeners(uid: string) {
  clearUnsubs(userUnsubs);

  userUnsubs.push(
    onSnapshot(
      doc(db, 'users', uid),
      (snap) => {
        liveState.profile = snap.exists() ? { id: snap.id, ...snap.data() } : null;
        emit();
      },
      (err) => {
        recordError(err);
        handleFirestoreError(err, OperationType.GET, `users/${uid}`);
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      doc(db, 'users', uid, 'private', 'info'),
      (snap) => {
        liveState.privateInfo = snap.exists() ? { id: snap.id, ...snap.data() } : null;
        emit();
      },
      (err) => {
        recordError(err);
        handleFirestoreError(err, OperationType.GET, `users/${uid}/private/info`);
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'deposits'), where('userId', '==', uid), limit(100)),
      (snap) => {
        liveState.myDeposits = mapDocs(snap);
        emit();
      },
      (err) => {
        recordError(err);
        handleFirestoreError(err, OperationType.LIST, 'deposits');
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'withdrawals'), where('userId', '==', uid), limit(100)),
      (snap) => {
        liveState.myWithdrawals = mapDocs(snap);
        emit();
      },
      (err) => {
        recordError(err);
        handleFirestoreError(err, OperationType.LIST, 'withdrawals');
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'rewardClaims'), where('userId', '==', uid), limit(100)),
      (snap) => {
        liveState.myRewardClaims = mapDocs(snap);
        emit();
      },
      (err) => {
        recordError(err);
        handleFirestoreError(err, OperationType.LIST, 'rewardClaims');
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'transactions'), where('userId', '==', uid), limit(100)),
      (snap) => {
        liveState.myTransactions = mapDocs(snap);
        emit();
      },
      (err) => {
        recordError(err);
        handleFirestoreError(err, OperationType.LIST, 'transactions');
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'users', uid, 'popupStatus'), limit(10)),
      (snap) => {
        const map: Record<string, any> = {};
        snap.forEach((d: any) => {
          map[d.id] = { id: d.id, ...d.data() };
        });
        liveState.myPopupStatuses = map;
        emit();
      },
      (err) => {
        console.warn('popupStatus listen error:', err);
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'bonusClaims'), where('userId', '==', uid), limit(20)),
      (snap) => {
        liveState.myBonusClaims = mapDocs(snap);
        emit();
      },
      (err) => {
        console.warn('bonusClaims listen error:', err);
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'jackpotClaims'), where('userId', '==', uid), limit(20)),
      (snap) => {
        const list = mapDocs(snap);
        list.sort((a, b) => (b.createdAt?.toMillis ? b.createdAt.toMillis() : 0) - (a.createdAt?.toMillis ? a.createdAt.toMillis() : 0));
        liveState.myJackpotClaims = list;
        emit();
      },
      (err) => {
        console.warn('jackpotClaims listen error:', err);
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'dailyBonusClaims'), where('userId', '==', uid), limit(50)),
      (snap) => {
        const list = mapDocs(snap);
        list.sort((a, b) => (b.createdAt?.toMillis ? b.createdAt.toMillis() : 0) - (a.createdAt?.toMillis ? a.createdAt.toMillis() : 0));
        liveState.myDailyBonusClaims = list;
        emit();
      },
      (err) => {
        console.warn('dailyBonusClaims listen error:', err);
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      doc(db, 'supportChats', uid),
      (snap) => {
        liveState.mySupportThread = snap.exists() ? { id: snap.id, ...snap.data() } : null;
        emit();
      },
      (err) => {
        console.warn('supportThread listen error:', err);
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'supportChats', uid, 'messages'), limit(50)),
      (snap) => {
        const msgs = mapDocs(snap);
        msgs.sort((a, b) => {
          const ta = a.createdAt?.toMillis ? a.createdAt.toMillis() : 0;
          const tb = b.createdAt?.toMillis ? b.createdAt.toMillis() : 0;
          return ta - tb;
        });
        liveState.mySupportMessages = msgs;
        emit();
      },
      (err) => {
        console.warn('supportMessages listen error:', err);
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'bettingRecords'), where('userId', '==', uid), limit(50)),
      (snap) => {
        liveState.myBettingRecords = mapDocs(snap);
        emit();
      },
      (err) => {
        console.warn('bettingRecords listen error:', err);
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      doc(db, 'gameWallets', uid),
      (snap) => {
        liveState.gameWallet = snap.exists() ? { id: snap.id, ...snap.data() } : null;
        emit();
      },
      (err) => {
        console.warn('gameWallet listen error:', err);
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'gameBets'), where('userId', '==', uid), limit(100)),
      (snap) => {
        const list = mapDocs(snap);
        list.sort((a, b) => (b.createdAt?.toMillis ? b.createdAt.toMillis() : 0) - (a.createdAt?.toMillis ? a.createdAt.toMillis() : 0));
        liveState.myGameBets = list;
        emit();
      },
      (err) => {
        console.warn('gameBets listen error:', err);
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'vipHistory'), where('userId', '==', uid), limit(50)),
      (snap) => {
        liveState.myVipHistory = mapDocs(snap);
        emit();
      },
      (err) => {
        console.warn('vipHistory listen error:', err);
      },
    ),
  );

  userUnsubs.push(
    onSnapshot(
      query(collection(db, 'referrals'), where('referrerId', '==', uid), limit(100)),
      (snap) => {
        liveState.myReferrals = mapDocs(snap);
        emit();
      },
      (err) => {
        console.warn('referrals listen error:', err);
      },
    ),
  );
}

function attachAdminListeners() {
  clearUnsubs(adminUnsubs);

  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'deposits'), limit(100)),
      (snap) => {
        liveState.adminDeposits = mapDocs(snap);
        emit();
      },
      (err) => recordError(err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'withdrawals'), limit(100)),
      (snap) => {
        liveState.adminWithdrawals = mapDocs(snap);
        emit();
      },
      (err) => recordError(err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'rewardClaims'), limit(100)),
      (snap) => {
        liveState.adminRewardClaims = mapDocs(snap);
        emit();
      },
      (err) => recordError(err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'users'), limit(100)),
      (snap) => {
        liveState.adminUsers = mapDocs(snap);
        emit();
      },
      (err) => recordError(err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'transactions'), limit(100)),
      (snap) => {
        liveState.adminTransactions = mapDocs(snap);
        emit();
      },
      (err) => recordError(err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'bonusClaims'), limit(100)),
      (snap) => {
        liveState.adminBonusClaims = mapDocs(snap);
        emit();
      },
      (err) => recordError(err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'jackpotClaims'), limit(100)),
      (snap) => {
        const list = mapDocs(snap);
        list.sort((a, b) => (b.createdAt?.toMillis ? b.createdAt.toMillis() : 0) - (a.createdAt?.toMillis ? a.createdAt.toMillis() : 0));
        liveState.adminJackpotClaims = list;
        emit();
      },
      (err) => console.warn('admin jackpotClaims listen error:', err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'dailyBonusClaims'), limit(150)),
      (snap) => {
        const list = mapDocs(snap);
        list.sort((a, b) => (b.createdAt?.toMillis ? b.createdAt.toMillis() : 0) - (a.createdAt?.toMillis ? a.createdAt.toMillis() : 0));
        liveState.adminDailyBonusClaims = list;
        emit();
      },
      (err) => console.warn('admin dailyBonusClaims listen error:', err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'dailyBonusLogs'), limit(200)),
      (snap) => {
        const list = mapDocs(snap);
        list.sort((a, b) => (b.createdAt?.toMillis ? b.createdAt.toMillis() : 0) - (a.createdAt?.toMillis ? a.createdAt.toMillis() : 0));
        liveState.adminDailyBonusLogs = list;
        emit();
      },
      (err) => console.warn('admin dailyBonusLogs listen error:', err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'supportChats'), limit(50)),
      (snap) => {
        const chats = mapDocs(snap);
        chats.sort((a, b) => {
          const ta = a.updatedAt?.toMillis ? a.updatedAt.toMillis() : 0;
          const tb = b.updatedAt?.toMillis ? b.updatedAt.toMillis() : 0;
          return tb - ta;
        });
        liveState.adminSupportChats = chats;
        emit();
      },
      (err) => console.warn('admin supportChats listen error:', err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'bettingRecords'), limit(100)),
      (snap) => {
        liveState.adminBettingRecords = mapDocs(snap);
        emit();
      },
      (err) => console.warn('admin bettingRecords listen error:', err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'gameWallets'), limit(100)),
      (snap) => {
        liveState.adminGameWallets = mapDocs(snap);
        emit();
      },
      (err) => console.warn('admin gameWallets listen error:', err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'gameBets'), limit(250)),
      (snap) => {
        const list = mapDocs(snap);
        list.sort((a, b) => (b.createdAt?.toMillis ? b.createdAt.toMillis() : 0) - (a.createdAt?.toMillis ? a.createdAt.toMillis() : 0));
        liveState.adminGameBets = list;
        emit();
      },
      (err) => console.warn('admin gameBets listen error:', err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'referrals'), limit(100)),
      (snap) => {
        liveState.adminReferrals = mapDocs(snap);
        emit();
      },
      (err) => console.warn('admin referrals listen error:', err),
    ),
  );
  adminUnsubs.push(
    onSnapshot(
      query(collection(db, 'adminAuditLogs'), limit(100)),
      (snap) => {
        liveState.adminAuditLogs = mapDocs(snap);
        emit();
      },
      (err) => console.warn('adminAuditLogs listen error:', err),
    ),
  );
}

// ===== PUBLIC API ATTACHED TO WINDOW =====
const firebaseApi = {
  getState: () => liveState,
  subscribe(fn: ListenerFn) {
    subscribers.add(fn);
    return () => subscribers.delete(fn);
  },
  formatError: formatUserFriendlyError,

  // AUTH
  async signInWithGoogle() {
    const cred = await signInWithPopup(auth, googleProvider);
    await ensureUserDocuments(cred.user);
    return cred.user;
  },

  async signInWithEmail(rawInput: string, password: string) {
    const email = rawInput.trim();
    if (!email.includes('@')) {
      throw new Error('ইমেইল দিয়ে লগইন করুন (যেমন: name@example.com) অথবা Google বাটন ব্যবহার করুন।');
    }
    const cred = await signInWithEmailAndPassword(auth, email, password);
    await ensureUserDocuments(cred.user);
    return cred.user;
  },

  async registerWithEmail(rawInput: string, password: string) {
    const email = rawInput.trim();
    if (!email.includes('@')) {
      throw new Error('সাইনআপ করতে একটি বৈধ ইমেইল অ্যাড্রেস দিন (যেমন: name@example.com) অথবা Google দিয়ে সাইন-ইন করুন।');
    }
    const cred = await createUserWithEmailAndPassword(auth, email, password);
    await ensureUserDocuments(cred.user);
    return cred.user;
  },

  async logout() {
    clearUnsubs(userUnsubs);
    clearUnsubs(adminUnsubs);
    await signOut(auth);
  },

  // USER ACTIONS (Real Firestore writes with atomic locking & duplicate prevention)
  async createDeposit(payload: {
    method: string;
    channel: string;
    amount: number;
    promoId: string;
    trxId?: string;
  }) {
    const uid = auth.currentUser?.uid;
    if (!uid) throw new Error('প্রথমে লগইন করুন।');
    if (liveState.profile?.accountStatus && liveState.profile.accountStatus !== 'active') {
      throw new Error(`আপনার অ্যাকাউন্ট বর্তমানে ${liveState.profile.accountStatus} অবস্থায় আছে। ডিপোজিট করা যাবে না।`);
    }
    const amount = roundMoney(Number(payload.amount));
    if (!Number.isFinite(amount) || amount < 100 || amount > 25000) {
      throw new Error('ডিপোজিট পরিমাণ অবশ্যই ৳১০০ থেকে ৳২৫,০০০ এর মধ্যে হতে হবে।');
    }
    const methodStr = String(payload.method || 'NAGAD').slice(0, 40);
    const ml = methodStr.toLowerCase();
    const pcfg = liveState.platformConfig || {};
    if (ml.includes('bkash')) {
      if (pcfg.bkashEnabled === false) throw new Error('bKash ডিপোজিট বর্তমানে অ্যাডমিন কর্তৃক বন্ধ রাখা হয়েছে।');
      if (!String(pcfg.bkashNumber || '').trim()) throw new Error('bKash রিসিভিং নম্বর এখনো সেট করা হয়নি।');
    } else if (ml.includes('rocket')) {
      if (pcfg.rocketEnabled === false) throw new Error('Rocket ডিপোজিট বর্তমানে অ্যাডমিন কর্তৃক বন্ধ রাখা হয়েছে।');
      if (!String(pcfg.rocketNumber || '').trim()) throw new Error('Rocket রিসিভিং নম্বর এখনো সেট করা হয়নি।');
    } else {
      if (pcfg.nagadEnabled === false) throw new Error('NAGAD ডিপোজিট বর্তমানে অ্যাডমিন কর্তৃক বন্ধ রাখা হয়েছে।');
      if (!String(pcfg.nagadNumber || '').trim()) throw new Error('NAGAD রিসিভিং নম্বর এখনো সেট করা হয়নি।');
    }
    const cleanTrx = String(payload.trxId || '').trim().slice(0, 80);
    if (cleanTrx.length < 6 || !/^[A-Za-z0-9_-]+$/.test(cleanTrx)) {
      throw new Error('বৈধ TrxID দিন (কমপক্ষে ৬ অক্ষর/সংখ্যা)।');
    }
    const trxLockKey = buildTrxLockKey(cleanTrx);
    if (!trxLockKey) throw new Error('অবৈধ TrxID ফরম্যাট।');

    const path = 'deposits';
    const depRef = doc(collection(db, path));
    const lockRef = doc(db, 'depositTrxLocks', trxLockKey);
    try {
      await runTransaction(db, async (tx) => {
        const lockSnap = await tx.get(lockRef);
        if (lockSnap.exists()) {
          throw new Error('এই TrxID ইতিমধ্যেই ব্যবহার করা হয়েছে! অনুগ্রহ করে সঠিক ও নতুন TrxID দিন।');
        }
        const accountId = String(liveState.profile?.accountId || makeAccountId(uid)).slice(0, 40);
        tx.set(lockRef, {
          userId: uid,
          depositId: depRef.id,
          method: methodStr,
          createdAt: serverTimestamp(),
        });
        tx.set(depRef, {
          userId: uid,
          accountId,
          method: methodStr,
          channel: String(payload.channel || 'LAPAY').slice(0, 40),
          amount,
          promoId: String(payload.promoId || 'none').slice(0, 40),
          trxId: cleanTrx,
          trxLockKey,
          status: 'pending',
          adminNote: '',
          createdAt: serverTimestamp(),
          updatedAt: serverTimestamp(),
        });
      });
      return { id: depRef.id };
    } catch (err) {
      if (err instanceof Error && !/permission-denied|Missing or insufficient permissions|unavailable/i.test(err.message)) {
        throw err;
      }
      handleFirestoreError(err, OperationType.CREATE, path);
    }
  },

  async createWithdrawal(payload: { method: 'BKASH' | 'NAGAD' | 'ROCKET'; walletNumber: string; amount: number }) {
    const uid = auth.currentUser?.uid;
    if (!uid) throw new Error('প্রথমে লগইন করুন।');
    const amount = roundMoney(Number(payload.amount));
    if (!Number.isFinite(amount) || amount < 100 || amount > 25000) {
      throw new Error('উইথড্রয়াল পরিমাণ অবশ্যই ৳১০০ থেকে ৳২৫,০০০ এর মধ্যে হতে হবে।');
    }
    const walletNumber = String(payload.walletNumber || '').trim().slice(0, 32);
    if (walletNumber.length < 6) {
      throw new Error('প্রথমে একটি বৈধ E-Wallet নম্বর লিংক করুন।');
    }
    const priv = liveState.privateInfo;
    if (!priv || !priv.txPinSet || !priv.txPwdHash || !priv.txPwdSalt) {
      throw new Error('উইথড্র করার আগে একটি নিরাপদ Withdrawal Password সেট করুন।');
    }
    const path = 'withdrawals';
    const userRef = doc(db, 'users', uid);
    const wdRef = doc(collection(db, path));
    const safeMethod = payload.method === 'NAGAD' ? 'NAGAD' : payload.method === 'ROCKET' ? 'ROCKET' : 'BKASH';
    try {
      await runTransaction(db, async (tx) => {
        const uSnap = await tx.get(userRef);
        if (!uSnap.exists()) throw new Error('User profile not found.');
        const uData = uSnap.data();
        if (uData.accountStatus && uData.accountStatus !== 'active') {
          throw new Error(`আপনার অ্যাকাউন্ট বর্তমানে ${uData.accountStatus} অবস্থায় আছে। উইথড্র করা যাবে না।`);
        }
        if (uData.walletHold === true) {
          throw new Error('আপনার ওয়ালেট বর্তমানে হোল্ড করা আছে। কাস্টমার সার্ভিসে যোগাযোগ করুন।');
        }
        if (uData.withdrawBlocked === true) {
          throw new Error('আপনার অ্যাকাউন্টে উইথড্রয়াল রেস্ট্রিকশন রয়েছে। কাস্টমার সার্ভিসে যোগাযোগ করুন।');
        }
        const bal = roundMoney(Number(uData.balance ?? 0));
        const held = roundMoney(Number(uData.heldBalance ?? 0));
        if (amount > bal) {
          throw new Error(`পর্যাপ্ত ব্যালেন্স নেই। বর্তমান Available ব্যালেন্স: ৳ ${bal.toFixed(2)}`);
        }
        const nextBal = roundMoney(bal - amount);
        const nextHeld = roundMoney(held + amount);
        const accountId = String(uData.accountId || makeAccountId(uid)).slice(0, 40);
        tx.update(userRef, {
          balance: nextBal,
          heldBalance: nextHeld,
          lastHoldWdId: wdRef.id,
          updatedAt: serverTimestamp(),
        });
        tx.set(wdRef, {
          userId: uid,
          accountId,
          method: safeMethod,
          walletNumber,
          amount,
          status: 'pending',
          adminNote: '',
          createdAt: serverTimestamp(),
          updatedAt: serverTimestamp(),
        });
      });
      return { id: wdRef.id };
    } catch (err) {
      if (err instanceof Error && !/permission-denied|Missing or insufficient permissions|unavailable/i.test(err.message)) {
        throw err;
      }
      handleFirestoreError(err, OperationType.CREATE, path);
    }
  },

  async createRewardClaim(payload: {
    claimType: 'daily' | 'free-bonus' | 'milestone' | 'voucher' | 'red-envelope' | 'rescue-fund' | 'vip-upgrade';
    refKey: string;
    label: string;
    amount: number;
  }) {
    const uid = auth.currentUser?.uid;
    if (!uid) throw new Error('প্রথমে লগইন করুন।');
    const cleanRef = sanitizeDocIdPart(payload.refKey, 36);
    const todayKey = utcDateKey();
    if (payload.claimType === 'daily') {
      if (!/^day-[1-7]$/.test(payload.refKey)) {
        throw new Error('অবৈধ ডেইলি বোনাস দিন নির্বাচন করা হয়েছে (Day 1–7)।');
      }
      if (liveState.platformConfig?.dailyBonusEnabled === false) {
        throw new Error('দৈনিক বোনাস বর্তমানে অ্যাডমিন কর্তৃক বন্ধ রাখা হয়েছে।');
      }
    }
    let claimId = `${sanitizeDocIdPart(uid, 32)}_${payload.claimType}_${cleanRef}`;
    if (payload.claimType === 'daily' || payload.claimType === 'rescue-fund' || payload.claimType === 'free-bonus' || payload.claimType === 'red-envelope') {
      claimId = `${claimId}_${todayKey}`;
    }
    claimId = claimId.slice(0, 120);
    const claimRef = doc(db, 'rewardClaims', claimId);
    const path = `rewardClaims/${claimId}`;
    try {
      await runTransaction(db, async (tx) => {
        const userRef = doc(db, 'users', uid);
        const userSnap = await tx.get(userRef);
        if (!userSnap.exists()) throw new Error('User profile not found.');
        const uData = userSnap.data();
        if (uData.accountStatus && uData.accountStatus !== 'active') {
          throw new Error(`আপনার অ্যাকাউন্ট বর্তমানে ${uData.accountStatus} অবস্থায় আছে। বোনাস ক্লেম করা যাবে না।`);
        }
        const existingSnap = await tx.get(claimRef);
        if (existingSnap.exists()) {
          throw new Error('আপনি ইতিমধ্যেই আজ এই রিওয়ার্ডটি ক্লেম করেছেন। ডুপ্লিকেট ক্লেম অনুমোদিত নয়।');
        }
        let finalAmt = Math.max(0, roundMoney(Number(payload.amount) || 0));
        if (payload.claimType === 'daily') {
          const dayNum = parseInt(String(payload.refKey).replace(/\D/g, ''), 10);
          const claimedDays: number[] = Array.isArray(uData.claimedDays) ? uData.claimedDays : [];
          if (claimedDays.includes(dayNum)) {
            throw new Error(`Day ${dayNum} বোনাস ইতিমধ্যেই গ্রহণ করা হয়েছে।`);
          }
          const pCfgSnap = await tx.get(doc(db, 'config', 'platform'));
          const pCfg = pCfgSnap.exists() ? pCfgSnap.data() : null;
          if (pCfg && pCfg.dailyBonusEnabled === false) {
            throw new Error('দৈনিক বোনাস বর্তমানে অ্যাডমিন কর্তৃক বন্ধ রাখা হয়েছে।');
          }
          if (pCfg && Array.isArray(pCfg.dailyBonusAmounts) && pCfg.dailyBonusAmounts.length >= 7) {
            finalAmt = Math.max(0, roundMoney(Number(pCfg.dailyBonusAmounts[dayNum - 1]) || 0));
          } else {
            const defaults = [7, 12, 17, 22, 27, 37, 57];
            finalAmt = defaults[dayNum - 1] ?? finalAmt;
          }
        }
        const accountId = String(uData.accountId || makeAccountId(uid)).slice(0, 40);
        tx.set(claimRef, {
          userId: uid,
          accountId,
          claimType: payload.claimType,
          refKey: String(payload.refKey).slice(0, 64),
          label: String(payload.label).slice(0, 120),
          amount: finalAmt,
          status: 'pending',
          adminNote: '',
          createdAt: serverTimestamp(),
          updatedAt: serverTimestamp(),
        });
      });
      return { id: claimId };
    } catch (err) {
      if (err instanceof Error && !/permission-denied|Missing or insufficient permissions|unavailable/i.test(err.message)) {
        throw err;
      }
      handleFirestoreError(err, OperationType.CREATE, path);
    }
  },

  async claimDailyBonusAuto(requestedDay?: number) {
    const uid = auth.currentUser?.uid;
    if (!uid) throw new Error('প্রথমে লগইন করুন।');
    const nowMs = Date.now();
    const dayEpoch = Math.floor(nowMs / 86400000);
    const claimDate = new Date(nowMs).toISOString().slice(0, 10);
    const claimId = `${uid}_${dayEpoch}`;
    const claimRef = doc(db, 'dailyBonusClaims', claimId);
    const userRef = doc(db, 'users', uid);
    const txRef = doc(db, 'transactions', `DB_${claimId}`);

    const logAttempt = async (
      status: 'approved' | 'rejected',
      dayNum: number,
      amount: number,
      balanceAfter: number,
      reasonCode: string,
      reason: string,
      accountId: string,
    ) => {
      try {
        await addDoc(collection(db, 'dailyBonusLogs'), {
          userId: uid,
          accountId: String(accountId || makeAccountId(uid)).slice(0, 40),
          claimDate,
          claimKey: claimId,
          dayNumber: Math.max(1, Math.min(7, dayNum)),
          amount: roundMoney(amount),
          balanceAfter: roundMoney(balanceAfter),
          status,
          reasonCode: String(reasonCode).slice(0, 48),
          reason: String(reason).slice(0, 300),
          createdAt: serverTimestamp(),
        });
      } catch (logErr) {
        console.warn('dailyBonusLogs write warning:', logErr);
      }
    };

    try {
      const outcome = await runTransaction(db, async (tx) => {
        const [userSnap, claimSnap, pCfgSnap] = await Promise.all([
          tx.get(userRef),
          tx.get(claimRef),
          tx.get(doc(db, 'config', 'platform')),
        ]);
        if (!userSnap.exists()) throw new Error('User profile not found.');
        const uData = userSnap.data();
        const accountId = String(uData.accountId || makeAccountId(uid)).slice(0, 40);
        const curBal = roundMoney(Number(uData.balance ?? 0));
        const pCfg = pCfgSnap.exists() ? pCfgSnap.data() : {};

        // Determine day number strictly from server-synced claimedDays (1..7 cycle).
        const claimedDays: number[] = Array.isArray(uData.claimedDays) ? uData.claimedDays.map((x: any) => Number(x)) : [];
        let dayNum = Number(requestedDay || 0);
        if (!Number.isInteger(dayNum) || dayNum < 1 || dayNum > 7) {
          dayNum = 1;
          for (let d = 1; d <= 7; d++) {
            if (!claimedDays.includes(d)) {
              dayNum = d;
              break;
            }
          }
        }

        const reject = (code: string, message: string) => ({
          ok: false as const,
          reasonCode: code,
          reason: message,
          dayNum,
          balanceAfter: curBal,
          accountId,
        });

        if (uData.accountStatus && uData.accountStatus !== 'active') {
          return reject('account_restricted', `Your account is currently ${uData.accountStatus} and not eligible for Daily Bonus.`);
        }
        if (uData.walletHold === true) {
          return reject('wallet_hold', 'Your wallet is currently on hold and cannot claim Daily Bonus.');
        }
        if (pCfg.dailyBonusEnabled === false) {
          return reject('paused', 'Daily Bonus is currently paused by Admin.');
        }

        // Daily claim window check (HH:MM in UTC or configured timezone).
        const winStart = String(pCfg.dailyBonusWindowStart || '').trim();
        const winEnd = String(pCfg.dailyBonusWindowEnd || '').trim();
        if (winStart || winEnd) {
          const tz = String(pCfg.dailyBonusTimezone || 'Asia/Dhaka');
          let curMins = new Date(nowMs).getUTCHours() * 60 + new Date(nowMs).getUTCMinutes();
          try {
            const parts = new Intl.DateTimeFormat('en-GB', {
              timeZone: tz,
              hour: '2-digit',
              minute: '2-digit',
              hour12: false,
            }).formatToParts(new Date(nowMs));
            const hh = Number(parts.find((p) => p.type === 'hour')?.value ?? 0);
            const mm = Number(parts.find((p) => p.type === 'minute')?.value ?? 0);
            curMins = hh * 60 + mm;
          } catch {
            // keep UTC fallback
          }
          const toMins = (s: string, fallback: number) => {
            const m = /^(\d{1,2}):(\d{2})$/.exec(s);
            return m ? Number(m[1]) * 60 + Number(m[2]) : fallback;
          };
          const sM = toMins(winStart, 0);
          const eM = toMins(winEnd, 23 * 60 + 59);
          const inWin = sM <= eM ? curMins >= sM && curMins <= eM : curMins >= sM || curMins <= eM;
          if (!inWin) {
            return reject('outside_window', `Daily Bonus is only available between ${winStart || '00:00'} and ${winEnd || '23:59'} (${tz}).`);
          }
        }

        if (claimSnap.exists()) {
          return reject('already_claimed_today', 'You have already claimed today\'s Daily Bonus. Come back tomorrow!');
        }

        const cooldownHours = Math.max(0, Math.min(168, Number(pCfg.dailyBonusCooldownHours ?? 0)));
        const lastAtMs = Number(uData.lastDailyBonusAtMs ?? 0);
        if (cooldownHours > 0 && lastAtMs > 0 && nowMs < lastAtMs + cooldownHours * 3600000) {
          const nextIso = new Date(lastAtMs + cooldownHours * 3600000).toLocaleString('en-GB');
          return reject('cooldown_active', `Cooldown active. Next Daily Bonus available after ${nextIso}.`);
        }

        const minDep = Math.max(0, Number(pCfg.dailyBonusMinDeposit ?? 0));
        const scope = String(pCfg.dailyBonusEligibleScope || 'all_active');
        if (minDep > 0 || scope === 'deposited') {
          const totalApprovedDep = (liveState.myDeposits || [])
            .filter((d) => d.status === 'approved')
            .reduce((sum, d) => sum + (Number(d.amount) || 0), 0);
          if (minDep > 0 && totalApprovedDep < minDep) {
            return reject('deposit_required', `Minimum approved deposit of ৳ ${minDep.toFixed(2)} is required (Your deposit: ৳ ${totalApprovedDep.toFixed(2)}).`);
          }
          if (scope === 'deposited' && totalApprovedDep <= 0) {
            return reject('deposit_required', 'At least one approved deposit is required to claim Daily Bonus.');
          }
        }

        const minVip = Math.max(0, Math.min(20, Number(pCfg.dailyBonusMinVipLevel ?? 0)));
        const userVip = Number(uData.vipLevel ?? 0);
        if (minVip > 0 && userVip < minVip) {
          return reject('vip_required', `Minimum VIP${minVip} is required (Your level: VIP${userVip}).`);
        }

        const defaults = [7, 12, 17, 22, 27, 37, 57];
        const amtArr = Array.isArray(pCfg.dailyBonusAmounts) && pCfg.dailyBonusAmounts.length >= 7
          ? pCfg.dailyBonusAmounts
          : defaults;
        const amount = roundMoney(Number(amtArr[dayNum - 1] ?? 0));
        if (amount <= 0) {
          return reject('zero_amount', 'Daily bonus amount is currently configured to 0.');
        }

        const balanceAfter = roundMoney(curBal + amount);
        const txRefId = `DB_${claimId}`;

        tx.set(claimRef, {
          userId: uid,
          accountId,
          claimDate,
          dayEpoch,
          dayNumber: dayNum,
          amount,
          balanceBefore: curBal,
          balanceAfter,
          txRef: txRefId,
          status: 'approved',
          createdAt: serverTimestamp(),
        });

        tx.update(userRef, {
          balance: balanceAfter,
          claimedDays: arrayUnion(dayNum),
          lastDailyBonusKey: claimId,
          lastDailyBonusAtMs: nowMs,
          updatedAt: serverTimestamp(),
        });

        tx.set(txRef, {
          userId: uid,
          ref: txRefId.slice(0, 64),
          title: `Daily Bonus (Day ${dayNum} • ${claimDate})`,
          type: 'Bonus',
          amount,
          status: 'approved',
          date: claimDate,
          createdAt: serverTimestamp(),
        });

        return {
          ok: true as const,
          claimId,
          dayNum,
          amount,
          balanceBefore: curBal,
          balanceAfter,
          accountId,
          claimDate,
        };
      });

      if (!outcome.ok) {
        await logAttempt('rejected', outcome.dayNum, 0, outcome.balanceAfter, outcome.reasonCode, outcome.reason, outcome.accountId);
        throw new Error(outcome.reason);
      }

      await logAttempt(
        'approved',
        outcome.dayNum,
        outcome.amount,
        outcome.balanceAfter,
        'ok',
        'Auto-credited instantly to main wallet.',
        outcome.accountId,
      );
      return outcome;
    } catch (err) {
      if (err instanceof Error && !/permission-denied|Missing or insufficient permissions|unavailable/i.test(err.message)) {
        throw err;
      }
      handleFirestoreError(err, OperationType.CREATE, `dailyBonusClaims/${claimId}`);
    }
  },

  async savePopupStatus(
    campaignId: string,
    patch: {
      firstViewedAtMs?: number;
      dismissCount?: number;
      lastDismissTimeMs?: number;
      cancelledStatus?: boolean;
      nextEligibleDisplayTimeMs?: number;
    },
  ) {
    const uid = auth.currentUser?.uid;
    if (!uid) return null;
    const cleanCampaignId = String(campaignId || 'christmas-red-packet-2026').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 48);
    if (!cleanCampaignId) return null;
    const path = `users/${uid}/popupStatus/${cleanCampaignId}`;
    const ref = doc(db, path);
    try {
      const existing = liveState.myPopupStatuses[cleanCampaignId];
      const next = {
        uid,
        campaignId: cleanCampaignId,
        firstViewedAtMs: Math.max(0, Number(patch.firstViewedAtMs ?? existing?.firstViewedAtMs ?? 0) || 0),
        dismissCount: Math.min(10, Math.max(0, Math.floor(Number(patch.dismissCount ?? existing?.dismissCount ?? 0) || 0))),
        lastDismissTimeMs: Math.max(0, Number(patch.lastDismissTimeMs ?? existing?.lastDismissTimeMs ?? 0) || 0),
        claimedStatus: Boolean(existing?.claimedStatus ?? false),
        cancelledStatus: Boolean(patch.cancelledStatus ?? existing?.cancelledStatus ?? false),
        nextEligibleDisplayTimeMs: Math.max(0, Number(patch.nextEligibleDisplayTimeMs ?? existing?.nextEligibleDisplayTimeMs ?? 0) || 0),
        updatedAt: serverTimestamp(),
      };
      if (existing) {
        await updateDoc(ref, {
          firstViewedAtMs: next.firstViewedAtMs,
          dismissCount: next.dismissCount,
          lastDismissTimeMs: next.lastDismissTimeMs,
          cancelledStatus: next.cancelledStatus,
          nextEligibleDisplayTimeMs: next.nextEligibleDisplayTimeMs,
          updatedAt: serverTimestamp(),
        });
      } else {
        await setDoc(ref, next);
      }
      return next;
    } catch (err) {
      console.warn('savePopupStatus error:', err);
      return null;
    }
  },

  async claimBonusPopup(campaignId: string, label: string) {
    const uid = auth.currentUser?.uid;
    if (!uid) throw new Error('প্রথমে আপনার অ্যাকাউন্টে লগইন করুন।');
    const cleanCampaignId = String(campaignId || '').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 48);
    if (!cleanCampaignId) throw new Error('অবৈধ ক্যাম্পেইন আইডি।');
    const claimId = `${cleanCampaignId}_${uid}`;
    const cfgRef = doc(db, 'config', 'bonusPopup');
    const counterRef = doc(db, 'bonusCounters', cleanCampaignId);
    const claimRef = doc(db, 'bonusClaims', claimId);
    const statusRef = doc(db, 'users', uid, 'popupStatus', cleanCampaignId);
    const accountId = String(liveState.profile?.accountId || makeAccountId(uid)).slice(0, 40);
    const cleanLabel = String(label || 'Christmas Red Packet Rain').trim().slice(0, 120) || 'Bonus Reward';

    try {
      const result = await runTransaction(db, async (tx) => {
        // ALL reads before ANY writes (Firestore transaction requirement)
        const cfgSnap = await tx.get(cfgRef);
        const counterSnap = await tx.get(counterRef);
        const existingClaim = await tx.get(claimRef);
        const existingStatusSnap = await tx.get(statusRef);

        if (!cfgSnap.exists()) {
          throw new Error('বোনাস ক্যাম্পেইন এখনো সক্রিয় করা হয়নি। অ্যাডমিন প্যানেল থেকে Bonus Popup Campaign কনফিগার করুন।');
        }
        const cfg = cfgSnap.data();
        if (!cfg.enabled) {
          throw new Error('এই বোনাস ক্যাম্পেইনটি বর্তমানে বন্ধ রয়েছে।');
        }
        if (String(cfg.campaignId) !== cleanCampaignId) {
          throw new Error('ক্যাম্পেইন আপডেট হয়েছে—পপআপ রিফ্রেশ করে আবার চেষ্টা করুন।');
        }
        const endMs = Number(cfg.endTimeMs || 0);
        if (!endMs || Date.now() >= endMs) {
          throw new Error('দুঃখিত, এই বোনাস ক্যাম্পেইনের সময় শেষ হয়ে গেছে (Expired)।');
        }
        if (existingClaim.exists()) {
          throw new Error('আপনি ইতিমধ্যেই এই বোনাসটি ক্লেম করেছেন। একই বোনাস একাধিকবার ক্লেম করা যাবে না।');
        }

        const maxClaims = Number(cfg.maxClaims || 0);
        const currentReserved = counterSnap.exists() ? Math.max(0, Number(counterSnap.data().reservedCount || 0)) : 0;
        const currentApproved = counterSnap.exists() ? Math.max(0, Number(counterSnap.data().approvedCount || 0)) : 0;
        if (maxClaims > 0 && currentReserved >= maxClaims) {
          throw new Error('এই ক্যাম্পেইনের সর্বোচ্চ ক্লেম সীমা (Max Claims) পূর্ণ হয়ে গেছে।');
        }

        const prevStatus = existingStatusSnap.exists() ? existingStatusSnap.data() : null;
        const rewardAmount = Math.max(0, Number(cfg.rewardAmount) || 0);

        // Atomic writes: claim + slot reservation + popupStatus
        tx.set(claimRef, {
          userId: uid,
          accountId,
          campaignId: cleanCampaignId,
          label: cleanLabel,
          amount: rewardAmount,
          status: 'pending',
          adminNote: '',
          createdAt: serverTimestamp(),
          updatedAt: serverTimestamp(),
        });

        if (counterSnap.exists()) {
          tx.update(counterRef, {
            reservedCount: currentReserved + 1,
            updatedAt: serverTimestamp(),
          });
        } else {
          tx.set(counterRef, {
            campaignId: cleanCampaignId,
            reservedCount: 1,
            approvedCount: currentApproved,
            updatedAt: serverTimestamp(),
          });
        }

        const statusPayload = {
          uid,
          campaignId: cleanCampaignId,
          firstViewedAtMs: Number(prevStatus?.firstViewedAtMs || Date.now()),
          dismissCount: Number(prevStatus?.dismissCount || 0),
          lastDismissTimeMs: Number(prevStatus?.lastDismissTimeMs || 0),
          claimedStatus: true,
          cancelledStatus: Boolean(prevStatus?.cancelledStatus || false),
          nextEligibleDisplayTimeMs: 0,
          updatedAt: serverTimestamp(),
        };
        if (existingStatusSnap.exists()) {
          tx.update(statusRef, {
            firstViewedAtMs: statusPayload.firstViewedAtMs,
            dismissCount: statusPayload.dismissCount,
            lastDismissTimeMs: statusPayload.lastDismissTimeMs,
            claimedStatus: true,
            cancelledStatus: statusPayload.cancelledStatus,
            nextEligibleDisplayTimeMs: 0,
            updatedAt: serverTimestamp(),
          });
        } else {
          tx.set(statusRef, statusPayload);
        }

        return { id: claimId, amount: rewardAmount, status: 'pending', reservedCount: currentReserved + 1 };
      });
      return result;
    } catch (err) {
      // Preserve human-readable domain errors thrown inside transaction
      if (err instanceof Error && !/permission-denied|Missing or insufficient permissions|unavailable/i.test(err.message)) {
        throw err;
      }
      handleFirestoreError(err, OperationType.WRITE, `bonusClaims/${claimId}`);
    }
  },

  async bindWallet(method: 'BKASH' | 'NAGAD', walletNumber: string) {
    const uid = auth.currentUser?.uid;
    if (!uid) throw new Error('প্রথমে লগইন করুন।');
    const cleaned = String(walletNumber || '').trim().slice(0, 32);
    if (!/^\d{10,14}$/.test(cleaned)) {
      throw new Error('বৈধ মোবাইল ওয়ালেট নম্বর দিন (১০-১৪ ডিজিট)।');
    }
    const privPath = `users/${uid}/private/info`;
    const userPath = `users/${uid}`;
    const existingFlags = liveState.profile?.securityFlags || {
      personal: false,
      ewallet: false,
      loginPwd: true,
      txPwd: false,
      phone: false,
    };
    try {
      const batch = writeBatch(db);
      batch.update(doc(db, privPath), {
        [method === 'BKASH' ? 'bkashNumber' : 'nagadNumber']: cleaned,
        updatedAt: serverTimestamp(),
      });
      batch.update(doc(db, userPath), {
        securityFlags: { ...existingFlags, ewallet: true },
        updatedAt: serverTimestamp(),
      });
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, privPath);
    }
  },

  async updateSecurity(field: string, value: string) {
    const uid = auth.currentUser?.uid;
    if (!uid) throw new Error('প্রথমে লগইন করুন।');
    const val = String(value || '').trim();
    if (!val) throw new Error('ফাঁকা রাখা যাবে না।');
    const privPath = `users/${uid}/private/info`;
    const userPath = `users/${uid}`;
    const existingFlags = liveState.profile?.securityFlags || {
      personal: false,
      ewallet: false,
      loginPwd: true,
      txPwd: false,
      phone: false,
    };
    const privPatch: Record<string, any> = { updatedAt: serverTimestamp() };
    const userPatch: Record<string, any> = { updatedAt: serverTimestamp() };
    const nextFlags = { ...existingFlags };

    if (field === 'personal') {
      privPatch.realName = val.slice(0, 80);
      userPatch.displayName = val.slice(0, 80);
      nextFlags.personal = true;
    } else if (field === 'phone') {
      privPatch.phone = val.slice(0, 32);
      nextFlags.phone = true;
    } else if (field === 'txPwd') {
      throw new Error('Please use Set New Password (setWithdrawalPassword) so your withdrawal password is salted and hashed.');
    } else {
      throw new Error('অসমর্থিত সিকিউরিটি ফিল্ড।');
    }
    userPatch.securityFlags = nextFlags;

    try {
      const batch = writeBatch(db);
      batch.update(doc(db, privPath), privPatch);
      batch.update(doc(db, userPath), userPatch);
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, privPath);
    }
  },

  async refreshProfileOnce() {
    const uid = auth.currentUser?.uid;
    if (!uid) throw new Error('প্রথমে লগইন করুন।');
    try {
      const snap = await getDoc(doc(db, 'users', uid));
      if (snap.exists()) {
        liveState.profile = { id: snap.id, ...snap.data() };
        emit();
      }
      return liveState.profile;
    } catch (err) {
      handleFirestoreError(err, OperationType.GET, `users/${uid}`);
    }
  },

  // ===== ADMIN ACTIONS (Protected by Firestore Security Rules) =====
  async adminReviewDeposit(dep: any, newStatus: 'approved' | 'rejected', adminNote = '') {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    const path = `deposits/${dep.id}`;
    try {
      await runTransaction(db, async (tx) => {
        const depRef = doc(db, 'deposits', dep.id);
        const depSnap = await tx.get(depRef);
        if (!depSnap.exists()) throw new Error('Deposit request not found.');
        const fresh = depSnap.data();
        if (fresh.status !== 'pending') {
          throw new Error(`এই ডিপোজিট রিকোয়েস্টটি ইতিমধ্যেই ${fresh.status} হয়ে গেছে।`);
        }
        const amt = roundMoney(Number(fresh.amount));
        if (!Number.isFinite(amt) || amt <= 0) {
          throw new Error('অবৈধ ডিপোজিট পরিমাণ।');
        }
        const note = String(adminNote || '').slice(0, 240);
        tx.update(depRef, { status: newStatus, adminNote: note, updatedAt: serverTimestamp() });
        const txRef = doc(db, 'transactions', `DEP_${dep.id}`);
        if (newStatus === 'approved') {
          tx.update(doc(db, 'users', fresh.userId), {
            balance: increment(amt),
            updatedAt: serverTimestamp(),
          });
          tx.set(txRef, {
            userId: fresh.userId,
            ref: 'DEP-' + String(dep.id).slice(0, 8).toUpperCase(),
            title: `Deposit (${fresh.method} / ${fresh.channel})`,
            type: 'Deposit',
            amount: amt,
            status: 'approved',
            date: todayStr(),
            createdAt: serverTimestamp(),
          });
        } else {
          tx.set(txRef, {
            userId: fresh.userId,
            ref: 'DEP-' + String(dep.id).slice(0, 8).toUpperCase(),
            title: `Deposit Rejected (${fresh.method})${note ? ' - ' + note.slice(0, 60) : ''}`,
            type: 'Deposit',
            amount: amt,
            status: 'rejected',
            date: todayStr(),
            createdAt: serverTimestamp(),
          });
        }
        writeAuditLog(tx, `deposit_${newStatus}`, 'deposit', dep.id, `৳${amt} ${fresh.method} ${note}`.trim());
      });
    } catch (err) {
      if (err instanceof Error && !/permission-denied|Missing or insufficient permissions|unavailable/i.test(err.message)) {
        throw err;
      }
      handleFirestoreError(err, OperationType.UPDATE, path);
    }
  },

  async adminDeleteDeposit(id: string) {
    if (!liveState.isOwner) throw new Error('Owner permission required to delete financial records.');
    try {
      await deleteDoc(doc(db, 'deposits', id));
      await logAdminAction('deposit_delete', 'deposit', id);
    } catch (err) {
      handleFirestoreError(err, OperationType.DELETE, `deposits/${id}`);
    }
  },

  async adminReviewWithdrawal(w: any, newStatus: 'approved' | 'rejected', adminNote = '') {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    const path = `withdrawals/${w.id}`;
    try {
      await runTransaction(db, async (tx) => {
        const wdRef = doc(db, 'withdrawals', w.id);
        const wdSnap = await tx.get(wdRef);
        if (!wdSnap.exists()) throw new Error('Withdrawal request not found.');
        const fresh = wdSnap.data();
        if (fresh.status !== 'pending') {
          throw new Error(`এই উইথড্রয়াল রিকোয়েস্টটি ইতিমধ্যেই ${fresh.status} হয়ে গেছে।`);
        }
        const amt = roundMoney(Number(fresh.amount));
        if (!Number.isFinite(amt) || amt <= 0) {
          throw new Error('অবৈধ উইথড্রয়াল পরিমাণ।');
        }
        const userRef = doc(db, 'users', fresh.userId);
        const userSnap = await tx.get(userRef);
        if (!userSnap.exists()) throw new Error('User profile not found.');
        const userData = userSnap.data();
        const userBal = roundMoney(Number(userData?.balance ?? 0));
        const userHeld = roundMoney(Number(userData?.heldBalance ?? 0));
        const note = String(adminNote || '').slice(0, 240);
        const isHeldFlow = userHeld >= amt;
        if (newStatus === 'approved' && !isHeldFlow && userBal < amt) {
          throw new Error(`ইউজারের পর্যাপ্ত ব্যালেন্স নেই (Available: ৳ ${userBal.toFixed(2)}, Held: ৳ ${userHeld.toFixed(2)})`);
        }
        tx.update(wdRef, {
          status: newStatus,
          adminNote: note,
          updatedAt: serverTimestamp(),
        });
        const txRef = doc(db, 'transactions', `WD_${w.id}`);
        if (newStatus === 'approved') {
          if (isHeldFlow) {
            tx.update(userRef, {
              heldBalance: roundMoney(userHeld - amt),
              updatedAt: serverTimestamp(),
            });
          } else {
            tx.update(userRef, {
              balance: increment(-amt),
              updatedAt: serverTimestamp(),
            });
          }
          tx.set(txRef, {
            userId: fresh.userId,
            ref: 'WD-' + String(w.id).slice(0, 8).toUpperCase(),
            title: `Withdrawal (${fresh.method} ${fresh.walletNumber})`,
            type: 'Withdrawal',
            amount: -amt,
            status: 'approved',
            date: todayStr(),
            createdAt: serverTimestamp(),
          });
        } else {
          if (isHeldFlow) {
            tx.update(userRef, {
              heldBalance: roundMoney(userHeld - amt),
              balance: increment(amt),
              updatedAt: serverTimestamp(),
            });
          }
          tx.set(txRef, {
            userId: fresh.userId,
            ref: 'WD-' + String(w.id).slice(0, 8).toUpperCase(),
            title: `Withdrawal Rejected (${fresh.method})${isHeldFlow ? ' - Refunded' : ''}`,
            type: 'Withdrawal',
            amount: -amt,
            status: 'rejected',
            date: todayStr(),
            createdAt: serverTimestamp(),
          });
        }
        writeAuditLog(tx, `withdrawal_${newStatus}`, 'withdrawal', w.id, `৳${amt} ${fresh.method} ${note}`.trim());
      });
    } catch (err) {
      if (err instanceof Error && !/permission-denied|Missing or insufficient permissions|unavailable/i.test(err.message)) {
        throw err;
      }
      handleFirestoreError(err, OperationType.UPDATE, path);
    }
  },

  async adminDeleteWithdrawal(id: string) {
    if (!liveState.isOwner) throw new Error('Owner permission required to delete financial records.');
    try {
      await deleteDoc(doc(db, 'withdrawals', id));
      await logAdminAction('withdrawal_delete', 'withdrawal', id);
    } catch (err) {
      handleFirestoreError(err, OperationType.DELETE, `withdrawals/${id}`);
    }
  },

  async adminReviewReward(c: any, newStatus: 'approved' | 'rejected', adminNote = '') {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    const path = `rewardClaims/${c.id}`;
    try {
      await runTransaction(db, async (tx) => {
        const rwRef = doc(db, 'rewardClaims', c.id);
        const rwSnap = await tx.get(rwRef);
        if (!rwSnap.exists()) throw new Error('Reward claim not found.');
        const fresh = rwSnap.data();
        if (fresh.status !== 'pending') {
          throw new Error(`এই রিওয়ার্ড ক্লেমটি ইতিমধ্যেই ${fresh.status} হয়ে গেছে।`);
        }
        const userRef = doc(db, 'users', fresh.userId);
        const userSnap = await tx.get(userRef);
        if (!userSnap.exists()) throw new Error('User profile not found.');
        const uData = userSnap.data();
        let amt = Math.max(0, roundMoney(Number(fresh.amount) || 0));
        if (newStatus === 'approved' && fresh.claimType === 'daily') {
          const pCfgSnap = await tx.get(doc(db, 'config', 'platform'));
          const pCfg = pCfgSnap.exists() ? pCfgSnap.data() : null;
          if (pCfg && pCfg.dailyBonusEnabled === false) {
            throw new Error('দৈনিক বোনাস বর্তমানে বন্ধ রাখা হয়েছে—অনুমোদন করা যাচ্ছে না।');
          }
          const dayNum = parseInt(String(fresh.refKey).replace(/\D/g, ''), 10);
          const claimedDays: number[] = Array.isArray(uData.claimedDays) ? uData.claimedDays : [];
          if (dayNum >= 1 && dayNum <= 7 && claimedDays.includes(dayNum)) {
            throw new Error(`Day ${dayNum} বোনাস ইতিমধ্যেই অনুমোদিত ও ক্রেডিট করা হয়েছে।`);
          }
          if (pCfg && Array.isArray(pCfg.dailyBonusAmounts) && pCfg.dailyBonusAmounts.length >= 7 && dayNum >= 1 && dayNum <= 7) {
            amt = Math.max(0, roundMoney(Number(pCfg.dailyBonusAmounts[dayNum - 1]) || 0));
          }
        }
        const note = String(adminNote || '').slice(0, 240);
        tx.update(rwRef, {
          status: newStatus,
          adminNote: note,
          updatedAt: serverTimestamp(),
        });
        if (newStatus === 'approved') {
          const userPatch: Record<string, any> = { updatedAt: serverTimestamp() };
          if (amt > 0) userPatch.balance = increment(amt);
          if (fresh.claimType === 'daily') {
            const dayNum = parseInt(String(fresh.refKey).replace(/\D/g, ''), 10);
            if (dayNum >= 1 && dayNum <= 7) userPatch.claimedDays = arrayUnion(dayNum);
          }
          if (fresh.claimType === 'milestone') {
            const reqNum = parseInt(String(fresh.refKey).replace(/\D/g, ''), 10);
            if (reqNum > 0) userPatch.claimedMilestones = arrayUnion(reqNum);
          }
          if (fresh.claimType === 'vip-upgrade') {
            const targetLv = parseInt(String(fresh.refKey).replace(/\D/g, ''), 10);
            if (targetLv >= 1 && targetLv <= 20) userPatch.vipLevel = targetLv;
          }
          tx.update(userRef, userPatch);
          if (fresh.claimType === 'vip-upgrade') {
            const targetLv = parseInt(String(fresh.refKey).replace(/\D/g, ''), 10) || 1;
            tx.set(doc(db, 'vipHistory', `VIP_${c.id}`), {
              userId: fresh.userId,
              accountId: String(fresh.accountId || '').slice(0, 40),
              type: 'upgrade',
              fromLevel: Math.max(0, targetLv - 1),
              toLevel: targetLv,
              amount: amt,
              note: String(fresh.label || `Upgraded to VIP${targetLv}`).slice(0, 240),
              date: todayStr(),
              createdAt: serverTimestamp(),
            });
          }
          const txRef = doc(db, 'transactions', `RW_${c.id}`);
          tx.set(txRef, {
            userId: fresh.userId,
            ref: 'RW-' + String(c.id).slice(0, 8).toUpperCase(),
            title: String(fresh.label || 'Reward Claim').slice(0, 160),
            type: 'Reward',
            amount: amt,
            status: 'approved',
            date: todayStr(),
            createdAt: serverTimestamp(),
          });
        }
        writeAuditLog(tx, `reward_${newStatus}`, 'rewardClaim', c.id, `${fresh.claimType} ৳${amt} ${note}`.trim());
      });
    } catch (err) {
      if (err instanceof Error && !/permission-denied|Missing or insufficient permissions|unavailable/i.test(err.message)) {
        throw err;
      }
      handleFirestoreError(err, OperationType.UPDATE, path);
    }
  },

  async adminDeleteReward(id: string) {
    if (!liveState.isOwner) throw new Error('Owner permission required to delete reward records.');
    try {
      await deleteDoc(doc(db, 'rewardClaims', id));
      await logAdminAction('reward_delete', 'rewardClaim', id);
    } catch (err) {
      handleFirestoreError(err, OperationType.DELETE, `rewardClaims/${id}`);
    }
  },

  async adminReviewBonusClaim(c: any, newStatus: 'approved' | 'rejected', adminNote = '') {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    const path = `bonusClaims/${c.id}`;
    try {
      await runTransaction(db, async (tx) => {
        // ALL reads first
        const claimRef = doc(db, 'bonusClaims', c.id);
        const claimSnap = await tx.get(claimRef);
        if (!claimSnap.exists()) throw new Error('Bonus claim not found.');
        const fresh = claimSnap.data();
        if (fresh.status !== 'pending') {
          throw new Error(`এই বোনাস ক্লেমটি ইতিমধ্যেই ${fresh.status} হয়ে গেছে।`);
        }
        const campaignId = String(fresh.campaignId || 'bonus').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 48);
        const counterRef = doc(db, 'bonusCounters', campaignId);
        const counterSnap = await tx.get(counterRef);
        const cfgRef = doc(db, 'config', 'bonusPopup');
        const cfgSnap = await tx.get(cfgRef);

        const amt = Math.max(0, Number(fresh.amount) || 0);
        tx.update(claimRef, {
          status: newStatus,
          adminNote: String(adminNote || '').slice(0, 240),
          updatedAt: serverTimestamp(),
        });
        if (newStatus === 'approved') {
          const userRef = doc(db, 'users', fresh.userId);
          if (amt > 0) {
            tx.update(userRef, {
              balance: increment(amt),
              updatedAt: serverTimestamp(),
            });
          }
          const txRef = doc(db, 'transactions', `BP_${c.id}`);
          tx.set(txRef, {
            userId: fresh.userId,
            ref: 'BP-' + String(c.id).slice(0, 8).toUpperCase(),
            title: String(fresh.label || 'Bonus Popup Reward').slice(0, 160),
            type: 'Bonus',
            amount: amt,
            status: 'approved',
            date: todayStr(),
            createdAt: serverTimestamp(),
          });
          // Public anonymized winner summary (no PII/userId)
          const rawAcc = String(fresh.accountId || 'QQMEMBER');
          const masked = rawAcc.length >= 4
            ? rawAcc.slice(0, 2) + '****' + rawAcc.slice(-2)
            : 'QQ****' + rawAcc.slice(-1);
          const winRef = doc(db, 'bonusWinners', c.id);
          tx.set(winRef, {
            campaignId,
            displayMask: masked.slice(0, 32),
            amount: amt,
            createdAt: serverTimestamp(),
          });
          if (counterSnap.exists()) {
            tx.update(counterRef, {
              approvedCount: Math.max(0, Number(counterSnap.data().approvedCount || 0)) + 1,
              updatedAt: serverTimestamp(),
            });
          } else {
            tx.set(counterRef, {
              campaignId,
              reservedCount: 1,
              approvedCount: 1,
              updatedAt: serverTimestamp(),
            });
          }
          if (cfgSnap.exists() && String(cfgSnap.data().campaignId) === campaignId) {
            tx.update(cfgRef, {
              claimsCount: increment(1),
              updatedAt: serverTimestamp(),
            });
          }
        } else if (newStatus === 'rejected' && counterSnap.exists()) {
          // Release reserved slot back to campaign pool
          const curRes = Math.max(0, Number(counterSnap.data().reservedCount || 0));
          tx.update(counterRef, {
            reservedCount: Math.max(0, curRes - 1),
            updatedAt: serverTimestamp(),
          });
        }
        writeAuditLog(tx, `bonus_claim_${newStatus}`, 'bonusClaim', c.id, `${campaignId} ৳${amt} ${String(adminNote || '').slice(0, 120)}`.trim());
      });
    } catch (err) {
      if (err instanceof Error && !/permission-denied|Missing or insufficient permissions|unavailable/i.test(err.message)) {
        throw err;
      }
      handleFirestoreError(err, OperationType.UPDATE, path);
    }
  },

  async adminDeleteBonusClaim(id: string) {
    if (!liveState.isOwner) throw new Error('Owner permission required to delete bonus claims.');
    try {
      await runTransaction(db, async (tx) => {
        const claimRef = doc(db, 'bonusClaims', id);
        const claimSnap = await tx.get(claimRef);
        if (!claimSnap.exists()) return;
        const fresh = claimSnap.data();
        const campaignId = String(fresh.campaignId || '').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 48);
        let counterSnap = null;
        const counterRef = campaignId ? doc(db, 'bonusCounters', campaignId) : null;
        if (fresh.status === 'pending' && counterRef) {
          counterSnap = await tx.get(counterRef);
        }
        tx.delete(claimRef);
        if (fresh.status === 'pending' && counterRef && counterSnap && counterSnap.exists()) {
          const curRes = Math.max(0, Number(counterSnap.data().reservedCount || 0));
          tx.update(counterRef, {
            reservedCount: Math.max(0, curRes - 1),
            updatedAt: serverTimestamp(),
          });
        }
        writeAuditLog(tx, 'bonus_claim_delete', 'bonusClaim', id, campaignId);
      });
    } catch (err) {
      handleFirestoreError(err, OperationType.DELETE, `bonusClaims/${id}`);
    }
  },

  async adminSaveBonusPopupConfig(data: {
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
  }) {
    if (!liveState.isOwner) throw new Error('Owner permission required to edit bonus popup campaigns.');
    const campaignId = String(data.campaignId || 'christmas-red-packet-2026').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 48);
    if (!campaignId) throw new Error('সঠিক Campaign ID লিখুন (a-z, 0-9, -, _)');
    try {
      await runTransaction(db, async (tx) => {
        const cfgRef = doc(db, 'config', 'bonusPopup');
        const counterRef = doc(db, 'bonusCounters', campaignId);
        const cfgSnap = await tx.get(cfgRef);
        const counterSnap = await tx.get(counterRef);
        const sameCampaign = cfgSnap.exists() && String(cfgSnap.data().campaignId) === campaignId;
        const prevCount = sameCampaign ? Math.max(0, Number(cfgSnap.data().claimsCount || 0)) : 0;

        tx.set(
          cfgRef,
          {
            campaignId,
            bonusTitle: String(data.bonusTitle || 'ক্রিসমাস রেড প্যাকেট রেইন').trim().slice(0, 160),
            bonusSubtitle: String(data.bonusSubtitle || 'এক অত্যন্ত বিশেষ চমক!!').trim().slice(0, 160),
            endTimeMs: Math.max(0, Number(data.endTimeMs) || Date.now() + 7 * 86400000),
            rewardAmount: Math.max(0, Math.min(100000, Number(data.rewardAmount) || 0)),
            maxClaims: Math.max(0, Math.min(10000000, Math.floor(Number(data.maxClaims) || 0))),
            claimsCount: prevCount,
            enabled: Boolean(data.enabled),
            initialDelayMs: Math.max(0, Math.min(300000, Math.floor(Number(data.initialDelayMs) || 2500))),
            dismissCooldownMs: Math.max(1000, Math.min(86400000, Math.floor(Number(data.dismissCooldownMs) || 300000))),
            maxDismissals: Math.max(1, Math.min(10, Math.floor(Number(data.maxDismissals) || 3))),
            updatedAt: serverTimestamp(),
          },
          { merge: false },
        );

        if (!counterSnap.exists()) {
          tx.set(counterRef, {
            campaignId,
            reservedCount: prevCount,
            approvedCount: prevCount,
            updatedAt: serverTimestamp(),
          });
        }
        writeAuditLog(tx, 'bonus_popup_config_save', 'config', 'bonusPopup', `campaign=${campaignId} enabled=${Boolean(data.enabled)}`);
      });
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, 'config/bonusPopup');
    }
  },

  async adminUpdateUserBalance(userId: string, newBalance: number, reason = '') {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    const bal = roundMoney(Number(newBalance));
    if (!Number.isFinite(bal) || bal < 0 || bal > 100000000) {
      throw new Error('সঠিক ব্যালেন্স লিখুন (0 - 100,000,000)।');
    }
    try {
      await runTransaction(db, async (tx) => {
        const userRef = doc(db, 'users', userId);
        const uSnap = await tx.get(userRef);
        if (!uSnap.exists()) throw new Error('User profile not found.');
        const oldBal = roundMoney(Number(uSnap.data().balance ?? 0));
        tx.update(userRef, {
          balance: bal,
          updatedAt: serverTimestamp(),
        });
        writeAuditLog(tx, 'balance_edit', 'user', userId, `৳${oldBal} -> ৳${bal}. ${reason}`.trim());
      });
    } catch (err) {
      if (err instanceof Error && !/permission-denied|Missing or insufficient permissions|unavailable/i.test(err.message)) {
        throw err;
      }
      handleFirestoreError(err, OperationType.UPDATE, `users/${userId}`);
    }
  },

  async adminSetUserHoldStatus(
    userId: string,
    payload: { accountStatus: 'active' | 'hold' | 'suspended'; walletHold: boolean; withdrawBlocked: boolean; note?: string },
  ) {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    const status = payload.accountStatus === 'suspended' ? 'suspended' : payload.accountStatus === 'hold' ? 'hold' : 'active';
    try {
      const batch = writeBatch(db);
      batch.update(doc(db, 'users', userId), {
        accountStatus: status,
        walletHold: Boolean(payload.walletHold),
        withdrawBlocked: Boolean(payload.withdrawBlocked),
        updatedAt: serverTimestamp(),
      });
      writeAuditLog(
        batch,
        'user_hold_update',
        'user',
        userId,
        `status=${status} walletHold=${Boolean(payload.walletHold)} wdBlock=${Boolean(payload.withdrawBlocked)} ${payload.note || ''}`.trim(),
      );
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, `users/${userId}`);
    }
  },

  // CMS CRUD
  async adminAddPromo(data: { title: string; cat: string; desc: string; bannerUrl?: string }) {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    if (data.bannerUrl && !isSafeHttpUrl(data.bannerUrl) && !/^\/[a-zA-Z0-9._\-\/]+$/.test(String(data.bannerUrl).trim())) {
      throw new Error('Banner URL অবশ্যই http://, https:// অথবা লোকাল /assets পাথ হতে হবে।');
    }
    try {
      const ref = await addDoc(collection(db, 'promotions'), {
        title: data.title.trim().slice(0, 160),
        cat: data.cat.trim().slice(0, 40) || 'all',
        desc: data.desc.trim().slice(0, 1200),
        bannerUrl: (data.bannerUrl || '').trim().slice(0, 400),
        active: true,
        sortOrder: liveState.promotions.length + 1,
        createdAt: serverTimestamp(),
        updatedAt: serverTimestamp(),
      });
      await logAdminAction('promo_add', 'promotion', ref.id, data.title.trim().slice(0, 80));
    } catch (err) {
      handleFirestoreError(err, OperationType.CREATE, 'promotions');
    }
  },

  async adminDeletePromo(id: string) {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    try {
      await deleteDoc(doc(db, 'promotions', id));
      await logAdminAction('promo_delete', 'promotion', id);
    } catch (err) {
      handleFirestoreError(err, OperationType.DELETE, `promotions/${id}`);
    }
  },

  async adminAddNotification(data: { title: string; full: string }) {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    const d = todayStr().replace(/-/g, '/');
    try {
      const ref = await addDoc(collection(db, 'notifications'), {
        title: data.title.trim().slice(0, 160),
        date: d,
        full: data.full.trim().slice(0, 1500),
        active: true,
        createdAt: serverTimestamp(),
        updatedAt: serverTimestamp(),
      });
      await logAdminAction('notification_add', 'notification', ref.id, data.title.trim().slice(0, 80));
    } catch (err) {
      handleFirestoreError(err, OperationType.CREATE, 'notifications');
    }
  },

  async adminDeleteNotification(id: string) {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    try {
      await deleteDoc(doc(db, 'notifications', id));
      await logAdminAction('notification_delete', 'notification', id);
    } catch (err) {
      handleFirestoreError(err, OperationType.DELETE, `notifications/${id}`);
    }
  },

  async adminUpdateAppConfig(data: { marqueeText: string; latestNewsTitle: string; latestNewsBody: string }) {
    if (!liveState.isOwner) throw new Error('Owner permission required to update site configuration.');
    try {
      const batch = writeBatch(db);
      batch.set(
        doc(db, 'config', 'app'),
        {
          marqueeText: data.marqueeText.trim().slice(0, 300),
          latestNewsTitle: data.latestNewsTitle.trim().slice(0, 120),
          latestNewsBody: data.latestNewsBody.trim().slice(0, 1500),
          updatedAt: serverTimestamp(),
        },
        { merge: true },
      );
      writeAuditLog(batch, 'app_config_save', 'config', 'app');
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, 'config/app');
    }
  },

  async adminSeedStarterCms() {
    if (!liveState.isOwner) throw new Error('Owner permission required to seed starter CMS data.');
    const batch = writeBatch(db);
    const promos = [
      {
        id: 'starter-p1',
        cat: 'christmas',
        title: '🎄 QQKK ২০২৬ ক্রিসমাস সুপার উৎসব',
        bannerUrl: '/src/assets/images/promo_christmas_qqkk_1797700247759.jpg',
        bannerHt: 178,
        desc: 'প্রতিদিন সাইন-ইন করুন এবং ক্রিসমাস গোল্ডেন এগ ভেঙে পান আকর্ষণীয় পুরস্কার। ইভেন্টের সময়কাল: ডিসেম্বর ২০২৬।',
        sortOrder: 1,
      },
      {
        id: 'starter-p2',
        cat: 'lottery',
        title: '🎉 জিতুন স্বর্ণ, গহনা ও ৭৭৭৭ টাকা!',
        bannerUrl: '/src/assets/images/promo_lottery_qqkk_fixed_1797756030355.jpg',
        bannerHt: 178,
        desc: 'স্বর্ণের বার, গহনা এবং ৭৭৭৭ টাকা নগদ পুরস্কার সহ ভাগ্যবান লটারি শুরু হয়েছে!',
        sortOrder: 2,
      },
      {
        id: 'starter-p3',
        cat: 'recharge',
        title: 'প্রতিদিন রিচার্জ করলেই নিশ্চয়ই মজা ও পুরস্কার!',
        bannerUrl: '/src/assets/images/promo_recharge_qqkk_1797700249128.jpg',
        bannerHt: 146,
        desc: 'দৈনিক প্রথম রিচার্জে বিশেষ বোনাস রিওয়ার্ড পান। ন্যূনতম ডিপোজিট ৳ ১০০।',
        sortOrder: 3,
      },
    ];
    for (const p of promos) {
      batch.set(doc(db, 'promotions', p.id), {
        title: p.title,
        cat: p.cat,
        bannerUrl: p.bannerUrl,
        bannerHt: p.bannerHt,
        desc: p.desc,
        active: true,
        sortOrder: p.sortOrder,
        createdAt: serverTimestamp(),
        updatedAt: serverTimestamp(),
      });
    }
    const notifs = [
      {
        id: 'starter-n1',
        title: 'ক্রিসমাস সোনার ডিম ভাঙুন, পুরস্কার জিতুন!',
        date: '2026/12/10',
        full: 'প্রতিদিন সাইন-ইন করে ফ্রি হ্যামার সংগ্রহ করুন এবং বড় উপহারের সম্ভাবনা উপভোগ করুন।',
      },
      {
        id: 'starter-n2',
        title: '🎁 প্রতিদিন রিচার্জে নিশ্চিত বোনাস!',
        date: '2026/01/01',
        full: 'প্রতিদিন ন্যূনতম ৳১০০ রিচার্জ করলে অতিরিক্ত বোনাস রিওয়ার্ডস প্রযোজ্য হতে পারে।',
      },
    ];
    for (const n of notifs) {
      batch.set(doc(db, 'notifications', n.id), {
        title: n.title,
        date: n.date,
        full: n.full,
        active: true,
        createdAt: serverTimestamp(),
        updatedAt: serverTimestamp(),
      });
    }
    const vouchers = [
      {
        id: 'starter-v1',
        color: 'linear-gradient(135deg,#f87171,#ea580c)',
        type: 'Temu Coupon',
        date: '2026.12.22',
        title: '🎁! ৫৭৭ টাকা পর্যন্ত বিশেষ পুরস্কার!!',
        shortTitle: '🎁! ৫৭৭ টাকা পর্যন্ত বিশেষ...',
        secs: 2 * 86400 + 22 * 3600 + 43 * 60,
        desc: '৫৭৭ টাকা পর্যন্ত বিশেষ পুরস্কার ভাউচার। ক্লেম রিকোয়েস্ট অ্যাডমিন কর্তৃক যাচাই করা হবে।',
      },
      {
        id: 'starter-v2',
        color: 'linear-gradient(135deg,#4ade80,#10b981)',
        type: 'Fruit Slot Voucher',
        date: '2026.12.19',
        title: 'ফ্রুট মেশিন লটারিতে জয় দ্বিগুণ করুন।',
        shortTitle: 'ফ্রুট মেশিন লটারিতে জয় দ্বিগুণ করুন।',
        secs: 1 * 3600 + 22 * 60,
        desc: 'ফ্রুট মেশিন লটারিতে বিশেষ দ্বিগুণ জয় ভাউচার।',
      },
    ];
    for (const v of vouchers) {
      batch.set(doc(db, 'vouchers', v.id), {
        type: v.type,
        title: v.title,
        shortTitle: v.shortTitle,
        date: v.date,
        color: v.color,
        desc: v.desc,
        secs: v.secs,
        active: true,
        createdAt: serverTimestamp(),
        updatedAt: serverTimestamp(),
      });
    }
    batch.set(doc(db, 'config', 'bonusPopup'), {
      campaignId: 'christmas-red-packet-2026',
      bonusTitle: '🎄 ক্রিসমাস রেড প্যাকেট রেইন',
      bonusSubtitle: '🎯 এক অত্যন্ত বিশেষ চমক!!',
      endTimeMs: Date.now() + 7 * 86400000,
      rewardAmount: 27,
      maxClaims: 100,
      claimsCount: 0,
      enabled: true,
      initialDelayMs: 2500,
      dismissCooldownMs: 300000,
      maxDismissals: 3,
      updatedAt: serverTimestamp(),
    });
    batch.set(doc(db, 'bonusCounters', 'christmas-red-packet-2026'), {
      campaignId: 'christmas-red-packet-2026',
      reservedCount: 0,
      approvedCount: 0,
      updatedAt: serverTimestamp(),
    });
    try {
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, 'promotions/notifications/vouchers/config/bonusCounters');
    }
  },

  // ===== NEW ACCOUNT, PASSWORD, VIP & SUPPORT CHAT METHODS =====
  async updateMyAccountProfile(payload: {
    withdrawName: string;
    birthday: string;
    idNumber: string;
    email: string;
    countryCode: string;
    phone: string;
  }) {
    const uid = auth.currentUser?.uid;
    if (!uid) throw new Error('প্রথমে লগইন করুন।');
    const withdrawName = String(payload.withdrawName || '').trim().slice(0, 80);
    const birthday = String(payload.birthday || '').trim().slice(0, 20);
    const idNumber = String(payload.idNumber || '').trim().slice(0, 40);
    const email = String(payload.email || '').trim().slice(0, 120);
    const countryCode = String(payload.countryCode || '+880').trim().slice(0, 10);
    const phone = String(payload.phone || '').trim().slice(0, 32);

    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      throw new Error('সঠিক ইমেইল অ্যাড্রেস লিখুন।');
    }
    if (phone && !/^\d{6,15}$/.test(phone.replace(/\s+/g, ''))) {
      throw new Error('সঠিক ফোন নম্বর লিখুন (শুধু সংখ্যা)।');
    }

    const privPath = `users/${uid}/private/info`;
    const userPath = `users/${uid}`;
    const existingFlags = liveState.profile?.securityFlags || {
      personal: false,
      ewallet: false,
      loginPwd: true,
      txPwd: false,
      phone: false,
    };
    const nextFlags = {
      ...existingFlags,
      personal: Boolean(withdrawName || liveState.privateInfo?.realName),
    };
    const privPatch: Record<string, any> = {
      withdrawName,
      realName: withdrawName || String(liveState.privateInfo?.realName || '').slice(0, 80),
      birthday,
      idNumber,
      email,
      countryCode,
      phone,
      updatedAt: serverTimestamp(),
    };
    const userPatch: Record<string, any> = {
      securityFlags: nextFlags,
      updatedAt: serverTimestamp(),
    };
    if (withdrawName) {
      userPatch.displayName = withdrawName;
    }

    try {
      const batch = writeBatch(db);
      batch.update(doc(db, privPath), privPatch);
      batch.update(doc(db, userPath), userPatch);
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, privPath);
    }
  },

  async changeLoginPassword(newPassword: string) {
    const user = auth.currentUser;
    if (!user) throw new Error('প্রথমে লগইন করুন।');
    const pwd = String(newPassword || '');
    if (!/^[A-Za-z0-9]{6,16}$/.test(pwd)) {
      throw new Error('পাসওয়ার্ড অবশ্যই ৬-১৬ অক্ষর বা সংখ্যার হতে হবে (কোনো বিশেষ চিহ্ন নয়)।');
    }
    const providers = (user.providerData || []).map((p) => p.providerId);
    if (!providers.includes('password')) {
      throw new Error('আপনি Google অ্যাকাউন্ট দিয়ে লগইন করেছেন। অনুগ্রহ করে আপনার Google অ্যাকাউন্ট সেটিংস থেকে পাসওয়ার্ড পরিবর্তন করুন।');
    }
    try {
      await updatePassword(user, pwd);
    } catch (err: any) {
      const code = String(err?.code || '');
      if (code === 'auth/requires-recent-login') {
        throw new Error('নিরাপত্তার জন্য একবার লগআউট করে আবার লগইন করুন, তারপর পাসওয়ার্ড পরিবর্তন করুন।');
      }
      throw new Error(formatUserFriendlyError(err));
    }
  },

  async setWithdrawalPassword(newPassword: string) {
    const uid = auth.currentUser?.uid;
    if (!uid) throw new Error('প্রথমে লগইন করুন।');
    const pwd = String(newPassword || '');
    if (!/^[A-Za-z0-9]{6,16}$/.test(pwd)) {
      throw new Error('পাসওয়ার্ড অবশ্যই ৬-১৬ অক্ষর বা সংখ্যার হতে হবে (কোনো বিশেষ চিহ্ন নয়)।');
    }
    const { hash, salt } = await hashFundPassword(pwd);
    const privPath = `users/${uid}/private/info`;
    const userPath = `users/${uid}`;
    const existingFlags = liveState.profile?.securityFlags || {
      personal: false,
      ewallet: false,
      loginPwd: true,
      txPwd: false,
      phone: false,
    };
    try {
      const batch = writeBatch(db);
      batch.update(doc(db, privPath), {
        txPinSet: true,
        txPwdHash: hash,
        txPwdSalt: salt,
        updatedAt: serverTimestamp(),
      });
      batch.update(doc(db, userPath), {
        securityFlags: { ...existingFlags, txPwd: true },
        updatedAt: serverTimestamp(),
      });
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, privPath);
    }
  },

  async verifyWithdrawalPassword(password: string): Promise<boolean> {
    const priv = liveState.privateInfo;
    if (!priv || !priv.txPinSet) return false;
    // Legacy accounts that set txPinSet before hashing existed must re-set via Set New Password
    if (!priv.txPwdHash || !priv.txPwdSalt) return false;
    const { hash } = await hashFundPassword(String(password || ''), String(priv.txPwdSalt));
    return hash === String(priv.txPwdHash);
  },

  async sendSupportMessage(text: string) {
    const uid = auth.currentUser?.uid;
    if (!uid) throw new Error('মেসেজ পাঠাতে প্রথমে লগইন করুন।');
    const clean = String(text || '').trim().slice(0, 1000);
    if (!clean) throw new Error('অনুগ্রহ করে একটি মেসেজ লিখুন।');
    const accountId = String(liveState.profile?.accountId || makeAccountId(uid)).slice(0, 40);
    const displayName = String(liveState.profile?.displayName || accountId).slice(0, 80);
    const threadRef = doc(db, 'supportChats', uid);
    const msgRef = doc(collection(db, 'supportChats', uid, 'messages'));
    try {
      const batch = writeBatch(db);
      batch.set(threadRef, {
        userId: uid,
        accountId,
        displayName,
        lastMessage: clean.slice(0, 300),
        lastSenderRole: 'user',
        unreadForAdmin: true,
        unreadForUser: false,
        updatedAt: serverTimestamp(),
      });
      batch.set(msgRef, {
        senderId: uid,
        senderRole: 'user',
        senderName: displayName,
        text: clean,
        createdAt: serverTimestamp(),
      });
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, `supportChats/${uid}`);
    }
  },

  async markSupportReadForUser() {
    const uid = auth.currentUser?.uid;
    if (!uid || !liveState.mySupportThread?.unreadForUser) return;
    try {
      await updateDoc(doc(db, 'supportChats', uid), {
        unreadForUser: false,
        updatedAt: serverTimestamp(),
      });
    } catch (err) {
      console.warn('markSupportReadForUser error:', err);
    }
  },

  async requestVipUpgrade(targetLevel: number, label: string) {
    const uid = auth.currentUser?.uid;
    if (!uid) throw new Error('প্রথমে লগইন করুন।');
    const lv = Math.max(1, Math.min(20, Math.floor(Number(targetLevel) || 1)));
    return this.createRewardClaim({
      claimType: 'vip-upgrade',
      refKey: `vip-${lv}`,
      label: String(label || `VIP${lv} Upgrade Request`).slice(0, 120),
      amount: 0,
    });
  },

  // ===== ADMIN EXTENDED ACTIONS =====
  async adminSavePlatformConfig(data: {
    supportName?: string;
    supportOnline?: boolean;
    supportGreeting?: string;
    supportTelegramLabel?: string;
    supportUrl?: string;
    telegramUrl?: string;
    appDownloadUrl?: string;
    iosDownloadUrl?: string;
    helpCenterBody?: string;
    announcementBody?: string;
    nagadNumber?: string;
    bkashNumber?: string;
    rocketNumber?: string;
    nagadEnabled?: boolean;
    bkashEnabled?: boolean;
    rocketEnabled?: boolean;
    dailyBonusEnabled?: boolean;
    dailyBonusAmounts?: number[];
    dailyBonusRules?: string;
    dailyBonusTimezone?: string;
    dailyBonusResetHour?: number;
    dailyBonusWindowStart?: string;
    dailyBonusWindowEnd?: string;
    dailyBonusCooldownHours?: number;
    dailyBonusMinDeposit?: number;
    dailyBonusMinVipLevel?: number;
    dailyBonusEligibleScope?: 'all_active' | 'deposited' | 'vip_min';
    defaultLanguage?: 'en' | 'bn';
    supportedLanguages?: string[];
    maintenanceMode?: boolean;
    maintenanceMessage?: string;
  }) {
    if (!liveState.isOwner) throw new Error('Owner permission required to modify platform & payment settings.');
    for (const [k, v] of [
      ['supportUrl', data.supportUrl],
      ['telegramUrl', data.telegramUrl],
      ['appDownloadUrl', data.appDownloadUrl],
      ['iosDownloadUrl', data.iosDownloadUrl],
    ] as const) {
      if (v && !isSafeHttpUrl(v)) {
        throw new Error(`${k} অবশ্যই http:// অথবা https:// দিয়ে শুরু হতে হবে।`);
      }
    }
    const safeDailyAmts = Array.isArray(data.dailyBonusAmounts)
      ? data.dailyBonusAmounts.slice(0, 7).map((n) => Math.max(0, roundMoney(Number(n) || 0)))
      : undefined;
    const scopeVal = data.dailyBonusEligibleScope === 'deposited' || data.dailyBonusEligibleScope === 'vip_min'
      ? data.dailyBonusEligibleScope
      : 'all_active';
    try {
      const batch = writeBatch(db);
      const payload: Record<string, any> = {
        supportName: String(data.supportName || 'QQKK Support').trim().slice(0, 80),
        supportOnline: Boolean(data.supportOnline ?? true),
        supportGreeting: String(data.supportGreeting || '').trim().slice(0, 600),
        supportTelegramLabel: String(data.supportTelegramLabel || 'QQKK Official').trim().slice(0, 80),
        supportUrl: String(data.supportUrl || '').trim().slice(0, 400),
        telegramUrl: String(data.telegramUrl || '').trim().slice(0, 400),
        appDownloadUrl: String(data.appDownloadUrl || '').trim().slice(0, 400),
        iosDownloadUrl: String(data.iosDownloadUrl || '').trim().slice(0, 400),
        helpCenterBody: String(data.helpCenterBody || '').trim().slice(0, 2000),
        announcementBody: String(data.announcementBody || '').trim().slice(0, 2000),
        nagadNumber: String(data.nagadNumber || '').trim().slice(0, 32),
        bkashNumber: String(data.bkashNumber || '').trim().slice(0, 32),
        rocketNumber: String(data.rocketNumber || '').trim().slice(0, 32),
        nagadEnabled: data.nagadEnabled !== false,
        bkashEnabled: data.bkashEnabled !== false,
        rocketEnabled: data.rocketEnabled !== false,
        dailyBonusEnabled: data.dailyBonusEnabled !== false,
        dailyBonusRules: String(data.dailyBonusRules || '').trim().slice(0, 1500),
        dailyBonusTimezone: String(data.dailyBonusTimezone || 'Asia/Dhaka').trim().slice(0, 64),
        dailyBonusResetHour: Math.max(0, Math.min(23, Math.floor(Number(data.dailyBonusResetHour) || 0))),
        dailyBonusWindowStart: String(data.dailyBonusWindowStart || '').trim().slice(0, 8),
        dailyBonusWindowEnd: String(data.dailyBonusWindowEnd || '').trim().slice(0, 8),
        dailyBonusCooldownHours: Math.max(0, Math.min(168, Math.floor(Number(data.dailyBonusCooldownHours) || 0))),
        dailyBonusMinDeposit: Math.max(0, roundMoney(Number(data.dailyBonusMinDeposit) || 0)),
        dailyBonusMinVipLevel: Math.max(0, Math.min(20, Math.floor(Number(data.dailyBonusMinVipLevel) || 0))),
        dailyBonusEligibleScope: scopeVal,
        defaultLanguage: data.defaultLanguage === 'bn' ? 'bn' : 'en',
        supportedLanguages: Array.isArray(data.supportedLanguages) && data.supportedLanguages.length
          ? data.supportedLanguages.slice(0, 10).map((x) => String(x))
          : ['en', 'bn'],
        maintenanceMode: Boolean(data.maintenanceMode),
        maintenanceMessage: String(data.maintenanceMessage || '').trim().slice(0, 500),
        updatedAt: serverTimestamp(),
      };
      if (safeDailyAmts && safeDailyAmts.length) payload.dailyBonusAmounts = safeDailyAmts;
      batch.set(doc(db, 'config', 'platform'), payload, { merge: true });
      writeAuditLog(batch, 'platform_config_save', 'config', 'platform');
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, 'config/platform');
    }
  },

  async adminSaveVipConfig(data: {
    enabled: boolean;
    rulesText: string;
    unlockPeriodDays: number;
    levels: Array<{ level: number; name: string; minDeposit: number; minBet: number; salaryAmount: number }>;
  }) {
    if (!liveState.isOwner) throw new Error('Owner permission required to modify VIP configuration.');
    const safeLevels = (Array.isArray(data.levels) ? data.levels : [])
      .slice(0, 15)
      .map((l, idx) => ({
        level: Math.max(1, Math.min(20, Math.floor(Number(l.level ?? idx + 1)))),
        name: String(l.name || `VIP${idx + 1}`).trim().slice(0, 24),
        minDeposit: Math.max(0, Number(l.minDeposit) || 0),
        minBet: Math.max(0, Number(l.minBet) || 0),
        salaryAmount: Math.max(0, Number(l.salaryAmount) || 0),
      }));
    try {
      const batch = writeBatch(db);
      batch.set(
        doc(db, 'config', 'vip'),
        {
          enabled: Boolean(data.enabled),
          rulesText: String(data.rulesText || '').trim().slice(0, 2500),
          unlockPeriodDays: Math.max(0, Math.min(365, Math.floor(Number(data.unlockPeriodDays) || 0))),
          levels: safeLevels,
          updatedAt: serverTimestamp(),
        },
        { merge: false },
      );
      writeAuditLog(batch, 'vip_config_save', 'config', 'vip', `levels=${safeLevels.length} enabled=${Boolean(data.enabled)}`);
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, 'config/vip');
    }
  },

  async adminSaveReferralConfig(data: {
    enabled: boolean;
    inviteRewardAmount: number;
    depositRebatePct: number;
    bettingRebatePct: number;
    minValidDeposit: number;
    updateIntervalMinutes: number;
    rulesText: string;
  }) {
    if (!liveState.isOwner) throw new Error('Owner permission required to modify Referral configuration.');
    try {
      const batch = writeBatch(db);
      batch.set(
        doc(db, 'config', 'referral'),
        {
          enabled: Boolean(data.enabled),
          inviteRewardAmount: Math.max(0, Math.min(100000, Number(data.inviteRewardAmount) || 0)),
          depositRebatePct: Math.max(0, Math.min(100, Number(data.depositRebatePct) || 0)),
          bettingRebatePct: Math.max(0, Math.min(100, Number(data.bettingRebatePct) || 0)),
          minValidDeposit: Math.max(0, Math.min(1000000, Number(data.minValidDeposit) || 0)),
          updateIntervalMinutes: Math.max(1, Math.min(1440, Math.floor(Number(data.updateIntervalMinutes) || 10))),
          rulesText: String(data.rulesText || '').trim().slice(0, 2000),
          updatedAt: serverTimestamp(),
        },
        { merge: false },
      );
      writeAuditLog(batch, 'referral_config_save', 'config', 'referral', `enabled=${Boolean(data.enabled)}`);
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, 'config/referral');
    }
  },

  async submitJackpotClaim() {
    const user = liveState.user;
    const p = liveState.profile;
    const cfg = liveState.jackpotConfig;
    if (!user || !p) throw new Error('Please sign in first to submit a Jackpot claim.');
    if (!cfg || !cfg.enabled) throw new Error('Jackpot campaign is currently disabled by Admin.');
    if (cfg.claimMode !== 'manual_review') throw new Error('Reward claiming is currently disabled for this campaign.');
    const reward = Math.max(0, Number(cfg.rewardAmount) || 0);
    if (reward <= 0) throw new Error('No claimable reward amount is configured by Admin.');
    if ((p.accountStatus || 'active') !== 'active') throw new Error('Your account is restricted and cannot claim.');
    const nowMs = Date.now();
    if (Number(cfg.startsAtMs) > 0 && nowMs < Number(cfg.startsAtMs)) throw new Error('This Jackpot campaign has not started yet.');
    if (Number(cfg.endsAtMs) > 0 && nowMs > Number(cfg.endsAtMs)) throw new Error('This Jackpot campaign has ended.');
    const totalDeposit = liveState.myDeposits
      .filter((d) => d.status === 'approved')
      .reduce((sum, d) => sum + (Number(d.amount) || 0), 0);
    const totalBet = liveState.myBettingRecords.reduce((sum, b) => sum + (Number(b.betAmount) || 0), 0);
    const vipLevel = Number(p.vipLevel ?? 0);
    if (totalDeposit < Number(cfg.minDeposit || 0)) {
      throw new Error(`Requires at least BDT ${Number(cfg.minDeposit).toFixed(2)} in approved deposits.`);
    }
    if (totalBet < Number(cfg.minBet || 0)) {
      throw new Error(`Requires at least BDT ${Number(cfg.minBet).toFixed(2)} in verified betting total.`);
    }
    if (vipLevel < Number(cfg.minVipLevel || 0)) {
      throw new Error(`Requires VIP${Number(cfg.minVipLevel)} or higher.`);
    }
    const campaignId = String(cfg.campaignId || '').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 64);
    if (!campaignId) throw new Error('Invalid Jackpot campaign ID.');
    const claimId = `${campaignId}_${user.uid}`;
    const claimRef = doc(db, 'jackpotClaims', claimId);
    try {
      await runTransaction(db, async (tx) => {
        const existing = await tx.get(claimRef);
        if (existing.exists()) {
          throw new Error('You have already submitted a claim for this Jackpot campaign.');
        }
        tx.set(claimRef, {
          userId: user.uid,
          accountId: String(p.accountId || user.uid.slice(0, 10)).slice(0, 40),
          campaignId,
          campaignTitle: String(cfg.title || 'JACKPOT').slice(0, 80),
          amount: reward,
          snapshotDeposit: Math.max(0, totalDeposit),
          snapshotBet: Math.max(0, totalBet),
          snapshotVip: Math.max(0, Math.min(20, Math.floor(vipLevel))),
          status: 'pending',
          adminNote: '',
          createdAt: serverTimestamp(),
          updatedAt: serverTimestamp(),
        });
      });
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, `jackpotClaims/${claimId}`);
    }
  },

  async adminSaveJackpotConfig(data: {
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
  }) {
    if (!liveState.isOwner) throw new Error('Owner permission required to modify Jackpot configuration.');
    const cleanCampaignId = String(data.campaignId || 'qqkk-jackpot-default').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 64) || 'qqkk-jackpot-default';
    try {
      const batch = writeBatch(db);
      batch.set(
        doc(db, 'config', 'jackpot'),
        {
          enabled: Boolean(data.enabled),
          title: String(data.title || 'JACKPOT').trim().slice(0, 80) || 'JACKPOT',
          campaignId: cleanCampaignId,
          logoUrl: String(data.logoUrl || '/assets/images/jackpot/jackpot_logo.svg').trim().slice(0, 400),
          bannerUrl: String(data.bannerUrl || '').trim().slice(0, 400),
          description: String(data.description || '').trim().slice(0, 1000),
          rulesText: String(data.rulesText || '').trim().slice(0, 2500),
          prizePoolDisplay: String(data.prizePoolDisplay || '').trim().slice(0, 48),
          rewardAmount: Math.max(0, Math.min(1000000, Number(data.rewardAmount) || 0)),
          minDeposit: Math.max(0, Math.min(100000000, Number(data.minDeposit) || 0)),
          minBet: Math.max(0, Math.min(100000000, Number(data.minBet) || 0)),
          minVipLevel: Math.max(0, Math.min(20, Math.floor(Number(data.minVipLevel) || 0))),
          maxClaims: Math.max(0, Math.min(10000000, Math.floor(Number(data.maxClaims) || 0))),
          startsAtMs: Math.max(0, Math.floor(Number(data.startsAtMs) || 0)),
          endsAtMs: Math.max(0, Math.floor(Number(data.endsAtMs) || 0)),
          claimMode: data.claimMode === 'disabled' ? 'disabled' : 'manual_review',
          updatedAt: serverTimestamp(),
        },
        { merge: false },
      );
      writeAuditLog(batch, 'jackpot_config_save', 'config', 'jackpot', `campaign=${cleanCampaignId} enabled=${Boolean(data.enabled)}`);
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, 'config/jackpot');
    }
  },

  async adminSaveDemoGamesConfig(gamesMap: Record<string, Record<string, any>>) {
    if (!liveState.isOwner) throw new Error('Owner permission required to modify Demo Games settings.');
    const cleanMap: Record<string, Record<string, any>> = {};
    Object.entries(gamesMap || {}).forEach(([slug, cfg]) => {
      const k = String(slug || '').toLowerCase().replace(/[^a-z0-9-]/g, '').slice(0, 64);
      if (!k || !cfg || typeof cfg !== 'object') return;
      const minB = Math.max(1, Math.min(100000, Math.floor(Number(cfg.minBet) || 10)));
      const maxB = Math.max(minB, Math.min(500000, Math.floor(Number(cfg.maxBet) || 500)));
      const url = String(cfg.demoLaunchUrl || '').trim().slice(0, 400);
      const profileRaw = String(cfg.rtpProfile || 'standard');
      const rtpProfile = profileRaw === 'balanced' || profileRaw === 'high_vol' ? profileRaw : 'standard';
      const theoRaw = Number(cfg.theoreticalRtp);
      const theoreticalRtp = Number.isFinite(theoRaw) ? Math.max(90, Math.min(98, Math.round(theoRaw * 10) / 10)) : 96;
      cleanMap[k] = {
        isActive: cfg.isActive !== false,
        demoEnabled: cfg.demoEnabled !== false,
        maintenanceMode: Boolean(cfg.maintenanceMode),
        minBet: minB,
        maxBet: maxB,
        rtpProfile,
        theoreticalRtp,
        description: String(cfg.description || '').trim().slice(0, 300),
        demoMode: cfg.demoMode === 'official_url' && /^https:\/\/[^\s]+$/i.test(url) ? 'official_url' : 'original_demo',
        demoLaunchUrl: /^https:\/\/[^\s]+$/i.test(url) ? url : '',
      };
    });
    try {
      const batch = writeBatch(db);
      batch.set(doc(db, 'config', 'demoGames'), { games: cleanMap, updatedAt: serverTimestamp() }, { merge: false });
      writeAuditLog(batch, 'demo_games_config_save', 'config', 'demoGames', `count=${Object.keys(cleanMap).length}`);
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, 'config/demoGames');
    }
  },

  // ===== ATOMIC TWO-PHASE CLOUD GAME WALLET & BETTING ENGINE (PTS — isolated from real BDT balance) =====
  async ensureGameWallet(explicitUid?: string) {
    const uid = explicitUid || auth.currentUser?.uid;
    if (!uid) throw new Error('প্রথমে লগইন করুন।');
    const walletRef = doc(db, 'gameWallets', uid);
    try {
      return await runTransaction(db, async (tx) => {
        const snap = await tx.get(walletRef);
        if (snap.exists()) {
          return { id: snap.id, ...snap.data() } as Record<string, any>;
        }
        const initial = {
          userId: uid,
          accountId: String(liveState.profile?.accountId || makeAccountId(uid)).slice(0, 40),
          balance: 0,
          totalWagered: 0,
          totalWon: 0,
          totalRounds: 0,
          lastBetId: '',
          lastBetAction: 'init',
          createdAt: serverTimestamp(),
          updatedAt: serverTimestamp(),
        };
        tx.set(walletRef, initial);
        return { id: uid, ...initial, balance: 0 };
      });
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, `gameWallets/${uid}`);
      throw err;
    }
  },

  async placeGameBet(input: {
    betId: string;
    slug: string;
    title: string;
    provider: string;
    betAmount: number;
    clientSeed?: string;
  }) {
    const uid = auth.currentUser?.uid;
    if (!uid) return { ok: false, error: 'Please sign in to place cloud-synced bets.' };
    if (liveState.platformConfig?.maintenanceMode) {
      return { ok: false, error: liveState.platformConfig?.maintenanceMessage || 'Site is currently under maintenance.' };
    }
    const acctStatus = String(liveState.profile?.accountStatus || 'active');
    if (acctStatus === 'suspended') return { ok: false, error: 'Account suspended. Betting is disabled.' };
    if (liveState.profile?.walletHold) return { ok: false, error: 'Wallet is temporarily on hold by Admin.' };

    const slug = String(input.slug || '').toLowerCase().replace(/[^a-z0-9-]/g, '').slice(0, 64);
    const gameOv = (liveState.demoGamesConfig?.games && liveState.demoGamesConfig.games[slug]) || {};
    if (gameOv.isActive === false) return { ok: false, error: 'This game is currently disabled by Admin.' };
    if (gameOv.maintenanceMode) return { ok: false, error: 'This game is currently in maintenance mode.' };

    const minBet = Math.max(1, Number(gameOv.minBet || 1));
    const maxBet = Math.max(minBet, Number(gameOv.maxBet || 500000));
    const betAmount = roundMoney(Number(input.betAmount));
    if (!slug || !Number.isFinite(betAmount) || betAmount < 1 || betAmount > 500000) {
      return { ok: false, error: 'Invalid bet amount.' };
    }
    if (betAmount < minBet || betAmount > maxBet) {
      return { ok: false, error: `Bet must be between ${minBet} and ${maxBet} PTS.` };
    }
    const cleanBetId = String(input.betId || '').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 96);
    if (cleanBetId.length < 4) return { ok: false, error: 'Invalid bet reference ID.' };

    await this.ensureGameWallet(uid);
    const walletRef = doc(db, 'gameWallets', uid);
    const betRef = doc(db, 'gameBets', cleanBetId);
    const accountId = String(liveState.profile?.accountId || makeAccountId(uid)).slice(0, 40);
    const gameTitle = String(input.title || slug).slice(0, 80);
    const provider = String(input.provider || 'QQKK').slice(0, 40);
    const clientSeed = String(input.clientSeed || '').slice(0, 80);

    try {
      return await runTransaction(db, async (tx) => {
        const [wSnap, bSnap] = await Promise.all([tx.get(walletRef), tx.get(betRef)]);
        if (bSnap.exists()) {
          return { ok: false, duplicate: true, error: 'Duplicate bet request blocked.' };
        }
        if (!wSnap.exists()) return { ok: false, error: 'Game wallet not initialized.' };
        const w = wSnap.data();
        const oldBal = roundMoney(Number(w.balance ?? 0));
        if (betAmount > oldBal) {
          return { ok: false, error: 'Insufficient balance. Lower your bet or check your Game Wallet PTS.' };
        }
        const newBal = roundMoney(oldBal - betAmount);
        const newWagered = roundMoney(Number(w.totalWagered ?? 0) + betAmount);
        tx.update(walletRef, {
          balance: newBal,
          totalWagered: newWagered,
          lastBetId: cleanBetId,
          lastBetAction: 'place',
          updatedAt: serverTimestamp(),
        });
        tx.set(betRef, {
          userId: uid,
          accountId,
          gameSlug: slug,
          gameTitle,
          provider,
          betAmount,
          multiplier: 0,
          payout: 0,
          net: roundMoney(-betAmount),
          balanceBefore: oldBal,
          balanceAfter: newBal,
          status: 'pending',
          outcomeLabel: 'Round in progress',
          clientSeed,
          roundHash: '',
          createdAt: serverTimestamp(),
          updatedAt: serverTimestamp(),
        });
        return { ok: true, betId: cleanBetId, balance: newBal, betAmount };
      });
    } catch (err) {
      console.error('placeGameBet error:', err);
      return { ok: false, error: formatUserFriendlyError(err) };
    }
  },

  async settleGameBet(input: {
    betId: string;
    multiplier: number;
    outcomeLabel?: string;
    roundHash?: string;
  }) {
    const uid = auth.currentUser?.uid;
    if (!uid) return { ok: false, error: 'Not signed in.' };
    const cleanBetId = String(input.betId || '').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 96);
    if (cleanBetId.length < 4) return { ok: false, error: 'Invalid bet ID.' };
    const walletRef = doc(db, 'gameWallets', uid);
    const betRef = doc(db, 'gameBets', cleanBetId);

    try {
      return await runTransaction(db, async (tx) => {
        const [wSnap, bSnap] = await Promise.all([tx.get(walletRef), tx.get(betRef)]);
        if (!bSnap.exists()) return { ok: false, error: 'Bet record not found.' };
        const b = bSnap.data();
        if (b.userId !== uid) return { ok: false, error: 'Bet does not belong to current user.' };
        if (!wSnap.exists()) return { ok: false, error: 'Game wallet not found.' };
        const w = wSnap.data();
        if (b.status !== 'pending') {
          return {
            ok: true,
            duplicate: true,
            betId: cleanBetId,
            status: b.status,
            betAmount: roundMoney(Number(b.betAmount)),
            multiplier: Number(b.multiplier || 0),
            payout: roundMoney(Number(b.payout || 0)),
            net: roundMoney(Number(b.net || 0)),
            balance: roundMoney(Number(w.balance ?? 0)),
          };
        }
        const betAmt = roundMoney(Number(b.betAmount));
        let safeMult = Math.max(0, Math.min(120, Math.round((Number(input.multiplier) || 0) * 10000) / 10000));
        let payout = roundMoney(betAmt * safeMult);
        if (payout <= 0 || safeMult <= 0) {
          payout = 0;
          safeMult = 0;
        }
        const net = roundMoney(payout - betAmt);
        const status = payout > 0 ? 'won' : 'lost';
        const oldBal = roundMoney(Number(w.balance ?? 0));
        const newBal = roundMoney(oldBal + payout);
        const newWon = roundMoney(Number(w.totalWon ?? 0) + payout);
        const newRounds = Math.max(0, Math.floor(Number(w.totalRounds ?? 0)) + 1);
        const label = String(input.outcomeLabel || (status === 'won' ? `Win ${safeMult.toFixed(2)}x` : 'No win')).slice(0, 160);
        const rHash = String(input.roundHash || '').slice(0, 128);

        tx.update(walletRef, {
          balance: newBal,
          totalWon: newWon,
          totalRounds: newRounds,
          lastBetId: cleanBetId,
          lastBetAction: 'settle',
          updatedAt: serverTimestamp(),
        });
        tx.update(betRef, {
          status,
          multiplier: safeMult,
          payout,
          net,
          balanceAfter: newBal,
          outcomeLabel: label,
          roundHash: rHash,
          updatedAt: serverTimestamp(),
        });
        const ts = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        return {
          ok: true,
          betId: cleanBetId,
          status,
          betAmount: betAmt,
          multiplier: safeMult,
          payout,
          net,
          balance: newBal,
          entry: {
            slug: b.gameSlug,
            request_id: cleanBetId,
            bet: betAmt,
            payout,
            net,
            multiplier: safeMult,
            balance_after: newBal,
            result: label,
            round_hash: rHash,
            time: ts,
          },
        };
      });
    } catch (err) {
      console.error('settleGameBet error:', err);
      return { ok: false, error: formatUserFriendlyError(err) };
    }
  },

  async resetGameWallet() {
    const uid = auth.currentUser?.uid;
    if (!uid) return { ok: false, error: 'Not signed in.', balance: 0 };
    await this.ensureGameWallet(uid);
    return {
      ok: true,
      balance: roundMoney(Number(liveState.gameWallet?.balance ?? 0)),
    };
  },

  async adminWipeDemoRecords(opts: {
    wipeGameBets?: boolean;
    resetGameWallets?: boolean;
    wipeBettingRecords?: boolean;
    wipeTestWinners?: boolean;
  }) {
    if (!liveState.isOwner) throw new Error('Owner permission required to wipe test/demo records.');
    const summary: Record<string, number> = {
      gameBetsDeleted: 0,
      gameWalletsReset: 0,
      bettingRecordsDeleted: 0,
      winnersDeleted: 0,
    };

    const deleteCollectionInChunks = async (colName: string): Promise<number> => {
      let total = 0;
      const snap = await getDocs(query(collection(db, colName), limit(500)));
      const docs = snap.docs;
      for (let i = 0; i < docs.length; i += 350) {
        const batch = writeBatch(db);
        const chunk = docs.slice(i, i + 350);
        chunk.forEach((d) => batch.delete(d.ref));
        await batch.commit();
        total += chunk.length;
      }
      return total;
    };

    try {
      if (opts.wipeGameBets) {
        summary.gameBetsDeleted = await deleteCollectionInChunks('gameBets');
      }
      if (opts.wipeBettingRecords) {
        summary.bettingRecordsDeleted = await deleteCollectionInChunks('bettingRecords');
      }
      if (opts.wipeTestWinners) {
        summary.winnersDeleted += await deleteCollectionInChunks('bonusWinners');
        summary.winnersDeleted += await deleteCollectionInChunks('jackpotWinners');
      }
      if (opts.resetGameWallets) {
        const wSnap = await getDocs(query(collection(db, 'gameWallets'), limit(500)));
        const docs = wSnap.docs;
        for (let i = 0; i < docs.length; i += 350) {
          const batch = writeBatch(db);
          const chunk = docs.slice(i, i + 350);
          chunk.forEach((d) => {
            batch.update(d.ref, {
              balance: 0,
              totalWagered: 0,
              totalWon: 0,
              totalRounds: 0,
              lastBetId: '',
              lastBetAction: 'admin_adjust',
              updatedAt: serverTimestamp(),
            });
          });
          await batch.commit();
          summary.gameWalletsReset += chunk.length;
        }
      }
      const logBatch = writeBatch(db);
      writeAuditLog(
        logBatch,
        'wipe_demo_records',
        'system',
        'clean_start',
        `gameBets=${summary.gameBetsDeleted} walletsReset=${summary.gameWalletsReset} bettingRecords=${summary.bettingRecordsDeleted} winners=${summary.winnersDeleted}`,
      );
      await logBatch.commit();
      return summary;
    } catch (err) {
      handleFirestoreError(err, OperationType.DELETE, 'adminWipeDemoRecords');
      throw err;
    }
  },

  async adminAdjustGameWallet(userId: string, newBalance: number, reason = '') {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    const bal = roundMoney(Number(newBalance));
    if (!Number.isFinite(bal) || bal < 0 || bal > 100000000) {
      throw new Error('Enter a valid Game Wallet PTS balance (0 - 100,000,000).');
    }
    const walletRef = doc(db, 'gameWallets', userId);
    try {
      await runTransaction(db, async (tx) => {
        const snap = await tx.get(walletRef);
        if (!snap.exists()) {
          tx.set(walletRef, {
            userId,
            accountId: makeAccountId(userId),
            balance: bal,
            totalWagered: 0,
            totalWon: 0,
            totalRounds: 0,
            lastBetId: '',
            lastBetAction: 'admin_adjust',
            createdAt: serverTimestamp(),
            updatedAt: serverTimestamp(),
          });
          writeAuditLog(tx as any, 'game_wallet_adjust', 'gameWallets', userId, `init -> ${bal} PTS. ${reason}`.trim());
        } else {
          const oldBal = roundMoney(Number(snap.data().balance ?? 0));
          tx.update(walletRef, {
            balance: bal,
            lastBetAction: 'admin_adjust',
            updatedAt: serverTimestamp(),
          });
          writeAuditLog(tx as any, 'game_wallet_adjust', 'gameWallets', userId, `${oldBal} -> ${bal} PTS. ${reason}`.trim());
        }
      });
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, `gameWallets/${userId}`);
    }
  },

  async adminRefundPendingGameBet(betId: string, reason = 'Admin refund') {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    const betRef = doc(db, 'gameBets', betId);
    try {
      await runTransaction(db, async (tx) => {
        const bSnap = await tx.get(betRef);
        if (!bSnap.exists()) throw new Error('Bet record not found.');
        const b = bSnap.data();
        if (b.status !== 'pending') throw new Error('Only pending bets can be refunded.');
        const walletRef = doc(db, 'gameWallets', b.userId);
        const wSnap = await tx.get(walletRef);
        const betAmt = roundMoney(Number(b.betAmount || 0));
        if (wSnap.exists()) {
          const oldBal = roundMoney(Number(wSnap.data().balance ?? 0));
          tx.update(walletRef, {
            balance: roundMoney(oldBal + betAmt),
            lastBetAction: 'admin_adjust',
            updatedAt: serverTimestamp(),
          });
        }
        tx.update(betRef, {
          status: 'refunded',
          outcomeLabel: String(reason || 'Refunded by Admin').slice(0, 160),
          updatedAt: serverTimestamp(),
        });
        writeAuditLog(tx as any, 'game_bet_refund', 'gameBets', betId, `user=${b.userId} amount=${betAmt} ${reason}`.trim());
      });
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, `gameBets/${betId}`);
    }
  },

  async adminReviewJackpotClaim(claim: any, newStatus: 'approved' | 'rejected', adminNote = '') {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    const claimRef = doc(db, 'jackpotClaims', claim.id);
    try {
      await runTransaction(db, async (tx) => {
        const snap = await tx.get(claimRef);
        if (!snap.exists()) throw new Error('Jackpot claim not found.');
        const fresh = snap.data();
        if (fresh.status !== 'pending') throw new Error('Only pending Jackpot claims can be reviewed.');
        const amt = Math.max(0, Number(fresh.amount) || 0);
        tx.update(claimRef, {
          status: newStatus,
          adminNote: String(adminNote || (newStatus === 'approved' ? 'Approved by Admin' : 'Rejected by Admin')).slice(0, 240),
          updatedAt: serverTimestamp(),
        });
        if (newStatus === 'approved') {
          if (amt > 0) {
            tx.update(doc(db, 'users', fresh.userId), {
              balance: increment(amt),
              updatedAt: serverTimestamp(),
            });
          }
          tx.set(doc(db, 'transactions', `JP_${claim.id}`), {
            userId: fresh.userId,
            ref: 'JP-' + String(claim.id).slice(0, 8).toUpperCase(),
            title: `Jackpot Reward: ${String(fresh.campaignTitle || 'JACKPOT').slice(0, 120)}`,
            type: 'Bonus',
            amount: amt,
            status: 'approved',
            date: todayStr(),
            createdAt: serverTimestamp(),
          });
          const rawAcc = String(fresh.accountId || 'QQMEMBER');
          const masked = rawAcc.length >= 4 ? rawAcc.slice(0, 2) + '****' + rawAcc.slice(-2) : 'QQ****' + rawAcc.slice(-1);
          tx.set(doc(db, 'jackpotWinners', claim.id), {
            campaignId: String(fresh.campaignId),
            displayMask: masked.slice(0, 32),
            amount: amt,
            createdAt: serverTimestamp(),
          });
        }
        writeAuditLog(
          tx as any,
          newStatus === 'approved' ? 'jackpot_claim_approve' : 'jackpot_claim_reject',
          'jackpotClaims',
          claim.id,
          `user=${fresh.userId} amount=${amt} note=${adminNote}`,
        );
      });
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, `jackpotClaims/${claim.id}`);
    }
  },

  adminOpenSupportChat(userId: string) {
    if (!liveState.isAdmin) return;
    if (adminActiveChatUnsub) {
      try {
        adminActiveChatUnsub();
      } catch {
        // ignore
      }
      adminActiveChatUnsub = null;
    }
    const cleanId = String(userId || '').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 128);
    liveState.adminActiveChatUserId = cleanId || null;
    liveState.adminActiveChatMessages = [];
    emit();
    if (!cleanId) return;
    const thread = liveState.adminSupportChats.find((c) => c.userId === cleanId);
    if (thread && thread.unreadForAdmin) {
      void updateDoc(doc(db, 'supportChats', cleanId), {
        unreadForAdmin: false,
        updatedAt: serverTimestamp(),
      }).catch((err) => console.warn('clear unreadForAdmin error:', err));
    }
    adminActiveChatUnsub = onSnapshot(
      query(collection(db, 'supportChats', cleanId, 'messages'), limit(50)),
      (snap) => {
        const msgs = mapDocs(snap);
        msgs.sort((a, b) => {
          const ta = a.createdAt?.toMillis ? a.createdAt.toMillis() : 0;
          const tb = b.createdAt?.toMillis ? b.createdAt.toMillis() : 0;
          return ta - tb;
        });
        liveState.adminActiveChatMessages = msgs;
        emit();
      },
      (err) => console.warn('adminActiveChat listen error:', err),
    );
  },

  async adminReplySupport(userId: string, text: string) {
    if (!liveState.isAdmin || !auth.currentUser) throw new Error('Admin permission required.');
    const clean = String(text || '').trim().slice(0, 1000);
    if (!clean) throw new Error('Reply text cannot be empty.');
    const thread = liveState.adminSupportChats.find((c) => c.userId === userId);
    const supportName = String(liveState.platformConfig?.supportName || 'QQKK Support').slice(0, 80);
    try {
      const batch = writeBatch(db);
      batch.set(doc(db, 'supportChats', userId), {
        userId,
        accountId: String(thread?.accountId || '').slice(0, 40),
        displayName: String(thread?.displayName || '').slice(0, 80),
        lastMessage: clean.slice(0, 300),
        lastSenderRole: 'admin',
        unreadForAdmin: false,
        unreadForUser: true,
        updatedAt: serverTimestamp(),
      });
      batch.set(doc(collection(db, 'supportChats', userId, 'messages')), {
        senderId: auth.currentUser.uid,
        senderRole: 'admin',
        senderName: supportName,
        text: clean,
        createdAt: serverTimestamp(),
      });
      await batch.commit();
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, `supportChats/${userId}`);
    }
  },

  async adminCreateReferralRecord(payload: {
    referrerId: string;
    inviteeMask: string;
    status: 'registered' | 'valid' | 'deposited';
    rewardType: 'invitation' | 'achievement' | 'deposit_rebate' | 'betting_rebate';
    depositTotal: number;
    rewardEarned: number;
    creditBalance: boolean;
  }) {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    const refUid = String(payload.referrerId || '').trim();
    if (!refUid) throw new Error('Referrer UID required.');
    const mask = String(payload.inviteeMask || '').trim().slice(0, 40);
    if (mask.length < 2) throw new Error('Invitee mask is required (e.g. QQ****12).');
    const reward = Math.max(0, roundMoney(Number(payload.rewardEarned) || 0));
    const depTotal = Math.max(0, roundMoney(Number(payload.depositTotal) || 0));
    if (payload.creditBalance && reward > 0 && liveState.referralConfig?.enabled === false) {
      throw new Error('রেফারেল প্রোগ্রাম বর্তমানে বন্ধ রয়েছে। রিওয়ার্ড ক্রেডিট করতে আগে চালু করুন।');
    }
    if (payload.rewardType === 'invitation') {
      const dupInv = (liveState.adminReferrals || []).some(
        (r) => r.referrerId === refUid && r.rewardType === 'invitation' && String(r.inviteeMask || '').toLowerCase() === mask.toLowerCase(),
      );
      if (dupInv) throw new Error('এই invitee-এর জন্য ইতিমধ্যেই invitation রেফারেল রেকর্ড আছে।');
    }
    try {
      await runTransaction(db, async (tx) => {
        const userRef = doc(db, 'users', refUid);
        const uSnap = await tx.get(userRef);
        if (!uSnap.exists()) throw new Error('Referrer user not found.');
        const recRef = doc(collection(db, 'referrals'));
        tx.set(recRef, {
          referrerId: refUid,
          inviteeMask: String(payload.inviteeMask || 'QQ****').trim().slice(0, 40),
          registeredDate: todayStr(),
          status: payload.status,
          rewardType: payload.rewardType,
          depositTotal: depTotal,
          rewardEarned: reward,
          createdAt: serverTimestamp(),
        });
        const patch: Record<string, any> = { updatedAt: serverTimestamp() };
        if (payload.status === 'valid' || payload.status === 'deposited') {
          patch.referralsCount = increment(1);
        }
        if (payload.creditBalance && reward > 0) {
          patch.balance = increment(reward);
          tx.set(doc(db, 'transactions', `REF_${recRef.id}`), {
            userId: refUid,
            ref: 'REF-' + recRef.id.slice(0, 6).toUpperCase(),
            title: `Referral Reward (${payload.rewardType})`,
            type: 'Reward',
            amount: reward,
            status: 'approved',
            date: todayStr(),
            createdAt: serverTimestamp(),
          });
        }
        tx.update(userRef, patch);
        writeAuditLog(tx, 'referral_record_add', 'referral', recRef.id, `${refUid} ${payload.rewardType} ৳${reward}`);
      });
    } catch (err) {
      if (err instanceof Error && !/permission-denied|Missing or insufficient permissions|unavailable/i.test(err.message)) {
        throw err;
      }
      handleFirestoreError(err, OperationType.WRITE, 'referrals');
    }
  },

  async adminSetUserVipLevel(userId: string, newLevel: number, salaryAmount = 0, note = '') {
    if (!liveState.isAdmin) throw new Error('Admin permission required.');
    const lv = Math.max(0, Math.min(20, Math.floor(Number(newLevel) || 0)));
    const sal = Math.max(0, roundMoney(Number(salaryAmount) || 0));
    if (sal > 0 && liveState.vipConfig?.enabled === false) {
      throw new Error('VIP প্রোগ্রাম বর্তমানে বন্ধ রয়েছে। স্যালারি প্রদান করতে আগে চালু করুন।');
    }
    try {
      await runTransaction(db, async (tx) => {
        const userRef = doc(db, 'users', userId);
        const uSnap = await tx.get(userRef);
        if (!uSnap.exists()) throw new Error('User not found.');
        const uData = uSnap.data();
        const oldLv = Number(uData.vipLevel || 0);
        const patch: Record<string, any> = { vipLevel: lv, updatedAt: serverTimestamp() };
        if (sal > 0) patch.balance = increment(sal);
        tx.update(userRef, patch);
        const histRef = doc(collection(db, 'vipHistory'));
        tx.set(histRef, {
          userId,
          accountId: String(uData.accountId || '').slice(0, 40),
          type: sal > 0 ? 'salary' : 'upgrade',
          fromLevel: oldLv,
          toLevel: lv,
          amount: sal,
          note: String(note || (sal > 0 ? `VIP${lv} Salary Payout` : `VIP Level updated to VIP${lv}`)).slice(0, 240),
          date: todayStr(),
          createdAt: serverTimestamp(),
        });
        if (sal > 0) {
          tx.set(doc(db, 'transactions', `VIPSAL_${histRef.id}`), {
            userId,
            ref: 'VS-' + histRef.id.slice(0, 6).toUpperCase(),
            title: `VIP${lv} Salary Bonus`,
            type: 'Reward',
            amount: sal,
            status: 'approved',
            date: todayStr(),
            createdAt: serverTimestamp(),
          });
        }
        writeAuditLog(tx, 'user_vip_update', 'user', userId, `VIP${oldLv}->VIP${lv} salary=৳${sal} ${String(note || '').slice(0, 100)}`.trim());
      });
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, `users/${userId}`);
    }
  },
};

(window as any).QQKK_FIREBASE = firebaseApi;

// Boot public listeners and auth listener
startPublicListeners();
void testConnection().then((res) => {
  liveState.connected = res.ok;
  liveState.connectionError = res.message || null;
  emit();
});

onAuthStateChanged(auth, async (user) => {
  liveState.user = user;
  if (user) {
    try {
      await ensureUserDocuments(user);
      liveState.isOwner = checkIsOwner(user);
      liveState.isAdmin = await checkIsAdmin(user);
      attachUserListeners(user.uid);
      if (liveState.isAdmin) attachAdminListeners();
    } catch (err) {
      recordError(err);
    }
  } else {
    liveState.isOwner = false;
    liveState.isAdmin = false;
    liveState.profile = null;
    liveState.privateInfo = null;
    liveState.myDeposits = [];
    liveState.myWithdrawals = [];
    liveState.myRewardClaims = [];
    liveState.myBonusClaims = [];
    liveState.myJackpotClaims = [];
    liveState.myDailyBonusClaims = [];
    liveState.myPopupStatuses = {};
    liveState.myTransactions = [];
    liveState.mySupportMessages = [];
    liveState.mySupportThread = null;
    liveState.myBettingRecords = [];
    liveState.gameWallet = null;
    liveState.myGameBets = [];
    liveState.myVipHistory = [];
    liveState.myReferrals = [];
    liveState.adminDeposits = [];
    liveState.adminWithdrawals = [];
    liveState.adminRewardClaims = [];
    liveState.adminBonusClaims = [];
    liveState.adminJackpotClaims = [];
    liveState.adminDailyBonusClaims = [];
    liveState.adminDailyBonusLogs = [];
    liveState.adminUsers = [];
    liveState.adminTransactions = [];
    liveState.adminSupportChats = [];
    liveState.adminActiveChatUserId = null;
    liveState.adminActiveChatMessages = [];
    liveState.adminBettingRecords = [];
    liveState.adminGameWallets = [];
    liveState.adminGameBets = [];
    liveState.adminReferrals = [];
    liveState.adminAuditLogs = [];
    if (adminActiveChatUnsub) {
      try {
        adminActiveChatUnsub();
      } catch {
        // ignore
      }
      adminActiveChatUnsub = null;
    }
    clearUnsubs(userUnsubs);
    clearUnsubs(adminUnsubs);
  }
  liveState.authReady = true;
  emit();
});
