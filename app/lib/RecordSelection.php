<?php
/** ---------------------------------------------------------------------
 * app/lib/RecordSelection.php :
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2021-2026 Whirl-i-Gig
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
 * @subpackage Batch
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License version 3
 *
 * ----------------------------------------------------------------------
 */
 
class RecordSelection {
	/**
	 *
	 */
	private $source; 
	
	/**
	 *
	 */
	private $type; 
	
	/**
	 * @param ca_set|ResultContext|SearchResult $source Underlying set of records. Can be either a ca_sets instance, ResultContext or SearchResult
	 */
	public function __construct($source) {
		$this->setSource($source);
	}
	
	/**
	 *
	 */
	public function setSource($source) {
		if($m = $this->_parseWatchlistSource($source)) {
			if(Datamodel::tableExists($m['table'])) { 
				$this->type = 'Watchlist';
				$this->source = $m;
			}
			return;
		}
		
		$this->source = $source;
		$pclasses = class_parents($source);
		$this->type = (in_array('SearchResult', $pclasses)) ? 'SearchResult' : get_class($source);
	}
	
	/**
	 *
	 */
	public function getSource() {
		return $this->source;
	}
	
	/**
	 *
	 */
	public function ID() {
		switch($this->type) {
			case 'ca_sets':
				return 'ca_sets:'.$this->source->getPrimaryKey();
				break;
			case 'ResultContext':
				return 'BatchEdit:'.$this->source->tableName();
				break;	
			case 'SearchResult':
				return 'SearchResult:'.$this->source->tableName();
				break;	
			case 'Watchlist':
				return $this->source['spec'];
				break;
		}
		return null;
	}
	
	/**
	 *
	 */
	public function name() : ?string {
		switch($this->type) {
			case 'ca_sets':
				return $this->source->get('ca_sets.preferred_labels.name');
				break;
			case 'ResultContext':
				return _t('%1 selection', Datamodel::getTableProperty($this->source->tableName(), 'NAME_SINGULAR'));
				break;	
			case 'SearchResult':
				return _t('%1 search result', Datamodel::getTableProperty($this->source->tableName(), 'NAME_SINGULAR'));
				break;		
			case 'Watchlist':
				return _t('Watchlist for %1', Datamodel::getTableProperty($this->source['table'], 'NAME_PLURAL'));
				break;
		}
		return null;
	}
	
	/**
	 *
	 */
	public function tableName() : ?string {
		switch($this->type) {
			case 'ca_sets':
				return Datamodel::getTableName($this->source->get('table_num'));
				break;
			case 'ResultContext':
			case 'SearchResult':
				return $this->source->tableName();
				break;		
			case 'Watchlist':
				return $this->source['table'];
				break;
		}
		return null;
	}
	
	/**
	 *
	 */
	public function tableNum() : ?int {
		switch($this->type) {
			case 'ca_sets':
				return (int)$this->source->get('table_num');
				break;
			case 'ResultContext':
			case 'SearchResult':
				return (int)$this->source->tableNum();
				break;		
			case 'Watchlist':
				return Datamodel::getTableNum($this->source['table']);
				break;	
		}
		return null;
	}
	
	/**
	 * 
	 */
	public function getTypesForItems(array $options=null) : ?array {
		switch($this->type) {
			case 'ca_sets':
				return $this->source->getTypesForItems($options);
				break;
			case 'ResultContext':
			case 'SearchResult':
				return $this->source->getResultListTypes($options);
				break;		
			case 'Watchlist':
				return $this->source['types'];
				break;
		}
		return null;
	}
	
	/**
	 * 
	 */
	public function getItemCount(array $options=null) : ?int {
		switch($this->type) {
			case 'ca_sets':
				return $this->source->getItemCount($options);
				break;
			case 'ResultContext':
				return $this->source->getResultCount();
				break;	
			case 'SearchResult':
				return $this->source->numHits();
				break;		
			case 'Watchlist':
				return $this->source['count'];
				break;	
		}
		return null;
	}
	
	/**
	 * 
	 */
	public function getItemRowIDs(array $options=null) : ?array {
		switch($this->type) {
			case 'ca_sets':
				return array_keys($this->source->getItemRowIDs($options));
				break;
			case 'ResultContext':
				return $this->source->getResultList();
				break;	
			case 'SearchResult':
				return $this->source->getAllFieldValues($this->source->primaryKey());
				break;		
			case 'Watchlist':
				return $this->source['row_ids'];
				break;		
		}
		return null;
	}
	
