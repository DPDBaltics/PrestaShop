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
    const LITHUANIA_AREA = '+370';
    const LITHUANIA_TRUNK_PREFIX = '8';
    const LITHUANIA_NATIONAL_LENGTH = 9;
    const TRUNK_PREFIX = '0';
    const MIN_PHONE_LENGTH = 6;
    const MAX_PHONE_LENGTH = 13;

    /**
     * @var OrderRepository
     */
    private $orderRepository;

    /**
     * @var PhonePrefixRepository
     */
    private $phonePrefixRepository;

    /**
     * @var string[]|null
     */
    private $knownAreas;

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
        $addressData = [
            'phone' => $address->phone,
            'phone_mobile' => $address->phone_mobile,
            'deleted' => $address->deleted,
            'date_upd' => $address->date_upd,
        ];

        if (!$this->isAddressChangedAfterOrder($addressData, $order->date_add)) {
            return $checkoutPhone;
        }

        return $this->resolve(
            $checkoutPhone,
            $addressData,
            $order->date_add,
            (new Country((int) $address->id_country))->call_prefix,
            $this->getKnownAreas()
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

        $checkoutArea = isset($checkoutPhone['phone_area']) ? $checkoutPhone['phone_area'] : '';
        $countryArea = empty($callPrefix) ? $checkoutArea : Config::PHONE_CODE_PREFIX . $callPrefix;

        $receiverPhone = $this->split($addressPhone, $countryArea, $knownAreas);

        if (!$this->isValidPhone($receiverPhone['phone'])) {
            return $checkoutPhone;
        }

        return $receiverPhone;
    }

    private function getKnownAreas()
    {
        if ($this->knownAreas === null) {
            $this->knownAreas = array_keys($this->phonePrefixRepository->getCallPrefixes());
        }

        return $this->knownAreas;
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
            $area = $this->findLongestArea($phone, $knownAreas);

            return ['phone' => substr($phone, strlen($area)), 'phone_area' => $area];
        }

        $isLithuanianNationalFormat = $countryArea === self::LITHUANIA_AREA
            && strlen($phone) === self::LITHUANIA_NATIONAL_LENGTH
            && strpos($phone, self::LITHUANIA_TRUNK_PREFIX) === 0;

        if ($isLithuanianNationalFormat || strpos($phone, self::TRUNK_PREFIX) === 0) {
            $phone = substr($phone, 1);
        }

        return ['phone' => $phone, 'phone_area' => $countryArea];
    }

    private function isValidPhone($phone)
    {
        $phone = (string) $phone;
        $length = strlen($phone);

        return ctype_digit($phone) && $length >= self::MIN_PHONE_LENGTH && $length <= self::MAX_PHONE_LENGTH;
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
