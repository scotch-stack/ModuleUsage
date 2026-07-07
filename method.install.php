<?php
if (!defined('CMS_VERSION')) exit;
$this->CreatePermission(ModuleUsage::MANAGE_PERM, 'Module Usage - View report');

$dict = NewDataDictionary($this->GetDb());
$sql = $dict->CreateTableSQL(CMS_DB_PREFIX.'module_usage_report', 'id I KEY, report_data X NOTNULL, generated T NOTNULL', ['mysql'=>'ENGINE=InnoDB']);
$dict->ExecuteSQLArray($sql);
