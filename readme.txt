=== Junocal Booking – Class Schedule for Solo Instructors and Studios ===
Contributors: junocal
Tags: class booking, class schedule, yoga, fitness, dance
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Class booking for yoga, pilates, dance, fitness and music. Shows your Junocal schedule, courses, packs and memberships. Needs a Junocal account.

== Description ==

Junocal Booking is a free class booking and scheduling plugin for solo instructors and studios that teach yoga, pilates, barre, dance, fitness, personal training and music lessons. It puts your live class timetable on any WordPress page. Clients book classes, courses and appointments, buy class packs and memberships, and join the waitlist when a class is full. Payments go to your own Stripe account. You need a Junocal account.

There's no code to paste. Add the Junocal Booking block, or the `[junocal]` shortcode in the classic editor, a widget area or Elementor. Clients browse your timetable on your site and book in a few taps. Registration and payment run on your secure Junocal booking page.

[Junocal](https://junocal.com) runs the bookings behind the plugin: your timetable, class capacity, credits, renewals, reminders, waivers, check-in and payments. There's no marketplace, so no commission on your bookings. Bookings and card details aren't stored in your WordPress database, so there's nothing extra to back up or secure.

= Who it's for =

* **Yoga studios:** weekly classes, intro offers, class packs, memberships students can pause, and teacher training sold as a course.
* **Pilates and barre studios:** clients pick their reformer or their spot at the barre, with drop-ins, packs and memberships, plus privates and duets.
* **Dance studios and schools:** term courses, kids' classes booked by parents, partner classes where dancers choose Leader or Follower, and adult drop-ins with class packs.
* **Fitness studios and gyms:** spin, HIIT and strength classes where members pick a bike or station, with intro offers, memberships and waitlists.
* **Personal trainers:** 1:1 and small-group sessions, session packs and coaching memberships.
* **Music teachers and schools:** weekly lessons, term enrollment and lesson packs.

It works the same for one instructor with a weekly class and for a studio with several rooms or locations.

= What you can show =

* **Full booking page:** everything you offer, with a shared cart. Its Shop tab sells gift cards and recorded classes.
* **Class schedule:** a timetable of upcoming classes, 1 to 30 days ahead, with live booking and waitlists.
* **Courses:** courses and programs open for enrollment.
* **Class packs** and **memberships,** with prices and purchase buttons.
* **Appointments:** your services and available times, for one-to-one sessions such as personal training or music lessons.
* **Lead form:** enquiries go straight to Leads in Junocal.

= How it works =

1. Add your booking link under Settings → Junocal Booking.
2. Add the Junocal Booking block to a page and choose what to show. The editor shows a live preview of your widget as you change its settings. In the classic editor or a widget area, use the `[junocal]` shortcode.
3. Match it to your site under Appearance: button colour, background, corners, font, list or cards, and whether your studio name shows. Anything left on Default follows your Junocal booking page theme. For the full booking page, you can choose its tabs and which one opens first.

The widget follows your Junocal settings, so prices, availability, booking rules and branding stay in one place. Each widget also includes a plain booking link that search engines can read and that works without JavaScript.

You can show an "Online booking by Junocal" credit link under the widget. It is off until you turn it on.

You need a Junocal account. [Try Studio free for 14 days](https://junocal.com/signup?utm_source=wordpress_org&utm_medium=referral).

== Installation ==

1. Install and activate the plugin from Plugins → Add New.
2. Go to Settings → Junocal Booking and paste the link to your Junocal booking page, for example `https://junocal.com/your-page`.
3. Edit a page, add the Junocal Booking block and publish.

= Shortcode =

`[junocal]` shows your full booking page. Options:

* `studio`: a booking link, when a widget shows a different Junocal booking page from the default.
* `view`: booking, schedule, courses, packs, memberships, appointments or enquiry (the lead form).
* `days`: for the schedule, how many days to show, from 1 to 30. The default is 7.
* `theme`: light or dark.
* `navigation`: new-tab (the default) opens checkout in a new tab. same-tab continues in the same tab.
* `display`: for Schedule, choose `timetable` to show dates and class filters without booking links. Existing widgets accept bookings as before. In the block, choose Schedule → Schedule type → Timetable only.
* `header`: hide (the default) or show, to show your studio name above the widget.
* `layout` and `density`: for a single section, list or cards, and comfortable or compact.
* `radius`: square or round corners. `font`: serif. Leave them out to follow your booking page theme, or soft corners and a sans serif font without one.
* `accent` and `background`: a button colour and a background colour as hex, such as `#1F5A43`. The background can also be `transparent`. Leave them out to follow your booking page theme or studio colours.
* `sections`, `start` and `catalog`: for the full booking page, which tabs to show in order (schedule, appointments, courses, pricing, store, about), which one opens first, and `catalog="unified"` to show classes and courses together.

Examples: `[junocal view="schedule" display="timetable"]`, `[junocal view="schedule" days="14" theme="dark"]` and `[junocal view="packs" layout="cards" accent="#1F5A43"]`

== Frequently Asked Questions ==

= Is this a class booking plugin for yoga, pilates and fitness studios? =

Yes. Junocal Booking shows your class timetable with class capacity, waitlists, class packs, memberships and courses. Pilates and barre studios can let clients pick their reformer or spot. Solo instructors and studios also use it for dance, personal training and music lessons.

= Do I need a Junocal account? =

Yes. The plugin shows your booking page from Junocal, where you manage classes, prices and bookings.

= Can I show a class timetable on my site? =

Yes. Choose Schedule in the block settings, or use `[junocal view="schedule"]`. It lists upcoming classes from 1 to 30 days ahead (7 by default), and clients book straight from it.

= Can clients join a waitlist when a class is full? =

Yes. The schedule shows live availability, and clients can join the waitlist for a full class.

= Can clients buy class packs and memberships? =

Yes. Show your full booking page, or just your packs or memberships. Clients buy them and book classes with their credits, and memberships renew through your own Stripe account.

= Does it work for gyms, personal trainers and music teachers? =

Yes. Members can pick a bike or station for a class. Choose Appointments to show your services and available times, so clients can book one-to-one sessions such as personal training or music lessons.

= Can clients sign up for courses? =

Yes. Choose Courses to list the courses and programs open for enrollment. Clients sign up and pay on your Junocal booking page.

= Can parents book classes for their children? =

Yes. A parent books each child from one account, and every booking names the child.

= Does the widget match my Junocal booking page theme? =

Yes. If you've chosen a booking page theme in Junocal, the widget uses its colours, corners and fonts. Anything you choose under Appearance in the block takes priority.

= Does it work with Elementor? =

Yes. Use the `[junocal]` shortcode in Elementor's Shortcode widget, or the Junocal Booking block in the block editor.

= Is Junocal Booking free? =

The plugin is free. You can try Studio free for 14 days without a card. Junocal's paid plans are $15 (Starter), $29 (Studio) and $69 (Growth) a month, month-to-month, with no Junocal transaction fee. The Free plan has no monthly price and a 4% fee on payments. Stripe's processing fees apply on every plan. See [junocal.com/pricing](https://junocal.com/pricing?utm_source=wordpress_org&utm_medium=referral).

= Where do payments go? =

To your own Stripe account. Junocal never holds your money.

= Will it slow down my site? =

The widget script loads asynchronously, and only on pages that show a widget.

= My speed plugin delays the widget. What can I do? =

Some speed plugins hold back JavaScript until a visitor scrolls or taps, such as WP Rocket's Delay JavaScript execution or LiteSpeed Cache's JS Delayed. Until then, the widget shows a plain booking link. To show the schedule straight away, add `junocal.com/widget.js` to that plugin's JavaScript exclusions.

= Do I need to list Junocal in my cookie banner? =

The booking widget doesn't load analytics or advertising trackers. If your consent plugin blocks scripts it doesn't recognise, mark junocal.com as necessary or functional so every visitor sees your schedule.

= Is the credit link required? =

No. It is off unless you turn it on under Settings → Junocal Booking.

= Where can I get help? =

Ask in this plugin's support forum, or contact the Junocal team at [junocal.com/contact](https://junocal.com/contact).

== Screenshots ==

1. Class booking for solo instructors and studios, on your WordPress site.
2. The Junocal Booking block in the editor, with a live preview and its settings.
3. Your schedule on your site, with places left on every class.
4. Clients pick a spot and pay in a few taps.
5. Class packs, memberships and waitlists.
6. The shortcode, for the classic editor and widget areas.
7. Payments go straight to your Stripe account.
8. Plan your week and check clients in.

== External services ==

This plugin shows a booking widget provided by Junocal, so it connects to Junocal. Nothing is sent from your WordPress server. Requests come from your visitors' browsers, and only on pages that show the Junocal Booking block or the `[junocal]` shortcode with a booking link set.

**Junocal (junocal.com)** shows your schedule, offerings and booking forms.

* In the block editor, the block shows a live preview of your widget, so the editor's browser loads your booking page from junocal.com in a frame. Junocal receives that browser's IP address and browser details.
* When a page with a widget loads, the visitor's browser loads the widget script from `https://junocal.com/widget.js` and your booking page from junocal.com in a frame. Junocal receives the visitor's IP address, browser details and the page address, as far as the browser's referrer policy allows. For the lead form, it also receives any `utm_source`, `utm_medium` and `utm_campaign` values in the page address. The widget's markup also tells Junocal that it was added by this WordPress plugin.
* When a visitor books, buys or sends an enquiry, Junocal receives what they enter, such as their name, email address and booking details, to handle it for you.
* So a visitor can return to an unfinished payment, the widget keeps a short-lived order reference in that browser tab's session storage.
* [Junocal terms of service](https://junocal.com/terms) and [privacy policy](https://junocal.com/privacy).

**Stripe** processes payments on your own Stripe account. When a visitor pays, Junocal shows Stripe's payment form, loaded from js.stripe.com, on junocal.com or on your page, depending on your Junocal settings. Card details go directly to Stripe.

* [Stripe services agreement](https://stripe.com/legal/ssa) and [privacy policy](https://stripe.com/privacy).

== Changelog ==

= 1.0.5 =
* Schedule blocks and shortcodes can show a timetable without booking or waitlist links.

= 1.0.4 =
* Settings → Junocal Booking has a link to leave a review of the plugin on WordPress.org.

= 1.0.3 =
* Appearance settings left on Default now say so: they follow your Junocal booking page theme, if you've chosen one.
* The plugin's name in your Plugins list matches its directory name.

= 1.0.2 =
* The block shows a live preview of your widget in the editor, updating as you change its settings.
* New Appearance settings: button colour, background, corners, font style, list or cards, spacing and showing your studio name. The shortcode takes the same options.
* For the full booking page, choose which tabs show, in what order, and which one opens first.
* Separate inserter entries for the schedule, courses, class packs, memberships, appointments and lead form.
* The credit line sits centred under the widget, and its link and the fallback booking link open in a new tab when checkout does.
* Links from the plugin and this page back to Junocal now say where they came from, so Junocal can see sign-ups from WordPress.

= 1.0.1 =
* The block editor shows Junocal's new logo.

= 1.0.0 =
* First release: the Junocal Booking block, the `[junocal]` shortcode and the settings page.

== Upgrade Notice ==

= 1.0.5 =
Choose Timetable only in your Schedule block to hide booking links on that widget. Existing widgets stay unchanged.

= 1.0.4 =
A small settings page update. Existing widgets look the same.

= 1.0.3 =
Clearer Appearance settings. Existing widgets look the same.

= 1.0.2 =
Adds a live preview in the editor, appearance settings and booking page tab choices. Existing widgets look the same until you change them.

= 1.0.1 =
Shows Junocal's new logo in the block editor.

= 1.0.0 =
First release.
