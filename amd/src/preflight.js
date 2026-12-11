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
 * Preflight automated technical checklist, wide modal enhancement, accessible check help popovers,
 * and start button gating.
 *
 * Keeps the "Start attempt" button disabled until JS/connection check, active window focus check,
 * optional automation/agent check, and reading acknowledgement checkbox are all satisfied.
 *
 * @module     quizaccess_examguardian/preflight
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as Str from 'core/str';
import * as AgentDetector from 'quizaccess_examguardian/agent_detector';

/**
 * Resolve visual glyph and text label for a checklist row state without nested ternaries.
 *
 * @param {'ok'|'failed'|'pending'} rowState Visual check state.
 * @param {Object} labels Translated status strings.
 * @returns {{glyph: string, text: string}} Display pair.
 */
const resolveRowDisplay = (rowState, labels) => {
    if (rowState === 'ok') {
        return {glyph: '\u2713', text: labels.ok};
    }
    if (rowState === 'failed') {
        return {glyph: '\u2715', text: labels.failed};
    }
    return {glyph: '\u25CB', text: labels.pending};
};

/**
 * Update visual icon, border state, and status badge for a single checklist row.
 *
 * @param {HTMLElement|null} item Checklist item container.
 * @param {'ok'|'failed'|'pending'} rowState Visual check state.
 * @param {Object} labels Translated status strings.
 */
const updateCheckRow = (item, rowState, labels) => {
    if (!item) {
        return;
    }
    const isOk = rowState === 'ok';
    const isFailed = rowState === 'failed';
    const display = resolveRowDisplay(rowState, labels);

    item.classList.toggle('is-passed', isOk);
    item.classList.toggle('is-failed', isFailed);

    const icon = item.querySelector('[data-role="icon"]');
    const badge = item.querySelector('[data-role="status"]');

    if (icon) {
        if (icon.textContent !== display.glyph) {
            icon.textContent = display.glyph;
        }
        icon.classList.toggle('text-success', isOk);
        icon.classList.toggle('text-danger', isFailed);
    }
    if (badge) {
        if (badge.textContent !== display.text) {
            badge.textContent = display.text;
        }
        badge.classList.toggle('text-bg-success', isOk);
        badge.classList.toggle('text-bg-danger', isFailed);
        badge.classList.toggle('text-bg-secondary', !isOk && !isFailed);
    }
};

/**
 * Widen and re-centre Moodle's preflight dialogue (YUI M.core.dialogue or Bootstrap modal)
 * so the 2-column checklist layout uses available desktop width cleanly.
 *
 * @param {HTMLElement} form Preflight form element.
 */
