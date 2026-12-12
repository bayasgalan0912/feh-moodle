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
 * Strings for component 'customcertelement_datedbgimage', language 'en'.
 *
 * @package    customcertelement_datedbgimage
 * @copyright  2026 feh.mn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Background image by issue date';
$string['period'] = 'Period {$a}';
$string['periodimage'] = 'Background image (period {$a})';
$string['periodstart'] = 'Valid from (period {$a})';
$string['periodstart_help'] = 'Certificates issued on or after this date use this background image, until the start date of a later period. Period 1 has no start date: it is used for certificates issued before every other period.';
$string['help'] = 'The background image is chosen by the date the certificate was first issued to the user, so a certificate always keeps the signatures that were valid on its issue date, however many times it is downloaded later.';
$string['nodefaultimage'] = 'Select a background image for period 1.';
$string['duplicatestart'] = 'Two periods cannot start on the same date.';
$string['privacy:metadata'] = 'The Background image by issue date plugin does not store any personal data.';
