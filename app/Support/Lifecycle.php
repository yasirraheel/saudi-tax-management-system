<?php

namespace App\Support;

/**
 * Document life cycles, the same status journeys Zoho Books shows on its
 * documents: each kind has an ordered set of stages, a document sits on one
 * stage, and off-path endings (Declined, Expired, Void) are reported as a
 * terminal state instead of a stage. Overdue is a flag on the current stage
 * for unpaid invoices and bills past their due date, not a stage of its own.
 */
class Lifecycle
{
    public static function stages(string $kind): array
    {
        return match ($kind) {
            'invoice' => ['Draft', 'Sent', 'Partially Paid', 'Paid'],
            'bill' => ['Draft', 'Open', 'Partially Paid', 'Paid'],
            'quote' => ['Draft', 'Sent', 'Accepted', 'Invoiced'],
            'challan' => ['Draft', 'Dispatched', 'Delivered', 'Invoiced'],
            'credit_note', 'vendor_credit' => ['Open', 'Closed'],
            default => [],
        };
    }

    /**
     * @return array{stages: array, current: int, terminal: ?string, overdue: bool, flag: ?string}
     * current is the index of the stage the document is on, or -1 when the
     * document ended off the path (terminal is set then). A flag is a label
     * shown beside the stages while the document still sits on a stage, for
     * example a quote that expired while Sent: its journey up to Sent stands,
     * and Expired is flagged next to it.
     */
    public static function for(string $kind, string $status, bool $overdue = false, ?string $flag = null): array
    {
        $stages = self::stages($kind);
        $idx = array_search($status, $stages, true);
        if ($idx === false) {
            return ['stages' => $stages, 'current' => -1, 'terminal' => $status, 'overdue' => false, 'flag' => null];
        }
        $isLast = $idx === count($stages) - 1;
        return ['stages' => $stages, 'current' => $idx, 'terminal' => null, 'overdue' => $overdue && !$isLast, 'flag' => $flag];
    }
}
