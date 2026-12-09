# Product: SarafaERP

Back-office ERP for Indian jewellery showrooms and chains: live bullion rates, vault inventory with BIS HUID, jewellery POS, old gold exchange, karigar job work, gold savings schemes, multi-branch operations, GST accounts and CRM.

## Users

Showroom staff working at a billing counter or back office, often under time pressure with a customer present: owners/admins, branch managers, cashiers, salespersons, artisans (karigars). Desktop-first; secondary use on tablets.

## Register

Product UI. Design serves the task: the interface should disappear into billing, stock lookup and rate publishing. Familiarity and consistency over surprise; density is a feature where data is the work.

## Character

Exact, steady, unhurried - a counter ledger you would trust with someone's gold. Brand line: "Every gram, accounted for." The showroom counter and vault: brass weights, velvet trays, HUID tags, printed rate boards, rupee figures on receipts. Rich moments are functional only: the typeset live rate board and the 24K rate chart. The signature detail is a small mono HUID/tag code beside each piece.

## Decisions

- **Light theme locked.** No dark-mode variant is built; the dark sidebar and login ground are deliberate brand islands, not a theme. Recorded so future audits do not re-flag it.
- **Instrument Sans** at weights 400/500/600, self-hosted, is the authorised typeface (owner decision amending the earlier "Inter stays" rule in `UNSLOP_BRIEF.md`).
- **CRM greeting template strings are business data.** Message wording, discount offers and emoji inside templates are never edited by design passes - surrounding UI only.
- **No new dependencies without owner approval**, including icon libraries; the hand-rolled lucide-geometry icon component is the deliberate trade-off.
- **No marketing surface.** There is no landing page, pricing, or public footer; legal/consent chrome does not apply to this internal staff tool.
