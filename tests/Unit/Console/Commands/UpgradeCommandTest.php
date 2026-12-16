<?php

namespace ravensrc\Tests\Unit\Console\Commands;

use PHPUnit\Framework\TestCase;
use ravensrc\Console\Commands\UpgradeCommand;
use Symfony\Component\Console\Input\ArrayInput;

class UpgradeCommandTest extends TestCase
{
    private function url(array $options): string
    {
        return (new class () extends UpgradeCommand {
            public function archiveUrl(array $options): string
            {
                $this->input = new ArrayInput($options, $this->getDefinition());

                return $this->getUrl();
            }
        })->archiveUrl($options);
    }

    public function testVersionWithOrWithoutPrefixSelectsTheSameRelease(): void
    {
        foreach (['1.0.0', 'v1.0.0'] as $version) {
            $this->assertSame('https://github.com/RavenSRC/Panel/releases/download/v1.0.0/panel.tar.gz', $this->url(['--release' => $version]));
        }
    }

    public function testCustomArchiveRequiresHttps(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->url(['--url' => 'http://example.test/panel.tar.gz']);
    }

    public function testInvalidReleaseIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->url(['--release' => 'not-a-version']);
    }
}
