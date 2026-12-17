# Consolidated Shareholders Service Portal (PHP + MySQL)

A modern, high-performance, and secure **Shareholders Service Portal** built with **PHP, MySQL, and a Bento Grid UI** architecture designed specifically for seamless execution in **XAMPP / WAMP / LAMP**.

---

## 🌟 Key Features

### 1. 💼 Unified Multi-Company Shareholder Portfolio
- **One Portal, One Password**: Shareholders can hold shares across multiple independent corporations (e.g., Apex Tech, Horizon Energy, Titan Logistics) and view their consolidated equity holdings in a single dashboard.
- **Bento Box Visual Analytics**: Real-time total portfolio valuation, invested value, net profit/loss calculations, and interactive asset allocation donut charts powered by Chart.js.
- **Digital Share Certificates**: View and print official share certificates complete with ISIN, CIN, Master Folio, Certificate serials, and RTA verification seals.

### 2. 📲 Automated Share Price Drop Notifications on Mobile Phone
- **Individualized Impact Calculation**: When the Registrar updates a company's market price downwards, the engine automatically calculates the exact individual impact for every shareholder holding shares in that company (*e.g., "Your 450 shares in APEX dropped -$35.50/share — portfolio impact: -$15,975.00"*).
- **Slide-Down Smartphone Push Notification**: Whenever a company share drops, an animated iOS/Android-style push notification banner slides down from the top of the browser screen with real-time sound chime and vibration.
- **Simulated Smartphone SMS Receiver**: A persistent, interactive smartphone mockup available on every screen that receives and displays the incoming SMS messages in real time.
- **Live Background Polling**: Polls every 4.5 seconds so that when an admin updates a price downwards in another window, the shareholder's screen immediately alerts them without requiring a page refresh.
- **Instant 1-Click Drop Simulation**: Dedicated "⚡ Test Phone Drop Alert" buttons on both the Unified Bento Dashboard, Notification Center, and inside the Phone Simulator for instant verification.
- **Dual Delivery Channels**: Dispatches structured HTML investor emails and instant SMS text message alerts to the shareholder's registered mobile phone via Twilio (or simulated delivery).

### 3. 🔐 Two-Way Authentication (2FA) & Integrated Forgot Password
- **Two-Way Authentication on Login**: Shareholders and Admins can sign in with Two-Way Authentication (2FA), requiring both their password and a 6-digit OTP dispatched to their registered mobile phone.
- **Forgot Password in Two-Way Authentication**: Right on the Two-Way Authentication screen (and on the login page), users have direct access to "Forgot Password? Reset via Two-Way Authentication".
- **3-Factor Recovery Flow**:
  1. *Primary Factor*: Registered Email and mobile phone match check.
  2. *Secondary Factor*: Two-Way SMS / WhatsApp OTP verification code.
  3. *Credential Update*: Secure password reset and encrypted update.
- **Test Account Quick-Fills & Auto-Fill OTP**: 1-click test credentials and auto-fill OTP buttons for seamless local demonstration and verification.

### 3. 🗳️ Scrutineer-Grade Weighted E-Voting Engine
- **Proportional Voting Power**: When casting a vote on AGM/EGM resolutions, the shareholder's vote weight is automatically proportional to their exact number of shares in that company (1 Share = 1 Vote Weight).
- **Atomic Integrity**: Prevents duplicate voting per resolution and restricts voting to verified shareholders with active shareholdings.
- **Live Scrutineer Analytics**: Registrar Admins view live turnout bars, percentage approvals against Ordinary (>50%) and Special (≥75%) resolution thresholds, and detailed scrutineer audit trails (voter identity, shares counted, timestamps, IP addresses).

### 4. 🛡️ Company Registrar (RTA) Command Center
- **KYC & Depository Approvals**: Verify shareholder PAN and Bank mandates with 1-click approval or rejection with audit feedback notes.
- **Share Allotments & Ledger**: Issue and allot new shares across companies to verified shareholders with automatic certificate number generation.
- **Company Master Registry**: Register new listed companies, update stock market prices (CMP), and monitor capitalization.
- **Certified Reports**: Export consolidated share registers and voting logs to CSV or print compliance summaries.

### 5. 🎧 Two-Way Grievance Redressal & Direct Inquiries
- **Categorized Service Tickets**: Shareholders can lodge tickets for Dividend claims, Demat conversion, Address changes, etc.
- **Threaded Communication**: Interactive chat bubble interface where Registrar Admins send official replies and update status (`Open` → `In Progress` → `Resolved` → `Closed`).
- **Direct Messages**: Official messaging channel with corporate secretarial desks.

---

## 🚀 Quick Setup Instructions in XAMPP

### Step 1: Copy Project Folder
Copy the `shareholder_portal` folder into your XAMPP `htdocs` directory:
```
C:\xampp\htdocs\shareholder_portal
```
*(On macOS: `/Applications/XAMPP/xamppfiles/htdocs/shareholder_portal`)*

### Step 2: Start Apache & MySQL
1. Open the **XAMPP Control Panel**.
2. Click **Start** for both **Apache** and **MySQL**.

