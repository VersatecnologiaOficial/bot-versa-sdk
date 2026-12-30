<?php

declare(strict_types=1);

namespace Versa\VersaBot\Tests {
    /** Guarda as esperas pedidas pelo SDK, para os testes não dormirem de verdade. */
    final class EsperaFalsa
    {
        /** @var list<int> */
        public static array $segundos = [];
    }
}

namespace Versa\VersaBot {
    use Versa\VersaBot\Tests\EsperaFalsa;

    /** Substitui o sleep() global dentro do namespace do SDK, usado onde não há o Sleep do Laravel. Só é carregada nos testes. */
    function sleep(int $segundos): int
    {
        EsperaFalsa::$segundos[] = $segundos;

        return 0;
    }
}
