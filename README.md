# RCSZilla SMS / WhatsApp - Magento 2 Module

Send automated SMS and WhatsApp notifications to customers and admins from Adobe Commerce / Magento 2.4+ using your self-hosted [RCSZilla](https://rcszilla.com) installation.

## Features

| Feature | Description |
|---------|-------------|
| Order status notifications | SMS/WhatsApp sent to the customer on configured order status changes |
| New customer welcome | Send a welcome message when a new account is registered and a billing phone number exists |
| Admin order alerts | Notify an admin phone number when a new order is placed |
| SMS and WhatsApp | Choose the default channel per store view |
| Custom message templates | Personalize messages with dynamic variables |

## Requirements

- Magento 2.4+ / Adobe Commerce 2.4+
- PHP 8.1, 8.2, or 8.3 with the cURL extension enabled
- A running RCSZilla installation
- Your RCSZilla Device API Token

## Installation via Composer

```bash
composer require rcszilla/module-sms
bin/magento module:enable RCSZilla_Sms
bin/magento setup:upgrade
bin/magento cache:flush
```

## Manual Installation

1. Copy the `RCSZilla/Sms/` folder to `app/code/RCSZilla/Sms/`.
2. Run:

```bash
bin/magento module:enable RCSZilla_Sms
bin/magento setup:upgrade
bin/magento cache:flush
```

## Configuration

Go to **Stores > Configuration > RCSZilla > SMS / WhatsApp Notifications**.

Enter your API token, select the channel, enable the module, and configure message templates per order status.

## Message Template Variables

### Order Status / Admin Alert

`{order_id}`, `{order_date}`, `{order_total}`, `{first_name}`, `{last_name}`, `{telephone}`, `{order_status}`, `{store_name}`, `{store_url}`

### New Customer

`{first_name}`, `{last_name}`, `{email}`, `{store_name}`, `{store_url}`

## Changelog

### 1.0.0

- Initial release
- Order status notifications for pending, processing, complete, canceled, holded, and closed statuses
- New customer welcome SMS/WhatsApp
- Admin new-order alert
- SMS and WhatsApp channel support
