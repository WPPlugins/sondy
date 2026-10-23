<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template is always include()'d inside a function scope; these are not real globals.

/** Directory markup; directory.js re-renders the server-rendered cards from powrDirData. */

$print_title = trim((string) get_bloginfo('name'));
if ($print_title === '') {
    $print_title = 'Find a Provider';
}

$simplified = ! empty($simplified);
$server = Powr_Dir_Directory_Html::providers(
    is_array($normalized ?? null) ? $normalized : [],
    $simplified,
    (array) (self::$directory_js_data['placeholders'] ?? [])
);
?>
<div class="powr-dir-root<?php echo $simplified ? ' is-simplified' : ''; ?>" data-print-title="<?php echo esc_attr($print_title); ?>">
  <header class="pd-hero">
    <div class="pd-container">
      <h1 class="pd-hero__title">Find a Provider</h1>
      <?php if (! $simplified) : ?>
      <div class="pd-search">
        <svg class="pd-search__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input id="pdSearchInput" class="pd-search__input" type="text" placeholder="Search by specialty, condition, or provider name" aria-label="Search by specialty, condition, or provider name" />
        <button class="pd-search__clear" id="pdSearchClear" type="button" aria-label="Clear search">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <button class="pd-search__submit" id="pdSearchSubmit" type="button" aria-label="Search">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </button>
      </div>
      <?php endif; ?>
    </div>
  </header>

  <?php if (! $simplified) : ?>
  <section class="pd-toolbar">
    <div class="pd-container">
      <div class="pd-filters" id="pdFilters">
        <span class="pd-filters__label">All filters</span>

        <div class="pd-select" data-filter="location">
          <button class="pd-select__control" type="button">
            <span class="pd-select__value">Locations</span>
            <svg class="pd-select__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
          </button>
          <div class="pd-select__menu"></div>
        </div>

        <div class="pd-select" data-filter="specialty">
          <button class="pd-select__control" type="button">
            <span class="pd-select__value">Choose Specialty</span>
            <svg class="pd-select__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
          </button>
          <div class="pd-select__menu"></div>
        </div>

        <div class="pd-select" data-filter="gender">
          <button class="pd-select__control" type="button">
            <span class="pd-select__value">Provider Gender</span>
            <svg class="pd-select__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
          </button>
          <div class="pd-select__menu"></div>
        </div>

        <div class="pd-select" data-filter="accepting">
          <button class="pd-select__control" type="button">
            <span class="pd-select__value">Accepting New Patients</span>
            <svg class="pd-select__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
          </button>
          <div class="pd-select__menu"></div>
        </div>

        <button class="pd-filters__clear" id="pdClearFiltersBtn" type="button" disabled>Clear all Filters</button>
      </div>

      <div class="pd-toolbar__meta">
        <p class="pd-results-count"><strong id="pdResultsCount"><?php echo (int) $server['count']; ?></strong> providers found</p>

        <div class="pd-toolbar__actions">
          <label class="pd-sort">
            Sort
            <select class="pd-sort__select" id="pdSortSelect">
              <option value="last-asc">Last Name (A–Z)</option>
              <option value="last-desc">Last Name (Z–A)</option>
              <option value="first-asc">First Name (A–Z)</option>
              <option value="first-desc">First Name (Z–A)</option>
              <option value="specialty">Specialty</option>
            </select>
          </label>

          <div class="pd-view-toggle" role="group" aria-label="Toggle layout">
            <button class="pd-view-toggle__btn is-active" data-view="grid" type="button">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
              Grid
            </button>
            <button class="pd-view-toggle__btn" data-view="list" type="button">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
              List
            </button>
          </div>

          <button class="pd-btn pd-btn--primary pd-btn-print" id="pdPrintBtn" type="button">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            <span>Print</span>
          </button>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <div class="pd-container">
    <div class="pd-results pd-results--grid" id="pdResults"><?php echo $server['cards']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Powr_Dir_Directory_Html. ?></div>
    <?php if (! $simplified) : ?>
    <nav class="pd-pagination" id="pdPagination" aria-label="Results pagination"<?php echo $server['pagination'] === '' ? ' hidden' : ''; ?>><?php echo $server['pagination']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Powr_Dir_Directory_Html. ?></nav>
    <?php endif; ?>
  </div>
</div>
