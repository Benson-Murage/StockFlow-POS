<?php

namespace App\Exceptions;

class BusinessException extends \RuntimeException {}

class InventoryException extends \RuntimeException {}

class PaymentException extends \RuntimeException {}

class PurchaseException extends \RuntimeException {}

class BusinessValidationException extends ValidationException {}
