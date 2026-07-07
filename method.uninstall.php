<?php
if (!defined('CMS_VERSION')) exit;
$this->RemovePermission(ModuleUsage::MANAGE_PERM);
$dict = NewDataDictionary($this->GetDb());
$dict->ExecuteSQLArray($dict->DropTableSQL(CMS_DB_PREFIX.'module_usage_report'));
