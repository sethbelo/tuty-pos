<?php

namespace App\Models\Concerns;

use App\Models\Establishment;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isole les données par établissement :
 * - portée globale filtrant sur l'établissement de l'utilisateur connecté ;
 * - remplissage automatique de establishment_id à la création.
 */
trait BelongsToEstablishment
{
    protected static function bootBelongsToEstablishment(): void
    {
        static::addGlobalScope('establishment', function (Builder $query) {
            if ($id = Tenant::id()) {
                $query->where($query->getModel()->qualifyColumn('establishment_id'), $id);
            }
        });

        static::creating(function ($model) {
            if (! $model->establishment_id && ($id = Tenant::id())) {
                $model->establishment_id = $id;
            }
        });
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }
}
