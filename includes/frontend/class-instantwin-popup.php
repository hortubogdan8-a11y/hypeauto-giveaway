<?php
if (!defined('ABSPATH')) exit;

final class HAG_InstantWin_Popup {

  public function init(): void {
    add_action('wp_footer', [$this, 'render_popup']);
  }

  public function render_popup(): void {

    if (!is_order_received_page()) return;

    $order_id = absint(get_query_var('order-received'));
    if (!$order_id) return;

    $won = get_post_meta($order_id, '_hag_iw_won', true);
    if (!$won || empty($won['title'])) return;

    ?>
    <div id="hag-iw-popup" style="
      position:fixed;
      inset:0;
      background:rgba(0,0,0,0.85);
      display:flex;
      align-items:center;
      justify-content:center;
      z-index:99999;
    ">
      <div style="
        background:#0b1220;
        border:1px solid #1e3a8a;
        padding:30px;
        border-radius:14px;
        max-width:420px;
        width:90%;
        text-align:center;
        color:#fff;
      ">
        <h2 style="margin-bottom:10px;">🎉 Instant Win!</h2>
        <p>You have won:</p>
        <strong style="font-size:20px;color:#38bdf8;">
          <?php echo esc_html($won['title']); ?>
        </strong>

        <br><br>
        <button onclick="document.getElementById('hag-iw-popup').remove()"
          style="
            background:#2563eb;
            color:#fff;
            border:0;
            padding:10px 18px;
            border-radius:8px;
            cursor:pointer;
          ">
          Close
        </button>
      </div>
    </div>
    <?php
  }
}