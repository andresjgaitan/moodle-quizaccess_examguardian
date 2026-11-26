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
 * Active client-side supervision monitor during in-progress Moodle quiz attempts.
 *
 * Implements clean normal UI, minor dark overlays, blurred dark modals for major/inactivity/reentry,
 * legitimate answer & drag-and-drop exclusions, guided multipage fullscreen re-entry,
 * styled console message, server heartbeat, and authoritative auto-close handling.
 *
 * @module     quizaccess_examguardian/monitor
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import * as Str from 'core/str';
import Templates from 'core/templates';
import * as AgentDetector from 'quizaccess_examguardian/agent_detector';

const OVERLAY_COOLDOWN_MS = 8000;
const AGENT_CHECK_COOLDOWN_MS = 15000;
const AGENT_CHECK_INTERVAL_MS = 10000;
const CLIENT_DEBOUNCE_MS = 1800;

/**
 * Generate or retrieve a per-tab session token stored in sessionStorage (isolated per browser tab).
 *
 * @param {number} attemptId Quiz attempt ID.
 * @returns {string}
 */
const getTabToken = (attemptId) => {
    const key = `examguardian_tab_${attemptId}`;
    try {
        let token = window.sessionStorage.getItem(key);
        if (!token) {
            const bytes = new Uint8Array(16);
            if (window.crypto && window.crypto.getRandomValues) {
                window.crypto.getRandomValues(bytes);
            } else {
                for (let i = 0; i < bytes.length; i++) {
                    bytes[i] = Math.floor(Math.random() * 256);
                }
            }
            token = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
            window.sessionStorage.setItem(key, token);
        }
        return token;
    } catch (e) {
        return `fallback_${attemptId}_${Date.now()}`;
    }
};

/**
 * Determine whether an event target is an editable student answer field (essay, shortanswer, TinyMCE/Atto).
 *
 * @param {EventTarget|null} target DOM element.
 * @returns {boolean}
 */
const isEditableAnswerTarget = (target) => {
    if (!target || !(target instanceof Element)) {
        return false;
    }
    if (target.closest('[data-region="eg-major-overlay"], [data-region="eg-minor-overlay"]')) {
        return true;
    }
    const tag = target.tagName.toLowerCase();
    if (tag === 'input' || tag === 'textarea' || tag === 'select') {
        return true;
    }
    if (target.isContentEditable) {
        return true;
    }
    return Boolean(target.closest(
        '[contenteditable="true"], .editor_atto_content, .tox-tinymce, .tox-edit-area, .mce-content-body'
    ));
};

/**
 * Determine whether a target belongs to Moodle native interactive drag-and-drop question types
 * (ddwtos, ddimageortext, ddmarker, ordering) that must never be blocked.
 *
 * @param {EventTarget|null} target DOM element.
 * @returns {boolean}
 */
const isDragAndDropQuestionTarget = (target) => {
    if (!target || !(target instanceof Element)) {
        return false;
    }
    return Boolean(target.closest(
        '.que.ddwtos, .que.ddimageortext, .que.ddmarker, .que.ordering, ' +
        '.draghome, .drag, .drop, .place, .sortableitem, .sortablelist'
    ));
};

/**
 * Determine whether a target belongs to an interactive UI control (links, buttons, flags, quiz nav, overlays)
 * that should never trigger false text-selection or drag notices on a click or tiny pointer jitter.
 *
 * @param {EventTarget|null} target DOM element.
 * @returns {boolean}
 */
const isInteractiveControlTarget = (target) => {
    if (!target || !(target instanceof Element)) {
        return false;
    }
    return Boolean(target.closest(
        'a, button, input, label, select, textarea, .questionflag, ' +
        '[role="button"], [role="link"], .qnbutton, .mod_quiz-next-nav, .mod_quiz-prev-nav, ' +
        '[data-region="eg-major-overlay"], [data-region="eg-minor-overlay"]'
    ));
};

/**
 * Print a calm, styled deterrent message inside the browser developer console (neutral, brand-free).
 *
 * @param {string} title Translated console heading.
 * @param {string} message Translated console message.
 */
const printConsoleMessage = (title, message) => {
    // eslint-disable-next-line no-console
    console.log(
        `%c${title}%c\n${message}`,
        'color:#fff;background:#0f6cbf;font-size:16px;font-weight:bold;padding:4px 10px;border-radius:4px;',
        'font-size:13px;line-height:1.5;padding-top:4px;'
    );
};

/**
 * Check if a newly injected fixed element looks like a third-party browser extension floating overlay.
 *
 * @param {Element} node Candidate DOM element.
 * @returns {boolean}
 */
const isSuspiciousExternalOverlay = (node) => {
    if (!(node instanceof HTMLElement)) {
        return false;
    }
    // Ignore ExamGuardian, Moodle core, Bootstrap, and TinyMCE elements.
    if (
        node.id === 'page' ||
        node.id === 'page-wrapper' ||
        node.classList.contains('quizaccess-examguardian-overlay') ||
        node.closest('.quizaccess-examguardian-overlay, #page, .modal, .popover, .tooltip, .toast, ' +
            '.moodle-dialogue, .tox, .tox-tinymce-aux, .yui3-widget')
    ) {
        return false;
    }
    const style = window.getComputedStyle(node);
    if (style.position !== 'fixed' || style.display === 'none' || style.visibility === 'hidden') {
        return false;
    }
    const zIndex = parseInt(style.zIndex, 10) || 0;
    const rect = node.getBoundingClientRect();
    return zIndex >= 9999 && rect.width >= 80 && rect.height >= 80;
};

/**
 * Lightweight anti-copy/capture protection exclusively for students on review.php.
 *
 * Blocks copy, cut, text selection/drag, right-click, print/PDF, PrintScreen (with blur),
 * and DevTools shortcuts without fullscreen, focus tracking, inactivity, heartbeat, or DB writes.
 *
 * @param {HTMLElement|null} pageContainer Main Moodle page container.
 */
