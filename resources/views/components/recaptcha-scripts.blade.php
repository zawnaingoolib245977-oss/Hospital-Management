@if ($siteKey = config('services.recaptcha.site_key'))
    <script src="https://www.google.com/recaptcha/api.js?render={{ urlencode($siteKey) }}"></script>
    <script>
        (() => {
            const siteKey = @json($siteKey);

            window.zenvoraRecaptchaToken = async (action) => {
                await new Promise((resolve) => window.grecaptcha.ready(resolve));

                return window.grecaptcha.execute(siteKey, { action });
            };

            document.addEventListener('submit', async (event) => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || !form.dataset.recaptchaAction) return;

                const validationEvent = new Event('recaptcha:before-submit', { cancelable: true });
                if (!form.dispatchEvent(validationEvent)) {
                    event.preventDefault();
                    return;
                }

                event.preventDefault();
                if (form.dataset.recaptchaBusy === 'true') return;

                form.dataset.recaptchaBusy = 'true';
                const button = form.querySelector('[type="submit"]');
                if (button) {
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                }

                try {
                    const token = await window.zenvoraRecaptchaToken(form.dataset.recaptchaAction);
                    let input = form.querySelector('[name="recaptcha_token"]');

                    if (!input) {
                        input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'recaptcha_token';
                        form.append(input);
                    }

                    input.value = token;

                    const finalValidationEvent = new Event('recaptcha:before-submit', { cancelable: true });
                    if (!form.dispatchEvent(finalValidationEvent)) {
                        delete form.dataset.recaptchaBusy;
                        if (button) {
                            button.disabled = false;
                            button.removeAttribute('aria-busy');
                        }
                        return;
                    }

                    HTMLFormElement.prototype.submit.call(form);
                } catch (error) {
                    delete form.dataset.recaptchaBusy;
                    if (button) {
                        button.disabled = false;
                        button.removeAttribute('aria-busy');
                    }
                    alert('Security verification could not start. Please try again.');
                }
            }, true);
        })();
    </script>
@endif
