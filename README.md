# AI interactive video (mod_aiinteractivevideo)

## Summary

Turn a YouTube or MP4 video and its transcript into an interactive, graded Moodle lesson with AI-drafted activities that teachers review before learners see them.

## Description

AI interactive video turns any YouTube video, or your own MP4 video, into an interactive lesson in a couple of minutes. The teacher pastes a YouTube link or uploads an MP4 file, adds the transcript (pasted or uploaded as a file), chooses how many interactions they want, and saves. The transcript is divided into sections where the topic changes, and every section ends with a fun, modern activity made from what was said in that section.

While learners watch, the video pauses at the end of each section and the activity appears beside it. A correct answer continues the video. A wrong answer explains what to listen for and replays the section from its start, so learners hear it again before trying again. Each interaction is worth one point in the gradebook.

## Features

**Learner experience**
- One soft grey card that fills the page: the video on the left and the activities on the right. On phones the video sits on top.
- A full screen button that scales the whole card, including the activities, to the screen (with a fallback for iPhone Safari).
- Built on the Moodle Design System (tokens, Noto Sans, Font Awesome, Button and Badge components) with the LMS Labs premium finish; Moodle blue is the default of seven accent colours. Light and dark (Moodle 5.3 dark mode) are supported.
- Animated transitions, animated transitions, confetti, particle bursts, a drawn green tick for correct answers and floating "+1" points.
- Sound effects generated in the browser (no audio files), which learners can mute and teachers can switch off.
- Custom video controls: play/pause, a timeline with a marker for every interaction (green when solved), section ticks, hover tips, playback speed and mute.
- "Your turn!" overlay when the video pauses, an "Up next" countdown before each interaction, and a live list of sections with their status.
- No skipping ahead to parts not yet watched (optional). Attempts resume where the learner left off.
- Feedback for every answer: each item is marked right or wrong, with an explanation.
- Results screen: animated score ring, headline, time, correct first time, replays and hints, a breakdown of every interaction, and a leaderboard (points, then fastest time; names shown as first name and last initial).

**Eight interaction types**

| Type | What learners do |
|---|---|
| Card select | Tap every card that fits (e.g. the three reasons given in the video). |
| Category sort | Drag or tap cards into two to four groups. |
| Fill the gaps | Drop words from a word bank into gaps in a quote. |
| Sequence | Drag steps into the right order (or use the arrows). |
| Match up | Connect terms to what they mean; animated coloured lines join the pairs. |
| Spot the mistake | Tap the wrong word in a quote; the correction appears above it. |
| Fact or fiction | Swipe a deck of statement cards right (fact) or left (fiction), or use the buttons. |
| Word builder | Tap letter tiles to build a key term from a clue. |

All types work with mouse, touch and keyboard, and respect "reduce motion".

**Two modes**

| | Learn | Test |
|---|---|---|
| Hint | Yes: shows a tip and removes wrong options or fills in part of the answer | No |
| Show answer | Yes | No |
| Wrong answer | Explains and replays the section | Explains and replays the section; after the try limit the learner moves on |
| Graded | Only when Test mode is off | Yes |

A point is earned when the interaction is answered correctly first time without a hint (or, if the teacher chooses, correctly on any try without a hint or showing the answer).

**Building the interactions from the transcript**
- *LMS Labs AI*: when the teacher saves, the timed transcript, the number of activities and the allowed types are sent to LMS Labs AI with instructions to follow the real topic changes and to base every activity only on what is said. Any activity that comes back invalid is rebuilt from the same stretch of transcript. Each creation uses 100 LMS Labs AI credits (shown on the form before saving); editing, playback and learner attempts are free. Every generation request carries an idempotency key, so a retry after a timeout never charges twice.
- Transcript: paste it, or upload your own transcript file (.vtt, .srt or .txt). Formats: the YouTube "Show transcript" copy (timestamps on their own line or at the start of a line), SRT, WebVTT, bracketed timestamps, or plain text (timing is then spread over the video).

