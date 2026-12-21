/**
 * Heartmade Native Toast Notifications
 * Lightweight, zero-dependency Sonner-inspired toast system with swipe-to-dismiss,
 * tab-visibility timer pausing, and reduced-motion support.
 */
(function (window, document) {
    'use strict';

    var MAX_VISIBLE = 4;
    var SWIPE_X_THRESHOLD = 80;
    var SWIPE_Y_THRESHOLD = 48;
    var SWIPE_VELOCITY_THRESHOLD = 0.11;

    var defaults = {
        timeOut: 4000,
        extendedTimeOut: 1500,
        progressBar: true,
        closeButton: true,
        preventDuplicates: true,
        newestOnTop: true
    };

    var ICONS = {
        success: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
        error: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><circle cx="12" cy="16" r="0.6" fill="currentColor"/></svg>',
        warning: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/><line x1="12" y1="9" x2="12" y2="13"/><circle cx="12" cy="17" r="0.6" fill="currentColor"/></svg>',
        info: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><line x1="12" y1="16" x2="12" y2="12"/><circle cx="12" cy="8" r="0.6" fill="currentColor"/></svg>'
    };

    var CLOSE_ICON = '<svg viewBox="0 0 20 20" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15"/></svg>';

    var regionEl = null;
    var activeToasts = [];

    function isMobileBottom() {
        return !!(window.matchMedia && window.matchMedia('(max-width: 640px)').matches);
    }

    function syncHeaderOffset() {
        var header = document.querySelector('header');
        if (header && header.offsetHeight > 0) {
            document.documentElement.style.setProperty('--site-header-height', header.offsetHeight + 'px');
        }
    }

    function ensureRegion() {
        syncHeaderOffset();
        if (regionEl && document.body.contains(regionEl)) {
            return regionEl;
        }
        regionEl = document.createElement('div');
        regionEl.className = 'wt-toast-region';
        regionEl.setAttribute('aria-live', 'polite');
        regionEl.setAttribute('aria-relevant', 'additions text');
        document.body.appendChild(regionEl);
        return regionEl;
    }

    function mergeOptions(base, extra) {
        var result = {};
        var key;
        for (key in defaults) {
            if (Object.prototype.hasOwnProperty.call(defaults, key)) {
                result[key] = defaults[key];
            }
        }
        if (base && typeof base === 'object') {
            for (key in base) {
                if (Object.prototype.hasOwnProperty.call(base, key) && base[key] !== undefined) {
                    result[key] = base[key];
                }
            }
        }
        if (extra && typeof extra === 'object') {
            for (key in extra) {
                if (Object.prototype.hasOwnProperty.call(extra, key) && extra[key] !== undefined) {
                    result[key] = extra[key];
                }
            }
        }
        return result;
    }

    function normalizeType(type) {
        if (type === 'success' || type === 'error' || type === 'warning' || type === 'info') {
            return type;
        }
        return 'info';
    }

    function startProgressAnimation(entry, ms) {
        if (!entry.progressBarEl || ms <= 0) {
            return;
        }
        entry.progressBarEl.style.transition = 'none';
        entry.progressBarEl.style.transform = 'scaleX(' + (entry.remaining / entry.duration) + ')';
        void entry.progressBarEl.offsetWidth;
        entry.progressBarEl.style.transition = 'transform ' + ms + 'ms linear';
        entry.progressBarEl.style.transform = 'scaleX(0)';
    }

    function pauseEntry(entry) {
        if (entry.paused || entry.exiting || entry.duration <= 0) {
            return;
        }
        entry.paused = true;
        if (entry.timerId) {
            clearTimeout(entry.timerId);
            entry.timerId = null;
        }
        var elapsed = Date.now() - entry.startedAt;
        entry.remaining = Math.max(0, entry.remaining - elapsed);

        if (entry.progressBarEl) {
            var ratio = entry.duration > 0 ? Math.max(0, Math.min(1, entry.remaining / entry.duration)) : 0;
            entry.progressBarEl.style.transition = 'none';
            entry.progressBarEl.style.transform = 'scaleX(' + ratio + ')';
        }
    }

    function resumeEntry(entry, useExtendedMin) {
        if (!entry.paused || entry.exiting || entry.duration <= 0 || document.hidden) {
            return;
        }
        entry.paused = false;
        if (useExtendedMin && entry.extendedDuration > 0 && entry.remaining < entry.extendedDuration) {
            entry.remaining = entry.extendedDuration;
            entry.duration = Math.max(entry.duration, entry.remaining);
        }
        entry.startedAt = Date.now();
        startProgressAnimation(entry, entry.remaining);
        entry.timerId = setTimeout(function () {
            dismissEntry(entry);
        }, entry.remaining);
    }

    function startEntryTimer(entry) {
        if (entry.duration <= 0) {
            return;
        }
        if (entry.timerId) {
            clearTimeout(entry.timerId);
        }
        entry.remaining = entry.duration;
        entry.paused = false;

        if (document.hidden) {
            entry.paused = true;
            return;
        }

        entry.startedAt = Date.now();
        startProgressAnimation(entry, entry.remaining);
        entry.timerId = setTimeout(function () {
            dismissEntry(entry);
        }, entry.remaining);
    }

    function dismissEntry(entry, swipeDirection) {
        if (!entry || entry.exiting) {
            return;
        }
        entry.exiting = true;
        if (entry.timerId) {
            clearTimeout(entry.timerId);
            entry.timerId = null;
        }

        var el = entry.el;
        el.removeAttribute('data-dragging');

        if (swipeDirection === 'right') {
            el.style.transform = 'translateX(115%)';
            el.style.opacity = '0';
        } else if (swipeDirection === 'up') {
            el.style.transform = 'translateY(-115%)';
            el.style.opacity = '0';
        } else if (swipeDirection === 'down') {
            el.style.transform = 'translateY(115%)';
            el.style.opacity = '0';
        } else {
            el.style.transform = '';
            el.style.opacity = '';
            el.setAttribute('data-state', 'exiting');
        }

        activeToasts = activeToasts.filter(function (item) {
            return item !== entry;
        });

        var removed = false;
        function cleanup() {
            if (removed) {
                return;
            }
            removed = true;
            if (el.parentNode) {
                el.parentNode.removeChild(el);
            }
        }

        el.addEventListener('transitionend', function (e) {
            if (e.target === el) {
                cleanup();
            }
        });
        setTimeout(cleanup, 380);
    }

    function attachSwipeHandlers(entry) {
        var el = entry.el;
        var activePointerId = null;
        var startX = 0;
        var startY = 0;
        var startTime = 0;
        var currentDx = 0;
        var currentDy = 0;
        var dragging = false;

        el.addEventListener('pointerdown', function (e) {
            if (entry.exiting || e.button > 0) {
                return;
            }
            if (e.target && e.target.closest && e.target.closest('.wt-toast__close')) {
                return;
            }
            // Multi-touch protection: ignore extra touch points while a drag is active
            if (activePointerId !== null) {
                return;
            }
            activePointerId = e.pointerId;
            startX = e.clientX;
            startY = e.clientY;
            startTime = Date.now();
            currentDx = 0;
            currentDy = 0;
            dragging = true;
            pauseEntry(entry);

            if (el.setPointerCapture) {
                try {
                    el.setPointerCapture(e.pointerId);
                } catch (err) {
                    // Ignore if pointer cannot be captured
                }
            }
        });

        el.addEventListener('pointermove', function (e) {
            if (!dragging || e.pointerId !== activePointerId) {
                return;
            }
            var rawDx = e.clientX - startX;
            var rawDy = e.clientY - startY;

            // Only start moving visibly after a tiny slop to distinguish clicks from swipes
            if (Math.abs(rawDx) < 4 && Math.abs(rawDy) < 4) {
                return;
            }

            el.setAttribute('data-dragging', 'true');

            if (Math.abs(rawDx) >= Math.abs(rawDy)) {
                currentDy = 0;
                currentDx = rawDx < 0 ? rawDx * 0.18 : rawDx;
                el.style.transform = 'translateX(' + currentDx + 'px)';
                el.style.opacity = String(Math.max(0.25, 1 - Math.abs(currentDx) / 220));
            } else {
                currentDx = 0;
                if (isMobileBottom()) {
                    currentDy = rawDy < 0 ? rawDy * 0.18 : rawDy;
                } else {
                    currentDy = rawDy > 0 ? rawDy * 0.18 : rawDy;
                }
                el.style.transform = 'translateY(' + currentDy + 'px)';
                el.style.opacity = String(Math.max(0.25, 1 - Math.abs(currentDy) / 140));
            }
        });

        function finishPointer(e) {
            if (!dragging || e.pointerId !== activePointerId) {
                return;
            }
            dragging = false;
            activePointerId = null;

            var elapsed = Math.max(1, Date.now() - startTime);
            var vx = Math.max(0, currentDx) / elapsed;
            var mobileBottom = isMobileBottom();
            var vy = mobileBottom ? Math.max(0, currentDy) / elapsed : Math.max(0, -currentDy) / elapsed;

            if (currentDx >= SWIPE_X_THRESHOLD || vx > SWIPE_VELOCITY_THRESHOLD) {
                dismissEntry(entry, 'right');
                return;
            }
            if (mobileBottom) {
                if (currentDy >= SWIPE_Y_THRESHOLD || vy > SWIPE_VELOCITY_THRESHOLD) {
                    dismissEntry(entry, 'down');
                    return;
                }
            } else if (currentDy <= -SWIPE_Y_THRESHOLD || vy > SWIPE_VELOCITY_THRESHOLD) {
                dismissEntry(entry, 'up');
                return;
            }

            el.removeAttribute('data-dragging');
            el.style.transform = '';
            el.style.opacity = '';
            resumeEntry(entry, true);
        }

        el.addEventListener('pointerup', finishPointer);
        el.addEventListener('pointercancel', finishPointer);
    }

    function showToast(type, message, title, options) {
        var msg = message == null ? '' : String(message).trim();
        if (!msg) {
            return null;
        }

        var normalizedType = normalizeType(type);
        var opts = mergeOptions(defaults, options);
        var titleStr = typeof title === 'string' ? title.trim() : '';
        var duration = opts.timeOut === undefined ? defaults.timeOut : Number(opts.timeOut);
        if (isNaN(duration) || duration < 0) {
            duration = defaults.timeOut;
        }
        var extendedDuration = opts.extendedTimeOut === undefined ? defaults.extendedTimeOut : Number(opts.extendedTimeOut);
        if (isNaN(extendedDuration) || extendedDuration < 0) {
            extendedDuration = 0;
        }

        // Deduplicate active matching toast and refresh its timer
        if (opts.preventDuplicates !== false) {
            for (var i = 0; i < activeToasts.length; i++) {
                var existing = activeToasts[i];
                if (!existing.exiting && existing.type === normalizedType && existing.message === msg && existing.title === titleStr) {
                    existing.duration = duration;
                    existing.extendedDuration = extendedDuration;
                    startEntryTimer(existing);
                    return existing.el;
                }
            }
        }

        // Keep stack tidy
        while (activeToasts.length >= MAX_VISIBLE) {
            dismissEntry(activeToasts[0]);
        }

        var container = ensureRegion();
        var toastEl = document.createElement('div');
        toastEl.className = 'wt-toast wt-toast--' + normalizedType;
        toastEl.setAttribute('data-state', 'entering');
        toastEl.setAttribute('role', normalizedType === 'error' ? 'alert' : 'status');

        var iconWrap = document.createElement('span');
        iconWrap.className = 'wt-toast__icon';
        iconWrap.innerHTML = ICONS[normalizedType];
        toastEl.appendChild(iconWrap);

        var bodyEl = document.createElement('div');
        bodyEl.className = 'wt-toast__body';
        if (titleStr) {
            var titleEl = document.createElement('div');
            titleEl.className = 'wt-toast__title';
            titleEl.textContent = titleStr;
            bodyEl.appendChild(titleEl);
        }
        var msgEl = document.createElement('div');
        msgEl.className = 'wt-toast__message';
        msgEl.textContent = msg;
        bodyEl.appendChild(msgEl);
        toastEl.appendChild(bodyEl);

        var entry = {
            el: toastEl,
            type: normalizedType,
            title: titleStr,
            message: msg,
            duration: duration,
            extendedDuration: extendedDuration,
            remaining: duration,
            startedAt: 0,
            timerId: null,
            paused: false,
            exiting: false,
            progressBarEl: null
        };

        if (opts.closeButton !== false) {
            var closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'wt-toast__close';
            closeBtn.setAttribute('aria-label', 'Cerrar notificación');
            closeBtn.innerHTML = CLOSE_ICON;
            closeBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                dismissEntry(entry);
            });
            toastEl.appendChild(closeBtn);
        }

        if (opts.progressBar !== false && duration > 0) {
            var progressTrack = document.createElement('div');
            progressTrack.className = 'wt-toast__progress';
            var progressBar = document.createElement('div');
            progressBar.className = 'wt-toast__progress-bar';
            progressTrack.appendChild(progressBar);
            toastEl.appendChild(progressTrack);
            entry.progressBarEl = progressBar;
        }

        toastEl.addEventListener('mouseenter', function () {
            pauseEntry(entry);
        });
        toastEl.addEventListener('mouseleave', function () {
            resumeEntry(entry, true);
        });
        toastEl.addEventListener('focusin', function () {
            pauseEntry(entry);
        });
        toastEl.addEventListener('focusout', function (e) {
            if (!toastEl.contains(e.relatedTarget)) {
                resumeEntry(entry, true);
            }
        });

        attachSwipeHandlers(entry);

        if (opts.newestOnTop === false) {
            container.appendChild(toastEl);
        } else {
            container.prepend(toastEl);
        }
        activeToasts.push(entry);

        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                if (!entry.exiting) {
                    toastEl.setAttribute('data-state', 'visible');
                    startEntryTimer(entry);
                }
            });
        });

        return toastEl;
    }

    function clearAll() {
        var copy = activeToasts.slice();
        for (var i = 0; i < copy.length; i++) {
            dismissEntry(copy[i]);
        }
    }

    function parseToastCall(type, message, titleOrOpts, opts) {
        var title = '';
        var overrides = opts;
        if (titleOrOpts && typeof titleOrOpts === 'object') {
            overrides = titleOrOpts;
        } else if (typeof titleOrOpts === 'string') {
            title = titleOrOpts;
        }
        return showToast(type, message, title, overrides);
    }

    document.addEventListener('visibilitychange', function () {
        for (var i = 0; i < activeToasts.length; i++) {
            if (document.hidden) {
                pauseEntry(activeToasts[i]);
            } else {
                resumeEntry(activeToasts[i], false);
            }
        }
    });

    window.wtToast = {
        defaults: defaults,
        show: showToast,
        success: function (message, titleOrOpts, opts) {
            return parseToastCall('success', message, titleOrOpts, opts);
        },
        error: function (message, titleOrOpts, opts) {
            return parseToastCall('error', message, titleOrOpts, opts);
        },
        warning: function (message, titleOrOpts, opts) {
            return parseToastCall('warning', message, titleOrOpts, opts);
        },
        info: function (message, titleOrOpts, opts) {
            return parseToastCall('info', message, titleOrOpts, opts);
        },
        dismiss: function (el) {
            for (var i = 0; i < activeToasts.length; i++) {
                if (activeToasts[i].el === el) {
                    dismissEntry(activeToasts[i]);
                    break;
                }
            }
        },
        clear: clearAll
    };
})(window, document);
