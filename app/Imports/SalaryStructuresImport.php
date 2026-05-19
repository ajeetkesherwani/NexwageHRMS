<?php

namespace App\Imports;

use App\Models\SalaryComponent;
use App\Models\SalaryStructure;
use App\Models\SalaryStructureComponent;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SalaryStructuresImport implements ToCollection, WithHeadingRow
{
    public array $errors = [];

    public int $imported = 0;

    public function __construct(protected ?int $scopedCompanyId = null) {}

    public function collection(Collection $rows)
    {
        $grouped = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $name = trim((string) ($row['structure_name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $companyId = (int) ($row['company_id'] ?? $this->scopedCompanyId);
            if (! $companyId) {
                $this->errors[] = "Line {$line}: company_id required.";

                continue;
            }

            $key = $companyId.'|'.$name;
            $grouped[$key]['meta'] = [
                'company_id' => $companyId,
                'name' => $name,
                'description' => $row['description'] ?? null,
                'min_ctc' => $row['min_ctc'] ?? null,
                'max_ctc' => $row['max_ctc'] ?? null,
                'effective_from' => $row['effective_from'] ?? null,
                'is_default' => in_array(strtolower((string) ($row['is_default'] ?? '')), ['1', 'yes', 'true'], true),
            ];
            $grouped[$key]['components'][] = [
                'line' => $line,
                'code' => strtoupper(trim((string) ($row['component_code'] ?? ''))),
                'override_value' => $row['override_value'] ?? null,
                'sort_order' => (int) ($row['sort_order'] ?? 1),
            ];
        }

        DB::transaction(function () use ($grouped) {
            foreach ($grouped as $group) {
                $meta = $group['meta'];
                $structure = SalaryStructure::create([
                    'company_id' => $meta['company_id'],
                    'name' => $meta['name'],
                    'description' => $meta['description'],
                    'min_ctc' => $meta['min_ctc'],
                    'max_ctc' => $meta['max_ctc'],
                    'effective_from' => $meta['effective_from'],
                    'is_default' => $meta['is_default'],
                    'is_active' => true,
                ]);

                foreach ($group['components'] as $comp) {
                    if ($comp['code'] === '') {
                        continue;
                    }

                    $component = SalaryComponent::where('company_id', $meta['company_id'])
                        ->where('code', $comp['code'])
                        ->first();

                    if (! $component) {
                        $this->errors[] = "Line {$comp['line']}: component code {$comp['code']} not found.";

                        continue;
                    }

                    SalaryStructureComponent::create([
                        'salary_structure_id' => $structure->id,
                        'salary_component_id' => $component->id,
                        'override_value' => $comp['override_value'],
                        'sort_order' => $comp['sort_order'],
                        'is_mandatory' => true,
                    ]);
                }

                $this->imported++;
            }
        });
    }
}
