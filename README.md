<img src="docs/cover.webp" alt="A street of seven houses in the evening with a lamp in every window. The Ostra logo hangs above the roofs." width="100%">

# Ostra

A lamp shop that does not exist, for people who like lamps. [**Go in**](https://ostra-lighting-studio.vercel.app)

I made Ostra as a practice project, mostly for fun. I wanted to find out how far a WordPress shop can go before it stops feeling like a WordPress shop. So I invented a small lighting studio, gave it six lamps, and built everything around one idea: **you can switch the whole site off.** There is a cord in the top corner. Pull it.

The rest of this page follows one evening in the shop.

<br>

## 14:00 &nbsp; The lamps are still asleep

<img src="docs/family.webp" alt="Six lamps with faces on a shelf. Some are awake, some are sleeping." width="100%">

The home page opens on one lamp in 3D. Below it, all six are lined up on a shelf, sleeping. Point at one and it wakes up, follows you with its eyes and says something about itself. Choose another colour and the character changes too.

What a lamp says, how big it is and which wall it stands in front of all come from its product page in WooCommerce. Change it there and the drawing changes here.

The first version of this page had a problem. Starting the 3D scene froze the browser for 1.7 seconds, exactly when people begin to scroll. Now you first see a still picture of the same view, and the real scene takes over when nobody is scrolling. You should not be able to tell when it happens.

<br>

## 16:30 &nbsp; Someone comes in to look around

<img src="docs/collection.webp" alt="The collection page: a 3D room with a lamp in front of a coloured wall." width="100%">

The collection is a room instead of a grid. You walk along the wall from lamp to lamp, and the paint changes as you go.

There are no 3D model files. Every lamp is a line that JavaScript spins around its own axis, the way a potter turns a bowl. That keeps the shop light, and it means a new colour is only a new value.

<br>

## 18:00 &nbsp; They want to make their own

<img src="docs/studio.webp" alt="The studio page, where a lampshade is shaped with sliders." width="100%">

In the studio you shape a lampshade with four sliders and see where the light would land. The number next to it is plain geometry: how wide the shade is, how high the bulb sits, and how far the shade hangs below it.

There is also a drawing with every lamp to scale. It reads the sizes from the shop, and one unit in the drawing is one centimetre.

<br>

## 19:15 &nbsp; Something to read

<img src="docs/journal.webp" alt="The journal, drawn as a house where every article is a room." width="100%">

The journal is a house and every article is a room. You can lower the pendant over the table, switch lamps on in the living room or turn the bulb box around while you read. The writer picks the scene and the lamps from a small box next to the normal WordPress editor.

<br>

## 20:30 &nbsp; A letter

<img src="docs/contact.webp" alt="The contact page: a letter on paper, lit by a lamp." width="100%">

The contact form is a letter, lit by the lamp you are asking about. It asks different things for a repair than for an order, and it draws your room while you type the size. If you make a mistake, the letter comes back with every word still in it. When you send it, it goes into an envelope with a stamp.

<br>

## 20:45 &nbsp; Somebody sorts the post

A second plugin, Ostra Connect, does two jobs. In the header, visitors choose their country, and prices, delivery and discounts change to their currency with fresh exchange rates. Behind the counter, it tells n8n about every new letter and order.

n8n takes it from there. It checks a letter, asks an AI what it is about, how urgent it is and how to answer, and writes that back into the shop as a private note. If the AI is asleep, simple rules do the sorting. If n8n is asleep, the shop tries again later. Nobody gets an automatic reply: a person always reads first.

The workflows are in [`n8n`](n8n), without any keys.

<br>

## 21:00 &nbsp; Closing time

The checkout is real WooCommerce, with stock, delivery zones, refunds and order emails. The only invented part is the bank. I wrote a small payment method where you decide whether the payment is approved or declined, so anyone can try both without a card.

Emails never leave the shop. They land in an outbox inside the admin, which is useful when you want to show someone what a customer would receive.

<br>

## What is behind the wall

| | |
|---|---|
| [`theme/ostra`](theme/ostra) | How everything looks: templates, styles, drawings and the 3D lamps |
| [`plugin/ostra-studio`](plugin/ostra-studio) | What the shop can do: lamp details, the demo bank, the letters and the outbox |
| [`plugin/ostra-connect`](plugin/ostra-connect) | Currencies, and the line between the shop and n8n |
| [`n8n`](n8n) | Four workflows: letters, orders, a daily report and problems |
| [`web`](web) | A copy of every page that runs without a server |
| [`tools`](tools) | The script that makes that copy |
| [`brand`](brand) | The logo |

The theme and the plugin are separate on purpose. If the shop ever gets a new look, the lamps, letters and orders stay.

It is made with WordPress, WooCommerce, PHP, MariaDB, JavaScript, Three.js and GSAP. There is no page builder and no ready-made theme.

<br>

## About the live version

[ostra-lighting-studio.vercel.app](https://ostra-lighting-studio.vercel.app) shows the copy in `web`. It looks and moves like the original, and you can fill a cart, get declined by the bank and post a letter. All of that stays in your browser. Accounts, stock, the admin and n8n need the WordPress version.

<br>

<img src="brand/ostra-mark-colour.svg" alt="" width="44">

Nothing here is for sale. The lamps, the studio and the cat in the last window are made up.<br>
Type: League Spartan and Albert Sans, both under the Open Font License. Code: GPL 2.0 or later, like WordPress.