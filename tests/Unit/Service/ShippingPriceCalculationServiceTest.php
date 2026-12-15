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
    define('_PS_VERSION_', '1.7.8.0');
}

if (!class_exists('Cart', false)) {
    class Cart
    {
        public $id_shop;
        public $id_currency = 1;

        public function getProducts()
        {
            return [];
        }
    }
}

if (!class_exists('Address', false)) {
    class Address
    {
    }
}

if (!class_exists('Carrier', false)) {
    class Carrier
    {
        public $id_reference = 10;
    }
}

use Invertus\dpdBaltics\Repository\PriceRuleRepository;
use Invertus\dpdBaltics\Service\PriceRuleService;
use Invertus\dpdBaltics\Service\ShippingPriceCalculationService;

class ShippingPriceCalculationServiceTest extends PHPUnit_Framework_TestCase
{
    public function testUsesPriceRulesOfTheCartShop()
    {
        $cart = new Cart();
        $cart->id_shop = 2;

        $repository = $this->getMockBuilder(PriceRuleRepository::class)
            ->disableOriginalConstructor()
            ->setMethods(['getByCarrierReference'])
            ->getMock();
        $repository->expects($this->once())
            ->method('getByCarrierReference')
            ->with($this->anything(), 10, true, 2)
            ->willReturn([5]);

        $priceRuleService = $this->getMockBuilder(PriceRuleService::class)
            ->disableOriginalConstructor()
            ->setMethods(['applyPriceRuleForCarrier'])
            ->getMock();
        $priceRuleService->expects($this->once())
            ->method('applyPriceRuleForCarrier')
            ->with($cart, [5], 2)
            ->willReturn(7.0);

        $service = new ShippingPriceCalculationService($priceRuleService, $repository);

        $this->assertSame(7.0, $service->calculate($cart, new Carrier(), new Address()));
    }
}
