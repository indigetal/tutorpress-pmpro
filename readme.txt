=== TutorPress - PMPro Integration ===
Contributors: brandonmeyer, indigetal-webcraft
Requires at least: 5.8
Tested up to: 7.1
Stable tag: 1.0.8
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

== Description ==
Integrate Paid Memberships Pro with Tutor LMS via the TutorPress addon.

== Changelog ==
= 1.0.9 =
* A one-time course's or bundle's PMPro level now takes the saved price on every save, including levels that already have members. Existing members keep what they paid, because PMPro applies level price changes to new members only.
* Bundles no longer write their checkout price into the Tutor sale-price field.
* After updating, re-save each one-time course and bundle so its level picks up the current price. The update doesn't do this automatically. If you changed the level's price in Paid Memberships Pro before updating, enter that price in the course or bundle before you save it, because saving replaces the level's price. If you set a bundle's level price to 0, don't re-save that bundle: saving a bundle with no price, or a price of 0, sets its level to the total price of its courses when that total is above 0.
* Course and bundle pages now show the price set in Paid Memberships Pro instead of an older stored copy, and a sale price applies only when it is below the level's initial payment. The exception is a one-time course whose level was already priced at its sale price, with a higher regular price stored, when you updated. Until you save that course, the stored regular price is still shown and still decides whether the sale applies.
* Changing the price of a course's or bundle's current one-time level in Paid Memberships Pro now also updates the price in the course or bundle.
* Discount codes that take off a percentage or a fixed amount now stay in step with level price changes made from the course or bundle editor.
* Saving a course or bundle no longer fails when the change would remove a plan that has members. The plan is retired instead: it is taken off sale and kept in Paid Memberships Pro, and its members keep their access and billing.
* Deleting a plan that has members from a course's or bundle's subscription list removes it from the course or bundle but keeps it in Paid Memberships Pro. Its recurring billing is cancelled the same way as when a member cancels in Paid Memberships Pro, so members normally keep access until the end of the period they paid for, and Paid Memberships Pro sends its usual cancellation emails.
* Switching a course's or bundle's selling option keeps existing members' access and billing, and switching back puts those plans on sale again.
* After updating, plans that are off sale on unpublished courses and bundles go back on sale when the course or bundle is published, as they did in 1.0.8.
* On MySQL databases, deleting a plan from a course's or bundle's subscription list failed with "Failed to delete PMPro level.", and switching a selling option left unused plans in place. Both now work on MySQL as well as MariaDB.
* Subscription plans created or duplicated in the course editor before 1.0.9 have no First Recurring Payment delay of their own. After updating, check each one on its Edit Level screen in Paid Memberships Pro. From 1.0.9, the editor sets the delay for new plans, and duplicating a plan copies it.
* You can now set when access from a one-time purchase ends with the new Membership Expiration setting in the course and bundle editor. It is the same setting as on the level's Edit Level page in Paid Memberships Pro, and a change in either place shows in the other. Changes apply to new purchases only.
