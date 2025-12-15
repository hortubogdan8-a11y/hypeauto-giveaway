<?php
if (!defined('ABSPATH')) exit;

final class HAG_InstantWin_History {

  public function init(): void {
    add_action('admin_menu', [$this, 'menu']);
  }

  /* =========================
   * ADMIN MENU
   * ========================= */
  public function menu(): void {

    add_submenu_page(
      'hag-instantwin',
      'Instant Win History',
      'History',
      'manage_options',
      'hag-instantwin-history',
      [$this, 'page']
    );
  }

  /* =========================
   * HISTORY PAGE
   * ========================= */
  public function page(): void {
    global $wpdb;

    $wins_table    = $wpdb->prefix . 'hag_instantwin_wins';
    $prize_table   = $wpdb->prefix . 'hag_instantwin_prizes';
    $product_table = $wpdb->posts;
    $users_table   = $wpdb->users;

    $rows = $wpdb->get_results("
      SELECT 
        w.id,
        w.created_at,
        w.order_id,
        p.post_title AS product_name,
        pr.title AS prize_title,
        u.user_login AS username
      FROM {$wins_table} w
      LEFT JOIN {$prize_table} pr ON pr.id = w.prize_id
      LEFT JOIN {$product_table} p ON p.ID = w.product_id
      LEFT JOIN {$users_table} u ON u.ID = w.user_id
      ORDER BY w.created_at DESC
      LIMIT 200
    ");
    ?>

    <div class="wrap">
      <h1>Instant Win – History</h1>

      <table class="widefat striped">
        <thead>
          <tr>
            <th>ID</th>
            <th>Date</th>
            <th>User</th>
            <th>Product</th>
            <th>Prize</th>
            <th>Order</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($rows): foreach ($rows as $r): ?>
            <tr>
              <td><?php echo (int) $r->id; ?></td>
              <td><?php echo esc_html($r->created_at); ?></td>
              <td><?php echo esc_html($r->username ?: 'Guest'); ?></td>
              <td><?php echo esc_html($r->product_name ?: '—'); ?></td>
              <td><strong><?php echo esc_html($r->prize_title ?: '—'); ?></strong></td>
              <td>
                <a href="<?php echo admin_url('post.php?post=' . (int)$r->order_id . '&action=edit'); ?>">
                  #<?php echo (int) $r->order_id; ?>
                </a>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr>
              <td colspan="6">No instant win entries yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php
  }
}