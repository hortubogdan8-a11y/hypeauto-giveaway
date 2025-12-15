<?php
/**
 * Plugin Name: HypeAuto Giveaway
 * Description: Giveaway + Tickets + Quiz + Free Postal Entry + Instant Win (HypeAuto).
 * Version: 0.4.0
 * Author: HypeAuto
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Text Domain: hypeauto-giveaway
 */

if (!defined('ABSPATH')) exit;

final class HypeAuto_Giveaway {

  const VERSION = '0.4.0';
  const SLUG    = 'hypeauto-giveaway';

  private static $instance = null;

  public static function instance() {
    if (self::$instance === null) self::$instance = new self();
    return self::$instance;
  }

  private function __construct() {
    $this->define_constants();

    register_activation_hook(__FILE__, [$this, 'activate']);
    register_deactivation_hook(__FILE__, [$this, 'deactivate']);

    add_action('plugins_loaded', [$this, 'boot']);
  }

  private function define_constants() {
    define('HAG_VERSION', self::VERSION);
    define('HAG_PATH', plugin_dir_path(__FILE__));
    define('HAG_URL', plugin_dir_url(__FILE__));
  }

  public function activate() {
    // Create necessary tables on activation
    require_once HAG_PATH . 'includes/core/class-db.php';
    HAG_DB::install();
  }

  public function deactivate() {
    // Cleanup on deactivation (optional)
  }

  public function boot() {
    // Check if WooCommerce is active
    if (!class_exists('WooCommerce')) {
      add_action('admin_notices', function () {
        echo '<div class="notice notice-error"><p><strong>HypeAuto Giveaway</strong> needs WooCommerce active.</p></div>';
      });
      return;
    }

    require_once HAG_PATH . 'includes/class-loader.php';
    (new HAG_Loader())->init();
  }
}

function HAG() { return HypeAuto_Giveaway::instance(); }
HAG();
