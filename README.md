# ExamGuardian (`quizaccess_examguardian`) for Moodle 5.3 LTS

Free, open-source quiz access rule plugin for **Moodle 5.3 LTS** (`MOODLE_503_STABLE`) providing configurable anti-cheating deterrents, pre-attempt rules & checklist, real-time student feedback modals, server-side session & heartbeat integrity checks, a teacher incident dashboard with CSV export, and full GDPR / Moodle Privacy API compliance.

## Author & License
- **Author:** Andrés Gaitán `<andresjgaitan@gmail.com>`
- **License:** GNU GPL v3 or later

## Key Features (v1)
- **Seamless quiz integration:** Native collapsible section in standard Moodle Quiz settings (`mod_form`) with 3 quick modes (**Deterrent**, **Balanced**, **Strict**), automatic **Customised** badge when edited manually, smart overwrite confirmation, contextual `?` help on every option, and collapsed Bootstrap 5 fine-tuning accordions.
- **Privacy by design (GDPR):** Independent **"Save incident log"** toggle always visible. When disabled, zero personal incident data is written to the database (volatile in-browser count only). Complete Moodle Privacy API (`metadata\provider`, `request\plugin\provider`, `core_userlist_provider`), automatic cascade cleanup on attempt/quiz deletion, and teacher anonymisation (`cancelledby = 0`).
- **Pre-attempt commitment & checklist:** Dynamic rule summary, transparency notice, automatic technical checklist (JavaScript/connection, active window, fullscreen when required), reading acknowledgement checkbox, and disabled start button until all checks pass.
- **Active measures during attempts (Chrome desktop):**
  - Clean screen during normal quiz taking (no floating indicators).
  - Minor deterrents (right-click, text selection/drag outside answer inputs and Moodle drag-and-drop questions `ddwtos`/`ddimageortext`/`ddmarker`/`ordering`, external paste) show a brief semi-transparent dark overlay without adding violations.
  - Major detections (`Ctrl+C`/`Ctrl+X` outside answer fields, tab/focus loss beyond configurable grace seconds, fullscreen exit with guided multipage re-entry, print/PDF blocking, `PrintScreen` with immediate blur, DevTools shortcuts + styled console message, injected floating overlay heuristic, duplicate concurrent session) show a blurred modal with optional student justification (max 300 chars, Art. 9 GDPR reminder).
  - Configurable inactivity notice (default > 15 s, informative, never adds violations).
  - Educational initial grace (first major event warns without counting) and authoritative server-side submission via `quiz_attempt::process_submit()` + `process_grade_submission()` (preserves saved answers, never forces grade `0`).
  - Server heartbeat monitoring: alerts teacher without ever expelling students on network drops.
- **Teacher incident dashboard:** Accessible from the quiz secondary navigation tab (**ExamGuardian**) and quiz view page. Expandable summary table sorted by violations/name, traffic-light status badges, chronological detail, **Cancel / discount violation** (preserves audit trail as cancelled), **Export CSV** (with anti-CSV-injection protection), and **Delete all incident data** with explicit confirmation.
- **Backup & Restore:** Full `backup/moodle2/` support for quiz settings and attempt incident data.
- **Bilingual (`en` and `es`):** Complete English and Spanish language packs. Blank customisable texts resolve dynamically via `get_string()` in the user's active language.

## Technical Scope & Honest Limitations
Browser-based detections are indicative deterrents designed to discourage opportunistic behaviour in standard desktop Chrome. They cannot detect external devices (phones/tablets), OS-level screen capture tools, or closed browser side panels, and do not replace invigilated environments or kiosk browsers such as Safe Exam Browser (SEB).

## Installation
1. Place this directory at `public/mod/quiz/accessrule/examguardian` inside your Moodle 5.3 LTS installation.
2. Run Moodle upgrade: `php admin/cli/upgrade.php --non-interactive` (or visit *Site administration -> Notifications*).
3. Purge caches: `php admin/cli/purge_caches.php`.
4. Configure global defaults under *Site administration -> Plugins -> Activity modules -> Quiz -> Access rules -> ExamGuardian*.
