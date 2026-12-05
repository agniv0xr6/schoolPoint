<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Support\StudentImportParser;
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
            ['SP-S-01', 'SP-S-02'],
            Student::orderBy('id')->pluck('student_id')->all()
        );
        $first = Student::where('student_id', 'SP-S-01')->firstOrFail();
        $second = Student::where('student_id', 'SP-S-02')->firstOrFail();

        $this->assertSame('2024-09-01', $first->admission_date->toDateString());
        $this->assertSame('OLD-101', $first->old_number);
        $this->assertSame('2025-01-10', $second->admission_date->toDateString());
        $this->assertNull($second->old_number);
    }

    #[Test]
    public function word_and_excel_templates_download_and_parse(): void
    {
        $admin = $this->admin();

        foreach ([
            ['word', 'docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            ['excel', 'xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        ] as [$type, $extension, $mime]) {
            $response = $this->actingAs($admin)->get(route('students.import.template.'.$type));

            $response->assertSuccessful();
            $response->assertHeader('content-type', $mime);
            $response->assertDownload('student-import-template.'.$extension);

            $file = UploadedFile::fake()->createWithContent('template.'.$extension, $response->streamedContent());
            $parsed = (new StudentImportParser)->parse($file);

            $this->assertSame(['Name', 'Class', 'Number', 'Parent', 'Phone'], $parsed['headers']);
            $this->assertSame('Amina Yusuf', $parsed['rows'][0][0]);
            $this->assertSame('Class 1', $parsed['rows'][0][1]);
        }
    }

    #[Test]
    public function students_can_be_imported_into_a_selected_class_without_a_class_column(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::firstOrFail();
        $file = UploadedFile::fake()->createWithContent(
            'students.csv',
            "Name,Number,Parent,Phone\nAmina Yusuf,ADM-201,Hodan,0612345678\n"
        );

        $this->actingAs($admin)->post('/students/import/preview', [
            'file' => $file,
            'class_id' => $class->id,
        ])->assertSuccessful()->assertSee($class->name);

        $this->actingAs($admin)->post('/students/import/store')->assertRedirect(route('students.index'));

        $student = Student::firstOrFail();
        $this->assertSame($class->id, $student->class_id);
        $this->assertSame('Amina', $student->first_name);
        $this->assertSame('Yusuf', $student->last_name);
        $this->assertSame('ADM-201', $student->admission_number);
    }

    #[Test]
    public function friendly_excel_headers_and_a_single_name_column_are_mapped(): void
    {
        $admin = $this->admin();
        $file = UploadedFile::fake()->createWithContent(
            'students.csv',
            "Name,Class,Number,Parent,Phone\nAmina Yusuf,Class 1,ADM-202,Hodan,0612345679\n"
        );

        $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
            ->assertSuccessful()
            ->assertSee('Amina');

        $this->actingAs($admin)->post('/students/import/store')->assertRedirect(route('students.index'));

        $student = Student::firstOrFail();
        $this->assertSame('Amina', $student->first_name);
        $this->assertSame('Yusuf', $student->last_name);
        $this->assertSame('ADM-202', $student->admission_number);
        $this->assertSame('0612345679', $student->guardian_phone);
    }

    #[Test]
    public function an_xlsx_table_is_parsed_and_imported(): void
    {
        $admin = $this->admin();
        $file = $this->xlsx([
            ['Name', 'Class', 'Number', 'Parent', 'Phone'],
            ['Amina Yusuf', 'Class 1', 'ADM-301', 'Hodan', '0612345678'],
        ]);

        $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
            ->assertSuccessful()
            ->assertSee('Amina');

        $this->actingAs($admin)->post('/students/import/store')->assertRedirect(route('students.index'));

        $student = Student::firstOrFail();
        $this->assertSame('Amina', $student->first_name);
        $this->assertSame('Class 1', $student->schoolClass?->name);
        $this->assertSame('ADM-301', $student->admission_number);
    }

    #[Test]
    public function a_docx_table_is_parsed_and_imported(): void
    {
        $admin = $this->admin();
        $file = $this->docx([
            ['Name', 'Class', 'Number', 'Parent', 'Phone'],
            ['Amina Yusuf', 'Class 1', 'ADM-401', 'Hodan', '0612345678'],
        ]);

        $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
            ->assertSuccessful()
            ->assertSee('Amina');

        $this->actingAs($admin)->post('/students/import/store')->assertRedirect(route('students.index'));

        $student = Student::firstOrFail();
        $this->assertSame('Amina', $student->first_name);
        $this->assertSame('Class 1', $student->schoolClass?->name);
        $this->assertSame('ADM-401', $student->admission_number);
    }

    /** @param array<int, array<int, string>> $rows */
    private function xlsx(array $rows): UploadedFile
    {
        $sheetRows = '';

        foreach ($rows as $rowIndex => $values) {
            $sheetRows .= '<row r="'.($rowIndex + 1).'">';

            foreach ($values as $columnIndex => $value) {
                $reference = chr(65 + $columnIndex).($rowIndex + 1);
                $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $sheetRows .= '<c r="'.$reference.'" t="inlineStr"><is><t>'.$escaped.'</t></is></c>';
            }

            $sheetRows .= '</row>';
        }

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .$sheetRows
            .'</sheetData></worksheet>';

        return UploadedFile::fake()->createWithContent('students.xlsx', $this->zip([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Students" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/worksheets/sheet1.xml' => $sheet,
        ]));
    }

    /** @param array<int, array<int, string>> $rows */
    private function docx(array $rows): UploadedFile
    {
        $xmlRows = '';

        foreach ($rows as $values) {
            $xmlRows .= '<w:tr>';

            foreach ($values as $value) {
                $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $xmlRows .= '<w:tc><w:p><w:r><w:t xml:space="preserve">'.$escaped.'</w:t></w:r></w:p></w:tc>';
            }

            $xmlRows .= '</w:tr>';
        }

        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:tbl>'
            .$xmlRows
            .'</w:tbl></w:body></w:document>';

        return UploadedFile::fake()->createWithContent('students.docx', $this->zip([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>',
            'word/document.xml' => $document,
        ]));
    }

    /** @param array<string, string> $entries */
    private function zip(array $entries): string
    {
        $path = tempnam(sys_get_temp_dir(), 'student-import-');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        foreach ($entries as $name => $contents) {
            $zip->addFromString($name, $contents);
        }

        $zip->close();
        $bytes = (string) file_get_contents($path);
        @unlink($path);

        return $bytes;
    }
}
