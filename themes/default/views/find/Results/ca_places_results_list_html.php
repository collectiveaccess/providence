<?php
/* ----------------------------------------------------------------------
 * themes/default/views/find/ca_places_list_html.php 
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
 * ----------------------------------------------------------------------
 */
if (!$this->getVar('no_hierarchies_defined')) { 
	$t_display				= $this->getVar('t_display');
	$display_list 			= $this->getVar('display_list');
	$result 				= $this->getVar('result');
	$items_per_page 		= $this->getVar('current_items_per_page');
	$mode 					= $this->getVar('mode');
	$type_list 				= $this->getVar('type_list');
	$current_sort 			= $this->getVar('current_sort');
	$default_action			= $this->getVar('default_action');
	$ar						= $this->getVar('access_restrictions');
	$current_sort_dir    	= $this->getVar('current_sort_direction');
	$start				= (int)$this->getVar('start');
?>	
<div id="scrollingResults">
	<form id="caFindResultsForm">
		<table class="listtable">
			<thead>
			<tr>
			<th class='list-header-nosort addItemToSetControl'>
				<input type='checkbox' name='record' value='' id='addItemToSetSelectAllControl' class='addItemToSetControl' onchange="jQuery('input.addItemToSetControl').prop('checked', (jQuery('#addItemToSetSelectAllControl').prop('checked') == true));"/>
			</th>
			<th class='list-header-nosort'>
				<?= ($default_action	== "Edit" ? _t("Edit") : _t("View")); ?>
			</th>
<?php
			if($this->getVar('show_deleted_status')) { 
?>
			<th class='list-header-nosort'>
				<?= _t("Deleted?"); ?>
			</th>
<?php
			}
			$id_count = 0;
			foreach($display_list as $display_item) {
				$item_display_str =
					((mb_strlen($display_item['display']) > 30) ? strip_tags(mb_substr($display_item['display'], 0, 27))."..." : $display_item['display']);

				if ($display_item['is_sortable']) {
					if ($current_sort == $display_item['bundle_sort']) {
						if($current_sort_dir == 'desc') {
							$th_class = 'list-header-sorted-desc';
							$new_sort_direction = 'asc';
						} else {
							$th_class = 'list-header-sorted-asc';
							$new_sort_direction = 'desc';
						}

						print "<th class='{$th_class}'><span id='listHeader".$id_count."'><nobr>".
							caNavLink($this->request, $item_display_str, '', $this->request->getModulePath(), $this->request->getController(), 'Index', array('sort' => $display_item['bundle_sort'], 'direction' => $new_sort_direction))
							."</nobr></span></th>";
						TooltipManager::add('#listHeader'.$id_count , _t("Currently sorting by ").$display_item['display']);
					} else {
						print "<th class='list-header-unsorted'><span id='listHeader1".$id_count."'><nobr>".caNavLink($this->request, $item_display_str, '', $this->request->getModulePath(), $this->request->getController(), 'Index', array('sort' => $display_item['bundle_sort'])) ."</nobr></span></th>";
						TooltipManager::add('#listHeader1'.$id_count , _t("Click to sort by ").$display_item['display']);
					}
				} else {
					print "<th class='list-header-nosort'><span id='listHeader2".$id_count."'><nobr>". $item_display_str ."</nobr></span></th>";
					TooltipManager::add('#listHeader2'.$id_count , $display_item['display']);
				}
				$id_count++;
			}
?>
			</tr></thead><tbody>
<?php
			$i = 0;
			$item_count = 0;
			
			$w = floor(100/sizeof($display_list));
			while(($item_count < $items_per_page) && $result->nextHit()) {
				$place_id = (int)$result->get('place_id');
				
				($i == 2) ? $i = 0 : "";
?>
				<tr <?= ($i ==1) ? "class='odd'" : ""; ?>>
					<td class="addItemToSetControl">
						<input type='checkbox' name='add_to_set_ids' value='<?= (int)$place_id; ?>' class="addItemToSetControl" />
						<div><?= $start + $item_count + 1; ?></div>
					</td>
<?php
					print "<td style='width:".(($mode == 'search') ? '10' : '5')."%;'>".caEditorLink($this->request, caNavIcon(__CA_NAV_ICON_EDIT__, 2), '', 'ca_places', $place_id, []);
					if (($mode == 'search') && !$result->get('deleted')) { 
						print " <a href='#' onclick='caOpenBrowserWith({$place_id});'>".caNavIcon(__CA_NAV_ICON_HIER__, 2)."</a>";
					}
					print "</td>";	
					
					if($this->getVar('show_deleted_status')) {
?>
					<td style='width:5%;'>
						<?= (bool)$result->get('deleted') ? _t('Yes') : ''; ?>
					</td>
<?php				
					}
					foreach($display_list as $placement_id => $info) {
						print "<td><div class='result-content'>".$t_display->getDisplayValue($result, ($placement_id > 0) ? $placement_id : $info['bundle_name'], array_merge(array('request' => $this->request), is_array($info['settings']) ? $info['settings'] : array()))."</div></td>";
					}
?>	
				</tr>
<?php
				$i++;
				$item_count++;
			}
?>
		</tbody>
		<tfoot>
<?php
			if (is_array($bottom_line = $this->getVar('bottom_line'))) {
?>
					<tr>
						<td colspan="2" class="listtableTotals"><?= _t('Totals'); ?></td>
<?php
						foreach($bottom_line as $placement_id => $bottom_line_value) {
							print "<td>{$bottom_line_value}</td>";
						}
?>
					</tr>
<?php
			}
			if ($bottom_line_totals = $this->getVar('bottom_line_totals')) {
?>				
					<tr>
						<td colspan="<?= sizeof($display_list) + 2; ?>" class="listtableAggregateTotals"><?= $bottom_line_totals; ?></td>
					</tr>
<?php		
			}
?>
		</tfoot>
	</table>
	</form>
</div><!--end scrollingResults -->
<?php
}
