# Yamie Pasta Bar - stap 1 t/m 5

Dit zijn stap 1 tot en met 5 van de website voor Yamie Pasta Bar. De website heeft nu een publiek menu, accounts en vier verschillende rollen.

## Wat kan de klant?

Een bezoeker ziet het menu zonder in te loggen. In de groepen Pasta en Drinken staan gerechten met een naam, prijs en omschrijving. Een gerecht dat niet beschikbaar is, wordt niet getoond.

Een klant kan een eigen account maken. Na het inloggen ziet de klant een persoonlijke begroeting en het menu. De klant kan uitloggen. Het menu verandert direct wanneer de eigenaar een prijs aanpast.

## Wat kan de eigenaar?

De eigenaar kan inloggen op het eigenaarscherm. Op dit scherm kan de eigenaar gerechten toevoegen, namen en beschrijvingen aanpassen, prijzen wijzigen en gerechten uitzetten. Uitgezette gerechten blijven zichtbaar in het eigenaarscherm, maar verdwijnen uit het publieke menu.

De eigenaar kan ook accounts maken voor medewerkers van de keuken en voor bezorgers. Een klant kan het eigenaarscherm niet openen, ook niet door het adres in de adresbalk te typen. De pagina laat dan zien: "Hier mag je niet komen."

## Wat zien de medewerkers?

Medewerkers van de keuken en bezorgers kunnen inloggen. In stap 1 hebben zij een eenvoudig scherm met hun naam en rol. De echte keuken- en bezorgertaken worden in stap 2 toegevoegd.

## Inloggen en wachtwoorden

De gebruiker blijft ingelogd tijdens de sessie en weet de website nog wie ingelogd is na het verversen van de pagina. Bij een verkeerd e-mailadres of wachtwoord krijgt de gebruiker een duidelijke foutmelding.

Wachtwoorden worden niet als gewone tekst opgeslagen. Laravel maakt er een beveiligde hash van.

## Datamodel

Gebruiker: een gebruiker heeft een naam, uniek e-mailadres, wachtwoord en rol. De rol is klant, eigenaar, keuken of bezorger.

Menu-groep: een groep heeft een naam, bijvoorbeeld Pasta of Drinken. Een menu-groep heeft meerdere gerechten.

Gerecht: een gerecht hoort bij één menu-groep en heeft een naam, omschrijving, prijs, optionele afbeeldingslink en beschikbaarheidsstatus. Als de beschikbaarheidsstatus uit staat, ziet de klant het gerecht niet.

Bestelling: een bestelling hoort bij één klant en bevat het bezorgadres, afstand, bezorgkosten, subtotaal, totaalbedrag en status. Elke bestelling bevat één of meerdere afzonderlijke besteldregels. Een besteldregel bewaart de naam en prijs van het gerecht op het moment van bestellen.

## Wat is nieuw in stap 2?

Een klant kan gerechten toevoegen aan een winkelmandje, aantallen wijzigen en gerechten verwijderen. Het mandje toont het totale bedrag van de gekozen gerechten.

Bij het afrekenen vult de klant een postcode en huisnummer in. De Locatieserver van PDOK zoekt daarachter het straatadres en de plaats bij. Een ongeldige postcode of onbekend adres geeft een nette melding.

De fietsafstand wordt berekend vanaf het restaurant op de Dam. Tot en met 3 kilometer kost bezorgen 2,50 euro. Vanaf 3 kilometer tot en met 6 kilometer kost bezorgen 3,50 euro. Bij meer dan 6 kilometer kan de klant niet bestellen.

Na het plaatsen krijgt de bestelling de status Ontvangen. De keuken kan de bestelling zetten op In de keuken en daarna op Klaar. De bezorger ziet alleen klaarstaande bezorgingen, zet ze op Onderweg en daarna op Bezorgd. De klant ziet de status en de oude bestellingen op Mijn bestellingen.

Als een externe adres- of routekoppeling niet reageert, krijgt de klant een duidelijke melding. Als een gerecht uitgeschakeld wordt terwijl het nog in het mandje staat, wordt de bestelling niet geplaatst en ziet de klant dat het gerecht niet meer beschikbaar is.

## Wat is nieuw in stap 3?

De eigenaar kan per weekdag instellen wanneer het restaurant open is. De standaardtijden zijn op alle dagen van 16:00 tot 22:00.

Voor één specifieke datum kan de eigenaar een afwijkende tijd of een gesloten dag instellen, samen met een reden. Een uitzondering geldt alleen op die datum. Daarna worden automatisch weer de normale weekdagtijden gebruikt.

De eigenaar kan Nederlandse feestdagen ophalen via de openbare Nager.Holidays-koppeling. Per feestdag kiest de eigenaar of het restaurant open of dicht is. Als de eigenaar niets kiest, blijven de normale openingstijden gelden.

De klant ziet bovenaan het menu een duidelijke melding, bijvoorbeeld "Nu open tot 22:00" of "Gesloten, morgen open om 16:00". Na sluitingstijd kan de klant geen bestelling plaatsen. Ook een oude of rechtstreeks geopende checkoutpagina wordt geblokkeerd.

