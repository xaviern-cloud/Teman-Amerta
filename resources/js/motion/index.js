/**
 * TemanAmerta Modular UI Motion & Micro-Interactions
 * Implements the 13 motion patterns with interruptible Web Animations API,
 * Alpine.js directives/components, GPU-only transforms, and reduced-motion safety.
 */

import { initMobileAdaptiveDock } from './mobileDock';
import { initAnimatedSelects } from './animatedSelect';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

const activeAnimations = new WeakMap();

/** Interruptible Web Animation helper: cancels any in-flight animation on the element. */
export function runInterruptible(el, keyframes, options) {
    if (!el || reducedMotion.matches || typeof el.animate !== 'function') return null;

    const prev = activeAnimations.get(el);
    if (prev) {
        try {
            prev.cancel();
        } catch (_) {}
    }

    const anim = el.animate(keyframes, options);
    activeAnimations.set(el, anim);
    anim.addEventListener('finish', () => {
        if (activeAnimations.get(el) === anim) {
            activeAnimations.delete(el);
        }
    }, { once: true });

    return anim;
}

/** 03. Number Counter formatter & RAF interpolator */
export function animateNumberValue(el, from, to, { prefix = '', suffix = '', duration = 420 } = {}) {
    if (!el) return;
    const formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

    if (reducedMotion.matches || from === to) {
        el.textContent = `${prefix}${formatter.format(Math.round(to))}${suffix}`;
        return;
    }

    const start = performance.now();
    if (el._rafCounterId) cancelAnimationFrame(el._rafCounterId);

    const step = (now) => {
        const t = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - t, 3);
        const current = from + (to - from) * eased;
        el.textContent = `${prefix}${formatter.format(Math.round(current))}${suffix}`;
        if (t < 1) {
            el._rafCounterId = requestAnimationFrame(step);
        } else {
            el._rafCounterId = null;
            el.classList.add('is-bumping');
            window.setTimeout(() => el.classList.remove('is-bumping'), 180);
        }
    };

    el._rafCounterId = requestAnimationFrame(step);
}

/** 10. FLIP List Reordering helper */
export function flipChildren(container, mutateFn, duration = 360) {
    if (!container) return;
    const children = [...container.children];
    const firstRects = new Map(children.map((el) => [el, el.getBoundingClientRect()]));

    mutateFn();

    if (reducedMotion.matches) return;

    children.forEach((el) => {
        const first = firstRects.get(el);
        const last = el.getBoundingClientRect();
        if (!first || !last.width) return;

        const dx = first.left - last.left;
        const dy = first.top - last.top;
        if (Math.abs(dx) < 1 && Math.abs(dy) < 1) return;

        runInterruptible(el, [
            { transform: `translate3d(${dx}px, ${dy}px, 0)` },
            { transform: 'translate3d(0, 0, 0)' },
        ], {
            duration,
            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
        });
    });
}

