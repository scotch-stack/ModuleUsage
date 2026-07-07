<?php
final class ModuleUsageScanner
{
    private $db, $modules = [], $plugins = [], $dependencyMap = [];
    public function __construct($db) { $this->db = $db; }

    public function scan()
    {
        $this->loadMaps(); $templates = $this->loadTemplates(); $pages = $this->loadPages(); $results = [];
        foreach ($templates as &$tpl) {
            $tpl['calls'] = $this->findCalls($tpl['content']);
            $tpl['includes'] = $this->findIncludes($tpl['content']);
            foreach ($tpl['calls'] as $call) $this->addLocation($results, $call, 'template', $tpl['id'], $tpl['name']);
        }
        unset($tpl);
        $byName = [];
        foreach ($templates as $tpl) $byName[strtolower($tpl['name'])] = $tpl;

        // Attribute calls from static includes to the template that includes them.
        foreach ($templates as $tpl) foreach ($this->templateCalls($tpl, $byName) as $call) {
            $module = $call['module'];
            if (isset($results[$module])) {
                $results[$module]['templates'][$tpl['id']] = ['id'=>$tpl['id'], 'name'=>$tpl['name'], 'type'=>$tpl['type']];
            }
        }

        foreach ($pages as $page) {
            $calls = [];
            foreach ($page['fields'] as $field => $content) foreach ($this->findCalls($content) as $call) {
                $calls[$call['module']] = $call;
                $this->addLocation($results, $call, 'page', $page['id'], $page['name'].' / '.$field);
            }
            if (isset($templates[$page['template_id']])) foreach ($this->templateCalls($templates[$page['template_id']], $byName) as $call) $calls[$call['module']] = $call;
            foreach ($calls as $call) {
                $module = $call['module'];
                if (!isset($results[$module])) $this->addLocation($results, $call, 'page', $page['id'], $page['name']);
                $results[$module]['pages'][$page['id']] = ['id'=>$page['id'], 'name'=>$page['name'], 'alias'=>$page['alias'], 'active'=>$page['active']];
            }
        }
        $this->expandDependencies($results);
        foreach ($results as &$row) {
            foreach ($row['locations'] as $location) if ($location['kind'] === 'template' && isset($templates[$location['id']])) {
                $tpl = $templates[$location['id']];
                $row['templates'][$tpl['id']] = ['id'=>$tpl['id'], 'name'=>$tpl['name'], 'type'=>$tpl['type']];
            }
            $row['templates'] = array_values($row['templates']); $row['pages'] = array_values($row['pages']); $row['locations'] = array_values($row['locations']);
        }
        unset($row); ksort($results, SORT_NATURAL | SORT_FLAG_CASE); return array_values($results);
    }

    private function loadMaps()
    {
        foreach ((array)$this->db->GetCol('SELECT module_name FROM '.CMS_DB_PREFIX."modules WHERE status = 'installed'") as $name) $this->modules[strtolower($name)] = $name;
        foreach ((array)$this->db->GetArray('SELECT name,module FROM '.CMS_DB_PREFIX.'module_smarty_plugins WHERE available = 1') as $row) $this->plugins[strtolower($row['name'])] = $row['module'];
        $operations = ModuleOperations::get_instance();
        foreach ($this->modules as $name) {
            $dependencies = [];
            try {
                $module = $operations->get_module_instance($name);
                if ($module) $dependencies = (array)$module->GetDependencies();
            } catch (Throwable $e) {
                // A broken module must not prevent the usage report from loading.
                audit('', 'ModuleUsage', 'Could not inspect dependencies for '.$name.': '.$e->getMessage());
                $dependencies = [];
            }
            foreach ($dependencies as $dependency => $version) {
                $canonical = $this->canonical($dependency, true);
                $this->dependencyMap[$name][$canonical] = (string)$version;
            }
        }
    }

    private function loadTemplates()
    {
        $sql = 'SELECT T.id,T.name,T.content,TT.originator,TT.name AS type_name FROM '.CMS_DB_PREFIX.'layout_templates T LEFT JOIN '.CMS_DB_PREFIX.'layout_tpl_type TT ON T.type_id=TT.id';
        $out = [];
        foreach ((array)$this->db->GetArray($sql) as $row) {
            $row['id'] = (int)$row['id']; $row['type'] = trim($row['originator'].'::'.$row['type_name'], ':'); $out[$row['id']] = $row;
        }
        return $out;
    }

