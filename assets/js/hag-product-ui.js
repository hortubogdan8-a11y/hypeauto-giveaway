(function () {

  /* =====================================================
     COUNTDOWN – EXACT CE AVEAI (NEATINS)
     ===================================================== */
  function pad2(n) {
    n = parseInt(n, 10);
    if (isNaN(n) || n < 0) n = 0;
    return n < 10 ? "0" + n : "" + n;
  }

  function renderCountdown(card) {
    var endTs = parseInt(card.getAttribute("data-end-ts") || "0", 10);
    var status = (card.getAttribute("data-status") || "").toLowerCase();

    var elDays = card.querySelector('[data-unit="days"]');
    var elHours = card.querySelector('[data-unit="hours"]');
    var elMinutes = card.querySelector('[data-unit="minutes"]');
    var elSeconds = card.querySelector('[data-unit="seconds"]');

    function setAll(d, h, m, s) {
      if (elDays) elDays.textContent = String(d);
      if (elHours) elHours.textContent = pad2(h);
      if (elMinutes) elMinutes.textContent = pad2(m);
      if (elSeconds) elSeconds.textContent = pad2(s);
    }

    if (!endTs) {
      setAll(0, 0, 0, 0);
      return;
    }

    function tick() {
      var now = Math.floor(Date.now() / 1000);
      var diff = endTs - now;

      if (status === "ended" || diff <= 0) {
        setAll(0, 0, 0, 0);
        return;
      }

      var days = Math.floor(diff / 86400);
      diff %= 86400;
      var hours = Math.floor(diff / 3600);
      diff %= 3600;
      var minutes = Math.floor(diff / 60);
      var seconds = diff % 60;

      setAll(days, hours, minutes, seconds);
    }

    tick();
    setInterval(tick, 1000);
  }

  /* =====================================================
     SLIDER + PARTICIPĂ (NOU)
     ===================================================== */
  function initTicketUI() {

    var ui = document.querySelector('.hag-ticket-ui');
    if (!ui) return;

    var slider   = ui.querySelector('.hag-ticket-slider');
    var fill     = ui.querySelector('.hag-ticket-fill');
    var tooltip  = ui.querySelector('.hag-ticket-tooltip');
    var tooltipV = ui.querySelector('.hag-ticket-tooltip-val');
    var minus    = ui.querySelector('.hag-ticket-minus');
    var plus     = ui.querySelector('.hag-ticket-plus');
    var btn      = ui.querySelector('.hag-participate-btn');

    var form = document.querySelector('form.cart');
    if (!form) return;

    var qtyInput = form.querySelector('input.qty');
    var submitBtn = form.querySelector('button.single_add_to_cart_button');
    if (!qtyInput || !submitBtn) return;

    var max = parseInt(ui.getAttribute('data-max') || '1', 10);
    var price = parseFloat(ui.getAttribute('data-price') || '0');
    var currency = ui.getAttribute('data-currency') || '';

    if (max < 1) max = 1;
    slider.max = max;

    function updateUI(val) {
      val = parseInt(val, 10);
      if (isNaN(val) || val < 1) val = 1;
      if (val > max) val = max;

      // qty Woo
      qtyInput.value = val;
      qtyInput.dispatchEvent(new Event('change', { bubbles: true }));

      // slider
      slider.value = val;

      // fill %
      var pct = ((val - 1) / (max - 1)) * 100;
      if (!isFinite(pct)) pct = 0;
      fill.style.width = pct + '%';

      // tooltip
      var sliderWidth = slider.offsetWidth;
      var left = (pct / 100) * sliderWidth;
      tooltip.style.left = left + 'px';
      tooltipV.textContent = val;

      // button text
      var total = price * val;
      btn.querySelector('.hag-participate-total').textContent =
        total.toFixed(2) + ' ' + currency;
    }

    // init
    updateUI(1);

    slider.addEventListener('input', function () {
      updateUI(this.value);
    });

    minus.addEventListener('click', function () {
      updateUI(parseInt(slider.value, 10) - 1);
    });

    plus.addEventListener('click', function () {
      updateUI(parseInt(slider.value, 10) + 1);
    });

    // submit Woo form
    btn.addEventListener('click', function () {
      submitBtn.click();
    });
  }

  /* =====================================================
     INIT
     ===================================================== */
  document.addEventListener("DOMContentLoaded", function () {

    // Countdown
    var cards = document.querySelectorAll(".hag-countdown-card[data-end-ts]");
    if (cards && cards.length) {
      cards.forEach(renderCountdown);
    }

    // Slider + Participate
    initTicketUI();
  });

})();