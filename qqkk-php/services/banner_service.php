<?php
declare(strict_types=1);

/**
 * Home Banner & Popup Campaign Management Service
 *
 * Preserves the 3 approved QQKK home banners by default when home_banners.json
 * has not yet been customized by Admin.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class BannerService
{
    public static function defaultHomeBanners(): array
    {
        return [
            [
                'id' => 1,
                'title' => 'QQKK Recharge Bonus',
                'image_url' => 'assets/images/promo_recharge_qqkk_1797700249128.jpg',
                'link_url' => 'index.php?page=rewards',
                'placement' => 'home',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => '2026-12-21 00:00:00',
                'updated_at' => '2026-12-21 00:00:00',
            ],
            [
                'id' => 2,
                'title' => 'QQKK Festival Promo',
                'image_url' => 'assets/images/promo_christmas_qqkk_1797700247759.jpg',
                'link_url' => 'index.php?page=rewards',
                'placement' => 'home',
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => '2026-12-21 00:00:00',
                'updated_at' => '2026-12-21 00:00:00',
            ],
            [
                'id' => 3,
                'title' => 'Lucky Lottery 06',
                'image_url' => 'assets/images/promo_lottery_qqkk_fixed_1797756030355.jpg',
                'link_url' => 'index.php?page=rewards',
                'placement' => 'home',
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => '2026-12-21 00:00:00',
                'updated_at' => '2026-12-21 00:00:00',
            ],
        ];
    }

    public static function ensureSeeded(): void
    {
        if (DB_ENABLED) {
            DataService::store()->transaction(static function (StorageInterface $store): void {
                if (count($store->read('home_banners')) === 0) {
                    $store->write('home_banners', self::defaultHomeBanners());
                }
            });
            return;
        }
        $path = DATA_PATH . '/home_banners.json';
        if (!is_file($path)) {
            DataService::write('home_banners', self::defaultHomeBanners());
        }
    }

    public static function listBanners(string $placement = 'all', bool $activeOnly = false): array
    {
        self::ensureSeeded();
        $rows = DataService::read('home_banners');
        usort($rows, static fn(array $a, array $b): int => ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0)));
        return array_values(array_filter($rows, static function (array $b) use ($placement, $activeOnly): bool {
            if ($activeOnly && empty($b['is_active'])) {
                return false;
            }
            if ($placement !== 'all' && strtolower((string) ($b['placement'] ?? 'home')) !== strtolower($placement)) {
                return false;
            }
            return true;
        }));
    }

    public static function createBanner(array $data, int $adminId, string $adminLabel): array
    {
        self::ensureSeeded();
        $title = substr(trim((string) ($data['title'] ?? '')), 0, 120);
        $imageUrl = trim((string) ($data['image_url'] ?? ''));
        $linkUrl = trim((string) ($data['link_url'] ?? ''));
        $placement = in_array(strtolower((string) ($data['placement'] ?? 'home')), ['home', 'promo', 'game'], true)
            ? strtolower((string) ($data['placement'] ?? 'home'))
            : 'home';
        $sortOrder = max(0, (int) ($data['sort_order'] ?? 10));
        $isActive = !empty($data['is_active']);

        if ($title === '' || $imageUrl === '') {
            throw new InvalidArgumentException('Banner title and image are required.');
        }
        if (!is_safe_url($imageUrl)) {
            throw new InvalidArgumentException('Banner image URL must be an https:// URL or local assets/ path.');
        }
        if ($linkUrl !== '' && !self::isAllowedLink($linkUrl)) {
            throw new InvalidArgumentException('Banner link must be an https:// URL or internal index.php path.');
        }

        $created = DataService::store()->transaction(static function (StorageInterface $store) use ($title, $imageUrl, $linkUrl, $placement, $sortOrder, $isActive): array {
            $rows = $store->read('home_banners');
            $item = [
                'id' => $store->nextId($rows),
                'title' => $title,
                'image_url' => substr($imageUrl, 0, 400),
                'link_url' => substr($linkUrl, 0, 400),
                'placement' => $placement,
                'sort_order' => $sortOrder,
                'is_active' => $isActive,
                'created_at' => now_iso(),
                'updated_at' => now_iso(),
            ];
            $rows[] = $item;
            $store->write('home_banners', $rows);
            return $item;
        });

        AuditService::log('admin', $adminId, $adminLabel, 'banner_create', 'banner', (string) $created['id'], ['title' => $title, 'placement' => $placement]);
        return $created;
    }

    public static function updateBanner(int $id, array $data, int $adminId, string $adminLabel): array
    {
        self::ensureSeeded();
        $oldImageToDelete = '';
        $updated = DataService::store()->transaction(static function (StorageInterface $store) use ($id, $data, &$oldImageToDelete): array {
            $rows = $store->read('home_banners');
            foreach ($rows as $i => $b) {
                if ((int) ($b['id'] ?? 0) !== $id) {
                    continue;
                }
                if (array_key_exists('title', $data)) {
                    $t = substr(trim((string) $data['title']), 0, 120);
                    if ($t === '') {
                        throw new InvalidArgumentException('Banner title cannot be empty.');
                    }
                    $rows[$i]['title'] = $t;
                }
                if (!empty($data['image_url'])) {
                    $img = trim((string) $data['image_url']);
                    if (!is_safe_url($img)) {
                        throw new InvalidArgumentException('Invalid banner image URL.');
                    }
                    if ($img !== ($b['image_url'] ?? '')) {
                        $oldImageToDelete = (string) ($b['image_url'] ?? '');
                    }
                    $rows[$i]['image_url'] = substr($img, 0, 400);
                }
                if (array_key_exists('link_url', $data)) {
                    $lnk = trim((string) $data['link_url']);
                    if ($lnk !== '' && !self::isAllowedLink($lnk)) {
                        throw new InvalidArgumentException('Banner link must be http(s):// or internal index.php path.');
                    }
                    $rows[$i]['link_url'] = substr($lnk, 0, 400);
                }
                if (array_key_exists('placement', $data)) {
                    $p = strtolower(trim((string) $data['placement']));
                    if (in_array($p, ['home', 'promo', 'game'], true)) {
                        $rows[$i]['placement'] = $p;
                    }
                }
                if (array_key_exists('sort_order', $data)) {
                    $rows[$i]['sort_order'] = max(0, (int) $data['sort_order']);
                }
                if (array_key_exists('is_active', $data)) {
                    $rows[$i]['is_active'] = (bool) $data['is_active'];
                }
                $rows[$i]['updated_at'] = now_iso();
                $store->write('home_banners', $rows);
                return $rows[$i];
            }
            throw new RuntimeException('Banner not found.');
        });
        if ($oldImageToDelete !== '') {
            UploadService::deleteUploadedFile($oldImageToDelete);
        }
        AuditService::log('admin', $adminId, $adminLabel, 'banner_update', 'banner', (string) $id, ['title' => $updated['title']]);
        return $updated;
    }

    public static function deleteBanner(int $id, int $adminId, string $adminLabel): void
    {
        self::ensureSeeded();
        $imgToDelete = '';
        DataService::store()->transaction(static function (StorageInterface $store) use ($id, &$imgToDelete): void {
            $rows = $store->read('home_banners');
            $next = [];
            foreach ($rows as $b) {
                if ((int) ($b['id'] ?? 0) === $id) {
                    $imgToDelete = (string) ($b['image_url'] ?? '');
                    continue;
                }
                $next[] = $b;
            }
            $store->write('home_banners', $next);
        });
        if ($imgToDelete !== '') {
            UploadService::deleteUploadedFile($imgToDelete);
        }
        AuditService::log('admin', $adminId, $adminLabel, 'banner_delete', 'banner', (string) $id);
    }

    private static function isAllowedLink(string $url): bool
    {
        if (preg_match('#^https?://[^\s]+$#i', $url) === 1) {
            return true;
        }
        return str_starts_with($url, 'index.php') && !str_contains($url, '..');
    }
}
