<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

/**
 * WordPress core sitemap (wp-sitemap-sondy-1.xml) listing every provider and
 * location detail URL. Only registered when All in One SEO is not active;
 * with AIOSEO the URLs are added to its page sitemap instead.
 */
class Powr_Dir_Sitemap_Provider extends WP_Sitemaps_Provider
{
    public function __construct()
    {
        $this->name = 'sondy';
        $this->object_type = 'sondy';
    }

    /**
     * @param int $page_num
     * @param string $object_subtype
     * @return array<int, array<string, string>>
     */
    public function get_url_list($page_num, $object_subtype = '')
    {
        $per_page = (int) wp_sitemaps_get_max_urls($this->object_type);
        $offset = ((int) $page_num - 1) * $per_page;
        $list = [];

        foreach (array_slice(Powr_Dir_Seo::sitemap_urls(), $offset, $per_page) as $url) {
            $list[] = [
                'loc' => $url['loc'],
                'lastmod' => $url['lastmod'],
            ];
        }

        return $list;
    }

    /**
     * @param string $object_subtype
     * @return int
     */
    public function get_max_num_pages($object_subtype = '')
    {
        $per_page = max(1, (int) wp_sitemaps_get_max_urls($this->object_type));

        return (int) ceil(count(Powr_Dir_Seo::sitemap_urls()) / $per_page);
    }
}
