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
    define('_PS_VERSION_', '8.2.3');
}

use Invertus\dpdBaltics\Config\Config;
use Invertus\dpdBaltics\DTO\ShipmentData;
use Invertus\dpdBaltics\Service\API\ShipmentApiService;
use PHPUnit\Framework\TestCase;

class ShipmentApiServiceEmailTest extends TestCase
{
    /**
     * @dataProvider courierEmailProvider
     */
    public function testCourierLabelEmailDropsPlusTag($email, $parcelType, $expected)
    {
        $this->assertSame($expected, $this->getRecipientEmail($email, $parcelType));
    }

    public function courierEmailProvider()
    {
        $cases = [
            'plus tag' => ['qa+test@example.com', 'qa@example.com'],
            'several plus signs' => ['qa+tag+x@example.com', 'qa@example.com'],
            'case kept' => ['QA+T@Example.COM', 'QA@Example.COM'],
            'no plus' => ['q.a_b-c@example.com', 'q.a_b-c@example.com'],
            'plus first is not a tag' => ['+qa@example.com', '+qa@example.com'],
            'plus in domain kept' => ['qa@ex+ample.com', 'qa@ex+ample.com'],
            'empty' => ['', ''],
            'null' => [null, null],
        ];
        $rows = [];
        foreach ([Config::PRODUCT_TYPE_B2B, Config::PRODUCT_TYPE_B2B_COD] as $parcelType) {
            foreach ($cases as $name => $case) {
                $rows[$parcelType . ' ' . $name] = [$case[0], $parcelType, $case[1]];
            }
        }

        return $rows;
    }

    /**
     * @dataProvider nonPredictParcelTypeProvider
     */
    public function testEmailIsSentUnchangedWithoutPredict($parcelType)
    {
        $this->assertSame('qa+test@example.com', $this->getRecipientEmail('qa+test@example.com', $parcelType));
    }

    public function nonPredictParcelTypeProvider()
    {
        return [
            'pickup' => [Config::PRODUCT_TYPE_PUDO],
            'pickup COD' => [Config::PRODUCT_TYPE_PUDO_COD],
            'saturday' => [Config::PRODUCT_TYPE_SATURDAY_DELIVERY],
            'same day' => [Config::PRODUCT_TYPE_SAME_DAY_DELIVERY],
            'return' => ['RET-RETURN'],
        ];
    }

    private function getRecipientEmail($email, $parcelType)
    {
        $shipmentData = new ShipmentData();
        $shipmentData->setEmail($email);

        $service = (new ReflectionClass(ShipmentApiService::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(ShipmentApiService::class, 'getRecipientEmail');
        $method->setAccessible(true);

        return $method->invoke($service, $shipmentData, $parcelType);
    }
}
