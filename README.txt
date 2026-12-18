JONMELT CREAMERY WEBSITE AND ORDERING SYSTEM
Stack: HTML, CSS, JavaScript, PHP, MySQL

SETUP
1. Install XAMPP and start Apache and MySQL.
2. Copy the jonmelt folder into C:\xampp\htdocs\.
3. Import database.sql into phpMyAdmin. It creates or upgrades tables without dropping existing customer/order data; importing it again will not duplicate the starter products or flavours.
4. Open http://localhost/jonmelt/

STARTER ADMIN
Email: admin@jonmelt.com
Password: admin123
The account is seeded only if no admin account exists. Change the starter password after the first sign-in.

BUSINESS-PLAN STAFF ACCOUNTS
Re-import database.sql to apply its additive roles, departments, employee profile, permission, and audit-log tables. Existing customer and order records are preserved.
The five named management profiles are seeded without login accounts. Sign in as the System Admin, open Admin > Employees, and create a login for each person when their individual email and password are ready. Do not share one password between staff members.
At login, choose Employee / management. Staff receive only the permissions assigned to their position. The General Manager dashboard is read-only and does not grant access to system-administrator features. Department workflows are being added in implementation phases.
Each account can change its password from the Change password link after signing in. The management/employee account form requires a 12-character minimum temporary password; delivery riders may be added per order.

PHASE 1 ROLE AND PERMISSION MATRIX
System Administrator (existing admin account): existing system administrator features.
General Manager: read-only General Manager dashboard and employee profile viewing; no payroll or system-administrator access.
Production Head, Marketing and Online Sales Head, Operations Head, Finance Head, Ice Cream Maker, Shop Crew, Cart Vendor, Delivery Rider: staff portal only until their department workflows are implemented and assigned.
Customer: existing customer ordering and account features.
The employee manager enforces the named management positions and the business plan's staffing limits for management, one Ice Cream Maker, two Shop Crew, and two Cart Vendors. Delivery Riders are not capped because they are hired per order.

CUSTOMER FEATURES
- Browse and search the catalog, view product details, related items, new arrivals, and approved reviews.
- Add products/flavours, sizes, and available toppings/add-ons to the browser cart, select a branch, schedule pickup or delivery, and track order status.
- Find Party Carts from Where to Buy or search “Party cart” in the Party category. Cart bookings require an event date and delivery venue, and are placed online without store pickup.
- Delivery address search tries OpenStreetMap and a Photon fallback. If a street address is not listed, choose the closest result and adjust the pin by dragging it or clicking the map, which opens over Escalante City.
- Save delivery addresses, keep a wishlist, and review in-app order/payment notifications.
- Earn loyalty points on completed, payment-verified orders; eligible cancellations return redeemed points.
- Use available promotion codes and review the calculated checkout discounts.
- Submit reviews for completed purchases.
- For GCash/Maya, submit the order first and upload a JPG, PNG, or WebP payment receipt (up to 5 MB) from its tracking page.

PAYMENT NOTE
GCash and Maya are manual payment workflows: the creamery must provide its payment details to customers, and an admin verifies each uploaded receipt. This project does not connect to a payment gateway or charge accounts automatically. Cash payments can be recorded by an admin.
Email and SMS notifications are not configured; order updates are shown in the customer's in-app notification center. Any refund for a manually paid order must be processed outside this application.

ADMIN FEATURES
- Dashboard with active-order and low-stock information; date-filtered sales, branch, fulfillment, and promotion reports.
- Create, edit, hide, or delete products; manage prices and flavour availability; manage per-branch stock and inventory history.
- Add, price, edit, or hide toppings and add-ons under Admin > Products.
- Manage branches, delivery areas, fees, minimum orders, and free-delivery thresholds.
- Create, edit, enable, and disable promotion codes; configure loyalty point rules.
- View/filter orders, print order summaries, update valid fulfillment statuses, review payment receipts, and record cash payments.
- View customer accounts and disable/enable access.
- Approve, hide, or delete customer reviews.
- Configure the creamery's GCash/Maya details under Admin > Settings.

INITIAL OPERATIONS CONFIGURATION
- The database seeds an Escalante branch and delivery area with a zero delivery fee because actual service-area rates were not provided. Set real fees, minimum order amounts, and free-delivery thresholds under Admin > Branches & delivery before accepting delivery orders.
- Set each branch's stock levels and low-stock thresholds under Admin > Inventory.
- Set loyalty earn rate, point value, and redemption minimum under Admin > Loyalty.
- Add currently valid promo codes under Admin > Promotions.
- Set GCash/Maya account details under Admin > Settings. Orders remain pending manual receipt verification.

TEST CHECKLIST
See TEST_CHECKLIST.txt for a suggested end-to-end XAMPP verification sequence.

Default database connection: localhost / root / (no password) / jonmelt.
