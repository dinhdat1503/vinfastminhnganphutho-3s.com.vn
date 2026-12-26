(() => {
    const form = document.querySelector('[data-vf-booking-form]');
    if (!form || typeof window.fetch !== 'function') {
        return;
    }

    const card = form.closest('.vf-b-card');
    const steps = Array.from(form.querySelectorAll('[data-vf-booking-step]'));
    const progress = card.querySelector('[data-vf-booking-progress]');
    const status = card.querySelector('[data-vf-booking-status]');
    const restart = card.querySelector('[data-vf-booking-restart]');
    const back = form.querySelector('[data-vf-booking-back]');
    const next = form.querySelector('[data-vf-booking-next]');
    const submit = form.querySelector('[data-vf-booking-submit]');
    const carModel = form.querySelector('#vf-b-model');
    const bookingDate = form.querySelector('#vf-b-date');
    const bookingTime = form.querySelector('#vf-b-time');
    const serviceChoices = Array.from(form.querySelectorAll('[data-vf-booking-field="services"] input'));
    const fields = Array.from(form.querySelectorAll('[data-vf-booking-field]'));
    const review = form.querySelector('[data-vf-booking-review]');
    const submitLabel = submit.textContent;
    let current = 0;
    let sending = false;

    function setStatus(message, state = '') {
        status.classList.toggle('is-success', state === 'success');
        status.classList.toggle('is-error', state === 'error');
        status.textContent = message;
    }

    function updateReview() {
        const [year, month, day] = bookingDate.value.split('-');
        review.querySelector('[data-vf-review-model]').textContent = carModel.selectedOptions[0]?.textContent ?? '';
        review.querySelector('[data-vf-review-services]').textContent = serviceChoices
            .filter((choice) => choice.checked)
            .map((choice) => choice.value)
            .join(', ');
        review.querySelector('[data-vf-review-time]').textContent =
            day && bookingTime.value
                ? bookingTime.value + ' · ' + day + '/' + month + '/' + year
                : 'Chọn ngày và giờ mong muốn';
    }

    function showStep(index, focus = true) {
        current = index;
        const final = index === steps.length - 1;

        steps.forEach((step, position) => {
            step.hidden = position !== current;
            progress.children[position].setAttribute('aria-current', position === current ? 'step' : 'false');
        });
        back.hidden = current === 0;
        next.hidden = final;
        submit.hidden = !final;
        if (final) {
            updateReview();
        }
        if (focus) {
            steps[current].querySelector('h2').focus();
        }
    }

    function firstInvalid(step) {
        serviceChoices[0].setCustomValidity(serviceChoices.some((choice) => choice.checked)
            ? '' : 'Chọn ít nhất một dịch vụ.');
        return Array.from(step.querySelectorAll('input, select, textarea')).find((input) => !input.validity.valid);
    }

    function setFieldError(field, message) {
        const hint = field.querySelector('[data-vf-booking-error]');
        hint.textContent = message;
        hint.hidden = !message;
        field.querySelectorAll('input, select, textarea').forEach((input) => {
            if (message) {
                input.setAttribute('aria-invalid', 'true');
            } else {
                input.removeAttribute('aria-invalid');
            }
        });
    }

    function nextStep() {
        const invalid = firstInvalid(steps[current]);
        if (invalid) {
            invalid.reportValidity();
            return;
        }
        setStatus('');
        showStep(current + 1);
    }

    for (const field of fields) {
        field.addEventListener('input', () => setFieldError(field, ''));
        field.addEventListener('change', () => setFieldError(field, ''));
    }

    back.addEventListener('click', () => {
        setStatus('');
        showStep(current - 1);
    });
    next.addEventListener('click', nextStep);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending) {
            return;
        }
        if (current < steps.length - 1) {
            nextStep();
            return;
        }

        for (const [index, step] of steps.entries()) {
            const invalid = firstInvalid(step);
            if (invalid) {
                showStep(index, false);
                invalid.reportValidity();
                return;
            }
        }

        sending = true;
        submit.disabled = true;
        back.disabled = true;
        submit.textContent = 'Đang gửi…';
        form.setAttribute('aria-busy', 'true');
        setStatus('Đang gửi yêu cầu…');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                body: new FormData(form),
            });
            const result = await response.json();
            if (response.ok && result.success === true) {
                form.hidden = true;
                progress.hidden = true;
                restart.hidden = false;
                setStatus(result.data.message, 'success');
                status.focus();
                return;
            }

            const data = result.data || {};
            setStatus(data.message || form.dataset.requestError, 'error');
            const invalidFields = fields.filter((field) => data.fields?.[field.dataset.vfBookingField]);
            for (const field of invalidFields) {
                setFieldError(field, data.fields[field.dataset.vfBookingField]);
            }
            if (invalidFields.length) {
                showStep(steps.indexOf(invalidFields[0].closest('[data-vf-booking-step]')), false);
                invalidFields[0].querySelector('input, select, textarea').focus();
            } else {
                status.focus();
            }
        } catch {
            setStatus(form.dataset.requestError, 'error');
            status.focus();
        } finally {
            sending = false;
            submit.disabled = false;
            back.disabled = false;
            submit.textContent = submitLabel;
            form.removeAttribute('aria-busy');
        }
    });

    const firstServerError = form.querySelector('[aria-invalid="true"]');
    progress.hidden = false;
    review.hidden = false;
    form.noValidate = true;
    showStep(firstServerError ? steps.indexOf(firstServerError.closest('[data-vf-booking-step]')) : 0, false);
})();
