<?php
/** ---------------------------------------------------------------------
 * app/helpers/batchHelpers.php : 
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2012-2026 Whirl-i-Gig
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
 * @subpackage utils
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License version 3
 * 
 * ----------------------------------------------------------------------
 */

# ---------------------------------------
/**
 * Generates batch mode control HTML for batch editor relationship bundles
 *
 * @param BundlableLabelableBaseModelWithAttributes $t_item 
 * @param string $ps_id_prefix
 * 
 * @return string HTML implementing the control
 */
function caBatchEditorRelationshipModeControl($t_item, $ps_id_prefix) {
	switch($t_item->tableName()) {
		case 'ca_object_representations':
			 $vs_select = caHTMLSelect($ps_id_prefix."_batch_mode", array(
				_t("do not use") => "_disabled_", 
				_t('replace value') => '_replace_',
				_t('remove all values') => '_delete_'
			), array('id' => $ps_id_prefix.$t_item->tableNum().'_rel_batch_mode_select'));
			break;
		default:
			$vs_select = caHTMLSelect($ps_id_prefix."_batch_mode", array(
				_t("do not use") => "_disabled_", 
				_t('add to each') => '_add_', 
				_t('replace value') => '_replace_',
				_t('remove all values') => '_delete_'
			), array('id' => $ps_id_prefix.$t_item->tableNum().'_rel_batch_mode_select'));
			break;
	}
	$vs_buf = "	<div class='editorBatchModeControl'>"._t("In batch")." {$vs_select}</div>\n

<script type=\"text/javascript\">
	jQuery(document).ready(function() {
		jQuery('#".$ps_id_prefix.$t_item->tableNum()."_rel_batch_mode_select').change(function() {
			if ((jQuery(this).val() == '_disabled_') || (jQuery(this).val() == '_delete_')) {
				jQuery('#{$ps_id_prefix}').slideUp(250);
			} else {
				jQuery('#{$ps_id_prefix}').slideDown(250);
			}
		});
	});
</script>\n";

	return $vs_buf;
}
# ---------------------------------------
/**
 * Generates batch mode control HTML for batch editor ca_sets bundle
 *
 * @param int $pn_table_num 
 * @param string $ps_id_prefix
 * 
 * @return string HTML implementing the control
 */
function caBatchEditorSetsModeControl($pn_table_num, $ps_id_prefix) {
	$vs_buf = "	<div class='editorBatchModeControl'>"._t("In batch")." ".
		caHTMLSelect($ps_id_prefix."_batch_mode", array(
		_t("do not use") => "_disabled_", 
		_t('add to each item') => '_add_', 
		_t('replace value') => '_replace_',
		_t('remove all values') => '_delete_'
	), array('id' => $ps_id_prefix.$pn_table_num.'_sets_batch_mode_select'))."</div>\n

<script type=\"text/javascript\">
	jQuery(document).ready(function() {
		jQuery('#".$ps_id_prefix.$pn_table_num."_sets_batch_mode_select').change(function() {
			if ((jQuery(this).val() == '_disabled_') || (jQuery(this).val() == '_delete_')) {
				jQuery('#".$ps_id_prefix."_sets').slideUp(250);
			} else {
				jQuery('#".$ps_id_prefix."_sets').slideDown(250);
			}
		});
	});
</script>\n";

	return $vs_buf;
}
# ---------------------------------------
/**
 * Generates batch mode control HTML for batch editor preferred label bundles
 *
 * @param BundlableLabelableBaseModelWithAttributes $t_item 
 * @param string $ps_id_prefix
 * 
 * @return string HTML implementing the control
 */
function caBatchEditorPreferredLabelsModeControl($t_item, $ps_id_prefix) {
	$vs_buf = "	<div class='editorBatchModeControl'>"._t("In batch")." ".
		caHTMLSelect($ps_id_prefix."_batch_mode", array(
		_t("do not use") => "_disabled_",
		_t('add to each item') => '_add_',
		_t('replace value') => '_replace_',
		_t('remove all values') => '_delete_'
	), array('id' => $ps_id_prefix.'Labels_batch_mode_select'))."</div>\n

<script type=\"text/javascript\">
	jQuery(document).ready(function() {
		jQuery('#".$ps_id_prefix."Labels_batch_mode_select').change(function() {
			if ((jQuery(this).val() == '_disabled_') || (jQuery(this).val() == '_delete_')) {
				jQuery('#".$ps_id_prefix."Labels').slideUp(250);
			} else {
				jQuery('#".$ps_id_prefix."Labels').slideDown(250);
			}
		});
	});
</script>\n";

	return $vs_buf;
}
# ---------------------------------------
/**
 * Generates batch mode control HTML for batch editor non-preferred label bundles
 *
 * @param BundlableLabelableBaseModelWithAttributes $t_item 
 * @param string $ps_id_prefix
 * 
 * @return string HTML implementing the control
 */
