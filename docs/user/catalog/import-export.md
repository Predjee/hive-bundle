# Import and export

> **Who is this for:** editors who keep products in a spreadsheet or hand them to another system.
> **What you will know:** how to export products, change them in a spreadsheet and import them again.

## Export

*Products › Export* downloads every product the list shows with its search and filters, as a CSV file your
spreadsheet opens. Each product has a row, followed by a row per variant. The first row names the columns:

| Column | Holds |
|--------|-------|
| `external_id` | The ID another system knows the product or variant by. |
| `sku` | The article number (the model number of a product with variants). |
| `product_type` | The product type's code, such as `t_shirt`. |
| `parent` | On a variant's row: its product's external ID or article number. Empty on a product's row. |
| `enabled` | `1` active, `0` not. |
| `stock` | Units in stock of a product without variants, or of a variant. Empty: stock is not counted. Empty on the row of a product with variants, which is counted per variant. |
| `categories` | The categories' external IDs, or else their ids, separated by ` \| `. |
| `price` | With the shop on: what one unit costs, as `12.50` or `12,50`. Empty on a variant's row: the price on its product's row. Empty on both: not for sale. |
| `tax_category`, `supply` | With the shop on: `standard`, `reduced`, `reduced_2`, `zero` or `exempt`, and `goods_sent`, `digital`, `service`, `admission` or `virtual_event`. Empty: as the product, else goods at the standard rate. |
| a property's code | Its value: `colour`, `size.min` for a part, `name@nl` for the Dutch text of a translated property. |

A property whose code is already one of the names above is `property.` and its code, such as `property.price`.

A choice is written as its code or its name in any language, several values as `red | blue`, yes and no as `1` and `0`. A new property in the
catalogue is a new column; nothing needs to be set up.

Linked products are written as article numbers, `BRAKE-12 | BRAKE-14`; an external ID works too. Products in one file can
link to each other in any order. A link to a product further down is filled in after all rows, and counts as one more.

## Import

```mermaid
flowchart LR
    File["CSV file"] --> Read["Read file"]
    Read --> Match["What each column<br/>fills in"]
    Match --> Try["Check"]
    Try --> Rows{"Rows refused?"}
    Rows -->|Yes| Fix["Correct the file"] --> File
    Rows -->|No| Import["Import, in the background"]
    Import --> Report["Added, changed,<br/>and why a row was refused"]
```

1. *Products › Import*, choose the CSV file and **Read file**. A file saved by a Dutch spreadsheet with semicolons
   is read as well.
2. Check what each column fills in. Columns named as in an export are matched already; choose *Leave out* for a
   column the import must not touch.
3. **Add new choices**: a name a property does not have yet, such as a new brand, becomes a choice. Off, that row is refused, which also
   finds typing errors. You see it when you may change the setup.
4. **Check** reads every row and says which rows cannot be imported and why, without changing anything.
5. **Import** makes the products and variants that are not there yet and changes those that are. It never deletes.

A row is matched by its external ID, else its article number. A filled-in cell sets the value; an empty cell in a
column you import empties it. A row that cannot be imported, such as one with an unknown product type, is listed
with the reason; the other rows are imported.

**Stock from a till or another system:** a file with only `sku`, `parent` (for variants) and `stock` changes the
stock and nothing else. Its empty cells stop counting, as on the product page; leave the column out to keep the
counts as they are.

The import runs in the background, like the catalogue's other work; the screen follows it until it is done.