export function registerMotionSystem(Alpine) {
    // 03. Alpine.data('numberCounter')
    Alpine.data('numberCounter', (targetValue = 0, options = {}) => ({
        display: '',
        current: 0,
        init() {
            const target = Number(targetValue) || 0;
            const prefix = options.prefix ?? '';
            const suffix = options.suffix ?? '';
            const duration = options.duration ?? 520;

            if (reducedMotion.matches) {
                animateNumberValue(this.$el, target, target, { prefix, suffix, duration: 0 });
                return;
            }

            if ('IntersectionObserver' in window) {
                const obs = new IntersectionObserver((entries) => {
                    if (!entries[0]?.isIntersecting) return;
                    animateNumberValue(this.$el, 0, target, { prefix, suffix, duration });
                    obs.disconnect();
                }, { threshold: 0.2 });
                obs.observe(this.$el);
            } else {
                animateNumberValue(this.$el, 0, target, { prefix, suffix, duration });
            }
        },
    }));

    // 05. Magnetic Buttons directive
    Alpine.directive('motion-magnetic', (el) => {
        if (!finePointer.matches || reducedMotion.matches) return;
        const maxPull = 5;
        let rafId = null;

        el.classList.add('motion-magnetic');

        el.addEventListener('pointermove', (e) => {
            if (e.pointerType && e.pointerType !== 'mouse') return;
            if (rafId) cancelAnimationFrame(rafId);
            const cx = e.clientX;
            const cy = e.clientY;

            rafId = requestAnimationFrame(() => {
                const rect = el.getBoundingClientRect();
                if (!rect.width || !rect.height) return;
                const relX = ((cx - rect.left) / rect.width - 0.5) * 2;
                const relY = ((cy - rect.top) / rect.height - 0.5) * 2;
                el.style.setProperty('--mag-x', `${(relX * maxPull).toFixed(2)}px`);
                el.style.setProperty('--mag-y', `${(relY * maxPull).toFixed(2)}px`);
            });
        });

        const reset = () => {
            if (rafId) cancelAnimationFrame(rafId);
            el.style.setProperty('--mag-x', '0px');
            el.style.setProperty('--mag-y', '0px');
        };

        el.addEventListener('pointerleave', reset);
        el.addEventListener('pointercancel', reset);
    });

    // 07 + 08. Copy button with Icon Morphing (Copy <-> Checkmark) & Expanding Label
    Alpine.directive('motion-copy', (el, { expression }, { evaluate }) => {
        el.addEventListener('click', async () => {
            const text = expression ? String(evaluate(expression) ?? '') : (el.dataset.copyText ?? '');
            if (!text) return;

            try {
                await navigator.clipboard.writeText(text);
            } catch (_) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
            }

            const morph = el.querySelector('.motion-icon-morph');
            const label = el.querySelector('.motion-expand-label');
            const origLabel = label?.dataset.origLabel ?? label?.textContent ?? '';
            if (label && !label.dataset.origLabel) label.dataset.origLabel = origLabel;

            morph?.classList.add('is-morphed');
            el.classList.add('is-expanded');
            if (label) label.textContent = 'Tersalin!';

            if (el._copyTimer) window.clearTimeout(el._copyTimer);
            el._copyTimer = window.setTimeout(() => {
                morph?.classList.remove('is-morphed');
                el.classList.remove('is-expanded');
                if (label) label.textContent = origLabel;
            }, 1600);
        });
    });

    // 04. Expanding Cards (FLIP for <details>)
    Alpine.directive('motion-expand', (el) => {
        if (el.tagName !== 'DETAILS') return;
        const summary = el.querySelector(':scope > summary');
        if (!summary) return;

        summary.addEventListener('click', () => {
            if (reducedMotion.matches) return;
            const startHeight = el.getBoundingClientRect().height;
            requestAnimationFrame(() => {
                const endHeight = el.getBoundingClientRect().height;
                if (Math.abs(endHeight - startHeight) < 2) return;
                runInterruptible(el, [
                    { height: `${startHeight}px`, overflow: 'hidden' },
                    { height: `${endHeight}px`, overflow: 'hidden' },
                ], {
                    duration: 280,
                    easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                });
            });
        });
    });

    // 09. Slide Direction controller
    Alpine.data('motionSlider', (initialIndex = 0) => ({
        currentIndex: initialIndex,
        direction: 'forward',
        goTo(nextIndex) {
            if (nextIndex === this.currentIndex) return;
            this.direction = nextIndex > this.currentIndex ? 'forward' : 'backward';
            this.currentIndex = nextIndex;
        },
        slideClass(index) {
            if (index !== this.currentIndex) return '';
            return this.direction === 'forward' ? 'motion-slide-forward' : 'motion-slide-backward';
        },
    }));

    // Auto-Sliding Product Showcase (Pixel-accurate ResizeObserver, Seamless Clone Loop, Swipe, & Auto-Resume)
    Alpine.data('productShowcase', (totalItems = 0) => ({
        index: 0,
        trackIndex: 0,
        cloneCount: 0,
        perView: 3,
        stepPx: 0,
        dragOffsetPx: 0,
        isDragging: false,
        isInstant: false,
        paused: false,
        canLoop: false,
        progressKey: 0,
        timer: null,
        resumeTimer: null,
        snapTimer: null,
        swipeStartX: 0,
        swipeStartY: 0,
        didDrag: false,

        init() {
            this.syncLayout(true);
            if ('ResizeObserver' in window && this.$refs.viewport) {
                new ResizeObserver(() => this.syncLayout(false)).observe(this.$refs.viewport);
            } else {
                window.addEventListener('resize', () => this.syncLayout(false));
            }

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    this.stopAuto();
                } else if (!this.paused) {
                    this.startAuto();
                }
            });

            this.$refs.track?.addEventListener('transitionend', (e) => {
                if (e.target !== this.$refs.track || e.propertyName !== 'transform') return;
                this.normalizeLoopPosition();
            });

            // Intercept click if user just swiped horizontally
            this.$refs.viewport?.addEventListener('click', (e) => {
                if (this.didDrag) {
                    e.preventDefault();
                    e.stopPropagation();
                    this.didDrag = false;
                }
            }, true);

            this.startAuto();
        },

        syncLayout(isInitial = false) {
            const w = window.innerWidth;
            const prevCanLoop = this.canLoop;
            const prevCloneCount = this.cloneCount;
            this.perView = w >= 1024 ? 3 : (w >= 640 ? 2 : 1);
            this.canLoop = totalItems > this.perView;
            this.cloneCount = this.canLoop ? Math.min(Math.max(3, this.perView), totalItems) : 0;

            if (isInitial || prevCanLoop !== this.canLoop || prevCloneCount !== this.cloneCount) {
                this.rebuildClones();
            }

            const firstSlide = this.$refs.track?.querySelector(':scope > .amerta-showcase-slide');
            if (firstSlide) {
                this.stepPx = firstSlide.getBoundingClientRect().width;
            }

            if (!this.canLoop) {
                this.index = 0;
                this.trackIndex = 0;
                return;
            }

            const targetTrack = this.cloneCount + this.index;
            this.snapImmediateTo(targetTrack);
        },

        rebuildClones() {
            const track = this.$refs.track;
            if (!track) return;
            track.querySelectorAll('[data-showcase-clone]').forEach((n) => n.remove());
            if (!this.canLoop || this.cloneCount <= 0) return;

            const originals = [...track.querySelectorAll(':scope > .amerta-showcase-slide:not([data-showcase-clone])')];
            if (!originals.length) return;

            const prepClone = (sourceNode) => {
                const clone = sourceNode.cloneNode(true);
                clone.setAttribute('data-showcase-clone', '1');
                clone.setAttribute('aria-hidden', 'true');
                clone.classList.remove('is-active', 'is-paused');
                clone.querySelectorAll('template, .amerta-showcase-border-svg').forEach((el) => el.remove());
                clone.querySelectorAll('a, button').forEach((el) => el.setAttribute('tabindex', '-1'));
                clone.querySelectorAll('img[data-product-image]').forEach((img) => {
                    const sk = img.parentElement?.querySelector('.product-photo-skeleton');
                    if (img.complete && img.naturalWidth > 0) {
                        img.classList.add('is-loaded');
                        if (sk) sk.classList.add('is-hidden');
                    } else {
                        img.addEventListener('load', () => {
                            img.classList.add('is-loaded');
                            if (sk) sk.classList.add('is-hidden');
                        }, { once: true });
                    }
                });
                return clone;
            };

            // Prepend last `cloneCount` slides in order for seamless backward loop
            const leftFragment = document.createDocumentFragment();
            for (let i = originals.length - this.cloneCount; i < originals.length; i++) {
                leftFragment.appendChild(prepClone(originals[i]));
            }
            track.insertBefore(leftFragment, track.firstChild);

            // Append first `cloneCount` slides in order for seamless forward loop
            const rightFragment = document.createDocumentFragment();
            for (let i = 0; i < this.cloneCount; i++) {
                rightFragment.appendChild(prepClone(originals[i]));
            }
            track.appendChild(rightFragment);
        },

        snapImmediateTo(targetTrackIndex) {
            const track = this.$refs.track;
            this.isInstant = true;
            this.trackIndex = targetTrackIndex;
            this.index = this.canLoop
                ? (((targetTrackIndex - this.cloneCount) % totalItems) + totalItems) % totalItems
                : 0;

            if (track) {
                track.style.transition = 'none';
                track.style.transform = `translate3d(-${(this.trackIndex * this.stepPx).toFixed(2)}px, 0, 0)`;
                void track.offsetWidth;
                track.style.transition = '';
            }

            requestAnimationFrame(() => {
                this.isInstant = false;
            });
        },

        normalizeLoopPosition() {
            if (this.snapTimer) {
                window.clearTimeout(this.snapTimer);
                this.snapTimer = null;
            }
            if (!this.canLoop) return;
            if (this.trackIndex >= this.cloneCount + totalItems) {
                this.snapImmediateTo(this.trackIndex - totalItems);
            } else if (this.trackIndex < this.cloneCount) {
                this.snapImmediateTo(this.trackIndex + totalItems);
            }
        },

        scheduleSnapFallback() {
            if (this.snapTimer) window.clearTimeout(this.snapTimer);
            this.snapTimer = window.setTimeout(() => {
                this.normalizeLoopPosition();
            }, 640);
        },

        pages() {
            return this.canLoop ? totalItems : 1;
        },

        next(fromUser = false) {
            if (!this.canLoop) return;
            if (this.trackIndex >= this.cloneCount + totalItems) {
                this.snapImmediateTo(this.trackIndex - totalItems);
            }
            this.isInstant = false;
            this.trackIndex = Math.min(this.cloneCount + totalItems + this.cloneCount - 1, this.trackIndex + 1);
            this.index = (((this.trackIndex - this.cloneCount) % totalItems) + totalItems) % totalItems;
            this.progressKey += 1;
            this.scheduleSnapFallback();
            if (fromUser) this.scheduleResume();
        },

        prev(fromUser = false) {
            if (!this.canLoop) return;
            if (this.trackIndex <= 0) {
                this.snapImmediateTo(this.trackIndex + totalItems);
            } else if (this.trackIndex < this.cloneCount) {
                this.snapImmediateTo(this.trackIndex + totalItems);
            }
            this.isInstant = false;
            this.trackIndex = Math.max(0, this.trackIndex - 1);
            this.index = (((this.trackIndex - this.cloneCount) % totalItems) + totalItems) % totalItems;
            this.progressKey += 1;
            this.scheduleSnapFallback();
            if (fromUser) this.scheduleResume();
        },

        goTo(i) {
            if (!this.canLoop) return;
            const target = Math.max(0, Math.min(totalItems - 1, i));
            this.isInstant = false;
            this.trackIndex = this.cloneCount + target;
            this.index = target;
            this.progressKey += 1;
            if (this.snapTimer) window.clearTimeout(this.snapTimer);
            this.scheduleResume();
        },

        trackStyle() {
            const offset = (this.trackIndex * this.stepPx) - this.dragOffsetPx;
            return `transform: translate3d(-${offset.toFixed(2)}px, 0, 0);`;
        },

        onHoverEnter() {
            if (!finePointer.matches) return;
            this.pause();
        },

        onHoverLeave() {
            if (!finePointer.matches) return;
            this.resume();
        },

        pause() {
            this.paused = true;
            this.stopAuto();
        },

        resume() {
            this.paused = false;
            this.startAuto();
        },

        scheduleResume() {
            this.stopAuto();
            if (this.resumeTimer) window.clearTimeout(this.resumeTimer);
            this.paused = true;
            this.resumeTimer = window.setTimeout(() => {
                this.paused = false;
                this.startAuto();
            }, 2500);
        },

        startAuto() {
            this.stopAuto();
            if (reducedMotion.matches || this.paused || !this.canLoop || document.hidden) return;
            this.progressKey += 1;
            this.timer = window.setInterval(() => this.next(false), 3500);
        },

        stopAuto() {
            if (this.timer) {
                window.clearInterval(this.timer);
                this.timer = null;
            }
        },

        onPointerDown(e) {
            if (e.button && e.button !== 0) return;
            this.isDragging = true;
            this.didDrag = false;
            this.swipeStartX = e.clientX;
            this.swipeStartY = e.clientY;
            this.dragOffsetPx = 0;
            this.pause();
        },

        onPointerMove(e) {
            if (!this.isDragging) return;
            const dx = e.clientX - this.swipeStartX;
            const dy = e.clientY - this.swipeStartY;
            if (Math.abs(dx) > 8 && Math.abs(dx) > Math.abs(dy)) {
                this.didDrag = true;
                this.dragOffsetPx = Math.max(-140, Math.min(140, dx));
            }
        },

        onPointerUp(e) {
            if (!this.isDragging) return;
            const dx = e.clientX - this.swipeStartX;
            this.isDragging = false;
            this.dragOffsetPx = 0;

            if (Math.abs(dx) > 42) {
                this.didDrag = true;
                if (dx < 0) this.next(true);
                else this.prev(true);
                return;
            }

            this.scheduleResume();
        },
    }));

    // 11. Drag and Drop with Live Sibling Displacement (FLIP)
    Alpine.directive('motion-sortable', (container) => {
        let dragged = null;

        const items = () => [...container.querySelectorAll(':scope > [data-sort-item]')];

        items().forEach((item) => {
            item.setAttribute('draggable', 'true');

            item.addEventListener('dragstart', (e) => {
                dragged = item;
                item.classList.add('is-dragging');
                if (e.dataTransfer) {
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', item.dataset.sortId || '');
                }
            });

            item.addEventListener('dragend', () => {
                item.classList.remove('is-dragging');
                dragged = null;
            });

            item.addEventListener('dragover', (e) => {
                e.preventDefault();
                if (!dragged || dragged === item) return;

                const rect = item.getBoundingClientRect();
                const after = e.clientY > rect.top + rect.height / 2;
                const targetSibling = after ? item.nextElementSibling : item;

                if (targetSibling === dragged) return;

                flipChildren(container, () => {
                    container.insertBefore(dragged, targetSibling);
                }, 240);
            });
        });
    });

    // 13. Animated Undo on Cart Item Delete
    Alpine.directive('motion-undo-cart', (form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmedDelete === '1' || reducedMotion.matches) return;

            const card = form.closest('[data-cart-item-card]');
            const list = card?.parentElement;
            if (!card || !list) return;

            event.preventDefault();

            const itemName = card.dataset.itemName || 'Barang';
            const itemSubtotal = Number(card.dataset.itemSubtotal || 0);
            const itemUnits = Number(card.dataset.itemUnits || 0);
            const nextSibling = card.nextElementSibling;
            const totalEl = document.querySelector('[data-cart-total-amount]');
            const unitsEl = document.querySelector('[data-cart-total-units]');

            const currentTotal = Number(totalEl?.dataset.rawAmount || 0);
            const currentUnits = Number(unitsEl?.dataset.rawUnits || 0);

            // Optimistic smooth exit + FLIP siblings
            const exitAnim = runInterruptible(card, [
                { opacity: 1, transform: 'translateX(0) scale(1)' },
                { opacity: 0, transform: 'translateX(-24px) scale(0.96)' },
            ], { duration: 240, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' });

            const finishHide = () => {
                flipChildren(list, () => {
                    card.style.display = 'none';
                }, 260);
            };
            if (exitAnim) {
                exitAnim.addEventListener('finish', finishHide, { once: true });
            } else {
                finishHide();
            }

            // Animate totals down
            if (totalEl && currentTotal > 0) {
                const nextTotal = Math.max(0, currentTotal - itemSubtotal);
                totalEl.dataset.rawAmount = String(nextTotal);
                animateNumberValue(totalEl, currentTotal, nextTotal, { prefix: 'Rp ', duration: 360 });
            }
            if (unitsEl && currentUnits > 0) {
                const nextUnits = Math.max(0, currentUnits - itemUnits);
                unitsEl.dataset.rawUnits = String(nextUnits);
                animateNumberValue(unitsEl, currentUnits, nextUnits, { suffix: ' unit', duration: 320 });
            }

            // Show Undo toast
            document.querySelectorAll('.motion-undo-toast').forEach((t) => t.remove());
            const toast = document.createElement('div');
            toast.className = 'motion-undo-toast';
            toast.setAttribute('role', 'status');
            toast.innerHTML = `
                <span>${itemName} dihapus dari keranjang.</span>
                <button type="button" class="motion-undo-btn">Urungkan</button>
            `;
            document.body.appendChild(toast);
            requestAnimationFrame(() => toast.classList.add('is-visible'));

            let undone = false;
            const commitTimer = window.setTimeout(() => {
                if (undone) return;
                toast.classList.remove('is-visible');
                form.dataset.confirmedDelete = '1';
                form.submit();
            }, 3800);

            toast.querySelector('.motion-undo-btn')?.addEventListener('click', () => {
                undone = true;
                window.clearTimeout(commitTimer);
                toast.classList.remove('is-visible');
                window.setTimeout(() => toast.remove(), 220);

                // Restore item in exact original position with FLIP + expand
                flipChildren(list, () => {
                    card.style.display = '';
                    if (nextSibling && nextSibling.parentElement === list) {
                        list.insertBefore(card, nextSibling);
                    }
                }, 260);

                runInterruptible(card, [
                    { opacity: 0, transform: 'translateX(-18px) scale(0.96)' },
                    { opacity: 1, transform: 'translateX(0) scale(1)' },
                ], { duration: 280, easing: 'cubic-bezier(0.34, 1.56, 0.64, 1)' });

                if (totalEl) {
                    const nowTotal = Number(totalEl.dataset.rawAmount || 0);
                    totalEl.dataset.rawAmount = String(currentTotal);
                    animateNumberValue(totalEl, nowTotal, currentTotal, { prefix: 'Rp ', duration: 360 });
                }
                if (unitsEl) {
                    const nowUnits = Number(unitsEl.dataset.rawUnits || 0);
                    unitsEl.dataset.rawUnits = String(currentUnits);
                    animateNumberValue(unitsEl, nowUnits, currentUnits, { suffix: ' unit', duration: 320 });
                }
            });
        });
    });

    // 02. Generic Sliding Tab Indicator for [data-tab-group] (e.g. Catalog View Mode)
    document.addEventListener('DOMContentLoaded', () => {
        initMobileAdaptiveDock();
        initAnimatedSelects();
        document.querySelectorAll('[data-tab-group]').forEach((group) => {
            const indicator = group.querySelector('[data-tab-indicator]');
            const active = group.querySelector('[aria-current="true"], [data-tab-active="true"]');
            if (!indicator || !active) return;

            group.classList.add('has-tab-indicator');

            const positionIndicator = (target) => {
                const gr = group.getBoundingClientRect();
                const tr = target.getBoundingClientRect();
                indicator.style.width = `${tr.width}px`;
                indicator.style.height = `${tr.height}px`;
                indicator.style.transform = `translate3d(${tr.left - gr.left}px, ${tr.top - gr.top}px, 0)`;
                indicator.style.opacity = '1';
            };

            positionIndicator(active);
            if ('ResizeObserver' in window) {
                new ResizeObserver(() => positionIndicator(active)).observe(group);
            }
        });

        // 10. Animated Sorting across Catalog sort/view reloads via sessionStorage FLIP
        const catalogGrid = document.querySelector('[data-catalog-view]');
        if (catalogGrid && !reducedMotion.matches) {
            const SORT_KEY = 'amerta-catalog-flip';
            try {
                const raw = sessionStorage.getItem(SORT_KEY);
                sessionStorage.removeItem(SORT_KEY);
                if (raw) {
                    const prevPositions = JSON.parse(raw);
                    catalogGrid.querySelectorAll(':scope > a[href]').forEach((card) => {
                        const key = card.getAttribute('href');
                        const prev = prevPositions[key];
                        if (!prev) return;
                        const curr = card.getBoundingClientRect();
                        const dx = prev.left - curr.left;
                        const dy = prev.top - curr.top;
                        if (Math.abs(dx) > 2 || Math.abs(dy) > 2) {
                            runInterruptible(card, [
                                { transform: `translate3d(${dx}px, ${dy}px, 0)` },
                                { transform: 'translate3d(0, 0, 0)' },
                            ], { duration: 380, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' });
                        }
                    });
                }
            } catch (_) {}

            document.querySelectorAll('select[name="urut"], select[name="jumlah"]').forEach((sel) => {
                sel.addEventListener('change', () => {
                    const map = {};
                    catalogGrid.querySelectorAll(':scope > a[href]').forEach((card) => {
                        const r = card.getBoundingClientRect();
                        map[card.getAttribute('href')] = { left: r.left, top: r.top };
                    });
                    try {
                        sessionStorage.setItem(SORT_KEY, JSON.stringify(map));
                    } catch (_) {}
                });
            });
        }
    });
}
