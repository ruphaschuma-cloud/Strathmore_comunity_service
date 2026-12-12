<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_see_sign_in_first(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_landing_page_loads_after_sign_in(): void
    {
        $u = User::create(['name' => 'A', 'email' => 'a@strathmore.edu', 'password' => 'test1234']);
        $this->actingAs($u)->get('/')->assertOk()->assertSee('Serve. Learn.');
    }

    public function test_sign_in_goes_to_landing_page(): void
    {
        User::create(['name' => 'A', 'email' => 'a@strathmore.edu', 'password' => 'test1234']);
        $this->post('/login', ['email' => 'a@strathmore.edu', 'password' => 'test1234'])->assertRedirect(route('home'));
    }
}
