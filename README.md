# Browpay WooCommerce Payment Gateway

Accept payments on your WooCommerce store using Browpay Payment Gateway.

## Description

This plugin integrates Browpay payment gateway with WooCommerce, allowing you to accept secure payments from customers using cards and bank accounts. Browpay provides a seamless checkout experience with support for Nigerian Naira (NGN) transactions.

## Requirements

- WordPress 5.0 or higher
- WooCommerce 3.0 or higher
- PHP 7.2 or higher
- SSL certificate (required for live payments)
- Browpay merchant account ([Sign up here](https://dashboard.browpay.com/get-started))

## Installation

### Automatic Installation

1. Log in to your WordPress admin panel
2. Navigate to **Plugins > Add New**
3. Search for "Browpay WooCommerce"
4. Click **Install Now** and then **Activate**

### Manual Installation

1. Download the plugin ZIP file
2. Log in to your WordPress admin panel
3. Navigate to **Plugins > Add New > Upload Plugin**
4. Choose the downloaded ZIP file and click **Install Now**
5. After installation, click **Activate Plugin**

### FTP Installation

1. Extract the plugin ZIP file
2. Upload the `browpay-woocommerce` folder to `/wp-content/plugins/` directory
3. Log in to WordPress admin panel
4. Navigate to **Plugins** and activate the plugin

## Configuration

### 1. Get Your API Keys

1. Log in to your [Browpay Dashboard](https://developer.browpay.com)
2. Navigate to **Settings > API Keys**
3. Copy your **Test Secret Key** and **Live Secret Key**

### 2. Configure the Plugin

1. In WordPress admin, go to **WooCommerce > Settings > Payments**
2. Click on **Browpay** to configure
3. Enable the payment method by checking **Enable Browpay Payment**
4. Configure the following settings:

#### Basic Settings

| Field | Description | Default |
|-------|-------------|---------|
| **Enable/Disable** | Enable or disable Browpay payment method | Disabled |
| **Title** | Payment method title shown to customers at checkout | Browpay |
| **Description** | Payment method description shown at checkout | Pay securely with your card or bank account via Browpay. |

#### API Configuration

| Field | Description | Required |
|-------|-------------|----------|
| **Test Mode** | Enable to use sandbox environment for testing | Yes (for testing) |
| **Test Secret Key** | Your Browpay test secret key from dashboard | Yes (for testing) |
| **Live Secret Key** | Your Browpay live secret key from dashboard | Yes (for production) |

5. Click **Save changes**

### 3. Test the Integration

1. Enable **Test Mode** in plugin settings
2. Enter your **Test Secret Key**
3. Create a test order on your store
4. Select Browpay as payment method at checkout
5. Complete the payment using test credentials
6. Verify the order status updates correctly

### 4. Go Live

1. Ensure your site has a valid SSL certificate
2. Disable **Test Mode** in plugin settings
3. Enter your **Live Secret Key**
4. Click **Save changes**
5. Your store is now ready to accept live payments

## Features

- **Seamless Integration**: Works directly with WooCommerce checkout
- **Secure Payments**: PCI-DSS compliant payment processing
- **Test Mode**: Sandbox environment for testing before going live
- **Order Management**: Automatic order status updates based on payment status
- **Transaction Verification**: Built-in payment verification system
- **Multiple Products**: Support for cart with multiple items
- **Customer Details**: Automatically passes customer information to Browpay
- **Payment Callback**: Handles payment responses and updates orders accordingly
- **Order Notes**: Adds detailed transaction notes to orders
- **NGN Currency**: Native support for Nigerian Naira

## How It Works

1. Customer adds products to cart and proceeds to checkout
2. Customer selects Browpay as payment method
3. Customer is redirected to secure Browpay payment page
4. Customer completes payment using card or bank account
5. Browpay processes the payment and redirects back to store
6. Plugin verifies the transaction with Browpay API
7. Order status is updated automatically (completed or failed)
8. Customer receives order confirmation

## API Endpoints

The plugin uses the following Browpay API endpoints:

### Test Environment
- Base URL: `https://s-api.browpay.com/v1/`

### Production Environment
- Base URL: `https://api.browpay.com/v1/`

### Endpoints Used
- `POST /payment/initialize` - Initialize payment transaction
- `GET /payment/{reference}` - Verify payment transaction

## Payment Flow

```
Customer Checkout
       ↓
Initialize Transaction (POST /payment/initialize)
       ↓
Redirect to Browpay Payment Page
       ↓
Customer Completes Payment
       ↓
Callback to Store (with reference)
       ↓
Verify Transaction (GET /payment/{reference})
       ↓
Update Order Status
       ↓
Redirect to Order Confirmation
```

## Webhook/Callback URL

The plugin automatically generates a callback URL for payment verification:
```
https://yourstore.com/?wc-api=WC_Gateway_Browpay
```

This URL is sent to Browpay during transaction initialization and handles payment responses.

## Transaction Data

### Sent to Browpay

```json
{
  "reference": "wc_order_key",
  "callback_url": "https://yourstore.com/?wc-api=WC_Gateway_Browpay",
  "expires_in": 1,
  "currency": "NGN",
  "products": [
    {
      "name": "Product Name",
      "description": "Product Description",
      "amount": 10000
    }
  ],
  "customer": {
    "name": "Customer Name",
    "email": "customer@example.com",
    "phone": "+234XXXXXXXXXX"
  },
  "metadata": {
    "order_id": 123
  }
}
```

### Received from Browpay

```json
{
  "success": true,
  "authorization_url": "https://checkout.browpay.com/...",
  "reference": "wc_order_key"
}
```

## Troubleshooting

### Payment Not Processing

- Verify API keys are correct
- Check if WooCommerce is active
- Ensure SSL certificate is installed (for live mode)
- Check WordPress debug log for errors

### Order Status Not Updating

- Verify callback URL is accessible
- Check if firewall is blocking requests
- Ensure order reference is valid
- Review order notes for error messages

### Connection Errors

- Check internet connectivity
- Verify Browpay API is accessible
- Increase timeout settings if needed
- Check server firewall settings

### Test Mode Issues

- Ensure Test Mode is enabled
- Use Test Secret Key, not Live key
- Use test payment credentials from Browpay

## Support

For plugin support:
- Email: support@manus.im
- Documentation: [https://developer.browpay.com](https://developer.browpay.com)

For Browpay API support:
- Visit: [https://developer.browpay.com](https://developer.browpay.com)
- Email: support@browpay.com

## Frequently Asked Questions

**Q: Which currencies are supported?**  
A: Currently, the plugin supports Nigerian Naira (NGN) only.

**Q: Do I need an SSL certificate?**  
A: Yes, SSL is required for live payment processing to ensure secure transactions.

**Q: Can I test before going live?**  
A: Yes, enable Test Mode and use your Test Secret Key to process test transactions.

**Q: How long do payment links remain valid?**  
A: Payment links expire after 1 day (24 hours) by default.

**Q: What happens if a customer cancels payment?**  
A: The order status will be updated to "failed" and the customer can retry payment.

**Q: Are refunds supported?**  
A: Refunds must be processed through the Browpay dashboard.

## Changelog

### 1.0.0
- Initial release
- Payment initialization and verification
- Test and live mode support
- Automatic order status updates
- Multi-product cart support
- Customer data integration

## License

This plugin is licensed under GPL-2.0+

## Credits

- **Author**: Manus
- **Author URI**: [https://manus.im](https://manus.im)
- **Plugin URI**: [https://developer.browpay.com](https://developer.browpay.com)

## File Structure

```
browpay-woocommerce/
├── assets/
│   └── icon.png
├── includes/
│   ├── class-browpay-api.php
│   └── class-wc-gateway-browpay.php
├── browpay-woocommerce.php
└── README.md
```

## Developer Notes

### Hooks and Filters

**Filter: woocommerce_browpay_icon**
```php
add_filter( 'woocommerce_browpay_icon', 'custom_browpay_icon' );
function custom_browpay_icon( $icon_url ) {
    return 'https://example.com/custom-icon.png';
}
```

### Classes

- `Browpay_API` - Handles API communication with Browpay
- `WC_Gateway_Browpay` - Main payment gateway class extending WC_Payment_Gateway

### Key Methods

- `initialize_transaction()` - Creates payment transaction
- `verify_transaction()` - Verifies payment status
- `process_payment()` - Processes WooCommerce order payment
- `check_browpay_response()` - Handles payment callback

## Security

- All API requests use Bearer token authentication
- Payment amounts are converted to kobo (smallest currency unit)
- Order references use WooCommerce order keys
- Input sanitization on all callback parameters
- SSL required for production environment

## Contributing

Contributions are welcome! Please follow WordPress coding standards and test thoroughly before submitting.

---

**Made with ❤️ by Manus**
