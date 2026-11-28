<?php

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\Enums;

/**
 * Represents the type of a TradeLocker balance transaction.
 */
enum TransactionTypeEnum: string
{
    case Deposit    = 'deposit';
    case Withdrawal = 'withdrawal';
    case Balance = 'BALANCE';
    case Credit = 'CREDIT';
}
