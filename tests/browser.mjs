// Works the package in a real Bagisto in a real browser. The calls to Automatio end at tests/fake-api.mjs.
//   node browser.mjs [address] [address of the stand-in] ; a Bagisto with tests/demo.php done
import assert from "node:assert/strict";
import { mkdirSync } from "node:fs";
import { chromium } from "playwright";

const base = process.argv[2] ?? "http://127.0.0.1:8017";
const api = process.argv[3] ?? "http://127.0.0.1:8099";
const product = `${base}/admin/catalog/products/edit/1`;
mkdirSync("shots", { recursive: true });
const browser = await chromium.launch();
const problems = [];

async function signIn(name) {
  const page = await (await browser.newContext({ viewport: { width: 1440, height: 1000 } })).newPage();
  page.on("pageerror", (e) => problems.push(`${name}: ${e.message}`));
  await page.goto(`${base}/admin/login`);
  await page.locator("[name=email]").fill(`${name}@example.com`);
  await page.locator("[name=password]").fill("Automatio-demo-1");
  await page.locator("[name=password]").press("Enter");
  await page.waitForURL((url) => !url.pathname.endsWith("/login"));
  return page;
}
const panel = (page) => page.locator("details", { hasText: "Ask Automatio" });
const box = (page) => page.locator(".automatio-desk__text");
const answer = (page) => page.locator(".automatio-desk__answer");
const ask = (page) => page.getByRole("button", { name: "Ask", exact: true }).click();
/** The page is drawn anew when its app starts. What was typed before that is lost. */
const open = async (page, url) => {
  await page.goto(url);
  await started(page);
};
const started = (page) => page.waitForFunction(() => document.querySelector("#app")?.__vue_app__);
const calls = async () => (await fetch(`${api}/calls`)).json();
const goal = async () => (await calls()).filter((call) => call.method === "POST" && call.path.endsWith("/agent")).at(-1).body.goal;
const description = (page) => page.evaluate(() => window.tinymce.get("description").getContent());
const editorReady = (page) => page.waitForFunction(() => window.tinymce?.get("description")?.initialized, null, { timeout: 30000 });
const token = (page) => page.evaluate(() => document.querySelector("meta[name=csrf-token]")?.content || document.querySelector("[name=_token]")?.value || "");
/** One call of the panel, as its script sends it. */
const send = (page, id, form, _token) =>
  page.evaluate(
    async ([url, body]) => {
      const reply = await fetch(url, { method: "POST", headers: { Accept: "application/json" }, body: new URLSearchParams(body) });
      return { status: reply.status, body: await reply.json().catch(() => null) };
    },
    [`${base}/admin/automatio/product/${id}`, { ...form, ...(_token ? { _token } : {}) }]
  );
const question = { do: "ask", kind: "research", text: "x", intent: "0123456789abcdef0123456789abcdef" };

