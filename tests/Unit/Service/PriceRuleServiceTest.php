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
        public $id_currency = 1;
    }
}

if (!class_exists('Tools', false)) {
    class Tools
    {
        public static function convertPrice($price, $currency = null)
        {
            return $price;
        }
    }
}

if (!class_exists('ObjectModel', false)) {
    class DPDPriceRule
    {
        public static $rules = [];

        public $id;
        public $price;
        private $applicable;

        public function __construct($id = null, $idLang = null, $idShop = null)
        {
            $this->id = $id;
            $this->price = self::$rules[$id]['price'];
            $this->applicable = self::$rules[$id]['applicable'];
        }

        public function isApplicableForCart(Cart $cart)
        {
            return $this->applicable;
        }
    }
}

use Invertus\dpdBaltics\Repository\PriceRuleRepository;
use Invertus\dpdBaltics\Service\PriceRuleService;

class PriceRuleServiceTest extends PHPUnit_Framework_TestCase
{
    const SHOP_1_RULE = 1;
    const SHOP_2_RULE = 2;
    const ALL_SHOPS_RULE = 3;

    protected function setUp()
    {
        DPDPriceRule::$rules = [
            self::SHOP_1_RULE => ['price' => 5.0, 'applicable' => true],
            self::SHOP_2_RULE => ['price' => 7.0, 'applicable' => true],
            self::ALL_SHOPS_RULE => ['price' => 9.0, 'applicable' => true],
        ];
    }

    public function testUsesCurrentShopRuleWhenAnotherShopRuleIsHigherInTheList()
    {
        $service = $this->createService([['id_dpd_price_rule' => self::SHOP_2_RULE]]);

        $price = $service->applyPriceRuleForCarrier(new Cart(), [self::SHOP_1_RULE, self::SHOP_2_RULE], 2);

        $this->assertSame(7.0, $price);
    }

    public function testUsesAllShopsRuleWhenAnotherShopRuleIsHigherInTheList()
    {
        $service = $this->createService([['id_dpd_price_rule' => self::ALL_SHOPS_RULE]]);

        $price = $service->applyPriceRuleForCarrier(new Cart(), [self::SHOP_1_RULE, self::ALL_SHOPS_RULE], 2);

        $this->assertSame(9.0, $price);
    }

    public function testUsesFirstApplicableRuleOfCurrentShop()
    {
        $service = $this->createService([
            ['id_dpd_price_rule' => self::SHOP_1_RULE],
            ['id_dpd_price_rule' => self::ALL_SHOPS_RULE],
        ]);

        $price = $service->applyPriceRuleForCarrier(new Cart(), [self::SHOP_1_RULE, self::ALL_SHOPS_RULE], 1);

        $this->assertSame(5.0, $price);
    }

    public function testReturnsFalseWhenNoRuleOfCurrentShopIsInTheList()
    {
        $service = $this->createService([['id_dpd_price_rule' => self::SHOP_2_RULE]]);

        $this->assertFalse($service->applyPriceRuleForCarrier(new Cart(), [self::SHOP_1_RULE], 2));
    }

    public function testSkipsRuleOfCurrentShopThatDoesNotFitTheCart()
    {
        DPDPriceRule::$rules[self::SHOP_2_RULE]['applicable'] = false;
        $service = $this->createService([
            ['id_dpd_price_rule' => self::SHOP_2_RULE],
            ['id_dpd_price_rule' => self::ALL_SHOPS_RULE],
        ]);

        $price = $service->applyPriceRuleForCarrier(
            new Cart(),
            [self::SHOP_1_RULE, self::SHOP_2_RULE, self::ALL_SHOPS_RULE],
            2
        );

        $this->assertSame(9.0, $price);
    }

    private function createService(array $rulesAvailableInShop)
    {
        $repository = $this->getMockBuilder(PriceRuleRepository::class)
            ->disableOriginalConstructor()
            ->setMethods(['findAllAvailableInShop'])
            ->getMock();
        $repository->method('findAllAvailableInShop')->willReturn($rulesAvailableInShop);

        $reflection = new ReflectionClass(PriceRuleService::class);
        $service = $reflection->newInstanceWithoutConstructor();
        $property = $reflection->getProperty('priceRuleRepository');
        $property->setAccessible(true);
        $property->setValue($service, $repository);

        return $service;
    }
}
