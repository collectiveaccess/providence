<?php
/** ---------------------------------------------------------------------
 * tests/testsWithData/models/DataExporterTemplateTest.php
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2026 Whirl-i-Gig
 *
 * For more information visit http://www.CollectiveAccess.org
 *
 * This program is free software; you may redistribute it and/or modify it under
 * the terms of the provided license as published by Whirl-i-Gig
 *
 * CollectiveAccess is distributed in the hope that it will be useful, but
 * WITHOUT ANY WARRANTIES whatsoever, including any implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 * This source code is free and modifiable under the terms of
 * GNU General Public License. (http://www.gnu.org/copyleft/gpl.html). See
 * the "license.txt" file for details, or visit the CollectiveAccess web site at
 * http://www.CollectiveAccess.org
 *
 * @package CollectiveAccess
 * @subpackage tests
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License version 3
 *
 * ----------------------------------------------------------------------
 */
require_once(__CA_BASE_DIR__.'/tests/testsWithData/BaseTestWithData.php');
require_once(__CA_MODELS_DIR__.'/ca_data_exporters.php');

/**
 * Exports of mapping items that have both a source and a display template
 * Note: Requires testing profile!
 */
class DataExporterTemplateTest extends BaseTestWithData {
	# -------------------------------------------------------
	/** Template returning all internal notes of the record as a single delimited value */
	const NOTES_TEMPLATE = '<unit relativeTo="ca_objects.internal_notes" delimiter=";">Note ^ca_objects.internal_notes</unit>';

	/** Template returning nothing for the test record, which has no description */
	const EMPTY_TEMPLATE = '<ifdef code="ca_objects.description">^ca_objects.description</ifdef>';

	/** @var int */
	private $object_id = null;
	# -------------------------------------------------------
	protected function setUp() : void {
		// don't forget to call parent so that the request is set up
		parent::setUp();

		$this->object_id = $this->addTestRecord('ca_objects', [
			'intrinsic_fields' => [
				'type_id' => 'image',
				'idno' => 'exporter_test'
			],
			'attributes' => [
				'internal_notes' => [
					['locale' => 'en_US', 'internal_notes' => 'one'],
					['locale' => 'en_US', 'internal_notes' => 'two']
				]
			]
		]);
		$this->assertGreaterThan(0, $this->object_id);
	}
	# -------------------------------------------------------
	/**
	 * Export test record using a mapping with a single item below the root element
	 *
	 * @param array $settings Settings for the item
	 *
	 * @return array Values of the exported elements
	 */
	private function exportValues(array $settings) : array {
		$t_exporter = new ca_data_exporters();
		$t_exporter->set('exporter_code', $code = 'exporter_template_'.uniqid());
		$t_exporter->set('table_num', Datamodel::getTableNum('ca_objects'));
		$t_exporter->setSetting('exporter_format', 'XML');
		$t_exporter->insert();
		$this->assertEquals([], $t_exporter->getErrors());
		$this->setRecordMapEntry('ca_data_exporters', $t_exporter->getPrimaryKey());

		$t_root = $t_exporter->addItem(null, 'record', '');
		$t_exporter->addItem($t_root->getPrimaryKey(), 'note', 'ca_objects.internal_notes', $settings);
		$this->assertEquals([], $t_exporter->getErrors());

		$xml = simplexml_load_string(ca_data_exporters::exportRecord($code, $this->object_id));
		$this->assertEquals('record', $xml->getName());

		return array_map('strval', $xml->xpath('note'));
	}
	# -------------------------------------------------------
	public function testRepeatWithDelimiterSplitsTemplateValue() {
		$this->assertEquals(['Note one', 'Note two'], $this->exportValues([
			'template' => self::NOTES_TEMPLATE,
			'repeat_element_for_multiple_values' => 1,
			'delimiter' => ';'
		]));
	}
	# -------------------------------------------------------
	public function testSkipIfExpressionTestsEachDelimitedValue() {
		$this->assertEquals(['Note two'], $this->exportValues([
			'template' => self::NOTES_TEMPLATE,
			'repeat_element_for_multiple_values' => 1,
			'delimiter' => ';',
			'skipIfExpression' => '^value = "Note one"'
		]));
	}
	# -------------------------------------------------------
	/**
	 * Combination of options reported in https://github.com/collectiveaccess/providence/issues/2016
	 */
	public function testOmitIfEmptyWithoutDelimiterKeepsTemplateValue() {
		$settings = [
			'template' => self::NOTES_TEMPLATE,
			'omitIfEmpty' => 'ca_objects.internal_notes'
		];
		$this->assertEquals(['Note one;Note two'], $this->exportValues($settings));
		$this->assertEquals(['Note one;Note two'], $this->exportValues($settings + ['repeat_element_for_multiple_values' => 1]));
	}
	# -------------------------------------------------------
	public function testOmitIfTemplateEmptyOmitsElement() {
		$settings = ['template' => self::EMPTY_TEMPLATE, 'omitIfTemplateEmpty' => 1];

		$this->assertEquals([], $this->exportValues($settings));
		$this->assertEquals([], $this->exportValues($settings + ['repeat_element_for_multiple_values' => 1, 'delimiter' => ';']));
	}
	# -------------------------------------------------------
	public function testOmitIfTemplateEmptyKeepsNonEmptyValue() {
		$this->assertEquals(['Note one;Note two'], $this->exportValues([
			'template' => self::NOTES_TEMPLATE,
			'omitIfTemplateEmpty' => 1
		]));
		$this->assertEquals(['0'], $this->exportValues([
			'template' => '^ca_objects.access%convertCodesToDisplayText=0',
			'omitIfTemplateEmpty' => 1
		]));
	}
	# -------------------------------------------------------
}
