<?php
/** ---------------------------------------------------------------------
 * app/lib/Controller/ActionController.php :
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2007-2016 Whirl-i-Gig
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
 * @subpackage Core
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License version 3
 *
 * ----------------------------------------------------------------------
 */
require_once(__CA_LIB_DIR__.'/ApplicationVars.php');
require_once(__CA_LIB_DIR__.'/BaseObject.php');
require_once(__CA_LIB_DIR__.'/View.php');
require_once(__CA_LIB_DIR__.'/Controller/Request/NotificationManager.php');

class ActionController extends BaseObject {
	# -------------------------------------------------------
	/**
	 * @var RequestHTTP
	 */
	protected $opo_request;
	
	/**
	 * @var ResponseHTTP
	 */
	protected $opo_response;
	
	/**
	 * @var View
	 */
	protected $opo_view;
	
	/**
	 *
	 */
	protected $opa_view_paths;
	
	/**
	 * @var NotificationManager
	 */
	protected $opo_notification_manager;
	
	/**
	 *
	 */
	protected $view_class = 'View';

	/**
	 * Actions that change data. Requests for these actions must be POSTed with a valid CSRF token
	 * (in the "csrfToken" body parameter or the X-CSRF-Token header); RequestDispatcher checks this 
	 * before the action is run. Names are case-insensitive. Lists declared by parent classes are 
	 * merged in, so a subclass only needs to list its own actions. Use "*" to protect every action, 
	 * with exceptions listed in $csrf_exempt_actions.
	 *
	 * An entry may be a plain action name (always protected) or an action name key with a list of 
	 * request parameters as value. The action is then protected only when one of those parameters is 
	 * set, which suits two-step actions such as Delete, where a GET shows a confirmation form and the 
	 * POST with "confirm" set does the work: ['Delete' => ['confirm']]. A condition may also require a
	 * parameter value, eg. ['Edit' => ['mode' => 'dupe']] protects Edit only when duplicating.
	 *
	 * @var array
	 */
	protected static $csrf_protected_actions = [];
	
