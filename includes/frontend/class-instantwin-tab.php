<?php
if (!defined('ABSPATH')) exit;

final class HAG_InstantWin_Tab {

  public function init(): void {
    add_filter('woocommerce_product_tabs', [$this, 'add_tab'], 20);
  }

  public function add_tab($tabs) {
    global $product;

    if (!$product instanceof WC_Product) {
      return $tabs;
    }

    $enabled     = get_post_meta($product->get_id(), '_hag_iw_enabled', true);
    $category_id = (int) get_post_meta($product->get_id(), '_hag_iw_category', true);

    if (!$enabled || !$category_id) {
      return $tabs;
    }

    $tabs['hag_instant_win'] = [
      'title'    => __('Instant Win', 'hypeauto-giveaway'),
      'priority' => 15,
      'callback' => [$this, 'render_tab'],
    ];

    return $tabs;
  }

  public function render_tab() {
    global $product, $wpdb;

    $category_id = (int) get_post_meta($product->get_id(), '_hag_iw_category', true);
    if (!$category_id) {
      echo '<p>No instant win prizes.</p>';
      return;
    }

    $table = $wpdb->prefix . 'hag_instantwin_prizes';

    $prizes = $wpdb->get_results(
      $wpdb->prepare(
        "SELECT * FROM {$table}
         WHERE category_id = %d
         AND remaining_qty > 0
         ORDER BY id ASC",
        $category_id
      )
    );

    if (!$prizes) {
      echo '<p>No instant win prizes available.</p>';
      return;
    }

    echo '<div class="hag-instantwin-list">';

    foreach ($prizes as $prize) {

      $remaining = (int) $prize->remaining_qty;
      $total     = (int) $prize->total_qty;

      // Imagine sau icon fallback
      if (!empty($prize->image_id)) {
        $image = wp_get_attachment_image(
          $prize->image_id,
          'thumbnail',
          false,
          ['class' => 'hag-iw-img']
        );
      } else {
        $image = '<div class="hag-iw-icon">🎁</div>';
      }

      echo '<div class="hag-iw-card">';

        echo '<div class="hag-iw-left">';
          echo $image;
        echo '</div>';

        echo '<div class="hag-iw-right">';

          echo '<div class="hag-iw-header">';
            echo '<strong>' . esc_html($prize->title) . '</strong>';
            echo '<span class="hag-iw-badge">'
              . esc_html($remaining) . ' / ' . esc_html($total) . ' remaining'
              . '</span>';
          echo '</div>';

          echo '<div class="hag-iw-body">';
            echo '<p>Buy tickets and you may instantly win this prize.</p>';
          echo '</div>';

        echo '</div>';

      echo '</div>';
    }

    echo '</div>';
  }
}