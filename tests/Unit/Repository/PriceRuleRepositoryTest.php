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

if (!class_exists('Address', false)) {
    class Address
    {
        public $id_country = 0;
        public $company = '';
    }
}

if (!class_exists('Validate', false)) {
    class Validate
    {
        public static function isLoadedObject($object)
        {
            return false;
        }
    }
}

if (!class_exists('DbQuery', false)) {
    class DbQuery
    {
        public $where = [];

        public function __call($name, $arguments)
        {
            if ('where' === $name) {
                $this->where[] = $arguments[0];
            }

            return $this;
        }
    }
}

if (!class_exists('Context', false)) {
    class Context
    {
        public $shop;

        public static function getContext()
        {
            static $context;
            if (!$context) {
                $context = new Context();
                $context->shop = new stdClass();
                $context->shop->id = 3;
            }

            return $context;
        }
    }
}

use Invertus\dpdBaltics\Repository\PriceRuleRepository;

class PriceRuleRepositoryTest extends PHPUnit_Framework_TestCase
{
    public function testGetByCarrierReferenceKeepsOnlyRulesOfGivenShopAndAllShops()
    {
        $query = $this->runGetByCarrierReference(2);

        $this->assertContains('(prs.`id_shop` = 2 OR prs.`all_shops` = 1)', $query->where);
    }

    public function testGetByCarrierReferenceDefaultsToCurrentShop()
    {
        $query = $this->runGetByCarrierReference(null);
        $currentShopId = (int) Context::getContext()->shop->id;

        $this->assertContains('(prs.`id_shop` = ' . $currentShopId . ' OR prs.`all_shops` = 1)', $query->where);
    }

    private function runGetByCarrierReference($idShop)
    {
        $capturedQuery = null;
        $db = $this->getMockBuilder('Db')
            ->allowMockingUnknownTypes()
            ->setMethods(['query', 'nextRow'])
            ->getMock();
        $db->method('query')->willReturnCallback(function ($query) use (&$capturedQuery) {
            $capturedQuery = $query;

            return true;
        });
        $db->method('nextRow')->willReturn(false);

        $repository = $this->createRepository($db);

        $repository->getByCarrierReference(new Address(), 10, false, $idShop);

        return $capturedQuery;
    }

    private function createRepository($db)
    {
        $reflection = new ReflectionClass(PriceRuleRepository::class);
        $repository = $reflection->newInstanceWithoutConstructor();
        $property = $reflection->getProperty('db');
        $property->setAccessible(true);
        $property->setValue($repository, $db);

        return $repository;
    }
}
