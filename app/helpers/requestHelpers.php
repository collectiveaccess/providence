<?php
/* ----------------------------------------------------------------------
 * app/helpers/requestHelpers.php : utility functions for handling incoming requests
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2010-2018 Whirl-i-Gig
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
 	
 # --------------------------------------------------------------------------------------------
 /**
  * Returns theme for user agent of current request using supplied user agent ("device") mappings
  *
  * @param array $pa_theme_device_mappings Array of mappings; keys are Perl-compatible regexes to be applied to the user agent; values are the names of themes to do upon a regex match; the theme assigned to the special _default_ key is used if there are no matches
  * @return string Name of theme to use. If there are no matches and there is no _default_ value set in the mappings, then the string "default" will be returned. (It is assumed there is always a theme named "default" available.)
  */
function caGetPreferredThemeForCurrentDevice($pa_theme_device_mappings) {
    if(isset($_GET['current_theme'])){
        $vs_theme = preg_replace("![^A-Za-z0-9\-\_]+!", "", $_GET['current_theme']);
        setcookie('current_theme', $vs_theme);
    } elseif(isset($_COOKIE['current_theme'])) {
        $vs_theme = $_COOKIE['current_theme'];
    }
    
    if(isset($vs_theme) && defined("__CA_THEMES_DIR__") && file_exists(__CA_THEMES_DIR__.'/'.$vs_theme)){
        return $vs_theme;
    }
    $vs_default_theme = 'default';
    if (is_array($pa_theme_device_mappings)) {
        foreach($pa_theme_device_mappings as $vs_user_agent_regex => $vs_theme) {
            if ($vs_user_agent_regex === '_default_') {
                $vs_default_theme = $vs_theme; 
                continue;
            }
            if (preg_match('!'.$vs_user_agent_regex.'!i', $_SERVER['HTTP_USER_AGENT'])) {
                return $vs_theme;
            }
        }
    }

    return $vs_default_theme;
}
# --------------------------------------------------------------------------------------------
 /**
  * Return true if user agent of current request appears to be Mobile (Eg. iPhone) 
  *
  * @return bool
  */
function caDeviceIsMobile() {
	if (preg_match('!iPhone!i', $_SERVER['HTTP_USER_AGENT'])) {
		return true;
	}
			
	return false;
}
# --------------------------------------------------------------------------------------------
 /**
  * Return true if user agent of current request appears to be a GoogleCloud health check
  *
  * @return bool
  */
function caRequestIsHealthCheck() {
	if (!empty($_SERVER['HTTP_USER_AGENT']) && preg_match('!GoogleHC!i', $_SERVER['HTTP_USER_AGENT'])) {
		return true;
	}
			
	return false;
}
# --------------------------------------------------------------------------------------------
 /**
  * Return true if system is configured to use identifers (idno's) rather than internal numeric CA primary keys
  * in urls when referring to a specific record
  *
  * @return bool
  */
function caUseIdentifiersInUrls() {
	$o_config = Configuration::load();
	return (bool)$o_config->get('use_identifiers_in_urls');
}
# --------------------------------------------------------------------------------------------
 /**
  * Return true if system is configured to alternate identifers (a metadata element) rather than internal numeric CA primary keys
  * in urls when referring to a specific record
  *
  * @return bool
  */
function caUseAltIdentifierInUrls($ps_table) {
	$o_config = Configuration::load();
	return (bool)$o_config->get('use_alternate_identifiers_in_urls_for_'.$ps_table) ? $o_config->get('use_alternate_identifiers_in_urls_for_'.$ps_table) : false;
}
# --------------------------------------------------------------------------------------------
 /**
  * 
  *
  * @return string
  */
function caUrlNameToTable($ps_name) {
	$va_url_names_to_tables = array(
		'objects' 		=> 'ca_objects',
		'entities' 		=> 'ca_entities',
		'places' 		=> 'ca_places',
		'occurrences' 	=> 'ca_occurrences',
		'collections' 	=> 'ca_collections'
	);
	
	return isset($va_url_names_to_tables[$ps_name]) ? $va_url_names_to_tables[$ps_name] : null;
}
# --------------------------------------------------------------------------------------------
 /**
  * Check if composer-managed vendor libraries are installed
  *
  * @return bool
  */
