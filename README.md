# BIOFORGE
A student biodata builder made with PHP, MySQL, JavaScript, HTML and CSS.

[Open the hosted application](https://bioforge.ifree.page/)

## What it does
- Create an account, sign in, manage multiple profiles and save copies.
- Preview changes while typing. Choose a template, font and accent colour.
- Upload a profile photo and check which of ten fields are complete.
- Restore an earlier save from version history.
- Publish a profile by link or QR code and revoke the link with **Make private**.
- Print a saved profile or select **Save as PDF** in the browser.

## Run locally on Windows with XAMPP
1. Install XAMPP with PHP 8.x, PDO MySQL and Fileinfo. Start Apache and MySQL.
2. Place the repository contents in C:\\xampp\\htdocs\\BIOFORGE with index.php in that folder.
3. In phpMyAdmin, create an empty database named bioforge using utf8mb4. Select it and import database/schema.sql.
4. Copy config/database.example.php to config/database.php and set your local database credentials in the copy. Keep that file private.
5. Open http://localhost/BIOFORGE/ and register a new account. This repository includes no accounts or saved profiles.

## Demo walkthrough
Use **Create biodata** and **Load example** for a fictional profile. Save it, change the accent and save again. Restore a previous version. Publish the example from the hosted application and scan its QR code on a phone. Open the public print view and save a PDF. Use **Make private** on the example, then refresh the old link to check revocation.

## Privacy and hosting
The public view omits the dedicated email, phone, address and birth date fields. Names, photos and professional text remain visible to anyone with the link. Keep private information out of free-text fields. Revoking a link cannot recall a downloaded PDF. Use fictional data for demonstrations.

The repository supports local HTTP for localhost and requires HTTPS for external access. Use a separate database and credentials on the server. Upload only the runtime application files to the web root. Keep database exports, real configuration files and personal screenshots out of source control. A localhost QR URL is only usable on the computer running the server.

## Database
The users table owns biodata records. Each profile has a bioforge_content row for its data and optional sharing token. The bioforge_history table holds earlier snapshots.

## Credits
QR generation uses Kazuhiko Arase's JavaScript QRCode implementation bundled from qrcode-terminal. See assets/js/qr-local.js and assets/js/QR-LICENSE.txt.
