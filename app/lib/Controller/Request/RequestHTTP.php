<?php
/** ---------------------------------------------------------------------
 * app/lib/Controller/Request/RequestHTTP.php :
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2007-2026 Whirl-i-Gig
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
require_once(__CA_LIB_DIR__."/Controller/Request.php");
require_once(__CA_LIB_DIR__."/Auth/MFA/UserMFA.php");

# ----------------------------------------
# Authorization constants
# ----------------------------------------
define("__AUTH_EDIT_ACCESS__", 0);
define("__AUTH_VIEW_ACCESS__", 1);
define("__AUTH_NO_ACCESS__", 2);

class RequestHTTP extends Request {
	# -------------------------------------------------------
	/**
	 *
	 */
	private $opb_is_dispatched;
 		
	/**
	 * Current session_id
	 *
	 * @var session
	 * @access public
	 */
	public $session_id;
	
	/**
	 * User object for currently logged in user. Will be undefined if no user is logged in.
	 * You may check to see if a user is logged in using the isLoggedIn() method.
	 *
	 * @var ca_users
	 * @access public
	 */
	public $user;
	
	private $opo_response;
	
	private $ops_script_name;
	private $ops_base_path;
	private $ops_full_path;
	private $ops_path_info;
	private $ops_request_method;
	private $ops_raw_post_data = "";

	private $opa_params;
    
    /**
     * Parsed request info: controller path, controller and action
     */
 	private $ops_parsed_module_path;
 	private $ops_parsed_controller;
 	private $ops_parsed_action;
 	private $ops_parsed_action_extra;
 	private $ops_parsed_controller_url;
 	private $ops_parsed_is_app_plugin = false;
 	
 	
 	/**
 	 * 
 	 */
 	static $html_purifier;
 		
	# -------------------------------------------------------
	/**
	 *
	 */
	public function __construct($po_response, $pa_options=null) {
		$this->opo_response = $po_response;
		parent::__construct();
		
		$this->init($pa_options);
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function init($pa_options=null) {
		global $AUTH_CURRENT_USER_ID;
		$AUTH_CURRENT_USER_ID = null;

		if (is_array($pa_options)) {
			if (isset($pa_options["no_headers"]) && $pa_options["no_headers"]) {
				$pa_options["dont_redirect_to_login"] = true;
				$pa_options["dont_create_new_session"] = true;
				$pa_options["dont_redirect_to_welcome"] = true;
			}
			
			if (isset($pa_options["dont_redirect"]) && $pa_options["dont_redirect"]) {
				$pa_options["dont_redirect_to_login"] = true;
				$pa_options["dont_redirect_to_welcome"] = true;
			}
			
			$va_sim_params = null;
			if (isset($pa_options["simulateWith"]) && is_array($pa_options["simulateWith"])) {
				$va_sim_params = $pa_options["simulateWith"];
				if (isset($va_sim_params['GET'])) { $_GET = $va_sim_params['GET']; }
				if (isset($va_sim_params['POST'])) {$_POST = $va_sim_params['POST']; }
				if (isset($va_sim_params['COOKIE'])) {$_COOKIE = $va_sim_params['COOKIE']; }
				$_REQUEST = array_merge($_GET, $_POST, $_COOKIE);
				
				foreach(array(
					'SCRIPT_NAME', 'REQUEST_METHOD', 'PHP_AUTH_USER', 'PHP_AUTH_PW',
					'REQUEST_URI', 'PATH_INFO', 'REMOTE_ADDR', 'HTTP_USER_AGENT'
				) as $vs_k) {
					if (isset($va_sim_params[$vs_k])) { $_SERVER[$vs_k] = $va_sim_params[$vs_k]; }
				}
				
				$pa_options["no_authentication"] = true;
			}
		}

		# figure out script name
		$va_tmp = (isset($_SERVER['SCRIPT_NAME']) && $_SERVER['SCRIPT_NAME']) ? explode('/', $_SERVER['SCRIPT_NAME']) : array();
		$this->ops_script_name = '';
		
		if(defined('__CA_IS_SERVICE_REQUEST__') && __CA_IS_SERVICE_REQUEST__) { 
			$this->ops_script_name  = (strpos($_SERVER['SCRIPT_NAME'], 'service.php') === false) ? 'service' : 'service.php'; 
		} else {
			// Look for .php element. we can rely upon $_SERVER['SCRIPT_NAME'] to be the actual path to the 
			// executing script due to a PHP bug present in several 7.x versions (see https://bugs.php.net/bug.php?id=74129) 
			while((!preg_match('!\.php$!', $this->ops_script_name)) && (sizeof($va_tmp) > 0)) {
				$this->ops_script_name = trim(array_pop($va_tmp));
			}
		}

		# create session
		$vs_app_name = $this->config->get("app_name");

		// @todo: REMOVE IN FUTURE VERSION
		// JSON API (deprecated)
		// restore session from token for service requests
		if(($this->ops_script_name=="service.php") && isset($_GET['authToken']) && (strlen($_GET['authToken']) > 0)) {
			$vs_token = preg_replace("/[^a-f0-9]/", "", $_GET['authToken']); // sanitize

			$this->session_id = Session::restoreFromServiceAuthToken($vs_token, $vs_app_name);
		}

		// plain old session
		if(!$this->session_id) {
			$this->session_id = Session::init($vs_app_name, isset($pa_options["dont_create_new_session"]) ? $pa_options["dont_create_new_session"] : false);
		}
		
		if (!isset($pa_options["no_authentication"]) || !$pa_options["no_authentication"]) {
			$this->doAuthentication($pa_options);
		} else {
			if (isset($va_sim_params['user_id']) && $va_sim_params['user_id']) {
				$this->user = new ca_users($va_sim_params['user_id']);
				if($this->user->isLoaded()) {
					$AUTH_CURRENT_USER_ID = $this->user->getPrimaryKey();
				}
			} else {
				$this->user = new ca_users();
			}
		}
		
		$this->opb_is_dispatched = false;
		
		$this->opa_params['GET'] =& $_GET;
		$this->opa_params['POST'] =& $_POST;
		$this->opa_params['COOKIE'] =& $_COOKIE;
		$this->opa_params['PATH'] = array();
		
		$this->ops_request_method = (isset($_SERVER["REQUEST_METHOD"]) ? $_SERVER["REQUEST_METHOD"] : null);
		
		// @todo: REMOVE IN FUTURE VERSION
		// JSON API (deprecated)
		/* allow authentication via URL for web service API like so: http://user:pw@example.com/ */
		if(in_array($this->ops_script_name, ["service", "service.php"])) {
			$this->ops_raw_post_data = file_get_contents("php://input");

			if($_SERVER["PHP_AUTH_USER"] && $_SERVER["PHP_AUTH_PW"]){
				$this->doAuthentication(array(
					'noPublicUsers' => true,
					"no_headers" => true,
					"dont_redirect" => true,
					"options" => array(),
					"user_name" => $_SERVER["PHP_AUTH_USER"],
					"password" => $_SERVER["PHP_AUTH_PW"],
				));
			}
		}
		
		$this->ops_base_path = join('/', $va_tmp);
		$this->ops_full_path = $_SERVER['REQUEST_URI'];
		if (!caUseCleanUrls() && !preg_match("!/index.php!", $this->ops_full_path) && !preg_match("!/(service.php|service)!", $this->ops_full_path)) { 
			$tm = preg_replace("!^".preg_quote(__CA_URL_ROOT__, '!').'!', '', $this->ops_full_path);
			$this->ops_full_path = __CA_URL_ROOT__."/index.php/".trim($tm, '/');
		}
		$this->ops_full_path = preg_replace("![/]+!", "/", $this->ops_full_path);
		$vs_path_info = str_replace($this->ops_script_name, "", str_replace("?".$_SERVER['QUERY_STRING'], "", $this->ops_full_path));
		
		$this->ops_path_info = preg_replace("![/]+!", "/", $vs_path_info ? "/{$vs_path_info}" : (isset($_SERVER['PATH_INFO']) ? $_SERVER['PATH_INFO'] : ''));

		if(!caIsRunFromCLI() && defined('__CA_SITE_HOSTNAME__') && !ExternalCache::contains('system_url', 'system')) {
			ExternalCache::save('system_url', [
				'protocol' => __CA_SITE_PROTOCOL__,
				'hostname' => __CA_SITE_HOSTNAME__,
				'url_root' => __CA_URL_ROOT__
			], 'system');
		}
		if (__CA_URL_ROOT__) { $this->ops_path_info = preg_replace("!^".__CA_URL_ROOT__."!", "", $this->ops_path_info); }
		
		return true;
	}
	# -------------------------------------------------------
	/** 
		Returns a list of locale_ids to use for UI presentation in priority order
		This will include the user's selected locale if one in logged in, as well as
		the default locale_id(s) as configured in app.conf or global.conf
		using the 'locale_defaults' directive. If no locales are set then a full list
		of locale_ids is returned.
	 */
	public function getUILocales() {
		$va_locale_codes = array();
		$va_locale_ids = array();
		if ($this->isLoggedIn()) {
			$va_locale_codes[] = $this->user->getPreference('ui_locale');
		}
		
		if ($va_tmp = $this->config->getList('locale_defaults')) {
			$va_locale_codes = array_merge($va_locale_codes, $va_tmp);
		}
		
		
		$t_locale = new ca_locales();
		if (sizeof($va_locale_codes) == 0) {
			foreach(ca_locales::getLocaleList() as $vn_locale_id => $va_locale_info) {
				$va_locale_ids[] = $vn_locale_id;
			}
		} else {
			foreach($va_locale_codes as $vs_locale_code) {
				if ($vn_locale_id = $t_locale->loadLocaleByCode($vs_locale_code)) {
					$va_locale_ids[] = $vn_locale_id;
				}
			}
		}
		
		if (!sizeof($va_locale_ids)) {
			die("No locales configured?");
		}
		
		return $va_locale_ids;
	}
	# -------------------------------------------------------
	public static function isAjax() {
		if((isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH']=="XMLHttpRequest")) {
			return true;
		}
		if((isset($_SERVER['HTTP_HX_REQUEST']) && (bool)$_SERVER['HTTP_HX_REQUEST'])) {
			return true;
		}
		return false;
	}
	# -------------------------------------------------------
	function isDownload($pb_set_download=null) {
		if (!is_null($pb_set_download)) {
			foreach(array('GET', 'POST', 'COOKIE', 'PATH', 'REQUEST') as $vs_method) {
				$this->opa_params[$vs_method]['download'] = ($pb_set_download) ? true : false;
			}
			return $this->opa_params['GET']['download'];
		} else {
			// Read "download" directly from the query string, form data or URL path, never from cookies,
			// and without getParameter(): an invalid value must not abort every page
			foreach(array('GET', 'POST', 'PATH') as $vs_method) {
				$vm_val = $this->opa_params[$vs_method]['download'] ?? null;
				if (isset($vm_val) && !is_array($vm_val) && strlen($vm_val)) { return (bool)(int)$vm_val; }
			}
			return false;
		}
	}
	# -------------------------------------------------------
	public function getPathInfo() {
		return $this->ops_path_info;
	}
	# -------------------------------------------------------
	public function getFullUrlPath() {
		return $this->ops_full_path;
	}
	# -------------------------------------------------------
	public function getBaseUrlPath() {
		return $this->ops_base_path;
	}
	# -------------------------------------------------------
	public function getScriptName() {
		return $this->ops_script_name;
	}
	# -------------------------------------------------------
	public function getRequestMethod() {
		return $this->ops_request_method;
	}
	# -------------------------------------------------------
	public function getRawPostData() {
		return $this->ops_raw_post_data;
	}
	# -------------------------------------------------------
	public function setRawPostData($ps_post_data) {
		$this->ops_raw_post_data = $ps_post_data;
	}
	# -------------------------------------------------------
	public function getSessionID() {
		return $this->session_id;
	}
	# -------------------------------------------------------
	public function getUser() {
		return $this->user;
	}
	# -------------------------------------------------------
	/**
	 * Set current user
	 *
	 * @param ca_users $user
	 *
	 * @return void
	 */
	public function setUser(ca_users $user) : void {
		$this->user = $user;
	}
	# -------------------------------------------------------
	public function getThemeUrlPath($pb_use_default=false) {
		if ($this->config->get('always_use_default_theme')) { $pb_use_default = true; }
		if (!$pb_use_default && $this->isLoggedIn()) {
			$vs_theme = $this->user->getPreference('ui_theme');
		} else {
			$vs_theme = $this->config->get('theme');		// default theme
		}
		if (!$vs_theme) { $vs_theme = $this->config->get('theme'); }
		return $this->config->get('themes_url').'/'.$vs_theme;
	}
	# -------------------------------------------------------
	public function getThemeDirectoryPath($pb_use_default=false) {
		if ($this->config->get('always_use_default_theme')) { $pb_use_default = true; }
		if (!$pb_use_default && $this->isLoggedIn()) {
			$vs_theme = $this->user->getPreference('ui_theme');
		} else {
			$vs_theme = $this->config->get('theme');		// default theme
		}
		if (!$vs_theme) { $vs_theme = $this->config->get('theme'); }
		return $this->config->get('themes_directory').'/'.$vs_theme;
	}
	# -------------------------------------------------------
	/**
	 * Returns url path to "default" theme. This is not (necessarily) the same as the configured theme for the installation
	 * that is returned when calling getThemeUrlPath() with the $pb_use_default parameter set. The path returned
	 * by this method is the url path to the base theme named "default"
	 */
	public function getDefaultThemeUrlPath() {
		return $this->config->get('themes_url').'/default';
	}
	# -------------------------------------------------------
	/**
	 * Returns path to "default" theme. This is not (necessarily) the same as the configured theme for the installation
	 * that is returned when calling getThemeDirectoryPath() with the $pb_use_default parameter set. The path returned
	 * by this method is the path to the base theme named "default"
	 */
	public function getDefaultThemeDirectoryPath() {
		return $this->config->get('themes_directory').'/default';
	}
	# -------------------------------------------------------
	/**
	 * 
	 */
	public function getServiceViewPath(){
		return $this->config->get('service_view_path');
	}
	# -------------------------------------------------------
	/**
	 * Return file path on server to views path in current theme.
	 *
	 * @param bool $pb_use_default Return path in default theme no matter what theme user has selected. [Default is false]
	 * @return string Path to file on server
	 */
	public function getViewsDirectoryPath($pb_use_default=false) {
		if ($this->config->get('always_use_default_theme')) { $pb_use_default = true; }
		
		if(defined('__CA_IS_SERVICE_REQUEST__') && __CA_IS_SERVICE_REQUEST__) {
			return $this->getServiceViewPath();
		} 
		return $this->getThemeDirectoryPath($pb_use_default).'/views';
	}
	# -------------------------------------------------------
	/**
	 * Search for and return file path on server for a theme file. The selected theme will be searched followed
	 * by the default theme, ceasing when the file is found. 
	 *
	 * @param string $ps_relative_file_path Path to theme file relative to the theme root directory. To find the file path of the base.css file "css/base.css" would be passed.
	 * @return Path to file on server
	 */
	public function getDirectoryPathForThemeFile($ps_relative_file_path) {
		if(
			file_exists($vs_path = $this->getThemeDirectoryPath()."/{$ps_relative_file_path}")
			||
			file_exists($vs_path = $this->getDefaultThemeDirectoryPath()."/{$ps_relative_file_path}")
		) {
			return $vs_path;
		} 
		return null;
	}
	# -------------------------------------------------------
	/**
	 * Search for and return URL path for a theme file. The selected theme will be searched followed
	 * by the default theme, ceasing when the file is found. 
	 *
	 * @param string $ps_relative_file_path Path to theme file relative to the theme root directory. To find the URL path of the base.css file "css/base.css" would be passed.
	 * @return URL to file
	 */
	public function getUrlPathForThemeFile($ps_relative_file_path) {
		if(
			file_exists($this->getThemeDirectoryPath()."/{$ps_relative_file_path}")
		) {
			return $this->getThemeUrlPath()."/{$ps_relative_file_path}";
		} elseif(file_exists($this->getDefaultThemeDirectoryPath()."/{$ps_relative_file_path}")) {
			return $this->getDefaultThemeUrlPath()."/{$ps_relative_file_path}";
		} 
		return null;
	}
	# -------------------------------------------------------
	/**
	 * 
	 */
	public function getAssetsUrlPath() {
		return $this->config->get('ca_url_root')."/assets";
	}
	# -------------------------------------------------------
	/**
	 * 
	 */
	public function getAssetsDirectoryPath() {
		return $this->config->get('ca_base_dir').$this->config->get('ca_url_root')."/assets";
	}
	# -------------------------------------------------------
	/**
	 * 
	 */
	public function isDispatched() {
		return $this->opb_is_dispatched;
	}
	# -------------------------------------------------------
	/**
	 * 
	 */
	public function setIsDispatched($ps_is_dispatched=true) {
		$this->opb_is_dispatched = $ps_is_dispatched;
	}
	# -------------------------------------------------------
	public function isApplicationPlugin() {
		return $this->ops_parsed_is_app_plugin;
	}
	# -------------------------------------------------------
	public function setIsApplicationPlugin($pb_is_app_plugin) {
		$this->ops_parsed_is_app_plugin = $pb_is_app_plugin;
	}
	# -------------------------------------------------------
	public function setModulePath($ps_module_path) {
		$this->ops_parsed_module_path = $ps_module_path;
	}
	# -------------------------------------------------------
	public function getModulePath() {
		if ($this->isApplicationPlugin()) {
			// clean up module path for plugins (has "/controllers" tagged on the end
			return preg_replace('!/controllers$!', '', $this->ops_parsed_module_path);
		}
		return $this->ops_parsed_module_path;
	}
	# -------------------------------------------------------
	public function setController($ps_controller) {
		$this->ops_parsed_controller = $ps_controller;
	}
	# -------------------------------------------------------
	public function getController() {
		return $this->ops_parsed_controller;
	}
	# -------------------------------------------------------
	public function setAction($ps_action) {
		$this->ops_parsed_action = $ps_action;
	}
	# -------------------------------------------------------
	public function getAction() {
		return $this->ops_parsed_action;
	}
	# -------------------------------------------------------
	public function setActionExtra($ps_action_extra) {
		$this->ops_parsed_action_extra = $ps_action_extra;
	}
	# -------------------------------------------------------
	public function getActionExtra() {
		return $this->ops_parsed_action_extra;
	}
	# -------------------------------------------------------
	public function setControllerUrl($ps_url) {
		$this->ops_parsed_controller_url = $ps_url;
	}
	# -------------------------------------------------------
	public function getControllerUrl() {
		return $this->ops_parsed_controller_url;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function getRequestUrl($pb_absolute=false, $normalize=false) {
		$va_url = array();
		if ($vs_tmp = $this->getBaseUrlPath()) {
			$va_url[] = trim($vs_tmp, '/');
		}
		if (!caUseCleanUrls() && ($vs_tmp = $this->getScriptName())) {
			$va_url[] = trim($vs_tmp, '/');
		}
		if ($vs_tmp = $this->getModulePath()) {
			$va_url[] = trim($normalize ? ucfirst($vs_tmp) : $vs_tmp, '/');
		}
		if ($vs_tmp = $this->getController()) {
			$va_url[] = trim($normalize ? ucfirst($vs_tmp) : $vs_tmp, '/');
		}
		if ($vs_tmp = $this->getAction()) {
			$va_url[] = trim($normalize ? ucfirst($vs_tmp) : $vs_tmp, '/');
		}
		if ($vs_tmp = $this->getActionExtra()) {
			$va_url[] = trim($normalize ? ucfirst($vs_tmp) : $vs_tmp, '/');
		}
		
		//foreach($this->opa_params['PATH'] as $vs_param => $vs_value) {
		//	$va_url[] = urlencode($vs_param).'/'.urlencode($vs_value);
		//}
		if (is_array($this->opa_params['GET'])) {
			foreach($this->opa_params['GET'] as $vs_param => $vs_value) {
				$va_url[] = urlencode($vs_param).'/'.urlencode($vs_value);
			}
		}
		if (is_array($this->opa_params['PATH'])) {
			foreach($this->opa_params['PATH'] as $vs_param => $vs_value) {
				$va_url[] = urlencode($vs_param).'/'.urlencode($vs_value);
			}
		}
		
		if ($pb_absolute) {
			// make returned URL absolute
			array_unshift($va_url, $this->config->get('site_host'));
		}
		
		return join('/', $va_url);
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function getCanonicalUrl() {
		$router = new \CA\Controller\Router();
		if($route = $router->dispatch($this)) {
			return caNavUrl($this, $route['to']['module'], $route['to']['controller'], $route['to']['action'], $route['to']['params'], ['absolute' => true]);
		}
		return $this->getRequestUrl(true, true);
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function getRoutingUrl() {
		$url = $this->getFullUrlPath();
		$base_url = $this->getBaseUrlPath();
		$url = preg_replace(("!^".preg_quote($base_url, '!'))."!", '', $url);
		$url = preg_replace("!".$this->getScriptName()."[/]*!", "", $url);
		return $url;
	}
	# --------------------------------------------------------------------------------
	/**
	 * Return HTMLPurifier instance
	 *
	 * @return HTMLPurifier Returns instance
	 */
	static public function getPurifier() {
		if (!RequestHTTP::$html_purifier) { 
			RequestHTTP::$html_purifier = caGetHTMLPurifier(); 
		}
		return RequestHTTP::$html_purifier;
	}
	 # -------------------------------------------------------
	/**
	 * Purify a single request value with HTMLPurifier
	 *
	 * @param string $value
	 * @param bool $legacy Restore every "&amp;" to "&" as before (re-enables escaped character references; only for values compared with data computed that way, such as passwords)
	 * @return string
	 */
	static private function purifyParameterValue($value, bool $legacy=false) : string {
		$value = RequestHTTP::getPurifier()->purify((string)$value);
		return $legacy ? str_replace("&amp;", "&", $value) : caRestoreBareAmpersands($value);
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function parameterExists($pa_name, $ps_http_method=null, $pa_options=array()) {
		return $this->_findParameter($pa_name, $ps_http_method)[0];
	}
	# -------------------------------------------------------
	/**
	 * Find a request parameter and the source it was read from
	 *
	 * @param string|array $pa_name Parameter name, or list of names to try in order
	 * @param string $ps_http_method Source to read (GET, POST, COOKIE, PATH or REQUEST); if omitted, GET, POST, PATH and REQUEST are tried in that order
	 * @return array Value (null if not set) and name of source (null if not set)
	 */
	private function _findParameter($pa_name, $ps_http_method=null) : array {
		if(!is_array($pa_name)) { $pa_name = [$pa_name]; }
		
		$vm_val = $vs_source = null;
		foreach($pa_name as $ps_name) {
			$vs_source = null;
			if (in_array($ps_http_method, array('GET', 'POST', 'COOKIE', 'PATH', 'REQUEST'))) {
				$vm_val = $this->opa_params[$ps_http_method][$ps_name] ?? null;
				$vs_source = $ps_http_method;
			} else {
				// Cookies are only read when explicitly requested: no request parameter is expected from a cookie,
				// and a cookie set by a sibling host would otherwise override every page reading that name
				foreach(array('GET', 'POST', 'PATH', 'REQUEST') as $http_method) {
 					$vm_val = (array_key_exists($http_method, $this->opa_params) && array_key_exists($ps_name, $this->opa_params[$http_method])) ? $this->opa_params[$http_method][$ps_name] : null;
 					if (isset($vm_val)) {
						$vs_source = $http_method;
						break;
					}
				}
			}
			
			if (is_array($vm_val) || (strlen($vm_val) > 0)) { break; } 
		}
		
		return [$vm_val, $vs_source];
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function getParameter($pa_name, $pn_type, $ps_http_method=null, $pa_options=array()) {
		list($vm_val, $vs_source) = $this->_findParameter($pa_name, $ps_http_method);
		if (!isset($vm_val)) { return ""; }
		
		if(!is_array($vm_val)) { $vm_val = str_replace("\0", '', $vm_val); }
		
		// The legacyPurify option keeps the former transformation byte for byte, for values compared
		// with data computed from it (eg. passwords, whose stored hashes were computed on purified input)
		$legacy = (bool)caGetOption('legacyPurify', $pa_options, false);
		
		// PHP has already decoded GET and POST values: only path parameters, taken from the raw
		// request URI, are URL-decoded here (decoding twice altered "%" in data and hid payloads)
		$urldecode = $legacy || ($vs_source === 'PATH');
		
		$purified = false;
		if((caGetOption('purify', $pa_options, true) && $this->config->get('purify_all_text_input')) || caGetOption('forcePurify', $pa_options, false)) {
		    if(is_array($vm_val)) {
		    	$vm_val = array_map(function($v) use ($legacy, $urldecode) { return is_array($v) ? $v : RequestHTTP::purifyParameterValue($urldecode ? rawurldecode($v) : $v, $legacy); }, $vm_val);
		    } else {
		        $vm_val = RequestHTTP::purifyParameterValue($urldecode ? rawurldecode($vm_val) : $vm_val, $legacy);
		    }
		    $purified = true;
		}
		
		if ($vm_val == "") { return ($pn_type == pArray) ? [] : ''; }
		
		switch($pn_type) {
			# -----------------------------------------
			case pInteger:
				if (is_numeric($vm_val)) {
					if ($vm_val == intval($vm_val)) {
						return (int)$vm_val;
					}
				}
				break;
			# -----------------------------------------
			case pFloat:
				if (is_numeric($vm_val)) {
					return (float)$vm_val;
				}
				break;
			# -----------------------------------------
			case pString:
				if (is_string($vm_val)) {
					if(!$purified && $urldecode && caGetOption('urldecode', $pa_options, true)) {
						$vm_val = rawurldecode($vm_val);
					}
					return $vm_val;
				}
				break;
			# -----------------------------------------
			case pArray:
				if (is_array($vm_val)) {
					return $vm_val;
				} elseif(is_string($vm_val) || is_numeric($vm_val)) {
					return [$vm_val];
				}
				break;
			# -----------------------------------------
		}
		
		die(_t("Invalid parameter type %1 for %2 [value was %3]", $pn_type, is_array($pa_name) ? join("; ", $pa_name) : $pa_name, $vm_val));
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function getParameters($pa_http_methods=null) {
		if (!$pa_http_methods) { $pa_http_methods = array('GET', 'POST', 'COOKIE', 'PATH', 'REQUEST'); }
		if($pa_http_methods && !is_array($pa_http_methods)) { $pa_http_methods = array($pa_http_methods); }
		$va_params = array();
		if (!is_array($pa_http_methods)) { $pa_http_methods = array('GET', 'POST', 'COOKIE', 'PATH', 'REQUEST'); }
		foreach($pa_http_methods as $http_method) {
			if (isset($this->opa_params[$http_method]) && is_array($this->opa_params[$http_method])) {
				$va_params = array_merge($va_params, $this->opa_params[$http_method]);
			}
		}
		return $va_params;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	function setParameter($ps_name, $pm_value, $ps_http_method='GET') {
		if (in_array($ps_http_method, array('GET', 'POST', 'COOKIE', 'PATH', 'REQUEST'))) {
			$this->opa_params[$ps_http_method][$ps_name] = $pm_value;
			return true;
		}
		return false;
	}
	# -------------------------------------------------------
	/**
	 * Redirect request to specified controller and action, superceding any content genersted by the original controller and action.
	 *
	 * @param array $components Array with keys for request routing elements: module, controller, action and actionextra (if required)
	 *
	 * @return bool True if redirect is valid
	 */
	function setInternalRedirect(array $components) : bool {
		$app = AppController::getInstance();
		$module = $controller = $action = $action_extra = null;
		foreach($components as $k => $v) {
			switch(strtolower($k)) {
				case 'module':
					if($v === '*') { $v = $this->getModulePath(); }
					$this->setModulePath($module = $v);
					break;
				case 'controller':
					if($v === '*') { $v = $this->getController(); }
					$this->setController($controller = $v);
					break;
				case 'action':
					if($v === '*') { $v = $this->getAction(); }
					$this->setAction($action = $v);
					break;
				case 'actionextra':
					if($v === '*') { $v = $this->getActionExtra(); }
					$this->setActionExtra($action_extra = $v);
					break;
			}
		}
		if(!$controller || !$action) { return false; }
		
		$url = caNavUrl($this, $module, $controller, $action.($action_extra ? '/'.$action_extra : ''));
		$_SERVER['REQUEST_URI'] = $url;
		
		$this->init(['dont_redirect' => true, 'no_authentication' => true]);
		$dispatcher = $app->getDispatcher();
		
		$dispatcher->setRequest($this);
		
		return true;
	}
	# -------------------------------------------------------
 	/**
	 *
	 * Saves changes to user object and sends asynchronous request for search indexing
	 * You should call this at the end of every request to ensure that user and session variables are saved.
	 *
	 * @access public
	 */
	function close() {
		if (is_object($this->user)) {
			$this->user->close();
		}

		if((!defined('__CA_IS_SERVICE_REQUEST__') || !__CA_IS_SERVICE_REQUEST__) && defined('__CA_SITE_HOSTNAME__') && strlen(__CA_SITE_HOSTNAME__) > 0) {			
			$disable_background_processing = $this->getAppConfig()->get(['disable_background_processing']);
			if((__CA_APP_TYPE__ === 'PROVIDENCE') && !$this->getAppConfig()->get('disable_out_of_process_search_indexing') && !$disable_background_processing && $this->getAppConfig()->get('run_search_indexing_queue') ) {
				if(
					!ca_search_indexing_queue::isRunning() 
					&& 
					(
						(isset(SearchIndexer::$queued_entry_count) && (SearchIndexer::$queued_entry_count > 0))
						||
						(ca_search_indexing_queue::hasEntries())
					)
				) {
					\CA\Process\Background::run('searchIndexingQueue');
				}
			}
			
			if(isset(TaskQueue::$tasks_added) && (TaskQueue::$tasks_added > 0) && !$disable_background_processing) {
				\CA\Process\Background::run('taskQueue');
			}
		}
	}
	# ----------------------------------------
    /**
     * 
     * Determines if a user is currently logged in. If a user is logged in you
     * can safely access the user object via the user property. If this returns
     * false, the user property will be unset and any method calls on it will (of course)
     * result in an error.
     *
     * @access public 
     * @return bool True if a user is logged in, false if not.
     */	
	public function isLoggedIn() {
		if (is_object($this->user) && ($this->user->getUserID())) {
			return true;
		} else {
			return false; 
		}
	}
	# ----------------------------------------
    /**
     * 
     * Returns true if the currently logged in user has the specified role. You may specify the
     * role as either an integer role_id, the role name or the role short name.
     *
     * @access public 
     * @return bool True if user has role, false if not.
     */	
	public function hasRole($pm_role) {
		if ($this->isLoggedIn()) {
			return $this->user->hasRole($pm_role);
		}
		return false; 
	}
	# ----------------------------------------
    /**
     * 
     * Returns the user_id of the currently logged in user. This is the integer user_id,
     * *NOT* the user name.
     *
     * @access public 
     * @return integer User_id of currently logged in user or null if user is not logged in.
     */	
	public function getUserID() {
		if ($this->isLoggedIn()) {
			return $this->user->getUserID();
		}
		return null;
	}
	# ----------------------------------------
	# Authentication
	# ----------------------------------------
    /**
     * 
     * Implements standard username/password and IP-address based user authentication. Applications
     * requiring completely custom authentication methods should override this method. However, most of
     * the time if you need custom authentication you can just create a custom user auth handler class ("username/password" authentication).
     *
     * One clean way to extend Auth is create a sub-class whose constructor calls addUserHandler() and delegates
     * everything else to Auth.
     *
     * @access private 
     * @param array of login options (same as the associative option array in the class constructor)
     */	
	public function doAuthentication($pa_options) {	
		global $AUTH_CURRENT_USER_ID;

		$vs_app_name = $this->config->get("app_name");
		$vs_auth_login_url = $this->getBaseUrlPath().'/'.$this->getScriptName().'/'.$this->config->get("auth_login_path");
		
		foreach(array(
			'no_headers', 'dont_redirect_to_login', 'dont_create_new_session', 'dont_redirect_to_welcome',
			'user_name', 'password', 'options', 'noPublicUsers', 'dont_redirect', 'no_headers', 'redirect',
			'allow_external_auth'
		) as $vs_key) {
			if (!isset($pa_options[$vs_key])) { $pa_options[$vs_key] = null; }
		}
		if (!is_array($pa_options["options"])) { $pa_options["options"] = array(); }
		
		if ($pa_options["no_headers"]) {
			$pa_options["dont_redirect_to_login"] = true;
			$pa_options["dont_create_new_session"] = true;
			$pa_options["dont_redirect_to_welcome"] = true;
		}
		
		if ($pa_options["dont_redirect"]) {
			$pa_options["dont_redirect_to_login"] = true;
			$pa_options["dont_redirect_to_welcome"] = true;
		}
		
		$credentials_from_http_auth = false;
		if(isset($_SERVER['PHP_AUTH_USER']) && !$pa_options["user_name"]) {
			$pa_options["user_name"] = $_SERVER['PHP_AUTH_USER'];
			$pa_options["password"] = $_SERVER['PHP_AUTH_PW'];
			$credentials_from_http_auth = true;
		}
		
		$vb_login_successful = false;
		if (!$pa_options["user_name"]) {		// no incoming login
			//
			// is a user already logged in?
			//
			if ($vn_user_id = Session::getVar($vs_app_name."_user_id")) { 				// does session have a user attached to it?
				// user is already logged in

				$this->user = new ca_users($vn_user_id);		// add user object

				if ((!$this->user->isActive()) || ($this->user->numErrors()) || ($pa_options['noPublicUsers'] && $this->user->isPublicUser())) {			// error means user_id in session is invalid
					$vb_login_successful = false;
				} elseif (defined('__CA_IS_SERVICE_REQUEST__') && __CA_IS_SERVICE_REQUEST__ && ((int)Session::getVar($vs_app_name."_user_auth_type") === 2)) {
					// sessions established by IP-based auth may not be used for service requests
					$vb_login_successful = false;
				} else {
					$vb_login_successful = true;
				}
				
				if ($vb_login_successful) {																	// Login was successful
					Session::setVar($vs_app_name."_lastping",time());					// set last time we heard from client in session
					$this->user->setLastPing(time());	
					$AUTH_CURRENT_USER_ID = $vn_user_id;
					//$this->user->close(); ** will be called externally **
					return $vb_login_successful;
				}
			}
			
			if (!$vb_login_successful) {
				$this->user = new ca_users();		// add user object
				$vs_tmp1 = $vs_tmp2 = null;
                if (!AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_USE_ADAPTER_LOGIN_FORM__) || $pa_options['allow_external_auth']) {
                    
                    if (($vn_auth_type = $this->user->authenticate($vs_tmp1, $vs_tmp2, $pa_options["options"]))) {	# error means user_id in session is invalid
                        if (($pa_options['noPublicUsers'] && $this->user->isPublicUser()) || !$this->user->isActive()) {
                            caLogEvent('LOGF', "Failed login for user id '".$vn_user_id."' (".$_SERVER['REQUEST_URI']."); IP=".RequestHTTP::ip()."; user agent='".$_SERVER["HTTP_USER_AGENT"]."'", 'Auth');
                            $vb_login_successful = false;
                        } else {
                            $vb_login_successful = true;
                            $vn_user_id = $this->user->getUserID();
                        }
                    }

                    if (!$vb_login_successful) {																	// throw user to login screen
                        if (!$pa_options["dont_redirect_to_login"]) {
                        	caLogEvent('LOGF', "Failed login with redirect for user id '".$vn_user_id."' (".$_SERVER['REQUEST_URI']."); IP=".RequestHTTP::ip()."; user agent='".$_SERVER["HTTP_USER_AGENT"]."'", 'AUTH');
                            $vs_redirect = $this->getRequestUrl(true);

                            if (strpos($vs_redirect, $this->config->get("auth_login_path") !== -1)) {
                                $vs_redirect = '';
                            } else {
                                $vs_redirect = '?redirect=' . urlencode($vs_redirect);
                            }
                            if ($_REQUEST['local']) { 
                            	$vs_redirect .= ($vs_redirect ? "&" : "?")."local=1";
                            }
                            $this->opo_response->addHeader("Location", $this->getBaseUrlPath().'/'.$this->getScriptName().'/'.$this->config->get("auth_login_path") . $vs_redirect);
                        }
                        return false;
                    }
                } else {
                	// Redirect to external auth?
                	try {
                		if($rc = $this->user->authenticate($vs_tmp1, $vs_tmp2, $pa_options["options"])) {
                			$vn_auth_type = ($rc == 2) ? 2 : 1;
                			$vn_user_id = $this->user->getPrimaryKey();
                			$vb_login_successful = true;
                		}
                	} catch (Exception $e) {
                		caLogEvent('LOGF', "Failed login with exception '".$e->getMessage()." (".$_SERVER['REQUEST_URI']."); IP=".$_SERVER["REMOTE_ADDR"]."; user agent='".$_SERVER["HTTP_USER_AGENT"]."'", 'Auth');
                		$this->opo_response->addHeader("Location", $vs_auth_login_url);
                		return false;
                	}
                }
			}
		} 
		
		//
		// incoming login
		//
		if ($pa_options["user_name"]) {
			$vb_login_successful = false;
			$this->user = new ca_users();

			if (($vn_auth_type = $this->user->authenticate($pa_options["user_name"], $pa_options["password"], $pa_options["options"]))) {	# error means user_id in session is invalid
				if (($pa_options['noPublicUsers'] && $this->user->isPublicUser()) || !$this->user->isActive()) {
					$vb_login_successful = false;
				} else {
					$vb_login_successful = true;
					$vn_user_id = $this->user->getUserID();
				}
			}
		}
	
		//
		// two-factor authentication
		//
		if ($vb_login_successful && UserMFA::isEnabledForUser((int)$this->user->getPrimaryKey())) {
			$user_name = $this->user->get('user_name');
			if ((int)$vn_auth_type === 2) {
				// IP-based logins would skip the second factor entirely
				caLogEvent('LOGF', "Rejected IP-based login for '{$user_name}': two-factor authentication is turned on for this user; IP=".RequestHTTP::ip(), 'Auth');
				$vb_login_successful = false;
			} elseif ($pa_options["user_name"]) {
				// Password was accepted; a second factor is needed. Requests that can't show the
				// verification form (services, HTTP basic auth) can't log in with a password at all.
				if ($credentials_from_http_auth || $pa_options['no_headers'] || (defined('__CA_IS_SERVICE_REQUEST__') && __CA_IS_SERVICE_REQUEST__)) {
					caLogEvent('LOGF', "Rejected password-only login for '{$user_name}': two-factor authentication is turned on for this user; IP=".RequestHTTP::ip(), 'Auth');
					$vb_login_successful = false;
				} else {
					$this->startPendingMFALogin((int)$this->user->getPrimaryKey(), (int)$vn_auth_type, $pa_options);
					$this->user = new ca_users();

					if ($pa_options['dont_redirect']) { return false; }
					$this->opo_response->setRedirect($this->getBaseUrlPath().'/'.$this->getScriptName().'/system/auth/Verify'.(($_REQUEST['local'] ?? null) ? '?local=1' : ''));
					$this->opo_response->sendResponse();
					exit;
				}
			}
			// Otherwise the login came from a single-sign-on adapter, which is responsible for its own multi-factor authentication
		}

		if (!$vb_login_successful) {
			$this->user = new ca_users();															// auth failed
																								// throw user to login screen
			if ($pa_options["user_name"]) {
				caLogEvent('LOGF', "Failed login for '".$pa_options["user_name"]."' (".$_SERVER['REQUEST_URI']."); IP=".RequestHTTP::ip()."; user agent='".$_SERVER["HTTP_USER_AGENT"]."'", 'Auth');
			}
			if (!$pa_options["dont_redirect_to_login"]) {
				$this->opo_response->addHeader("Location", $vs_auth_login_url);
			}
			return false;
		}
		return $this->completeLogin((int)$vn_user_id, (int)$vn_auth_type, $pa_options);
	}
	# ----------------------------------------
	/**
	 * Finish logging in user loaded into $this->user: issue a new session, attach user to it and record the login.
	 * Redirects (and exits) when the "redirect" option is set, or to the welcome page unless the "dont_redirect_to_welcome" option is set.
	 *
	 * @param int $vn_user_id
	 * @param int $vn_auth_type Type of authentication used: 1=username/password; 2=ip-based
	 * @param array $pa_options Options passed to doAuthentication()
	 *
	 * @return bool
	 */
	private function completeLogin(int $vn_user_id, int $vn_auth_type, array $pa_options) : bool {
		global $AUTH_CURRENT_USER_ID;
		$vs_app_name = $this->config->get("app_name");
		$redirect_after_login = null;
		$user_name = ($this->user && $this->user->getUserID()) ? $this->user->get('user_name') : ($pa_options["user_name"] ?? null);
		$msg = "Successful login for '{$user_name}'; IP=".RequestHTTP::ip()."; user agent=".($_SERVER['HTTP_USER_AGENT'] ?? null);
		if($this->user->get("active") == 0) $msg .= "; but user is not active";

		caLogEvent('LOGIN', $msg, 'Auth');	// write logins to text log
		if($this->user->get("active") == 0) return false;

		// Issue a fresh session id on every new login (password, external adapter or IP-based) to prevent session fixation
		if (!defined('__CA_IS_SERVICE_REQUEST__')) { // service need to keep auth tokens around
			$redirect_after_login = Session::getVar('redirect_after_login');
			Session::deleteSession();
		}

		require_once(__CA_LIB_DIR__."/Logging/Eventlog.php");
	    Eventlog::add(['CODE' => 'LOGN', 'MESSAGE' => $msg, 'SOURCE' => 'Auth']);	// Write logins to old table-based event log
	    $this->session_id = Session::init($vs_app_name, isset($pa_options["dont_create_new_session"]) ? $pa_options["dont_create_new_session"] : false);
		
		Session::setVar($vs_app_name."_user_auth_type",$vn_auth_type);				// type of auth used: 1=username/password; 2=ip-base auth
		Session::setVar($vs_app_name."_user_id",$vn_user_id);						// auth succeeded; set user_id in session
		Session::setVar($vs_app_name."_logintime",time());							// also set login time (unix timestamp) in session
		Session::setVar($vs_app_name."_lastping",time());
		
		Session::setVar('redirect_after_login', $redirect_after_login);
		
		$this->user->setVar('last_login', time(), array('volatile' => true));
		$this->user->setLastLogout($this->user->getLastPing(), array('volatile' => true));
		
		$this->user->update();
		
		$AUTH_CURRENT_USER_ID = $vn_user_id;

		if (!empty($pa_options['redirect'])) {
			// redirect to specified URL
			$this->opo_response->setRedirect($pa_options['redirect']);
			$this->opo_response->sendResponse();
			exit;
		}

		if (empty($pa_options["dont_redirect_to_welcome"]) && !AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_USE_ADAPTER_LOGIN_FORM__)) {
			// redirect to "welcome" page
			$this->opo_response->setRedirect($this->getBaseUrlPath().'/'.$this->getScriptName().'/'.$this->config->get("auth_login_welcome_path"));
			$this->opo_response->sendResponse();
			exit;
		}

		return true;
	}
	# ----------------------------------------
	/**
	 * Start two-factor authentication step after a user's password has been accepted. Issues a new session
	 * holding only the pending login; the user is not attached to the session until the second factor is verified.
	 *
	 * @param int $user_id
	 * @param int $auth_type
	 * @param array $options Options passed to doAuthentication()
	 *
	 * @return void
	 */
	private function startPendingMFALogin(int $user_id, int $auth_type, array $options) : void {
		$app_name = $this->config->get("app_name");
		$redirect_after_login = Session::getVar('redirect_after_login');
		$force_user_auth = Session::getVar('forceUserAuth');	// keep SSO bypass, so the verification form uses the same adapter

		Session::deleteSession();
		$this->session_id = Session::init($app_name);

		if ($force_user_auth) { Session::setVar('forceUserAuth', $force_user_auth); }
		Session::setVar("{$app_name}_mfa_pending", [
			'user_id' => $user_id,
			'auth_type' => $auth_type,
			'started' => time(),
			'redirect' => $options['redirect'] ?? null
		]);
		Session::setVar('redirect_after_login', $redirect_after_login);

		caLogEvent('LOGIN', "Password accepted for user_id={$user_id}; waiting for two-factor authentication; IP=".RequestHTTP::ip(), 'Auth');
	}
	# ----------------------------------------
	/**
	 * Return login waiting for two-factor authentication in the current session, if any. Pending logins expire
	 * after mfa_pending_login_timeout seconds (set in authentication.conf; default is 300).
	 *
	 * @return array|null Array with keys user_id, auth_type, started and redirect; null if there is no pending login
	 */
	public function getPendingMFALogin() : ?array {
		$app_name = $this->config->get("app_name");
		$pending = Session::getVar("{$app_name}_mfa_pending");
		if (!is_array($pending) || ((int)($pending['user_id'] ?? 0) <= 0)) { return null; }

		$timeout = (int)Configuration::load('authentication.conf')->get('mfa_pending_login_timeout');
		if ($timeout <= 0) { $timeout = 300; }
		if ((time() - (int)$pending['started']) > $timeout) {
			$this->cancelPendingMFALogin();
			return null;
		}
		return $pending;
	}
	# ----------------------------------------
	/**
	 * Check second factor for the pending login in the current session and, if it is valid, finish logging in.
	 * On success the user is redirected (and execution ends) as for a regular login, unless no redirect applies.
	 *
	 * @param string $code Passcode from authenticator app, or recovery code
	 *
	 * @return string One of the UserMFA::RESULT_* constants
	 */
	public function completePendingMFALogin(string $code) : string {
		if (!($pending = $this->getPendingMFALogin())) { return UserMFA::RESULT_NOT_ENABLED; }

		$user_id = (int)$pending['user_id'];
		$result = UserMFA::verify($user_id, $code);
		if ($result === UserMFA::RESULT_RATE_LIMITED) { $this->cancelPendingMFALogin(); }
		if ($result !== UserMFA::RESULT_OK) { return $result; }

		$this->cancelPendingMFALogin();

		// User may have been deactivated since entering their password
		$this->user = new ca_users($user_id);
		if (!$this->user->getPrimaryKey() || !$this->user->isActive() || $this->user->isPublicUser()) {
			$this->user = new ca_users();
			return UserMFA::RESULT_INVALID;
		}

		$this->completeLogin($user_id, (int)$pending['auth_type'], ['redirect' => $pending['redirect'] ?? null]);
		return UserMFA::RESULT_OK;
	}
	# ----------------------------------------
	/**
	 * Remove pending two-factor login from current session
	 *
	 * @return void
	 */
	public function cancelPendingMFALogin() : void {
		Session::delete($this->config->get("app_name")."_mfa_pending");
	}
	# ----------------------------------------
	/**
	 * Returns the IP address of the remote client
	 *
	 * @access public
	 * @return (string) - the IP address of the remote client
	 */
	public function getClientIP() {
		return self::ip();
	}
	# ----------------------------------------
	public function deauthenticate() {
		$app_name = $this->config->get("app_name");
    
        AuthenticationManager::deauthenticate();
		$this->cancelPendingMFALogin();
		if ($this->isLoggedIn()) {
			Session::setVar("{$app_name}_user_id", '');
			//Session::deleteSession();
			$this->user = null;
		}
	}
	# ----------------------------------------
	/**
	 * Returns true if this request is an attempt to authenticate via the web service API
	 * (in this case access control measures should be disabled)
	 *
	 * @return boolean
	 * @access public
	 */
	public function isServiceAuthRequest() : bool {
		if(defined('__CA_IS_SERVICE_REQUEST__') && __CA_IS_SERVICE_REQUEST__) { return true; }
		if($this->getParameter('method', pString) == 'auth') {
			return true;
		}

		if($this->getParameter("method",pString) == 'getUserID') {
			return true;
		}
		
		$action = explode("#",$_SERVER["HTTP_SOAPACTION"]); // I hope this is set no matter what Soap client you use :-)

		if(strlen($action[1])>0 && trim(str_replace('"',"",$action[1])) == 'auth'){
			return true;
		}

		if(strlen($action[1])>0 && trim(str_replace('"',"",$action[1])) == 'getUserID'){
			return true;
		}
		
		return false;
	}
	# ----------------------------------------
	/**
	 * Returns a unique key identifying this request for caching purposes
	 *
	 * @return string
	 */
	public function getHash() {
		$params = $this->getParameters(['POST', 'GET', 'REQUEST', 'PATH']);
		unset($params['noCache']);
		
		if(is_array($omit_vars = $this->config->getList('content_cache_omit_parameters'))) {
			foreach($omit_vars as $ov) {
				unset($params[$ov]);
			}
		}
		
		ksort($params);
	
		$path_elements = [$this->getModulePath(), $this->getController(), $this->getAction(), $this->getActionExtra()];
		
		$data = [
			$this->getRequestMethod(),
			http_build_query($params),
			$this->getScriptName(),
			join('/', $path_elements),
			$this->getRawPostData(),
			($this->isLoggedIn() ? $this->getUserID() : '')
		];
		return md5(
			serialize(join('|', $data))
		);
	}
	# ----------------------------------------
	/**
	 * Return IP address for current requestor
	 *
	 * Headers listed in the "request_ip_headers" app.conf directive (Eg. X-Forwarded-For) are only used when the request
	 * arrives directly from a proxy listed in "request_ip_trusted_proxies". Otherwise clients could claim any address
	 * by sending the header themselves. Header values may be a comma-separated chain of addresses (one per proxy hop);
	 * the right-most address not belonging to a trusted proxy is used, as entries to the left of it are client-supplied.
	 *
	 * @return string|null
	 */
	static public function ip() {
		$remote_ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
		if(!filter_var($remote_ip, FILTER_VALIDATE_IP)) { return null; }

		$config = Configuration::load();
		$headers = $config->getList('request_ip_headers');
		$trusted_proxies = $config->getList('request_ip_trusted_proxies');
		if(!is_array($headers) || !sizeof($headers) || !is_array($trusted_proxies) || !sizeof($trusted_proxies)) { return $remote_ip; }
		if(!self::ipIsInRanges($remote_ip, $trusted_proxies)) { return $remote_ip; }

		foreach($headers as $h) {
			if (!isset($_SERVER[$h]) || !strlen(trim((string)$_SERVER[$h]))) { continue; }

			$chain = array_map('trim', explode(',', (string)$_SERVER[$h]));
			$candidate = null;
			for($i = sizeof($chain) - 1; $i >= 0; $i--) {
				if (!filter_var($chain[$i], FILTER_VALIDATE_IP)) { break; }	// malformed entry; don't trust anything to the left of it
				$candidate = $chain[$i];
				if (!self::ipIsInRanges($candidate, $trusted_proxies)) { return $candidate; }
			}
			// Every address in the chain is a trusted proxy; use the left-most valid one
			if ($candidate) { return $candidate; }
		}
		return $remote_ip;
	}
	# ----------------------------------------
	/**
	 * Check if an IP address falls within any of a list of addresses or CIDR ranges (Eg. 10.0.0.0/8, 2001:db8::/32).
	 *
	 * @param string $ip
	 * @param array $ranges
	 *
	 * @return bool
	 */
	static public function ipIsInRanges(string $ip, array $ranges) : bool {
		if (($ip_bin = @inet_pton($ip)) === false) { return false; }
		foreach($ranges as $range) {
			$range = trim((string)$range);
			$bits = null;
			if (strpos($range, '/') !== false) {
				list($range, $bits) = explode('/', $range, 2);
				if (!ctype_digit($bits)) { continue; }
				$bits = (int)$bits;
			}
			if ((($range_bin = @inet_pton($range)) === false) || (strlen($range_bin) !== strlen($ip_bin))) { continue; }
			if (is_null($bits)) {
				if ($range_bin === $ip_bin) { return true; }
				continue;
			}
			if ($bits > (strlen($ip_bin) * 8)) { continue; }

			$full_bytes = intdiv($bits, 8);
			if (substr($ip_bin, 0, $full_bytes) !== substr($range_bin, 0, $full_bytes)) { continue; }
			if ($rem = $bits % 8) {
				$mask = (0xff << (8 - $rem)) & 0xff;
				if ((ord($ip_bin[$full_bytes]) & $mask) !== (ord($range_bin[$full_bytes]) & $mask)) { continue; }
			}
			return true;
		}
		return false;
	}
	# ----------------------------------------
}
