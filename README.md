# Module Usage

An admin-only, read-only CMS Made Simple module that reports module references in public-site content.

Current version: **1.0.0**. The report can be viewed either by module or inverted by page/template. Installed module dependencies are expanded recursively and shown at every effective page/template location. Reports are indexed on demand and retained until the Refresh Report button is clicked.

## What it scans

- Every page with an assigned Design Manager template, including inactive pages.
- Every text-like property in `content_props`, not only `content_en`. This covers additional content blocks and fields created by modules such as ECB2.
- Design Manager templates in `layout_templates`.
- Static `{include file='cms_template:name'}` relationships. Calls in included templates are attributed to both the including template and pages using the parent page template.

## Calls recognised

- Direct registered module tags such as `{News}` and aliases such as `{news}`.
- Registered module Smarty plugins from `module_smarty_plugins`.
- `{cms_module module='News'}` and `{module module='News'}`.
- Installed module object use such as `{$MAMS->Lang(...)}`.

Smarty comments are removed before scanning. The scanner does not execute Smarty or module code.

## Intentional limits

- Dynamic module names (for example `module=$some_variable`) cannot be resolved statically.
- Dynamic template include names cannot be followed.
- A module invoked indirectly from PHP, JavaScript, a User Defined Tag, or another module will not be inferred from a page/template unless its name also appears in the scanned Smarty.
- The report identifies references, not proof that a conditional branch executes for a particular visitor.

## CMSMS implementation notes

CMSMS modules extend `CMSModule`. Frontend-callable modules register their module name and optional aliases as Smarty plugins; those registrations are persisted in `module_smarty_plugins`. Pages are represented by `content`, their editable fields are stored in `content_props`, and Design Manager stores templates and types in `layout_templates` and `layout_tpl_type`. The report uses those supported runtime tables and the CMSMS database connection rather than parsing an SQL backup.

## Install

Install **Module Usage** from Extensions > Module Manager, grant the **Module Usage - View report** permission, then open Extensions > Module Usage.
