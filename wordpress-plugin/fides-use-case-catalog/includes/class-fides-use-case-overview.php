<?php
/**
 * Server-rendered use case overview for the design pilot.
 *
 * Same shell as the organization overview: GET form, sidebar filters from 1024px,
 * full-screen filter panel and sort sheet below that. The classic shortcode stays
 * when design="pilot" is absent or the shared shell is missing.
 *
 * @package fides-use-case-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Use_Case_Overview {

    private const ICON_SEARCH  = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';
    private const ICON_CHEVRON = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';
    private const ICON_X       = '<svg aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
    private const ICON_GRID    = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>';
    private const ICON_LIST    = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>';
    private const ICON_CHECK   = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';

    /**
     * @param array<string, string> $atts
     */
    public static function render(array $atts): string {
        $items    = Fides_Use_Case_Design::items();
        $state    = Fides_Use_Case_Design::requested_state();
        $base     = self::base_url();
        $title    = trim((string) ($atts['title'] ?? '')) ?: 'Use cases';
        $detail   = trim((string) ($atts['detail_url'] ?? ''));
        $add      = Fides_Use_Case_Design::local_url(trim((string) ($atts['add_url'] ?? '')));
        $update   = function_exists('fides_use_case_catalog_update_form_url') ? fides_use_case_catalog_update_form_url() : '';
        if (class_exists('Fides_Catalog_Closing')) {
            Fides_Catalog_Closing::register('use-cases', array(
                'title'       => 'Add or update a listing',
                'about_title' => 'About this catalog',
            ));
            $closing_actions = array();
            if ($add !== '') {
                $closing_actions[] = array('url' => $add, 'label' => 'Add a use case', 'form' => '1');
            }
            if ($update !== '') {
                $closing_actions[] = array('url' => $update, 'label' => 'Update a use case', 'form' => '1');
            }
            Fides_Catalog_Closing::set_actions('use-cases', $closing_actions);
        }
        $filtered = Fides_Use_Case_Design::sort_items(Fides_Use_Case_Design::filter_items($items, $state), $state);
        $total    = count($filtered);
        $pages    = max(1, (int) ceil($total / Fides_Use_Case_Design::PAGE_SIZE));
        $page     = min($state['page'], $pages);
        $visible  = array_slice($filtered, ($page - 1) * Fides_Use_Case_Design::PAGE_SIZE, Fides_Use_Case_Design::PAGE_SIZE);
        $facets   = $items ? Fides_Use_Case_Design::facets($items, $state) : array();
        $blank    = $state;
        $blank['q'] = '';
        $blank['filters'] = array_fill_keys(array_keys(Fides_Use_Case_Design::FILTERS), array());
        $universe = $items ? Fides_Use_Case_Design::facets($items, $blank) : array();
        $active   = Fides_Use_Case_Design::active_count($state);
        $clear    = $state;
        $clear['filters'] = $blank['filters'];
        $clear['page'] = 1;
        $clear_url = Fides_Use_Case_Design::url_for($base, $clear);
        $metrics  = Fides_Use_Case_Design::metrics($filtered);
        $ask      = has_action('fides_assistant_enqueue_headless') !== false;
        $explorer = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/ecosystem-explorer/') : home_url('/ecosystem-explorer/');
        $body     = trim((string) ($atts['content'] ?? ''));
        $intro    = trim((string) ($atts['intro'] ?? ''));
        $wallets_topic = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/learn/topics/the-big-picture/what-is-a-digital-wallet/') : home_url('/learn/topics/the-big-picture/what-is-a-digital-wallet/');
        $credentials_topic = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/learn/topics/the-big-picture/what-is-a-credential/') : home_url('/learn/topics/the-big-picture/what-is-a-credential/');

        ob_start();
        ?>
<div class="fides-ds fides-cx fides-cx-overview" data-cx-overview>
  <div class="fides-ds-page fides-cx__page">
    <?php
    echo class_exists('Fides_DS_Page_Header') ? Fides_DS_Page_Header::crumbs(array( // phpcs:ignore WordPress.Security.EscapeOutput
        array('label' => 'Ecosystem Explorer', 'url' => $explorer),
        array('label' => $title, 'url' => ''),
    ), 'fides-cx-crumbs') : '';
    ?>
    <header class="fides-cx-intro">
      <h1 class="fides-cx-title"><?php echo esc_html($title); ?></h1>
      <div class="fides-cx-intro__row">
        <div class="fides-cx-intro__text">
          <div class="fides-cx-intro__full fides-cx-wide-only">
            <?php if ($body !== '') : ?>
              <?php echo wp_kses_post(wpautop(do_shortcode(shortcode_unautop($body)))); ?>
            <?php else : ?>
            <p>Discover real-world examples of <a href="<?php echo esc_url($wallets_topic); ?>">digital wallets</a> and <a href="<?php echo esc_url($credentials_topic); ?>">verifiable credentials</a> in action — passwordless login, age verification, digital travel, cross-border and public services, and more. Learn from proven patterns, compare approaches, and reuse what works instead of starting from scratch.</p>
            <?php endif; ?>
          </div>
          <?php if ($intro !== '') : ?>
            <p class="fides-cx-intro__lead fides-cx-narrow-only"><?php echo esc_html($intro); ?></p>
          <?php endif; ?>
        </div>
        <div class="fides-cx-intro__actions fides-cx-wide-only">
          <?php if ($add !== '') : ?>
            <a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url($add); ?>"><span>Add</span><span class="fides-ds-visually-hidden"> a use case</span> <span aria-hidden="true">→</span></a>
          <?php endif; ?>
          <?php if ($update !== '') : ?>
            <a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url($update); ?>"><span>Update</span><span class="fides-ds-visually-hidden"> a use case</span> <span aria-hidden="true">→</span></a>
          <?php endif; ?>
        </div>
      </div>
    </header>

    <?php if (! $items) : ?>
      <div class="fides-cx-state fides-cx-state--error" role="status">
        <h2 class="fides-cx-state__title">The use case catalog could not be loaded right now.</h2>
        <p>Please try again in a few minutes.</p>
      </div>
    <?php else : ?>
    <form class="fides-cx-panel" method="get" action="<?php echo esc_url($base); ?>" data-cx-form>
      <button type="submit" class="fides-ds-visually-hidden" tabindex="-1">Search</button>
      <input type="hidden" name="view" value="<?php echo esc_attr($state['view']); ?>" data-cx-view-input<?php echo $state['view'] === 'list' ? '' : ' disabled'; ?>>
      <aside class="fides-cx-filters" id="fides-cx-filters" aria-labelledby="fides-cx-filters-title" data-cx-filters>
        <div class="fides-cx-filters__head">
          <h2 class="fides-cx-filters__title" id="fides-cx-filters-title">Filters</h2>
          <span class="fides-cx-badge" data-cx-active-badge<?php echo $active > 0 ? '' : ' hidden'; ?>><span data-no-translation><?php echo esc_html((string) $active); ?></span><span class="fides-ds-visually-hidden"> active</span></span>
          <a class="fides-cx-clear fides-cx-wide-only" href="<?php echo esc_url($clear_url); ?>" data-cx-clear<?php echo $active > 0 ? '' : ' hidden'; ?>><span aria-hidden="true">×</span> <span>Clear</span><span class="fides-ds-visually-hidden"> filters</span></a>
          <button type="button" class="fides-cx-filters__close fides-cx-narrow-only" data-cx-close aria-label="Close filters"><?php echo self::ICON_X; // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
        </div>
        <div class="fides-cx-filters__body">
          <?php echo self::groups_html($universe, $facets, $state); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>
        <div class="fides-cx-filters__foot fides-cx-narrow-only">
          <button type="button" class="fides-cx-btn fides-cx-btn--outline" data-cx-clear-draft>Clear all</button>
          <button type="submit" class="fides-cx-btn fides-cx-btn--primary" data-cx-apply>
            <span>Show</span> <span data-cx-draft-count data-no-translation><?php echo esc_html((string) $total); ?></span>
            <span data-cx-word-one<?php echo $total === 1 ? '' : ' hidden'; ?>>result</span><span data-cx-word-many<?php echo $total === 1 ? ' hidden' : ''; ?>>results</span>
          </button>
        </div>
        <noscript><button type="submit" class="fides-cx-btn fides-cx-btn--primary fides-cx-noscript-apply">Apply filters</button></noscript>
      </aside>

      <div class="fides-cx-results">
        <div class="fides-cx-controls">
          <div class="fides-cx-toolbar">
            <div class="fides-cx-search" role="search">
              <label class="fides-ds-visually-hidden" for="fides-cx-search-input">Search use cases</label>
              <span class="fides-cx-search__icon"><?php echo self::ICON_SEARCH; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
              <input id="fides-cx-search-input" class="fides-cx-search__input" type="search" name="q" value="<?php echo esc_attr($state['q']); ?>" placeholder="Search use cases" autocomplete="off">
            </div>
            <?php if ($ask) : ?>
              <span class="fides-cx-or fides-cx-wide-only" aria-hidden="true">or</span>
              <button class="fides-cx-btn fides-cx-btn--primary fides-cx-toolbar__ask" type="button" data-cx-ask-fides="search" data-cx-ask-placeholder="<?php echo esc_attr(Fides_CX_Shell::translated('Ask anything about use cases…')); ?>">Ask FIDES</button>
            <?php endif; ?>
            <label class="fides-cx-sort fides-cx-wide-only" for="fides-cx-sort-select">
              <span>Sort by:</span>
              <select id="fides-cx-sort-select" name="sort" data-cx-sort>
                <?php foreach (Fides_Use_Case_Design::SORTS as $value => $label) : ?>
                  <option value="<?php echo esc_attr($value); ?>"<?php selected($state['sort'], $value); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <div class="fides-cx-views fides-cx-wide-only" role="group" aria-label="View">
              <button type="button" class="fides-cx-view" data-cx-view="grid" aria-pressed="<?php echo $state['view'] === 'grid' ? 'true' : 'false'; ?>"><?php echo self::ICON_GRID; // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="fides-ds-visually-hidden">Card view</span></button>
              <button type="button" class="fides-cx-view" data-cx-view="list" aria-pressed="<?php echo $state['view'] === 'list' ? 'true' : 'false'; ?>"><?php echo self::ICON_LIST; // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="fides-ds-visually-hidden">List view</span></button>
            </div>
          </div>
          <div class="fides-cx-mobilebar fides-cx-narrow-only">
            <button type="button" class="fides-cx-mobilebar__filters" data-cx-open aria-controls="fides-cx-filters" aria-expanded="false" aria-haspopup="dialog">
              <span>Filters</span>
              <span data-cx-swap="mobile-active"><?php if ($active > 0) : ?><span aria-hidden="true">·</span> <span data-no-translation><?php echo esc_html((string) $active); ?></span><span class="fides-ds-visually-hidden"> active</span><?php endif; ?></span>
              <?php echo self::ICON_CHEVRON; // phpcs:ignore WordPress.Security.EscapeOutput ?>
            </button>
            <button type="button" class="fides-cx-mobilebar__sort" data-cx-sort-open aria-controls="fides-cx-sort-sheet" aria-expanded="false" aria-haspopup="dialog">
              <span class="fides-ds-visually-hidden">Sort by: </span><span data-cx-swap="mobile-sort"><?php echo esc_html(Fides_Use_Case_Design::SORTS[ $state['sort'] ]); ?></span><?php echo self::ICON_CHEVRON; // phpcs:ignore WordPress.Security.EscapeOutput ?>
            </button>
          </div>
          <?php $chips = self::chips($base, $state); ?>
          <ul class="fides-cx-chips" aria-label="Active filters" data-cx-swap="chips"<?php echo $chips ? '' : ' hidden'; ?>>
            <?php foreach ($chips as $chip) : ?>
              <li><a class="fides-cx-chip" href="<?php echo esc_url($chip['href']); ?>" data-cx-chip="<?php echo esc_attr($chip['key']); ?>"><span><?php echo $chip['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span aria-hidden="true" class="fides-cx-chip__x">×</span><span class="fides-ds-visually-hidden"> (remove filter)</span></a></li>
            <?php endforeach; ?>
          </ul>
          <h2 class="fides-cx-count" id="fides-cx-count" tabindex="-1" data-cx-count data-cx-swap="count">
            <span data-no-translation><?php echo esc_html((string) $total); ?></span> <span><?php echo $total === 1 ? 'use case' : 'use cases'; ?></span>
          </h2>
        </div>

        <div class="fides-cx-kpiblock fides-cx-wide-only">
          <ul class="fides-cx-kpis">
            <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="useCases"><?php echo esc_html((string) $metrics['useCases']); ?></span><span class="fides-cx-kpis__label">Use cases</span></li>
            <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="countries"><?php echo esc_html((string) $metrics['countries']); ?></span><span class="fides-cx-kpis__label">Countries</span></li>
            <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="production"><?php echo esc_html((string) $metrics['production']); ?></span><span class="fides-cx-kpis__label">Production deployments</span></li>
            <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="recent"><?php echo esc_html((string) $metrics['recent']); ?></span><span class="fides-cx-kpis__label">Updated last 30 days</span></li>
          </ul>
        </div>

        <div class="fides-cx-list" data-cx-swap="list">
        <?php if ($visible) : ?>
          <ul class="fides-cx-cards<?php echo $state['view'] === 'list' ? ' fides-cx-cards--list' : ''; ?>">
            <?php if ($state['view'] === 'list') : ?>
              <li class="fides-cx-cards__head" aria-hidden="true"><span></span><span>Name</span><span>Country</span><span>Sector</span></li>
            <?php endif; ?>
            <?php foreach ($visible as $index => $item) : ?>
              <li><?php echo self::card($item, $detail, $index < 6); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
            <?php endforeach; ?>
          </ul>
          <div class="fides-cx-pager">
            <p class="fides-cx-range"><span>Showing</span> <span data-no-translation><?php echo esc_html(((($page - 1) * Fides_Use_Case_Design::PAGE_SIZE) + 1) . '–' . (($page - 1) * Fides_Use_Case_Design::PAGE_SIZE + count($visible))); ?></span> <span>of</span> <span data-no-translation><?php echo esc_html((string) $total); ?></span></p>
            <?php echo self::pagination($base, $state, $page, $pages); // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </div>
        <?php else : ?>
          <div class="fides-cx-state" role="status">
            <h3 class="fides-cx-state__title">No use cases match your search and filters.</h3>
            <p>Try another search term or remove a filter.</p>
            <?php if ($active > 0 || $state['q'] !== '') : ?>
              <p><a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url(Fides_Use_Case_Design::url_for($base, array('q' => '', 'sort' => $state['sort'], 'view' => $state['view'], 'page' => 1, 'filters' => array()))); ?>" data-cx-reset>Clear search and filters</a></p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        </div>
      </div>
    </form>
    <p class="fides-ds-visually-hidden" data-cx-live aria-live="polite"></p>
    <div class="fides-cx-sheet" id="fides-cx-sort-sheet" role="dialog" aria-modal="true" aria-labelledby="fides-cx-sort-title" hidden data-cx-sort-sheet>
      <div class="fides-cx-sheet__panel">
        <div class="fides-cx-sheet__head">
          <h2 class="fides-cx-sheet__title" id="fides-cx-sort-title">Sort by</h2>
          <button type="button" class="fides-cx-filters__close" data-cx-sort-close aria-label="Close sort options"><?php echo self::ICON_X; // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
        </div>
        <ul class="fides-cx-sheet__options" data-cx-swap="sheet">
          <?php foreach (Fides_Use_Case_Design::SORTS as $value => $label) : ?>
            <?php
            $sorted = $state;
            $sorted['sort'] = $value;
            $sorted['page'] = 1;
            $current = $state['sort'] === $value;
            ?>
            <li><a class="fides-cx-sheet__option<?php echo $current ? ' is-current' : ''; ?>" href="<?php echo esc_url(Fides_Use_Case_Design::url_for($base, $sorted)); ?>" data-cx-sort-option="<?php echo esc_attr($value); ?>"<?php echo $current ? ' aria-current="true"' : ''; ?>><span><?php echo esc_html($label); ?></span><?php echo $current ? self::ICON_CHECK : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php echo self::client_templates($items, $detail); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <script type="application/json" data-cx-index><?php echo wp_json_encode(self::index($items)); // phpcs:ignore WordPress.Security.EscapeOutput ?></script>
    <?php endif; ?>

    <?php echo Fides_Use_Case_Design::learn_block(); // phpcs:ignore WordPress.Security.EscapeOutput ?>

    <?php if (($add !== '' || $update !== '') && ! (class_exists('Fides_Catalog_Closing') && Fides_Catalog_Closing::replaces('contribute', 'use-cases'))) : ?>
      <section class="fides-cx-contribute" aria-labelledby="fides-cx-contribute-title">
        <h2 class="fides-cx-contribute__title" id="fides-cx-contribute-title">Add or update a listing</h2>
        <p>The FIDES Use Case Catalog aims to provide a clear and up-to-date overview of how verifiable credentials and digital wallets are used in the real world. While FIDES Labs BV does not assume responsibility or liability for the completeness, accuracy, or timeliness of the information presented, we have made a best effort to compile a representative overview. The data is aggregated from publicly available sources and from information published by the organisations themselves.</p>
        <p>Add or update a use case: <a href="<?php echo esc_url(home_url('/organizations/')); ?>">List your organization first</a> (if it is not in the Organizations catalog). Then <a href="<?php echo esc_url($add !== '' ? $add : home_url('/ecosystem-explorer/use-cases/submit-use-case/')); ?>">submit a use case</a><?php if ($update !== '') : ?> or <a href="<?php echo esc_url($update); ?>">suggest an update</a> to an existing use case<?php endif; ?>. Both flows require a FIDES Community account. Submissions are reviewed before publication.</p>
        <p>Logged-in users can also use Suggest an update (pencil icon) in a detail view of a use case.</p>
        <?php if ($add !== '' || $update !== '') : ?><p class="fides-cx-contribute__note fides-cx-narrow-only">To add or update a listing, please use a desktop or laptop.</p><?php endif; ?>
        <div class="fides-cx-contribute__actions">
          <?php if ($add !== '') : ?><a class="fides-cx-btn fides-cx-btn--outline fides-cx-wide-only" href="<?php echo esc_url($add); ?>"><span>Add a use case</span> <span aria-hidden="true">→</span></a><?php endif; ?>
          <?php if ($update !== '') : ?><a class="fides-cx-btn fides-cx-btn--outline fides-cx-wide-only" href="<?php echo esc_url($update); ?>"><span>Update a use case</span> <span aria-hidden="true">→</span></a><?php endif; ?>
        </div>
      </section>
    <?php endif; ?>
  </div>
</div>
        <?php
        return (string) ob_get_clean();
    }

    /** Cover image, or initials when the record has no usable image. */
    public static function image_html(array $item, bool $eager = false): string {
        $image = class_exists('Fides_DS_Gallery') ? Fides_DS_Gallery::http_url(Fides_Use_Case_Design::image_url($item)) : '';
        $name = (string) ($item['title'] ?? '');
        $initials = strtoupper(implode('', array_map(static function ($word) {
            return mb_substr($word, 0, 1);
        }, array_slice(preg_split('/[\s\-]+/', trim($name)) ?: array(), 0, 2))));
        $fallback = '<span class="fides-cx-logo-fallback" aria-hidden="true"' . ($image !== '' ? ' hidden' : '') . '>' . esc_html($initials !== '' ? $initials : '?') . '</span>';
        if ($image === '') {
            return $fallback;
        }
        return '<img src="' . esc_url($image) . '" alt="" loading="' . ($eager ? 'eager' : 'lazy') . '" decoding="async" data-cx-logo>' . $fallback;
    }

    /**
     * @param array<string, list<array{value:string, label:string, count:int}>> $universe
     * @param array<string, list<array{value:string, label:string, count:int}>> $facets
     * @param array<string, mixed> $state
     */
    private static function groups_html(array $universe, array $facets, array $state): string {
        $html = '';
        foreach (Fides_Use_Case_Design::FILTERS as $group => $label) {
            $options = $universe[ $group ] ?? array();
            if (! $options) {
                continue;
            }
            $counts = array();
            foreach ($facets[ $group ] ?? array() as $current) {
                $counts[ $current['value'] ] = (int) $current['count'];
            }
            $selected = (array) ($state['filters'][ $group ] ?? array());
            $open = $group === 'theme' || (bool) $selected;
            // The group head wrapper carries the shared panel inset and divider line, as in the other catalogs.
            $html .= '<div class="fides-cx-grouphead"><details class="fides-cx-group"' . ($open ? ' open' : '') . ' data-cx-group="' . esc_attr($group) . '">'
                . '<summary class="fides-cx-group__title"><span>' . esc_html($label) . '</span>'
                . '<span class="fides-cx-group__dot"' . ($selected ? '' : ' hidden') . ' aria-hidden="true"></span>' . self::ICON_CHEVRON . '</summary>'
                . '<fieldset class="fides-cx-group__options"><legend class="fides-ds-visually-hidden">' . esc_html($label) . '</legend>';
            foreach ($options as $option) {
                $count = $counts[ $option['value'] ] ?? 0;
                $checked = in_array($option['value'], $selected, true);
                $html .= '<label class="fides-cx-option"' . ($count === 0 && ! $checked ? ' hidden' : '') . '>'
                    . '<input type="checkbox" name="' . esc_attr($group) . '[]" value="' . esc_attr($option['value']) . '"' . checked($checked, true, false) . ' data-cx-filter="' . esc_attr($group) . '" data-cx-label="' . esc_attr($option['label']) . '">'
                    . '<span class="fides-cx-option__label">' . esc_html($option['label']) . '</span>'
                    . '<span class="fides-cx-option__count" data-cx-option-count><span data-no-translation>' . esc_html((string) $count) . '</span></span>'
                    . '</label>';
            }
            $html .= '</fieldset></details></div>';
        }
        return $html;
    }

    /** @param array<string, mixed> $state @return list<array{html:string, href:string, key:string}> */
    private static function chips(string $base, array $state): array {
        $chips = array();
        $labels = Fides_Use_Case_Design::filter_labels();
        foreach ((array) $state['filters'] as $group => $values) {
            foreach ($values as $value) {
                $next = $state;
                $next['page'] = 1;
                $next['filters'][ $group ] = array_values(array_diff($values, array($value)));
                $chips[] = array(
                    'html' => '<span>' . esc_html(Fides_Use_Case_Design::FILTERS[ $group ] ?? $group) . '</span>: <span>' . esc_html($labels[ $group ][ $value ] ?? $value) . '</span>',
                    'href' => Fides_Use_Case_Design::url_for($base, $next),
                    'key'  => $group . ':' . $value,
                );
            }
        }
        return $chips;
    }

    public static function card(array $item, string $detail, bool $eager): string {
        $id = (string) ($item['id'] ?? '');
        $name = (string) ($item['title'] ?? '');
        $country = Fides_Use_Case_Design::country_label($item);
        $sector = Fides_Use_Case_Design::sector_label($item);
        $summary = self::excerpt($item);
        $production = self::production_value($item);
        $likes = Fides_Use_Case_Design::like_count($id);
        $recognitions = $id !== '' ? Fides_Use_Case_Design::award_recognitions($id) : array();
        $award = $recognitions ? Fides_Use_Case_Design::award_label($recognitions[0]) : '';
        $facts = '<div class="fides-uc-case__facts">'
            . self::fact('Country', $country, self::flag_html($item))
            . self::fact('Production deployment', $production)
            . self::fact('Sector', $sector)
            . '</div>';

        return '<article class="fides-cx-card fides-uc-case" data-usecase-id="' . esc_attr($id) . '">'
            . '<div class="fides-cx-card__logo fides-uc-card__photo fides-uc-case__cover">'
            . self::image_html($item, $eager)
            . '<p class="fides-uc-case__likes fides-cx-card__likes"><span aria-hidden="true">★</span> <span data-no-translation>' . esc_html((string) $likes) . '</span><span class="fides-ds-visually-hidden"> likes</span></p>'
            . '</div>'
            . '<div class="fides-cx-card__body">'
            . '<div class="fides-uc-case__copy">'
            . '<h3 class="fides-cx-card__title"><a class="fides-cx-card__link" href="' . esc_url(Fides_Use_Case_Design::detail_url($id, $detail)) . '">' . esc_html($name) . '</a></h3>'
            . ($award !== '' ? '<p class="fides-uc-case__award">' . esc_html($award) . '</p>' : '')
            . ($summary !== '' ? '<p class="fides-uc-case__summary">' . esc_html($summary) . '</p>' : '')
            . '</div>'
            . $facts
            . '<p class="fides-uc-case__view">View use case <span aria-hidden="true">→</span></p>'
            . '<p class="fides-cx-card__provider">' . esc_html($country) . '</p>'
            . '<p class="fides-cx-card__meta">' . esc_html($sector) . '</p>'
            . '</div>'
            . '</article>';
    }

    /**
     * Card summary: a literal fragment of the source text that ends on a full sentence. Lists are skipped and the
     * words are never rewritten. A record without a full sentence gets no summary line.
     */
    private static function excerpt(array $item): string {
        return Fides_Use_Case_Text::excerpt(wp_strip_all_tags((string) ($item['summary'] ?? '')), 240);
    }

    /** Yes or No only when the record says so. A missing value stays empty. */
    public static function production_value(array $item): string {
        $value = strtolower(trim((string) ($item['productionDeployment'] ?? '')));
        if ($value === 'yes') {
            return 'Yes';
        }
        if ($value === 'no') {
            return 'No';
        }
        return '';
    }

    /** Regional-indicator flag for a two-letter country code. Decorative only. */
    private static function flag_html(array $item): string {
        $code = strtoupper(trim((string) ($item['country'] ?? '')));
        if (! preg_match('/^[A-Z]{2}$/', $code)) {
            return '';
        }
        $flag = '';
        foreach (str_split($code) as $char) {
            $flag .= mb_chr(127397 + ord($char), 'UTF-8');
        }
        return '<span class="fides-uc-case__flag" aria-hidden="true">' . $flag . '</span>';
    }

    private static function fact(string $label, string $value, string $prefix = ''): string {
        $shown = $value !== ''
            ? $prefix . '<span>' . esc_html($value) . '</span>'
            : '<span aria-hidden="true">—</span><span class="fides-ds-visually-hidden">Not specified</span>';
        return '<div class="fides-uc-case__fact"><span class="fides-uc-case__fact-label">' . esc_html($label) . '</span>'
            . '<span class="fides-uc-case__fact-value">' . $shown . '</span></div>';
    }

    /** @param array<string, mixed> $state */
    private static function pagination(string $base, array $state, int $page, int $pages): string {
        if ($pages < 2) {
            return '';
        }
        $link = static function (int $target) use ($base, $state): string {
            $next = $state;
            $next['page'] = $target;
            return Fides_Use_Case_Design::url_for($base, $next);
        };
        $html = '<nav class="fides-cx-pagination" aria-label="Catalog pages"><ul>';
        if ($page > 1) {
            $html .= '<li><a class="fides-cx-pagination__edge" href="' . esc_url($link($page - 1)) . '" rel="prev"><span aria-hidden="true">←</span> <span>Previous</span></a></li>';
        }
        $numbers = array_unique(array_filter(array(1, $page - 1, $page, $page + 1, $pages), static function ($n) use ($pages) {
            return $n >= 1 && $n <= $pages;
        }));
        sort($numbers);
        $last = 0;
        foreach ($numbers as $n) {
            if ($last && $n > $last + 1) {
                $html .= '<li class="fides-cx-pagination__gap" aria-hidden="true">…</li>';
            }
            $html .= $n === $page
                ? '<li><span class="fides-cx-pagination__page is-current" aria-current="page" data-no-translation>' . $n . '</span></li>'
                : '<li><a class="fides-cx-pagination__page" href="' . esc_url($link($n)) . '" data-no-translation>' . $n . '</a></li>';
            $last = $n;
        }
        if ($page < $pages) {
            $html .= '<li><a class="fides-cx-pagination__edge" href="' . esc_url($link($page + 1)) . '" rel="next"><span>Next</span> <span aria-hidden="true">→</span></a></li>';
        }
        return $html . '</ul></nav>';
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return array{pageSize:int, items:list<array<string, mixed>>}
     */
    private static function index(array $items): array {
        $ranks = array();
        foreach (array_keys(Fides_Use_Case_Design::SORTS) as $sort) {
            foreach (Fides_Use_Case_Design::sort_items($items, array('sort' => $sort)) as $position => $item) {
                $ranks[ (string) $item['id'] ][ $sort ] = $position;
            }
        }
        $rows = array();
        foreach ($items as $item) {
            $id = (string) ($item['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $values = Fides_Use_Case_Design::filter_values($item);
            $rows[] = array(
                'theme'        => $values['theme'],
                'sector'       => $values['sector'],
                'country'      => $values['country'],
                'status'       => $values['status'],
                'award'        => $values['award'],
                'mode'         => $values['mode'],
                'format'       => $values['format'],
                'issuance'     => $values['issuance'],
                'presentation' => $values['presentation'],
                'profile'      => $values['profile'],
                'hay'          => Fides_Use_Case_Design::haystack($item),
                '_'            => array(
                    'id'         => $id,
                    'rank'       => $ranks[ $id ] ?? array('recommended' => 0),
                    'production' => in_array('yes', $values['status'], true),
                    'recent'     => Fides_Use_Case_Design::is_recent($item),
                ),
            );
        }
        return array(
            'pageSize' => Fides_Use_Case_Design::PAGE_SIZE,
            'items'    => $rows,
        );
    }

    /** Card markup for every use case, cloned by the browser when a filter changes. */
    private static function client_templates(array $items, string $detail): string {
        $cards = '';
        foreach ($items as $item) {
            if (! is_array($item) || empty($item['id'])) {
                continue;
            }
            $cards .= '<li data-cx-card="' . esc_attr((string) $item['id']) . '">' . self::card($item, $detail, false) . '</li>';
        }
        return '<template data-cx-cards>' . $cards . '</template>'
            . '<template data-cx-parts>'
            . '<span data-cx-part="one">use case</span><span data-cx-part="many">use cases</span>'
            . '<li class="fides-cx-cards__head" aria-hidden="true" data-cx-part="head"><span></span><span>Name</span><span>Country</span><span>Sector</span></li>'
            . '<span data-cx-part="showing">Showing</span><span data-cx-part="of">of</span>'
            . '<span data-cx-part="prev"><span aria-hidden="true">←</span> <span>Previous</span></span>'
            . '<span data-cx-part="next"><span>Next</span> <span aria-hidden="true">→</span></span>'
            . '<span data-cx-part="pages">Catalog pages</span>'
            . '<div data-cx-part="empty"><h3 class="fides-cx-state__title">No use cases match your search and filters.</h3><p>Try another search term or remove a filter.</p></div>'
            . '<a class="fides-cx-btn fides-cx-btn--outline" data-cx-part="reset">Clear search and filters</a>'
            . '<span data-cx-part="remove"> (remove filter)</span>'
            . '</template>';
    }

    private static function base_url(): string {
        $uri  = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '/';
        $path = (string) strtok($uri, '?');
        return $path !== '' ? $path : '/';
    }
}
