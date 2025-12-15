<?php
if (!defined('ABSPATH')) exit;

final class HAG_InstantWin_Engine {

  public function init(): void {

    // rulăm DOAR după ce comanda e sigură
    add_action('woocommerce_order_status_processing', [$this, 'process_order'], 10);
    add_action('woocommerce_order_status_completed',  [$this, 'process_order'], 10);
  }

  public function process_order($order_id): void {

    // siguranță: nu rula de 2 ori
    if (get_post_meta($order_id, '_hag_iw_processed', true)) {
      return;
    }

    $order = wc_get_order($order_id);
    if (!$order) return;

    global $wpdb;

    $prize_table = $wpdb->prefix . 'hag_instantwin_prizes';
    $wins_table  = $wpdb->prefix . 'hag_instantwin_wins';

    foreach ($order->get_items() as $item) {

      $product_id = (int) $item->get_product_id();

      // verificăm dacă Instant Win e activ pe produs
      $enabled     = get_post_meta($product_id, '_hag_iw_enabled', true);
      $category_id = (int) get_post_meta($product_id, '_hag_iw_category', true);

      if (!$enabled || !$category_id) {
        continue;
      }

      // luăm DOAR premii disponibile
      $prizes = $wpdb->get_results(
        $wpdb->prepare(
          "SELECT * FROM {$prize_table}
           WHERE category_id = %d
           AND remaining_qty > 0",
          $category_id
        )
      );

      if (!$prizes) {
        continue;
      }

      // RANDOM – un singur premiu
      $prize = $prizes[array_rand($prizes)];

      // scădem cantitatea (atomic)
      $updated = $wpdb->query(
        $wpdb->prepare(
          "UPDATE {$prize_table}
           SET remaining_qty = remaining_qty - 1
           WHERE id = %d AND remaining_qty > 0",
          $prize->id
        )
      );

      // dacă a eșuat update-ul, nu continuăm
      if (!$updated) {
        continue;
      }

      // salvăm câștigul în ISTORIC (ADMIN)
      $wpdb->insert(
        $wins_table,
        [
          'order_id'    => $order_id,
          'product_id'  => $product_id,
          'prize_id'    => $prize->id,
          'user_id'     => (int) $order->get_user_id(),
          'ticket_number' => null,
          'created_at'  => current_time('mysql'),
        ],
        ['%d','%d','%d','%d','%d','%s']
      );

      // salvăm câștigul pe comandă (PENTRU POPUP)
      update_post_meta($order_id, '_hag_iw_won', [
        'prize_id'   => $prize->id,
        'title'      => $prize->title,
        'product_id' => $product_id,
      ]);

      update_post_meta($order_id, '_hag_iw_processed', 1);

      // IMPORTANT: MAXIM 1 PREMIU / COMANDĂ
      return;
    }
  }
}