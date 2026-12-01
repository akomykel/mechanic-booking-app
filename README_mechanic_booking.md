# 🔧 Mechanic Booking App (Laravel + MySQL)

A web app where **clients** request a mechanic, **mechanics** manage the requests
assigned to them, and **admins** manage users and bookings.

* Framework: PHP Laravel (11/12) · Database: MySQL · UI: Bootstrap 5 (loaded from CDN, so you need internet in the browser)

> ⚠️ **Why is there no `vendor` folder?**
> Laravel's core files (about 50 MB) are downloaded by a tool called **Composer**.
> This zip contains all the *app-specific* code (`app-files/`) and a script
> (`setup.bat`) that downloads a fresh Laravel and drops the app code into it.

---

## 🧪 Test accounts & quick test guide

**These accounts are created automatically every time you run `php artisan migrate`** (also `migrate:fresh` / `migrate:refresh`), so after you wipe the data they are back - no `--seed` needed. **Password for all: `password`**

| User type | Email | Name | Address (Street, Barangay, City, Province) | Vehicle |
|-----------|-------|------|--------------------------------------------|---------|
| **Super Admin** | `superadmin@example.com` | Super Admin | Admin Office, Poblacion District, Davao City, Davao del Sur | - |
| **Admin** | `admin@example.com` | Regular Admin | Admin Office, Poblacion District, Davao City, Davao del Sur | - |
| **Mechanic** | `mechanic@example.com` | Juan Dela Cruz | 12 Mechanic Lane, **Talomo**, Davao City | - |
| **Mechanic** | `mechanic2@example.com` | Pedro Reyes | 8 Garage Road, **Toril**, Davao City | - |
| **Client** | `client@example.com` | Maria Santos | 34 Client Street, **Buhangin**, Davao City | 2018 Toyota Vios (ABC1234) |
| **Client** | `client2@example.com` | Ana Garcia | 56 Rizal Street, **Talomo**, Davao City | 2019 Toyota Fortuner (DEF5678) |
| **Client** | `client3@example.com` | Jose Ramos | 21 Mabini Street, **Toril**, Davao City | 2015 Mitsubishi L300 (GHI9012) |
| **Client** | `client4@example.com` | Rosa Villanueva | 77 Colon Street, **Sambag**, **Cebu City, Cebu** | 2021 Honda Click 125 (JKL3456) |
| **Client** | `client5@example.com` | Luis Mendoza | 90 Bonifacio Street, **Talomo**, Davao City | 2017 Honda Jazz (MNO7890) |

