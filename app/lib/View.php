<?php
/** ---------------------------------------------------------------------
 * app/lib/View.php : 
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
require_once(__CA_LIB_DIR__."/BaseObject.php");
 
class View extends BaseObject {
	# -------------------------------------------------------
	private $opa_view_paths;
	
	private $opa_view_vars;
	private $opo_request;
	private $opo_appconfig;
	
	private $ops_character_encoding;
	
	private $ops_last_render = null;
	
	# -------------------------------------------------------
	/**
	 *
	 */
	public function __construct($request, $path=null, $character_encoding='UTF8', $options=null) {
		parent::__construct();
		
		$this->opo_request = $request;
		$this->opa_view_paths = [];
		$this->opa_view_vars = [];
		
		$this->opo_appconfig = Configuration::load();
		
		$this->ops_character_encoding = $character_encoding;
		
		if (!$path) { $path = []; }
		$this->setViewPath($path, $options);
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function __get($key) {
		switch($key) {
			case 'request':
				return $this->opo_request;
				break;
			case 'appconfig':
				return $this->opo_appconfig;
				break;
			default:
				return $this->{$key};
				break;
		}
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function setRequest(&$request) {
		$this->opo_request = $request;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function setViewPath($path, $options=null) {
		if (!is_array($path)) { 
			$path = [$path];
		}
		foreach($path as $p) {
			// Preserve any path suffix after "views"
			// Eg. if path is /web/myinstall/themes/mytheme/views/bundles then we want to retain "/bundles" on the default path
			$suffix_bits = [];
			$tmp = array_reverse(explode("/", $p));
			foreach($tmp as $path_element) {
				if ($path_element == 'views') { break; }
				array_push($suffix_bits, $path_element);
			}
			if ($suffix = join("/", array_reverse($suffix_bits))) { $suffix = '/'.$suffix; break;}
		}
		if (caGetOption('allowThemeInheritance', $options, true)) {
			if(file_exists(__CA_THEME_DIR__.'/conf/app.conf')) {
				$o_config = Configuration::load(__CA_THEME_DIR__.'/conf/app.conf');
				$i=0;
				while($inherit_from_theme = trim(trim($o_config->get(['inheritFrom', 'inherit_from'])), "/")) {
					$i++;
					$inherited_theme_path = __CA_THEMES_DIR__."/{$inherit_from_theme}/views{$suffix}";
					if (!in_array($inherited_theme_path, $path) && !in_array($inherited_theme_path.'/', $path)) {
						array_unshift($path, $inherited_theme_path);
					}
					if(!file_exists(__CA_THEMES_DIR__."/{$inherit_from_theme}/conf/app.conf")) { break; }
					$o_config = Configuration::load(__CA_THEMES_DIR__."/{$inherit_from_theme}/conf/app.conf", false, false, true);
					if ($i > 10) {break;} // max 10 levels
				}
			}
		}
		if (caGetOption('includeDefaultThemePath', $options, true)) {
				$default_theme_path = $this->opo_request ? $this->opo_request->getDefaultThemeDirectoryPath().'/views'.$suffix : __CA_THEME_DIR__."/default/views{$suffix}";
				if (!in_array($default_theme_path, $path) && !in_array($default_theme_path.'/', $path)) {
					array_unshift($path, $default_theme_path);
			}
		}
		$this->opa_view_paths = $path;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function addViewPath($path) {
		if (is_array($path)) {
			foreach($path as $path) {
				$this->opa_view_paths[] = $path;
			}
		} else {
			$this->opa_view_paths[] = $path;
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
	public function setVar($key, $value) {
		$this->opa_view_vars[$key] = $value;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function getVar($key) {
		return isset($this->opa_view_vars[$key]) ? $this->opa_view_vars[$key] : null;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function getAllVars() {
		return $this->opa_view_vars;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function assignVars($values) {
		foreach($values as $key => $value) {
			$this->opa_view_vars[$key] = $value;
		}
	}
	# -------------------------------------------------------
	/**
	 * Checks if the specified view exists in any of the configured view paths
	 *
	 * @param string $filename Filename of view
	 * @param boolean - return true if view exists, false if not
	 */ 
	public function viewExists($filename) {
		foreach(array_reverse($this->opa_view_paths) as $path) {
			if (file_exists($path.'/'.$filename)) {
				return true;
			}
		}
		return false;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function isCompiled($filepath) {
		global $g_ui_locale;
		$compiled_path = __CA_TEMP_DIR__."/caCompiledView".md5($filepath.$g_ui_locale);
		if (!file_exists($compiled_path)) { return false; }
		if (filesize($compiled_path) === 0) { return false; }
		
		// Check if template change date is newer than compiled
		$view_stat = @stat($filepath);
		$compiled_stat = @stat($compiled_path);
		if ($view_stat['mtime'] > $compiled_stat['mtime']) { return false; }
		return $compiled_path;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function compile($filepath, $force_recompile=false, $options=null) {
		global $g_ui_locale;
		if (!$force_recompile && ($compiled_path = $this->isCompiled($filepath))) { 
			$tags = json_decode(file_get_contents($compiled_path), true);
			if (is_array($tags)) { return $tags; }
		}
		
		$string = caGetOption('string', $options, false);
		
		$buf = $this->_render($filepath);
		
		$compiled_path = __CA_TEMP_DIR__."/caCompiledView".md5($filepath.$g_ui_locale);
		preg_match_all("!(?<=\{\{\{)(?s)(.*?)(?=\}\}\})!", $buf, $matches);
		
		$tags = $matches[1];
		
		$raw_buf = $string ? $filepath : file_get_contents($filepath);
		preg_match_all("!(?<=\{\{\{)(?s)(.*?)(?=\}\}\})!", $raw_buf, $matches);
		
		// We can cache tenplates that have embedded PHP in tags
		$cant_cache = false;
		foreach($matches[1] as $vn_i => $potential_tag) {
			if (
				(strpos($potential_tag, "<?php") !== false) 
				|| 
				((strpos($potential_tag, "<?=") !== false) && (strpos($potential_tag, "<?= _t") === false))
			) { 
				$cant_cache = true;
				break;
			}
		}
		$tags = array_merge($tags, $matches[1]);
		$tags = array_unique($tags);
		
		if (!is_array($tags)) { $tags = []; }
		if($cant_cache && defined("__CA_DEBUG_VIEWS__") && __CA_DEBUG_VIEWS__) { 
			if($log = caGetLogger()) { $log->logWarn(_t("Cannot cache tag list for view %1 because some tags include embedded PHP", $filepath)); }
		}
		if(!$cant_cache && ($encoded_tags = json_encode($tags))) {
			@file_put_contents($compiled_path, $encoded_tags);
		} else {
			@unlink($compiled_path);
		}
		return $tags;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function getTagList($filename, $options=null) {
		global $g_ui_locale;
		
		$vb_output = false;
		
		$tags = null;
		if (caGetOption('string', $options, false)) {
		    $tags = $this->compile($filename, false, $options);
		} else {
            foreach(array_reverse($this->opa_view_paths) as $path) {
                if (file_exists($path.'/'.$filename.".".$g_ui_locale)) {
                    // if a l10ed view is at same path than normal but having the locale as last extension, display it (eg. splash_intro_text_html.php.fr_FR)
                    $tags = $this->compile($path.'/'.$filename.".".$g_ui_locale, false, $options);
                    break;
                }
                elseif (file_exists($path.'/'.$filename)) {
                    // if no l10ed version of the view, render the default one which has no locale as last extension (eg. splash_intro_text_html.php)
                    $tags = $this->compile($path.'/'.$filename, false, $options);
                    break;
                } elseif (file_exists($filename)) {
                    $tags = $this->compile($filename, false, $options);
                    break;
                }
            }
        }
		return $tags;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function clearViewTagsVars($filename) {
		$tags = $this->getTagList($filename);
		
		foreach($tags as $tag) {
			unset($this->opa_view_vars[$tag]);
		}
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function render($filename, $dont_do_var_replacement=false, $options=null) {
		global $g_ui_locale;
		$this->ops_last_render = null;
		$vb_output = false;
		$buf = $path = null;
		if (caGetOption('string', $options, false)) {
			$buf = $filename;
			$vb_output = true;
		} elseif (($filename[0] == '/') || (preg_match("!^[A-Za-z]{1}:!", $filename))) { 	// absolute path
			$buf = $this->_render($filename);
			$vb_output = true;
		} else {
			foreach(array_reverse($this->opa_view_paths) as $path) {
				if (file_exists($path.'/'.$filename.".".$g_ui_locale)) {
					// if a l10ed view is at same path than normal but having the locale as last extension, display it (eg. splash_intro_text_html.php.fr_FR)
					$buf = $this->_render($path.'/'.$filename.".".$g_ui_locale);
					$vb_output = true;
					break;
				}
				elseif (file_exists($path.'/'.$filename)) {
					// if no l10ed version of the view, render the default one which has no locale as last extension (eg. splash_intro_text_html.php)
					$buf = $this->_render($path.'/'.$filename);
					$vb_output = true;
					break;
				}
			}
			if (!$vb_output) {
				$this->postError(2400, _t("View %1 was not found", $filename), "View->render()");
			}
		}
		if (!$dont_do_var_replacement && $vb_output) {
			$compile = $this->compile(($path ? "{$path}/" : "").$filename, false, $options);
			
			$vars = $this->getAllVars();
			foreach($compile as $var) {
				$val = isset($vars[$var]) ? $vars[$var] : '';
				$vn_count = 0;
				$buf = str_replace('{{{'.$var.'}}}', $val, $buf, $vn_count);				
			}
			
			// Replace ~~~xxx~~~ tags with view vars
			foreach($vars as $var => $val) {
				if(preg_match("!~~~[A-Za-z0-9_]+~~~$!", $var)) {
					$buf = str_replace($var, $val, $buf);	
				}
			}
		}
		
		return $buf;
	}
	# -------------------------------------------------------
	/**
	 * Render view variable as JSON. Variable used can by set using the 'var' option. If not set 
	 * the "data" variable is used.
	 *
	 * @param array $options Options include:
	 *		var = Name of view variable to render. [Default is "data"]
	 *
	 * @string JSON output
	 */
	public function renderAsJSON(?array $options=null) {
		$var = caGetOption('var', $options, 'data');
		return json_encode($this->getVar($var));
	}
	# -------------------------------------------------------
	/**
	 * Render view variable as text. Variable used can by set using the 'var' option. If not set 
	 * the "data" variable is used.
	 *
	 * @param array $options Options include:
	 *		var = Name of view variable to render. [Default is "data"]
	 *
	 * @string Text output
	 */
	public function renderAsText(?array $options=null) {
		$var = caGetOption('var', $options, 'data');
		return $this->getVar($var);
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	private function _render($filename) {
		if ($this->ops_last_render) { return $this->ops_last_render; }
		if (!file_exists($filename)) { return null; }
		ob_start();
		
		require($filename);
			
		return $this->ops_last_render = ob_get_clean();
	}
	# -------------------------------------------------------
	# Character encodings
	# -------------------------------------------------------
	/**
	 *
	 */
	public function setEncoding($character_encoding) {
		$this->ops_character_encoding = $character_encoding;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function getEncoding($character_encoding) {
		return $this->ops_character_encoding;
	}
	# -------------------------------------------------------
	# Utils
	# -------------------------------------------------------
	/**
	 *
	 */
	public function escape($text) {
		return htmlspecialchars($text, ENT_QUOTES, $this->ops_character_encoding, false);
	}
	# -------------------------------------------------------
}
