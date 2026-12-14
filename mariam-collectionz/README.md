# Mariam Collectionz store

Node.js app (Express, no database server needed; data lives in `data/*.json`).

- Run: `npm install && npm start` (copy `.env.example` to `.env` first)
- Storefront: `/` · Shop `/shop.html` · Product `/product.html?id=…` · Customer dashboard `/account.html`
- Staff portal: `/staff.html` (owner signs in with `ADMIN_EMAIL` + `ADMIN_PASSWORD`; owner adds staff in Team)
- Card payments need `PAYSTACK_PUBLIC_KEY` and `PAYSTACK_SECRET_KEY`; otherwise checkout is bank transfer (`BANK_DETAILS`)
- Back up the `data/` folder and `public/uploads/` regularly
