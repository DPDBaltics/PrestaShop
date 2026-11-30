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


namespace Invertus\dpdBaltics\Factory;

use Address;
use Carrier;
use Configuration;
use Customer;
use DPDOrderDeliveryTime;
use DPDProduct;
use DPDPudo;
use DPDShipment;
use Invertus\dpdBaltics\Config\Config;
use Invertus\dpdBaltics\DTO\ShipmentData;
use Invertus\dpdBaltics\Provider\ReceiverPhoneProvider;
use Invertus\dpdBaltics\Repository\OrderDeliveryTimeRepository;
use Invertus\dpdBaltics\Repository\PudoRepository;
use Invertus\dpdBaltics\Repository\ShipmentRepository;
use Order;

if (!defined('_PS_VERSION_')) {
    exit;
}

class ShipmentDataFactory
{
    /**
     * @var ReceiverPhoneProvider
     */
    private $receiverPhoneProvider;
    /**
     * @var ShipmentRepository
     */
    private $shipmentRepository;
    /**
     * @var PudoRepository
     */
    private $pudoRepository;

    /**
     * @var OrderDeliveryTimeRepository
     */
    private $orderDeliveryTimeRepository;

    public function __construct(
        ReceiverPhoneProvider $receiverPhoneProvider,
        ShipmentRepository $shipmentRepository,
        PudoRepository $pudoRepository,
        OrderDeliveryTimeRepository $orderDeliveryTimeRepository
    ) {
        $this->receiverPhoneProvider = $receiverPhoneProvider;
        $this->shipmentRepository = $shipmentRepository;
        $this->pudoRepository = $pudoRepository;
        $this->orderDeliveryTimeRepository = $orderDeliveryTimeRepository;
    }

    public function getShipmentDataByIdOrder($orderId)
    {
        $shipmentData = new ShipmentData();
        $order = new Order($orderId);
        $customer = new Customer($order->id_customer);
        $address = new Address($order->id_address_delivery);

        /** Address data */
        $shipmentData->setAddressId($order->id_address_delivery);
        $shipmentData->setCompany($address->company);
        $shipmentData->setName($address->firstname);
        $shipmentData->setSurname($address->lastname);
        $shipmentData->setAddress1($address->address1);
        $shipmentData->setAddress2($address->address2);
        $shipmentData->setPostCode($address->postcode);
        $shipmentData->setCity($address->city);
        $shipmentData->setCountry($address->country);
        $shipmentData->setEmail($customer->email);

        /** Phone */
        $dpdOrderPhone = $this->receiverPhoneProvider->getPhoneByOrder($order);
        if (isset($dpdOrderPhone['phone_area'])) {
            $shipmentData->setPhoneArea($dpdOrderPhone['phone_area']);
        }

        if (isset($dpdOrderPhone['phone'])) {
            $shipmentData->setPhone($dpdOrderPhone['phone']);
        }

        /** Delivery Time */
        $deliveryTimeId = $this->orderDeliveryTimeRepository->getOrderDeliveryIdByCartId($order->id_cart);
        if ($deliveryTimeId) {
            $orderDeliveryTime = new DPDOrderDeliveryTime($deliveryTimeId);
            if ($orderDeliveryTime->delivery_time) {
                $shipmentData->setDeliveryTime($orderDeliveryTime->delivery_time);
            }
        }

        /** Shipment */
        $shipmentId = $this->shipmentRepository->getIdByOrderId($orderId);
        $shipment = new DPDShipment($shipmentId);

        $shipmentData->setProduct($shipment->id_service);
        $shipmentData->setDateShipment($shipment->date_shipment);
        $shipmentData->setReference1($shipment->reference1);
        $shipmentData->setReference2($shipment->reference2);
        $shipmentData->setReference3($shipment->reference3);
        $shipmentData->setReference4(Config::getPsAndModuleVersion());
        $shipmentData->setWeight($shipment->weight);
        $shipmentData->setParcelAmount($shipment->num_of_parcels);
        $shipmentData->setGoodsPrice($shipment->goods_price);
        $shipmentData->setLabelFormat($shipment->label_format ?: Configuration::get(Config::DEFAULT_LABEL_FORMAT));
        $shipmentData->setLabelPosition($shipment->label_position ?: Configuration::get(Config::DEFAULT_LABEL_POSITION));

        /** Pudo */
        $dpdProduct = new DPDProduct($shipment->id_service);

        $shipmentData->setIsPudo($dpdProduct->is_pudo);
        if ($dpdProduct->is_pudo) {
            $carrier = new Carrier($order->id_carrier);
            $pudoId = $this->pudoRepository->getPudoIdByCarrierId($carrier->id, $order->id_cart);

            $dpdPudo = new DPDPudo($pudoId);
            /** Pudo settings */
            $shipmentData->setIdPudo($pudoId);
            $shipmentData->setDpdCountry($dpdPudo->country_code);
            $shipmentData->setSelectedPudoIsoCode($dpdPudo->country_code);
            $shipmentData->setDpdZipCode($address->postcode);
            $shipmentData->setDpdStreet($dpdPudo->street);
            $shipmentData->setSelectedPudoId($dpdPudo->pudo_id);
        }

        return $shipmentData;
    }
}
