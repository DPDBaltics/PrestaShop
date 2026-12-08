<?php
/**
 * Copyright since 2007 PrestaShop SA and Contributors
 * PrestaShop is an International Registered Trademark & Property of PrestaShop SA
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.md.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * @author    PrestaShop SA and Contributors <contact@prestashop.com>
 * @copyright Since 2007 PrestaShop SA and Contributors
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

if (!defined('_PS_VERSION_')) {
    define('_PS_VERSION_', '1.7.8.9');
}

use Invertus\dpdBaltics\Config\Config;
use Invertus\dpdBaltics\Repository\ProductRepository;

class ProductRepositoryTest extends PHPUnit_Framework_TestCase
{
    /**
     * @dataProvider sameDayDeliveryProvider
     */
    public function testIsSameDayDeliveryProduct($product, $expected)
    {
        $repository = $this->getMockBuilder(ProductRepository::class)
            ->disableOriginalConstructor()
            ->setMethods(['findProductByCarrierReference'])
            ->getMock();
        $repository->method('findProductByCarrierReference')->willReturn($product);

        $this->assertSame($expected, $repository->isSameDayDeliveryProduct(2));
    }

    public function sameDayDeliveryProvider()
    {
        return [
            'carrier is not a DPD product' => [false, false],
            'empty product lookup' => [null, false],
            'DPD pickup product' => [['product_reference' => Config::PRODUCT_TYPE_PUDO], false],
            'DPD same day delivery product' => [['product_reference' => Config::PRODUCT_TYPE_SAME_DAY_DELIVERY], true],
        ];
    }
}
