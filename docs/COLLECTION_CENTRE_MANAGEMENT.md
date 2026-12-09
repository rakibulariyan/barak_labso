# Collection Centre Management

The collection-centre module uses the existing laboratory users, authentication, orders, patients, invoices and payments. The `2026_12_09_190000_upgrade_collection_centres_and_cc_users` migration safely adds the master fields, backfills permanent `CC001`-style codes, adds soft deletes, and assigns users through `users.collection_centre_id` with `account_type=collection_centre`.

CC accounts are created from **Users & Access → CC Users** and use the existing login form. Login is rejected when either the account or assigned centre is inactive. Collection-centre users receive the existing operational permissions available to their account, while centre ownership is enforced server-side by `CollectionCentreAccess` and model scopes on orders, patients, invoices and payments. Registration and order writes always replace a submitted centre with the authenticated CC assignment.

The new routes are:

- `/collection-centres/dashboard`
- `/collection-centres`
- `/collection-centres/users/list`

No separate billing, reporting, settlement or RBAC module is introduced.
