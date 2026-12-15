# Changelog
- All notable changes to this project will be documented in this file.
- See [changelog structure](https://keepachangelog.com/en/0.3.0/) for more information of how to write perfect changelog.

## Release note
- Make sure what version is required for the client. Is it production or testing
- Make sure why developing, set DISABLE_CACHE to true in order for dependency injection loaded containers would change.
  Otherwise, they are in immutable state.
- When providing the zip , make sure there are no .git or var folder
- Install vendors using composer install --no-dev --optimize-autoloader
- Use existing vendor if exists in repository for compatability issues


## [3.1.1] - 2021-01-11

### Changed
- prestashop 1.7.7 controllers created for printing service
- order view page compatibility update, parameters changes, new hooks instantiated
- order add page new parameters added, logic changed for version compliance
- javascript changes for prestashop 1.7.7
- bootstrap update to version 4 in backoffice pages

## [3.1.2] - 2021-01-22

### Changed
- Show prestashop version in shipment reference

## [3.1.3] - 2021-01-29

### Changed
- Validations added for back office address form
- Functionality added, show API error messages at front end

## [3.1.4] - 2021-02-25

### Changed
- Validation added for back office product page on deleted carriers(do not show deleted carrier)
- Name changed for back office terminal import string
- Reference 4 for shipments string format changed
- Set parcels from different countries functionality added
- Bugfix when no idcart in order page to select parcel

## [3.1.5] - 2021-03-25
### Changed
- Added shipping cost to dpd shipment
- Translations added for carriers on webservice change
- Module tab install/uninstall dublication on module tab titles, all invisible titles are showing bug fixes added
- Maps loading sequence fixed

## [3.1.6] - 2021-06-02
### Changed
- Pudo service weights changed, Portugal and other countries added
- Bugfix for old prestashop versions when smarty does not read function
- Bugfix on tab fix for old prestashop versions
- Feature added, calculate parcel weight by distribution
- Show parcel terminal even tough delivery city is not correct
- Carrier translation update
- Vendor zip updated, port removed from api
- Map fix, do not load map script when off
- Bugfix map does not load when address is changed

## [3.2.7] - 2021-10-27
### Changed
- Import parcels function changed on cron parcel update, take countries only from zone range functionality added.
- Shipment price bug fix when product customizations are used
- Functionality to regenerate prestashop carriers in backoffice
- Functionality to send email with parcel tracking links on shipment creation
- Bugfix, when on first load parcel is not selected.
- Bugfix, when carrier cannot be changed in back office order view and label is not printed
- Bugfix, when order is using voucher, recalculate parcel total to match order total(shipping discount excluded)
- Bugfix, mobile view, bad styles fixed
- Beta version on compatability with SuperCheckout module on prestashop177
- Render Shipping price even though customer is not logged in functionality added
- Allow select pudo points if customer is missing(not logged in user)
- Render select with search(jquery choosen lib) on delivery method select(supercheckout applicable)
- Setup logic to save phone number dynamically(on ajax event trigger), prevents missing phone number in specific cases
- Validations added for phone number, while saving
- Format phone number while saving(removes phone prefix while saving phone number example +370123456789 turns to 123456789 on input field)
- Initiate logic to handle parcel terminals without address added on prestashopsrc/Service/Parcel/ParcelUpdateService.php
- Ajax added to validate missing pudo or phone number on supercheckout module
- CSS fixes for phone inputs and mobile view
- Feature change, remove cache from symfony container compilation(fixes problems for clients which does not have permissions for folder write inside module)
- Print label changes on old prestashop versions(do not open new tab when download option selected)
- Shipment creation and label print rewrok for prestashop versions above 177, use of symfony routing to trigger label service
- DPD log message improvements on shipment creation, log errors while creating shipment and printing labels
- Missing pudo ID fix, when parcel is not reselected in frontend
- Parcel tracking email template changed, URL changes, show only parcel number in tracking email template
- Bugfix, when in parcel validation function wrong argument is set, carrier ID instead of reference.
- Bugfix, override in array method in javascript, as different jquery version act differently while executing function

## [3.2.8] - 2021-12-08
### Changed
- Bugfix when combination with price impact calculates wrong price on shipment.
- Bugfix when prestashop versions below 1704 loses object instance and causes an error while importing parcels.
- Bugfix when prestashop versions below 1704 smarty variable is not read correctly.
- Bugfix when prestashop versions below 1704 tries to load undefined method.
- More precision calculation library added, vendor regenerated, zip for vendor updated
- Compatability fix for old php versions, do not use pipes in try catch statements
- Bugfix when parcel terminal form is always visible in order
- Bugfix when parcel terminal unconditionally changed to first selection while searching.
- Upgrade added to avoid error when client upgrades modules and does not delete cache.
- Bugfix when parcel tracking validation was called from prestashop core. Fall back to universal legacy function
- Logic to execute code further if error occurs on tracking email send.
- Bugfix when parcel terminal form is always visible in order
- Translatable string added when no option available, translations updated for all baltic languages for pickup select.
- Compatability for shipments from: GB,IE,NL added, service for different post code formatting initiated.

## [3.2.9] - 2021-06-09
- Restriction for COD carriers while using LATVIAN webservice removed
- ZIP folder inside repository removed
- Bugfix in cart, if prestashop default carrier is selected dpd-phone input for phone number is no longer required'.
- Translation changed in Import Pick up points
- Sustainable logo added to DPD carrier text
- API endpoint changed in dpdbalticsapi, logic improved, no to send unnecessary params
- Remark message upgrade added, allow special chars, trim content to prevent error.

## [3.2.10]
 - Validation message styles unified with super checkout module
 - Validation message handling added(remove change and display correct messages)
 - Logic to execute superchekout handling added only when correct carrier selected
 - Parcel return label logic added to Admin Order View
 - Automated parcel return settings added to Shipment settings
 - On Automated parcel setting return Shipment and Return labels are printed together

## [3.2.11]
- Sustainable logo added to DPD carrier text for older versions of theme

## [3.2.12]
- Print return label on initial order creation in bulk action and save&print bug fix

## [3.2.13]
- Improved installation and uninstallation.
- Improved shipping price calculation.
- Improved performance of BO orders page when many shipments have been created.
- Improved label printing functionality.
- Implemented checkout to use selected carrier instead of first one on cart.
- Implemented usage of PUDO address as return label address when PUDO was selected during checkout.
- Implemented creation of missing DPD shipment when saving label.
- Improved order message functionality when new lines were passed.

## [3.2.14]
- Fixed module price rule and address tabs not opening.

## [3.2.15]
- Added possibility to change carrier for shipment from BO Order page before printing label even if Carrier is inactive in module.
- Shipping tab improvements.
- Improved PUDO orders with incorrect post code.
- Fixed BO bug then changing terminal.
- Improved module code base.

## [3.2.16]
- Improved performance
- Added additional validation

## [3.2.17]
- Label printing after changing shipment product bug fix

## [3.2.18]
- Ability to hide label print feature in orders list page
- Vulnerability fix with development dependencies
- Price rule bug fix to add additional filtration by country

## [3.2.19]
- Carrier availability in country
- Phone input selections sorted by active countries in shop
- Work hours pop up fix
- Numeric post code improvements

## [3.2.20]
- One page checkout compatibility improvements
- Multiple payment transaction and total price fix

## [3.2.21]
- Fixed label printing error and 0 goods price displaying
- Improved price calculation
- Fixed issues with carrier shown as "Free" when it is not needed to display
- Carriers error handling improvements

## [3.2.22]
- Removed PUDO default preselection
- Fixed Logger
- Added warning when module have outdated version
- Improved module performance

## [3.3.0]
- Added PrestaShop 9 compatibility
- Fixed issue with price rule "All"
- Fixed other minor issues
- Improved Logs section by collapsing request/response into a modal viewer to fix table overflow on long URLs

## [3.3.1]
- Fixed sorting on Shipment list columns from joined tables (Tracking number, Receiver, Address, City)
- Changed default sort on Shipment list to show latest shipments first
- Fixed incorrect COD label amount when discount code is applied
- Fixed parcelshop info not displaying in backoffice order view when customer city differs from parcelshop city
- Fixed shipment creation overwriting parcelshop address data with customer address data
- Fixed Lithuanian and Latvian translations for shipping label in admin order panel
- Added Poland parcel shop import support with batch processing
- Fixed null parameter deprecation in AddressAdapter preg_replace calls
- Fixed shipment creation failing for accounts requiring Predict SMS service
- Fixed additional validation for supercheckout module using currentcontroller variable
- Fixed automatic PUDO point pre-selection in LIST mode
- Fixed PUDO shipment CSS styling
- Added timeframes to shipment request
- Fixed phone area code, city and street select width rendering as 0px when switching carriers in checkout
- Fixed DPDBaltics menu item disappearing from sidebar when navigating to module pages

## [3.3.2]
- Fixed all DPD API calls failing with a fatal error on every supported PHP version, caused by mismatched Symfony dependency versions in the 3.3.1 build
- Added a PHP version check on install so an unsupported PHP version is refused with a clear message instead of taking the shop offline
- Fixed the release build ignoring the declared PHP platform version and resolving untested dependency versions
- Fixed the pull request indexing and licensing workflow committing a regenerated composer.lock together with its own changes
- Changed the declared minimum requirements to PHP 7.1 and PrestaShop 1.7.4, which is what the module has required since 2021

## [3.3.3]
- Fixed slow checkout delivery step when a pickup point carrier is shown, by loading the opening hours of all pickup points in a city with one query instead of one query per pickup point
- Fixed the receiver zones box missing on the pricing rule form, so rules could not be saved, on shops whose modules folder is reached through a linked or aliased server path
- Fixed the courier request and collection request form scripts, and the shop search box on address templates, being skipped on the same shops
- Fixed all DPD API calls failing when another installed module, such as Click to Pay, bundles a different version of the Unirest HTTP library
- Fixed the release zip shipping hidden version-control folders in bundled libraries, whose read-only files could make a back office upgrade fail with "Permission denied"
- Fixed home delivery shipments sending a parcel shop ID to DPD, which DPD can reject with "PUDO id is provided but main service type is not PUDO"
- Fixed checkout dropdowns in the DPD carrier block being cut off and unusable on the Hummingbird theme
- Fixed the customer return label page failing with a fatal error since 3.3.0
- Fixed the return label being available to any visitor for any order: only the logged-in customer who placed the order can get it, and only when the return service is enabled, the order is delivered and it has a DPD shipment
- Fixed the return button showing to guests and on orders without a DPD shipment
- Fixed slow back office order page, checkout pickup point step and pickup point re-import on shops with many imported countries, caused by missing pickup point table indexes on installs and resets since 3.2.22
- Fixed DPD error messages in the back office running HTML or script code that DPD echoed back from order data; label printing, return label, courier and collection request, parcel shop import and order list messages now show them as plain text
- Changed the order list bulk label error to separate orders with "; " instead of an HTML line break
- Added a red warning and a confirmation prompt to DPD carrier regeneration, which deletes and recreates all DPD carriers
- Fixed web service credentials being saved without a check. A username, password or Country that DPD rejects is now refused on the settings page with a message that names the cause
- Fixed back office actions ignoring employee permissions, so a view-only employee can no longer change DPD settings, start imports, change pickup points or create DPD shipments
- Added a "Maximum weight of a single product" shipment setting that hides DPD carriers at checkout when any product in the cart is heavier than the limit
- Fixed the ZIP import leaving every file from the uploaded ZIP in the module folder; only the expected CSV files are now extracted to a private temp folder and deleted after the import, and the update removes files left by older versions
- Fixed a code quality warning in the checkout delivery step validation
- Fixed courier requests with an empty or zero weight or parcel count being sent to DPD, which rejected them with "No items to pick up." or "Parameter 'weight' is null". The form now explains what to correct before anything is sent
- Improved shipment creation error message to be a clear, readable sentence
- Improved DPD API authentication error to explain that the API credentials in Basic Settings were rejected
- Fixed shipment creation error messages not being translated to the shop language
- Fixed module checkout CSS overriding theme focus styles on personal information and address form fields
- Fixed checkout pickup point selection returning a 500 error when the selected city and street do not match an imported pickup point
- Fixed pickup point error messages not being displayed in checkout when a request fails
- Fixed pick-up point import reporting any server error as "this country has many pick-up points", which hid the real failure
- Fixed the suggested cron command to target the selected country instead of updating every country
- Improved pickup point import to warn when DPD returns 0 points and keep existing points instead of reporting a false success
- Changed the courier request pick-up time to a date and "from"/"until" time slots that DPD accepts, so DPD no longer rejects requests for an unsupported pick-up time
- Fixed the courier request page crashing on PHP 8 when DPD answers with its new JSON response
- Fixed courier requests that DPD accepted being shown as an error and not saved

## [3.3.4]
- Fixed DPD carriers missing at checkout in one shop of a multistore when a pricing rule of another shop was higher in the pricing rule list; each shop now uses only its own and "All shops" pricing rules for carrier price, payment methods and the product page price
