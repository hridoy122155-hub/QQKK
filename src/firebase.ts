import { initializeApp, getApps, getApp } from 'firebase/app';
import { getAuth, GoogleAuthProvider } from 'firebase/auth';
import { getFirestore, doc, getDocFromServer } from 'firebase/firestore';
import firebaseConfig from '../firebase-applet-config.json';

const app = getApps().length ? getApp() : initializeApp(firebaseConfig);

// CRITICAL: Always pass firestoreDatabaseId explicitly (never default to '(default)')
export const db = getFirestore(app, firebaseConfig.firestoreDatabaseId);
export const auth = getAuth(app);
export const googleProvider = new GoogleAuthProvider();
googleProvider.setCustomParameters({ prompt: 'select_account' });

export const BOOTSTRAPPED_ADMIN_EMAIL = 'hridoy122155@gmail.com';

export enum OperationType {
  CREATE = 'create',
  UPDATE = 'update',
  DELETE = 'delete',
  LIST = 'list',
  GET = 'get',
  WRITE = 'write',
}

export interface FirestoreErrorInfo {
  error: string;
  operationType: OperationType;
  path: string | null;
  authInfo: {
    userId?: string | null;
    email?: string | null;
    emailVerified?: boolean | null;
    isAnonymous?: boolean | null;
    tenantId?: string | null;
    providerInfo?: {
      providerId?: string | null;
      email?: string | null;
    }[];
  };
}

export function handleFirestoreError(
  error: unknown,
  operationType: OperationType,
  path: string | null,
): never {
  const errInfo: FirestoreErrorInfo = {
    error: error instanceof Error ? error.message : String(error),
    authInfo: {
      userId: auth.currentUser?.uid,
      email: auth.currentUser?.email,
      emailVerified: auth.currentUser?.emailVerified,
      isAnonymous: auth.currentUser?.isAnonymous,
      tenantId: auth.currentUser?.tenantId,
      providerInfo:
        auth.currentUser?.providerData?.map((provider) => ({
          providerId: provider.providerId,
          email: provider.email,
        })) || [],
    },
    operationType,
    path,
  };
  console.error('Firestore Error: ', JSON.stringify(errInfo));
  throw new Error(JSON.stringify(errInfo));
}

export function formatUserFriendlyError(error: unknown): string {
  const raw = error instanceof Error ? error.message : String(error || 'Unknown error');
  // Parse structured FirestoreErrorInfo if present
  try {
    const parsed = JSON.parse(raw);
    if (parsed && parsed.error) {
      const msg = String(parsed.error);
      if (msg.includes('permission-denied') || msg.includes('Missing or insufficient permissions')) {
        return 'Permission denied: আপনার এই অ্যাকশনটি করার অনুমতি নেই।';
      }
      if (msg.includes('unavailable') || msg.includes('offline')) {
        return 'Network/Database offline: ইন্টারনেট কানেকশন চেক করে আবার চেষ্টা করুন।';
      }
      return msg;
    }
  } catch {
    // not JSON
  }
  if (raw.includes('auth/operation-not-allowed')) {
    return 'Email/Password login is disabled in Firebase Console. Use Google Sign-In, or enable Email/Password under Firebase Console → Authentication → Sign-in method.';
  }
  if (raw.includes('auth/invalid-credential') || raw.includes('auth/wrong-password') || raw.includes('auth/user-not-found')) {
    return 'ইমেইল বা পাসওয়ার্ড সঠিক নয়।';
  }
  if (raw.includes('auth/email-already-in-use')) {
    return 'এই ইমেইল দিয়ে আগেই অ্যাকাউন্ট খোলা আছে। অনুগ্রহ করে Login করুন।';
  }
  if (raw.includes('auth/invalid-email')) {
    return 'সঠিক ইমেইল অ্যাড্রেস লিখুন (যেমন: name@example.com)।';
  }
  if (raw.includes('auth/weak-password')) {
    return 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।';
  }
  if (raw.includes('auth/popup-closed-by-user')) {
    return 'Google লগইন পপআপ বন্ধ করা হয়েছে।';
  }
  if (raw.includes('auth/popup-blocked')) {
    return 'ব্রাউজার পপআপ ব্লক করেছে—পপআপ অনুমতি দিয়ে আবার চেষ্টা করুন।';
  }
  if (raw.includes('auth/network-request-failed') || raw.includes('offline')) {
    return 'ইন্টারনেট সংযোগ পাওয়া যায়নি। নেটওয়ার্ক চেক করে আবার চেষ্টা করুন।';
  }
  if (raw.includes('Quota exceeded')) {
    return 'Firestore দৈনিক ফ্রি কোটা শেষ হয়েছে। আগামীকাল (midnight Pacific) আবার রিসেট হবে।';
  }
  return raw;
}

export async function testConnection(): Promise<{ ok: boolean; message?: string }> {
  try {
    await getDocFromServer(doc(db, 'test', 'connection'));
    return { ok: true };
  } catch (error) {
    const msg = error instanceof Error ? error.message : String(error);
    if (msg.includes('the client is offline')) {
      console.error('Please check your Firebase configuration.');
      return { ok: false, message: 'Firebase client is offline. Check configuration or network.' };
    }
    // Missing doc or permission denied on empty DB still proves connectivity
    return { ok: true };
  }
}

if (typeof window !== 'undefined') {
  void testConnection();
}
