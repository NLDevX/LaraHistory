# HasHistory — Trait d'historisation automatique pour Laravel

Trait Eloquent qui enregistre automatiquement chaque action effectuée sur vos modèles (création, modification, suppression, restauration) dans une table dédiée, avec logs d'action en parallèle.

---

## Fonctionnalités

- Historisation automatique des events `created`, `updated`, `deleted`, `restored`, `force_deleted`
- Stockage des valeurs avant/après modification (diff uniquement sur les updates)
- Enregistrement de l'IP, de l'auteur et de la date à chaque action
- Logs d'action lisibles au format `[ip] Modèle X modifié par Y`
- Configuration globale via `config/history.php`
- Surcharges possibles modèle par modèle
- Compatible avec ou sans `SoftDeletes`

---

## Fichiers

| Fichier | Emplacement |
|---------|-------------|
| Trait | `app/Models/Traits/HasHistory.php` |
| Modèle | `app/Models/ModelHasHistory.php` |
| Config | `config/history.php` |
| Migration | `database/migrations/xxxx_create_model_has_histories_table.php` |

---

## Installation

**1. Copier les fichiers dans votre projet**

**2. Exécuter la migration :**

```bash
php artisan migrate
```

**3. Ajouter le channel de log dans `config/logging.php` :**

```php
'channels' => [
    'model_history' => [
        'driver'     => 'daily',
        'path'       => storage_path('logs/model_history.log'),
        'level'      => 'info',
        'days'       => 30,
        'permission' => 0664,
    ],
],
```

**4. Vider le cache de config :**

```bash
php artisan config:clear
```

---

## Utilisation

### Usage basique

```php
use App\Models\Traits\HasHistory;

class User extends Model
{
    use HasHistory;
}
```

### Avec soft delete

```php
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Traits\HasHistory;

class User extends Model
{
    use SoftDeletes, HasHistory;
}
```

> `HasHistory` détecte automatiquement la présence de `SoftDeletes` et enregistre les events `restored` et `force_deleted` en conséquence.

### Exclure des champs de l'historique

```php
class User extends Model
{
    use HasHistory;

    // S'ajoute aux champs exclus dans la config globale
    protected static array $excludeFromHistory = ['api_token', 'stripe_id'];
}
```

### Utiliser un champ différent pour le nom de l'auteur

```php
class User extends Model
{
    use HasHistory;

    // Surcharge le champ `user_name_field` défini dans la config
    protected static string $historyUserNameField = 'username';
}
```

---

## Méthodes disponibles

### `histories()`

Retourne toutes les entrées d'historique liées au modèle.

```php
$user->histories()->get();
$user->histories()->where('event', 'updated')->latest()->get();
```

### `withoutHistory(callable $callback)`

Exécute un callback sans déclencher l'historisation. Pratique pour des corrections de données.

```php
User::withoutHistory(fn() => $user->update(['email' => 'new@mail.com']));
```

### `createWithoutHistory(array $attributes)`

Crée un enregistrement sans historique. Utile dans les seeders.

```php
User::createWithoutHistory(['name' => 'Admin', 'email' => 'admin@app.com']);
```

### `getLastChanges()`

Retourne les champs modifiés lors du dernier update enregistré.

```php
$user->getLastChanges();
// ['email' => 'new@mail.com']
```

---

## Configuration

Toutes les options sont dans `config/history.php` et surchargeables via le fichier `.env`.

| Clé | Défaut | Description |
|-----|--------|-------------|
| `enabled` | `true` | Active/désactive l'historisation globalement |
| `events.created` | `true` | Enregistre les créations |
| `events.updated` | `true` | Enregistre les modifications |
| `events.deleted` | `true` | Enregistre les suppressions |
| `events.restored` | `true` | Enregistre les restaurations (SoftDeletes requis) |
| `events.force_deleted` | `true` | Enregistre les suppressions définitives (SoftDeletes requis) |
| `excluded_fields` | voir ci-dessous | Champs jamais enregistrés dans old/new values |
| `user_name_field` | `full_name` | Champ utilisé sur le modèle User pour le nom de l'auteur |
| `default_author` | `system` | Auteur par défaut si aucun utilisateur authentifié |
| `log_in_console` | `false` | Active l'historisation pendant les commandes Artisan |
| `log_in_tests` | `true` | Active l'historisation pendant les tests |
| `retention_days` | `null` | Durée de rétention en jours (`null` = jamais supprimé) |
| `excluded_models` | `[]` | Modèles jamais historisés |
| `logging.enabled` | `true` | Active les logs d'action dans le fichier de log |
| `logging.channel` | `model_history` | Channel Laravel utilisé pour les logs d'action |

### Champs exclus par défaut

Ces champs ne sont jamais enregistrés dans `old_values` / `new_values`, peu importe le modèle :

```php
'excluded_fields' => [
    'created_at',
    'updated_at',
    'deleted_at',
    'remember_token',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'password',
],
```

### Variables d'environnement disponibles

```dotenv
MODEL_HISTORY_ENABLED=true
MODEL_HISTORY_SOFT_DELETES=true
MODEL_HISTORY_DEFAULT_AUTHOR=system
MODEL_HISTORY_USER_NAME_FIELD=full_name
MODEL_HISTORY_LOG_IN_CONSOLE=false
MODEL_HISTORY_LOG_IN_TESTS=true
MODEL_HISTORY_RETENTION_DAYS=90
MODEL_HISTORY_LOGGING_ENABLED=true
MODEL_HISTORY_LOG_CHANNEL=model_history
MODEL_HISTORY_TABLE=model_has_histories
```

---

## Structure de la table `model_has_histories`

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | uuid | Identifiant unique |
| `event` | string | Type d'action : `created`, `updated`, `deleted`, `restored`, `force_deleted` |
| `model_type` | string | Classe complète du modèle (ex: `App\Models\User`) |
| `model_id` | string | ID ou UUID du modèle concerné |
| `old_values` | json | Valeurs avant modification (champs modifiés uniquement) |
| `new_values` | json | Valeurs après modification (champs modifiés uniquement) |
| `ip_address` | string | IP de l'utilisateur (`null` en CLI) |
| `created_by_name` | string | Nom de l'auteur de l'action |
| `created_by_id` | bigint | ID de l'auteur de l'action |
| `created_at` | timestamp | Date de l'action |

---

## Format des logs d'action

Les actions sont écrites dans `storage/logs/model_history.log` au format :

```
[2026-02-19 13:45:12] local.INFO: [127.0.0.1] Modèle User modifié par NLDEV {"model_id":"uuid","event":"updated","author_id":1}
```

---

## Scopes disponibles sur `ModelHasHistory`

```php
// Filtrer par type d'event
ModelHasHistory::ofEvent('updated')->get();

// Filtrer par auteur
ModelHasHistory::byUser(42)->get();

// Combiner
ModelHasHistory::ofEvent('deleted')->byUser(1)->latest()->get();
```

---

## Prérequis

- PHP 8.1+
- Laravel 10+
