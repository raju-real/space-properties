# User Guide (Staff Training)

A step-by-step **Bangla manual** with screenshots is in `docs/manual-bn/` (`index.html`, or `user-manual-bn.pdf` to print).

Open the CRM at `http://<office-pc>/space-properties/admin`. Log in with the **username, email or Staff ID** and the password that the Admin gave you. Use the **বাংলা / English** button at the top to switch the language. On a phone, choose **Add to Home screen** to use the CRM like an app.

## Who can do what

| Role | Sees | Notes |
|---|---|---|
| Super Admin | Everything | Staff accounts, permissions, backups and restore |
| Manager | All records | Can delete and manage staff |
| Accountant | All records | Bookings, payments, commission, expenses and reports |
| Sales / Marketing / Land Executive, Property Manager | **Only records assigned to them or created by them** | Cannot delete |

The Super Admin can change module access in **System → Role Permissions**.

## Settings for the Admin

- **System → Site Information:** site name, tagline, email, mobile, WhatsApp number, Facebook page link, office address, Google Map location (paste the Google Maps embed code, a Maps link or just the address) and logo.
- **System → Website Header:** choose the default background, an image or a video for the top of the website. You can also set the title, subtitle, title colour, text colour and overlay darkness. A live preview is shown.
- **Properties → Property Types / Purposes** and **System → Dropdown Options** (lead priorities, expense categories): add, rename, re-order, or switch options on and off with the switch beside each one. An option that is already used cannot be deleted; switch it off instead.
- **Property type short code:** each property type has a short code (Flat **F**, Land **L**, Commercial **C**, House **H**). It starts the ID of every new property of that type, for example **F-00012**. Leave it blank on a new type and the first letter is used. Two types cannot share a code. Changing a code affects new properties only.
- **Lead priorities** (High, Medium, Low by default) can be renamed, given an icon, re-ordered and extended. The first one in the list is shown in red as the most urgent.
- **Quick add (+):** in the property form (Property Type, Purpose), the requirement and client forms (Property Type) and the expense form (Category), the small **+** beside the label adds a new value without leaving the form. The new value is selected straight away. If the name already exists, the existing option is selected instead. Only users with the Settings permission see the **+**.
- **Menu bar:** the button at the top left of the header collapses the left menu to icons only. Point at an icon to see its sub-menu. The CRM remembers each user's choice on every computer they use.
- **Tables** keep their table layout on every screen. When a screen is too narrow for every column, a **+** appears at the start of each row: tap it to see the hidden columns below the row.
- **Description editor:** the property description and the sale agreement information have a text editor (bold, lists, headings, links, tables).
- Every dropdown has a search box, every date field opens a calendar, and every add, edit or detail page has a **Back** button.
- **Settings → Website Content:** the text of the public website. **About Us**: title, short introduction (home page), the full About text with an editor, mission, vision and a photo; a switch shows the team (active staff names and designations) on the About page. **Numbers**: years of experience, happy clients and deals closed (the number of listed properties is counted automatically). **Why choose us**: four cards, each with an icon (a Bootstrap icon name such as `bi-shield-check`), a title and a line of text. **Testimonials**: one per line, `Name | What they did | Their words`. **Contact Us page**: the introduction and the office hours. A field left empty shows the standard text, in English or Bengali.
- **System → Data Cache:** the CRM keeps saved copies of data so pages open faster, and refreshes them by itself whenever anything is changed in the CRM. Press **Refresh all data** only if someone edited the database directly (for example in phpMyAdmin). The cache can be switched off here.

## Activity calendar and quick buttons

- The buttons beside the search box at the top give one-click access to **today's follow-ups**, the **calendar**, a **new WhatsApp requirement**, **Contact Messages** (website messages; the red number is how many are still unread), **Website** (opens the public website in a new tab) and **Quick add** (property, client, inquiry, follow-up, site visit, booking). The Quick add, language and profile menus open when you point at them with the mouse; on a phone or tablet, tap them.
- Any button that shows only an icon (edit, view, delete, print...) shows its name when you point at it.
- **Activity Calendar** shows follow-ups, site visits, bookings, sales, payments, rentals, rent, maintenance, expenses and inquiries on each date. Click a date to see everything on it, with links to open each item, or to add a follow-up or site visit on that date. Click a coloured type at the top to hide or show it.
- The **Dashboard** shows this month's mini calendar (coloured dots show which kinds of activity are on each date) and the **next 7 days** list. Click any date to open its activities.
- Staff see only their own activities. Admin, Manager and Accountant see everyone's and can pick one staff member. Access to the calendar is set in **System → Role Permissions** ("Activity Calendar").