function caCheckVendorLibraries() {
	if (!file_exists(__CA_BASE_DIR__."/vendor/autoload.php")) {
		if (((int)$_REQUEST['updateVendor'] === 1) && (defined('__CA_ALLOW_AUTOMATIC_UPDATE_OF_VENDOR_DIR__') && __CA_ALLOW_AUTOMATIC_UPDATE_OF_VENDOR_DIR__)) {
			if (sizeof($errors = caInstallVendorLibraries())) {
				$opa_error_messages = ["Automatic installation of the required vendor libraries failed: ".join("; ", $errors)];
				require_once(__CA_THEME_DIR__."/views/system/configuration_error_html.php");
				exit;
			}
		} else {
			if (defined('__CA_ALLOW_AUTOMATIC_UPDATE_OF_VENDOR_DIR__') && __CA_ALLOW_AUTOMATIC_UPDATE_OF_VENDOR_DIR__) {
				$opa_error_messages = ["Your installation is missing required vendor libraries. This is normal if you have just installed from a Git branch. <a href='index.php?updateVendor=1'><strong>Click here</strong></a> to automatically load the required libraries, or see the <a href=\"http://docs.collectiveaccess.org/wiki/Installing_Vendor_Libraries\">wiki</a> for instructions on installing the required libraries manually. <strong>NOTE: Installation may take some time.</strong>"];
			} else {
				$opa_error_messages = ["Your installation is missing required vendor libraries. This is normal if you have just installed from a Git branch. See the <a href=\"http://docs.collectiveaccess.org/wiki/Installing_Vendor_Libraries\">wiki</a> for instructions on installing the required libraries manually."];
			}
			require_once(__CA_THEME_DIR__."/views/system/configuration_error_html.php");
			exit;
		}
	}
	return true;
}
# --------------------------------------------------------------------------------------------
 /**
  * Install composer-managed vendor libraries if neccessary
  *
  * @return array
  */
function caInstallVendorLibraries() {
	$errors = [];
	if (!file_exists(__CA_BASE_DIR__."/vendor/autoload.php")) {
		if (!file_exists(__CA_BASE_DIR__."/vendor")) { 
			if (!(@mkdir(__CA_BASE_DIR__."/vendor")) || !file_exists(__CA_BASE_DIR__."/vendor")) {
				return ["Could not create the vendor directory. Make sure ".__CA_BASE_DIR__." is writable or create the directory manually and make sure it is writeable by the user which runs the webserver."];
			}
		}
		if (!is_writable(__CA_BASE_DIR__."/vendor")) { 
			return ["The vendor directory is not writable. Please change the permissions of ".__CA_BASE_DIR__."/vendor and enable the user which runs the webserver to write to this directory."];
		}
		if (!copy(__CA_BASE_DIR__.'/support/scripts/install_composer.sh.txt', __CA_TEMP_DIR__.'/install_composer.sh')) {
			return ["Could not copy composer installer to ".__CA_TEMP_DIR__."."];
		}
		$output = [];
		putenv("COLLECTIVEACCESS_HOME=".__CA_BASE_DIR__);
		
		if(function_exists("caExec")) {
			caExec('sh '.__CA_TEMP_DIR__.'/install_composer.sh 2>&1', $output, $ret);
		} else {
			exec('sh '.__CA_TEMP_DIR__.'/install_composer.sh 2>&1', $output, $ret);
		}
		if ($ret > 0) {
			return ["Composer installation failed: ".join("; ", $output)];
		}
		
		$output = [];
		putenv("COMPOSER_HOME=".__CA_TEMP_DIR__);
		chdir(__CA_BASE_DIR__);
		
		if(function_exists("caExec")) {
			caExec("php ".__CA_TEMP_DIR__.'/composer.phar -n install 2>&1', $output, $ret);
		} else {
			exec("php ".__CA_TEMP_DIR__.'/composer.phar -n install 2>&1', $output, $ret);
		}
		if ($ret > 0) {
			return ["Library installation failed: ".join("; ", $output)];
		}
		
		unlink(__CA_TEMP_DIR__.'/composer.phar');
		unlink(__CA_TEMP_DIR__.'/install_composer.sh');
		return [];
	}
	
	return $errors;
}
# --------------------------------------------------------------------------------------------
 /**
  * 
  */
