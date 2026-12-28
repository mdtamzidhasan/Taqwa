# Programs

## Admin setup

1. Open **Admin → Program categories**. Add the English and Bangla category names and their display order. Existing categories appear in a paginated table with inline editing, program counts and delete actions.
2. Open **Admin → Programs → Create program**.
3. Select a category and enter the English/Bangla titles and descriptions. Upload an optional program image (JPG, PNG or WebP, up to 4 MB). The image appears on program cards and details, with a preview on the edit form; leaving the field empty keeps the existing image. A YouTube video link is optional; standard video, share, Shorts and live URLs are supported.
4. Choose **Published** to make the program visible immediately, or **Draft** to keep it private. Save the program.
5. Edit a program from the list. Use **Archive** to remove it from public listings and prevent new donation attempts while preserving its donation history. Unused categories can be deleted; used categories must have their programs reassigned first.

Published program cards appear on the homepage, the public Programs page, and member/admin dashboards. Cards show the category, title, description excerpt and the uploaded image (or a video thumbnail when no image is uploaded). The details page shows the full description and embeds the approved YouTube video. The member sidebar has its own Programs menu, category filters, details pages and donation card.

The existing permissions are reused: program.view, program.create, program.update, program.publish, program.archive and category.manage. The default Administrator/Super Admin roles already have these permissions. Users with create/update access alone can prepare drafts; publishing or changing live content requires program.publish.

## Donating

- **Guest:** open a program, select a program in the payment card, enter name, phone and amount, then click Donate.
- **Signed-in user:** open Programs in the dashboard, select a program and amount, then click Donate. Saved account details supply the donor identity; additional name/phone fields are not needed.
- Both routes open the existing Texon checkout when its credentials are configured. Only authoritative provider verification marks the donation paid and issues a receipt.
- Program donations remain separate from monthly membership contributions; they do not clear monthly dues. They still appear in donation history and giving totals.

The selected program is linked to the donation and its bilingual title is saved as a historical snapshot. Renaming or archiving a program does not rewrite the name on an earlier receipt. Texon receives the selected program name and ID with the payment. Private guest receipts, member receipts, admin details and donation history identify the program.

Programs created in the admin use a dedicated Program Support fund, hidden from the ordinary general-donation fund selector. Existing programs retain their linked fund; those lacking one are assigned the support fund by the migration. Fund minimums and active status are enforced. Draft, future-dated, archived and deleted programs cannot start new checkouts. An already open provider checkout can still be reconciled to avoid losing a legitimate payment.

## Deployment and verification

Apply `php artisan migrate --force`, rebuild assets with `npm run build`, and clear/rebuild route and view caches as appropriate for deployment. The additive migration introduces the YouTube link and program donation reference/title columns. It was applied to the local project database during implementation. Do not use migrate:fresh on an existing database.

The 21 program feature tests cover administration, categories, permissions, bilingual rendering, video validation, publication visibility, dashboard navigation, guest/member validation and account identity, program-specific Texon checkout/verification, historical receipts, fund minimums, archived retries and monthly contribution separation. The full local suite passes 296 tests with 1,897 assertions, including image uploads, replacement, retained images and invalid-upload rejection. Real Texon transactions and real-browser acceptance remain deployment checks; automated tests mock the payment provider.
