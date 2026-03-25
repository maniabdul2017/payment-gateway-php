<?php

declare(strict_types=1);

namespace EveryPay\Http\Controllers;

use EveryPay\Http\Request;
use EveryPay\Http\Response;
use EveryPay\Services\ChargeService;

class ChargeController
{
    public function __construct(
        private readonly ChargeService $chargeService,
    ) {}

    public function store(Request $request): Response
    {
        $merchant = $request->getMerchant();
        $data     = $request->getBody();

        if (empty($data['amount'])) {
            return Response::validationError('Amount is required');
        }

        if ($merchant->psp === 'fakeStripe') {
            $required = ['card_number', 'cvv', 'expiry_month', 'expiry_year'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    return Response::validationError(
                        "Field {$field} is required for fakeStripe"
                    );
                }
            }
        }

        if ($merchant->psp === 'fakePaypal') {
            $required = ['email', 'password'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    return Response::validationError(
                        "Field {$field} is required for fakePaypal"
                    );
                }
            }
        }

        try {
            $charge = $this->chargeService->charge($merchant, $data);

            return Response::created([
                'charge_id'       => $charge->id,
                'status'          => $charge->status,
                'amount'          => $charge->amount,
                'currency'        => $charge->currency,
                'psp'             => $charge->psp,
                'idempotency_key' => $charge->idempotencyKey,
                'created_at'      => $charge->createdAt,
            ]);

        } catch (\InvalidArgumentException $e) {
            return Response::validationError($e->getMessage());
        } catch (\Exception $e) {
          error_log('Charge error: ' . $e->getMessage());
            return Response::serverError();
        }
    }
}