<?php declare(strict_types=1);

namespace Plugin\RobokassaPayment;

use App\Domain\Models\CatalogOrder;
use App\Domain\Models\CatalogProduct;
use App\Domain\Plugin\AbstractPaymentPlugin;
use Psr\Container\ContainerInterface;

class RobokassaPaymentPlugin extends AbstractPaymentPlugin
{
    const AUTHOR = 'Aleksey Ilyin';
    const AUTHOR_SITE = 'https://getwebspace.org';
    const NAME = 'RobokassaPaymentPlugin';
    const TITLE = 'RobokassaPayment';
    const DESCRIPTION = 'Возможность принимать безналичную оплату товаров и услуг';
    const VERSION = '2.0.3';

    public function __construct(ContainerInterface $container)
    {
        parent::__construct($container);

        $this->addSettingsField([
            'label' => 'Логин',
            'type' => 'text',
            'name' => 'login',
        ]);

        $this->addSettingsField([
            'label' => 'Пароль #1',
            'type' => 'text',
            'name' => 'password_1',
        ]);

        $this->addSettingsField([
            'label' => 'Пароль #2',
            'type' => 'text',
            'name' => 'password_2',
        ]);

        $this->addSettingsField([
            'label' => 'Система налогообложения',
            'type' => 'select',
            'name' => 'sno',
            'args' => [
                'option' => [
                    'osn' => 'Общая СН',
                    'usn_income' => 'Упрощенная СН (доходы)',
                    'usn_income_outcome' => 'Упрощенная СН (доходы минус расходы)',
                    'esn' => 'Единый сельскохозяйственный налог',
                    'patent' => 'Патентная СН',
                ],
            ],
        ]);

        $this->addSettingsField([
            'label' => 'Налоговая ставка',
            'type' => 'select',
            'name' => 'tax',
            'args' => [
                'option' => [
                    'none' => 'Без НДС',
                    'vat22' => 'НДС 22% — основная ставка',
                    'vat10' => 'НДС 10% — льготные товары',
                    'vat7' => 'НДС 7% — для УСН',
                    'vat5' => 'НДС 5% — для УСН',
                    'vat0' => 'НДС 0% — экспорт',
                    'vat122' => 'НДС 22/122 — расчётная, для предоплаты',
                    'vat110' => 'НДС 10/110 — расчётная, для предоплаты',
                    'vat107' => 'НДС 7/107 — расчётная, для предоплаты',
                    'vat105' => 'НДС 5/105 — расчётная, для предоплаты',
                    'vat20' => 'НДС 20% — устаревшая, до 2026 года',
                    'vat120' => 'НДС 20/120 — устаревшая, до 2026 года',
                ],
            ],
        ]);

        $this->addSettingsField([
            'label' => 'Описание к оплате',
            'type' => 'text',
            'name' => 'description',
        ]);

        // успешная оплата
        $this
            ->map([
                'methods' => ['get', 'post'],
                'pattern' => '/cart/done/rb/success',
                'handler' => \Plugin\RobokassaPayment\Actions\SuccessAction::class,
            ])
            ->setName('common:rb:success');

        // не успешная оплата
        $this
            ->map([
                'methods' => ['get', 'post'],
                'pattern' => '/cart/done/rb/error',
                'handler' => \Plugin\RobokassaPayment\Actions\ErrorAction::class,
            ])
            ->setName('common:rb:error');

        // результат
        $this
            ->map([
                'methods' => ['get', 'post'],
                'pattern' => '/cart/done/rb/result',
                'handler' => \Plugin\RobokassaPayment\Actions\ResultAction::class,
            ])
            ->setName('common:rb:result');
    }

    public function getRedirectURL(CatalogOrder $order): string
    {
        $login = $this->parameter('RobokassaPaymentPlugin_login', '');
        $password = $this->parameter('RobokassaPaymentPlugin_password_1', '');

        $receipt = [
            'sno' => $this->parameter('RobokassaPaymentPlugin_sno', 'osn'),
            'items' => [],
        ];

        foreach ($order->products as $product) {
            if ($product->totalPrice() > 0) {
                $receipt['items'][] = [
                    'name' => mb_substr($product->title, 0, 128),
                    'quantity' => $product->totalCount(),
                    'cost' => round($product->totalPrice(), 2),
                    'sum' => round($product->totalSum(), 2),
                    'tax' => $this->parameter('RobokassaPaymentPlugin_tax', 'none'),
                ];
            }
        }

        $sum = round($order->totalSum(), 2);

        // the signature takes the receipt url-encoded once, the query string encodes that value again
        $receipt = rawurlencode(json_encode($receipt, JSON_UNESCAPED_UNICODE));

        return 'https://auth.robokassa.ru/Merchant/Index.aspx?' . http_build_query([
            'MerchantLogin' => $login,
            'OutSum' => $sum,
            'InvoiceID' => $order->serial,
            'Description' => $this->parameter('RobokassaPaymentPlugin_description', ''),
            'Receipt' => $receipt,
            'SignatureValue' => md5(implode(':', [$login, $sum, $order->serial, $receipt, $password])),
        ], '', '&', PHP_QUERY_RFC3986);
    }
}
