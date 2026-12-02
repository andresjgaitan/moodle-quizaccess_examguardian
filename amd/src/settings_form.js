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
 * Interactive profile mode cards, custom badge tracking, cross-version BS4/BS5 accordions & help popovers,
 * and smart overwrite confirmation inside the standard Moodle quiz settings form (mod_quiz_mod_form).
 *
 * @module     quizaccess_examguardian/settings_form
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import ModalSaveCancel from 'core/modal_save_cancel';
import ModalEvents from 'core/modal_events';
import * as Str from 'core/str';
import Notification from 'core/notification';
import Templates from 'core/templates';

const MODE_CUSTOM = 'custom';

/**
 * Return the DOM input element for an ExamGuardian setting key.
 *
 * @param {string} key Setting field name without prefix.
 * @returns {HTMLInputElement|HTMLTextAreaElement|null} Field element.
 */
const getFieldElement = (key) => document.getElementById(`id_examguardian_${key}`);

/**
 * Read current numeric/boolean value of an ExamGuardian form field.
 *
 * @param {string} key Setting field name.
 * @returns {number} Numeric value (0/1 for checkboxes).
 */
const readFieldValue = (key) => {
    const el = getFieldElement(key);
    if (!el) {
        return 0;
    }
    if (el.type === 'checkbox') {
        return el.checked ? 1 : 0;
    }
    return parseInt(el.value, 10) || 0;
};

/**
 * Write a preset value into an ExamGuardian form field.
 *
 * @param {string} key Setting field name.
 * @param {number} value Preset value.
 */
const writeFieldValue = (key, value) => {
    const el = getFieldElement(key);
    if (!el) {
        return;
    }
    if (el.type === 'checkbox') {
        el.checked = Boolean(value);
    } else {
        el.value = String(value);
    }
};

/**
 * Determine if current rule fields match one of the canonical presets (ignoring independent logincidents & retentiondays).
 *
 * @param {Object} presets Map of mode => field values.
 * @param {string} preferredMode Mode to test first.
 * @param {boolean} singlePage Whether quiz Layout displays all questions on one page.
 * @returns {string} Matched mode key or 'custom'.
 */
const detectMatchingMode = (presets, preferredMode, singlePage = true) => {
    const modes = Object.keys(presets);
    const ordered = preferredMode && presets[preferredMode]
        ? [preferredMode, ...modes.filter((m) => m !== preferredMode)]
        : modes;

    for (const mode of ordered) {
        const preset = presets[mode];
        let matches = true;
        for (const [key, expected] of Object.entries(preset)) {
            if (key === 'logincidents') {
                continue;
            }
            const effectiveExpected = (key === 'requirefullscreen' && !singlePage) ? 0 : Number(expected);
            if (readFieldValue(key) !== effectiveExpected) {
                matches = false;
                break;
            }
        }
        if (matches) {
            return mode;
        }
    }
    return MODE_CUSTOM;
};

/**
 * Initialise accessible click-triggered help popovers compatible with BS5, BS4/jQuery, and standalone fallback (ACC-08, QA-08).
 */
