<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template is always include()'d inside a function scope; these are not real globals.

/** @var array<string, mixed> $provider */

$name = (string) ($provider['name'] ?? '');
$credentials = (string) ($provider['credentials'] ?? '');
$photo = Powr_Dir_Directory_Html::display_provider_photo(
    (string) ($provider['photo'] ?? ''),
    (string) ($provider['gender'] ?? '')
);
$specialties = array_values(array_filter(array_map(static function ($item): string {
    return trim((string) $item);
}, is_array($provider['specialties'] ?? null) ? $provider['specialties'] : []), static function (string $item): bool {
    return $item !== '';
}));
$primary_specialty = trim((string) ($provider['primarySpecialty'] ?? ''));
$secondary_specialty = trim((string) ($provider['secondarySpecialty'] ?? ''));
$subtitle_specialties = array_values(array_filter(
    [$primary_specialty, $secondary_specialty],
    static fn (string $label): bool => $label !== '',
));
$languages = is_array($provider['languages'] ?? null) ? $provider['languages'] : [];
$phone_raw = (string) ($provider['schedulePhone'] ?? '');
$booking_url = (string) ($provider['bookingUrl'] ?? '');
$video_url = (string) ($provider['videoUrl'] ?? '');
$video_embed = Powr_Dir_Video::embed_url($video_url);
$video_is_file = Powr_Dir_Video::is_direct_file($video_url);
$video_can_embed = $video_embed !== '';
$phone = Powr_Dir_Phone::display($phone_raw);
$tel = Powr_Dir_Phone::tel($phone_raw);
$accepting = ! empty($provider['accepting']);
$accepting_condition = trim((string) ($provider['acceptingCondition'] ?? ''));
$video = ! empty($provider['videoVisits']);
$about = is_string($provider['about'] ?? null) ? (string) $provider['about'] : (is_array($provider['about'] ?? null) ? implode('', array_map('strval', $provider['about'])) : '');
$conditions_treated = is_string($provider['conditionsTreated'] ?? null) ? (string) $provider['conditionsTreated'] : '';
$services_offered = is_string($provider['servicesOffered'] ?? null) ? (string) $provider['servicesOffered'] : '';
$procedures = is_string($provider['procedures'] ?? null) ? (string) $provider['procedures'] : '';
$education = is_array($provider['education'] ?? null) ? $provider['education'] : [];
$training = is_array($provider['training'] ?? null) ? $provider['training'] : [];
$certifications = is_array($provider['certifications'] ?? null) ? $provider['certifications'] : [];
$associations = is_array($provider['associations'] ?? null) ? $provider['associations'] : [];
$awards = is_array($provider['awards'] ?? null) ? $provider['awards'] : [];
$custom_tabs = is_array($provider['customTabs'] ?? null) ? $provider['customTabs'] : [];
$locations = is_array($provider['locations'] ?? null) ? $provider['locations'] : [];
$social_links_html = Powr_Dir_Directory_Html::social_links($provider);
$interests = (string) ($provider['interests'] ?? '');
$hours = is_array($provider['hours'] ?? null) ? $provider['hours'] : [];
$holiday_hours = trim((string) ($provider['holidayHours'] ?? ''));
$has_education_section = $education !== [] || $training !== [] || $certifications !== [] || $associations !== [] || $awards !== [];
$has_specialties_section = $conditions_treated !== '' || $services_offered !== '' || $procedures !== '';
$detail_page_id = (int) get_option('powr_detail_page_id', 0);
$fallback_url = $detail_page_id > 0 ? (string) get_permalink($detail_page_id) : (string) home_url('/');
$directory_label = $detail_page_id > 0 ? wp_strip_all_tags((string) get_the_title($detail_page_id)) : '';
/**
 * Show the visible Home › Providers › {Name} breadcrumb on provider profiles.
 * Return false when the theme already prints the All in One SEO breadcrumb.
 */
$show_breadcrumb = (bool) apply_filters('powr_dir_show_breadcrumb', true, $provider);