function caBatchEditorNonPreferredLabelsModeControl($t_item, $ps_id_prefix) {
	$vs_buf = "	<div class='editorBatchModeControl'>"._t("In batch")." ".
		caHTMLSelect($ps_id_prefix."_batch_mode", array(
		_t("do not use") => "_disabled_", 
		_t('add to each item') => '_add_', 
		_t('replace value') => '_replace_',
		_t('remove all values') => '_delete_'
	), array('id' => $ps_id_prefix.'Labels_batch_mode_select'))."</div>\n

<script type=\"text/javascript\">
	jQuery(document).ready(function() {
		jQuery('#".$ps_id_prefix."Labels_batch_mode_select').change(function() {
			if ((jQuery(this).val() == '_disabled_') || (jQuery(this).val() == '_delete_')) {
				jQuery('#".$ps_id_prefix."NPLabels').slideUp(250);
			} else {
				jQuery('#".$ps_id_prefix."NPLabels').slideDown(250);
			}
		});
	});
</script>\n";

	return $vs_buf;
}
# ---------------------------------------
/**
 * Generates batch mode control HTML for batch editor intrinsic field bundles
 *
 * @param BundlableLabelableBaseModelWithAttributes $t_item 
 * @param string $ps_bundle_name
 * 
 * @return string HTML implementing the control
 */
function caBatchEditorIntrinsicModeControl($t_item, $ps_id_prefix) {
	$vs_buf = "<div class='editorBatchModeControl'>"._t("In batch")." ".
		caHTMLSelect("{$ps_id_prefix}_batch_mode", array(
			_t("do not use") => "_disabled_", 
			_t('set for each item') => '_replace_'
	), array("id" => "{$ps_id_prefix}_batch_mode_select"))."</div>\n
<script type=\"text/javascript\">
	jQuery(document).ready(function() {
		jQuery('#{$ps_id_prefix}_batch_mode_select').change(function() {
			if (jQuery(this).val() == '_disabled_') {
				jQuery('#{$ps_id_prefix}').slideUp(250);
			} else {
				jQuery('#{$ps_id_prefix}').slideDown(250);
			}
		});
	});
</script>\n";

	return $vs_buf;
}
# ---------------------------------------
/**
 * Generates batch mode control HTML for metadata attribute bundles
 *
 * @param string $ps_id_prefix
 * 
 * @return string HTML implementing the control
 */
function caBatchEditorAttributeModeControl($ps_id_prefix) {
	$vs_buf = "<div class='editorBatchModeControl'>"._t("In batch")." ".
		caHTMLSelect("{$ps_id_prefix}_batch_mode", array(
			_t("do not use") => "_disabled_", 
			_t('add to each item') => '_add_', 
			_t('replace values') => '_replace_',
			_t('remove all values') => '_delete_'
		), array('id' => "{$ps_id_prefix}_batch_mode_select"))."</div>\n
<script type=\"text/javascript\">
	jQuery(document).ready(function() {
		jQuery('#{$ps_id_prefix}_batch_mode_select').change(function() {
			if ((jQuery(this).val() == '_disabled_') || (jQuery(this).val() == '_delete_')) {
				jQuery('#{$ps_id_prefix}').slideUp(250);
			} else {
				jQuery('#{$ps_id_prefix}').slideDown(250);
			}
		});
	});
</script>";

	return $vs_buf;
}
# ---------------------------------------
/**
 * 
 */
function caBatchGetMediaFilenameToIdnoRegexList($options=null) {
	$o_config = Configuration::load();
	$o_log = caGetOption('log', $options, null);
	
	$regex_list = $o_config->get(['mediaFilenameToObjectIdnoRegexes', 'media_filename_to_idno_matching']);
	if (!is_array($regex_list)) { $regex_list = []; }
	
	foreach($regex_list as $k => $v){
		if (!is_array($v['regexes']) || !sizeof($v['regexes'])) { 
			if ($o_log) { $o_log->logError(_t("No filename-to-idno matching patterns set for %1. Check your configuration.", $k)); }
			unset($regex_list[$k]);
			continue;
		}
		foreach($v['regexes'] as $match) {
			if (@preg_match('!'.$match.'!', "Just a test") === false) { 
				if ($o_log) { $o_log->logError(_t("Filename-to-idno matching replacement pattern %1 in %2 is not a valid PCRE. Check your configuration.", $match, $k)); }
				unset($regex_list[$k]);
				continue(2);
			}
		}
	}
	
	return $regex_list;
}
# ---------------------------------------
/**
 * 
 */
function caBatchGetIdnoRegexList($options=null) {
	$o_config = Configuration::load();
	$o_log = caGetOption('log', $options, null);
	
	$regex_list = $o_config->get(['mediaObjectIdnoRegexes', 'media_idno_rewrites']);
	if (!is_array($regex_list)) { $regex_list = []; }
	
	foreach($regex_list as $k => $v){
		if (!is_array($v['regexes']) || !sizeof($v['regexes'])) { 
			if ($o_log) { $o_log->logError(_t("No idno replacement patterns set for %1. Check your configuration.", $k)); }
			unset($regex_list[$k]);
			continue;
		}
		foreach($v['regexes'] as $match => $replace) {
			if (@preg_match('!'.$match.'!', "Just a test") === false) { 
				if ($o_log) { $o_log->logError(_t("Idno replacement pattern %1 in %2 is not a valid PCRE. Check your configuration.", $match, $k)); }
				unset($regex_list[$k]);
				continue(2);
			}
		}
	}
	
	return $regex_list;
}
# ---------------------------------------
/**
 * 
 */