Openingstijden die na middernacht doorgaan worden meegenomen. Een opening om 16:00 en sluiting om 02:00 betekent bijvoorbeeld dat de zaak ook om 01:30 open is.

Als de feestdagenkoppeling tijdelijk niet werkt, krijgt de eigenaar een nette melding en blijft de bestaande voorraad van feestdagen beschikbaar.

## Wat is nieuw in stap 4?

De eigenaar heeft in het dashboard nu twee nieuwe pagina's: Menubeheer en Voorraad. In Menubeheer koppelt de eigenaar elk gerecht aan de benodigde ingrediënten en het aantal per gerecht. Per ingrediënt kiest de eigenaar of het lege ingrediënt het hele gerecht uitverkocht maakt of alleen dat ingrediënt wegneemt.

De Voorraad-pagina toont elke ingrediëntnaam, huidige voorraad en bijna-op-drempel. De eigenaar kan een levering toevoegen, waardoor het aantal automatisch omhoog gaat.

Een nieuw ingrediënt kan worden aangemaakt met een streepjescode. De website zoekt de naam bij Open Food Facts. Als het nummer niet bekend is of de koppeling niet werkt, kan de eigenaar de naam zelf invullen.

Wanneer een bezorger een bestelling op Bezorgd zet, worden alle ingrediënten voor de gerechten automatisch van de voorraad afgehaald. De afhandeling gebeurt één keer. Als dezelfde bestelling opnieuw op Bezorgd wordt gezet, gaat er geen tweede keer voorraad af.

De klant ziet bij een voldoende voorraad het normale menu. Als een heel-gerecht-ingrediënt op is, ziet de klant Uitverkocht. Bij een keuze voor alleen het ingrediënt ziet de klant bijvoorbeeld "Tomaat uitverkocht". Een bestelling van het hele gerecht kan bij alleen een ingrediënt-uitverkochtstatus nog worden geplaatst.

Een bestelling die nog niet bezorgd is, heeft nog geen voorraadafname. Daardoor wordt de voorraad niet lager als een bestelling wordt geannuleerd voordat bezorging plaatsvindt.

Voorbeelddata bevat broodjes, burgers, kaas en tomaat, plus een Cheeseburger met een aantal en uitverkochtgedrag per ingrediënt.

## Wat is nieuw in stap 5?

Keukenmedewerkers en koeriers kunnen op de pagina Beschikbaarheid voor elke dag van volgende week hun werktijden doorgeven. Ze kunnen ook vaste weekdagen opgeven waarop ze nooit kunnen werken, met een reden. Een vaste verhindering haalt een eventueel ingevuld beschikbaarheidsblok voor die dag weg.

De eigenaar ziet per dag de beschikbaarheid apart voor de keuken en de koeriers. Met Rooster maken maakt de website voor volgende week een voorstel. De eigenaar kan een ingeplande medewerker of de werktijden aanpassen. Een medewerker kan alleen worden ingepland op een dag en binnen de tijden die die medewerker heeft doorgegeven.

De personeelsregel kijkt voor elke dag naar het aantal bestellingen op dezelfde weekdag in de afgelopen vier weken. Het gemiddelde wordt gedeeld door tien en naar boven afgerond. Dat aantal geldt zowel voor de keuken als voor de koeriers. Bij gemiddeld 30 bestellingen zijn er dus 3 mensen per rol nodig. Bij geen eerdere bestellingen is de berekende vraag nul; de eigenaar ziet alsnog de opgegeven beschikbaarheid en kan een voorstel met de gegevens opnieuw maken zodra er bestelgegevens zijn.

Bij de koeriers wordt de gemiddelde tijd tussen Onderweg en Bezorgd gebruikt. In de keuken wordt de gemiddelde tijd tussen In de keuken en Klaar gebruikt. De snelste medewerker krijgt een hogere rang, maar voor elke al ingeplande dienst telt 8 minuten bij de rangschikkingsscore op. Zo blijft het voorstel niet steeds dezelfde medewerker kiezen. Een medewerker zonder meetgegevens krijgt de gemiddelde score van de medewerkers met gegevens, of een neutrale 45 minuten als er nog geen meetgegevens zijn. De eigenaar beslist uiteindelijk en kan het voorstel aanpassen.

De ruilfunctie is niet gebouwd in deze stap. Een mogelijke volgende uitbreiding is een ruilverzoek met een medewerker die de dienst overneemt, waarna de eigenaar de ruil goedkeurt.

## Voorbeeldaccounts

Na het vullen van de database zijn deze accounts beschikbaar:

- Eigenaar: owner@yamiesta.nl
- Keuken: keuken@yamiesta.nl
- Bezorger: bezorger@yamiesta.nl
- Klant: sara@example.com

Het wachtwoord van alle voorbeeldaccounts is password. Verander dit in een echte omgeving.

## Starten

Open de projectmap in de terminal en start Laravel samen met Vite. De website verschijnt daarna op de lokale webserver. Bij een nieuwe installatie worden de database en voorbeeldgegevens automatisch voorbereid.
