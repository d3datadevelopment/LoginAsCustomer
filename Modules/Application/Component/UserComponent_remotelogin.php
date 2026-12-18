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

namespace D3\Remotelogin\Modules\Application\Component;

use D3\ModCfg\Application\Model\Exception\d3_cfg_mod_exception;
use D3\ModCfg\Application\Model\Exception\d3ShopCompatibilityAdapterException;
use D3\Remotelogin\Modules\Application\Model\User_remotelogin;
use Doctrine\DBAL\Exception as DBALException;
use Exception;
use OxidEsales\Eshop\Application\Model\User;
use OxidEsales\Eshop\Core\Exception\CookieException;
use OxidEsales\Eshop\Core\Exception\DatabaseConnectionException;
use OxidEsales\Eshop\Core\Exception\DatabaseErrorException;
use OxidEsales\Eshop\Core\Exception\StandardException;
use OxidEsales\Eshop\Core\Exception\UserException;
use OxidEsales\Eshop\Core\Registry;
use OxidEsales\EshopCommunity\Application\Model\Basket;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use ReflectionException;

class UserComponent_remotelogin extends UserComponent_remotelogin_parent
{
    /**
     * @throws DatabaseConnectionException
     * @throws DatabaseErrorException
     * @throws ReflectionException
     * @throws StandardException
     * @throws DBALException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws d3ShopCompatibilityAdapterException
     * @throws d3_cfg_mod_exception
     */
    public function d3extAdminLogin(): string
    {
        $this->setLoginStatus(USER_LOGIN_FAIL);

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            Registry::getUtilsView()->addErrorToDisplay('ERROR_MESSAGE_NON_MATCHING_CSRF_TOKEN');

            return 'user';
        }

        $oRequest = Registry::getRequest();

        $sUser     = $oRequest->getRequestEscapedParameter('lgn_usr');
        $sAdmUser  = $oRequest->getRequestEscapedParameter('lgn_admusr');
        $sPassword = $oRequest->getRequestEscapedParameter('lgn_admpwd');
        $sCookie   = (bool) $oRequest->getRequestEscapedParameter('lgn_cook');
        $sToken    = (string) $oRequest->getRequestEscapedParameter('d3_remote_token');

        // trying to log in user
        try {
            /** @var User_remotelogin $oUser */
            $oUser = oxNew(User::class);
            if ($oUser->d3extAdminLogin($sUser, $sAdmUser, $sPassword, $sCookie, $sToken)) {
                $this->setLoginStatus(USER_LOGIN_SUCCESS);
            } else {
                $this->setLoginStatus(USER_LOGIN_FAIL);
            }
        } catch (UserException $oEx) {
            // for login component send excpetion text to a custom component (if defined)
            Registry::getUtilsView()->addErrorToDisplay($oEx, false, true, '', 'oxwservicemenu');

            return 'user';
        } catch (CookieException $oEx) {
            Registry::getUtilsView()->addErrorToDisplay($oEx);

            return 'user';
        }

        // finalizing ..
        $this->afterLogin($oUser);

        if (!$this->isAdmin() && false === Registry::getConfig()->getConfigParam('blPerfNoBasketSaving')) {
            try {
                if ($oBasket = Registry::getSession()->getBasket()) {
                    /** @var Basket $oBasket */
                    $oBasket->load();
                }
            } catch (Exception) {
            }
        }

        // we don't return "payment" -> we use "start"
        return 'start';
    }
}