function caBatchGetMediaFilenameReplacementRegexList($options=null) {
	$o_config = Configuration::load();
	$o_log = caGetOption('log', $options, null);
	
	$regex_list = $o_config->get(['mediaFilenameReplacements', 'media_filename_rewrites']);
	if (!is_array($regex_list)) { $regex_list = []; }
	
	
	foreach($regex_list as $k => $v){
		if (!is_array($v['regexes']) || !sizeof($v['regexes'])) { 
			if ($o_log) { $o_log->logError(_t("No filename replacement patterns set for %1. Check your configuration.", $k)); }
			unset($regex_list[$k]);
			continue;
		}
		foreach($v['regexes'] as $match => $replace) {
			if (@preg_match('!'.$match.'!', "Just a test") === false) { 
				if ($o_log) { $o_log->logError(_t("Filename replacement pattern %1 in %2 is not a valid PCRE. Check your configuration.", $match, $k)); }
				unset($regex_list[$k]);
				continue(2);
			}
		}
	}
	return $regex_list;
}
# ---------------------------------------
/**
 * Recursively scans a directory of media for files with names matching a specified string. Matching is performed using mediaFilenameToObjectIdnoRegexes
 * regular expressions to extract specific parts of the file name. Replacement patterns (mediaFilenameReplacements) are applied to file names prior to matching.
 *
 * @param string $ps_directory Directory in which to search for matches
 * @param string $ps_value The value to match on
 * @param array $pa_options Options include:
 *      log = KLogger instance [Default is null]
 *      matchMode = Determines whether to search on file names, enclosing directory names or both. Valid values are DIRECTORY_NAME, FILE_AND_DIRECTORY_NAMES and FILE_NAME. [Default is FILE_NAME]
 *      matchType = Determines how file names are compared to the match value. Valid values are STARTS, ENDS, CONTAINS and EXACT. [Default is EXACT]
 *
 * @return array Array of paths to matching files
 */
