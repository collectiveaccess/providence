<?php
/* ----------------------------------------------------------------------
 * themes/default/views/find/ca_objects_list_with_thumbnail_html.php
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
$t_display			= $this->getVar('t_display');
$display_list 		= $this->getVar('display_list');
$result 			= $this->getVar('result');
$items_per_page 	= $this->getVar('current_items_per_page');
$current_sort 		= $this->getVar('current_sort');
$default_action		= $this->getVar('default_action');
$ar					= $this->getVar('access_restrictions');
$current_sort_dir   = $this->getVar('current_sort_direction');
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
?>
				<th class='list-header-nosort'>
					<?= _t("thumbnails"); ?>
				</th>
<?php
				$id_count = 0;
				foreach($display_list as $display_item) {
					$display_item['display'] = $display_item['display'] ?? null;
					$display_item['bundle_sort'] = $display_item['bundle_sort'] ?? null;

					$item_display_str =
						((mb_strlen($display_item['display']) > 30) ? strip_tags(mb_substr($display_item['display'], 0, 27))."..." : $display_item['display']);

					if ($display_item['is_sortable'] ?? false) {
						if ($current_sort == ($display_item['bundle_sort'] ?? null)) {
							if($current_sort_dir == 'desc') {
								$th_class = 'list-header-sorted-desc';
								$new_sort_direction = 'asc';
							} else {
								$th_class = 'list-header-sorted-asc';
								$new_sort_direction = 'desc';
							}

							print "<th class='{$th_class}'><span id='listHeader".$id_count."'><nobr>".
							      caNavLink($this->request, $item_display_str, '', $this->request->getModulePath(), $this->request->getController(), 'Index', array('sort' => $display_item['bundle_sort'] ?? null, 'direction' => $new_sort_direction))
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

			while(($item_count < $items_per_page) && $result->nextHit()) {
				$object_id = $result->get('object_id');

				($i == 2) ? $i = 0 : "";
?>
				<tr <?= ($i ==1) ? "class='odd'" : ""; ?>>
					<td class="addItemToSetControl">
						<input type='checkbox' name='add_to_set_ids' value='<?= (int)$object_id; ?>' class="addItemToSetControl" />
						<div><?= $start + $item_count + 1; ?></div>
					</td>
					<td style='width:5%;'><?= caEditorLink($this->request, caNavIcon(__CA_NAV_ICON_EDIT__, 2), '', 'ca_objects', $object_id, [], []); ?></td>

<?php
					if($this->getVar('show_deleted_status')) {
?>
					<td style='width:5%;'>
						<?= (bool)$result->get('deleted') ? _t('Yes') : ''; ?>
					</td>
<?php				
					}
					$tmp = $result->getMediaTags(
						'ca_object_representations.media',
						'thumbnail'
					);

					if (sizeof($tmp) == 0) {
						$tmp[] = "<span style='opacity: 0.3;'>".caNavIcon(__CA_NAV_ICON_OVERVIEW__, "64px")."</span>";
					}

					print "<td style='width:120px; text-align:center;'>".
					      caEditorLink(
						      $this->request,
						      array_shift($tmp),
						      '',
						      'ca_objects',
						      $object_id
					      ).
					      "</td>";


					foreach($display_list as $placement_id => $info) {
						print "<td><div class='result-content'>".$t_display->getDisplayValue($result, ($placement_id > 0) ? $placement_id : $info['bundle_name'] ?? null, array_merge(array('request' => $this->request), is_array($info['settings'] ?? null) ? $info['settings'] : []))."</div></td>";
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
					<td colspan="3" class="listtableTotals"><?= _t('Totals'); ?></td>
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
					<td colspan="<?= sizeof($display_list) + 3; ?>" class="listtableAggregateTotals"><?= $bottom_line_totals; ?></td>
				</tr>
				<?php
			}
			?>
			</tfoot>
		</table>
	</form><!--end caFindResultsForm -->
</div><!--end scrollingResults -->

