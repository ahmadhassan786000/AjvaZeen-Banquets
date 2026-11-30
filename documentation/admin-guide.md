# Admin guide
- **Dashboard:** live counts, revenue (verified payments only), charts.
- **Banquets:** add/edit, multiple images, cover image, facilities (comma separated), event types, blocked dates. Banquets with bookings are archived, never deleted.
- **Bookings:** Approve & confirm (set the confirmed amount; overlapping confirmed bookings are refused), Reject, Cancel, Mark completed (on/after the event date). Every change is logged in the status history and notifies the customer.
- **Payments:** verify or reject pending payments (locked afterwards), record cash received at office, see outstanding balances.
- **Services / Packages / Convenience:** prices are read live; existing bookings keep snapshot prices. Quotation-based requests need a unit quote before approval.
- **Complaints:** reply, set status (open / in progress / resolved / closed); customers are notified.
- **Reports:** choose dates, print, export CSV.
- **Settings:** advance %, cancellation days, notice days, included hours, weekend surcharge, bulk discount, policies, bank details, logo, contacts. API keys are not editable here (use `app/config/local.php`).
- **Customers:** deactivate accounts, generate a temporary password (use when e-mail is not configured).
