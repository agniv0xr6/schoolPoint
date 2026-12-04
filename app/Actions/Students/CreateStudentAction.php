<?php

namespace App\Actions\Students;

use App\Models\Student;
use App\Support\Audit;
use App\Support\IdNumber;
use App\Support\IdType;
use Illuminate\Support\Facades\DB;

class CreateStudentAction
{
    public function handle(array $data): Student
    {
        return DB::transaction(function () use ($data) {
            $number = IdNumber::allocate(IdType::Student);

            $student = Student::create(array_merge($data, [
                'student_id' => $number['id'],
                'id_type' => IdType::Student->value,
                'id_sequence' => $number['sequence'],
                'student_year' => (int) now()->year,
                'student_sequence' => $number['sequence'],
                'admission_date' => $data['admission_date'] ?? now()->toDateString(),
                'status' => $data['status'] ?? 'active',
            ]));

            Audit::record('students.created', 'Student created.', [
                'student_id' => $student->student_id,
                'class_id' => $student->class_id,
            ]);

            return $student;
        });
    }
}
