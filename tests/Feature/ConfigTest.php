<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfigTest extends TestCase
{
    public function test_sakuhr_config_defaults(): void
    {
        $this->assertFalse(config('sakuhr.hide_enterprise_hints'));
        $this->assertSame('local', config('filesystems.default'));
        $this->assertNotEmpty(config('sakuhr.version'));
    }
}
