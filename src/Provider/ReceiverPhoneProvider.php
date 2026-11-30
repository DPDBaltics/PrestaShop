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

namespace Invertus\dpdBaltics\Provider;

use Address;
use Country;
use Invertus\dpdBaltics\Config\Config;
use Invertus\dpdBaltics\Repository\OrderRepository;
use Invertus\dpdBaltics\Repository\PhonePrefixRepository;
use Order;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The DPD phone is saved per cart at checkout. When the delivery address is replaced in the back office
 * after the order, that phone belongs to the previous receiver, so the current address phone is used instead.
 */
class ReceiverPhoneProvider
{
    const LITHUANIA_CALL_PREFIX = '370';
    const LITHUANIA_OLD_LOCAL_PREFIX = '86';
    const LITHUANIA_MOBILE_PREFIX = '6';
    const LITHUANIA_OLD_LOCAL_LENGTH = 9;

    /**
     * @var OrderRepository
     */
    private $orderRepository;

    /**
     * @var PhonePrefixRepository
     */
    private $phonePrefixRepository;

    public function __construct(OrderRepository $orderRepository, PhonePrefixRepository $phonePrefixRepository)
    {
        $this->orderRepository = $orderRepository;
        $this->phonePrefixRepository = $phonePrefixRepository;
    }

    /**
     * @param Order $order
     *
     * @return array|false phone and phone_area of the order receiver, in the format of OrderRepository::getPhoneByIdCart
     */
    public function getPhoneByOrder(Order $order)
    {
        $checkoutPhone = $this->orderRepository->getPhoneByIdCart($order->id_cart);
        $address = new Address((int) $order->id_address_delivery);

        return $this->resolve(
            $checkoutPhone,
            [
                'phone' => $address->phone,
                'phone_mobile' => $address->phone_mobile,
                'deleted' => $address->deleted,
                'date_upd' => $address->date_upd,
            ],
            $order->date_add,
            (new Country((int) $address->id_country))->call_prefix,
            array_keys($this->phonePrefixRepository->getCallPrefixes())
        );
    }

    /**
     * @param array|false $checkoutPhone
     * @param array $address phone, phone_mobile, deleted, date_upd
     * @param string $orderDateAdd
     * @param string|int $callPrefix call prefix of the address country, without "+"
     * @param string[] $knownAreas every known call prefix with "+", e.g. "+370"
     *
     * @return array|false
     */
    public function resolve($checkoutPhone, array $address, $orderDateAdd, $callPrefix, array $knownAreas)
    {
        if (!$this->isAddressChangedAfterOrder($address, $orderDateAdd)) {
            return $checkoutPhone;
        }

        $addressPhone = $this->normalize($address['phone'] ?: $address['phone_mobile']);

        if ($addressPhone === '') {
            return $checkoutPhone;
        }

        if (!empty($checkoutPhone) && $this->digits($checkoutPhone['phone_area'] . $checkoutPhone['phone']) === $this->digits($addressPhone)) {
            return $checkoutPhone;
        }

        $countryArea = in_array((string) $callPrefix, ['', '0'], true) ? '' : Config::PHONE_CODE_PREFIX . $callPrefix;

        if ($countryArea === '' && !empty($checkoutPhone['phone_area'])) {
            $countryArea = $checkoutPhone['phone_area'];
        }

        return $this->split($addressPhone, $countryArea, $knownAreas);
    }

    private function isAddressChangedAfterOrder(array $address, $orderDateAdd)
    {
        if (!empty($address['deleted']) || empty($address['date_upd']) || empty($orderDateAdd)) {
            return false;
        }

        return strtotime($address['date_upd']) > strtotime($orderDateAdd);
    }

    private function split($phone, $countryArea, array $knownAreas)
    {
        if (strpos($phone, Config::PHONE_CODE_PREFIX) === 0) {
            $area = $this->findLongestArea($phone, array_merge([$countryArea], $knownAreas));

            return ['phone' => substr($phone, strlen($area)), 'phone_area' => $area];
        }

        $isOldLithuanianFormat = $countryArea === Config::PHONE_CODE_PREFIX . self::LITHUANIA_CALL_PREFIX
            && strlen($phone) === self::LITHUANIA_OLD_LOCAL_LENGTH
            && strpos($phone, self::LITHUANIA_OLD_LOCAL_PREFIX) === 0;

        if ($isOldLithuanianFormat) {
            $phone = self::LITHUANIA_MOBILE_PREFIX . substr($phone, strlen(self::LITHUANIA_OLD_LOCAL_PREFIX));
        }

        return ['phone' => $phone, 'phone_area' => $countryArea];
    }

    private function findLongestArea($phone, array $areas)
    {
        $found = '';

        foreach ($areas as $area) {
            if (strlen($area) > strlen($found) && strlen($area) > 1 && strpos($phone, $area) === 0) {
                $found = $area;
            }
        }

        return $found;
    }

    private function normalize($phone)
    {
        $phone = preg_replace('/[^\d+]/', '', (string) $phone);

        if (strpos($phone, '00') === 0) {
            return Config::PHONE_CODE_PREFIX . substr($phone, 2);
        }

        return $phone;
    }

    private function digits($phone)
    {
        return preg_replace('/\D/', '', (string) $phone);
    }
}
