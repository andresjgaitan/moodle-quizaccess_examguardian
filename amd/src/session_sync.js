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
 * Server synchronisation, heartbeat, BroadcastChannel duplicate-tab detection,
 * justification submission, and volatile-mode attempt closure for ExamGuardian.
 *
 * @module     quizaccess_examguardian/session_sync
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

/**
 * Generate or retrieve a per-tab session token stored in sessionStorage (isolated per browser tab).
 *
 * @param {number} attemptId Quiz attempt ID.
 * @returns {string} Per-tab session token.
 */
export const getTabToken = (attemptId) => {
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
 * Persist a key-value pair safely into sessionStorage.
 *
 * @param {string} key Storage key.
 * @param {string} value String value to store.
 */
const safeSessionSet = (key, value) => {
    try {
        window.sessionStorage.setItem(key, value);
    } catch (e) {
        // Ignore storage restrictions.
    }
};

/**
 * Create a session synchronisation manager for an active quiz attempt.
 *
 * @param {Object} params Dependencies.
 * @param {number} params.attemptId Quiz attempt ID.
 * @param {string} params.tabToken Per-tab browser token.
 * @param {Object} params.config Monitor configuration payload.
 * @param {Object} params.state Shared mutable monitor state.
 * @param {Function} params.isBlockingModalActive Predicate checking if a blocking modal is active.
 * @param {Function} params.onNetworkFailure Callback invoked after consecutive heartbeat failures.
 * @param {Function} params.onSyncResponse Callback invoked after initial or periodic sync responses.
 * @param {Function} params.onBroadcastDuplicate Callback invoked when BroadcastChannel detects a live sibling tab.
 * @returns {Object} Session sync API.
 */
export const createSessionSync = ({
    attemptId,
    tabToken,
    config,
    state,
    isBlockingModalActive,
    onNetworkFailure,
    onSyncResponse,
    onBroadcastDuplicate,
}) => {
    const volatileCountKey = `examguardian_vcount_${attemptId}`;
    const volatileGraceKey = `examguardian_vgrace_${attemptId}`;

    if (!config.logincidents) {
        try {
            state.activeCount = parseInt(window.sessionStorage.getItem(volatileCountKey), 10) || 0;
            state.graceUsed = window.sessionStorage.getItem(volatileGraceKey) === '1';
        } catch (e) {
            // Keep defaults 0 / false.
        }
    }

    /**
     * Call the unified Moodle External API sync endpoint.
     *
     * @param {string} eventType Optional event code.
     * @param {number} duration Optional duration in seconds.
     * @param {boolean} isInit True on initial page load so resumed tabs claim ownership cleanly.
     * @returns {Promise<Object|null>} Server response object or null.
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
                if (typeof onNetworkFailure === 'function') {
                    onNetworkFailure();
                }
            }
            return null;
        }
    };

    /**
     * Submit an optional student justification note to the server without ever trapping the student.
     *
     * @param {number} logId Logged incident ID.
     * @param {string} text Plain-text student note (<= 300 chars).
     * @returns {Promise<void>}
     */
    const submitJustification = async(logId, text) => {
        try {
            await Ajax.call([{
                methodname: 'quizaccess_examguardian_submit_justification',
                args: {
                    logid: logId,
                    justification: text,
                },
            }])[0];
        } catch (e) {
            // Never trap the student if saving justification fails.
        }
    };

    /**
     * Handle a major supervision event locally when incident logging is disabled (zero DB writes, zero notifications).
     *
     * @returns {Promise<{logId: number, recordedStatus: string}>} Volatile event result.
     */
    const handleVolatileMajorEvent = async() => {
        if (config.isdeterrent) {
            return {logId: 0, recordedStatus: 'info'};
        }
        if (config.initialgrace && !state.graceUsed) {
            state.graceUsed = true;
            safeSessionSet(volatileGraceKey, '1');
            return {logId: 0, recordedStatus: 'grace'};
        }

        state.activeCount++;
        safeSessionSet(volatileCountKey, String(state.activeCount));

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
                // Fall through to warning modal if finish request fails.
            }
        }

        return {logId: 0, recordedStatus: 'active'};
    };

    /**
     * Start instant same-browser duplicate-tab detection via BroadcastChannel.
     */
    const startBroadcastChannel = () => {
        if (!config.detectsession || typeof window.BroadcastChannel !== 'function') {
            return;
        }
        try {
            const channel = new window.BroadcastChannel(`examguardian_attempt_${attemptId}`);
            channel.addEventListener('message', (e) => {
                if (state.finished || !e.data || e.data.token === tabToken) {
                    return;
                }
                if (e.data.type === 'claim') {
                    channel.postMessage({type: 'alive', token: tabToken});
                    onBroadcastDuplicate();
                } else if (e.data.type === 'alive') {
                    onBroadcastDuplicate();
                }
            });
            channel.postMessage({type: 'claim', token: tabToken});
            window.addEventListener('pagehide', () => {
                channel.close();
            });
        } catch (e) {
            // Ignore BroadcastChannel errors; server heartbeat remains active.
        }
    };

    /**
     * Start initial session claim and periodic server heartbeat (with explicit .catch() handling).
     */
    const startHeartbeat = () => {
        if (!config.logincidents) {
            return;
        }
        const safeSync = (isInit) => {
            syncWithServer('', 0, isInit)
                .then((resp) => {
                    if (resp && typeof onSyncResponse === 'function') {
                        onSyncResponse(resp);
                    }
                    return resp;
                })
                .catch(() => null);
        };

        safeSync(true);

        const hbMs = Math.max(10, Number(config.heartbeatinterval) || 20) * 1000;
        window.setInterval(() => {
            if (!state.finished && !isBlockingModalActive()) {
                safeSync(false);
            }
        }, hbMs);
    };

    return {
        syncWithServer,
        submitJustification,
        handleVolatileMajorEvent,
        startBroadcastChannel,
        startHeartbeat,
    };
};
