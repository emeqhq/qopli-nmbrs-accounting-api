<?php

declare(strict_types=1);

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsedIn('Qopli\NmbrsAccountingApi');

arch('strict types declared everywhere')
    ->expect('Qopli\NmbrsAccountingApi')
    ->toUseStrictTypes();

arch('the SDK never imports Hub models or Laravel')
    ->expect('Qopli\NmbrsAccountingApi')
    ->not->toUse(['App', 'Illuminate']);
