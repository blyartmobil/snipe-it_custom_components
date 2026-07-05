<?php

namespace App\Models;

use App\Helpers\Helper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class ComponentSerial extends SnipeModel
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'component_serials';

    protected $casts = [
        'purchase_date' => 'datetime',
        'purchase_cost' => 'decimal:4',
    ];

    protected $fillable = [
        'component_id',
        'serial',
        'purchase_date',
        'invoice_number',
        'purchase_cost',
        'notes',
    ];

    public $rules = [
        'component_id' => 'required|integer|exists:components,id',
        'serial' => 'required|string|max:255',
        'purchase_date' => 'nullable|date_format:Y-m-d',
        'invoice_number' => 'nullable|string|max:191',
        'purchase_cost' => 'nullable|numeric|gte:0|max:99999999999999999.99',
        'notes' => 'nullable|string',
    ];

    /**
     * Parse a newline-delimited textarea into unique, non-empty serial strings.
     *
     * @return array<int, string>
     */
    public static function parseFromText(?string $text): array
    {
        if ($text === null || trim($text) === '') {
            return [];
        }

        $serials = preg_split('/\R/', $text) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $serials))));
    }

    /**
     * Create serial records from textarea input, skipping duplicates for this component.
     */
    public static function addSerialsFromText(Component $component, ?string $text): int
    {
        $rows = array_map(fn (string $serial) => ['serial' => $serial], self::parseFromText($text));

        return self::syncForComponent($component, $rows);
    }

    /**
     * Create or update serial records from structured form input.
     *
     * @param  array<int, array<string, mixed>>|null  $rows
     */
    public static function syncForComponent(Component $component, ?array $rows): int
    {
        if (empty($rows)) {
            return 0;
        }

        $added = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $serial = trim((string) ($row['serial'] ?? ''));

            if ($serial === '') {
                continue;
            }

            $attributes = self::normalizeRowAttributes($row);

            if (! empty($row['id'])) {
                $existing = $component->serials()->find($row['id']);

                if ($existing) {
                    $existing->fill($attributes);
                    $existing->save();
                }

                continue;
            }

            if ($component->serials()->where('serial', $serial)->exists()) {
                continue;
            }

            $component->serials()->create($attributes);
            $added++;
        }

        if ($added > 0) {
            self::ensureQuantityCoversSerials($component);
        }

        return $added;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function normalizeRowAttributes(array $row): array
    {
        $invoiceNumber = trim((string) ($row['invoice_number'] ?? ''));

        return [
            'serial' => trim((string) ($row['serial'] ?? '')),
            'purchase_date' => ! empty($row['purchase_date']) ? $row['purchase_date'] : null,
            'invoice_number' => $invoiceNumber !== '' ? $invoiceNumber : null,
            'purchase_cost' => self::normalizePurchaseCost($row['purchase_cost'] ?? null),
        ];
    }

    public static function normalizePurchaseCost(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_float($value) || is_int($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        if (preg_match('/^[\d.,\$\s]+$/', (string) $value)) {
            return Helper::ParseCurrency($value);
        }

        return $value;
    }

    public static function ensureQuantityCoversSerials(Component $component): void
    {
        $serialCount = $component->serials()->count();

        if ($component->qty < $serialCount) {
            $component->qty = $serialCount;
            $component->save();
        }
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(Component::class)->withTrashed();
    }

    /**
     * The active checkout pivot row for this serial, if any.
     */
    public function checkoutAssignment(): HasOne
    {
        return $this->hasOne(ComponentAssignment::class, 'component_serial_id');
    }

    public function isCheckedOut(): bool
    {
        return DB::table('components_assets')
            ->where('component_serial_id', $this->id)
            ->exists();
    }

    /**
     * Asset this serial is checked out to, if any.
     */
    public function assignedAsset(): ?Asset
    {
        $assignment = DB::table('components_assets')
            ->where('component_serial_id', $this->id)
            ->first();

        if (! $assignment) {
            return null;
        }

        return Asset::find($assignment->asset_id);
    }
}

