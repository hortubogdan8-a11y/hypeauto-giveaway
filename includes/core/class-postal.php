<?php
if (!defined('ABSPATH')) exit;

final class HAG_Postal {

  public function init(): void {
    // doar backend, nimic frontend aici
  }

  /**
   * Creează o intrare FREE POSTAL (manual, din admin).
   * - validează quiz
   * - alocă bilet random din același pool
   * - nu creează comandă
   */
  public static function create_postal_entry(
    int $product_id,
    string $full_name,
    string $answer_text,
    ?string $email = null
  ): array {

    // Validare produs
    $product = wc_get_product($product_id);
    if (!$product || !$product->managing_stock()) {
      return [
        'ok' => false,
        'message' => 'Invalid giveaway product.'
      ];
    }

    // Validare quiz (dacă există)
    if (class_exists('HAG_Quiz')) {
      $quiz = HAG_Quiz::get_quiz($product_id);
      if (!empty($quiz['enabled']) && !HAG_Quiz::is_correct($product_id, $answer_text)) {
        return [
          'ok' => false,
          'message' => 'Wrong answer.'
        ];
      }
    }

    // Alocare bilet random
    $tickets = new HAG_Tickets();
    $max = $tickets->get_or_set_initial_total($product_id);

    $allocated = $tickets->allocate_random_tickets(
      product_id: $product_id,
      order_id: 0,
      user_id: 0,
      count: 1,
      max: $max,
      source: 'postal'
    );

    if (empty($allocated)) {
      return [
        'ok' => false,
        'message' => 'No tickets available.'
      ];
    }

    $ticket_number = (int)$allocated[0];

    // Salvăm detaliile poștale
    global $wpdb;
    $table = HAG_DB::postal_table();

    $wpdb->insert(
      $table,
      [
        'product_id'    => $product_id,
        'ticket_number' => $ticket_number,
        'full_name'     => $full_name,
        'email'         => $email,
        'answer_text'   => $answer_text,
        'created_at'    => current_time('mysql'),
        'status'        => 'active',
      ],
      [
        '%d', '%d', '%s', '%s', '%s', '%s', '%s'
      ]
    );

    return [
      'ok'     => true,
      'ticket' => $ticket_number,
    ];
  }
}
