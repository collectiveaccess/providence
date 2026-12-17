<?php
/* ----------------------------------------------------------------------
 * manage/watched_items_list_html.php :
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
$watched_items = $this->getVar('watched_items');
$max_items_to_display = $this->getVar('max_items_to_display');

if(sizeof($watched_items) > 0){
?>
<div class="sectionBox">
<?php 
print caFormControlBox(
		'',
		'',
		"<a href='#' onclick='jQuery(\"#WatchedItemsListForm\").attr(\"action\", \"".caNavUrl($this->request, 'manage', 'WatchedItems', 'Delete')."\").submit();' class='form-button'><span class='delete'>".caNavIcon(__CA_NAV_ICON_DELETE__, 2)." "._t('Delete selected')."</span></a>"
	); 
?>
	<form id="WatchedItemsListForm">
<?php
		$target_ids = [];
		foreach($watched_items as $table => $items_by_type){
			$t_instance = Datamodel::getInstance($table, true);

			foreach($items_by_type as $type_code => $items) {
				$breakout = ($type_code !== '__all__');
				$key = $table.($breakout ? ":{$type_code}" : '');
				
				$target_ids[] = $target_id = "{$table}_{$type_code}";
				$count = sizeof($items);
?>
	
		<div class="quickSearchResultHeader rounded" >
			<?= caUcFirstUTF8Safe($t_instance->getProperty('NAME_PLURAL')).($breakout ? ': '.$t_instance->getTypeName($type_code, ['useSingular' => false]) : ''); ?>
		
			<div class="quickSearchFullResultsLink">
				<?= caNavLink($this->request, caNavIcon(__CA_NAV_ICON_BATCH_EDIT__, '18px'), '', 'batch', 'Editor', 'edit', ['title' => 'id', 'search' => 'Watchlist:'.$key], ['title' => _t('Batch edit'), 'aria-label' => _t('Batch edit')]); ?>
				<?= caSearchLink($this->request, caNavIcon(__CA_NAV_ICON_FULL_RESULTS__, 2), '', $table, "Watchlist:{$type_code}", [], ['title' => _t('View as search'), 'aria-label' => _t('View as search')]); ?>
			</div>
			
			<a href='#' style="text-decoration:none; color:#333;" id='show<?= $target_id; ?>' onclick='return caWatchlistShowHideResults("show", "<?= $target_id; ?>");'><?= $info['displayname']." ({$count})"; ?> <?= caNavIcon(__CA_NAV_ICON_EXPAND__, '18px'); ?></a>
			<a href='#' id='hide<?= $target_id; ?>' style='display:none; text-decoration:none; color:#333;' onclick='return caWatchlistShowHideResults("hide", "<?= $target_id; ?>");'><?= $info['displayname']." ({$count})"; ?> <?= caNavIcon(__CA_NAV_ICON_COLLAPSE__, '18px'); ?></a>
		</div>
	<div class="quickSearchHalfWidthResults" id='<?= $target_id; ?>_results' style="display:none;">
		<table id="caItemList<?= $target_id; ?>" class="listtable">
			<thead>
				<tr>
					<th class="list-header-unsorted"><?= _t('Name'); ?></th>
					<th><?= _t('Identifier'); ?></th>
<?php
	if($breakout) {
?>
					<th><?= _t('Type'); ?></th>
<?php
	}
?>
					<th><?= _t('Last modified'); ?></th>
					<th class="{sorter: false} list-header-nosort"><input type='checkbox' name='record' value='' id='watchItemSelectAllControl<?= $type_code; ?>' class='watchItemControl' onchange="jQuery('.watchItemControl<?= $type_code; ?>').prop('checked', jQuery('#watchItemSelectAllControl<?= $type_code; ?>').prop('checked'));"/></th>
				</tr>
			</thead>
			<tbody>
<?php
				foreach($items as $i => $item) {
					if($i >= $max_items_to_display) {
?>
						<tr>
							<td colspan="<?= ($breakout ? "5" : "4"); ?>">
								<em><?= caSearchLink($this->request, _t('... and %1 more', ($count - $max_items_to_display)), '', $table, "Watchlist:{$type_code}"); ?></em>
							</td>
						</tr>
<?php
						break; 
					}
?>
					<tr>
						<td><?= caEditorLink($this->request, $item["label"] ?? "???", '', $table, $item["row_id"]);?></td>				
						<td><?= $item['idno']; ?></td>
<?php
	if($breakout) {
?>						<td><?= $item['type']; ?></td>
<?php
	}
?>
						<td><?= $item['last_modified']; ?></td>
						<td style="width:15px;">
							<input type="checkbox" class="watchItemControl<?= $type_code; ?>" name="watch_id[]" value="<?= $item["watch_id"]; ?>">
						</td>
					</tr>	
<?php

				}
?>
			</tbody>
		</table>
	</div>
<?php
	}
}
?>
	</form>
</div><!-- end sectionBox -->

<script language="JavaScript" type="text/javascript">
	jQuery(document).ready(function(){
		jQuery('#caItemList').caFormatListTable();
		caWatchlistShowHideResults('show', <?= json_encode(array_shift($target_ids)); ?>);
	});

	function caWatchlistShowHideResults(m, t) {
		if (m == 'show') {
			jQuery("#" + t + "_results").slideDown(250); 
			jQuery("#show" + t).hide(); 
			jQuery("#hide" + t).show(); 
		} else {
			jQuery("#" + t + "_results").slideUp(250); 
			jQuery("#show" + t).show(); 
			jQuery("#hide" + t).hide(); 
		}	
		return false;
	}
</script>
<?php
}
