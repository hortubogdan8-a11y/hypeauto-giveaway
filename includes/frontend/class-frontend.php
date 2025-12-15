<?php
if (!defined('ABSPATH')) exit;

final class HAG_Frontend {

  public function init(): void {

    /**
     * MOVE DEFAULT ADD TO CART (Astra)
     */
    remove_action(
      'woocommerce_single_product_summary',
      'woocommerce_template_single_add_to_cart',
      30
    );

    add_action(
      'woocommerce_single_product_summary',
      'woocommerce_template_single_add_to_cart',
      40
    );

    /**
     * CUSTOM BLOCKS ORDER
     */

    // Countdown / Competition end / Live draw (final block)
    add_action(
      'woocommerce_single_product_summary',
      [$this, 'render_single_countdown'],
      12
    );

    // Info strip + Free Postal (NEW) - before progress
    add_action(
      'woocommerce_single_product_summary',
      [$this, 'render_info_strip'],
      13
    );

    add_action(
      'woocommerce_single_product_summary',
      [$this, 'render_postal_proxy'],
      13
    );

    // Progress bar
    add_action(
      'woocommerce_single_product_summary',
      [$this, 'render_progress'],
      14
    );

    // Quiz (unchanged)
    add_action(
      'woocommerce_before_add_to_cart_button',
      [$this, 'render_quiz_proxy'],
      5
    );

    // Slider UI (NEW) - should appear after quiz, before the default button
    add_action(
      'woocommerce_before_add_to_cart_button',
      [$this, 'render_ticket_slider_ui'],
      50
    );

    /**
     * OTHER
     */
    add_shortcode('hag_next_draw', [$this, 'render_next_draw']);

    add_action(
      'wp_enqueue_scripts',
      [$this, 'enqueue_assets']
    );
  }

  /* =====================
   * ASSETS
   * ===================== */
  public function enqueue_assets(): void {

    if (!is_product()) return;

    // Product UI
    wp_enqueue_style(
      'hag-product-ui',
      HAG_URL . 'assets/css/hag-product-ui.css',
      [],
      HAG_VERSION
    );

    wp_enqueue_script(
      'hag-product-ui',
      HAG_URL . 'assets/js/hag-product-ui.js',
      [],
      HAG_VERSION,
      true
    );

    // Quiz CSS
    wp_enqueue_style(
      'hag-quiz',
      HAG_URL . 'assets/css/quiz.css',
      [],
      HAG_VERSION
    );

    // Quiz JS
    wp_enqueue_script(
      'hag-quiz',
      HAG_URL . 'assets/js/quiz.js',
      [],
      HAG_VERSION,
      true
    );

    // Instant win
    wp_enqueue_style(
      'hag-instantwin',
      HAG_URL . 'assets/css/instantwin.css',
      [],
      HAG_VERSION
    );

    wp_enqueue_script(
      'hag-instantwin',
      HAG_URL . 'assets/js/instantwin.js',
      [],
      HAG_VERSION,
      true
    );
  }

  /* =====================
   * INFO STRIP (NEW)
   * ===================== */
  public function render_info_strip(): void {
    // Tiny trust row under Live Draw area (you can change text later)
    echo '<div class="hag-info-strip">';
      echo '<span>📡 Live streamed on TikTok</span>';
      echo '<span>🏆 Guaranteed winner</span>';
      echo '<span>🎟️ Instant Win prizes available</span>';
      echo '<span>🔒 Provably fair draw</span>';
    echo '</div>';
  }

  /* =====================
   * FREE POSTAL (NEW proxy)
   * ===================== */
  public function render_postal_proxy(): void {
    // Keep your existing popup/link implementation if present
    if (class_exists('HAG_Postal_Popup')) {
      (new HAG_Postal_Popup())->render_link();
    }
  }

  /* =====================
   * PROGRESS BAR
   * ===================== */
  public function render_progress(): void {

    if (!is_product()) return;
    global $product;

    if (!$product || !$product->managing_stock()) return;

    $product_id = $product->get_id();

    $total = (int) get_post_meta($product_id, '_hag_initial_total_tickets', true);
    if ($total <= 0) {
      $total = (int) $product->get_stock_quantity();
    }

    $remaining = (int) $product->get_stock_quantity();
    $sold      = max(0, $total - $remaining);
    $percent   = $total > 0 ? round(($sold / $total) * 100) : 0;

    echo '<div class="hag-progress hag-card">';
      echo '<div class="hag-progress-top">';
        echo '<strong>' . esc_html($sold) . '</strong> / ' . esc_html($total) . ' tickets sold';
      echo '</div>';
      echo '<div class="hag-bar"><span style="width:' . esc_attr($percent) . '%"></span></div>';
    echo '</div>';
  }

  /* =====================
   * QUIZ
   * ===================== */
  public function render_quiz_proxy(): void {
    if (class_exists('HAG_Quiz')) {
      (new HAG_Quiz())->render_quiz();
    }
  }

