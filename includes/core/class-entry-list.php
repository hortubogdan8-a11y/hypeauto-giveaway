<?php
if (!defined('ABSPATH')) exit;

final class HAG_Entry_List {

  public function init(): void {
    add_shortcode('hag_entry_list', [$this, 'shortcode']);
  }

  /**
   * Shortcode: [hag_entry_list]
   * - pe single product ia automat product_id
   * - afișează bilete paid + postal
   */
  public function shortcode($atts): string {
    global $wpdb;

    $atts = shortcode_atts([
      'product_id' => 0,
      'per_page'   => 50,
    ], $atts);

    $product_id = (int)$atts['product_id'];

    // Dacă suntem pe single product, îl detectăm automat
    if ($product_id <= 0 && function_exists('is_product') && is_product()) {
      global $product;
      if ($product) {
        $product_id = (int)$product->get_id();
      }
    }

    if ($product_id <= 0) {
      return '<p>No giveaway selected.</p>';
    }

    $table = HAG_DB::tickets_table();

    $page = max(1, (int)($_GET['ep'] ?? 1));
    $pp   = max(10, (int)$atts['per_page']);
    $off  = ($page - 1) * $pp;

    // Total entries
    $total = (int)$wpdb->get_var(
      $wpdb->prepare(
        "SELECT COUNT(*)
         FROM {$table}
         WHERE product_id = %d AND status = %s",
        $product_id,
        'active'
      )
    );

    if ($total <= 0) {
      return '<p>No entries yet.</p>';
    }

    // Entries
    $rows = $wpdb->get_results(
      $wpdb->prepare(
        "SELECT ticket_number, user_id, source
         FROM {$table}
         WHERE product_id = %d AND status = %s
         ORDER BY ticket_number DESC
         LIMIT %d OFFSET %d",
        $product_id,
        'active',
        $pp,
        $off
      )
    );

    if (!$rows) {
      return '<p>No entries yet.</p>';
    }

    $out  = '<div class="hag-entry-list">';
    $out .= '<h3>Entry List</h3>';

    $out .= '<table style="width:100%;border-collapse:collapse;">';
    $out .= '<thead>';
    $out .= '<tr>';
    $out .= '<th style="text-align:left;">Ticket</th>';
    $out .= '<th style="text-align:left;">Participant</th>';
    $out .= '</tr>';
    $out .= '</thead><tbody>';

    foreach ($rows as $row) {
      $name = $this->mask_user((int)$row->user_id, (string)$row->source);

      $out .= '<tr>';
      $out .= '<td>#' . (int)$row->ticket_number . '</td>';
      $out .= '<td>' . esc_html($name) . '</td>';
      $out .= '</tr>';
    }

    $out .= '</tbody></table>';

    // Pagination
    $pages = (int)ceil($total / $pp);
    if ($pages > 1) {
      $out .= '<div class="hag-entry-pagination" style="margin-top:10px;">';
      for ($i = 1; $i <= $pages; $i++) {
        $url = add_query_arg('ep', $i);
        if ($i === $page) {
          $out .= '<strong style="margin-right:6px;">' . $i . '</strong>';
        } else {
          $out .= '<a style="margin-right:6px;" href="' . esc_url($url) . '">' . $i . '</a>';
        }
      }
      $out .= '</div>';
    }

    $out .= '</div>';

    return $out;
  }

  /**
   * Maschează utilizatorul (stil Carpatic)
   */
  private function mask_user(int $user_id, string $source): string {

    if ($source === 'postal') {
      return 'Postal Entry';
    }

    if ($user_id <= 0) {
      return 'Guest';
    }

    $user = get_user_by('id', $user_id);
    if (!$user) {
      return 'User';
    }

    $name = $user->display_name ?: $user->user_login;

    // primele 3 caractere + ***
    return mb_substr($name, 0, 3) . '***';
  }
}
