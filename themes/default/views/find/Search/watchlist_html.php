<?php
/* ----------------------------------------------------------------------
 * themes/default/views/find/Search/watchlist_html.php :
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
$t_subject 			= $this->getVar('t_subject');
$o_result_context 	= $this->getVar('result_context');

$watchlist_source_select = caHTMLSelect('source', 
	[
		_t('all') => 'from_results',
		_t('checked') => 'from_checked'
	], 
	[
		'id' => 'caWatchlistSource', 'class' => 'searchWatchlistsSelect watchlistSource',
		'onChange' => 'return caUpdateForAddToWatchList();'
	],
	['value' => null]
);
?>
<h3 class='searchSaved'><?= _t("Add to watchlist"); ?>:
	<div id="searchWatchlistTools">
		<form id="caAddToWatchlistFromResults">
			<?= $watchlist_source_select; ?>
			<a href='#' onclick="return caAddToWatchListFromResults();" class="button"><?= _t('%1', caNavIcon(__CA_NAV_ICON_GO__, '18px', ['aria-description' => _t('Save to watchlist')])); ?></a>
	
			<?= caBusyIndicatorIcon($this->request, ['id' => 'caWatchListRequestIndicator']); ?>
		</form>
	</div>
</h3>


<script>
	function caAddToWatchListFromResults() {
		jQuery("#caWatchRequestIndicator").show();
		
		jQuery.post(
			'<?= caNavUrl($this->request, $this->request->getModulePath(), $this->request->getController(), 'addToWatchlist'); ?>', 
			{ 
				source: jQuery('#caWatchlistSource').val(),
				item_ids: caGetSelectedItemIDsToAddToSet().join(';'),
				csrfToken: <?= json_encode(caGenerateCSRFToken($this->request)); ?>
			}, 
			function(res) {
				jQuery("#caWatchRequestIndicator").hide();
				
				const header = <?= json_encode(_t('Add to watchlist')); ?>;
					
				if (res['status'] === 'ok') { 
					if (jQuery('#caCreateSetBatchEdit').prop('checked')) {
						window.location = '<?= caNavUrl($this->request, 'batch', 'Editor', 'Edit', []); ?>/id/ca_sets:' + res['set_id'];
					} else {
						let item_type_name;
						if (res['num_items_added'] == 1) {
							item_type_name = <?= json_encode($t_subject->getProperty('NAME_SINGULAR')); ?>;
						} else {
							item_type_name = <?= json_encode($t_subject->getProperty('NAME_PLURAL')); ?>;
						}
						let msg = <?= json_encode(_t('Added ^num_items ^item_type_name'));?>;
		
						if (res['num_items_already_present'] > 0) { 
							msg += <?= json_encode(_t('<br/>(^num_dupes were already in the watchlist.)')); ?>;
							msg = msg.replace('^num_dupes', res['num_items_already_present']);
						}
						
						msg = msg.replace('^num_items', res['num_items_added']);
						msg = msg.replace('^item_type_name', item_type_name);
						
						jQuery.jGrowl(msg, { header: header }); 
						jQuery('#caFindResultsForm .addItemToSetControl').attr('checked', false);
					}
				} else { 
					jQuery.jGrowl(res['error'], { header: header });
				};
			},
			'json'
		);
	}
	
	function caUpdateForAddToWatchList() {
		const inventoryToolsAreVisible = jQuery('#searchInventoryTools').is(':visible');
		const searchToolsAreVisible = jQuery('#searchSetTools').is(':visible');
		const source = jQuery('#caWatchlistSource').val();
		console.log(searchToolsAreVisible, inventoryToolsAreVisible, source);
		if(!inventoryToolsAreVisible && !searchToolsAreVisible) {
			if(source == 'from_checked') {
				jQuery("input.addItemToSetControl").show(); 
			} else {
				jQuery("input.addItemToSetControl").hide();
			}
		}
	}
</script>
