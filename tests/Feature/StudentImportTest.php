<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingSeeder::class);
        SchoolClass::create(['name' => 'Class 1', 'status' => 'active']);
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'username' => 'admin'.Str::lower(Str::random(6)),
        ]);
    }

    private function csv(array $rows): UploadedFile
    {
        $header = "first_name,last_name,gender,date_of_birth,guardian_name,guardian_phone,admission_number,class_name,status\n";
        $body = '';

        foreach ($rows as $row) {
            $body .= implode(',', $row)."\n";
        }

        return UploadedFile::fake()->createWithContent('students.csv', $header.$body);
    }

    #[Test]
    public function the_import_page_and_template_are_available(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/students/import')->assertSuccessful();
        $this->actingAs($admin)->get('/students/import/template')
            ->assertSuccessful()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    #[Test]
    public function a_valid_csv_can_be_previewed_and_imported(): void
    {
        $admin = $this->admin();
        $file = $this->csv([
            ['Amina', 'Yusuf', 'Female', '2015-04-12', 'Hodan', '0612345678', 'ADM-001', 'Class 1', 'active'],
        ]);

        $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
            ->assertSuccessful()
            ->assertSee('Amina')
            ->assertSee('Valid rows');

        $this->actingAs($admin)->post('/students/import/store')
            ->assertRedirect(route('students.index'));

        $this->assertSame(1, Student::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'students.imported']);
    }

    #[Test]
    public function invalid_rows_save_nothing_unless_bad_rows_are_skipped(): void
    {
        $admin = $this->admin();
        $file = $this->csv([
            ['Amina', 'Yusuf', 'Female', '2015-04-12', 'Hodan', '0612345678', 'ADM-001', 'Class 1', 'active'],
            ['Hodan', 'Ali', 'Female', '2015-04-12', 'Sahra', '0611111111', 'ADM-002', 'Missing Class', 'active'],
        ]);

        $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
            ->assertSuccessful()
            ->assertSee('Missing Class')
            ->assertSee('does not exist');

        $this->actingAs($admin)->post('/students/import/store')
            ->assertSessionHas('error');

        $this->assertSame(0, Student::count());

        $this->actingAs($admin)->post('/students/import/store', ['skip_bad_rows' => 1])
            ->assertRedirect(route('students.index'));

        $this->assertSame(1, Student::count());
        $this->assertDatabaseHas('students', ['first_name' => 'Amina']);
    }

    #[Test]
    public function a_utf8_bom_file_with_somali_and_arabic_names_is_accepted(): void
    {
        $csv = "\xEF\xBB\xBFfirst_name,last_name,gender,date_of_birth,guardian_name,guardian_phone,admission_number,class_name,status\n";
        $csv .= "Faarah,Maxamed,Female,,Hodan,0612345678,ADM-BOM-1,Class 1,active\n";
        $csv .= "فاطمة,علي,Female,,سارة,0612345679,ADM-BOM-2,Class 1,active\n";
        $file = UploadedFile::fake()->createWithContent('bom.csv', $csv);

        $this->actingAs($this->admin())->post('/students/import/preview', ['file' => $file])
            ->assertSuccessful()
            ->assertSee('Faarah')
            ->assertSee('فاطمة');

        $this->actingAs($this->admin())->post('/students/import/store')
            ->assertRedirect(route('students.index'));

        $this->assertDatabaseHas('students', ['first_name' => 'Faarah']);
        $this->assertDatabaseHas('students', ['first_name' => 'فاطمة']);
    }

    #[Test]
    public function more_than_five_hundred_rows_are_rejected(): void
    {
        $csv = "first_name,last_name,gender,date_of_birth,guardian_name,guardian_phone,admission_number,class_name,status\n";
        for ($i = 0; $i < 501; $i++) {
            $csv .= "Amina,{$i},Female,,Hodan,0612345678,ADM-{$i},Class 1,active\n";
        }

        $this->actingAs($this->admin())
            ->post('/students/import/preview', ['file' => UploadedFile::fake()->createWithContent('big.csv', $csv)])
            ->assertSessionHas('error');
    }

    #[Test]
    public function a_bad_header_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('bad.csv', "name,class\nAmina,Class 1\n");

        $this->actingAs($this->admin())->post('/students/import/preview', ['file' => $file])
            ->assertSessionHas('error');
    }

    #[Test]
    public function a_teacher_cannot_import_students(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'username' => 'teacher1']);

        $this->actingAs($teacher)->get('/students/import')->assertForbidden();
        $this->actingAs($teacher)->post('/students/import/preview', [])->assertForbidden();
    }

    #[Test]
    public function optional_admission_date_and_old_number_are_imported_in_file_order(): void
    {
        $admin = $this->admin();
        $header = "first_name,last_name,gender,date_of_birth,guardian_name,guardian_phone,admission_number,class_name,status,admission_date,old_number\n";
        $file = UploadedFile::fake()->createWithContent('students.csv', $header
            ."Amina,Yusuf,Female,2015-04-12,Hodan,0612345678,ADM-101,Class 1,active,2024-09-01,OLD-101\n"
            ."Hodan,Ali,Male,2016-02-03,Hodan,0612345679,ADM-102,Class 1,active,2025-01-10,\n");

        $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
            ->assertSuccessful()
            ->assertSee('2024-09-01')
            ->assertSee('OLD-101');

        $this->actingAs($admin)->post('/students/import/store')->assertRedirect(route('students.index'));

        $this->assertSame(
            ['RA-S-0001', 'RA-S-0002'],
            Student::orderBy('id')->pluck('student_id')->all()
        );
        $first = Student::where('student_id', 'RA-S-0001')->firstOrFail();
        $second = Student::where('student_id', 'RA-S-0002')->firstOrFail();

        $this->assertSame('2024-09-01', $first->admission_date->toDateString());
        $this->assertSame('OLD-101', $first->old_number);
        $this->assertSame('2025-01-10', $second->admission_date->toDateString());
        $this->assertNull($second->old_number);
    }
}
