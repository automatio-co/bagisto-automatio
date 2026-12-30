# Automatio for Bagisto

An AI agent above a product in the admin of your shop. It opens real web pages, answers with the addresses it used, and writes a product description from facts it could confirm.

![A description above a product](docs/answer.png)

- **Ask a question**: `Which certificates does this product need to be sold in the EU?`
- **Write the description**: give the exact name and model. The agent reads the page of the maker and other public pages, and lists under its text which source confirms what. "Put into the description" fills the field on the page. The shop keeps it only when you press "Save Product".
- **Check a text**: "Check the description" takes the text you have now, and the agent says which statements public sources confirm.
- **Read a page**: get the text of a public page, for example of a supplier.

![The description in the field](docs/description.png)

## Install

In the folder of Bagisto (2.4 or 2.5):

```
composer require automatio/bagisto
php artisan optimize:clear
```

1. Make a key at [automatio.ai](https://automatio.ai/integrations?tab=api-keys): tick "Agent runs", limit it to "Web & SEO" and "Browser", and set a spend budget. An account is free to start with 1,000 credits, no card. Paid plans start at $18 a month ([prices](https://automatio.ai/pricing)).
2. In Bagisto open **Settings > Automatio**, paste the key and press "Check and save". The check is free.
3. Open a product, open **Ask Automatio** and ask. An answer takes a few minutes, and the panel shows the credits it used.

## Who may use it

Admins with all rights can use it at once. For other roles there are two rights: "Automatio: ask above a product" (together with the right to edit products) and "Automatio: API key".

## What is sent

Only what a person writes in the panel goes to Automatio. The two buttons above the box put the name or the description of the product into it, where you see it before you send it. Orders and customers are never sent. The key is stored encrypted in the database of the shop and never reaches the browser. See [privacy](https://automatio.ai/privacy).

The answer is written by an AI agent. Check it before you publish it.

## Remove

`composer remove automatio/bagisto`. Before that, "Remove the key" under Settings > Automatio deletes the key. Your products stay as they are.

## Work on it

`tests/browser.mjs` works the package in a real Bagisto in a real browser, with `tests/demo.php` for a made-up product and `tests/fake-api.mjs` in place of Automatio. See `.github/workflows/ci.yml` for the steps.

Help: support@automatio.ai or an [issue](https://github.com/automatio-co/bagisto-automatio/issues). Licence: MIT. Automatio OÜ, Tallinn, Estonia.
