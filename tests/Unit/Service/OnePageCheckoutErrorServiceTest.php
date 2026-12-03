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
    const PICKUP_ERROR = 'Please select pickup point for carrier: DPD Pickup points.';

    public function testDetectsOnePageCheckoutController()
    {
        $this->assertTrue($this->service()->isOnePageCheckoutRequest($this->controller('ps_onepagecheckout')));
    }

    public function testIgnoresOtherControllers()
    {
        $service = $this->service();

        $this->assertFalse($service->isOnePageCheckoutRequest($this->controller('thecheckout')));
        $this->assertFalse($service->isOnePageCheckoutRequest(new stdClass()));
        $this->assertFalse($service->isOnePageCheckoutRequest(null));
    }

    public function testRecognisesCheckoutPage()
    {
        $service = $this->service();

        $this->assertTrue($service->isCheckoutPage($this->page('order')));
        $this->assertFalse($service->isCheckoutPage($this->page('product')));
        $this->assertFalse($service->isCheckoutPage(null));
    }

    public function testAddsErrorsToEmptyNotifications()
    {
        $result = json_decode($this->service()->mergeErrors(null, [self::PICKUP_ERROR]), true);

        $this->assertSame([self::PICKUP_ERROR], $result['error']);
    }

    public function testKeepsExistingNotificationsAndSkipsDuplicates()
    {
        $stored = json_encode([
            'error' => ['Existing error'],
            'warning' => [],
            'success' => ['Saved'],
            'info' => [],
        ]);

        $result = json_decode($this->service()->mergeErrors($stored, ['Existing error', 'New error']), true);

        $this->assertSame(['Existing error', 'New error'], $result['error']);
        $this->assertSame(['Saved'], $result['success']);
    }

    public function testRecoversFromBrokenStoredNotifications()
    {
        $result = json_decode($this->service()->mergeErrors('not json', ['New error']), true);

        $this->assertSame(['New error'], $result['error']);
    }

    public function testRemovesErrorsKeptByEarlierSubmit()
    {
        $stored = json_encode(['error' => [self::PICKUP_ERROR, 'Error from another module']]);

        $result = json_decode($this->service()->mergeErrors($stored, ['New DPD error'], [self::PICKUP_ERROR]), true);

        $this->assertSame(['Error from another module', 'New DPD error'], $result['error']);
    }

    public function testDoesNothingOutsideOnePageCheckout()
    {
        $context = $this->context();
        $service = new OnePageCheckoutErrorService($context);

        $this->assertFalse($service->keepErrorsForNextPage($this->controller('thecheckout'), [self::PICKUP_ERROR]));
        $this->assertFalse($service->keepErrorsForNextPage(null, [self::PICKUP_ERROR]));
        $this->assertSame(0, $context->cookie->writes);
    }

    public function testOtherPagesDoNotTouchSessionWhenNothingIsKept()
    {
        $context = $this->context();
        $service = new OnePageCheckoutErrorService($context);

        $this->assertFalse($service->dropErrorsOutsideCheckout($this->page('product')));
        $this->assertFalse($service->keepErrorsForNextPage($this->controller('ps_onepagecheckout'), []));
        $this->assertSame(PHP_SESSION_NONE, session_status());
        $this->assertSame(0, $context->cookie->writes);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testKeptErrorsReachCheckoutAndAreDroppedOnOtherPages()
    {
        $context = $this->context();
        $service = new OnePageCheckoutErrorService($context);

        $this->assertTrue($service->keepErrorsForNextPage($this->controller('ps_onepagecheckout'), [self::PICKUP_ERROR]));
        $this->assertSame([self::PICKUP_ERROR], json_decode($_SESSION['notifications'], true)['error']);
        $this->assertFalse($service->dropErrorsOutsideCheckout($this->page('order')));

        $_SESSION['notifications'] = json_encode(['error' => [self::PICKUP_ERROR, 'Error from another module']]);

        $this->assertTrue($service->dropErrorsOutsideCheckout($this->page('order-confirmation')));
        $this->assertSame(['Error from another module'], json_decode($_SESSION['notifications'], true)['error']);
        $this->assertFalse(isset($context->cookie->{OnePageCheckoutErrorService::COOKIE_KEY}));
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testPassingSubmitRemovesErrorsKeptByFailedSubmit()
    {
        $context = $this->context();
        $service = new OnePageCheckoutErrorService($context);
        $opcSubmit = $this->controller('ps_onepagecheckout');

        $service->keepErrorsForNextPage($opcSubmit, [self::PICKUP_ERROR]);

        $this->assertFalse($service->keepErrorsForNextPage($opcSubmit, []));
        $this->assertSame([], json_decode($_SESSION['notifications'], true)['error']);
        $this->assertFalse(isset($context->cookie->{OnePageCheckoutErrorService::COOKIE_KEY}));
    }

    private function service()
    {
        return new OnePageCheckoutErrorService($this->context());
    }

    private function context()
    {
        $context = new stdClass();
        $context->cookie = new OnePageCheckoutErrorServiceTestCookie();

        return $context;
    }

    private function controller($moduleName)
    {
        $module = new stdClass();
        $module->name = $moduleName;
        $controller = new stdClass();
        $controller->module = $module;

        return $controller;
    }

    private function page($phpSelf)
    {
        $page = new stdClass();
        $page->php_self = $phpSelf;

        return $page;
    }
}

class OnePageCheckoutErrorServiceTestCookie
{
    public $writes = 0;

    public function write()
    {
        ++$this->writes;
    }
}
