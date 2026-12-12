<?php
// This file is part of the customcert module for Moodle - http://moodle.org/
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
 * The customcert element "background image by issue date".
 *
 * Works like the background image element, but holds several images, each valid from a start date.
 * The image is chosen by the date the certificate was first issued to the user, so a
 * certificate keeps the signatures that were valid on its issue date, however often it is
 * generated again later.
 *
 * @package    customcertelement_datedbgimage
 * @copyright  2026 feh.mn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace customcertelement_datedbgimage;

defined('MOODLE_INTERNAL') || die();

/**
 * The customcert element "background image by issue date".
 *
 * @package    customcertelement_datedbgimage
 * @copyright  2026 feh.mn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class element extends \customcertelement_bgimage\element {

    /** @var int The number of periods offered in the form. */
    const NUM_PERIODS = 6;

    /**
     * This function renders the form elements when adding a customcert element.
     *
     * @param \MoodleQuickForm $mform the edit_form instance
     */
    public function render_form_elements($mform) {
        $mform->addElement('static', 'datedbgimagehelp', '', get_string('help', 'customcertelement_datedbgimage'));

        $images = self::get_images();
        for ($i = 1; $i <= self::NUM_PERIODS; $i++) {
            $mform->addElement('header', 'periodheader' . $i, get_string('period', 'customcertelement_datedbgimage', $i));
            $mform->setExpanded('periodheader' . $i, $i <= 3);
            $mform->addElement('select', 'fileid' . $i, get_string('periodimage', 'customcertelement_datedbgimage', $i),
                $images);
            if ($i > 1) {
                $mform->addElement('date_selector', 'periodstart' . $i,
                    get_string('periodstart', 'customcertelement_datedbgimage', $i), ['optional' => true]);
                $mform->addHelpButton('periodstart' . $i, 'periodstart', 'customcertelement_datedbgimage');
            }
        }

        $mform->addElement('header', 'uploadheader', get_string('uploadimage', 'customcert'));
        $mform->addElement('filemanager', 'customcertimage', get_string('uploadimage', 'customcert'), '',
            $this->filemanageroptions);
    }

    /**
     * Performs validation on the element values.
     *
     * @param array $data the submitted data
     * @param array $files the submitted files
     * @return array the validation errors
     */
    public function validate_form_elements($data, $files) {
        $errors = [];

        if (empty($data['fileid1'])) {
            $errors['fileid1'] = get_string('nodefaultimage', 'customcertelement_datedbgimage');
        }

        $starts = [];
        for ($i = 2; $i <= self::NUM_PERIODS; $i++) {
            if (empty($data['fileid' . $i]) || empty($data['periodstart' . $i])) {
                continue;
            }
            $start = (int) $data['periodstart' . $i];
            if (isset($starts[$start])) {
                $errors['periodstart' . $i] = get_string('duplicatestart', 'customcertelement_datedbgimage');
            }
            $starts[$start] = true;
        }

        return $errors;
    }

    /**
     * This will handle how form data will be saved into the data column in the
     * customcert_elements table.
     *
     * Periods without an image, and periods after the first without a start date, are not saved.
     *
     * @param \stdClass $data the form data
     * @return string the json encoded array
     */
    public function save_unique_data($data) {
        $fs = get_file_storage();
        $periods = [];

        for ($i = 1; $i <= self::NUM_PERIODS; $i++) {
            $fileid = $data->{'fileid' . $i} ?? 0;
            $start = ($i == 1) ? 0 : (int) ($data->{'periodstart' . $i} ?? 0);
            if (empty($fileid) || ($i > 1 && empty($start))) {
                continue;
            }
            if (!$file = $fs->get_file_by_id($fileid)) {
                continue;
            }
            $periods[] = [
                'start' => $start,
                'contextid' => $file->get_contextid(),
                'filearea' => $file->get_filearea(),
                'itemid' => $file->get_itemid(),
                'filepath' => $file->get_filepath(),
                'filename' => $file->get_filename(),
            ];
        }

        usort($periods, function($a, $b) {
            return $a['start'] <=> $b['start'];
        });

        return json_encode(['periods' => $periods]);
    }

    /**
     * Sets the data on the form when editing an element.
     *
     * @param \MoodleQuickForm $mform the edit_form instance
     */
    public function definition_after_data($mform) {
        $fs = get_file_storage();
        $i = 1;
        foreach ($this->get_periods() as $period) {
            if ($i > self::NUM_PERIODS) {
                break;
            }
            // The first saved period is the default one, whatever its start date.
            if ($i > 1 && $mform->elementExists('periodstart' . $i)) {
                $mform->getElement('periodstart' . $i)->setValue($period->start);
            }
            if ($file = self::get_period_file($period)) {
                $mform->getElement('fileid' . $i)->setValue($file->get_id());
            }
            $i++;
        }

        // Prepares the upload area and sets the common properties.
        parent::definition_after_data($mform);
    }

    /**
     * Handles rendering the element on the pdf.
     *
     * @param \pdf $pdf the pdf object
     * @param bool $preview true if it is a preview, false otherwise
     * @param \stdClass $user the user we are rendering this for
     */
    public function render($pdf, $preview, $user) {
        $period = self::select_period($this->get_periods(), $this->get_issue_date($preview, $user));
        if (!$period || !$file = self::get_period_file($period)) {
            return;
        }

        $location = make_request_directory() . '/target';
        $file->copy_content_to($location);

        // Set the image to the size of the PDF page.
        if ($file->get_mimetype() == 'image/svg+xml') {
            $pdf->ImageSVG($location, 0, 0, $pdf->getPageWidth(), $pdf->getPageHeight());
        } else {
            $pdf->Image($location, 0, 0, $pdf->getPageWidth(), $pdf->getPageHeight());
        }
    }

    /**
     * Render the element in html, for the drag and drop interface. Shows the image valid today.
     *
     * @return string the html
     */
    public function render_html() {
        global $DB;

        $period = self::select_period($this->get_periods(), time());
        if (!$period || !$file = self::get_period_file($period)) {
            return '';
        }

        $url = \moodle_url::make_pluginfile_url($file->get_contextid(), 'mod_customcert', 'image', $file->get_itemid(),
            $file->get_filepath(), $file->get_filename());
        $page = $DB->get_record('customcert_pages', ['id' => $this->get_pageid()], '*', MUST_EXIST);
        $style = 'width: ' . $page->width . 'mm; height: ' . $page->height . 'mm';
        return \html_writer::tag('img', '', ['src' => $url, 'style' => $style]);
    }

    /**
     * Updates the context of every image after a restore.
     *
     * @param \restore_customcert_activity_task $restore
     */
    public function after_restore($restore) {
        global $DB;

        $contextid = \context_course::instance($restore->get_courseid())->id;
        $periods = $this->get_periods();
        foreach ($periods as $period) {
            $period->contextid = $contextid;
        }
        $DB->set_field('customcert_elements', 'data', json_encode(['periods' => $periods]), ['id' => $this->get_id()]);
    }

    /**
     * Returns the file of the image valid today, for code that expects one image.
     *
     * @return \stored_file|bool stored_file instance if exists, false if not
     */
    public function get_file() {
        $period = self::select_period($this->get_periods(), time());
        return $period ? self::get_period_file($period) : false;
    }

    /**
     * Returns the saved periods, sorted by start date.
     *
     * @return \stdClass[]
     */
    public function get_periods() : array {
        if (empty($this->get_data())) {
            return [];
        }
        $info = json_decode($this->get_data());
        return (!empty($info->periods) && is_array($info->periods)) ? $info->periods : [];
    }

    /**
     * Chooses the period valid on a date: the one with the latest start on or before it.
     * A date before every start falls back to the first period.
     *
     * @param \stdClass[] $periods the periods, sorted by start date
     * @param int $date the timestamp
     * @return \stdClass|null the period, null if there are none
     */
    public static function select_period(array $periods, int $date) {
        if (empty($periods)) {
            return null;
        }
        $selected = reset($periods);
        foreach ($periods as $period) {
            if ((int) $period->start <= $date) {
                $selected = $period;
            }
        }
        return $selected;
    }

    /**
     * Returns the stored file of a period.
     *
     * @param \stdClass $period
     * @return \stored_file|bool stored_file instance if exists, false if not
     */
    public static function get_period_file($period) {
        $fs = get_file_storage();
        return $fs->get_file($period->contextid, 'mod_customcert', $period->filearea, $period->itemid,
            $period->filepath, $period->filename);
    }

    /**
     * Returns the date the certificate was first issued to the user.
     *
     * The issue record is created once and never changes, so the same certificate always gets the same image.
     *
     * @param bool $preview true if it is a preview
     * @param \stdClass $user the user we are rendering this for
     * @return int the timestamp, now when previewing or when there is no issue
     */
    protected function get_issue_date(bool $preview, $user) : int {
        global $DB;

        if ($preview) {
            return time();
        }

        $page = $DB->get_record('customcert_pages', ['id' => $this->get_pageid()], '*', MUST_EXIST);
        if (!$customcert = $DB->get_record('customcert', ['templateid' => $page->templateid])) {
            return time();
        }
        $issues = $DB->get_records('customcert_issues', ['userid' => $user->id, 'customcertid' => $customcert->id],
            'timecreated ASC', 'id, timecreated', 0, 1);
        $issue = reset($issues);
        return $issue ? (int) $issue->timecreated : time();
    }
}
