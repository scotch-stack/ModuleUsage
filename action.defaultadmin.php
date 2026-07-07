<?php
if (!defined('CMS_VERSION')) exit;
if (!$this->CheckPermission(ModuleUsage::MANAGE_PERM)) { echo $this->ShowErrors($this->Lang('permissiondenied')); return; }
$cached = $this->GetCachedReport();
if ($cached === null) {
    $report = (new ModuleUsageScanner($this->GetDb()))->scan();
    $this->SaveCachedReport($report);
    $cached = $this->GetCachedReport();
} else {
    $report = $cached['report'];
}
$view = isset($params['view']) && $params['view'] === 'location' ? 'location' : 'module';
$location_report = ['pages' => [], 'templates' => []];

foreach ($report as $row) {
    $module_label = $row['module'];
    if (!empty($row['required_by'])) {
        $module_label .= ' (' . $this->Lang('required_by') . ': ' . implode(', ', $row['required_by']) . ')';
    }
    foreach ($row['pages'] as $page) {
        $key = (string)$page['id'];
        if (!isset($location_report['pages'][$key])) {
            $location_report['pages'][$key] = $page + ['modules' => []];
        }
        $location_report['pages'][$key]['modules'][$row['module']] = $module_label;
    }
    foreach ($row['templates'] as $template) {
        $key = (string)$template['id'];
        if (!isset($location_report['templates'][$key])) {
            $location_report['templates'][$key] = $template + ['modules' => []];
        }
        $location_report['templates'][$key]['modules'][$row['module']] = $module_label;
    }
}
foreach ($location_report as &$locations) {
    foreach ($locations as &$location) {
        natcasesort($location['modules']);
        $location['modules'] = array_values($location['modules']);
    }
    unset($location);
    uasort($locations, function ($a, $b) { return strnatcasecmp($a['name'], $b['name']); });
    $locations = array_values($locations);
}
unset($locations);
$smarty = cmsms()->GetSmarty();
$tpl = $smarty->CreateTemplate($this->GetTemplateResource('defaultadmin.tpl'), null, null, $smarty);
$tpl->assign('mod', $this);
$tpl->assign('report', $report);
$tpl->assign('location_report', $location_report);
$tpl->assign('view', $view);
$tpl->assign('generated', $cached ? $cached['generated'] : '');
$tpl->assign('module_view_link', $this->CreateLink($id, 'defaultadmin', $returnid, $this->Lang('view_by_module'), ['view' => 'module']));
$tpl->assign('location_view_link', $this->CreateLink($id, 'defaultadmin', $returnid, $this->Lang('view_by_location'), ['view' => 'location']));
$tpl->assign('refresh_link', $this->CreateLink($id, 'refreshreport', $returnid, $this->Lang('refresh_report'), ['view' => $view], '', false, false, 'class="pagebutton"'));
$tpl->display();
