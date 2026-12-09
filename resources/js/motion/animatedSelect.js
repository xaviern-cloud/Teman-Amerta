/**
 * Custom Animated Neo-Brutalist Select Dropdown
 * Progressively enhances native <select> elements into accessible, animated
 * custom dropdowns while keeping the underlying <select> synchronized for
 * form submissions, required validation, inline onchange handlers, and JS listeners.
 */

let openInstance = null;

function parseOptionLabel(text) {
    const clean = (text || '').trim();
    const dotIdx = clean.indexOf(' · ');
    if (dotIdx > 0) {
        return {
            main: clean.slice(0, dotIdx).trim(),
            badge: clean.slice(dotIdx + 3).trim(),
        };
    }
    const dashIdx = clean.indexOf(' — ');
    if (dashIdx > 0) {
        return {
            main: clean.slice(0, dashIdx).trim(),
            badge: clean.slice(dashIdx + 3).trim(),
        };
    }
    return { main: clean, badge: '' };
}

function createChevronSvg() {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 20 20');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('aria-hidden', 'true');
    svg.classList.add('amerta-select-chevron');
    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('d', 'M5 7.5L10 12.5L15 7.5');
    path.setAttribute('stroke', 'currentColor');
    path.setAttribute('stroke-width', '2.2');
    path.setAttribute('stroke-linecap', 'round');
    path.setAttribute('stroke-linejoin', 'round');
    svg.appendChild(path);
    return svg;
}

function createCheckSvg() {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 20 20');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('aria-hidden', 'true');
    svg.classList.add('amerta-select-check');
    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('d', 'M4.5 10.5L8.2 14.2L15.5 6.8');
    path.setAttribute('stroke', 'currentColor');
    path.setAttribute('stroke-width', '2.4');
    path.setAttribute('stroke-linecap', 'round');
    path.setAttribute('stroke-linejoin', 'round');
    svg.appendChild(path);
    return svg;
}

