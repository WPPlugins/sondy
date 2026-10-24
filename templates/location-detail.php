<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template is always include()'d inside a function scope; these are not real globals.

/** @var array<string, mixed> $location */

$name = (string) ($location['name'] ?? '');
$photo = (string) ($location['photo'] ?? '');
$services = is_array($location['services'] ?? null) ? $location['services'] : [];
$video = ! empty($location['videoVisits']);
$provider_count = (int) ($location['providerCount'] ?? 0);
$schedule_phone_raw = (string) ($location['schedulePhone'] ?? '');
$schedule_phone = Powr_Dir_Phone::display($schedule_phone_raw);
$about = is_array($location['about'] ?? null) ? $location['about'] : [];
$providers = is_array($location['providers'] ?? null) ? $location['providers'] : [];
$photos = is_array($location['photos'] ?? null) ? $location['photos'] : [];
$hours = is_array($location['hours'] ?? null) ? $location['hours'] : [];
$holiday_hours = trim((string) ($location['holidayHours'] ?? ''));
$address = is_array($location['address'] ?? null) ? $location['address'] : [];
$phone_raw = (string) ($location['phone'] ?? '');
$phone = Powr_Dir_Phone::display($phone_raw);
$fax = (string) ($location['fax'] ?? '');
$email = (string) ($location['email'] ?? '');
$map_embed = (string) ($location['mapEmbedUrl'] ?? '');
$directions_url = (string) ($location['directionsUrl'] ?? '#');
$booking_url = (string) ($location['bookingUrl'] ?? '');
$insurance = is_array($location['insurance'] ?? null) ? $location['insurance'] : [];
$payment_methods = is_array($location['paymentMethods'] ?? null) ? $location['paymentMethods'] : [];
$phones = Powr_Dir_Phone::normalize_list($location['phones'] ?? null, $phone_raw);
$address_note = trim((string) ($location['addressNote'] ?? ''));

$schedule_tel = Powr_Dir_Phone::tel($schedule_phone_raw);
$phone_tel = Powr_Dir_Phone::tel($phone_raw);

$photo_is_placeholder = false !== strpos($photo, 'placeholder-location.png');
$photo_class = 'pd-avatar pd-avatar--location' . ($photo_is_placeholder ? ' pd-avatar--icon' : '');

$location_listing_page_id = (int) get_option('powr_location_listing_page_id', 0);
$fallback_url = $location_listing_page_id > 0 ? (string) get_permalink($location_listing_page_id) : (string) home_url('/');
$has_sidebar_location = $map_embed !== ''
    || $address !== []
    || $phones !== []
    || $phone !== ''
    || $fax !== ''
    || $email !== '';