	/**
	 * Actions exempted from a "*" entry in $csrf_protected_actions (or from a parent's list).
	 *
	 * @var array
	 */
	protected static $csrf_exempt_actions = [];
	# -------------------------------------------------------
	/**
	 * Determine if the current request for an action must be POSTed with a valid CSRF token
	 *
	 * @param string $action Action name
	 *
	 * @return bool
	 */
	public function requestRequiresCSRFToken(string $action) : bool {
		$action = strtolower($action);
		if (array_key_exists($action, self::_mergedCSRFActionList('csrf_exempt_actions'))) { return false; }
		
		$protected = self::_mergedCSRFActionList('csrf_protected_actions');
		if (!array_key_exists($action, $protected)) {
			return array_key_exists('*', $protected);
		}
		if (!is_array($conditions = $protected[$action])) { return true; }	// unconditional
		foreach($conditions as $k => $c) {
			list($param, $required_value) = is_int($k) ? [$c, null] : [$k, (string)$c];
			$v = $this->opo_request->getParameter($param, pString, null, ['purify' => false]);
			if (is_array($v)) { $v = sizeof($v) ? '1' : ''; }
			if (is_null($required_value) ? strlen((string)$v) : ((string)$v === $required_value)) { return true; }
		}
		return false;
	}
	# -------------------------------------------------------
	/**
	 * Merge lists declared in property $prop on the called class and all of its parents. Returns 
	 * array with lower-cased action names as keys and either true (unconditional) or a list of 
	 * parameter names as values. Declarations in subclasses override those in parents.
	 */
	private static function _mergedCSRFActionList(string $prop) : array {
		$list = [];
		for($class = static::class; $class; $class = get_parent_class($class)) {
			$rp = new ReflectionProperty($class, $prop);
			if ($rp->getDeclaringClass()->getName() === $class) {	// skip if inherited, not redeclared here
				foreach((array)$rp->getValue() as $k => $v) {
					list($action, $cond) = is_int($k) ? [$v, true] : [$k, is_array($v) ? $v : true];
					$action = strtolower((string)$action);
					if (!array_key_exists($action, $list)) { $list[$action] = $cond; }
				}
			}
			if ($class === self::class) { break; }
		}
		return $list;
	}
	# -------------------------------------------------------
	/**
	 * @param RequestHTTP $po_request
	 * @param ResponseHTTP $po_response
	 * @param null|array $pa_view_paths
	 */
	public function __construct($po_request, $po_response, $pa_view_paths=null) {
		$this->opo_request = $po_request;
		$this->opo_response = $po_response;
		
		if($this->opo_request->isApplicationPlugin()) {
			if (!is_array($pa_view_paths)) { $pa_view_paths = array(); }
			$va_tmp = explode('/', $this->opo_request->getModulePath());
			$pa_view_paths[] = $this->opo_request->config->get('application_plugins').'/'.$va_tmp[0].'/views';
		}
		
		$this->opa_view_paths = is_array($pa_view_paths) ? $pa_view_paths : ($pa_view_paths ? array($pa_view_paths) : array());
		$this->opo_notification_manager = new NotificationManager($this->opo_request);
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function setViewPath($pa_view_paths) {
		$this->opa_view_paths = $pa_view_paths;
		if($this->opo_view) {
			$this->opo_view->setViewPath($pa_view_paths);
		}
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function getViewPaths() {
		return $this->opa_view_paths;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function __get($ps_key) {
		switch($ps_key) {
			case 'view':
				return $this->opo_view ? $this->opo_view : $this->initView();
				break;
			case 'request':
				return $this->opo_request;
				break;
			case 'response':
				return $this->opo_response;
				break;
			case 'notification':
				return $this->opo_notification_manager;
				break;
			default:
				return isset($this->{$ps_key}) ? $this->{$ps_key} : null;
				break;
		}
	}
	# -------------------------------------------------------
	/**
	 * Init new view
	 * @return View
	 */
	public function initView() {
		$this->opo_view = new $this->view_class($this->opo_request, $this->opa_view_paths);
		$this->opo_view->setVar('request', $this->getRequest());
		$this->opo_view->setVar('controller', $this);
		
		// Set globals
		if (is_array($va_globals = $this->opo_request->config->getAssoc('global_template_values'))) {
			$o_appvars = new ApplicationVars();
			foreach($va_globals as $vs_name => $va_info) {
				$this->opo_view->setVar($vs_name, $o_appvars->getVar("pawtucket_global_{$vs_name}"));
			}
		}
		
		return $this->opo_view;
	}
	# -------------------------------------------------------
	/**
	 * Get view object by reference
	 * @return View
	 */
	public function &getView() {
		if (!$this->opo_view) { $this->initView(); }
		return $this->opo_view;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function viewExists($ps_path) {
		if (!$this->opo_view) { $this->initView(); }
		return $this->opo_view->viewExists($ps_path);
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function getTagListForView($ps_path) {
		if (!$this->opo_view) { $this->initView(); }
		return $this->opo_view->getTagList($ps_path);
	}
	# -------------------------------------------------------
	/**
	 * Render view file
	 * 
	 * @param string $ps_view path to view file
	 * @param bool $pb_dont_add_content_to_response
	 * @param bool $pb_dont_replace_tags
	 * @return mixed|null|string
	 */
	public function &render($ps_view, $pb_dont_add_content_to_response=false, $pb_dont_replace_tags=false) {
		if (!$this->opo_view) { $this->initView(); }
		
		$vs_content = $this->opo_view->render($ps_view, $pb_dont_replace_tags);
		
		if ($this->opo_view->numErrors() > 0) {
			$this->errors = $this->opo_view->errors;
		}
		if (!$pb_dont_add_content_to_response) {
			$this->opo_response->addContent($vs_content, 'view');
		}
		return $vs_content;
	}
	# -------------------------------------------------------
	/**
	 * Render data as JSON
	 * 
	 * @param bool $dont_add_content_to_response
	 * @param array $options
	 * @return ?string
	 */
	public function renderAsJSON(?bool $dont_add_content_to_response=false, ?array $options=null) : ?string {
		if (!$this->opo_view) { $this->initView(); }
		
		$content = $this->opo_view->renderAsJSON($options);
		
		if ($this->opo_view->numErrors() > 0) {
			$this->errors = $this->opo_view->errors;
		}
		if (!$dont_add_content_to_response) {
			$this->opo_response->addContent($content, 'view');
		}
		return $content;
	}
	# -------------------------------------------------------
	/**
	 * Render data as text
	 * 
	 * @param bool $dont_add_content_to_response
	 * @param array $options
	 * @return ?string
	 */
	public function renderAsText(?bool $dont_add_content_to_response=false, ?array $options=null) : ?string {
		if (!$this->opo_view) { $this->initView(); }
		
		$content = $this->opo_view->renderAsText($options);
		
		if ($this->opo_view->numErrors() > 0) {
			$this->errors = $this->opo_view->errors;
		}
		if (!$dont_add_content_to_response) {
			$this->opo_response->addContent($content, 'view');
		}
		return $content;
	}
	# -------------------------------------------------------
	/**
	 * Get request object (by reference)
	 *
	 * @return RequestHTTP
	 */
	public function getRequest() {
		return $this->opo_request;
	}
	# -------------------------------------------------------
	/*
	 * Get response object (by reference)
	 * @return ResponseHTTP
	 */
	public function getResponse() {
		return $this->opo_response;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function forward($ps_path) {
		$this->opo_request->setPath($ps_path);
		$this->opo_request->setIsDispatched(false);
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function redirect($ps_url, $pn_code=302) {
		$this->opo_response->setRedirect($ps_url, $pn_code);
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function __call(string $method, array $path) {
		$this->clearErrors();
		
		if (file_exists(__CA_APP_DIR__."/controllers/DefaultController.php")) {
			require_once(__CA_APP_DIR__."/controllers/DefaultController.php");
			$o_default_controller = new DefaultController($this->opo_request, $this->opo_response, $this->opa_view_paths);
			
			// Take rest of path and pass as params to DefaultController __call()
			$va_params = array($this->opo_request->getAction());
			if ($vs_action_extra = $this->opo_request->getActionExtra()) { $va_params[] = $vs_action_extra; } 
			$va_path_params = $this->opo_request->getParameters(array('PATH'));
			foreach($va_path_params as $vs_param => $vs_value) {
				if (!$vs_param) { $va_params[] = $vs_param; }
				if (!$vs_value) { $va_params[] = $vs_value; }
			}
			if (method_exists($o_default_controller, $this->opo_request->getController())) { 
			    return $o_default_controller->{$this->opo_request->getController()}($va_params);
			}
		}
		$this->postError(2310, _t("Action '%1' in class '%2' is invalid", $method, get_class($this)), "ActionController->__call()");
		return false;
	}
	# -------------------------------------------------------
}