$g_batch_helpers_media_directory_contents_cache = [];
function caBatchFindMatchingMedia($ps_directory, $ps_value, $pa_options=null) {	
	if(!$ps_value) { return []; }
	global $g_batch_helpers_media_directory_contents_cache; // we cache directory contents for the duration of the request
	
	$o_log = caGetOption('log', $pa_options, null);
	$ps_match_mode = caGetOption('matchMode', $pa_options, 'FILE_NAME');
	$ps_match_type = caGetOption('matchType', $pa_options, null);
	
	// if value is a path rather than a simple file name add the path onto the existing directory path
	if (sizeof(($va_file_bits = preg_split("![\/\\\\]+!", $ps_value))) > 1) {
		$ps_value = array_pop($va_file_bits);
		$ps_directory .= "/".join("/", $va_file_bits);
	}
	
	$ps_value = Normalizer::normalize($ps_value);

	// Get file list
	if (!isset($g_batch_helpers_media_directory_contents_cache[$ps_directory])) {
		$g_batch_helpers_media_directory_contents_cache[$ps_directory] = caGetDirectoryContentsAsList($ps_directory);
	}
	if(!is_array($va_files = $g_batch_helpers_media_directory_contents_cache[$ps_directory])) { return null; }
	
	if ($o_log) $o_log->logDebug(_t("Matching on files in directory %1", $ps_directory));
	
	// Get list of regex packages that user can use to extract object idno's from filenames
	$va_regex_list = caBatchGetMediaFilenameToIdnoRegexList(['log' => $o_log]);

	// Get list of replacements that user can use to transform file names to match object idnos
	$va_replacements_list = caBatchGetMediaFilenameReplacementRegexList(['log' => $o_log]);
	
	$va_matched_files = [];
	foreach($va_files as $vs_file) {
		if (preg_match('!(SynoResource|SynoEA)!', $vs_file)) { continue; }
		$va_tmp = explode("/", $vs_file);
		$f = array_pop($va_tmp);
		$f_lc = mb_strtolower($f);
		$d = array_pop($va_tmp);
		array_push($va_tmp, $d);
		$vs_directory = join("/", $va_tmp);
		
		foreach($va_regex_list as $vs_regex_name => $va_regex_info) {
			if ($o_log) $o_log->logDebug(_t("Processing mediaFilenameToObjectIdnoRegexes entry %1",$vs_regex_name));

			foreach($va_regex_info['regexes'] as $vs_regex) {
				switch(strtoupper($ps_match_mode)) {
					case 'DIRECTORY_NAME':
						$va_names_to_match = [$d];
						if ($o_log) $o_log->logDebug(_t("Trying to match on directory '%1'", $d));
						break;
					case 'FILE_AND_DIRECTORY_NAMES':
						$va_names_to_match = [$f, $d];
						if ($o_log) $o_log->logDebug(_t("Trying to match on directory '%1' and file name '%2'", $d, $f));
						break;
					default:
					case 'FILE_NAME':
						$va_names_to_match = [$f, pathinfo($f, PATHINFO_FILENAME)];
						if ($o_log) $o_log->logDebug(_t("Trying to match on file name '%1'", $f));
						break;
				}

				// are there any replacements? if so, try to match each element in $va_names_to_match AND all results of the replacements
				if(is_array($va_replacements_list) && (sizeof($va_replacements_list)>0)) {
					$va_names_to_match_copy = $va_names_to_match;
					foreach($va_names_to_match_copy as $vs_name) {
						foreach($va_replacements_list as $vs_replacement_code => $va_replacement) {
							if(isset($va_replacement['search']) && is_array($va_replacement['search'])) {
								$va_replace = caGetOption('replace', $va_replacement);
								$va_search = array();

								foreach($va_replacement['search'] as $vs_search){
									$va_search[] = '!'.$vs_search.'!';
								}

								$vs_replacement_result = @preg_replace($va_search, $va_replace, $vs_name);

								if(is_null($vs_replacement_result)) {
									if ($o_log) $o_log->logError(_t("There was an error in preg_replace while processing replacement %1.", $vs_replacement_code));
								}

								if($vs_replacement_result && strlen($vs_replacement_result)>0){
									if ($o_log) $o_log->logDebug(_t("The result for replacement with code %1 applied to value '%2' is '%3' and was added to the list of file names used for matching.", $vs_replacement_code, $vs_name, $vs_replacement_result));
									$va_names_to_match[] = $vs_replacement_result;
								}
							} else {
								if ($o_log) $o_log->logDebug(_t("Skipped replacement %1 because no search expression was defined.", $vs_replacement_code));
							}
						}
					}
				}

				if ($o_log) $o_log->logDebug("Names to match: ".print_r($va_names_to_match, true));

				foreach($va_names_to_match as $vs_match_name) {
					if (preg_match('!'.$vs_regex.'!u', $vs_match_name, $va_matches)) {
						if (!$va_matches[1]) { if (!($va_matches[1] = $va_matches[0])) { continue; } }	// skip blank matches
						$match = Normalizer::normalize($va_matches[1]);
						
						if ($o_log) $o_log->logDebug(_t("Extracted value from name %1 using regex %2",$vs_match_name,$vs_regex));
						
						$vb_match = false;
						
						// all comparisons are case-insensitive
						switch(strtoupper($ps_match_type)) {
							case 'STARTS':
								$vb_match = preg_match('!^'.$ps_value.'!i', $match, $va_matches);
								if ($o_log) $o_log->logDebug(_t("STARTS match on %1 to value %2", $match, $ps_value));
								break;
							case 'ENDS':
								$vb_match = preg_match('!'.$ps_value.'$!i', $match, $va_matches);
								if ($o_log) $o_log->logDebug(_t("ENDS match on %1 to value %2", $match, $ps_value));
								break;
							case 'CONTAINS':
								$vb_match = preg_match('!'.$ps_value.'!i', $match, $va_matches);
								if ($o_log) $o_log->logDebug(_t("CONTAINS match on %1 to value %2", $match, $ps_value));
								break;
							case 'EXACT':
								// match the name exactly
								$vb_match = (mb_strtolower($match) === mb_strtolower($ps_value));
								if ($o_log) $o_log->logDebug(_t("EXACT match on %1 to value %2", $match, $ps_value));
								break;  
							// Default is to match exact name or name without extension
							default:
								$vb_match = ((mb_strtolower($match) === mb_strtolower($ps_value)) || (mb_strtolower($match) === mb_strtolower(pathinfo($ps_value, PATHINFO_FILENAME))));
								if ($o_log) $o_log->logDebug(_t("Case-insensitive match on %1 to value %2", $match, $ps_value));
								break;
						}
						if ($vb_match) {  $va_matched_files[] = $vs_file; }
					} else {
						if ($o_log) $o_log->logDebug(_t("Couldn't match name %1 on regex %2",$vs_match_name,$vs_regex));
					}
				}
			}
		}
	}
	return array_unique($va_matched_files);
}
# ---------------------------------------
/**
 * Test if directory path (*relative to* upload root [user or shared media import] directory) exists.
 * Returns path to directory if found, false if it is not valid.
 *
 * The path is refused when it contains a ".." segment or a NUL byte, and when its REAL location (after resolution of
 * "..", "." and symbolic links by realpath()) is not the shared import directory, the user's own upload directory, or
 * inside one of them (see caResolveMediaImportPath()).
 *
 * @param string $directory
 * @param array $options Options include:
 *         user_id = Numeric user_id. If provided the media upload directory for the specified user will
 *                       be checked. If omitted, only the shared media import directory will be checked. [Default is null]
 *		   userDirectoryOnly = Only check user directory. [Default is false]
 *		   allowFiles = Return true if path exists and is a file rather than a directory. [Default is false]
 * @return string|bool
 */
