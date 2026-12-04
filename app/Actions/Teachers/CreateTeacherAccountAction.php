<?php

namespace App\Actions\Teachers;

use App\Models\Teacher;
use App\Models\User;
use App\Support\Audit;
use App\Support\IdNumber;
use App\Support\IdType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateTeacherAccountAction
{
    public function handle(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $temporaryPassword = Str::password(12);
            $number = IdNumber::allocate(IdType::Teacher);

            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'password' => $temporaryPassword,
                'role' => 'teacher',
                'must_change_password' => true,
                'is_active' => true,
            ]);

            $teacher = Teacher::create([
                'user_id' => $user->id,
                'teacher_id' => $number['id'],
                'id_type' => IdType::Teacher->value,
                'id_sequence' => $number['sequence'],
                'employee_number' => $data['employee_number'] ?? null,
                'phone' => $data['phone'] ?? null,
                'photo_path' => $data['photo_path'] ?? null,
                'status' => 'active',
            ]);

            Audit::record('teachers.created', 'Teacher account created.', [
                'teacher_id' => $teacher->id,
                'user_id' => $user->id,
                'username' => $user->username,
            ]);

            return [$teacher, $temporaryPassword];
        });
    }
}
