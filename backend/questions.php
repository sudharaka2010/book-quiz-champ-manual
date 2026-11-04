<?php

// Book Quiz Champ - IT questions
// The PHP backend keeps the correct answers private.

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

return [

    // EASY - Basic IT
    'easy' => [
        [
            'id' => 1,
            'question' => 'What does CPU stand for?',
            'options' => [
                'Computer Processing Unit',
                'Central Processing Unit',
                'Central Program Utility',
                'Computer Program Unit'
            ],
            'answer' => 1,
            'hint' => 'Think about the component that carries out program instructions.'
        ],
        [
            'id' => 2,
            'question' => 'Which language structures web pages?',
            'options' => [
                'CSS',
                'SQL',
                'HTML',
                'PHP'
            ],
            'answer' => 2,
            'hint' => 'Think about how headings, paragraphs and links are organised on a page.'
        ],
        [
            'id' => 3,
            'question' => 'Which device stores data permanently?',
            'options' => [
                'RAM',
                'CPU',
                'Cache',
                'SSD'
            ],
            'answer' => 3,
            'hint' => 'Consider whether the data survives when power is switched off.'
        ],
        [
            'id' => 4,
            'question' => 'What is the main purpose of CSS?',
            'options' => [
                'Style web pages',
                'Store user records',
                'Process SQL queries',
                'Manage server sessions'
            ],
            'answer' => 0,
            'hint' => 'Separate the appearance of a page from its content and server logic.'
        ]
    ],

    // MEDIUM - Programming and Databases
    'medium' => [
        [
            'id' => 5,
            'question' => 'Which SQL command retrieves records?',
            'options' => [
                'INSERT',
                'SELECT',
                'UPDATE',
                'DELETE'
            ],
            'answer' => 1,
            'hint' => 'Think about reading existing rows without changing them.'
        ],
        [
            'id' => 6,
            'question' => 'What does a JavaScript event listener do?',
            'options' => [
                'Creates database tables',
                'Encrypts stored passwords',
                'Responds to selected events',
                'Installs browser extensions'
            ],
            'answer' => 2,
            'hint' => 'Consider what happens when a user clicks or types.'
        ],
        [
            'id' => 7,
            'question' => 'Which HTTP method is normally used to create a resource?',
            'options' => [
                'GET',
                'HEAD',
                'OPTIONS',
                'POST'
            ],
            'answer' => 3,
            'hint' => 'Consider whether the request changes server state or only reads it.'
        ],
        [
            'id' => 8,
            'question' => 'What is the purpose of a database primary key?',
            'options' => [
                'Identify each record uniquely',
                'Encrypt every database column',
                'Automatically back up records',
                'Connect a database to the internet'
            ],
            'answer' => 0,
            'hint' => 'Think about how two otherwise similar rows can be distinguished.'
        ]
    ],

    // HARD - Software Engineering and Problem Solving
    'hard' => [
        [
            'id' => 9,
            'question' => 'Which technique helps prevent SQL injection?',
            'options' => [
                'Hiding the form',
                'Prepared statements',
                'Using more CSS',
                'Renaming database tables'
            ],
            'answer' => 1,
            'hint' => 'Think about separating query instructions from user-provided data.'
        ],
        [
            'id' => 10,
            'question' => 'Why should quiz answers be checked by the server?',
            'options' => [
                'To change browser colors',
                'To remove JavaScript events',
                'To prevent client-side score manipulation',
                'To increase the number of questions'
            ],
            'answer' => 2,
            'hint' => 'Consider whether a player can edit code running in their own browser.'
        ],
        [
            'id' => 11,
            'question' => 'Which Git operation combines changes from two branches?',
            'options' => [
                'git status',
                'git fetch',
                'git init',
                'git merge'
            ],
            'answer' => 3,
            'hint' => 'Think about bringing independent lines of development together.'
        ],
        [
            'id' => 12,
            'question' => 'Why regenerate a PHP session ID after login?',
            'options' => [
                'To reduce session fixation risk',
                'To create a new database',
                'To delete the user account',
                'To increase the login timeout'
            ],
            'answer' => 0,
            'hint' => 'Consider what happens if an attacker already knows an old session identifier.'
        ]
    ]

];
