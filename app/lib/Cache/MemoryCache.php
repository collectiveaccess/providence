<?php
/** ---------------------------------------------------------------------
 * app/lib/Cache/MemoryCache.php : provides fast in-memory caching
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

class MemoryCache {
	# ------------------------------------------------
	private static $opa_caches = array();
	# ------------------------------------------------
	/**
	 * Fetches an entry from the cache.
	 * @param string $key
	 * @param string $namespace
	 * @return mixed The cached data or FALSE, if no cache entry exists for the given key.
	 * @throws MemoryCacheInvalidParameterException
	 */
	public static function fetch($key, $namespace='default') {
		if(!$namespace) { throw new MemoryCacheInvalidParameterException('Namespace cannot be empty'); }

		if(!strlen($key)) { throw new MemoryCacheInvalidParameterException('Key cannot be empty'); }

		if(isset(self::$opa_caches[$namespace][$key])) {
			return self::$opa_caches[$namespace][$key];
		} else {
			return null;
		}
	}
	# ------------------------------------------------
	/**
	 * Puts data into the cache. Overwrites existing items!
	 * @param string $key
	 * @param mixed $data
	 * @param string $namespace
	 * @return bool success state
	 * @throws MemoryCacheInvalidParameterException
	 */
	public static function save($key, $data, $namespace='default') {
		if(!$namespace) { throw new MemoryCacheInvalidParameterException('Namespace cannot be empty'); }

		if(!strlen($key)) { throw new MemoryCacheInvalidParameterException('Key cannot be empty'); }

		self::$opa_caches[$namespace][$key] = $data;
		return true;
	}
	# ------------------------------------------------
	/**
	 * Test if an entry exists in the cache.
	 * @param string $key
	 * @param string $namespace
	 * @return bool
	 * @throws MemoryCacheInvalidParameterException
	 */
	public static function contains($key, $namespace='default') {
		if(!$namespace) { throw new MemoryCacheInvalidParameterException('Namespace cannot be empty'); }

		if(!strlen($key)) { throw new MemoryCacheInvalidParameterException('Key cannot be empty'); }

		return (isset(self::$opa_caches[$namespace]) && array_key_exists($key, self::$opa_caches[$namespace]));
	}
	# ------------------------------------------------
	/**
	 * Remove a given key from cache
	 * @param string $key
	 * @param string $namespace
	 * @return bool success state
	 * @throws MemoryCacheInvalidParameterException
	 */
	public static function delete($key, $namespace='default') {
		if(!$namespace) { throw new MemoryCacheInvalidParameterException('Namespace cannot be empty'); }
		if(!strlen($key)) { throw new MemoryCacheInvalidParameterException('Key cannot be empty'); }

		if(!isset(self::$opa_caches[$namespace])) { return false; }

		if(array_key_exists($key, self::$opa_caches[$namespace])) {
			unset(self::$opa_caches[$namespace][$key]);
			return true;
		} else {
			return false;
		}
	}
	# ------------------------------------------------
	/**
	 * Get number of items for a given namespace. Compared to other cache operations this is very slow so use with caution!
	 * @param string $namespace
	 * @return int
	 * @throws MemoryCacheInvalidParameterException
	 */
	public static function itemCountForNamespace($namespace='default') {
		if(!$namespace) { throw new MemoryCacheInvalidParameterException('Namespace cannot be empty'); }

		if(is_array(self::$opa_caches[$namespace] ?? null)) {
			return sizeof(self::$opa_caches[$namespace]);
		} else {
			return 0;
		}
	}
	# ------------------------------------------------
	/**
	 * Flush cache
	 * @param string|null $namespace Optional namespace definition. If given, only this namespace is wiped.
	 * @throws MemoryCacheInvalidParameterException
	 */
	public static function flush($namespace=null) {
		if(!$namespace) {
			self::$opa_caches = array();
		} else {
			if(!is_string($namespace)) { throw new MemoryCacheInvalidParameterException('Namespace has to be a string'); }
			self::$opa_caches[$namespace] = array();
		}
	}
	# ------------------------------------------------
}

class MemoryCacheInvalidParameterException extends Exception {}
