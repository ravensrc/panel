<?php

namespace ravensrc\Tests\Unit;

use ravensrc\Tests\TestCase;

class PanelViewTest extends TestCase
{
    public function testLoginPageIncludesEscapedSiteConfiguration(): void
    {
        $this->withoutVite();
        config(['app.name' => '</script><script>unsafe()</script>', 'recaptcha.website_key' => 'public-site-key']);

        $html = view('templates.base.core')->render();
        $this->assertStringContainsString('window.SiteConfiguration', $html);
        $this->assertStringContainsString('public-site-key', $html);
        $this->assertStringNotContainsString('<script>unsafe()</script>', $html);
    }
}
