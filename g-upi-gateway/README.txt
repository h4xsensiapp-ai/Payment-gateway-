D UPI Gateway - install guide
=============================

1. Upload everything in this folder to your hosting (public_html or a sub-folder).
   Needs PHP 8.0+ with pdo_sqlite and curl (almost every host has both).
2. Make sure the folders data/ and uploads/ are writable (chmod 755 or 775).
3. Open your site. Database is created automatically on first visit.
4. Admin login:  username  admin   password  Admin@12345
   Open Profile and CHANGE THE PASSWORD immediately.
5. Admin panel > Site settings: set your UPI ID (users pay you for Premium there),
   Telegram / YouTube links, site name.
6. Admin panel > Plans: edit prices and days.

How Premium works
- User taps Buy now, pays your UPI ID, submits the UTR.
- You see it in Admin > Premium requests, check the UTR in your bank app, tap Approve.
- You can also add free days to any user in Admin > Users.

How payment verification works
- Merchant connects a UPI ID (Connect apps), creates an order (dashboard or create-link.php).
- Customer pays on pay.php. Your phone/server then calls record-payment.php with
  key, amount, app, txn_id. The oldest pending order with the same amount becomes Paid,
  the page updates by itself and the webhook fires.
- Merchant can also tap "Mark paid" on an order manually.

Security notes
- Apache: data/ and uploads/ are protected by .htaccess already.
- Nginx: add   location ~ ^/(data|inc)/ { deny all; }   to your server block.
- Best: keep the database outside the web root and set env var GUPI_DATA_DIR.
- Use HTTPS on your live site.

Render.com (Docker) deploy
- Push this folder to GitHub, Render > New > Web Service > pick the repo, Runtime = Docker.
- Add a Disk (paid plan) with mount path /var/data  and env var  GUPI_DATA_DIR=/var/data
- Without a disk, the database and logos are wiped on every redeploy/restart.
