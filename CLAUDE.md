# Instituut Soleil: draaiboek livegang

WordPress-code staat op de branch `wordpress` (map `wordpress/`), `main` is de Astro-preview. De technische checklist om
live te gaan staat in `wordpress/LIVE.md`: volg die. Dit bestand zegt in welke volgorde, en voegt toe wat daar niet in
staat (hardening, Brevo, DNS, de webchecklist). Notion-taak: "Soleil - domeinnaam + live zetten".

Toon per stap eerst wat je gaat doen en wacht op akkoord van Jasper vóór je iets wijzigt op de server, in de DNS of in
Brevo.

## Stand (gemeten 21/12/2026)

| | |
|---|---|
| Domein | `instituutsoleil.be`, sinds 16/12 bij Wizarts (Combell), samen met de mailbox `info@` |
| Hosting | Combell, SSH `ssh009.webhosting.be`, IP `185.18.9.60`, PHP 8.4. WordPress antwoordt daar met 200 ("Home, Instituut Soleil Beervelde") |
| A-records `@` en `www` | nog `187.77.165.187` (oude site, Hostinger) |
| Mail | Combell: MX `mx.mailprotect.be` + backup, SPF `v=spf1 mx a include:_spf.relay.mailprotect.be ~all`, DMARC `p=none`. `info@` stuurt door naar `instituutsoleil@telenet.be`. **Niet aanraken.** |
| SSL op Combell | nog het standaardcertificaat van Combell. Let's Encrypt kan pas na de DNS-wissel |
| SSH | `instituutsoleilbe@ssh009.webhosting.be`, WordPress in `~/www`, database `ID193390_wordpress836707` |
| Plugins (wp-cli) | actief: Limit Login Attempts Reloaded 3.4.0, User Switching 1.12.2. Inactief: Akismet, Hello Dolly, Really Simple SSL. Must-use: `wizarts-mail`, `wizarts-licenties`, `ensure-admin-not-deleted`, `wp-cli-login-server` (Combell). Geen formulier-, SMTP-, cookie- of SEO-plugin |
| Contactformulier | thema, geen plugin: opent het mailprogramma (`data-mailto`), verstuurt zelf niets |
| Nieuwsbrief | thema, geen plugin: kaartje staat aan, inschrijvingen gaan nergens naartoe (zie `LIVE.md` stap 0) |
| Brevo | domein toegevoegd en DNS-records gezet op 21/12 (Brevo-code, DKIM `brevo1`/`brevo2`, DMARC met `rua`) |

## 0. Opstart (eenmalig per pc)

- Skills: `git clone git@github.com:wizarts-be/wz-skills.git ~/Sites/wz-skills`, dan
  `ln -s ~/Sites/wz-skills ~/.claude/skills` (bestaat `~/.claude/skills` al, die eerst hernoemen).
- SSH naar de live hosting met je eigen key (Combell-paneel > SSH keys). Daarna:
  `ssh instituutsoleilbe@ssh009.webhosting.be 'cd www && wp plugin list'`.
- Brevo-key `soleil`: staat in Notion op de klantpagina, blok Credentials, onder "Andere". Nooit in git, Notion-comment of chat.
- De Brevo-key is beperkt tot Transactional email (Restricted, geen vervaldatum). Brevo zet een key wel uit na 90 dagen zonder gebruik: een site met weinig aanvragen kan zo stil vallen. Na de livegang een maandelijkse testmail plannen.
- Brevo laat API-calls enkel toe van toegelaten IP's. Gemeten 21/12: de Combell-hostings verbinden vanaf 176.62.165.238 (Soleil) en .234 (Chello's), het bereik 176.62.165.0/24 staat al toegelaten. Call vanaf je eigen pc geblokkeerd? Dan staat je IP onder Brevo > Security > Authorized IPs > Unauthorized: laten toelaten door Stijn.

## 1. Beslissingen (LIVE.md stap 0)

- Nieuwsbrief: koppelen aan Brevo of uitzetten. Is er geen beslissing van Saskia: **uitzetten** (Soleil > Praktisch >
  Nieuwsbrief) en later koppelen.
- Privacybeleid: echte tekst nodig. Zonder tekst gaat de site niet live (wettelijk verplicht).
- Cache: Combell heeft geen pagina-cache in WordPress, AANNAME. Nakijken in het paneel.

## 2. Server en inhoud (LIVE.md stap 1 tot 4)

Werk `wordpress/LIVE.md` stap 1 tot 4 af op de Combell-hosting. Ook nakijken: `home` en `siteurl` staan op
`https://instituutsoleil.be`, "Zoekmachines ontmoedigen" staat uit.

## 3. Hardening (verplicht, skill `wz-remote-wp`)

- Geen account `admin` of andere raadbare gebruikersnaam; beheerdersaccount met sterk wachtwoord in de password manager
  (niet in `.env`, niet in de chat).
