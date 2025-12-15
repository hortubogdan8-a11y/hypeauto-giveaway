<?php
if (!defined('ABSPATH')) exit;

final class HAG_Email {

  public function init(): void {
    // Trimitem email imediat după ce biletele sunt generate
    add_action('hag_tickets_generated', [$this, 'send_tickets_email'], 10, 2);
  }

  /**
   * Trimite email cu biletele câștigate
   */
  public function send_tickets_email(int $order_id, array $payload): void {

    $order = wc_get_order($order_id);
    if (!$order) return;

    $to = $order->get_billing_email();
    if (!$to) return;

    $subject = sprintf(
      '🎟 Your HypeAuto Tickets – Order #%s',
      $order->get_order_number()
    );

    $lines = [];

    $lines[] = 'Hi ' . $order->get_billing_first_name() . ',';
    $lines[] = '';
    $lines[] = 'Thank you for entering our competition.';
    $lines[] = 'Here are your ticket numbers:';
    $lines[] = '';

    foreach ($payload as $product_id => $tickets) {
      $product = wc_get_product((int)$product_id);
      $title = $product ? $product->get_name() : 'Giveaway #' . (int)$product_id;

      $lines[] = '— ' . $title;
      $lines[] = implode(', ', array_map('strval', $tickets));
      $lines[] = '';
    }

    $lines[] = 'You can view all your tickets anytime in:';
    $lines[] = 'My Account → My Tickets';
    $lines[] = '';
    $lines[] = 'Good luck!';
    $lines[] = 'HypeAuto';

    $message = implode("\n", $lines);

    // WooCommerce / WordPress mail headers
    $headers = [
      'Content-Type: text/plain; charset=UTF-8'
    ];

    wp_mail($to, $subject, $message, $headers);
  }
}
