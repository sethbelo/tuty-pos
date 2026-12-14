<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Establishment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'legal_name', 'address', 'city', 'phone', 'email', 'tax_id', 'registry_number',
        'currency', 'currency_decimals', 'tax_rate', 'logo_path', 'receipt_header', 'receipt_footer',
        'receipt_legal', 'receipt_format', 'receipt_show_logo',
    ];

    protected function casts(): array
    {
        return [
            'currency_decimals' => 'integer',
            'tax_rate' => 'decimal:2',
            'receipt_show_logo' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    /** Logo encodé en data URI (fiable à l'impression, quel que soit l'hôte). */
    public function logoDataUri(): ?string
    {
        if (! $this->logo_path || ! Storage::disk('public')->exists($this->logo_path)) {
            return null;
        }
        $mime = Storage::disk('public')->mimeType($this->logo_path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($this->logo_path));
    }
}
