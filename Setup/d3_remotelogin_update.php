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

namespace D3\Remotelogin\Setup;

use D3\ModCfg\Application\Model\d3database;
use D3\ModCfg\Application\Model\Install\d3install_updatebase;

class d3_remotelogin_update extends d3install_updatebase
{
    /**
     * @var string
     */
    public $sModKey      = 'd3_remote';

    /**
     * @var string
     */
    public $sModName     = 'Login as Customer';

    /**
     * @var string
     */
    public $sModVersion  = '5.1.0.0';

    /**
     * @var string
     */
    public $sModRevision = '5100';

    /**
     * @var string
     */
    public $sBaseConf = <<<KEY
--------------------------------------------------------------------------------
iT3v2==VWc3bTd1MXVCL2hKclJ1aXdzRllFaWxOaTZiYjRqV3lEZEdRRWgvcVdNZ2NwUG93d0xzbjQyO
GxjUXY0T3VFNVV4Y0Z6Q1dMVTBFbXlTQ081cnhZb1hlWDBGSjdycSthakxRMnQxWE9NTWFHZm4reEp0N
0JiS1VobllpQndSbXpoR3RDWnFGOWczdVlYYzYzTWs3dWFuS0RLbXVxRDdTY0xxalhET2ZyNUVFWlple
mhGRVVGbDdQS3dEd2lSWGVlbGF1WUN4Ry9rem4yajVDdGx2bnRUZk10MnczOE43NFNIblFMUWg2V21GM
DNCdEttVWxBMU1IQ2grOUVxMUJKRFNDVDRqMnFhS21VLzNZWFA2bUxvTTRDaU1zSFo3RWxJZ1pjdWsrb
FZNdTRMaUY3RlE1dkIvUHdpTmNRNUs4QnZObFRxNFZ2M0E4STdCcXhhOEZWSU93PT0=
--------------------------------------------------------------------------------
KEY;

    /**
     * @var string
     */
    public $sBaseValue      = '';

    /**
     * @var array
     */
    protected $_aUpdateMethods = [
        [
            'check' => 'checkLoginTokenTableNotExist',
            'do'    => 'createLoginTokenTable',
        ],
        [
            'check' => 'checkModCfgItemExist',
            'do'    => 'updateModCfgItemExist',
        ],
        [
            'check' => 'checkFields',
            'do'    => 'fixFields',
        ],
        [
            'check' => 'checkModCfgSameRevision',
            'do'    => 'updateModCfgSameRevision',
        ],
    ];

    /**
     * @var array
     */
    public $aFields = [
        'D3LOGINASCUSTGROUP'      => [
            'sTableName'  => 'oxgroups',
            'sFieldName'  => 'D3LOGINASCUSTGROUP',
            'sType'       => 'TINYINT(1)',
            'blNull'      => false,
            'sDefault'    => '0',
            'sComment'    => 'via login_as_customer signed in users in this session assigned group',
            'sExtra'      => '',
            'blMultilang' => false, ], ];

    /** @var array */
    public $aTokenFields = [
        'TOKEN_HASH' => [
            'sTableName'  => 'd3_remotelogin_token',
            'sFieldName'  => 'token_hash',
            'sType'       => 'CHAR(64)',
            'blNull'      => false,
            'sDefault'    => '',
            'sComment'    => 'hashed one-time login token',
            'sExtra'      => '',
            'blMultilang' => false,
        ],
        'ADMIN_ID' => [
            'sTableName'  => 'd3_remotelogin_token',
            'sFieldName'  => 'admin_id',
            'sType'       => 'CHAR(32)',
            'blNull'      => false,
            'sDefault'    => '',
            'sComment'    => 'authenticated admin user id',
            'sExtra'      => '',
            'blMultilang' => false,
        ],
        'CUSTOMER_ID' => [
            'sTableName'  => 'd3_remotelogin_token',
            'sFieldName'  => 'customer_id',
            'sType'       => 'CHAR(32)',
            'blNull'      => false,
            'sDefault'    => '',
            'sComment'    => 'target customer id',
            'sExtra'      => '',
            'blMultilang' => false,
        ],
        'EXPIRES_AT' => [
            'sTableName'  => 'd3_remotelogin_token',
            'sFieldName'  => 'expires_at',
            'sType'       => 'INT(10) UNSIGNED',
            'blNull'      => false,
            'sDefault'    => '0',
            'sComment'    => 'token expiry timestamp',
            'sExtra'      => '',
            'blMultilang' => false,
        ],
        'CONSUMED' => [
            'sTableName'  => 'd3_remotelogin_token',
            'sFieldName'  => 'consumed',
            'sType'       => 'TINYINT(1)',
            'blNull'      => false,
            'sDefault'    => '0',
            'sComment'    => 'one-time token consumption flag',
            'sExtra'      => '',
            'blMultilang' => false,
        ],
    ];

    /** @var array */
    public $aTokenIndexes = [
        'PRIMARY' => [
            'sTableName' => 'd3_remotelogin_token',
            'sType'      => d3database::INDEX_TYPE_PRIMARY,
            'aFields'    => [
                'token_hash' => 'token_hash',
            ],
        ],
    ];

    public function checkLoginTokenTableNotExist(): bool
    {
        return $this->_checkTableNotExist('d3_remotelogin_token');
    }

    public function createLoginTokenTable(): bool
    {
        if (false === $this->checkLoginTokenTableNotExist()) {
            return true;
        }

        $this->setInitialExecMethod(__METHOD__);

        return $this->_addTable2(
            'd3_remotelogin_token',
            $this->aTokenFields,
            $this->aTokenIndexes,
            'one-time remote login tokens',
            'InnoDB'
        );
    }

    /**
     * @var array
     */
    protected $_aRefreshMetaModuleIds = [ 'd3_remote' ];
}
