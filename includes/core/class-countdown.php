<?php
if (!defined('ABSPATH')) exit;

final class HAG_Countdown {

  public function init(): void {
    add_filter('woocommerce_is_purchasable', [$this, 'block_purchase'], 10, 2);
    add_filter('woocommerce_add_to_cart_validation', [$this, 'block_add_to_cart'], 10, 3);
  }

  /* =========================
   * HELPERS
   * ========================= */

  private static function parse_local_datetime(?string $raw): int {
    $raw = (string) $raw;
    if ($raw === '') return 0;

    // datetime-local is usually: YYYY-MM-DDTHH:MM
    $tz = function_exists('wp_timezone') ? wp_timezone() : new DateTimeZone('UTC');
    $dt = date_create_from_format('Y-m-d\TH:i', $raw, $tz);
    if ($dt instanceof DateTime) return $dt->getTimestamp();

    // fallback
    $ts = strtotime($raw);
    return $ts ? (int) $ts : 0;
  }

  public static function get_end_ts(int $product_id): int {
    return self::parse_local_datetime(get_post_meta($product_id, '_hag_end_datetime', true));
  }

  public static function get_live_draw_ts(int $product_id): int {
    return self::parse_local_datetime(get_post_meta($product_id, '_hag_live_draw_datetime', true));
  }

  public static function format_dt(int $ts): string {
    if ($ts <= 0) return '';
    // Format: DD/MM/YYYY 5:00 PM
    return date_i18n('d/m/Y g:i A', $ts);
  }

  /* =========================
   * STATUS LOGIC
   * ========================= */
  public static function get_status(int $product_id): string {

    $now   = current_time('timestamp');
    $start = self::parse_local_datetime(get_post_meta($product_id, '_hag_start_datetime', true));
    $end   = self::get_end_ts($product_id);

    if ($start && $now < $start) return 'not_started';
    if ($end && $now > $end)     return 'ended';

    return 'live';
  }

  /* =========================
   * TIME REMAINING (legacy)
   * ========================= */
  public static function get_remaining(int $product_id): ?array {

    $now    = current_time('timestamp');
    $start  = self::parse_local_datetime(get_post_meta($product_id, '_hag_start_datetime', true));
    $end    = self::get_end_ts($product_id);
    $status = self::get_status($product_id);

    if ($status === 'not_started' && $start) {
      $diff = $start - $now;
    } elseif ($status === 'live' && $end) {
      $diff = $end - $now;
    } else {
      return null;
    }

    if ($diff <= 0) return null;

    return [
      'days'    => floor($diff / DAY_IN_SECONDS),
      'hours'   => floor(($diff % DAY_IN_SECONDS) / HOUR_IN_SECONDS),
      'minutes' => floor(($diff % HOUR_IN_SECONDS) / MINUTE_IN_SECONDS),
    ];
  }

  /* =========================
   * BLOCARE CUMPĂRARE
   * ========================= */
  public function block_purchase($purchasable, $product) {

    if (!$product instanceof WC_Product) return $purchasable;

    return self::get_status($product->get_id()) === 'live';
  }

  public function block_add_to_cart($passed, $product_id, $qty) {

    if (self::get_status($product_id) !== 'live') {
      wc_add_notice(__('This giveaway is not live.', 'hypeauto'), 'error');
      return false;
    }

    return $passed;
  }

  /* =========================
   * NEXT DRAW (HOMEPAGE)
   * ========================= */
  public static function get_next_draw(): ?array {

    $q = new WP_Query([
      'post_type'      => 'product',
      'posts_per_page' => 1,
      'meta_key'       => '_hag_end_datetime',
      'orderby'        => 'meta_value',
      'order'          => 'ASC',
      'meta_query'     => [
        [
          'key'     => '_hag_end_datetime',
          'value'   => current_time('Y-m-d H:i'),
          'compare' => '>',
          'type'    => 'DATETIME',
        ],
      ],
    ]);

    if (!$q->have_posts()) return null;

    $q->the_post();

    return [
      'id'    => get_the_ID(),
      'title' => get_the_title(),
      'url'   => get_permalink(),
      'end'   => get_post_meta(get_the_ID(), '_hag_end_datetime', true),
    ];
  }
}