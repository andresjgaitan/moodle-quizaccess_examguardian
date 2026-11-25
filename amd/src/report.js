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
 * Teacher incident dashboard interactivity: expandable attempt rows, AJAX incident cancellation
 * (preserving audit history), and explicit confirmation modal for purging all quiz incident data.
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
 * Map traffic-light level to Bootstrap 5 badge classes.
 *
 * @param {string} level 'danger', 'warning', or 'info'.
 * @returns {string}
 */
const badgeClassesForLevel = (level) => {
    if (level === 'danger') {
        return 'badge text-bg-danger';
    }
    if (level === 'warning') {
        return 'badge text-bg-warning text-dark';
    }
    return 'badge text-bg-info text-dark';
};

/**
 * Initialise teacher report dashboard controls.
 *
 * @param {Object} config Report configuration.
 * @param {number} config.cmid Quiz course module ID.
 */
export const init = (config) => {
    const root = document.querySelector('[data-region="eg-report-root"]');
    if (!root) {
        return;
    }

    const cmid = Number(config.cmid || root.dataset.cmid || 0);

    // 1. Expand / collapse detail rows.
    root.addEventListener('click', (e) => {
        const toggleBtn = e.target.closest('[data-action="eg-toggle-detail"]');
        if (!toggleBtn) {
            return;
        }
        const attemptId = toggleBtn.dataset.attemptid;
        const detailRow = root.querySelector(`[data-region="eg-detail-row"][data-attemptid="${attemptId}"]`);
        if (!detailRow) {
            return;
        }
        const expanded = detailRow.classList.toggle('d-none') === false;
        toggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        const chevron = toggleBtn.querySelector('[data-role="chevron"]');
        if (chevron) {
            chevron.textContent = expanded ? '\u25BC' : '\u25B6';
        }
    });

    // 2. Cancel / discount a violation without deleting the record.
    root.addEventListener('click', async(e) => {
        const cancelBtn = e.target.closest('[data-action="eg-cancel-incident"]');
        if (!cancelBtn) {
            return;
        }
        const logId = Number(cancelBtn.dataset.logid);
        const attemptId = cancelBtn.dataset.attemptid;
        if (!logId) {
            return;
        }

        cancelBtn.disabled = true;
        try {
            const response = await Ajax.call([{
                methodname: 'quizaccess_examguardian_cancel_incident',
                args: {logid: logId},
            }])[0];

            const incidentRow = root.querySelector(`[data-region="eg-incident-row"][data-logid="${logId}"]`);
            if (incidentRow) {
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
            }

            // Update violation counter and traffic-light badge on summary row.
            const summaryBadge = root.querySelector(`[data-region="eg-violation-badge"][data-attemptid="${attemptId}"]`);
            if (summaryBadge) {
                summaryBadge.className = badgeClassesForLevel(response.level);
                const countEl = summaryBadge.querySelector('[data-role="count"]');
                if (countEl) {
                    countEl.textContent = String(response.activecount);
                }
                const labelKey = response.level === 'danger'
                    ? 'level_limit_reached'
                    : (response.level === 'warning' ? 'level_near_limit' : 'level_low_info');
                const levelText = await Str.get_string(labelKey, 'quizaccess_examguardian');
                const labelEl = summaryBadge.querySelector('[data-role="levellabel"]');
                if (labelEl) {
                    labelEl.textContent = levelText;
                }
            }
        } catch (err) {
            cancelBtn.disabled = false;
            Notification.exception(err);
        }
    });

    // 3. Delete all stored incident data for this quiz (with explicit confirmation modal).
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
                        delete: strings[2],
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
            } catch (err) {
                Notification.exception(err);
            }
        });
    }
};
