const { test, expect, unico, accedi, clicEConferma, riga } = require('./support');

/** Creates an article from the form and stays on its page. */
async function crea(page, cartella, titolo, { desiderato, prezzo = '' }) {
   await page.goto(`/${cartella}/scheda.php?action=new`);
   await page.getByLabel('Titolo *', { exact: true }).fill(titolo);
   await page.getByLabel('Prezzo (€)').fill(prezzo);
   await page.getByLabel('Da comprare').setChecked(desiderato);
   await page.getByRole('button', { name: 'Salva' }).click();
   await expect(page.getByRole('alert')).toContainText('salvato');
}

test('a wished article goes in the catalog once bought', async ({ pagina: page }) => {
   const libro = unico('Libro');
   const album = unico('Album');
   await crea(page, 'libri', libro, { desiderato: true, prezzo: '10' });
   await expect(page.getByText('Non ancora in catalogo')).toBeVisible();
   await crea(page, 'musica', album, { desiderato: true, prezzo: '15.50' });

   await page.goto('/libri/?titolo=' + encodeURIComponent(libro));
   await expect(page.getByText('Nessun risultato.')).toBeVisible();

   // One list for every module, with the total
   await page.goto('/desideri/');
   await expect(page.getByRole('heading', { name: 'Da comprare (2)' })).toBeVisible();
   await expect(riga(page, album)).toBeVisible();
   await expect(page.getByRole('row', { name: 'Totale' })).toContainText('25,50 €');

   await riga(page, libro).getByTitle('Acquistato').click();
   await expect(page.getByRole('alert')).toContainText('Libro spostato nel catalogo');

   await page.goto('/desideri/');
   await expect(page.getByRole('heading', { name: 'Da comprare (1)' })).toBeVisible();
   await expect(riga(page, libro)).toHaveCount(0);
   await page.goto('/libri/?titolo=' + encodeURIComponent(libro));
   await expect(riga(page, libro)).toBeVisible();
});

test('each user has their own wish list', async ({ pagina: page, creaUtente, browser }) => {
   const titolo = unico('Film');
   await crea(page, 'film', titolo, { desiderato: false });
   const scheda = page.url();
   await page.getByRole('button', { name: 'Aggiungi ai desideri' }).click();
   await expect(page.getByRole('button', { name: 'Togli dai desideri' })).toBeVisible();

   const altroContesto = await browser.newContext();
   const altra = await altroContesto.newPage();
   await accedi(altra, creaUtente());
   await altra.goto('/desideri/');
   await expect(altra.getByText('La tua lista dei desideri è vuota.')).toBeVisible();
   await altra.goto(scheda);
   await altra.getByRole('button', { name: 'Aggiungi ai desideri' }).click();
   await expect(altra.getByRole('alert')).toContainText('aggiunto alla tua lista');

   // Buying it empties only the list of who bought it
   await altra.goto('/desideri/');
   await riga(altra, titolo).getByTitle('Acquistato').click();
   await expect(altra.getByRole('alert')).toContainText('Film spostato nel catalogo');
   await altra.goto('/desideri/');
   await expect(altra.getByText('La tua lista dei desideri è vuota.')).toBeVisible();
   await altroContesto.close();

   await page.goto('/desideri/');
   await expect(riga(page, titolo)).toContainText('Già in catalogo');
});

test('removing the last wish of an article out of the catalog deletes it', async ({ pagina: page }) => {
   const titolo = unico('Album');
   await crea(page, 'musica', titolo, { desiderato: true });
   const scheda = page.url();

   await page.goto('/desideri/');
   await clicEConferma(page, riga(page, titolo).getByTitle('Togli dalla lista'), { testo: 'verrà eliminato' });
   await expect(page.getByText('La tua lista dei desideri è vuota.')).toBeVisible();

   await page.goto(scheda);
   await expect(page.getByRole('alert')).toContainText('Nessun album trovato');
});
