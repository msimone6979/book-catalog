const { execFileSync } = require('node:child_process');
const { randomBytes } = require('node:crypto');
const path = require('node:path');
const base = require('@playwright/test');

const { expect } = base;

/** Runs tests/e2e/dati.php, which creates and deletes the data of the tests. */
function dati(...argomenti) {
   execFileSync('php', [path.join(__dirname, 'dati.php'), ...argomenti], { stdio: ['ignore', 'ignore', 'inherit'] });
}

/** Name no other test uses, with the prefix the clean-up looks for. */
function unico(nome) {
   return `[e2e] ${nome} ${randomBytes(4).toString('hex')}`;
}

/** Logs in without going through the form, which has its own tests. */
async function accedi(page, utente) {
   const risposta = await page.request.post('/authenticate.php', {
      form: { username: utente.username, password: utente.password },
   });
   expect(risposta.url()).toContain('/dashboard.php');
}

/** Clicks something that asks for confirmation, and answers the question. */
async function clicEConferma(page, locator, { testo, accetta = true }) {
   const domanda = page.waitForEvent('dialog').then(async (dialog) => {
      const messaggio = dialog.message();
      await (accetta ? dialog.accept() : dialog.dismiss());
      return messaggio;
   });
   await locator.click();
   expect(await domanda).toContain(testo);
}

/** Row of a table of articles, by title. */
function riga(page, titolo) {
   return page.locator('.tabella-articoli tbody tr').filter({ hasText: titolo });
}

const test = base.test.extend({
   // A JavaScript error in the page fails the test
   page: async ({ page }, use) => {
      const errori = [];
      page.on('pageerror', (errore) => errori.push(errore.message));
      await use(page);
      expect(errori, 'JavaScript errors in the page').toEqual([]);
   },

   // Creates users only this test uses, so that the tests can run together
   creaUtente: async ({}, use) => {
      await use(() => {
         const utente = {
            username: `e2e-${randomBytes(4).toString('hex')}`,
            password: `Prova-${randomBytes(6).toString('hex')}`,
         };
         dati('crea-utente', utente.username, utente.password);
         return utente;
      });
   },

   utente: async ({ creaUtente }, use) => {
      await use(creaUtente());
   },

   // Page of a user already logged in
   pagina: async ({ page, utente }, use) => {
      await accedi(page, utente);
      await use(page);
   },
});

module.exports = { test, expect, dati, unico, accedi, clicEConferma, riga };
