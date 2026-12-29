<?php
/**
 * [fides_use_case_detail] — server-rendered use-case detail page (design pilot).
 *
 * Renders one published use case from the catalog source with all present
 * content, technical details, relations, media and sources. Only fields that
 * exist on the item are shown; nothing is inferred.
 *
 * Attributes:
 *  - id          Default use-case id; ?usecase=<id> on the page URL overrides it.
 *  - listing_url Overview URL for "All use cases" (default: existing listing page).
 *  - detail_url  Base URL for this page's share link (default: this page).
 *
 * @package fides-use-case-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Use_Case_Detail_Page {

    /** @var array<string, array{0:string,1:string,2:string}> links key => [label, catalog url key, query param] */
    private const RELATION_GROUPS = array(
        'personalWallets' => array('Personal wallets', 'personalWalletCatalogUrl', 'wallet'),
        'businessWallets' => array('Business wallets', 'businessWalletCatalogUrl', 'wallet'),
        'issuers'         => array('Issuers', 'issuerCatalogUrl', 'issuer'),
        'credentials'     => array('Credential types', 'credentialCatalogUrl', 'credential'),
        'rps'             => array('Relying parties', 'rpCatalogUrl', 'rp'),
        'organizations'   => array('Organizations', 'organizationDetailUrl', ''),
    );

    private const ICON_EDIT     = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>';
    private const ICON_SHARE    = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>';
    private const ICON_LINKEDIN = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.13 1.45-2.13 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.63-1.85 3.36-1.85 3.59 0 4.26 2.36 4.26 5.43v6.31zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 1 1 0 4.12zM7.11 20.45H3.56V9h3.55v11.45zM22.23 0H1.77C.79 0 0 .77 0 1.73v20.54C0 23.23.79 24 1.77 24h20.46c.98 0 1.77-.77 1.77-1.73V1.73C24 .77 23.21 0 22.23 0z"/></svg>';

    public static function bootstrap(): void {
        add_shortcode('fides_use_case_detail', array(__CLASS__, 'shortcode'));
    }

    /**
     * @param array<string, string>|string $atts
     */
    public static function shortcode($atts = array()): string {
        $atts = shortcode_atts(
            array(
                'id'          => '',
                'listing_url' => '',
                'detail_url'  => '',
            ),
            is_array($atts) ? $atts : array(),
            'fides_use_case_detail'
        );
        if (! Fides_Use_Case_Design::available()) {
            return '';
        }
        Fides_Use_Case_Design::enqueue();

        $listing_url = Fides_Use_Case_Design::local_url((string) $atts['listing_url']);
        if ($listing_url === '') {
            $page_id     = fides_use_case_catalog_listing_page_id();
            $listing_url = $page_id > 0 ? (string) get_permalink($page_id) : home_url(fides_use_case_catalog_listing_path());
        }
        $detail_base = Fides_Use_Case_Design::detail_base((string) $atts['detail_url']);

        $id   = Fides_Use_Case_Design::requested_id((string) $atts['id']);
        $item = Fides_Use_Case_Design::find($id);
        if ($item === null) {
            return '<div class="fides-ds fides-uc-detail"><div class="fides-ds-page fides-uc-detail__missing">'
                . '<p class="fides-ds-kicker">Use case</p>'
                . '<h1 class="fides-ds-heading-2">This use case is not in the current FIDES catalog.</h1>'
                . '<p><a class="fides-ds-action-link" href="' . esc_url($listing_url) . '"><span aria-hidden="true">←</span> <span>All use cases</span></a></p>'
                . '</div></div>';
        }

        return self::render($item, $listing_url, $detail_base);
    }

    /**
     * CX record page (Paper "Compact details & related cases"): hero, actions,
     * tabs, Overview, How it works, Learn more, Ecosystem, Details, Related.
     *
     * @param array<string, mixed> $item
     */
    private static function render(array $item, string $listing_url, string $detail_base): string {
        $id = (string) $item['id'];
        $title = (string) $item['title'];
        $summary = trim((string) ($item['summary'] ?? ''));
        $journey = trim(str_replace("\r\n", "\n", (string) ($item['userJourney'] ?? '')));
        $groups = self::relation_groups($item);
        $themes = self::theme_options($item);
        $videos = self::videos($item);
        $images = self::images($item);
        $more_info = self::http_url((string) ($item['moreInfoUrl'] ?? ''));
        $modes = self::taxonomy_labels($item, 'interactionModes');
        $panel_rows = self::format_rows($item);
        $tags = isset($item['tags']) && is_array($item['tags'])
            ? array_values(array_filter(array_map(static function ($tag): string {
                return trim(str_replace('_', ' ', ltrim(trim((string) $tag), '#')));
            }, $item['tags']), 'strlen'))
            : array();
        $changed = trim((string) ($item['updatedAt'] ?? ''));
        $changed_label = $changed !== '' ? Fides_Use_Case_Design::updated_date(array('updatedAt' => $changed), true) : '';
        $page_url = Fides_Use_Case_Design::detail_url($id, $detail_base);
        $awards = Fides_Use_Case_Design::award_recognitions($id);
        $likes = Fides_Use_Case_Design::like_count($id);
        $related = fides_use_case_catalog_similar_cases_enabled() ? Fides_Use_Case_Design::similar_matches($item, 6) : array();
        $org = trim((string) ($item['organizationName'] ?? ''));
        $ask = has_action('fides_assistant_enqueue_headless') !== false;
        if ($ask) {
            do_action('fides_assistant_enqueue_headless');
        }
        $explorer = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/ecosystem-explorer/') : home_url('/ecosystem-explorer/');
        $org_id = trim((string) ($item['organizationRef'] ?? $item['orgId'] ?? ''));
        $analytics = class_exists('Fides_CX_Shell')
            ? Fides_CX_Shell::analytics_attrs('usecase', $org_id !== '' ? $org_id : $id, $org !== '' ? $org : $title, $id, $title)
            : '';
        $logged_in = is_user_logged_in();
        $edit = $logged_in ? add_query_arg('usecase', rawurlencode($id), fides_use_case_catalog_update_form_url()) : fides_use_case_catalog_form_login_url();
        $tabs = array('overview' => 'Overview', 'how-it-works' => 'How it works', 'ecosystem' => 'Ecosystem', 'details' => 'Details');
        $left_rows = array();
        foreach (array(
            array('Country', 'country', Fides_Use_Case_Design::country_label($item)),
            array('Sector', 'sector', Fides_Use_Case_Design::sector_label($item)),
            array('Theme', '', implode(', ', $themes)),
            array('Production deployment', 'productionDeployment', Fides_Use_Case_Overview::production_value($item)),
            array('Interaction mode', 'interactionMode', implode(', ', $modes)),
        ) as $row) {
            if ($row[2] !== '') {
                $value = esc_html($row[2]);
                if ($row[1] === 'interactionMode') {
                    // Each mode (Proximity flow, Remote flow) opens its own definition.
                    $parts = array();
                    foreach (self::taxonomy_raw($item, 'interactionModes') as $raw => $label) {
                        $parts[] = self::term_value($label, $raw);
                    }
                    $value = implode(', ', $parts);
                }
                $left_rows[ $row[0] ] = array('label' => self::term_label($row[0], $row[1]), 'value' => $value);
            }
        }

        ob_start();
        ?>
<div class="fides-ds fides-cx fides-cx-detail fides-uc-detail" data-usecase-id="<?php echo esc_attr($id); ?>"<?php echo $analytics; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
  <div class="fides-ds-page fides-cx__page">
    <?php
    if (class_exists('Fides_DS_Detail_Top')) {
        echo Fides_DS_Detail_Top::render(array( // phpcs:ignore WordPress.Security.EscapeOutput
            'back_url'     => $listing_url,
            'back_label'   => 'Back',
            'back_attrs'   => array('data-fides-ds-back' => 'usecase', 'data-fides-ds-back-id' => $id),
            'crumbs'       => array(array('Ecosystem Explorer', $explorer), array('Use cases', $listing_url), array($title, '')),
            'page_header'  => true,
            'return_label' => 'Back to results',
        ));
    }
    ?>
    <header class="fides-cx-hero">
      <div class="fides-cx-hero__identity">
        <h1 class="fides-cx-hero__title fides-ssr-detail__name"><?php echo esc_html($title); ?></h1>
        <?php if ($org !== '') : ?>
          <p class="fides-cx-hero__provider">Submitted by <?php
            // The organisation links to its record page when that record exists in the organization catalog.
            $org_ref   = self::submitter_org_id($item, $org);
            $org_href  = $org_ref !== '' ? Fides_Use_Case_Design::organization_profile_href($org_ref, 'usecase:' . $id) : '';
            echo $org_href !== ''
                ? '<a class="fides-cx-hero__org" href="' . esc_url($org_href) . '" data-no-translation>' . esc_html($org) . '</a>'
                : '<span data-no-translation>' . esc_html($org) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
          ?></p>
        <?php endif; ?>
        <?php foreach (self::award_lines($awards) as $line) : ?>
          <p class="fides-uc-hero__award"><?php
            echo $line['url'] !== ''
                ? '<a class="fides-uc-hero__award-link" href="' . esc_url($line['url']) . '">' . esc_html($line['text']) . '</a>'
                : esc_html($line['text']); // phpcs:ignore WordPress.Security.EscapeOutput
          ?></p>
        <?php endforeach; ?>
      </div>
    </header>
    <div class="fides-cx-actionsrow">
      <?php if ($more_info !== '') : ?>
      <a class="fides-cx-btn fides-cx-btn--primary fides-uc-visit" href="<?php echo esc_url(Fides_Use_Case_Design::outbound_url($more_info)); ?>" rel="noopener" target="_blank"><span>Visit case</span> <span aria-hidden="true">↗</span><span class="fides-ds-visually-hidden"> (opens in a new tab)</span></a>
      <?php endif; ?>
      <a class="fides-cx-btn fides-cx-btn--outline fides-cx-edit" href="<?php echo esc_url($edit); ?>"<?php echo $logged_in ? ' data-cx-edit' : ''; ?>><?php echo self::ICON_EDIT; // phpcs:ignore WordPress.Security.EscapeOutput ?><span>Edit</span><span class="fides-ds-visually-hidden"><?php echo $logged_in ? ' this use case' : ' this use case (sign in required)'; ?></span></a>
      <div class="fides-cx-actionsrow__end">
        <?php if ($ask && class_exists('Fides_CX_Shell')) : ?>
          <button type="button" class="fides-cx-btn fides-cx-btn--primary fides-cx-ask" data-cx-ask-fides="record" data-cx-ask-prefill="<?php echo esc_attr(sprintf(Fides_CX_Shell::translated('How does %s work?'), $title)); ?>" data-cx-ask-placeholder="<?php echo esc_attr(Fides_CX_Shell::translated('Ask anything about use cases…')); ?>"><span>Ask FIDES</span><span class="fides-ds-visually-hidden"> about this use case</span></button>
        <?php endif; ?>
        <?php echo self::likes_html($id, $likes, $page_url); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <?php echo self::share_html($page_url, $title); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </div>
    </div>

    <nav class="fides-cx-tabs" aria-label="On this page" data-cx-tabs>
      <ul>
        <?php $first = true; foreach ($tabs as $anchor => $label) : ?>
          <li><a href="#<?php echo esc_attr($anchor); ?>"<?php echo $first ? ' aria-current="true"' : ''; ?>><?php echo esc_html($label); ?></a></li>
        <?php $first = false; endforeach; ?>
      </ul>
    </nav>

    <div class="fides-cx-detail__body">
      <section class="fides-cx-section" id="overview" aria-labelledby="overview-title">
        <h2 class="fides-cx-h2" id="overview-title">Overview</h2>
        <div class="fides-cx-about">
          <div class="fides-cx-about__text">
            <?php if ($summary !== '') : ?>
              <div class="fides-ds-prose"><?php echo Fides_Use_Case_Text::html($summary); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
            <?php else : ?>
              <p class="fides-cx-muted">No overview provided yet.</p>
            <?php endif; ?>
          </div>
          <?php echo self::media_html($images, $videos, $title); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>
      </section>

      <section class="fides-cx-section" id="how-it-works" aria-labelledby="how-title">
        <h2 class="fides-cx-h2" id="how-title">How it works</h2>
        <?php if ($journey !== '') : ?>
          <div class="fides-ds-prose fides-uc-journey"><?php echo Fides_Use_Case_Text::html($journey); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
        <?php else : ?>
          <p class="fides-cx-muted">No process steps provided yet.</p>
        <?php endif; ?>
        <?php echo Fides_Use_Case_Design::learn_block(true); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </section>

      <section class="fides-cx-section" id="ecosystem" aria-labelledby="ecosystem-title">
        <h2 class="fides-cx-h2" id="ecosystem-title">Ecosystem</h2>
        <?php echo self::ecosystem_html($groups); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </section>

      <section class="fides-cx-section" id="details" aria-labelledby="details-title">
        <h2 class="fides-cx-h2" id="details-title">Details</h2>
        <div class="fides-cx-specs">
          <?php echo self::panel_html('Use case details', $left_rows); // phpcs:ignore WordPress.Security.EscapeOutput ?>
          <?php echo self::panel_html('Formats and protocols', $panel_rows); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>
        <?php if ($tags) : ?>
          <div class="fides-uc-meta">
            <p><strong>Tags</strong> <?php echo esc_html(implode(' · ', $tags)); ?></p>
          </div>
        <?php endif; ?>
        <?php if ($changed_label !== '') : ?>
          <p class="fides-cx-updated"><span>Last updated</span> <time datetime="<?php echo esc_attr(gmdate('Y-m-d', (int) strtotime($changed))); ?>" data-no-translation><?php echo esc_html($changed_label); ?></time></p>
        <?php endif; ?>
      </section>

      <?php if ($related) : ?>
      <section class="fides-cx-section fides-uc-related" id="similar" aria-labelledby="similar-title" data-cx-slider>
        <div class="fides-uc-related__head">
          <h2 class="fides-cx-h2" id="similar-title">You may also be interested in</h2>
          <div class="fides-uc-related__nav" data-cx-slider-nav hidden>
            <span class="fides-uc-related__count" data-uc-slider-count data-no-translation></span>
            <button type="button" class="fides-uc-related__btn" data-cx-slider-prev aria-label="Previous related use cases"><span aria-hidden="true">←</span></button>
            <button type="button" class="fides-uc-related__btn" data-cx-slider-next aria-label="Next related use cases"><span aria-hidden="true">→</span></button>
          </div>
        </div>
        <p class="fides-ds-visually-hidden" role="status" aria-live="polite" data-uc-slider-status></p>
        <ul class="fides-cx-slider__track fides-uc-related__track" role="group" aria-labelledby="similar-title" tabindex="0">
          <?php foreach ($related as $match) : ?>
            <li><?php echo self::related_row($match['item'], $detail_base, (string) ($match['reason'] ?? '')); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>
    </div>
  </div>
  <?php echo class_exists('Fides_DS_Glossary') ? Fides_DS_Glossary::templates() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Result and category per recognition: "Finalist · Collaboration Award 2026".
     *
     * @param list<array<string, mixed>> $awards
     * @return list<array{text:string, url:string}> Text and the awards programme page (empty when unknown).
     */
    private static function award_lines(array $awards): array {
        $lines = array();
        foreach ($awards as $award) {
            $name = trim((string) ($award['category_label'] ?? ''));
            $name = $name !== '' ? $name : trim((string) ($award['program_label'] ?? ''));
            $year = (int) ($award['year'] ?? 0);
            if ($year > 0 && strpos($name, (string) $year) === false) {
                $name = trim($name . ' ' . $year);
            }
            $result = ($award['place'] ?? 0) === 1 ? 'Winner' : 'Finalist';
            $url = trim((string) ($award['program_url'] ?? ''));
            $text = $name !== '' ? $result . ' · ' . $name : $result;
            $lines[ $text ] = array('text' => $text, 'url' => preg_match('#^https?://#i', $url) ? $url : '');
        }
        return array_values($lines);
    }

    /**
     * @param array<string, array{label:string, value:string}> $rows Label and value as ready HTML.
     */
    private static function panel_html(string $title, array $rows): string {
        if (! $rows) {
            return '';
        }
        $html = '<section class="fides-cx-spec"><h3 class="fides-cx-spec__title">' . esc_html($title) . '</h3><dl class="fides-cx-spec__rows">';
        foreach ($rows as $row) {
            $html .= '<div class="fides-cx-spec__row"><dt>' . $row['label'] . '</dt><dd>' . $row['value'] . '</dd></div>';
        }
        return $html . '</dl></section>';
    }

    /**
     * Credential formats, protocols and profiles shown in "Formats and protocols". A value with a definition in the
     * shared vocabulary becomes a glossary button, as on the wallet connector pages.
     *
     * @param array<string, mixed> $item
     * @return array<string, array{label:string, value:string}>
     */
    private static function format_rows(array $item): array {
        $taxonomy = fides_use_case_catalog_taxonomy_options();
        $rows     = array();
        foreach (array(
            'vcFormats'             => array('Credential formats', 'vcFormat'),
            'issuanceProtocols'     => array('Issuance protocols', 'issuanceProtocol'),
            'presentationProtocols' => array('Presentation protocols', 'presentationProtocol'),
            'interopProfiles'       => array('Interoperability profiles', 'interopProfile'),
        ) as $key => $meta) {
            $values = isset($item[ $key ]) && is_array($item[ $key ]) ? $item[ $key ] : array();
            $parts  = array();
            foreach ($values as $value) {
                $value = trim((string) $value);
                if ($value === '') {
                    continue;
                }
                $label   = isset($taxonomy[ $key ][ $value ]) ? (string) $taxonomy[ $key ][ $value ] : $value;
                // Interop profile names link to the comparison when the Interop Profiles plugin knows them.
                $linked = '';
                if ($key === 'interopProfiles' && function_exists('fides_interop_profile_value_html')) {
                    $match  = Fides_Use_Case_Design::vocabulary_match($label, $value);
                    $linked = fides_interop_profile_value_html($value, $label, (string) ($match['key'] ?? ''), (array) ($match['entry'] ?? array()));
                }
                $parts[] = $linked !== '' ? $linked : self::term_value($label, $value);
            }
            if ($parts) {
                $rows[ $meta[0] ] = array('label' => self::term_label($meta[0], $meta[1]), 'value' => implode(' · ', $parts));
            }
        }
        return $rows;
    }

    /** Row label with a small (i) button that opens the shared glossary definition; plain text without a definition. */
    private static function term_label(string $label, string $key): string {
        $entry = $key !== '' ? Fides_Use_Case_Design::vocabulary($key) : array();
        if (! $entry || ! class_exists('Fides_DS_Glossary') || strpos(Fides_DS_Glossary::term($label, $key, $entry), '<button') !== 0) {
            return esc_html($label);
        }
        $name = class_exists('Fides_CX_Shell') ? Fides_CX_Shell::translated('Definition of ' . lcfirst($label)) : 'Definition of ' . lcfirst($label);
        return '<span class="fides-cx-termhead"><span>' . esc_html($label) . '</span>'
            . '<button type="button" class="fides-cx-info" data-fides-ds-term="' . esc_attr(Fides_DS_Glossary::template_id($key)) . '" aria-haspopup="dialog" aria-label="' . esc_attr($name) . '">'
            . '<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><circle cx="8" cy="8" r="6.5" fill="none" stroke="currentColor" stroke-width="1.3"/><path d="M8 7v4.2M8 4.6v.1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg></button></span>';
    }

    /** A value that has a definition becomes a glossary button; any other value is plain text. */
    private static function term_value(string $label, string $raw): string {
        // Credential format ids differ from the vocabulary keys ("mdoc" is defined as "mDL/mDoc").
        $aliases = array('sd_jwt_vc' => 'SD-JWT-VC', 'mdoc' => 'mDL/mDoc', 'jwt_vc' => 'JWT-VC', 'anoncreds' => 'AnonCreds', 'vcdm_2_0' => 'VCDM 2.0', 'vcdm_1_1' => 'VCDM 1.1');
        $match   = class_exists('Fides_DS_Glossary') ? Fides_Use_Case_Design::vocabulary_match($label, $raw, $aliases[ $raw ] ?? '') : array();
        return $match ? Fides_DS_Glossary::term($label, $match['key'], $match['entry']) : esc_html($label);
    }

    /**
     * Stored ids with their display labels.
     *
     * @param array<string, mixed> $item
     * @return array<string, string>
     */
    private static function taxonomy_raw(array $item, string $key): array {
        $taxonomy = fides_use_case_catalog_taxonomy_options();
        $values   = isset($item[ $key ]) && is_array($item[ $key ]) ? $item[ $key ] : array();
        $out      = array();
        foreach ($values as $value) {
            $value = (string) $value;
            if ($value !== '') {
                $out[ $value ] = isset($taxonomy[ $key ][ $value ]) ? (string) $taxonomy[ $key ][ $value ] : $value;
            }
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $item
     * @return list<string>
     */
    private static function taxonomy_labels(array $item, string $key): array {
        $taxonomy = fides_use_case_catalog_taxonomy_options();
        $values = isset($item[ $key ]) && is_array($item[ $key ]) ? $item[ $key ] : array();
        $labels = array();
        foreach ($values as $value) {
            $value = (string) $value;
            if ($value !== '') {
                $labels[] = isset($taxonomy[ $key ][ $value ]) ? (string) $taxonomy[ $key ][ $value ] : $value;
            }
        }
        return $labels;
    }

    /**
     * Organisations and wallets as the shared wallet cards, roles as three plain lists.
     *
     * @param array<string, array{label:string, anchor:string, items:list<array{label:string, href:string, external:bool, source:string, identifier:string}>}> $groups
     */
    private static function ecosystem_html(array $groups): string {
        $titles = array(
            'organizations'   => array('Organisations involved', 'organisations'),
            'personalWallets' => array('Personal wallets used', 'personal wallets'),
            'businessWallets' => array('Business wallets used', 'business wallets'),
            'rps'             => array('Relying parties', ''),
            'issuers'         => array('Issuers', ''),
            'credentials'     => array('Credential types', ''),
        );
        // Every group is shown, also when the submitter filled in nothing (Paper "Ecosystem from catalog data").
        $empty = array(
            'organizations'   => 'No organisations shown.',
            'personalWallets' => 'No personal wallets shown.',
            'businessWallets' => 'No business wallets shown.',
            'rps'             => 'No relying parties shown.',
            'issuers'         => 'No issuers shown.',
            'credentials'     => 'No credential types shown.',
        );
        $html = '';
        foreach (array('organizations', 'personalWallets', 'businessWallets') as $key) {
            if (! isset($groups[ $key ])) {
                $html .= '<div class="fides-uc-eco__group"><h3 class="fides-cx-h2 fides-cx-h2--sub">' . esc_html($titles[ $key ][0]) . '</h3>'
                    . '<p class="fides-cx-wallets-empty">' . esc_html($empty[ $key ]) . '</p></div>';
                continue;
            }
            $anchor = $key === 'organizations' ? 'organisations' : $groups[ $key ]['anchor'];
            $items  = $groups[ $key ]['items'];
            $html  .= '<div class="fides-uc-eco__group" id="' . esc_attr($anchor) . '"><h3 class="fides-cx-h2 fides-cx-h2--sub">' . esc_html($titles[ $key ][0]) . '</h3>'
                . '<ul class="fides-cx-wallets" data-cx-wallets>';
            foreach ($items as $row) {
                $html .= '<li>' . self::relation_card($row, $key) . '</li>';
            }
            $html .= '</ul>' . self::view_all_button(count($items), $titles[ $key ][1]) . '</div>';
        }
        $roles = '';
        foreach (array('rps', 'issuers', 'credentials') as $key) {
            if (! isset($groups[ $key ])) {
                $roles .= '<div class="fides-uc-eco__role"><h3 class="fides-cx-h2 fides-cx-h2--sub">' . esc_html($titles[ $key ][0]) . '</h3>'
                    . '<p class="fides-cx-wallets-empty">' . esc_html($empty[ $key ]) . '</p></div>';
                continue;
            }
            $roles .= '<div class="fides-uc-eco__role" id="' . esc_attr($groups[ $key ]['anchor']) . '"><h3 class="fides-cx-h2 fides-cx-h2--sub">' . esc_html($titles[ $key ][0]) . '</h3>'
                . '<ul class="fides-uc-eco__list" data-cx-wallets>';
            foreach ($groups[ $key ]['items'] as $row) {
                $roles .= '<li>' . self::eco_role($row, $key === 'credentials') . '</li>';
            }
            $roles .= '</ul>' . self::more_button(count($groups[ $key ]['items']), 3) . '</div>';
        }
        if ($roles !== '') {
            $html .= '<div class="fides-uc-eco__roles">' . $roles . '</div>';
        }
        return '<div class="fides-uc-eco">' . $html . '</div>';
    }

    private static function view_all_button(int $count, string $noun): string {
        if ($count <= 2) {
            return '';
        }
        return '<button type="button" class="fides-cx-wallets-more" data-cx-wallets-more hidden aria-expanded="false">'
            . '<span data-cx-wallets-more-label>View all&nbsp;<span data-no-translation>' . esc_html((string) $count) . '</span>&nbsp;' . esc_html($noun) . '&nbsp;<span aria-hidden="true">→</span></span>'
            . '<span data-cx-wallets-less-label hidden>View less</span></button>';
    }

    /**
     * Same card as the compatible-wallets list of the other catalogs: logo box, name, arrow.
     *
     * @param array{label:string, href:string, external:bool, source:string, identifier:string} $row
     */
    private static function relation_card(array $row, string $key): string {
        $label = (string) $row['label'];
        // A phrase such as "And many more" is text, not a reference: no logo, no link, no arrow.
        if (self::is_filler_label($label)) {
            return '<div class="fides-cx-wallet fides-relation-card fides-relation-card--text"><span class="fides-cx-wallet__text"><span class="fides-cx-wallet__name">' . esc_html($label) . '</span></span></div>';
        }
        $initial = $label !== '' ? mb_strtoupper(mb_substr($label, 0, 1)) : '?';
        $logo = self::logo_for($key, (string) ($row['ref'] ?? ''));
        $mark = $logo !== ''
            ? '<img src="' . esc_url($logo) . '" alt="" loading="lazy" decoding="async" data-cx-logo><span class="fides-cx-logo-fallback" aria-hidden="true" hidden>' . esc_html($initial) . '</span>'
            : '<span class="fides-cx-logo-fallback" aria-hidden="true">' . esc_html($initial) . '</span>';
        $text = '<span class="fides-cx-wallet__text"><span class="fides-cx-wallet__name fides-relation-card__title">' . esc_html($label) . '</span></span>';
        if ($row['href'] === '') {
            return '<div class="fides-cx-wallet fides-relation-card fides-relation-card--plain"><span class="fides-cx-wallet__logo">' . $mark . '</span>' . $text . '</div>';
        }
        $external = ! empty($row['external']);
        $like     = '';
        if (! $external && class_exists('Fides_CX_Shell')) {
            if (($key === 'personalWallets' || $key === 'businessWallets') && class_exists('Fides_Wallet_Design') && method_exists('Fides_Wallet_Design', 'likes')) {
                $like = Fides_CX_Shell::relation_likes((int) Fides_Wallet_Design::likes((string) ($row['ref'] ?? '')));
            }
        }
        // A link outside the FIDES catalogs gets its own look: outbound arrow, no catalog hover fill on the arrow.
        return '<a class="fides-cx-wallet fides-relation-card' . ($external ? ' fides-relation-card--external' : '') . '" href="' . esc_url($row['href']) . '"' . ($external ? ' rel="noopener" target="_blank"' : '') . '>'
            . '<span class="fides-cx-wallet__logo">' . $mark . '</span>' . $text
            . $like
            . '<span class="fides-cx-wallet__arrow fides-relation-card__arrow" aria-hidden="true">' . ($external ? '↗' : '→') . '</span>'
            . ($external ? '<span class="fides-ds-visually-hidden"> (opens an external site in a new tab)</span>' : '')
            . '</a>';
    }

    /** "And many more", "Others", "etc." and similar placeholders typed in place of a name. */
    private static function is_filler_label(string $label): bool {
        return preg_match('/^\s*(and\s+)?(many\s+|much\s+)?(more|others?|etc\.?|\.\.\.|…)\s*\.?\s*$/i', $label) === 1;
    }

    /** @var array<string, array<string, string>> */
    private static $logo_maps = array();

    /**
     * Logo of a linked catalog record (wallet or organisation) from the shared catalog cache, or ''.
     */
    private static function logo_for(string $key, string $ref): string {
        $type = $key === 'organizations' ? 'organization' : ($key === 'personalWallets' || $key === 'businessWallets' ? 'wallet' : '');
        if ($type === '' || $ref === '' || ! class_exists('Fides_Catalog_Source')) {
            return '';
        }
        if (! isset(self::$logo_maps[ $type ])) {
            $map    = array();
            $source = Fides_Catalog_Source::for($type);
            foreach ($source ? (array) $source->all() : array() as $record) {
                if (! is_array($record) || empty($record['id'])) {
                    continue;
                }
                $logo = '';
                foreach (array('logoUri', 'logo') as $field) {
                    $logo = self::http_url((string) ($record[ $field ] ?? ''));
                    if ($logo !== '') {
                        break;
                    }
                }
                if ($logo === '' && isset($record['provider']) && is_array($record['provider'])) {
                    $logo = self::http_url((string) ($record['provider']['logo'] ?? ''));
                }
                $map[ (string) $record['id'] ] = $logo;
            }
            self::$logo_maps[ $type ] = $map;
        }
        return self::$logo_maps[ $type ][ $ref ] ?? '';
    }

    private const MEDIA_TILES = 3;
    private const ICON_IMAGE  = '<svg class="fides-cx-media__icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg>';

    /**
     * Same media block as the connector catalog: stage plus a row of compact tiles that is always shown.
     *
     * @param list<string> $images
     * @param list<array<string, string>> $videos
     */
    private static function media_html(array $images, array $videos, string $title_of_case): string {
        $items = Fides_DS_Gallery::items($images, $videos);
        // The source has no captions. The record title makes each label say what it shows: "<title>: image 1 of 2".
        $counts = array('image' => count($images), 'video' => count($videos));
        $seen   = array('image' => 0, 'video' => 0);
        foreach ($items as $i => $media) {
            $kind = $media['kind'] === 'video' ? 'video' : 'image';
            ++$seen[ $kind ];
            $items[ $i ]['label'] = $title_of_case . ': ' . $kind . ' ' . $seen[ $kind ] . ($counts[ $kind ] > 1 ? ' of ' . $counts[ $kind ] : '');
        }
        $title = $items ? Fides_DS_Gallery::title(count($images), count($videos)) : 'Media';
        $tiles = '';
        foreach ($items as $index => $media) {
            $tiles .= '<li><a class="fides-ds-gallery__thumb fides-cx-tile" href="' . esc_url(Fides_Use_Case_Design::outbound_url($media['url'])) . '" data-kind="' . esc_attr($media['kind']) . '"'
                . ' data-label="' . esc_attr($media['label']) . '" data-poster="' . esc_url($media['poster']) . '"'
                . ' data-embed="' . esc_url($media['embed']) . '" data-provider="' . esc_attr($media['provider']) . '"'
                . ($index === 0 ? ' aria-current="true"' : '') . '>'
                . '<span class="fides-ds-gallery__thumb-media">' . ($media['poster'] !== '' ? '<img src="' . esc_url($media['poster']) . '" alt="" loading="lazy" decoding="async" onerror="this.closest(\'.has-thumb\').classList.remove(\'has-thumb\');this.remove()">' : '') . '</span>'
                . '<span class="fides-ds-visually-hidden">Show ' . esc_html($media['label']) . '</span></a></li>';
        }
        for ($i = $items ? count($items) : 0; $i < self::MEDIA_TILES; $i++) {
            $tiles .= '<li class="fides-cx-tile fides-cx-tile--empty" aria-hidden="true">' . self::ICON_IMAGE . '</li>';
        }
        $html = '<div class="fides-cx-media" role="group" aria-label="' . esc_attr($title) . '">';
        if ($items) {
            $html .= '<div class="fides-ds-gallery fides-cx-gallery" data-fides-ds-gallery>'
                . '<div class="fides-ds-gallery__stage" aria-live="polite">' . Fides_DS_Gallery::stage_html($items[0]) . '</div>';
        } else {
            $html .= '<div class="fides-cx-gallery"><div class="fides-cx-media__empty">' . self::ICON_IMAGE . '<p>No videos or images provided yet.</p></div>';
        }
        $list_label = $items ? ' aria-label="' . esc_attr($title) . '"' : ' aria-hidden="true"';
        return $html . '<ul class="fides-ds-gallery__strip fides-cx-tiles"' . $list_label . '>' . $tiles . '</ul></div></div>';
    }

    /** @param array{label:string, href:string, external:bool, source:string, identifier:string} $row */
    private static function eco_role(array $row, bool $credential): string {
        $icon = $credential
            ? '<svg width="26" height="26" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M8 12l3 3 5-6" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>'
            : '<svg width="26" height="26" viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M9 7h1m4 0h1M9 11h1m4 0h1M9 15h1m4 0h1M10 21v-3h4v3" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';
        $mark = '<span class="fides-uc-eco__icon" aria-hidden="true">' . $icon . '</span>';
        $label = esc_html((string) $row['label']);
        if ($row['href'] === '') {
            return '<span class="fides-uc-eco__item">' . $mark . '<span>' . $label . '</span></span>';
        }
        $external = ! empty($row['external']);
        return '<a class="fides-uc-eco__item fides-uc-eco__item--link" href="' . esc_url($row['href']) . '"' . ($external ? ' rel="noopener" target="_blank"' : '') . '>' . $mark
            . '<span>' . $label . ($external ? ' <span aria-hidden="true">↗</span><span class="fides-ds-visually-hidden"> (opens in a new tab)</span>' : '') . '</span></a>';
    }

    /**
     * Organization catalog id of the submitting organisation: the stored reference, else the linked organisation with the
     * same name, else a catalog record with that name. Empty when the organization catalog has no such record.
     *
     * @param array<string, mixed> $item
     */
    private static function submitter_org_id(array $item, string $name): string {
        if (! class_exists('Fides_Organization_Design') || $name === '') {
            return '';
        }
        $candidates = array(trim((string) ($item['organizationRef'] ?? $item['orgId'] ?? '')));
        $links      = isset($item['links']['organizations']) && is_array($item['links']['organizations']) ? $item['links']['organizations'] : array();
        foreach ($links as $link) {
            if (is_array($link) && ! empty($link['refId']) && strcasecmp(trim((string) ($link['labelRaw'] ?? '')), $name) === 0) {
                $candidates[] = (string) $link['refId'];
            }
        }
        foreach ($candidates as $candidate) {
            if ($candidate !== '' && Fides_Organization_Design::find($candidate) !== null) {
                return $candidate;
            }
        }
        foreach (Fides_Organization_Design::items() as $record) {
            if (strcasecmp(trim((string) ($record['name'] ?? '')), $name) === 0 || strcasecmp(trim((string) ($record['legalName'] ?? '')), $name) === 0) {
                return (string) $record['id'];
            }
        }
        return '';
    }

    /** Compact related-case row: icon, title, "Country · Sector", the reason it is suggested, arrow. */
    private static function related_row(array $item, string $detail_base, string $reason = ''): string {
        $meta = implode(' · ', array_filter(array(Fides_Use_Case_Design::country_label($item), Fides_Use_Case_Design::sector_label($item)), 'strlen'));
        $image = trim((string) ($item['imageUrl'] ?? ''));
        $thumb = preg_match('#^https?://#i', $image) ? '<img src="' . esc_url($image) . '" alt="" loading="lazy" decoding="async">' : '';
        return '<a class="fides-uc-related__card fides-cx-wallet fides-relation-card' . ($thumb !== '' ? ' has-thumb' : '') . '" href="' . esc_url(Fides_Use_Case_Design::detail_url((string) ($item['id'] ?? ''), $detail_base)) . '">'
            . '<span class="fides-uc-related__icon" aria-hidden="true">' . $thumb . '<svg width="18" height="18" viewBox="0 0 24 24"><path d="M7 3h7l4 4v14H7zM14 3v5h4M10 12h5m-5 4h5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>'
            . '<span class="fides-uc-related__text"><span class="fides-uc-related__title fides-relation-card__title">' . esc_html((string) ($item['title'] ?? '')) . '</span>'
            . ($meta !== '' ? '<span class="fides-uc-related__meta">' . esc_html($meta) . '</span>' : '')
            . ($reason !== '' ? '<span class="fides-uc-related__why"><span>Why:</span> ' . esc_html($reason) . '</span>' : '') . '</span>'
            . '<span class="fides-uc-related__go fides-cx-wallet__arrow fides-relation-card__arrow" aria-hidden="true">→</span></a>';
    }

    private static function share_html(string $page_url, string $title): string {
        $shared = add_query_arg(array(
            'utm_source'   => 'linkedin',
            'utm_medium'   => 'social',
            'utm_campaign' => 'use_case_share',
        ), $page_url);
        $linkedin = 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($shared);
        return '<div class="fides-cx-share" data-cx-share>'
            . '<button type="button" class="fides-cx-share__btn" aria-haspopup="menu" aria-expanded="false" aria-controls="fides-cx-share-menu" data-cx-share-url="' . esc_url($page_url) . '" aria-label="' . esc_attr('Share ' . $title) . '">'
            . self::ICON_SHARE . '<span class="fides-ds-visually-hidden">Share</span></button>'
            . '<div class="fides-cx-share__menu" id="fides-cx-share-menu" role="menu" hidden>'
            . '<p class="fides-cx-share__title">Share this use case</p>'
            . '<a class="fides-cx-share__option" role="menuitem" href="' . esc_url($linkedin) . '" target="_blank" rel="noopener noreferrer">' . self::ICON_LINKEDIN . '<span>Share on LinkedIn</span></a>'
            . '<button type="button" class="fides-cx-share__option" role="menuitem" data-cx-share-copy><span data-cx-share-copy-text>Copy link</span></button>'
            . '</div></div>';
    }

    private static function likes_html(string $id, int $likes, string $page_url): string {
        $count = '<span class="fides-cx-likes__count"><span aria-hidden="true" data-cx-like-star>' . (is_user_logged_in() ? '☆' : '★') . '</span> <span data-no-translation data-cx-like-count>'
            . esc_html((string) $likes) . '</span> <span data-cx-like-word>' . ($likes === 1 ? 'like' : 'likes') . '</span></span>';
        $html = '<div class="fides-cx-likes" data-cx-like="' . esc_attr($id) . '" data-cx-like-type="usecase">';
        if (is_user_logged_in()) {
            $html .= '<button type="button" class="fides-cx-like" aria-pressed="false" data-cx-like-toggle>' . $count
                . '<span class="fides-ds-visually-hidden"> Like this use case</span></button>';
        } else {
            $html .= $count . '<a class="fides-cx-likes__note" href="' . esc_url(wp_login_url($page_url)) . '">Sign in to like</a>';
        }
        $html .= '<template data-cx-like-parts><span data-part="one">like</span><span data-part="many">likes</span>'
            . '<span data-part="error">Your like could not be saved. Please try again.</span></template></div>';
        return $html;
    }

    private static function more_button(int $count, int $visible): string {
        if ($count <= $visible) {
            return '';
        }
        return '<button type="button" class="fides-cx-wallets-more fides-uc-more" data-cx-wallets-more hidden aria-expanded="false">'
            . '<span data-cx-wallets-more-label>More…<span class="fides-ds-visually-hidden"> (<span data-no-translation>' . esc_html((string) ($count - $visible)) . '</span> more)</span></span>'
            . '<span data-cx-wallets-less-label hidden>Show fewer</span></button>';
    }

    /**
     * @return list<string>
     */
    private static function paragraphs(string $text): array {
        $text = trim(str_replace("\r\n", "\n", $text));
        if ($text === '') {
            return array();
        }
        return array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', $text))));
    }

    /**
     * @param list<string> $paragraphs
     */
    private static function paragraphs_html(array $paragraphs): string {
        $html = '';
        foreach ($paragraphs as $paragraph) {
            $html .= '<p>' . nl2br(esc_html($paragraph), false) . '</p>';
        }
        return $html;
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, string> theme slug => label
     */
    private static function theme_options(array $item): array {
        $options = fides_use_case_catalog_theme_options();
        $themes  = isset($item['themes']) && is_array($item['themes']) ? $item['themes'] : array();
        $labels  = array();
        foreach ($themes as $theme) {
            $theme = (string) $theme;
            if ($theme !== '') {
                $labels[$theme] = $options[$theme] ?? $theme;
            }
        }
        return $labels;
    }

    /**
     * Role groups keyed by link key; empty roles are left out. Only exact
     * duplicate references (same name, destination and identifier) are shown
     * once; different records with the same name stay separate.
     *
     * @param array<string, mixed> $item
     * @return array<string, array{label:string, anchor:string, items:list<array{label:string, href:string, external:bool, source:string, identifier:string}>}>
     */
    public static function relation_groups(array $item): array {
        $links  = isset($item['links']) && is_array($item['links']) ? $item['links'] : array();
        $groups = array();
        foreach (self::RELATION_GROUPS as $key => $config) {
            $list = isset($links[$key]) && is_array($links[$key]) ? $links[$key] : array();
            $rows = array();
            $seen = array();
            foreach ($list as $link) {
                if (! is_array($link)) {
                    continue;
                }
                $relation = self::relation($link, $key, (string) $item['id']);
                $dedupe   = $relation['label'] . '|' . $relation['href'] . '|' . $relation['identifier'];
                if ($relation['label'] !== '' && ! isset($seen[$dedupe])) {
                    $seen[$dedupe] = true;
                    $rows[] = $relation;
                }
            }
            // Catalog records first, then submitter-only items. Placeholders such as "And many more" always close the list.
            $catalog = array();
            $manual  = array();
            $filler  = array();
            foreach ($rows as $row) {
                if (self::is_filler_label((string) $row['label'])) {
                    $filler[] = $row;
                } elseif (trim((string) ($row['ref'] ?? '')) !== '') {
                    $catalog[] = $row;
                } else {
                    $manual[] = $row;
                }
            }
            $rows = array_merge($catalog, $manual, $filler);
            if ($rows) {
                $groups[$key] = array('label' => $config[0], 'anchor' => 'ecosystem-' . strtolower($key), 'items' => $rows);
            }
        }
        return $groups;
    }

    /**
     * Section label, anchor and number of listed rows per relation type, as
     * the page shows them (used by the homepage spotlight).
     *
     * @param array<string, mixed> $item
     * @return array<string, array{label:string, anchor:string, total:int}>
     */
    public static function relation_counts(array $item): array {
        $counts = array();
        foreach (self::relation_groups($item) as $key => $group) {
            $counts[ $key ] = array(
                'label'  => $group['label'],
                'anchor' => $key === 'organizations' ? 'organisations' : $group['anchor'],
                'total'  => count($group['items']),
            );
        }
        return $counts;
    }

    /**
     * Catalog deep link when the relation references a FIDES catalog record,
     * the relation's own http(s) URL otherwise, or plain text. A non-web
     * identifier in the url field (e.g. a URN) is kept and shown as text.
     *
     * @param array<string, mixed> $link
     * @return array{label:string, href:string, external:bool, source:string, identifier:string}
     */
    private static function relation(array $link, string $key, string $use_case_id): array {
        $ref        = trim((string) ($link['refId'] ?? ''));
        $raw_url    = trim((string) ($link['url'] ?? ''));
        $url        = self::http_url($raw_url);
        $identifier = $url === '' && preg_match('~^https?:~i', $raw_url) !== 1 ? $raw_url : '';
        if ($ref !== '' && $key === 'credentials') {
            $ref = Fides_Use_Case_Design::credential_canonical_id($ref);
        }
        $label = trim((string) ($link['labelRaw'] ?? ''));
        $label = $label !== '' ? $label : ($ref !== '' ? $ref : ($url !== '' ? $url : $identifier));
        if ($identifier === $label) {
            $identifier = '';
        }
        $urls  = fides_use_case_catalog_catalog_urls();
        $href  = '';
        if ($ref !== '' && isset(self::RELATION_GROUPS[$key])) {
            [, $url_key, $param] = self::RELATION_GROUPS[$key];
            $base = isset($urls[$url_key]) ? rtrim((string) $urls[$url_key], '/') : '';
            if ($key === 'organizations') {
                $href = Fides_Use_Case_Design::organization_profile_href($ref, 'usecase:' . $use_case_id);
            } elseif (($key === 'personalWallets' || $key === 'businessWallets') && $ref !== '') {
                $href = class_exists('Fides_Wallet_Design')
                    ? Fides_Wallet_Design::share_url($ref)
                    : home_url('/wallet/' . rawurlencode($ref) . '/');
            } elseif ($base !== '' && $param !== '') {
                $href = $base . '/?' . $param . '=' . rawurlencode($ref);
            }
        }
        $external = false;
        if ($href === '' && $url !== '') {
            $href     = $url;
            $external = true;
        }
        $in_catalog = ($link['source'] ?? '') === 'catalog' && $ref !== '';
        return array(
            'label'      => $label,
            'ref'        => $ref,
            'href'       => $href,
            'external'   => $external,
            'source'     => $in_catalog ? 'FIDES catalog record' : 'Listed by the submitter',
            'identifier' => $identifier,
        );
    }

    private static function http_url(string $url): string {
        return Fides_DS_Gallery::http_url($url);
    }

    /**
     * @param array<string, mixed> $item
     * @return list<array{url:string, provider_label:string, poster:string, embed:string}>
     */
    private static function videos(array $item): array {
        $rows = isset($item['videos']) && is_array($item['videos']) ? $item['videos'] : array();
        if (! $rows && isset($item['video']) && is_array($item['video'])) {
            $rows = array($item['video']);
        }
        $videos = array();
        foreach ($rows as $row) {
            $video = is_array($row) ? Fides_DS_Gallery::video((string) ($row['url'] ?? ''), (string) ($row['provider'] ?? '')) : null;
            if ($video !== null && ! isset($videos[$video['url']])) {
                $videos[$video['url']] = $video;
            }
        }
        return array_values($videos);
    }

    /**
     * @param array<string, mixed> $item
     * @return list<string>
     */
    private static function images(array $item): array {
        $images = isset($item['imageUrls']) && is_array($item['imageUrls']) ? $item['imageUrls'] : array();
        if (! empty($item['imageUrl'])) {
            array_unshift($images, (string) $item['imageUrl']);
        }
        return array_values(array_unique(array_filter(array_map(array(__CLASS__, 'http_url'), array_map('strval', $images)))));
    }
}
