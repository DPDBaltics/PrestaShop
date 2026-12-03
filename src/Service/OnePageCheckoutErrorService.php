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
 * reloaded checkout page display them.
 */
class OnePageCheckoutErrorService
{
    const ONE_PAGE_CHECKOUT_MODULE = 'ps_onepagecheckout';
    const SESSION_KEY = 'dpdbaltics_opc_errors';

    public function isOnePageCheckoutRequest($controller)
    {
        return is_object($controller)
            && isset($controller->module)
            && is_object($controller->module)
            && isset($controller->module->name)
            && $controller->module->name === self::ONE_PAGE_CHECKOUT_MODULE;
    }

    public function keepErrorsForNextPage($controller, array $errors)
    {
        if (!$this->isOnePageCheckoutRequest($controller)) {
            return false;
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        $previousErrors = isset($_SESSION[self::SESSION_KEY]) && is_array($_SESSION[self::SESSION_KEY])
            ? $_SESSION[self::SESSION_KEY]
            : [];
        $storedNotifications = isset($_SESSION['notifications']) ? $_SESSION['notifications'] : null;

        $_SESSION['notifications'] = $this->mergeErrors($storedNotifications, $errors, $previousErrors);
        $_SESSION[self::SESSION_KEY] = array_values($errors);

        return !empty($errors);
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
}
