<?php

declare(strict_types=1);

namespace App\Support\Demo;

use App\Modules\Listings\Actions\Publication;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingCategory;
use App\Modules\Listings\Models\ListingPlan;
use App\Modules\Listings\Support\Photos;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * The demo newsroom's events, classifieds and jobs: invented, like everything
 * in Gazeta Deltei. Built with the module's own publishing step, so expiry,
 * promotion and the public pages work as for a real newsroom.
 */
final readonly class GazetaDelteiListings
{
    /** @var array<string, array<string, array{ro: string, en: string}>> */
    private const array CATEGORIES = [
        'event' => [
            'concerte' => ['ro' => 'Concerte', 'en' => 'Concerts'],
            'targuri' => ['ro' => 'Târguri', 'en' => 'Fairs'],
            'comunitate' => ['ro' => 'Comunitate', 'en' => 'Community'],
            'natura' => ['ro' => 'Natură', 'en' => 'Nature'],
        ],
        'classified' => [
            'imobiliare' => ['ro' => 'Imobiliare', 'en' => 'Property'],
            'barci' => ['ro' => 'Bărci și pescuit', 'en' => 'Boats and fishing'],
            'auto' => ['ro' => 'Auto', 'en' => 'Cars'],
            'casa' => ['ro' => 'Casă și grădină', 'en' => 'Home and garden'],
        ],
        'job' => [
            'productie' => ['ro' => 'Producție', 'en' => 'Production'],
            'turism' => ['ro' => 'Turism', 'en' => 'Tourism'],
            'sanatate' => ['ro' => 'Sănătate', 'en' => 'Health'],
        ],
    ];

    /** @var list<array<string, mixed>> what an author can choose from, per type */
    private const array PLANS = [
        ['type' => 'event', 'name' => ['ro' => 'Gratuit', 'en' => 'Free'], 'price' => 0, 'photos' => 1, 'position' => 0],
        ['type' => 'event', 'name' => ['ro' => 'Promovat', 'en' => 'Promoted'], 'description' => ['ro' => 'Pentru evenimente cu bilete.', 'en' => 'For events with tickets.'], 'price' => 4900, 'member_price' => 2900, 'photos' => 3, 'featured_days' => 7, 'position' => 1],
        ['type' => 'classified', 'name' => ['ro' => 'Gratuit', 'en' => 'Free'], 'price' => 0, 'days' => 30, 'photos' => 3, 'max_active' => 3, 'position' => 0],
        ['type' => 'classified', 'name' => ['ro' => 'Extins', 'en' => 'Extended'], 'price' => 2500, 'member_price' => 0, 'days' => 60, 'photos' => 10, 'featured_days' => 7, 'position' => 1],
        ['type' => 'job', 'name' => ['ro' => 'Standard', 'en' => 'Standard'], 'price' => 9900, 'days' => 30, 'photos' => 1, 'is_featured' => true, 'position' => 0],
        ['type' => 'job', 'name' => ['ro' => 'Promovat', 'en' => 'Promoted'], 'price' => 19900, 'days' => 45, 'photos' => 1, 'featured_days' => 14, 'position' => 1],
    ];

    /** The same listings in the English edition: the words, over each row's own dates and prices. */
    private const array ENGLISH = [
        'event' => [
            ['title' => 'Charity concert for the families of Crișan', 'venue' => 'Tulcea House of Culture', 'organiser' => 'Delta Unită Association',
                'body' => "Bands from Tulcea and Sulina play for the families who lost their homes to this spring’s high water.\n\nEntry is free, with a collection at the door. The association passes the money to the 14 families in Crișan and publishes what was spent."],
            ['title' => 'Fish and local produce market', 'venue' => 'The Danube promenade', 'organiser' => 'Tulcea Town Hall',
                'body' => "Fishermen and growers from the Delta sell directly: fresh and smoked fish, honey, cheese and jams.\n\nThe market is held every week, except on days with a weather warning."],
            ['title' => 'Birdwatching trip to Lake Fortuna', 'venue' => 'Maliuc landing stage', 'organiser' => 'Delta Ornithology Club',
                'body' => "A morning by boat along the channels to Lake Fortuna, with a guide from the club. Places for 12 people; binoculars can be borrowed.\n\nDress in layers: mornings on the water are cold even in the warm season."],
            ['title' => 'Public meeting: the flood defence plan', 'venue' => 'The village hall', 'organiser' => 'Crișan Local Council',
                'body' => 'The town hall presents its plan for the dykes in the area and answers questions. Residents can hand in written proposals until the meeting.'],
            ['title' => 'An evening of Lipovan music', 'venue' => 'The Old Believers’ church, in the yard', 'organiser' => 'The Lipovan Russian Community of Jurilovca',
                'body' => 'The community choir sings traditional songs, followed by a meal of fishermen’s dishes. The ticket includes the meal.'],
            ['title' => 'Online workshop: how to claim compensation after a flood',
                'body' => 'A lawyer explains the steps for insurance and for state aid, which papers to keep, and the deadlines. Ask your questions in the chat.'],
        ],
        'classified' => [
            ['title' => 'House with a pontoon, Murighiol, 80 m²',
                'body' => "Brick house, renovated in 2022, with three rooms, a kitchen and a bathroom. Its own pontoon on the channel, and a 600 m² yard.\n\nPapers in order, entered in the land register. Viewings at weekends."],
            ['title' => 'Fishing boat, 4.5 m, with a 25 HP engine',
                'body' => "Fibreglass boat with a four-stroke engine serviced this year. Sold with a trailer and two oars.\n\nCan be seen on the water, in Sulina."],
            ['title' => 'Firewood, dry acacia',
                'body' => 'Acacia, cut and split, dried for a year. The price is for one stacked cubic metre; free delivery in Tulcea from three metres.'],
            ['title' => 'Two-room flat to rent, near the promenade',
                'body' => "Third floor of four, furnished, with its own boiler. Contract for at least a year, one month’s deposit.\n\nNo pets."],
            ['title' => 'Free to collect: kitchen units',
                'body' => 'Kitchen units in good condition, to be collected from my home by the end of the month.'],
            ['title' => 'Wanted: boat trailer',
                'body' => 'Looking for a registered trailer for a 5 m boat. I can pay up to the amount above, depending on condition.'],
        ],
        'job' => [
            ['title' => 'Production line operator (80 positions)', 'employer' => 'Babadag Cannery',
                'body' => "The cannery is hiring for the autumn season and for permanent posts. No experience needed; training is given at the start.\n\nWe offer transport from Tulcea and the villages around, a hot meal and production bonuses."],
            ['title' => 'Boat tour guide, 2027 season', 'employer' => 'Lotca Guesthouse',
                'body' => "We are looking for two guides for our boat tours, from April to October. A boat licence is required; English is an advantage.\n\nAccommodation is provided at the guesthouse."],
            ['title' => 'Nurse, village clinic', 'employer' => 'Crișan Town Hall',
                'body' => 'A competition for one post of general nurse. Applications are handed in at the town hall registry; the full conditions are in the official notice.'],
            ['title' => 'Cook for a fish restaurant', 'employer' => 'Cherhana Restaurant',
                'body' => 'A fish restaurant is looking for a weekend cook. Working days are Friday to Sunday.'],
        ],
    ];

    public function __construct(private Publication $publication, private Photos $photos) {}

    /** @return int how many listings were built */
    public function build(?int $userId = null): int
    {
        $categories = [];

        foreach (self::CATEGORIES as $type => $names) {
            foreach (array_keys($names) as $position => $slug) {
                $categories[$type][$slug] = ListingCategory::query()->create(['type' => $type, 'name' => $names[$slug], 'slug' => $slug, 'position' => $position])->id;
            }
        }

        ListingPlan::query()->delete();

        foreach (self::PLANS as $plan) {
            ListingPlan::query()->create($plan);
        }

        $today = CarbonImmutable::now(config()->string('app.timezone'))->startOfDay();
        $seed = 0;
        $built = 0;

        foreach (['event' => $this->events($today), 'classified' => $this->classifieds(), 'job' => $this->jobs($today)] as $type => $rows) {
            foreach ($rows as $index => $row) {
                $english = [...$row, ...self::ENGLISH[$type][$index], 'locale' => 'en', 'contact_name' => 'Gazeta Deltei newsroom'];

                foreach ([$row, $english] as $listing) {
                    $this->make($type, $categories[$type], $listing, $userId, $seed);
                    $built++;
                }

                $seed++;
            }
        }

        return $built;
    }

    /**
     * One listing: the row's own fields, plus its category, an optional
     * illustration ("scene") and promotion days, then published.
     *
     * @param  array<string, int>  $categories  the type's categories by slug
     * @param  array<string, mixed>  $row
     */
    private function make(string $type, array $categories, array $row, ?int $userId, int $seed): void
    {
        $category = is_string($row['category'] ?? null) ? ($categories[$row['category']] ?? null) : null;
        $scene = is_string($row['scene'] ?? null) ? $row['scene'] : null;
        $featured = is_int($row['featured'] ?? null) ? $row['featured'] : 0;
        unset($row['category'], $row['scene'], $row['featured']);

        $listing = new Listing;

        foreach ([
            'type' => $type,
            'status' => 'pending',
            'locale' => 'ro',
            'category_id' => $category,
            'slug' => Str::slug(is_string($row['title'] ?? null) ? $row['title'] : ''),
            'user_id' => $userId,
            'contact_name' => 'Redacția Gazeta Deltei',
            'contact_email' => 'anunturi@gazeta-deltei.test',
            'country' => 'RO',
            'region' => 'Tulcea',
            'featured_days' => $featured,
            'submitted_at' => now(),
            ...$row,
        ] as $field => $value) {
            $listing->setAttribute($field, $value);
        }

        $listing->save();

        if ($scene !== null) {
            $path = sys_get_temp_dir().'/nf-demo-listing-'.bin2hex(random_bytes(6)).'.jpg';
            file_put_contents($path, SampleImages::scene($scene, 40 + $seed));
            $this->photos->add($listing, [new UploadedFile($path, 'anunt.jpg', 'image/jpeg', null, true)]);
        }

        $this->publication->publish($listing);
    }

    /** @return list<array<string, mixed>> */
    private function events(CarbonImmutable $today): array
    {
        $saturday = $today->next(CarbonImmutable::SATURDAY);

        return [
            ['category' => 'concerte', 'title' => 'Concert caritabil pentru familiile din Crișan', 'venue' => 'Casa de Cultură Tulcea', 'street' => 'Str. Isaccei 20', 'locality' => 'Tulcea', 'latitude' => 45.178, 'longitude' => 28.805, 'starts_at' => $saturday->setTime(19, 0), 'ends_at' => $saturday->setTime(21, 30), 'price' => 0, 'organiser' => 'Asociația Delta Unită', 'featured' => 7,
                'body' => "Trupe din Tulcea și din Sulina cântă pentru familiile care și-au pierdut casele la apele mari din primăvară.\n\nIntrarea este liberă; la ușă se strâng donații. Banii ajung la cele 14 familii din Crișan prin asociație, care publică lista cheltuielilor."],
            ['category' => 'targuri', 'title' => 'Târgul de pește și produse locale', 'venue' => 'Faleza Dunării', 'locality' => 'Tulcea', 'starts_at' => $today->addDays(2)->setTime(9, 0), 'ends_at' => $today->addDays(2)->setTime(15, 0), 'price' => 0, 'recurrence' => 'weekly', 'recurrence_until' => $today->addMonths(3), 'organiser' => 'Primăria Tulcea',
                'body' => "Pescari și producători din Deltă vând direct: pește proaspăt și afumat, miere, brânzeturi și dulcețuri.\n\nTârgul se ține în fiecare săptămână, cu excepția zilelor cu cod de vreme rea."],
            ['category' => 'natura', 'title' => 'Tură de observat păsări la lacul Fortuna', 'venue' => 'Debarcaderul Maliuc', 'locality' => 'Maliuc', 'starts_at' => $today->addDays(5)->setTime(6, 30), 'ends_at' => $today->addDays(5)->setTime(11, 0), 'price' => 12000, 'currency' => 'RON', 'ticket_url' => 'https://example.org/bilete-fortuna', 'organiser' => 'Clubul Ornitologic Delta',
                'body' => "O dimineață cu barca pe canalele dinspre lacul Fortuna, cu un ghid al clubului. Locuri pentru 12 persoane; binoclurile se împrumută.\n\nÎmbrăcați-vă în straturi: dimineața pe apă e rece chiar și în sezonul cald."],
            ['category' => 'comunitate', 'title' => 'Ședință publică: planul de apărare împotriva inundațiilor', 'venue' => 'Căminul cultural', 'street' => 'Str. Principală 1', 'locality' => 'Mila 23', 'starts_at' => $today->addDays(9)->setTime(17, 0), 'ends_at' => $today->addDays(9)->setTime(19, 0), 'price' => 0, 'organiser' => 'Consiliul Local Crișan',
                'body' => 'Primăria prezintă planul pentru digurile din zonă și răspunde la întrebări. Locuitorii pot depune propuneri scrise până la ședință.'],
            ['category' => 'concerte', 'title' => 'Seară de muzică lipovenească', 'venue' => 'Biserica de rit vechi, curtea', 'locality' => 'Jurilovca', 'starts_at' => $today->addDays(16)->setTime(18, 0), 'price' => 2500, 'currency' => 'RON', 'organiser' => 'Comunitatea Rușilor Lipoveni Jurilovca',
                'body' => 'Corul comunității cântă piese tradiționale, urmate de o masă cu preparate pescărești. Biletul include masa.'],
            ['category' => 'comunitate', 'title' => 'Atelier online: cum ceri despăgubiri după inundații', 'online' => true, 'online_url' => 'https://example.org/atelier-despagubiri', 'starts_at' => $today->addDays(4)->setTime(18, 30), 'ends_at' => $today->addDays(4)->setTime(19, 30), 'price' => 0, 'organiser' => 'Gazeta Deltei',
                'body' => 'Un jurist explică pașii pentru asigurare și pentru ajutorul de la stat, ce acte trebuie păstrate și termenele. Întrebările se pun în chat.'],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function classifieds(): array
    {
        return [
            ['category' => 'imobiliare', 'title' => 'Casă cu ponton, Murighiol, 80 m²', 'offer' => 'sale', 'seller' => 'private', 'locality' => 'Murighiol', 'price' => 6500000, 'currency' => 'EUR', 'negotiable' => true, 'scene' => 'harbour', 'contact_phone' => '0740 000 111', 'featured' => 7,
                'body' => "Casă din cărămidă, renovată în 2022, cu trei camere, bucătărie și baie. Ponton propriu pe canal, curte de 600 m².\n\nActe la zi, intabulată. Vizionări în weekend."],
            ['category' => 'barci', 'title' => 'Barcă de pescuit 4,5 m cu motor de 25 CP', 'offer' => 'sale', 'seller' => 'private', 'locality' => 'Sulina', 'price' => 1450000, 'currency' => 'RON', 'scene' => 'harbour',
                'body' => "Barcă din fibră, motor în patru timpi revizuit anul acesta. Se vinde cu remorcă și două vâsle.\n\nSe poate vedea pe apă, la Sulina."],
            ['category' => 'casa', 'title' => 'Lemne de foc, salcâm uscat', 'offer' => 'sale', 'seller' => 'business', 'locality' => 'Tulcea', 'price' => 35000, 'currency' => 'RON', 'scene' => 'field',
                'body' => 'Salcâm tăiat și despicat, uscat un an. Prețul este pentru un metru ster; transport gratuit în Tulcea pentru minimum trei metri.'],
            ['category' => 'imobiliare', 'title' => 'Apartament 2 camere de închiriat, zona Faleză', 'offer' => 'rent', 'seller' => 'private', 'locality' => 'Tulcea', 'price' => 230000, 'currency' => 'RON', 'scene' => 'town',
                'body' => "Etajul 3 din 4, mobilat, centrală proprie. Contract pe minimum un an, o garanție.\n\nNu se acceptă animale."],
            ['category' => 'casa', 'title' => 'Ofer gratuit: mobilă de bucătărie', 'offer' => 'free', 'seller' => 'private', 'locality' => 'Mahmudia', 'scene' => 'town',
                'body' => 'Corpuri de bucătărie în stare bună, se ridică de la domiciliu până la sfârșitul lunii.'],
            ['category' => 'auto', 'title' => 'Caut remorcă pentru barcă', 'offer' => 'wanted', 'seller' => 'private', 'locality' => 'Tulcea', 'price' => 300000, 'currency' => 'RON',
                'body' => 'Caut remorcă înmatriculată pentru o barcă de 5 m. Ofer până la suma de mai sus, în funcție de stare.'],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function jobs(CarbonImmutable $today): array
    {
        return [
            ['category' => 'productie', 'title' => 'Operator linie de producție (80 de posturi)', 'employer' => 'Fabrica de conserve Babadag', 'employment' => 'full_time', 'locality' => 'Babadag', 'price' => 380000, 'price_max' => 450000, 'price_unit' => 'month', 'currency' => 'RON', 'deadline' => $today->addDays(20), 'featured' => 7,
                'body' => "Fabrica angajează pentru sezonul de toamnă și pe termen nedeterminat. Nu este nevoie de experiență; instruirea se face la angajare.\n\nOferim transport din Tulcea și din comunele din jur, masă caldă și bonusuri de producție."],
            ['category' => 'turism', 'title' => 'Ghid turistic cu barca, sezonul 2027', 'employer' => 'Pensiunea Lotca', 'employment' => 'temporary', 'locality' => 'Crișan', 'price' => 6000, 'price_unit' => 'hour', 'currency' => 'RON', 'deadline' => $today->addDays(45),
                'body' => "Căutăm doi ghizi pentru turele cu barca, din aprilie până în octombrie. Permis de conducere ambarcațiuni obligatoriu; engleza este un avantaj.\n\nCazare asigurată în pensiune."],
            ['category' => 'sanatate', 'title' => 'Asistent medical, dispensarul comunal', 'employer' => 'Primăria Comunei Crișan', 'employment' => 'full_time', 'locality' => 'Crișan', 'price' => 520000, 'price_unit' => 'month', 'currency' => 'RON', 'apply_url' => 'https://example.org/concurs-asistent',
                'body' => 'Concurs pentru un post de asistent medical generalist. Dosarele se depun la registratura primăriei; condițiile complete sunt în anunțul oficial.'],
            ['category' => 'turism', 'title' => 'Bucătar pentru restaurant pescăresc', 'employer' => 'Restaurant Cherhana', 'employment' => 'part_time', 'locality' => 'Jurilovca',
                'body' => 'Restaurant cu specific pescăresc caută bucătar pentru weekend. Program de vineri până duminică.'],
        ];
    }
}
