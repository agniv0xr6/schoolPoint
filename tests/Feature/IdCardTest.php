<?php

namespace Tests\Feature;

use App\Actions\Students\CreateStudentAction;
use App\Models\AuditLog;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IdCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'username' => 'admin']);
    }

    private function student(array $overrides = [])
    {
        $class = SchoolClass::create(['name' => 'Class 1', 'status' => 'active']);

        return app(CreateStudentAction::class)->handle(array_merge([
            'first_name' => 'Amina',
            'last_name' => 'Yusuf',
            'gender' => 'Female',
            'date_of_birth' => '2016-04-12',
            'guardian_name' => 'Hodan Yusuf',
            'guardian_phone' => '0612345678',
            'class_id' => $class->id,
        ], $overrides));
    }

    #[Test]
    public function a_complete_student_card_renders_with_a_qr_of_the_id_only(): void
    {
        $student = $this->student(['photo_path' => 'photos/students/test.jpg', 'admission_date' => '2024-09-01']);

        $response = $this->actingAs($this->admin())->get(route('students.id-card', $student));

        $response->assertSuccessful()
            ->assertSee('SP-S-01')
            ->assertSee('STUDENT')
            ->assertSee(__('messages.card_expires_label'))
            ->assertSee(__('messages.card_identity_title'))
            ->assertSee(__('messages.card_if_found'))
            ->assertSee(__('messages.card_found_call'))
            ->assertSee(__('messages.card_or_return'))
            ->assertSee(__('messages.card_school').': 061 200 400')
            ->assertSee('31 Dec 2027')
            ->assertSee('data:image/svg+xml;base64', false);

        $this->assertDatabaseHas('audit_logs', ['action' => 'id_cards.printed']);
    }

    #[Test]
    public function date_of_birth_and_guardian_name_are_not_required_for_a_card(): void
    {
        $student = $this->student([
            'photo_path' => 'photos/students/test.jpg',
            'date_of_birth' => null,
            'guardian_name' => '',
        ]);

        $this->assertSame([], \App\Support\IdCardEligibility::studentMissing($student));

        $this->actingAs($this->admin())->get(route('students.id-card', $student))
            ->assertSuccessful()
            ->assertDontSee(__('messages.date_of_birth'))
            ->assertDontSee(__('messages.guardian_name'));
    }

    #[Test]
    public function an_incomplete_student_card_is_blocked(): void
    {
        $student = $this->student(); // no photo

        $this->actingAs($this->admin())->get(route('students.id-card', $student))
            ->assertRedirect(route('students.show', $student));

        $this->assertSame(0, AuditLog::where('action', 'id_cards.printed')->count());
    }

    #[Test]
    public function the_card_reads_the_school_identity_from_settings(): void
    {
        Setting::put('school_name', 'RAISE ACADEMY');
        Setting::put('school_phone', '0700 000 000');
        Setting::put('school_address', 'Pangani, Nairobi');

        $student = $this->student(['photo_path' => 'photos/students/test.jpg']);

        $this->actingAs($this->admin())->get(route('students.id-card', $student))
            ->assertSuccessful()
            ->assertSee('RAISE ACADEMY')
            ->assertSee('0700 000 000')
            ->assertSee('Pangani, Nairobi');
    }

    #[Test]
    public function a_complete_teacher_card_renders_and_a_teacher_user_is_forbidden(): void
    {
        $admin = $this->admin();
        $teacherUser = User::factory()->create(['role' => 'teacher', 'username' => 'teacher1']);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'teacher_id' => 'SP-T-01',
            'id_type' => 'T',
            'id_sequence' => 1,
            'phone' => '0611000001',
            'photo_path' => 'photos/teachers/test.jpg',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->get(route('teachers.id-card', $teacher))
            ->assertSuccessful()
            ->assertSee('SP-T-01')
            ->assertSee('TEACHER')
            ->assertSee('31 Dec 2027');

        $this->actingAs($teacherUser)->get(route('teachers.id-card', $teacher))->assertForbidden();
        $this->actingAs($teacherUser)->get(route('students.id-card', $this->student(['photo_path' => 'photos/students/test.jpg'])))->assertForbidden();
        $this->actingAs($teacherUser)->get(route('teachers.id-cards'))->assertForbidden();
        $this->actingAs($teacherUser)->get(route('classes.id-cards', $teacher->classTeacherClasses()->first() ?? SchoolClass::create(['name' => 'Class 9', 'status' => 'active'])))->assertForbidden();
    }

    #[Test]
    public function creating_a_complete_record_offers_the_id_card_right_away(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::create(['name' => 'Class 3', 'status' => 'active']);

        $this->actingAs($admin)->post(route('students.store'), [
            'first_name' => 'Sahra', 'last_name' => 'Abdi', 'gender' => 'Female',
            'date_of_birth' => '2017-02-02', 'guardian_name' => 'Guardian 4',
            'guardian_phone' => '0612345681', 'class_id' => $class->id,
            'photo' => UploadedFile::fake()->image('photo.jpg'),
        ])->assertRedirect()->assertSessionHas('status_action', fn (array $action) => str_contains($action['url'], '/id-card'));

        // An incomplete record gets no such shortcut — the profile shows what is missing.
        $this->actingAs($admin)->post(route('students.store'), [
            'first_name' => 'No', 'last_name' => 'Photo', 'gender' => 'Male',
            'guardian_name' => 'Guardian 5', 'guardian_phone' => '0612345682',
            'class_id' => $class->id,
        ])->assertRedirect()->assertSessionMissing('status_action');
    }

    #[Test]
    public function class_and_staff_sheets_skip_incomplete_records(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::create(['name' => 'Class 2', 'status' => 'active']);
        $ready = app(CreateStudentAction::class)->handle([
            'first_name' => 'Hodan', 'last_name' => 'Ali', 'gender' => 'Female',
            'date_of_birth' => '2015-06-01',
            'guardian_name' => 'Guardian 2', 'guardian_phone' => '0612345679',
            'class_id' => $class->id, 'photo_path' => 'photos/students/test.jpg',
        ]);

        // Deliberately incomplete: no photo, no date of birth.
        $incomplete = app(CreateStudentAction::class)->handle([
            'first_name' => 'Incomplete', 'last_name' => 'Student', 'gender' => 'Male',
            'guardian_name' => 'Guardian 3', 'guardian_phone' => '0612345680',
            'class_id' => $class->id,
        ]);

        $response = $this->actingAs($admin)->get(route('classes.id-cards', $class));

        $response->assertSuccessful()
            ->assertSee($ready->student_id)
            ->assertSee(__('messages.cards_skipped'))
            ->assertSee(__('messages.card_expires_label'))
            ->assertSee('data:image/svg+xml;base64', false);

        // The complete record gets a card; the incomplete one is only listed as skipped.
        $response->assertSee('<div class="id-card-name">'.$ready->name.'</div>', false);
        $response->assertSee($incomplete->name);
        $response->assertDontSee('<div class="id-card-name">'.$incomplete->name.'</div>', false);

        $this->actingAs($admin)->get(route('teachers.id-cards'))
            ->assertSuccessful()
            ->assertSee(__('messages.print_id_cards'));
    }

    #[Test]
    public function the_qr_code_carries_a_signed_verification_url(): void
    {
        $student = $this->student(['photo_path' => 'photos/students/test.jpg']);

        $response = $this->actingAs($this->admin())->get(route('students.id-card', $student));

        $response->assertSuccessful()->assertSee('data:image/svg+xml;base64', false);

        $token = \App\Support\IdCardQr::token('student', $student->student_id, $student->name, 'Class 1', '2027-12-31');

        // The signed payload holds name, class, ID number and expiry, and the
        // public check page accepts it without logging in.
        $this->get(route('card.verify', ['d' => $token]))
            ->assertSuccessful()
            ->assertSee(__('messages.card_verify_valid'))
            ->assertSee($student->name)
            ->assertSee($student->student_id)
            ->assertSee('Class 1');
    }

    #[Test]
    public function a_forged_or_expired_qr_is_rejected_by_the_check_page(): void
    {
        $token = \App\Support\IdCardQr::token('student', 'SP-S-99', 'Nobody', 'Class 9', '2027-12-31');
        [$version, $body, $signature] = explode('.', $token);

        // Same signature, altered details: the HMAC no longer matches.
        $this->get(route('card.verify', ['d' => $version.'.'.$body.'x'.'.'.$signature]))
            ->assertSuccessful()
            ->assertSee(__('messages.card_verify_invalid'))
            ->assertDontSee(__('messages.card_verify_valid'));

        $this->get(route('card.verify', ['d' => 'garbage']))
            ->assertSuccessful()
            ->assertSee(__('messages.card_verify_invalid'));

        $expired = \App\Support\IdCardQr::token('student', 'SP-S-01', 'Amina Yusuf', 'Class 1', '2020-01-01');

        $this->get(route('card.verify', ['d' => $expired]))
            ->assertSuccessful()
            ->assertSee(__('messages.card_verify_expired'));
    }
}
