<?php
/** ---------------------------------------------------------------------
 * app/lib/Attributes/Values/FileAttributeValue.php : 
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
 * @package CollectiveAccess
 * @subpackage BaseModel
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License version 3
 *
 * ----------------------------------------------------------------------
 */
define("__CA_ATTRIBUTE_VALUE_FILE__", 15);

require_once(__CA_LIB_DIR__.'/Attributes/Values/IAttributeValue.php');
require_once(__CA_LIB_DIR__.'/Attributes/Values/AttributeValue.php');
require_once(__CA_LIB_DIR__.'/Configuration.php');
require_once(__CA_LIB_DIR__."/File/FileInfoCoder.php");
require_once(__CA_LIB_DIR__."/File/FileMimeTypes.php");
require_once(__CA_LIB_DIR__.'/BaseModel.php');	// we use the BaseModel field type (FT_*) and display type (DT_*) constants

global $_ca_attribute_settings;

$_ca_attribute_settings['FileAttributeValue'] = array(		// global
	'doesNotTakeLocale' => array(
		'formatType' => FT_NUMBER,
		'displayType' => DT_CHECKBOXES,
		'default' => 1,
		'width' => 1, 'height' => 1,
		'label' => _t('Does not use locale setting'),
		'description' => _t('Check this option if you don\'t want your file to be locale-specific. (The default is to not be.)')
	),
	'singleValuePerLocale' => array(
		'formatType' => FT_NUMBER,
		'displayType' => DT_CHECKBOXES,
		'default' => 0,
		'width' => 1, 'height' => 1,
		'label' => _t('Allow single value per locale'),
		'description' => _t('Check this option to restrict entry to a single value per-locale.')
	),
	'canBeUsedInDisplay' => array(
		'formatType' => FT_NUMBER,
		'displayType' => DT_CHECKBOXES,
		'default' => 1,
		'width' => 1, 'height' => 1,
		'label' => _t('Can be used in display'),
		'description' => _t('Check this option if this attribute value can be used for display in search results. (The default is to be.)')
	),
	'canMakePDF' => array(
		'formatType' => FT_NUMBER,
		'displayType' => DT_CHECKBOXES,
		'default' => 0,
		'width' => 1, 'height' => 1,
		'label' => _t('Allow PDF output?'),
		'description' => _t('Check this option if this metadata element can be output as a printable PDF. (The default is not to be.)')
	),
	'canMakePDFForValue' => array(
		'formatType' => FT_NUMBER,
		'displayType' => DT_CHECKBOXES,
		'default' => 0,
		'width' => 1, 'height' => 1,
		'label' => _t('Allow PDF output for individual values?'),
		'description' => _t('Check this option if individual values for this metadata element can be output as a printable PDF. (The default is not to be.)')
	),
	'displayTemplate' => array(
		'formatType' => FT_TEXT,
		'displayType' => DT_FIELD,
		'default' => '',
		'width' => 90, 'height' => 4,
		'label' => _t('Display template'),
		'validForRootOnly' => 1,
		'description' => _t('Layout for value when used in a display (can include HTML). Element code tags prefixed with the ^ character can be used to represent the value in the template. For example: <i>^my_element_code</i>.')
	),
	'displayDelimiter' => array(
		'formatType' => FT_TEXT,
		'displayType' => DT_FIELD,
		'default' => '; ',
		'width' => 10, 'height' => 1,
		'label' => _t('Value delimiter'),
		'validForRootOnly' => 1,
		'description' => _t('Delimiter to use between multiple values when used in a display.')
	)
);

class FileAttributeValue extends AttributeValue implements IAttributeValue {
	# ------------------------------------------------------------------
	/**
	 *
	 */
	protected $opa_file_data;
	
	/**
	 *
	 */
	protected $ops_file_data;
	
	/**
	 *
	 */
	protected $ops_file_original_name;
	
