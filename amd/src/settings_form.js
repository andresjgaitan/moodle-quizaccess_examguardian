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
 * Interactive profile mode cards, custom badge tracking, and smart overwrite confirmation
 * inside the standard Moodle quiz settings form (mod_quiz_mod_form).
 *
 * @module     quizaccess_examguardian/settings_form
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import ModalSaveCancel from 'core/modal_save_cancel';
import ModalEvents from 'core/modal_events';
import * as Str from 'core/str';
import Notification from 'core/notification';

const MODE_CUSTOM = 'custom';

/**
 * Return the DOM input element for an ExamGuardian setting key.
 *
 * @param {string} key Setting field name without prefix.
 * @returns {HTMLInputElement|HTMLTextAreaElement|null}
 */
const getFieldElement = (key) => document.getElementById(`id_examguardian_${key}`);

/**
 * Read current numeric/boolean value of an ExamGuardian form field.
 *
 * @param {string} key Setting field name.
 * @returns {number}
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
 * Determine if current rule fields match one of the canonical presets (ignoring independent logincidents).
 *
 * When singlePage is false, requirefullscreen is compared against 0 so Balanced and Strict modes remain
 * recognised on multipage quizzes without falsely switching to "Customised".
 *
 * @param {Object} presets Map of mode => field values.
 * @param {string} preferredMode Mode to test first.
 * @param {boolean} singlePage Whether quiz Layout is set to all questions on one page (questionsperpage === '0').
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
 * Initialise ExamGuardian settings form interactivity.
 *
 * @param {string} containerId DOM ID of the mode wrapper element containing data-presets JSON.
 */
export const init = (containerId) => {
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
    const modeCards = Array.from(document.querySelectorAll('[data-action="eg-select-mode"]'));
    const customBadge = document.querySelector('[data-region="eg-custom-badge-container"]');
    const volatileWarning = document.querySelector('[data-region="eg-volatile-warning"]');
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

    /**
     * Check whether quiz Layout is configured to display all questions on a single page.
     *
     * @returns {boolean}
     */
    const isSinglePageLayout = () => !qppEl || String(qppEl.value) === '0';

    /**
     * Enable or disable the requirefullscreen checkbox depending on Moodle's questionsperpage setting.
     *
     * @param {boolean} restorePresetWhenSingle Whether to re-check fullscreen when returning to single-page in balanced/strict.
     */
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

    /**
     * Toggle visibility of the settings body when ExamGuardian is enabled/disabled.
     */
    const syncEnabledVisibility = () => {
        bodyRegion.classList.toggle('d-none', !enableCheckbox.checked);
    };

    /**
     * Toggle warning alert when incident logging is OFF and auto-close is ON.
     */
    const syncVolatileWarning = () => {
        if (!volatileWarning) {
            return;
        }
        const loggingOn = readFieldValue('logincidents') === 1;
        const autoCloseOn = readFieldValue('autoclose') === 1;
        volatileWarning.classList.toggle('d-none', !(!loggingOn && autoCloseOn));
    };

    /**
     * Update visual active state of mode cards and the Customised badge.
     *
     * @param {string} activeMode Current mode key or 'custom'.
     */
    const updateModeUI = (activeMode) => {
        const isCustom = activeMode === MODE_CUSTOM;
        modeInput.value = activeMode;

        modeCards.forEach((card) => {
            const cardMode = card.dataset.mode;
            const selected = isCustom ? (cardMode === lastBaseMode) : (cardMode === activeMode);
            card.classList.toggle('is-active', selected);
            card.setAttribute('aria-checked', selected ? 'true' : 'false');
        });

        if (customBadge) {
            customBadge.classList.toggle('d-none', !isCustom);
        }
    };

    /**
     * Apply a preset mode to all controlled form fields.
     *
     * @param {string} mode Target mode key.
     */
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
    };

    /**
     * Handle click or keyboard selection of a mode card.
     *
     * @param {string} targetMode Selected mode key.
     */
    const handleModeSelect = async(targetMode) => {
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
        } catch (err) {
            Notification.exception(err);
        }
    };

    // Initialise Bootstrap 5 popovers on the native Moodle ? help icons without native browser title tooltips.
    document.querySelectorAll('[data-action="eg-mode-help"]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
        });
        if (window.bootstrap && window.bootstrap.Popover) {
            // eslint-disable-next-line no-new
            new window.bootstrap.Popover(btn, {
                trigger: 'click hover focus',
                html: false,
                customClass: 'quizaccess-examguardian-popover',
            });
        }
    });

    // Bind mode card interactions.
    modeCards.forEach((card) => {
        card.addEventListener('click', (e) => {
            if (e.target.closest('[data-action="eg-mode-help"]')) {
                e.stopPropagation();
                return;
            }
            handleModeSelect(card.dataset.mode);
        });
        card.addEventListener('keydown', (e) => {
            if (e.target.closest('[data-action="eg-mode-help"]')) {
                return;
            }
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                handleModeSelect(card.dataset.mode);
            }
        });
    });

    // Track manual edits on all preset-controlled fields.
    const samplePreset = presets.balanced || {};
    Object.keys(samplePreset).forEach((key) => {
        const el = getFieldElement(key);
        if (!el) {
            return;
        }
        const onFieldEdit = () => {
            syncVolatileWarning();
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

    // Initial state sync on page load.
    syncEnabledVisibility();
    syncFullscreenAvailability(false);
    syncVolatileWarning();
    const initialDetected = detectMatchingMode(presets, modeInput.value, isSinglePageLayout());
    hasManualEdits = (initialDetected === MODE_CUSTOM);
    if (!hasManualEdits) {
        lastBaseMode = initialDetected;
    }
    updateModeUI(initialDetected);
};
