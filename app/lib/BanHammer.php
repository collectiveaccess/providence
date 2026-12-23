<?php
/* ----------------------------------------------------------------------
 * app/lib/BanHammer.php : 
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2019-2026 Whirl-i-Gig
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
class BanHammer {
	# ------------------------------------------------------
	/**
	 *
	 */
	static $plugin_names = null;
	
	/**
	 *
	 */
	static $config = null;
	
	# ------------------------------------------------------
	/**
	 *
	 */
	static public function init() {
		if(!self::$config) { self::$config = Configuration::load('ban_hammer.conf'); }
		return true;
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	static public function getPluginNames() {
		if (is_array(self::$plugin_names)) { return self::$plugin_names; }
	
		self::$plugin_names = [];
		$dir = opendir($p =__CA_LIB_DIR__.'/Plugins/BanHammer');
		if (!$dir) { throw new ApplicationException(_t('Cannot open BanHammer plugin directory %1', p)); }

		while (($plugin = readdir($dir)) !== false) {
			if ($plugin == "BaseBanHammerPlugin.php") { continue; }
			if (preg_match("/^([A-Za-z_]+[A-Za-z0-9_]*).php$/", $plugin, $m)) {
				$n = $m[1];
				require_once("{$p}/{$plugin}");
				$classname = "WLPlugBanHammer{$n}";
				self::$plugin_names[$classname::$priority][] = $n;
			}
		}
	
		ksort(self::$plugin_names);
		self::$plugin_names = array_reduce(self::$plugin_names, function($c,$v) { return array_merge($c, array_values($v)); }, []);
	
		return self::$plugin_names;
	}
	# ------------------------------------------------------
	/**
	 *
	 * @return bool Refuse connection?
	 */
	static public function verdict($request, $options=null) {
		self::init();
		
		$module = $request ? $request->getModulePath() : null;
		$controller = $request ? $request->getController() : null;
		$action = $request ? $request->getAction() : null;
		
		$exclude = BanHammer::$config->get('exclude');
		$k = ($module ? "{$module}/" : "").$controller;
		
		if(is_array($exclude) && isset($exclude[$k])) {
			if(
				(is_array($exclude[$k]) && in_array($action, $exclude[$k]))
				||
				($exclude[$k] == '*')
				||
				($exclude[$k] == $action)
			) {
				return true;
			}
		}
		
		if($request && $request->isLoggedIn()) { return true; }
		if (!self::$config->get('enabled')) { return true; }
		$bypass_params = self::$config->getAssoc('bypass_parameters');
		if(is_array($bypass_params) && sizeof($bypass_params)) {
			foreach($bypass_params as $p => $v) {
				if(!is_array($v)) { $v = [$v]; };
				$v = array_filter($v, 'strlen');
				if(in_array($request->getParameter($p, pString), $v, true)) {
					ca_ip_whitelist::whitelist($request, self::$config->get('bypass_parameters_whitelist_ttl') ?? 3600);
					return true;
				}
			}
		}
		if (ca_ip_whitelist::isWhitelisted($options)) { return true; }
		if (ca_ip_bans::isBanned($request) !== false) { return false; }
		
		$use_plugin = caGetOption('usePlugin', $options, null);
		
		if ((strtolower($module) === 'system') && (strtolower($controller) === 'error')) { return true; }
		if (($module === '') && (strtolower($controller) === 'media')) { return true; }
		if ($request->isAjax()) { return true; }
		
		$plugin_names = self::getPluginNames();
		
		$mode = strtolower(self::$config->get('evaluation_mode'));
		if (!in_array($mode, ['absolute', 'average'])) { $mode = 'absolute'; }
		$threshold = (float)(self::$config->get('threshold'));
		if (($threshold < 0) || ($threshold > 1)) { $threshold = 1.0; }
		
		$non_zero_acc = 0;
		$non_zero_count = 0;
		$max_ttl = null;
		$should_ban_ip = false;
		$non_zero_plugins = [];
		foreach($plugin_names as $p) {
			$classname = "WLPlugBanHammer{$p}";
			if(!$use_plugin && $classname::isPartial()) { continue; }	// skip partial ban plugins here - are invoked specifically 
			if($use_plugin && ($use_plugin !== $p)) { continue; }
			$prob = $classname::evaluate($request, $options);
			
			if ($prob >= $threshold) { 
				if ($classname::shouldBanIP()) {
					ca_ip_bans::ban($request, ($prob > 1) ? null : $classname::banTTL(), $p, $classname::getDetails());	
				}
				return false; 
			}
			
			if ($prob > 0) { 
				$non_zero_acc += $prob; 
				$non_zero_count++; 
				if (($ttl = $classname::banTTL()) && ($ttl > $max_ttl)) { $max_ttl = $ttl; }
				if ($classname::shouldBanIP()) { $should_ban_ip = true; }
				$non_zero_plugins[] = $p;
			}
		}
		
		if (($mode == 'average') && (((float)$non_zero_acc/(float)$non_zero_count) >= $threshold)) { 
			if ($should_ban_ip) {
				ca_ip_bans::ban($request, $max_ttl, join(';', $non_zero_plugins), $classname::getDetails());
			}
			return false; 
		}
		
		return true;
	}
	# ------------------------------------------------------
}
