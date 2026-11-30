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
    define('_PS_VERSION_', '9.1.3');
}

use Invertus\dpdBaltics\Provider\ReceiverPhoneProvider;
use Invertus\dpdBaltics\Repository\OrderRepository;
use Invertus\dpdBaltics\Repository\PhonePrefixRepository;

class ReceiverPhoneProviderTest extends PHPUnit_Framework_TestCase
{
    const ORDER_DATE = '2026-11-30 10:55:47';

    private $checkoutPhone = ['phone' => '61111111', 'phone_area' => '+370'];

    public function testKeepsCheckoutPhoneWhenAddressWasNotChangedAfterOrder()
    {
        $address = $this->address('+37069999999', '2026-11-30 10:55:47');

        $this->assertSame($this->checkoutPhone, $this->resolve($this->checkoutPhone, $address));
    }

    public function testUsesNewAddressPhoneWhenAddressWasChangedAfterOrder()
    {
        $address = $this->address('+37062222222', '2026-11-30 11:20:00');

        $this->assertSame(
            ['phone' => '62222222', 'phone_area' => '+370'],
            $this->resolve($this->checkoutPhone, $address)
        );
    }

    public function testNormalizesFormattedAndLocalAddressPhones()
    {
        $this->assertSame(
            ['phone' => '62222222', 'phone_area' => '+370'],
            $this->resolve($this->checkoutPhone, $this->address('+370 622 22 222', '2026-12-01 09:00:00'))
        );
        $this->assertSame(
            ['phone' => '62222222', 'phone_area' => '+370'],
            $this->resolve($this->checkoutPhone, $this->address('00370-62222222', '2026-12-01 09:00:00'))
        );
        $this->assertSame(
            ['phone' => '62222222', 'phone_area' => '+370'],
            $this->resolve($this->checkoutPhone, $this->address('862222222', '2026-12-01 09:00:00'))
        );
    }

    public function testUsesMobilePhoneWhenAddressHasNoPhone()
    {
        $address = $this->address('', '2026-12-01 09:00:00', '+37063333333');

        $this->assertSame(
            ['phone' => '63333333', 'phone_area' => '+370'],
            $this->resolve($this->checkoutPhone, $address)
        );
    }

    public function testKeepsCheckoutPhoneWhenChangedAddressHasNoPhone()
    {
        $address = $this->address('', '2026-12-01 09:00:00');

        $this->assertSame($this->checkoutPhone, $this->resolve($this->checkoutPhone, $address));
    }

    public function testKeepsCheckoutPhoneWhenAddressWasDeletedAfterOrder()
    {
        $address = $this->address('+37069999999', '2026-12-01 09:00:00');
        $address['deleted'] = 1;

        $this->assertSame($this->checkoutPhone, $this->resolve($this->checkoutPhone, $address));
    }

    public function testKeepsCheckoutPhoneWhenItMatchesChangedAddressPhone()
    {
        $checkoutPhone = ['phone' => '22222222', 'phone_area' => '+371'];
        $address = $this->address('+37122222222', '2026-12-01 09:00:00');

        $this->assertSame($checkoutPhone, $this->resolve($checkoutPhone, $address));
    }

    public function testSplitsForeignNumberByKnownPrefix()
    {
        $address = $this->address('+4420 7946 0000', '2026-12-01 09:00:00');

        $this->assertSame(
            ['phone' => '2079460000', 'phone_area' => '+44'],
            $this->resolve($this->checkoutPhone, $address)
        );
    }

    public function testUsesAddressPhoneWhenOrderHasNoCheckoutPhone()
    {
        $address = $this->address('+37062222222', '2026-12-01 09:00:00');

        $this->assertSame(
            ['phone' => '62222222', 'phone_area' => '+370'],
            $this->resolve(false, $address)
        );
    }

    public function testKeepsMissingCheckoutPhoneWhenAddressWasNotChanged()
    {
        $this->assertSame([], $this->resolve([], $this->address('+37062222222', self::ORDER_DATE)));
    }

    public function testSplitsInternationalNumberFromAnotherCountryByKnownPrefix()
    {
        $address = $this->address('+37062222222', '2026-12-01 09:00:00');

        $this->assertSame(
            ['phone' => '62222222', 'phone_area' => '+370'],
            $this->resolve($this->checkoutPhone, $address, '371')
        );
    }

    public function testSplitsLocalNumberWithAddressCountryPrefix()
    {
        $address = $this->address('22222222', '2026-12-01 09:00:00');

        $this->assertSame(
            ['phone' => '22222222', 'phone_area' => '+371'],
            $this->resolve($this->checkoutPhone, $address, '371')
        );
    }

    public function testFallsBackToCheckoutAreaWhenAddressCountryHasNoCallPrefix()
    {
        $address = $this->address('62222222', '2026-12-01 09:00:00');

        $this->assertSame(
            ['phone' => '62222222', 'phone_area' => '+370'],
            $this->resolve($this->checkoutPhone, $address, '0')
        );
    }

    public function testKeepsCheckoutPhoneWhenAddressWasSavedInTheSameSecondAsOrder()
    {
        $address = $this->address('+37062222222', self::ORDER_DATE);

        $this->assertSame($this->checkoutPhone, $this->resolve($this->checkoutPhone, $address));
    }

    public function testKeepsMissingCheckoutRowWhenAddressWasNotChanged()
    {
        $this->assertFalse($this->resolve(false, $this->address('+37062222222', '2026-11-29 08:00:00')));
    }

    public function testStripsNationalTrunkPrefixFromLocalNumbers()
    {
        $this->assertSame(
            ['phone' => '52123456', 'phone_area' => '+370'],
            $this->resolve($this->checkoutPhone, $this->address('852123456', '2026-12-01 09:00:00'))
        );
        $this->assertSame(
            ['phone' => '2079460000', 'phone_area' => '+44'],
            $this->resolve($this->checkoutPhone, $this->address('020 7946 0000', '2026-12-01 09:00:00'), '44')
        );
    }

    public function testKeepsCheckoutPhoneWhenAddressPhoneIsNotAValidNumber()
    {
        $this->assertSame(
            $this->checkoutPhone,
            $this->resolve($this->checkoutPhone, $this->address('+37062222222 / 852000000', '2026-12-01 09:00:00'))
        );
        $this->assertSame(
            $this->checkoutPhone,
            $this->resolve($this->checkoutPhone, $this->address('+', '2026-12-01 09:00:00'))
        );
    }

    private function resolve($checkoutPhone, array $address, $callPrefix = '370')
    {
        $provider = new ReceiverPhoneProvider(
            $this->getMockBuilder(OrderRepository::class)->disableOriginalConstructor()->getMock(),
            $this->getMockBuilder(PhonePrefixRepository::class)->disableOriginalConstructor()->getMock()
        );

        return $provider->resolve($checkoutPhone, $address, self::ORDER_DATE, $callPrefix, ['+1', '+370', '+371', '+372', '+44', '+48']);
    }

    private function address($phone, $dateUpd, $phoneMobile = '')
    {
        return [
            'phone' => $phone,
            'phone_mobile' => $phoneMobile,
            'deleted' => 0,
            'date_upd' => $dateUpd,
        ];
    }
}
