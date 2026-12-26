/**
 * VinFast Minh Ngân Phú Thọ — Auto-Load Promo Popup & Lead Form Handler
 * Shows promo popup on page load, automatically closes after 15s if untouched.
 */
(function() {
  'use strict';

  var autoCloseTimer = null;
  var userInteracted = false;

  function getModalElement(id) {
    if (id) {
      var el = document.getElementById(id);
      if (el) return el;
    }
    return document.getElementById('vfQuoteModal') || 
           document.getElementById('modal-laythu') || 
           document.querySelector('.vf-modal-overlay') || 
           document.querySelector('.vf-modal');
  }

  function updatePromoBadges() {
    var now = new Date();
    var currentMonth = now.getMonth() + 1;
    var currentYear = now.getFullYear();
    var monthYearStr = currentMonth + '/' + currentYear;

    var badges = document.querySelectorAll('.vf-modal-badge, [data-promo-badge]');
    badges.forEach(function(badge) {
      badge.textContent = '⚡ ƯU ĐÃI THÁNG ' + monthYearStr;
    });
  }

  window.vfOpenModal = function(id) {
    updatePromoBadges();
    var m = getModalElement(id);
    if (m) {
      m.classList.add('open');
      m.classList.add('active');
      m.classList.add('is-open');
      m.style.setProperty('display', 'flex', 'important');
      m.style.setProperty('opacity', '1', 'important');
      m.style.setProperty('visibility', 'visible', 'important');
      document.body.style.overflow = 'hidden';
    }
  };

  window.vfCloseModal = function(id) {
    if (autoCloseTimer) {
      clearTimeout(autoCloseTimer);
      autoCloseTimer = null;
    }
    var modals = document.querySelectorAll('#vfQuoteModal, #modal-laythu, .vf-modal-overlay, .vf-modal');
    modals.forEach(function(m) {
      m.classList.remove('open');
      m.classList.remove('active');
      m.classList.remove('is-open');
      m.style.setProperty('display', 'none', 'important');
      m.style.setProperty('opacity', '0', 'important');
      m.style.setProperty('visibility', 'hidden', 'important');
    });
    document.body.style.overflow = '';
  };

  window.vfCloseQuoteModal = function() {
    window.vfCloseModal();
  };

  function normalizeVehicleReference(value) {
    return String(value || '').toLowerCase().normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]/g, '')
      .replace(/^vinfast/, '').replace(/theallnew$/, 'allnew');
  }

  window.vfSelectLeadVehicle = function(select, requested) {
    var reference = normalizeVehicleReference(requested);
    if (!select || !reference) return;

    var cars = window.vfLeadVehicles || {};
    var match = Array.from(select.options).find(function(option) {
      var car = cars[option.value];
      if (!car) return false;

      var slug = normalizeVehicleReference(car.slug);
      return [normalizeVehicleReference(option.value), normalizeVehicleReference(car.name), slug,
        slug.replace(/green$/, ''), slug.replace(/^vfmpv/, 'mpv')].indexOf(reference) !== -1;
    });
    if (match) {
      select.value = match.value;
      select.dispatchEvent(new Event('change', { bubbles: true }));
    }
  };

  window.vfOpenQuoteModal = function(carName) {
    var modal = getModalElement('vfQuoteModal');
    window.vfOpenModal('vfQuoteModal');
    if (modal && carName) {
      window.vfSelectLeadVehicle(modal.querySelector('.vf-lead-car-model'), carName);
    }
  };

  function initLeadVehicleControls() {
    var quote = document.getElementById('vfQuoteModal');
    var select = quote && quote.querySelector('.vf-lead-car-model');
    var image = quote && quote.querySelector('.vf-modal-car-img');
    if (select && image) {
      var originalImage = image.getAttribute('src');
      var originalAlt = image.alt;
      function updateQuoteImage() {
        var car = (window.vfLeadVehicles || {})[select.value];
        image.hidden = Boolean(car && !car.image);
        if (car && car.image) {
          image.src = car.image;
          image.alt = car.name;
        } else if (!car && originalImage) {
          image.src = originalImage;
          image.alt = originalAlt;
        }
      }
      select.addEventListener('change', updateQuoteImage);
      select.form.addEventListener('reset', function() { setTimeout(updateQuoteImage, 0); });
      updateQuoteImage();
    }
    document.querySelectorAll('[data-vf-lead-selection]').forEach(function(block) {
      window.vfSelectLeadVehicle(block.querySelector('.vf-lead-car-model'), block.dataset.vfLeadSelection);
    });
  }

  window.vfToggleSubmenu = function(btn) {
    if (!btn) return;
    var parentLi = btn.closest('li');
    if (parentLi) {
      parentLi.classList.toggle('active');
    }
  };

  // Close modal on escape key
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      window.vfCloseQuoteModal();
    }
  });

  // Bind interactive modal buttons
  function initAutoPopup() {
    var m = getModalElement();
    if (!m) return;

    // Không tự ý bung modal đè màn hình khi vừa mở web
    // Chỉ kích hoạt listener cho các input khi modal được người dùng chủ động mở
    function markInteracted() {
      if (!userInteracted) {
        userInteracted = true;
        if (autoCloseTimer) {
          clearTimeout(autoCloseTimer);
          autoCloseTimer = null;
        }
      }
    }

    var inputs = m.querySelectorAll('input, select, textarea, button, form');
    inputs.forEach(function(input) {
      input.addEventListener('focus', markInteracted);
      input.addEventListener('input', markInteracted);
      input.addEventListener('change', markInteracted);
      input.addEventListener('keydown', markInteracted);
      input.addEventListener('click', markInteracted);
    });
  }

  // Execute immediately upon script parse
  updatePromoBadges();

  if (document.readyState === 'complete' || document.readyState === 'interactive') {
    updatePromoBadges();
    initLeadVehicleControls();
    setTimeout(initAutoPopup, 400);
  } else {
    document.addEventListener('DOMContentLoaded', function() {
      updatePromoBadges();
      initLeadVehicleControls();
      setTimeout(initAutoPopup, 400);
    });
  }
  window.addEventListener('load', updatePromoBadges);

})();
