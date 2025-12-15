<?php
if (!defined('ABSPATH')) exit;

final class HAG_Tickets {

  public function init(): void {

    // Obligatoriu cont (fără guest checkout)
    add_filter('woocommerce_checkout_registration_required', '__return_true');
    add_filter('woocommerce_enable_guest_checkout', '__return_false');

    // Generăm bilete când comanda ajunge processing/completed
    add_action('woocommerce_order_status_processing', [$this, 'maybe_generate_tickets_for_order'], 20, 2);
    add_action('woocommerce_order_status_completed',  [$this, 'maybe_generate_tickets_for_order'], 20, 2);

    // Dacă refund/cancel/failed -> biletele devin inactive
    add_action('woocommerce_order_status_refunded',  [$this, 'mark_tickets_inactive'], 20, 2);
    add_action('woocommerce_order_status_cancelled', [$this, 'mark_tickets_inactive'], 20, 2);
    add_action('woocommerce_order_status_failed',    [$this, 'mark_tickets_inactive'], 20, 2);
  }

  /**
   * Temporar: considerăm "giveaway" orice produs care are stock management ON.
   * Mai târziu adăugăm toggle "Enable Giveaway".
   */
  public function is_giveaway_product(int $product_id): bool {
    $product = wc_get_product($product_id);
    if (!$product) return false;
    return (bool) $product->managing_stock();
  }

  /**
   * Rulează o singură dată per comandă.
   */
  public function maybe_generate_tickets_for_order($order_id, $order = null): void {
    if (!$order instanceof WC_Order) {
      $order = wc_get_order($order_id);
      if (!$order) return;
    }

    // Evităm dublarea
    if ($order->get_meta('_hag_tickets_generated') === 'yes') return;

    $user_id = (int) $order->get_user_id();
    if ($user_id <= 0) return; // cont obligatoriu

    $all_generated = [];
    $generated_any = false;

    foreach ($order->get_items('line_item') as $item_id => $item) {
      $product_id = (int) $item->get_product_id();
      if (!$this->is_giveaway_product($product_id)) continue;

      $qty = (int) $item->get_quantity();
      if ($qty <= 0) continue;

      $max = $this->get_or_set_initial_total($product_id);

      $tickets = $this->allocate_random_tickets(
        product_id: $product_id,
        order_id: (int) $order->get_id(),
        user_id: $user_id,
        count: $qty,
        max: $max,
        source: 'paid'
      );

      if (!empty($tickets)) {
        $generated_any = true;
        $all_generated[$product_id] = $tickets;

        // Salvăm și pe line item pentru admin/debug
        wc_add_order_item_meta($item_id, '_hag_tickets', implode(',', $tickets), true);
      }
    }

    if ($generated_any) {
      $order->update_meta_data('_hag_tickets_generated', 'yes');
      $order->update_meta_data('_hag_tickets_payload', wp_json_encode($all_generated));
      $order->save();

      // trigger email etc.
      do_action('hag_tickets_generated', (int)$order->get_id(), $all_generated);
    }
  }

  /**
   * 1..stock_initial (fără start/end manual).
   * Stocul inițial îl "înghețăm" la prima generare (v0.4.0).
   */
  public function get_or_set_initial_total(int $product_id): int {
    $initial = (int) get_post_meta($product_id, '_hag_initial_total_tickets', true);
    if ($initial > 0) return $initial;

    $product = wc_get_product($product_id);
    $stock = $product ? (int) $product->get_stock_quantity() : 0;

    // Safety: minim 1
    $initial = max(1, $stock);

    update_post_meta($product_id, '_hag_initial_total_tickets', $initial);
    return $initial;
  }

  /**
   * Alocă numere random unice (per product).
   * Unicitatea e garantată de UNIQUE(product_id, ticket_number).
   */
  public function allocate_random_tickets(
    int $product_id,
    int $order_id,
    int $user_id,
    int $count,
    int $max,
    string $source = 'paid'
  ): array {
    global $wpdb;
    $table = HAG_DB::tickets_table();

    $tickets = [];
    $tries = 0;
    $max_tries = max(400, $count * 100);

    while (count($tickets) < $count && $tries < $max_tries) {
      $tries++;

      $num = random_int(1, $max);

      // nu dăm duplicate în același loop
      if (isset($tickets[$num])) continue;

      // INSERT IGNORE: dacă există deja (collision), nu inserează
      $inserted = $wpdb->query(
        $wpdb->prepare(
          "INSERT IGNORE INTO {$table}
           (product_id, order_id, user_id, ticket_number, created_at, status, source)
           VALUES (%d, %d, %d, %d, %s, %s, %s)",
          $product_id,
          $order_id,
          $user_id,
          $num,
          current_time('mysql'),
          'active',
          $source
        )
      );

      if ($inserted) {
        $tickets[$num] = $num;
      }
    }

    $out = array_values($tickets);
    sort($out, SORT_NUMERIC);
    return $out;
  }

  /**
   * Refund/cancel/failed -> bilete inactive.
   */
  public function mark_tickets_inactive($order_id, $order = null): void {
    if (!$order instanceof WC_Order) {
      $order = wc_get_order($order_id);
      if (!$order) return;
    }

    global $wpdb;
    $table = HAG_DB::tickets_table();

    $wpdb->query(
      $wpdb->prepare(
        "UPDATE {$table} SET status = %s WHERE order_id = %d",
        'inactive',
        (int) $order->get_id()
      )
    );
  }
}
