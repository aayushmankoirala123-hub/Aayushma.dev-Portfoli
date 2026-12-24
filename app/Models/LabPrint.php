<?php

namespace App\Models;

use Database\Factories\LabPrintFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'report', 'copies', 'code', 'request_key', 'discount_percent', 'expires_at'])]
class LabPrint extends Model
{
    /** @use HasFactory<LabPrintFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'ready_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'redeemed_at' => 'immutable_datetime',
            'price_rupees' => 'integer',
            'discount_percent' => 'integer',
        ];
    }

    public static function newCode(): string
    {
        return strtoupper(bin2hex(random_bytes(6)));
    }

    public function displayCode(): string
    {
        return implode('-', str_split($this->code, 4));
    }

    public function status(): string
    {
        if ($this->redeemed_at !== null) {
            return 'Redeemed';
        }

        return $this->expires_at->isFuture() ? 'Active' : 'Expired';
    }

    /**
     * The owner enters the total for all copies in whole rupees.
     * Calculate in paisa so the discount stays exact even on odd prices.
     *
     * @return array{original: string, savings: string, due: string}
     */
    public function totals(int $rupees): array
    {
        $original = $rupees * 100;
        $savings = $rupees * $this->discount_percent;

        return [
            'original' => number_format($original / 100, 2),
            'savings' => number_format($savings / 100, 2),
            'due' => number_format(($original - $savings) / 100, 2),
        ];
    }
}
