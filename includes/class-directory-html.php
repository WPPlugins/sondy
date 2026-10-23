<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Server-side first render of directory cards + pagination.
 *
 * Mirrors cardTemplate() in assets/js/directory.js and
 * assets/js/location-directory.js (grid view, default sort) so crawlers that
 * do not run JavaScript (AI search bots) see the provider/location links.
 * The scripts re-render the same markup on boot; keep both in sync.
 */
final class Powr_Dir_Directory_Html
{
    private const PAGE_SIZE = 12;

    private const ICON_PIN = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>';
    private const ICON_GLOBE = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 0 20 15.3 15.3 0 0 1 0-20z"/></svg>';
    private const ICON_PHONE = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';
    private const ICON_CHECK = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
    private const ICON_VIDEO = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="14" height="12" rx="2"/><polygon points="23 7 16 12 23 17 23 7"/></svg>';

    /**
     * @param list<array<string, mixed>> $providers Output of normalize_directory_provider().
     * @param array{male?: string, female?: string} $placeholders
     * @return array{cards: string, count: int, pagination: string}
     */
    public static function providers(array $providers, bool $simplified, array $placeholders): array
    {
        $list = self::sort_providers($providers, $simplified);

        [$slice, $page, $pages] = self::paginate($list, $simplified);

        $cards = '';
        foreach ($slice as $index => $provider) {
            $cards .= self::provider_card($provider, $placeholders, $index);
        }

        return [
            'cards' => $cards,
            'count' => count($list),
            'pagination' => $simplified ? '' : self::pagination($page, $pages),
        ];
    }

