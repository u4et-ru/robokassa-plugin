<?php declare(strict_types=1);

namespace Plugin\RobokassaPayment\Actions;

use App\Application\Actions\Cup\Catalog\CatalogAction;
use App\Domain\Service\Catalog\Exception\OrderNotFoundException;

class ResultAction extends CatalogAction
{
    protected function action(): \Slim\Psr7\Response
    {
        $sum = (string) $this->getParam('OutSum', '');
        $serial = (string) $this->getParam('InvId', '');
        $signature = (string) $this->getParam('SignatureValue', '');
        $password = $this->parameter('RobokassaPaymentPlugin_password_2', '');

        // without a password anyone can compute the signature
        if ($password === '' || !hash_equals(md5(implode(':', [$sum, $serial, $password])), strtolower($signature))) {
            return $this->respondWithText('bad sign')->withStatus(400);
        }

        try {
            $order = $this->catalogOrderService->read(['serial' => $serial]);
        } catch (OrderNotFoundException $e) {
            return $this->respondWithText('order not found')->withStatus(404);
        }

        $this->container->get(\App\Application\PubSub::class)->publish('plugin:order:payment', $order);

        // Robokassa takes the notification as delivered only by this answer
        return $this->respondWithText('OK' . $serial);
    }
}