function caIsValidMediaImportDirectory(string $directory, ?array $options=null) {
	if (caFilePathHasTraversal($directory)) {
		return false;
	}
	$directory = preg_replace('!^[/]+!', '', $directory);
	$allow_files = caGetOption('allowFiles', $options, false);
	$user_id = caGetOption('user_id', $options, null);
	$resolve_options = ['user_id' => $user_id, 'userDirectoryOnly' => caGetOption('userDirectoryOnly', $options, false), 'allowRoot' => true];

	if (!caGetOption('userDirectoryOnly', $options, false) && $batch_media_import_root_directory) {
		$ad = preg_replace('!^'.preg_quote($au, '!').'!', '', $directory);
		if (!caFilePathHasTraversal($ad)) {
			$dir = "{$batch_media_import_root_directory}/{$ad}";
			if ((is_dir($dir) || ($allow_files && is_file($dir))) && caResolveMediaImportPath($dir, $resolve_options)) {
				return $dir;
			}
		}
	}

	if($user_id) {
		// No directory is created while validating a path (the directory browser creates the user's directory)
		if (($user_path = caGetMediaUploadPathForUser($user_id, ['dontCreateDirectory' => true])) && is_dir($user_path)) {
			$au =  preg_replace('!^[/]+!', '', $user_path);
			$ad = preg_replace('!^'.preg_quote($au, '!').'!', '', $directory);
			if (!caFilePathHasTraversal($ad)) {
				$dir = "{$user_path}/{$ad}";
				if ((is_dir($dir) || ($allow_files && is_file($dir))) && caResolveMediaImportPath($dir, $resolve_options)) {
					return $dir;
				}
			}
		}
	}
	return false;
}
# ---------------------------------------
/**
 * Return the real path (realpath(): "..", "." and symbolic links resolved) of an existing file or directory when it is
 * located in an import directory, or null. Import directories are the shared import directory (unless userDirectoryOnly
 * is set) and the upload directory of the user given by user_id. Single place for every check of a request path
 * against the import directories (listing, upload, import, deletion).
 *
 * @param string $path
 * @param array $options Options include:
 *		user_id = Numeric user_id whose own upload directory is accepted. [Default is null]
 *		userDirectoryOnly = Do not accept the shared import directory. [Default is false]
 *		allowRoot = Accept the import directories themselves; otherwise the path must be strictly inside one. [Default is false]
 * @return string|null
 */
function caResolveMediaImportPath(string $path, ?array $options=null) : ?string {
	if (($path === '') || (strpos($path, "\0") !== false) || !($real = realpath($path))) { return null; }

	$allowed = [];
	if (!caGetOption('userDirectoryOnly', $options, false) && ($p = caGetSharedMediaUploadPath()) && ($r = realpath($p))) { $allowed[] = $r; }
	if (($user_id = caGetOption('user_id', $options, null)) && ($p = caGetMediaUploadPathForUser($user_id, ['dontCreateDirectory' => true])) && ($r = realpath($p))) { $allowed[] = $r; }
	$protected = $allowed;
	if (($p = caGetUserMediaUploadPath()) && ($r = realpath($p))) { $protected[] = $r; }
	if (($p = caGetSharedMediaUploadPath()) && ($r = realpath($p))) { $protected[] = $r; }
	
	$allow_root = caGetOption('allowRoot', $options, false);
	if ($allow_root && in_array($real, $allowed, true)) { return $real; }
	
	foreach(array_unique($protected) as $root) {
		// An import root (other than an accepted one with allowRoot, handled above) or a directory containing one is never accepted
		if (($real === $root) || (strpos($root.'/', rtrim($real, '/').'/') === 0)) { return null; }
	}
	
	foreach($allowed as $root) {
		if ($real === $root) { return null; }
		if (strpos($real, $root.'/') === 0) { return $real; }
	}
	return null;
}
# ---------------------------------------
/**
 * Return path to media upload directory for users. 
 *`
 * @return string Path to user directory
 *
 * @throws ApplicationException
 */
function caGetUserMediaUploadPath() {
	$config = Configuration::load();
	return $config->get('media_uploader_root_directory');
}
# ---------------------------------------
/**
 * Return path to private media upload directory for a user. If user's private directory doesn't
 * exist yet it will be created.
 *`
 * @param string|int $user User_id, user_name or email of user
 * @param array $options Options include:
 *     dontCreateDirectory = Don't automatically create user directory. [Default is false]
 * @return string Path to user directory
 *
 * @throws ApplicationException
 */
function caGetMediaUploadPathForUser($user, ?array $options=null) {
	if(!($user_name = ca_users::userNameFor($user))) { return null; }
	
	$user_media_path = caGetUserMediaUploadPath();
	$user_dir = $user_media_path.'/'.caGetUserDirectoryName($user);

	if(!caGetOption('dontCreateDirectory', $options, false) && !file_exists($user_dir)) {
		if(!mkdir($user_dir)) {
			throw new ApplicationException(_t('Cannot create user upload directory'));
		}
	}
	return $user_dir;
}
# ------------------------------------------------------
/**
 * Return path to shared import directory
 *
 * @return string
 */
function caGetSharedMediaUploadPath() {
	$config = Configuration::load();
	return $config->get('batch_media_import_root_directory');
}
# ------------------------------------------------------
/**
 * Return paths to shared and private import directories
 *
 * @return array
 */
function caGetAvailableMediaUploadPaths($user=null) {
	global $g_request;
	if (!$user && is_object($g_request) && $g_request->isLoggedIn()) { $user = $g_request->getUserID(); }
	$paths = [];
	if ($user && ($p = caGetMediaUploadPathForUser($user))) {
		$paths[] = $p;
	}
	if ($p = caGetSharedMediaUploadPath()) {
		$paths[] = $p;
	}
	return $paths;
}
# ------------------------------------------------------
/**
 *
 */
