<?php

namespace Tests;

use App\Models\Request;
use App\Models\User;
use App\Services\RequestWorkflow;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function createAgent(): User
    {
        return User::factory()->create(['user_type_id' => 1]);
    }

    protected function createRequester(): User
    {
        return User::factory()->create(['user_type_id' => 2]);
    }

    // submits through RequestWorkflow. Requests default to "New" 
    protected function submitRequest(User $requester): Request
    {
        $workflow = new RequestWorkflow();

        return $workflow->submit([
            'title' => 'Laptop will not boot',
            'description' => 'Black screen after login.',
            'category_id' => 1,
            'priority_id' => 1,
        ], $requester);
    }
}