function caEmitHeaders($response) {
	$header_conf = Configuration::load('headers.conf');
	$groups = $header_conf->getAssocKeys();
	if(is_array($groups)) {
		foreach($groups as $g) {
			if (is_array($header_group = $header_conf->getAssoc($g))) {
				foreach($header_group as $h => $v) {
					if(is_array($v)) {
						foreach($v as $vv) {
							$response->addHeader($h, $vv);
						}
					} else {
						$response->addHeader($h, $v);
					}
				}
			}
		}
		return true;
	}
	return false;
}
# ---------------------------------------------------------------------------------------------
/**
 *
 * @throws CaptchaException
 */
function caVerifyCaptcha(string $captcha) : bool {
	if(!$captcha){
		throw new CaptchaException(_t("Please complete the captcha"));
	} else {
		$req = curl_init();
		curl_setopt($req, CURLOPT_URL, 'https://www.google.com/recaptcha/api/siteverify');
		curl_setopt($req, CURLOPT_HEADER, 0);
		curl_setopt($req, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($req, CURLOPT_POST, 1);
		$req_params = ['secret'=>__CA_GOOGLE_RECAPTCHA_SECRET_KEY__, 'response'=>$captcha];
		curl_setopt($req, CURLOPT_POSTFIELDS, $req_params);
		$captcha_resp = curl_exec($req);
		$captcha_json = json_decode($captcha_resp, true);
		if(!($captcha_json['success'] ?? false)){
			throw new CaptchaException(_t("Your Captcha was rejected, please try again"));
		}
	}
	
	return true;
}
# -------------------------------------------------------
/**
 * Check that the request was posted with a valid CSRF token. Actions that change data
 * are only performed when this returns true; a notification is added otherwise.
 *
 * @return bool
 */
function caValidatePostedCSRFToken(?RequestHTTP $request=null, ?NotificationManager $notification=null) : bool {
	global $g_request;
	if(!$request) { $request = $g_request; }
	if(!$request) { return false; }
	// Only accept a token sent in the request body: the action must be a POST. The format check
	// also prevents caValidateCSRFToken() from falling back to a token passed in the URL.
	$token = $request->getParameter('csrfToken', pString, 'POST', ['purify' => false]);
	if (!is_string($token) || !preg_match('!^[0-9a-f]{32,128}$!D', $token) || !caValidateCSRFToken($request, $token)) {
		if($notification) { $notification->addNotification(_t('CSRF token is not valid'), __NOTIFICATION_TYPE_ERROR__); }
		return false;
	}
	return true;
}
# ------------------------------------------------------
/**
 * Criterion key of a search expression: characters the purifier removes before parsing (NUL, C0 controls,
 * invalid UTF-8) are removed first, then tag-like sequences; the expression is then purified and tag-like
 * sequences removed again. The whole sequence is repeated until the value no longer changes, so that no
 * combination of these steps can leave a tag. Bare "<" and ">" search operators are kept.
 *
 * @param string $value URL-decoded search expression
 * @param HTMLPurifier $purifier
 * @return string
 */
function caSearchExpressionKey(string $value, $purifier) : string {
	for($i = 0; $i < 16; $i++) {
		$prev = $value;
		do {
			$before = $value;
			$value = caStripTagLike(HTMLPurifier_Encoder::cleanUTF8($value));
		} while ($value !== $before);
		$value = caStripTagLike(caRestoreBareAmpersands($purifier->purify($value)));
		if ($value === $prev) { return $value; }
	}
	// no fixed point (not expected): keep no markup character at all
	return str_replace(['<', '>'], '', $value);
}
# ------------------------------------------------------
/**
 * Remove tag-like sequences ("<" followed by a letter, "/", "!" or "?", up to the next ">" or the end
 * of the string) until none is left. Other text, including a bare "<" or ">" (eg. "x <= 3"), is unchanged.
 *
 * @param string $value
 * @return string
 */
function caStripTagLike(string $value) : string {
	do {
		$prev = $value;
		$value = preg_replace('!<[A-Za-z/\!?][^>]*(?:>|\z)!', '', $value) ?? '';
	} while ($value !== $prev);
	return $value;
}
# ---------------------------------------------------------------------------------------------
