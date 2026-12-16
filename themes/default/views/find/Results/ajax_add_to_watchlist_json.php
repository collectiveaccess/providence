<?php
/* ----------------------------------------------------------------------
 * themes/default/views/find/results/ajax_add_to_watchlist_json.php :
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2026 Whirl-i-Gig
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
if ($error = $this->getVar('error')) {
	print json_encode(['status' => 'error', 'error' => $error]);
} else {
	print json_encode([
		'status' 						=> 'ok', 
		'num_items_added' 				=> $this->getVar('num_items_added') ?? 0,
		'num_items_already_present' 	=> $this->getVar('num_items_already_present') ?? 0
	]);
}
