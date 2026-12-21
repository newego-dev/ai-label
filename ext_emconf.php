<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'AI Label',
    'description' => 'AI Act transparency labelling. Editors mark images, videos, pages and records as AI generated or AI modified, the frontend renders the matching badge on every output of that content and an explanatory notice that describes what the badges mean. More information: https://www.newego.de/typo3-loesungen/typo3-entwicklung/typo3-extension-ai-act/',
    'category' => 'fe',
    'author' => 'NEW.EGO GmbH',
    'author_email' => 'anfrage@newego.de',
    'author_company' => 'NEW.EGO GmbH',
    'state' => 'stable',
    'version' => '1.0.2',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-13.4.99',
            'php' => '8.2.0-8.4.99',
        ],
        'conflicts' => [],
        'suggests' => [
            'news' => '',
        ],
    ],
    'autoload' => [
        'psr-4' => [
            'NEWEGO\\NeAiLabel\\' => 'Classes/',
        ],
    ],
];