const widenPreflightModal = (form) => {
    const dialogSelector = '.moodle-dialogue.mod_quiz_preflight_popup, .moodle-dialogue, .modal-dialog';
    let recentering = false;
    let boundDialog = null;

    const mobileResetProps = ['left', 'top', 'right', 'bottom', 'width', 'height'];
    const desktopClearProps = ['right', 'bottom', 'width', 'height'];

    const applyDialogStyles = (dialog, targetStyles, clearProps = []) => {
        const needsStyle = Object.entries(targetStyles).some(
            ([prop, val]) => dialog.style.getPropertyValue(prop) !== val
        );
        const needsClear = clearProps.some((prop) => dialog.style.getPropertyValue(prop) !== '');
        if (!needsStyle && !needsClear) {
            return;
        }
        recentering = true;
        clearProps.forEach((prop) => {
            dialog.style.removeProperty(prop);
        });
        Object.entries(targetStyles).forEach(([prop, val]) => {
            dialog.style.setProperty(prop, val);
        });
        window.setTimeout(() => {
            recentering = false;
        }, 0);
    };

    const centerDialog = (dialog) => {
        if (!dialog || recentering || !dialog.classList.contains('moodle-dialogue')) {
            return;
        }
        const vv = window.visualViewport;
        const viewportWidth = (vv && vv.width > 0) ? vv.width : window.innerWidth;

        if (viewportWidth < 768) {
            if (vv && vv.width > 0 && vv.height > 0) {
                applyDialogStyles(dialog, {
                    left: `${Math.round(vv.offsetLeft)}px`,
                    top: `${Math.round(vv.offsetTop)}px`,
                    width: `${Math.round(vv.width)}px`,
                    height: `${Math.round(vv.height)}px`,
                    right: 'auto',
                    bottom: 'auto',
                });
            } else {
                applyDialogStyles(dialog, {}, mobileResetProps);
            }
            return;
        }

        const viewportHeight = (vv && vv.height > 0) ? vv.height : window.innerHeight;
        const needsDesktopClear = desktopClearProps.some((prop) => dialog.style.getPropertyValue(prop) !== '');
        if (needsDesktopClear) {
            recentering = true;
            desktopClearProps.forEach((prop) => {
                dialog.style.removeProperty(prop);
            });
        }

        const targetStyles = {};
        if (dialog.offsetWidth > 0) {
            targetStyles.left = `${Math.max(16, Math.round((viewportWidth - dialog.offsetWidth) / 2))}px`;
        }
        targetStyles.top = dialog.offsetHeight > 0
            ? `${Math.max(16, Math.round((viewportHeight - dialog.offsetHeight) / 2))}px`
            : '32px';

        const needsStyle = Object.entries(targetStyles).some(
            ([prop, val]) => dialog.style.getPropertyValue(prop) !== val
        );
        if (needsStyle) {
            recentering = true;
            Object.entries(targetStyles).forEach(([prop, val]) => {
                dialog.style.setProperty(prop, val);
            });
        }
        if (needsDesktopClear || needsStyle) {
            window.setTimeout(() => {
                recentering = false;
            }, 0);
        }
    };

    const bindDialog = (dialog) => {
        if (!dialog) {
            return;
        }
        dialog.classList.add('quizaccess-examguardian-preflight-modal-wide');
        centerDialog(dialog);

        if (boundDialog === dialog) {
            return;
        }
        boundDialog = dialog;

        if (window.MutationObserver) {
            const attrObs = new window.MutationObserver(() => {
                centerDialog(dialog);
            });
            attrObs.observe(dialog, {attributes: true, attributeFilter: ['class', 'style']});
            const base = dialog.closest('.moodle-dialogue-base');
            if (base) {
                attrObs.observe(base, {attributes: true, attributeFilter: ['class', 'style', 'aria-hidden']});
            }
        }

        const onViewportChange = () => {
            centerDialog(dialog);
        };
        window.addEventListener('resize', onViewportChange);
        if (window.visualViewport && typeof window.visualViewport.addEventListener === 'function') {
            window.visualViewport.addEventListener('resize', onViewportChange);
            window.visualViewport.addEventListener('scroll', onViewportChange);
        }
    };

    const initialDialog = form.closest(dialogSelector);
    if (initialDialog) {
        bindDialog(initialDialog);
        return;
    }

    // Moodle moves #mod_quiz_preflight_form into the YUI popup dialogue asynchronously on quiz view.php.
    if (window.MutationObserver) {
        const bodyObs = new window.MutationObserver(() => {
            const found = form.closest(dialogSelector);
            if (found) {
                bindDialog(found);
                bodyObs.disconnect();
            }
        });
        bodyObs.observe(document.body, {childList: true, subtree: true});
    }
};

/**
 * Initialise accessible click-triggered help popovers for each preflight check (BS5, BS4, and inline fallback).
 *
 * @param {HTMLElement} root Preflight panel root container.
 */