## 1. A client sends a requirement on WhatsApp (most common task)

1. Go to **Client Requirements → Add Requirement**.
2. **Client:** choose *New client* and type the name and mobile number. If the number already exists, the CRM warns you and links the requirement to the existing client, so no duplicate is created. You can also choose *Existing client* and search for them.
3. **Requirement:** choose Buy or Rent, the property type, location(s), budget range, size and bedrooms. Paste the WhatsApp message into **Requirement / Client message**. Set the **Source** to WhatsApp.
4. **Follow-up:** set the **Next Follow-up Date & Time**, what to discuss, and the staff member responsible. A reminder appears for that person on that day.
5. Save. The requirement page then lists **matching properties**:
   - click the **WhatsApp** button to send a property link to the client;
   - click **Mark suggested** to record that you sent it.

## 2. Daily routine

- **Dashboard:** shows today's follow-ups, upcoming site visits, new leads and recent activity.
- The **bell icon** shows overdue and today's follow-ups.
- **Follow-ups → Today:**
  1. After each call, click **Complete**.
  2. Write what the client said, choose the new lead stage, and if needed set the **next follow-up** date.

## 3. Properties

- **Property ID:** every property gets an ID from its type's short code and its number, for example **F-00012** (Flat) or **L-00003** (Land). When you choose the **Property Type** in the add or edit form, the **Property ID** box fills in at once (choose Flat and it shows F-00042). You can then type a different ID, but two properties can never have the same ID. An ID you typed yourself is not replaced when you change the type. On a new property the number is the expected next number; if someone else saves a property first, the CRM uses the correct number automatically. Leave the box blank to build the automatic ID again. Search finds a property by its ID. Old website links with PRP-00012 still open the property.
- **Properties → Add Property:** title, type, sale or rent, location, size (Katha/SqFt/Decimal/Bigha), price, owner name and mobile, road width, facing, floor/flat, description and commission. Then add the thumbnail, photos, video files and video links, and documents.
- **Thumbnail (required):** every property needs one thumbnail: a photo (JPG/PNG/WEBP) or a short video (MP4/WEBM/MOV). The website shows it first. In the property list and on the home page, a video thumbnail plays by itself without sound. On the property page it is the first slide, before the photos. The form shows a preview as soon as you pick the file. When editing, choose a file only if you want to replace the thumbnail. A property saved before thumbnails existed asks for one the next time it is edited, and shows a red note on its page until then.
- **Documents:** in the form, or in the **Property Documents** card on the property page, give each document a title (pick one from the list, such as Deed (Dolil), Khatian or Mutation (Namjari), or type your own) and choose its file. **Add more** adds another row. A row without a title is named after its file. PDF, Word, Excel or a photo. Documents are private: only the Admin, the Manager and the staff member the property is assigned to can see, open, download or delete them.
- **Photos & videos:** a property can have many photos (up to 20 per upload) and many videos: files (MP4/WEBM/MOV) and YouTube or Facebook links (put each link on its own line). On the property page, or at the bottom of the edit form:
  - the **★** button makes a photo the cover (shown on the website and in lists);
  - drag a photo or video to a new place (on a phone, drag it by the **✥** handle in its corner), or use the **← →** arrows. The order is saved at once, and the first photo is the cover;
  - the caption box under each photo or video is saved when you leave it or press Enter;
  - the bin deletes the photo or video.
  Visitors see the photos in the same order, as a slideshow with arrows, thumbnails and a full-screen view, and the videos below the details. The website list shows how many photos and videos each property has.
- **Status:** change it from the list with the dropdown: Available, On Hold, Sold or Rented.
- **Active switch:** an inactive property is hidden from the website and from search pickers, but its history is kept.
- **Featured:** featured properties appear on the website home page.
- **Properties → Website Order** (Admin and Manager): drag the rows (on a phone, use the **⋮⋮** handle) to set the order in which properties appear on the website list. The **Featured (home page)** tab has its own order for the featured section of the home page. Only the first 6 are shown there, and a dashed line marks the cut-off. The **★** button on each row adds a property to the featured list or removes it. The ⤒ / ⤓ buttons move a property to the top or bottom. Changes save by themselves. New properties appear at the top marked **New** until you drag them into place. **Reset to automatic order** goes back to featured first, then newest.
- Use the **Grid / Table** buttons to switch views. You can search and filter by type, purpose, status, location, price and staff.

