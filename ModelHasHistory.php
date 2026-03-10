<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Modèle représentant une entrée dans la table `model_has_histories`.
 *
 * Chaque ligne correspond à une action effectuée sur un modèle Eloquent
 * qui utilise le trait HasHistory (création, update, suppression...).
 *
 * @property string      $id               UUID généré automatiquement
 * @property string      $event            Type d'action : created, updated, deleted, restored, force_deleted
 * @property string      $model_type       Classe complète du modèle concerné (ex: App\Models\User)
 * @property string      $model_id         ID ou UUID du modèle concerné
 * @property array|null  $old_values       Valeurs avant modification
 * @property array|null  $new_values       Valeurs après modification
 * @property string|null $ip_address       IP de l'utilisateur au moment de l'action
 * @property string|null $created_by_name  Nom de l'auteur de l'action
 * @property int|null    $created_by_id    ID de l'auteur de l'action
 * @property \Carbon\Carbon $created_at    Date de l'action
 */
class ModelHasHistory extends Model
{
    use HasUuids;

    /**
     * Correspond à la table créée par la migration.
     *
     * @var string
     */
    protected $table = 'model_has_histories';

    /**
     * Pas d'updated_at sur cette table, les historiques sont immuables.
     * On ne modifie jamais une entrée d'historique, on en crée une nouvelle.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * On gère created_at manuellement via `useCurrent()` dans la migration.
     *
     * @var string
     */
    const CREATED_AT = 'created_at';

    protected $fillable = [
        'event',
        'model_type',
        'model_id',
        'old_values',
        'new_values',
        'ip_address',
        'created_by_name',
        'created_by_id',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Relation polymorphe inverse : retourne le modèle auquel appartient cet historique.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphTo
     */
    public function model()
    {
        return $this->morphTo();
    }

    /**
     * Scope pour filtrer par type d'event.
     *
     * Exemple : ModelHasHistory::ofEvent('updated')->get()
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string                                 $event
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfEvent($query, string $event)
    {
        return $query->where('event', $event);
    }

    /**
     * Scope pour filtrer par auteur.
     *
     * Exemple : ModelHasHistory::byUser(42)->get()
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  int                                    $userId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('created_by_id', $userId);
    }
}