const initReviewProtection = async(pageContainer) => {
    let labels = {
        title: 'Action restricted',
        message: 'You cannot copy this information.',
        ok: 'Understood',
    };
    try {
        const fetched = await Str.get_strings([
            {key: 'minor_notice_title', component: 'quizaccess_examguardian'},
            {key: 'review_copy_blocked', component: 'quizaccess_examguardian'},
            {key: 'btn_understood', component: 'quizaccess_examguardian'},
        ]);
        labels = {title: fetched[0], message: fetched[1], ok: fetched[2]};
    } catch (e) {
        // Keep fallback labels.
    }

    let overlayOpen = false;
    let overlayEl = null;
    let previousFocus = null;
    let lastShownAt = 0;
    let lastMouseButton = -1;

    const setBackgroundState = (active, withBlur) => {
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

    const closeNotice = () => {
        if (overlayEl) {
            overlayEl.remove();
            overlayEl = null;
        }
        overlayOpen = false;
        setBackgroundState(false, false);
        if (previousFocus && typeof previousFocus.focus === 'function') {
            try {
                previousFocus.focus();
            } catch (e) {
                // Ignore focus error.
            }
        }
        previousFocus = null;
    };

    const showReviewNotice = async(withBlur = false) => {
        const now = Date.now();
        if (overlayOpen || (now - lastShownAt) < CLIENT_DEBOUNCE_MS) {
            return;
        }
        lastShownAt = now;
        if (withBlur) {
            setBackgroundState(true, true);
        }

        try {
            const {html} = await Templates.renderForPromise('quizaccess_examguardian/minor_notice', {
                title: labels.title,
                message: labels.message,
                oklabel: labels.ok,
                hasbadge: false,
                hasnocountnote: false,
                blur: withBlur,
            });
            const wrapper = document.createElement('div');
            wrapper.innerHTML = html;
            const node = wrapper.firstElementChild;
            if (!node) {
                setBackgroundState(false, false);
                return;
            }
            previousFocus = document.activeElement;
            overlayOpen = true;
            overlayEl = node;
            setBackgroundState(true, withBlur);
            document.body.appendChild(node);

            const btn = node.querySelector('[data-action="eg-close-minor"]');
            if (btn) {
                btn.focus();
                btn.addEventListener('click', closeNotice);
            }
        } catch (e) {
            setBackgroundState(false, false);
        }
    };

    let selectionDrag = {active: false, notified: false, x: 0, y: 0};

    document.addEventListener('mousedown', (e) => {
        lastMouseButton = e.button;
        if (!overlayOpen && e.button === 0 && !isInteractiveControlTarget(e.target)) {
            selectionDrag = {active: true, notified: false, x: e.clientX, y: e.clientY};
        } else {
            selectionDrag.active = false;
        }
    }, true);

    document.addEventListener('mousemove', (e) => {
        if (!selectionDrag.active || selectionDrag.notified || (e.buttons % 2) !== 1) {
            return;
        }
        if (Math.hypot(e.clientX - selectionDrag.x, e.clientY - selectionDrag.y) >= 12) {
            selectionDrag.notified = true;
            showReviewNotice(false);
        }
    }, {passive: true});

    document.addEventListener('mouseup', () => {
        selectionDrag.active = false;
    }, true);

    window.addEventListener('blur', () => {
        selectionDrag.active = false;
    });

    document.addEventListener('contextmenu', (e) => {
        e.preventDefault();
        showReviewNotice(false);
    });

    document.addEventListener('selectstart', (e) => {
        if (lastMouseButton === 2 || isInteractiveControlTarget(e.target)) {
            return;
        }
        e.preventDefault();
    });

    document.addEventListener('dragstart', (e) => {
        if (isInteractiveControlTarget(e.target)) {
            return;
        }
        e.preventDefault();
        showReviewNotice(false);
    });

    const onCopyCut = (e) => {
        e.preventDefault();
        showReviewNotice(false);
    };
    document.addEventListener('copy', onCopyCut);
    document.addEventListener('cut', onCopyCut);

    window.addEventListener('beforeprint', () => {
        showReviewNotice(false);
    });

    document.addEventListener('keydown', (e) => {
        const key = (e.key || '').toLowerCase();
        const ctrlOrMeta = e.ctrlKey || e.metaKey;

        if (e.key === 'PrintScreen' || e.code === 'PrintScreen') {
            showReviewNotice(true);
            return;
        }

        const blockedCombo =
            e.key === 'F12' ||
            (ctrlOrMeta && ['c', 'x', 'p', 'u'].includes(key)) ||
            (ctrlOrMeta && e.shiftKey && ['i', 'j', 'c'].includes(key)) ||
            (e.metaKey && e.altKey && ['i', 'j', 'c'].includes(key));

        if (blockedCombo) {
            e.preventDefault();
            showReviewNotice(false);
        }
    });

    document.addEventListener('keyup', (e) => {
        if (e.key === 'PrintScreen' || e.code === 'PrintScreen') {
            showReviewNotice(true);
        }
    });
};

/**
 * Initialise ExamGuardian monitoring on an active quiz attempt page (or lightweight review protection).
 *
 * @param {string} configElementId DOM ID of the hidden element holding JSON supervision settings.
 */
export const init = async(configElementId) => {
    const dataEl = document.getElementById(configElementId || 'quizaccess-examguardian-monitor-data');
    if (!dataEl || !dataEl.dataset.config) {
        return;
    }
    let config;
    try {
        config = JSON.parse(dataEl.dataset.config);
    } catch (e) {
        return;
    }
    dataEl.remove();

    const pageContainer = document.getElementById('page') || document.getElementById('page-wrapper');

    // Review & feedback page mode: student-only anti-copy/capture protection with zero DB logging or penalties.
    if (config.reviewonly) {
        await initReviewProtection(pageContainer);
        return;
    }

    const attemptId = Number(config.attemptid);
    const tabToken = getTabToken(attemptId);

    // Immediately blur questions on page load if fullscreen is required and not yet active (no visual flash).
    if (config.requirefullscreen && !document.fullscreenElement && pageContainer) {
        pageContainer.setAttribute('inert', '');
        pageContainer.classList.add('quizaccess-examguardian-content-blurred');
    }

    // Volatile storage keys used only when logincidents is disabled.
    const volatileCountKey = `examguardian_vcount_${attemptId}`;
    const volatileGraceKey = `examguardian_vgrace_${attemptId}`;

    const state = {
        activeCount: Number(config.activecount) || 0,
        graceUsed: Boolean(config.graceused),
        finished: false,
        reviewUrl: config.reviewurl || '',
        overlayOpen: false,
        currentOverlayEl: null,
        previousFocus: null,
        isInternalNav: false,
        focusLostAt: null,
        focusTimer: null,
        lastActivityAt: Date.now(),
        lastEventTimes: {},
        lastOverlayDetectAt: 0,
        lastAgentDetectAt: 0,
        consecutiveHeartbeatFails: 0,
        networkAlertShown: false,
        currentLogId: 0,
        volatileNotified: false,
        modalKind: 'none',
        triggerInFlight: false,
        modalClosedAt: 0,
        lastMajorEventType: '',
    };

    /**
     * Check whether a blocking modal is currently open or an incident request is already in flight.
     *
     * Prevents cascading violations while the student is reading/reacting to an open modal.
     *
     * @returns {boolean}
     */
    const isBlockingModalActive = () => (
        state.finished ||
        state.triggerInFlight ||
        (state.overlayOpen && state.modalKind !== 'minor')
    );

    if (!config.logincidents) {
        try {
            state.activeCount = parseInt(window.sessionStorage.getItem(volatileCountKey), 10) || 0;
            state.graceUsed = window.sessionStorage.getItem(volatileGraceKey) === '1';
        } catch (e) {
            // Keep default 0/false.
        }
    }

    // Preload all required localised strings in a single core/str request.
    const stringKeys = [
        'minor_notice_title', 'minor_nocount_badge', 'minor_nocount_note', 'btn_understood',
        'minor_msg_right_click', 'minor_msg_selection', 'minor_msg_paste',
        'modal_title_warning', 'modal_title_grace', 'modal_title_deterrent', 'modal_title_closed',
        'modal_title_inactivity', 'modal_title_fullscreen_reentry', 'modal_title_network',
        'modal_badge_grace', 'modal_badge_deterrent', 'modal_badge_closed', 'modal_badge_inactivity',
        'modal_badge_reentry', 'modal_badge_network', 'modal_badge_counter', 'modal_badge_limit_exceeded',
        'modal_body_grace', 'modal_body_deterrent', 'modal_body_remaining', 'modal_body_no_autoclose',
        'modal_body_limit_reached_no_autoclose', 'modal_body_closed', 'modal_body_reentry', 'modal_body_network',
        'btn_return_test', 'btn_continue_review', 'btn_enter_fullscreen_continue', 'btn_submit_and_return',
        'justification_link', 'justification_label', 'justification_placeholder',
        'justification_timer_note', 'justification_art9_note',
        'event_focus_loss', 'event_fullscreen_exit', 'event_copy_cut', 'event_print',
        'event_printscreen', 'event_devtools', 'event_overlay', 'event_automation_agent',
        'event_duplicate_session', 'event_inactivity',
    ];

    const strMap = {};
    try {
        const fetched = await Str.get_strings(
            stringKeys.map((key) => ({key, component: 'quizaccess_examguardian'}))
        );
        stringKeys.forEach((key, idx) => {
            strMap[key] = fetched[idx];
        });
    } catch (e) {
        stringKeys.forEach((key) => {
            strMap[key] = key;
        });
    }

    /**
     * Format a Moodle {$a} or {$a->prop} placeholder string on the client.
     *
     * @param {string} template String template.
     * @param {Object|string|number} data Replacement value(s).
     * @returns {string}
     */
    const formatStr = (template, data) => {
        if (!template) {
            return '';
        }
        if (typeof data === 'object' && data !== null) {
            return Object.entries(data).reduce(
                (acc, [k, v]) => acc.replace(new RegExp(`\\{\\$a->${k}\\}`, 'g'), String(v)),
                template
            );
        }
        return template.replace(/\{\$a\}/g, String(data));
    };

    /**
     * Check if a recent client-side duplicate of this event occurred.
     *
     * @param {string} eventType Event code.
     * @returns {boolean}
     */
    const isClientDebounced = (eventType) => {
        const now = Date.now();
        const prev = state.lastEventTimes[eventType] || 0;
        if ((now - prev) < CLIENT_DEBOUNCE_MS) {
            return true;
        }
        state.lastEventTimes[eventType] = now;
        return false;
    };

    /**
     * Apply or remove blur and inertness on the quiz page content behind an active overlay.
     *
     * @param {boolean} active Whether overlay is active.
     * @param {boolean} withBlur Whether to blur the background content.
     */
    const setPageOverlayState = (active, withBlur) => {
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
     * Remove any currently displayed ExamGuardian overlay and restore focus.
     */
    const closeOverlay = () => {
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
        setPageOverlayState(false, false);

        if (state.previousFocus && typeof state.previousFocus.focus === 'function') {
            try {
                state.previousFocus.focus();
            } catch (e) {
                // Ignore focus restoration error.
            }
        }
        state.previousFocus = null;
        state.lastActivityAt = Date.now();
    };

    /**
     * Attach accessible keyboard focus trap inside an overlay element.
     *
     * @param {HTMLElement} overlayEl Rendered overlay root element.
     */
    const trapFocus = (overlayEl) => {
        const getFocusable = () => Array.from(overlayEl.querySelectorAll(
            'button:not([disabled]):not(.d-none), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter((el) => el.offsetParent !== null);

        const initial = getFocusable();
        if (initial.length > 0) {
            initial[initial.length - 1].focus();
        }

        overlayEl.addEventListener('keydown', (e) => {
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
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        });
    };

    /**
     * Show a brief dark semi-transparent overlay (no blur) for minor preventive events.
     *
     * @param {string} eventType Minor event code (right_click, selection, paste).
     */
    const showMinorNotice = async(eventType) => {
        if (state.overlayOpen || state.finished) {
            return;
        }
        const msgKey = `minor_msg_${eventType}`;
        const context = {
            title: strMap.minor_notice_title,
            hasbadge: true,
            nocountbadge: strMap.minor_nocount_badge,
            message: strMap[msgKey] || strMap.minor_msg_selection,
            hasnocountnote: true,
            nocountnote: strMap.minor_nocount_note,
            oklabel: strMap.btn_understood,
            blur: false,
        };

        try {
            const {html} = await Templates.renderForPromise('quizaccess_examguardian/minor_notice', context);
            const wrapper = document.createElement('div');
            wrapper.innerHTML = html;
            const overlay = wrapper.firstElementChild;
            if (!overlay) {
                return;
            }

            state.previousFocus = document.activeElement;
            state.overlayOpen = true;
            state.modalKind = 'minor';
            state.currentOverlayEl = overlay;
            setPageOverlayState(true, false);
            document.body.appendChild(overlay);
            trapFocus(overlay);

            const closeBtn = overlay.querySelector('[data-action="eg-close-minor"]');
            if (closeBtn) {
                closeBtn.addEventListener('click', closeOverlay);
            }
        } catch (e) {
            // Silently ignore template error.
        }
    };

    /**
     * Show the blurred dark modal for major violations, inactivity, fullscreen re-entry, network alert, or auto-close.
     *
     * @param {Object} opts Modal rendering options.
     */
    const showMajorModal = async(opts) => {
        if (state.currentOverlayEl) {
            state.currentOverlayEl.remove();
            state.currentOverlayEl = null;
        }

        const allowJustification = Boolean(opts.allowJustification && config.logincidents && opts.logId > 0);
        const context = {
            title: opts.title,
            hasbadge: Boolean(opts.badgeText),
            badgetext: opts.badgeText || '',
            badgeclass: opts.badgeClass || 'text-bg-warning text-dark',
            eventdescription: opts.eventDescription || '',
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
            const {html} = await Templates.renderForPromise('quizaccess_examguardian/major_modal', context);
            const wrapper = document.createElement('div');
            wrapper.innerHTML = html;
            const overlay = wrapper.firstElementChild;
            if (!overlay) {
                return;
            }

            if (!state.overlayOpen) {
                state.previousFocus = document.activeElement;
            }
            state.overlayOpen = true;
            state.modalKind = opts.modalKind || 'major';
            state.currentOverlayEl = overlay;
            state.currentLogId = opts.logId || 0;
            state.lastActivityAt = Date.now();
            setPageOverlayState(true, true);
            document.body.appendChild(overlay);
            trapFocus(overlay);

            const primaryBtn = overlay.querySelector('[data-action="eg-primary-action"]');
            const toggleJustBtn = overlay.querySelector('[data-action="eg-toggle-justification"]');
            const justPanel = overlay.querySelector('[data-region="eg-justification-panel"]');
            const justInput = overlay.querySelector('[data-region="eg-justification-input"]');
            const charCounter = overlay.querySelector('[data-region="eg-char-counter"]');
            const submitJustBtn = overlay.querySelector('[data-action="eg-submit-justification"]');

            const completeAction = () => {
                if (opts.onPrimary) {
                    opts.onPrimary();
                } else {
                    closeOverlay();
                }
            };

            if (toggleJustBtn && justPanel && justInput && submitJustBtn) {
                toggleJustBtn.addEventListener('click', () => {
                    const expanded = justPanel.classList.toggle('d-none') === false;
                    toggleJustBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                    submitJustBtn.classList.toggle('d-none', !expanded);
                    if (expanded) {
                        justInput.focus();
                    }
                });

                justInput.addEventListener('input', () => {
                    if (charCounter) {
                        charCounter.textContent = `${justInput.value.length}/300`;
                    }
                });

                submitJustBtn.addEventListener('click', async() => {
                    const text = justInput.value.trim();
                    submitJustBtn.disabled = true;
                    if (text !== '' && state.currentLogId > 0) {
                        try {
                            await Ajax.call([{
                                methodname: 'quizaccess_examguardian_submit_justification',
                                args: {
                                    logid: state.currentLogId,
                                    justification: text.slice(0, 300),
                                },
                            }])[0];
                        } catch (e) {
                            // Never trap the student if saving justification fails.
                        }
                    }
                    completeAction();
                });
            }

            if (primaryBtn) {
                primaryBtn.addEventListener('click', completeAction);
            }
        } catch (e) {
            setPageOverlayState(false, false);
        }
    };

    /**
     * Call unified server sync endpoint (heartbeat + single session + optional incident logging).
     *
     * @param {string} eventType Optional event code.
     * @param {number} duration Optional duration in seconds.
     * @param {boolean} isInit True on initial page load so resumed tabs claim ownership cleanly.
     * @returns {Promise<Object|null>}
     */
    const syncWithServer = async(eventType = '', duration = 0, isInit = false) => {
        if (!config.logincidents || state.finished) {
            return null;
        }
        try {
            const response = await Ajax.call([{
                methodname: 'quizaccess_examguardian_sync',
                args: {
                    attemptid: attemptId,
                    tabtoken: tabToken,
                    eventtype: eventType,
                    duration: Math.max(0, Math.round(duration || 0)),
                    isinit: Boolean(isInit),
                },
            }])[0];

            state.consecutiveHeartbeatFails = 0;
            state.networkAlertShown = false;

            if (response) {
                state.activeCount = Number(response.activecount) || 0;
                state.graceUsed = Boolean(response.graceused);
                if (response.finished) {
                    state.finished = true;
                    state.reviewUrl = response.reviewurl || state.reviewUrl;
                }
            }
            return response;
        } catch (e) {
            state.consecutiveHeartbeatFails++;
            if (state.consecutiveHeartbeatFails >= 2 && !state.networkAlertShown && !state.overlayOpen) {
                state.networkAlertShown = true;
                showMajorModal({
                    modalKind: 'network',
                    title: strMap.modal_title_network,
                    badgeText: strMap.modal_badge_network,
                    badgeClass: 'text-bg-secondary',
                    eventDescription: strMap.modal_title_network,
                    bodyText: strMap.modal_body_network,
                    primaryLabel: strMap.btn_return_test,
                    allowJustification: false,
                    onPrimary: closeOverlay,
                });
            }
            return null;
        }
    };

    /**
     * Request fullscreen if required by quiz settings and return cleanly to the test.
     * If returning from a duplicate_session modal, reclaims session cleanly on server (isInit = true).
     */
    const returnToTestAction = () => {
        const wasDuplicate = state.lastMajorEventType === 'duplicate_session';
        state.lastMajorEventType = '';
        closeOverlay();
        if (wasDuplicate && config.logincidents && !state.finished) {
            syncWithServer('', 0, true);
        }
        if (config.requirefullscreen && !document.fullscreenElement && document.documentElement.requestFullscreen) {
            document.documentElement.requestFullscreen().catch(() => {
                // Browser may require an explicit gesture; next fullscreen check will guide the student.
            });
        }
    };

    /**
     * Process a major supervision event (server-authoritative when logging ON, volatile when logging OFF).
     *
     * @param {string} eventType Whitelisted major event code.
     * @param {number} duration Optional seconds away.
     */
    const triggerMajorEvent = async(eventType, duration = 0) => {
        if (isBlockingModalActive() || state.isInternalNav || isClientDebounced(eventType)) {
            return;
        }

        state.triggerInFlight = true;
        state.lastMajorEventType = eventType;

        try {
            // Immediate background blur while processing to protect exam content.
            setPageOverlayState(true, true);

            let logId = 0;
            let recordedStatus = '';

            if (config.logincidents) {
                const resp = await syncWithServer(eventType, duration);
                if (resp) {
                    logId = Number(resp.logid) || 0;
                    recordedStatus = resp.status || '';
                }
            } else {
                // Volatile in-browser counter when incident logging is disabled (ZERO DB writes).
                if (config.isdeterrent) {
                    recordedStatus = 'info';
                } else if (config.initialgrace && !state.graceUsed) {
                    state.graceUsed = true;
                    recordedStatus = 'grace';
                    try {
                        window.sessionStorage.setItem(volatileGraceKey, '1');
                    } catch (e) {
                        // Ignore storage restriction.
                    }
                } else {
                    state.activeCount++;
                    recordedStatus = 'active';
                    try {
                        window.sessionStorage.setItem(volatileCountKey, String(state.activeCount));
                    } catch (e) {
                        // Ignore storage restriction.
                    }
                    if (config.autoclose && config.maxwarnings > 0 && state.activeCount >= config.maxwarnings) {
                        try {
                            const fin = await Ajax.call([{
                                methodname: 'quizaccess_examguardian_finish_attempt',
                                args: {attemptid: attemptId},
                            }])[0];
                            if (fin && fin.finished) {
                                state.finished = true;
                                state.reviewUrl = fin.reviewurl || state.reviewUrl;
                            }
                        } catch (e) {
                            // Fall through to show warning modal.
                        }
                    } else if (
                        config.notifyteacher &&
                        config.maxwarnings > 0 &&
                        state.activeCount >= config.maxwarnings &&
                        !state.volatileNotified
                    ) {
                        state.volatileNotified = true;
                        Ajax.call([{
                            methodname: 'quizaccess_examguardian_sync',
                            args: {
                                attemptid: attemptId,
                                tabtoken: tabToken,
                                eventtype: 'limit_reached',
                                duration: 0,
                            },
                        }])[0].catch(() => {
                            // Never block student if notification request fails.
                        });
                    }
                }
            }

            const eventLabel = strMap[`event_${eventType}`] || eventType;

            if (state.finished) {
                await showMajorModal({
                    modalKind: 'closed',
                    title: strMap.modal_title_closed,
                    badgeText: strMap.modal_badge_closed,
                    badgeClass: 'text-bg-danger',
                    eventDescription: eventLabel,
                    bodyText: (config.messages && config.messages.closed) || strMap.modal_body_closed,
                    primaryLabel: strMap.btn_continue_review,
                    allowJustification: true,
                    logId,
                    onPrimary: () => {
                        window.location.href = state.reviewUrl || window.location.href;
                    },
                });
                return;
            }

            if (config.isdeterrent || recordedStatus === 'info') {
                await showMajorModal({
                    modalKind: 'major',
                    title: strMap.modal_title_deterrent,
                    badgeText: strMap.modal_badge_deterrent,
                    badgeClass: 'text-bg-info text-white',
                    eventDescription: eventLabel,
                    bodyText: config.messages.modal || strMap.modal_body_deterrent,
                    primaryLabel: strMap.btn_return_test,
                    allowJustification: true,
                    logId,
                    onPrimary: returnToTestAction,
                });
                return;
            }

            if (recordedStatus === 'grace') {
                await showMajorModal({
                    modalKind: 'major',
                    title: strMap.modal_title_grace,
                    badgeText: strMap.modal_badge_grace,
                    badgeClass: 'text-bg-warning text-dark',
                    eventDescription: eventLabel,
                    bodyText: strMap.modal_body_grace,
                    primaryLabel: strMap.btn_return_test,
                    allowJustification: true,
                    logId,
                    onPrimary: returnToTestAction,
                });
                return;
            }

            const max = Number(config.maxwarnings) || 0;
            const remaining = max > 0 ? Math.max(0, max - state.activeCount) : -1;
            const limitReachedNoAutoClose = max > 0 && !config.autoclose && state.activeCount >= max;

            let badgeText = '';
            let badgeClass = 'text-bg-warning text-dark';
            let bodyText = config.messages.modal || '';

            if (limitReachedNoAutoClose) {
                badgeText = strMap.modal_badge_limit_exceeded;
                badgeClass = 'text-bg-danger';
                bodyText = strMap.modal_body_limit_reached_no_autoclose;
            } else {
                if (max > 0) {
                    badgeText = formatStr(strMap.modal_badge_counter, {current: state.activeCount, max});
                }
                badgeClass = remaining <= 1 && max > 0 ? 'text-bg-danger' : 'text-bg-warning text-dark';
                if (max > 0 && config.autoclose) {
                    bodyText = formatStr(strMap.modal_body_remaining, {
                        current: state.activeCount,
                        max,
                        remaining,
                    });
                } else if (max > 0) {
                    bodyText = formatStr(strMap.modal_body_no_autoclose, {
                        current: state.activeCount,
                        max,
                    });
                }
            }

            await showMajorModal({
                modalKind: 'major',
                title: strMap.modal_title_warning,
                badgeText,
                badgeClass,
                eventDescription: eventLabel,
                bodyText,
                primaryLabel: strMap.btn_return_test,
                allowJustification: true,
                logId,
                onPrimary: returnToTestAction,
            });
        } finally {
            state.triggerInFlight = false;
        }
    };

    /**
     * Trigger a minor preventive event (dark overlay only, never counts towards limit).
     *
     * @param {string} eventType Minor event code.
     */
    const triggerMinorEvent = (eventType) => {
        if (state.finished || isClientDebounced(eventType)) {
            return;
        }
        showMinorNotice(eventType);
        if (config.logincidents) {
            syncWithServer(eventType, 0);
        }
    };

    /**
     * Mark legitimate internal Moodle quiz navigation so page transitions never trigger false violations.
     */
    const markInternalNavigation = () => {
        state.isInternalNav = true;
        if (state.focusTimer) {
            window.clearTimeout(state.focusTimer);
            state.focusTimer = null;
        }
        state.focusLostAt = null;
        if (!state.overlayOpen && !state.triggerInFlight) {
            setPageOverlayState(false, false);
        }
        try {
            window.sessionStorage.setItem('examguardian_nav_ts', String(Date.now()));
        } catch (e) {
            // Ignore storage restriction.
        }
        window.setTimeout(() => {
            state.isInternalNav = false;
        }, 4000);
    };

    // Detect internal quiz navigation (next/previous page, quiz nav block buttons, summary/finish form submit).
    document.addEventListener('click', (e) => {
        const navEl = e.target.closest(
            'input[name="next"], input[name="previous"], .mod_quiz-next-nav, .mod_quiz-prev-nav, ' +
            '.qnbutton, .endtestlink, a[href*="attempt.php"], a[href*="summary.php"], ' +
            'button[type="submit"], input[type="submit"]'
        );
        if (navEl && !navEl.closest('[data-region="eg-major-overlay"], [data-region="eg-minor-overlay"]')) {
            markInternalNavigation();
        }
    }, true);

    document.addEventListener('submit', (e) => {
        if (e.target && (e.target.id === 'responseform' || e.target.action.includes('processattempt.php'))) {
            markInternalNavigation();
        }
    }, true);

    // Track last pressed mouse button so right-click (button 2) never triggers false selection notices in Chrome.
    let lastMouseButton = -1;
    document.addEventListener('mousedown', (e) => {
        lastMouseButton = e.button;
    }, true);

    // 1. Styled console deterrent message (neutral, brand-free heading).
    const consoleTitle = (config.messages && config.messages.consoleTitle) || 'Exam Supervision Notice';
    if (config.detectdevtools && config.messages && config.messages.console) {
        printConsoleMessage(consoleTitle, config.messages.console);
    }

    // 2. Right click (minor).
    if (config.detectrightclick) {
        document.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            triggerMinorEvent('right_click');
        });
    }

    // 3. Text selection (12 px drag threshold) and drag outside answer boxes, drag-and-drop questions, and UI controls (minor).
    if (config.detectselection) {
        let selectionDrag = {active: false, notified: false, x: 0, y: 0};

        document.addEventListener('mousedown', (e) => {
            if (!state.overlayOpen &&
                !state.finished &&
                e.button === 0 &&
                !isEditableAnswerTarget(e.target) &&
                !isDragAndDropQuestionTarget(e.target) &&
                !isInteractiveControlTarget(e.target)
            ) {
                selectionDrag = {active: true, notified: false, x: e.clientX, y: e.clientY};
            } else {
                selectionDrag.active = false;
            }
        }, true);

        document.addEventListener('mousemove', (e) => {
            if (!selectionDrag.active || selectionDrag.notified || (e.buttons % 2) !== 1) {
                return;
            }
            if (Math.hypot(e.clientX - selectionDrag.x, e.clientY - selectionDrag.y) >= 12) {
                selectionDrag.notified = true;
                triggerMinorEvent('selection');
            }
        }, {passive: true});

        document.addEventListener('mouseup', () => {
            selectionDrag.active = false;
        }, true);

        window.addEventListener('blur', () => {
            selectionDrag.active = false;
        });

        document.addEventListener('selectstart', (e) => {
            if (lastMouseButton === 2 ||
                isEditableAnswerTarget(e.target) ||
                isDragAndDropQuestionTarget(e.target) ||
                isInteractiveControlTarget(e.target)
            ) {
                return;
            }
            e.preventDefault();
        });

        document.addEventListener('dragstart', (e) => {
            if (isEditableAnswerTarget(e.target) ||
                isDragAndDropQuestionTarget(e.target) ||
                isInteractiveControlTarget(e.target)
            ) {
                return;
            }
            e.preventDefault();
            triggerMinorEvent('selection');
        });
    }

    // 4. Paste in open questions (minor).
    if (config.detectpaste) {
        document.addEventListener('paste', (e) => {
            if (e.target && e.target.closest && e.target.closest('[data-region="eg-major-overlay"]')) {
                return;
            }
            e.preventDefault();
            triggerMinorEvent('paste');
        });
    }

    // 5. Copy / Cut outside student answer boxes (MAJOR).
    if (config.detectcopycut) {
        const onCopyCut = (e) => {
            if (isEditableAnswerTarget(e.target)) {
                return;
            }
            e.preventDefault();
            triggerMajorEvent('copy_cut', 0);
        };
        document.addEventListener('copy', onCopyCut);
        document.addEventListener('cut', onCopyCut);
    }

    // 6. Keyboard shortcuts: Print (Ctrl+P), PrintScreen, DevTools (F12, Ctrl+Shift+I/J/C, Ctrl+U), Ctrl+C/X.
    document.addEventListener('keydown', (e) => {
        const key = (e.key || '').toLowerCase();
        const ctrlOrMeta = e.ctrlKey || e.metaKey;

        if (config.detectprint && ctrlOrMeta && key === 'p') {
            e.preventDefault();
            triggerMajorEvent('print', 0);
            return;
        }

        if (config.detectprintscreen && (e.key === 'PrintScreen' || e.code === 'PrintScreen')) {
            setPageOverlayState(true, true);
            triggerMajorEvent('printscreen', 0);
            return;
        }

        if (config.detectdevtools) {
            const isDevToolsShortcut =
                e.key === 'F12' ||
                (ctrlOrMeta && e.shiftKey && ['i', 'j', 'c'].includes(key)) ||
                (e.metaKey && e.altKey && ['i', 'j', 'c'].includes(key)) ||
                (ctrlOrMeta && key === 'u');
            if (isDevToolsShortcut) {
                e.preventDefault();
                if (config.messages && config.messages.console) {
                    printConsoleMessage(consoleTitle, config.messages.console);
                }
                triggerMajorEvent('devtools', 0);
                return;
            }
        }

        if (config.detectcopycut && ctrlOrMeta && (key === 'c' || key === 'x') && !isEditableAnswerTarget(e.target)) {
            e.preventDefault();
            triggerMajorEvent('copy_cut', 0);
        }
    });

    if (config.detectprintscreen) {
        document.addEventListener('keyup', (e) => {
            if (e.key === 'PrintScreen' || e.code === 'PrintScreen') {
                setPageOverlayState(true, true);
                triggerMajorEvent('printscreen', 0);
            }
        });
    }

    if (config.detectprint) {
        window.addEventListener('beforeprint', () => {
            triggerMajorEvent('print', 0);
        });
    }

    // 7. Tab switch / window focus loss with configurable grace seconds (MAJOR).
    if (config.detectfocus) {
        const graceMs = Math.max(0, Number(config.focusgrace) || 0) * 1000;

        const handleFocusLeave = () => {
            if (isBlockingModalActive() || state.isInternalNav || state.focusLostAt !== null ||
                (Date.now() - state.modalClosedAt) < 1200
            ) {
                return;
            }
            state.focusLostAt = Date.now();
            state.lastActivityAt = Date.now();
            // Immediately blur exam content as soon as window/tab loses focus.
            setPageOverlayState(true, true);

            if (state.focusTimer) {
                window.clearTimeout(state.focusTimer);
            }
            // Trigger incident & modal immediately once courtesy grace expires (without waiting for focus return).
            state.focusTimer = window.setTimeout(() => {
                if (state.focusLostAt !== null && !state.isInternalNav && !isBlockingModalActive()) {
                    const elapsedMs = Date.now() - state.focusLostAt;
                    state.focusLostAt = null;
                    state.focusTimer = null;
                    triggerMajorEvent('focus_loss', Math.max(1, Math.ceil(elapsedMs / 1000)));
                } else {
                    state.focusTimer = null;
                }
            }, graceMs);
        };

        const handleFocusReturn = () => {
            state.lastActivityAt = Date.now();
            // If focus returned BEFORE graceMs elapsed, cancel timer and unblur cleanly with zero incident.
            if (state.focusTimer) {
                window.clearTimeout(state.focusTimer);
                state.focusTimer = null;
                state.focusLostAt = null;
                if (!state.overlayOpen && !state.triggerInFlight) {
                    setPageOverlayState(false, false);
                }
                return;
            }
            // If focusTimer already fired, modal is already displayed (state.focusLostAt === null): do nothing.
            if (state.focusLostAt === null) {
                return;
            }
            state.focusLostAt = null;
        };

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                handleFocusLeave();
            } else {
                handleFocusReturn();
            }
        });
        window.addEventListener('blur', handleFocusLeave);
        window.addEventListener('focus', handleFocusReturn);
    }

    // 8. Fullscreen enforcement with guided multipage re-entry without penalty.
    if (config.requirefullscreen) {
        document.addEventListener('fullscreenchange', () => {
            if (!document.fullscreenElement && !state.isInternalNav && !isBlockingModalActive() &&
                (Date.now() - state.modalClosedAt) >= 1200
            ) {
                triggerMajorEvent('fullscreen_exit', 0);
            }
        });

        // On attempt page load (fresh start or multipage navigation), guide student into fullscreen neutrally.
        if (!document.fullscreenElement) {
            showMajorModal({
                modalKind: 'reentry',
                title: strMap.modal_title_fullscreen_reentry,
                badgeText: strMap.modal_badge_reentry,
                badgeClass: 'text-bg-primary',
                eventDescription: strMap.modal_title_fullscreen_reentry,
                bodyText: strMap.modal_body_reentry,
                primaryLabel: strMap.btn_enter_fullscreen_continue,
                allowJustification: false,
                onPrimary: returnToTestAction,
            });
        }
    }

    // 9. Configurable inactivity detection (minor/informative with blurred calm modal, never adds violations).
    if (config.detectinactivity) {
        const inactivityMs = Math.max(5, Number(config.inactivityseconds) || 15) * 1000;
        let lastThrottle = 0;

        const markActive = () => {
            const now = Date.now();
            if ((now - lastThrottle) > 500) {
                lastThrottle = now;
                state.lastActivityAt = now;
            }
        };

        ['keydown', 'mousemove', 'mousedown', 'scroll', 'touchstart', 'click'].forEach((evt) => {
            document.addEventListener(evt, markActive, {passive: true});
        });

        window.setInterval(() => {
            if (isBlockingModalActive() || state.overlayOpen || state.focusLostAt !== null ||
                document.hidden || !document.hasFocus()
            ) {
                return;
            }
            const idleMs = Date.now() - state.lastActivityAt;
            if (idleMs >= inactivityMs) {
                state.lastActivityAt = Date.now();
                // Inactivity shows a friendly blurred reminder only: never counts as violation and never writes to DB.
                showMajorModal({
                    modalKind: 'inactivity',
                    title: strMap.modal_title_inactivity,
                    badgeText: strMap.modal_badge_inactivity,
                    badgeClass: 'text-bg-info text-white',
                    eventDescription: strMap.event_inactivity,
                    bodyText: (config.messages && config.messages.inactivity) || '',
                    primaryLabel: strMap.btn_return_test,
                    allowJustification: false,
                    onPrimary: returnToTestAction,
                });
            }
        }, 2000);
    }

    // 10. Floating external overlay heuristic (MutationObserver on document.body).
    if (config.detectoverlays && window.MutationObserver) {
        const observer = new MutationObserver((mutations) => {
            if (state.finished || (Date.now() - state.lastOverlayDetectAt) < OVERLAY_COOLDOWN_MS) {
                return;
            }
            for (const m of mutations) {
                for (const node of m.addedNodes) {
                    if (isSuspiciousExternalOverlay(node)) {
                        state.lastOverlayDetectAt = Date.now();
                        node.style.setProperty('display', 'none', 'important');
                        triggerMajorEvent('overlay', 0);
                        return;
                    }
                }
            }
        });
        observer.observe(document.body, {childList: true});
    }

    // 10b. Automated browsers, autonomous AI agents, and runtime JS integrity check.
    if (config.detectagents) {
        const integrityBaseline = AgentDetector.createIntegrityBaseline();

        const runAgentIntegrityCheck = () => {
            if (isBlockingModalActive() || state.isInternalNav) {
                return;
            }
            const now = Date.now();
            if ((now - state.lastAgentDetectAt) < AGENT_CHECK_COOLDOWN_MS) {
                return;
            }
            const agentResult = AgentDetector.detectAutomationOrAgent();
            if (agentResult.detected || AgentDetector.isIntegrityTampered(integrityBaseline)) {
                state.lastAgentDetectAt = now;
                triggerMajorEvent('automation_agent', 0);
            }
        };

        runAgentIntegrityCheck();
        window.setInterval(runAgentIntegrityCheck, AGENT_CHECK_INTERVAL_MS);
    }

    // 10c. Instant same-browser concurrent tab detection via BroadcastChannel (zero false positives when old tab was closed).
    if (config.detectsession && typeof window.BroadcastChannel === 'function') {
        try {
            const channel = new window.BroadcastChannel(`examguardian_attempt_${attemptId}`);
            channel.addEventListener('message', (e) => {
                if (state.finished || !e.data || e.data.token === tabToken) {
                    return;
                }
                if (e.data.type === 'claim') {
                    // Another tab just opened while this tab is still alive -> reply alive & report duplicate session.
                    channel.postMessage({type: 'alive', token: tabToken});
                    triggerMajorEvent('duplicate_session', 0);
                } else if (e.data.type === 'alive') {
                    // An older tab is confirmed alive right now -> report duplicate session immediately.
                    triggerMajorEvent('duplicate_session', 0);
                }
            });
            channel.postMessage({type: 'claim', token: tabToken});
            window.addEventListener('pagehide', () => {
                channel.close();
            });
        } catch (e) {
            // Ignore BroadcastChannel errors in restricted contexts; server heartbeat remains active.
        }
    }

    // 11. Initial sync (isInit=true to claim ownership cleanly) and periodic heartbeat (isInit=false).
    if (config.logincidents) {
        const checkSyncResponse = (resp) => {
            if (!resp) {
                return;
            }
            if (resp.finished) {
                showMajorModal({
                    modalKind: 'closed',
                    title: strMap.modal_title_closed,
                    badgeText: strMap.modal_badge_closed,
                    badgeClass: 'text-bg-danger',
                    eventDescription: strMap.modal_title_closed,
                    bodyText: (config.messages && config.messages.closed) || strMap.modal_body_closed,
                    primaryLabel: strMap.btn_continue_review,
                    allowJustification: false,
                    onPrimary: () => {
                        window.location.href = resp.reviewurl || state.reviewUrl || window.location.href;
                    },
                });
            } else if (resp.duplicatesession && !isBlockingModalActive()) {
                state.lastMajorEventType = 'duplicate_session';
                const max = Number(config.maxwarnings) || 0;
                const limitReachedNoAutoClose = max > 0 && !config.autoclose && Number(resp.activecount) >= max;
                const dupBadgeText = limitReachedNoAutoClose
                    ? strMap.modal_badge_limit_exceeded
                    : (max > 0 ? formatStr(strMap.modal_badge_counter, {current: resp.activecount, max}) : '');
                const dupBodyText = limitReachedNoAutoClose
                    ? strMap.modal_body_limit_reached_no_autoclose
                    : (config.messages.modal || strMap.event_duplicate_session);

                showMajorModal({
                    modalKind: 'major',
                    title: strMap.modal_title_warning,
                    badgeText: dupBadgeText,
                    badgeClass: 'text-bg-danger',
                    eventDescription: strMap.event_duplicate_session,
                    bodyText: dupBodyText,
                    primaryLabel: strMap.btn_return_test,
                    allowJustification: true,
                    logId: resp.logid || 0,
                    onPrimary: returnToTestAction,
                });
            }
        };

        // Initial load passes isInit=true so resuming an attempt after closing a tab never causes a false positive.
        syncWithServer('', 0, true).then(checkSyncResponse);

        const hbMs = Math.max(10, Number(config.heartbeatinterval) || 20) * 1000;
        window.setInterval(() => {
            if (!state.finished && !isBlockingModalActive()) {
                syncWithServer('', 0, false).then(checkSyncResponse);
            }
        }, hbMs);
    }
};
