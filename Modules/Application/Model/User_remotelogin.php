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

namespace D3\Remotelogin\Modules\Application\Model;

use Assert\Assert;
use Assert\InvalidArgumentException;
use D3\Remotelogin\Application\Model\LoginToken;
use D3\ModCfg\Application\Model\Configuration\d3_cfg_mod;
use D3\ModCfg\Application\Model\Exception\d3_cfg_mod_exception;
use D3\ModCfg\Application\Model\Exception\d3ShopCompatibilityAdapterException;
use Doctrine\DBAL\Driver\Exception as DBALDriverException;
use Doctrine\DBAL\Exception as DBALException;
use Doctrine\DBAL\Query\QueryBuilder;
use OxidEsales\Eshop\Application\Model\Groups;
use OxidEsales\Eshop\Application\Model\Shop;
use OxidEsales\Eshop\Application\Model\User;
use OxidEsales\Eshop\Core\Exception\CookieException;
use OxidEsales\Eshop\Core\Exception\DatabaseConnectionException;
use OxidEsales\Eshop\Core\Exception\DatabaseErrorException;
use OxidEsales\Eshop\Core\Exception\StandardException;
use OxidEsales\Eshop\Core\Exception\UserException;
use OxidEsales\Eshop\Core\Model\ListModel;
use OxidEsales\Eshop\Core\Registry;
use OxidEsales\EshopCommunity\Internal\Container\ContainerFactory;
use OxidEsales\EshopCommunity\Internal\Domain\Authentication\Bridge\PasswordServiceBridgeInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use ReflectionClass;
use ReflectionException;

class User_remotelogin extends User_remotelogin_parent
{
    public const SESSIONVAR_LOGINUSER = 'd3remoteloginuser';

    protected string $_sD3ModId = 'd3_remote';