const initCheckHelpPopovers = (root) => {
    const buttons = Array.from(root.querySelectorAll('[data-action="eg-check-help"]'));
    if (buttons.length === 0) {
        return;
    }
    const entries = new Map();

    const closeAll = (exceptBtn = null) => {
        buttons.forEach((btn) => {
            if (btn === exceptBtn) {
                return;
            }
            btn.setAttribute('aria-expanded', 'false');
            const entry = entries.get(btn);
            if (!entry) {
                return;
            }
            if (entry.kind === 'bs5') {
                entry.instance.hide();
            } else if (entry.kind === 'bs4') {
                window.jQuery(btn).popover('hide');
            } else if (entry.el) {
                entry.el.remove();
                entry.el = null;
            }
        });
    };

    buttons.forEach((btn) => {
        const content = btn.dataset.helpContent || '';
        if (window.bootstrap && window.bootstrap.Popover) {
            const instance = window.bootstrap.Popover.getOrCreateInstance(btn, {
                trigger: 'manual',
                html: false,
                content,
                placement: 'top',
                customClass: 'quizaccess-examguardian-popover',
            });
            entries.set(btn, {kind: 'bs5', instance});
        } else if (window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.popover === 'function') {
            window.jQuery(btn).popover({
                trigger: 'manual',
                html: false,
                content,
                placement: 'top',
            });
            entries.set(btn, {kind: 'bs4'});
        } else {
            entries.set(btn, {kind: 'inline', el: null});
        }

        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const isOpen = btn.getAttribute('aria-expanded') === 'true';
            closeAll(btn);
            const entry = entries.get(btn);
            if (!entry) {
                return;
            }
            if (isOpen) {
                btn.setAttribute('aria-expanded', 'false');
                if (entry.kind === 'bs5') {
                    entry.instance.hide();
                } else if (entry.kind === 'bs4') {
                    window.jQuery(btn).popover('hide');
                } else if (entry.el) {
                    entry.el.remove();
                    entry.el = null;
                }
                return;
            }
            btn.setAttribute('aria-expanded', 'true');
            if (entry.kind === 'bs5') {
                entry.instance.show();
            } else if (entry.kind === 'bs4') {
                window.jQuery(btn).popover('show');
            } else {
                const box = document.createElement('div');
                box.className = 'quizaccess-examguardian-inline-popover';
                box.setAttribute('role', 'tooltip');
                box.textContent = content;
                const row = btn.closest('.quizaccess-examguardian-check-item');
                if (row) {
                    row.appendChild(box);
                    entry.el = box;
                }
            }
        });
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-action="eg-check-help"], .popover, .quizaccess-examguardian-inline-popover')) {
            closeAll(null);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAll(null);
        }
    });
};

/**
 * Initialise preflight checklist verification.
 */
