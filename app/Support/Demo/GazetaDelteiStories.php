<?php

declare(strict_types=1);

namespace App\Support\Demo;

/**
 * The demo newsroom's stories: invented events in the Danube Delta, with
 * invented people. Body blocks use a small shorthand that GazetaDeltei
 * turns into the editor's document: "p:" paragraph, "h:" subheading,
 * "q:" pull quote ("text|who"), "f:" fact box ("title|item|item").
 */
final class GazetaDelteiStories
{
    /**
     * @return list<array{key: string, section: string, genre: string, headline: string, standfirst: string, authors: list<string>, tags: list<string>, topics?: list<string>, scene: string, seed: int, caption: string, alt: string, hours: int, premium?: bool, genre_data?: array<string, mixed>, body: list<string>}>
     */
    public static function all(): array
    {
        return [
            [
                'key' => 'mila-23', 'section' => 'delta', 'genre' => 'news', 'hours' => 5,
                'headline' => 'La Mila 23, oamenii își mută casele cu un metru mai sus în fiecare deceniu',
                'standfirst' => 'Satul pescăresc trăiește de un secol cu apa la prag. Am petrecut o săptămână cu familiile care nu vor să plece.',
                'authors' => ['ioana', 'radu'], 'tags' => ['Mila 23', 'Delta Dunării', 'Schimbări climatice'], 'topics' => ['sate-pe-apa'],
                'scene' => 'delta', 'seed' => 1, 'caption' => 'Gheorghe Ivanov, 71 de ani, pe pontonul pe care l-a ridicat de trei ori.', 'alt' => 'O casă de lemn pe piloni, la marginea apei, între trestii',
                'body' => [
                    'p:Dimineața, la Mila 23, apa e atât de liniștită încât casele par așezate pe o oglindă. Gheorghe Ivanov își bea cafeaua pe ponton și numără scândurile pe care le va schimba înainte de iarnă.',
                    'p:În ultimii cincizeci de ani, nivelul mediu al apei în zonă a crescut constant, iar familiile s-au adaptat cum au putut: piloni noi, praguri înalte, grădini mutate pe pontoane.',
                    'q:Nu ne e frică de apă. Ne e frică să rămânem singuri aici.|Elena Ivanov, 68 de ani',
                    'h:Un sat care se mută pe verticală',
                    'p:Primăria nu are bani pentru diguri noi. Oamenii își finanțează singuri pilonii, din economiile de la pescuit și din banii trimiși de copiii plecați la muncă în străinătate.',
                    'f:Mila 23 în cifre|480 de locuitori|40 de centimetri: creșterea apei într-o singură noapte, vinerea trecută|3 ridicări ale casei familiei Ivanov din 1985',
                    'p:Seara, când se aprind becurile pe pontoane, satul pare mai mare decât este. Gheorghe închide ușa și verifică, din obișnuință, nivelul apei de la ultima treaptă.',
                ],
            ],
            [
                'key' => 'ape-sulina', 'section' => 'mediu', 'genre' => 'news', 'hours' => 2,
                'headline' => 'Apele Dunării au crescut cu 40 de centimetri într-o noapte pe brațul Sulina',
                'standfirst' => 'Hidrologii prevăd o creștere până la sfârșitul săptămânii. Autoritățile au ridicat alerta la cod galben.',
                'authors' => ['mihai'], 'tags' => ['Sulina', 'Inundații', 'Delta Dunării'], 'topics' => ['ape-mari'],
                'scene' => 'harbour', 'seed' => 2, 'caption' => 'Cheiul din Sulina, joi dimineață, cu apa la nivelul pontoanelor.', 'alt' => 'Nave ancorate la un chei, cu apa foarte aproape de marginea cheiului',
                'body' => [
                    'p:Nivelul Dunării la Sulina a crescut cu 40 de centimetri în noaptea de miercuri spre joi, potrivit măsurătorilor de la postul hidrometric din port. Este cea mai rapidă creștere din această primăvară.',
                    'p:Hidrologii spun că debitul fluviului va continua să crească până duminică, pe fondul ploilor abundente din amonte. Cota de atenție ar putea fi depășită în weekend.',
                    'h:Ce urmează',
                    'p:Comitetul pentru situații de urgență s-a întrunit joi și a cerut pompierilor să verifice digurile din zonele joase. Localnicii sunt rugați să-și urce bunurile de valoare la etaj și să urmărească anunțurile oficiale.',
                    'p:Revenim cu informații pe măsură ce situația evoluează.',
                ],
            ],
            [
                'key' => 'evacuare-crisan', 'section' => 'delta', 'genre' => 'news', 'hours' => 9,
                'headline' => 'Pompierii au evacuat preventiv 60 de familii din Crișan',
                'standfirst' => 'Oamenii au fost duși la școala din sat și la rude. Nimeni nu a fost rănit.',
                'authors' => ['radu'], 'tags' => ['Crișan', 'Inundații'], 'topics' => ['ape-mari'],
                'scene' => 'delta', 'seed' => 3, 'caption' => 'Bărci ale pompierilor pe canalul principal din Crișan.', 'alt' => 'Trestii înalte pe malul unui canal, cu o casă în depărtare',
                'body' => [
                    'p:Șaizeci de familii din Crișan au plecat de acasă joi după-amiază, la recomandarea pompierilor, după ce apa a acoperit drumul dintre sat și debarcader.',
                    'p:Cele mai multe au fost găzduite de rude din satele vecine. Pentru restul, primăria a pregătit sala de sport a școlii, cu paturi, apă și mâncare caldă.',
                    'q:Am luat actele, medicamentele și pisica. Restul l-am urcat în pod.|Maria Cozma, 54 de ani',
                    'p:Pompierii spun că evacuarea este preventivă și că oamenii se vor putea întoarce când apa scade sub cota de atenție.',
                ],
            ],
            [
                'key' => 'cota-inundatie', 'section' => 'mediu', 'genre' => 'explainer', 'hours' => 20,
                'headline' => 'Ce înseamnă cota de atenție, cota de inundație și când se dă alerta',
                'standfirst' => 'Trei praguri, trei culori de cod. Pe scurt, ce urmăresc hidrologii și ce trebuie să faci tu la fiecare.',
                'authors' => ['mihai'], 'tags' => ['Inundații', 'Ghid'], 'topics' => ['ape-mari'],
                'scene' => 'harbour', 'seed' => 4, 'caption' => 'Mira hidrometrică din portul Tulcea.', 'alt' => 'Un port cu macarale și nave, sub cer senin',
                'body' => [
                    'p:Hidrologii măsoară nivelul apei la posturi fixe de-a lungul fluviului. Pentru fiecare post există trei praguri stabilite din istoricul inundațiilor din zonă.',
                    'h:Cota de atenție',
                    'p:Apa a ajuns la un nivel la care poate crea probleme locale: drumuri de pe mal acoperite, beciuri inundate. E momentul să urmărești anunțurile și să-ți pregătești un rucsac cu acte și medicamente.',
                    'h:Cota de inundație',
                    'p:Apa poate ieși din albie și poate ajunge la case. Autoritățile pot recomanda evacuarea zonelor joase.',
                    'h:Cota de pericol',
                    'p:Sunt amenințate localități întregi. Evacuarea devine obligatorie acolo unde o decid autoritățile.',
                    'f:Ce faci acum|Salvează numerele de urgență în telefon|Pregătește un rucsac cu acte, medicamente și încărcător|Află unde e cel mai apropiat loc de adăpost',
                ],
            ],
            [
                'key' => 'buget-2027', 'section' => 'politica', 'genre' => 'news', 'hours' => 30,
                'headline' => 'Consiliul local a aprobat bugetul pe 2027: drumurile iau o treime din bani',
                'standfirst' => 'Proiectul a trecut cu 15 voturi pentru și 6 împotrivă, după o ședință de patru ore.',
                'authors' => ['ana'], 'tags' => ['Buget', 'Consiliul local'],
                'scene' => 'meeting', 'seed' => 5, 'caption' => 'Ședința de consiliu de marți seara.', 'alt' => 'Consilieri așezați la o masă lungă, în fața unui ecran',
                'body' => [
                    'p:Consilierii locali au aprobat marți seara bugetul orașului pe 2027, după o ședință de patru ore în care opoziția a cerut, fără succes, mai mulți bani pentru spital.',
                    'p:Din cele 410 milioane de lei, aproape o treime merg la reparații de drumuri și la două poduri noi peste canal. Educația primește 18%, iar sănătatea 7%.',
                    'q:Un oraș în care nu poți ajunge la spital nu are nevoie de un spital mai mare. Are nevoie de drumuri.|un consilier al majorității',
                    'p:Opoziția a anunțat că va contesta în instanță alocarea pentru poduri, pe motiv că studiile de fezabilitate nu au fost încă publicate.',
                ],
            ],
            [
                'key' => 'buget-rectificat', 'section' => 'economie', 'genre' => 'analysis', 'hours' => 52, 'premium' => true,
                'headline' => 'Bugetul rectificat: unde se duc banii și cine pierde',
                'standfirst' => 'Am comparat, linie cu linie, bugetul din ianuarie cu cel rectificat. Trei programe au pierdut aproape tot.',
                'authors' => ['mihai', 'ana'], 'tags' => ['Buget', 'Bani publici'],
                'scene' => 'meeting', 'seed' => 6, 'caption' => 'Documentele bugetului, la registratura primăriei.', 'alt' => 'O sală de ședințe cu oameni la o masă',
                'body' => [
                    'p:Rectificarea bugetară votată luna trecută a mutat 38 de milioane de lei între capitole. La prima vedere, totalul a rămas aproape neschimbat. Diferența e în detalii.',
                    'p:Am cerut primăriei, în baza legii accesului la informații publice, execuția bugetară pe primele nouă luni și am comparat-o cu cele două versiuni ale bugetului.',
                    'h:Cine câștigă',
                    'p:Cele mai mari creșteri merg la iluminatul public, care primește de trei ori mai mulți bani decât în ianuarie, și la un contract de amenajare a falezei semnat în august.',
                    'h:Cine pierde',
                    'p:Programul de burse pentru elevi a pierdut 80% din bani. Centrul de zi pentru vârstnici și reparațiile la două grădinițe au fost amânate pentru anul viitor.',
                    'p:Primăria spune că amânările sunt temporare și că banii vor reveni la rectificarea din decembrie, dacă încasările din taxe vor fi cele estimate.',
                ],
            ],
            [
                'key' => 'pescari-prohibitie', 'section' => 'economie', 'genre' => 'news', 'hours' => 75,
                'headline' => 'Pescarii din Delta cer o perioadă de prohibiție mai scurtă',
                'standfirst' => 'Asociațiile spun că 60 de zile fără pescuit îi lasă fără venit. Biologii avertizează că stocurile de pește scad.',
                'authors' => ['ioana'], 'tags' => ['Pescuit', 'Delta Dunării'],
                'scene' => 'harbour', 'seed' => 7, 'caption' => 'Bărci de pescari trase la mal în Jurilovca.', 'alt' => 'Bărci colorate la un chei',
                'body' => [
                    'p:Trei asociații de pescari au cerut ministerului să scurteze perioada de prohibiție de primăvară de la 60 la 45 de zile, invocând pierderile din ultimii doi ani.',
                    'p:În aceeași săptămână, un raport al biologilor care monitorizează Delta arată că populațiile de știucă și de crap au scăzut cu aproape o cincime față de acum zece ani.',
                    'q:Dacă scurtăm prohibiția azi, peste cinci ani nu mai avem ce pescui.|o cercetătoare care lucrează în Delta de 20 de ani',
                    'p:Ministerul a anunțat că va lua o decizie după consultări cu ambele părți, până la sfârșitul lunii.',
                ],
            ],
            [
                'key' => 'croaziera', 'section' => 'local', 'genre' => 'news', 'hours' => 98,
                'headline' => 'Portul primește prima navă de croazieră din sezon',
                'standfirst' => 'Peste 180 de turiști au coborât pe faleză. Primăria speră la 40 de escale până în octombrie.',
                'authors' => ['radu'], 'tags' => ['Turism', 'Port'],
                'scene' => 'harbour', 'seed' => 8, 'caption' => 'Nava de croazieră acostată la faleză, luni dimineață.', 'alt' => 'O navă albă acostată lângă alte vase, într-un port',
                'body' => [
                    'p:Prima navă de croazieră a sezonului a acostat luni dimineață la faleza din Tulcea, cu 186 de turiști din Germania, Austria și Olanda.',
                    'p:Cei mai mulți au ales excursiile de o zi în Delta, cu barca, iar restul au vizitat orașul și muzeul de etnografie.',
                    'p:Operatorii din port spun că programul de escale este cu un sfert mai bogat decât anul trecut, datorită noului ponton pentru nave lungi.',
                ],
            ],
            [
                'key' => 'opinie-beton', 'section' => 'opinii', 'genre' => 'opinion', 'hours' => 26,
                'headline' => 'Delta nu are nevoie de mai mult beton, ci de oameni care să rămână',
                'standfirst' => 'Fiecare inundație aduce promisiuni de diguri noi. Nimeni nu promite o școală care să nu se închidă.',
                'authors' => ['elena'], 'tags' => ['Delta Dunării', 'Comunitate'],
                'scene' => 'delta', 'seed' => 9, 'caption' => 'Satul Caraorman, la apus.', 'alt' => 'Apus deasupra apei, cu trestii în prim-plan',
                'body' => [
                    'p:De fiecare dată când apele cresc, se discută despre diguri. Despre câți kilometri, câți bani, cât de înalte. E o discuție necesară, dar incompletă.',
                    'p:Satele din Delta nu se golesc din cauza apei. Se golesc pentru că ultima școală s-a închis, pentru că medicul vine o dată pe lună și pentru că un tânăr nu are din ce trăi dacă nu pescuiește.',
                    'p:Un dig protejează case. Dar casele goale nu au nevoie de protecție. Banii pentru beton ar trebui să vină împreună cu bani pentru oameni: transport școlar, cabinete medicale, internet care să permită munca de acasă.',
                    'p:Altfel, peste douăzeci de ani vom avea diguri perfecte în jurul unor sate în care nu mai locuiește nimeni.',
                ],
            ],
            [
                'key' => 'interviu-apa', 'section' => 'delta', 'genre' => 'interview', 'hours' => 120,
                'headline' => '„Am învățat să citesc apa de la bunicul meu”',
                'standfirst' => 'Vasile Popa are 82 de ani și a fost pescar toată viața. Spune că Delta s-a schimbat mai mult în ultimii zece ani decât în cei 60 dinainte.',
                'authors' => ['ioana'], 'tags' => ['Delta Dunării', 'Oameni'], 'topics' => ['sate-pe-apa'],
                'scene' => 'delta', 'seed' => 10, 'caption' => 'Vasile Popa, pe banca din fața casei.', 'alt' => 'O casă pe piloni la marginea apei, sub un cer cald',
                'body' => [
                    'h:Cum v-ați făcut pescar?',
                    'p:Nu m-am făcut, m-am născut. Bunicul m-a luat în barcă la cinci ani. Nu mă lăsa să pun mâna pe vâsle, mă punea să mă uit la apă. Spunea că apa îți spune tot, dacă știi să asculți.',
                    'h:Ce vă spune apa acum?',
                    'p:Că e mai caldă. Peștii pe care îi prindeam în iunie îi prind acum în mai. Unii nu mai vin deloc. Iar când vine apa mare, vine mai repede decât înainte.',
                    'q:Delta nu e un loc. E un fel de a trăi. Dacă pleacă oamenii, rămâne doar locul.|Vasile Popa',
                    'h:Ce le-ați spune celor tineri?',
                    'p:Să nu plece toți. Să rămână măcar câțiva care să știe să citească apa. Asta nu se învață din cărți.',
                ],
            ],
            [
                'key' => 'derbi', 'section' => 'sport', 'genre' => 'news', 'hours' => 40,
                'headline' => 'Delta Tulcea a câștigat derbiul cu 2-1, după un gol în prelungiri',
                'standfirst' => 'Golul victoriei a venit în minutul 93. Echipa urcă pe locul al treilea în clasament.',
                'authors' => ['victor'], 'tags' => ['Fotbal', 'Liga a III-a'],
                'scene' => 'stadium', 'seed' => 11, 'caption' => 'Bucuria jucătorilor după golul din prelungiri.', 'alt' => 'Un stadion plin, cu gazonul în dungi și tribunele colorate',
                'body' => [
                    'p:Peste patru mii de spectatori au văzut sâmbătă seara una dintre cele mai bune partide ale sezonului, încheiată cu victoria gazdelor, 2-1.',
                    'p:Oaspeții au deschis scorul în minutul 31, dintr-un penalty. Gazdele au egalat după pauză, printr-o lovitură de cap, iar golul victoriei a venit în minutul 93, după o fază fixă.',
                    'p:Cu această victorie, echipa urcă pe locul al treilea, la două puncte de lider, înaintea deplasării de săptămâna viitoare.',
                ],
            ],
            [
                'key' => 'festival-film', 'section' => 'cultura', 'genre' => 'news', 'hours' => 60,
                'headline' => 'Festivalul de film de la Sulina anunță programul: 42 de filme în cinci zile',
                'standfirst' => 'Proiecțiile în aer liber, pe faleză, rămân gratuite. Biletele pentru sala de cinema se pun în vânzare luni.',
                'authors' => ['elena'], 'tags' => ['Film', 'Sulina', 'Festival'],
                'scene' => 'town', 'seed' => 12, 'caption' => 'Faleza din Sulina, unde se instalează ecranul de proiecție.', 'alt' => 'Case colorate cu acoperișuri roșii, pe o stradă de lângă apă',
                'body' => [
                    'p:A șasea ediție a festivalului de film de la Sulina va avea loc între 20 și 24 august, cu 42 de filme, dintre care 15 documentare despre comunitățile de pe ape.',
                    'p:Proiecțiile de seară, pe ecranul de pe faleză, sunt gratuite. Pentru cele din sala de cinema, biletele costă 20 de lei.',
                    'p:Organizatorii au anunțat și un atelier de film documentar pentru adolescenții din Delta, cu cazare și masă incluse.',
                ],
            ],
            [
                'key' => 'seceta-grau', 'section' => 'economie', 'genre' => 'news', 'hours' => 150,
                'headline' => 'Recoltă slabă de grâu în nordul județului, după seceta din vară',
                'standfirst' => 'Fermierii raportează producții cu 30% mai mici decât media. Unii cer despăgubiri.',
                'authors' => ['mihai'], 'tags' => ['Agricultură', 'Secetă'],
                'scene' => 'field', 'seed' => 13, 'caption' => 'Un lan de grâu recoltat lângă Babadag.', 'alt' => 'Câmpuri galbene și verzi sub cer senin',
                'body' => [
                    'p:Recoltarea grâului s-a încheiat în nordul județului cu o producție medie de 3,2 tone la hectar, cu aproape o treime sub media ultimilor cinci ani.',
                    'p:Fermierii pun scăderea pe seama secetei din iunie și iulie, când nu a plouat aproape deloc timp de șase săptămâni.',
                    'p:Direcția agricolă a început inventarierea suprafețelor afectate. Fermierii care au pierdut peste 30% din recoltă pot cere despăgubiri până la sfârșitul lunii.',
                ],
            ],
            [
                'key' => 'recenzie-carte', 'section' => 'cultura', 'genre' => 'review', 'hours' => 200,
                'headline' => '„Casa de pe apă”, o carte despre satele care se scufundă încet',
                'standfirst' => 'Un roman scurt, scris cu răbdarea unui pescar. Cea mai bună carte despre Delta din ultimii ani.',
                'authors' => ['elena'], 'tags' => ['Carte', 'Recenzie'],
                'genre_data' => ['item_name' => 'Casa de pe apă', 'item_type' => 'Book', 'rating' => 4],
                'scene' => 'delta', 'seed' => 14, 'caption' => 'Delta în octombrie, anotimpul în care se petrece romanul.', 'alt' => 'O casă de lemn între trestii, la apus',
                'body' => [
                    'p:Romanul urmărește o familie dintr-un sat fictiv din Delta, pe parcursul unui singur an, de la ghețurile din ianuarie până la apele mari din primăvara următoare.',
                    'p:Nu se întâmplă mare lucru, și tocmai asta e forța cărții. Autoarea are răbdarea să descrie cum se repară o plasă, cum se afumă peștele, cum se ridică o casă cu încă o jumătate de metru.',
                    'p:Finalul e previzibil, dar nu trist. E o carte despre a rămâne, scrisă fără nostalgie și fără lecții de morală.',
                ],
            ],
            [
                'key' => 'subventii', 'section' => 'economie', 'genre' => 'news', 'hours' => 260,
                'headline' => 'Agricultorii primesc subvențiile mai repede din acest an',
                'standfirst' => 'Plata în avans începe pe 16 octombrie, cu o lună mai devreme decât anul trecut.',
                'authors' => ['mihai'], 'tags' => ['Agricultură', 'Bani publici'],
                'scene' => 'field', 'seed' => 15, 'caption' => 'Lucrări agricole de toamnă în nordul județului.', 'alt' => 'Un câmp arat, cu rânduri care se pierd la orizont',
                'body' => [
                    'p:Fermierii vor primi avansul subvențiilor pe suprafață începând cu 16 octombrie, cu o lună mai devreme decât anul trecut, a anunțat agenția de plăți.',
                    'p:Avansul reprezintă 70% din suma totală. Restul va fi plătit până la sfârșitul lunii iunie, după verificările pe teren.',
                ],
            ],
            [
                'key' => 'autobuz', 'section' => 'local', 'genre' => 'news', 'hours' => 320,
                'headline' => 'Noua linie de autobuz leagă cartierele de spital la fiecare 15 minute',
                'standfirst' => 'Linia 7 circulă din 1 noiembrie, între 5:30 și 23:00. Biletul costă la fel.',
                'authors' => ['radu'], 'tags' => ['Transport', 'Tulcea'],
                'scene' => 'town', 'seed' => 16, 'caption' => 'Stația de lângă spitalul județean.', 'alt' => 'O stradă cu clădiri colorate și ferestre mari',
                'body' => [
                    'p:De la 1 noiembrie, o nouă linie de autobuz leagă cele trei cartiere mari ale orașului de spitalul județean, cu plecări la fiecare 15 minute.',
                    'p:Până acum, locuitorii din cartierele de nord trebuiau să schimbe două autobuze pentru a ajunge la spital. Drumul dura aproape o oră.',
                    'p:Linia folosește patru autobuze electrice noi, cumpărate din fonduri europene.',
                ],
            ],
        ];
    }

