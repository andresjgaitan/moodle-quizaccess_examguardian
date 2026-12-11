# ExamGuardian (`quizaccess_examguardian`)

[![Moodle Plugin CI](https://github.com/andresjgaitan/moodle-quizaccess_examguardian/actions/workflows/ci.yml/badge.svg)](https://github.com/andresjgaitan/moodle-quizaccess_examguardian/actions/workflows/ci.yml)
[![Moodle 4.5 - 5.3 LTS](https://img.shields.io/badge/Moodle-4.5%20LTS%20%E2%80%93%205.3%20LTS-f98012?logo=moodle&logoColor=white)](https://moodle.org/)
[![PHP 8.1 - 8.3](https://img.shields.io/badge/PHP-8.1%20%E2%80%93%208.3-777bb4?logo=php&logoColor=white)](https://www.php.net/)
[![WCAG 2.1 AA](https://img.shields.io/badge/Accessibility-WCAG%202.1%20AA-157347)](https://www.w3.org/WAI/WCAG21/quickref/)
[![License: GPL v3+](https://img.shields.io/badge/License-GPLv3%2B-blue.svg)](LICENSE)

## Worried about students cheating in online exams — without turning Moodle into an intrusive surveillance system?

**ExamGuardian** is a free, open-source Moodle Quiz access rule plugin (**Moodle 4.5 LTS – 5.3 LTS**) that protects academic integrity transparently and respectfully by automatically detecting potentially dishonest actions during an attempt — without requiring students to install anything on their device.

## What is the risk of doing nothing?

In a standard Moodle Quiz, students can easily copy exam questions, take a screenshot to paste into an AI assistant for instant answers, switch tabs to look up information online (or right inside the course content!), or even use an AI browser agent to complete the test for them. By default, Moodle cannot detect these actions — and leaves no audit trail.

**ExamGuardian** changes the game by embedding smart sensors directly inside the student's standard web browser. It **detects suspicious behavior in real time** (tab switching, copy/paste, screenshot attempts, AI agents, and more), **deters misconduct through timely alerts**, and gives teachers **complete visibility over logged incidents** — all while guaranteeing fair grading where saved answers are never lost.

---

## Why Institutions & Teachers Choose ExamGuardian

* **Zero installations for students:** Runs 100% natively in any modern web browser. Works seamlessly with every Moodle Quiz and all question types — no external apps, no student downloads, and no complex setup.
* **Privacy & GDPR by Design (*GDPR First*):** Never captures webcams, microphones, screens, or device fingerprints. Everything happens inside your own Moodle instance, ensuring full transparency for students and strict compliance with European data protection regulations.
* **Ready in one click:** Pick from three ready-to-use presets (**Deterrent**, **Balanced**, or **Strict**) directly inside standard quiz settings, or fine-tune every single safeguard to match your needs.
* **Pedagogy & fairness first:** Clear upfront rules before starting, an optional first-incident courtesy warning without penalty, a space for students to explain unexpected interruptions, and guaranteed grading of all saved responses.
* **Accessible for everyone (WCAG 2.1 AA):** Full keyboard navigation, screen-reader compatibility, mobile-responsive design, and support for Boost Light and Dark themes.

---

## How It Works: The 3 Pillars of ExamGuardian

ExamGuardian integrates naturally into your existing Moodle workflow through three core components:

### 1. Transparent Pre-Attempt Screen & Active Exam Sensors

Before starting, students clearly see which safeguards are active, what the incident threshold is, and how their data is handled, while running a quick automated browser readiness check.

During the attempt, the interface stays clean and distraction-free while our **advanced detectors** discreetly monitor high-risk actions:

* **Focus loss & tab switching:** Detects when a student leaves the exam window or switches apps (including locking the screen or switching apps on mobile devices), displaying a centered *"Come back to the exam!"* alert after a configurable courtesy grace period.
* **Content & anti-extraction protection:** Blocks right-click menus (even over active modals), question text selection and dragging (while preserving text input fields and native Moodle drag-and-drop questions), external text pasting, printing (`Ctrl+P`), saving the page (`Ctrl+S`), and the `PrintScreen` key with instant screen blur.
* **Secure environment & anti-automation:** Blocks browser Developer Tools (`DevTools`), hides floating overlays from third-party extensions, detects automated browsers or AI agents, and flags simultaneous multi-tab or multi-device sessions.
* **Smart fullscreen mode:** Enforces fullscreen mode on single-page quizzes (where all questions appear on one page) and exits fullscreen automatically upon submission.
* **Progressive inactivity check:** The first two inactivity prompts are friendly and non-penalising; from the third reminder onward in the same attempt, inactivity is logged as an incident.
* **Optional short alert sound & review protection:** Includes an original GPL v3+ alert sound (`< 2 s`, WCAG 1.4.2 compliant, toggleable site-wide) and lightweight copy/print deterrence on the student review page.

### 2. Seamless Setup Inside Quiz Settings

Forget external dashboards or complex integrations. ExamGuardian adds its own collapsible section directly inside Moodle's standard quiz settings form (compatible with both Bootstrap 4 on Moodle 4.5 LTS and Bootstrap 5 on Moodle 5.3 LTS):

* **One-click presets:** Choose instantly between **Deterrent**, **Balanced**, or **Strict** so you never have to configure dozens of options from scratch:
  * **Deterrent:** Ideal for formative or low-stakes assessments. Protects exam content (copy, paste, right-click, printing) and warns on tab switches without enforcing limits or automatic penalties.
  * **Balanced (Recommended):** The sweet spot for most exams. Adds fullscreen enforcement, AI agent detection, a first-incident grace warning, inactivity checks, and teacher alerts when 5 active incidents are reached — without closing the student's attempt.
  * **Strict:** Built for high-stakes or critical exams. Tightens grace periods, blocks floating extensions and simultaneous sessions, and automatically submits the attempt (always grading saved answers) when 3 active incidents are reached.
* **Contextual help (`?`):** Every setting includes clear built-in help tooltips so you always know exactly what each control does.
* **Full data control:** Decide per quiz whether to store incident logs in the database and set the exact automatic retention period — from standard course durations up to **4 years (1,460 days)** required for regulated or subsidised training audits (such as FUNDAE in Spain), or `0` to disable automatic age-based deletion.

### 3. Teacher Incident Dashboard

Open a clean, visual dashboard directly from the quiz, fully compatible with Moodle **Separate Groups**:

* **At-a-glance risk triage:** Quickly spot attempts that need review with colour-coded risk indicators and expand a chronological timeline of every event, including student explanation notes.
* **Fair review with full audit trail:** Cancel or discount justified incidents in one click while keeping a complete audit log and native Moodle standard log events.
* **Smart alerts & exports:** Receive targeted notifications only when a student in your group reaches the configured limit, export formula-safe CSV reports, or purge quiz logs whenever needed.

---

## Screenshots

### 1. Native Quiz Settings & One-Click Presets

<p>
  <img src="https://raw.githubusercontent.com/andresjgaitan/moodle-quizaccess_examguardian/main/docs/screenshots/01-quiz-settings.jpg" alt="ExamGuardian native settings section inside Moodle Quiz settings showing the three one-click supervision modes, independent incident logging and retention controls, and fine-tuning panels" width="680">
</p>
<p><em>Seamless integration inside standard Moodle Quiz settings with Deterrent, Balanced, and Strict presets, per-quiz retention days, and collapsible fine-tuning groups.</em></p>

### 2. Transparent Student Pre-Attempt Screen & Browser Check

<p>
  <img src="https://raw.githubusercontent.com/andresjgaitan/moodle-quizaccess_examguardian/main/docs/screenshots/02-preflight-modal.png" alt="ExamGuardian pre-attempt modal showing clear active supervision rules, GDPR privacy notice, automated browser readiness checklist, and reading acknowledgement checkbox" width="680">
</p>
<p><em>Clear upfront rules, dynamic GDPR retention notice, automated technical check (JavaScript, active window, standard browser), and mandatory acknowledgement before starting.</em></p>

### 3. Real-Time Incident Alert with Blurred Background & Student Note

<p>
  <img src="https://raw.githubusercontent.com/andresjgaitan/moodle-quizaccess_examguardian/main/docs/screenshots/03-incident-detected-blur.jpg" alt="ExamGuardian real-time incident modal blurring the exam questions in the background and offering an optional 300-character student explanation note" width="680">
</p>
<p><em>Accessible blurred overlay modal displaying the detected action, clear incident counter, and an optional brief note field so students can explain accidental interruptions.</em></p>

### 4. Group-Aware Teacher Incident Dashboard & Audit Trail

<p>
  <img src="https://raw.githubusercontent.com/andresjgaitan/moodle-quizaccess_examguardian/main/docs/screenshots/04-teacher-dashboard.png" alt="ExamGuardian teacher incident dashboard showing colour-coded risk badges, expandable chronological attempt logs, cancel/discount incident buttons, and CSV export" width="680">
</p>
<p><em>Expandable per-attempt overview with colour-coded triage indicators, student notes, one-click incident cancellation preserving the audit trail, CSV export, and Separate Groups isolation.</em></p>

---

## Quick Configuration Modes

Pick one of the three built-in presets in a single click or expand the grouped panels in quiz settings to fine-tune any safeguard individually. Switching presets never overwrites the quiz's configured `retentiondays`:

| Feature | Deterrent Mode | Balanced Mode *(Recommended)* | Strict Mode |
| :--- | :---: | :---: | :---: |
| **Save incident log** *(independent toggle)* | Off *(optional)* | On | On |
| **Retention days** *(independent per-quiz setting)* | Preserved | Preserved | Preserved |
| **Content protection** *(copy/cut, paste, right-click, selection, print, PrintScreen, DevTools)* | On | On | On |
| **Automated browser & AI agent detection** | Off | On | On |
| **Hide floating extension overlays** | Off | Off | On |
| **Tab / window switch detection** | On *(10 s grace)* | On *(5 s grace)* | On *(3 s grace)* |
| **Require fullscreen** *(single-page quizzes only)* | Off | On | On |
| **Inactivity reminder** *(1st & 2nd friendly; 3rd+ incident)* | Off | On *(15 s)* | On *(15 s)* |
| **Simultaneous multi-tab or device detection** | Off | Off | On |
| **First incident without penalty (grace warning)** | Off | On | On |
| **Maximum active incidents allowed** | No automatic limit (`0`) | `5` | `3` |
| **Notify teacher at limit** *(requires logging enabled)* | Off | On | On |
| **Automatically finish attempt at limit** | Off | Off | On |

---

## Included Languages

ExamGuardian ships with complete, 100%-synchronised language packs:

* **English (`en`)** — base language pack
* **Spanish (`es`)** — complete native translation

All student-facing prompts automatically adapt to each user's active Moodle language using clear, neutral wording free of unnecessary technical jargon.

---

## Accessibility (WCAG 2.1 AA)

Built to comply with **WCAG 2.1 Level AA** across light and dark themes (Boost Light/Dark) as well as mobile devices:

* **Full keyboard & screen-reader support:** Accessible modal dialogs (`alertdialog`), smart focus management, compatibility up to 400% zoom, and respect for reduced-motion preferences.
* **Editing & assistive technology compatibility:** Preserves rich-text formatting shortcuts (`Ctrl+U` in TinyMCE / Atto), keeps native interactive question types unrestricted, and ignores assistive regions such as screen-reader announcements or live captions.
* **Recommended accommodations:** For students using screen readers (NVDA, JAWS, VoiceOver), screen magnifiers, or selection-based text-to-speech tools, teachers can easily increase the inactivity timeout or disable fullscreen and text-selection locks in a dedicated quiz configuration.

---

## Privacy, GDPR & Data Retention

ExamGuardian follows **Privacy by Design** and implements the complete **Moodle Privacy API** (`metadata\provider`, `request\plugin\provider`, and `core_userlist_provider`):

* **Zero-storage option:** When incident logging is disabled, the plugin writes zero records to the database and sends zero notifications.
* **Strict data minimisation:** Stores only technical attempt identifiers, event types, optional time away (seconds), an optional student note (max. 300 characters), and timestamps. Never collects screenshots, keystrokes, IP addresses, or hardware identifiers.
* **Automated cleanup & Moodle Privacy API:** A daily scheduled task (`cleanup_incidents_task`) removes expired finished-attempt records based on per-quiz retention settings (`0` to `3,650` days), alongside automatic cascade deletion when attempts or quizzes are removed and full support for personal data export and anonymisation.

---

## No webcams, no screen recording, no external servers — and zero software installation required for students.

Online assessment should never force educators to choose between tolerating academic dishonesty and subjecting students to invasive surveillance. Traditional proctoring solutions rely on locked-down browsers, continuous webcam access, or paid third-party cloud services that drive up institutional costs, student anxiety, and technical support tickets.

---

## Technical Scope & Transparent Limitations

Browser-based safeguards are deterrent and indicative measures designed primarily for modern desktop browsers (Chrome, Edge, Firefox).

Fullscreen mode is only available on quizzes configured to display all questions on a single page (`questionsperpage = 0`). When a quiz displays one question per page, each page reload forces the browser to exit fullscreen mode between questions.

By design and out of respect for user privacy, ExamGuardian **cannot detect external devices** (such as a second phone or tablet), operating-system screenshot tools, or closed browser side panels. Consequently, it does not replace invigilated exam rooms or dedicated kiosk browsers like Safe Exam Browser (SEB). ExamGuardian never records the screen, microphone, or camera.

### Compatibility & Behavior: Desktop vs. Mobile / Tablet (Android & iOS)

ExamGuardian works responsively on mobile and tablet browsers — including **tab/app switching detection** (measuring real elapsed time on return even when mobile operating systems freeze background timers), **inactivity checks**, and **clipboard protection**. Due to platform-level restrictions on mobile operating systems, certain desktop detectors are unavailable on Mobile / Tablet devices (such as fullscreen enforcement on iPhone Safari, where it is gracefully skipped without locking students out, or hardware-button screenshot detection on Android and iOS).

---

## Installation

### Requirements

* **Moodle:** 4.5 LTS through 5.3 LTS.
* **PHP & Database:** Standard requirements matching your installed Moodle version (PHP 8.1 – 8.3; PostgreSQL or MySQL/MariaDB). Zero external dependencies.

### Option 1: Install via Moodle Web Interface (ZIP — Recommended)

1. Download the latest **ExamGuardian** release ZIP package (`examguardian.zip`).
2. Log in to your Moodle site as an administrator and navigate to **Site administration → Plugins → Install plugins**.
3. Upload the ZIP file, verify that the plugin type is set to **Quiz access rule (`quizaccess`)**, and complete the database upgrade steps.
4. Review site-wide defaults (including alert sound and default retention days) under **Site administration → Plugins → Activity modules → Quiz → Access rules → ExamGuardian**.

### Option 2: Manual or Git Installation

1. Clone or extract the repository into your Moodle installation:
   - **Moodle 5.1 – 5.3 LTS (`public/` layout):**
     ```bash
     git clone https://github.com/andresjgaitan/moodle-quizaccess_examguardian.git public/mod/quiz/accessrule/examguardian
     ```
   - **Moodle 4.5 LTS – 5.0 (classic root layout):**
     ```bash
     git clone https://github.com/andresjgaitan/moodle-quizaccess_examguardian.git mod/quiz/accessrule/examguardian
     ```
2. Run the Moodle upgrade and purge caches:
   ```bash
   php admin/cli/upgrade.php --non-interactive
   php admin/cli/purge_caches.php
   ```
3. Configure site-wide defaults under **Site administration → Plugins → Activity modules → Quiz → Access rules → ExamGuardian**.

---

## Support, Bug Reports & Customizations

* **Bug reports & feature requests:** Please open an issue on the [ExamGuardian GitHub Issue Tracker](https://github.com/andresjgaitan/moodle-quizaccess_examguardian/issues).
* **Customizations & institutional inquiries:** Need tailored adaptations or custom Moodle development? Contact the author at `andresjgaitan@gmail.com`.

## Author & License

* **Author:** Andrés Gaitán `<andresjgaitan@gmail.com>`
* **License:** [GNU General Public License v3.0 or later](LICENSE)
