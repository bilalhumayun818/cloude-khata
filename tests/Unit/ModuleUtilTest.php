<?php

namespace Tests\Unit;

use App\Utils\ModuleUtil;
use Tests\TestCase;

class ModuleUtilTest extends TestCase
{
    public function test_restaurant_staff_options_remain_without_kitchen_toggle()
    {
        $modules = (new ModuleUtil())->availableModules();

        $this->assertArrayNotHasKey('kitchen', $modules);
        $this->assertArrayHasKey('service_staff', $modules);
        $this->assertArrayHasKey('booking', $modules);
    }
}
