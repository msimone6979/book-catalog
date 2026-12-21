const { test, expect, accedi, clicEConferma } = require('./support');

// 1x1 pixel PNG
const FOTO = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', 'base64');

test('personal data are updated in the whole page', async ({ pagina: page }) => {
   await page.goto('/profilo/');
   await page.getByLabel('Nome *', { exact: true }).fill('Giulia');
   await page.getByLabel('Cognome *').fill('Collaudo');
   await page.getByRole('button', { name: 'Salva' }).click();

   await expect(page.getByRole('alert')).toContainText('Profilo aggiornato');
   await expect(page.locator('.profile_info')).toContainText('Giulia Collaudo');
   await expect(page.locator('#navbarDropdown')).toContainText('Giulia Collaudo');
});

test('the bar follows the strength of the new password', async ({ pagina: page, utente }) => {
   await page.goto('/profilo/');
   const nuova = page.getByLabel('Nuova password *', { exact: true });
   const robustezza = page.locator('#robustezza');
   await expect(robustezza).toBeHidden();

   for (const [password, livello] of [
      ['abc', 'debole'],
      ['Password123!', 'debole'],
      // The username does not count
      [utente.username + 'X1', 'debole'],
      ['gattorosso7', 'media'],
      ['Gatto-rosso-7-lune', 'sicura'],
   ]) {
      await nuova.fill(password);
      await expect(robustezza.locator('strong'), password).toHaveText(livello);
      expect(await nuova.evaluate((campo) => campo.validity.customError), password).toBe(livello === 'debole');
   }

   await nuova.fill('');
   await expect(robustezza).toBeHidden();
});

test('a weak password is not sent, a strong one replaces the old', async ({ pagina: page, utente, browser }) => {
   const cambia = async (password) => {
      await page.getByLabel('Password attuale *').fill(utente.password);
      await page.getByLabel('Nuova password *', { exact: true }).fill(password);
      await page.getByLabel('Ripeti la nuova password *').fill(password);
      await page.getByRole('button', { name: 'Cambia password' }).click();
   };
   await page.goto('/profilo/');

   let inviata = false;
   page.on('request', (richiesta) => { inviata ||= richiesta.method() === 'POST'; });
   await cambia('Password123!');
   // Stopped by the browser: the form is still there, as it was filled
   await expect(page.getByLabel('Password attuale *')).toHaveValue(utente.password);
   expect(inviata).toBe(false);

   const nuova = 'Gatto-rosso-7-lune';
   await cambia(nuova);
   await expect(page.getByRole('alert')).toContainText('Password cambiata');

   const contesto = await browser.newContext();
   const altra = await contesto.newPage();
   const vecchia = await altra.request.post('/authenticate.php', { form: { username: utente.username, password: utente.password } });
   expect(vecchia.url()).toContain('login.php?e=1');
   await accedi(altra, { ...utente, password: nuova });
   await contesto.close();
});

test('the photo is uploaded, shown and removed', async ({ pagina: page }) => {
   await page.goto('/profilo/');
   const foto = page.locator('.x_content .foto-utente');
   const predefinita = await foto.getAttribute('src');

   await page.getByLabel('Foto personale').setInputFiles({ name: 'foto.png', mimeType: 'image/png', buffer: FOTO });
   await page.getByRole('button', { name: 'Carica foto' }).click();
   await expect(page.getByRole('alert')).toContainText('Foto aggiornata');
   await expect(foto).toHaveAttribute('src', /\/upload\/profili\/[0-9a-f]{32}\.png$/);
   // Loaded for real, not a broken image
   expect(await foto.evaluate((img) => img.naturalWidth)).toBe(1);

   await clicEConferma(page, page.getByRole('button', { name: 'Rimuovi' }), { testo: 'Rimuovere la foto' });
   await expect(page.getByRole('alert')).toContainText('Foto rimossa');
   await expect(foto).toHaveAttribute('src', predefinita);
});
