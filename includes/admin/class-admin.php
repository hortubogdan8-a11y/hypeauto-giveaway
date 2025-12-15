<?php
if (!defined('ABSPATH')) exit;

final class HAG_Admin {

  public function init(): void {
    add_action('admin_menu', [$this, 'register_menu']);
  }

  public function register_menu(): void {

    add_menu_page(
      'HypeAuto Giveaway',
      'HypeAuto',
      'manage_woocommerce',
      'hag-dashboard',
      [$this, 'render_dashboard'],
      'dashicons-tickets-alt',
      56
    );

    add_submenu_page(
      'hag-dashboard',
      'Postal Entries',
      'Postal Entries',
      'manage_woocommerce',
      'hag-postal',
      [$this, 'render_postal_entries']
    );
  }

  public function render_dashboard(): void {
    echo '<div class="wrap">';
    echo '<h1>HypeAuto Giveaway</h1>';
    echo '<p>Plugin active. Core systems loaded.</p>';
    echo '</div>';
  }

  /**
   * Admin UI – creare manuală Free Postal Entry
   */
  public function render_postal_entries(): void {

    if (!current_user_can('manage_woocommerce')) {
      return;
    }

    $notice = '';

    if (
      isset($_POST['hag_postal_nonce']) &&
      wp_verify_nonce($_POST['hag_postal_nonce'], 'hag_postal_create')
    ) {

      $product_id = (int) ($_POST['product_id'] ?? 0);
      $full_name  = sanitize_text_field($_POST['full_name'] ?? '');
      $email      = sanitize_email($_POST['email'] ?? '');
      $answer     = sanitize_text_field($_POST['answer_text'] ?? '');

      if ($product_id && $full_name && $answer) {

        $res = HAG_Postal::create_postal_entry(
          $product_id,
          $full_name,
          $answer,
          $email ?: null
        );

        if ($res['ok']) {
          $notice = '<div class="notice notice-success"><p>
            Postal entry created. Ticket <strong>#' . (int)$res['ticket'] . '</strong>
          </p></div>';
        } else {
          $notice = '<div class="notice notice-error"><p>' . esc_html($res['message']) . '</p></div>';
        }

      } else {
        $notice = '<div class="notice notice-error"><p>All required fields must be filled.</p></div>';
      }
    }

    echo '<div class="wrap">';
    echo '<h1>Postal Entries</h1>';
    echo $notice;

    // Produse giveaway = stock management ON
    $products = wc_get_products([
      'limit'  => 200,
      'status' => 'publish',
    ]);

    echo '<form method="post" style="max-width:600px;background:#fff;padding:16px;border:1px solid #ddd;">';

    wp_nonce_field('hag_postal_create', 'hag_postal_nonce');

    echo '<p><label><strong>Giveaway Product</strong></label><br />';
    echo '<select name="product_id" style="width:100%;">';
    echo '<option value="">Select product…</option>';

    foreach ($products as $p) {
      if (!$p->managing_stock()) continue;
      echo '<option value="' . (int)$p->get_id() . '">' .
           esc_html($p->get_name()) .
           ' (ID ' . (int)$p->get_id() . ')</option>';
    }

    echo '</select></p>';

    echo '<p><label><strong>Full Name</strong></label><br />';
    echo '<input type="text" name="full_name" style="width:100%;" required /></p>';

    echo '<p><label><strong>Email (optional)</strong></label><br />';
    echo '<input type="email" name="email" style="width:100%;" /></p>';

    echo '<p><label><strong>Quiz Answer</strong></label><br />';
    echo '<input type="text" name="answer_text" style="width:100%;" required /></p>';

    echo '<p><button class="button button-primary">Create Postal Entry</button></p>';

    echo '<p style="font-size:12px;color:#666;">
      This will allocate a random ticket from the same pool as paid entries.
    </p>';

    echo '</form>';
    echo '</div>';
  }
}
