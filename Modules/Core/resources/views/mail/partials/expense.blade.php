{{-- Expense summary. Expects $expense and $trip. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0;border-top:1px solid #E3E7ED;font-size:14px;line-height:1.5;">
    @foreach(array_filter([
        'Expense' => $expense->title,
        'Amount' => \Modules\Core\Support\Money::format($expense->amount),
        'Date' => $expense->expense_date->format('j M Y'),
        'Paid by' => $expense->paidByMember?->display_name,
        'Added by' => $expense->createdBy?->name,
        'Split' => $expense->split_label,
        'Trip' => $trip->name,
        'Note' => $expense->note,
    ]) as $label => $value)
        <tr>
            <td style="padding:9px 12px 9px 0;border-bottom:1px solid #EEF1F5;color:#64748B;vertical-align:top;width:90px;">{{ $label }}</td>
            <td style="padding:9px 0;border-bottom:1px solid #EEF1F5;color:#0F172A;@if($label === 'Amount')font-weight:600;@endif">{{ $value }}</td>
        </tr>
    @endforeach
</table>