function caGetUserDirectoryName($user=null) {
	global $g_request;
	if (!$user && is_object($g_request) && $g_request->isLoggedIn()) {
		$user = $g_request->getUserID();
	}
	if (!$user && ($context = caGetRequestValueContext())) {
		// Queued task created by a web request: the user who created it
		$user = $context['user_id'];
	}
	$t_user = new ca_users($user);
	if ($t_user) {
		$user_name = preg_replace("![^A-Za-z0-9\-_]+!", "_", $t_user->get('user_name'));
		return "~{$user_name}";
	}
	return null;
}
# ------------------------------------------------------
/**
 * 
 *
 * @return int
 */
function caGetUserMediaStorageUsage($user=null, ?array $options=null) : int {
	global $g_request;
	if (!$user && is_object($g_request) && $g_request->isLoggedIn()) {
		$user = $g_request->getUserID();
	}
	
	$size = caDirectorySize(caGetMediaUploadPathForUser($user));
	if(caGetOption('forDisplay', $options, false)) { $size = caHumanFilesize($size); }
	return $size;
}
# ------------------------------------------------------
/**
 * 
 *
 * @return int
 */
function caGetUserMediaStorageAvailable($user=null, ?array $options=null) : int {
	$config = Configuration::load();
	global $g_request;
	if (!$user && is_object($g_request) && $g_request->isLoggedIn()) {
		$user = $g_request->getUserID();
	}
	
	$size = caParseHumanFilesize($config->get('media_uploader_max_user_storage'));
	
	if(caGetOption('forDisplay', $options, false)) { $size = caHumanFilesize($size); }
	return $size;
}
# ------------------------------------------------------
/**
 * 
 *
 * @return array
 */
function caGetUserMediaStorageUsageStats($user=null, ?array $options=null) : array {
	global $g_request;
	if (!$user && is_object($g_request) && $g_request->isLoggedIn()) {
		$user_id = $g_request->getUserID();
	} else {
		$user_id = ca_users::userIDFor($user);
	}
	
	if(!caGetOption('noCache', $options, false) && PersistentCache::contains('userStorageStats_'.$user_id, 'mediaUploader')) {
		return PersistentCache::fetch('userStorageStats_'.$user_id, 'mediaUploader');
	}
	
	$storage_usage = caDirectorySize(caGetMediaUploadPathForUser($user_id), ['returnAll' => true]);
	$available_storage = caGetUserMediaStorageAvailable($user_id);
	$ret = [
		'storageUsage' => $storage_usage['size'],
		'storageUsageDisplay' => $storage_usage['display'],
		'fileCount' => $storage_usage['fileCount'],
		'directoryCount' => $storage_usage['directoryCount'],
		'storageAvailable' => $available_storage,
		'storageAvailableDisplay' => caHumanFilesize($available_storage)
	];
	
	PersistentCache::save('userStorageStats_'.$user, $ret, 'mediaUploader');
	
	return $ret;
}
# ------------------------------------------------------
/**
 * Return list of valid media upload modes for batch media importer
 *
 * @param array $options No options are currently supported.
 * @return array
 */
function caGetAvailableMediaUploadModes(?array $options=null) {
	$config = Configuration::load();
	
	$import_modes = [];
	if (!is_array($available_modes = $config->getList('media_importer_allowed_modes'))) { $available_modes = []; }
	foreach([
			_t('Import all media, matching with existing records where possible') => 'TRY_TO_MATCH',
			_t('Import only media that can be matched with existing records') => 'ALWAYS_MATCH',
			_t('Import all media, creating new records for each') => 'DONT_MATCH',
			_t('Import media directories as hierarchies') => 'DIRECTORY_AS_HIERARCHY'
		] as $label => $mode) {
		if(!in_array($mode, $available_modes)) { continue; }
		$import_modes[$label] = $mode;
	}
	
	return $import_modes;
}
# ------------------------------------------------------
/**
 * Test if media import mode is valud
 * 
 * @param string $mode
 * @param array $options No options are currently supported.
 * @return bool
 */
function caIsValidMediaUploadMode(string $mode, ?array $options=null) : bool {
	$available_modes = caGetAvailableMediaUploadModes($options);
	return in_array($mode, $available_modes, true);
}
# ------------------------------------------------------
/**
 * Is a URL given in a request acceptable as a remote source: a plain http or https URL (no other scheme, no
 * credentials) whose host is, or only resolves to, public addresses? IPv6 literals ("[...]") are not accepted.
 * Redirections are checked when the URL is fetched (see caFetchFileFromUrl()).
 *
 * @param string $url
 * @return bool
 */
function caIsAcceptableDataSourceUrl(string $url) : bool {
	if (!isURL($url, ['strict' => true, 'schemes' => ['http', 'https']])) { return false; }
	if (!is_array($parts = parse_url($url)) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) { return false; }
	if (isset($parts['user']) || isset($parts['pass']) || !($host = ($parts['host'] ?? null))) { return false; }
	if (!caIsAcceptableDataSourcePort($parts)) { return false; }
	return caIsPublicNetworkHost($host);
}
# ---------------------------------------
/**
 * Is a host name or IP address public: every address it resolves to is outside loopback, private, link-local and
 * reserved ranges ?
 *
 * @param string $host
 * @return bool
 */
function caIsPublicNetworkHost(string $host) : bool {
	return !is_null(caGetPublicNetworkHostAddress($host));
}
# ----------------------------------------
/**
 * Is the port of a URL acceptable for an outgoing request: 80 for http, 443 for https (given or implied), or a port
 * listed in the configuration (outgoing_request_allowed_ports in app.conf; default: none)?
 *
 * @param array $parts URL parts, as returned by parse_url()
 * @return bool
 */
