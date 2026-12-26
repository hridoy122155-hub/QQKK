# Security Specification — QQKK Firestore Rules

## Data Invariants
1. A regular user can only read and create their own `/users/{userId}` document with `role == 'user'`, `balance == 0`, `referralsCount == 0`, `rescueLoss == 0`, `rescueClaimable == 0`, `temuTotal == 0`, and `uid == request.auth.uid`.
2. Regular users can NEVER modify `role`, `balance`, `referralsCount`, `rescueLoss`, `rescueClaimable`, `temuTotal`, `withdrawRemain`, `createdAt`, or `uid`.
3. PII (`email`, `phone`, `realName`, `bkashNumber`, `nagadNumber`) is isolated in `/users/{userId}/private/info` and readable/writable only by `isOwner(userId)` or `isAdmin()`. Plaintext passwords/PINs are never stored.
4. Deposit, withdrawal, and reward claim documents MUST be created with `userId == request.auth.uid`, `status == 'pending'`, `adminNote == ''`, and `createdAt == request.time`.
5. Terminal statuses (`approved`, `rejected`) cannot be modified by non-admins. Only `isAdmin()` can approve, reject, edit, or delete requests, manage `/transactions`, and manage public CMS collections (`/promotions`, `/notifications`, `/vouchers`, `/config`).
6. Admin checks rely on verified email (`request.auth.token.email == 'hridoy122155@gmail.com' && request.auth.token.email_verified == true`) OR existence of `/admins/$(request.auth.uid)`.
7. `/users/{userId}/popupStatus/{campaignId}` is owner/admin-only and enforces `uid == request.auth.uid`; `claimedStatus` can only transition to `true` atomically alongside `/bonusClaims/{campaignId}_{uid}` (`existsAfter`).
8. `/bonusClaims/{claimId}` enforces deterministic ID `campaignId + '_' + request.auth.uid`, `!exists(...)` duplicate guard, active & non-expired `/config/bonusPopup` campaign (`enabled == true && request.time.toMillis() < endTimeMs`), exact reward amount matching server config, and `status == 'pending'`. Only admins can approve, reject, or delete.
9. `/bonusWinners/{winnerId}` contains only public anonymized display masks (no `userId`, email, phone, or wallet) and is writable solely by admins.
10. `/bonusCounters/{campaignId}` tracks `reservedCount` (pending + approved slots) and `approvedCount`. Regular users can only increment `reservedCount` by exactly `+1` inside the same transaction that creates their unique `/bonusClaims/{campaignId}_{uid}` document, and never past `config/bonusPopup.maxClaims`.
11. `deposits`, `withdrawals`, `rewardClaims`, and `bonusClaims` enforce terminal state locking (`existing().status == 'pending'`) and immutable `amount` on update, preventing double-approval or post-approval amount tampering.
12. `/transactions/{txId}` entries use deterministic IDs (`DEP_`, `WD_`, `RW_`, `BP_`) and keep `userId`, `ref`, `type`, `amount`, and `createdAt` immutable.

## Dirty Dozen Adversarial Payloads
1. **Self-Admin Escalation**: `POST /users/{uid}` with `{ "role": "admin" }` → DENIED.
2. **Self-Balance Minting**: `PATCH /users/{uid}` with `{ "balance": 999999 }` → DENIED.
3. **Spoofed Deposit Approval**: `POST /deposits/{id}` with `{ "status": "approved", "amount": 5000 }` → DENIED.
4. **Shadow Field Injection**: `POST /deposits/{id}` with `{ ..., "isVerified": true }` → DENIED.
5. **Cross-User Read (PII Leak)**: User B reads `/users/{userA}/private/info` → DENIED.
6. **Cross-User List Scraping**: User B runs unfiltered `getDocs(collection(db, 'deposits'))` → DENIED.
7. **Timestamp Forgery**: `POST /withdrawals/{id}` with `createdAt` in the past → DENIED.
8. **ID Poisoning**: `POST /deposits/{1500-char-id}` → DENIED.
9. **Out-of-Range Amount**: `POST /deposits/{id}` with `{ "amount": -500 }` or `9999999` → DENIED.
10. **Terminal State Tampering**: User updates own `approved` deposit back to `pending` → DENIED.
11. **Unverified Email Admin Spoof**: Token with `email: 'hridoy122155@gmail.com', email_verified: false` attempts admin write → DENIED.
12. **CMS Vandalism**: Regular user creates/deletes a doc in `/promotions`, `/notifications`, `/vouchers`, `/config`, or `/bonusWinners` → DENIED.
13. **Duplicate Bonus Claim**: User attempts second `POST /bonusClaims/{campaignId}_{uid}` or arbitrary random ID → DENIED.
14. **Tampered Bonus Amount / Expired Campaign**: User submits `POST /bonusClaims/...` with custom amount or after `endTimeMs` → DENIED.
15. **Pending Queue Cap Bypass**: User submits `POST /bonusClaims/...` without incrementing `/bonusCounters/{campaignId}.reservedCount` or when `reservedCount >= maxClaims` → DENIED.
16. **Orphaned Counter Inflation**: User increments `/bonusCounters/{campaignId}.reservedCount` by `+5` or without creating their unique `bonusClaims/{campaignId}_{uid}` doc → DENIED.
17. **Double Approval / Terminal Re-write**: Concurrent or repeat `PATCH` on an already `approved` or `rejected` deposit/withdrawal/reward/bonusClaim → DENIED.
18. **Ledger Amount Tampering**: Updating `amount`, `type`, or `ref` on an existing `/transactions/{txId}` doc → DENIED.
