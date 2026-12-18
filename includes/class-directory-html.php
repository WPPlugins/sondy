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
    private const ICON_SOCIAL_DEFAULT = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 0 20 15.3 15.3 0 0 1 0-20z"/></svg>';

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
        $map = self::service_links_map();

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

    /**
     * Render each <li> of a saved rich-text list (conditions treated,
     * services offered, procedures performed) as a .pd-chip, same look as
     * the Specialties chips. Items that match a "Service & Condition Links"
     * label link to that page; the rest render as plain chips.
     */
    public static function chip_list_items(string $html): string
    {
        if (stripos($html, '<li') === false) {
            return '';
        }

        $map = self::service_links_map();
        $chips = '';

        preg_match_all('#<li(?:\s[^>]*)?>(.*?)</li>#is', $html, $matches);
        foreach ($matches[1] as $item) {
            if (preg_match('#<a[^>]*href="([^"]*)"[^>]*>(.*?)</a>#is', $item, $link_match)) {
                $label = trim(wp_strip_all_tags($link_match[2]));
                if ($label === '') {
                    continue;
                }
                $chips .= '<a class="pd-chip" href="' . esc_url($link_match[1]) . '">' . esc_html($label) . '</a>';
                continue;
            }

            $chips .= self::chip_for_label(trim(wp_strip_all_tags($item)), $map);
        }

        return $chips !== '' ? '<div class="pd-chip-grid">' . $chips . '</div>' : '';
    }

    /**
     * One Specialties/Services chip: a clickable .pd-chip link when the label
     * matches a "Service & Condition Links" mapping, otherwise a plain,
     * visually "not linked yet" .pd-chip span.
     *
     * @param array<string, string>|null $map Pass the already-loaded map when rendering many chips in a loop.
     */
    public static function chip_for_label(string $label, ?array $map = null): string
    {
        $label = trim($label);
        if ($label === '') {
            return '';
        }

        $map ??= self::service_links_map();
        $key = self::match_key(html_entity_decode($label, ENT_QUOTES, 'UTF-8'));

        if (isset($map[$key])) {
            return '<a class="pd-chip" href="' . esc_url($map[$key]) . '">' . esc_html($label) . '</a>';
        }

        return '<span class="pd-chip" title="Link coming soon">' . esc_html($label) . '</span>';
    }

    /**
     * @return array<string, string> Label (lowercased, collapsed whitespace) => URL.
     */
    private static function service_links_map(): array
    {
        $map = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) get_option('powr_dir_service_links', '')) ?: [] as $line) {
            $parts = array_map('trim', explode('|', $line, 2));
            if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
                $map[self::match_key($parts[0])] = $parts[1];
            }
        }

        return $map;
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

        $specialty_labels = self::subtitle_specialties($p);
        $specialty_html = $specialty_labels !== []
            ? '<p class="provider-card__specialty">' . esc_html(implode(', ', $specialty_labels)) . '</p>'
            : '';
        $name_html = '<h2 class="provider-card__name">' . self::name_link(
            esc_html($name) . ' <span class="provider-card__credentials">' . esc_html($credentials) . '</span>',
            (string) ($p['profileUrl'] ?? '')
        ) . '</h2>'
            . $specialty_html;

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
     * Catalog specialty names in API order. A string or other legacy value is ignored.
     *
     * @param mixed $value
     * @return list<string>
     */
    private static function catalog_specialty_labels($value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $labels = [];
        foreach ($value as $item) {
            if (is_array($item)) {
                continue;
            }
            $label = trim((string) $item);
            if ($label !== '') {
                $labels[] = $label;
            }
        }

        return $labels;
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

    public static function cdn_headshots_only(): bool
    {
        return (int) get_option('powr_cdn_headshots_enabled', 0) === 1;
    }

    public static function is_cdn_headshot_url(string $url): bool
    {
        $scheme = strtolower((string) wp_parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        if ($scheme !== 'https' || $host === '') {
            return false;
        }

        if ($host === 'cdn.sondy.io') {
            return true;
        }

        $suffix = '.cdn.sondy.io';

        return strlen($host) > strlen($suffix) && substr($host, -strlen($suffix)) === $suffix;
    }

    /**
     * Profile photo. Existing URLs pass through until the CDN-only setting is on.
     */
    public static function display_provider_photo(string $photo, string $gender = ''): string
    {
        $photo = trim($photo);
        if (! self::cdn_headshots_only()) {
            return $photo;
        }

        if (self::is_cdn_headshot_url($photo)) {
            return $photo;
        }

        $filename = strtolower($gender) === 'female' ? 'placeholder-female.png' : 'placeholder-male.png';

        return POWR_DIR_URL . 'assets/images/' . $filename;
    }

    /**
     * Temporary debug aid: prints both possible raw social-link shapes the
     * API might have sent back (socialLinks list, social_links map) plus
     * what we normalized them to, only for logged-in administrators and
     * only when ?pd_debug=1 is in the URL, so it's harmless to leave in.
     *
     * @param array<string, mixed> $record
     */
    public static function debug_social_links(array $record): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only debug toggle, no state is changed.
        if (! isset($_GET['pd_debug']) || ! current_user_can('manage_options')) {
            return '';
        }

        $dump = [
            'socialLinks (camelCase list, raw)' => $record['socialLinks'] ?? 'MISSING',
            'social_links (snake_case map, raw)' => $record['social_links'] ?? 'MISSING',
            'normalized' => self::normalize_social_links($record),
            'ALL top-level keys the API actually returned for this record' => array_keys($record),
            'FULL raw record' => $record,
        ];

        return '<pre style="margin:16px 0;padding:16px;background:#111;color:#8f8;'
            . 'font-size:12px;line-height:1.5;overflow:auto;max-height:400px;border-radius:8px;">'
            . 'pd_debug: '
            . esc_html(wp_json_encode($dump, JSON_PRETTY_PRINT) ?: 'encode failed')
            . '</pre>';
    }

    /**
     * Renders a provider/location's social links as a row of icon links.
     * Used by both provider-detail.php and location-detail.php.
     *
     * Accepts the whole provider/location record (not just a sub-array)
     * because the API has been described two different ways and we don't
     * yet know for certain which one it actually sends:
     *   - socialLinks: [{platform, label, url}, ...]   (camelCase list)
     *   - social_links: {linkedin: url, facebook: url, ...}  (snake_case map,
     *     matching the admin form's field names seen in its HTML)
     * Both are normalized into the same icon row so this keeps working
     * whichever shape turns out to be the real one.
     *
     * @param array<string, mixed> $record
     */
    public static function social_links(array $record): string
    {
        $icons = self::social_icon_map();
        $items = '';

        foreach (self::normalize_social_links($record) as $link) {
            $url = trim((string) ($link['url'] ?? ''));
            if ($url === '') {
                continue;
            }

            $platform = strtolower(trim((string) ($link['platform'] ?? '')));
            $label = trim((string) ($link['label'] ?? ''));
            if ($label === '') {
                $label = $platform !== '' ? ucfirst($platform) : __('Social link', 'sondy');
            }
            $icon = $icons[$platform] ?? self::ICON_SOCIAL_DEFAULT;

            $items .= sprintf(
                '<a class="pd-social-links__item" href="%1$s" target="_blank" rel="noopener noreferrer" aria-label="%2$s" title="%2$s">%3$s</a>',
                esc_url($url),
                esc_attr($label),
                $icon // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG from self::social_icon_map(), not user input.
            );
        }

        if ($items === '') {
            return '';
        }

        return '<div class="pd-social-links">' . $items . '</div>';
    }

    /**
     * @param array<string, mixed> $record
     * @return list<array{platform: string, label: string, url: string}>
     */
    private static function normalize_social_links(array $record): array
    {
        $entries = [];

        $list_shape = is_array($record['socialLinks'] ?? null) ? $record['socialLinks'] : [];
        foreach ($list_shape as $link) {
            $link = is_array($link) ? $link : [];
            $entries[] = [
                'platform' => (string) ($link['platform'] ?? ''),
                'label' => (string) ($link['label'] ?? ''),
                'url' => (string) ($link['url'] ?? ''),
            ];
        }

        if ($entries !== []) {
            return $entries;
        }

        $map_shape = is_array($record['social_links'] ?? null) ? $record['social_links'] : [];
        foreach ($map_shape as $platform => $value) {
            if (is_array($value)) {
                // In case this shape also nests {url, label} per platform.
                $entries[] = [
                    'platform' => (string) $platform,
                    'label' => (string) ($value['label'] ?? ''),
                    'url' => (string) ($value['url'] ?? ''),
                ];
                continue;
            }

            $entries[] = [
                'platform' => (string) $platform,
                'label' => '',
                'url' => (string) $value,
            ];
        }

        return $entries;
    }

    /**
     * @return array<string, string>
     */
    private static function social_icon_map(): array
    {
        return [
            'facebook' => '<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M14 9h2.5V6.2c-.4-.1-1.6-.2-2.9-.2-2.9 0-4.8 1.8-4.8 5v2.5H6v3.2h2.8V21h3.3v-4.3h2.7l.4-3.2h-3.1V11c0-.9.3-1.5 1.9-1.5Z"/></svg>',
            'instagram' => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r="1" fill="currentColor" stroke="none"/></svg>',
            'linkedin' => '<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><rect x="4" y="9" width="3" height="10"/><circle cx="5.5" cy="5" r="1.8"/><path d="M10 9h3v1.6c.6-1 1.8-1.8 3.4-1.8 3 0 4.1 2 4.1 5.1V19h-3v-4.6c0-1.3-.3-2.4-1.8-2.4-1.5 0-2.1 1-2.1 2.4V19h-3V9z"/></svg>',
            'youtube' => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="5" width="20" height="14" rx="4"/><polygon points="10,9 16,12 10,15" fill="currentColor" stroke="none"/></svg>',
            'twitter' => '<svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="4" y1="4" x2="20" y2="20"/><line x1="20" y1="4" x2="4" y2="20"/></svg>',
            'tiktok' => '<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M14.5 3.5h2.7c.2 1.6 1.2 2.9 2.8 3.4v2.7c-1.1 0-2.1-.3-3-.9v5.4c0 3-2.4 5.4-5.4 5.4S5.2 17.1 5.2 14.1c0-3 2.4-5.4 5.4-5.4.3 0 .6 0 .9.1v2.8c-.3-.1-.6-.1-.9-.1-1.5 0-2.7 1.2-2.7 2.7s1.2 2.7 2.7 2.7 2.7-1.2 2.7-2.7V3.5Z"/></svg>',
            'threads' => '<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M12 4c-4.4 0-7 3-7 8s2.6 8 7 8c3.6 0 5.8-1.8 6.3-5l-2-.4c-.4 2-1.7 3.4-4.3 3.4-2.9 0-4.6-1.9-4.9-5.1.6.3 1.4.5 2.3.5 3 0 5-1.6 5-4 0-2.1-1.6-3.6-4-3.6-1.6 0-2.9.6-3.7 1.7.4-2 1.9-3.1 4.3-3.1 1 0 1.9.2 2.6.6l.8-1.8C13.7 4.2 12.9 4 12 4Zm-.8 6.4c1.2 0 1.9.6 1.9 1.6 0 1.1-.9 1.7-2.4 1.7-.7 0-1.3-.1-1.8-.3.1-1.8 1-3 2.3-3Z"/></svg>',
        ];
    }

    /**
     * @param array<string, mixed> $p
     * @param array{male?: string, female?: string} $placeholders
     */
    private static function provider_photo(array $p, array $placeholders): string
    {
        $photo = trim((string) ($p['photo'] ?? ''));
        if (self::cdn_headshots_only() && ! self::is_cdn_headshot_url($photo)) {
            $photo = '';
        }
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

    /**
     * Line under the name: Primary and Secondary only.
     *
     * @param array<string, mixed> $provider
     * @return list<string>
     */
    private static function subtitle_specialties(array $provider): array
    {
        if (array_key_exists('primarySpecialty', $provider) || array_key_exists('secondarySpecialty', $provider)) {
            $labels = [];
            foreach (['primarySpecialty', 'secondarySpecialty'] as $key) {
                $label = trim((string) ($provider[$key] ?? ''));
                if ($label !== '') {
                    $labels[] = $label;
                }
            }

            return $labels;
        }

        $labels = [];
        foreach (array_slice((array) ($provider['specialties'] ?? []), 0, 2) as $label) {
            $label = trim((string) $label);
            if ($label !== '') {
                $labels[] = $label;
            }
        }

        return $labels;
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
