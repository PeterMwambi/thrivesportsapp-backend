<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_health_endpoint_returns_successful_response(): void
    {
        $this->get('/up')->assertOk();
    }
}