export const init = async() => {
    const root = document.querySelector('[data-region="eg-preflight"]');
    const form = document.getElementById('mod_quiz_preflight_form');

    if (!root || !form) {
        return;
    }

    widenPreflightModal(form);
    initCheckHelpPopovers(root);

    const submitBtn = form.querySelector('input[name="submitbutton"], #id_submitbutton, button[type="submit"]');
    const ackCheckbox = form.querySelector('input[name="examguardian_ack"], #id_examguardian_ack');
    const jsRow = root.querySelector('[data-check="js"]');
    const focusRow = root.querySelector('[data-check="focus"]');
    const agentsRow = root.querySelector('[data-check="agents"]');

    let labels = {ok: 'Ready', failed: 'Inactive', pending: '...'};
    try {
        const fetched = await Str.get_strings([
            {key: 'preflight_status_ok', component: 'quizaccess_examguardian'},
            {key: 'preflight_status_failed', component: 'quizaccess_examguardian'},
            {key: 'preflight_status_pending', component: 'quizaccess_examguardian'},
        ]);
        labels = {ok: fetched[0], failed: fetched[1], pending: fetched[2]};
    } catch (e) {
        // Keep minimal fallback labels.
    }

    let windowFocused = document.hasFocus();
    let ackBlinkTimer = null;
    let checkBlinkTimer = null;

    const getAckContainer = () => {
        if (!ackCheckbox) {
            return null;
        }
        return ackCheckbox.closest('.fitem, .mb-3, .form-check, label') || ackCheckbox.parentElement;
    };

    const clearAckBlink = () => {
        if (ackBlinkTimer) {
            window.clearTimeout(ackBlinkTimer);
            ackBlinkTimer = null;
        }
        const ackContainer = getAckContainer();
        if (ackContainer) {
            ackContainer.classList.remove('quizaccess-examguardian-ack-blink');
        }
    };

    const clearCheckBlink = () => {
        if (checkBlinkTimer) {
            window.clearTimeout(checkBlinkTimer);
            checkBlinkTimer = null;
        }
        [jsRow, focusRow, agentsRow].forEach((row) => {
            if (row) {
                row.classList.remove('quizaccess-examguardian-check-blink');
            }
        });
    };

    const highlightFailedChecks = (failedRows) => {
        if (!failedRows.length) {
            return;
        }
        clearCheckBlink();
        // Trigger reflow so repeated clicks re-run the blink animation cleanly.
        void failedRows[0].offsetWidth;
        failedRows.forEach((row) => {
            row.classList.add('quizaccess-examguardian-check-blink');
        });
        if (typeof failedRows[0].scrollIntoView === 'function') {
            failedRows[0].scrollIntoView({behavior: 'smooth', block: 'nearest'});
        }
        checkBlinkTimer = window.setTimeout(() => {
            clearCheckBlink();
        }, 1450);
    };

    const highlightAckRequirement = () => {
        if (!ackCheckbox) {
            return;
        }
        const ackContainer = getAckContainer();
        if (ackContainer) {
            clearAckBlink();
            // Trigger reflow so repeated clicks re-run the blink animation cleanly.
            void ackContainer.offsetWidth;
            ackContainer.classList.add('quizaccess-examguardian-ack-blink');
            if (typeof ackContainer.scrollIntoView === 'function') {
                ackContainer.scrollIntoView({behavior: 'smooth', block: 'nearest'});
            }
            ackBlinkTimer = window.setTimeout(() => {
                ackContainer.classList.remove('quizaccess-examguardian-ack-blink');
                ackBlinkTimer = null;
            }, 1450);
        }
        ackCheckbox.focus();
    };

    const evaluateAll = () => {
        const jsOk = true;
        const focusOk = !document.hidden && windowFocused;
        const agentsOk = agentsRow ? !AgentDetector.detectAutomationOrAgent().detected : true;
        const techOk = jsOk && focusOk && agentsOk;
        const ackOk = Boolean(ackCheckbox && ackCheckbox.checked);

        updateCheckRow(jsRow, jsOk ? 'ok' : 'failed', labels);
        updateCheckRow(focusRow, focusOk ? 'ok' : 'failed', labels);
        if (agentsRow) {
            updateCheckRow(agentsRow, agentsOk ? 'ok' : 'failed', labels);
        }

        const allReady = techOk && ackOk;
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.setAttribute('aria-disabled', allReady ? 'false' : 'true');
            submitBtn.classList.toggle('quizaccess-examguardian-btn-needs-ack', !allReady);
        }

        return {jsOk, focusOk, agentsOk, techOk, ackOk, allReady};
    };

    const handleBlockedStart = (e) => {
        const status = evaluateAll();
        const failedRows = [];
        if (!status.jsOk && jsRow) {
            failedRows.push(jsRow);
        }
        if (!status.focusOk && focusRow) {
            failedRows.push(focusRow);
        }
        if (agentsRow && !status.agentsOk) {
            failedRows.push(agentsRow);
        }
        if (failedRows.length > 0) {
            e.preventDefault();
            e.stopPropagation();
            highlightFailedChecks(failedRows);
            return true;
        }
        if (ackCheckbox && !ackCheckbox.checked) {
            e.preventDefault();
            e.stopPropagation();
            highlightAckRequirement();
            return true;
        }
        return false;
    };

    if (ackCheckbox) {
        ackCheckbox.addEventListener('change', () => {
            if (ackCheckbox.checked) {
                clearAckBlink();
            }
            evaluateAll();
        });
    }

    if (submitBtn) {
        submitBtn.addEventListener('click', (e) => {
            handleBlockedStart(e);
        });
    }

    window.addEventListener('blur', () => {
        windowFocused = false;
        evaluateAll();
    });

    window.addEventListener('focus', () => {
        windowFocused = true;
        evaluateAll();
    });

    document.addEventListener('visibilitychange', () => {
        windowFocused = document.hidden ? false : document.hasFocus();
        evaluateAll();
    });

    form.addEventListener('submit', (e) => {
        if (handleBlockedStart(e)) {
            return;
        }
        try {
            window.sessionStorage.setItem('examguardian_nav_ts', String(Date.now()));
        } catch (err) {
            // Ignore storage errors in restricted contexts.
        }
    });

    evaluateAll();
};
