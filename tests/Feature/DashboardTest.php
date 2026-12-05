<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    #[Test]
    public function the_admin_dashboard_shows_counts_attendance_fees_and_the_setup_checklist(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin']);
        SchoolClass::create(['name' => 'Grade 1', 'status' => 'active']);

        $this->actingAs($admin)->get('/dashboard')
            ->assertSuccessful()
            ->assertSee(__('messages.today_attendance'))
            ->assertSee(__('messages.fee_snapshot'))
            ->assertSee(__('messages.setup'))
            ->assertSee(__('messages.classes'))
            ->assertDontSee('Stage 1 foundation is ready.');
    }

    #[Test]
    public function the_teacher_dashboard_lists_my_classes_with_a_take_attendance_action(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-12 10:00:00', 'Africa/Mogadishu'));

        $user = User::factory()->create(['role' => 'teacher', 'username' => 'teacher1']);
        $teacher = Teacher::create(['user_id' => $user->id, 'status' => 'active']);
        SchoolClass::create(['name' => 'Grade 1', 'status' => 'active', 'class_teacher_id' => $teacher->id]);

        $this->actingAs($user)->get('/dashboard')
            ->assertSuccessful()
            ->assertSee(__('messages.classes_i_teach'))
            ->assertSee('Grade 1')
            ->assertSee(__('messages.take_today_attendance'));
    }

    #[Test]
    public function the_dashboard_renders_for_a_user_without_a_teacher_record(): void
    {
        $user = User::factory()->create(['role' => 'teacher', 'username' => 'teacher2']);

        $this->actingAs($user)->get('/dashboard')->assertSuccessful();
    }
}
