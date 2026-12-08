<?php

namespace App\Services;

use RuntimeException;

/**
 * Pembayaran online tidak bisa dipakai karena konfigurasi Xendit belum lengkap.
 */
class PaymentGatewayUnavailableException extends RuntimeException {}