	/**
	 *
	 */
	protected $opo_file_info_coder;
	# ------------------------------------------------------------------
	public function __construct($pa_value_array=null) {
		$this->opo_file_info_coder = new FileInfoCoder();
		parent::__construct($pa_value_array);
	}
	# ------------------------------------------------------------------
	public function loadTypeSpecificValueFromRow($pa_value_array) {
		$this->opn_value_id = $pa_value_array['value_id'];
		$this->ops_file_data = $pa_value_array['value_blob'];
		$this->opa_file_data = $this->opo_file_info_coder->getFileArray($pa_value_array['value_blob']);
		$this->ops_file_original_name = $pa_value_array['value_longtext2'];
	}
	# ------------------------------------------------------------------
	/**
	 * Options:
	 *  return - valid settings are url and path; if set to a valid value then the url or path for the file is returned rather than display HTML
	 *
	 */
	public function getDisplayValue($pa_options=null) {
		if(!is_array($pa_options)) { $pa_options = []; }
		if(isset($pa_options['forDuplication']) && $pa_options['forDuplication']) { $pa_options['return'] = 'path'; }
		if(!isset($pa_options['return'])) { $pa_options['return'] = null; } else { $pa_options['return'] = strtolower($pa_options['return']); }
		
		if(isset($pa_options['return'])) {
			switch($pa_options['return']) {
				case 'path':
					return $this->opo_file_info_coder->getFilePath($this->opa_file_data);
					break;
				case 'url':
				default:
					return $this->opo_file_info_coder->getFileUrl($this->opa_file_data);
					break;
				case 'original_filename':
					$va_info =  $this->opo_file_info_coder->getFileInfo($this->opa_file_data);
					return $va_info['ORIGINAL_FILENAME'];
					break;
			}
		}
		
		$vs_val = '';
		
		if ($vs_url = $this->opo_file_info_coder->getFileUrl($this->opa_file_data)) {
			$va_info =  $this->opo_file_info_coder->getFileInfo($this->opa_file_data);
			
			$va_dimensions = array();
			if ($va_info['ORIGINAL_FILENAME'] ?? null) {
				$vs_filename = $va_info['ORIGINAL_FILENAME'];
			} else {
				$vs_filename = _t('Uploaded file');
			}
			if ($va_info['MIMETYPE'] ?? null) {
				$va_dimensions[] = FileMimeTypes::nameForMimeType($va_info['MIMETYPE']);
			}
			if (!isset($va_info['PROPERTIES']['filesize']) || !($vn_filesize = $va_info['PROPERTIES']['filesize'])) {
				$vn_filesize = @filesize($this->opo_file_info_coder->getFilePath($this->opa_file_data));
			}
			if ($vn_filesize) {
				$va_dimensions[] = sprintf("%4.2f", $vn_filesize/(1024*1024)).'mb';
			}
			$vs_dimensions = join('; ', $va_dimensions);
			$vs_val = "<div class='attributeFileInfoContainer'>";
			$vs_val .= "<div class='attributeFileFileName'>{$vs_filename}</div><div class='attributeFileFileInfo'>{$vs_dimensions}";
			if (is_object($pa_options['request'])) {
				$vs_val .= caNavLink($pa_options['request'], caNavIcon(__CA_NAV_ICON_DOWNLOAD__, 1, array('align' => 'middle')), '', $pa_options['request']->getModulePath(), $pa_options['request']->getController(), 'DownloadAttributeFile', array('download' => 1, 'value_id' => $this->opn_value_id), array('class' => 'attributeDownloadButton'));
			}
			$vs_val .= "</div></div>";
		}
		return $vs_val;
	}
	# ------------------------------------------------------------------
	public function parseValue($ps_value, $pa_element_info, $pa_options=null) {
		$vb_is_file_path = false;
		$vb_is_user_media = false;
		
		$config = Configuration::load();
		$is_web_request = caIsServingWebRequest();
		// A value given as an array describes one file: a nested or non-string tmp_name (forged request) is refused
		// with an error, and never passed on to file functions
		if (is_array($ps_value) && isset($ps_value['tmp_name']) && !is_string($ps_value['tmp_name'])) {
			$this->postError(1970, _t('%1: the file must be uploaded, or chosen in your upload directory or in the import directory', $pa_element_info['displayLabel'] ?? ''), 'FileAttributeValue->parseValue()');
			return false;
		}
		if(
			(!is_array($ps_value) || (isset($ps_value['tmp_name'])))
			&&
			// While a web request is served, names leading out of the upload directories are not searched for
			// (and, for a value given as an array, which only an upload or internal code may legitimately produce, no search at all)
			!($is_web_request && (is_array($ps_value) || !is_string($ps_value) || caMediaImportPathHasTraversal($ps_value) || preg_match('!^[A-Za-z][A-Za-z0-9+.\-]+:!', $ps_value)))
		) {
			foreach(caGetAvailableMediaUploadPaths() as $d) {
				$va_files = caBatchFindMatchingMedia($d, is_array($ps_value) ? $ps_value['tmp_name'] : $ps_value, ['matchMode' => caGetOption('matchMode', $pa_options,'FILE_NAME'), 'matchType' => caGetOption('matchType', $pa_options, null), 'log' => caGetOption('log', $pa_options, null)]);
				foreach($va_files as $vs_file) {
					if (preg_match("!(SynoResource|SynoEA)!", $vs_file)) { continue; } // skip Synology res files
					// While a web request is served, a file found through a symbolic link leading out of the upload directories is ignored
					if ($is_web_request && !caResolveMediaImportPath($vs_file, ['user_id' => caGetImportRequestUserID()])) { continue; }
			
					$ps_value = $vs_file;
					break(2);
				}
			}
		}
		
		$media_source_options = ['mediaVolumes' => (bool)caGetOption('allowMediaFromVolumes', $pa_options, false)];
		if (
			$is_web_request
			&&
			((is_string($ps_value) && ($ps_value !== '')) || (is_array($ps_value) && is_string($ps_value['tmp_name'] ?? null) && ($ps_value['tmp_name'] !== '')))
			&&
			is_null(caGetAcceptableMediaSource($ps_value, $media_source_options))
		) {
			// Refused source. The answer depends only on the form of the value, never on whether the designated file
			// exists: a path, "~user/...", URL, stream wrapper or array is refused with an error; a bare name that was not
			// found in the upload directories is ignored, as it always was
			if (is_array($ps_value) || preg_match('!(/|\\\\|^~|^[A-Za-z][A-Za-z0-9+.\-]+:)!', $ps_value)) {
				$this->postError(1970, _t('%1: the file must be uploaded, or chosen in your upload directory or in the import directory', $pa_element_info['displayLabel'] ?? ''), 'FileAttributeValue->parseValue()');
				return false;
			}
			$ps_value = null;
		}
		
		if (
			(is_array($ps_value) && $ps_value['_uploaded_file'] && file_exists($ps_value['tmp_name']) && (filesize($ps_value['tmp_name']) > 0))
			||
			(is_string($ps_value) && ($vb_is_file_path = file_exists($ps_value)))
			||
			(is_string($ps_value) && ($vb_is_file_path = isURL($ps_value)))
			||
			(is_string($ps_value) && ($vb_is_user_media = preg_match("!^".caGetUserDirectoryName()."/!", $ps_value)))
		) {
			// got file
			if ($is_web_request) {
				// The value may come from the request: only a file uploaded with it, a file in the user's own upload directory,
				// in the import directory, or an allowed URL, may be read; media volumes only for internal copies (see caGetAcceptableMediaSource())
				if (is_null($checked_value = caGetAcceptableMediaSource($ps_value, $media_source_options))) {
					$this->postError(1970, _t('%1: the file must be uploaded, or chosen in your upload directory or in the import directory', $pa_element_info['displayLabel'] ?? ''), 'FileAttributeValue->parseValue()');
					return false;
				}
				if (is_string($checked_value) && !$vb_is_user_media) { $ps_value = $checked_value; $vb_is_file_path = true; }	// "~user/..." form checked, kept as is
			}
			$vs_original_name = pathinfo(caGetOption('original_filename', $pa_options, null), PATHINFO_BASENAME);
			if ($vb_is_user_media) {
				$vb_is_file_path = true;
				if (!is_readable($vs_tmp_directory = Configuration::load()->get('media_uploader_root_directory'))) {
					return null;
				}
				$ps_value = "{$vs_tmp_directory}/{$ps_value}";
			}
			if ($vb_is_file_path) {
				return array(
					'value_blob' => $ps_value,
					'value_longtext2' => $vs_original_name ? $vs_original_name : pathinfo($ps_value, PATHINFO_BASENAME),
					'value_decimal1' => null,
					'value_decimal2' => null,
					'_file' => true			// this tells the ca_attribute_values (which is the caller) to treat value_blob as a path to a file to be ingested
				);
			} else {
				return array(
					'value_blob' => $ps_value['tmp_name'],
					'value_longtext2' => $ps_value['name'],
					'value_decimal1' => null,
					'value_decimal2' => null,
					'_file' => true			// this tells the ca_attribute_values (which is the caller) to treat value_blob as a path to a file to be ingested
				);
			}
		} else {
			//$this->postError(1970, _t('No file uploaded'), 'FileAttributeValue->parseValue()');
			//return false;
		}
		return array(
			'value_blob' => $this->ops_file_data,
			'value_longtext2' => $this->ops_file_original_name,
			'value_decimal1' => null,
			'value_decimal2' => null,
			'_dont_save' => true
		);
	}
	# ------------------------------------------------------------------
	/**
	 * Return HTML form element for editing.
	 *
	 * @param array $pa_element_info An array of information about the metadata element being edited
	 * @param array $pa_options array Options include:
	 *			class = the CSS class to apply to all visible form elements [Default=lookupBg]
	 *			width = the width of the form element [Default=field width defined in metadata element definition]
	 *			height = the height of the form element [Default=field height defined in metadata element definition]
	 *
	 * @return string
	 */
	public function htmlFormElement($pa_element_info, $pa_options=null) {
		// TODO: this should be prettier
		$vs_element = '<div '._caHTMLMakeAttributeString(['class' => caGetOption('class', $pa_options, null)]).'>';
		$vs_element .= '<div id="{fieldNamePrefix}'.$pa_element_info['element_id'].'_{n}_content">{'.$pa_element_info['element_id'].'}</div>';
		
		$vs_element .= caHTMLCHeckboxInput('{fieldNamePrefix}'.$pa_element_info['element_id'].'_{n}_clear', ['value' => 1, 'data-exclude' => 1, 'id' => '{fieldNamePrefix}'.$pa_element_info['element_id'].'_{n}_clear_control']).' '._t('Clear');
		$vs_element .= '<div id="{fieldNamePrefix}upload_control_{n}" class="attributeFileDownloadControl">'._t("Set file").': <input type="file" name="{fieldNamePrefix}'.$pa_element_info['element_id'].'_{n}"></div>' ;

		if(caGetOption('forSimpleForm', $pa_options, false)) {
			$vs_element .= "<div style='float: left;'>".urlDecode(caNavLink($pa_options['request'], caNavIcon(__CA_NAV_ICON_DOWNLOAD__, 1, array('align' => 'middle')), '', $pa_options['request']->getModulePath(), $pa_options['request']->getController(), 'DownloadAttributeFile', array('download' => 1, 'value_id' => "{{".$pa_element_info['element_id']."_value_id}}"), array('class' => 'attributeDownloadButton')))."</div>";
		}
		$vs_element .= '</div>';
		
		$vs_element .= "
			<script>
				jQuery(document).ready(function() {
					if(jQuery('#{fieldNamePrefix}".$pa_element_info['element_id']."_{n}_content').html() == 0) {
						jQuery('#{fieldNamePrefix}".$pa_element_info['element_id']."_{n}_clear_control').hide();
					}
				});
			</script>
		";
		return $vs_element;
	}
	# ------------------------------------------------------------------
	public function getAvailableSettings($pa_element_info=null) {
		global $_ca_attribute_settings;
		
		return $_ca_attribute_settings['FileAttributeValue'];
	}
	# ------------------------------------------------------------------
	/**
	 * Returns name of field in ca_attribute_values to use for sort operations
	 * 
	 * @return string Name of sort field
	 */
	public function sortField() {
		return null;
	}
	# ------------------------------------------------------------------
	/**
	 * Returns name of field in ca_attribute_values to use for query operations
	 *
	 * @return string Name of sort field
	 */
	public function queryFields() : ?array {
		return ['value_longtext1'] ?? null;
	}
	# ------------------------------------------------------------------
	/**
	 * Returns constant for file attribute value
	 * 
	 * @return int Attribute value type code
	 */
	public function getType() {
		return __CA_ATTRIBUTE_VALUE_FILE__;
	}
	# ------------------------------------------------------------------
	/**
	 * Check if value is empty. 
	 *
	 * @return bool
	 */
	public function isEmpty() : bool {
		return (strlen($this->ops_file_data) === 0);
	}
	# ------------------------------------------------------------------
}