    /**
     * @throws ContainerExceptionInterface
     * @throws CookieException
     * @throws DBALException
     * @throws DatabaseConnectionException
     * @throws DatabaseErrorException
     * @throws NotFoundExceptionInterface
     * @throws ReflectionException
     * @throws StandardException
     * @throws UserException
     * @throws d3ShopCompatibilityAdapterException
     * @throws d3_cfg_mod_exception
     */
    public function d3extAdminLogin(
        string $sUser,
        string $sAdminUser,
        string $sAdminPassword,
        bool $blCookie = false,
        string $loginToken = ''
    ): ?bool
    {
        try {
            Assert::that(d3_cfg_mod::get($this->_sD3ModId)->isActive())->true();

            if ($this->isAdmin() && false === (bool) count(Registry::getUtilsServer()->getOxCookie())) {
                /** @var CookieException $e */
                $e = oxNew(CookieException::class, 'EXCEPTION_COOKIE_NOCOOKIE');
                throw $e;
            }

            Assert::that($sAdminPassword)->notBlank();

            $request = Registry::getRequest();
            $requestedShopId = $request->getRequestEscapedParameter('shp');
            $requestedShopId = $requestedShopId ?: (string) Registry::getConfig()->getShopId();
            if (false === ctype_digit((string) $requestedShopId) || (int) $requestedShopId < 1) {
                $this->d3RejectRemoteLogin();
            }
            $sShopID = (int) $requestedShopId;
            $blAdmin = true;

            /** New authentication mechanism */
            $passwordHashFromDatabase = $this->getPasswordHashFromDatabase($sAdminUser, $sShopID, $blAdmin);
            $passwordServiceBridge    = ContainerFactory::getInstance()->getContainer()->get(PasswordServiceBridgeInterface::class);
            $userIsAuthenticated      = $passwordServiceBridge->verifyPassword($sAdminPassword, $passwordHashFromDatabase);

            /** @var User $loginAdminUser */
            $loginAdminUser = oxNew(User::class);

            if ($userIsAuthenticated) {
                // use reflection, because getAuthenticatedUserId is a private method
                $class         = new ReflectionClass($loginAdminUser);
                $method        = $class->getMethod('loadAuthenticatedUser');
                $method->invokeArgs($loginAdminUser, [ $sAdminUser, $sShopID ]);
            }

            // Do not rely only on the admin-only password query: verify the
            // loaded principal explicitly before granting customer impersonation.
            if (
                false === $userIsAuthenticated
                || !$loginAdminUser->getId()
                || 'user' === $loginAdminUser->getFieldData('oxrights')
            ) {
                $this->d3RejectRemoteLogin();
            }

            /** @var Shop $shop */
            $shop = oxNew(Shop::class);
            if (false === $shop->load((string) $sShopID) || false === (bool) $shop->getFieldData('oxactive')) {
                $this->d3RejectRemoteLogin();
            }

            $adminRights = (string) $loginAdminUser->getFieldData('oxrights');
            $hasTenantRights = ctype_digit($adminRights) && (int) $adminRights === $sShopID;
            $hasAssignedShopAdmin = 'oxidadmin' === $adminRights
                && (string) $loginAdminUser->getFieldData('oxshopid') === (string) $sShopID;
            if (
                false === $loginAdminUser->isMallAdmin()
                && false === $hasTenantRights
                && false === $hasAssignedShopAdmin
            ) {
                $this->d3RejectRemoteLogin();
            }

            /** @var User $accountUser */
            $accountUser = oxNew(User::class);
            if (false === $accountUser->exists($sUser) || false === $accountUser->load($sUser)) {
                $this->d3RejectRemoteLogin();
            }

            if (
                false === (bool) Registry::getConfig()->getConfigParam('blMallUsers')
                && (string) $sShopID !== (string) $accountUser->getFieldData('oxshopid')
            ) {
                $this->d3RejectRemoteLogin();
            }

            $tokenClaims = oxNew(LoginToken::class)->consume($loginToken);
            if (null === $tokenClaims) {
                $this->d3RejectRemoteLogin();
            }
            if ($loginAdminUser->getId() !== $tokenClaims['adminId']) {
                $this->d3RejectRemoteLogin();
            }
            if ($accountUser->getId() !== $tokenClaims['customerId']) {
                $this->d3RejectRemoteLogin();
            }

            // Only log out the current frontend user after all login checks pass.
            $this->logout();

            return $this->_d3SetLogin($accountUser->getId(), $loginAdminUser, $blCookie);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /** Reject the login using the generic frontend error.
     *
     * @throws UserException
     */
    private function d3RejectRemoteLogin(): void
    {
        throw oxNew(UserException::class, 'EXCEPTION_USER_NOVALIDLOGIN');
    }

    /**
     * @throws UserException
     */
    protected function _d3SetLogin(string $accountUserId, User $loginUser, bool $blCookie): bool
    {
        //login successfull?
        if ($loginUser->getId()) {
            //reseting active user
            $this->setUser(null);

            if ($this->isAdmin()) {
                Registry::getSession()->setVariable('auth', $loginUser->getId());
            } else {
                Registry::getSession()->setVariable('usr', $accountUserId);
                // add information to the session to identify the session as a remote login session
                Registry::getSession()->setVariable('d3remotelogin', true);
                // add information to the session to identify the user remotely logged in
                Registry::getSession()->setVariable(self::SESSIONVAR_LOGINUSER, $loginUser->getId());
                // add analysis mode
                Registry::getSession()->setVariable(
                    'd3remoteloginanalysis',
                    (bool) Registry::getRequest()->getRequestEscapedParameter('d3analysismode')
                );
            }
            // cookie must be set?
            if ($blCookie) {
                Registry::getUtilsServer()->setUserCookie(
                    $loginUser->getFieldData('oxusername'),
                    $loginUser->getFieldData('oxpassword'),
                    Registry::getConfig()->getShopId()
                );
            }

            return true;
        } else {
            /** @var UserException $e */
            $e = oxNew(UserException::class, 'EXCEPTION_USER_NOVALIDLOGIN');
            throw $e;
        }
    }

    /**
     * Checks if the user was logged in by remote
     *
     * @return bool
     */
    public function isRemoteLogin(): bool
    {
        return (bool) Registry::getSession()->getVariable('d3remotelogin');
    }

    /**
     * Retuns the user object of the remotely logged-in user
     *
     * @return User
     */
    public function getRemotelyLoggedinUser(): User
    {
        $oUser = oxNew(User::class);

        if ($this->isRemoteLogin()) {
            $oUser->load(Registry::getSession()->getVariable(self::SESSIONVAR_LOGINUSER));
        }

        return $oUser;
    }

    /**
     * @return ListModel
     * @throws ContainerExceptionInterface
     * @throws DBALException
     * @throws DatabaseConnectionException
     * @throws DatabaseErrorException
     * @throws NotFoundExceptionInterface
     * @throws StandardException
     * @throws DBALDriverException
     * @throws d3ShopCompatibilityAdapterException
     * @throws d3_cfg_mod_exception
     */
    public function getUserGroups($sOXID = null)
    {
        $this->_oGroups = parent::getUserGroups($sOXID);

        if (false === d3_cfg_mod::get($this->_sD3ModId)->isActive()) {
            return $this->_oGroups;
        }

        if ($this->isRemoteLogin() && false === Registry::getSession()->getVariable('d3remoteloginanalysis')) {
            /** @var Groups $oGroup */
            $oGroup = oxNew(Groups::class);

            /** @var QueryBuilder $queryBuilder */
            $queryBuilder = ContainerFactory::getInstance()->getContainer()->get(QueryBuilderFactoryInterface::class)->create();
            $queryBuilder->select(['oxid'])->
                from($oGroup->getViewName())->
                where(
                    $queryBuilder->expr()->eq(
                        'D3LOGINASCUSTGROUP',
                        $queryBuilder->createNamedParameter(1)
                    )
                );
            $aRecords = $queryBuilder->execute()->fetchAllAssociative();

            if ($aRecords && count($aRecords)) {
                foreach ($aRecords as $aRecord) {
                    /** @var Groups $oAddGroup */
                    $oAddGroup = oxNew(Groups::class);
                    $aRecord = array_change_key_case($aRecord, CASE_UPPER);
                    $sID     = $aRecord['OXID'];

                    if (!$this->_oGroups->offsetExists($sID)) {
                        $oAddGroup->load($sID);
                        $this->_oGroups->offsetSet($sID, $oAddGroup);
                    }
                }
            }
        }

        return $this->_oGroups;
    }
}
