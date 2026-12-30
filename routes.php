<?php

use Cms\Classes\Theme;
use Cms\Classes\Controller;
use Winter\Sitemap\Models\Definition;

Route::get('sitemap.xml', function ()
{
    $theme = Theme::getActiveTheme();
    $definition = Definition::where('theme', $theme->getDirName())->first();

    // Opening the editor creates an empty definition, which must not hide the parent's sitemap
    if (!$definition?->items && ($parent = $theme->getConfigValue('parent'))) {
        $definition = Definition::where('theme', $parent)->first() ?? $definition;
    }

    if (!$definition) {
        Log::info(trans('winter.sitemap::lang.definition.not_found'));
        return App::make(Controller::class)->setStatusCode(404)->run('/404');
    }

    return Response::make($definition->generateSitemap($theme))
        ->header('Content-Type', 'application/xml');
});

Route::get('sitemap.xsl', function () {
    return Response::make(file_get_contents(plugins_path('winter/sitemap/assets/sitemap.xsl')))
        ->header('Content-Type', 'text/xsl');
});
