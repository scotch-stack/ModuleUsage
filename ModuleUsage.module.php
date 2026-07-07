<?php
/*
 * Module Usage
 *
 * Admin-only CMS Made Simple module for reporting module use in frontend
 * pages and Design Manager templates.
 *
 * Author: John Scotcher, with AI assistance from ChatGPT Codex
 * Maintainer: John Scotcher, The CMS Made Simple Foundation
 * Copyright: 2026 John Scotcher, The CMS Made Simple Foundation
 * License: MIT
 */
if (!defined('CMS_VERSION')) exit;
final class ModuleUsage extends CMSModule
{
    const MANAGE_PERM = 'manage_moduleusage';
    public function GetName() { return 'ModuleUsage'; }
    public function GetFriendlyName() { return $this->Lang('friendlyname'); }
    public function GetVersion() { return '1.0.0'; }
    public function MinimumCMSVersion() { return '2.2.0'; }
    public function GetAuthor() { return 'John Scotcher, with AI assistance from ChatGPT Codex'; }
    public function GetAuthorEmail() { return 'john@cmsmadesimple.org'; }
    public function GetAdminDescription() { return $this->Lang('admindescription'); }
    public function GetAdminSection() { return 'extensions'; }
    public function GetHelp() { return $this->Lang('help'); }
    public function GetDependencies() { return []; }
    public function GetChangeLog() { return $this->Lang('changelog'); }
    public function UninstallPreMessage() { return $this->Lang('uninstall_pre_message'); }
    public function IsPluginModule() { return false; }
    public function HasAdmin() { return true; }
    public function LazyLoadAdmin() { return true; }
    public function LazyLoadFrontend() { return true; }
    public function VisibleToAdminUser() { return $this->CheckPermission(self::MANAGE_PERM); }
    public function __construct() { spl_autoload_register([$this, '_autoloader']); parent::__construct(); }
    public function _autoloader($class) {
        $class = basename(str_replace('\\', '/', $class));
        $file = __DIR__ . '/lib/class.' . $class . '.php';
        if (is_file($file)) require_once $file;
    }

    public function GetCachedReport()
    {
        $row = $this->GetDb()->GetRow('SELECT report_data,generated FROM '.CMS_DB_PREFIX.'module_usage_report WHERE id = 1');
        if (!$row) return null;
        $report = json_decode($row['report_data'], true);
        if (!is_array($report)) return null;
        return ['report'=>$report, 'generated'=>$row['generated']];
    }

    public function SaveCachedReport(array $report)
    {
        $db = $this->GetDb();
        $json = json_encode($report, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) throw new RuntimeException('Could not encode the module usage report.');
        if ($db->GetOne('SELECT id FROM '.CMS_DB_PREFIX.'module_usage_report WHERE id = 1')) {
            return $db->Execute('UPDATE '.CMS_DB_PREFIX.'module_usage_report SET report_data = ?, generated = NOW() WHERE id = 1', [$json]);
        }
        return $db->Execute('INSERT INTO '.CMS_DB_PREFIX.'module_usage_report (id,report_data,generated) VALUES (1,?,NOW())', [$json]);
    }
}
