<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'basic',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'modules' => [
        'swagger' => [
            'class' => 'light\swagger\SwaggerModule',
            'scanDir' => [
                '@app/controllers/api',
            ],
        ],
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => 'bygiPtw9GXCXByMcBvgBVZfFRBOFbc-O',
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => 'app\models\User',
            'enableAutoLogin' => true,
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => [
            'class' => \yii\symfonymailer\Mailer::class,
            'viewPath' => '@app/mail',
            'useFileTransport' => true,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                'GET,HEAD api/sobreviventes' => 'api/sobrevivente/index',
                'POST api/sobreviventes' => 'api/sobrevivente/create',
                'GET api/sobreviventes/<id:\\d+>' => 'api/sobrevivente/view',
                'PUT api/sobreviventes/<id:\\d+>' => 'api/sobrevivente/update',
                'PATCH api/sobreviventes/<id:\\d+>' => 'api/sobrevivente/update',
                'DELETE api/sobreviventes/<id:\\d+>' => 'api/sobrevivente/delete',

                'POST api/informar-zumbificacao' => 'api/informar-zumbificacao/create',

                'GET api/inventario' => 'api/inventario/index',
                'GET api/inventario/<id:\\d+>' => 'api/inventario/view',
                'POST api/inventario/troca' => 'api/inventario/troca',

                'GET api/relatorio-geral' => 'api/relatorio-geral/index',

                'GET swagger' => 'swagger/default/index',
            ],
        ],
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => 'yii\debug\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;
