<?php

return [
    /*
     * Gateway bayar online: "xendit", atau "simulasi" untuk demo tanpa akun gateway.
     * Simulasi hanya bisa aktif di APP_ENV local atau testing (lihat PaymentGateway::isSimulation()).
     */
    'gateway' => env('PAYMENT_GATEWAY', 'xendit'),
];
