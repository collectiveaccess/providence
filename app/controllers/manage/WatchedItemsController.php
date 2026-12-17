<?php
/* ----------------------------------------------------------------------
 * app/controllers/manage/WatchedItemsController.php : 
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2009-2026 Whirl-i-Gig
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
 * ----------------------------------------------------------------------
 */
require_once(__CA_LIB_DIR__."/Controller/ActionController.php");

class WatchedItemsController extends ActionController {
	# -------------------------------------------------------
	public function __construct(&$request, &$response, $view_paths=null) {
		parent::__construct($request, $response, $view_paths);
	 
		AssetLoadManager::register('tableList');
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function ListItems() {
		$t_watch_list = new ca_watch_list();
		$watched_items = $t_watch_list->getWatchedItems($this->request->user->getUserID(), null, ['indexByType' => true]);
		$break_out_by_type = $this->request->config->getList('watch_list_breakout_by_type') ?? [];
		
		$acc = [];
		foreach($watched_items as $table => $items_by_type) {
			$break = in_array($table, $break_out_by_type ?? []);
			foreach($items_by_type as $type_code => $items) {
				if($break) {
					$acc[$table][$type_code] = $items;
				} else {
					$acc[$table]['__all__'] = array_merge($acc[$table]['__all__'] ?? [], $items);
				}
			}
		}
		
		$this->view->setVar('max_items_to_display', 100);
		$this->view->setVar("watched_items", $acc);
		if(sizeof($watched_items) == 0) {
			$this->notification->addNotification(_t("There are no watched items"), __NOTIFICATION_TYPE_INFO__);
		}
		$this->render('watched_items_list_html.php');
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function Delete() {
		$mode = $this->request->getParameter('mode', pString);
		$watch_ids = $this->request->getParameter('watch_id', pArray);
		$errors = [];
		if(is_array($watch_ids) && (sizeof($watch_ids) > 0)){
			$t_watch_list = new ca_watch_list();
			$c = 0;
			foreach($watch_ids as $watch_id){
				if($t_watch_list->load(['watch_id' => $watch_id])){
					$t_watch_list->delete();
					if ($t_watch_list->numErrors()) {
						$errors = $t_item->errors;
					} else {
						$c++;
					}
				}
			}
			if(sizeof($errors) > 0){
				$this->notification->addNotification(implode("; ", $errors), __NOTIFICATION_TYPE_ERROR__);
			}else{
				$this->notification->addNotification(($c == 1) ? _t("%1 watched item has been deleted", $c) : _t("%1 watched items have been deleted", $c), __NOTIFICATION_TYPE_INFO__);
			}
		}else{
			$this->notification->addNotification(_t("Please use the checkboxes to select items to remove from your watch list"), __NOTIFICATION_TYPE_WARNING__);
		}
		if($mode == "dashboard"){
			$this->response->setRedirect(caNavUrl($this->request, "", "Dashboard", "Index"));
		}else{
			$this->ListItems();
		}
	}
	# -------------------------------------------------------
	/**
	 * 
	 */
	public function Info() {
		$this->getView()->setVar('t_watch_list', new ca_watch_list());
		return $this->render('widget_watched_items_info_html.php', true);
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function CreateSet() {
		global $g_ui_locale_id;
		
		$user_id = $this->request->getUserID();

		list($table, $type) = explode(':', $this->request->getParameter('set_table', pString));

		if(!($t_instance = Datamodel::getInstance($table, true))) {
			$this->opo_notification_manager->addNotification(_t("Invalid table"), __NOTIFICATION_TYPE_ERROR__);
			$this->ListItems();
			return;
		}
		$set_name = preg_replace("![^A-Za-z0-9_\-]+!", "_", $this->request->getParameter('set_name', pString));
		if(!strlen($set_name)) {
			$this->opo_notification_manager->addNotification(_t("No set name specified"), __NOTIFICATION_TYPE_ERROR__);
			$this->ListItems();
			return;
		}
		
		$t_watch_list = new ca_watch_list();
		$items = $t_watch_list->getWatchedItems($user_id, $t_instance->tableNum(), ['restrictToTypes' => $type ? [$type] : null]);

		$row_ids = [];
		foreach($items[$table] ?? [] as $item) {
			$row_ids[] = $item['row_id'];
		}

		$t_set = new ca_sets();
		$t_set->set('type_id', $this->request->getAppConfig()->get('ca_sets_default_type'));
		$t_set->set('user_id', $user_id);
		$t_set->set('table_num', $t_instance->tableNum());
		$t_set->set('set_code', $set_code = mb_substr(preg_replace("![^A-Za-z0-9_\-]+!", "_", $set_name), 0, 100));

		$t_set->insert();

		if ($t_set->numErrors()) {
			$this->opo_notification_manager->addNotification(join(': ', $t_set->getErrors()), __NOTIFICATION_TYPE_ERROR__);
			$this->ListItems();
			return;
		}
		$t_set->addLabel(['name' => $set_name], $g_ui_locale_id, null, true);

		$added_items_count = $t_set->addItems($row_ids);

		$this->opo_notification_manager->addNotification(_t("Added set '%1' with %2 items", $set_name, $added_items_count), __NOTIFICATION_TYPE_INFO__);
		$this->ListItems();
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function ClearWatchList() {
		global $g_ui_locale_id;

		$table_num = null;
		if ($table = $this->request->getParameter('table', pString)) {
			if(!($table_num = Datamodel::getTableNum($table))) {
				$this->opo_notification_manager->addNotification(_t("Invalid table"), __NOTIFICATION_TYPE_ERROR__);
				$this->ListItems();
				return;
			}
		}
		
		$t_watch = new ca_watch_list();
		$t_watch->clearWatchList($this->request->getUserID(), $table_num);
		
		if($table_num) {
			$this->opo_notification_manager->addNotification(_t("Cleared watch list for %1", Datamodel::getTableProperty($table_num, 'NAME_PLURAL')), __NOTIFICATION_TYPE_INFO__);
		} else {
			$this->opo_notification_manager->addNotification(_t("Cleared watch list"), __NOTIFICATION_TYPE_INFO__);
		}
		$this->ListItems();
	}
	# -------------------------------------------------------
}
