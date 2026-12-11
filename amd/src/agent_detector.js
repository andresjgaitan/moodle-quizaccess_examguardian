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
 * Lightweight, privacy-respecting detector for automated browsers, autonomous AI agents,
 * and runtime exam function tampering.
 *
 * Strictly avoids invasive fingerprinting: collects no Canvas/WebGL hashes, no IP addresses,
 * and no inventory of personal browser extensions.
 *
 * @module     quizaccess_examguardian/agent_detector
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const AUTOMATION_GLOBALS = [
    '__playwright',
    '__puppeteer',
    '__selenium_evaluate',
    '__webdriver_evaluate',
    '__fxdriver_evaluate',
    '__driver_evaluate',
    '__selenium_unwrapped',
    '_selenium',
    '_phantom',
    'callPhantom',
    '__nightmare',
    'cdc_adoQpoasnfa76pfcZLmcfl_Array',
    'cdc_adoQpoasnfa76pfcZLmcfl_Promise',
    'cdc_adoQpoasnfa76pfcZLmcfl_Symbol',
];

const AGENT_DOM_SELECTOR = '[data-mcp], [data-claude], [data-anthropic], [data-selenium], [data-puppeteer]';

const COMET_EXTENSION_ID = 'npclhjbddhklpbnacpjloidibaggcgon';

/**
 * Check whether an automated browser engine or autonomous browser AI agent is present.
 *
 * @returns {{detected: boolean, reason: string}}
 */
export const detectAutomationOrAgent = () => {
    try {
        if (typeof navigator !== 'undefined' && navigator.webdriver === true) {
            return {detected: true, reason: 'webdriver'};
        }
    } catch (e) {
        // Ignore restricted navigator access.
    }

    try {
        for (const prop of AUTOMATION_GLOBALS) {
            if (typeof window !== 'undefined' && typeof window[prop] !== 'undefined') {
                return {detected: true, reason: 'automation_global'};
            }
            if (typeof document !== 'undefined' && typeof document[prop] !== 'undefined') {
                return {detected: true, reason: 'automation_global'};
            }
        }
    } catch (e) {
        // Ignore restricted global property checks.
    }

    try {
        if (typeof document !== 'undefined' && document.querySelector) {
            if (document.querySelector(AGENT_DOM_SELECTOR)) {
                return {detected: true, reason: 'agent_dom_marker'};
            }
            const cometSelector =
                `script[src*="${COMET_EXTENSION_ID}"], ` +
                `link[href*="${COMET_EXTENSION_ID}"], ` +
                `style[data-href*="${COMET_EXTENSION_ID}"], ` +
                `iframe[src*="${COMET_EXTENSION_ID}"]`;
            if (document.querySelector(cometSelector)) {
                return {detected: true, reason: 'comet_agent'};
            }
        }
    } catch (e) {
        // Ignore DOM query errors.
    }

    return {detected: false, reason: ''};
};

/**
 * Capture an initial runtime integrity baseline of core browser functions at attempt startup.
 *
 * @returns {{fetchSig: string, addEventListenerSig: string}}
 */
export const createIntegrityBaseline = () => {
    let fetchSig = '';
    let addEventListenerSig = '';

    try {
        if (typeof window !== 'undefined' && typeof window.fetch === 'function') {
            fetchSig = String(window.fetch).slice(0, 80);
        }
    } catch (e) {
        fetchSig = '';
    }

    try {
        if (typeof document !== 'undefined' && typeof document.addEventListener === 'function') {
            addEventListenerSig = String(document.addEventListener).slice(0, 80);
        }
    } catch (e) {
        addEventListenerSig = '';
    }

    return {fetchSig, addEventListenerSig};
};

/**
 * Verify whether core browser functions were overwritten after the attempt started.
 *
 * @param {{fetchSig: string, addEventListenerSig: string}|null} baseline Baseline captured at startup.
 * @returns {boolean}
 */
export const isIntegrityTampered = (baseline) => {
    if (!baseline) {
        return false;
    }

    try {
        if (baseline.fetchSig !== '' && typeof window !== 'undefined') {
            if (typeof window.fetch !== 'function' || String(window.fetch).slice(0, 80) !== baseline.fetchSig) {
                return true;
            }
        }
    } catch (e) {
        // Ignore restricted access.
    }

    try {
        if (baseline.addEventListenerSig !== '' && typeof document !== 'undefined') {
            if (
                typeof document.addEventListener !== 'function' ||
                String(document.addEventListener).slice(0, 80) !== baseline.addEventListenerSig
            ) {
                return true;
            }
        }
    } catch (e) {
        // Ignore restricted access.
    }

    return false;
};
