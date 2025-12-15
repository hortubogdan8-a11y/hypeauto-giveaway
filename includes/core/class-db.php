<?php
if (!defined('ABSPATH')) exit;

final class HAG_DB {

  /* =========================
   * TABLE NAMES
   * ========================= */
  public static function tickets_table(): string {
    global $wpdb;
    return $wpdb->prefix . 'hag_tickets';
  }

  public static function postal_table(): string {
    global $wpdb;
    return $wpdb->prefix . 'hag_postal_entries';
  }

  public static function iw_categories_table(): string {
    global $wpdb;
    return $wpdb->prefix . 'hag_instantwin_categories';
  }

  public static function iw_prizes_table(): string {
    global $wpdb;
    return $wpdb->prefix . 'hag_instantwin_prizes';
  }

  public static function iw_wins_table(): string {
    global $wpdb;
    return $wpdb->prefix . 'hag_instantwin_wins';
  }

  /* =========================
   * INSTALL (PLUGIN ACTIVATE)
   * ========================= */
  public static function install(): void {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $charset_collate = $wpdb->get_charset_collate();

    /* ======================
     * TICKETS
     * ====================== */
    dbDelta("
      CREATE TABLE " . self::tickets_table() . " (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        product_id BIGINT UNSIGNED NOT NULL,
        order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        ticket_number INT UNSIGNED NOT NULL,
        source VARCHAR(20) NOT NULL DEFAULT 'paid',
        status VARCHAR(20) NOT NULL DEFAULT 'active',
        created_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_product_ticket (product_id, ticket_number),
        KEY idx_product (product_id),
        KEY idx_order (order_id),
        KEY idx_user (user_id)
      ) $charset_collate;
    ");

    /* ======================
     * FREE POSTAL ENTRIES
     * ====================== */
    dbDelta("
      CREATE TABLE " . self::postal_table() . " (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        product_id BIGINT UNSIGNED NOT NULL,
        ticket_number INT UNSIGNED NOT NULL,
        full_name VARCHAR(190) NOT NULL,
        email VARCHAR(190),
        answer_text VARCHAR(190),
        status VARCHAR(20) NOT NULL DEFAULT 'active',
        created_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY idx_product (product_id)
      ) $charset_collate;
    ");

    /* ======================
     * INSTANT WIN CATEGORIES
     * ====================== */
    dbDelta("
      CREATE TABLE " . self::iw_categories_table() . " (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(190) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
      ) $charset_collate;
    ");

    /* ======================
     * INSTANT WIN PRIZES
     * ====================== */
    dbDelta("
      CREATE TABLE " . self::iw_prizes_table() . " (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        category_id BIGINT UNSIGNED NOT NULL,
        title VARCHAR(190) NOT NULL,
        image_id BIGINT UNSIGNED DEFAULT NULL,
        total_qty INT NOT NULL DEFAULT 0,
        remaining_qty INT NOT NULL DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_category (category_id)
      ) $charset_collate;
    ");

    /* ======================
     * INSTANT WIN HISTORY (WINS)
     * ====================== */
    dbDelta("
      CREATE TABLE " . self::iw_wins_table() . " (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        order_id BIGINT UNSIGNED NOT NULL,
        product_id BIGINT UNSIGNED NOT NULL,
        prize_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        ticket_number INT UNSIGNED DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_order (order_id),
        KEY idx_product (product_id),
        KEY idx_prize (prize_id),
        KEY idx_user (user_id)
      ) $charset_collate;
    ");
  }
}