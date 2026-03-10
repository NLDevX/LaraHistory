<?php

namespace App\Models\Traits;

use App\Models\ModelHasHistory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

/**
 * Trait HasHistory
 *
 * Gère automatiquement l'historique des modèles Eloquent.
 * Chaque action (création, update, suppression, restore) est loggée
 * dans la table `model_has_histories` via une relation polymorphe.
 *
 * En parallèle, chaque action génère une ligne de log lisible dans le channel
 * défini dans la config, au format :
 * [19-02-2026 13:45:12][127.0.0.1] Modèle User modifié par NLDEV
 *
 * Usage basique :
 * ```php
 * class User extends Model {
 *     use HasHistory;
 * }
 * ```
 *
 * Pour activer le soft delete sur un modèle, il faut l'ajouter explicitement :
 * ```php
 * use SoftDeletes, HasHistory;
 * ```
 *
 * Pour exclure des champs de l'historique sur un modèle spécifique :
 * ```php
 * protected static array $excludeFromHistory = ['password', 'api_token'];
 * ```
 *
 * Pour utiliser un champ différent de la config pour le nom de l'auteur :
 * ```php
 * protected static string $historyUserNameField = 'username';
 * ```
 *
 * @package App\Models\Traits
 */
trait HasHistory
{
    /**
     * Champs supplémentaires à exclure de l'historique pour ce modèle.
     * Ils s'ajoutent à ceux déjà définis dans `config('model_history.excluded_fields')`.
     *
     * @var array<string>
     */
    protected static array $excludeFromHistory = [];

    /**
     * Surcharge locale du champ utilisé pour récupérer le nom de l'auteur.
     * Si vide, on se base sur `config('model_history.user_name_field')`.
     *
     * Exemple : 'username', 'email', 'name'
     *
     * @var string
     */
    protected static string $historyUserNameField = '';

    /**
     * Labels lisibles pour chaque event, utilisés dans les logs d'action.
     * On garde ça ici pour ne pas avoir à les hardcoder partout.
     *
     * @var array<string, string>
     */
    protected static array $eventLabels = [
        'created'       => 'créé',
        'updated'       => 'modifié',
        'deleted'       => 'supprimé',
        'restored'      => 'restauré',
        'force_deleted' => 'supprimé définitivement',
    ];

    /**
     * Boot du trait.
     *
     * Enregistre les listeners sur les events Eloquent pour créer
     * les entrées d'historique automatiquement.
     *
     * Note : le soft delete n'est pas géré ici. Si le modèle en a besoin,
     * il doit utiliser `use SoftDeletes` directement. HasHistory détecte
     * sa présence et enregistre les events restored/forceDeleted en conséquence.
     *
     * @return void
     */
    public static function bootHasHistory(): void
    {
        // Si l'historique est globalement désactivé, on ne fait rien
        if (!config('model_history.enabled', true)) {
            return;
        }

        // On merge les casts par défaut avant la création
        static::creating(function ($model) {
            $defaultCasts = [
                'old_values'   => 'array',
                'new_values'   => 'array',
                'created_at'   => 'datetime',
                'updated_at'   => 'datetime',
                'deleted_at'   => 'datetime',
                'restored_at'  => 'datetime',
                'activated_at' => 'datetime',
            ];
            $model->casts = array_merge($defaultCasts, $model->casts ?? []);
        });

        $events = config('model_history.events', []);

        if ($events['created'] ?? true) {
            static::created(fn($m) => static::recordHistory($m, 'created', null, $m->getAttributes()));
        }

        if ($events['updated'] ?? true) {
            static::updated(fn($m) => static::recordHistory(
                $m,
                'updated',
                array_intersect_key($m->getOriginal(), $m->getChanges()),
                $m->getChanges()
            ));
        }

        if ($events['deleted'] ?? true) {
            static::deleted(fn($m) => static::recordHistory($m, 'deleted', $m->getAttributes(), null));
        }

        // On enregistre restored et forceDeleted uniquement si le modèle
        // utilise vraiment SoftDeletes — sinon Eloquent lève une BadMethodCallException
        if (in_array(SoftDeletes::class, class_uses_recursive(static::class))) {
            if ($events['restored'] ?? true) {
                static::restored(fn($m) => static::recordHistory($m, 'restored', null, null));
            }

            if ($events['force_deleted'] ?? true) {
                static::forceDeleted(fn($m) => static::recordHistory($m, 'force_deleted', $m->getAttributes(), null));
            }
        }
    }

    /**
     * Résout le nom de l'auteur de l'action.
     *
     * Priorité :
     * 1. Le champ défini sur le modèle via `$historyUserNameField`
     * 2. Le champ défini dans `config('model_history.user_name_field')`
     * 3. Le champ `created_by_name` du modèle lui-même
     * 4. L'auteur par défaut défini dans la config (`system`)
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return string
     */
    protected static function resolveAuthorName($model): string
    {
        // Priorité à la surcharge locale du modèle, sinon on prend la config
        $field = static::$historyUserNameField ?: config('model_history.user_name_field', 'full_name');

        return Auth::user()?->{$field}
            ?? $model->{"created_by_name"}
            ?? config('model_history.default_author', 'system');
    }

