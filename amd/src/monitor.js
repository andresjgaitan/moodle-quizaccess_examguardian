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
 * Active client-side supervision orchestrator during in-progress Moodle quiz attempts
 * and lightweight student-only anti-copy/capture protection on review.php.
 *
 * Delegates modal/focus management to quizaccess_examguardian/overlay and
 * server/BroadcastChannel sync to quizaccess_examguardian/session_sync.
 *
 * @module     quizaccess_examguardian/monitor
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as Str from 'core/str';
import * as AgentDetector from 'quizaccess_examguardian/agent_detector';
import {
    bindVisualViewportBox,
    createOverlayController,
    formatStr,
    getPageContainer,
    playAlertSound,
    renderTemplateNode,
    safeSameOriginUrl,
    setPageOverlayState,
    trapFocus,
} from 'quizaccess_examguardian/overlay';
import {createSessionSync, getTabToken} from 'quizaccess_examguardian/session_sync';

const OVERLAY_COOLDOWN_MS = 8000;
const AGENT_CHECK_COOLDOWN_MS = 15000;
const AGENT_CHECK_INTERVAL_MS = 10000;
const CLIENT_DEBOUNCE_MS = 1800;
const IFRAME_BLUR_CHECK_MS = 50;

const CHAINABLE_OVER_MODAL = {
    minor: ['focus_loss', 'devtools', 'print', 'overlay', 'automation_agent', 'duplicate_session'],
    major: ['focus_loss', 'devtools', 'print', 'overlay', 'automation_agent', 'duplicate_session'],
    inactivity: ['focus_loss', 'devtools', 'print', 'overlay', 'automation_agent', 'duplicate_session'],
    reentry: ['devtools', 'print', 'overlay', 'automation_agent', 'duplicate_session'],
    network: ['devtools', 'print'],
};

/**
 * Determine whether a candidate event type may trigger over the currently active modal
 * according to the compatibility matrix.
 *
 * @param {Object} state Shared monitor state.
 * @param {string} eventType Candidate event type code.
 * @returns {boolean} True when the event is allowed to trigger right now.
 */
const canEventTriggerOverActiveModal = (state, eventType) => {
    if (state.finished || state.triggerInFlight) {
        return false;
    }
    if (!state.overlayOpen) {
        return true;
    }
    if (state.modalKind === 'closed') {
        return false;
    }
    const allowed = CHAINABLE_OVER_MODAL[state.modalKind];
    return Array.isArray(allowed) && allowed.includes(eventType);
};

/**
 * Exit browser fullscreen cleanly when an attempt finishes, ignoring browser rejections.
 */
const exitFullscreenSafely = () => {
    if (document.fullscreenElement && typeof document.exitFullscreen === 'function') {
        document.exitFullscreen().catch(() => null);
    }
};

const MONITOR_STRING_KEYS = [
    'modal_header_common', 'modal_common_tracking_note',
    'minor_notice_title', 'minor_nocount_badge', 'minor_nocount_note', 'btn_understood',
    'minor_msg_right_click', 'minor_msg_selection', 'minor_msg_paste',
    'modal_title_warning', 'modal_title_grace', 'modal_title_deterrent', 'modal_title_closed',
    'modal_title_inactivity', 'modal_title_fullscreen_reentry', 'modal_title_network',
    'modal_badge_grace', 'modal_badge_deterrent', 'modal_badge_closed', 'modal_badge_inactivity',
    'modal_badge_reentry', 'modal_badge_network', 'modal_badge_counter', 'modal_badge_limit_exceeded',
    'modal_body_grace', 'modal_body_deterrent', 'modal_body_remaining', 'modal_body_no_autoclose',
    'modal_body_limit_reached_no_autoclose', 'modal_body_closed', 'modal_body_reentry', 'modal_body_network',
    'modal_remaining_bold', 'modal_remaining_tail',
    'btn_return_test', 'btn_continue_review', 'btn_enter_fullscreen_continue', 'btn_submit_and_return',
    'justification_link', 'justification_label', 'justification_placeholder',
    'justification_timer_note', 'justification_art9_note',
    'justification_chars_remaining', 'justification_chars_limit',
    'event_focus_loss', 'event_fullscreen_exit', 'event_copy_cut', 'event_print',
    'event_printscreen', 'event_devtools', 'event_overlay', 'event_automation_agent',
    'event_duplicate_session', 'event_inactivity',
    'event_desc_focus_loss', 'event_desc_fullscreen_exit', 'event_desc_inactivity', 'event_desc_copy_cut', 'event_desc_print',
    'event_desc_printscreen', 'event_desc_devtools', 'event_desc_overlay', 'event_desc_automation_agent',
    'event_desc_duplicate_session', 'focus_return_prompt',
];

/**
 * Determine whether an event target is an editable student answer field (essay, shortanswer, TinyMCE/Atto).
 *
 * @param {EventTarget|null} target DOM element.
 * @returns {boolean} True if target is an editable student answer input or ExamGuardian overlay.
 */
const isEditableAnswerTarget = (target) => {
    if (!target || !(target instanceof Element)) {
        return false;
    }
    if (target.closest('[data-region="eg-major-overlay"], [data-region="eg-minor-overlay"]')) {
        return true;
    }
    const tag = target.tagName.toLowerCase();
    if (tag === 'input' || tag === 'textarea' || tag === 'select' || target.isContentEditable) {
        return true;
    }
    return Boolean(target.closest(
        '[contenteditable="true"], .editor_atto_content, .tox-tinymce, .tox-edit-area, .mce-content-body'
    ));
};

