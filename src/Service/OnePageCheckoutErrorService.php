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

namespace Invertus\dpdBaltics\Service;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The PrestaShop 9.2 one-page checkout (ps_onepagecheckout) runs actionValidateStepComplete
 * from its JSON submit controller and then reloads the checkout page, so errors added to
 * the controller are never shown. Keeping them in the session notifications makes the
 * reloaded checkout page display them. The kept errors are also remembered in the shop
 * cookie, so other requests only open the session when there is something to remove.
 */
class OnePageCheckoutErrorService
{
    const ONE_PAGE_CHECKOUT_MODULE = 'ps_onepagecheckout';
    const COOKIE_KEY = 'dpdbaltics_opc_errors';
    const CHECKOUT_PAGE = 'order';

    private $context;

    public function __construct($context)
    {
        $this->context = $context;
    }

    public function isOnePageCheckoutRequest($controller)
    {
        return isset($controller->module->name) && $controller->module->name === self::ONE_PAGE_CHECKOUT_MODULE;
    }

    public function isCheckoutPage($controller)
    {
        return isset($controller->php_self) && $controller->php_self === self::CHECKOUT_PAGE;
    }

    public function keepErrorsForNextPage($controller, array $errors)
    {
        if (!$this->isOnePageCheckoutRequest($controller)) {
            return false;
        }

        $keptErrors = $this->getKeptErrors();
        if ((empty($errors) && empty($keptErrors)) || !$this->startSession()) {
            return false;
        }

        $storedNotifications = isset($_SESSION['notifications']) ? $_SESSION['notifications'] : null;
        $_SESSION['notifications'] = $this->mergeErrors($storedNotifications, $errors, $keptErrors);
        $this->setKeptErrors($errors);

        return !empty($errors);
    }

    /**
     * The kept errors are meant for the reloaded checkout page only. Any other page
     * (payment validation, order confirmation, a page the shopper leaves to) drops them.
     */
    public function dropErrorsOutsideCheckout($controller)
    {
        if ($this->isCheckoutPage($controller) || $this->isOnePageCheckoutRequest($controller)) {
            return false;
        }

        $keptErrors = $this->getKeptErrors();
        if (empty($keptErrors)) {
            return false;
        }

        if ($this->startSession() && isset($_SESSION['notifications'])) {
            $_SESSION['notifications'] = $this->mergeErrors($_SESSION['notifications'], [], $keptErrors);
        }
        $this->setKeptErrors([]);

        return true;
    }

    /**
     * Errors kept by an earlier failed submit are removed first, so a later submit that
     * passes the delivery step does not show them on the next page (e.g. order confirmation).
     */
    public function mergeErrors($storedNotifications, array $errors, array $previousErrors = [])
    {
        $notifications = is_string($storedNotifications) ? json_decode($storedNotifications, true) : null;
        if (!is_array($notifications)) {
            $notifications = [];
        }

        $storedErrors = isset($notifications['error']) && is_array($notifications['error'])
            ? array_diff($notifications['error'], $previousErrors)
            : [];

        $notifications['error'] = array_values(array_unique(array_merge($storedErrors, $errors)));

        return json_encode($notifications);
    }

    private function getKeptErrors()
    {
        $cookie = $this->context->cookie;
        $keptErrors = isset($cookie->{self::COOKIE_KEY}) ? json_decode($cookie->{self::COOKIE_KEY}, true) : null;

        return is_array($keptErrors) ? $keptErrors : [];
    }

    private function setKeptErrors(array $errors)
    {
        $cookie = $this->context->cookie;
        if (empty($errors)) {
            unset($cookie->{self::COOKIE_KEY});
        }
        if (!empty($errors)) {
            $cookie->{self::COOKIE_KEY} = json_encode(array_values($errors));
        }
        $cookie->write();
    }

    private function startSession()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        return session_status() === PHP_SESSION_ACTIVE;
    }
}
