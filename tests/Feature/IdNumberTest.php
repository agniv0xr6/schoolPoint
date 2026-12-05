<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Support\IdNumber;
use App\Support\IdPrefix;
use App\Support\IdType;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IdNumberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function student_and_teacher_ids_use_separate_counters(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin']);
        $class = SchoolClass::create(['name' => 'Class 1', 'status' => 'active']);

        $this->actingAs($admin)->post('/students', [
            'first_name' => 'Amina', 'last_name' => 'Yusuf', 'gender' => 'Female',
            'guardian_name' => 'Hodan Yusuf', 'guardian_phone' => '0612345678',
            'class_id' => $class->id,
        ])->assertRedirect();

        foreach (['amina' => 'Amina Yusuf', 'hodan' => 'Hodan Ali'] as $username => $name) {
            $this->actingAs($admin)->post('/teachers', [
                'name' => $name, 'username' => $username, 'phone' => '0611000001',
            ])->assertRedirect();
        }

        $this->assertSame(['SP-S-01'], Student::pluck('student_id')->all());
        $this->assertSame(['SP-T-01', 'SP-T-02'], Teacher::orderBy('id')->pluck('teacher_id')->all());
        $this->assertSame('S', Student::firstOrFail()->id_type);
        $this->assertSame('T', Teacher::firstOrFail()->id_type);
    }

    #[Test]
    public function employee_and_administration_types_are_reserved_and_numbers_grow_past_two_digits(): void
    {
        $this->assertSame(['S', 'T', 'E', 'A'], array_column(IdType::cases(), 'value'));
        $this->assertSame('SP', IdPrefix::fromSchoolName('schoolPoint'));
        $this->assertSame('GHS', IdPrefix::fromSchoolName('Green Hill School'));

        DB::table('id_counters')->insertOrIgnore([
            'type' => 'E', 'last_sequence' => 99, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assertSame('SP-E-100', IdNumber::allocate(IdType::Employee)['id']);
        $this->assertSame('SP-A-01', IdNumber::allocate(IdType::Administration)['id']);
    }
}
