'use strict';

(() => {
  const byId = id => document.getElementById(id);
  const form = byId('vfDepositForm');
  const data = byId('vfDepositData');
  if (!form || !data) return;

  const catalogue = JSON.parse(data.textContent);
  const model = byId('selectCarModel');
  const variant = byId('selectCarVariant');
  const color = byId('selectCarColor');
  const battery = byId('selectBattery');
  const swatches = byId('vfDepositSwatches');
  const image = byId('vfDepCarImg');
  const button = byId('btnSubmitDeposit');
  const feedback = byId('vfDepositFeedback');
  const sticky = byId('vfMobileStickyBar');
  const preview = byId('vfDepPreviewCard');
  let sending = false;

  const normalize = value => String(value ?? '').toLowerCase().normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/[^a-z0-9]/g, '')
    .replace(/^vinfast/, '').replace(/theallnew$/, 'allnew');

  function matchingKey(records, value) {
    const reference = normalize(value);
    if (!reference) return '';
    return Object.keys(records).find(key => {
      const record = records[key];
      return [key, record.slug, record.name].some(candidate => normalize(candidate) === reference);
    }) ?? '';
  }

  function populate(select, records, placeholder) {
    const options = [new Option(placeholder, '')];
    for (const [key, record] of Object.entries(records)) {
      options.push(new Option(record.name, key));
    }
    select.replaceChildren(...options);
    select.disabled = options.length === 1;
  }

  function render() {
    const car = catalogue[model.value];
    const selection = car?.variants[variant.value];
    const chosenColor = car?.colors[color.value];
    const title = car?.name ?? 'Danh mục xe đang cập nhật';
    const amount = car?.deposit ?? 'Liên hệ xác nhận';
    const cover = chosenColor?.image || car?.image;

    byId('vfDepCarName').textContent = title;
    byId('vfDepCarSub').textContent = car?.description ?? '';
    byId('vfDepCarStatus').textContent = car?.status ?? '';
    byId('vfDepAmountDisplay').textContent = amount;
    byId('chipVersion').textContent = selection?.name ?? 'Chưa chọn';
    byId('chipColor').textContent = chosenColor?.name ?? 'Chưa chọn';
    byId('chipBattery').textContent = battery.selectedOptions[0].textContent;
    byId('msbCarName').textContent = title;
    byId('msbDepositAmount').textContent = amount;

    byId('vfDepImageWrap').hidden = !cover;
    image.alt = chosenColor && chosenColor.image ? title + ' - ' + chosenColor.name : title;
    if (cover) {
      if (image.getAttribute('src') !== cover) image.src = cover;
    } else {
      image.removeAttribute('src');
    }
    swatches.querySelectorAll('button').forEach(swatch => {
      const active = swatch.dataset.color === color.value;
      swatch.classList.toggle('active', active);
      swatch.setAttribute('aria-pressed', String(active));
    });
    button.disabled = sending || !selection;
  }

  function selectModel(versionReference, colorReference) {
    const car = catalogue[model.value];
    const versions = car?.variants ?? {};
    const colors = car?.colors ?? {};
    const ids = Object.keys(versions);
    populate(variant, versions, ids.length ? 'Chọn phiên bản' : 'Chưa có phiên bản');
    populate(color, colors, Object.keys(colors).length ? 'Chưa chọn màu' : 'Liên hệ chọn màu');
    variant.value = matchingKey(versions, versionReference) || (ids.length === 1 ? ids[0] : '');
    color.value = matchingKey(colors, colorReference);
    byId('vfDepositVariantHelp').hidden = ids.length > 0;

    swatches.replaceChildren();
    for (const [key, option] of Object.entries(colors)) {
      if (!option.hex) continue;
      const swatch = document.createElement('button');
      swatch.type = 'button';
      swatch.className = 'vf-swatch-btn';
      swatch.dataset.color = key;
      swatch.style.backgroundColor = option.hex;
      swatch.title = option.name;
      swatch.setAttribute('aria-label', option.name);
      swatch.addEventListener('click', () => {
        color.value = key;
        render();
      });
      swatches.append(swatch);
    }
    swatches.hidden = !swatches.childElementCount;
    render();
  }

  function showFeedback(message, state) {
    feedback.textContent = message;
    feedback.dataset.state = state;
    feedback.hidden = false;
    feedback.focus();
  }

  const params = new URLSearchParams(window.location.search);
  const requested = params.get('car') || params.get('model');
  const selected = matchingKey(catalogue, requested);
  if (selected) model.value = selected;
  const requestedBattery = normalize(params.get('battery') || params.get('pin'));
  if (requestedBattery.startsWith('mua') || requestedBattery === 'dut') battery.value = 'mua';
  selectModel(selected ? (params.get('ver') || params.get('version')) : '', selected ? params.get('color') : '');

  model.addEventListener('change', () => {
    feedback.hidden = true;
    selectModel();
  });
  [variant, color, battery].forEach(control => control.addEventListener('change', render));

  window.addEventListener('scroll', () => {
    const beyondPreview = preview.getBoundingClientRect().bottom < 50;
    const beforeSubmit = button.getBoundingClientRect().top > window.innerHeight - 52;
    sticky.classList.toggle('visible', beyondPreview && beforeSubmit);
  }, { passive: true });

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (sending || button.disabled) return;

    sending = true;
    feedback.hidden = true;
    button.disabled = true;
    form.setAttribute('aria-busy', 'true');
    const label = button.querySelector('span');
    const original = label.textContent;
    label.textContent = 'Đang gửi yêu cầu…';

    try {
      const response = await fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form) });
      const payload = await response.json();
      if (!response.ok || payload.success !== true) {
        showFeedback(payload?.data?.message ?? 'Chưa gửi được yêu cầu. Vui lòng thử lại.', 'error');
        return;
      }
      ['custName', 'custPhone', 'custEmail', 'inputLocation', 'custNote'].forEach(id => { byId(id).value = ''; });
      showFeedback(payload.data.message, 'success');
    } catch {
      showFeedback('Chưa gửi được yêu cầu. Vui lòng thử lại.', 'error');
    } finally {
      sending = false;
      form.removeAttribute('aria-busy');
      label.textContent = original;
      render();
    }
  });
})();
