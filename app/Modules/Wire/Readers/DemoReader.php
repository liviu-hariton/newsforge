<?php

declare(strict_types=1);

namespace App\Modules\Wire\Readers;

use App\Modules\Wire\Contracts\WireReader;
use App\Modules\Wire\Data\WireItemData;

/** The demo wire: a few fixed items, without fetching anything. */
final class DemoReader implements WireReader
{
    public function read(string $body): array
    {
        $now = now()->toImmutable()->startOfHour();

        return [
            new WireItemData('demo:1', 'Guvernul aprobă bugetul pentru reabilitarea digurilor din Delta Dunării', 'Fondurile acoperă 42 de kilometri de diguri în județul Tulcea.', "Guvernul a aprobat miercuri finanțarea pentru reabilitarea a 42 de kilometri de diguri.\n\nLucrările încep în primăvară, potrivit ministerului.", 'Agenția demo', null, $now->subHour(), 'ro', ['20000593']),
            new WireItemData('demo:2', 'Cod galben de ploi în jumătate de țară', 'Meteorologii anunță cantități de apă de până la 40 l/mp.', "Administrația Națională de Meteorologie a emis un cod galben de ploi pentru 20 de județe.\n\nAvertizarea este valabilă până joi dimineață.", 'Agenția demo', null, $now->subHours(2), 'ro', ['20001131']),
        ];
    }
}
