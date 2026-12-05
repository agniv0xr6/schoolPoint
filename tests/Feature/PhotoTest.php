<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingSeeder::class);
        Storage::fake('local');
        Storage::fake('public');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'username' => 'admin']);
    }

    private function teacher(string $username = 'teacher1'): Teacher
    {
        $user = User::factory()->create(['role' => 'teacher', 'username' => $username]);

        return Teacher::create(['user_id' => $user->id, 'status' => 'active']);
    }

    private function classWithTeacher(Teacher $teacher): SchoolClass
    {
        return SchoolClass::create([
            'name' => 'Class 1',
            'status' => 'active',
            'class_teacher_id' => $teacher->id,
        ]);
    }

    #[Test]
    public function a_teacher_photo_is_stored_privately_and_served_through_an_authorized_route(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/teachers', [
            'name' => 'Amina Yusuf',
            'username' => 'amina',
            'photo' => UploadedFile::fake()->image('photo.png', 300, 300),
        ])->assertRedirect(route('teachers.show', \App\Models\Teacher::max('id')));

        $teacher = Teacher::firstOrFail();

        $this->assertNotNull($teacher->photo_path);
        $this->assertTrue(Storage::disk('local')->exists($teacher->photo_path));
        $this->assertFalse(Storage::disk('public')->exists($teacher->photo_path));
        $this->assertSame(IMAGETYPE_JPEG, getimagesize(Storage::disk('local')->path($teacher->photo_path))[2]);

        $this->actingAs($admin)->get(route('photos.teachers.show', $teacher))->assertSuccessful();

        $teacher->user->forceFill(['must_change_password' => false])->save();
        $this->actingAs($teacher->user)->get(route('photos.teachers.show', $teacher))->assertSuccessful();
    }

    #[Test]
    public function a_student_photo_is_private_and_only_assigned_teachers_can_view_it(): void
    {
        $admin = $this->admin();
        $assigned = $this->teacher('teacher1');
        $other = $this->teacher('teacher2');
        $class = $this->classWithTeacher($assigned);

        $this->actingAs($admin)->post('/students', [
            'first_name' => 'Amina',
            'last_name' => 'Yusuf',
            'guardian_name' => 'Hodan',
            'guardian_phone' => '0612345678',
            'class_id' => $class->id,
            'photo' => UploadedFile::fake()->image('student.jpg', 400, 400),
        ])->assertRedirect();

        $student = Student::firstOrFail();

        $this->assertTrue(Storage::disk('local')->exists($student->photo_path));
        $this->assertFalse(Storage::disk('public')->exists($student->photo_path));
        $this->actingAs($admin)->get(route('photos.students.show', $student))->assertSuccessful();
        $this->actingAs($assigned->user)->get(route('photos.students.show', $student))->assertSuccessful();
        $this->actingAs($other->user)->get(route('photos.students.show', $student))->assertForbidden();
    }

    #[Test]
    public function a_subject_teacher_can_view_a_student_photo(): void
    {
        $teacher = $this->teacher();
        $class = SchoolClass::create(['name' => 'Class 1', 'status' => 'active']);
        $subject = Subject::create(['name' => 'Mathematics']);
        ClassSubject::create(['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id]);
        $student = Student::create([
            'student_id' => 'SP-2026-000001',
            'first_name' => 'Amina',
            'last_name' => 'Yusuf',
            'guardian_name' => 'Hodan',
            'guardian_phone' => '0612345678',
            'class_id' => $class->id,
            'status' => 'active',
            'student_year' => 2026,
            'student_sequence' => 1,
            'photo_path' => 'photos/students/test.jpg',
        ]);
        Storage::disk('local')->put($student->photo_path, 'fake');

        $this->actingAs($teacher->user)->get(route('photos.students.show', $student))->assertSuccessful();
    }

    #[Test]
    public function an_admin_can_upload_or_replace_a_student_photo_from_the_profile(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::create(['name' => 'Class 1', 'status' => 'active']);
        $student = Student::create([
            'student_id' => 'SP-2026-000001',
            'first_name' => 'Amina',
            'last_name' => 'Yusuf',
            'guardian_name' => 'Hodan',
            'guardian_phone' => '0612345678',
            'class_id' => $class->id,
            'status' => 'active',
            'student_year' => 2026,
            'student_sequence' => 1,
        ]);

        $this->actingAs($admin)->post(route('students.photo', $student), [
            'photo' => UploadedFile::fake()->image('student.jpg', 400, 400),
        ])->assertRedirect();

        $student->refresh();
        $firstPath = $student->photo_path;

        $this->assertNotNull($firstPath);
        $this->assertTrue(Storage::disk('local')->exists($firstPath));
        $this->assertDatabaseHas('audit_logs', ['action' => 'students.photo_updated']);

        // The photo alone is enough to unblock the ID card now.
        $this->actingAs($admin)->get(route('students.id-card', $student))->assertSuccessful();

        $this->actingAs($admin)->post(route('students.photo', $student), [
            'photo' => UploadedFile::fake()->image('student-new.jpg', 500, 500),
        ])->assertRedirect();

        $student->refresh();

        $this->assertNotSame($firstPath, $student->photo_path);
        $this->assertFalse(Storage::disk('local')->exists($firstPath));
        $this->assertTrue(Storage::disk('local')->exists($student->photo_path));
    }

    #[Test]
    public function an_admin_can_upload_a_teacher_photo_from_the_profile(): void
    {
        $admin = $this->admin();
        $teacher = $this->teacher();
        $teacher->update(['teacher_id' => 'SP-T-01', 'phone' => '0611000001']);

        $this->actingAs($admin)->post(route('teachers.photo', $teacher), [
            'photo' => UploadedFile::fake()->image('teacher.jpg', 400, 400),
        ])->assertRedirect();

        $teacher->refresh();

        $this->assertNotNull($teacher->photo_path);
        $this->assertTrue(Storage::disk('local')->exists($teacher->photo_path));
        $this->assertDatabaseHas('audit_logs', ['action' => 'teachers.photo_updated']);
        $this->actingAs($admin)->get(route('teachers.id-card', $teacher))->assertSuccessful();
    }

    #[Test]
    public function an_admin_can_remove_a_student_or_teacher_photo(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::create(['name' => 'Class 1', 'status' => 'active']);
        $student = Student::create([
            'student_id' => 'SP-2026-000003',
            'first_name' => 'Amina',
            'last_name' => 'Yusuf',
            'guardian_name' => 'Hodan',
            'guardian_phone' => '0612345678',
            'class_id' => $class->id,
            'status' => 'active',
            'student_year' => 2026,
            'student_sequence' => 3,
            'photo_path' => 'photos/students/remove-me.jpg',
        ]);
        Storage::disk('local')->put($student->photo_path, 'fake');

        $this->actingAs($admin)->delete(route('students.photo.destroy', $student))->assertRedirect();

        $student->refresh();
        $this->assertNull($student->photo_path);
        $this->assertFalse(Storage::disk('local')->exists('photos/students/remove-me.jpg'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'students.photo_removed']);

        $teacher = $this->teacher();
        $teacher->update(['photo_path' => 'photos/teachers/remove-me.jpg']);
        Storage::disk('local')->put($teacher->photo_path, 'fake');

        $this->actingAs($admin)->delete(route('teachers.photo.destroy', $teacher))->assertRedirect();

        $teacher->refresh();
        $this->assertNull($teacher->photo_path);
        $this->assertFalse(Storage::disk('local')->exists('photos/teachers/remove-me.jpg'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'teachers.photo_removed']);
    }

    #[Test]
    public function teachers_cannot_upload_photos(): void
    {
        $teacher = $this->teacher();
        $class = SchoolClass::create(['name' => 'Class 1', 'status' => 'active']);
        $student = Student::create([
            'student_id' => 'SP-2026-000002',
            'first_name' => 'Hodan',
            'last_name' => 'Ali',
            'guardian_name' => 'Guardian',
            'guardian_phone' => '0612345679',
            'class_id' => $class->id,
            'status' => 'active',
            'student_year' => 2026,
            'student_sequence' => 2,
        ]);

        $this->actingAs($teacher->user)->post(route('students.photo', $student), [
            'photo' => UploadedFile::fake()->image('student.jpg'),
        ])->assertForbidden();

        $this->actingAs($teacher->user)->post(route('teachers.photo', $teacher), [
            'photo' => UploadedFile::fake()->image('teacher.jpg'),
        ])->assertForbidden();

        $this->actingAs($teacher->user)->delete(route('students.photo.destroy', $student))->assertForbidden();
        $this->actingAs($teacher->user)->delete(route('teachers.photo.destroy', $teacher))->assertForbidden();
    }

    #[Test]
    public function an_invalid_photo_is_rejected(): void
    {
        $this->actingAs($this->admin())->post('/teachers', [
            'name' => 'Amina Yusuf',
            'username' => 'amina',
            'photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('photo');
    }
}
