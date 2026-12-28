<?php
/** ---------------------------------------------------------------------
 * app/lib/Media/MediaVolumes.php :
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2003-2026 Whirl-i-Gig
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
 * @subpackage Media
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License version 3
 *
 * ----------------------------------------------------------------------
 */
require_once(__CA_LIB_DIR__."/Configuration.php");

$_MEDIA_VOLUME_INSTANCE_CACHE = null;

class MediaVolumes {
	var $o_info;  # contains loaded volume information
	
	# ------------------------------------------------
	/**
	 *
	 */
	static public function load() {
		global $_MEDIA_VOLUME_INSTANCE_CACHE;
		if (!$_MEDIA_VOLUME_INSTANCE_CACHE) {
			$_MEDIA_VOLUME_INSTANCE_CACHE = new MediaVolumes();
		}
		return $_MEDIA_VOLUME_INSTANCE_CACHE;
	}
	# ------------------------------------------------
	/**
	 *
	 */
	public function __construct() {
		$this->o_info = Configuration::load('media_volumes.conf');
	}
	# ------------------------------------------------
	/**
	 * Returns block of information as associative array for given volume
	 */
	public function getVolumeInformation($ps_volume) {
		if (!$this->o_info) { return null; }
		if ($volume_info = $this->o_info->getAssoc($ps_volume)) {
			return $volume_info;
		} else {
			return null;
		}
	}
	# ------------------------------------------------
	/**
	 *
	 */
	public function getAllVolumeInformation() {
		if (!$this->o_info) { return null; }
		$keys = $this->o_info->getAssocKeys();
		
		$info = [];
		foreach($keys as $key) {
			$info[$key] = $this->getVolumeInformation($key);
		}
		
		return $info;
	}
	# ------------------------------------------------
	/**
	 *
	 */
	public function getVolumePaths(?array $options=null) {
		if (!$this->o_info) { return null; }
		$keys = $this->o_info->getAssocKeys();
		
		$real = caGetOption('realPaths', $options, true);
		$paths = [];
		foreach($keys as $key) {
			$info = $this->getVolumeInformation($key);
			$paths[] = $real ? realpath($info['absolutePath']) : $info['absolutePath'];
		}
		
		return array_unique($paths);
	}
	# ------------------------------------------------
}
