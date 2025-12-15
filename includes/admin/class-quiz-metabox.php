<?php
if (!defined('ABSPATH')) exit;

final class HAG_Quiz_Metabox {

  public function init(): void {
    add_action('add_meta_boxes', [$this, 'register']);
    add_action('save_post_product', [$this, 'save'], 10, 2);
  }

  public function register(): void {
    add_meta_box(
      'hag_quiz_box',
      'Giveaway Quiz',
      [$this, 'render'],
      'product',
      'normal',
      'default'
    );
  }

  public function render($post): void {

    wp_nonce_field('hag_quiz_save', 'hag_quiz_nonce');

    $enabled  = get_post_meta($post->ID, '_hag_quiz_enabled', true);
    $question = get_post_meta($post->ID, '_hag_quiz_question', true);
    $answers  = get_post_meta($post->ID, '_hag_quiz_answers', true);
    $correct  = get_post_meta($post->ID, '_hag_quiz_correct_answer', true);

    $answers = is_array($answers) ? $answers : [];

    for ($i = 0; $i < 4; $i++) {
      $answers[$i] = $answers[$i] ?? '';
    }
    ?>

    <p>
      <label>
        <input type="checkbox" name="hag_quiz_enabled" value="yes" <?php checked($enabled, 'yes'); ?>>
        <strong>Enable Quiz for this Giveaway</strong>
      </label>
    </p>

    <p>
      <label><strong>Question</strong></label><br>
      <input type="text" name="hag_quiz_question" value="<?php echo esc_attr($question); ?>" style="width:100%;">
    </p>

    <table class="widefat striped">
      <thead>
        <tr>
          <th>Correct</th>
          <th>Answer</th>
        </tr>
      </thead>
      <tbody>
        <?php for ($i = 0; $i < 4; $i++): ?>
          <tr>
            <td style="width:80px;text-align:center;">
              <input type="radio" name="hag_quiz_correct" value="<?php echo $i; ?>" <?php checked((string)$correct, (string)$i); ?>>
            </td>
            <td>
              <input
                type="text"
                name="hag_quiz_answers[]"
                value="<?php echo esc_attr($answers[$i]); ?>"
                style="width:100%;"
                placeholder="Answer <?php echo $i + 1; ?>"
              >
            </td>
          </tr>
        <?php endfor; ?>
      </tbody>
    </table>

    <p style="margin-top:8px;color:#666;font-size:12px;">
      Users must select the correct answer to add tickets to cart.
    </p>
    <?php
  }

  public function save(int $post_id, $post): void {

    if (!isset($_POST['hag_quiz_nonce']) || !wp_verify_nonce($_POST['hag_quiz_nonce'], 'hag_quiz_save')) {
      return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_product', $post_id)) return;

    // Enabled
    if (isset($_POST['hag_quiz_enabled'])) {
      update_post_meta($post_id, '_hag_quiz_enabled', 'yes');
    } else {
      delete_post_meta($post_id, '_hag_quiz_enabled');
    }

    // Question
    update_post_meta(
      $post_id,
      '_hag_quiz_question',
      sanitize_text_field($_POST['hag_quiz_question'] ?? '')
    );

    // Answers (array)
    $answers = array_map(
      'sanitize_text_field',
      $_POST['hag_quiz_answers'] ?? []
    );

    update_post_meta($post_id, '_hag_quiz_answers', $answers);

    // Correct index (0–3)
    update_post_meta(
      $post_id,
      '_hag_quiz_correct_answer',
      sanitize_text_field($_POST['hag_quiz_correct'] ?? '')
    );
  }
}
