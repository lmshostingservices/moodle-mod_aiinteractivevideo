<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_aiinteractivevideo\local;

use stdClass;

/**
 * Responsible AI controls (EU AI Act): human review before publishing, provenance marking, decision log and the
 * site-wide pause switch.
 *
 * LMS Labs AI only drafts interactions (questions, answer keys, hints and feedback) from the teacher's transcript.
 * It never marks learners: answers are checked by fixed rules against the answer key the teacher published.
 *
 * @package    mod_aiinteractivevideo
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class responsible_ai {
    /** @var int Written by a person. */
    public const ORIGIN_HUMAN = 0;
    /** @var int Drafted by LMS Labs AI and not changed since. */
    public const ORIGIN_AI = 1;
    /** @var int Drafted by LMS Labs AI, then changed by a person. */
    public const ORIGIN_AI_EDITED = 2;

    /** @var int Published: learners can start. */
    public const REVIEW_PUBLISHED = 0;
    /** @var int AI draft waiting for a teacher to review and publish it. */
    public const REVIEW_AWAITING = 1;

    /** @var string IPTC digital source type for content made by a generative model. */
    public const SOURCE_AI = 'http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia';
    /** @var string IPTC digital source type for content that mixes AI and human work. */
    public const SOURCE_MIXED = 'http://cv.iptc.org/newscodes/digitalsourcetype/compositeWithTrainedAlgorithmicMedia';

    /** @var int Shortest log retention the settings allow (six months, Article 26(6)). */
    public const MIN_RETENTION_DAYS = 183;

    /**
     * Whether an administrator has paused LMS Labs AI generation on this site.
     *
     * @return bool
     */
    public static function paused(): bool {
        return (bool)get_config('mod_aiinteractivevideo', 'aipaused');
    }

    /**
     * Whether AI drafts must be reviewed and published by a teacher before learners can start.
     *
     * @return bool
     */
    public static function review_required(): bool {
        $value = get_config('mod_aiinteractivevideo', 'requirereview');
        return $value === false || (bool)$value;
    }

    /**
     * Whether learners are told that interactions were drafted with AI.
     *
     * @return bool
     */
    public static function learner_notice(): bool {
        $value = get_config('mod_aiinteractivevideo', 'learnernotice');
        return $value === false || (bool)$value;
    }

    /**
     * How many days log entries are kept.
     *
     * @return int
     */
    public static function retention_days(): int {
        $days = (int)get_config('mod_aiinteractivevideo', 'logretention');
        return $days > 0 ? max(self::MIN_RETENTION_DAYS, $days) : 365;
    }

    /**
     * Whether the activity has an AI draft that nobody has published yet.
     *
     * @param stdClass $instance
     * @return bool
     */
    public static function awaiting_review(stdClass $instance): bool {
        return (int)($instance->reviewstatus ?? 0) === self::REVIEW_AWAITING;
    }

    /**
     * Records a successful generation: marks the new sections as AI drafts and, when review is required, holds
     * them back from learners until a teacher publishes them.
     *
     * @param stdClass $instance
     * @param int $userid teacher who asked for the draft
     * @param string $requestid LMS Labs idempotency key
     * @param string $model model name reported by LMS Labs, if any
     * @param int $credits credits charged for this request (0 for a replay)
     */
    public static function after_generation(
        stdClass $instance,
        int $userid,
        string $requestid,
        string $model,
        int $credits
    ): void {
        global $DB;
        $count = $DB->count_records('aiinteractivevideo_section', ['aiinteractivevideoid' => $instance->id]);
        $status = self::review_required() ? self::REVIEW_AWAITING : self::REVIEW_PUBLISHED;
        $DB->update_record('aiinteractivevideo', (object)[
            'id' => $instance->id,
            'reviewstatus' => $status,
            'reviewedby' => 0,
            'timereviewed' => 0,
        ]);
        unset_config('reviewstart_' . $instance->id, 'mod_aiinteractivevideo');
        self::log($instance, $userid, 'generated', [
            'requestid' => $requestid,
            'model' => $model,
            'credits' => $credits,
            'aicount' => $count,
        ]);
    }

    /**
     * Remembers when a teacher first opened the AI draft, to log how long the review took.
     *
     * @param stdClass $instance
     */
    public static function start_review(stdClass $instance): void {
        if (self::awaiting_review($instance) && !get_config('mod_aiinteractivevideo', 'reviewstart_' . $instance->id)) {
            set_config('reviewstart_' . $instance->id, time(), 'mod_aiinteractivevideo');
        }
    }

    /**
     * Publishes the reviewed draft to learners and logs who did it, how long the review took and how much was changed.
     *
     * @param stdClass $instance
     * @param int $userid
     * @return array the log details
     */
    public static function publish(stdClass $instance, int $userid): array {
        global $DB;
        $stats = self::stats((int)$instance->id);
        $started = (int)get_config('mod_aiinteractivevideo', 'reviewstart_' . $instance->id);
        $now = time();
        $details = [
            'requestid' => (string)$DB->get_field_select(
                'aiinteractivevideo_section',
                'airequestid',
                'aiinteractivevideoid = :id AND airequestid <> :empty',
                ['id' => $instance->id, 'empty' => ''],
                IGNORE_MULTIPLE
            ),
            'aicount' => $stats['ai'] + $stats['edited'],
            'editedcount' => $stats['edited'],
            'reviewsecs' => $started ? max(0, $now - $started) : 0,
        ];
        $DB->update_record('aiinteractivevideo', (object)[
            'id' => $instance->id,
            'reviewstatus' => self::REVIEW_PUBLISHED,
            'reviewedby' => $userid,
            'timereviewed' => $now,
        ]);
        unset_config('reviewstart_' . $instance->id, 'mod_aiinteractivevideo');
        self::log($instance, $userid, 'published', $details);
        return $details;
    }

    /**
     * Marks an AI-drafted section as changed by a person.
     *
     * @param stdClass $section the stored section before the change
     * @return int the new origin
     */
    public static function origin_after_edit(stdClass $section): int {
        return (int)($section->aiorigin ?? 0) === self::ORIGIN_HUMAN ? self::ORIGIN_HUMAN : self::ORIGIN_AI_EDITED;
    }

    /**
     * Counts the interactions of an activity by origin.
     *
     * @param int $instanceid
     * @return array ['ai' => unchanged AI drafts, 'edited' => AI drafts a person changed, 'human' => written by a person,
     *               'total' => all]
     */
    public static function stats(int $instanceid): array {
        global $DB;
        $rows = $DB->get_records_sql_menu(
            'SELECT aiorigin, COUNT(1) FROM {aiinteractivevideo_section} WHERE aiinteractivevideoid = :id GROUP BY aiorigin',
            ['id' => $instanceid]
        );
        $ai = (int)($rows[self::ORIGIN_AI] ?? 0);
        $edited = (int)($rows[self::ORIGIN_AI_EDITED] ?? 0);
        $human = (int)($rows[self::ORIGIN_HUMAN] ?? 0);
        return ['ai' => $ai, 'edited' => $edited, 'human' => $human, 'total' => $ai + $edited + $human];
    }

    /**
     * Machine-readable provenance for one interaction (Article 50(2)), or null when a person wrote it.
     *
     * @param stdClass $section
     * @return array|null ['generated' => 'ai' or 'ai-edited', 'sourcetype' => IPTC URI]
     */
    public static function marker(stdClass $section): ?array {
        $origin = (int)($section->aiorigin ?? 0);
        if ($origin === self::ORIGIN_HUMAN) {
            return null;
        }
        return [
            'generated' => $origin === self::ORIGIN_AI ? 'ai' : 'ai-edited',
            'sourcetype' => $origin === self::ORIGIN_AI ? self::SOURCE_AI : self::SOURCE_MIXED,
        ];
    }

    /**
     * Adds one entry to the decision log.
     *
     * @param stdClass $instance
     * @param int $userid
     * @param string $action generated, published or blocked
     * @param array $details requestid, model, credits, aicount, editedcount, reviewsecs
     */
    public static function log(stdClass $instance, int $userid, string $action, array $details = []): void {
        global $DB;
        $DB->insert_record('aiinteractivevideo_ailog', (object)[
            'aiinteractivevideoid' => (int)$instance->id,
            'courseid' => (int)($instance->course ?? 0),
            'userid' => $userid,
            'action' => $action,
            'requestid' => \core_text::substr((string)($details['requestid'] ?? ''), 0, 64),
            'model' => \core_text::substr(clean_param((string)($details['model'] ?? ''), PARAM_TEXT), 0, 100),
            'credits' => (int)($details['credits'] ?? 0),
            'aicount' => (int)($details['aicount'] ?? 0),
            'editedcount' => (int)($details['editedcount'] ?? 0),
            'reviewsecs' => (int)($details['reviewsecs'] ?? 0),
            'timecreated' => time(),
        ]);
    }

    /**
     * Site-wide oversight figures from the decision log.
     *
     * @param int $since only entries from this time
     * @return array ['drafts' => generations, 'published' => publications, 'aicount' => AI interactions published,
     *               'edited' => of which changed by a person, 'editedpercent' => int, 'medianreview' => seconds,
     *               'blocked' => requests stopped by the pause switch]
     */
    public static function oversight(int $since = 0): array {
        global $DB;
        $params = ['since' => $since];
        $drafts = $DB->count_records_select('aiinteractivevideo_ailog', "action = 'generated' AND timecreated >= :since", $params);
        $blocked = $DB->count_records_select('aiinteractivevideo_ailog', "action = 'blocked' AND timecreated >= :since", $params);
        $published = $DB->get_records_select(
            'aiinteractivevideo_ailog',
            "action = 'published' AND timecreated >= :since",
            $params,
            'reviewsecs ASC',
            'id, aicount, editedcount, reviewsecs'
        );
        $aicount = 0;
        $edited = 0;
        $times = [];
        foreach ($published as $row) {
            $aicount += (int)$row->aicount;
            $edited += (int)$row->editedcount;
            $times[] = (int)$row->reviewsecs;
        }
        $median = 0;
        if ($times) {
            $mid = intdiv(count($times), 2);
            $median = count($times) % 2 ? $times[$mid] : intdiv($times[$mid - 1] + $times[$mid], 2);
        }
        return [
            'drafts' => $drafts,
            'published' => count($published),
            'aicount' => $aicount,
            'edited' => $edited,
            'editedpercent' => $aicount ? (int)round(100 * $edited / $aicount) : 0,
            'medianreview' => $median,
            'blocked' => $blocked,
        ];
    }

    /**
     * Deletes log entries older than the retention period.
     *
     * @return int number of entries deleted
     */
    public static function purge_old_logs(): int {
        global $DB;
        $before = time() - self::retention_days() * DAYSECS;
        $count = $DB->count_records_select('aiinteractivevideo_ailog', 'timecreated < :before', ['before' => $before]);
        if ($count) {
            $DB->delete_records_select('aiinteractivevideo_ailog', 'timecreated < :before', ['before' => $before]);
        }
        return $count;
    }
}
