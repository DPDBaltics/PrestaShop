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

if (!class_exists('ObjectModel')) {
    class ObjectModel
    {
        const TYPE_INT = 1;
        const TYPE_STRING = 3;

        public static $saved = [];

        public static $saveResult = true;

        public $id;

        public function __construct($id = null)
        {
            $this->id = $id;
        }

        public function save()
        {
            self::$saved[] = $this;

            return self::$saveResult;
        }
    }
}

use Invertus\dpdBaltics\Repository\PhoneRepository;

class PhoneRepositoryTest extends PHPUnit_Framework_TestCase
{
    protected function setUp()
    {
        if (!property_exists('ObjectModel', 'saved')) {
            $this->markTestSkipped('Needs the ObjectModel stub, real PrestaShop is loaded');
        }
        ObjectModel::$saved = [];
        ObjectModel::$saveResult = true;
    }

    protected function tearDown()
    {
        if (property_exists('ObjectModel', 'saveResult')) {
            ObjectModel::$saveResult = true;
        }
    }

    public function testSaveCarrierPhoneReturnsFalseWhenSaveFails()
    {
        $repository = $this->getMockBuilder(PhoneRepository::class)
            ->disableOriginalConstructor()
            ->setMethods(['getOrderPhoneIdByCartId'])
            ->getMock();
        $repository->method('getOrderPhoneIdByCartId')->willReturn(false);
        ObjectModel::$saveResult = false;

        $this->assertFalse($repository->saveCarrierPhone(15, '61234567', '+370'));
    }

    /**
     * @dataProvider existingPhoneIdProvider
     */
    public function testSaveCarrierPhoneLooksUpCartPhoneOnItself($existingPhoneId)
    {
        $repository = $this->getMockBuilder(PhoneRepository::class)
            ->disableOriginalConstructor()
            ->setMethods(['getOrderPhoneIdByCartId'])
            ->getMock();
        $repository->expects($this->once())
            ->method('getOrderPhoneIdByCartId')
            ->with(15)
            ->willReturn($existingPhoneId);

        $this->assertTrue($repository->saveCarrierPhone(15, '61234567', '+370'));

        $this->assertCount(1, ObjectModel::$saved);
        $saved = ObjectModel::$saved[0];
        $this->assertInstanceOf(DPDOrderPhone::class, $saved);
        $this->assertSame($existingPhoneId ?: null, $saved->id);
        $this->assertSame(15, $saved->id_cart);
        $this->assertSame('61234567', $saved->phone);
        $this->assertSame('+370', $saved->phone_area);
    }

    public function existingPhoneIdProvider()
    {
        return [
            'new cart phone' => [false],
            'existing cart phone' => ['7'],
        ];
    }
}
