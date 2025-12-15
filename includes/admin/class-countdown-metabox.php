<?php
if (!defined('ABSPATH')) exit;

final class HAG_Countdown_Metabox {

  public function init(): void {
    add_action('add_meta_boxes', [$this, 'add']);
    add_action('save_post_product', [$this, 'save']);
  }

  public function add(): void {
    add_meta_box(
      'hag_countdown',
      'Giveaway Countdown',
      [$this, 'render'],
      'product',
      'side'
    );
  }

  public function render($post): void {

    wp_nonce_field('hag_countdown', 'hag_countdown_nonce');

    $start     = get_post_meta($post->ID, '_hag_start_datetime', true);
    $end       = get_post_meta($post->ID, '_hag_end_datetime', true);
    $draw_dt   = get_post_meta($post->ID, '_hag_live_draw_datetime', true);
    $draw_url  = get_post_meta($post->ID, '_hag_live_draw_url', true);
    ?>

    <p>
      <label><strong>Start</strong></label><br>
      <input type="datetime-local" name="hag_start_datetime" value="<?php echo esc_attr($start); ?>" style="width:100%;">
    </p>

    <p>
      <label><strong>End</strong></label><br>
      <input type="datetime-local" name="hag_end_datetime" value="<?php echo esc_attr($end); ?>" style="width:100%;">
    </p>

    <hr style="margin:10px 0;">

    <p>
      <label><strong>Live Draw Date &amp; Time</strong></label><br>
      <input type="datetime-local" name="hag_live_draw_datetime" value="<?php echo esc_attr($draw_dt); ?>" style="width:100%;">
    </p>

    <p>
      <label><strong>Live Draw URL (TikTok)</strong></label><br>
      <input type="url" name="hag_live_draw_url" value="<?php echo esc_attr($draw_url); ?>" placeholder="https://www.tiktok.com/@..." style="width:100%;">
    </p>

    <?php
  }

  public function save(int $post_id): void {

    if (!isset($_POST['hag_countdown_nonce'])) return;
    if (!wp_verify_nonce($_POST['hag_countdown_nonce'], 'hag_countdown')) return;

    update_post_meta($post_id, '_hag_start_datetime', sanitize_text_field($_POST['hag_start_datetime'] ?? ''));
    update_post_meta($post_id, '_hag_end_datetime', sanitize_text_field($_POST['hag_end_datetime'] ?? ''));

    update_post_meta($post_id, '_hag_live_draw_datetime', sanitize_text_field($_POST['hag_live_draw_datetime'] ?? ''));
    update_post_meta($post_id, '_hag_live_draw_url', esc_url_raw($_POST['hag_live_draw_url'] ?? ''));
  }
}