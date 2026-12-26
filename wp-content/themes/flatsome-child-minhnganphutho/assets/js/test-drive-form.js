(function () {
  const container = document.querySelector('[data-vf-test-drive-endpoint]');
  const form = container?.querySelector('form');
  const submit = form?.querySelector('[type="submit"]');
  const response = container?.querySelector('#vf-td-response');
  if (!form || !submit || !response || !window.fetch || !window.FormData) return;

  container.classList.add('vf-td-ajax');
  const fields = new Map(Array.from(form.querySelectorAll('.wpcf7-form-control-wrap[data-name]'),
    field => [field.dataset.name, field]));
  const errors = [];
  let sending = false;

  function showStatus(state, message) {
    response.dataset.state = state;
    response.textContent = message;
  }

  function clearErrors() {
    for (const { control, message, describedBy } of errors.splice(0)) {
      control.removeAttribute('aria-invalid');
      if (describedBy) {
        control.setAttribute('aria-describedby', describedBy);
      } else {
        control.removeAttribute('aria-describedby');
      }
      message.remove();
    }
  }

  function showErrors(invalidFields) {
    const messages = new Map(invalidFields.map(error => [error.field, error.message]));
    for (const [name, field] of fields) {
      const text = messages.get(name);
      const control = field.querySelector('input, select, textarea');
      if (!control || typeof text !== 'string') continue;

      const message = document.createElement('span');
      message.id = 'vf-td-error-' + name;
      message.className = 'vf-td-field-error';
      message.textContent = text;
      const describedBy = control.getAttribute('aria-describedby');
      control.setAttribute('aria-invalid', 'true');
      control.setAttribute('aria-describedby', [describedBy, message.id].filter(Boolean).join(' '));
      field.appendChild(message);
      errors.push({ control, message, describedBy });
    }
    errors[0]?.control.focus();
  }

  // Submit this form through CF7's feedback endpoint. Handle network errors in the form itself.
  form.addEventListener('submit', async event => {
    event.preventDefault();
    event.stopImmediatePropagation();
    // Flatsome turns on its own spinner on CF7 button clicks.
    form.querySelectorAll('.processing').forEach(element => element.classList.remove('processing'));
    if (sending) return;

    const data = new FormData(form);
    const headers = {};
    if (container.dataset.restNonce) headers['X-WP-Nonce'] = container.dataset.restNonce;
    clearErrors();
    sending = true;
    submit.disabled = true;
    form.setAttribute('aria-busy', 'true');
    showStatus('pending', 'Đang gửi yêu cầu…');

    try {
      const result = await fetch(container.dataset.vfTestDriveEndpoint, {
        method: 'POST',
        mode: 'same-origin',
        credentials: 'same-origin',
        body: data,
        headers,
      });
      if (!result.ok) throw new Error('Test drive request failed.');
      const feedback = await result.json();
      if (typeof feedback.message !== 'string' || !feedback.message) {
        throw new Error('Test drive response is incomplete.');
      }

      const postedHash = form.elements.namedItem('_wpcf7_posted_data_hash');
      if (postedHash && typeof feedback.posted_data_hash === 'string') {
        postedHash.value = feedback.posted_data_hash;
      }

      if (feedback.status === 'mail_sent') {
        const model = form.elements.namedItem('car-model');
        const selectedModel = model?.value;
        form.reset();
        if (model && selectedModel) model.value = selectedModel;
        showStatus('success', feedback.message);
      } else {
        showStatus('error', feedback.message);
        if (Array.isArray(feedback.invalid_fields)) showErrors(feedback.invalid_fields);
      }
    } catch {
      showStatus('error', container.dataset.requestError);
    } finally {
      form.removeAttribute('aria-busy');
      submit.disabled = false;
      sending = false;
    }
  }, true);
})();