const admin = await signIn("admin");
try {
  // Without a key the panel says so. A run before this one may have left a key.
  await open(admin, `${base}/admin/settings/automatio`);
  const remove = admin.getByRole("button", { name: "Remove the key" });
  if (await remove.count()) {
    await remove.click();
    await admin.getByText("The key is removed.").first().waitFor();
  }
  await open(admin, product);
  await panel(admin).locator("summary").click();
  await admin.getByRole("link", { name: "Set it up" }).click();
  await admin.waitForURL("**/settings/automatio");
  await started(admin);

  // A wrong key is refused, the right one is kept and never sent back.
  await admin.locator("#automatio-key").fill("wrong-key");
  await admin.getByRole("button", { name: "Check and save" }).click();
  await admin.getByText(/not valid|does not accept/).first().waitFor();
  await started(admin);
  assert.equal(await remove.count(), 0);
  await admin.locator("#automatio-key").fill("test-key");
  await admin.getByRole("button", { name: "Check and save" }).click();
  await admin.getByText("The key works and is saved.").first().waitFor();
  assert.ok(!(await admin.content()).includes("test-key"), "the key is in the settings page");
  await admin.screenshot({ path: "shots/settings.png" });

  // A question with the name of the product. Text of the answer cannot run in the page.
  await open(admin, product);
  assert.ok(!(await admin.content()).includes("test-key"), "the key is in the page of a product");
  await editorReady(admin);
  await panel(admin).locator("summary").click();
  await box(admin).fill("Which rules apply to [hostile]");
  await admin.getByRole("button", { name: "Add the name of the product" }).click();
  assert.equal(await box(admin).inputValue(), "Which rules apply to [hostile] Electric Kettle Demo 1.7 L");
  await ask(admin);
  await answer(admin).getByText("A heat pump moves heat").waitFor({ timeout: 30000 });
  assert.equal(await admin.evaluate(() => window.automatioInjected), undefined);
  assert.equal(await admin.locator('.automatio-desk__answer script, .automatio-desk__answer img, .automatio-desk__answer a[href^="javascript"]').count(), 0);
  assert.equal(await admin.getByRole("button", { name: "Put into the description" }).count(), 0);
  await admin.getByRole("button", { name: "New question" }).click();

  // The description of the product goes into the box to be checked.
  await admin.getByRole("button", { name: "Check the description" }).click();
  assert.equal(await box(admin).inputValue(), "Boils 1.7 litres.");
  await ask(admin);
  await answer(admin).getByText("A heat pump moves heat").waitFor({ timeout: 30000 });
  assert.match(await goal(), /^Check the statements[\s\S]*Boils 1\.7 litres\.$/);
  await admin.getByRole("button", { name: "New question" }).click();

  // A description: only the part above the line goes into the field, without links, and nothing is saved by itself.
  await admin.getByRole("button", { name: "Write the description" }).click();
  await box(admin).fill("Electric Kettle Demo 1.7 L [describe] [hostile]");
  await ask(admin);
  await answer(admin).getByText("Which source confirms what").waitFor({ timeout: 30000 });
  assert.equal(await description(admin), "<p>Boils 1.7 litres.</p>");
  await admin.screenshot({ path: "shots/answer.png" });
  await admin.getByRole("button", { name: "Put into the description" }).click();
  await admin.getByText('press "Save Product" to keep it').waitFor();
  const filled = await description(admin);
  assert.match(filled, /<li>Capacity: 1\.7 l<\/li>/);
  assert.doesNotMatch(filled, /Which source|<a |<img|<script|Kettle Demo<\/h/);
  const other = await admin.context().newPage();
  await open(other, product);
  await editorReady(other);
  assert.equal(await description(other), "<p>Boils 1.7 litres.</p>");
  await other.close();
  await admin.screenshot({ path: "shots/description.png", fullPage: true });
  await admin.getByRole("button", { name: "Save Product" }).click();
  await admin.getByText(/updated successfully/i).first().waitFor();
  await open(admin, product);
  await editorReady(admin);
  assert.match(await description(admin), /<li>Capacity: 1\.7 l<\/li>/);
  assert.equal(await admin.evaluate(() => window.automatioInjected), undefined);

  // Read a page.
  await panel(admin).locator("summary").click();
  await admin.getByRole("button", { name: "Read a page" }).click();
  await box(admin).fill("https://example.com/");
  await ask(admin);
  await answer(admin).getByText("This page is for examples.").waitFor();

  // A task belongs to its product and its user. A call from another site without the form token is refused.
  const form = await token(admin);
  const mine = await send(admin, 1, question, form);
  assert.equal(mine.body.ok, true);
  assert.equal((await send(admin, 1, { do: "look", ref: mine.body.ref }, form)).body.ok, true);
  const foreign = await admin.context().request.post(`${base}/admin/automatio/product/1`, { form: question, headers: { Accept: "application/json", "Sec-Fetch-Site": "cross-site" } });
  assert.ok([419, 500].includes(foreign.status()), `from another site: ${foreign.status()}`);
  assert.equal((await send(admin, 999, question, form)).status, 404);

  // An editor can ask, but not read another person's task and not reach the key.
  const editor = await signIn("editor");
  await open(editor, product);
  await panel(editor).locator("summary").click();
  await box(editor).waitFor();
  assert.equal((await send(editor, 1, { do: "look", ref: mine.body.ref }, await token(editor))).body.ok, false);
  await open(editor, `${base}/admin/settings/automatio`);
  assert.equal(await editor.locator("#automatio-key").count(), 0);

  // Who may edit products but not ask gets no panel, and the call is refused.
  const before = (await calls()).length;
  const reader = await signIn("reader");
  await open(reader, product);
  await editorReady(reader);
  assert.equal(await reader.getByText("Ask Automatio").count(), 0);
  const denied = await send(reader, 1, question, await token(reader));
  assert.ok([401, 403].includes(denied.status), `without the right: ${denied.status}`);
  assert.equal((await calls()).length, before);

  await open(admin, `${base}/admin/settings/automatio`);
  await remove.click();
  await admin.getByText("The key is removed.").first().waitFor();
  assert.deepEqual(problems, []);
  console.log("The package works in Bagisto.");
} catch (error) {
  await admin.screenshot({ path: "shots/failed.png", fullPage: true });
  console.log(problems);
  throw error;
} finally {
  await browser.close();
}