- Limit Login Attempts Reloaded actief (staat er al).
- `DISALLOW_FILE_EDIT` in `wp-config.php` (staat ook in LIVE.md).
- Plugin **User Switching** verwijderen (stond op de staging voor de tutorials; beslissing Stijn). Ook de inactieve
  plugins Akismet en Hello Dolly verwijderen. Really Simple SSL is niet nodig (Combell doet https), verwijderen.
- Must-use `wizarts-mail` komt van de staging (zet de afzender gelijk aan From). Nakijken of die met WP Mail SMTP nog
  nodig is; `wizarts-licenties` mailt dagelijks over licenties: houden of weghalen met Stijn afspreken.
- Testaccounts en de staging-beheerder weg. Account van Saskia volgens LIVE.md stap 5.
- Bestandsrechten: mappen 755, bestanden 644, `wp-config.php` 600 of 640. Nooit 777.

**Toets:** `wp user list --fields=user_login,roles` toont geen `admin` en geen testaccounts, `wp plugin list` toont geen
User Switching, `wp config get DISALLOW_FILE_EDIT` geeft `1`.

## 4. Brevo: domein, mail en (optioneel) nieuwsbrief

1. Domein staat al in Brevo, de DNS-records staan in Combell (21/12). Enkel nakijken:
   `curl -s https://api.brevo.com/v3/senders/domains/instituutsoleil.be -H "api-key: $BREVO_API_KEY"` toont
   `authenticated: true`. Zo niet: `PUT .../senders/domains/instituutsoleil.be/authenticate` of in Brevo
   "Authenticate domain".
2. WordPress-mail via Brevo: plugin WP Mail SMTP, mailer Brevo. Key als constante in `wp-config.php`, niet in de
   database (naam van de constante nakijken in de docs van WP Mail SMTP). Afzender `website@instituutsoleil.be`.
3. Contactformulier: mag blijven zoals het is (opent het mailprogramma). Een echt formulier is extra werk: eerst melden.
4. Nieuwsbrief (enkel als Saskia koppelen koos): een REST-route in het thema die het e-mailadres naar een Brevo-lijst
   stuurt met double opt-in. Lijst en opt-in-mail eerst in Brevo aanmaken met Stijn.
5. Privacybeleid: Brevo vermelden als verwerker als stap 2 of 4 gebeurt.

**Toets:** Brevo toont het domein als geauthenticeerd. `wp eval 'wp_mail("<eigen testadres>","test","test");'` komt
aan met `spf=pass`, `dkim=pass` en `dmarc=pass` in de headers. Vóór een test die mail naar de klant stuurt: eerst melden
aan Stijn.

## 5. Cookies en privacy

- Volg `/wz-checklist` domein privacy (09). Geen analytics of andere tracking: dan is geen banner nodig, enkel het
  privacybeleid. Wel GA4: cookiebanner met Consent Mode v2 (draaiboek `wz-checklist/draaiboeken/complianz-wp.md`).
- Optios-boekingslink en eventuele embeds nakijken op cookies van derden.

## 6. Prelive-check

- SwitchHosts: `instituutsoleil.be` en `www` op `185.18.9.60`.
- `/wz-checklist prelive` op `https://instituutsoleil.be`. Verwerk wat VERPLICHT faalt.
- `WP_URL=https://instituutsoleil.be node wordpress/bin/check-html.mjs --all --chrome --build` (LIVE.md stap 4).

**Toets:** de scan geeft geen FAIL meer bij VERPLICHT, `check-html` meldt geen verschillen.

## 7. DNS-wissel

- Nulmeting bewaren: `dig +short instituutsoleil.be A MX TXT; dig +short _dmarc.instituutsoleil.be TXT`.
- In Combell enkel de A-records van `@` en `www` naar `185.18.9.60`. Niets aan MX, SPF of DMARC (behalve de
  Brevo-records uit stap 4).
- Na propagatie: Let's Encrypt aanzetten in het Combell-paneel.
- Redirects controleren (LIVE.md stap 3, lus met `curl`).

**Toets:** `dig` na de wissel geeft dezelfde MX-records, enkel de A-records zijn veranderd. `curl -sI https://instituutsoleil.be/`
geeft 200 met een geldig certificaat. Een testmail naar `info@instituutsoleil.be` komt aan bij Telenet.

## 8. Live en oplevering

- `/wz-checklist live`, Search Console: domeineigendom (DNS-TXT) en sitemap indienen.
- LIVE.md stap 5 (account Saskia) en stap 6 (slot op de import) als allerlaatste.
- SwitchHosts-regel weer uitzetten. Oude hosting bij Hostinger: melden aan Stijn, niet zelf opzeggen.
- Notion: checklist afvinken, status en comment volgens de Wiki.

## 9. Nazorg (1 à 2 weken later)

- `/wz-checklist nazorg`: indexatie, 404's, mail opnieuw testen.

## Afspraken

- Nooit API-keys, wachtwoorden of `.env` in git, Notion, Drive of logs.
- Geen bedragen in Notion.
- Mail aan de klant: enkel als draft, nooit verzenden.
