<?php

namespace App\Models\Traits;

use Illuminate\Support\Str;

/**
 * Trait HasUUID
 *
 * Fournit à un modèle Eloquent la génération automatique d'un UUID comme clé primaire.
 * Il configure également le type de clé primaire en `string` et désactive l'auto-incrément.
 *
 * Usage :
 * ```
 * use HasUUID;
 * class User extends Model {
 *     use HasUUID;
 * }
 * ```
 */
trait HasUUID
{
    /**
     * Boot le trait HasUUID.
     *
     * Lors de la création d'un modèle, un UUID est automatiquement attribué
     * si aucune valeur n'est définie pour la clé primaire.
     *
     * @return void
     */
    protected static function bootHasUUID(): void
    {
        static::creating(function ($model) {
            /** @var \Illuminate\Database\Eloquent\Model $model */
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });

        // Configure les propriétés après le boot du modèle
        static::booted(function ($model) {
            /** @var \Illuminate\Database\Eloquent\Model $model */
            $model->setKeyType('string');
            $model->setIncrementing(false);
        });
    }

    /**
     * Initialise le trait.
     * Cette méthode est appelée lorsque le trait est utilisé.
     */
    public function initializeHasUUID(): void
    {
        $this->setKeyType('string');
        $this->setIncrementing(false);
    }

    /**
     * Retourne le type de clé primaire.
     *
     * @return string
     */
    public function getKeyType(): string
    {
        return 'string';
    }

    /**
     * Indique si la clé primaire est auto-incrémentée.
     *
     * @return bool
     */
    public function getIncrementing(): bool
    {
        return false;
    }
}