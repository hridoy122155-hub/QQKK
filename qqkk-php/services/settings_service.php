<?php
declare(strict_types=1);

/**
 * Site & Platform Settings Service (100% Admin-Controlled)
 *
 * Returns honest empty defaults when Admin has not yet configured receiving
 * wallet numbers, Telegram URLs, or external gateway credentials.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class SettingsService
{
    public static function defaults(): array
    {
        return [
            'site_name' => 'qqkk0.sbs',
            'site_tagline' => 'Official Gaming Platform',
            'site_logo_url' => 'assets/images/header_logo_qqkk_1797700245661.jpg',
            'auth_logo_url' => 'assets/images/auth_logo_qqkk_1797700247057.jpg',
            'splash_image_url' => 'assets/images/splash_qqkk_1797700246180.jpg',
            'footer_copyright' => '© qqkk0.sbs. All rights reserved.',
            'popup_enabled' => false,
            'popup_title' => '',
            'popup_body' => '',
            'popup_image_url' => '',
            'popup_link_url' => '',
            'popup_cta_label' => 'View Offer',
            'marquee_text' => 'Welcome to qqkk0.sbs — Official Gaming Platform.',
            'announcement_title' => 'QQKK Official Notice',
            'announcement_body' => 'Deposits and withdrawals are manually verified by the Admin team until an external payment gateway API is connected.',
            'support_name' => 'QQKK Support',
            'support_online' => true,
            'support_greeting' => 'স্বাগতম! আপনার কী ধরনের সহায়তা প্রয়োজন, অনুগ্রহ করে জানান।',
            'support_telegram_label' => 'QQKK Official',
            'telegram_url' => '',
            'support_url' => '',
            'app_download_url' => '',
            'ios_download_url' => '',
            'help_center_body' => 'For deposit verification, withdrawal assistance, VIP eligibility, or account questions, contact Customer Service directly.',
            'default_language' => 'en',
            'timezone' => APP_TIMEZONE,
            'jackpot_display' => '',
            'jackpot' => class_exists('JackpotService') ? JackpotService::defaults() : [],
            'min_deposit' => MIN_DEPOSIT_AMOUNT,
            'max_deposit' => MAX_DEPOSIT_AMOUNT,
            'min_withdraw' => MIN_WITHDRAW_AMOUNT,
            'max_withdraw' => MAX_WITHDRAW_AMOUNT,
            'daily_withdraw_limit' => 99,
            'maintenance_mode' => false,
            'registration_enabled' => true,
            'security_max_upload_mb' => 3,
            'security_min_admin_password' => 10,
            'security_audit_retention_days' => 365,
            'daily_bonus' => [
                'enabled' => true,
                'amounts' => [7, 12, 17, 22, 27, 37, 57],
                'timezone' => APP_TIMEZONE,
                'reset_hour' => 0,
                'claim_window_start' => '',
                'claim_window_end' => '',
                'cooldown_hours' => 0,
                'require_deposit' => false,
                'min_deposit' => 0.0,
                'min_vip_level' => 0,
                'eligible_scope' => 'all_active',
                'starts_at' => '',
                'ends_at' => '',
                'rules' => 'Eligible members receive one automatic Daily Bonus per server day directly to their main wallet balance.',
            ],
            'vip' => [
                'enabled' => true,
                'unlock_period_days' => 30,
                'rules' => 'VIP upgrades require meeting both verified Total Deposit and Total Bet requirements configured by Admin.',
                'levels' => [],
            ],
            'referral' => [
                'enabled' => true,
                'invite_reward_amount' => 0,
                'min_valid_deposit' => 100,
                'deposit_rebate_pct' => 0,
                'betting_rebate_pct' => 0,
                'rules' => 'Referral rewards are issued only after Admin/backend verification of invitee registration and qualifying deposit.',
            ],
            'payment_methods' => [
                [
                    'code' => 'NAGAD',
                    'name' => 'NAGAD',
                    'type' => 'both',
                    'receiving_number' => '',
                    'logo_url' => 'assets/images/payments/nagad.svg',
                    'brand_color' => '#f15a24',
                    'sort_order' => 1,
                    'instructions_bn' => 'অ্যাডমিন কর্তৃক নির্ধারিত NAGAD নাম্বারে ক্যাশআউট করে সঠিক TrxID দিন।',
                    'instructions_en' => 'Cash out exact amount to the configured NAGAD number and submit the TrxID.',
                    'bonus_percent' => 0.0,
                    'min_amount' => 100.0,
                    'max_amount' => 25000.0,
                    'is_enabled' => true,
                    'gateway_mode' => 'manual',
                    'gateway_status' => NAGAD_API_ENABLED ? 'sandbox' : 'not_connected',
                ],
                [
                    'code' => 'BKASH',
                    'name' => 'bKash',
                    'type' => 'both',
                    'receiving_number' => '',
                    'logo_url' => 'assets/images/payments/bkash.svg',
                    'brand_color' => '#e2136e',
                    'sort_order' => 2,
                    'instructions_bn' => 'অ্যাডমিন কর্তৃক নির্ধারিত bKash নাম্বারে ক্যাশআউট করে সঠিক TrxID দিন।',
                    'instructions_en' => 'Cash out exact amount to the configured bKash number and submit the TrxID.',
                    'bonus_percent' => 0.0,
                    'min_amount' => 100.0,
                    'max_amount' => 25000.0,
                    'is_enabled' => true,
                    'gateway_mode' => 'manual',
                    'gateway_status' => BKASH_API_ENABLED ? 'sandbox' : 'not_connected',
                ],
                [
                    'code' => 'ROCKET',
                    'name' => 'Rocket',
                    'type' => 'both',
                    'receiving_number' => '',
                    'logo_url' => 'assets/images/payments/rocket.svg',
                    'brand_color' => '#8b3392',
                    'sort_order' => 3,
                    'instructions_bn' => 'অ্যাডমিন কর্তৃক নির্ধারিত Rocket নাম্বারে ক্যাশআউট করে সঠিক TrxID দিন।',
                    'instructions_en' => 'Cash out exact amount to the configured Rocket number and submit the TrxID.',
                    'bonus_percent' => 0.0,
                    'min_amount' => 100.0,
                    'max_amount' => 25000.0,
                    'is_enabled' => true,
                    'gateway_mode' => 'manual',
                    'gateway_status' => ROCKET_API_ENABLED ? 'sandbox' : 'not_connected',
                ],
            ],
        ];
    }

    public static function defaultPaymentLogo(string $code): string
    {
        return match (strtoupper(trim($code))) {
            'BKASH' => 'assets/images/payments/bkash.svg',
            'NAGAD' => 'assets/images/payments/nagad.svg',
            'ROCKET' => 'assets/images/payments/rocket.svg',
            default => '',
        };
    }

    public static function defaultPaymentBrandColor(string $code): string
    {
        return match (strtoupper(trim($code))) {
            'BKASH' => '#e2136e',
            'NAGAD' => '#f15a24',
            'ROCKET' => '#8b3392',
            default => '#15803d',
        };
    }

    public static function all(): array
    {
        $saved = DataService::read('site_settings');
        $defaults = self::defaults();
        $merged = array_replace_recursive($defaults, $saved);
        // Preserve payment_methods list cleanly without recursive index corruption
        if (isset($saved['payment_methods']) && is_array($saved['payment_methods'])) {
            $merged['payment_methods'] = $saved['payment_methods'];
        }
        if (isset($saved['daily_bonus']['amounts']) && is_array($saved['daily_bonus']['amounts'])) {
            $merged['daily_bonus']['amounts'] = array_values($saved['daily_bonus']['amounts']);
        }
        if (isset($saved['vip']['levels']) && is_array($saved['vip']['levels'])) {
            $merged['vip']['levels'] = array_values($saved['vip']['levels']);
        }
        return $merged;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return $all[$key] ?? $default;
    }

    public static function updateSection(array $patch, int $adminId, string $adminLabel): array
    {
        $current = self::all();
        foreach ($patch as $k => $v) {
            if (in_array($k, ['telegram_url', 'support_url', 'app_download_url', 'ios_download_url'], true)) {
                $url = trim((string) $v);
                if ($url !== '' && !preg_match('#^https?://[^\s]+$#i', $url)) {
                    throw new InvalidArgumentException("Invalid URL for {$k}. Must start with http:// or https://");
                }
                $current[$k] = substr($url, 0, 400);
                continue;
            }
            if (in_array($k, ['site_logo_url', 'auth_logo_url', 'splash_image_url', 'popup_image_url'], true)) {
                $url = trim((string) $v);
                if ($url !== '' && !is_safe_url($url)) {
                    throw new InvalidArgumentException("Invalid image path for {$k}.");
                }
                $current[$k] = substr($url, 0, 400);
                continue;
            }
            if ($k === 'popup_link_url') {
                $url = trim((string) $v);
                if ($url !== '' && !preg_match('#^https?://[^\s]+$#i', $url) && !(str_starts_with($url, 'index.php') && !str_contains($url, '..'))) {
                    throw new InvalidArgumentException('Invalid popup link URL.');
                }
                $current[$k] = substr($url, 0, 400);
                continue;
            }
            if ($k === 'payment_methods' && is_array($v)) {
                foreach ($v as $idx => $pm) {
                    if (!is_array($pm)) {
                        continue;
                    }
                    $code = strtoupper(trim((string) ($pm['code'] ?? '')));
                    $logoUrl = trim((string) ($pm['logo_url'] ?? ''));
                    if ($logoUrl !== '' && !is_safe_url($logoUrl)) {
                        throw new InvalidArgumentException("Invalid logo URL for payment method {$code}.");
                    }
                    $v[$idx]['logo_url'] = $logoUrl !== '' ? substr($logoUrl, 0, 400) : self::defaultPaymentLogo($code);
                    $v[$idx]['sort_order'] = max(0, min(99, (int) ($pm['sort_order'] ?? ($idx + 1))));
                    $v[$idx]['brand_color'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($pm['brand_color'] ?? '')) === 1
                        ? (string) $pm['brand_color']
                        : self::defaultPaymentBrandColor($code);
                }
                usort($v, static fn(array $a, array $b): int => ((int) ($a['sort_order'] ?? 99)) <=> ((int) ($b['sort_order'] ?? 99)));
                $current[$k] = array_values($v);
                continue;
            }
            $current[$k] = $v;
        }
        DataService::write('site_settings', $current);
        AuditService::log('admin', $adminId, $adminLabel, 'settings_update', 'site_settings', 'global', ['keys' => array_keys($patch)]);
        return $current;
    }

    public static function paymentMethods(): array
    {
        $methods = self::all()['payment_methods'] ?? [];
        if (!is_array($methods)) {
            return [];
        }
        $out = [];
        foreach (array_values($methods) as $idx => $m) {
            if (!is_array($m)) {
                continue;
            }
            $code = strtoupper(trim((string) ($m['code'] ?? '')));
            $logo = trim((string) ($m['logo_url'] ?? ''));
            if ($logo === '' || !is_safe_url($logo)) {
                $logo = self::defaultPaymentLogo($code);
            }
            $m['logo_url'] = $logo;
            $m['brand_color'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($m['brand_color'] ?? '')) === 1
                ? (string) $m['brand_color']
                : self::defaultPaymentBrandColor($code);
            if (!isset($m['sort_order'])) {
                $m['sort_order'] = match ($code) {
                    'NAGAD' => 1,
                    'BKASH' => 2,
                    'ROCKET' => 3,
                    default => $idx + 10,
                };
            } else {
                $m['sort_order'] = (int) $m['sort_order'];
            }
            $out[] = $m;
        }
        usort($out, static fn(array $a, array $b): int => ((int) ($a['sort_order'] ?? 99)) <=> ((int) ($b['sort_order'] ?? 99)));
        return $out;
    }

    public static function getPaymentMethod(string $code): ?array
    {
        $needle = strtoupper(trim($code));
        foreach (self::paymentMethods() as $m) {
            if (strtoupper((string) ($m['code'] ?? '')) === $needle) {
                return $m;
            }
        }
        return null;
    }

    public static function externalIntegrationsStatus(): array
    {
        return [
            ['name' => 'bKash Gateway API', 'connected' => BKASH_API_ENABLED && BKASH_APP_KEY !== '', 'mode' => BKASH_API_ENABLED ? 'Configured' : 'Manual Admin Verification'],
            ['name' => 'Nagad Gateway API', 'connected' => NAGAD_API_ENABLED && NAGAD_MERCHANT_ID !== '', 'mode' => NAGAD_API_ENABLED ? 'Configured' : 'Manual Admin Verification'],
            ['name' => 'Rocket Gateway API', 'connected' => ROCKET_API_ENABLED, 'mode' => ROCKET_API_ENABLED ? 'Configured' : 'Manual Admin Verification'],
            ['name' => 'SMS OTP Gateway', 'connected' => false, 'mode' => 'Disabled (Password Login Only)'],
            ['name' => 'Game Aggregator API', 'connected' => GAME_AGGREGATOR_ENABLED && GAME_AGGREGATOR_URL !== '', 'mode' => GAME_AGGREGATOR_ENABLED ? 'Configured' : 'Not Connected (Catalog Only)'],
            ['name' => 'Cloud File Storage', 'connected' => CLOUD_STORAGE_ENABLED && CLOUD_STORAGE_BUCKET !== '', 'mode' => CLOUD_STORAGE_ENABLED ? 'Configured' : 'Not Connected'],
            ['name' => 'MySQL Database', 'connected' => DB_ENABLED, 'mode' => DB_ENABLED ? 'PDO/MySQL Enabled' : 'JSON Storage Mode (DB_ENABLED=false)'],
        ];
    }
}