**Responsible AI (EU AI Act)**
- *Review before learners see it*: a new AI draft stays hidden from learners until a teacher ticks "I have checked every interaction, including the correct answers, against the video" and selects **Publish to learners**. Teachers can still preview it. Who published it, when, how long the review took and how much was changed are logged.
- *Provenance*: every interaction is marked **AI draft**, **AI draft, edited** or **Written by a teacher** in the content creator, and in machine-readable form (`data-ai-generated` and an IPTC digital source type on the learner's interaction card, plus the `aiorigin` field in the database and backups).
- *Learner notice*: learners see a short notice that questions were drafted with AI and checked by their teacher, and that answers are marked by fixed rules, not AI (on by default).
- *Pause switch*: administrators can pause LMS Labs AI for the whole site. Nothing is sent and no credits are used; manual editing and published activities keep working.
- *Decision log*: each draft, publication and blocked request (who, when, request ID, model, credits, interactions drafted and edited, review time), kept for at least six months, with oversight figures on the settings page and a CSV download.
- *AI literacy*: a "Using AI responsibly" panel in the content creator explains what the AI did, what it can get wrong, the teacher's part and how to report a problem.
- See [docs/eu-ai-act.md](docs/eu-ai-act.md) for the classification, duties and instructions for use.

**Teacher tools**
- Content creator (Moodle Design System): a timeline of the sections, every interaction with its content, hint, feedback and provenance badge, Edit and Delete, Add interaction (once the activities have been created), Try again after a failed creation, Create again with AI, and the review and publish step. a timeline of the sections, every interaction with its content, hint and feedback, Edit and Delete, Add (once the activities have been created), Try again after a failed creation, and Create again with AI.
- Edit any interaction in a simple text format (for example `* ` marks correct cards, `[[word]]` marks a gap, `{{wrong|right}}` marks a mistake).
- Reports:
  - *Video engagement*: how many learners watched the whole video, the average share of the video watched, how many did every interaction and how many have not started. Watched time counts each second of the video once: replays don't add to it and skipping ahead doesn't count.
  - *Questions the class got wrong most*: the top three interactions by learners who got them wrong, with their names.
  - *Learners*: one row per learner who can take the activity (including those who have not started): status, video watched (% and time), interactions done, a coloured result for every interaction, which ones they got wrong, best score and active time. Download as CSV, Excel or ODS with one column per interaction.
  - *Overview*: learners, attempts, average score and time; for each interaction the share right first time, average tries, average time, replays, hints and answers shown, with flags for "Too hard", "Takes too long" and "Often rewatched".
  - *Attempts*: every attempt with points, video watched, interactions done, active time, replays and hints; drill down into one attempt; delete attempts (grades and completion are recalculated), recalculate grades, and download as CSV, Excel or ODS.
  - The Overview (per interaction, with who got each one wrong), Learners and Attempts tables all download as CSV, Excel or ODS.
  - Group filter and Learn/Test switch.

**Moodle integration**
- Gradebook (one point per interaction), grade to pass, grading method and attempt limit.
- Completion: view, receive a grade, passing grade and the custom rule "Finish the video".
- Backup and restore including user data, course reset, events, Privacy API.

## Requirements
- Moodle 4.4 or later.
- An LMS Labs account. The Site ID and API key are read from LMS Labs Central Config (`local_aiconfig`, *Site administration > Plugins > Local plugins > AI Grader Central Config*) when both are set there; otherwise enter both in *Site administration > Plugins > Activity modules > AI interactive video*. A central and a plugin value are never mixed. The site must be able to reach https://lms-labs.com.
- For YouTube videos, learners' browsers must be able to reach YouTube (www.youtube.com and www.youtube-nocookie.com). Uploaded MP4 videos are served by Moodle and need no outside access.

## Installation
1. Unzip into `mod/aiinteractivevideo`. On Moodle 5.1 and later this is `public/mod/aiinteractivevideo`.
2. Visit *Site administration > Notifications*.
3. Make sure LMS Labs Central Config has this site's Site ID and API key (or enter both in the plugin settings). Central Config is selected by default, including on upgrades. In *Site administration > Plugins > Activity modules > AI interactive video*, check access for free and review an explicit one-time **50-credit** unlock from your existing balance. The confirmation is required before any acquisition charge; install, settings views and settings saves never charge. Credentials do not grant the paid entitlement. Existing entitlements remain valid and usage credits are charged separately.
4. Add an **AI interactive video** activity to a course.

## Video sources
- **YouTube video link**: paste any YouTube link.
- **Upload a video file (MP4)**: upload an MP4 (H.264 video, AAC sound) to the activity. It is stored in Moodle, plays in the browser's own player with the same custom controls, travels with course backups, and is limited by the course and site upload size.

## Your own transcript
Paste the transcript into the activity settings, or upload a transcript file: WebVTT (.vtt), SRT (.srt) or plain text (.txt). UTF-8, UTF-16 and Windows-1252 files are read. An uploaded file replaces the pasted text when the activity is saved. Captions files give exact timings; plain text is spread evenly over the video.

## Getting the transcript from YouTube
Open the video on YouTube, select *...more* under the video, then *Show transcript*. Select all the transcript text and paste it into the activity settings. The timestamps are used to place the pauses.

## Responsible AI settings
*Site administration > Plugins > Activity modules > AI interactive video > Responsible AI (EU AI Act)*:

| Setting | Default | What it does |
|---|---|---|
| Pause LMS Labs AI | Off | Stops every new AI request on the site straight away. |
| Teachers must review before publishing | On | AI drafts stay hidden from learners until a teacher publishes them. |
| Tell learners about AI | On | Shows learners the AI notice. Machine-readable marking is always on. |
| Keep the AI decision log for (days) | 365 | Minimum 183 (six months). A daily task deletes older entries. |

## Capabilities
| Capability | Default roles |
|---|---|
| `mod/aiinteractivevideo:addinstance` | Editing teacher, Manager |
| `mod/aiinteractivevideo:view` | Guest, Student, Teacher, Editing teacher, Manager |
| `mod/aiinteractivevideo:attempt` | Student |
| `mod/aiinteractivevideo:manage` | Editing teacher, Manager |
| `mod/aiinteractivevideo:viewreports` | Teacher, Editing teacher, Manager |

## Privacy
- Attempts and per-interaction results are stored in Moodle and covered by the Privacy API (export and delete).
- YouTube videos play in the YouTube embedded player in privacy-enhanced mode (youtube-nocookie.com); the learner's browser connects to YouTube directly. Uploaded MP4 videos are served from Moodle only.
- To create the activities, the transcript and activity settings are sent to LMS Labs AI with the site's LMS Labs Site ID. No information about learners or teachers is sent. The API key stays on the server.
- The responsible AI decision log stores which teacher asked for or published an AI draft. It is covered by the Privacy API: export, and on deletion the person is removed from the entries while the entries themselves stay (they are the site's record of AI use).

## Security
- Answers never reach the browser. Each attempt has its own random tokens and every response is marked on the server.
- All actions use Moodle external services with context, capability and ownership checks.

## Development
- JavaScript source is in `amd/src` and the built files in `amd/build`. Rebuild with `npx grunt amd --root=mod/aiinteractivevideo` from a Moodle checkout.
- PHPUnit: `vendor/bin/phpunit --testsuite mod_aiinteractivevideo_testsuite`.

## Licence
© 2026 LMS Hosting Services. GNU GPL v3 or later.
