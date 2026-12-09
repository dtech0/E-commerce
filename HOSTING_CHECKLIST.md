# Zorafe E-Commerce — Live Hosting Setup Checklist

> Saved note for live server deployment (when moving from `zorafe.local` to production HTTPS hosting).

---

## 1. Courier Auto-Status Webhook & Merchant Delivery Alert (Steadfast & Pathao)

When hosted on a live `https://` domain, implement and configure:

- **Webhook Receiver Endpoint:** `/wp-json/zorafe/v1/courier-webhook`
  - Accept real-time status callbacks from **Steadfast** and **Pathao** (`consignment_id` / `tracking_code` matching `_zorafe_tracking_id`).
- **Custom WooCommerce Order Statuses:**
  - `Delivery Hold` (`wc-delivery-hold`) — parcel held / customer unreachable.
  - `Returned` (`wc-returned`) — parcel returned to merchant.
- **Automatic Order Lifecycle & Inventory:**
  - Dispatched to courier → `Processing` *(already active)*.
  - Rider marks Hold / Unreachable → `Delivery Hold` + highlights alert badge in **Store Admin → Orders**.
  - Customer receives parcel → `Completed`.
  - Parcel returned → `Returned` + **automatic size-wise stock restock (`+Qty`)** + excluded from Net Sales revenue.
- **Merchant Failure/Hold Alert (SMS & Email):**
  - Automatically send an alert SMS (via `zorafe_send_sms()`) and Admin Email to the store owner's phone/email whenever a parcel hits `Delivery Hold` / `Delivery Failed`, including customer name, phone, and Order ID so the owner can immediately call the customer before return.
- **Fallback Periodic Status Sync:**
  - Add manual `Sync Status` button + scheduled WP-Cron check against Steadfast & Pathao status endpoints.

---

## 2. Live Credentials & Domain Switch Checklist

- **Courier API (`Store Admin → Settings & Coupons`):**
  - Uncheck **Test Mode**.
  - Enter live **Steadfast** `API Key` & `Secret Key`.
  - Enter live **Pathao** `Client ID`, `Client Secret`, `Merchant Email`, `Merchant Password`, set Environment to **Live Production**, click **Fetch Stores**, and pick `Manual 1-Click` or `Auto-Book Every Order`.
  - Register live Webhook URL in both **Steadfast** and **Pathao** Merchant Portals.
- **Payment Gateway (SSLCommerz):**
  - Switch SSLCommerz from Sandbox to Live Store ID & Password; live IPN callbacks will now reach the server cleanly.
- **Guest Checkout Verification:**
  - Confirm `WooCommerce → Settings → Accounts & Privacy` has *"Allow customers to place orders without an account"* checked.
- **SMS & SMTP Email:**
  - Configure WP SMTP plugin for reliable New Order / Hold Alert emails.
  - Enable SMS provider (`BulkSMSBD` / `GreenWeb` / `SSL Wireless`) in **Store Admin → Settings & Coupons** with live API Key & Sender ID.