function enhanceSelect(select) {
    if (!(select instanceof HTMLSelectElement)) return;
    if (select.dataset.amertaSelectInit === '1') return;
    if (select.hasAttribute('data-native-select') || select.multiple) return;

    select.dataset.amertaSelectInit = '1';

    const wrap = document.createElement('div');
    wrap.className = 'amerta-select-wrap';
    const isFull =
        select.classList.contains('w-full') ||
        select.classList.contains('account-input');
    wrap.classList.add(isFull ? 'is-full' : 'is-auto');

    // Preserve margin classes from original select on wrapper
    ['mt-1', 'mt-2', 'mt-3', 'mb-1', 'mb-2'].forEach((cls) => {
        if (select.classList.contains(cls)) {
            wrap.classList.add(cls);
        }
    });

    const parent = select.parentNode;
    if (!parent) return;
    parent.insertBefore(wrap, select);
    wrap.appendChild(select);

    // Keep native select in DOM for form submission, required validation, and dataset access
    select.classList.add('amerta-select-native');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'amerta-select-trigger motion-press';
    if (select.classList.contains('text-xs') || select.classList.contains('py-1.5')) {
        trigger.classList.add('is-compact');
    }
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');

    const labelId = select.id ? `${select.id}-amerta-label` : `amerta-sel-${Math.random().toString(36).slice(2, 9)}`;
    const listboxId = `${labelId}-listbox`;
    trigger.setAttribute('aria-controls', listboxId);

    const triggerContent = document.createElement('span');
    triggerContent.className = 'amerta-select-value';

    const triggerMain = document.createElement('span');
    triggerMain.className = 'amerta-select-value-text';
    triggerContent.appendChild(triggerMain);

    const triggerBadge = document.createElement('span');
    triggerBadge.className = 'amerta-select-badge is-trigger-badge';
    triggerBadge.hidden = true;
    triggerContent.appendChild(triggerBadge);

    trigger.appendChild(triggerContent);
    trigger.appendChild(createChevronSvg());
    wrap.appendChild(trigger);

    // Link <label for="..."> clicks to trigger
    if (select.id) {
        const assocLabel = document.querySelector(`label[for="${CSS.escape(select.id)}"]`);
        if (assocLabel) {
            assocLabel.addEventListener('click', (e) => {
                e.preventDefault();
                trigger.focus();
                if (!select.disabled) open();
            });
        }
    }

    // Popover portaled to body so parent overflow-hidden never clips it
    const popover = document.createElement('div');
    popover.id = listboxId;
    popover.className = 'amerta-select-popover';
    popover.setAttribute('role', 'listbox');
    popover.hidden = true;

    let closeTimer = null;
    let isOpen = false;
    let highlightedIdx = -1;
    let optionButtons = [];

    function renderOptions() {
        popover.innerHTML = '';
        optionButtons = [];
        const options = [...select.options];
        let visualIdx = 0;

        options.forEach((opt, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'amerta-select-option';
            btn.setAttribute('role', 'option');
            btn.dataset.optionIndex = String(idx);
            btn.style.setProperty('--opt-delay', `${Math.min(visualIdx, 10) * 18}ms`);
            visualIdx += 1;

            if (opt.disabled) {
                btn.disabled = true;
                btn.classList.add('is-disabled');
            }

            const { main, badge } = parseOptionLabel(opt.textContent);
            const textWrap = document.createElement('span');
            textWrap.className = 'amerta-select-option-main';

            const mainSpan = document.createElement('span');
            mainSpan.className = 'amerta-select-option-label';
            mainSpan.textContent = main || '\u00A0';
            textWrap.appendChild(mainSpan);

            if (badge) {
                const badgeSpan = document.createElement('span');
                badgeSpan.className = 'amerta-select-badge';
                badgeSpan.textContent = badge;
                textWrap.appendChild(badgeSpan);
            }

            btn.appendChild(textWrap);
            btn.appendChild(createCheckSvg());

            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (opt.disabled) return;
                selectIndex(idx);
                close(true);
            });

            btn.addEventListener('pointerenter', () => {
                if (!opt.disabled) setHighlight(idx);
            });

            popover.appendChild(btn);
            optionButtons.push(btn);
        });
    }

    function syncFromSelect() {
        const selectedOpt = select.options[select.selectedIndex] || select.options[0];
        const { main, badge } = parseOptionLabel(selectedOpt ? selectedOpt.textContent : '');
        triggerMain.textContent = main || 'Pilih...';
        if (badge) {
            triggerBadge.textContent = badge;
            triggerBadge.hidden = false;
        } else {
            triggerBadge.hidden = true;
        }

        trigger.disabled = select.disabled;
        trigger.classList.toggle('is-disabled', select.disabled);

        optionButtons.forEach((btn, idx) => {
            const selected = idx === select.selectedIndex;
            btn.classList.toggle('is-selected', selected);
            btn.setAttribute('aria-selected', selected ? 'true' : 'false');
        });
    }

    function selectIndex(idx) {
        const changed = select.selectedIndex !== idx;
        select.selectedIndex = idx;
        syncFromSelect();
        if (changed) {
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function setHighlight(idx) {
        highlightedIdx = idx;
        optionButtons.forEach((btn, i) => {
            btn.classList.toggle('is-highlighted', i === idx);
        });
        if (optionButtons[idx]) {
            optionButtons[idx].scrollIntoView({ block: 'nearest' });
        }
    }

    function positionPopover() {
        const rect = trigger.getBoundingClientRect();
        const viewportH = window.innerHeight;
        const viewportW = window.innerWidth;
        const spaceBelow = viewportH - rect.bottom - 12;
        const spaceAbove = rect.top - 12;
        const openUpward = spaceBelow < 210 && spaceAbove > spaceBelow;

        const maxH = Math.max(140, Math.min(280, openUpward ? spaceAbove : spaceBelow));
        popover.style.maxHeight = `${maxH}px`;

        const minW = Math.max(rect.width, 160);
        const maxW = Math.min(viewportW - 24, Math.max(rect.width, 360));
        popover.style.minWidth = `${minW}px`;
        popover.style.maxWidth = `${maxW}px`;

        let left = rect.left;
        if (left + minW > viewportW - 12) {
            left = Math.max(12, viewportW - minW - 12);
        }
        popover.style.left = `${left}px`;

        if (openUpward) {
            popover.classList.add('is-top');
            popover.style.top = 'auto';
            popover.style.bottom = `${viewportH - rect.top + 6}px`;
        } else {
            popover.classList.remove('is-top');
            popover.style.bottom = 'auto';
            popover.style.top = `${rect.bottom + 6}px`;
        }
    }

    function open() {
        if (select.disabled || isOpen) return;
        if (openInstance && openInstance !== instance) {
            openInstance.close(false);
        }

        if (closeTimer) {
            clearTimeout(closeTimer);
            closeTimer = null;
        }

        renderOptions();
        syncFromSelect();

        if (!popover.parentNode) {
            document.body.appendChild(popover);
        }

        popover.hidden = false;
        popover.classList.remove('is-open');
        positionPopover();

        isOpen = true;
        openInstance = instance;
        trigger.setAttribute('aria-expanded', 'true');
        trigger.classList.add('is-open');

        requestAnimationFrame(() => {
            if (!isOpen) return;
            popover.classList.add('is-open');
            const initialIdx = Math.max(0, select.selectedIndex);
            setHighlight(initialIdx);
        });
    }

    function close(restoreFocus = false) {
        if (!isOpen) return;
        isOpen = false;
        if (openInstance === instance) {
            openInstance = null;
        }
        trigger.setAttribute('aria-expanded', 'false');
        trigger.classList.remove('is-open');
        popover.classList.remove('is-open');

        closeTimer = window.setTimeout(() => {
            if (!isOpen) {
                popover.hidden = true;
            }
        }, 180);

        if (restoreFocus) {
            trigger.focus();
        }
    }

    function moveHighlight(delta) {
        const opts = [...select.options];
        if (!opts.length) return;
        let next = highlightedIdx;
        for (let step = 0; step < opts.length; step++) {
            next = (next + delta + opts.length) % opts.length;
            if (!opts[next].disabled) {
                setHighlight(next);
                return;
            }
        }
    }

    trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        if (isOpen) {
            close(false);
        } else {
            open();
        }
    });

    trigger.addEventListener('keydown', (e) => {
        if (select.disabled) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!isOpen) open();
            else moveHighlight(1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (!isOpen) open();
            else moveHighlight(-1);
        } else if (e.key === 'Enter' || e.key === ' ') {
            if (isOpen) {
                e.preventDefault();
                if (highlightedIdx >= 0 && !select.options[highlightedIdx]?.disabled) {
                    selectIndex(highlightedIdx);
                }
                close(true);
            }
        } else if (e.key === 'Escape' && isOpen) {
            e.preventDefault();
            close(true);
        } else if (e.key === 'Tab' && isOpen) {
            close(false);
        }
    });

    popover.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            moveHighlight(1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            moveHighlight(-1);
        } else if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            if (highlightedIdx >= 0 && !select.options[highlightedIdx]?.disabled) {
                selectIndex(highlightedIdx);
            }
            close(true);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            close(true);
        }
    });

    select.addEventListener('change', syncFromSelect);
    select.addEventListener('invalid', () => {
        trigger.classList.add('is-invalid');
        window.setTimeout(() => trigger.classList.remove('is-invalid'), 1800);
    });

    // Initial sync
    renderOptions();
    syncFromSelect();

    const instance = {
        wrap,
        trigger,
        popover,
        isOpen: () => isOpen,
        position: positionPopover,
        close,
    };

    wrap._amertaSelect = instance;
}

export function initAnimatedSelects() {
    document.querySelectorAll('select').forEach(enhanceSelect);

    document.addEventListener('pointerdown', (e) => {
        if (!openInstance) return;
        if (
            openInstance.wrap.contains(e.target) ||
            openInstance.popover.contains(e.target)
        ) {
            return;
        }
        openInstance.close(false);
    });

    window.addEventListener('resize', () => {
        if (openInstance?.isOpen()) {
            openInstance.position();
        }
    }, { passive: true });

    window.addEventListener('scroll', (e) => {
        if (!openInstance?.isOpen()) return;
        if (e.target && openInstance.popover.contains(e.target)) return;
        openInstance.position();
    }, { capture: true, passive: true });

    // Observe dynamically inserted selects (e.g. dynamic form rows in admin)
    if ('MutationObserver' in window && document.body) {
        const observer = new MutationObserver((mutations) => {
            for (const m of mutations) {
                m.addedNodes.forEach((node) => {
                    if (node instanceof HTMLSelectElement) {
                        enhanceSelect(node);
                    } else if (node instanceof Element) {
                        node.querySelectorAll('select').forEach(enhanceSelect);
                    }
                });
            }
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }
}