* One account for each of the 4 user types, plus extra mechanics and clients in different places so the *nearest-first*, *route*, *queue*, *schedule* and *day-off* features can be tried straight away.
* The map locations of these accounts are **approximate sample coordinates**, so maps and distances work without looking addresses up. (Accounts you register yourself are located from their address - see Update #6.)
* **Before going live:** delete these accounts or change their passwords, and put `SEED_DEFAULT_ACCOUNTS=false` in `.env` so they are not re-created on a live database.
* Changed a test account and want it back the way it was? `php artisan accounts:reset` (add `--permissions` to also restore the default access of the 4 built-in user types).

### Quick test guide

**1. Log in as each type and compare the menus** - Super Admin (User Types, User Management, Booking Management), Admin (User Management, Booking Management), Mechanic (Job Requests, My Days Off), Client (My Vehicles, Booking Request Form, My Requests). Each has a 🔔 Notifications link.

**2. Open requests, nearest first, priority and Accept**
1. Log in as `client2@example.com` → **Booking Request Form**: leave the mechanic on *Any available mechanic*, set the priority to **Urgent**, submit. Repeat as `client3@` (Normal), `client@` (Normal), `client4@` (Low) and `client5@` (High).
2. Log in as `mechanic@example.com` (Juan, Talomo) → **Job Requests → Open Requests**: the map shows all pins; the list is nearest first - Ana and Luis (Talomo, under 1 km), then Jose (Toril, ~6 km), Maria (Buhangin, ~10 km), and Rosa (Cebu) last. Try the *Best fit for my route* and *Highest priority* buttons.
3. Log in as `mechanic2@example.com` (Pedro, Toril): the order is different - Jose (Toril) comes first.
4. As Juan, click **Accept** on Ana's request (or open **Details** and use ACCEPT).

**3. Route, batch, schedule and clashes**
1. As Juan also accept **Luis's** request. Open **My Route**: Ana and Luis are close together, so they form one **batch**; Maria/Jose, if accepted, are further stops.
2. Use **Schedule batch** (a day, a start time, e.g. 60 min each): the two jobs are placed back-to-back. Log in as `client2@` - the 🔔 shows the schedule.
3. On Details of another accepted job pick the same day: the times already used are greyed out ("not available"). Try an overnight job such as **11:00 PM → 2:00 AM (next day)** - it shows the 🌙 graveyard badge.
4. In **Fee / payment** add a service fee and a night surcharge; the client sees the total and gets a notification.

**4. Days off on the client's calendar**
1. As Juan open **My Days Off**: tick *Sunday* and add a specific day next week.
2. As `client5@` open the **Booking Request Form** and choose *Juan Dela Cruz*: the calendar greys out those days and they can't be selected. Switch to *Pedro Reyes* or *Any available mechanic*: the greyed-out days change/disappear.

**5. Queue number and changing mechanic**
1. As `client3@` submit a request choosing *Juan Dela Cruz* - the message tells you your place in his order. Open the request's **Details**: switch to Pedro, or open it to all mechanics.

**6. Completing and rating**
1. As Juan set an accepted job to **In progress**, then **Completed**. As that client open the request and **Rate mechanic**. The rating shows on Juan's dashboard and in the mechanic lists.

**7. Admin and Super Admin**
1. As `admin@example.com` open **User Management**: only mechanics and clients are listed (admins are protected). Delete a test client, then restore them from the **Deleted** tab.
2. As `superadmin@example.com` open **User Types → Add**: create e.g. *Dispatcher*, tick *View ALL bookings* and *Edit any booking*, create a user of that type in User Management and log in as them to see only what you ticked.

---

## 🆕 Update #9 - A modern look that works properly on phones

**Was it responsive?** Only partly. It had the phone-viewport setting, a menu that collapsed and Bootstrap's grid, so forms and cards stacked. But the booking list has up to **19 columns**, which on a phone just scrolled sideways, and everything was stock Bootstrap styling. Both are fixed:

* **New layout:** a dark **sidebar menu with icons** (it slides in from the left on phones with a ☰ button), a slim top bar with the page title, the 🔔 notifications bell with an unread count, and your name/role with a log-out button at the bottom of the menu. The menu only shows what your user type may use.
* **Dark mode:** a 🌙 button in the top bar switches between light and dark. It remembers your choice (and follows your device's setting the first time).
* **Dashboard:** a welcome banner (with the mechanic's rating), **stat tiles with icons**, and **quick-action tiles**.
* **Login / Register:** a modern split-screen page (a branded panel on desktop, a clean single column on phones). Registration is grouped into cards: about you, address, vehicle.
* **Look and feel:** rounded cards with soft shadows, pill-style tabs that scroll sideways on small screens, cleaner tables, softer badges and alerts, the *Inter* font and *Bootstrap Icons*, larger touch-friendly buttons and fields on phones.
* **Tables become cards on phones:** below 768 px every list (bookings, My Route, users, user types, vehicles) turns each row into a card with labelled lines and the action buttons underneath - no sideways scrolling. On tablets and desktops they remain tables.

**Upgrading:** no database changes. Copy the new files over your project (this adds `public/css/app.css` and `public/js/app.js`), then run `php artisan optimize:clear` and press **Ctrl + F5** in the browser so it loads the new styles:

```
xcopy /E /Y /I C:\path\to\mechanic-booking-app\app-files\* .
php artisan optimize:clear
```

**Change the colours:** open `public/css/app.css` - the brand colour is set once at the top (`--brand`, `--brand-600`, `--brand-rgb`, `--brand-50`).

**Check it on a phone size:** in Chrome/Edge press **F12**, then **Ctrl + Shift + M** (device toolbar) and pick a phone. To try your real phone on the same Wi-Fi: `php artisan serve --host=0.0.0.0`, then open `http://YOUR-PC-IP:8000` on the phone (allow it through the Windows firewall). Note: browsers only allow the "Use my current location" button on `localhost` or HTTPS, so that one button won't work over a plain `http://` address - the pin on the map and the address lookup still do.

**Good to know**
* The fonts, icons and Bootstrap come from the internet (CDN), like the maps - the browser needs a connection.
* I can't open a browser in my environment, so I couldn't view the result myself. Please look at the main pages on a desktop-sized and a phone-sized window; if something looks off, send me a screenshot and I'll fix it.
* This is a responsive website, not a native mobile app. Making it installable on a phone's home screen (a PWA) is a possible next step.

---

## 🆕 Update #8 - Days off are deleted for good, and default accounts after every migrate

### Days off: real delete
* **Removing a day off now deletes it permanently.** Days off are a *setting* - nothing else (bookings, schedules, notifications) points to them - so keeping deleted ones had no use and no restore screen anyway. There is no conflict or data risk in deleting them.
* Everything else (users, bookings, vehicles, user types) is **still soft-deleted** with a Deleted tab and Restore, because other records refer to them and booking history must stay intact.
* The upgrade migration first **purges days off that were "removed" before** - otherwise they would have reappeared as active days off.

### Default accounts after every migrate
* A migration now creates the built-in user types and the **test accounts above** each time you run `php artisan migrate`, `migrate:fresh` or `migrate:refresh` - so wiping the database no longer leaves you without a login.
* It only creates what is **missing** (a default account you deleted is restored); it **never overwrites** an account that already exists, so your changed passwords are safe. Use `php artisan accounts:reset` to deliberately put them back.
* `php artisan db:seed` does the same thing manually.
* Upgrading an existing system adds the extra test accounts that are missing (`mechanic2@`, `client2@` ... `client5@`). If you don't want that, put `SEED_DEFAULT_ACCOUNTS=false` in `.env` **before** migrating.

### Upgrading from the previous version
Copy the new files over your project and update the database. In Command Prompt, go into your `mechanic-booking` folder and run (replace `C:\path\to\` with where you extracted the new zip):

```
xcopy /E /Y /I C:\path\to\mechanic-booking-app\app-files\* .
php artisan migrate
php artisan optimize:clear
```

---

## 🆕 Update #7 - Open 24 hours, night surcharge, preferred date, and days off

### Open 24 hours (graveyard shifts)
* There are no fixed working hours: a mechanic can be scheduled **any time, 24 hours a day** (start times from 12:00 AM to 11:30 PM, in 30-minute steps).
* A job may **run past midnight**: choose an end time that is earlier than the start (the picker shows it as e.g. *2:00 AM (next day)*), up to **12 hours** per job. Overnight jobs clash correctly with jobs on the neighbouring days.
* Jobs that touch **graveyard hours** (10:00 PM - 5:00 AM by default) get a **🌙 graveyard** badge, and the mechanic is reminded about a night surcharge. Change the hours with `GRAVEYARD_FROM=22:00` / `GRAVEYARD_TO=05:00` in `.env`.

### Fee / payment, with a night surcharge
* On an accepted or in-progress job the mechanic sees a **Fee / payment** box (job Details page): **Service fee**, **Night surcharge** and an optional **note** (e.g. "parts not included"). The client sees `₱1,800.00 (₱1,500.00 + ₱300.00 night surcharge)` on the request page and in their list, and is **notified whenever the fee is set, changed or removed**.
* The fee can be adjusted until the job is **Completed**.
* If the chosen time is in graveyard hours the box says so, and the client is told "a night surcharge may apply" when the schedule is set. Change the currency symbol with `CURRENCY_SYMBOL=₱` in `.env`.
* This **records the agreed amount only** - the app does not collect payment.
* New permission **"Set or adjust the fee of jobs assigned to them"** (ticked for Mechanics by default).

### Preferred date & time on the request, and days off
* The booking form now has a **Preferred date** (a full calendar) and an optional **Preferred time**. It is only what the client would like; the mechanic confirms the final day and time. The mechanic sees it in the lists and on the Details page. The client can change it while the request is Pending (Details page).
* **Days off:** a mechanic opens **My Days Off** and ticks a weekday that is off **every week** (e.g. every Sunday), and/or adds a **specific day or a range** (e.g. a vacation) with an optional reason.
* **On the client's calendar those days are greyed out** and cannot be selected - the client still sees the whole calendar. When the client chooses a different mechanic, the greyed-out days change to that mechanic's days off. The server checks again when the request is saved.
* A mechanic cannot be scheduled on a day off, and **cannot accept a request whose preferred date is their day off** (the Accept button is disabled and marked "Your day off").
* A day off cannot be added while the mechanic still has a **scheduled job** on it - reschedule that job first. Clients with a **pending request for that mechanic on that date are notified** so they can pick another date or switch mechanic.
* Removing a day off deletes it (changed in Update #8: it is permanent - just add the day again if you need it).
* New permission **"Set their own days off"** (ticked for Mechanics by default).

### Good to know
* If the client picks **"Any available mechanic"**, no days are greyed out (it depends on who accepts) - but a mechanic who is off that day can't accept it.
* A day off applies to the **day the job starts**; an overnight job that starts the evening before a day off is allowed.
* The calendar uses a small free library from the internet; if it can't load, a normal date box is shown and days off are still enforced when saving.

### Upgrading from the previous version
Copy the new files over your project and update the database. In Command Prompt, go into your `mechanic-booking` folder and run (replace `C:\path\to\` with where you extracted the new zip):

```
xcopy /E /Y /I C:\path\to\mechanic-booking-app\app-files\* .
php artisan migrate
php artisan optimize:clear
```
`migrate` adds the fee and preferred-date columns, the days-off table and the two new Mechanic permissions. Nothing is deleted.

### How to try it
1. Log in as `mechanic@example.com` → **My Days Off**: tick *Sunday* and add a specific day next week.
2. Log in as a client → **Booking Request Form**, choose *Sample Mechanic*: the calendar greys out those days. Switch to *Any available mechanic*: nothing is greyed. Pick a date and a time such as 11:30 PM - the form shows the 🌙 reminder.
3. As the mechanic, accept the request and set a time like **11:00 PM → 2:00 AM (next day)**. Try overlapping it with another job: that time is greyed out. Then open **Fee / payment**, add a service fee and a night surcharge.
4. As the client, open the request: you see the schedule, the 🌙 badge, the fee with the surcharge, and a 🔔 notification.

---

## 🆕 Update #6 - Maps with road distance, and no double-booking

### Maps (road routes, distance and driving time)
* **Open Requests** shows a **map of all open requests** (pins coloured by priority, your own jobs in grey). Click a pin for the details and a link to accept.
* A request's **Details** page has a **Map & road distance** card: the road route from the mechanic to the client with the **road distance and driving time**.
* **My Route** has a map of your stops in order (H = your address, then 1, 2, 3 ...) with the road route through them, the total distance/time and each leg.
* **Profile / Settings** has a map where you **click or drag the red pin** to set your exact location.
* **Locations are found automatically** from the 4-part address when someone registers, when an admin creates a user, and whenever an address is changed. Existing users: run this once (needs internet, takes ~1-2 seconds per user):

```
php artisan users:geocode
```
  (Add `--force` to redo everybody.) Only street- or barangay-level matches are saved automatically; a city-only guess is never saved, because it would make every neighbour look "0 km" away - such users can drag their pin on the Profile page.

**Which map service?** By default the app uses **OpenStreetMap** (free, no account): road routes and driving time **without live traffic**.
For **Google Maps with live traffic**, add these lines to `.env`, then run `php artisan optimize:clear`:

```
MAPS_PROVIDER=google
GOOGLE_MAPS_API_KEY=your-key-here
```
I can't create a Google key for you. You make it in the Google Cloud Console: create a project → enable **Maps JavaScript API**, **Directions API** and **Geocoding API** → create an API key (Google requires a billing account; there is a monthly free credit) → restrict the key to your website address. If `MAPS_PROVIDER=google` is set without a key the app quietly keeps using OpenStreetMap. Optional `.env` settings: `MAPS_COUNTRY_CODE=ph`, `MAPS_COUNTRY_NAME=Philippines`, `MAPS_CENTER_LAT` / `MAPS_CENTER_LNG`.

**Good to know**
* The lists still sort by **straight-line** distance between saved locations (fast, and works for any number of requests). Road distance and driving time are shown on the maps and Details page - asking a routing service for every request in every list would be slow (and cost money with Google).
* The free OpenStreetMap services (map tiles, routing, address search) are meant for light use. That is fine for development and a small business; for heavy use consider Google or hosting your own.
* Maps need an internet connection in the browser. If a map can't load, the page still works and shows a message.

### No double-booking
* When a mechanic sets a time, the **From / Until** boxes are **drop-downs in 30-minute steps** and the times they are **already busy are greyed out** ("not available"). Picking a day also lists what is already booked that day.
* Times that have **already passed today** are greyed out too.
* The server checks again when you press Save, so a clash can never get through - the error names the job it clashes with.
* A job blocks time while it is **Accepted or In Progress**. Completed and cancelled jobs free their time. Editing a job's own schedule never clashes with its old time.
* **Until is now required** (so the app always knows how long a job takes). Old jobs that only had a start time are treated as 1 hour.
* **Schedule batch** now lines the batch up **back-to-back**: choose the day, the first start time and the minutes per job (30-120); job 1 starts then, job 2 right after it ends, and so on, in My Route order. It is all-or-nothing: if any job would clash with another appointment (or run past midnight), nothing is changed and the message says which one.
* "Conflicts with the mechanic's schedule" means *other appointments*. Mechanics are open 24 hours and can set days off - see Update #7.

### Set your time zone
So "that time has already passed" is judged by your local clock, add this to `.env` (Philippines shown) and run `php artisan optimize:clear`:

```
APP_TIMEZONE=Asia/Manila
```

### Upgrading from the previous version
No database changes this time - nothing to migrate. In Command Prompt, go into your `mechanic-booking` folder and run (replace `C:\path\to\` with where you extracted the new zip):

```
xcopy /E /Y /I C:\path\to\mechanic-booking-app\app-files\* .
php artisan optimize:clear
php artisan users:geocode
```
Then add `APP_TIMEZONE=Asia/Manila` to `.env` and run `php artisan optimize:clear` once more.

### How to try it
1. Run `php artisan users:geocode`, log in as `mechanic@example.com` and open **Job Requests → Open Requests**: the map shows the open requests; click a pin.
2. Open a request's **Details**: the map shows the road route, distance and driving time. Accept it, then set a time on the same page.
3. Accept a second request and try to give it a time that overlaps the first: that time is greyed out, and if you somehow submit it anyway you get an error naming the clashing job.
4. Open **My Route** and use **Schedule batch**: the jobs are placed one after another.

---

## 🆕 Update #5 (continued) - Route planning for mechanics, schedules for clients, notifications

You asked whether a plain queue number is the best way when the mechanic's jobs are spread across town. The answer built here: **keep first-come order only as a fallback, help the mechanic group nearby jobs, and show the client a day/time instead of a rank.**

### For the mechanic
* **Route fit on Open Requests.** Every open request now shows how close it is to the jobs you have already accepted: **On your route** (same barangay / street, or ≤ 2 km), **Same city** (≤ 10 km), or **Far from your jobs** - with the nearest job number. The Details page shows the same hint next to the ACCEPT button, so you can decide before accepting. A new sort button, **Best fit for my route**, lists the best-fitting requests first (next to *Nearest to me* and *Highest priority*).
* **My Route tab** (new). Your Accepted / In-Progress jobs in a suggested order:
  1. the job **in progress** is always first,
  2. jobs you already **scheduled**, by date and time,
  3. the rest chained **nearest-next** from the last stop (urgent jobs first).
  Example: 1st client ongoing, 2nd client nearby, 3rd client far, 4th client near the 1st and 2nd → the plan is 1st, 2nd, 4th, and only then the far 3rd.
  Each stop shows how far it is from the previous stop.
* **Batches.** Stops that are close together (≤ 2 km, e.g. same barangay) are grouped into a *batch*. One click - **Schedule batch** - schedules the whole batch *back-to-back* (see Update #6). You can also set or change each job's schedule on its own (My Route, or the job's Details page) and **clear** it.
* New permission **"Set the day and time of jobs assigned to them"** (ticked for Mechanics by default; change it under User Types).
* Dashboard shows **Need Scheduling** (accepted jobs without a day/time).

### For the client
* Instead of a rank, the request shows **"When will it be done?"** with the day and time window the mechanic set. Until then it says *Not scheduled yet* and shows the request order only as an estimate that may change (because nearby jobs are grouped).
* The list has a **Schedule** column (with "rescheduled N×" if the mechanic moved it).
* The booking form's mechanic list now shows how many active jobs each mechanic has, rather than promising a queue number.
* The client can still keep waiting, switch mechanic, or open the request to all mechanics while it is Pending.

### Fairness rules
* Urgent jobs are planned first; a job in progress is never pushed back.
* The client is **notified every time** their job is accepted, scheduled, rescheduled, cleared or its status changes - and the number of reschedules is shown to both sides.
* The client can always switch mechanic if the wait is too long.

### Notifications (new)
A **🔔 Notifications** link in the menu shows a red number of unread messages. Clients are told when their request is accepted, scheduled/rescheduled and when its status changes (e.g. *Completed - please rate*). Mechanics are told when a request is sent to them or withdrawn. Click a message to open the booking.

### Upgrading from Update #4 / #5
Nothing is deleted. In Command Prompt, go into your `mechanic-booking` folder and run (replace `C:\path\to\` with where you extracted the new zip):

```
xcopy /E /Y /I C:\path\to\mechanic-booking-app\app-files\* .
php artisan migrate
php artisan optimize:clear
```
`migrate` adds the schedule columns, the notifications table and the new Mechanic permission.

### How to try it
1. As `mechanic@example.com` (Talomo, Davao City), accept 3-4 open requests from clients living in different barangays (register a few clients at `/register`, each with a request and the mechanic left blank).
2. Open **Open Requests → Best fit for my route**: requests near jobs you already accepted rise to the top and are marked *On your route*.
3. Open **My Route**: nearby jobs are grouped into one batch. Use **Schedule batch** to line them up back-to-back.
4. Log in as one of those clients: the **🔔** shows the schedule, and the request page shows *When will it be done?*.

### Limits worth knowing
* Lists are sorted by straight-line distance between saved locations (or address matching) - see Update #6 for road distances and driving times on the maps.
* Overlapping times are now blocked - see Update #6.

---

## 🆕 Update #5 - "(inactive)" label

* Old bookings now mark users and vehicles that were removed later with **"(inactive)"** instead of "(deleted)".
  (Only the label changed. Removing is still a soft delete, and the **Deleted** tabs and **Restore** buttons work as before.)

---

## 🆕 Update #4 - Priority, queue number, 4-part address, and soft delete

### Priority level on requests
* The booking form has a new **Priority**: *Low*, *Normal* (default), *High*, *Urgent*, each with a short hint (e.g. Urgent = "vehicle can't be driven, or it is a safety issue").
* The priority is shown as a coloured badge in every list, on the Details page, and in the mechanic's **Open Requests** tab, so the mechanic can decide whether to accept.
* Open Requests can be sorted two ways with the buttons above the table: **Nearest first** (default; ties are broken by priority) or **Highest priority first** (ties are broken by distance).
* Mechanics' dashboards also show **Urgent Open** (how many urgent requests are waiting) and **In My Queue**.

### Queue number when a specific mechanic is chosen
* In the booking form, each mechanic in the dropdown shows their rating, **how many jobs are in their queue, and the number you would get** (e.g. "3 in queue (you would be #4)").
* After the client submits, they are told: *"You are #4 in Juan's queue (3 requests ahead of you)."*
* The queue number stays visible in **My Requests** (Queue # column) and on the request's **Details** page.
* **The client decides what to do next** (Details page, while the request is still *Pending*):
  * keep waiting - do nothing,
  * **switch to another mechanic** (the page shows each mechanic's queue and the number you would get), or
  * **open the request to ALL mechanics** (the first one to accept gets it).
  Once a mechanic has accepted, the mechanic can no longer be changed.
* How the queue is counted: a mechanic's queue = all their requests that are Pending (requested from them), Accepted or In Progress, in the order they were made (first come, first served). Finished and cancelled jobs are not counted. A mechanic may still choose to take an urgent request earlier - the page says so.
* This is controlled by a new permission, **"Switch their pending request to another mechanic, or open it to all mechanics"** (ticked for Clients by default).

### Address is now 4 required parts
* Everywhere an address is entered (Register, Profile, User Management) there are now four required boxes: **Street / House No., Barangay, City / Municipality, Province**. The old single address text is built from them automatically.
* Because the parts are separate, the app compares them exactly: same street → same barangay → same city → same province → different province. (Map coordinates, if both users saved them, still give the exact distance in km.)
* As people type, the Barangay / City / Province boxes suggest values other users already entered, so everybody spells places the same way (important for matching!).
* **Existing users:** if their old address had four comma-separated parts (`Street, Barangay, City, Province`) it is split automatically; everybody else is sent to **Profile / Settings** at their next click and must complete the address before they can continue.

### Soft delete - nothing is ever erased
* **Users, User Types, Vehicles and Bookings** are never removed from the database any more. "Delete" just hides the record (it gets a `deleted_at` date).
* Each list has a **Deleted** tab (User Management, User Types, My Vehicles / a client's vehicles, Bookings) with a **Restore** button. Restoring needs the same permission as deleting.
* Old bookings still show the names of users and vehicles that were deleted later, marked "(inactive)".
* Safety rules:
  * A deleted user cannot log in. A user with **active bookings** (pending/accepted/in progress) can't be deleted until those are completed or cancelled. Requests that were only *requested* from a deleted mechanic go back to "open to all mechanics".
  * A vehicle with an **active booking** can't be deleted yet.
  * A user type that is used by any user (even a deleted one) can't be deleted - set it to Inactive instead.
  * An email address or plate number of a deleted record stays reserved: the error message tells you to restore the old record instead of creating a new one.
  * If a booking's client, mechanic or vehicle was deleted, restore it first before editing that booking.

### Upgrading from Update #3
Nothing is deleted. In Command Prompt, go into your `mechanic-booking` folder and run (replace `C:\path\to\` with where you extracted the new zip):

```
xcopy /E /Y /I C:\path\to\mechanic-booking-app\app-files\* .
php artisan migrate
php artisan optimize:clear
```
`migrate` adds the soft-delete columns, the priority column, the 4 address columns (and splits old addresses where possible) and the new client permission.
Coming from an older version? Follow the Update #2 steps first-time-install style (they rebuild the database and include everything).

### How to try it
1. Register two or three clients (`/register`) with different barangays/cities and have each submit a request with different **priorities**, leaving the mechanic blank.
2. Log in as `mechanic@example.com` (Talomo, Davao City): **Job Requests → Open Requests**. Try both sort buttons, open **Details** to see the priority and distance, then **Accept**.
3. As a client, submit a request choosing **Sample Mechanic**: you'll see your queue number. Submit another and compare. Open the **Details** page and try *Open to ALL mechanics*.
4. As Admin, delete a booking, then open **Booking Management → Deleted** and **Restore** it.

---

## 🆕 Update #3 - Open requests + Accept, nearest-first, Ratings, and Access/Restrictions per user type

### Mechanics see all open requests - nearest first - and can ACCEPT
* **Job Requests** page for mechanics has two tabs: **Open Requests (nearest first)** and **My Jobs**.
* **Open Requests** lists every client request that is still waiting for a mechanic, ordered by how close the client is to the mechanic.
* **Two ways to accept** (both are there): the green **Accept** button in each row, **and** the **Details** page (full request: vehicle, plate #, problem, client address, distance) which also has an **ACCEPT** button.
* After accepting, the request becomes *Accepted*, is assigned to that mechanic, and the client's contact number is revealed. The mechanic then updates the status: Accepted → In progress → Completed (or Cancelled).
  If two mechanics click Accept at the same time, only the first one gets it; the other is told the request is no longer available.
* The **Mechanic** field on the booking form is now **optional**: leave it blank = *any mechanic can accept*; pick one = it is a *requested* mechanic and only that mechanic (and staff) sees it as open.

### How "nearest" works  *(Update #4 replaced the single address text with 4 required parts - see Update #4 above)*
Your address is a single text field, and a real map service needs an internet connection and keys, so the app does two things:
1. **Address text (always works):** it compares the mechanic's and client's address. Write addresses as **`Street, Barangay, City, Province`**, e.g. `Brgy. Talomo, Davao City, Davao del Sur`.
   Same barangay + city → *Very near*; same city → *Same city / area*; a shared word (e.g. "Davao") → *Same region/province*; otherwise → *Far / unknown*.
2. **Exact distance (optional):** in **Profile / Settings → Map location**, a user can click **Use my current location** or **Find from my address**. When *both* the mechanic and the client have saved a location, the list shows the real distance (`≈ 3.4 km`) and sorts by it. ("Find from my address" uses the free OpenStreetMap search from your browser, so it needs internet.)

Estimates from text are rough - the more consistently people write their addresses, the better the ordering.

### Ratings (new fields on the booking)
Yes, a rating needs new fields - I added them to the **bookings** table, because a rating belongs to one specific job: `rating` (1-5), `review` (optional comment) and `rated_at`.
* After a job is **Completed**, the client sees a **Rate mechanic** button (list + Details page) with 1-5 stars and an optional comment. **One rating per job**, and it can't be changed afterwards.
* A mechanic's **average rating** (from all their rated jobs) is shown on their Dashboard, in the mechanic dropdown of the booking form, in User Management, and on booking details.

### Access & Restrictions per user type
* **User Types → Add / Edit** now has an **Access & Restrictions** checklist. Tick what the type is *allowed* to do; unticked = restricted. The list of options is in `app/Support/Permissions.php`.
* The built-in types start with sensible defaults (the same access as before, plus the new Open Requests / Accept for mechanics) and you can change them. **Super Admin always has full access** and can't be restricted.
* Custom types now work properly: create e.g. "Dispatcher", tick *View ALL bookings* + *Edit any booking*, and assign users to it.
* Safety rule: someone with *User Management* can only create/edit users of types that have **no** User Management / User Types access, so nobody can create an account more powerful than their own.
* Menus, buttons and pages all follow these permissions (a page you can't use gives a 403).

### Upgrading from Update #2
Nothing is deleted this time. In Command Prompt, go into your `mechanic-booking` folder and run (replace `C:\path\to\` with where you extracted the new zip):

```
del /Q app\Http\Middleware\RoleMiddleware.php
xcopy /E /Y /I C:\path\to\mechanic-booking-app\app-files\* .
php artisan migrate
php artisan optimize:clear
```
`migrate` adds the new columns/table and gives the 4 built-in types their default permissions. Existing bookings keep their mechanic.
Coming from Update #1 or the original version instead? Follow the **Update #2** upgrade steps below (they rebuild the database and include everything in this update).

### How to try the nearest-first list
1. Log in as `mechanic@example.com` and open **Profile / Settings** - the sample address is *Brgy. Talomo, Davao City, Davao del Sur*.
2. Register 2-3 clients at `/register` with different addresses (one in *Talomo, Davao City*, one in *Buhangin, Davao City*, one in *Cebu City*), and have each submit a booking request with the **Mechanic** left blank.
3. As the mechanic, open **Job Requests → Open Requests**: the Talomo client is first, then the other Davao City client, then Cebu. Click **Accept** (or **Details → ACCEPT**).
4. Set the job to *Completed*, log in as that client and click **Rate mechanic**.

---

## 🆕 Update #2 - User Types, Status, and one merged Booking form

### User Types (new table + CRUD)
* New **User Types** menu (**Super Admin only**): add, edit, delete user types. Fields: Name, Description, Status.
* Users now point to a user type (`users.user_type_id`) instead of a fixed role column.
* The 4 built-in types (Super Admin, Admin, Mechanic, Client) have built-in access rules, so they **cannot be deleted** (you can set them Inactive, except Super Admin). Their code (e.g. `client`) is locked.
* **Custom types** you add start with no access (Dashboard + Profile only). Tick what they may do in **User Types → Edit** (see Update #3).
* A type that still has users cannot be deleted. (Deleting is a soft delete since Update #4 - see the Deleted tab.)

### Status field
* **Users** and **User Types** now have a Status: **Active / Inactive**.
  An Inactive user - or any user whose type is Inactive - cannot log in, and is logged out on their next click.
  You cannot deactivate or demote your own account.
* **Bookings** already had a Status (Pending → Accepted → In Progress → Completed / Cancelled), so I kept that rather than adding a duplicate field.

### One booking form, one table
* Booking Management and the Booking Request Form now use **the same table (`bookings`), the same controller and the same form**.
* **Created By:** every booking stores the id of the logged-in user who created it (`bookings.created_by`). It is shown in the booking list, and is never changed when someone edits the booking later.
* How each role uses the one form:
  * **Client** - Client is fixed to themselves; picks mechanic + one of their vehicles + problem; status is set to *Pending*.
  * **Admin / Super Admin** - picks any client (the vehicle list follows the chosen client), and can also set the status.
  * **Mechanic** - sees only bookings assigned to them and updates their status.

### ⚠️ Upgrading from an earlier version
Several tables changed, so the database must be rebuilt (**this deletes all existing data** - fine while developing).
In Command Prompt, go into your `mechanic-booking` folder and run these (replace `C:\path\to\` with where you extracted the new zip):

```
del /Q database\migrations\2025_*.php
del /Q app\Http\Controllers\MechanicBookingController.php
del /Q app\Http\Controllers\ClientBookingController.php
rmdir /S /Q resources\views\mechanic
rmdir /S /Q resources\views\client
del /Q resources\views\bookings\_form.blade.php resources\views\bookings\create.blade.php resources\views\bookings\edit.blade.php
xcopy /E /Y /I C:\path\to\mechanic-booking-app\app-files\* .
php artisan migrate:fresh
php artisan optimize:clear
```
New installs don't need any of this - just follow the steps below.

---

## 🆕 Update #1 - Vehicles

* **Client registration now includes the vehicle:** Vehicle Type, Year, Make, Model and Plate #.
  These fields appear **only for clients** (on `/register`, and in User Management when the selected role is *Client*).
* **Clients can add more vehicles** any time under **My Vehicles** (add / edit / delete). Admins and the Super Admin can do the same for a client via **User Management → Vehicles**.
* **Booking Request Form:** the *Vehicle* and *Plate #* typing fields are gone. The client simply picks one of their registered vehicles, and the plate # follows from it. Booking Management and the Mechanic's list show the vehicle and plate # taken from the registered vehicle.
* Plate numbers must be unique. (Deleting is a soft delete since Update #4, so booking history is always kept.)

### ⚠️ Already installed an earlier version?
See the upgrade steps in **Update #2** above.

New installs don't need any of this - just follow the steps below.

---

## What's in this zip

```
mechanic-booking-app/
├── README.md        <- this guide
├── setup.bat        <- automatic setup (Windows)
└── app-files/       <- the app code (models, controllers, views, migrations...)
```

---

## Part 1 - One-time installs (skip what you already have)

### 1. XAMPP with PHP 8.2 or newer
Laravel 11/12 needs **PHP 8.2+**. Open XAMPP Control Panel → *Shell* and type `php -v`.
If it is lower than 8.2, download a newer XAMPP from https://www.apachefriends.org.

**Add PHP to your PATH** (so `php` works in any terminal):
1. Press Windows key → search *"Edit the system environment variables"*
2. *Environment Variables* → under *System variables* select **Path** → *Edit* → *New*
3. Add `C:\xampp\php` → OK on all windows
4. Open a **new** Command Prompt and run `php -v` to confirm.

### 2. Composer
Download and run the installer from https://getcomposer.org/download/ (Composer-Setup.exe).
It will detect `C:\xampp\php\php.exe`. Afterwards run `composer -V` in a new Command Prompt.

### 3. Enable required PHP extensions
Open `C:\xampp\php\php.ini` and make sure these lines do **not** start with `;`
(remove the `;` if they do), then restart Apache:

```
extension=fileinfo
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=zip
extension=curl
```

---

## Part 2 - Install the app

### 4. Extract and run the setup script
1. Extract this zip anywhere, e.g. `C:\xampp\htdocs\` (any folder works - see note below).
2. Double-click **`setup.bat`**.
   It creates a `mechanic-booking` folder containing the full Laravel project with the app code.

<details>
<summary>Prefer to do it manually instead of setup.bat?</summary>

Open Command Prompt in the extracted folder and run:

```
composer create-project laravel/laravel mechanic-booking
xcopy /E /Y /I app-files\* mechanic-booking\
```
</details>

### 5. Create the database
1. Open the XAMPP Control Panel and **Start** both **Apache** and **MySQL**.
2. Go to http://localhost/phpmyadmin
3. Click **New**, name the database `mechanic_booking`, collation `utf8mb4_unicode_ci`, click **Create**.

### 6. Configure the `.env` file
Open `mechanic-booking\.env` in a text editor (Notepad, VS Code...) and find the database section.
Replace it so it looks like this (XAMPP's default MySQL user is `root` with **no password**):

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mechanic_booking
DB_USERNAME=root
DB_PASSWORD=
```

Also, in the same file, set your time zone so dates and times follow your local clock (Philippines shown):

```
APP_TIMEZONE=Asia/Manila
```

> In newer Laravel versions these lines may be commented out with `#`, and `DB_CONNECTION` may say `sqlite`.
> Remove the `#` and change it to the values above. **Save the file.**

### 7. Create the tables (migrate) and sample users
Open Command Prompt **inside the `mechanic-booking` folder**
(tip: in File Explorer, click the address bar, type `cmd`, press Enter) and run:

```
php artisan migrate
```

* `migrate` creates the tables (`users`, `bookings`, `sessions`, ...) in MySQL.
* The migration also creates the 4 built-in user types and the **test accounts listed at the top of this README** (`superadmin@example.com`, `admin@example.com`, `mechanic@example.com`, `client@example.com` ... all with password `password`). `--seed` is no longer needed.

If Laravel asks *"Would you like to create it?"* or *"database does not exist"*, double-check Step 5 and Step 6.

### 8. Run the app
```
php artisan serve
```
Open **http://127.0.0.1:8000** in your browser. Press `Ctrl + C` in the terminal to stop the server.

> You do **not** need to place the project in `htdocs` - `php artisan serve` has its own web server.
> Apache only needs to be running if you want to use phpMyAdmin; MySQL must always be running.

---

## Sample accounts

See **🧪 Test accounts & quick test guide** at the top of this README. All passwords are `password`. They are re-created automatically by every `php artisan migrate`.

## Who can access what

The table shows the **default** access. You can change it for every type except Super Admin under **User Types → Edit**.

| Feature                          | Super Admin | Admin | Mechanic | Client |
|----------------------------------|:-----------:|:-----:|:--------:|:------:|
| Profile Management / Settings    | ✅ | ✅ | ✅ | ✅ |
| User Types (CRUD + access)       | ✅ | ❌ | ❌ | ❌ |
| User Management                  | ✅ (all types) | ✅ (non-privileged types) | ❌ | ❌ |
| Vehicles                         | ✅ (any user, via User Management) | ✅ (same) | ❌ | ✅ (own - "My Vehicles") |
| See all bookings                 | ✅ | ✅ | ❌ | ❌ |
| Open Requests (nearest first) + Accept | ✅ | ❌ | ✅ | ❌ |
| My Jobs / update status          | - | ❌ | ✅ | ❌ |
| My requests                      | - | ❌ | ❌ | ✅ |
| Booking form (create)            | ✅ (any client) | ✅ (any client) | ❌ | ✅ (for themselves) |
| Edit / delete a booking          | ✅ | ✅ | ❌ | ❌ |
| Rate the mechanic (completed job)| - | ❌ | ❌ | ✅ |
| Switch mechanic / open request to all (pending) | - | ❌ | ❌ | ✅ |
| Deleted tab + Restore (bookings)  | ✅ | ✅ | ❌ | ❌ |

Access is enforced on the server (`app/Http/Middleware/RoleMiddleware.php` + `routes/web.php`),
so typing a URL you shouldn't see gives a **403** page.

## Fields used

* **User Types:** Name, Description, Status (+ an automatic Code) and the Access & Restrictions checklist
* **User Management:** Lastname, Firstname, Address (Street, Barangay, City, Province - all required), Contact Number, User Type, Status (+ Email & Password for login; optional map Latitude/Longitude in Profile)
* **Vehicle (clients only):** Vehicle Type, Year, Make, Model, Plate #
* **Bookings (one table, one form):** Client, Mechanic (optional), Vehicle, Problem, Priority, Status, Created By (automatic = logged-in user), Accepted On (automatic), and the client's Rating (1-5), Review and Rated On.

---

## Project map (where to find things)

| What                         | File |
|------------------------------|------|
| Routes (URLs)                | `routes/web.php` |
| Permission check / inactive-user check | `app/Http/Middleware/PermissionMiddleware.php`, `ActiveUser.php` |
| Login / Register             | `app/Http/Controllers/AuthController.php` |
| User Management              | `app/Http/Controllers/UserController.php` |
| Vehicles (client / admin)    | `app/Http/Controllers/VehicleController.php`, `AdminVehicleController.php` |
| Bookings (list + the one form, all roles) | `app/Http/Controllers/BookingController.php`, `resources/views/bookings/` |
| User Types + access          | `app/Http/Controllers/UserTypeController.php`, `app/Models/UserType.php` |
| List of permissions (add new restrictions here) | `app/Support/Permissions.php` |
| Nearest-first logic          | `app/Support/Proximity.php` |
| Look & feel (colours, layout, phone view) | `public/css/app.css`, `public/js/app.js`, `resources/views/layouts/app.blade.php`, `layouts/auth.blade.php` |
| Maps (browser side) / address lookup | `public/js/mapkit.js`, `config/maps.php`, `app/Support/Geocoder.php` |
| Days off / fee / preferred-date calendar | `app/Http/Controllers/DayOffController.php`, `public/js/preferred-date.js`, `config/mechanic.php` |
| Time-clash slot picker       | `public/js/schedule-slots.js`, `app/Models/Booking.php` (`busyFor`, `conflicts`) |
| Suggested route / batches    | `app/Support/RoutePlanner.php`, `resources/views/bookings/route.blade.php` |
| Notifications (bell)         | `app/Notifications/BookingNotice.php`, `app/Http/Controllers/NotificationController.php` |
| 4-part address helper + forced completion | `app/Support/Address.php`, `app/Http/Middleware/EnsureAddressComplete.php`, `resources/views/partials/address-fields.blade.php` |
| Database tables              | `database/migrations/` |
| Sample data                  | `database/seeders/DatabaseSeeder.php` |
| Pages (HTML)                 | `resources/views/` |

## Useful commands

```
php artisan migrate:fresh          # WIPES the database and rebuilds it - the default test accounts are created again automatically
php artisan route:list             # shows every URL in the app
php artisan optimize:clear         # clears cached config/views (try this if changes don't show)
```

## Troubleshooting

| Problem | Fix |
|---------|-----|
| `php is not recognized` | Redo Step 1 (PATH), then open a *new* Command Prompt. |
| `composer is not recognized` | Install Composer (Step 2), open a *new* Command Prompt. |
| `could not find driver` | Enable `extension=pdo_mysql` in `php.ini` (Step 3). |
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL isn't running - start it in XAMPP. |
| `Unknown database 'mechanic_booking'` | Create the database (Step 5). |
| `Access denied for user 'root'` | Your MySQL has a password - put it in `DB_PASSWORD`. |
| `No application encryption key` | Run `php artisan key:generate`. |
| `Table 'sessions' doesn't exist` | Run `php artisan migrate` (Step 7). |
| `Unknown column 'vehicle_id'` / `Field 'vehicle' doesn't have a default value` | You have the old database. Run `php artisan migrate:fresh` (deletes the data; the test accounts are re-created). |
| `Unknown column 'user_type_id'` / `Column 'role'` / `Unknown column 'created_by'` | You have an older database. Follow the upgrade steps in Update #2 (`php artisan migrate:fresh`). |
| "Your account is inactive" at login | The user (or their user type) is set to Inactive. Log in as Super Admin and set it back to Active. |
| `Class "App\\Http\\Middleware\\RoleMiddleware" not found` | You have an old `routes/web.php`. Copy the new app files over the project (Update #3 upgrade steps). |
| `Unknown column 'accepted_at'` / `Table 'user_type_permissions' doesn't exist` | Run `php artisan migrate`. |
| A user type can log in but sees almost nothing | It has no permissions ticked - edit it under User Types. |
| "Find from my address" says not found | Try a shorter address (e.g. `Talomo, Davao City`) or use "Use my current location". |
| `Unknown column 'deleted_at'` / `'priority'` / `'street'` | Run `php artisan migrate` (Update #4 upgrade steps). |
| I'm sent to Profile / Settings every time | Your address is incomplete - fill in street, barangay, city and province and save. |
| "This email is already used (it may belong to a deleted account)" | Open User Management → Deleted and restore that user instead. |
| A user / vehicle can't be deleted | It still has active bookings - complete or cancel them first (see the message shown). |
| `Table 'notifications' doesn't exist` / `Unknown column 'scheduled_date'` | Run `php artisan migrate` (Update #6 upgrade steps). |
| Mechanic has no "My Route" tab / can't set a schedule | Their user type needs *View jobs assigned to them* and *Set the day and time of jobs* ticked (User Types → Edit). |
| Map shows "could not be loaded" | No internet in the browser (or, with Google, a wrong/restricted key or APIs not enabled). |
| A user has no pin on the map | Run `php artisan users:geocode`, or let them drag their pin in Profile / Settings. |
| "That time has already passed" at the wrong hour | Set `APP_TIMEZONE=Asia/Manila` in `.env`, then `php artisan optimize:clear`. |
| `Unknown column 'preferred_date'` / `Table 'mechanic_days_off' doesn't exist` | Run `php artisan migrate` (Update #7 upgrade steps). |
| No "My Days Off" menu / can't set a fee | The user type needs *Set their own days off* / *Set or adjust the fee* ticked (User Types → Edit). |
| The app still looks old / unstyled after the update | Check that `public/css/app.css` exists in your project, run `php artisan optimize:clear` and press Ctrl + F5. |
| Page looks unstyled | Bootstrap loads from a CDN - check your internet connection. |
| Edited `.env` but nothing changed | Run `php artisan optimize:clear` and restart `php artisan serve`. |

## About the mobile app

Your spec lists "Web App and Mobile App", but all the details were for the web app, so this zip contains
the web app only (it is responsive and works in a phone browser). For a native mobile app the usual next
step is to add a token-based JSON API (Laravel Sanctum) on top of these same models and have the mobile
app call it.
