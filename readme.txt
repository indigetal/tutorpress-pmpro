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
* After updating, re-save each one-time course and bundle so its level picks up the current price. The update doesn't do this automatically.
* Saving a course or bundle no longer fails when the change would remove a plan that has members. The plan is retired instead: it is taken off sale and kept in Paid Memberships Pro, and its members keep their access and billing.
* Deleting a plan that has members from a course's or bundle's subscription list removes it from the course or bundle but keeps it in Paid Memberships Pro. Its recurring billing is cancelled the same way as when a member cancels in Paid Memberships Pro, so members normally keep access until the end of the period they paid for, and Paid Memberships Pro sends its usual cancellation emails.
* Switching a course's or bundle's selling option keeps existing members' access and billing, and switching back puts those plans on sale again.
* After updating, plans that are off sale on unpublished courses and bundles go back on sale when the course or bundle is published, as they did in 1.0.8.
* On MySQL databases, deleting a plan from a course's or bundle's subscription list failed with "Failed to delete PMPro level.", and switching a selling option left unused plans in place. Both now work on MySQL as well as MariaDB.
