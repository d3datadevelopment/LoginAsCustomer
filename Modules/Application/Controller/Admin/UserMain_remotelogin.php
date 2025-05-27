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
