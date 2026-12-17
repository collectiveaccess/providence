<?php
/** ---------------------------------------------------------------------
 * app/models/ca_watch_list.php : table access class for table ca_watch_list
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2010-2026 Whirl-i-Gig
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
 * @subpackage models
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License version 3
 * 
 * ----------------------------------------------------------------------
 */
require_once(__CA_LIB_DIR__.'/BaseModel.php');

BaseModel::$s_ca_models_definitions['ca_watch_list'] = array(
 	'NAME_SINGULAR' 	=> _t('watched item'),
 	'NAME_PLURAL' 		=> _t('watched items'),
 	'FIELDS' 			=> array(
 		'watch_id' => array(
				'FIELD_TYPE' => FT_NUMBER, 'DISPLAY_TYPE' => DT_HIDDEN, 
				'IDENTITY' => true, 'DISPLAY_WIDTH' => 10, 'DISPLAY_HEIGHT' => 1,
				'IS_NULL' => false, 
				'DEFAULT' => '','LABEL' => _t('CollectiveAccess id'), 'DESCRIPTION' => _t('Unique numeric identifier used by CollectiveAccess internally to identify this watch list entry')
		),
		'table_num' => array(
				'FIELD_TYPE' => FT_NUMBER, 'DISPLAY_TYPE' => DT_FIELD, 
				'DISPLAY_WIDTH' => 10, 'DISPLAY_HEIGHT' => 1,
				'IS_NULL' => false, 
				'DEFAULT' => '',
				'LABEL' => 'Table watch applies to', 'DESCRIPTION' => 'The table number of the table this watch is applied to.',
				'BOUNDS_VALUE' => array(1,255)
		),
		'row_id' => array(
				'FIELD_TYPE' => FT_NUMBER, 'DISPLAY_TYPE' => DT_FIELD, 
				'DISPLAY_WIDTH' => 10, 'DISPLAY_HEIGHT' => 1,
				'IS_NULL' => false, 
				'DEFAULT' => '',
				'LABEL' => 'Row ID', 'DESCRIPTION' => 'Primary key value of the row in the table specified by table_num that this watch applies to.'
		),
		'user_id' => array(
				'FIELD_TYPE' => FT_NUMBER, 'DISPLAY_TYPE' => DT_OMIT, 
				'DISPLAY_WIDTH' => 40, 'DISPLAY_HEIGHT' => 1,
				'IS_NULL' => true, 
				'DISPLAY_FIELD' => array('ca_users.lname', 'ca_users.fname'),
				'DEFAULT' => '',
				'LABEL' => _t('User'), 'DESCRIPTION' => _t('The user who is watching the specified record.')
		)
 	)
);

class ca_watch_list extends BaseModel {
	# ---------------------------------
	# --- Object attribute properties
	# ---------------------------------
	# Describe structure of content object's properties - eg. database fields and their
	# associated types, what modes are supported, et al.
	#

	# ------------------------------------------------------
	# --- Basic object parameters
	# ------------------------------------------------------
	# what table does this class represent?
	protected $TABLE = 'ca_watch_list';
	      
	# what is the primary key of the table?
	protected $PRIMARY_KEY = 'watch_id';

	# ------------------------------------------------------
	# --- Properties used by standard editing scripts
	# 
	# These class properties allow generic scripts to properly display
	# records from the table represented by this class
	#
	# ------------------------------------------------------

	# Array of fields to display in a listing of records from this table
	protected $LIST_FIELDS = array('user_id', 'table_num', 'row_id');

	# When the list of "list fields" above contains more than one field,
	# the LIST_DELIMITER text is displayed between fields as a delimiter.
	# This is typically a comma or space, but can be any string you like
	protected $LIST_DELIMITER = ' ';


	# What you'd call a single record from this table (eg. a "person")
	protected $NAME_SINGULAR;

	# What you'd call more than one record from this table (eg. "people")
	protected $NAME_PLURAL;

	# List of fields to sort listing of records by; you can use 
	# SQL 'ASC' and 'DESC' here if you like.
	protected $ORDER_BY = array();

