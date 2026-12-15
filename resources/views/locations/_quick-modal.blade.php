<x-quick-create-modal
    id="quick-location-modal"
    :title="__('Add location')"
    :subtitle="__('Create a location without leaving this page.')"
>
    <form
        method="POST"
        action="{{ route('locations.store') }}"
        class="space-y-2.5"
        data-location-quick-create
        data-target-select="[data-location-select], [data-user-location-select]"
    >
        @csrf
        <input type="hidden" name="is_active" value="1">
        <x-form.input
            id="quick_location_name"
            name="name"
            :label="__('Location Name')"
            required
            :placeholder="__('e.g. TCB Central Depot')"
            autocomplete="off"
        />
        <x-form.input
            id="quick_location_code"
            name="code"
            :label="__('Location Code')"
            required
            :placeholder="__('e.g. LOC-CENTRAL')"
            class="uppercase"
            autocomplete="off"
        />
        <p class="ui-modal-error" data-quick-create-error hidden></p>
        <div class="form-actions !mt-1">
            <x-button type="button" variant="ghost" size="sm" data-modal-close="quick-location-modal">{{ __('Cancel') }}</x-button>
            <x-button type="submit" size="sm">
                <x-icon name="plus" :size="13" />
                {{ __('Save Location') }}
            </x-button>
        </div>
    </form>
</x-quick-create-modal>

<script>
    (() => {
        if (window.__tcbLocationQuickCreateBound) {
            return;
        }
        window.__tcbLocationQuickCreateBound = true;

        const csrfToken = () =>
            document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.querySelector('input[name="_token"]')?.value
            || '';

        const closeModal = (id) => {
            const modal = document.getElementById(id);
            if (!modal) return;
            modal.hidden = true;
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
            if (!document.querySelector('.ui-modal:not([hidden])')) {
                document.body.classList.remove('overflow-hidden');
            }
        };

        const ensureOption = (target, value, label) => {
            if (!target) return;
            const id = String(value);
            let option = [...target.options].find((item) => item.value === id);
            if (!option) {
                option = new Option(label, id, true, true);
                target.add(option);
            } else {
                option.text = label;
            }
            target.value = id;
            target.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const bindForms = () => {
            document.querySelectorAll('[data-location-quick-create]').forEach((form) => {
                if (form.dataset.bound === '1') return;
                form.dataset.bound = '1';

                form.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    event.stopPropagation();

                    if (form.dataset.submitting === '1') return;

                    const selector = form.getAttribute('data-target-select') || '[data-location-select], [data-user-location-select]';
                    const errorBox = form.querySelector('[data-quick-create-error]');
                    const submitBtn = form.querySelector('button[type="submit"]');
                    const modal = form.closest('.ui-modal');

                    if (errorBox) {
                        errorBox.hidden = true;
                        errorBox.textContent = '';
                    }

                    form.dataset.submitting = '1';
                    submitBtn?.setAttribute('disabled', 'disabled');

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrfToken(),
                            },
                            body: new FormData(form),
                            credentials: 'same-origin',
                        });

                        const payload = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            const firstError = payload?.errors
                                ? Object.values(payload.errors).flat()[0]
                                : (payload?.message || 'Unable to save.');
                            if (errorBox) {
                                errorBox.hidden = false;
                                errorBox.textContent = firstError;
                            }
                            return;
                        }

                        if (!payload.location) {
                            if (errorBox) {
                                errorBox.hidden = false;
                                errorBox.textContent = payload?.message || 'Unable to save.';
                            }
                            return;
                        }

                        const locationLabel = payload.location.code
                            ? `${payload.location.name} (${payload.location.code})`
                            : payload.location.name;

                        document.querySelectorAll(selector).forEach((target) => {
                            ensureOption(target, payload.location.id, locationLabel);
                        });

                        document.querySelectorAll('[data-location-empty-hint]').forEach((hint) => {
                            hint.hidden = true;
                        });

                        document.querySelectorAll('[data-user-form]').forEach((root) => {
                            const roleSelect = root.querySelector('[data-user-role-select]');
                            const locationSelect = root.querySelector('[data-user-location-select]');
                            let ownerRoleIds = [];
                            try {
                                ownerRoleIds = JSON.parse(root.getAttribute('data-owner-role-ids') || '[]');
                            } catch {
                                ownerRoleIds = [];
                            }
                            const isOwnerRole = ownerRoleIds.includes(String(roleSelect?.value || ''));
                            if (locationSelect && !isOwnerRole) {
                                locationSelect.required = true;
                            }
                            root.querySelector('[data-location-help-staff]')?.toggleAttribute('hidden', isOwnerRole);
                            root.querySelector('[data-location-help-owner]')?.toggleAttribute('hidden', !isOwnerRole);
                        });

                        form.reset();
                        closeModal(modal?.id || 'quick-location-modal');
                    } catch {
                        if (errorBox) {
                            errorBox.hidden = false;
                            errorBox.textContent = 'Unable to save. Please try again.';
                        }
                    } finally {
                        form.dataset.submitting = '0';
                        submitBtn?.removeAttribute('disabled');
                    }
                });
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindForms);
        } else {
            bindForms();
        }
    })();
</script>
