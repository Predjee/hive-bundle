# Changelog

All notable changes to this project will be documented in this file. Upgrade steps and the full list of renamed
classes, templates, translation keys and configuration options are in [UPGRADE.md](UPGRADE.md).

---

## [Unreleased]

What will be 1.0. What is marked `@api` stays as it is until 2.0.

### Added

- **Gates and turnstiles open by themselves.** Add a gate once, switch it on at the doors of your events, and it lets people in by the same rules as a phone. Any make works that can send a request
  to one address, `/_hive/access`; see [Gates and turnstiles](docs/developer/extending/access.md). For developers: `AccessPointsInterface` lets the same gate open for something else, such as a receipt or a badge.
- **A phone at the door can open the gate.** Each make is a package of its own behind `GateOpenerInterface`; [`yiggle/hive-assa-abloy`](packages/hive-assa-abloy/README.md) for speed gates with Modbus is the example. It was not tried on a real gate yet.
- Say how many people can be inside at once, for an event or a part with times of its own, and how long somebody stays. Times that run through each other then count together: on the site, at the door and when somebody changes their time.
- Somebody who chooses the time of a second part reads which times are at the same time as what they chose before. The planning says when hours you enter run through each other.
- **Addresses of your site from the start.** The installer proposes `/cart`, `/my-account` or `/winkelwagen` in place of `/_hive/en/cart`, also with `--addresses`. The link to pay, an invoice, going
  on with a form later and the page to stop mails can have one too; links in mails that were sent before keep working.
- **Tickets and money say the same.** A ticket whose money you gave back opens nothing any more, also when the rest of the order stays, and its place is free when you say so. Who pays after an event
  was called off gets no ticket but the news, and the money back. A refund the payment provider refuses days later shows with the event, and can be tried again. A product in the shop that is a ticket is
  sold out when the places are, and when the event is called off. That also holds for whoever pays at the very moment it is called off.