  /* =====================
   * SLIDER UI (NEW)
   * - Replaces qty + add to cart visual, but keeps Woo form underneath.
   * ===================== */
  public function render_ticket_slider_ui(): void {
    if (!is_product()) return;
    global $product;
    if (!$product) return;

    // Max = remaining stock (exact requirement)
    $max = 0;
    if ($product->managing_stock()) {
      $max = (int) $product->get_stock_quantity();
    }

    if ($max < 1) return;

    // Price for JS (raw number)
    $price = (float) $product->get_price();
    $currency = get_woocommerce_currency_symbol();

    echo '<div class="hag-ticket-ui" data-max="' . esc_attr((string)$max) . '" data-price="' . esc_attr((string)$price) . '" data-currency="' . esc_attr($currency) . '">';

      echo '<div class="hag-ticket-row">';
        echo '<button type="button" class="hag-ticket-minus" aria-label="Minus">−</button>';

        echo '<div class="hag-ticket-slider-shell">';
          echo '<div class="hag-ticket-tooltip"><span class="hag-ticket-tooltip-val">1</span> Ticket(s)</div>';
          echo '<input class="hag-ticket-slider" type="range" min="1" max="' . esc_attr((string)$max) . '" value="1" step="1">';
          echo '<div class="hag-ticket-fill"></div>';
        echo '</div>';

        echo '<button type="button" class="hag-ticket-plus" aria-label="Plus">+</button>';
      echo '</div>';

      // Our button (submits Woo form via JS)
      echo '<button type="button" class="hag-participate-btn">';
        echo 'Participă pentru <strong class="hag-participate-total">' . esc_html(wc_price($price)) . '</strong>';
      echo '</button>';

    echo '</div>';
  }

  /* =====================
   * COUNTDOWN (FINAL STRUCTURE)
   * ===================== */
  public function render_single_countdown(): void {

    if (!is_product() || !class_exists('HAG_Countdown')) return;
    global $product;

    $product_id = (int) $product->get_id();

    $end_ts   = HAG_Countdown::get_end_ts($product_id);
    $end_text = $end_ts ? HAG_Countdown::format_dt($end_ts) : '';

    $draw_ts   = HAG_Countdown::get_live_draw_ts($product_id);
    $draw_text = $draw_ts ? HAG_Countdown::format_dt($draw_ts) : '';

    $draw_url  = (string) get_post_meta($product_id, '_hag_live_draw_url', true);
    $status    = HAG_Countdown::get_status($product_id);

    echo '<div class="hag-countdown-wrap">';

      // 1) Competition end text
      if ($end_text) {
        echo '<div class="hag-line hag-ends">';
          echo '<span class="hag-emoji">🔥</span>';
          echo '<span class="hag-label">Competition ends on:</span> ';
          echo '<span class="hag-value">' . esc_html($end_text) . '</span>';
        echo '</div>';
      }

      // 2) Countdown card
      echo '<div class="hag-countdown-card hag-card" data-end-ts="' . esc_attr((string) $end_ts) . '" data-status="' . esc_attr($status) . '">';
        echo '<div class="hag-countdown-grid">';
          echo '<div class="hag-ct-item"><div class="hag-ct-num" data-unit="days">0</div><div class="hag-ct-lbl">Days</div></div>';
          echo '<div class="hag-ct-item"><div class="hag-ct-num" data-unit="hours">0</div><div class="hag-ct-lbl">Hours</div></div>';
          echo '<div class="hag-ct-item"><div class="hag-ct-num" data-unit="minutes">0</div><div class="hag-ct-lbl">Minutes</div></div>';
          echo '<div class="hag-ct-item"><div class="hag-ct-num" data-unit="seconds">0</div><div class="hag-ct-lbl">Seconds</div></div>';
        echo '</div>';
      echo '</div>';

      // 3) Live draw line
      if ($draw_text) {
        echo '<div class="hag-line hag-draw">';
          echo '<span class="hag-emoji">🎥</span>';
          echo '<span class="hag-label">Live Draw on:</span> ';
          echo '<span class="hag-value">' . esc_html($draw_text) . '</span>';
        echo '</div>';
      }

      // 4) Live draw button (only if URL)
      if (!empty($draw_url)) {
        echo '<a class="hag-live-draw-btn" href="' . esc_url($draw_url) . '" target="_blank" rel="noopener">';
          echo '<span class="hag-live-dot"></span>';
          echo '<span>Live Draw</span>';
        echo '</a>';
      }

    echo '</div>';
  }

  /* =====================
   * NEXT DRAW
   * ===================== */
  public function render_next_draw(): string {

    if (!class_exists('HAG_Countdown')) return '';

    $draw = HAG_Countdown::get_next_draw();
    if (!$draw) return '';

    return "
      <div class='hag-next-draw'>
        <strong>Next draw:</strong><br>
        {$draw['title']}<br>
        Ends at: {$draw['end']}<br>
        <a href='{$draw['url']}'>View giveaway</a>
      </div>
    ";
  }
}