<?php
if (!defined('CMS_VERSION')) exit;
if (!$this->CheckPermission(ModuleUsage::MANAGE_PERM)) {
    echo $this->ShowErrors($this->Lang('permissiondenied'));
    return;
}

$report = (new ModuleUsageScanner($this->GetDb()))->scan();
$this->SaveCachedReport($report);
$view = isset($params['view']) && $params['view'] === 'location' ? 'location' : 'module';
$this->Redirect($id, 'defaultadmin', $returnid, ['view'=>$view, 'refreshed'=>1]);
