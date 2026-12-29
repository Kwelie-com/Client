<div align="center">

<a href="https://github.com/Kwelie-com/accounting"><img src="https://raw.githubusercontent.com/Kwelie-com/accounting/main/public/css/kwelie_logo.png" alt="KWELIE" width="160"/></a>

# KWELIE Client

**Clients, quotes, invoices, job cards, statements, and a per-client AR ledger for KWELIE.**

[![Version](https://img.shields.io/badge/version-1.8-blue.svg)](https://github.com/Kwelie-com/Client/tags)
[![License](https://img.shields.io/badge/License-AGPL--3.0-blue.svg)](./LICENSE)
[![Part of KWELIE](https://img.shields.io/badge/part%20of-KWELIE-0F5C46.svg)](https://github.com/Kwelie-com/accounting)

</div>

## About

The Client module turns KWELIE into a complete sales ledger: manage clients,
quote and invoice work, and watch a per-client accounts-receivable ledger
build itself from real documents. Its full document lifecycle is also declared
to the [AIChat](https://github.com/Kwelie-com/AIChat) assistant.

## Features

- **Client management** — clients with a per-client AR ledger.
- **Quotes & estimates** — quotes, estimates, and pro-forma documents, with
  predefined items.
- **Job cards & delivery notes** — track the work itself.
- **Invoices & credit notes** — issue invoices and credit notes, with
  conversions: quote → invoice, quote → process, process → invoice.
- **Requests & statements** — client requests and account statements.
- **AI-driven management** — create, edit, and delete clients and every
  document type from AIChat.
- **Configurable numbering** — account prefixes, document-number padding,
  seven document prefixes, and starting numbers under
  **Administrator → Settings → Client**.
- **Document attachments** — client entity types registered with the core
  document store.

## Installation

1. Copy this folder into your KWELIE instance's `private/modules/Client/`.
2. Activate the module under **Administrator → Module Manager**.
3. Tune accounts and numbering under **Administrator → Settings → Client**.

## Links

- [KWELIE accounting system (core)](https://github.com/Kwelie-com/accounting)
- [Kwelie-com organization](https://github.com/Kwelie-com)
- [kwelie.com](https://kwelie.com) — managed hosting for KWELIE

## License

AGPL-3.0 — see [LICENSE](./LICENSE). The KWELIE name and logo are trademarks
of Kwelie-com.