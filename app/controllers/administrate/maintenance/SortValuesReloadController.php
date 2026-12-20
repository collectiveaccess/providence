<?php
/* ----------------------------------------------------------------------
 * app/controllers/administrate/maintenance/SortValuesReloadController.php :
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2011-2026 Whirl-i-Gig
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

class SortValuesReloadController extends ActionController {
	# -------------------------------------------------------
	/**
	 * Actions that change data; these must be POSTed with a valid CSRF token (see ActionController::$csrf_protected_actions)
	 */
	protected static $csrf_protected_actions = ['Reload'];
	# ------------------------------------------------	
	public function __construct(&$request, &$response, $view_paths=null) {
		parent::__construct($request, $response, $view_paths);
		
		if (!$this->request->isLoggedIn() || !$this->request->user->canDoAction('can_do_search_reindex')) {
			$this->response->setRedirect($this->request->config->get('error_display_url').'/n/2320?r='.urlencode($this->request->getFullUrlPath()));
 			return;
		}	
	}
	# ------------------------------------------------
	public function Index(){
		$this->render('sort_values_reload_landing_html.php');
	}
	# ------------------------------------------------
	public function Reload(){
		$this->render('sort_values_reload_status_html.php');
	}
	# ------------------------------------------------
}
