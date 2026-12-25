<?php declare(strict_types=1);

namespace Plugin\RobokassaPayment\Actions;

use App\Application\Actions\Cup\Catalog\CatalogAction;
use App\Domain\Service\Catalog\Exception\OrderNotFoundException;

class SuccessAction extends CatalogAction
{
    protected function action(): \Slim\Psr7\Response
    {
        // only returns the customer, the payment is confirmed by ResultAction
        $default = [
            'InvId' => 0,
        ];
        $data = array_merge($default, $this->getParams());

        try {
            $order = $this->catalogOrderService->read(['serial' => $data['InvId']]);

            if ($order) {
                return $this->respondWithRedirect('/cart/done/' . $order->uuid);
            }
        } catch (OrderNotFoundException $e) {
            // nothing
        }

        return $this->respondWithRedirect('/');
    }
}
