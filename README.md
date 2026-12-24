# Yamie Pasta Bar - stap 1 en stap 2

Dit is stap 1 en stap 2 van de website voor Yamie Pasta Bar. De website heeft nu een publiek menu, accounts en vier verschillende rollen.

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

## Voorbeeldaccounts

Na het vullen van de database zijn deze accounts beschikbaar:

- Eigenaar: owner@yamiesta.nl
- Keuken: keuken@yamiesta.nl
- Bezorger: bezorger@yamiesta.nl
- Klant: sara@example.com

Het wachtwoord van alle voorbeeldaccounts is password. Verander dit in een echte omgeving.

## Starten

Open de projectmap in de terminal en start Laravel samen met Vite. De website verschijnt daarna op de lokale webserver. Bij een nieuwe installatie worden de database en voorbeeldgegevens automatisch voorbereid.