## 4. Inquiries & leads

- **Inquiries → Log Inquiry:** use this when someone calls or messages about a specific property. Record who it was, which property, the source, who received it, and the client's interest. You can also add the client to the leads pipeline and schedule a follow-up.
- **Inquiries → by Property:** shows the total number of inquiries for each property.
- **Leads:** move each lead through New → Contacted → Interested → Follow-up → Site Visit → Negotiation → Booked → Sold, or mark it Lost with a reason. The **Board** shows the leads as cards for each stage.
- **Lead priority:** set High, Medium or Low (or your own priorities) on the lead form. The priority shows as a coloured badge in the list, on the board and on the lead page. Filter the list or the board with the **All priorities** box.

## 4b. Website messages (Contact Us page)

- Visitors write to the company from the website's **Contact Us** page: name, mobile, optional email and subject, what they want (buy, rent, sell, rent out, something else) and a message.
- New messages appear in **Sales Pipeline → Website Messages**, with a red count of unread messages in the menu. Opening a message marks it as read.
- On the message page: **Call**, **WhatsApp** or **Email** the sender, set the status (New, Read, Closed) and write an internal note.
- **Convert to lead:** choose the staff member and priority and press **Convert to lead**. The sender becomes a client (or is linked to the existing client with the same mobile number), a lead is created with the message as its note, and a call-back follow-up is added if you tick it. The message is then marked *Converted to lead* and links to the lead.
- Delete a spam message with the bin button; it goes to the Recycle Bin.
- Access is set in **System → Role Permissions** ("Website Messages"). By default Manager, Sales Executive and Marketing Executive have it.

## 5. Site visits

Go to **Site Visits → Book Site Visit** and enter the client, property, date and time, and staff member. After the visit, set the status and write the client's feedback and the next action.

## 6. Booking, payment and sale

1. Go to **Bookings → New Booking** and enter the client, property, agreed price and booking amount. You can record the booking amount as a payment straight away, which creates a receipt.
2. On the booking page, use **Receive payment** for each installment. Click **Receipt** to print a money receipt.
3. Set the **Final Sale Status** to *Sold* once the sale is complete. The property is marked Sold automatically.
4. Add buyer, seller and staff commission on the booking page or under **Accounts → Commissions**.

## 7. Rentals

1. Go to **Rentals → New Rental** and enter the property, tenant, monthly rent, deposit, due day and agreement dates. The property becomes **Rented (occupied)**.
2. Open the rental and use **Collect rent** each month. The 12-month grid shows paid, partial and unpaid months.
3. Record **Maintenance** work on the rental or property.
4. Click **End rental** when the tenant leaves. The property becomes vacant again.

## 7b. Building Management (flats, shops and offices of a building)

Use this for a whole building with many units, each with its own rent and bills. (**Rentals** above is for renting out a single CRM property.)

1. **Add the building:** go to **Building Management → Buildings → Add Building**. Enter the name, location, owner, caretaker and the **rent due day**. If the building is already a property in the CRM, open that property and choose **Quick actions → Manage as building**. The details are filled in for you.
2. **Add the units:** open the building and click **Add Units**. Type the unit name, for example `2A`. To add several units with the same rent, type `2A, 2B, 3A, 3B`. Enter the **House Rent**, **Service Charge**, **Gas**, **Electricity**, **Water** and so on. The **Total monthly rent** adds itself up. You can also type a different total, for example after a discount; it then shows **Changed by hand**, and the calculator button adds the charges up again. The Admin can add more charge types in **Building Management → Charge Types**.
3. **Add the tenant:** go to **Tenants → Add Tenant**. Enter the name, mobile, NID, addresses, family members and an **emergency contact**. Under **Documents**, choose a title (NID card, photo, police verification...) and a file. Click **Add more** for each extra document. Documents are private: only staff with Building Management access can open them.
4. **Make the rent agreement:** on the building page, click **Rent out** on a vacant unit (or go to **Rent Agreements → New Agreement**). Choose the tenant; you can also add a new one from there. The unit's rent and charges are filled in, and you can change them for this tenant. Enter the start and end dates, the security deposit, the advance and the notice period. The agreement terms come from the template (**Rent Agreements → Agreement template**). Words in `[brackets]` are filled in when you print. Tick **Create this month's bill now** if the tenant pays this month. The unit becomes **Occupied**.
5. **Every month, in Monthly Collection:**
   - Pick the month. If agreements have no bill yet, click **Create bills for <month>**. One bill is made for each running agreement.
   - Change this month's electricity, gas or water with the ✏️ button. Write the meter reading in the note.
   - Click **Collect** when the tenant pays. The amount pays the **oldest unpaid month first**, so a tenant who also owes earlier months clears those first. Part payments are allowed.
   - Each payment makes one **money receipt** (MR-000001...). Print it right away, or later from the agreement page.
   - 🖨 prints the bill with any earlier dues. The WhatsApp button sends a payment reminder.