function caIsAcceptableDataSourcePort(array $parts) : bool {
	$scheme = strtolower((string)($parts['scheme'] ?? ''));
	$port = isset($parts['port']) ? (int)$parts['port'] : (($scheme === 'https') ? 443 : (($scheme === 'http') ? 80 : 0));
	if ((($scheme === 'http') && ($port === 80)) || (($scheme === 'https') && ($port === 443))) { return true; }
	$allowed = Configuration::load()->get('outgoing_request_allowed_ports');
	if (!is_array($allowed)) { $allowed = preg_split('![\s,;]!', (string)$allowed, -1, PREG_SPLIT_NO_EMPTY); }
	return ($port > 0) && in_array($port, array_map('intval', $allowed), true);
}
# ----------------------------------------
/**
 * Return one address of a public host (see caIsPublicNetworkHost()), to connect to the address that was checked,
 * or null if the host is not public.
 *
 * @param string $host
 * @return string|null
 */
function caGetPublicNetworkHostAddress(string $host) : ?string {
	$host = trim($host, '[]');
	if (filter_var($host, FILTER_VALIDATE_IP)) {
		$addresses = [$host];
	} else {
		$addresses = [];
		if (is_array($v4 = @gethostbynamel($host))) { $addresses = $v4; }
		if (function_exists('dns_get_record') && is_array($v6 = @dns_get_record($host, DNS_AAAA))) {
			foreach($v6 as $r) { if (isset($r['ipv6'])) { $addresses[] = $r['ipv6']; } }
		}
	}
	if (!sizeof($addresses)) { return null; }
	foreach($addresses as $a) {
	}
	return $addresses[0];
}
# ----------------------------------------
/**
 * May a value taken from the request or from imported data be set on an intrinsic media or file field? Always outside
 * a web request (command line); while a web request is served, only an empty value, a file uploaded with the request,
 * an allowed URL or a file of the import directory or of the user's own upload directory (see
 * caGetAcceptableMediaSource()).
 *
 * @param mixed $value
 * @return bool
 */
function caIsAcceptableMediaFieldValue($value) : bool {
	if (!caIsServingWebRequest()) { return true; }
	if (is_null($value) || ($value === '') || ($value === false)) { return true; }
	if (!is_string($value)) { return false; }
	return !is_null(caGetAcceptableMediaSource($value));
}
# ---------------------------------------
/**
 * Return the id of the user of the current web request (or of the user who created the queued task whose request
 * values are processed, see caSetRequestValueContext()), or null.
 *
 * @return int|null
 */
function caGetImportRequestUserID() : ?int {
	global $g_request;
	if (is_object($g_request) && $g_request->isLoggedIn()) { return (int)$g_request->getUserID(); }
	return ($context = caGetRequestValueContext()) ? $context['user_id'] : null;
}
# ---------------------------------------
/**
 * Is a web request being served, or are values taken from a web request being replayed? File paths and URLs given as
 * media or file values are then untrusted, since they may come from the request (see caGetAcceptableMediaSource()).
 * On the command line (caUtils, scripts) they are trusted, as before, except while a queued task whose parameters came
 * from a web request is processed (see caSetRequestValueContext() and TaskQueue::processQueue()).
 *
 * @return bool
 */
function caIsServingWebRequest() : bool {
	return !in_array(PHP_SAPI, ['cli', 'phpdbg', 'embed'], true) || !is_null(caGetRequestValueContext());
}
# ---------------------------------------
/**
 * Mark the start or the end of the processing of values taken from a web request outside of that request (a queued
 * task created while a web request was served). While the context is set, caIsServingWebRequest() is true, so that
 * the checks applied to request values apply to the replayed values, on behalf of the user who created the task.
 *
 * @param array|null $context Null to end the context, or an array with:
 *		user_id = The user who created the task: only this user's own upload directory is accepted. [Default is null]
 * @return void
 */
function caSetRequestValueContext(?array $context) : void {
	global $g_ca_request_value_context;
	$g_ca_request_value_context = is_array($context) ? ['user_id' => ((int)($context['user_id'] ?? 0)) ?: null] : null;
}
# ---------------------------------------
/**
 * Return the context set by caSetRequestValueContext(), or null when no replayed request values are processed.
 *
 * @return array|null
 */
function caGetRequestValueContext() : ?array {
	global $g_ca_request_value_context;
	return is_array($g_ca_request_value_context ?? null) ? $g_ca_request_value_context : null;
}
# ---------------------------------------
/**
 * Return the real path of a temporary data file created for a queued metadata import (caMetadataImportTmp_* directly
 * in the application temporary directory), or null for any other path. Symbolic links and "..", resolved by
 * realpath(), must not lead outside of the temporary directory.
 *
 * @param mixed $path
 * @return string|null
 */