    /**
     * Link <li> items whose text matches a label in the "Service & Condition
     * Links" setting to that page on the site. Items that already contain a
     * link, or have no mapping, are left as they are.
     */
    public static function link_list_items(string $html): string
    {
        $map = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) get_option('powr_dir_service_links', '')) ?: [] as $line) {
            $parts = array_map('trim', explode('|', $line, 2));
            if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
                $map[self::match_key($parts[0])] = $parts[1];
            }
        }

        if ($map === [] || stripos($html, '<li') === false) {
            return $html;
        }

        return (string) preg_replace_callback('#<li(\s[^>]*)?>(.*?)</li>#is', static function (array $m) use ($map): string {
            $key = self::match_key(html_entity_decode(wp_strip_all_tags($m[2]), ENT_QUOTES, 'UTF-8'));
            if (! isset($map[$key]) || stripos($m[2], '<a') !== false) {
                return $m[0];
            }

            return '<li' . $m[1] . '><a href="' . esc_url($map[$key]) . '">' . $m[2] . '</a></li>';
        }, $html);
    }

    private static function match_key(string $label): string
    {
        return strtolower(trim((string) preg_replace('/\s+/u', ' ', $label)));
    }

    /**
     * One linked provider card for embedding in other pages ([powr_provider_card]).
     *
     * @param array<string, mixed> $provider Output of normalize_directory_provider().
     * @param array{male?: string, female?: string} $placeholders
     */
    public static function embed_card(array $provider, array $placeholders): string
    {
        // Index past the first row: embedded cards are usually below the fold, so lazy-load.
        return self::provider_card($provider, $placeholders, self::PAGE_SIZE);
    }

    /**
     * Display order of the provider directory (also used for its ItemList schema).
     *
     * @param list<array<string, mixed>> $providers Rows with at least a 'name'.
     * @return list<array<string, mixed>>
     */
    public static function sort_providers(array $providers, bool $simplified): array
    {
        $list = array_values($providers);
        if (! $simplified) {
            usort($list, static function (array $a, array $b): int {
                return strcasecmp(self::last_name($a), self::last_name($b))
                    ?: strcasecmp(self::first_name($a), self::first_name($b));
            });
        }

        return $list;
    }

    /**
     * @param list<array<string, mixed>> $locations Output of normalize_directory_location().
     * @return array{cards: string, count: int, pagination: string}
     */
    public static function locations(array $locations, bool $simplified): array
    {
        $list = $locations;
        if (! $simplified) {
            usort($list, static function (array $a, array $b): int {
                return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
            });
        }

        [$slice, $page, $pages] = self::paginate($list, $simplified);

        $cards = '';
        foreach ($slice as $location) {
            $cards .= self::location_card($location);
        }

        return [
            'cards' => $cards,
            'count' => count($list),
            'pagination' => $simplified ? '' : self::pagination($page, $pages),
        ];
    }

    /**
     * @param list<array<string, mixed>> $list
     * @return array{0: list<array<string, mixed>>, 1: int, 2: int}
     */
    private static function paginate(array $list, bool $simplified): array
    {
        if ($simplified) {
            return [$list, 1, 1];
        }

        $pages = max(1, (int) ceil(count($list) / self::PAGE_SIZE));
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination param.
        $page = isset($_GET['pd_page']) ? absint(wp_unslash($_GET['pd_page'])) : 1;
        $page = min(max(1, $page), $pages);

        return [array_slice($list, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE), $page, $pages];
    }

    /**
     * Crawlable page links; directory.js swaps them for its buttons on boot.
     */
    private static function pagination(int $page, int $pages): string
    {
        if ($pages <= 1) {
            return '';
        }

        $base = remove_query_arg('pd_page');
        $link = static function (int $n) use ($base): string {
            return $n <= 1 ? $base : add_query_arg('pd_page', $n, $base);
        };

        $html = $page > 1
            ? '<a class="pd-pagination__btn" href="' . esc_url($link($page - 1)) . '">' . esc_html__('Prev', 'sondy') . '</a>'
            : '';

        for ($i = 1; $i <= $pages; $i++) {
            $html .= '<a class="pd-pagination__btn' . ($i === $page ? ' is-active" aria-current="page' : '') . '" href="' . esc_url($link($i)) . '">' . $i . '</a>';
        }

        if ($page < $pages) {
            $html .= '<a class="pd-pagination__btn" href="' . esc_url($link($page + 1)) . '">' . esc_html__('Next', 'sondy') . '</a>';
        }

        return $html;
    }

    /**
     * @param array<string, mixed> $p
     * @param array{male?: string, female?: string} $placeholders
     */
    private static function provider_card(array $p, array $placeholders, int $index): string
    {
        $name = (string) ($p['name'] ?? '');
        $credentials = (string) ($p['credentials'] ?? '');
        $condition = trim((string) ($p['acceptingCondition'] ?? ''));
        $accepting = ! empty($p['accepting']);

        $badges = '';
        if ($accepting) {
            $badges .= '<span class="pd-badge pd-badge--success">' . self::ICON_CHECK . ' Accepting New Patients</span>';
            if ($condition !== '') {
                $badges .= '<span class="pd-badge pd-badge--neutral">' . esc_html($condition) . '</span>';
            }
        }
        if (! empty($p['video'])) {
            $badges .= '<span class="pd-badge pd-badge--neutral">' . self::ICON_VIDEO . ' Telehealth</span>';
        }
        foreach ((array) ($p['customTabs'] ?? []) as $title) {
            $badges .= '<span class="pd-badge pd-badge--pill-outline">' . esc_html((string) $title) . '</span>';
        }

        $locations = array_map('strval', (array) ($p['locations'] ?? []));
        $location_label = $locations !== []
            ? implode(' &bull; ', array_map('esc_html', $locations))
            : esc_html((string) ($p['location'] ?? ''));

        $meta = '<li>' . self::ICON_PIN . ' ' . $location_label . '</li>'
            . '<li>' . self::ICON_GLOBE . ' ' . esc_html(implode(', ', array_map('strval', (array) ($p['languages'] ?? [])))) . '</li>'
            . self::phone_meta((string) ($p['phone'] ?? ''));

        $booking_url = trim((string) ($p['bookingUrl'] ?? ''));
        $actions = '<a class="pd-btn pd-btn--outline" href="' . esc_url((string) ($p['profileUrl'] ?? '#')) . '">View Profile</a>'
            . ($booking_url !== ''
                ? '<a class="pd-btn pd-btn--primary" href="' . esc_url($booking_url) . '" target="_blank" rel="noopener">Book Appointment</a>'
                : '');

        $photo_src = self::provider_photo($p, $placeholders);
        $photo = $photo_src !== ''
            ? '<img class="pd-avatar pd-avatar--sm" src="' . esc_url($photo_src) . '" alt="' . esc_attr(self::display_name($name, $credentials)) . '"' . self::img_loading($index) . ' width="160" height="200">'
            : '<div class="pd-avatar pd-avatar--sm" aria-hidden="true"></div>';
        $photo = self::photo_link($photo, (string) ($p['profileUrl'] ?? ''));

        $name_html = '<h2 class="provider-card__name">' . self::name_link(
            esc_html($name) . ' <span class="provider-card__credentials">' . esc_html($credentials) . '</span>',
            (string) ($p['profileUrl'] ?? '')
        ) . '</h2>'
            . '<p class="provider-card__specialty">' . esc_html(implode(', ', array_map('strval', (array) ($p['specialties'] ?? [])))) . '</p>';

        return '<article class="provider-card pd-panel provider-card--grid">'
            . '<div class="provider-card__top">' . $photo
            . '<div class="provider-card__info">' . $name_html
            . '<div class="provider-card__badges">' . $badges . '</div>'
            . '</div></div>'
            . '<div class="provider-card__meta"><ul class="pd-meta-list">' . $meta . '</ul></div>'
            . '<div class="provider-card__actions">' . $actions . '</div>'
            . '</article>';
    }

    /**
     * @param array<string, mixed> $loc
     */
    private static function location_card(array $loc): string
    {
        $meta = '<li>' . self::ICON_PIN . ' ' . esc_html((string) (($loc['fullAddress'] ?? '') ?: ($loc['building'] ?? ''))) . '</li>'
            . self::phone_meta((string) ($loc['phone'] ?? ''));

        $actions = '<a class="pd-btn pd-btn--outline" href="' . esc_url((string) ($loc['detailUrl'] ?? '#')) . '">View Details</a>'
            . '<a class="pd-btn pd-btn--primary" href="' . esc_url((string) ($loc['directionsUrl'] ?? '#')) . '" target="_blank" rel="noopener">Get Directions</a>';

        $services = array_map('strval', (array) ($loc['services'] ?? []));
        $shown = array_slice($services, 0, 3);
        $more = count($services) - count($shown);
        $specialty_html = $shown !== []
            ? '<p class="location-card__specialty">' . esc_html(implode(', ', $shown))
                . ($more > 0 ? ' <span class="location-card__specialty-more">+' . $more . ' more</span>' : '')
                . '</p>'
            : '';

        $type = (string) ($loc['type'] ?? '');
        $name_html = '<h2 class="location-card__name">' . self::name_link(esc_html((string) ($loc['name'] ?? '')), (string) ($loc['detailUrl'] ?? '')) . '</h2>'
            . ($type !== '' ? '<p class="location-card__subtitle">' . esc_html($type) . '</p>' : '')
            . $specialty_html;

        return '<article class="location-card pd-panel location-card--grid">'
            . '<div class="location-card__top"><div class="location-card__info">' . $name_html . '</div></div>'
            . '<div class="location-card__meta"><ul class="pd-meta-list">' . $meta . '</ul></div>'
            . '<div class="location-card__actions">' . $actions . '</div>'
            . '</article>';
    }

    /**
     * Card names link to the detail page so crawlers get descriptive anchor
     * text, not only the generic "View Profile" button.
     */
    private static function name_link(string $inner_html, string $url): string
    {
        $url = trim($url);

        return $url !== '' && $url !== '#' ? '<a href="' . esc_url($url) . '">' . $inner_html . '</a>' : $inner_html;
    }

    /**
     * The photo links to the profile too. The link is display:contents so the
     * card layout is unchanged, and hidden from keyboard/screen readers because
     * the name link right next to it goes to the same URL.
     */
    private static function photo_link(string $photo_html, string $url): string
    {
        $url = trim($url);

        return $url !== '' && $url !== '#'
            ? '<a class="provider-card__photo-link" href="' . esc_url($url) . '" tabindex="-1" aria-hidden="true">' . $photo_html . '</a>'
            : $photo_html;
    }

    private static function phone_meta(string $raw): string
    {
        $display = Powr_Dir_Phone::display($raw);
        $tel = Powr_Dir_Phone::tel($raw);

        if ($display === '') {
            return '<li>' . self::ICON_PHONE . ' </li>';
        }
        if ($tel === '') {
            return '<li>' . self::ICON_PHONE . ' ' . esc_html($display) . '</li>';
        }

        return '<li>' . self::ICON_PHONE . ' <a href="' . esc_url('tel:' . $tel) . '">' . esc_html($display) . '</a></li>';
    }

    /**
     * @param array<string, mixed> $p
     * @param array{male?: string, female?: string} $placeholders
     */
    private static function provider_photo(array $p, array $placeholders): string
    {
        $photo = trim((string) ($p['photo'] ?? ''));
        if ($photo !== '' && strpos($photo, '/images/providers/placeholder-') === false) {
            return $photo;
        }

        if (strtolower((string) ($p['gender'] ?? '')) === 'female' && ! empty($placeholders['female'])) {
            return (string) $placeholders['female'];
        }

        return (string) ($placeholders['male'] ?? '');
    }

    /**
     * First row loads eagerly (LCP); the rest lazily.
     */
    private static function img_loading(int $index): string
    {
        return $index < 4 ? ' decoding="async"' : ' loading="lazy" decoding="async"';
    }

    private static function display_name(string $name, string $credentials): string
    {
        return $credentials !== '' ? $name . ', ' . $credentials : $name;
    }

    /**
     * @param array<string, mixed> $p
     */
    private static function last_name(array $p): string
    {
        $parts = preg_split('/\s+/', trim((string) ($p['name'] ?? ''))) ?: [];

        return (string) end($parts);
    }

    /**
     * @param array<string, mixed> $p
     */
    private static function first_name(array $p): string
    {
        $parts = preg_split('/\s+/', trim((string) ($p['name'] ?? ''))) ?: [];

        return (string) ($parts[0] ?? '');
    }
}