$icon_check = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
$icon_video = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="14" height="12" rx="2"/><polygon points="23 7 16 12 23 17 23 7"/></svg>';
$icon_phone = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';
$icon_back = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>';
$icon_print = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>';
$icon_close = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
?>
<div class="powr-dir-root">
  <header class="pd-hero pd-profile-hero">
    <div class="pd-container">
      <?php if ($show_breadcrumb && $name !== '') : ?>
        <nav class="pd-breadcrumb" aria-label="<?php esc_attr_e('Breadcrumb', 'sondy'); ?>">
          <ol>
            <li><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'sondy'); ?></a></li>
            <?php if ($directory_label !== '') : ?>
              <li><a href="<?php echo esc_url($fallback_url); ?>"><?php echo esc_html($directory_label); ?></a></li>
            <?php endif; ?>
            <li><span aria-current="page"><?php echo esc_html($credentials !== '' ? $name . ', ' . $credentials : $name); ?></span></li>
          </ol>
        </nav>
      <?php endif; ?>
      <button class="pd-back-link" id="pdBackBtn" type="button" data-fallback="<?php echo esc_attr($fallback_url); ?>">
        <?php echo $icon_back; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        Back
      </button>
      <div class="pd-profile-hero__inner">
        <div class="pd-profile-hero__identity">
          <img class="pd-avatar pd-avatar--lg" src="<?php echo esc_url($photo); ?>" alt="<?php echo esc_attr($credentials !== '' ? $name . ', ' . $credentials : $name); ?>" fetchpriority="high" decoding="async" width="160" height="200" />
          <div class="pd-profile-hero__info">
            <?php if ($accepting) : ?>
              <span class="pd-badge pd-badge--success"><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> Accepting New Patients</span>
              <?php if ($accepting_condition !== '') : ?>
                <span class="pd-badge pd-badge--pill-outline"><?php echo esc_html($accepting_condition); ?></span>
              <?php endif; ?>
            <?php endif; ?>
            <h1 class="pd-profile-hero__name">
              <span><?php echo esc_html($name); ?></span>
              <?php if ($credentials !== '') : ?>
                <span class="pd-profile-hero__credentials"><?php echo esc_html($credentials); ?></span>
              <?php endif; ?>
            </h1>
            <?php if ($subtitle_specialties !== []) : ?>
              <p class="pd-profile-hero__specialty"><?php echo esc_html(implode(', ', $subtitle_specialties)); ?></p>
            <?php endif; ?>
            <div class="pd-profile-hero__tags">
              <?php if ($video) : ?>
                <span class="pd-badge pd-badge--pill-outline"><?php echo $icon_video; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> Telehealth</span>
              <?php endif; ?>
              <?php if ($languages !== []) : ?>
                <span class="pd-badge pd-badge--pill-outline"> <?php echo esc_html(implode(', ', $languages)); ?></span>
              <?php endif; ?>
              <?php foreach ($custom_tabs as $tab) : ?>
                <?php
                $tab = is_array($tab) ? $tab : [];
                $tag_title = trim((string) ($tab['title'] ?? ''));
                ?>
                <?php if ($tag_title !== '') : ?>
                  <span class="pd-badge pd-badge--pill-outline"><?php echo esc_html($tag_title); ?></span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <div class="pd-profile-hero__actions">
          <?php if ($booking_url !== '') : ?>
            <a href="<?php echo esc_url($booking_url); ?>" class="pd-btn pd-btn--primary" target="_blank" rel="noopener">Schedule Appointment</a>
          <?php endif; ?>
          <?php if ($video_url !== '') : ?>
            <?php if ($video_can_embed) : ?>
              <button class="pd-btn pd-btn--outline" id="pdVideoBtn" type="button"
                      data-embed="<?php echo esc_url($video_embed); ?>"
                      data-file="<?php echo $video_is_file ? '1' : '0'; ?>">
                <?php echo $icon_video; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                Video Introduction
              </button>
            <?php else : ?>
              <a href="<?php echo esc_url($video_url); ?>" class="pd-btn pd-btn--outline" target="_blank" rel="noopener">
                <?php echo $icon_video; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                Video Introduction
              </a>
            <?php endif; ?>
          <?php endif; ?>
          <?php if ($phone !== '') : ?>
            <a href="<?php echo esc_url('tel:' . $tel); ?>" class="pd-btn pd-btn--ink">
              <?php echo $icon_phone; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
              <?php echo esc_html($phone); ?>
            </a>
          <?php endif; ?>
          <button class="pd-btn pd-btn--outline" id="pdProfilePrintBtn" type="button">
            <?php echo $icon_print; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            Print
          </button>
        </div>
      </div>
    </div>
  </header>

  <div class="pd-container">
    <div class="pd-detail-layout">
      <div class="pd-detail-main">
        <section class="pd-panel">
          <div class="pd-panel__header">
            <h2 class="pd-panel__title">About <?php echo esc_html($name); ?></h2>
          </div>
          <div class="pd-about">
            <?php if ($about === '') : ?>
              <p>No bio available.</p>
            <?php else : ?>
              <?php echo wp_kses_post($about); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php endif; ?>
          </div>
        </section>

        <?php if ($specialties !== []) : ?>
          <section class="pd-panel">
            <div class="pd-panel__header">
              <h2 class="pd-panel__title">Specialties</h2>
            </div>
            <div class="pd-chip-grid">
              <?php foreach ($specialties as $specialty) : ?>
                <?php echo wp_kses_post(Powr_Dir_Directory_Html::chip_for_label((string) $specialty)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <?php if ($has_specialties_section) : ?>
          <section class="pd-panel">
            <div class="pd-panel__header">
              <h2 class="pd-panel__title">Services</h2>
            </div>
            <?php if ($conditions_treated !== '') : ?>
              <?php $conditions_treated_chips = Powr_Dir_Directory_Html::chip_list_items($conditions_treated); ?>
              <h3 class="pd-panel__group-title">Conditions Treated</h3>
              <?php if ($conditions_treated_chips !== '') : ?>
                <?php echo wp_kses_post($conditions_treated_chips); ?>
              <?php else : ?>
                <div class="pd-about pd-conditions-treated">
                  <?php echo wp_kses_post(Powr_Dir_Directory_Html::link_list_items($conditions_treated)); ?>
                </div>
              <?php endif; ?>
            <?php endif; ?>
            <?php if ($services_offered !== '') : ?>
              <?php $services_offered_chips = Powr_Dir_Directory_Html::chip_list_items($services_offered); ?>
              <h3 class="pd-panel__group-title">Services Offered</h3>
              <?php if ($services_offered_chips !== '') : ?>
                <?php echo wp_kses_post($services_offered_chips); ?>
              <?php else : ?>
                <div class="pd-about pd-conditions-treated">
                  <?php echo wp_kses_post(Powr_Dir_Directory_Html::link_list_items($services_offered)); ?>
                </div>
              <?php endif; ?>
            <?php endif; ?>
            <?php if ($procedures !== '') : ?>
              <?php $procedures_chips = Powr_Dir_Directory_Html::chip_list_items($procedures); ?>
              <h3 class="pd-panel__group-title">Procedures Performed</h3>
              <?php if ($procedures_chips !== '') : ?>
                <?php echo wp_kses_post($procedures_chips); ?>
              <?php else : ?>
                <div class="pd-about pd-conditions-treated">
                  <?php echo wp_kses_post(Powr_Dir_Directory_Html::link_list_items($procedures)); ?>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </section>
        <?php endif; ?>

        <?php if ($has_education_section) : ?>
          <section class="pd-panel">
            <div class="pd-panel__header">
              <h2 class="pd-panel__title">Education &amp; Training</h2>
            </div>
            <div class="pd-timeline">
              <?php if ($education !== []) : ?>
                <?php foreach ($education as $item) : ?>
                  <?php $item = is_array($item) ? $item : []; ?>
                  <div class="pd-timeline__item">
                    <div>
                      <p class="pd-timeline__title"><?php echo esc_html((string) ($item['label'] ?? 'Education')); ?></p>
                      <p class="pd-timeline__subtitle"><?php echo esc_html((string) ($item['school'] ?? '')); ?></p>
                      <?php if (! empty($item['meta'])) : ?>
                        <p class="pd-timeline__meta"><?php echo esc_html((string) $item['meta']); ?></p>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>

              <?php if ($training !== []) : ?>
                <h3 class="pd-timeline__group-title">Training</h3>
                <?php foreach ($training as $item) : ?>
                  <?php $item = is_array($item) ? $item : []; ?>
                  <div class="pd-timeline__item">
                    <div>
                      <p class="pd-timeline__title"><?php echo esc_html((string) ($item['label'] ?? 'Training')); ?></p>
                      <p class="pd-timeline__subtitle"><?php echo esc_html((string) ($item['school'] ?? '')); ?></p>
                      <?php if (! empty($item['meta'])) : ?>
                        <p class="pd-timeline__meta"><?php echo esc_html((string) $item['meta']); ?></p>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>

              <?php if ($certifications !== []) : ?>
                <h3 class="pd-timeline__group-title">Certifications</h3>
                <?php foreach ($certifications as $item) : ?>
                  <?php $item = is_array($item) ? $item : []; ?>
                  <div class="pd-timeline__item">
                    <div>
                      <p class="pd-timeline__title"><?php echo esc_html((string) ($item['label'] ?? 'Certification')); ?></p>
                      <p class="pd-timeline__subtitle"><?php echo esc_html((string) ($item['school'] ?? '')); ?></p>
                      <?php if (! empty($item['meta'])) : ?>
                        <p class="pd-timeline__meta"><?php echo esc_html((string) $item['meta']); ?></p>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>

              <?php if ($associations !== []) : ?>
                <h3 class="pd-timeline__group-title">Professional Associations</h3>
                <?php foreach ($associations as $item) : ?>
                  <?php $item = is_array($item) ? $item : []; ?>
                  <div class="pd-timeline__item">
                    <div>
                      <p class="pd-timeline__title"><?php echo esc_html((string) ($item['label'] ?? 'Association')); ?></p>
                      <p class="pd-timeline__subtitle"><?php echo esc_html((string) ($item['school'] ?? '')); ?></p>
                      <?php if (! empty($item['meta'])) : ?>
                        <p class="pd-timeline__meta"><?php echo esc_html((string) $item['meta']); ?></p>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>

              <?php if ($awards !== []) : ?>
                <h3 class="pd-timeline__group-title">Awards &amp; Recognition</h3>
                <?php foreach ($awards as $item) : ?>
                  <?php $item = is_array($item) ? $item : []; ?>
                  <div class="pd-timeline__item">
                    <div>
                      <p class="pd-timeline__title"><?php echo esc_html((string) ($item['label'] ?? 'Award')); ?></p>
                      <p class="pd-timeline__subtitle"><?php echo esc_html((string) ($item['school'] ?? '')); ?></p>
                      <?php if (! empty($item['meta'])) : ?>
                        <p class="pd-timeline__meta"><?php echo esc_html((string) $item['meta']); ?></p>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </section>
        <?php endif; ?>

        <?php if ($interests !== '') : ?>
          <section class="pd-panel">
            <div class="pd-panel__header">
              <h2 class="pd-panel__title">Personal Interest</h2>
            </div>
            <div class="pd-about">
              <?php echo wp_kses_post($interests); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
          </section>
        <?php endif; ?>

        <?php if ($hours !== [] || $holiday_hours !== '') : ?>
          <section class="pd-panel">
            <div class="pd-panel__header">
              <h2 class="pd-panel__title">Hours &amp; Scheduling</h2>
            </div>
            <?php if ($hours !== []) : ?>
              <div class="pd-hours-table">
                <?php foreach ($hours as $h) : ?>
                  <?php
                  $h = is_array($h) ? $h : [];
                  $day = (string) ($h['day'] ?? '');
                  $times = $h['times'] ?? null;
                  ?>
                  <div class="pd-hours-row">
                    <span class="pd-hours-row__day"><?php echo esc_html($day); ?></span>
                    <?php if (is_array($times) && $times !== []) : ?>
                      <div class="pd-hours-row__times">
                        <?php foreach ($times as $t) : ?>
                          <span><?php echo esc_html((string) $t); ?></span>
                        <?php endforeach; ?>
                      </div>
                    <?php else : ?>
                      <div class="pd-hours-row__times pd-hours-row__times--closed"><span>Closed</span></div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <?php if ($holiday_hours !== '') : ?>
              <div class="pd-holiday-hours">
                <h3 class="pd-holiday-hours__title">Holiday Hours</h3>
                <p class="pd-holiday-hours__body"><?php echo nl2br(esc_html($holiday_hours)); ?></p>
              </div>
            <?php endif; ?>
          </section>
        <?php endif; ?>
      </div>

      <div class="pd-detail-sidebar">
        <?php if ($locations !== []) : ?>
          <section class="pd-panel">
            <div class="pd-panel__header">
              <h2 class="pd-panel__title">Locations</h2>
            </div>
            <div class="pd-location-list">
              <?php foreach ($locations as $loc) : ?>
                <?php
                $loc = is_array($loc) ? $loc : [];
                $addr = is_array($loc['address'] ?? null) ? $loc['address'] : [];
                $loc_phones = Powr_Dir_Phone::normalize_list($loc['phones'] ?? null, (string) ($loc['phone'] ?? ''));
                $loc_address_note = Powr_Dir_Phone::note_display((string) ($loc['addressNote'] ?? ''));
                $loc_url = (string) ($loc['detailUrl'] ?? '');
                ?>
                <div class="pd-location-item">
                  <?php if ($loc_url !== '') : ?>
                    <a class="pd-location-item__name" href="<?php echo esc_url($loc_url); ?>"><?php echo esc_html((string) ($loc['name'] ?? '')); ?></a>
                  <?php else : ?>
                    <p class="pd-location-item__name"><?php echo esc_html((string) ($loc['name'] ?? '')); ?></p>
                  <?php endif; ?>
                  <p class="pd-location-item__address">
                    <?php echo wp_kses(implode('<br />', array_map('esc_html', $addr)), ['br' => []]); ?>
                  </p>
                  <?php if ($loc_address_note !== '') : ?>
                    <p class="pd-location-item__address-note"><?php echo esc_html($loc_address_note); ?></p>
                  <?php endif; ?>
                  <?php foreach ($loc_phones as $phone_row) : ?>
                    <?php
                    $row_raw = (string) ($phone_row['number'] ?? '');
                    $row_display = Powr_Dir_Phone::display($row_raw);
                    $row_tel = Powr_Dir_Phone::tel($row_raw);
                    $row_note = Powr_Dir_Phone::note_display((string) ($phone_row['note'] ?? ''));
                    if ($row_display === '') {
                        continue;
                    }
                    ?>
                    <div class="pd-location-item__phone-block">
                      <a class="pd-location-item__phone" href="<?php echo esc_url('tel:' . $row_tel); ?>"><?php echo esc_html($row_display); ?></a>
                      <?php if ($row_note !== '') : ?>
                        <p class="pd-location-item__phone-note"><?php echo esc_html($row_note); ?></p>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <?php if ($social_links_html !== '') : ?>
          <section class="pd-panel">
            <div class="pd-panel__header">
              <h2 class="pd-panel__title">Social Channels</h2>
            </div>
            <?php echo $social_links_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          </section>
        <?php endif; ?>
      </div>
    </div>
    <?php echo Powr_Dir_Directory_Html::debug_social_links($provider); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
  </div>

  <?php if ($video_can_embed) : ?>
    <div class="pd-video-modal" id="pdVideoModal" hidden>
      <div class="pd-video-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="pdVideoModalTitle">
        <div class="pd-video-modal__header">
          <h2 class="pd-video-modal__title" id="pdVideoModalTitle">Video Introduction</h2>
          <button class="pd-video-modal__close" id="pdVideoClose" type="button" aria-label="Close video">
            <?php echo $icon_close; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          </button>
        </div>
        <div class="pd-video-modal__frame" id="pdVideoFrame"></div>
      </div>
    </div>
  <?php endif; ?>
</div>
