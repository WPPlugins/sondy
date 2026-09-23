<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Apply provider/location Meta Title and Meta Description on public detail pages.
 */
class Powr_Dir_Seo
{
    public static function init(): void
    {
        add_action('template_redirect', [self::class, 'maybe_apply_meta']);
    }

    public static function maybe_apply_meta(): void
    {
        try {
            $entity = self::resolve_detail_entity();
            if ($entity === null) {
                return;
            }

            [$slug, $type] = $entity;
            if ($slug === '') {
                return;
            }

            $client = new Powr_Dir_Api_Client();
            if (! $client->is_configured()) {
                return;
            }

            $raw = $type === 'provider'
                ? $client->get_provider($slug)
                : $client->get_location($slug);

            if (is_wp_error($raw) || ! is_array($raw)) {
                return;
            }

            $title = trim((string) ($raw['metaTitle'] ?? ''));
            $description = trim((string) ($raw['metaDescription'] ?? ''));

            if ($title !== '') {
                add_filter('pre_get_document_title', static function () use ($title): string {
                    return $title;
                }, 20);
            }

            if ($description !== '') {
                add_action('wp_head', static function () use ($description): void {
                    printf(
                        '<meta name="description" content="%s" />' . "\n",
                        esc_attr($description)
                    );
                }, 1);
            }
        } catch (Throwable $e) {
            // Never break page rendering for SEO meta failures.
        }
    }

    /**
     * @return array{0: string, 1: 'provider'|'location'}|null
     */
    private static function resolve_detail_entity(): ?array
    {
        $provider_page_id = (int) get_option('powr_detail_page_id', 0);
        $location_page_id = (int) get_option('powr_location_listing_page_id', 0);

        $provider_slug = sanitize_title((string) get_query_var(Powr_Dir_Rewrites::QUERY_VAR_PROVIDER));
        if ($provider_page_id > 0 && is_page($provider_page_id) && $provider_slug !== '') {
            return [$provider_slug, 'provider'];
        }

        $location_slug = sanitize_title((string) get_query_var(Powr_Dir_Rewrites::QUERY_VAR_LOCATION));
        if ($location_page_id > 0 && is_page($location_page_id) && $location_slug !== '') {
            return [$location_slug, 'location'];
        }

        return null;
    }
}
