<?php

namespace Database\Seeders;

use App\Actions\Attendance\SaveAttendanceAction;
use App\Actions\Fees\RecordFeePaymentAction;
use App\Actions\Students\CreateStudentAction;
use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Models\Fee;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Support\IdNumber;
use App\Support\IdType;
use App\Support\SchoolDays;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('Demo data cannot be seeded in production.');
        }

        $classes = collect(['Class 1', 'Class 2', 'Class 3'])
            ->map(fn ($name) => SchoolClass::firstOrCreate(['name' => $name], ['status' => 'active']));

        $subjects = collect(['Mathematics', 'English', 'Science', 'Social Studies', 'Religious Education'])
            ->map(fn ($name) => Subject::firstOrCreate(['name' => $name]));

        $teacherNames = [
            ['name' => 'Amina Yusuf', 'username' => 'teacher1', 'phone' => '0611000001'],
            ['name' => 'Hodan Ali', 'username' => 'teacher2', 'phone' => '0611000002'],
            ['name' => 'Mohamed Omar', 'username' => 'teacher3', 'phone' => '0611000003'],
            ['name' => 'Sahra Abdi', 'username' => 'teacher4', 'phone' => '0611000004'],
        ];

        $teachers = collect($teacherNames)->map(function ($data) {
            $user = User::firstOrCreate(
                ['username' => $data['username']],
                [
                    'name' => $data['name'],
                    'password' => 'password',
                    'role' => 'teacher',
                    'must_change_password' => false,
                    'is_active' => true,
                ]
            );

            $teacher = Teacher::firstOrCreate(
                ['user_id' => $user->id],
                ['phone' => $data['phone'], 'status' => 'active']
            );

            if (! $teacher->teacher_id) {
                $number = IdNumber::allocate(IdType::Teacher);
                $teacher->update([
                    'teacher_id' => $number['id'],
                    'id_type' => IdType::Teacher->value,
                    'id_sequence' => $number['sequence'],
                ]);
            }

            return $teacher;
        });

        foreach ($classes as $index => $class) {
            $class->update(['class_teacher_id' => $teachers[$index]->id]);
        }

        foreach ($classes as $class) {
            foreach ($subjects as $index => $subject) {
                ClassSubject::firstOrCreate(
                    ['class_id' => $class->id, 'subject_id' => $subject->id],
                    ['teacher_id' => $teachers[$index % $teachers->count()]->id]
                );
            }
        }

        if (! Student::query()->exists()) {
            $firstNames = ['Amina', 'Hodan', 'Mohamed', 'Sahra', 'Ali', 'Fatima', 'Omar', 'Khadija', 'Yusuf', 'Halima'];
            $lastNames = ['Yusuf', 'Ali', 'Omar', 'Abdi', 'Hassan', 'Ahmed', 'Farah', 'Warsame'];
            $action = app(CreateStudentAction::class);

            for ($i = 1; $i <= 30; $i++) {
                $class = $classes[($i - 1) % $classes->count()];

                $action->handle([
                    'first_name' => $firstNames[($i - 1) % count($firstNames)],
                    'last_name' => $lastNames[($i - 1) % count($lastNames)],
                    'gender' => $i % 2 === 0 ? 'Female' : 'Male',
                    'guardian_name' => 'Guardian '.$i,
                    'guardian_phone' => '06120000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                    'admission_date' => now()->subDays(20 + ($i * 11))->toDateString(),
                    'old_number' => $i % 7 === 0 ? 'OLD-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT) : null,
                    'class_id' => $class->id,
                ]);
            }
        }

        $this->seedFees($classes);
        $this->seedAttendance($classes, $teachers);
        $this->seedPayments();
    }

    /**
     * Attendance history for the last ~4 school weeks, through yesterday.
     * Today is left unmarked so the demo can show the take-attendance flow live.
     */
    private function seedAttendance($classes, $teachers): void
    {
        $dates = SchoolDays::datesBetween(
            now()->subDays(29)->startOfDay(),
            now()->subDay()->startOfDay(),
            Setting::schoolDays(),
        );

        if ($dates === []) {
            return;
        }

        $action = app(SaveAttendanceAction::class);

        foreach ($classes as $classIndex => $class) {
            $students = Student::where('class_id', $class->id)
                ->where('status', 'active')
                ->orderBy('id')
                ->pluck('id');

            $marker = $teachers[$classIndex]->user;

            if ($students->isEmpty() || ! $marker) {
                continue;
            }

            foreach ($dates as $dayIndex => $date) {
                $statuses = [];

                foreach ($students as $studentIndex => $studentId) {
                    $roll = ($classIndex * 7 + $dayIndex * 3 + $studentIndex) % 10;
                    $statuses[$studentId] = $roll === 0
                        ? 'absent'
                        : ($roll <= 2 ? 'late' : 'present');
                }

                $action->handle($class, $date, $statuses, null, $marker);
            }
        }
    }

    /**
     * A payment history so fee reports and analytics are not hollow after a reset:
     * every third fee is collected in full, every third is half paid, the rest unpaid.
     */
    private function seedPayments(): void
    {
        $payer = User::where('role', 'admin')->orderBy('id')->first()
            ?? User::where('username', 'teacher1')->first()
            ?? User::where('role', 'teacher')->orderBy('id')->first();

        if (! $payer) {
            return;
        }

        $action = app(RecordFeePaymentAction::class);
        $fees = Fee::where('status', '!=', 'void')->orderBy('id')->get();

        foreach ($fees as $index => $fee) {
            if (FeePayment::where('fee_id', $fee->id)->exists()) {
                continue;
            }

            $mode = $index % 3;

            if ($mode === 2) {
                continue;
            }

            $balance = bcsub((string) $fee->amount, (string) $fee->amount_paid, 2);

            if (bccomp($balance, '0.00', 2) <= 0) {
                continue;
            }

            $action->handle($fee, [
                'reference' => sprintf('DEMO-%04d', $fee->id),
                'amount' => $mode === 0 ? $balance : bcdiv($balance, '2', 2),
                'paid_at' => now()->subDays(($index % 26) + 2)->toDateString(),
                'method' => 'cash',
                'note' => null,
            ], $payer);
        }
    }

    private function seedFees($classes): void
    {
        $dueDate = now()->addDays(30)->toDateString();

        foreach ($classes as $index => $class) {
            $structures = [
                ['name' => 'Tuition', 'amount' => 120 + ($index * 15), 'bill' => true],
                ['name' => 'Books', 'amount' => 25, 'bill' => true],
                ['name' => 'Uniform', 'amount' => 20, 'bill' => false],
            ];

            foreach ($structures as $definition) {
                $structure = FeeStructure::firstOrCreate(
                    [
                        'class_id' => $class->id,
                        'name' => $definition['name'],
                        'currency' => 'USD',
                    ],
                    [
                        'amount' => $definition['amount'],
                        'is_active' => true,
                    ]
                );

                if (! $definition['bill']) {
                    continue;
                }

                $students = Student::where('class_id', $class->id)
                    ->where('status', 'active')
                    ->get();

                foreach ($students as $student) {
                    Fee::firstOrCreate(
                        [
                            'student_id' => $student->id,
                            'fee_structure_id' => $structure->id,
                        ],
                        [
                            'class_id' => $class->id,
                            'title' => $structure->name,
                            'amount' => $structure->amount,
                            'amount_paid' => '0.00',
                            'currency' => $structure->currency,
                            'status' => 'unpaid',
                            'due_date' => $dueDate,
                            'billed_at' => now(),
                        ]
                    );
                }
            }
        }
    }
}
