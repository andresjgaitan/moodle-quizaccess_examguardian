// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Accessible overlay, blur, focus-trap, and modal controller for ExamGuardian.
 *
 * Uses DOMParser instead of innerHTML (SEC-12), prioritises #page-wrapper over #page (ACC-02),
 * sets initial focus on the dialog container (ACC-05), supports Escape for non-blocking minor/review
 * overlays (ACC-02), and announces justification character milestones without per-keystroke chatter (ACC-09).
 *
 * @module     quizaccess_examguardian/overlay
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Templates from 'core/templates';

const MAX_JUSTIFICATION_CHARS = 300;
const CHAR_WARNING_THRESHOLD = 250;
const SOUND_MODAL_KINDS = ['major', 'inactivity', 'closed'];

let cachedSoundUrl = '';
let cachedAudio = null;

/**
 * Play the configured short alert sound (< 2 s, WCAG 1.4.2 compliant), silently ignoring autoplay blocks.
 *
 * @param {string} soundUrl Absolute URL to the MP3 alert sound (empty string disables playback).
 */
export const playAlertSound = (soundUrl) => {
    if (!soundUrl || typeof window.Audio !== 'function') {
        return;
    }
    try {
        if (!cachedAudio || cachedSoundUrl !== soundUrl) {
            cachedAudio = new window.Audio(soundUrl);
            cachedAudio.volume = 0.6;
            cachedSoundUrl = soundUrl;
        }
        cachedAudio.currentTime = 0;
        const playPromise = cachedAudio.play();
        if (playPromise && typeof playPromise.catch === 'function') {
            playPromise.catch(() => null);
        }
    } catch (e) {
        // Silently ignore browsers or restricted environments that disallow audio playback.
    }
};

/**
 * Return the top-level Moodle page wrapper to make inert and blur behind overlays (ACC-02).
 *
 * Prioritising #page-wrapper ensures navbar and Boost drawers are also inert and blurred.
 *
 * @returns {HTMLElement|null} Page container element.
 */
export const getPageContainer = () => (
    document.getElementById('page-wrapper') || document.getElementById('page')
);

/**
 * Synchronise a fixed overlay element to the active visual viewport rectangle so mobile
 * layout-viewport expansion, pinch-zoom, or virtual keyboards never push or clip modals off-screen.
 *
 * @param {HTMLElement|null} el Fixed overlay root element.
 * @returns {Function} Cleanup callback removing attached viewport listeners.
 */
export const bindVisualViewportBox = (el) => {
    if (!el) {
        return () => null;
    }
    const syncBox = () => {
        const vv = window.visualViewport;
        if (vv && vv.width > 0 && vv.height > 0) {
            el.style.left = `${Math.round(vv.offsetLeft)}px`;
            el.style.top = `${Math.round(vv.offsetTop)}px`;
            el.style.width = `${Math.round(vv.width)}px`;
            el.style.height = `${Math.round(vv.height)}px`;
            el.style.right = 'auto';
            el.style.bottom = 'auto';
        }
    };

    syncBox();

    const vv = window.visualViewport;
    if (vv && typeof vv.addEventListener === 'function') {
        vv.addEventListener('resize', syncBox);
        vv.addEventListener('scroll', syncBox);
    }
    window.addEventListener('resize', syncBox);

    return () => {
        if (vv && typeof vv.removeEventListener === 'function') {
            vv.removeEventListener('resize', syncBox);
            vv.removeEventListener('scroll', syncBox);
        }
        window.removeEventListener('resize', syncBox);
    };
};

/**
 * Apply or remove inertness, background blur, and document scroll-lock while an overlay is active.
 *
 * @param {HTMLElement|null} pageContainer Top-level page wrapper element.
 * @param {boolean} active Whether an overlay is currently active.
 * @param {boolean} withBlur Whether to blur the background page content.
 */
export const setPageOverlayState = (pageContainer, active, withBlur) => {
    document.documentElement.classList.toggle('quizaccess-examguardian-overlay-open', Boolean(active));
    if (document.body) {
        document.body.classList.toggle('quizaccess-examguardian-overlay-open', Boolean(active));
    }
    if (!pageContainer) {
        return;
    }
    if (active) {
        pageContainer.setAttribute('inert', '');
        if (withBlur) {
            pageContainer.classList.add('quizaccess-examguardian-content-blurred');
        }
    } else {
        pageContainer.removeAttribute('inert');
        pageContainer.classList.remove('quizaccess-examguardian-content-blurred');
    }
};

/**
 * Safely parse a Mustache-rendered HTML string into a detached DOM element without innerHTML (SEC-12).
 *
 * @param {string} templateName Moodle Mustache template name.
 * @param {Object} context Template context object.
 * @returns {Promise<HTMLElement|null>} Rendered root element or null.
 */
