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

use PHPUnit\Framework\TestCase;

class ChosenResultsHighlightStyleTest extends TestCase
{
    public function testTypedLettersInCitySearchResultsAreNotItalic()
    {
        $css = file_get_contents(__DIR__ . '/../../../views/css/front/order-input.css');

        $this->assertSame(
            1,
            preg_match('/\.chosen-container\s+\.chosen-results\s+li\s+em\s*\{[^}]*font-style:\s*normal\s*[;}]/', $css),
            'Chosen wraps the typed letters in <em>, which browsers render in italics unless the module resets it'
        );
    }
}
