<?php

namespace App\Services;

use App\Models\ClinicSetting;
use App\Models\MedicalRecord;
use App\Models\Medicine;
use App\Support\Qty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Clinic prescriptions (non racikan + racikan) shared by the doctor form and the pharmacy edit.
 * Quantities ("nilai") are decimals typed freely (0,25 / 2.5 / 600); units ("satuan") come from
 * config/pharmacy.php. Stock moves by the quantity in the medicine's own stock unit (no conversion).
 */
class PrescriptionService
{
    /** Validation rules for prescriptions[] and racikan[] */
    public static function rules(): array
    {
        $medicine = ['nullable', 'integer', Rule::exists('medicines', 'id')];
        $number = 'nullable|string|max:20';
        $unit = 'nullable|string|max:30';

        return [
            'prescriptions' => 'nullable|array|max:50',
            'prescriptions.*.medicine_id' => $medicine,
            'prescriptions.*.qty' => $number,
            'prescriptions.*.unit' => $unit,
            'prescriptions.*.dosage' => 'nullable|string|max:255',
            'prescriptions.*.notes' => 'nullable|string|max:255',
            'racikan' => 'nullable|array|max:20',
            'racikan.*.name' => 'nullable|string|max:100',
            'racikan.*.qty' => $number,
            'racikan.*.unit' => $unit,
            'racikan.*.dosage' => 'nullable|string|max:255',
            'racikan.*.notes' => 'nullable|string|max:255',
            'racikan.*.fee' => 'nullable|numeric|min:0|max:100000000',
            'racikan.*.components' => 'nullable|array|max:20',
            'racikan.*.components.*.medicine_id' => $medicine,
            'racikan.*.components.*.dose' => $number,
            'racikan.*.components.*.dose_unit' => $unit,
            'racikan.*.components.*.qty' => $number,
            'racikan.*.components.*.unit' => $unit,
        ];
    }

