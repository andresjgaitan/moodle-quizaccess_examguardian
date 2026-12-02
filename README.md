# ExamGuardian (`quizaccess_examguardian`)

[![Moodle Plugin CI](https://github.com/andresjgaitan/moodle-quizaccess_examguardian/actions/workflows/ci.yml/badge.svg)](https://github.com/andresjgaitan/moodle-quizaccess_examguardian/actions/workflows/ci.yml)
[![Moodle 4.5 - 5.3 LTS](https://img.shields.io/badge/Moodle-4.5%20LTS%20%E2%80%93%205.3%20LTS-f98012?logo=moodle&logoColor=white)](https://moodle.org/)
[![PHP 8.1 - 8.3](https://img.shields.io/badge/PHP-8.1%20%E2%80%93%208.3-777bb4?logo=php&logoColor=white)](https://www.php.net/)
[![WCAG 2.1 AA](https://img.shields.io/badge/Accessibility-WCAG%202.1%20AA-157347)](https://www.w3.org/WAI/WCAG21/quickref/)
[![License: GPL v3+](https://img.shields.io/badge/License-GPLv3%2B-blue.svg)](LICENSE)

**ExamGuardian** is a free, open-source Moodle Quiz access rule plugin (`quizaccess_examguardian`) compatible with **Moodle 4.5 LTS through Moodle 5.3 LTS** (`MOODLE_405_STABLE` – `MOODLE_503_STABLE`). It provides configurable browser-based exam integrity safeguards, a pre-attempt rules & technical checklist, non-invasive automated browser & AI agent detection, accessible WCAG 2.1 AA student modals, server-authoritative incident tracking with Separate Groups isolation, immediate-tutor notifications, native Moodle audit events, per-quiz GDPR/FUNDAE data retention, and full Moodle Privacy API support.

---

## Languages

ExamGuardian ships with complete, 100%-parity bilingual language packs:

- **English (`en`)** — base language pack (`lang/en/quizaccess_examguardian.php`)
- **Spanish (`es`)** — full native translation (`lang/es/quizaccess_examguardian.php`)

Blank customisable quiz messages resolve dynamically via `get_string()` in each student's active Moodle language, and all student-facing messages remain strictly neutral without exposing plugin branding.

---

## Key Features

- **Native Moodle Quiz Form Integration (BS4 & BS5):** Collapsible section directly inside standard Moodle Quiz settings (`mod_form`) with 3 quick modes, automatic **Customised** badge when edited manually, smart overwrite confirmation modal, contextual `?` help on every option, independent **Save incident log** toggle, independent per-quiz **retention days** control, and framework-agnostic fine-tuning accordions.
- **Pre-Attempt Commitment & Technical Checklist:** Displays active exam rules, incident limit notice (including initial grace note when active), dynamic GDPR Article 13 retention notice (with automatic link to the Moodle site privacy policy if configured), an automated checklist (**JavaScript & connection**, **active exam window**, and **standard browser without automation/AI agents** when enabled), and a reading acknowledgement checkbox gating *Start attempt*.
- **Active Safeguards During Attempts:**
  - Clean distraction-free quiz interface during normal exam taking (no permanent badges or banners).
  - **Minor reminders** (right-click, text selection/drag outside writing inputs and native Moodle drag-and-drop questions `ddwtos`/`ddimageortext`/`ddmarker`/`ordering`, external paste) show a brief blurred overlay dismissible with `Escape` and never count toward the incident limit. Right-click remains blocked even while a modal is open to prevent opening *Inspect*.
  - **Major detections** (`Ctrl+C`/`Ctrl+X` outside answer fields, tab/window focus loss with configurable grace seconds and real elapsed-time checks on mobile wake-up, fullscreen exit on single-page quizzes with automatic fullscreen exit when finishing the exam, print/save blocking (`Ctrl+P`/`Ctrl+S`) with localised print notice, `PrintScreen` key with instant blur, DevTools shortcuts excluding `Ctrl+U` inside rich text editors, external floating extension overlays excluding assistive live regions, automated browsers / autonomous AI agents, and simultaneous duplicate sessions via `BroadcastChannel` + server heartbeat) display an accessible blurred modal (with bounce entrance animation respecting `prefers-reduced-motion`) and an optional 300-character student note (including an Art. 9 GDPR reminder).
  - **Configurable alert sound (`playsound`, `media/noup.mp3`):** Plays a short (< 2 s, WCAG 1.4.2 compliant) original alert audio file included in the plugin under GNU GPL v3+ on incident modals and review copy notices (never on fullscreen re-entry, network notices, or the transient *"Come back!"* prompt). Enabled by default and toggleable globally in Site administration for in-person exam rooms without headphones.
  - **Configurable inactivity reminder & 3rd-warning penalty:** Friendly blurred reminder (default > 15 s). The first **two** reminders are informative without counting or writing to the database; from the **third** inactivity reminder onward in an attempt (persisted across reloads via `sessionStorage`), it is recorded and counted as a **major incident**.
  - **Initial educational grace & fair auto-submit:** Optional first-incident grace warning (0 counted). When auto-submit is enabled and the limit is reached, the server submits the attempt authoritatively (via `process_submit()`/`process_grade_submission()` in Moodle 5.x or `process_finish()` in Moodle 4.5 LTS), preserving and grading all saved answers (never forcing grade `0`).
  - **Immediate-Tutor Notifications (Moodle Message API):** Sends a single GDPR-minimised alert per attempt (only when incident logging is enabled) strictly to actively enrolled teachers with `quizaccess/examguardian:receivenotifications` who share the student's group in grouped courses — never to site administrators, category managers, or tutors of other groups, and never exposing student justification text.
  - **Native Moodle Audit Trail (`\core\event\base`):** Logs immutable Moodle standard log events for `incident_cancelled`, `quiz_logs_purged`, and `attempt_autoclosed`.
  - **Lightweight Review Page Protection:** Prevents copying/printing on `review.php` for students only, while teachers and reviewers remain completely unrestricted.
- **Teacher Incident Dashboard (`report.php`):** Accessible from the quiz secondary navigation tab (**ExamGuardian**) and quiz view page. Features full **Separate Groups** isolation (`groups_print_activity_menu()`), expandable student summaries, high-contrast WCAG AA/AAA traffic-light badges, chronological incident details, **Cancel / discount incident** (preserving the audit trail), dedicated capability-gated **Export CSV** (`quizaccess/examguardian:exportreports`, with hardened formula-injection neutralisation), and dedicated capability-gated **Delete all incident data** (`quizaccess/examguardian:purgelogs`, requiring `accessallgroups` in Separate Groups).
- **Full Backup & Restore:** `backup/moodle2/` support for quiz settings (including `retentiondays`) and attempt incident data (with strict validation on restore).

---

## Quick Supervision Modes

Teachers can pick one of three preset modes in a single click or fine-tune any individual parameter. Switching quick modes never overwrites the quiz's configured `retentiondays`:

| Feature | Deterrent Mode | Balanced Mode *(Recommended)* | Strict Mode |
| --- | :---: | :---: | :---: |
| **Save incident log** *(independent toggle)* | Off *(optional)* | On | On |
| **Retention days** *(independent per-quiz setting)* | Preserved | Preserved | Preserved |
| **Content protection** *(copy/cut, paste, right-click, selection, print, PrintScreen, DevTools)* | On | On | On |
| **Detect automated browsers & AI agents** | Off | On | On |
| **Detect floating extension overlays** | Off | Off | On |
| **Tab / window switch detection** | On *(10 s grace)* | On *(5 s grace)* | On *(3 s grace)* |
| **Require fullscreen** *(single-page quizzes only)* | Off | On | On |
| **Inactivity reminder** *(1st–2nd friendly; 3rd+ major incident)* | Off | On *(15 s)* | On *(15 s)* |
| **Simultaneous multi-tab/device detection** | Off | Off | On |
| **First incident without penalty (grace warning)** | Off | On | On |
| **Maximum active incidents allowed** | No automatic limit (`0`) | `5` | `3` |
| **Notify teacher at limit** *(requires logging ON)* | Off | On | On |
| **Auto-submit attempt at limit** | Off | Off | On |

> **Single-page fullscreen note:** Fullscreen enforcement is automatically limited to quizzes whose *Layout* shows all questions on one page (`questionsperpage = 0`) to prevent unwanted browser fullscreen exits across page reloads.

---

## Automated Browser & AI Agent Detection (Privacy-Safe)

When **Detect automated browsers and AI agents** (`detectagents`) is enabled:

- **Pre-attempt check:** Verifies before starting the attempt that the browser is not driven by WebDriver/automation engines or known browser AI agent markers.
- **Runtime monitoring:** Periodically verifies (every 10 s with a 15 s cooldown, never colliding with open modals) for:
  - `navigator.webdriver === true`
  - Known automation globals (`__playwright`, `__puppeteer`, Selenium/WebDriver/ChromeDriver `cdc_*` globals, Phantom/Nightmare)
  - Explicit AI agent DOM markers (`[data-mcp]`, `[data-claude]`, `[data-anthropic]`, `[data-selenium]`, `[data-puppeteer]`, and injected Comet extension resources)
  - Runtime tampering of `window.fetch` or `document.addEventListener` compared against the attempt startup baseline *(note: institutional APM or third-party scripts that wrap `window.fetch` dynamically after quiz startup may trigger this check; disable `detectagents` if your site injects late APM wrappers)*
- **Zero invasive fingerprinting:** Strictly **does not** collect Canvas/WebGL fingerprints, IP addresses, hardware identifiers, or personal browser extension inventories.

### Technical Scope & Honest Limitations

Browser-based detections are indicative academic integrity safeguards designed for modern desktop browsers (Chrome, Edge, Firefox). Mobile/tablet support may be partial (e.g., fullscreen API is unavailable on iPhone/iOS). They cannot detect external devices, OS-level capture tools, or closed browser side panels, and do not replace invigilated environments or kiosk browsers such as Safe Exam Browser (SEB). ExamGuardian never records the screen, microphone, or camera.

### Desktop vs. Mobile / Tablet (Android & iOS) Support & Limitations

| Safeguard / Capability | Desktop (Chrome / Edge / Firefox) | Android (Chrome / Edge) | iPhone / iPad (iOS Safari) |
| --- | :---: | :---: | :---: |
| **Tab / app switch (`detectfocus`)** | Full (`visibilitychange` + `blur` + grace timer) | Full *(measures real elapsed time on return even if background JS timers were frozen)* | Full *(measures real elapsed time on return even if iOS froze background JS)* |
| **Fullscreen enforcement (`requirefullscreen`)** | Full on single-page quizzes *(auto-exits on finish)* | Supported on single-page quizzes *(auto-exits on finish)* | **Gracefully skipped** *(iPhone Safari does not expose `document.fullscreenEnabled`; students are never locked out)* |
| **Text selection & long-press (`detectselection`)** | Full (`user-select: none`, `selectstart`, `dragstart`, `Ctrl+A`) | Full (`user-select: none` + `-webkit-touch-callout: none`) | Partial (`-webkit-user-select: none` + `-webkit-touch-callout: none` blocks native callout menus while preserving inputs) |
| **Copy / cut / paste (`detectcopycut`, `detectpaste`)** | Full (`copy`/`cut`/`paste` + keyboard shortcuts) | Supported for clipboard events | Supported for clipboard events |
| **Print / save page (`detectprint`)** | Full (`@media print` hiding + `beforeprint` + `Ctrl+P`/`Ctrl+S`) | Supported (`@media print` + `beforeprint`) | Partial (`@media print` hides exam content in print/PDF preview) |
| **Screenshots (`detectprintscreen`)** | Keyboard `PrintScreen` key only *(OS snipping tools undetectable)* | **Not detectable** *(hardware volume+power capture is OS-level)* | **Not detectable** *(hardware button capture is OS-level)* |
| **DevTools shortcuts (`detectdevtools`)** | Full (`F12`, `Ctrl+Shift+I/J/C`, `Ctrl+U`, console notice) | N/A *(no local mobile DevTools)* | N/A *(no local mobile DevTools)* |
| **Inactivity detection (`detectinactivity`)** | Full *(1st–2nd friendly; 3rd+ major incident)* | Full *(touch/scroll resets timer)* | Full *(touch/scroll resets timer)* |
| **Alert sound (`playsound`, `media/noup.mp3`)** | Full *(WCAG 1.4.2 short sound, silent fallback on autoplay block)* | Supported after user gesture | Supported after user gesture *(respects silent switch)* |

---

## Accessibility (WCAG 2.1 AA) & Assistive Technology Guidance

ExamGuardian is engineered to meet **WCAG 2.1 Level AA** across Boost Light, Boost Dark, Bootstrap 4 (Moodle 4.5 LTS), and Bootstrap 5 (Moodle 5.3 LTS):

- **Keyboard & Focus Management:** Full keyboard operation across settings, preflight, attempt modals, and teacher dashboard. Modals implement the WAI-ARIA APG `alertdialog` pattern (`aria-modal="true"`, `aria-labelledby`, `aria-describedby`, initial focus on the dialog container, full `#page-wrapper` inertness, internal scrolling at 200%–400% zoom, and `Escape` dismissal for minor/review notices).
- **Rich Text & Editor Compatibility:** `Ctrl+U` / `Cmd+U` (underline) is permitted inside TinyMCE, Atto, and open-answer fields, and native Moodle drag-and-drop question types (`ddwtos`, `ddimageortext`, `ddmarker`, `ordering`) remain unrestricted.
- **Screen Reader & Live Region Hygiene:** Non-blocking live announcements for incident cancellations and justification character milestones (50 chars remaining / limit reached) without per-keystroke chatter; floating overlay detection automatically ignores assistive regions carrying `role="status"`, `role="alert"`, or `aria-live`.
- **Teacher Recommendations for Students Using Assistive Technology:**
  - **Screen readers (NVDA, JAWS, VoiceOver):** Reading long question stems without keyboard input can trigger the 15 s inactivity reminder (the first two reminders are non-penalising; from the third onward it counts as a major incident). For cohorts using screen readers, increase **Inactivity time** to `60–120 s` or disable `detectinactivity`.
  - **OS magnifiers, on-screen keyboards, and selection-based TTS tools:** Moving focus to an OS-level accessibility utility or selecting question text for text-to-speech may conflict with `requirefullscreen`, `detectfocus`, or `detectselection`. Teachers should configure a dedicated accessible quiz instance or switch to **Deterrent Mode** / adjust the relevant flags when reasonable accommodations are required.

---

## Privacy, GDPR & Subsidised Training (e.g. FUNDAE) Guide

ExamGuardian is engineered with **Privacy by Design** (GDPR Articles 5, 13, 15, 17, 22, 25, and 32):

- **Independent "Save incident log" toggle:** When disabled (`logincidents = 0`), **zero** personal incident or state rows are written to Moodle's database and **zero** teacher notifications are stored/sent.
- **Strict data minimisation:** Stores only attempt/user IDs, categorised event code, severity, status, optional time away (seconds), optional plain-text student note (max 300 chars with Art. 9 sensitive-data warning), and timestamps. No screenshots, no keystrokes, no IP addresses, no device fingerprints.
- **Per-Quiz Data Retention (`retentiondays`):**
  - Site administrators configure the site-wide default (default: **180 days**, range `0–3650`) under *Site administration → Plugins → Activity modules → Quiz → Access rules → ExamGuardian*.
  - Teachers can override the retention period **individually on each quiz** directly below *Save incident log*:
    - `180–365` days for standard academic courses.
    - `1460` days (**4 years**) for subsidised training audits such as **FUNDAE** in Spain.
    - `0` to disable automatic age-based deletion when retention is governed directly by institutional archiving/deletion workflows.
  - The daily scheduled task (`\quizaccess_examguardian\task\cleanup_incidents_task`) deletes expired `log` and `att` records together in batches of 5,000 aligned with each attempt's completion timestamp (`qa.timefinish`), strictly preserving in-progress attempts and `retentiondays = 0` quizzes.
- **Automatic Cascade Cleanup:** Deleting an attempt, deleting a quiz, or resetting a course with *Delete all quiz attempts* enabled (`\core\event\course_reset_ended`) immediately removes associated incident records while preserving quiz settings.
- **Full Moodle Privacy API:** Implements `\core_privacy\local\metadata\provider` (declaring all 3 tables, all fields including `sessiontoken`/`lasteventtime`, and the `core_message` subsystem link), `\core_privacy\local\request\plugin\provider`, and `\core_privacy\local\request\core_userlist_provider` for complete personal data export (including teacher metadata without exposing third-party student data per GDPR Art. 15.4), deletion, and teacher anonymisation (`cancelledby = 0`, `usermodified = 0`).
- **Role Separation & Confidentiality:**
  - `quizaccess/examguardian:viewreports` — view incident dashboard (filtered to own groups in Separate Groups; suitable for read-only tutors or FUNDAE inspectors).
  - `quizaccess/examguardian:exportreports` — download CSV reports (granted to `editingteacher` and `manager` by default, excluded from non-editing `teacher`).
  - `quizaccess/examguardian:manageincidents` — cancel/discount individual incidents (restricted to shared groups in Separate Groups).
  - `quizaccess/examguardian:purgelogs` — purge all stored quiz logs (requires `accessallgroups` in Separate Groups; confirmation dialog includes a FUNDAE 4-year custody warning).
  - `quizaccess/examguardian:receivenotifications` — receive limit-reached alerts (granted only to enrolled `teacher` and `editingteacher` sharing the student's group; never `manager` or site admins).
- **Institutional DPO Responsibility:** ExamGuardian provides technical Privacy-by-Design safeguards, but the training centre / data controller remains responsible for legal basis (GDPR Art. 6.1.b/c/e), Records of Processing Activities (ROPA/RAT), employee/trainee privacy notices (e.g. LOPDGDD Arts. 87–89), DPIA assessment where applicable (Art. 35), and statutory data blocking (Art. 32 LOPDGDD) during the 4-year FUNDAE audit custody window.

---

## Installation

1. Copy or clone this repository into your Moodle tree:
   - **Moodle 5.1 – 5.3 LTS (`public/` layout):**
     ```bash
     git clone https://github.com/andresjgaitan/moodle-quizaccess_examguardian.git public/mod/quiz/accessrule/examguardian
     ```
   - **Moodle 4.5 LTS – 5.0 (classic root layout):**
     ```bash
     git clone https://github.com/andresjgaitan/moodle-quizaccess_examguardian.git mod/quiz/accessrule/examguardian
     ```
2. Run the Moodle CLI upgrade (or visit *Site administration → Notifications*):
   ```bash
   php admin/cli/upgrade.php --non-interactive
   ```
3. Purge caches:
   ```bash
   php admin/cli/purge_caches.php
   ```
4. Configure site-wide defaults and default GDPR retention days at:
   *Site administration → Plugins → Activity modules → Quiz → Access rules → ExamGuardian*.

---

## Development, Testing & Code Quality

### Building JavaScript & Checking Lints (Grunt + ESLint + Stylelint)

All JavaScript modules live in `amd/src/` (`agent_detector.js`, `monitor.js`, `overlay.js`, `preflight.js`, `report.js`, `session_sync.js`, `settings_form.js`) and are compiled to `amd/build/` using Moodle's Grunt toolchain:

```bash
grunt amd --root=public/mod/quiz/accessrule/examguardian
grunt stylelint --root=public/mod/quiz/accessrule/examguardian
```

### Running PHPUnit & Behat Tests

```bash
vendor/bin/phpunit --testsuite quizaccess_examguardian_testsuite
```

Behat scenarios are located in `tests/behat/` covering quiz settings, standard quiz non-regression, student attempt & review protection, WebDriver agent detection, and teacher report dashboard workflows.

---

## Author & License

- **Author:** Andrés Gaitán `<andresjgaitan@gmail.com>`
- **License:** [GNU General Public License v3.0 or later](LICENSE)