	# Maximum number of record to display per page in a listing
	protected $MAX_RECORDS_PER_PAGE = 20; 

	# How do you want to page through records in a listing: by number pages ordered
	# according to your setting above? Or alphabetically by the letters of the first
	# LIST_FIELD?
	protected $PAGE_SCHEME = 'alpha'; # alpha [alphabetical] or num [numbered pages; default]

	# If you want to order records arbitrarily, add a numeric field to the table and place
	# its name here. The generic list scripts can then use it to order table records.
	protected $RANK = '';
	
	
	# ------------------------------------------------------
	# Hierarchical table properties
	# ------------------------------------------------------
	protected $HIERARCHY_TYPE				=	null;
	protected $HIERARCHY_LEFT_INDEX_FLD 	= 	null;
	protected $HIERARCHY_RIGHT_INDEX_FLD 	= 	null;
	protected $HIERARCHY_PARENT_ID_FLD		=	null;
	protected $HIERARCHY_DEFINITION_TABLE	=	null;
	protected $HIERARCHY_ID_FLD				=	null;
	protected $HIERARCHY_POLY_TABLE			=	null;
	
	# ------------------------------------------------------
	# Change logging
	# ------------------------------------------------------
	protected $UNIT_ID_FIELD = null;
	protected $LOG_CHANGES_TO_SELF = false;
	protected $LOG_CHANGES_USING_AS_SUBJECT = array(
		"FOREIGN_KEYS" => array(

		),
		"RELATED_TABLES" => array(
		
		)
	);
	
	# ------------------------------------------------------
	# Labels
	# ------------------------------------------------------
	protected $LABEL_TABLE_NAME = null;
	
	# ------------------------------------------------------
	# Self-relations
	# ------------------------------------------------------
	protected $SELF_RELATION_TABLE_NAME = null;
	
	# ------------------------------------------------------
	# $FIELDS contains information about each field in the table. The order in which the fields
	# are listed here is the order in which they will be returned using getFields()

	protected $FIELDS;
	

