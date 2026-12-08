(function () {
    const prepareFormForSubmit = (form) => {
        if (!form || !form.classList || !form.classList.contains('acf-form')) {
            return;
        }

        const changed = form.querySelector('[name="_acf_changed"]');
        if (changed) {
            changed.value = '1';
        }

        form.querySelectorAll('[name*="[acfcloneindex]"]').forEach((el) => {
            el.disabled = true;
        });

        form.querySelectorAll('input[type="hidden"]').forEach((placeholder) => {
            const name = placeholder.getAttribute('name') || '';
            if (!name.startsWith('acf[') || (name.match(/\[/g) || []).length !== 1) {
                return;
            }
            const rowPrefix = name.slice(0, -1) + '[';
            const hasRows = Array.prototype.some.call(form.querySelectorAll('[name]'), (el) => {
                if (el === placeholder) {
                    return false;
                }
                const n = el.getAttribute('name') || '';
                return n.startsWith(rowPrefix) && n.indexOf('[acfcloneindex]') === -1 && !el.disabled;
            });
            if (hasRows) {
                placeholder.disabled = true;
            }
        });
    };

    const boot = () => {
        const modals = document.querySelectorAll('.admin_D_edit__modal');

        const openModal = (modal) => {
            modal.hidden = false;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('admin_D_edit-open');

            window.requestAnimationFrame(() => {
                if (!window.acf || !window.jQuery) {
                    return;
                }
                const $modal = window.jQuery(modal);
                if (!modal.dataset.acfReady) {
                    window.acf.doAction('append', $modal);
                    modal.dataset.acfReady = '1';
                }
                // 关联字段在 hidden 弹窗里等不到 onceInView，打开后再触发一次加载。
                $modal.find('.acf-field-relationship:visible').trigger('mouseover');
            });
        };

        const closeModal = (modal) => {
            modal.classList.remove('is-open');
            modal.hidden = true;
            modal.setAttribute('aria-hidden', 'true');
            if (!document.querySelector('.admin_D_edit__modal.is-open')) {
                document.body.classList.remove('admin_D_edit-open');
            }
        };

        const placeButton = (button) => {
            const parent = button.parentElement;
            if (!parent) {
                return;
            }
            if (getComputedStyle(parent).position === 'static') {
                parent.style.position = 'relative';
            }

            button.style.top = '';
            const bar = document.getElementById('wpadminbar');
            if (!bar) {
                return;
            }
            const parentTop = parent.getBoundingClientRect().top;
            const barHeight = bar.offsetHeight;
            if (parentTop < barHeight && parentTop > -button.offsetHeight) {
                button.style.top = Math.ceil(barHeight - parentTop + 8) + 'px';
            }
        };

        modals.forEach((modal) => {
            if (modal.parentNode !== document.body) {
                document.body.appendChild(modal);
            }
            modal.addEventListener('click', (event) => {
                if (event.target === modal || event.target.closest('.admin_D_edit__close')) {
                    closeModal(modal);
                }
            });
            const form = modal.querySelector('form.acf-form');
            if (form) {
                form.addEventListener('submit', () => {
                    prepareFormForSubmit(form);
                });
            }
        });

        document.addEventListener('submit', (event) => {
            prepareFormForSubmit(event.target);
        }, true);

        document.querySelectorAll('button.admin_D_edit').forEach(placeButton);

        document.addEventListener('click', (event) => {
            const button = event.target.closest('button.admin_D_edit');
            if (!button) {
                return;
            }
            event.preventDefault();
            const modal = document.getElementById(button.getAttribute('data-modal'));
            if (modal) {
                openModal(modal);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') {
                return;
            }
            document.querySelectorAll('.admin_D_edit__modal.is-open').forEach(closeModal);
        });

        window.addEventListener('resize', () => {
            document.querySelectorAll('button.admin_D_edit').forEach(placeButton);
        });
        window.addEventListener('scroll', () => {
            document.querySelectorAll('button.admin_D_edit').forEach(placeButton);
        }, { passive: true });

        if (location.hash) {
            const hash = decodeURIComponent(location.hash.substring(1));
            const modalTarget = document.querySelector('[data-modal="' + hash + '"]');
            if (modalTarget) {
                modalTarget.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
