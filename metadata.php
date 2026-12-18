<?php

/**
 * Copyright (c) D3 Data Development (Inh. Thomas Dartsch)
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 *
 * https://www.d3data.de
 *
 * @copyright (C) D3 Data Development (Inh. Thomas Dartsch)
 * @author    D3 Data Development - Daniel Seifert <info@shopmodule.com>
 * @link      https://www.oxidmodule.com
 */

use D3\Remotelogin\Modules\Application\Component\UserComponent_remotelogin;
use D3\Remotelogin\Modules\Application\Controller\Admin\UserMain_remotelogin;
use D3\Remotelogin\Modules\Application\Model\User_remotelogin;
use OxidEsales\Eshop\Application\Component\UserComponent;
use OxidEsales\Eshop\Application\Controller\Admin\UserMain;
use OxidEsales\Eshop\Application\Model\User;

$sMetadataVersion = '2.1';
$sLogo = '(D3) ';

$aModule = [
    'id'          => 'd3_remote',
    'title'       => $sLogo.'Login as Customer',
    'description' => [
        'de' => '&Uuml;ber den Admin kann man sich als Kunde im Shop-Frontend anmelden. '
               .'Hier hat man dann die M&ouml;glichkeit Bestellungen f&uuml;r den Kunden durchzuf&uuml;hren.',
        'en' => '',
    ],
    'thumbnail'   => 'picture.svg',
    'version'     => '5.1.0.0',
    'author'      => 'D&sup3; Data Development (Inh.: Thomas Dartsch)',
    'email'       => 'support@shopmodule.com',
    'url'         => 'https://www.oxidmodule.com/',
    'extend'      => [
        User::class          => User_remotelogin::class,
        UserComponent::class => UserComponent_remotelogin::class,
        UserMain::class      => UserMain_remotelogin::class,
    ],
    'events'      => [
        'onActivate' => '\D3\Remotelogin\Setup\Events::onActivate',
    ],
    'blocks'      => [
        [
            'template'  => 'user_main.tpl',
            'block'     => 'admin_user_main_assign_groups',
            'file'      => 'views/smarty/blocks/d3_remote_user_main.tpl',
            'position'  => 50,
        ],
        [
            'template'  => 'usergroup_main.tpl',
            'block'     => 'admin_usergroup_main_form',
            'file'      => 'views/smarty/blocks/d3_remote_usergroup_main.tpl',
            'position'  => 50,
        ],
    ],
];
