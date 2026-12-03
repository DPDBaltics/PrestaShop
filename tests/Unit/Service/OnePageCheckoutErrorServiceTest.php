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
    define('_PS_VERSION_', '9.2.1');
}

use Invertus\dpdBaltics\Service\OnePageCheckoutErrorService;

class OnePageCheckoutErrorServiceTest extends PHPUnit_Framework_TestCase
{
    public function testDetectsOnePageCheckoutController()
    {
        $service = new OnePageCheckoutErrorService();

        $this->assertTrue($service->isOnePageCheckoutRequest($this->controller('ps_onepagecheckout')));
    }

    public function testIgnoresOtherControllers()
    {
        $service = new OnePageCheckoutErrorService();

        $this->assertFalse($service->isOnePageCheckoutRequest($this->controller('thecheckout')));
        $this->assertFalse($service->isOnePageCheckoutRequest(new stdClass()));
        $this->assertFalse($service->isOnePageCheckoutRequest(null));
    }

    public function testAddsErrorsToEmptyNotifications()
    {
        $service = new OnePageCheckoutErrorService();

        $message = 'Please select pickup point for carrier: DPD Pickup points.';

        $result = json_decode($service->mergeErrors(null, [$message]), true);

        $this->assertSame([$message], $result['error']);
    }

    public function testKeepsExistingNotificationsAndSkipsDuplicates()
    {
        $service = new OnePageCheckoutErrorService();
        $stored = json_encode([
            'error' => ['Existing error'],
            'warning' => [],
            'success' => ['Saved'],
            'info' => [],
        ]);

        $result = json_decode($service->mergeErrors($stored, ['Existing error', 'New error']), true);

        $this->assertSame(['Existing error', 'New error'], $result['error']);
        $this->assertSame(['Saved'], $result['success']);
    }

    public function testRecoversFromBrokenStoredNotifications()
    {
        $service = new OnePageCheckoutErrorService();

        $result = json_decode($service->mergeErrors('not json', ['New error']), true);

        $this->assertSame(['New error'], $result['error']);
    }

    public function testDoesNotStoreErrorsOutsideOnePageCheckout()
    {
        $service = new OnePageCheckoutErrorService();

        $this->assertFalse($service->keepErrorsForNextPage($this->controller('thecheckout'), ['Some error']));
        $this->assertFalse($service->keepErrorsForNextPage(null, ['Some error']));
    }

    public function testRemovesErrorsKeptByEarlierSubmitWhenValidationPasses()
    {
        $service = new OnePageCheckoutErrorService();
        $message = 'Please select pickup point for carrier: DPD Pickup points.';
        $stored = json_encode(['error' => [$message, 'Error from another module']]);

        $result = json_decode($service->mergeErrors($stored, [], [$message]), true);

        $this->assertSame(['Error from another module'], $result['error']);
    }

    public function testReplacesErrorsKeptByEarlierSubmit()
    {
        $service = new OnePageCheckoutErrorService();
        $stored = json_encode(['error' => ['Old DPD error']]);

        $result = json_decode($service->mergeErrors($stored, ['New DPD error'], ['Old DPD error']), true);

        $this->assertSame(['New DPD error'], $result['error']);
    }

    private function controller($moduleName)
    {
        $module = new stdClass();
        $module->name = $moduleName;
        $controller = new stdClass();
        $controller->module = $module;

        return $controller;
    }
}
