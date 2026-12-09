# Stripe receipt branding

Upload in the Stripe Dashboard → **Settings → Branding**:

| Field | File / value |
|---|---|
| Icon | `stripe-icon.png` (512 × 512, spruce tile, safe for circular crops) |
| Logo | `stripe-logo.png` (1200 × 270, spruce on transparent) |
| Brand color | `#1E3F32` (spruce) |
| Accent color | `#E5A76C` (ember) |

The site already passes the guest's email as `receipt_email`, so Stripe sends its receipt when the 30% deposit is captured (on Confirm). Stripe doesn't send automatic receipts in test mode; use "Send receipt" on a test payment to preview. Branding is set per Stripe account, so set it again on the Italian account if you switch.