    /**
     * English versions of every story, for the second edition.
     *
     * @return array<string, array{headline: string, standfirst: string, caption: string, alt: string, tags: list<string>, body: list<string>}>
     */
    public static function english(): array
    {
        return [
            'mila-23' => [
                'headline' => 'In Mila 23, people raise their houses by a metre every decade',
                'standfirst' => 'The fishing village has lived with water at the door for a century. We spent a week with the families who will not leave.',
                'caption' => 'Gheorghe Ivanov, 71, on the pontoon he has raised three times.',
                'alt' => 'A wooden house on stilts at the water’s edge, among reeds',
                'tags' => ['Mila 23', 'Danube Delta', 'Climate change'],
                'body' => [
                    'p:In the morning, the water in Mila 23 is so still that the houses seem to stand on a mirror. Gheorghe Ivanov drinks his coffee on the pontoon and counts the planks he will replace before winter.',
                    'p:Over the past fifty years the average water level here has risen steadily, and families have adapted as they could: new stilts, higher thresholds, gardens moved onto pontoons.',
                    'q:We are not afraid of the water. We are afraid of being left here alone.|Elena Ivanov, 68',
                    'h:A village that moves upwards',
                    'p:The town hall has no money for new dykes. People pay for the stilts themselves, from their fishing savings and from money sent by children working abroad.',
                    'f:Mila 23 in figures|480 residents|40 centimetres: how far the water rose in a single night last Friday|3 times the Ivanov family has raised its house since 1985',
                    'p:In the evening, when the lights come on along the pontoons, the village looks bigger than it is. Gheorghe locks the door and, out of habit, checks the water level from the last step.',
                ],
            ],
            'ape-sulina' => [
                'headline' => 'The Danube rose by 40 centimetres overnight on the Sulina branch',
                'standfirst' => 'Hydrologists expect the river to keep rising until the weekend. The authorities have raised a yellow warning.',
                'caption' => 'The quay in Sulina on Thursday morning, with the water level with the pontoons.',
                'alt' => 'Ships moored at a quay, with the water very close to its edge',
                'tags' => ['Sulina', 'Floods', 'Danube Delta'],
                'body' => [
                    'p:The Danube at Sulina rose by 40 centimetres between Wednesday night and Thursday morning, according to the gauge in the port. It is the fastest rise this spring.',
                    'p:Hydrologists say the flow will keep increasing until Sunday after heavy rain upstream. The alert level could be passed at the weekend.',
                    'h:What happens next',
                    'p:The emergency committee met on Thursday and asked the fire service to check the dykes in low-lying areas. People are asked to move valuables upstairs and to follow official announcements.',
                    'p:We will update this story as the situation develops.',
                ],
            ],
            'evacuare-crisan' => [
                'headline' => 'Firefighters move 60 families out of Crișan as a precaution',
                'standfirst' => 'People were taken to the village school and to relatives. Nobody was hurt.',
                'caption' => 'Fire service boats on the main canal in Crișan.',
                'alt' => 'Tall reeds on the bank of a channel, with a house in the distance',
                'tags' => ['Crișan', 'Floods'],
                'body' => [
                    'p:Sixty families in Crișan left their homes on Thursday afternoon on the advice of the fire service, after the water covered the road between the village and the landing stage.',
                    'p:Most are staying with relatives in neighbouring villages. For the rest, the town hall has set up the school sports hall with beds, water and hot meals.',
                    'q:We took our papers, our medicines and the cat. Everything else went up into the attic.|Maria Cozma, 54',
                    'p:The fire service says the evacuation is a precaution and that people can return once the water falls below the alert level.',
                ],
            ],
            'cota-inundatie' => [
                'headline' => 'Alert level, flood level, danger level: what each one means',
                'standfirst' => 'Three thresholds, three warning colours. What hydrologists watch, and what you should do at each.',
                'caption' => 'The water gauge in Tulcea harbour.',
                'alt' => 'A port with cranes and ships under a clear sky',
                'tags' => ['Floods', 'Guide'],
                'body' => [
                    'p:Hydrologists measure the water level at fixed gauges along the river. Each gauge has three thresholds, set from the history of floods in the area.',
                    'h:Alert level',
                    'p:The water has reached a level where it can cause local trouble: riverside roads under water, flooded cellars. This is the time to follow the announcements and pack a bag with your papers and medicines.',
                    'h:Flood level',
                    'p:The river can leave its bed and reach houses. The authorities may advise people in low-lying areas to leave.',
                    'h:Danger level',
                    'p:Whole villages are at risk. Evacuation becomes compulsory wherever the authorities order it.',
                    'f:What to do now|Save the emergency numbers in your phone|Pack a bag with papers, medicines and a charger|Find out where your nearest shelter is',
                ],
            ],
            'buget-2027' => [
                'headline' => 'The council approves the 2027 budget: roads take a third of the money',
                'standfirst' => 'The plan passed by 15 votes to 6 after a four-hour meeting.',
                'caption' => 'Tuesday evening’s council meeting.',
                'alt' => 'Councillors at a long table, in front of a screen',
                'tags' => ['Budget', 'Local council'],
                'body' => [
                    'p:Local councillors approved the town’s 2027 budget on Tuesday evening, after a four-hour meeting in which the opposition asked, without success, for more money for the hospital.',
                    'p:Of the 410 million lei, almost a third goes to road repairs and two new bridges over the canal. Education gets 18% and health 7%.',
                    'q:A town where you cannot reach the hospital does not need a bigger hospital. It needs roads.|a councillor from the majority',
                    'p:The opposition says it will challenge the money for the bridges in court, because the feasibility studies have not yet been published.',
                ],
            ],
            'buget-rectificat' => [
                'headline' => 'The revised budget: where the money goes, and who loses',
                'standfirst' => 'We compared January’s budget with the revised one, line by line. Three programmes lost almost everything.',
                'caption' => 'The budget papers at the town hall’s registry.',
                'alt' => 'A meeting room with people around a table',
                'tags' => ['Budget', 'Public money'],
                'body' => [
                    'p:Last month’s budget revision moved 38 million lei between headings. At first sight the total hardly changed. The difference is in the detail.',
                    'p:Under the freedom of information law, we asked the town hall for its spending in the first nine months and compared it with both versions of the budget.',
                    'h:Who gains',
                    'p:The biggest increases go to street lighting, which gets three times as much as in January, and to a riverside promenade contract signed in August.',
                    'h:Who loses',
                    'p:The grants programme for pupils lost 80% of its money. The day centre for older people and repairs at two nurseries have been put off until next year.',
                    'p:The town hall says the delays are temporary and that the money will come back in December’s revision, if tax income is as forecast.',
                ],
            ],
            'pescari-prohibitie' => [
                'headline' => 'Delta fishermen ask for a shorter fishing ban',
                'standfirst' => 'Their associations say 60 days without fishing leaves them without income. Biologists warn that fish stocks are falling.',
                'caption' => 'Fishing boats pulled up on the shore in Jurilovca.',
                'alt' => 'Colourful boats at a quay',
                'tags' => ['Fishing', 'Danube Delta'],
                'body' => [
                    'p:Three fishermen’s associations have asked the ministry to cut the spring fishing ban from 60 to 45 days, citing their losses over the past two years.',
                    'p:In the same week, a report by the biologists who monitor the Delta found that pike and carp populations have fallen by almost a fifth in ten years.',
                    'q:If we shorten the ban today, in five years there will be nothing left to catch.|a researcher who has worked in the Delta for 20 years',
                    'p:The ministry says it will decide by the end of the month, after hearing both sides.',
                ],
            ],
            'croaziera' => [
                'headline' => 'The port welcomes the season’s first cruise ship',
                'standfirst' => 'More than 180 tourists came ashore on the promenade. The town hall hopes for 40 calls by October.',
                'caption' => 'The cruise ship moored at the promenade on Monday morning.',
                'alt' => 'A white ship moored beside other vessels in a port',
                'tags' => ['Tourism', 'Port'],
                'body' => [
                    'p:The season’s first cruise ship moored at the Tulcea promenade on Monday morning, with 186 tourists from Germany, Austria and the Netherlands.',
                    'p:Most chose day trips into the Delta by boat; the rest visited the town and the ethnography museum.',
                    'p:Port operators say this year’s schedule has a quarter more calls than last year, thanks to the new pontoon for long ships.',
                ],
            ],
            'interviu-apa' => [
                'headline' => '“I learned to read the water from my grandfather”',
                'standfirst' => 'Vasile Popa is 82 and has fished all his life. He says the Delta has changed more in the past ten years than in the sixty before.',
                'caption' => 'Vasile Popa on the bench in front of his house.',
                'alt' => 'A house on stilts at the water’s edge, under a warm sky',
                'tags' => ['Danube Delta', 'People'],
                'body' => [
                    'h:How did you become a fisherman?',
                    'p:I did not become one, I was born one. My grandfather took me out in the boat when I was five. He would not let me touch the oars; he made me watch the water. He said the water tells you everything, if you know how to listen.',
                    'h:What does the water tell you now?',
                    'p:That it is warmer. The fish I used to catch in June I now catch in May. Some do not come at all any more. And when the high water comes, it comes faster than before.',
                    'q:The Delta is not a place. It is a way of living. If the people leave, only the place is left.|Vasile Popa',
                    'h:What would you tell young people?',
                    'p:Not to all leave. For a few to stay who know how to read the water. You cannot learn that from books.',
                ],
            ],
            'derbi' => [
                'headline' => 'Delta Tulcea win the derby 2-1 with a goal in stoppage time',
                'standfirst' => 'The winner came in the 93rd minute. The team move up to third in the table.',
                'caption' => 'The players celebrate the stoppage-time goal.',
                'alt' => 'A full stadium with a striped pitch and colourful stands',
                'tags' => ['Football', 'Liga III'],
                'body' => [
                    'p:More than four thousand spectators watched one of the best games of the season on Saturday evening, which ended in a 2-1 win for the home side.',
                    'p:The visitors went ahead from a penalty in the 31st minute. The home side equalised with a header after the break, and the winner came from a set piece in the 93rd minute.',
                    'p:The win takes the team up to third, two points behind the leaders, before next week’s away game.',
                ],
            ],
            'festival-film' => [
                'headline' => 'Sulina film festival announces its programme: 42 films in five days',
                'standfirst' => 'Open-air screenings on the promenade stay free. Tickets for the cinema go on sale on Monday.',
                'caption' => 'The Sulina promenade, where the screen is being put up.',
                'alt' => 'Colourful houses with red roofs on a street by the water',
                'tags' => ['Film', 'Sulina', 'Festival'],
                'body' => [
                    'p:The sixth Sulina film festival runs from 20 to 24 August, with 42 films, 15 of them documentaries about communities that live on the water.',
                    'p:The evening screenings on the promenade screen are free. Tickets for the cinema screenings cost 20 lei.',
                    'p:The organisers have also announced a documentary workshop for teenagers from the Delta, with board and lodging included.',
                ],
            ],
            'seceta-grau' => [
                'headline' => 'A poor wheat harvest in the north of the county after the summer drought',
                'standfirst' => 'Farmers report yields 30% below average. Some are asking for compensation.',
                'caption' => 'A harvested wheat field near Babadag.',
                'alt' => 'Yellow and green fields under a clear sky',
                'tags' => ['Farming', 'Drought'],
                'body' => [
                    'p:The wheat harvest in the north of the county has ended with an average of 3.2 tonnes a hectare, almost a third below the average of the past five years.',
                    'p:Farmers blame the drought in June and July, when it hardly rained for six weeks.',
                    'p:The agriculture office has started surveying the affected land. Farmers who lost more than 30% of their crop can claim compensation until the end of the month.',
                ],
            ],
            'recenzie-carte' => [
                'headline' => '“The House on the Water”, a novel about villages slowly going under',
                'standfirst' => 'A short novel, written with a fisherman’s patience. The best book about the Delta in years.',
                'caption' => 'The Delta in October, the season in which the novel is set.',
                'alt' => 'A wooden house among reeds, at sunset',
                'tags' => ['Books', 'Review'],
                'body' => [
                    'p:The novel follows a family in an imaginary Delta village through a single year, from the January ice to the high water of the following spring.',
                    'p:Not much happens, and that is the book’s strength. The author takes the time to describe how a net is mended, how fish are smoked, how a house is raised by another half metre.',
                    'p:The ending is no surprise, but it is not sad. It is a book about staying, written without nostalgia and without moral lessons.',
                ],
            ],
            'subventii' => [
                'headline' => 'Farmers get their subsidies sooner this year',
                'standfirst' => 'Advance payments start on 16 October, a month earlier than last year.',
                'caption' => 'Autumn field work in the north of the county.',
                'alt' => 'A ploughed field, its rows fading into the horizon',
                'tags' => ['Farming', 'Public money'],
                'body' => [
                    'p:Farmers will receive the advance on their area subsidies from 16 October, a month earlier than last year, the payments agency has announced.',
                    'p:The advance is 70% of the total. The rest will be paid by the end of June, after checks in the field.',
                ],
            ],
            'autobuz' => [
                'headline' => 'A new bus line links the estates to the hospital every 15 minutes',
                'standfirst' => 'Line 7 runs from 1 November, between 5:30 and 23:00. The fare stays the same.',
                'caption' => 'The stop by the county hospital.',
                'alt' => 'A street with colourful buildings and large windows',
                'tags' => ['Transport', 'Tulcea'],
                'body' => [
                    'p:From 1 November, a new bus line links the town’s three large housing estates to the county hospital, with a bus every 15 minutes.',
                    'p:Until now, people in the northern estates had to change buses twice to reach the hospital. The journey took almost an hour.',
                    'p:The line uses four new electric buses, bought with European funds.',
                ],
            ],
            'opinie-beton' => [
                'headline' => 'The Delta does not need more concrete, but people who stay',
                'standfirst' => 'Every flood brings promises of new dykes. Nobody promises a school that will not close.',
                'caption' => 'Caraorman at sunset.',
                'alt' => 'Sunset over the water, with reeds in the foreground',
                'tags' => ['Danube Delta', 'Community'],
                'body' => [
                    'p:Every time the water rises, we talk about dykes: how many kilometres, how much money, how high. It is a necessary conversation, but an incomplete one.',
                    'p:Villages in the Delta are not emptying because of the water. They are emptying because the last school closed, because the doctor comes once a month, and because a young person cannot make a living without fishing.',
                    'p:A dyke protects houses. Empty houses need no protection. Money for concrete should come with money for people: school transport, surgeries, internet good enough to work from home.',
                    'p:Otherwise, in twenty years we will have perfect dykes around villages where nobody lives any more.',
                ],
            ],
        ];
    }
}
