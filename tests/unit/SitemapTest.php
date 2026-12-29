<?php

namespace Winter\Sitemap\Tests\Unit;

use Cms\Classes\Theme;
use Config;
use Event;
use System\Tests\Bootstrap\PluginTestCase;
use Winter\Sitemap\Models\Definition;

class SitemapTest extends PluginTestCase
{
    public function setUp(): void
    {
        parent::setUp();

        Config::set('cms.themesPath', '/modules/cms/tests/fixtures/themes');
        Config::set('cms.activeTheme', 'childtest');
        Theme::resetCache();
    }

    public function tearDown(): void
    {
        Theme::resetCache();

        parent::tearDown();
    }

    public function testInheritsParentDefinitionWithoutCreatingAChildDefinition(): void
    {
        $this->createDefinition('test', ['url' => '/parent']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('/parent</loc>', false);

        $this->assertFalse(Definition::where('theme', 'childtest')->exists());
    }

    public function testInheritedItemsResolveInTheChildTheme(): void
    {
        $this->createDefinition('test', ['type' => 'theme-page']);
        Event::listen('pages.menuitem.resolveItem', function ($type, $item, $url, Theme $theme) {
            return ['url' => '/' . $theme->getDirName() . '/page'];
        });

        $this->get('/sitemap.xml')->assertOk()->assertSee('/childtest/page</loc>', false);
    }

    public function testChildDefinitionTakesPrecedence(): void
    {
        $this->createDefinition('test', ['url' => '/parent']);
        $this->createDefinition('childtest', ['url' => '/child']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/child</loc>', false)
            ->assertDontSee('/parent</loc>', false);
    }

    public function testEmptyChildDefinitionInheritsParentDefinition(): void
    {
        Definition::firstOrCreate(['theme' => 'childtest']);
        $this->get('/sitemap.xml')->assertOk()->assertContent('');

        $this->createDefinition('test', ['url' => '/parent']);
        $this->get('/sitemap.xml')->assertOk()->assertSee('/parent</loc>', false);
    }

    public function testMissingDefinitionsReturnNotFound(): void
    {
        $this->get('/sitemap.xml')->assertNotFound();
    }

    protected function createDefinition(string $theme, array $item): void
    {
        $definition = new Definition;
        $definition->theme = $theme;
        $definition->items = [$item];
        $definition->save();
    }
}
