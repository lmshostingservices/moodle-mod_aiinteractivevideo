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

namespace mod_aiinteractivevideo;

use mod_aiinteractivevideo\external\start_attempt;
use mod_aiinteractivevideo\local\lmslabs;
use mod_aiinteractivevideo\local\lmslabs_exception;
use mod_aiinteractivevideo\local\manager;
use mod_aiinteractivevideo\local\responsible_ai;

/**
 * Responsible AI (EU AI Act): review before publishing, provenance marking, pause switch and decision log.
 *
 * @package    mod_aiinteractivevideo
 * @category   test
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_aiinteractivevideo\local\responsible_ai
 * @covers     \mod_aiinteractivevideo\local\manager
 * @covers     \mod_aiinteractivevideo\external\start_attempt
 */
final class responsible_ai_test extends \advanced_testcase {
    /** @var \stdClass */
    private $course;
    /** @var \stdClass */
    private $instance;
    /** @var \stdClass */
    private $teacher;
    /** @var \stdClass */
    private $student;

    /**
     * A course with a teacher, a student and an activity whose LMS Labs generation is queued.
     */
    private function setup_activity(): void {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $this->resetAfterTest();
        lmslabs::$testanswers = [];
        lmslabs::$testsent = [];
        set_config('lmslabs_siteid', 'site-123', 'mod_aiinteractivevideo');
        set_config('lmslabs_apikey', 'key-abc', 'mod_aiinteractivevideo');
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course();
        $this->teacher = $gen->create_and_enrol($this->course, 'editingteacher');
        $this->student = $gen->create_and_enrol($this->course, 'student');
        $this->setUser($this->teacher);
        $this->instance = $gen->create_module('aiinteractivevideo', [
            'course' => $this->course->id, 'numinteractions' => 2, 'withsections' => false,
        ]);
    }

    /**
     * A valid LMS Labs answer with two interactions.
     *
     * @return string
     */
    private function answer(): string {
        $sections = [
            ['title' => 'The heart as a pump', 'start' => '0:00', 'end' => '0:40', 'type' => 'fillblanks',
                'prompt' => 'Complete the sentence.', 'hint' => 'Think of the chambers.',
                'feedback_correct' => 'Right.', 'feedback_wrong' => 'Listen again.',
                'text' => 'The heart has four [[chambers]] and [[valves]] stop blood flowing backwards.',
                'distractors' => ['bones', 'nerves']],
            ['title' => 'Arteries and veins', 'start' => '0:40', 'end' => '1:20', 'type' => 'matching',
                'prompt' => 'Match each vessel.', 'hint' => 'Away or back?',
                'feedback_correct' => 'Right.', 'feedback_wrong' => 'Listen again.',
                'pairs' => [['left' => 'Arteries', 'right' => 'Carry blood away from the heart'],
                    ['left' => 'Veins', 'right' => 'Bring blood back to the heart'],
                    ['left' => 'Capillaries', 'right' => 'Connect arteries and veins']]],
        ];
        return json_encode(['ok' => true, 'status' => 'completed', 'credits' => 900, 'model' => 'lmslabs-video-2026-11',
            'output' => json_encode(['sections' => $sections])]);
    }

    /**
     * Runs the queued generation with a successful answer.
     *
     * @return \stdClass the activity record afterwards
     */
    private function generate(): \stdClass {
        global $DB;
        $key = manager::generation_key($this->instance->id);
        $this->assertNotEmpty($key);
        \curl::mock_response($this->answer());
        $this->assertEquals(2, manager::run_ai($this->instance));
        return $DB->get_record('aiinteractivevideo', ['id' => $this->instance->id], '*', MUST_EXIST);
    }

    /**
     * A new AI draft is marked as AI, held back for review and logged with the request, model and credits.
     */
    public function test_generation_is_marked_and_held_for_review(): void {
        global $DB;
        $this->setup_activity();
        $key = manager::generation_key($this->instance->id);
        $record = $this->generate();
        $this->assertTrue(responsible_ai::awaiting_review($record));
        $sections = $DB->get_records('aiinteractivevideo_section', ['aiinteractivevideoid' => $record->id]);
        $this->assertCount(2, $sections);
        foreach ($sections as $section) {
            $this->assertEquals(responsible_ai::ORIGIN_AI, (int)$section->aiorigin);
            $this->assertSame($key, $section->airequestid);
            $this->assertSame(
                ['generated' => 'ai', 'sourcetype' => responsible_ai::SOURCE_AI],
                responsible_ai::marker($section)
            );
        }
        $log = $DB->get_records('aiinteractivevideo_ailog', ['aiinteractivevideoid' => $record->id]);
        $this->assertCount(1, $log);
        $entry = reset($log);
        $this->assertSame('generated', $entry->action);
        $this->assertEquals($this->teacher->id, $entry->userid);
        $this->assertSame($key, $entry->requestid);
        $this->assertSame('lmslabs-video-2026-11', $entry->model);
        $this->assertEquals(lmslabs::COST, $entry->credits);
        $this->assertEquals(2, $entry->aicount);
    }

