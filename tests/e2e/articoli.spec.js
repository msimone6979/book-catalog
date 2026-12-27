const { test, expect, unico, clicEConferma, riga } = require('./support');

// What changes from one module to the other
const MODULI = [
   {
      cartella: 'libri', nome: 'Libro', completato: 'Letto',
      compila: async (page) => {
         await page.getByLabel('Pagine').fill('320');
         await page.getByLabel('Cartaceo').check();
      },
      campi: { Pagine: '320', Formato: 'Cartaceo' },
   },
   {
      cartella: 'film', nome: 'Film', completato: 'Visto',
      compila: async (page) => {
         await page.getByLabel('Durata (minuti)').fill('117');
         await page.getByLabel('Supporto').selectOption('DVD');
      },
      campi: { Durata: '117 minuti', Supporto: 'DVD' },
   },
   {
      cartella: 'musica', nome: 'Album', completato: 'Ascoltato',
      compila: async (page) => {
         await page.getByLabel('Numero di tracce').fill('9');
         await page.getByLabel('Supporto').selectOption('Vinile');
      },
      campi: { Tracce: '9', Supporto: 'Vinile' },
   },
];

function valore(page, etichetta) {
   return page.getByRole('row').filter({ has: page.getByRole('rowheader', { name: etichetta, exact: true }) }).getByRole('cell');
}

async function cerca(page, cartella, titolo) {
   await page.goto(`/${cartella}/`);
   await page.getByLabel('Titolo', { exact: true }).fill(titolo);
   await page.getByRole('button', { name: 'Cerca' }).click();
   await expect(page).toHaveURL(/titolo=/);
}

for (const modulo of MODULI) {
   test(`${modulo.cartella}: create, find, edit and delete an article`, async ({ pagina: page }) => {
      const titolo = unico(modulo.nome);

      await page.goto(`/${modulo.cartella}/`);
      await page.getByRole('link', { name: 'Nuovo' }).click();
      await page.getByLabel('Titolo *', { exact: true }).fill(titolo);
      await page.getByLabel('Anno', { exact: true }).fill('1984');
      await page.getByLabel('Prezzo (€)').fill('12.50');
      await modulo.compila(page);
      await page.getByRole('button', { name: 'Salva' }).click();

      await expect(page.getByRole('alert')).toContainText(`${modulo.nome} salvato`);
      await expect(valore(page, 'Anno')).toHaveText('1984');
      await expect(valore(page, 'Prezzo')).toHaveText('12,50 €');
      await expect(valore(page, modulo.completato)).toHaveText('No');
      for (const [etichetta, testo] of Object.entries(modulo.campi)) {
         await expect(valore(page, etichetta)).toHaveText(testo);
      }

      await cerca(page, modulo.cartella, titolo);
      await expect(page.locator('.tabella-articoli tbody tr')).toHaveCount(1);
      await riga(page, titolo).getByTitle('Modifica').click();

      // The form opens with the saved values
      await expect(page.getByLabel('Titolo *', { exact: true })).toHaveValue(titolo);
      await expect(page.getByLabel('Anno', { exact: true })).toHaveValue('1984');
      await page.getByLabel('Anno', { exact: true }).fill('1985');
      await page.getByLabel(modulo.completato, { exact: true }).check();
      await page.getByRole('button', { name: 'Salva' }).click();

      await expect(page.getByRole('alert')).toContainText(`${modulo.nome} salvato`);
      await expect(valore(page, 'Anno')).toHaveText('1985');
      await expect(valore(page, modulo.completato)).toHaveText('Sì');
      for (const [etichetta, testo] of Object.entries(modulo.campi)) {
         await expect(valore(page, etichetta)).toHaveText(testo);
      }

      await clicEConferma(page, page.getByRole('button', { name: 'Elimina' }), { testo: 'Eliminare questo' });
      await expect(page.getByRole('alert')).toContainText(`${modulo.nome} eliminato`);
      await cerca(page, modulo.cartella, titolo);
      await expect(page.getByText('Nessun risultato.')).toBeVisible();
   });
}

test('libri: filter by publisher and keep the filter when sorting', async ({ pagina: page }) => {
   const titolo = unico('Libro');
   const editore = unico('Editore');
   await page.goto('/libri/scheda.php?action=new');
   await page.getByLabel('Titolo *', { exact: true }).fill(titolo);
   await page.locator('a.nuova-voce[data-select="idCasaEditrice"]').click();
   const popup = page.getByRole('dialog', { name: 'Nuova azienda' });
   await popup.getByLabel('Denominazione *').fill(editore);
   await popup.getByRole('button', { name: 'Salva' }).click();
   await expect(popup).toBeHidden();
   await page.getByRole('button', { name: 'Salva' }).click();
   await expect(page.getByRole('alert')).toContainText('Libro salvato');

   await page.goto('/libri/');
   const filtro = page.getByLabel('Casa editrice');
   await filtro.fill(editore);
   await page.getByRole('button', { name: 'Cerca' }).click();
   await expect(page.locator('.tabella-articoli tbody tr')).toHaveCount(1);
   await expect(riga(page, titolo)).toContainText(editore);
   await page.getByRole('link', { name: 'Anno', exact: true }).click();
   await expect(page).toHaveURL(/ordina=anno/);
   await expect(filtro).toHaveValue(editore);
   await expect(riga(page, titolo)).toBeVisible();

   await filtro.fill(unico('Altro editore'));
   await page.getByRole('button', { name: 'Cerca' }).click();
   await expect(page.getByText('Nessun risultato.')).toBeVisible();
   await page.getByRole('link', { name: 'Azzera' }).click();
   await expect(filtro).toHaveValue('');
   await expect(riga(page, titolo)).toBeVisible();
});

test('answering no to the confirmation keeps the article', async ({ pagina: page }) => {
   const titolo = unico('Film');
   await page.goto('/film/scheda.php?action=new');
   await page.getByLabel('Titolo *', { exact: true }).fill(titolo);
   await page.getByRole('button', { name: 'Salva' }).click();
   await expect(page.getByRole('alert')).toContainText('Film salvato');

   await cerca(page, 'film', titolo);
   await clicEConferma(page, riga(page, titolo).getByTitle('Elimina'), { testo: 'Eliminare il film', accetta: false });

   await page.reload();
   await expect(riga(page, titolo)).toBeVisible();
});

test('a title already in the catalog is refused, with a link to the existing article', async ({ pagina: page }) => {
   const titolo = unico('Libro');
   const nuovo = async (genere) => {
      await page.goto('/libri/scheda.php?action=new');
      await page.getByLabel('Titolo *', { exact: true }).fill(titolo);
      await page.getByLabel('Genere').fill(genere);
      await page.getByRole('button', { name: 'Salva' }).click();
   };
   await nuovo('Romanzo');
   await expect(page.getByRole('alert')).toContainText('Libro salvato');
   const esistente = page.url();

   await nuovo('Saggio');
   // What the user typed is still there
   await expect(page.getByLabel('Genere')).toHaveValue('Saggio');
   await page.getByRole('link', { name: 'Apri quello esistente' }).click();
   await expect(page).toHaveURL(esistente);
   await expect(valore(page, 'Genere')).toHaveText('Romanzo');
});