    private function loadPages()
    {
        $sql = 'SELECT content_id,content_name,content_alias,template_id,active,type FROM '.CMS_DB_PREFIX.'content ORDER BY hierarchy'; $pages = [];
        foreach ((array)$this->db->GetArray($sql) as $row) {
            if ((int)$row['template_id'] < 1) continue; $id = (int)$row['content_id'];
            $pages[$id] = ['id'=>$id, 'name'=>$row['content_name'], 'alias'=>$row['content_alias'], 'template_id'=>(int)$row['template_id'], 'active'=>(bool)$row['active'], 'fields'=>[]];
        }
        if (!$pages) return [];
        $sql = 'SELECT content_id,prop_name,content FROM '.CMS_DB_PREFIX.'content_props WHERE content_id IN ('.implode(',', array_keys($pages)).')';
        foreach ((array)$this->db->GetArray($sql) as $row) if (isset($pages[(int)$row['content_id']]) && is_string($row['content']) && strpos($row['content'], '{') !== false) $pages[(int)$row['content_id']]['fields'][$row['prop_name']] = $row['content'];
        return $pages;
    }

    private function findCalls($content)
    {
        $out = []; $content = preg_replace('/\{\*.*?\*\}/s', '', (string)$content);
        if (preg_match_all('/\{\s*([A-Za-z_][A-Za-z0-9_]*)\b([^{}]*)\}/', $content, $matches, PREG_SET_ORDER)) foreach ($matches as $match) {
            $tag = $match[1]; $args = $match[2]; $module = null;
            if (in_array(strtolower($tag), ['cms_module','module'], true) && preg_match('/\bmodule\s*=\s*([\'\"]?)([A-Za-z_][A-Za-z0-9_]*)\1/i', $args, $m)) $module = $this->canonical($m[2], true);
            elseif (isset($this->plugins[strtolower($tag)])) $module = $this->canonical($this->plugins[strtolower($tag)], true);
            else $module = $this->canonical($tag, false);
            if ($module) $out[$module] = ['module'=>$module, 'tag'=>trim($match[0])];
        }
        foreach ($this->modules as $module) if (preg_match('/\$'.preg_quote($module, '/').'\s*->/i', $content)) $out[$module] = ['module'=>$module, 'tag'=>'$'.$module.'->…'];
        return array_values($out);
    }

    private function canonical($name, $unknown) { $key = strtolower($name); return isset($this->modules[$key]) ? $this->modules[$key] : ($unknown ? $name : null); }
    private function findIncludes($content) {
        $content = preg_replace('/\{\*.*?\*\}/s', '', (string)$content); $out = [];
        if (preg_match_all('/\{include\s+[^}]*file\s*=\s*([\'\"])cms_template:([^\'\"]+)\1/i', $content, $m)) $out = array_values(array_unique(array_map('trim', $m[2])));
        return $out;
    }
    private function templateCalls($tpl, array $byName, array $seen=[])
    {
        $key = strtolower($tpl['name']); if (isset($seen[$key])) return []; $seen[$key] = true; $out = [];
        foreach ($tpl['calls'] as $call) $out[$call['module']] = $call;
        foreach ($tpl['includes'] as $name) if (isset($byName[strtolower($name)])) foreach ($this->templateCalls($byName[strtolower($name)], $byName, $seen) as $call) $out[$call['module']] = $call;
        return array_values($out);
    }
    private function addLocation(array &$results, array $call, $kind, $id, $label)
    {
        $module = $call['module'];
        if (!isset($results[$module])) $results[$module] = $this->newResult($module);
        $results[$module]['call_count']++; $key = $kind.':'.$id.':'.md5($label.$call['tag']);
        $results[$module]['locations'][$key] = ['kind'=>$kind, 'id'=>$id, 'label'=>ucfirst($kind).': '.$label, 'tag'=>$call['tag']];
    }

    private function newResult($module)
    {
        return ['module'=>$module, 'installed'=>isset($this->modules[strtolower($module)]), 'call_count'=>0,
            'dependencies'=>[], 'required_by'=>[], 'templates'=>[], 'pages'=>[], 'locations'=>[]];
    }

    private function expandDependencies(array &$results)
    {
        $roots = array_keys($results);
        foreach ($roots as $root) $this->expandModuleDependencies($root, $root, $results, []);
        foreach ($results as &$row) {
            ksort($row['dependencies'], SORT_NATURAL | SORT_FLAG_CASE);
            natcasesort($row['required_by']);
            $row['required_by'] = array_values(array_unique($row['required_by']));
        }
        unset($row);
    }

    private function expandModuleDependencies($module, $root, array &$results, array $seen)
    {
        $key = strtolower($module);
        if (isset($seen[$key])) return;
        $seen[$key] = true;
        if (empty($this->dependencyMap[$module])) return;

        foreach ($this->dependencyMap[$module] as $dependency => $version) {
            if (isset($seen[strtolower($dependency)])) continue;
            if (!isset($results[$dependency])) $results[$dependency] = $this->newResult($dependency);
            $results[$module]['dependencies'][$dependency] = $version;
            $results[$dependency]['required_by'][$root] = $root;

            // A required module is effectively in use wherever the root module is in use.
            foreach ($results[$root]['pages'] as $id => $page) $results[$dependency]['pages'][$id] = $page;
            foreach ($results[$root]['templates'] as $id => $tpl) $results[$dependency]['templates'][$id] = $tpl;

            $this->expandModuleDependencies($dependency, $root, $results, $seen);
        }
    }
}
