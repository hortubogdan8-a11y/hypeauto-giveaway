<?php
if (!defined('ABSPATH')) exit;


final class HAG_Postal_Popup {

  public function init(): void {

    add_action(
      'woocommerce_single_product_summary',
      [$this, 'render_link'],
      35
    );

    add_action(
      'wp_footer',
      [$this, 'render_popup']
    );

    add_action(
      'wp_enqueue_scripts',
      [$this, 'enqueue_assets']
    );
  }

public function enqueue_assets(): void {

  wp_enqueue_style(
    'hag-postal-popup',
    HAG_URL . 'assets/css/postal-popup.css',
    [],
    HAG_VERSION
  );

  wp_enqueue_script(
    'hag-postal-popup',
    HAG_URL . 'assets/js/postal-popup.js',
    ['jquery'],
    HAG_VERSION,
    true
  );
}
  public function render_link(): void {
    if (!is_product()) return;

    echo '<div class="hag-postal-entry">';
    echo '<a href="#" class="hag-open-postal">Free Postal Entry</a>';
    echo '</div>';
  }

  public function render_popup(): void {
    if (!is_product()) return;

    global $product;
    $product_name = esc_html($product->get_name());
    ?>

    <div id="hag-postal-modal" style="display:none;">
      <div class="hag-postal-overlay"></div>

      <div class="hag-postal-content">
        <button class="hag-postal-close">×</button>

        <h3>Free Postal Entry</h3>

        <?php if (!is_user_logged_in()): ?>

          <p><strong>You must be logged in to use the free postal entry.</strong></p>
          <p>
            <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">
              Log in to your account
            </a>
          </p>

        <?php else: ?>

          <div class="hag-postal-text">
            <p>
              You may enter the <strong><?php echo $product_name; ?></strong>
              competition for free by post.
            </p>

            <ol>
              <li>Send your entry by first or second class post.</li>
              <li>Include the following details:
                <ul>
                  <li>Full name</li>
                  <li>Date of birth</li>
                  <li>Postal address</li>
                  <li>Email address</li>
                  <li>Telephone number</li>
                  <li>Competition name</li>
                  <li>Your answer to the competition question</li>
                </ul>
              </li>
              <li>Only one free entry per envelope.</li>
              <li>Hand delivered entries will not be accepted.</li>
              <li>Your entry must arrive before the competition closing date.</li>
              <li>Entries received after all tickets are sold will not be entered.</li>
            </ol>

            <p>
              Free postal entries are treated equally to paid entries.
            </p>
          </div>

        <?php endif; ?>

      </div>
    </div>
    <?php
  }
}
