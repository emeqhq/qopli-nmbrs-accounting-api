<?php

declare(strict_types=1);

namespace Qopli\NmbrsAccountingApi\Enums;

/**
 * De server waarop de administratie staat. Btw-codes en grootboekrekeningen verschillen per land.
 */
enum Server: string
{
    case Netherlands = 'nl';
    case Belgium     = 'be';

    public function baseUrl(): string
    {
        return "https://api.yukiworks.{$this->value}/ws/";
    }
}