export const renderTemplateNode = async(templateName, context) => {
    const {html} = await Templates.renderForPromise(templateName, context);
    const parser = new window.DOMParser();
    const doc = parser.parseFromString(html, 'text/html');
    const node = doc.body.firstElementChild;
    return node ? document.importNode(node, true) : null;
};

/**
 * Format a Moodle {$a} or {$a->prop} placeholder string safely using replaceAll (SEC-13).
 *
 * @param {string} template Localised template string.
 * @param {Object|string|number} data Placeholder replacement value or object.
 * @returns {string} Formatted string.
 */
export const formatStr = (template, data) => {
    if (!template) {
        return '';
    }
    if (typeof data === 'object' && data !== null) {
        return Object.entries(data).reduce(
            (acc, [k, v]) => acc.replaceAll(`{$a->${k}}`, String(v)),
            template
        );
    }
    return template.replaceAll('{$a}', String(data));
};

/**
 * Validate that a redirect URL belongs to the same origin before navigating (SEC-13).
 *
 * @param {string} rawUrl Candidate destination URL.
 * @returns {string} Safe same-origin URL or current page href.
 */
export const safeSameOriginUrl = (rawUrl) => {
    if (!rawUrl) {
        return window.location.href;
    }
    try {
        const parsed = new window.URL(rawUrl, window.location.origin);
        if (parsed.origin === window.location.origin) {
            return parsed.href;
        }
    } catch (e) {
        // Fall through to current href.
    }
    return window.location.href;
};

/**
 * Attach an accessible keyboard focus trap inside an overlay element (ACC-02, ACC-05).
 *
 * Places initial focus on the dialog container (tabindex="-1") per WAI-ARIA APG alertdialog pattern
 * so screen readers announce title + description and accidental Space/Enter does not dismiss it.
 *
 * @param {HTMLElement} overlayEl Rendered overlay root element.
 * @param {Function|null} onEscape Optional callback triggered by Escape (minor/review overlays only).
 */
export const trapFocus = (overlayEl, onEscape = null) => {
    const getFocusable = () => Array.from(overlayEl.querySelectorAll(
        'button:not([disabled]):not(.d-none), textarea:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])'
    )).filter((el) => el.offsetParent !== null);

    const dialog = overlayEl.querySelector('[data-region="eg-dialog"]');
    if (dialog) {
        dialog.focus();
    } else {
        const initial = getFocusable();
        if (initial.length > 0) {
            initial[0].focus();
        }
    }

    overlayEl.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && typeof onEscape === 'function') {
            e.preventDefault();
            e.stopPropagation();
            onEscape();
            return;
        }
        if (e.key !== 'Tab') {
            return;
        }
        const focusables = getFocusable();
        if (focusables.length === 0) {
            e.preventDefault();
            return;
        }
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        const active = document.activeElement;
        if (!overlayEl.contains(active) || active === dialog) {
            e.preventDefault();
            (e.shiftKey ? last : first).focus();
            return;
        }
        if (e.shiftKey && active === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && active === last) {
            e.preventDefault();
            first.focus();
        }
    });
};

/**
 * Bind optional justification disclosure, milestone live announcements, and submit action inside a major modal.
 *
 * @param {HTMLElement} overlay Rendered major modal overlay.
 * @param {Object} strMap Localised strings map.
 * @param {number} logId Logged incident ID.
 * @param {Function} onSubmitJustification Async callback(logId, text) to save justification.
 * @param {Function} completeAction Callback invoked after justification submission.
 */
const bindJustificationControls = (overlay, strMap, logId, onSubmitJustification, completeAction) => {
    const toggleBtn = overlay.querySelector('[data-action="eg-toggle-justification"]');
    const panel = overlay.querySelector('[data-region="eg-justification-panel"]');
    const input = overlay.querySelector('[data-region="eg-justification-input"]');
    const counter = overlay.querySelector('[data-region="eg-char-counter"]');
    const liveRegion = overlay.querySelector('[data-region="eg-char-live"]');
    const submitBtn = overlay.querySelector('[data-action="eg-submit-justification"]');

    if (!toggleBtn || !panel || !input || !submitBtn) {
        return;
    }

    let announcedThreshold = false;
    let announcedMax = false;

    toggleBtn.addEventListener('click', () => {
        const expanded = panel.classList.toggle('d-none') === false;
        toggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        submitBtn.classList.toggle('d-none', !expanded);
        if (expanded) {
            input.focus();
        }
    });

    input.addEventListener('input', () => {
        const len = input.value.length;
        if (counter) {
            counter.textContent = `${len}/${MAX_JUSTIFICATION_CHARS}`;
        }
        if (!liveRegion) {
            return;
        }
        if (len >= MAX_JUSTIFICATION_CHARS && !announcedMax) {
            announcedMax = true;
            liveRegion.textContent = formatStr(strMap.justification_chars_limit, MAX_JUSTIFICATION_CHARS);
        } else if (len >= CHAR_WARNING_THRESHOLD && len < MAX_JUSTIFICATION_CHARS && !announcedThreshold) {
            announcedThreshold = true;
            liveRegion.textContent = formatStr(
                strMap.justification_chars_remaining,
                MAX_JUSTIFICATION_CHARS - len
            );
        } else if (len < CHAR_WARNING_THRESHOLD) {
            announcedThreshold = false;
            announcedMax = false;
        }
    });

    submitBtn.addEventListener('click', async() => {
        const text = input.value.trim();
        submitBtn.disabled = true;
        if (text !== '' && logId > 0 && typeof onSubmitJustification === 'function') {
            await onSubmitJustification(logId, text.slice(0, MAX_JUSTIFICATION_CHARS));
        }
        completeAction();
    });
};

