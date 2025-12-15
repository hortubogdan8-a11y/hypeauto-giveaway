<?php
if (!defined('ABSPATH')) exit;

final class HAG_MyAccount {

  const ENDPOINT = 'my-tickets';

  public function init(): void {

    // Endpoint /my-account/my-tickets
    add_action('init', [$this, 'add_endpoint']);
    add_filter('query_vars', [$this, 'add_query_var']);

    // Link în meniul My Account
    add_filter('woocommerce_account_menu_items', [$this, 'add_menu_item']);

    // Conținutul paginii
    add_action(
      'woocommerce_account_' . self::ENDPOINT . '_endpoint',
      [$this, 'render_endpoint']
    );

    // Flush rewrite rules o singură dată
    add_action('admin_init', [$this, 'maybe_flush_rewrites']);
  }

  public function add_endpoint(): void {
    add_rewrite_endpoint(self::ENDPOINT, EP_ROOT | EP_PAGES);
  }

  public function add_query_var($vars) {
    $vars[] = self::ENDPOINT;
    return $vars;
  }

  public function add_menu_item($items) {
    $new = [];

    foreach ($items as $key => $label) {
      $new[$key] = $label;

      if ($key === 'orders') {
        $new[self::ENDPOINT] = 'My Tickets';
      }
    }

    if (!isset($new[self::ENDPOINT])) {
      $new[self::ENDPOINT] = 'My Tickets';
    }

    return $new;
  }

  public function render_endpoint(): void {

    if (!is_user_logged_in()) {
      echo '<p>You must be logged in.</p>';
      return;
    }

    global $wpdb;
    $user_id = get_current_user_id();
    $table   = HAG_DB::tickets_table();

    $rows = $wpdb->get_results(
      $wpdb->prepare(
        "SELECT product_id, order_id, ticket_number, created_at, source
         FROM {$table}
         WHERE user_id = %d AND status = %s
         ORDER BY created_at DESC
         LIMIT 500",
        $user_id,
        'active'
      )
    );

    echo '<h3>My Tickets</h3>';

    if (!$rows) {
      echo '<p>No tickets yet.</p>';
      return;
    }

    // Grupăm pe comandă + produs
    $grouped = [];

    foreach ($rows as $r) {
      $key = $r->order_id . ':' . $r->product_id;
      if (!isset($grouped[$key])) {
        $grouped[$key] = [
          'product_id' => $r->product_id,
          'order_id'   => $r->order_id,
          'date'       => $r->created_at,
          'tickets'    => [],
          'source'     => $r->source,
        ];
      }
      $grouped[$key]['tickets'][] = (int) $r->ticket_number;
    }

    echo '<table class="shop_table shop_table_responsive my_account_orders">';
    echo '<thead><tr>';
    echo '<th>Giveaway</th>';
    echo '<th>Tickets</th>';
    echo '<th>Order</th>';
    echo '<th>Date</th>';
    echo '</tr></thead><tbody>';

    foreach ($grouped as $g) {

      sort($g['tickets'], SORT_NUMERIC);

      $product = wc_get_product((int)$g['product_id']);
      $title   = $product ? esc_html($product->get_name()) : 'Giveaway';

      $order   = $g['order_id'] ? wc_get_order((int)$g['order_id']) : null;
      $order_no = $order ? esc_html($order->get_order_number()) : '-';
      $order_url = $order ? esc_url($order->get_view_order_url()) : '#';

      echo '<tr>';
      echo '<td>' . $title . '</td>';
      echo '<td style="word-break:break-word;">' . esc_html(implode(', ', $g['tickets'])) . '</td>';
      echo '<td>';
      if ($order) {
        echo '<a href="' . $order_url . '">#' . $order_no . '</a>';
      } else {
        echo 'Postal Entry';
      }
      echo '</td>';
      echo '<td>' . esc_html(mysql2date('Y-m-d H:i', $g['date'])) . '</td>';
      echo '</tr>';
    }

    echo '</tbody></table>';
  }

  public function maybe_flush_rewrites(): void {
    $done = get_option('hag_myaccount_flush');
    if ($done === HAG_VERSION) return;

    flush_rewrite_rules();
    update_option('hag_myaccount_flush', HAG_VERSION);
  }
}
