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

namespace D3\Remotelogin\Modules\Application\Controller\Admin;

use Assert\Assert;
use Assert\InvalidArgumentException;
use D3\Remotelogin\Application\Model\LoginToken;
use Doctrine\DBAL\Driver\Exception as DBALDriverException;
use Doctrine\DBAL\Exception as DBALException;
use Doctrine\DBAL\Query\QueryBuilder;
use Exception;
use OxidEsales\Eshop\Application\Model\ShopList;
use OxidEsales\Eshop\Core\Registry;
use OxidEsales\EshopCommunity\Internal\Container\ContainerFactory;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;
use OxidEsales\Facts\Facts;
use OxidEsales\Eshop\Application\Model\Shop as Shop;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class UserMain_remotelogin extends UserMain_remotelogin_parent
{
    /**
     * Issue a short-lived token bound to the current admin and selected customer.
     *
     * @throws \Doctrine\DBAL\Exception
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    protected function d3CreateRemoteLoginToken(string $customerId): string
    {
        $adminId = (string) Registry::getSession()->getVariable('auth');
        if ('' === $adminId) {
            return '';
        }

        return oxNew(LoginToken::class)->issue($adminId, $customerId);
    }

    /** Issue a fresh one-time token on demand, while this backend session is active. */
    public function d3RefreshRemoteLoginToken(): void
    {
        $request = Registry::getRequest();
        if (
            strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || false === Registry::getSession()->checkSessionChallenge()
        ) {
            $this->d3SendRemoteLoginTokenResponse([]);
        }

        $customerId = (string) $request->getRequestEscapedParameter('oxid');
        if ('' === $customerId) {
            $this->d3SendRemoteLoginTokenResponse([]);
        }

        $this->d3SendRemoteLoginTokenResponse([
            'token' => $this->d3CreateRemoteLoginToken($customerId),
        ]);
    }

    private function d3SendRemoteLoginTokenResponse(array $response): void
    {
        Registry::get(\OxidEsales\Eshop\Core\Header::class)->setHeader('Content-Type: application/json; charset=utf-8');
        Registry::getUtils()->showMessageAndExit((string) json_encode($response));
    }

    /**
     * @return bool
     * @throws Exception
     */
    public function d3CanDoShopSwitch(): bool
    {
        $edition =  oxNew(Facts::class)->getEdition();
        // mall setting in admin (Benutzer koennen sich in allen Shops anmelden)
        $mallUser = Registry::getConfig()->getConfigParam('blMallUsers');

        return in_array(strtoupper($edition), ['EE', 'B2B'], true) && $mallUser == true;
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws DBALDriverException
     * @throws DBALException
     * @throws NotFoundExceptionInterface
     */
    public function d3GetMallShopList(): array
    {
        /** @var ShopList $oShopList */
        $oShopList = oxNew(ShopList::class)->getList();
        $shopList = [];

        /** @var Shop $oShop */
        foreach ($oShopList->getArray() ?: [] as $oShop) {
            $shopList[] = [
                "oxid"   => $oShop->getFieldData('oxid'),
                "oxname" => $oShop->getFieldData('oxname'),
                "url"    => $this->d3getMallUrl($oShop),
            ];
        }

        return $shopList;
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws DBALDriverException
     * @throws DBALException
     * @throws Exception
     */
    protected function d3getMallUrl(Shop $oShop): string
    {
        $sUrl = '';

        try {
            Assert::that(oxNew(Facts::class)->getEdition())
                ->inArray(['EE', 'B2B']);

            /** @var QueryBuilder $queryBuilder */
            $queryBuilder = ContainerFactory::getInstance()->getContainer()->get(QueryBuilderFactoryInterface::class)->create();
            $queryBuilder->select('oxvarvalue')
                ->from('oxconfig')
                ->where(
                    $queryBuilder->expr()->and(
                        $queryBuilder->expr()->eq(
                            'oxshopid',
                            $queryBuilder->createNamedParameter($oShop->getId())
                        ),
                        $queryBuilder->expr()->eq(
                            'oxvarname',
                            $queryBuilder->createNamedParameter('sMallShopURL')
                        )
                    )
                );
            $sUrl = $queryBuilder->execute()->fetchOne();

            if (!$sUrl && method_exists($oShop, 'getUrls')) {
                // method exists in EE only
                $aUrls = $oShop->getUrls();
                $sUrl = $aUrls[0].'?shp='.$oShop->getId();
            }
        } catch (InvalidArgumentException) {
        }

        return $sUrl;
    }

    /**
     * @return array
     */
    public function d3GetShopLangList(): array
    {
        return Registry::getLang()->getLanguageArray();
    }

    /**
     * @return array
     */
    public function d3GetShopCurList(): array
    {
        return Registry::getConfig()->getCurrencyArray();
    }
}
