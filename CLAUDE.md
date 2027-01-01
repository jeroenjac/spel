# Werkafspraken voor Claude

1. **Richting `main` of het bestuur/leden: eerst terugkoppelen.** Laat precies zien wat je wilt
   aanpassen: bij tekst de tekst zelf, bij code een korte beschrijving per bestand.
2. **Dan expliciet vragen.** Eindig met één duidelijke vraag, bijvoorbeeld "Mag ik dit zo op
   GitHub zetten?".
3. **Pas na een expliciet "ja"** verwerken en naar `main` zetten, of delen met het bestuur/leden.
   Bij "ja, maar…" eerst de aangepaste versie opnieuw laten zien.
4. **Ook bij "zet maar erbij"** eerst de tekst laten zien, tenzij erbij gezegd wordt dat het
   direct mag.
5. **Op de werk- of een preview-/experimentele branch: vrij bouwen en pushen, zonder vooraf te
   vragen.** Laat achteraf kort zien wat je hebt gedaan (en hoe getest), zodat er kan worden
   bijgestuurd. Dit geldt niet voor `main` en niet voor iets dat naar het bestuur of leden gaat —
   daar blijven punt 1 t/m 4 gelden.
6. **GitHub-issues sluiten gebeurt pas zodra de fix op `main` staat** (kan later wijzigen, bv.
   zodra een push naar `main` ook de site bij de hoster bijwerkt).
   - Bij iets zichtbaars/functioneels (zoals een feature of bug die jij zelf beoordeelt) wacht ik
     eerst op jouw expliciete bevestiging dat het werkt. Die bevestiging mag gebaseerd zijn op een
     test op de werk- of preview-branch (bijv. in een Codespace) — dat hoeft niet apart nog eens
     op `main`. Zodra je bevestigt, push ik de wijziging (als dat nog niet gebeurd was) naar
     `main`, en sluit ik het issue pas dan.
   - Bij iets puur intern zonder zichtbaar gedrag volstaat dat de geautomatiseerde tests slagen;
     ik zet het dan zelf door naar `main` en sluit het issue.
