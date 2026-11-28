# AI interactive video and the EU AI Act

Provider: LMS Hosting Services (LMS Labs), for mod_aiinteractivevideo 1.3.0. Checked against the law on 28 November 2026.

This is the provider's technical analysis of how the plugin is built and used. It is not legal advice. Organisations should confirm their own position with their advisers.

## 1. What the AI does

| Step | Who or what | AI? |
|---|---|---|
| Teacher adds a video and transcript, chooses the number and types of interactions | Teacher | No |
| The transcript, activity name and settings are sent to LMS Labs AI | Plugin → LMS Labs server | — |
| Sections, questions, correct answers, hints and feedback are drafted | LMS Labs AI (a general-purpose model run by LMS Labs) | **Yes** |
| A teacher reviews, edits and publishes the draft | Teacher | No |
| Learners answer; each answer is marked | Plugin, fixed rules against the published answer key | No |
| Reports (watch time, results, most-missed questions) | Plugin, counting | No |

What is sent to LMS Labs: the activity name, the timed transcript, the number and types of interactions, the YouTube video ID (if any), the plugin and Moodle versions, the site's LMS Labs Site ID and an idempotency key. Nothing about learners or teachers is sent. (Checked in `classes/local/ai_generator.php` and `classes/local/lmslabs.php`.)

## 2. Classification

| Use | Classification | Reason |
|---|---|---|
| Drafting interactive questions and answer keys from a transcript for a teacher | **Limited risk: Article 50 transparency** | A generative system producing synthetic text. It does not evaluate learners. |
| Marking learners' answers | Not AI | Fixed rules compare the answer with the key the teacher published. |
| Engagement reports | Not AI | Counts of playback and answers. No profiling, no emotion or biometric data. |
| Annex III point 3(b) (evaluating learning outcomes) | **Not in scope, on our reading** | The AI never sees a learner or an answer. Because its drafted answer keys are later used for recorded grades, version 1.3.0 requires a teacher to check and publish every draft before learners can start, so a person decides every key that counts. |
| Prohibited practices (Article 5) | None | No emotion recognition, no manipulation, no biometric categorisation. |

Note: the Commission's draft guidelines on high-risk classification say human review does not by itself take an evaluating system out of scope. Our position rests on the AI not evaluating learners at all. If your organisation uses the plugin in a way where AI output decides admission, progression or certification without a person deciding the answer key, treat it as possibly high-risk and talk to LMS Labs.

## 3. Dates

| Duty | Applies from |
|---|---|
| Prohibited practices, AI literacy (Article 4) | 2 February 2025 |
| General-purpose AI model duties | 2 August 2025 |
| Article 50 transparency | 2 August 2026 |
| Article 50(2) machine-readable marking for systems placed on the market before 2 August 2026 | 2 December 2026 (Digital Omnibus on AI) |
| New Article 5 prohibitions (intimate imagery, CSAM) | 2 December 2026 |
| Annex III high-risk duties (if ever relevant) | 2 December 2027 at the latest |

AI interactive video 1.0 was released in September 2026, after 2 August 2026, so Article 50(2) has applied to it since release. Versions 1.0 to 1.2.1 did not mark AI-drafted content in machine-readable form; 1.3.0 closes that gap. Sites should upgrade.

## 4. Who does what

**LMS Hosting Services (provider of the plugin and the LMS Labs AI service)**
- Mark AI-drafted output in machine-readable form (Article 50(2)): done in 1.3.0 (section 5).
- Give deployers clear instructions for use and AI-literacy material (Articles 4 and 13 in spirit): this document and the in-product panel.
- Keep technical documentation, monitor problems reported by sites, and fix them.
- Obtain the model supplier's Article 53(1)(b) information for the model behind LMS Labs AI and keep it on file.

**Your organisation (deployer: the RTO, school or business running Moodle)**
- Make sure staff who use the AI have enough AI literacy (Article 4). The "Using AI responsibly" panel helps; it does not replace your own training.
- Keep the review rule on so a person checks every draft before learners see it.
- Tell learners that content was drafted with AI (the learner notice does this; leave it on).
- Use the pause switch if the AI misbehaves, and report problems to LMS Labs.
- Keep the decision log for as long as your policies require (at least six months).
- If an AI-drafted text is published to inform the public on matters of public interest (unusual for course content), Article 50(4) requires you to disclose it unless a person reviewed it and holds editorial responsibility.

## 5. Feature matrix