- For developers: `OrderRefundFailedEvent`, `RefundInterface::releasesPlaces()`, `SubmissionHoldsInterface::itemsOfOptions()` and `LatestPaymentStatusesInterface`.
- **A form can look like what it sells.** A concert shows tickets with a number beside each, a park a calendar with what every day costs, a museum the times of a day as tiles, and a walk asks person by
  person. It is a setting of the question, works without JavaScript, and a few lines of CSS give each event a face of its own; see [Styling](docs/user/styling.md#what-is-for-sale). The overview says
  *2 × Adult* instead of a row for each. Not only for tickets: any question with prices can.
- **From an event to a form with one press.** *Make the form* on the screen of an event gives a form that sells its tickets, with a number of each or person by person, a calendar when there are
  times, and a confirmation that goes out. An editor whose own clock says something else than that of the site hears that, before a door opens an hour late.
- **The camera is the screen at the door.** The answer fills it, green or red, with why and what to do; it says the time of their water park with *Come in*, starts by itself after the first time, has
  a light, and works on its side and on a tablet. A part with times of its own can be moved at the door too.
- **Mails that fit what somebody did.** A ticket says when and where to be, with a file for the calendar; a registration says that the place is settled, an order what was bought, a question that
  somebody reads it. That is what a mail says while you write nothing; a customer no longer gets the subject of the mail to you. The answers are a short list below it. Developers add their own with
  `MailWordingInterface`.
- **The ticket looks like one.** The event large, when and where, the code below the line, and a stamp for each evening somebody was there.
- **An event with a look of its own.** A few lines under `yiggle_hive.brand.looks` give a concert its colours, fonts and shapes; an editor chooses the look for a form, and its tickets and
  mails wear it too. `brand.tokens` sets any property of the stylesheet from the configuration. See [Configuration](docs/user/configuration.md#a-look-for-one-event).
- **A ticket says where it is and what it is.** An event has a place, a kind of ticket a few words for who chooses.
- **A planning for tickets with a time.** Say once what a usual week looks like, and only what is different for a season, a week or a single day; the shortest period counts. A calendar shows it with
  who comes. It goes on by itself, and a day you close keeps the tickets people have and shows who to tell. A part of an event can have times of its own: one ticket for the park on Saturday, with the
  water park at 12:00. See [Tickets](docs/user/tickets.md#planning).
- `hive_form()` takes the form a page's form selection gives, `{{ hive_form(content.form) }}`, and shows nothing while the editor chose none. A UUID still works.
- **Tickets, and a door that scans them.** Say what is checked, such as the entrance, each day or a drink, and what each kind of ticket opens: once, once a day, ten times or as often as they
  like, at a time they chose or whenever. People choose them in a form, each participant their own, buy them as a product in the shop, or you sell them at the door. Everybody gets a code in
  the mail and on a page to show or print. Any phone is the scanner, without an account: it scans the code of a door once. An organiser sees whose phones are connected, disconnects one, and a door stops by itself after its last day. It
  opens and goes on without a connection. On the screen green is come in, red says why not, and whoever stands there can let somebody in anyway. More phones work
  together, it goes on when the connection is gone, and somebody without a phone is found by name. Places count once for the site, the shop and the door. A place can scan who leaves too: a park sees how many are inside, a walk who is still on the way. A busy day can cost
  more, an early price ends by itself, and an extra can be for who has a ticket only. People can come at another time by themselves, until as many hours
  before as you say. An overview says how the sale goes, per day and per kind.
  You tell everybody at once that it starts later, or call it off and give
  the money back. Off unless `tickets.enabled` is
  set; see [Tickets](docs/user/tickets.md) ([ADR 095](docs/adr/095-a-ticket-is-one-person-of-a-registration.md), [ADR 096](docs/adr/096-a-kind-of-ticket-says-what-it-opens.md),
  [ADR 097](docs/adr/097-a-visit-ends-when-somebody-looks.md)).
- **Paste a list of people.** A school that registers a hundred children copies them from a spreadsheet, or chooses a CSV file, instead of typing row by row. Switch it on in the settings of a
  repeatable group. A group takes 200 rows now instead of 50, and says so when PHP itself takes fewer, where it lost the last people without a word.
- **A question in a group can take its options from a list too**, such as products of the shop or tickets of an event. That only worked for questions outside one.
- **A repeated group calls its rows what they are.** *Walker 1*, *Walker 2* instead of *Row 1*, with one word in the settings of the group.
- **Whoever comes back from paying sees the result.** With a form halfway down a page they landed at the top, and had to look for *Thank you* themselves.
- **Starting a form over empties the overview of what it costs too.** It kept the old total beside an empty form.
- For developers: `OwnMailInterface` sends a mail of your own to who sent a form, `MoneyOfOrdersInterface::resume()` sends a refund again that did not reach the payment provider,
  `SubmissionAnswersCorrectedEvent`, `SubmissionAnonymizedEvent` and `CountedEntriesInterface`, which gives everybody in a submission with what they chose. `KeepsPlacesInterface` says that an availability of yours keeps places for people
  and no goods, `Field::getOptionSources()` gives the lists of a group too, and `SiteClock::text()` writes the parts of a moment you name.
- **A wrong address can be put right.** Until an order is sent, *Correct the address…* changes where it goes, on the packing slip, the label and in a connected system. The invoice stays.
- **So can what somebody typed.** *More actions > Correct the details…* is for a misspelled name, another runner in the team or a mistyped email address, which gets the confirmation at once. Lists and
  exports follow, and the contact moves along. A gift card that was sold goes to the right address too, with a new code when nobody used it yet; WooCommerce gets the corrected addresses.
- **A gift card stops when you refund it, also as a part of the order.** It only did when all of the order was refunded, so somebody could get the money back and still spend the card. The order
  warns you when a part of a card it sold was spent already. A file you refund is no longer downloaded either.
- **Nobody is asked for a review of what they sent back.** The mail also went out for an order that was cancelled or refunded. And who filled a cart on a phone and ordered on
  a laptop gets no reminder of the first.
- **Correct an invoice with the wrong name on it.** *Correct the invoice…* under the documents of an order credits it and makes a new one with the right company, address, VAT number or reference. No
  money moves, and the customer gets it by mail.
- **Picking stays quick on a busy day.** The page asked the database six times per waiting order; now it asks as often for two hundred as for one.
- **An order with an invoice cannot be deleted by accident**, on its own, with a selection or with its form from the trash. Your revenue of last year went with it.
- The *Activity* tab of products and categories, and the trash, say what happened in words instead of a key.
- **A product you remove is still sent to who ordered it.** It vanished from the packing slip, the picking list and the order.
- **A discount code comes back when you cancel the order**, so a customer who got nothing for a code that works once can use it again. An order also warns you when a refund would go to a gift
  card that is blocked or has ended.
- **Paid orders are kept for your books**, also without an invoice. The default of a new form deletes submissions after 12 months, and last year's sales went with them. Now only the answers and
  files go, and the order stays as long as an invoice does (`commerce.invoices.keep_years`).
- **Refund an order that was paid by transfer or in cash.** *Refund money…* was only there for online payments, so a business that returned something got no credit note and the VAT stayed in your
  report. You pay the money back yourself, Hive does the rest. A cancelled order of which a part had come in can be ended the same way.
- **Saving a product undoes nothing of others.** A page that was open for an hour put the stock back to what it was then, so what had been sold since could be sold again. Now only what you
  changed is saved, also when a colleague saved the same product. A count you change goes up or down by as many as you made it.
- **You see it when mails and invoices do not go out.** *Orders* and the submissions of a form say so when the queue does not run or something failed; it was only on the *Processing* page.
- **Upgrading from 0.8 is five steps**, at the top of [UPGRADE.md](UPGRADE.md): the database, the installer and the check do the rest.
- **The month adds up for whoever does the books.** *Revenue and VAT* says how it was paid: online, by transfer or by hand, or with a gift card. By the day of the order, a cancelled order is taken
  off on the day you cancel it instead of vanishing from a month you already reported.
- **A CSV file holds amounts below zero as numbers.** A mark against formulas stood before them, so a spreadsheet left every refund out of the sum.
- **Cancelling an order says what is still open.** It proposes to put the products back in stock when nothing was sent, says whether the customer gets a mail (a new checkout sends one), and the order
  shows how much was not paid back yet. Your own code says what was handed over with `HandedOverInterface`.
- **A review on the website no longer breaks the pages of products that link to it.** Your own `ProductDisplayInterface` always gets a plain list.
- An import that links products to each other no longer reports more rows than the file has.
- **Sending is never free by accident.** A price for a delivery method has to be filled in; 0 is free.
- The product list says *On order* instead of *Sold out* for what you sell with a delivery time, and a gift card names the address its code went to.
- **What a box holds is what its packing slip says.** When something was not on the shelf, the slip lists what is in the box and what comes later. The order is *Partly sent*, shows what is *Still to send*, and
  says what somebody could not find, so the stock gets checked.
- **Ordered before it is in stock is not sold out.** An order for something you sell with a delivery time no longer warns that somebody else bought the last one. It says how many still have to come in, and
  the product's page no longer says *Available* beside *Not in stock*.
- **Search in *Orders* finds every order**, not only what there is to do.
- **Mails about money name the order and the amount**: *We have refunded money for order 1A2B-3C4D*, with how much. The page of the payment provider says *Order 1A2B-3C4D* too, instead of *Checkout*.
- **A customer sees what was paid back** on their order, and a credit note is called one. A unit that never came and was paid back no longer keeps them from returning what they did get.
- A gift card that paid a part shows on the page after ordering. An invoice of which a part was credited is *Partly credited*. A return that came back damaged is not put up for sale by itself.
- What members of a group spent is without what they got back. An editor who orders for a customer presses *Save for the customer* and comes back in *Orders*.
- On a phone, filling in how many you found and the list of orders to pick fit the screen.
- **Back from the payment page, and everything is still there.** Who goes back, or whose payment fails, can change the order without typing it all again; the answers go once it is paid. After paying,
  loading the page again shows the order for half an hour instead of an empty cart.
- **A field filled in right no longer looks wrong.** It took the main colour of the site, which reads as an error when that is red. Your own CSS can still colour `hive-field--valid`.
- On a phone the page scrolls to *is in your cart*. Pages in the layout of your site no longer put a second `<main>` in it.
- **Every role sees what it needs, and no more.** Who sends orders no longer needs a right on forms to see orders, returns and invoices. Who may only look gets no buttons to change the checkout or a
  form, nor a button to contacts they may not see. The preview beside a product works for editors without pages too.
- **A second step at login, explained.** Sulu has it; the list *Before you go live* now says how to switch it on for everybody, with an app and backup codes, and what to do when a phone is lost.
- **The pages say how to get this version.** Until 1.0 is out a plain `composer require` brings 0.8, so they ask for `:^1.0@dev`. The installer asks for the packages beside it with a number too, and
  the setup check says that Sendcloud has no keys instead of that it refuses them.
- **Order picking you need no manual for.** One product at a time: where to go, a picture, how many to take and which box they go in. Then a second step to pack and send. What
  comes next and what is done stands below, and an order leaves the round with a button that says so.
- **The checkout says what it lacks.** No link to your terms, no way of paying that is ready, no question about delivery: it was found out all along, but the screen of the checkout had no place for it. Now it
  stands above the steps, with a button to where you solve it.
- A question for consent with a link but no text for it said the address, such as */en/terms*. It now says *Read it here*.
- **The link to withdraw stands on a page once.** The cart leaves it out when your footer has it.
- **Price and stock in the product list.** Every product says what it costs, as a visitor sees it, and how many are left. Your own prices join in with `ProductListPricesInterface`.
- **What has to be done stands out.** *Mark as sent* is the button you see first on an order; mailing the confirmation again is under **⋯**. *In this set* stands below the price of a product.
- **After paying the page says *Your order***, and its summary leaves out boxes nobody ticked and the consent somebody just gave.
- **Your CSS has the last word on the state of a field too.** The colours of a right or wrong field could not be changed from your own stylesheet; now they can. A required field that is still
  empty shows its ring when it has the focus. Classes nothing used any more are gone from `hive.css`, and its source has one file per component.
- **Forms work without JavaScript to the last question.** Adding and removing a row of a group did nothing without it, and an optional question that follows an answer was never seen. A test in a
  browser fills in the same form with and without JavaScript.
- **One page for frontend developers.** Look, templates, scripts and a widget of your own on the product page, with where to read on: [Frontend](docs/developer/extending/frontend.md).
- **A text for each one.** Who orders three mugs writes three names, on the product and again in the cart. The shop asks for a missing one before the checkout.
- **Sales and Shop are two menus.** *Sales* is what was sold: orders, picking, invoices and revenue. *Shop* is how you sell: checkout, delivery, promotions, discount codes, price
  agreements, gift cards, reviews, waiting for stock and withdrawal.
- **Every screen says what it is**: its name in the menu stands above it.
- **The checkout opens at once**, as a screen of its own under *Shop* with its questions, payment, mails and settings, instead of a list of forms. A form kind of yours can do the
  same with `FormKindWithScreenInterface`.
- **The installer sets everything up**, when you say yes: caches, tables, the queue, the rights of editors and the admin build. In a script: `--setup`.
- **What you add works at once.** A category or a property could not be added while a switch on the screen was not touched. A new question now shows its price, and its answer is in the mails,
  unless you say otherwise. A checkout with a way of paying that is ready no longer says that it is not.
- **A discount code that does not work says so** beside the total while a customer types, not only after *Order and pay*.
- The phone number from the account is filled in at the checkout. Links that look like a button keep their own colour, whatever the links of your site look like.
- **Returns, from *I send it back* to the money.** Customers announce a return in their account, from the mail or with their order number, and get the address or a free label. You see what is on
  its way under *Sales > Returns*, say what arrived and what can be sold again, and refund it with the delivery cost when nothing stays with the customer. Stock and warehouse follow. See
  [Returns](docs/user/returns.md).
- **Addresses that fit your site.** The cart at `/winkelwagen`, the checkout at `/afrekenen`, the account at `/mijn-account`: per language, and per webspace when they differ. Names of routes, old links and links
  in mails keep working. See [Your own addresses](docs/developer/extending/addresses.md).
- **Your coding agent knows Hive.** With Symfony AI Mate in your project, Claude Code, Codex or another agent searches the guides of your version, reads the types you may build
  on, and sees what your project has on and what its setup misses. See [Working with a coding agent](docs/developer/coding-agents.md).
- **A new price starts with tax on it.** A gift wrap or another extra in the checkout begins at the standard rate, as long as you charge tax. It began without.
- **Documentation with the whole picture.** [How it all fits together](docs/user/how-it-works.md) and [Your order flow](docs/user/order-flow.md) for who runs the site,
  [What happens when](docs/developer/flows.md) and the [data model](docs/developer/data-model.md) for developers, and a diagram on every page that explains a process.
- A withdrawal with an order number nobody knows, such as one with a typing error, is under *Shop > Withdrawal > Submissions*. It was only in the mail.
- **An installer that shows you the way.** Every module and service says what you get, corners and font are chosen with the arrows too, an answered question takes one line, and it says what it is
  busy with. `yiggle:hive:check` starts with what needs you; `-v` shows the rest.
- **The installer asks who takes your payments and who makes your labels**, and gets the package with its configuration: Mollie, Stripe, Sendcloud, MyParcel or DHL. Later: `--services=stripe`.
- **Labels and pick-up points of MyParcel**, for PostNL, DHL, DPD and UPS from the Netherlands: `yiggle/hive-myparcel`.
- **Labels of DHL Paket**, also for returns, with the contract of a shop in Germany and a sandbox to try it in: `yiggle/hive-dhl`.
- **An installer to tick.** `yiggle:hive:install` shows every module: tick what you want, and what it needs comes along. It asks for your house style too, and proposes the
  colour, logo and fonts it finds in your site. Run it again to add a module.
- **No field you have no use for.** *External ID* shows only on what really comes from another system, and is not typed by hand any more.
- **Each module brings its own texts**, as it does its code, tables and templates. Keys are the same, so your own translations keep working.
- **An order goes out once.** Two editors, a double click or a picker beside the order screen can no longer make two parcels, two labels and two mails of one order. Two pickers
  cannot pack one box, and a round ends when the last box is closed, whoever closes it.
- **A code that is taken says so**, in every field of the admin, such as an external ID of a tab or category. It was an error page.
- **A size "0" is a size.** A variant, address or label no longer loses a part that is just the number 0.
- **WooCommerce:** prices in a currency without cents, such as yen, come in as they are; a product that is gone there no longer makes WooCommerce switch its webhook off; and
  when a part of Hive is off, the message says which one to switch on.
- **Pay with Stripe**, beside Mollie or instead of it: `composer require yiggle/hive-stripe`. Cards, wallets, iDEAL, Bancontact, SEPA and what else your account has, with
  refunds from the order, chargebacks and *try again* for who goes back. A provider whose webhook looks different can now say so with `PaymentNewsInterface`.
- **Your layout, whichever block it has.** `theme.page_template` works with the layout of a new Sulu site too, which has a block `content` and no `body`; the pages of the bundle
  were empty in it.
- **Links in mails that work.** The setup check warns while `DEFAULT_URI` is still `http://localhost`, where the link to log in would go.
- **One package, and only the parts you switch on.** `composer require yiggle/hive-bundle` is everything; `yiggle:hive:install` asks what the site will do. What connects another system, such as
  `yiggle/hive-stripe`, is a package beside it.
- **Only the tables you use.** A site with forms has no tables of a shop. Switch a part on later and `doctrine:migrations:migrate` makes them; switch it off and they
  stay, with everything in them.
- **What our own parts use, you can use.** Commerce, the shop and contacts know forms only through public types: the questions of a form, its receipt, and interfaces
  to check it, show something beside it, or add a chip to its inbox. See *Around a form* in the developer guide.
- **Promotions without a code.** *Shop > Promotions* gives 3 for 2, the second at half price or one free with each one, for everybody or a group, on everything or
  some products, from when to when. Customers read it beside the price, and the cart works it out and says so when they are one unit short. On the order, what is free is a line of its own.
- **The old price, struck through.** Beside every lower price: in lists, on the product, in the cart and in the checkout, for a sale, a price for a group, more
  at once and a promotion. The cart says what somebody saves. An amount to refund says per line what was paid, so a free unit is not refunded by mistake.
- The summary of the checkout and the mails say how many units of a product were ordered.
- **An account that is yours.** Orders, what somebody sent and their details each have a page and a place in a menu, and an order has a page of its own with
  its lines, addresses, *Order again* and the way to withdraw. `hive_account_part()` puts any part of the account on an ordinary page of your site,
  which can stay in the cache. Give a section of your own a page with `AccountPageInterface`.
- Customers change their own name, address and phone number in the account. It is on their contact in Sulu, and the next checkout fills it in.
  Keep it in another CRM with `PersonDetailsInterface`.
- **Notes, follow-up and labels for contacts.** Write down what you agreed with somebody and when to come back to it; *Contacts > Follow-up* shows what is late, for today and
  later. A group can hold everybody with a tag. Notes are part of what somebody downloads or has erased.
- **Stop halfway and go on later.** A long form can offer visitors a link by mail to what they filled in so far, for 30 days and on any device. It is sealed with the
  key in that link, so nobody else reads it, editors included.
- **Often bought together.** Product pages and the cart offer what customers buy in the same order. Replace it with recommendations of your own through
  `BoughtTogetherInterface`.
- **Shipping labels.** *Mark as sent* makes the label with your shipping service, opens it to print and mails the customer the tracking link; the parcels of a whole day go in one
  go. The order and the account say when it is delivered, and customers can choose a pick-up point near them in the checkout. Sendcloud is a package of its own,
  `yiggle/hive-sendcloud`; connect another carrier with `ShippingServiceInterface`. `shop.practice_carrier` lets you try it without a contract.
- **Order picking**, a part of its own. *Sales > Order picking* makes one list of the goods of several orders, in the order of your shelves, with a
  numbered box per order; tick off, scan or print. What is not there waits for the next round. Whoever picks needs one permission and sees no amounts. It takes the orders
  of the shop, and just as well only those of WooCommerce, or of your own system with `OrdersToPickInterface`. Off unless `picking.enabled` is set.
- **A warehouse**, a part of its own. *Catalogue > Warehouse* knows every place, such as A1-14, and what lies there. Put away what comes in, move it, count it, and see
  what happened to a product; the stock follows. What is sent leaves its place and what comes back returns to it. Order picking walks to where the goods are, and to
  your reserve last. Add a whole row of places at once and print their stickers. Off unless `warehouse.enabled` is set.
- **Amounts of any size.** An order is no longer limited to 21 million, which is little in rupiah or Colombian pesos.
- **Send an order in parts.** Choose what goes in a parcel. Each has its own tracking link and mail, and the order stays to do with what is left.
- **Product sets.** Sell a gift box or a kit as one product. Its stock follows from its parts, also with a stock elsewhere, and the packing slip says what is in it.
- **The customer's own text.** Ask for a name to engrave or a message for a card at *Add to cart*; it goes along to the order, the mails and the packing slip.
- **What people wait for.** *Sales > Waiting for stock* shows how many people wait for what is sold out.
- **Who follows up.** Give a note on a contact to a colleague; *Contacts > Follow-up* shows yours first.
- **Prices at the question.** A form says what a choice, an extra or a piece costs where somebody picks it, and not only in the overview. It is on for new questions;
  switch on *Show the price* for the ones you have.
- **Gift cards.** Sell or give them; the code on the cart pays what it can, the rest is paid online. A refund puts money back on the card. Add your own money paid
  beforehand with `PrepaidMeansInterface`.
- **Contacts from a list.** *Contacts > Import* adds people from a CSV file, with tags and their consent. Nobody is added twice, and who is known keeps what is there.
- **Something to download.** Sell files, such as an e-book: who paid gets them in the mail and in the account, nobody else can open them.
- **Results**, a tab on every form that adds up what everybody answered, per question and period.
- **Rating**, a field with stars or a scale from 1 to 5, 1 to 10 or 0 to 10.
- **A form that opens by itself.** *Open the form on a date*: until then visitors read from when they can fill it in.
- **Sell what is sold out.** Per product or variant, with in about how many days it is delivered.
- **A product feed.** Google Shopping, Meta and price comparison sites read what you sell from one address per website and language. A product type names the brand and barcode.
- **Products per website.** With more than one webspace you choose on which ones a product is shown, one by one or for many at once.
- **Changes to a product that are not live yet.** Save without publishing, see them in the preview, and publish or throw them away. With `catalog.approval` only who has the
  right to publish puts them live.
- **Reviews.** Customers review what they bought, from their account or a mail; you read, show and answer them under *Sales > Reviews*.
- **A cart for later.** Visitors mail themselves a link to their cart, and customers who agreed to mailings can get one reminder of a cart they left.
- **Delivery by weight.** A price for sending can hold up to a number of kilos, per country. A product type says which property is the weight.
- **Back in stock.** Who finds a product sold out leaves an address and gets one mail when it can be ordered again.
- **Wish list.** Keep products for later, without an account; with one the list is the same on every device. `hive_wish_list_link()` goes in your site's header.
- **A signature in a form**, drawn with a finger or mouse or typed as a name, kept as a picture.
- **Calculations in a form.** Square metres, nights or the number of packs, worked out while somebody types and again on the server, also per row of a group and
  with a price per unit. Work something out your own way with `CalculatedFieldTypeInterface`.
- **Price agreements.** *Sales > Price agreements* gives a group of customers its own prices, on everything, on categories or on some products, and
  everybody a lower price from a number of units. Customers see *Your price* once they are logged in, while pages stay cached for everybody. Groups from
  another system come in with `BuyerGroupsInterface`. When you enter an order for a customer, you choose above the cart whose prices they pay.
- **Orders by phone.** *New order* above the orders opens the shop for a customer: choose products, fill in the checkout, and say whether they get a link to
  pay by mail or pay outside the site. *Fill in for somebody* above the submissions does the same for any form. Afterwards you are back in the admin,
  where it says who entered it.
- **Changing a form while visitors use it.** *Save, not live yet* keeps your change in the preview until you press *Publish*. *Versions* shows what visitors
  got before, when and by whom, and puts one back. An API client saves with `?action=draft` or `?action=publish`; without it a save goes live as before.
- **From an empty install to a first order.** *Sales > Orders* says what to do while there is no order: who you are, a product with a price, how you
  deliver, a checkout online. Then it leads to the page with everything you sell.
- `yiggle:hive:grant-rights` gives a role the rights of everything you switched on, so its menus show at once. `yiggle:hive:check` says when nobody
  may see a part.
- **Sales with a beginning and an end.** On a product, or on many at once with *Change products*: a price or a percentage off, from when to when. The old
  price comes back by itself, and visitors read what it cost before and until when it lasts.
- **Revenue and VAT.** *Sales > Revenue and VAT* shows what was sold in a month, quarter, year or any period: per country and rate, with what was paid back
  taken off, by the day an order was paid or placed. Every order and refund behind it is one file, for all checkouts and forms together.
- **Less to fill in.** A new product without an article number gets one from its name, and a new form mails the address of your business settings. Without a
  shop, answer with your own `OrganisationMailboxInterface`.
- A warning about a missing tax rate only comes when something you sell uses that rate. Your own order lines say so with `TaxedOrderLinesInterface`.
- The product search shows every product until a visitor types something, under the title *Products*.
- *Help* says what each screen of the shop and the contact groups is for.
- **Start a form from an example**: contact, a registration, a request for a quote or a newsletter, with its questions in place. *Duplicate*
  copies a form you have. Add your own examples with `FormTemplateInterface`.
- **What fits my car?** Or my printer, my phone, my machine. Say per product what it fits, and visitors choose make, model and engine once: lists
  show what fits, each product says yes or no, the cart warns, and the page of the car shows its parts. A licence plate or serial number can start it with
  `FinderLookupInterface`. It is a kind of property, so it works for everything that fits something. See the
  [examples](docs/user/catalog/examples.md) for this and other shops.
- **A checkout that asks only what this order needs.** *What we already know* is a field for the rules of a form: what is in the cart, or the
  group of a customer who is logged in. Ask for a licence plate only with car parts. Add your own with `KnownChoicesInterface`.
- **Selling by the rules of every country you sell to.** `yiggle:hive:check` compares the shop with what the law asks there; the EU and the EEA are
  built in, add others with `MarketRulesInterface`. Send your terms or a notice with the confirmation, per country and language: an extra text in a mail
  now takes *Files to attach*. A *Text / image* in a form can be folded. See [Selling by the rules](docs/user/selling-rules.md).
- **The price per kilo, litre or metre**, beside the price in lists and on the product's page.
- **On a phone the whole order is right above the last button**, with delivery in it, instead of on top.
- `shop.withdrawal_countries` offers withdrawing only where customers have that right, for shops that sell in and outside the EU.
- `shop.lowest_price_days` and `shop.price_units`, for markets with other habits.
- **More answers to ask for.** What the business settings say (`BusinessProfileInterface`), who is in a group of contacts (`ContactGroupsInterface`),
  what somebody sent (`ContactSubmissionsInterface`), the invoices of an order (`InvoiceLinksInterface`), how far it is (`DeliveriesInterface`) and
  where to pay again (`PayAgainInterface`). Your own Doctrine entities can relate to `FormInterface`, `SubmissionInterface` and `OrderInterface`.
- **Properties only you see**, such as a supplier or a note, with *Visitors see it* off.
- **An import that takes names.** Choices are read by name too, and new ones are added when you ask. A refusal says which value and column.
- **Your own numbers.** `catalog.page_size`, `catalog.linked_products`, `catalog.picture_format` and `shop.cart_offers`.
- **Products that belong together.** A property of the kind *Linked products*, such as *You also need* or *Parts that fit*, shows on the product
  page as products with picture and price instead of as names. Choose one of them under *Offer with it in the cart*, and the cart offers what
  the customer does not have yet, added with one button.
- **Products with pictures in a form.** A field that offers products from the shop shows their pictures when it has all choices in view. Your
  own lists can too, with `SourceOption::withImage()`.
- **Found by number.** Visitors find a product by its article number, that of a variant, and any number in a text of the product, with or
  without the spaces and dashes in it. The best match comes first; it was always by name. Linked products travel in a file by article number instead of by id.
- **Several at once.** Select submissions to mark as handled or delete, and orders to print the packing slips of or to finish, with a mail to
  every customer.
- An order shows how many of what to get ready, with the article numbers, on the screen and on the packing slip.
- The list of forms can show only those online, or only the drafts.
- Products are found by their name in any language and by the article number of a variant. A product without a name in the language of the list
  shows the name it has in another.
- *Continue shopping* on the cart.
- **More to build on.** Show something of your own beside a submission or an order, with buttons (`SubmissionSectionsInterface`), add to its history, offer
  editors a mail variable (`MailVariablesInterface`), attach a file to a mail, tell search engines what a product costs, and let your own work on
  the queue say what it does, name what a failed message was about, and add your own figures to *Settings > Processing*. One class can implement
  several of these. Show a button or a line in every mail with `MailPartsInterface`.
- **Installing takes two steps less.** `yiggle:hive:install` also sends the background messages to the queue and adds the admin to your Sulu
  build. Run it after an update too: it adds the messages of the new version.
- **WooCommerce.** The package `yiggle/hive-woocommerce` sends paid orders there and brings stock, prices and *sent* back, with a webhook at once.
  See its [README](packages/hive-woocommerce/README.md).
- *Sales > Delivery* shows what each method costs where, and *Contacts > Groups* looks like every other list.
- On a phone the filters of a product list are folded, so the products come first. An empty cart leads to all products.
- The overview of a checkout says when it does not ask how to deliver, lets customers agree to terms without a link, or sends no files to keep. Your code can add its
  own warnings with `FormOverviewWarningsInterface`.
- After ordering, a customer sees the number of the order, what was ordered and what was filled in. New checkouts have it; turn it on in others
  under *Settings > After sending*.
- *Online, now* is chosen already when a customer can also pay afterwards.
- A bridge can add its own checks and scheduled tasks: `SetupCheckInterface` and `ScheduledTasksInterface` are public API.
- **For developers and their agents: is a decision still true?** With Symfony AI Mate, `hive-decisions-check` looks at the architecture decisions in `docs/adr` of your project: every part filled in, a
  test that guards it, and no class, option or file that is gone. The skill `hive-decisions` says when to write one. The decisions of Hive itself were read beside the code and put right.
- **Four more questions to ask.** A *time*, if you like between two times; a *web address* that the inbox opens; a *colour*, picked or typed, that the inbox shows; and a *bank account (IBAN)* that
  notices a typing mistake. A *date* can be limited to days from today, so nobody books yesterday, and says which days you can choose when it is wrong. An option you write yourself can have a picture.

### Changed

- The planning says *Full* in one word when no more people fit in, and the switch to call an event off says that it is only for when it does not happen.
- A new form that costs money shows visitors the receipt, line by line; switch it off under *Payment*. A form that costs nothing never shows one.
- **One clock for the whole site.** Every date and time you enter or read follows the *Time zone* of the business settings, now under *Business details*:
  when a discount code or a form ends, which VAT rate applies, the day money came in, filters, mails and exports. On most servers they followed UTC and were
  an hour or two off. Codes and forms that already have an end keep that moment, so their screen now shows it on your clock: check the ones still to come.
  Scheduled tasks run on it as well. In your own code and templates, use `SiteClock`, `|hive_date` and `|hive_datetime`.
- **Dates in the language of the reader** in mails, summaries and the inbox: *3 April 2027* instead of 03-04-2027, which half the world reads as March.
  Exports write them as 2027-04-03, which every spreadsheet understands, and the search finds a date however you type it.
- **One currency for the site**, in `currency`: products, amounts in discount codes, and what a new form or checkout charges in. A form can choose any
  currency in the world instead of eight. A discount of an amount, or from an amount, no longer counts in a form with another currency.
- **Nobody sells from the Netherlands by accident.** The business settings ask for your country instead of filling one in, and the overview of a form with
  prices says so until you did.
- Totals in mails and amounts in CSV files are written as in the language of the reader.
- **Forms can be switched off** with `forms.enabled: false`, for a site that only shows its catalogue. Every part now brings its own fields, menus,
  mail lines and figures, and works without the code of the parts it does not need.
- A catalogue without a shop no longer shows stock fields, a stock column in files or *Available* to visitors. The
  currency is `currency`, and what a price looks like belongs to the catalogue. See [UPGRADE](UPGRADE.md).
- *Shop settings* are now *Business settings*: they are there for every site that takes payments, also without a shop. *Sales* comes before *Catalogue*.
- What visitors send is a *submission* on every screen, no longer sometimes a registration.
- *Settings > Processing* says in plain words what each figure means and what to do.
- The name comes first on a product's page.
- Buttons in the shop follow *Corners* of the house style, as those of forms do, and the spacing in a checkout is even.
- Every autoconfigured interface is tagged with its own name; its constant `TAG` is gone. `ProductDisplayInterface::offer()` moved to
  `ProductOfferInterface`. See [UPGRADE](UPGRADE.md).

### Fixed

- A copy of an event has its planning too: the usual week, the periods and the single days, also of parts with times of their own. You can save it at once, without changing something first.
- The Sendcloud, DHL, MyParcel and Stripe packages say which part of Hive to switch on when it is off, instead of naming a class that is missing. A package of your own can do the same with `NeedsPartPass`.
- *Available* on a product and in the wish list has enough contrast on its green background to be read by everybody.
- What somebody types is readable in a dark look: a text box takes the colour of the text of the house style.
- **A picture of a file you sell is closed too.** The file itself was, but Sulu also makes pictures of a photo or the first page of a PDF, and gave those to whoever knew the address. Do you use the
  file you sell as the picture of the product? Upload a small copy for that, and run `sulu:media:format:cache:clear` once to remove pictures that were made before.
- The preview of the house style shows the letters on a button and the colour of a link as the site makes them: a light main colour gets dark letters there too.
- The times of a usual week in the planning of an event no longer have the colour that the legend keeps for *Only this week or day*.
- A filled in name of a product no longer says *Required, and missing in this language* when the admin runs in another language than the product. What is required has a star.
- **Editors can set up an event right after installing.** The right *Ticket events* had no *View*, so a role that got its rights from the installer or `yiggle:hive:grant-rights` saw *New event*
  and then a refusal. Did you use the version before? Tick *View* at *Ticket events* under *Settings > User roles*.
- `yiggle:hive:check` no longer warns about a page of yours at `/tickets`, which works beside the tickets below it, or about the stock of a shop that sells tickets too.
- `SubmissionInterface::getAnswer('wheelchair')` gives one answer by the name of its question, and `SubmissionRepositoryInterface::findByUuids()` many submissions in one query.
- The phones at the door write times as their owner is used to: 14:00 or 2:00 PM.
- **An extra no longer lets a second person in.** An audio guide that *comes on top of a ticket* opened the entrance once more, so the same code was good for two. Such an extra opens nothing now
  that the ticket opens already; choose otherwise and the screen says what that does. Have a look at the extras of your events.
- `yiggle:hive:check` says when PHP on the command line has no time zone. The history of an order then showed its mail an hour before the order itself.
- In *My account* an order of tickets is called *Adult, Audio guide*, and no longer *# 1, # 1, # 2*.
- **The font of the house style is on every page.** The shop, tickets and paying had the font of the computer for everything but the headings.
- **A form in the language of the site is in a language the site has.** Without a language of its own it took that of the project, so a site in `en_gb` showed *2:00 PM* and one in Dutch
  wrote its dates and mails in English until somebody changed `default_locale`.
- **The catalogue is kept in the languages of the webspaces only.** A project that still had Symfony's `en` beside a webspace in `nl` or `en_gb` asked for every product in both.
- **`make:hive-field-type` works again.** It looked for its templates in the wrong folder since the modules moved. What it writes extends `AbstractFieldTypeHandler` now, so it holds only what makes your field different, and it refuses a key that is taken. *Getting started* builds a colour now: its rating got the key
  of the field the bundle has itself since 0.9, and stopped the container.
- **The installer says only what is still left to do.** Run again to add the shop, it asked once more for the layout, the search and the payment provider the site had already.
- **A site for a region, such as `en_gb` or `nl_be`, shows its pages.** With the layout of the site around them, tickets, the cart and paying ended in an error as soon as that layout linked to a page.
- **A new Sulu project shows its stylesheets.** AssetMapper read the admin's `node_modules` too and stopped at the first import it could not follow, so the site lost its CSS while you built it. The
  bundle leaves `assets/admin` out of it; the lines in `asset_mapper.yaml` are no longer needed.
- The dates of a kind of ticket no longer lie over each other on a laptop.
- **The thank-you shows on a page that browsers keep.** Sulu lets a browser keep a page for four minutes. Whoever sent a form or came back from paying within that time got the empty form from their own
  browser back, as if nothing had happened. The way back has `?hive_sent=…` now.
- **Files right after paying.** The page after an order has a button to the downloads, not only the mail, and that mail no longer waits for a parcel when there is none. For developers:
  `KindMailWordingInterface`.
- **A required choice that appears later no longer offers *None of these*.** A choice with prices that only shows after another answer had it chosen from the start, next to its star.
- **Good news is green, whatever your own colour.** With a red house style *Available* and *Fits your car* looked like mistakes. They have tokens of their own, `--hive-success` and
  `--hive-success-bg`.
- **The finder wears the house style on every page.** On a page of the site itself, `hive_finder()` had the green of the bundle in place of your own colour.
- **The CSS of your site for its own top and bottom stays there.** A site with `footer { background: … }` coloured the row of buttons of a form too. The bundle has no `<header>` or `<footer>` of its
  own on your pages any more; a template or selector of yours that looks for one uses the class instead.
- **A page at an address of your own takes what its own form sends.** With `/en/tickets` in place of `/_hive/en/tickets`, choosing another time on a ticket gave an error page.
- **Several choices of one participant read as they were chosen.** In mails, the inbox and exports the tickets somebody ticked for a participant showed as their internal ids.
- **A refund for one of three participants no longer gives away the places of the other two.** With *Release the places* on, a part of the money released everything the registration held on the form.
- **Settings that depend on the questions of a form show them again.** *A place for* and *One ticket for* on the settings of a form only offered the whole registration, not each participant.
- **Money that came in is never half done.** What was interrupted after a payment or refund, by a listener of your own or a server that stopped, is finished by the next webhook or by the worker, once.
  Before, an order could stay without its invoice, mails and webhooks. The worker also asks the provider about payments and refunds that stay open. See
  [ADR 092](docs/adr/092-stored-first-told-second.md).
- **Stripe, tried against Stripe itself.** The customer's email address is filled in on the payment page. A payment that was disputed at once reaches the order also when the key may not
  read disputes, and the setup check says that it may not.
- The page of a return is not kept by the browser, as those of the cart and the account.
- Announcing a return and calling it off again has a limit, 20 times an hour for a visitor. Each time made a label and sent mails.
- `debug:hive` masks every key, secret, token and password in the configuration. It showed those of the captcha and of the Peppol access point when they were not in the environment.
- A double click on *Pay*, or coming back within five minutes, goes on with the same checkout instead of making a second one. Two refunds of one order that were settled at the same
  moment left it *partly refunded*.
- A payment that the provider reports with a lower amount or another currency than was asked completes nothing.
- A form that turned out to be full, or that could not be stored, no longer loses the files a visitor added, and leaves none behind. A file that waited more than a day is asked for again; it was left
  out without a word.
- What a customer adds to the cart right after ordering stays there when the payment comes in, also within the same second. Only looking at the cart while paying no longer keeps the ordered products in it.
- A list in the admin no longer shows the numbers of an earlier filter, or an error of an earlier load.
- An amount with something else in it, such as `1abc2` or `1e3`, is no amount; it was read as 12 and 13. `€ 12,50`, `12 kr` and `1 000,50` are read as before.
- A page of the same name on another port, or without `https`, counts as another site.
- What lies on a shelf, the stock for sale and the log of the warehouse change together or not at all. Counting a shelf and finding what was there already gave an error page on MySQL.
- The mails about an order say what they are about, *Your order AB12-CD34* and *New order AB12-CD34 · €32.95*, instead of the name of the checkout form. A new
  checkout mails a customer when money comes back. Forms of a kind of your own get such words with `FormKindMailsInterface`.
- What you refund before it is sent goes off the list of what to send, the packing slip and the pick list, and an order with nothing left to send is done.
- A product, category or anything else with texts of its own for search engines could not be deleted.
- All mails go through `mail.transport` and are counted, also those of the shop and the account. A mail server that is away for a moment no longer gives an error page:
  the mail goes out later, through the queue. Run `yiggle:hive:install` again to route its message.
- A mail from the queue with a link to a product, such as *back in stock*, was never sent on a Sulu website.
- Nonsense in an address or a request no longer ends in an error page: a page number that is none, a language or a date that does not exist, a group that was removed.
- The setup check names brand colours that are hard to read.
- On a phone, the parts of an order stay inside the page, and a dialog stays open while the order refreshes.
- A customer who closed the tab after paying and ordered again saw the thanks for the first order instead of the checkout.
- An answer of 0 or 1 to a question for a number or text reads as 0 or 1 in the inbox, the mails and the export. It read as *No* or *Yes*.
- The ring around a field you are in, and a few greys, follow the house style. They kept a green or blue tint.
- The number in the cart link, the page around a form and the page to pay again take the house style. They kept the default colours.
- A form with a question of a type the site no longer has, such as one with a price after commerce was turned off, shows its other questions instead of an error page.
- A choice in digits, such as size 38 or 250 g, keeps them in its code and in the article numbers made from it. They were called `property` or `g`.
- A money field in the admin shows its currency on every screen, also for a new delivery method, and no longer writes the amount over it.
- What somebody filled in stays when their last step is refused, such as a price that changed meanwhile. Trying again started at an empty first step.
- A choice question without a single price no longer makes a form look like it costs something: no total of 0, no way of paying to choose and no price columns in the export.
- A new code series starts with the usual code length filled in; number fields in the admin ignored the value they should start with.
- **A page keeps its language while somebody fills it in.** On a site with more languages the receipt, the messages and the next step of a form fell back to
  the site's default language after the first change. The same for the pages behind a link in a mail: paying again, an invoice, stopping mailings.
- On a small screen the list of field types opened below the save bar, out of sight. Panels now scroll themselves into view, and a field you move to with
  the keyboard never ends up behind a bar.
- **Lists of products load faster.** A page with 24 products asked the database four or five times for each; now it asks as often for a hundred as for two.
- **A discount code for a form that is deleted counts nowhere**, and its list says no form is left. Its forms are in a table of their own, so the
  database keeps them right.
- An invoice made just after New Year, while the server was still in the old year, got a number of the old year.
- A date field refused the first day it should accept.
- The business settings asked everybody for a bank code and bank name, also where an IBAN is enough, and parts of a form's settings an editor may not see or change
  looked as if they could.
- A discount of a fixed amount was a hundred times too large in a currency without cents, such as the yen.
- The first checkout of a shop in another currency than the euro asked for euros, so every order was refused.
- A large picture in a *Text / image* made the form wider than a phone.
- A checkout in another language than the visitor's ordered nothing when the products had no name in it: the overview showed € 0. It now sells
  them in the visitor's language, and `yiggle:hive:check` names a language without a checkout.
- Pictures of products in lists and in the cart were blurred: they were made for the admin's lists.
- Visitors never got a filter for a property of the kind *Text* or *Yes or no*, though it could be switched on. Switching a filter on indexes the
  products again; for choices it did not. *Yes or no* without words of its own showed nothing on the product page.
- A product without a price said *Available* with the shop on. A price sent along when the admin's API makes a product was left out.
- `yiggle:hive:check` stopped at the first check that broke, such as before the migrations ran. It now names that one and goes on.
- The list of products took half a minute with thousands of products on MySQL.
- An invoice in the admin was cut off at the right. It now shows as a whole page.
- Times in the history of a submission followed the language of the browser instead of the admin's.
- A new record said *Everything is saved* before it was saved once.
- **Get it ready before it is paid** on a delivery method always showed as off, so it could not be turned off again.
- *Shop settings* said the next invoice is number 1. It now shows the number the next invoice gets.
- The tax rate of a delivery method said *Please choose* while it follows the products.
- On a product page the choices come before the price and the button, so *Choose an option above* is true.
- `yiggle:hive:install` did not write your choices on a new Symfony project, because it took the generated `config/schema.json` for your own
  configuration.
- After logging in or out the browser no longer shows pages it kept from before.
- On a small laptop a chosen order, invoice or discount code opened below the edge of the screen. It now comes into view.

---

## [0.14.0] - 2026-12-26

Customers find their own orders, and your site knows who is looking.

### Added

- **Customer account.** With `account.enabled` customers log in with a link in a mail, without a password. They see their orders, pay what is
  open, follow the parcel, get their invoices again and download what you keep about them, orders from before included. An editor
  chooses per form whether it shows there. See [Customer account](docs/user/account.md).
- **Content by what somebody bought.** Sulu's target groups know whether a visitor is logged in and in which group of contacts they are, so
  a block can be for who bought a product only.
- **A checkout that knows you.** Who is logged in finds their address filled in. `SuggestedAnswersInterface` fills in answers from your own
  system, on any form.
- `AccountSectionInterface` adds a part to the account, `CurrentCustomerInterface` lets your own login open it.

---

## [0.13.0] - 2026-12-26

Know who your customers are, on the contacts Sulu already has.

### Added

- **Who sent what.** With `crm.enabled` everybody who completes a form with an email address is a contact in Sulu. The tab *Activity* on the
  contact shows every form and order, and a submission says how often its sender was here before.
  `yiggle:hive:link-contacts` does so for what was sent earlier. See [Contacts](docs/user/contacts.md).
- **You decide who is who.** Give a submission another contact, say that two contacts are one person and undo it, and choose per form
  whether its senders become contacts.
- **Organisations.** Who gives a company name with a tax or chamber of commerce number is put in that organisation in Sulu.
- **Permission to mail.** A consent field can ask whether you may send mailings. The contact shows since when and for which words, and
  everybody withdraws it with one link. `MailConsentsInterface` and two events keep your mailing tool up to date.
- **Groups of contacts.** Who bought a product, sent a form, spent an amount or has been away for months, always up to date, with a file
  for a mailing that holds only who may get one. Add conditions of your own with `GroupConditionInterface`.
- **Requests about personal data from the contact.** Download everything about somebody, or erase it with one button, their contact in
  Sulu included. `yiggle:hive:forget-contacts` removes contacts no submission is left of.
- `PeopleInterface` and `OrganisationsInterface` keep both in another CRM.

---

## [0.12.0] - 2026-12-25

Sell on your own site and have everything in the system you already use.

### Added

- **Orders in another system.** Implement `ConnectedOrdersInterface` and every order is also in the back office of a webshop, an ERP
  or a till: placed, paid, cancelled and refunded. It is told in the background and never forgotten, editors see where an order is known
  and try again when it was refused. See
  [Orders, stock and prices of another system](docs/developer/extending/orders-elsewhere.md).
- **Stock and prices from another system.** `StockFeedInterface` and `PriceFeedInterface` keep the catalogue's stock and the shop's
  prices equal to a system that has them. Hive has its own copy, so no visitor waits, and takes off what it sold before the system
  knew. Editors read these fields and see where to change them. `ItemFeedsInterface` does the same for fields of your own.
- **Sent by another system.** `OrderHandlingInterface` moves an order on, with the customer's mail and a link to follow the parcel.
- Order lines know the article number of what was sold: `OrderLineInterface::getArticleNumber()`, and `articleNumber` on
  `SourceLine` for lines of your own.

---

## [0.11.0] - 2026-12-25

Choose per block: products, shop and templates from this bundle, from your own system, or both.

### Added

- **Overriding one block.** The templates of the catalogue, the shop and the forms are cut into blocks, and
  `yiggle:hive:template` starts an override with only the block you want to change. After an update `yiggle:hive:check`
  names the overrides whose original changed. See [Templates](docs/developer/extending/templates.md).
- **Ports beside the catalogue.** `ProductDirectoryInterface`, `ProductCollectionsInterface`, `OfferChangesInterface` and
  `LowStockLevelsInterface` give your code what the shop uses: the product of a variant, categories and types to choose
  from, telling that a price changed elsewhere, and from which number an item runs low. `ProductViewsInterface`
  reads many products at once.

- **Products from another system.** `ProductSyncInterface` brings in products from a PIM or ERP with their variants,
  languages, categories and new choices, skips what did not change and reports what it refused. What the source fills in is
  read-only for editors, the rest stays theirs, and a product that is gone there is switched off. See
  [Products from another system](docs/developer/extending/products-from-elsewhere.md).

- **Any other system, with Hive first.** `ConnectedShopInterface` and `ConnectedStockInterface` connect another shop, an ERP or a till
  with one class each, several at once. They are asked only about products the bundle's shop has no price for and items the
  catalogue does not count. Their prices get the site's own look, a filter and an order button, and the bundle's shop sells from
  their stock. See [Connecting another shop or stock](docs/developer/extending/another-shop.md).
- **An installer that asks.** `yiggle:hive:install` asks where you keep products, what you sell them with and whether forms
  take payments, writes the configuration, refuses what does not go together and lists what is left to do. A bridge adds
  itself to the answers with `InstallChoiceInterface`.
- `catalog.count_stock: false` takes the stock fields away from editors when another system counts, and
  `yiggle:hive:check` says when that and `StockInterface` do not agree.

- **Moving to another shop.** `shop.selling: false` takes no new orders and shows no prices, while the orders there are can
  be sent, refunded and withdrawn from. `yiggle:hive:check` counts what is left. See
  [Moving to another PIM or shop](docs/developer/extending/switching.md).

### Changed

- The shop uses only the public types of the catalogue.

### Fixed

- With stock kept in another system, an item never ran low: the number was only read for items the catalogue counts.

---

## [0.10.0] - 2026-12-25

### Added

- **Prices.** With `shop.enabled`, a product and each of its variants has a price: on the product page, in the variants'
  table and in import and export files. Every change is kept, so what something cost before stays known. Visitors see it
  on lists and product pages, with the lowest price of the last 30 days beside a reduction, and filter and sort on it.
  Units are held while an order is being paid, leave the stock when it is paid and come back with a refund.
- **A cart.** *Add to cart* on the product page, a cart to change numbers in, and `{{ hive_cart_link() }}` for the site's
  header with the number of products. It works without JavaScript and beside a shared cache, says when a price changed or
  fewer are left, and is kept for `shop.cart_days` days. `yiggle:hive:clean-shop` deletes carts nobody uses. See
  [Selling products](docs/user/shop.md).
- **A checkout.** *Sales > Checkout* holds the form a cart is ordered with. A new one works at once: name, address,
  another delivery address, terms, and *Order and pay* on the last button. Nothing is ordered at a price or number the
  visitor did not see. The cart is emptied when the order is paid, or placed to be paid later. A business abroad and a
  customer outside the EU pay the price without VAT.
- **Delivery.** *Sales > Delivery* holds the ways goods get to a customer, each with a price per group of countries and an
  amount from which it is free, or as pick-up. The checkout offers those that go to the customer's address and asks
  nothing when nothing has to be sent. See [Selling products](docs/user/shop.md#choose-how-goods-are-delivered).
- **Paying afterwards.** Mollie gets the lines, address and language of an order, so it can offer Klarna, Billie and in3.
  A form that is paid online can offer everyone, not only businesses, to pay by bank transfer afterwards, up to an
  amount you choose. A delivery
  method can have orders got ready before they are paid, such as for paying when collecting. See
  [Selling products](docs/user/shop.md#let-customers-pay-afterwards).
- **Discount codes with conditions.** A code can count from an amount, and leave delivery out. The order summary says how
  much more to order. `SourceOption::asSurcharge()` marks a price of your own as one that comes on top.
- **Your own words in the mails about an order.** The *Emails* tab of a form that sells products holds the subject and
  text of the mails that say an order was sent or is ready. `StatusMailFields` gives a mail of your own the same fields.
- **Low stock.** The product list has a view *Running low* with everything to order again, a variant included, and the
  order that reaches the number mails the shop. Your code can listen to `StockRanLowEvent`.
- **Own messages above the order summary.** Implement
  `Pricing\Application\OrderSummary\OrderSummaryNoticeProviderInterface`.
- **Products and delivery in the webhook.** The payload says how many of what was ordered and where it goes. Two new
  events, `submission.fulfilment_changed` and `submission.withdrawn`, tell when an order is sent, ready or picked up and
  when a customer withdraws. Your code can listen to `OrderFulfilmentChangedEvent` and `OrderWithdrawnEvent`.
- **Products and delivery in the export.** The export of a form that sells products says what was ordered, how it is
  delivered and whether it was sent.
- **Orders.** *Sales > Orders* shows what still has to be sent or got ready, with a packing slip, a mail when an order is
  sent or ready, and a link to follow the parcel. Orders of services never wait there. Cancelling and refunding speak of
  stock instead of places, and an order that was paid after the last one was sold names the product that is short. See
  [Selling products](docs/user/shop.md#handle-orders).
- **Withdrawing online.** *Sales > Withdrawal* holds the form a consumer withdraws from a purchase with, as EU law asks:
  no account, a second step to confirm, a mail with the date and time. The withdrawal shows on the order until an editor
  settles it. `{{ hive_withdrawal_link() }}` prints the link for the site's footer, and a product can say it cannot be
  sent back. See [Selling products](docs/user/shop.md#let-customers-withdraw-online).
- **Products in any form.** A *Choice with price* field can offer the products of a category or a type, with the price,
  VAT and stock of the shop. See [Selling products](docs/user/shop.md#sell-products-in-another-form).
- **Option sources with many lists.** `Form\Application\OptionSource\OptionListsInterface` offers a list per category or
  the like, in the form's language. `SourceOption` can be shown as sold out, kept without being offered, or shown with
  its price, and `FollowsAnswersInterface` gives the source what the visitor answered so far. A source is read when
  its options are needed, no longer each time a form is loaded.
- **Order lines that follow the answers.** `Ordering\Application\OrderLine\AnsweredOrderLinesInterface` gives a line
  source the customer's answers.
- **Form kinds can start with fields.** `Form\Application\Kind\FormKindDefaultsInterface` gives a new form its fields
  and the words on its last button.
- **A delivery address.** Fields can be used for a delivery name, street, postal code, city and country. The VAT on goods
  that are sent follows the country they go to, and the order (`OrderInterface::getDeliveryAddress()`), the invoice and
  the e-invoice name the address. Without one every amount stays as it was. See
  [Payments](docs/user/payments.md#what-is-sold-who-buys-and-where).
- **Stock can be put back.** `Catalog\Application\Stock\StockInterface::putBack()` adds units that can be sold again,
  safe beside parallel sales.
- **Own fields on every product and variant.** `Catalog\Application\Admin\ItemFieldsInterface` adds fields to the product
  page, the variants' table and import and export files, and copies and restores them with the product.
- **Own numbers to filter and sort on.** `Catalog\Application\Search\CatalogNumberInterface` adds a number to the search
  index, the filters and the order of a product list.
- **Own content with every product.** `Catalog\Application\View\ProductDisplayInterface` adds HTML to cards and product
  pages and fields to the offer search engines read.
- **Refunding part of an order frees part of its stock.** An availability that implements
  `Submission\Application\Availability\ReleasesUnitsInterface` gets back only the refunded units.

### Fixed

- A discount code on a last step without questions of its own did nothing.
- A new discount code showed its switches as off and no kind of discount, while it was saved as active and as a
  percentage. New records now start with their defaults on screen.
- Two questions with the same label, such as *City* for billing and for delivery, each keep their column in the export;
  before, only the answer to the last one was in it. The second is called *City (2)*.
- An answer to a field with an option source showed the stored value instead of its label in the inbox, mails and
  exports.
- The inbox no longer lists questions the person never saw.
- The product search was always in the site's default language on a site in several languages. Its address can name one
  now: `/_hive/nl/catalog/search`.
- What a product section of another slice (`ProductTabInterface`) holds is copied with the product and comes back from
  the trash.
- An order whose stock is refused while it is placed leaves nothing behind, also for a form without a limit of its own;
  before, the refused registration could stay in the inbox and hold its other items.
- A sale that takes the last unit clears the product's cached pages, so *Sold out* shows at once.
- A product section of another slice (`ProductTabInterface`) can have choices that come from a service; the product page
  failed to open with one.
- The form builder went blank when an editor opened a field that takes its options from an option source.
- *Prices are entered excluding tax* and the lock on a prefilled answer could not be switched on in the form builder.
- On a phone, the last step of a form that costs money shows the whole order above the button, not only the folded bar.
- A required field that shows after a choice carries its asterisk.
- The two buttons after a failed payment no longer touch.

## [0.9.0] - 2026-12-25

### Added

- **A live preview of products and categories.** Beside a product's or category's page the admin shows it as the
  website does and follows what the editor types before saving, through Sulu's preview; nothing is stored until
  *Save*. See
  [Products and variants](docs/user/catalog/products.md#see-it-as-visitors-will).
- **Hive mails on their own transport.** `yiggle_hive.mail.transport` names a transport under
  `framework.mailer.transports` that sends every mail of Yiggle Hive, while the site's own mails keep the default
  transport. An unknown name stops the container from building.
- **The setup check sees whether Stimulus starts.** `yiggle:hive:check` says when `assets/stimulus_bootstrap.js`
  does not start the Stimulus app, which leaves the forms without their conditions and checks and the catalogue
  without its live lists, and shows the two lines to add.
- **A daily mail count.** *Mails in the last 24 hours* in `yiggle:hive:check` and on *Processing* counts the
  recipients of the mails Yiggle Hive sent. With `yiggle_hive.mail.daily_limit` set to your mail host's limit, it
  warns from 80 % and reports an error at the limit. See [Mail limits of your host](docs/user/operating.md#mail-limits-of-your-host).
- **A product catalogue: what products have.** With `yiggle_hive.catalog.enabled`, *Catalogue > Setup* lists the
  tabs, properties of fifteen kinds (text, numbers, measurements, choices, media, linked products and more) and product
  types with their required properties and the properties variants vary in, labelled per language; a click opens one.
  Adding products does not need the setup first. A developer adds a kind of property or measurement in PHP with
  `#[AsAttributeType]` and `#[AsMeasurementFamily]`. See [Setting up the catalogue](docs/user/catalog/setting-up.md).
- **Products and variants on one page.** *Catalogue > Products* adds products of a product type with a form built
  from that type, per language. The details, the variants (made by ticking values per axis, with an example of their
  article numbers first; listed as a table of values, article number, stock and active, edited in place, with their
  other values per variant falling back to the product's) and the sections other slices add are
  one page with one save bar. Choosing a category, a choice or a product type creates a missing one by typing its
  name, within the right to create it; every new product type starts with a description and pictures, unless its own properties have those roles. A slice
  or host adds a section with `ProductTabInterface`. See
  [Products and variants](docs/user/catalog/products.md).
- **Completeness per language.** The product list names what a product still lacks in its language (*Missing:
  Description*, or *No complete variant yet*) and filters on it, and the form marks missing required fields. Developers read a product or variant for the website as a
  `ProductView` from `ProductViewProviderInterface`, with missing translations taken from the language and then the
  site's default.
- **Categories.** *Catalogue > Categories* is a tree with a name and URL part per language, a click opens a category;
  a category moves with its subtree to the top or under another one, gets a category below it from its own page, lists its products in a drag
  order, and goes only once emptied. Products choose their categories. See
  [Categories](docs/user/catalog/categories.md).
- **Products on the website.** In a Sulu site, active and complete products and their categories get pages per
  language (`/products/…`, `/categories/…`) with templates a host overrides, a product selection property type for
  page templates and smart content *Products* by category and product type; saving clears their cached pages.
- **Catalogue search and filters.** With a SEAL engine (Loupe on shared hosting), category pages filter on the
  properties visitors may filter on that their products have, `/_hive/catalog/search` finds products in the visitor's language, and the admin
  product list searches every text. Products are indexed through Messenger on save, the index has a fixed schema so
  setup changes never need it built again, and `yiggle:hive:check` says when it is missing or empty. Page numbers,
  search text and filter values stay within what visitors can choose. See
  [Search and filters](docs/user/catalog/search.md).
- **Make variants at once.** *Make variants* on a product makes every missing combination of the chosen values with
  article numbers from a pattern, and activates, deactivates or deletes several variants together.
- **Product pages with labels, a picture, a description and search engine texts.** A product type names which
  property is the product's picture and which its description, shown as text above the details; each product and category has, per language, its own title and description for search engines,
  URL part, and whether it is indexed and in the sitemap, falling back to its name and description. The page shows
  labels instead of codes and its head carries the title, description, canonical address, language links, Open
  Graph tags and the product as schema.org data; a changed URL part leaves the old address redirecting.
- **Products in one list.** *Catalogue > Products* lists the products, a click opens one, with *Show* (*Active*,
  *Switched off*, *Incomplete*, each with a count), a filter on product type, category (with its subcategories) and
  every filterable property with choices, and badges for a product that is switched off or incomplete.
- **Change many products at once.** *Products › Change products* sets or empties any property, activates or
  deactivates, and adds or takes out categories, for at most 20,000 products the list shows, in the background,
  reporting what was refused. Hosts add their own changes with `BulkOperationInterface`
  ([Bulk operations](docs/developer/extending/bulk-operations.md)). The background work needs one more routing line
  (see the installation's Messenger step).
- **Import and export products.** *Products › Export* downloads what the list shows as CSV, a column per property,
  part and language derived from the catalogue's setup; *Import* reads a file of at most 10,000 rows, matches its
  columns, checks every row first and then makes or changes products and variants, reporting each row it cannot
  import. Hosts add file formats with `CatalogFormatInterface`
  ([Catalogue file formats](docs/developer/extending/catalog-formats.md)).
- **Trash and activity log for the catalogue.** A deleted product or category goes to Sulu's trash and is restored
  with the same ids, variants, values and categories; editors' changes to products, categories and the setup are in
  Sulu's activity log, with an *Activity* tab on products and categories.
- **Products on pages and in the sitemap.** Products appear in the text editor's links, as teasers and in the
  sitemap, and Sulu's *References* list the products that use a media item, page or other product.
- **Stock per product or variant.** The catalogue counts how many units of a product without variants, or of each
  variant, are on hand; an item without a count is always available. Editors fill it in on the product page; the
  product list marks *Sold out* and *Low* (from the product type's *Running low at*) and shows what is sold out.
  Import and export carry a `stock` column, and *Change products* sets, adds and takes stock. On the website a
  product or variant with nothing left says *Sold out*, and category pages and the search can leave it out.
  `StockInterface` reads and takes stock, a host can replace it to keep stock elsewhere, and `StockChangedEvent`
  tells what changed. See [Catalog model](docs/developer/catalog/model.md#stock).
- **Catalogue events for hosts.** `ProductCreatedEvent`, `ProductChangedEvent`, `ProductRemovedEvent`,
  `CategoryCreatedEvent`, `CategoryChangedEvent`, `CategoryRemovedEvent`, `CatalogSetupChangedEvent` and
  `CatalogSetupRemovedEvent` tell a host or another slice what an editor changed in the catalogue. See [Reference](docs/developer/reference.md#events).
- **Duplicate a product and copy a language.** *Duplicate* makes a new product with the values, categories and,
  if wanted, variants of another under a new article number; *Copy language* fills one language from another.
- **The catalogue in the Yiggle Hive look.** The product list shows each product's picture and says what to do when
  it is empty; the screens for variants, changing many products and importing use Hive components. On the website the
  product, category and search pages are drawn in the house style of *Hive settings*: a product page with its
  pictures, its availability and a choice per property its variants differ in, which leads to a variant once every
  property is chosen and redraws only the product part; category and search pages with cards,
  filters beside them on a wide screen, and paging; the list follows the search field and the filters as the
  visitor types or ticks, with the counts beside each filter, without a page load and without JavaScript still as a
  plain form. A number filters with two boxes or, where its property says so, a slider between the lowest and
  highest value found, and a category chooses which filters its page offers. Every element takes classes from `yiggle_hive.theme.classes`,
  as the forms' do (`catalog_card`, `catalog_button`, …), and a host overrides a page, a block or one part.
- **Field type settings in a few lines.** `FieldSetting` builds the settings a field type shows in the form builder:
  `FieldSetting::number('max', 'app.rating.max')->min('2')->colspan(6)`. See
  [Field types](docs/developer/extending/field-types.md).

### Fixed

- **A choice made while the page is still loading counts in the order summary.** On a slow connection the total stayed
  as it was until the next change.
- **The admin API refuses a POST a form on another site could send.** A POST to `/admin/api/hive/*` must be JSON or
  carry `X-Requested-With: XMLHttpRequest`, as Sulu's admin sends it, so CSRF protection no longer depends on the
  session cookie's SameSite setting. A script of the host that posts form data there adds the header.
- **The invoice layout preview shows the latest invoice only to who may see invoices**, as every other invoice screen.
- **A list that failed to load no longer looks empty.** The Sulu lists drawn by the Hive
  table say when the login ended or the load failed, with a button to log in again or reload.
- **The setup check no longer fails after Sulu's own build.** When `sulu:build` created the schema, the bundle's
  migrations skip themselves and Doctrine does not record them; `yiggle:hive:check` now counts a migration older than
  one that ran as done.
- **The menu follows the work.** Shop settings, house style and invoice layout are under *Hive settings* instead of
  Sulu's *Settings* and *Sales*; *Processing*, for technical roles, stays under Sulu's *Settings*.
### Changed

- **Help says what matters.** The help of discount codes says how many can be used now, the help of the products
  how many are not complete and that adding a product creates its type. The payment term, numbering invoices per year
  and a form's currency say why they matter.
- **Help on every screen.** Every Yiggle Hive screen has *Help* as the last toolbar button; its panel starts with
  what the screen is for. The toolbar of each screen follows one order: save and add, preview, the record's own
  actions, delete, help.
- **A list says why it is empty.** When the login has ended, a Hive list asks to log in again instead of saying it
  could not be loaded.
- **The forms are a workspace.** *Forms* lists each form with its registrations and whether it is online, searches
  titles, and opens a form with one click, as products, invoices and discount codes do; a form is deleted from its own
  page.
- **Views in one menu.** The inbox, invoices and discount codes choose their view (*To do*, *Overdue*, *Can be
  used*, …) in one *Show* menu with the counts next to the search instead of a block of chips, so the list starts higher.
- **Settings show only real changes.** A settings page no longer says a part changed when a field only filled in its
  default on opening. Dashboard cards in one row are equally tall.
- **Screens share one frame.** Settings pages, the inbox, the form overview, *Processing* and the invoice layout lay
  out in the same page frames, so margins and columns match. The invoice layout saves in the save bar under the
  editor, with *Undo changes*, like the settings pages, instead of in the toolbar.
- **Invoices are a workspace.** *Sales > Invoices* shows the chosen invoice beside the list, as the inbox does, with
  chips for what is waiting for payment, overdue, paid or credited and for credit notes, each with a count, a filter
  on form and date, and the search. An invoice no longer opens on a page of its own; a link to `/invoices/<id>` opens
  the list. See [Invoices](docs/user/invoices.md).
- **Discount codes are a workspace.** *Sales > Discount codes* shows the chosen code or series beside the list: what
  it gives, until when, how often it was used and whether it can be used now, with *Edit* and *Delete*. *Show*
  chooses what can be used, has not started, has expired or is used up, or is switched off, each with a count. A series'
  toolbar has *Download codes* before *Delete*. See [Payments](docs/user/payments.md#discount-codes).
- **A form saves the same way on every tab.** *Steps & fields* saves in the save bar with *Undo changes*, like
  *Settings*, *Emails* and *Payment*. *Preview* and *Delete* are on each of these tabs.
- **A form's submission settings are one value.** `FormInterface` reads the language, captcha, summary, follow-up and
  retention of a form from `getSubmissionSettings()` instead of ten methods of its own. See [UPGRADE.md](UPGRADE.md).
- **Admin input that does not fit answers with every problem at once.** The money dialogs, the tax rates, the inbox
  actions and the discount codes and series check their input before acting and answer 422 with a readable message
  per field under `errors`, instead of 400 with a technical sentence. The shop settings, house style, invoice layout
  and form answer in the same shape. Code that handles admin input refuses it for a rule that needs stored data by
  throwing a `RejectedInputInterface`; `InvalidFormDefinition` is one.
- **Value types take grouped values.** `SourceLine` takes a `SourcePrice`, `InvalidFormDefinition` a `FormLocation`,
  and the form definitions and invoice views take their parts as small value objects. Reading them, also in invoice
  templates, is unchanged. See [UPGRADE.md](UPGRADE.md).
- **`make:hive-field-type` writes the languages of your admin.** It adds the type's name for every language the Sulu
  admin is translated into (`sulu_core.translations`) instead of always English and Dutch; `--locale` names others.

## [0.8.0] - 2026-12-23

### Added

- **A house style for the whole site.** *Settings > House style* sets the colours, fonts, corners and logo that
  forms, emails and invoices share, with a live preview; an empty field keeps what the configuration and the host
  set, and shows that value with a swatch. A form's *Appearance* shows the house style colour it follows, and
  *Appearance* and *Mail design* have **Open house style**. Its own permission, *House style* (`yiggle.hive.brand`),
  makes it read-only or hides it.
- **The form wears the house style.** A form with a house style or a colour of its own links a small stylesheet from
  your own site with only the tokens that differ, so it works under a strict Content Security Policy; a form without
  one renders as before. Configure the defaults under `yiggle_hive.brand`, including fonts you host yourself;
  `yiggle:hive:check` reports a missing font file. `hive.css` gains the tokens `--hive-font-body` and
  `--hive-font-heading`.
- **A form's own colour and logo.** *Appearance* on a form's *Settings* tab sets its main colour and logo; empty
  follows the house style. The colour and logo a form set under *Branding* on its *Emails* tab move there, and that
  section, now *Mail design*, keeps the footer text and the template.
- **Invoices in your own look.** *Sales > Invoice layout* opens the invoice layout editor: place, move and remove
  the blocks of the invoice on an A4 page, with the mouse or the keyboard, and set how lines are shown and the footer
  text per language; colours, fonts and logo come from the house style. Required blocks cannot be removed. **Preview** shows the unsaved layout with a sample or the latest invoice; **Save** makes
  a new version. **Versions** lists every saved version with its date, who saved it and how many invoices use it;
  a version opens read-only, with its own preview. See [Invoice layout](docs/user/invoice-layout.md).
- **Invoice blocks for hosts.** A class implementing `InvoiceBlockInterface` with `#[AsInvoiceBlock(key: '…')]` adds
  a block to invoice layouts: the zones it may go to, whether it is required, its settings and the template it
  renders with an `InvoiceView`. Two blocks with the same key fail the container build. See [Invoices: blocks](docs/developer/invoices/blocks.md).
- **A daily summary instead of a mail per submission.** On the *Emails* tab, *Mail your organisation* is a choice
  now: *For every submission* (as before), *One summary a day* or *Don't send*. The summary goes out at 07:00, one
  mail per form with the submissions since the last summary, each with a link that opens it in the admin; there is
  none on a day without submissions. It saves mails on hosting that limits them per hour. The confirmation to the
  person who filled in the form is unchanged. See [Building forms: Emails](docs/user/building-forms.md#emails).
- **An invoice keeps its look.** Every invoice and credit note is issued with the current version of the invoice
  layout and is shown with that version for good, also after the layout changes. See [Invoices: model](docs/developer/invoices/model.md).
- **A bank account anywhere in the world.** *Shop settings* asks for a **Bank account** with an optional **BIC**:
  an IBAN, or where banks have no IBAN, the account number with a bank code and the bank's name. In the SEPA area
  only an IBAN is accepted. Invoices show the account as it stood when they were issued. See [Shop settings](docs/user/shop-settings.md).
- **Payment reference and time zone.** *Shop settings > Invoices* asks which **Payment reference** customers who pay
  by transfer use: the international creditor reference (RF, default), the Belgian structured communication or the
  invoice number, and in which **Time zone** invoice dates fall. Hosts add a scheme with `#[AsPaymentReferenceScheme]`.
  See [Payment references](docs/developer/extending/payment-references.md).
- **Pay on invoice.** *Send an invoice?* on the *Payment* tab has a third choice, **When the order is placed, to be
  paid by transfer**: an order of a form paid in cash or by transfer gets its invoice the moment it is placed, with
  the amount due, a due date from the payment term (per form, or the shop's) and a payment reference. Marking the
  payment as received later makes no second invoice. `InvoiceInterface` gains `getIssueDate()`,
  `getAmountDueMinor()`, `getDueDate()`, `getPaymentTermDays()` and `getPaymentReference()`; `InvoiceMode` gains
  `OnPlacement`. Invoices are dated by the seller's calendar day in the shop's time zone. See [Invoices](docs/user/invoices.md).
- **Amounts received by hand.** An order paid outside the site keeps every amount recorded for it and is paid on the
  day they reach its total; a short remainder can be accepted as a payment difference with a reason, and money paid
  too much is recorded as paid back. The admin API takes an `amount` when marking a payment and has
  `/offline-payment/difference` and `/offline-payment/pay-back`; *Undo the last payment* takes back the latest amount.
  The *Mark as paid* dialog asks for the amount, lists what came in so far and offers to accept the rest as a
  difference or to record money paid back. `OrderInterface` gains `getOpenAmount()`.
- **Businesses may pay by transfer on an online form.** *Payment* tab, with online payment: **Businesses may pay by
  bank transfer after the invoice** (off by default). A buyer with a company name and a VAT number then chooses on the
  last step to pay online or by transfer; the server refuses transfer to anyone else. An order paid by transfer skips
  the payment provider, is followed up as a payment received by hand and, with *When the order is placed*, invoiced
  at once. `OrderInterface` gains `getPaymentMethod()` (`OrderPaymentMethod`), `PaymentSettings` gains
  `allowsBusinessTransfer()` and `CustomerTaxProfile` gains `isIdentifiedBusiness()`. See
  [Payments](docs/user/payments.md).
- **Payment instructions.** An invoice issued when the order is placed shows the amount due, the due date, the payment
  reference, the bank account and the payment terms in the new required **Payment instructions** block, which the
  standard layout has. The confirmation mail shows the same instructions, and *Insert data* offers `{{amount_due}}`, `{{due_date}}`, `{{payment_reference}}` and
  `{{bank_account}}` on forms that invoice on placement. Invoice blocks read them from `InvoiceView::$payment`
  (`InvoicePaymentView`). See [Invoice layout](docs/user/invoice-layout.md).
- **Payment QR code.** The optional **Payment QR code** invoice block prints an EPC QR code that a banking app scans to
  fill in the transfer, on an invoice that asks for euro to an IBAN in a SEPA country. It needs
  `bacon/bacon-qr-code`; without it the block stays empty. `InvoicePaymentView::$transferCode` holds the code's text.
- **Overdue invoices.** An invoice issued when the order is placed is overdue from the day after its due date, in the
  shop's time zone, while money is still open. The inbox has an **Overdue** filter, the export has the columns
  *Due date*, *Payment reference* and *Amount open*, and the daily summary says how many orders are overdue.
  `InvoiceInterface` gains `isOverdueOn()`.
- **Payment reminders for invoices.** A form that invoices on placement can remind customers of an unpaid invoice up
  to three times, on days after the due date the editor chooses (*Payment* tab, *Payment reminders*), with one
  subject and text for all reminders. The reminders go out every morning at 06:30 and stop once the money is in or
  the order is cancelled; each is sent once and shows in the submission's timeline. *Insert data* offers the amount
  still open and the reminder number. Hive never adds interest or collection costs.
- **Webhooks for payments received and overdue invoices.** A connection can also be called when an editor records a
  payment received (`submission.payment_received`, once per amount) and when an invoice becomes overdue
  (`submission.invoice_overdue`, once per invoice, checked every morning at 06:00). The payload's `submission` gains
  `dueDate` and `amountOpenMinor`. Hosts listen to `OrderPaymentReceivedEvent` and `InvoiceOverdueEvent`. See
  [Integrations](docs/user/integrations.md).
- **Cancelling an unpaid order.** Cancelling a registration whose order received no money cancels the order
  (`OrderCancelledEvent`); when it was invoiced on placement, a credit note for the whole invoice follows.
- **E-invoices for business customers.** An invoice to a business customer can be downloaded as a Peppol BIS
  e-invoice (UBL) from *Sales > Invoices*, and goes along with the customer's mail that links the invoice, as does a
  credit note's with the status mail that links it. When an invoice cannot be one, its view says what is missing.
- **Invoices over Peppol.** With `commerce.invoices.peppol.enabled`, an invoice or credit note to a business on the
  Peppol network goes straight to its accounting package, through Recommand out of the box; a customer not on Peppol
  keeps getting the e-invoice by mail. Whether the customer is on Peppol is looked up when the invoice is issued, so
  the mail that links it carries the e-invoice only when Peppol does not; when Peppol fails to deliver one after all,
  a mail with the e-invoice follows. *Sales > Invoices* shows each e-invoice's status, the Processing dashboard the
  failed ones, the shop settings what Peppol still needs, and `yiggle:hive:check` whether the access point can send.
  Route the new `SendEInvoice` and `ReconcileEInvoiceDeliveries` messages to your async transport. See
  [Invoices](docs/user/invoices.md#over-peppol).
- **A Dutch business customer's chamber of commerce number.** A text field *Used for* **Chamber of commerce number
  (Dutch businesses)** puts it on the invoice and looks the customer up on Peppol by it.
- **Your own Peppol access point or e-invoice network.** Implement `PeppolAccessPointInterface` with
  `#[AsPeppolAccessPoint]`, or `EInvoiceChannelInterface` with `#[AsEInvoiceChannel]`; both get the issued invoice as
  an `EInvoiceDocument`. See [E-invoice channels](docs/developer/extending/e-invoice-channels.md).

### Changed

- **Downloading an invoice needs the *Invoices* permission**, also from a submission's panel, where 0.7 only asked
  for the submissions permission. A role without it no longer sees the invoices of a submission. See UPGRADE.md.
- **Lifecycle mail types can be always on.** `LifecycleMailTypeInterface::isAlwaysOn()`: such a mail goes out without
  being switched on in the form, with its standard text unless the form gives one.

- **An invoice keeps the seller's tax number also when the seller charges no tax.** `InvoiceInterface::getSeller()`
  returns `taxNumber` for a seller under a small-business scheme too, because an e-invoice with an exempt line has to
  name it. The PDF still hides it for such a seller.
- **Invoices wear the house style.** A new invoice takes the house style's colour, fonts and logo as they are when it
  is issued, and keeps them, so an issued invoice never changes; *Versions* marks a version that only took a new house
  style. The layout editor shows the colours, fonts and logo read-only and links to *House style*. A colour for links
  and highlighted text too light to read on white cannot be saved. The layout's own accent colour, font and logo upload are gone. A brand font
  with a `.ttf` file is embedded in the PDF. `page.html.twig` has the `@api` blocks `hive_invoice_styles` and
  `hive_invoice_head`.
- **The seller's details fit.** A new invoice layout puts the seller's details in a 30 mm footer, in three columns,
  and the logo, or the seller's name without one, with the title on top. Invoices issued with 0.7 keep their look.
  The layout editor warns when the blocks of a fixed area (header, address window, details, footer) probably need
  more room than it has; invoice blocks state their estimated height with `estimatedHeight()`.
- **Mails wear the house style, and a host changes one part.** The mails take their colours, fonts, corners and logo
  from the brand; `mail.brand_color`, `mail.logo_url` and `mail.theme` are gone (see
  [UPGRADE.md](UPGRADE.md#07-to-08)). The form mail and the daily summary have `@api` Twig blocks
  (`hive_mail_header`, `hive_mail_intro`, `hive_mail_actions`, `hive_mail_answers`, `hive_mail_receipt`,
  `hive_mail_footer`, `hive_mail_head`), so a registered template can extend the bundle's and replace one of them.
- **The admin menu follows the work.** *Forms* is a menu item of its own and opens the form list directly. With
  payments switched on, *Sales* holds the money screens, daily work first: *Invoices*, *Discount codes*, then
  *Invoice layout* and *Shop settings*. Under Sulu's *Settings*, *House style* comes first and *Processing* last,
  before *Activities*.
- **Help on the screen.** *Help* in the toolbar of *House style*, a form's *Settings* and *Emails*, *Shop settings*,
  *Invoice layout* and *Invoices* opens a panel beside the screen: its sections, how it is connected to the other
  screens with this site's own values (which colour a form follows, what the next invoice takes, which business
  details are missing) and a way to each of them, and how style works together.
- **Invoices have a list.** *Sales > Invoices* shows every invoice and credit note with its customer, form, amount,
  what is still open, due date and status, filtered by kind, status and date and searchable by number or customer. It
  needs the new *Invoices* permission (`yiggle.hive.invoices`) and leaves out forms whose submissions the editor may
  not view. A row opens the invoice as issued, read-only, with **Download** and **Open submission**.
- **Repeated answers read as rows.** In the inbox, each entry of a repeated question (for example one per
  participant) is a row of its own across the full width, its fields side by side with the label above the value.
- **Invoices have their own context, `Invoicing`.** The invoice `@api` types keep their names and move from
  `Yiggle\Hive\Ordering` to `Yiggle\Hive\Invoicing`; the invoice template is replaced by a page frame and one
  template per block under `@YiggleHive/invoicing/`. *Send an invoice?* stays on the *Payment* tab but is no payment setting
  anymore: `PaymentSettings` loses `getInvoiceMode()` and `withInvoiceMode()`. Nothing changes for editors or
  customers. See [UPGRADE.md](UPGRADE.md#07-to-08) and the Rector set `rector/upgrade-0.8.php`.
- **Admin lists, admin forms and settings fields are shared.** `AdminListInterface`, `AdminFormInterface`, their
  builders, `AdminListColumn` and the settings field types (`SettingsField`, `SettingsFields`, `SettingsFieldOption`,
  `SettingsBlockType`, `SettingsChoiceCard`, `SettingsSectionBuilder`) keep their names and move from
  `Yiggle\Hive\Form\Application\Admin` to `Yiggle\Hive\Shared\Application\Admin`, so screens that belong to no form
  use them too. `FormSettingsSectionInterface` and the other form tab types stay. See [UPGRADE.md](UPGRADE.md#07-to-08)
  and the Rector set `rector/upgrade-0.8.php`.
- **Admin styles are part of Sulu's admin build.** The Yiggle Hive screens no longer add stylesheets to the page while
  they render; their styles are SCSS modules that Sulu's own webpack configuration compiles into the admin CSS file. A
  host rebuilds the admin as after every update and needs no extra loader. Nothing changes for editors.
- **Upgrade:** every form's answer to *Send an invoice?* moves to `hive_form_invoice_settings`;
  `hive_submission_payment.return_url`, which nothing read, is dropped; `hive_invoice_layouts` and
  `hive_invoice_layout_versions` are created, with the layout *Standard* that shows what a 0.7 invoice showed; every
  existing invoice gets `hive_invoices.layout_version_id` pointing to it; `hive_forms.disable_admin_mails` becomes
  `admin_mail_mode` (a form that sent no admin mail gets *none*); `hive_sent_digests` is created;
  `hive_shop_settings` gets `bic`, `domestic_account_number`, `bank_code`, `bank_name`, `payment_reference_scheme`
  (`rf`) and `time_zone`; `hive_invoices` gets `issue_date`, `amount_due_cents` (0 for every existing invoice),
  `due_date`, `payment_term_days` and `payment_reference`; `hive_form_invoice_settings` gets `payment_term_days`;
  `hive_order_received_payments` is created, with one row for every order marked as paid by hand before;
  `hive_orders` gets `payment_method` (`offline` for an order of a form paid outside the site that never started an
  online payment) and `hive_form_payment_settings` gets `business_transfer_allowed` (off).

### Fixed

- **The invoice and payment links in mails also work with the worker on `bin/console`.** In a Sulu host that command
  boots the admin kernel, which has no website routes, so since 0.7 the confirmation mail of a paid order with its
  invoice link failed and ended in *Processing > Failed*, and so did the mail with a link to pay again. The bundle now
  builds these links from its own website routes, whichever kernel the worker runs on. Failed messages can be retried
  under *Processing*.
- **A fixed amount carries tax.** *Payment > Fixed amount* has a *Tax rate* and *Prices are entered excluding tax*,
  like a price field, while the seller charges tax. The amount is taxed by the same rules, so an invoice of only a
  fixed amount shows its VAT, or that it is exempt. Forms with a fixed amount get the standard rate within the amount,
  which keeps their totals. `PaymentSettings` gains `getFixedAmountWithTax()` and `withFixedAmountTax()`.
- **The setup check and sending agree on the sender.** `yiggle:hive:check` fails when the default sender is an
  address mails cannot be sent from, such as `example@localhost`, as it reported *OK* while forms without their own
  sender sent nothing. A mail not sent for lack of a sender shows as *not sent* in the submission's history instead of
  *sent*, and the form's *Sender* says that no mail goes out.
- **An invoice reminder says how to pay.** It shows the amount still open after part payments, the due date, the
  payment reference, the bank account and the link to the invoice, like the confirmation of a pay-on-invoice order.
  The mail text can use `{{invoice_number}}`. Its terms say the due date has passed instead of asking to pay
  before it.
- ***Processing* shows what the setup check finds** about the mail sender, invoice reminders, the invoice layout and
  Peppol, so an editor sees it without the console. The finding is checked at most every five minutes.
- **The setup check names what invoices need but the site lacks.** `yiggle:hive:check` fails when a form invoices
  when the order is placed but `symfony/scheduler` is not installed, as overdue invoices and reminders then never go
  out, and warns when the invoice layout has the *Payment QR code* block without `bacon/bacon-qr-code`. The layout
  editor no longer offers that block without the package and says why on a placed one; an invoice block names what it
  lacks through `InvoiceBlockInterface::unavailableReason()`.
- **A visitor can fill in a form again after finishing it.** A paid or refunded submission is shown once; the next
  visit starts an empty form, so a second registration in the same browser works. A payment that is still open or
  failed stays until it is paid, and its page offers **Fill in again**, as does every result page.
  `CompletionStatus::isSettled()` says when nothing is left for the visitor to do.
- **An invoice's labels are in the invoice's language.** An invoice made by the worker or opened by an admin in
  another language mixed that language's labels ("Description", "Amount due") with its own dates and amounts; the
  page, every block and a host's own blocks now translate in the invoice's language.
- **The invoice says why an exempt price carries no tax**: "This supply is exempt from VAT.", as the e-invoice
  already did. Blocks read it as `InvoiceView::$tax->exempt`.
- **The e-invoice check names a line without a tax rate** and where to set it, instead of blaming the invoice's age.
- **The fixed amount is typed as money.** *Payment > Fixed amount* shows the currency sign, takes a decimal comma and
  responds to the first click, like the other amount fields; emptying it clears the amount.
- **The tax rates heading names the country in the admin's language**, "Belastingtarieven in Nederland" instead of
  "…in Netherlands".
- **A credit note says the money went back**: "This amount has been refunded." instead of "This amount has been
  paid.".
- **An order paid in cash or by transfer shows "Not yet paid" until its money is in**, in the submissions list and on
  the *Payment* panel, which also says how much is still open and, with an invoice, by when.
- **The plain-text mail puts every answer on its own line**, and the payment terms below the bank account instead of
  after it.

## [0.7.2] - 2026-12-17

### Fixed

- **A partial save keeps the way of paying.** Saving a form's payment settings without `paymentProvider` or
  `fixedAmount`, as an API client or host that only changes another setting does, no longer clears them. A priced
  form created online without choosing a provider now goes online through the site's only payment provider instead
  of being refused. The admin always sent both values, so editors saw no difference.

## [0.7.1] - 2026-12-16

### Changed

- **Code comments** say only what the code cannot: the comments that repeated names or told history are gone, the
  contracts of the `@api` types are shorter. No behaviour changes; nothing to do for an upgrade.

## [0.7.0] - 2026-12-16

### Money

#### Changed

- **Prices, payments, discount codes, VAT and orders are stable.** Their `@api` types are no longer
  `@experimental` and follow semantic versioning like the forms. They stay off unless `commerce.enabled` is set.
- **Who buys and where are answered once, in the shop settings.** *Who buys?* and *Where are your customers?* moved
  to the *Tax* section of the shop settings; every form follows them. A form that sells to other customers chooses
  *Different for this form* under *Customers* on its *Payment* tab. A seller who charges no tax sees neither.
- **What is sold belongs to each price, not to the form.** *What do visitors pay for?* is gone. A price on a form
  sells a ticket or place; an option source or order line source says what else it sells, per option or line, so one
  form can sell a ticket and a download with the right VAT on each.
- **The EU threshold and the registrations outside the EU** are asked once the shop or a form sells abroad.
- **Upgrade:** the answers most forms gave become the shop's, a form that differs keeps its own, and what a form sold
  moves onto its price fields, so every price keeps its VAT.
- **Payment providers report money, not only a status.** `PaymentProviderInterface::fetchStatus()` becomes
  `fetchPayment()` and returns a `ProviderPayment` with the status and the amounts refunded and charged back.
  `startPayment()` returns a `ProviderCheckout` with the provider's id and the checkout URL; the bundle stores the id.
- **Consumers see prices including VAT.** The order summary and the confirmation mail show a consumer the total and,
  under it, how much VAT it includes per rate; a business still sees the subtotal excluding VAT, the VAT per rate and
  the total. A form for consumers and businesses follows what the customer fills in, and the receipt switches while
  they do. Amounts and invoices are unchanged. A form for consumers only keeps *Prices are entered excluding tax*
  under *Advanced*.
- **A seller who charges no tax is not asked or told about tax.** With *You charge tax* off, prices are charged as
  entered without tax rows on receipts, mails, the inbox or webhooks (they used to show *VAT exempt*), price fields
  no longer ask for a tax rate, the tax number, region and postal code roles are not offered, and a tax number is
  neither checked nor able to stop a step. Turning tax on again restores the stored rates.
- **Mail settings only offer what the form can send.** *Show cost overview* appears only for a form that costs
  money, and *Insert data* offers *Payment status* only for a form paid online. A stored choice is kept.
- **The inbox shows money views only for a form that takes money.** *Refunded* appears for a form that costs money,
  *Awaiting payment* and *Charged back* only for a form paid online.
- **Shop settings ask only what the seller's tax needs.** *Tax number* appears while you charge tax, *Check VAT
  numbers* only while the shop or a form sells to businesses, and *State or province* only for a country whose tax
  regime differs per region, which no bundled regime does. A stored answer is kept.
- **Without money, the builder does not offer price fields.** On an installation without money the palette leaves out
  *Choice with price*, *Yes/no with price*, *Checkbox with price* and *Quantity with price*; a field of one of these
  types already on a form stays. With money on, every form offers them, also a free one.
- **A priced form pays online when the site has a payment provider.** A form whose payment settings were never saved
  pays through the only enabled provider, such as Mollie, instead of in cash or by transfer; with no provider or
  several it stays offline. A form keeps the choice it saved.
- **One name for every tax row.** The order summary, the mails, the inbox and the invoice name tax rows the same way,
  and a seller who charges no tax shows one exempt row instead of one per category. Templates get
  `hive_tax_label()` and `hive_tax_included()`; a `receipt.vat` row in webhooks no longer carries `category`.
- **The money interfaces only let you read.** Payments, orders, refunds and the payment settings per form are changed
  by the bundle alone, so a host cannot skip the duplicate-webhook claim, the holds or the mails; see
  [UPGRADE.md](UPGRADE.md) for each removed method. A payment's amount is `Money`, like an order's total and a
  refund's amount, and `OrderRefundedEvent` always carries its refund.

#### Added

- **Chargebacks.** A payment the customer's bank takes back becomes *Charged back*, and so does its order. The inbox
  has a *Charged back* view, the person shows under *To do* again, webhooks carry `paymentStatus` `charged_back`, and
  `PaymentChargedBackEvent` is dispatched. The customer gets no mail.
- **Payments in cash or by transfer can be marked as received.** *Mark as paid…* in the inbox pays the order on the
  day the money came in and dispatches `OrderPaidEvent`; *Undo "paid"* takes it back until an invoice is made. Until
  then the person shows under the new *Not yet paid* view and under *To do*, and the export of such a form has a
  *Paid on* column.
- **A paid order whose invoice was missed still gets one.** When a payment comes in while a business detail is
  missing, or issuing fails, the order is remembered as owed an invoice. Completing the business details issues it,
  dated that day, followed by the credit notes of refunds made since; the queue does this through
  `IssueMissedInvoices`, which you route to `async` like the other bundle messages. The Processing overview shows
  *Paid orders without invoice*, and `bin/console yiggle:hive:invoices:issue-missed` issues them on demand. `BusinessDetailsCompletedEvent`
  is dispatched when the business details become complete.
- **Invoices for payments in cash or by transfer.** *Send an invoice?* is offered on every form that costs money; a
  marked payment gets its invoice and, if the editor wants, the confirmation with the link to it again.
- **Invoices store their e-invoice VAT codes.** Every invoice and credit note records, per line and per VAT row, the
  EN 16931 VAT category (`code`, such as `S`, `AE` or `K`) and exemption reason (`exemptionReason`, such as
  `VATEX-EU-AE`), and per line the unit (`unitCode`, `C62`), in the arrays `InvoiceInterface` returns. Invoices
  issued before 0.7 lack these keys. The PDF does not change.
- **The invoice knows who it is made out to.** A text field can be *Used for* *Billing street and number*, *Billing
  city* or *Reference for the invoice* (the reference only counts for a business), and *Billing postal code* is offered
  also when you charge no tax. The order keeps these answers and the person's name, and the invoice's customer holds
  `name`, `street`, `postalCode`, `city`, `reference` and `countryCode` (also for a customer in your own country).
- **A Peppol ID in the shop settings.** *Peppol ID for e-invoices* is asked when you sell to businesses; left empty, a
  Dutch seller's chamber of commerce number or a Belgian seller's enterprise number is used. The invoice's seller
  holds it as `electronicAddress`. See UPGRADE.md for what to complete before 0.8 sends e-invoices.

- **Money the order does not keep is shown and can go back.** A second payment of a paid order, or a payment that
  completes after the registration was cancelled, no longer passes unnoticed: the inbox marks the person *Paid twice*
  or *Paid after cancelling* and keeps them under *To do*, the mail to your organisation is sent again with a warning,
  and *Send back…* refunds that payment in full without touching the order or the payment it keeps.
  `ExtraPaymentReceivedEvent` is dispatched. A payment that completes after cancelling no longer pays the order.

#### Fixed

- **A partial refund made in the payment provider's dashboard** is recorded: the order becomes *Partly refunded* and
  a credit note is created for that amount. Before, only a full refund made there was picked up.
- **A charged-back payment** shows *Charged back* in mails instead of a translation key.
- **The payment description** sent to the payment provider, which the customer sees on their bank statement, is the
  form title and reference again instead of a translation key.

### Forms

#### Changed

- **Limits slide instead of resetting on the hour.** Finished forms, previews, discount codes, VAT number checks and
  customer mails are counted with Symfony RateLimiter over a sliding `spam_protection.interval`, so a client cannot
  use a limit twice around the end of a window. The options keep their names and defaults.
- **Every discount code checked counts once against `max_discount_attempts`**, a valid one too; checking the same
  code again does not count.
- **Unfinished uploads are purged on the bundle's schedule.** With `symfony/scheduler`, the hourly
  `yiggle:hive:purge-uploads` runs from the `scheduler_yiggle_hive` transport, so its cron line can go. The command
  stays for running by hand and for hosts without the scheduler.
- **Requirements:** `symfony/rate-limiter`.

#### Fixed

- **Condition settings of a field, a field in a repeatable group and an option** have a title in the admin instead of
  a translation key, and the forms list's *ID* column has a name.
- **A date answer** no longer stops the plain-text part of a mail from being built.
- **`yiggle:hive:check`** counts the bundle migrations under `Yiggle\Hive\Migrations` too, so it no longer reports
  them as executed while the 0.6 or 0.7 migration still has to run, and no longer reports the 0.4.2 baseline as
  missing on a database it skipped itself on.

## [0.6.0] - 2026-12-12

What changed since 0.5.0. The package is now `yiggle/hive-bundle` and every name follows; [UPGRADE.md](UPGRADE.md)
has the steps and every old name with its new one. The forms are stable; prices, payments, discount codes, VAT and
orders are experimental until 0.7 and off unless `commerce.enabled` is set.

### Forms

#### Added

- **Visual form builder** on the *Steps & fields* tab, instead of Sulu's block editor: steps as numbered cards,
  fields as cards with their type, *Required*, price and visibility rule in words, and the settings of the selected
  step or field beside them. Add fields from a searchable palette, drag or move steps and fields (also to another
  step), duplicate and delete them with a warning that names what depends on them, and build visibility rules as a
  sentence from earlier fields only. Repeatable groups show their fields nested. A problems bar lists what to fix
  before saving; the server refuses the same. Works by keyboard and with a screen reader.
- **Safe editing.** A field's name is made from its label and locked once the form has submissions (*Change anyway*
  names what depends on it). Saving a form someone else changed meanwhile is refused instead of overwriting.
- **Preview** of the saved form as visitors see it, inside a page of the site, also while it is a draft; it stores
  nothing and sends nothing. `preview.template` picks the page template.
- **Overview tab:** status, registrations against the maximum, closing date, the five latest submissions, warnings
  that link to where they are fixed, and one line per settings section.
- **Inbox** on the *Submissions* tab: people as cards, the chosen person's answers, costs, note and history beside
  them; views with counts, search on answers as editors read them, a filter panel and keyboard navigation.
- **Readable references** such as `K7M4-Q2XP` in mails (`{{reference}}`), the inbox, its search, the export and
  webhooks; existing submissions get one.
- **Follow up each submission** (per form, off by default): *Not handled yet*, a *To do* view and *Mark as handled*.
- **Cancel a registration** from the inbox: the record stays as *Cancelled*, its places are freed, an optional mail
  goes out and webhooks can receive `submission.cancelled`.
- **Submissions keep their questions:** mails, webhooks, the inbox and the export show an answer under the question
  the person saw, also after the form changed.
- **Summary on the thank-you step:** with *Show a summary on the final step* on, the visitor sees what they filled
  in, per step, above the receipt of a form that costs money; a free form shows the summary alone.
- **Places per option** and reservations while a payment is open (*12 of 50 taken, 3 awaiting payment*); a place can
  count each entry of a repeatable group, so a family of four takes four places.
- **Field type *Country*** in the visitor's language.
- **Permissions per form** (a *Permissions* tab) and **per task**: *Integrations*, *Payment*, *Shop settings* and
  *Export submissions* next to forms and submissions.
- **Webhooks** as the *Connections* section of *Settings*, each with its delivery log, a signed test message and a
  new secret on demand.
- **Forms in Sulu's admin search.**
- **Install without a recipe:** `bin/console yiggle:hive:install` imports the routes and registers the Stimulus
  controllers; the sender and Mollie settings read `YIGGLE_HIVE_*` environment variables, so no configuration file is
  needed.
- **Extension points:** form kinds (`#[AsFormKind]`, `make:hive-form-kind`) and option sources
  (`#[AsOptionSource]`, `make:hive-option-source`); see [Extending](docs/developer/extending/README.md).
- **Website accessibility:** after *Next* focus moves to the step title, a failed step lists its errors with links,
  and the default colours meet WCAG 2.2 AA.

#### Changed

- **Renamed to Yiggle Hive:** package, namespace, bundle class, configuration key, services, commands, Twig
  functions, templates, routes and URLs (`/_hive/…`), tables (`hive_*`), security contexts, CSS classes and
  translation domain. No old name keeps working; see [UPGRADE.md](UPGRADE.md#05-to-06-renamed-names).
- **Admin:** the *Details* tab is *Settings* and *Email Settings* is *Emails*, each one page with an index, a
  sentence per section and switches for optional settings; payment settings have their own tab. Adding a form asks
  only its title, and the *Integrations* and *Webhook log* tabs are gone. Yiggle Hive screens take the Yiggle Hive look
  while Sulu's navigation and lists keep theirs.
- **Status:** a form is *Draft* or *Online* instead of *Published* and *Enabled*, and a new form starts as a draft.
- **Webhooks** send payload version 2: `submission.reference` is the readable reference and the uuid moved to
  `submission.id`; headers are `X-Hive-*`. See [UPGRADE.md](UPGRADE.md#05-to-06-integrations).
- **Export:** *Reference* replaces *Reference ID*, renamed questions stay one column and cancelled registrations are
  left out unless asked for.
- **Admin API:** a `PUT` keeps the settings it does not send, and a form has `status` and `revision`.
- **PHP:** the entities are final and read-only to hosts; field types are built from parts; settings tabs and admin
  lists are PHP services; the `@api` surface is marked. See [UPGRADE.md](UPGRADE.md#05-to-06-php-code).
- **Stylesheet** `hive.css` sits in cascade layers, so a site's own CSS wins.
- **Requirements:** `doctrine/orm` 3.4 (DoctrineBundle 2.19 on version 2), `symfony/lock`, `symfony/intl`,
  `symfony/expression-language` and `cmsig/seal`; no longer `ext-iconv`. Symfony UX 3 and `doctrine/collections` 3
  are allowed next to UX 2 and collections 2, and `dragonmantank/cron-expression` needs 3.1 for the scheduler.

#### Removed

- The `objects` option and replacing the form or submission model; `BaseForm`, `BaseSubmission` and the factories.
- The options `payment` and `notifiers.payment`, deprecated in 0.5; use `commerce.payment`.
- The XML of the settings tabs, lists and forms (`config/forms/`, `config/lists/`) and `WizardFormAdminSectionInterface`.
- The Flex recipe.

#### Fixed

- A *Quantity × price* or number field with a minimum and maximum no longer fails on the website.
- A confirmation no longer shows as sent when the worker died before sending it, and a retry no longer mails your
  organisation twice.
- Spam and guessing limits hold when requests arrive at the same moment.
- Exporting many submissions no longer runs out of memory or time.
- Pages with a form no longer stay in the HTTP cache after the form changed.
- The nightly retention purge is no longer skipped when the scheduler runs from cron.
- Uploads of deleted submissions are removed once the deletion succeeded, also by the retention purge.
- Dates show as dates in the inbox, export, mails and webhooks; the export shows countries by name.
- *Send confirmation again* on the *Unconfirmed* list works again.
- Clicking a form selected in a page block opens it in the admin.
- The export refuses a date that does not exist or a period that ends before it starts.
- A refused save shows its reason in the admin; a visitor refused for sending too many forms sees why.
- Logs no longer hold visitors' IP addresses.
- The step progress bar has a name screen readers announce.
- The last step stays in the form's Turbo frame: a refused finish (a field, a sold-out place, a code) shows its errors
  in place with the error summary focused, and only a payment leaves the page, through the new `frame-exit`
  controller. A step answered without JavaScript shows as a page of the site (`theme.page_template`) instead of a
  bare form.
- Clicking *Submit* right after correcting a field no longer gets lost when the field's old error disappears.
- The container builds when `SuluAdminBundle` is registered before this bundle.
- `make:hive-field-type` writes the field type's name where the builder reads it, so a new type is named in the
  palette.

### Money (experimental)

Experimental until 0.7: it works and runs on live sites, but its settings and `@api` types may change in any
release.

#### Added

- **Prices decide whether a form costs money;** the *Payment* tab asks only how visitors pay: themselves (cash or bank
  transfer, the default) or online.
- **Orders** keep the lines a customer saw, so a later price change no longer alters receipts, mails, exports or
  webhooks. One order summary serves the receipt step, the payment retry page and the success page.
- **Shop settings** (*Yiggle Hive > Shop settings*): business details, tax and invoice numbering.
- **Tax** follows the seller's country and what is sold: tax categories with the rates of the seller's country or
  rates of your own, place-of-supply rules for EU VAT (tickets, services, goods, digital, online events), customers
  abroad and businesses with a VAT number, an optional VIES check, registrations in the UK, Norway and Switzerland,
  and a weekly comparison with the official EU rates. See [Tax](docs/user/tax.md).
- **Invoices and credit notes** behind their own switch, with gap-free numbers and a PDF when `dompdf/dompdf` is
  installed. See [Invoices](docs/user/invoices.md).
- **Refunds** from the inbox, partial or full, with a credit note and the webhook event `submission.refunded`. See
  [Refunds](docs/user/refunds.md).
- **Discount code series:** personal single-use codes made in one go, with *Add codes* and *Download codes*. Single
  and series codes share one list with its own menu item, and a single-use code is held while its payment is open.
- **Currencies keep their own decimals** (¥1,500, KWD 1.250).
- **Order line sources** (`#[AsOrderLineSource]`) add lines from a cart or a catalogue.
- A late payment never overbooks silently: the registration is marked *Over limit*.

#### Changed

- **Off by default:** a site that takes payments sets `commerce.enabled: true`.
- **Payment modes** are *Offline* and *Online*; the migration moves every form.
- **Price fields** store a tax category instead of a Dutch VAT percentage; the migration converts them.
- **Amounts** are named in minor units (`…Minor` instead of `…Cents`) in PHP, templates and webhooks.
- A choice with several priced options shows one receipt line per option.
- Payment providers store their reference with `recordCheckout()`.
- The Mollie provider works with `mollie/mollie-api-php` 3 and 4.

#### Fixed

- A price line whose answer equals the field's label shows the label once.
- The receipt beside the form stays in view while scrolling a long step.
- The live receipt follows a choice between priced options shown as buttons or cards.

## [0.5.0] - 2026-12-03

Changes since 0.4.2. Rebuild the Sulu admin and run `doctrine:migrations:migrate` after updating. `v0.5.0-rc.3` and
`v0.5.0-rc.4` were tagged as release candidates before this release.

### Added
- Visibility rules: a rule builder in the admin for steps, fields, repeatable row fields and choice options (operators include *contains*). Hidden fields appear live in the browser (`condition` Stimulus controller), skipped steps are left out of navigation and progress, "Finish" replaces "Next" once no later step can appear, and hidden answers are discarded server-side.
- Field types: **Quantity (with price)**, **File upload**, **Text / image**, **Consent (privacy/terms)** and **Hidden value**; the date field gets an optional minimum and maximum age.
- Prefill via link: every input field can get a link name (`?package=gold`), validated by its field type and optionally locked for the visitor.
- Mail settings split into *Sender*, *Mail to us* and *Mail to the customer*, each with its own subject, text, on/off and "Show submitted data" switch; the mail to us gets `Reply-To` set to the customer.
- Mail variables (`{{field_name}}`, `{{reference}}`, `{{date}}`, `{{total}}`, `{{payment_status}}`, `{{form}}`, fallbacks such as `{{name|friend}}`, repeat blocks such as `{{#participants}} … {{/participants}}`) inserted with an *Insert data* button; values are HTML-escaped and admin text is never evaluated as a template.
- Mail content: optional cost overview per mail, receiver rules (*Only send if…*) and customer text blocks with their own rule.
- Mail branding: brand colour, logo and footer per site (`mail.brand_color`, `logo_url`, `footer_text`) and per form, design tokens under `mail.theme` (checked when the container is built), extra templates under `mail.templates`, a plain-text part and a *Send test mail to me* button.
- Status mails to the customer when a payment fails, is cancelled or is still open after a set number of hours, with a signed *Pay now* link; every mail type is sent at most once per submission.
- Optional commerce module (`commerce.enabled`, on by default) holding prices, payments, discount codes and VAT; with it off no payment services, routes, admin tabs, export columns or mail variables exist.
- VAT per price field (21%, 9%, 0%, exempt) with subtotal and VAT per rate on receipt, mails and export, and a currency per form (default EUR).
- Discount codes: an admin tab for percentage or fixed codes with validity period, maximum uses and form selection, and a discount code field on the last step.
- Payment history per submission: every attempt, retry and refund is kept, and the submission has its own status (submitted, awaiting payment, completed, cancelled).
- Payment result messages per form, a signed retry page for failed payments, refunds and a **fake** payment provider for local development and CI (`commerce.payment.fake.enabled`, on in debug mode).
- Capacity and closing date per form (maximum registrations, open until, message when full or closed) and places per choice option, with open payments holding a place for `capacity.reservation_minutes`.
- Submissions tab per form: paginated list with filters, detail view with answers, costs and history, *Mark as handled*, internal note, *Send confirmation again* and delete including uploads.
- Export dialog for Excel or CSV with filters on payment status, period, total and answers; the Excel file is written by the bundle (needs only ext-zip).
- Outgoing webhooks per form (new submission and/or payment succeeded) with an HMAC signature, delivered through Messenger, and a *Webhook log* tab (payload schema in `docs/user/building-forms.md`).
- Processing dashboard behind the `yiggle.dynamic_form_wizard_processing` permission: queue, consumer, failed messages, missing confirmations and open payments, with retry and delete (`processing.queue_transport`, `processing.failure_transport`).
- `yiggle:form-wizard:check` checks migrations, Messenger routing, transports and consumer, the Sulu admin build, upload storage, mailer and payment providers, and exits non-zero on a failure (`--strict` also on warnings) for deploy and CI scripts.
- Known misconfigurations (a synchronous bundle command routed to a Messenger transport, missing Sulu list metadata, Mollie without API key or with a localhost webhook) raise `Shared\Application\Check\Misconfiguration` naming the option and the fix, instead of a raw Messenger or provider error.
- Flex recipe 0.5 (`docs/recipe/0.5`): config under `commerce.payment` and post-install steps for migrations, admin build, Messenger routing and `yiggle:form-wizard:check`.
- Retention per form (3/6/12/24 months, forever or the site default `retention.months`), purged by `yiggle:form-wizard:purge` and, with `symfony/scheduler`, a nightly `yiggle_form_wizard` schedule; paid submissions can be anonymised instead (`retention.anonymize_paid`).
- `yiggle:form-wizard:personal-data <email>` finds, exports or deletes every submission containing an e-mail address.
- Spam protection without extra packages (honeypot, minimum time, rate limits under `spam_protection`) plus an optional Cloudflare Turnstile captcha per form.
- Published flag per form; unpublished forms are not rendered, submitted or previewed.
- Language per form (*Details* tab, empty = the default locale): mails, receipts, the test mail and webhook labels are rendered in the form's language, also from a Messenger worker (ADR 001).
- `{{ form_wizard('<uuid>') }}` and `<twig:FormWizard id="…" />` (with `symfony/ux-twig-component`) place a wizard outside Sulu content.
- Framework-agnostic markup: stable `yw-*` hook classes plus classes from `theme.classes`, and the options `theme.heading_level` and `theme.page_template`; the markup contract is in `docs/developer/extending/templates.md`.
- UX package metadata: the host only adds `"@yiggle/form-wizard-bundle"` to `assets/controllers.json`.
- Console: `debug:form-wizard`, `yiggle:form-wizard:validate`, `yiggle:form-wizard:purge-uploads` and, with `symfony/maker-bundle`, `make:wizard-field-type` and `make:wizard-payment-provider`.
- Sulu activity log and trash for forms: creating, changing, removing and restoring a form appears in the activity log; a removed form goes to Sulu's trash with its submissions and files kept, and is deleted for good only when the trash item is removed (ADR 004).
- Sulu references for forms: the *Insights* tab shows the form's activity and the pages, snippets and articles that embed it, and removing a form that is still embedded asks for confirmation first (ADR 004).
- Database migrations shipped with the bundle: a baseline for fresh installs and one upgrade migration from 0.4.2 (see UPGRADE.md).
- Extension points documented in `docs/developer/extending/`: replaceable form and submission entities (`objects.form`, `objects.submission`), `#[AsWizardFieldType]`, `#[AsPaymentProvider]`, completion gates, lifecycle mail types, admin form sections, list columns, captcha verifiers, personal-data sections and the read API `WizardFormProviderInterface`.
- Flex recipe 0.6 for `symfony/recipes-contrib` in `docs/recipe/`.

### Changed
- Source code is organised by context (`Form`, `Submission`, `Mail`, `Commerce`, `Webhook`, `Upload`, `Processing`, `Shared`); classes, templates, translation keys and admin JavaScript moved accordingly (tables in UPGRADE.md).
- Events live in `<Context>/Domain/Event` and are dispatched synchronously after the state they describe is saved; the list with payloads is in `docs/developer/extending/events.md` (ADR 002).
- Admin writes (create, modify, remove form) are messages on `sulu_message_bus`, flushed by Sulu's middleware like Sulu's own packages; `WizardFormAggregateUpdater` is `@internal` (ADR 003).
- The repository interfaces gained methods (`add()`, `remove()`, trash-aware finders); custom implementations must add them (UPGRADE.md, *Repositories*).
- Documentation is split into `docs/user/` and `docs/developer/` with a short README as entry point; the ADR log starts again at ADR 001.
- Database columns are snake_case and payment data lives in `fw_form_payment_settings` and `fw_submission_payment`; the upgrade migration converts a 0.4.2 database.
- Routes are imported through the `yiggle_form_wizard` route loader (`type: yiggle_form_wizard`).
- Sulu page templates point to `Submission\UserInterface\Controller\Website\WizardContentController::indexAction`.
- `WizardFormInterface` gained the getters and setters of every new form setting; extend `BaseWizardForm` in custom implementations.
- Templates: the step title is an `h2` (`theme.heading_level`), the default variant is `card`, there are no inline styles, and one `_receipt` partial serves sidebar, mobile and streams.
- Live validation keeps an empty `#{id}_errors` container per field and its streams use `update`; the Stimulus identifier is `field-validation`.
- Fields are ordered by position on the website.
- Yes/no answers are `TranslatableMessage` objects instead of `__trans__:` strings.
- Receipts carry currency and VAT and quantity lines no longer contain a currency sign.
- Payment provider webhooks answer an empty HTTP 200 for known and unknown transactions and HTTP 404 on a provider mismatch.
- Admin, export and submission data are protected by the Sulu contexts `yiggle.dynamic_form_wizard_submissions` and `yiggle.dynamic_form_wizard_processing`; grant them to your roles.
- Doctrine ORM 2 is no longer supported; ORM 3 with DBAL 4.5+ is required. Symfony 8 works with `doctrine/doctrine-bundle` 3.
- Public API: every class is either `@api` or `@internal`, and `@api` signatures expose only `@api` types. Newly `@api`: `SubmissionPaymentRepositoryInterface`, `FormPaymentSettingsRepositoryInterface`, `PaymentSettings`, `PaymentMode`, `ReturnUrlServiceInterface`, `InvalidWizardDefinition` and the bundle class; the async messages and `WizardContentController` by class name only. The receipt model, submission creation and the admin write messages are `@internal`.
- The bundle installs with Flex recipe 0.2, recipe 0.5 or no recipe: it registers its own migrations with DoctrineMigrationsBundle, and `enable_sulu` defaults to on only when `SuluAdminBundle` is registered (`true` without Sulu is a configuration error).
- New requirements: `doctrine/migrations`, `symfony/messenger`, `symfony/html-sanitizer`, `symfony/http-client`, `symfony/clock`, `twig/intl-extra`, `league/flysystem` and `league/flysystem-local`.

### Deprecated
- `yiggle_form_wizard.payment`: use `yiggle_form_wizard.commerce.payment`. Removed in 0.6.
- `yiggle_form_wizard.notifiers.payment`, written by Flex recipe 0.2: use `yiggle_form_wizard.commerce.payment`. Removed in 0.6.
- The class name `Yiggle\FormWizardBundle\Message\ProcessSubmission` stays deliverable for messages queued by 0.4.2. Removed in 0.6.

### Removed
- `WizardNotifierInterface`, `NotificationService` and the `yiggle_form_wizard.wizard_notifier` tag: listen to `WizardSubmissionCompletedEvent` or add a webhook.
- `EventBusInterface` and `SymfonyEventBus`: inject Symfony's `EventDispatcherInterface`.
- `WizardStepInterface`, `WizardFieldInterface`, `WizardStepFieldInterface` and their factories: use the `WizardStep`, `WizardField` and `WizardStepField` classes.
- `WizardCompletionInterface`, `WizardManager` and `CompleteWizardRequest`: dispatch the `CompleteWizard` message.
- `FieldValueMapperInterface`, `WizardMountResolverInterface` and the step, field and step-field repositories.
- Templates `components/wizard/_content.html.twig` and `_receipt_mobile_body.html.twig`.
- `WizardCompletedEvent`: 0.4.2 never dispatched it; listen to `WizardSubmissionCompletedEvent`.
- `WizardSubmissionRepositoryInterface::findOneByPaymentReference()`: use `SubmissionPaymentRepositoryInterface::findByProviderReference()`.
- The ADRs of 0.4.2 (`docs/adr/001..007`); they stay readable at tag `v0.4.2`.

### Fixed
- Choosing a retention period other than *Default* (3, 6, 12, 24 months or *Forever*) no longer fails on save with "This value should be of type null|string": the admin sends those choices as numbers.
- Templates under `templates/bundles/YiggleFormWizardBundle/` override the bundle templates again.
- Finishing a wizard through skipped steps keeps the answers of the last submitted step, so its prices are charged.
- The progress bar, stepper and step count follow visibility rules while the visitor answers, instead of catching up on the next step.
- Submitted empty steps and unticked receipt-preview checkboxes no longer restore stale session data.
- The host's Twig Intl extension is reused instead of registered twice.
- Payment return screens follow the provider status, payment initiation failures no longer show success, and failed payments can be retried on the same submission.
- Completed and refunded submissions are protected from stale payment status updates.
- A confirmation is not sent twice when `ProcessSubmission` is handled twice.
- A payment webhook and the customer's return arriving at the same moment complete the submission once, so a discount use and the completed webhook are no longer counted or sent twice.
- Uploaded files whose name contains `%` download again instead of failing.
- Mollie set up through an environment variable is only enabled when the variable holds a key; an empty `YIGGLE_FORM_WIZARD_MOLLIE_API_KEY` enabled it before.
- `yiggle:form-wizard:check` reports a Messenger transport whose table is missing and an empty default sender, instead of passing them.
- Installing from Packagist registers the bundle's Stimulus controllers in `assets/controllers.json` again; the package was missing the `symfony-ux` keyword Symfony Flex looks for.

### Security
- Signed payment return URLs sign the submission and expire after 24 hours; older links no longer complete a wizard.
- External `return_to` URLs can no longer redirect visitors away from the site.
- Editor HTML (success messages, step instructions, mail texts, text/image fields) is sanitized; signed-URL debug logging is removed.
- Sulu permissions are enforced on form administration, submissions and exports.
- Payment webhooks verify the provider of the transaction.
- The payment retry page only accepts a POST from its own site.
- Text inputs have a server-side maximum length, repeatable groups a row limit (`limits.max_repeatable_rows`, 50) and upload fields a file count limit.
- CSV and Excel exports are protected against formula injection.
- Webhooks only call public https addresses, checked on save and after DNS resolution on send.
- The live receipt counts unknown discount codes against the same attempt limit as the form step, so codes cannot be guessed through it; the discount field refreshes the receipt when the code is finished, not on every keystroke.
- Answers inside a repeatable group block in a mail text are no longer read as `{{variables}}`.
- CSV exports also neutralise the full-width formula characters `＝＋－＠`.

## [0.4.x] - 2026-03-23 to 2026-04-01

### Changed
- 0.4.0: mail notifications and the CSV export share one field value mapper, so both show answers the same way.
- 0.4.0: repeatable group rows are validated in the browser; phone fields check their format.

### Fixed
- 0.4.1: dropdown options with the values `1` or `0` are no longer shown as yes/no.
- 0.4.2: CSV export of submissions.

## [0.3.x] - 2026-03-17 to 2026-03-19

### Added
- 0.3.5: live field validation while the visitor types.

### Changed
- 0.3.0: simpler wizard markup that is easier to override in templates; 0.3.1 and 0.3.2 adjust the styling.
- 0.3.6: simpler mail templates.

### Fixed
- 0.3.3, 0.3.4: responsive notification mails and repeated values in mail text.

## [0.2.3] - 2026-03-16

### Fixed
- Array to string conversion in the CSV export; mobile receipt layout.

## [0.2.0] - 2026-03-06

### Added

- `WizardReceiptInterface` for decoupled receipt handling
- `NotificationDispatcherInterface` for internal notification dispatching
- `WizardSubmissionCreatorInterface`
- `WizardPaymentInitiatorInterface`
- Translated CSV export headers
- UTF-8 BOM support for Excel compatible CSV exports

### Changed

- Refactored CSV export implementation to use explicit field mapping
- Improved testability of application services
- Clarified public API boundary across the bundle
- Marked internal classes with `@internal`

### Fixed

- Duplicate notification emails after submission completion

### Removed

- `WizardNotificationListener` in favor of a single Messenger-based processing pipeline

## [0.1.0] - 2026-03-05
- Initial release with basic form wizard functionality.
