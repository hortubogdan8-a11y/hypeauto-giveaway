<?php
if (!defined('ABSPATH')) exit;

final class HAG_Quiz {

  public function init(): void {
    // NU mai agățăm render aici (frontend controlează poziția)
    add_filter('woocommerce_add_to_cart_validation', [$this, 'validate_quiz'], 10, 3);
  }

  /**
   * Obține quiz-ul normalizat (compatibil vechi + nou)
   */
  public static function get_quiz(int $product_id): array {

    $quiz_enabled = get_post_meta($product_id, '_hag_quiz_enabled', true);
    $question     = get_post_meta($product_id, '_hag_quiz_question', true);
    $answers_raw  = get_post_meta($product_id, '_hag_quiz_answers', true);

    // Normalizare answers
    if (is_array($answers_raw)) {
      $answers = array_values(
        array_filter($answers_raw, fn($a) => trim($a) !== '')
      );
    } elseif (is_string($answers_raw)) {
      $answers = array_values(
        array_filter(explode("\n", $answers_raw), fn($a) => trim($a) !== '')
      );
    } else {
      $answers = [];
    }

    return [
      'enabled'  => $quiz_enabled === 'yes',
      'question' => $question ?: '',
      'answers'  => $answers,
    ];
  }

  /**
   * Afișează quiz-ul pe single product
   */
  public function render_quiz(): void {
    if (!is_product()) return;

    global $product;
    if (!$product) return;

    $product_id = (int) $product->get_id();
    $quiz = self::get_quiz($product_id);

    if (!$quiz['enabled'] || empty($quiz['answers'])) return;

    echo '<div class="hag-quiz">';
echo '<strong class="hag-quiz-title">Question</strong>';
echo '<div class="hag-quiz-question">' . esc_html($quiz['question']) . '</div>';

echo '<div class="hag-quiz-answers">';

foreach ($quiz['answers'] as $ans) {
  echo '<label class="hag-quiz-card">';
  echo '<input type="radio" name="hag_quiz_answer" value="' . esc_attr($ans) . '" required>';
  echo '<span>' . esc_html($ans) . '</span>';
  echo '</label>';
}

echo '</div>';
echo '<small class="hag-quiz-note">You must answer correctly to enter.</small>';
echo '</div>';
  }

  /**
   * Validează răspunsul la Add to Cart
   */
  public function validate_quiz(bool $passed, int $product_id, int $quantity): bool {

    $quiz = self::get_quiz($product_id);
    if (!$quiz['enabled']) return $passed;

    $answer = isset($_POST['hag_quiz_answer'])
      ? sanitize_text_field($_POST['hag_quiz_answer'])
      : '';

    if ($answer === '' || !self::is_correct($product_id, $answer)) {
      wc_add_notice(
        'Wrong answer to the competition question. Please try again.',
        'error'
      );
      return false;
    }

    return $passed;
  }
  /**
   * Verifică dacă răspunsul este corect
   */
  public static function is_correct(int $product_id, string $answer): bool {

    $correct_index = get_post_meta($product_id, '_hag_quiz_correct_answer', true);
    $answers = get_post_meta($product_id, '_hag_quiz_answers', true);

    if (!is_array($answers) || $correct_index === '') {
      return false;
    }

    if (!isset($answers[(int)$correct_index])) {
      return false;
    }

    $correct_answer = $answers[(int)$correct_index];

    return strtolower(trim($answer)) === strtolower(trim($correct_answer));
  }
}