    /**
     * Turn form input into stored prescription lines.
     *
     * @return array{0: array, 1: array<int,float>} [lines, total qty per medicine id]
     * @throws ValidationException when a chosen medicine has no valid quantity
     */
    public function normalize(array $input): array
    {
        $lines = [];
        $errors = [];
        // Only needed for error messages
        $nameOf = fn ($id) => Medicine::withTrashed()->whereKey($id)->value('name') ?? 'obat';

        foreach (array_values($input['prescriptions'] ?? []) as $i => $row) {
            if (empty($row['medicine_id'])) {
                continue;
            }
            $qty = Qty::parse($row['qty'] ?? null);
            if ($qty === null || $qty <= 0) {
                $errors['prescriptions'][] = 'Nilai (jumlah) untuk ' . $nameOf($row['medicine_id']) . ' harus berupa angka lebih dari 0.';
                continue;
            }
            $lines[] = [
                'medicine_id' => (int) $row['medicine_id'],
                'qty' => $qty,
                'unit' => trim((string) ($row['unit'] ?? '')),
                'dosage' => trim((string) ($row['dosage'] ?? '')),
                'notes' => trim((string) ($row['notes'] ?? '')),
            ];
        }

        $defaultFee = (float) (ClinicSetting::get('compounding_fee', 0) ?: 0);
        foreach (array_values($input['racikan'] ?? []) as $racikan) {
            $components = [];
            foreach ($racikan['components'] ?? [] as $component) {
                if (empty($component['medicine_id'])) {
                    continue;
                }
                $qty = Qty::parse($component['qty'] ?? null);
                if ($qty === null || $qty <= 0) {
                    $errors['racikan'][] = 'Qty komponen ' . $nameOf($component['medicine_id']) . ' pada racikan harus berupa angka lebih dari 0.';
                    continue;
                }
                $dose = Qty::parse($component['dose'] ?? null, 4);
                $components[] = [
                    'medicine_id' => (int) $component['medicine_id'],
                    'dose' => $dose,
                    'dose_unit' => trim((string) ($component['dose_unit'] ?? '')),
                    'qty' => $qty,
                    'unit' => trim((string) ($component['unit'] ?? '')),
                ];
            }
            if (! $components) {
                continue;
            }
            $count = Qty::parse($racikan['qty'] ?? null);
            $lines[] = [
                'type' => 'racikan',
                'name' => trim((string) ($racikan['name'] ?? '')) ?: 'Racikan',
                'qty' => $count && $count > 0 ? $count : 1.0,
                'unit' => trim((string) ($racikan['unit'] ?? '')) ?: config('pharmacy.racikan_unit', 'Bungkus'),
                'dosage' => trim((string) ($racikan['dosage'] ?? '')),
                'notes' => trim((string) ($racikan['notes'] ?? '')),
                // The fee in force when prescribed is kept on the line; later tariff changes do not touch it
                'fee' => isset($racikan['fee']) && $racikan['fee'] !== '' ? round((float) $racikan['fee'], 2) : $defaultFee,
                'components' => $components,
            ];
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return [$lines, MedicalRecord::medicineTotals($lines)];
    }

    /**
     * Move stock by the difference between old and new quantities per medicine.
     * Added quantities must be prescribable (not archived, active, not expired, in stock);
     * reduced quantities go back to stock as "return".
     */
    public function applyStockChanges(array $oldQty, array $newQty, Model $reference, string $note, string $outType = 'out'): void
    {
        $ids = array_unique(array_merge(array_keys($oldQty), array_keys($newQty)));
        if (! $ids) {
            return;
        }

        $medicines = Medicine::withTrashed()->whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
        $deltas = [];
        foreach ($ids as $medicineId) {
            $deltas[$medicineId] = round(($newQty[$medicineId] ?? 0) - ($oldQty[$medicineId] ?? 0), 2);
        }

        foreach ($deltas as $medicineId => $delta) {
            $medicine = $medicines[$medicineId] ?? null;
            if ($delta <= 0 || ! $medicine) {
                continue;
            }
            self::assertSellable($medicine, $delta, 'prescriptions');
        }

        foreach ($deltas as $medicineId => $delta) {
            if ($delta > 0) {
                Medicine::moveStock($medicineId, -$delta, $outType, $reference, $note);
            } elseif ($delta < 0) {
                Medicine::moveStock($medicineId, -$delta, 'return', $reference, $note);
            }
        }
    }

    /** Medicine may leave stock: active, not archived, not expired and enough stock */
    public static function assertSellable(Medicine $medicine, float $qty, string $errorKey): void
    {
        if ($medicine->trashed() || $medicine->status !== 'active') {
            throw ValidationException::withMessages([$errorKey => "Obat {$medicine->name} tidak aktif."]);
        }
        if ($medicine->expired_date && $medicine->expired_date->lt(today())) {
            throw ValidationException::withMessages([$errorKey => "Obat {$medicine->name} sudah kedaluwarsa."]);
        }
        if ((float) $medicine->stock + 0.001 < $qty) {
            throw ValidationException::withMessages([
                $errorKey => "Stok {$medicine->name} tidak cukup (tersedia " . Qty::format($medicine->stock) . " {$medicine->unit}, dibutuhkan " . Qty::format($qty) . ').',
            ]);
        }
    }

    /** Medicines that can be prescribed now, plus those already on $lines so they still show when editing */
    public static function prescribableMedicines(array $lines = [])
    {
        $usedIds = array_keys(MedicalRecord::medicineTotals($lines));

        return Medicine::withTrashed()
            ->where(function ($q) use ($usedIds) {
                $q->where(function ($q) {
                    $q->whereNull('deleted_at')
                        ->where('status', 'active')
                        ->where('stock', '>', 0)
                        ->where(function ($q) {
                            $q->whereNull('expired_date')->orWhereDate('expired_date', '>=', today());
                        });
                })->orWhereIn('id', $usedIds);
            })
            ->orderBy('name')
            ->get();
    }

    /** One readable line per prescription line, for change history and letters */
    public static function describe(array $lines): array
    {
        $ids = array_keys(MedicalRecord::medicineTotals($lines));
        $medicines = Medicine::withTrashed()->whereIn('id', $ids)->get()->keyBy('id');
        $name = fn ($id) => $medicines->get($id)?->name ?? 'Obat #' . $id;
        $unit = fn ($u, $id) => $u ?: ($medicines->get($id)?->unit ?? '');

        $out = [];
        foreach ($lines as $line) {
            if (($line['type'] ?? null) === 'racikan') {
                $parts = collect($line['components'] ?? [])->map(function ($c) use ($name, $unit) {
                    $dose = isset($c['dose']) && $c['dose'] !== null && $c['dose'] !== '' ? ' (' . Qty::format($c['dose'], 4) . ' ' . ($c['dose_unit'] ?? '') . ')' : '';
                    return trim($name($c['medicine_id']) . $dose . ' ' . Qty::format($c['qty'] ?? 0) . ' ' . $unit($c['unit'] ?? '', $c['medicine_id']));
                })->implode(', ');
                $out[] = trim('Racikan ' . ($line['name'] ?? '') . ' ' . Qty::format($line['qty'] ?? 1) . ' ' . ($line['unit'] ?? ''))
                    . (! empty($line['dosage']) ? ' - ' . $line['dosage'] : '') . ': ' . $parts;
            } else {
                $out[] = trim($name($line['medicine_id'] ?? 0) . ' ' . Qty::format($line['qty'] ?? 0) . ' ' . $unit($line['unit'] ?? '', $line['medicine_id'] ?? 0))
                    . (! empty($line['dosage']) ? ' - ' . $line['dosage'] : '');
            }
        }

        return $out;
    }
}
