<?php
/**
 * Search and share metadata for the use case overview and record pages (design pages).
 *
 * The shared SEO core (Fides_Catalog_Detail_SEO) already prints the record metadata on the canonical /use-case/{id}/
 * route. The pages that host [fides_use_case_detail] and [fides_use_case_catalog design="pilot"] are not that route, so
 * this class gives them the same result:
 *
 *  - record page: "<title> - Use Cases - <site>", a description cut from the source text, one canonical
 *    (/use-case/{id}/), Open Graph and Twitter tags with the record cover, and Article JSON-LD;
 *  - overview: a descriptive title and description, the plain overview as canonical for every filtered or searched
 *    address, an unfiltered follow-on page as its own canonical, and CollectionPage JSON-LD on the first page;
 *  - unknown record: 404 status and noindex.
 *
 * Indexing is not decided here. A pilot or staging site keeps its own noindex (the pilot guard hooks wp_robots); a
 * production site indexes as the shared core and Fides_Use_Case_Design::filter_robots() decide. When the shared core
 * already prints the record metadata for the request, this class stays out of wp_head so nothing is printed twice.
 *
 * @package fides-use-case-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

if (! class_exists('Fides_Use_Case_Seo')) {

    class Fides_Use_Case_Seo {

        /** Label of the catalog in titles; the same text the shared core uses. */
        private const LABEL = 'Use Cases';

        /** Overview title and description. The description is the intro text of the overview page. */
        private const OVERVIEW_TITLE = 'Use cases for digital wallets and verifiable credentials';
        private const OVERVIEW_DESC  = 'Discover real-world examples of digital wallets and verifiable credentials in action: passwordless login, age verification, digital travel, cross-border and public services, and more.';

        /** Items listed in the overview ItemList. */
        private const LIST_LIMIT = 24;

        /** @var array<string, mixed>|null|false false = not resolved */
        private static $record = false;

        public static function bootstrap(): void {
            add_filter('pre_get_document_title', array(__CLASS__, 'filter_document_title'), 30);
            add_filter('get_canonical_url', array(__CLASS__, 'filter_canonical'), 30, 2);
            add_filter('fides_catalog_seo_description_for', array(__CLASS__, 'filter_description'), 20, 3);
            add_action('template_redirect', array(__CLASS__, 'unknown_record_status'), 20);
            add_action('wp_head', array(__CLASS__, 'render_head'), 99);
            // Yoast prints its own tags when active; give it the same values.
            add_filter('wpseo_title', array(__CLASS__, 'filter_document_title'), 30);
            add_filter('wpseo_canonical', array(__CLASS__, 'filter_yoast_canonical'), 30);
            add_filter('wpseo_metadesc', array(__CLASS__, 'filter_yoast_description'), 30);
            add_filter('wpseo_opengraph_title', array(__CLASS__, 'filter_yoast_og_title'), 30);
            add_filter('wpseo_opengraph_desc', array(__CLASS__, 'filter_yoast_description'), 30);
            add_filter('wpseo_opengraph_url', array(__CLASS__, 'filter_yoast_canonical'), 30);
        }

        /* ------------------------------------------------------------------
         * Context
         * ------------------------------------------------------------------ */

        /** The page hosts the record shortcode. */
        private static function on_record_page(): bool {
            return self::page_has_shortcode('fides_use_case_detail');
        }

        /** The page hosts the design overview. */
        private static function on_overview_page(): bool {
            if (! is_singular()) {
                return false;
            }
            $post = get_post();
            return $post instanceof WP_Post
                && has_shortcode((string) $post->post_content, 'fides_use_case_catalog')
                && strpos((string) $post->post_content, 'design="pilot"') !== false;
        }

        private static function page_has_shortcode(string $tag): bool {
            if (! is_singular()) {
                return false;
            }
            $post = get_post();
            return $post instanceof WP_Post && has_shortcode((string) $post->post_content, $tag);
        }

        /** The record asked for on a record page, or null (no id, or an id that is not in the catalog). */
        private static function record(): ?array {
            if (self::$record !== false) {
                return self::$record;
            }
            self::$record = null;
            if (self::on_record_page() && class_exists('Fides_Use_Case_Design')) {
                $id = Fides_Use_Case_Design::requested_id();
                if ($id !== '') {
                    self::$record = Fides_Use_Case_Design::find($id);
                }
            }
            return self::$record;
        }

        /** An id was asked for but is not in the catalog. */
        private static function unknown_record(): bool {
            return self::on_record_page() && self::record() === null && Fides_Use_Case_Design::requested_id() !== '';
        }

        /** True when the shared core prints the record metadata for this request (the canonical /use-case/{id}/ route). */
        private static function core_prints_record(): bool {
            if (! function_exists('fides_catalog_ssr_enabled') || ! fides_catalog_ssr_enabled() || ! class_exists('Fides_Catalog_Registry')) {
                return false;
            }
            $detected = Fides_Catalog_Registry::detect_current_detail_request();
            return is_array($detected) && ($detected['type'] ?? '') === 'usecase';
        }

        /** The overview without search, filter, sort, view or page. Tracking parameters do not count. */
        private static function plain_overview_request(): bool {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            foreach (array_keys(is_array($_GET) ? $_GET : array()) as $key) {
                if (! preg_match('/^(utm_[a-z_]+|fbclid|gclid|msclkid|mc_[a-z]+|_ga|ref|trp-edit-translation|trp-view-as|trp-view-as-nonce|lang)$/i', (string) $key)) {
                    return false;
                }
            }
            return true;
        }

        private static function site_name(): string {
            return trim((string) get_bloginfo('name'));
        }

        /* ------------------------------------------------------------------
         * Values
         * ------------------------------------------------------------------ */

        /** @param array<string, mixed> $item */
        public static function record_title(array $item): string {
            $sep   = (string) apply_filters('document_title_separator', '-');
            $parts = array(trim(wp_strip_all_tags((string) $item['title'])), self::LABEL);
            if (self::site_name() !== '') {
                $parts[] = self::site_name();
            }
            return implode(' ' . $sep . ' ', $parts);
        }

        /** @param array<string, mixed> $item */
        public static function record_description(array $item): string {
            return Fides_Use_Case_Text::meta_description(wp_strip_all_tags((string) ($item['summary'] ?? '')), 160);
        }

        /** @param array<string, mixed> $item */
        public static function record_image(array $item): string {
            $url = trim((string) ($item['imageUrl'] ?? ''));
            if ($url === '' && isset($item['imageUrls'][0])) {
                $url = trim((string) $item['imageUrls'][0]);
            }
            $url = class_exists('Fides_DS_Gallery') ? Fides_DS_Gallery::http_url($url) : $url;
            return $url !== '' ? $url : (class_exists('Fides_Use_Case_Catalog_SSR') ? Fides_Use_Case_Catalog_SSR::og_image_url() : '');
        }

        /** Overview address without any query string. */
        private static function overview_url(): string {
            $post = get_post();
            return $post instanceof WP_Post ? (string) get_permalink($post) : home_url('/');
        }

        /** The address of the overview as shown: with its page number on an unfiltered follow-on page. */
        private static function overview_address(): string {
            $paged = class_exists('Fides_Use_Case_Design') ? Fides_Use_Case_Design::overview_paged_url() : '';
            return $paged !== '' ? $paged : self::overview_url();
        }

        /* ------------------------------------------------------------------
         * Filters
         * ------------------------------------------------------------------ */

        public static function filter_document_title($title) {
            if (self::on_record_page()) {
                $item = self::record();
                if ($item !== null) {
                    return self::record_title($item);
                }
                if (self::unknown_record()) {
                    return 'Use case not found' . (self::site_name() !== '' ? ' - ' . self::site_name() : '');
                }
                return $title;
            }
            if (self::on_overview_page()) {
                return self::OVERVIEW_TITLE . (self::site_name() !== '' ? ' - ' . self::site_name() : '');
            }
            return $title;
        }

        /** One canonical per record, never the page that hosts the shortcode; the plain overview for every overview state. */
        public static function filter_canonical($url, $post = null) {
            if (self::on_record_page()) {
                $item = self::record();
                return $item !== null ? Fides_Use_Case_Design::share_url((string) $item['id']) : '';
            }
            if (self::on_overview_page()) {
                return self::overview_address();
            }
            return $url;
        }

        public static function filter_yoast_canonical($url) {
            if (! self::on_record_page() && ! self::on_overview_page()) {
                return $url;
            }
            return (string) self::filter_canonical($url);
        }

        /**
         * Description on the shared core route and on Yoast. The shared core cuts the raw field; this one cuts at the
         * end of a sentence from the structured source text.
         */
        public static function filter_description($desc, $type = 'usecase', $item = array()) {
            if ($type === 'usecase' && is_array($item) && isset($item['summary'])) {
                $built = self::record_description($item);
                return $built !== '' ? $built : $desc;
            }
            return $desc;
        }

        public static function filter_yoast_description($desc) {
            if (self::on_record_page() && self::record() !== null) {
                $built = self::record_description(self::record());
                return $built !== '' ? $built : $desc;
            }
            return self::on_overview_page() ? self::OVERVIEW_DESC : $desc;
        }

        public static function filter_yoast_og_title($title) {
            $item = self::on_record_page() ? self::record() : null;
            return $item !== null ? trim(wp_strip_all_tags((string) $item['title'])) : $title;
        }

        /** A record page for an id that is not in the catalog answers 404, with the same notice as before. */
        public static function unknown_record_status(): void {
            if (is_admin() || ! self::unknown_record()) {
                return;
            }
            // Keep the page (and its "not found" notice); only the status changes.
            status_header(404);
            nocache_headers();
        }

        /* ------------------------------------------------------------------
         * Head output
         * ------------------------------------------------------------------ */

        public static function render_head(): void {
            if (self::on_record_page()) {
                $item = self::record();
                if ($item === null || self::core_prints_record()) {
                    return;
                }
                self::print_record($item);
                return;
            }
            if (self::on_overview_page()) {
                self::print_overview();
            }
        }

        /** @param array<string, mixed> $item */
        private static function print_record(array $item): void {
            $title       = trim(wp_strip_all_tags((string) $item['title']));
            $description = self::record_description($item);
            $canonical   = Fides_Use_Case_Design::share_url((string) $item['id']);
            $image       = self::record_image($item);
            $yoast       = defined('WPSEO_VERSION');

            echo "\n<!-- FIDES use case: record -->\n";
            if (! $yoast) {
                if ($description !== '') {
                    echo '<meta name="description" content="' . esc_attr($description) . "\" />\n";
                }
                echo '<meta property="og:type" content="article" />' . "\n";
                echo '<meta property="og:title" content="' . esc_attr($title) . "\" />\n";
                if ($description !== '') {
                    echo '<meta property="og:description" content="' . esc_attr($description) . "\" />\n";
                }
                echo '<meta property="og:url" content="' . esc_url($canonical) . "\" />\n";
                if ($image !== '') {
                    echo '<meta property="og:image" content="' . esc_url($image) . "\" />\n";
                }
                echo '<meta name="twitter:card" content="' . ($image !== '' ? 'summary_large_image' : 'summary') . "\" />\n";
                echo '<meta name="twitter:title" content="' . esc_attr($title) . "\" />\n";
                if ($description !== '') {
                    echo '<meta name="twitter:description" content="' . esc_attr($description) . "\" />\n";
                }
                if ($image !== '') {
                    echo '<meta name="twitter:image" content="' . esc_url($image) . "\" />\n";
                }
            }
            $locale = (string) get_locale();
            if (! $yoast && preg_match('/^[a-z]{2,3}_[A-Z]{2}$/', $locale)) {
                echo '<meta property="og:locale" content="' . esc_attr($locale) . "\" />\n";
            }

            $jsonld = array(
                '@context'         => 'https://schema.org',
                '@type'            => 'Article',
                'name'             => $title,
                'url'              => $canonical,
                '@id'              => $canonical . '#entity',
                'mainEntityOfPage' => array('@type' => 'WebPage', '@id' => $canonical),
            );
            if ($description !== '') {
                $jsonld['description'] = $description;
            }
            if ($image !== '') {
                $jsonld['image'] = $image;
            }
            /** Same filter as the shared core: the SSR class adds author, dates, keywords and video. */
            $jsonld = apply_filters('fides_catalog_jsonld_for', $jsonld, 'usecase', $item);
            if (is_array($jsonld) && $jsonld) {
                echo '<script type="application/ld+json">' . wp_json_encode($jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
            }
            echo "<!-- /FIDES use case -->\n";
        }

        private static function print_overview(): void {
            $canonical = self::overview_address();
            $image     = class_exists('Fides_Use_Case_Catalog_SSR') ? Fides_Use_Case_Catalog_SSR::og_image_url() : '';
            $yoast     = defined('WPSEO_VERSION');
            echo "\n<!-- FIDES use case: overview -->\n";
            if (! $yoast) {
                echo '<meta name="description" content="' . esc_attr(self::OVERVIEW_DESC) . "\" />\n";
                echo '<meta property="og:type" content="website" />' . "\n";
                echo '<meta property="og:title" content="' . esc_attr(self::OVERVIEW_TITLE) . "\" />\n";
                echo '<meta property="og:description" content="' . esc_attr(self::OVERVIEW_DESC) . "\" />\n";
                echo '<meta property="og:url" content="' . esc_url($canonical) . "\" />\n";
                if ($image !== '') {
                    echo '<meta property="og:image" content="' . esc_url($image) . "\" />\n";
                }
                echo '<meta name="twitter:card" content="' . ($image !== '' ? 'summary_large_image' : 'summary') . "\" />\n";
                echo '<meta name="twitter:title" content="' . esc_attr(self::OVERVIEW_TITLE) . "\" />\n";
                echo '<meta name="twitter:description" content="' . esc_attr(self::OVERVIEW_DESC) . "\" />\n";
                if ($image !== '') {
                    echo '<meta name="twitter:image" content="' . esc_url($image) . "\" />\n";
                }
            }
            // The item list belongs to the unfiltered overview only; a filtered state is noindex with the plain canonical.
            if (self::plain_overview_request() && class_exists('Fides_Use_Case_Design')) {
                $list        = array();
                $position    = 0;
                foreach (array_slice(Fides_Use_Case_Design::sort_items(Fides_Use_Case_Design::items(), array('sort' => 'recommended')), 0, self::LIST_LIMIT) as $item) {
                    $list[] = array(
                        '@type'    => 'ListItem',
                        'position' => ++$position,
                        'url'      => Fides_Use_Case_Design::share_url((string) $item['id']),
                        'name'     => trim(wp_strip_all_tags((string) $item['title'])),
                    );
                }
                $jsonld = array(
                    '@context'    => 'https://schema.org',
                    '@type'       => 'CollectionPage',
                    'name'        => self::OVERVIEW_TITLE,
                    'description' => self::OVERVIEW_DESC,
                    'url'         => $canonical,
                    'mainEntity'  => array(
                        '@type'           => 'ItemList',
                        'numberOfItems'   => count(Fides_Use_Case_Design::items()),
                        'itemListElement' => $list,
                    ),
                );
                echo '<script type="application/ld+json">' . wp_json_encode($jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
            }
            echo "<!-- /FIDES use case -->\n";
        }
    }
}
