<?php
/* ----------------------------------------------------------------------
 * prepopulatePlugin.php
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2014-2026 Whirl-i-Gig
 * This file originally contributed 2014 by Gaia Resources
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
require_once(__CA_APP_DIR__."/plugins/prepopulate/lib/applyPrepopulateRulesTool.php");

class prepopulatePlugin extends BaseApplicationPlugin {
	# --------------------------------------------------------------------------------------------
	/**
	 *
	 */
	private $used_for = [];
	
	private $log;
	
	private static $run_dependencies;
	
	# --------------------------------------------------------------------------------------------
	/**
	 * Plugin config
	 * @var Configuration
	 */
	var $opo_plugin_config = null;
	# --------------------------------------------------------------------------------------------
	public function __construct($ps_plugin_path) {
		$this->description = _t('This plugin allows prepopulating field values based on display templates. See %1 for more info.', 'http://docs.collectiveaccess.org/Prepopulate');
		parent::__construct();
		
		$this->log = caGetLogger(['logLevel' => 'INFO']);

		$this->opo_plugin_config = Configuration::load($ps_plugin_path . DIRECTORY_SEPARATOR . 'conf' . DIRECTORY_SEPARATOR . 'prepopulate.conf');
	}
	# --------------------------------------------------------------------------------------------
	/**
	 *
	 */
	public function checkStatus() {
		return array(
			'description' => $this->getDescription(),
			'errors' => array(),
			'warnings' => array(),
			'available' => (bool) $this->opo_plugin_config->get('enabled')
		);
	}
	# --------------------------------------------------------------------------------------------
	public function hookBeforeInsertItem(&$pa_params) {
		if($this->opo_plugin_config->get('enabled') && !caGetOption('for_duplication', $pa_params, false)) {
			$this->prepopulateFields($pa_params, ['hook' => 'beforeInsert', 'use' => 'beforeInsert']);
		}
		return $pa_params;
	}
	public function hookInsertItem(&$pa_params) {
		if($this->opo_plugin_config->get('enabled') && !caGetOption('for_duplication', $pa_params, false)) {
			$this->prepopulateFields($pa_params, ['hook' => 'insertItem', 'use' => 'insert']);
		}
		return $pa_params;
	}
	public function hookUpdateItem(&$pa_params) {
		if($this->opo_plugin_config->get('enabled') && !caGetOption('for_duplication', $pa_params, false)) {
			$this->prepopulateFields($pa_params, ['hook' => 'updateItem', 'use' => 'update']);
		}
		return $pa_params;
	}
	# --------------------------------------------------------------------------------------------
	public function hookSaveItem(&$pa_params) {
		if($this->opo_plugin_config->get('enabled') && !caGetOption('for_duplication', $pa_params, false)) {
			$this->prepopulateFields($pa_params, ['hook' => 'saveItem', 'use' => 'save']);
		}
		return $pa_params;
	}
	# --------------------------------------------------------------------------------------------
	public function hookEditItem(&$pa_params) {
		if ($this->opo_plugin_config->get('enabled') && !caGetOption('for_duplication', $pa_params, false)) {
			$this->prepopulateFields($pa_params, ['hook' => 'editItem', 'use' => 'edit']);
		}
		return $pa_params;
	}
	# --------------------------------------------------------------------------------------------
	public function hookDataPostImport(&$pa_params) {
		if ($this->opo_plugin_config->get('enabled') && !caGetOption('for_duplication', $pa_params, false)) {
			$pa_params['instance'] = $pa_params['subject'];
			$this->prepopulateFields($pa_params, ['hook' => 'dataPostImport', 'use' => 'import']);
		}
		return $pa_params;
	}
	# --------------------------------------------------------------------------------------------
	/**
	 *
	 */
	public function hookCLICaUtilsGetCommands(&$pa_params) {
	    $pa_params['Maintenance']['apply_prepopulate_rules'] = [
	    	'Command' => 'apply-prepopulate-rules',
            'Options' => [
                        'restrictToTables|T-s' => _t('Apply rules only on specified tables. You can include multiple tables with a comma separated list (Ex: --restrictToTables="ca_objects,ca_entities"). Cannot be used with excludeTables'),
                        'excludeTables|t-s' => _t('Don\'t apply rules on specified tables. You can exclude multiple tables with a comma separated list (Ex: --excludeTables="ca_objects,ca_entities"). Cannot be used with restrictToTables'),
                        'restrictToRules|R-s' => _t('Apply only specified rules. You can include multiple rules with a comma separated list (Ex: --restrictToRules="rule1,rule2"). Cannot be used with excludeRules'),
                        'excludeRules|r-s' => _t('Don\'t apply specified rules. You can exclude multiple rules with a comma separated list (Ex: --excludeRules="rule1,rule2"). Cannot be used with restrictToRules'),
                        'findQuery|F-s' => _t("Accept an associative array of key and values in json format. Key can be an intrinsic or a metadata, used without table identifier. Ex: --findQuery='{\"idno\":\"foo\"}' to apply the rules to every record where idno=foo")],
	        'Help' => _t('Applies rules defined in prepopulate.conf to all relevant records.'),
	        'ShortHelp' => _t('Applies rules defined in prepopulate.conf to all relevant records.'),
	    ];
	    return $pa_params;
	}
	# -------------------------------------------------------
    /**
     * Run commands from CLI caUtils
     */
    public function hookCLICaUtilsGetToolWithSettings(&$pa_params) {
        $tool = new applyPrepopulateRulesTool(['prepopulateInstance' => $this]);
        $tool->setSettings($pa_params[1]);
        $tool->setMode($pa_params[2]);

        $pa_params['tool'] = $tool;
        return $pa_params;
    }
	# --------------------------------------------------------------------------------------------
	/**
	 * Prepopulate record fields according to rules in prepopulate.conf
	 *
	 * @param array $params Plugin paramters, including the table instance to prepopulate
	 * @param array $options Options array. Available options are:
	 * 		prepopulateConfig = override path to prepopulate.conf, e.g. for testing purposes
	 *		hook = indicates what triggered application: "save" or "edit"
     *      restrictToRules = used with CLI, an array of rules to apply
     *      excludeRules = used with CLI, an array of rules to not apply
	 * @return bool success or not
	 */
	public function prepopulateFields(&$params, $options=null) {
		global $g_ui_locale_id;
		$locale_id = $g_ui_locale_id ?? (defined('__CA_DEFAULT_LOCALE__') ? ca_locales::codeToID(__CA_DEFAULT_LOCALE__) : 1);
		if(!($t_instance = caGetOption('instance', $params, null))) { 
			$this->log->logDebug("[prepopulateFields()] aborting because no instance was passed");
			return false; 
		}
		//
		$t_parent = null;
		$id = $t_instance->getPrimaryKey();
		if($force_values = !$id) {
			if(isset($params['request']) && ($parent_id = $params['request']->getParameter('parent_id', pInteger))) {
				$table = $t_instance->tableName();
				$t_parent = $table::findAsInstance($parent_id);
			}
		}
		$forced_values = caGetOption('forced_values', $params, []);
		
		if($vs_prepopulate_cfg = caGetOption('prepopulateConfig', $options, caGetOption('prepopulateConfig', $params, null))) {
			$this->opo_plugin_config = Configuration::load($vs_prepopulate_cfg);
		}

		$hook = caGetOption('hook', $options, null, ['forceLowercase' => true]);
		$use = caGetOption('use', $options, null);
		if(!is_null($use)) { $use = strtolower($use); }
		if($this->used_for["{$id}::{$use}"] ?? false) { return null; }	// already ran
		$this->used_for["{$id}::{$use}"] = true;
		
		$default_prepop_on_insert  = (bool)$this->opo_plugin_config->get('prepopulate_fields_on_insert');
		$default_prepop_on_update  = (bool)$this->opo_plugin_config->get('prepopulate_fields_on_update');
		$default_prepop_on_save  = (bool)$this->opo_plugin_config->get('prepopulate_fields_on_save');
		$default_prepop_on_edit  = (bool)$this->opo_plugin_config->get('prepopulate_fields_on_edit');
		$default_prepop_before_insert = (bool)$this->opo_plugin_config->get('prepopulate_fields_before_insert');
		$default_prepop_on_import = (bool)$this->opo_plugin_config->get('prepopulate_fields_on_import');
		
		$va_rules = $this->opo_plugin_config->get('prepopulate_rules');
		if (!$va_rules || (!is_array($va_rules)) || (sizeof($va_rules)<1)) { 
			$this->log->logDebug("[prepopulateFields()] aborting because no rules are set");
			return false; 
		}

        if (isset($options['restrictToRules']) && strlen($options['restrictToRules'])) {
            $restrictToRules = explode(",", $options['restrictToRules']);
            // Intersect between all rules and restricted rules. It will ignore the ones that doesn't exists
            $va_rules_filtered = [];
            foreach ($restrictToRules as $res_rules) {
                if (is_array($va_rules[$res_rules]))
                    $va_rules_filtered[] = $va_rules[$res_rules];
            }
            $va_rules=$va_rules_filtered;
        } elseif(isset($options['excludeRules']) && strlen($options['excludeRules'])) {
            $excludeRules = explode(",", $options['excludeRules']);
            // Difference between all rules and excluded rules. It will ignore the ones that doesn't exists
            $va_rules_filtered = [];
            foreach ($va_rules as $rule_key => $rule) {
                if (!(in_array($rule_key,$excludeRules)))
                    $va_rules_filtered[$rule_key] = $rule;
            }
            $va_rules = $va_rules_filtered;
        }

        // Check again that, after filters, $va_rules array is not empty. This time will return true, because it's just skipping a record
        if (!$va_rules || (!is_array($va_rules)) || (sizeof($va_rules)<1)) { return true; }

		// we need to unset the form timestamp to disable the 'Changes have been made since you loaded this data' warning when we update() $this
		// the warning makes sense because an update()/insert() is called before we arrive here but after the form_timestamp ... but we chose to ignore it
		//$vn_timestamp = $_REQUEST['form_timestamp'];
		//unset($_REQUEST['form_timestamp']);

		$vb_we_set_transaction = false;
		if (!$t_instance->inTransaction()) {
			$t_instance->setTransaction(new Transaction($t_instance->getDb()));
			$vb_we_set_transaction = true;
		}

		// process rules
		$va_expression_vars = []; // we only process those if and when we need them
		
		$dependencies = [];
		foreach($va_rules as $vs_rule_key => $va_rule) {
			if($t_instance->tableName() != $va_rule['table']) { 
				if(is_array($va_rule['dependencies'] ?? null)) {
					foreach($va_rule['dependencies']  as $dtable => $dinfo) {
						if(!Datamodel::tableExists($dtable)) { continue; }
						if($t_instance->tableName() !== $dtable) { continue; }
						if(is_array($dinfo['restrictToTypes'] ?? null)) {
							$rtypes = caMakeTypeIDList($t_instance->tableName(), $dinfo['restrictToTypes']);
							if(!in_array($t_instance->getTypeID(), $rtypes)) { continue; }
						}
						$ids = $t_instance->get("{$va_rule['table']}.".Datamodel::primaryKey($va_rule['table']), ['restrictToTypes' => $va_rule['restrictToTypes'] ?? null, 'restrictToRelationshipTypes' => $dinfo['restrictToRelationshipTypes'] ?? null, 'returnAsArray' => true]);
					
						$use = $dinfo['useFor'] ?? $options['use'];
						if($use && !is_array($use)) { $use = [$use]; }
						
						foreach($use as $u) {
							$dependencies[$va_rule['table']][$u] = array_unique(array_merge($dependencies[$dtable][$u] ?? [], $ids ?? []));
						}
					}
				}
				continue; 
			}
			$useFor = caGetOption('useFor', $va_rule, null);
			if ($useFor && !is_array($useFor)) { $useFor = [$useFor]; }
			$useFor = is_array($useFor) ? array_map(function($v) { return strtolower($v); }, $useFor) : null;
			if (is_array($useFor) && !is_null($use) && !in_array($use, $useFor, true)) {
				continue;
			} elseif(!$useFor) {
				if (($use === 'insert') && !$default_prepop_on_insert && !$default_prepop_on_save) { continue; }
				if (($use === 'update') && !$default_prepop_on_update && !$default_prepop_on_save) { continue; }
				if (($use === 'edit') && !$default_prepop_on_edit) { continue; }
				if (($use === 'save') && !$default_prepop_on_save) { continue; }
				if (($use === 'beforeinsert') && !$default_prepop_before_insert) { continue; }
				if (($use === 'import') && !$default_prepop_on_import) { continue; }
			}
			$vs_mode = strtolower(caGetOption('mode', $va_rule, 'merge'));

			// check target
			$vs_target = caGetOption('target', $va_rule, null);
			if(strlen($vs_target)<1) { $this->log->logDebug("[prepopulateFields()] skipping rule $vs_rule_key because target is not set"); continue; }

			$vb_is_relationship_rule = Datamodel::tableExists($vs_target);
            if (!$vb_is_relationship_rule) {
            	$vs_source = caGetOption('source', $va_rule, null);

                // check template
                $vs_template = caGetOption('template', $va_rule, null);
                if((strlen($vs_template) < 1) && (strlen($vs_source) < 1)) { $this->log->logDebug("[prepopulateFields()] skipping rule $vs_rule_key because template is not set"); continue; }
            }
            $vs_context = caGetOption('context', $va_rule, null);

			// respect restrictToTypes option
			if(($va_rule['restrictToTypes'] ?? null) && is_array($va_rule['restrictToTypes']) && (sizeof($va_rule['restrictToTypes']) > 0)) {
				if(!in_array($t_instance->getTypeCode(), $va_rule['restrictToTypes'])) {
					$this->log->logDebug("[prepopulateFields()] skipping rule $vs_rule_key because current record type ".$t_instance->getTypeCode()." is not in restrictToTypes");
					continue;
				}
			}

			// skip this rule if expression is true
			if(($va_rule['skipIfExpression'] ?? null) && (strlen($va_rule['skipIfExpression'])>0)) {
				$va_tags = caGetTemplateTags($va_rule['skipIfExpression']);

				foreach($va_tags as $vs_tag) {
					$tinfo = caParseTagOptions($vs_tag);
					$tag_proc = $tinfo['tag'];
					if(!isset($va_expression_vars[$vs_tag])) {
						$va_expression_vars[$vs_tag] = $t_instance->get($tag_proc, array_merge(['returnIdno' => true, 'delimiter' => ';'], $tinfo['options'] ?? []));
					}
				}
				
				if(ExpressionParser::evaluate($va_rule['skipIfExpression'] ?? null, $va_expression_vars)) {
					$this->log->logDebug("[prepopulateFields()] skipping rule $vs_rule_key because skipIfExpression evaluated true");
					continue;
				}
			}
			
			if(is_array($va_rule['onChange'] ?? null)) {
				foreach($va_rule['onChange'] as $bundle => $cinfo) {
					if($t_instance->valueDidChange($bundle, ['when' => 'anytime'])) {
						$old_value = $t_instance->get($bundle, ['modifier' => 'previousvalue', 'convertCodesToIdno' => true]);
						$cur_value = $t_instance->get($bundle, ['convertCodesToIdno' => true]);
					 	if($old_value != $cur_value) {
							if(is_array($cinfo['originalValues']) && sizeof($cinfo['originalValues'])) {
								if(!in_array($old_value, $cinfo['originalValues'], true)) {
									$this->log->logDebug("[prepopulateFields()] skipping rule {$vs_rule_key} because onChange originalValues list for bundle {$bundle} did not contain value '{$old_value}'");
									continue(2);
								}
							}
							if(is_array($cinfo['newValues']) && sizeof($cinfo['newValues'])) {
								if(!in_array($cur_value, $cinfo['newValues'], true)) {
									$this->log->logDebug("[prepopulateFields()] skipping rule {$vs_rule_key} because onChange newValues list for bundle {$bundle} did not contain value '{$cur_value}'");
									continue(2);
								}
							}
						}
					} else {
						continue(2);
					}
				}
			}

			$vs_value = null;
            if (!$vb_is_relationship_rule) {
                // evaluate template
                if($t_parent) { $vs_template = str_replace(".parent.", ".", $vs_template); }
                
                if($t_instance->isLoaded()) {
               		$vs_value = caProcessTemplateForIDs($vs_template, $t_instance->tableNum(), [$t_parent ? $t_parent->getPrimaryKey() : $t_instance->getPrimaryKey()], array('path' => true));
               	} else {
               		$values = $t_instance->getFieldValuesArray();
               		foreach($values as $k => $x) {
               			$values[$t_instance->tableName().'.'.$k] = $x;
               		}
               		$vs_value = caProcessTemplate($vs_template, $values);
               	}
                $this->log->logDebug("[prepopulateFields()] processed template for rule $vs_rule_key value is: ".$vs_value);
            }

			// inject into target
			$va_parts = explode('.', $vs_target);

			if ((sizeof($va_parts) == 1) && $vb_is_relationship_rule) {    // clone relationships
			    if (($vs_mode === 'addifempty') && $t_instance->hasRelationshipsWith($vs_target)) {
			        $this->log->logDebug("[prepopulateFields()] skipped rule {$vs_rule_key} because mode is addIfEmpty and it already has {$vs_target} relationships.");
			        continue;
			    }

			    $va_rels = null;
			    $va_instance_rel_ids = [];

                $va_restrict_to_relationship_types = caGetOption('restrictToRelationshipTypes', $va_rule, null);
                $va_exclude_relationship_types = caGetOption('excludeRelationshipTypes', $va_rule, null);
                $va_restrict_to_related_types = caGetOption('restrictToRelatedTypes', $va_rule, null);
                $va_exclude_related_types = caGetOption('excludeRelatedTypes', $va_rule, null);

			    switch($vs_context) {
			        case 'parent':
			        	if($force_values) {
			        		$va_rels = $t_parent ? $t_parent->getRelatedItems($vs_target, ['showCurrentOnly' => caGetOption('currentOnly', $va_rule, false)]) : [];
			        	} else {
							$t_parent = Datamodel::getInstance($t_instance->tableName());
							if (($vn_parent_id = $t_instance->get($t_instance->getProperty('HIERARCHY_PARENT_ID_FLD'))) && $t_parent->load($vn_parent_id)) {

								$va_rels = $t_parent->getRelatedItems($vs_target, ['showCurrentOnly' => caGetOption('currentOnly', $va_rule, false)]);
							}
						}
			            break;
			         case 'children':
			         	if($force_values) { break; }
			            if($t_instance->getPrimaryKey()) {
                            $va_child_ids = $t_instance->getHierarchy($t_instance->getPrimaryKey(), ['idsOnly' => true]);
                            if (is_array($va_child_ids) && sizeof($va_child_ids)) {
                                 $va_rels = $t_parent->getRelatedItems($vs_target, ['row_ids' => $va_child_ids, 'showCurrentOnly' => caGetOption('currentOnly', $va_rule, false)]);
                            }
                        }
			            break;
			         case 'related':
			         	if($force_values) { break; }
			            if($t_instance->getPrimaryKey()) {
                            $va_rel_ids = $t_instance->get($t_instance->tableName().'.related.'.$t_instance->primaryKey(), ['idsOnly' => true, 'returnAsArray' => true]);

                            if (is_array($va_rel_ids) && sizeof($va_rel_ids)) {
                                 $va_rels = $t_parent->getRelatedItems($vs_target, ['row_ids' => $va_rel_ids, 'showCurrentOnly' => caGetOption('currentOnly', $va_rule, false)]);
                            }
                        }
			            break;
			        case 'static':
			         	if($force_values) { break; }
			         	if(!($t_target = $vs_target::findAsInstance(['idno' => $va_rule['template']]))) { break; }
			         	$va_rels = [
			         		[
			         			'relationship_type_code' => $va_rule['relationship_type'] ?? null,
			         			'effective_date' => _t('now'),
			         			$t_target->primaryKey() => $t_target->getPrimaryKey()
			         		]
			         	];
			        	break;
			    }

			    if (is_array($va_rels)) {
                    foreach($va_rels as $va_rel) {
                        if (is_array($va_restrict_to_relationship_types) && sizeof($va_restrict_to_relationship_types) && !in_array($va_rel['relationship_type_code'], $va_restrict_to_relationship_types)) { continue; }
                        if (is_array($va_exclude_relationship_types) && sizeof($va_exclude_relationship_types) && in_array($va_rel['relationship_type_code'], $va_exclude_relationship_types)) { continue; }

                        $va_related_types = caMakeTypeList($vs_target, [$va_rel['item_type_id']]);
                        if (is_array($va_restrict_to_related_types) && sizeof($va_restrict_to_related_types) && sizeof(array_intersect($va_related_types, $va_restrict_to_related_types))) { continue; }
                        if (is_array($va_exclude_related_types) && sizeof($va_exclude_related_types) && !sizeof(array_intersect($va_related_types, $va_exclude_related_types))) { continue; }

						if($force_values) {
							$forced_values[$vs_target][] = $va_rel;
						} else {
							$vn_target_id = $va_rel[Datamodel::primaryKey($vs_target)];
							if (!($va_existing_rel_ids = $t_instance->relationshipExists($vs_target, $vn_target_id, $va_rel['relationship_type_code'], $va_rel['effective_date']))) {
								if ($t = $t_instance->addRelationship($vs_target, $vn_target_id, $va_rel['relationship_type_code'], $va_rel['effective_date'])) {
									$va_instance_rel_ids[] = $t->getPrimaryKey();
								} else {
									$this->log->logDebug("[prepopulateFields()] could not add {$vs_target} relationship");
								}
							} else {
								$va_instance_rel_ids = array_merge($va_instance_rel_ids, $va_existing_rel_ids);
							}
						}
                    }

                    if (($vs_mode === 'overwrite') && !$force_values) {
                        // remove rels that aren't in target
                        if (is_array($va_instance_rels = $t_instance->getRelatedItems($vs_target))) {
                            foreach($va_instance_rels as $va_instance_rel) {
                                if (!in_array($va_instance_rel['relation_id'], $va_instance_rel_ids)) {
                                    if (!$t_instance->removeRelationship($vs_target, $va_instance_rel['relation_id'])) {
                                        $this->log->logDebug("[prepopulateFields()] could not delete {$vs_target} relationship in overwrite mode");
                                    }
                                }
                            }
                        }
                    }
                }
// intrinsic or simple (non-container) attribute
			} elseif(sizeof($va_parts) == 2) {
// intrinsic
				if($t_instance->hasField($va_parts[1])) {
					switch($vs_mode) {
						case 'overwrite': // always set
							if($force_values) {
								$forced_values[$va_parts[1]] = $vs_value;
							} else {
								$t_instance->set($va_parts[1], $vs_value);
							}
							break;
						case 'overwriteifset': // set if value is not empty
						    if(strlen($vs_value) > 0) {
						    	if($force_values) {
									$forced_values[$va_parts[1]] = $vs_value;
								} else {
							   		$t_instance->set($va_parts[1], $vs_value);
							   	}
							}
							break;
						case 'addifempty':
						default:
							if($force_values) {
								$forced_values[$va_parts[1]] = $vs_value;
							} elseif(!$t_instance->get($va_parts[1])) {
								$t_instance->set($va_parts[1], $vs_value);
							} else {
								$this->log->logDebug("[prepopulateFields()] rule {$vs_rule_key}: intrinsic skipped because it already has value and mode is addIfEmpty or merge");
							}
							break;
					}
// attribute/element
				} elseif($t_instance->hasElement($va_parts[1])) {
					$datatype = ca_metadata_elements::getElementDatatype($va_parts[1]);

					$va_attributes = $t_instance->getAttributesByElement($va_parts[1]) ?? [];

					$va_source_map = caGetOption('sourceMap', $va_rule, null);
					$omit_from_isset_check = caGetOption('omitFromIsSetCheck', $va_rule, []);

					if($force_values) { $vs_source = str_replace(".parent.", ".", $vs_source); }

					if (($datatype == 0) && $vs_source) { // full container clone using "source" rather than template
						if (is_array($source_values = $t_parent ? $t_parent->get($vs_source, ['returnWithStructure' => true]) : $t_instance->get($vs_source, ['returnWithStructure' => true]))) {

							$isset = false;
							foreach($va_attributes as $attr) {
								foreach($attr->getValues() as $v) {
									$element_code = $v->getElementCode();
									$element_value = trim($v->getDisplayValue());
									
									if(in_array($element_code, $omit_from_isset_check, true)) { continue; }
									if(is_array($va_source_map) && sizeof($va_source_map) && !array_key_exists($element_code, $va_source_map)) { continue; }

									if (strlen($element_value) > 0) { $isset = true; break(2); }
								}
							}
							if (($vs_mode == 'addifempty') && $isset) { continue; }
							if (($vs_mode == 'overwriteifset') && !$isset) { continue; }

							$i = 0;
							
							if(!$force_values) {
								$t_instance->removeAttributes($va_parts[1]);
								$t_instance->update(['force' => true, 'hooks' => false]);

								if($t_instance->numErrors()) {
									$this->log->logDebug(_t("[prepopulateFields()] error while removing old values during copy of containers: %1", join("; ", $t_instance->getErrors())));
								}
							}
							
                            foreach($source_values as $source_value) {
    							foreach($source_value as $attr_id => $attr) {
    								if (($vs_mode == 'merge') && (sizeof($va_attributes)>0)) {
    									// Merge mode
    									// Make a temporary copy of the original attribute
    									foreach($va_attributes[$i]->getValues() as $v) {
    											$map_attr[$v->getElementCode()]=$v->getDisplayValue();
    									}

    									// Check if there is a sourceMap
    									if(is_array($va_source_map) && sizeof($va_source_map)) {
    										// SourceMap present, copy only the values from the sourceMap when the target is null
    										foreach($va_source_map as $sk => $sv) {
    											if (strlen($attr[$sk]>0) && (strlen($map_attr[$sv]) == 0))
    													$map_attr[$sv] = $attr[$sk];
    										}
    									} else {
    										// SourceMap not present, copy only the values from the source when the target is null
    										foreach($map_attr as $k => $v) {
    											if ((strlen($attr[$k])>0) && (strlen($v)==0))
    												$map_attr[$k]=$attr[$k];
    										}
    									}
    									$attr = $map_attr;
    								} elseif(is_array($va_source_map) && sizeof($va_source_map)) {
    									// Overwrite mode
    									$map_attr = [];
    									foreach($va_source_map as $sk => $sv) {
    										$map_attr[$sv] = $attr[$sk];
    									}
    									$attr = $map_attr;
    								}
    								
    								if($force_values) {
    									$forced_values[$va_parts[1]][] = $attr;
    								} else {
										if ($i == 0) {
											$t_instance->replaceAttribute($attr, $va_parts[1]);
										} else {
											$t_instance->addAttribute($attr, $va_parts[1]);
										}
										if($t_instance->numErrors()) {
											$this->log->logDebug(_t("[prepopulateFields()] error during copy of containers: %1", join("; ", $t_instance->getErrors())));
										}
									}
    								$i++;
    							}
    						}
                        }
					} else {
						if(!$force_values) {
							if((sizeof($va_attributes)>1) && ($vs_mode !== 'addifempty')) {
								$t_instance->removeAttributes($va_parts[1]);
							}
						}
						$attr = [
							$va_parts[1] => $vs_value,
							'locale_id' => $locale_id
						];
						switch($vs_mode) {
							case 'overwrite': // always replace first value we find
								
								if($force_values) {
									$forced_values[$va_parts[1]][] = $attr;
								} else {
									$t_instance->replaceAttribute($attr, $va_parts[1]);
								}
								break;
							case 'overwriteifset':
								if(strlen($vs_value) > 0) {
									if($force_values) {
										$forced_values[$va_parts[1]][] = $attr;
									} else {
										$t_instance->replaceAttribute($attr, $va_parts[1]);
									}
								}
								break;
							default:
							case 'addifempty': // only add value if none exists
								if($force_values) {
									$forced_values[$va_parts[1]][] = $attr;
								} elseif(!$t_instance->get($vs_target)) {
									$t_instance->replaceAttribute($attr, $va_parts[1]);
								}
								break;
						}
					}
				}
// "container"
			} elseif(sizeof($va_parts)==3) {
// actual container
				if($t_instance->hasElement($va_parts[1])) {
					$va_attr = $t_instance->getAttributesByElement($va_parts[1]) ?? [];
					switch (sizeof($va_attr)) {
						case 1:
							switch ($vs_mode) {
								case 'overwrite':
									$vo_attr = array_pop($va_attr);
									$va_value = array($va_parts[2] => $vs_value);

                                    $vb_is_set = false;
									foreach ($vo_attr->getValues() as $o_val) {
										if ($o_val->getElementCode() != $va_parts[2]) {
											$va_value[$o_val->getElementCode()] = $v = $o_val->getDisplayValue(['idsOnly' => true]);
											$vb_is_set = true;
										}
									}
                                    if (($vs_mode === 'overwrite') || $vb_is_set) {
                                    	if($force_values) {
											$forced_values[$va_parts[1]][] = $va_value;
									    } else {
									    	$t_instance->_editAttribute($vo_attr->getAttributeID(), $va_value, $t_instance->getTransaction());
										}
									}
									break;
								case 'overwriteifset':
									$vo_attr = array_pop($va_attr);
									$va_value = array($va_parts[2] => $vs_value);

                                    $vb_is_set = false;
									foreach ($vo_attr->getValues() as $o_val) {
										if ($o_val->getElementCode() != $va_parts[2]) {
											if (strlen($v) > 0) {
												$va_value[$o_val->getElementCode()] = $v = $o_val->getDisplayValue(['idsOnly' => true]);
												$vb_is_set = true;
											}
										}
									}
                                    if (($vs_mode === 'overwrite') || $vb_is_set) {
                                    	if($force_values) {
                                    		$forced_values[$va_parts[1]][] = $va_value;
                                    	} else {
									  		$t_instance->_editAttribute($vo_attr->getAttributeID(), $va_value, $t_instance->getTransaction());
									  	}
									}
									break;
								case 'addifempty':
									$vo_attr = array_pop($va_attr);
									$va_value = array($va_parts[2] => $vs_value);
									$vb_update = false;
									foreach ($vo_attr->getValues() as $o_val) {
										if ($o_val->getElementCode() != $va_parts[2]) {
											$va_value[$o_val->getElementCode()] = $o_val->getDisplayValue(['idsOnly' => true]);
										} elseif (!$o_val->getDisplayValue()) {
											$vb_update = true;
										}
									}

									if ($vb_update) {
										if($force_values) {
											$forced_values[$va_parts[1]][] = $va_value;
										} else {
											$t_instance->editAttribute($vo_attr->getAttributeID(), $va_parts[1], $va_value);
										}
									}
									break;
								default:
									$this->log->logDebug("[prepopulateFields()] unsupported mode {$vs_mode} for target bundle");
									break;
							}
							break;
						case 0: // if no container value exists, always add it (ignoring mode)
							$t_instance->addAttribute(array(
								$va_parts[2] => $vs_value,
								'locale_id' => $locale_id
							), $va_parts[1]);
							break;
						default:
							$this->log->logDebug("[prepopulateFields()] containers with multiple values are not supported");
							break;
					}
// labels
				} elseif($va_parts[1] == 'preferred_labels' || $va_parts[1] == 'nonpreferred_labels') {
					$vb_preferred = ($va_parts[1] == 'preferred_labels');
					if (!($t_label = Datamodel::getInstanceByTableName($t_instance->getLabelTableName(), true))) { continue; }
					if(!$t_label->hasField($va_parts[2])) { continue; }

					$c = $t_instance->getLabelCount($vb_preferred, $locale_id, ['omitBlanks' => true]);
					switch($c) {
						case 0: // if no value exists, always add it (ignoring mode)
							if($force_values) {
								$forced_values[$va_parts[1]][] = [$va_parts[2] => $vs_value, 'locale_id' => $locale_id];
							} else {
								$t_instance->replaceLabel(array(	// use replaceLabel() in case a blank label exists
									$va_parts[2] => $vs_value,
								), $locale_id, null, $vb_preferred);
							}
							break;
						case 1:
							switch ($vs_mode) {
								case 'overwrite':
								case 'overwriteifset':
								case 'addifempty':
								    $va_labels = $force_values ? [] : caExtractValuesByUserLocale($t_instance->getLabels(null, $vb_preferred ? __CA_LABEL_TYPE_PREFERRED__ : __CA_LABEL_TYPE_NONPREFERRED__));

									if (sizeof($va_labels)) {
										$va_labels = caExtractValuesByUserLocale($va_labels);
										$va_label = array_shift($va_labels);

										$label_fld = $t_instance->getLabelDisplayField();
							            $is_blank = (isset($va_label[$label_fld]) && ($va_label[$label_fld] == '['._t('BLANK').']'));

										$vb_update = false;
										if($vs_mode == 'overwrite') {
											$va_label[$va_parts[2]] = $vs_value;
											$vb_update = true;
										} elseif(($vs_mode == 'overwriteifset') && (strlen($vs_value) > 0))  {
                                            $va_label[$va_parts[2]] = $vs_value;
                                            $vb_update = true;
										} else {
										    $l = trim($va_label[$va_parts[2]]);
											if((strlen($l) == 0) || ($is_blank)) { // in addifempty mode only edit label when field is not set
												$va_label[$va_parts[2]] = $vs_value;
												$vb_update = true;
											}
										}

										if($vb_update) {
											unset($va_label['source_info']);
											$t_instance->editLabel(
												$va_label['label_id'], $va_label, $locale_id, null, $vb_preferred
											);
										}
									} elseif($force_values) {
										$forced_values[$va_parts[1]][] = [$va_parts[2] => $vs_value, 'locale_id' => $locale_id];
									} elseif (($vs_mode !== 'overwriteifset') || (strlen($vs_value) > 0)) {
										$t_instance->addLabel(array(
											$va_parts[2] => $vs_value,
										), $locale_id, null, $vb_preferred);
									}
									break;
								default:
									$this->log->logDebug("[prepopulateFields()] unsupported mode {$vs_mode} for target bundle");
									break;
							}
							break;
						default:
							$this->log->logDebug("[prepopulateFields()] records with multiple labels are not supported");
							break;
					}
				}
			}
		}
		
		if($force_values) {
			foreach($forced_values as $k => $v) {
				if($t_instance->hasField($k)) {
					unset($forced_values[$k]);
					$t_instance->set($k, $v);
				}
			}
			$params['forced_values'] = $forced_values;
		} elseif ($t_instance->attributesChanged() || (count($t_instance->getChangedFieldValuesArray()) > 0)) {
			if(isset($_REQUEST['form_timestamp']) && ($_REQUEST['form_timestamp'] > 0)) { $_REQUEST['form_timestamp'] = time(); }
			$t_instance->update(['force' => true, 'hooks' => false]);
			if($t_instance->numErrors() > 0) {
				foreach($t_instance->getErrors() as $vs_error) {
					$this->log->logDebug("[prepopulateFields()] there was an error while updating the record: ".$vs_error);
				}
				if ($vb_we_set_transaction) { $t_instance->removeTransaction(false); }
				return false;
			}
		}
		
		// Dependencies?
		if(is_array($dependencies) && sizeof($dependencies)) { 
			foreach($dependencies as $dtable => $by_use) {
				foreach($by_use as $use => $dids) {
					foreach($dids as $did) {
						if($t_dep = $dtable::findAsInstance($did)) { 
							if(self::$run_dependencies[$dtable][$use][$did] ?? false) { continue; }
							$dparams = ['instance' => $t_dep];
							
							$this->prepopulateFields($dparams, array_merge($options, ['use' => $use ?? $options['use'] ?? 'save']));
							self::$run_dependencies[$dtable][$use][$did] = true;
						}
					}
				}
			}
		}
		

		if ($vb_we_set_transaction) { $t_instance->removeTransaction(true); }
		return true;
	}
	# --------------------------------------------------------------------------------------------
}
