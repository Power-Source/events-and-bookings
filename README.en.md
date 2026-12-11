# PS Events

[German](README.md) | **English**

[![Version](https://img.shields.io/badge/Version-1.0.4-2271b1?style=flat-square)](readme.txt)
![PHP](https://img.shields.io/badge/PHP-8.0%2B-777bb4?style=flat-square&logo=php&logoColor=white)
![WordPress](https://img.shields.io/badge/WordPress-bis%207.1.4-21759b?style=flat-square&logo=wordpress&logoColor=white)
![ClassicPress](https://img.shields.io/badge/ClassicPress-bis%202.8.0-03768e?style=flat-square)
[![Lizenz](https://img.shields.io/badge/Lizenz-GPL--2.0--or--later-2ea44f?style=flat-square)](https://www.gnu.org/licenses/gpl-2.0.html)

<p align="center">
  <img src="./screenshot.png" width="360" alt="PS Events – calendars, venues, and tickets">
</p>

**From the first date to the guest list — right inside WordPress and ClassicPress.**

Plan a club event, organize a workshop with limited places, or publish the
program for your entire website network. PS Events brings event pages,
calendars, and registrations together. You can get started for free and add
features such as payments, reminders, or a weekly calendar when you need them.

[Features](#what-you-can-do-with-ps-events) ·
[Calendars & shortcodes](#your-program-on-your-website) ·
[Multisite](#one-network-one-shared-calendar) ·
[Quick start](#quick-start) ·
[German user guide](./handbuch/README.md)

## What you can do with PS Events

| What you want to do | How PS Events helps |
| --- | --- |
| **Announce a meetup or club event** | Publish a dedicated event page with a description, venue, and date. Guests can RSVP, decline, or choose “maybe.” |
| **Plan a festival or a course series** | Add multiple time slots to one event or define a series, for example every Monday and Wednesday until the course ends. |
| **Organize a workshop with limited places** | Set a capacity limit and registration deadline, and ask custom questions about equipment or experience, for example. Export the guest list as a CSV file. |
| **Offer a paid event** | Set a price. Depending on your configuration, you can use PayPal, manual payments, or a PS eCommerce integration. |
| **Bring together events from multiple locations** | Each website manages its own events. With the Multisite Post Indexer, you can display them in a shared calendar. |

### Plan dates without creating separate events

For a weekend with morning and evening sessions, add multiple time slots to
the same event. For a recurring course, define a date range and a recurrence
rule instead. A weekly series can specify multiple weekdays, a start time, and
the duration. Events without a specific start or end time are also supported.

<p align="center">
  <img src="./handbuch/bilder/veranstaltung-editor.png" width="260" alt="Event details with venue, date, time, and event type">
  &nbsp;
  <img src="./handbuch/bilder/wochenserie.png" width="250" alt="Weekly series with selected weekdays, start time, and duration">
</p>

*Screenshots from the MarketPress demo: single event and weekly series.
The editor uses native date and time fields without jQuery UI.*

### Registrations, guest list, and payments

In the admin area, you can view responses by status and export attendees as a
CSV file. You do not need a payment provider for a free event.

Under **Events → Settings → Extensions**, you can customize the process:

- **Registration:** Limit attendance, close registration before the event, or
  ask for additional information. With the appropriate extension, guests can
  also RSVP by email address instead of using a website account.
- **Communication:** Send confirmations, notify organizers about new
  registrations, and let guests know about changes or cancellations.
- **Pricing and payment:** Offer multiple prices or provide bank transfer
  details. For manual payments, PS Events can display an EPC QR code in
  supported cases, such as a positive EUR amount and a valid IBAN.
- **No registration required:** Use the public announcements extension to
  publish events without RSVP.

## Place events with Upfront

When Upfront is active, the **Plugins** tab offers **Event list** and
**Event calendar** elements. Drag them into your layout and optionally select
an event category.

Choose the number of upcoming events and the lookahead period for the list.
Show or hide month navigation for the calendar. Both elements follow the normal
layout grid. Their previews show event dates without clickable registration
or payment controls. Events and registrations remain managed by
PS Events. Existing shortcodes continue to work unchanged.

Under **Appearance**, choose **Default**, **Light**, **Dark**, or your own preset.
Edit its colors, typography, borders, corners, and preset CSS there. Dedicated
selectors cover cards, titles, dates, calendar cells, weekdays, entries, hover
details, and navigation.
The calendar preview retains the native appearance and hover details while
disabling link destinations.

## Your program on your website

Every published event has its own page. By default, the archive is available
at `/events/`. Shortcodes let you add the program to existing pages without
writing a template:

| What to display | Example |
| --- | --- |
| A calendar with navigation | `[eab_calendar navigation="1"]` |
| A list of up to ten workshops | `[eab_archive category="workshop" limit="10"]` |
| A specific event, for example on a course page | `[eab_single id="123"]` |
| Past events, for a recap | `[eab_expired]` |

![Calendar shortcode in the admin area, with options for date range, categories, and network output](./handbuch/bilder/kalender-shortcode.png)

*Under **Events → Shortcodes**, you can find the available arguments and see
which filters are suitable for your program page.*

Optional extensions provide additional views: a weekly calendar with a
configurable time grid, a countdown, a calendar view for a single event series,
or maps with **PS Google Maps**. Guests can add events to their own calendars
using an iCalendar export or a Google Calendar button.

### Manage events together

With **PS Community**, you can link events to groups and display them in user
profiles. For teams that should not work in the dashboard, enable the frontend
editor extension and embed it on a page with `[eab_event_editor]`. Editing
permissions depend on user capabilities.

## One network, one shared calendar

In a multisite installation, you can activate PS Events on individual sites
or centrally. **Events and bookings are stored separately on each site.** For
example, each location can manage its own course program while a central site
brings together events from multiple locations.

The shared view requires the **Multisite Post Indexer** plugin. The network
query and network widget are only available with this plugin; network
activation of PS Events alone is not enough.

```text
[eab_calendar network="1"]
```

See the [German user guide section on setting up network features](./handbuch/README.md#multisite-und-netzwerkfunktionen).

## Quick start

1. **Activate PS Events** and choose a permalink structure other than
   “Plain” under **Settings → Permalinks**.
2. Go to **Events → Add Event**, create a free test event with a venue, start
   and end times, and publish it.
3. Open the event page or the archive at `/events/` and try registering. If
   you changed the archive slug, use your chosen path.
4. In the editor, check **Event RSVPs** to confirm that the response arrived.

The [German user guide](./handbuch/README.md) covers setup, registrations,
shortcodes, payments, and multisite. Some extensions require additional
PSOURCE plugins, credentials, or external services.
