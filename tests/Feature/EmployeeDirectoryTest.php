<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/employees')->assertRedirect('/login');
    }

    public function test_employees_can_see_the_directory(): void
    {
        $user = User::factory()->create();
        User::factory()->create(['name' => 'Alice Andrews']);

        $this->actingAs($user)->get('/employees')
            ->assertOk()
            ->assertSee('Alice Andrews');
    }

    public function test_search_by_name_is_case_insensitive(): void
    {
        $user = User::factory()->create(['name' => 'Viewer']);
        User::factory()->create(['name' => 'Alice Andrews']);
        User::factory()->create(['name' => 'Bob Brown']);

        $this->actingAs($user)->get('/employees?q=alice')
            ->assertOk()
            ->assertSee('Alice Andrews')
            ->assertDontSee('Bob Brown');
    }

    public function test_filter_by_department(): void
    {
        $it = Department::create(['name' => 'IT']);
        $hr = Department::create(['name' => 'HR']);
        $user = User::factory()->create(['name' => 'Viewer', 'department_id' => $hr->id]);
        User::factory()->create(['name' => 'Ian Tech', 'department_id' => $it->id]);
        User::factory()->create(['name' => 'Harriet People', 'department_id' => $hr->id]);

        $this->actingAs($user)->get("/employees?department={$it->id}")
            ->assertOk()
            ->assertSee('Ian Tech')
            ->assertDontSee('Harriet People');
    }

    public function test_sql_injection_in_search_is_harmless(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get("/employees?q=' OR 1=1 --")->assertOk();
        $this->actingAs($user)->get('/employees?department=1 OR 1=1')->assertSessionHasErrors('department');
    }

    public function test_directory_is_paginated(): void
    {
        $user = User::factory()->create();
        User::factory(15)->create();

        $response = $this->actingAs($user)->get('/employees');
        $this->assertCount(10, $response->viewData('employees'));
    }

    public function test_anyone_logged_in_can_view_a_profile(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create(['name' => 'Carol Clark', 'job_title' => 'Accountant']);

        $this->actingAs($user)->get("/employees/{$other->id}")
            ->assertOk()
            ->assertSee('Carol Clark')
            ->assertSee('Accountant')
            ->assertDontSee('Edit profile');
    }

    public function test_bio_is_escaped(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create(['bio' => '<script>alert(1)</script>']);

        $this->actingAs($user)->get("/employees/{$other->id}")
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_employees_cannot_edit_or_delete(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->get("/employees/{$other->id}/edit")->assertForbidden();
        $this->actingAs($user)->put("/employees/{$other->id}", ['name' => 'Hacked'])->assertForbidden();
        $this->actingAs($user)->delete("/employees/{$other->id}")->assertForbidden();

        $this->assertNotSame('Hacked', $other->fresh()->name);
    }

    public function test_admin_can_update_a_profile(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create();
        $dept = Department::create(['name' => 'Finance']);

        $this->actingAs($admin)->put("/employees/{$other->id}", [
            'name' => 'Dana Doe',
            'job_title' => 'Analyst',
            'phone' => '+1 (555) 123-4567',
            'department_id' => $dept->id,
            'bio' => 'Hello',
        ])->assertRedirect("/employees/{$other->id}");

        $other->refresh();
        $this->assertSame('Dana Doe', $other->name);
        $this->assertSame($dept->id, $other->department_id);
    }

    public function test_update_is_validated(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create();

        $this->actingAs($admin)->put("/employees/{$other->id}", [
            'name' => '',
            'phone' => 'call me',
            'department_id' => 99999,
        ])->assertSessionHasErrors(['name', 'phone', 'department_id']);
    }

    public function test_admin_cannot_change_role_through_the_edit_form(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create();

        $this->actingAs($admin)->put("/employees/{$other->id}", ['name' => 'Eve', 'role' => 'admin']);

        $this->assertSame('employee', $other->fresh()->role);
    }

    public function test_admin_can_delete_an_employee_but_not_themselves(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create();

        $this->actingAs($admin)->delete("/employees/{$other->id}")->assertRedirect('/employees');
        $this->assertModelMissing($other);

        $this->actingAs($admin)->delete("/employees/{$admin->id}");
        $this->assertModelExists($admin);
    }
}