	/**
	 * 
	 */
	public function serialize(array $options=null) : array {
		$items = null;
		switch($this->type) {
			case 'ca_sets':
				$items = null;
				break;
			case 'ResultContext':
			case 'SearchResult':
				$items = $this->getItemRowIDs();
				break;	
			case 'Watchlist':
				$items = null;
				break;	
		}
		
		return [
			'id' => $this->ID(),
			'name' => $this->name(),
			'table' => $this->tableName(),
			'items' => $items,
			'itemCount' => is_array($items) ? sizeof($items) : 0,
			'types' => $this->getTypesForItems()
		];
	}
	
	/**
	 * Reconstitute serialized RecordSelection. If reconstituting a "BatchEdit" result context-based record selection
	 * then a request object must be passed as the 'request' option 
	 */
	static public function restore(array $serialized_data, array $options=null) : ?RecordSelection {
		if(empty($serialized_data['id'])) { return null; }
		list($type, $id) = explode(':', $serialized_data['id']);
		switch($type) {
			case 'ca_sets':
				return new RecordSelection(ca_sets::findAsInstance(['set_id' => (int)$id]));
				break;
			case 'BatchEdit':
				if(!($ids = caGetOption('items', $serialized_data, null))) { return null; }
				if(!($request = caGetOption('request', $options, null))) { return null; }
				
				$rc = new ResultContext($request, $id, 'BatchEdit');
				$rc->setResultList($ids);
				return new RecordSelection($rc);
				break;
			case 'SearchResult':
				if(!($ids = caGetOption('items', $serialized_data, null))) { return null; }
				if(!($request = caGetOption('request', $options, null))) { return null; }
				
				if(!($qr = caMakeSearchResult($id, $ids))) { return null; }
				return new RecordSelection($qr);
				break;
			case 'Watchlist':
				return new RecordSelection($serialized_data['id']);
				break;
		}
		return null;
	}
	
	/**
	 *
	 */
	public function getEditorLink(RequestHTTP $request, string $content, string $classname='') : ?string {
		switch($this->type) {
			case 'ca_sets':
				if($this->source->haveAccessToSet($request->getUserID(), __CA_SET_EDIT_ACCESS__)) {
					return caEditorLink($request, $content, $classname, 'ca_sets', $this->source->getPrimaryKey());
				}
				break;	
			case 'Watchlist':
				return caNavLink($request, $content, '', 'manage', 'WatchedItems', 'ListItems');
				break;	
		}
		return null;
	}
	
	/**
	 *
	 */
	 public function getResultsLink(RequestHTTP $request) : ?string {
		switch($this->type) {
			case 'ca_sets':
				return caNavLink($request, _t('Back to Sets'), '', 'manage', 'Set', 'ListSets');
				break;
			case 'ResultContext':
				$table = $this->source->getParameter('primary_table');
				$id = $this->source->getParameter('primary_id');
				$screen = $this->source->getParameter('screen');
				return ($table && $id) ? caEditorLink($request, _t('Back'), '', $table, $id, [], [], ['actionExtra' => $screen]) : '';
				break;	
			case 'SearchResult':
				$table = $this->source->getParameter('primary_table');
				$id = $this->source->getParameter('primary_id');
				$screen = $this->source->getParameter('screen');
				return ($table && $id) ? caEditorLink($request, _t('Back'), '', $table, $id, [], [], ['actionExtra' => $screen]) : '';
				break;	
			case 'Watchlist':
				return caNavLink($request, $content, '', 'manage', 'WatchedItems', 'ListItems');
				break;
		}
		return null;
	}	
	
	/**
	 *
	 */
	private function _parseWatchlistSource(string $source) : ?array {
		global $AUTH_CURRENT_USER_ID;
		if(preg_match("!^Watchlist:(ca_[a-z_]+):([A-Za-z0-9_-]+)$!", $source, $m) || preg_match("!^Watchlist:(ca_[a-z_]+)$!", $source, $m)) {
			$t_watch = new ca_watch_list();
			$types = ($m[2] ?? null) ? [$m[2]] : $t_watch->getTypesInList($AUTH_CURRENT_USER_ID, Datamodel::getTableNum($m[1]));
			$items = $t_watch->getWatchedItems($AUTH_CURRENT_USER_ID, Datamodel::getTableNum($m[1]), ['restrictToTypes' => ($m[2] ?? null) ? [$m[2]] : null]);
			
			$row_ids = [];
			foreach($items[$m[1]] ?? [] as $item) {
				$row_ids[] = $item['row_id'];
			}	
			
			return ['source' => 'Watchlist', 'table' => $m[1], 'type' => $m[2] ?? null, 'count' => sizeof($row_ids ?? []), 'row_ids' => $row_ids, 'spec' => $source, 'types' => $types];
		}
		return null;
	}
}
