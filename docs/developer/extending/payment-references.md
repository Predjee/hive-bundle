# Payment references

> **Who is this for:** developers who sell where payers refer to an invoice in another way than the bundle ships.
> **What you will know:** how to add a payment reference scheme and how the business settings use it.

A customer who pays by bank transfer writes a reference in the payment, so the seller can match the money to the
invoice. Countries do this differently. The bundle ships three schemes, chosen in *Hive settings > Business settings > Invoices >
Payment reference*:

| Alias | Reference | Example |
|-------|-----------|---------|
| `rf` (default) | ISO 11649 creditor reference: `RF`, two check digits and the invoice number's letters and digits, in groups of four | `RF18 5390 0754 7034` |
| `be_structured` | Belgian structured communication: ten digits of the invoice number and two check digits | `+++020/2700/00171+++` |
| `invoice_number` | The invoice number itself, for banks without a structured reference | `2027-00001` |

| `@api` type | Role |
|-------------|------|
| `Ordering\Application\PaymentReference\PaymentReferenceSchemeInterface` | Implement it for your scheme. |
| `Ordering\Application\PaymentReference\AsPaymentReferenceScheme` | Registers the class under an alias: `#[AsPaymentReferenceScheme(alias: 'kid')]`. |

```php
use Yiggle\Hive\Ordering\Application\PaymentReference\AsPaymentReferenceScheme;
use Yiggle\Hive\Ordering\Application\PaymentReference\PaymentReferenceSchemeInterface;

#[AsPaymentReferenceScheme(alias: 'kid')]
final class NorwegianKid implements PaymentReferenceSchemeInterface
{
    public function label(): string
    {
        return 'app.payment_reference.kid';
    }

    public function reference(string $invoiceNumber): string
    {
        $digits = preg_replace('/\D/', '', $invoiceNumber);

        return $digits . $this->mod10($digits);
    }

    public function isValid(string $reference): bool
    {
        return preg_match('/^\d{2,25}$/', $reference) === 1
            && substr($reference, -1) === $this->mod10(substr($reference, 0, -1));
    }

    private function mod10(string $digits): string
    {
        $sum = 0;
        foreach (array_reverse(str_split($digits)) as $position => $digit) {
            $product = (int) $digit * ($position % 2 === 0 ? 2 : 1);
            $sum += $product > 9 ? $product - 9 : $product;
        }

        return (string) ((10 - $sum % 10) % 10);
    }
}
```

- `label()` is a translation key in the `admin` domain; it names the scheme in the business settings.
- `reference()` throws `\InvalidArgumentException` when an invoice number does not fit the scheme, for example
  too many digits. Choose an invoice number format that fits.
- The alias is stored in the business settings: never change it once a shop uses it. Two schemes with one alias fail the
  container build.