/**
 * Determine whether a target belongs to Moodle native interactive drag-and-drop question types.
 *
 * @param {EventTarget|null} target DOM element.
 * @returns {boolean} True when target is inside a drag-and-drop or ordering question.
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
 * Determine whether a target belongs to an interactive UI control that should never trigger false notices.
 *
 * @param {EventTarget|null} target DOM element.
 * @returns {boolean} True when target is an interactive control.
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
 * Check whether browser focus moved into a same-origin iframe belonging to the quiz (e.g. TinyMCE editor).
 *
 * @param {HTMLElement|null} pageContainer Top-level Moodle page wrapper.
 * @returns {boolean} True when document.activeElement is a same-origin quiz/editor iframe.
 */
const isFocusInsideQuizIframe = (pageContainer) => {
    const active = document.activeElement;
    if (!active || active.tagName !== 'IFRAME') {
        return false;
    }
    const inQuizForm = Boolean(active.closest(
        '#responseform, .tox-tinymce, .tox-edit-area, .editor_atto, .editor_atto_wrap'
    ));
    const inPage = Boolean(pageContainer && pageContainer.contains(active));
    if (!inQuizForm && !inPage) {
        return false;
    }
    try {
        return Boolean(active.contentDocument);
    } catch (e) {
        return false;
    }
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
 * Check whether a newly injected fixed element looks like a third-party browser extension overlay.
 *
 * Explicitly preserves assistive technology live regions (role="status", role="alert", aria-live) (AT-02).
 *
 * @param {Node} node Candidate DOM node.
 * @returns {boolean} True when the node matches suspicious external floating panel heuristics.
 */
const isSuspiciousExternalOverlay = (node) => {
    if (!(node instanceof HTMLElement)) {
        return false;
    }
    const role = (node.getAttribute('role') || '').toLowerCase();
    if (role === 'status' || role === 'alert' || node.hasAttribute('aria-live')) {
        return false;
    }
    if (
        node.id === 'page' ||
        node.id === 'page-wrapper' ||
        node.classList.contains('quizaccess-examguardian-overlay') ||
        node.closest('.quizaccess-examguardian-overlay, #page, .modal, .popover, .tooltip, .toast, ' +
            '.moodle-dialogue, .tox, .tox-tinymce-aux, .yui3-widget, [aria-live], [role="status"], [role="alert"]')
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
 * Load all monitor strings in a single core/str batch request.
 *
 * @returns {Promise<Object>} Keyed strings map.
 */
const loadMonitorStrings = async() => {
    const strMap = {};
    try {
        const fetched = await Str.get_strings(
            MONITOR_STRING_KEYS.map((key) => ({key, component: 'quizaccess_examguardian'}))
        );
        MONITOR_STRING_KEYS.forEach((key, idx) => {
            strMap[key] = fetched[idx];
        });
    } catch (e) {
        MONITOR_STRING_KEYS.forEach((key) => {
            strMap[key] = key;
        });
    }
    return strMap;
};

/**
 * Check whether a keyboard event matches a DevTools / source-inspection shortcut (ACC-07).
 *
 * Excludes Ctrl/Cmd+U inside editable answer targets (underline in TinyMCE/Atto)
 * and requires F12 without modifiers.
 *
 * @param {KeyboardEvent} e Keyboard event.
 * @returns {boolean} True if event is a blocked inspection shortcut.
 */
const isDevToolsShortcut = (e) => {
    const key = (e.key || '').toLowerCase();
    const ctrlOrMeta = e.ctrlKey || e.metaKey;
    const bareF12 = e.key === 'F12' && !e.ctrlKey && !e.altKey && !e.metaKey && !e.shiftKey;
    const inspectorCombo = (ctrlOrMeta && e.shiftKey && ['i', 'j', 'c'].includes(key)) ||
        (e.metaKey && e.altKey && ['i', 'j', 'c'].includes(key));
    const viewSourceCombo = ctrlOrMeta && !e.shiftKey && !e.altKey && key === 'u' && !isEditableAnswerTarget(e.target);

    return bareF12 || inspectorCombo || viewSourceCombo;
};

/**
 * Check whether a keyboard event matches a screenshot or browser web-capture shortcut.
 *
 * Covers PrintScreen, Ctrl/Cmd+Shift+S (Edge Web Capture, Firefox Take Screenshot, Chrome extensions),
 * and Cmd+Shift+3/4/5 on macOS when exposed by the browser.
 *
 * @param {KeyboardEvent} e Keyboard event.
 * @returns {boolean} True if event is a screenshot or browser capture shortcut.
 */
const isScreenshotShortcut = (e) => {
    const key = (e.key || '').toLowerCase();
    const isPrintScreen = e.key === 'PrintScreen' || e.code === 'PrintScreen';
    const isBrowserCapture = (e.ctrlKey || e.metaKey) && e.shiftKey && (key === 's' || e.code === 'KeyS');
    const isMacCapture = e.metaKey && e.shiftKey && ['3', '4', '5'].includes(key);

    return isPrintScreen || isBrowserCapture || isMacCapture;
};

/**
 * Lightweight anti-copy/capture protection exclusively for students on review.php.
 *
 * Shares accessible focus trap and Escape dismissal from overlay.js without DB writes.
 *
 * @param {HTMLElement|null} pageContainer Top-level Moodle page wrapper.
 * @param {Object} config Monitor configuration payload.
 */
const initReviewProtection = async(pageContainer, config) => {
    exitFullscreenSafely();

    let labels = {
        header: 'Hold on...',
        title: 'Action restricted',
        message: 'You cannot copy this information.',
        ok: 'Understood',
    };
    try {
        const fetched = await Str.get_strings([
            {key: 'modal_header_common', component: 'quizaccess_examguardian'},
            {key: 'minor_notice_title', component: 'quizaccess_examguardian'},
            {key: 'review_copy_blocked', component: 'quizaccess_examguardian'},
            {key: 'btn_understood', component: 'quizaccess_examguardian'},
        ]);
        labels = {header: fetched[0], title: fetched[1], message: fetched[2], ok: fetched[3]};
    } catch (e) {
        // Keep fallback labels.
    }

    let overlayOpen = false;
    let overlayEl = null;
    let cleanupReviewViewport = null;
    let previousFocus = null;
    let lastShownAt = 0;
    let lastMouseButton = -1;
    let selectionDrag = {active: false, notified: false, x: 0, y: 0};

    const closeNotice = () => {
        if (cleanupReviewViewport) {
            cleanupReviewViewport();
            cleanupReviewViewport = null;
        }
        if (overlayEl) {
            overlayEl.remove();
            overlayEl = null;
        }
        overlayOpen = false;
        setPageOverlayState(pageContainer, false, false);
        if (previousFocus && typeof previousFocus.focus === 'function') {
            try {
                previousFocus.focus();
            } catch (e) {
                // Ignore focus restoration error.
            }
        }
        previousFocus = null;
    };

    const showReviewNotice = async() => {
        const now = Date.now();
        if (overlayOpen || (now - lastShownAt) < CLIENT_DEBOUNCE_MS) {
            return;
        }
        lastShownAt = now;
        setPageOverlayState(pageContainer, true, true);

        try {
            const node = await renderTemplateNode('quizaccess_examguardian/minor_notice', {
                headertitle: labels.header,
                subtitle: labels.title,
                message: labels.message,
                oklabel: labels.ok,
                hasbadge: false,
                hasnocountnote: false,
            });
            if (!node) {
                setPageOverlayState(pageContainer, false, false);
                return;
            }
            previousFocus = document.activeElement;
            overlayOpen = true;
            overlayEl = node;
            setPageOverlayState(pageContainer, true, true);
            document.body.appendChild(node);
            if (cleanupReviewViewport) {
                cleanupReviewViewport();
            }
            cleanupReviewViewport = bindVisualViewportBox(node);
            playAlertSound((config && config.soundurl) || '');
            trapFocus(node, closeNotice);

            const btn = node.querySelector('[data-action="eg-close-minor"]');
            if (btn) {
                btn.addEventListener('click', closeNotice);
            }
        } catch (e) {
            setPageOverlayState(pageContainer, false, false);
        }
    };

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
            showReviewNotice();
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
        if (overlayOpen) {
            return;
        }
        showReviewNotice();
    });
    document.addEventListener('selectstart', (e) => {
        if (lastMouseButton !== 2 && !isInteractiveControlTarget(e.target)) {
            e.preventDefault();
        }
    });
    document.addEventListener('dragstart', (e) => {
        if (!isInteractiveControlTarget(e.target)) {
            e.preventDefault();
            showReviewNotice();
        }
    });

    const onCopyCut = (e) => {
        e.preventDefault();
        showReviewNotice();
    };
    document.addEventListener('copy', onCopyCut);
    document.addEventListener('cut', onCopyCut);
    window.addEventListener('beforeprint', () => {
        showReviewNotice();
    });

    document.addEventListener('keydown', (e) => {
        const key = (e.key || '').toLowerCase();
        const ctrlOrMeta = e.ctrlKey || e.metaKey;
        if (isScreenshotShortcut(e)) {
            if (ctrlOrMeta) {
                e.preventDefault();
            }
            showReviewNotice();
            return;
        }
        if (isDevToolsShortcut(e) || (ctrlOrMeta && ['c', 'x', 'p', 's'].includes(key))) {
            e.preventDefault();
            showReviewNotice();
            return;
        }
        if (ctrlOrMeta && key === 'a' && !isEditableAnswerTarget(e.target)) {
            e.preventDefault();
            showReviewNotice();
        }
    });
    document.addEventListener('keyup', (e) => {
        if (e.key === 'PrintScreen' || e.code === 'PrintScreen') {
            showReviewNotice();
        }
    });
};

/**
 * Build modal options for an active major violation (warning, grace, deterrent, or auto-closed).
 *
 * @param {Object} params Parameters for constructing modal options.
 * @param {Object} params.config Monitor configuration payload.
 * @param {Object} params.state Shared monitor state.
 * @param {Object} params.strMap Localised strings map.
 * @param {string} params.eventType Whitelisted event type code.
 * @param {string} params.recordedStatus Recorded status ('active', 'grace', 'info').
 * @param {number} params.logId Inserted incident log ID.
 * @param {Function} params.returnToTestAction Callback to return to the exam.
 * @returns {Object} Options object for showMajorModal().
 */
const buildMajorModalOptions = ({config, state, strMap, eventType, recordedStatus, logId, returnToTestAction}) => {
    const eventTitle = strMap[`event_${eventType}`] || eventType;
    const eventDescription = strMap[`event_desc_${eventType}`] || '';
    const trackingNote = config.logincidents
        ? ((config.messages && config.messages.modal) || strMap.modal_common_tracking_note || '')
        : '';
    const returnPrompt = strMap.modal_body_remaining;

    if (state.finished) {
        return {
            modalKind: 'closed',
            headerTitle: strMap.modal_header_common,
            title: strMap.modal_title_closed,
            badgeText: strMap.modal_badge_closed,
            badgeClass: 'text-bg-danger',
            eventTitle,
            eventDescription,
            bodyText: (config.messages && config.messages.closed) || strMap.modal_body_closed,
            primaryLabel: strMap.btn_continue_review,
            allowJustification: true,
            logId,
            onPrimary: () => {
                exitFullscreenSafely();
                window.location.href = safeSameOriginUrl(state.reviewUrl);
            },
        };
    }

    if (config.isdeterrent || recordedStatus === 'info') {
        return {
            modalKind: 'major',
            headerTitle: strMap.modal_header_common,
            title: strMap.modal_title_deterrent,
            badgeText: strMap.modal_badge_deterrent,
            badgeClass: 'quizaccess-examguardian-badge-info',
            eventTitle,
            eventDescription,
            trackingNote,
            statusNote: strMap.modal_body_deterrent,
            bodyText: returnPrompt,
            primaryLabel: strMap.btn_return_test,
            allowJustification: true,
            logId,
            onPrimary: returnToTestAction,
        };
    }

    if (recordedStatus === 'grace') {
        return {
            modalKind: 'major',
            headerTitle: strMap.modal_header_common,
            title: strMap.modal_title_grace,
            badgeText: strMap.modal_badge_grace,
            badgeClass: 'text-bg-warning text-dark',
            eventTitle,
            eventDescription,
            trackingNote,
            statusNote: strMap.modal_body_grace,
            bodyText: returnPrompt,
            primaryLabel: strMap.btn_return_test,
            allowJustification: true,
            logId,
            onPrimary: returnToTestAction,
        };
    }

    const max = Number(config.maxwarnings) || 0;
    const remaining = max > 0 ? Math.max(0, max - state.activeCount) : -1;
    const limitReachedNoAutoClose = max > 0 && !config.autoclose && state.activeCount >= max;

    let badgeText = '';
    let badgeClass = 'text-bg-warning text-dark';
    let remainingBold = '';
    let remainingTail = '';
    let statusNote = '';

    if (limitReachedNoAutoClose) {
        badgeText = strMap.modal_badge_limit_exceeded;
        badgeClass = 'text-bg-danger';
        statusNote = strMap.modal_body_limit_reached_no_autoclose;
    } else if (max > 0) {
        badgeText = formatStr(strMap.modal_badge_counter, {current: state.activeCount, max});
        badgeClass = remaining <= 1 ? 'text-bg-danger' : 'text-bg-warning text-dark';
        if (config.autoclose) {
            remainingBold = formatStr(strMap.modal_remaining_bold, remaining);
            remainingTail = strMap.modal_remaining_tail;
        } else {
            statusNote = strMap.modal_body_no_autoclose;
        }
    } else {
        statusNote = strMap.modal_body_no_autoclose;
    }

    return {
        modalKind: 'major',
        headerTitle: strMap.modal_header_common,
        title: strMap.modal_title_warning,
        badgeText,
        badgeClass,
        eventTitle,
        eventDescription,
        trackingNote,
        remainingBold,
        remainingTail,
        statusNote,
        bodyText: returnPrompt,
        primaryLabel: strMap.btn_return_test,
        allowJustification: true,
        logId,
        onPrimary: returnToTestAction,
    };
};

/**
 * Bind legitimate internal quiz navigation tracking so page transitions never trigger false violations (SEC-11),
 * and exit fullscreen automatically when the student finishes the exam.
 *
 * @param {Object} state Shared monitor state.
 * @param {HTMLElement|null} pageContainer Top-level Moodle page wrapper.
 * @param {Object} config Monitor configuration payload.
 */
const bindNavigationTracking = (state, pageContainer, config) => {
    const markInternalNavigation = () => {
        state.isInternalNav = true;
        if (state.focusTimer) {
            window.clearTimeout(state.focusTimer);
            state.focusTimer = null;
        }
        state.focusLostAt = null;
        if (!state.overlayOpen && !state.triggerInFlight) {
            setPageOverlayState(pageContainer, false, false);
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

    const navSelector = 'input[name="next"], input[name="previous"], .mod_quiz-next-nav, .mod_quiz-prev-nav, ' +
        '.qnbutton, .endtestlink, a[href*="attempt.php"], a[href*="summary.php"]';

    document.addEventListener('click', (e) => {
        const navEl = e.target && e.target.closest ? e.target.closest(navSelector) : null;
        if (navEl && !navEl.closest('[data-region="eg-major-overlay"], [data-region="eg-minor-overlay"]')) {
            markInternalNavigation();
            const isEndLink = navEl.matches('.endtestlink, a[href*="summary.php"]');
            const isSinglePageFinish = Boolean(config.singlepage && navEl.matches('input[name="next"], .mod_quiz-next-nav'));
            if (isEndLink || isSinglePageFinish) {
                exitFullscreenSafely();
            }
        }
    }, true);

    document.addEventListener('submit', (e) => {
        if (e.target && (e.target.id === 'responseform' || (e.target.action && e.target.action.includes('processattempt.php')))) {
            markInternalNavigation();
            const submitterEnds = Boolean(
                e.submitter && e.submitter.matches && e.submitter.matches('.endtestlink, a[href*="summary.php"]')
            );
            const actionToSummary = Boolean(e.target.action && e.target.action.includes('summary.php'));
            if (config.singlepage || submitterEnds || actionToSummary) {
                exitFullscreenSafely();
            }
        }
    }, true);
};

/**
 * Bind mouse, selection, drag, paste, and copy/cut content protection listeners.
 *
 * @param {Object} params Detector dependencies.
 * @param {Object} params.config Monitor configuration payload.
 * @param {Object} params.state Shared monitor state.
 * @param {Function} params.triggerMinorEvent Callback for minor events.
 * @param {Function} params.triggerMajorEvent Callback for major events.
 */
const bindContentDetectors = ({config, state, triggerMinorEvent, triggerMajorEvent}) => {
    let lastMouseButton = -1;
    let selectionDrag = {active: false, notified: false, x: 0, y: 0};

    document.addEventListener('mousedown', (e) => {
        lastMouseButton = e.button;
        if (
            config.detectselection &&
            !state.overlayOpen &&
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

    if (config.detectrightclick) {
        document.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            if (state.overlayOpen) {
                return;
            }
            triggerMinorEvent('right_click');
        });
    }

    if (config.detectselection) {
        document.addEventListener('mousemove', (e) => {
            if (!selectionDrag.active || selectionDrag.notified || state.overlayOpen || (e.buttons % 2) !== 1) {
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
            if (lastMouseButton === 2 || isEditableAnswerTarget(e.target) ||
                isDragAndDropQuestionTarget(e.target) || isInteractiveControlTarget(e.target)
            ) {
                return;
            }
            e.preventDefault();
        });

        document.addEventListener('dragstart', (e) => {
            if (state.overlayOpen || isEditableAnswerTarget(e.target) ||
                isDragAndDropQuestionTarget(e.target) || isInteractiveControlTarget(e.target)
            ) {
                return;
            }
            e.preventDefault();
            triggerMinorEvent('selection');
        });
    }

    if (config.detectpaste) {
        document.addEventListener('paste', (e) => {
            if (state.overlayOpen || (e.target && e.target.closest && e.target.closest('[data-region="eg-major-overlay"]'))) {
                return;
            }
            e.preventDefault();
            triggerMinorEvent('paste');
        });
    }

    if (config.detectcopycut) {
        const onCopyCut = (e) => {
            if (state.overlayOpen || isEditableAnswerTarget(e.target)) {
                return;
            }
            e.preventDefault();
            triggerMajorEvent('copy_cut', 0);
        };
        document.addEventListener('copy', onCopyCut);
        document.addEventListener('cut', onCopyCut);
    }
};

/**
 * Bind keyboard shortcut, PrintScreen, and beforeprint detectors.
 *
 * @param {Object} params Detector dependencies.
 * @param {Object} params.config Monitor configuration payload.
 * @param {Object} params.state Shared monitor state.
 * @param {HTMLElement|null} params.pageContainer Top-level Moodle page wrapper.
 * @param {string} params.consoleTitle Translated console warning heading.
 * @param {Function} params.triggerMinorEvent Callback for minor events.
 * @param {Function} params.triggerMajorEvent Callback for major events.
 */
const bindKeyboardAndPrintDetectors = ({config, state, pageContainer, consoleTitle, triggerMinorEvent, triggerMajorEvent}) => {
    document.addEventListener('keydown', (e) => {
        const key = (e.key || '').toLowerCase();
        const ctrlOrMeta = e.ctrlKey || e.metaKey;

        if (config.detectprintscreen && isScreenshotShortcut(e)) {
            e.preventDefault();
            if (canEventTriggerOverActiveModal(state, 'printscreen')) {
                setPageOverlayState(pageContainer, true, true);
                triggerMajorEvent('printscreen', 0);
            }
            return;
        }
        if (config.detectprint && ctrlOrMeta && (key === 'p' || (key === 's' && !e.shiftKey))) {
            e.preventDefault();
            triggerMajorEvent('print', 0);
            return;
        }
        if (config.detectdevtools && isDevToolsShortcut(e)) {
            e.preventDefault();
            if (config.messages && config.messages.console) {
                printConsoleMessage(consoleTitle, config.messages.console);
            }
            triggerMajorEvent('devtools', 0);
            return;
        }
        if (!state.overlayOpen && config.detectselection && ctrlOrMeta && key === 'a' && !isEditableAnswerTarget(e.target)) {
            e.preventDefault();
            triggerMinorEvent('selection');
            return;
        }
        if (!state.overlayOpen && config.detectcopycut && ctrlOrMeta && (key === 'c' || key === 'x') &&
            !isEditableAnswerTarget(e.target)
        ) {
            e.preventDefault();
            triggerMajorEvent('copy_cut', 0);
        }
    });

    if (config.detectprintscreen) {
        document.addEventListener('keyup', (e) => {
            if ((e.key === 'PrintScreen' || e.code === 'PrintScreen') &&
                canEventTriggerOverActiveModal(state, 'printscreen')
            ) {
                setPageOverlayState(pageContainer, true, true);
                triggerMajorEvent('printscreen', 0);
            }
        });
    }

    if (config.detectprint) {
        window.addEventListener('beforeprint', () => {
            triggerMajorEvent('print', 0);
        });
    }
};

/**
 * Attach activity, paste, and real focus-leave listeners to same-origin rich-text editor iframes (TinyMCE).
 *
 * Prevents false focus-loss violations when clicking inside TinyMCE while keeping inactivity,
 * paste blocking, and real window switches fully enforced.
 *
 * @param {Object} params Dependencies.
 * @param {Object} params.config Monitor configuration payload.
 * @param {Object} params.state Shared monitor state.
 * @param {HTMLElement|null} params.pageContainer Top-level Moodle page wrapper.
 * @param {Function} params.triggerMinorEvent Callback for minor events.
 * @param {Function} params.onRealFocusLeave Callback triggered when the iframe loses focus to another app/tab.
 */
const bindSameOriginEditorIframes = ({config, state, pageContainer, triggerMinorEvent, onRealFocusLeave}) => {
    const boundIframes = new WeakSet();

    const attachIframe = (iframe) => {
        if (!iframe || boundIframes.has(iframe)) {
            return;
        }
        let doc;
        let win;
        try {
            doc = iframe.contentDocument;
            win = iframe.contentWindow;
        } catch (e) {
            return;
        }
        if (!doc || !win) {
            return;
        }
        boundIframes.add(iframe);

        const markIframeActive = () => {
            state.lastActivityAt = Date.now();
        };
        doc.addEventListener('keydown', markIframeActive, {passive: true});
        doc.addEventListener('mousedown', markIframeActive, {passive: true});

        if (config.detectpaste) {
            doc.addEventListener('paste', (e) => {
                e.preventDefault();
                triggerMinorEvent('paste');
            });
        }

        if (config.detectfocus) {
            win.addEventListener('blur', () => {
                window.setTimeout(() => {
                    if (!document.hasFocus() && !isFocusInsideQuizIframe(pageContainer)) {
                        onRealFocusLeave();
                    }
                }, IFRAME_BLUR_CHECK_MS);
            });
        }
    };

    const scanIframes = () => {
        const root = document.getElementById('responseform') || pageContainer || document;
        root.querySelectorAll('iframe.tox-edit-area__iframe').forEach((iframe) => {
            attachIframe(iframe);
            iframe.addEventListener('load', () => attachIframe(iframe));
        });
    };

    scanIframes();

    const observeTarget = document.getElementById('responseform') || pageContainer;
    if (observeTarget && window.MutationObserver) {
        const observer = new window.MutationObserver(scanIframes);
        observer.observe(observeTarget, {childList: true, subtree: true});
    }
};

/**
 * Bind tab switch / window focus loss detector with configurable grace seconds, chained-modal support,
 * anti-double-trigger guard while away, and TinyMCE iframe safety.
 *
 * @param {Object} params Detector dependencies.
 * @param {Object} params.config Monitor configuration payload.
 * @param {Object} params.state Shared monitor state.
 * @param {HTMLElement|null} params.pageContainer Top-level Moodle page wrapper.
 * @param {Object} params.overlayController Overlay controller instance.
 * @param {Function} params.triggerMajorEvent Callback for major events.
 * @returns {Function} Trigger function invoked when a verified focus leave occurs.
 */
const bindFocusDetector = ({config, state, pageContainer, overlayController, triggerMajorEvent}) => {
    const graceMs = Math.max(0, Number(config.focusgrace) || 0) * 1000;
    let blurCheckTimer = null;
    let awaitingFocusReturn = false;

    const canStartFocusLeave = () => (
        !awaitingFocusReturn &&
        canEventTriggerOverActiveModal(state, 'focus_loss') &&
        !state.isInternalNav &&
        state.focusLostAt === null
    );

    const startFocusLeave = (delayDeductMs = 0) => {
        if (!canStartFocusLeave()) {
            return;
        }
        state.focusLostAt = Date.now();
        state.lastActivityAt = Date.now();
        if (!state.overlayOpen) {
            setPageOverlayState(pageContainer, true, true);
        }

        if (state.focusTimer) {
            window.clearTimeout(state.focusTimer);
        }
        const effectiveGrace = Math.max(0, graceMs - delayDeductMs);
        if (effectiveGrace > 0 && !state.overlayOpen) {
            overlayController.showFocusReturnPrompt();
        }
        state.focusTimer = window.setTimeout(() => {
            overlayController.hideFocusReturnPrompt();
            if (state.focusLostAt !== null && !state.isInternalNav && canEventTriggerOverActiveModal(state, 'focus_loss')) {
                const elapsedMs = Date.now() - state.focusLostAt;
                state.focusLostAt = null;
                state.focusTimer = null;
                awaitingFocusReturn = true;
                triggerMajorEvent('focus_loss', Math.max(1, Math.ceil(elapsedMs / 1000)));
            } else {
                state.focusTimer = null;
            }
        }, effectiveGrace);
    };

    const handleFocusLeave = (fromBlur) => {
        if (!canStartFocusLeave()) {
            return;
        }
        // When window.blur fires while page is visible, defer one tick to verify focus did not enter TinyMCE iframe.
        if (fromBlur && !document.hidden) {
            if (isFocusInsideQuizIframe(pageContainer)) {
                return;
            }
            if (blurCheckTimer) {
                window.clearTimeout(blurCheckTimer);
            }
            blurCheckTimer = window.setTimeout(() => {
                blurCheckTimer = null;
                if (document.hasFocus() || isFocusInsideQuizIframe(pageContainer)) {
                    return;
                }
                startFocusLeave(IFRAME_BLUR_CHECK_MS);
            }, IFRAME_BLUR_CHECK_MS);
            return;
        }
        startFocusLeave(0);
    };

    const handleFocusReturn = () => {
        state.lastActivityAt = Date.now();
        overlayController.hideFocusReturnPrompt();
        if (blurCheckTimer) {
            window.clearTimeout(blurCheckTimer);
            blurCheckTimer = null;
        }
        // On mobile browsers (iOS/Android), setTimeout is frozen while backgrounded; measure real elapsed time on return.
        if (state.focusLostAt !== null) {
            const elapsedMs = Date.now() - state.focusLostAt;
            if (elapsedMs >= graceMs && !state.isInternalNav && canEventTriggerOverActiveModal(state, 'focus_loss')) {
                if (state.focusTimer) {
                    window.clearTimeout(state.focusTimer);
                    state.focusTimer = null;
                }
                state.focusLostAt = null;
                awaitingFocusReturn = false;
                triggerMajorEvent('focus_loss', Math.max(1, Math.ceil(elapsedMs / 1000)));
                return;
            }
        }
        awaitingFocusReturn = false;
        if (state.focusTimer) {
            window.clearTimeout(state.focusTimer);
            state.focusTimer = null;
            state.focusLostAt = null;
            if (!state.overlayOpen && !state.triggerInFlight) {
                setPageOverlayState(pageContainer, false, false);
            }
            return;
        }
        state.focusLostAt = null;
    };

    if (config.detectfocus) {
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                handleFocusLeave(false);
            } else {
                handleFocusReturn();
            }
        });
        window.addEventListener('blur', () => handleFocusLeave(true));
        window.addEventListener('focus', handleFocusReturn);
    }

    return () => startFocusLeave(IFRAME_BLUR_CHECK_MS);
};

/**
 * Bind fullscreen enforcement, inactivity reminder, external overlay observer, and agent integrity checks.
 *
 * @param {Object} params Detector dependencies.
 * @param {Object} params.config Monitor configuration payload.
 * @param {Object} params.state Shared monitor state.
 * @param {Object} params.strMap Localised strings map.
 * @param {Function} params.isBlockingModalActive Predicate checking active blocking modals.
 * @param {Function} params.isClientDebounced Client debounce checker (supports peekOnly).
 * @param {Object} params.overlayController Overlay modal controller.
 * @param {Function} params.showFullscreenReentryModal Callback showing the fullscreen re-entry modal.
 * @param {Function} params.returnToTestAction Callback to return to the exam.
 * @param {Function} params.triggerMajorEvent Callback for major events.
 */
const bindEnvironmentAndAgentDetectors = ({
    config,
    state,
    strMap,
    isBlockingModalActive,
    isClientDebounced,
    overlayController,
    showFullscreenReentryModal,
    returnToTestAction,
    triggerMajorEvent,
}) => {
    if (config.requirefullscreen) {
        document.addEventListener('fullscreenchange', () => {
            if (document.fullscreenElement || state.isInternalNav || !canEventTriggerOverActiveModal(state, 'fullscreen_exit')) {
                return;
            }
            const canRecordViolation =
                (Date.now() - state.modalClosedAt) >= 1200 &&
                !isClientDebounced('fullscreen_exit', true);
            if (canRecordViolation) {
                triggerMajorEvent('fullscreen_exit', 0);
            } else {
                showFullscreenReentryModal();
            }
        });

        if (!document.fullscreenElement) {
            showFullscreenReentryModal();
        }
    }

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
                document.hidden || (!document.hasFocus() && !isFocusInsideQuizIframe(getPageContainer()))
            ) {
                return;
            }
            if ((Date.now() - state.lastActivityAt) >= inactivityMs) {
                state.lastActivityAt = Date.now();
                state.inactivityCount += 1;
                try {
                    window.sessionStorage.setItem(`examguardian_inact_${config.attemptid}`, String(state.inactivityCount));
                } catch (e) {
                    // Ignore storage restrictions.
                }
                if (state.inactivityCount <= 2) {
                    overlayController.showMajorModal({
                        modalKind: 'inactivity',
                        headerTitle: strMap.modal_header_common,
                        title: strMap.modal_title_inactivity,
                        badgeText: strMap.modal_badge_inactivity,
                        badgeClass: 'quizaccess-examguardian-badge-info',
                        bodyText: (config.messages && config.messages.inactivity) || '',
                        primaryLabel: strMap.btn_return_test,
                        allowJustification: false,
                        onPrimary: returnToTestAction,
                    });
                } else {
                    triggerMajorEvent('inactivity', Math.max(5, Number(config.inactivityseconds) || 15));
                }
            }
        }, 2000);
    }

    if (config.detectoverlays && window.MutationObserver) {
        const observer = new window.MutationObserver((mutations) => {
            if (!canEventTriggerOverActiveModal(state, 'overlay') ||
                (Date.now() - state.lastOverlayDetectAt) < OVERLAY_COOLDOWN_MS
            ) {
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

    if (config.detectagents) {
        const integrityBaseline = AgentDetector.createIntegrityBaseline();
        const runAgentIntegrityCheck = () => {
            if (!canEventTriggerOverActiveModal(state, 'automation_agent') || state.isInternalNav) {
                return;
            }
            const now = Date.now();
            if ((now - state.lastAgentDetectAt) < AGENT_CHECK_COOLDOWN_MS) {
                return;
            }
            if (AgentDetector.detectAutomationOrAgent().detected || AgentDetector.isIntegrityTampered(integrityBaseline)) {
                state.lastAgentDetectAt = now;
                triggerMajorEvent('automation_agent', 0);
            }
        };
        runAgentIntegrityCheck();
        window.setInterval(runAgentIntegrityCheck, AGENT_CHECK_INTERVAL_MS);
    }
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

    const pageContainer = getPageContainer();
    if (config.reviewonly) {
        await initReviewProtection(pageContainer, config);
        return;
    }

    const attemptId = Number(config.attemptid);
    const tabToken = getTabToken(attemptId);
    const fullscreenSupported = Boolean(
        document.fullscreenEnabled &&
        document.documentElement &&
        typeof document.documentElement.requestFullscreen === 'function'
    );
    config.requirefullscreen = Boolean(config.requirefullscreen) && fullscreenSupported;

    let initialInactivityCount = 0;
    try {
        initialInactivityCount = parseInt(window.sessionStorage.getItem(`examguardian_inact_${attemptId}`) || '0', 10) || 0;
    } catch (e) {
        initialInactivityCount = 0;
    }

    if (config.requirefullscreen && !document.fullscreenElement) {
        setPageOverlayState(pageContainer, true, true);
    }

    const state = {
        activeCount: Number(config.activecount) || 0,
        graceUsed: Boolean(config.graceused),
        inactivityCount: initialInactivityCount,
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
        modalKind: 'none',
        triggerInFlight: false,
        modalClosedAt: 0,
        lastMajorEventType: '',
    };

    const isBlockingModalActive = () => (
        state.finished || state.triggerInFlight || (state.overlayOpen && state.modalKind !== 'minor')
    );

    const isClientDebounced = (eventType, peekOnly = false) => {
        const now = Date.now();
        const prev = state.lastEventTimes[eventType] || 0;
        if ((now - prev) < CLIENT_DEBOUNCE_MS) {
            return true;
        }
        if (!peekOnly) {
            state.lastEventTimes[eventType] = now;
        }
        return false;
    };

    const strMap = await loadMonitorStrings();
    let sessionSync = null;

    const overlayController = createOverlayController({
        pageContainer,
        config,
        state,
        strMap,
        onSubmitJustification: async(logId, text) => {
            if (sessionSync) {
                await sessionSync.submitJustification(logId, text);
            }
        },
    });

    const showFullscreenReentryModal = () => {
        overlayController.showMajorModal({
            modalKind: 'reentry',
            headerTitle: strMap.modal_header_common,
            title: strMap.modal_title_fullscreen_reentry,
            badgeText: strMap.modal_badge_reentry,
            badgeClass: 'text-bg-primary',
            bodyText: strMap.modal_body_reentry,
            primaryLabel: strMap.btn_enter_fullscreen_continue,
            allowJustification: false,
            onPrimary: returnToTestAction,
        });
    };

    const returnToTestAction = () => {
        const wasDuplicate = state.lastMajorEventType === 'duplicate_session';
        state.lastMajorEventType = '';
        overlayController.closeOverlay();
        if (wasDuplicate && config.logincidents && !state.finished && sessionSync) {
            sessionSync.syncWithServer('', 0, true).catch(() => null);
        }
        if (config.requirefullscreen && !document.fullscreenElement && document.documentElement.requestFullscreen) {
            document.documentElement.requestFullscreen()
                .then(() => {
                    window.setTimeout(() => {
                        if (!document.fullscreenElement && !state.finished && !state.isInternalNav && !isBlockingModalActive()) {
                            showFullscreenReentryModal();
                        }
                    }, 150);
                    return true;
                })
                .catch(() => {
                    if (!document.fullscreenElement && !state.finished && !state.isInternalNav && !isBlockingModalActive()) {
                        showFullscreenReentryModal();
                    }
                });
        }
    };

    const triggerMajorEvent = async(eventType, duration = 0) => {
        if (!canEventTriggerOverActiveModal(state, eventType) || state.isInternalNav || isClientDebounced(eventType)) {
            return;
        }
        state.triggerInFlight = true;
        state.lastMajorEventType = eventType;

        try {
            setPageOverlayState(pageContainer, true, true);
            let logId = 0;
            let recordedStatus = '';

            if (config.logincidents) {
                const resp = await sessionSync.syncWithServer(eventType, duration);
                if (resp) {
                    logId = Number(resp.logid) || 0;
                    recordedStatus = resp.status || '';
                }
            } else {
                const volatileRes = await sessionSync.handleVolatileMajorEvent();
                logId = volatileRes.logId;
                recordedStatus = volatileRes.recordedStatus;
            }

            if (state.finished) {
                exitFullscreenSafely();
            }

            const modalOpts = buildMajorModalOptions({
                config,
                state,
                strMap,
                eventType,
                recordedStatus,
                logId,
                returnToTestAction,
            });
            await overlayController.showMajorModal(modalOpts);
        } finally {
            state.triggerInFlight = false;
        }
    };

    const triggerMinorEvent = (eventType) => {
        if (state.overlayOpen || state.finished || state.triggerInFlight || isClientDebounced(eventType)) {
            return;
        }
        overlayController.showMinorNotice(eventType);
        if (config.logincidents && sessionSync) {
            sessionSync.syncWithServer(eventType, 0).catch(() => null);
        }
    };

    const handleSyncResponse = (resp) => {
        if (resp.finished) {
            state.finished = true;
            exitFullscreenSafely();
            overlayController.showMajorModal({
                modalKind: 'closed',
                headerTitle: strMap.modal_header_common,
                title: strMap.modal_title_closed,
                badgeText: strMap.modal_badge_closed,
                badgeClass: 'text-bg-danger',
                bodyText: (config.messages && config.messages.closed) || strMap.modal_body_closed,
                primaryLabel: strMap.btn_continue_review,
                allowJustification: false,
                onPrimary: () => {
                    exitFullscreenSafely();
                    window.location.href = safeSameOriginUrl(resp.reviewurl || state.reviewUrl);
                },
            });
        } else if (resp.duplicatesession && canEventTriggerOverActiveModal(state, 'duplicate_session')) {
            state.lastMajorEventType = 'duplicate_session';
            const modalOpts = buildMajorModalOptions({
                config,
                state,
                strMap,
                eventType: 'duplicate_session',
                recordedStatus: 'active',
                logId: resp.logid || 0,
                returnToTestAction,
            });
            overlayController.showMajorModal(modalOpts);
        }
    };

    sessionSync = createSessionSync({
        attemptId,
        tabToken,
        config,
        state,
        isBlockingModalActive,
        onNetworkFailure: () => {
            overlayController.showMajorModal({
                modalKind: 'network',
                headerTitle: strMap.modal_header_common,
                title: strMap.modal_title_network,
                badgeText: strMap.modal_badge_network,
                badgeClass: 'text-bg-secondary',
                bodyText: strMap.modal_body_network,
                primaryLabel: strMap.btn_return_test,
                allowJustification: false,
                onPrimary: overlayController.closeOverlay,
            });
        },
        onSyncResponse: handleSyncResponse,
        onBroadcastDuplicate: () => {
            triggerMajorEvent('duplicate_session', 0);
        },
    });

    const consoleTitle = (config.messages && config.messages.consoleTitle) || 'Exam Supervision Notice';
    if (config.detectdevtools && config.messages && config.messages.console) {
        printConsoleMessage(consoleTitle, config.messages.console);
    }

    bindNavigationTracking(state, pageContainer, config);
    bindContentDetectors({config, state, triggerMinorEvent, triggerMajorEvent});
    bindKeyboardAndPrintDetectors({config, state, pageContainer, consoleTitle, triggerMinorEvent, triggerMajorEvent});
    const onIframeFocusLeave = bindFocusDetector({
        config,
        state,
        pageContainer,
        overlayController,
        triggerMajorEvent,
    });
    bindSameOriginEditorIframes({
        config,
        state,
        pageContainer,
        triggerMinorEvent,
        onRealFocusLeave: onIframeFocusLeave,
    });
    bindEnvironmentAndAgentDetectors({
        config,
        state,
        strMap,
        isBlockingModalActive,
        isClientDebounced,
        overlayController,
        showFullscreenReentryModal,
        returnToTestAction,
        triggerMajorEvent,
    });

    sessionSync.startBroadcastChannel();
    sessionSync.startHeartbeat();
};
