<?php
if (!defined('ABSPATH')) exit;

final class HAG_Loader {

  public function init(): void {

    /**
     * ======================
     * CORE (site logic)
     * ======================
     */
    require_once HAG_PATH . 'includes/core/class-db.php';
    require_once HAG_PATH . 'includes/core/class-tickets.php';
    require_once HAG_PATH . 'includes/core/class-email.php';
    require_once HAG_PATH . 'includes/core/class-myaccount.php';
    require_once HAG_PATH . 'includes/core/class-quiz.php';
    require_once HAG_PATH . 'includes/core/class-entry-list.php';
    require_once HAG_PATH . 'includes/core/class-postal.php';
    require_once HAG_PATH . 'includes/core/class-countdown.php';
    require_once HAG_PATH . 'includes/core/class-instantwin-engine.php';

    (new HAG_Tickets())->init();
    (new HAG_Email())->init();
    (new HAG_MyAccount())->init();
    (new HAG_Quiz())->init();
    (new HAG_Entry_List())->init();
    (new HAG_Postal())->init();
    (new HAG_Countdown())->init();
    (new HAG_InstantWin_Engine())->init();
        /**
     * ======================
     * ADMIN
     * ======================
     */
    if (is_admin()) {

      require_once HAG_PATH . 'includes/admin/class-admin.php';
      require_once HAG_PATH . 'includes/admin/class-quiz-metabox.php';
      require_once HAG_PATH . 'includes/admin/class-countdown-metabox.php';
      require_once HAG_PATH . 'includes/admin/class-instantwin-admin.php';
      require_once HAG_PATH . 'includes/admin/class-instantwin-history.php';
      require_once HAG_PATH . 'includes/admin/class-instantwin-metabox.php';

     
      (new HAG_Admin())->init();
      (new HAG_Quiz_Metabox())->init();
      (new HAG_Countdown_Metabox())->init();
      (new HAG_InstantWin_Admin())->init();
      (new HAG_InstantWin_History())->init();
      (new HAG_InstantWin_Metabox())->init();
       }

    /**
     * ======================
     * FRONTEND
     * ======================
     */
    require_once HAG_PATH . 'includes/frontend/class-frontend.php';
    require_once HAG_PATH . 'includes/frontend/class-postal-popup.php';
    require_once HAG_PATH . 'includes/frontend/class-instantwin-popup.php';
    require_once HAG_PATH . 'includes/frontend/class-instantwin-tab.php';
   
    (new HAG_Frontend())->init();
    (new HAG_Postal_Popup())->init();
    (new HAG_InstantWin_Popup())->init();
    (new HAG_InstantWin_Tab())->init();
  }
}