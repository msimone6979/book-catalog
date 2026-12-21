const { test, expect } = require('./support');
const { version } = require('../../package.json');

async function compila(page, username, password) {
   await page.getByPlaceholder('Username').fill(username);
   await page.getByPlaceholder('Password').fill(password);
   await page.getByRole('button', { name: 'Log in' }).click();
}

test('pages ask to log in first', async ({ page }) => {
   for (const percorso of ['/dashboard.php', '/libri/', '/film/scheda.php?action=new', '/desideri/', '/profilo/']) {
      await page.goto(percorso);
      await expect(page).toHaveURL(/\/login\.php\?e=2$/);
   }
   await expect(page.getByText('necessario effettuare la login')).toBeVisible();
});

test('a wrong password is refused', async ({ page, utente }) => {
   await page.goto('/login.php');
   await compila(page, utente.username, 'sbagliata');

   await expect(page.getByText('Username o password non corrette.')).toBeVisible();
   await page.goto('/dashboard.php');
   await expect(page).toHaveURL(/login\.php/);
});

test('the footer shows the version of package.json', async ({ pagina }) => {
   for (const percorso of ['/dashboard.php', '/film/']) {
      await pagina.goto(percorso);
      await expect(pagina.locator('footer')).toContainText(`Versione ${version}`);
   }
});

test('log in and log out', async ({ page, utente }) => {
   await page.goto('/login.php');
   await compila(page, utente.username, utente.password);

   await expect(page).toHaveURL(/\/dashboard\.php$/);
   await page.locator('#navbarDropdown').click();
   await page.getByRole('link', { name: 'Log Out' }).click();

   await expect(page.getByText('Log out effettuato con successo.')).toBeVisible();
   await page.goto('/dashboard.php');
   await expect(page).toHaveURL(/login\.php/);
});
