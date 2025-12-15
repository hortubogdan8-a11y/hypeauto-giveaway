jQuery(document).ready(function ($) {

  console.log('POSTAL POPUP JS LOADED');

  $(document).on('click', '.hag-open-postal', function (e) {
    e.preventDefault();
    console.log('POSTAL LINK CLICKED');
    $('#hag-postal-modal').fadeIn(200);
  });

  $(document).on('click', '.hag-postal-close, .hag-postal-overlay', function () {
    $('#hag-postal-modal').fadeOut(200);
  });

});
