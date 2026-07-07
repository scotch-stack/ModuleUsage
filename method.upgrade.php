<?php
if (!defined('CMS_VERSION')) exit;

// Version 0.2.x adds the page/template report and dependency expansion. No schema changes
// are required; ensure the report permission exists on older installations.
$db = $this->GetDb();
$exists = $db->GetOne(
    'SELECT permission_id FROM ' . CMS_DB_PREFIX . 'permissions WHERE permission_name = ?',
    [ModuleUsage::MANAGE_PERM]
);
if (!$exists) {
    $this->CreatePermission(ModuleUsage::MANAGE_PERM, 'Module Usage - View report');
}

$table = CMS_DB_PREFIX.'module_usage_report';
$dict = NewDataDictionary($db);
$tables = array_map('strtolower', (array)$dict->MetaTables());
if (!in_array(strtolower($table), $tables, true)) {
    $sql = $dict->CreateTableSQL($table, 'id I KEY, report_data X NOTNULL, generated T NOTNULL', ['mysql'=>'ENGINE=InnoDB']);
    $dict->ExecuteSQLArray($sql);
}
