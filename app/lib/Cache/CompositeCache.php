<?php
/** ---------------------------------------------------------------------
 * app/lib/Cache/CompositeCache.php : provides simple combination of on-disk and in-memory caching
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2014-2026 Whirl-i-Gig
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
 * @subpackage Cache
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License version 3
 *
 * ----------------------------------------------------------------------
 */

require_once(__CA_LIB_DIR__.'/Cache/MemoryCache.php');
require_once(__CA_LIB_DIR__.'/Cache/ExternalCache.php');

class CompositeCache {
	# ------------------------------------------------
	/**
	 * Fetches an entry from the cache.
	 * @param string $key
	 * @param string $namespace
	 * @return mixed The cached data or NULL, if no cache entry exists for the given key.
	 */
	public static function fetch($key, $namespace='default') {
		if(MemoryCache::contains($key, $namespace)) {
			return MemoryCache::fetch($key, $namespace);
		}

		if(ExternalCache::contains($key, $namespace)) {
			// copy data into 'L1' cache so that subsequent fetch() and contain() calls are fast
			$vm_data = ExternalCache::fetch($key, $namespace);
			MemoryCache::save($key, $vm_data, $namespace);
			return $vm_data;
		}

		return null;
	}
	# ------------------------------------------------
	/**
	 * Puts data into the cache. Overwrites existing items!
	 * @param string $key
	 * @param mixed $data
	 * @param string $namespace
	 * @param int $ttl
	 * @return bool success state
	 */
	public static function save($key, $data, $namespace='default', $ttl=false) {
		MemoryCache::save($key, $data, $namespace);
		ExternalCache::save($key, $data, $namespace, $ttl);

		return true;
	}
	# ------------------------------------------------
	/**
	 * Test if an entry exists in the cache.
	 * @param string $key
	 * @param string $namespace
	 * @return bool
	 */
	public static function contains($key, $namespace='default') {
		if(MemoryCache::contains($key, $namespace)) {
			return true;
		}

		if(ExternalCache::contains($key, $namespace)) {
			return true;
		}

		return false;
	}
	# ------------------------------------------------
	/**
	 * Remove a given key from cache
	 * @param string $key
	 * @param string $namespace
	 * @return bool success state
	 */
	public static function delete($key, $namespace='default') {
		MemoryCache::delete($key, $namespace);
		ExternalCache::delete($key, $namespace);

		return true;
	}
	# ------------------------------------------------
	/**
	 * Flush whole cache, both in-memory and on-disk. Use with caution!
	 * Note that namespace restriction will only apply to in-memory cache
	 *
	 * @param string $namespace 
	 */
	public static function flush($namespace=null) {
		MemoryCache::flush($namespace);
		ExternalCache::flush($namespace);
	}
	# ------------------------------------------------
}