    /**
     * Crée une entrée dans l'historique pour un event donné,
     * et écrit la ligne de log d'action correspondante.
     *
     * Centralisé ici pour éviter de dupliquer le try/catch dans chaque listener.
     * Les valeurs passées sont filtrées via `filterHistoryValues()` avant d'être sauvegardées.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model      Le modèle concerné
     * @param  string                               $event      Nom de l'event (created, updated, deleted...)
     * @param  array|null                           $oldValues  État avant la modification
     * @param  array|null                           $newValues  État après la modification
     * @return void
     */
    protected static function recordHistory($model, string $event, ?array $oldValues, ?array $newValues): void
    {
        if (!static::shouldLog($model)) {
            return;
        }

        try {
            $model->histories()->create([
                'event'           => $event,
                'model_type'      => get_class($model),
                'model_id'        => $model->id,
                // L'IP est récupérée depuis la requête courante, null si on est en CLI
                'ip_address'      => Request::ip(),
                'created_by_name' => static::resolveAuthorName($model),
                'created_by_id'   => Auth::id() ?? $model->{"created_by_id"} ?? null,
                'old_values'      => static::filterHistoryValues($oldValues),
                'new_values'      => static::filterHistoryValues($newValues),
            ]);

            // On écrit le log d'action après avoir sauvegardé en base
            static::writeActionLog($model, $event);
        } catch (\Exception $e) {
            Log::error("HasHistory [{$event}] sur " . get_class($model) . " : " . $e->getMessage());
        }
    }

    /**
     * Écrit une ligne de log lisible par un humain pour tracer l'action.
     *
     * Format : [127.0.0.1] Modèle User modifié par NLDEV
     *
     * Le channel de log est configurable via `config('model_history.logging.channel')`.
     * Si le logging est désactivé dans la config, on ne fait rien.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @param  string                               $event
     * @return void
     */
    protected static function writeActionLog($model, string $event): void
    {
        if (!config('model_history.logging.enabled', true)) {
            return;
        }

        $ip        = Request::ip() ?? 'N/A';
        $modelName = class_basename($model);
        $label     = static::$eventLabels[$event] ?? $event;

        // Le message est volontairement formaté pour être lisible à l'oeil nu dans le fichier de log
        $message = "[{$ip}] Modèle {$modelName} {$label} par " . static::resolveAuthorName($model);

        Log::channel(config('model_history.logging.channel', 'model_history'))
            ->info($message, [
                'model_id'  => $model->id,
                'event'     => $event,
                'author_id' => Auth::id(),
            ]);
    }

    /**
     * Détermine si on doit logger ou non en fonction du contexte et de la config.
     *
     * Vérifie dans l'ordre :
     * - si le modèle est dans la blacklist
     * - si on est en console (seeders, artisan...)
     * - si on est dans les tests unitaires
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return bool
     */
    protected static function shouldLog($model): bool
    {
        // Modèle explicitement exclu du tracking
        if (in_array(get_class($model), config('model_history.excluded_models', []))) {
            return false;
        }

        $inConsole = app()->runningInConsole();
        $inTests   = app()->runningUnitTests();

        // En console (seeders, commandes...) on suit la config `log_in_console`
        if ($inConsole && !$inTests) {
            return config('model_history.log_in_console', false);
        }

        // Dans les tests on suit la config `log_in_tests`
        if ($inTests) {
            return config('model_history.log_in_tests', true);
        }

        return true;
    }

    /**
     * Filtre les champs qu'on ne veut pas voir apparaître dans l'historique.
     *
     * Merge les champs exclus de la config globale avec ceux définis
     * directement sur le modèle via `$excludeFromHistory`.
     *
     * @param  array|null  $values
     * @return array|null
     */
    protected static function filterHistoryValues(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $toExclude = array_merge(
            config('model_history.excluded_fields', []),
            static::$excludeFromHistory
        );

        return array_diff_key($values, array_flip($toExclude));
    }

    /**
     * Relation polymorphe vers toutes les entrées d'historique de ce modèle.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphMany
     */
    public function histories()
    {
        return $this->morphMany(ModelHasHistory::class, 'model');
    }

    /**
     * Exécute un callback sans déclencher les events d'historique.
     *
     * Pratique pour des scripts de migration ou des corrections de données
     * qu'on ne veut pas voir apparaître dans l'historique.
     *
     * Exemple :
     * ```php
     * User::withoutHistory(fn() => $user->update(['email' => 'new@mail.com']));
     * ```
     *
     * @param  callable  $callback
     * @return mixed
     */
    public static function withoutHistory(callable $callback): mixed
    {
        return static::withoutEvents($callback);
    }

    /**
     * Crée un enregistrement sans historique.
     *
     * Surtout utile dans les seeders pour ne pas polluer la table
     * d'historique avec des données de test ou d'initialisation.
     *
     * @param  array  $attributes
     * @return static
     */
    public static function createWithoutHistory(array $attributes = []): static
    {
        return static::withoutHistory(fn() => static::create($attributes));
    }

    /**
     * Retourne les champs modifiés lors du dernier update enregistré.
     *
     * Utile pour afficher un diff rapide dans une interface d'admin,
     * sans avoir à reparcourir tout l'historique manuellement.
     *
     * @return array
     */
    public function getLastChanges(): array
    {
        $last = $this->histories()->where('event', 'updated')->latest()->first();
        return $last?->new_values ?? [];
    }
}