<?php
/* ----------------------------------------------------------------------
 * views/find/quick_search_results.php : 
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
 $o_search_config = caGetSearchConfig();
 $o_app_config = Configuration::load();
 
 $search = $this->getVar('search');
 $searches = $this->getVar('searches');
 
 $sort_form = caFormTag($this->request, 'Index', 'QuickSearchSortForm', null , 'post', 'multipart/form-data', '_top', array('noCSRFToken' => true, 'disableUnsavedChangesWarning' => true));
 $sort_form .= _t('Sort by ').caHTMLSelect('sort', array(_t('name') => 'name', _t('relevance') => 'relevance', _t('idno') => 'idno'), array('onchange' => 'jQuery("#QuickSearchSortForm").submit();'), array('value' => $this->getVar('sort')));
 $sort_form .= "</form>";
 
 $has_results = (bool)array_reduce(array_keys($searches), function($c, $i) {
 	if($o_res = $this->getVar("{$i}_results")) {
 		$c += (int)$o_res->numHits();
 	}
 	return $c;
 }, 0);
 
 print $control_box = caFormControlBox(
		'<div class="quickSearchHeader">'.($has_results ? 
			_t("Top %1 results for <em>%2</em>", $this->getVar('maxNumberResults'), $this->getVar('search'))
			: 
			_t("No results found for <em>%1</em>", $this->getVar('search'))
		).'</div>', 
		'',
		$sort_form
	);
	
	$num_result_lists_to_display = 0;
	
?>

<div class="quickSearchContentArea">

<?php
	$visibility = (sizeof($searches) == 1) ? 'block' : 'none';
	foreach($searches as $target => $info) {
			$table = explode('/', $target);
			$table = $table[0]; $type = (isset($table[1])) ? $table[1] : null;
			
			$o_res = $this->getVar($target.'_results');
			$target_id = str_replace("/", "-", $target);

			if ($o_res->numHits() >= 1) { 
?>
				<div class="quickSearchResultHeader rounded" >
					<div class="quickSearchFullResultsLink"><?= caNavLink($this->request, caNavIcon(__CA_NAV_ICON_FULL_RESULTS__, 2), null, $info['searchModule'], $info['searchController'], $info['searchAction'], ["search" => caEscapeSearchForURL($search), 'type_id' => $type ? $type : '*'], ['title' => _t('Full results'), 'aria-label' => _t('Full results')]); ?></div>
					<a href='#' style="text-decoration:none; color:#333;" id='show<?= $target_id; ?>' onclick='return caQuickSearchShowHideResults("show", "<?= $target_id; ?>");'><?= $info['displayname']." (".$o_res->numHits().")"; ?> <?= caNavIcon(__CA_NAV_ICON_EXPAND__, '18px'); ?></a>
					<a href='#' id='hide<?= $target_id; ?>' style='display:none; text-decoration:none; color:#333;' onclick='return caQuickSearchShowHideResults("hide", "<?= $target_id; ?>");'><?= $info['displayname']." (".$o_res->numHits().")"; ?> <?= caNavIcon(__CA_NAV_ICON_COLLAPSE__, '18px'); ?></a>
				</div>
				<div class="quickSearchHalfWidthResults" id='<?= $target_id; ?>_results' style="display:none;">
					<ul class='quickSearchList'>
<?php
						$t_instance = Datamodel::getInstanceByTableName($table, true);
						$type_list = $t_instance->getTypeList();
						
						$show_labels = !(($table === 'ca_objects') && ($t_instance->getAppConfig()->get('ca_objects_dont_use_labels')));
						
						while($o_res->nextHit()) {
							$type = $t_instance->getTypeCode((int)$o_res->get($table.'.type_id'));
							if (!($template = $t_instance->getAppConfig()->get($table.'_'.$type.'_quicksearch_result_display_template'))) {
								$template = $t_instance->getAppConfig()->get($table.'_quicksearch_result_display_template');
							}
							
							if ($template) {
								print '<li class="quickSearchList">'.$o_res->getWithTemplate($template)."</li>\n";
							} else {
								$idno_display = trim($o_res->get($info['displayidno']));
							
								if ($show_labels) {
									$label = $o_res->get($table.'.preferred_labels');
								} else {
									$label = $idno_display;
									$idno_display = '';
								}
								$type_display = '';
								if (($type_id = trim($o_res->get($table.'.type_id'))) && $type_list[$type_id]) {
									$type_display = ' ['.$type_list[$type_id]['name_singular'].']';
								}
								
								print '<li class="quickSearchList">' .
									caEditorLink($this->request, $label, null, $table, $o_res->get($info['primary_key'])) .
									" ".($idno_display ? "({$idno_display})" : "") .
									" {$type_display}</li>\n";
							}
						}
	?>
					</ul>
					<div class="quickSearchResultHide"><a href='#' id='hide<?= $target_id; ?>' onclick='jQuery("#<?= $target_id; ?>_results").slideUp(250); jQuery("#show<?= $target_id; ?>").slideDown(1); jQuery("#hide<?= $target_id; ?>").hide(); return false;'> <?= caNavIcon(__CA_NAV_ICON_COLLAPSE__, 2); ?></a></div>
				</div>
<?php	
			} else {
				print "<div class='quickSearchNoResults rounded'>".$info['displayname']." (".$o_res->numHits().")"."</div>";
			}
	}
?>
</div>

<script type="text/javascript">
	function caQuickSearchShowHideResults(m, t) {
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
<?php
	if (!$o_app_config->get('quicksearch_dont_open_results_panel_automatically') && (sizeof($searches) > 0)) {
?>
		jQuery(document).ready(function() {
			caQuickSearchShowHideResults('show', '<?= str_replace("/", "-", array_shift(array_keys($searches))); ?>');
		});
<?php
	}
?>
</script>

<div class="editorBottomPadding"><!-- empty --></div>
