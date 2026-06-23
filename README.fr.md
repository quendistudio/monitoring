# Quendistudio.Monitoring

Plugin [Winter CMS](https://wintercms.com) — signale les exceptions applicatives vers un **endpoint webhook HTTP** configurable (POST JSON + Bearer token).

Léger, sans dépendance externe : idéal pour brancher un worker maison, n8n, Zapier, ou toute API qui accepte du JSON.

## Installation

### Composer (recommandé)

```bash
composer require quendistudio/monitoring
php artisan winter:up
```

### Manuel

Clonez dans `plugins/quendistudio/monitoring`, puis :

```bash
php artisan winter:up
```

Backend → **Réglages** → **Monitoring** (catégorie QuendiStudio Plugins). La documentation complète est aussi disponible dans l'onglet **Documentation** des réglages.

Accordez la permission `quendistudio.monitoring.access_settings` aux administrateurs concernés.

## Configuration

| Champ | Description |
|-------|-------------|
| Activer le signalement | Master switch |
| Identifiant du site | Slug unique (ex. `mywebsite-www`) — utile en multi-sites |
| URL du site | Vide = `APP_URL` |
| URL du webhook | Endpoint HTTP/HTTPS **public** uniquement (adresses locales/privées refusées) |
| Secret webhook | Clé envoyée en `Authorization: Bearer …` |
| Déduplication (minutes) | Ne pas renvoyer la même erreur avant ce délai |
| Timeout HTTP | Délai max de l'appel (secondes) |
| Lignes de log à inclure | Extrait de fin de `storage/logs/system*.log` |
| Fichier de log (optionnel) | Chemin personnalisé **dans `storage/logs/`** uniquement |
| Vérifier SSL | **Désactivé** = pas de vérification du certificat (dev local). **Activé** = toujours vérifier (production) |
| Signaler erreurs console | Inclut les exceptions CLI (artisan, cron) |
| Autoriser la route de test | Route debug (voir Tests) |

## Quelles exceptions sont signalées ?

La liste `$dontReport` de Winter (dans `Handler.php`) indique au cœur de **ne pas journaliser** certains types d’exceptions dans le log applicatif — cela ne signifie pas qu’elles sont sans importance. Ce plugin s’accroche à **`exception.beforeReport`**, qui s’exécute **avant** ce filtre. Sont donc incluses, lorsqu’elles atteignent le gestionnaire d’exceptions :

- `ApplicationException`, `ValidationException`, `AjaxException`
- Exceptions HTTP, authentification, modèle introuvable
- Tout autre `Throwable` passé à `Handler::report()`

**Non signalées :** exceptions interceptées avant l’appel à `report()` (flux métier normal, redirections après validation, etc.).

## Données sensibles dans les payloads

Le payload JSON est conçu pour une analyse automatisée. Il peut contenir :

- Messages d’exception et stack traces complets
- URL de requête incluant la **query string** (jetons, emails, etc.)
- Fin de `storage/logs/system*.log` (secrets éventuels dans le contexte de log)

Assurez-vous que le webhook et les services en aval (agent, envoi d’e-mail) sont de confiance et sécurisés. Limitez l’accès backend aux réglages Monitoring.

## Schéma JSON

Chaque exception déclenche un **POST** vers `webhook_url` avec les headers :

```
Content-Type: application/json
Authorization: Bearer {webhook_secret}
User-Agent: Quendistudio.Monitoring/1.0
```

### Champs racine

| Champ | Type | Description |
|-------|------|-------------|
| `event` | string | Toujours `winter.exception` |
| `source` | string | Toujours `quendistudio.monitoring` |
| `site_id` | string | Identifiant du site (settings ou hostname) |
| `site_url` | string | URL du site |
| `platform` | string | Toujours `wintercms` |
| `occurred_at` | string | Horodatage ISO 8601 |
| `exception` | object | Détails de l'exception (voir ci-dessous) |
| `request` | object | Contexte HTTP (vide en CLI) |
| `logs_tail` | string | Dernières lignes du fichier de log système |
| `test` | bool | Présent et `true` uniquement pour les payloads de test |

### Objet `exception`

| Champ | Type | Description |
|-------|------|-------------|
| `class` | string | FQCN de l'exception |
| `message` | string | Message d'erreur |
| `file` | string | Fichier source |
| `line` | int | Ligne source |
| `code` | int | Code d'erreur |
| `trace` | string | Stack trace (tronquée selon réglages) |

### Objet `request`

| Champ | Type | Description |
|-------|------|-------------|
| `url` | string | URL complète de la requête |
| `method` | string | Méthode HTTP |
| `ip` | string | Adresse IP du client |
| `user_agent` | string | User-Agent (max 500 caractères) |

### Exemple (exception réelle)

```json
{
  "event": "winter.exception",
  "source": "quendistudio.monitoring",
  "site_id": "mywebsite-www",
  "site_url": "https://www.example.com",
  "platform": "wintercms",
  "occurred_at": "2026-06-15T14:30:00+02:00",
  "exception": {
    "class": "Winter\\Storm\\Exception\\ApplicationException",
    "message": "Something went wrong",
    "file": "/var/www/plugins/vendor/plugin/SomeClass.php",
    "line": 42,
    "code": 0,
    "trace": "#0 /var/www/index.php(42): ..."
  },
  "request": {
    "url": "https://www.example.com/page",
    "method": "GET",
    "ip": "203.0.113.1",
    "user_agent": "Mozilla/5.0 ..."
  },
  "logs_tail": "[2026-06-15 14:29:58] production.ERROR: ..."
}
```

### Exemple (payload de test)

Identique à l'exemple ci-dessus, avec en plus `"test": true` et un message simulé.

## Adapter votre endpoint

Le plugin envoie un **format JSON générique**. Votre endpoint (ou un intermédiaire) est responsable de :

- valider le Bearer token ;
- parser les champs `exception`, `request`, `logs_tail` ;
- déclencher l'action souhaitée (email, ticket, log centralisé, etc.).

**Exemples d'intégration :**

- **Worker serverless** (Cloudflare Workers, AWS Lambda) : recevoir le POST, formater un email ou une alerte.
- **n8n / Zapier / Make** : webhook trigger → mapper les champs JSON vers Slack, email, base de données.
- **API interne** : stocker les erreurs dans votre propre système de monitoring.

Des plugins d'extension pour des formats natifs (Slack, Discord, Sentry, etc.) pourront être développés ultérieurement ; ce plugin reste volontairement focalisé sur le webhook générique.

## Tests

```bash
# Payload JSON de test (sans lever d'exception)
php artisan monitoring:testwebhook
```

Route d'exception volontaire (onglet Développement) :

1. Activer **Autoriser la route de test**
2. Vérifier `APP_DEBUG=true`
3. Ouvrir `/quendistudio/monitoring/test-exception`

Ne pas activer la route de test en production.

## Flux applicatif

```
Winter Handler::report()
  → exception.beforeReport (ce plugin)
  → ExceptionPayloadBuilder (JSON)
  → ErrorReporter (déduplication après POST réussi, asynchrone en fin de requête)
  → Votre webhook
```

## Annexe : intégration Cursor Automation

[Cursor Automations](https://cursor.com) peuvent servir de récepteur webhook avec un trigger **Webhook** :

1. Créer une automation avec trigger Webhook.
2. Copier l'URL et la clé d'authentification dans **URL du webhook** et **Secret webhook**.
3. Configurer le prompt de l'agent pour analyser le payload JSON (`exception`, `logs_tail`, `request`).
4. Optionnel : chaîner un second webhook (email, Resend, Slack, etc.) depuis l'automation.

Le schéma JSON documenté ci-dessus est directement exploitable par l'agent Cursor — aucune transformation côté plugin n'est nécessaire.

## Licence

MIT — voir [LICENCE.md](LICENCE.md).
