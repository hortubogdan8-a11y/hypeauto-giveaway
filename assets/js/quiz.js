document.addEventListener('DOMContentLoaded', function () {

  const cards = document.querySelectorAll('.hag-quiz-card');

  cards.forEach(card => {
    card.addEventListener('click', () => {

      // clear previous
      cards.forEach(c => {
        c.classList.remove('selected', 'wrong', 'correct');
      });

      card.classList.add('selected');

      const input = card.querySelector('input');
      input.checked = true;
    });
  });

});
document.addEventListener('DOMContentLoaded', function () {

  const notice = document.querySelector('.woocommerce-error');
  if (!notice) return;

  const checked = document.querySelector('.hag-quiz-card input:checked');
  if (!checked) return;

  const card = checked.closest('.hag-quiz-card');
  card.classList.add('wrong');
});