$icon_back = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>';
$icon_video = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="14" height="12" rx="2"/><polygon points="23 7 16 12 23 17 23 7"/></svg>';
$icon_people = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
$icon_phone = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';
$icon_check = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
?>
<div class="powr-dir-root">
  <header class="pd-hero pd-profile-hero">
    <div class="pd-container">
      <button class="pd-back-link" id="pdBackBtn" type="button" data-fallback="<?php echo esc_attr($fallback_url); ?>">
        <?php echo $icon_back; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        Back
      </button>
      <div class="pd-profile-hero__inner">
        <div class="pd-profile-hero__identity">
          <img class="<?php echo esc_attr($photo_class); ?>" src="<?php echo esc_url($photo); ?>" alt="<?php echo esc_attr($name); ?>" fetchpriority="high" decoding="async" />
          <div class="pd-profile-hero__info">
            <h1 class="pd-profile-hero__name"><?php echo esc_html($name); ?></h1>
            <?php if ($services !== []) : ?>
              <p class="pd-profile-hero__specialty"><?php echo esc_html(implode(' · ', $services)); ?></p>
            <?php endif; ?>
            <div class="pd-profile-hero__tags">
              <?php if ($video) : ?>
                <span class="pd-badge pd-badge--pill-outline"><?php echo $icon_video; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> Video visits</span>
              <?php endif; ?>
              <span class="pd-badge pd-badge--pill-outline"><?php echo $icon_people; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html((string) $provider_count); ?> providers</span>
            </div>
          </div>
        </div>
        <div class="pd-profile-hero__actions">
          <?php if ($booking_url !== '') : ?>
            <a href="<?php echo esc_url($booking_url); ?>" class="pd-btn pd-btn--primary" target="_blank" rel="noopener">Schedule Appointment</a>
          <?php endif; ?>
          <?php if ($schedule_phone !== '') : ?>
            <a href="<?php echo esc_url('tel:' . $schedule_tel); ?>" class="pd-btn pd-btn--ink">
              <?php echo $icon_phone; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
              <?php echo esc_html($schedule_phone); ?>
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </header>

  <div class="pd-container">
    <div class="pd-detail-layout">
      <div class="pd-detail-main">
        <?php if ($about !== []) : ?>
        <section class="pd-panel">
          <div class="pd-panel__header">
            <h2 class="pd-panel__title">About This Location</h2>
          </div>
          <div class="pd-about">
            <?php foreach ($about as $paragraph) : ?>
              <p><?php echo esc_html((string) $paragraph); ?></p>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>

        <?php if ($services !== []) : ?>
        <section class="pd-panel">
          <div class="pd-panel__header">
            <h2 class="pd-panel__title">Services &amp; Specialties Offered</h2>
          </div>
          <div class="pd-chip-grid">
            <?php foreach ($services as $service) : ?>
              <span class="pd-chip"><?php echo esc_html((string) $service); ?></span>
            <?php endforeach; ?>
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

        <?php if ($photos !== []) : ?>
          <section class="pd-panel">
            <div class="pd-panel__header">
              <h2 class="pd-panel__title">Photos</h2>
            </div>
            <div class="pd-photo-grid">
              <?php foreach (array_values($photos) as $photo_index => $src) : ?>
                <div class="pd-photo-grid__item">
                  <?php /* translators: 1: location name, 2: photo number */ ?>
                  <img src="<?php echo esc_url((string) $src); ?>" alt="<?php echo esc_attr(sprintf(__('%1$s – photo %2$d', 'sondy'), $name, $photo_index + 1)); ?>" loading="lazy" decoding="async" />
                </div>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <?php if ($providers !== []) : ?>
        <section class="pd-panel">
          <div class="pd-panel__header">
            <h2 class="pd-panel__title">Providers at This Location</h2>
          </div>
          <div class="pd-results pd-results--grid">
            <?php foreach ($providers as $p) : ?>
              <?php
              $p = is_array($p) ? $p : [];
              $p_name = (string) ($p['name'] ?? '');
              $p_photo = (string) ($p['photo'] ?? '');
              $p_specialty_raw = $p['specialty'] ?? '';
              $p_specialty = is_array($p_specialty_raw)
                ? implode(' · ', array_filter(array_map(static function ($item) {
                    return trim((string) $item);
                }, $p_specialty_raw), static function ($item) {
                    return $item !== '';
                }))
                : (string) $p_specialty_raw;
              $p_accepting = ! empty($p['accepting']);
              $p_accepting_condition = trim((string) ($p['acceptingCondition'] ?? ''));
              $p_url = (string) ($p['profileUrl'] ?? '#');
              ?>
              <div class="pd-panel pd-person-card">
                <?php if ($p_url !== '#' && $p_url !== '') : ?>
                  <a href="<?php echo esc_url($p_url); ?>">
                    <?php if ($p_photo !== '') : ?>
                      <img class="pd-avatar pd-avatar--sm pd-avatar--circle pd-person-card__avatar" src="<?php echo esc_url($p_photo); ?>" alt="<?php echo esc_attr($p_name); ?>" />
                    <?php else : ?>
                      <div class="pd-avatar pd-avatar--sm pd-avatar--circle pd-person-card__avatar" aria-hidden="true"></div>
                    <?php endif; ?>
                    <h3 class="pd-person-card__name"><?php echo esc_html($p_name); ?></h3>
                  </a>
                <?php else : ?>
                  <?php if ($p_photo !== '') : ?>
                    <img class="pd-avatar pd-avatar--sm pd-avatar--circle pd-person-card__avatar" src="<?php echo esc_url($p_photo); ?>" alt="<?php echo esc_attr($p_name); ?>" />
                  <?php else : ?>
                    <div class="pd-avatar pd-avatar--sm pd-avatar--circle pd-person-card__avatar" aria-hidden="true"></div>
                  <?php endif; ?>
                  <h3 class="pd-person-card__name"><?php echo esc_html($p_name); ?></h3>
                <?php endif; ?>
                <p class="pd-person-card__specialty"><?php echo esc_html($p_specialty); ?></p>
                <?php if ($p_accepting) : ?>
                  <div class="pd-person-card__badges">
                    <span class="pd-badge pd-badge--success"><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> Accepting New Patients</span>
                    <?php if ($p_accepting_condition !== '') : ?>
                      <span class="pd-badge pd-badge--pill-outline"><?php echo esc_html($p_accepting_condition); ?></span>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>
      </div>

      <div class="pd-detail-sidebar">
        <?php if ($has_sidebar_location) : ?>
        <section class="pd-panel">
          <div class="pd-panel__header">
            <h2 class="pd-panel__title">Location</h2>
          </div>
          <?php if ($map_embed !== '') : ?>
            <div class="pd-map-box">
              <?php /* translators: %s: location name */ ?>
              <iframe src="<?php echo esc_url($map_embed); ?>" title="<?php echo esc_attr(sprintf(__('Map of %s', 'sondy'), $name)); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="width:100%;height:100%;border:0;"></iframe>
            </div>
          <?php endif; ?>
          <p class="pd-location-item__name"><?php echo esc_html($name); ?></p>
          <?php if ($address !== []) : ?>
            <p class="pd-location-item__address">
              <?php echo wp_kses(implode('<br />', array_map('esc_html', $address)), ['br' => []]); ?>
            </p>
            <?php
            $address_note_display = Powr_Dir_Phone::note_display($address_note);
            if ($address_note_display !== '') :
                ?>
              <p class="pd-location-item__address-note"><?php echo esc_html($address_note_display); ?></p>
            <?php endif; ?>
          <?php endif; ?>
          <?php if ($phones !== []) : ?>
            <?php foreach ($phones as $phone_row) : ?>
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
          <?php elseif ($phone !== '') : ?>
            <a class="pd-location-item__phone" href="<?php echo esc_url('tel:' . $phone_tel); ?>"><?php echo esc_html($phone); ?></a>
          <?php endif; ?>
          <?php if ($fax !== '') : ?>
            <p class="pd-location-item__address"><?php echo esc_html(Powr_Dir_Phone::display($fax)); ?> (fax)</p>
          <?php endif; ?>
          <?php if ($email !== '') : ?>
            <a class="pd-location-item__phone" href="<?php echo esc_url('mailto:' . $email); ?>"><?php echo esc_html($email); ?></a>
          <?php endif; ?>
          <a href="<?php echo esc_url($directions_url); ?>" class="pd-btn pd-btn--primary pd-btn--block" style="margin-top:20px;" target="_blank" rel="noopener">Get Directions</a>
        </section>
        <?php endif; ?>

        <?php if ($insurance !== []) : ?>
          <section class="pd-panel">
            <div class="pd-panel__header">
              <h2 class="pd-panel__title">Insurance Accepted</h2>
            </div>
            <div class="pd-chip-grid pd-chip-grid--fixed">
              <?php foreach ($insurance as $plan) : ?>
                <span class="pd-chip"><?php echo esc_html((string) $plan); ?></span>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <?php if ($payment_methods !== []) : ?>
          <section class="pd-panel">
            <div class="pd-panel__header">
              <h2 class="pd-panel__title">Payment Methods</h2>
            </div>
            <ul class="pd-payment-methods">
              <?php foreach ($payment_methods as $method) : ?>
                <?php
                $method_label = (string) ($method['label'] ?? '');
                $method_answer = (string) ($method['answer'] ?? '');
                $credit_cards = is_array($method['creditCards'] ?? null) ? $method['creditCards'] : [];
                if ($method_label === '' || $method_answer === '') {
                    continue;
                }
                ?>
                <li class="pd-payment-methods__row">
                  <span class="pd-payment-methods__label"><?php echo esc_html($method_label); ?></span>
                  <span class="pd-payment-methods__answer"><?php echo esc_html($method_answer); ?></span>
                </li>
                <?php if ($credit_cards !== []) : ?>
                  <li class="pd-payment-methods__cards">
                    Credit cards: <?php echo esc_html(implode(', ', array_map('strval', $credit_cards))); ?>
                  </li>
                <?php endif; ?>
              <?php endforeach; ?>
            </ul>
          </section>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
