<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Students\CreateStudentAction;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Support\Audit;
use App\Support\StudentImportMapper;
use App\Support\StudentImportParser;
use App\Support\StudentImportTemplate;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StudentImportController extends Controller
{
    private const MAX_ROWS = 500;

    private const HEADERS = [
        'first_name',
        'last_name',
        'gender',
        'date_of_birth',
        'guardian_name',
        'guardian_phone',
        'admission_number',
        'class_name',
        'status',
        'admission_date',
        'old_number',
    ];

    public function index(Request $request)
    {
        $this->authorize('create', Student::class);

        $classes = SchoolClass::orderBy('name')->get(['id', 'name']);
        $selectedClass = $request->filled('class_id')
            ? $classes->firstWhere('id', (int) $request->input('class_id'))
            : null;

        return view('admin.students.import', compact('classes', 'selectedClass'));
    }

    public function template()
    {
        $this->authorize('create', Student::class);

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, self::HEADERS);
            fputcsv($handle, [
                'Amina', 'Yusuf', 'Female', '2015-04-12', 'Hodan Yusuf', '0612345678',
                'ADM-001', 'Class 1', 'active', '2026-01-15', 'OLD-001',
            ]);
            fclose($handle);
        }, 'student-import-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function wordTemplate()
    {
        $this->authorize('create', Student::class);

        return response()->streamDownload(
            fn () => print StudentImportTemplate::word(),
            'student-import-template.docx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
        );
    }

    public function excelTemplate()
    {
        $this->authorize('create', Student::class);

        return response()->streamDownload(
            fn () => print StudentImportTemplate::excel(),
            'student-import-template.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function preview(Request $request)
    {
        $this->authorize('create', Student::class);

        $request->validate([
            'file' => ['required', 'file', 'extensions:csv,txt,xlsx,docx', 'max:5120'],
            'class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
        ]);

        $selectedClass = $request->filled('class_id')
            ? SchoolClass::findOrFail($request->integer('class_id'))
            : null;

        try {
            $parsed = (new StudentImportParser)->parse($request->file('file'));
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $mapping = (new StudentImportMapper)->map($parsed['headers'], $selectedClass === null);

        if ($mapping['missing'] !== []) {
            $columns = collect($mapping['missing'])
                ->map(fn (string $field) => __('messages.import_column_'.$field))
                ->implode(', ');

            return back()->with('error', __('messages.import_missing_columns', ['columns' => $columns]));
        }

        $classes = SchoolClass::all()->keyBy(fn (SchoolClass $class) => mb_strtolower(trim($class->name)));
        $existingAdmissions = Student::whereNotNull('admission_number')->pluck('admission_number')->map(fn ($value) => mb_strtolower((string) $value))->all();
        $existingOldNumbers = Student::whereNotNull('old_number')->pluck('old_number')->map(fn ($value) => mb_strtolower((string) $value))->all();
        $seenAdmissions = [];
        $seenOldNumbers = [];
        $rows = [];

        foreach ($parsed['rows'] as $index => $values) {
            $data = $this->extractRow($values, $mapping['map']);
            $errors = [];

            if ($data['first_name'] === '' && $data['last_name'] === '' && $data['full_name'] !== '') {
                $parts = preg_split('/\s+/', trim($data['full_name'])) ?: [];
                $data['first_name'] = array_shift($parts) ?? '';
                $data['last_name'] = implode(' ', $parts);
            }

            $required = [
                'first_name' => __('messages.student_first_name'),
                'last_name' => __('messages.student_last_name'),
                'guardian_name' => __('messages.guardian_name'),
                'guardian_phone' => __('messages.guardian_phone'),
            ];

            if ($selectedClass === null) {
                $required['class_name'] = __('messages.class');
            }

            foreach ($required as $field => $label) {
                if (trim((string) ($data[$field] ?? '')) === '') {
                    $errors[] = __('messages.import_required', ['field' => $label]);
                }
            }

            $class = $selectedClass;

            if ($selectedClass !== null) {
                $data['class_name'] = $selectedClass->name;
            } else {
                $class = $classes->get(mb_strtolower(trim($data['class_name'])));

                if ($data['class_name'] !== '' && ! $class) {
                    $errors[] = __('messages.import_unknown_class', ['class' => $data['class_name']]);
                }
            }

            foreach (['date_of_birth', 'admission_date'] as $dateField) {
                $data[$dateField] = $this->normaliseDate($data[$dateField]);

                if ($data[$dateField] !== null && ! strtotime($data[$dateField])) {
                    $errors[] = __('messages.import_bad_date');
                }
            }

            $status = $data['status'] !== '' ? mb_strtolower($data['status']) : 'active';

            if (! in_array($status, ['active', 'graduated', 'left'], true)) {
                $errors[] = __('messages.import_bad_status');
            }

            $admission = $data['admission_number'];

            if ($admission !== '') {
                $key = mb_strtolower($admission);

                if (in_array($key, $existingAdmissions, true) || in_array($key, $seenAdmissions, true)) {
                    $errors[] = __('messages.import_duplicate_admission', ['admission' => $admission]);
                }

                $seenAdmissions[] = $key;
            }

            $oldNumber = $data['old_number'];

            if ($oldNumber !== '') {
                $key = mb_strtolower($oldNumber);

                if (in_array($key, $existingOldNumbers, true) || in_array($key, $seenOldNumbers, true)) {
                    $errors[] = __('messages.import_duplicate_old_number', ['number' => $oldNumber]);
                }

                $seenOldNumbers[] = $key;
            }

            $rows[] = [
                'row' => $index + 2,
                'data' => [
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'gender' => $data['gender'] ?: null,
                    'date_of_birth' => $data['date_of_birth'],
                    'guardian_name' => $data['guardian_name'],
                    'guardian_phone' => $data['guardian_phone'],
                    'admission_number' => $admission ?: null,
                    'admission_date' => $data['admission_date'],
                    'old_number' => $oldNumber ?: null,
                    'class_id' => $class?->id,
                    'status' => $status,
                ],
                'class_name' => $class?->name ?? $data['class_name'],
                'errors' => $errors,
            ];
        }

        if (count($rows) > self::MAX_ROWS) {
            return back()->with('error', __('messages.import_too_many_rows'));
        }

        $request->session()->put('student_import_rows', $rows);
        $invalidCount = collect($rows)->filter(fn ($row) => count($row['errors']) > 0)->count();

        return view('admin.students.import-preview', [
            'rows' => $rows,
            'invalidCount' => $invalidCount,
            'validCount' => count($rows) - $invalidCount,
            'selectedClass' => $selectedClass,
        ]);
    }

    public function import(Request $request, CreateStudentAction $action)
    {
        $this->authorize('create', Student::class);

        $rows = $request->session()->get('student_import_rows', []);

        if (count($rows) === 0) {
            return redirect()->route('students.import')->with('error', __('messages.import_no_rows'));
        }

        $invalidCount = collect($rows)->filter(fn ($row) => count($row['errors']) > 0)->count();
        $skipBadRows = $request->boolean('skip_bad_rows');

        if ($invalidCount > 0 && ! $skipBadRows) {
            return back()->with('error', __('messages.import_has_errors'));
        }

        $toSave = $skipBadRows
            ? collect($rows)->filter(fn ($row) => count($row['errors']) === 0)->values()
            : collect($rows);

        if ($toSave->isEmpty()) {
            return back()->with('error', __('messages.import_no_valid_rows'));
        }

        DB::transaction(function () use ($toSave, $action) {
            foreach ($toSave as $row) {
                $action->handle($row['data']);
            }
        });

        Audit::record('students.imported', 'Students imported.', ['count' => $toSave->count()]);

        $request->session()->forget(['student_import_rows']);

        return redirect()->route('students.index')->with('status', __('messages.import_complete', ['count' => $toSave->count()]));
    }

    /**
     * @param  array<int, string>  $values
     * @param  array<string, int>  $map
     * @return array<string, string>
     */
    private function extractRow(array $values, array $map): array
    {
        $data = [
            'first_name' => '',
            'last_name' => '',
            'full_name' => '',
            'gender' => '',
            'date_of_birth' => '',
            'guardian_name' => '',
            'guardian_phone' => '',
            'admission_number' => '',
            'class_name' => '',
            'status' => '',
            'admission_date' => '',
            'old_number' => '',
        ];

        foreach ($map as $field => $index) {
            $data[$field] = trim((string) ($values[$index] ?? ''));
        }

        return $data;
    }

    private function normaliseDate(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        // Excel stores dates as days since 1899-12-30 (the leap-year bug).
        if (is_numeric($value) && (float) $value >= 20000 && (float) $value <= 80000) {
            return Carbon::create(1899, 12, 30)->addDays((int) $value)->toDateString();
        }

        return $value;
    }
}
