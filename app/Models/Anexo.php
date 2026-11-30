<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Anexo extends Model
{
    use HasFactory;

    protected $table = 'anexos';

    protected $fillable = [
        'arquivo', 'nome_original', 'mime_type', 'tamanho',
        'sha256_original', 'sha256_armazenado', 'status_inspecao', 'sanitizado',
    ];

    protected $casts = [
        'tamanho' => 'integer',
        'sanitizado' => 'boolean',
    ];

    public function vinculos(): HasMany
    {
        return $this->hasMany(AnexoVinculo::class);
    }
}