6. **Reports:**
   - **Due Report** shows who owes what, up to a month, with the unpaid months. Filter for "3 months or more" to find the worst cases.
   - **Collection Report** shows the money received in a date range, by method (cash, bKash...) and by building.
   - Both reports can be printed or saved as Excel (CSV).
7. **When a tenant leaves:** open the agreement and click **End agreement**. The unit becomes vacant. Unpaid bills stay in the Due Report until they are collected.

A wrong money receipt can be deleted (Admin or Manager only). The months it paid become due again. An agreement that has received money cannot be deleted. End it instead.
## 7c. Land Management (land leased out, rent by month, quarter, half-year or year)

Use this when a piece of land (or part of it) is leased to a client and the rent is paid by a cycle. It is in the left menu under **Properties → Land Management**: **Land Leases**, **Land Rent Collection**, **Land Due Report** and **Land Collection Report**.

1. **Add the land as a property** (type **Land**) if it is not in the CRM yet. Then open the property and choose **Quick actions → Lease out land**, or go to **Land Leases → New Land Lease**.
2. **Fill in the lease:**
   - **Land / property** and the **Lessee (client)**. Use **+ New client** if the lessee is new.
   - **Portion leased** (for example "North side"), **Land area** and **Land use** (agriculture, shops, warehouse...). One land can have several leases for different portions.
   - **Billing cycle:** Monthly, Quarterly (3 months), Half-yearly (6 months), Yearly, **Every N months** (type the months) or **One time** (one bill for the whole term; needs an expiry date).
   - **Rent per period** is the amount of one bill (for a yearly lease, the yearly rent). **Pay within (days)** says how many days after a period starts the bill must be paid; after that it shows as overdue.
   - **Rent increase (%)** and **Increase every (years)**, for example 5% every 2 years. New bills use the increased rent automatically.
   - Start and expiry dates, security deposit, advance, notice period, responsible staff, terms (from **Lease template**) and documents (deed, mutation papers...).
   - Leave **Create the bills of periods that have started** ticked to bill the periods that have already begun.
   - The land is marked **Rented**.
3. **Collect rent in Land Rent Collection:**
   - The cards show the total due, the overdue amount and the money received this month and year.
   - If a yellow bar says periods have started without a bill, click **Create due bills now**.
   - Each line is one lease with its unpaid periods. Click **Collect**, choose **Pay up to period**, check the amount and click **Collect & make receipt**. The oldest period is paid first; part payments are allowed.
   - Each payment makes one money receipt (LR-000001...). Print it right away, or later from the lease page. 🖨 prints the bill with earlier dues; the WhatsApp button sends a reminder.
4. **On the lease page** you see every bill and receipt. ✏️ changes one bill (for example a discount or a new pay-by date). A bill with no payment can be deleted.
5. **Reports:** the **Land Due Report** lists who owes what on a date, with the unpaid periods and how many days overdue (filter "90 days or more" for the worst cases). The **Land Collection Report** shows money received in a date range, by method, land and staff. Both can be printed or saved as Excel (CSV).
6. **When the lease ends:** open it and click **End lease**. The land becomes available again unless another lease runs on it. Unpaid bills stay in the Land Due Report.

A lease that has received money cannot be deleted. End it instead. A wrong money receipt can be deleted by the Admin or Manager; the periods it paid become due again.
## 8. Accounts & reports

- **Accounts:** shows company income, commission, dues, expenses and net profit for the selected period. Enter expenses under **Expenses**.
- **Reports:** choose a report and a date range, then click **Print / PDF** or **Excel (CSV)**.

## 9. Mistakes

- A deleted record goes to the **Recycle Bin**, where an Admin or Manager can **Restore** it.
- Every change is recorded in the **Activity Log**, which shows who did what and when.

## 10. Passwords & security

- Change your password in **My Profile**. Never share your login with anyone.
- When a staff member leaves, an Admin **deactivates** the account in **Staff**. They are signed out immediately.
