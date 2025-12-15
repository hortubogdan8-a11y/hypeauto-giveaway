<?php
if (!defined('ABSPATH')) exit;

final class HAG_InstantWin_Metabox {

  public function init(): void {
    add_action('add_meta_boxes', [$this, 'register']);
    add_action('save_post_product', [$this, 'save']);
  }

  /**
   * Register metabox
   */
  public function register(): void {
    add_meta_box(
      'hag_instantwin',
      'Instant Win',
      [$this, 'render'],
      'product',
      'side',
      'high'
    );
  }

  /**
   * Render metabox
   */
  public function render($post): void {

    wp_nonce_field('hag_iw_save', 'hag_iw_nonce');

    $enabled  = get_post_meta($post->ID, '_hag_iw_enabled', true);
    $category = get_post_meta($post->ID, '_hag_iw_category', true);

    global $wpdb;
    $cats = $wpdb->get_results(
      "SELECT id, name FROM {$wpdb->prefix}hag_instantwin_categories ORDER BY name ASC"
    );
    ?>

    <p>
      <label>
        <input type="checkbox" name="hag_iw_enabled" value="1" <?php checked($enabled, 1); ?>>
        Enable Instant Win
      </label>
    </p>

    <p>
      <label><strong>Category</strong></label><br>
      <select name="hag_iw_category" style="width:100%;">
        <option value="">— Select category —</option>
        <?php foreach ($cats as $cat): ?>
          <option value="<?php echo esc_attr($cat->id); ?>" <?php selected($category, $cat->id); ?>>
            <?php echo esc_html($cat->name); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </p>

    <?php
  }

  /**
   * Save metabox
   */
  public function save(int $post_id): void {

    if (!isset($_POST['hag_iw_nonce']) || !wp_verify_nonce($_POST['hag_iw_nonce'], 'hag_iw_save')) {
      return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_product', $post_id)) return;

    // Enabled
    update_post_meta(
      $post_id,
      '_hag_iw_enabled',
      isset($_POST['hag_iw_enabled']) ? 1 : 0
    );

    // Category
    if (!empty($_POST['hag_iw_category'])) {
      update_post_meta($post_id, '_hag_iw_category', (int) $_POST['hag_iw_category']);
    } else {
      delete_post_meta($post_id, '_hag_iw_category');
    }
  }
}