const initModeHelpPopovers = () => {
    const helpButtons = Array.from(document.querySelectorAll('[data-action="eg-mode-help"]'));
    const activePopovers = new Map();

    const closeAllPopovers = (exceptBtn = null) => {
        helpButtons.forEach((btn) => {
            if (btn === exceptBtn) {
                return;
            }
            btn.setAttribute('aria-expanded', 'false');
            const entry = activePopovers.get(btn);
            if (!entry) {
                return;
            }
            if (entry.kind === 'bs5') {
                entry.instance.hide();
            } else if (entry.kind === 'bs4') {
                window.jQuery(btn).popover('hide');
            } else if (entry.kind === 'inline' && entry.el) {
                entry.el.remove();
                entry.el = null;
            }
        });
    };

    helpButtons.forEach((btn) => {
        const content = btn.dataset.helpContent || btn.dataset.bsContent || '';
        if (window.bootstrap && window.bootstrap.Popover) {
            const instance = window.bootstrap.Popover.getOrCreateInstance(btn, {
                trigger: 'manual',
                html: false,
                content,
                placement: 'top',
                customClass: 'quizaccess-examguardian-popover',
            });
            activePopovers.set(btn, {kind: 'bs5', instance});
        } else if (window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.popover === 'function') {
            window.jQuery(btn).popover({
                trigger: 'manual',
                html: false,
                content,
                placement: 'top',
            });
            activePopovers.set(btn, {kind: 'bs4'});
        } else {
            activePopovers.set(btn, {kind: 'inline', el: null});
        }

        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const currentlyOpen = btn.getAttribute('aria-expanded') === 'true';
            closeAllPopovers(btn);
            const entry = activePopovers.get(btn);
            if (!entry) {
                return;
            }
            if (currentlyOpen) {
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
                const card = btn.closest('[data-region="eg-mode-card"]');
                if (card) {
                    card.appendChild(box);
                    entry.el = box;
                }
            }
        });
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-action="eg-mode-help"], .popover, .quizaccess-examguardian-inline-popover')) {
            closeAllPopovers(null);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllPopovers(null);
        }
    });
};

/**
 * Initialise framework-agnostic fine-tuning accordion toggles (works identically in Moodle 4.5 BS4 and 5.3 BS5) (QA-08).
 */
const initAccordionToggles = () => {
    const buttons = Array.from(document.querySelectorAll('[data-action="eg-accordion-toggle"]'));
    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetSelector = btn.dataset.target;
            const panel = targetSelector ? document.querySelector(targetSelector) : null;
            if (!panel) {
                return;
            }
            const willExpand = panel.hasAttribute('hidden');
            if (willExpand) {
                panel.removeAttribute('hidden');
                panel.classList.add('show');
            } else {
                panel.setAttribute('hidden', 'hidden');
                panel.classList.remove('show');
            }
            btn.setAttribute('aria-expanded', willExpand ? 'true' : 'false');
            btn.classList.toggle('collapsed', !willExpand);
        });
    });
};

/**
 * Inject the adaptive ExamGuardian SVG icon at the start of the collapsible quiz form header title.
 *
 * Uses Templates.renderForPromise + DOMParser (zero innerHTML) and keeps lang strings strictly plain text.
 */
const injectSectionHeaderIcon = async() => {
    const headerRoot = document.querySelector('#id_examguardianhdr, #id_examguardianheader');
    if (!headerRoot || headerRoot.dataset.egIconInjected === '1') {
        return;
    }
    const titleEl = headerRoot.querySelector('h3') || headerRoot.querySelector('a.fheader') || headerRoot;
    headerRoot.dataset.egIconInjected = '1';

    try {
        const {html} = await Templates.renderForPromise('quizaccess_examguardian/icon_guardian', {});
        const parser = new window.DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const parsed = doc.body.firstElementChild;
        if (!parsed) {
            return;
        }
        const icon = document.importNode(parsed, true);
        icon.classList.add('quizaccess-examguardian-header-icon');
        titleEl.appendChild(icon);
    } catch (e) {
        // Ignore non-critical icon rendering errors.
    }
};

/**
 * Initialise ExamGuardian settings form interactivity.
 *
 * @param {string} containerId DOM ID of the mode wrapper element containing data-presets JSON.
 */
