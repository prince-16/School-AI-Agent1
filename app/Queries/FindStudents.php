<?php

namespace App\Queries;

use App\Models\Student;
use Illuminate\Support\Str;

class FindStudents
{
    /**
     * @return list<Student>
     */
    public function matching(string $term): array
    {
        $term = trim($term);

        if ($term === '') {
            return [];
        }

        $needle = Str::lower($term);
        $matches = [];

        foreach (Student::query()->orderBy('first_name')->orderBy('last_name')->orderBy('id')->get() as $student) {
            $haystacks = [
                Str::lower($student->admission_number),
                Str::lower($student->first_name),
                Str::lower((string) $student->last_name),
                Str::lower($student->fullName()),
            ];

            foreach ($haystacks as $haystack) {
                if ($haystack === $needle || str_contains($haystack, $needle)) {
                    $matches[] = $student;
                    break;
                }
            }
        }

        return $matches;
    }
}