### Step 3: Import Database Schema
1. Open your browser and navigate to:
   ```
   http://localhost/phpmyadmin
   ```
2. Click **New** on the left sidebar, enter database name:
   ```
   shareholder_portal_db
   ```
   and click **Create**.
3. Select `shareholder_portal_db`, click the **Import** tab.
4. Click **Choose File**, select the `database.sql` file located in the `shareholder_portal` root folder, and click **Import**.

### Step 4: Configure SMS or WhatsApp Gateway for Password Reset
The password reset flow uses a real provider. Set the following environment variables before using the forgot-password flow in a live environment:

For Twilio SMS only:
```bash
export SMS_GATEWAY=sms
export TWILIO_SID=your_account_sid
export TWILIO_AUTH_TOKEN=your_auth_token
export TWILIO_FROM=+12345678901
```

For Twilio WhatsApp only:
```bash
export SMS_GATEWAY=whatsapp
export TWILIO_SID=your_account_sid
export TWILIO_AUTH_TOKEN=your_auth_token
export TWILIO_WHATSAPP_FROM=whatsapp:+14155238886
```

For both SMS and WhatsApp:
```bash
export SMS_GATEWAY=both
export TWILIO_SID=your_account_sid
export TWILIO_AUTH_TOKEN=your_auth_token
export TWILIO_FROM=+12345678901
export TWILIO_WHATSAPP_FROM=whatsapp:+14155238886
```

On Windows XAMPP, set these in the Apache environment or your local launch configuration before starting PHP. The app will then call Twilio's API to send the OTP via both channels using the registered mobile number.

### Step 5: Access the Portal
Open your browser and navigate to:
```
http://localhost/shareholder_portal
```

---

## 🔑 Pre-Seeded Test Credentials

| Role | Email | Password | Details |
| :--- | :--- | :--- | :--- |
| **Registrar of Companies (Admin)** | `admin@registrar.com` | `admin123` | Master RTA Admin with full company, KYC, voting, and grievance authority. |
| **Verified Shareholder** | `john.shareholder@gmail.com` | `shareholder123` | Holds shares in 3 companies (APEX: 450 shares, HREN: 1,200 shares, TGL: 300 shares). Verified KYC. |
| **Pending Shareholder** | `sarah.investor@gmail.com` | `shareholder123` | Holds shares in 2 companies. KYC pending verification by Admin. |
| **Verified Shareholder** | `michael.chang@gmail.com` | `shareholder123` | Holds shares in 2 companies (HREN: 500 shares, TGL: 650 shares). |

*(Note: The portal is intended for live login and OTP-based password recovery; no demo-fill shortcuts are used in production flow.)*

---

## 📁 File Structure

```
shareholder_portal/
├── config/
│   ├── db.php                  # PDO MySQL database connection
│   └── sms.php                 # SMS/WhatsApp gateway configuration & Twilio integration
├── includes/
│   ├── auth.php                # Authentication & role guard middlewares
│   ├── functions.php           # Helpers (formatters, badges, portfolio statistics)
│   ├── notifications.php       # Email dispatch, SMS messaging & price drop engine
│   ├── phone_notification_widget.php # Live smartphone push banner & interactive receiver
│   ├── header.php              # Bento navbar, responsive header, notification counters
│   └── footer.php              # Global footer & scripts
├── auth/
│   ├── login.php               # Unified login with Two-Way Authentication (2FA) & 1-click test fill
│   ├── forgot_password.php     # Two-Way Authentication (2FA) password recovery with OTP flow
│   ├── register.php            # Shareholder registration & folio generation
│   └── logout.php              # Session destruction
├── admin/                      # Registrar of Company Portal
│   ├── index.php               # Bento Command Center dashboard
│   ├── companies.php           # Listed company registry & CMP editor (with price drop triggers)
│   ├── shareholders.php        # Shareholder verification & KYC approvals
│   ├── holdings.php            # Share allotments & master ledger
│   ├── voting.php              # E-Voting resolutions & live weighted tallies
│   ├── grievances.php          # Grievance redressal desk & threaded replies
│   ├── messages.php            # Direct communication inbox & replies
│   ├── notifications.php       # Dispatch logs & manual shareholder broadcast
│   └── reports.php             # Compliance summaries & CSV export
├── shareholder/                # Shareholder Portal
│   ├── index.php               # Unified Bento Portfolio dashboard
│   ├── api_notifications.php   # Real-time polling & 1-click drop simulation API
│   ├── portfolio.php           # Multi-company shares & printable certificates
│   ├── voting.php              # E-Voting center & weighted vote casting
│   ├── notifications.php       # Notification center, alert settings & simulated Phone SMS receiver
│   ├── grievances.php          # Lodge tickets & conversation thread
│   ├── contact.php             # Contact company registrar & view replies
│   └── profile.php             # Demat details & KYC submission
├── assets/
│   ├── css/
│   │   └── style.css           # Bento Grid CSS, glassmorphism, smartphone mockup
│   └── js/
│   │   └── app.js              # Chart.js handlers, search filters, certificate print
├── database.sql                # Complete schema & seed data with notifications
├── index.php                   # Public landing page
└── README.md                   # Documentation & guide
```
