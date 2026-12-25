Robokassa plugin for WebSpace Engine
====
_(Plugin)_

#### Install
Put in `plugin` folder and setup in `index.php` file:
```php
// robokassa plugin
$plugins->register(\Plugin\RobokassaPayment\RobokassaPaymentPlugin::class);
```

In the shop's technical settings (Robokassa cabinet) choose the MD5 algorithm and set the addresses, method GET or POST:

| Field | Address |
|---|---|
| Result URL | `https://<site>/cart/done/rb/result` |
| Success URL | `https://<site>/cart/done/rb/success` |
| Fail URL | `https://<site>/cart/done/rb/error` |

The payment is confirmed only by Result URL.

If the site restricts access by routes (the `user_access` parameter), allow `common:rb:result`, `common:rb:success` and `common:rb:error`, otherwise the notifications end up at `/forbidden`.

#### License
Licensed under the MIT license. See [License File](LICENSE.md) for more information.
