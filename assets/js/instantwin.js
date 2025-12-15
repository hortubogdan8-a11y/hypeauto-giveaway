document.addEventListener('DOMContentLoaded', function () {

  document.querySelectorAll('.hag-iw-header').forEach(header => {
    header.addEventListener('click', () => {

      const card = header.closest('.hag-iw-card');

      // toggle card
      card.classList.toggle('active');
    });
  });

});