# ExamGuardian (`quizaccess_examguardian`)

[![Moodle Plugin CI](https://github.com/andresjgaitan/moodle-quizaccess_examguardian/actions/workflows/ci.yml/badge.svg)](https://github.com/andresjgaitan/moodle-quizaccess_examguardian/actions/workflows/ci.yml)
[![Moodle 5.3 LTS](https://img.shields.io/badge/Moodle-5.3%20LTS-f98012?logo=moodle&logoColor=white)](https://moodle.org/)
[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4?logo=php&logoColor=white)](https://www.php.net/)
[![License: GPL v3+](https://img.shields.io/badge/License-GPLv3%2B-blue.svg)](LICENSE)

**ExamGuardian** is a free, open-source Moodle Quiz access rule plugin (`quizaccess_examguardian`) built for **Moodle 5.3 LTS** (`MOODLE_503_STABLE`). It provides configurable browser-based exam integrity safeguards, a pre-attempt rules & technical checklist, non-invasive automated browser & AI agent detection, real-time student feedback modals, server-authoritative incident tracking and teacher notifications, a teacher incident dashboard, and privacy-by-design GDPR compliance.

---

## Languages

ExamGuardian ships with complete, 100%-parity bilingual language packs:

- **English (`en`)** — base language pack (`lang/en/quizaccess_examguardian.php`)
- **Spanish (`es`)** — full native translation (`lang/es/quizaccess_examguardian.php`)

Blank customisable quiz messages resolve dynamically via `get_string()` in each student's active Moodle language, and all student-facing messages remain strictly neutral without exposing plugin branding.

---

## Key Features

- **Native Moodle 5.3 Quiz Form Integration:** Collapsible section directly inside standard Moodle Quiz settings (`mod_form`) with 3 quick modes, automatic **Customised** badge when edited manually, smart overwrite confirmation modal, contextual `?` help on every option, and Bootstrap 5 fine-tuning accordions.
- **Pre-Attempt Commitment & Technical Checklist:** Displays active exam rules, incident limit notice, GDPR privacy notice, an automated checklist (**JavaScript & connection**, **active exam window**, and **standard browser without automation/AI agents** when enabled), and a reading acknowledgement checkbox gating the *Start attempt* button.
- **Active Safeguards During Attempts:**
  - Clean distraction-free quiz interface during normal exam taking (no permanent badges or banners).
  - **Minor reminders** (right-click, text selection/drag outside writing inputs and native Moodle drag-and-drop questions `ddwtos`/`ddimageortext`/`ddmarker`/`ordering`, external paste) show a brief semi-transparent overlay and never count toward the incident limit.
  - **Major detections** (`Ctrl+C`/`Ctrl+X` outside answer fields, tab/window focus loss with configurable grace seconds, fullscreen exit on single-page quizzes, print/save blocking, `PrintScreen` key with instant blur, DevTools shortcuts + styled console notice, external floating extension overlays, automated browsers / autonomous AI agents, and simultaneous duplicate sessions via `BroadcastChannel` + server heartbeat) display a blurred modal with an optional 300-character student note (including an Art. 9 GDPR reminder).
  - **Configurable inactivity reminder:** Friendly blurred reminder (default > 15 s) that never counts as an incident and never writes to the database.
  - **Initial educational grace & fair auto-submit:** Optional first-incident grace warning (0 counted). When auto-submit is enabled and the limit is reached, the server submits the attempt authoritatively via `quiz_attempt::process_submit()` + `process_grade_submission()`, preserving and grading all saved answers (never forcing grade `0`).
  - **Teacher Notifications (Moodle Message API):** Sends a single GDPR-minimised alert per attempt when the allowed incident limit is reached (never includes student justification text).
  - **Lightweight Review Page Protection:** Prevents copying/printing on `review.php` for students only, while teachers and reviewers remain completely unrestricted.
- **Teacher Incident Dashboard (`report.php`):** Accessible from the quiz secondary navigation tab (**ExamGuardian**) and quiz view page. Features expandable student summaries, traffic-light severity badges, chronological incident details, **Cancel / discount incident** (preserving the audit trail), **Export CSV** (with spreadsheet formula-injection neutralisation), and **Delete all incident data**.
- **Full Backup & Restore:** `backup/moodle2/` support for quiz settings and attempt incident data (including course/activity duplication).

---

## Quick Supervision Modes

Teachers can pick one of three preset modes in a single click or fine-tune any individual parameter:

| Feature | Deterrent Mode | Balanced Mode *(Recommended)* | Strict Mode |
| --- | :---: | :---: | :---: |
| **Save incident log** *(independent toggle)* | Off *(optional)* | On | On |
| **Content protection** *(copy/cut, paste, right-click, selection, print, PrintScreen, DevTools)* | On | On | On |
| **Detect automated browsers & AI agents** | Off | On | On |
| **Detect floating extension overlays** | Off | Off | On |
| **Tab / window switch detection** | On *(10 s grace)* | On *(5 s grace)* | On *(3 s grace)* |
| **Require fullscreen** *(single-page quizzes only)* | Off | On | On |
| **Inactivity reminder** *(informative, 0 penalty)* | Off | On *(15 s)* | On *(15 s)* |
| **Simultaneous multi-tab/device detection** | Off | Off | On |
| **First incident without penalty (grace warning)** | Off | On | On |
| **Maximum active incidents allowed** | Unlimited (`0`) | `5` | `3` |
| **Notify teacher at limit** | Off | On | On |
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
  - Runtime tampering of `window.fetch` or `document.addEventListener` compared against the attempt startup baseline
- **Zero invasive fingerprinting:** Strictly **does not** collect Canvas/WebGL fingerprints, IP addresses, hardware identifiers, or personal browser extension inventories.

### Technical Scope & Honest Limitations

Browser-based detections are indicative academic integrity safeguards designed for modern desktop browsers (Chrome, Edge, Firefox). Mobile/tablet support may be partial (e.g., fullscreen API is unavailable on iPhone/iOS). They cannot detect external devices, OS-level capture tools, or closed browser side panels, and do not replace invigilated environments or kiosk browsers such as Safe Exam Browser (SEB). ExamGuardian never records the screen, microphone, or camera.

---

## Privacy & GDPR Compliance

ExamGuardian is engineered with **Privacy by Design**:

- **Independent "Save incident log" toggle:** When disabled, **zero** personal incident or state rows are written to Moodle's database.
- **Strict data minimisation:** Only stores attempt/user IDs, categorised event code, severity, status, optional time away (seconds), optional plain-text student note (max 300 chars), and timestamps. No screenshots, no keystrokes, no IP addresses, no device fingerprints.
- **Automatic Retention Cleanup (Scheduled Task):** Site administrators configure retention days under *Site administration → Plugins → Activity modules → Quiz → Access rules → ExamGuardian* (default: **180 days**, or `0` to disable age-based cleanup). The daily scheduled task (`\quizaccess_examguardian\task\cleanup_incidents_task`) deletes expired records from finished attempts in batches of 5,000 while strictly preserving in-progress attempts.
- **Automatic Cascade Cleanup:** Deleting a quiz or attempt immediately removes associated ExamGuardian records via event observers.
- **Full Moodle Privacy API:** Implements `\core_privacy\local\metadata\provider`, `\core_privacy\local\request\plugin\provider`, and `\core_privacy\local\request\core_userlist_provider` for complete personal data export, deletion, and teacher anonymisation (`cancelledby = 0`).

---

## Installation

1. Copy or clone this repository into your Moodle 5.3 LTS `public/` tree:
   ```bash
   git clone https://github.com/andresjgaitan/moodle-quizaccess_examguardian.git public/mod/quiz/accessrule/examguardian
   ```
2. Run the Moodle CLI upgrade (or visit *Site administration → Notifications*):
   ```bash
   php admin/cli/upgrade.php --non-interactive
   ```
3. Purge caches:
   ```bash
   php admin/cli/purge_caches.php
   ```
4. Configure site-wide defaults and GDPR retention days at:
   *Site administration → Plugins → Activity modules → Quiz → Access rules → ExamGuardian*.

---

## Development, Testing & AMD Compilation

### Building JavaScript (Grunt + ESLint)

All JavaScript modules live in `amd/src/` and are compiled to `amd/build/` using Moodle's Grunt toolchain (Node.js 22 LTS / `lts/jod`):

```bash
grunt amd --root=public/mod/quiz/accessrule/examguardian
```

### Running PHPUnit Tests

Ensure Moodle's PHPUnit environment is initialised, then execute the plugin's full test suite (incident manager, external web services, backup/restore, GDPR scheduled cleanup task, and Privacy API):

```bash
vendor/bin/phpunit --testsuite quizaccess_examguardian_testsuite
```

---

## Author & License

- **Author:** Andrés Gaitán `<andresjgaitan@gmail.com>`
- **License:** [GNU General Public License v3.0 or later](LICENSE)
