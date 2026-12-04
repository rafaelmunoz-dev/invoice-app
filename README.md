# Invoice App

> 🚧 Work in progress. I'm building this step by step, see the commit history.

An invoice app for freelancers and small businesses: manage clients, create invoices
with several line items, VAT (19 % / 7 % / 0 %) is calculated automatically,
and invoices go from *draft* to *sent* to *paid*.

**Stack:** React (Vite) frontend + my own REST API in plain PHP 8.3 + MySQL.

## Progress

- [x] Database schema and demo data
- [ ] API: authentication
- [ ] API: clients and invoices
- [ ] Frontend: login and clients
- [ ] Frontend: invoice form, list and print view
- [ ] Dashboard, Docker, Codespaces, CI

## Database

- Money is stored in **cents** (`INT`), never as `FLOAT`, so sums are always exact.
- Invoice numbers (`RE-2026-0001`) are given when an invoice is **sent**, not when the draft is created.
  In Germany invoice numbers must be unique and without gaps, and deleted drafts would leave gaps.
- The table `invoice_counters` keeps the last number per user and year.
- A client that still has invoices can't be deleted (`ON DELETE RESTRICT`).
