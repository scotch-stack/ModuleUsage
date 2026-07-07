<h3>{$mod->Lang('title')}</h3>
<p class="pageoverflow">{$mod->Lang('intro')}</p>
<div class="pageoptions" style="margin: 1em 0;">
  {if $view == 'module'}
    <span class="ui-state-highlight ui-corner-all" style="display:inline-block;padding:.45em .8em;"><strong>{$mod->Lang('view_by_module')}</strong></span>
  {else}
    <span class="pagebutton">{$module_view_link nofilter}</span>
  {/if}
  &nbsp;
  {if $view == 'location'}
    <span class="ui-state-highlight ui-corner-all" style="display:inline-block;padding:.45em .8em;"><strong>{$mod->Lang('view_by_location')}</strong></span>
  {else}
    <span class="pagebutton">{$location_view_link nofilter}</span>
  {/if}
</div>
<p class="pageoptions">{$refresh_link nofilter}{if $generated} &nbsp; <small>{$mod->Lang('last_indexed')}: {$generated|escape}</small>{/if}</p>
{if empty($report)}<p>{$mod->Lang('none_found')}</p>
{elseif $view == 'module'}
<table class="pagetable"><thead><tr>
<th>{$mod->Lang('module')}</th><th>{$mod->Lang('dependencies')}</th><th>{$mod->Lang('calls')}</th><th>{$mod->Lang('templates')}</th>
<th>{$mod->Lang('pages')}</th><th>{$mod->Lang('direct_locations')}</th>
</tr></thead><tbody>
{foreach $report as $row}<tr class="{cycle values='row1,row2'}">
<td><strong>{$row.module|escape}</strong>{if !$row.installed} <span class="important">(not installed)</span>{/if}{if $row.call_count == 0} <small>({$mod->Lang('dependency_only')})</small>{/if}{if !empty($row.required_by)}<br><small>{$mod->Lang('required_by')}: {foreach $row.required_by as $parent}{$parent|escape}{if !$parent@last}, {/if}{/foreach}</small>{/if}</td>
<td>{foreach $row.dependencies as $name => $version}<code>{$name|escape}</code>{if $version} <small>&ge; {$version|escape}</small>{/if}{if !$version@last}<br>{/if}{foreachelse}&mdash;{/foreach}</td>
<td>{$row.call_count}</td>
<td>{foreach $row.templates as $item}{$item.name|escape} <small>({$item.type|escape})</small>{if !$item@last}<br>{/if}{foreachelse}&mdash;{/foreach}</td>
<td>{foreach $row.pages as $item}{$item.name|escape} <small>[{$item.alias|escape}{if !$item.active}, inactive{/if}]</small>{if !$item@last}<br>{/if}{foreachelse}&mdash;{/foreach}</td>
<td>{foreach $row.locations as $item}{$item.label|escape}: <code>{$item.tag|escape}</code>{if !$item@last}<br>{/if}{/foreach}</td>
</tr>{/foreach}</tbody></table>{/if}

{if !empty($report) && $view == 'location'}
<h4>{$mod->Lang('page_usage')}</h4>
<table class="pagetable"><thead><tr><th>{$mod->Lang('location')}</th><th>{$mod->Lang('status')}</th><th>{$mod->Lang('modules')}</th></tr></thead><tbody>
{foreach $location_report.pages as $item}<tr class="{cycle values='row1,row2'}">
<td><strong>{$item.name|escape}</strong> <small>[{$item.alias|escape}]</small></td>
<td>{if $item.active}{$mod->Lang('active')}{else}{$mod->Lang('inactive')}{/if}</td>
<td>{foreach $item.modules as $module}<code>{$module|escape}</code>{if !$module@last}, {/if}{/foreach}</td>
</tr>{foreachelse}<tr><td colspan="3">{$mod->Lang('none_found')}</td></tr>{/foreach}
</tbody></table>

<h4>{$mod->Lang('template_usage')}</h4>
<table class="pagetable"><thead><tr><th>{$mod->Lang('location')}</th><th>{$mod->Lang('modules')}</th></tr></thead><tbody>
{foreach $location_report.templates as $item}<tr class="{cycle values='row1,row2'}">
<td><strong>{$item.name|escape}</strong> <small>({$item.type|escape})</small></td>
<td>{foreach $item.modules as $module}<code>{$module|escape}</code>{if !$module@last}, {/if}{/foreach}</td>
</tr>{foreachelse}<tr><td colspan="2">{$mod->Lang('none_found')}</td></tr>{/foreach}
</tbody></table>
{/if}
