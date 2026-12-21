<?php

namespace App\Support;

class DepartmentIcon
{
    /** @return array{key: string, background: string, foreground: string} */
    public static function forName(string $name, ?string $description = null): array
    {
        $normalizedName = self::normalize($name);
        $normalizedDescription = self::normalize($description ?? '');

        $mappings = [
            'cardiology' => [
                'terms' => ['cardio', 'cardiac', 'heart', 'ecg', 'cardiovascular'],
                'background' => 'bg-rose-50',
                'foreground' => 'text-rose-600',
            ],
            'neurology' => [
                'terms' => ['neuro', 'brain', 'nervous system'],
                'background' => 'bg-violet-50',
                'foreground' => 'text-violet-600',
            ],
            'orthopedics' => [
                'terms' => ['ortho', 'orthopaed', 'joint', 'bone', 'skeletal', 'fracture'],
                'background' => 'bg-sky-50',
                'foreground' => 'text-sky-600',
            ],
            'pediatrics' => [
                'terms' => ['pediatr', 'paediatr', 'child', 'children', 'infant', 'newborn'],
                'background' => 'bg-amber-50',
                'foreground' => 'text-amber-600',
            ],
            'dentistry' => [
                'terms' => ['dent', 'tooth', 'teeth', 'oral health'],
                'background' => 'bg-cyan-50',
                'foreground' => 'text-cyan-700',
            ],
            'oncology' => [
                'terms' => ['oncolog', 'cancer'],
                'background' => 'bg-fuchsia-50',
                'foreground' => 'text-fuchsia-600',
            ],
            'dermatology' => [
                'terms' => ['dermat', 'skin'],
                'background' => 'bg-orange-50',
                'foreground' => 'text-orange-600',
            ],
            'ophthalmology' => [
                'terms' => ['ophthalm', 'optometr', 'eye'],
                'background' => 'bg-cyan-50',
                'foreground' => 'text-cyan-700',
            ],
            'obstetrics-gynecology' => [
                'terms' => ['gyne', 'gynaec', 'obstet', 'maternity'],
                'background' => 'bg-pink-50',
                'foreground' => 'text-pink-600',
            ],
            'pulmonology' => [
                'terms' => ['pulmon', 'respir', 'lung'],
                'background' => 'bg-teal-50',
                'foreground' => 'text-teal-700',
            ],
            'gastroenterology' => [
                'terms' => ['gastro', 'digestive', 'stomach', 'liver', 'intestinal'],
                'background' => 'bg-orange-50',
                'foreground' => 'text-orange-700',
            ],
            'urology' => [
                'terms' => ['urolog', 'urinary', 'ureter', 'bladder'],
                'background' => 'bg-blue-50',
                'foreground' => 'text-blue-700',
            ],
            'nephrology' => [
                'terms' => ['nephro', 'kidney', 'renal'],
                'background' => 'bg-blue-50',
                'foreground' => 'text-blue-700',
            ],
            'endocrinology' => [
                'terms' => ['endocrin', 'thyroid', 'diabetes', 'hormone'],
                'background' => 'bg-purple-50',
                'foreground' => 'text-purple-700',
            ],
            'psychiatry' => [
                'terms' => ['psychiatr', 'mental health', 'behavioral health'],
                'background' => 'bg-indigo-50',
                'foreground' => 'text-indigo-700',
            ],
            'otorhinolaryngology' => [
                'terms' => ['otorhinolaryng', 'ear nose throat', 'ent', 'hearing'],
                'background' => 'bg-teal-50',
                'foreground' => 'text-teal-700',
            ],
            'emergency-medicine' => [
                'terms' => ['emergency', 'urgent care', 'trauma'],
                'background' => 'bg-red-50',
                'foreground' => 'text-red-600',
            ],
        ];

        foreach ([$normalizedName, $normalizedDescription] as $normalized) {
            foreach ($mappings as $key => $mapping) {
                if (self::matches($normalized, $mapping['terms'])) {
                    return [
                        'key' => $key,
                        'background' => $mapping['background'],
                        'foreground' => $mapping['foreground'],
                    ];
                }
            }
        }

        return [
            'key' => 'general-medicine',
            'background' => 'bg-emerald-50',
            'foreground' => 'text-emerald-700',
        ];
    }

    private static function normalize(string $value): string
    {
        $normalized = mb_strtolower($value);
        $normalized = preg_replace('/[^\pL\pN]+/u', ' ', $normalized) ?? $normalized;

        return trim(preg_replace('/\s+/', ' ', $normalized) ?? $normalized);
    }

    /** @param array<int, string> $terms */
    private static function matches(string $normalized, array $terms): bool
    {
        foreach ($terms as $term) {
            $term = self::normalize($term);

            if ($term === 'ent') {
                if (preg_match('/(?:^|\s)ent(?:$|\s)/', $normalized) === 1) {
                    return true;
                }

                continue;
            }

            if (str_contains($normalized, $term)) {
                return true;
            }
        }

        return false;
    }
}
