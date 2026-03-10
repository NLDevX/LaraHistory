<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Activation globale de l'historique
    |--------------------------------------------------------------------------
    |
    | Si false, aucun historique n'est enregistré, peu importe les configs
    | des modèles. Pratique pour désactiver en masse sur un env donné.
    |
    */
    'enabled' => env('MODEL_HISTORY_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Soft Deletes
    |--------------------------------------------------------------------------
    |
    | Active ou désactive le soft delete par défaut sur tous les modèles
    | qui utilisent le trait. Peut être surchargé modèle par modèle via
    | la propriété `$useSoftDeletes` directement sur le modèle.
    |
    */
    'soft_deletes' => env('MODEL_HISTORY_SOFT_DELETES', true),

    /*
    |--------------------------------------------------------------------------
    | Events à enregistrer
    |--------------------------------------------------------------------------
    |
    | Liste des events Eloquent qui déclenchent une entrée dans l'historique.
    | Vous pouvez en retirer si vous ne voulez pas logger certaines actions.
    |
    | Events disponibles : created, updated, deleted, restored, force_deleted
    |
    */
    'events' => [
        'created'       => true,
        'updated'       => true,
        'deleted'       => true,
        'restored'      => true,  // Nécessite soft_deletes = true
        'force_deleted' => true,  // Nécessite soft_deletes = true
    ],

    /*
    |--------------------------------------------------------------------------
    | Table d'historique
    |--------------------------------------------------------------------------
    |
    | Nom de la table utilisée pour stocker les historiques.
    | Doit correspondre à la migration `model_has_histories`.
    |
    */
    'table' => env('MODEL_HISTORY_TABLE', 'model_has_histories'),

    /*
    |--------------------------------------------------------------------------
    | Champs exclus par défaut
    |--------------------------------------------------------------------------
    |
    | Ces champs ne seront jamais enregistrés dans old_values / new_values,
    | peu importe le modèle. Chaque modèle peut en rajouter via
    | la propriété `$excludeFromHistory`.
    |
    | Note : `ip_address` et `created_by_*` sont des colonnes dédiées dans
    | la table, donc pas besoin de les exclure ici.
    |
    */
    'excluded_fields' => [
        'created_at',
        'updated_at',
        'deleted_at',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'password',
    ],

    /*
    |--------------------------------------------------------------------------
    | Auteur par défaut
    |--------------------------------------------------------------------------
    |
    | Valeur utilisée dans `created_by_name` quand aucun utilisateur
    | n'est authentifié (jobs, seeders qui passent quand même, commandes...).
    |
    */
    'default_author' => env('MODEL_HISTORY_DEFAULT_AUTHOR', 'system'),

    /*
    |--------------------------------------------------------------------------
    | Comportement en console
    |--------------------------------------------------------------------------
    |
    | Par défaut, l'historique est désactivé pendant les commandes Artisan
    | (seeders, migrations...) pour éviter de polluer la table.
    | Mettez `true` si vous voulez quand même logger en console.
    |
    */
    'log_in_console' => env('MODEL_HISTORY_LOG_IN_CONSOLE', false),

    /*
    |--------------------------------------------------------------------------
    | Toujours logger pendant les tests
    |--------------------------------------------------------------------------
    |
    | Par défaut on log aussi pendant les tests unitaires même si
    | `log_in_console` est false, pour pouvoir tester le trait.
    | Passez à false si vous préférez les désactiver pendant les tests.
    |
    */
    'log_in_tests' => env('MODEL_HISTORY_LOG_IN_TESTS', true),

    /*
    |--------------------------------------------------------------------------
    | Rétention de l'historique
    |--------------------------------------------------------------------------
    |
    | Durée en jours avant qu'une entrée d'historique soit considérée
    | comme trop vieille. Utilisé par la commande de nettoyage :
    |
    |   php artisan history:clean
    |
    | Mettez null pour ne jamais supprimer automatiquement.
    |
    */
    'retention_days' => env('MODEL_HISTORY_RETENTION_DAYS', null),

    /*
    |--------------------------------------------------------------------------
    | Modèles exclus du tracking
    |--------------------------------------------------------------------------
    |
    | Ces modèles ne seront jamais historisés, même s'ils utilisent le trait.
    | Utile pour éviter la récursion si ModelHasHistory lui-même utilisait le trait.
    |
    */
    'excluded_models' => [
        // \App\Models\ModelHasHistory::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging des actions
    |--------------------------------------------------------------------------
    |
    | Active les logs d'action dans le format :
    | [19-02-2026 13:45:12][127.0.0.1] Modèle User modifié par NLDEV
    |
    | `channel` correspond à un channel défini dans config/logging.php.
    |
    | À ajouter dans config/logging.php :
    | 'model_history' => [
    |     'driver'     => 'daily',
    |     'path'       => storage_path('logs/model_history.log'),
    |     'level'      => 'info',
    |     'days'       => 30,
    |     'permission' => 0664,
    | ],
    |
    */
    'logging' => [
        'enabled' => env('MODEL_HISTORY_LOGGING_ENABLED', true),
        'channel' => env('MODEL_HISTORY_LOG_CHANNEL', 'model_history'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Champ utilisé pour le nom de l'auteur
    |--------------------------------------------------------------------------
    |
    | Champ récupéré sur l'utilisateur authentifié pour remplir `created_by_name`.
    | Change-le si ton modèle User utilise autre chose que `full_name`.
    |
    | Exemples : 'full_name', 'name', 'username', 'email'
    |
    */
    'user_name_field' => env('MODEL_HISTORY_USER_NAME_FIELD', 'full_name'),
];