    /**
     * Learners cannot start an unpublished AI draft; teachers can preview it; publishing opens it and is logged.
     */
    public function test_learners_wait_until_a_teacher_publishes(): void {
        global $DB;
        $this->setup_activity();
        $record = $this->generate();

        $this->setUser($this->student);
        try {
            start_attempt::execute($this->instance->cmid, 'test');
            $this->fail('A learner started an unpublished AI draft');
        } catch (\moodle_exception $e) {
            $this->assertSame('ra_notpublished', $e->errorcode);
        }

        $this->setUser($this->teacher);
        $this->assertNotEmpty(start_attempt::execute($this->instance->cmid, 'learn')['attemptid']);

        // The teacher opens the draft, changes one interaction, then publishes.
        responsible_ai::start_review($record);
        $section = $DB->get_record('aiinteractivevideo_section', ['aiinteractivevideoid' => $record->id, 'sortorder' => 1]);
        $DB->set_field(
            'aiinteractivevideo_section',
            'aiorigin',
            responsible_ai::origin_after_edit($section),
            ['id' => $section->id]
        );
        $details = responsible_ai::publish($record, (int)$this->teacher->id);
        $this->assertEquals(2, $details['aicount']);
        $this->assertEquals(1, $details['editedcount']);

        $record = $DB->get_record('aiinteractivevideo', ['id' => $record->id]);
        $this->assertFalse(responsible_ai::awaiting_review($record));
        $this->assertEquals($this->teacher->id, $record->reviewedby);

        $this->setUser($this->student);
        $data = start_attempt::execute($this->instance->cmid, 'test');
        $markers = array_column($data['sections'], 'aigenerated');
        sort($markers);
        $this->assertSame(['ai', 'ai-edited'], $markers);

        $published = $DB->get_record('aiinteractivevideo_ailog', ['aiinteractivevideoid' => $record->id,
            'action' => 'published']);
        $this->assertEquals(1, $published->editedcount);

        $o = responsible_ai::oversight();
        $this->assertSame(1, $o['drafts']);
        $this->assertSame(1, $o['published']);
        $this->assertSame(50, $o['editedpercent']);
    }

    /**
     * With review switched off, a new draft goes straight to learners (and is still marked and logged).
     */
    public function test_review_can_be_switched_off(): void {
        $this->setup_activity();
        set_config('requirereview', 0, 'mod_aiinteractivevideo');
        $record = $this->generate();
        $this->assertFalse(responsible_ai::awaiting_review($record));
        $this->setUser($this->student);
        $this->assertNotEmpty(start_attempt::execute($this->instance->cmid, 'test')['attemptid']);
    }

    /**
     * The pause switch stops every request before anything is sent, keeps an unfinished request and is logged.
     */
    public function test_pause_switch_blocks_requests(): void {
        global $DB;
        $this->setup_activity();
        $key = manager::generation_key($this->instance->id);
        set_config('aipaused', 1, 'mod_aiinteractivevideo');
        try {
            manager::run_ai($this->instance);
            $this->fail('A paused site sent an AI request');
        } catch (lmslabs_exception $e) {
            $this->assertSame(lmslabs_exception::PAUSED, $e->reason);
        }
        $this->assertSame([], lmslabs::$testsent);
        // The unfinished request (LMS Labs may already have it) is kept for when AI is switched back on.
        $this->assertSame($key, manager::generation_key($this->instance->id));
        try {
            manager::request_generation(
                $this->instance,
                \context_module::instance($this->instance->cmid),
                (int)$this->teacher->id,
                true
            );
            $this->fail('A paused site queued an AI request');
        } catch (lmslabs_exception $e) {
            $this->assertSame(lmslabs_exception::PAUSED, $e->reason);
        }
        $this->assertTrue($DB->record_exists('aiinteractivevideo_ailog', ['aiinteractivevideoid' => $this->instance->id,
            'action' => 'blocked']));

        set_config('aipaused', 0, 'mod_aiinteractivevideo');
        $record = $this->generate();
        $this->assertTrue(responsible_ai::awaiting_review($record));
    }

    /**
     * Edits keep provenance honest: a person's own interaction stays human, an edited AI draft becomes mixed.
     */
    public function test_origin_after_edit(): void {
        $this->resetAfterTest();
        $this->assertSame(
            responsible_ai::ORIGIN_HUMAN,
            responsible_ai::origin_after_edit((object)['aiorigin' => responsible_ai::ORIGIN_HUMAN])
        );
        $this->assertSame(
            responsible_ai::ORIGIN_AI_EDITED,
            responsible_ai::origin_after_edit((object)['aiorigin' => responsible_ai::ORIGIN_AI])
        );
        $this->assertSame(
            responsible_ai::ORIGIN_AI_EDITED,
            responsible_ai::origin_after_edit((object)['aiorigin' => responsible_ai::ORIGIN_AI_EDITED])
        );
        $this->assertNull(responsible_ai::marker((object)['aiorigin' => responsible_ai::ORIGIN_HUMAN]));
        $this->assertSame(
            responsible_ai::SOURCE_MIXED,
            responsible_ai::marker((object)['aiorigin' => responsible_ai::ORIGIN_AI_EDITED])['sourcetype']
        );
    }

    /**
     * Old log entries are deleted, but never before six months, whatever the setting.
     */
    public function test_log_retention(): void {
        global $DB;
        $this->resetAfterTest();
        $instance = (object)['id' => 1, 'course' => 2];
        responsible_ai::log($instance, 3, 'generated');
        responsible_ai::log($instance, 3, 'published');
        $DB->set_field('aiinteractivevideo_ailog', 'timecreated', time() - 200 * DAYSECS, ['action' => 'generated']);
        set_config('logretention', 30, 'mod_aiinteractivevideo');
        $this->assertSame(responsible_ai::MIN_RETENTION_DAYS, responsible_ai::retention_days());
        $this->assertSame(1, responsible_ai::purge_old_logs());
        $this->assertSame(1, $DB->count_records('aiinteractivevideo_ailog'));
        $task = new \mod_aiinteractivevideo\task\purge_ailog();
        $this->assertNotEmpty($task->get_name());
    }
}
