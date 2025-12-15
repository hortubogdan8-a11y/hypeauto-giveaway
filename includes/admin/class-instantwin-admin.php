<?php
if (!defined('ABSPATH')) exit;

final class HAG_InstantWin_Admin {

  public function init(): void {

    add_action('admin_menu', [$this, 'menu']);

    // Media uploader
    add_action('admin_enqueue_scripts', [$this, 'enqueue_media']);

    // Handlers
    add_action('admin_post_hag_add_iw_category', [$this, 'add_category']);
    add_action('admin_post_hag_add_iw_prize', [$this, 'add_prize']);
  }

  /* =========================
   * MEDIA
   * ========================= */
  public function enqueue_media($hook): void {
    if (strpos($hook, 'hag-instantwin') === false) return;
    wp_enqueue_media();
  }

  /* =========================
   * ADMIN MENU
   * ========================= */
  public function menu(): void {

    add_menu_page(
      'Instant Win',
      'Instant Win',
      'manage_options',
      'hag-instantwin',
      [$this, 'categories_page'],
      'dashicons-awards'
    );

    add_submenu_page(
      'hag-instantwin',
      'Prizes',
      'Prizes',
      'manage_options',
      'hag-instantwin-prizes',
      [$this, 'prizes_page']
    );
  }

  /* =========================
   * CATEGORIES PAGE
   * ========================= */
  public function categories_page(): void {
    global $wpdb;
    $table = $wpdb->prefix . 'hag_instantwin_categories';
    $categories = $wpdb->get_results("SELECT * FROM {$table} ORDER BY id DESC");
    ?>
    <div class="wrap">
      <h1>Instant Win Categories</h1>

      <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
        <input type="hidden" name="action" value="hag_add_iw_category">
        <?php wp_nonce_field('hag_add_iw_category'); ?>

        <input type="text" name="name" placeholder="Category name" required>
        <button class="button button-primary">Add category</button>
      </form>

      <table class="widefat" style="margin-top:20px;">
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($categories): foreach ($categories as $cat): ?>
            <tr>
              <td><?php echo esc_html($cat->id); ?></td>
              <td><?php echo esc_html($cat->name); ?></td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="2">No categories</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php
  }

  /* =========================
   * ADD CATEGORY
   * ========================= */
  public function add_category(): void {
    if (!current_user_can('manage_options')) wp_die();
    check_admin_referer('hag_add_iw_category');

    global $wpdb;
    $wpdb->insert(
      $wpdb->prefix . 'hag_instantwin_categories',
      ['name' => sanitize_text_field($_POST['name'])],
      ['%s']
    );

    wp_redirect(admin_url('admin.php?page=hag-instantwin'));
    exit;
  }

  /* =========================
   * PRIZES PAGE
   * ========================= */
  public function prizes_page(): void {
    global $wpdb;

    $cat_table   = $wpdb->prefix . 'hag_instantwin_categories';
    $prize_table = $wpdb->prefix . 'hag_instantwin_prizes';

    $categories = $wpdb->get_results("SELECT * FROM {$cat_table}");
    $prizes = $wpdb->get_results("
      SELECT p.*, c.name AS category_name
      FROM {$prize_table} p
      LEFT JOIN {$cat_table} c ON c.id = p.category_id
      ORDER BY p.id DESC
    ");
    ?>
    <div class="wrap">
      <h1>Instant Win Prizes</h1>

      <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
        <input type="hidden" name="action" value="hag_add_iw_prize">
        <?php wp_nonce_field('hag_add_iw_prize'); ?>

        <select name="category_id" required>
          <option value="">Select category</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?php echo $cat->id; ?>">
              <?php echo esc_html($cat->name); ?>
            </option>
          <?php endforeach; ?>
        </select>

        <input type="text" name="title" placeholder="Prize title" required>
        <input type="number" name="qty" placeholder="Qty" min="1" required>

        <!-- IMAGE -->
        <input type="hidden" name="image_id" id="hag_iw_image_id">
        <button type="button" class="button" id="hag-iw-upload">
          Upload image
        </button>

        <br><br>
        <button class="button button-primary">Add prize</button>
      </form>

      <script>
      jQuery(function($){
        $('#hag-iw-upload').on('click', function(e){
          e.preventDefault();
          const frame = wp.media({
            title: 'Select prize image',
            button: { text: 'Use image' },
            multiple: false
          });
          frame.on('select', function(){
            const img = frame.state().get('selection').first().toJSON();
            $('#hag_iw_image_id').val(img.id);
            $('#hag-iw-upload').text('Image selected');
          });
          frame.open();
        });
      });
      </script>

      <table class="widefat" style="margin-top:20px;">
        <thead>
          <tr>
            <th>ID</th>
            <th>Image</th>
            <th>Prize</th>
            <th>Category</th>
            <th>Remaining</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($prizes): foreach ($prizes as $p): ?>
            <tr>
              <td><?php echo $p->id; ?></td>
              <td>
                <?php
                if ($p->image_id) {
                  echo wp_get_attachment_image($p->image_id, [40,40]);
                } else {
                  echo '—';
                }
                ?>
              </td>
              <td><?php echo esc_html($p->title); ?></td>
              <td><?php echo esc_html($p->category_name); ?></td>
              <td><?php echo esc_html($p->remaining_qty); ?></td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="5">No prizes</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php
  }

  /* =========================
   * ADD PRIZE
   * ========================= */
  public function add_prize(): void {
    if (!current_user_can('manage_options')) wp_die();
    check_admin_referer('hag_add_iw_prize');

    global $wpdb;

    $wpdb->insert(
      $wpdb->prefix . 'hag_instantwin_prizes',
      [
        'category_id'   => (int) $_POST['category_id'],
        'title'         => sanitize_text_field($_POST['title']),
        'image_id'      => (int) ($_POST['image_id'] ?? 0),
        'total_qty'     => (int) $_POST['qty'],
        'remaining_qty' => (int) $_POST['qty'],
      ],
      ['%d','%s','%d','%d','%d']
    );

    wp_redirect(admin_url('admin.php?page=hag-instantwin-prizes'));
    exit;
  }
}