| Duty | Article | Feature in 1.3.0 |
|---|---|---|
| Machine-readable marking of AI-generated text | 50(2) | Each interaction stores `aiorigin` (0 person, 1 AI draft, 2 AI draft edited by a person) and `airequestid`. The learner's interaction card and the start-screen notice carry `data-ai-generated="ai"` or `"ai-edited"` and `data-ai-digital-source-type` with the IPTC values `trainedAlgorithmicMedia` or `compositeWithTrainedAlgorithmicMedia`. Backups keep the fields. |
| People told about AI content | 50, 26(11) good practice | Learner notice on the start screen, on by default, naming the teacher's check and that marking is rule-based. |
| Human oversight | 14 (good practice here) | New drafts are hidden from learners until a teacher ticks the check and publishes. The server refuses learner attempts on an unpublished draft. |
| Automation-bias guard | 14(4)(b) | Explicit confirmation of the check; review time logged; site figure for the share of AI interactions teachers changed, with a warning when it is near zero. |
| Input control | 26(4) good practice | The teacher supplies and owns the transcript; the AI is told to use only the transcript. |
| Suspend use | 26(5) | Site-wide pause switch. Nothing is sent and no credits are used; manual editing and published activities keep working. |
| Logs | 12, 26(6) | Decision log: generated, published and blocked events with user, time, request ID, model, credits, interactions drafted and edited, review time. Minimum retention 183 days; CSV download for administrators. |
| AI literacy | 4 | "Using AI responsibly" panel in the content creator: what the AI did, what it can get wrong, the teacher's part, how to report problems. |
| Privacy | GDPR | No learner or teacher data sent to the AI. Decision log covered by the Moodle Privacy API (export; on erasure the person is removed and the entry kept). |

## 6. Instructions for use

**Intended purpose.** Drafting interactive activities (questions, answer keys, hints and feedback) from the transcript of a teaching video, for a teacher to check, change and publish.

**Not intended for.** Deciding admission, progression, certification or competency without a person checking the answer keys; assessing or profiling learners; emotion or attention detection; drafting content on topics the transcript does not cover.

**Known limits.** The AI can:
- mark a wrong option as correct, or a correct one as wrong;
- invent details that are not in the video;
- put a pause before the idea it asks about;
- use wording that is unclear or unfair, especially for people learning in a second language or with low literacy;
- only be as good as the transcript (automatic captions with errors give poor questions).

Sections that come back invalid are rebuilt by rule-based code from the same stretch of transcript; they are marked as part of the AI draft.

**Human oversight steps.**
1. After creation, open *Edit interactions*. The draft is hidden from learners.
2. Check every interaction against the video, especially the correct answers and the timing.
3. Edit or delete anything wrong. Changed interactions are marked *AI draft, edited*.
4. Tick the confirmation and select *Publish to learners*.
5. Use the Reports (*Questions the class got wrong most*) to find questions that may be unfair, and fix them.

**Suspending the AI.** *Site administration > Plugins > Activity modules > AI interactive video > Pause LMS Labs AI.*

**Logs.** Kept for the number of days set (minimum 183). Download from the same settings page.

**Telling learners.** Keep *Tell learners about AI* on.

**Reporting a problem.** Teachers tell the site administrator; administrators report to LMS Labs support with the request ID from the decision log.

## 7. Provider to-do (outstanding)

- Confirm with LMS Labs' model supplier that its Article 53(1)(b) information is on file, and record the model name the server returns (the plugin logs it when the server sends `model`).
- Have the LMS Labs server add its own marking to generated output (for example a provenance field in the API answer), so marking does not rely on the plugin alone.
- Review this analysis against the final Commission guidelines on high-risk classification when they are published.
- Consider signing the Code of Practice on transparency of AI-generated content.

## Sources

- Regulation (EU) 2024/1689 (AI Act), EUR-Lex: https://eur-lex.europa.eu/eli/reg/2024/1689/oj
- European Commission, Guidelines on transparency obligations under Article 50: https://digital-strategy.ec.europa.eu/policies/guidelines-transparency-ai-generated-content
- European Commission, Code of Practice on transparency of AI-generated content: https://digital-strategy.ec.europa.eu/en/policies/code-practice-ai-generated-content
- Lewis Silkin, "The Digital Omnibus on AI enters into force today" (27 July 2026): https://www.lewissilkin.com/insights/2026/07/27/the-digital-omnibus-on-ai-enters-into-force-today-102nedo
- Orrick, "EU AI Act — Transparency Obligations for AI-Generated Content (Article 50)" (August 2026): https://www.orrick.com/en/insights/2026/08/EU-AI-Act-Transparency-Obligations-for-AI-Generated-Content-Article-50
- Future of Privacy Forum, "The AI Act Implementation Timeline: What Changes Under the AI Omnibus?": https://fpf.org/blog/the-ai-act-implementation-timeline-what-changes-under-the-ai-omnibus
- IPTC Digital Source Type vocabulary: http://cv.iptc.org/newscodes/digitalsourcetype/
