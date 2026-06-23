<?php



return [

    'plugin' => [

        'name'        => 'Monitoring',

        'description' => 'Signale les erreurs Winter vers un webhook HTTP configurable.',

    ],

    'permissions' => [

        'access_settings' => 'Accéder aux réglages Monitoring',

    ],

    'settings' => [

        'label'          => 'Monitoring',

        'description'    => 'Webhook et paramètres de signalement d\'erreurs',

        'tab_general'    => 'Général',

        'tab_behavior'   => 'Comportement',

        'tab_development'=> 'Développement',

        'tab_documentation'=> 'Documentation',

        'documentation_missing' => 'Aucune documentation disponible.',

    ],

    'validation' => [

        'webhook_url' => 'L\'URL du webhook doit être une adresse HTTP ou HTTPS publique (réseaux locaux et privés interdits).',

        'log_file' => 'Le fichier de log doit se trouver dans storage/logs/.',

    ],

    'log' => [

        'webhook_exception' => 'Quendistudio.Monitoring : échec de l\'appel webhook avec exception : :message',

    ],

    'fields' => [

        'enabled' => [

            'label'   => 'Activer le signalement',

            'comment' => 'Envoie les exceptions vers le webhook configuré.',

        ],

        'site_id' => [

            'label'   => 'Identifiant du site',

            'comment' => 'Identifiant unique du site (utile en multi-sites), ex. mywebsite-www.',

        ],

        'site_url' => [

            'label'   => 'URL du site',

            'comment' => 'Laisser vide pour utiliser l\'URL de l\'application (APP_URL).',

        ],

        'webhook_url' => [

            'label'   => 'URL du webhook',

            'comment' => 'Endpoint HTTP qui recevra le payload JSON (POST).',

        ],

        'webhook_secret' => [

            'label'   => 'Secret webhook',

            'comment' => 'Clé d\'authentification envoyée en header Authorization: Bearer.',

        ],

        'dedupe_minutes' => [

            'label'   => 'Déduplication (minutes)',

            'comment' => 'Ne pas renvoyer la même erreur avant ce délai.',

        ],

        'http_timeout' => [

            'label'   => 'Timeout HTTP (secondes)',

            'comment' => 'Délai maximal pour l\'appel au webhook.',

        ],

        'logs_tail_lines' => [

            'label'   => 'Lignes de log à inclure',

            'comment' => 'Nombre de lignes lues à la fin du fichier de log système.',

        ],

        'max_trace_chars' => [

            'label'   => 'Taille max. stack trace',

            'comment' => 'Tronque la stack trace au-delà de ce nombre de caractères.',

        ],

        'max_logs_tail_chars' => [

            'label'   => 'Taille max. extrait logs',

            'comment' => 'Tronque l\'extrait de logs au-delà de ce nombre de caractères.',

        ],

        'log_file' => [

            'label'   => 'Fichier de log (optionnel)',

            'comment' => 'Chemin dans storage/logs/ uniquement. Vide = détection automatique (storage/logs/system*.log).',

        ],

        'report_console' => [

            'label'   => 'Signaler aussi les erreurs console',

            'comment' => 'Inclut les exceptions levées en CLI (artisan, tâches planifiées).',

        ],

        'verify_ssl' => [

            'label'   => 'Vérifier le certificat SSL',

            'comment' => 'Désactivé : ne pas vérifier le certificat (dev local, évite l\'erreur cURL 60 sous Windows). Activé : toujours vérifier — à activer en production sur les VPS.',

        ],

        'allow_test_route' => [

            'label'   => 'Autoriser la route de test',

            'comment' => 'GET /quendistudio/monitoring/test-exception (nécessite APP_DEBUG=true).',

        ],

    ],

];

