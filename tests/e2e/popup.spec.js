const { test, expect, unico } = require('./support');

// The link that opens the popup is next to the select it fills
function nuovaVoce(page, idSelect) {
   return page.locator(`a.nuova-voce[data-select="${idSelect}"]`);
}

test('a person added from the popup is selected where it was opened', async ({ pagina: page }) => {
   const titolo = unico('Film');
   const cognome = unico('Regista');
   await page.goto('/film/scheda.php?action=new');
   await page.getByLabel('Titolo *', { exact: true }).fill(titolo);

   await nuovaVoce(page, 'idRegisti').click();
   const popup = page.getByRole('dialog', { name: 'Nuova persona' });
   await popup.getByLabel('Nome *', { exact: true }).fill('Agnese');
   await popup.getByLabel('Cognome *').fill(cognome);
   await popup.getByRole('button', { name: 'Salva' }).click();
   await expect(popup).toBeHidden();

   const voce = `${cognome} Agnese`;
   await expect(page.locator('#idRegisti option:checked')).toHaveText([voce]);
   // The other selects of people offer it, not selected
   await expect(page.locator('#idAttori option', { hasText: voce })).toHaveCount(1);
   await expect(page.locator('#idAttori option:checked')).toHaveCount(0);
   // The rest of the form is as it was
   await expect(page.getByLabel('Titolo *', { exact: true })).toHaveValue(titolo);

   await page.getByRole('button', { name: 'Salva' }).click();
   await expect(page.getByRole('alert')).toContainText('Film salvato');
   await expect(page.getByRole('row', { name: 'Regia' })).toContainText(cognome);
});

test('a refused company keeps the popup open with the error', async ({ pagina: page }) => {
   const denominazione = unico('Casa editrice');
   await page.goto('/libri/scheda.php?action=new');

   await nuovaVoce(page, 'idCasaEditrice').click();
   const popup = page.getByRole('dialog', { name: 'Nuova azienda' });
   await popup.getByLabel('Denominazione *').fill(denominazione);
   // Valid for the browser, not for the server
   await popup.getByLabel('Sito web').fill('ftp://example.com');
   await popup.getByRole('button', { name: 'Salva' }).click();
   await expect(popup.getByRole('alert')).toHaveText('Il sito web deve iniziare con http:// o https://');

   await popup.getByLabel('Sito web').fill('https://example.com');
   await popup.getByRole('button', { name: 'Salva' }).click();
   await expect(popup).toBeHidden();
   await expect(page.locator('#idCasaEditrice option:checked')).toHaveText(denominazione);

   // Opened again, the popup is empty and shows no error
   await nuovaVoce(page, 'idCasaEditrice').click();
   await expect(popup.getByLabel('Denominazione *')).toHaveValue('');
   await expect(popup.getByRole('alert')).toBeHidden();
});
