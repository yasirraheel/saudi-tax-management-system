# Mizan Android App

The Android companion for the Mizan Saudi Accounting and VAT web app. It talks
to the Laravel API in the same repository (`routes/api.php`, Sanctum tokens),
so everything a company user or the platform admin can do on the web portal
can be done here too: dashboard, invoices, bills, credit notes, vendor credits,
quotes, delivery challans, payments, items, contacts, taxes, expenses, banking
(categorize, match, reconcile, CSV import), accounting (chart, ledger,
journals, trial balance), the ZATCA VAT return, all 14 reports, recurring
profiles, company users, subscription, Fatoora onboarding and document sending,
plus the full platform admin (tenants, users, plans, site content, settings).

Company sign-in and platform admin sign-in are separate on the login screen,
exactly like the two web areas.

## Build

1. Open this `android-app` folder in Android Studio (JDK 17, Android SDK 34).
2. Let Gradle sync, then Run on an emulator or a phone.
3. The login screen has a Server URL field. The default is
   `http://192.168.100.85:8000/api/`, the owner's PC on the local Wi-Fi, for
   testing on a real phone connected to the same network (the Laravel server
   must be started with `php artisan serve --host=0.0.0.0 --port=8000`).
   For the Android emulator instead, use `http://10.0.2.2:8000/api/`.

Demo logins (after seeding): company `ahmed@alnoor.sa`, admin
`admin@mizan.sa`, password `password` for both.

## Color palette rule (locked, same as the web app)

Every color in the app lives in ONE file:
`app/src/main/java/com/shahabtech/mizan/theme/Palette.kt`
(the locked Mizan palette from `PALETTE.md`: green #04E762, gold #F5B700,
blue #00A1E4, magenta #DC0073, lime #89FC00, plus the allowed shades, in light
and dark variants). No other Kotlin file may declare a color value. Change a
color in the palette and the whole app follows.

On top of that, the Appearance screen inside the app lets the user override
the five brand colors at runtime; the override is stored on the device and fed
back into the same palette, so one change recolors the entire app at once.
Reset on that screen restores the locked palette.

Action colors keep their web meanings: blue = edit/view/primary,
green = confirm/save/positive, magenta = delete/danger. All dialogs,
dropdowns, toasts and the bottom bar are custom components in
`ui/components/Components.kt` and `nav/MizanRoot.kt`, styled only from the
palette.

## Languages

English and Arabic. Switching language in Appearance flips the whole layout
to RTL, same as the web app. Interface strings live in
`res/values/strings.xml` and `res/values-ar/strings.xml`.
