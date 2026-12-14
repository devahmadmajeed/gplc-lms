<?php

namespace App\Support;

use App\Models\User;

/**
 * Permission keys for assistant accounts. Administrators have full access.
 */
final class StaffPermissions
{
    public const STUDENTS = 'students';

    public const FEES = 'fees';

    public const ACADEMIC = 'academic';

    public const OPERATIONS = 'operations';

    public const ACCOUNTS = 'accounts';

    public const PORTALS = 'portals';

    public const SYSTEM = 'system';

    /** @var string Only full administrators (not assistants). */
    public const ADMIN_ONLY = '_admin_only';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return config('lms.staff_permission_labels', []);
    }

    /**
     * @return list<string>
     */
    public static function assignableKeys(): array
    {
        return array_keys(self::labels());
    }

    public static function permissionForRoute(?string $routeName): ?string
    {
        if ($routeName === null || $routeName === '') {
            return self::ADMIN_ONLY;
        }

        $map = config('lms.staff_route_permissions', []);

        foreach ($map as $pattern => $permission) {
            if ($permission === null) {
                if ($routeName === $pattern) {
                    return null;
                }

                continue;
            }

            if (str_ends_with($pattern, '.*')) {
                $prefix = substr($pattern, 0, -1);
                if (str_starts_with($routeName, $prefix)) {
                    return $permission;
                }

                continue;
            }

            if ($routeName === $pattern) {
                return $permission;
            }
        }

        return self::ADMIN_ONLY;
    }

    public static function userCanAccessRoute(User $user, ?string $routeName): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isLibrarian()) {
            return self::librarianCanAccessRoute($routeName);
        }

        if (! $user->isAssistant()) {
            return false;
        }

        $permission = self::permissionForRoute($routeName);

        if ($permission === self::ADMIN_ONLY) {
            return false;
        }

        if ($permission === null) {
            return true;
        }

        return $user->hasStaffPermission($permission);
    }

    public static function librarianCanAccessRoute(?string $routeName): bool
    {
        if ($routeName === null || $routeName === '') {
            return false;
        }

        if (in_array($routeName, ['librarian.profile.edit', 'librarian.profile.update', 'logout.librarian'], true)) {
            return true;
        }

        return str_starts_with($routeName, 'librarian.');
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public static function filterNavItems(array $items, User $user): array
    {
        $filtered = [];

        foreach ($items as $item) {
            if (($item['type'] ?? '') === 'group') {
                $groupItems = self::filterNavItems($item['items'] ?? [], $user);
                if ($groupItems === []) {
                    continue;
                }

                $copy = $item;
                $copy['items'] = $groupItems;
                $filtered[] = $copy;

                continue;
            }

            if (! empty($item['admin_only']) && ! $user->isAdmin()) {
                continue;
            }

            if (! self::userCanAccessRoute($user, $item['route'] ?? null)) {
                continue;
            }

            $filtered[] = $item;
        }

        return $filtered;
    }

    private static function assistantCanSeeNavBlock(string $blockId, User $user): bool
    {
        if ($blockId === 'portals' || $blockId === '') {
            return true;
        }

        if ($blockId === 'attendance' || $blockId === 'exam') {
            return $user->hasStaffPermission(self::ACADEMIC);
        }

        if ($blockId === 'semester-hub') {
            return $user->hasStaffPermission(self::FEES)
                || $user->hasStaffPermission(self::STUDENTS)
                || $user->hasStaffPermission(self::ACADEMIC)
                || $user->hasStaffPermission(self::OPERATIONS);
        }

        if ($blockId === 'accounts') {
            return $user->hasStaffPermission(self::ACCOUNTS);
        }

        return $user->hasStaffPermission($blockId);
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return list<array<string, mixed>>
     */
    public static function filterNavBlocks(array $blocks, User $user): array
    {
        if ($user->isAdmin()) {
            return $blocks;
        }

        if ($user->isLibrarian()) {
            return self::filterLibrarianNavBlocks($blocks, $user);
        }

        if (! $user->isAssistant()) {
            return $blocks;
        }

        $filtered = [];

        foreach ($blocks as $block) {
            $blockId = (string) ($block['id'] ?? '');
            if (($block['type'] ?? '') === 'flat') {
                $filtered[] = $block;

                continue;
            }

            if (! self::assistantCanSeeNavBlock($blockId, $user)) {
                continue;
            }

            $items = self::filterNavItems($block['items'] ?? [], $user);
            if ($items !== []) {
                $copy = $block;
                $copy['items'] = $items;
                $filtered[] = $copy;
            }
        }

        return $filtered;
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return list<array<string, mixed>>
     */
    private static function filterLibrarianNavBlocks(array $blocks, User $user): array
    {
        $filtered = [];

        foreach ($blocks as $block) {
            $blockId = (string) ($block['id'] ?? '');
            if (($block['type'] ?? '') === 'flat') {
                $items = self::filterNavItems($block['items'] ?? [], $user);
                $items = array_map(static function (array $item): array {
                    if (($item['route'] ?? '') === 'dashboard') {
                        $item['route'] = 'librarian.dashboard';
                        $item['pattern'] = ['librarian.dashboard', 'dashboard'];
                    }

                    return $item;
                }, $items);
                if ($items !== []) {
                    $copy = $block;
                    $copy['items'] = $items;
                    $filtered[] = $copy;
                }

                continue;
            }

            if ($blockId !== 'library') {
                continue;
            }

            $items = array_map(static function (array $item): array {
                $route = (string) ($item['route'] ?? '');
                if (str_starts_with($route, 'library.')) {
                    $item['route'] = 'librarian.'.substr($route, strlen('library.'));
                }
                if (isset($item['pattern'])) {
                    $patterns = is_array($item['pattern']) ? $item['pattern'] : [$item['pattern']];
                    $item['pattern'] = array_map(
                        static fn (string $pattern): string => str_starts_with($pattern, 'library.')
                            ? 'librarian.'.substr($pattern, strlen('library.'))
                            : str_replace('library.', 'librarian.', $pattern),
                        $patterns
                    );
                }

                return $item;
            }, $block['items'] ?? []);
            $items = self::filterNavItems($items, $user);
            if ($items !== []) {
                $copy = $block;
                $copy['items'] = $items;
                $copy['open_patterns'] = ['librarian.*'];
                $filtered[] = $copy;
            }
        }

        return $filtered;
    }

    /**
     * @param  list<string>|null  $submitted
     * @return list<string>
     */
    public static function normalizeSubmitted(?array $submitted): array
    {
        if ($submitted === null) {
            return [];
        }

        $allowed = self::assignableKeys();

        return array_values(array_unique(array_values(array_intersect($submitted, $allowed))));
    }
}
