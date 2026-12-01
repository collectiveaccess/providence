<?php
/* ----------------------------------------------------------------------
 * views/editor/object_representations/screen_html.php : 
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2009-2023 Whirl-i-Gig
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
$t_rep 			= $this->getVar('t_subject');
$rep_id 		= $this->getVar('subject_id');

$can_edit	= $t_rep->isSaveable($this->request);
$can_delete	= $t_rep->isDeletable($this->request);

$rel_table		= $this->getVar('rel_table');
$rel_type_id	= $this->getVar('rel_type_id');
$rel_id			= $this->getVar('rel_id');

$control_box 	= caEditorFormControls($this, 'ObjectRepresentationEditorForm');

$forced_values 	= $this->getVar('forced_values') ?? [];

print $control_box;
?>
<div class="sectionBox">
<?php
	print caFormTag($this->request, 'Save/'.$this->request->getActionExtra().'/representation_id/'.$rep_id, 'ObjectRepresentationEditorForm', null, 'POST', 'multipart/form-data');
			$form_elements = $t_rep->getBundleFormHTMLForScreen($this->request->getActionExtra(), [
				'request' => $this->request, 
				'formName' => 'ObjectRepresentationEditorForm',
				'forcedValues' => $forced_values
			], $bundle_list);
			
			print join("\n", $form_elements);
			print $control_box; 
?>
			<input type='hidden' name='representation_id' value='<?= $rep_id; ?>'/>
			<input id='isSaveAndReturn' type='hidden' name='is_save_and_return' value='0'/>
			<input type='hidden' name='rel_table' value='<?= $rel_table; ?>'/>
			<input type='hidden' name='rel_type_id' value='<?= $rel_type_id; ?>'/>
			<input type='hidden' name='rel_id' value='<?= $rel_id; ?>'/>
<?php
			if($this->request->getParameter('rel', pInteger)) {
?>
				<input type='hidden' name='rel' value='1'/>
<?php
			}
?>
	</form>
</div>

<div class="editorBottomPadding"><!-- empty --></div>

<?= caSetupEditorScreenOverlays($this->request, $t_rep, $bundle_list); ?>
