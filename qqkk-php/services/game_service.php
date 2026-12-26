<?php
declare(strict_types=1);

/**
 * Game Catalog, Categories, Providers & Betting Records Service
 *
 * Preserves the exact 38-game QQKK catalog ordering, titles, providers, and approved images.
 * Supports full Admin CRUD (Add, Edit, Upload/Replace Logo, Position, Disable, Delete).
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class GameService
{
    public static function defaultCategories(): array
    {
        return [
            ['id' => 1, 'slug' => 'Favorites', 'label' => 'Favorites', 'icon' => '★', 'sort_order' => 1, 'is_active' => true],
            ['id' => 2, 'slug' => 'Hot', 'label' => 'Hot', 'icon' => '●', 'sort_order' => 2, 'is_active' => true],
            ['id' => 3, 'slug' => 'Slots', 'label' => 'Slots', 'icon' => '7', 'sort_order' => 3, 'is_active' => true],
            ['id' => 4, 'slug' => 'Fish', 'label' => 'Fish', 'icon' => '≈', 'sort_order' => 4, 'is_active' => true],
            ['id' => 5, 'slug' => 'Live', 'label' => 'Live', 'icon' => '♦', 'sort_order' => 5, 'is_active' => true],
            ['id' => 6, 'slug' => 'Poker', 'label' => 'Poker', 'icon' => '♠', 'sort_order' => 6, 'is_active' => true],
            ['id' => 7, 'slug' => 'Sports', 'label' => 'Sports', 'icon' => '◎', 'sort_order' => 7, 'is_active' => true],
            ['id' => 8, 'slug' => 'Lottery', 'label' => 'Lottery', 'icon' => '06', 'sort_order' => 8, 'is_active' => true],
            ['id' => 9, 'slug' => 'Cockfight', 'label' => 'Cockfight', 'icon' => '⚔', 'sort_order' => 9, 'is_active' => true],
        ];
    }

    public static function ensureCategoriesSeeded(): void
    {
        if (DB_ENABLED) {
            DataService::store()->transaction(static function (StorageInterface $store): void {
                if (count($store->read('game_categories')) === 0) {
                    $store->write('game_categories', self::defaultCategories());
                }
            });
            return;
        }
        $path = DATA_PATH . '/game_categories.json';
        if (!is_file($path)) {
            DataService::write('game_categories', self::defaultCategories());
        }
    }

    public static function listCategories(bool $activeOnly = false): array
    {
        self::ensureCategoriesSeeded();
        $rows = DataService::read('game_categories');
        usort($rows, static fn(array $a, array $b): int => ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0)));
        if ($activeOnly) {
            return array_values(array_filter($rows, static fn(array $c): bool => !empty($c['is_active'])));
        }
        return $rows;
    }

    public static function saveCategory(array $data, int $adminId, string $adminLabel): array
    {
        self::ensureCategoriesSeeded();
        $id = (int) ($data['id'] ?? 0);
        $label = substr(trim((string) ($data['label'] ?? '')), 0, 40);
        $rawSlug = trim((string) ($data['slug'] ?? $label));
        $slug = preg_replace('/[^A-Za-z0-9_-]/', '', $rawSlug) ?? '';
        $icon = substr(trim((string) ($data['icon'] ?? '●')), 0, 8);
        $sortOrder = max(0, (int) ($data['sort_order'] ?? 10));
        $isActive = !empty($data['is_active']);

        if ($label === '' || $slug === '') {
            throw new InvalidArgumentException('Category name and slug are required.');
        }

        $saved = DataService::store()->transaction(static function (StorageInterface $store) use ($id, $label, $slug, $icon, $sortOrder, $isActive): array {
            $rows = $store->read('game_categories');
            if ($id > 0) {
                foreach ($rows as $i => $c) {
                    if ((int) ($c['id'] ?? 0) === $id) {
                        $rows[$i]['label'] = $label;
                        $rows[$i]['slug'] = $slug;
                        $rows[$i]['icon'] = $icon;
                        $rows[$i]['sort_order'] = $sortOrder;
                        $rows[$i]['is_active'] = $isActive;
                        $store->write('game_categories', $rows);
                        return $rows[$i];
                    }
                }
                throw new RuntimeException('Category not found.');
            }
            foreach ($rows as $c) {
                if (strtolower((string) ($c['slug'] ?? '')) === strtolower($slug)) {
                    throw new RuntimeException('A category with this slug already exists.');
                }
            }
            $entry = [
                'id' => $store->nextId($rows),
                'slug' => $slug,
                'label' => $label,
                'icon' => $icon,
                'sort_order' => $sortOrder,
                'is_active' => $isActive,
            ];
            $rows[] = $entry;
            $store->write('game_categories', $rows);
            return $entry;
        });

        AuditService::log('admin', $adminId, $adminLabel, $id > 0 ? 'category_update' : 'category_create', 'game_category', (string) $saved['id'], ['slug' => $slug]);
        return $saved;
    }

    public static function deleteCategory(int $id, int $adminId, string $adminLabel): void
    {
        self::ensureCategoriesSeeded();
        DataService::store()->transaction(static function (StorageInterface $store) use ($id): void {
            $rows = array_values(array_filter($store->read('game_categories'), static fn(array $c): bool => (int) ($c['id'] ?? 0) !== $id));
            $store->write('game_categories', $rows);
        });
        AuditService::log('admin', $adminId, $adminLabel, 'category_delete', 'game_category', (string) $id);
    }

    public static function ensureGamesSeeded(): void
    {
        if (!DB_ENABLED) {
            return;
        }
        $seedFile = DATA_PATH . '/games.json';
        if (!is_file($seedFile) || !is_readable($seedFile)) {
            return;
        }
        DataService::store()->transaction(static function (StorageInterface $store) use ($seedFile): void {
            if (count($store->read('games')) > 0) {
                return;
            }
            $decoded = json_decode((string) file_get_contents($seedFile), true);
            if (is_array($decoded) && count($decoded) > 0) {
                $store->write('games', $decoded);
            }
        });
    }

    public static function ensureProvidersSeeded(): void
    {
        if (!DB_ENABLED) {
            return;
        }
        $seedFile = DATA_PATH . '/game_providers.json';
        if (!is_file($seedFile) || !is_readable($seedFile)) {
            return;
        }
        DataService::store()->transaction(static function (StorageInterface $store) use ($seedFile): void {
            if (count($store->read('game_providers')) > 0) {
                return;
            }
            $decoded = json_decode((string) file_get_contents($seedFile), true);
            if (is_array($decoded) && count($decoded) > 0) {
                $store->write('game_providers', $decoded);
            }
        });
    }

    public static function listGames(string $category = 'all', string $search = '', bool $activeOnly = true): array
    {
        self::ensureGamesSeeded();
        $games = DataService::read('games');
        usort($games, static fn(array $a, array $b): int => ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0)));
        $cat = strtolower(trim($category));
        $q = strtolower(trim($search));
        return array_values(array_filter($games, static function (array $g) use ($cat, $q, $activeOnly): bool {
            if ($activeOnly && empty($g['is_active'])) {
                return false;
            }
            if ($cat !== '' && $cat !== 'all') {
                $cats = array_map('strtolower', (array) ($g['categories'] ?? []));
                if (!in_array($cat, $cats, true)) {
                    return false;
                }
            }
            if ($q !== '') {
                $hay = strtolower((string) ($g['title'] ?? '') . ' ' . (string) ($g['provider_code'] ?? '') . ' ' . (string) ($g['provider_name'] ?? '') . ' ' . (string) ($g['slug'] ?? ''));
                if (!str_contains($hay, $q)) {
                    return false;
                }
            }
            return true;
        }));
    }

    public static function findGame(int $id): ?array
    {
        self::ensureGamesSeeded();
        return DataService::store()->findBy('games', 'id', $id);
    }

    public static function findGameBySlug(string $slug): ?array
    {
        self::ensureGamesSeeded();
        $needle = strtolower(trim($slug));
        if ($needle === '') {
            return null;
        }
        foreach (DataService::read('games') as $g) {
            if (strtolower((string) ($g['slug'] ?? '')) === $needle) {
                return $g;
            }
        }
        return null;
    }

    public static function createGame(array $data, int $adminId, string $adminLabel): array
    {
        $title = substr(trim((string) ($data['title'] ?? '')), 0, 80);
        if ($title === '') {
            throw new InvalidArgumentException('Game title is required.');
        }
        $rawSlug = strtolower(trim((string) ($data['slug'] ?? $title)));
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $rawSlug), '-');
        if ($slug === '') {
            throw new InvalidArgumentException('Game slug is invalid.');
        }
        $provCode = strtoupper(substr(trim((string) ($data['provider_code'] ?? 'QQKK')), 0, 24));
        $provName = substr(trim((string) ($data['provider_name'] ?? $provCode)), 0, 80);
        $cats = self::normalizeCategories($data['categories'] ?? []);
        $imgUrl = trim((string) ($data['image_url'] ?? ''));
        if ($imgUrl !== '' && !is_safe_url($imgUrl)) {
            throw new InvalidArgumentException('Invalid game artwork URL.');
        }
        $sortOrder = max(1, (int) ($data['sort_order'] ?? 99));
        $rowNum = max(1, (int) ($data['row_num'] ?? (int) ceil($sortOrder / 3)));
        $colNum = max(1, min(3, (int) ($data['col_num'] ?? ((($sortOrder - 1) % 3) + 1))));
        $fit = in_array(($data['image_fit'] ?? 'cover'), ['cover', 'contain'], true) ? (string) $data['image_fit'] : 'cover';
        $fallbackBg = substr(trim((string) ($data['fallback_bg'] ?? 'linear-gradient(145deg,#15803d,#064e3b)')), 0, 140);

        $created = DataService::store()->transaction(static function (StorageInterface $store) use (
            $title, $slug, $provCode, $provName, $cats, $imgUrl, $fit, $fallbackBg, $sortOrder, $rowNum, $colNum, $data
        ): array {
            $games = $store->read('games');
            foreach ($games as $g) {
                if (strtolower((string) ($g['slug'] ?? '')) === $slug) {
                    throw new RuntimeException('A game with this slug already exists.');
                }
            }
            $entry = [
                'id' => $store->nextId($games),
                'sort_order' => $sortOrder,
                'row_num' => $rowNum,
                'col_num' => $colNum,
                'slug' => $slug,
                'title' => $title,
                'provider_code' => $provCode,
                'provider_name' => $provName,
                'categories' => $cats,
                'image_url' => substr($imgUrl, 0, 400),
                'image_fit' => $fit,
                'fallback_bg' => $fallbackBg,
                'is_active' => !empty($data['is_active']),
                'is_featured' => !empty($data['is_featured']),
                'description' => substr(trim((string) ($data['description'] ?? '')), 0, 400),
                'demo_enabled' => !array_key_exists('demo_enabled', $data) || !empty($data['demo_enabled']),
                'maintenance_mode' => !empty($data['maintenance_mode']),
                'demo_min_bet' => max(1, (int) ($data['demo_min_bet'] ?? 10)),
                'demo_max_bet' => max(max(1, (int) ($data['demo_min_bet'] ?? 10)), (int) ($data['demo_max_bet'] ?? 500)),
                'demo_mode' => in_array(($data['demo_mode'] ?? 'original_demo'), ['original_demo', 'official_url'], true) ? (string) $data['demo_mode'] : 'original_demo',
                'demo_launch_url' => substr(trim((string) ($data['demo_launch_url'] ?? '')), 0, 400),
                'background_url' => (static function (string $u): string { $u = trim($u); return ($u !== '' && is_safe_url($u)) ? substr($u, 0, 400) : ''; })((string) ($data['background_url'] ?? '')),
                'external_game_code' => substr(trim((string) ($data['external_game_code'] ?? '')), 0, 80),
                'launch_status' => GAME_AGGREGATOR_ENABLED ? 'ready' : 'demo_original',
                'created_at' => now_iso(),
                'updated_at' => now_iso(),
            ];
            $games[] = $entry;
            $store->write('games', $games);
            return $entry;
        });

        AuditService::log('admin', $adminId, $adminLabel, 'game_create', 'game', (string) $created['id'], ['title' => $title, 'provider' => $provCode]);
        return $created;
    }

    public static function updateGame(int $id, array $patch, int $adminId, string $adminLabel): array
    {
        $oldImageToDelete = '';
        $updated = DataService::store()->transaction(static function (StorageInterface $store) use ($id, $patch, &$oldImageToDelete): array {
            $games = $store->read('games');
            foreach ($games as $i => $g) {
                if ((int) ($g['id'] ?? 0) !== $id) {
                    continue;
                }
                if (array_key_exists('title', $patch)) {
                    $t = substr(trim((string) $patch['title']), 0, 80);
                    if ($t === '') {
                        throw new InvalidArgumentException('Game title cannot be empty.');
                    }
                    $games[$i]['title'] = $t;
                }
                if (array_key_exists('provider_code', $patch)) {
                    $pc = strtoupper(substr(trim((string) $patch['provider_code']), 0, 24));
                    if ($pc !== '') {
                        $games[$i]['provider_code'] = $pc;
                    }
                }
                if (array_key_exists('provider_name', $patch)) {
                    $pn = substr(trim((string) $patch['provider_name']), 0, 80);
                    if ($pn !== '') {
                        $games[$i]['provider_name'] = $pn;
                    }
                }
                if (array_key_exists('categories', $patch)) {
                    $games[$i]['categories'] = self::normalizeCategories($patch['categories']);
                }
                if (array_key_exists('sort_order', $patch)) {
                    $games[$i]['sort_order'] = max(1, (int) $patch['sort_order']);
                }
                if (array_key_exists('row_num', $patch)) {
                    $games[$i]['row_num'] = max(1, (int) $patch['row_num']);
                }
                if (array_key_exists('col_num', $patch)) {
                    $games[$i]['col_num'] = max(1, min(3, (int) $patch['col_num']));
                }
                if (array_key_exists('image_url', $patch) && trim((string) $patch['image_url']) !== '') {
                    $newImg = trim((string) $patch['image_url']);
                    if (!is_safe_url($newImg)) {
                        throw new InvalidArgumentException('Invalid game artwork URL.');
                    }
                    if ($newImg !== ($g['image_url'] ?? '')) {
                        $oldImageToDelete = (string) ($g['image_url'] ?? '');
                    }
                    $games[$i]['image_url'] = substr($newImg, 0, 400);
                }
                if (!empty($patch['clear_image'])) {
                    $oldImageToDelete = (string) ($g['image_url'] ?? '');
                    $games[$i]['image_url'] = '';
                }
                if (array_key_exists('image_fit', $patch) && in_array($patch['image_fit'], ['cover', 'contain'], true)) {
                    $games[$i]['image_fit'] = $patch['image_fit'];
                }
                if (array_key_exists('is_active', $patch)) {
                    $games[$i]['is_active'] = (bool) $patch['is_active'];
                }
                if (array_key_exists('is_featured', $patch)) {
                    $games[$i]['is_featured'] = (bool) $patch['is_featured'];
                }
                if (array_key_exists('description', $patch)) {
                    $games[$i]['description'] = substr(trim((string) $patch['description']), 0, 400);
                }
                if (array_key_exists('demo_enabled', $patch)) {
                    $games[$i]['demo_enabled'] = (bool) $patch['demo_enabled'];
                }
                if (array_key_exists('maintenance_mode', $patch)) {
                    $games[$i]['maintenance_mode'] = (bool) $patch['maintenance_mode'];
                }
                if (array_key_exists('demo_min_bet', $patch)) {
                    $games[$i]['demo_min_bet'] = max(1, (int) $patch['demo_min_bet']);
                }
                if (array_key_exists('demo_max_bet', $patch)) {
                    $minB = (int) ($games[$i]['demo_min_bet'] ?? 10);
                    $games[$i]['demo_max_bet'] = max($minB, (int) $patch['demo_max_bet']);
                }
                if (array_key_exists('demo_mode', $patch) && in_array($patch['demo_mode'], ['original_demo', 'official_url'], true)) {
                    $games[$i]['demo_mode'] = (string) $patch['demo_mode'];
                }
                if (array_key_exists('demo_launch_url', $patch)) {
                    $dUrl = trim((string) $patch['demo_launch_url']);
                    if ($dUrl !== '' && !preg_match('#^https://[^\s]+$#i', $dUrl)) {
                        throw new InvalidArgumentException('Official demo launch URL must start with https://');
                    }
                    $games[$i]['demo_launch_url'] = substr($dUrl, 0, 400);
                }
                if (array_key_exists('background_url', $patch)) {
                    $bUrl = trim((string) $patch['background_url']);
                    if ($bUrl !== '' && !is_safe_url($bUrl)) {
                        throw new InvalidArgumentException('Background URL must be https:// or a local assets/ path.');
                    }
                    $games[$i]['background_url'] = substr($bUrl, 0, 400);
                }
                if (array_key_exists('external_game_code', $patch)) {
                    $games[$i]['external_game_code'] = substr(trim((string) $patch['external_game_code']), 0, 80);
                }
                $games[$i]['launch_status'] = (($games[$i]['demo_mode'] ?? 'original_demo') === 'official_url' && !empty($games[$i]['demo_launch_url']))
                    ? 'official_demo_url'
                    : (GAME_AGGREGATOR_ENABLED ? 'ready' : 'demo_original');
                $games[$i]['updated_at'] = now_iso();
                $store->write('games', $games);
                return $games[$i];
            }
            throw new RuntimeException('Game not found.');
        });
        if ($oldImageToDelete !== '') {
            UploadService::deleteUploadedFile($oldImageToDelete);
        }
        AuditService::log('admin', $adminId, $adminLabel, 'game_update', 'game', (string) $id, array_keys($patch));
        return $updated;
    }

    public static function deleteGame(int $id, int $adminId, string $adminLabel): void
    {
        $imgToDelete = '';
        $title = '';
        DataService::store()->transaction(static function (StorageInterface $store) use ($id, &$imgToDelete, &$title): void {
            $games = $store->read('games');
            $next = [];
            foreach ($games as $g) {
                if ((int) ($g['id'] ?? 0) === $id) {
                    $imgToDelete = (string) ($g['image_url'] ?? '');
                    $title = (string) ($g['title'] ?? '');
                    continue;
                }
                $next[] = $g;
            }
            $store->write('games', $next);
        });
        if ($imgToDelete !== '') {
            UploadService::deleteUploadedFile($imgToDelete);
        }
        AuditService::log('admin', $adminId, $adminLabel, 'game_delete', 'game', (string) $id, ['title' => $title]);
    }

    public static function listProviders(): array
    {
        self::ensureProvidersSeeded();
        $rows = DataService::read('game_providers');
        usort($rows, static fn(array $a, array $b): int => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));
        return $rows;
    }

    public static function createProvider(string $code, string $name, bool $isActive, int $adminId, string $adminLabel): array
    {
        $c = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim($code)) ?? '');
        $n = substr(trim($name), 0, 80);
        if ($c === '' || $n === '') {
            throw new InvalidArgumentException('Provider code and name are required.');
        }
        $created = DataService::store()->transaction(static function (StorageInterface $store) use ($c, $n, $isActive): array {
            $rows = $store->read('game_providers');
            foreach ($rows as $p) {
                if (strtoupper((string) ($p['code'] ?? '')) === $c) {
                    throw new RuntimeException('Provider code already exists.');
                }
            }
            $entry = [
                'id' => $store->nextId($rows),
                'code' => $c,
                'name' => $n,
                'api_status' => GAME_AGGREGATOR_ENABLED ? 'sandbox' : 'not_connected',
                'is_active' => $isActive,
                'created_at' => now_iso(),
                'updated_at' => now_iso(),
            ];
            $rows[] = $entry;
            $store->write('game_providers', $rows);
            return $entry;
        });
        AuditService::log('admin', $adminId, $adminLabel, 'provider_create', 'game_provider', (string) $created['id'], ['code' => $c]);
        return $created;
    }

    public static function toggleProvider(int $id, bool $isActive, int $adminId, string $adminLabel): void
    {
        DataService::store()->transaction(static function (StorageInterface $store) use ($id, $isActive): void {
            $rows = $store->read('game_providers');
            foreach ($rows as $i => $p) {
                if ((int) ($p['id'] ?? 0) === $id) {
                    $rows[$i]['is_active'] = $isActive;
                    $rows[$i]['updated_at'] = now_iso();
                    $store->write('game_providers', $rows);
                    return;
                }
            }
            throw new RuntimeException('Provider not found.');
        });
        AuditService::log('admin', $adminId, $adminLabel, 'provider_toggle', 'game_provider', (string) $id, ['active' => $isActive]);
    }

    public static function deleteProvider(int $id, int $adminId, string $adminLabel): void
    {
        DataService::store()->transaction(static function (StorageInterface $store) use ($id): void {
            $rows = array_values(array_filter($store->read('game_providers'), static fn(array $p): bool => (int) ($p['id'] ?? 0) !== $id));
            $store->write('game_providers', $rows);
        });
        AuditService::log('admin', $adminId, $adminLabel, 'provider_delete', 'game_provider', (string) $id);
    }

    public static function launchStatus(int $gameId): array
    {
        $game = self::findGame($gameId);
        if (!$game) {
            return ['ok' => false, 'status' => 'not_found', 'message' => 'Game not found.'];
        }
        if (empty($game['is_active'])) {
            return ['ok' => false, 'status' => 'disabled', 'game' => $game, 'message' => 'This game is currently disabled by Admin.'];
        }
        if (!empty($game['maintenance_mode'])) {
            return ['ok' => false, 'status' => 'maintenance', 'game' => $game, 'message' => 'This game is temporarily in maintenance mode.'];
        }
        $demoOn = !array_key_exists('demo_enabled', $game) || !empty($game['demo_enabled']);
        $hasOfficial = (($game['demo_mode'] ?? 'original_demo') === 'official_url' && !empty($game['demo_launch_url']));
        if ($demoOn) {
            return [
                'ok' => true,
                'status' => $hasOfficial ? 'official_demo_url' : 'demo_original',
                'demo_ready' => true,
                'demo_url' => 'index.php?page=demo-game&id=' . (int) $game['id'],
                'official_api_connected' => GAME_AGGREGATOR_ENABLED && GAME_AGGREGATOR_URL !== '' && !empty($game['external_game_code']),
                'game' => $game,
                'message' => $hasOfficial
                    ? 'Official demo URL configured by Admin.'
                    : 'Free Play ready (non-cashable Virtual Points, strictly separate from BDT wallet). Official provider API not connected.',
            ];
        }
        return [
            'ok' => false,
            'status' => 'api_not_connected',
            'demo_ready' => false,
            'game' => $game,
            'message' => 'Demo play is disabled by Admin and Live Game Aggregator API is not connected yet.',
        ];
    }

    public static function bettingRecordsForUser(int $userId, string $dateRange = 'all', string $provider = 'all'): array
    {
        $rows = array_reverse(DataService::read('betting_records'));
        return array_values(array_filter($rows, static function (array $b) use ($userId, $dateRange, $provider): bool {
            if ((int) ($b['user_id'] ?? 0) !== $userId) {
                return false;
            }
            if ($provider !== '' && $provider !== 'all' && strtoupper((string) ($b['provider_code'] ?? '')) !== strtoupper($provider)) {
                return false;
            }
            return valid_date_match((string) ($b['bet_date'] ?? $b['created_at'] ?? ''), $dateRange);
        }));
    }

    public static function listAllBettingRecords(string $search = ''): array
    {
        $rows = array_reverse(DataService::read('betting_records'));
        $q = strtolower(trim($search));
        if ($q === '') {
            return $rows;
        }
        return array_values(array_filter($rows, static fn(array $b): bool =>
            str_contains(strtolower((string) ($b['round_id'] ?? '') . ' ' . ($b['game_title'] ?? '') . ' ' . ($b['provider_code'] ?? '') . ' ' . ($b['user_id'] ?? '')), $q)
        ));
    }

    private static function normalizeCategories(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }
        if (!is_array($raw)) {
            return ['Slots'];
        }
        $clean = [];
        foreach ($raw as $c) {
            $val = substr(trim((string) $c), 0, 32);
            if ($val !== '' && !in_array($val, $clean, true)) {
                $clean[] = $val;
            }
        }
        return empty($clean) ? ['Slots'] : $clean;
    }
}
