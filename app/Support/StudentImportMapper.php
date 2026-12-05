<?php

namespace App\Support;

final class StudentImportMapper
{
    /**
     * Friendly headers a school is likely to have in an Excel or Word table.
     * The canonical CSV headers are included too.
     */
    private const ALIASES = [
        'first_name' => ['first name', 'firstname', 'given name', 'given names', 'first'],
        'last_name' => ['last name', 'lastname', 'surname', 'family name', 'last'],
        'full_name' => ['name', 'full name', 'student name', 'student', 'names'],
        'gender' => ['gender', 'sex'],
        'date_of_birth' => ['date of birth', 'dob', 'birth date', 'birthdate', 'birthday'],
        'guardian_name' => ['guardian name', 'guardian', 'parent name', 'parent', 'father name', 'mother name', 'caregiver'],
        'guardian_phone' => ['guardian phone', 'phone', 'phone number', 'contact', 'contact number', 'parent phone', 'parent contact', 'guardian contact', 'mobile', 'mobile number', 'telephone', 'tel'],
        'admission_number' => ['admission number', 'admission no', 'adm no', 'admission', 'student number', 'student no', 'number', 'no', 's n', 'student id', 'id number', 'roll number'],
        'class_name' => ['class', 'class name', 'grade', 'grade name', 'section'],
        'status' => ['status'],
        'admission_date' => ['admission date', 'joined', 'join date', 'joining date', 'enrollment date', 'enrolment date'],
        'old_number' => ['old number', 'old admission number', 'previous number', 'previous admission number'],
    ];

    /**
     * @param  array<int, string>  $headers
     * @return array{map: array<string, int>, missing: array<int, string>}
     */
    public function map(array $headers, bool $classRequired = true): array
    {
        $normalised = array_map(fn ($header) => $this->normalise($header), $headers);
        $map = [];

        foreach (self::ALIASES as $field => $aliases) {
            $index = $this->find($normalised, $aliases);

            if ($index !== null) {
                $map[$field] = $index;
            }
        }

        // Prefer separate first/last columns when both exist. If only a single
        // Name column is present, let the controller split it.
        if (isset($map['first_name'], $map['last_name'])) {
            unset($map['full_name']);
        }

        $missing = [];

        if (! isset($map['full_name']) && (! isset($map['first_name']) || ! isset($map['last_name']))) {
            $missing[] = 'student_name';
        }

        foreach (['guardian_name', 'guardian_phone'] as $field) {
            if (! isset($map[$field])) {
                $missing[] = $field;
            }
        }

        if ($classRequired && ! isset($map['class_name'])) {
            $missing[] = 'class_name';
        }

        return ['map' => $map, 'missing' => $missing];
    }

    /** @param array<int, string> $headers */
    private function find(array $headers, array $aliases): ?int
    {
        foreach ($headers as $index => $header) {
            if (in_array($header, $aliases, true)) {
                return $index;
            }
        }

        return null;
    }

    private function normalise(string $header): string
    {
        $header = mb_strtolower(trim($header));
        $header = str_replace(['_', '-', '/', '.', ',', ':', ';', "'", '"', '(', ')'], ' ', $header);
        $header = preg_replace('/\s+/', ' ', $header) ?? $header;

        return trim($header);
    }
}