function caGetMetadataImportTmpFile($path) : ?string {
	if (!is_string($path) || ($path === '') || (strpos($path, "\0") !== false) || preg_match('!^[A-Za-z][A-Za-z0-9.\-]:!', $path)) { return null; }
	if (!defined('__CA_TEMP_DIR__') || !($tmp_dir = realpath(__CA_TEMP_DIR__)) || ($tmp_dir === '/')) { return null; }
	if (!($real = realpath($path)) || !is_file($real) || is_link($path)) { return null; }
	if (dirname($real) !== $tmp_dir) { return null; }
	if (!preg_match('!^caMetadataImportTmp_[A-Za-z0-9_\-](\.[A-Za-z0-9]{1,16})?$!', basename($real))) { return null; }
	return $real;
}
# ---------------------------------------
/**
 * Check a media or file source (path, "~user/..." path, URL or uploaded file array) before its content is read into
 * a media or file field. On the command line the value is returned unchanged. While a web request is served:
 *		- an array must describe a file uploaded with the current request (is_uploaded_file());
 *		- a URL is accepted only as described for caIsAcceptableMediaSourceUrl();
 *		- a path is accepted only as described for caResolveMediaSourcePath(), and is replaced by its real path.
 *
 * @param mixed $value
 * @param array $options Options include:
 *		user_id = User whose upload directory is accepted. [Default is the user of the current request]
 *		mediaVolumes = See caResolveMediaSourcePath(). [Default is false]
 * @return mixed The value to use, or null if it must not be read
 */
function caGetAcceptableMediaSource($value, ?array $options=null) {
	if (!caIsServingWebRequest()) { return $value; }
	if (is_array($value)) {
		return (isset($value['tmp_name']) && is_string($value['tmp_name']) && is_uploaded_file($value['tmp_name'])) ? $value : null;
	}
	if (!is_string($value) || !strlen($value)) { return null; }
	if (preg_match('!^[A-Za-z][A-Za-z0-9.\-]:!', $value)) {
		// URL or stream wrapper (php://, phar://, file://, data:, zip://, glob://...)
		return caIsAcceptableMediaSourceUrl($value) ? $value : null;
	}
	return caResolveMediaSourcePath($value, $options);
}
# ---------------------------------------
/**
 * Return the real path (realpath(): "..", "." and symbolic links resolved) of a local file whose content may be read
 * as a media or file value while a web request is served, or null. Accepted: a file uploaded with the current request;
 * a file inside the upload directory of the current user (absolute path, or "~user/..." relative to the upload root:
 * never the directory of another user); a file inside the shared import directory; and, only with the mediaVolumes
 * option, a file inside a configured media or file volume. Directories, stream wrappers and NUL bytes are refused.
 *
 * @param string $path
 * @param array $options Options include:
 *		user_id = User whose upload directory is accepted. [Default is the user of the current request]
 *		mediaVolumes = Also accept files stored in the media and file volumes. Only for internal callers that copy media
 *		               already stored by the application (record duplication, attribute copy, merge); never set it for
 *		               a value taken from the request. [Default is false]
 * @return string|null
 */
function caResolveMediaSourcePath(string $path, ?array $options=null) : ?string {
	global $g_request;
	if (($path === '') || (strpos($path, "\0") !== false) || preg_match('!^[A-Za-z][A-Za-z0-9.\-]:!', $path)) { return null; }
	if (is_uploaded_file($path)) { return $path; }

	if (!($user_id = caGetOption('user_id', $options, null)) && is_object($g_request) && $g_request->isLoggedIn()) {
		$user_id = $g_request->getUserID();
	}
	if (!$user_id && ($context = caGetRequestValueContext())) {
		$user_id = $context['user_id'];
	}
	if (preg_match('!^~[^/]*/!', $path)) {
		// "~user/..." form: only the current user's own directory
		if (!$user_id || (strpos($path, caGetUserDirectoryName($user_id).'/') !== 0) || !($root = caGetUserMediaUploadPath())) { return null; }
		$path = "{$root}/{$path}";
	}
	if (!($real = realpath($path)) || !is_file($real)) { return null; }

	if (caResolveMediaImportPath($real, ['user_id' => $user_id])) { return $real; }

	// Media volumes: only for internal callers copying media already stored by the application (duplication, merge),
	// never for a value taken from the request
	if (!caGetOption('mediaVolumes', $options, false)) { return null; }
	$volumes = [];
	if (class_exists('MediaVolumes') && is_array($info = MediaVolumes::load()->getAllVolumeInformation())) { $volumes = array_merge($volumes, $info); }
	if (class_exists('FileVolumes') && is_array($info = FileVolumes::load()->getAllVolumeInformation())) { $volumes = array_merge($volumes, array_values($info)); }
	foreach($volumes as $vol) {
		if (!is_array($vol) || !($p = ($vol['absolutePath'] ?? null)) || !($root = realpath($p)) || ($root === '/')) { continue; }
		if (strpos($real, $root.'/') === 0) { return $real; }
	}
	return null;
}
# ---------------------------------------
/**
 * May media be fetched from a URL given while a web request is served? Only when fetching of remote media is enabled
 * (allow_fetching_of_media_from_remote_urls), for a plain http or https URL whose host is, or only resolves to, public
 * addresses (no loopback, private, link-local or reserved address: no access to internal services).
 * Note: redirections followed while fetching are not checked here.
 *
 * @param string $url
 * @return bool
 */
function caIsAcceptableMediaSourceUrl(string $url) : bool {
	if (!(bool)Configuration::load()->get('allow_fetching_of_media_from_remote_urls')) { return false; }
	return caIsAcceptableDataSourceUrl($url);
}
# ---------------------------------------