	# ------------------------------------------------------
	/**
	 *
	 */
	public function isItemWatched($row_id, $table_num, $user_id){
		if(!$row_id || !$table_num || !$user_id) { return null; }
		$o_db = $this->getDb();
		$q_is_watched = $o_db->query("SELECT watch_id from ca_watch_list WHERE row_id = ? AND table_num = ? AND user_id = ?", [$row_id, $table_num, $user_id]);
		if($q_is_watched->numRows() >0){
			return 1;
		}else{
			return 0;
		}
	}
	# ------------------------------------------------------
	/**
	 * Get types present in watch list
	 *
	 * @param int $user_id
	 * @param int $table_num
	 * @param array $options Options include:
	 * 		indexByType = 
	 */
	public function getTypesInList(int $user_id, int $table_num = null, ?array $options=null){
		$items = $this->getWatchedItems($user_id, $table_num, ['indexByType' => true]);
		$by_type = array_shift($items);
		return array_keys($by_type);
	}
	# ------------------------------------------------------
	/**
	 * Get watched item list
	 *
	 * @param int $user_id
	 * @param int $table_num
	 * @param array $options Options include:
	 * 		indexByType = 
	 *		restrictToTypes = 
	 */
	public function getWatchedItems(int $user_id, ?int $table_num = null, ?array $options=null){
		if(!$user_id) { 
			if(!($user_id = (($po_request = caGetOption('request', $options, null)) ? $po_request->getUserID() : null))) {
				return null; 
			}
		}
		
		$index_by_type = caGetOption('indexByType', $options, false);
		$restrict_to_types = caGetOption('restrictToTypes', $options, false);
		$restrict_to_type_ids = caMakeTypeIDList($table_num, $restrict_to_types);
		
		$o_db = $this->getDb();
		
		$table_sql = "";
		$params = [$user_id];
		if($table_num){
			$table_sql = " AND table_num = ?";
			$params[] = $table_num;
		}
		$q_watched_items = $o_db->query("
			SELECT watch_id, row_id, table_num 
			FROM ca_watch_list 
			WHERE 
				user_id = ? {$table_sql}", $params);
				
		$items = [];
		
		$watch_ids = [];
		if($q_watched_items->numRows() > 0){
			$ids_by_table = [];
			while($q_watched_items->nextRow()){
				$row = $q_watched_items->getRow();
				
				$ids_by_table[$row['table_num']][] = $row['row_id'];
				$watch_ids[$row['table_num']][$row['row_id']] = $row['watch_id'];
			}
		}
		
		foreach($ids_by_table as $table_num => $row_ids) {
			$table = Datamodel::getTableName($table_num);
			if($qr = caMakeSearchResult($table, $row_ids, ['sort' => caGetOption('sort', $options, "{$table}.idno")])) {
				while($qr->nextHit()) {
					$row_id = $qr->getPrimaryKey();
					$type_id = $qr->get("{$table}.type_id");
					if(is_array($restrict_to_type_ids) && sizeof($restrict_to_type_ids) && !in_array($type_id, $restrict_to_type_ids)) { continue; }
					$item = [
						"watch_id" => $watch_ids[$table_num][$row_id] ?? null,
						"row_id" => $row_id,
						"idno" => $qr->get("{$table}.idno"), 
						"label" => $qr->get("{$table}.preferred_labels"),
						"last_modified" => $qr->get("{$table}.lastModified", ['dateFormat' => 'delimited']),
						'type_id' => $type_id,
						'type_code' => $type_code = $qr->get("{$table}.type_id", ['convertCodesToIdno' => true]),
						'type' => $qr->get("{$table}.type_id", ['convertCodesToDisplayText' => true])
					];
					if($index_by_type) {
						$items[$table][$type_code][] = $item;
					} else {
						$items[$table][] = $item;
					}
				}
			}
		}
		return $items;
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	public function getWatchedTablesAsHTMLSelect($user_id, $name, ?array $options=null) {
		$break_out_by_type = Configuration::load()->getList('watch_list_breakout_by_type') ?? [];
		
		$items = $this->getWatchedItems($user_id, null, ['indexByType' => true]);
		$select = [];
		foreach($items as $table => $items_by_table) {
			$t_instance = Datamodel::getInstance($table, true);
			if(in_array($table, $break_out_by_type)) {
				$types = array_keys($items_by_table);
				foreach($types as $type) {
					$select[caUcFirstUTF8Safe($t_instance->getProperty('NAME_PLURAL')).': '.$t_instance->getTypeName($type, ['useSingular' => false])] = "{$table}:{$type}";
				}
			} else {
				$select[caUcFirstUTF8Safe($t_instance->getProperty('NAME_PLURAL'))] = $table;
			}
		}

		return caHTMLSelect($name,
			$select,
			['id' => $name, 'class' => caGetOption('class', $options, 'searchSetsSelect')],
			['value' => null, 'width' => caGetOption('width', $options, '140px')]
		);
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	public function addItems(array $row_ids, int $table_num, int $user_id) : ?bool {
		if(!Datamodel::tableExists($table_num)) { return null; }
		if(!($t_user = ca_users::find(['user_id' => $user_id, 'active' => 1, 'userclass' => 0]))) { return null; }
		foreach($row_ids as $row_id) {
			$this->set([
				'row_id' => $row_id, 'table_num' => $table_num, 'user_id' => $user_id
			]);
			if(!$this->insert()) {
				return false;
			}
		}
		return true;
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	public function clearWatchList(int $user_id, ?int $table_num) : ?bool {
		if($table_num && !Datamodel::tableExists($table_num)) { return null; }
		if(!($t_user = ca_users::find(['user_id' => $user_id, 'active' => 1, 'userclass' => 0]))) { return null; }
		
		$params = [$user_id];
		$table_sql = '';
		if($table_num) { 
			$params[] = $table_num;
			$table_sql = " AND table_num = ?";
		}
		$db = new Db();
		$ret = $db->query("DELETE FROM ca_watch_list WHERE user_id = ? {$table_sql}", $params);
		
		return $ret ? true : false;
	}
	# ------------------------------------------------------
}
