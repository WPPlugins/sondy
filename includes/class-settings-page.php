<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

class Powr_Dir_Settings_Page
{
    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'register_menu']);
        add_action('admin_init', [self::class, 'register_settings']);
        add_action('wp_ajax_powr_dir_test_connection', [self::class, 'ajax_test_connection']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_admin']);
    }

    public static function register_menu(): void
    {
        add_options_page(
            __('Sondy', 'sondy'),
            __('Sondy', 'sondy'),
            'manage_options',
            'powrpractice-api',
            [self::class, 'render_page']
        );
    }

    public static function register_settings(): void
    {
        register_setting('powr_dir_settings', 'powr_api_base_url', [
            'type' => 'string',
            'sanitize_callback' => 'esc_url_raw',
            'default' => '',
        ]);

        register_setting('powr_dir_settings', 'powr_api_token', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '',
        ]);

        register_setting('powr_dir_settings', 'powr_detail_page_id', [
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => 0,
        ]);

        register_setting('powr_dir_settings', 'powr_location_listing_page_id', [
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => 0,
        ]);

        register_setting('powr_dir_settings', 'powr_small_practice_mode', [
            'type' => 'boolean',
            'sanitize_callback' => static function ($value): int {
                return ! empty($value) ? 1 : 0;
            },
            'default' => 0,
        ]);

        register_setting('powr_dir_settings', 'powr_provider_simplify_max', [
            'type' => 'integer',
            'sanitize_callback' => static function ($value): int {
                $n = absint($value);

                return $n > 0 ? $n : 3;
            },
            'default' => 3,
        ]);

        register_setting('powr_dir_settings', 'powr_location_simplify_max', [
            'type' => 'integer',
            'sanitize_callback' => static function ($value): int {
                $n = absint($value);

                return $n > 0 ? $n : 3;
            },
            'default' => 3,
        ]);

        register_setting('powr_dir_settings', 'powr_cdn_headshots_enabled', [
            'type' => 'boolean',
            'sanitize_callback' => static function ($value): int {
                return ! empty($value) ? 1 : 0;
            },
            'default' => 0,
        ]);

        register_setting('powr_dir_settings', 'powr_dir_service_links', [
            'type' => 'string',
            'sanitize_callback' => [self::class, 'sanitize_service_links'],
            'default' => '',
        ]);
    }

    /**
     * One "Label | URL" pair per line; invalid lines are dropped.
     *
     * @param mixed $value
     */
    public static function sanitize_service_links($value): string
    {
        $lines = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) $value) ?: [] as $line) {
            $parts = array_map('trim', explode('|', $line, 2));
            if (count($parts) !== 2) {
                continue;
            }
            $label = sanitize_text_field($parts[0]);
            $url = esc_url_raw($parts[1]);
            if ($label !== '' && $url !== '') {
                $lines[] = $label . ' | ' . $url;
            }
        }

        return implode("\n", $lines);
    }

    public static function enqueue_admin(string $hook): void
    {
        if ($hook !== 'settings_page_powrpractice-api') {
            return;
        }

        wp_enqueue_style(
            'powr-dir-admin',
            POWR_DIR_URL . 'assets/css/admin-settings.css',
            [],
            powr_dir_asset_version('assets/css/admin-settings.css')
        );

        wp_enqueue_script(
            'powr-dir-admin',
            POWR_DIR_URL . 'assets/js/admin-settings.js',
            ['jquery'],
            powr_dir_asset_version('assets/js/admin-settings.js'),
            true
        );

        wp_localize_script('powr-dir-admin', 'powrDirAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('powr_dir_test_connection'),
        ]);
    }

    public static function render_page(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        $base_url = (string) get_option('powr_api_base_url', '');
        $token = (string) get_option('powr_api_token', '');
        $detail_page_id = (int) get_option('powr_detail_page_id', 0);
        $location_listing_page_id = (int) get_option('powr_location_listing_page_id', 0);
        $small_practice_mode = (int) get_option('powr_small_practice_mode', 0);
        $provider_simplify_max = (int) get_option('powr_provider_simplify_max', 3);
        $location_simplify_max = (int) get_option('powr_location_simplify_max', 3);
        $cdn_headshots_enabled = (int) get_option('powr_cdn_headshots_enabled', 0);
        ?>
        <div class="wrap powr-admin">
            <h1><?php echo esc_html__('Sondy', 'sondy'); ?></h1>
            <p><?php echo esc_html__('Paste the API base URL and Bearer token generated from your PowrPractice Company Profile → API Access tab. The token is stored server-side and never sent to site visitors.', 'sondy'); ?></p>

            <div class="powr-card">
                <h2 class="powr-card__title"><?php echo esc_html__('Connection', 'sondy'); ?></h2>
                <form method="post" action="options.php">
                    <?php settings_fields('powr_dir_settings'); ?>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="powr_api_base_url"><?php echo esc_html__('API Base URL', 'sondy'); ?></label></th>
                            <td>
                                <input type="url" class="regular-text" id="powr_api_base_url" name="powr_api_base_url"
                                       value="<?php echo esc_attr($base_url); ?>"
                                       placeholder="https://your-app.example.com" />
                                <p class="description"><?php echo esc_html__('No trailing slash. Example: https://app.powrpractice.com', 'sondy'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="powr_api_token"><?php echo esc_html__('API Token', 'sondy'); ?></label></th>
                            <td>
                                <input type="password" class="regular-text" id="powr_api_token" name="powr_api_token"
                                       value="<?php echo esc_attr($token); ?>" autocomplete="off" />
                                <p class="description"><?php echo esc_html__('Starts with pp_. Shown only once when generated in PowrPractice.', 'sondy'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="powr_detail_page_id"><?php echo esc_html__('Provider Page', 'sondy'); ?></label></th>
                            <td>
                                <?php
                                // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_dropdown_pages() escapes its own output.
                                wp_dropdown_pages([
                                    'name' => 'powr_detail_page_id',
                                    'id' => 'powr_detail_page_id',
                                    'selected' => $detail_page_id,
                                    'show_option_none' => __('— Select —', 'sondy'),
                                    'option_none_value' => '0',
                                ]);
                                // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <p class="description"><?php echo esc_html__('Page with [powr_providers]. Use slug “providers” for /providers/ and /providers/{slug}/.', 'sondy'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="powr_location_listing_page_id"><?php echo esc_html__('Location Page', 'sondy'); ?></label></th>
                            <td>
                                <?php
                                // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_dropdown_pages() escapes its own output.
                                wp_dropdown_pages([
                                    'name' => 'powr_location_listing_page_id',
                                    'id' => 'powr_location_listing_page_id',
                                    'selected' => $location_listing_page_id,
                                    'show_option_none' => __('— Select —', 'sondy'),
                                    'option_none_value' => '0',
                                ]);
                                // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <p class="description"><?php echo esc_html__('Page with [powr_locations]. Use slug “locations” for /locations/ and /locations/{slug}/.', 'sondy'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('Small Practice Mode', 'sondy'); ?></th>
                            <td>
                                <input type="hidden" name="powr_small_practice_mode" value="0" />
                                <label for="powr_small_practice_mode">
                                    <input type="checkbox" id="powr_small_practice_mode" name="powr_small_practice_mode" value="1"
                                           <?php checked($small_practice_mode, 1); ?> />
                                    <?php echo esc_html__('Enable small-practice directory behavior', 'sondy'); ?>
                                </label>
                                <p class="description"><?php echo esc_html__('When enabled: 1 provider redirects /providers/ to that provider’s profile; 2–N providers show a simplified list. 1 location redirects the location listing page to that location’s page; 2–N locations show a simplified list (no search/filters).', 'sondy'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="powr_provider_simplify_max"><?php echo esc_html__('Simplify Providers Below', 'sondy'); ?></label></th>
                            <td>
                                <input type="number" class="small-text" id="powr_provider_simplify_max" name="powr_provider_simplify_max"
                                       value="<?php echo esc_attr((string) $provider_simplify_max); ?>"
                                       min="2" step="1" />
                                <p class="description"><?php echo esc_html__('Provider count from 2 up to this number uses the simplified directory. Count of 1 always redirects. Above this number uses the full directory. Default: 3.', 'sondy'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="powr_location_simplify_max"><?php echo esc_html__('Simplify Locations Below', 'sondy'); ?></label></th>
                            <td>
                                <input type="number" class="small-text" id="powr_location_simplify_max" name="powr_location_simplify_max"
                                       value="<?php echo esc_attr((string) $location_simplify_max); ?>"
                                       min="2" step="1" />
                                <p class="description"><?php echo esc_html__('Location count from 2 up to this number uses the simplified directory. Count of 1 always redirects. Above this number uses the full directory. Default: 3.', 'sondy'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="powr_dir_service_links"><?php echo esc_html__('Service & Condition Links', 'sondy'); ?></label></th>
                            <td>
                                <textarea class="large-text code" rows="6" id="powr_dir_service_links" name="powr_dir_service_links"
                                          placeholder="Non-Surgical Spinal Decompression Therapy | /spinal-decompression/"><?php echo esc_textarea((string) get_option('powr_dir_service_links', '')); ?></textarea>
                                <p class="description"><?php echo esc_html__('One per line: Label | URL. Matching items in a provider’s Conditions Treated, Services Offered and Procedures link to that page on your site. Unmatched items stay plain text.', 'sondy'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('CDN headshots', 'sondy'); ?></th>
                            <td>
                                <input type="hidden" name="powr_cdn_headshots_enabled" value="0" />
                                <label for="powr_cdn_headshots_enabled">
                                    <input type="checkbox" id="powr_cdn_headshots_enabled" name="powr_cdn_headshots_enabled" value="1"
                                           <?php checked($cdn_headshots_enabled, 1); ?> />
                                    <?php echo esc_html__('Show provider photos only from cdn.sondy.io', 'sondy'); ?>
                                </label>
                                <p class="description"><?php echo esc_html__('Leave this off until Laravel has published headshots and CDN_HEADSHOTS_ENABLED is on. While off, existing photo URLs keep displaying.', 'sondy'); ?></p>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button(); ?>
                </form>
            </div>

            <div class="powr-card">
                <h2 class="powr-card__title"><?php echo esc_html__('Provider Setup', 'sondy'); ?></h2>
                <?php self::render_setup_checklist('provider'); ?>
            </div>

            <div class="powr-card">
                <h2 class="powr-card__title"><?php echo esc_html__('Location Setup', 'sondy'); ?></h2>
                <?php self::render_setup_checklist('location'); ?>
            </div>

            <div class="powr-card">
                <h2 class="powr-card__title"><?php echo esc_html__('Test Connection', 'sondy'); ?></h2>
                <p class="powr-card__desc"><?php echo esc_html__('Verify your API credentials are working before publishing the directory.', 'sondy'); ?></p>
                <div class="powr-test">
                    <button type="button" class="button button-secondary powr-test__btn" id="powr-dir-test-connection">
                        <?php echo esc_html__('Test Connection', 'sondy'); ?>
                    </button>
                    <div id="powr-dir-test-result"></div>
                </div>
            </div>

            <div class="powr-card">
                <h2 class="powr-card__title"><?php echo esc_html__('Shortcodes', 'sondy'); ?></h2>
                <ul class="powr-shortcodes">
                    <li class="powr-shortcodes__item">
                        <code>[powr_providers]</code>
                        <span class="powr-shortcodes__desc"><?php echo esc_html__('Listing at /providers/ and profile at /providers/{slug}/.', 'sondy'); ?></span>
                    </li>
                    <li class="powr-shortcodes__item">
                        <code>[powr_locations]</code>
                        <span class="powr-shortcodes__desc"><?php echo esc_html__('Listing at /locations/ and profile at /locations/{slug}/.', 'sondy'); ?></span>
                    </li>
                    <li class="powr-shortcodes__item">
                        <code>[powr_provider_card slug="jane-doe-dc"]</code>
                        <span class="powr-shortcodes__desc"><?php echo esc_html__('One linked provider card for service pages and blog posts.', 'sondy'); ?></span>
                    </li>
                </ul>
            </div>
        </div>
        <?php
    }

    /**
     * @param 'provider'|'location' $type
     */
    private static function render_setup_checklist(string $type): void
    {
        $config = self::get_setup_config($type);
        $page_id = (int) get_option($config['option_key'], 0);
        $page = $page_id > 0 ? get_post($page_id) : null;
        $permalink = ($page instanceof WP_Post) ? (string) get_permalink($page) : '';
        $menu_name = self::find_menu_linking_to_page($page_id, $permalink);
        $has_shortcode = self::page_has_shortcode($page, $config['shortcode']);
        $rewrite_ok = self::has_rewrite_rule($page_id, $config['query_var']);

        $items = [];

        if ($page_id <= 0 || ! ($page instanceof WP_Post)) {
            $items[] = [
                'status' => 'pending',
                'label' => __('Page selected', 'sondy'),
                'detail' => sprintf(
                    /* translators: %s: settings field label */
                    __('Select a page in the %s field above and save.', 'sondy'),
                    $config['page_label']
                ),
            ];
        } else {
            $edit_link = get_edit_post_link($page_id, 'raw');
            $detail = sprintf(
                '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>',
                esc_url($permalink),
                esc_html($permalink)
            );
            if (is_string($edit_link) && $edit_link !== '') {
                $detail .= ' · <a href="' . esc_url($edit_link) . '">' . esc_html__('Edit page', 'sondy') . '</a>';
            }

            $items[] = [
                'status' => 'done',
                'label' => __('Page selected', 'sondy'),
                'detail' => $detail,
            ];
        }

        if ($page_id <= 0 || ! ($page instanceof WP_Post)) {
            $items[] = [
                'status' => 'pending',
                'label' => __('Shortcode added', 'sondy'),
                'detail' => sprintf(
                    /* translators: %s: shortcode tag */
                    __('Add %s to the page content.', 'sondy'),
                    '<code>[' . esc_html($config['shortcode']) . ']</code>'
                ),
            ];
        } elseif ($has_shortcode) {
            $items[] = [
                'status' => 'done',
                'label' => __('Shortcode added', 'sondy'),
                'detail' => sprintf(
                    /* translators: %s: shortcode tag */
                    __('Page contains %s.', 'sondy'),
                    '<code>[' . esc_html($config['shortcode']) . ']</code>'
                ),
            ];
        } else {
            $items[] = [
                'status' => 'error',
                'label' => __('Shortcode missing', 'sondy'),
                'detail' => sprintf(
                    /* translators: %s: shortcode tag */
                    __('Add only %s to the page content.', 'sondy'),
                    '<code>[' . esc_html($config['shortcode']) . ']</code>'
                ),
            ];
        }

        if ($page_id <= 0 || $permalink === '') {
            $items[] = [
                'status' => 'pending',
                'label' => __('Menu link', 'sondy'),
                'detail' => __('Add a menu item in Appearance → Menus once the page is configured.', 'sondy'),
            ];
        } elseif ($menu_name !== '') {
            $items[] = [
                'status' => 'done',
                'label' => __('Menu link', 'sondy'),
                'detail' => sprintf(
                    /* translators: %s: menu name */
                    __('Linked from menu “%s”.', 'sondy'),
                    esc_html($menu_name)
                ),
            ];
        } else {
            $menus_url = admin_url('nav-menus.php');
            $items[] = [
                'status' => 'pending',
                'label' => __('Menu link', 'sondy'),
                'detail' => sprintf(
                    /* translators: 1: admin menus URL, 2: page permalink */
                    __('Add a menu item in <a href="%1$s">Appearance → Menus</a> pointing to <a href="%2$s" target="_blank" rel="noopener">%2$s</a>.', 'sondy'),
                    esc_url($menus_url),
                    esc_url($permalink)
                ),
            ];
        }

        if ($page_id <= 0) {
            $items[] = [
                'status' => 'pending',
                'label' => __('Permalinks flushed', 'sondy'),
                'detail' => __('Configure the page first, then visit Settings → Permalinks and click Save Changes.', 'sondy'),
            ];
        } elseif ($rewrite_ok) {
            $items[] = [
                'status' => 'done',
                'label' => __('Permalinks flushed', 'sondy'),
                'detail' => __('Rewrite rules are registered for profile URLs.', 'sondy'),
            ];
        } else {
            $permalinks_url = admin_url('options-permalink.php');
            $items[] = [
                'status' => 'pending',
                'label' => __('Permalinks need flushing', 'sondy'),
                'detail' => sprintf(
                    /* translators: %s: permalinks settings URL */
                    __('Visit <a href="%s">Settings → Permalinks</a> and click Save Changes.', 'sondy'),
                    esc_url($permalinks_url)
                ),
            ];
        }

        echo '<ul class="powr-setup-list">';
        foreach ($items as $item) {
            $icon = $item['status'] === 'done' ? '✓' : ($item['status'] === 'error' ? '!' : '○');
            printf(
                '<li class="powr-setup-item is-%1$s"><span class="powr-setup-item__icon" aria-hidden="true">%2$s</span><div class="powr-setup-item__body"><span class="powr-setup-item__label">%3$s</span><p class="powr-setup-item__detail">%4$s</p></div></li>',
                esc_attr($item['status'] === 'done' ? 'done' : ($item['status'] === 'error' ? 'error' : 'pending')),
                esc_html($icon),
                esc_html($item['label']),
                wp_kses_post($item['detail'])
            );
        }
        echo '</ul>';
    }

    /**
     * @param 'provider'|'location' $type
     * @return array{option_key: string, shortcode: string, query_var: string, page_label: string}
     */
    private static function get_setup_config(string $type): array
    {
        if ($type === 'location') {
            return [
                'option_key' => 'powr_location_listing_page_id',
                'shortcode' => 'powr_locations',
                'query_var' => Powr_Dir_Rewrites::QUERY_VAR_LOCATION,
                'page_label' => __('Location Page', 'sondy'),
            ];
        }

        return [
            'option_key' => 'powr_detail_page_id',
            'shortcode' => 'powr_providers',
            'query_var' => Powr_Dir_Rewrites::QUERY_VAR_PROVIDER,
            'page_label' => __('Provider Page', 'sondy'),
        ];
    }

    private static function page_has_shortcode(?WP_Post $page, string $shortcode): bool
    {
        if (! ($page instanceof WP_Post)) {
            return false;
        }

        return has_shortcode($page->post_content, $shortcode);
    }

    private static function find_menu_linking_to_page(int $page_id, string $permalink): string
    {
        if ($page_id <= 0 || $permalink === '') {
            return '';
        }

        $target = untrailingslashit($permalink);
        $menus = wp_get_nav_menus();

        if (! is_array($menus)) {
            return '';
        }

        foreach ($menus as $menu) {
            if (! isset($menu->term_id, $menu->name)) {
                continue;
            }

            $items = wp_get_nav_menu_items((int) $menu->term_id);
            if (! is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                if (! isset($item->url)) {
                    continue;
                }

                if (untrailingslashit((string) $item->url) === $target) {
                    return (string) $menu->name;
                }

                if (isset($item->object_id) && (int) $item->object_id === $page_id) {
                    return (string) $menu->name;
                }
            }
        }

        return '';
    }

    private static function has_rewrite_rule(int $page_id, string $query_var): bool
    {
        if ($page_id <= 0) {
            return false;
        }

        $uri = get_page_uri($page_id);
        if (! is_string($uri) || $uri === '') {
            return false;
        }

        $pattern = '^' . preg_quote($uri, '/') . '/([^/]+)/?$';
        $rules = get_option('rewrite_rules');

        if (! is_array($rules)) {
            return false;
        }

        foreach (array_keys($rules) as $rule_key) {
            if (! is_string($rule_key)) {
                continue;
            }

            if ($rule_key !== $pattern) {
                continue;
            }

            $rule_value = $rules[$rule_key];
            if (! is_string($rule_value)) {
                continue;
            }

            if (false !== strpos($rule_value, 'page_id=' . $page_id) && false !== strpos($rule_value, $query_var)) {
                return true;
            }
        } 

        return false;
    }

    public static function ajax_test_connection(): void
    {
        check_ajax_referer('powr_dir_test_connection', 'nonce');

        if (! current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized.', 'sondy')], 403);
        }

        $base_url = isset($_POST['base_url']) ? esc_url_raw(wp_unslash((string) $_POST['base_url'])) : (string) get_option('powr_api_base_url', '');
        $token = isset($_POST['token']) ? sanitize_text_field(wp_unslash((string) $_POST['token'])) : (string) get_option('powr_api_token', '');

        $client = new Powr_Dir_Api_Client($base_url, $token);
        $result = $client->verify_token($token);

        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()]);
        }

        if (empty($result['valid'])) {
            wp_send_json_error([
                'message' => isset($result['message']) ? (string) $result['message'] : __('Token is not valid.', 'sondy'),
            ]);
        }

        $days = isset($result['days_remaining']) ? (int) $result['days_remaining'] : null;
        $brand = isset($result['brand_name']) ? (string) $result['brand_name'] : '';

        wp_send_json_success([
            'message' => sprintf(
                /* translators: 1: brand name, 2: days remaining */
                __('Connected to %1$s. Token valid%2$s.', 'sondy'),
                $brand !== '' ? $brand : __('brand', 'sondy'),
                $days !== null ? sprintf(' (%d days remaining)', $days) : ''
            ),
            'data' => $result,
        ]);
    }
}