export const init = (containerId) => {
    injectSectionHeaderIcon();

    const modeWrapper = containerId
        ? document.getElementById(containerId)
        : document.querySelector('[data-region="eg-mode-wrapper"]');
    let presets = {};
    if (modeWrapper && modeWrapper.dataset.presets) {
        try {
            presets = JSON.parse(modeWrapper.dataset.presets);
        } catch (e) {
            presets = {};
        }
    }

    const enableCheckbox = getFieldElement('enabled');
    const bodyRegion = document.querySelector('[data-region="eg-settings-body"]');
    const modeInput = document.querySelector('input[name="examguardian_profilemode"]');
    const modeCards = Array.from(document.querySelectorAll('[data-region="eg-mode-card"]'));
    const modeButtons = Array.from(document.querySelectorAll('[data-action="eg-select-mode"]'));
    const customBadge = document.querySelector('[data-region="eg-custom-badge-container"]');
    const volatileWarning = document.querySelector('[data-region="eg-volatile-warning"]');
    const retentionRow = document.querySelector('[data-region="eg-retention-row"]');
    const retentionEl = getFieldElement('retentiondays');
    const qppEl = document.getElementById('id_questionsperpage') || document.querySelector('select[name="questionsperpage"]');
    const fullscreenEl = getFieldElement('requirefullscreen');

    if (!enableCheckbox || !bodyRegion || !modeInput) {
        return;
    }

    if (fullscreenEl) {
        fullscreenEl.setAttribute('aria-describedby', 'examguardian_requirefullscreen_note');
    }

    let hasManualEdits = false;
    let lastBaseMode = modeInput.value && presets[modeInput.value] ? modeInput.value : 'balanced';

    const isSinglePageLayout = () => !qppEl || String(qppEl.value) === '0';

    const fullscreenNote = document.getElementById('examguardian_requirefullscreen_note');
    const fullscreenWrapper = fullscreenEl ? fullscreenEl.closest('.quizaccess-examguardian-fullwidth-check') : null;
    if (fullscreenWrapper && fullscreenNote) {
        let noteBlinkTimer = null;
        fullscreenWrapper.addEventListener('click', (e) => {
            if (isSinglePageLayout() || e.target.closest('a.btn, .helptooltip, [data-bs-toggle="popover"]')) {
                return;
            }
            if (noteBlinkTimer) {
                window.clearTimeout(noteBlinkTimer);
                noteBlinkTimer = null;
            }
            fullscreenNote.classList.remove('quizaccess-examguardian-note-blink');
            // Trigger reflow so repeated clicks re-run the blink animation cleanly.
            void fullscreenNote.offsetWidth;
            fullscreenNote.classList.add('quizaccess-examguardian-note-blink');
            noteBlinkTimer = window.setTimeout(() => {
                fullscreenNote.classList.remove('quizaccess-examguardian-note-blink');
                noteBlinkTimer = null;
            }, 1400);
        });
    }

    const syncFullscreenAvailability = (restorePresetWhenSingle = false) => {
        if (!fullscreenEl) {
            return;
        }
        if (!isSinglePageLayout()) {
            fullscreenEl.checked = false;
            fullscreenEl.disabled = true;
        } else {
            fullscreenEl.disabled = false;
            if (restorePresetWhenSingle && (modeInput.value === 'balanced' || modeInput.value === 'strict')) {
                fullscreenEl.checked = true;
            }
        }
    };

    const syncEnabledVisibility = () => {
        bodyRegion.classList.toggle('d-none', !enableCheckbox.checked);
    };

    const syncVolatileWarning = () => {
        if (!volatileWarning) {
            return;
        }
        const loggingOn = readFieldValue('logincidents') === 1;
        const autoCloseOn = readFieldValue('autoclose') === 1;
        volatileWarning.classList.toggle('d-none', !(!loggingOn && autoCloseOn));
    };

    const syncRetentionVisibility = () => {
        const loggingOn = readFieldValue('logincidents') === 1;
        if (retentionRow) {
            retentionRow.classList.toggle('d-none', !loggingOn);
        }
        if (retentionEl) {
            retentionEl.disabled = !loggingOn;
        }
    };

    const updateModeUI = (activeMode) => {
        const isCustom = activeMode === MODE_CUSTOM;
        modeInput.value = activeMode;

        modeCards.forEach((card) => {
            const cardMode = card.dataset.mode;
            const selected = isCustom ? (cardMode === lastBaseMode) : (cardMode === activeMode);
            card.classList.toggle('is-active', selected);
        });

        modeButtons.forEach((btn) => {
            const btnMode = btn.dataset.mode;
            const selected = isCustom ? (btnMode === lastBaseMode) : (btnMode === activeMode);
            btn.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });

        if (customBadge) {
            customBadge.classList.toggle('d-none', !isCustom);
        }
    };

    const applyPreset = (mode) => {
        const preset = presets[mode];
        if (!preset) {
            return;
        }
        const singlePage = isSinglePageLayout();
        Object.entries(preset).forEach(([key, value]) => {
            const effectiveValue = (key === 'requirefullscreen' && !singlePage) ? 0 : value;
            writeFieldValue(key, effectiveValue);
        });
        syncFullscreenAvailability(false);
        lastBaseMode = mode;
        hasManualEdits = false;
        updateModeUI(mode);
        syncVolatileWarning();
        syncRetentionVisibility();
        const logEl = getFieldElement('logincidents');
        if (logEl) {
            logEl.dispatchEvent(new Event('change', {bubbles: true}));
        }
    };

    const handleModeSelect = async(targetMode, triggerBtn) => {
        if (!presets[targetMode]) {
            return;
        }
        if (!hasManualEdits) {
            applyPreset(targetMode);
            return;
        }

        try {
            const strings = await Str.get_strings([
                {key: 'overwrite_confirm_title', component: 'quizaccess_examguardian'},
                {key: 'overwrite_confirm_body', component: 'quizaccess_examguardian'},
                {key: 'overwrite_confirm_yes', component: 'quizaccess_examguardian'},
            ]);
            const modal = await ModalSaveCancel.create({
                title: strings[0],
                body: strings[1],
                buttons: {
                    save: strings[2],
                },
                show: true,
                removeOnClose: true,
            });
            modal.getRoot().on(ModalEvents.save, () => {
                applyPreset(targetMode);
            });
            modal.getRoot().on(ModalEvents.hidden, () => {
                if (triggerBtn && typeof triggerBtn.focus === 'function') {
                    triggerBtn.focus();
                }
            });
        } catch (err) {
            Notification.exception(err);
        }
    };

    initModeHelpPopovers();
    initAccordionToggles();

    modeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            handleModeSelect(btn.dataset.mode, btn);
        });
    });

    const samplePreset = presets.balanced || {};
    Object.keys(samplePreset).forEach((key) => {
        const el = getFieldElement(key);
        if (!el) {
            return;
        }
        const onFieldEdit = () => {
            syncVolatileWarning();
            syncRetentionVisibility();
            if (key === 'logincidents') {
                return;
            }
            const matched = detectMatchingMode(presets, lastBaseMode, isSinglePageLayout());
            hasManualEdits = (matched === MODE_CUSTOM);
            if (!hasManualEdits) {
                lastBaseMode = matched;
            }
            updateModeUI(matched);
        };
        el.addEventListener('change', onFieldEdit);
        if (el.type !== 'checkbox') {
            el.addEventListener('input', onFieldEdit);
        }
    });

    if (qppEl) {
        qppEl.addEventListener('change', () => {
            syncFullscreenAvailability(true);
            const matched = detectMatchingMode(presets, lastBaseMode, isSinglePageLayout());
            hasManualEdits = (matched === MODE_CUSTOM);
            if (!hasManualEdits) {
                lastBaseMode = matched;
            }
            updateModeUI(matched);
        });
    }

    enableCheckbox.addEventListener('change', syncEnabledVisibility);

    syncEnabledVisibility();
    syncFullscreenAvailability(false);
    syncVolatileWarning();
    syncRetentionVisibility();
    const initialDetected = detectMatchingMode(presets, modeInput.value, isSinglePageLayout());
    hasManualEdits = (initialDetected === MODE_CUSTOM);
    if (!hasManualEdits) {
        lastBaseMode = initialDetected;
    }
    updateModeUI(initialDetected);
};