/**
 * Create an overlay controller managing minor notices and blurred major modals during an attempt.
 *
 * @param {Object} params Controller dependencies.
 * @param {HTMLElement|null} params.pageContainer Top-level Moodle page wrapper.
 * @param {Object} params.config Monitor configuration payload.
 * @param {Object} params.state Shared mutable monitor state.
 * @param {Object} params.strMap Localised strings map.
 * @param {Function} params.onSubmitJustification Async callback(logId, text).
 * @returns {Object} Controller API ({closeOverlay, showMinorNotice, showMajorModal, showFocusReturnPrompt, hideFocusReturnPrompt}).
 */
export const createOverlayController = ({pageContainer, config, state, strMap, onSubmitJustification}) => {
    let focusReturnEl = null;
    let focusReturnToken = 0;
    let cleanupFocusReturnViewport = null;
    let cleanupOverlayViewport = null;

    /**
     * Remove the transient focus-return prompt overlay if present and cancel any pending render.
     */
    const hideFocusReturnPrompt = () => {
        focusReturnToken += 1;
        if (cleanupFocusReturnViewport) {
            cleanupFocusReturnViewport();
            cleanupFocusReturnViewport = null;
        }
        if (focusReturnEl) {
            focusReturnEl.remove();
            focusReturnEl = null;
        }
    };

    /**
     * Show the transient centred "Come back!" prompt over the blurred page during the focus-loss grace period.
     */
    const showFocusReturnPrompt = async() => {
        if (state.overlayOpen || state.finished || focusReturnEl) {
            return;
        }
        const token = ++focusReturnToken;
        try {
            const node = await renderTemplateNode('quizaccess_examguardian/focus_return_banner', {
                prompt: strMap.focus_return_prompt || 'Come back!',
            });
            if (!node || token !== focusReturnToken || state.overlayOpen || state.finished) {
                return;
            }
            focusReturnEl = node;
            document.body.appendChild(node);
            cleanupFocusReturnViewport = bindVisualViewportBox(node);
        } catch (e) {
            // Silently ignore template errors.
        }
    };

    /**
     * Remove any active overlay, unblur background, clear focus timers, and restore focus.
     */
    const closeOverlay = () => {
        hideFocusReturnPrompt();
        if (cleanupOverlayViewport) {
            cleanupOverlayViewport();
            cleanupOverlayViewport = null;
        }
        if (state.currentOverlayEl) {
            state.currentOverlayEl.remove();
            state.currentOverlayEl = null;
        }
        state.overlayOpen = false;
        state.modalKind = 'none';
        state.focusLostAt = null;
        if (state.focusTimer) {
            window.clearTimeout(state.focusTimer);
            state.focusTimer = null;
        }
        state.modalClosedAt = Date.now();
        setPageOverlayState(pageContainer, false, false);

        if (state.previousFocus && typeof state.previousFocus.focus === 'function') {
            try {
                state.previousFocus.focus();
            } catch (e) {
                // Ignore focus restoration failure.
            }
        }
        state.previousFocus = null;
        state.lastActivityAt = Date.now();
    };

    /**
     * Display a brief semi-transparent dark overlay (no blur) for minor preventive events.
     *
     * @param {string} eventType Minor event code.
     */
    const showMinorNotice = async(eventType) => {
        if (state.overlayOpen || state.finished) {
            return;
        }
        hideFocusReturnPrompt();
        const msgKey = `minor_msg_${eventType}`;
        const context = {
            headertitle: strMap.modal_header_common,
            subtitle: strMap.minor_notice_title,
            hasbadge: true,
            nocountbadge: strMap.minor_nocount_badge,
            message: strMap[msgKey] || strMap.minor_msg_selection,
            hasnocountnote: true,
            nocountnote: strMap.minor_nocount_note,
            oklabel: strMap.btn_understood,
        };

        try {
            const overlay = await renderTemplateNode('quizaccess_examguardian/minor_notice', context);
            if (!overlay) {
                return;
            }
            state.previousFocus = document.activeElement;
            state.overlayOpen = true;
            state.modalKind = 'minor';
            state.currentOverlayEl = overlay;
            setPageOverlayState(pageContainer, true, true);
            document.body.appendChild(overlay);
            if (cleanupOverlayViewport) {
                cleanupOverlayViewport();
            }
            cleanupOverlayViewport = bindVisualViewportBox(overlay);
            playAlertSound(config.soundurl || '');
            trapFocus(overlay, closeOverlay);

            const closeBtn = overlay.querySelector('[data-action="eg-close-minor"]');
            if (closeBtn) {
                closeBtn.addEventListener('click', closeOverlay);
            }
        } catch (e) {
            // Silently ignore template errors.
        }
    };

    /**
     * Display the blurred dark modal for major violations, inactivity, fullscreen re-entry, network alert, or auto-close.
     *
     * @param {Object} opts Modal rendering options.
     */
    const showMajorModal = async(opts) => {
        hideFocusReturnPrompt();
        if (cleanupOverlayViewport) {
            cleanupOverlayViewport();
            cleanupOverlayViewport = null;
        }
        if (state.currentOverlayEl) {
            state.currentOverlayEl.remove();
            state.currentOverlayEl = null;
        }

        const allowJustification = Boolean(opts.allowJustification && config.logincidents && opts.logId > 0);
        const hasTrackingNote = Boolean(opts.trackingNote);
        const hasRemainingNotice = Boolean(opts.remainingBold && opts.remainingTail);
        const hasStatusNote = Boolean(opts.statusNote);
        const context = {
            headertitle: opts.headerTitle || strMap.modal_header_common,
            subtitle: opts.title,
            hasbadge: Boolean(opts.badgeText),
            badgetext: opts.badgeText || '',
            badgeclass: opts.badgeClass || 'text-bg-warning text-dark',
            haseventtitle: Boolean(opts.eventTitle),
            eventtitle: opts.eventTitle || '',
            haseventdescription: Boolean(opts.eventDescription),
            eventdescription: opts.eventDescription || '',
            hastrackingbox: hasTrackingNote || hasRemainingNotice || hasStatusNote,
            hastrackingnote: hasTrackingNote,
            trackingnote: opts.trackingNote || '',
            hasremainingnotice: hasRemainingNotice,
            remainingbold: opts.remainingBold || '',
            remainingtail: opts.remainingTail || '',
            hasstatusnote: hasStatusNote,
            statusnote: opts.statusNote || '',
            bodytext: opts.bodyText || '',
            allowjustification: allowJustification,
            justificationlink: strMap.justification_link,
            justificationlabel: strMap.justification_label,
            justificationplaceholder: strMap.justification_placeholder,
            timernote: strMap.justification_timer_note,
            art9note: strMap.justification_art9_note,
            submitandreturnlabel: strMap.btn_submit_and_return,
            primarylabel: opts.primaryLabel || strMap.btn_return_test,
        };

        try {
            const overlay = await renderTemplateNode('quizaccess_examguardian/major_modal', context);
            if (!overlay) {
                return;
            }

            if (!state.overlayOpen) {
                state.previousFocus = document.activeElement;
            }
            const modalKind = opts.modalKind || 'major';
            state.overlayOpen = true;
            state.modalKind = modalKind;
            state.currentOverlayEl = overlay;
            state.currentLogId = opts.logId || 0;
            state.lastActivityAt = Date.now();
            setPageOverlayState(pageContainer, true, true);
            document.body.appendChild(overlay);
            cleanupOverlayViewport = bindVisualViewportBox(overlay);
            if (SOUND_MODAL_KINDS.includes(modalKind)) {
                playAlertSound(config.soundurl || '');
            }
            trapFocus(overlay, null);

            const completeAction = () => {
                if (opts.onPrimary) {
                    opts.onPrimary();
                } else {
                    closeOverlay();
                }
            };

            bindJustificationControls(overlay, strMap, state.currentLogId, onSubmitJustification, completeAction);

            const primaryBtn = overlay.querySelector('[data-action="eg-primary-action"]');
            if (primaryBtn) {
                primaryBtn.addEventListener('click', completeAction);
            }
        } catch (e) {
            setPageOverlayState(pageContainer, false, false);
        }
    };

    return {
        closeOverlay,
        showMinorNotice,
        showMajorModal,
        showFocusReturnPrompt,
        hideFocusReturnPrompt,
    };
};
