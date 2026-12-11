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
 * Teacher incident dashboard interactivity: expandable attempt rows, accessible AJAX incident cancellation
 * (preserving audit history, restoring focus, and announcing live-region updates), and explicit confirmation
 * modal for purging all quiz incident data.
 *
 * @module     quizaccess_examguardian/report
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import ModalDeleteCancel from 'core/modal_delete_cancel';
import ModalEvents from 'core/modal_events';
import Notification from 'core/notification';
import * as Str from 'core/str';

/**
 * Map traffic-light level to high-contrast encapsulated badge classes (ACC-04).
 *
 * @param {string} level 'danger', 'warning', or 'info'.
 * @returns {string} CSS classes for the badge element.
 */
const badgeClassesForLevel = (level) => {
    if (level === 'danger') {
        return 'badge quizaccess-examguardian-badge-danger';
    }
    if (level === 'warning') {
        return 'badge quizaccess-examguardian-badge-warning';
    }
    return 'badge quizaccess-examguardian-badge-info';
};

/**
 * Map traffic-light level to its language string key without nested ternaries.
 *
 * @param {string} level 'danger', 'warning', or 'info'.
 * @returns {string} Language string key.
 */
const labelKeyForLevel = (level) => {
    if (level === 'danger') {
        return 'level_limit_reached';
    }
    if (level === 'warning') {
        return 'level_near_limit';
    }
    return 'level_low_info';
};

/**
 * Update the incident row DOM after cancellation and move focus to statusCell for screen readers (ACC-06).
 *
 * @param {HTMLElement} root Report root container.
 * @param {number} logId Cancelled incident log ID.
 * @param {Object} response External API response payload.
 */
const updateCancelledIncidentRow = (root, logId, response) => {
    const incidentRow = root.querySelector(`[data-region="eg-incident-row"][data-logid="${logId}"]`);
    if (!incidentRow) {
        return;
    }

    const statusCell = incidentRow.querySelector('[data-region="eg-status-cell"]');
    if (statusCell) {
        statusCell.textContent = '';
        const badge = document.createElement('span');
        badge.className = 'badge text-bg-secondary';
        badge.textContent = response.statuslabel;
        statusCell.appendChild(badge);

        const meta = document.createElement('div');
        meta.className = 'small text-muted mt-1';
        meta.textContent = `${response.cancelledby} (${response.timecancelledformatted})`;
        statusCell.appendChild(meta);
    }

    const actionCell = incidentRow.querySelector('[data-region="eg-action-cell"]');
    if (actionCell) {
        actionCell.textContent = '';
        const dash = document.createElement('span');
        dash.className = 'text-muted small';
        dash.textContent = '\u2014';
        actionCell.appendChild(dash);
    }

    if (statusCell) {
        statusCell.setAttribute('tabindex', '-1');
        statusCell.focus();
    }
};

/**
 * Initialise teacher report dashboard controls.
 */
export const init = () => {
    const root = document.querySelector('[data-region="eg-report-root"]');
    if (!root) {
        return;
    }

    const cmid = Number(root.dataset.cmid || 0);
    const liveRegion = root.querySelector('[data-region="eg-report-live"]');

    // 1. Expand / collapse detail rows via toggle button or clicking anywhere on the summary row.
    const toggleDetailForRow = (summaryRow) => {
        if (!summaryRow) {
            return;
        }
        const attemptId = Number(summaryRow.dataset.attemptid || 0);
        if (!attemptId) {
            return;
        }
        const detailRow = root.querySelector(`[data-region="eg-detail-row"][data-attemptid="${attemptId}"]`);
        if (!detailRow) {
            return;
        }
        const expanded = detailRow.classList.toggle('d-none') === false;
        const toggleBtn = summaryRow.querySelector('[data-action="eg-toggle-detail"]');
        if (toggleBtn) {
            toggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        }
    };

    root.addEventListener('click', (e) => {
        const toggleBtn = e.target.closest('[data-action="eg-toggle-detail"]');
        if (toggleBtn) {
            toggleDetailForRow(toggleBtn.closest('[data-region="eg-summary-row"]'));
            return;
        }
        const summaryRow = e.target.closest('tr[data-region="eg-summary-row"]');
        if (!summaryRow || e.target.closest('a, button, input, select, textarea')) {
            return;
        }
        toggleDetailForRow(summaryRow);
    });

    // 2. Cancel / discount a violation without deleting the record.
    root.addEventListener('click', async(e) => {
        const cancelBtn = e.target.closest('[data-action="eg-cancel-incident"]');
        if (!cancelBtn) {
            return;
        }
        const logId = Number(cancelBtn.dataset.logid || 0);
        const attemptId = Number(cancelBtn.dataset.attemptid || 0);
        if (!logId || !attemptId) {
            return;
        }

        cancelBtn.disabled = true;
        try {
            const response = await Ajax.call([{
                methodname: 'quizaccess_examguardian_cancel_incident',
                args: {logid: logId},
            }])[0];

            updateCancelledIncidentRow(root, logId, response);

            const summaryBadge = root.querySelector(`[data-region="eg-violation-badge"][data-attemptid="${attemptId}"]`);
            if (summaryBadge) {
                summaryBadge.className = badgeClassesForLevel(response.level);
                const countEl = summaryBadge.querySelector('[data-role="count"]');
                if (countEl) {
                    countEl.textContent = String(response.activecount);
                }
                const levelText = await Str.get_string(labelKeyForLevel(response.level), 'quizaccess_examguardian');
                const labelEl = summaryBadge.querySelector('[data-role="levellabel"]');
                if (labelEl) {
                    labelEl.textContent = levelText;
                }
            }

            if (liveRegion) {
                const announcement = await Str.get_string('report_live_cancelled', 'quizaccess_examguardian', {
                    status: response.statuslabel,
                    activecount: response.activecount,
                });
                liveRegion.textContent = announcement;
            }
        } catch (err) {
            cancelBtn.disabled = false;
            Notification.exception(err);
        }
    });

    // 3. Delete all stored incident data for this quiz (with explicit confirmation modal & focus return).
    const purgeBtn = root.querySelector('[data-action="eg-purge-logs"]');
    if (purgeBtn && cmid > 0) {
        purgeBtn.addEventListener('click', async() => {
            try {
                const strings = await Str.get_strings([
                    {key: 'purge_confirm_title', component: 'quizaccess_examguardian'},
                    {key: 'purge_confirm_body', component: 'quizaccess_examguardian'},
                    {key: 'purge_confirm_yes', component: 'quizaccess_examguardian'},
                ]);

                const modal = await ModalDeleteCancel.create({
                    title: strings[0],
                    body: strings[1],
                    buttons: {
                        'delete': strings[2],
                    },
                    show: true,
                    removeOnClose: true,
                });

                modal.getRoot().on(ModalEvents.delete, async() => {
                    try {
                        await Ajax.call([{
                            methodname: 'quizaccess_examguardian_purge_quiz_logs',
                            args: {cmid},
                        }])[0];
                        window.location.reload();
                    } catch (err) {
                        Notification.exception(err);
                    }
                });

                modal.getRoot().on(ModalEvents.hidden, () => {
                    purgeBtn.focus();
                });
            } catch (err) {
                Notification.exception(err);
            }
        });
    }
};
