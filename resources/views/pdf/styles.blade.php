{{-- Shared by every PDF. dompdf: tables and simple CSS only, and DejaVu Sans because it contains the ₹ sign --}}
<style>
    @page { margin: 42px 40px 54px; }
    /* No universal reset: dompdf would apply it to the page itself and drop the margins */
    h1, h2, p, table { margin: 0; padding: 0; }
    body { margin: 0; font-family: "DejaVu Sans", sans-serif; font-size: 8.5pt; line-height: 1.45; color: #334155; }
    h1 { font-size: 18pt; line-height: 1.2; color: #0f172a; }
    h2 { margin: 22px 0 7px; font-size: 11pt; color: #0f172a; page-break-after: avoid; }
    .muted { color: #64748b; }
    .strong { color: #0f172a; font-weight: bold; }
    .up { color: #078550; }
    .down { color: #ca2a30; }
    .r { text-align: right; }
    .nowrap { white-space: nowrap; }
    table { width: 100%; border-collapse: collapse; }
    table.grid th { padding: 6px 7px; border-bottom: 1px solid #94a3b8; font-size: 7.5pt; font-weight: normal; text-align: left; color: #64748b; }
    table.grid th.r { text-align: right; }
    table.grid td { padding: 6px 7px; border-bottom: 1px solid #e3e7ed; vertical-align: top; }
    table.grid tr { page-break-inside: avoid; }
    table.grid tr.total td { border-top: 1px solid #94a3b8; border-bottom: none; color: #0f172a; font-weight: bold; }
    table.head { margin-bottom: 16px; border-bottom: 2px solid #182457; }
    table.head td { padding-bottom: 12px; vertical-align: bottom; }
    table.figures td { width: 25%; padding: 10px 12px; border: 1px solid #e3e7ed; background: #f6f7f9; }
    table.figures .value { font-size: 12.5pt; font-weight: bold; color: #0f172a; }
    .footer { position: fixed; bottom: -34px; left: 0; right: 0; font-size: 7pt; color: #94a3b8; }
    .footer .page:after { content: counter(page); }
    .note { margin-top: 8px; padding: 8px 10px; border-left: 3px solid #94a3b8; background: #f6f7f9; }
    .warn { border-left-color: #ca2a30; color: #ca2a30; }
    .trip { page-break-before: always; }
    .trip h2.first { margin-top: 0; }
    .sum td { padding: 3px 0; }
    .sum td.r { padding-left: 16px; }
    .sum tr.eq td { padding-top: 6px; border-top: 1px solid #94a3b8; font-weight: bold; color: #0f172a; }
    table.details td { width: 33.3%; padding: 0 12px 8px 0; vertical-align: top; }
</style>
